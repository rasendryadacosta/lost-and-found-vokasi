@extends('layouts.app')

@section('title', 'Kelola Akun Resepsionis — Admin')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Kelola Akun Resepsionis</h1>
            <p class="page-subtitle">Atur akun petugas layanan Lost &amp; Found untuk Gedung A, Gedung B, dan Gedung C.</p>
        </div>
        <a href="{{ route('admin.resepsionis.create') }}" class="btn btn-primary">+ Tambah Akun Resepsionis</a>
    </div>

    <div class="card">
        <!-- Form pencarian akun resepsionis berdasarkan nama, email, atau nomor kontak. -->
        <form method="GET" action="{{ route('admin.resepsionis.index') }}" class="search-bar">
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                class="form-control"
                placeholder="Cari nama, email, atau kontak..."
            >
            <button type="submit" class="btn btn-secondary">Cari</button>
            @if ($search !== '')
                <a href="{{ route('admin.resepsionis.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Kontak</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr>
                            <td>{{ $account->name }}</td>
                            <td>{{ $account->email }}</td>
                            <td>{{ $account->phone ?? '—' }}</td>
                            <td>
                                @if ($account->is_active)
                                    <span class="badge badge-active">Aktif</span>
                                @else
                                    <span class="badge badge-inactive">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                    <a href="{{ route('admin.resepsionis.edit', $account) }}" class="btn btn-secondary btn-sm">
                                        Ubah
                                    </a>

                                    <form method="POST" action="{{ route('admin.resepsionis.toggle-status', $account) }}" class="inline-form">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-secondary btn-sm">
                                            {{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 24px;">
                                Belum ada akun resepsionis yang sesuai pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($accounts->hasPages())
            <div class="pagination-wrap">
                {{ $accounts->links() }}
            </div>
        @endif
    </div>
@endsection
