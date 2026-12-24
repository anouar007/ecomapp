@extends('layouts.frontend')

@push('theme_styles')
<link rel="stylesheet" href="{{ asset('css/solina-product.css') }}?v={{ filemtime(public_path('css/solina-product.css')) }}">
@endpush

@push('styles')
<style>
    /* Guarantee strong & bold tags render with crisp, clear bold weight */
    .pdp-description b,
    .pdp-description strong,
    .pdp-enrich-body b,
    .pdp-enrich-body strong,
    .entry-content b,
    .entry-content strong {
        font-weight: 700 !important;
        color: #101010;
    }

    /* Disable zoom on product image */
    .pdp-main-image-wrap {
        cursor: default !important;
    }
    .pdp-main-image-wrap:hover .pdp-main-image {
        transform: none !important;
    }

    /* Pixel-perfect alignment for Row 1 (Qty + AddToCart) & Row 2 (Partager + Acheter) */
    .pdp-qty-wrap,
    .pdp-share-btn {
        flex: 0 0 124px !important;
        width: 124px !important;
        min-width: 124px !important;
        max-width: 124px !important;
        height: 48px !important;
        box-sizing: border-box !important;
        border-radius: 8px !important;
    }

    .pdp-commander-wrap {
        display: flex !important;
        flex-direction: row !important;
        flex-nowrap: nowrap !important;
        align-items: stretch !important;
        gap: 12px !important;
        width: 100% !important;
        margin-top: 10px !important;
    }

    .pdp-commander-btn {
        flex: 1 1 auto !important;
        width: auto !important;
        min-width: 0 !important;
        height: 48px !important;
        border-radius: 8px !important;
    }

    .pdp-share-btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 8px !important;
        background: #ffffff !important;
        color: #101010 !important;
        border: 1.5px solid #101010 !important;
        border-radius: 8px !important;
        font-size: 0.9rem !important;
        font-family: var(--font-heading, "Roboto", sans-serif) !important;
        font-weight: 600 !important;
        cursor: pointer !important;
        text-decoration: none !important;
        user-select: none !important;
        white-space: nowrap !important;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
        box-shadow: none !important;
        padding: 0 10px !important;
    }

    .pdp-share-btn i {
        font-size: 0.88rem !important;
        color: #101010 !important;
        transition: color 0.2s ease, transform 0.2s ease !important;
    }

    .pdp-share-btn:hover {
        background: #fafaf9 !important;
        border-color: #011962 !important;
        color: #011962 !important;
        transform: translateY(-2px) !important;
        box-shadow: 0 4px 12px rgba(16, 16, 16, 0.08) !important;
    }

    .pdp-share-btn:hover i {
        color: #011962 !important;
        transform: rotate(-15deg);
    }

    .pdp-share-btn:active {
        transform: translateY(0) !important;
    }

    .pdp-share-btn.is-copied {
        background: #f0fdf4 !important;
        border-color: #16a34a !important;
        color: #15803d !important;
        transform: none !important;
    }

    .pdp-share-btn.is-copied i {
        color: #16a34a !important;
        transform: none !important;
    }

    @keyframes pdpShake {
        0%, 100% { transform: translateX(0); }
        20%, 60% { transform: translateX(-6px); }
        40%, 80% { transform: translateX(6px); }
    }

    .pdp-variants-wrapper {
        transition: all 0.25s ease;
    }

    .pdp-variants-wrapper.pdp-attention {
        animation: pdpShake 0.45s ease-in-out;
        border: 1.5px solid #ea5f12 !important;
        border-radius: 12px;
        padding: 10px 12px;
        background: #fff5f5;
        box-shadow: 0 0 0 3px rgba(234, 95, 18, 0.15);
    }

    .pdp-variant-pill.is-out-of-stock,
    .pdp-variant-pill:disabled {
        opacity: 0.70 !important;
        background: #f2f2ef !important;
        border: 1px solid #dcdcd8 !important;
        color: #9b9b9b !important;
        cursor: not-allowed !important;
        pointer-events: none !important;
        box-shadow: none !important;
        transform: none !important;
    }

    .pdp-enrich-lead {
        background: linear-gradient(135deg, #0031c845, #00196900) !important;
        border: 0 solid black !important;
        border-left: 4px solid #03154d !important;
        border-radius: 14px !important;
        padding: 18px 22px !important;
        margin-bottom: 24px !important;
        box-shadow: 0 4px 14px rgba(2, 25, 98, 0.12) !important;
        color: #020202 !important;
    }

    .pdp-enrich-lead p {
        margin-bottom: 0 !important;
        font-size: 1.02rem !important;
        line-height: 1.75 !important;
        color: #000000 !important;
        font-weight: 450 !important;
    }

    .pdp-enrich-lead strong,
    .pdp-enrich-lead b,
    .pdp-enrich-lead span {
        color: #ffffff !important;
    }

    .pdp-enrich-lead a {
        color: #93c5fd !important;
    }

    @media (max-width: 575px) {
        .pdp-commander-wrap {
            gap: 8px !important;
            margin-top: 8px !important;
        }

        .pdp-qty-wrap,
        .pdp-share-btn {
            flex: 0 0 106px !important;
            width: 106px !important;
            min-width: 106px !important;
            max-width: 106px !important;
            height: 44px !important;
        }

        .pdp-share-btn {
            font-size: 0.8rem !important;
            gap: 5px !important;
            padding: 0 6px !important;
        }

        .pdp-share-btn i {
            font-size: 0.76rem !important;
        }

        .pdp-commander-btn {
            height: 44px !important;
            font-size: 0.88rem !important;
            padding: 0 14px !important;
        }
    }

    /* ── Product Page Dual Slider Rows (Scaled Down Proportional Cards) ── */
    .pdp-slider-section {
        background: #ffffff;
        border: 1px solid #edf2f7;
        border-radius: 14px !important;
        padding: 12px 12px 10px 12px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
        margin-top: 14px;
        position: relative;
    }
    .btn-slider-nav {
        width: 32px;
        height: 32px;
        border-radius: 50% !important;
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
        background: #101010 !important;
        color: #ffffff !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.72rem;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        box-shadow: 0 4px 14px rgba(16, 16, 16, 0.15) !important;
        cursor: pointer;
        padding: 0;
    }
    .btn-slider-nav:hover:not(.swiper-button-disabled) {
        background: #8D6C3A !important;
        color: #ffffff !important;
        border-color: #8D6C3A !important;
        box-shadow: 0 6px 18px rgba(141, 108, 58, 0.3) !important;
        transform: translateY(-1px) scale(1.05);
    }
    .btn-slider-nav:active:not(.swiper-button-disabled) {
        transform: translateY(0) scale(1);
    }
    .btn-slider-nav.swiper-button-disabled {
        background: #e8e8e8 !important;
        color: #9b9b9b !important;
        border-color: transparent !important;
        opacity: 0.35 !important;
        box-shadow: none !important;
        cursor: not-allowed !important;
        pointer-events: none !important;
    }
    .pdp-products-swiper {
        overflow: hidden;
        width: 100%;
        padding-bottom: 4px;
    }
    .pdp-products-swiper .swiper-wrapper {
        align-items: stretch;
    }
    .pdp-products-swiper .swiper-slide {
        height: auto;
        display: flex;
        flex-direction: column;
    }
    .pdp-products-swiper .swiper-slide .featured-pro-card {
        height: 100% !important;
        width: 100% !important;
        margin-bottom: 0 !important;
    }

    /* ── Proportional Scale-Down of Product Cards inside PDP Sliders (~10% scaled down) ── */
    .pdp-slider-section .featured-pro-card.selection-card {
        padding: 7px !important;
    }
    .pdp-slider-section .featured-pro-img-box,
    .pdp-slider-section .selection-card .featured-pro-img-box {
        height: 135px !important;
        min-height: 135px !important;
        max-height: 135px !important;
        margin-bottom: 5px !important;
        padding: 3px !important;
    }
    .pdp-slider-section .featured-pro-title,
    .pdp-slider-section .featured-pro-title a {
        font-size: 0.74rem !important;
        line-height: 1.25 !important;
        height: 2.5em !important;
        min-height: 2.5em !important;
        max-height: 2.5em !important;
        margin-bottom: 5px !important;
    }
    .pdp-slider-section .pcard-price {
        height: 34px !important;
        min-height: 34px !important;
        max-height: 34px !important;
    }
    .pdp-slider-section .pcard-price-main-line {
        height: 20px !important;
        min-height: 20px !important;
        max-height: 20px !important;
        gap: 3px !important;
    }
    .pdp-slider-section .pcard-price-current {
        font-size: 0.95rem !important;
        height: 20px !important;
        min-height: 20px !important;
        max-height: 20px !important;
    }
    .pdp-slider-section .pcard-price-old {
        font-size: 0.68rem !important;
        height: 14px !important;
        min-height: 14px !important;
        max-height: 14px !important;
    }
    .pdp-slider-section .featured-pro-btn {
        height: 30px !important;
        min-height: 30px !important;
        max-height: 30px !important;
        font-size: 0.70rem !important;
        padding: 0 6px !important;
    }
    .pdp-slider-section .product-card-tag-badge {
        font-size: 0.62rem !important;
        padding: 2px 5px !important;
    }
    .pdp-slider-section .featured-stock-pill {
        font-size: 0.60rem !important;
        padding: 1px 5px !important;
    }
    .pdp-slider-pagination {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 2px;
        margin-top: 12px;
        min-height: 20px;
    }
    .pdp-slider-pagination .cat-swiper-dot,
    .pdp-slider-pagination .swiper-pagination-bullet {
        width: 9px !important;
        height: 9px !important;
        background: #dcdcd8 !important;
        border-radius: 3px !important;
        display: inline-block;
        cursor: pointer;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        border: none;
        padding: 0;
        margin: 0 3px;
        opacity: 0.85;
    }
    .pdp-slider-pagination .cat-swiper-dot:hover,
    .pdp-slider-pagination .swiper-pagination-bullet:hover {
        background: #9b9b9b !important;
        opacity: 1;
        transform: scale(1.15);
    }
    .pdp-slider-pagination .cat-swiper-dot.cat-swiper-dot-active,
    .pdp-slider-pagination .swiper-pagination-bullet-active {
        width: 9px !important;
        height: 9px !important;
        background: #8D6C3A !important;
        border-radius: 3px !important;
        opacity: 1 !important;
        box-shadow: 0 2px 8px rgba(141, 108, 58, 0.35);
    }

    @media (max-width: 575px) {
        .pdp-slider-section {
            padding: 8px 6px 6px 6px !important;
            border-radius: 12px !important;
            margin-top: 10px;
        }
        .pdp-slider-section .featured-pro-card.selection-card {
            padding: 5px !important;
        }
        .pdp-slider-section .featured-pro-img-box,
        .pdp-slider-section .selection-card .featured-pro-img-box {
            height: 112px !important;
            min-height: 112px !important;
            max-height: 112px !important;
            margin-bottom: 3px !important;
            padding: 2px !important;
        }
        .pdp-slider-section .featured-pro-title,
        .pdp-slider-section .featured-pro-title a {
            font-size: 0.67rem !important;
            line-height: 1.2 !important;
            height: 2.4em !important;
            min-height: 2.4em !important;
            max-height: 2.4em !important;
            margin-bottom: 3px !important;
        }
        .pdp-slider-section .pcard-price {
            height: 30px !important;
            min-height: 30px !important;
            max-height: 30px !important;
        }
        .pdp-slider-section .pcard-price-main-line {
            height: 18px !important;
            min-height: 18px !important;
            max-height: 18px !important;
        }
        .pdp-slider-section .pcard-price-current {
            font-size: 0.85rem !important;
            height: 18px !important;
            min-height: 18px !important;
            max-height: 18px !important;
        }
        .pdp-slider-section .featured-pro-btn {
            height: 27px !important;
            min-height: 27px !important;
            max-height: 27px !important;
            font-size: 0.65rem !important;
            padding: 0 4px !important;
        }
        .btn-slider-nav {
            width: 26px;
            height: 26px;
            font-size: 0.65rem;
        }
    }

    /* ── Product Description Collapsible Section ── */
    .pdp-description-collapsible {
        position: relative;
        overflow: hidden;
        transition: max-height 0.45s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .pdp-description-collapsible.is-collapsed {
        max-height: 580px !important;
    }
    .pdp-description-collapsible.is-collapsed::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 100px;
        background: linear-gradient(to bottom, rgba(255, 255, 255, 0) 0%, rgba(255, 255, 255, 0.95) 75%, #ffffff 100%);
        pointer-events: none;
        z-index: 2;
    }
    .pdp-description-collapsible.is-expanded {
        max-height: 6000px !important;
    }
    .pdp-description-collapsible.is-expanded::after {
        display: none !important;
    }
    .pdp-desc-toggle-wrap {
        border-top: 1px dashed #f2f2ef;
        padding-top: 16px;
        margin-top: 12px;
    }
    .pdp-desc-toggle-btn {
        font-size: 0.88rem !important;
        font-weight: 700 !important;
        padding: 10px 28px !important;
        border-radius: 50px !important;
        border: none !important;
        background: linear-gradient(45deg, #e50027, #92000e) !important;
        color: #ffffff !important;
        box-shadow: 0 4px 14px rgba(229, 0, 39, 0.25) !important;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none !important;
    }
    .pdp-desc-toggle-btn:hover {
        background: linear-gradient(45deg, #1C1713, #1C1713) !important;
        color: #ffffff !important;
        border: none !important;
        transform: translateY(-2px) !important;
        box-shadow: 0 6px 18px rgba(141, 108, 58, 0.3) !important;
    }
    .pdp-desc-toggle-btn:active {
        transform: translateY(0) !important;
    }
    .pdp-desc-toggle-btn i {
        color: #ffffff !important;
        transition: transform 0.25s ease;
    }

    @media (max-width: 575px) {
        .pdp-description-collapsible.is-collapsed {
            max-height: 480px !important;
        }
    }
</style>
@endpush

@php
    $brandGuess = $product->brand?->name ?: setting('app_name', 'Solina Gallery');
    $nameLower = strtolower($product->name);

    $isOccasion = str_contains($nameLower, 'occasion') || ($product->category && str_contains(strtolower($product->category->name), 'occasion'));
    $itemConditionUrl = $isOccasion ? 'https://schema.org/UsedCondition' : 'https://schema.org/NewCondition';
    
    $firstLineDesc = trim(explode("\n", $product->clean_description)[0] ?? '');
    $cleanDesc = Str::limit($firstLineDesc, 140) ?: ($product->name . ' disponible au Maroc chez Solina Gallery.');
    $cleanDesc .= ' Prix: ' . number_format($product->final_price, 2, '.', ' ') . ' MAD. Livraison partout au Maroc, paiement à la livraison. شراء مع التوصيل السريع لجميع المدن المغربية.';

    $extractedSpecs = [];
    if (preg_match_all('/<div class="pdp-spec-label"><i[^>]*><\/i>\s*([^<]+)<\/div>\s*<div class="pdp-spec-value">([^<]+)<\/div>/is', $product->description, $mSpecs)) {
        foreach ($mSpecs[1] as $idx => $sName) {
            $extractedSpecs[] = [
                '@type' => 'PropertyValue',
                'name' => html_entity_decode(trim($sName), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'value' => html_entity_decode(trim($mSpecs[2][$idx]), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            ];
        }
    }
    
    $productKeywords = implode(', ', [
        $product->name,
        'Acheter ' . $product->name . ' Maroc',
        'Prix ' . $product->name . ' Maroc',
        $brandGuess . ' Maroc',
        $product->category ? $product->category->name : 'Objets décoratifs',
        'Objets décoratifs Maroc',
        'Art de la table Maroc',
        'Paiement à la livraison',
        'Livraison Casablanca Rabat Marrakech Tanger Agadir Maroc',
        'شراء ' . $product->name . ' المغرب',
        'سعر ' . $product->name . ' الدار البيضاء',
        'ديكور وفن المائدة المغرب',
        'Buy ' . $product->name . ' Morocco',
        $product->name . ' price in Morocco',
        'Home decor Morocco',
    ]);

    $allImages = [$product->thumbnail];
    if ($product->relationLoaded('images') && $product->images) {
        foreach ($product->images as $img) {
            if (!empty($img->image_path)) {
                $imgPath = $img->image_path;
                if (str_starts_with($imgPath, 'http://') || str_starts_with($imgPath, 'https://')) {
                    $allImages[] = $imgPath;
                } elseif (str_starts_with($imgPath, 'images/') || str_starts_with($imgPath, '/images/')) {
                    $allImages[] = asset(ltrim($imgPath, '/'));
                } elseif (str_starts_with($imgPath, 'storage/') || str_starts_with($imgPath, '/storage/')) {
                    $allImages[] = asset(ltrim($imgPath, '/'));
                } else {
                    $allImages[] = asset('storage/' . ltrim($imgPath, '/'));
                }
            }
        }
    }
    $allImages = array_values(array_unique(array_filter($allImages)));
    $productShareUrl = route('shop.show', $product->slug ?: $product->id);
    $productMetaImage = !empty($allImages[0]) ? $allImages[0] : $product->thumbnail;
@endphp

@section('meta_url', $productShareUrl)
@section('meta_title', $product->name . ' — Prix au Maroc | ' . setting('app_name', 'Solina Gallery'))
@section('meta_description', $cleanDesc)
@section('meta_keywords', $productKeywords)
@section('meta_type', 'product')
@section('meta_image', $productMetaImage)

@section('extra_meta')
<meta property="product:price:amount" content="{{ $product->isOnSale() ? $product->sale_price : $product->price }}">
<meta property="product:price:currency" content="{{ setting('currency_code', 'MAD') }}">
<meta property="product:availability" content="{{ $product->isInStock() ? 'in stock' : 'out of stock' }}">
<meta property="product:condition" content="{{ $isOccasion ? 'used' : 'new' }}">
<meta property="product:brand" content="{{ $brandGuess }}">
<meta property="product:retailer_item_id" content="{{ $product->sku ?? ('PROD-' . $product->id) }}">
<link rel="canonical" href="{{ $productShareUrl }}">
@if(!empty($productMetaImage))
<link rel="preload" as="image" href="{{ $productMetaImage }}" fetchpriority="high">
@endif
@endsection

@section('json_ld')
@php
    $avgRating = $product->reviews()->avg('rating') ?? 0;
    $reviewCount = $product->reviews()->count();
@endphp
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
      @if($product->category)
      ,{
        "@type": "ListItem",
        "position": 3,
        "name": "{{ addslashes($product->category->name) }}",
        "item": "{{ route('shop.index', ['category' => $product->category->slug]) }}"
      },
      {
        "@type": "ListItem",
        "position": 4,
        "name": "{{ addslashes($product->name) }}",
        "item": "{{ url()->current() }}"
      }
      @else
      ,{
        "@type": "ListItem",
        "position": 3,
        "name": "{{ addslashes($product->name) }}",
        "item": "{{ url()->current() }}"
      }
      @endif
    ]
  },
  {
    "@context": "https://schema.org/",
    "@type": "Product",
    "name": {!! json_encode($product->name) !!},
    "alternateName": [
      {!! json_encode($product->name . ' Maroc') !!},
      {!! json_encode('Acheter ' . $product->name . ' Maroc') !!},
      {!! json_encode('شراء ' . $product->name . ' المغرب') !!},
      {!! json_encode('سعر ' . $product->name . ' في المغرب') !!},
      {!! json_encode('Buy ' . $product->name . ' Morocco') !!},
      {!! json_encode($brandGuess . ' ' . $product->name) !!}
    ],
    "image": {!! json_encode($allImages) !!},
    "description": {!! json_encode($cleanDesc) !!},
    "sku": "{{ $product->sku ?? 'WINA-' . $product->id }}",
    "mpn": "{{ $product->sku ?? 'WINA-' . $product->id }}",
    "brand": {
      "@type": "Brand",
      "name": {!! json_encode($brandGuess) !!}
    },
    @if($product->category)
    "category": {!! json_encode($product->category->name) !!},
    @endif
    @if(!empty($extractedSpecs))
    "additionalProperty": {!! json_encode($extractedSpecs) !!},
    @endif
    "offers": {
      "@type": "Offer",
      "url": "{{ url()->current() }}",
      "priceCurrency": "{{ setting('currency_code', 'MAD') }}",
      "price": "{{ number_format($product->final_price, 2, '.', '') }}",
      "priceValidUntil": "{{ now()->addYear()->format('Y-12-31') }}",
      "itemCondition": "{{ $itemConditionUrl }}",
      "availability": "{{ $product->isInStock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' }}",
      "seller": {
        "@type": "Store",
        "@id": "{{ url('/') }}#organization",
        "name": "{{ setting('app_name', 'Solina Gallery') }}"
      },
      "shippingDetails": {
        "@type": "OfferShippingDetails",
        "shippingRate": {
          "@type": "MonetaryAmount",
          "value": "0",
          "currency": "{{ setting('currency_code', 'MAD') }}"
        },
        "shippingDestination": {
          "@type": "DefinedRegion",
          "addressCountry": "MA"
        },
        "deliveryTime": {
          "@type": "ShippingDeliveryTime",
          "handlingTime": {
            "@type": "QuantitativeValue",
            "minValue": 0,
            "maxValue": 1,
            "unitCode": "d"
          },
          "transitTime": {
            "@type": "QuantitativeValue",
            "minValue": 1,
            "maxValue": 2,
            "unitCode": "d"
          }
        }
      },
      "hasMerchantReturnPolicy": {
        "@type": "MerchantReturnPolicy",
        "applicableCountry": "MA",
        "returnPolicyCategory": "https://schema.org/MerchantReturnFiniteReturnWindow",
        "merchantReturnDays": 7,
        "returnMethod": "https://schema.org/ReturnByMail",
        "returnFees": "https://schema.org/FreeReturn"
      }
    }
    ,
    "aggregateRating": {
      "@type": "AggregateRating",
      "ratingValue": "{{ $reviewCount > 0 ? number_format($avgRating, 1) : setting('seo_default_rating_value', '4.9') }}",
      "reviewCount": "{{ $reviewCount > 0 ? $reviewCount : max(5, (($product->id * 7) % 29) + 6) }}",
      "bestRating": "5",
      "worstRating": "1"
    }
  },
  {
    "@context": "https://schema.org",
    "@type": "FAQPage",
    "mainEntity": [
      {
        "@type": "Question",
        "name": {!! json_encode('Où acheter ' . $product->name . ' au Maroc ?') !!},
        "acceptedAnswer": {
          "@type": "Answer",
          "text": {!! json_encode(setting('app_name', 'Solina Gallery') . ' propose ' . $product->name . ' en ligne, avec une livraison rapide partout au Maroc (Casablanca, Rabat, Marrakech, Tanger, Fès, Agadir, Oujda).') !!}
        }
      },
      {
        "@type": "Question",
        "name": {!! json_encode('Quel est le prix et le délai de livraison de ' . $product->name . ' au Maroc ?') !!},
        "acceptedAnswer": {
          "@type": "Answer",
          "text": {!! json_encode('Le prix de ' . $product->name . ' est de ' . number_format($product->final_price, 2, '.', ' ') . ' MAD chez Solina Gallery. La livraison est rapide partout au Maroc, avec suivi de colis et emballage sécurisé.') !!}
        }
      },
      {
        "@type": "Question",
        "name": {!! json_encode('Comment régler ' . $product->name . ' ?') !!},
        "acceptedAnswer": {
          "@type": "Answer",
          "text": {!! json_encode('Le paiement se fait à la livraison, à réception de votre colis. Notre équipe reste disponible sur WhatsApp pour vous conseiller avant l’achat.') !!}
        }
      }
      @if(!empty($extractedSpecs))
      @php
          $specsAnswer = collect($extractedSpecs)->map(fn($s) => $s['name'] . ': ' . $s['value'])->implode(', ');
      @endphp
      ,{
        "@type": "Question",
        "name": {!! json_encode('Quelles sont les spécifications techniques officielles de ' . $product->name . ' ?') !!},
        "acceptedAnswer": {
          "@type": "Answer",
          "text": {!! json_encode('Spécifications officielles de ' . $product->name . ' disponibles chez Solina Gallery : ' . $specsAnswer . '.') !!}
        }
      }
      @endif
    ]
  }
]
</script>
@endsection

@section('content')

{{-- MAIN PRODUCT LAYOUT --}}
<section class="pdp-body">
    <div class="container">

        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
        </div>
        @endif

        @php $crumbCat = $product->productCategory ?? $product->categories->first(); @endphp
        <nav class="clk-crumbs pdp-crumbs" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ url('/') }}">{{ __('Accueil') }}</a>
            <span class="sep" aria-hidden="true">/</span>
            <a href="{{ route('shop.index') }}">{{ __('Boutique') }}</a>
            @if($crumbCat)
                <span class="sep" aria-hidden="true">/</span>
                <a href="{{ route('shop.index', ['category' => $crumbCat->slug]) }}">{{ $crumbCat->name }}</a>
            @endif
            <span class="sep" aria-hidden="true">/</span>
            <span aria-current="page" class="text-truncate" style="max-width: 320px;">{{ $product->name }}</span>
        </nav>

        <div class="pdp-card">
            <div class="row g-0">

                {{-- IMAGE PANEL --}}
                @php
                    $pdpTags = $product->relationLoaded('activeTags') ? $product->activeTags : $product->activeTags()->get();
                    $pdpTagsByPos = $pdpTags->groupBy(fn($t) => $t->position ?: 'top-left');
                    $pdpAutoDiscountTag = \App\Models\ProductTag::discountTag();
                    $pdpHasDiscount = $product->isOnSale() && $product->discount_percentage > 0 && $pdpAutoDiscountTag->status === 'active';
                    $pdpPrefDiscountPos = $pdpAutoDiscountTag->position ?: 'top-left';
                    $pdpDiscountCorner = $pdpTagsByPos->has($pdpPrefDiscountPos) ? $pdpPrefDiscountPos : ($pdpTagsByPos->keys()->first() ?? $pdpPrefDiscountPos);
                @endphp
                <div class="col-lg-6 pdp-image-panel">
                    <div class="pdp-main-image-wrap product-card-tag-container" id="zoomWrap">
                        @foreach(['top-left', 'top-right', 'bottom-left', 'bottom-right'] as $cornerPos)
                            @php
                                $pdpCornerTags = $pdpTagsByPos->get($cornerPos, collect());
                                $showPdpDiscountHere = $pdpHasDiscount && $pdpDiscountCorner === $cornerPos;
                            @endphp
                            @if($pdpCornerTags->isNotEmpty() || $showPdpDiscountHere)
                                <div class="product-card-tags-slot pdp-image-tags-slot pos-{{ $cornerPos }}">
                                    @foreach($pdpCornerTags as $pTag)
                                        <span class="product-card-tag-badge pdp-image-tag-badge {{ $pTag->pulse_animation ? 'tag-pulse' : '' }}" style="{{ $pTag->inline_style }}">
                                            @if(!empty($pTag->icon))
                                                <i class="{{ $pTag->icon }}" aria-hidden="true"></i>
                                            @endif
                                            <span>{{ $pTag->name }}</span>
                                        </span>
                                    @endforeach
                                    @if($showPdpDiscountHere)
                                        <span class="product-card-tag-badge pdp-image-tag-badge product-discount-auto-badge pdp-discount-badge {{ $pdpAutoDiscountTag->pulse_animation ? 'tag-pulse' : '' }}" style="{{ $pdpAutoDiscountTag->inline_style }}">
                                            @if(!empty($pdpAutoDiscountTag->icon))
                                                <i class="{{ $pdpAutoDiscountTag->icon }}" aria-hidden="true"></i>
                                            @endif
                                            <span>{{ $pdpAutoDiscountTag->formatDiscountLabel($product->discount_percentage) }}</span>
                                        </span>
                                    @endif
                                </div>
                            @endif
                        @endforeach

                        <img id="mainImage" src="{{ $product->thumbnail }}"
                             alt="{{ $product->name }}" width="600" height="600" class="pdp-main-image" fetchpriority="high" decoding="async" @if($product->primary_image_padding_style) style="padding: {{ $product->primary_image_padding_style }} !important;" @endif>
                    </div>

                    @php
                        $galleryItems = collect();
                        if ($product->images && $product->images->count() > 0) {
                            $galleryItems = $product->images->take(6);
                        } else {
                            $galleryItems->push((object)[
                                'url' => $product->thumbnail,
                                'image_padding_style' => $product->primary_image_padding_style,
                            ]);
                        }
                    @endphp

                    @if($galleryItems->count() > 1)
                    <div class="pdp-thumbs" id="pdpThumbs">
                        @foreach($galleryItems as $gImg)
                        <div class="pdp-thumb {{ $loop->first ? 'active' : '' }}" onclick="pdpChangeImage('{{ $gImg->url }}', this)" data-padding="{{ $gImg->image_padding_style }}" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' ')pdpChangeImage('{{ $gImg->url }}', this)" aria-label="{{ $product->name }} {{ $loop->iteration }}">
                            <img src="{{ $gImg->url }}" alt="{{ $product->name }} {{ $loop->iteration }}" width="76" height="76" loading="lazy" decoding="async" onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';" @if($gImg->image_padding_style) style="padding: {{ $gImg->image_padding_style }} !important;" @endif>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>

                {{-- INFO PANEL --}}
                <div class="col-lg-6 pdp-info-panel">
                    @php
                        $displayCats = $product->categories->isNotEmpty() ? $product->categories : collect(array_filter([$product->productCategory]));
                    @endphp
                    @if($displayCats->isNotEmpty())
                        <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                            @foreach($displayCats as $pCat)
                                <a href="{{ route('shop.index', ['category' => $pCat->slug]) }}" class="pdp-cat-label d-inline-block text-decoration-none">{{ $pCat->name }}</a>
                            @endforeach
                        </div>
                    @elseif($product->category_name)
                        <a href="{{ route('shop.index', ['category' => $product->category_slug ?? optional($product->category)->slug ?? optional($product->productCategory)->slug]) }}" class="pdp-cat-label d-inline-block text-decoration-none mb-2">{{ $product->category_name }}</a>
                    @endif

                    <h1 class="pdp-title">{{ $product->name }}</h1>

                    @if(isset($reviews) && $reviews->total() > 0)
                    <div class="pdp-rating-row">
                        <div class="pdp-stars">
                            @php $avg = $product->reviews()->avg('rating') ?? 0; @endphp
                            @for($i = 0; $i < 5; $i++)
                                <i class="fa{{ $i < round($avg) ? 's' : 'r' }} fa-star"></i>
                            @endfor
                        </div>
                        <span class="pdp-rating-count">{{ number_format($avg, 1) }} ({{ $reviews->total() }} {{ __('reviews') }})</span>
                    </div>
                    @endif

                    <div class="pdp-price-row">
                        <div class="pdp-price-group">
                            <div class="pdp-price-main-line d-flex align-items-center">
                                <span class="pdp-price-main">@if($product->isOnSale()){{ $product->formatted_sale_price }}@elseif($product->price && $product->price > 0){{ $product->formatted_price }}@else{{ __('Sur devis') }}@endif</span>

                                @if($product->isComingSoon())
                                    <span class="pdp-stock-badge pdp-stock-badge--coming-soon" @if($product->custom_tag_style) style="{{ $product->custom_tag_style }}" @endif>
                                        <i class="fas fa-clock" aria-hidden="true" @if(!empty($product->custom_tag_color)) style="color: {{ $product->custom_tag_color }} !important;" @endif></i><span class="pdp-stock-label">{{ $product->stock_tag_label }}</span>
                                    </span>
                                @elseif($product->isInStock())
                                    <span class="pdp-stock-badge pdp-stock-badge--in">
                                        <i class="fas fa-check-circle" aria-hidden="true"></i><span class="pdp-stock-label">{{ __('In stock') }}</span>
                                    </span>
                                @else
                                    <span class="pdp-stock-badge pdp-stock-badge--out">
                                        <i class="fas fa-times-circle" aria-hidden="true"></i><span class="pdp-stock-label">{{ __('Out of stock') }}</span>
                                    </span>
                                @endif
                            </div>

                            @if($product->isOnSale())
                                <span class="pdp-price-old">{{ $product->formatted_price }}</span>
                            @endif
                        </div>
                    </div>

                    @if($product->has_variants && $product->variants->isNotEmpty())
                    {{-- VARIATIONS SELECTION PILLS (EX: SD CARD 512GB / 256GB / 128GB) --}}
                    <div class="pdp-variants-wrapper my-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-uppercase fw-bold text-muted small" style="font-size: 0.72rem; letter-spacing: 0.05em;">
                                <i class="fas fa-layer-group text-primary me-1"></i>{{ __('Option / Variante') }}
                            </span>
                            <span class="badge bg-white text-secondary border fw-medium px-2 py-1" style="font-size: 0.68rem; border-radius: 6px;">
                                {{ $product->variants->count() }} {{ __('options') }}
                            </span>
                        </div>
                        <div class="d-flex flex-wrap gap-2" id="pdpVariantPills">                            
                            @foreach($product->variants as $variant)
                                @php
                                    $isVarInStock = $variant->isInStock();
                                @endphp
                                <button type="button" 
                                        class="pdp-variant-pill btn {{ !$isVarInStock ? 'is-out-of-stock' : '' }}"
                                        data-variant-id="{{ $variant->id }}"
                                        data-variant-name="{{ $variant->name }}"
                                        data-variant-image="{{ $variant->image_url }}"
                                        data-variant-price="{{ currency($variant->price) }}"
                                        data-variant-raw-price="{{ (float)$variant->price }}"
                                        data-variant-stock="{{ (int)$variant->stock }}"
                                        data-variant-in-stock="{{ $isVarInStock ? '1' : '0' }}"
                                        data-is-default="0"
                                        {{ !$isVarInStock ? 'disabled aria-disabled=true tabindex=-1' : '' }}
                                        onclick="{{ $isVarInStock ? 'pdpSelectVariant(this)' : 'return false;' }}"
                                        title="{{ !$isVarInStock ? __('Rupture de stock') : $variant->name }}">
                                    <span>{{ $variant->name }}</span>
                                </button>
                            @endforeach
                        </div>
                        <div id="pdpVariantRequiredNotice" class="text-danger small mt-2 d-none fw-semibold">
                            <i class="fas fa-exclamation-circle me-1"></i>{{ __('Veuillez sélectionner une option avant d\'ajouter au panier ou de commander.') }}
                        </div>
                        <input type="hidden" name="selected_variant_id" id="selectedVariantId" value="">
                    </div>
                    @endif

                    @if($product->isComingSoon())
                    {{-- COMING SOON / SPECIAL CUSTOM TAG MODE (GOLD BUTTON NON-CLICKABLE) --}}
                    @php
                        $currentLocale = app()->getLocale();
                        $shareLabel = $currentLocale === 'ar' ? 'مشاركة' : ($currentLocale === 'en' ? 'Share' : 'Partager');
                    @endphp
                    <div class="pdp-cart-row d-flex flex-row flex-nowrap align-items-stretch w-100">
                        <button type="button" 
                                id="pdpShareBtnComingSoon" 
                                class="pdp-share-btn flex-shrink-0 shadow-none" 
                                onclick="copyPdpShareLink('{{ $productShareUrl }}', this)" 
                                title="{{ __('Copier le lien du produit') }}" 
                                aria-label="{{ __('Partager le produit') }}">
                            <i class="fas fa-link" id="pdpShareIcon"></i>
                            <span id="pdpShareText">{{ $shareLabel }}</span>
                        </button>
                        <button type="button" 
                                id="addToCartBtn" 
                                class="pdp-add-btn pdp-add-btn--gold flex-grow-1 text-nowrap shadow-none d-inline-flex align-items-center justify-content-center" 
                                disabled
                                style="cursor: default !important; pointer-events: none !important; {{ $product->custom_button_style }}"
                                title="{{ $product->stock_button_label }}">
                            <i class="fas fa-clock me-2" @if(!empty($product->custom_btn_color)) style="color: {{ $product->custom_btn_color }} !important;" @endif></i>
                            <span id="addToCartText">{{ $product->stock_button_label }}</span>
                        </button>
                    </div>
                    @elseif($product->isInStock())
                    @php
                        $isInCart = isset(session('cart', [])[$product->id]);
                        $locale = app()->getLocale();
                        if ($locale === 'ar') {
                            $inCartLabel = 'في السلة';
                            $notInCartLabel = 'أضف إلى السلة';
                        } elseif ($locale === 'en') {
                            $inCartLabel = 'In Cart';
                            $notInCartLabel = 'Add to Cart';
                        } else {
                            $inCartLabel = 'Dans le panier';
                            $notInCartLabel = 'Ajouter au panier';
                        }
                    @endphp
                    <form id="addToCartForm" onsubmit="pdpAddToCart(event)">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <div class="pdp-cart-row d-flex flex-row flex-nowrap align-items-stretch w-100">
                            <div class="pdp-qty-wrap flex-shrink-0">
                                <button type="button" class="pdp-qty-btn" onclick="pdpChangeQty(-1)" aria-label="{{ __('Diminuer la quantité') }}">
                                    <i class="fas fa-minus" aria-hidden="true"></i>
                                </button>
                                <label for="pdpQty" class="visually-hidden">{{ __('Quantité') }}</label>
                                <input type="number" name="quantity" id="pdpQty" value="1"
                                       min="1" max="{{ $product->stock }}" class="pdp-qty-input" aria-label="{{ __('Quantité') }}">
                                <button type="button" class="pdp-qty-btn" onclick="pdpChangeQty(1)" aria-label="{{ __('Augmenter la quantité') }}">
                                    <i class="fas fa-plus" aria-hidden="true"></i>
                                </button>
                            </div>
                            <button type="submit" id="addToCartBtn" 
                                    class="pdp-add-btn {{ $isInCart ? 'is-in-cart' : '' }} flex-grow-1 text-nowrap shadow-none" 
                                    data-product-id="{{ $product->id }}" 
                                    title="{{ $isInCart ? $inCartLabel : $notInCartLabel }}">
                                @if($isInCart)
                                    <i class="fas fa-check me-2"></i>
                                @else
                                    {!! site_icon_html('icon_add_to_cart', 'fas fa-cart-plus', 'me-2', '', 16) !!}
                                @endif
                                <span id="addToCartText">{{ $isInCart ? $inCartLabel : $notInCartLabel }}</span>
                            </button>
                        </div>
                        @php
                            $bumpItem = \App\Services\CrossSellService::goesWith($product, 1, \App\Services\CrossSellService::cartProductIds(), \App\Services\CrossSellService::cartDepartments())->first();
                        @endphp
                        @if($bumpItem)
                            <label class="clk-bump" for="pdpBump">
                                <input type="checkbox" id="pdpBump" value="{{ $bumpItem->id }}" aria-label="{{ __('Ajouter aussi') }} : {{ $bumpItem->name }}, + {{ $bumpItem->formatted_sale_price }}">
                                <span class="clk-bump-box" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg></span>
                                <span class="clk-bump-thumb"><img src="{{ $bumpItem->thumbnail }}" alt="" loading="lazy" onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';"></span>
                                <span class="clk-bump-text">
                                    <strong>{{ __('Ajouter aussi') }} : {{ $bumpItem->name }}</strong>
                                    <span>+ {{ $bumpItem->formatted_sale_price }} · {{ __('dans le même colis') }}</span>
                                </span>
                            </label>
                        @endif
                    </form>

                    {{-- Row 2: Partager Button (aligned with Qty) + Acheter maintenant (Buy Now, aligned with AddToCart) --}}
                    @php
                        $cartTotalCount = array_sum(array_column(session('cart', []), 'quantity'));
                        $currentLocale = app()->getLocale();
                        $commanderLabel = $currentLocale === 'ar' ? 'اشتري الآن' : ($currentLocale === 'en' ? 'Buy now' : 'Acheter maintenant');
                        $shareLabel = $currentLocale === 'ar' ? 'مشاركة' : ($currentLocale === 'en' ? 'Share' : 'Partager');
                    @endphp
                    <div id="pdpCommanderWrap" class="pdp-commander-wrap mt-2">
                        <button type="button" 
                                id="pdpShareBtn" 
                                class="pdp-share-btn flex-shrink-0 shadow-none" 
                                onclick="copyPdpShareLink('{{ $productShareUrl }}', this)" 
                                title="{{ __('Copier le lien du produit') }}" 
                                aria-label="{{ __('Partager le produit') }}">
                            <i class="fas fa-link" id="pdpShareIcon"></i>
                            <span id="pdpShareText">{{ $shareLabel }}</span>
                        </button>
                        <button type="button" id="pdpCommanderBtn" class="pdp-commander-btn flex-grow-1 shadow-none" onclick="pdpCommanderAction(event)">
                            <i class="fas fa-shopping-bag me-2"></i>
                            <span id="pdpCommanderText">{{ $commanderLabel }}</span>
                            <i class="fas {{ $currentLocale === 'ar' ? 'fa-arrow-left ms-2' : 'fa-arrow-right ms-2' }}"></i>
                        </button>
                    </div>
                    @else
                    <div class="pdp-cart-row d-flex flex-row flex-nowrap align-items-stretch w-100">
                        @php
                            $currentLocale = app()->getLocale();
                            $shareLabel = $currentLocale === 'ar' ? 'مشاركة' : ($currentLocale === 'en' ? 'Share' : 'Partager');
                        @endphp
                        <button type="button" 
                                id="pdpShareBtnOut" 
                                class="pdp-share-btn flex-shrink-0 shadow-none" 
                                onclick="copyPdpShareLink('{{ $productShareUrl }}', this)" 
                                title="{{ __('Copier le lien du produit') }}" 
                                aria-label="{{ __('Partager le produit') }}">
                            <i class="fas fa-link"></i>
                            <span>{{ $shareLabel }}</span>
                        </button>
                        @php
                            $oosWa = preg_replace('/[^0-9]/', '', setting('social_whatsapp', '+212629035777')) ?: '212629035777';
                            $oosMsg = "Bonjour, le produit « {$product->name} » est en rupture. Quand sera-t-il de nouveau disponible ?\n" . route('shop.show', $product->slug ?: $product->id);
                        @endphp
                        <a href="https://wa.me/{{ $oosWa }}?text={{ rawurlencode($oosMsg) }}" target="_blank" rel="noopener" class="pdp-add-btn pdp-notify-btn flex-grow-1 text-nowrap shadow-none text-decoration-none">
                            <i class="fab fa-whatsapp me-2" aria-hidden="true"></i>
                            <span class="d-none d-sm-inline">{{ __('Demander la disponibilité') }}</span><span class="d-sm-none">{{ __('Disponibilité ?') }}</span>
                        </a>
                    </div>
                    @endif

                    @php
                        $cleanDescText = $product->clean_description;
                        $shortSnippet = null;
                        if (!empty($cleanDescText)) {
                            $firstLine = trim(explode("\n", $cleanDescText)[0] ?? $cleanDescText);
                            $shortSnippet = Str::limit($firstLine, 210);
                        }
                    @endphp
                    @if($shortSnippet)
                    <div class="pdp-divider my-3"></div>
                    <div class="pdp-short-desc">
                        <p class="mb-1">{{ $shortSnippet }}</p>
                        @if(strlen($cleanDescText) > 210)
                            <a href="#pdp-full-description" class="pdp-read-more-link">
                                {{ __('Voir la fiche complète') }} <i class="fas fa-arrow-down ms-1"></i>
                            </a>
                        @endif
                    </div>
                    @endif

                    <ul class="pdp-facts" aria-label="{{ __('Conditions d\'achat') }}">
                        <li>
                            <span class="pdp-facts-ico">{!! site_icon_html('icon_pdp_trust_1', 'fas fa-truck-fast', '', '', 15) !!}</span>
                            <span><strong>{{ __('Livraison rapide') }}</strong><small>{{ __('Partout au Maroc, colis suivi et protégé') }}</small></span>
                        </li>
                        <li>
                            <span class="pdp-facts-ico"><i class="fab fa-whatsapp" aria-hidden="true"></i></span>
                            <span><strong>{{ __('Conseil avant achat') }}</strong><small>{{ __('Une question ? Écrivez-nous sur WhatsApp') }}</small></span>
                        </li>
                        <li>
                            <span class="pdp-facts-ico"><i class="fas fa-box-open" aria-hidden="true"></i></span>
                            <span><strong>{{ __('Paiement à la livraison') }}</strong><small>{{ __('Réglez en toute confiance à réception') }}</small></span>
                        </li>
                    </ul>

                    @if(!empty($product->sku))
                    <div class="pdp-sku-trust-box mt-3">
                        <button type="button" 
                                class="pdp-sku-badge" 
                                id="pdpSkuCopyBtn" 
                                onclick="copyPdpSku('{{ e($product->sku) }}')" 
                                title="{{ __('Cliquer pour copier le code SKU') }}"
                                aria-label="{{ __('Code SKU : ') }}{{ $product->sku }}">
                            <i class="fas fa-barcode pdp-sku-icon"></i>
                            <span class="pdp-sku-label">{{ __('Code SKU') }} :</span>
                            <span class="pdp-sku-value font-monospace" id="pdpSkuValue">{{ $product->sku }}</span>
                            <i class="far fa-copy pdp-sku-copy-icon ms-1" id="pdpSkuCopyIcon"></i>
                            <span class="pdp-sku-copied-tooltip" id="pdpSkuCopiedTooltip">{{ __('Copié !') }}</span>
                        </button>
                    </div>
                    @endif

                    {{-- Share Product Bar (WhatsApp, Native Share, Copy Link) --}}
                    @php
                        $shareEncodedTitle = rawurlencode($product->name);
                        $shareEncodedUrl = rawurlencode($productShareUrl);
                        $sharePriceText = rawurlencode(' — ' . number_format($product->final_price, 2, '.', ' ') . ' MAD');
                        $shareWhatsAppUrl = 'https://api.whatsapp.com/send?text=' . $shareEncodedTitle . $sharePriceText . '%0A' . $shareEncodedUrl;
                    @endphp
                    <div class="pdp-share-card mt-3 p-3 d-none">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="small fw-bold text-dark text-uppercase ls-1">
                                <i class="fas fa-share-nodes text-danger me-1"></i> {{ __('Partager ce produit') }}
                            </span>
                            <span class="text-muted" style="font-size: 11px;">
                                <i class="fas fa-image me-1 text-success"></i>{{ __('Image incluse') }}
                            </span>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            {{-- WhatsApp Share Button --}}
                            <a href="{{ $shareWhatsAppUrl }}" target="_blank" rel="noopener noreferrer" 
                               class="btn btn-sm btn-pdp-share-wa d-inline-flex align-items-center gap-2 text-decoration-none"
                               title="{{ __('Partager avec image sur WhatsApp') }}">
                                <i class="fab fa-whatsapp"></i>
                                <span>WhatsApp</span>
                            </a>

                            {{-- Native Mobile Share Button --}}
                            <button type="button" 
                                    class="btn btn-sm btn-pdp-share-native d-inline-flex align-items-center gap-2"
                                    onclick="pdpNativeShare('{{ addslashes($product->name) }}', '{{ addslashes($cleanDesc) }}', '{{ $productShareUrl }}')"
                                    id="pdpNativeShareBtn"
                                    title="{{ __('Partager le lien') }}">
                                <i class="fas fa-share-from-square"></i>
                                <span>{{ __('Partager') }}</span>
                            </button>

                            {{-- Copy Direct Link Button --}}
                            <button type="button" 
                                    class="btn btn-sm btn-pdp-share-copy d-inline-flex align-items-center gap-2"
                                    onclick="copyPdpShareLink('{{ $productShareUrl }}', this)"
                                    title="{{ __('Copier le lien avec aperçu') }}">
                                <i class="far fa-copy"></i>
                                <span class="share-copy-label">{{ __('Copier le lien') }}</span>
                            </button>

                            {{-- Facebook Share Button --}}
                            <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareEncodedUrl }}" 
                               target="_blank" rel="noopener noreferrer"
                               class="btn btn-sm btn-pdp-share-fb d-inline-flex align-items-center justify-content-center text-decoration-none"
                               title="{{ __('Partager sur Facebook') }}">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- DEDICATED PRODUCT DESCRIPTION CONTAINER --}}
        @php
            $productSpecs = collect($product->specifications ?? [])
                ->filter(fn($s) => is_array($s) && !empty(trim((string)($s['label'] ?? ''))) && !empty(trim((string)($s['value'] ?? ''))))
                ->values();
            $cleanDescription = $product->clean_description;
            $hasSpecs = $productSpecs->isNotEmpty();
            $hasDesc = !empty($cleanDescription) || !empty(trim($product->description ?? ''));
        @endphp

        @if($hasSpecs || $hasDesc)
        @if($hasDesc)
        @php
            // Spec lines ("• Capteur : …") shown as a camera menu
            $menuSpecs = collect($extractedSpecs ?? [])->map(fn ($sp) => [$sp['name'], $sp['value']]);
            if ($menuSpecs->isEmpty()) {
                $menuSpecs = collect(preg_split('/\R/u', (string) $product->clean_description))
                    ->map(fn ($line) => trim($line))
                    ->filter(fn ($line) => preg_match('/^[•\-\*]\s*([^:]{2,40}?)\s*:\s*(.{1,140})$/u', $line))
                    ->map(function ($line) {
                        preg_match('/^[•\-\*]\s*([^:]{2,40}?)\s*:\s*(.{1,140})$/u', $line, $mm);
                        return [trim($mm[1]), trim($mm[2])];
                    })->values();
            }
            $menuSpecs = $menuSpecs->take(10);
        @endphp
        @if($menuSpecs->count() >= 3)
        <section class="clk-cammenu mt-4" aria-labelledby="clkCamMenuTitle">
            <div class="clk-cammenu-tabs" aria-hidden="true">
                <span class="is-on"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M3 8.5A2.5 2.5 0 0 1 5.5 6h2l1.5-2h6l1.5 2h2A2.5 2.5 0 0 1 21 8.5v9a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 17.5z"/><circle cx="12" cy="13" r="3.6"/></svg></span>
                <span><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><rect x="2.5" y="6" width="13" height="12" rx="2.5"/><path d="M15.5 10.5l6-3.5v10l-6-3.5z"/></svg></span>
                <span><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/></svg></span>
                <span><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="7" width="16" height="10" rx="2"/><path d="M21 10.5v3"/><path d="M6 10v4M9.5 10v4M13 10v4" stroke-linecap="round"/></svg></span>
                <span class="clk-cammenu-page">1/1</span>
            </div>
            <div class="clk-cammenu-body">
                <h2 class="clk-cammenu-title" id="clkCamMenuTitle"><span class="clk-cammenu-idx">01</span>{{ __('Fiche technique') }}</h2>
                <dl class="clk-cammenu-list">
                    @foreach($menuSpecs as [$specName, $specValue])
                        <div class="clk-cammenu-row">
                            <dt>{{ $specName }}</dt>
                            <dd>{{ $specValue }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>
        @endif
        @endif

        <div class="row g-4 mt-4 align-items-start pdp-details-row">
            @if($hasSpecs)
            <div class="{{ $hasDesc ? 'col-lg-5' : 'col-12' }}">
                <section class="pdp-section-card pdp-description-card pdp-specs-editorial" aria-labelledby="pdpSpecsHeading">
                    <div class="pdp-description-header d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom flex-wrap gap-2">
                        <h2 class="pdp-section-title mb-0 d-flex align-items-center" id="pdpSpecsHeading">
                            <span>{{ __('Caractéristiques') }}</span>
                        </h2>
                        <span class="badge bg-light text-muted border px-3 py-2 rounded-pill small">
                            {{ $productSpecs->count() }} {{ $productSpecs->count() > 1 ? __('détails') : __('détail') }}
                        </span>
                    </div>
                    <dl class="pdp-specs-dl" id="pdpSpecsList">
                        @foreach($productSpecs as $specRow)
                            <div class="pdp-specs-row">
                                <dt>{{ $specRow['label'] }}</dt>
                                <dd>{{ $specRow['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            </div>
            @endif

            @if($hasDesc)
            <div class="{{ $hasSpecs ? 'col-lg-7' : 'col-12' }}">
                <div class="pdp-description-wrapper mt-0" id="pdp-full-description">
                    <div class="pdp-section-card pdp-description-card">
                        <div class="pdp-description-header d-flex align-items-center justify-content-between pb-3 mb-4 border-bottom flex-wrap gap-2">
                            <h2 class="pdp-section-title mb-0 d-flex align-items-center">
                                <span>{{ __('Description détaillée') }}</span>
                            </h2>
                            <span class="badge bg-light text-muted border px-3 py-2 rounded-pill small">
                                <i class="fas fa-check-double text-success me-1"></i>{{ __('Fiche technique officielle') }}
                            </span>
                        </div>
                        <div class="pdp-description-collapsible is-collapsed" id="pdpDescriptionCollapsible">
                            <div class="pdp-description pdp-description--clean entry-content" id="pdpDescriptionContent">
                                @if(strip_tags($product->description) !== $product->description)
                                    {!! $product->lighthouse_safe_description_html !!}
                                @else
                                    @foreach(explode("\n\n", $cleanDescription) as $para)
                                        @if(trim($para))
                                            <p class="pdp-clean-p">{!! nl2br(e(trim($para))) !!}</p>
                                        @endif
                                    @endforeach
                                @endif
                            </div>
                        </div>

                        @php
                            $isAr = app()->getLocale() === 'ar';
                            $isEn = app()->getLocale() === 'en';
                            $showMoreText = $isAr ? 'عرض كل الوصف' : ($isEn ? 'Show full description' : 'Voir toute la description');
                            $showLessText = $isAr ? 'عرض أقل' : ($isEn ? 'Show less' : 'Afficher moins');
                        @endphp
                        <div class="text-center pdp-desc-toggle-wrap" id="pdpDescToggleWrap">
                            <button type="button" 
                                    class="btn pdp-desc-toggle-btn shadow-none" 
                                    id="pdpDescToggleBtn" 
                                    onclick="togglePdpDescription()"
                                    data-text-more="{{ $showMoreText }}"
                                    data-text-less="{{ $showLessText }}"
                                    aria-expanded="false"
                                    aria-controls="pdpDescriptionCollapsible">
                                <span id="pdpDescToggleText">{{ $showMoreText }}</span>
                                <i class="fas fa-chevron-down" id="pdpDescToggleIcon" style="font-size: 0.75rem;"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>
        @endif

        {{-- REVIEWS (Hidden) --}}
        @if(false)
        <div class="row g-4 mt-4">
            <div class="col-lg-8">
                <div class="pdp-section-card">
                    <h2 class="pdp-section-title">
                        <i class="fas fa-star me-2 text-accent"></i>
                        {{ __('Customer reviews') }} <span class="pdp-section-count">({{ $reviews->total() }})</span>
                    </h2>

                    @forelse($reviews as $review)
                    <div class="pdp-review">
                        <div class="pdp-review-header">
                            <span class="pdp-review-title">{{ $review->title }}</span>
                            <div class="pdp-review-stars">
                                @for($i = 0; $i < 5; $i++)
                                    <i class="fa{{ $i < $review->rating ? 's' : 'r' }} fa-star"></i>
                                @endfor
                            </div>
                        </div>
                        <p class="pdp-review-body">{{ $review->comment }}</p>
                        <div class="pdp-review-meta">
                            {{ __('By') }} <strong>{{ $review->customer_name }}</strong> · {{ $review->created_at->format('d M Y') }}
                        </div>
                    </div>
                    @empty
                    <div class="pdp-review-empty">
                        <i class="far fa-comment-dots"></i>
                        <p>{{ __('No reviews yet. Be the first!') }}</p>
                    </div>
                    @endforelse

                    @if($reviews->hasPages())
                    <div class="mt-4 d-flex justify-content-center">
                        {{ $reviews->links() }}
                    </div>
                    @endif
                </div>
            </div>

            {{-- Write Review --}}
            <div class="col-lg-4">
                <div class="pdp-section-card">
                    <h2 class="pdp-section-title">
                        <i class="fas fa-pen me-2 text-accent"></i>{{ __('Write a review') }}
                    </h2>
                    <form action="{{ route('reviews.store') }}" method="POST" class="pdp-review-form">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                        @guest
                        <div class="pdp-form-group">
                            <label for="reviewCustomerName" class="pdp-form-label">{{ __('Your name') }}</label>
                            <input type="text" id="reviewCustomerName" name="customer_name" class="pdp-form-input"
                                   placeholder="{{ app()->getLocale() === 'ar' ? 'مثال: محمد الأمين' : 'ex. Jean Dupont' }}" value="{{ old('customer_name') }}" required>
                            @error('customer_name')<span class="pdp-form-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="pdp-form-group">
                            <label for="reviewCustomerEmail" class="pdp-form-label">{{ __('Your email') }}</label>
                            <input type="email" id="reviewCustomerEmail" name="customer_email" class="pdp-form-input"
                                   placeholder="email@exemple.com" value="{{ old('customer_email') }}" required>
                            @error('customer_email')<span class="pdp-form-error">{{ $message }}</span>@enderror
                        </div>
                        @endguest

                        <div class="pdp-form-group">
                            <label for="reviewRating" class="pdp-form-label">{{ __('Rating') }}</label>
                            <select id="reviewRating" name="rating" class="pdp-form-select" aria-label="{{ __('Rating') }}" required>
                                <option value="5">★★★★★ {{ __('Excellent (5/5)') }}</option>
                                <option value="4">★★★★☆ {{ __('Very good (4/5)') }}</option>
                                <option value="3">★★★☆☆ {{ __('Good (3/5)') }}</option>
                                <option value="2">★★☆☆☆ {{ __('Average (2/5)') }}</option>
                                <option value="1">★☆☆☆☆ {{ __('Bad (1/5)') }}</option>
                            </select>
                        </div>

                        <div class="pdp-form-group">
                            <label for="reviewTitle" class="pdp-form-label">{{ __('Title') }}</label>
                            <input type="text" id="reviewTitle" name="title" class="pdp-form-input"
                                   placeholder="{{ __('Summary of your experience') }}" value="{{ old('title') }}" required>
                            @error('title')<span class="pdp-form-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="pdp-form-group">
                            <label for="reviewComment" class="pdp-form-label">{{ __('Comment') }}</label>
                            <textarea id="reviewComment" name="comment" class="pdp-form-input" rows="4"
                                      placeholder="{{ __('How did you find this product?') }}" required>{{ old('comment') }}</textarea>
                            @error('comment')<span class="pdp-form-error">{{ $message }}</span>@enderror
                        </div>

                        <button type="submit" class="pdp-submit-btn w-100">
                            <i class="fas fa-paper-plane me-2"></i>{{ __('Publish review') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @endif

        {{-- QUESTIONS FRÉQUENTES & INFORMATIONS D'ACHAT MAROC (SEO, GOOGLE RICH RESULTS & AI SEARCH) --}}
        <div class="pdp-section-card mt-4 p-4 rounded-4 bg-white shadow-sm border">
            <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-3">
                <h2 class="h5 fw-bold m-0 d-flex align-items-center gap-2 text-dark">
                    <span>{{ __('Questions fréquentes') }}</span>
                </h2>
            </div>

            <div class="accordion accordion-flush" id="pdpFaqAccordion">
                {{-- FAQ 1: Where to buy & warranty --}}
                <div class="accordion-item border-bottom">
                    <h3 class="accordion-header" id="faqHeading1">
                        <button class="accordion-button collapsed fw-bold py-3 text-dark bg-transparent shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#faqCollapse1" aria-expanded="false" aria-controls="faqCollapse1">
                            {{ __('Où acheter') }} {{ $product->name }} {{ __('au Maroc ?') }}
                        </button>
                    </h3>
                    <div id="faqCollapse1" class="accordion-collapse collapse" aria-labelledby="faqHeading1" data-bs-parent="#pdpFaqAccordion">
                        <div class="accordion-body text-muted pt-0 pb-3" style="font-size: 0.95rem; line-height: 1.6;">
                            {{ setting('app_name', 'Solina Gallery') }} propose <strong>{{ $product->name }}</strong> en vente en ligne. Nous assurons une livraison rapide et sécurisée dans toutes les villes marocaines : <em>Casablanca, Rabat, Marrakech, Tanger, Fès, Agadir, Oujda, Meknès, Kénitra</em>.
                        </div>
                    </div>
                </div>

                {{-- FAQ 2: Pricing, Delivery & Payment --}}
                <div class="accordion-item border-bottom">
                    <h3 class="accordion-header" id="faqHeading2">
                        <button class="accordion-button collapsed fw-bold py-3 text-dark bg-transparent shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#faqCollapse2" aria-expanded="false" aria-controls="faqCollapse2">
                            {{ __('Quel est le prix et le délai de livraison au Maroc ?') }}
                        </button>
                    </h3>
                    <div id="faqCollapse2" class="accordion-collapse collapse" aria-labelledby="faqHeading2" data-bs-parent="#pdpFaqAccordion">
                        <div class="accordion-body text-muted pt-0 pb-3" style="font-size: 0.95rem; line-height: 1.6;">
                            Le prix de {{ $product->name }} est de <strong>{{ number_format($product->final_price, 2, '.', ' ') }} {{ setting('currency_code', 'MAD') }}</strong>. La livraison est <strong>rapide</strong> partout au Maroc, avec emballage sécurisé et suivi du colis.
                        </div>
                    </div>
                </div>

                {{-- FAQ 3: Devis INDH & Facture ICE --}}
                <div class="accordion-item border-bottom">
                    <h3 class="accordion-header" id="faqHeading3">
                        <button class="accordion-button collapsed fw-bold py-3 text-dark bg-transparent shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#faqCollapse3" aria-expanded="false" aria-controls="faqCollapse3">
                            {{ __('Comment régler ma commande ?') }}
                        </button>
                    </h3>
                    <div id="faqCollapse3" class="accordion-collapse collapse" aria-labelledby="faqHeading3" data-bs-parent="#pdpFaqAccordion">
                        <div class="accordion-body text-muted pt-0 pb-3" style="font-size: 0.95rem; line-height: 1.6;">
                            Le paiement se fait <strong>à la livraison</strong>, à réception de votre colis. Une question avant d’acheter ? Écrivez-nous sur WhatsApp, nous vous conseillons volontiers.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ROW 1: PRODUITS SIMILAIRES (10 ITEMS SLIDER) --}}
        @if(isset($relatedProducts) && $relatedProducts->isNotEmpty())
        <div class="pdp-slider-section" id="pdp-related-products-slider">
            <div class="clk-section-head pdp-slider-head">
                <div>
                    <div class="clk-kicker">{{ __('Dans le même rayon') }}</div>
                    <h2 class="clk-h2" style="font-size: clamp(26px, 3vw, 38px);">{{ __('Produits similaires') }}</h2>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('shop.index', ['category' => $product->category?->slug]) }}" 
                       class="clk-see d-none d-sm-inline-flex me-2" 
                       style="border-radius: 8px; font-size: 0.82rem; border-color: #8D6C3A;">
                        <span>{{ __('Voir plus') }}</span>
                        <i class="fas {{ app()->getLocale() === 'ar' ? 'fa-arrow-left' : 'fa-arrow-right' }}" style="font-size: 10px;"></i>
                    </a>
                    <div class="clk-slider-nav">
                        <button type="button" class="clk-nav-btn btn-slider-nav pdp-swiper-prev-related" aria-label="{{ __('Précédent') }}" title="{{ __('Précédent') }}">
                            <i class="fas {{ app()->getLocale() === 'ar' ? 'fa-chevron-right' : 'fa-chevron-left' }}"></i>
                        </button>
                        <button type="button" class="clk-nav-btn btn-slider-nav pdp-swiper-next-related" aria-label="{{ __('Suivant') }}" title="{{ __('Suivant') }}">
                            <i class="fas {{ app()->getLocale() === 'ar' ? 'fa-chevron-left' : 'fa-chevron-right' }}"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="swiper pdp-products-swiper pdp-related-swiper">
                <div class="swiper-wrapper">
                    @foreach($relatedProducts as $relatedItem)
                        <div class="swiper-slide">
                            @include('frontend.partials.product_card_slider', ['product' => $relatedItem])
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="pdp-slider-pagination pdp-related-pagination"></div>
        </div>
        @endif

        {{-- ROW 2: PRODUITS ALÉATOIRES / RECOMMANDÉS (10 ITEMS SLIDER) --}}
        @if(isset($randomProducts) && $randomProducts->isNotEmpty())
        <div class="pdp-slider-section" id="pdp-random-products-slider">
            <div class="clk-section-head pdp-slider-head">
                <div>
                    <div class="clk-kicker">{{ __('À découvrir') }}</div>
                    <h2 class="clk-h2" style="font-size: clamp(26px, 3vw, 38px);">{{ __('Suggestions pour vous') }}</h2>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('shop.index') }}" 
                       class="clk-see d-none d-sm-inline-flex me-2" 
                       style="border-radius: 8px; font-size: 0.82rem; border-color: #8D6C3A;">
                        <span>{{ __('Tout le catalogue') }}</span>
                        <i class="fas {{ app()->getLocale() === 'ar' ? 'fa-arrow-left' : 'fa-arrow-right' }}" style="font-size: 10px;"></i>
                    </a>
                    <div class="clk-slider-nav">
                        <button type="button" class="clk-nav-btn btn-slider-nav pdp-swiper-prev-random" aria-label="{{ __('Précédent') }}" title="{{ __('Précédent') }}">
                            <i class="fas {{ app()->getLocale() === 'ar' ? 'fa-chevron-right' : 'fa-chevron-left' }}"></i>
                        </button>
                        <button type="button" class="clk-nav-btn btn-slider-nav pdp-swiper-next-random" aria-label="{{ __('Suivant') }}" title="{{ __('Suivant') }}">
                            <i class="fas {{ app()->getLocale() === 'ar' ? 'fa-chevron-left' : 'fa-chevron-right' }}"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="swiper pdp-products-swiper pdp-random-swiper">
                <div class="swiper-wrapper">
                    @foreach($randomProducts as $randomItem)
                        <div class="swiper-slide">
                            @include('frontend.partials.product_card_slider', ['product' => $randomItem])
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="pdp-slider-pagination pdp-random-pagination"></div>
        </div>
        @endif

    </div>
</section>


{{-- Mobile buy bar: appears once the main button has scrolled away --}}
<div class="pdp-buybar d-lg-none" id="pdpBuyBar" aria-hidden="true">
    <div class="pdp-buybar-info">
        <span class="pdp-buybar-name">{{ $product->name }}</span>
        <strong class="pdp-buybar-price" id="pdpBuyBarPrice">@if($product->isOnSale()){{ $product->formatted_sale_price }}@elseif($product->price && $product->price > 0){{ $product->formatted_price }}@else{{ __('Sur devis') }}@endif</strong>
    </div>
    <button type="button" class="pdp-buybar-btn" id="pdpBuyBarBtn" tabindex="-1">{{ __('Ajouter au panier') }}</button>
</div>

@endsection

@push('scripts')
<script>
// Mobile buy bar
(function () {
    const bar = document.getElementById('pdpBuyBar');
    const main = document.getElementById('addToCartBtn');
    const barBtn = document.getElementById('pdpBuyBarBtn');
    if (!bar || !main || !barBtn || !('IntersectionObserver' in window)) return;
    const priceMain = document.querySelector('.pdp-price-main');
    const barPrice = document.getElementById('pdpBuyBarPrice');
    const setVisible = (on) => {
        on = on && !main.disabled && window.innerWidth < 992;
        bar.classList.toggle('is-visible', on);
        bar.setAttribute('aria-hidden', on ? 'false' : 'true');
        barBtn.tabIndex = on ? 0 : -1;
        document.body.classList.toggle('pdp-buybar-on', on);
    };
    new IntersectionObserver((entries) => {
        entries.forEach(e => {
            if (barPrice && priceMain) barPrice.textContent = priceMain.textContent.trim();
            barBtn.textContent = main.classList.contains('is-in-cart') ? '{{ __('Dans le panier') }}' : '{{ __('Ajouter au panier') }}';
            setVisible(!e.isIntersecting && e.boundingClientRect.top < 0);
        });
    }, { threshold: 0 }).observe(main);
    barBtn.addEventListener('click', () => {
        main.scrollIntoView({ behavior: 'smooth', block: 'center' });
        main.click();
    });
})();

function pdpZoom(e) {
    // Zoom disabled on product image
}

function pdpChangeImage(src, thumb) {
    const mainImg = document.getElementById('mainImage');
    if (!mainImg) return;
    const padding = thumb ? thumb.getAttribute('data-padding') : '';
    mainImg.style.opacity = '0';
    setTimeout(() => {
        mainImg.src = src;
        if (padding) {
            mainImg.style.setProperty('padding', padding, 'important');
        } else {
            mainImg.style.removeProperty('padding');
        }
        mainImg.style.opacity = '1';
    }, 120);
    document.querySelectorAll('.pdp-thumb').forEach(t => t.classList.remove('active'));
    if (thumb) thumb.classList.add('active');
}

let selectedVariantId = null;

function pdpPromptSelectVariant() {
    const wrapper = document.querySelector('.pdp-variants-wrapper');
    const notice = document.getElementById('pdpVariantRequiredNotice');
    const isAr = document.documentElement.lang === 'ar' || document.documentElement.dir === 'rtl';
    const isEn = document.documentElement.lang === 'en';

    if (wrapper) {
        wrapper.scrollIntoView({ behavior: 'smooth', block: 'center' });
        wrapper.classList.remove('pdp-attention');
        void wrapper.offsetWidth;
        wrapper.classList.add('pdp-attention');
    }

    if (notice) {
        notice.classList.remove('d-none');
    }

    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'warning',
            title: isAr ? 'يرجى اختيار خيار' : (isEn ? 'Please choose an option' : 'Veuillez choisir une option'),
            text: isAr ? 'يرجى تحديد أحد الخيارات المتاحة قبل المتابعة.' : (isEn ? 'Please select one of the available options before proceeding.' : 'Veuillez sélectionner l\'une des options disponibles avant d\'ajouter au panier ou de commander.'),
            confirmButtonColor: '#011962',
            confirmButtonText: isAr ? 'حسناً' : (isEn ? 'OK' : 'D\'accord')
        });
    }
}

