@php $total = 0; @endphp
@forelse(session('cart', []) as $id => $details)
    @php
        $linePrice = (float) ($details['price'] ?? 0);
        $lineQty = (int) ($details['quantity'] ?? 1);
        $total += $linePrice * $lineQty;
        $imgSrc = (isset($details['image']) && (str_starts_with($details['image'], 'http') || str_starts_with($details['image'], '/') || str_starts_with($details['image'], 'images/')))
            ? asset(ltrim($details['image'], '/'))
            : (isset($details['image']) ? Storage::url($details['image']) : asset('images/solina/hero-editorial.jpg'));
    @endphp
    <div class="solina-minicart-item" id="cart-item-{{ $id }}">
        <div class="solina-minicart-thumb">
            <img src="{{ $imgSrc }}"
                 alt="{{ $details['name'] }}"
                 width="72" height="72"
                 loading="lazy"
                 onerror="this.onerror=null; this.src='{{ asset('images/solina/hero-editorial.jpg') }}';">
        </div>

        <div class="solina-minicart-info">
            <div class="solina-minicart-top">
                <div class="min-w-0">
                    <h3 class="solina-minicart-name" title="{{ $details['name'] }}">{{ $details['name'] }}</h3>
                    <span class="solina-minicart-meta">
                        {{ $details['category_name'] ?? __('Collection Solina') }}
                        @if(!empty($details['variant_name']))
                            · {{ $details['variant_name'] }}
                        @endif
                    </span>
                </div>
                <button type="button"
                        class="solina-minicart-remove"
                        onclick="removeItem('{{ $id }}')"
                        title="{{ __('Retirer') }}"
                        aria-label="{{ __('Retirer') }}">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <div class="solina-minicart-bottom">
                <span class="solina-minicart-price">{{ currency($linePrice) }}</span>
                <div class="solina-minicart-qty">
                    <button type="button" onclick="updateQty('{{ $id }}', {{ $lineQty - 1 }})" aria-label="{{ __('Diminuer la quantité') }}">−</button>
                    <input type="text" value="{{ $lineQty }}" readonly aria-label="{{ __('Quantité') }}">
                    <button type="button" onclick="updateQty('{{ $id }}', {{ $lineQty + 1 }})" aria-label="{{ __('Augmenter la quantité') }}">+</button>
                </div>
            </div>
        </div>
    </div>
@empty
    <div class="solina-minicart-empty">
        <div class="solina-minicart-empty-ico">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <path d="M16 10a4 4 0 0 1-8 0"></path>
            </svg>
        </div>
        <h3>{{ __('Votre panier est vide') }}</h3>
        <p>{{ __('Explorez nos collections d’objets décoratifs et d’art de la table pour sublimer votre intérieur.') }}</p>
        <a href="{{ route('shop.index') }}" class="solina-btn-primary">
            <span>{{ __('Découvrir la boutique') }}</span>
            <i class="fas {{ app()->getLocale() === 'ar' ? 'fa-arrow-left' : 'fa-arrow-right' }}" aria-hidden="true"></i>
        </a>
    </div>
@endforelse
