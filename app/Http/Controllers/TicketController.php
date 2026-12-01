<?php

namespace App\Http\Controllers;

use App\Models\Discount;
use App\Models\Order;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(): View
    {
        $tickets = Ticket::where('is_active', true)->get();

        return view('tickets.index', compact('tickets'));
    }

    public function show(int|string $id): View
    {
        $ticket = Ticket::where('is_active', true)->findOrFail($id);

        $adultPrice = (int) (Ticket::where('name', 'like', '%dewasa%')->value('price') ?: 55000);
        $childPrice = (int) (Ticket::where('name', 'like', '%anak%')->value('price') ?: 35000);
        $elderlyPrice = (int) (Ticket::where('name', 'like', '%lansia%')->value('price') ?: 25000);

        // Ambil info voucher dan promo aktif untuk ditampilkan sebagai penawaran menarik
        $activeVouchers = Discount::active()->whereNotNull('code')->get();
        $automaticPromo = Discount::automatic()->first();

        return view('tickets.show', compact('ticket', 'adultPrice', 'childPrice', 'elderlyPrice', 'activeVouchers', 'automaticPromo'));
    }

    /**
     * Memeriksa keabsahan kode voucher atau diskon otomatis secara real-time (AJAX)
     */
    public function checkVoucher(Request $request): JsonResponse
    {
        $request->validate([
            'code' => ['nullable', 'string', 'max:50'],
            'subtotal' => ['required', 'integer', 'min:0'],
        ]);

        $subtotal = (int) $request->subtotal;
        $rawCode = trim($request->input('code', ''));

        if ($rawCode !== '') {
            $code = strtoupper($rawCode);
            $discount = Discount::active()->whereRaw('UPPER(code) = ?', [$code])->first();

            if (! $discount) {
                return response()->json([
                    'valid' => false,
                    'message' => 'Kode voucher "'.$code.'" tidak ditemukan atau masa berlakunya telah berakhir.',
                ], 422);
            }

            if ($subtotal < $discount->min_purchase) {
                return response()->json([
                    'valid' => false,
                    'message' => 'Voucher "'.$code.'" mensyaratkan minimal belanja IDR '.number_format($discount->min_purchase, 0, ',', '.').'. Belanja Anda: IDR '.number_format($subtotal, 0, ',', '.').'.',
                    'min_purchase' => $discount->min_purchase,
                ], 422);
            }

            $discountAmount = $discount->calculateDiscount($subtotal);
            $finalPrice = max(0, $subtotal - $discountAmount);

            return response()->json([
                'valid' => true,
                'is_automatic' => false,
                'discount_name' => $discount->name,
                'code' => $discount->code,
                'discount_amount' => $discountAmount,
                'formatted_discount' => 'IDR '.number_format($discountAmount, 0, ',', '.'),
                'final_price' => $finalPrice,
                'formatted_final_price' => 'IDR '.number_format($finalPrice, 0, ',', '.'),
                'message' => 'Voucher "'.$code.'" berhasil digunakan! Hemat '.$discount->getDiscountLabel().'.',
            ]);
        }

        // Cek diskon otomatis tanpa kode
        $autoDiscount = Discount::automatic()
            ->where('min_purchase', '<=', $subtotal)
            ->orderByDesc('value')
            ->first();

        if ($autoDiscount) {
            $discountAmount = $autoDiscount->calculateDiscount($subtotal);
            $finalPrice = max(0, $subtotal - $discountAmount);

            return response()->json([
                'valid' => true,
                'is_automatic' => true,
                'discount_name' => $autoDiscount->name,
                'discount_amount' => $discountAmount,
                'formatted_discount' => 'IDR '.number_format($discountAmount, 0, ',', '.'),
                'final_price' => $finalPrice,
                'formatted_final_price' => 'IDR '.number_format($finalPrice, 0, ',', '.'),
                'message' => 'Diskon otomatis "'.$autoDiscount->name.'" diterapkan! Hemat '.$autoDiscount->getDiscountLabel().'.',
            ]);
        }

        return response()->json([
            'valid' => false,
            'message' => 'Belum ada voucher yang dimasukkan.',
        ]);
    }

    /**
     * Memproses pemesanan tiket umum (Perhitungan total di server)
     */
    public function storeOrder(Request $request, int|string $id): RedirectResponse
    {
        $ticket = Ticket::where('is_active', true)->findOrFail($id);

        $commonRules = [
            'visit_date' => ['required', 'date', 'after_or_equal:today'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
        ];

        $commonMessages = [
            'visit_date.required' => 'Tanggal kunjungan wajib ditentukan.',
            'visit_date.after_or_equal' => 'Tanggal kunjungan minimal adalah hari ini.',
            'customer_name.required' => 'Nama pemesan wajib diisi.',
            'customer_email.required' => 'Alamat email wajib diisi.',
            'customer_phone.required' => 'Nomor telepon wajib diisi.',
        ];

        $adultPrice = (int) (Ticket::where('name', 'like', '%dewasa%')->value('price') ?: 55000);
        $childPrice = (int) (Ticket::where('name', 'like', '%anak%')->value('price') ?: 35000);
        $elderlyPrice = (int) (Ticket::where('name', 'like', '%lansia%')->value('price') ?: 25000);

        if ($ticket->isFamily()) {
            $validated = $request->validate(array_merge($commonRules, [
                'adult_qty' => ['nullable', 'integer', 'min:0', 'max:50'],
                'child_qty' => ['nullable', 'integer', 'min:0', 'max:50'],
                'elderly_qty' => ['nullable', 'integer', 'min:0', 'max:50'],
            ]), array_merge($commonMessages, [
                'adult_qty.integer' => 'Jumlah dewasa harus berupa angka.',
                'child_qty.integer' => 'Jumlah anak harus berupa angka.',
                'elderly_qty.integer' => 'Jumlah lansia harus berupa angka.',
            ]));

            $adultQty = (int) ($validated['adult_qty'] ?? 0);
            $childQty = (int) ($validated['child_qty'] ?? 0);
            $elderlyQty = (int) ($validated['elderly_qty'] ?? 0);
            $quantity = $adultQty + $childQty + $elderlyQty;

            if ($quantity < 1) {
                return back()->withInput()->with('error', 'Minimal harus ada 1 tiket yang dipilih untuk Paket Keluarga (Dewasa, Anak, atau Lansia).');
            }

            $subtotal = ($adultQty * $adultPrice) + ($childQty * $childPrice) + ($elderlyQty * $elderlyPrice);
            $unitPrice = (int) round($subtotal / $quantity);

            $breakdown = [];
            if ($adultQty > 0) {
                $breakdown[] = "{$adultQty} Dewasa (IDR ".number_format($adultPrice * $adultQty, 0, ',', '.').')';
            }
            if ($childQty > 0) {
                $breakdown[] = "{$childQty} Anak (IDR ".number_format($childPrice * $childQty, 0, ',', '.').')';
            }
            if ($elderlyQty > 0) {
                $breakdown[] = "{$elderlyQty} Lansia (IDR ".number_format($elderlyPrice * $elderlyQty, 0, ',', '.').')';
            }
            $notes = 'Paket Keluarga: '.implode(', ', $breakdown);
        } else {
            $validated = $request->validate(array_merge($commonRules, [
                'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            ]), array_merge($commonMessages, [
                'quantity.required' => 'Jumlah tiket wajib diisi.',
                'quantity.min' => 'Jumlah tiket minimal 1.',
            ]));

            $quantity = (int) $validated['quantity'];
            $unitPrice = (int) $ticket->price;
            $subtotal = $quantity * $unitPrice;
            $adultQty = 0;
            $childQty = 0;
            $elderlyQty = 0;
            $notes = null;
        }

        // Kalkulasi aturan diskon dan voucher promo
        $discountAmount = 0;
        $discountId = null;
        $voucherCode = null;

        $rawVoucher = trim((string) $request->input('voucher_code', ''));
        if ($rawVoucher !== '') {
            $code = strtoupper($rawVoucher);
            $discount = Discount::active()->whereRaw('UPPER(code) = ?', [$code])->first();

            if (! $discount) {
                return back()->withInput()->with('error', 'Kode voucher "'.$code.'" tidak valid atau telah habis masa berlakunya.');
            }

            if (! $discount->isValidForAmount($subtotal)) {
                return back()->withInput()->with('error', 'Voucher "'.$code.'" mensyaratkan pembelian minimal IDR '.number_format($discount->min_purchase, 0, ',', '.').'. Subtotal Anda saat ini IDR '.number_format($subtotal, 0, ',', '.').'.');
            }

            $discountAmount = $discount->calculateDiscount($subtotal);
            $discountId = $discount->id;
            $voucherCode = $discount->code;
            $discount->increment('used_count');
        } else {
            // Evaluasi diskon otomatis (misal: jika belanja > 60rb tanpa voucher)
            $autoDiscount = Discount::automatic()
                ->where('min_purchase', '<=', $subtotal)
                ->orderByDesc('value')
                ->first();

            if ($autoDiscount) {
                $discountAmount = $autoDiscount->calculateDiscount($subtotal);
                $discountId = $autoDiscount->id;
                $voucherCode = $autoDiscount->code;
                $autoDiscount->increment('used_count');
            }
        }

        $totalPrice = max(0, $subtotal - $discountAmount);

        // Generate nomor order unik
        $orderNumber = 'TRX-'.date('Ymd').'-'.strtoupper(Str::random(5));

        $order = Order::create([
            'order_number' => $orderNumber,
            'user_id' => Auth::id(),
            'type' => 'general',
            'ticket_id' => $ticket->id,
            'visit_date' => $validated['visit_date'],
            'quantity' => $quantity,
            'adult_qty' => $adultQty,
            'child_qty' => $childQty,
            'elderly_qty' => $elderlyQty,
            'unit_price' => $unitPrice,
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'voucher_code' => $voucherCode,
            'discount_id' => $discountId,
            'total_price' => $totalPrice,
            'notes' => $notes,
            'status' => 'unpaid',
            'customer_name' => $validated['customer_name'],
            'customer_email' => $validated['customer_email'],
            'customer_phone' => $validated['customer_phone'],
        ]);

        $successMsg = 'Pesanan '.$ticket->name.' berhasil dibuat.';
        if ($discountAmount > 0) {
            $successMsg .= ' Diskon sebesar IDR '.number_format($discountAmount, 0, ',', '.').' telah diterapkan!';
        }

        return redirect()->route('orders.checkout', $order->id)->with('success', $successMsg);
    }
}
