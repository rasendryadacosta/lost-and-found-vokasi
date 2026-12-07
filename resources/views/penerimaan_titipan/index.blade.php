@extends('layouts.app')

@section('title', 'Penerimaan Titipan (T3) — Resepsionis')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge">T3 · Penerimaan Titipan</span>
            <h1 class="page-title" style="margin-top: 8px;">Penerimaan Titipan Barang Temuan</h1>
            <p class="page-subtitle">
                Cocokkan barang temuan fisik yang dibawa ke meja layanan dan tentukan tempat penyimpanannya (M3).
            </p>
        </div>
        <a href="{{ route('resepsionis.dashboard') }}" class="btn btn-secondary">Kembali ke Dashboard</a>
    </div>

    <div class="card" style="margin-bottom: 20px;">
        <form method="GET" action="{{ route('penerimaan-titipan.index') }}" class="search-bar" style="margin-bottom: 0;">
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                class="form-control"
                placeholder="Cari barang, detail lokasi, penemu, atau loker..."
            >

            <select name="lokasi_id" class="form-control" style="max-width: 200px;">
                <option value="">Semua Gedung</option>
                @foreach ($lokasis as $lokasi)
                    <option value="{{ $lokasi->id }}" @selected((string) $selectedLokasiId === (string) $lokasi->id)>
                        {{ $lokasi->nama_gedung }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-secondary">Filter</button>
            @if ($search !== '' || ($selectedLokasiId !== null && $selectedLokasiId !== ''))
                <a href="{{ route('penerimaan-titipan.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>
    </div>

    <div class="card" style="margin-bottom: 20px;">
        <div class="page-header" style="margin-bottom: 12px;">
            <div>
                <h2 style="margin: 0 0 4px; font-size: 17px;">Barang Temuan Menunggu Dititipkan</h2>
                <p class="page-subtitle">Pilih barang di bawah untuk dicatat penerimaan fisiknya ke tempat penyimpanan.</p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu Ditemukan</th>
                        <th>Barang &amp; Kategori</th>
                        <th>Lokasi Penemuan</th>
                        <th>Penemu</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pendingTemuans as $temuan)
                        <tr>
                            <td>{{ $temuan->waktu_ditemukan?->format('d M Y, H:i') }}</td>
                            <td>
                                <strong>{{ $temuan->nama_barang }}</strong>
                                <div class="form-hint">{{ $temuan->kategori?->nama_kategori }}</div>
                            </td>
                            <td>
                                <strong>{{ $temuan->lokasi?->nama_gedung }}</strong>
                                <div class="form-hint">{{ $temuan->detail_lokasi }}</div>
                            </td>
                            <td>
                                {{ $temuan->nama_penemu }}
                                @if ($temuan->kontak_penemu)
                                    <div class="form-hint">{{ $temuan->kontak_penemu }}</div>
                                @endif
                            </td>
                            <td><span class="badge">{{ $temuan->statusLabel() }}</span></td>
                            <td>
                                <a href="{{ route('penerimaan-titipan.create', $temuan) }}" class="btn btn-primary btn-sm">
                                    Terima Titipan
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 24px;">
                                Tidak ada laporan penemuan yang menunggu dititipkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pendingTemuans->hasPages())
            <div class="pagination-wrap">
                {{ $pendingTemuans->links() }}
            </div>
        @endif
    </div>

    <div class="card">
        <div class="page-header" style="margin-bottom: 12px;">
            <div>
                <h2 style="margin: 0 0 4px; font-size: 17px;">Riwayat Penerimaan Titipan</h2>
                <p class="page-subtitle">Daftar barang yang sudah diterima dan disimpan oleh resepsionis.</p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu Penerimaan</th>
                        <th>Barang Temuan</th>
                        <th>Gedung &amp; Tempat Penyimpanan</th>
                        <th>Diterima Oleh</th>
                        <th>Status Barang</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($riwayatTitipans as $titipan)
                        <tr>
                            <td>{{ $titipan->waktu_penerimaan?->format('d M Y, H:i') }}</td>
                            <td>
                                <strong>{{ $titipan->laporanPenemuan?->nama_barang }}</strong>
                                <div class="form-hint">{{ $titipan->laporanPenemuan?->kategori?->nama_kategori }}</div>
                            </td>
                            <td>
                                <strong>{{ $titipan->lokasi?->nama_gedung }}</strong>
                                <div class="form-hint">{{ $titipan->tempatPenyimpanan?->nama_tempat }}</div>
                            </td>
                            <td>{{ $titipan->penerima?->name }}</td>
                            <td>
                                <span class="badge badge-active">
                                    {{ $titipan->laporanPenemuan?->statusLabel() }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('penerimaan-titipan.show', $titipan) }}" class="btn btn-secondary btn-sm">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 24px;">
                                Belum ada riwayat penerimaan titipan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($riwayatTitipans->hasPages())
            <div class="pagination-wrap">
                {{ $riwayatTitipans->links() }}
            </div>
        @endif
    </div>
@endsection
