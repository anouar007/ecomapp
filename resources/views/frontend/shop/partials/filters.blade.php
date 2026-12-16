{{-- Shop filters. Expects $categories, $facets (product counts for the current filters) and $priceStops --}}
@php
    $brands = array_filter(explode(',', (string) request('brands')));
    $symbol = setting('currency_symbol', '$') ?: '$';
    $chevron = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 9l7 7 7-7"></path></svg>';
@endphp
<details class="ffh-filter" open>
    <summary>{{ __('Categories') }}{!! $chevron !!}</summary>
    <ul class="ffh-filter-list" data-limit="8">
        <li><a href="{{ route('shop.index') }}" data-category="" @if(!request('category')) aria-current="true" @endif>{{ __('All products') }} <span data-count>{{ array_sum($facets['categories']) }}</span></a></li>
        @foreach($categories as $category)
        <li><a href="{{ route('shop.index', ['category' => $category->slug]) }}" data-category="{{ $category->slug }}" @if(request('category') === $category->slug) aria-current="true" @endif>{{ $category->short_name }} <span data-count>{{ $facets['categories'][$category->slug] ?? 0 }}</span></a></li>
        @endforeach
    </ul>
</details>

<details class="ffh-filter" open>
    <summary>{{ __('Price') }}{!! $chevron !!}</summary>
    <form action="{{ route('shop.index') }}" method="GET" id="shopPrice">
        <div class="ffh-range" data-stops="{{ json_encode($priceStops) }}">
            <span class="ffh-range-fill"></span>
            <input type="range" min="0" max="{{ count($priceStops) }}" value="0" data-range="min" aria-label="{{ __('Minimum price') }}">
            <input type="range" min="0" max="{{ count($priceStops) }}" value="{{ count($priceStops) }}" data-range="max" aria-label="{{ __('Maximum price') }}">
        </div>
        <div class="ffh-price-fields">
            <label><span class="visually-hidden">{{ __('Minimum price') }}</span><i>{{ $symbol }}</i><input type="number" name="min_price" min="0" inputmode="numeric" placeholder="{{ __('Min') }}" value="{{ request('min_price') }}"></label>
            <span aria-hidden="true">–</span>
            <label><span class="visually-hidden">{{ __('Maximum price') }}</span><i>{{ $symbol }}</i><input type="number" name="max_price" min="0" inputmode="numeric" placeholder="{{ __('Max') }}" value="{{ request('max_price') }}"></label>
        </div>
        <button type="submit" class="visually-hidden" tabindex="-1">{{ __('Apply') }}</button>
    </form>
</details>

<details class="ffh-filter" open>
    <summary>{{ __('Brands') }}{!! $chevron !!}</summary>
    <ul class="ffh-filter-list" data-limit="7">
        @foreach($facets['brands'] as $brand => $count)
        <li><label><input type="checkbox" data-brand="{{ $brand }}" autocomplete="off" @checked(in_array($brand, $brands, true))> <bdi>{{ $brand }}</bdi> <span data-count>{{ $count }}</span></label></li>
        @endforeach
    </ul>
</details>

<div class="ffh-filter ffh-filter-stock">
    <label>
        <span>{{ __('In stock only') }} <small data-stock-count>{{ $facets['stock'] }}</small></span>
        <input type="checkbox" role="switch" id="shopStock" autocomplete="off" @checked(request()->boolean('stock'))>
    </label>
</div>
