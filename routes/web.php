<?php

use App\Http\Controllers\Admin\ResepsionisAccountController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Halaman beranda publik yang bisa dibuka Guest maupun akun yang sudah login.
Route::get('/', fn () => view('welcome'))->name('home');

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

// Area khusus role Admin (kelola akun resepsionis, tiga master, dan rekap).
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::view('/dashboard', 'dashboard.admin')->name('dashboard');

    Route::get('/resepsionis', [ResepsionisAccountController::class, 'index'])->name('resepsionis.index');
    Route::get('/resepsionis/create', [ResepsionisAccountController::class, 'create'])->name('resepsionis.create');
    Route::post('/resepsionis', [ResepsionisAccountController::class, 'store'])->name('resepsionis.store');
    Route::get('/resepsionis/{resepsionis}/edit', [ResepsionisAccountController::class, 'edit'])->name('resepsionis.edit');
    Route::put('/resepsionis/{resepsionis}', [ResepsionisAccountController::class, 'update'])->name('resepsionis.update');
    Route::patch('/resepsionis/{resepsionis}/toggle-status', [ResepsionisAccountController::class, 'toggleStatus'])->name('resepsionis.toggle-status');
});
