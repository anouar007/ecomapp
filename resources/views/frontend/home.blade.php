@extends('layouts.frontend')

@section('meta_title', setting('app_name', 'cameralik') . ' — ' . __('Matériel Photo, Vidéo, Caméras & Drones au Maroc'))
@section('meta_description', __('Votre référence au Maroc pour le matériel photo & vidéo professionnel — Caméras Sony, Canon, drones & stabilisateurs DJI, optiques et éclairage studio.'))

@section('content')
@php
    $featuredTabCats = collect($featuredProducts ?? [])
        ->map(fn($p) => $p->productCategory)
        ->filter()
        ->unique('id')
        ->take(4)
        ->values();

    $waNumberClean = preg_replace('/[^0-9]/', '', setting('social_whatsapp', '+212629035777'));
    if (empty($waNumberClean)) {
        $waNumberClean = '212629035777';
    }
@endphp

{{-- =========================================================================
     1. HERO SECTION — PRO FULL-BLEED CATEGORY SLIDER
     ========================================================================= --}}
@php
    $heroCategories = \App\Models\Category::where('status', 'active')
        ->whereNotIn('slug', ['general', 'test-cat'])
        ->withCount(['products' => fn($q) => $q->where('status', 'active')])
        ->orderBy('sort_order', 'asc')
        ->orderBy('name', 'asc')
        ->get();

    $heroProBanners = [
        'camera'                      => 'images/camera/slide_camera.jpg',
        'objectifs'                   => 'images/camera/slide_lenses.jpg',
        'lenses'                      => 'images/camera/slide_lenses.jpg',
        'lumieres-materiel-de-studio' => 'images/camera/banner_studio_lighting.jpg',
        'son'                         => 'images/camera/banner_mic_sound.jpg',
        'stabilisateurs'              => 'images/camera/banner_osmo_pocket.jpg',
        'sacs-de-camera'              => 'images/camera/slide_bags.jpg',
        'trepieds'                    => 'images/camera/slide_tripods.jpg',
        'batterie-chargeur'           => 'images/camera/slide_batteries.jpg',
        'carte-memoire-lecteur'       => 'images/camera/slide_memory.jpg',
        'accessoires'                 => 'images/camera/slide_accessoires.jpg',
        'materiel-de-podcast'         => 'images/camera/banner_mic_sound.jpg',
        'filtres-nd-cpl-polarise'     => 'images/camera/slide_nd_filters.jpg',
        'matte-box'                   => 'images/camera/slide_filters.jpg',
        'accessoires-insta360'        => 'images/camera/slide_insta360.jpg',
        'kit-de-nettoyage'            => 'images/camera/slide_cleaning.jpg',
        'gear'                        => 'images/camera/slide_gear.jpg',
        'occasion'                    => 'images/camera/slide_camera.jpg',
    ];
@endphp

<section class="wina-hero-section">
    <div class="clk-wrap">
        <h1 class="visually-hidden">{{ setting('app_name', 'cameralik') }} — {{ __('Matériel Photo, Vidéo, Caméras & Drones au Maroc') }}</h1>

        <div class="clk-hero-pro">
            <div class="swiper wina-hero-swiper">
                <div class="swiper-wrapper">
                    @foreach($heroCategories as $hCat)
                        @php
                            $slideImgUrl = asset($heroProBanners[$hCat->slug] ?? 'images/camera/slide_camera.jpg');
                        @endphp
                        <div class="swiper-slide clk-hero-pro-slide">
                            <img src="{{ $slideImgUrl }}"
                                 alt="{{ $hCat->name }}"
                                 class="clk-hero-pro-bg"
                                 onerror="this.onerror=null; this.src='{{ asset('images/camera/slide_camera.jpg') }}';">
                            <div class="clk-hero-pro-vignette"></div>

                            <div class="clk-hero-pro-copy">
                                @if($hCat->products_count > 0)
                                    <span class="clk-hero-pro-pill">{{ $hCat->products_count }} {{ __('produits') }}</span>
                                @endif
                                <h2>{{ $hCat->name }}</h2>
                                <a href="{{ route('shop.index', ['category' => $hCat->slug]) }}" class="wina-btn-accent">
                                    <span>{{ __('Découvrir') }}</span>
                                    <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                <button type="button" class="clk-hero-pro-nav is-prev" aria-label="{{ __('Précédent') }}">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <button type="button" class="clk-hero-pro-nav is-next" aria-label="{{ __('Suivant') }}">
                    <i class="fas fa-chevron-right"></i>
                </button>
                <div class="wina-hero-pagination"></div>
            </div>
        </div>
    </div>
