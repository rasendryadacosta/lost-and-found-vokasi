@extends('layouts.app')

@section('title', 'Detail Penerimaan Titipan #' . $titipan->id)

@section('content')
    <div class="page-header">
        <div>
            <span class="badge">T3 · Detail Penerimaan #{{ $titipan->id }}</span>
            <h1 class="page-title" style="margin-top: 8px;">
                {{ $titipan->laporanPenemuan?->nama_barang }}
            </h1>
            <p class="page-subtitle">
                Diterima pada {{ $titipan->waktu_penerimaan?->format('d M Y, H:i') }} · Status:
                <strong>{{ $titipan->laporanPenemuan?->statusLabel() }}</strong>
            </p>
        </div>
        <a href="{{ route('penerimaan-titipan.index') }}" class="btn btn-secondary">Kembali ke Daftar T3</a>
    </div>

    <div class="grid-2">
        <div class="card">
            <h2 style="margin: 0 0 10px; font-size: 16px;">Penyimpanan &amp; Petugas Penerima</h2>
            <p style="margin: 0 0 6px;"><strong>Gedung Penitipan (M1):</strong> {{ $titipan->lokasi?->nama_gedung }}</p>
            <p style="margin: 0 0 6px;"><strong>Tempat Penyimpanan (M3):</strong> {{ $titipan->tempatPenyimpanan?->nama_tempat }}</p>
            <p style="margin: 0 0 6px;"><strong>Diterima Oleh:</strong> {{ $titipan->penerima?->name }}</p>
            <p style="margin: 0 0 6px;"><strong>Waktu Penerimaan:</strong> {{ $titipan->waktu_penerimaan?->format('d M Y, H:i') }}</p>
            <p style="margin: 0;"><strong>Catatan:</strong> {{ $titipan->catatan ?? '—' }}</p>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 10px; font-size: 16px;">Rincian Barang Temuan (T2)</h2>
            <p style="margin: 0 0 6px;"><strong>Kategori (M2):</strong> {{ $titipan->laporanPenemuan?->kategori?->nama_kategori }}</p>
            <p style="margin: 0 0 6px;">
                <strong>Lokasi Penemuan:</strong>
                {{ $titipan->laporanPenemuan?->lokasi?->nama_gedung }} — {{ $titipan->laporanPenemuan?->detail_lokasi }}
            </p>
            <p style="margin: 0 0 6px;"><strong>Penemu:</strong> {{ $titipan->laporanPenemuan?->nama_penemu }}</p>
            <p style="margin: 0 0 6px;"><strong>Kontak Penemu:</strong> {{ $titipan->laporanPenemuan?->kontak_penemu ?? '—' }}</p>
            <p style="margin: 0;"><strong>Deskripsi:</strong> {{ $titipan->laporanPenemuan?->deskripsi ?? '—' }}</p>
        </div>
    </div>
@endsection
