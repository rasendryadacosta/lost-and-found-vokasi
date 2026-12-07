@props([
    'name',
    'label' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'hint' => null,
    'id' => null,
    'required' => false,
])

@php
    $inputId = $id ?? str_replace(['[', ']'], ['_', ''], $name);
    $errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $hasError = $errors->has($errorKey);
    $currentValue = (string) old($errorKey, $selected ?? '');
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

    <select
        id="{{ $inputId }}"
        name="{{ $name }}"
        @if ($required) required @endif
        {{ $attributes->merge(['class' => 'form-control' . ($hasError ? ' is-invalid' : '')]) }}
    >
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif

        @foreach ($options as $optValue => $optLabel)
            <option value="{{ $optValue }}" @selected($currentValue === (string) $optValue)>
                {{ $optLabel }}
            </option>
        @endforeach

        {{ $slot }}
    </select>

    @if ($hint)
        <div class="form-hint">{{ $hint }}</div>
    @endif

    <x-form.error :name="$errorKey" />
</div>
