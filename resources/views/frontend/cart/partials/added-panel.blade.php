{{-- Body of the "Ajouté au panier" panel. Rendered by CartController@added. --}}
@php
    $addedUrl = route('shop.show', $product->slug ?: $product->id);
    $addedName = \Illuminate\Support\Str::limit($product->name, 34);
@endphp
<div class="clk-added solina-added">
    <div class="solina-added-scroll">
        {{-- Added Piece Confirmation Card --}}
        <a href="{{ $addedUrl }}" class="clk-added-item solina-added-hero">
            <span class="solina-added-thumb">
                <img src="{{ $product->thumbnail }}" alt="{{ $product->name }}" loading="lazy" onerror="this.onerror=null; this.src='{{ asset('images/solina/hero-editorial.jpg') }}';">
            </span>
            <span class="solina-added-meta">
                <span class="solina-added-eyebrow">Pièce ajoutée</span>
                <strong class="solina-added-name">{{ $product->name }}</strong>
                <span class="solina-added-price">{{ $product->formatted_sale_price }}</span>
            </span>
        </a>

        {{-- Curated Cross-Sell Suggestions --}}
        @if($suggestions->isNotEmpty())
            <section class="solina-added-goes" aria-labelledby="clkGoesTitle">
                <div class="solina-added-goes-head">
                    <span class="solina-added-goes-eyebrow">HARMONIE D’INTÉRIEUR</span>
                    <h3 id="clkGoesTitle" class="solina-added-goes-title">Pour compléter votre sélection</h3>
                </div>
                <ul class="solina-added-list">
                    @foreach($suggestions as $s)
                        @php $sInCart = in_array($s->id, $inCartIds, true); @endphp
                        <li class="solina-added-mini">
                            <a href="{{ route('shop.show', $s->slug ?: $s->id) }}" class="solina-added-mini-thumb">
                                <img src="{{ $s->thumbnail }}" alt="{{ $s->name }}" loading="lazy" onerror="this.onerror=null; this.src='{{ asset('images/solina/hero-editorial.jpg') }}';">
                            </a>
                            <span class="solina-added-mini-meta">
                                <a href="{{ route('shop.show', $s->slug ?: $s->id) }}" class="solina-added-mini-name">{{ $s->name }}</a>
                                <strong class="solina-added-mini-price">{{ $s->formatted_sale_price }}</strong>
                            </span>
                            <button type="button" class="clk-mini-add solina-added-mini-btn {{ $sInCart ? 'is-in-cart' : '' }}" data-product-id="{{ $s->id }}" data-no-panel onclick="addToCart({{ $s->id }}, 1, this)">
                                @if($sInCart)
                                    <svg class="clk-shutter-ico" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>
                                    <span>Ajouté</span>
                                @else
                                    <span>+ Ajouter</span>
                                @endif
                            </button>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    {{-- Sticky Footer --}}
    <div class="clk-added-foot solina-added-foot">
        <div class="solina-added-total-row">
            <span class="solina-added-count">Sous-total (<span id="clkAddedCount">{{ $count }} {{ $count > 1 ? 'pièces' : 'pièce' }}</span>)</span>
            <strong class="solina-added-total" id="clkAddedTotal">{{ currency($total) }}</strong>
        </div>
        <a href="{{ route('checkout.index') }}" class="solina-btn-primary solina-added-checkout w-100">
            <span>Finaliser ma commande</span>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5l7 7-7 7"/></svg>
        </a>
        <div class="solina-added-sub-actions">
            <a href="{{ route('cart.index') }}" class="solina-btn-outline solina-added-cart-btn">Voir le panier</a>
            <button type="button" class="solina-added-continue-btn" data-bs-dismiss="offcanvas">Continuer mes achats</button>
        </div>
    </div>
</div>
