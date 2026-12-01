<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Revenue;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RevenueAdminController extends Controller
{
    public function index(Request $request): View
    {
        // 1. Sinkronisasi order berstatus paid yang belum tercatat di data pendapatan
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
                'notes' => 'Tercatat otomatis dari transaksi pesanan yang telah lunas.',
            ]);
        }

        // 2. Query filter
        $query = Revenue::with(['user', 'order'])->latest('transaction_date')->latest('id');

        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }

        if ($request->filled('start_date')) {
            $query->where('transaction_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->where('transaction_date', '<=', $request->end_date);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        // 3. Ringkasan Pendapatan
        $totalRevenue = Revenue::sum('amount');
        $ticketRevenue = Revenue::where('source', 'tiket')->sum('amount');
        $adminRevenue = Revenue::where('source', '!=', 'tiket')->sum('amount');

        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $endOfMonth = Carbon::now()->endOfMonth()->toDateString();
        $monthRevenue = Revenue::whereBetween('transaction_date', [$startOfMonth, $endOfMonth])->sum('amount');

        $revenues = $query->paginate(15)->withQueryString();
        $sources = Revenue::getSources();

        return view('admin.revenues.index', compact(
            'revenues',
            'totalRevenue',
            'ticketRevenue',
            'adminRevenue',
            'monthRevenue',
            'sources'
        ));
    }

    public function create(): View
    {
        $sources = Revenue::getSources();
        // Hapus 'tiket' dari pilihan input manual admin agar pencatatan manual khusus untuk pendapatan yang dihasilkan admin
        unset($sources['tiket']);

        return view('admin.revenues.create', compact('sources'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'source' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1000'],
            'transaction_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'source.required' => 'Sumber pendapatan wajib dipilih.',
            'title.required' => 'Uraian / judul pendapatan wajib diisi.',
            'amount.required' => 'Nominal pendapatan wajib diisi.',
            'amount.min' => 'Nominal pendapatan minimal IDR 1.000.',
            'transaction_date.required' => 'Tanggal pendapatan wajib ditentukan.',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('revenue_receipts', 'public');
        }

        Revenue::create([
            'source' => $validated['source'],
            'title' => $validated['title'],
            'amount' => $validated['amount'],
            'transaction_date' => $validated['transaction_date'],
            'user_id' => Auth::id(),
            'notes' => $validated['notes'] ?? null,
            'attachment' => $attachmentPath,
        ]);

        return redirect()->route('admin.revenues.index')->with('success', 'Pendapatan sebesar IDR '.number_format($validated['amount'], 0, ',', '.').' berhasil dicatat.');
    }

    public function edit(int|string $id): View
    {
        $revenue = Revenue::findOrFail($id);
        $sources = Revenue::getSources();

        return view('admin.revenues.edit', compact('revenue', 'sources'));
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $revenue = Revenue::findOrFail($id);

        $validated = $request->validate([
            'source' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1000'],
            'transaction_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        if ($request->hasFile('attachment')) {
            if ($revenue->attachment && Storage::disk('public')->exists($revenue->attachment)) {
                Storage::disk('public')->delete($revenue->attachment);
            }
            $revenue->attachment = $request->file('attachment')->store('revenue_receipts', 'public');
        }

        $revenue->update([
            'source' => $validated['source'],
            'title' => $validated['title'],
            'amount' => $validated['amount'],
            'transaction_date' => $validated['transaction_date'],
            'notes' => $validated['notes'] ?? null,
            'attachment' => $revenue->attachment,
        ]);

        return redirect()->route('admin.revenues.index')->with('success', 'Data pendapatan berhasil diperbarui.');
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $revenue = Revenue::findOrFail($id);

        if ($revenue->attachment && Storage::disk('public')->exists($revenue->attachment)) {
            Storage::disk('public')->delete($revenue->attachment);
        }

        $revenue->delete();

        return redirect()->route('admin.revenues.index')->with('success', 'Catatan pendapatan berhasil dihapus.');
    }

    /**
     * Ekspor Laporan Pendapatan ke file CSV
     */
    public function export(Request $request): StreamedResponse
    {
        $query = Revenue::with(['user', 'order'])->latest('transaction_date')->latest('id');

        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }
        if ($request->filled('start_date')) {
            $query->where('transaction_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('transaction_date', '<=', $request->end_date);
        }

        $revenues = $query->get();

        $filename = 'Laporan_Pendapatan_TheNicePark_'.date('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->stream(function () use ($revenues) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Tanggal', 'Sumber Pendapatan', 'Uraian / Keterangan', 'Nominal (IDR)', 'Dicatat Oleh', 'Catatan']);

            foreach ($revenues as $r) {
                fputcsv($handle, [
                    $r->id,
                    $r->transaction_date ? $r->transaction_date->format('Y-m-d') : '-',
                    $r->getSourceLabel(),
                    $r->title,
                    $r->amount,
                    $r->user ? $r->user->name : 'Sistem Penjualan Tiket',
                    $r->notes ?? '-',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
