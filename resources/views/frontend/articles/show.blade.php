@extends('layouts.frontend')

@section('meta_type', 'article')
@section('meta_title', $article->seo_title . ' | ' . setting('app_name', 'WINA SHOP'))
@section('meta_description', $article->seo_description)
@section('meta_keywords', $article->meta_keywords ?: $article->tags)
@section('meta_image', $article->image_url)
@section('meta_url', route('articles.public.show', $article->slug))
@section('canonical_url', route('articles.public.show', $article->slug))

@section('content')
@php
    $shareUrl = route('articles.public.show', $article->slug);
    $shareTitle = $article->title;
    $pubDate = ($article->published_at ?? $article->created_at);
    $jsonLdArticle = [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $article->title,
        'description' => $article->seo_description,
        'image' => [$article->image_url],
        'datePublished' => $pubDate?->toAtomString(),
        'dateModified' => $article->updated_at?->toAtomString(),
        'author' => [
            '@type' => 'Organization',
            'name' => setting('app_name', 'WINA SHOP'),
        ],
        'publisher' => [
            '@type' => 'Organization',
            'name' => setting('app_name', 'WINA SHOP'),
            'logo' => [
                '@type' => 'ImageObject',
                'url' => site_logo_url('header'),
            ],
        ],
        'mainEntityOfPage' => [
            '@type' => 'WebPage',
            '@id' => $shareUrl,
        ],
    ];
    if ($article->review_rating && $article->products->isNotEmpty()) {
        $firstProd = $article->products->first();
        $jsonLdArticle['about'] = [
            '@type' => 'Product',
            'name' => html_entity_decode((string) $firstProd->name, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'image' => $firstProd->thumbnail,
            'url' => route('shop.show', $firstProd->slug ?: $firstProd->id),
        ];
        $jsonLdArticle['review'] = [
            '@type' => 'Review',
            'reviewRating' => [
                '@type' => 'Rating',
                'ratingValue' => number_format((float) $article->review_rating, 1, '.', ''),
                'bestRating' => '5',
                'worstRating' => '1',
            ],
            'author' => [
                '@type' => 'Organization',
                'name' => setting('app_name', 'WINA SHOP'),
            ],
        ];
    }
    $jsonLdBreadcrumb = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Articles', 'item' => route('articles.public.index')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $article->title, 'item' => $shareUrl],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($jsonLdArticle, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($jsonLdBreadcrumb, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

{{-- Reading Progress Bar --}}
<div id="articleReadingProgress" class="art-progress-bar"></div>

<section class="art-show-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                {{-- Breadcrumb --}}
                <nav aria-label="breadcrumb" class="art-show-breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Accueil</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('articles.public.index') }}">Articles</a></li>
                        @if($article->category)
                            <li class="breadcrumb-item"><a href="{{ route('articles.public.index', ['category' => $article->category]) }}">{{ $article->category }}</a></li>
                        @endif
                        <li class="breadcrumb-item active" aria-current="page">{{ \Illuminate\Support\Str::limit($article->title, 45) }}</li>
                    </ol>
                </nav>

                @if(!$article->is_published)
                    <div class="alert alert-warning rounded-3 mb-3">
                        <i class="fas fa-eye-slash me-2"></i><strong>Mode prévisualisation :</strong> Cet article est actuellement en brouillon et n'est pas visible par les clients.
                    </div>
                @endif

                <article class="art-show-card">
                    {{-- Cover Image --}}
                    <div class="art-show-media">
                        <img src="{{ $article->image_url }}"
                             alt="{{ $article->title }}"
                             class="art-show-img">
                    </div>

                    <div class="art-show-body">
                        {{-- Meta Header --}}
                        <div class="art-show-meta">
                            @if($article->category)
                                <a href="{{ route('articles.public.index', ['category' => $article->category]) }}" class="art-show-cat-badge">
                                    {{ $article->category }}
                                </a>
                            @endif
                            <span class="art-show-meta-item">
                                <i class="far fa-calendar-alt"></i>{{ $pubDate?->format('d/m/Y') }}
                            </span>
                            <span class="art-show-meta-dot" aria-hidden="true">·</span>
                            <span class="art-show-meta-item">
                                <i class="far fa-clock"></i>{{ $article->reading_time }} min de lecture
                            </span>
                            <span class="art-show-meta-dot" aria-hidden="true">·</span>
                            <span class="art-show-meta-item">
                                <i class="far fa-eye"></i>{{ number_format($article->views_count, 0, ',', ' ') }} vues
                            </span>
                        </div>

                        <h1 class="art-show-title">{{ $article->title }}</h1>

                        @if($article->excerpt)
                            <p class="art-show-excerpt">{{ $article->excerpt }}</p>
                        @endif

                        {{-- Auto-generated Table of Contents (shown when >= 2 headings exist) --}}
                        <div id="articleTocBox" class="art-toc d-none">
                            <div class="art-toc-title">
                                <i class="fas fa-list-ul"></i>
                                <span>Dans cet article</span>
                            </div>
                            <ul id="articleTocList" class="art-toc-list"></ul>
                        </div>

                        {{-- Article Body --}}
                        <div class="article-prose" id="articleProseBody">
                            {!! $article->content !!}
                        </div>

                        {{-- Product Review Verdict & Pros/Cons --}}
                        @if($article->review_rating || !empty($article->pros_list) || !empty($article->cons_list))
                            <div class="art-verdict-box">
                                <div class="art-verdict-header">
                                    <div>
                                        <span class="art-verdict-eyebrow">VERDICT WINA SHOP</span>
                                        <h3 class="art-verdict-title">Note &amp; Évaluation du test</h3>
                                    </div>
                                    @if($article->review_rating)
                                        <div class="art-verdict-score">
                                            <span class="art-verdict-num">{{ number_format((float) $article->review_rating, 1) }}</span>
                                            <span class="art-verdict-max">/ 5</span>
                                        </div>
                                    @endif
                                </div>

                                @if(!empty($article->pros_list) || !empty($article->cons_list))
                                    <div class="art-verdict-cols">
                                        @if(!empty($article->pros_list))
                                            <div class="art-verdict-col is-pros">
                                                <div class="art-verdict-col-title"><i class="fas fa-check-circle"></i> Points forts</div>
                                                <ul>
                                                    @foreach($article->pros_list as $pro)
                                                        <li>{{ $pro }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                        @if(!empty($article->cons_list))
                                            <div class="art-verdict-col is-cons">
                                                <div class="art-verdict-col-title"><i class="fas fa-exclamation-circle"></i> Points faibles</div>
                                                <ul>
                                                    @foreach($article->cons_list as $con)
                                                        <li>{{ $con }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- Tested / Linked Products --}}
                        @if($article->products->isNotEmpty())
                            <div class="art-tested-products">
                                <div class="art-tested-heading">
                                    <i class="fas fa-box-open"></i>
                                    <span>{{ $article->products->count() > 1 ? 'Produits testés dans cet article' : 'Produit testé dans cet article' }}</span>
                                </div>
                                <div class="art-tested-grid">
                                    @foreach($article->products as $prod)
                                        @php $prodName = html_entity_decode((string) $prod->name, ENT_QUOTES | ENT_HTML5, 'UTF-8'); @endphp
                                        <a href="{{ route('shop.show', $prod->slug ?: $prod->id) }}" class="art-tested-card">
                                            <div class="art-tested-media">
                                                <img src="{{ $prod->thumbnail }}" alt="{{ $prodName }}" loading="lazy">
                                            </div>
                                            <div class="art-tested-info">
                                                <div class="art-tested-name">{{ $prodName }}</div>
                                                <div class="art-tested-price">{{ number_format((float) $prod->price, 0, ',', ' ') }} DH</div>
                                            </div>
                                            <span class="art-tested-cta">Voir <i class="fas fa-arrow-right"></i></span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Tags --}}
                        @if(!empty($article->tags_array))
                            <div class="art-show-tags">
                                <span class="art-show-tags-label"><i class="fas fa-tags"></i> Tags :</span>
                                @foreach($article->tags_array as $tag)
                                    <a href="{{ route('articles.public.index', ['tag' => $tag]) }}" class="art-show-tag">
                                        #{{ $tag }}
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        {{-- Share Bar --}}
                        <div class="art-share-box">
                            <div class="art-share-info">
                                <div class="art-share-title">Partager cet article</div>
                                <div class="art-share-sub">Copiez le lien pour le partager facilement avec vos contacts</div>
                            </div>
                            <div class="art-share-actions">
                                <button type="button"
                                        class="art-share-btn art-share-copy"
                                        onclick="copyPublicArticleLink(this)">
                                    <i class="fas fa-link"></i>
                                    <span>Copier le lien</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </article>

                {{-- Showroom & Shop CTA Banner --}}
                <div class="art-show-cta">
                    <div class="art-show-cta-copy">
                        <span class="art-show-cta-badge">WINA SHOP CASABLANCA</span>
                        <h3 class="art-show-cta-title">Besoin d'un conseil matériel ou d'un devis ?</h3>
                        <p class="art-show-cta-text">Découvrez notre catalogue pro ou contactez nos experts pour votre projet photo & vidéo.</p>
                    </div>
                    <div class="art-show-cta-actions">
                        <a href="{{ route('shop.index') }}" class="art-show-cta-btn-red">
                            <i class="fas fa-shopping-bag"></i>
                            <span>Voir la boutique</span>
                        </a>
                        <a href="{{ route('contact') }}" class="art-show-cta-btn-outline">
                            <i class="fas fa-headset"></i>
                            <span>Contacter un expert</span>
                        </a>
                    </div>
                </div>

                {{-- Related Articles --}}
                @if($relatedArticles->isNotEmpty())
                    <div class="art-related">
                        <h3 class="art-related-heading">Articles similaires</h3>
                        <div class="art-related-grid">
                            @foreach($relatedArticles as $rel)
                                <a href="{{ route('articles.public.show', $rel->slug) }}" class="art-related-card">
                                    <div class="art-related-media">
                                        <img src="{{ $rel->image_url }}" alt="{{ $rel->title }}" class="art-related-img" loading="lazy">
                                    </div>
                                    <div class="art-related-body">
                                        @if($rel->category)
                                            <div class="art-related-cat">{{ $rel->category }}</div>
                                        @endif
                                        <div class="art-related-title">{{ $rel->title }}</div>
                                        <div class="art-related-date">
                                            <i class="far fa-calendar-alt"></i>{{ ($rel->published_at ?? $rel->created_at)?->format('d/m/Y') }}
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

