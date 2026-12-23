@extends('layouts.frontend')

@php
    $activeCategory = $categories->where('slug', request('category'))->first();
    $pageTitle = $activeCategory
        ? ($activeCategory->name . ' — ' . setting('app_name', 'Solina Gallery'))
        : (request('q') ? 'Résultats pour "' . request('q') . '" — ' . setting('app_name', 'Solina Gallery') : 'Boutique — Objets décoratifs & Art de la table | ' . setting('app_name', 'Solina Gallery'));
    $pageDescription = $activeCategory
        ? ('Découvrez notre collection ' . $activeCategory->name . '. Pièces raffinées et livraison soignée partout au Maroc.')
        : 'Explorez la collection Solina Gallery : cloches en verre gravé, présentoirs, sculptures décoratives en laiton, vases et art de la table. Livraison partout au Maroc et paiement à la livraison.';
    $pageKeywords = $activeCategory
        ? ($activeCategory->name . ', ' . setting('app_name', 'Solina Gallery') . ', décoration intérieur Maroc, ' . $activeCategory->name . ' Casablanca')
        : setting('app_name', 'Solina Gallery') . ', décoration intérieur Maroc, art de la table, cloche verre gravé, présentoir, statuette laiton, Casablanca';
@endphp

@section('meta_title', $pageTitle)
@section('meta_description', $pageDescription)
@section('meta_keywords', $pageKeywords)

@section('json_ld')
<script type="application/ld+json">
[
  {
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "itemListElement": [
      {
        "@type": "ListItem",
        "position": 1,
        "name": "Accueil",
        "item": "{{ url('/') }}"
      },
      {
        "@type": "ListItem",
        "position": 2,
        "name": "Boutique",
        "item": "{{ route('shop.index') }}"
      }
      @if($activeCategory)
      ,{
        "@type": "ListItem",
        "position": 3,
        "name": "{{ addslashes($activeCategory->name) }}",
        "item": "{{ route('shop.index', ['category' => $activeCategory->slug]) }}"
      }
      @endif
    ]
  },
  {
    "@context": "https://schema.org",
    "@type": "ItemList",
    "name": "{{ addslashes($pageTitle) }}",
    "url": "{{ url()->current() }}",
    "numberOfItems": {{ $products->total() }},
    "itemListElement": [
      @foreach($products as $i => $prod)
      {
        "@type": "ListItem",
        "position": {{ $i + 1 }},
        "url": "{{ route('shop.show', $prod->slug ?: $prod->id) }}",
        "name": "{{ addslashes($prod->name) }}"
      }{{ !$loop->last ? ',' : '' }}
      @endforeach
    ]
  }
]
</script>
@endsection

@section('content')

{{-- =============================================
     SHOP HERO STRIP (Solina Gallery Editorial)
     ============================================= --}}
@php
    $activeCatModel = request('category') ? $categories->where('slug', request('category'))->first() : null;
    $shopCatLeads = [
        '' => 'Pièces décoratives, cloches ciselées, sculptures en laiton et art de la table livrés avec soin partout au Maroc.',
        'cloches-et-presentoirs' => 'Cloches en verre gravé, présentoirs à étages et coupes sur pied aux finitions laiton et métal argenté.',
        'art-de-la-table' => 'Porte-couverts ciselés, plateaux miroirs et pièces de service raffinées pour sublimer vos réceptions.',
        'sculptures-et-statuettes' => 'Statuettes décoratives en laiton patiné et silhouettes sculpturales sur socle en bois noble.',
        'vases-et-luminaire' => 'Vases cannelés champagne et bougeoirs architecturaux en pierre de travertin et laiton.',
    ];
@endphp


{{-- =============================================
     MAIN SHOP LAYOUT
     ============================================= --}}
