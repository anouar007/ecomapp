<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('meta_title', setting('app_name', 'Full Frame House'))</title>
    <meta name="description" content="@yield('meta_description', setting('app_description', 'High performance e-commerce platform.'))">
    <meta name="keywords" content="@yield('meta_keywords', setting('app_name', 'boutique') . ', e-commerce, Maroc, acheter en ligne, livraison Maroc')">
    <meta name="robots" content="@yield('meta_robots', 'index, follow')">
    <meta name="author" content="{{ setting('app_name', 'Full Frame House') }}">
    <meta name="developer" content="Elegant Boost (https://elegantboost.com/)">
    <meta name="designer" content="Elegant Boost">
    <meta name="theme-color" content="#ffffff">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Canonical URL -->
    <link rel="canonical" href="{{ url()->current() }}">

    <!-- Preconnect to external resources for faster loading -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">

    <!-- Favicon -->
    <link rel="icon" href="{{ $customLogo ?? asset('images/brand/mark.png') }}">
    <link rel="apple-touch-icon" href="{{ $customLogo ?? asset('images/brand/mark.png') }}">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="@yield('meta_type', 'website')">
    <meta property="og:site_name" content="{{ setting('app_name', 'Full Frame House') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="@yield('meta_title', setting('app_name', 'Full Frame House') . ' — Matériel Cinéma, Caméras & Optiques au Maroc')">
    <meta property="og:description" content="@yield('meta_description', setting('app_description', 'Votre référence au Maroc pour les caméras cinéma, boîtiers hybrides, optiques pro, stabilisateurs et éclairage studio.'))">
    <meta property="og:image" content="@yield('meta_image', setting('app_logo') ? asset('storage/' . setting('app_logo')) : asset('images/camera/hero_cinema_rig.jpg'))">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:locale" content="{{ setting('language', 'fr') === 'ar' ? 'ar_MA' : 'fr_MA' }}">
    <meta property="og:updated_time" content="{{ now()->toIso8601String() }}">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ url()->current() }}">
    <meta name="twitter:title" content="@yield('meta_title', setting('app_name', 'Full Frame House') . ' — Matériel Cinéma, Caméras & Optiques au Maroc')">
    <meta name="twitter:description" content="@yield('meta_description', setting('app_description', 'Votre référence au Maroc pour les caméras cinéma, boîtiers hybrides, optiques pro, stabilisateurs et éclairage studio.'))">
    <meta name="twitter:image" content="@yield('meta_image', setting('app_logo') ? asset('storage/' . setting('app_logo')) : asset('images/camera/hero_cinema_rig.jpg'))">    
    <meta name="twitter:site" content="@yield('twitter_site', '@' . str_replace(' ', '', setting('app_name', 'FullFrameHouse')))">

    <!-- Additional Page-Specific SEO Meta (e.g. product:price) -->
    @yield('extra_meta')
    
    <!-- JSON-LD Structured Data Schema -->
    @yield('json_ld')
    @hasSection('json_ld')
    @else
    {{-- Global Default Organization & WebSite Schema --}}
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "Organization",
      "name": "{{ setting('company_name', setting('app_name', 'Full Frame House')) }}",
      "url": "{{ url('/') }}",
      "logo": "{{ setting('app_logo') ? asset('storage/' . setting('app_logo')) : asset('images/brand/logo.png') }}",
      "description": "{{ addslashes(__(setting('app_description', 'Votre référence au Maroc pour les caméras cinéma, boîtiers hybrides, optiques et éclairage studio.'))) }}",
      @if(setting('company_phone'))
      "telephone": "{{ setting('company_phone') }}",
      @endif
      @if(setting('company_email'))
      "email": "{{ setting('company_email') }}",
      @endif
      @if(setting('company_address'))
      "address": {
        "@type": "PostalAddress",
        "streetAddress": "{{ setting('company_address') }}",
        "addressLocality": "{{ setting('company_city', 'Casablanca') }}",
        "addressCountry": "MA"
      },
      @endif
      "sameAs": [
        @php
          $socials = array_values(array_filter([
            setting('social_facebook'),
            setting('social_instagram'),
            setting('social_twitter'),
            setting('social_linkedin'),
            setting('social_whatsapp') ? 'https://wa.me/' . preg_replace('/[^0-9]/', '', setting('social_whatsapp')) : null,
          ]));
        @endphp
        @foreach($socials as $idx => $soc)
          "{{ $soc }}"@if(!$loop->last),@endif
        @endforeach
      ]
    }
    </script>
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "WebSite",
      "name": "{{ setting('app_name', 'Full Frame House') }}",
      "url": "{{ url('/') }}",
      "potentialAction": {
        "@type": "SearchAction",
        "target": {
          "@type": "EntryPoint",
          "urlTemplate": "{{ route('shop.index') }}?q={search_term_string}"
        },
        "query-input": "required name=search_term_string"
      }
    }
    </script>
    @endif
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Cairo:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/lipis/flag-icons@7.0.0/css/flag-icons.min.css">
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/frontend.css') }}?v={{ file_exists(public_path('css/frontend.css')) ? filemtime(public_path('css/frontend.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/camera-theme.css') }}?v={{ file_exists(public_path('css/camera-theme.css')) ? filemtime(public_path('css/camera-theme.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/storefront.css') }}?v={{ file_exists(public_path('css/storefront.css')) ? filemtime(public_path('css/storefront.css')) : time() }}">
    <!-- Custom Head Codes -->
    @php
        $headCodes = \App\Models\CustomCode::where('is_active', true)
            ->where('position', 'head')
            ->orderBy('priority', 'desc')
            ->get();
    @endphp
    @foreach($headCodes as $code)
        @if($code->type == 'css')
            <style>{!! $code->content !!}</style>
        @elseif($code->type == 'js')
            <script>{!! $code->content !!}</script>
        @else
            {!! $code->content !!}
        @endif
    @endforeach
