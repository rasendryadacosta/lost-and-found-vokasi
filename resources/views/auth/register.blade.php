@extends('layouts.app')

@section('title', 'Daftar Akun — Lost & Found Vokasi UNAIR')

@section('content')
    <div class="card card-narrow">
        <h1 class="page-title">Daftar Akun User</h1>
        <p class="page-subtitle" style="margin-bottom: 18px;">
            Akun baru otomatis terdaftar sebagai User untuk melapor dan mengajukan klaim barang.
        </p>

        <!-- Form pendaftaran publik dengan proteksi CSRF dan validasi server-side. -->
        <form method="POST" action="{{ route('register.store') }}">
            @csrf

            <div class="form-group">
                <label for="name" class="form-label">Nama Lengkap</label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    class="form-control"
                    required
                    autofocus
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
                    value="{{ old('email') }}"
                    class="form-control"
                    required
                    placeholder="nama@vokasi.unair.ac.id"
                >
                @error('email')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="phone" class="form-label">Nomor HP / WhatsApp (Opsional)</label>
                <input
                    id="phone"
                    type="text"
                    name="phone"
                    value="{{ old('phone') }}"
                    class="form-control"
                    placeholder="08xxxxxxxxxx"
                >
                @error('phone')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Kata Sandi</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    class="form-control"
                    required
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
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">Daftar</button>
        </form>

        <p class="page-subtitle" style="margin-top: 16px; text-align: center;">
            Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a>
        </p>
    </div>
@endsection
