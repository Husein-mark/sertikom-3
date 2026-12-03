@extends('layouts.admin')

@section('title', 'Aturan Diskon & Voucher Promo')
@section('page-title', 'Manajemen Diskon & Voucher')

@section('content')
<div class="dash-page-container">
<div class="page-header">
    <div>
        <h1 class="page-title">Aturan Diskon &amp; Kode Voucher</h1>
        <p class="page-subtitle">Atur skema diskon otomatis (misal pembelian minimal Rp 60.000) atau kode voucher promo yang dapat diklaim pembeli.</p>
    </div>
    <a href="{{ route('admin.discounts.create') }}" class="btn btn-primary btn-sm">
        <span>+</span> Buat Diskon / Voucher Baru
    </a>
</div>

<!-- STATS CARDS -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <div class="card" style="border-left: 4px solid #38bdf8;">
        <div style="font-size: 0.75rem; text-transform: uppercase; color: #a5a5b5; margin-bottom: 0.35rem;">Total Program Diskon</div>
        <div style="font-family: 'Wix Madefor Display', sans-serif; font-size: 1.6rem; font-weight: 800; color: #ffffff;">
            {{ $totalDiscounts }} Promo
        </div>
        <div style="font-size: 0.72rem; color: #a5a5b5; margin-top: 0.35rem;">Semua aturan diskon &amp; voucher</div>
    </div>

    <div class="card" style="border-left: 4px solid #10b981;">
        <div style="font-size: 0.75rem; text-transform: uppercase; color: #a5a5b5; margin-bottom: 0.35rem;">Voucher Aktif</div>
        <div style="font-family: 'Wix Madefor Display', sans-serif; font-size: 1.6rem; font-weight: 800; color: #34d399;">
            {{ $activeVouchersCount }} Kode
        </div>
        <div style="font-size: 0.72rem; color: #a5a5b5; margin-top: 0.35rem;">Dapat diklaim dengan kode voucher</div>
    </div>

    <div class="card" style="border-left: 4px solid #fbbf24;">
        <div style="font-size: 0.75rem; text-transform: uppercase; color: #a5a5b5; margin-bottom: 0.35rem;">Diskon Otomatis</div>
        <div style="font-family: 'Wix Madefor Display', sans-serif; font-size: 1.6rem; font-weight: 800; color: #fbbf24;">
            {{ $automaticRulesCount }} Aturan
        </div>
        <div style="font-size: 0.72rem; color: #a5a5b5; margin-top: 0.35rem;">Langsung terpasang jika min. belanja tercapai</div>
    </div>

    <div class="card" style="border-left: 4px solid #a855f7;">
        <div style="font-size: 0.75rem; text-transform: uppercase; color: #a5a5b5; margin-bottom: 0.35rem;">Total Klaim / Pakai</div>
        <div style="font-family: 'Wix Madefor Display', sans-serif; font-size: 1.6rem; font-weight: 800; color: #c084fc;">
            {{ $totalUsageCount }} Kali
        </div>
        <div style="font-size: 0.72rem; color: #a5a5b5; margin-top: 0.35rem;">Digunakan dalam transaksi pembeli</div>
    </div>
</div>

<!-- FILTER BAR -->
<form action="{{ route('admin.discounts.index') }}" method="GET" class="filter-bar" style="display: flex; gap: 0.65rem; flex-wrap: wrap; margin-bottom: 1.25rem;">
    <input type="text" name="search" class="form-control" placeholder="Cari nama atau kode promo..." value="{{ request('search') }}" style="max-width: 250px;" />

    <select name="mode" class="form-control" style="max-width: 180px;">
        <option value="">Semua Mekanisme</option>
        <option value="voucher" {{ request('mode') === 'voucher' ? 'selected' : '' }}>Kode Voucher</option>
        <option value="automatic" {{ request('mode') === 'automatic' ? 'selected' : '' }}>Diskon Otomatis</option>
    </select>

    <select name="type" class="form-control" style="max-width: 170px;">
        <option value="">Semua Tipe Nilai</option>
        <option value="fixed" {{ request('type') === 'fixed' ? 'selected' : '' }}>Nominal Tetap (Rp)</option>
        <option value="percentage" {{ request('type') === 'percentage' ? 'selected' : '' }}>Persentase (%)</option>
    </select>

    <select name="status" class="form-control" style="max-width: 150px;">
        <option value="">Semua Status</option>
        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Non-aktif</option>
    </select>

    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    @if(request()->hasAny(['search', 'mode', 'type', 'status']))
        <a href="{{ route('admin.discounts.index') }}" class="btn btn-secondary btn-sm">Reset</a>
    @endif
</form>

