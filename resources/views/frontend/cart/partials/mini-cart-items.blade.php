@php $total = 0; @endphp
@forelse(session('cart', []) as $id => $details)
    @php $total += $details['price'] * $details['quantity']; @endphp
    <div class="cart-item bg-white p-3 rounded-4 shadow-sm mb-3 position-relative border border-light" id="cart-item-{{ $id }}">
        <div class="d-flex align-items-center">
            <div class="flex-shrink-0 {{ app()->getLocale() === 'ar' ? 'ms-3' : 'me-3' }} position-relative">
                @php
                    $imgSrc = (isset($details['image']) && (str_starts_with($details['image'], 'http') || str_starts_with($details['image'], '/') || str_starts_with($details['image'], 'images/'))) 
                        ? asset(ltrim($details['image'], '/')) 
                        : (isset($details['image']) ? Storage::url($details['image']) : asset('images/camera/cat_cameras.jpg'));
                @endphp
                <img src="{{ $imgSrc }}" alt="{{ $details['name'] }}" width="80" height="80" class="rounded-3 object-fit-cover" style="width: 80px; height: 80px;" onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';">
                <span class="position-absolute top-0 {{ app()->getLocale() === 'ar' ? 'end-0' : 'start-0' }} translate-middle badge rounded-pill bg-light text-dark border shadow-sm" style="font-size: 0.7rem;">x{{ $details['quantity'] }}</span>
            </div>
            <div class="flex-grow-1 min-w-0">
                <div class="d-flex align-items-center flex-wrap gap-1 mb-1">
                    <h6 class="fw-bold mb-0 text-truncate {{ app()->getLocale() === 'ar' ? 'ps-4' : 'pe-4' }}" title="{{ $details['name'] }}">{{ $details['name'] }}</h6>
                    @if(!empty($details['variant_name']))
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;">
                            <i class="fas fa-layer-group me-1"></i>{{ $details['variant_name'] }}
                        </span>
                    @endif
                </div>
                <p class="mb-2 text-muted small">{{ $details['category_name'] ?? __('Product') }}</p>
                
                <div class="d-flex align-items-center justify-content-between mt-2">
                    <span class="text-primary fw-bold" style="font-size: 1.1rem;">{{ currency($details['price']) }}</span>
                    
                    <div class="quantity-control bg-light rounded-pill d-flex align-items-center px-1 border">
                        <button class="btn btn-sm btn-link text-dark text-decoration-none p-1 border-0" onclick="updateQty('{{ $id }}', {{ $details['quantity'] - 1 }})" aria-label="-">
                            <i class="fas fa-minus" style="font-size: 0.7rem;"></i>
                        </button>
                        <input type="text" class="form-control form-control-sm border-0 bg-transparent text-center fw-bold p-0" value="{{ $details['quantity'] }}" readonly style="width: 30px;">
                        <button class="btn btn-sm btn-link text-dark text-decoration-none p-1 border-0" onclick="updateQty('{{ $id }}', {{ $details['quantity'] + 1 }})" aria-label="+">
                            <i class="fas fa-plus" style="font-size: 0.7rem;"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <button type="button" class="mini-cart-item-remove position-absolute {{ app()->getLocale() === 'ar' ? 'start-0' : 'end-0' }}" onclick="removeItem('{{ $id }}')" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}">
            <i class="fas fa-trash-alt"></i>
        </button>
    </div>
@empty
    <div class="text-center py-5 mt-5">
        <div class="mb-4 bg-white rounded-circle d-inline-flex align-items-center justify-content-center shadow-sm" style="width: 100px; height: 100px;">
            <i class="fas fa-shopping-basket fa-3x text-muted opacity-25"></i>
        </div>
        <div class="h5 fw-bold text-dark">{{ __('Your cart is empty') }}</div>
        <p class="text-muted small mb-4">{{ __("You haven't added anything yet.") }}</p>
        <a href="{{ route('shop.index') }}" class="btn btn-primary rounded-pill px-5 shadow-sm">{{ __('Start Shopping') }}</a>
    </div>
@endforelse
