@extends('layouts.frontend')

@section('meta_title', 'Articles, Guides & Actualités Photo & Vidéo | ' . setting('app_name', 'WINA SHOP'))
@section('meta_description', 'Découvrez nos guides d\'achat, tests de caméras, tutoriels vidéo, conseils d\'éclairage et actualités du matériel photo & vidéo au Maroc.')
@section('canonical_url', route('articles.public.index'))

@section('content')
{{-- Editorial Hero --}}
<section class="art-hero">
    <div class="art-hero-glow"></div>
    <div class="container art-container art-hero-inner">
        <nav aria-label="breadcrumb" class="art-breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Accueil</a></li>
                <li class="breadcrumb-item active" aria-current="page">Articles</li>
            </ol>
        </nav>

        <div class="row align-items-center g-3 g-lg-4">
            <div class="col-lg-7">
                <div class="art-eyebrow">
                    <span class="art-live-dot"></span>
                    <span>Magazine & Actualités</span>
                </div>
                <h1 class="art-hero-title">
                    Articles, Guides & <span>Actualités</span>
                </h1>
                <p class="art-hero-sub">
                    Mises à jour firmware, comparatifs caméras & optiques, tutoriels studio et actualités de notre showroom à Casablanca.
                </p>
            </div>

            <div class="col-lg-5">
                <form action="{{ route('articles.public.index') }}" method="GET" class="art-search-form">
                    @if(request('category'))
                        <input type="hidden" name="category" value="{{ request('category') }}">
                    @endif
                    <span class="art-search-icon" aria-hidden="true"><i class="fas fa-search"></i></span>
                    <input type="text"
                           name="q"
                           value="{{ request('q') }}"
                           class="art-search-input"
                           placeholder="Rechercher un article..."
                           aria-label="Rechercher un article">
                    @if(request('q'))
                        <a href="{{ route('articles.public.index', array_filter(['category' => request('category')])) }}"
                           class="art-search-clear"
                           title="Effacer la recherche"
                           aria-label="Effacer la recherche">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                    <button type="submit" class="art-search-btn">Chercher</button>
                </form>
            </div>
        </div>
    </div>
</section>

