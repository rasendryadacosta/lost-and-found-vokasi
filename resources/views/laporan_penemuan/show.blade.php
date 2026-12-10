@extends('layouts.app')

@section('title', 'Detail Laporan Penemuan #' . $laporan->id)

@section('content')
    <div class="page-header">
        <div>
            <span class="badge badge-info">Detail Laporan #{{ $laporan->id }}</span>
            <h1 class="page-title" style="margin-top: 8px;">{{ $laporan->nama_barang }}</h1>
            <p class="page-subtitle">
                Ditemukan di {{ $laporan->lokasi?->nama_gedung }} — {{ $laporan->detail_lokasi }}
                ({{ $laporan->waktu_ditemukan?->format('d M Y, H:i') }})
            </p>
        </div>
        <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
            <x-status-badge :status="$laporan->status" />
            <x-button variant="secondary" :href="route('laporan-penemuan.index')">Buka riwayat</x-button>
        </div>
    </div>

    @if ($laporan->status === \App\Models\LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN)
        <x-alert type="info" title="Langkah berikutnya: Serahkan barang ke resepsionis">
            Temuan ini berstatus <strong>Menunggu dititipkan</strong>. Barang dapat diklaim pemilik setelah resepsionis menerima barang fisik.
        </x-alert>
    @endif

    @if ($canClaim && ! $isResepsionis)
        <x-alert type="info" title="Barang ini milik Anda?">
            Barang sudah dititipkan di resepsionis dan dapat diklaim.
            <x-button variant="primary" size="sm" :href="route('klaim.create', $laporan)">Ajukan klaim</x-button>
        </x-alert>
    @endif

    <div class="grid-2" style="margin-bottom: 18px;">
        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 16px;">Informasi Barang Temuan</h2>
            <p style="margin: 0 0 8px;"><strong>Nama Barang:</strong> {{ $laporan->nama_barang }}</p>
            <p style="margin: 0 0 8px;"><strong>Kategori:</strong> {{ $laporan->kategori?->nama_kategori }}</p>
            <p style="margin: 0 0 8px;"><strong>Gedung:</strong> {{ $laporan->lokasi?->nama_gedung }}</p>
            <p style="margin: 0 0 8px;"><strong>Detail Ruangan / Area:</strong> {{ $laporan->detail_lokasi }}</p>
            <p style="margin: 0;"><strong>Deskripsi:</strong> {{ $laporan->deskripsi }}</p>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 16px;">Data Penemu &amp; Pencatat</h2>
            <p style="margin: 0 0 8px;"><strong>Nama Penemu:</strong> {{ $laporan->nama_penemu }}</p>
            <p style="margin: 0 0 8px;"><strong>Kontak Penemu:</strong> {{ $canSeeContact ? ($laporan->kontak_penemu ?? '—') : 'Disembunyikan' }}</p>
            <p style="margin: 0 0 8px;">
                <strong>Jalur Laporan:</strong>
                {{ $laporan->user_id ? 'Online (Akun User)' : 'Langsung di Meja Resepsionis' }}
            </p>
            <p style="margin: 0;"><strong>Dicatat oleh:</strong> {{ $laporan->pencatat?->name }}</p>
        </div>
    </div>

    @if ($laporan->foto_url)
        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 16px;">Foto Barang Temuan</h2>
            <img
                src="{{ $laporan->foto_url }}"
                alt="Foto {{ $laporan->nama_barang }}"
                style="max-width: 420px; width: 100%; height: auto; border-radius: var(--sudut-field); border: 1px solid var(--warna-line);"
            >
        </div>
    @endif
@endsection
