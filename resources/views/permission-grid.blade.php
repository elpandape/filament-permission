{{--
    `data-permission` and `data-granted` share a line: `assertSeeHtml()` matches an exact
    substring and Blade keeps the newlines of the source.
--}}

<div class="fp-grid-scroll"@if (($groupShow ?? null) !== null) x-show="{{ $groupShow }}"@endif>
    @include('filament-permissions::permission-grid-head', [
        'head' => $head,
        'entityCaption' => $entityCaption,
        'grantedCaption' => $grantedCaption,
        'bulk' => $bulk,
        'bulkHint' => $bulkHint,
    ])

    @foreach ($rows as $row)
        <div class="fp-grid-row" x-show="{{ $row['show'] }}" x-data="{ fpOpen: true }" x-bind:class="fpOpen || 'fp-grid-row-shut'" x-on:collapse-section.window="$event.detail.id === '{{ $row['rowId'] }}' && (fpOpen = false)" x-on:expand-section.window="$event.detail.id === '{{ $row['rowId'] }}' && (fpOpen = true)">
            <div class="fp-grid-lead">
                <button
                    type="button"
                    class="fp-grid-toggle"
                    x-on:click="fpOpen = ! fpOpen"
                    x-bind:aria-expanded="fpOpen ? 'true' : 'false'"
                    aria-label="{{ $row['toggle'] }}"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                </button>

                <span class="fp-grid-ident">
                    <span class="fp-grid-name" title="{{ $row['entity'] }}">{{ $row['entity'] }}</span>
                    <span class="fp-grid-key" title="{{ $row['key'] }}">{{ $row['key'] }}</span>
                </span>

                <span class="fp-grid-tally">{{ $row['granted'] }}/{{ $row['total'] }}</span>
            </div>

            @foreach ($row['groups'] as $group)
                <div class="fp-col-group fp-scope-{{ $group['scope'] }}" data-scope="{{ $group['label'] }}" style="--fp-group-cols: {{ count($group['cells']) }}">
                    @foreach ($group['cells'] as $cell)
                        @if ($cell['name'] === null)
                            <span class="fp-cell fp-cell-void" title="{{ $undeclared }}" aria-hidden="true">·</span>
                        @else
                            <span
                                @class(['fp-cell', 'fp-cell-granted' => $cell['granted']])
                                data-permission="{{ $cell['name'] }}" data-granted="{{ $cell['granted'] ? 'true' : 'false' }}"
                                data-label="{{ $cell['short'] }}"
                                title="{{ $cell['title'] }}"
                            >
                                <span @class(['fp-dot', 'fp-dot-on' => $cell['granted']])></span>
                                <span class="fi-sr-only">{{ $cell['label'] }}</span>
                            </span>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </div>
    @endforeach
</div>
