<?php

namespace App\Support;

use App\Models\User;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthRules
{
    /**
     * Aturan validasi kata sandi agar kompatibel dengan batas 72 byte bcrypt.
     *
     * @return list<mixed>
     */
    public static function passwordRules(bool $required = true): array
    {
        $rules = ['bail', $required ? 'required' : 'nullable', 'string', 'min:8', 'confirmed'];

        // Cek panjang byte dan tolak karakter null sebelum diproses bcrypt.
        $rules[] = function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            if (strlen($value) > 72 || str_contains($value, "\0")) {
                $fail('Kata sandi maksimal 72 byte dan harus berisi karakter yang valid.');
            }
        };

        return $rules;
    }

    // Normalisasi email menjadi huruf kecil dan pastikan belum dipakai akun lain.
    public static function normalizeAndEnsureUniqueEmail(string $email, ?int $ignoreUserId = null): string
    {
        $normalized = Str::lower(trim($email));

        $exists = User::query()
            ->whereRaw('LOWER(email) = ?', [$normalized])
            ->when($ignoreUserId !== null, fn ($query) => $query->where('id', '!=', $ignoreUserId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'email' => 'Email ini sudah terdaftar.',
            ]);
        }

        return $normalized;
    }
}
