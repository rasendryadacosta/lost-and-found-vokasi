<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\AuthRules;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ResepsionisAccountController extends Controller
{
    // Tampilkan daftar akun resepsionis dengan fitur pencarian dan pagination.
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $accounts = User::query()
            ->whereHas('role', fn ($query) => $query->where('name', Role::RESEPSIONIS))
            ->when($search !== '', function ($query) use ($search): void {
                $pattern = '%'.Str::lower($search).'%';
                $query->where(function ($subQuery) use ($pattern): void {
                    $subQuery->whereRaw('LOWER(name) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(COALESCE(phone, \'\')) LIKE ?', [$pattern]);
                });
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.resepsionis.index', [
            'accounts' => $accounts,
            'search' => $search,
        ]);
    }

    // Tampilkan formulir tambah akun resepsionis untuk Admin.
    public function create(): View
    {
        return view('admin.resepsionis.form', [
            'account' => new User(['is_active' => true]),
        ]);
    }

    // Simpan akun resepsionis baru ke database.
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => AuthRules::passwordRules(required: true),
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama resepsionis wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = AuthRules::normalizeAndEnsureUniqueEmail($data['email']);
        $role = Role::query()->where('name', Role::RESEPSIONIS)->firstOrFail();

        $account = new User([
            'name' => trim($data['name']),
            'email' => $email,
            'phone' => isset($data['phone']) && trim($data['phone']) !== '' ? trim($data['phone']) : null,
            'password' => $data['password'],
            'is_active' => $request->boolean('is_active', true),
        ]);
        $account->role()->associate($role);

        try {
            $account->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email ini sudah terdaftar.']);
        }

        return redirect()
            ->route('admin.resepsionis.index')
            ->with('success', 'Akun resepsionis berhasil ditambahkan.');
    }

    // Tampilkan formulir ubah akun resepsionis.
    public function edit(User $resepsionis): View
    {
        $this->ensureIsResepsionis($resepsionis);

        return view('admin.resepsionis.form', [
            'account' => $resepsionis,
        ]);
    }

    // Perbarui profil, kata sandi opsional, dan status aktif akun resepsionis.
    public function update(Request $request, User $resepsionis): RedirectResponse
    {
        $this->ensureIsResepsionis($resepsionis);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => AuthRules::passwordRules(required: false),
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama resepsionis wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = AuthRules::normalizeAndEnsureUniqueEmail($data['email'], $resepsionis->id);

        $resepsionis->name = trim($data['name']);
        $resepsionis->email = $email;
        $resepsionis->phone = isset($data['phone']) && trim($data['phone']) !== '' ? trim($data['phone']) : null;
        $resepsionis->is_active = $request->boolean('is_active');

        if (! empty($data['password'])) {
            $resepsionis->password = $data['password'];
        }

        try {
            $resepsionis->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email ini sudah terdaftar.']);
        }

        return redirect()
            ->route('admin.resepsionis.index')
            ->with('success', 'Akun resepsionis berhasil diperbarui.');
    }

    // Aktifkan atau nonaktifkan akun resepsionis tanpa menghapus jejak riwayat transaksinya.
    public function toggleStatus(User $resepsionis): RedirectResponse
    {
        $this->ensureIsResepsionis($resepsionis);

        $resepsionis->is_active = ! $resepsionis->is_active;
        $resepsionis->save();

        $statusLabel = $resepsionis->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.resepsionis.index')
            ->with('success', "Akun {$resepsionis->name} berhasil {$statusLabel}.");
    }

    // Pastikan rute pengelolaan ini hanya memproses akun ber-role resepsionis.
    private function ensureIsResepsionis(User $account): void
    {
        abort_unless($account->hasRole(Role::RESEPSIONIS), 404);
    }
}