<!-- DATA TABLE -->
<div class="table-wrapper">
    <table class="data-table">
        <thead>
            <tr>
                <th>Kode / Nama Promo</th>
                <th>Mekanisme</th>
                <th>Besaran Diskon</th>
                <th>Min. Belanja</th>
                <th>Masa Berlaku</th>
                <th>Penggunaan</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($discounts as $d)
                <tr>
                    <td>
                        <div style="font-weight: 700; color: #ffffff; font-size: 0.88rem;">
                            {{ $d->name }}
                        </div>
                        @if($d->code)
                            <div style="font-family: 'JetBrains Mono', monospace; font-size: 0.78rem; color: #38bdf8; margin-top: 2px;">
                                Kode: <span style="background: rgba(56, 189, 248, 0.12); padding: 2px 6px; border-radius: 4px; border: 1px dashed rgba(56, 189, 248, 0.4); font-weight: 700;">{{ $d->code }}</span>
                            </div>
                        @endif
                        @if($d->description)
                            <div style="font-size: 0.72rem; color: #94a3b8; margin-top: 3px;">
                                {{ $d->description }}
                            </div>
                        @endif
                    </td>
                    <td>
                        @if($d->is_automatic)
                            <span class="status-badge paid" style="background: rgba(251, 191, 36, 0.12); color: #fbbf24; border-color: rgba(251, 191, 36, 0.3);">
                                &bull; Otomatis
                            </span>
                        @else
                            <span class="status-badge pending" style="background: rgba(56, 189, 248, 0.12); color: #38bdf8; border-color: rgba(56, 189, 248, 0.3);">
                                &bull; Kode Voucher
                            </span>
                        @endif
                    </td>
                    <td>
                        <div style="font-family: 'Wix Madefor Display', sans-serif; font-weight: 700; color: #34d399; font-size: 0.95rem;">
                            {{ $d->getDiscountLabel() }}
                        </div>
                        @if($d->type === 'percentage' && $d->max_discount)
                            <div style="font-size: 0.7rem; color: #94a3b8;">
                                Maks. IDR {{ number_format($d->max_discount, 0, ',', '.') }}
                            </div>
                        @endif
                    </td>
                    <td>
                        <span style="font-weight: 600; color: {{ $d->min_purchase > 0 ? '#ffffff' : '#94a3b8' }}; font-size: 0.85rem;">
                            {{ $d->min_purchase > 0 ? 'IDR ' . number_format($d->min_purchase, 0, ',', '.') : 'Tanpa Minimum' }}
                        </span>
                        @if($d->min_purchase >= 60000)
                            <div style="font-size: 0.68rem; color: #38bdf8;">(Aturan &ge; 60rb)</div>
                        @endif
                    </td>
                    <td style="font-size: 0.75rem; color: #a5a5b5; white-space: nowrap;">
                        @if($d->start_date && $d->end_date)
                            {{ $d->start_date->format('d M') }} s/d {{ $d->end_date->format('d M Y') }}
                        @elseif($d->end_date)
                            Sampai {{ $d->end_date->format('d M Y') }}
                        @else
                            <span style="color: #34d399;">Berlaku Seterusnya</span>
                        @endif
                    </td>
                    <td style="font-size: 0.8rem; color: #ffffff;">
                        <strong>{{ $d->used_count }}</strong>
                        <span style="color: #64748b;">/ {{ $d->usage_limit ? $d->usage_limit : '&infin;' }}</span>
                    </td>
                    <td>
                        <form action="{{ route('admin.discounts.toggle', $d->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm" style="padding: 0.2rem 0.55rem; font-size: 0.72rem; {{ $d->is_active ? 'color: #34d399; border-color: rgba(52, 211, 153, 0.4);' : 'color: #f87171; border-color: rgba(239, 68, 68, 0.4);' }}">
                                {{ $d->is_active ? '● Aktif' : '○ Non-aktif' }}
                            </button>
                        </form>
                    </td>
                    <td>
                        <div style="display: flex; gap: 0.35rem;">
                            <a href="{{ route('admin.discounts.edit', $d->id) }}" class="btn btn-secondary btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;">
                                Edit
                            </a>
                            <form id="delete-discount-{{ $d->id }}" action="{{ route('admin.discounts.destroy', $d->id) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="button" class="btn btn-secondary btn-sm" style="padding: 0.25rem 0.5rem; font-size: 0.75rem; color: #f87171; border-color: rgba(239,68,68,0.3);"
                                    onclick="confirmDelete('delete-discount-{{ $d->id }}', '{{ addslashes($d->name) }}')">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 2.5rem 1rem; color: #94a3b8;">
                        Belum ada aturan diskon atau voucher yang terdaftar.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top: 1.25rem;">
    {{ $discounts->links() }}
</div>
</div>
@endsection
