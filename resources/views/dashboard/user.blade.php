@extends('layouts.app')

@section('title', 'Dashboard User — Lost & Found Vokasi UNAIR')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge badge-info">Role: User</span>
            <h1 class="page-title" style="margin-top: 8px;">Riwayat saya</h1>
            <p class="page-subtitle">Halo, {{ auth()->user()->name }}. Pantau laporan kehilangan, laporan penemuan, dan klaim Anda.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <x-button variant="primary" :href="route('laporan-kehilangan.create')">+ Lapor kehilangan</x-button>
            <x-button variant="secondary" :href="route('laporan-penemuan.create')">+ Lapor penemuan</x-button>
        </div>
    </div>

    <div class="grid-3" style="margin-bottom: 20px;">
        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">Laporan Kehilangan (T1)</h2>
            <p class="page-subtitle" style="margin-bottom: 12px;">
                {{ $myLostReports->count() }} laporan terbaru tercatat di akun Anda.
            </p>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <x-button variant="primary" size="sm" :href="route('laporan-kehilangan.create')">+ Buat Laporan</x-button>
                <x-button variant="secondary" size="sm" :href="route('laporan-kehilangan.index')">Semua T1</x-button>
            </div>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">Laporan Penemuan (T2)</h2>
            <p class="page-subtitle" style="margin-bottom: 12px;">
                {{ $myFoundReports->count() }} temuan terbaru yang Anda laporkan.
            </p>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <x-button variant="primary" size="sm" :href="route('laporan-penemuan.create')">+ Lapor Penemuan</x-button>
                <x-button variant="secondary" size="sm" :href="route('laporan-penemuan.index')">Semua T2</x-button>
            </div>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 6px; font-size: 16px;">Klaim &amp; Riwayat (T4)</h2>
            <p class="page-subtitle" style="margin-bottom: 12px;">
                Ajukan klaim pada barang temuan yang tersedia diklaim dan pantau status pemeriksaan resepsionis.
            </p>
            <x-button variant="secondary" size="sm" :href="route('barang.index', ['tab' => 'temuan'])">Cari Barang Temuan</x-button>
        </div>
    </div>

    <div class="grid-2" style="align-items: start;">
        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 18px;">Laporan Kehilangan Saya</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Barang &amp; Lokasi</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($myLostReports as $laporan)
                            <tr>
                                <td>
                                    <strong>{{ $laporan->details->pluck('nama_barang')->implode(', ') ?: 'Laporan #' . $laporan->id }}</strong>
                                    <div class="form-hint">{{ $laporan->lokasi?->nama_gedung }} · {{ $laporan->detail_lokasi }}</div>
                                </td>
                                <td><x-status-badge :status="$laporan->status" /></td>
                                <td>
                                    <a href="{{ route('laporan-kehilangan.show', $laporan) }}" style="font-weight: 600;">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="text-align: center; color: var(--warna-muted); padding: 18px;">
                                    Anda belum memiliki laporan kehilangan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 18px;">Laporan Penemuan &amp; Klaim Saya</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Barang &amp; Jenis</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($myFoundReports as $temuan)
                            <tr>
                                <td>
                                    <strong>{{ $temuan->nama_barang }}</strong>
                                    <div class="form-hint">Penemuan · {{ $temuan->lokasi?->nama_gedung }}</div>
                                </td>
                                <td><x-status-badge :status="$temuan->status" /></td>
                                <td>
                                    <a href="{{ route('laporan-penemuan.show', $temuan) }}" style="font-weight: 600;">Detail</a>
                                </td>
                            </tr>
                        @endforeach

                        @foreach ($myClaims as $klaim)
                            <tr>
                                <td>
                                    <strong>{{ $klaim->nama_barang }}</strong>
                                    <div class="form-hint">Klaim · {{ $klaim->nama_gedung }}</div>
                                </td>
                                <td><x-status-badge :status="$klaim->status" /></td>
                                <td><span class="form-hint">Klaim</span></td>
                            </tr>
                        @endforeach

                        @if ($myFoundReports->isEmpty() && $myClaims->isEmpty())
                            <tr>
                                <td colspan="3" style="text-align: center; color: var(--warna-muted); padding: 18px;">
                                    Belum ada riwayat penemuan atau klaim.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
