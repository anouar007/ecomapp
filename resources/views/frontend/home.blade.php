@extends('layouts.frontend')

@section('meta_title', setting('app_name', 'WINA SHOP') . ' — ' . __('Matériel Photo, Vidéo, Caméras & Drones au Maroc'))
@section('meta_description', __('Votre référence au Maroc pour le matériel photo & vidéo professionnel — Caméras Sony, Canon, drones & stabilisateurs DJI, optiques, éclairage studio Godox et micros RØDE. Garantie officielle, devis INDH et livraison partout au Maroc.'))
@section('meta_keywords', 'WINA SHOP Casablanca, magasin matériel photo Maroc, vente caméras professionnelles Casablanca, caméras cinéma Sony Canon Nikon, drones DJI Maroc, stabilisateurs DJI RS4, éclairage studio Godox, microphones sans fil RØDE Hollyland, objectifs photo plein format, accessoires tournage SmallRig, devis proforma INDH, facture avec ICE, matériel audiovisuel Casablanca, achat matériel photo en ligne Maroc, livraison 24h 48h partout au Maroc, وينا شوب المغرب, متجر كاميرات ومعدات تصوير الدار البيضاء, بيع كاميرات كانون وسوني بالمغرب, طائرات درون دي جي اي, إضاءة استوديو تصوير فوتوغرافي, مايكروفونات لاسلكية, عدسات كاميرا, دوفيس وبروفورما INDH, ثمن كاميرا في المغرب, camera store Casablanca Morocco, buy cameras online Morocco, professional photography gear Morocco, cinema equipment Casablanca, DJI official distributor Morocco, taman caméra f lmaghrib, matériel photo casa')

@section('json_ld')
<script type="application/ld+json">
[
  {
    "@context": "https://schema.org",
    "@type": "WebPage",
    "@id": "{{ url('/') }}#webpage",
    "url": "{{ url('/') }}",
    "name": {!! json_encode(setting('app_name', 'WINA SHOP') . ' — Matériel Photo, Vidéo, Caméras & Drones au Maroc') !!},
    "description": {!! json_encode(setting('app_description', 'Votre référence au Maroc pour le matériel photo & vidéo professionnel — Caméras Sony, Canon, drones & stabilisateurs DJI, optiques et éclairage studio.')) !!},
    "inLanguage": ["fr-MA", "ar-MA", "en-MA"],
    "keywords": "matériel photo Maroc, caméras cinéma Casablanca, drones DJI, stabilisateurs, éclairage Godox, microphones RØDE, devis proforma INDH, كاميرات المغرب, بيع معدات التصوير, camera store Morocco",
    "about": { "@id": "{{ url('/') }}#organization" },
    "speakable": {
      "@type": "SpeakableSpecification",
      "cssSelector": ["h1", ".selection-title", ".reassurance-box"]
    }
  },
  {
    "@context": "https://schema.org",
    "@type": "ItemList",
    "name": "Sélection de Matériel Photo & Vidéo Professionnel au Maroc",
    "numberOfItems": {{ isset($featuredProducts) ? $featuredProducts->take(10)->count() : 0 }},
    "itemListElement": [
      @if(isset($featuredProducts))
      @foreach($featuredProducts->take(10) as $idx => $fp)
      {
        "@type": "ListItem",
        "position": {{ $idx + 1 }},
        "url": "{{ route('shop.show', $fp->slug ?: $fp->id) }}",
        "name": {!! json_encode($fp->name) !!}
      }@if(!$loop->last),@endif
      @endforeach
      @endif
    ]
  },
  {
    "@context": "https://schema.org",
    "@type": "FAQPage",
    "mainEntity": [
      {
        "@type": "Question",
        "name": "Où acheter du matériel photo, vidéo et caméras professionnelles au Maroc ?",
        "acceptedAnswer": {
          "@type": "Answer",
          "text": "WINA SHOP est le magasin de référence au Maroc pour l'équipement audiovisuel professionnel (Sony, Canon, Nikon, DJI, Godox, RØDE). Notre showroom est situé à Casablanca (Al Oulfa), avec livraison express 24h à 48h partout au Maroc avec suivi et garantie officielle."
        }
      },
      {
        "@type": "Question",
        "name": "Comment obtenir un devis proforma INDH ou une facture avec ICE pour du matériel vidéo ?",
        "acceptedAnswer": {
          "@type": "Answer",
          "text": "WINA SHOP délivre immédiatement des devis proforma certifiés conformes pour les porteurs de projets INDH, coopératives et créateurs d'entreprises, ainsi que des factures officielles avec identifiant fiscal (ICE) pour toutes les sociétés et professionnels."
        }
      },
      {
        "@type": "Question",
        "name": "Les caméras, drones et objectifs vendus chez WINA SHOP sont-ils originaux et garantis ?",
        "acceptedAnswer": {
          "@type": "Answer",
          "text": "100% des produits neufs vendus chez WINA SHOP sont neufs sous emballage d'origine scellé, authentiques et accompagnés d'une garantie constructeur officielle avec SAV dédié."
        }
      },
      {
        "@type": "Question",
        "name": "Quels sont les délais et les frais de livraison au Maroc ?",
        "acceptedAnswer": {
          "@type": "Answer",
          "text": "Nous livrons sous 24h à 48h dans toutes les villes du Maroc (Casablanca, Rabat, Marrakech, Tanger, Fès, Agadir, Oujda, Meknès, etc.). Votre colis est minutieusement protégé et suivi jusqu'à sa réception."
        }
      },
      {
        "@type": "Question",
        "name": "أين يمكنني شراء كاميرات ومعدات تصوير احترافية في المغرب بالضمان والتوصيل السريع؟",
        "acceptedAnswer": {
          "@type": "Answer",
          "text": "متجر WINA SHOP بالدار البيضاء هو خيارك الأول لشراء كاميرات سوني، كانون، نيكون، درون دي جي اي، ومعدات إضاءة غودوكس بالمغرب. نوفر ضماناً رسمياً، فواتير قانونية مع ICE، وفواتير شكلية INDH، مع التوصيل السريع والموثوق بكافة مدن المملكة."
        }
      }
    ]
  }
]
</script>
@endsection

@section('content')

{{-- =========================================================================
     1. HERO SECTION (DJI Osmo 360 + Osmo Pocket 4 + Godox AD800Pro)
     ========================================================================= --}}
@php
    $topImg = $heroSideTop?->image_url ?? asset('images/camera/banner_osmo_pocket.jpg');
    $topTag = $heroSideTop?->badge ?? 'GIMBAL 4K COMPACT';
    $topLink = $heroSideTop?->link ?? route('shop.index', ['q' => 'Osmo Pocket']);
    $topBtn = $heroSideTop?->button_text ?? 'Acheter';

    $botImg = $heroSideBottom?->image_url ?? asset('images/camera/banner_godox_ad800.jpg');
    $botTag = $heroSideBottom?->badge ?? 'OUTDOOR FLASH 800W';
    $botLink = $heroSideBottom?->link ?? route('shop.index', ['q' => 'Godox AD800']);
    $botBtn = $heroSideBottom?->button_text ?? 'Découvrez la GODOX AD800 PRO';
