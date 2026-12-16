{{-- Storefront product card, used on the home page, in the shop and for related products. Expects $product --}}
@php
    $inStock = $product->isInStock();
    $hasPrice = (float) $product->price > 0;
    $cardImage = $product->card_image;
@endphp
<article class="ffh-card {{ $inStock ? '' : 'is-out' }}">
    <div class="ffh-card-media">
        <img src="{{ $cardImage ?? $product->thumbnail }}" @if($cardImage) class="is-fitted" @endif alt="" loading="lazy" onerror="this.onerror=null; this.classList.remove('is-fitted'); this.src='{{ asset('images/camera/cat_cameras.jpg') }}';">
        @if($product->isOnSale())
            <span class="ffh-card-badge is-sale" dir="ltr">-{{ $product->discount_percentage }}%</span>
        @elseif($product->created_at && $product->created_at->gt(now()->subDays(14)))
            <span class="ffh-card-badge">{{ __('New') }}</span>
        @endif
    </div>
    <div class="ffh-card-body">
        <p class="ffh-card-meta">
            <span class="ffh-card-brand">{{ $product->brand_name ?? $product->productCategory?->short_name }}</span>
            @if($inStock)
            <span class="ffh-card-stock">{{ __('In stock') }}</span>
            @endif
        </p>
        <h3><a href="{{ route('shop.show', $product->id) }}" title="{{ $product->name }}">{{ $product->name }}</a></h3>
        <p class="ffh-card-price">
            @if(!$hasPrice)
                <strong class="ffh-card-ask">{{ __('Price on request') }}</strong>
            @elseif($product->isOnSale())
                <strong><bdi>{{ $product->formatted_sale_price }}</bdi></strong> <del><bdi>{{ $product->formatted_price }}</bdi></del>
            @else
                <strong><bdi>{{ $product->formatted_price }}</bdi></strong> <span>{{ __('incl. VAT') }}</span>
            @endif
        </p>
        @if(!$hasPrice)
        <a href="{{ route('contact') }}" class="ffh-btn ffh-btn-red">{{ __('Contact Us') }}</a>
        @elseif($inStock)
        <button type="button" class="ffh-btn ffh-btn-red" onclick="addToCart({{ $product->id }}, 1, this)" aria-label="{{ __('Add to cart') }}: {{ $product->name }}">
            @include('frontend.partials.icon-cart', ['size' => 16])<span class="ffh-long">{{ __('Add to cart') }}</span><span class="ffh-short">{{ __('Add') }}</span>
        </button>
        @else
        <button type="button" class="ffh-btn ffh-btn-red" disabled>{{ __('Out of stock') }}</button>
        @endif
    </div>
</article>