<section class="shop-body">
    <div class="clk-wrap">
        @php
            $catIcons = [
                'cloches-et-presentoirs'   => 'fa-bell-concierge',
                'art-de-la-table'          => 'fa-utensils',
                'sculptures-et-statuettes' => 'fa-chess-knight',
                'vases-et-luminaire'       => 'fa-seedling',
            ];
            $totalActiveProducts = \App\Models\Product::where('status','active')->count();
        @endphp

        <header class="solina-shop-head">
            <h1 class="solina-shop-title" id="categoryTitle">
                        @if(request('q'))
                            {{ __('Résultats pour') }} « {{ request('q') }} »
                        @elseif($activeCatModel)
                            {{ $activeCatModel->name }}
                        @elseif(!empty($activeUse) && isset($uses[$activeUse]))
                            {{ $uses[$activeUse]['label'] }}
                        @else
                            {{ __('Toute la collection') }}
                        @endif
                    </h1>
            <span aria-live="polite"><span class="shop-toolbar-count" id="desktopProductTotalBadge">{{ $products->total() }} {{ $products->total() === 1 ? __('pièce') : __('pièces') }}</span></span>
        </header>

        {{-- ── VISIBLE COLLECTION FILTER PILLS BAR (Desktop & Mobile) ── --}}
        <button type="button" class="d-none" id="mobileCategoryDropdownBtn" aria-hidden="true"></button>
        @php
            // picture of each collection: the one set in the admin, else its newest product
            $newestByCat = \App\Models\Product::where('status', 'active')->whereIn('category_id', $categories->pluck('id'))
                ->latest('id')->get()->unique('category_id')->keyBy('category_id');
            $catThumbs = $categories->mapWithKeys(fn ($c) => [$c->id => $c->image_url ?: ($newestByCat[$c->id]->thumbnail ?? null)]);
            // parents first, each followed by its sub-collections
            $topCats = $categories->filter(fn ($c) => !$c->parent_id || !$categories->contains('id', $c->parent_id));
            $orderedCats = $topCats->flatMap(fn ($c) => collect([$c])->concat($categories->where('parent_id', $c->id)));
        @endphp
                {{-- Search and filters --}}
                <div class="shop-toolbar d-flex align-items-center justify-content-between gap-3">

                    <div class="shop-toolbar-right d-flex align-items-center gap-2.5 flex-grow-1 justify-content-end">
                        <div class="clk-pop solina-cat-pop flex-shrink-0" id="solinaCatPop">
                            <button type="button" class="clk-pop-btn solina-cat-btn {{ request('category') ? 'has-value' : '' }}" id="solinaCatBtn" aria-expanded="false" aria-controls="solinaCatMenu" aria-haspopup="true">
                                <i class="fas fa-layer-group" aria-hidden="true"></i>
                                <span class="solina-cat-btn-label" id="solinaCatLabel">{{ request('category') ? ($categories->firstWhere('slug', request('category'))->name ?? __('Collections')) : __('Toutes les pièces') }}</span>
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </button>
                            <div class="clk-pop-panel solina-cat-menu" id="solinaCatMenu" role="group" aria-label="{{ __('Collections') }}" hidden>
                                @if($categories->count() > 6)
                                <input type="search" class="solina-cat-filter" id="solinaCatFilter" placeholder="{{ __('Rechercher une collection…') }}" aria-label="{{ __('Rechercher une collection') }}" autocomplete="off">
                                @endif
                                <button type="button" class="mobile-cat-pill {{ !request('category') ? 'active' : '' }}" data-slug="" data-name="{{ __('Toute la collection') }}" aria-pressed="{{ !request('category') ? 'true' : 'false' }}">
                    <span class="solina-cat-thumb"><i class="fas fa-border-all" aria-hidden="true"></i></span>
                    <span class="solina-cat-text">
                        <span class="solina-cat-name">{{ __('Toutes les pièces') }}</span>
                        <span class="mobile-cat-badge">{{ $totalActiveProducts }} {{ $totalActiveProducts === 1 ? __('pièce') : __('pièces') }}</span>
                    </span>
                </button>
                @foreach($orderedCats as $cat)
                <button type="button" class="mobile-cat-pill {{ request('category') == $cat->slug ? 'active' : '' }} {{ $cat->products_count < 1 ? 'is-empty' : '' }} {{ $cat->parent_id && $categories->contains('id', $cat->parent_id) ? 'is-child' : '' }}" data-slug="{{ $cat->slug }}" data-name="{{ $cat->name }}" aria-pressed="{{ request('category') == $cat->slug ? 'true' : 'false' }}">
                    <span class="solina-cat-thumb">
                        @if($catThumbs[$cat->id])
                            <img src="{{ $catThumbs[$cat->id] }}" alt="" width="56" height="56">
                        @else
                            <i class="fas {{ $catIcons[$cat->slug] ?? 'fa-gem' }}" aria-hidden="true"></i>
                        @endif
                    </span>
                    <span class="solina-cat-text">
                        <span class="solina-cat-name">{{ $cat->name }}</span>
                        <span class="mobile-cat-badge">{{ $cat->products_count }} {{ $cat->products_count === 1 ? __('pièce') : __('pièces') }}</span>
                    </span>
                </button>
                @endforeach
                            </div>
                        </div>

                        {{-- Search in Top Bar --}}
                        <form id="searchForm" class="shop-toolbar-search flex-grow-1">
                            <div class="shop-search-wrap position-relative">
                                <i class="fas fa-search shop-search-icon-inline" aria-hidden="true"></i>
                                <input type="text" name="q" class="shop-search-input w-100" enterkeyhint="search"
                                       aria-label="{{ __('Rechercher') }}"
                                       placeholder="{{ __('Rechercher une pièce…') }}" value="{{ request('q') }}" autocomplete="off">
                                <div class="solina-search-tools">
                                    <button type="button" class="solina-search-clear" id="shopSearchClear" aria-label="{{ __('Effacer') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                                    <kbd class="solina-search-key" aria-hidden="true">/</kbd>
                                    <button type="submit" class="shop-search-btn" aria-label="{{ __('Lancer la recherche') }}" title="{{ __('Rechercher') }}">
                                        <i class="fas {{ app()->getLocale() === 'ar' ? 'fa-arrow-left' : 'fa-arrow-right' }}"></i>
                                    </button>
                                </div>
                                <div class="wina-search-suggest clk-shop-suggest d-none" id="shopSearchSuggest">
                                    <div id="shopSearchLiveResults" class="clk-live-results"></div>
                                </div>
                            </div>
                        </form>

                        {{-- Brand Dropdown in Toolbar --}}
                        @php
                            $toolbarBrands = $smartBrands ?? collect();
                            $activeBrandName = isset($activeBrand) && $activeBrand ? $activeBrand->name : '';
                        @endphp
                        <div class="shop-toolbar-brand position-relative flex-shrink-0" id="toolbarBrandDropdownContainer" style="{{ ($toolbarBrands->count() < 2 && !request('brand')) ? 'display: none;' : '' }}">
                            <div class="dropdown">
                                <button class="shop-brand-dropdown-btn d-flex align-items-center gap-2 border bg-white rounded-3 px-3 py-1.5 shadow-none {{ $activeBrandName ? 'has-brand' : '' }}" 
                                        type="button" 
                                        id="toolbarBrandDropdownBtn" 
                                        data-bs-toggle="dropdown" 
                                        data-bs-auto-close="outside"
                                        aria-expanded="false" 
                                        style="height: 38px; cursor: pointer; border-color: #e5e7eb !important; transition: all 0.2s ease;">
                                    <i class="fas fa-tags solina-gold-icon" style="font-size: 0.85rem;"></i>
                                    <span class="fw-semibold text-dark text-truncate" id="toolbarBrandLabel" style="max-width: 130px; font-size: 0.84rem;">
                                        {{ $activeBrandName ? $activeBrandName : __('Marque') }}
                                    </span>
                                    <span class="badge rounded-pill bg-light text-muted border font-monospace px-1.5 py-0.5 {{ $activeBrandName ? 'd-none' : '' }}" id="toolbarBrandCountBadge" title="{{ __('Marques disponibles') }}" style="font-size: 0.7rem;">
                                        {{ $toolbarBrands->count() }}
                                    </span>
                                    <i class="fas fa-chevron-down text-muted ms-0.5" style="font-size: 0.65rem;"></i>
                                </button>

                                <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-2.5 mt-2" 
                                     aria-labelledby="toolbarBrandDropdownBtn" 
                                     id="toolbarBrandDropdownMenu"
                                     style="min-width: 260px; max-width: 300px; z-index: 1050;">
                                    
                                    {{-- Header inside dropdown --}}
                                    <div class="d-flex align-items-center justify-content-between px-2 py-1 mb-2 border-bottom">
                                        <span class="fw-bold text-dark text-uppercase fs-xs" style="letter-spacing: 0.5px; font-size: 0.75rem;">
                                            <i class="fas fa-tags solina-gold-icon me-1"></i>{{ __('Marques') }}
                                        </span>
                                        <button type="button" class="btn btn-link btn-sm text-decoration-none solina-gold-icon p-0 shop-brand-link" 
                                                id="toolbarBrandResetLink" 
                                                data-slug="" 
                                                data-name="{{ __('Toutes les marques') }}" 
                                                style="font-size: 0.75rem; {{ !request('brand') ? 'display: none;' : '' }}">
                                            <i class="fas fa-times me-0.5"></i>{{ __('Effacer') }}
                                        </button>
                                    </div>

                                    {{-- Live Search box if more than 5 brands --}}
                                    <!--div class="cat-pro-search-box mb-2 px-1 d-none" id="toolbarBrandSearchBox" style="{{ $toolbarBrands->count() <= 5 ? 'display: none;' : '' }}">
                                        <div class="position-relative">
                                            <i class="fas fa-search position-absolute text-muted" style="left: 10px; top: 50%; transform: translateY(-50%); font-size: 0.75rem; pointer-events: none;"></i>
                                            <input type="text" 
                                                   class="form-control form-control-sm border rounded-pill" 
                                                   id="toolbarBrandSearchInput" 
                                                   placeholder="{{ __('Filtrer les marques...') }}" 
                                                   autocomplete="off" 
                                                   style="padding-left: 28px; font-size: 0.8rem;">
                                        </div>
                                    </div-->

                                    {{-- Brand Items Scrollable List --}}
                                    <div class="toolbar-brand-list-wrap" id="toolbarBrandListWrap" style="max-height: 250px; overflow-y: auto;">
                                        {{-- Option: Toutes les marques --}}
                                        <button type="button" class="dropdown-item rounded-3 py-1.5 px-2.5 d-flex align-items-center justify-content-between shop-brand-link mb-1 {{ !request('brand') ? 'active' : '' }}" 
                                                data-slug="" 
                                                data-name="{{ __('Toutes les marques') }}">
                                            <span class="d-flex align-items-center gap-2">
                                                <span class="cat-slot-box" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center; background: #f3f4f6; border-radius: 6px;">
                                                    <i class="fas fa-th-large text-muted" style="font-size: 0.75rem;"></i>
                                                </span>
                                                <span class="fw-medium" style="font-size: 0.84rem;">{{ __('Toutes les marques') }}</span>
                                            </span>
                                        </button>

                                        {{-- Individual Brands --}}
                                        <div id="toolbarBrandItemsContainer">
                                            @foreach($toolbarBrands as $b)
                                            <button type="button" class="dropdown-item rounded-3 py-1.5 px-2.5 d-flex align-items-center justify-content-between shop-brand-link mb-0.5 {{ request('brand') == $b->slug ? 'active' : '' }}" 
                                                    data-slug="{{ $b->slug }}" 
                                                    data-name="{{ $b->name }}">
                                                <span class="d-flex align-items-center gap-2 text-truncate me-2">
                                                    <span class="cat-slot-box" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center; background: #f3f4f6; border-radius: 6px; flex-shrink: 0;">
                                                        @if($b->logo)
                                                            <img src="{{ $b->logo_url }}" alt="{{ $b->name }}" width="18" height="18" class="cat-slot-media" style="object-fit: contain;" loading="lazy" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='inline-flex';">
                                                            <i class="fas fa-tag text-muted" style="display: none; font-size: 0.75rem;"></i>
                                                        @else
                                                            <i class="fas fa-tag text-muted" style="font-size: 0.75rem;"></i>
                                                        @endif
                                                    </span>
                                                    <span class="fw-medium text-truncate" style="font-size: 0.84rem;">{{ $b->name }}</span>
                                                </span>
                                                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                    <span class="badge cat-mega-count rounded-pill" style="font-size: 0.7rem;">{{ $b->products_count }}</span>
                                                </div>
                                            </button>
                                            @endforeach
                                        </div>

                                        <div class="text-center py-2 text-muted small" id="toolbarBrandNoResults" style="display: none; font-size: 0.78rem;">
                                            <i class="fas fa-search me-1 opacity-50"></i>{{ __('Aucune marque trouvée') }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Budget popover (desktop) --}}
                        <div class="clk-pop flex-shrink-0" id="clkBudgetPop">
                            <button type="button" class="clk-pop-btn {{ (request('min_price') || request('max_price')) ? 'has-value' : '' }}" id="clkBudgetBtn" aria-expanded="false" aria-controls="clkBudgetPanel">
                                <i class="fas fa-coins" aria-hidden="true"></i>
                                <span>{{ __('Budget') }}</span>
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </button>
                            <div class="clk-pop-panel" id="clkBudgetPanel" hidden>
                                @include('frontend.shop.partials.sidebar-content', ['only' => 'budget'])
                            </div>
                        </div>

                        {{-- Sort Dropdown in Toolbar --}}
                        <div class="shop-toolbar-sort d-flex align-items-center gap-2 flex-shrink-0">
                            <label class="shop-sort-label visually-hidden" for="sortSelect">{{ __('Trier par') }}</label>
                            <select class="shop-sort-select" id="sortSelect">
                                <option value="newest"  {{ request('sort') == 'newest'     ? 'selected' : '' }}>{{ __('Nouveautés') }}</option>
                                <option value="price_asc"  {{ request('sort') == 'price_asc'  ? 'selected' : '' }}>{{ __('Prix : Croissant') }}</option>
                                <option value="price_desc" {{ request('sort') == 'price_desc' ? 'selected' : '' }}>{{ __('Prix : Décroissant') }}</option>
                            </select>
                        </div>
                    </div>
                </div>

        {{-- ── MOBILE STICKY CONTROL TOOLBAR (Filters, Brands Dropdown, Sort) ── --}}
        @php
            $toolbarBrands = $smartBrands ?? collect();
            $activeBrandName = isset($activeBrand) && $activeBrand ? $activeBrand->name : '';
        @endphp
        <div class="shop-mobile-toolbar d-lg-none">
            <div class="shop-mobile-toolbar-row d-flex">
                {{-- 1. Filter trigger button --}}
                <button type="button" class="btn-mobile-tool m-auto" data-bs-toggle="offcanvas" data-bs-target="#shopFilterSheet" id="mobileFilterTrigger">
                    <i class="fas fa-sliders-h solina-gold-icon flex-shrink-0"></i>
                    <span class="text-truncate">{{ __('Filtres') }}</span>
                    <span class="badge rounded-pill solina-badge-gold d-none ms-0.5" id="mobileFilterBadge">0</span>
                </button>

                {{-- 2. Brand Dropdown --}}
                <div class="dropdown m-auto" id="mobileBrandDropdownContainer" style="{{ ($toolbarBrands->count() < 2 && !request('brand')) ? 'display: none;' : '' }}">
                    <button class="btn-mobile-tool justify-content-between {{ $activeBrandName ? 'has-brand' : '' }}" 
                            type="button" 
                            id="mobileBrandDropdownBtn" 
                            data-bs-toggle="dropdown" 
                            data-bs-display="static"
                            data-bs-auto-close="outside"
                            aria-expanded="false">
                        <span class="d-flex align-items-center gap-1.5 text-truncate">
                            <i class="fas fa-tags solina-gold-icon flex-shrink-0" style="font-size: 0.8rem;"></i>
                            <span class="text-truncate" id="mobileBrandLabel">{{ $activeBrandName ? $activeBrandName : __('Marque') }}</span>
                        </span>
                        <i class="fas fa-chevron-down opacity-50 ms-0.5 flex-shrink-0" style="font-size: 0.6rem;"></i>
                    </button>
                    <div class="dropdown-menu shadow-lg border-0" 
                         aria-labelledby="mobileBrandDropdownBtn" 
                         id="mobileBrandDropdownMenu">
                        {{-- Header with title, count, reset & close --}}
                        <div class="d-flex align-items-center justify-content-between px-2 py-2 mb-2 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-bold text-dark text-uppercase d-flex align-items-center gap-1.5" style="letter-spacing: 0.5px; font-size: 0.8rem;">
                                    <i class="fas fa-tags solina-gold-icon"></i>{{ __('Marques') }}
                                </span>
                                <span class="badge rounded-pill bg-light text-muted border px-2 py-0.5" id="mobileBrandCountBadge" style="font-size: 0.68rem; font-weight: 600;">
                                    {{ $toolbarBrands->count() }} {{ __('marques') }}
                                </span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-link btn-sm text-decoration-none solina-gold-icon p-0 shop-brand-link" 
                                        id="mobileBrandResetLink" 
                                        data-slug="" 
                                        data-name="{{ __('Toutes les marques') }}" 
                                        style="font-size: 0.74rem; font-weight: 600; {{ !request('brand') ? 'display: none;' : '' }}">
                                    <i class="fas fa-undo-alt me-1"></i>{{ __('Effacer') }}
                                </button>
                                <button type="button" class="btn btn-sm btn-light rounded-circle p-0 d-flex align-items-center justify-content-center" 
                                        id="mobileBrandCloseBtn" 
                                        style="width: 28px; height: 28px; border: 1px solid rgba(0,0,0,0.06);" 
                                        aria-label="{{ __('Fermer') }}">
                                    <i class="fas fa-times text-muted" style="font-size: 0.75rem;"></i>
                                </button>
                            </div>
                        </div>

                        

                        {{-- Scrollable List of Brands --}}
                        <div class="mobile-brand-list-wrap" id="mobileBrandListWrap">
                            {{-- Option: Toutes les marques --}}
                            <button type="button" class="dropdown-item rounded-3 py-2 px-2.5 d-flex align-items-center justify-content-between shop-brand-link mb-1 {{ !request('brand') ? 'active' : '' }}" 
                                    data-slug="" 
                                    data-name="{{ __('Toutes les marques') }}"
                                    id="mobileBrandItemAll">
                                <span class="d-flex align-items-center gap-2.5 text-truncate me-2">
                                    <span class="cat-slot-box" style="width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; background: #f2f2ef; border-radius: 8px; flex-shrink: 0;">
                                        <i class="fas fa-th-large text-muted" style="font-size: 0.75rem;"></i>
                                    </span>
                                    <span class="fw-medium text-truncate" style="font-size: 0.86rem;">{{ __('Toutes les marques') }}</span>
                                </span>
                            </button>

                            {{-- Individual Brands --}}
                            <div id="mobileBrandItemsContainer">
                                @foreach($toolbarBrands as $b)
                                <button type="button" class="dropdown-item rounded-3 py-2 px-2.5 d-flex align-items-center justify-content-between shop-brand-link mb-1 {{ request('brand') == $b->slug ? 'active' : '' }}" 
                                        data-slug="{{ $b->slug }}" 
                                        data-name="{{ $b->name }}">
                                    <span class="d-flex align-items-center gap-2.5 text-truncate me-2">
                                        <span class="cat-slot-box" style="width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; background: #ffffff; border: 1px solid #f2f2ef; border-radius: 8px; flex-shrink: 0; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                                            @if($b->logo)
                                                <img src="{{ $b->logo_url }}" alt="{{ $b->name }}" width="20" height="20" class="cat-slot-media" style="object-fit: contain; max-height: 20px; max-width: 24px;" loading="lazy" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='inline-flex';">
                                                <i class="fas fa-tag text-muted" style="display: none; font-size: 0.75rem;"></i>
                                            @else
                                                <i class="fas fa-tag text-muted" style="font-size: 0.75rem;"></i>
                                            @endif
                                        </span>
                                        <span class="fw-medium text-truncate brand-item-name" style="font-size: 0.86rem;">{{ $b->name }}</span>
                                    </span>
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        <span class="badge rounded-pill brand-count-badge" style="font-size: 0.7rem; font-weight: 600; padding: 3px 8px; background: #f2f2ef; color: #6d6d6d;">{{ $b->products_count }}</span>
                                    </div>
                                </button>
                                @endforeach
                            </div>

                            <div class="text-center py-3 text-muted small" id="mobileBrandNoResults" style="display: none; font-size: 0.8rem;">
                                <i class="fas fa-search me-1.5 opacity-50"></i>{{ __('Aucune marque trouvée') }}
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 3. Sort Dropdown --}}
                <div class="dropdown m-auto">
                    <button class="btn-mobile-tool justify-content-between" type="button" id="mobileSortDropdownBtn" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="d-flex align-items-center gap-1 text-truncate">
                            <i class="fas fa-sort-amount-down text-muted flex-shrink-0" style="font-size: 0.8rem;"></i>
                            <span class="text-truncate" id="mobileSortLabel">{{ __('Nouveautés') }}</span>
                        </span>
                        <i class="fas fa-chevron-down opacity-50 ms-0.5 flex-shrink-0" style="font-size: 0.6rem;"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-2" aria-labelledby="mobileSortDropdownBtn" style="min-width: 190px; z-index: 1095;">
                        <li><button class="dropdown-item rounded-3 py-2 mobile-sort-item {{ request('sort') == 'newest' || !request('sort') ? 'active' : '' }}" type="button" data-sort="newest"><i class="fas fa-clock me-2"></i>{{ __('Nouveautés') }}</button></li>
                        <li><button class="dropdown-item rounded-3 py-2 mobile-sort-item {{ request('sort') == 'price_asc' ? 'active' : '' }}" type="button" data-sort="price_asc"><i class="fas fa-arrow-up-1-9 me-2"></i>{{ __('Prix : Croissant') }}</button></li>
                        <li><button class="dropdown-item rounded-3 py-2 mobile-sort-item {{ request('sort') == 'price_desc' ? 'active' : '' }}" type="button" data-sort="price_desc"><i class="fas fa-arrow-down-9-1 me-2"></i>{{ __('Prix : Décroissant') }}</button></li>
                    </ul>
                </div>

            </div>

            {{-- Removable Filter Chips (Left) & Result Count + Clear All (Right) --}}
            <div class="mobile-active-strip d-flex align-items-center justify-content-between gap-2 pt-2">
                <div class="mobile-chips-scroll" id="mobileActiveChipsContainer"></div>
                <div class="d-flex align-items-center gap-2 ms-auto flex-shrink-0">
                    <div class="mobile-results-count text-muted text-nowrap">
                        <span id="mobileProductTotal" class="fw-bold text-dark">{{ $products->total() }}</span> {{ __('pièces') }}
                    </div>
                    <span class="mobile-chip-clear d-none" id="mobileClearAllBtn" onclick="resetAllFilters()">{{ __('Effacer tout') }}</span>
                </div>
            </div>
        </div>

        {{-- Mobile Brand Backdrop Overlay --}}
        <div id="mobileBrandBackdrop" class="mobile-brand-backdrop d-none"></div>

        <div class="row gx-0 gx-lg-3 gx-xl-4 gy-3 gy-lg-4 align-items-start">

            {{-- ── PRODUCT GRID ── --}}
            <div class="col-12 shop-main-col">
                {{-- Active Filters (Desktop) --}}
                <div class="shop-active-filters mb-4 d-none d-lg-flex {{ (request('q') || request('category') || request('brand') || request('min_price') || request('max_price')) ? '' : 'd-none' }}" id="desktopActiveFilters">
                    <span class="shop-active-label">{{ __('Filtres actifs :') }}</span>
                    <span id="desktopActiveFilterChips">
                        @if(request('q'))
                            <span class="shop-filter-tag cursor-pointer" onclick="removeFilter('q')">{{ __('Recherche :') }} « {{ request('q') }} » <i class="fas fa-times ms-1 small"></i></span>
                        @endif
                        @if(request('category'))
                            <span class="shop-filter-tag cursor-pointer" onclick="removeFilter('category')">{{ __('Collection :') }} {{ $categories->where('slug', request('category'))->first()->name ?? request('category') }} <i class="fas fa-times ms-1 small"></i></span>
                        @endif
                        @if(request('brand'))
                            <span class="shop-filter-tag cursor-pointer" onclick="removeFilter('brand')">{{ __('Maison :') }} {{ $activeBrand->name ?? request('brand') }} <i class="fas fa-times ms-1 small"></i></span>
                        @endif
                        @if(request('min_price') || request('max_price'))
                            <span class="shop-filter-tag cursor-pointer" onclick="removeFilter('price')">{{ __('Budget :') }} {{ request('min_price', '0') }} — {{ request('max_price', '∞') }} dh <i class="fas fa-times ms-1 small"></i></span>
                        @endif
                    </span>
                    <a href="#" class="shop-clear-link" id="desktopResetFiltersBtn">
                        <i class="fas fa-times me-1"></i>{{ __('Effacer tout') }}
                    </a>
                </div>

                {{-- Skeleton Loader Grid (Shimmer during AJAX) --}}
                <div id="shopSkeletonGrid" class="solina-shop-grid d-none mb-4" aria-hidden="true">
                    @for($s = 0; $s < 10; $s++)
                    <div class="solina-shop-col">
                        <div class="shop-skeleton-card">
                            <div class="shop-skeleton-img"></div>
                            <div class="shop-skeleton-body">
                                <div class="shop-skeleton-line short"></div>
                                <div class="shop-skeleton-line full"></div>
                                <div class="shop-skeleton-line medium"></div>
                                <div class="shop-skeleton-line price"></div>
                            </div>
                        </div>
                    </div>
                    @endfor
                </div>

                {{-- Product Grid (AJAX-swapped partial) --}}
                <div id="productGridContainer">
                    @include('frontend.shop.partials.product-grid')
                </div>

                {{-- Fallback Loader Spinner --}}
                <div id="loader" class="d-none text-center py-5">
                    <div class="shop-loader-spinner"></div>
                </div>
            </div>
        </div>
    </div>
