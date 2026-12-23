@if(($only ?? null) !== 'budget')
{{-- Categories Card (Collections Solina) --}}
@php
    $catIcons = $catIcons ?? [
        'cloches-et-presentoirs'   => 'fa-bell-concierge',
        'art-de-la-table'          => 'fa-utensils',
        'sculptures-et-statuettes' => 'fa-chess-knight',
        'vases-et-luminaire'       => 'fa-seedling',
    ];
@endphp
<div class="shop-filter-card">
    <div class="shop-filter-header d-flex align-items-center justify-content-between mb-2.5 pb-2 border-bottom">
        <div class="shop-filter-title m-0 d-flex align-items-center gap-2 fw-bold text-dark text-uppercase fs-xs" style="letter-spacing: 0.5px;">
            <i class="fas fa-layer-group solina-gold-icon"></i>
            <span>{{ __('Collections') }}</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="sidebar-reset-pill shop-cat-link" id="sidebarCatResetBtn" data-slug="" data-name="{{ __('Toute la collection') }}" title="{{ __('Voir toutes les collections') }}" style="{{ !request('category') ? 'display: none;' : '' }}">
                <i class="fas fa-times"></i>
                <span>{{ __('Effacer') }}</span>
            </button>
            <span class="badge rounded-pill bg-light text-muted border font-monospace small px-2 py-0.5">
                {{ $categories->count() }}
            </span>
        </div>
    </div>

    {{-- Live Filter Search Input for Collections --}}
    <div class="cat-pro-search-box mb-2">
        <i class="fas fa-search cat-search-icon"></i>
        <input type="text" class="cat-pro-search-input" id="sidebarCatSearchInput" placeholder="{{ __('Filtrer les collections...') }}" autocomplete="off">
    </div>

    {{-- Direct Visible Category List --}}
    <div class="shop-cat-list-wrapper" id="sidebarCatList">
        <div class="shop-cat-list">
            <button type="button" class="cat-mega-item shop-cat-link w-100 {{ !request('category') ? 'active' : '' }}" data-slug="" data-name="{{ __('Toute la collection') }}">
                <div class="d-flex align-items-center gap-2 me-1 flex-grow-1" style="min-width: 0;">
                    <span class="cat-slot-box">
                        <i class="fas fa-th-large cat-slot-icon" style="font-size: 1.15em !important; margin: auto !important;"></i>
                    </span>
                    <span class="cat-mega-name">{{ __('Toute la collection') }}</span>
                </div>
                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                    <span class="badge cat-mega-count rounded-pill">{{ \App\Models\Product::where('status','active')->count() }}</span>
                    <i class="fas fa-check cat-item-check"></i>
                </div>
            </button>

            @foreach($categories as $cat)
            @php
                $cImg = $cat->image_url;
                $cIcon = !empty($cat->icon) ? (str_starts_with($cat->icon, 'fa') ? $cat->icon : 'fas fa-' . $cat->icon) : ($catIcons[$cat->slug] ?? 'fas fa-gem');
            @endphp
            <button type="button" class="cat-mega-item shop-cat-link w-100 {{ request('category') == $cat->slug ? 'active' : '' }}" data-slug="{{ $cat->slug }}" data-name="{{ $cat->name }}">
                <div class="d-flex align-items-center gap-2 me-1 flex-grow-1" style="min-width: 0;">
                    <span class="cat-slot-box">
                        @if($cImg)
                            <img src="{{ $cImg }}" alt="{{ $cat->name }}" width="30" height="30" class="cat-slot-media" loading="lazy" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='inline-flex';">
                            <i class="{{ $cIcon }} cat-slot-icon" style="display: none;"></i>
                        @else
                            <i class="{{ $cIcon }} cat-slot-icon"></i>
                        @endif
                    </span>
                    <span class="cat-mega-name">{{ $cat->name }}</span>
                </div>
                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                    <span class="badge cat-mega-count rounded-pill">{{ $cat->products_count }}</span>
                    <i class="fas fa-check cat-item-check"></i>
                </div>
            </button>
            @endforeach
        </div>

        <div class="sidebar-cat-no-results text-center py-3 text-muted small" style="display: none;">
            <i class="fas fa-search me-1 opacity-50"></i>{{ __('Aucune collection trouvée') }}
        </div>
    </div>
