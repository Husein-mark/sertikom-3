@extends('layouts.admin')

@section('title', 'Catat Pendapatan Baru')
@section('page-title', 'Catat Pendapatan')

@section('content')
<div class="dash-page-container">
<div class="page-header">
    <div>
        <h1 class="page-title">Catat Pendapatan Baru</h1>
        <p class="page-subtitle">Formulir pencatatan pemasukan yang dihasilkan oleh admin (sewa booth, parkir, merchandise, sponsor).</p>
    </div>
    <a href="{{ route('admin.revenues.index') }}" class="btn btn-secondary btn-sm">Batal &amp; Kembali</a>
</div>

<div style="max-width: 720px;">
    <div class="card">
        <form action="{{ route('admin.revenues.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <!-- Sumber Pendapatan -->
            <div class="form-group">
                <label class="form-label" for="source">Sumber Pendapatan *</label>
                <select id="source" name="source" class="form-control" required>
                    <option value="">-- Pilih Sumber Pendapatan --</option>
                    @foreach($sources as $key => $lbl)
                        <option value="{{ $key }}" {{ old('source') === $key ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
                @error('source')
                    <div style="color: #f87171; font-size: 0.78rem; margin-top: 0.35rem;">{{ $message }}</div>
                @enderror
            </div>

            <!-- Judul & Nominal -->
            <div class="grid-2" style="gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="title">Uraian / Judul Pendapatan *</label>
                    <input type="text" id="title" name="title" class="form-control" placeholder="Contoh: Sewa Tenant Foodcourt Bulan Berjalan" value="{{ old('title') }}" required />
                    @error('title')
                        <div style="color: #f87171; font-size: 0.78rem; margin-top: 0.35rem;">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="amount">Nominal Pendapatan (IDR) *</label>
                    <input type="number" id="amount" name="amount" class="form-control" placeholder="1500000" min="1000" value="{{ old('amount') }}" required />
                    @error('amount')
                        <div style="color: #f87171; font-size: 0.78rem; margin-top: 0.35rem;">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="grid-2" style="gap: 1rem;">
                <!-- Tanggal Transaksi -->
                <div class="form-group">
                    <label class="form-label" for="transaction_date">Tanggal Penerimaan *</label>
                    <input type="date" id="transaction_date" name="transaction_date" class="form-control" value="{{ old('transaction_date', date('Y-m-d')) }}" required />
                    @error('transaction_date')
                        <div style="color: #f87171; font-size: 0.78rem; margin-top: 0.35rem;">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Bukti Transaksi -->
                <div class="form-group">
                    <label class="form-label" for="attachment">Bukti Pembayaran / Nota / Kwitansi (Opsional)</label>
                    <input type="file" id="attachment" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf" />
                    <div style="font-size: 0.72rem; color: #a5a5b5; margin-top: 0.25rem;">Format JPG, PNG, atau PDF (maks 5MB).</div>
                    @error('attachment')
                        <div style="color: #f87171; font-size: 0.78rem; margin-top: 0.35rem;">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <!-- Catatan Tambahan -->
            <div class="form-group">
                <label class="form-label" for="notes">Keterangan / Rincian Tambahan</label>
                <textarea id="notes" name="notes" class="form-control" rows="3" placeholder="Informasi seperti nama penyewa, nomor stan/booth, atau rincian perjanjian...">{{ old('notes') }}</textarea>
                @error('notes')
                    <div style="color: #f87171; font-size: 0.78rem; margin-top: 0.35rem;">{{ $message }}</div>
                @enderror
            </div>

            <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary">Simpan Pendapatan</button>
                <a href="{{ route('admin.revenues.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
</div>
@endsection
