@extends('layouts.app')

@section('title', 'Catat Serah Terima Barang — Lost & Found Vokasi UNAIR')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge badge-info">Serah Terima Barang</span>
            <h1 class="page-title" style="margin-top: 8px;">Catat Serah Terima Barang</h1>
            <p class="page-subtitle">
                Pastikan penerima cocok dengan klaim yang telah disetujui sebelum menyerahkan barang fisik.
            </p>
        </div>
        <x-button variant="secondary" :href="route('resepsionis.serah-terima.index')">Kembali ke Daftar Serah Terima</x-button>
    </div>

    <div class="grid-2" style="align-items: start;">
        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 18px;">Informasi Klaim &amp; Barang Temuan</h2>
            <p style="margin: 0 0 8px;"><strong>Nama Barang:</strong> {{ $klaim->laporanPenemuan?->nama_barang }}</p>
            <p style="margin: 0 0 8px;"><strong>Kategori:</strong> {{ $klaim->laporanPenemuan?->kategori?->nama_kategori }}</p>
            <p style="margin: 0 0 8px;">
                <strong>Gedung &amp; Tempat Penyimpanan:</strong>
                {{ $klaim->laporanPenemuan?->penerimaanTitipan?->lokasi?->nama_gedung ?? '—' }} —
                {{ $klaim->laporanPenemuan?->penerimaanTitipan?->tempatPenyimpanan?->nama_tempat ?? '—' }}
            </p>
            <p style="margin: 0 0 8px;"><strong>Nama Pengklaim:</strong> {{ $klaim->nama_pengklaim }}</p>
            <p style="margin: 0 0 8px;"><strong>Kontak Pengklaim:</strong> {{ $klaim->kontak_pengklaim ?? '—' }}</p>
            <p style="margin: 0 0 8px;">
                <strong>Status Klaim:</strong>
                <x-status-badge :status="$klaim->status" />
            </p>
            <p style="margin: 0 0 8px;"><strong>Diverifikasi Oleh:</strong> {{ $klaim->pemeriksa?->name ?? '—' }}</p>
            <p style="margin: 0;"><strong>Catatan Pemeriksa:</strong> {{ $klaim->catatan_pemeriksaan ?? '—' }}</p>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 18px;">Formulir Serah Terima Barang</h2>

            <form method="POST" action="{{ route('resepsionis.serah-terima.store') }}">
                @csrf
                <input type="hidden" name="klaim_id" value="{{ $klaim->id }}">

                @error('klaim_id')
                    <x-alert type="error">{{ $message }}</x-alert>
                @enderror

                <x-form.input
                    name="nama_penerima"
                    label="Nama penerima barang"
                    :value="$klaim->nama_pengklaim"
                    placeholder="Nama lengkap penerima di meja layanan"
                    required
                />

                <x-form.input
                    name="kontak_penerima"
                    label="Kontak penerima (opsional)"
                    :value="$klaim->kontak_pengklaim"
                    placeholder="Nomor HP atau email penerima"
                />

                <x-form.input
                    name="waktu_serah_terima"
                    type="datetime-local"
                    label="Waktu serah terima"
                    :value="now()->format('Y-m-d\TH:i')"
                    required
                />

                <x-form.textarea
                    name="catatan"
                    label="Catatan serah terima (opsional)"
                    rows="3"
                    placeholder="Contoh: Penerima menunjukkan KTM asli dan menandatangani buku serah terima."
                />

                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <x-button type="submit" variant="primary">Simpan Serah Terima</x-button>
                    <x-button variant="secondary" :href="route('resepsionis.serah-terima.index')">Batal</x-button>
                </div>
            </form>
        </div>
    </div>
@endsection
