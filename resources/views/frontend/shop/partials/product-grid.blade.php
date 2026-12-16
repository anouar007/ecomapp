{{-- Shop results: active filters, products and "show more". Also returned alone when the page filters without reloading. --}}
@php
    $query = request()->query();
    $without = fn (...$keys) => route('shop.index', \Illuminate\Support\Arr::except($query, [...$keys, 'page']));
    $search = request('q') ?? request('search') ?? request('brand');
    $brands = array_filter(explode(',', (string) request('brands')));
    $min = request('min_price');
    $max = request('max_price');

    $chips = [];
    if (request()->filled('category')) $chips[] = [$categories->firstWhere('slug', request('category'))?->short_name ?? request('category'), $without('category')];
    if ($search) $chips[] = ['« ' . $search . ' »', $without('q', 'search', 'brand')];
    foreach ($brands as $brand) {
        $others = implode(',', array_diff($brands, [$brand]));
        $chips[] = [$brand, $others ? route('shop.index', ['brands' => $others] + \Illuminate\Support\Arr::except($query, ['brands', 'page'])) : $without('brands')];
    }
    if (request()->boolean('stock')) $chips[] = [__('In stock only'), $without('stock')];
    if (request()->boolean('sale')) $chips[] = [__('Promotions'), $without('sale')];
    if ($min || $max) $chips[] = [$min && $max ? currency($min) . ' – ' . currency($max) : ($min ? '≥ ' . currency($min) : '≤ ' . currency($max)), $without('min_price', 'max_price')];
@endphp
<div data-results data-title="{{ $title }}" data-count="{{ trans_choice('{1} :count product|[0,*] :count products', $products->total()) }}" data-filters="{{ count($chips) }}" data-facets="{{ json_encode($facets) }}">
    @if($chips)
    <div class="ffh-chips">
        @foreach($chips as [$label, $url])
        <a href="{{ $url }}" data-shop-link aria-label="{{ __('Remove the filter: :name', ['name' => $label]) }}"><bdi>{{ $label }}</bdi> <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"></path></svg></a>
        @endforeach
        @if(count($chips) > 1)
        <a href="{{ route('shop.index') }}" data-shop-link class="is-clear">{{ __('Clear all') }}</a>
        @endif
    </div>
    @endif

    @if($products->isEmpty())
    <div class="ffh-shop-empty">
        <h2>{{ __('No product found') }}</h2>
        <p>{{ __('Modify your filters or search to see more results.') }}</p>
        <a href="{{ route('shop.index') }}" data-shop-link class="ffh-btn ffh-btn-red">{{ __('See all products') }}</a>
    </div>
    @else
    <div class="ffh-shop-grid" data-grid>
        @foreach($products as $product)
            @include('frontend.partials.product-card')
        @endforeach
    </div>

    <div class="ffh-shop-more" data-more>
        @if($products->total() > $products->perPage())
        <p>{{ __(':shown of :total products', ['shown' => $products->lastItem(), 'total' => $products->total()]) }}</p>
        <span class="ffh-shop-progress"><span style="width: {{ round($products->lastItem() / $products->total() * 100, 1) }}%"></span></span>
        @endif
        @if($products->hasMorePages())
        <a href="{{ $products->nextPageUrl() }}" class="ffh-btn ffh-btn-outline" data-load-more data-next-count="{{ min($products->perPage(), $products->total() - $products->lastItem()) }}">{{ __('Show more products') }}</a>
        @endif
    </div>
    @endif
</div>
