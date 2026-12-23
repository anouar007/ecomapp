{{-- Body of the "Ajouté au panier" panel. Rendered by CartController@added. --}}
@php
    $addedUrl = route('shop.show', $product->slug ?: $product->id);
    $addedName = \Illuminate\Support\Str::limit($product->name, 34);
@endphp
<div class="clk-added">
    <a href="{{ $addedUrl }}" class="clk-added-item">
        <span class="clk-added-thumb"><img src="{{ $product->thumbnail }}" alt="" loading="lazy" onerror="this.onerror=null; this.src='{{ asset('images/solina/hero-editorial.jpg') }}';"></span>
        <span class="clk-added-meta">
            <strong>{{ $product->name }}</strong>
            <span>{{ $product->formatted_sale_price }}</span>
        </span>
    </a>

    @if($suggestions->isNotEmpty())
        <section class="clk-added-goes" aria-labelledby="clkGoesTitle">
            <h3 id="clkGoesTitle">{{ __('Ça va avec votre :name', ['name' => $addedName]) }}</h3>
            <p class="clk-added-hint">{{ __('Choisis pour aller avec cet article. Un clic l’ajoute, sans quitter la page.') }}</p>
            <ul class="clk-added-list">
                @foreach($suggestions as $s)
                    @php $sInCart = in_array($s->id, $inCartIds, true); @endphp
                    <li class="clk-mini">
                        <a href="{{ route('shop.show', $s->slug ?: $s->id) }}" class="clk-mini-thumb"><img src="{{ $s->thumbnail }}" alt="" loading="lazy" onerror="this.onerror=null; this.src='{{ asset('images/solina/hero-editorial.jpg') }}';"></a>
                        <span class="clk-mini-meta">
                            <a href="{{ route('shop.show', $s->slug ?: $s->id) }}">{{ $s->name }}</a>
                            <strong>{{ $s->formatted_sale_price }}</strong>
                        </span>
                        <button type="button" class="clk-mini-add {{ $sInCart ? 'is-in-cart' : '' }}" data-product-id="{{ $s->id }}" data-no-panel onclick="addToCart({{ $s->id }}, 1, this)">
                            @if($sInCart)
                                <svg class="clk-shutter-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg><span>{{ __('Ajouté') }}</span>
                            @else
                                <span>+ {{ __('Ajouter') }}</span>
                            @endif
                        </button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="clk-added-foot">
        <div class="clk-added-total">
            <span id="clkAddedCount">{{ $count }} {{ $count > 1 ? __('articles') : __('article') }}</span>
            <strong id="clkAddedTotal">{{ currency($total) }}</strong>
        </div>
        <a href="{{ route('checkout.index') }}" class="clk-go">{{ __('Commander') }}</a>
        <button type="button" class="clk-go-ghost" data-bs-dismiss="offcanvas">{{ __('Continuer mes achats') }}</button>
    </div>
</div>