</section>

@include('frontend.partials.trust_strip')

{{-- ── MOBILE DEDICATED BOTTOM SHEET FILTER DRAWER ── --}}
<div class="offcanvas offcanvas-bottom shop-bottom-sheet d-lg-none" tabindex="-1" id="shopFilterSheet" aria-labelledby="shopFilterSheetLabel">
    <div class="sheet-drag-handle"></div>
    <div class="offcanvas-header border-bottom py-2.5 px-3 px-sm-4">
        <div class="d-flex align-items-center gap-2.5">
            <span class="sheet-header-icon-box">
                <i class="fas fa-sliders-h"></i>
            </span>
            <div>
                <div class="offcanvas-title h5 fw-bold mb-0" id="shopFilterSheetLabel" style="font-size: 1.15rem; font-family: var(--solina-serif);">{{ __('Filtres & Collections') }}</div>
                <div class="sheet-header-sub text-muted" id="sheetActiveFiltersSub">{{ __('Affinez par collection ou budget') }}</div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn-sheet-reset" id="sheetResetBtn" title="{{ __('Réinitialiser les filtres') }}">
                <i class="fas fa-undo-alt me-1"></i><span>{{ __('Réinitialiser') }}</span>
            </button>
            <button type="button" class="btn-sheet-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Fermer') }}">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
    <div class="offcanvas-body px-3 py-3 px-sm-4">
        {{-- Section 1: Search inside shop --}}
        <div class="filter-section">
            <label class="filter-section-title mb-2">
                <span class="filter-title-icon"><i class="fas fa-search"></i></span>
                <span>{{ __('Rechercher par mot-clé') }}</span>
            </label>
            <div class="sheet-input-wrap">
                <i class="fas fa-search sheet-input-icon"></i>
                <input type="text" class="sheet-form-control" id="sheetSearchInput" placeholder="{{ __('Rechercher une pièce, cloche, statuette, vase...') }}" value="{{ request('q') }}" autocomplete="off">
                <button type="button" class="sheet-input-clear {{ request('q') ? '' : 'd-none' }}" id="sheetSearchClearBtn" aria-label="{{ __('Effacer') }}">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>
        </div>

        {{-- Section 1b: Collections --}}
        <div class="filter-section mb-3">
            <label class="filter-section-title mb-2">
                <span class="filter-title-icon"><i class="fas fa-layer-group solina-gold-icon"></i></span>
                <span>{{ __('Collections') }}</span>
            </label>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="mobile-cat-pill {{ !request('category') ? 'active' : '' }}" data-slug="" data-name="{{ __('Toute la collection') }}">
                    <span>{{ __('Toutes') }}</span>
                    <span class="mobile-cat-badge">{{ $totalActiveProducts }}</span>
                </button>
                @foreach($categories as $cat)
                <button type="button" class="mobile-cat-pill {{ request('category') == $cat->slug ? 'active' : '' }}" data-slug="{{ $cat->slug }}" data-name="{{ $cat->name }}">
                    <span>{{ $cat->name }}</span>
                    <span class="mobile-cat-badge">{{ $cat->products_count }}</span>
                </button>
                @endforeach
            </div>
        </div>

        {{-- Section 2: Budget (dh) --}}
        <div class="filter-section">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <label class="filter-section-title mb-0">
                    <span class="filter-title-icon"><i class="fas fa-coins solina-gold-icon"></i></span>
                    <span>{{ __('Budget (dh)') }}</span>
                </label>
                <button type="button" class="sheet-clear-text-btn {{ (request('min_price') || request('max_price')) ? '' : 'd-none' }}" id="sheetPriceResetBtn">
                    <i class="fas fa-undo-alt me-1"></i>{{ __('Effacer le prix') }}
                </button>
            </div>
            <div class="shop-price-inputs-row mb-2">
                <div class="shop-price-col">
                    <div class="price-field-micro-label">{{ __('Minimum') }}</div>
                    <label for="sheetMinPrice" class="price-input-box mb-0">
                        <input type="number" class="price-number-input shop-price-input" id="sheetMinPrice" placeholder="0" value="{{ request('min_price') }}" min="0" max="3000" step="25" inputmode="numeric">
                    </label>
                </div>
                <div class="price-range-arrow">
                    <i class="fas fa-arrow-right"></i>
                </div>
                <div class="shop-price-col">
                    <div class="price-field-micro-label">{{ __('Maximum') }}</div>
                    <label for="sheetMaxPrice" class="price-input-box mb-0">
                        <input type="number" class="price-number-input shop-price-input" id="sheetMaxPrice" placeholder="Max" value="{{ request('max_price') }}" min="0" max="3000" step="25" inputmode="numeric">
                    </label>
                </div>
            </div>
            <div class="sidebar-budget-grid">
                <button type="button" class="sheet-budget-chip sidebar-budget-chip" data-min="0" data-max="400">&lt; 400 dh</button>
                <button type="button" class="sheet-budget-chip sidebar-budget-chip" data-min="400" data-max="700">400 – 700 dh</button>
                <button type="button" class="sheet-budget-chip sidebar-budget-chip" data-min="700" data-max="1000">700 – 1 000 dh</button>
                <button type="button" class="sheet-budget-chip sidebar-budget-chip" data-min="1000" data-max="">+ 1 000 dh</button>
            </div>
        </div>

        {{-- Section 4: Marques (Smart Brand Filter) --}}
        @php
            $sheetBrands = $smartBrands ?? collect();
            $activeBrandSlug = request('brand') ?? ($brandSlug ?? '');
        @endphp
        <div class="filter-section mt-3" id="sheetBrandFilterSection" style="{{ ($sheetBrands->count() < 2 && !request('brand')) ? 'display: none;' : '' }}">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <label class="filter-section-title mb-0">
                    <span class="filter-title-icon"><i class="fas fa-tags"></i></span>
                    <span>{{ __('Marques') }}</span>
                </label>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="sheet-clear-text-btn {{ $activeBrandSlug ? '' : 'd-none' }}" id="sheetBrandResetBtn">
                        <i class="fas fa-undo-alt me-1"></i>{{ __('Effacer') }}
                    </button>
                    <span class="sheet-section-badge" id="sheetBrandCountBadge">{{ $sheetBrands->count() }} {{ __('marques') }}</span>
                </div>
            </div>

            {{-- Live Search for Brands in Sheet --}}
            <div class="sheet-cat-search-box mb-2" id="sheetBrandSearchBox" style="{{ $sheetBrands->count() <= 6 ? 'display: none;' : '' }}">
                <i class="fas fa-search sheet-cat-search-icon"></i>
                <input type="text" class="sheet-cat-search-input" id="sheetBrandSearchInput" placeholder="{{ __('Filtrer les marques...') }}" autocomplete="off">
            </div>

            <div class="sheet-cat-scroll-box" id="sheetBrandScrollBox">
                <div class="sheet-cat-grid" id="sheetBrandChips">
                    @foreach($sheetBrands as $b)
                    <button type="button" class="sheet-cat-card sheet-brand-chip {{ $activeBrandSlug == $b->slug ? 'active' : '' }}" data-slug="{{ $b->slug }}" data-name="{{ $b->name }}">
                        <span class="sheet-cat-card-icon" style="width: 28px; height: 28px;">
                            @if($b->logo)
                                <img src="{{ $b->logo_url }}" alt="{{ $b->name }}" width="22" height="22" class="sheet-cat-card-img" style="object-fit: contain;" loading="lazy" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='inline-flex';">
                                <i class="fas fa-tag" style="display: none; font-size: 0.85rem;"></i>
                            @else
                                <i class="fas fa-tag" style="font-size: 0.85rem;"></i>
                            @endif
                        </span>
                        <span class="sheet-cat-card-name">{{ $b->name }}</span>
                        <span class="sheet-chip-count sheet-cat-card-count">{{ $b->products_count }}</span>
                    </button>
                    @endforeach
                </div>
                <div class="sheet-cat-no-results text-center py-2 text-muted small d-none" id="sheetBrandNoResults">
                    <i class="fas fa-info-circle me-1"></i>{{ __('Aucune marque correspondante') }}
                </div>
            </div>
        </div>
    </div>
    <div class="offcanvas-footer p-2.5 px-sm-4 bg-white border-top">
        <button class="btn w-100 py-2.5 fw-bold shadow-sm d-flex align-items-center justify-content-between px-3.5 sheet-apply-btn solina-sheet-apply-btn" id="sheetApplyBtn">
            <span class="d-flex align-items-center gap-2">
                <i class="fas fa-check-circle fs-6"></i>
                <span>{{ __('Appliquer les filtres') }}</span>
            </span>
            <span class="badge rounded-pill font-monospace px-2.5 py-1 solina-sheet-count-badge" id="sheetApplyCountBadge">
                {{ $products->total() }} {{ $products->total() === 1 ? __('pièce') : __('pièces') }}
            </span>
        </button>
    </div>
