@extends('layouts.app')

@section('title', 'Dashboard Resepsionis — Lost & Found Vokasi UNAIR')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge">Role: Resepsionis</span>
            <h1 class="page-title" style="margin-top: 8px;">Halo, {{ auth()->user()->name }}</h1>
            <p class="page-subtitle">Panel layanan meja resepsionis untuk pencatatan langsung, penitipan, klaim, dan serah terima.</p>
        </div>
    </div>

    <!-- Ringkasan tugas Resepsionis dari T1 hingga T5 sesuai PRD. -->
    <div class="grid-3">
        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">Layanan Langsung (T1 &amp; T2)</h2>
            <p class="page-subtitle" style="margin-bottom: 12px;">
                Catat laporan kehilangan atau penemuan untuk pelapor/penemu yang datang tanpa akun.
            </p>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="{{ route('laporan-kehilangan.create') }}" class="btn btn-primary btn-sm">+ Catat T1 Langsung</a>
                <a href="{{ route('laporan-kehilangan.index') }}" class="btn btn-secondary btn-sm">Daftar Kehilangan</a>
                <a href="{{ route('laporan-penemuan.create') }}" class="btn btn-primary btn-sm">+ Catat T2 Langsung</a>
                <a href="{{ route('laporan-penemuan.index') }}" class="btn btn-secondary btn-sm">Daftar Penemuan</a>
            </div>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">Penerimaan Titipan (T3)</h2>
            <p class="page-subtitle">Cocokkan barang fisik dan simpan ke tempat penyimpanan (M3) di gedung terkait.</p>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">Verifikasi &amp; Serah Terima (T4 &amp; T5)</h2>
            <p class="page-subtitle">Periksa bukti klaim pemilik lalu catat serah terima saat barang diserahkan.</p>
        </div>
    </div>
@endsection
