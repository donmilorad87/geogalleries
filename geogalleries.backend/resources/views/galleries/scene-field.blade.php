@php($current = old('scene', $scene ?? \App\Models\GeoGallery::SCENES[0]))
<div class="field">
    <label class="field__label" for="scene">{{ __('Landscape') }}</label>
    <select class="field__input" id="scene" name="scene" aria-describedby="scene-hint">
        @foreach (\App\Models\GeoGallery::SCENES as $option)
            <option value="{{ $option }}" @selected($current === $option)>{{ __('scene.'.$option) }}</option>
        @endforeach
    </select>
    <p class="field__hint" id="scene-hint">{{ __('Drawn behind the places strip in the gallery viewer.') }}</p>
    @error('scene') <p class="field__error">{{ $message }}</p> @enderror
</div>
