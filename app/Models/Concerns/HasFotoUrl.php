<?php

namespace App\Models\Concerns;

trait HasFotoUrl
{
    // Hasilkan URL publik foto baik dari folder asset bawaan maupun storage upload pengguna.
    public function getFotoUrlAttribute(): ?string
    {
        if (! $this->foto_path) {
            return null;
        }

        if (str_starts_with($this->foto_path, 'http://') || str_starts_with($this->foto_path, 'https://')) {
            return $this->foto_path;
        }

        return str_starts_with($this->foto_path, 'images/')
            ? asset($this->foto_path)
            : asset('storage/' . $this->foto_path);
    }
}
