@extends('layouts.app')

@section('title', 'Detail Laporan Kehilangan #' . $laporan->id)

@section('content')
    <div class="page-header">
        <div>
            <span class="badge">Detail Laporan #{{ $laporan->id }}</span>
            <h1 class="page-title" style="margin-top: 8px;">
                {{ $laporan->lokasi?->nama_gedung }} — {{ $laporan->detail_lokasi }}
            </h1>
            <p class="page-subtitle">
                Kejadian: {{ $laporan->waktu_kejadian?->format('d M Y, H:i') }} · Status Laporan:
                <strong>{{ ucfirst($laporan->status) }}</strong>
            </p>
        </div>
        <a href="{{ route('laporan-kehilangan.index') }}" class="btn btn-secondary">Kembali ke Daftar</a>
    </div>

    <div class="grid-2" style="margin-bottom: 20px;">
        <div class="card">
            <h2 style="margin: 0 0 10px; font-size: 16px;">Data Pelapor &amp; Pencatat</h2>
            <p style="margin: 0 0 6px;"><strong>Nama Pelapor:</strong> {{ $laporan->nama_pelapor }}</p>
            <p style="margin: 0 0 6px;"><strong>Kontak:</strong> {{ $laporan->kontak_pelapor ?? '—' }}</p>
            <p style="margin: 0 0 6px;">
                <strong>Jalur Laporan:</strong>
                {{ $laporan->user_id ? 'Online (Akun User)' : 'Langsung di Meja Resepsionis' }}
            </p>
            <p style="margin: 0;"><strong>Dicatat oleh:</strong> {{ $laporan->pencatat?->name }}</p>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 10px; font-size: 16px;">Lokasi &amp; Catatan Kejadian</h2>
            <p style="margin: 0 0 6px;"><strong>Gedung:</strong> {{ $laporan->lokasi?->nama_gedung }}</p>
            <p style="margin: 0 0 6px;"><strong>Detail Ruangan / Area:</strong> {{ $laporan->detail_lokasi }}</p>
            <p style="margin: 0;"><strong>Catatan:</strong> {{ $laporan->catatan ?? '—' }}</p>
        </div>
    </div>

    <div class="card">
        <h2 style="margin: 0 0 12px; font-size: 16px;">Daftar Barang yang Dilaporkan Hilang</h2>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Foto</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Ciri-ciri</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($laporan->details as $idx => $detail)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>
                                @if ($detail->foto_url)
                                    <img
                                        src="{{ $detail->foto_url }}"
                                        alt="Foto {{ $detail->nama_barang }}"
                                        style="width: 56px; height: 56px; object-fit: cover; border-radius: 8px; border: 1px solid var(--warna-line);"
                                    >
                                @else
                                    <span class="form-hint">—</span>
                                @endif
                            </td>
                            <td><strong>{{ $detail->nama_barang }}</strong></td>
                            <td>{{ $detail->kategori?->nama_kategori }}</td>
                            <td>{{ $detail->ciri_barang }}</td>
                            <td>
                                <span class="badge {{ $detail->status === 'selesai' ? 'badge-active' : '' }}">
                                    {{ ucfirst($detail->status) }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