</div>

@endsection

@push('theme_styles')
<link rel="stylesheet" href="{{ asset('css/solina-shop.css') }}?v={{ filemtime(public_path('css/solina-shop.css')) }}">
@endpush

@push('scripts')
<script>
// Shop State Manager
const shopState = {
    category: "{{ request('category', '') }}",
    use: "{{ $activeUse ?? '' }}",
    in_stock: {{ request()->boolean('in_stock') ? 'true' : 'false' }},
    brand: "{{ request('brand', '') }}",
    sort: "{{ request('sort', 'newest') }}",
    q: "{{ request('q', '') }}",
    min_price: "{{ request('min_price', '') }}",
    max_price: "{{ request('max_price', '') }}",
    viewMode: 'grid'
};

// Brand Names Map
let brandNamesMap = {
    @if(isset($smartBrands))
        @foreach($smartBrands as $b)
            @json($b->slug): @json($b->name),
        @endforeach
    @endif
    @if(isset($activeBrand) && $activeBrand)
        '{{ $activeBrand->slug }}': '{{ addslashes($activeBrand->name) }}',
    @endif
};

// Category Titles Map
const categoryNamesMap = {
    '': @json(__('Toute la collection')),
    @foreach($categories as $cat)
        @json($cat->slug): @json($cat->name),
    @endforeach
};

// Category Counts Map
const categoryCountsMap = {
    '': '{{ \App\Models\Product::where('status','active')->count() }}',
    @foreach($categories as $cat)
        '{{ $cat->slug }}': '{{ $cat->products_count }}',
    @endforeach
};

// Category Images Map
const categoryImagesMap = {
    '': '',
    @foreach($categories as $cat)
        @php
            $cImg = !empty($cat->image) && file_exists(public_path($cat->image)) ? asset($cat->image) : '';
        @endphp
        '{{ $cat->slug }}': '{{ $cImg }}',
    @endforeach
};

// Category Icons Map
const categoryIconsMap = {
    '': 'fa-layer-group',
    @foreach($categories as $cat)
        '{{ $cat->slug }}': '{{ $catIcons[$cat->slug] ?? 'fa-tag' }}',
    @endforeach
};

// Sort Labels Map
const sortLabelsMap = {
    'newest': '{{ __('Nouveautés') }}',
    'price_asc': '{{ __('Prix : Croissant') }}',
    'price_desc': '{{ __('Prix : Décroissant') }}'
};

function getParams() {
    const p = new URLSearchParams();
    if (shopState.category) p.append('category', shopState.category);
    else if (shopState.use) p.append('use', shopState.use);
    if (shopState.in_stock) p.append('in_stock', '1');
    if (shopState.brand) p.append('brand', shopState.brand);
    if (shopState.sort && shopState.sort !== 'newest') p.append('sort', shopState.sort);
    if (shopState.q) p.append('q', shopState.q);
    if (shopState.min_price) p.append('min_price', shopState.min_price);
    if (shopState.max_price) p.append('max_price', shopState.max_price);
    return p;
}

function parseUrlIntoState() {
    const p = new URLSearchParams(window.location.search);
    shopState.category = p.get('category') || '';
    shopState.use = p.get('use') || '';
    shopState.in_stock = p.get('in_stock') === '1';
    shopState.brand = p.get('brand') || '';
    shopState.sort = p.get('sort') || 'newest';
    shopState.q = p.get('q') || '';
    shopState.min_price = p.get('min_price') || '';
    shopState.max_price = p.get('max_price') || '';
}

function updateUIState() {
    if (window.clkSyncBudgetBtn) window.clkSyncBudgetBtn();
    document.querySelectorAll('.js-stock-switch').forEach(sw => { sw.checked = !!shopState.in_stock; });
    // 1. Category scroller pills & sheet chips
    document.querySelectorAll('.mobile-cat-pill, .sheet-cat-chip, .shop-cat-link').forEach(el => {
        const slug = el.getAttribute('data-slug');
        if (slug === shopState.category) {
            el.classList.add('active');
        } else {
            el.classList.remove('active');
        }
    });

    const catLabel = document.getElementById('solinaCatLabel');
    document.querySelectorAll('.solina-cat-menu .mobile-cat-pill').forEach(el => {
        const on = el.classList.contains('active');
        el.setAttribute('aria-pressed', on ? 'true' : 'false');
        if (on && catLabel) catLabel.textContent = el.getAttribute('data-slug') ? el.getAttribute('data-name') : '{{ __('Toutes les pièces') }}';
    });
    const catBtnEl = document.getElementById('solinaCatBtn');
    if (catBtnEl) catBtnEl.classList.toggle('has-value', !!shopState.category);

    // 1b. Update active category labels & avatars across all dropdowns
    const useLabels = @json(collect($uses ?? [])->map(fn ($u) => $u['label']));
    const activeBrandTitle = shopState.brand ? (brandNamesMap[shopState.brand] || '') : '';
    const baseName = (!shopState.category && shopState.use && useLabels[shopState.use])
        || categoryNamesMap[shopState.category]
        || '{{ __('Toute la collection') }}';
    const activeName = shopState.category
        ? (activeBrandTitle ? baseName + ' ' + activeBrandTitle : baseName)
        : (activeBrandTitle || (shopState.q ? '« ' + shopState.q + ' »' : baseName));
    const activeCount = categoryCountsMap[shopState.category] || categoryCountsMap[''];
    const imgUrl = categoryImagesMap[shopState.category] || '';
    const iconClass = categoryIconsMap[shopState.category] || 'fa-layer-group';

    function setSlotMedia(el, img, icon, extraClass = '') {
        if (!el) return;
        if (img) {
            el.innerHTML = `<img src="${img}" alt="" width="30" height="30" class="cat-slot-media" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';"><i class="fas ${icon} cat-slot-icon ${extraClass}" style="display: none;"></i>`;
        } else {
            el.innerHTML = `<i class="fas ${icon} cat-slot-icon ${extraClass}"></i>`;
        }
    }

    // Sidebar
    const sidebarLabel = document.getElementById('sidebarCatDropdownLabel');
    if (sidebarLabel) sidebarLabel.textContent = baseName;
    const sidebarCountBadge = document.getElementById('sidebarCatCountBadge');
    if (sidebarCountBadge) sidebarCountBadge.textContent = activeCount;
    setSlotMedia(document.getElementById('sidebarCatAvatar'), imgUrl, iconClass);
    const sidebarCatReset = document.getElementById('sidebarCatResetBtn');
    if (sidebarCatReset) sidebarCatReset.style.display = shopState.category ? 'inline-flex' : 'none';
    const sidebarPriceReset = document.getElementById('sidebarPriceResetBtn');
    if (sidebarPriceReset) sidebarPriceReset.style.display = (shopState.min_price || shopState.max_price) ? 'inline-flex' : 'none';

    // Mobile Card
    const mobileLabel = document.getElementById('mobileCatLabel');
    if (mobileLabel) mobileLabel.textContent = baseName;
    const mobileCountBadge = document.getElementById('mobileCatCountBadge');
    if (mobileCountBadge) mobileCountBadge.textContent = activeCount;
    setSlotMedia(document.getElementById('mobileCatAvatar'), imgUrl, iconClass);

    // Toolbar title update
    const catTitleEl = document.getElementById('categoryTitle');
    if (catTitleEl) {
        catTitleEl.textContent = activeName;
    }
    if (!shopState.q) document.title = activeName + ' — {{ setting('app_name', 'Solina Gallery') }}';
    const shopLeads = @json($shopCatLeads);
    const headLead = document.getElementById('shopHeadLead');
    if (headLead && !shopState.q) headLead.textContent = shopLeads[shopState.category || ''] || shopLeads[''];
    document.querySelectorAll('.clk-hdr-rail-scroll .clk-rail-link[href], .clk-mega-item[href]').forEach(function(a) {
        let cat = '';
        try { cat = new URL(a.href).searchParams.get('category') || ''; } catch (e) {}
        const on = cat === (shopState.category || '');
        a.classList.toggle('active', on);
        if (on) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
    });

    // 2. Sort Selects and Mobile Label
    const sortSelect = document.getElementById('sortSelect');
    if (sortSelect) sortSelect.value = shopState.sort;

    const mobileSortLabel = document.getElementById('mobileSortLabel');
    if (mobileSortLabel) mobileSortLabel.textContent = sortLabelsMap[shopState.sort] || '{{ __('Nouveautés') }}';

    document.querySelectorAll('.mobile-sort-item').forEach(el => {
        if (el.getAttribute('data-sort') === shopState.sort) {
            el.classList.add('active');
        } else {
            el.classList.remove('active');
        }
    });

    // 3. Search and Price Inputs Sync
    const desktopSearch = document.querySelector('input[name="q"].shop-search-input');
    if (desktopSearch) desktopSearch.value = shopState.q;
    const sheetSearch = document.getElementById('sheetSearchInput');
    if (sheetSearch) sheetSearch.value = shopState.q;

    const desktopMin = document.querySelector('input[name="min_price"].shop-price-input');
    if (desktopMin) desktopMin.value = shopState.min_price;
    const sheetMin = document.getElementById('sheetMinPrice');
    if (sheetMin) sheetMin.value = shopState.min_price;

    const desktopMax = document.querySelector('input[name="max_price"].shop-price-input');
    if (desktopMax) desktopMax.value = shopState.max_price;
    const sheetMax = document.getElementById('sheetMaxPrice');
    if (sheetMax) sheetMax.value = shopState.max_price;

    // Synchronize price slider UI
    if (typeof syncPriceSliderUI === 'function') {
        syncPriceSliderUI();
    }

    // Synchronize Budget Chips active highlights
    const hasBudget = (shopState.min_price !== '' || shopState.max_price !== '');
    document.querySelectorAll('.sheet-budget-chip, .sidebar-budget-chip').forEach(chip => {
        const cMin = chip.getAttribute('data-min') || '';
        const cMax = chip.getAttribute('data-max') || '';
        const curMin = shopState.min_price || '';
        const curMax = shopState.max_price || '';
        const matchMin = (curMin == cMin || (curMin === '' && (cMin === '' || cMin === '0')));
        const matchMax = (curMax == cMax);
        if (hasBudget && matchMin && matchMax) {
            chip.classList.add('active');
        } else {
            chip.classList.remove('active');
        }
    });

    // 3b. Brand active highlights
    document.querySelectorAll('.shop-brand-link, .sheet-brand-chip').forEach(el => {
        const slug = el.getAttribute('data-slug');
        if (slug === shopState.brand) {
            el.classList.add('active');
        } else {
            el.classList.remove('active');
        }
    });

    const toolbarBrandBtn = document.getElementById('toolbarBrandDropdownBtn');
    const toolbarBrandLabel = document.getElementById('toolbarBrandLabel');
    const toolbarBrandResetLink = document.getElementById('toolbarBrandResetLink');

    const mobileBrandBtn = document.getElementById('mobileBrandDropdownBtn');
    const mobileBrandLabel = document.getElementById('mobileBrandLabel');
    const mobileBrandResetLink = document.getElementById('mobileBrandResetLink');

    const activeBrandDisplay = shopState.brand ? (brandNamesMap[shopState.brand] || shopState.brand) : '';

    if (toolbarBrandLabel) {
        toolbarBrandLabel.textContent = activeBrandDisplay || "{{ __('Marque') }}";
    }
    if (toolbarBrandBtn) {
        toolbarBrandBtn.classList.toggle('has-brand', Boolean(shopState.brand));
        const tbBadge = document.getElementById('toolbarBrandCountBadge');
        if (tbBadge) tbBadge.classList.toggle('d-none', Boolean(shopState.brand));
    }
    if (toolbarBrandResetLink) {
        toolbarBrandResetLink.style.display = shopState.brand ? 'inline-flex' : 'none';
    }

    if (mobileBrandLabel) {
        mobileBrandLabel.textContent = activeBrandDisplay || "{{ __('Marque') }}";
    }
    if (mobileBrandBtn) {
        mobileBrandBtn.classList.toggle('has-brand', Boolean(shopState.brand));
    }
    if (mobileBrandResetLink) {
        mobileBrandResetLink.style.display = shopState.brand ? 'inline-flex' : 'none';
    }

    const sheetBrandReset = document.getElementById('sheetBrandResetBtn');
    if (sheetBrandReset) sheetBrandReset.classList.toggle('d-none', !shopState.brand);

    // 4. Active filters count badge on mobile & drawer subtitle
    let activeFilterCount = 0;
    if (shopState.category) activeFilterCount++;
    if (shopState.brand) activeFilterCount++;
    if (shopState.q) activeFilterCount++;
    if (shopState.min_price || shopState.max_price) activeFilterCount++;

    const filterBadge = document.getElementById('mobileFilterBadge');
    if (filterBadge) {
        if (activeFilterCount > 0) {
            filterBadge.textContent = activeFilterCount;
            filterBadge.classList.remove('d-none');
        } else {
            filterBadge.classList.add('d-none');
        }
    }

    const sheetSub = document.getElementById('sheetActiveFiltersSub');
    if (sheetSub) {
        if (activeFilterCount > 0) {
            sheetSub.textContent = activeFilterCount === 1 
                ? '1 {{ __('filtre actif') }}' 
                : `${activeFilterCount} {{ __('filtres actifs') }}`;
            sheetSub.classList.add('solina-gold-icon', 'fw-bold');
            sheetSub.classList.remove('text-muted');
        } else {
            sheetSub.textContent = "{{ __('Affinez par collection ou budget') }}";
            sheetSub.classList.remove('solina-gold-icon', 'fw-bold');
            sheetSub.classList.add('text-muted');
        }
    }

    const sheetSearchClear = document.getElementById('sheetSearchClearBtn');
    if (sheetSearchClear) {
        sheetSearchClear.classList.toggle('d-none', !shopState.q);
    }

    const sheetPriceResetBtn = document.getElementById('sheetPriceResetBtn');
    if (sheetPriceResetBtn) {
        sheetPriceResetBtn.classList.toggle('d-none', !(shopState.min_price || shopState.max_price));
    }

    // 5. Render active filter chips on mobile and desktop
    renderActiveFilterChips();

    // 6. View Mode
    applyViewMode(shopState.viewMode);
}

