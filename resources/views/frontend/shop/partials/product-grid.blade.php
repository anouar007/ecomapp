{{-- Meta Bridge for Dynamic AJAX Count & State Synchronization --}}
<div id="shopMetaBridge" class="d-none" 
     data-total="{{ $products->total() }}" 
     data-category-title="{{ $activeCategoryTitle ?? ($categories->where('slug', request('category'))->first()->name ?? ($products->total() . ' ' . __('produits'))) }}"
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
    <span class="clk-count">{{ __('Rayons suggérés') }}</span>
    @foreach($matchingCategories as $mCat)
        <a href="{{ route('shop.index', ['category' => $mCat['slug'], 'q' => request('q')]) }}" class="clk-chip">{{ $mCat['name'] }} <span class="text-muted">{{ $mCat['count'] }}</span></a>
    @endforeach
</div>
@endif

<div class="row g-3 home-products-grid clk-grid-row cyber-shop-row" id="shopProductRow">
    @forelse($products as $product)
    <div class="col-6 col-sm-6 col-md-4 col-lg-3 col-xl-3 product-col">
        @include('frontend.partials.product_card_slider', ['product' => $product])
    </div>
    @empty
    <div class="col-12">
        <div class="clk-empty">
            <div class="glyph"><i class="fas fa-magnifying-glass" aria-hidden="true"></i></div>
            <h2>{{ __('Aucun produit ne correspond à vos critères') }}</h2>
            <p>
                @if(request('q'))
                    {{ __('Aucun résultat pour') }} « {{ request('q') }} ». {{ __('Vérifiez l\'orthographe ou essayez une recherche populaire.') }}
                @else
                    {{ __('Élargissez la fourchette de prix ou choisissez un autre rayon.') }}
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
                <button type="button" onclick="if(window.resetAllFilters) { window.resetAllFilters(); }" class="clk-btn secondary">{{ __('Réinitialiser les filtres') }}</button>
                <a href="{{ route('shop.index') }}" class="clk-btn primary">{{ __('Voir tout le catalogue') }}</a>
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
        ? \App\Services\CrossSellService::alsoBought(6, \App\Services\CrossSellService::cartProductIds())
        : collect();
@endphp
@if($railItems->isNotEmpty())
<section class="clk-rail" aria-labelledby="clkRailTitle">
    <div class="clk-rail-head">
        <h2 id="clkRailTitle">{{ __('Les essentiels à ajouter') }}</h2>
        <p>{{ __('Cartes mémoire, micros, sacs et trépieds : ce qui complète un boîtier.') }}</p>
    </div>
    <div class="row g-2 g-md-3 clk-grid-row">
        @foreach($railItems as $railProduct)
            <div class="col-6 col-md-4 col-xl-2 product-col">
                @include('frontend.partials.product_card_slider', ['product' => $railProduct])
            </div>
        @endforeach
    </div>
</section>
@endif
