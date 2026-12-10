@extends('layouts.app')

@section('title', 'Daftar Laporan Kehilangan')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge">Laporan Kehilangan</span>
            <h1 class="page-title" style="margin-top: 8px;">
                {{ $onlyMine ? 'Laporan Kehilangan Saya' : 'Semua Laporan Kehilangan' }}
            </h1>
            <p class="page-subtitle">
                {{ $onlyMine ? 'Pantau status laporan kehilangan barang yang Anda kirimkan.' : 'Lihat laporan dari semua pengguna. Jika Anda menemukan salah satu barang, buka Detail lalu ajukan penemuan.' }}
            </p>
        </div>
        <a href="{{ route('laporan-kehilangan.create') }}" class="btn btn-primary">+ Buat Laporan Kehilangan</a>
    </div>

    @unless ($isResepsionis)
        <div class="tabs" style="display: flex; gap: 8px; margin-bottom: 14px;">
            <a href="{{ route('laporan-kehilangan.index') }}" class="btn {{ $onlyMine ? 'btn-secondary' : 'btn-primary' }} btn-sm">Semua laporan</a>
            <a href="{{ route('laporan-kehilangan.index', ['milik' => 1]) }}" class="btn {{ $onlyMine ? 'btn-primary' : 'btn-secondary' }} btn-sm">Laporan saya</a>
        </div>
    @endunless

    <div class="card">
        <form method="GET" action="{{ route('laporan-kehilangan.index') }}" class="search-bar">
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                class="form-control"
                placeholder="Cari barang, detail ruang, atau pelapor..."
            >

            <select name="lokasi_id" class="form-control" style="max-width: 190px;">
                <option value="">Semua Gedung</option>
                @foreach ($lokasis as $lokasi)
                    <option value="{{ $lokasi->id }}" @selected((string) $selectedLokasiId === (string) $lokasi->id)>
                        {{ $lokasi->nama_gedung }}
                    </option>
                @endforeach
            </select>

            <select name="status" class="form-control" style="max-width: 160px;">
                <option value="">Semua Status</option>
                <option value="terbuka" @selected($selectedStatus === 'terbuka')>Terbuka</option>
                <option value="selesai" @selected($selectedStatus === 'selesai')>Selesai</option>
            </select>

            @if ($onlyMine)
                <input type="hidden" name="milik" value="1">
            @endif
            <button type="submit" class="btn btn-secondary">Filter</button>
            @if ($search !== '' || $selectedLokasiId || $selectedStatus)
                <a href="{{ route('laporan-kehilangan.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu Kejadian</th>
                        <th>Lokasi</th>
                        <th>Barang Hilang</th>
                        <th>Pelapor</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($laporans as $laporan)
                        <tr>
                            <td>{{ $laporan->waktu_kejadian?->format('d M Y, H:i') }}</td>
                            <td>
                                <strong>{{ $laporan->lokasi?->nama_gedung }}</strong><br>
                                <span class="page-subtitle">{{ $laporan->detail_lokasi }}</span>
                            </td>
                            <td>
                                @php
                                    $firstThumb = $laporan->details->first(fn ($d) => (bool) $d->foto_url)?->foto_url;
                                @endphp
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    @if ($firstThumb)
                                        <img
                                            src="{{ $firstThumb }}"
                                            alt="Foto barang hilang"
                                            style="width: 42px; height: 42px; object-fit: cover; border-radius: 8px; border: 1px solid var(--warna-line); flex-shrink: 0;"
                                        >
                                    @endif
                                    <div>
                                        {{ $laporan->details->pluck('nama_barang')->implode(', ') }}
                                        <div class="form-hint">{{ $laporan->details->count() }} barang</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                {{ $laporan->nama_pelapor }}
                                @if ($laporan->user_id !== null && $laporan->user_id === auth()->id())
                                    <div class="form-hint">Laporan Anda</div>
                                @endif
                                @if ($laporan->user_id === null)
                                    <div class="form-hint">Via Resepsionis ({{ $laporan->pencatat?->name }})</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $laporan->status === 'selesai' ? 'badge-active' : '' }}">
                                    {{ ucfirst($laporan->status) }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('laporan-kehilangan.show', $laporan) }}" class="btn btn-secondary btn-sm">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 24px;">
                                Belum ada laporan kehilangan yang sesuai.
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