{{-- Main Magazine Section --}}
<section class="art-main-section">
    <div class="container art-container">
        {{-- Category Filter Strip --}}
        <div class="art-filter-bar" role="navigation" aria-label="Filtrer par catégorie">
            <a href="{{ route('articles.public.index', array_filter(['q' => request('q')])) }}"
               class="art-cat-pill {{ !request('category') && !request('tag') ? 'is-active' : '' }}">
                <i class="fas fa-border-all"></i>
                <span>Tous</span>
            </a>
            @foreach($categories as $catRow)
                <a href="{{ route('articles.public.index', array_filter(['category' => $catRow->category, 'q' => request('q')])) }}"
                   class="art-cat-pill {{ request('category') === $catRow->category ? 'is-active' : '' }}">
                    <span>{{ $catRow->category }}</span>
                    <span class="art-cat-count">{{ $catRow->total }}</span>
                </a>
            @endforeach
            @if(request('tag'))
                <span class="art-cat-pill is-active">#{{ request('tag') }}</span>
            @endif
            @if(request()->hasAny(['q', 'category', 'tag']))
                <a href="{{ route('articles.public.index') }}" class="art-filter-reset">
                    <i class="fas fa-rotate-left"></i>
                    <span>Réinitialiser</span>
                </a>
            @endif
        </div>

        <div class="row art-layout-grid align-items-start">
            {{-- Main Editorial Column --}}
            <div class="col-lg-8">
                @if($articles->isEmpty())
                    <div class="art-empty">
                        <div class="art-empty-icon">
                            <i class="fas fa-feather-pointed"></i>
                        </div>
                        <h2 class="art-empty-title">
                            @if(request()->hasAny(['q', 'category', 'tag']))
                                Aucun article trouvé pour cette recherche
                            @else
                                Nos prochains articles & guides arrivent bientôt
                            @endif
                        </h2>
                        <p class="art-empty-text">
                            @if(request()->hasAny(['q', 'category', 'tag']))
                                Essayez un autre mot-clé ou parcourez toutes nos thématiques photo, vidéo et studio.
                            @else
                                Notre équipe prépare des guides d'achat détaillés, comparatifs matériel et conseils pro pour vos productions au Maroc.
                            @endif
                        </p>
                        <div class="art-empty-actions">
                            @if(request()->hasAny(['q', 'category', 'tag']))
                                <a href="{{ route('articles.public.index') }}" class="art-btn-primary">
                                    Voir tous les articles
                                </a>
                            @else
                                <a href="{{ route('shop.index') }}" class="art-btn-primary">
                                    <i class="fas fa-shopping-bag"></i>
                                    <span>Explorer la boutique</span>
                                </a>
                                @if(auth()->check() && (auth()->user()->hasAnyRole(['Admin', 'Super Admin']) || auth()->user()->can('manage_content')))
                                    <a href="{{ route('articles.create') }}" class="art-btn-dark">
                                        <i class="fas fa-plus"></i>
                                        <span>Rédiger un article</span>
                                    </a>
                                @endif
                            @endif
                        </div>
                    </div>
                @else
                    @php
                        $showFeatured = ($articles->currentPage() === 1) && !request()->hasAny(['q', 'category', 'tag']);
                        $featuredArticle = $showFeatured ? $articles->first() : null;
                        $gridArticles = $showFeatured ? $articles->slice(1) : $articles;
                    @endphp

                    {{-- Compact Horizontal Featured Article --}}
                    @if($featuredArticle)
                        <article class="art-featured">
                            <a href="{{ route('articles.public.show', $featuredArticle->slug) }}" class="art-featured-media">
                                <img src="{{ $featuredArticle->image_url }}"
                                     alt="{{ $featuredArticle->title }}"
                                     class="art-media-img">
                            </a>

                            <div class="art-featured-body">
                                <div>
                                    <div class="art-featured-top">
                                        <div class="art-featured-badges">
                                            <span class="art-badge-featured">À la une</span>
                                            @if($featuredArticle->category)
                                                <a href="{{ route('articles.public.index', ['category' => $featuredArticle->category]) }}" class="art-badge-cat-soft">
                                                    {{ $featuredArticle->category }}
                                                </a>
                                            @endif
                                            @if($featuredArticle->review_rating)
                                                <span class="badge bg-warning text-dark rounded-pill" style="font-size: 0.7rem; padding: 4px 9px;">
                                                    ★ {{ number_format((float) $featuredArticle->review_rating, 1) }}/5
                                                </span>
                                            @endif
                                        </div>
                                        <div class="art-meta-row">
                                            <span><i class="far fa-calendar-alt"></i>{{ ($featuredArticle->published_at ?? $featuredArticle->created_at)?->format('d/m/Y') }}</span>
                                            <span><i class="far fa-clock"></i>{{ $featuredArticle->reading_time }} min</span>
                                            <span><i class="far fa-eye"></i>{{ number_format($featuredArticle->views_count, 0, ',', ' ') }}</span>
                                        </div>
                                    </div>

                                    <h2 class="art-featured-title">
                                        <a href="{{ route('articles.public.show', $featuredArticle->slug) }}">
                                            {{ $featuredArticle->title }}
                                        </a>
                                    </h2>

                                    <p class="art-featured-excerpt">
                                        {{ $featuredArticle->seo_description }}
                                    </p>

                                    @if(!empty($featuredArticle->tags_array))
                                        <div class="art-featured-tags">
                                            @foreach(array_slice($featuredArticle->tags_array, 0, 3) as $tag)
                                                <a href="{{ route('articles.public.index', ['tag' => $tag]) }}" class="art-inline-tag">
                                                    #{{ $tag }}
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                <div class="art-featured-footer">
                                    <div class="art-author">
                                        <span class="art-author-dot">{{ strtoupper(substr($featuredArticle->author?->name ?? 'W', 0, 1)) }}</span>
                                        <span class="art-author-name">{{ $featuredArticle->author?->name ?? setting('app_name', 'WINA SHOP') }}</span>
                                    </div>
                                    <a href="{{ route('articles.public.show', $featuredArticle->slug) }}" class="art-read-btn">
                                        <span>Lire l'article</span>
                                        <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endif

                    {{-- Compact 2-Column Article Grid --}}
                    @if($gridArticles->isNotEmpty())
                        <div class="art-grid">
                            @foreach($gridArticles as $article)
                                <article class="art-card">
                                    <a href="{{ route('articles.public.show', $article->slug) }}" class="art-card-media">
                                        <img src="{{ $article->image_url }}"
                                             alt="{{ $article->title }}"
                                             class="art-media-img"
                                             loading="lazy">
                                    </a>
                                    <div class="art-card-body">
                                        <div class="art-card-top">
                                            @if($article->category)
                                                <span class="art-badge-cat-soft">{{ $article->category }}</span>
                                            @endif
                                            @if($article->review_rating)
                                                <span class="badge bg-warning text-dark rounded-pill" style="font-size: 0.68rem; padding: 3px 8px;">
                                                    ★ {{ number_format((float) $article->review_rating, 1) }}/5
                                                </span>
                                            @endif
                                            <span class="art-card-time">
                                                <i class="far fa-clock"></i>{{ $article->reading_time }} min
                                            </span>
                                        </div>

                                        <h2 class="art-card-title">
                                            <a href="{{ route('articles.public.show', $article->slug) }}">
                                                {{ $article->title }}
                                            </a>
                                        </h2>

                                        <p class="art-card-excerpt">
                                            {{ $article->seo_description }}
                                        </p>

                                        <div class="art-card-footer">
                                            <span class="art-card-date">
                                                <i class="far fa-calendar-alt"></i>{{ ($article->published_at ?? $article->created_at)?->format('d/m/Y') }}
                                            </span>
                                            <a href="{{ route('articles.public.show', $article->slug) }}" class="art-card-link">
                                                <span>Lire</span>
                                                <i class="fas fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif

                    @if($articles->hasPages())
                        <div class="art-pagination">
                            {{ $articles->links() }}
                        </div>
                    @endif
                @endif
            </div>

            {{-- Right Sticky Sidebar --}}
            <aside class="col-lg-4">
                <div class="art-sidebar">
                    {{-- Popular / Recent Articles --}}
                    @if(isset($popularArticles) && $popularArticles->isNotEmpty())
                        <div class="art-widget">
                            <h3 class="art-widget-title">
                                <i class="fas fa-fire"></i>
                                <span>Articles populaires</span>
                            </h3>
                            <div class="art-pop-list">
                                @foreach($popularArticles as $pop)
                                    <a href="{{ route('articles.public.show', $pop->slug) }}" class="art-pop-item">
                                        <img src="{{ $pop->image_url }}"
                                             alt="{{ $pop->title }}"
                                             class="art-pop-thumb"
                                             loading="lazy">
                                        <div class="art-pop-info">
                                            <div class="art-pop-title">{{ $pop->title }}</div>
                                            <div class="art-pop-meta">
                                                {{ ($pop->published_at ?? $pop->created_at)?->format('d/m/Y') }} · {{ number_format($pop->views_count, 0, ',', ' ') }} vues
                                            </div>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Categories Breakdown --}}
                    @if($categories->isNotEmpty())
                        <div class="art-widget">
                            <h3 class="art-widget-title">
                                <i class="fas fa-folder-open"></i>
                                <span>Catégories</span>
                            </h3>
                            <div class="art-cat-list">
                                @foreach($categories as $catRow)
                                    <a href="{{ route('articles.public.index', ['category' => $catRow->category]) }}"
                                       class="art-cat-row {{ request('category') === $catRow->category ? 'is-active' : '' }}">
                                        <span>{{ $catRow->category }}</span>
                                        <span class="art-cat-row-count">{{ $catRow->total }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Popular Tags --}}
                    @if(isset($popularTags) && $popularTags->isNotEmpty())
                        <div class="art-widget">
                            <h3 class="art-widget-title">
                                <i class="fas fa-tags"></i>
                                <span>Sujets & Tags</span>
                            </h3>
                            <div class="art-tags-cloud">
                                @foreach($popularTags as $tag)
                                    <a href="{{ route('articles.public.index', ['tag' => $tag]) }}"
                                       class="art-tag-pill {{ request('tag') === $tag ? 'is-active' : '' }}">
                                        #{{ $tag }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Showroom & Shop CTA --}}
                    <div class="art-cta-widget">
                        <span class="art-cta-badge">WINA SHOP CASABLANCA</span>
                        <h3 class="art-cta-title">Équipez votre studio au Maroc</h3>
                        <p class="art-cta-text">
                            Caméras Sony & Canon, drones DJI, éclairage Godox & Amaran, livraison 24-48h et devis INDH.
                        </p>
                        <div class="art-cta-actions">
                            <a href="{{ route('shop.index') }}" class="art-cta-btn-red">
                                <i class="fas fa-shopping-bag"></i>
                                <span>Boutique</span>
                            </a>
                            <a href="{{ route('contact') }}" class="art-cta-btn-outline">
                                <i class="fas fa-headset"></i>
                                <span>Conseil</span>
                            </a>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</section>

