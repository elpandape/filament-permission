{{--
    Filament's `checkboxListFormComponent` finds its options by `.fi-fo-checkbox-list-option`
    and their text by `.fi-fo-checkbox-list-option-label`; dropping either class from the row
    silently breaks `bulkToggleable()`.
--}}

{{--
    A custom view never reaches `wrapEmbeddedHtml()`, so the field wrapper is mounted here;
    without it the field silently loses its validation message.
--}}

@php
    use Filament\Support\Facades\FilamentAsset;
    use Illuminate\Support\Js;

    $statePath = $getStatePath();
    $isDisabled = $isDisabled();
    $isBulkToggleable = $isBulkToggleable();
    $livewireKey = $getLivewireKey();
    $wireModelAttribute = $applyStateBindingModifiers('wire:model');
    $hasError = $errors->has($statePath) || $errors->has("{$statePath}.*");
@endphp

<x-filament-forms::field-wrapper :field="$field" label-tag="div">
    <div
        role="group"
        aria-labelledby="{{ $getId() }}-label"
        x-load
        x-load-src="{{ FilamentAsset::getAlpineComponentSrc('checkbox-list', 'filament/forms') }}"
        x-data="checkboxListFormComponent({ livewireId: {{ Js::from($field->getLivewire()->getId()) }} })"
        class="fi-fo-checkbox-list"
    >
        <div class="fp-bands">
            @foreach ($bands as $band)
                <div class="fp-band fp-band-{{ $band['scope'] }} fp-scope-{{ $band['scope'] }}">
                    <p class="fp-band-label">{{ $band['label'] }}</p>

                    <div class="fp-band-rows">
                        @foreach ($band['options'] as $value => $label)
                            <label
                                class="fi-fo-checkbox-list-option fp-row fp-row-input"
                                wire:key="{{ $livewireKey }}.options.{{ $value }}"
                            >
                                <input
                                    type="checkbox"
                                    value="{{ $value }}"
                                    {{ $wireModelAttribute }}="{{ $statePath }}"
                                    @disabled($isDisabled)
                                    wire:loading.attr="disabled"
                                    @if ($isBulkToggleable)
                                        x-on:change="checkIfAllCheckboxesAreChecked()"
                                    @endif
                                    @class([
                                        'fi-checkbox-input',
                                        'fi-valid' => ! $hasError,
                                        'fi-invalid' => $hasError,
                                    ])
                                />

                                <span class="fi-fo-checkbox-list-option-label fp-row-label">
                                    {{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        @if ($isBulkToggleable && ! $isDisabled && filled($bands))
            <div
                x-cloak
                class="fi-fo-checkbox-list-actions fp-card-actions"
                wire:key="{{ $livewireKey }}.actions"
            >
                <span
                    x-show="! areAllCheckboxesChecked"
                    x-on:click="toggleAllCheckboxes()"
                    wire:key="{{ $livewireKey }}.actions.select-all"
                >
                    {{ $field->getAction('selectAll') }}
                </span>

                <span
                    x-show="areAllCheckboxesChecked"
                    x-on:click="toggleAllCheckboxes()"
                    wire:key="{{ $livewireKey }}.actions.deselect-all"
                >
                    {{ $field->getAction('deselectAll') }}
                </span>
            </div>
        @endif
    </div>
</x-filament-forms::field-wrapper>