function renderActiveFilterChips() {
    const mobileContainer = document.getElementById('mobileActiveChipsContainer');
    const desktopContainer = document.getElementById('desktopActiveFilterChips');
    const desktopWrap = document.getElementById('desktopActiveFilters');

    let chipsHtml = '';
    let desktopHtml = '';

    if (shopState.category) {
        const catName = categoryNamesMap[shopState.category] || shopState.category;
        chipsHtml += `<span class="mobile-chip" onclick="removeFilter('category')">${catName} <i class="fas fa-times ms-1"></i></span>`;
        desktopHtml += `<span class="shop-filter-tag cursor-pointer" onclick="removeFilter('category')">{{ __('Collection :') }} ${catName} <i class="fas fa-times ms-1 small"></i></span>`;
    }
    if (shopState.brand) {
        const brandName = brandNamesMap[shopState.brand] || shopState.brand;
        chipsHtml += `<span class="mobile-chip" onclick="removeFilter('brand')">{{ __('Marque :') }} ${brandName} <i class="fas fa-times ms-1"></i></span>`;
        desktopHtml += `<span class="shop-filter-tag cursor-pointer" onclick="removeFilter('brand')">{{ __('Marque :') }} ${brandName} <i class="fas fa-times ms-1 small"></i></span>`;
    }
    if (shopState.q) {
        chipsHtml += `<span class="mobile-chip" onclick="removeFilter('q')">« ${shopState.q} » <i class="fas fa-times ms-1"></i></span>`;
        desktopHtml += `<span class="shop-filter-tag cursor-pointer" onclick="removeFilter('q')">{{ __('Recherche :') }} « ${shopState.q} » <i class="fas fa-times ms-1 small"></i></span>`;
    }
    if (shopState.min_price || shopState.max_price) {
        const min = shopState.min_price || '0';
        const max = shopState.max_price || '∞';
        chipsHtml += `<span class="mobile-chip" onclick="removeFilter('price')">${min}–${max} dh <i class="fas fa-times ms-1"></i></span>`;
        desktopHtml += `<span class="shop-filter-tag cursor-pointer" onclick="removeFilter('price')">{{ __('Budget :') }} ${min} — ${max} dh <i class="fas fa-times ms-1 small"></i></span>`;
    }

    const mobileClearAllBtn = document.getElementById('mobileClearAllBtn');
    if (mobileClearAllBtn) {
        mobileClearAllBtn.classList.toggle('d-none', !chipsHtml);
    }

    if (mobileContainer) mobileContainer.innerHTML = chipsHtml;
    if (desktopContainer) desktopContainer.innerHTML = desktopHtml;
    if (desktopWrap) {
        if (desktopHtml) {
            desktopWrap.classList.remove('d-none');
        } else {
            desktopWrap.classList.add('d-none');
        }
    }
}

window.removeFilter = function(type) {
    if (type === 'category') shopState.category = '';
    if (type === 'brand') shopState.brand = '';
    if (type === 'q') shopState.q = '';
    if (type === 'price') { 
        shopState.min_price = ''; 
        shopState.max_price = ''; 
        const dMin = document.querySelector('input[name="min_price"].shop-price-input');
        const dMax = document.querySelector('input[name="max_price"].shop-price-input');
        if (dMin) dMin.value = '';
        if (dMax) dMax.value = '';
        const sMin = document.getElementById('sheetMinPrice');
        const sMax = document.getElementById('sheetMaxPrice');
        if (sMin) sMin.value = '';
        if (sMax) sMax.value = '';
        if (typeof syncPriceSliderUI === 'function') syncPriceSliderUI();
    }
    fetchProducts();
};

window.resetAllFilters = function() {
    shopState.category = '';
    shopState.use = '';
    shopState.in_stock = false;
    shopState.brand = '';
    shopState.q = '';
    shopState.min_price = '';
    shopState.max_price = '';
    shopState.sort = 'newest';
    fetchProducts();
};

window.applyCategoryFilter = function(slug) {
    shopState.category = slug || '';
    if (shopState.category) shopState.use = '';
    fetchProducts();
};

// Ensure only one dropdown/filter panel is ever open at a time
function closeAllShopDropdowns(exceptToggle) {
    document.querySelectorAll('.dropdown-menu.show').forEach(function (menu) {
        const wrapper = menu.closest('.dropdown, .btn-group');
        const toggle = wrapper ? wrapper.querySelector('[data-bs-toggle="dropdown"]') : null;
        if (toggle && toggle !== exceptToggle) {
            if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                bootstrap.Dropdown.getOrCreateInstance(toggle).hide();
            }
            menu.classList.remove('show');
            toggle.classList.remove('show');
            toggle.setAttribute('aria-expanded', 'false');
        }
    });
    const mobileBackdrop = document.getElementById('mobileBrandBackdrop');
    if (mobileBackdrop && exceptToggle?.id !== 'mobileBrandDropdownBtn') {
        mobileBackdrop.classList.add('d-none');
    }
    if (!exceptToggle || !exceptToggle.closest('#clkMega')) {
        const mega = document.getElementById('clkMega');
        const megaPanel = document.getElementById('clkMegaPanel');
        const megaBtn = document.getElementById('clkMegaBtn');
        if (mega) mega.classList.remove('is-open');
        if (megaPanel) megaPanel.hidden = true;
        if (megaBtn) megaBtn.setAttribute('aria-expanded', 'false');
    }
}

document.addEventListener('show.bs.dropdown', function (ev) {
    const activeToggle = ev.target && ev.target.matches('[data-bs-toggle="dropdown"]')
        ? ev.target
        : ev.target?.querySelector('[data-bs-toggle="dropdown"]');
    closeAllShopDropdowns(activeToggle || null);
});

document.addEventListener('pointerdown', function (ev) {
    const clickedMenu = ev.target.closest('.dropdown-menu.show');
    const clickedToggle = ev.target.closest('[data-bs-toggle="dropdown"]');
    if (!clickedMenu && !clickedToggle) {
        closeAllShopDropdowns(null);
    } else if (clickedToggle) {
        closeAllShopDropdowns(clickedToggle);
    }
}, true);

document.getElementById('sortSelect')?.addEventListener('focus', function () {
    closeAllShopDropdowns(null);
});

document.addEventListener('show.bs.offcanvas', function () {
    closeAllShopDropdowns(null);
});

// Stock switch: show only what can ship now
document.querySelectorAll('.js-stock-switch').forEach(sw => {
    sw.addEventListener('change', () => {
        shopState.in_stock = sw.checked;
        fetchProducts();
    });
});

// "Je cherche pour": one tap gathers every department that use needs
window.applyUseFilter = function(use) {
    shopState.use = use || '';
    shopState.category = '';
    shopState.brand = '';
    fetchProducts();
};

window.applyBrandFilter = function(slug) {
    if (shopState.brand === slug) {
        shopState.brand = '';
    } else {
        shopState.brand = slug || '';
    }
    fetchProducts();
};

function applyViewMode(mode) {
    const list = mode === 'list';
    ['productGridContainer', 'shopSkeletonGrid'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.toggle('clk-view-list', list);
    });
    document.querySelectorAll('.clk-viewtoggle button').forEach(b => b.setAttribute('aria-pressed', b.dataset.view === mode ? 'true' : 'false'));
}

