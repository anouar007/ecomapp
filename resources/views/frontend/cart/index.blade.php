@extends('layouts.frontend')

@section('meta_title', 'Mon Panier — ' . setting('app_name', 'Solina Gallery'))

@section('content')
@php
    $cartItems = session('cart', []);
    $totalQty = collect($cartItems)->sum('quantity');
    $total = collect($cartItems)->sum(function ($item) {
        return ((float) ($item['price'] ?? 0)) * ((int) ($item['quantity'] ?? 1));
    });
    $legacyCategories = ['Matériel Pro', 'Accessoires', 'Product'];
@endphp

<div class="cart-page solina-cart-page">
    <div class="clk-wrap solina-cart-wrap">

        {{-- ── Editorial Header & 3-Step Order Indicator ── --}}
        <div class="solina-cart-header">
            <ol class="solina-cart-steps" aria-label="Étapes de commande">
                <li class="is-active" aria-current="step">
                    <span class="step-num">01</span>
                    <span class="step-label">Panier</span>
                </li>
                <li class="step-sep" aria-hidden="true"></li>
                <li>
                    <span class="step-num">02</span>
                    <span class="step-label">Livraison</span>
                </li>
                <li class="step-sep" aria-hidden="true"></li>
                <li>
                    <span class="step-num">03</span>
                    <span class="step-label">Confirmation</span>
                </li>
            </ol>

            <div class="solina-cart-head-row">
                <div>
                    <span class="solina-cart-eyebrow">SÉLECTION SOLINA</span>
                    <h1 class="solina-cart-title">Mon Panier</h1>
                    @if(count($cartItems) > 0)
                        <p class="solina-cart-subtitle mb-0">
                            <span id="cart-header-badge">{{ $totalQty }} {{ $totalQty > 1 ? 'pièces sélectionnées' : 'pièce sélectionnée' }}</span>
                            <span class="sep" aria-hidden="true">·</span>
                            Vérifiez votre sélection avant la livraison.
                        </p>
                    @endif
                </div>

                @if(count($cartItems) > 0)
                    <a href="{{ route('shop.index') }}" class="solina-cart-back-link d-none d-sm-inline-flex">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 12H5"/>
                            <path d="M12 19l-7-7 7-7"/>
                        </svg>
                        <span>Continuer mes achats</span>
                    </a>
                @endif
            </div>
        </div>

        @if(count($cartItems) > 0)
        <div class="row g-4 g-xl-5 align-items-start">
            {{-- ── ITEMS COLUMN ── --}}
            <div class="col-lg-8">

                {{-- ── MOBILE VIEW: Refined Editorial Item Cards (d-md-none) ── --}}
                <div class="solina-cart-mobile d-md-none">
                    @foreach($cartItems as $id => $details)
                    @php
                        $cartImg = (isset($details['image']) && (str_starts_with($details['image'], 'http') || str_starts_with($details['image'], '/') || str_starts_with($details['image'], 'images/')))
                            ? asset(ltrim($details['image'], '/'))
                            : (isset($details['image']) ? Storage::url($details['image']) : asset('images/solina/hero-editorial.jpg'));
                        $baseProdId = $details['product_id'] ?? explode('_', (string) $id)[0];
                        $rawCat = $details['category_name'] ?? '';
                        $catLabel = (!empty($rawCat) && !in_array($rawCat, $legacyCategories, true)) ? $rawCat : 'Collection Solina';
                    @endphp
                    <div class="solina-cart-mcard cart-row-{{ $id }}" id="cart-row-mobile-{{ $id }}">
                        <div class="solina-cart-mcard-inner">
                            <a href="{{ route('shop.show', $baseProdId) }}" class="solina-cart-thumb solina-cart-thumb--mobile flex-shrink-0 text-decoration-none">
                                <img src="{{ $cartImg }}" alt="{{ $details['name'] }}" width="84" height="84" onerror="this.onerror=null; this.src='{{ asset('images/solina/hero-editorial.jpg') }}';">
                            </a>

                            <div class="solina-cart-mcard-body flex-grow-1 min-w-0">
                                <div class="d-flex align-items-start justify-content-between gap-2 mb-1">
                                    <div class="min-w-0">
                                        <span class="solina-cart-cat">{{ $catLabel }}</span>
                                        <h3 class="solina-cart-item-title solina-cart-item-title--mobile">
                                            <a href="{{ route('shop.show', $baseProdId) }}">{{ $details['name'] }}</a>
                                        </h3>
                                        @if(!empty($details['variant_name']))
                                            <span class="solina-cart-variant">{{ $details['variant_name'] }}</span>
                                        @endif
                                    </div>
                                    <button type="button" class="solina-cart-remove solina-cart-remove--mobile flex-shrink-0" onclick="removeItem('{{ $id }}')" title="Retirer cette pièce" aria-label="Retirer cette pièce">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M18 6L6 18"/>
                                            <path d="M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </div>

                                <div class="d-flex align-items-center justify-content-between gap-2 mt-3">
                                    <div class="solina-cart-stepper">
                                        <button type="button" class="solina-cart-step-btn" onclick="changeCartQty('{{ $id }}', -1)" aria-label="Diminuer la quantité">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                                <path d="M5 12h14"/>
                                            </svg>
                                        </button>
                                        <input type="text" class="solina-cart-qty cart-item-qty-{{ $id }}" id="cart-item-qty-mobile-{{ $id }}" value="{{ $details['quantity'] }}" readonly aria-label="Quantité">
                                        <button type="button" class="solina-cart-step-btn" onclick="changeCartQty('{{ $id }}', 1)" aria-label="Augmenter la quantité">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                                <path d="M12 5v14"/>
                                                <path d="M5 12h14"/>
                                            </svg>
                                        </button>
                                    </div>

                                    <div class="text-end">
                                        <div class="solina-cart-line-total cart-item-total-{{ $id }}" id="cart-item-total-mobile-{{ $id }}">
                                            {{ currency($details['price'] * $details['quantity']) }}
                                        </div>
                                        <div class="solina-cart-unit-hint {{ $details['quantity'] > 1 ? '' : 'd-none' }}" id="cart-item-unit-hint-mobile-{{ $id }}">
                                            {{ currency($details['price']) }} / pièce
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- ── DESKTOP VIEW: Editorial Table (d-none d-md-block) ── --}}
                <div class="solina-cart-table-card d-none d-md-block">
                    <div class="table-responsive">
                        <table class="solina-cart-table">
                            <thead>
                                <tr>
                                    <th scope="col">Pièce</th>
                                    <th scope="col" class="text-center" style="width: 132px;">Prix unitaire</th>
                                    <th scope="col" class="text-center" style="width: 146px;">Quantité</th>
                                    <th scope="col" class="text-end" style="width: 132px;">Total</th>
                                    <th scope="col" style="width: 56px;"><span class="visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($cartItems as $id => $details)
                                @php
                                    $cartImg = (isset($details['image']) && (str_starts_with($details['image'], 'http') || str_starts_with($details['image'], '/') || str_starts_with($details['image'], 'images/')))
                                        ? asset(ltrim($details['image'], '/'))
                                        : (isset($details['image']) ? Storage::url($details['image']) : asset('images/solina/hero-editorial.jpg'));
                                    $baseProdId = $details['product_id'] ?? explode('_', (string) $id)[0];
                                    $rawCat = $details['category_name'] ?? '';
                                    $catLabel = (!empty($rawCat) && !in_array($rawCat, $legacyCategories, true)) ? $rawCat : 'Collection Solina';
                                @endphp
                                <tr class="solina-cart-row cart-row-{{ $id }}" id="cart-row-{{ $id }}">
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <a href="{{ route('shop.show', $baseProdId) }}" class="solina-cart-thumb flex-shrink-0 text-decoration-none">
                                                <img src="{{ $cartImg }}" alt="{{ $details['name'] }}" width="82" height="82" onerror="this.onerror=null; this.src='{{ asset('images/solina/hero-editorial.jpg') }}';">
                                            </a>
                                            <div class="min-w-0">
                                                <span class="solina-cart-cat">{{ $catLabel }}</span>
                                                <h3 class="solina-cart-item-title">
                                                    <a href="{{ route('shop.show', $baseProdId) }}">{{ $details['name'] }}</a>
                                                </h3>
                                                @if(!empty($details['variant_name']))
                                                    <span class="solina-cart-variant">{{ $details['variant_name'] }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="solina-cart-unit-price">{{ currency($details['price']) }}</span>
                                    </td>
                                    <td class="text-center">
                                        <div class="solina-cart-stepper mx-auto">
                                            <button type="button" class="solina-cart-step-btn" onclick="changeCartQty('{{ $id }}', -1)" aria-label="Diminuer la quantité">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                                    <path d="M5 12h14"/>
                                                </svg>
                                            </button>
                                            <input type="text" class="solina-cart-qty cart-item-qty-{{ $id }}" id="cart-item-qty-{{ $id }}" value="{{ $details['quantity'] }}" readonly aria-label="Quantité">
                                            <button type="button" class="solina-cart-step-btn" onclick="changeCartQty('{{ $id }}', 1)" aria-label="Augmenter la quantité">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                                    <path d="M12 5v14"/>
                                                    <path d="M5 12h14"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <span class="solina-cart-line-total cart-item-total-{{ $id }}" id="cart-item-total-{{ $id }}">{{ currency($details['price'] * $details['quantity']) }}</span>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="solina-cart-remove" onclick="removeItem('{{ $id }}')" title="Retirer cette pièce" aria-label="Retirer cette pièce">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M18 6L6 18"/>
                                                <path d="M6 6l12 12"/>
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- ── ORDER SUMMARY COLUMN ── --}}
            <div class="col-lg-4">
                <aside class="solina-cart-summary">
                    <span class="solina-cart-summary-eyebrow">VOTRE COMMANDE</span>
                    <h2 class="solina-cart-summary-title">Récapitulatif</h2>

                    <div class="solina-cart-summary-rows">
                        <div class="solina-cart-summary-row">
                            <span>Sous-total</span>
                            <strong id="cart-summary-subtotal">{{ currency($total) }}</strong>
                        </div>

                        {{-- Promo Code Section (hidden per client request; DOM hooks preserved for JS safety) --}}
                        <div class="checkout-promo-box d-none" hidden aria-hidden="true" style="display: none !important;">
                            <label for="cart_promo_input">Code Promo / Réduction</label>
                            <span id="cart-coupon-badge" class="{{ !empty($appliedCoupon) ? '' : 'd-none' }}">Actif</span>
                            <div id="cart-promo-input-box" class="{{ !empty($appliedCoupon) ? 'd-none' : '' }}">
                                <input type="text" id="cart_promo_input" autocomplete="off" spellcheck="false">
                                <button type="button" id="btn-cart-apply-promo">Appliquer</button>
                                <div id="cart-promo-error" class="d-none"></div>
                            </div>
                            <div id="cart-promo-applied-box" class="{{ !empty($appliedCoupon) ? '' : 'd-none' }}">
                                <span id="cart-applied-code">{{ $appliedCoupon['code'] ?? '' }}</span>
                                <span id="cart-applied-hint"></span>
                                <button type="button" id="btn-cart-remove-promo">Retirer</button>
                            </div>
                        </div>

                        {{-- Discount Line (shown only if a discount is already active) --}}
                        <div class="solina-cart-summary-row is-discount {{ ($discount ?? 0) > 0 ? '' : 'd-none' }}" id="cart-discount-row">
                            <span>Réduction</span>
                            <strong id="cart-summary-discount">-{{ currency($discount ?? 0) }}</strong>
                        </div>

                        <div class="solina-cart-summary-row">
                            <span>Livraison</span>
                            <span class="solina-cart-shipping-val" id="cart-shipping-text">
                                @if(!empty($appliedCoupon['is_free_shipping']))
                                    <span class="solina-cart-free-shipping">Gratuit</span>
                                @else
                                    Calculée à l’étape suivante
                                @endif
                            </span>
                        </div>
                    </div>

                    <div class="solina-cart-summary-divider"></div>

                    <div class="solina-cart-total-row">
                        <div>
                            <span class="solina-cart-total-label">Total</span>
                            <span class="solina-cart-total-tax">Taxes incluses</span>
                        </div>
                        <strong class="solina-cart-total-amount" id="cart-summary-total">{{ currency(max(0, $total - ($discount ?? 0))) }}</strong>
                    </div>

                    <a href="{{ route('checkout.index') }}" class="solina-btn-primary solina-cart-checkout-btn w-100">
                        <span>Finaliser ma commande</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14"/>
                            <path d="M12 5l7 7-7 7"/>
                        </svg>
                    </a>

                    <a href="{{ route('shop.index') }}" class="solina-btn-outline solina-cart-continue-btn w-100 mt-2">
                        Continuer mes achats
                    </a>

                    <ul class="solina-cart-reassurance">
                        <li>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="5" width="20" height="14" rx="2"/>
                                <path d="M2 10h20"/>
                            </svg>
                            <span>Paiement à la livraison en espèces</span>
                        </li>
                        <li>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 3h15v13H1z"/>
                                <path d="M16 8h4l3 3v5h-7V8z"/>
                                <circle cx="5.5" cy="18.5" r="2.5"/>
                                <circle cx="18.5" cy="18.5" r="2.5"/>
                            </svg>
                            <span>Expédition soignée partout au Maroc</span>
                        </li>
                        <li>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                <path d="M9 12l2 2 4-4"/>
                            </svg>
                            <span>Emballage protégé &amp; vérifié en galerie</span>
                        </li>
                    </ul>
                </aside>
            </div>
        </div>
        @else
        {{-- ── EMPTY CART STATE ── --}}
        <div class="solina-cart-empty">
            <div class="solina-cart-empty-icon" aria-hidden="true">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <path d="M16 10a4 4 0 0 1-8 0"/>
                </svg>
            </div>
            <span class="solina-cart-eyebrow">VOTRE SÉLECTION</span>
            <h2 class="solina-cart-empty-title">Votre panier est vide</h2>
            <p class="solina-cart-empty-text">Parcourez nos collections d’art de la table, cloches en verre gravé et pièces décoratives pour composer votre intérieur.</p>
            <a href="{{ route('shop.index') }}" class="solina-btn-primary solina-cart-empty-btn">
                <span>Découvrir la boutique</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14"/>
                    <path d="M12 5l7 7-7 7"/>
                </svg>
            </a>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnApplyPromo = document.getElementById('btn-cart-apply-promo');
    const promoInput = document.getElementById('cart_promo_input');
    const promoError = document.getElementById('cart-promo-error');
    const inputBox = document.getElementById('cart-promo-input-box');
    const appliedBox = document.getElementById('cart-promo-applied-box');
    const appliedCode = document.getElementById('cart-applied-code');
    const appliedHint = document.getElementById('cart-applied-hint');
    const btnRemovePromo = document.getElementById('btn-cart-remove-promo');
    const discountRow = document.getElementById('cart-discount-row');
    const summaryDiscount = document.getElementById('cart-summary-discount');
    const summaryTotal = document.getElementById('cart-summary-total');
    const couponBadge = document.getElementById('cart-coupon-badge');
    const shippingText = document.getElementById('cart-shipping-text');

    if (btnApplyPromo && promoInput) {
        btnApplyPromo.addEventListener('click', function() {
            const code = promoInput.value.trim();
            if (!code) return;

            if (promoError) promoError.classList.add('d-none');
            btnApplyPromo.disabled = true;

            fetch("{{ route('cart.applyCoupon') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ code: code })
            })
            .then(res => res.json())
            .then(data => {
                btnApplyPromo.disabled = false;
                if (data.success) {
                    if (appliedCode) appliedCode.textContent = data.coupon.code;
                    if (appliedHint) {
                        appliedHint.textContent = data.coupon.is_free_shipping
                            ? 'Livraison offerte'
                            : '-' + data.coupon.formatted_discount + ' appliqués';
                    }
                    if (inputBox) inputBox.classList.add('d-none');
                    if (appliedBox) appliedBox.classList.remove('d-none');
                    if (couponBadge) couponBadge.classList.remove('d-none');
                    if (discountRow) {
                        if (data.coupon.discount > 0) {
                            discountRow.classList.remove('d-none');
                            if (summaryDiscount) summaryDiscount.textContent = '-' + data.coupon.formatted_discount;
                        } else {
                            discountRow.classList.add('d-none');
                        }
                    }
                    if (summaryTotal) summaryTotal.textContent = data.newTotal;
                    if (data.coupon.is_free_shipping && shippingText) {
                        shippingText.innerHTML = '<span class="solina-cart-free-shipping">Gratuit</span>';
                    }
                } else if (promoError) {
                    promoError.textContent = data.message || 'Code promo invalide.';
                    promoError.classList.remove('d-none');
                }
            })
            .catch(() => {
                btnApplyPromo.disabled = false;
                if (promoError) {
                    promoError.textContent = 'Erreur lors de la validation du code promo.';
                    promoError.classList.remove('d-none');
                }
            });
        });

        promoInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                btnApplyPromo.click();
            }
        });
    }

    if (btnRemovePromo) {
        btnRemovePromo.addEventListener('click', function() {
            btnRemovePromo.disabled = true;
            fetch("{{ route('cart.removeCoupon') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                btnRemovePromo.disabled = false;
                if (promoInput) promoInput.value = '';
                if (inputBox) inputBox.classList.remove('d-none');
                if (appliedBox) appliedBox.classList.add('d-none');
                if (couponBadge) couponBadge.classList.add('d-none');
                if (discountRow) discountRow.classList.add('d-none');
                if (summaryTotal) summaryTotal.textContent = data.cartTotal;
                if (shippingText) {
                    shippingText.textContent = 'Calculée à l’étape suivante';
                }
            })
            .catch(() => {
                btnRemovePromo.disabled = false;
            });
        });
    }
});
</script>
@endpush
