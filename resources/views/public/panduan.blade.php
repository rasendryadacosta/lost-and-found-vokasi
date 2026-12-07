@extends('layouts.app')

@section('title', 'Panduan — Lost & Found Fakultas Vokasi UNAIR')

@section('content')
    <div style="margin-bottom: 22px;">
        <h1 class="page-title">Panduan barang hilang dan temuan</h1>
        <p class="page-subtitle">Pilih cara melapor yang paling mudah untukmu.</p>
    </div>

    <div class="grid-3" style="margin-bottom: 22px;">
        <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; gap: 16px;">
            <div>
                <span class="badge badge-info" style="margin-bottom: 10px;">Langkah 1</span>
                <h2 style="margin: 0 0 8px; font-size: 18px;">Kalau barangmu hilang</h2>
                <p class="page-subtitle">
                    Catat gedung, detail ruangan atau area, serta barang yang hilang. Kamu bisa memantau statusnya dari riwayat akunmu.
                </p>
            </div>
            <div>
                <x-button
                    variant="primary"
                    :href="auth()->check() && auth()->user()->hasRole('user', 'resepsionis') ? route('laporan-kehilangan.create') : route('login')"
                >
                    Lapor kehilangan
                </x-button>
            </div>
        </div>

        <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; gap: 16px;">
            <div>
                <span class="badge badge-info" style="margin-bottom: 10px;">Langkah 2</span>
                <h2 style="margin: 0 0 8px; font-size: 18px;">Kalau menemukan barang</h2>
                <p class="page-subtitle">
                    Isi laporan penemuan lalu serahkan barang fisik ke resepsionis gedung terkait agar statusnya menjadi tersedia diklaim.
                </p>
            </div>
            <div>
                <x-button
                    variant="secondary"
                    :href="auth()->check() && auth()->user()->hasRole('user', 'resepsionis') ? route('laporan-penemuan.create') : route('login')"
                >
                    Lapor penemuan
                </x-button>
            </div>
        </div>

        <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; gap: 16px;">
            <div>
                <span class="badge badge-info" style="margin-bottom: 10px;">Langkah 3</span>
                <h2 style="margin: 0 0 8px; font-size: 18px;">Kalau mau mengambil barang</h2>
                <p class="page-subtitle">
                    Cek daftar barang temuan, ajukan klaim beserta ciri khusus, dan jika disetujui ambil barang di resepsionis gedung penitipan.
                </p>
            </div>
            <div>
                <x-button variant="secondary" :href="route('barang.index')">Cari barang</x-button>
            </div>
        </div>
    </div>

    <x-alert type="info" title="Lapor langsung tanpa akun">
        Datang ke meja resepsionis
        {{ $lokasis->pluck('nama_gedung')->implode(', ') ?: 'Gedung A, Gedung B, atau Gedung C' }}.
        Petugas membantu mencatat laporan kehilangan, penemuan, maupun klaim secara langsung tanpa perlu membuat akun.
    </x-alert>
@endsection