function fetchProducts(url = "{{ route('shop.index') }}", pushHistory = true) {
    const grid = document.getElementById('productGridContainer');
    const skeleton = document.getElementById('shopSkeletonGrid');
    const loader = document.getElementById('loader');
    if (!grid) return;

    // Swap results for placeholders and show progress on the filter bar
    if (skeleton) skeleton.classList.remove('d-none');
    grid.style.display = 'none';
    document.body.classList.add('clk-shop-loading');

    const params = getParams();
    let fetchUrl = url;
    if (!url.includes('?')) {
        const queryStr = params.toString();
        fetchUrl = queryStr ? `${url}?${queryStr}` : url;
    }

    if (pushHistory) {
        window.history.pushState(null, '', fetchUrl);
    }

    fetch(fetchUrl, { 
        headers: { 
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'text/html, application/json'
        } 
    })
    .then(r => r.text())
    .then(html => {
        grid.innerHTML = html;
        grid.style.display = '';
        document.body.classList.remove('clk-shop-loading');
        if (skeleton) skeleton.classList.add('d-none');
        if (loader) loader.classList.add('d-none');

        // Extract total & title from Meta Bridge
        const metaBridge = grid.querySelector('#shopMetaBridge');
        if (metaBridge) {
            const total = metaBridge.getAttribute('data-total') || '0';
            const catTitle = metaBridge.getAttribute('data-category-title') || '';

            const desktopTotalBadge = document.getElementById('desktopProductTotalBadge');
            if (desktopTotalBadge) desktopTotalBadge.textContent = `${total} ${Number(total) === 1 ? '{{ __('pièce') }}' : '{{ __('pièces') }}'}`;
            const headCount = document.getElementById('shopHeadCount');
            if (headCount) headCount.textContent = total;

            const mobileTotal = document.getElementById('mobileProductTotal');
            if (mobileTotal) mobileTotal.textContent = total;

            const sheetApplyBadge = document.getElementById('sheetApplyCountBadge');
            if (sheetApplyBadge) sheetApplyBadge.textContent = `${total} ${Number(total) === 1 ? '{{ __('pièce') }}' : '{{ __('pièces') }}'}`;

            const categoryTitleEl = document.getElementById('categoryTitle');
            if (categoryTitleEl && catTitle) categoryTitleEl.textContent = catTitle;

            // Extract smart brands payload
            const brandsPayloadEl = grid.querySelector('#shopMetaBrandsPayload');
            if (brandsPayloadEl) {
                try {
                    const brandsData = JSON.parse(brandsPayloadEl.textContent);
                    updateSmartBrandsUI(brandsData);
                } catch(e) {
                    console.error('Brands parse error:', e);
                }
            }
        }

        // Re-apply view mode on new content
        applyViewMode(shopState.viewMode);
        updateUIState();

        // Desktop: if the filter bar has scrolled out of view, bring it back under the header
        if (window.innerWidth >= 992) {
            const deck = document.querySelector('.shop-toolbar');
            const hdr = document.getElementById('clkNavbar');
            if (deck) {
                const offset = (hdr ? hdr.getBoundingClientRect().bottom : 0) + 12;
                const deckTop = deck.getBoundingClientRect().top;
                if (deckTop < offset) {
                    window.scrollTo({ top: window.scrollY + deckTop - offset, behavior: 'smooth' });
                }
            }
        }

        // Smooth scroll on mobile if triggered from sheet or filters
        if (window.innerWidth < 992) {
            const mobileToolbar = document.querySelector('.shop-mobile-toolbar');
            if (mobileToolbar) {
                mobileToolbar.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
    })
    .catch(err => {
        console.error('Fetch products error:', err);
        grid.style.display = '';
        document.body.classList.remove('clk-shop-loading');
        if (skeleton) skeleton.classList.add('d-none');
        if (loader) loader.classList.add('d-none');
    });
}

function updateSmartBrandsUI(brandsData) {
    if (!Array.isArray(brandsData)) return;

    brandsData.forEach(b => {
        brandNamesMap[b.slug] = b.name;
    });

    const toolbarContainer = document.getElementById('toolbarBrandDropdownContainer');
    const toolbarItemsContainer = document.getElementById('toolbarBrandItemsContainer');
    const toolbarBadge = document.getElementById('toolbarBrandCountBadge');
    const toolbarSearchBox = document.getElementById('toolbarBrandSearchBox');

    const mobileContainer = document.getElementById('mobileBrandDropdownContainer');
    const mobileItemsContainer = document.getElementById('mobileBrandItemsContainer');

    const sheetSection = document.getElementById('sheetBrandFilterSection');
    const sheetContainer = document.getElementById('sheetBrandChips');
    const sheetBadge = document.getElementById('sheetBrandCountBadge');
    const sheetSearchBox = document.getElementById('sheetBrandSearchBox');

    if (brandsData.length < 2 && !shopState.brand) {
        if (toolbarContainer) toolbarContainer.style.display = 'none';
        if (mobileContainer) mobileContainer.style.display = 'none';
        if (sheetSection) sheetSection.style.display = 'none';
        return;
    }

    if (toolbarContainer) toolbarContainer.style.display = '';
    if (mobileContainer) mobileContainer.style.display = '';
    if (sheetSection) sheetSection.style.display = '';

    if (toolbarBadge) toolbarBadge.textContent = brandsData.length;
    if (sheetBadge) sheetBadge.textContent = `${brandsData.length} {{ __('marques') }}`;

    if (toolbarSearchBox) toolbarSearchBox.style.display = brandsData.length <= 5 ? 'none' : '';
    if (sheetSearchBox) sheetSearchBox.style.display = brandsData.length <= 6 ? 'none' : '';

    if (toolbarItemsContainer) {
        let toolbarHtml = '';
        brandsData.forEach(b => {
            const isActive = (shopState.brand === b.slug);
            const mediaHtml = b.logo_url
                ? `<img src="${b.logo_url}" alt="${b.name}" width="18" height="18" class="cat-slot-media" style="object-fit: contain;" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='inline-flex';"><i class="fas fa-tag text-muted" style="display: none; font-size: 0.75rem;"></i>`
                : `<i class="fas fa-tag text-muted" style="font-size: 0.75rem;"></i>`;

            toolbarHtml += `
            <button type="button" class="dropdown-item rounded-3 py-1.5 px-2.5 d-flex align-items-center justify-content-between shop-brand-link mb-0.5 ${isActive ? 'active' : ''}" 
                    data-slug="${b.slug}" 
                    data-name="${b.name}">
                <span class="d-flex align-items-center gap-2 text-truncate me-2">
                    <span class="cat-slot-box" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center; background: #f3f4f6; border-radius: 6px; flex-shrink: 0;">
                        ${mediaHtml}
                    </span>
                    <span class="fw-medium text-truncate" style="font-size: 0.84rem;">${b.name}</span>
                </span>
                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                    <span class="badge cat-mega-count rounded-pill" style="font-size: 0.7rem;">${b.count}</span>
                </div>
            </button>`;
        });
        toolbarItemsContainer.innerHTML = toolbarHtml;
    }

    const mobileBadge = document.getElementById('mobileBrandCountBadge');
    const mobileSearchBox = document.getElementById('mobileBrandSearchBox');
    if (mobileBadge) mobileBadge.textContent = `${brandsData.length} {{ __('marques') }}`;
    if (mobileSearchBox) mobileSearchBox.style.display = brandsData.length <= 5 ? 'none' : '';

    if (mobileItemsContainer) {
        let mobileHtml = '';
        brandsData.forEach(b => {
            const isActive = (shopState.brand === b.slug);
            const mediaHtml = b.logo_url
                ? `<img src="${b.logo_url}" alt="${b.name}" width="20" height="20" class="cat-slot-media" style="object-fit: contain; max-height: 20px; max-width: 24px;" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='inline-flex';"><i class="fas fa-tag text-muted" style="display: none; font-size: 0.75rem;"></i>`
                : `<i class="fas fa-tag text-muted" style="font-size: 0.75rem;"></i>`;

            mobileHtml += `
            <button type="button" class="dropdown-item rounded-3 py-2 px-2.5 d-flex align-items-center justify-content-between shop-brand-link mb-1 ${isActive ? 'active' : ''}" 
                    data-slug="${b.slug}" 
                    data-name="${b.name}">
                <span class="d-flex align-items-center gap-2.5 text-truncate me-2">
                    <span class="cat-slot-box" style="width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; background: #ffffff; border: 1px solid #f2f2ef; border-radius: 8px; flex-shrink: 0; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                        ${mediaHtml}
                    </span>
                    <span class="fw-medium text-truncate brand-item-name" style="font-size: 0.86rem;">${b.name}</span>
                </span>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <span class="badge rounded-pill brand-count-badge" style="font-size: 0.7rem; font-weight: 600; padding: 3px 8px; background: #f2f2ef; color: #6d6d6d;">${b.count}</span>
                </div>
            </button>`;
        });
        mobileItemsContainer.innerHTML = mobileHtml;
    }

    if (sheetContainer) {
        let sheetHtml = '';
        brandsData.forEach(b => {
            const isActive = (shopState.brand === b.slug);
            const mediaHtml = b.logo_url
                ? `<img src="${b.logo_url}" alt="${b.name}" width="22" height="22" class="sheet-cat-card-img" style="object-fit: contain;" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='inline-flex';"><i class="fas fa-tag" style="display: none; font-size: 0.85rem;"></i>`
                : `<i class="fas fa-tag" style="font-size: 0.85rem;"></i>`;

            sheetHtml += `
            <button type="button" class="sheet-cat-card sheet-brand-chip ${isActive ? 'active' : ''}" data-slug="${b.slug}" data-name="${b.name}">
                <span class="sheet-cat-card-icon" style="width: 28px; height: 28px;">
                    ${mediaHtml}
                </span>
                <span class="sheet-cat-card-name">${b.name}</span>
                <span class="sheet-chip-count sheet-cat-card-count">${b.count}</span>
            </button>`;
        });
        sheetContainer.innerHTML = sheetHtml;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    updateUIState();

    // Browser Popstate (Back & Forward buttons support)
    window.addEventListener('popstate', function() {
        parseUrlIntoState();
        fetchProducts(window.location.href, false);
    });

    // Delegated handler on product grid for pagination and card category links
    const gridContainer = document.getElementById('productGridContainer');
    if (gridContainer) {
        gridContainer.addEventListener('click', function(e) {
            const pageLink = e.target.closest('.shop-pagination a');
            if (pageLink) {
                e.preventDefault();
                fetchProducts(pageLink.href);
                window.scrollTo({ top: 150, behavior: 'smooth' });
                return;
            }
            const cardCat = e.target.closest('.shop-filter-cat-link');
            if (cardCat) {
                e.preventDefault();
                const slug = cardCat.getAttribute('data-slug') || '';
                window.applyCategoryFilter(slug);
                return;
            }
        });
    }

    // Consolidated Category Clicks (Mobile Scroller, Sidebar, Dropdown)
    document.addEventListener('click', function(e) {
        const catBtn = e.target.closest('.mobile-cat-pill, .shop-cat-link:not(.mobile-category-item)');
        if (catBtn) {
            e.preventDefault();
            const slug = catBtn.getAttribute('data-slug') || '';
            window.applyCategoryFilter(slug);
            if (catBtn.closest('#solinaCatPop')) document.getElementById('solinaCatBtn').dispatchEvent(new CustomEvent('solina:close'));
        }
    });

    // Consolidated Brand Clicks (Toolbar, Sidebar & Sheet)
    document.addEventListener('click', function(e) {
        const brandBtn = e.target.closest('.shop-brand-link');
        if (brandBtn) {
            e.preventDefault();
            const slug = brandBtn.getAttribute('data-slug') || '';
            window.applyBrandFilter(slug);

            // Close toolbar & mobile dropdowns if open
            ['toolbarBrandDropdownBtn', 'mobileBrandDropdownBtn'].forEach(btnId => {
                const btn = document.getElementById(btnId);
                if (btn) {
                    const bsDropdown = bootstrap.Dropdown.getInstance(btn);
                    if (bsDropdown) bsDropdown.hide();
                }
            });
        }

        const sheetBrandChip = e.target.closest('.sheet-brand-chip');
        if (sheetBrandChip) {
            e.preventDefault();
            const slug = sheetBrandChip.getAttribute('data-slug') || '';
            window.applyBrandFilter(slug);
        }
    });

    const sheetBrandReset = document.getElementById('sheetBrandResetBtn');
    if (sheetBrandReset) {
        sheetBrandReset.addEventListener('click', function(e) {
            e.preventDefault();
            window.removeFilter('brand');
        });
    }

    // Live brand search filters (Toolbar, Mobile & Sheet)
    ['toolbarBrandSearchInput', 'mobileBrandSearchInput', 'sheetBrandSearchInput'].forEach(inputId => {
        const inputEl = document.getElementById(inputId);
        if (inputEl) {
            inputEl.addEventListener('input', function() {
                const query = this.value.toLowerCase().trim();
                let targetBox = null;
                let noRes = null;

                if (inputId === 'toolbarBrandSearchInput') {
                    targetBox = document.getElementById('toolbarBrandItemsContainer');
                    noRes = document.getElementById('toolbarBrandNoResults');
                } else if (inputId === 'mobileBrandSearchInput') {
                    targetBox = document.getElementById('mobileBrandItemsContainer');
                    noRes = document.getElementById('mobileBrandNoResults');
                    const allBtn = document.getElementById('mobileBrandItemAll');
                    if (allBtn) allBtn.style.display = query ? 'none' : '';
                    const clearBtn = document.getElementById('mobileBrandSearchClear');
                    if (clearBtn) clearBtn.classList.toggle('d-none', !query);
                } else {
                    targetBox = document.getElementById('sheetBrandChips');
                    noRes = document.getElementById('sheetBrandNoResults');
                }

                if (targetBox) {
                    let matchCount = 0;
                    targetBox.querySelectorAll('.shop-brand-link, .sheet-brand-chip').forEach(item => {
                        const name = (item.getAttribute('data-name') || item.textContent).toLowerCase();
                        const match = name.includes(query);
                        item.style.display = match ? '' : 'none';
                        if (match) matchCount++;
                    });
                    if (noRes) noRes.style.display = matchCount === 0 ? 'block' : 'none';
                }
            });
        }
    });

    const mobileBrandSearchClear = document.getElementById('mobileBrandSearchClear');
    if (mobileBrandSearchClear) {
        mobileBrandSearchClear.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const inp = document.getElementById('mobileBrandSearchInput');
            if (inp) {
                inp.value = '';
                inp.dispatchEvent(new Event('input'));
                inp.focus();
            }
        });
    }

    const mobileBrandCloseBtn = document.getElementById('mobileBrandCloseBtn');
    if (mobileBrandCloseBtn) {
        mobileBrandCloseBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const btn = document.getElementById('mobileBrandDropdownBtn');
            if (btn) {
                const bsDropdown = bootstrap.Dropdown.getInstance(btn);
                if (bsDropdown) bsDropdown.hide();
            }
        });
    }

    // Mutual exclusivity and backdrop for Mobile Brand & Sort Dropdowns
    const mobileBrandBtn = document.getElementById('mobileBrandDropdownBtn');
    const mobileBackdrop = document.getElementById('mobileBrandBackdrop');
    const mobileSortBtn = document.getElementById('mobileSortDropdownBtn');

    if (mobileBrandBtn) {
        mobileBrandBtn.addEventListener('show.bs.dropdown', function() {
            if (mobileBackdrop) mobileBackdrop.classList.remove('d-none');
            if (mobileSortBtn) {
                const sortDd = bootstrap.Dropdown.getInstance(mobileSortBtn);
                if (sortDd) sortDd.hide();
            }
        });

        mobileBrandBtn.addEventListener('hide.bs.dropdown', function() {
            if (mobileBackdrop) mobileBackdrop.classList.add('d-none');
            const inp = document.getElementById('mobileBrandSearchInput');
            if (inp && inp.value) {
                inp.value = '';
                inp.dispatchEvent(new Event('input'));
            }
        });
    }

    if (mobileSortBtn) {
        mobileSortBtn.addEventListener('show.bs.dropdown', function() {
            if (mobileBrandBtn) {
                const brandDd = bootstrap.Dropdown.getInstance(mobileBrandBtn);
                if (brandDd) brandDd.hide();
            }
        });
    }

    if (mobileBackdrop) {
        mobileBackdrop.addEventListener('click', function() {
            if (mobileBrandBtn) {
                const brandDd = bootstrap.Dropdown.getInstance(mobileBrandBtn);
                if (brandDd) brandDd.hide();
            }
        });
    }

    // Live category search filters for dropdown panels & sidebar cards
    ['mobileCatSearchInput', 'sidebarCatSearchInput'].forEach(inputId => {
        const inputEl = document.getElementById(inputId);
        if (inputEl) {
            inputEl.addEventListener('input', function() {
                const query = this.value.toLowerCase().trim();
                const container = this.closest('.shop-cat-pro-menu') || this.closest('.shop-filter-card');
                if (container) {
                    let matchCount = 0;
                    container.querySelectorAll('.cat-mega-item, .cat-pro-item, .shop-cat-link').forEach(item => {
                        const name = (item.getAttribute('data-name') || item.textContent).toLowerCase();
                        const match = name.includes(query);
                        item.style.display = match ? '' : 'none';
                        if (match) matchCount++;
                    });
                    const noRes = container.querySelector('.sidebar-cat-no-results');
                    if (noRes) noRes.style.display = matchCount === 0 ? 'block' : 'none';
                }
            });
        }
    });

    // 3. Desktop Sort Select
    const sortSelect = document.getElementById('sortSelect');
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            shopState.sort = this.value;
            fetchProducts();
        });
    }

    // 4. Mobile Sort Dropdown Items & Sidebar Quick Sort Links
    document.querySelectorAll('.mobile-sort-item, .shop-quick-link[data-sort]').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            shopState.sort = this.getAttribute('data-sort');
            fetchProducts();
        });
    });

    // 5. Grid / list view (desktop toolbar + mobile toolbar)
    document.querySelectorAll('.clk-viewtoggle button').forEach(btn => {
        btn.addEventListener('click', function () {
            shopState.viewMode = this.dataset.view === 'list' ? 'list' : 'grid';
            try { localStorage.setItem('clkShopView', shopState.viewMode); } catch (e) {}
            applyViewMode(shopState.viewMode);
        });
    });

    // 6. Mobile Sheet Category Chips
    document.querySelectorAll('.sheet-cat-chip').forEach(chip => {
        chip.addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelectorAll('.sheet-cat-chip').forEach(c => c.classList.remove('active'));
            this.classList.add('active');
            shopState.category = this.getAttribute('data-slug') || '';
        });
    });

    // 7. Interactive Budget Dual Slider & Inputs
    window.syncPriceSliderUI = function() {
        const rangeMin = document.getElementById('priceRangeMin');
        const rangeMax = document.getElementById('priceRangeMax');
        const sliderFill = document.getElementById('priceSliderFill');
        if (!rangeMin || !rangeMax || !sliderFill) return;

        const minVal = shopState.min_price ? parseInt(shopState.min_price) || 0 : 0;
        const maxVal = shopState.max_price ? parseInt(shopState.max_price) || 3000 : 3000;

        rangeMin.value = minVal;
        rangeMax.value = maxVal;

        const minPct = Math.min(100, Math.max(0, (minVal / 3000) * 100));
        const maxPct = Math.min(100, Math.max(0, (maxVal / 3000) * 100));

        sliderFill.style.left = minPct + '%';
        sliderFill.style.width = Math.max(0, maxPct - minPct) + '%';
    };

    const rangeMin = document.getElementById('priceRangeMin');
    const rangeMax = document.getElementById('priceRangeMax');
    const sliderFill = document.getElementById('priceSliderFill');
    const dMin = document.querySelector('input[name="min_price"].shop-price-input');
    const dMax = document.querySelector('input[name="max_price"].shop-price-input');

    function updateSliderFromInputs() {
        const minVal = dMin && dMin.value ? parseInt(dMin.value) || 0 : 0;
        const maxVal = dMax && dMax.value ? parseInt(dMax.value) || 3000 : 3000;
        if (rangeMin) rangeMin.value = minVal;
        if (rangeMax) rangeMax.value = maxVal;
        if (sliderFill) {
            const minPct = Math.min(100, Math.max(0, (minVal / 3000) * 100));
            const maxPct = Math.min(100, Math.max(0, (maxVal / 3000) * 100));
            sliderFill.style.left = minPct + '%';
            sliderFill.style.width = Math.max(0, maxPct - minPct) + '%';
        }
    }

    let priceDebounceTimer = null;
    function triggerPriceFilterDebounced() {
        clearTimeout(priceDebounceTimer);
        priceDebounceTimer = setTimeout(() => {
            shopState.min_price = dMin ? dMin.value.trim() : '';
            shopState.max_price = dMax ? dMax.value.trim() : '';
            fetchProducts();
        }, 550);
    }

    if (dMin) {
        dMin.addEventListener('input', function() {
            updateSliderFromInputs();
            triggerPriceFilterDebounced();
        });
        dMin.addEventListener('change', function() {
            clearTimeout(priceDebounceTimer);
            shopState.min_price = dMin ? dMin.value.trim() : '';
            shopState.max_price = dMax ? dMax.value.trim() : '';
            fetchProducts();
        });
    }

    if (dMax) {
        dMax.addEventListener('input', function() {
            updateSliderFromInputs();
            triggerPriceFilterDebounced();
        });
        dMax.addEventListener('change', function() {
            clearTimeout(priceDebounceTimer);
            shopState.min_price = dMin ? dMin.value.trim() : '';
            shopState.max_price = dMax ? dMax.value.trim() : '';
            fetchProducts();
        });
    }

    if (rangeMin && rangeMax && sliderFill) {
        const minGap = 100;
        function onRangeSlide(e) {
            let val1 = parseInt(rangeMin.value) || 0;
            let val2 = parseInt(rangeMax.value) || 3000;
            if (val2 - val1 < minGap) {
                if (e.target === rangeMin) {
                    rangeMin.value = val2 - minGap;
                    val1 = val2 - minGap;
                } else {
                    rangeMax.value = val1 + minGap;
                    val2 = val1 + minGap;
                }
            }
            const minPct = (val1 / 3000) * 100;
            const maxPct = (val2 / 3000) * 100;
            sliderFill.style.left = minPct + '%';
            sliderFill.style.width = (maxPct - minPct) + '%';

            if (dMin) dMin.value = val1 > 0 ? val1 : '';
            if (dMax) dMax.value = val2 < 3000 ? val2 : '';
        }

        rangeMin.addEventListener('input', onRangeSlide);
        rangeMax.addEventListener('input', onRangeSlide);

        rangeMin.addEventListener('mousedown', () => { rangeMin.style.zIndex = '5'; rangeMax.style.zIndex = '4'; });
        rangeMin.addEventListener('touchstart', () => { rangeMin.style.zIndex = '5'; rangeMax.style.zIndex = '4'; });
        rangeMax.addEventListener('mousedown', () => { rangeMax.style.zIndex = '5'; rangeMin.style.zIndex = '4'; });
        rangeMax.addEventListener('touchstart', () => { rangeMax.style.zIndex = '5'; rangeMin.style.zIndex = '4'; });

        rangeMin.addEventListener('change', function() {
            shopState.min_price = dMin ? dMin.value.trim() : '';
            shopState.max_price = dMax ? dMax.value.trim() : '';
            fetchProducts();
        });
        rangeMax.addEventListener('change', function() {
            shopState.min_price = dMin ? dMin.value.trim() : '';
            shopState.max_price = dMax ? dMax.value.trim() : '';
            fetchProducts();
        });
    }

    updateSliderFromInputs();

    // 8. Mobile Sheet Budget Chips & Sidebar Budget Chips
    document.querySelectorAll('.sheet-budget-chip, .sidebar-budget-chip').forEach(chip => {
        chip.addEventListener('click', function(e) {
            e.preventDefault();
            const min = this.getAttribute('data-min') || '';
            const max = this.getAttribute('data-max') || '';
            shopState.min_price = min;
            shopState.max_price = max;

            if (this.classList.contains('sidebar-budget-chip')) {
                const dMin = document.querySelector('input[name="min_price"].shop-price-input');
                const dMax = document.querySelector('input[name="max_price"].shop-price-input');
                if (dMin) dMin.value = min;
                if (dMax) dMax.value = max;
                updateSliderFromInputs();
                fetchProducts();
            } else {
                const sheetMin = document.getElementById('sheetMinPrice');
                const sheetMax = document.getElementById('sheetMaxPrice');
                if (sheetMin) sheetMin.value = min;
                if (sheetMax) sheetMax.value = max;
                document.querySelectorAll('.sheet-budget-chip').forEach(c => c.classList.remove('active'));
                this.classList.add('active');
            }
        });
    });

    // 10. Mobile Sheet Apply Button
    const sheetApplyBtn = document.getElementById('sheetApplyBtn');
    if (sheetApplyBtn) {
        sheetApplyBtn.addEventListener('click', function(e) {
            e.preventDefault();
            shopState.q = document.getElementById('sheetSearchInput').value.trim();
            shopState.min_price = document.getElementById('sheetMinPrice').value.trim();
            shopState.max_price = document.getElementById('sheetMaxPrice').value.trim();

            // Close offcanvas
            const sheetEl = document.getElementById('shopFilterSheet');
            const bsOffcanvas = bootstrap.Offcanvas.getInstance(sheetEl);
            if (bsOffcanvas) bsOffcanvas.hide();

            fetchProducts();
        });
    }

    // 11. Mobile Sheet Reset Button
    const sheetResetBtn = document.getElementById('sheetResetBtn');
    if (sheetResetBtn) {
        sheetResetBtn.addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('sheetSearchInput').value = '';
            document.getElementById('sheetMinPrice').value = '';
            document.getElementById('sheetMaxPrice').value = '';
            shopState.category = '';
            shopState.brand = '';
            document.querySelectorAll('.sheet-cat-chip').forEach(c => {
                if (c.getAttribute('data-slug') === '') c.classList.add('active');
                else c.classList.remove('active');
            });
            document.querySelectorAll('.sheet-brand-chip').forEach(c => c.classList.remove('active'));
            resetAllFilters();
            const sheetEl = document.getElementById('shopFilterSheet');
            const bsOffcanvas = bootstrap.Offcanvas.getInstance(sheetEl);
            if (bsOffcanvas) bsOffcanvas.hide();
        });
    }

    // 11b. Mobile Sheet Live Category Search
    const sheetCatSearchInput = document.getElementById('sheetCatSearchInput');
    if (sheetCatSearchInput) {
        sheetCatSearchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            const grid = document.getElementById('sheetCategoryChips');
            if (grid) {
                let matchCount = 0;
                grid.querySelectorAll('.sheet-cat-card').forEach(item => {
                    const name = (item.getAttribute('data-name') || item.textContent).toLowerCase();
                    const match = name.includes(query);
                    item.style.display = match ? '' : 'none';
                    if (match) matchCount++;
                });
                const noRes = document.getElementById('sheetCatNoResults');
                if (noRes) noRes.classList.toggle('d-none', matchCount > 0);
            }
        });
    }

    // 11c. Mobile Sheet Search Clear Button
    const sheetSearchInp = document.getElementById('sheetSearchInput');
    const sheetSearchClr = document.getElementById('sheetSearchClearBtn');
    if (sheetSearchInp && sheetSearchClr) {
        sheetSearchInp.addEventListener('input', function() {
            sheetSearchClr.classList.toggle('d-none', !this.value.trim());
        });
        sheetSearchClr.addEventListener('click', function() {
            sheetSearchInp.value = '';
            sheetSearchClr.classList.add('d-none');
            sheetSearchInp.focus();
        });
    }

    // 11d. Mobile Sheet Price Clear Button
    const sheetPriceClr = document.getElementById('sheetPriceResetBtn');
    if (sheetPriceClr) {
        sheetPriceClr.addEventListener('click', function(e) {
            e.preventDefault();
            const sMin = document.getElementById('sheetMinPrice');
            const sMax = document.getElementById('sheetMaxPrice');
            if (sMin) sMin.value = '';
            if (sMax) sMax.value = '';
            document.querySelectorAll('.sheet-budget-chip').forEach(c => c.classList.remove('active'));
            sheetPriceClr.classList.add('d-none');
        });
    }

    ['sheetMinPrice', 'sheetMaxPrice'].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', function() {
                const sMin = document.getElementById('sheetMinPrice');
                const sMax = document.getElementById('sheetMaxPrice');
                const hasVal = (sMin && sMin.value.trim()) || (sMax && sMax.value.trim());
                if (sheetPriceClr) sheetPriceClr.classList.toggle('d-none', !hasVal);
            });
        }
    });

    // 12. Desktop Reset Filters
    const desktopResetBtn = document.getElementById('desktopResetFiltersBtn');
    if (desktopResetBtn) {
        desktopResetBtn.addEventListener('click', function(e) {
            e.preventDefault();
            resetAllFilters();
        });
    }

    // 13. Desktop Forms
    const desktopPriceForm = document.getElementById('priceFilterForm');
    if (desktopPriceForm) {
        desktopPriceForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const minInp = this.querySelector('input[name="min_price"]');
            const maxInp = this.querySelector('input[name="max_price"]');
            shopState.min_price = minInp ? minInp.value.trim() : '';
            shopState.max_price = maxInp ? maxInp.value.trim() : '';
            fetchProducts();
        });
    }

    // Direct label/box click handler to guarantee focus
    document.querySelectorAll('.price-input-box').forEach(box => {
        box.addEventListener('click', function(e) {
            const inp = this.querySelector('input');
            if (inp && e.target !== inp && !e.target.closest('.price-input-clear-btn')) {
                inp.focus();
            }
        });
    });

    const desktopSearchForm = document.getElementById('searchForm');
    if (desktopSearchForm) {
        const desktopSearchInput = desktopSearchForm.querySelector('input[name="q"]');
        const shopSuggestBox = document.getElementById('shopSearchSuggest');
        const shopLiveResults = document.getElementById('shopSearchLiveResults');
        let shopSuggestTimer = null;
        let shopSuggestAbort = null;
        const shopSuggestCache = new Map();

        function escShopStr(str) {
            return String(str || '').replace(/[&<>"']/g, function (m) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
            });
        }

        function renderShopSuggestions(data, q) {
            if (!shopSuggestBox || !shopLiveResults) return;
            const items = Array.isArray(data && data.products) ? data.products : [];
            if (items.length === 0) {
                shopLiveResults.innerHTML = '<div class="clk-live-empty">{{ __("Aucun produit trouvé pour") }} « ' + escShopStr(q) + ' »</div>';
            } else {
                shopLiveResults.innerHTML = items.map(function (p) {
                    const price = p.sale_price || p.price || '';
                    return '<a href="' + escShopStr(p.url) + '" class="clk-live-item">'
                        + '<img src="' + escShopStr(p.image) + '" alt="" width="44" height="44" loading="lazy">'
                        + '<div class="clk-live-meta">'
                        + '<span class="clk-live-cat">' + escShopStr(p.category) + '</span>'
                        + '<strong class="clk-live-name">' + escShopStr(p.name) + '</strong>'
                        + '</div>'
                        + '<span class="clk-live-price">' + escShopStr(price) + '</span>'
                        + '</a>';
                }).join('');
            }
            shopSuggestBox.classList.remove('d-none');
        }

        if (desktopSearchInput) {
            desktopSearchInput.addEventListener('input', function() {
                const val = this.value.trim();
                if (shopSuggestTimer) clearTimeout(shopSuggestTimer);
                if (val.length === 0) {
                    if (shopSuggestBox) shopSuggestBox.classList.add('d-none');
                    if (shopLiveResults) shopLiveResults.innerHTML = '';
                    if (shopState.q !== '') {
                        shopState.q = '';
                        fetchProducts();
                    }
                    return;
                }
                shopSuggestTimer = setTimeout(function() {
                    if (shopSuggestCache.has(val)) {
                        renderShopSuggestions(shopSuggestCache.get(val), val);
                        return;
                    }
                    if (shopSuggestAbort) shopSuggestAbort.abort();
                    shopSuggestAbort = new AbortController();
                    fetch('{{ route("shop.search.live", [], false) }}?q=' + encodeURIComponent(val), {
                        signal: shopSuggestAbort.signal,
                        headers: { 'Accept': 'application/json' }
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        shopSuggestCache.set(val, data);
                        renderShopSuggestions(data, val);
                    })
                    .catch(function(err) {
                        if (err && err.name !== 'AbortError') console.error(err);
                    });
                }, 200);
            });

            desktopSearchInput.addEventListener('focus', function() {
                if (this.value.trim().length > 0 && shopLiveResults && shopLiveResults.children.length > 0 && shopSuggestBox) {
                    shopSuggestBox.classList.remove('d-none');
                }
            });

            desktopSearchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && shopSuggestBox) {
                    shopSuggestBox.classList.add('d-none');
                }
            });

            document.addEventListener('click', function(e) {
                if (shopSuggestBox && !desktopSearchForm.contains(e.target)) {
                    shopSuggestBox.classList.add('d-none');
                }
            });
        }

        // clear button, "/" shortcut, arrow keys through suggestions
        const searchClear = document.getElementById('shopSearchClear');
        if (desktopSearchInput && searchClear) {
            searchClear.addEventListener('click', function() {
                desktopSearchInput.value = '';
                desktopSearchInput.dispatchEvent(new Event('input', { bubbles: true }));
                desktopSearchInput.focus();
            });
            document.addEventListener('keydown', function(e) {
                const tag = (document.activeElement || {}).tagName;
                if (e.key === '/' && !/^(INPUT|TEXTAREA|SELECT)$/.test(tag)) {
                    e.preventDefault();
                    desktopSearchInput.focus();
                }
            });
            desktopSearchForm.addEventListener('keydown', function(e) {
                if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
                const links = Array.from(desktopSearchForm.querySelectorAll('.clk-live-item'));
                if (!links.length || shopSuggestBox.classList.contains('d-none')) return;
                e.preventDefault();
                const i = links.indexOf(document.activeElement) + (e.key === 'ArrowDown' ? 1 : -1);
                (i < 0 ? desktopSearchInput : links[Math.min(i, links.length - 1)]).focus();
            });
        }

        desktopSearchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            if (shopSuggestTimer) clearTimeout(shopSuggestTimer);
            if (shopSuggestBox) shopSuggestBox.classList.add('d-none');
            shopState.q = desktopSearchInput ? desktopSearchInput.value.trim() : '';
            fetchProducts();
        });
    }
});