<style>
.art-progress-bar {
    position: fixed;
    top: 0;
    left: 0;
    height: 3.5px;
    width: 0%;
    background: #e61e24;
    z-index: 9999;
    transition: width 0.08s linear;
}
.art-show-section {
    background: #f8fafc;
    padding: 36px 0 64px;
}
.art-show-breadcrumb {
    margin-bottom: 20px;
}
.art-show-breadcrumb .breadcrumb {
    font-size: 0.8rem;
}
.art-show-breadcrumb .breadcrumb-item a {
    color: #64748b;
    text-decoration: none;
    transition: color 0.15s ease;
}
.art-show-breadcrumb .breadcrumb-item a:hover {
    color: #0f172a;
}
.art-show-breadcrumb .breadcrumb-item.active {
    color: #0f172a;
    font-weight: 600;
}
.art-show-breadcrumb .breadcrumb-item + .breadcrumb-item::before {
    color: #cbd5e1;
}
.art-show-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
}
.art-show-media {
    width: 100%;
    padding: 24px 28px 0;
    background: #ffffff;
    display: flex;
    justify-content: center;
    align-items: center;
}
.art-show-img {
    width: auto;
    max-width: 100%;
    max-height: 310px;
    height: auto;
    object-fit: contain;
    display: block;
    border-radius: 14px;
    border: 1px solid #e5e7eb;
    box-shadow: 0 6px 20px rgba(15, 23, 42, 0.06);
}
.art-show-body {
    padding: 40px 48px;
}
.art-show-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    margin-bottom: 18px;
}
.art-show-cat-badge {
    display: inline-flex;
    align-items: center;
    padding: 6px 14px;
    border-radius: 999px;
    background: #e61e24;
    color: #ffffff;
    font-size: 0.74rem;
    font-weight: 700;
    line-height: 1.2;
    text-decoration: none;
    transition: background-color 0.15s ease;
}
.art-show-cat-badge:hover {
    background: #c8191e;
    color: #ffffff;
}
.art-show-meta-item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.84rem;
    color: #64748b;
}
.art-show-meta-dot {
    color: #cbd5e1;
}
.art-show-title {
    font-size: clamp(1.45rem, 3vw, 2.15rem);
    font-weight: 800;
    line-height: 1.25;
    letter-spacing: -0.02em;
    color: #0f172a;
    margin: 0 0 18px;
}
.art-show-excerpt {
    font-size: 1.06rem;
    line-height: 1.7;
    color: #475569;
    margin: 0 0 28px;
    padding-bottom: 24px;
    border-bottom: 1px solid #f1f5f9;
}