<style>
/* ── Container Rhythm ───────────────────────────────────────────────── */
.art-container {
    padding-left: 20px;
    padding-right: 20px;
}

/* ── Editorial Hero ─────────────────────────────────────────────────── */
.art-hero {
    position: relative;
    overflow: hidden;
    background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
    border-bottom: 1px solid #e2e8f0;
    padding: 44px 0 40px;
}
.art-hero-glow {
    position: absolute;
    top: -120px;
    right: -80px;
    width: 440px;
    height: 440px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(230, 30, 36, 0.06) 0%, rgba(230, 30, 36, 0) 70%);
    pointer-events: none;
}
.art-hero-inner {
    position: relative;
    z-index: 2;
}
.art-breadcrumb {
    margin-bottom: 14px;
}
.art-breadcrumb .breadcrumb {
    font-size: 0.78rem;
}
.art-breadcrumb .breadcrumb-item a {
    color: #64748b;
    text-decoration: none;
    transition: color 0.15s ease;
}
.art-breadcrumb .breadcrumb-item a:hover {
    color: #0f172a;
}
.art-breadcrumb .breadcrumb-item.active {
    color: #0f172a;
    font-weight: 600;
}
.art-breadcrumb .breadcrumb-item + .breadcrumb-item::before {
    color: #cbd5e1;
}
.art-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 5px 12px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    color: #334155;
    font-size: 0.7rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    margin-bottom: 12px;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
}
.art-live-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #e61e24;
    box-shadow: 0 0 0 3px rgba(230, 30, 36, 0.15);
    flex-shrink: 0;
}
.art-hero-title {
    font-size: clamp(1.65rem, 2.6vw, 2.25rem);
    font-weight: 800;
    line-height: 1.18;
    letter-spacing: -0.025em;
    color: #0f172a;
    margin: 0 0 10px;
}
.art-hero-title span {
    color: #e61e24;
}
.art-hero-sub {
    margin: 0;
    color: #64748b;
    font-size: 0.94rem;
    line-height: 1.65;
    max-width: 520px;
}