// ── Collection dropdown ─────────────────────────────────────────────────
(function () {
    const pop = document.getElementById('solinaCatPop'), btn = document.getElementById('solinaCatBtn'), menu = document.getElementById('solinaCatMenu');
    if (!pop || !btn || !menu) return;
    const filter0 = () => (menu.querySelectorAll('.mobile-cat-pill').length > 12 ? document.getElementById('solinaCatFilter') : null);
    const open = () => { menu.hidden = false; btn.setAttribute('aria-expanded', 'true'); pop.classList.add('is-open'); const a = filter0() || menu.querySelector('.active') || menu.querySelector('button'); if (a) a.focus({ preventScroll: true }); };
    const close = (focus) => { menu.hidden = true; btn.setAttribute('aria-expanded', 'false'); pop.classList.remove('is-open'); if (focus) btn.focus(); };
    btn.addEventListener('click', (e) => { e.stopPropagation(); menu.hidden ? open() : close(false); });
    btn.addEventListener('solina:close', () => close(true));
    const filter = document.getElementById('solinaCatFilter');
    if (filter) filter.addEventListener('input', () => {
        const q = filter.value.trim().toLowerCase();
        menu.querySelectorAll('.mobile-cat-pill').forEach(b => { b.hidden = !!q && !(b.dataset.name || '').toLowerCase().includes(q); });
    });
    document.addEventListener('click', (e) => { if (!menu.hidden && !pop.contains(e.target)) close(false); });
    pop.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !menu.hidden) { e.preventDefault(); close(true); }
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            const items = Array.from(menu.querySelectorAll('button:not([hidden])')); if (menu.hidden || !items.length) return;
            e.preventDefault(); const i = items.indexOf(document.activeElement) + (e.key === 'ArrowDown' ? 1 : -1);
            items[(i + items.length) % items.length].focus();
        }
    });
})();

