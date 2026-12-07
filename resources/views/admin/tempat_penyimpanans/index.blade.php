@extends('layouts.app')

@section('title', 'Master M3 Tempat Penyimpanan — Admin')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge">M3 · Data Master</span>
            <h1 class="page-title" style="margin-top: 8px;">Tempat Penyimpanan Barang</h1>
            <p class="page-subtitle">Kelola loker, lemari, atau meja resepsionis di setiap gedung (M1) untuk penyimpanan barang titipan.</p>
        </div>
        <a href="{{ route('admin.tempat-penyimpanans.create') }}" class="btn btn-primary">+ Tambah Tempat Penyimpanan</a>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('admin.tempat-penyimpanans.index') }}" class="search-bar">
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                class="form-control"
                placeholder="Cari nama tempat atau keterangan..."
            >

            <select name="lokasi_id" class="form-control" style="max-width: 200px;">
                <option value="">Semua Gedung</option>
                @foreach ($lokasis as $lokasi)
                    <option value="{{ $lokasi->id }}" @selected((string) $selectedLokasiId === (string) $lokasi->id)>
                        {{ $lokasi->nama_gedung }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-secondary">Cari</button>
            @if ($search !== '' || ($selectedLokasiId !== null && $selectedLokasiId !== ''))
                <a href="{{ route('admin.tempat-penyimpanans.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Tempat</th>
                        <th>Gedung (M1)</th>
                        <th>Keterangan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tempatPenyimpanans as $tempat)
                        <tr>
                            <td><strong>{{ $tempat->nama_tempat }}</strong></td>
                            <td>{{ $tempat->lokasi?->nama_gedung ?? '—' }}</td>
                            <td>{{ $tempat->keterangan ?? '—' }}</td>
                            <td>
                                @if ($tempat->is_active)
                                    <span class="badge badge-active">Aktif</span>
                                @else
                                    <span class="badge badge-inactive">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                    <a href="{{ route('admin.tempat-penyimpanans.edit', $tempat) }}" class="btn btn-secondary btn-sm">Ubah</a>

                                    <form method="POST" action="{{ route('admin.tempat-penyimpanans.toggle-status', $tempat) }}" class="inline-form">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-secondary btn-sm">
                                            {{ $tempat->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.tempat-penyimpanans.destroy', $tempat) }}"
                                        class="inline-form"
                                        onsubmit="return confirm('Yakin ingin menghapus tempat penyimpanan ini?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-secondary btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 24px;">
                                Belum ada data tempat penyimpanan yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tempatPenyimpanans->hasPages())
            <div class="pagination-wrap">
                {{ $tempatPenyimpanans->links() }}
            </div>
        @endif
    </div>
@endsection