/* ── Table of Contents ──────────────────────────────────────────────── */
.art-toc {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 20px 22px;
    margin-bottom: 28px;
}
.art-toc-title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.75rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #0f172a;
    margin-bottom: 12px;
}
.art-toc-title i {
    color: #e61e24;
}
.art-toc-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.art-toc-list a {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 0.88rem;
    font-weight: 600;
    color: #334155;
    text-decoration: none;
    transition: color 0.15s ease;
}
.art-toc-list a:hover {
    color: #e61e24;
}
.art-toc-list a i {
    color: #e61e24;
    font-size: 0.78rem;
}

/* ── Article Prose ──────────────────────────────────────────────────── */
.article-prose {
    font-size: 1.02rem;
    line-height: 1.82;
    color: #1e293b;
    margin-bottom: 32px;
}
.article-prose h2 {
    font-size: 1.42rem;
    font-weight: 800;
    letter-spacing: -0.015em;
    color: #0f172a;
    margin: 2rem 0 0.85rem;
    scroll-margin-top: 90px;
}
.article-prose h3 {
    font-size: 1.18rem;
    font-weight: 700;
    color: #0f172a;
    margin: 1.5rem 0 0.65rem;
    scroll-margin-top: 90px;
}
.article-prose p {
    margin-bottom: 1.15rem;
}
.article-prose ul,
.article-prose ol {
    margin-bottom: 1.25rem;
    padding-left: 1.4rem;
}
.article-prose li {
    margin-bottom: 0.5rem;
}
.article-prose blockquote {
    border-left: 4px solid #e61e24;
    background: #f8fafc;
    padding: 18px 22px;
    border-radius: 0 12px 12px 0;
    margin: 1.6rem 0;
    font-style: italic;
    color: #334155;
}
.article-prose img {
    max-width: 100%;
    height: auto;
    border-radius: 12px;
    margin: 1.2rem 0;
}
.article-prose a {
    color: #e61e24;
    font-weight: 600;
}

