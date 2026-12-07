@extends('layouts.app')

@section('title', 'Dashboard Resepsionis — Lost & Found Vokasi UNAIR')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge badge-info">Role: Resepsionis</span>
            <h1 class="page-title" style="margin-top: 8px;">Antrean layanan</h1>
            <p class="page-subtitle">Halo, {{ auth()->user()->name }}. Pantau laporan langsung, penerimaan titipan, klaim, dan serah terima.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <x-button variant="primary" :href="route('laporan-kehilangan.create')">+ Catat T1 Langsung</x-button>
            <x-button variant="secondary" :href="route('laporan-penemuan.create')">+ Catat T2 Langsung</x-button>
        </div>
    </div>

    <div class="grid-3" style="margin-bottom: 20px;">
        <div class="card">
            <div class="form-hint" style="margin-top: 0;">Titipan perlu diterima (T3)</div>
            <div style="font-size: 28px; font-weight: 700; color: var(--warna-ink); margin: 4px 0;">
                {{ $pendingTitipanCount }}
            </div>
            <p class="page-subtitle" style="font-size: 13px; margin-bottom: 12px;">
                Barang temuan berstatus Menunggu dititipkan.
            </p>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <x-button variant="secondary" size="sm" :href="route('laporan-penemuan.index', ['status' => 'menunggu_dititipkan'])">
                    Lihat Temuan
                </x-button>
                <x-button variant="primary" size="sm" :href="route('penerimaan-titipan.index')">
                    Antrean T3
                </x-button>
            </div>
        </div>

        <div class="card">
            <div class="form-hint" style="margin-top: 0;">Klaim perlu diperiksa (T4)</div>
            <div style="font-size: 28px; font-weight: 700; color: var(--warna-ink); margin: 4px 0;">
                {{ $pendingKlaimCount }}
            </div>
            <p class="page-subtitle" style="font-size: 13px; margin-bottom: 12px;">
                Pengajuan bukti kepemilikan yang menunggu keputusan.
            </p>
            @if (Route::has('resepsionis.klaim.index'))
                <x-button variant="secondary" size="sm" :href="route('resepsionis.klaim.index')">Periksa Klaim</x-button>
            @else
                <span class="badge badge-netral">Menunggu modul T4</span>
            @endif
        </div>

        <div class="card">
            <div class="form-hint" style="margin-top: 0;">Siap diserahkan (T5)</div>
            <div style="font-size: 28px; font-weight: 700; color: var(--warna-ink); margin: 4px 0;">
                {{ $readyHandoverCount }}
            </div>
            <p class="page-subtitle" style="font-size: 13px; margin-bottom: 12px;">
                Barang dengan klaim disetujui menunggu pengambilan.
            </p>
            @if (Route::has('resepsionis.serah-terima.index'))
                <x-button variant="secondary" size="sm" :href="route('resepsionis.serah-terima.index')">Serah Terima</x-button>
            @else
                <span class="badge badge-netral">Menunggu modul T5</span>
            @endif
        </div>
    </div>

    <div class="grid-2" style="align-items: start;">
        <div class="card">
            <div class="page-header" style="margin-bottom: 12px; align-items: center;">
                <h2 style="margin: 0; font-size: 18px;">Antrean Penerimaan Titipan</h2>
                <a href="{{ route('laporan-penemuan.index') }}" style="font-size: 14px; font-weight: 600;">Semua T2</a>
            </div>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Barang &amp; Gedung</th>
                            <th>Asal Laporan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendingFindings as $finding)
                            <tr>
                                <td>
                                    <strong>{{ $finding->nama_barang }}</strong>
                                    <div class="form-hint">{{ $finding->lokasi?->nama_gedung }} · {{ $finding->detail_lokasi }}</div>
                                </td>
                                <td>{{ $finding->user_id ? 'Online' : 'Datang langsung' }}</td>
                                <td><x-status-badge :status="$finding->status" /></td>
                                <td>
                                    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                        @if (Route::has('penerimaan-titipan.create'))
                                            <x-button variant="primary" size="sm" :href="route('penerimaan-titipan.create', $finding)">Terima</x-button>
                                        @endif
                                        <x-button variant="secondary" size="sm" :href="route('laporan-penemuan.show', $finding)">Detail</x-button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align: center; color: var(--warna-muted); padding: 18px;">
                                    Tidak ada barang temuan yang menunggu dititipkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="page-header" style="margin-bottom: 12px; align-items: center;">
                <h2 style="margin: 0; font-size: 18px;">Laporan Kehilangan Terbuka Terbaru</h2>
                <a href="{{ route('laporan-kehilangan.index') }}" style="font-size: 14px; font-weight: 600;">Semua T1</a>
            </div>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pelapor &amp; Gedung</th>
                            <th>Barang</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($openLostReports as $lost)
                            <tr>
                                <td>
                                    <strong>{{ $lost->nama_pelapor }}</strong>
                                    <div class="form-hint">{{ $lost->lokasi?->nama_gedung }} · {{ $lost->detail_lokasi }}</div>
                                </td>
                                <td>{{ $lost->details->pluck('nama_barang')->implode(', ') }}</td>
                                <td><x-status-badge :status="$lost->status" /></td>
                                <td>
                                    <x-button variant="secondary" size="sm" :href="route('laporan-kehilangan.show', $lost)">Detail</x-button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align: center; color: var(--warna-muted); padding: 18px;">
                                    Belum ada laporan kehilangan terbuka.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
