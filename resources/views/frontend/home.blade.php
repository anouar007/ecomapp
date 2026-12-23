@extends('layouts.frontend')

@section('meta_title', setting('app_name', 'Solina Gallery') . ' — ' . __('Objets décoratifs & Art de la table au Maroc'))
@section('meta_description', __('Solina Gallery : l’art de sublimer votre intérieur. Objets décoratifs d’exception, cloches en verre gravé, sculptures en laiton et art de la table raffiné. Livraison partout au Maroc et paiement à la livraison.'))

@section('content')
@php
    $allProducts = collect($featuredProducts ?? []);
    $bestsellerSignature = $allProducts->take(5)->values();
    $noveltySelection = $allProducts->slice(5, 3)->values();

    $featuredTabCats = $allProducts
        ->map(fn($p) => $p->productCategory)
        ->filter()
        ->unique('id')
        ->take(4)
        ->values();
@endphp

{{-- =========================================================================
     1. EDITORIAL HERO SECTION
     ========================================================================= --}}
<section class="solina-hero">
    <div class="solina-hero-media">
        <img src="{{ asset('images/solina/hero-editorial.jpg') }}"
             alt="{{ __('Solina Gallery — Objets décoratifs & Art de la table') }}"
             fetchpriority="high">
    </div>
    <div class="solina-hero-scrim" aria-hidden="true"></div>

    <div class="solina-hero-inner">
        <div class="clk-wrap">
            <div class="solina-hero-copy">
                <span class="solina-hero-eyebrow">{{ __('Maison de Décoration · Maroc') }}</span>
                <h1 class="solina-hero-title">
                    {!! __('L’art de <em>sublimer</em> votre intérieur.') !!}
                </h1>
                <p class="solina-hero-sub">
                    {{ __('Objets décoratifs & Art de la table') }}
                </p>
                <div class="solina-hero-actions">
                    <a href="{{ route('shop.index') }}" class="solina-btn-primary">
                        <span>{{ __('Découvrir la collection') }}</span>
                        <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </a>
                    <a href="#bestsellers" class="solina-btn-outline">
                        <span>{{ __('Nos Best-sellers') }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="solina-hero-caption">
        <span class="solina-hero-caption-dot" aria-hidden="true"></span>
        <div>
            <strong>{{ __('Collection Signature') }}</strong>
            <span>{{ __('Verre gravé, laiton doré & métal argenté') }}</span>
        </div>
    </div>
</section>

{{-- =========================================================================
     2. 3-PILLAR REASSURANCE BAR
     ========================================================================= --}}
@include('frontend.partials.trust_strip')

{{-- =========================================================================
     3. NOS BEST-SELLERS (Signature 3 + 2 Gallery Bento Grid)
     ========================================================================= --}}
<section class="solina-bestsellers-section" id="bestsellers">
    <div class="clk-wrap">
        <div class="solina-sec-header-wrap">
            <span class="solina-sec-kicker">{{ __('Pièces Iconiques') }}</span>
            <div class="solina-sec-head">
                <h2 class="solina-sec-title">{{ setting('home_section_featured_title', __('Nos Best-sellers')) }}</h2>
            </div>
            <p class="solina-sec-sub">{{ __('Les créations les plus prisées par nos clients pour habiller tables et consoles') }}</p>
        </div>

        @if($featuredTabCats->count() > 1)
            <div class="solina-filter-pills" role="tablist" aria-label="{{ __('Filtrer par collection') }}">
                <button type="button" class="solina-filter-pill is-active" data-solina-filter="all">{{ __('Sélection Signature') }}</button>
                @foreach($featuredTabCats as $tCat)
                    <button type="button" class="solina-filter-pill" data-solina-filter="cat-{{ $tCat->id }}">{{ $tCat->name }}</button>
                @endforeach
            </div>
        @endif

        <div class="solina-bento-bestsellers" id="solinaFeaturedGrid">
            @foreach($allProducts as $idx => $product)
                @php
                    $defaultHidden = ($idx >= 5);
                @endphp
                <div class="solina-bento-col"
                     data-solina-cat="cat-{{ $product->category_id }}"
                     data-solina-signature="{{ $idx < 5 ? '1' : '0' }}"
                     @if($defaultHidden) style="display: none;" @endif>
                    @include('frontend.partials.product_card_slider', [
                        'product' => $product,
                    ])
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- =========================================================================
     4. CURATED COLLECTIONS / NOS UNIVERS
     ========================================================================= --}}
