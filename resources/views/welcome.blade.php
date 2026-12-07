@extends('layouts.app')

@section('title', 'Beranda — Lost & Found Fakultas Vokasi UNAIR')

@section('content')
    <!-- Bagian pengantar layanan Lost & Found untuk Gedung A, Gedung B, dan Gedung C. -->
    <section class="card" style="margin-bottom: 20px;">
        <span class="badge" style="margin-bottom: 10px;">Fakultas Vokasi UNAIR · Gedung A, B &amp; C</span>
        <h1 class="page-title" style="font-size: 26px;">Pelaporan Barang Hilang &amp; Temuan</h1>
        <p class="page-subtitle" style="max-width: 720px; margin-bottom: 18px;">
            Laporkan barang hilang, catat barang temuan, dan pantau proses klaim di resepsionis Gedung A, Gedung B, atau Gedung C Fakultas Vokasi Universitas Airlangga.
        </p>

        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-primary">Buka Dashboard Saya</a>
                @if (auth()->user()->hasRole('user', 'resepsionis'))
                    <a href="{{ route('laporan-kehilangan.create') }}" class="btn btn-secondary">+ Lapor Kehilangan</a>
                    <a href="{{ route('laporan-penemuan.create') }}" class="btn btn-secondary">+ Lapor Penemuan</a>
                @endif
            @else
                <a href="{{ route('login') }}" class="btn btn-primary">Masuk ke Sistem</a>
                <a href="{{ route('register') }}" class="btn btn-secondary">Daftar Akun User</a>
            @endauth
        </div>
    </section>

    <section class="grid-3" style="margin-bottom: 20px;">
        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">1. Lapor Kehilangan atau Temuan</h2>
            <p class="page-subtitle">
                Masuk sebagai User untuk melapor lewat web, atau datang langsung ke meja resepsionis gedung terdekat tanpa perlu membuat akun.
            </p>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">2. Penitipan di Resepsionis</h2>
            <p class="page-subtitle">
                Barang temuan yang diterima fisik oleh resepsionis dicatat tempat penyimpanannya sehingga statusnya siap diklaim pemilik.
            </p>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">3. Klaim &amp; Pengambilan</h2>
            <p class="page-subtitle">
                Pemilik mengajukan bukti kepemilikan. Setelah disetujui, barang dapat diambil di resepsionis gedung tempat penitipan.
            </p>
        </div>
    </section>

    <!-- Ringkasan publik laporan kehilangan terbuka tanpa menampilkan kontak pribadi pelapor. -->
    <section class="card">
        <div class="page-header" style="margin-bottom: 12px;">
            <div>
                <h2 style="margin: 0 0 4px; font-size: 18px;">Ringkasan Laporan Kehilangan Terbuka</h2>
                <p class="page-subtitle">Jika menemukan barang di bawah ini, silakan lapor atau serahkan ke meja resepsionis gedung terkait.</p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Gedung &amp; Area</th>
                        <th>Barang yang Dicari</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($openLostReports as $report)
                        <tr>
                            <td>{{ $report->waktu_kejadian?->format('d M Y, H:i') }}</td>
                            <td>
                                <strong>{{ $report->lokasi?->nama_gedung }}</strong><br>
                                <span class="page-subtitle">{{ $report->detail_lokasi }}</span>
                            </td>
                            <td>
                                @foreach ($report->details as $detail)
                                    <div>
                                        <strong>{{ $detail->nama_barang }}</strong>
                                        <span class="page-subtitle">({{ $detail->kategori?->nama_kategori }})</span>
                                    </div>
                                @endforeach
                            </td>
                            <td><span class="badge">Terbuka</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align: center; color: var(--text-muted); padding: 20px;">
                                Belum ada laporan kehilangan terbuka saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