@endphp
<section class="hero-winashop-section py-3">
    <div class="container">
        <h1 class="visually-hidden">{{ setting('app_name', 'WINA SHOP') }} — {{ __('Matériel Photo, Vidéo, Caméras & Drones au Maroc') }}</h1>
        <div class="row g-3 align-items-start hero-responsive-row">
            {{-- Big Hero Banner Slider on Left (Fixed 16:9 Ratio) --}}
            <div class="col-lg-8">
                <div class="hero-main-card position-relative overflow-hidden">
                    <div class="swiper hero-main-swiper">
                        <div class="swiper-wrapper">
                            @forelse($heroSlides as $slide)
                            <div class="swiper-slide hero-slide-item" style="background-color: #0b0f19;">
                                <img src="{{ $slide->image_url }}"
                                     alt="{{ $slide->title }}"
                                     class="hero-main-img"
                                     decoding="async"
                                     @if($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                                <div class="hero-main-overlay"></div>
                                <a href="{{ $slide->link ?: route('shop.index') }}" class="stretched-link" aria-label="{{ $slide->title }}"></a>
                                
                                @if($slide->badge)
                                <div class="hero-glass-badge" style="color: #ffffff !important;">
                                    <span class="hero-live-dot"></span>
                                    <span style="color: #ffffff !important;">{{ $slide->badge }}</span>
                                </div>
                                @endif

                                <div class="hero-slide-content">
                                    <h2 class="hero-slide-title" style="color: #ffffff !important; text-shadow: 0 2px 14px rgba(0, 0, 0, 0.9);">{{ $slide->title }}</h2>
                                    @if($slide->description)
                                    <p class="hero-slide-desc d-none d-md-block">{{ $slide->description }}</p>
                                    @endif
                                </div>
                            </div>
                            @empty
                            <div class="swiper-slide hero-slide-item" style="background-color: #0b0f19;">
                                <img src="{{ asset('images/camera/hero_winashop.jpg') }}"
                                     alt="DJI Osmo 360 All-In-One"
                                     class="hero-main-img"
                                     decoding="async"
                                     fetchpriority="high">
                                <div class="hero-main-overlay"></div>
                                <a href="{{ route('shop.index', ['q' => 'DJI Osmo 360']) }}" class="stretched-link" aria-label="DJI Osmo 360 All in One"></a>
                                
                                <div class="hero-glass-badge" style="color: #ffffff !important;">
                                    <span class="hero-live-dot"></span>
                                    <span style="color: #ffffff !important;">NOUVEAUTÉ EXCLUSIVE • DJI OSMO 360</span>
                                </div>

                                <div class="hero-slide-content">
                                    <h2 class="hero-slide-title" style="color: #ffffff !important; text-shadow: 0 2px 14px rgba(0, 0, 0, 0.9);">DJI Osmo 360 All-In-One</h2>
                                    <p class="hero-slide-desc d-none d-md-block">Capteur 1 pouce, double optique 8K et stabilisation RockSteady 3.0.</p>
                                </div>
                            </div>
                            @endforelse
                        </div>

                        {{-- Subtle Frosted Glass Navigation Arrows --}}
                        <button type="button" class="hero-swiper-nav hero-swiper-prev" aria-label="Diapositive précédente">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button type="button" class="hero-swiper-nav hero-swiper-next" aria-label="Diapositive suivante">
                            <i class="fas fa-chevron-right"></i>
                        </button>

                        {{-- Dash Pagination (Custom Swiper Bullets) --}}
                        <div class="hero-dash-pagination"></div>
                    </div>
                </div>
            </div>

            {{-- 2 Stacked Cards on Right (Side-by-side on tablet, stacked on desktop & mobile) --}}
            <div class="col-lg-4">
                <div class="hero-side-stack">
                    {{-- Top Card: e.g. DJI Osmo Pocket 4 --}}
                    <div class="hero-side-card position-relative overflow-hidden" title="{{ $heroSideTop?->title ?? '' }}">
                        <img src="{{ $topImg }}"
                             alt="{{ $heroSideTop?->title ?? $topTag }}"
                             class="hero-side-img"
                             decoding="async"
                             fetchpriority="high">
                        <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(180deg, rgba(15,23,42,0.12) 0%, rgba(15,23,42,0.58) 100%); pointer-events: none;"></div>
                        <span class="hero-side-tag">{{ $topTag }}</span>
                        @if(!empty($heroSideTop?->title))
                            <span class="visually-hidden">{{ $heroSideTop->title }}</span>
                        @endif
                        <div class="position-absolute bottom-0 start-0 m-2 m-md-3 z-2">
                            <a href="{{ $topLink }}" class="btn hero-action-btn" aria-label="{{ $heroSideTop?->title ?? $topBtn }}">
                                <span>{{ $topBtn }}</span>
                                <i class="fas fa-arrow-right" style="font-size: 11px;"></i>
                            </a>
                        </div>
                    </div>

                    {{-- Bottom Card: e.g. Godox AD800Pro --}}
                    <div class="hero-side-card position-relative overflow-hidden" title="{{ $heroSideBottom?->title ?? '' }}">
                        <img src="{{ $botImg }}"
                             alt="{{ $heroSideBottom?->title ?? $botTag }}"
                             class="hero-side-img"
                             decoding="async"
                             loading="lazy">
                        <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(180deg, rgba(15,23,42,0.12) 0%, rgba(15,23,42,0.58) 100%); pointer-events: none;"></div>
                        <span class="hero-side-tag">{{ $botTag }}</span>
                        @if(!empty($heroSideBottom?->title))
                            <span class="visually-hidden">{{ $heroSideBottom->title }}</span>
                        @endif
                        <div class="position-absolute bottom-0 start-0 m-2 m-md-3 z-2">
                            <a href="{{ $botLink }}" class="btn hero-action-btn" aria-label="{{ $heroSideBottom?->title ?? $botBtn }}">
                                <span>{{ $botBtn }}</span>
                                <i class="fas fa-arrow-right" style="font-size: 11px;"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>


{{-- =========================================================================
     2. CATÉGORIES POPULAIRES (Modern Smooth Swiper Slider)
     ========================================================================= --}}
<section class="popular-categories-section py-3 py-md-4">
    <div class="container position-relative">
        <div class="d-flex align-items-center justify-content-between mb-3 mb-md-4">
            <div>
                <h2 class="fw-bold text-dark mb-0 mb-md-1" style="font-size: clamp(1.25rem, 3.5vw, 1.65rem); letter-spacing: -0.4px;">Catégories Populaires</h2>
                <p class="text-secondary small mb-0 d-none d-md-block" style="font-size: 0.88rem;">Explorez nos rayons phares et équipements audiovisuels certifiés au Maroc</p>
            </div>
        </div>
        
        {{-- Swiper Container --}}
        <div class="swiper popular-cats-swiper pb-2">
            <div class="swiper-wrapper align-items-stretch">
                @foreach($popularCategories as $cat)
                    <div class="swiper-slide h-auto">
                        <a href="{{ $cat['url'] }}" 
                           class="cat-slide-item text-decoration-none d-flex flex-column align-items-center w-100 {{ !empty($cat['highlight']) ? 'cat-item-highlight' : '' }}">
                            
                            {{-- Category Card (Full Image Background) --}}
                            <div class="cat-item-card bg-white position-relative overflow-hidden w-100">
                                {{-- Category Image as Card Background --}}
                                <img src="{{ $cat['image'] ?? $cat['icon'] }}" 
                                     alt="{{ $cat['title'] }}" 
                                     width="120" 
                                     height="120" 
                                     class="cat-card-bg-img" 
                                     loading="lazy"
                                     onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';">

                                {{-- Item Count Badge at Top Right --}}
                                <span class="cat-badge-counter badge text-white fw-bold">
                                    {{ $cat['count'] }}
                                </span>
                            </div>

                            {{-- Category Name OUTSIDE the Card --}}
                            <div class="cat-caption-outside text-center w-100 mt-2">
                                <span class="cat-label text-uppercase text-center d-block">
                                    {{ $cat['title'] }}
                                </span>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Dots pagination below categories --}}
        <div class="popular-cats-pagination text-center mt-2 mt-md-3 d-flex justify-content-center align-items-center gap-2"></div>

        {{-- Slider Controls under pagination dots --}}
        <div class="cat-slider-nav-wrap d-flex align-items-center justify-content-center gap-2 mt-2">
            <button type="button" 
                    class="btn btn-cat-swiper-arrow d-flex align-items-center justify-content-center" 
                    id="catSwiperPrev" 
                    aria-label="Précédent" 
                    title="Catégories précédentes">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button type="button" 
                    class="btn btn-cat-swiper-arrow d-flex align-items-center justify-content-center" 
                    id="catSwiperNext" 
                    aria-label="Suivant" 
                    title="Catégories suivantes">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </div>
