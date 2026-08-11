{{--
    `data-ability` and `data-bulk` share a line: `assertSeeHtml()` matches an exact substring
    and Blade keeps the newlines of the source.
--}}

<div class="fp-grid-row fp-grid-head"@if (($groupShow ?? null) !== null) x-show="{{ $groupShow }}"@endif>
    <div class="fp-grid-lead">
        <span class="fp-grid-caption">{{ $entityCaption }}</span>
        <span class="fp-grid-caption fp-grid-caption-end">{{ $grantedCaption }}</span>
    </div>

    @foreach ($head as $group)
        <div class="fp-col-group fp-scope-{{ $group['scope'] }}" style="--fp-group-cols: {{ count($group['columns']) }}">
            <p class="fp-col-scope">{{ $group['label'] }}</p>

            <div class="fp-col-row">
                @foreach ($group['columns'] as $column)
                    <div
                        class="fp-col"
                        data-ability="{{ $column['name'] }}" data-bulk="{{ $column['bulk'] ? 'true' : 'false' }}"
                        title="{{ $column['full'] }}"
                    >
                        <span class="fp-col-name">{{ $column['short'] }}</span>

                        @if ($column['bulk'])
                            <span class="fp-col-bulk" title="{{ $bulkHint }}">{{ $bulk }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
