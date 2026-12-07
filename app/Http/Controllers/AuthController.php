<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Support\AuthRules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    // Tampilkan halaman login untuk pengunjung yang belum masuk.
    public function showLogin(): View
    {
        return view('auth.login');
    }

    // Validasi kredensial login, cek status aktif akun, lalu arahkan sesuai role.
    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $email = Str::lower(trim($data['email']));

        // Cari akun tanpa membedakan huruf besar/kecil pada email lalu cocokkan hash kata sandi.
        $authenticated = Auth::attempt([
            'password' => $data['password'],
            fn (Builder $query) => $query->whereRaw('LOWER(email) = ?', [$email]),
        ]);

        if (! $authenticated) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah.',
            ]);
        }

        // Tolak akun yang dinonaktifkan Admin agar tidak bisa masuk ke sistem.
        if (! $request->user()?->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Akun Anda sedang dinonaktifkan. Hubungi Admin.',
            ]);
        }

        // Buat ulang ID sesi setelah login berhasil untuk mencegah session fixation.
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    // Tampilkan halaman registrasi publik untuk membuat akun User.
    public function showRegister(): View
    {
        return view('auth.register');
    }

    // Proses pendaftaran publik: role otomatis diisi User dan langsung masuk ke dashboard.
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => AuthRules::passwordRules(required: true),
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'phone.max' => 'Nomor kontak maksimal 30 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = AuthRules::normalizeAndEnsureUniqueEmail($data['email']);

        // Pendaftaran publik selalu memakai role user, tidak pernah resepsionis atau admin.
        $userRole = Role::query()->where('name', Role::USER)->firstOrFail();

        $user = new User([
            'name' => trim($data['name']),
            'email' => $email,
            'phone' => isset($data['phone']) && trim($data['phone']) !== '' ? trim($data['phone']) : null,
            'password' => $data['password'],
            'is_active' => true,
        ]);
        $user->role()->associate($userRole);

        // Tangani potensi bentrok jika dua permintaan daftar memakai email yang sama bersamaan.
        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email ini sudah terdaftar.']);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return redirect()->route('user.dashboard')->with('success', 'Pendaftaran berhasil. Selamat datang!');
    }

    // Arahkan pengguna yang sudah login ke dashboard sesuai role di database.
    public function dashboard(Request $request): RedirectResponse
    {
        return match ($request->user()?->role?->name) {
            Role::ADMIN => redirect()->route('admin.dashboard'),
            Role::RESEPSIONIS => redirect()->route('resepsionis.dashboard'),
            Role::USER => redirect()->route('user.dashboard'),
            default => abort(403),
        };
    }

    // Akhiri sesi login, bersihkan sesi, dan buat ulang token CSRF.
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda telah keluar dari sistem.');
    }
}