</section>

{{-- =========================================================================
     3. NOTRE SÉLECTION DE PRODUITS (Signature Red Box Showcase - Screenshot 3)
     ========================================================================= --}}
<section class="featured-products-section py-3 py-md-4">
    <div class="container">
        <div class="selection-showcase-box">
            {{-- Header Bar --}}
            <div class="selection-showcase-header d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3 mb-md-4 pb-2 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <span class="selection-accent-badge"></span>
                    <h2 class="fw-bold text-dark mb-0 selection-title" style="font-size: clamp(1.25rem, 3vw, 1.55rem); letter-spacing: -0.4px;">
                        {{ setting('home_section_featured_title', __('Notre sélection de produits')) }}
                    </h2>
                </div>
                <div>
                    <a href="{{ route('shop.index') }}" 
                       class="btn btn-selection-catalogue fw-bold px-3 py-1 text-nowrap d-inline-flex align-items-center gap-2" 
                       style="background: linear-gradient(45deg, #e10126, #a50019); color: white; border-radius: 8px; font-size: 0.82rem; border: none; box-shadow: 0 4px 12px rgba(225, 1, 38, 0.25);">
                        <span>Voir tout le catalogue</span>
                        <i class="fas {{ app()->getLocale() === 'ar' ? 'fa-arrow-left' : 'fa-arrow-right' }}" style="font-size: 10px; color: white;"></i>
                    </a>
                </div>
            </div>

            {{-- Products Grid (5-column on desktop matching Screenshot 3, 2-column on mobile) --}}
            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-5 g-2 home-products-grid">
                @foreach($featuredProducts as $product)
                    <div class="col">
                        @include('frontend.partials.product_card_slider', ['product' => $product])
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>


{{-- =========================================================================
     4. NOUVELLE ARRIVAGE & COIN OCCASION (Matching Screenshot 4)
     ========================================================================= --}}
<section class="new-arrivals-and-occasion-section py-3 py-md-4">
    <div class="container">
        {{-- High-Tech Promotional Banner (Insta360 Exclusive Promo) --}}
        @php
            $promoImg = $promoMiddleBanner?->image_url ?? asset('images/camera/banner_insta360_promo.jpg');
            $promoTag1 = $promoMiddleBanner?->badge ?? 'PRODUIT TENDANCE';
            $promoTag2 = $promoMiddleBanner?->subtitle ?? 'PROMOTION EXCLUSIVE';
            $promoTitle = $promoMiddleBanner?->title ?? 'Promotion Exclusive sur Insta360';
            $promoDesc = $promoMiddleBanner?->description ?? "Capturez l'impossible avec les caméras d'action et 360° les plus innovantes du marché. Remises jusqu'à 25% disponibles sur le showroom.";
            $promoBtn = $promoMiddleBanner?->button_text ?? 'Voir la Promotion';
            $promoLink = $promoMiddleBanner?->link ?? route('shop.index', ['category' => 'accessoires-insta360']);
            $promoFeatures = !empty($promoMiddleBanner?->features_list) ? $promoMiddleBanner->features_list : ['VIDÉO 360° IMMERSIVE', 'STABILISATION AVANCÉE', 'RÉSOLUTION 5.7K ULTRA HD'];
        @endphp
        <div class="insta360-promo-banner position-relative mb-4 mb-md-5" style="background-image: url('{{ $promoImg }}');">
            <div class="insta360-promo-overlay"></div>
            <div class="position-relative z-2 d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        @if($promoTag1)<span class="promo-tag-red">{{ $promoTag1 }}</span>@endif
                        @if($promoTag2)<span class="promo-tag-dark">{{ $promoTag2 }}</span>@endif
                    </div>
                    <h3 class="fw-bold text-white mb-2" style="font-size: 1.85rem; letter-spacing: -0.4px;">
                        {{ $promoTitle }}
                    </h3>
                    @if($promoDesc)
                    <p class="text-white-50 mb-0 d-none d-md-block" style="max-width: 600px; font-size: 0.95rem;">
                        {{ $promoDesc }}
                    </p>
                    @endif
                    @if(!empty($promoFeatures))
                    <div class="d-flex flex-wrap align-items-center gap-3 gap-md-4 mt-2">
                        @foreach($promoFeatures as $feature)
                        <span class="promo-bullet"><i class="fas fa-check text-danger"></i> {{ $feature }}</span>
                        @endforeach
                    </div>
                    @endif
                </div>
                <div class="flex-shrink-0">
                    <a href="{{ $promoLink }}" class="promo-cta-btn">
                        <span>{{ $promoBtn }}</span>
                        <i class="fas fa-arrow-up-right-from-square" style="font-size: 12px;"></i>
                    </a>
                </div>
            </div>
        </div>

        {{-- Row 1: Nouvelle Arrivage (Full Row) --}}
        <div class="mb-4 mb-md-5">
            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <span class="selection-accent-badge"></span>
                    <h2 class="fw-bold text-dark mb-0" style="font-size: clamp(1.2rem, 2.5vw, 1.45rem); letter-spacing: -0.3px;">
                        {{ setting('home_section_new_arrivals_title', __('Nouvelle Arrivage')) }}
                    </h2>
                </div>
                <a href="{{ route('shop.index') }}" class="text-secondary text-decoration-none small fw-semibold hover-red">
                    <span>Voir tout</span>
                    <i class="fas fa-chevron-right ms-1" style="font-size: 10px;"></i>
                </a>
            </div>

            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-5 g-2 home-products-grid">
                @foreach($newArrivalProducts as $product)
                    <div class="col">
                        @include('frontend.partials.product_card_slider', ['product' => $product])
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Row 2: Coin Occasion (Moved under Nouvelle Arrivage - Full Row) --}}
        <div>
            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <h2 class="fw-bold text-dark mb-0" style="font-size: clamp(1.2rem, 2.5vw, 1.45rem); letter-spacing: -0.3px;">
                        {{ setting('home_section_occasion_title', __('Coin Occasion (Reconditionné & Certifié)')) }}
                    </h2>
                </div>
                <a href="{{ route('shop.index', ['category' => 'occasion']) }}" class="text-secondary text-decoration-none small fw-semibold hover-red">
                    <span>Voir tout</span>
                    <i class="fas fa-chevron-right ms-1" style="font-size: 10px;"></i>
                </a>
            </div>

            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-5 g-2 home-products-grid">
                @foreach($occasionProducts as $product)
                    <div class="col">
                        @include('frontend.partials.product_card_slider', ['product' => $product])
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>


