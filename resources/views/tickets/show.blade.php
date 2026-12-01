
@extends('layouts.app')

@section('title', 'Pemesanan ' . $ticket->name . ' - The Nice Park Rumpin')

@section('content')

<style>
    
    /* STEPPER - MENYAMAKAN DESAIN CHECKOUT */
    .ticket-progress {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        width: 100%;
        padding: 12px 20px;
        margin-bottom: 30px;
        background: #0d0d10;
        border: 1px solid #24242b;
        border-radius: 7px;
        box-sizing: border-box;
    }

    .ticket-progress .progress-step {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
        color: #a1a1aa;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        text-transform: none;
        letter-spacing: 0;
    }

    .ticket-progress .step-circle {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        flex-shrink: 0;
        border-radius: 50%;
        background: #1b1b20;
        color: #a1a1aa;
        font-size: 12px;
        font-weight: 700;
    }

    .ticket-progress .progress-step.active {
        color: #ff3b20;
    }

    .ticket-progress .progress-step.active .step-circle {
        background: #ff3b20;
        color: #ffffff;
    }

    .ticket-progress .progress-line {
        flex: 1;
        min-width: 20px;
        height: 1px;
        background: #222228;
    }

    /* HP: tetap satu baris dan dapat digeser */
    @media (max-width: 700px) {
        .ticket-progress {
            justify-content: flex-start;
            overflow-x: auto;
        }

        .ticket-progress .progress-line {
            min-width: 25px;
        }
    }


    /* FASILITAS 2 KOLOM */
    .ticket-feature-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        column-gap: 2rem;
        row-gap: 0;
        list-style: none;
        padding: 0;
        margin: 0 0 1.5rem;
        font-size: 0.82rem;
        color: #cbd5e1;
        line-height: 1.8;
    }

    .ticket-feature-grid li {
        border-bottom: 1px solid #161c28;
        padding: 0.55rem 0;
    }

    /* KETENTUAN 2 KOLOM */
    .ticket-terms-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.5rem 2rem;
        list-style: none;
        padding: 0;
        margin: 0;
        font-size: 0.8rem;
        color: var(--text-sub);
        line-height: 1.7;
    }

    /* FORM 2 KOLOM */
    .ticket-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1.1rem 1.5rem;
    }

    .ticket-form-grid .form-group {
        min-width: 0;
        margin-bottom: 0;
    }

    .ticket-form-grid .full-width {
        grid-column: 1 / -1;
    }

    /* RINGKASAN PEMBAYARAN */
    .ticket-payment-summary {
        background-color: #06080d;
        border: 1px solid var(--border-color);
        padding: 1.25rem;
        margin-top: 1.5rem;
        margin-bottom: 1.5rem;
        border-radius: 4px;
    }

    /* LAYOUT TIKET 2 KOLOM DESKTOP, 1 KOLOM MOBILE */
    .ticket-order-layout {
        display: grid;
        grid-template-columns: 1fr 1.15fr;
        gap: 1.5rem;
        align-items: start;
    }

    /* KARTU KATEGORI KELUARGA */
    .family-cat-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #080b11;
        border: 1px solid var(--border-color);
        padding: 0.85rem 1.15rem;
        border-radius: 6px;
        flex-wrap: wrap;
        gap: 0.75rem;
    }

    .family-cat-controls {
        display: flex;
        align-items: center;
        gap: 0.6rem;
    }

    /* RESPONSIVE */
    @media (max-width: 900px) {
        .ticket-order-layout {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 600px) {
        .ticket-feature-grid,
        .ticket-terms-grid,
        .ticket-form-grid {
            grid-template-columns: 1fr;
        }

        .ticket-form-grid .full-width {
            grid-column: auto;
        }

        .booking-stepper {
            padding: 1rem;
        }
    }

    @media (max-width: 480px) {
        .family-cat-card {
            flex-direction: column;
            align-items: flex-start;
            padding: 0.85rem;
        }

        .family-cat-controls {
            width: 100%;
            justify-content: space-between;
        }
    }

    .btn-qty {
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #1e2638;
        color: #ffffff;
        border: 1px solid var(--border-color);
        border-radius: 6px;
        font-size: 1.15rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s;
        line-height: 1;
        user-select: none;
    }
    .btn-qty:hover {
        background: var(--color-primary);
        border-color: var(--color-primary);
        color: #ffffff;
    }
    .qty-input {
        width: 60px !important;
        text-align: center;
        font-weight: 800;
        padding: 0.4rem 0.2rem !important;
        font-family: 'Plus Jakarta Sans', sans-serif;
        background: #0d111a !important;
        color: #ffffff !important;
    }
</style>

<!-- PROGRESS STEPPER -->
<div class="ticket-progress">

    <div class="progress-step">
        <span class="step-circle">1</span>
        <span>Pilih Tiket</span>
    </div>

    <div class="progress-line"></div>

    <div class="progress-step active">
        <span class="step-circle">2</span>
        <span>Data Pemesan</span>
    </div>

    <div class="progress-line"></div>

    <div class="progress-step">
        <span class="step-circle">3</span>
        <span>Pembayaran</span>
    </div>

    <div class="progress-line"></div>

    <div class="progress-step">
        <span class="step-circle">4</span>
        <span>E-Ticket</span>
    </div>

</div>



<!-- HEADER HALAMAN -->
<div class="page-header" style="margin-bottom: 1.75rem;">
    <div>
        <div style="font-size: 0.75rem; color: var(--color-primary); font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 0.35rem;">
            FORMULIR PEMESANAN TIKET
        </div>

        <h1 class="page-title">
            Pemesanan {{ $ticket->name }}
        </h1>

        <p class="page-subtitle">
            Tentukan tanggal kunjungan dan jumlah tiket yang ingin Anda pesan.
        </p>
    </div>

    <div>
        <a href="{{ route('tickets.index') }}" class="btn btn-secondary btn-sm">
            Kembali ke Katalog
        </a>
    </div>
</div>

<div class="ticket-order-layout">

    <!-- INFORMASI PAKET TIKET -->
    <div class="card" style="border-top: 3px solid var(--color-primary);">

        <div class="card-header">
            <div>
                <div style="font-size: 0.72rem; color: var(--text-sub); text-transform: uppercase; font-weight: 700; letter-spacing: 0.04em;">
                    INFORMASI TIKET WISATA
                </div>

                <div class="card-title" style="margin-top: 0.2rem;">
                    {{ $ticket->name }}
                </div>
            </div>

            @if($ticket->isFamily())
                <span class="badge" style="background-color: #1e1b4b; color: #a5b4fc; border-color: #4338ca;">Paket Keluarga</span>
            @else
                <span class="badge badge-info">Tiket Reguler</span>
            @endif
        </div>

        <!-- HARGA TIKET -->
        <div style="margin-bottom: 1.25rem;">
            <div style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">
                {{ $ticket->isFamily() ? 'Skema Tarif Paket Keluarga' : 'Tarif Resmi Masuk' }}
            </div>

            @if($ticket->isFamily())
                <div style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 1.75rem; font-weight: 900; color: #ffffff; margin-top: 0.2rem;">
                    Tarif Fleksibel Sesuai Kategori
                </div>
                <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.35rem; line-height: 1.6;">
                    Dewasa: <strong style="color: #ffffff;">IDR {{ number_format($adultPrice, 0, ',', '.') }}</strong> &bull; 
                    Anak: <strong style="color: #ffffff;">IDR {{ number_format($childPrice, 0, ',', '.') }}</strong> &bull; 
                    Lansia: <strong style="color: #ffffff;">IDR {{ number_format($elderlyPrice, 0, ',', '.') }}</strong>
                </div>
            @else
                <div style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 2.15rem; font-weight: 900; color: #ffffff; margin-top: 0.2rem;">
                    IDR {{ number_format($ticket->price, 0, ',', '.') }}

                    <span style="font-size: 0.85rem; color: var(--text-sub); font-weight: 600;">
                        / orang
                    </span>
                </div>
            @endif
        </div>

        <!-- DESKRIPSI -->
        <p style="color: var(--text-muted); font-size: 0.88rem; line-height: 1.7; margin-bottom: 1.5rem;">
            {{ $ticket->description }}
        </p>

        <!-- FASILITAS -->
        <div style="font-size: 0.75rem; color: var(--color-primary); font-weight: 800; text-transform: uppercase; margin-bottom: 0.65rem;">
            FASILITAS &amp; CAKUPAN TIKET
        </div>

        <ul class="ticket-feature-grid">
            @if($ticket->features)
                @foreach(explode("\n", $ticket->features) as $feature)
                    @if(trim($feature))
                        <li> {{ trim($feature) }}</li>
                    @endif
                @endforeach
            @endif
        </ul>

        <!-- KETENTUAN -->
        <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 800; text-transform: uppercase; margin-bottom: 0.65rem;">
            KETENTUAN KUNJUNGAN
        </div>

        <ul class="ticket-terms-grid">
            <li> Tiket berlaku khusus pada tanggal kunjungan yang dipilih.</li>
            <li> E-ticket resmi dengan QR Code wajib dipindai saat di pintu masuk gerbang.</li>
            <li> Pembayaran diproses secara instan melalui Midtrans Payment Gateway.</li>
        </ul>

    </div>

    <!-- FORM PEMESANAN -->
    <div class="card" style="border: 1px solid var(--border-card); background-color: #0d111a;">

        <div class="card-header">
            <div>
                <div style="font-size: 0.72rem; color: var(--color-primary); font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em;">
                    DATA PENGUNJUNG
                </div>

                <div class="card-title" style="margin-top: 0.2rem;">
                    Formulir Data Pemesan
                </div>
            </div>
        </div>

        <form action="{{ route('tickets.order', $ticket->id) }}" method="POST">
            @csrf

            <div class="ticket-form-grid">

                <!-- TANGGAL KUNJUNGAN -->
                <div class="form-group {{ $ticket->isFamily() ? 'full-width' : '' }}">
                    <label class="form-label" for="visit_date">
                        Tanggal Rencana Kunjungan
                    </label>

                    <input
                        type="date"
                        id="visit_date"
                        name="visit_date"
                        class="form-control"
                        value="{{ old('visit_date', date('Y-m-d')) }}"
                        min="{{ date('Y-m-d') }}"
                        required
                    />

                    <div class="form-hint">
                        Pilih tanggal rencana kedatangan Anda ke The Nice Park Rumpin.
                    </div>
                </div>

                @if($ticket->isFamily())
                    <!-- KOMPOSISI ANGGOTA KELUARGA (DEWASA, ANAK, LANSIA) -->
                    <div class="full-width" style="margin-bottom: 0.5rem;">
                        <label class="form-label" style="font-size: 0.85rem; color: var(--color-primary); font-weight: 800; text-transform: uppercase;">
                            Tentukan Jumlah &amp; Komposisi Anggota Keluarga
                        </label>
                        <p style="font-size: 0.78rem; color: var(--text-muted); margin-top: -0.25rem; margin-bottom: 1rem;">
                            Tentukan berapa jumlah orang dewasa, anak-anak, dan lansia. Total tagihan akan dihitung otomatis sesuai tarif kategori masing-masing.
                        </p>

                        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                            <!-- DEWASA -->
                            <div class="family-cat-card">
                                <div>
                                    <div style="font-weight: 700; color: #ffffff; font-size: 0.92rem;">Dewasa <span style="font-size: 0.75rem; color: var(--text-sub); font-weight: normal;">(13 - 59 Tahun)</span></div>
                                    <div style="font-size: 0.75rem; color: var(--color-primary); font-weight: 700; margin-top: 0.15rem;">IDR {{ number_format($adultPrice, 0, ',', '.') }} / orang</div>
                                </div>
                                <div class="family-cat-controls">
                                    <button type="button" class="btn-qty" onclick="changeQty('adult', -1)">&minus;</button>
                                    <input type="number" id="adult_qty" name="adult_qty" value="{{ old('adult_qty', 2) }}" min="0" max="50" class="form-control qty-input" oninput="calculateFamilyTotal()" />
                                    <button type="button" class="btn-qty" onclick="changeQty('adult', 1)">&#43;</button>
                                    <span id="subtotal-adult" style="min-width: 105px; text-align: right; font-weight: 700; color: #ffffff; font-size: 0.88rem;">IDR {{ number_format($adultPrice * 2, 0, ',', '.') }}</span>
                                </div>
                            </div>

                            <!-- ANAK -->
                            <div class="family-cat-card">
                                <div>
                                    <div style="font-weight: 700; color: #ffffff; font-size: 0.92rem;">Anak-Anak <span style="font-size: 0.75rem; color: var(--text-sub); font-weight: normal;">(3 - 12 Tahun)</span></div>
                                    <div style="font-size: 0.75rem; color: var(--color-primary); font-weight: 700; margin-top: 0.15rem;">IDR {{ number_format($childPrice, 0, ',', '.') }} / orang</div>
                                </div>
                                <div class="family-cat-controls">
                                    <button type="button" class="btn-qty" onclick="changeQty('child', -1)">&minus;</button>
                                    <input type="number" id="child_qty" name="child_qty" value="{{ old('child_qty', 1) }}" min="0" max="50" class="form-control qty-input" oninput="calculateFamilyTotal()" />
                                    <button type="button" class="btn-qty" onclick="changeQty('child', 1)">&#43;</button>
                                    <span id="subtotal-child" style="min-width: 105px; text-align: right; font-weight: 700; color: #ffffff; font-size: 0.88rem;">IDR {{ number_format($childPrice * 1, 0, ',', '.') }}</span>
                                </div>
                            </div>

                            <!-- LANSIA -->
                            <div class="family-cat-card">
                                <div>
                                    <div style="font-weight: 700; color: #ffffff; font-size: 0.92rem;">Lansia <span style="font-size: 0.75rem; color: var(--text-sub); font-weight: normal;">(60+ Tahun)</span></div>
                                    <div style="font-size: 0.75rem; color: var(--color-primary); font-weight: 700; margin-top: 0.15rem;">IDR {{ number_format($elderlyPrice, 0, ',', '.') }} / orang</div>
                                </div>
                                <div class="family-cat-controls">
                                    <button type="button" class="btn-qty" onclick="changeQty('elderly', -1)">&minus;</button>
                                    <input type="number" id="elderly_qty" name="elderly_qty" value="{{ old('elderly_qty', 0) }}" min="0" max="50" class="form-control qty-input" oninput="calculateFamilyTotal()" />
                                    <button type="button" class="btn-qty" onclick="changeQty('elderly', 1)">&#43;</button>
                                    <span id="subtotal-elderly" style="min-width: 105px; text-align: right; font-weight: 700; color: #ffffff; font-size: 0.88rem;">IDR 0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <!-- JUMLAH TIKET BIASA -->
                    <div class="form-group">
                        <label class="form-label" for="quantity">
                            Kuantitas / Jumlah Tiket
                        </label>

                        <input
                            type="number"
                            id="quantity"
                            name="quantity"
                            class="form-control"
                            min="1"
                            max="50"
                            value="{{ old('quantity', 1) }}"
                            required
                            oninput="calculateTotal()"
                        />
                    </div>
                @endif

                <!-- NAMA PEMESAN -->
                <div class="form-group">
                    <label class="form-label" for="customer_name">
                        Nama Lengkap Pemesan
                    </label>

                    <input
                        type="text"
                        id="customer_name"
                        name="customer_name"
                        class="form-control"
                        placeholder="Nama sesuai identitas KTP"
                        value="{{ old('customer_name', Auth::user()->name ?? '') }}"
                        required
                    />
                </div>

                <!-- EMAIL -->
                <div class="form-group">
                    <label class="form-label" for="customer_email">
                        Alamat Email Penerima E-Ticket
                    </label>

                    <input
                        type="email"
                        id="customer_email"
                        name="customer_email"
                        class="form-control"
                        placeholder="nama@email.com"
                        value="{{ old('customer_email', Auth::user()->email ?? '') }}"
                        required
                    />
                </div>

                <!-- NOMOR TELEPON -->
                <div class="form-group full-width">
                    <label class="form-label" for="customer_phone">
                        Nomor WhatsApp / Telepon
                    </label>

                    <input
                        type="tel"
                        id="customer_phone"
                        name="customer_phone"
                        class="form-control"
                        placeholder="08xxxxxxxxxx"
                        value="{{ old('customer_phone', Auth::user()->phone ?? '') }}"
                        required
                    />
                </div>

                <!-- ATURAN DISKON & KODE VOUCHER -->
                <div class="form-group full-width" style="background: rgba(13, 17, 26, 0.7); border: 1px solid rgba(56, 189, 248, 0.2); border-radius: 8px; padding: 1rem; margin-top: 0.5rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                        <div style="font-size: 0.8rem; font-weight: 700; color: #38bdf8; display: flex; align-items: center; gap: 0.35rem;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                                <line x1="7" y1="7" x2="7.01" y2="7"></line>
                            </svg>
                            Punya Kode Voucher Promo?
                        </div>
                        <span style="font-size: 0.72rem; color: #34d399; font-weight: 600;">
                            Aturan Diskon: Pembelian &ge; Rp 60.000
                        </span>
                    </div>

                    @if(isset($activeVouchers) && $activeVouchers->count() > 0)
                        <div style="font-size: 0.73rem; color: #a5a5b5; margin-bottom: 0.5rem;">
                            Voucher Tersedia:
                            @foreach($activeVouchers as $av)
                                <button type="button" onclick="applyQuickVoucher('{{ $av->code }}')" style="background: rgba(56, 189, 248, 0.12); border: 1px dashed #38bdf8; color: #38bdf8; border-radius: 4px; padding: 2px 7px; font-size: 0.72rem; font-weight: 700; cursor: pointer; margin-left: 4px;" title="{{ $av->description }}">
                                    {{ $av->code }} (Hemat {{ $av->getDiscountLabel() }})
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <div style="display: flex; gap: 0.5rem;">
                        <input
                            type="text"
                            id="voucher_code"
                            name="voucher_code"
                            class="form-control"
                            placeholder="Ketik kode promo (misal: HEMAT60)"
                            value="{{ old('voucher_code') }}"
                            style="text-transform: uppercase; font-family: 'JetBrains Mono', monospace; font-size: 0.85rem;"
                        />
                        <button type="button" class="btn btn-secondary" onclick="checkVoucherCode()" style="white-space: nowrap; font-size: 0.8rem; padding: 0.45rem 1rem;">
                            Terapkan
                        </button>
                    </div>

                    <!-- Live Message Feedback -->
                    <div id="voucher-feedback" style="display: none; font-size: 0.75rem; margin-top: 0.5rem; padding: 0.4rem 0.65rem; border-radius: 4px;"></div>
                </div>

            </div>

            <!-- RINGKASAN BIAYA -->
            <div class="ticket-payment-summary">

                @if($ticket->isFamily())
                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.5rem; gap: 1rem;">
                        <span>Total Anggota Keluarga:</span>

                        <span id="display-total-visitors" style="color: #ffffff; font-weight: 700;">
                            3 Orang
                        </span>
                    </div>
                @else
                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.5rem; gap: 1rem;">
                        <span>Tarif Tiket Satuan:</span>

                        <span style="color: #ffffff; font-weight: 700;">
                            IDR {{ number_format($ticket->price, 0, ',', '.') }}
                        </span>
                    </div>
                @endif

                <div style="display: flex; justify-content: space-between; font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.5rem; gap: 1rem;">
                    <span>Subtotal Harga Tiket:</span>
                    <span id="display-subtotal" style="color: #ffffff; font-weight: 700;">
                        @if($ticket->isFamily())
                            IDR {{ number_format(($adultPrice * 2) + ($childPrice * 1), 0, ',', '.') }}
                        @else
                            IDR {{ number_format($ticket->price, 0, ',', '.') }}
                        @endif
                    </span>
                </div>

                <!-- Baris Diskon Potongan -->
                <div id="discount-row" style="display: none; justify-content: space-between; font-size: 0.85rem; color: #34d399; margin-bottom: 0.5rem; gap: 1rem;">
                    <span id="discount-label">Potongan Diskon Promo:</span>
                    <span id="display-discount" style="font-weight: 700;">- IDR 0</span>
                </div>

                <div style="display: flex; justify-content: space-between; font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.5rem; gap: 1rem;">
                    <span>Biaya Layanan Gerbang:</span>

                    <span style="color: #00e676; font-weight: 700;">
                        Termasuk (Rp 0)
                    </span>
                </div>

                <div style="display: flex; justify-content: space-between; font-size: 1.05rem; color: #ffffff; font-weight: 800; border-top: 1px solid var(--border-color); padding-top: 0.85rem; margin-top: 0.5rem; gap: 1rem;">
                    <span>Total Bayar (Server):</span>

                    <span id="display-total" style="color: var(--color-primary); font-family: 'Plus Jakarta Sans', sans-serif;">
                        @if($ticket->isFamily())
                            IDR {{ number_format(($adultPrice * 2) + ($childPrice * 1), 0, ',', '.') }}
                        @else
                            IDR {{ number_format($ticket->price, 0, ',', '.') }}
                        @endif
                    </span>
                </div>

            </div>

            <!-- TOMBOL PEMESANAN -->
            <button
                type="submit"
                class="btn btn-primary btn-block btn-lg"
                style="letter-spacing: 0.04em;"
            >
                Lanjut ke Pembayaran
            </button>

        </form>
    </div>

</div>
@endsection

@push('scripts')
<script>
    const isFamily = {{ $ticket->isFamily() ? 'true' : 'false' }};
    const adultPrice = {{ (int) $adultPrice }};
    const childPrice = {{ (int) $childPrice }};
    const elderlyPrice = {{ (int) $elderlyPrice }};
    const unitPrice = {{ (int) $ticket->price }};
    const checkVoucherUrl = '{{ route("tickets.checkVoucher") }}';
    const csrfToken = '{{ csrf_token() }}';

    let currentDiscountAmount = 0;

    function applyQuickVoucher(code) {
        const input = document.getElementById('voucher_code');
        if (input) {
            input.value = code;
            checkVoucherCode();
        }
    }

    function getCurrentSubtotal() {
        if (isFamily) {
            const adult = Math.max(0, parseInt(document.getElementById('adult_qty')?.value) || 0);
            const child = Math.max(0, parseInt(document.getElementById('child_qty')?.value) || 0);
            const elderly = Math.max(0, parseInt(document.getElementById('elderly_qty')?.value) || 0);
            return (adult * adultPrice) + (child * childPrice) + (elderly * elderlyPrice);
        } else {
            const qty = Math.max(1, parseInt(document.getElementById('quantity')?.value) || 1);
            return qty * unitPrice;
        }
    }

    function updateSummaryDisplay(subtotal, discountAmount, discountLabel = '') {
        currentDiscountAmount = discountAmount;
        const finalTotal = Math.max(0, subtotal - discountAmount);

        if (document.getElementById('display-subtotal')) {
            document.getElementById('display-subtotal').innerText = 'IDR ' + new Intl.NumberFormat('id-ID').format(subtotal);
        }

        const discRow = document.getElementById('discount-row');
        const discDisplay = document.getElementById('display-discount');
        const discLabelEl = document.getElementById('discount-label');

        if (discountAmount > 0) {
            discRow.style.display = 'flex';
            discDisplay.innerText = '- IDR ' + new Intl.NumberFormat('id-ID').format(discountAmount);
            if (discountLabel && discLabelEl) {
                discLabelEl.innerText = discountLabel + ':';
            }
        } else {
            discRow.style.display = 'none';
        }

        if (document.getElementById('display-total')) {
            document.getElementById('display-total').innerText = 'IDR ' + new Intl.NumberFormat('id-ID').format(finalTotal);
        }
    }

    async function checkVoucherCode() {
        const subtotal = getCurrentSubtotal();
        const code = document.getElementById('voucher_code')?.value.trim();
        const feedback = document.getElementById('voucher-feedback');

        try {
            const res = await fetch(checkVoucherUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ code: code, subtotal: subtotal })
            });

            const data = await res.json();

            if (data.valid) {
                feedback.style.display = 'block';
                feedback.style.background = 'rgba(16, 185, 129, 0.15)';
                feedback.style.color = '#34d399';
                feedback.style.border = '1px solid rgba(16, 185, 129, 0.3)';
                feedback.innerText = data.message;
                updateSummaryDisplay(subtotal, data.discount_amount, 'Potongan (' + (data.code || data.discount_name) + ')');
            } else {
                if (code) {
                    feedback.style.display = 'block';
                    feedback.style.background = 'rgba(239, 68, 68, 0.15)';
                    feedback.style.color = '#f87171';
                    feedback.style.border = '1px solid rgba(239, 68, 68, 0.3)';
                    feedback.innerText = data.message;
                } else {
                    feedback.style.display = 'none';
                }
                updateSummaryDisplay(subtotal, 0);
            }
        } catch (e) {
            console.error('Voucher check error:', e);
        }
    }

    function changeQty(type, delta) {
        const input = document.getElementById(type + '_qty');
        if (!input) return;
        let val = parseInt(input.value) || 0;
        val = Math.max(0, Math.min(50, val + delta));
        input.value = val;
        calculateFamilyTotal();
    }

    function calculateFamilyTotal() {
        const adult = Math.max(0, parseInt(document.getElementById('adult_qty')?.value) || 0);
        const child = Math.max(0, parseInt(document.getElementById('child_qty')?.value) || 0);
        const elderly = Math.max(0, parseInt(document.getElementById('elderly_qty')?.value) || 0);

        const subAdult = adult * adultPrice;
        const subChild = child * childPrice;
        const subElderly = elderly * elderlyPrice;
        const subtotal = subAdult + subChild + subElderly;
        const totalPeople = adult + child + elderly;

        if (document.getElementById('subtotal-adult')) {
            document.getElementById('subtotal-adult').innerText = 'IDR ' + new Intl.NumberFormat('id-ID').format(subAdult);
        }
        if (document.getElementById('subtotal-child')) {
            document.getElementById('subtotal-child').innerText = 'IDR ' + new Intl.NumberFormat('id-ID').format(subChild);
        }
        if (document.getElementById('subtotal-elderly')) {
            document.getElementById('subtotal-elderly').innerText = 'IDR ' + new Intl.NumberFormat('id-ID').format(subElderly);
        }
        if (document.getElementById('display-total-visitors')) {
            document.getElementById('display-total-visitors').innerText = totalPeople + ' Orang';
        }

        checkVoucherCode();
    }

    function calculateTotal() {
        checkVoucherCode();
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (isFamily) {
            calculateFamilyTotal();
        } else {
            calculateTotal();
        }
    });
</script>
@endpush
