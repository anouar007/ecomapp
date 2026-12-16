@extends('layouts.frontend')

@php
    $activeCategory = $categories->where('slug', request('category'))->first();
    $storeName = setting('app_name', 'Full Frame House');
    $categoryName = $activeCategory ? __($activeCategory->name) : null;
    $pageTitle = $activeCategory
        ? $categoryName . ' — ' . $storeName
        : (request('q') ? __('Results for') . ' « ' . request('q') . ' » — ' . $storeName : __('Cinema equipment and camera catalogue') . ' — ' . $storeName);
    $pageDescription = $activeCategory
        ? __('Discover our :category range. 2-year manufacturer warranty, Casablanca showroom and express delivery across Morocco.', ['category' => $categoryName])
        : __('Browse our full catalogue of cinema cameras, mirrorless bodies, prime lenses, stabilisers and studio lighting in Morocco.');
    $pageKeywords = ($categoryName ? $categoryName . ', ' : '') . $storeName . ', ' . __('cinema cameras, photo lenses, stabilisers, video lighting, Casablanca, Morocco');
@endphp

@section('meta_title', $pageTitle)
@section('meta_description', $pageDescription)
@section('meta_keywords', $pageKeywords)

@section('json_ld')
<script type="application/ld+json">
[
  {
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "itemListElement": [
      {
        "@type": "ListItem",
        "position": 1,
        "name": {!! json_encode(__('Home'), JSON_UNESCAPED_UNICODE) !!},
        "item": "{{ url('/') }}"
      },
      {
        "@type": "ListItem",
        "position": 2,
        "name": {!! json_encode(__('Catalogue'), JSON_UNESCAPED_UNICODE) !!},
        "item": "{{ route('shop.index') }}"
      }
      @if($activeCategory)
      ,{
        "@type": "ListItem",
        "position": 3,
        "name": "{{ addslashes($activeCategory->name) }}",
        "item": "{{ route('shop.index', ['category' => $activeCategory->slug]) }}"
      }
      @endif
    ]
  },
  {
    "@context": "https://schema.org",
    "@type": "ItemList",
    "name": "{{ addslashes($pageTitle) }}",
    "url": "{{ url()->current() }}",
    "numberOfItems": {{ $products->total() }},
    "itemListElement": [
      @foreach($products as $i => $prod)
      {
        "@type": "ListItem",
        "position": {{ $i + 1 }},
        "url": "{{ route('shop.show', $prod->id) }}",
        "name": "{{ addslashes($prod->name) }}"
      }{{ !$loop->last ? ',' : '' }}
      @endforeach
    ]
  }
]
</script>
@endsection

@section('content')
<div class="ffh-wrap ffh-shop" id="shop">
    <nav class="ffh-crumbs" aria-label="{{ __('Breadcrumb') }}">
        <a href="{{ route('home') }}">{{ __('Home') }}</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('shop.index') }}" data-shop-link>{{ __('Shop') }}</a>
    </nav>

    <div class="ffh-shop-head">
        <div>
            <h1 id="shopTitle">{{ $title }}</h1>
            <p id="shopCount" role="status">{{ trans_choice('{1} :count product|[0,*] :count products', $products->total()) }}</p>
        </div>
        <div class="ffh-shop-tools">
            <button type="button" class="ffh-shop-filter-btn" data-bs-toggle="offcanvas" data-bs-target="#shopFilters" aria-controls="shopFilters">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h2M10 17h10"></path><circle cx="16" cy="7" r="2"></circle><circle cx="8" cy="17" r="2"></circle></svg>
                {{ __('Filters') }} <span class="ffh-filter-total" hidden></span>
            </button>
            <select id="shopSort" aria-label="{{ __('Sort by') }}" autocomplete="off">
                @foreach(['price_desc' => 'Price: High to Low', 'price_asc' => 'Price: Low to High', 'newest' => 'Newest'] as $value => $label)
                <option value="{{ $value }}" @selected(request('sort', 'price_desc') === $value)>{{ __($label) }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="ffh-shop-layout">
        {{-- One filter panel: a column on large screens, a bottom sheet on small ones --}}
        <aside class="offcanvas-lg offcanvas-bottom ffh-shop-filters" id="shopFilters" tabindex="-1" aria-labelledby="shopFiltersTitle">
            <div class="ffh-shop-filters-head">
                <h2 id="shopFiltersTitle">{{ __('Filters') }} <span class="ffh-filter-total" hidden></span></h2>
                <a href="{{ route('shop.index') }}" data-shop-link data-clear hidden>{{ __('Clear all') }}</a>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#shopFilters" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="ffh-shop-filters-body">
                @include('frontend.shop.partials.filters')
            </div>
            <div class="ffh-shop-filters-foot">
                <button type="button" class="ffh-btn ffh-btn-red" data-bs-dismiss="offcanvas" data-bs-target="#shopFilters">{{ __('Show the results') }} (<span data-total>{{ $products->total() }}</span>)</button>
            </div>
        </aside>

        <div class="ffh-shop-results" id="shopResults">
            @include('frontend.shop.partials.product-grid')
        </div>
        {{-- Before the first paint: products wait for their entrance --}}
        <script>
            if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                document.getElementById('shopResults').classList.add('is-animated');
            }
        </script>
    </div>
