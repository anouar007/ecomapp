@extends('layouts.frontend')

@section('meta_title', $product->name . ' — ' . setting('app_name', 'Full Frame House') . ' Maroc')
@section('meta_description', Str::limit(strip_tags($product->description), 155) ?: $product->name . ' — ' . setting('app_name', 'Full Frame House'))
@section('meta_type', 'product')
@section('meta_image', $product->thumbnail)

@section('extra_meta')
<meta property="product:price:amount" content="{{ $product->isOnSale() ? $product->sale_price : $product->price }}">
<meta property="product:price:currency" content="{{ setting('currency_code', 'MAD') }}">
<meta property="product:availability" content="{{ $product->isInStock() ? 'in stock' : 'out of stock' }}">
<meta property="product:condition" content="new">
<meta property="product:retailer_item_id" content="{{ $product->sku ?? ('PROD-' . $product->id) }}">
@endsection

@section('json_ld')
<script type="application/ld+json">
[
  {
    "@context": "https://schema.org/",
    "@type": "Product",
    "name": "{{ addslashes($product->name) }}",
    "image": ["{{ $product->thumbnail }}"],
    "description": "{{ addslashes(Str::limit(strip_tags($product->description), 155)) }}",
    "sku": "{{ $product->sku ?? 'PROD-' . $product->id }}",
    "offers": {
      "@type": "Offer",
      "url": "{{ url()->current() }}",
      "priceCurrency": "{{ setting('currency_code', 'MAD') }}",
      "price": "{{ $product->isOnSale() ? $product->sale_price : $product->price }}",
      "itemCondition": "https://schema.org/NewCondition",
      "availability": "{{ $product->isInStock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' }}"
    }
  }
]
</script>
@endsection

@section('content')

{{-- BREADCRUMB --}}
<section class="pdp-breadcrumb-bar">
    <div class="container">
        <nav class="pdp-breadcrumb" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ url('/') }}"><i class="fas fa-home"></i></a>
            <span class="pdp-bc-sep">/</span>
            <a href="{{ route('shop.index') }}">{{ __('Catalogue') }}</a>
            @if($product->category_name)
                <span class="pdp-bc-sep">/</span>
                <a href="{{ route('shop.index', ['category' => optional($product->category)->slug]) }}">{{ __($product->category_name) }}</a>
            @endif
            <span class="pdp-bc-sep">/</span>
            <span class="pdp-bc-current">{{ Str::limit($product->name, 40) }}</span>
        </nav>
    </div>
</section>

{{-- MAIN PRODUCT LAYOUT --}}
@php $description = $product->descriptionParts(); @endphp
<section class="pdp-body">
    <div class="container">

        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        <div class="pdp-card">
            <div class="row g-0">

                {{-- IMAGE PANEL --}}
                <div class="col-lg-6 pdp-image-panel">
                    <div class="pdp-main-image-wrap" id="zoomWrap" onmousemove="pdpZoom(event)">
                        <img id="mainImage" src="{{ $product->large_image }}"
                             alt="{{ $product->name }}" class="pdp-main-image">

                        <div class="pdp-badges">
                            @if(!$product->isInStock())
                                <span class="pdp-badge pdp-badge--oos">{{ __('Out of stock') }}</span>
                            @elseif($product->created_at->diffInDays(now()) < 14)
                                <span class="pdp-badge pdp-badge--new">{{ __('New') }}</span>
                            @elseif($product->isOnSale())
                                <span class="pdp-badge pdp-badge--sale">−{{ $product->discount_percentage }}%</span>
                            @endif
                        </div>
                    </div>

                    @if($product->images->count() > 0)
                    <div class="pdp-thumbs">
                        <div class="pdp-thumb active" onclick="pdpChangeImage('{{ $product->large_image }}', this)">
                            <img src="{{ $product->card_image ?? $product->thumbnail }}" alt="{{ __('Product') }}" onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';">
                        </div>
                        @foreach($product->images as $img)
                            @if($img->url !== $product->thumbnail)
                            <div class="pdp-thumb" onclick="pdpChangeImage('{{ $img->large_url }}', this)">
                                <img src="{{ $img->large_url }}" loading="lazy" alt="{{ __('View') }} {{ $loop->iteration }}" onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';">
                            </div>
                            @endif
                        @endforeach
                    </div>
                    @endif
                </div>

                {{-- INFO PANEL --}}
                <div class="col-lg-6 pdp-info-panel">
                    @if($product->category_name)
                    <div class="pdp-cat-label">{{ __($product->category_name) }}</div>
                    @endif

                    <h1 class="pdp-title">{{ $product->name }}</h1>

                    <div class="pdp-price-row">
                        @if($product->isOnSale())
                            <span class="pdp-price-main">{{ $product->formatted_sale_price }}</span>
                            <span class="pdp-price-old">{{ $product->formatted_price }}</span>
                            <span class="pdp-discount-badge">−{{ $product->discount_percentage }}%</span>
                        @else
                            <span class="pdp-price-main">{{ $product->formatted_price }}</span>
                        @endif
                        @if($product->isInStock())
                            <span class="pdp-stock-badge pdp-stock-badge--in">
                                <i class="fas fa-check-circle me-1"></i>{{ __('In stock') }}
                            </span>
                        @else
                            <span class="pdp-stock-badge pdp-stock-badge--out">
                                <i class="fas fa-times-circle me-1"></i>{{ __('Out of stock') }}
                            </span>
                        @endif
                    </div>

                    @if($description['text'] || $description['specs'])
                    <div class="ffh-pdp-intro">
                        @if($description['text'])
                        <p dir="auto">{{ $description['text'] }}</p>
                        @endif
                        <a href="#description" class="ffh-link">{{ __('See the full description') }}</a>
                    </div>
                    @endif

                    <div class="pdp-divider"></div>

                    <form id="addToCartForm" onsubmit="pdpAddToCart(event)">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <div class="pdp-cart-row">
                            <div class="pdp-qty-wrap">
                                <button type="button" class="pdp-qty-btn" onclick="pdpChangeQty(-1)">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <input type="number" name="quantity" id="pdpQty" value="1"
                                       min="1" max="{{ $product->stock }}" class="pdp-qty-input">
                                <button type="button" class="pdp-qty-btn" onclick="pdpChangeQty(1)">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <button type="submit" id="addToCartBtn" class="pdp-add-btn"
                                    {{ !$product->isInStock() ? 'disabled' : '' }}>
                                <i class="fas fa-cart-plus me-2"></i>
                                <span id="addToCartText">{{ __('Add to Cart') }}</span>
                            </button>
                        </div>
                    </form>

                    <div class="pdp-trust-row">
                        <div class="pdp-trust-pill"><i class="fas fa-shield-halved"></i> {{ __('2-Year Warranty') }}</div>
                        <div class="pdp-trust-pill"><i class="fas fa-truck-fast"></i> {{ __('Secure Delivery 24/48h') }}</div>
                        <div class="pdp-trust-pill"><i class="fas fa-file-invoice"></i> {{ __('ICE Invoicing') }}</div>
                        <div class="pdp-trust-pill"><i class="fas fa-video"></i> {{ __('Showroom Demo Casablanca') }}</div>
                    </div>
                </div>

            </div>
        </div>

        {{-- DESCRIPTION --}}
        @if($description['text'] || $description['specs'])
        <section class="ffh-pdp-description" id="description">
            @if($description['text'])
            <div>
                <h2>{{ __('Description') }}</h2>
                <p dir="auto">{!! nl2br(e($description['text'])) !!}</p>
            </div>
            @endif
            @if($description['specs'])
            <div>
                <h2>{{ __('Technical specifications') }}</h2>
                <table>
                    @foreach($description['specs'] as $spec)
                    <tr>
                        <th scope="row"><bdi>{{ __($spec['label']) }}</bdi></th>
                        <td><bdi>{{ $spec['value'] }}</bdi></td>
                    </tr>
                    @endforeach
                </table>
            </div>
            @endif
        </section>
        @endif

        {{-- RELATED PRODUCTS --}}
        @if($relatedProducts->count() > 0)
        <div class="pdp-related mt-5">
            <div class="pdp-related-header">
                <h3 class="pdp-related-title">{{ __('Related products') }}</h3>
                <a href="{{ route('shop.index') }}" class="pdp-related-link">
                    {{ __('See all') }} <i class="fas {{ app()->getLocale() === 'ar' ? 'fa-arrow-left ms-1' : 'fa-arrow-right ms-1' }}"></i>
                </a>
            </div>
            <div class="row g-4">
                @foreach($relatedProducts as $related)
                <div class="col-6 col-md-3">
                    @include('frontend.partials.product-card', ['product' => $related])
                </div>
                @endforeach
            </div>
        </div>
        @endif

    </div>