<section class="solina-univers-section" id="collections">
    <div class="clk-wrap">
        <div class="solina-sec-header-wrap">
            <span class="solina-sec-kicker">{{ __('Univers Décoratifs') }}</span>
            <div class="solina-sec-head">
                <h2 class="solina-sec-title">{{ __('Nos Collections') }}</h2>
            </div>
            <p class="solina-sec-sub">{{ __('Explorez nos collections pensées pour conjuguer éclat, noblesse et art de recevoir') }}</p>
        </div>

        <div class="solina-univers-grid is-dynamic">
            @foreach($collections as $col)
            <a href="{{ $col['url'] }}" class="solina-univers-card">
                <img src="{{ $col['image'] }}" alt="{{ $col['name'] }}" loading="lazy">
                <div class="solina-univers-overlay">
                    <span class="solina-univers-tag">{{ $col['count'] }} {{ $col['count'] === 1 ? __('pièce') : __('pièces') }}</span>
                    <h3 class="solina-univers-title">{{ $col['name'] }}</h3>
                    <span class="solina-univers-link">{{ __('Découvrir') }} <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
                </div>
            </a>
            @endforeach
        </div>
    </div>
</section>

{{-- =========================================================================
     5. NOUVELLES CRÉATIONS (3 Complementary Pieces)
     ========================================================================= --}}
@if($noveltySelection->isNotEmpty())
<section class="solina-novelties-section">
    <div class="clk-wrap">
        <div class="solina-sec-header-wrap">
            <span class="solina-sec-kicker">{{ __('Éditions Récentes') }}</span>
            <div class="solina-sec-head">
                <h2 class="solina-sec-title">{{ __('Nouvelles Créations') }}</h2>
            </div>
        </div>

        <div class="solina-products-grid-3">
            @foreach($noveltySelection as $product)
                <div>
                    @include('frontend.partials.product_card_slider', ['product' => $product])
                </div>
            @endforeach
        </div>

        <div class="text-center mt-5">
            <a href="{{ route('shop.index') }}" class="solina-btn-outline">
                <span>{{ __('Explorer toute la boutique') }}</span>
                <i class="fas fa-arrow-right" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</section>
@endif

{{-- =========================================================================
     6. LUXURY ATELIER & SAVOIR-FAIRE BANNER
     ========================================================================= --}}
<section class="solina-atelier-banner">
    <div class="clk-wrap">
        <div class="solina-atelier-inner">
            <div>
                <span class="solina-atelier-eyebrow">{{ __('Savoir-Faire & Finitions') }}</span>
                <h2 class="solina-atelier-title">{{ __('Des pièces pensées pour traverser le temps') }}</h2>
                <p class="solina-atelier-desc">
                    {{ __('Chaque création Solina Gallery associe la chaleur du laiton patiné, la finesse du verre gravé et l’éclat du métal argenté pour composer des tables et intérieurs d’exception.') }}
                </p>
                <div class="mt-4">
                    <a href="{{ route('shop.index') }}" class="solina-btn-outline" style="border-color: rgba(212,181,126,0.55); color: #FAF7F2; background: transparent;">
                        <span>{{ __('Parcourir le catalogue') }}</span>
                        <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </div>

            <div class="solina-atelier-pillars">
                <div class="solina-atelier-pillar">
                    <i class="fas fa-gem" aria-hidden="true"></i>
                    <div>
                        <strong>{{ __('Matériaux Nobles') }}</strong>
                        <span>{{ __('Verre gravé, laiton doré, travertin & finitions argentées') }}</span>
                    </div>
                </div>
                <div class="solina-atelier-pillar">
                    <i class="fas fa-gift" aria-hidden="true"></i>
                    <div>
                        <strong>{{ __('Protection & Écrin Soigné') }}</strong>
                        <span>{{ __('Conditionnement sécurisé adapté aux pièces délicates') }}</span>
                    </div>
                </div>
                <div class="solina-atelier-pillar">
                    <i class="fas fa-award" aria-hidden="true"></i>
                    <div>
                        <strong>{{ __('Sélection Exclusive') }}</strong>
                        <span>{{ __('Éditions choisies pour magnifier l’art de recevoir') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- =========================================================================
     7. EDITORIAL BRAND STORY / LA MAISON SOLINA
     ========================================================================= --}}
