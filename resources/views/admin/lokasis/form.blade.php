@extends('layouts.app')

@php($isEdit = $lokasi->exists)

@section('title', ($isEdit ? 'Ubah' : 'Tambah') . ' Lokasi Gedung — M1')

@section('content')
    <div class="card card-narrow" style="max-width: 500px;">
        <span class="badge" style="margin-bottom: 8px;">M1 · Master Lokasi</span>
        <h1 class="page-title">{{ $isEdit ? 'Ubah Lokasi Gedung' : 'Tambah Lokasi Gedung' }}</h1>
        <p class="page-subtitle" style="margin-bottom: 18px;">
            Gedung yang berstatus aktif akan muncul sebagai pilihan pada form laporan.
        </p>

        <form
            method="POST"
            action="{{ $isEdit ? route('admin.lokasis.update', $lokasi) : route('admin.lokasis.store') }}"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="form-group">
                <label for="nama_gedung" class="form-label">Nama Gedung</label>
                <input
                    id="nama_gedung"
                    type="text"
                    name="nama_gedung"
                    value="{{ old('nama_gedung', $lokasi->nama_gedung) }}"
                    class="form-control"
                    required
                    placeholder="Contoh: Gedung A"
                >
                @error('nama_gedung')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <input type="hidden" name="is_active" value="0">
                <label class="checkbox-row">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        @checked(old('is_active', $lokasi->is_active ?? true))
                    >
                    <span>Lokasi aktif dipakai di form laporan</span>
                </label>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button type="submit" class="btn btn-primary">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Lokasi' }}
                </button>
                <a href="{{ route('admin.lokasis.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
@endsection
