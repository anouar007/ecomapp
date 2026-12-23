{{-- Meta Bridge for Dynamic AJAX Count & State Synchronization --}}
<div id="shopMetaBridge" class="d-none" 
     data-total="{{ $products->total() }}" 
     data-category-title="{{ $activeCategoryTitle ?? ($categories->where('slug', request('category'))->first()->name ?? ($products->total() . ' ' . __('pièces'))) }}"
     data-category-slug="{{ request('category', '') }}"
     data-brand-slug="{{ request('brand', '') }}"
     data-brand-name="{{ isset($activeBrand) && $activeBrand ? $activeBrand->name : '' }}"
     data-current-page="{{ $products->currentPage() }}"
     data-last-page="{{ $products->lastPage() }}"
     data-has-pages="{{ $products->hasPages() ? '1' : '0' }}">
    <script type="application/json" id="shopMetaBrandsPayload">
        {!! json_encode(($smartBrands ?? collect())->map(function($b) {
            return [
                'id' => $b->id,
                'name' => $b->name,
                'slug' => $b->slug,
                'logo_url' => $b->logo_url,
                'count' => $b->products_count,
            ];
        })->values()) !!}
    </script>
</div>

@if(request('q') && isset($matchingCategories) && $matchingCategories->isNotEmpty())
<div class="shop-matching-categories mb-3 d-flex align-items-center flex-wrap gap-2">
    <span class="clk-count">{{ __('Collections suggérées') }}</span>
    @foreach($matchingCategories as $mCat)
        <a href="{{ route('shop.index', ['category' => $mCat['slug'], 'q' => request('q')]) }}" class="clk-chip">{{ $mCat['name'] }} <span class="text-muted">{{ $mCat['count'] }}</span></a>
    @endforeach
</div>
@endif

<div class="solina-shop-grid" id="shopProductRow">
    @forelse($products as $product)
    <div class="solina-shop-col">
        @include('frontend.partials.product_card_slider', ['product' => $product])
    </div>
    @empty
    <div class="solina-shop-empty-wrap">
        <div class="clk-empty solina-shop-empty">
            <div class="glyph"><i class="fas fa-magnifying-glass" aria-hidden="true"></i></div>
            <h2>{{ __('Aucune pièce ne correspond à votre sélection') }}</h2>
            <p>
                @if(request('q'))
                    {{ __('Aucun résultat pour') }} « {{ request('q') }} ». {{ __('Vérifiez l\'orthographe ou essayez un autre mot-clé.') }}
                @else
                    {{ __('Ajustez votre budget ou explorez une autre collection de la galerie.') }}
                @endif
            </p>
            @php
                $popSearches = $popularSearches ?? \App\Services\ProductSearchService::getPopularSearches();
            @endphp
            @if(!empty($popSearches))
                <div class="clk-chips justify-content-center mb-4">
                    @foreach($popSearches as $popularItem)
                        <a href="{{ route('shop.index', ['q' => $popularItem]) }}" class="clk-chip">{{ $popularItem }}</a>
                    @endforeach
                </div>
            @endif
            <div class="d-flex justify-content-center gap-2 flex-wrap">
                <button type="button" onclick="if(window.resetAllFilters) { window.resetAllFilters(); }" class="solina-btn-outline">{{ __('Réinitialiser les filtres') }}</button>
                <a href="{{ route('shop.index') }}" class="solina-btn-primary">{{ __('Voir toute la collection') }}</a>
            </div>
        </div>
    </div>
    @endforelse
</div>

@if($products->hasPages())
<div class="mt-4 mt-md-5 d-flex justify-content-center shop-pagination">
    {{ $products->links() }}
</div>
@endif

@php
    $railItems = $products->total() > 0
        ? \App\Services\CrossSellService::alsoBought(5, \App\Services\CrossSellService::cartProductIds())
        : collect();
@endphp
@if($railItems->isNotEmpty())
<section class="clk-rail solina-shop-rail" aria-labelledby="clkRailTitle">
    <div class="solina-sec-header-wrap mb-4">
        <span class="solina-sec-kicker">{{ __('Harmonies & Accords') }}</span>
        <div class="solina-sec-head">
            <h2 class="solina-sec-title" id="clkRailTitle" style="font-size: clamp(1.55rem, 2.4vw, 2rem);">{{ __('Pièces complémentaires') }}</h2>
        </div>
        <p class="solina-sec-sub">{{ __('Associez le verre gravé, le laiton doré et le métal argenté pour composer un ensemble harmonieux.') }}</p>
    </div>
    <div class="solina-shop-grid">
        @foreach($railItems as $railProduct)
            <div class="solina-shop-col">
                @include('frontend.partials.product_card_slider', ['product' => $railProduct])
            </div>
        @endforeach
    </div>
</section>
@endif
