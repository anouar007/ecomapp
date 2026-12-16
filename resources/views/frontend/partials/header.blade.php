{{-- Storefront header. Data comes from App\View\Composers\StorefrontComposer --}}
@php
    $cartCount = array_sum(array_column(session('cart', []), 'quantity'));
    $locale = app()->getLocale();
@endphp

<div class="ffh-topbar">
    <div class="ffh-wrap">
        <span class="ffh-topbar-long">{{ __('Delivery across Morocco: 24 h in Casablanca and Rabat, 48 h elsewhere.') }}</span>
        <span class="ffh-topbar-short">{{ __('Delivery 24 h Casablanca and Rabat, 48 h elsewhere') }}</span>
        <span class="ffh-topbar-links">
            <a href="{{ route('customer.orders') }}">{{ __('Track my order') }}</a>
            <a href="{{ route('contact') }}">{{ __('Showroom') }}</a>
            <a href="{{ route('lang.switch', 'fr') }}" lang="fr" aria-label="Français" @if($locale === 'fr') aria-current="true" @endif>FR</a>
            <a href="{{ route('lang.switch', 'ar') }}" lang="ar" aria-label="العربية" @if($locale === 'ar') aria-current="true" @endif>ع</a>
        </span>
    </div>
</div>

<header class="ffh-header">
    <div class="ffh-wrap ffh-header-row">
        <button class="ffh-menu-toggle navbar-toggler-custom collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="{{ __('Menu') }}" id="navbarMainToggler">
            <span class="toggler-icon-wrap">
                <span class="toggler-bar bar-1"></span>
                <span class="toggler-bar bar-2"></span>
                <span class="toggler-bar bar-3"></span>
            </span>
        </button>

        <a class="ffh-logo" href="{{ route('home') }}" aria-label="{{ $storeName }}, {{ __('Home') }}">
            <img src="{{ $customLogo ?? asset('images/brand/logo.png') }}" alt="{{ $storeName }}" @if(!$customLogo) width="1005" height="120" @endif>
        </a>

        <form action="{{ route('shop.index') }}" method="GET" class="ffh-search" id="headerSearchForm" autocomplete="off" role="search">
            <div class="ffh-search-field">
                <span class="ffh-search-icon">
                    <i class="fas fa-search search-icon-default" aria-hidden="true"></i>
                    <span class="spinner-border spinner-border-sm search-spinner d-none" role="status" aria-hidden="true"></span>
                </span>
                <input type="search" name="q" id="headerSearchInput" class="header-search-input"
                       placeholder="{{ __('FX3, RF 24-70, Rode Wireless…') }}"
                       aria-label="{{ __('Search for a product') }}"
                       value="{{ is_string(request('q')) ? request('q') : '' }}" autocomplete="off" spellcheck="false">
                <button class="btn-search-clear d-none" type="button" id="headerSearchClear" aria-label="{{ __('Clear') }}">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
                <button class="ffh-search-submit" type="submit">{{ __('Search') }}</button>
            </div>

            <!-- Live Search Floating Dropdown -->
            <div class="header-search-dropdown shadow-lg d-none" id="headerSearchDropdown" role="region" aria-label="{{ __('Search Results') }}">
                <!-- Frequent Searches Chips (Shown on focus when input is empty) -->
                <div class="search-quick-tags p-3 border-bottom" id="headerSearchTags">
                    <div class="search-section-label">
                        <i class="fas fa-fire me-1 text-danger"></i> {{ strtoupper(__('Frequent Searches')) }}
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <button type="button" class="search-tag-chip" data-search="Sony Alpha">Sony Alpha</button>
                        <button type="button" class="search-tag-chip" data-search="Blackmagic">Blackmagic</button>
                        <button type="button" class="search-tag-chip" data-search="{{ app()->getLocale() === 'ar' ? 'عدسات' : 'Objectif' }}">{{ app()->getLocale() === 'ar' ? 'عدسات' : 'Objectifs' }}</button>
                        <button type="button" class="search-tag-chip" data-search="{{ app()->getLocale() === 'ar' ? 'أجهزة الاستقرار' : 'Stabilisateur' }}">{{ app()->getLocale() === 'ar' ? 'أجهزة الاستقرار' : 'Stabilisateurs' }}</button>
                        <button type="button" class="search-tag-chip" data-search="{{ app()->getLocale() === 'ar' ? 'ميكروفون' : 'Micro sans fil' }}">{{ app()->getLocale() === 'ar' ? 'ميكروفونات' : 'Micros sans fil' }}</button>
                        <button type="button" class="search-tag-chip" data-search="Drone">{{ app()->getLocale() === 'ar' ? 'طائرات' : 'Drones' }}</button>
                    </div>
                </div>

                <!-- Dynamic Results List -->
                <div class="search-results-list" id="headerSearchResultsList"></div>

                <!-- Empty State -->
                <div class="search-empty-state text-center py-4 px-3 d-none" id="headerSearchEmpty">
                    <div class="search-empty-icon mb-2">
                        <i class="fas fa-search-minus fa-2x text-muted opacity-50"></i>
                    </div>
                    <div class="fw-bold text-dark mb-1">{{ __('No product found') }}</div>
                    <div class="small text-muted mb-2">{{ __('No results match') }} « <span class="empty-query-text text-danger fw-semibold"></span> »</div>
                    <div class="small text-muted">{{ __('Try model name, brand or category') }}</div>
                </div>

                <!-- View All Footer -->
                <div class="search-dropdown-footer p-2 text-center border-top d-none" id="headerSearchFooter">
                    <a href="#" class="search-view-all-link" id="headerSearchViewAll">
                        <span>{{ __('View all results') }}</span>
                        <span class="search-count-pill badge bg-danger ms-1" id="headerSearchCountBadge">0</span>
                        <i class="fas {{ app()->getLocale() === 'ar' ? 'fa-arrow-left' : 'fa-arrow-right' }} ms-1"></i>
                    </a>
                </div>
            </div>
        </form>

        <div class="ffh-actions">
            <span class="ffh-phone">
                <span>{{ __('Any questions?') }}</span>
                <a href="{{ $storePhoneHref }}" dir="ltr">{{ phone_display($storePhone) }}</a>
            </span>
            <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="ffh-action ffh-action-account">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"></path></svg>
                <span>{{ __('Account') }}</span>
            </a>
            <button type="button" class="ffh-action" data-bs-toggle="offcanvas" data-bs-target="#miniCart" aria-controls="miniCart">
                @include('frontend.partials.icon-cart', ['size' => 22, 'stroke' => 1.6])
                <span class="ffh-action-label">{{ __('Cart') }}</span>
                <span class="ffh-cart-count" id="header-cart-count">{{ $cartCount }}</span>
            </button>
        </div>
    </div>

    {{-- Mobile: the field opens the full-screen search --}}
    <div class="ffh-wrap ffh-mobile-search">
        <button type="button" id="mobileSearchTriggerBtn">
            <i class="fas fa-search" aria-hidden="true"></i>
            <span>{{ __('Search for a product') }}</span>
        </button>
    </div>

    {{-- Mobile menu --}}
    <div class="collapse ffh-mobile-menu" id="navbarMain">
        <nav aria-label="{{ __('Menu') }}">
            <a href="{{ route('shop.index') }}" class="is-strong">{{ __('All products') }}</a>
            @foreach($navCategories as $navCat)
                <a href="{{ route('shop.index', ['category' => $navCat->slug]) }}">{{ $navCat->short_name }} <span>{{ $navCat->products_count }}</span></a>
            @endforeach
            @if($hasPromotions)
                <a href="{{ route('shop.index', ['sale' => 1]) }}">{{ __('Promotions') }}</a>
            @endif
        </nav>
        <nav class="ffh-mobile-menu-more" aria-label="{{ __('Help') }}">
            <a href="{{ auth()->check() ? route('dashboard') : route('login') }}">{{ __('My Account') }}</a>
            <a href="{{ route('customer.orders') }}">{{ __('Track my order') }}</a>
            <a href="{{ route('contact') }}">{{ __('Contact & Showroom') }}</a>
            <a href="{{ route('about') }}">{{ __('About') }}</a>
            <a href="{{ $storePhoneHref }}"><bdi dir="ltr">{{ phone_display($storePhone) }}</bdi></a>
        </nav>
        <div class="ffh-mobile-menu-lang">
            <a href="{{ route('lang.switch', 'fr') }}" lang="fr" @if($locale === 'fr') aria-current="true" @endif>Français</a>
            <a href="{{ route('lang.switch', 'ar') }}" lang="ar" @if($locale === 'ar') aria-current="true" @endif>العربية</a>
        </div>
    </div>
</header>

{{-- Desktop category bar --}}
<nav class="ffh-nav" aria-label="{{ __('Categories') }}">
    <div class="ffh-wrap">
        <div class="ffh-nav-all">
            <a href="{{ route('shop.index') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"></path></svg>
                {{ __('All categories') }}
            </a>
            <div class="ffh-nav-panel">
                @foreach($navCategories as $navCat)
                    <a href="{{ route('shop.index', ['category' => $navCat->slug]) }}">{{ $navCat->short_name }} <span>{{ $navCat->products_count }}</span></a>
                @endforeach
            </div>
        </div>
        @foreach($mainCategories as $navCat)
            <a href="{{ route('shop.index', ['category' => $navCat->slug]) }}" @if(request('category') === $navCat->slug) aria-current="page" @endif>{{ $navCat->short_name }}</a>
        @endforeach
        @if($hasPromotions)
            <a href="{{ route('shop.index', ['sale' => 1]) }}" @if(request()->boolean('sale')) aria-current="page" @endif>{{ __('Promotions') }}</a>
        @endif
    </div>
</nav>
