<div class="fp-single-rows">
    @foreach ($components as $component)
        <div
            @class([
                'fp-single-row',
                'fp-scope-' . $component['scope'],
                'fp-row-granted' => $component['granted'],
                'fp-row-denied' => ! $component['granted'],
            ])
            data-permission="{{ $component['name'] }}" data-granted="{{ $component['granted'] ? 'true' : 'false' }}"
            title="{{ $component['state'] }}"
        >
            <span @class(['fp-dot', 'fp-dot-on' => $component['granted']])></span>
            <span class="fp-single-name">{{ $component['entity'] }}</span>

            @if ($mixed)
                <span class="fp-single-ability fp-scope-{{ $component['scope'] }}">{{ $component['ability'] }}</span>
            @endif

            <span class="fp-single-key">{{ $component['key'] }}</span>
        </div>
    @endforeach
</div>
