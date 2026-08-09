@php
    $statePath = $getStatePath();
    $isDisabled = $isDisabled();
    $wireModelAttribute = $applyStateBindingModifiers('wire:model');
    $hasError = $errors->has($statePath) || $errors->has("{$statePath}.*");
@endphp

<x-filament-forms::field-wrapper :field="$field" label-tag="div">
    <label class="fp-single-row" wire:key="{{ $getLivewireKey() }}.row">
        <input
            type="checkbox"
            value="{{ $value }}"
            {{ $wireModelAttribute }}="{{ $statePath }}"
            @disabled($isDisabled)
            wire:loading.attr="disabled"
            @class([
                'fi-checkbox-input',
                'fi-valid' => ! $hasError,
                'fi-invalid' => $hasError,
            ])
        />

        <span class="fp-single-name">{{ $entity }}</span>

        @if ($ability)
            <span class="fp-single-ability fp-scope-{{ $scope }}">{{ $ability }}</span>
        @endif

        <span class="fp-single-key">{{ $key }}</span>
    </label>
</x-filament-forms::field-wrapper>