/* ── Embedded Product Conversion Card inside Article Body ───────────── */
.article-prose .art-embed-card {
    margin: 1.5rem 0;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    box-shadow: 0 6px 20px rgba(15, 23, 42, 0.06);
    overflow: hidden;
    transition: border-color 0.18s ease, box-shadow 0.18s ease, transform 0.18s ease;
}
.article-prose .art-embed-card:hover {
    border-color: #cbd5e1;
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.09);
}
.article-prose .art-embed-link {
    display: flex;
    align-items: center;
    gap: 18px;
    padding: 16px 20px;
    text-decoration: none !important;
    color: inherit !important;
}
.article-prose .art-embed-media {
    width: 88px;
    height: 88px;
    border-radius: 12px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    padding: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.article-prose .art-embed-media img {
    max-width: 100%;
    max-height: 100%;
    width: auto;
    height: auto;
    object-fit: contain;
    margin: 0 !important;
    border-radius: 6px !important;
}
.article-prose .art-embed-info {
    flex: 1;
    min-width: 0;
}
.article-prose .art-embed-badge {
    display: inline-block;
    font-size: 0.66rem;
    font-weight: 800;
    letter-spacing: 0.07em;
    color: #e61e24;
    margin-bottom: 4px;
}
.article-prose .art-embed-title {
    font-size: 1rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.35;
    margin-bottom: 4px;
}
.article-prose .art-embed-sub {
    font-size: 0.76rem;
    color: #64748b;
    margin-bottom: 5px;
}
.article-prose .art-embed-price {
    font-size: 1.05rem;
    font-weight: 800;
    color: #e61e24;
}
.article-prose .art-embed-cta {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 10px 18px;
    border-radius: 999px;
    background: #e61e24;
    color: #ffffff !important;
    font-size: 0.82rem;
    font-weight: 700;
    white-space: nowrap;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(230, 30, 36, 0.22);
    transition: background-color 0.16s ease;
}
.article-prose .art-embed-card:hover .art-embed-cta {
    background: #c8191e;
}
@media (max-width: 639.98px) {
    .article-prose .art-embed-link {
        flex-wrap: wrap;
        padding: 14px;
        gap: 12px;
    }
    .article-prose .art-embed-media {
        width: 68px;
        height: 68px;
    }
    .article-prose .art-embed-cta {
        width: 100%;
        min-height: 42px;
    }
}

/* ── Product Review Verdict Box ─────────────────────────────────────── */
.art-verdict-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 24px;
    margin-bottom: 28px;
}
.art-verdict-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}
.art-verdict-eyebrow {
    display: inline-block;
    font-size: 0.68rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    color: #e61e24;
    margin-bottom: 4px;
}
.art-verdict-title {
    font-size: 1.12rem;
    font-weight: 800;
    color: #0f172a;
    margin: 0;
}
.art-verdict-score {
    display: inline-flex;
    align-items: baseline;
    gap: 3px;
    padding: 8px 16px;
    border-radius: 14px;
    background: #0f172a;
    color: #ffffff;
}
.art-verdict-num {
    font-size: 1.45rem;
    font-weight: 800;
    color: #fbbf24;
}
.art-verdict-max {
    font-size: 0.85rem;
    color: rgba(255, 255, 255, 0.7);
}
.art-verdict-cols {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}
.art-verdict-col {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 16px 18px;
}
.art-verdict-col-title {
    font-size: 0.84rem;
    font-weight: 800;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 7px;
}
.art-verdict-col.is-pros .art-verdict-col-title { color: #16a34a; }
.art-verdict-col.is-cons .art-verdict-col-title { color: #dc2626; }
.art-verdict-col ul {
    margin: 0;
    padding-left: 18px;
    font-size: 0.88rem;
    line-height: 1.6;
    color: #334155;
}
.art-verdict-col li + li {
    margin-top: 5px;
}
@media (max-width: 767.98px) {
    .art-verdict-cols {
        grid-template-columns: 1fr;
    }
}

/* ── Tested Products Showcase ───────────────────────────────────────── */
.art-tested-products {
    margin-bottom: 28px;
}
.art-tested-heading {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.82rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #0f172a;
    margin-bottom: 14px;
}
.art-tested-heading i {
    color: #e61e24;
}
.art-tested-grid {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.art-tested-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 12px 16px;
    border-radius: 14px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    text-decoration: none;
    transition: border-color 0.16s ease, box-shadow 0.16s ease;
}
.art-tested-card:hover {
    border-color: #0f172a;
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
}
.art-tested-media {
    width: 64px;
    height: 64px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #f1f5f9;
    padding: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.art-tested-media img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}
.art-tested-info {
    flex: 1;
    min-width: 0;
}
.art-tested-name {
    font-size: 0.92rem;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.35;
}
.art-tested-price {
    font-size: 0.88rem;
    font-weight: 800;
    color: #e61e24;
    margin-top: 3px;
}
.art-tested-cta {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    border-radius: 999px;
    background: #0f172a;
    color: #ffffff;
    font-size: 0.78rem;
    font-weight: 700;
    flex-shrink: 0;
}

/* ── Tags ───────────────────────────────────────────────────────────── */
.art-show-tags {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    padding-top: 20px;
    margin-bottom: 24px;
    border-top: 1px solid #f1f5f9;
}
.art-show-tags-label {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.82rem;
    font-weight: 700;
    color: #64748b;
    margin-right: 4px;
}
.art-show-tag {
    display: inline-flex;
    align-items: center;
    padding: 6px 14px;
    border-radius: 999px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    color: #334155;
    font-size: 0.78rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.15s ease;
}
.art-show-tag:hover {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
}

/* ── Share Box ──────────────────────────────────────────────────────── */
.art-share-box {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 20px 22px;
    border-radius: 14px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
}
.art-share-title {
    font-size: 0.94rem;
    font-weight: 700;
    color: #0f172a;
}
.art-share-sub {
    font-size: 0.8rem;
    color: #64748b;
    margin-top: 2px;
}
.art-share-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.art-share-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 9px 18px;
    min-height: 40px;
    border-radius: 999px;
    font-size: 0.84rem;
    font-weight: 700;
    text-decoration: none;
    border: 1px solid transparent;
    cursor: pointer;
    transition: all 0.16s ease;
}
.art-share-copy {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
}
.art-share-copy:hover {
    background: #e61e24;
    border-color: #e61e24;
    color: #ffffff;
}
.art-share-copy.is-copied {
    background: #16a34a;
    border-color: #16a34a;
    color: #ffffff;
}

/* ── Showroom CTA Banner ────────────────────────────────────────────── */
.art-show-cta {
    margin-top: 28px;
    padding: 32px 36px;
    border-radius: 20px;
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    color: #ffffff;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    box-shadow: 0 10px 28px rgba(15, 23, 42, 0.12);
}
.art-show-cta-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 999px;
    background: #e61e24;
    color: #ffffff;
    font-size: 0.68rem;
    font-weight: 800;
    letter-spacing: 0.06em;
    margin-bottom: 10px;
}
.art-show-cta-title {
    font-size: 1.2rem;
    font-weight: 800;
    color: #ffffff;
    margin: 0 0 6px;
}
.art-show-cta-text {
    font-size: 0.88rem;
    color: rgba(255, 255, 255, 0.72);
    margin: 0;
}
.art-show-cta-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.art-show-cta-btn-red,
.art-show-cta-btn-outline {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 20px;
    min-height: 42px;
    border-radius: 999px;
    font-size: 0.84rem;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
    transition: all 0.16s ease;
}
.art-show-cta-btn-red {
    background: #e61e24;
    color: #ffffff;
}
.art-show-cta-btn-red:hover {
    background: #c8191e;
    color: #ffffff;
}
.art-show-cta-btn-outline {
    background: transparent;
    border: 1px solid rgba(255, 255, 255, 0.35);
    color: #ffffff;
}
.art-show-cta-btn-outline:hover {
    background: #ffffff;
    border-color: #ffffff;
    color: #0f172a;
}

