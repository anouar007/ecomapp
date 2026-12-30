@extends('layouts.frontend')

@section('meta_title', __('About') . ' — ' . setting('app_name', 'cameralik'))
@section('meta_description', setting('app_description', 'cameralik : La technologie au service de la créativité. Votre expert en matériel photo, vidéo, caméras, objectifs, éclairage studio et accessoires au Maroc.'))

@section('json_ld')
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "AboutPage",
  "name": "{{ addslashes(setting('app_name', 'cameralik')) }}",
  "description": "La technologie au service de la créativité. Votre expert en équipements photo et vidéo au Maroc.",
  "url": "{{ route('about') }}",
  "mainEntity": {
    "@type": "Store",
    "name": "{{ addslashes(setting('app_name', 'cameralik')) }}",
    "image": "{{ asset('images/camera/about_showroom.jpg') }}",
    "telephone": "+212629035777",
    "email": "contact@cameralik.com",
    "address": {
      "@type": "PostalAddress",
      "streetAddress": "01 Rue 102, Hay Wiam, Al Oulfa",
      "addressLocality": "Casablanca",
      "postalCode": "20220",
      "addressCountry": "MA"
    },
    "openingHoursSpecification": {
      "@type": "OpeningHoursSpecification",
      "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"],
      "opens": "09:30",
      "closes": "19:30"
    }
  }
}
</script>
@endsection

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $appName = setting('app_name', 'cameralik');
    $arrow = $isAr ? 'fa-arrow-left' : 'fa-arrow-right';
@endphp

{{-- 1. Intro --}}
<section class="clk-hero">
    <div class="clk-wrap clk-hero-grid">
        <div>
            <div class="clk-eyebrow"><i></i> {{ __('Photo · Vidéo · Son') }}</div>
            <h1 class="long">
                @if($isAr)
                    التكنولوجيا في خدمة الإبداع.
                @else
                    La technologie au service de la créativité.
                @endif
            </h1>
            <p>
                @if($isAr)
                    خبيركم في معدات التصوير الفوتوغرافي والفيديو بالمغرب. نختار المعدات بعناية ونرافق المصورين وصناع المحتوى في كل مراحل مشاريعهم.
                @else
                    Votre expert en équipements photo et vidéo au Maroc. Nous sélectionnons le matériel avec soin et accompagnons photographes, vidéastes et créateurs à chaque étape de leurs projets.
                @endif
            </p>
            <div class="clk-cta">
                <a class="clk-btn primary" href="{{ route('shop.index') }}">
                    <span>{{ __('Explorer le catalogue') }}</span>
                    <i class="fas {{ $arrow }}" aria-hidden="true"></i>
                </a>
                <a class="clk-btn secondary" href="{{ route('contact') }}">{{ __('Demander conseil') }}</a>
            </div>
        </div>
        <div class="clk-media" style="aspect-ratio: 5 / 4;">
            <img src="{{ asset('images/camera/about_showroom.jpg') }}" alt="{{ $appName }}" width="600" height="480" onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';">
        </div>
    </div>

    <div class="clk-wrap clk-strip">
        <div class="clk-strip-row">
            <span><i class="fas fa-truck-fast" aria-hidden="true"></i>{{ __('Livraison rapide partout au Maroc') }}</span>
            <span><i class="fab fa-whatsapp" aria-hidden="true"></i>{{ __('Conseil avant achat') }}</span>
            <span><i class="fas fa-camera" aria-hidden="true"></i>{{ __('Sony, Canon, DJI, Godox…') }}</span>
            <span><i class="fas fa-file-invoice" aria-hidden="true"></i>{{ __('Facture avec ICE & TVA') }}</span>
        </div>
    </div>
</section>

{{-- 2. Commitment --}}
<section class="clk-section">
    <div class="clk-wrap clk-split top">
        <div>
            <div class="clk-kicker">{{ __('Notre engagement') }}</div>
            <h2 class="clk-h2">
                @if($isAr)
                    أدوات دقيقة لمشاريع استثنائية.
                @else
                    Des équipements de précision pour des projets percutants.
                @endif
            </h2>
        </div>
        <div>
            <div class="clk-body">
                @if($isAr)
                    <p><strong>في {{ $appName }}، نلتزم بتقديم تشكيلة مختارة بعناية من معدات التصوير الفوتوغرافي والفيديو عالية الجودة.</strong></p>
                    <p>سواء كنتم هواة أو محترفين، تضم مجموعتنا أفضل الكاميرات والعدسات والإضاءة والملحقات لإثراء تجربتكم الإبداعية.</p>
                @else
                    <p><strong>Chez {{ $appName }}, nous sélectionnons des équipements photo et vidéo haut de gamme qui répondent aux standards les plus exigeants.</strong></p>
                    <p>Amateur passionné ou professionnel, vous trouverez des boîtiers récents, des optiques de précision, de l’éclairage et les accessoires qui comptent vraiment sur un tournage.</p>
                @endif
            </div>
            <ul class="clk-checks mt-4">
                <li>{{ __('Matériel neuf et scellé') }}</li>
                <li>{{ __('Facturation conforme ICE & TVA') }}</li>
                <li>{{ __('Conseil et support sur WhatsApp') }}</li>
            </ul>
        </div>
    </div>