{{-- =========================================================================
     5. DOUBLE BANNERS (Microphones Sound + Studio Lighting)
     ========================================================================= --}}
<section class="double-banners-section py-4">
    <div class="container">
        <div class="row g-4">
            {{-- Left Banner: Microphones --}}
            <div class="col-md-6">
                <div class="banner-box position-relative p-4 p-md-5 d-flex flex-column justify-content-center align-items-start" 
                     style="background: #0b0f19 url('{{ asset('images/camera/banner_mic_sound.jpg') }}') center/cover no-repeat;">
                    <div class="banner-box-overlay banner-mic-overlay"></div>
                    <div class="position-relative z-2">
                        <span class="badge text-white px-2 py-1 mb-2 d-inline-block" style="background: rgba(255,255,255,0.14); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.2); font-size: 0.68rem; letter-spacing: 0.8px;">
                            PRO AUDIO & PODCAST
                        </span>
                        <h3 class="fw-bold text-white mb-2" style="font-size: 1.45rem; line-height: 1.35; max-width: 360px;">
                            Élevez Votre Son : Microphones de Qualité pour Tous Vos Besoins
                        </h3>
                        <p class="text-white-50 small mb-3 d-none d-sm-block" style="max-width: 340px; font-size: 0.82rem;">
                            Micros canon, HF cravate & enregistreurs 32-bit float pour tournages exigeants.
                        </p>
                        <span class="banner-pill-btn">
                            <span>Explorer la Gamme Audio</span>
                            <i class="fas fa-arrow-right" style="font-size: 11px;"></i>
                        </span>
                    </div>
                    <a href="{{ route('shop.index', ['category' => 'materiel-de-podcast']) }}" class="stretched-link" aria-label="Microphones"></a>
                </div>
            </div>

            {{-- Right Banner: Lighting --}}
            <div class="col-md-6">
                <div class="banner-box position-relative p-4 p-md-5 d-flex flex-column justify-content-center align-items-start" 
                     style="background: #0b0f19 url('{{ asset('images/camera/banner_studio_lighting.jpg') }}') center/cover no-repeat;">
                    <div class="banner-box-overlay banner-light-overlay"></div>
                    <div class="position-relative z-2">
                        <span class="badge text-white px-2 py-1 mb-2 d-inline-block" style="background: rgba(255,255,255,0.14); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.2); font-size: 0.68rem; letter-spacing: 0.8px;">
                            BEST PRODUCTS • STUDIO LIGHTING
                        </span>
                        <h3 class="fw-bold text-white mb-2" style="font-size: 1.45rem; line-height: 1.35; max-width: 360px;">
                            Tout le matériel nécessaire pour votre éclairage.
                        </h3>
                        <p class="text-white-50 small mb-3 d-none d-sm-block" style="max-width: 340px; font-size: 0.82rem;">
                            Flashes haute puissance Godox AD, projecteurs continus LED et softboxes paraboliques.
                        </p>
                        <span class="banner-pill-btn">
                            <span>Explorer l'Éclairage Studio</span>
                            <i class="fas fa-arrow-right" style="font-size: 11px;"></i>
                        </span>
                    </div>
                    <a href="{{ route('shop.index', ['category' => 'eclairage-studio']) }}" class="stretched-link" aria-label="Éclairage Studio"></a>
                </div>
            </div>
        </div>
    </div>
</section>


{{-- =========================================================================
     6. FINANCEMENTS PUBLICS & PROGRAMMES DE L'ÉTAT (INDH, FORSA, COOPÉRATIVES)
     ========================================================================= --}}