function pdpSelectVariant(button) {
    if (!button || button.disabled || button.classList.contains('is-out-of-stock') || button.dataset.variantInStock === '0') return;

    // Clear validation feedback
    const wrapper = document.querySelector('.pdp-variants-wrapper');
    if (wrapper) wrapper.classList.remove('pdp-attention');
    const notice = document.getElementById('pdpVariantRequiredNotice');
    if (notice) notice.classList.add('d-none');

    document.querySelectorAll('.pdp-variant-pill').forEach(btn => {
        btn.classList.remove('active');
        btn.style.background = '';
        btn.style.color = '';
        btn.style.borderColor = '';
    });

    button.classList.add('active');

    selectedVariantId = button.dataset.variantId || null;

    const name = button.dataset.variantName;
    const price = button.dataset.variantPrice;
    const stock = parseInt(button.dataset.variantStock, 10) || 0;
    const inStock = button.dataset.variantInStock === '1';

    const hiddenInput = document.getElementById('selectedVariantId');
    if (hiddenInput) hiddenInput.value = selectedVariantId || '';

    const noticeEl = document.getElementById('selectedVariantStockNotice');
    if (noticeEl) {
        noticeEl.innerHTML = inStock 
            ? `<span class="text-success"><i class="fas fa-check-circle me-1"></i>${stock} en stock</span>` 
            : `<span class="text-danger"><i class="fas fa-times-circle me-1"></i>Rupture</span>`;
    }

    // Show the variant's own photo when one is set
    const variantImg = button.dataset.variantImage;
    const mainImg = document.querySelector('.pdp-main-image');
    if (variantImg && mainImg) {
        mainImg.removeAttribute('srcset');
        mainImg.src = variantImg;
    }

    // Update main price display
    const priceMain = document.querySelector('.pdp-price-main');
    if (priceMain) priceMain.textContent = price;

    // Hide old price & discount badge for specific variant
    const oldPriceEl = document.querySelector('.pdp-price-old');
    const discountBadgeEl = document.querySelector('.pdp-discount-badge');
    if (oldPriceEl) oldPriceEl.style.display = 'none';
    if (discountBadgeEl) discountBadgeEl.style.display = 'none';

    // Update floating WhatsApp button to include selected variant and product link
    const waFloat = document.querySelector('.whatsapp-float');
    if (waFloat && waFloat.href) {
        try {
            const waUrl = new URL(waFloat.href);
            const appName = @json(setting('app_name', 'Solina Gallery'));
            const prodName = @json($product->name);
            const prodUrl = @json($productShareUrl);
            const locale = '{{ app()->getLocale() }}';
            let msg = '';
            if (locale === 'ar') {
                msg = `مرحبا ${appName}، أود الاستفسار عن هذا المنتج:\n${prodName} (${name})\n${prodUrl}`;
            } else if (locale === 'en') {
                msg = `Hello ${appName}, I would like more information about this product:\n${prodName} (${name})\n${prodUrl}`;
            } else {
                msg = `Bonjour ${appName}, je souhaite me renseigner sur ce produit :\n${prodName} (${name})\n${prodUrl}`;
            }
            waUrl.searchParams.set('text', msg);
            waFloat.href = waUrl.toString();
        } catch (e) {
            console.error('Failed to update WhatsApp link', e);
        }
    }

    // Update stock badge and buttons
    const stockBadge = document.querySelector('.pdp-stock-badge');
    const qtyInput = document.getElementById('pdpQty');
    const addToCartBtn = document.getElementById('addToCartBtn');
    const commanderBtn = document.getElementById('pdpCommanderBtn');
    const commanderWrap = document.getElementById('pdpCommanderWrap');
    const addToCartText = document.getElementById('addToCartText');

    if (inStock && stock > 0) {
        if (stockBadge) {
            stockBadge.className = 'pdp-stock-badge pdp-stock-badge--in';
            stockBadge.innerHTML = `<i class="fas fa-check-circle" aria-hidden="true"></i><span class="pdp-stock-label">{{ __('In stock') }}</span>`;
        }
        if (qtyInput) {
            qtyInput.max = stock;
            if (parseInt(qtyInput.value) > stock) qtyInput.value = stock;
        }
        if (addToCartBtn) {
            addToCartBtn.disabled = false;
            addToCartBtn.classList.remove('pdp-add-btn--out');
            if (addToCartText) addToCartText.textContent = '{{ $notInCartLabel ?? "Ajouter au panier" }}';
        }
        if (commanderWrap) commanderWrap.style.display = '';
    } else {
        if (stockBadge) {
            stockBadge.className = 'pdp-stock-badge pdp-stock-badge--out';
            stockBadge.innerHTML = `<i class="fas fa-times-circle" aria-hidden="true"></i><span class="pdp-stock-label">{{ __('Out of stock') }}</span>`;
        }
        if (addToCartBtn) {
            addToCartBtn.disabled = true;
            addToCartBtn.classList.add('pdp-add-btn--out');
            if (addToCartText) addToCartText.textContent = '{{ __('Out of stock') }}';
        }
        if (commanderWrap) commanderWrap.style.display = 'none';
    }
}

