@extends('layouts.app')

@section('title', 'Dashboard Admin — Lost & Found Vokasi UNAIR')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge">Role: Admin</span>
            <h1 class="page-title" style="margin-top: 8px;">Dashboard Admin</h1>
            <p class="page-subtitle">Masuk sebagai {{ auth()->user()->name }} untuk mengelola akun resepsionis, data master, dan rekap.</p>
        </div>
        <a href="{{ route('admin.resepsionis.index') }}" class="btn btn-primary">Kelola Akun Resepsionis</a>
    </div>

    <!-- Ringkasan tanggung jawab Admin pada sistem Lost & Found. -->
    <div class="grid-3">
        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">Akun Resepsionis</h2>
            <p class="page-subtitle" style="margin-bottom: 12px;">
                Tambah, ubah, dan aktifkan/nonaktifkan akses akun petugas resepsionis gedung A, B, dan C.
            </p>
            <a href="{{ route('admin.resepsionis.index') }}" class="btn btn-secondary btn-sm">Buka Daftar Akun</a>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">Tiga Data Master (M1–M3)</h2>
            <p class="page-subtitle" style="margin-bottom: 12px;">
                Kelola Lokasi Gedung (M1), Kategori Barang (M2), dan Tempat Penyimpanan (M3).
            </p>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="{{ route('admin.lokasis.index') }}" class="btn btn-secondary btn-sm">Kelola M1 Lokasi</a>
                <a href="{{ route('admin.tempat-penyimpanans.index') }}" class="btn btn-secondary btn-sm">Kelola M3 Penyimpanan</a>
            </div>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">Rekap Laporan</h2>
            <p class="page-subtitle">Pantau jumlah barang diterima dan diserahkan per kategori serta periode menggunakan Query Builder.</p>
        </div>
    </div>
@endsection
