@props([
    'status' => null,
    'variant' => null,
    'label' => null,
])

@php
    $normalized = is_bool($status)
        ? ($status ? 'aktif' : 'nonaktif')
        : strtolower(trim((string) $status));

    $resolvedVariant = $variant ?? match ($normalized) {
        'aktif', 'tersedia_diklaim', 'disetujui', 'selesai', 'diserahkan', 'sedia' => 'sedia',
        'menunggu_dititipkan', 'diajukan', 'menunggu_diambil', 'terbuka', 'proses' => 'proses',
        'info' => 'info',
        'ditolak', 'tolak', 'error', 'batal' => 'tolak',
        default => 'netral',
    };

    $badgeClass = match ($resolvedVariant) {
        'sedia' => 'badge-sedia',
        'proses' => 'badge-proses',
        'info' => 'badge-info',
        'tolak' => 'badge-tolak',
        default => 'badge-netral',
    };

    $defaultLabels = [
        'aktif' => 'Aktif',
        'nonaktif' => 'Nonaktif',
        'terbuka' => 'Terbuka',
        'menunggu_dititipkan' => 'Menunggu dititipkan',
        'tersedia_diklaim' => 'Tersedia diklaim',
        'menunggu_diambil' => 'Menunggu diambil',
        'diserahkan' => 'Diserahkan',
        'diajukan' => 'Diajukan',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
        'selesai' => 'Selesai',
    ];

    $displayLabel = $label
        ?? ($slot->isNotEmpty() ? $slot : ($defaultLabels[$normalized] ?? ucfirst(str_replace('_', ' ', $normalized))));
@endphp

<span {{ $attributes->merge(['class' => 'badge ' . $badgeClass]) }}>
    {{ $displayLabel }}
</span>
