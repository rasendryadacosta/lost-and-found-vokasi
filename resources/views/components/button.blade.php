@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $variantClass = match ($variant) {
        'secondary' => 'btn-secondary',
        'dark' => 'btn-dark',
        'danger' => 'btn-danger',
        default => 'btn-primary',
    };
    $sizeClass = $size === 'sm' ? 'btn-sm' : '';
    $classes = trim('btn ' . $variantClass . ' ' . $sizeClass);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
