@extends('layouts.app')

@section('title', 'Buat Laporan Kehilangan')

@section('content')
    @php
        $initialItems = old('items', [
            ['kategori_id' => '', 'nama_barang' => '', 'ciri_barang' => ''],
        ]);
    @endphp

    <div class="page-header">
        <div>
            <span class="badge">Laporan Kehilangan</span>
            <h1 class="page-title" style="margin-top: 8px;">
                {{ $isResepsionis ? 'Catat Laporan Kehilangan Langsung' : 'Buat Laporan Kehilangan' }}
            </h1>
            <p class="page-subtitle">
                {{ $isResepsionis ? 'Isi keterangan pelapor yang datang ke resepsionis beserta daftar barang yang hilang.' : 'Masukkan lokasi kejadian dan satu atau beberapa barang yang hilang.' }}
            </p>
        </div>
        <a href="{{ route('laporan-kehilangan.index') }}" class="btn btn-secondary">Kembali ke Daftar</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('laporan-kehilangan.store') }}" enctype="multipart/form-data">
            @csrf

            <h2 style="margin: 0 0 14px; font-size: 16px;">1. Informasi Kejadian &amp; Pelapor</h2>

            <div class="grid-2">
                <div class="form-group">
                    <label for="nama_gedung" class="form-label">Gedung Kejadian</label>
                    <input
                        id="nama_gedung"
                        type="text"
                        name="nama_gedung"
                        list="daftar-gedung"
                        value="{{ old('nama_gedung') }}"
                        class="form-control"
                        required
                        placeholder="Ketik atau pilih: Gedung A, Gedung B, Gedung C"
                    >
                    <datalist id="daftar-gedung">
                        @foreach ($lokasis as $lokasi)
                            <option value="{{ $lokasi->nama_gedung }}"></option>
                        @endforeach
                    </datalist>
                    <div class="form-hint">
                        Gedung aktif:
                        @foreach ($lokasis as $lokasi)
                            <button
                                type="button"
                                class="btn btn-secondary btn-sm"
                                style="padding: 2px 8px; font-size: 12px;"
                                onclick="document.getElementById('nama_gedung').value = '{{ $lokasi->nama_gedung }}'"
                            >
                                {{ $lokasi->nama_gedung }}
                            </button>
                        @endforeach
                    </div>
                    @error('nama_gedung')
                        <div class="field-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="detail_lokasi" class="form-label">Detail Ruangan / Area</label>
                    <input
                        id="detail_lokasi"
                        type="text"
                        name="detail_lokasi"
                        value="{{ old('detail_lokasi') }}"
                        class="form-control"
                        required
                        placeholder="Contoh: Lab RKPL Lantai 1, Lab Bahasa Lantai 3, atau Aula"
                    >
                    @error('detail_lokasi')
                        <div class="field-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="grid-3">
                <div class="form-group">
                    <label for="waktu_kejadian" class="form-label">Perkiraan Waktu Kejadian</label>
                    <input
                        id="waktu_kejadian"
                        type="datetime-local"
                        name="waktu_kejadian"
                        value="{{ old('waktu_kejadian', now()->format('Y-m-d\TH:i')) }}"
                        class="form-control"
                        required
                    >
                    @error('waktu_kejadian')
                        <div class="field-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="nama_pelapor" class="form-label">
                        Nama Pelapor {{ $isResepsionis ? '' : '(Opsional, default nama akun)' }}
                    </label>
                    <input
                        id="nama_pelapor"
                        type="text"
                        name="nama_pelapor"
                        value="{{ old('nama_pelapor', $isResepsionis ? '' : auth()->user()->name) }}"
                        class="form-control"
                        @required($isResepsionis)
                        placeholder="Nama lengkap pelapor"
                    >
                    @error('nama_pelapor')
                        <div class="field-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="kontak_pelapor" class="form-label">Kontak / WhatsApp (Opsional)</label>
                    <input
                        id="kontak_pelapor"
                        type="text"
                        name="kontak_pelapor"
                        value="{{ old('kontak_pelapor', $isResepsionis ? '' : auth()->user()->phone) }}"
                        class="form-control"
                        placeholder="08xxxxxxxxxx"
                    >
                    @error('kontak_pelapor')
                        <div class="field-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="catatan" class="form-label">Catatan Tambahan (Opsional)</label>
                <textarea
                    id="catatan"
                    name="catatan"
                    rows="2"
                    class="form-control"
                    placeholder="Kronologi singkat atau keterangan tambahan..."
                >{{ old('catatan') }}</textarea>
                @error('catatan')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <hr style="border: none; border-top: 1px solid var(--border); margin: 22px 0;">

            <div class="page-header" style="margin-bottom: 12px;">
                <div>
                    <h2 style="margin: 0 0 2px; font-size: 16px;">2. Daftar Barang yang Hilang</h2>
                    <p class="page-subtitle">Satu laporan dapat berisi lebih dari satu barang dan disimpan bersama dalam satu transaksi.</p>
                </div>
                <button type="button" id="add-item-btn" class="btn btn-secondary btn-sm">+ Tambah Barang</button>
            </div>

            @error('items')
                <div class="alert alert-error">{{ $message }}</div>
            @enderror

            <div id="items-container" style="display: flex; flex-direction: column; gap: 14px;">
                @foreach ($initialItems as $index => $item)
                    <div class="card item-row" style="background-color: var(--surface-muted); padding: 16px;">
                        <div class="page-header" style="margin-bottom: 10px;">
                            <strong class="item-title">Barang #{{ $index + 1 }}</strong>
                            <button
                                type="button"
                                class="btn btn-secondary btn-sm remove-item-btn"
                                @if (count($initialItems) === 1) style="display: none;" @endif
                            >
                                Hapus
                            </button>
                        </div>

                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Kategori Barang</label>
                                <select name="items[{{ $index }}][kategori_id]" class="form-control" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    @foreach ($kategoris as $kategori)
                                        <option
                                            value="{{ $kategori->id }}"
                                            @selected((string) ($item['kategori_id'] ?? '') === (string) $kategori->id)
                                        >
                                            {{ $kategori->nama_kategori }}
                                        </option>
                                    @endforeach
                                </select>
                                @error("items.{$index}.kategori_id")
                                    <div class="field-error">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label class="form-label">Nama Barang</label>
                                <input
                                    type="text"
                                    name="items[{{ $index }}][nama_barang]"
                                    value="{{ $item['nama_barang'] ?? '' }}"
                                    class="form-control"
                                    required
                                    placeholder="Contoh: KTM UNAIR atau Charger Laptop"
                                >
                                @error("items.{$index}.nama_barang")
                                    <div class="field-error">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Ciri-ciri Khusus Barang</label>
                            <textarea
                                name="items[{{ $index }}][ciri_barang]"
                                rows="2"
                                class="form-control"
                                required
                                placeholder="Warna, merek, stiker, casing, atau tanda pengenal lain..."
                            >{{ $item['ciri_barang'] ?? '' }}</textarea>
                            @error("items.{$index}.ciri_barang")
                                <div class="field-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Foto Barang (Opsional, maksimal 2 MB)</label>
                            <input
                                type="file"
                                name="items[{{ $index }}][foto]"
                                accept="image/jpeg,image/png,image/webp"
                                class="form-control"
                            >
                            @error("items.{$index}.foto")
                                <div class="field-error">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                @endforeach
            </div>

            <div style="margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
                <button type="submit" class="btn btn-primary">Simpan Laporan Kehilangan</button>
                <a href="{{ route('laporan-kehilangan.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>

    <template id="item-row-template">
        <div class="card item-row" style="background-color: var(--surface-muted); padding: 16px;">
            <div class="page-header" style="margin-bottom: 10px;">
                <strong class="item-title">Barang</strong>
                <button type="button" class="btn btn-secondary btn-sm remove-item-btn">Hapus</button>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Kategori Barang</label>
                    <select name="items[__INDEX__][kategori_id]" class="form-control" required>
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($kategoris as $kategori)
                            <option value="{{ $kategori->id }}">{{ $kategori->nama_kategori }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Nama Barang</label>
                    <input
                        type="text"
                        name="items[__INDEX__][nama_barang]"
                        class="form-control"
                        required
                        placeholder="Contoh: KTM UNAIR atau Charger Laptop"
                    >
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Ciri-ciri Khusus Barang</label>
                <textarea
                    name="items[__INDEX__][ciri_barang]"
                    rows="2"
                    class="form-control"
                    required
                    placeholder="Warna, merek, stiker, casing, atau tanda pengenal lain..."
                ></textarea>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Foto Barang (Opsional, maksimal 2 MB)</label>
                <input
                    type="file"
                    name="items[__INDEX__][foto]"
                    accept="image/jpeg,image/png,image/webp"
                    class="form-control"
                >
            </div>
        </div>
    </template>

    <script>
        (function () {
            const container = document.getElementById('items-container');
            const template = document.getElementById('item-row-template');
            const addBtn = document.getElementById('add-item-btn');

            // Perbarui nomor urut indeks array items[] dan visibilitas tombol Hapus.
            function refreshRows() {
                const rows = container.querySelectorAll('.item-row');
                rows.forEach((row, idx) => {
                    row.querySelector('.item-title').textContent = `Barang #${idx + 1}`;
                    row.querySelector('.remove-item-btn').style.display = rows.length > 1 ? 'inline-flex' : 'none';
                    row.querySelectorAll('[name]').forEach((field) => {
                        field.name = field.name.replace(/items\[[^\]]+\]/, `items[${idx}]`);
                    });
                });
            }

            addBtn.addEventListener('click', () => {
                const idx = container.querySelectorAll('.item-row').length;
                const html = template.innerHTML.replace(/__INDEX__/g, String(idx));
                container.insertAdjacentHTML('beforeend', html);
                refreshRows();
            });

            container.addEventListener('click', (event) => {
                if (event.target.classList.contains('remove-item-btn')) {
                    const rows = container.querySelectorAll('.item-row');
                    if (rows.length > 1) {
                        event.target.closest('.item-row').remove();
                        refreshRows();
                    }
                }
            });
        })();
    </script>
@endsection
