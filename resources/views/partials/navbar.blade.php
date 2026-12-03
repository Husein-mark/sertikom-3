
<nav class="site-navbar">
    <div class="site-nav-container">

        <a href="{{ url('/') }}" class="site-brand-logo">
            <img src="{{ asset('images/logo-nice-park.png') }}"
                 alt="Logo The Nice Park">
            <span>THE NICE PARK</span>
        </a>

        <button class="site-nav-toggle" id="siteNavToggle"
                aria-label="Menu Navigasi">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <ul class="site-nav-links" id="siteNavLinks">

            <li>
                <a href="{{ url('/') }}">Beranda</a>
            </li>

            <li>
                <a href="{{ url('/#keunggulan') }}">Fasilitas</a>
            </li>

            <li>
                <a href="{{ url('/#tickets') }}">Katalog Tiket</a>
            </li>

            <li>
                <a href="{{ url('/#school') }}">Paket Sekolah</a>
            </li>

            <li>
                <a href="{{ url('/#lokasi') }}">Lokasi &amp; Info</a>
            </li>

            @auth
                @if(Auth::user()->isAdmin())
                    <li>
                        <a href="{{ route('admin.dashboard') }}">Portal Admin</a>
                    </li>
                @else
                    <li>
                        <a href="{{ route('orders.history') }}">Pesanan Saya</a>
                    </li>
                @endif

                <li>
                    <form action="{{ route('logout') }}" method="POST" class="js-logout-form">
                        @csrf
                        <button type="submit" class="site-nav-logout">
                            Keluar
                        </button>
                    </form>
                </li>
            @else
                <li>
                    <a href="{{ route('login') }}">Log In</a>
                </li>
                <li>
                    <a href="{{ route('register') }}">Daftar</a>
                </li>
            @endauth

        </ul>
    </div>
</nav>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggle = document.getElementById('siteNavToggle');
        const menu = document.getElementById('siteNavLinks');

        if (toggle && menu) {
            toggle.addEventListener('click', function () {
                toggle.classList.toggle('open');
                menu.classList.toggle('active');
            });

            menu.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', function () {
                    toggle.classList.remove('open');
                    menu.classList.remove('active');
                });
            });
        }
    });
</script>
