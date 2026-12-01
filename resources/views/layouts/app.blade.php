<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>@yield('title', 'The Nice Park Rumpin')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}"/>
    <link rel="stylesheet" href="{{ asset('css/navbar.css') }}"/>
    @stack('styles')
</head>
<body>

    @include('partials.navbar')

    <!-- CONTENT -->
    <main class="page-wrapper">
        <div class="container">
            <!-- FLASH MESSAGES -->
            @if(session('success'))
                <div style="background-color: #064e3b; border: 1px solid #059669; color: #a7f3d0; padding: 0.85rem 1.25rem; border-radius: 4px; margin-bottom: 1.5rem; font-size: 0.9rem;">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div style="background-color: #450a0a; border: 1px solid #dc2626; color: #fca5a5; padding: 0.85rem 1.25rem; border-radius: 4px; margin-bottom: 1.5rem; font-size: 0.9rem;">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div style="background-color: #450a0a; border: 1px solid #dc2626; color: #fca5a5; padding: 0.85rem 1.25rem; border-radius: 4px; margin-bottom: 1.5rem; font-size: 0.85rem;">
                    <strong style="display: block; margin-bottom: 0.35rem;">Terjadi kesalahan pada data yang diisi:</strong>
                    <ul style="padding-left: 1.25rem;">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <h4>THE NICE PARK RUMPIN</h4>
                    <p>Sistem reservasi tiket wisata mandiri dan verifikasi permohonan kunjungan rombongan edukasi sekolah.</p>
                </div>
                <div class="footer-col">
                    <h5>Navigasi</h5>
                    <ul>
                        <li><a href="{{ url('/') }}">Beranda</a></li>
                        <li><a href="{{ route('tickets.index') }}">Katalog Tiket</a></li>
                        <li><a href="{{ route('school.index') }}">Paket Sekolah</a></li>
                        <li><a href="{{ route('orders.history') }}">Riwayat Pesanan</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h5>Layanan</h5>
                    <ul>
                        @guest
                            <li><a href="{{ route('login') }}">Login Pengguna</a></li>
                            <li><a href="{{ route('register') }}">Registrasi Akun</a></li>
                        @else
                            <li><a href="{{ route('orders.history') }}">Pesanan Saya</a></li>
                        @endguest
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <div>Hak Cipta 2026 The Nice Park Rumpin.</div>
                <div>Metode Pembayaran: Midtrans Gateway</div>
            </div>
        </div>
    </footer>

    <script>
        const navToggle = document.getElementById('navToggle');
        const navMenu = document.getElementById('navMenu');
        if (navToggle && navMenu) {
            navToggle.addEventListener('click', function() {
                navToggle.classList.toggle('open');
                navMenu.classList.toggle('active');
            });
            // Close when link clicked
            navMenu.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', () => {
                    navToggle.classList.remove('open');
                    navMenu.classList.remove('active');
                });
            });
        }
    </script>
    @stack('scripts')
</body>
</html>