/* ── Search Form ────────────────────────────────────────────────────── */
form.art-search-form {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
    min-height: 50px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 9999px !important;
    padding: 5px 5px 5px 18px;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
    transition: border-color 0.18s ease, box-shadow 0.18s ease;
}
form.art-search-form:focus-within {
    border-color: #0f172a;
    box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08);
}
.art-search-icon {
    color: #94a3b8;
    font-size: 0.88rem;
    flex-shrink: 0;
}
.art-search-input {
    flex: 1;
    min-width: 0;
    border: 0;
    outline: none;
    background: transparent;
    color: #0f172a;
    font-size: 0.9rem;
    line-height: 1.4;
    padding: 8px 0;
}
.art-search-input::placeholder {
    color: #94a3b8;
}
.art-search-clear {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    color: #64748b;
    text-decoration: none;
    flex-shrink: 0;
    transition: background-color 0.15s ease, color 0.15s ease;
}
.art-search-clear:hover {
    background: #f1f5f9;
    color: #0f172a;
}
form.art-search-form button.art-search-btn {
    border: 0;
    border-radius: 9999px !important;
    background: #e61e24;
    color: #ffffff;
    font-size: 0.84rem;
    font-weight: 700;
    padding: 0 22px;
    height: 40px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    cursor: pointer;
    transition: background-color 0.16s ease;
}
form.art-search-form button.art-search-btn:hover {
    background: #c8191e;
}

