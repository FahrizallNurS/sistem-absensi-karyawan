@props([
    'href' => '#',
    'cardClass' => '',
    'ariaLabel' => '',
    'tag' => '',
    'value' => '',
    'description' => '',
])

<a href="{{ $href }}"
   class="owner-stat-card {{ $cardClass }}"
   @if($ariaLabel) aria-label="{{ $ariaLabel }}" @endif>
    <div class="owner-stat-top">
        <span class="owner-stat-icon">
            {{ $icon ?? '' }}
        </span>
        <span class="owner-stat-tag">{{ $tag }}</span>
    </div>

    <div class="owner-stat-value">{{ $value }}</div>
    <p class="owner-stat-description">{{ $description }}</p>

    <span class="owner-stat-arrow" aria-hidden="true">→</span>
</a>
