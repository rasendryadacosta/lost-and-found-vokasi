@extends('layouts.app')

@section('title', 'Beranda — Lost & Found Fakultas Vokasi UNAIR')

@section('content')
    <!-- Bagian pengantar layanan Lost & Found sesuai desain Figma Beranda (3:2). -->
    <section
        class="card"
        style="background-color: var(--warna-blue-soft); border-color: var(--warna-blue-line); margin-bottom: 24px; padding: 32px;"
    >
        <div class="grid-2" style="align-items: center; gap: 28px;">
            <div>
                <p style="margin: 0 0 8px; font-size: 15px; font-weight: 600; color: var(--warna-blue);">
                    Fakultas Vokasi Universitas Airlangga
                </p>
                <h1 style="margin: 0 0 12px; font-size: 40px; line-height: 1.15; font-weight: 700; color: var(--warna-ink);">
                    Barang hilang<br>atau ketemu?
                </h1>
                <p class="page-subtitle" style="max-width: 560px; margin-bottom: 20px; font-size: 16px;">
                    Cari barang yang sudah dititipkan atau buat laporan untuk Gedung A, B, dan C.
                </p>

                <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                    @auth
                        @if (auth()->user()->hasRole('user', 'resepsionis'))
                            <x-button variant="primary" :href="route('laporan-kehilangan.create')">Lapor kehilangan</x-button>
                            <x-button variant="secondary" :href="route('laporan-penemuan.create')">Lapor penemuan</x-button>
                        @else
                            <x-button variant="primary" :href="route('dashboard')">Buka dashboard</x-button>
                        @endif
                    @else
                        <x-button variant="primary" :href="route('login')">Lapor kehilangan</x-button>
                        <x-button variant="secondary" :href="route('login')">Lapor penemuan</x-button>
                    @endauth
                </div>
            </div>

            <div
                style="background-color: var(--warna-navy); color: var(--warna-surface); border-radius: var(--sudut-field); padding: 24px;"
            >
                <h2 style="margin: 0 0 6px; font-size: 21px; font-weight: 700;">Titip atau ambil barang</h2>
                <p style="margin: 0 0 16px; font-size: 14px; color: var(--warna-inverse-dim);">
                    Hubungi resepsionis di gedung tempat barang dititipkan.
                </p>

                @foreach (['A' => 'Resepsionis Gedung A', 'B' => 'Resepsionis Gedung B', 'C' => 'Resepsionis Gedung C'] as $kode => $namaPos)
                    <div style="display: flex; align-items: center; gap: 12px; padding: 10px 0; border-top: 1px solid var(--warna-blue);">
                        <span
                            style="width: 30px; height: 28px; border-radius: var(--sudut-field); background-color: var(--warna-surface); color: var(--warna-navy); display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 13px; flex-shrink: 0;"
                        >
                            {{ $kode }}
                        </span>
                        <span style="font-size: 14px; font-weight: 500;">{{ $namaPos }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Daftar barang temuan terbaru berstatus Tersedia diklaim tanpa data kontak pribadi. -->
    <section id="daftar-barang" class="card" style="margin-bottom: 24px;">
        <div class="page-header" style="margin-bottom: 14px; align-items: center;">
            <div>
                <h2 style="margin: 0 0 4px; font-size: 22px; font-weight: 700;">Barang temuan terbaru</h2>
                <p class="page-subtitle">Barang temuan yang sudah dititipkan di meja resepsionis dan siap diklaim pemiliknya.</p>
            </div>
            <a href="{{ route('barang.index', ['tab' => 'temuan']) }}" style="font-size: 15px; font-weight: 600; color: var(--warna-muted);">
                Lihat semua barang
            </a>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Barang</th>
                        <th>Lokasi kejadian</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentFoundItems as $item)
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    @if ($item->foto_url)
                                        <img class="foto-thumb" width="52" height="52" src="{{ $item->foto_url }}" alt="Foto {{ $item->nama_barang }}" loading="lazy" decoding="async" onerror="this.outerHTML='<span class=&quot;foto-thumb foto-thumb--empty&quot; aria-hidden=&quot;true&quot;>&#128247;</span>'">
                                    @else
                                        <span class="foto-thumb foto-thumb--empty" aria-hidden="true">&#128247;</span>
                                    @endif
                                    <div>
                                        <strong>{{ $item->nama_barang }}</strong>
                                        <div class="form-hint">{{ $item->kategori?->nama_kategori }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $item->lokasi?->nama_gedung }} · {{ $item->detail_lokasi }}</td>
                            <td>{{ $item->waktu_ditemukan?->format('d M Y') }}</td>
                            <td><x-status-badge :status="$item->status" /></td>
                            <td>
                                <a href="{{ route('barang.show', $item) }}" style="font-weight: 600; color: var(--warna-muted);">Lihat</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--warna-muted); padding: 20px;">
                                Belum ada barang temuan yang tersedia diklaim saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Ringkasan publik laporan kehilangan terbuka tanpa menampilkan nama atau kontak pelapor. -->
    <section class="card" style="margin-bottom: 24px;">
        <div class="page-header" style="margin-bottom: 14px; align-items: center;">
            <div>
                <h2 style="margin: 0 0 4px; font-size: 22px; font-weight: 700;">Ringkasan Laporan Kehilangan Terbuka</h2>
                <p class="page-subtitle">Jika menemukan barang di bawah ini, silakan lapor atau serahkan ke meja resepsionis gedung terkait.</p>
            </div>
            <a href="{{ route('barang.index', ['tab' => 'kehilangan']) }}" style="font-size: 15px; font-weight: 600; color: var(--warna-muted);">
                Lihat semua kehilangan
            </a>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Barang yang Dicari</th>
                        <th>Lokasi kejadian</th>
                        <th>Waktu</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($openLostReports as $report)
                        <tr>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 8px;">
                                    @foreach ($report->details as $detail)
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            @if ($detail->foto_url)
                                                <img class="foto-thumb" width="52" height="52" src="{{ $detail->foto_url }}" alt="Foto {{ $detail->nama_barang }}" loading="lazy" decoding="async" onerror="this.outerHTML='<span class=&quot;foto-thumb foto-thumb--empty&quot; aria-hidden=&quot;true&quot;>&#128247;</span>'">
                                            @else
                                                <span class="foto-thumb foto-thumb--empty" aria-hidden="true">&#128247;</span>
                                            @endif
                                            <div>
                                                <strong>{{ $detail->nama_barang }}</strong>
                                                <span class="form-hint" style="display: inline;">({{ $detail->kategori?->nama_kategori }})</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td>{{ $report->lokasi?->nama_gedung }} · {{ $report->detail_lokasi }}</td>
                            <td>{{ $report->waktu_kejadian?->format('d M Y, H:i') }}</td>
                            <td><x-status-badge :status="$report->status" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align: center; color: var(--warna-muted); padding: 20px;">
                                Belum ada laporan kehilangan terbuka saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section id="panduan" class="grid-3">
        <div class="card">
            <h3 style="margin: 0 0 6px; font-size: 16px;">1. Lapor Kehilangan atau Temuan</h3>
            <p class="page-subtitle">
                Masuk sebagai User untuk melapor lewat web, atau datang langsung ke meja resepsionis gedung terdekat tanpa akun.
            </p>
        </div>
        <div class="card">
            <h3 style="margin: 0 0 6px; font-size: 16px;">2. Penitipan di Resepsionis</h3>
            <p class="page-subtitle">
                Barang temuan yang diterima fisik oleh resepsionis dicatat tempat penyimpanannya agar siap diklaim pemilik.
            </p>
        </div>
        <div class="card">
            <h3 style="margin: 0 0 6px; font-size: 16px;">3. Klaim &amp; Pengambilan</h3>
            <p class="page-subtitle">
                Pemilik mengajukan ciri khusus sebagai bukti. Setelah disetujui, ambil barang di resepsionis gedung penitipan.
            </p>
        </div>
    </section>
@endsection
