{{--
    Filament's `checkboxListFormComponent` finds options by `.fi-fo-checkbox-list-option` and
    their text by `.fi-fo-checkbox-list-option-label`; dropping either class, or putting the
    first on a cell with no checkbox, silently breaks `bulkToggleable()`.

    A custom view never reaches `wrapEmbeddedHtml()`: without this wrapper the field silently
    loses its validation message.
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
    $selected = $getState();
    $granted = is_array($selected) ? count(array_intersect($selected, $values)) : 0;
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
        <div class="fp-grid-row" x-data="{ fpOpen: true }" x-bind:class="fpOpen || 'fp-grid-row-shut'" x-on:collapse-section.window="$event.detail.id === '{{ $rowId }}' && (fpOpen = false)" x-on:expand-section.window="$event.detail.id === '{{ $rowId }}' && (fpOpen = true)">
            <div class="fp-grid-lead">
                <button
                    type="button"
                    class="fp-grid-toggle"
                    x-on:click="fpOpen = ! fpOpen"
                    x-bind:aria-expanded="fpOpen ? 'true' : 'false'"
                    aria-label="{{ $toggle }}"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                </button>

                <span class="fp-grid-ident">
                    <span class="fp-grid-name" title="{{ $entity }}">{{ $entity }}</span>
                    <span class="fp-grid-key" title="{{ $entityKey }}">{{ $entityKey }}</span>
                </span>

                <span class="fp-grid-tally">{{ $granted }}/{{ count($values) }}</span>

                @if ($isBulkToggleable && ! $isDisabled)
                    <span
                        x-cloak
                        class="fp-grid-actions"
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
                    </span>
                @endif
            </div>

            @foreach ($groups as $group)
                <div class="fp-col-group fp-scope-{{ $group['scope'] }}" data-scope="{{ $group['label'] }}" style="--fp-group-cols: {{ count($group['cells']) }}">
                    @foreach ($group['cells'] as $cell)
                        @if ($cell['value'] === null)
                            <span class="fp-cell fp-cell-void" title="{{ $unoffered }}" aria-hidden="true">·</span>
                        @else
                            <label
                                class="fi-fo-checkbox-list-option fp-cell"
                                data-label="{{ $cell['short'] }}"
                                wire:key="{{ $livewireKey }}.options.{{ $cell['value'] }}"
                            >
                                <input
                                    type="checkbox"
                                    value="{{ $cell['value'] }}"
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

                                <span class="fi-fo-checkbox-list-option-label fi-sr-only">
                                    {{ $cell['label'] }}
                                </span>
                            </label>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
</x-filament-forms::field-wrapper>
