@extends('layouts.app')

@section('title', 'Serah Terima Barang (T5) — Resepsionis')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge badge-info">T5 · Serah Terima Barang</span>
            <h1 class="page-title" style="margin-top: 8px;">Serah Terima Barang ke Pemilik</h1>
            <p class="page-subtitle">
                Catat penyerahan fisik barang untuk klaim yang sudah disetujui dan tutup status barang menjadi Diserahkan.
            </p>
        </div>
        <x-button variant="secondary" :href="route('resepsionis.dashboard')">Kembali ke Dashboard</x-button>
    </div>

    <div class="card" style="margin-bottom: 20px;">
        <form method="GET" action="{{ route('resepsionis.serah-terima.index') }}" class="search-bar" style="margin-bottom: 0;">
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                class="form-control"
                placeholder="Cari barang, pengklaim, atau penerima..."
            >

            <select name="lokasi_id" class="form-control" style="max-width: 200px;">
                <option value="">Semua Gedung</option>
                @foreach ($lokasis as $lokasi)
                    <option value="{{ $lokasi->id }}" @selected((string) $selectedLokasiId === (string) $lokasi->id)>
                        {{ $lokasi->nama_gedung }}
                    </option>
                @endforeach
            </select>

            <x-button type="submit" variant="secondary">Filter</x-button>
            @if ($search !== '' || ($selectedLokasiId !== null && $selectedLokasiId !== ''))
                <x-button variant="secondary" :href="route('resepsionis.serah-terima.index')">Reset</x-button>
            @endif
        </form>
    </div>

    <div class="card" style="margin-bottom: 20px;">
        <div class="page-header" style="margin-bottom: 12px;">
            <div>
                <h2 style="margin: 0 0 4px; font-size: 18px;">Klaim Disetujui Siap Diserahkan</h2>
                <p class="page-subtitle">Hanya klaim berstatus Disetujui yang dapat diproses untuk serah terima.</p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu Disetujui</th>
                        <th>Barang Temuan</th>
                        <th>Penyimpanan (M1 &amp; M3)</th>
                        <th>Pengklaim</th>
                        <th>Status Klaim</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($siapDiserahkans as $klaim)
                        <tr>
                            <td>{{ $klaim->waktu_verifikasi?->format('d M Y, H:i') ?? '—' }}</td>
                            <td>
                                <strong>{{ $klaim->laporanPenemuan?->nama_barang }}</strong>
                                <div class="form-hint">{{ $klaim->laporanPenemuan?->kategori?->nama_kategori }}</div>
                            </td>
                            <td>
                                <strong>{{ $klaim->laporanPenemuan?->penerimaanTitipan?->lokasi?->nama_gedung ?? '—' }}</strong>
                                <div class="form-hint">{{ $klaim->laporanPenemuan?->penerimaanTitipan?->tempatPenyimpanan?->nama_tempat ?? '—' }}</div>
                            </td>
                            <td>
                                <strong>{{ $klaim->nama_pengklaim }}</strong>
                                @if ($klaim->kontak_pengklaim)
                                    <div class="form-hint">{{ $klaim->kontak_pengklaim }}</div>
                                @endif
                            </td>
                            <td><x-status-badge :status="$klaim->status" /></td>
                            <td>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    <x-button variant="primary" size="sm" :href="route('resepsionis.serah-terima.create', $klaim)">
                                        Serahkan Barang
                                    </x-button>
                                    <x-button variant="secondary" size="sm" :href="route('klaim.show', $klaim)">
                                        Detail Klaim
                                    </x-button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--warna-muted); padding: 24px;">
                                Tidak ada klaim disetujui yang menunggu serah terima.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($siapDiserahkans->hasPages())
            <div class="pagination-wrap">
                {{ $siapDiserahkans->links() }}
            </div>
        @endif
    </div>

    <div class="card">
        <div class="page-header" style="margin-bottom: 12px;">
            <div>
                <h2 style="margin: 0 0 4px; font-size: 18px;">Riwayat Serah Terima Barang</h2>
                <p class="page-subtitle">Daftar barang temuan yang telah resmi diserahkan kepada pemiliknya.</p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu Serah Terima</th>
                        <th>Barang Temuan</th>
                        <th>Penerima</th>
                        <th>Gedung Penitipan</th>
                        <th>Diserahkan Oleh</th>
                        <th>Status Barang</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($riwayatSerahTerimas as $serahTerima)
                        <tr>
                            <td>{{ $serahTerima->waktu_serah_terima?->format('d M Y, H:i') }}</td>
                            <td>
                                <strong>{{ $serahTerima->laporanPenemuan?->nama_barang }}</strong>
                                <div class="form-hint">{{ $serahTerima->laporanPenemuan?->kategori?->nama_kategori }}</div>
                            </td>
                            <td>
                                <strong>{{ $serahTerima->nama_penerima }}</strong>
                                @if ($serahTerima->kontak_penerima)
                                    <div class="form-hint">{{ $serahTerima->kontak_penerima }}</div>
                                @endif
                            </td>
                            <td>{{ $serahTerima->laporanPenemuan?->penerimaanTitipan?->lokasi?->nama_gedung ?? '—' }}</td>
                            <td>{{ $serahTerima->penyerah?->name ?? '—' }}</td>
                            <td><x-status-badge :status="$serahTerima->laporanPenemuan?->status" /></td>
                            <td>
                                <x-button variant="secondary" size="sm" :href="route('resepsionis.serah-terima.show', $serahTerima)">
                                    Detail
                                </x-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; color: var(--warna-muted); padding: 24px;">
                                Belum ada riwayat serah terima barang.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($riwayatSerahTerimas->hasPages())
            <div class="pagination-wrap">
                {{ $riwayatSerahTerimas->links() }}
            </div>
        @endif
    </div>
@endsection
