@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])
@php
    $describedBy = trim(($hint ? "{$name}-hint " : '') . ($errors->has($name) ? "{$name}-error" : ''));
@endphp
<div class="field">
    <label class="field__label" for="{{ $name }}">{{ $label }}</label>
    <input
        {{ $attributes->class(['field__input', 'field__input--invalid' => $errors->has($name)]) }}
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        @error($name) aria-invalid="true" @enderror
    >
    @if ($hint)
        <p class="field__hint" id="{{ $name }}-hint">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="field__error" id="{{ $name }}-error">{{ $message }}</p>
    @enderror
</div>