/* ── Main Section & Filter Bar ──────────────────────────────────────── */
.art-main-section {
    background: #f8fafc;
    padding: 40px 0 72px;
}
.art-filter-bar {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 28px;
    overflow-x: auto;
    padding: 2px 0 6px;
    scroll-snap-type: x proximity;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
}
.art-filter-bar::-webkit-scrollbar {
    display: none;
}
.art-cat-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 16px;
    min-height: 36px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    color: #334155;
    font-size: 0.82rem;
    font-weight: 600;
    line-height: 1;
    text-decoration: none;
    white-space: nowrap;
    flex-shrink: 0;
    scroll-snap-align: start;
    transition: all 0.16s ease;
}
.art-cat-pill:hover {
    border-color: #0f172a;
    color: #0f172a;
}
.art-cat-pill.is-active {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
}
.art-cat-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 20px;
    height: 18px;
    padding: 0 6px;
    border-radius: 999px;
    font-size: 0.7rem;
    font-weight: 700;
    background: #f1f5f9;
    color: #475569;
}
.art-cat-pill.is-active .art-cat-count {
    background: rgba(255, 255, 255, 0.2);
    color: #ffffff;
}
.art-filter-reset {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-left: auto;
    padding: 6px 10px;
    color: #e61e24;
    font-size: 0.8rem;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
    flex-shrink: 0;
}
.art-filter-reset:hover {
    color: #b91c1c;
    text-decoration: underline;
}

/* ── Desktop 2-Column Gutter ────────────────────────────────────────── */
.art-layout-grid {
    --bs-gutter-x: 32px;
    --bs-gutter-y: 28px;
}

