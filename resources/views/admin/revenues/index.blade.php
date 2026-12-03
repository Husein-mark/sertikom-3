@extends('layouts.admin')

@section('title', 'Manajemen Pendapatan Admin')
@section('page-title', 'Pendapatan & Penerimaan Kas')

@section('content')
<div class="dash-page-container">
    <div class="page-header" style="margin-bottom: 1.75rem;">
        <div>
            <h1 class="page-title">Pencatatan Pendapatan</h1>
            <p class="page-subtitle">Kelola dan pantau seluruh pendapatan yang dihasilkan oleh admin (sewa booth tenant, parkir, merchandise, sponsorship) dan penjualan tiket masuk.</p>
        </div>
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
            <a href="{{ route('admin.revenues.export', request()->query()) }}" class="btn btn-secondary btn-sm" title="Unduh data dalam format CSV">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align: middle; margin-right: 4px;">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                </svg>
                Ekspor CSV
            </a>
            <a href="{{ route('admin.revenues.create') }}" class="btn btn-primary btn-sm">
                <span>+</span> Catat Pendapatan Baru
            </a>
        </div>
    </div>

    <!-- REVENUE OVERVIEW CARDS -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 1.25rem; margin-bottom: 1.75rem;">
        <!-- 1. Total Seluruh Pendapatan -->
        <div class="card" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.12) 0%, rgba(5, 150, 105, 0.03) 100%); border-left: 4px solid #10b981; padding: 1.5rem;">
            <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.06em; color: #a5a5b5; margin-bottom: 0.35rem; display: flex; justify-content: space-between;">
                <span>Total Seluruh Pendapatan</span>
                <span style="color: #34d399; font-weight: 700;">TOTAL</span>
            </div>
            <div style="font-family: 'Wix Madefor Display', sans-serif; font-size: 1.6rem; font-weight: 800; color: #ffffff;">
                IDR {{ number_format($totalRevenue, 0, ',', '.') }}
            </div>
            <div style="font-size: 0.72rem; color: #a5a5b5; margin-top: 0.4rem;">
                Akumulasi seluruh pemasukan terverifikasi
            </div>
        </div>

        <!-- 2. Pendapatan Dihasilkan Admin -->
        <div class="card" style="background: linear-gradient(135deg, rgba(56, 189, 248, 0.1) 0%, rgba(14, 165, 233, 0.02) 100%); border-left: 4px solid #38bdf8; padding: 1.5rem;">
            <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.06em; color: #a5a5b5; margin-bottom: 0.35rem; display: flex; justify-content: space-between;">
                <span>Dihasilkan Admin</span>
                <span style="color: #38bdf8; font-weight: 700;">ADMIN</span>
            </div>
            <div style="font-family: 'Wix Madefor Display', sans-serif; font-size: 1.6rem; font-weight: 800; color: #38bdf8;">
                IDR {{ number_format($adminRevenue, 0, ',', '.') }}
            </div>
            <div style="font-size: 0.72rem; color: #a5a5b5; margin-top: 0.4rem;">
                Sewa booth, parkir, merchandise &amp; sponsor
            </div>
        </div>

        <!-- 3. Pendapatan Tiket -->
        <div class="card" style="border-left: 4px solid #fbbf24; padding: 1.5rem;">
            <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.06em; color: #a5a5b5; margin-bottom: 0.35rem; display: flex; justify-content: space-between;">
                <span>Penjualan Tiket Masuk</span>
                <span style="color: #fbbf24; font-weight: 700;">TIKET</span>
            </div>
            <div style="font-family: 'Wix Madefor Display', sans-serif; font-size: 1.6rem; font-weight: 800; color: #ffffff;">
                IDR {{ number_format($ticketRevenue, 0, ',', '.') }}
            </div>
            <div style="font-size: 0.72rem; color: #a5a5b5; margin-top: 0.4rem;">
                Tiket umum &amp; reservasi kunjungan sekolah
            </div>
        </div>

        <!-- 4. Pendapatan Bulan Ini -->
        <div class="card" style="border-left: 4px solid #a855f7; padding: 1.5rem;">
            <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.06em; color: #a5a5b5; margin-bottom: 0.35rem; display: flex; justify-content: space-between;">
                <span>Bulan Berjalan</span>
                <span style="color: #c084fc; font-weight: 700;">BULAN INI</span>
            </div>
            <div style="font-family: 'Wix Madefor Display', sans-serif; font-size: 1.6rem; font-weight: 800; color: #c084fc;">
                IDR {{ number_format($monthRevenue, 0, ',', '.') }}
            </div>
            <div style="font-size: 0.72rem; color: #a5a5b5; margin-top: 0.4rem;">
                Pemasukan selama bulan berjalan
            </div>
        </div>
    </div>

    <!-- FILTER BAR -->
    <form action="{{ route('admin.revenues.index') }}" method="GET" class="filter-bar" style="background: #0d0e13; border: 1px solid #1c1e28; border-radius: 8px; padding: 1rem 1.25rem; display: flex; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 1.5rem; align-items: center;">
        <input type="text" name="search" class="form-control" placeholder="Cari uraian / catatan..." value="{{ request('search') }}" style="max-width: 240px;" />

        <select name="source" class="form-control" style="max-width: 230px;">
            <option value="">Semua Sumber Pendapatan</option>
            @foreach($sources as $key => $lbl)
                <option value="{{ $key }}" {{ request('source') === $key ? 'selected' : '' }}>{{ $lbl }}</option>
            @endforeach
        </select>

        <input type="date" name="start_date" class="form-control" title="Tanggal Mulai" value="{{ request('start_date') }}" style="max-width: 155px;" />
        <input type="date" name="end_date" class="form-control" title="Tanggal Sampai" value="{{ request('end_date') }}" style="max-width: 155px;" />

        <button type="submit" class="btn btn-primary btn-sm">Terapkan Filter</button>
        @if(request()->hasAny(['search', 'source', 'start_date', 'end_date']))
            <a href="{{ route('admin.revenues.index') }}" class="btn btn-secondary btn-sm">Reset</a>
        @endif
    </form>

    <!-- DATA TABLE -->
    <div class="table-wrapper" style="border: 1px solid #1c1e28; border-radius: 8px; overflow: hidden;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tgl Transaksi</th>
                    <th>Sumber Pendapatan</th>
                    <th>Uraian / Keterangan</th>
                    <th>Nominal (IDR)</th>
                    <th>Pencatat</th>
                    <th>Lampiran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($revenues as $rev)
                    <tr>
                        <td style="font-family: 'JetBrains Mono', monospace; font-size: 0.8rem; color: #a5a5b5; white-space: nowrap;">
                            {{ $rev->transaction_date ? $rev->transaction_date->format('d M Y') : '-' }}
                        </td>
                        <td>
                            @if($rev->source === 'tiket')
                                <span class="status-badge paid" style="background: rgba(251, 191, 36, 0.15); color: #fbbf24; border-color: rgba(251, 191, 36, 0.3);">
                                    &bull; {{ $rev->getSourceLabel() }}
                                </span>
                            @else
                                <span class="status-badge paid" style="background: rgba(56, 189, 248, 0.15); color: #38bdf8; border-color: rgba(56, 189, 248, 0.3);">
                                    &bull; {{ $rev->getSourceLabel() }}
                                </span>
                            @endif
                        </td>
                        <td>
                            <div style="font-weight: 600; color: #ffffff; font-size: 0.85rem;">
                                {{ $rev->title }}
                            </div>
                            @if($rev->notes)
                                <div style="font-size: 0.73rem; color: #94a3b8; margin-top: 2px;">
                                    {{ $rev->notes }}
                                </div>
                            @endif
                        </td>
                        <td style="font-family: 'Wix Madefor Display', sans-serif; font-weight: 700; white-space: nowrap; font-size: 0.92rem; color: #34d399;">
                            + IDR {{ number_format($rev->amount, 0, ',', '.') }}
                        </td>
                        <td>
                            <span style="font-size: 0.78rem; color: #94a3b8;">
                                {{ $rev->user ? $rev->user->name : ($rev->order_id ? 'Midtrans Gateway' : 'Admin') }}
                            </span>
                        </td>
                        <td>
                            @if($rev->attachment)
                                <a href="{{ asset('storage/' . $rev->attachment) }}" target="_blank" class="btn btn-secondary btn-sm" style="padding: 0.2rem 0.5rem; font-size: 0.72rem;">
                                    Lihat Bukti
                                </a>
                            @else
                                <span style="font-size: 0.72rem; color: #64748b;">-</span>
                            @endif
                        </td>
                        <td>
                            <div style="display: flex; gap: 0.35rem;">
                                <a href="{{ route('admin.revenues.edit', $rev->id) }}" class="btn btn-secondary btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;">
                                    Edit
                                </a>
                                <form id="delete-revenue-{{ $rev->id }}" action="{{ route('admin.revenues.destroy', $rev->id) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="btn btn-secondary btn-sm" style="padding: 0.25rem 0.5rem; font-size: 0.75rem; color: #f87171; border-color: rgba(239,68,68,0.3);"
                                        onclick="confirmDelete('delete-revenue-{{ $rev->id }}', '{{ addslashes($rev->title) }}')">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 2.5rem 1rem; color: #94a3b8;">
                            Belum ada catatan pendapatan yang sesuai dengan filter pencarian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 1.5rem;">
        {{ $revenues->links() }}
    </div>
</div>
@endsection
