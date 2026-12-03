<?php

namespace App\Services;

use App\Models\ETicket;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Revenue;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransService
{
    public function __construct()
    {
        Config::$serverKey = config('midtrans.server_key') ?: env('MIDTRANS_SERVER_KEY', env('KEY_MIDTRANS_SERVER_KEY'));
        Config::$clientKey = config('midtrans.client_key') ?: env('MIDTRANS_CLIENT_KEY', env('KEY_MIDTRANS_CLIENT_KEY'));
        Config::$isProduction = config('midtrans.is_production', false);
        Config::$isSanitized = config('midtrans.is_sanitized', true);
        Config::$is3ds = config('midtrans.is_3ds', true);
    }

    /**
     * Build payload parameter Midtrans Snap termasuk callbacks.finish.
     *
     * @return array<string, mixed>
     */
    public function buildSnapParams(Order $order): array
    {
        $itemDetails = [];
        if ($order->isFamily() && ($order->adult_qty > 0 || $order->child_qty > 0 || $order->elderly_qty > 0)) {
            $adultPrice = (int) (Ticket::where('name', 'like', '%dewasa%')->value('price') ?: 55000);
            $childPrice = (int) (Ticket::where('name', 'like', '%anak%')->value('price') ?: 35000);
            $elderlyPrice = (int) (Ticket::where('name', 'like', '%lansia%')->value('price') ?: 25000);

            if ($order->adult_qty > 0) {
                $itemDetails[] = [
                    'id' => 'TKT-DEWASA',
                    'price' => $adultPrice,
                    'quantity' => (int) $order->adult_qty,
                    'name' => 'Tiket Dewasa (Paket Keluarga)',
                ];
            }
            if ($order->child_qty > 0) {
                $itemDetails[] = [
                    'id' => 'TKT-ANAK',
                    'price' => $childPrice,
                    'quantity' => (int) $order->child_qty,
                    'name' => 'Tiket Anak (Paket Keluarga)',
                ];
            }
            if ($order->elderly_qty > 0) {
                $itemDetails[] = [
                    'id' => 'TKT-LANSIA',
                    'price' => $elderlyPrice,
                    'quantity' => (int) $order->elderly_qty,
                    'name' => 'Tiket Lansia (Paket Keluarga)',
                ];
            }
        } else {
            $itemDetails[] = [
                'id' => $order->type === 'general' ? 'TKT-'.$order->ticket_id : 'PKG-'.$order->package_id,
                'price' => (int) $order->unit_price,
                'quantity' => (int) $order->quantity,
                'name' => mb_substr($order->type === 'general'
                    ? ($order->ticket ? $order->ticket->name : 'Tiket Wisata')
                    : ($order->package ? $order->package->name : 'Paket Sekolah'), 0, 50),
            ];
        }

        if ($order->discount_amount > 0) {
            $itemDetails[] = [
                'id' => 'DISCOUNT',
                'price' => -((int) $order->discount_amount),
                'quantity' => 1,
                'name' => 'Diskon '.($order->voucher_code ? "({$order->voucher_code})" : 'Spesial'),
            ];
        }

        return [
            'transaction_details' => [
                'order_id' => $order->order_number,
                'gross_amount' => (int) $order->total_price,
            ],
            'customer_details' => [
                'first_name' => $order->customer_name ?: ($order->user->name ?? 'Pengunjung'),
                'email' => $order->customer_email ?: ($order->user->email ?? 'pengunjung@example.com'),
                'phone' => $order->customer_phone ?: ($order->user->phone ?? '081234567890'),
            ],
            'item_details' => $itemDetails,
            'callbacks' => [
                'finish' => route('midtrans.finish', ['orderNumber' => $order->order_number]),
            ],
        ];
    }

    /**
     * Generate Midtrans Snap Token for an order
     */
    public function getSnapToken(Order $order): string
    {
        $params = $this->buildSnapParams($order);
        $finishUrl = $params['callbacks']['finish'];

        // Cek jika payment sudah ada snap_token yang valid dan sudah menyertakan finish_url terbaru
        $existingPayment = $order->latestPayment;
        $existingPayload = $existingPayment && $existingPayment->payload
            ? json_decode($existingPayment->payload, true)
            : null;
        $hasMatchingFinishUrl = is_array($existingPayload) && ($existingPayload['finish_url'] ?? null) === $finishUrl;

        if (
            $existingPayment
            && $existingPayment->snap_token
            && $existingPayment->transaction_status === 'pending'
            && ! Str::startsWith($existingPayment->snap_token, 'DEMO-SNAP')
            && $hasMatchingFinishUrl
        ) {
            return $existingPayment->snap_token;
        }

        try {
            if (app()->environment('testing')) {
                $snapToken = 'DEMO-SNAP-'.Str::random(24);
            } else {
                $snapToken = Snap::getSnapToken($params);
            }
        } catch (\Exception $e) {
            Log::error(
                'Midtrans Snap Error: '.$e->getMessage(),
                [
                    'order_id' => $order->order_number,
                ]
            );

            // Jika order_id sudah pernah terpakai di Midtrans, pakai snap_token yang tersimpan agar tetap bisa lanjut bayar
            if ($existingPayment && $existingPayment->snap_token && ! Str::startsWith($existingPayment->snap_token, 'DEMO-SNAP')) {
                return $existingPayment->snap_token;
            }

            // Fallback token untuk environment testing atau ketika jaringan sandbox offline
            if (app()->environment('testing') || str_contains($e->getMessage(), 'Could not resolve host')) {
                $snapToken = 'DEMO-SNAP-'.Str::random(24);
            } else {
                throw $e;
            }
        }

        // Catat atau perbarui record payment
        Payment::updateOrCreate(
            ['order_id' => $order->id, 'midtrans_order_id' => $order->order_number],
            [
                'gross_amount' => $order->total_price,
                'snap_token' => $snapToken,
                'transaction_status' => 'pending',
                'payload' => json_encode(['finish_url' => $finishUrl]),
            ]
        );

        return $snapToken;
    }

    /**
     * Memeriksa status transaksi secara real-time langsung ke server Midtrans
     */
    public function checkTransactionStatus(Order $order): ?object
    {
        if (app()->environment('testing')) {
            return null;
        }

        try {
            $status = Transaction::status($order->order_number);
            if (is_array($status)) {
                $status = (object) $status;
            }
            $transactionStatus = $status->transaction_status ?? null;
            $fraudStatus = $status->fraud_status ?? null;
            $paymentType = $status->payment_type ?? 'midtrans';
            $transactionId = $status->transaction_id ?? null;

            if ($transactionStatus === 'capture') {
                if ($fraudStatus === 'accept' || $fraudStatus === null) {
                    $this->handlePaymentSuccess($order, $paymentType, $transactionId);
                }
            } elseif ($transactionStatus === 'settlement') {
                $this->handlePaymentSuccess($order, $paymentType, $transactionId);
            } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
                $order->update(['status' => 'cancelled']);
            }

            return $status;
        } catch (\Exception $e) {
            Log::warning('Midtrans check status exception: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Memproses verifikasi status dari callback server Midtrans dan menerbitkan E-Ticket
     */
    public function handlePaymentSuccess(Order $order, string $paymentType = 'midtrans', ?string $transactionId = null): Order
    {
        return DB::transaction(function () use ($order, $paymentType, $transactionId) {
            // 1. Update status order menjadi paid
            $order->update(['status' => 'paid']);

            // 2. Update record payment
            Payment::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'midtrans_order_id' => $order->order_number,
                    'transaction_id' => $transactionId ?: ('TRX-MID-'.strtoupper(Str::random(12))),
                    'payment_type' => $paymentType,
                    'gross_amount' => $order->total_price,
                    'transaction_status' => 'settlement',
                    'paid_at' => now(),
                ]
            );

            // 3. Terbitkan E-Ticket otomatis jika belum ada
            if (! $order->eTicket) {
                $code = 'ETK-'.strtoupper(Str::random(8));
                ETicket::create([
                    'order_id' => $order->id,
                    'ticket_code' => $code,
                    'qr_data' => 'NP-'.$code.'-'.$order->order_number,
                    'is_used' => false,
                ]);
            }

            // 4. Catat otomatis ke buku pendapatan
            Revenue::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'source' => 'tiket',
                    'title' => 'Pendapatan Pesanan #'.$order->order_number.' ('.($order->isGeneral() ? 'Tiket Masuk' : 'Paket Edukasi').')',
                    'amount' => $order->total_price,
                    'transaction_date' => now()->toDateString(),
                    'notes' => 'Tercatat otomatis dari transaksi lunas gateway: '.$paymentType,
                ]
            );

            return $order->load(['eTicket', 'latestPayment']);
        });
    }
}
