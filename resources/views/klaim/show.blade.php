@extends('layouts.app')

@section('title', 'Detail Klaim #' . $klaim->id . ' — Lost & Found Vokasi UNAIR')

@section('content')
    @php
        $backRoute = $isResepsionis ? route('resepsionis.klaim.index') : route('klaim.index');
    @endphp

    <div class="page-header">
        <div>
            <span class="badge badge-info">Detail Klaim #{{ $klaim->id }}</span>
            <h1 class="page-title" style="margin-top: 8px;">
                {{ $klaim->laporanPenemuan?->nama_barang }}
            </h1>
            <p class="page-subtitle">
                Diajukan pada {{ $klaim->created_at?->format('d M Y, H:i') }} oleh <strong>{{ $klaim->nama_pengklaim }}</strong>
            </p>
        </div>
        <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
            <x-status-badge :status="$klaim->status" />
            <x-button variant="secondary" :href="$backRoute">Kembali ke Daftar Klaim</x-button>
        </div>
    </div>

    <div class="grid-2" style="align-items: start; margin-bottom: 20px;">
        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 18px;">Rincian Pengajuan Klaim</h2>
            <p style="margin: 0 0 8px;"><strong>Nama Pengklaim:</strong> {{ $klaim->nama_pengklaim }}</p>
            <p style="margin: 0 0 8px;"><strong>Kontak Pengklaim:</strong> {{ $klaim->kontak_pengklaim ?? '—' }}</p>
            <p style="margin: 0 0 8px;">
                <strong>Jalur Pengajuan:</strong>
                {{ $klaim->user_id ? 'Online (Akun User)' : 'Langsung di Meja Resepsionis' }}
            </p>
            <p style="margin: 0 0 8px;"><strong>Dicatat Oleh:</strong> {{ $klaim->pencatat?->name ?? '—' }}</p>
            <p style="margin: 0 0 8px;">
                <strong>Tautan Laporan Kehilangan:</strong>
                @if ($klaim->detailKehilangan)
                    {{ $klaim->detailKehilangan->nama_barang }} ({{ $klaim->detailKehilangan->kategori?->nama_kategori }})
                @else
                    —
                @endif
            </p>
            <div style="margin-top: 12px; padding: 12px; background: var(--warna-pale); border-radius: var(--sudut-field);">
                <div class="form-hint" style="margin-top: 0; margin-bottom: 4px;">Ciri Khusus / Bukti Kepemilikan</div>
                <div style="color: var(--warna-ink); white-space: pre-line;">{{ $klaim->ciri_khusus_bukti }}</div>
            </div>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 18px;">Informasi Barang Temuan</h2>
            <p style="margin: 0 0 8px;"><strong>Nama Barang:</strong> {{ $klaim->laporanPenemuan?->nama_barang }}</p>
            <p style="margin: 0 0 8px;"><strong>Kategori:</strong> {{ $klaim->laporanPenemuan?->kategori?->nama_kategori }}</p>
            <p style="margin: 0 0 8px;">
                <strong>Lokasi Penemuan:</strong>
                {{ $klaim->laporanPenemuan?->lokasi?->nama_gedung }} — {{ $klaim->laporanPenemuan?->detail_lokasi }}
            </p>
            <p style="margin: 0 0 8px;">
                <strong>Gedung Penitipan (Pengambilan):</strong>
                {{ $klaim->laporanPenemuan?->penerimaanTitipan?->lokasi?->nama_gedung ?? '—' }}
            </p>
            @if ($isResepsionis)
                <p style="margin: 0 0 8px;">
                    <strong>Tempat Penyimpanan:</strong>
                    {{ $klaim->laporanPenemuan?->penerimaanTitipan?->tempatPenyimpanan?->nama_tempat ?? '—' }}
                </p>
            @endif
            <p style="margin: 0;">
                <strong>Status Barang Temuan:</strong>
                <x-status-badge :status="$klaim->laporanPenemuan?->status" />
            </p>
            @if ($klaim->laporanPenemuan?->foto_url)
                <div style="margin-top: 14px;">
                    <img
                        src="{{ $klaim->laporanPenemuan->foto_url }}"
                        alt="Foto {{ $klaim->laporanPenemuan->nama_barang }}"
                        style="max-width: 100%; max-height: 240px; object-fit: contain; border-radius: var(--sudut-field); border: 1px solid var(--warna-line);"
                    >
                </div>
            @endif
        </div>
    </div>

    @if (! $klaim->isDiajukan())
        <div class="card" style="margin-bottom: 20px;">
            <h2 style="margin: 0 0 12px; font-size: 18px;">Hasil Pemeriksaan Resepsionis</h2>
            <p style="margin: 0 0 8px;">
                <strong>Keputusan:</strong>
                <x-status-badge :status="$klaim->status" />
            </p>
            <p style="margin: 0 0 8px;"><strong>Diperiksa Oleh:</strong> {{ $klaim->pemeriksa?->name ?? '—' }}</p>
            <p style="margin: 0 0 8px;">
                <strong>Waktu Verifikasi:</strong>
                {{ $klaim->waktu_verifikasi?->format('d M Y, H:i') ?? '—' }}
            </p>
            <p style="margin: 0;"><strong>Catatan Pemeriksa:</strong> {{ $klaim->catatan_pemeriksaan ?? '—' }}</p>
        </div>
    @endif

    @if ($isResepsionis && $klaim->isDiajukan())
        <div class="card" style="margin-bottom: 20px;">
            <h2 style="margin: 0 0 6px; font-size: 18px;">Pemeriksaan Klaim oleh Resepsionis</h2>
            <p class="page-subtitle" style="margin-bottom: 16px;">
                Cocokkan ciri khusus pengklaim dengan barang fisik di tempat penyimpanan, lalu tentukan keputusan pemeriksaan.
            </p>

            <form method="POST" action="{{ route('resepsionis.klaim.verifikasi', $klaim) }}">
                @csrf
                @method('PATCH')

                <div class="form-group">
                    <label for="keputusan" class="form-label">
                        Keputusan Pemeriksaan <span style="color: var(--warna-red-ink);" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="keputusan"
                        name="keputusan"
                        class="form-control @error('keputusan') is-invalid @enderror"
                        required
                    >
                        <option value="">-- Pilih Keputusan --</option>
                        <option value="{{ \App\Models\Klaim::STATUS_DISETUJUI }}" @selected(old('keputusan') === \App\Models\Klaim::STATUS_DISETUJUI)>
                            Setujui Klaim (Barang siap diserahkan)
                        </option>
                        <option value="{{ \App\Models\Klaim::STATUS_DITOLAK }}" @selected(old('keputusan') === \App\Models\Klaim::STATUS_DITOLAK)>
                            Tolak Klaim
                        </option>
                    </select>
                    <div class="form-hint">
                        Jika disetujui, status barang menjadi Menunggu diambil dan klaim lain berstatus Diajukan pada barang ini otomatis ditolak.
                    </div>
                    <x-form.error name="keputusan" />
                </div>

                <x-form.textarea
                    name="catatan_pemeriksaan"
                    label="Catatan pemeriksa"
                    rows="3"
                    placeholder="Contoh: Ciri khusus stiker dan nomor seri cocok dengan fisik barang."
                    required
                />

                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <x-button type="submit" variant="primary">Simpan Keputusan Pemeriksaan</x-button>
                </div>
            </form>
        </div>
    @endif

    @if ($klaim->status === \App\Models\Klaim::STATUS_DISETUJUI && ! $klaim->serahTerima)
        <x-alert type="info" title="Klaim disetujui — Menunggu serah terima">
            Barang berstatus <strong>Menunggu diambil</strong> di Resepsionis
            <strong>{{ $klaim->laporanPenemuan?->penerimaanTitipan?->lokasi?->nama_gedung ?? $klaim->laporanPenemuan?->lokasi?->nama_gedung }}</strong>.
            @if ($isResepsionis)
                <div style="margin-top: 10px;">
                    <x-button variant="primary" size="sm" :href="route('resepsionis.serah-terima.create', $klaim)">
                        Catat Serah Terima Barang
                    </x-button>
                </div>
            @endif
        </x-alert>
    @endif

    @if ($klaim->serahTerima)
        <div class="card">
            <div class="page-header" style="margin-bottom: 12px; align-items: center;">
                <h2 style="margin: 0; font-size: 18px;">Bukti Serah Terima Barang</h2>
                @if ($isResepsionis)
                    <x-button variant="secondary" size="sm" :href="route('resepsionis.serah-terima.show', $klaim->serahTerima)">
                        Lihat Detail Serah Terima
                    </x-button>
                @endif
            </div>
            <p style="margin: 0 0 8px;"><strong>Nama Penerima:</strong> {{ $klaim->serahTerima->nama_penerima }}</p>
            <p style="margin: 0 0 8px;"><strong>Kontak Penerima:</strong> {{ $klaim->serahTerima->kontak_penerima ?? '—' }}</p>
            <p style="margin: 0 0 8px;">
                <strong>Waktu Serah Terima:</strong>
                {{ $klaim->serahTerima->waktu_serah_terima?->format('d M Y, H:i') }}
            </p>
            <p style="margin: 0 0 8px;"><strong>Diserahkan Oleh:</strong> {{ $klaim->serahTerima->penyerah?->name ?? '—' }}</p>
            <p style="margin: 0;"><strong>Catatan:</strong> {{ $klaim->serahTerima->catatan ?? '—' }}</p>
        </div>
    @endif
@endsection
