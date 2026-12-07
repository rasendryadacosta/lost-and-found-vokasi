@extends('layouts.app')

@section('title', 'Masuk — Lost & Found Vokasi UNAIR')

@section('content')
    <div class="card card-narrow">
        <h1 class="page-title">Masuk ke Akun</h1>
        <p class="page-subtitle" style="margin-bottom: 18px;">
            Gunakan email dan kata sandi akun User, Resepsionis, atau Admin.
        </p>

        <!-- Form login dilindungi token CSRF sebelum memproses autentikasi. -->
        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf

            <div class="form-group">
                <label for="email" class="form-label">Email</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    class="form-control"
                    required
                    autofocus
                    placeholder="nama@vokasi.unair.ac.id"
                >
                @error('email')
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
                @error('password')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">Masuk</button>
        </form>

        <p class="page-subtitle" style="margin-top: 16px; text-align: center;">
            Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai User</a>
        </p>
    </div>
@endsection
