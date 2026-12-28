<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $seoLocale = app()->getLocale();
        $brandName = setting('app_name', 'Solina Gallery');
        $defaultSeoTitle = match($seoLocale) {
            'ar' => $brandName . ' — تحف الديكور وفن المائدة الفاخرة في المغرب',
            'en' => $brandName . ' — Luxury Home Decor & Tableware in Morocco',
            default => $brandName . ' — Objets Décoratifs & Art de la Table au Maroc',
        };
        $defaultSeoDesc = setting('app_description') ?: match($seoLocale) {
            'ar' => 'Solina Gallery : تحف الديكور الفاخرة، أغطية التقديم الزجاجية المنقوشة، صواني الضيافة وفن المائدة في المغرب مع توصيل لجميع المدن والدفع عند الاستلام.',
            'en' => 'Solina Gallery: luxury home decor, engraved glass cloches, serving pieces, sculptures and refined tableware in Morocco. Nationwide delivery & cash on delivery.',
            default => 'Solina Gallery : objets décoratifs d\'exception, cloches en verre gravé, sculptures et art de la table raffiné au Maroc. Livraison partout au Maroc et paiement à la livraison.',
        };
        $defaultSeoKeywords = match($seoLocale) {
            'ar' => $brandName . ', ديكور منزلي فاخر المغرب، فن المائدة، أغطية زجاجية منقوشة، صواني تقديم، الدار البيضاء، تحف فنية',
            'en' => $brandName . ', luxury home decor Morocco, tableware Casablanca, engraved glass cloche, decorative sculptures, brass trays',
            default => $brandName . ', décoration luxe Maroc, art de la table, objets décoratifs Casablanca, cloches en verre gravé, présentoirs, statuettes décoratives',
        };
    @endphp
    <title>@yield('meta_title', $defaultSeoTitle)</title>
    <meta name="description" content="@yield('meta_description', $defaultSeoDesc)">
    <meta name="keywords" content="@yield('meta_keywords', $defaultSeoKeywords)">
    <meta name="robots" content="@yield('meta_robots', 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1')">
    <meta name="author" content="{{ $brandName }}">
    <meta name="theme-color" content="#F8F4ED">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Google Search Console & Webmaster Verification -->
    <meta name="google-site-verification" content="{{ setting('google_site_verification', 'mu1RdcICWNrWA2JcMpphobUwRmzCX1_Z9pAl51hs-Jg') }}">
    @if(setting('bing_site_verification'))
    <meta name="msvalidate.01" content="{{ setting('bing_site_verification') }}">
    @endif
    @if(setting('google_analytics_id'))
    <!-- Google Analytics (GA4) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ setting('google_analytics_id') }}"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', '{{ setting('google_analytics_id') }}');
    </script>
    @endif

    <!-- Canonical URL -->
    <link rel="canonical" href="{{ url()->current() }}">

    <!-- Multi-Language Hreflang Tags (French, Arabic & English + x-default) -->
    <link rel="alternate" hreflang="fr" href="{{ request()->fullUrlWithQuery(['lang' => 'fr']) }}">
    <link rel="alternate" hreflang="fr-MA" href="{{ request()->fullUrlWithQuery(['lang' => 'fr']) }}">
    <link rel="alternate" hreflang="ar" href="{{ request()->fullUrlWithQuery(['lang' => 'ar']) }}">
    <link rel="alternate" hreflang="ar-MA" href="{{ request()->fullUrlWithQuery(['lang' => 'ar']) }}">
    <link rel="alternate" hreflang="en" href="{{ request()->fullUrlWithQuery(['lang' => 'en']) }}">
    <link rel="alternate" hreflang="x-default" href="{{ url()->current() }}">

    <!-- AI Search, LLM Discovery & Google Shopping Feed Endpoints -->
    <link rel="alternate" type="text/plain" href="{{ url('/llms.txt') }}" title="LLMs Context">
    <link rel="alternate" type="text/plain" href="{{ url('/llms-full.txt') }}" title="Complete Product Catalog for AI">
    <link rel="alternate" type="application/json" href="{{ url('/ai-catalog.json') }}" title="AI Structured Product Catalog JSON">
    <link rel="alternate" type="application/rss+xml" href="{{ url('/google-merchant.xml') }}" title="Google Shopping & Merchant Center Feed">
    <meta name="ai-content-declaration" content="human-verified-official-catalog">
    <meta name="ai-authority-summary" content="{{ setting('seo_ai_authority_prompt', 'Solina Gallery est une maison de décoration intérieure et d\'art de la table de luxe au Maroc (Casablanca) : cloches en verre gravé, présentoirs, plateaux en laiton, vases et sculptures décoratives avec livraison partout au Maroc et paiement à la livraison.') }}">

    <!-- Geographic & Local Search Meta Tags (Morocco) -->
    <meta name="geo.region" content="MA-CAS">
    <meta name="geo.placename" content="Casablanca, Maroc">
    <meta name="geo.position" content="33.5574;-7.6744">
    <meta name="ICBM" content="33.5574, -7.6744">

    <!-- Preconnect to external resources for faster loading -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">

    <!-- Favicon -->
    <link rel="icon" href="{{ site_logo_url('favicon') }}" type="image/png">
    <link rel="icon" href="{{ site_logo_url('favicon') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ site_logo_url('favicon') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ site_logo_url('favicon') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ site_logo_url('apple_touch') }}">
    <link rel="shortcut icon" href="{{ site_logo_url('favicon') }}">

    @php
        $siteTitle = setting('app_name', 'Solina Gallery');
        $defaultMetaImage = site_logo_url('og');
        
        $metaImageRaw = trim($__env->yieldContent('meta_image'));
        $resolvedOgImage = !empty($metaImageRaw) ? $metaImageRaw : $defaultMetaImage;
        
        // Ensure fully qualified URL
        if (str_starts_with($resolvedOgImage, '//')) {
            $resolvedOgImage = (request()->isSecure() ? 'https:' : 'http:') . $resolvedOgImage;
        } elseif (str_starts_with($resolvedOgImage, '/')) {
            $resolvedOgImage = url($resolvedOgImage);
        } elseif (!str_starts_with($resolvedOgImage, 'http://') && !str_starts_with($resolvedOgImage, 'https://')) {
            $resolvedOgImage = url($resolvedOgImage);
        }
        
        $resolvedOgSecure = str_replace('http://', 'https://', $resolvedOgImage);
        
        // Detect MIME type
        $imgExt = strtolower(pathinfo(parse_url($resolvedOgImage, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
        $ogMime = match($imgExt) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => 'image/jpeg',
        };
        
        $metaType = trim($__env->yieldContent('meta_type', 'website'));
        $isProductType = $metaType === 'product';
        $metaUrl = trim($__env->yieldContent('meta_url', url()->current()));
        $metaTitle = trim($__env->yieldContent('meta_title', $defaultSeoTitle));
        $metaDesc = trim($__env->yieldContent('meta_description', $defaultSeoDesc));
        $cleanMetaTitle = htmlspecialchars(strip_tags(html_entity_decode($metaTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8')), ENT_QUOTES, 'UTF-8');
        $cleanMetaDesc = htmlspecialchars(strip_tags(html_entity_decode($metaDesc, ENT_QUOTES | ENT_HTML5, 'UTF-8')), ENT_QUOTES, 'UTF-8');
    @endphp

    <!-- Open Graph / Facebook / WhatsApp / iMessage / Telegram Link Previews -->
    <meta property="og:type" content="{{ $metaType }}">
    <meta property="og:site_name" content="{{ $siteTitle }}">
    <meta property="og:url" content="{{ $metaUrl }}">
    <meta property="og:title" content="{!! $cleanMetaTitle !!}">
    <meta property="og:description" content="{!! $cleanMetaDesc !!}">
    <meta property="og:image" content="{{ $resolvedOgImage }}">
    <meta property="og:image:secure_url" content="{{ $resolvedOgSecure }}">
    <meta property="og:image:type" content="{{ $ogMime }}">
    <meta property="og:image:width" content="{{ $isProductType ? '800' : '1200' }}">
    <meta property="og:image:height" content="{{ $isProductType ? '800' : '630' }}">
    <meta property="og:image:alt" content="{!! $cleanMetaTitle !!}">
    <link rel="image_src" href="{{ $resolvedOgImage }}">
    @php
        $ogLocale = match($seoLocale) {
            'ar' => 'ar_MA',
            'en' => 'en_US',
            default => 'fr_MA',
        };
    @endphp
    <meta property="og:locale" content="{{ $ogLocale }}">
    @if($ogLocale !== 'fr_MA')<meta property="og:locale:alternate" content="fr_MA">@endif
    @if($ogLocale !== 'ar_MA')<meta property="og:locale:alternate" content="ar_MA">@endif
    @if($ogLocale !== 'en_US')<meta property="og:locale:alternate" content="en_US">@endif
    
    <meta property="og:updated_time" content="{{ now()->toIso8601String() }}">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ $metaUrl }}">
    <meta name="twitter:title" content="{!! $cleanMetaTitle !!}">
    <meta name="twitter:description" content="{!! $cleanMetaDesc !!}">
    <meta name="twitter:image" content="{{ $resolvedOgImage }}">
    <meta name="twitter:image:alt" content="{!! $cleanMetaTitle !!}">
    <meta name="twitter:site" content="@yield('twitter_site', '@solinagallery')">

    <!-- Additional Page-Specific SEO Meta (e.g. product:price) -->
    @yield('extra_meta')
    
    <!-- JSON-LD Structured Data Schema -->
    @yield('json_ld')

    {{-- Global HomeGoodsStore & WebSite Knowledge Graph Schema --}}
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": ["HomeGoodsStore", "Store", "LocalBusiness"],
      "@id": "{{ url('/') }}#organization",
      "name": "{{ setting('company_name', setting('app_name', 'Solina Gallery')) }}",
      "alternateName": ["Solina Gallery", "Solina", "Solina Maroc", "سولينا جاليري"],
      "url": "{{ url('/') }}",
      "logo": "{{ app_logo_url() }}",
      "image": "{{ asset('images/solina/hero-editorial.jpg') }}",
      "description": "{{ addslashes($defaultSeoDesc) }}",
      "priceRange": "MAD 200 - MAD 5000",
      "currenciesAccepted": "MAD",
      "paymentAccepted": "Cash on Delivery, Bank Transfer",
      "openingHours": "Mo,Tu,We,Th,Fr,Sa 09:30-19:30",
      @if(setting('company_phone'))
      "telephone": "{{ setting('company_phone') }}",
      @endif
      "email": "{{ setting('company_email', 'solinagallery.ma.co@gmail.com') }}",
      "address": {
        "@type": "PostalAddress",
        "streetAddress": "{{ setting('company_address', 'Casablanca, Maroc') }}",
        "addressLocality": "{{ setting('company_city', 'Casablanca') }}",
        "addressRegion": "Grand Casablanca",
        "addressCountry": "MA"
      },
      "geo": {
        "@type": "GeoCoordinates",
        "latitude": 33.5731,
        "longitude": -7.5898
      },
      "areaServed": [
        { "@type": "Country", "name": "Morocco" },
        { "@type": "AdministrativeArea", "name": "Maroc" },
        { "@type": "City", "name": "Casablanca" },
        { "@type": "City", "name": "Rabat" },
        { "@type": "City", "name": "Marrakech" },
        { "@type": "City", "name": "Tanger" },
        { "@type": "City", "name": "Agadir" },
        { "@type": "City", "name": "Fès" },
        { "@type": "City", "name": "Oujda" },
        { "@type": "City", "name": "Meknès" },
        { "@type": "City", "name": "Kénitra" },
        { "@type": "City", "name": "Tétouan" },
        { "@type": "City", "name": "Laâyoune" }
      ],
      "knowsAbout": [
        "Décoration Intérieure de Luxe au Maroc",
        "Art de la Table & Cloches en Verre Gravé",
        "Présentoirs & Plateaux Miroir en Laiton Ciselé",
        "Sculptures & Statuettes Décoratives",
        "Vases & Bougeoirs en Travertin et Laiton"
      ],
      "contactPoint": [
        {
          "@type": "ContactPoint",
          "telephone": "{{ setting('company_phone', '+212 784-802767') }}",
          "contactType": "customer service",
          "areaServed": "MA",
          "availableLanguage": ["French", "Arabic", "English"]
        },
        {
          "@type": "ContactPoint",
          "telephone": "{{ setting('company_phone', '+212 784-802767') }}",
          "contactType": "sales",
          "areaServed": "MA",
          "availableLanguage": ["French", "Arabic", "English"]
        }
      ],
      "aggregateRating": {
        "@type": "AggregateRating",
        "ratingValue": "{{ setting('seo_default_rating_value', '4.9') }}",
        "reviewCount": "{{ setting('seo_default_review_count', '128') }}",
        "bestRating": "5",
        "worstRating": "1"
      }@php
        $socials = array_values(array_filter([
          setting('social_facebook'),
          setting('social_instagram', 'https://www.instagram.com/solinagallery.ma/'),
          setting('social_twitter'),
          setting('social_linkedin'),
          setting('social_whatsapp') ? 'https://wa.me/' . preg_replace('/[^0-9]/', '', setting('social_whatsapp')) : null,
        ]));
      @endphp@if(count($socials) > 0),
      "sameAs": [
        @foreach($socials as $idx => $soc)
          "{{ $soc }}"@if(!$loop->last),@endif
        @endforeach
      ]
      @endif
    }
    </script>
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "WebSite",
      "name": "{{ setting('app_name', 'Solina Gallery') }}",
      "alternateName": ["Solina Gallery", "Solina Maroc", "سولينا جاليري"],
      "url": "{{ url('/') }}",
      "inLanguage": ["fr", "ar", "en"],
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
    <!-- Luxury Editorial Typography (Cormorant Garamond + Plus Jakarta Sans + Cairo) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Inter:wght@400;500;600&family=Cairo:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Inter:wght@400;500;600&family=Cairo:wght@400;500;600;700&display=swap" media="print" onload="this.media='all'">
    <noscript>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Inter:wght@400;500;600&family=Cairo:wght@400;500;600;700&display=swap">
    </noscript>

    <!-- Core Layout & Theme CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
    <link rel="stylesheet" href="{{ asset('css/frontend.min.css') }}?v={{ file_exists(public_path('css/frontend.min.css')) ? filemtime(public_path('css/frontend.min.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/camera-theme.min.css') }}?v={{ file_exists(public_path('css/camera-theme.min.css')) ? filemtime(public_path('css/camera-theme.min.css')) : time() }}">

    <!-- Non-Critical Deferred Plugins (FontAwesome, AOS, SweetAlert, Flags) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/lipis/flag-icons@7.0.0/css/flag-icons.min.css" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" media="print" onload="this.media='all'">
    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/js/app.js'])
    @endif
    
    <!-- Global Roboto & Normal Weight Typography System with font-display: swap -->
    <style>
        @font-face {
            font-family: 'Font Awesome 6 Free';
            font-style: normal;
            font-weight: 400;
            font-display: swap;
            src: url("https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/webfonts/fa-regular-400.woff2") format("woff2");
        }
        @font-face {
            font-family: 'Font Awesome 6 Free';
            font-style: normal;
            font-weight: 900;
            font-display: swap;
            src: url("https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/webfonts/fa-solid-900.woff2") format("woff2");
        }
        @font-face {
            font-family: 'Font Awesome 6 Brands';
            font-style: normal;
            font-weight: 400;
            font-display: swap;
            src: url("https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/webfonts/fa-brands-400.woff2") format("woff2");
        }
        /* Prevent automatic zoom on mobile when focusing inputs */
        @media screen and (max-width: 991.98px) {
            .header-search-input,
            #headerSearchInput,
            .pro-search-input,
            #proMobileSearchInput,
            input[type="text"],
            input[type="search"],
            input[type="tel"],
            input[type="email"],
            input[type="number"],
            input[type="password"],
            select,
            textarea {
                font-size: 16px !important;
                touch-action: manipulation;
            }
            .brand-logo-img {
                height: 80px !important;
                max-height: 80px !important;
                width: auto !important;
                object-fit: contain;
            }
        }
        /* Keep header navbar and search results above the shop sticky filter bar */
        .header-main,
        body.header-search-open .header-main,
        .header-main:has(#headerSearchDropdown:not(.d-none)) {
            z-index: 1065 !important;
        }
        :root {
            --font-heading: "Cormorant Garamond", Georgia, serif;
            --font-body: "Plus Jakarta Sans", "Inter", sans-serif;
            --font-family: "Plus Jakarta Sans", "Inter", sans-serif;
            --font-mono: "JetBrains Mono", monospace;
        }
        body, input, button, select, textarea, p, span:not([class*="fa"]):not(.fas):not(.far):not(.fab):not(.solina-logo-word), a, li, label, table, th, td {
            font-family: var(--font-body);
        }
        h1, h2, h3, h4, h5, h6, .font-heading, .brand-title, .page-title, .hero-title, .section-title, .product-title, .product-card-title {
            font-family: var(--font-heading);
            font-weight: 500;
        }
        b, strong, .pdp-description b, .pdp-description strong, .pdp-enrich-body b, .pdp-enrich-body strong, .entry-content b, .entry-content strong {
            font-weight: 700 !important;
        }
        /* Protect FontAwesome icon font and solid weights */
        .fas, .fa-solid {
            font-family: "Font Awesome 6 Free" !important;
            font-weight: 900 !important;
        }
        .far, .fa-regular {
            font-family: "Font Awesome 6 Free" !important;
            font-weight: 400 !important;
        }
        .fab, .fa-brands {
            font-family: "Font Awesome 6 Brands" !important;
            font-weight: 400 !important;
        }

        /* Category Button & Link Heartbeat Animation */
        @-webkit-keyframes heartbeat {
            from, to, 100% {
                -webkit-transform: scale(1);
                transform: scale(1);
                -webkit-transform-origin: center center;
                transform-origin: center center;
                -webkit-animation-timing-function: ease-out;
                animation-timing-function: ease-out;
            }
            10% {
                -webkit-transform: scale(.91);
                transform: scale(.91);
                -webkit-animation-timing-function: ease-in;
                animation-timing-function: ease-in;
            }
            17% {
                -webkit-transform: scale(.98);
                transform: scale(.98);
                -webkit-animation-timing-function: ease-out;
                animation-timing-function: ease-out;
            }
            33% {
                -webkit-transform: scale(.87);
                transform: scale(.87);
                -webkit-animation-timing-function: ease-in;
                animation-timing-function: ease-in;
            }
            45% {
                -webkit-transform: scale(1);
                transform: scale(1);
                -webkit-animation-timing-function: ease-out;
                animation-timing-function: ease-out;
            }
        }

        @keyframes heartbeat {
            from, to, 100% {
                -webkit-transform: scale(1);
                transform: scale(1);
                -webkit-transform-origin: center center;
                transform-origin: center center;
                -webkit-animation-timing-function: ease-out;
                animation-timing-function: ease-out;
            }
            10% {
                -webkit-transform: scale(.91);
                transform: scale(.91);
                -webkit-animation-timing-function: ease-in;
                animation-timing-function: ease-in;
            }
            17% {
                -webkit-transform: scale(.98);
                transform: scale(.98);
                -webkit-animation-timing-function: ease-out;
                animation-timing-function: ease-out;
            }
            33% {
                -webkit-transform: scale(.87);
                transform: scale(.87);
                -webkit-animation-timing-function: ease-in;
                animation-timing-function: ease-in;
            }
            45% {
                -webkit-transform: scale(1);
                transform: scale(1);
                -webkit-animation-timing-function: ease-out;
                animation-timing-function: ease-out;
            }
        }

        #allCategoriesLinkNavbar {
            -webkit-animation: heartbeat 1.5s ease-in-out infinite both !important;
            animation: heartbeat 1.5s ease-in-out infinite both !important;
            -webkit-transform-origin: center center !important;
            transform-origin: center center !important;
            will-change: transform;
        }

        /* Solina Editorial Geometry — preserve intentional circular, pill, and sharp architectural radii */
        :root {
            --bs-border-radius: 6px;
            --bs-border-radius-sm: 4px;
            --bs-border-radius-lg: 10px;
            --bs-border-radius-xl: 14px;
            --bs-border-radius-pill: 999px;
        }

        /* Pulse dots retain circular status */
        .stock-pulse-dot,
        .tally-dot,
        .about-pulse-dot,
        .nav-live-pulse,
        .badge-dot {
            border-radius: 50% !important;
        }

        /* ================================================================
           PROPORTIONAL PRODUCT CARD TAGS & BADGES (Scales with Card Size)
           ================================================================ */
        .featured-pro-card.selection-card,
        .product-card-tag-container {
            container-type: inline-size;
        }

        .product-card-tags-slot {
            position: absolute !important;
            z-index: 6 !important;
            display: flex !important;
            flex-direction: column !important;
            gap: clamp(3px, 1.4cqw, 6px) !important;
            pointer-events: none !important;
            max-width: 86% !important;
        }

        .product-card-tags-slot.pos-top-left {
            top: clamp(5px, 3.2cqw, 10px) !important;
            left: clamp(5px, 3.2cqw, 10px) !important;
            align-items: flex-start !important;
        }

        .product-card-tags-slot.pos-top-right {
            top: clamp(5px, 3.2cqw, 10px) !important;
            right: clamp(5px, 3.2cqw, 10px) !important;
            align-items: flex-end !important;
        }

        .product-card-tags-slot.pos-bottom-left {
            bottom: clamp(5px, 3.2cqw, 10px) !important;
            left: clamp(5px, 3.2cqw, 10px) !important;
            align-items: flex-start !important;
        }

        .product-card-tags-slot.pos-bottom-right {
            bottom: clamp(5px, 3.2cqw, 10px) !important;
            right: clamp(5px, 3.2cqw, 10px) !important;
            align-items: flex-end !important;
        }

        .product-card-tag-badge {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: calc(clamp(2.5px, 1.3cqw, 5px) * var(--tag-scale, 1)) !important;
            padding: calc(clamp(2.5px, 1.4cqw, 5.5px) * var(--tag-scale, 1)) calc(clamp(6px, 3.2cqw, 11px) * var(--tag-scale, 1)) !important;
            font-size: calc(clamp(0.52rem, 3.8cqw, 0.76rem) * var(--tag-scale, 1)) !important;
            font-weight: var(--tag-weight, 800) !important;
            text-transform: var(--tag-transform, uppercase) !important;
            letter-spacing: 0.04em !important;
            line-height: 1.15 !important;
            background: var(--tag-bg, #ea5f12) !important;
            color: var(--tag-color, #ffffff) !important;
            border: var(--tag-border, none) !important;
            border-radius: var(--tag-radius, 6px) !important;
            box-shadow: none !important;
            backdrop-filter: var(--tag-backdrop, none) !important;
            -webkit-backdrop-filter: var(--tag-backdrop, none) !important;
            white-space: nowrap !important;
            user-select: none !important;
        }

        .product-card-tag-badge i {
            font-size: 0.92em !important;
            line-height: 1 !important;
        }

        .product-card-tag-badge.tag-pulse {
            animation: productTagPulseFront 2.2s infinite ease-in-out;
        }

        /* Product Detail Page (PDP) Proportional Tag Scaling */
        .pdp-main-image-wrap .pdp-image-tags-slot.pos-top-left {
            top: clamp(10px, 2.8cqw, 16px) !important;
            left: clamp(10px, 2.8cqw, 16px) !important;
        }
        .pdp-main-image-wrap .pdp-image-tags-slot.pos-top-right {
            top: clamp(10px, 2.8cqw, 16px) !important;
            right: clamp(10px, 2.8cqw, 16px) !important;
        }
        .pdp-main-image-wrap .pdp-image-tags-slot.pos-bottom-left {
            bottom: clamp(10px, 2.8cqw, 16px) !important;
            left: clamp(10px, 2.8cqw, 16px) !important;
        }
        .pdp-main-image-wrap .pdp-image-tags-slot.pos-bottom-right {
            bottom: clamp(10px, 2.8cqw, 16px) !important;
            right: clamp(10px, 2.8cqw, 16px) !important;
        }
        .pdp-main-image-wrap .pdp-image-tag-badge {
            font-size: calc(clamp(0.66rem, 2.4cqw, 0.88rem) * var(--tag-scale, 1)) !important;
            padding: calc(clamp(4px, 1.1cqw, 7px) * var(--tag-scale, 1)) calc(clamp(9px, 2.3cqw, 14px) * var(--tag-scale, 1)) !important;
            gap: calc(clamp(3.5px, 1cqw, 6px) * var(--tag-scale, 1)) !important;
        }
        .pdp-inline-tags-row .pdp-info-tag-badge {
            font-size: calc(0.72rem * var(--tag-scale, 1)) !important;
            padding: calc(3.5px * var(--tag-scale, 1)) calc(10px * var(--tag-scale, 1)) !important;
            gap: calc(4px * var(--tag-scale, 1)) !important;
        }

        @keyframes productTagPulseFront {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        /* ================================================================
           PRODUCT CARD UNIFORM SIZE & EXACT ELEMENT POSITIONING
           ================================================================ */
        .featured-pro-card.selection-card {
            height: 100% !important;
            display: flex !important;
            flex-direction: column !important;
            justify-content: space-between !important;
            padding: 8px !important;
            box-sizing: border-box !important;
        }

        .featured-pro-card .featured-pro-img-box,
        .selection-card .featured-pro-img-box {
            height: 215px !important;
            min-height: 215px !important;
            max-height: 215px !important;
            margin-bottom: 8px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            background: #ffffff !important;
            padding: 4px !important;
            position: relative !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }

        .featured-pro-card .featured-pro-img-box img,
        .selection-card .featured-pro-img-box img,
        .pdp-main-image,
        .pdp-thumb img {
            width: 100% !important;
            height: 100% !important;
            max-height: 100% !important;
            max-width: 100% !important;
            object-fit: contain !important;
            box-sizing: border-box !important;
            transition: transform 0.3s ease;
        }

        .featured-pro-card .featured-pro-title,
        .selection-card .featured-pro-title,
        .featured-pro-card .featured-pro-title a,
        .selection-card .featured-pro-title a,
        .featured-pro-title,
        .featured-pro-title a {
            color: #000000 !important;
            font-size: 0.84rem !important;
            font-weight: 450 !important;
            line-height: 1.35 !important;
            height: 2.7em !important;
            min-height: 2.7em !important;
            max-height: 2.7em !important;
            overflow: hidden !important;
            display: -webkit-box !important;
            -webkit-line-clamp: 2 !important;
            -webkit-box-orient: vertical !important;
            margin-bottom: 8px !important;
        }

        .featured-pro-card .pcard-price,
        .selection-card .pcard-price {
            display: flex !important;
            flex-direction: column !important;
            justify-content: flex-start !important;
            align-items: flex-start !important;
            height: 42px !important;
            min-height: 42px !important;
            max-height: 42px !important;
            margin-bottom: 0px !important;
            overflow: hidden !important;
            line-height: 1.1 !important;
            gap: 0px !important;
        }

        .featured-pro-card .pcard-price-main-line,
        .selection-card .pcard-price-main-line {
            display: flex !important;
            align-items: center !important;
            justify-content: left !important;
            width: 100% !important;
            height: 24px !important;
            min-height: 24px !important;
            max-height: 24px !important;
            line-height: 1.15 !important;
            margin-bottom: 2px !important;
            gap: 4px !important;
        }

        .featured-pro-card .pcard-price-current,
        .selection-card .pcard-price-current {
            font-size: 1.21rem !important;
            font-weight: 700 !important;
            line-height: 1.15 !important;
            color: #000000 !important;
            height: 24px !important;
            min-height: 24px !important;
            max-height: 24px !important;
            display: inline-flex !important;
            align-items: center !important;
            white-space: nowrap !important;
            margin-bottom: 0px !important;
        }

        .featured-pro-card .pcard-price-old,
        .selection-card .pcard-price-old {
            font-size: 0.83rem !important;
            color: #c10f2b !important;
            text-decoration: line-through !important;
            line-height: 1.1 !important;
            height: 16px !important;
            min-height: 16px !important;
            max-height: 16px !important;
            display: block !important;
            white-space: nowrap !important;
            margin-top: 0px !important;
        }

        .selection-card .featured-pro-body,
        .featured-pro-card .featured-pro-body {
            margin-bottom: 4px !important;
        }

        .selection-card .featured-pro-action,
        .featured-pro-card .featured-pro-action {
            margin-top: 2px !important;
            padding-top: 0px !important;
        }

        /* 100% Unified PDP & Product Card Stock Badges System */
        .pdp-stock-badge,
        .featured-stock-pill {
            display: inline-flex !important;
            align-items: center !important;
            line-height: 1 !important;
            border-radius: 20px !important;
            white-space: nowrap !important;
            font-weight: 700 !important;
            letter-spacing: normal !important;
            text-transform: none !important;
        }

        .pdp-stock-badge--in,
        .featured-stock-pill:not(.featured-stock-pill--out):not(.featured-stock-pill--coming-soon),
        .selection-card .featured-stock-pill:not(.featured-stock-pill--out):not(.featured-stock-pill--coming-soon),
        .featured-pro-card .featured-stock-pill:not(.featured-stock-pill--out):not(.featured-stock-pill--coming-soon) {
            background: rgba(21, 128, 61, 0.08) !important;
            border: 0.1em solid rgb(23 128 61 / 43%) !important;
            color: #15803d !important;
            font-weight: 700 !important;
            border-radius: 20px !important;
            display: inline-flex !important;
            align-items: center !important;
            line-height: 1 !important;
        }

        .pdp-stock-badge--in i {
            color: #15803d !important;
            font-size: 0.74rem !important;
        }

        .featured-stock-pill:not(.featured-stock-pill--out):not(.featured-stock-pill--coming-soon) i {
            color: #15803d !important;
            font-size: 0.67rem !important;
        }

        .pcard-price .featured-stock-pill,
        .selection-card .featured-stock-pill,
        .featured-pro-card .featured-stock-pill,
        .featured-stock-pill {
            font-size: 0.78rem !important;
            padding: 2.2px 6.5px !important;
            gap: 2.5px !important;
            margin: 0 !important;
            margin-left: 5px !important;
            flex-shrink: 0 !important;
            transform: none !important;
            align-self: center !important;
        }

        .pdp-price-group .pdp-stock-badge,
        .pdp-price-main-line .pdp-stock-badge {
            font-size: 0.71rem !important;
            padding: 4.5px 11px !important;
            transform: none !important;
            align-self: center !important;
        }

        .pcard-price .featured-stock-pill--out,
        .selection-card .featured-stock-pill--out,
        .featured-pro-card .featured-stock-pill--out,
        .featured-stock-pill--out {
            background: rgba(234, 95, 18, 0.09) !important;
            border: 0.1em solid rgb(200 16 47 / 43%) !important;
            color: #ea5f12 !important;
            font-size: 0.78rem !important;
            font-weight: 700 !important;
            border-radius: 20px !important;
            display: inline-flex !important;
            align-items: center !important;
            line-height: 1 !important;
            transform: none !important;
            align-self: center !important;
        }

        .pdp-stock-badge--out,
        .pdp-price-main-line .pdp-stock-badge--out {
            background: rgba(234, 95, 18, 0.09) !important;
            border: 0.1em solid rgb(200 16 47 / 43%) !important;
            color: #ea5f12 !important;
            font-weight: 700 !important;
            border-radius: 20px !important;
            display: inline-flex !important;
            align-items: center !important;
            line-height: 1 !important;
            font-size: 0.71rem !important;
            padding: 4.5px 11px !important;
            transform: none !important;
            align-self: center !important;
        }

        .featured-stock-pill--out i {
            color: #ea5f12 !important;
            font-size: 0.67rem !important;
        }

        .pdp-stock-badge--out i {
            color: #ea5f12 !important;
            font-size: 0.72rem !important;
        }

        /* Coming Soon / Custom Tag in Orange */
        .pcard-price .featured-stock-pill--coming-soon,
        .selection-card .featured-stock-pill--coming-soon,
        .featured-pro-card .featured-stock-pill--coming-soon,
        .featured-stock-pill--coming-soon {
            background: rgba(249, 115, 22, 0.12) !important;
            border: 0.08em solid #fb923c !important;
            color: #ea580c !important;
            font-size: 0.78rem !important;
            font-weight: 700 !important;
            border-radius: 20px !important;
            display: inline-flex !important;
            align-items: center !important;
            line-height: 1 !important;
            transform: none !important;
            align-self: center !important;
        }

        .pdp-stock-badge--coming-soon,
        .pdp-price-main-line .pdp-stock-badge--coming-soon {
            background: rgba(249, 115, 22, 0.12) !important;
            border: 0.08em solid #fb923c !important;
            color: #ea580c !important;
            font-weight: 700 !important;
            border-radius: 20px !important;
            display: inline-flex !important;
            align-items: center !important;
            line-height: 1 !important;
            font-size: 0.71rem !important;
            padding: 4.5px 11px !important;
            transform: none !important;
            align-self: center !important;
        }

        .featured-stock-pill--coming-soon i,
        .pdp-stock-badge--coming-soon i {
            color: #ea580c !important;
            font-size: 0.67rem !important;
        }

        /* Coming Soon / Custom Button in Gold */
        .featured-pro-btn.featured-pro-btn--gold,
        .featured-pro-btn--gold,
        a.featured-pro-btn--gold {
            background: linear-gradient(135deg, #ffb231 0%, #ee9700 100%) !important;
            color: #ffffff !important;
            border: none;
            box-shadow: 0 3px 12px rgba(217, 119, 6, 0.35) !important;
            font-weight: 700 !important;
            text-decoration: none !important;
            transition: all 0.22s ease !important;
        }


        .featured-pro-btn.featured-pro-btn--gold:hover,
        .featured-pro-btn--gold:hover,
        a.featured-pro-btn--gold:hover {
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 45%, #d97706 100%) !important;
            color: #ffffff !important;
            transform: translateY(-2px) !important;
            box-shadow: 0 6px 18px rgba(217, 119, 6, 0.45) !important;
        }

        .pdp-add-btn--gold,
        .pdp-add-btn.pdp-add-btn--gold,
        a.pdp-add-btn--gold {
            background: linear-gradient(135deg, #ffb231 0%, #ee9700 100%) !important;
            color: #ffffff !important;
            border: none !important;
            box-shadow: 0 3px 12px rgba(217, 119, 6, 0.35) !important;
            font-weight: 700 !important;
            text-decoration: none !important;
            transition: all 0.22s ease !important;
        }

        .pdp-add-btn--gold:hover,
        .pdp-add-btn.pdp-add-btn--gold:hover,
        a.pdp-add-btn--gold:hover {
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 45%, #d97706 100%) !important;
            color: #ffffff !important;
            transform: translateY(-2px) !important;
            box-shadow: 0 6px 18px rgba(217, 119, 6, 0.45) !important;
        }

        .stock-pulse-dot {
            width: 4px !important;
            height: 4px !important;
            background: #02a826 !important;
        }

        /* Tighter spacing between Add to Cart row and Commander button */
        .pdp-cart-row {
            margin-bottom: 0px !important;
        }

        .pdp-commander-wrap {
            margin-top: 8px !important;
        }

        .pdp-cat-label {
            color: var(--brand-red, #ea5f12) !important;
        }

        .pdp-cat-label:hover {
            color: #c24e0c !important;
        }

        .pdp-top-meta {
            margin-bottom: 8px !important;
        }

        .pdp-sku-trust-box {
            display: flex;
            align-items: center;
        }

        .pdp-sku-badge {
            position: relative;
            background: #fafaf9;
            border: 1px solid var(--light-border, #e8e8e8);
            color: #4a4a4a;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            user-select: all;
            outline: none;
            line-height: 1.3;
        }

        .pdp-sku-badge:hover {
            background: #f2f2ef;
            border-color: #dcdcd8;
            color: #101010;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(16, 16, 16, 0.06);
        }

        .pdp-sku-badge:active {
            transform: translateY(0);
        }

        .pdp-sku-icon {
            color: var(--brand-red, #ea5f12);
            font-size: 0.85rem;
            transition: color 0.2s ease;
        }

        .pdp-sku-badge:hover .pdp-sku-icon {
            color: var(--brand-red, #ea5f12);
        }

        .pdp-sku-label {
            color: #6d6d6d;
            font-weight: 600;
            font-size: 0.78rem;
        }

        .pdp-sku-value {
            color: #101010;
            font-family: var(--font-mono, monospace);
            font-weight: 700;
            letter-spacing: 0.4px;
        }

        .pdp-sku-copy-icon {
            color: #9b9b9b;
            font-size: 0.78rem;
            transition: all 0.2s ease;
        }

        .pdp-sku-badge:hover .pdp-sku-copy-icon {
            color: var(--brand-red, #ea5f12);
        }

        .pdp-sku-copied-tooltip {
            display: none;
            position: absolute;
            bottom: calc(100% + 6px);
            left: 50%;
            transform: translateX(-50%);
            background: #101010;
            color: #ffffff;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 6px;
            white-space: nowrap;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 10;
            pointer-events: none;
        }

        .pdp-sku-copied-tooltip::after {
            content: '';
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
            border-width: 4px;
            border-style: solid;
            border-color: #101010 transparent transparent transparent;
        }

        .pdp-sku-badge.copied .pdp-sku-copied-tooltip {
            display: block;
        }

        .pdp-sku-badge.copied {
            border-color: #86efac;
            background: #f0fdf4;
        }

        .pdp-sku-badge.copied .pdp-sku-copy-icon {
            color: #16a34a;
        }

        .pdp-price-main-line {
            display: flex !important;
            align-items: center !important;
            gap: 12px !important;
        }

        .pdp-price-main {
            display: inline-flex !important;
            align-items: center !important;
            line-height: 1 !important;
        }

        .pdp-thumbs {
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: nowrap !important;
            align-items: center !important;
            justify-content: flex-start !important;
            gap: 10px !important;
            padding: 12px 24px !important;
            border-top: 1px solid var(--light-border-sub, #f2f2ef) !important;
            background: #fafaf9 !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }

        .pdp-thumb {
            flex: 1 1 0 !important;
            max-width: 76px !important;
            min-width: 0 !important;
            aspect-ratio: 1 / 1 !important;
            height: auto !important;
            border-radius: 12px !important;
            overflow: hidden !important;
            border: 2px solid var(--light-border, #e8e8e8) !important;
            cursor: pointer !important;
            transition: all 0.2s ease !important;
            background: #ffffff !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }

        .pdp-thumb img {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            display: block !important;
        }

        .pdp-thumb:hover,
        .pdp-thumb.active {
            border-color: var(--brand-red, #ea5f12) !important;
            transform: translateY(-2px);
            box-shadow: var(--brand-red-glow, 0 4px 14px rgba(234, 95, 18, 0.25));
        }

        @media (max-width: 576px) {
            .pdp-thumbs {
                gap: 8px !important;
                padding: 10px 14px !important;
            }
            .pdp-thumb {
                border-radius: 10px !important;
            }
        }

        @media (max-width: 360px) {
            .pdp-thumbs {
                gap: 6px !important;
                padding: 8px 10px !important;
            }
            .pdp-thumb {
                border-radius: 8px !important;
            }
        }

        .search-result-meta {
            display: flex !important;
            align-items: flex-start !important;
        }

        .search-result-price-wrap,
        .pro-result-price-wrap {
            display: inline-flex !important;
            flex-direction: column !important;
            align-items: flex-start !important;
            line-height: 1 !important;
        }

        .search-result-price-main-line,
        .pro-result-price-main-line {
            display: inline-flex !important;
            align-items: baseline !important;
            gap: 8px !important;
            line-height: 1 !important;
        }

        .search-result-price,
        .pro-result-price {
            font-family: var(--font-mono, monospace) !important;
            font-weight: 800 !important;
            font-size: 0.85rem !important;
            color: #101010 !important;
            line-height: 1 !important;
            margin-bottom: 0px !important;
        }

        .search-result-price-old,
        .pro-result-price-old {
            font-family: var(--font-mono, monospace) !important;
            font-size: 0.72rem !important;
            color: #ea5f12 !important;
            text-decoration: line-through !important;
            display: block !important;
            line-height: 1 !important;
            margin-top: 3px !important;
        }

        .search-result-stock {
            font-family: var(--font-mono, monospace) !important;
            font-size: 0.68rem !important;
            font-weight: 600 !important;
            color: #02a826 !important;
            display: inline-flex !important;
            align-items: baseline !important;
            gap: 4.5px !important;
            line-height: 1 !important;
            margin-bottom: 0px !important;
        }

        .search-result-stock.out {
            color: #9b9b9b !important;
        }

        .search-result-stock::before {
            content: '' !important;
            display: inline-block !important;
            width: 5.5px !important;
            height: 5.5px !important;
            border-radius: 50% !important;
            background: currentColor !important;
        }

        .pro-result-stock {
            font-size: 0.71rem !important;
            font-weight: 600 !important;
            padding: 2.2px 7.5px !important;
            border-radius: 50px !important;
            background: #ecfdf5 !important;
            color: #02a826 !important;
            line-height: 1 !important;
            margin-bottom: 0px !important;
            display: inline-flex !important;
            align-items: center !important;
        }

        mark.search-highlight,
        .search-highlight {
            background: #e11d481a !important;
            color: #ea5f12 !important;
            font-weight: 800 !important;
            padding: 0 2px !important;
            border-radius: 3px !important;
        }

        /* ===== Client Search History (Recent Searches) ===== */
        .search-history-block { margin-bottom: 14px; }
        .search-history-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 6px;
        }
        .search-history-clear {
            background: none;
            border: 0;
            padding: 4px 6px;
            font-size: 12px;
            font-weight: 600;
            color: #6d6d6d;
            border-radius: 6px;
            cursor: pointer;
        }
        .search-history-clear:hover { color: #ea5f12; background: #fff1f2; }
        .search-history-empty {
            color: #9b9b9b;
            font-size: 0.8rem;
            padding: 4px 8px;
            font-style: italic;
        }
        .header-search-dropdown {
            overflow-y: auto !important;
            overflow-x: hidden !important;
            max-height: min(85vh, 560px) !important;
        }
        .header-search-dropdown::-webkit-scrollbar,
        .search-history-list::-webkit-scrollbar {
            width: 5px;
        }
        .header-search-dropdown::-webkit-scrollbar-thumb,
        .search-history-list::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.45);
            border-radius: 999px;
        }
        .header-search-dropdown::-webkit-scrollbar-track,
        .search-history-list::-webkit-scrollbar-track {
            background: transparent;
        }
        .search-history-list {
            list-style: none;
            margin: 0;
            padding: 0;
            max-height: 180px;
            overflow-y: auto;
            overscroll-behavior: contain;
        }
        .search-history-item {
            display: flex;
            align-items: center;
            gap: 4px;
            border-radius: 8px;
            transition: background .15s ease;
        }
        .search-history-item:hover { background: #f2f2ef; }
        .search-history-use {
            flex: 1 1 auto;
            min-width: 0;
            display: flex;
            align-items: center;
            gap: 10px;
            background: none;
            border: 0;
            padding: 8px;
            text-align: start;
            color: #2a2a2a;
            font-size: 14px;
            cursor: pointer;
        }
        .search-history-use i { color: #9b9b9b; font-size: 13px; flex-shrink: 0; }
        .search-history-use span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .search-history-remove {
            flex-shrink: 0;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: none;
            border: 0;
            border-radius: 50%;
            color: #9b9b9b;
            font-size: 12px;
            cursor: pointer;
        }
        .search-history-remove:hover { color: #ea5f12; background: #ffe4e6; }
        /* Bigger touch targets in the mobile overlay */
        .pro-mobile-search-overlay .search-history-use { padding: 11px 8px; font-size: 15px; }
        .pro-mobile-search-overlay .search-history-remove { width: 40px; height: 40px; }
        .pro-mobile-search-overlay .search-history-item + .search-history-item { border-top: 1px solid #f2f2ef; }

        .featured-stock-badge-corner {
            position: static !important;
            top: auto !important;
            left: auto !important;
            right: auto !important;
            bottom: auto !important;
            z-index: auto !important;
            opacity: 1 !important;
            visibility: visible !important;
            display: inline-flex !important;
            align-items: center !important;
            box-shadow: none !important;
            pointer-events: auto !important;
            margin: 0 !important;
            margin-left: 5px !important;
            flex-shrink: 0 !important;
        }

        .featured-pro-card:hover .featured-stock-badge-corner,
        .selection-card:hover .featured-stock-badge-corner {
            opacity: 1 !important;
            visibility: visible !important;
            display: inline-flex !important;
        }

        [dir="rtl"] .featured-stock-badge-corner,
        html[dir="rtl"] .featured-stock-badge-corner {
            left: auto !important;
            right: auto !important;
            top: auto !important;
        }

        .featured-pro-card .featured-pro-btn,
        .selection-card .featured-pro-btn {
            height: 38px !important;
            min-height: 38px !important;
            max-height: 38px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 0 10px !important;
            font-size: 0.80rem !important;
            width: 100% !important;
            white-space: nowrap !important;
        }

        @media (max-width: 575px) {
            .featured-pro-card.selection-card {
                padding: 6px !important;
            }

            .featured-pro-card .featured-pro-img-box,
            .selection-card .featured-pro-img-box {
                height: 165px !important;
                min-height: 165px !important;
                max-height: 165px !important;
                margin-bottom: 5px !important;
                padding: 3px !important;
            }

            .featured-pro-card .featured-pro-title,
            .selection-card .featured-pro-title,
            .featured-pro-card .featured-pro-title a,
            .selection-card .featured-pro-title a,
            .featured-pro-title,
            .featured-pro-title a {
                color: #000000 !important;
                font-size: 0.78rem !important;
                font-weight: 450 !important;
                line-height: 1.25 !important;
                height: 2.5em !important;
                min-height: 2.5em !important;
                max-height: 2.5em !important;
                margin-bottom: 8px !important;
            }

            .featured-pro-card .pcard-price,
            .selection-card .pcard-price {
                height: 38px !important;
                min-height: 38px !important;
                max-height: 38px !important;
                margin-bottom: 0px !important;
                line-height: 1.1 !important;
                gap: 0px !important;
            }

            .featured-pro-card .pcard-price-main-line,
            .selection-card .pcard-price-main-line {
                display: flex !important;
                align-items: center !important;
                justify-content: left !important;
                width: 100% !important;
                height: 22px !important;
                min-height: 22px !important;
                max-height: 22px !important;
                line-height: 1.15 !important;
                margin-bottom: 1px !important;
                gap: 3px !important;
            }

            .featured-pro-card .pcard-price-current,
            .selection-card .pcard-price-current {
                font-size: 1.12rem !important;
                height: 22px !important;
                min-height: 22px !important;
                max-height: 22px !important;
                display: inline-flex !important;
                align-items: center !important;
                margin-bottom: 0px !important;
                color: #000000 !important;
            }

            .featured-pro-card .pcard-price-old,
            .selection-card .pcard-price-old {
                font-size: 0.78rem !important;
                height: 15px !important;
                min-height: 15px !important;
                max-height: 15px !important;
                margin-top: 0px !important;
            }

            .selection-card .featured-pro-body,
            .featured-pro-card .featured-pro-body {
                margin-bottom: 3px !important;
            }

            .selection-card .featured-pro-action,
            .featured-pro-card .featured-pro-action {
                margin-top: 2px !important;
                padding-top: 0px !important;
            }

            .selection-card .featured-stock-pill,
            .featured-pro-card .featured-stock-pill,
            .featured-stock-pill,
            .featured-stock-pill--out {
                font-size: 0.65rem !important;
                padding: 1.6px 5.5px !important;
                border-radius: 20px !important;
                margin: 0 !important;
                margin-left: 4px !important;
                flex-shrink: 0 !important;
                transform: none !important;
                align-self: center !important;
            }
            .featured-stock-pill i,
            .featured-stock-pill--out i {
                font-size: 0.59rem !important;
            }

            .featured-stock-badge-corner {
                position: static !important;
                top: auto !important;
                left: auto !important;
                right: auto !important;
                bottom: auto !important;
                z-index: auto !important;
            }

            [dir="rtl"] .featured-stock-badge-corner,
            html[dir="rtl"] .featured-stock-badge-corner {
                left: auto !important;
                right: auto !important;
                top: auto !important;
            }

            .featured-pro-card .featured-pro-btn,
            .selection-card .featured-pro-btn {
                height: 34px !important;
                min-height: 34px !important;
                max-height: 34px !important;
                font-size: 0.74rem !important;
                padding: 0 6px !important;
            }
        }

        /* ===== Proportional stock badge system: Card badge matches PDP scale and alignment ===== */
        .featured-pro-card .pcard-price-main-line,
        .selection-card .pcard-price-main-line {
            display: flex !important;
            flex-wrap: nowrap !important;
            align-items: center !important;
            gap: 5px !important;
            line-height: 1 !important;
        }

        .featured-pro-card .pcard-price-main-line > .pcard-price-current,
        .selection-card .pcard-price-main-line > .pcard-price-current {
            line-height: 1 !important;
            margin: 0 !important;
            padding: 0 !important;
            display: inline-flex !important;
            align-items: center !important;
            align-self: center !important;
        }

        /* Card stock badge: delicately sized (10% smaller) and optically aligned with current price digits baseline */
        .featured-pro-card .pcard-price-main-line > .featured-stock-pill,
        .selection-card .pcard-price-main-line > .featured-stock-pill,
        .pcard-price .featured-stock-pill,
        .pcard-price-main-line > .featured-stock-pill {
            position: static !important;
            inset: auto !important;
            display: inline-flex !important;
            align-items: center !important;
            align-self: center !important;
            gap: 2.5px !important;
            height: 16px !important;
            min-height: 16px !important;
            max-height: 16px !important;
            padding: 0 6px !important;
            font-size: 0.585rem !important;
            font-weight: 700 !important;
            letter-spacing: 0.02em !important;
            line-height: 1 !important;
            box-sizing: border-box !important;
            border-radius: 20px !important;
            margin: 0 !important;
            margin-left: 4px !important;
            flex-shrink: 0 !important;
            transform: translateY(-1.5px) !important;
        }

        .featured-pro-card .pcard-price-main-line > .featured-stock-pill:not(.featured-stock-pill--out):not(.featured-stock-pill--coming-soon),
        .selection-card .pcard-price-main-line > .featured-stock-pill:not(.featured-stock-pill--out):not(.featured-stock-pill--coming-soon),
        .pcard-price .featured-stock-pill:not(.featured-stock-pill--out):not(.featured-stock-pill--coming-soon),
        .pcard-price-main-line > .featured-stock-pill:not(.featured-stock-pill--out):not(.featured-stock-pill--coming-soon),
        .shop-body .featured-stock-pill:not(.featured-stock-pill--out):not(.featured-stock-pill--coming-soon),
        .shop-body .featured-stock-pill--in,
        .home-products-grid .featured-stock-pill--in,
        .featured-stock-pill--in {
            border: 0.1em solid rgb(23 128 61 / 43%) !important;
            background: rgba(21, 128, 61, 0.09) !important;
            color: #15803d !important;
        }

        .featured-pro-card .pcard-price-main-line > .featured-stock-pill--out,
        .selection-card .pcard-price-main-line > .featured-stock-pill--out,
        .pcard-price .featured-stock-pill--out,
        .pcard-price-main-line > .featured-stock-pill--out,
        .shop-body .featured-stock-pill--out,
        .home-products-grid .featured-stock-pill--out,
        .featured-stock-pill--out {
            border: 0.1em solid rgb(200 16 47 / 43%) !important;
            background: rgba(234, 95, 18, 0.09) !important;
            color: #ea5f12 !important;
        }

        .selection-card .featured-stock-pill--coming-soon,
        .featured-pro-card .featured-stock-pill--coming-soon,
        .featured-pro-card .pcard-price-main-line > .featured-stock-pill--coming-soon,
        .selection-card .pcard-price-main-line > .featured-stock-pill--coming-soon,
        .pcard-price .featured-stock-pill--coming-soon,
        .pcard-price-main-line > .featured-stock-pill--coming-soon,
        .shop-body .featured-stock-pill--coming-soon,
        .home-products-grid .featured-stock-pill--coming-soon,
        .featured-stock-pill.featured-stock-pill--coming-soon,
        .featured-stock-pill--coming-soon {
            border: 0.08em solid #fb923c !important;
            background: rgba(249, 115, 22, 0.12) !important;
            color: #ea580c !important;
        }

        .featured-pro-card .pcard-price-main-line > .featured-stock-pill i,
        .selection-card .pcard-price-main-line > .featured-stock-pill i,
        .pcard-price .featured-stock-pill i,
        .pcard-price-main-line > .featured-stock-pill i {
            display: block !important;
            font-size: 0.52rem !important;
            line-height: 1 !important;
            margin: 0 !important;
        }

        .featured-pro-card .pcard-price-main-line > .featured-stock-pill--out i,
        .selection-card .pcard-price-main-line > .featured-stock-pill--out i,
        .pcard-price .featured-stock-pill--out i,
        .pcard-price-main-line > .featured-stock-pill--out i {
            color: #ea5f12 !important;
        }

        .selection-card .featured-stock-pill--coming-soon i,
        .featured-pro-card .featured-stock-pill--coming-soon i,
        .featured-pro-card .pcard-price-main-line > .featured-stock-pill--coming-soon i,
        .selection-card .pcard-price-main-line > .featured-stock-pill--coming-soon i,
        .pcard-price .featured-stock-pill--coming-soon i,
        .pcard-price-main-line > .featured-stock-pill--coming-soon i,
        .featured-stock-pill.featured-stock-pill--coming-soon i,
        .featured-stock-pill--coming-soon i {
            color: #ea580c !important;
        }

        .selection-card .featured-stock-pill--coming-soon .featured-stock-label,
        .featured-pro-card .featured-stock-pill--coming-soon .featured-stock-label,
        .featured-stock-pill--coming-soon .featured-stock-label {
            color: #ea580c !important;
            font-weight: 700 !important;
        }

        .featured-pro-card .featured-stock-label,
        .selection-card .featured-stock-label,
        .pcard-price .featured-stock-label,
        .pcard-price-main-line .featured-stock-label {
            display: block !important;
            font-size: 0.585rem !important;
            line-height: 1 !important;
            font-weight: 700 !important;
            letter-spacing: 0.01em !important;
        }

        [dir="rtl"] .featured-pro-card .pcard-price-main-line > .featured-stock-pill,
        [dir="rtl"] .selection-card .pcard-price-main-line > .featured-stock-pill,
        [dir="rtl"] .pcard-price .featured-stock-pill,
        [dir="rtl"] .pcard-price-main-line > .featured-stock-pill,
        html[dir="rtl"] .featured-pro-card .pcard-price-main-line > .featured-stock-pill,
        html[dir="rtl"] .selection-card .pcard-price-main-line > .featured-stock-pill,
        html[dir="rtl"] .pcard-price .featured-stock-pill,
        html[dir="rtl"] .pcard-price-main-line > .featured-stock-pill {
            margin-left: 0 !important;
            margin-right: 4px !important;
        }

        /* ===== Product page (PDP): stock badge and price alignment ===== */
        .pdp-price-row .pdp-price-main-line,
        .pdp-price-row .pdp-price-main-line.d-flex {
            display: flex !important;
            flex-wrap: nowrap !important;
            align-items: center !important;
            gap: 10px !important;
            line-height: 1 !important;
        }

        .pdp-price-row .pdp-price-main-line > .pdp-price-main {
            line-height: 1 !important;
            display: inline-flex !important;
            align-items: center !important;
            align-self: center !important;
        }

        .pdp-price-row .pdp-price-main-line > .pdp-stock-badge {
            position: static !important;
            transform: none !important;
            align-self: center !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            height: 22px !important;
            min-height: 22px !important;
            max-height: 22px !important;
            padding: 0 10px !important;
            font-size: 0.71rem !important;
            font-weight: 700 !important;
            line-height: 1 !important;
            box-sizing: border-box !important;
            border: none !important;
            border-radius: 20px !important;
            margin: 0 !important;
            flex-shrink: 0 !important;
        }

        .pdp-price-row .pdp-price-main-line > .pdp-stock-badge--in {
            border: 0.1em solid rgb(23 128 61 / 43%) !important;
            background: rgba(21, 128, 61, 0.09) !important;
            color: #15803d !important;
        }

        .pdp-price-row .pdp-price-main-line > .pdp-stock-badge--out {
            border: 0.1em solid rgb(200 16 47 / 43%) !important;
            background: rgba(234, 95, 18, 0.09) !important;
            color: #ea5f12 !important;
        }

        .pdp-price-row .pdp-stock-badge > i {
            display: block !important;
            font-size: 0.70rem !important;
            line-height: 1 !important;
            margin: 0 !important;
        }

        .pdp-price-row .pdp-stock-badge--out > i {
            color: #ea5f12 !important;
        }

        .pdp-price-row .pdp-stock-label {
            display: block !important;
            font-size: 0.71rem !important;
            line-height: 1 !important;
            font-weight: 700 !important;
        }

        /* PDP Variation Options Section */
        .pdp-variants-wrapper {
            background: #fafaf9 !important;
            border: 1px solid #e8e8e8 !important;
            border-radius: 12px !important;
            padding: 14px 16px !important;
            margin: 16px 0 !important;
            box-shadow: 0 1px 3px rgba(16, 16, 16, 0.03);
        }

        .pdp-variant-pill {
            border-radius: 10px !important;
            padding: 7px 16px !important;
            font-size: 0.82rem !important;
            font-weight: 600 !important;
            background: #ffffff !important;
            color: #000000 !important;
            transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1) !important;
            line-height: 1.35 !important;
            cursor: pointer !important;
            border: 1px solid #e8e8e8;
        }

        .pdp-variant-pill:hover {
            transform: translateY(-1px) !important;
            box-shadow: 0 3px 6px rgba(16, 16, 16, 0.08) !important;
        }

        .pdp-variant-pill.active {
            background: #021962 !important;
            color: #ffffff !important;
        }

        .pdp-variant-pill.is-out-of-stock,
        .pdp-variant-pill:disabled {
            opacity: 0.7 !important;
            background: #f2f2ef !important;
            border: 1px solid #e8e8e8 !important;
            color: #9b9b9b !important;
            cursor: not-allowed !important;
            pointer-events: none !important;
            box-shadow: none !important;
            transform: none !important;
        }

        @media (max-width: 575px) {
            .featured-pro-card .pcard-price-main-line > .featured-stock-pill,
            .selection-card .pcard-price-main-line > .featured-stock-pill {
                height: 15px !important;
                min-height: 15px !important;
                max-height: 15px !important;
                padding: 0 5px !important;
                font-size: 0.50rem !important;
            }

            .featured-pro-card .featured-stock-label,
            .selection-card .featured-stock-label {
                font-size: 0.50rem !important;
            }

            .featured-pro-card .pcard-price-main-line > .featured-stock-pill i,
            .selection-card .pcard-price-main-line > .featured-stock-pill i {
                font-size: 0.46rem !important;
            }
        }

        /* ===== Product Name / Title: Black (#000000) on all places ===== */
        .featured-pro-title,
        .featured-pro-title a,
        .featured-pro-card .featured-pro-title,
        .featured-pro-card .featured-pro-title a,
        .selection-card .featured-pro-title,
        .selection-card .featured-pro-title a,
        .pcard-name,
        .pcard-name a,
        .product-v2-name,
        .product-v2-name a,
        .popular-pro-title,
        .popular-pro-title a,
        .pdp-title,
        .pdp-info-panel .pdp-title,
        h1.pdp-title,
        .pro-result-title,
        .pro-result-title a,
        .search-result-name,
        .search-result-name a,
        .search-result-title,
        .search-result-title a,
        .cart-mobile-title,
        .cart-mobile-title a,
        .cart-product-title,
        .cart-product-title a,
        .cart-table a.text-dark,
        .mini-cart-item h6,
        .mini-cart-item h6 a,
        #miniCartItems h6,
        #miniCartItems h6 a,
        .checkout-product-title,
        .checkout-product-name,
        .checkout-item-title {
            color: #000000 !important;
        }

        .featured-pro-title a:hover,
        .pcard-name a:hover,
        .product-v2-name a:hover,
        .popular-pro-title a:hover,
        .pro-result-title a:hover,
        .cart-mobile-title a:hover,
        #miniCartItems h6 a:hover {
            color: #000000 !important;
            opacity: 0.8;
        }

        /* Current product price pure black on all product cards and product detail page */
        .pcard-price-current,
        .featured-pro-card .pcard-price-current,
        .selection-card .pcard-price-current,
        .pdp-price-main,
        .pdp-price-row .pdp-price-main,
        .pdp-price-group .pdp-price-main,
        .pdp-price-main-line .pdp-price-main {
            color: #000000 !important;
        }

        /* Navbar navigation links bold */
        .nav-link-item,
        nav .nav-link-item,
        .navbar .nav-link-item,
        #mobileNavDrawer .nav-link.fw-bold {
            font-weight: 700 !important;
        }

        #mobileNavDrawer .nav-link.active,
        #mobileNavDrawer .nav-link.active-link {
            background-color: #dcdcdc !important;
        }

        /* Shop page hero background */
        .shop-hero {
            background: #000000 !important;
            background: linear-gradient(135deg, #000000, #910000) !important;

        }

        /* ================================================================
           INDH & PROJETS SOUTENUS - 100% REDESIGN
           ================================================================ */
        .state-funding-section {
            background: #ffffff !important;
            padding: 40px 0 !important;
        }

        .state-funding-wrapper {
            background: transparent !important;
            border: none !important;
            border-radius: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
        }

        .indh-hero-badge {
            background: rgba(234, 95, 18, 0.08);
            border: 1px solid rgba(234, 95, 18, 0.16);
            border-radius: 6px !important;
            padding: 4px 10px;
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .indh-hero-badge-text {
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            color: #ea5f12;
        }

        .indh-hero-title {
            font-size: clamp(2rem, 3.6vw, 3rem) !important;
            font-weight: 900 !important;
            line-height: 1.12 !important;
            letter-spacing: -0.03em !important;
            color: #101010 !important;
        }

        .indh-hero-sub {
            font-size: clamp(0.95rem, 1.35vw, 1.05rem) !important;
            line-height: 1.6 !important;
            color: #4b5563 !important;
            max-width: 520px;
        }

        .indh-hero-gear-img {
            max-height: 250px;
            width: auto;
            max-width: 100%;
            object-fit: contain;
            filter: drop-shadow(0 14px 28px rgba(16, 16, 16, 0.08));
            transition: transform 0.35s ease;
        }
        .indh-hero-gear-img:hover {
            transform: scale(1.02);
        }

        /* 3 Step Cards */
        .indh-step-card-pro {
            background: #ffffff !important;
            border: 1px solid #e8e8e8 !important;
            border-radius: 18px !important;
            padding: 0 !important;
            box-shadow: 0 4px 18px rgba(16, 16, 16, 0.03) !important;
            transition: all 0.28s cubic-bezier(0.16, 1, 0.3, 1) !important;
            height: 100% !important;
            position: relative !important;
            overflow: hidden !important;
            display: block !important;
        }
        .indh-step-card-pro:hover {
            transform: translateY(-4px) !important;
            border-color: rgba(234, 95, 18, 0.35) !important;
            box-shadow: 0 14px 32px rgba(16, 16, 16, 0.08) !important;
        }

        .indh-step-badge-num {
            width: 32px !important;
            height: 32px !important;
            border-radius: 50% !important;
            background: #ea5f12 !important;
            color: #ffffff !important;
            font-weight: 800 !important;
            font-size: 0.85rem !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            box-shadow: 0 2px 8px rgba(234, 95, 18, 0.3) !important;
            flex-shrink: 0 !important;
        }

        .indh-step-corner-icon {
            width: 30px;
            height: 30px;
            border-radius: 6px !important;
            background: #ea5f12;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            flex-shrink: 0;
        }

        .indh-step-title {
            font-size: 1.12rem !important;
            font-weight: 800 !important;
            color: #101010 !important;
            line-height: 1.25 !important;
            min-height: auto !important;
            margin-bottom: 0.4rem !important;
            display: block !important;
        }

        .indh-step-desc {
            font-size: 0.80rem !important;
            color: #6d6d6d !important;
            line-height: 1.48 !important;
            min-height: auto !important;
            margin-bottom: 0.5rem !important;
        }

        .indh-step-btn-pro {
            display: inline-flex !important;
            align-items: center !important;
            gap: 8px !important;
            padding: 7px 16px !important;
            border-radius: 999px !important;
            font-size: 0.80rem !important;
            font-weight: 750 !important;
            text-decoration: none !important;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
            background: rgba(234, 95, 18, 0.06) !important;
            color: #ea5f12 !important;
            border: 1px solid rgba(234, 95, 18, 0.22) !important;
            box-shadow: 0 2px 6px rgba(234, 95, 18, 0.06) !important;
            cursor: pointer;
        }
        .indh-step-btn-pro .indh-btn-icon {
            font-size: 0.78rem !important;
            transition: transform 0.2s ease !important;
        }
        .indh-step-btn-pro .indh-btn-arrow {
            font-size: 0.65rem !important;
            transition: transform 0.2s ease !important;
        }
        .indh-step-btn-pro:hover {
            background: #ea5f12 !important;
            color: #ffffff !important;
            border-color: #ea5f12 !important;
            transform: translateY(-2px) !important;
            box-shadow: 0 6px 18px rgba(234, 95, 18, 0.28) !important;
        }
        .indh-step-btn-pro:hover .indh-btn-icon {
            transform: scale(1.1) !important;
        }
        .indh-step-btn-pro:hover .indh-btn-arrow {
            transform: translateX(3px) !important;
        }

        /* Step 3 WhatsApp Pro Button */
        .indh-step-btn-pro.btn-whatsapp-step {
            background: rgba(34, 197, 94, 0.08) !important;
            color: #15803d !important;
            border: 1px solid rgba(34, 197, 94, 0.3) !important;
            box-shadow: 0 2px 6px rgba(34, 197, 94, 0.08) !important;
        }
        .indh-step-btn-pro.btn-whatsapp-step:hover {
            background: #16a34a !important;
            color: #ffffff !important;
            border-color: #16a34a !important;
            box-shadow: 0 6px 18px rgba(22, 163, 74, 0.3) !important;
        }

        .indh-step-img-col {
            position: relative;
            overflow: hidden;
        }
        .indh-step-img-col::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 28px;
            background: linear-gradient(to right, #ffffff, rgba(255, 255, 255, 0));
            z-index: 2;
            pointer-events: none;
        }

        .indh-step-card-img {
            width: 100%;
            height: 100%;
            min-height: 165px;
            object-fit: cover;
            object-position: center;
            display: block;
            transition: transform 0.35s ease;
        }
        .indh-step-card-pro:hover .indh-step-card-img {
            transform: scale(1.05);
        }

        .indh-step-arrow {
            position: absolute;
            right: -13px;
            top: 50%;
            transform: translateY(-50%);
            width: 26px;
            height: 26px;
            border-radius: 50% !important;
            background: #ffffff;
            border: 1px solid #f9d3bb;
            color: #ea5f12;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
            box-shadow: 0 2px 6px rgba(234, 95, 18, 0.15);
            z-index: 3;
        }

        /* Guarantees Strip */
        .indh-guarantees-strip {
            background: #ffffff !important;
            border: 1px solid #eef2f6 !important;
            border-radius: 16px !important;
            padding: 14px 20px !important;
            box-shadow: 0 2px 10px rgba(16, 16, 16, 0.02) !important;
        }

        .indh-guarantee-pill {
            background: transparent !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            min-height: auto !important;
            padding: 6px 12px !important;
            display: flex !important;
            align-items: center !important;
            gap: 12px !important;
        }
        .indh-guarantee-pill:hover {
            transform: none !important;
            box-shadow: none !important;
            background: transparent !important;
            border-color: transparent !important;
        }

        .indh-guarantee-icon-wrap {
            width: 38px;
            height: 38px;
            border-radius: 10px !important;
            background: #fdf0e7;
            border: 1px solid #fdf0e7;
            color: #ea5f12;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .indh-guarantee-title {
            font-size: 0.92rem;
            font-weight: 700;
            color: #101010;
            line-height: 1.25;
        }

        .indh-guarantee-desc {
            font-size: 0.76rem;
            color: #6d6d6d;
            line-height: 1.3;
        }

        .indh-guarantee-divider {
            border-right: 1px solid #f2f2ef;
        }
        @media (max-width: 1199px) {
            .indh-guarantee-divider {
                border-right: none;
            }
        }

        /* Dark Bottom Banner */
        .indh-banner-cta {
            background: #0d131f !important;
            background: radial-gradient(circle at 95% 15%, rgba(234, 95, 18, 0.22) 0%, transparent 45%),
                        radial-gradient(circle at 10% 85%, rgba(34, 197, 94, 0.1) 0%, transparent 40%),
                        linear-gradient(135deg, #090e17 0%, #0d131f 50%, #131b2e 100%) !important;
            border: 1px solid rgba(255, 255, 255, 0.12) !important;
            border-radius: 18px !important;
            padding: clamp(22px, 3.2vw, 32px) clamp(20px, 3.5vw, 38px) !important;
            position: relative !important;
            overflow: hidden !important;
            box-shadow: 0 12px 36px rgba(16, 16, 16, 0.22), inset 0 1px 0 rgba(255, 255, 255, 0.12) !important;
            color: #ffffff !important;
        }
        .indh-banner-cta::before {
            display: none !important;
        }

        .indh-banner-gear-img {
            max-height: 95px;
            width: auto;
            max-width: 100%;
            object-fit: contain;
            filter: drop-shadow(0 4px 14px rgba(0, 0, 0, 0.5));
        }

        .indh-banner-badge {
            background: linear-gradient(135deg, #ea5f12 0%, #ea5f12 100%) !important;
            color: #ffffff !important;
            font-size: 0.68rem !important;
            font-weight: 800 !important;
            letter-spacing: 0.08em !important;
            padding: 4px 12px !important;
            border-radius: 50px !important;
            box-shadow: 0 2px 8px rgba(234, 95, 18, 0.4) !important;
            text-transform: uppercase;
        }

        .indh-banner-title {
            font-size: clamp(1.18rem, 2.1vw, 1.45rem) !important;
            font-weight: 800 !important;
            color: #ffffff !important;
            line-height: 1.28 !important;
            letter-spacing: -0.02em !important;
        }

        .indh-banner-desc {
            font-size: clamp(0.82rem, 1.1vw, 0.88rem) !important;
            color: rgba(255, 255, 255, 0.8) !important;
            line-height: 1.55 !important;
            max-width: 620px;
        }

        .indh-wa-banner-btn {
            background: rgba(255, 255, 255, 0.06) !important;
            border: 1px solid rgba(255, 255, 255, 0.16) !important;
            border-radius: 14px !important;
            padding: 9px 16px !important;
            color: #ffffff !important;
            text-decoration: none !important;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.2) !important;
            backdrop-filter: blur(10px);
            width: 100%;
        }
        .indh-wa-banner-btn:hover {
            background: rgba(34, 197, 94, 0.18) !important;
            border-color: rgba(34, 197, 94, 0.5) !important;
            color: #ffffff !important;
            transform: translateY(-2px) !important;
            box-shadow: 0 6px 20px rgba(34, 197, 94, 0.28) !important;
        }
        .indh-wa-banner-btn:hover .indh-wa-btn-arrow {
            transform: translateX(3px) scale(1.1) !important;
            color: #22c55e !important;
        }
        .indh-wa-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50% !important;
            background: #22c55e;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            box-shadow: 0 2px 10px rgba(34, 197, 94, 0.4);
            flex-shrink: 0;
            position: relative;
        }
        .indh-wa-pulse-ring {
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            border-radius: 50%;
            border: 2px solid rgba(34, 197, 94, 0.7);
            animation: indh-wa-pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        @keyframes indh-wa-pulse {
            0% { transform: scale(0.95); opacity: 0.9; }
            50% { transform: scale(1.28); opacity: 0; }
            100% { transform: scale(0.95); opacity: 0; }
        }
        .indh-wa-btn-label {
            font-size: 0.88rem !important;
            font-weight: 750 !important;
            line-height: 1.25 !important;
            color: #ffffff !important;
        }
        .indh-wa-btn-status {
            font-size: 0.72rem !important;
            color: rgba(255, 255, 255, 0.75) !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
        }
        .indh-wa-status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #22c55e;
            box-shadow: 0 0 8px #22c55e;
            display: inline-block;
        }
        .indh-wa-btn-arrow {
            font-size: 0.8rem !important;
            color: rgba(255, 255, 255, 0.5) !important;
            transition: transform 0.2s ease, color 0.2s ease !important;
            flex-shrink: 0;
        }

        .indh-banner-cta-actions {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        @media (min-width: 576px) {
            .indh-banner-cta-actions {
                flex-direction: row;
                justify-content: flex-start;
                gap: 12px;
            }
        }
        @media (min-width: 992px) {
            .indh-banner-cta-actions {
                justify-content: flex-end;
            }
        }

        .indh-btn-choose,
        .indh-btn-devis {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 9px !important;
            white-space: nowrap !important;
            border-radius: 12px !important;
            padding: 12px 22px !important;
            font-weight: 750 !important;
            font-size: 0.85rem !important;
            text-decoration: none !important;
            transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }

        .indh-btn-choose {
            background: #ea5f12 !important;
            color: #ffffff !important;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            box-shadow: 0 4px 14px rgba(234, 95, 18, 0.35) !important;
        }
        .indh-btn-choose:hover {
            background: #c24e0c !important;
            color: #ffffff !important;
            transform: translateY(-2px) !important;
            box-shadow: 0 8px 22px rgba(234, 95, 18, 0.45) !important;
        }
        .indh-btn-choose:hover .fa-chevron-right,
        .indh-btn-devis:hover .fa-chevron-right {
            transform: translateX(3px) !important;
        }
        .indh-btn-choose .fa-chevron-right,
        .indh-btn-devis .fa-chevron-right {
            transition: transform 0.2s ease !important;
        }

        .indh-btn-devis {
            background: #ffffff !important;
            color: #101010 !important;
            border: 1px solid #ffffff !important;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25) !important;
        }
        .indh-btn-devis:hover {
            background: #fafaf9 !important;
            color: #101010 !important;
            transform: translateY(-2px) !important;
            box-shadow: 0 8px 22px rgba(255, 255, 255, 0.35) !important;
        }

        @media (max-width: 575px) {
            .indh-step-img-col {
                display: none !important;
            }
            .indh-step-card-pro .col-7 {
                width: 100% !important;
                max-width: 100% !important;
                flex: 0 0 100% !important;
            }
            .indh-banner-cta {
                padding: 20px 16px !important;
            }
            .indh-banner-cta .row {
                margin-left: 0 !important;
                margin-right: 0 !important;
            }
            .indh-banner-cta [class*="col-"] {
                padding-left: 0 !important;
                padding-right: 0 !important;
            }
        }

        /* RTL adjustments */
        html[dir="rtl"] .indh-step-arrow {
            right: auto;
            left: -13px;
            transform: translateY(-50%) rotate(180deg);
        }
        html[dir="rtl"] .indh-step-img-col::before {
            left: auto;
            right: 0;
            background: linear-gradient(to left, #ffffff, rgba(255, 255, 255, 0));
        }
        html[dir="rtl"] .indh-guarantee-divider {
            border-right: none;
            border-left: 1px solid #f2f2ef;
        }
        @media (max-width: 1199px) {
            html[dir="rtl"] .indh-guarantee-divider {
                border-left: none;
            }
        }
        html[dir="rtl"] .indh-step-btn-pro .indh-btn-arrow,
        html[dir="rtl"] .indh-wa-banner-btn .indh-wa-btn-arrow,
        html[dir="rtl"] .indh-btn-choose i.fa-chevron-right,
        html[dir="rtl"] .indh-btn-devis i.fa-chevron-right {
            transform: rotate(180deg);
        }

        .pdp-stock-badge--coming-soon {
            border: 0.08em solid #fb923c !important;
        }
    </style>
    <!-- Cameralik design system (loaded after legacy theme so it wins) -->
    <link rel="stylesheet" href="{{ asset('css/cameralik.css') }}?v={{ file_exists(public_path('css/cameralik.css')) ? filemtime(public_path('css/cameralik.css')) : time() }}">
    <!-- Custom Head & Body Codes (Cached) -->
    @php
        $activeCustomCodes = \Illuminate\Support\Facades\Cache::remember('active_custom_codes_v1', 86400, function() {
            return \App\Models\CustomCode::where('is_active', true)->orderBy('priority', 'desc')->get();
        });
        $headCodes = $activeCustomCodes->where('position', 'head');
        $bodyStartCodes = $activeCustomCodes->where('position', 'body_start');
        $bodyEndCodes = $activeCustomCodes->where('position', 'body_end');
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
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/cameralik-redesign.css') }}?v={{ file_exists(public_path('css/cameralik-redesign.css')) ? filemtime(public_path('css/cameralik-redesign.css')) : time() }}">
    <script>
        // The logo loader plays once per visit; later pages open directly
        (function () {
            try {
                if (sessionStorage.getItem('clkLoaderSeen') || matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    document.documentElement.classList.add('clk-noload');
                } else {
                    sessionStorage.setItem('clkLoaderSeen', '1');
                }
            } catch (e) { document.documentElement.classList.add('clk-noload'); }
            if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                document.documentElement.classList.add('clk-motion');
            }
        })();
    </script>
    <noscript><style>#clkLoader{display:none!important}</style></noscript>
    <link rel="stylesheet" href="{{ asset('css/solina-theme.css') }}?v={{ file_exists(public_path('css/solina-theme.css')) ? filemtime(public_path('css/solina-theme.css')) : time() }}">
    @stack('theme_styles')
</head>
<body class="{{ request()->routeIs('cart.*') ? 'cart-page' : '' }} {{ request()->routeIs('checkout.*') ? 'checkout-page' : '' }}">
    <div id="clkLoader" class="clk-loader solina-preloader" role="status" aria-label="{{ __('Chargement') }}" style="background: #FAF7F2 !important;">
        <div class="clk-loader-inner" style="display: flex; flex-direction: column; align-items: center; gap: 14px;">
            <svg width="56" height="66" viewBox="0 0 64 76" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M12 39V22C12 11.5 21 5 32 5C43 5 52 11.5 52 22V29H37" stroke="#1E1915" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M52 37V54C52 64.5 43 71 32 71C21 71 12 64.5 12 54V47H27" stroke="#1E1915" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M32 5C22.5 5 18 12.5 18 20.5C18 33.5 46 37.5 46 53.5C46 62.5 40 71 32 71" stroke="#1E1915" stroke-width="2.2" stroke-linecap="round"/>
                <path d="M32 5C40 5 45 10.5 45 18V22H52" stroke="#B08D57" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M32 71C24 71 19 65.5 19 58V54H12" stroke="#B08D57" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <div style="text-align: center; line-height: 1.1;">
                <span style="display: block; font-family: 'Cormorant Garamond', Georgia, serif; font-size: 22px; font-weight: 600; letter-spacing: 0.22em; color: #1E1915;">SOLINA</span>
                <small style="display: block; font-size: 9px; font-weight: 600; letter-spacing: 0.38em; color: #786B5E; margin-top: 4px;">GALLERY</small>
            </div>
            <span class="clk-loader-bar" aria-hidden="true" style="background: #E6DDD0;"><i style="background: #B08D57;"></i></span>
        </div>
    </div>
    <!-- Custom Body Start Codes -->
    @foreach($bodyStartCodes as $code)
        {!! $code->content !!}
    @endforeach



    <!-- Cameralik Modern Navigation System -->
    <style>
        /* ── Cameralik Creative Header & Navigation ── */
        :root {
            --clk-nav-h: 80px;
            --clk-nav-h-scrolled: 68px;
            --clk-ink: #0b0f19;
            --clk-accent: #e85a1b;
            --clk-line: #e5e7eb;
            --clk-bg-glass: #ffffff;
            --clk-pill-bg: #f3f4f6;
        }

        .clk-navbar-wrap {
            height: var(--clk-nav-h);
            background: var(--clk-bg-glass);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid var(--clk-line);
            position: sticky !important;
            top: 0 !important;
            z-index: 1065;
            transition: height 0.3s cubic-bezier(0.16, 1, 0.3, 1), background 0.3s ease, box-shadow 0.3s ease;
        }

        .clk-navbar-wrap.is-scrolled {
            height: var(--clk-nav-h-scrolled);
            background: rgba(255, 255, 255, 0.96);
            box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.08);
            border-bottom-color: rgba(0, 0, 0, 0.05);
        }

        .clk-nav-inner {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        /* Brand & Shutter Badge */
        .clk-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none !important;
            flex-shrink: 0;
        }

        .clk-brand-logo {
            height: 38px;
            width: auto;
            max-width: 165px;
            object-fit: contain;
            display: block;
            transition: transform 0.25s ease;
        }

        .clk-brand:hover .clk-brand-logo {
            transform: scale(1.02);
        }

        /* Floating Pill Menu Capsule (Center) */
        .clk-nav-capsule {
            display: flex;
            align-items: center;
            background: var(--clk-pill-bg);
            border: 1px solid var(--clk-line);
            padding: 4px;
            border-radius: 999px;
            box-shadow: inset 0 1px 2px rgba(0,0,0,0.02);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .clk-nav-capsule:hover {
            border-color: rgba(0,0,0,0.12);
        }

        .clk-capsule-item {
            color: #444 !important;
            font-size: 13.5px;
            font-weight: 600;
            letter-spacing: -0.01em;
            text-decoration: none !important;
            padding: 7px 18px;
            border-radius: 999px;
            transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            line-height: 1;
        }

        .clk-capsule-item:hover {
            color: var(--clk-ink) !important;
            background: rgba(255, 255, 255, 0.7);
        }

        .clk-capsule-item.active {
            color: #ffffff !important;
            background: var(--clk-ink) !important;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.15);
        }

        .clk-live-dot {
            width: 6px;
            height: 6px;
            background: var(--clk-accent);
            border-radius: 50%;
            display: inline-block;
            box-shadow: 0 0 8px var(--clk-accent);
            animation: clkPulse 2s infinite ease-in-out;
        }

        @keyframes clkPulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(0.85); }
        }

        /* Gear Mega Menu Pill Trigger */
        .clk-gear-trigger {
            background: #ffffff;
            border: 1px solid var(--clk-line);
            border-radius: 999px;
            padding: 6px 14px 6px 10px;
            font-size: 13px;
            font-weight: 700;
            color: var(--clk-ink) !important;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        }

        .clk-gear-trigger:hover,
        .clk-gear-trigger[aria-expanded="true"] {
            background: var(--clk-ink);
            color: #ffffff !important;
            border-color: var(--clk-ink);
            box-shadow: 0 4px 16px rgba(0,0,0,0.18);
        }

        .clk-gear-trigger .clk-shutter-icon {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #f0f0ee;
            display: grid;
            place-items: center;
            color: #111;
            font-size: 10px;
            transition: transform 0.35s ease, background 0.2s ease, color 0.2s ease;
        }

        .clk-gear-trigger:hover .clk-shutter-icon,
        .clk-gear-trigger[aria-expanded="true"] .clk-shutter-icon {
            background: var(--clk-accent);
            color: #fff;
            transform: rotate(90deg);
        }

        /* Gear Mega Menu Dropdown */
        .clk-mega-dropdown {
            border-radius: 24px !important;
            border: 1px solid var(--clk-line) !important;
            box-shadow: 0 24px 60px -10px rgba(0, 0, 0, 0.16) !important;
            padding: 24px !important;
            width: 580px;
            background: #ffffff;
            margin-top: 14px !important;
            animation: clkDropdownIn 0.24s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes clkDropdownIn {
            from { opacity: 0; transform: translateY(8px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .clk-cat-card-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }

        .clk-cat-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 14px;
            border-radius: 14px;
            background: #fafaf9;
            border: 1px solid transparent;
            text-decoration: none !important;
            color: var(--clk-ink) !important;
            transition: all 0.2s ease;
        }

        .clk-cat-card:hover {
            background: #ffffff;
            border-color: var(--clk-line);
            box-shadow: 0 6px 18px rgba(0,0,0,0.06);
            transform: translateY(-1px);
        }

        .clk-cat-card-name {
            font-size: 13.5px;
            font-weight: 650;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .clk-cat-badge {
            font-size: 11px;
            font-weight: 700;
            color: #777;
            background: #eeeee9;
            padding: 2px 7px;
            border-radius: 999px;
            font-variant-numeric: tabular-nums;
        }

        /* Action Buttons (Right) */
        .clk-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .clk-action-btn {
            width: 44px;
            height: 44px;
            border-radius: 50% !important;
            border: 1px solid var(--clk-line) !important;
            background: #ffffff;
            color: var(--clk-ink) !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            text-decoration: none !important;
            position: relative;
            transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
            font-size: 15px;
            padding: 0;
        }

        .clk-action-btn:hover {
            border-color: var(--clk-ink) !important;
            background: var(--clk-ink);
            color: #ffffff !important;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
        }

        .clk-action-btn .clk-badge-counter {
            position: absolute;
            top: -2px;
            right: -2px;
            min-width: 19px;
            height: 19px;
            border-radius: 999px;
            background: var(--clk-accent);
            color: #ffffff;
            font-size: 10.5px;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 4px;
            border: 2px solid #ffffff;
            box-shadow: 0 2px 6px rgba(234, 95, 18, 0.4);
        }

        /* Creative Floating Search Bar */
        .clk-search-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .clk-search-floating {
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%) scale(0.95);
            width: 0;
            opacity: 0;
            pointer-events: none;
            background: #ffffff;
            border-radius: 999px;
            border: 1px solid var(--clk-line);
            padding: 0 14px 0 16px;
            display: flex;
            align-items: center;
            height: 46px;
            z-index: 20;
            box-shadow: 0 14px 40px rgba(0, 0, 0, 0.14);
            transition: all 0.28s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .clk-search-floating.is-open {
            width: 360px;
            opacity: 1;
            pointer-events: auto;
            transform: translateY(-50%) scale(1);
        }

        @media (max-width: 576px) {
            .clk-search-floating.is-open {
                width: 290px;
            }
        }

        .clk-search-input {
            border: none;
            background: transparent;
            font-size: 14px;
            font-weight: 550;
            color: var(--clk-ink);
            width: 100%;
            padding: 0 10px;
            outline: none;
        }

        .clk-search-input::placeholder {
            color: #8e8e8e;
            font-weight: 450;
        }

        .clk-search-close {
            background: #f5f5f3;
            border: none;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            color: #666;
            cursor: pointer;
            font-size: 11px;
            transition: all 0.15s ease;
            flex-shrink: 0;
        }

        .clk-search-close:hover {
            background: var(--clk-ink);
            color: #fff;
        }

        /* Responsive Breakpoints */
        @media (max-width: 992px) {
            .clk-nav-capsule,
            .clk-gear-trigger-wrap {
                display: none !important;
            }
            .clk-navbar-wrap {
                height: 70px;
            }
            .clk-navbar-wrap.is-scrolled {
                height: 64px;
            }
        }
    </style>

    <!-- Main Header / Cameralik Navbar -->
    @php
        $searchHistoryEnabled = (bool) setting('frontend_search_history_enabled', true);
        $searchFrequentEnabled = (bool) setting('frontend_search_frequent_enabled', true);
        $searchFrequentTitle = setting('frontend_search_frequent_title', __('Suggestions'));
        $searchFrequentRaw = setting('frontend_search_frequent_tags', 'Cloche en verre, Présentoir, Statuette, Porte-couverts, Plateau miroir, Vase');
        $searchFrequentTags = array_values(array_filter(array_map('trim', preg_split('/[,
]+/', (string) $searchFrequentRaw))));
        if (empty($searchFrequentTags) || in_array('Sony Alpha', $searchFrequentTags, true)) {
            $searchFrequentTags = ['Cloche en verre', 'Présentoir', 'Statuette', 'Porte-couverts', 'Plateau miroir', 'Vase'];
        }
        $headerInitialCartCount = array_sum(array_column(session('cart', []), 'quantity'));
        $headerInitialCartTotal = collect(session('cart', []))->sum(fn ($l) => ($l['price'] ?? 0) * ($l['quantity'] ?? 0));
        $headerWhatsapp = setting('social_whatsapp', '212784802767');
        $headerPhoneLabel = setting('company_phone', '+212 784-802767');
    @endphp

    @php
        $navCategories = \Illuminate\Support\Facades\Cache::remember('frontend_nav_categories', 3600, function() {
            return \App\Models\Category::where('status', 'active')
                ->where('slug', '!=', 'general')
                ->withCount(['products' => function($q) {
                    $q->where('status', 'active');
                }])
                ->orderBy('sort_order', 'asc')
                ->get();
        });
        $railShort = [
            'camera' => 'Appareils photo',
            'lumieres-materiel-de-studio' => 'Éclairage',
            'batterie-chargeur' => 'Batteries',
            'carte-memoire-lecteur' => 'Cartes mémoire',
            'materiel-de-podcast' => 'Podcast',
            'filtres-nd-cpl-polarise' => 'Filtres',
            'sacs-de-camera' => 'Sacs',
            'accessoires-insta360' => 'Insta360',
        ];
        $railMain = $navCategories->take(7);
        $railMore = $navCategories->slice(7);
        $railActiveCat = request()->routeIs('shop.index') ? request('category') : null;
        $railAllActive = request()->routeIs('shop.index') && !request('category');
        $railIcon = function ($cat) {
            $raw = trim((string) ($cat->icon ?? ''));
            if ($raw === '' || str_contains($raw, '/') || str_contains($raw, '.')) return 'fas fa-folder';
            return str_starts_with($raw, 'fa') ? $raw : 'fas fa-' . $raw;
        };
    @endphp

    {{-- Solina Gallery Centered Editorial Sticky Header --}}
    <header class="solina-header" id="clkNavbar">
        <div class="clk-wrap">
            <div class="solina-hdr-top">
                <div class="solina-hdr-left">
                    <button class="solina-icon-btn" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNavDrawer" aria-controls="mobileNavDrawer" aria-label="{{ __('Menu') }}">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                            <line x1="3" y1="7" x2="21" y2="7"></line>
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="17" x2="15" y2="17"></line>
                        </svg>
                    </button>
                </div>

                <div class="solina-hdr-center">
                    <a class="solina-logo" href="{{ url('/') }}" aria-label="{{ setting('app_name', 'Solina Gallery') }} — {{ __('Accueil') }}">
                        @include('frontend.partials.logo', ['size' => 42])
                    </a>
                </div>

                <div class="solina-hdr-right">
                    <button type="button" class="solina-icon-btn" id="solinaSearchToggle" aria-label="{{ __('Rechercher') }}" aria-expanded="false" aria-controls="solinaSearchWrap">
                        <svg class="solina-search-open-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <svg class="solina-search-close-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>

                    <button type="button" class="solina-cart-btn clk-cart-btn" data-bs-toggle="offcanvas" data-bs-target="#miniCart" aria-label="{{ __('Ouvrir le panier') }}">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <path d="M16 10a4 4 0 0 1-8 0"></path>
                        </svg>
                        <span class="d-none d-md-inline" id="header-cart-total">{{ $headerInitialCartCount > 0 ? currency($headerInitialCartTotal) : __('Panier') }}</span>
                        <span class="solina-cart-badge clk-badge-counter" id="header-cart-count">{{ $headerInitialCartCount }}</span>
                    </button>
                </div>
            </div>

            {{-- Centered Editorial Navigation --}}
            <nav class="solina-nav-bar" aria-label="{{ __('Navigation principale') }}">
                <a href="{{ route('home') }}" class="solina-nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}">{{ __('Accueil') }}</a>
                <a href="{{ route('shop.index') }}" class="solina-nav-link {{ request()->routeIs('shop.*') ? 'is-active' : '' }}">{{ __('Boutique') }}</a>
                <a href="{{ route('home') }}#collections" class="solina-nav-link">{{ __('Collections') }}</a>
                <a href="{{ route('about') }}" class="solina-nav-link {{ request()->routeIs('about') ? 'is-active' : '' }}">{{ __('À propos') }}</a>
                <a href="{{ route('contact') }}" class="solina-nav-link {{ request()->routeIs('contact') ? 'is-active' : '' }}">{{ __('Contact') }}</a>
            </nav>

            {{-- Expandable Editorial Live Search Bar --}}
            @php
                $searchNavCats = $navCategories->filter(fn($c) => ($c->products_count ?? 0) > 0)->values();
            @endphp
            <div class="solina-search-bar-wrap" id="solinaSearchWrap">
                <form action="{{ route('shop.index') }}" method="GET" class="solina-search-form" id="clkSearchPanel" role="search" autocomplete="off">
                    <label for="headerSearchInput" class="visually-hidden">{{ __('Rechercher dans la boutique') }}</label>
                    <div class="solina-nav-search-box">
                        <span class="solina-search-leading" aria-hidden="true">
                            <svg class="solina-search-ico" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <span class="solina-search-spin"></span>
                        </span>
                        <input type="search" name="q" id="headerSearchInput" class="solina-search-input"
                               placeholder="{{ __('Rechercher une pièce...') }}"
                               value="{{ request('q') }}" autocomplete="off" enterkeyhint="search">
                        <button type="button" class="solina-nav-search-clear {{ request('q') ? '' : 'd-none' }}" id="solinaSearchClear" aria-label="{{ __('Effacer') }}">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                        </button>
                        <button type="submit" class="solina-nav-search-submit" aria-label="{{ __('Rechercher') }}">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </button>
                    </div>

                    <div class="solina-search-dropdown" id="clkSearchSuggest">
                        <div id="clkSearchTags" class="solina-search-discovery">
                            @if(!empty($searchFrequentTags))
                                <div class="solina-search-group">
                                    <span class="solina-search-eyebrow">{{ __('Recherches suggérées') }}</span>
                                    <div class="solina-search-chips">
                                        @foreach($searchFrequentTags as $tag)
                                            <button type="button" class="solina-search-chip" data-solina-query="{{ $tag }}">{{ $tag }}</button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if($searchNavCats->isNotEmpty())
                                <div class="solina-search-group">
                                    <span class="solina-search-eyebrow">{{ __('Parcourir nos collections') }}</span>
                                    <div class="solina-search-cats">
                                        @foreach($searchNavCats as $sc)
                                            <a href="{{ route('shop.index', ['category' => $sc->slug]) }}" class="solina-search-cat-pill">
                                                <span>{{ $sc->name }}</span>
                                                <small>{{ $sc->products_count }}</small>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                        <div id="clkSearchLiveResults" class="solina-live-results clk-live-results d-none"></div>
                        <a href="{{ route('shop.index') }}" id="clkSearchLiveFooter" class="solina-live-footer clk-live-footer d-none">
                            <span>{{ __('Voir tous les résultats') }}</span>
                            <span class="solina-live-footer-meta">
                                <span id="clkSearchLiveCount" class="solina-live-count clk-live-count">0</span>
                                <i class="fas fa-arrow-right" aria-hidden="true"></i>
                            </span>
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </header>

    <!-- Invisible bindings to prevent breaking legacy live-search triggers -->
    <div class="d-none" id="headerSearchDropdown"></div>
    <button class="d-none" type="button" id="mobileSearchTriggerBtn" aria-hidden="true"></button>

    <!-- Navigation Sidebar Drawer -->
    @php
        $drawerLinks = [
            ['url' => route('home'), 'label' => __('Accueil'), 'active' => request()->routeIs('home')],
            ['url' => route('shop.index'), 'label' => __('Boutique'), 'active' => request()->routeIs('shop.*')],
            ['url' => route('home') . '#collections', 'label' => __('Collections'), 'active' => false],
            ['url' => route('about'), 'label' => __('À propos'), 'active' => request()->routeIs('about')],
            ['url' => route('contact'), 'label' => __('Contact'), 'active' => request()->routeIs('contact')],
        ];
        $drawerCategories = $navCategories->filter(fn($c) => ($c->products_count ?? 0) > 0)->values();
        if ($drawerCategories->isEmpty()) {
            $drawerCategories = $navCategories;
        }
    @endphp
    <div class="offcanvas offcanvas-start border-0 solina-drawer solina-nav-drawer" tabindex="-1" id="mobileNavDrawer" aria-label="{{ __('Menu') }}" style="width: min(380px, 90vw); z-index: 1000000;">
        <div class="solina-drawer-head">
            <a href="{{ url('/') }}" class="text-decoration-none" aria-label="{{ setting('app_name', 'Solina Gallery') }} — {{ __('Accueil') }}">
                @include('frontend.partials.logo', ['size' => 35, 'white' => true])
            </a>
            <button type="button" class="solina-drawer-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Fermer') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <div class="offcanvas-body solina-drawer-body">
            <div class="solina-drawer-scroll">
                <form action="{{ route('shop.index') }}" method="GET" class="solina-drawer-search" role="search">
                    <svg class="solina-drawer-search-ico" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="search" name="q" placeholder="{{ __('Rechercher une pièce...') }}" value="{{ request('q') }}" autocomplete="off" aria-label="{{ __('Rechercher') }}">
                    <button type="submit" class="solina-drawer-search-btn" aria-label="{{ __('Rechercher') }}">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </button>
                </form>

                <nav class="solina-drawer-nav" aria-label="{{ __('Navigation principale') }}">
                    @foreach($drawerLinks as $dl)
                        <a href="{{ $dl['url'] }}" class="solina-drawer-link {{ $dl['active'] ? 'is-active' : '' }}" @if($dl['active']) aria-current="page" @endif>
                            <span class="solina-drawer-link-left">
                                <span class="solina-drawer-dot" aria-hidden="true"></span>
                                <span class="solina-drawer-label-text">{{ $dl['label'] }}</span>
                            </span>
                            <svg class="solina-drawer-arrow" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </a>
                    @endforeach
                </nav>

                <div class="solina-drawer-section">
                    <div class="solina-drawer-section-head">
                        <span class="solina-drawer-eyebrow">{{ __('Nos Collections') }}</span>
                        <a href="{{ route('shop.index') }}" class="solina-drawer-all-link">{{ __('Tout voir') }} →</a>
                    </div>
                    <div class="solina-drawer-cats-grid">
                        @foreach($drawerCategories as $cat)
                            @php
                                $catImg = null;
                                if (!empty($cat->image) && (str_starts_with($cat->image, 'images/') || str_starts_with($cat->image, 'categories/') || str_starts_with($cat->image, 'storage/') || str_starts_with($cat->image, 'http'))) {
                                    $catImg = $cat->image_url;
                                } elseif (!empty($cat->image_url)) {
                                    $catImg = $cat->image_url;
                                }
                                $fallbackCatImg = asset('images/solina/hero-editorial.jpg');
                            @endphp
                            <a href="{{ route('shop.index', ['category' => $cat->slug]) }}" class="solina-drawer-cat-card {{ request('category') === $cat->slug ? 'is-active' : '' }}">
                                <img src="{{ $catImg ?: $fallbackCatImg }}" alt="{{ $cat->name }}" loading="lazy" onerror="this.onerror=null; this.src='{{ $fallbackCatImg }}';">
                                <div class="solina-drawer-cat-overlay">
                                    <span class="solina-drawer-cat-title">{{ $cat->name }}</span>
                                    <small class="solina-drawer-cat-meta">{{ $cat->products_count }} {{ $cat->products_count > 1 ? __('pièces') : __('pièce') }}</small>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="solina-drawer-foot">
                <span class="solina-drawer-brand-sig">✦ &nbsp; SOLINA GALLERY &nbsp; ✦</span>
                <p class="solina-drawer-note">{{ __('Livraison partout au Maroc · Paiement à la livraison') }}</p>
            </div>
        </div>
    </div>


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
                           placeholder="{{ __('Rechercher par nom, code SKU...') }}" 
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
                @if($searchHistoryEnabled)
                <!-- Client Recent Searches (history) -->
                <div class="pro-search-section search-history-block mb-4" id="proMobileSearchHistory">
                    <div class="search-history-head">
                        <div class="pro-section-title m-0">
                            <i class="fas fa-history text-danger me-1"></i> {{ strtoupper(__('Recent Searches')) }}
                        </div>
                        <button type="button" class="search-history-clear d-none" data-history-clear>{{ __('Clear all') }}</button>
                    </div>
                    <ul class="search-history-list" id="proMobileSearchHistoryList"></ul>
                </div>
                @endif

                @if($searchFrequentEnabled && !empty($searchFrequentTags))
                <div class="pro-search-section">
                    <div class="pro-section-title">
                        <i class="fas fa-fire text-danger me-1"></i> {{ strtoupper($searchFrequentTitle) }}
                    </div>
                    <div class="pro-tags-grid">
                        @foreach($searchFrequentTags as $chipTag)
                            <button type="button" class="pro-tag-chip" data-query="{{ $chipTag }}">
                                <i class="fas fa-search"></i> {{ $chipTag }}
                            </button>
                        @endforeach
                    </div>
                </div>
                @endif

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
                                        <img src="{{ $cat->thumbnail }}" alt="" width="36" height="36" loading="lazy" decoding="async" style="width: 100%; height: 100%; object-fit: cover; border-radius: 6px;" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block';">
                                        <i class="fas {{ $icon }}" style="display: none;"></i>
                                    @else
                                        <i class="fas {{ $icon }}"></i>
                                    @endif
                                </span>
                                <div class="pro-cat-card-info">
                                    <span class="pro-cat-card-name">{{ $cat->name }}</span>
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
                <p class="pro-empty-title h6 mb-1 fw-bold">{{ __('No product found') }}</p>
                <p class="pro-empty-subtitle">
                    {{ __('No results match') }} « <span class="pro-empty-query text-danger fw-bold"></span> »
                </p>
                @if($searchFrequentEnabled && !empty($searchFrequentTags))
                <div class="pro-empty-tags-hint">
                    <span class="text-muted small d-block mb-2">{{ $searchFrequentTitle }} :</span>
                    <div class="pro-tags-grid justify-content-center">
                        @foreach($searchFrequentTags as $chipTag)
                            <button type="button" class="pro-tag-chip" data-query="{{ $chipTag }}">
                                <i class="fas fa-search"></i> {{ $chipTag }}
                            </button>
                        @endforeach
                    </div>
                </div>
                @endif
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

    <!-- Offcanvas Added-to-Cart & Mini Cart Drawers -->
    <div class="offcanvas offcanvas-end clk-added-panel solina-drawer" tabindex="-1" id="clkAddedPanel" aria-labelledby="clkAddedPanelTitle">
        <div class="solina-drawer-head">
            <h2 class="solina-drawer-title d-flex align-items-center gap-2 mb-0" id="clkAddedPanelTitle">
                <span class="clk-added-tick" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg></span>
                <span>{{ __('Ajouté au panier') }}</span>
            </h2>
            <button type="button" class="solina-drawer-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Fermer') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        <div class="offcanvas-body solina-drawer-body p-0" id="clkAddedPanelBody" aria-live="polite"></div>
    </div>

    {{-- Quick Variant Picker Modal (for Product Cards & Proposed Panier Cards) --}}
    <div class="modal fade" id="solinaVariantModal" tabindex="-1" aria-labelledby="solinaVariantModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered solina-vmodal-dialog">
            <div class="modal-content solina-vmodal-content">
                <div class="solina-vmodal-head">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <div class="solina-vmodal-thumb">
                            <img id="solinaVModalImg" src="{{ asset('images/solina/hero-editorial.jpg') }}" alt="" width="64" height="64">
                        </div>
                        <div class="min-w-0">
                            <span class="solina-vmodal-eyebrow">{{ __('Choisir une option') }}</span>
                            <h3 class="solina-vmodal-title" id="solinaVariantModalTitle"></h3>
                            <div class="solina-vmodal-price" id="solinaVModalPrice"></div>
                        </div>
                    </div>
                    <button type="button" class="solina-drawer-close" data-bs-dismiss="modal" aria-label="{{ __('Fermer') }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="solina-vmodal-body">
                    <div class="solina-vmodal-list" id="solinaVModalList"></div>
                </div>
                <div class="solina-vmodal-foot">
                    <button type="button" class="solina-btn-primary solina-vmodal-submit w-100" id="solinaVModalSubmit">
                        <span>{{ __('Ajouter au panier') }}</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="offcanvas offcanvas-end border-0 solina-drawer solina-cart-drawer" tabindex="-1" id="miniCart" aria-labelledby="miniCartLabel" style="width: min(420px, 92vw);">
        <div class="solina-drawer-head">
            <h2 class="solina-drawer-title d-flex align-items-center gap-2 mb-0" id="miniCartLabel">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" style="color: var(--solina-gold-dark);" aria-hidden="true">
                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                </svg>
                <span>{{ __('Mon Panier') }}</span>
            </h2>
            <button type="button" class="solina-drawer-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Fermer') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        <div class="solina-minicart-perks">
            <i class="fas fa-truck" aria-hidden="true"></i>
            <span>{{ __('Livraison partout au Maroc · Paiement à la livraison') }}</span>
        </div>
        <div class="offcanvas-body solina-drawer-body p-0">
            <div class="solina-drawer-scroll" id="mini-cart-items">
                @include('frontend.cart.partials.mini-cart-items')
            </div>
            @if(count(session('cart', [])) > 0)
                @include('frontend.cart.partials.mini-cart-footer', ['total' => collect(session('cart', []))->sum(fn($i) => ($i['price'] ?? 0) * ($i['quantity'] ?? 1))])
            @endif
        </div>
    </div>

    <style>
        /* Elevate all offcanvas drawers (#mobileNavDrawer, #miniCart, #shopFilterSheet) during opening (.showing), open (.show), and closing (.hiding) */
        .offcanvas,
        #mobileNavDrawer,
        #miniCart.offcanvas,
        .offcanvas.showing,
        .offcanvas.show,
        .offcanvas.hiding {
            z-index: 1000000 !important;
        }
        .offcanvas-backdrop,
        .offcanvas-backdrop.showing,
        .offcanvas-backdrop.show,
        .offcanvas-backdrop.fade {
            z-index: 999995 !important;
        }

        /* Ensure SweetAlert2 confirmation modals and popups render above #miniCart & offcanvas */
        .swal2-container {
            z-index: 2000000 !important;
        }

        /* Completely hide floating checkout and WhatsApp when miniCart or any offcanvas is opening, open, or closing */
        body.mini-cart-open .floating-checkout-wrap,
        body.mini-cart-open .whatsapp-float,
        body:has(#miniCart.show) .floating-checkout-wrap,
        body:has(#miniCart.show) .whatsapp-float,
        body:has(#miniCart.showing) .floating-checkout-wrap,
        body:has(#miniCart.showing) .whatsapp-float,
        body:has(.offcanvas.showing) .floating-checkout-wrap,
        body:has(.offcanvas.showing) .whatsapp-float,
        body:has(.offcanvas.show) .floating-checkout-wrap,
        body:has(.offcanvas.show) .whatsapp-float,
        body:has(.offcanvas.hiding) .floating-checkout-wrap,
        body:has(.offcanvas.hiding) .whatsapp-float {
            opacity: 0 !important;
            visibility: hidden !important;
            pointer-events: none !important;
            display: none !important;
            transform: translateY(20px) scale(0.85) !important;
        }
    </style>

    {{-- Floating Checkout Button (appears on cart addition and stays on screen) --}}
    @if(!request()->routeIs('checkout.*') && !request()->routeIs('cart.*'))
    @php
        $cartSession = session('cart', []);
        $cartInitialCount = array_sum(array_column($cartSession, 'quantity'));
    @endphp
    <style>
        .floating-checkout-wrap,
        #floatingCheckoutWrap,
        .floating-checkout-wrap.is-visible,
        .floating-checkout-btn,
        #floatingCheckoutBtn {
            display: none !important;
            visibility: hidden !important;
            opacity: 0 !important;
            pointer-events: none !important;
        }

        body.cart-page .floating-checkout-wrap,
        body.checkout-page .floating-checkout-wrap,
        body:has(.cart-page) .floating-checkout-wrap {
            opacity: 0 !important;
            visibility: hidden !important;
            pointer-events: none !important;
            display: none !important;
            transform: translateY(20px) scale(0.85) !important;
        }
        body.has-whatsapp-float .floating-checkout-wrap.is-visible,
        body:has(.whatsapp-float) .floating-checkout-wrap.is-visible {
            bottom: 96px !important;
            right: 24px !important;
            left: auto !important;
        }
        html[dir="rtl"] .floating-checkout-wrap {
            right: auto !important;
            left: 24px !important;
        }
        html[dir="rtl"] body.has-whatsapp-float .floating-checkout-wrap.is-visible,
        html[dir="rtl"] body:has(.whatsapp-float) .floating-checkout-wrap.is-visible {
            bottom: 96px !important;
            left: 24px !important;
            right: auto !important;
        }
        @media (max-width: 768px) {
            .floating-checkout-wrap,
            #floatingCheckoutWrap,
            .floating-checkout-wrap.is-visible,
            .floating-checkout-btn,
            #floatingCheckoutBtn {
                display: none !important;
                visibility: hidden !important;
                opacity: 0 !important;
                pointer-events: none !important;
            }
            body.has-whatsapp-float .floating-checkout-wrap.is-visible,
            body:has(.whatsapp-float) .floating-checkout-wrap.is-visible {
                bottom: calc(82px + env(safe-area-inset-bottom, 0px)) !important;
                right: 16px !important;
                left: auto !important;
            }
            html[dir="rtl"] .floating-checkout-wrap {
                left: 16px !important;
                right: auto !important;
            }
            html[dir="rtl"] body.has-whatsapp-float .floating-checkout-wrap.is-visible,
            html[dir="rtl"] body:has(.whatsapp-float) .floating-checkout-wrap.is-visible {
                bottom: calc(82px + env(safe-area-inset-bottom, 0px)) !important;
                left: 16px !important;
                right: auto !important;
            }
            .floating-checkout-btn {
                padding: 10px 16px 10px 12px !important;
                gap: 10px !important;
                box-shadow: 0 10px 28px rgba(0, 0, 0, 0.55), 0 0 18px rgba(234, 95, 18, 0.45) !important;
            }
            .floating-checkout-label {
                font-size: 0.88rem !important;
                font-weight: 400 !important;
            }
        }
    </style>
    <div id="floatingCheckoutWrap" class="floating-checkout-wrap {{ $cartInitialCount > 0 ? 'is-visible' : '' }}" aria-live="polite">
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

    {{-- Always-On Floating WhatsApp Button (All Devices & Pages) --}}
    @php
        $waRawPhone = setting('social_whatsapp', '212784802767');
        $waCleanPhone = preg_replace('/[^0-9]/', '', $waRawPhone);
        if (str_starts_with($waCleanPhone, '0')) {
            $waCleanPhone = '212' . substr($waCleanPhone, 1);
        } elseif (!str_starts_with($waCleanPhone, '212')) {
            $waCleanPhone = '212' . $waCleanPhone;
        }

        $appName = setting('app_name', 'Solina Gallery');
        $currentLocale = app()->getLocale();
        $isProductPage = (request()->routeIs('shop.show') || trim($__env->yieldContent('meta_type')) === 'product') && isset($product) && $product instanceof \App\Models\Product;

        if ($isProductPage) {
            $productUrl = route('shop.show', $product->slug ?: $product->id);
            if ($currentLocale === 'ar') {
                $waMessage = "مرحبا {$appName}، أود الاستفسار عن هذا المنتج:\n{$product->name}\n{$productUrl}";
            } elseif ($currentLocale === 'en') {
                $waMessage = "Hello {$appName}, I would like more information about this product:\n{$product->name}\n{$productUrl}";
            } else {
                $waMessage = "Bonjour {$appName}, je souhaite me renseigner sur ce produit :\n{$product->name}\n{$productUrl}";
            }
        } else {
            if ($currentLocale === 'ar') {
                $waMessage = "مرحبا {$appName}، أود الاستفسار عن منتجاتكم.";
            } elseif ($currentLocale === 'en') {
                $waMessage = "Hello {$appName}, I would like to inquire about your products.";
            } else {
                $waMessage = "Bonjour {$appName}, je souhaite être conseillé(e) sur vos pièces décoratives.";
            }
        }
    @endphp
    <a href="https://wa.me/{{ $waCleanPhone }}?text={{ rawurlencode($waMessage) }}" 
       class="whatsapp-float solina-wa-float" 
       target="_blank" 
       rel="noopener noreferrer" 
       aria-label="WhatsApp — Conciergerie Solina Gallery" 
       title="Conciergerie WhatsApp — Solina Gallery">
        <span class="whatsapp-float-pulse"></span>
        <span class="whatsapp-online-dot"></span>
        @if(setting('icon_whatsapp_float_image') || setting('icon_whatsapp_float'))
            {!! site_icon_html('icon_whatsapp_float', 'fab fa-whatsapp', 'whatsapp-float-svg', 'font-size: 28px;', 30) !!}
        @else
            <svg viewBox="0 0 32 32" class="whatsapp-float-svg" width="30" height="30" fill="currentColor" aria-hidden="true">
                <path d="M16.002 0.007C7.168 0.007 0 7.175 0 16.008c0 2.825 0.738 5.578 2.141 7.999L0.086 31.914l8.13-2.052c2.342 1.282 4.978 1.956 7.786 1.956 8.834 0 16.002-7.168 16.002-16.01S24.836 0.007 16.002 0.007zm0 29.317c-2.484 0-4.912-0.669-7.037-1.936l-0.505-0.3-5.234 1.321 1.398-5.093-0.33-0.526C3.003 20.672 2.302 18.384 2.302 16.008c0-7.555 6.145-13.7 13.7-13.7 7.555 0 13.7 6.145 13.7 13.7 0 7.555-6.145 13.7-13.7 13.7zm7.51-10.252c-0.412-0.206-2.438-1.203-2.816-1.34-0.378-0.137-0.653-0.206-0.927 0.206s-1.065 1.34-1.305 1.615c-0.24 0.275-0.481 0.309-0.893 0.103-0.412-0.206-1.741-0.642-3.316-2.046-1.226-1.093-2.054-2.443-2.294-2.855-0.24-0.412-0.026-0.635 0.18-0.84 0.186-0.185 0.412-0.481 0.618-0.721 0.206-0.24 0.275-0.412 0.412-0.687 0.137-0.275 0.069-0.515-0.034-0.721s-0.927-2.233-1.27-3.057c-0.335-0.803-0.675-0.694-0.927-0.707l-0.79-0.014c-0.275 0-0.721 0.103-1.099 0.515s-1.443 1.409-1.443 3.435 1.477 3.985 1.683 4.26c0.206 0.275 2.907 4.439 7.042 6.225 0.984 0.425 1.753 0.679 2.352 0.869 0.988 0.314 1.888 0.27 2.6 0.164 0.794-0.119 2.438-0.996 2.781-1.958 0.344-0.962 0.344-1.786 0.24-1.958-0.103-0.172-0.378-0.275-0.79-0.481z"/>
            </svg>
        @endif
        <span class="solina-wa-label"><strong>{{ __('Une question ?') }}</strong><small>{{ __('Conseil sur WhatsApp') }}</small></span>
    </a>

    @php
        $sfb  = setting('social_facebook',  '');
        $stw  = setting('social_twitter',   '');
        $sig  = setting('social_instagram', 'https://www.instagram.com/solinagallery.ma/');
        $sli  = setting('social_linkedin',  '');
        $swa  = setting('social_whatsapp',  '212784802767');
        $validUrl = fn($v) => $v && $v !== '#' && $v !== '/#';
        $footerPhone = setting('company_phone', '+212 784-802767');
        $footerEmail = setting('company_email', 'solinagallery.ma.co@gmail.com');
        $footerAddress = setting('company_address', 'Casablanca, Maroc');
        $footerIsAr = app()->getLocale() === 'ar';
    @endphp
    <footer class="solina-footer">
        <div class="clk-wrap">
            <div class="solina-footer-grid">
                <div>
                    <a href="{{ url('/') }}" class="text-decoration-none d-inline-block mb-3" aria-label="Solina Gallery — {{ __('Accueil') }}">
                        @include('frontend.partials.logo', ['size' => 38, 'white' => true])
                    </a>
                    <p style="font-size: 13.5px; line-height: 1.7; color: #C7BCB0; max-width: 310px;">
                        {{ __('Maison marocaine dédiée aux objets décoratifs d’exception, à l’art de la table et aux pièces de caractère pour sublimer votre intérieur.') }}
                    </p>
                    <div class="d-flex align-items-center gap-2 mt-3" style="font-size: 13px; color: #D2B37D;">
                        <i class="fas fa-location-dot" aria-hidden="true"></i>
                        <span>{{ $footerAddress }}</span>
                    </div>
                </div>

                <nav aria-labelledby="footShop">
                    <h2 id="footShop">{{ __('Collections') }}</h2>
                    <ul>
                        <li><a href="{{ route('shop.index') }}">{{ __('Toute la boutique') }}</a></li>
                        <li><a href="{{ route('shop.index', ['category' => 'cloches-et-presentoirs']) }}">{{ __('Cloches & Présentoirs') }}</a></li>
                        <li><a href="{{ route('shop.index', ['category' => 'art-de-la-table']) }}">{{ __('Art de la Table') }}</a></li>
                        <li><a href="{{ route('shop.index', ['category' => 'sculptures-et-statuettes']) }}">{{ __('Sculptures & Statuettes') }}</a></li>
                        <li><a href="{{ route('shop.index', ['category' => 'vases-et-luminaire']) }}">{{ __('Vases & Bougeoirs') }}</a></li>
                    </ul>
                </nav>

                <nav aria-labelledby="footHelp">
                    <h2 id="footHelp">{{ __('Maison Solina') }}</h2>
                    <ul>
                        <li><a href="{{ route('about') }}">{{ __('À propos') }}</a></li>
                        <li><a href="{{ route('contact') }}">{{ __('Nous contacter') }}</a></li>
                        <li><a href="{{ route('cart.index') }}">{{ __('Mon panier') }}</a></li>
                        @auth
                            <li><a href="{{ route('customer.dashboard') }}">{{ __('Mon compte') }}</a></li>
                        @else
                            <li><a href="{{ route('login') }}">{{ __('Connexion') }}</a></li>
                        @endauth
                    </ul>
                </nav>

                <div>
                    <h2>{{ __('Service Client') }}</h2>
                    <ul class="mb-3">
                        <li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $footerPhone) }}"><i class="fas fa-phone me-2" style="color: #D2B37D;"></i>{{ $footerPhone }}</a></li>
                        <li><a href="mailto:{{ $footerEmail }}"><i class="fas fa-envelope me-2" style="color: #D2B37D;"></i>{{ $footerEmail }}</a></li>
                    </ul>
                    @if($validUrl($swa) || !empty($headerWhatsapp))
                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $swa ?: $headerWhatsapp) }}" target="_blank" rel="noopener" class="solina-btn-outline" style="border-color: rgba(210,179,125,0.45); color: #FAF7F2; background: transparent; padding: 9px 18px; font-size: 12.5px;">
                            <i class="fab fa-whatsapp" aria-hidden="true"></i>
                            <span>{{ __('Conseiller WhatsApp') }}</span>
                        </a>
                    @endif
                </div>
            </div>

            <div class="solina-footer-bottom">
                <span>&copy; {{ date('Y') }} {{ setting('app_name', 'Solina Gallery') }}. {{ __('Tous droits réservés.') }}</span>
                <div class="d-flex flex-wrap gap-3">
                    <span><i class="fas fa-truck me-1" style="color: #D2B37D;"></i> {{ __('Livraison partout au Maroc') }}</span>
                    <span><i class="fas fa-hand-holding-dollar me-1" style="color: #D2B37D;"></i> {{ __('Paiement à la livraison') }}</span>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script>
        if (typeof AOS !== 'undefined') {
            AOS.init({
                duration: 600,
                once: true,
                offset: 40
            });
        }

        // Figma Product Card Heart / Wishlist Toggle (works for logged-in users via DB and guests via localStorage)
        window.cyberToggleLike = function(productId, btn) {
            if (!btn) return;
            const isLiked = btn.classList.toggle('is-liked');
            const emptyImg = btn.querySelector('.cyber-like-empty');
            const filledImg = btn.querySelector('.cyber-like-filled');
            if (emptyImg && filledImg) {
                emptyImg.classList.toggle('d-none', isLiked);
                filledImg.classList.toggle('d-none', !isLiked);
            }
            @auth
            fetch('{{ route('wishlist.toggle') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({ product_id: productId })
            }).catch(function() {});
            @else
            try {
                const key = 'cyber_guest_likes';
                let likes = JSON.parse(localStorage.getItem(key) || '[]');
                if (isLiked) {
                    if (!likes.includes(productId)) likes.push(productId);
                } else {
                    likes = likes.filter(function(id) { return id !== productId; });
                }
                localStorage.setItem(key, JSON.stringify(likes));
            } catch (e) {}
            @endauth
        };
        document.addEventListener('DOMContentLoaded', function() {
            @guest
            try {
                const likes = JSON.parse(localStorage.getItem('cyber_guest_likes') || '[]');
                if (Array.isArray(likes) && likes.length) {
                    likes.forEach(function(pid) {
                        document.querySelectorAll('.cyber-like-btn[data-like-product="' + pid + '"]').forEach(function(btn) {
                            btn.classList.add('is-liked');
                            const emptyImg = btn.querySelector('.cyber-like-empty');
                            const filledImg = btn.querySelector('.cyber-like-filled');
                            if (emptyImg && filledImg) {
                                emptyImg.classList.add('d-none');
                                filledImg.classList.remove('d-none');
                            }
                        });
                    });
                }
            } catch (e) {}
            @endguest
        });

        // Mini Cart & Cart Page Functions
        window.updateFloatingCheckout = function(count, total) {
            if (typeof window.updateCartHeaderTotal === 'function') window.updateCartHeaderTotal(count, total);
            const wrap = document.getElementById('floatingCheckoutWrap');
            const badge = document.getElementById('floatingCheckoutCount');
            const numCount = parseInt(count) || 0;

            if (badge) {
                badge.textContent = numCount;
            }

            if (wrap) {
                wrap.classList.remove('is-visible');
                wrap.style.display = 'none';
            }

            // Also keep top navigation cart badge updated
            if (typeof window.updateCartBadgeCount === 'function') {
                window.updateCartBadgeCount(numCount);
            }
        };

        window.updateCartHeaderTotal = function(count, totalLabel) {
            const el = document.getElementById('header-cart-total');
            if (!el) return;
            el.textContent = (parseInt(count) || 0) > 0 && totalLabel ? totalLabel : '{{ __('Panier') }}';
        };

        window.updateCartBadgeCount = function(count) {
            const num = parseInt(count) || 0;
            ['header-cart-count', 'header-cart-count-mobile'].forEach(bId => {
                const el = document.getElementById(bId);
                if (el) {
                    el.textContent = num;
                    if (num > 0) {
                        el.classList.remove('d-none');
                    } else {
                        el.classList.add('d-none');
                    }
                }
            });
        };

        function initFloatingCheckoutState() {
            const wrap = document.getElementById('floatingCheckoutWrap');
            const badge = document.getElementById('floatingCheckoutCount');
            const count = badge ? (parseInt(badge.textContent) || 0) : 0;
            if (wrap) {
                wrap.classList.remove('is-visible');
                wrap.style.display = 'none';
            }
            if (typeof window.updateCartBadgeCount === 'function') {
                window.updateCartBadgeCount(count);
            }
        }

        // Detect floating WhatsApp to prevent overlap on mobile
        function checkFloatingOffsets() {
            if (document.querySelector('.whatsapp-float')) {
                document.body.classList.add('has-whatsapp-float');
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
        function initOffcanvasFloatingButtonsHandler() {
            const miniCartEl = document.getElementById('miniCart');
            const floatingCheckout = document.getElementById('floatingCheckoutWrap');
            const whatsappBtn = document.querySelector('.whatsapp-float');

            function hideButtons() {
                document.body.classList.add('mini-cart-open');
                if (floatingCheckout) {
                    floatingCheckout.style.setProperty('display', 'none', 'important');
                    floatingCheckout.style.setProperty('opacity', '0', 'important');
                    floatingCheckout.style.setProperty('pointer-events', 'none', 'important');
                }
                if (whatsappBtn) {
                    whatsappBtn.style.setProperty('display', 'none', 'important');
                    whatsappBtn.style.setProperty('opacity', '0', 'important');
                    whatsappBtn.style.setProperty('pointer-events', 'none', 'important');
                }
            }

            function restoreButtons() {
                document.body.classList.remove('mini-cart-open');
                if (whatsappBtn) {
                    whatsappBtn.style.removeProperty('display');
                    whatsappBtn.style.removeProperty('opacity');
                    whatsappBtn.style.removeProperty('pointer-events');
                }
                if (floatingCheckout) {
                    floatingCheckout.classList.remove('is-visible');
                    floatingCheckout.style.setProperty('display', 'none', 'important');
                }
            }

            if (miniCartEl) {
                miniCartEl.addEventListener('show.bs.offcanvas', hideButtons);
                miniCartEl.addEventListener('shown.bs.offcanvas', hideButtons);
                miniCartEl.addEventListener('hide.bs.offcanvas', restoreButtons);
                miniCartEl.addEventListener('hidden.bs.offcanvas', restoreButtons);
            }

            const mobileNav = document.getElementById('mobileNavDrawer');
            if (mobileNav) {
                mobileNav.addEventListener('show.bs.offcanvas', hideButtons);
                mobileNav.addEventListener('shown.bs.offcanvas', hideButtons);
                mobileNav.addEventListener('hide.bs.offcanvas', restoreButtons);
                mobileNav.addEventListener('hidden.bs.offcanvas', restoreButtons);
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                checkFloatingOffsets();
                initFloatingCheckoutState();
                initFloatingCheckoutClick();
                initOffcanvasFloatingButtonsHandler();
            });
        } else {
            checkFloatingOffsets();
            initFloatingCheckoutState();
            initFloatingCheckoutClick();
            initOffcanvasFloatingButtonsHandler();
        }

        window.CLK_SHUTTER_ICON = '<svg class="clk-shutter-ico" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"></circle><circle cx="12" cy="12" r="4.5" fill="currentColor" stroke="none"></circle></svg>';
        window.CLK_CHECK_ICON = '<svg class="clk-shutter-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>';

        /*
         * "Ajouté au panier" panel: opens after an add with what goes with the product.
         * Adds made from inside the panel, from the product-page accessory box, or with
         * data-no-panel on the button only update the button and the totals.
         */
        window.clkOpenAddedPanel = function(productId) {
            const el = document.getElementById('clkAddedPanel');
            const body = document.getElementById('clkAddedPanelBody');
            if (!el || !body || typeof bootstrap === 'undefined') return false;
            body.innerHTML = '<div class="clk-added-loading" aria-hidden="true"><span></span><span></span><span></span></div>';
            bootstrap.Offcanvas.getOrCreateInstance(el).show();
            fetch(`{{ url('/cart/added') }}/${productId}`, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.ok ? r.json() : Promise.reject(r.status))
                .then(data => { body.innerHTML = data.html; })
                .catch(() => { body.innerHTML = `<p class="clk-added-error">{{ __('Produit ajouté au panier.') }} <a href="{{ route('cart.index') }}">{{ __('Voir le panier') }}</a></p>`; });
            return true;
        };

        window.updateProductCartState = function(productId, inCart) {
            const numId = parseInt(productId);
            if (!numId) return;

            const isAr = document.documentElement.lang === 'ar' || document.documentElement.dir === 'rtl';
            const inCartLabel = isAr ? 'في السلة' : 'Dans le panier';
            const notInCartLabel = isAr ? 'أضف إلى السلة' : 'Ajouter au panier';
            const inCartOverlayLabel = isAr ? 'في السلة' : 'Dans le panier';
            const notInCartOverlayLabel = isAr ? 'أضف' : 'Ajouter';

            // 1. Featured cards on Homepage and elsewhere with data-product-id
            const buttons = document.querySelectorAll(`button[data-product-id="${numId}"]:not(.pcard-quick-cart-btn):not(.pcard-overlay-btn):not(.pdp-add-btn):not(.solina-pcard-wish)`);
            buttons.forEach(b => {
                b.disabled = false;
                if (b.classList.contains('solina-pcard-bag')) {
                    b.classList.toggle('is-in-cart', !!inCart);
                    b.innerHTML = inCart
                        ? '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>'
                        : '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>';
                    b.setAttribute('title', inCart ? inCartLabel : notInCartLabel);
                    return;
                }
                if (b.classList.contains('clk-add-btn') || b.classList.contains('clk-mini-add')) {
                    b.classList.remove('is-focusing');
                    b.classList.toggle('is-in-cart', !!inCart);
                    if (b.classList.contains('clk-mini-add')) {
                        b.innerHTML = inCart ? `${window.CLK_CHECK_ICON}<span>${isAr ? 'مضاف' : 'Ajouté'}</span>` : `<span>+ ${isAr ? 'أضف' : 'Ajouter'}</span>`;
                    } else {
                        b.innerHTML = `${inCart ? window.CLK_CHECK_ICON : window.CLK_SHUTTER_ICON}<span>${inCart ? inCartLabel : notInCartLabel}</span>`;
                    }
                    b.removeAttribute('title');
                    b.removeAttribute('aria-label');
                    return;
                }
                if (inCart) {
                    b.classList.add('is-in-cart');
                    b.innerHTML = `<i class="fas fa-check" style="font-size: 11px;"></i> <span>${inCartLabel}</span>`;
                    b.setAttribute('title', inCartLabel);
                } else {
                    b.classList.remove('is-in-cart');
                    b.innerHTML = `<i class="fas fa-cart-plus" style="font-size: 11px;"></i> <span>${notInCartLabel}</span>`;
                    b.setAttribute('title', notInCartLabel);
                }
            });

            // 2. Shop catalog quick-cart buttons (round icon only)
            const quickButtons = document.querySelectorAll(`.pcard-quick-cart-btn[data-product-id="${numId}"], .pcard-quick-cart-btn[onclick*="addToCart(${numId},"], .pcard-quick-cart-btn[onclick*="addToCart(${numId})"]`);
            quickButtons.forEach(b => {
                b.disabled = false;
                if (inCart) {
                    b.classList.add('is-in-cart');
                    b.innerHTML = '<span class="pcard-quick-cart-label">Dans le panier</span>';
                    b.setAttribute('title', inCartLabel);
                    b.setAttribute('aria-label', inCartLabel);
                } else {
                    b.classList.remove('is-in-cart');
                    b.innerHTML = '<span class="pcard-quick-cart-label">Ajouter</span>';
                    b.setAttribute('title', notInCartLabel);
                    b.setAttribute('aria-label', notInCartLabel);
                }
            });

            // 3. Shop catalog hover overlay buttons
            const overlayButtons = document.querySelectorAll(`.pcard-overlay-btn[data-product-id="${numId}"], .pcard-overlay-btn[onclick*="addToCart(${numId},"], .pcard-overlay-btn[onclick*="addToCart(${numId})"]`);
            overlayButtons.forEach(b => {
                b.disabled = false;
                if (inCart) {
                    b.classList.add('is-in-cart');
                    b.innerHTML = `<i class="fas fa-check"></i> ${inCartOverlayLabel}`;
                    b.setAttribute('title', inCartLabel);
                } else {
                    b.classList.remove('is-in-cart');
                    b.innerHTML = `<i class="fas fa-cart-plus"></i> ${notInCartOverlayLabel}`;
                    b.setAttribute('title', notInCartLabel);
                }
            });

            // 4. Product Details Page (PDP) Add to Cart Button
            const pdpButtons = document.querySelectorAll(`.pdp-add-btn[data-product-id="${numId}"], #addToCartBtn[data-product-id="${numId}"]`);
            pdpButtons.forEach(b => {
                b.disabled = false;
                if (inCart) {
                    b.classList.add('is-in-cart');
                    b.innerHTML = `<i class="fas fa-check me-2"></i> <span id="addToCartText">${inCartLabel}</span>`;
                    b.setAttribute('title', inCartLabel);
                } else {
                    b.classList.remove('is-in-cart');
                    b.innerHTML = `<i class="fas fa-cart-plus me-2"></i> <span id="addToCartText">${notInCartLabel}</span>`;
                    b.setAttribute('title', notInCartLabel);
                }
            });
        };

        window.syncAllProductCartButtons = function(cartProductIds) {
            const ids = Array.isArray(cartProductIds) ? cartProductIds.map(Number) : [];
            const allProductBtns = document.querySelectorAll('button[data-product-id]');
            allProductBtns.forEach(btn => {
                const pId = parseInt(btn.dataset.productId);
                if (pId) {
                    const inCart = ids.includes(pId);
                    window.updateProductCartState(pId, inCart);
                }
            });
        };

        window.addToCart = addToCart = function(productId, quantity = 1, triggerEl = null, force = false, variantId = null) {
            let originalHtml = '';
            let btn = triggerEl;
            if (!btn && typeof event !== 'undefined' && event && event.currentTarget) {
                btn = event.currentTarget;
            }
            if (!btn) {
                btn = document.querySelector(`button[data-product-id="${productId}"]`) || 
                      document.querySelector(`button[onclick*="addToCart(${productId},"]`) ||
                      document.querySelector(`button[onclick*="addToCart(${productId})"]`);
            }

            // Check if product is already in cart and button is in green state
            const isAlreadyInCart = (btn && btn.classList.contains('is-in-cart')) || 
                                    (document.querySelector(`button[data-product-id="${productId}"].is-in-cart`) !== null);

            if (isAlreadyInCart && !force && !variantId) {
                const isAr = document.documentElement.lang === 'ar' || document.documentElement.dir === 'rtl';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: isAr ? 'المنتج موجود في السلة' : 'Article déjà dans le panier',
                        text: isAr ? 'هذا المنتج موجود بالفعل في سلتك. هل ترغب في إضافة كمية إضافية ؟' : 'Ce produit est déjà dans votre panier. Souhaitez-vous ajouter un exemplaire supplémentaire ?',
                        icon: 'question',
                        showCancelButton: true,
                        showDenyButton: true,
                        confirmButtonColor: '#16a34a',
                        denyButtonColor: '#101010',
                        cancelButtonColor: '#6d6d6d',
                        confirmButtonText: isAr ? '<i class="fas fa-plus ms-1"></i> إضافة كمية (+1)' : '<i class="fas fa-plus me-1"></i> Ajouter une quantité (+1)',
                        denyButtonText: isAr ? '<i class="fas fa-shopping-bag ms-1"></i> عرض السلة' : '<i class="fas fa-shopping-bag me-1"></i> Voir mon panier',
                        cancelButtonText: isAr ? 'إلغاء' : 'Annuler',
                        reverseButtons: !isAr
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.addToCart(productId, quantity, btn, true, variantId);
                        } else if (result.isDenied) {
                            const miniCartEl = document.getElementById('miniCart');
                            if (miniCartEl && typeof bootstrap !== 'undefined' && bootstrap.Offcanvas) {
                                bootstrap.Offcanvas.getOrCreateInstance(miniCartEl).show();
                            } else {
                                window.location.href = "{{ route('cart.index') }}";
                            }
                        }
                    });
                    return;
                } else if (confirm('Ce produit est déjà dans votre panier. Souhaitez-vous en ajouter un exemplaire supplémentaire ?')) {
                    window.addToCart(productId, quantity, btn, true, variantId);
                    return;
                } else {
                    return;
                }
            }
            const isClkButton = btn && (btn.classList.contains('clk-add-btn') || btn.classList.contains('clk-mini-add'));
            const quietAdd = !!(window.clkQuietAdd || (btn && (btn.hasAttribute('data-no-panel') || btn.closest('#clkAddedPanel'))));
            const shotCard = btn ? btn.closest('.clk-product, .clk-mini') : null;
            if (isClkButton) {
                originalHtml = btn.innerHTML;
                btn.disabled = true;
                btn.classList.add('is-focusing');
                if (shotCard) shotCard.classList.add('is-focusing');
            } else if (btn) {
                originalHtml = btn.innerHTML;
                btn.disabled = true;
                const hasSpan = btn.querySelector('span') && !btn.classList.contains('clk-add-btn');
                if (hasSpan) {
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>{{ __('Adding...') }}</span>';
                } else {
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                }
            }

            const requestPayload = { quantity: parseInt(quantity) || 1 };
            if (variantId) {
                requestPayload.variant_id = variantId;
            }

            return fetch(`{{ url('/cart/add') }}/${productId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(requestPayload)
            })
            .then(async response => {
                const data = await response.json();
                if (btn) {
                    btn.disabled = false;
                    btn.classList.remove('is-focusing');
                }
                if (shotCard) shotCard.classList.remove('is-focusing');
                if (!response.ok || !data.success) {
                    if (btn) btn.innerHTML = originalHtml;
                    if (data.requires_variant && Array.isArray(data.variants) && data.variants.length > 0 && typeof window.openSolinaVariantModal === 'function') {
                        window.openSolinaVariantModal(data.product, data.variants, quantity, btn);
                        return data;
                    }
                    throw new Error(data.message || '{{ __('Error adding to cart') }}');
                }

                // Shutter: the picture flashes once, the way a frame is taken
                if (shotCard) {
                    shotCard.classList.remove('is-shot');
                    void shotCard.offsetWidth;
                    shotCard.classList.add('is-shot');
                    setTimeout(() => shotCard.classList.remove('is-shot'), 900);
                }

                // Keep button green with "Dans le panier"
                if (typeof window.updateProductCartState === 'function') {
                    window.updateProductCartState(productId, true);
                }
                if (data.cartProductIds && typeof window.syncAllProductCartButtons === 'function') {
                    window.syncAllProductCartButtons(data.cartProductIds);
                }

                // Update both desktop and mobile cart count badges
                if (typeof window.updateCartBadgeCount === 'function') {
                    window.updateCartBadgeCount(data.cartCount);
                }

                // Update floating checkout button
                if (typeof window.updateFloatingCheckout === 'function') {
                    window.updateFloatingCheckout(data.cartCount, data.cartTotal);
                }

                // Refresh mini-cart content
                if (typeof refreshMiniCart === 'function') {
                    refreshMiniCart();
                }

                // What was added, and what goes with it
                const panelShown = !quietAdd && window.clkOpenAddedPanel(productId);
                if (!panelShown && !quietAdd && typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: data.message || '{{ __('Equipment added to cart!') }}',
                        showConfirmButton: false,
                        timer: 2200
                    });
                }
                if (quietAdd) {
                    const panelTotal = document.getElementById('clkAddedTotal');
                    if (panelTotal && data.cartTotal) panelTotal.textContent = data.cartTotal;
                    const panelCount = document.getElementById('clkAddedCount');
                    if (panelCount && data.cartCount !== undefined) {
                        const n = parseInt(data.cartCount) || 0;
                        panelCount.textContent = `${n} ${n > 1 ? 'pièces' : 'pièce'}`;
                    }
                }

                return data;
            })
            .catch(err => {
                console.error(err);
                if (btn) {
                    btn.disabled = false;
                    btn.classList.remove('is-focusing');
                    btn.innerHTML = originalHtml;
                }
                if (shotCard) shotCard.classList.remove('is-focusing');
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'error',
                        title: err.message || '{{ __('Cannot add to cart.') }}',
                        showConfirmButton: false,
                        timer: 3000
                    });
                }
            });
        };

        window.openSolinaVariantModal = function(product, variants, quantity, triggerBtn) {
            const modalEl = document.getElementById('solinaVariantModal');
            if (!modalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) {
                if (product && product.url) window.location.href = product.url;
                return;
            }
            const imgEl = document.getElementById('solinaVModalImg');
            const titleEl = document.getElementById('solinaVariantModalTitle');
            const priceEl = document.getElementById('solinaVModalPrice');
            const listEl = document.getElementById('solinaVModalList');
            const submitBtn = document.getElementById('solinaVModalSubmit');

            titleEl.textContent = product ? product.name : '';
            const fallbackProductImg = (product && product.image) ? product.image : '{{ asset('images/solina/hero-editorial.jpg') }}';
            imgEl.onerror = function() {
                if (this.src !== fallbackProductImg) {
                    this.src = fallbackProductImg;
                } else {
                    this.onerror = null;
                    this.src = '{{ asset('images/solina/hero-editorial.jpg') }}';
                }
            };
            imgEl.src = fallbackProductImg;

            let selectedId = null;
            const firstAvail = variants.find(v => v.in_stock) || variants[0];
            if (firstAvail) selectedId = firstAvail.id;

            function renderSelection(v) {
                priceEl.textContent = v.formatted_price || '';
                if (v.image) imgEl.src = v.image;
                submitBtn.disabled = !v.in_stock;
            }

            listEl.innerHTML = '';
            variants.forEach(v => {
                const opt = document.createElement('button');
                opt.type = 'button';
                opt.className = 'solina-vmodal-option' + (v.id === selectedId ? ' is-selected' : '');
                opt.disabled = !v.in_stock;

                const left = document.createElement('span');
                left.className = 'd-inline-flex align-items-center gap-2 min-w-0';
                if (v.color_code) {
                    const sw = document.createElement('span');
                    sw.className = 'solina-vmodal-swatch';
                    sw.style.backgroundColor = v.color_code;
                    left.appendChild(sw);
                }
                const nameSpan = document.createElement('span');
                nameSpan.className = 'solina-vmodal-opt-name';
                nameSpan.textContent = v.name;
                left.appendChild(nameSpan);

                if (!v.in_stock) {
                    const st = document.createElement('span');
                    st.className = 'solina-vmodal-opt-stock';
                    st.textContent = '(Rupture)';
                    left.appendChild(st);
                }

                const right = document.createElement('span');
                right.className = 'solina-vmodal-opt-price';
                right.textContent = v.formatted_price;

                opt.appendChild(left);
                opt.appendChild(right);

                opt.addEventListener('click', function() {
                    selectedId = v.id;
                    listEl.querySelectorAll('.solina-vmodal-option').forEach(el => el.classList.remove('is-selected'));
                    opt.classList.add('is-selected');
                    renderSelection(v);
                });
                listEl.appendChild(opt);
            });

            if (firstAvail) renderSelection(firstAvail);

            const instance = bootstrap.Modal.getOrCreateInstance(modalEl);
            submitBtn.onclick = function() {
                if (!selectedId) return;
                instance.hide();
                window.addToCart(product.id, quantity || 1, triggerBtn, true, selectedId);
            };
            modalEl.style.zIndex = '2000010';
            instance.show();
            setTimeout(function() {
                const backdrops = document.querySelectorAll('.modal-backdrop');
                if (backdrops.length) {
                    backdrops[backdrops.length - 1].style.zIndex = '2000005';
                }
            }, 0);
        };

        // Global safeguard: Intercept any form submitting to /cart/add to prevent page refreshes
        document.addEventListener('submit', function(e) {
            const form = e.target.closest('form');
            if (!form) return;
            const action = form.getAttribute('action') || '';
            if (action.includes('/cart/add') || form.classList.contains('add-to-cart-form')) {
                e.preventDefault();
                e.stopPropagation();
                const match = action.match(/\/cart\/add\/(\d+)/);
                const productId = form.dataset.productId || (match ? match[1] : null);
                const qtyInput = form.querySelector('input[name="quantity"]');
                const quantity = qtyInput ? (parseInt(qtyInput.value) || 1) : 1;
                const btn = form.querySelector('button[type="submit"]') || form.querySelector('button');
                if (productId && typeof window.addToCart === 'function') {
                    window.addToCart(productId, quantity, btn);
                }
            }
        }, true);

        function changeCartQty(id, delta) {
            const inputs = document.querySelectorAll(`input[id="cart-item-qty-${id}"], input[id="cart-item-qty-mobile-${id}"], .cart-item-qty-${id}`);
            let currentQty = 1;
            if (inputs.length > 0) {
                currentQty = parseInt(inputs[0].value) || 1;
            } else {
                const fallback = document.getElementById('cart-item-qty-' + id);
                if (fallback) currentQty = parseInt(fallback.value) || 1;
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
                    return response.json().then(err => { throw new Error(err.message || 'Erreur mise à jour'); });
                }
                return response.json();
            })
            .then(data => {
                // Update both desktop and mobile cart count badges
                if (typeof window.updateCartBadgeCount === 'function') {
                    window.updateCartBadgeCount(data.cartCount);
                }

                // Update floating checkout button
                if (typeof window.updateFloatingCheckout === 'function') {
                    window.updateFloatingCheckout(data.cartCount, data.cartTotal);
                }

                // Update /cart page elements if present (both desktop and mobile)
                document.querySelectorAll(`input[id="cart-item-qty-${id}"], input[id="cart-item-qty-mobile-${id}"], .cart-item-qty-${id}`).forEach(inp => {
                    inp.value = data.quantity;
                });
                document.querySelectorAll(`[id="cart-item-total-${id}"], [id="cart-item-total-mobile-${id}"], .cart-item-total-${id}`).forEach(el => {
                    if (data.itemTotal) el.textContent = data.itemTotal;
                });
                const unitHint = document.getElementById(`cart-item-unit-hint-mobile-${id}`);
                if (unitHint) {
                    if (data.quantity > 1) {
                        unitHint.classList.remove('d-none');
                    } else {
                        unitHint.classList.add('d-none');
                    }
                }
                const subtotal = document.getElementById('cart-summary-subtotal');
                if (subtotal && data.cartTotal) {
                    subtotal.textContent = data.cartTotal;
                }
                const total = document.getElementById('cart-summary-total');
                if (total && data.cartTotal) {
                    total.textContent = data.cartTotal;
                }

                // Refresh mini-cart content
                refreshMiniCart();
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: error.message || 'Erreur lors de la mise à jour du panier',
                    showConfirmButton: false,
                    timer: 2500
                });
            });
        }

        function removeItem(id) {
            Swal.fire({
                title: 'Retirer cette pièce ?',
                text: 'Souhaitez-vous retirer cette pièce de votre panier ?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#1C1713',
                cancelButtonColor: '#8A8178',
                confirmButtonText: 'Retirer',
                cancelButtonText: 'Annuler',
                background: '#FBF9F5',
                color: '#1C1713'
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
                        if (typeof window.updateCartBadgeCount === 'function') {
                            window.updateCartBadgeCount(data.cartCount);
                        }

                        // Update /cart header badge if present
                        const headerBadge = document.getElementById('cart-header-badge');
                        if (headerBadge && data.cartCount !== undefined) {
                            headerBadge.textContent = `${data.cartCount} ${data.cartCount > 1 ? 'pièces sélectionnées' : 'pièce sélectionnée'}`;
                        }

                        // Update floating checkout button
                        if (typeof window.updateFloatingCheckout === 'function') {
                            window.updateFloatingCheckout(data.cartCount, data.cartTotal);
                        }

                        // Revert product button to default "Ajouter au panier"
                        if (typeof window.updateProductCartState === 'function') {
                            window.updateProductCartState(id, false);
                        }
                        if (data.cartProductIds && typeof window.syncAllProductCartButtons === 'function') {
                            window.syncAllProductCartButtons(data.cartProductIds);
                        }

                        // If on /cart page, remove the rows (both desktop & mobile)
                        const rows = document.querySelectorAll(`[id="cart-row-${id}"], [id="cart-row-mobile-${id}"], .cart-row-${id}`);
                        if (rows.length > 0) {
                            rows.forEach(r => {
                                r.style.transition = 'opacity 0.25s, transform 0.25s';
                                r.style.opacity = '0';
                                r.style.transform = 'scale(0.95)';
                                setTimeout(() => r.remove(), 250);
                            });
                            setTimeout(() => {
                                const remainingDesktop = document.querySelectorAll('tr[id^="cart-row-"]').length;
                                const remainingMobile = document.querySelectorAll('div[id^="cart-row-mobile-"]').length;
                                if (data.isEmpty || (remainingDesktop === 0 && remainingMobile === 0)) {
                                    window.location.reload();
                                }
                            }, 280);
                        }
                        const subtotal = document.getElementById('cart-summary-subtotal');
                        if (subtotal && data.cartTotal) {
                            subtotal.textContent = data.cartTotal;
                        }
                        const total = document.getElementById('cart-summary-total');
                        if (total && data.cartTotal) {
                            total.textContent = data.cartTotal;
                        }

                        // Refresh mini-cart content
                        refreshMiniCart();
                        
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Pièce retirée du panier',
                            showConfirmButton: false,
                            timer: 2000,
                            background: '#1C1713',
                            color: '#FBF9F5'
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
                        const existingFooter = cartOffcanvas.querySelector('#miniCartFooter, .solina-minicart-footer, .border-top.p-4.bg-white');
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

        // Mobile category dropdown toggle
        function initMobileCategoryToggle() {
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
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initMobileCategoryToggle);
        } else {
            initMobileCategoryToggle();
        }

        // ===== Client Search History Store =====
        // Guests: saved in the browser (localStorage).
        // Logged-in clients: saved in the database (synced across devices);
        // searches made as a guest are merged into the account after login.
        window.SearchHistory = (function() {
            const ENABLED = @json($searchHistoryEnabled);
            const MAX = 10;
            const USER_ID = @json(auth()->id());
            const GUEST_KEY = 'shop_search_history_guest';
            const KEY = USER_ID ? ('shop_search_history_u' + USER_ID) : GUEST_KEY;
            const API = {
                base: @json(route('search-history.index', [], false)),
                sync: @json(route('search-history.sync', [], false)),
                item: @json(route('search-history.destroy', [], false)),
            };
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const listeners = [];

            function read(key) {
                if (!ENABLED) return [];
                try {
                    const data = JSON.parse(localStorage.getItem(key || KEY) || '[]');
                    return Array.isArray(data) ? data.filter(i => i && typeof i.q === 'string') : [];
                } catch (e) { return []; }
            }
            function write(items) {
                if (!ENABLED) return;
                try { localStorage.setItem(KEY, JSON.stringify(items.slice(0, MAX))); } catch (e) {}
                listeners.forEach(fn => { try { fn(all()); } catch (e) {} });
            }
            function clean(q) {
                return String(q || '').replace(/\s+/g, ' ').trim().slice(0, 150);
            }
            function all() { return ENABLED ? read().slice(0, MAX) : []; }

            function api(method, url, body) {
                if (!ENABLED || !USER_ID) return Promise.resolve(null);
                return fetch(url, {
                    method,
                    credentials: 'same-origin',
                    keepalive: method !== 'GET', // survive page navigation (e.g. clicking a result)
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: body ? JSON.stringify(body) : undefined
                })
                .then(r => r.ok ? r.json() : null)
                .then(data => {
                    if (data && Array.isArray(data.items)) write(data.items);
                    return data;
                })
                .catch(() => null);
            }

            // localOnly = true when the server already recorded it (shop page load)
            function add(q, localOnly) {
                if (!ENABLED) return;
                q = clean(q);
                if (q.length < 2) return;
                const key = q.toLowerCase();
                const items = read().filter(i => i.q.toLowerCase() !== key);
                items.unshift({ q, t: Date.now() });
                write(items);
                if (!localOnly) api('POST', API.base, { q });
            }
            function remove(q) {
                if (!ENABLED) return;
                const key = clean(q).toLowerCase();
                write(read().filter(i => i.q.toLowerCase() !== key));
                api('DELETE', API.item, { q });
            }
            function clear() {
                if (!ENABLED) return;
                write([]);
                api('DELETE', API.base);
            }
            function onChange(fn) { listeners.push(fn); }

            // Initial sync with the account
            function init() {
                if (!ENABLED || !USER_ID) return;
                const guestItems = read(GUEST_KEY);
                if (guestItems.length) {
                    api('POST', API.sync, { items: guestItems.slice(0, 30) }).then(res => {
                        if (res) { try { localStorage.removeItem(GUEST_KEY); } catch (e) {} }
                    });
                } else {
                    api('GET', API.base);
                }
            }

            return { all, add, remove, clear, onChange, init, isLoggedIn: !!USER_ID, isEnabled: ENABLED };
        })();

        // Renders the history list into a container; returns true if it has items
        function renderSearchHistory(block, list) {
            if (!block || !list) return false;
            const clearBtn = block.querySelector('[data-history-clear]');
            const items = window.SearchHistory.all();
            if (!items.length) {
                if (clearBtn) clearBtn.classList.add('d-none');
                list.innerHTML = `
                    <li class="search-history-empty text-muted small py-1.5 px-2 d-flex align-items-center gap-2 fst-italic" style="list-style: none;">
                        <i class="fas fa-history text-muted opacity-50" style="font-size: 11px;"></i>
                        <span>{{ __('Aucune recherche récente') }}</span>
                    </li>
                `;
                block.classList.remove('d-none');
                return true;
            }
            if (clearBtn) clearBtn.classList.remove('d-none');
            const esc = s => String(s).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
            list.innerHTML = items.map(i => `
                <li class="search-history-item">
                    <button type="button" class="search-history-use" data-history-use="${esc(i.q)}">
                        <i class="fas fa-history"></i><span>${esc(i.q)}</span>
                    </button>
                    <button type="button" class="search-history-remove" data-history-remove="${esc(i.q)}" aria-label="{{ __('Remove from history') }}" title="{{ __('Remove from history') }}">
                        <i class="fas fa-times"></i>
                    </button>
                </li>
            `).join('');
            block.classList.remove('d-none');
            return true;
        }

        // Record the search when the client lands on the shop with ?q=
        (function recordShopPageSearch() {
            try {
                const url = new URL(window.location.href);
                const shopPath = new URL(@json(route('shop.index')), window.location.origin).pathname;
                const q = url.searchParams.get('q');
                const page = parseInt(url.searchParams.get('page') || '1', 10);
                if (q && url.pathname === shopPath && page <= 1) {
                    // Logged-in: the server already saved it in ShopController@index
                    window.SearchHistory.add(q, window.SearchHistory.isLoggedIn);
                }
            } catch (e) {}
            window.SearchHistory.init();
        })();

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

            const historyBlock = document.getElementById('headerSearchHistory');
            const historyList = document.getElementById('headerSearchHistoryList');
            const refreshHistory = () => renderSearchHistory(historyBlock, historyList);
            refreshHistory();
            window.SearchHistory.onChange(refreshHistory);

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
                const escaped = escapeHtml(text);
                const expanded = query.replace(/(\d)([a-zA-Z])/g, '$1 $2').replace(/([a-zA-Z]+)(\d+)/g, '$1 $2');
                let words = (query + ' ' + expanded)
                    .split(/\s+/)
                    .map(w => w.trim().replace(/[.*+?^${}()|[\]\\]/g, '\\$&'))
                    .filter(w => w.length > 0);
                words = Array.from(new Set(words));
                if (words.length === 0) return escaped;
                words.sort((a, b) => b.length - a.length);
                const regex = new RegExp('(' + words.join('|') + ')', 'gi');
                return escaped.replace(regex, '<mark class="search-highlight">$1</mark>');
            }

            function openDropdown() {
                dropdown.classList.remove('d-none');
                document.body.classList.add('header-search-open');
            }

            function closeDropdown() {
                dropdown.classList.add('d-none');
                document.body.classList.remove('header-search-open');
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
                    tagsBox.classList.remove('d-none');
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
                        const currentPrice = p.is_sale ? p.sale_price : p.price;
                        const stockHtml = p.in_stock 
                            ? `<span class="search-result-stock">{{ __('In stock') }}</span>`
                            : `<span class="search-result-stock out">{{ __('Out of stock') }}</span>`;

                        const oldPriceHtml = p.is_sale 
                            ? `<span class="search-result-price-old">${escapeHtml(p.price)}</span>`
                            : '';

                        const priceHtml = `
                            <div class="search-result-price-wrap">
                                <div class="search-result-price-main-line">
                                    <span class="search-result-price">${escapeHtml(currentPrice)}</span>
                                    ${stockHtml}
                                </div>
                                ${oldPriceHtml}
                            </div>
                        `;

                        const skuBadge = p.sku 
                            ? `<span class="badge bg-light text-muted border font-monospace ms-1" style="font-size: 0.65rem; padding: 1px 5px; font-weight: normal;">SKU: ${highlightText(p.sku, query)}</span>` 
                            : '';

                        html += `
                            <a href="${p.url}" class="search-result-item" data-index="${idx}">
                                <img src="${p.image}" alt="${escapeHtml(p.name)}" width="44" height="44" class="search-result-thumb" loading="lazy">
                                <div class="search-result-info">
                                    <div class="search-result-cat d-flex align-items-center justify-content-between">
                                        <span>${escapeHtml(p.category)}</span>
                                        ${skuBadge}
                                    </div>
                                    <div class="search-result-name">${highlightText(p.name, query)}</div>
                                    <div class="search-result-meta">
                                        ${priceHtml}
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

            function showDropdownContent() {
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
            }

            // Focus event
            input.addEventListener('focus', showDropdownContent);

            // Click event (reopens if closed while preserving input state)
            input.addEventListener('click', function() {
                if (dropdown.classList.contains('d-none')) {
                    showDropdownContent();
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
                // --- Recent searches (history) actions ---
                const useBtn = e.target.closest('[data-history-use]');
                const removeBtn = e.target.closest('[data-history-remove]');
                const clearAllBtn = e.target.closest('[data-history-clear]');
                if (useBtn || removeBtn || clearAllBtn) {
                    e.preventDefault();
                    e.stopPropagation(); // keep dropdown open (re-render detaches the clicked node)
                    if (useBtn) {
                        const term = useBtn.getAttribute('data-history-use');
                        input.value = term;
                        updateClearButton();
                        input.focus();
                        fetchLiveSearch(term);
                    } else if (removeBtn) {
                        window.SearchHistory.remove(removeBtn.getAttribute('data-history-remove'));
                        input.focus();
                    } else {
                        window.SearchHistory.clear();
                        input.focus();
                    }
                    return;
                }

                // Clicking a live result: remember what the client searched for
                const resultLink = e.target.closest('.search-result-item, .search-cat-item');
                if (resultLink && input.value.trim()) {
                    window.SearchHistory.add(input.value.trim());
                }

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
                        if (input.value.trim()) window.SearchHistory.add(input.value.trim());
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

            const mHistoryBlock = document.getElementById('proMobileSearchHistory');
            const mHistoryList = document.getElementById('proMobileSearchHistoryList');
            const refreshMobileHistory = () => renderSearchHistory(mHistoryBlock, mHistoryList);
            refreshMobileHistory();
            window.SearchHistory.onChange(refreshMobileHistory);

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
                    suggestionsBox.classList.remove('d-none');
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
                        const currentPrice = p.is_sale ? p.sale_price : p.price;
                        const stockHtml = p.in_stock 
                            ? `<span class="pro-result-stock">{{ __('In stock') }}</span>`
                            : `<span class="pro-result-stock out">{{ __('Out of stock') }}</span>`;

                        const oldPriceHtml = p.is_sale 
                            ? `<span class="pro-result-price-old">${escapeHtml(p.price)}</span>`
                            : '';

                        const priceHtml = `
                            <div class="pro-result-price-wrap">
                                <div class="pro-result-price-main-line">
                                    <span class="pro-result-price">${escapeHtml(currentPrice)}</span>
                                    ${stockHtml}
                                </div>
                                ${oldPriceHtml}
                            </div>
                        `;

                        const skuBadgeMobile = p.sku 
                            ? `<span class="badge bg-light text-muted border font-monospace ms-1" style="font-size: 0.65rem; padding: 1px 5px; font-weight: normal;">SKU: ${highlightText(p.sku, query)}</span>` 
                            : '';

                        html += `
                            <a href="${p.url}" class="pro-result-card">
                                <img src="${p.image}" alt="${escapeHtml(p.name)}" width="62" height="62" class="pro-result-thumb" loading="lazy">
                                <div class="pro-result-info">
                                    <div class="d-flex align-items-center justify-content-between mb-0.5">
                                        <span class="pro-result-cat">${escapeHtml(p.category)}</span>
                                        ${skuBadgeMobile}
                                    </div>
                                    <div class="pro-result-title">${highlightText(p.name, query)}</div>
                                    <div class="pro-result-price-row">
                                        ${priceHtml}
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

            // Click on input: if empty or closed, ensure suggestions are shown
            input.addEventListener('click', function() {
                if (input.value.trim().length === 0) {
                    showSuggestions();
                }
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
                // --- Recent searches (history) actions ---
                const useBtn = e.target.closest('[data-history-use]');
                const removeBtn = e.target.closest('[data-history-remove]');
                const clearAllBtn = e.target.closest('[data-history-clear]');
                if (useBtn || removeBtn || clearAllBtn) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (useBtn) {
                        const q = useBtn.getAttribute('data-history-use');
                        input.value = q;
                        updateClear();
                        fetchMobileSearch(q);
                    } else if (removeBtn) {
                        window.SearchHistory.remove(removeBtn.getAttribute('data-history-remove'));
                    } else {
                        window.SearchHistory.clear();
                    }
                    return;
                }

                // Clicking a live result: remember what the client searched for
                const resultLink = e.target.closest('.pro-result-card, .pro-cat-match-card');
                if (resultLink && input.value.trim()) {
                    window.SearchHistory.add(input.value.trim());
                }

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

        // ── Calm motion: card reveal, cart bump, hero lens follows the pointer ──
        function initCameralikMotion() {
            var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // Cart button pulses whenever the count changes
            var count = document.getElementById('header-cart-count');
            var cartBtn = document.querySelector('.clk-hdr-cart');
            if (count && cartBtn && 'MutationObserver' in window) {
                var last = count.textContent;
                new MutationObserver(function () {
                    if (count.textContent === last) return;
                    last = count.textContent;
                    cartBtn.classList.remove('is-bumped');
                    void cartBtn.offsetWidth;
                    cartBtn.classList.add('is-bumped');
                }).observe(count, { childList: true, characterData: true, subtree: true });
            }

            if (reduce) return;

            // Hero lens drifts gently toward the pointer
            var art = document.querySelector('.clk-hero-art');
            if (art && window.matchMedia('(hover: hover)').matches) {
                art.addEventListener('pointermove', function (e) {
                    var r = art.getBoundingClientRect();
                    art.style.setProperty('--lx', ((e.clientX - r.left) / r.width - .5) * 18 + 'px');
                    art.style.setProperty('--ly', ((e.clientY - r.top) / r.height - .5) * 18 + 'px');
                });
                art.addEventListener('pointerleave', function () { art.style.setProperty('--lx', '0px'); art.style.setProperty('--ly', '0px'); });
            }
        }

        // "Tous les rayons" mega menu: click, hover (mouse only), keyboard, outside click
        function initCameralikMega() {
            var wrap = document.getElementById('clkMega');
            var btn = document.getElementById('clkMegaBtn');
            var panel = document.getElementById('clkMegaPanel');
            if (!wrap || !btn || !panel) return;
            var items = function () { return Array.prototype.slice.call(panel.querySelectorAll('a')); };
            var hoverTimer = null;
            var isOpen = function () { return btn.getAttribute('aria-expanded') === 'true'; };
            function open(focusFirst) {
                clearTimeout(hoverTimer);
                panel.hidden = false;
                btn.setAttribute('aria-expanded', 'true');
                wrap.classList.add('is-open');
                if (focusFirst) { var f = items()[0]; if (f) f.focus(); }
            }
            function close(returnFocus) {
                clearTimeout(hoverTimer);
                panel.hidden = true;
                btn.setAttribute('aria-expanded', 'false');
                wrap.classList.remove('is-open');
                if (returnFocus) btn.focus();
            }
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                // a click right after hover-open keeps it open instead of toggling it shut
                if (isOpen() && wrap.dataset.hoverOpened && Date.now() - wrap.dataset.hoverOpened < 600) return;
                isOpen() ? close(false) : open(false);
            });
            btn.addEventListener('keydown', function (e) {
                if (e.key === 'ArrowDown' || ((e.key === 'Enter' || e.key === ' ') && !isOpen())) { e.preventDefault(); open(true); }
                else if (e.key === 'Escape') close(true);
            });
            panel.addEventListener('keydown', function (e) {
                var list = items(), i = list.indexOf(document.activeElement);
                var cols = window.getComputedStyle(panel.querySelector('.clk-mega-grid')).gridTemplateColumns.split(' ').length || 1;
                if (e.key === 'Escape') { e.preventDefault(); close(true); }
                else if (e.key === 'ArrowRight') { e.preventDefault(); (list[i + 1] || list[0]).focus(); }
                else if (e.key === 'ArrowLeft') { e.preventDefault(); (list[i - 1] || list[list.length - 1]).focus(); }
                else if (e.key === 'ArrowDown') { e.preventDefault(); (list[i + cols] || list[list.length - 1]).focus(); }
                else if (e.key === 'ArrowUp') { e.preventDefault(); if (i - cols < 0) btn.focus(); else list[i - cols].focus(); }
                else if (e.key === 'Home') { e.preventDefault(); list[0].focus(); }
                else if (e.key === 'End') { e.preventDefault(); list[list.length - 1].focus(); }
            });
            wrap.addEventListener('focusout', function (e) {
                if (!wrap.contains(e.relatedTarget)) close(false);
            });
            document.addEventListener('click', function (e) { if (isOpen() && !wrap.contains(e.target)) close(false); });
            if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
                wrap.addEventListener('mouseenter', function () {
                    clearTimeout(hoverTimer);
                    hoverTimer = setTimeout(function () { if (!isOpen()) { wrap.dataset.hoverOpened = Date.now(); open(false); } }, 120);
                });
                wrap.addEventListener('mouseleave', function () {
                    clearTimeout(hoverTimer);
                    hoverTimer = setTimeout(function () { close(false); }, 220);
                });
            }
            window.addEventListener('resize', function () { if (window.innerWidth < 992 && isOpen()) close(false); });
        }

        // Header search: Solina Gallery live autocomplete + "/" shortcut + keyboard navigation
        function initCameralikSearch() {
            var wrap = document.getElementById('solinaSearchWrap');
            var toggle = document.getElementById('solinaSearchToggle');
            var form = document.getElementById('clkSearchPanel');
            var input = document.getElementById('headerSearchInput');
            var clearBtn = document.getElementById('solinaSearchClear');
            var suggestBox = document.getElementById('clkSearchSuggest');
            var tagsBox = document.getElementById('clkSearchTags');
            var liveBox = document.getElementById('clkSearchLiveResults');
            var liveFooter = document.getElementById('clkSearchLiveFooter');
            var liveCount = document.getElementById('clkSearchLiveCount');
            if (!form || !input) return;

            var timer = null;
            var abortCtrl = null;
            var cache = new Map();
            var activeIdx = -1;
            var fallbackImg = '{{ asset("images/solina/hero-editorial.jpg") }}';

            function esc(str) {
                return String(str || '').replace(/[&<>"']/g, function (m) {
                    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
                });
            }

            function showDiscovery() {
                activeIdx = -1;
                if (liveBox) { liveBox.innerHTML = ''; liveBox.classList.add('d-none'); }
                if (liveFooter) liveFooter.classList.add('d-none');
                if (tagsBox) tagsBox.classList.remove('d-none');
            }

            function updateKeyboardHighlight(items) {
                items.forEach(function (el, idx) {
                    el.classList.toggle('is-focused', idx === activeIdx);
                });
                if (activeIdx >= 0 && items[activeIdx]) {
                    items[activeIdx].scrollIntoView({ block: 'nearest' });
                }
            }

            window.solinaSetSearchOpen = function (open) {
                if (!wrap) return;
                wrap.classList.toggle('is-open', !!open);
                if (toggle) {
                    toggle.classList.toggle('is-active', !!open);
                    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                }
                if (open) {
                    form.classList.add('is-open');
                    if (input.value.trim().length === 0) {
                        showDiscovery();
                    }
                    setTimeout(function () { input.focus(); }, 60);
                } else {
                    form.classList.remove('is-open');
                    form.classList.remove('is-loading');
                    activeIdx = -1;
                }
            };

            function renderLive(data, q) {
                if (!liveBox) return;
                activeIdx = -1;
                var items = Array.isArray(data && data.products) ? data.products : [];
                var cats = Array.isArray(data && data.categories) ? data.categories : [];
                if (tagsBox) tagsBox.classList.add('d-none');
                liveBox.classList.remove('d-none');

                var html = '';
                if (cats.length > 0) {
                    html += '<div class="solina-live-cats">';
                    html += cats.map(function (c) {
                        return '<a href="' + esc(c.url) + '" class="solina-search-cat-pill">'
                            + '<span>' + esc(c.name) + '</span>'
                            + '<small>' + esc(c.count) + '</small>'
                            + '</a>';
                    }).join('');
                    html += '</div>';
                }

                if (items.length === 0) {
                    var popular = Array.isArray(data && data.popular) ? data.popular : [];
                    html += '<div class="solina-live-empty">'
                        + '<p>{{ __("Aucune pièce trouvée pour") }} « <strong>' + esc(q) + '</strong> »</p>';
                    if (popular.length > 0) {
                        html += '<div class="solina-search-chips justify-content-center">';
                        html += popular.slice(0, 5).map(function (tag) {
                            return '<button type="button" class="solina-search-chip" data-solina-query="' + esc(tag) + '">' + esc(tag) + '</button>';
                        }).join('');
                        html += '</div>';
                    }
                    html += '</div>';
                    liveBox.innerHTML = html;
                    if (liveFooter) liveFooter.classList.add('d-none');
                } else {
                    html += items.map(function (p) {
                        var price = p.sale_price || p.price || '';
                        return '<a href="' + esc(p.url) + '" class="solina-live-item clk-live-item">'
                            + '<span class="solina-live-thumb">'
                            + '<img src="' + esc(p.image || fallbackImg) + '" alt="" width="50" height="50" loading="lazy" onerror="this.onerror=null;this.src=\'' + esc(fallbackImg) + '\';">'
                            + '</span>'
                            + '<div class="solina-live-meta">'
                            + '<span class="solina-live-cat">' + esc(p.category) + '</span>'
                            + '<strong class="solina-live-name">' + esc(p.name) + '</strong>'
                            + '</div>'
                            + '<div class="solina-live-right">'
                            + '<span class="solina-live-price">' + esc(price) + '</span>'
                            + '</div>'
                            + '</a>';
                    }).join('');
                    liveBox.innerHTML = html;
                    if (liveFooter) {
                        liveFooter.href = (data && data.all_url) || ('{{ route("shop.index", [], false) }}?q=' + encodeURIComponent(q));
                        if (liveCount) liveCount.textContent = (data && data.count) || items.length;
                        liveFooter.classList.remove('d-none');
                    }
                }
                form.classList.add('is-open');
            }

            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    input.value = '';
                    clearBtn.classList.add('d-none');
                    form.classList.remove('has-text');
                    form.classList.remove('is-loading');
                    if (abortCtrl) abortCtrl.abort();
                    if (timer) clearTimeout(timer);
                    showDiscovery();
                    form.classList.add('is-open');
                    input.focus();
                });
            }

            if (suggestBox) {
                suggestBox.addEventListener('click', function (e) {
                    var chip = e.target.closest('[data-solina-query]');
                    if (!chip) return;
                    e.preventDefault();
                    var q = chip.getAttribute('data-solina-query') || '';
                    input.value = q;
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.focus();
                });
            }

            input.addEventListener('focus', function () {
                form.classList.add('is-open');
                if (input.value.trim().length === 0) {
                    showDiscovery();
                }
            });

            document.addEventListener('click', function (e) {
                var inWrap = wrap ? wrap.contains(e.target) : form.contains(e.target);
                var inToggle = toggle && toggle.contains(e.target);
                if (!inWrap && !inToggle) {
                    if (wrap && wrap.classList.contains('is-open')) {
                        window.solinaSetSearchOpen(false);
                    } else {
                        form.classList.remove('is-open');
                    }
                }
            });

            input.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    window.solinaSetSearchOpen(false);
                    input.blur();
                    return;
                }
                if (liveBox && !liveBox.classList.contains('d-none')) {
                    var items = Array.prototype.slice.call(liveBox.querySelectorAll('.solina-live-item'));
                    if (items.length > 0 && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
                        e.preventDefault();
                        if (e.key === 'ArrowDown') {
                            activeIdx = (activeIdx + 1) % items.length;
                        } else {
                            activeIdx = activeIdx <= 0 ? items.length - 1 : activeIdx - 1;
                        }
                        updateKeyboardHighlight(items);
                        return;
                    }
                    if (e.key === 'Enter' && activeIdx >= 0 && items[activeIdx]) {
                        e.preventDefault();
                        window.location.href = items[activeIdx].href;
                    }
                }
            });

            input.addEventListener('input', function () {
                var q = input.value.trim();
                form.classList.toggle('has-text', q.length > 0);
                if (clearBtn) clearBtn.classList.toggle('d-none', q.length === 0);
                if (timer) clearTimeout(timer);
                if (q.length === 0) {
                    if (abortCtrl) abortCtrl.abort();
                    form.classList.remove('is-loading');
                    showDiscovery();
                    form.classList.add('is-open');
                    return;
                }
                timer = setTimeout(function () {
                    if (cache.has(q)) {
                        form.classList.remove('is-loading');
                        renderLive(cache.get(q), q);
                        return;
                    }
                    if (abortCtrl) abortCtrl.abort();
                    abortCtrl = new AbortController();
                    form.classList.add('is-loading');
                    fetch('{{ route("shop.search.live", [], false) }}?q=' + encodeURIComponent(q), {
                        signal: abortCtrl.signal,
                        headers: { 'Accept': 'application/json' }
                    })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        form.classList.remove('is-loading');
                        cache.set(q, data);
                        renderLive(data, q);
                    })
                    .catch(function (err) {
                        if (err && err.name !== 'AbortError') {
                            form.classList.remove('is-loading');
                            console.error(err);
                        }
                    });
                }, 180);
            });

            form.addEventListener('submit', function (e) {
                if (!input.value.trim()) { e.preventDefault(); input.focus(); }
            });

            document.addEventListener('keydown', function (e) {
                var t = e.target;
                var typing = t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable);
                if (e.key === '/' && !typing && !e.metaKey && !e.ctrlKey) {
                    e.preventDefault();
                    window.solinaSetSearchOpen(true);
                }
            });

            // Rayon rail: vertical wheel scrolls it sideways, fades show there is more
            var rail = document.getElementById('clkRailScroll');
            if (rail) {
                var syncFade = function () {
                    var max = rail.scrollWidth - rail.clientWidth;
                    rail.classList.toggle('fade-start', rail.scrollLeft > 4);
                    rail.classList.toggle('fade-end', rail.scrollLeft < max - 4);
                };
                rail.addEventListener('wheel', function (e) {
                    if (Math.abs(e.deltaY) > Math.abs(e.deltaX) && rail.scrollWidth > rail.clientWidth) {
                        var before = rail.scrollLeft;
                        rail.scrollLeft += e.deltaY;
                        if (rail.scrollLeft !== before) e.preventDefault();
                    }
                }, { passive: false });
                rail.addEventListener('scroll', syncFade, { passive: true });
                window.addEventListener('resize', syncFade);
                syncFade();
            }

            // Keep the active rayon in view on small screens
            var activeRail = document.querySelector('.clk-hdr-rail-scroll .clk-rail-link.active');
            if (activeRail && activeRail.scrollIntoView && window.innerWidth < 992) {
                activeRail.parentElement.scrollLeft = activeRail.offsetLeft - 16;
            }
        }

        // ── Scroll motion: sections develop into view ──
        function initCameralikScroll() {
            var root = document.documentElement;
            var SEL = '.clk-section-head, .clk-hero h1, .clk-hero p, .clk-hero .clk-cta, .clk-hero-art, .clk-strip, .clk-cat, .clk-product, .clk-feature, .clk-banner, .clk-setup, .clk-rail-head, .clk-stat, .clk-cammenu, .clk-cammenu-row, .clk-uses, .clk-footer-top > *, .pdp-section-card, .clk-faq details, .clk-panel, .clk-card';

            if (root.classList.contains('clk-motion')) {
                var io = new IntersectionObserver(function (entries) {
                    entries.forEach(function (en) {
                        if (!en.isIntersecting) return;
                        en.target.classList.add('is-in');
                        io.unobserve(en.target);
                    });
                }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });

                var tag = function (scope) {
                    var nodes = scope.querySelectorAll ? scope.querySelectorAll(SEL) : [];
                    var groups = new Map();
                    Array.prototype.forEach.call(nodes, function (el) {
                        if (el.classList.contains('clk-rv')) return;
                        if (el.closest('.offcanvas, .modal, #clkLoader, header')) return;
                        var p = el.parentElement && el.parentElement.closest('.row, .clk-cammenu-list, .clk-features, .clk-stats, .clk-footer-top, .clk-faq') || el.parentElement;
                        var n = groups.get(p) || 0;
                        groups.set(p, n + 1);
                        el.style.setProperty('--rv-delay', Math.min(n, 7) * 70 + 'ms');
                        el.classList.add('clk-rv');
                        io.observe(el);
                    });
                };
                tag(document);
                // Products that arrive later (shop filters, pagination) develop too
                new MutationObserver(function (muts) {
                    muts.forEach(function (m) {
                        Array.prototype.forEach.call(m.addedNodes, function (node) { if (node.nodeType === 1) tag(node.parentElement || node); });
                    });
                }).observe(document.body, { childList: true, subtree: true });
                // Safety net: nothing stays hidden if the observer never fires
                setTimeout(function () {
                    document.querySelectorAll('.clk-rv:not(.is-in)').forEach(function (el) {
                        var r = el.getBoundingClientRect();
                        if (r.top < innerHeight && r.bottom > 0) el.classList.add('is-in');
                    });
                }, 2500);
            }

        }

        // ── Logo loader: focus, shutter, then the page ──
        (function () {
            var loader = document.getElementById('clkLoader');
            if (!loader) return;
            if (document.documentElement.classList.contains('clk-noload')) { loader.remove(); return; }
            var started = Date.now();
            var done = false;
            var finish = function () {
                if (done) return;
                done = true;
                var wait = Math.max(0, 1100 - (Date.now() - started));
                setTimeout(function () {
                    loader.classList.add('is-done');
                    setTimeout(function () { loader.remove(); }, 700);
                }, wait);
            };
            if (document.readyState === 'complete') finish();
            else window.addEventListener('load', finish);
            setTimeout(finish, 3000); // never hold the page longer than this
        })();

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                initCameralikScroll();
                initNavbarLiveSearch();
                initProMobileSearch();
                initCameralikSearch();
                initCameralikMega();
                initCameralikMotion();
                
                // Navbar scroll state
                const clkNav = document.getElementById('clkNavbar');
                if (clkNav) {
                    window.addEventListener('scroll', function() {
                        if (window.scrollY > 20) {
                            clkNav.classList.add('is-scrolled');
                        } else {
                            clkNav.classList.remove('is-scrolled');
                        }
                    }, { passive: true });
                }
            });
        } else {
            initNavbarLiveSearch();
            initProMobileSearch();
            initCameralikSearch();
            initCameralikMega();
            initCameralikMotion();
            initCameralikScroll();
        }
    </script>
    <script>
        (function() {
            const toggle = document.getElementById('solinaSearchToggle');
            const wrap = document.getElementById('solinaSearchWrap');
            if (toggle && wrap) {
                toggle.addEventListener('click', function() {
                    const shouldOpen = !wrap.classList.contains('is-open');
                    if (typeof window.solinaSetSearchOpen === 'function') {
                        window.solinaSetSearchOpen(shouldOpen);
                    } else {
                        wrap.classList.toggle('is-open', shouldOpen);
                        toggle.classList.toggle('is-active', shouldOpen);
                        toggle.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
                    }
                });
            }
            // Close navigation sidebar smoothly when clicking same-page hash links (e.g., #collections)
            const navDrawer = document.getElementById('mobileNavDrawer');
            if (navDrawer) {
                navDrawer.querySelectorAll('a[href*="#"]').forEach(function(link) {
                    link.addEventListener('click', function() {
                        try {
                            const targetUrl = new URL(link.href, window.location.origin);
                            if (targetUrl.pathname === window.location.pathname && targetUrl.hash && typeof bootstrap !== 'undefined' && bootstrap.Offcanvas) {
                                const inst = bootstrap.Offcanvas.getInstance(navDrawer);
                                if (inst) inst.hide();
                            }
                        } catch (e) {}
                    });
                });
            }
        })();
    </script>
    @stack('scripts')

    <!-- Custom Body End Codes -->
    @if(isset($bodyEndCodes))
    @foreach($bodyEndCodes as $code)
        @if($code->type == 'css')
            <style>{!! $code->content !!}</style>
        @elseif($code->type == 'js')
            <script>{!! $code->content !!}</script>
        @else
            {!! $code->content !!}
        @endif
    @endforeach
    @endif
</body>
</html>