</section>

{{-- =========================================================================
     2. CATÉGORIES POPULAIRES (Clean Square Cards + Count Badge + Labels)
     ========================================================================= --}}
<section class="wina-cats-section" id="categories">
    <div class="clk-wrap">
        <div class="wina-sec-head">
            <div>
                <div class="clk-cat-eyebrow">
                    <span class="clk-cat-rec-dot" aria-hidden="true"></span>
                    <span>{{ __('SÉLECTION PAR RAYON') }}</span>
                </div>
                <h2 class="wina-sec-title">{{ __('Explorez l’univers photo & vidéo') }}</h2>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="clk-cat-frame-readout d-none d-md-inline-flex" id="clkCatReadout">01 / {{ str_pad(count($popularCategories), 2, '0', STR_PAD_LEFT) }}</span>
                <button type="button" class="wina-round-nav" id="winaCatPrev" aria-label="{{ __('Précédent') }}"><i class="fas fa-chevron-left"></i></button>
                <button type="button" class="wina-round-nav" id="winaCatNext" aria-label="{{ __('Suivant') }}"><i class="fas fa-chevron-right"></i></button>
                <a href="{{ route('shop.index') }}" class="wina-text-link d-none d-md-inline-flex ms-1">{{ __('Tout voir') }} →</a>
            </div>
        </div>

        <div class="swiper wina-cats-swiper">
            <div class="swiper-wrapper">
                @foreach($popularCategories as $cat)
                    @php
                        $catSlug = $cat['slug'] ?? '';
                        $catPhoto = $heroProBanners[$catSlug] ?? null;
                        $catImgSrc = $catPhoto ? asset($catPhoto) : ($cat['image'] ?? $cat['icon']);
                    @endphp
                    <div class="swiper-slide h-auto">
                        <a href="{{ $cat['url'] }}" class="wina-cat-item clk-vf-card {{ !empty($cat['highlight']) ? 'is-highlight' : '' }}">
                            <div class="clk-vf-media">
                                <img src="{{ $catImgSrc }}"
                                     alt="{{ $cat['title'] }}"
                                     loading="lazy"
                                     onerror="this.onerror=null; this.src='{{ asset('images/camera/slide_camera.jpg') }}';">
                                <div class="clk-vf-scrim"></div>
                                <span class="clk-vf-corner is-tl" aria-hidden="true"></span>
                                <span class="clk-vf-corner is-tr" aria-hidden="true"></span>
                                <span class="clk-vf-corner is-bl" aria-hidden="true"></span>
                                <span class="clk-vf-corner is-br" aria-hidden="true"></span>
                            </div>
                            <div class="wina-cat-info clk-vf-foot">
                                <span class="wina-cat-label">{{ $cat['title'] }}</span>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- =========================================================================
     3. NOTRE SÉLECTION DE PRODUITS (Clean Framed 5-Column Showcase)
     ========================================================================= --}}