/* ── Related Articles ───────────────────────────────────────────────── */
.art-related {
    margin-top: 40px;
}
.art-related-heading {
    font-size: 1.15rem;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 18px;
}
.art-related-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}
.art-related-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 16px;
    overflow: hidden;
    text-decoration: none;
    display: flex;
    flex-direction: column;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.025);
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}
.art-related-card:hover {
    transform: translateY(-3px);
    border-color: #cbd5e1;
    box-shadow: 0 12px 24px rgba(15, 23, 42, 0.07);
}
.art-related-media {
    height: 150px;
    overflow: hidden;
    background: #f1f5f9;
}
.art-related-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.35s ease;
}
.art-related-card:hover .art-related-img {
    transform: scale(1.04);
}
.art-related-body {
    padding: 16px;
    display: flex;
    flex-direction: column;
    flex: 1;
}
.art-related-cat {
    font-size: 0.72rem;
    font-weight: 700;
    color: #e61e24;
    margin-bottom: 6px;
}
.art-related-title {
    font-size: 0.88rem;
    font-weight: 700;
    line-height: 1.4;
    color: #0f172a;
    margin-bottom: 10px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.art-related-date {
    margin-top: auto;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.74rem;
    color: #64748b;
}

/* ── Mobile Refinements ─────────────────────────────────────────────── */
@media (max-width: 767.98px) {
    .art-show-section {
        padding: 20px 0 44px;
    }
    .art-show-breadcrumb {
        margin-bottom: 14px;
    }
    .art-show-media {
        padding: 16px 16px 0;
    }
    .art-show-img {
        max-height: 215px;
    }
    .art-show-body {
        padding: 20px 18px 22px;
    }
    .art-show-excerpt {
        font-size: 0.96rem;
        margin-bottom: 22px;
        padding-bottom: 18px;
    }
    .article-prose {
        font-size: 0.97rem;
        line-height: 1.75;
    }
    .art-share-box {
        padding: 16px;
        flex-direction: column;
        align-items: stretch;
    }
    .art-share-actions {
        display: flex;
    }
    .art-share-btn {
        min-height: 42px;
        width: 100%;
    }
    .art-show-cta {
        padding: 24px 20px;
        flex-direction: column;
        align-items: stretch;
    }
    .art-show-cta-actions {
        display: grid;
        grid-template-columns: 1fr;
    }
    .art-show-cta-btn-red,
    .art-show-cta-btn-outline {
        width: 100%;
    }
    .art-related-grid {
        grid-template-columns: 1fr;
        gap: 14px;
    }
}
@media (min-width: 768px) and (max-width: 991.98px) {
    .art-related-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>

<script>
function copyPublicArticleLink(btn) {
    var directUrl = window.location.origin + window.location.pathname;

    function showCopied() {
        if (!btn) return;
        var orig = btn.innerHTML;
        btn.classList.add('is-copied');
        btn.innerHTML = '<i class="fas fa-check"></i><span>Lien copié !</span>';
        setTimeout(function () {
            btn.classList.remove('is-copied');
            btn.innerHTML = orig;
        }, 1800);
    }

    function fallbackCopy(text) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.top = '-9999px';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.focus();
        ta.select();
        ta.setSelectionRange(0, text.length);
        var ok = false;
        try {
            ok = document.execCommand('copy');
        } catch (e) {
            ok = false;
        }
        document.body.removeChild(ta);
        if (ok) showCopied();
    }

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(directUrl).then(showCopied).catch(function () {
            fallbackCopy(directUrl);
        });
    } else {
        fallbackCopy(directUrl);
    }
}

