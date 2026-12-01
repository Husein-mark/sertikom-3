@extends('layouts.admin')

@section('title', 'Buat Aturan Diskon / Voucher Baru')
@section('page-title', 'Tambah Diskon & Voucher')

@section('content')
<div class="dash-page-container">
<div class="page-header">
    <div>
        <h1 class="page-title">Buat Aturan Diskon / Voucher Baru</h1>
        <p class="page-subtitle">Atur skema diskon otomatis (misal pembelian &gt; 60rb) atau voucher promo khusus pembeli.</p>
    </div>
    <a href="{{ route('admin.discounts.index') }}" class="btn btn-secondary btn-sm">Batal &amp; Kembali</a>
</div>

<div style="max-width: 760px;">
    <div class="card">
        <form action="{{ route('admin.discounts.store') }}" method="POST">
            @csrf

            <!-- Nama Promo -->
            <div class="form-group">
                <label class="form-label" for="name">Nama Aturan Diskon / Judul Promo *</label>
                <input type="text" id="name" name="name" class="form-control" placeholder="Contoh: Promo Spesial Belanja Lebih Dari 60Rb" value="{{ old('name') }}" required />
                @error('name')
                    <div style="color: #f87171; font-size: 0.78rem; margin-top: 0.35rem;">{{ $message }}</div>
                @enderror
            </div>

            <!-- Mekanisme: Kode Voucher atau Otomatis -->
            <div class="grid-2" style="gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="code">Kode Voucher (Kosongkan jika Diskon Otomatis)</label>
                    <input type="text" id="code" name="code" class="form-control" placeholder="Contoh: HEMAT60" value="{{ old('code') }}" style="text-transform: uppercase; font-family: 'JetBrains Mono', monospace;" />
                    <div style="font-size: 0.72rem; color: #a5a5b5; margin-top: 0.25rem;">Jika diisi, pembeli harus mengetik kode ini saat pesan tiket.</div>
                    @error('code')
                        <div style="color: #f87171; font-size: 0.78rem; margin-top: 0.35rem;">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group" style="display: flex; flex-direction: column; justify-content: center;">
                    <label class="form-label">Mekanisme Penerapan</label>
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; color: #fbbf24; font-size: 0.85rem; font-weight: 600; margin-top: 0.35rem;">
                        <input type="checkbox" name="is_automatic" value="1" id="is_automatic" {{ old('is_automatic') ? 'checked' : '' }} />
                        Jadikan Diskon Otomatis (Tanpa Perlu Kode)
                    </label>
                    <div style="font-size: 0.72rem; color: #a5a5b5; margin-top: 0.25rem;">
                        Otomatis memotong tagihan jika total belanja mencapai batas minimal.
                    </div>
                </div>
            </div>

            <!-- Tipe Diskon & Nilai Potongan -->
            <div class="grid-2" style="gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="type">Tipe Potongan Harga *</label>
                    <select id="type" name="type" class="form-control" required onchange="toggleMaxDiscount()">
                        <option value="fixed" {{ old('type') === 'fixed' ? 'selected' : '' }}>Nominal Tetap Rupiah (Contoh: Potongan Rp 10.000)</option>
                        <option value="percentage" {{ old('type') === 'percentage' ? 'selected' : '' }}>Persentase % (Contoh: Diskon 10%)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="value" id="value-label">Nilai Potongan (IDR / %) *</label>
                    <input type="number" id="value" name="value" class="form-control" placeholder="10000" min="1" value="{{ old('value', 10000) }}" required />
                    @error('value')
                        <div style="color: #f87171; font-size: 0.78rem; margin-top: 0.35rem;">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <!-- Syarat Minimal Pembelian & Maksimal Diskon -->
            <div class="grid-2" style="gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="min_purchase">Minimal Belanja (IDR) *</label>
                    <input type="number" id="min_purchase" name="min_purchase" class="form-control" placeholder="60000" min="0" value="{{ old('min_purchase', 60000) }}" required />
                    <div style="font-size: 0.72rem; color: #38bdf8; margin-top: 0.25rem;">Preset: 60.000 (hanya berlaku jika pembeli belanja &ge; Rp 60.000).</div>
                    @error('min_purchase')
                        <div style="color: #f87171; font-size: 0.78rem; margin-top: 0.35rem;">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group" id="max-discount-group">
                    <label class="form-label" for="max_discount">Maksimal Diskon (IDR) (Khusus Persen)</label>
                    <input type="number" id="max_discount" name="max_discount" class="form-control" placeholder="25000" min="1" value="{{ old('max_discount') }}" />
                    <div style="font-size: 0.72rem; color: #a5a5b5; margin-top: 0.25rem;">Batas maksimal pemotongan jika menggunakan tipe persentase.</div>
                </div>
            </div>

            <!-- Periode & Batas Kuota -->
            <div class="grid-2" style="gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="start_date">Tanggal Mulai Berlaku</label>
                    <input type="date" id="start_date" name="start_date" class="form-control" value="{{ old('start_date', date('Y-m-d')) }}" />
                </div>

                <div class="form-group">
                    <label class="form-label" for="end_date">Tanggal Berakhir</label>
                    <input type="date" id="end_date" name="end_date" class="form-control" value="{{ old('end_date') }}" />
                    <div style="font-size: 0.72rem; color: #a5a5b5; margin-top: 0.25rem;">Kosongkan jika berlaku tanpa batas waktu.</div>
                </div>
            </div>

            <div class="grid-2" style="gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="usage_limit">Batas Kuota Pemakaian (Kali)</label>
                    <input type="number" id="usage_limit" name="usage_limit" class="form-control" placeholder="100" min="1" value="{{ old('usage_limit') }}" />
                    <div style="font-size: 0.72rem; color: #a5a5b5; margin-top: 0.25rem;">Kosongkan jika kuota tak terbatas.</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="is_active">Status Awal</label>
                    <select id="is_active" name="is_active" class="form-control">
                        <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>Aktif (Dapat Digunakan Langsung)</option>
                        <option value="0" {{ old('is_active') == '0' ? 'selected' : '' }}>Non-aktif (Draft)</option>
                    </select>
                </div>
            </div>

            <!-- Deskripsi -->
            <div class="form-group">
                <label class="form-label" for="description">Deskripsi / Syarat &amp; Ketentuan Promo</label>
                <textarea id="description" name="description" class="form-control" rows="3" placeholder="Contoh: Dapatkan potongan Rp 10.000 untuk pembelian tiket umum di atas Rp 60.000.">{{ old('description') }}</textarea>
            </div>

            <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary">Simpan Aturan Diskon / Voucher</button>
                <a href="{{ route('admin.discounts.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
</div>

@push('scripts')
<script>
    function toggleMaxDiscount() {
        const type = document.getElementById('type').value;
        const maxGroup = document.getElementById('max-discount-group');
        const valLabel = document.getElementById('value-label');
        if (type === 'percentage') {
            maxGroup.style.opacity = '1';
            valLabel.textContent = 'Persentase Diskon (1 - 100 %) *';
        } else {
            maxGroup.style.opacity = '0.5';
            valLabel.textContent = 'Nominal Potongan (IDR) *';
        }
    }

    document.addEventListener('DOMContentLoaded', toggleMaxDiscount);
</script>
@endpush
@endsection
