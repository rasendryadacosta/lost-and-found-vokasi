@extends('layouts.app')

@php($isEdit = $account->exists)

@section('title', ($isEdit ? 'Ubah' : 'Tambah') . ' Akun Resepsionis — Admin')

@section('content')
    <div class="card card-narrow" style="max-width: 540px;">
        <h1 class="page-title">{{ $isEdit ? 'Ubah Akun Resepsionis' : 'Tambah Akun Resepsionis' }}</h1>
        <p class="page-subtitle" style="margin-bottom: 18px;">
            {{ $isEdit ? 'Perbarui data petugas resepsionis. Kosongkan kata sandi jika tidak diubah.' : 'Buat akun baru dengan role resepsionis.' }}
        </p>

        <form
            method="POST"
            action="{{ $isEdit ? route('admin.resepsionis.update', $account) : route('admin.resepsionis.store') }}"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="form-group">
                <label for="name" class="form-label">Nama Petugas</label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name', $account->name) }}"
                    class="form-control"
                    required
                >
                @error('name')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="email" class="form-label">Email</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email', $account->email) }}"
                    class="form-control"
                    required
                >
                @error('email')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="phone" class="form-label">Nomor Kontak (Opsional)</label>
                <input
                    id="phone"
                    type="text"
                    name="phone"
                    value="{{ old('phone', $account->phone) }}"
                    class="form-control"
                    placeholder="08xxxxxxxxxx"
                >
                @error('phone')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="password" class="form-label">
                    Kata Sandi {{ $isEdit ? '(Opsional)' : '' }}
                </label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    class="form-control"
                    @required(! $isEdit)
                >
                <div class="form-hint">Minimal 8 karakter dan maksimal 72 byte.</div>
                @error('password')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="password_confirmation" class="form-label">Konfirmasi Kata Sandi</label>
                <input
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    class="form-control"
                    @required(! $isEdit)
                >
            </div>

            <div class="form-group">
                <input type="hidden" name="is_active" value="0">
                <label class="checkbox-row">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        @checked(old('is_active', $account->is_active ?? true))
                    >
                    <span>Akun aktif dan diizinkan masuk</span>
                </label>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button type="submit" class="btn btn-primary">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Buat Akun' }}
                </button>
                <a href="{{ route('admin.resepsionis.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
@endsection
