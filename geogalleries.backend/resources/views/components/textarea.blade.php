@props(['name', 'label', 'value' => null, 'hint' => null, 'rows' => 4])
@php
    $describedBy = trim(($hint ? "{$name}-hint " : '') . ($errors->has($name) ? "{$name}-error" : ''));
@endphp
<div class="field">
    <label class="field__label" for="{{ $name }}">{{ $label }}</label>
    <textarea
        {{ $attributes->class(['field__input', 'field__input--invalid' => $errors->has($name)]) }}
        id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}"
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        @error($name) aria-invalid="true" @enderror
    >{{ old($name, $value) }}</textarea>
    @if ($hint)
        <p class="field__hint" id="{{ $name }}-hint">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="field__error" id="{{ $name }}-error">{{ $message }}</p>
    @enderror
</div>
