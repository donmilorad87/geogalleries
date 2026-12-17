<li class="facts__row">
    <input class="field__input" name="facts[{{ $i }}][label]" value="{{ $fact['label'] ?? '' }}" maxlength="60" placeholder="{{ __('Label') }}" aria-label="{{ __('Label') }}">
    <input class="field__input" name="facts[{{ $i }}][value]" value="{{ $fact['value'] ?? '' }}" maxlength="120" placeholder="{{ __('Value') }}" aria-label="{{ __('Value') }}">
    <button class="button button--ghost button--small" type="button" data-fact-remove aria-label="{{ __('Remove field') }}">&times;</button>
    @error("facts.$i.label") <p class="field__error facts__error">{{ $message }}</p> @enderror
</li>
