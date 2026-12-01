<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Discount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DiscountAdminController extends Controller
{
    public function index(Request $request): View
    {
        $query = Discount::withCount('orders')->latest();

        if ($request->filled('type') && in_array($request->type, ['fixed', 'percentage'])) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($request->filled('mode')) {
            if ($request->mode === 'automatic') {
                $query->where('is_automatic', true);
            } elseif ($request->mode === 'voucher') {
                $query->where('is_automatic', false);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $discounts = $query->paginate(15)->withQueryString();

        $totalDiscounts = Discount::count();
        $activeVouchersCount = Discount::active()->whereNotNull('code')->count();
        $automaticRulesCount = Discount::active()->where('is_automatic', true)->count();
        $totalUsageCount = Discount::sum('used_count');

        return view('admin.discounts.index', compact(
            'discounts',
            'totalDiscounts',
            'activeVouchersCount',
            'automaticRulesCount',
            'totalUsageCount'
        ));
    }

    public function create(): View
    {
        return view('admin.discounts.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', 'unique:discounts,code'],
            'type' => ['required', 'in:fixed,percentage'],
            'value' => ['required', 'integer', 'min:1'],
            'min_purchase' => ['required', 'integer', 'min:0'],
            'max_discount' => ['nullable', 'integer', 'min:1'],
            'is_automatic' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];

        if ($request->type === 'percentage') {
            $rules['value'][] = 'max:100';
        }

        $validated = $request->validate($rules, [
            'name.required' => 'Nama promo / aturan diskon wajib diisi.',
            'code.unique' => 'Kode voucher ini sudah digunakan, silakan pilih kode lain.',
            'value.required' => 'Nilai potongan wajib diisi.',
            'value.max' => 'Persentase diskon maksimal 100%.',
            'min_purchase.required' => 'Minimal pembelian wajib ditentukan (bisa diisi 0 jika tanpa batas).',
            'end_date.after_or_equal' => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
        ]);

        $code = ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : null;
        $isAutomatic = $request->boolean('is_automatic');

        // Jika tidak ada kode, jadikan otomatis
        if (empty($code)) {
            $isAutomatic = true;
        }

        Discount::create([
            'name' => $validated['name'],
            'code' => $code,
            'type' => $validated['type'],
            'value' => $validated['value'],
            'min_purchase' => $validated['min_purchase'],
            'max_discount' => $validated['max_discount'] ?? null,
            'is_automatic' => $isAutomatic,
            'is_active' => $request->boolean('is_active', true),
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'used_count' => 0,
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->route('admin.discounts.index')->with('success', 'Aturan diskon / voucher promo berhasil dibuat.');
    }

    public function edit(int|string $id): View
    {
        $discount = Discount::findOrFail($id);

        return view('admin.discounts.edit', compact('discount'));
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $discount = Discount::findOrFail($id);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', 'unique:discounts,code,'.$discount->id],
            'type' => ['required', 'in:fixed,percentage'],
            'value' => ['required', 'integer', 'min:1'],
            'min_purchase' => ['required', 'integer', 'min:0'],
            'max_discount' => ['nullable', 'integer', 'min:1'],
            'is_automatic' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];

        if ($request->type === 'percentage') {
            $rules['value'][] = 'max:100';
        }

        $validated = $request->validate($rules);

        $code = ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : null;
        $isAutomatic = $request->boolean('is_automatic');

        if (empty($code)) {
            $isAutomatic = true;
        }

        $discount->update([
            'name' => $validated['name'],
            'code' => $code,
            'type' => $validated['type'],
            'value' => $validated['value'],
            'min_purchase' => $validated['min_purchase'],
            'max_discount' => $validated['max_discount'] ?? null,
            'is_automatic' => $isAutomatic,
            'is_active' => $request->boolean('is_active', true),
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->route('admin.discounts.index')->with('success', 'Aturan diskon / voucher berhasil diperbarui.');
    }

    public function toggleStatus(int|string $id): RedirectResponse
    {
        $discount = Discount::findOrFail($id);
        $discount->update(['is_active' => ! $discount->is_active]);

        $statusText = $discount->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.discounts.index')->with('success', "Promo / Aturan Diskon \"{$discount->name}\" berhasil {$statusText}.");
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $discount = Discount::findOrFail($id);
        $discount->delete();

        return redirect()->route('admin.discounts.index')->with('success', "Aturan diskon \"{$discount->name}\" berhasil dihapus.");
    }
}
