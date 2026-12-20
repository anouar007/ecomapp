@php
    $isInCart = isset(session('cart', [])[$product->id]);
    $isAr = app()->getLocale() === 'ar';
    $productUrl = route('shop.show', $product->slug ?: $product->id);
    $cardTags = $product->relationLoaded('activeTags') ? $product->activeTags : $product->activeTags()->get();
    $tagsByPosition = $cardTags->groupBy(fn($t) => $t->position ?: 'top-left');
    $autoDiscountTag = \App\Models\ProductTag::discountTag();
    $hasAutoDiscount = $product->isOnSale() && $product->discount_percentage > 0 && $autoDiscountTag->status === 'active';
    $prefDiscountPos = $autoDiscountTag->position ?: 'top-left';
    $discountCorner = $tagsByPosition->has($prefDiscountPos) ? $prefDiscountPos : ($tagsByPosition->keys()->first() ?? $prefDiscountPos);
    $brandName = $product->relationLoaded('brand') && $product->brand ? $product->brand->name : null;
    $categoryName = $product->productCategory?->name;
    $metaKicker = ($brandName && $categoryName)
        ? ($brandName . ' · ' . $categoryName)
        : ($brandName ?: ($categoryName ?: __('Matériel Pro')));
    $labelInCart = $isAr ? '✓ في السلة' : '✓ Dans le panier';
    $labelAdd = $isAr ? '+ أضف إلى السلة' : '+ Ajouter au panier';
@endphp
<article class="clk-product wina-pcard">
    <div class="wina-pcard-top">
        <div class="clk-product-visual wina-pcard-stage">
            @foreach(['top-left', 'top-right', 'bottom-left', 'bottom-right'] as $cornerPos)
                @php
                    $cornerTags = $tagsByPosition->get($cornerPos, collect());
                    $showDiscountHere = $hasAutoDiscount && $discountCorner === $cornerPos;
                @endphp
                @if($cornerTags->isNotEmpty() || $showDiscountHere)
                    <div class="product-card-tags-slot pos-{{ $cornerPos }}">
                        @if($showDiscountHere)
                            <span class="product-card-tag-badge product-discount-auto-badge wina-discount-badge">
                                <span>-{{ $product->discount_percentage }}%</span>
                            </span>
                        @endif
                        @foreach($cornerTags as $cTag)
                            <span class="product-card-tag-badge wina-custom-tag" style="{{ $cTag->inline_style }}">
                                @if(!empty($cTag->icon))<i class="{{ $cTag->icon }}" aria-hidden="true"></i>@endif
                                <span>{{ $cTag->name }}</span>
                            </span>
                        @endforeach
                    </div>
                @endif
            @endforeach

            @if($tagsByPosition->get('top-right', collect())->isEmpty() && !($hasAutoDiscount && $discountCorner === 'top-right'))
                @if($product->isComingSoon())
                    <span class="wina-stock-pill is-soon">{{ $product->stock_tag_label }}</span>
                @elseif($product->isInStock())
                    <span class="wina-stock-pill is-in">● {{ __('Stock') }}</span>
                @else
                    <span class="wina-stock-pill is-out">{{ __('Rupture') }}</span>
                @endif
            @endif

            <a href="{{ $productUrl }}" tabindex="-1" aria-hidden="true" class="wina-pcard-img-link">
                <img src="{{ $product->thumbnail }}"
                     alt="{{ $product->name }}"
                     width="220" height="220"
                     loading="lazy"
                     onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';"
                     @if($product->primary_image_padding_style) style="padding: {{ $product->primary_image_padding_style }} !important;" @endif>
            </a>
        </div>

        <span class="wina-pcard-kicker">{{ $metaKicker }}</span>
        <h3 class="wina-pcard-title">
            <a href="{{ $productUrl }}">{{ $product->name }}</a>
        </h3>
    </div>

    <div class="clk-price wina-pcard-bottom">
        <div class="wina-pcard-prices">
            @if($product->isOnSale())
                <span class="clk-price-now wina-price-now">{{ $product->formatted_sale_price }}</span>
            @elseif($product->price && $product->price > 0)
                <span class="clk-price-now wina-price-now">{{ $product->formatted_price }}</span>
            @else
                <span class="clk-price-now wina-price-now is-quote">{{ __('Sur devis') }}</span>
            @endif
            @if($product->formatted_card_old_price)
                <del class="clk-price-old wina-price-old">{{ $product->formatted_card_old_price }}</del>
            @endif
        </div>

        @if($product->isInStock() && !$product->isComingSoon())
            <button type="button"
                    class="clk-add-btn clk-buy wina-add-btn {{ $isInCart ? 'is-in-cart' : '' }}"
                    onclick="addToCart({{ $product->id }}, 1, this)"
                    data-product-id="{{ $product->id }}">
                <span>{{ $isInCart ? $labelInCart : $labelAdd }}</span>
            </button>
        @else
            <a href="{{ $productUrl }}" class="clk-add-btn clk-buy wina-add-btn is-view">
                <span>{{ __('Voir la fiche') }}</span>
            </a>
        @endif
    </div>
</article>
