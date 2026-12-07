@extends('layouts.app')

@section('title', 'Akses Ditolak (403)')

@section('content')
    <div class="card card-narrow" style="text-align: center;">
        <span class="badge" style="margin-bottom: 10px;">403 Forbidden</span>
        <h1 class="page-title">Akses Tidak Diizinkan</h1>
        <p class="page-subtitle" style="margin-bottom: 18px;">
            Akun Anda tidak memiliki hak akses untuk membuka halaman ini.
        </p>
        <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="btn btn-primary">
            Kembali ke Halaman Utama
        </a>
    </div>
@endsection
