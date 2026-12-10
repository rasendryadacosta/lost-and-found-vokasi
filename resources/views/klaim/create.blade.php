@extends('layouts.app')

@section('title', ($isResepsionis ? 'Catat Klaim Kepemilikan' : 'Ajukan Klaim Kepemilikan') . ' — Lost & Found Vokasi UNAIR')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge badge-info">Pengajuan Klaim</span>
            <h1 class="page-title" style="margin-top: 8px;">
                {{ $isResepsionis ? 'Catat Klaim Langsung' : 'Ajukan Klaim Kepemilikan' }}
            </h1>
            <p class="page-subtitle">
                {{ $isResepsionis
                    ? 'Catat klaim pemilik yang datang langsung ke meja layanan dengan menuliskan ciri khusus barang.'
                    : 'Sertakan ciri khusus atau bukti kepemilikan agar resepsionis dapat memverifikasi klaim Anda.' }}
            </p>
        </div>
        <x-button variant="secondary" :href="$isResepsionis ? route('resepsionis.klaim.index') : route('klaim.index')">
            Kembali ke Daftar Klaim
        </x-button>
    </div>

    <div class="grid-2" style="align-items: start;">
        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 18px;">Informasi Barang Temuan</h2>
            <p style="margin: 0 0 8px;"><strong>Nama Barang:</strong> {{ $laporanPenemuan->nama_barang }}</p>
            <p style="margin: 0 0 8px;"><strong>Kategori:</strong> {{ $laporanPenemuan->kategori?->nama_kategori }}</p>
            <p style="margin: 0 0 8px;">
                <strong>Gedung Penitipan (Pengambilan):</strong>
                {{ $laporanPenemuan->penerimaanTitipan?->lokasi?->nama_gedung ?? '—' }}
            </p>
            <p style="margin: 0 0 8px;">
                <strong>Waktu Ditemukan:</strong>
                {{ $laporanPenemuan->waktu_ditemukan?->format('d M Y, H:i') }}
            </p>
            <p style="margin: 0;">
                <strong>Deskripsi Umum:</strong>
                {{ $laporanPenemuan->deskripsi ?? '—' }}
            </p>

            @if ($laporanPenemuan->foto_url)
                <div style="margin-top: 14px;">
                    <img
                        src="{{ $laporanPenemuan->foto_url }}"
                        alt="Foto {{ $laporanPenemuan->nama_barang }}"
                        style="max-width: 100%; max-height: 320px; object-fit: contain; border-radius: var(--sudut-field); border: 1px solid var(--warna-line);"
                    >
                </div>
            @endif
        </div>

        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 18px;">Formulir Klaim Kepemilikan</h2>

            <form method="POST" action="{{ route('klaim.store') }}">
                @csrf
                <input type="hidden" name="laporan_penemuan_id" value="{{ $laporanPenemuan->id }}">

                @error('laporan_penemuan_id')
                    <x-alert type="error">{{ $message }}</x-alert>
                @enderror

                @if ($isResepsionis)
                    <div class="grid-2">
                        <x-form.input
                            name="nama_pengklaim"
                            label="Nama pengklaim"
                            placeholder="Nama lengkap pemilik barang"
                            required
                        />

                        <x-form.input
                            name="kontak_pengklaim"
                            label="Kontak pengklaim (opsional)"
                            placeholder="Nomor HP atau email"
                        />
                    </div>
                @else
                    <div class="alert alert-info" style="margin-bottom: 16px;">
                        Pengklaim tercatat atas nama <strong>{{ auth()->user()->name }}</strong>
                        @if (auth()->user()->phone)
                            ({{ auth()->user()->phone }})
                        @endif
                    </div>
                @endif

                <div class="form-group">
                    <label for="detail_laporan_kehilangan_id" class="form-label">
                        Tautkan Laporan Kehilangan (Opsional)
                    </label>
                    <select
                        id="detail_laporan_kehilangan_id"
                        name="detail_laporan_kehilangan_id"
                        class="form-control @error('detail_laporan_kehilangan_id') is-invalid @enderror"
                    >
                        <option value="">-- Tidak ditautkan ke laporan kehilangan --</option>
                        @foreach ($detailKehilangans as $detail)
                            <option
                                value="{{ $detail->id }}"
                                @selected((string) old('detail_laporan_kehilangan_id') === (string) $detail->id)
                            >
                                {{ $detail->nama_barang }} — {{ \Illuminate\Support\Str::limit($detail->ciri_barang, 50) }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-hint">
                        Jika ditautkan, status barang hilang terkait akan otomatis ditutup saat serah terima selesai.
                    </div>
                    <x-form.error name="detail_laporan_kehilangan_id" />
                </div>

                <x-form.textarea
                    name="ciri_khusus_bukti"
                    label="Ciri khusus atau bukti kepemilikan"
                    rows="4"
                    placeholder="Contoh: Ada stiker inisial di belakang kartu, nomor seri, isi di dalam tas, atau goresan khas"
                    required
                />

                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <x-button type="submit" variant="primary">
                        {{ $isResepsionis ? 'Simpan Klaim' : 'Ajukan Klaim' }}
                    </x-button>
                    <x-button variant="secondary" :href="$isResepsionis ? route('resepsionis.klaim.index') : route('klaim.index')">
                        Batal
                    </x-button>
                </div>
            </form>
        </div>
    </div>
@endsection