<section class="solina-story-section">
    <div class="clk-wrap">
        <div class="solina-story-box">
            <div class="solina-story-media">
                <img src="{{ asset('images/solina/univers-cadeaux.jpg') }}" alt="{{ __('L’esprit Solina Gallery') }}" loading="lazy">
            </div>
            <div class="solina-story-content">
                <span class="solina-story-eyebrow">{{ __('La Maison Solina Gallery') }}</span>
                <h2 class="solina-story-title">{{ __('L’élégance intemporelle dans chaque détail') }}</h2>
                <p class="solina-story-text">
                    {{ __('Née d’une passion pour les beaux objets et l’art de la table, Solina Gallery réunit des pièces à l’allure sculpturale qui dialoguent harmonieusement avec les intérieurs contemporains comme classiques à travers tout le Maroc.') }}
                </p>
                <div>
                    <a href="{{ route('about') }}" class="solina-btn-primary">
                        <span>{{ __('Découvrir notre maison') }}</span>
                        <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- =========================================================================
     8. PAROLES DE CLIENTS (Client Testimonials)
     ========================================================================= --}}
<section class="solina-reviews-section">
    <div class="clk-wrap">
        <div class="solina-sec-header-wrap">
            <span class="solina-sec-kicker">{{ __('Avis Vérifiés') }}</span>
            <div class="solina-sec-head">
                <h2 class="solina-sec-title">{{ __('Ils ont sublimé leur intérieur') }}</h2>
            </div>
        </div>

        <div class="solina-reviews-grid">
            <article class="solina-review-card">
                <div>
                    <div class="solina-review-stars" aria-label="5 sur 5 étoiles">★★★★★</div>
                    <p class="solina-review-quote">« La cloche en verre gravé est encore plus raffinée en vrai. Emballage irréprochable et livraison en 24h à Casablanca. »</p>
                </div>
                <div class="solina-review-author">
                    <strong>Salma B.</strong>
                    <span>Casablanca</span>
                </div>
            </article>

            <article class="solina-review-card">
                <div>
                    <div class="solina-review-stars" aria-label="5 sur 5 étoiles">★★★★★</div>
                    <p class="solina-review-quote">« J’ai commandé le présentoir double coupelles et le porte-couverts pour recevoir : des finitions lourdes et vraiment luxueuses. »</p>
                </div>
                <div class="solina-review-author">
                    <strong>Nadia K.</strong>
                    <span>Rabat</span>
                </div>
            </article>

            <article class="solina-review-card">
                <div>
                    <div class="solina-review-stars" aria-label="5 sur 5 étoiles">★★★★★</div>
                    <p class="solina-review-quote">« La statuette golfeur trône dans mon bureau. Très belle patine du laiton et un service client d’une grande courtoisie. »</p>
                </div>
                <div class="solina-review-author">
                    <strong>Youssef M.</strong>
                    <span>Marrakech</span>
                </div>
            </article>
        </div>
    </div>
</section>

{{-- =========================================================================
     9. CERCLE PRIVÉ NEWSLETTER
     ========================================================================= --}}
<section class="solina-newsletter-section">
    <div class="clk-wrap">
        <span class="solina-sec-kicker">{{ __('Cercle Privé Solina') }}</span>
        <h2 class="solina-sec-title">{{ __('Recevez nos nouvelles pièces en avant-première') }}</h2>
        <p class="solina-sec-sub">
            {{ __('Inscrivez-vous pour découvrir nos arrivages exclusifs et inspirations art de vivre.') }}
        </p>

        <form action="{{ route('newsletter.subscribe') }}" method="POST" class="solina-newsletter-form">
            @csrf
            <label for="solinaNewsletterEmail" class="visually-hidden">{{ __('Votre adresse email') }}</label>
            <input type="email" id="solinaNewsletterEmail" name="email" placeholder="{{ __('Votre adresse e-mail') }}" required>
            <button type="submit">{{ __('S’inscrire') }}</button>
        </form>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const grid = document.getElementById('solinaFeaturedGrid');
    const filterButtons = document.querySelectorAll('[data-solina-filter]');
    const gridCols = document.querySelectorAll('#solinaFeaturedGrid .solina-bento-col');

    if (grid && filterButtons.length && gridCols.length) {
        filterButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const target = btn.getAttribute('data-solina-filter');
                filterButtons.forEach(function (b) { b.classList.remove('is-active'); });
                btn.classList.add('is-active');

                if (target === 'all') {
                    grid.classList.remove('is-filtered');
                    gridCols.forEach(function (col) {
                        col.style.display = col.getAttribute('data-solina-signature') === '1' ? '' : 'none';
                    });
                } else {
                    grid.classList.add('is-filtered');
                    gridCols.forEach(function (col) {
                        col.style.display = col.getAttribute('data-solina-cat') === target ? '' : 'none';
                    });
                }
            });
        });
    }
});
</script>
@endpush
