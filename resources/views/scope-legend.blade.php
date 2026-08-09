<div class="fp-legend">
    @foreach ($scopes as $scope)
        <span class="fp-legend-item fp-scope-{{ $scope['scope'] }} fp-legend-{{ $scope['scope'] }}">
            <span class="fp-legend-swatch"></span>
            <span class="fp-legend-name">{{ $scope['label'] }}</span>
            <span>{{ $scope['caption'] }}</span>
        </span>
    @endforeach
</div>
