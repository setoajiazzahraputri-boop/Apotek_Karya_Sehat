@php
    $icons = [
        'bag' => '<path d="M7 8V6a5 5 0 0 1 10 0v2h2l1 12H4L5 8h2Zm2 0h6V6a3 3 0 0 0-6 0v2Z"/>',
        'clipboard' => '<path d="M9 4h6v3H9V4Zm-3 3h12v14H6V7Zm3 6 2 2 4-5"/>',
        'refresh' => '<path d="M20 11a8 8 0 1 0-2 5m2-5V5m0 6h-6"/>',
        'chart' => '<path d="M4 20V10h4v10H4Zm6 0V4h4v16h-4Zm6 0v-7h4v7h-4Z"/>',
    ];
@endphp

<article class="summary-card">
    <div class="summary-card-top">
        <span class="summary-label">{{ $card['label'] }}</span>
        <span class="summary-icon"><svg viewBox="0 0 24 24" aria-hidden="true">{!! $icons[$card['icon']] !!}</svg></span>
    </div>
    <div class="summary-card-bottom">
        <strong class="summary-value {{ strlen($card['value']) > 8 ? 'summary-value-long' : '' }}">{{ $card['value'] }}</strong>
        @isset($card['badge'])
            <span class="summary-badge {{ $card['tone'] === 'warning' ? 'warning' : 'success' }}">{{ $card['badge'] }}</span>
        @endisset
        @isset($card['detail'])
            <small class="summary-detail">{{ $card['detail'] }}</small>
        @endisset
    </div>
</article>
