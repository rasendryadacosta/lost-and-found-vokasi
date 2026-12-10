@extends('layouts.app')

@section('title', $item->nama_barang . ' — Detail Barang Temuan')

@section('content')
    <div style="margin-bottom: 16px;">
        <a href="{{ route('barang.index', ['tab' => 'temuan']) }}" style="font-size: 14px; font-weight: 600; color: var(--warna-muted);">
            &larr; Kembali ke daftar barang
        </a>
    </div>

    <div class="page-header">
        <div>
            <h1 class="page-title">{{ $item->nama_barang }}</h1>
            <div style="margin-top: 6px;">
                <x-status-badge :status="$item->status" />
            </div>
        </div>
    </div>

    <div class="grid-2" style="align-items: start;">
        <div class="card">
            <h2 style="margin: 0 0 14px; font-size: 18px;">Informasi barang</h2>

            <div style="margin-bottom: 12px;">
                <div class="form-hint" style="margin-top: 0;">Kategori</div>
                <strong>{{ $item->kategori?->nama_kategori }}</strong>
            </div>

            <div style="margin-bottom: 12px;">
                <div class="form-hint" style="margin-top: 0;">Lokasi ditemukan</div>
                <strong>{{ $item->lokasi?->nama_gedung }} · {{ $item->detail_lokasi }}</strong>
            </div>

            <div style="margin-bottom: 12px;">
                <div class="form-hint" style="margin-top: 0;">Tanggal ditemukan</div>
                <strong>{{ $item->waktu_ditemukan?->format('d M Y, H:i') }}</strong>
            </div>

            <div style="margin-bottom: 12px;">
                <div class="form-hint" style="margin-top: 0;">Pengambilan</div>
                <strong>Resepsionis {{ $gedungPengambilan }}</strong>
            </div>

            <div>
                <div class="form-hint" style="margin-top: 0;">Deskripsi umum</div>
                <p style="margin: 4px 0 0; color: var(--warna-ink);">{{ $item->deskripsi }}</p>
            </div>

            @if ($item->foto_url)
                <div style="margin-top: 16px;">
                    <img
                        src="{{ $item->foto_url }}"
                        alt="Foto {{ $item->nama_barang }}"
                        style="max-width: 100%; max-height: 360px; object-fit: contain; border-radius: var(--sudut-field); border: 1px solid var(--warna-line);"
                    >
                </div>
            @endif
        </div>

        <div class="card">
            <h2 style="margin: 0 0 8px; font-size: 18px;">Ini barangmu?</h2>
            <p class="page-subtitle" style="margin-bottom: 16px;">
                Siapkan ciri khusus yang bisa membantu resepsionis memastikan kepemilikan barang sebelum pengambilan.
            </p>

            @if (Route::has('klaim.create'))
                <x-button variant="primary" :href="route('klaim.create', $item)" style="width: 100%;">
                    Ajukan klaim
                </x-button>
            @elseif (! auth()->check())
                <x-button variant="primary" :href="route('login')" style="width: 100%;">
                    Masuk untuk ajukan klaim
                </x-button>
            @else
                <x-alert type="info" style="margin-bottom: 0;">
                    Silakan datang ke meja <strong>Resepsionis {{ $gedungPengambilan }}</strong> untuk verifikasi kepemilikan barang ini.
                </x-alert>
            @endif

            <p class="form-hint" style="margin-top: 12px;">
                Kamu juga bisa mengajukan klaim langsung ke meja resepsionis {{ $gedungPengambilan }} tanpa akun.
            </p>
        </div>
    </div>
@endsection
