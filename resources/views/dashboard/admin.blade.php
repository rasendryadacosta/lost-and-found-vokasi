@extends('layouts.app')

@section('title', 'Dashboard Admin — Lost & Found Vokasi UNAIR')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge badge-info">Role: Admin</span>
            <h1 class="page-title" style="margin-top: 8px;">Dashboard Admin</h1>
            <p class="page-subtitle">Masuk sebagai {{ auth()->user()->name }} untuk mengelola tiga data master, akun resepsionis, dan rekap.</p>
        </div>
        <x-button variant="primary" :href="route('admin.resepsionis.index')">Kelola Akun Resepsionis</x-button>
    </div>

    <div class="grid-3" style="margin-bottom: 20px;">
        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">Akun Resepsionis</h2>
            <div style="font-size: 26px; font-weight: 700; color: var(--warna-ink); margin: 4px 0;">
                {{ $resepsionisCount }} akun
            </div>
            <p class="page-subtitle" style="margin-bottom: 12px;">
                Tambah, ubah, dan aktifkan/nonaktifkan akses petugas resepsionis gedung A, B, dan C.
            </p>
            <x-button variant="secondary" size="sm" :href="route('admin.resepsionis.index')">Buka Daftar Akun</x-button>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">Tiga Data Master (M1–M3)</h2>
            <div style="font-size: 14px; font-weight: 600; color: var(--warna-ink); margin: 6px 0 8px;">
                {{ $lokasiCount }} Lokasi · {{ $kategoriCount }} Kategori · {{ $tempatCount }} Tempat Penyimpanan
            </div>
            <p class="page-subtitle" style="margin-bottom: 12px;">
                Kelola Lokasi Gedung (M1), Kategori Barang (M2), dan Tempat Penyimpanan (M3).
            </p>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <x-button variant="secondary" size="sm" :href="route('admin.lokasis.index')">Kelola M1 Lokasi</x-button>
                <x-button variant="secondary" size="sm" :href="route('admin.kategoris.index')">Kelola M2 Kategori</x-button>
                @if (Route::has('admin.tempat-penyimpanans.index'))
                    <x-button variant="secondary" size="sm" :href="route('admin.tempat-penyimpanans.index')">Kelola M3 Tempat</x-button>
                @endif
            </div>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">Rekap Laporan</h2>
            <div style="font-size: 14px; font-weight: 600; color: var(--warna-ink); margin: 6px 0 8px;">
                {{ $totalLostCount }} Kehilangan · {{ $totalFoundCount }} Penemuan
            </div>
            <p class="page-subtitle" style="margin-bottom: 12px;">
                Pantau jumlah barang diterima dan diserahkan per kategori serta periode menggunakan Query Builder.
            </p>
            @if (Route::has('admin.rekap.index'))
                <x-button variant="secondary" size="sm" :href="route('admin.rekap.index')">Buka Rekap</x-button>
            @else
                <span class="badge badge-netral">Menunggu modul Rekap</span>
            @endif
        </div>
    </div>
@endsection
