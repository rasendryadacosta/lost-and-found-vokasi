@extends('layouts.app')

@section('title', 'Catat Penerimaan Titipan (T3)')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge">T3 · Penerimaan Titipan</span>
            <h1 class="page-title" style="margin-top: 8px;">Catat Penerimaan Barang Titipan</h1>
            <p class="page-subtitle">
                Pastikan barang fisik sesuai dengan laporan temuan, lalu pilih tempat penyimpanan (M3).
            </p>
        </div>
        <a href="{{ route('penerimaan-titipan.index') }}" class="btn btn-secondary">Kembali ke Daftar</a>
    </div>

    <div class="grid-2">
        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 16px;">Informasi Barang Temuan (T2)</h2>
            <p style="margin: 0 0 6px;"><strong>Nama Barang:</strong> {{ $laporanPenemuan->nama_barang }}</p>
            <p style="margin: 0 0 6px;"><strong>Kategori (M2):</strong> {{ $laporanPenemuan->kategori?->nama_kategori }}</p>
            <p style="margin: 0 0 6px;">
                <strong>Lokasi Temuan:</strong>
                {{ $laporanPenemuan->lokasi?->nama_gedung }} — {{ $laporanPenemuan->detail_lokasi }}
            </p>
            <p style="margin: 0 0 6px;">
                <strong>Waktu Ditemukan:</strong>
                {{ $laporanPenemuan->waktu_ditemukan?->format('d M Y, H:i') }}
            </p>
            <p style="margin: 0 0 6px;"><strong>Penemu:</strong> {{ $laporanPenemuan->nama_penemu }}</p>
            <p style="margin: 0 0 6px;"><strong>Kontak Penemu:</strong> {{ $laporanPenemuan->kontak_penemu ?? '—' }}</p>
            <p style="margin: 0;"><strong>Deskripsi / Ciri:</strong> {{ $laporanPenemuan->deskripsi ?? '—' }}</p>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 16px;">Formulir Penitipan di Pos Layanan</h2>

            @if ($tempatPenyimpanans->isEmpty())
                <div class="alert alert-error" style="margin-bottom: 0;">
                    Belum ada tempat penyimpanan (M3) yang aktif. Hubungi Admin untuk menambahkan atau mengaktifkan tempat penyimpanan terlebih dahulu.
                </div>
            @else
                <form method="POST" action="{{ route('penerimaan-titipan.store') }}">
                    @csrf
                    <input type="hidden" name="laporan_penemuan_id" value="{{ $laporanPenemuan->id }}">

                    @error('laporan_penemuan_id')
                        <div class="alert alert-error">{{ $message }}</div>
                    @enderror

                    <div class="form-group">
                        <label for="tempat_penyimpanan_id" class="form-label">Tempat Penyimpanan (M3)</label>
                        <select id="tempat_penyimpanan_id" name="tempat_penyimpanan_id" class="form-control" required>
                            <option value="">-- Pilih Gedung &amp; Tempat Penyimpanan --</option>
                            @foreach ($tempatPenyimpanans as $tempat)
                                <option
                                    value="{{ $tempat->id }}"
                                    @selected((string) old('tempat_penyimpanan_id') === (string) $tempat->id)
                                >
                                    {{ $tempat->lokasi?->nama_gedung }} — {{ $tempat->nama_tempat }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-hint">
                            Gedung pengambilan barang akan mengikuti gedung tempat penyimpanan yang Anda pilih.
                        </div>
                        @error('tempat_penyimpanan_id')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="waktu_penerimaan" class="form-label">Waktu Penerimaan</label>
                        <input
                            id="waktu_penerimaan"
                            type="datetime-local"
                            name="waktu_penerimaan"
                            value="{{ old('waktu_penerimaan', now()->format('Y-m-d\TH:i')) }}"
                            class="form-control"
                            required
                        >
                        @error('waktu_penerimaan')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="catatan" class="form-label">Catatan Pemeriksaan Fisik (Opsional)</label>
                        <textarea
                            id="catatan"
                            name="catatan"
                            rows="3"
                            class="form-control"
                            placeholder="Contoh: Kondisi barang lengkap, disegel dalam plastik bernomor"
                        >{{ old('catatan') }}</textarea>
                        @error('catatan')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <button type="submit" class="btn btn-primary">Simpan Penerimaan Titipan</button>
                        <a href="{{ route('penerimaan-titipan.index') }}" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endsection