<section class="state-funding-section">
    <div class="container">
        <div class="state-funding-wrapper">

            {{-- 1. Hero Block --}}
            <div class="row align-items-center g-4 mb-4 mb-lg-5 pb-3 pb-lg-4 border-bottom">
                <div class="col-12 col-lg-6">
                    <div class="indh-hero-badge mb-3">
                        <i class="fas fa-landmark text-danger" style="font-size: 0.75rem;"></i>
                        <span class="indh-hero-badge-text">{{ __('INDH & PROJETS SOUTENUS') }}</span>
                    </div>

                    <h2 class="indh-hero-title mb-3">
                        {{ __('Bénéficiaires de') }}<br>
                        <span class="text-danger">{{ __('Financements Publics') }}</span>
                    </h2>

                    <p class="indh-hero-sub mb-0">
                        {{ __('Composez votre panier de matériel photo/vidéo, validez votre sélection et recevez votre devis officiel cacheté avec ICE et TVA 20%.') }}
                    </p>
                </div>

                <div class="col-12 col-lg-6 text-center text-lg-end">
                    <img src="{{ asset('images/indh/hero_gear.jpg') }}" 
                         alt="{{ __('Équipements photo vidéo cinéma pro subventionnés') }}" 
                         class="indh-hero-gear-img img-fluid">
                </div>
            </div>

            {{-- 2. Three Connected Step Cards --}}
            <div class="row g-3 g-xl-4 mb-4 align-items-stretch position-relative">
                {{-- Step 1 --}}
                <div class="col-12 col-lg-4 position-relative">
                    <div class="indh-step-card-pro p-0">
                        <div class="row g-0 h-100">
                            <div class="col-7 p-3 p-xl-3.5 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="indh-step-badge-num">01</div>
                                    </div>
                                    <h3 class="indh-step-title mb-1.5">
                                        {{ __('Composez votre panier') }}
                                    </h3>
                                    <p class="indh-step-desc mb-2">
                                        {{ __('Choisissez votre matériel photo/vidéo parmi notre large sélection de marques et d\'équipements professionnels.') }}
                                    </p>
                                </div>
                                <div class="pt-2">
                                    <a href="{{ route('shop.index') }}" class="indh-step-btn-pro text-decoration-none">
                                        <i class="fas fa-cart-shopping indh-btn-icon"></i>
                                        <span>{{ __('Découvrir le matériel') }}</span>
                                        <i class="fas fa-chevron-right indh-btn-arrow"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="col-5 indh-step-img-col">
                                <img src="{{ asset('images/indh/step1_laptop.jpg') }}" alt="{{ __('Composez votre panier') }}" class="indh-step-card-img">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Step 2 --}}
                <div class="col-12 col-lg-4 position-relative">
                    <div class="indh-step-card-pro p-0">
                        <div class="row g-0 h-100">
                            <div class="col-7 p-3 p-xl-3.5 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="indh-step-badge-num">02</div>
                                    </div>
                                    <h3 class="indh-step-title mb-1.5">
                                        {{ __('Validez votre sélection') }}
                                    </h3>
                                    <p class="indh-step-desc mb-2">
                                        {{ __('Confirmez votre commande en toute simplicité pour générer votre devis proforma officiel.') }}
                                    </p>
                                </div>
                                <div class="pt-2">
                                    <a href="{{ route('cart.index') }}" class="indh-step-btn-pro text-decoration-none">
                                        <i class="fas fa-file-invoice indh-btn-icon"></i>
                                        <span>{{ __('Valider ma commande') }}</span>
                                        <i class="fas fa-chevron-right indh-btn-arrow"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="col-5 indh-step-img-col">
                                <img src="{{ asset('images/indh/step2_phone.jpg') }}" alt="{{ __('Validez votre sélection') }}" class="indh-step-card-img">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Step 3 --}}
                <div class="col-12 col-lg-4 position-relative">
                    <div class="indh-step-card-pro p-0">
                        <div class="row g-0 h-100">
                            <div class="col-7 p-3 p-xl-3.5 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="indh-step-badge-num">03</div>
                                    </div>
                                    <h3 class="indh-step-title mb-1.5">
                                        {{ __('Recevez votre devis cacheté') }}
                                    </h3>
                                    <p class="indh-step-desc mb-2">
                                        {{ __('Recevez par WhatsApp votre devis officiel cacheté avec ICE et TVA 20%, sous 2h.') }}
                                    </p>
                                </div>
                                <div class="pt-2">
                                    <a href="https://wa.me/212629035777?text={{ urlencode('Bonjour, j\'ai sélectionné mon matériel pour mon projet INDH / Financement Public. Je souhaite recevoir mon devis officiel cacheté.') }}" 
                                       target="_blank" 
                                       rel="noopener noreferrer" 
                                       class="indh-step-btn-pro btn-whatsapp-step text-decoration-none">
                                        <i class="fab fa-whatsapp indh-btn-icon"></i>
                                        <span>{{ __('Recevoir mon devis') }}</span>
                                        <i class="fas fa-chevron-right indh-btn-arrow"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="col-5 indh-step-img-col">
                                <img src="{{ asset('images/indh/step3_devis.jpg') }}" alt="{{ __('Recevez votre devis cacheté') }}" class="indh-step-card-img">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 4. Dark Bottom Banner --}}
            <div class="indh-banner-cta">
                <div class="row align-items-center g-3 g-lg-4">
                    <div class="col-12 col-lg-7">
                        <span class="indh-banner-badge d-inline-block mb-2">{{ __('DEMANDE URGENTE ?') }}</span>
                        <h3 class="indh-banner-title mb-2">
                            {{ __('Besoin d\'un devis urgent pour votre dossier de subvention ?') }}
                        </h3>
                        <p class="indh-banner-desc mb-0">
                            {{ __('Notre équipe est à votre disposition pour vous accompagner et vous envoyer votre devis sous 2h.') }}
                        </p>
                    </div>
                    <div class="col-12 col-lg-5">
                        <div class="indh-banner-cta-actions">
                            <a href="{{ route('shop.index') }}" class="indh-btn-choose w-100 w-sm-auto">
                                <i class="fas fa-camera" style="font-size: 0.85rem;"></i>
                                <span>{{ __('Choisir mon matériel') }}</span>
                                <i class="fas fa-chevron-right" style="font-size: 0.65rem;"></i>
                            </a>
                            <a href="https://wa.me/212629035777?text={{ urlencode('Bonjour, je suis bénéficiaire d\'un financement (INDH / Programme État) et je souhaite obtenir un devis proforma pour mon projet.') }}" 
                               target="_blank" 
                               rel="noopener noreferrer" 
                               class="indh-btn-devis w-100 w-sm-auto">
                                <i class="fab fa-whatsapp text-success" style="font-size: 1.05rem;"></i>
                                <span>{{ __('Demander mon devis') }}</span>
                                <i class="fas fa-chevron-right" style="font-size: 0.65rem;"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

{{-- =========================================================================
     7. RÉASSURANCE & AVIS CLIENTS VÉRIFIÉS
     ========================================================================= --}}
