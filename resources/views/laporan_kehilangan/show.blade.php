@extends('layouts.app')

@section('title', 'Detail Laporan Kehilangan #' . $laporan->id)

@section('content')
    <div class="page-header">
        <div>
            <span class="badge">Detail Laporan #{{ $laporan->id }}</span>
            <h1 class="page-title" style="margin-top: 8px;">
                {{ $laporan->lokasi?->nama_gedung }} — {{ $laporan->detail_lokasi }}
            </h1>
            <p class="page-subtitle">
                Kejadian: {{ $laporan->waktu_kejadian?->format('d M Y, H:i') }} · Status Laporan:
                <strong>{{ ucfirst($laporan->status) }}</strong>
            </p>
        </div>
        <a href="{{ route('laporan-kehilangan.index') }}" class="btn btn-secondary">Kembali ke Daftar</a>
    </div>

    @if ($isOwner)
        <x-alert type="info">Ini laporan Anda. Pengajuan penemuan dari pengguna lain akan muncul di bawah.</x-alert>
    @endif

    <div class="grid-2" style="margin-bottom: 20px;">
        <div class="card">
            <h2 style="margin: 0 0 10px; font-size: 16px;">Data Pelapor &amp; Pencatat</h2>
            <p style="margin: 0 0 6px;"><strong>Nama Pelapor:</strong> {{ $laporan->nama_pelapor }}</p>
            <p style="margin: 0 0 6px;"><strong>Kontak:</strong> {{ $canSeeContact ? ($laporan->kontak_pelapor ?? '—') : 'Disembunyikan' }}</p>
            <p style="margin: 0 0 6px;">
                <strong>Jalur Laporan:</strong>
                {{ $laporan->user_id ? 'Online (Akun User)' : 'Langsung di Meja Resepsionis' }}
            </p>
            <p style="margin: 0;"><strong>Dicatat oleh:</strong> {{ $laporan->pencatat?->name }}</p>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 10px; font-size: 16px;">Lokasi &amp; Catatan Kejadian</h2>
            <p style="margin: 0 0 6px;"><strong>Gedung:</strong> {{ $laporan->lokasi?->nama_gedung }}</p>
            <p style="margin: 0 0 6px;"><strong>Detail Ruangan / Area:</strong> {{ $laporan->detail_lokasi }}</p>
            <p style="margin: 0;"><strong>Catatan:</strong> {{ $laporan->catatan ?? '—' }}</p>
        </div>
    </div>

    <div class="card">
        <h2 style="margin: 0 0 12px; font-size: 16px;">Daftar Barang yang Dilaporkan Hilang</h2>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Foto</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Ciri-ciri</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($laporan->details as $idx => $detail)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>
                                @if ($detail->foto_url)
                                    <img
                                        src="{{ $detail->foto_url }}"
                                        alt="Foto {{ $detail->nama_barang }}"
                                        style="width: 56px; height: 56px; object-fit: cover; border-radius: 8px; border: 1px solid var(--warna-line);"
                                    >
                                @else
                                    <span class="form-hint">—</span>
                                @endif
                            </td>
                            <td><strong>{{ $detail->nama_barang }}</strong></td>
                            <td>{{ $detail->kategori?->nama_kategori }}</td>
                            <td>{{ $detail->ciri_barang }}</td>
                            <td>
                                <span class="badge {{ $detail->status === 'selesai' ? 'badge-active' : '' }}">
                                    {{ ucfirst($detail->status) }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if ($penemuans->isNotEmpty())
        <div class="card" style="margin-top: 20px;">
            <h2 style="margin: 0 0 12px; font-size: 16px;">
                {{ $canSeeContact ? 'Pengajuan Penemuan' : 'Pengajuan Anda' }}
            </h2>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Penemu</th>
                            <th>Keterangan</th>
                            <th>Status</th>
                            @if ($canSeeContact)
                                <th>Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($penemuans as $p)
                            <tr>
                                <td><strong>{{ $p->detail?->nama_barang }}</strong></td>
                                <td>
                                    {{ $p->nama_penemu }}
                                    @if ($canSeeContact && ($p->status === 'dikonfirmasi' || $isResepsionis))
                                        <div class="form-hint">Kontak: {{ $p->kontak_penemu }}</div>
                                    @endif
                                </td>
                                <td>
                                    {{ $p->keterangan }}
                                    @if ($p->lokasi_ditemukan)
                                        <div class="form-hint">Ditemukan di: {{ $p->lokasi_ditemukan }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $p->status === 'dikonfirmasi' ? 'badge-active' : '' }}">{{ ucfirst($p->status) }}</span>
                                    @if (! $canSeeContact && $p->status === 'dikonfirmasi')
                                        <div class="form-hint">Hubungi pemilik: {{ $laporan->kontak_pelapor ?? '—' }}</div>
                                    @endif
                                </td>
                                @if ($canSeeContact)
                                    <td>
                                        @if ($p->isDiajukan())
                                            <form method="POST" action="{{ route('klaim-penemuan.keputusan', $p) }}" style="display: flex; gap: 6px;">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" name="keputusan" value="dikonfirmasi" class="btn btn-primary btn-sm">Konfirmasi</button>
                                                <button type="submit" name="keputusan" value="ditolak" class="btn btn-secondary btn-sm">Tolak</button>
                                            </form>
                                        @else
                                            <span class="form-hint">—</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($canReportFound)
        <div class="card" style="margin-top: 20px;">
            <h2 style="margin: 0 0 6px; font-size: 16px;">Saya menemukan barang ini</h2>
            <p class="page-subtitle" style="margin-bottom: 14px;">
                Pemilik laporan akan melihat pengajuan dan kontak Anda untuk mengatur pengembalian.
            </p>

            @error('detail_laporan_kehilangan_id')
                <x-alert type="error">{{ $message }}</x-alert>
            @enderror

            <form method="POST" action="{{ route('laporan-kehilangan.penemuan.store', $laporan) }}">
                @csrf
                <div class="form-group">
                    <label for="detail_laporan_kehilangan_id" class="form-label">Barang yang ditemukan</label>
                    <select id="detail_laporan_kehilangan_id" name="detail_laporan_kehilangan_id" class="form-control" required>
                        <option value="">-- Pilih barang --</option>
                        @foreach ($laporan->details->where('status', 'terbuka') as $detail)
                            <option value="{{ $detail->id }}" @selected((string) old('detail_laporan_kehilangan_id') === (string) $detail->id)>
                                {{ $detail->nama_barang }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid-2">
                    <x-form.input name="kontak_penemu" label="Kontak Anda" placeholder="Nomor HP atau email" :value="old('kontak_penemu', auth()->user()->phone)" required />
                    <x-form.input name="lokasi_ditemukan" label="Ditemukan di (opsional)" placeholder="Contoh: Kantin Gedung B" />
                </div>

                <x-form.textarea name="keterangan" label="Keterangan" rows="3" placeholder="Kondisi barang dan bagaimana Anda menemukannya" required />

                <x-button type="submit" variant="primary">Kirim pengajuan</x-button>
            </form>
        </div>
    @endif
@endsection