/* ── Featured Horizontal Article Card ───────────────────────────────── */
.art-featured {
    display: grid;
    grid-template-columns: 270px 1fr;
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.03);
    margin-bottom: 28px;
    transition: box-shadow 0.22s ease, border-color 0.22s ease;
}
.art-featured:hover {
    border-color: #cbd5e1;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.07);
}
.art-featured-media {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    min-height: 220px;
    padding: 16px;
    background: #f8fafc;
    border-right: 1px solid #f1f5f9;
}
.art-media-img {
    width: auto;
    height: auto;
    max-width: 100%;
    max-height: 210px;
    object-fit: contain;
    display: block;
    border-radius: 10px;
    transition: transform 0.35s ease;
}
.art-featured:hover .art-media-img,
.art-card:hover .art-media-img {
    transform: scale(1.03);
}
.art-featured-body {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 24px 28px;
    min-width: 0;
}
.art-featured-top {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 12px;
}
.art-featured-badges {
    display: inline-flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
}
.art-badge-featured,
.art-badge-cat-soft {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 0.7rem;
    font-weight: 700;
    line-height: 1.2;
    text-decoration: none;
}
.art-badge-featured {
    background: #e61e24;
    color: #ffffff;
}
.art-badge-cat-soft {
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #e2e8f0;
}
.art-badge-cat-soft:hover {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
}
.art-meta-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    font-size: 0.76rem;
    color: #64748b;
}
.art-meta-row span {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.art-meta-row i {
    color: #e61e24;
}
.art-featured-title {
    font-size: 1.2rem;
    font-weight: 800;
    line-height: 1.35;
    letter-spacing: -0.015em;
    color: #0f172a;
    margin: 0 0 10px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.art-featured-title a {
    color: inherit;
    text-decoration: none;
    transition: color 0.15s ease;
}
.art-featured-title a:hover {
    color: #e61e24;
}
.art-featured-excerpt {
    font-size: 0.88rem;
    line-height: 1.65;
    color: #475569;
    margin: 0 0 16px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.art-featured-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 18px;
}
.art-inline-tag {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    font-size: 0.72rem;
    font-weight: 600;
    border-radius: 999px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    color: #475569;
    text-decoration: none;
    transition: all 0.15s ease;
}
.art-inline-tag:hover {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
}
.art-featured-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-top: 14px;
    border-top: 1px solid #f1f5f9;
}
.art-author {
    display: flex;
    align-items: center;
    gap: 9px;
    min-width: 0;
}
.art-author-dot {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: #0f172a;
    color: #ffffff;
    font-size: 0.72rem;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.art-author-name {
    font-size: 0.8rem;
    font-weight: 600;
    color: #1e293b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.art-read-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 18px;
    border-radius: 999px;
    background: #e61e24;
    color: #ffffff;
    font-size: 0.8rem;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
    flex-shrink: 0;
    transition: background-color 0.16s ease, gap 0.16s ease;
}
.art-read-btn:hover {
    background: #c8191e;
    color: #ffffff;
    gap: 10px;
}

/* ── Compact 2-Column Article Grid ──────────────────────────────────── */
.art-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}
.art-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 16px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.025);
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}
.art-card:hover {
    transform: translateY(-3px);
    border-color: #cbd5e1;
    box-shadow: 0 12px 26px rgba(15, 23, 42, 0.07);
}
.art-card-media {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    height: 165px;
    padding: 12px;
    overflow: hidden;
    background: #f8fafc;
    border-bottom: 1px solid #f1f5f9;
}
.art-card-media .art-media-img {
    max-height: 141px;
}
.art-card-body {
    padding: 18px 20px 20px;
    display: flex;
    flex-direction: column;
    flex: 1;
    min-width: 0;
}
.art-card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 10px;
}
.art-card-time {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 0.72rem;
    font-weight: 600;
    color: #64748b;
    margin-left: auto;
}
.art-card-time i {
    color: #e61e24;
}
.art-card-title {
    font-size: 0.98rem;
    font-weight: 700;
    line-height: 1.4;
    color: #0f172a;
    margin: 0 0 8px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.art-card-title a {
    color: inherit;
    text-decoration: none;
    transition: color 0.15s ease;
}
.art-card-title a:hover {
    color: #e61e24;
}
.art-card-excerpt {
    font-size: 0.84rem;
    line-height: 1.6;
    color: #64748b;
    margin: 0 0 16px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.art-card-footer {
    margin-top: auto;
    padding-top: 12px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.art-card-date {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.76rem;
    color: #64748b;
}
.art-card-link {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 0.8rem;
    font-weight: 700;
    color: #e61e24;
    text-decoration: none;
    transition: gap 0.15s ease;
}
.art-card-link:hover {
    color: #b91c1c;
    gap: 8px;
}

/* ── Empty State ────────────────────────────────────────────────────── */
.art-empty {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 18px;
    padding: 48px 24px;
    text-align: center;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.03);
}
.art-empty-icon {
    width: 60px;
    height: 60px;
    border-radius: 18px;
    background: #fef2f2;
    color: #e61e24;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    margin-bottom: 18px;
}
.art-empty-title {
    font-size: 1.2rem;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 10px;
}
.art-empty-text {
    font-size: 0.9rem;
    line-height: 1.6;
    color: #64748b;
    max-width: 440px;
    margin: 0 auto 24px;
}
.art-empty-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 10px;
}
.art-btn-primary,
.art-btn-dark {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 22px;
    border-radius: 999px;
    font-size: 0.86rem;
    font-weight: 700;
    text-decoration: none;
    transition: background-color 0.16s ease;
}
.art-btn-primary {
    background: #e61e24;
    color: #ffffff;
}
.art-btn-primary:hover {
    background: #c8191e;
    color: #ffffff;
}
.art-btn-dark {
    background: #0f172a;
    color: #ffffff;
}
.art-btn-dark:hover {
    background: #1e293b;
    color: #ffffff;
}

/* ── Pagination ─────────────────────────────────────────────────────── */
.art-pagination {
    margin-top: 28px;
    display: flex;
    justify-content: center;
}

/* ── Right Sticky Sidebar ───────────────────────────────────────────── */
.art-sidebar {
    display: flex;
    flex-direction: column;
    gap: 20px;
}
@media (min-width: 992px) {
    .art-sidebar {
        position: sticky;
        top: 96px;
    }
}
@media (min-width: 768px) and (max-width: 991.98px) {
    .art-sidebar {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
        margin-top: 8px;
    }
}
.art-widget {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 16px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.025);
}
.art-widget-title {
    font-size: 0.75rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #0f172a;
    padding-bottom: 12px;
    margin: 0 0 16px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    gap: 8px;
}
.art-widget-title i {
    color: #e61e24;
}
.art-pop-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.art-pop-item {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
}
.art-pop-thumb {
    width: 64px;
    height: 48px;
    border-radius: 10px;
    object-fit: cover;
    flex-shrink: 0;
    border: 1px solid #e2e8f0;
}
.art-pop-info {
    min-width: 0;
}
.art-pop-title {
    font-size: 0.82rem;
    font-weight: 700;
    line-height: 1.35;
    color: #0f172a;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    transition: color 0.15s ease;
}
.art-pop-item:hover .art-pop-title {
    color: #e61e24;
}
.art-pop-meta {
    font-size: 0.72rem;
    color: #64748b;
    margin-top: 3px;
}
.art-cat-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.art-cat-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 9px 12px;
    border-radius: 10px;
    background: #f8fafc;
    color: #1e293b;
    font-size: 0.82rem;
    font-weight: 600;
    text-decoration: none;
    transition: background-color 0.15s ease, color 0.15s ease;
}
.art-cat-row:hover {
    background: #e2e8f0;
    color: #0f172a;
}
.art-cat-row.is-active {
    background: #e61e24;
    color: #ffffff;
}
.art-cat-row-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 22px;
    height: 20px;
    padding: 0 7px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    color: #334155;
    font-size: 0.7rem;
    font-weight: 700;
}
.art-cat-row.is-active .art-cat-row-count {
    border-color: transparent;
    color: #e61e24;
}
.art-tags-cloud {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.art-tag-pill {
    display: inline-flex;
    align-items: center;
    padding: 6px 12px;
    border-radius: 999px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    color: #334155;
    font-size: 0.76rem;
    font-weight: 600;
    line-height: 1.2;
    text-decoration: none;
    transition: all 0.15s ease;
}
.art-tag-pill:hover {
    border-color: #0f172a;
    color: #0f172a;
}
.art-tag-pill.is-active {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
}

/* ── Dark Showroom CTA Widget ───────────────────────────────────────── */
.art-cta-widget {
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    color: #ffffff;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.art-cta-badge {
    display: inline-block;
    align-self: flex-start;
    padding: 4px 10px;
    border-radius: 999px;
    background: #e61e24;
    color: #ffffff;
    font-size: 0.66rem;
    font-weight: 800;
    letter-spacing: 0.06em;
    margin-bottom: 12px;
}
.art-cta-title {
    font-size: 1.05rem;
    font-weight: 800;
    color: #ffffff;
    margin: 0 0 8px;
    line-height: 1.3;
}
.art-cta-text {
    font-size: 0.82rem;
    line-height: 1.6;
    color: rgba(255, 255, 255, 0.72);
    margin: 0 0 18px;
}
.art-cta-actions {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}
.art-cta-btn-red,
.art-cta-btn-outline {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 10px 14px;
    min-height: 40px;
    border-radius: 999px;
    font-size: 0.8rem;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.16s ease;
}
.art-cta-btn-red {
    background: #e61e24;
    color: #ffffff;
}
.art-cta-btn-red:hover {
    background: #c8191e;
    color: #ffffff;
}
.art-cta-btn-outline {
    background: transparent;
    border: 1px solid rgba(255, 255, 255, 0.35);
    color: #ffffff;
}
.art-cta-btn-outline:hover {
    background: #ffffff;
    border-color: #ffffff;
    color: #0f172a;
}

/* ── Mobile Refinements ─────────────────────────────────────────────── */
@media (max-width: 767.98px) {
    .art-container {
        padding-left: 16px;
        padding-right: 16px;
    }
    .art-hero {
        padding: 22px 0 20px;
    }
    .art-breadcrumb {
        margin-bottom: 10px;
    }
    .art-hero-sub {
        font-size: 0.88rem;
    }
    .art-search-form {
        padding: 5px 5px 5px 14px;
    }
    .art-search-input {
        font-size: 16px;
        min-height: 36px;
    }
    .art-search-btn {
        min-height: 42px;
        padding: 0 16px;
    }
    .art-main-section {
        padding: 24px 0 48px;
    }
    .art-filter-bar {
        margin-bottom: 20px;
        gap: 8px;
    }
    .art-featured {
        grid-template-columns: 1fr;
        margin-bottom: 22px;
    }
    .art-featured-media {
        height: 185px;
        min-height: 185px;
        border-right: 0;
        border-bottom: 1px solid #f1f5f9;
        padding: 12px;
    }
    .art-media-img {
        max-height: 160px;
    }
    .art-featured-body {
        padding: 18px;
    }
    .art-featured-top {
        margin-bottom: 10px;
    }
    .art-featured-title {
        font-size: 1.08rem;
    }
    .art-featured-excerpt {
        font-size: 0.84rem;
        margin-bottom: 14px;
    }
    .art-featured-tags {
        margin-bottom: 14px;
    }
    .art-read-btn {
        padding: 8px 16px;
    }
    .art-sidebar {
        margin-top: 8px;
        gap: 16px;
    }
    .art-empty {
        padding: 36px 18px;
    }
    .art-widget {
        padding: 18px;
    }
    .art-cta-widget {
        padding: 20px;
    }
}
@media (max-width: 639.98px) {
    .art-grid {
        grid-template-columns: 1fr;
        gap: 16px;
    }
    .art-card-media {
        height: 175px;
    }
    .art-card-media .art-media-img {
        max-height: 150px;
    }
    .art-card-body {
        padding: 18px;
    }
}
</style>
@endsection