<section class="trust-and-reviews-section py-4">
    <div class="container">
        {{-- 4 Pillars of Reassurance (2x2 on mobile, 4 in row on desktop) --}}
        <div class="row row-cols-2 row-cols-lg-4 g-2 g-md-3 mb-4">
            <div class="col">
                <div class="reassurance-box">
                    <div class="reassurance-icon icon-red">
                        {!! site_icon_html('icon_trust_1', 'fas fa-truck-fast', '', '', 22) !!}
                    </div>
                    <div>
                        <span class="d-block fw-bold text-dark mb-1" style="font-size: 0.95rem;">{{ setting('trust_1_title', 'Livraison Express 24-48h') }}</span>
                        <p class="text-secondary mb-0" style="font-size: 0.8rem; line-height: 1.45;">
                            {{ setting('trust_1_desc', 'Expédition rapide et sécurisée avec emballage renforcé anti-chocs dans tout le Maroc.') }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="reassurance-box">
                    <div class="reassurance-icon icon-blue">
                        {!! site_icon_html('icon_trust_2', 'fas fa-shield-halved', '', '', 22) !!}
                    </div>
                    <div>
                        <span class="d-block fw-bold text-dark mb-1" style="font-size: 0.95rem;">{{ setting('trust_2_title', '100% Neuf & Scellé') }}</span>
                        <p class="text-secondary mb-0" style="font-size: 0.8rem; line-height: 1.45;">
                            {{ setting('trust_2_desc', "Matériel d'origine constructeur sous garantie officielle avec SAV réactif à Casablanca.") }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="reassurance-box">
                    <div class="reassurance-icon icon-amber">
                        {!! site_icon_html('icon_trust_3', 'fas fa-headset', '', '', 22) !!}
                    </div>
                    <div>
                        <span class="d-block fw-bold text-dark mb-1" style="font-size: 0.95rem;">{{ setting('trust_3_title', 'Conseil Technique Pro') }}</span>
                        <p class="text-secondary mb-0" style="font-size: 0.8rem; line-height: 1.45;">
                            {{ setting('trust_3_desc', 'Une équipe de vidéastes et photographes vous aide à choisir la configuration idéale.') }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="reassurance-box">
                    <div class="reassurance-icon icon-green">
                        {!! site_icon_html('icon_trust_4', 'fas fa-file-invoice', '', '', 22) !!}
                    </div>
                    <div>
                        <span class="d-block fw-bold text-dark mb-1" style="font-size: 0.95rem;">{{ setting('trust_4_title', 'Facture & Devis avec ICE') }}</span>
                        <p class="text-secondary mb-0" style="font-size: 0.8rem; line-height: 1.45;">
                            {{ setting('trust_4_desc', 'Facturation conforme avec TVA 20%, devis proforma pour professionnels et dossiers INDH.') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Verified Customer Reviews --}}
        <div class="bg-white p-3 p-md-5 rounded-4 border shadow-sm">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <h2 class="fw-bold text-dark mb-1" style="font-size: clamp(1.2rem, 2.8vw, 1.45rem); letter-spacing: -0.3px;">
                        La Confiance des Professionnels de l'Image
                    </h2>
                    <p class="text-secondary mb-0" style="font-size: 0.88rem;">
                        Découvrez les retours d'expérience de nos clients photographes, vidéastes et créateurs au Maroc.
                    </p>
                </div>
                <div class="d-inline-flex align-items-center gap-2 px-3 py-2 bg-light rounded-pill border flex-shrink-0 text-nowrap">
                    <div class="d-inline-flex align-items-center gap-1 text-warning stars-row text-nowrap">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                    </div>
                    <span class="fw-bold text-dark text-nowrap" style="font-size: 0.95rem;">4.9 / 5</span>
                    <span class="text-muted small text-nowrap d-none d-sm-inline">(Plus de 200 avis vérifiés)</span>
                </div>
            </div>

            <div class="row row-cols-1 row-cols-md-3 g-3">
                <div class="col">
                    <div class="client-review-box">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-inline-flex align-items-center gap-1 text-warning stars-row text-nowrap">
                                    <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                                </div>
                                <span class="badge px-2 py-1" style="background: #dcfce7; color: #166534; border-radius: 999px; font-size: 0.68rem; font-weight: 600;">
                                    <i class="fas fa-check-circle me-1"></i> Achat Vérifié
                                </span>
                            </div>
                            <p class="client-review-text mb-0" style="font-size: 0.85rem; line-height: 1.55; color: #334155;">
                                "Livraison en 24h chrono à Marrakech pour ma Sony FX3A. Matériel impeccable, scellé d'origine. Les conseillers Wina Shop m'ont même guidé pour le choix de la poignée XLR."
                            </p>
                        </div>
                        <div class="d-flex align-items-center gap-3 mt-3 pt-3 border-top">
                            <div class="client-avatar-initials text-white" style="background: #0f172a; color: #ffffff !important;">YB</div>
                            <div>
                                <h3 class="fw-bold text-dark mb-0 fs-6">Youssef B.</h3>
                                <span class="text-muted small" style="font-size: 0.74rem;">Réalisateur & Cadreur • Marrakech</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="client-review-box">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-inline-flex align-items-center gap-1 text-warning stars-row text-nowrap">
                                    <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                                </div>
                                <span class="badge px-2 py-1" style="background: #dcfce7; color: #166534; border-radius: 999px; font-size: 0.68rem; font-weight: 600;">
                                    <i class="fas fa-check-circle me-1"></i> Achat Vérifié
                                </span>
                            </div>
                            <p class="client-review-text mb-0" style="font-size: 0.85rem; line-height: 1.55; color: #334155;">
                                "Pack DJI Mic 2 reçu à Casablanca le jour même. Une réactivité exemplaire au Maroc pour du matériel de son professionnel. Très satisfaite du service !"
                            </p>
                        </div>
                        <div class="d-flex align-items-center gap-3 mt-3 pt-3 border-top">
                            <div class="client-avatar-initials text-white" style="background: #991b1b; color: #ffffff !important;">SM</div>
                            <div>
                                <h3 class="fw-bold text-dark mb-0 fs-6">Sara M.</h3>
                                <span class="text-muted small" style="font-size: 0.74rem;">Créatrice de Contenu • Casablanca</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="client-review-box">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-inline-flex align-items-center gap-1 text-warning stars-row text-nowrap">
                                    <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                                </div>
                                <span class="badge px-2 py-1" style="background: #dcfce7; color: #166534; border-radius: 999px; font-size: 0.68rem; font-weight: 600;">
                                    <i class="fas fa-check-circle me-1"></i> Achat Vérifié
                                </span>
                            </div>
                            <p class="client-review-text mb-0" style="font-size: 0.85rem; line-height: 1.55; color: #334155;">
                                "Le plus grand choix de flashs Godox et d'accessoires SmallRig avec des tarifs justes et la disponibilité immédiate. Le support technique est toujours au rendez-vous."
                            </p>
                        </div>
                        <div class="d-flex align-items-center gap-3 mt-3 pt-3 border-top">
                            <div class="client-avatar-initials text-white" style="background: #0369a1; color: #ffffff !important;">KT</div>
                            <div>
                                <h3 class="fw-bold text-dark mb-0 fs-6">Karim T.</h3>
                                <span class="text-muted small" style="font-size: 0.74rem;">Photographe Studio • Rabat</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>



{{-- =========================================================================
     8. NEWSLETTER PRIVILÈGE & CONSEILS D'EXPERTS
     ========================================================================= --}}
<section class="newsletter-pro-section py-4 mb-5">
    <div class="container">
        <div class="newsletter-banner position-relative">
            <div class="newsletter-glow"></div>
            <div class="newsletter-glow-secondary"></div>
            <div class="row align-items-center position-relative z-2 g-4">
                <div class="col-lg-7">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge text-white fw-bold px-3 py-1" 
                              style="background: #c8102e; border-radius: 999px; font-size: 0.72rem; letter-spacing: 0.6px;">
                            COMMUNAUTÉ PRO
                        </span>
                        <span class="text-white-50 small">Restez à la pointe de l'audiovisuel</span>
                    </div>
                    <h2 class="fw-bold text-white mb-2" style="font-size: clamp(1.3rem, 3vw, 1.75rem); letter-spacing: -0.4px;">
                        Rejoignez le Cercle Privilège Wina Shop
                    </h2>
                    <p class="text-white-50 mb-0" style="font-size: 0.9rem; max-width: 540px; line-height: 1.55;">
                        Recevez nos alertes arrivages, bancs d'essai exclusifs, tutoriels d'étalonnage et offres privées réservées aux professionnels au Maroc.
                    </p>
                </div>
                <div class="col-lg-5">
                    <form action="{{ route('contact') }}" method="GET" class="d-flex flex-column flex-sm-row gap-2">
                        <div class="position-relative flex-grow-1">
                            <input type="email" 
                                   name="newsletter_email" 
                                   placeholder="Votre adresse email professionnelle..." 
                                   class="form-control px-3 py-2 border-0 bg-white" 
                                   style="border-radius: 10px; font-size: 0.88rem; min-height: 48px;" 
                                   required>
                        </div>
                        <button type="submit" 
                                class="btn text-white fw-bold px-4 py-2 text-nowrap d-inline-flex align-items-center justify-content-center gap-2 shadow" 
                                style="background: linear-gradient(135deg, #c8102e, #a80c26); border-radius: 10px; font-size: 0.88rem; min-height: 48px;">
                            <span>S'inscrire</span>
                            <i class="fas fa-paper-plane" style="font-size: 11px;"></i>
                        </button>
                    </form>
                    <div class="text-white-50 small mt-2 d-flex align-items-center gap-2" style="font-size: 0.75rem;">
                        <i class="fas fa-lock text-white-50"></i>
                        <span>Pas de spam. Désinscription possible à tout moment en 1 clic.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Floating Persistent Bottom-Center "Voir tous les produits" CTA Pill --}}
@php
    $isRtl = app()->getLocale() === 'ar';
    $allProductsLabel = $isRtl ? 'عرض جميع المنتجات' : (app()->getLocale() === 'en' ? 'View all products' : 'Voir tous les produits');
@endphp
<div class="home-floating-catalog-wrap" id="homeFloatingCatalogWrap">
    <a href="{{ route('shop.index') }}" 
       class="home-floating-catalog-btn" 
       id="homeFloatingCatalogBtn"
       title="{{ $allProductsLabel }}">
        <span class="home-floating-catalog-icon">
            <i class="fas fa-layer-group"></i>
        </span>
        <span class="home-floating-catalog-text">{{ $allProductsLabel }}</span>
        <span class="home-floating-catalog-arrow">
            <i class="fas {{ $isRtl ? 'fa-arrow-left' : 'fa-arrow-right' }}"></i>
        </span>
    </a>
</div>

@push('styles')
<style>
    /* ── Floating Persistent Bottom-Left "Voir tous les produits" Button ── */
    .home-floating-catalog-wrap {
        position: fixed;
        bottom: 24px;
        left: 24px;
        z-index: 9998;
        pointer-events: auto;
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        text-align: left;
    }

    html[dir="rtl"] .home-floating-catalog-wrap {
        left: auto;
        right: 24px;
        text-align: right;
    }

    /* Ambient pulse glow halo around the button */
    .home-floating-catalog-wrap::before {
        content: '';
        position: absolute;
        inset: -4px;
        border-radius: 999px;
        background: radial-gradient(circle, rgba(229, 0, 39, 0.5) 0%, rgba(229, 0, 39, 0) 70%);
        opacity: 0.8;
        z-index: -1;
        animation: catalogPulseHalo 2.6s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        pointer-events: none;
    }

    .home-floating-catalog-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 22px;
        border-radius: 999px;
        background: linear-gradient(135deg, #e50027 0%, #9e0018 100%);
        color: #ffffff !important;
        font-family: inherit;
        font-weight: 700;
        font-size: 0.84rem;
        letter-spacing: 0.2px;
        text-decoration: none !important;
        border: 1px solid rgba(255, 255, 255, 0.28);
        box-shadow: 0 8px 24px rgba(229, 0, 39, 0.42), 0 2px 6px rgba(0, 0, 0, 0.15);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        cursor: pointer;
        user-select: none;
        white-space: nowrap;
        position: relative;
        overflow: hidden;
        animation: catalogAttentionNudge 4.5s ease-in-out infinite;
    }

    /* Shimmer light sweep reflection passing through the button */
    .home-floating-catalog-btn::after {
        content: '';
        position: absolute;
        top: 0;
        left: -120%;
        width: 60%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.45), transparent);
        transform: skewX(-22deg);
        animation: catalogShimmerSweep 4.5s cubic-bezier(0.4, 0, 0.2, 1) infinite;
        pointer-events: none;
    }

    .home-floating-catalog-btn:hover {
        background: linear-gradient(135deg, #c8102e 0%, #7a000a 100%);
        border-color: rgba(255, 255, 255, 0.5);
        color: #ffffff !important;
        transform: translateY(-3px) scale(1.03);
        box-shadow: 0 14px 36px rgba(200, 16, 46, 0.6), 0 4px 10px rgba(0, 0, 0, 0.2);
        animation-play-state: paused;
    }

    .home-floating-catalog-btn:active {
        transform: translateY(0) scale(0.98);
    }

    .home-floating-catalog-icon {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.22);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.70rem;
        transition: all 0.25s ease;
        animation: catalogIconBounce 4.5s ease-in-out infinite;
    }

    .home-floating-catalog-btn:hover .home-floating-catalog-icon {
        background: rgba(255, 255, 255, 0.32);
        transform: rotate(8deg);
        animation-play-state: paused;
    }

    .home-floating-catalog-arrow {
        font-size: 0.70rem;
        transition: transform 0.25s ease;
        animation: catalogArrowNudge 4.5s ease-in-out infinite;
    }

    .home-floating-catalog-btn:hover .home-floating-catalog-arrow {
        transform: translateX(4px);
        animation-play-state: paused;
    }

    html[dir="rtl"] .home-floating-catalog-btn:hover .home-floating-catalog-arrow {
        transform: translateX(-4px);
    }

    /* ── Attention Catching Keyframe Animations ── */
    @keyframes catalogPulseHalo {
        0% {
            transform: scale(0.92);
            opacity: 0.8;
            box-shadow: 0 0 0 0 rgba(229, 0, 39, 0.55);
        }
        70% {
            transform: scale(1.12);
            opacity: 0;
            box-shadow: 0 0 0 14px rgba(229, 0, 39, 0);
        }
        100% {
            transform: scale(1.15);
            opacity: 0;
            box-shadow: 0 0 0 0 rgba(229, 0, 39, 0);
        }
    }

    @keyframes catalogAttentionNudge {
        0%, 75%, 100% {
            transform: translateY(0) scale(1);
        }
        80% {
            transform: translateY(-4px) scale(1.04);
        }
        85% {
            transform: translateY(-1px) scale(1.02);
        }
        90% {
            transform: translateY(-3px) scale(1.03);
        }
        95% {
            transform: translateY(0) scale(1);
        }
    }

    @keyframes catalogShimmerSweep {
        0%, 75% {
            left: -120%;
        }
        88%, 100% {
            left: 180%;
        }
    }

    @keyframes catalogIconBounce {
        0%, 75%, 100% {
            transform: scale(1) rotate(0deg);
        }
        82% {
            transform: scale(1.18) rotate(12deg);
        }
        90% {
            transform: scale(1.08) rotate(-8deg);
        }
        95% {
            transform: scale(1) rotate(0deg);
        }
    }

    @keyframes catalogArrowNudge {
        0%, 75%, 100% {
            transform: translateX(0);
        }
        82% {
            transform: translateX(4px);
        }
        88% {
            transform: translateX(1px);
        }
        94% {
            transform: translateX(3px);
        }
    }

    html[dir="rtl"] @keyframes catalogArrowNudge {
        0%, 75%, 100% {
            transform: translateX(0);
        }
        82% {
            transform: translateX(-4px);
        }
        88% {
            transform: translateX(-1px);
        }
        94% {
            transform: translateX(-3px);
        }
    }

    /* Hide when offcanvas or miniCart is open so it never interferes */
    body.mini-cart-open .home-floating-catalog-wrap,
    body:has(#miniCart.show) .home-floating-catalog-wrap,
    body:has(#miniCart.showing) .home-floating-catalog-wrap,
    body:has(.offcanvas.show) .home-floating-catalog-wrap,
    body:has(.offcanvas.showing) .home-floating-catalog-wrap {
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
        transform: translateY(20px) scale(0.85) !important;
    }

    /* Mobile screens: compact padding and safe-area support */
    @media (max-width: 768px) {
        .home-floating-catalog-wrap {
            bottom: calc(16px + env(safe-area-inset-bottom, 0px));
            left: 12px;
            right: auto;
            width: auto;
            max-width: calc(100vw - 80px);
        }

        html[dir="rtl"] .home-floating-catalog-wrap {
            left: auto;
            right: 12px;
        }

        .home-floating-catalog-btn {
            padding: 7px 15px;
            font-size: 0.78rem;
            gap: 6px;
            box-shadow: 0 6px 18px rgba(200, 16, 46, 0.4);
        }

        .home-floating-catalog-icon {
            width: 19px;
            height: 19px;
            font-size: 0.64rem;
        }

        .home-floating-catalog-arrow {
            font-size: 0.64rem;
        }
    }

    .btn-selection-catalogue {
        background: linear-gradient(45deg, #e10126, #a50019) !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 8px !important;
        box-shadow: 0 4px 12px rgba(225, 1, 38, 0.25) !important;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
    }
    .btn-selection-catalogue:hover {
        background: linear-gradient(45deg, #c80122, #8b0015) !important;
        color: #ffffff !important;
        box-shadow: 0 6px 16px rgba(225, 1, 38, 0.35) !important;
        transform: translateY(-1px);
    }
    .btn-selection-catalogue:active {
        transform: translateY(0);
    }
    .btn-selection-catalogue i,
    .btn-selection-catalogue span {
        color: #ffffff !important;
    }

    /* =========================================================================
       FIXED 16:9 ASPECT-RATIO HERO SLIDER & SIDE BANNERS (ALL DEVICES)
       Recommended image sizes:
       - Main Slider: 1600 x 900 px (or 1920 x 1080 px) [16:9]
       - Side Cards:   800 x 450 px (or 1280 x 720 px)  [16:9]
       ========================================================================= */
    .hero-winashop-section .hero-main-card {
        width: 100% !important;
        height: auto !important;
        min-height: 0 !important;
        aspect-ratio: 16 / 9 !important;
        border: none !important;
        background-color: #0b0f19;
    }
    .hero-winashop-section .hero-main-swiper,
    .hero-winashop-section .hero-main-swiper .swiper-wrapper,
    .hero-winashop-section .hero-slide-item {
        width: 100% !important;
        height: 100% !important;
    }
    .hero-winashop-section .hero-main-img,
    .hero-winashop-section .hero-side-img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
        display: block;
        transition: transform 0.7s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .hero-winashop-section .hero-main-card:hover .hero-main-img {
        transform: scale(1.025);
    }
    .hero-winashop-section .hero-side-card:hover .hero-side-img {
        transform: scale(1.03);
    }
    .hero-winashop-section .hero-side-stack {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1rem;
        width: 100%;
    }
    .hero-winashop-section .hero-side-card {
        width: 100% !important;
        height: auto !important;
        min-height: 0 !important;
        aspect-ratio: 16 / 9 !important;
        border: none !important;
        background-color: #111827;
    }
    @media (min-width: 576px) and (max-width: 991.98px) {
        .hero-winashop-section .hero-side-stack {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            align-items: start;
        }
    }
    @media (max-width: 575.98px) {
        .hero-winashop-section .hero-side-stack {
            gap: 0.75rem;
        }
        .hero-winashop-section .hero-action-btn {
            font-size: 0.72rem !important;
            padding: 5px 11px !important;
        }
    }
</style>
@endpush

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof Swiper !== 'undefined') {
        // 1. Hero Main Banner Swiper Slider (Left Box)
        const heroSlideCount = document.querySelectorAll('.hero-main-swiper .swiper-slide').length;
        const heroSwiper = new Swiper('.hero-main-swiper', {
            slidesPerView: 1,
            loop: heroSlideCount > 1,
            observer: true,
            observeParents: true,
            updateOnWindowResize: true,
            speed: 750,
            effect: 'fade',
            fadeEffect: {
                crossFade: true
            },
            autoplay: heroSlideCount > 1 ? {
                delay: 5000,
                disableOnInteraction: false,
                pauseOnMouseEnter: true,
            } : false,
            grabCursor: true,
            pagination: {
                el: '.hero-dash-pagination',
                clickable: true,
                bulletClass: 'hero-dash-item',
                bulletActiveClass: 'active',
                renderBullet: function(index, className) {
                    return '<button type="button" class="' + className + '" aria-label="Diapositive ' + (index + 1) + '"></button>';
                }
            },
            navigation: {
                prevEl: '.hero-swiper-prev',
                nextEl: '.hero-swiper-next',
            },
            keyboard: {
                enabled: true,
                onlyInViewport: true,
            },
        });

        // 2. Popular Categories Swiper Slider
        const catSwiper = new Swiper('.popular-cats-swiper', {
            slidesPerView: 3,
            slidesPerGroup: 3,
            spaceBetween: 8,
            watchSlidesProgress: true,
            grabCursor: true,
            loop: true,
            loopAddBlankSlides: true,
            speed: 500,
            navigation: {
                prevEl: '#catSwiperPrev',
                nextEl: '#catSwiperNext',
            },
            pagination: {
                el: '.popular-cats-pagination',
                clickable: true,
                bulletClass: 'cat-swiper-dot',
                bulletActiveClass: 'cat-swiper-dot-active',
            },
            breakpoints: {
                480: {
                    slidesPerView: 3,
                    slidesPerGroup: 3,
                    spaceBetween: 10,
                },
                576: {
                    slidesPerView: 4,
                    slidesPerGroup: 4,
                    spaceBetween: 10,
                },
                768: {
                    slidesPerView: 5,
                    slidesPerGroup: 5,
                    spaceBetween: 12,
                },
                992: {
                    slidesPerView: 6,
                    slidesPerGroup: 6,
                    spaceBetween: 14,
                },
                1200: {
                    slidesPerView: 8,
                    slidesPerGroup: 8,
                    spaceBetween: 16,
                },
            },
            keyboard: {
                enabled: true,
                onlyInViewport: true,
            },
        });
    }
});
</script>
@endpush