// ── Budget popover, density switch, rayon dial arrows ───────────────────
(function () {
    const pop = document.getElementById('clkBudgetPop');
    const pBtn = document.getElementById('clkBudgetBtn');
    const pPanel = document.getElementById('clkBudgetPanel');
    if (pop && pBtn && pPanel) {
        const isOpen = () => pBtn.getAttribute('aria-expanded') === 'true';
        const open = () => { pPanel.hidden = false; pBtn.setAttribute('aria-expanded', 'true'); pop.classList.add('is-open'); };
        const close = (focus) => { pPanel.hidden = true; pBtn.setAttribute('aria-expanded', 'false'); pop.classList.remove('is-open'); if (focus) pBtn.focus(); };
        pBtn.addEventListener('click', (e) => { e.stopPropagation(); isOpen() ? close(false) : open(); });
        document.addEventListener('click', (e) => { if (isOpen() && !pop.contains(e.target)) close(false); });
        pop.addEventListener('keydown', (e) => { if (e.key === 'Escape' && isOpen()) { e.preventDefault(); close(true); } });
        // reflect an active budget on the button
        const syncBudgetBtn = () => {
            const mn = { value: parseFloat((window.shopState || shopState).min_price) > 0 ? (window.shopState || shopState).min_price : '' };
            const mx = { value: (window.shopState || shopState).max_price || '' };
            const has = !!(mn.value || mx.value);
            pBtn.classList.toggle('has-value', has);
            const fmt = v => { const n = parseFloat(v); return n >= 1000 ? (n / 1000).toLocaleString('fr-FR', { maximumFractionDigits: 1 }) + 'k' : String(n); };
            const lbl = pBtn.querySelector('span');
            if (lbl) lbl.textContent = !has ? "{{ __('Budget') }}"
                : (mn && mn.value && mx && mx.value) ? fmt(mn.value) + ' – ' + fmt(mx.value) + ' dh'
                : (mn && mn.value) ? '+ ' + fmt(mn.value) + ' dh'
                : '< ' + fmt(mx.value) + ' dh';
        };
        document.addEventListener('input', (e) => { if (e.target.closest && e.target.closest('#clkBudgetPanel')) syncBudgetBtn(); });
        document.addEventListener('click', () => setTimeout(syncBudgetBtn, 50));
        window.addEventListener('popstate', () => setTimeout(syncBudgetBtn, 50));
        syncBudgetBtn();
        window.clkSyncBudgetBtn = syncBudgetBtn;
    }


    const track = document.getElementById('clkDialTrack');
    const prev = document.getElementById('clkDialPrev');
    const next = document.getElementById('clkDialNext');
    if (track) {
        const sync = () => {
            const max = track.scrollWidth - track.clientWidth;
            if (prev) prev.classList.toggle('is-hidden', track.scrollLeft < 4);
            if (next) next.classList.toggle('is-hidden', track.scrollLeft > max - 4);
            track.classList.toggle('fade-start', track.scrollLeft > 4);
            track.classList.toggle('fade-end', track.scrollLeft < max - 4);
        };
        const step = () => Math.max(200, track.clientWidth * 0.7);
        if (prev) prev.addEventListener('click', () => track.scrollBy({ left: -step(), behavior: 'smooth' }));
        if (next) next.addEventListener('click', () => track.scrollBy({ left: step(), behavior: 'smooth' }));
        track.addEventListener('scroll', sync, { passive: true });
        window.addEventListener('resize', sync);
        const act = track.querySelector('.clk-dial-tile.active');
        if (act && act.offsetLeft > track.clientWidth - act.offsetWidth) track.scrollLeft = Math.max(0, act.offsetLeft - Math.min(120, track.clientWidth * 0.25));
        sync();
        // keep the chosen tile in view after an in-place filter
        document.addEventListener('click', (e) => {
            const t = e.target.closest && e.target.closest('.clk-dial-tile');
            if (t) t.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' });
        });
    }
})();
</script>
@endpush
