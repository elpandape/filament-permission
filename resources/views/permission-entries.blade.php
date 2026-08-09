<div class="fp-bands">
    @foreach ($bands as $band)
        <div class="fp-band fp-band-{{ $band['scope'] }} fp-scope-{{ $band['scope'] }}">
            <p class="fp-band-label">{{ $band['label'] }}</p>

            <div class="fp-band-rows">
                @foreach ($band['abilities'] as $ability)
                    <div
                        @class([
                            'fp-row',
                            'fp-row-granted' => $ability['granted'],
                            'fp-row-denied' => ! $ability['granted'],
                        ])
                        data-permission="{{ $ability['name'] }}" data-granted="{{ $ability['granted'] ? 'true' : 'false' }}"
                        title="{{ $ability['state'] }}"
                    >
                        <span @class(['fp-dot', 'fp-dot-on' => $ability['granted']])></span>
                        <span class="fp-row-label">{{ $ability['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