<section class="wina-showcase-section" id="shop">
    <div class="clk-wrap">
        <div class="wina-showcase-box">
            <div class="wina-showcase-header">
                <div class="d-flex align-items-center gap-2.5">
                    <span class="wina-accent-bar"></span>
                    <h2 class="wina-sec-title mb-0">{{ setting('home_section_featured_title', __('Notre sélection de produits')) }}</h2>
                </div>

                <div class="wina-filter-bar">
                    @if($featuredTabCats->count() > 1)
                        <button type="button" class="wina-filter-pill is-active" data-wina-filter="all">{{ __('Tout') }}</button>
                        @foreach($featuredTabCats as $tCat)
                            <button type="button" class="wina-filter-pill" data-wina-filter="cat-{{ $tCat->id }}">{{ $tCat->name }}</button>
                        @endforeach
                    @endif
                    <a href="{{ route('shop.index') }}" class="wina-outline-accent-btn">
                        <span>{{ __('Voir tout le catalogue') }}</span>
                        <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </div>

            <div class="wina-grid-5" id="winaFeaturedGrid">
                @foreach($featuredProducts->take(10) as $product)
                    <div class="wina-grid-col" data-wina-cat="cat-{{ $product->category_id }}">
                        @include('frontend.partials.product_card_slider', ['product' => $product])
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- =========================================================================
     4. CINEMA SPOTLIGHT SLIDER + NOUVELLE ARRIVAGE + OCCASION + FEATURE CARDS
     ========================================================================= --}}
