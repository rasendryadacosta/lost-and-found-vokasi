<?php

use App\Http\Controllers\Admin\LokasiController;
use App\Http\Controllers\Admin\ResepsionisAccountController;
use App\Http\Controllers\Admin\TempatPenyimpananController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LaporanKehilanganController;
use App\Http\Controllers\PenerimaanTitipanController;
use App\Models\LaporanKehilangan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

// Halaman beranda publik menampilkan ringkasan laporan kehilangan terbuka tanpa data kontak pribadi.
Route::get('/', function () {
    $openLostReports = Schema::hasTable('laporan_kehilangans')
        ? LaporanKehilangan::query()
            ->with(['lokasi', 'details.kategori'])
            ->where('status', LaporanKehilangan::STATUS_TERBUKA)
            ->orderByDesc('waktu_kejadian')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
        : collect();

    return view('welcome', [
        'openLostReports' => $openLostReports,
    ]);
})->name('home');

// Rute login dan pendaftaran hanya untuk pengunjung yang belum masuk.
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

// Rute logout dan pengarah dashboard sesuai role untuk pengguna yang sudah login.
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
});

// Area khusus role User (pelapor, penemu, pengklaim barang).
Route::middleware(['auth', 'role:user'])->prefix('user')->name('user.')->group(function (): void {
    Route::view('/dashboard', 'dashboard.user')->name('dashboard');
});

// Area khusus role Resepsionis (petugas layanan di Gedung A, B, dan C).
Route::middleware(['auth', 'role:resepsionis'])->prefix('resepsionis')->name('resepsionis.')->group(function (): void {
    Route::view('/dashboard', 'dashboard.resepsionis')->name('dashboard');
});

// Rute T3 Penerimaan Titipan hanya untuk Resepsionis yang menerima barang fisik di pos gedung.
Route::middleware(['auth', 'role:resepsionis'])->group(function (): void {
    Route::get('/penerimaan-titipan', [PenerimaanTitipanController::class, 'index'])->name('penerimaan-titipan.index');
    Route::get('/penerimaan-titipan/create/{laporanPenemuan}', [PenerimaanTitipanController::class, 'create'])->name('penerimaan-titipan.create');
    Route::post('/penerimaan-titipan', [PenerimaanTitipanController::class, 'store'])->name('penerimaan-titipan.store');
    Route::get('/penerimaan-titipan/{penerimaanTitipan}', [PenerimaanTitipanController::class, 'show'])->name('penerimaan-titipan.show');
});

// Rute T1 Laporan Kehilangan untuk User (lapor sendiri) dan Resepsionis (catat laporan langsung).
Route::middleware(['auth', 'role:user,resepsionis'])->group(function (): void {
    Route::get('/laporan-kehilangan', [LaporanKehilanganController::class, 'index'])->name('laporan-kehilangan.index');
    Route::get('/laporan-kehilangan/create', [LaporanKehilanganController::class, 'create'])->name('laporan-kehilangan.create');
    Route::post('/laporan-kehilangan', [LaporanKehilanganController::class, 'store'])->name('laporan-kehilangan.store');
    Route::get('/laporan-kehilangan/{laporanKehilangan}', [LaporanKehilanganController::class, 'show'])->name('laporan-kehilangan.show');
});

// Area khusus role Admin (kelola akun resepsionis, tiga master, dan rekap).
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::view('/dashboard', 'dashboard.admin')->name('dashboard');

    Route::get('/resepsionis', [ResepsionisAccountController::class, 'index'])->name('resepsionis.index');
    Route::get('/resepsionis/create', [ResepsionisAccountController::class, 'create'])->name('resepsionis.create');
    Route::post('/resepsionis', [ResepsionisAccountController::class, 'store'])->name('resepsionis.store');
    Route::get('/resepsionis/{resepsionis}/edit', [ResepsionisAccountController::class, 'edit'])->name('resepsionis.edit');
    Route::put('/resepsionis/{resepsionis}', [ResepsionisAccountController::class, 'update'])->name('resepsionis.update');
    Route::patch('/resepsionis/{resepsionis}/toggle-status', [ResepsionisAccountController::class, 'toggleStatus'])->name('resepsionis.toggle-status');

    Route::resource('lokasis', LokasiController::class);
    Route::patch('/lokasis/{lokasi}/toggle-status', [LokasiController::class, 'toggleStatus'])->name('lokasis.toggle-status');

    Route::resource('tempat-penyimpanans', TempatPenyimpananController::class);
    Route::patch('/tempat-penyimpanans/{tempatPenyimpanan}/toggle-status', [TempatPenyimpananController::class, 'toggleStatus'])->name('tempat-penyimpanans.toggle-status');
});
