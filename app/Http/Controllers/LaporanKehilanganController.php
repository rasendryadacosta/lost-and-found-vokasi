<?php

namespace App\Http\Controllers;

use App\Models\DetailLaporanKehilangan;
use App\Models\Kategori;
use App\Models\KlaimPenemuan;
use App\Models\LaporanKehilangan;
use App\Models\Lokasi;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LaporanKehilanganController extends Controller
{
    // Tampilkan daftar laporan kehilangan: User melihat miliknya sendiri, Resepsionis melihat semua laporan.
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $lokasiId = $request->query('lokasi_id');
        $status = $request->query('status');
        // User melihat semua laporan; filter "Laporan saya" membatasi ke laporan miliknya.
        $onlyMine = $user->hasRole(Role::USER) && $request->boolean('milik');

        $laporans = LaporanKehilangan::query()
            ->with(['lokasi', 'details.kategori', 'pelapor', 'pencatat'])
            ->when($onlyMine, fn ($query) => $query->where('user_id', $user->id))
            ->when($lokasiId !== null && $lokasiId !== '', fn ($query) => $query->where('lokasi_id', (int) $lokasiId))
            ->when($status !== null && $status !== '', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $pattern = '%'.Str::lower($search).'%';
                $query->where(function ($subQuery) use ($pattern): void {
                    $subQuery->whereRaw('LOWER(nama_pelapor) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(detail_lokasi) LIKE ?', [$pattern])
                        ->orWhereHas('details', fn ($detailQuery) => $detailQuery->whereRaw('LOWER(nama_barang) LIKE ?', [$pattern]));
                });
            })
            ->orderByDesc('waktu_kejadian')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('laporan_kehilangan.index', [
            'laporans' => $laporans,
            'lokasis' => Lokasi::query()->orderBy('nama_gedung')->get(),
            'search' => $search,
            'selectedLokasiId' => $lokasiId,
            'selectedStatus' => $status,
            'isResepsionis' => $user->hasRole(Role::RESEPSIONIS),
            'onlyMine' => $onlyMine,
        ]);
    }

    // Tampilkan form T1 Laporan Kehilangan (bisa diisi User sendiri atau Resepsionis untuk pelapor langsung).
    public function create(Request $request): View
    {
        return view('laporan_kehilangan.create', [
            'lokasis' => Lokasi::active()->orderBy('nama_gedung')->get(),
            'kategoris' => Kategori::active()->orderBy('nama_kategori')->get(),
            'isResepsionis' => $request->user()->hasRole(Role::RESEPSIONIS),
        ]);
    }

    // Validasi gedung M1, kategori M2, dan simpan header beserta seluruh detail dalam satu transaksi database.
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isResepsionis = $user->hasRole(Role::RESEPSIONIS);
        $activeKategoriIds = Kategori::active()->pluck('id')->all();

        $data = $request->validate([
            'nama_gedung' => ['required', 'string', 'max:100'],
            'detail_lokasi' => ['required', 'string', 'max:255'],
            'waktu_kejadian' => ['required', 'date'],
            'nama_pelapor' => [$isResepsionis ? 'required' : 'nullable', 'string', 'max:255'],
            'kontak_pelapor' => ['nullable', 'string', 'max:30'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kategori_id' => ['required', 'integer', Rule::in($activeKategoriIds)],
            'items.*.nama_barang' => ['required', 'string', 'max:150'],
            'items.*.ciri_barang' => ['required', 'string', 'max:1000'],
            'items.*.foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'nama_gedung.required' => 'Gedung kejadian wajib diisi.',
            'detail_lokasi.required' => 'Detail ruangan atau area kejadian wajib diisi.',
            'waktu_kejadian.required' => 'Waktu kejadian wajib diisi.',
            'waktu_kejadian.date' => 'Format waktu kejadian tidak valid.',
            'nama_pelapor.required' => 'Nama pelapor wajib diisi saat mencatat laporan langsung.',
            'items.required' => 'Minimal harus ada satu barang yang dilaporkan hilang.',
            'items.min' => 'Minimal harus ada satu barang yang dilaporkan hilang.',
            'items.*.kategori_id.required' => 'Kategori barang wajib dipilih.',
            'items.*.kategori_id.in' => 'Kategori barang tidak ditemukan atau sedang nonaktif.',
            'items.*.nama_barang.required' => 'Nama barang wajib diisi.',
            'items.*.ciri_barang.required' => 'Ciri-ciri barang wajib diisi.',
            'items.*.foto.image' => 'File foto barang harus berupa gambar.',
            'items.*.foto.mimes' => 'Format foto barang harus JPG, JPEG, PNG, atau WEBP.',
            'items.*.foto.max' => 'Ukuran foto barang maksimal 2 MB.',
        ]);

        // Cocokkan input nama gedung dengan daftar gedung aktif pada master M1.
        $namaGedungInput = Str::lower(trim($data['nama_gedung']));
        $lokasi = Lokasi::active()
            ->whereRaw('LOWER(nama_gedung) = ?', [$namaGedungInput])
            ->first();

        if (! $lokasi) {
            $available = Lokasi::active()->orderBy('nama_gedung')->pluck('nama_gedung')->implode(', ');

            throw ValidationException::withMessages([
                'nama_gedung' => $available !== ''
                    ? "Gedung tidak ditemukan atau nonaktif. Pilihan gedung aktif: {$available}."
                    : 'Belum ada gedung aktif di master lokasi.',
            ]);
        }

        $namaPelapor = $isResepsionis
            ? trim((string) $data['nama_pelapor'])
            : (isset($data['nama_pelapor']) && trim($data['nama_pelapor']) !== '' ? trim($data['nama_pelapor']) : $user->name);

        $kontakPelapor = isset($data['kontak_pelapor']) && trim($data['kontak_pelapor']) !== ''
            ? trim($data['kontak_pelapor'])
            : ($isResepsionis ? null : $user->phone);

        // Simpan header laporan dan seluruh detail barang secara atomik: gagal satu, batal semua.
        $laporan = DB::transaction(function () use ($request, $data, $user, $isResepsionis, $lokasi, $namaPelapor, $kontakPelapor): LaporanKehilangan {
            $header = LaporanKehilangan::query()->create([
                'user_id' => $isResepsionis ? null : $user->id,
                'recorded_by' => $user->id,
                'lokasi_id' => $lokasi->id,
                'detail_lokasi' => trim($data['detail_lokasi']),
                'waktu_kejadian' => $data['waktu_kejadian'],
                'nama_pelapor' => $namaPelapor,
                'kontak_pelapor' => $kontakPelapor,
                'catatan' => isset($data['catatan']) && trim($data['catatan']) !== '' ? trim($data['catatan']) : null,
                'status' => LaporanKehilangan::STATUS_TERBUKA,
            ]);

            foreach ($data['items'] as $index => $item) {
                $fotoPath = $request->hasFile("items.{$index}.foto")
                    ? $request->file("items.{$index}.foto")->store('laporan-kehilangan', 'public')
                    : null;

                $header->details()->create([
                    'kategori_id' => (int) $item['kategori_id'],
                    'nama_barang' => trim($item['nama_barang']),
                    'ciri_barang' => trim($item['ciri_barang']),
                    'foto_path' => $fotoPath,
                    'status' => DetailLaporanKehilangan::STATUS_TERBUKA,
                ]);
            }

            return $header;
        });

        return redirect()
            ->route('laporan-kehilangan.show', $laporan)
            ->with('success', 'Laporan kehilangan berhasil disimpan.');
    }

    // Tampilkan rincian laporan kehilangan: semua User boleh melihat, kontak pelapor hanya untuk pemilik dan Resepsionis.
    public function show(Request $request, LaporanKehilangan $laporanKehilangan): View
    {
        $user = $request->user();
        $isResepsionis = $user->hasRole(Role::RESEPSIONIS);
        $isOwner = $laporanKehilangan->isOwnedBy($user);

        $laporanKehilangan->load(['lokasi', 'pelapor', 'pencatat', 'details.kategori']);

        // Pengajuan penemuan: pemilik laporan dan Resepsionis melihat semuanya, penemu hanya melihat miliknya.
        $penemuans = KlaimPenemuan::query()
            ->with('detail')
            ->whereIn('detail_laporan_kehilangan_id', $laporanKehilangan->details->pluck('id'))
            ->when(! $isOwner && ! $isResepsionis, fn ($query) => $query->where('user_id', $user->id))
            ->orderByDesc('id')
            ->get();

        return view('laporan_kehilangan.show', [
            'laporan' => $laporanKehilangan,
            'isResepsionis' => $isResepsionis,
            'isOwner' => $isOwner,
            'canSeeContact' => $isOwner || $isResepsionis,
            'canReportFound' => ! $isOwner && $laporanKehilangan->status === LaporanKehilangan::STATUS_TERBUKA,
            'penemuans' => $penemuans,
        ]);
    }
}
