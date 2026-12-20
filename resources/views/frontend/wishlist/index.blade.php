@extends('layouts.frontend')

@section('meta_title', __('My Wishlist') . ' - ' . setting('app_name', 'cameralik'))

@section('content')
<section class="clk-page-head">
    <div class="clk-wrap"><div class="clk-teal is-orange">
        <nav class="clk-crumbs" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ url('/') }}">{{ __('Accueil') }}</a>
            <span class="sep" aria-hidden="true">/</span>
            <span aria-current="page">{{ __('My Wishlist') }}</span>
        </nav>
        <h1 class="clk-h1">{{ __('My Wishlist') }}</h1>
    </div></div>
</section>

<section class="clk-section flush-top">
    <div class="clk-wrap">
        @if($wishlistItems->count() > 0)
        <div class="clk-products" id="wishlistGrid">
            @foreach($wishlistItems as $item)
            @php $product = $item->product; @endphp
            <div class="position-relative" id="wishlist-item-{{ $product->id }}" data-wishlist-item>
                <button type="button" class="clk-wish-remove"
                        onclick="removeFromWishlist(event, {{ $product->id }}, this)"
                        data-product-id="{{ $product->id }}"
                        aria-label="{{ __('Remove from wishlist') }}"
                        title="{{ __('Remove from wishlist') }}">
                    <i class="fas fa-xmark" aria-hidden="true"></i>
                </button>
                @include('frontend.partials.product_card_slider', ['product' => $product])
            </div>
            @endforeach
        </div>

        <div class="mt-5">
            {{ $wishlistItems->links() }}
        </div>
        @else
        <div class="clk-empty">
            <div class="glyph"><i class="far fa-heart" aria-hidden="true"></i></div>
            <h2>{{ __('Your wishlist is empty') }}</h2>
            <p>{{ __('Gardez ici le matériel qui vous intéresse pour le retrouver plus tard.') }}</p>
            <a href="{{ route('shop.index') }}" class="clk-btn primary">{{ __('Start Shopping') }}</a>
        </div>
        @endif
    </div>
</section>

<script>
function removeFromWishlist(e, productId, btn) {
    if(!confirm('{{ __('Remove from wishlist?') }}')) return;
    
    fetch("{{ route('wishlist.toggle') }}", {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ product_id: productId })
    })
    .then(response => response.json())
    .then(data => {
        if(data.status === 'removed') {
            const item = document.getElementById('wishlist-item-' + productId);
            if (item) item.remove();
            if (document.querySelectorAll('[data-wishlist-item]').length === 0) {
                location.reload();
            }
        }
    })
    .catch(console.error);
}
</script>
@endsection
