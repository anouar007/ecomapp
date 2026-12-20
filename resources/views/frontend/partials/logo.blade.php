@php
    $logoSize = $size ?? 38;
    $logoWordmark = $wordmark ?? true;
    $isWhite = !empty($white);
@endphp
<span class="clk-logo clk-brand-mark {{ $isWhite ? 'is-white' : '' }} {{ $class ?? '' }}">
    <span class="clk-logo-emblem" style="width: {{ $logoSize }}px; height: {{ $logoSize }}px;">
        <svg class="clk-logo-mark" width="{{ round($logoSize * 0.6) }}" height="{{ round($logoSize * 0.6) }}" viewBox="0 0 32 32" fill="none" aria-hidden="true" focusable="false">
            <path class="clk-logo-tl" d="M6 12V6H12" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"></path>
            <path class="clk-logo-br" d="M26 20V26H20" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"></path>
            <circle class="clk-logo-dot" cx="16" cy="16" r="5" fill="#E85A1B"></circle>
        </svg>
    </span>
    @if($logoWordmark)
        <span class="clk-logo-texts">
            <span class="clk-logo-word">camera<span>lik</span></span>
            <small class="clk-logo-sub">PHOTO · VIDÉO · MAROC</small>
        </span>
    @endif
</span>
