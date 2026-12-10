<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Lost & Found Fakultas Vokasi UNAIR')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/lost-and-found.css') }}?v={{ @filemtime(public_path('css/lost-and-found.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/animations.css') }}?v={{ @filemtime(public_path('css/animations.css')) }}">
    @stack('styles')
</head>
<body>
    @php
        $user = auth()->user();
        $isStaffPanel = $user !== null
            && $user->hasRole('admin', 'resepsionis')
            && ! request()->routeIs('home', 'barang.*', 'panduan');

        $daftarBarangUrl = Route::has('barang.index') ? route('barang.index') : route('home') . '#daftar-barang';
        $panduanUrl = Route::has('panduan') ? route('panduan') : route('home') . '#panduan';
    @endphp

    @if ($isStaffPanel)
        @php
            $isAdmin = $user->hasRole('admin');
            $panelMenu = $isAdmin
                ? [
                    ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard'],
                    ['label' => 'Lokasi', 'route' => 'admin.lokasis.index', 'active' => 'admin.lokasis.*'],
                    ['label' => 'Kategori barang', 'route' => 'admin.kategoris.index', 'active' => 'admin.kategoris.*'],
                    ['label' => 'Tempat penyimpanan', 'route' => 'admin.tempat-penyimpanans.index', 'active' => 'admin.tempat-penyimpanans.*'],
                    ['label' => 'Akun resepsionis', 'route' => 'admin.resepsionis.index', 'active' => 'admin.resepsionis.*'],
                    ['label' => 'Rekap', 'route' => 'admin.rekap.index', 'active' => 'admin.rekap.*'],
                ]
                : [
                    ['label' => 'Antrean layanan', 'route' => 'resepsionis.dashboard', 'active' => 'resepsionis.dashboard'],
                    ['label' => 'Laporan kehilangan', 'route' => 'laporan-kehilangan.index', 'active' => 'laporan-kehilangan.*'],
                    ['label' => 'Laporan penemuan', 'route' => 'laporan-penemuan.index', 'active' => 'laporan-penemuan.*'],
                    ['label' => 'Titipan', 'route' => Route::has('penerimaan-titipan.index') ? 'penerimaan-titipan.index' : 'resepsionis.titipan.index', 'active' => ['penerimaan-titipan.*', 'resepsionis.titipan.*']],
                    ['label' => 'Klaim', 'route' => 'resepsionis.klaim.index', 'active' => 'resepsionis.klaim.*'],
                    ['label' => 'Serah terima', 'route' => 'resepsionis.serah-terima.index', 'active' => 'resepsionis.serah-terima.*'],
                ];
        @endphp

        <!-- Tata letak panel internal dengan bilah samping navy untuk Admin dan Resepsionis. -->
        <div class="app-shell">
            <aside class="sidebar" aria-label="Navigasi panel {{ $isAdmin ? 'Admin' : 'Resepsionis' }}">
                <a href="{{ route($isAdmin ? 'admin.dashboard' : 'resepsionis.dashboard') }}" class="sidebar-brand">
                    <span class="brand-mark">V</span>
                    <span class="brand-text">
                        <span class="brand-title">Lost &amp; Found Vokasi</span>
                        <span class="brand-sub">Universitas Airlangga</span>
                    </span>
                </a>

                <div class="sidebar-divider"></div>
                <div class="sidebar-section-label">{{ $isAdmin ? 'Admin' : 'Resepsionis' }}</div>

                <nav class="sidebar-nav">
                    @foreach ($panelMenu as $item)
                        @if (Route::has($item['route']))
                            <a
                                href="{{ route($item['route']) }}"
                                class="sidebar-link {{ request()->routeIs($item['active']) ? 'is-active' : '' }}"
                            >
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @else
                            <span class="sidebar-link is-disabled" aria-disabled="true">
                                <span>{{ $item['label'] }}</span>
                                <span class="sidebar-soon">Segera</span>
                            </span>
                        @endif
                    @endforeach
                </nav>

                <div class="sidebar-footer">
                    <a href="{{ route('home') }}" class="sidebar-footer-link">Kembali ke situs publik</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="sidebar-footer-link">Keluar</button>
                    </form>
                </div>
            </aside>

            <div class="app-content-wrap">
                <header class="topbar">
                    <div class="topbar-title">
                        {{ $isAdmin ? 'Pengelolaan layanan' : 'Layanan barang hilang' }}
                    </div>
                    <div class="topbar-meta">
                        <span>{{ $user->name }} ({{ ucfirst($user->role?->name ?? '') }})</span>
                    </div>
                </header>

                <main class="page-main">
                    <div class="container">
                        @if (session('success'))
                            <x-alert type="success">{{ session('success') }}</x-alert>
                        @endif

                        @if (session('error'))
                            <x-alert type="error">{{ session('error') }}</x-alert>
                        @endif

                        @yield('content')
                    </div>
                </main>
            </div>
        </div>
    @else
        <!-- Tata letak publik dan pengguna (User) dengan navigasi atas dan footer layanan. -->
        <div class="public-shell">
            <header class="navbar">
                <div class="container navbar-inner">
                    <a href="{{ route('home') }}" class="brand">
                        <span class="brand-mark">V</span>
                        <span class="brand-text">
                            <span class="brand-title">Lost &amp; Found Vokasi</span>
                            <span class="brand-sub">Universitas Airlangga</span>
                        </span>
                    </a>

                    <nav class="nav-links" aria-label="Navigasi utama">
                        <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}">
                            Beranda
                        </a>
                        <a href="{{ $daftarBarangUrl }}" class="nav-link {{ request()->routeIs('barang.*') ? 'is-active' : '' }}">
                            Daftar barang
                        </a>
                        <a href="{{ $panduanUrl }}" class="nav-link {{ request()->routeIs('panduan') ? 'is-active' : '' }}">
                            Panduan
                        </a>

                        @auth
                            @if ($user->hasRole('user'))
                                <a href="{{ route('laporan-kehilangan.index') }}" class="nav-link {{ request()->routeIs('laporan-kehilangan.*') ? 'is-active' : '' }}">
                                    Laporan Kehilangan
                                </a>
                                @if (Route::has('laporan-penemuan.index'))
                                    <a href="{{ route('laporan-penemuan.index') }}" class="nav-link {{ request()->routeIs('laporan-penemuan.*') ? 'is-active' : '' }}">
                                        Laporan Penemuan
                                    </a>
                                @endif
                            @endif
                        @endauth
                    </nav>

                    <div class="nav-actions">
                        @auth
                            <span class="nav-user">
                                {{ $user->name }} ({{ ucfirst($user->role?->name ?? '') }})
                            </span>

                            <x-button
                                variant="secondary"
                                size="sm"
                                :href="route('dashboard')"
                            >
                                {{ $user->hasRole('user') ? 'Riwayat saya' : 'Dashboard' }}
                            </x-button>

                            <form method="POST" action="{{ route('logout') }}" class="inline-form">
                                @csrf
                                <x-button type="submit" variant="secondary" size="sm">Keluar</x-button>
                            </form>
                        @else
                            <x-button variant="secondary" size="sm" :href="route('register')">Daftar</x-button>
                            <x-button variant="primary" size="sm" :href="route('login')">Masuk</x-button>
                        @endauth
                    </div>
                </div>
            </header>

            <main class="container page-main">
                @if (session('success'))
                    <x-alert type="success">{{ session('success') }}</x-alert>
                @endif

                @if (session('error'))
                    <x-alert type="error">{{ session('error') }}</x-alert>
                @endif

                @yield('content')
            </main>

            <footer class="site-footer">
                <div class="container site-footer-inner">
                    <span class="site-footer-brand">Lost &amp; Found Fakultas Vokasi UNAIR</span>
                    <span class="site-footer-note">Layanan resepsionis Gedung A, B, dan C</span>
                </div>
            </footer>
        </div>
    @endif

    <script>
        (function () {
            // Reset state transisi bila user kembali memakai tombol Back/Forward (bfcache).
            function clearLeavingState() {
                document.querySelectorAll('.page-main.is-page-leaving').forEach(function (el) {
                    el.classList.remove('is-page-leaving');
                });
                document.querySelectorAll('.btn.is-submitting').forEach(function (btn) {
                    btn.classList.remove('is-submitting');
                });
            }

            window.addEventListener('pageshow', clearLeavingState);

            // Berikan transisi keluar halus pada browser yang belum mendukung View Transitions API.
            var supportsCrossDocVT = typeof CSS !== 'undefined' && typeof CSS.supports === 'function'
                && CSS.supports('view-transition-name', 'none')
                && 'CSSViewTransitionRule' in window;

            var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (!supportsCrossDocVT && !reducedMotion) {
                document.addEventListener('click', function (event) {
                    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                        return;
                    }

                    var link = event.target.closest('a[href]');
                    if (!link) {
                        return;
                    }

                    if (link.target && link.target !== '_self') {
                        return;
                    }

                    if (link.hasAttribute('download')) {
                        return;
                    }

                    var href = link.getAttribute('href');
                    if (!href || href.charAt(0) === '#' || href.indexOf('mailto:') === 0 || href.indexOf('tel:') === 0 || href.indexOf('javascript:') === 0) {
                        return;
                    }

                    var targetUrl;
                    try {
                        targetUrl = new URL(link.href, window.location.href);
                    } catch (err) {
                        return;
                    }

                    if (targetUrl.origin !== window.location.origin || targetUrl.href === window.location.href) {
                        return;
                    }

                    var main = document.querySelector('.page-main');
                    if (!main) {
                        return;
                    }

                    event.preventDefault();
                    main.classList.add('is-page-leaving');
                    window.setTimeout(function () {
                        window.location.assign(targetUrl.href);
                    }, 135);
                });
            }

            document.addEventListener('submit', function (event) {
                var form = event.target;
                if (!form || event.defaultPrevented) {
                    return;
                }

                var submitter = event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
                if (submitter && submitter.classList) {
                    submitter.classList.add('is-submitting');
                }
            });
        })();
    </script>
    <div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Pratinjau foto" hidden>
        <button type="button" class="lightbox-close" aria-label="Tutup pratinjau">&times;</button>
        <figure class="lightbox-figure">
            <img id="lightbox-img" alt="">
            <figcaption id="lightbox-caption"></figcaption>
        </figure>
    </div>
    <script>
        // Pratinjau foto: klik gambar barang untuk memperbesar; tutup dengan klik latar, tombol ×, atau Esc.
        (function () {
            var box = document.getElementById('lightbox');
            var big = document.getElementById('lightbox-img');
            var cap = document.getElementById('lightbox-caption');
            var last = null;
            var sel = 'main img.foto-thumb, main img[src*="/images/barang/"], main img[src*="/storage/"]';

            function open(img) {
                last = img;
                big.src = img.currentSrc || img.src;
                big.alt = img.alt;
                cap.textContent = (img.alt || '').replace(/^Foto\s+/, '');
                box.hidden = false;
                document.body.style.overflow = 'hidden';
                box.querySelector('.lightbox-close').focus();
            }
            function close() {
                box.hidden = true;
                big.removeAttribute('src');
                document.body.style.overflow = '';
                if (last) { last.focus && last.focus(); }
            }

            document.querySelectorAll(sel).forEach(function (img) {
                img.classList.add('zoomable');
                img.tabIndex = 0;
                img.setAttribute('role', 'button');
                img.title = 'Klik untuk memperbesar';
            });
            document.addEventListener('click', function (e) {
                var img = e.target.closest && e.target.closest(sel);
                if (img) { e.preventDefault(); open(img); return; }
                if (!box.hidden && (e.target === box || e.target.closest('.lightbox-close'))) { close(); }
            });
            document.addEventListener('keydown', function (e) {
                if (!box.hidden && e.key === 'Escape') { close(); return; }
                if (e.key === 'Enter' && e.target.matches && e.target.matches(sel)) { open(e.target); }
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