<section class="wina-mid-section">
    <div class="clk-wrap">
        <div class="clk-spot-main mb-4 mb-md-5">
            <div class="swiper clk-dash-swiper">
                <div class="swiper-wrapper">
                    @forelse($heroSlides as $slide)
                        <div class="swiper-slide clk-dash-slide">
                            <div class="clk-dash-media">
                                <div class="clk-dash-bg" style="background-image: url('{{ $slide->image_url }}');"></div>
                                <div class="clk-spot-overlay"></div>
                                <span class="clk-vf-corner is-tl" aria-hidden="true"></span>
                                <span class="clk-vf-corner is-tr" aria-hidden="true"></span>
                                <span class="clk-vf-corner is-bl" aria-hidden="true"></span>
                                <span class="clk-vf-corner is-br" aria-hidden="true"></span>

                                @if($slide->badge)
                                    <div class="clk-dash-badge">
                                        <span class="clk-dash-dot" aria-hidden="true"></span>
                                        <span>{{ $slide->badge }}</span>
                                    </div>
                                @endif
                            </div>

                            <div class="clk-spot-glass">
                                <h3 class="clk-dash-title">{{ $slide->title }}</h3>
                                @if($slide->description)
                                    <p class="clk-dash-desc">{{ $slide->description }}</p>
                                @endif
                                @if($slide->button_text)
                                    <span class="clk-dash-cta">
                                        <span>{{ $slide->button_text }}</span>
                                        <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                    </span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="swiper-slide clk-dash-slide">
                            <a href="{{ route('shop.index', ['q' => 'DJI Osmo 360']) }}" class="stretched-link" aria-label="DJI Osmo 360 All in One"></a>
                            <div class="clk-dash-media">
                                <div class="clk-dash-bg" style="background-image: url('{{ asset('images/camera/hero_winashop.jpg') }}');"></div>
                                <div class="clk-spot-overlay"></div>
                                <span class="clk-vf-corner is-tl" aria-hidden="true"></span>
                                <span class="clk-vf-corner is-tr" aria-hidden="true"></span>
                                <span class="clk-vf-corner is-bl" aria-hidden="true"></span>
                                <span class="clk-vf-corner is-br" aria-hidden="true"></span>

                                <div class="clk-dash-badge">
                                    <span class="clk-dash-dot" aria-hidden="true"></span>
                                    <span>{{ __('NOUVEAUTÉ EXCLUSIVE • DJI OSMO 360') }}</span>
                                </div>
                            </div>

                            <div class="clk-spot-glass">
                                <h3 class="clk-dash-title">DJI Osmo 360 All-In-One</h3>
                                <p class="clk-dash-desc">{{ __('Capteur 1 pouce, double optique 8K et stabilisation RockSteady 3.0.') }}</p>
                            </div>
                        </div>
                    @endforelse
                </div>

                <div class="clk-spot-controls">
                    <div class="clk-dash-pagination"></div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="clk-dash-nav is-prev" aria-label="{{ __('Diapositive précédente') }}">
                            <i class="fas fa-chevron-left" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="clk-dash-nav is-next" aria-label="{{ __('Diapositive suivante') }}">
                            <i class="fas fa-chevron-right" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        @if(isset($newArrivalProducts) && $newArrivalProducts->isNotEmpty())
        <div class="wina-catalog-block">
            <div class="wina-block-head">
                <div class="d-flex align-items-center gap-2.5">
                    <span class="wina-accent-bar"></span>
                    <h2 class="wina-sec-title mb-0">{{ setting('home_section_new_arrivals_title', __('Nouvelle Arrivage')) }}</h2>
                </div>
                <a href="{{ route('shop.index', ['sort' => 'newest']) }}" class="wina-text-link">
                    <span>{{ __('Voir tout') }}</span>
                    <i class="fas fa-chevron-right" aria-hidden="true"></i>
                </a>
            </div>

            <div class="wina-grid-5">
                @foreach($newArrivalProducts->take(5) as $product)
                    <div class="wina-grid-col">
                        @include('frontend.partials.product_card_slider', ['product' => $product])
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        @if(isset($occasionProducts) && $occasionProducts->isNotEmpty())
        <div class="wina-occasion-block">
            <div class="wina-block-head">
                <div class="d-flex align-items-center gap-2.5">
                    <span class="wina-accent-bar"></span>
                    <h2 class="wina-sec-title mb-0">{{ setting('home_section_occasion_title', __('Coin Occasion (Reconditionné & Garanti)')) }}</h2>
                </div>
                <a href="{{ route('shop.index', ['category' => 'occasion']) }}" class="wina-text-link">
                    <span>{{ __('Voir toutes les occasions') }}</span>
                    <i class="fas fa-chevron-right" aria-hidden="true"></i>
                </a>
            </div>

            <div class="wina-grid-5">
                @foreach($occasionProducts->take(5) as $product)
                    <div class="wina-grid-col">
                        @include('frontend.partials.product_card_slider', ['product' => $product])
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- 2 Dashboard-Managed Split Feature Containers ($heroSideTop & $heroSideBottom) under Coin Occasion --}}
        <div class="row g-3 mt-4">
            <div class="col-md-6">
                @php
                    $topImg   = $heroSideTop?->image_url ?? asset('images/camera/banner_osmo_pocket.jpg');
                    $topTag   = $heroSideTop?->badge ?? 'GIMBAL 4K COMPACT';
                    $topTitle = $heroSideTop?->title ?? 'DJI Osmo Pocket 3';
                    $topLink  = $heroSideTop?->link ?? route('shop.index', ['q' => 'Osmo Pocket']);
                    $topBtn   = $heroSideTop?->button_text ?? 'Acheter';
                @endphp
                <a href="{{ $topLink }}" class="clk-spot-card h-100">
                    <img src="{{ $topImg }}" alt="{{ $topTitle }}" class="clk-spot-card-bg" loading="lazy">
                    <div class="clk-spot-card-overlay"></div>
                    <div class="clk-spot-card-body">
                        @if($topTag)
                            <span class="clk-spot-tag">{{ $topTag }}</span>
                        @endif
                        <h3 class="clk-spot-card-title">{{ $topTitle }}</h3>
                        <span class="clk-spot-card-link">
                            <span>{{ $topBtn }}</span>
                            <i class="fas fa-arrow-right" aria-hidden="true"></i>
                        </span>
                    </div>
                </a>
            </div>
            <div class="col-md-6">
                @php
                    $botImg   = $heroSideBottom?->image_url ?? asset('images/camera/banner_godox_ad800.jpg');
                    $botTag   = $heroSideBottom?->badge ?? 'OUTDOOR FLASH 800W';
                    $botTitle = $heroSideBottom?->title ?? 'Godox AD800 Pro';
                    $botLink  = $heroSideBottom?->link ?? route('shop.index', ['q' => 'Godox AD800']);
                    $botBtn   = $heroSideBottom?->button_text ?? 'Découvrir';
                @endphp
                <a href="{{ $botLink }}" class="clk-spot-card h-100">
                    <img src="{{ $botImg }}" alt="{{ $botTitle }}" class="clk-spot-card-bg" loading="lazy">
                    <div class="clk-spot-card-overlay"></div>
                    <div class="clk-spot-card-body">
                        @if($botTag)
                            <span class="clk-spot-tag">{{ $botTag }}</span>
                        @endif
                        <h3 class="clk-spot-card-title">{{ $botTitle }}</h3>
                        <span class="clk-spot-card-link">
                            <span>{{ $botBtn }}</span>
                            <i class="fas fa-arrow-right" aria-hidden="true"></i>
                        </span>
                    </div>
                </a>
            </div>
        </div>
    </div>