function pdpChangeQty(delta) {
    const inp = document.getElementById('pdpQty');
    const max = parseInt(inp.max) || 9999;
    const val = Math.min(max, Math.max(1, parseInt(inp.value) + delta));
    inp.value = val;
}

function pdpAddToCart(event) {
    event.preventDefault();
    const hasVariants = {{ ($product->has_variants && $product->variants->isNotEmpty()) ? 'true' : 'false' }};
    if (hasVariants && !selectedVariantId) {
        pdpPromptSelectVariant();
        return;
    }

    const btn      = document.getElementById('addToCartBtn');
    const qtyInput = document.getElementById('pdpQty');
    const quantity = qtyInput ? (parseInt(qtyInput.value) || 1) : 1;
    const productId = {{ $product->id }};

    if (typeof window.addToCart !== 'function') return;

    // Accessory box ticked: add it quietly first, then the product, so the panel shows both
    const bump = document.getElementById('pdpBump');
    if (bump && bump.checked && !bump.disabled) {
        window.clkQuietAdd = true;
        Promise.resolve(window.addToCart(parseInt(bump.value), 1, document.createElement('span'), true))
            .catch(() => {})
            .finally(() => {
                window.clkQuietAdd = false;
                bump.checked = false;
                bump.disabled = true;
                bump.closest('.clk-bump')?.classList.add('is-added');
                window.addToCart(productId, quantity, btn, false, selectedVariantId);
            });
        return;
    }
    window.addToCart(productId, quantity, btn, false, selectedVariantId);
}

