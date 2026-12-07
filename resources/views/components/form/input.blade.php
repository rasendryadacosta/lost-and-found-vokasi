@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'id' => null,
    'required' => false,
])

@php
    $inputId = $id ?? str_replace(['[', ']'], ['_', ''], $name);
    $errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $hasError = $errors->has($errorKey);
    $resolvedValue = $type === 'password' ? null : old($errorKey, $value);
@endphp

<div class="form-group">
    @if ($label)
        <label for="{{ $inputId }}" class="form-label">
            {{ $label }}
            @if ($required)
                <span style="color: var(--warna-red-ink);" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <input
        id="{{ $inputId }}"
        type="{{ $type }}"
        name="{{ $name }}"
        @if (! is_null($resolvedValue)) value="{{ $resolvedValue }}" @endif
        @if ($required) required @endif
        {{ $attributes->merge(['class' => 'form-control' . ($hasError ? ' is-invalid' : '')]) }}
    >

    @if ($hint)
        <div class="form-hint">{{ $hint }}</div>
    @endif

    <x-form.error :name="$errorKey" />
</div>
