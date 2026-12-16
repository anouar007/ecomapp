{{-- Home page: a panel about one category, next to its products. Expects $feature --}}
@php $category = $feature['category']; @endphp
<section class="ffh-section ffh-feature {{ $feature['image'] ? 'has-photo' : '' }}">
    <div class="ffh-feature-panel">
        @if($feature['image'])
        <img src="{{ asset($feature['image']) }}" alt="" loading="lazy">
        @endif
        <h2>{{ __($feature['title']) }}</h2>
        <p>{{ __($feature['text']) }}</p>
        <a href="{{ route('shop.index', ['category' => $category->slug]) }}" class="ffh-btn {{ $feature['image'] ? 'ffh-btn-red' : 'ffh-btn-white' }}">{{ trans_choice('{1} See the product|[0,*] See the :count products', $category->products_count) }}</a>
    </div>
    @foreach($feature['products'] as $product)
        @include('frontend.partials.product-card')
    @endforeach
</section>
