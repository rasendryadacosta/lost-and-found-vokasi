@extends('layouts.app')

@section('title', ($isResepsionis ? 'Catat Penemuan Langsung' : 'Lapor Penemuan') . ' — T2')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge badge-info">T2 · Laporan Penemuan</span>
            <h1 class="page-title" style="margin-top: 8px;">
                {{ $isResepsionis ? 'Catat penemuan' : 'Lapor penemuan' }}
            </h1>
            <p class="page-subtitle">
                {{ $isResepsionis ? 'Isi data penemu yang datang ke resepsionis serta informasi barang temuan.' : 'Catat barang yang Anda temukan di lingkungan Fakultas Vokasi UNAIR.' }}
            </p>
        </div>
        <x-button variant="secondary" :href="route('laporan-penemuan.index')">Kembali ke daftar</x-button>
    </div>

    <form method="POST" action="{{ route('laporan-penemuan.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="grid-2" style="align-items: start;">
            <div style="display: flex; flex-direction: column; gap: 16px;">
                @if ($isResepsionis)
                    <div class="card">
                        <h2 style="margin: 0 0 14px; font-size: 18px;">Identitas penemu</h2>
                        <div class="grid-2">
                            <x-form.input
                                name="nama_penemu"
                                label="Nama penemu"
                                placeholder="Nama lengkap penemu"
                                required
                            />
                            <x-form.input
                                name="kontak_penemu"
                                label="Kontak (opsional)"
                                placeholder="Nomor HP atau email"
                            />
                        </div>
                    </div>
                @endif

                <div class="card">
                    <h2 style="margin: 0 0 14px; font-size: 18px;">Lokasi penemuan</h2>

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="nama_gedung" class="form-label">Gedung (M1) <span style="color: var(--warna-red-ink);">*</span></label>
                            <input
                                id="nama_gedung"
                                type="text"
                                name="nama_gedung"
                                list="daftar-gedung-t2"
                                value="{{ old('nama_gedung') }}"
                                class="form-control @error('nama_gedung') is-invalid @enderror"
                                required
                                placeholder="Ketik Gedung A, Gedung B, atau Gedung C"
                            >
                            <datalist id="daftar-gedung-t2">
                                @foreach ($lokasis as $lokasi)
                                    <option value="{{ $lokasi->nama_gedung }}"></option>
                                @endforeach
                            </datalist>
                            <div class="form-hint" style="display: flex; gap: 6px; flex-wrap: wrap; align-items: center;">
                                <span>Gedung aktif:</span>
                                @foreach ($lokasis as $lokasi)
                                    <button
                                        type="button"
                                        class="btn btn-secondary btn-sm"
                                        style="min-height: 26px; padding: 2px 8px; font-size: 12px;"
                                        onclick="document.getElementById('nama_gedung').value = '{{ $lokasi->nama_gedung }}'"
                                    >
                                        {{ $lokasi->nama_gedung }}
                                    </button>
                                @endforeach
                            </div>
                            <x-form.error name="nama_gedung" />
                        </div>

                        <x-form.input
                            name="detail_lokasi"
                            label="Ruangan atau area"
                            placeholder="Contoh: Lab AI Lantai 1, Lab Bahasa Lantai 3, atau Aula"
                            required
                        />
                    </div>

                    <x-form.input
                        name="waktu_ditemukan"
                        type="datetime-local"
                        label="Waktu ditemukan"
                        :value="now()->format('Y-m-d\TH:i')"
                        required
                    />
                </div>

                <div class="card">
                    <h2 style="margin: 0 0 14px; font-size: 18px;">Informasi barang</h2>

                    <div class="grid-2">
                        <x-form.input
                            name="nama_barang"
                            label="Nama barang"
                            placeholder="Contoh: Tempat pensil biru"
                            required
                        />

                        <x-form.select
                            name="kategori_id"
                            label="Kategori (M2)"
                            placeholder="Pilih kategori barang"
                            :options="$kategoris->pluck('nama_kategori', 'id')->all()"
                            required
                        />
                    </div>

                    <x-form.textarea
                        name="deskripsi"
                        label="Deskripsi barang"
                        placeholder="Jelaskan ciri umum, warna, atau kondisi barang saat ditemukan"
                        required
                    />

                    <div class="form-group">
                        <label for="foto" class="form-label">Foto barang (opsional)</label>
                        <input
                            id="foto"
                            type="file"
                            name="foto"
                            accept="image/jpeg,image/png,image/webp"
                            class="form-control @error('foto') is-invalid @enderror"
                        >
                        <div class="form-hint">Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</div>
                        <x-form.error name="foto" />
                    </div>

                    @if (! $isResepsionis)
                        <div class="grid-2">
                            <x-form.input
                                name="nama_penemu"
                                label="Nama penemu (opsional)"
                                :value="auth()->user()->name"
                                hint="Kosongkan untuk memakai nama akun Anda."
                            />
                            <x-form.input
                                name="kontak_penemu"
                                label="Kontak penemu (opsional)"
                                :value="auth()->user()->phone"
                                hint="Kosongkan untuk memakai kontak akun Anda."
                            />
                        </div>
                    @endif

                    <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 8px;">
                        <x-button type="submit" variant="primary">
                            {{ $isResepsionis ? 'Simpan laporan' : 'Kirim laporan' }}
                        </x-button>
                        <x-button variant="secondary" :href="route('laporan-penemuan.index')">Batal</x-button>
                    </div>
                </div>
            </div>

            <div class="card">
                <h2 style="margin: 0 0 8px; font-size: 18px;">Setelah melapor</h2>
                <p class="page-subtitle" style="margin-bottom: 12px;">
                    Titipkan barang ke meja resepsionis gedung terkait agar dapat diverifikasi dan tersedia untuk diklaim pemiliknya.
                </p>
                <x-alert type="info" title="Status awal: Menunggu dititipkan" style="margin-bottom: 0;">
                    Resepsionis akan mencatat lokasi penyimpanan (M3) pada tahap Penerimaan Titipan (T3) setelah menerima barang fisik.
                </x-alert>
            </div>
        </div>
    </form>
@endsection