</section>

{{-- 3. Services --}}
<section class="clk-section flush-top" id="services">
    <div class="clk-wrap">
        <div class="clk-section-head">
            <div>
                <div class="clk-kicker">{{ __('Accompagnement') }}</div>
                <h2 class="clk-h2">{{ __('Un service sur mesure.') }}</h2>
            </div>
        </div>
        <div class="clk-features four">
            <div class="clk-feature">
                <div class="icon"><i class="fas fa-comments" aria-hidden="true"></i></div>
                <h3>{{ __('Conseil') }}</h3>
                <p>{{ __('Nous vous aidons à composer le setup adapté à votre usage et à votre budget.') }}</p>
            </div>
            <div class="clk-feature">
                <div class="icon"><i class="fas fa-sliders" aria-hidden="true"></i></div>
                <h3>{{ __('Setup complet') }}</h3>
                <p>{{ __('Boîtier, optique, son et lumière : on vous aide à réunir ce qui va ensemble.') }}</p>
            </div>
            <div class="clk-feature">
                <div class="icon"><i class="fas fa-box-open" aria-hidden="true"></i></div>
                <h3>{{ __('Neuf & occasion vérifiée') }}</h3>
                <p>{{ __('Du matériel neuf et de l’occasion inspectée par nos techniciens.') }}</p>
            </div>
            <div class="clk-feature">
                <div class="icon"><i class="fas fa-truck-fast" aria-hidden="true"></i></div>
                <h3>{{ __('Livraison sécurisée') }}</h3>
                <p>{{ __('Emballage renforcé et livraison rapide partout au Maroc.') }}</p>
            </div>
        </div>
    </div>
</section>

{{-- 4. Numbers --}}
<section class="clk-section flush-top">
    <div class="clk-wrap">
        <div class="clk-stats">
            <div class="clk-stat"><div class="n">5 000+</div><div class="l">{{ __('Créateurs et studios équipés') }}</div></div>
            <div class="clk-stat"><div class="n">1 000+</div><div class="l">{{ __('Références en catalogue') }}</div></div>
            <div class="clk-stat"><div class="n">{{ __('Rapide') }}</div><div class="l">{{ __('Livraison partout au Maroc') }}</div></div>
            <div class="clk-stat"><div class="n">4.9/5</div><div class="l">{{ __('Note moyenne de nos clients') }}</div></div>
        </div>
    </div>
</section>

{{-- 5. Brands --}}
<section class="clk-section">
    <div class="clk-wrap">
        <div class="clk-section-head">
            <div>
                <div class="clk-kicker">{{ __('Marques') }}</div>
                <h2 class="clk-h2">{{ __('Les marques que nous distribuons.') }}</h2>
            </div>
            <a class="clk-see" href="{{ route('shop.index') }}">
                <span>{{ __('Voir le catalogue') }}</span>
                <i class="fas {{ $arrow }}" aria-hidden="true"></i>
            </a>
        </div>
        <div class="clk-brands">
            @foreach(['Sony', 'Canon', 'Nikon', 'Fujifilm', 'DJI', 'Amaran', 'Aputure', 'Manbily', 'Feelworld', 'Nicefoto', 'Ambitful', 'Neewer'] as $brandName)
                <a href="{{ route('shop.index', ['q' => $brandName]) }}" class="text-decoration-none"><span class="d-block h-100">{{ $brandName }}</span></a>
            @endforeach
        </div>
    </div>
</section>

{{-- 6. Closing banner --}}
<section class="clk-section flush-top">
    <div class="clk-wrap">
        <div class="clk-banner">
            <div>
                <div class="clk-kicker">{{ __('Votre prochain tournage') }}</div>
                <h2>{{ $isAr ? 'لنضبط معداتك معاً.' : 'Construisons votre setup ensemble.' }}</h2>
                <p>{{ __('Venez tester le matériel ou demandez un devis : réponse sous 2h avec facture proforma.') }}</p>
            </div>
            <div class="clk-banner-actions">
                <a class="clk-btn primary" href="{{ route('contact') }}#contactForm">{{ __('Demander un devis') }}</a>
                <a class="clk-btn" href="{{ route('shop.index') }}">{{ __('Voir le catalogue') }}</a>
            </div>
        </div>
    </div>
</section>

@endsection