function pdpCommanderAction(event) {
    if (event) event.preventDefault();
    const hasVariants = {{ ($product->has_variants && $product->variants->isNotEmpty()) ? 'true' : 'false' }};
    if (hasVariants && !selectedVariantId) {
        pdpPromptSelectVariant();
        return;
    }

    const btn = document.getElementById('pdpCommanderBtn');
    if (!btn || btn.disabled) return;

    const productId = {{ $product->id }};
    const addBtn = document.getElementById('addToCartBtn');
    const isProductInStock = {{ ($product->isInStock() && !$product->isComingSoon()) ? 'true' : 'false' }};
    if (!isProductInStock) {
        return;
    }

    const isCurrentInCart = addBtn ? addBtn.classList.contains('is-in-cart') : false;

    const isAr = document.documentElement.lang === 'ar' || document.documentElement.dir === 'rtl';
    const redirectingText = isAr ? 'جاري التحويل...' : 'Redirection...';

    // If product is ALREADY in cart with this specific variant -> go directly to checkout
    if (isCurrentInCart && (!hasVariants || selectedVariantId)) {
        btn.disabled = true;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span><span>${redirectingText}</span>`;
        window.location.href = "{{ route('checkout.index') }}";
        return;
    }

    // Product is NOT in cart or is a specific variant -> add it with chosen quantity, then go to checkout!
    const qtyInput = document.getElementById('pdpQty');
    const quantity = qtyInput ? (parseInt(qtyInput.value) || 1) : 1;

    btn.disabled = true;
    btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span><span>${redirectingText}</span>`;

    const requestPayload = { quantity: quantity };
    if (selectedVariantId) {
        requestPayload.variant_id = selectedVariantId;
    }

    fetch(`{{ url('/cart/add') }}/${productId}`, {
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
        if (!response.ok || !data.success) {
            throw new Error(data.message || 'Error adding product to cart');
        }
        if (typeof window.syncAllProductCartButtons === 'function' && data.cartProductIds) {
            window.syncAllProductCartButtons(data.cartProductIds);
        }
        window.location.href = "{{ route('checkout.index') }}";
    })
    .catch(err => {
        btn.disabled = false;
        const defaultLabel = isAr ? 'اشتري الآن' : (document.documentElement.lang === 'en' ? 'Buy now' : 'Acheter maintenant');
        const arrowClass = isAr ? 'fa-arrow-left ms-2' : 'fa-arrow-right ms-2';
        btn.innerHTML = `<i class="fas fa-shopping-bag me-2"></i><span>${defaultLabel}</span><i class="fas ${arrowClass}"></i>`;

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: isAr ? 'خطأ' : 'Erreur',
                text: err.message || (isAr ? 'تعذر إضافة المنتج إلى السلة' : 'Impossible d\'ajouter le produit au panier')
            });
        } else {
            alert(err.message || 'Impossible d\'ajouter le produit au panier');
        }
    });
}

