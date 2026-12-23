@php
    $logoSize = $size ?? 44;
    $logoWordmark = $wordmark ?? true;
    $isWhite = !empty($white);
    $inkColor = $isWhite ? '#FAF7F2' : '#1E1915';
    $goldColor = $isWhite ? '#D2B37D' : '#B08D57';
@endphp
<span class="solina-logo {{ $isWhite ? 'is-white' : '' }} {{ $class ?? '' }}">
    <span class="solina-logo-emblem" style="width: {{ $logoSize }}px; height: {{ $logoSize }}px;">
        <svg viewBox="0 0 64 76" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
            <!-- Outer architectural S-oval frame -->
            <path d="M12 39V22C12 11.5 21 5 32 5C43 5 52 11.5 52 22V29H37"
                  stroke="{{ $inkColor }}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M52 37V54C52 64.5 43 71 32 71C21 71 12 64.5 12 54V47H27"
                  stroke="{{ $inkColor }}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            <!-- Intertwined S ribbon -->
            <path d="M32 5C22.5 5 18 12.5 18 20.5C18 33.5 46 37.5 46 53.5C46 62.5 40 71 32 71"
                  stroke="{{ $inkColor }}" stroke-width="2.4" stroke-linecap="round"/>
            <!-- Champagne gold accent curves -->
            <path d="M32 5C40 5 45 10.5 45 18V22H52"
                  stroke="{{ $goldColor }}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M32 71C24 71 19 65.5 19 58V54H12"
                  stroke="{{ $goldColor }}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </span>
    @if($logoWordmark)
        <span class="solina-logo-texts">
            <span class="solina-logo-word">SOLINA</span>
            <small class="solina-logo-sub">GALLERY</small>
        </span>
    @endif
</span>
