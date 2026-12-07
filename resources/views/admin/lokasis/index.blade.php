@extends('layouts.app')

@section('title', 'Master M1 Lokasi Gedung — Admin')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge">M1 · Data Master</span>
            <h1 class="page-title" style="margin-top: 8px;">Lokasi Fakultas Vokasi UNAIR</h1>
            <p class="page-subtitle">Kelola daftar gedung yang tersedia pada form laporan kehilangan, penemuan, dan tempat penyimpanan.</p>
        </div>
        <a href="{{ route('admin.lokasis.create') }}" class="btn btn-primary">+ Tambah Lokasi Gedung</a>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('admin.lokasis.index') }}" class="search-bar">
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                class="form-control"
                placeholder="Cari nama gedung..."
            >
            <button type="submit" class="btn btn-secondary">Cari</button>
            @if ($search !== '')
                <a href="{{ route('admin.lokasis.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Gedung</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lokasis as $lokasi)
                        <tr>
                            <td><strong>{{ $lokasi->nama_gedung }}</strong></td>
                            <td>
                                @if ($lokasi->is_active)
                                    <span class="badge badge-active">Aktif</span>
                                @else
                                    <span class="badge badge-inactive">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                    <a href="{{ route('admin.lokasis.edit', $lokasi) }}" class="btn btn-secondary btn-sm">Ubah</a>

                                    <form method="POST" action="{{ route('admin.lokasis.toggle-status', $lokasi) }}" class="inline-form">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-secondary btn-sm">
                                            {{ $lokasi->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.lokasis.destroy', $lokasi) }}"
                                        class="inline-form"
                                        onsubmit="return confirm('Yakin ingin menghapus lokasi ini?');"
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
                            <td colspan="3" style="text-align: center; color: var(--text-muted); padding: 24px;">
                                Belum ada data lokasi gedung.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($lokasis->hasPages())
            <div class="pagination-wrap">
                {{ $lokasis->links() }}
            </div>
        @endif
    </div>
@endsection
