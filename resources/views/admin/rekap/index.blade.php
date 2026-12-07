@extends('layouts.app')

@section('title', 'Rekap Laporan (Query Builder) — Admin')

@section('content')
    <div class="page-header">
        <div>
            <span class="badge badge-info">Rekapitulasi · Query Builder</span>
            <h1 class="page-title" style="margin-top: 8px;">Rekap Klaim &amp; Barang Temuan</h1>
            <p class="page-subtitle">
                Statistik klaim per status, klaim per kategori barang, serta barang diterima dan diserahkan menggunakan Query Builder.
            </p>
        </div>
        <x-button variant="secondary" :href="route('admin.dashboard')">Kembali ke Dashboard</x-button>
    </div>

    <div class="card" style="margin-bottom: 20px;">
        <form method="GET" action="{{ route('admin.rekap.index') }}" class="grid-3" style="align-items: end;">
            <x-form.input
                name="tanggal_mulai"
                type="date"
                label="Tanggal mulai"
                :value="$tanggalMulai"
                style="margin-bottom: 0;"
            />

            <x-form.input
                name="tanggal_selesai"
                type="date"
                label="Tanggal selesai"
                :value="$tanggalSelesai"
                style="margin-bottom: 0;"
            />

            <div class="form-group" style="margin-bottom: 0;">
                <label for="lokasi_id" class="form-label">Gedung (M1)</label>
                <select id="lokasi_id" name="lokasi_id" class="form-control @error('lokasi_id') is-invalid @enderror">
                    <option value="">Semua Gedung</option>
                    @foreach ($lokasis as $lokasi)
                        <option value="{{ $lokasi->id }}" @selected((string) $selectedLokasiId === (string) $lokasi->id)>
                            {{ $lokasi->nama_gedung }}
                        </option>
                    @endforeach
                </select>
                <x-form.error name="lokasi_id" />
            </div>

            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <x-button type="submit" variant="primary">Terapkan Filter</x-button>
                @if ($tanggalMulai || $tanggalSelesai || $selectedLokasiId)
                    <x-button variant="secondary" :href="route('admin.rekap.index')">Reset</x-button>
                @endif
            </div>
        </form>
    </div>

    <div class="grid-3" style="margin-bottom: 20px;">
        <div class="card">
            <div class="form-hint" style="margin-top: 0;">Total Barang Temuan (T2)</div>
            <div style="font-size: 28px; font-weight: 700; color: var(--warna-ink); margin: 4px 0;">
                {{ $ringkasan['total_temuan'] }}
            </div>
            <div class="page-subtitle" style="font-size: 13px;">{{ $ringkasan['total_diterima'] }} sudah diterima titipan (T3)</div>
        </div>

        <div class="card">
            <div class="form-hint" style="margin-top: 0;">Total Pengajuan Klaim (T4)</div>
            <div style="font-size: 28px; font-weight: 700; color: var(--warna-ink); margin: 4px 0;">
                {{ $ringkasan['total_klaim'] }}
            </div>
            <div class="page-subtitle" style="font-size: 13px;">Seluruh klaim pada periode dan gedung terpilih</div>
        </div>

        <div class="card">
            <div class="form-hint" style="margin-top: 0;">Total Barang Diserahkan (T5)</div>
            <div style="font-size: 28px; font-weight: 700; color: var(--warna-ink); margin: 4px 0;">
                {{ $ringkasan['total_diserahkan'] }}
            </div>
            <div class="page-subtitle" style="font-size: 13px;">Barang telah kembali ke pemiliknya</div>
        </div>
    </div>

    <div class="grid-2" style="align-items: start; margin-bottom: 20px;">
        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 18px;">Jumlah Klaim per Status</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Status Klaim</th>
                            <th>Jumlah Klaim</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($klaimPerStatus as $row)
                            <tr>
                                <td><x-status-badge :status="$row->status" /></td>
                                <td><strong>{{ $row->total_klaim }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 18px;">Rekap Barang Temuan per Gedung (M1)</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Gedung</th>
                            <th>Total Temuan</th>
                            <th>Sudah Diserahkan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rekapPerGedung as $row)
                            <tr>
                                <td><strong>{{ $row->nama_gedung }}</strong></td>
                                <td>{{ $row->total_temuan }}</td>
                                <td>{{ $row->total_diserahkan }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="text-align: center; color: var(--warna-muted); padding: 20px;">
                                    Belum ada data gedung.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card" style="margin-bottom: 20px;">
        <h2 style="margin: 0 0 12px; font-size: 18px;">Jumlah Klaim per Kategori Barang (M2)</h2>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kategori Barang</th>
                        <th>Total Klaim</th>
                        <th>Diajukan</th>
                        <th>Disetujui</th>
                        <th>Ditolak</th>
                        <th>Selesai</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($klaimPerKategori as $row)
                        <tr>
                            <td><strong>{{ $row->nama_kategori }}</strong></td>
                            <td><strong>{{ $row->total_klaim }}</strong></td>
                            <td>{{ $row->diajukan }}</td>
                            <td>{{ $row->disetujui }}</td>
                            <td>{{ $row->ditolak }}</td>
                            <td>{{ $row->selesai }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--warna-muted); padding: 24px;">
                                Belum ada data klaim untuk periode atau filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2 style="margin: 0 0 12px; font-size: 18px;">Jumlah Barang Diterima &amp; Diserahkan per Kategori Barang</h2>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kategori Barang</th>
                        <th>Total Temuan (T2)</th>
                        <th>Diterima Titipan (T3)</th>
                        <th>Diserahkan (T5)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($temuanPerKategori as $row)
                        <tr>
                            <td><strong>{{ $row->nama_kategori }}</strong></td>
                            <td>{{ $row->total_temuan }}</td>
                            <td>{{ $row->total_diterima }}</td>
                            <td>{{ $row->total_diserahkan }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align: center; color: var(--warna-muted); padding: 24px;">
                                Belum ada data barang temuan untuk periode atau filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