</section>

{{-- =========================================================================
     7. 4 PILLARS OF REASSURANCE
     ========================================================================= --}}
<section class="wina-trust-section">
    <div class="clk-wrap">
        <div class="wina-trust-grid">
            <div class="wina-trust-card">
                <div class="wina-trust-ico is-accent">
                    {!! site_icon_html('icon_trust_1', 'fas fa-truck-fast', '', '', 20) !!}
                </div>
                <div>
                    <strong>{{ setting('trust_1_title', __('Livraison Express 24-48h')) }}</strong>
                    <p>{{ setting('trust_1_desc', __('Expédition rapide et sécurisée avec emballage renforcé anti-chocs dans tout le Maroc.')) }}</p>
                </div>
            </div>

            <div class="wina-trust-card">
                <div class="wina-trust-ico is-dark">
                    {!! site_icon_html('icon_trust_2', 'fas fa-shield-halved', '', '', 20) !!}
                </div>
                <div>
                    <strong>{{ setting('trust_2_title', __('100% Neuf & Scellé')) }}</strong>
                    <p>{{ setting('trust_2_desc', __('Matériel d\'origine constructeur sous garantie officielle avec SAV réactif à Casablanca.')) }}</p>
                </div>
            </div>

            <div class="wina-trust-card">
                <div class="wina-trust-ico is-accent">
                    {!! site_icon_html('icon_trust_3', 'fas fa-headset', '', '', 20) !!}
                </div>
                <div>
                    <strong>{{ setting('trust_3_title', __('Conseil Technique Pro')) }}</strong>
                    <p>{{ setting('trust_3_desc', __('Une équipe de vidéastes et photographes vous aide à choisir la configuration idéale.')) }}</p>
                </div>
            </div>

            <div class="wina-trust-card">
                <div class="wina-trust-ico is-green">
                    {!! site_icon_html('icon_trust_4', 'fas fa-file-invoice', '', '', 20) !!}
                </div>
                <div>
                    <strong>{{ setting('trust_4_title', __('Facture & Devis avec ICE')) }}</strong>
                    <p>{{ setting('trust_4_desc', __('Facturation conforme avec TVA 20%, devis proforma pour professionnels et dossiers INDH.')) }}</p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Swiper !== 'undefined') {
        if (document.querySelector('.wina-hero-swiper')) {
            new Swiper('.wina-hero-swiper', {
                slidesPerView: 1,
                loop: true,
                speed: 600,
                autoplay: {
                    delay: 4500,
                    disableOnInteraction: false,
                    pauseOnMouseEnter: true,
                },
                navigation: {
                    prevEl: '.clk-hero-pro-nav.is-prev',
                    nextEl: '.clk-hero-pro-nav.is-next',
                },
                pagination: {
                    el: '.wina-hero-pagination',
                    clickable: true,
                },
            });
        }

        const catSwiperEl = document.querySelector('.wina-cats-swiper');
        if (catSwiperEl) {
            const catTotal = {{ count($popularCategories) }};
            const catReadout = document.getElementById('clkCatReadout');

            const syncCatTelemetry = function (swiper) {
                if (catReadout) {
                    const current = Math.min(catTotal, (swiper.realIndex ?? swiper.activeIndex ?? 0) + 1);
                    catReadout.textContent = String(current).padStart(2, '0') + ' / ' + String(catTotal).padStart(2, '0');
                }
            };

            const catSwiper = new Swiper('.wina-cats-swiper', {
                slidesPerView: 2.35,
                spaceBetween: 10,
                loop: true,
                grabCursor: true,
                speed: 750,
                autoplay: {
                    delay: 2000,
                    disableOnInteraction: true,
                    pauseOnMouseEnter: true,
                },
                freeMode: {
                    enabled: true,
                    sticky: true,
                    momentumRatio: 0.75,
                    momentumVelocityRatio: 0.85,
                },
                mousewheel: {
                    forceToAxis: true,
                    sensitivity: 1,
                },
                navigation: {
                    prevEl: '#winaCatPrev',
                    nextEl: '#winaCatNext',
                },
                breakpoints: {
                    480: { slidesPerView: 3.5, spaceBetween: 10 },
                    768: { slidesPerView: 4.8, spaceBetween: 12 },
                    1024: { slidesPerView: 6.2, spaceBetween: 12 },
                    1280: { slidesPerView: 7.5, spaceBetween: 12 },
                },
                on: {
                    init: syncCatTelemetry,
                    slideChange: syncCatTelemetry,
                },
            });

            const stopCatAutoplay = function () {
                if (catSwiper && catSwiper.autoplay && catSwiper.autoplay.running) {
                    catSwiper.autoplay.stop();
                }
            };

            catSwiperEl.addEventListener('pointerdown', stopCatAutoplay, { passive: true });
            catSwiperEl.addEventListener('click', stopCatAutoplay, { passive: true });
            document.getElementById('winaCatPrev')?.addEventListener('click', stopCatAutoplay);
            document.getElementById('winaCatNext')?.addEventListener('click', stopCatAutoplay);
        }

        if (document.querySelector('.clk-dash-swiper')) {
            const dashSlideCount = document.querySelectorAll('.clk-dash-swiper .swiper-slide').length;
            new Swiper('.clk-dash-swiper', {
                slidesPerView: 1,
                loop: dashSlideCount > 1,
                speed: 700,
                effect: 'fade',
                fadeEffect: { crossFade: true },
                autoplay: dashSlideCount > 1 ? {
                    delay: 5000,
                    disableOnInteraction: false,
                    pauseOnMouseEnter: true,
                } : false,
                grabCursor: true,
                pagination: {
                    el: '.clk-dash-pagination',
                    clickable: true,
                },
                navigation: {
                    prevEl: '.clk-dash-nav.is-prev',
                    nextEl: '.clk-dash-nav.is-next',
                },
            });
        }
    }

    const filterPills = document.querySelectorAll('[data-wina-filter]');
    const featuredCols = document.querySelectorAll('#winaFeaturedGrid .wina-grid-col');
    if (filterPills.length && featuredCols.length) {
        filterPills.forEach(function (pill) {
            pill.addEventListener('click', function () {
                const target = pill.getAttribute('data-wina-filter');
                filterPills.forEach(p => p.classList.remove('is-active'));
                pill.classList.add('is-active');
                featuredCols.forEach(function (col) {
                    col.style.display = (target === 'all' || col.getAttribute('data-wina-cat') === target) ? '' : 'none';
                });
            });
        });
    }
});
</script>
@endpush
