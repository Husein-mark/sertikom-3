<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>@yield('title', 'The Nice Park Rumpin')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}"/>
    <link rel="stylesheet" href="{{ asset('css/navbar.css') }}"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" />
    @stack('styles')
</head>
<body>

    @include('partials.navbar')

    <!-- CONTENT -->
    <main class="page-wrapper">
        <div class="container">
            <!-- FLASH MESSAGES handled via SweetAlert2 -->
            @if(session('success'))
                <div id="flash-success" data-message="{{ session('success') }}" style="display:none;"></div>
            @endif

            @if(session('error'))
                <div id="flash-error" data-message="{{ session('error') }}" style="display:none;"></div>
            @endif

            @if($errors->any())
                <div id="flash-errors" data-messages="{{ json_encode($errors->all()) }}" style="display:none;"></div>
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
    @include('partials.sweetalert')
    @stack('scripts')
</body>
</html>
