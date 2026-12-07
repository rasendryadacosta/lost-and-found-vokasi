@extends('layouts.app')

@php($isEdit = $kategori->exists)

@section('title', ($isEdit ? 'Edit' : 'Tambah') . ' Kategori Barang — M2')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge badge-info">M2 · Master Kategori</span>
            <h1 class="page-title" style="margin-top: 8px;">{{ $isEdit ? 'Edit kategori' : 'Tambah kategori' }}</h1>
            <p class="page-subtitle">
                {{ $isEdit ? 'Perbarui informasi dan status data master.' : 'Isi informasi untuk menambah data master.' }}
            </p>
        </div>
        <x-button variant="secondary" :href="route('admin.kategoris.index')">Kembali ke daftar</x-button>
    </div>

    <div class="card card-narrow" style="max-width: 560px; margin: 0;">
        <h2 style="margin: 0 0 16px; font-size: 18px; color: var(--warna-ink);">Informasi kategori</h2>

        <form
            method="POST"
            action="{{ $isEdit ? route('admin.kategoris.update', $kategori) : route('admin.kategoris.store') }}"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <x-form.input
                name="nama_kategori"
                label="Nama kategori"
                :value="$kategori->nama_kategori"
                placeholder="Contoh: Elektronik"
                required
                autofocus
            />

            <div class="form-group">
                <span class="form-label">Status</span>
                <input type="hidden" name="is_active" value="0">
                <label class="checkbox-row">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        @checked(old('is_active', $kategori->is_active ?? true))
                    >
                    <span>Kategori aktif dipakai pada form laporan</span>
                </label>
                <div class="form-hint">Data yang sudah dirujuk dapat dinonaktifkan dari kolom Status tanpa menghapus riwayat.</div>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 20px;">
                <x-button type="submit" variant="primary">Simpan</x-button>
                <x-button variant="secondary" :href="route('admin.kategoris.index')">Batal</x-button>
            </div>
        </form>
    </div>
@endsection
