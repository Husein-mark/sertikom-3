<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\MidtransService;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    protected MidtransService $midtransService;

    public function __construct(MidtransService $midtransService)
    {
        $this->midtransService = $midtransService;
    }

    /**
     * Halaman Checkout Pembayaran Midtrans (Single Payment Gateway)
     */
    public function checkout($id)
    {
        // Eager load item relation
        $order = Order::with(['ticket', 'package', 'latestPayment'])->findOrFail($id);

        // Otorisasi: Paket sekolah yang belum disetujui admin tidak boleh dibayar
        if ($order->isSchool() && $order->status === 'pending_approval') {
            return redirect()->route('orders.history')->with('error', 'Pengajuan ini masih menunggu peninjauan dan persetujuan dari pengelola.');
        }

        if ($order->status === 'rejected') {
            return redirect()->route('orders.history')->with('error', 'Pengajuan kunjungan sekolah ini ditolak oleh pengelola.');
        }

        // Jika sudah lunas, langsung ke e-ticket
        if ($order->isPaid()) {
            return redirect()->route('orders.eticket', $order->id);
        }

        // Generate Midtrans Snap Token
        $snapToken = $this->midtransService->getSnapToken($order);

        return view('orders.checkout', compact('order', 'snapToken'));
    }

    /**
     * Riwayat Pesanan Pelanggan (Optimasi Eager Loading N+1 Query)
     */
    public function history(Request $request)
    {
        $userId = Auth::id();

        // Eager Loading relasi ticket, package, eTicket, latestPayment untuk mencegah N+1 Query
        $query = Order::with(['ticket', 'package', 'eTicket', 'latestPayment'])
            ->latest();

        if ($userId) {
            $query->where('user_id', $userId);
        }

        // Filter tab status
        $status = $request->query('status');
        if ($status === 'unpaid') {
            $query->whereIn('status', ['unpaid', 'approved']);
        } elseif ($status === 'pending_approval') {
            $query->where('status', 'pending_approval');
        } elseif ($status === 'paid') {
            $query->where('status', 'paid');
        }

        // Filter pencarian
        $search = $request->query('search');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('school_name', 'like', "%{$search}%")
                    ->orWhereHas('ticket', fn ($t) => $t->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('package', fn ($p) => $p->where('name', 'like', "%{$search}%"));
            });
        }

        $orders = $query->get();

        return view('orders.history', compact('orders', 'status', 'search'));
    }

    /**
     * Tampilan E-Ticket Resmi (Hanya Terbit Jika Pembayaran Terverifikasi Server)
     */
    public function eticket($id)
    {
        // Eager load eTicket dan payment
        $order = Order::with(['ticket', 'package', 'eTicket', 'latestPayment'])->findOrFail($id);

        // Verifikasi ketat server: E-ticket hanya tampil jika status PAID
        if (! $order->isPaid()) {
            return redirect()->route('orders.checkout', $order->id)->with('error', 'E-Ticket belum aktif karena pembayaran belum terverifikasi lunas.');
        }

        // Jika eTicket record belum tergenerate, buat sekarang via service
        if (! $order->eTicket) {
            $order = $this->midtransService->handlePaymentSuccess($order, 'midtrans');
        }

        $qrData = $order->eTicket->qr_data ?? ('NP-'.$order->order_number);
        $qrImageUri = app(QrCodeService::class)->toPngDataUri($qrData, 8, 3);

        return view('orders.eticket', compact('order', 'qrImageUri'));
    }

    /**
     * Simulasi Pembayaran Sukses Sandbox Midtrans (untuk keperluan demo presentasi)
     */
    public function simulateSuccess($id)
    {
        $order = Order::findOrFail($id);

        // Khusus sekolah harus approved terlebih dahulu
        if ($order->isSchool() && $order->status === 'pending_approval') {
            return redirect()->route('orders.history')->with('error', 'Pengajuan sekolah belum disetujui admin.');
        }

        // Proses sukses dan terbitkan e-ticket di server
        $this->midtransService->handlePaymentSuccess($order, 'midtrans_sandbox');

        return redirect()->route('orders.eticket', $order->id)->with('success', 'Pembayaran Midtrans berhasil diverifikasi! E-ticket resmi telah diterbitkan.');
    }

    /**
     * Webhook Notifikasi Server Midtrans (Callback resmi dari API Midtrans)
     */
    public function handleMidtransNotification(Request $request)
    {
        $payload = $request->all();
        $orderNumber = $payload['order_id'] ?? null;
        $transactionStatus = $payload['transaction_status'] ?? null;
        $fraudStatus = $payload['fraud_status'] ?? null;
        $paymentType = $payload['payment_type'] ?? 'midtrans';
        $transactionId = $payload['transaction_id'] ?? null;

        if (! $orderNumber) {
            return response()->json(['message' => 'Order ID is required'], 400);
        }

        $order = Order::where('order_number', $orderNumber)->first();
        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        // Evaluasi status dari Midtrans
        if ($transactionStatus == 'capture') {
            if ($fraudStatus == 'accept') {
                $this->midtransService->handlePaymentSuccess($order, $paymentType, $transactionId);
            }
        } elseif ($transactionStatus == 'settlement') {
            $this->midtransService->handlePaymentSuccess($order, $paymentType, $transactionId);
        } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
            $order->update(['status' => 'cancelled']);
        } elseif ($transactionStatus == 'pending') {
            $order->update(['status' => 'unpaid']);
        }

        return response()->json(['status' => 'success', 'message' => 'Notification processed successfully']);
    }

    /**
     * Finish Redirect Handler dari Midtrans Snap (Jika Midtrans mengarahkan browser pelanggan ke Finish URL)
     */
    public function handleMidtransFinish(Request $request, ?string $orderNumber = null)
    {
        $orderNumber = $orderNumber ?: ($request->query('order_id') ?? $request->input('order_id'));
        if ($orderNumber) {
            $order = Order::where('order_number', $orderNumber)->first();
            if ($order) {
                if ($order->isPaid()) {
                    return redirect()->route('orders.eticket', $order->id)->with('success', 'Pembayaran berhasil diverifikasi! E-ticket resmi telah diterbitkan.');
                }

                // Periksa status ke Midtrans secara langsung
                $this->midtransService->checkTransactionStatus($order);
                $order->refresh();

                if ($order->isPaid()) {
                    return redirect()->route('orders.eticket', $order->id)->with('success', 'Pembayaran berhasil diverifikasi! E-ticket resmi telah diterbitkan.');
                }

                $statusCode = $request->query('status_code') ?? $request->input('status_code');
                $transactionStatus = $request->query('transaction_status') ?? $request->input('transaction_status');

                if ($statusCode == '200' || in_array($transactionStatus, ['settlement', 'capture'])) {
                    $this->midtransService->handlePaymentSuccess($order, 'midtrans');

                    return redirect()->route('orders.eticket', $order->id)->with('success', 'Pembayaran berhasil diverifikasi! E-ticket resmi telah diterbitkan.');
                }

                return redirect()->route('orders.checkout', $order->id)->with('error', 'Status transaksi saat ini: '.($transactionStatus ?: 'menunggu konfirmasi pembayaran'));
            }
        }

        return redirect()->route('orders.history')->with('success', 'Sesi pembayaran selesai.');
    }

    /**
     * Sinkronisasi Status Transaksi Langsung ke Server Midtrans
     */
    public function checkStatus($id)
    {
        $order = Order::findOrFail($id);
        $this->midtransService->checkTransactionStatus($order);
        $order->refresh();

        if ($order->isPaid()) {
            return redirect()->route('orders.eticket', $order->id)->with('success', 'Pembayaran terkonfirmasi lunas di server Midtrans! E-ticket resmi telah terbit.');
        }

        return redirect()->route('orders.checkout', $order->id)->with('error', 'Pembayaran belum terdeteksi lunas pada sistem Midtrans. Jika sudah membayar via QRIS/VA sandbox, silakan klik tombol Cek Status kembali.');
    }

    /**
     * Hapus Riwayat Pesanan oleh Pelanggan
     * Sesuai ketentuan, hanya pesanan yang sudah lunas (paid) yang dapat dihapus dari riwayat.
     */
    public function destroy($id)
    {
        $order = Order::where('user_id', Auth::id())->findOrFail($id);

        // Hanya izinkan hapus jika sudah lunas
        if ($order->status !== 'paid') {
            return redirect()->route('orders.history')->with('error', 'Hanya pesanan yang sudah lunas yang dapat dihapus dari riwayat.');
        }

        $order->delete();

        return redirect()->route('orders.history')->with('success', 'Riwayat pesanan berhasil dihapus.');
    }
}
