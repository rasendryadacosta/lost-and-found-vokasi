@extends('layouts.app')

@php($isEdit = $tempatPenyimpanan->exists)

@section('title', ($isEdit ? 'Ubah' : 'Tambah') . ' Tempat Penyimpanan — M3')

@section('content')
    <div class="card card-narrow" style="max-width: 560px;">
        <span class="badge" style="margin-bottom: 8px;">M3 · Master Tempat Penyimpanan</span>
        <h1 class="page-title">{{ $isEdit ? 'Ubah Tempat Penyimpanan' : 'Tambah Tempat Penyimpanan' }}</h1>
        <p class="page-subtitle" style="margin-bottom: 18px;">
            Hubungkan tempat penyimpanan (loker, lemari, atau meja layanan) ke salah satu gedung di master M1.
        </p>

        <form
            method="POST"
            action="{{ $isEdit ? route('admin.tempat-penyimpanans.update', $tempatPenyimpanan) : route('admin.tempat-penyimpanans.store') }}"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="form-group">
                <label for="lokasi_id" class="form-label">Gedung (M1)</label>
                <select id="lokasi_id" name="lokasi_id" class="form-control" required>
                    <option value="">-- Pilih Gedung --</option>
                    @foreach ($lokasis as $lokasi)
                        <option
                            value="{{ $lokasi->id }}"
                            @selected((string) old('lokasi_id', $tempatPenyimpanan->lokasi_id) === (string) $lokasi->id)
                        >
                            {{ $lokasi->nama_gedung }}{{ $lokasi->is_active ? '' : ' (Nonaktif)' }}
                        </option>
                    @endforeach
                </select>
                @error('lokasi_id')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="nama_tempat" class="form-label">Nama Tempat Penyimpanan</label>
                <input
                    id="nama_tempat"
                    type="text"
                    name="nama_tempat"
                    value="{{ old('nama_tempat', $tempatPenyimpanan->nama_tempat) }}"
                    class="form-control"
                    required
                    placeholder="Contoh: Loker A-01 atau Lemari Resepsionis B"
                >
                @error('nama_tempat')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="keterangan" class="form-label">Keterangan (Opsional)</label>
                <textarea
                    id="keterangan"
                    name="keterangan"
                    rows="3"
                    class="form-control"
                    placeholder="Contoh: Loker kunci di belakang meja resepsionis lantai 1"
                >{{ old('keterangan', $tempatPenyimpanan->keterangan) }}</textarea>
                @error('keterangan')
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
                        @checked(old('is_active', $tempatPenyimpanan->is_active ?? true))
                    >
                    <span>Tempat penyimpanan aktif dipakai untuk penerimaan titipan (T3)</span>
                </label>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button type="submit" class="btn btn-primary">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Tempat Penyimpanan' }}
                </button>
                <a href="{{ route('admin.tempat-penyimpanans.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
@endsection
