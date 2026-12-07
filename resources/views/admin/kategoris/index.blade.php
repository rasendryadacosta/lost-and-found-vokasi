@extends('layouts.app')

@section('title', 'Master M2 Kategori Barang — Admin')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge badge-info">M2 · Data Master</span>
            <h1 class="page-title" style="margin-top: 8px;">Kategori barang</h1>
            <p class="page-subtitle">Kelola kategori untuk laporan barang hilang, penemuan, dan rekap.</p>
        </div>
        <x-button variant="primary" :href="route('admin.kategoris.create')">+ Tambah kategori</x-button>
    </div>

    <div class="card" style="margin-bottom: 18px;">
        <form method="GET" action="{{ route('admin.kategoris.index') }}" class="search-bar">
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                class="form-control"
                placeholder="Cari kategori"
            >
            <x-button type="submit" variant="secondary">Cari</x-button>
            @if ($search !== '')
                <x-button variant="secondary" :href="route('admin.kategoris.index')">Reset</x-button>
            @endif
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($kategoris as $kategori)
                        <tr>
                            <td><strong>{{ $kategori->nama_kategori }}</strong></td>
                            <td>
                                <x-status-badge :status="$kategori->is_active" />
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                    <x-button variant="secondary" size="sm" :href="route('admin.kategoris.edit', $kategori)">
                                        Edit
                                    </x-button>

                                    <form method="POST" action="{{ route('admin.kategoris.toggle-status', $kategori) }}" class="inline-form">
                                        @csrf
                                        @method('PATCH')
                                        <x-button type="submit" variant="secondary" size="sm">
                                            {{ $kategori->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </x-button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.kategoris.destroy', $kategori) }}"
                                        class="inline-form"
                                        onsubmit="return confirm('Yakin ingin menghapus kategori ini?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="secondary" size="sm">Hapus</x-button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" style="text-align: center; color: var(--warna-muted); padding: 24px;">
                                Belum ada data kategori barang.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-top: 16px;">
            <span class="page-subtitle" style="font-size: 14px;">
                @if ($kategoris->total() > 0)
                    Menampilkan {{ $kategoris->firstItem() }}–{{ $kategoris->lastItem() }} dari {{ $kategoris->total() }} data
                @else
                    Menampilkan 0 data
                @endif
            </span>

            @if ($kategoris->hasPages())
                <div class="pagination-wrap" style="margin-top: 0;">
                    {{ $kategoris->links() }}
                </div>
            @endif
        </div>
    </div>

    <x-alert type="info" title="Data yang sudah dipakai bisa dinonaktifkan">
        Gunakan pengaturan status untuk menjaga riwayat laporan dan transaksi.
    </x-alert>
@endsection