</head>
<body>
    <!-- Custom Body Start Codes -->
    @php
        $bodyStartCodes = \App\Models\CustomCode::where('is_active', true)
            ->where('position', 'body_start')
            ->orderBy('priority', 'desc')
            ->get();
    @endphp
    @foreach($bodyStartCodes as $code)
        {!! $code->content !!}
    @endforeach

    @php
        $catIcons = [
            'cameras-hybrides'       => 'fa-camera',
            'objectifs-optiques'     => 'fa-circle-notch',
            'stabilisateurs-gimbals' => 'fa-video',
            'eclairage-studio'       => 'fa-lightbulb',
            'audio-micros-sans-fil'  => 'fa-microphone',
            'drones-cine'            => 'fa-helicopter',
        ];
    @endphp

    @include('frontend.partials.header')

    <main>
        @yield('content')
    </main>

    <!-- Pro Full-Screen Mobile Search Overlay -->
    <div class="pro-mobile-search-overlay" id="proMobileSearchOverlay" role="dialog" aria-modal="true" aria-label="{{ __('Search') }}">
        <!-- Top Sticky Header -->
        <div class="pro-mobile-search-header">
            <form action="{{ route('shop.index') }}" method="GET" class="pro-mobile-search-form" id="proMobileSearchForm" autocomplete="off">
                <div class="pro-search-bar">
                    <span class="pro-search-icon">
                        <i class="fas fa-search pro-icon-default"></i>
                        <span class="spinner-border spinner-border-sm text-danger pro-icon-spinner d-none" role="status" aria-hidden="true"></span>
                    </span>
                    <input type="search" 
                           name="q" 
                           id="proMobileSearchInput" 
                           class="pro-search-input" 
                           placeholder="{{ __('Search cameras, lenses, mics...') }}" 
                           aria-label="{{ __('Search') }}"
                           autocomplete="off" 
                           autocapitalize="off" 
                           spellcheck="false">
                    <button type="button" class="pro-search-clear d-none" id="proMobileSearchClear" aria-label="{{ __('Clear') }}">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </form>
            <button type="button" class="pro-mobile-search-close" id="proMobileSearchCloseBtn" aria-label="{{ __('Cancel') }}">
                {{ __('Cancel') }}
            </button>
        </div>

        <!-- Scrollable Content Body -->
        <div class="pro-mobile-search-body" id="proMobileSearchBody">
            <!-- 1. Default Discovery State (When query is empty) -->
            <div class="pro-search-suggestions" id="proMobileSearchSuggestions">
                <div class="pro-search-section">
                    <div class="pro-section-title">
                        <i class="fas fa-fire text-danger me-1"></i> {{ strtoupper(__('Frequent Searches')) }}
                    </div>
                    <div class="pro-tags-grid">
                        <button type="button" class="pro-tag-chip" data-query="DJI Mic 2">
                            <i class="fas fa-search"></i> DJI Mic 2
                        </button>
                        <button type="button" class="pro-tag-chip" data-query="Sony Alpha 7">
                            <i class="fas fa-search"></i> Sony Alpha 7
                        </button>
                        <button type="button" class="pro-tag-chip" data-query="Blackmagic 6K">
                            <i class="fas fa-search"></i> Blackmagic 6K
                        </button>
                        <button type="button" class="pro-tag-chip" data-query="Objectif 24-70">
                            <i class="fas fa-search"></i> {{ app()->getLocale() === 'ar' ? 'عدسة 24-70' : 'Objectif 24-70' }}
                        </button>
                        <button type="button" class="pro-tag-chip" data-query="Stabilisateur RS 4">
                            <i class="fas fa-search"></i> {{ app()->getLocale() === 'ar' ? 'مانع اهتزاز RS 4' : 'Stabilisateur RS 4' }}
                        </button>
                        <button type="button" class="pro-tag-chip" data-query="Mavic 3 Cine">
                            <i class="fas fa-search"></i> Mavic 3 Cine
                        </button>
                    </div>
                </div>

                <div class="pro-search-section mt-4">
                    <div class="pro-section-title">
                        <i class="fas fa-th-large text-danger me-1"></i> {{ strtoupper(__('Sections & Equipment')) }}
                    </div>
                    <div class="pro-cats-grid">
                        @foreach($navCategories as $cat)
                            @php $icon = $catIcons[$cat->slug] ?? 'fa-camera'; @endphp
                            <a href="{{ route('shop.index', ['category' => $cat->slug]) }}" class="pro-cat-card">
                                <span class="pro-cat-card-icon" style="overflow: hidden; display: flex; align-items: center; justify-content: center;">
                                    @if($cat->image)
                                        <img src="{{ $cat->tile_image }}" loading="lazy" alt="{{ __($cat->name) }}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 6px;" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block';">
                                        <i class="fas {{ $icon }}" style="display: none;"></i>
                                    @else
                                        <i class="fas {{ $icon }}"></i>
                                    @endif
                                </span>
                                <div class="pro-cat-card-info">
                                    <span class="pro-cat-card-name">{{ __($cat->name) }}</span>
                                    <span class="pro-cat-card-count">{{ $cat->products_count }} {{ __('refs.') }}</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- 2. Dynamic Live Results List -->
            <div class="pro-search-results d-none" id="proMobileSearchResults"></div>

            <!-- 3. Empty State -->
            <div class="pro-search-empty d-none" id="proMobileSearchEmpty">
                <div class="pro-empty-icon">
                    <i class="fas fa-search-minus"></i>
                </div>
                <h6 class="pro-empty-title">{{ __('No product found') }}</h6>
                <p class="pro-empty-subtitle">
                    {{ __('No results match') }} « <span class="pro-empty-query text-danger fw-bold"></span> »
                </p>
                <div class="pro-empty-tags-hint">
                    <span class="text-muted small d-block mb-2">{{ __('Popular suggestions:') }}</span>
                    <div class="pro-tags-grid justify-content-center">
                        <button type="button" class="pro-tag-chip" data-query="Sony">Sony</button>
                        <button type="button" class="pro-tag-chip" data-query="Mic">{{ app()->getLocale() === 'ar' ? 'ميكروفونات' : 'Micros' }}</button>
                        <button type="button" class="pro-tag-chip" data-query="Objectif">{{ app()->getLocale() === 'ar' ? 'عدسات' : 'Objectifs' }}</button>
                        <button type="button" class="pro-tag-chip" data-query="Drone">{{ app()->getLocale() === 'ar' ? 'طائرات' : 'Drones' }}</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky Bottom View All Bar -->
        <div class="pro-mobile-search-footer d-none" id="proMobileSearchFooter">
            <a href="#" class="pro-search-view-all-btn" id="proMobileSearchViewAll">
                <span>{{ __('View all results') }}</span>
                <span class="badge bg-white text-danger rounded-pill ms-2 fw-bold" id="proMobileSearchCount">0</span>
                <i class="fas {{ app()->getLocale() === 'ar' ? 'fa-arrow-left ms-2' : 'fa-arrow-right ms-2' }}"></i>
            </a>
        </div>
    </div>

    <!-- Offcanvas Mini Cart -->
    <div class="offcanvas offcanvas-end border-0 shadow-lg" tabindex="-1" id="miniCart" aria-labelledby="miniCartLabel" style="width: 450px; background: #FAFAFA;">
        <div class="offcanvas-header bg-white border-bottom py-3">
            <h5 class="offcanvas-title fw-bold font-heading" id="miniCartLabel">
                <i class="fas fa-shopping-bag me-2 text-primary"></i>{{ __('My Cart') }}
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Close') }}"></button>
        </div>
        <div class="offcanvas-body p-0 d-flex flex-column h-100">
            <div class="flex-grow-1 overflow-auto p-4" id="mini-cart-items">
                @php $total = 0; @endphp
                @forelse(session('cart', []) as $id => $details)
                    @php $total += $details['price'] * $details['quantity']; @endphp
                    <div class="cart-item bg-white p-3 rounded-4 shadow-sm mb-3 position-relative border border-light" id="cart-item-{{ $id }}">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 {{ app()->getLocale() === 'ar' ? 'ms-3' : 'me-3' }} position-relative">
                                @php
                                    $miniImg = (isset($details['image']) && (str_starts_with($details['image'], 'http') || str_starts_with($details['image'], '/') || str_starts_with($details['image'], 'images/'))) 
                                        ? asset(ltrim($details['image'], '/')) 
                                        : (isset($details['image']) ? Storage::url($details['image']) : asset('images/camera/cat_cameras.jpg'));
                                @endphp
                                <img src="{{ $miniImg }}" alt="{{ $details['name'] }}" class="rounded-3 object-fit-cover" style="width: 80px; height: 80px;">
                                <span class="position-absolute top-0 {{ app()->getLocale() === 'ar' ? 'end-0' : 'start-0' }} translate-middle badge rounded-pill bg-light text-dark border shadow-sm" style="font-size: 0.7rem;">x{{ $details['quantity'] }}</span>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <h6 class="fw-bold mb-1 text-truncate {{ app()->getLocale() === 'ar' ? 'ps-4' : 'pe-4' }}" title="{{ $details['name'] }}">{{ $details['name'] }}</h6>
                                <p class="mb-2 text-muted small">{{ __($details['category_name'] ?? 'Product') }}</p>
                                
                                <div class="d-flex align-items-center justify-content-between mt-2">
                                    <span class="text-primary fw-bold" style="font-size: 1.1rem;">{{ currency($details['price']) }}</span>
                                    
                                    <div class="quantity-control bg-light rounded-pill d-flex align-items-center px-1 border">
                                        <button class="btn btn-sm btn-link text-dark text-decoration-none p-1 border-0" onclick="updateQty({{ $id }}, {{ $details['quantity'] - 1 }})">
                                            <i class="fas fa-minus" style="font-size: 0.7rem;"></i>
                                        </button>
                                        <input type="text" class="form-control form-control-sm border-0 bg-transparent text-center fw-bold p-0" value="{{ $details['quantity'] }}" readonly style="width: 30px;">
                                        <button class="btn btn-sm btn-link text-dark text-decoration-none p-1 border-0" onclick="updateQty({{ $id }}, {{ $details['quantity'] + 1 }})">
                                            <i class="fas fa-plus" style="font-size: 0.7rem;"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="mini-cart-item-remove position-absolute {{ app()->getLocale() === 'ar' ? 'start-0' : 'end-0' }}" onclick="removeItem({{ $id }})" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                @empty
                    <div class="text-center py-5 mt-5">
                        <div class="mb-4 bg-white rounded-circle d-inline-flex align-items-center justify-content-center shadow-sm" style="width: 100px; height: 100px;">
                            <i class="fas fa-shopping-basket fa-3x text-muted opacity-25"></i>
                        </div>
                        <h5 class="fw-bold text-dark">{{ __('Your cart is empty') }}</h5>
                        <p class="text-muted small mb-4">{{ __("You haven't added anything yet.") }}</p>
                        <a href="{{ route('shop.index') }}" class="btn btn-primary rounded-pill px-5 shadow-sm">{{ __('Start Shopping') }}</a>
                    </div>
                @endforelse
            </div>
            
            @if(count(session('cart', [])) > 0)
            <div class="border-top p-4 bg-white mt-auto shadow-[0_-5px_15px_rgba(0,0,0,0.05)]">
                <div class="d-flex justify-content-between align-items-end mb-4">
                    <span class="text-muted small text-uppercase fw-bold ls-1">{{ __('Subtotal') }}</span>
                    <span class="h4 fw-bold text-dark mb-0 ls-tight" id="mini-cart-total">{{ currency($total) }}</span>
                </div>
                <div class="d-grid gap-2">
                    <a href="{{ route('checkout.index') }}" class="btn btn-primary py-3 rounded-pill fw-bold shadow-sm d-flex justify-content-between align-items-center px-4">
                        <span>{{ __('Checkout') }}</span>
                        <i class="fas {{ app()->getLocale() === 'ar' ? 'fa-arrow-left' : 'fa-arrow-right' }}"></i>
                    </a>
                    <a href="{{ route('cart.index') }}" class="btn btn-light py-2 rounded-pill fw-bold text-muted small">
                        {{ __('View cart') }}
                    </a>
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- Floating Checkout Button (appears on cart addition and stays on screen) --}}
    @if(!request()->routeIs('checkout.*') && !request()->routeIs('cart.*'))
    @php
        $cartSession = session('cart', []);
        $cartInitialCount = is_array($cartSession) ? array_sum(array_column($cartSession, 'quantity')) : 0;
    @endphp
    <style>
        .floating-checkout-wrap {
            position: fixed !important;
            bottom: 24px;
            right: 24px;
            z-index: 1040 !important;
            opacity: 0;
            visibility: hidden;
            display: none;
            transform: translateY(20px) scale(0.92);
            transition: opacity 0.35s cubic-bezier(0.16, 1, 0.3, 1),
                        transform 0.35s cubic-bezier(0.16, 1, 0.3, 1),
                        visibility 0.35s;
            pointer-events: none;
        }
        .floating-checkout-wrap.is-visible {
            opacity: 1 !important;
            visibility: visible !important;
            transform: translateY(0) scale(1) !important;
            pointer-events: auto !important;
            display: block !important;
        }
        /* Hide completely when miniCart / cart drawer is open */
        body.cart-open .floating-checkout-wrap,
        body:has(#miniCart.show) .floating-checkout-wrap,
        body:has(#miniCart.showing) .floating-checkout-wrap,
        .floating-checkout-wrap.cart-drawer-open {
            display: none !important;
            opacity: 0 !important;
            visibility: hidden !important;
            pointer-events: none !important;
            transform: translateY(20px) scale(0.92) !important;
        }
        body.has-whatsapp-float .floating-checkout-wrap,
        body:has(.whatsapp-float) .floating-checkout-wrap {
            bottom: 96px !important;
        }
        html[dir="rtl"] .floating-checkout-wrap {
            right: auto !important;
            left: 24px !important;
        }
        html[dir="rtl"] body.has-whatsapp-float .floating-checkout-wrap,
        html[dir="rtl"] body:has(.whatsapp-float) .floating-checkout-wrap {
            bottom: 24px !important;
            left: 24px !important;
        }
        @media (max-width: 768px) {
            .floating-checkout-wrap {
                bottom: calc(22px + env(safe-area-inset-bottom, 0px)) !important;
                right: 14px !important;
                left: auto !important;
                z-index: 1040 !important;
                display: none;
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
            }
            .floating-checkout-wrap.is-visible {
                display: block !important;
                opacity: 1 !important;
                visibility: visible !important;
                pointer-events: auto !important;
                transform: translateY(0) scale(1) !important;
            }
            body.cart-open .floating-checkout-wrap,
            body:has(#miniCart.show) .floating-checkout-wrap,
            body:has(#miniCart.showing) .floating-checkout-wrap,
            .floating-checkout-wrap.cart-drawer-open {
                display: none !important;
                opacity: 0 !important;
                visibility: hidden !important;
                pointer-events: none !important;
            }
            body.has-whatsapp-float .floating-checkout-wrap,
            body:has(.whatsapp-float) .floating-checkout-wrap {
                bottom: calc(84px + env(safe-area-inset-bottom, 0px)) !important;
            }
            html[dir="rtl"] .floating-checkout-wrap {
                left: 14px !important;
                right: auto !important;
            }
            html[dir="rtl"] body.has-whatsapp-float .floating-checkout-wrap,
            html[dir="rtl"] body:has(.whatsapp-float) .floating-checkout-wrap {
                bottom: calc(22px + env(safe-area-inset-bottom, 0px)) !important;
                left: 14px !important;
            }
            .floating-checkout-btn {
                padding: 10px 16px 10px 12px !important;
                gap: 10px !important;
                box-shadow: 0 10px 28px rgba(0, 0, 0, 0.55), 0 0 18px rgba(184, 50, 44, 0.45) !important;
            }
            .floating-checkout-label {
                font-size: 0.88rem !important;
                font-weight: 700 !important;
            }
        }
    </style>
    <div id="floatingCheckoutWrap" class="floating-checkout-wrap {{ $cartInitialCount > 0 ? 'is-visible' : '' }}" style="{{ $cartInitialCount > 0 ? '' : 'display: none !important;' }}" aria-live="polite">
        <a href="{{ route('checkout.index') }}" class="floating-checkout-btn" id="floatingCheckoutBtn" title="{{ __('Checkout') }}">
            <div class="floating-checkout-icon-box">
                <i class="fas fa-shopping-bag"></i>
                <span class="floating-checkout-badge" id="floatingCheckoutCount">{{ $cartInitialCount }}</span>
            </div>
            <span class="floating-checkout-label">{{ __('Checkout') }}</span>
            <span class="floating-checkout-arrow-box">
                <i class="fas {{ app()->getLocale() === 'ar' ? 'fa-arrow-left' : 'fa-arrow-right' }}"></i>
            </span>
        </a>
    </div>
    @endif

    @include('frontend.partials.footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script>
        @if(setting('frontend_enable_animations'))
        if (typeof AOS !== 'undefined') {
            AOS.init({
                duration: 800,
                once: true,
                offset: 100
            });
        }
        @endif

        // Mini Cart & Cart Page Functions
        window.updateFloatingCheckout = function(count, total) {
            const wrap = document.getElementById('floatingCheckoutWrap');
            const badge = document.getElementById('floatingCheckoutCount');
            const numCount = parseInt(count) || 0;

            if (badge) {
                badge.textContent = numCount;
            }

            if (wrap) {
                if (numCount > 0) {
                    wrap.style.display = '';
                    wrap.classList.add('is-visible');
                    wrap.classList.add('pulse-anim');
                    setTimeout(() => wrap.classList.remove('pulse-anim'), 600);
                } else {
                    wrap.classList.remove('is-visible');
                    wrap.style.display = 'none';
                }
            }
        };

        // Detect floating WhatsApp to prevent overlap on mobile
        function checkFloatingOffsets() {
            if (document.querySelector('.whatsapp-float')) {
                document.body.classList.add('has-whatsapp-float');
            }
        }

        function initFloatingCheckoutSync() {
            const wrap = document.getElementById('floatingCheckoutWrap');
            const countEl = document.getElementById('floatingCheckoutCount');
            const count = countEl ? (parseInt(countEl.textContent) || 0) : 0;
            
            // Initial sync: hide if cart has 0 items
            if (wrap) {
                if (count <= 0) {
                    wrap.classList.remove('is-visible');
                    wrap.style.display = 'none';
                } else {
                    wrap.style.display = '';
                    wrap.classList.add('is-visible');
                }
            }

            // Hide floating button whenever miniCart drawer is open or opening
            const miniCartEl = document.getElementById('miniCart');
            if (miniCartEl) {
                const hideFloating = function() {
                    document.body.classList.add('cart-open');
                    if (wrap) wrap.classList.add('cart-drawer-open');
                };
                const restoreFloating = function() {
                    document.body.classList.remove('cart-open');
                    if (wrap) wrap.classList.remove('cart-drawer-open');
                };

                miniCartEl.addEventListener('show.bs.offcanvas', hideFloating);
                miniCartEl.addEventListener('shown.bs.offcanvas', hideFloating);
                miniCartEl.addEventListener('hide.bs.offcanvas', restoreFloating);
                miniCartEl.addEventListener('hidden.bs.offcanvas', restoreFloating);
            }
        }

        function initFloatingCheckoutClick() {
            const checkoutBtn = document.getElementById('floatingCheckoutBtn');
            if (checkoutBtn) {
                checkoutBtn.addEventListener('click', function(e) {
                    const countEl = document.getElementById('floatingCheckoutCount');
                    const count = countEl ? (parseInt(countEl.textContent) || 0) : 0;
                    if (count === 0) {
                        e.preventDefault();
                        const miniCartEl = document.getElementById('miniCart');
                        if (miniCartEl && typeof bootstrap !== 'undefined' && bootstrap.Offcanvas) {
                            const bsOffcanvas = bootstrap.Offcanvas.getOrCreateInstance(miniCartEl);
                            bsOffcanvas.show();
                        } else {
                            window.location.href = "{{ route('cart.index') }}";
                        }
                    }
                });
            }
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                checkFloatingOffsets();
                initFloatingCheckoutSync();
                initFloatingCheckoutClick();
            });
        } else {
            checkFloatingOffsets();
            initFloatingCheckoutSync();
            initFloatingCheckoutClick();
        }

        window.addToCart = function(productId, quantity = 1, triggerEl = null) {
            let originalHtml = '';
            let btn = triggerEl;
            if (!btn && typeof event !== 'undefined' && event && event.currentTarget) {
                btn = event.currentTarget;
            }
            if (!btn) {
                btn = document.querySelector(`button[onclick*="addToCart(${productId})"]`);
            }
            if (btn) {
                originalHtml = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            }

            return fetch(`{{ url('/cart/add') }}/${productId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ quantity: parseInt(quantity) || 1 })
            })
            .then(async response => {
                const data = await response.json();
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-check text-white"></i>';
                    setTimeout(() => { btn.innerHTML = originalHtml; }, 1500);
                }
                if (!response.ok || !data.success) {
                    throw new Error(data.message || '{{ __('Error adding to cart') }}');
                }

                // Update both desktop and mobile cart count badges
                ['header-cart-count', 'header-cart-count-mobile'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el && data.cartCount !== undefined) el.textContent = data.cartCount;
                });

                // Update floating checkout button
                if (typeof window.updateFloatingCheckout === 'function') {
                    window.updateFloatingCheckout(data.cartCount, data.cartTotal);
                }

                // Refresh mini-cart content
                if (typeof refreshMiniCart === 'function') {
                    refreshMiniCart();
                }

                // Feedback toast
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: data.message || '{{ __('Equipment added to cart!') }}',
                    showConfirmButton: false,
                    timer: 2200,
                    background: '#1A1A1A',
                    color: '#ffffff'
                });

                return data;
            })
            .catch(err => {
                console.error(err);
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: err.message || '{{ __('Cannot add to cart.') }}',
                    showConfirmButton: false,
                    timer: 3000
                });
            });
        };

        function changeCartQty(id, delta) {
            const inputs = document.querySelectorAll(`[id="cart-item-qty-${id}"], [data-cart-qty="${id}"]`);
            let currentQty = 1;
            if (inputs.length > 0) {
                currentQty = parseInt(inputs[0].value) || 1;
            } else {
                const input = document.getElementById('cart-item-qty-' + id);
                if (input) currentQty = parseInt(input.value) || 1;
            }
            const newQty = currentQty + delta;
            updateQty(id, newQty);
        }

        function updateQty(id, qty) {
            if(qty < 1) {
                removeItem(id);
                return;
            }
            
            fetch('{{ route('cart.update', [], false) }}', {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ id, quantity: qty })
            })
            .then(response => {
                if (!response.ok) {
                    return response.json().then(err => { throw new Error(err.message || @json(__('Update error'))); });
                }
                return response.json();
            })
            .then(data => {
                // Update both desktop and mobile cart count badges
                const updateCartBadges = (count) => {
                    ['header-cart-count', 'header-cart-count-mobile'].forEach(bId => {
                        const el = document.getElementById(bId);
                        if (el && count !== undefined) el.textContent = count;
                    });
                };
                updateCartBadges(data.cartCount);

                // Update floating checkout button
                if (typeof window.updateFloatingCheckout === 'function') {
                    window.updateFloatingCheckout(data.cartCount, data.cartTotal);
                }

                // Update /cart page elements (both desktop table and mobile cards)
                document.querySelectorAll(`[id="cart-item-qty-${id}"], [data-cart-qty="${id}"]`).forEach(el => {
                    el.value = data.quantity;
                });
                document.querySelectorAll(`[id="cart-item-total-${id}"], [data-cart-total="${id}"]`).forEach(el => {
                    if (data.itemTotal) el.textContent = data.itemTotal;
                });
                document.querySelectorAll('#cart-summary-subtotal, .cart-summary-subtotal').forEach(el => {
                    if (data.cartTotal) el.textContent = data.cartTotal;
                });
                document.querySelectorAll('#cart-summary-total, .cart-summary-total, .cart-bottom-bar-total').forEach(el => {
                    if (data.cartTotal) el.textContent = data.cartTotal;
                });

                // Refresh mini-cart content
                refreshMiniCart();
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: error.message || '{{ __('Error updating cart') }}',
                    showConfirmButton: false,
                    timer: 2500
                });
            });
        }

        function removeItem(id) {
            Swal.fire({
                title: '{{ __('Remove from cart?') }}',
                text: "{{ __('Do you want to remove this item?') }}",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#B8322C',
                cancelButtonColor: '#6b7280',
                confirmButtonText: '{{ __('Yes, remove!') }}',
                cancelButtonText: '{{ __('Cancel') }}'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('{{ route('cart.remove', [], false) }}', {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ id })
                    })
                    .then(response => response.json())
                    .then(data => {
                        // Update both desktop and mobile cart count badges
                        ['header-cart-count', 'header-cart-count-mobile'].forEach(bId => {
                            const el = document.getElementById(bId);
                            if (el && data.cartCount !== undefined) el.textContent = data.cartCount;
                        });

                        // Update floating checkout button
                        if (typeof window.updateFloatingCheckout === 'function') {
                            window.updateFloatingCheckout(data.cartCount, data.cartTotal);
                        }

                        // If on /cart page, remove the row or reload if empty (desktop and mobile)
                        const rows = document.querySelectorAll(`[id="cart-row-${id}"], [data-cart-row="${id}"]`);
                        if (rows.length > 0) {
                            rows.forEach(row => {
                                row.style.transition = 'opacity 0.25s, transform 0.25s';
                                row.style.opacity = '0';
                                row.style.transform = 'scale(0.95)';
                            });
                            setTimeout(() => {
                                rows.forEach(row => row.remove());
                                const remaining = document.querySelectorAll('[id^="cart-row-"], [data-cart-row]');
                                if (data.isEmpty || remaining.length === 0) {
                                    window.location.reload();
                                }
                            }, 250);
                        }
                        document.querySelectorAll('#cart-summary-subtotal, .cart-summary-subtotal').forEach(el => {
                            if (data.cartTotal) el.textContent = data.cartTotal;
                        });
                        document.querySelectorAll('#cart-summary-total, .cart-summary-total, .cart-bottom-bar-total').forEach(el => {
                            if (data.cartTotal) el.textContent = data.cartTotal;
                        });

                        // Refresh mini-cart content
                        refreshMiniCart();
                        
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: '{{ __('Item removed!') }}',
                            showConfirmButton: false,
                            timer: 2000,
                            background: '#1A1A1A',
                            color: '#fff'
                        });
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'error',
                            title: '{{ __('Error removing item') }}',
                            showConfirmButton: false,
                            timer: 2500
                        });
                    });
                }
            });
        }

        // Refresh mini-cart content dynamically
        function refreshMiniCart() {
            fetch('{{ route('cart.mini', [], false) }}', {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.text())
            .then(html => {
                const miniCartContainer = document.getElementById('mini-cart-items');
                if(miniCartContainer) {
                    miniCartContainer.innerHTML = html;
                }
                // Also update the footer section if cart has items
                const cartOffcanvas = document.getElementById('miniCart');
                if(cartOffcanvas) {
                    // Fetch full mini-cart to get updated footer
                    fetch('{{ route('cart.miniFooter', [], false) }}', {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .then(r => r.text())
                    .then(footerHtml => {
                        const existingFooter = cartOffcanvas.querySelector('.border-top.p-4.bg-white');
                        if(existingFooter && footerHtml.trim()) {
                            existingFooter.outerHTML = footerHtml;
                        } else if(!existingFooter && footerHtml.trim()) {
                            // Append footer if it didn't exist before
                            cartOffcanvas.querySelector('.offcanvas-body').insertAdjacentHTML('beforeend', footerHtml);
                        } else if(existingFooter && !footerHtml.trim()) {
                            existingFooter.remove();
                        }
                    })
                    .catch(console.error);
                }
            })
            .catch(console.error);
        }

        // Mobile Navbar & Category Dropdown Handling
        function initMobileNavbar() {
            const navbarMain = document.getElementById('navbarMain');
            const toggler = document.getElementById('navbarMainToggler');
            const dropdownItem = document.querySelector('.nav-item-dropdown');
            const chevron = document.querySelector('.nav-chevron-icon');

            if (dropdownItem && chevron) {
                chevron.addEventListener('click', function(e) {
                    if (window.innerWidth < 992) {
                        e.preventDefault();
                        e.stopPropagation();
                        dropdownItem.classList.toggle('mobile-open');
                    }
                });
            }

            if (navbarMain && toggler) {
                navbarMain.addEventListener('show.bs.collapse', function() {
                    toggler.setAttribute('aria-expanded', 'true');
                    const miniCartEl = document.getElementById('miniCart');
                    if (miniCartEl && typeof bootstrap !== 'undefined') {
                        const bsOffcanvas = bootstrap.Offcanvas.getInstance(miniCartEl);
                        if (bsOffcanvas) bsOffcanvas.hide();
                    }
                });

                navbarMain.addEventListener('hide.bs.collapse', function() {
                    toggler.setAttribute('aria-expanded', 'false');
                    if (dropdownItem) {
                        dropdownItem.classList.remove('mobile-open');
                    }
                });

                document.addEventListener('click', function(e) {
                    if (window.innerWidth < 992 && navbarMain.classList.contains('show')) {
                        const isInside = navbarMain.contains(e.target) || toggler.contains(e.target);
                        if (!isInside && typeof bootstrap !== 'undefined') {
                            const bsCollapse = bootstrap.Collapse.getInstance(navbarMain);
                            if (bsCollapse) bsCollapse.hide();
                        }
                    }
                });
            }
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initMobileNavbar);
        } else {
            initMobileNavbar();
        }

        // Dynamic Navbar Live Search
        function initNavbarLiveSearch() {
            const form = document.getElementById('headerSearchForm');
            const input = document.getElementById('headerSearchInput');
            const clearBtn = document.getElementById('headerSearchClear');
            const dropdown = document.getElementById('headerSearchDropdown');
            const tagsBox = document.getElementById('headerSearchTags');
            const resultsList = document.getElementById('headerSearchResultsList');
            const emptyBox = document.getElementById('headerSearchEmpty');
            const footerBox = document.getElementById('headerSearchFooter');
            const viewAllLink = document.getElementById('headerSearchViewAll');
            const countBadge = document.getElementById('headerSearchCountBadge');
            const spinner = document.querySelector('.search-spinner');
            const defaultIcon = document.querySelector('.search-icon-default');

            if (!form || !input || !dropdown) return;

            let debounceTimer = null;
            let currentAbortController = null;
            const searchCache = new Map();
            let selectedIndex = -1;

            function showSpinner(show) {
                if (spinner && defaultIcon) {
                    if (show) {
                        spinner.classList.remove('d-none');
                        defaultIcon.classList.add('d-none');
                    } else {
                        spinner.classList.add('d-none');
                        defaultIcon.classList.remove('d-none');
                    }
                }
            }

            function escapeHtml(str) {
                if (!str) return '';
                return String(str).replace(/[&<>"']/g, function(m) {
                    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
                });
            }

            function highlightText(text, query) {
                if (!query || !text) return escapeHtml(text);
                const escapedQuery = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                const regex = new RegExp('(' + escapedQuery + ')', 'gi');
                return escapeHtml(text).replace(regex, '<mark class="search-highlight">$1</mark>');
            }

            function openDropdown() {
                dropdown.classList.remove('d-none');
            }

            function closeDropdown() {
                dropdown.classList.add('d-none');
                selectedIndex = -1;
            }

            function updateClearButton() {
                if (clearBtn) {
                    if (input.value.trim().length > 0) {
                        clearBtn.classList.remove('d-none');
                    } else {
                        clearBtn.classList.add('d-none');
                    }
                }
            }

            function renderResults(data, query) {
                showSpinner(false);
                tagsBox.classList.add('d-none');
                selectedIndex = -1;

                const hasCategories = data.categories && data.categories.length > 0;
                const hasProducts = data.products && data.products.length > 0;

                if (!hasCategories && !hasProducts) {
                    resultsList.innerHTML = '';
                    resultsList.classList.add('d-none');
                    emptyBox.classList.remove('d-none');
                    const emptyQueryText = emptyBox.querySelector('.empty-query-text');
                    if (emptyQueryText) emptyQueryText.textContent = query;
                    footerBox.classList.add('d-none');
                    openDropdown();
                    return;
                }

                emptyBox.classList.add('d-none');
                resultsList.classList.remove('d-none');

                let html = '';

                // Category proposals if any
                if (hasCategories) {
                    html += `
                        <div class="search-section-label px-3 pt-3 pb-1">
                            <i class="fas fa-th-large me-1 text-danger"></i> {{ strtoupper(__('Matching Categories')) }}
                        </div>
                        <div class="search-category-suggestions px-2 pb-2">
                    `;
                    data.categories.forEach(cat => {
                        html += `
                            <a href="${cat.url}" class="search-cat-item">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="search-cat-icon"><i class="fas fa-arrow-right text-danger"></i></span>
                                    <span class="search-cat-text">{{ __('In') }} <strong>${highlightText(cat.name, query)}</strong></span>
                                </div>
                                <span class="badge bg-light text-muted border">${cat.count} {{ __('refs.') }}</span>
                            </a>
                        `;
                    });
                    html += `</div>`;
                }

                // Products proposals
                if (hasProducts) {
                    html += `
                        <div class="search-section-label px-3 pt-2 pb-1 ${hasCategories ? 'border-top' : ''}">
                            <i class="fas fa-camera me-1 text-danger"></i> {{ strtoupper(__('Equipment & Models')) }} (${data.count || data.products.length})
                        </div>
                    `;
                    data.products.forEach((p, idx) => {
                        const priceHtml = p.is_sale 
                            ? `<span class="search-result-price">${escapeHtml(p.sale_price)}</span> <span class="search-result-price-old">${escapeHtml(p.price)}</span>`
                            : `<span class="search-result-price">${escapeHtml(p.price)}</span>`;

                        const stockHtml = p.in_stock 
                            ? `<span class="search-result-stock">{{ __('In stock') }}</span>`
                            : `<span class="search-result-stock out">{{ __('Out of stock') }}</span>`;

                        html += `
                            <a href="${p.url}" class="search-result-item" data-index="${idx}">
                                <img src="${p.image}" alt="${escapeHtml(p.name)}" class="search-result-thumb" loading="lazy">
                                <div class="search-result-info">
                                    <div class="search-result-cat">${escapeHtml(p.category)}</div>
                                    <div class="search-result-name">${highlightText(p.name, query)}</div>
                                    <div class="search-result-meta">
                                        ${priceHtml}
                                        ${stockHtml}
                                    </div>
                                </div>
                                <div class="search-result-arrow">
                                    <i class="fas fa-chevron-right"></i>
                                </div>
                            </a>
                        `;
                    });
                }

                resultsList.innerHTML = html;

                if (footerBox && viewAllLink) {
                    viewAllLink.href = data.all_url || `{{ route('shop.index', [], false) }}?q=${encodeURIComponent(query)}`;
                    if (countBadge) countBadge.textContent = data.count || (data.products ? data.products.length : 0);
                    footerBox.classList.remove('d-none');
                }

                openDropdown();
            }

            function fetchLiveSearch(query) {
                if (searchCache.has(query)) {
                    renderResults(searchCache.get(query), query);
                    return;
                }

                if (currentAbortController) {
                    currentAbortController.abort();
                }
                currentAbortController = new AbortController();

                showSpinner(true);

                fetch(`{{ route('shop.search.live', [], false) }}?q=${encodeURIComponent(query)}`, {
                    signal: currentAbortController.signal,
                    headers: { 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    searchCache.set(query, data);
                    renderResults(data, query);
                })
                .catch(err => {
                    if (err.name !== 'AbortError') {
                        console.error('Search error:', err);
                        showSpinner(false);
                    }
                });
            }

            // Input typing listener with debounce
            input.addEventListener('input', function() {
                const query = input.value.trim();
                updateClearButton();

                if (debounceTimer) clearTimeout(debounceTimer);

                if (query.length === 0) {
                    showSpinner(false);
                    resultsList.innerHTML = '';
                    resultsList.classList.add('d-none');
                    emptyBox.classList.add('d-none');
                    footerBox.classList.add('d-none');
                    tagsBox.classList.remove('d-none');
                    openDropdown();
                    return;
                }

                debounceTimer = setTimeout(() => {
                    fetchLiveSearch(query);
                }, 150);
            });

            // Focus event
            input.addEventListener('focus', function() {
                updateClearButton();
                const query = input.value.trim();
                if (query.length === 0) {
                    tagsBox.classList.remove('d-none');
                    resultsList.classList.add('d-none');
                    emptyBox.classList.add('d-none');
                    footerBox.classList.add('d-none');
                    openDropdown();
                } else {
                    fetchLiveSearch(query);
                }
            });

            // Clear button click
            if (clearBtn) {
                clearBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    input.value = '';
                    updateClearButton();
                    resultsList.innerHTML = '';
                    resultsList.classList.add('d-none');
                    emptyBox.classList.add('d-none');
                    footerBox.classList.add('d-none');
                    tagsBox.classList.remove('d-none');
                    openDropdown();
                    input.focus();
                });
            }

            // Quick suggestion tags click
            dropdown.addEventListener('click', function(e) {
                const chip = e.target.closest('.search-tag-chip');
                if (chip) {
                    e.preventDefault();
                    const term = chip.getAttribute('data-search');
                    if (term) {
                        input.value = term;
                        updateClearButton();
                        input.focus();
                        fetchLiveSearch(term);
                    }
                }
            });

            // Keyboard navigation (Arrow keys, Escape, Enter)
            input.addEventListener('keydown', function(e) {
                if (dropdown.classList.contains('d-none')) return;

                const items = resultsList.querySelectorAll('.search-cat-item, .search-result-item');
                if (e.key === 'ArrowDown') {
                    if (items.length > 0) {
                        e.preventDefault();
                        selectedIndex = (selectedIndex + 1) % items.length;
                        highlightSelectedItem(items);
                    }
                } else if (e.key === 'ArrowUp') {
                    if (items.length > 0) {
                        e.preventDefault();
                        selectedIndex = (selectedIndex - 1 + items.length) % items.length;
                        highlightSelectedItem(items);
                    }
                } else if (e.key === 'Enter') {
                    if (selectedIndex >= 0 && items[selectedIndex]) {
                        e.preventDefault();
                        window.location.href = items[selectedIndex].href;
                    }
                } else if (e.key === 'Escape') {
                    closeDropdown();
                }
            });

            function highlightSelectedItem(items) {
                items.forEach((item, idx) => {
                    if (idx === selectedIndex) {
                        item.classList.add('selected');
                        item.scrollIntoView({ block: 'nearest' });
                    } else {
                        item.classList.remove('selected');
                    }
                });
            }

            // Close on click outside
            document.addEventListener('click', function(e) {
                if (!form.contains(e.target)) {
                    closeDropdown();
                }
            });
        }

        // Pro Mobile Full-Screen Search Handler
        function initProMobileSearch() {
            const overlay = document.getElementById('proMobileSearchOverlay');
            const triggerHeader = document.getElementById('mobileSearchTriggerBtn');
            const triggerInMenu = document.getElementById('inMenuSearchTrigger');
            const closeBtn = document.getElementById('proMobileSearchCloseBtn');
            const input = document.getElementById('proMobileSearchInput');
            const clearBtn = document.getElementById('proMobileSearchClear');
            const suggestionsBox = document.getElementById('proMobileSearchSuggestions');
            const resultsBox = document.getElementById('proMobileSearchResults');
            const emptyBox = document.getElementById('proMobileSearchEmpty');
            const footerBox = document.getElementById('proMobileSearchFooter');
            const viewAllLink = document.getElementById('proMobileSearchViewAll');
            const countBadge = document.getElementById('proMobileSearchCount');
            const spinner = overlay ? overlay.querySelector('.pro-icon-spinner') : null;
            const defaultIcon = overlay ? overlay.querySelector('.pro-icon-default') : null;

            if (!overlay || !input) return;

            let debounceTimer = null;
            let currentAbort = null;
            const mobileCache = new Map();

            function showSpinner(show) {
                if (spinner && defaultIcon) {
                    if (show) {
                        spinner.classList.remove('d-none');
                        defaultIcon.classList.add('d-none');
                    } else {
                        spinner.classList.add('d-none');
                        defaultIcon.classList.remove('d-none');
                    }
                }
            }

            function escapeHtml(str) {
                if (!str) return '';
                return String(str).replace(/[&<>"']/g, function(m) {
                    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
                });
            }

            function highlightText(text, query) {
                if (!query || !text) return escapeHtml(text);
                const escapedQuery = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                const regex = new RegExp('(' + escapedQuery + ')', 'gi');
                return escapeHtml(text).replace(regex, '<mark class="search-highlight">$1</mark>');
            }

            function openOverlay(initialQuery = '') {
                // If navbar is open on mobile, collapse it
                const navbarCollapse = document.getElementById('navbarMain');
                if (navbarCollapse && navbarCollapse.classList.contains('show')) {
                    const bsCollapse = bootstrap.Collapse.getInstance(navbarCollapse);
                    if (bsCollapse) bsCollapse.hide();
                }

                document.body.classList.add('pro-mobile-search-open');
                overlay.classList.add('active');

                if (initialQuery) {
                    input.value = initialQuery;
                    updateClear();
                    fetchMobileSearch(initialQuery);
                } else if (input.value.trim().length > 0) {
                    updateClear();
                    fetchMobileSearch(input.value.trim());
                } else {
                    showSuggestions();
                }

                setTimeout(() => {
                    input.focus();
                }, 180);
            }

            function closeOverlay() {
                overlay.classList.remove('active');
                document.body.classList.remove('pro-mobile-search-open');
            }

            function updateClear() {
                if (clearBtn) {
                    if (input.value.trim().length > 0) {
                        clearBtn.classList.remove('d-none');
                    } else {
                        clearBtn.classList.add('d-none');
                    }
                }
            }

            function showSuggestions() {
                showSpinner(false);
                suggestionsBox.classList.remove('d-none');
                resultsBox.classList.add('d-none');
                emptyBox.classList.add('d-none');
                footerBox.classList.add('d-none');
                resultsBox.innerHTML = '';
            }

            function renderMobileResults(data, query) {
                showSpinner(false);
                suggestionsBox.classList.add('d-none');

                const hasCats = data.categories && data.categories.length > 0;
                const hasProds = data.products && data.products.length > 0;

                if (!hasCats && !hasProds) {
                    resultsBox.innerHTML = '';
                    resultsBox.classList.add('d-none');
                    emptyBox.classList.remove('d-none');
                    const emptyQ = emptyBox.querySelector('.pro-empty-query');
                    if (emptyQ) emptyQ.textContent = query;
                    footerBox.classList.add('d-none');
                    return;
                }

                emptyBox.classList.add('d-none');
                resultsBox.classList.remove('d-none');

                let html = '';

                // Matching Category Proposals
                if (hasCats) {
                    html += `
                        <div class="pro-section-title mb-2">
                            <i class="fas fa-th-large text-danger me-1"></i> {{ strtoupper(__('Matching Categories')) }}
                        </div>
                    `;
                    data.categories.forEach(cat => {
                        html += `
                            <a href="${cat.url}" class="pro-cat-match-card">
                                <div class="pro-cat-match-left">
                                    <span class="pro-cat-match-icon"><i class="fas fa-arrow-right"></i></span>
                                    <span class="pro-cat-match-title">{{ __('In') }} <strong>${highlightText(cat.name, query)}</strong></span>
                                </div>
                                <span class="badge bg-light text-muted border">${cat.count} {{ __('refs.') }}</span>
                            </a>
                        `;
                    });
                }

                // Matching Products
                if (hasProds) {
                    html += `
                        <div class="pro-section-title mt-3 mb-2">
                            <i class="fas fa-camera text-danger me-1"></i> {{ strtoupper(__('Equipment & Models')) }} (${data.count || data.products.length})
                        </div>
                    `;
                    data.products.forEach(p => {
                        const priceHtml = p.is_sale 
                            ? `<span class="pro-result-price">${escapeHtml(p.sale_price)}</span> <span class="pro-result-price-old">${escapeHtml(p.price)}</span>`
                            : `<span class="pro-result-price">${escapeHtml(p.price)}</span>`;

                        const stockHtml = p.in_stock 
                            ? `<span class="pro-result-stock">{{ __('In stock') }}</span>`
                            : `<span class="pro-result-stock out">{{ __('Out of stock') }}</span>`;

                        html += `
                            <a href="${p.url}" class="pro-result-card">
                                <img src="${p.image}" alt="${escapeHtml(p.name)}" class="pro-result-thumb" loading="lazy">
                                <div class="pro-result-info">
                                    <span class="pro-result-cat">${escapeHtml(p.category)}</span>
                                    <div class="pro-result-title">${highlightText(p.name, query)}</div>
                                    <div class="pro-result-price-row">
                                        ${priceHtml}
                                        ${stockHtml}
                                    </div>
                                </div>
                                <div class="pro-result-arrow">
                                    <i class="fas fa-chevron-right"></i>
                                </div>
                            </a>
                        `;
                    });
                }

                resultsBox.innerHTML = html;

                if (footerBox && viewAllLink) {
                    viewAllLink.href = data.all_url || `{{ route('shop.index', [], false) }}?q=${encodeURIComponent(query)}`;
                    if (countBadge) countBadge.textContent = data.count || (data.products ? data.products.length : 0);
                    footerBox.classList.remove('d-none');
                }
            }

            function fetchMobileSearch(query) {
                if (mobileCache.has(query)) {
                    renderMobileResults(mobileCache.get(query), query);
                    return;
                }

                if (currentAbort) currentAbort.abort();
                currentAbort = new AbortController();

                showSpinner(true);

                fetch(`{{ route('shop.search.live', [], false) }}?q=${encodeURIComponent(query)}`, {
                    signal: currentAbort.signal,
                    headers: { 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    mobileCache.set(query, data);
                    renderMobileResults(data, query);
                })
                .catch(err => {
                    if (err.name !== 'AbortError') {
                        console.error('Search error:', err);
                        showSpinner(false);
                    }
                });
            }

            // Input event listener
            input.addEventListener('input', function() {
                const query = input.value.trim();
                updateClear();

                if (debounceTimer) clearTimeout(debounceTimer);

                if (query.length === 0) {
                    showSuggestions();
                    return;
                }

                debounceTimer = setTimeout(() => {
                    fetchMobileSearch(query);
                }, 150);
            });

            // Clear button
            if (clearBtn) {
                clearBtn.addEventListener('click', function() {
                    input.value = '';
                    updateClear();
                    showSuggestions();
                    input.focus();
                });
            }

            // Chip click listeners inside overlay (popular tags + empty state tags)
            overlay.addEventListener('click', function(e) {
                const chip = e.target.closest('.pro-tag-chip');
                if (chip) {
                    e.preventDefault();
                    const q = chip.getAttribute('data-query');
                    if (q) {
                        input.value = q;
                        updateClear();
                        fetchMobileSearch(q);
                    }
                }
            });

            // Close button
            if (closeBtn) {
                closeBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    closeOverlay();
                });
            }

            // Open triggers
            if (triggerHeader) {
                triggerHeader.addEventListener('click', function(e) {
                    e.preventDefault();
                    openOverlay();
                });
            }
            if (triggerInMenu) {
                triggerInMenu.addEventListener('click', function(e) {
                    e.preventDefault();
                    openOverlay();
                });
            }

            // Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && overlay.classList.contains('active')) {
                    closeOverlay();
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                initNavbarLiveSearch();
                initProMobileSearch();
            });
        } else {
            initNavbarLiveSearch();
            initProMobileSearch();
        }
    </script>
    @stack('scripts')

    <!-- Custom Body End Codes -->
    @php
        $bodyEndCodes = \App\Models\CustomCode::where('is_active', true)
            ->where('position', 'body_end')
            ->orderBy('priority', 'desc')
            ->get();
    @endphp
    @foreach($bodyEndCodes as $code)
        @if($code->type == 'css')
            <style>{!! $code->content !!}</style>
        @elseif($code->type == 'js')
            <script>{!! $code->content !!}</script>
        @else
            {!! $code->content !!}
        @endif
    @endforeach
    @if(app()->getLocale() === 'ar')
        @include('partials.validation-i18n')
    @endif
</body>
</html>
