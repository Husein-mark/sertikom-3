<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Revenue;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // 1. Sinkronisasi order berstatus paid ke revenues bila belum ada
        $unrecordedPaidOrders = Order::where('status', 'paid')
            ->whereDoesntHave('revenue')
            ->get();

        foreach ($unrecordedPaidOrders as $order) {
            Revenue::create([
                'source' => 'tiket',
                'title' => 'Pendapatan Pesanan #'.$order->order_number.' ('.($order->isGeneral() ? 'Tiket Masuk' : 'Paket Edukasi').')',
                'amount' => $order->total_price,
                'transaction_date' => $order->created_at ? $order->created_at->toDateString() : now()->toDateString(),
                'order_id' => $order->id,
                'notes' => 'Tercatat otomatis dari order terverifikasi lunas.',
            ]);
        }

        // Statistik Order & Tiket
        $totalOrders = Order::count();
        $paidOrdersCount = Order::where('status', 'paid')->count();
        $pendingSchoolCount = Order::where('type', 'school')->where('status', 'pending_approval')->count();

        // Statistik Pendapatan
        $totalRevenue = Revenue::sum('amount');
        $ticketRevenue = Revenue::where('source', 'tiket')->sum('amount');
        $adminRevenue = Revenue::where('source', '!=', 'tiket')->sum('amount');
        $activeDiscountsCount = Discount::active()->count();

        // Eager Loading untuk pesanan terbaru
        $recentOrders = Order::with(['ticket', 'package', 'latestPayment'])
            ->latest()
            ->take(6)
            ->get();

        // Riwayat pendapatan terbaru
        $recentRevenues = Revenue::with(['user', 'order'])
            ->latest('transaction_date')
            ->latest('id')
            ->take(5)
            ->get();

        // Antrean pengajuan sekolah pending
        $pendingSchools = Order::with(['package'])
            ->where('type', 'school')
            ->where('status', 'pending_approval')
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalOrders',
            'paidOrdersCount',
            'pendingSchoolCount',
            'totalRevenue',
            'ticketRevenue',
            'adminRevenue',
            'activeDiscountsCount',
            'recentOrders',
            'recentRevenues',
            'pendingSchools'
        ));
    }
}