</section>

@endsection

@push('scripts')
<script>
function pdpZoom(e) {
    const wrap = document.getElementById('zoomWrap');
    const img  = document.getElementById('mainImage');
    if (!img) return;
    const x = (e.offsetX / wrap.offsetWidth)  * 100;
    const y = (e.offsetY / wrap.offsetHeight) * 100;
    img.style.transformOrigin = `${x}% ${y}%`;
}

function pdpChangeImage(src, thumb) {
    const mainImg = document.getElementById('mainImage');
    if (!mainImg) return;
    mainImg.style.opacity = '0';
    setTimeout(() => {
        mainImg.src = src;
        mainImg.style.opacity = '1';
    }, 120);
    document.querySelectorAll('.pdp-thumb').forEach(t => t.classList.remove('active'));
    thumb.classList.add('active');
}

function pdpChangeQty(delta) {
    const inp = document.getElementById('pdpQty');
    const max = parseInt(inp.max) || 9999;
    const val = Math.min(max, Math.max(1, parseInt(inp.value) + delta));
    inp.value = val;
}

function pdpAddToCart(event) {
    event.preventDefault();
    const btn      = document.getElementById('addToCartBtn');
    const btnText  = document.getElementById('addToCartText');
    const quantity = document.getElementById('pdpQty').value;
    const productId = {{ $product->id }};

    btn.disabled = true;
    const orig = btnText.innerHTML;
    btnText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> {{ __('Adding...') }}';

    fetch(`{{ url('/cart/add') }}/${productId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ quantity: parseInt(quantity) })
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        btnText.innerHTML = orig;
        if (data.success) {
            ['header-cart-count', 'header-cart-count-mobile'].forEach(id => {
                const badge = document.getElementById(id);
                if (badge && data.cartCount !== undefined) badge.textContent = data.cartCount;
            });
            if (typeof window.updateFloatingCheckout === 'function') {
                window.updateFloatingCheckout(data.cartCount, data.cartTotal);
            }
            if (typeof refreshMiniCart === 'function') refreshMiniCart();
            Swal.fire({ toast:true, position:'top-end', icon:'success',
                title:'{{ __('Added to cart!') }}',
                text:'{{ addslashes($product->name) }}',
                showConfirmButton:false, timer:2500,
                background:'#1a1a2e', color:'#fff' });
        } else {
            throw new Error(data.message || '{{ __('Error') }}');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btnText.innerHTML = orig;
        Swal.fire({ icon:'error', title:'{{ __('Error') }}', text: err.message || '{{ __('Cannot add to cart.') }}', confirmButtonText: '{{ __('OK') }}' });
    });
}
</script>
@endpush
