@extends('layouts.app')

@section('title', 'Daftar Laporan Penemuan')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge badge-info">Laporan Penemuan</span>
            <h1 class="page-title" style="margin-top: 8px;">
                {{ $onlyMine ? 'Laporan Penemuan Saya' : 'Semua Laporan Penemuan' }}
            </h1>
            <p class="page-subtitle">
                {{ $onlyMine ? 'Pantau status barang temuan yang sudah Anda laporkan.' : 'Lihat barang temuan dari semua pengguna. Jika salah satunya milik Anda dan sudah dititipkan, ajukan klaim dari Detail.' }}
            </p>
        </div>
        <x-button variant="primary" :href="route('laporan-penemuan.create')">+ Lapor penemuan</x-button>
    </div>

    @unless ($isResepsionis)
        <div class="tabs" style="display: flex; gap: 8px; margin-bottom: 14px;">
            <a href="{{ route('laporan-penemuan.index') }}" class="btn {{ $onlyMine ? 'btn-secondary' : 'btn-primary' }} btn-sm">Semua laporan</a>
            <a href="{{ route('laporan-penemuan.index', ['milik' => 1]) }}" class="btn {{ $onlyMine ? 'btn-primary' : 'btn-secondary' }} btn-sm">Laporan saya</a>
        </div>
    @endunless

    <div class="card">
        <form method="GET" action="{{ route('laporan-penemuan.index') }}" class="search-bar">
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                class="form-control"
                placeholder="Cari barang, detail ruang, atau penemu..."
            >

            <select name="lokasi_id" class="form-control" style="max-width: 180px;">
                <option value="">Semua Gedung</option>
                @foreach ($lokasis as $lokasi)
                    <option value="{{ $lokasi->id }}" @selected((string) $selectedLokasiId === (string) $lokasi->id)>
                        {{ $lokasi->nama_gedung }}
                    </option>
                @endforeach
            </select>

            <select name="kategori_id" class="form-control" style="max-width: 190px;">
                <option value="">Semua Kategori</option>
                @foreach ($kategoris as $kategori)
                    <option value="{{ $kategori->id }}" @selected((string) $selectedKategoriId === (string) $kategori->id)>
                        {{ $kategori->nama_kategori }}
                    </option>
                @endforeach
            </select>

            <select name="status" class="form-control" style="max-width: 190px;">
                <option value="">Semua Status</option>
                <option value="menunggu_dititipkan" @selected($selectedStatus === 'menunggu_dititipkan')>Menunggu dititipkan</option>
                <option value="tersedia_diklaim" @selected($selectedStatus === 'tersedia_diklaim')>Tersedia diklaim</option>
                <option value="menunggu_diambil" @selected($selectedStatus === 'menunggu_diambil')>Menunggu diambil</option>
                <option value="diserahkan" @selected($selectedStatus === 'diserahkan')>Diserahkan</option>
            </select>

            @if ($onlyMine)
                <input type="hidden" name="milik" value="1">
            @endif
            <x-button type="submit" variant="secondary">Filter</x-button>
            @if ($search !== '' || $selectedLokasiId || $selectedKategoriId || $selectedStatus)
                <x-button variant="secondary" :href="route('laporan-penemuan.index')">Reset</x-button>
            @endif
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu Ditemukan</th>
                        <th>Barang &amp; Kategori</th>
                        <th>Lokasi Temuan</th>
                        <th>Penemu</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($laporans as $laporan)
                        <tr>
                            <td>{{ $laporan->waktu_ditemukan?->format('d M Y, H:i') }}</td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    @if ($laporan->foto_url)
                                        <img class="foto-thumb" width="52" height="52" src="{{ $laporan->foto_url }}" alt="Foto {{ $laporan->nama_barang }}" loading="lazy" decoding="async" onerror="this.outerHTML='<span class=&quot;foto-thumb foto-thumb--empty&quot; aria-hidden=&quot;true&quot;>&#128247;</span>'">
                                    @else
                                        <span class="foto-thumb foto-thumb--empty" aria-hidden="true">&#128247;</span>
                                    @endif
                                    <div>
                                        <strong>{{ $laporan->nama_barang }}</strong>
                                        <div class="form-hint">{{ $laporan->kategori?->nama_kategori }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <strong>{{ $laporan->lokasi?->nama_gedung }}</strong><br>
                                <span class="page-subtitle" style="font-size: 13px;">{{ $laporan->detail_lokasi }}</span>
                            </td>
                            <td>
                                {{ $laporan->nama_penemu }}
                                @if ($laporan->user_id !== null && $laporan->user_id === auth()->id())
                                    <div class="form-hint">Laporan Anda</div>
                                @endif
                                @if ($laporan->user_id === null)
                                    <div class="form-hint">Via Resepsionis ({{ $laporan->pencatat?->name }})</div>
                                @endif
                            </td>
                            <td>
                                <x-status-badge :status="$laporan->status" />
                            </td>
                            <td>
                                <x-button variant="secondary" size="sm" :href="route('laporan-penemuan.show', $laporan)">
                                    Detail
                                </x-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--warna-muted); padding: 24px;">
                                Belum ada laporan penemuan yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($laporans->hasPages())
            <div class="pagination-wrap">
                {{ $laporans->links() }}
            </div>
        @endif
    </div>
@endsection
