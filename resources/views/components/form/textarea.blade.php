@props([
    'name',
    'label' => null,
    'value' => null,
    'hint' => null,
    'id' => null,
    'rows' => 3,
    'required' => false,
])

@php
    $inputId = $id ?? str_replace(['[', ']'], ['_', ''], $name);
    $errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $hasError = $errors->has($errorKey);
    $resolvedValue = old($errorKey, $value);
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

    <textarea
        id="{{ $inputId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($required) required @endif
        {{ $attributes->merge(['class' => 'form-control' . ($hasError ? ' is-invalid' : '')]) }}
    >{{ $resolvedValue }}</textarea>

    @if ($hint)
        <div class="form-hint">{{ $hint }}</div>
    @endif

    <x-form.error :name="$errorKey" />
</div>