</div>

<template id="shopSkeleton">
    <div class="ffh-card ffh-skeleton" aria-hidden="true">
        <div class="ffh-skeleton-media"></div>
        <div class="ffh-card-body"><i style="width: 40%"></i><i></i><i style="width: 70%"></i><i class="is-price"></i><i class="is-button"></i></div>
    </div>
</template>
@endsection

@push('scripts')
<script>
// Shop: the address holds the filters. Links, sorting and the price form change the address,
// then the results are fetched and replace placeholders. Without this script they are ordinary links.
(function () {
    const root = document.getElementById('shop');
    const results = document.getElementById('shopResults');
    const sort = document.getElementById('shopSort');
    const price = document.getElementById('shopPrice');
    const stock = document.getElementById('shopStock');
    const panel = document.getElementById('shopFilters');
    const animated = results.classList.contains('is-animated');
    const siteName = @json(' — ' . setting('app_name', 'Full Frame House'));
    let request = null;
    const text = {
        more: @json(__('Show :count more')),
        less: @json(__('Show less')),
        noLimit: @json(__('No limit')),
    };

    /* ── Entrance of the products ── */
    const observer = animated && new IntersectionObserver(entries => {
        entries.filter(entry => entry.isIntersecting).forEach((entry, i) => {
            entry.target.style.setProperty('--i', i);
            entry.target.classList.add('is-in');
            observer.unobserve(entry.target);
        });
    });

    function reveal(cards) {
        cards.forEach(card => {
            const img = card.querySelector('.ffh-card-media img');
            if (img && !img.complete) {
                const media = img.parentElement;
                media.classList.add('is-loading');
                img.addEventListener('load', () => media.classList.remove('is-loading'), { once: true });
            }
            if (observer) observer.observe(card);
        });
    }

    function skeletons(count) {
        const template = document.getElementById('shopSkeleton').content.firstElementChild;
        return Array.from({ length: count }, () => template.cloneNode(true));
    }

    /* ── Loading ── */
    // The short wait keeps the placeholders from flashing when the server answers at once.
    async function getResults(url) {
        if (request) request.abort();
        const current = request = new AbortController();
        const [response] = await Promise.all([
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store', signal: current.signal }),
            new Promise(resolve => setTimeout(resolve, 350)),
        ]);
        if (!response.ok) throw new Error(response.status);
        const html = await response.text();
        if (current !== request) throw new DOMException('', 'AbortError');
        const page = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-results]');
        if (!page) throw new Error('Unexpected answer');
        request = null;
        return document.importNode(page, true);
    }

    function failed(error, url) {
        if (error.name !== 'AbortError') window.location.href = url;
    }

    async function show(url, push = true) {
        if (push) history.pushState(null, '', url);
        syncFilters();

        const grid = document.createElement('div');
        grid.className = 'ffh-shop-grid';
        grid.append(...skeletons(8));
        results.replaceChildren(grid);
        results.setAttribute('aria-busy', 'true');
        if (root.getBoundingClientRect().top < 0) root.scrollIntoView({ behavior: 'smooth' });

        try {
            const page = await getResults(url);
            results.replaceChildren(page);
            results.removeAttribute('aria-busy');
            document.getElementById('shopTitle').textContent = page.dataset.title;
            document.getElementById('shopCount').textContent = page.dataset.count;
            document.title = page.dataset.title + siteName;
            syncCounts();
            reveal(page.querySelectorAll('.ffh-card'));
        } catch (error) { failed(error, url); }
    }

    async function showMore(link, keyboard) {
        const grid = results.querySelector('[data-grid]');
        const waiting = skeletons(Number(link.dataset.nextCount));
        grid.append(...waiting);
        link.classList.add('is-busy');
        link.setAttribute('aria-disabled', 'true');

        try {
            const page = await getResults(link.href);
            const cards = [...page.querySelectorAll('[data-grid] > .ffh-card')];
            waiting.forEach(item => item.remove());
            grid.append(...cards);
            results.querySelector('[data-more]').replaceWith(page.querySelector('[data-more]'));
            reveal(cards);
            if (keyboard && cards.length) cards[0].querySelector('h3 a').focus();
        } catch (error) { failed(error, link.href); }
    }

    /* ── Filters ── */
    function urlWith(changes) {
        const url = new URL(window.location.href);
        url.searchParams.delete('page');
        Object.entries(changes).forEach(([key, value]) => value ? url.searchParams.set(key, value) : url.searchParams.delete(key));
        return url.href;
    }

    function syncFilters() {
        const params = new URL(window.location.href).searchParams;
        panel.querySelectorAll('[data-category]').forEach(link => {
            if (link.dataset.category === (params.get('category') || '')) link.setAttribute('aria-current', 'true');
            else link.removeAttribute('aria-current');
        });
        document.querySelectorAll('.ffh-nav > .ffh-wrap > a').forEach(link => {
            const target = new URL(link.href).searchParams;
            const on = target.get('category') ? target.get('category') === params.get('category') : params.get('sale') === '1';
            if (on) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });
        const search = document.getElementById('headerSearchInput');
        if (search) search.value = params.get('q') || '';
        sort.value = params.get('sort') || 'price_desc';
        if (sort.selectedIndex < 0) sort.value = 'price_desc';
        const brands = (params.get('brands') || '').split(',');
        panel.querySelectorAll('[data-brand]').forEach(box => { box.checked = brands.includes(box.dataset.brand); });
        stock.checked = params.get('stock') === '1';
        price.min_price.value = params.get('min_price') || '';
        price.max_price.value = params.get('max_price') || '';
        placeRange();
    }

    // Counts beside each option; options that would give nothing are hidden, long lists are shortened
    function syncCounts() {
        const { facets, filters, count } = results.querySelector('[data-results]').dataset;
        const counts = JSON.parse(facets);
        const all = Object.values(counts.categories).reduce((sum, n) => sum + n, 0);

        panel.querySelectorAll('.ffh-filter-list').forEach(list => {
            let shown = 0;
            let extra = 0;
            list.querySelectorAll('li').forEach(item => {
                const option = item.querySelector('[data-category], [data-brand]');
                const isBrand = 'brand' in option.dataset;
                const n = isBrand ? counts.brands[option.dataset.brand] || 0 : option.dataset.category ? counts.categories[option.dataset.category] || 0 : all;
                const on = isBrand ? option.checked : option.hasAttribute('aria-current');
                item.querySelector('[data-count]').textContent = n;
                item.hidden = !n && !on && option.dataset.category !== '';
                if (!item.hidden) shown++;
                const isExtra = !item.hidden && !on && shown > Number(list.dataset.limit);
                item.classList.toggle('is-extra', isExtra);
                if (isExtra) extra++;
            });
            list.dataset.extra = extra;
            labelMore(list);
        });

        panel.querySelector('[data-stock-count]').textContent = counts.stock;
        panel.querySelector('[data-total]').textContent = count.replace(/\D/g, '') || '0';
        panel.querySelector('[data-clear]').hidden = filters === '0';
        root.querySelectorAll('.ffh-filter-total').forEach(badge => {
            badge.textContent = filters;
            badge.hidden = filters === '0';
        });
    }

    function labelMore(list) {
        let more = list.nextElementSibling;
        if (!more) {
            more = document.createElement('button');
            more.type = 'button';
            more.className = 'ffh-filter-more';
            more.addEventListener('click', () => { list.classList.toggle('is-open'); labelMore(list); });
            list.after(more);
        }
        const open = list.classList.contains('is-open');
        more.hidden = list.dataset.extra === '0';
        more.setAttribute('aria-expanded', open);
        more.textContent = open ? text.less : text.more.replace(':count', list.dataset.extra);
    }

    /* ── Price slider ── */
    const range = price.querySelector('.ffh-range');
    const stops = JSON.parse(range.dataset.stops);
    const low = range.querySelector('[data-range="min"]');
    const high = range.querySelector('[data-range="max"]');

    function placeRange() {
        const min = Number(price.min_price.value) || 0;
        const max = Number(price.max_price.value);
        low.value = Math.max(0, stops.findLastIndex(stop => stop <= min));
        const index = stops.findIndex(stop => stop >= max);
        high.value = !max || index < 0 ? stops.length : index;
        paintRange();
    }

    function paintRange() {
        range.style.setProperty('--from', low.value / stops.length);
        range.style.setProperty('--to', high.value / stops.length);
        // Both handles at the far end: keep the lower one within reach
        low.style.zIndex = Number(low.value) >= stops.length - 1 ? 2 : '';
        const money = i => i >= stops.length ? text.noLimit : stops[i].toLocaleString('fr-FR');
        low.setAttribute('aria-valuetext', money(low.value));
        high.setAttribute('aria-valuetext', money(high.value));
    }

    range.addEventListener('input', e => {
        if (e.target === low) low.value = Math.min(low.value, high.value - 1);
        else high.value = Math.max(high.value, Number(low.value) + 1);
        price.min_price.value = stops[low.value] || '';
        price.max_price.value = stops[high.value] || '';
        paintRange();
    });

    function applyPrice() {
        const { min_price: min, max_price: max } = price;
        if (min.value && max.value && Number(min.value) > Number(max.value)) [min.value, max.value] = [max.value, min.value];
        const url = urlWith({ min_price: min.value, max_price: max.value });
        if (url !== window.location.href) show(url);
    }

    root.addEventListener('click', e => {
        const link = e.target.closest('[data-category], [data-shop-link], [data-load-more]');
        if (!link || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        e.preventDefault();
        if (link.matches('[data-load-more]')) {
            if (!link.classList.contains('is-busy')) showMore(link, e.detail === 0);
        } else if (link.matches('[data-category]')) {
            show(urlWith({ category: link.dataset.category }));
        } else {
            show(link.href);
        }
    });
    sort.addEventListener('change', () => show(urlWith({ sort: sort.value === 'price_desc' ? '' : sort.value })));
    price.addEventListener('submit', e => { e.preventDefault(); applyPrice(); });
    price.addEventListener('change', applyPrice);
    stock.addEventListener('change', () => show(urlWith({ stock: stock.checked ? '1' : '' })));
    panel.addEventListener('change', e => {
        if (!e.target.matches('[data-brand]')) return;
        show(urlWith({ brands: [...panel.querySelectorAll('[data-brand]:checked')].map(box => box.dataset.brand).join(',') }));
    });
    window.addEventListener('popstate', () => show(window.location.href, false));

    syncFilters();
    syncCounts();
    reveal(results.querySelectorAll('.ffh-card'));
})();
</script>
@endpush
