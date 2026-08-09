{{-- Group order is `PermissionMatrixLayout::bands()`, the same order as the rows beneath it. --}}

<div @class(['fp-bar', 'fp-bar-lg' => $large])>
    @foreach ($groups as $group)
        <span class="fp-bar-group fp-scope-{{ $group['scope'] }}">
            @foreach ($group['segments'] as $segment)
                <span
                    @class(['fp-seg', 'fp-seg-on' => $segment['granted']])
                    title="{{ $segment['title'] }}"
                ></span>
            @endforeach
        </span>
    @endforeach
</div>
