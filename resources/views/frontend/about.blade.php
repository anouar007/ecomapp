@extends('layouts.frontend')

@section('meta_title', __('À propos') . ' — ' . setting('app_name', 'Solina Gallery'))
@section('meta_description', __('Solina Gallery : objets décoratifs d’exception, sculptures et art de la table raffiné au Maroc.'))

@section('json_ld')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'AboutPage',
    'name' => setting('app_name', 'Solina Gallery'),
    'url' => route('about'),
    'mainEntity' => [
        '@type' => 'Store',
        'name' => setting('app_name', 'Solina Gallery'),
        'image' => asset('images/solina/hero-editorial.jpg'),
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Casablanca', 'addressCountry' => 'MA'],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endsection

@section('content')
@php $arrow = app()->getLocale() === 'ar' ? 'fa-arrow-left' : 'fa-arrow-right'; @endphp

{{-- 1. La maison --}}
<section class="solina-story-section">
    <div class="clk-wrap">
        <div class="solina-story-box">
            <div class="solina-story-media">
                <img src="{{ asset('images/solina/hero-editorial.jpg') }}" alt="{{ __('L’esprit Solina Gallery') }}" fetchpriority="high">
            </div>
            <div class="solina-story-content">
                <span class="solina-story-eyebrow">{{ __('La Maison Solina Gallery') }}</span>
                <h1 class="solina-story-title">{{ __('L’élégance intemporelle dans chaque détail') }}</h1>
                <p class="solina-story-text">{{ __('Née d’une passion pour les beaux objets et l’art de la table, Solina Gallery réunit des pièces à l’allure sculpturale qui dialoguent harmonieusement avec les intérieurs contemporains comme classiques à travers tout le Maroc.') }}</p>
                <div>
                    <a href="{{ route('shop.index') }}" class="solina-btn-primary">
                        <span>{{ __('Découvrir la collection') }}</span>
                        <i class="fas {{ $arrow }}" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 2. Savoir-faire --}}
<section class="solina-atelier-banner">
    <div class="clk-wrap">
        <div class="solina-atelier-inner">
            <div>
                <span class="solina-atelier-eyebrow">{{ __('Savoir-Faire & Finitions') }}</span>
                <h2 class="solina-atelier-title">{{ __('Des pièces pensées pour traverser le temps') }}</h2>
                <p class="solina-atelier-desc">{{ __('Chaque création Solina Gallery associe la chaleur du laiton patiné, la finesse du verre gravé et l’éclat du métal argenté pour composer des tables et intérieurs d’exception.') }}</p>
            </div>
            <div class="solina-atelier-pillars">
                @foreach([
                    ['fa-gem', 'Matériaux Nobles', 'Verre gravé, laiton doré, travertin & finitions argentées'],
                    ['fa-gift', 'Protection & Écrin Soigné', 'Conditionnement sécurisé adapté aux pièces délicates'],
                    ['fa-award', 'Sélection Exclusive', 'Éditions choisies pour magnifier l’art de recevoir'],
                ] as [$icon, $title, $text])
                <div class="solina-atelier-pillar">
                    <i class="fas {{ $icon }}" aria-hidden="true"></i>
                    <div>
                        <strong>{{ __($title) }}</strong>
                        <span>{{ __($text) }}</span>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- 3. Univers --}}
<section class="solina-univers-section">
    <div class="clk-wrap">
        <div class="solina-sec-header-wrap">
            <span class="solina-sec-kicker">{{ __('Univers Décoratifs') }}</span>
            <div class="solina-sec-head">
                <h2 class="solina-sec-title">{{ __('Nos Collections') }}</h2>
            </div>
        </div>
        <div class="solina-univers-grid">
            @foreach([
                ['cloches-et-presentoirs', 'univers-table', 'Réception & Pâtisserie', 'Cloches & Présentoirs'],
                ['sculptures-et-statuettes', 'univers-sculptures', 'Pièces de Caractère', 'Sculptures & Objets'],
                ['art-de-la-table', 'univers-cadeaux', 'Service Raffiné', 'Art de la Table'],
            ] as [$slug, $image, $tag, $name])
            <a href="{{ route('shop.index', ['category' => $slug]) }}" class="solina-univers-card">
                <img src="{{ asset('images/solina/' . $image . '.jpg') }}" alt="{{ __($name) }}" loading="lazy">
                <div class="solina-univers-overlay">
                    <span class="solina-univers-tag">{{ __($tag) }}</span>
                    <h3 class="solina-univers-title">{{ __($name) }}</h3>
                    <span class="solina-univers-link">{{ __('Découvrir') }} <i class="fas {{ $arrow }}" aria-hidden="true"></i></span>
                </div>
            </a>
            @endforeach
        </div>
    </div>
</section>

{{-- 4. Engagements --}}
@include('frontend.partials.trust_strip')

{{-- 5. Contact --}}
<section class="solina-newsletter-section">
    <div class="clk-wrap">
        <span class="solina-sec-kicker">{{ __('Service Client') }}</span>
        <h2 class="solina-sec-title">{{ __('Une question sur une pièce ?') }}</h2>
        <p class="solina-sec-sub">{{ __('Écrivez-nous, nous vous aidons à choisir.') }}</p>
        <div class="mt-4">
            <a href="{{ route('contact') }}" class="solina-btn-primary">
                <span>{{ __('Nous contacter') }}</span>
                <i class="fas {{ $arrow }}" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</section>
@endsection
