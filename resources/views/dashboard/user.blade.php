@extends('layouts.app')

@section('title', 'Dashboard User — Lost & Found Vokasi UNAIR')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge">Role: User</span>
            <h1 class="page-title" style="margin-top: 8px;">Halo, {{ auth()->user()->name }}</h1>
            <p class="page-subtitle">Panel pelapor barang hilang, penemu, dan pengajuan klaim kepemilikan.</p>
        </div>
    </div>

    <!-- Ringkasan menu bagian User yang akan terhubung ke T1, T2, dan T4. -->
    <div class="grid-3">
        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">Laporan Kehilangan (T1)</h2>
            <p class="page-subtitle" style="margin-bottom: 12px;">
                Laporkan satu atau beberapa barang yang hilang beserta gedung dan detail ruangannya.
            </p>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="{{ route('laporan-kehilangan.create') }}" class="btn btn-primary btn-sm">+ Buat Laporan</a>
                <a href="{{ route('laporan-kehilangan.index') }}" class="btn btn-secondary btn-sm">Riwayat Saya</a>
            </div>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">Laporan Penemuan (T2)</h2>
            <p class="page-subtitle" style="margin-bottom: 12px;">
                Catat barang yang Anda temukan untuk dititipkan ke meja resepsionis gedung terkait.
            </p>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="{{ route('laporan-penemuan.create') }}" class="btn btn-primary btn-sm">+ Lapor Penemuan</a>
                <a href="{{ route('laporan-penemuan.index') }}" class="btn btn-secondary btn-sm">Riwayat Temuan</a>
            </div>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">Klaim &amp; Riwayat (T4)</h2>
            <p class="page-subtitle">Ajukan klaim pada barang temuan yang tersedia dan pantau status pemeriksaan resepsionis.</p>
        </div>
    </div>
@endsection
