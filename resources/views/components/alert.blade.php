@props([
    'type' => 'info',
    'title' => null,
])

@php
    $classMap = [
        'success' => 'alert-success',
        'error' => 'alert-error',
        'danger' => 'alert-error',
        'info' => 'alert-info',
    ];
    $alertClass = $classMap[$type] ?? 'alert-info';
@endphp

<div {{ $attributes->merge(['class' => 'alert ' . $alertClass, 'role' => $type === 'error' ? 'alert' : 'status']) }}>
    @if ($title)
        <strong class="alert-title">{{ $title }}</strong>
    @endif
    {{ $slot }}
</div>