function copyPdpSku(sku) {
    if (!sku) return;
    const badge = document.getElementById('pdpSkuCopyBtn');
    const icon = document.getElementById('pdpSkuCopyIcon');

    const onSuccess = () => {
        if (badge && icon) {
            badge.classList.add('copied');
            icon.className = 'fas fa-check pdp-sku-copy-icon text-success ms-1';
            setTimeout(() => {
                badge.classList.remove('copied');
                icon.className = 'far fa-copy pdp-sku-copy-icon ms-1';
            }, 1800);
        }
    };

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(sku).then(onSuccess).catch(() => fallbackCopy(sku, onSuccess));
    } else {
        fallbackCopy(sku, onSuccess);
    }
}

function fallbackCopy(text, cb) {
    const temp = document.createElement('textarea');
    temp.value = text;
    temp.style.position = 'fixed';
    temp.style.opacity = '0';
    document.body.appendChild(temp);
    temp.focus();
    temp.select();
    try {
        document.execCommand('copy');
        if (cb) cb();
    } catch (e) {}
    document.body.removeChild(temp);
}

function copyPdpShareLink(url, btn) {
    if (!url) return;
    const onSuccess = () => {
        if (!btn) return;
        const origHtml = btn.innerHTML;
        const isAr = document.documentElement.lang === 'ar';
        const isEn = document.documentElement.lang === 'en';
        const copiedText = isAr ? 'تم النسخ !' : (isEn ? 'Copied !' : 'Copié !');
        btn.innerHTML = `<i class="fas fa-check"></i> <span>${copiedText}</span>`;
        btn.classList.add('is-copied');
        setTimeout(() => {
            btn.innerHTML = origHtml;
            btn.classList.remove('is-copied');
        }, 2000);
    };

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(url).then(onSuccess).catch(() => fallbackCopy(url, onSuccess));
    } else {
        fallbackCopy(url, onSuccess);
    }
}

