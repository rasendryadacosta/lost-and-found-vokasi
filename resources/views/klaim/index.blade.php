@extends('layouts.app')

@section('title', ($isResepsionis ? 'Pemeriksaan & Daftar Klaim (T4)' : 'Klaim Kepemilikan (T4)') . ' — Lost & Found Vokasi UNAIR')

@section('content')
    @php
        $indexRoute = $isResepsionis ? route('resepsionis.klaim.index') : route('klaim.index');
    @endphp

    <div class="page-header">
        <div>
            <span class="badge badge-info">T4 · Klaim Kepemilikan</span>
            <h1 class="page-title" style="margin-top: 8px;">
                {{ $isResepsionis ? 'Pemeriksaan & Daftar Klaim' : 'Klaim Kepemilikan Saya' }}
            </h1>
            <p class="page-subtitle">
                {{ $isResepsionis
                    ? 'Periksa bukti kepemilikan pengklaim untuk disetujui atau ditolak, serta catat klaim langsung dari meja layanan.'
                    : 'Ajukan klaim pada barang temuan yang sudah dititipkan dan pantau hasil pemeriksaan resepsionis.' }}
            </p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
            @if ($isResepsionis && $pendingCount > 0)
                <span class="badge badge-proses">{{ $pendingCount }} menunggu pemeriksaan</span>
            @endif
            <x-button variant="secondary" :href="route('dashboard')">Kembali ke Dashboard</x-button>
        </div>
    </div>

    <div class="card" style="margin-bottom: 20px;">
        <form method="GET" action="{{ $indexRoute }}" class="search-bar" style="margin-bottom: 0;">
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                class="form-control"
                placeholder="Cari nama barang atau pengklaim..."
            >

            <select name="status" class="form-control" style="max-width: 210px;">
                <option value="">Semua Status Klaim</option>
                <option value="{{ \App\Models\Klaim::STATUS_DIAJUKAN }}" @selected($selectedStatus === \App\Models\Klaim::STATUS_DIAJUKAN)>Diajukan</option>
                <option value="{{ \App\Models\Klaim::STATUS_DISETUJUI }}" @selected($selectedStatus === \App\Models\Klaim::STATUS_DISETUJUI)>Disetujui</option>
                <option value="{{ \App\Models\Klaim::STATUS_DITOLAK }}" @selected($selectedStatus === \App\Models\Klaim::STATUS_DITOLAK)>Ditolak</option>
                <option value="{{ \App\Models\Klaim::STATUS_SELESAI }}" @selected($selectedStatus === \App\Models\Klaim::STATUS_SELESAI)>Selesai</option>
            </select>

            <x-button type="submit" variant="secondary">Filter</x-button>
            @if ($search !== '' || $selectedStatus !== '')
                <x-button variant="secondary" :href="$indexRoute">Reset</x-button>
            @endif
        </form>
    </div>

    <div class="card" style="margin-bottom: 20px;">
        <div class="page-header" style="margin-bottom: 12px;">
            <div>
                <h2 style="margin: 0 0 4px; font-size: 18px;">
                    {{ $isResepsionis ? 'Daftar Pengajuan Klaim' : 'Riwayat Klaim Saya' }}
                </h2>
                <p class="page-subtitle">
                    {{ $isResepsionis
                        ? 'Klaim berstatus Diajukan ditampilkan di bagian atas untuk segera diperiksa.'
                        : 'Klik Detail untuk melihat catatan pemeriksaan resepsionis atau status serah terima.' }}
                </p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu Pengajuan</th>
                        <th>Barang Temuan</th>
                        <th>Pengklaim</th>
                        <th>Gedung Penitipan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($riwayatKlaims as $klaim)
                        <tr>
                            <td>{{ $klaim->created_at?->format('d M Y, H:i') }}</td>
                            <td>
                                <strong>{{ $klaim->laporanPenemuan?->nama_barang }}</strong>
                                <div class="form-hint">{{ $klaim->laporanPenemuan?->kategori?->nama_kategori }}</div>
                            </td>
                            <td>
                                <strong>{{ $klaim->nama_pengklaim }}</strong>
                                @if ($klaim->kontak_pengklaim)
                                    <div class="form-hint">{{ $klaim->kontak_pengklaim }}</div>
                                @endif
                            </td>
                            <td>{{ $klaim->laporanPenemuan?->penerimaanTitipan?->lokasi?->nama_gedung ?? '—' }}</td>
                            <td><x-status-badge :status="$klaim->status" /></td>
                            <td>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    @if ($isResepsionis && $klaim->isDiajukan())
                                        <x-button variant="primary" size="sm" :href="route('klaim.show', $klaim)">
                                            Periksa
                                        </x-button>
                                    @else
                                        <x-button variant="secondary" size="sm" :href="route('klaim.show', $klaim)">
                                            Detail
                                        </x-button>
                                    @endif

                                    @if ($isResepsionis && $klaim->status === \App\Models\Klaim::STATUS_DISETUJUI && ! $klaim->serahTerima)
                                        <x-button variant="primary" size="sm" :href="route('resepsionis.serah-terima.create', $klaim)">
                                            Serah Terima
                                        </x-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--warna-muted); padding: 24px;">
                                Belum ada pengajuan klaim yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($riwayatKlaims->hasPages())
            <div class="pagination-wrap">
                {{ $riwayatKlaims->links() }}
            </div>
        @endif
    </div>

    <div class="card">
        <div class="page-header" style="margin-bottom: 12px;">
            <div>
                <h2 style="margin: 0 0 4px; font-size: 18px;">Barang Temuan Tersedia Diklaim</h2>
                <p class="page-subtitle">
                    {{ $isResepsionis
                        ? 'Pilih barang di bawah untuk mencatat klaim langsung pemilik yang datang tanpa akun.'
                        : 'Pilih barang yang Anda kenali untuk mengajukan klaim kepemilikan.' }}
                </p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu Ditemukan</th>
                        <th>Barang &amp; Kategori</th>
                        <th>Gedung Penitipan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tersedias as $temuan)
                        <tr>
                            <td>{{ $temuan->waktu_ditemukan?->format('d M Y, H:i') }}</td>
                            <td>
                                <strong>{{ $temuan->nama_barang }}</strong>
                                <div class="form-hint">{{ $temuan->kategori?->nama_kategori }}</div>
                            </td>
                            <td>{{ $temuan->penerimaanTitipan?->lokasi?->nama_gedung ?? '—' }}</td>
                            <td><x-status-badge :status="$temuan->status" /></td>
                            <td>
                                <x-button variant="primary" size="sm" :href="route('klaim.create', $temuan)">
                                    {{ $isResepsionis ? 'Catat Klaim' : 'Ajukan Klaim' }}
                                </x-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--warna-muted); padding: 24px;">
                                Tidak ada barang temuan yang tersedia untuk diklaim saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tersedias->hasPages())
            <div class="pagination-wrap">
                {{ $tersedias->links() }}
            </div>
        @endif
    </div>
@endsection