</div>
@endif

{{-- Price Range Card (Budget dh) --}}
<div class="shop-filter-card mb-3">
    <div class="shop-filter-header d-flex align-items-center justify-content-between mb-2.5 pb-2 border-bottom">
        <div class="shop-filter-title m-0 d-flex align-items-center gap-2 fw-bold text-dark text-uppercase fs-xs" style="letter-spacing: 0.5px;">
            <i class="fas fa-coins solina-gold-icon"></i>
            <span>{{ __('Budget') }}</span>
        </div>
        <button type="button" class="sidebar-reset-pill" id="sidebarPriceResetBtn" onclick="if(window.removeFilter){window.removeFilter('price');}" title="{{ __('Effacer le filtre prix') }}" style="{{ !(request('min_price') || request('max_price')) ? 'display: none;' : '' }}">
            <i class="fas fa-times"></i>
            <span>{{ __('Effacer') }}</span>
        </button>
    </div>

    <form id="priceFilterForm">
        {{-- Dual-Range Interactive Slider --}}
        <div class="price-slider-wrap mb-3 px-1">
            <div class="price-slider-track-container position-relative">
                <div class="price-slider-track"></div>
                <div class="price-slider-fill" id="priceSliderFill"></div>
                <input type="range" class="price-range-slider" id="priceRangeMin" min="0" max="3000" step="50" value="{{ request('min_price', 0) ?: 0 }}" aria-label="{{ __('Budget minimum') }}">
                <input type="range" class="price-range-slider" id="priceRangeMax" min="0" max="3000" step="50" value="{{ request('max_price', 3000) ?: 3000 }}" aria-label="{{ __('Budget maximum') }}">
            </div>
            <div class="price-slider-scale d-flex justify-content-between align-items-center mt-1">
                <span class="price-scale-val">0 dh</span>
                <span class="price-scale-val">3 000+ dh</span>
            </div>
        </div>

        {{-- Numeric Min & Max Input Containers --}}
        <div class="shop-price-inputs-row mb-3">
            <div class="shop-price-col">
                <div class="price-field-micro-label">{{ __('Minimum') }}</div>
                <label for="sidebarMinPrice" class="price-input-box mb-0">
                    <input type="number" id="sidebarMinPrice" name="min_price" class="price-number-input shop-price-input"
                           placeholder="0" value="{{ request('min_price') }}" min="0" max="3000" step="25" inputmode="numeric" autocomplete="off">
                </label>
            </div>

            <div class="price-range-arrow">
                <i class="fas fa-arrow-right"></i>
            </div>

            <div class="shop-price-col">
                <div class="price-field-micro-label">{{ __('Maximum') }}</div>
                <label for="sidebarMaxPrice" class="price-input-box mb-0">
                    <input type="number" id="sidebarMaxPrice" name="max_price" class="price-number-input shop-price-input"
                           placeholder="Max" value="{{ request('max_price') }}" min="0" max="3000" step="25" inputmode="numeric" autocomplete="off">
                </label>
            </div>
        </div>

        {{-- Preset Budget Chips (2x2 Grid Calibrated to Solina Catalog) --}}
        <div class="sidebar-budget-grid">
            <button type="button" class="sidebar-budget-chip" data-min="0" data-max="400">&lt; 400 dh</button>
            <button type="button" class="sidebar-budget-chip" data-min="400" data-max="700">400 – 700 dh</button>
            <button type="button" class="sidebar-budget-chip" data-min="700" data-max="1000">700 – 1 000 dh</button>
            <button type="button" class="sidebar-budget-chip" data-min="1000" data-max="">+ 1 000 dh</button>
        </div>
    </form>
</div>