document.addEventListener('DOMContentLoaded', function () {
    // 1. Reading progress bar
    var bar = document.getElementById('articleReadingProgress');
    var prose = document.getElementById('articleProseBody');
    if (bar && prose) {
        window.addEventListener('scroll', function () {
            var rect = prose.getBoundingClientRect();
            var total = prose.offsetHeight - window.innerHeight * 0.4;
            var scrolled = Math.max(0, -rect.top + window.innerHeight * 0.25);
            var pct = total > 0 ? Math.min(100, Math.round((scrolled / total) * 100)) : 0;
            bar.style.width = pct + '%';
        }, { passive: true });
    }

    // 2. Auto Table of Contents from H2/H3
    var tocBox = document.getElementById('articleTocBox');
    var tocList = document.getElementById('articleTocList');
    if (prose && tocBox && tocList) {
        var headings = Array.from(prose.querySelectorAll('h2, h3'));
        if (headings.length >= 2) {
            headings.forEach(function (h, idx) {
                if (!h.id) h.id = 'section-' + (idx + 1);
                var li = document.createElement('li');
                if (h.tagName === 'H3') li.style.paddingLeft = '16px';
                var a = document.createElement('a');
                a.href = '#' + h.id;
                a.innerHTML = '<i class="fas fa-angle-right"></i><span></span>';
                a.querySelector('span').textContent = h.textContent;
                a.addEventListener('click', function (e) {
                    e.preventDefault();
                    h.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
                li.appendChild(a);
                tocList.appendChild(li);
            });
            tocBox.classList.remove('d-none');
        }
    }
});
</script>
@endsection
