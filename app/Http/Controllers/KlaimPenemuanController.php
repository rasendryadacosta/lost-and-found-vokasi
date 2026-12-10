<?php

namespace App\Http\Controllers;

use App\Models\DetailLaporanKehilangan;
use App\Models\KlaimPenemuan;
use App\Models\LaporanKehilangan;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KlaimPenemuanController extends Controller
{
    // Simpan pengajuan "saya menemukan barang ini" dari User lain atas barang yang dilaporkan hilang.
    public function store(Request $request, LaporanKehilangan $laporanKehilangan): RedirectResponse
    {
        $user = $request->user();

        if ($laporanKehilangan->isOwnedBy($user)) {
            throw ValidationException::withMessages([
                'detail_laporan_kehilangan_id' => 'Anda tidak dapat mengajukan penemuan atas laporan milik Anda sendiri.',
            ]);
        }

        if ($laporanKehilangan->status !== LaporanKehilangan::STATUS_TERBUKA) {
            throw ValidationException::withMessages([
                'detail_laporan_kehilangan_id' => 'Laporan kehilangan ini sudah selesai.',
            ]);
        }

        $openDetailIds = $laporanKehilangan->details()
            ->where('status', DetailLaporanKehilangan::STATUS_TERBUKA)
            ->pluck('id')
            ->all();

        $data = $request->validate([
            'detail_laporan_kehilangan_id' => ['required', 'integer', Rule::in($openDetailIds)],
            'kontak_penemu' => ['required', 'string', 'max:30'],
            'lokasi_ditemukan' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['required', 'string', 'max:2000'],
        ], [
            'detail_laporan_kehilangan_id.required' => 'Pilih barang yang Anda temukan.',
            'detail_laporan_kehilangan_id.in' => 'Barang tidak valid atau sudah selesai.',
            'kontak_penemu.required' => 'Kontak wajib diisi agar pemilik dapat menghubungi Anda.',
            'keterangan.required' => 'Jelaskan kondisi barang dan bagaimana Anda menemukannya.',
        ]);

        $sudahAda = KlaimPenemuan::query()
            ->where('detail_laporan_kehilangan_id', $data['detail_laporan_kehilangan_id'])
            ->where('user_id', $user->id)
            ->where('status', KlaimPenemuan::STATUS_DIAJUKAN)
            ->exists();

        if ($sudahAda) {
            throw ValidationException::withMessages([
                'detail_laporan_kehilangan_id' => 'Anda sudah mengajukan penemuan untuk barang ini dan masih menunggu konfirmasi.',
            ]);
        }

        KlaimPenemuan::query()->create([
            'detail_laporan_kehilangan_id' => (int) $data['detail_laporan_kehilangan_id'],
            'user_id' => $user->id,
            'nama_penemu' => $user->name,
            'kontak_penemu' => trim($data['kontak_penemu']),
            'lokasi_ditemukan' => isset($data['lokasi_ditemukan']) && trim($data['lokasi_ditemukan']) !== '' ? trim($data['lokasi_ditemukan']) : null,
            'keterangan' => trim($data['keterangan']),
            'status' => KlaimPenemuan::STATUS_DIAJUKAN,
        ]);

        return redirect()
            ->route('laporan-kehilangan.show', $laporanKehilangan)
            ->with('success', 'Terima kasih. Pengajuan Anda dikirim ke pemilik laporan.');
    }

    // Pemilik laporan atau Resepsionis mengonfirmasi atau menolak pengajuan penemuan.
    public function keputusan(Request $request, KlaimPenemuan $klaimPenemuan): RedirectResponse
    {
        $user = $request->user();
        $laporan = $klaimPenemuan->detail->laporanKehilangan;

        if (! $user->hasRole(Role::RESEPSIONIS) && ! $laporan->isOwnedBy($user)) {
            abort(403);
        }

        $data = $request->validate([
            'keputusan' => ['required', Rule::in([KlaimPenemuan::STATUS_DIKONFIRMASI, KlaimPenemuan::STATUS_DITOLAK])],
        ]);

        if (! $klaimPenemuan->isDiajukan()) {
            throw ValidationException::withMessages([
                'keputusan' => 'Pengajuan ini sudah diputuskan.',
            ]);
        }

        $klaimPenemuan->update([
            'status' => $data['keputusan'],
            'decided_by' => $user->id,
            'waktu_keputusan' => now(),
        ]);

        return redirect()
            ->route('laporan-kehilangan.show', $laporan)
            ->with('success', $data['keputusan'] === KlaimPenemuan::STATUS_DIKONFIRMASI
                ? 'Pengajuan penemuan dikonfirmasi. Kontak penemu kini terlihat.'
                : 'Pengajuan penemuan ditolak.');
    }
}