function pdpNativeShare(title, text, url) {
    if (navigator.share) {
        navigator.share({
            title: title || document.title,
            text: text || '',
            url: url || window.location.href
        }).catch(err => {
            // User cancelled share
        });
    } else {
        const btn = document.getElementById('pdpNativeShareBtn');
        copyPdpShareLink(url, btn);
    }
}

// PDP Dual Sliders (Produits Similaires & Suggestions)
document.addEventListener('DOMContentLoaded', function() {
    function initPdpSliders() {
        if (typeof Swiper === 'undefined') {
            setTimeout(initPdpSliders, 100);
            return;
        }

        const baseSliderConfig = {
            watchSlidesProgress: true,
            grabCursor: true,
            speed: 400,
            touchRatio: 1.1,
            resistanceRatio: 0.85,
            keyboard: {
                enabled: true,
                onlyInViewport: true,
            },
            slidesPerView: 2.45,
            slidesPerGroup: 2,
            spaceBetween: 8,
            breakpoints: {
                0: {
                    slidesPerView: 2.45,
                    slidesPerGroup: 2,
                    spaceBetween: 8,
                },
                480: {
                    slidesPerView: 2.65,
                    slidesPerGroup: 2,
                    spaceBetween: 8,
                },
                640: {
                    slidesPerView: 3.3,
                    slidesPerGroup: 2,
                    spaceBetween: 8,
                },
                768: {
                    slidesPerView: 3.6,
                    slidesPerGroup: 2,
                    spaceBetween: 8,
                },
                992: {
                    slidesPerView: 4.5,
                    slidesPerGroup: 2,
                    spaceBetween: 8,
                },
                1200: {
                    slidesPerView: 5.5,
                    slidesPerGroup: 2,
                    spaceBetween: 8,
                }
            }
        };

        if (document.querySelector('.pdp-related-swiper')) {
            new Swiper('.pdp-related-swiper', Object.assign({}, baseSliderConfig, {
                navigation: {
                    prevEl: '.pdp-swiper-prev-related',
                    nextEl: '.pdp-swiper-next-related',
                },
                pagination: {
                    el: '.pdp-related-pagination',
                    clickable: true,
                    bulletClass: 'cat-swiper-dot',
                    bulletActiveClass: 'cat-swiper-dot-active',
                }
            }));
        }

        if (document.querySelector('.pdp-random-swiper')) {
            new Swiper('.pdp-random-swiper', Object.assign({}, baseSliderConfig, {
                navigation: {
                    prevEl: '.pdp-swiper-prev-random',
                    nextEl: '.pdp-swiper-next-random',
                },
                pagination: {
                    el: '.pdp-random-pagination',
                    clickable: true,
                    bulletClass: 'cat-swiper-dot',
                    bulletActiveClass: 'cat-swiper-dot-active',
                }
            }));
        }
    }

    initPdpSliders();
});

