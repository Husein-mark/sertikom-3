@extends('layouts.admin')

@section('title', 'Edit Data Pendapatan')
@section('page-title', 'Edit Pendapatan')

@section('content')
<div class="dash-page-container">
<div class="page-header">
    <div>
        <h1 class="page-title">Edit Data Pendapatan</h1>
        <p class="page-subtitle">Perbarui catatan pendapatan #{{ $revenue->id }}</p>
    </div>
    <a href="{{ route('admin.revenues.index') }}" class="btn btn-secondary btn-sm">Batal &amp; Kembali</a>
</div>

<div style="max-width: 720px;">
    <div class="card">
        <form action="{{ route('admin.revenues.update', $revenue->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <!-- Sumber Pendapatan -->
            <div class="form-group">
                <label class="form-label" for="source">Sumber Pendapatan *</label>
                <select id="source" name="source" class="form-control" required>
                    @foreach($sources as $key => $lbl)
                        <option value="{{ $key }}" {{ old('source', $revenue->source) === $key ? 'selected' : '' }}>{{ $lbl }}</option>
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
                    <input type="text" id="title" name="title" class="form-control" value="{{ old('title', $revenue->title) }}" required />
                    @error('title')
                        <div style="color: #f87171; font-size: 0.78rem; margin-top: 0.35rem;">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="amount">Nominal Pendapatan (IDR) *</label>
                    <input type="number" id="amount" name="amount" class="form-control" min="1000" value="{{ old('amount', $revenue->amount) }}" required />
                    @error('amount')
                        <div style="color: #f87171; font-size: 0.78rem; margin-top: 0.35rem;">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="grid-2" style="gap: 1rem;">
                <!-- Tanggal Transaksi -->
                <div class="form-group">
                    <label class="form-label" for="transaction_date">Tanggal Penerimaan *</label>
                    <input type="date" id="transaction_date" name="transaction_date" class="form-control" value="{{ old('transaction_date', $revenue->transaction_date ? $revenue->transaction_date->format('Y-m-d') : '') }}" required />
                    @error('transaction_date')
                        <div style="color: #f87171; font-size: 0.78rem; margin-top: 0.35rem;">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Bukti Transaksi -->
                <div class="form-group">
                    <label class="form-label" for="attachment">Ganti Bukti / Nota (Opsional)</label>
                    <input type="file" id="attachment" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf" />
                    @if($revenue->attachment)
                        <div style="margin-top: 0.35rem; font-size: 0.75rem;">
                            <a href="{{ asset('storage/' . $revenue->attachment) }}" target="_blank" style="color: #38bdf8;">Lihat Lampiran Saat Ini &rarr;</a>
                        </div>
                    @endif
                    @error('attachment')
                        <div style="color: #f87171; font-size: 0.78rem; margin-top: 0.35rem;">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <!-- Catatan Tambahan -->
            <div class="form-group">
                <label class="form-label" for="notes">Keterangan / Rincian Tambahan</label>
                <textarea id="notes" name="notes" class="form-control" rows="3">{{ old('notes', $revenue->notes) }}</textarea>
                @error('notes')
                    <div style="color: #f87171; font-size: 0.78rem; margin-top: 0.35rem;">{{ $message }}</div>
                @enderror
            </div>

            <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="{{ route('admin.revenues.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
</div>
@endsection
