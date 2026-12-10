@extends('layouts.app')

@section('title', 'Daftar Barang — Lost & Found Vokasi UNAIR')

@section('content')
    <div style="margin-bottom: 18px;">
        <h1 class="page-title">Daftar barang</h1>
        <p class="page-subtitle">Cari laporan terbuka dan barang temuan yang sudah dititipkan di resepsionis.</p>
    </div>

    <!-- Tab publik Temuan (tersedia_diklaim) dan Kehilangan (terbuka). -->
    <div style="display: flex; gap: 20px; border-bottom: 1px solid var(--warna-line); margin-bottom: 20px;">
        <a
            href="{{ route('barang.index', array_filter(['tab' => 'temuan', 'q' => $search, 'lokasi_id' => $selectedLokasiId, 'kategori_id' => $selectedKategoriId])) }}"
            class="nav-link {{ $tab === 'temuan' ? 'is-active' : '' }}"
            style="padding-left: 4px; padding-right: 4px;"
        >
            Barang temuan
        </a>
        <a
            href="{{ route('barang.index', array_filter(['tab' => 'kehilangan', 'q' => $search, 'lokasi_id' => $selectedLokasiId, 'kategori_id' => $selectedKategoriId])) }}"
            class="nav-link {{ $tab === 'kehilangan' ? 'is-active' : '' }}"
            style="padding-left: 4px; padding-right: 4px;"
        >
            Barang hilang
        </a>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('barang.index') }}" class="search-bar" style="align-items: end;">
            <input type="hidden" name="tab" value="{{ $tab }}">

            <div style="flex: 2; min-width: 220px;">
                <label for="q" class="form-label">Cari barang</label>
                <input
                    id="q"
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    class="form-control"
                    style="max-width: none;"
                    placeholder="Nama barang atau area temuan/kejadian"
                >
            </div>

            <div style="flex: 1; min-width: 160px;">
                <label for="lokasi_id" class="form-label">Gedung</label>
                <select id="lokasi_id" name="lokasi_id" class="form-control" style="max-width: none;">
                    <option value="">Semua gedung</option>
                    @foreach ($lokasis as $lokasi)
                        <option value="{{ $lokasi->id }}" @selected((string) $selectedLokasiId === (string) $lokasi->id)>
                            {{ $lokasi->nama_gedung }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="flex: 1; min-width: 180px;">
                <label for="kategori_id" class="form-label">Kategori</label>
                <select id="kategori_id" name="kategori_id" class="form-control" style="max-width: none;">
                    <option value="">Semua kategori</option>
                    @foreach ($kategoris as $kategori)
                        <option value="{{ $kategori->id }}" @selected((string) $selectedKategoriId === (string) $kategori->id)>
                            {{ $kategori->nama_kategori }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="display: flex; gap: 8px;">
                <x-button type="submit" variant="primary">Cari</x-button>
                @if ($search !== '' || $selectedLokasiId || $selectedKategoriId)
                    <x-button variant="secondary" :href="route('barang.index', ['tab' => $tab])">Reset</x-button>
                @endif
            </div>
        </form>

        @if ($tab === 'temuan')
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Lokasi kejadian</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($foundItems as $item)
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        @if ($item->foto_url)
                                            <img class="foto-thumb" width="52" height="52" src="{{ $item->foto_url }}" alt="Foto {{ $item->nama_barang }}" loading="lazy" decoding="async" onerror="this.outerHTML='<span class=&quot;foto-thumb foto-thumb--empty&quot; aria-hidden=&quot;true&quot;>&#128247;</span>'">
                                        @else
                                            <span class="foto-thumb foto-thumb--empty" aria-hidden="true">&#128247;</span>
                                        @endif
                                        <div>
                                            <strong>{{ $item->nama_barang }}</strong>
                                            <div class="form-hint">{{ $item->kategori?->nama_kategori }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $item->lokasi?->nama_gedung }} · {{ $item->detail_lokasi }}</td>
                                <td>{{ $item->waktu_ditemukan?->format('d M Y') }}</td>
                                <td><x-status-badge :status="$item->status" /></td>
                                <td>
                                    <a href="{{ route('barang.show', $item) }}" style="font-weight: 600; color: var(--warna-muted);">Lihat</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; color: var(--warna-muted); padding: 28px;">
                                    Tidak ada barang temuan yang sesuai dengan pencarian Anda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($foundItems->hasPages())
                <div class="pagination-wrap">
                    {{ $foundItems->links() }}
                </div>
            @endif
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Lokasi kejadian</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($lostReports as $report)
                            <tr>
                                <td>
                                    <div style="display: flex; flex-direction: column; gap: 8px;">
                                        @foreach ($report->details as $detail)
                                            <div style="display: flex; align-items: center; gap: 12px;">
                                                @if ($detail->foto_url)
                                                    <img class="foto-thumb" width="52" height="52" src="{{ $detail->foto_url }}" alt="Foto {{ $detail->nama_barang }}" loading="lazy" decoding="async" onerror="this.outerHTML='<span class=&quot;foto-thumb foto-thumb--empty&quot; aria-hidden=&quot;true&quot;>&#128247;</span>'">
                                                @else
                                                    <span class="foto-thumb foto-thumb--empty" aria-hidden="true">&#128247;</span>
                                                @endif
                                                <div>
                                                    <strong>{{ $detail->nama_barang }}</strong>
                                                    <div class="form-hint">{{ $detail->kategori?->nama_kategori }}</div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </td>
                                <td>{{ $report->lokasi?->nama_gedung }} · {{ $report->detail_lokasi }}</td>
                                <td>{{ $report->waktu_kejadian?->format('d M Y') }}</td>
                                <td><x-status-badge :status="$report->status" /></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align: center; color: var(--warna-muted); padding: 28px;">
                                    Tidak ada laporan kehilangan terbuka yang sesuai dengan pencarian Anda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($lostReports->hasPages())
                <div class="pagination-wrap">
                    {{ $lostReports->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
