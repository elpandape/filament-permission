{{--
    What a role carries, and only that. The grid elsewhere draws the whole catalogue and
    marks what is granted; here an empty box would be noise, so there are none.
--}}

<div class="fp-perms">
    @forelse ($groups as $group)
        <div class="fp-perms-entity">
            <div class="fp-perms-head">
                <span>
                    <span class="fp-perms-name">{{ $group['entity'] }}</span>
                    <span class="fp-perms-key">{{ $group['key'] }}</span>
                </span>
                <span class="fp-perms-count">{{ $group['count'] }}</span>
            </div>

            <div class="fp-perms-chips">
                @foreach ($group['chips'] as $chip)
                    <span class="fp-perms-chip fp-scope-{{ $chip['scope'] }}">{{ $chip['label'] }}</span>
                @endforeach
            </div>
        </div>
    @empty
        @if ($orphans === [])
            <p class="fp-perms-empty">{{ $empty }}</p>
        @endif
    @endforelse

    @if ($orphans !== [])
        <div class="fp-perms-entity">
            <div class="fp-perms-head">
                <span class="fp-perms-name">{{ $orphanHeading }}</span>
                <span class="fp-perms-count">{{ count($orphans) }}</span>
            </div>

            <div class="fp-perms-chips">
                @foreach ($orphans as $orphan)
                    <span class="fp-perms-chip fp-scope-other fp-perms-orphan">{{ $orphan }}</span>
                @endforeach
            </div>
        </div>
    @endif

    @if ($total > 0)
        <div class="fp-perms-legend">
            @foreach ($legend as $entry)
                <span class="fp-scope-{{ $entry['scope'] }}"><i></i>{{ $entry['label'] }}</span>
            @endforeach
        </div>
    @endif
</div>
