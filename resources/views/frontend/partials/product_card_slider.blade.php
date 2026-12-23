@php
    $isInCart = isset(session('cart', [])[$product->id]);
    $isLandscape = !empty($landscape);
    $productUrl = route('shop.show', $product->slug ?: $product->id);
    $cardTags = $product->relationLoaded('activeTags') ? $product->activeTags : $product->activeTags()->get();
    $tagsByPosition = $cardTags->groupBy(fn($t) => $t->position ?: 'top-left');
    $autoDiscountTag = \App\Models\ProductTag::discountTag();
    $hasAutoDiscount = $product->isOnSale() && $product->discount_percentage > 0 && $autoDiscountTag->status === 'active';
    $prefDiscountPos = $autoDiscountTag->position ?: 'top-left';
    $discountCorner = $tagsByPosition->has($prefDiscountPos) ? $prefDiscountPos : ($tagsByPosition->keys()->first() ?? $prefDiscountPos);
    $categoryName = $product->productCategory?->name ?: __('Collection Solina');
@endphp
<article class="solina-pcard {{ $isLandscape ? 'is-landscape' : '' }}">
    <div class="solina-pcard-stage">
        @foreach(['top-left', 'top-right', 'bottom-left', 'bottom-right'] as $cornerPos)
            @php
                $cornerTags = $tagsByPosition->get($cornerPos, collect());
                $showDiscountHere = $hasAutoDiscount && $discountCorner === $cornerPos;
            @endphp
            @if($cornerTags->isNotEmpty() || $showDiscountHere)
                <div class="product-card-tags-slot pos-{{ $cornerPos }}">
                    @if($showDiscountHere)
                        <span class="solina-pcard-badge is-gold">-{{ $product->discount_percentage }}%</span>
                    @endif
                    @foreach($cornerTags as $cTag)
                        <span class="solina-pcard-badge" style="{{ $cTag->inline_style }}">
                            @if(!empty($cTag->icon))<i class="{{ $cTag->icon }}" aria-hidden="true"></i>@endif
                            <span>{{ $cTag->name }}</span>
                        </span>
                    @endforeach
                </div>
            @endif
        @endforeach

        <a href="{{ $productUrl }}" tabindex="-1" aria-hidden="true" class="solina-pcard-img-link">
            <img src="{{ $product->thumbnail }}"
                 alt="{{ $product->name }}"
                 width="{{ $isLandscape ? 540 : 380 }}" height="{{ $isLandscape ? 380 : 380 }}"
                 loading="lazy"
                 onerror="this.onerror=null; this.src='{{ asset('images/solina/hero-editorial.jpg') }}';">
        </a>
    </div>

    <div class="solina-pcard-body">
        <div class="solina-pcard-info">
            <span class="solina-pcard-kicker">{{ $categoryName }}</span>
            <h3 class="solina-pcard-title">
                <a href="{{ $productUrl }}">{{ $product->name }}</a>
            </h3>
        </div>

        <div class="solina-pcard-footer">
            <div class="solina-pcard-price-wrap">
                @if($product->isOnSale())
                    <span class="solina-pcard-price">{{ $product->formatted_sale_price }}</span>
                @elseif($product->price && $product->price > 0)
                    <span class="solina-pcard-price">{{ $product->formatted_price }}</span>
                @else
                    <span class="solina-pcard-price">{{ __('Sur commande') }}</span>
                @endif
                @if($product->formatted_card_old_price)
                    <del class="solina-pcard-price-old">{{ $product->formatted_card_old_price }}</del>
                @endif
            </div>

            @if($product->isInStock() && !$product->isComingSoon())
                <button type="button"
                        class="solina-pcard-bag {{ $isInCart ? 'is-in-cart' : '' }}"
                        onclick="addToCart({{ $product->id }}, 1, this)"
                        data-product-id="{{ $product->id }}"
                        aria-label="{{ __('Ajouter au panier') }} — {{ $product->name }}"
                        title="{{ $isInCart ? __('Dans le panier') : __('Ajouter au panier') }}">
                    @if($isInCart)
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    @else
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <path d="M16 10a4 4 0 0 1-8 0"></path>
                        </svg>
                    @endif
                </button>
            @else
                <a href="{{ $productUrl }}" class="solina-pcard-bag" aria-label="{{ __('Voir la pièce') }}">
                    <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </a>
            @endif
        </div>
    </div>
</article>
