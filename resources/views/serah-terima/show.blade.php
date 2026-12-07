@extends('layouts.app')

@section('title', 'Detail Serah Terima #' . $serahTerima->id . ' — Lost & Found Vokasi UNAIR')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge badge-info">T5 · Detail Serah Terima #{{ $serahTerima->id }}</span>
            <h1 class="page-title" style="margin-top: 8px;">
                {{ $serahTerima->laporanPenemuan?->nama_barang }}
            </h1>
            <p class="page-subtitle">
                Diserahkan pada {{ $serahTerima->waktu_serah_terima?->format('d M Y, H:i') }} kepada
                <strong>{{ $serahTerima->nama_penerima }}</strong>
            </p>
        </div>
        <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
            <x-status-badge :status="$serahTerima->laporanPenemuan?->status" />
            <x-button variant="secondary" :href="route('resepsionis.serah-terima.index')">Kembali ke Daftar T5</x-button>
        </div>
    </div>

    <div class="grid-2" style="align-items: start;">
        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 18px;">Bukti Penyerahan Barang (T5)</h2>
            <p style="margin: 0 0 8px;"><strong>Nama Penerima:</strong> {{ $serahTerima->nama_penerima }}</p>
            <p style="margin: 0 0 8px;"><strong>Kontak Penerima:</strong> {{ $serahTerima->kontak_penerima ?? '—' }}</p>
            <p style="margin: 0 0 8px;">
                <strong>Waktu Serah Terima:</strong>
                {{ $serahTerima->waktu_serah_terima?->format('d M Y, H:i') }}
            </p>
            <p style="margin: 0 0 8px;"><strong>Petugas Penyerah:</strong> {{ $serahTerima->penyerah?->name ?? '—' }}</p>
            <p style="margin: 0 0 8px;"><strong>Catatan:</strong> {{ $serahTerima->catatan ?? '—' }}</p>
            <p style="margin: 0;">
                <strong>Status Klaim Terkait:</strong>
                <x-status-badge :status="$serahTerima->klaim?->status" />
            </p>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 18px;">Rincian Barang &amp; Klaim Terkait</h2>
            <p style="margin: 0 0 8px;"><strong>Kategori (M2):</strong> {{ $serahTerima->laporanPenemuan?->kategori?->nama_kategori }}</p>
            <p style="margin: 0 0 8px;">
                <strong>Lokasi Penemuan:</strong>
                {{ $serahTerima->laporanPenemuan?->lokasi?->nama_gedung }} — {{ $serahTerima->laporanPenemuan?->detail_lokasi }}
            </p>
            <p style="margin: 0 0 8px;">
                <strong>Gedung &amp; Tempat Penitipan:</strong>
                {{ $serahTerima->laporanPenemuan?->penerimaanTitipan?->lokasi?->nama_gedung ?? '—' }} —
                {{ $serahTerima->laporanPenemuan?->penerimaanTitipan?->tempatPenyimpanan?->nama_tempat ?? '—' }}
            </p>
            <p style="margin: 0 0 8px;"><strong>Pengklaim (T4):</strong> {{ $serahTerima->klaim?->nama_pengklaim }}</p>
            <p style="margin: 0 0 8px;"><strong>Diperiksa Oleh:</strong> {{ $serahTerima->klaim?->pemeriksa?->name ?? '—' }}</p>
            <p style="margin: 0;">
                <x-button variant="secondary" size="sm" :href="route('klaim.show', $serahTerima->klaim_id)">
                    Lihat Detail Klaim #{{ $serahTerima->klaim_id }}
                </x-button>
            </p>
        </div>
    </div>
@endsection
