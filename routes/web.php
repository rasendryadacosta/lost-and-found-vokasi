<?php

use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\LokasiController;
use App\Http\Controllers\Admin\ResepsionisAccountController;
use App\Http\Controllers\Admin\TempatPenyimpananController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KlaimController;
use App\Http\Controllers\KlaimPenemuanController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LaporanKehilanganController;
use App\Http\Controllers\LaporanPenemuanController;
use App\Http\Controllers\PenerimaanTitipanController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SerahTerimaController;
use Illuminate\Support\Facades\Route;

// Halaman publik: beranda, daftar barang (temuan & kehilangan terbuka), detail barang temuan, dan panduan.
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/daftar-barang', [PublicController::class, 'daftarBarang'])->name('barang.index');
Route::get('/daftar-barang/{laporanPenemuan}', [PublicController::class, 'detailBarang'])->name('barang.show');
Route::get('/panduan', [PublicController::class, 'panduan'])->name('panduan');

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
    Route::get('/dashboard', [DashboardController::class, 'user'])->name('dashboard');
});

// Area khusus role Resepsionis (petugas layanan di Gedung A, B, dan C).
Route::middleware(['auth', 'role:resepsionis'])->prefix('resepsionis')->name('resepsionis.')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'resepsionis'])->name('dashboard');

    // Rute pemeriksaan klaim (T4) dan pencatatan serah terima (T5) khusus Resepsionis.
    Route::get('/klaim', [KlaimController::class, 'index'])->name('klaim.index');
    Route::patch('/klaim/{klaim}/verifikasi', [KlaimController::class, 'verifikasi'])->name('klaim.verifikasi');

    Route::get('/serah-terima', [SerahTerimaController::class, 'index'])->name('serah-terima.index');
    Route::get('/serah-terima/create/{klaim}', [SerahTerimaController::class, 'create'])->name('serah-terima.create');
    Route::post('/serah-terima', [SerahTerimaController::class, 'store'])->name('serah-terima.store');
    Route::get('/serah-terima/{serahTerima}', [SerahTerimaController::class, 'show'])->name('serah-terima.show');
});

// Rute T3 Penerimaan Titipan hanya untuk Resepsionis yang menerima barang fisik di pos gedung.
Route::middleware(['auth', 'role:resepsionis'])->group(function (): void {
    Route::get('/penerimaan-titipan', [PenerimaanTitipanController::class, 'index'])->name('penerimaan-titipan.index');
    Route::get('/penerimaan-titipan/create/{laporanPenemuan}', [PenerimaanTitipanController::class, 'create'])->name('penerimaan-titipan.create');
    Route::post('/penerimaan-titipan', [PenerimaanTitipanController::class, 'store'])->name('penerimaan-titipan.store');
    Route::get('/penerimaan-titipan/{penerimaanTitipan}', [PenerimaanTitipanController::class, 'show'])->name('penerimaan-titipan.show');
});

// Rute T1, T2, dan T4 untuk User (lapor/klaim sendiri) dan Resepsionis (catat langsung).
Route::middleware(['auth', 'role:user,resepsionis'])->group(function (): void {
    Route::get('/laporan-kehilangan', [LaporanKehilanganController::class, 'index'])->name('laporan-kehilangan.index');
    Route::get('/laporan-kehilangan/create', [LaporanKehilanganController::class, 'create'])->name('laporan-kehilangan.create');
    Route::post('/laporan-kehilangan', [LaporanKehilanganController::class, 'store'])->name('laporan-kehilangan.store');
    Route::get('/laporan-kehilangan/{laporanKehilangan}', [LaporanKehilanganController::class, 'show'])->name('laporan-kehilangan.show');

    Route::post('/laporan-kehilangan/{laporanKehilangan}/penemuan', [KlaimPenemuanController::class, 'store'])->name('laporan-kehilangan.penemuan.store');
    Route::patch('/klaim-penemuan/{klaimPenemuan}', [KlaimPenemuanController::class, 'keputusan'])->name('klaim-penemuan.keputusan');

    Route::get('/laporan-penemuan', [LaporanPenemuanController::class, 'index'])->name('laporan-penemuan.index');
    Route::get('/laporan-penemuan/create', [LaporanPenemuanController::class, 'create'])->name('laporan-penemuan.create');
    Route::post('/laporan-penemuan', [LaporanPenemuanController::class, 'store'])->name('laporan-penemuan.store');
    Route::get('/laporan-penemuan/{laporanPenemuan}', [LaporanPenemuanController::class, 'show'])->name('laporan-penemuan.show');

    Route::get('/klaim', [KlaimController::class, 'index'])->name('klaim.index');
    Route::get('/klaim/create/{laporanPenemuan}', [KlaimController::class, 'create'])->name('klaim.create');
    Route::post('/klaim', [KlaimController::class, 'store'])->name('klaim.store');
    Route::get('/klaim/{klaim}', [KlaimController::class, 'show'])->name('klaim.show');
});

// Area khusus role Admin (kelola akun resepsionis, tiga master, dan rekap).
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
    Route::get('/rekap', [LaporanController::class, 'index'])->name('rekap.index');

    Route::get('/resepsionis', [ResepsionisAccountController::class, 'index'])->name('resepsionis.index');
    Route::get('/resepsionis/create', [ResepsionisAccountController::class, 'create'])->name('resepsionis.create');
    Route::post('/resepsionis', [ResepsionisAccountController::class, 'store'])->name('resepsionis.store');
    Route::get('/resepsionis/{resepsionis}/edit', [ResepsionisAccountController::class, 'edit'])->name('resepsionis.edit');
    Route::put('/resepsionis/{resepsionis}', [ResepsionisAccountController::class, 'update'])->name('resepsionis.update');
    Route::patch('/resepsionis/{resepsionis}/toggle-status', [ResepsionisAccountController::class, 'toggleStatus'])->name('resepsionis.toggle-status');

    Route::resource('lokasis', LokasiController::class);
    Route::patch('/lokasis/{lokasi}/toggle-status', [LokasiController::class, 'toggleStatus'])->name('lokasis.toggle-status');

    Route::resource('kategoris', KategoriController::class);
    Route::patch('/kategoris/{kategori}/toggle-status', [KategoriController::class, 'toggleStatus'])->name('kategoris.toggle-status');

    Route::resource('tempat-penyimpanans', TempatPenyimpananController::class);
    Route::patch('/tempat-penyimpanans/{tempatPenyimpanan}/toggle-status', [TempatPenyimpananController::class, 'toggleStatus'])->name('tempat-penyimpanans.toggle-status');
});