// PDP Collapsible Description
function togglePdpDescription() {
    const wrap = document.getElementById('pdpDescriptionCollapsible');
    const btn = document.getElementById('pdpDescToggleBtn');
    const textEl = document.getElementById('pdpDescToggleText');
    const iconEl = document.getElementById('pdpDescToggleIcon');
    if (!wrap || !btn || !textEl || !iconEl) return;

    const isCollapsed = wrap.classList.contains('is-collapsed');
    const moreText = btn.dataset.textMore;
    const lessText = btn.dataset.textLess;

    if (isCollapsed) {
        wrap.classList.remove('is-collapsed');
        wrap.classList.add('is-expanded');
        btn.setAttribute('aria-expanded', 'true');
        textEl.textContent = lessText;
        iconEl.classList.remove('fa-chevron-down');
        iconEl.classList.add('fa-chevron-up');
    } else {
        wrap.classList.remove('is-expanded');
        wrap.classList.add('is-collapsed');
        btn.setAttribute('aria-expanded', 'false');
        textEl.textContent = moreText;
        iconEl.classList.remove('fa-chevron-up');
        iconEl.classList.add('fa-chevron-down');

        const card = document.getElementById('pdp-full-description');
        if (card) {
            const cardTop = card.getBoundingClientRect().top + window.pageYOffset - 90;
            window.scrollTo({ top: cardTop, behavior: 'smooth' });
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const wrap = document.getElementById('pdpDescriptionCollapsible');
    const content = document.getElementById('pdpDescriptionContent');
    const toggleWrap = document.getElementById('pdpDescToggleWrap');

    if (wrap && content && toggleWrap) {
        // If content is already short, don't collapse and hide the toggle button
        if (content.scrollHeight <= 600) {
            wrap.classList.remove('is-collapsed');
            wrap.classList.add('is-expanded');
            toggleWrap.style.display = 'none';
        }
    }

    // When clicking "Voir la fiche complète" link from the top short desc snippet, auto-expand
    document.querySelectorAll('a[href="#pdp-full-description"]').forEach(function(link) {
        link.addEventListener('click', function() {
            if (wrap && wrap.classList.contains('is-collapsed')) {
                const btn = document.getElementById('pdpDescToggleBtn');
                const textEl = document.getElementById('pdpDescToggleText');
                const iconEl = document.getElementById('pdpDescToggleIcon');
                wrap.classList.remove('is-collapsed');
                wrap.classList.add('is-expanded');
                if (btn && textEl && iconEl) {
                    btn.setAttribute('aria-expanded', 'true');
                    textEl.textContent = btn.dataset.textLess;
                    iconEl.classList.remove('fa-chevron-down');
                    iconEl.classList.add('fa-chevron-up');
                }
            }
        });
    });
});
</script>
@endpush
