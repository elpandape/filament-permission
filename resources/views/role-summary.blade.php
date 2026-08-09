<div class="fp-summary">
    <div>
        <p class="fp-summary-name">{{ $name }}</p>

        <div class="fp-summary-meta">
            <span class="fp-chip">{{ $guard }}</span>
            <span title="{{ $createdExact }}">{{ $created }}</span>
        </div>
    </div>

    <div class="fp-scopes">
        @foreach ($composition as $scope)
            <div
                @class([
                    'fp-scope',
                    'fp-scope-' . $scope['scope'],
                    'fp-scope-empty' => $scope['granted'] === 0,
                ])
            >
                <p class="fp-scope-count">{{ $scope['granted'] }}<small> / {{ $scope['declared'] }}</small></p>
                <p class="fp-scope-label">{{ $scope['label'] }}</p>
                <span class="fp-scope-rule"></span>
            </div>
        @endforeach
    </div>

    <div class="fp-summary-tally">
        <p class="fp-summary-count">{{ $granted }}<small> {{ $of }} {{ $declared }}</small></p>
        <p class="fp-summary-caption">{{ $caption }}</p>
    </div>
</div>
