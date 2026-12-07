<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Lost & Found Fakultas Vokasi UNAIR')</title>
    <link rel="stylesheet" href="{{ asset('css/lost-and-found.css') }}">
</head>
<body>
    <!-- Navigasi utama menyesuaikan status login dan role pengguna. -->
    <header class="navbar">
        <div class="container navbar-inner">
            <a href="{{ route('home') }}" class="brand">
                <span class="brand-mark">LF</span>
                <span>Lost &amp; Found Vokasi UNAIR</span>
            </a>

            <nav class="nav-links">
                <a href="{{ route('home') }}" class="nav-link">Beranda</a>

                @auth
                    <a href="{{ route('dashboard') }}" class="nav-link">Dashboard</a>

                    @if (auth()->user()->hasRole('user', 'resepsionis'))
                        <a href="{{ route('laporan-kehilangan.index') }}" class="nav-link">Laporan Kehilangan</a>
                    @endif

                    @if (auth()->user()->hasRole('resepsionis'))
                        <a href="{{ route('penerimaan-titipan.index') }}" class="nav-link">Penerimaan Titipan</a>
                    @endif

                    @if (auth()->user()->hasRole('admin'))
                        <a href="{{ route('admin.lokasis.index') }}" class="nav-link">M1 Lokasi</a>
                        <a href="{{ route('admin.tempat-penyimpanans.index') }}" class="nav-link">M3 Penyimpanan</a>
                        <a href="{{ route('admin.resepsionis.index') }}" class="nav-link">Akun Resepsionis</a>
                    @endif

                    <span class="nav-user">
                        {{ auth()->user()->name }} ({{ ucfirst(auth()->user()->role?->name ?? '') }})
                    </span>

                    <form method="POST" action="{{ route('logout') }}" class="inline-form">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="nav-link">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Daftar</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="container page-main">
        <!-- Tampilkan pesan flash success atau error sesuai konvensi layout tim. -->
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>
</body>
</html>
