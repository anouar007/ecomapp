@extends('layouts.frontend')

@section('meta_title', 'Livraison & Validation — ' . setting('app_name', 'Solina Gallery'))

@section('content')
@php
    $totalQty = collect($cart)->sum('quantity');
@endphp

<div id="checkout-progress-bar" class="checkout-progress-bar solina-checkout-progress" style="display: none;"></div>

<div class="checkout-page-wrapper solina-cart-page solina-checkout-page">
    <div class="clk-wrap solina-cart-wrap">

        {{-- ── Editorial Header & 3-Step Order Indicator ── --}}
        <div class="solina-cart-header">
            <ol class="solina-cart-steps" aria-label="Étapes de commande">
                <li class="is-done">
                    <a href="{{ route('cart.index') }}" class="solina-step-link">
                        <span class="step-num" aria-hidden="true">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                        </span>
                        <span class="step-label">Panier</span>
                    </a>
                </li>
                <li class="step-sep" aria-hidden="true"></li>
                <li class="is-active" aria-current="step">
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
                    <span class="solina-cart-eyebrow">FINALISATION DE COMMANDE</span>
                    <h1 class="solina-cart-title">Finaliser votre commande</h1>
                    <p class="solina-cart-subtitle mb-0">
                        Renseignez vos coordonnées de livraison. Le règlement s’effectue en espèces à la réception.
                    </p>
                </div>

                <a href="{{ route('cart.index') }}" class="solina-cart-back-link d-none d-sm-inline-flex">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 12H5"/>
                        <path d="M12 19l-7-7 7-7"/>
                    </svg>
                    <span>Retour au panier</span>
                </a>
            </div>
        </div>

        <div class="row g-4 g-xl-5 align-items-start">
            {{-- ── LEFT COLUMN: Shipping & Payment Form ── --}}
            <div class="col-lg-7">
                <div class="solina-checkout-card">
                    @if(isset($errors) && $errors->any())
                        <div class="solina-checkout-alert mb-4" role="alert">
                            <div class="solina-checkout-alert-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" y1="8" x2="12" y2="12"/>
                                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                            </div>
                            <div>
                                <strong class="solina-checkout-alert-title">Veuillez vérifier les informations saisies :</strong>
                                <ul class="solina-checkout-alert-list mb-0">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="solina-checkout-alert mb-4" role="alert">
                            <div class="solina-checkout-alert-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" y1="8" x2="12" y2="12"/>
                                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                            </div>
                            <div class="solina-checkout-alert-text">{{ session('error') }}</div>
                        </div>
                    @endif

                    <form action="{{ route('checkout.store') }}" method="POST" id="checkout-form">
                        @csrf
                        <input type="hidden" name="coupon_code" id="checkout_coupon_code_hidden" value="{{ $appliedCoupon['code'] ?? '' }}">
                        <input type="hidden" name="ice" value="{{ old('ice', auth()->user()->ice ?? '') }}">
                        <input type="hidden" name="shipping_state" value="{{ old('shipping_state', auth()->user()->state ?? '') }}">

                        {{-- Block 1: Shipping Information --}}
                        <span class="solina-checkout-block-eyebrow">01 · COORDONNÉES &amp; ADRESSE</span>
                        <h2 class="solina-checkout-section-title">Informations de livraison</h2>

                        <div class="row g-3">
                            <div class="col-12">
                                <label for="customer_name" class="solina-field-label">
                                    Nom complet <span class="solina-label-req">*</span>
                                </label>
                                <div class="solina-input-wrap">
                                    <span class="solina-input-icon" aria-hidden="true">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                            <circle cx="12" cy="7" r="4"/>
                                        </svg>
                                    </span>
                                    <input type="text"
                                           id="customer_name"
                                           name="customer_name"
                                           class="solina-input"
                                           required
                                           autocomplete="name"
                                           value="{{ old('customer_name', auth()->user()->name ?? '') }}"
                                           placeholder="Ex : Salma Benali">
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="customer_phone" class="solina-field-label">
                                    Téléphone <span class="solina-label-req">*</span>
                                </label>
                                <div class="solina-input-wrap">
                                    <span class="solina-input-icon" aria-hidden="true">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                        </svg>
                                    </span>
                                    <input type="tel"
                                           id="customer_phone"
                                           name="customer_phone"
                                           class="solina-input"
                                           required
                                           autocomplete="tel"
                                           value="{{ old('customer_phone', auth()->user()->phone ?? '') }}"
                                           placeholder="Ex : 06 12 34 56 78">
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="customer_email" class="solina-field-label">
                                    Adresse e-mail <span class="solina-label-opt">(facultatif)</span>
                                </label>
                                <div class="solina-input-wrap">
                                    <span class="solina-input-icon" aria-hidden="true">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                                            <polyline points="22,6 12,13 2,6"/>
                                        </svg>
                                    </span>
                                    <input type="email"
                                           id="customer_email"
                                           name="customer_email"
                                           class="solina-input"
                                           autocomplete="email"
                                           value="{{ old('customer_email', auth()->user()->email ?? '') }}"
                                           placeholder="Ex : nom@exemple.ma">
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="shipping_city_input" class="solina-field-label">
                                    Ville de livraison <span class="solina-label-req">*</span>
                                </label>
                                <div class="city-autocomplete-wrapper">
                                    <div class="solina-input-wrap">
                                        <span class="solina-input-icon" aria-hidden="true">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                                                <circle cx="12" cy="10" r="3"/>
                                            </svg>
                                        </span>
                                        <input type="text"
                                               name="shipping_city"
                                               id="shipping_city_input"
                                               class="solina-input solina-input--city"
                                               placeholder="Rechercher votre ville (Casablanca, Rabat, Marrakech...)"
                                               autocomplete="off"
                                               required
                                               value="{{ old('shipping_city', auth()->user()->city ?? '') }}">
                                        <button type="button" id="city-clear-btn" class="solina-city-clear" style="display: none;" title="Effacer la ville" aria-label="Effacer la ville">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M18 6L6 18"/>
                                                <path d="M6 6l12 12"/>
                                            </svg>
                                        </button>
                                    </div>

                                    {{-- Dropdown Suggestion List --}}
                                    <div id="city-suggestions-dropdown" class="city-suggestions-dropdown solina-city-dropdown" style="display: none;"></div>
                                </div>

                                {{-- Live status indicator --}}
                                <div id="city-status-container" class="mt-2" style="display: none;"></div>
                            </div>

                            <div class="col-12">
                                <label for="shipping_address" class="solina-field-label">
                                    Adresse complète <span class="solina-label-req">*</span>
                                </label>
                                <div class="solina-input-wrap">
                                    <span class="solina-input-icon" aria-hidden="true">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                            <polyline points="9 22 9 12 15 12 15 22"/>
                                        </svg>
                                    </span>
                                    <input type="text"
                                           id="shipping_address"
                                           name="shipping_address"
                                           class="solina-input"
                                           required
                                           autocomplete="street-address"
                                           value="{{ old('shipping_address', auth()->user()->address ?? '') }}"
                                           placeholder="Quartier, rue, numéro d’immeuble ou de villa...">
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- ── RIGHT COLUMN: Sticky Order Summary ── --}}
            <div class="col-lg-5">
                <aside class="solina-cart-summary solina-checkout-summary">
                    <div class="d-flex align-items-baseline justify-content-between gap-2 mb-3">
                        <div>
                            <span class="solina-cart-summary-eyebrow">VOTRE SÉLECTION</span>
                            <h2 class="solina-cart-summary-title mb-0">Récapitulatif</h2>
                        </div>
                        <span class="solina-checkout-count-pill">{{ $totalQty }} {{ $totalQty > 1 ? 'pièces' : 'pièce' }}</span>
                    </div>

                    {{-- Ordered Items Preview --}}
                    <div class="solina-checkout-items">
                        @foreach($cart as $id => $details)
                        @php
                            $chkImg = (isset($details['image']) && (str_starts_with($details['image'], 'http') || str_starts_with($details['image'], '/') || str_starts_with($details['image'], 'images/')))
                                ? asset(ltrim($details['image'], '/'))
                                : (isset($details['image']) ? Storage::url($details['image']) : asset('images/solina/hero-editorial.jpg'));
                        @endphp
                        <div class="solina-checkout-item">
                            <div class="solina-checkout-item-thumb">
                                <img src="{{ $chkImg }}" alt="{{ $details['name'] }}" width="62" height="62" onerror="this.onerror=null; this.src='{{ asset('images/solina/hero-editorial.jpg') }}';">
                                <span class="solina-checkout-item-qty">{{ $details['quantity'] }}</span>
                            </div>
                            <div class="solina-checkout-item-meta flex-grow-1 min-w-0">
                                <div class="solina-checkout-item-name">{{ $details['name'] }}</div>
                                @if(!empty($details['variant_name']))
                                    <span class="solina-cart-variant solina-cart-variant--compact">{{ $details['variant_name'] }}</span>
                                @endif
                                <div class="solina-checkout-item-unit">Qté : {{ $details['quantity'] }} × <span class="solina-checkout-unit-price">{{ currency($details['price']) }}</span></div>
                            </div>
                            <div class="solina-checkout-item-total">{{ currency($details['price'] * $details['quantity']) }}</div>
                        </div>
                        @endforeach
                    </div>

                    {{-- Promo Code Section (hidden consistently with /cart; DOM hooks preserved) --}}
                    <div class="checkout-promo-box d-none" hidden aria-hidden="true" style="display: none !important;">
                        <label for="checkout_promo_input">Code Promo / Réduction</label>
                        <span id="checkout-coupon-active-badge" class="{{ !empty($appliedCoupon) ? '' : 'd-none' }}">Actif</span>
                        <div id="promo-input-container" class="{{ !empty($appliedCoupon) ? 'd-none' : '' }}">
                            <input type="text" id="checkout_promo_input" autocomplete="off" spellcheck="false">
                            <button type="button" id="btn-apply-promo">Appliquer</button>
                            <div id="promo-error-msg" class="d-none"></div>
                        </div>
                        <div id="promo-applied-container" class="{{ !empty($appliedCoupon) ? '' : 'd-none' }}">
                            <span id="applied-code-text">{{ $appliedCoupon['code'] ?? '' }}</span>
                            <span id="applied-discount-hint"></span>
                            <button type="button" id="btn-remove-promo">Retirer</button>
                        </div>
                    </div>

                    <div class="solina-cart-summary-divider"></div>

                    <div class="solina-cart-summary-rows">
                        <div class="solina-cart-summary-row">
                            <span>Sous-total</span>
                            <strong id="checkout-subtotal"
                                    data-subtotal="{{ $subtotal }}"
                                    data-discount="{{ $discount }}"
                                    data-is-free-shipping="{{ !empty($appliedCoupon['is_free_shipping']) ? '1' : '0' }}"
                                    data-currency-symbol="{{ setting('currency_symbol', 'dh') }}"
                                    data-currency-decimals="{{ setting('currency_decimals', 0) }}"
                                    data-decimal-separator="{{ setting('decimal_separator', '.') }}"
                                    data-thousands-separator="{{ setting('thousands_separator', ' ') }}"
                                    data-currency-position="{{ setting('currency_position', 'after') }}">
                                {{ currency($subtotal) }}
                            </strong>
                        </div>

                        <div class="solina-cart-summary-row is-discount {{ $discount > 0 ? '' : 'd-none' }}" id="checkout-discount-row">
                            <span>Réduction</span>
                            <strong id="checkout-discount-cost">-{{ currency($discount) }}</strong>
                        </div>

                        <div class="solina-cart-summary-row">
                            <span>Livraison</span>
                            <span class="solina-cart-shipping-val" id="checkout-shipping-cost">
                                <span class="solina-shipping-placeholder">Sélectionnez votre ville</span>
                            </span>
                        </div>
                    </div>

                    <div class="solina-cart-summary-divider"></div>

                    <div class="solina-cart-total-row">
                        <div>
                            <span class="solina-cart-total-label">Total</span>
                            <span class="solina-cart-total-tax">Taxes incluses · Paiement à la livraison</span>
                        </div>
                        <strong class="solina-cart-total-amount" id="checkout-total">{{ currency($total) }}</strong>
                    </div>

                    <button type="submit" form="checkout-form" id="checkout-submit-btn" class="solina-btn-primary solina-checkout-submit-btn w-100">
                        <span>Confirmer ma commande</span>
                        <span class="solina-checkout-submit-right">
                            <span id="btn-total-label">{{ currency($total) }}</span>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14"/>
                                <path d="M12 5l7 7-7 7"/>
                            </svg>
                        </span>
                    </button>

                    <a href="{{ route('cart.index') }}" class="solina-btn-outline solina-cart-continue-btn w-100 mt-2">
                        Modifier mon panier
                    </a>

                    <ul class="solina-cart-reassurance">
                        <li>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                            </svg>
                            <span>Confirmation rapide avant expédition</span>
                        </li>
                        <li>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 3h15v13H1z"/>
                                <path d="M16 8h4l3 3v5h-7V8z"/>
                                <circle cx="5.5" cy="18.5" r="2.5"/>
                                <circle cx="18.5" cy="18.5" r="2.5"/>
                            </svg>
                            <span>Livraison soignée partout au Maroc</span>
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
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const cityInput = document.getElementById('shipping_city_input');
    const dropdown = document.getElementById('city-suggestions-dropdown');
    const clearBtn = document.getElementById('city-clear-btn');
    const statusContainer = document.getElementById('city-status-container');

    const subtotalEl = document.getElementById('checkout-subtotal');
    const shippingEl = document.getElementById('checkout-shipping-cost');
    const totalEl = document.getElementById('checkout-total');
    const btnTotalEl = document.getElementById('btn-total-label');

    if (!cityInput || !subtotalEl) return;

    const allCities = @json($cities);
    const subtotal = parseFloat(subtotalEl.getAttribute('data-subtotal')) || 0;
    let currentDiscount = parseFloat(subtotalEl.getAttribute('data-discount')) || 0;
    let isFreeShipping = subtotalEl.getAttribute('data-is-free-shipping') === '1';
    let currentShipping = null;
    const symbol = subtotalEl.getAttribute('data-currency-symbol') || 'dh';
    const parsedDecimals = parseInt(subtotalEl.getAttribute('data-currency-decimals'), 10);
    const decimals = Number.isNaN(parsedDecimals) ? 0 : parsedDecimals;
    const decSep = subtotalEl.getAttribute('data-decimal-separator') || '.';
    const thoSep = subtotalEl.getAttribute('data-thousands-separator') || ' ';
    const position = subtotalEl.getAttribute('data-currency-position') || 'after';

    let activeIndex = -1;
    let visibleItems = [];

    function formatCurrency(amount) {
        const numeric = Number(amount) || 0;
        const fixed = numeric.toFixed(decimals);
        const parts = fixed.split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thoSep);
        const formatted = parts.join(decSep);
        return position === 'before' ? symbol + ' ' + formatted : formatted + ' ' + symbol;
    }

    function updateSummary(price) {
        if (price !== undefined) currentShipping = price;
        const effectiveShipping = isFreeShipping ? 0 : (currentShipping !== null && !isNaN(currentShipping) ? currentShipping : null);

        if (isFreeShipping) {
            shippingEl.innerHTML = '<span class="solina-cart-free-shipping">Gratuit</span>';
        } else if (effectiveShipping !== null) {
            shippingEl.innerHTML = '<strong class="solina-shipping-amount">' + formatCurrency(effectiveShipping) + '</strong>';
        } else {
            shippingEl.innerHTML = '<span class="solina-shipping-placeholder">Sélectionnez votre ville</span>';
        }

        const grandTotal = Math.max(0, subtotal + (effectiveShipping || 0) - currentDiscount);
        totalEl.textContent = formatCurrency(grandTotal);
        if (btnTotalEl) btnTotalEl.textContent = formatCurrency(grandTotal);
    }

    // --- PROMO CODE LOGIC (hidden UI, preserved safely for session/URL coupons) ---
    const btnApplyPromo = document.getElementById('btn-apply-promo');
    const promoInput = document.getElementById('checkout_promo_input');
    const promoError = document.getElementById('promo-error-msg');
    const promoInputContainer = document.getElementById('promo-input-container');
    const promoAppliedContainer = document.getElementById('promo-applied-container');
    const appliedCodeText = document.getElementById('applied-code-text');
    const appliedDiscountHint = document.getElementById('applied-discount-hint');
    const btnRemovePromo = document.getElementById('btn-remove-promo');
    const hiddenCouponInput = document.getElementById('checkout_coupon_code_hidden');
    const discountRow = document.getElementById('checkout-discount-row');
    const discountCost = document.getElementById('checkout-discount-cost');
    const couponBadge = document.getElementById('checkout-coupon-active-badge');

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
                    currentDiscount = data.coupon.discount || 0;
                    isFreeShipping = data.coupon.is_free_shipping || false;

                    if (hiddenCouponInput) hiddenCouponInput.value = data.coupon.code;
                    if (appliedCodeText) appliedCodeText.textContent = data.coupon.code;
                    if (appliedDiscountHint) {
                        appliedDiscountHint.textContent = isFreeShipping
                            ? 'Livraison offerte'
                            : '-' + data.coupon.formatted_discount + ' appliqués';
                    }
                    if (promoInputContainer) promoInputContainer.classList.add('d-none');
                    if (promoAppliedContainer) promoAppliedContainer.classList.remove('d-none');
                    if (couponBadge) couponBadge.classList.remove('d-none');
                    if (discountRow) {
                        if (currentDiscount > 0) {
                            discountRow.classList.remove('d-none');
                            if (discountCost) discountCost.textContent = '-' + data.coupon.formatted_discount;
                        } else {
                            discountRow.classList.add('d-none');
                        }
                    }
                    updateSummary();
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
            .then(() => {
                btnRemovePromo.disabled = false;
                currentDiscount = 0;
                isFreeShipping = false;
                if (hiddenCouponInput) hiddenCouponInput.value = '';
                if (promoInput) promoInput.value = '';
                if (promoInputContainer) promoInputContainer.classList.remove('d-none');
                if (promoAppliedContainer) promoAppliedContainer.classList.add('d-none');
                if (couponBadge) couponBadge.classList.add('d-none');
                if (discountRow) discountRow.classList.add('d-none');
                updateSummary();
            })
            .catch(() => {
                btnRemovePromo.disabled = false;
            });
        });
    }

    // --- CITY AUTOCOMPLETE ---
    function normalizeText(str) {
        return (str || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .trim();
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function findMatch(query) {
        if (!query) return null;
        const normQ = normalizeText(query);
        const rawQ = query.trim().toLowerCase();

        return allCities.find(c => {
            const en = normalizeText(c.name_en);
            const ar = (c.name_ar || '').trim().toLowerCase();
            return en === normQ || ar === rawQ;
        });
    }

    function showStatus(type, html) {
        statusContainer.style.display = 'block';
        statusContainer.innerHTML = `<div class="city-status-pill solina-city-status ${type}">${html}</div>`;
    }

    function hideStatus() {
        statusContainer.style.display = 'none';
        statusContainer.innerHTML = '';
    }

    function checkIconSvg() {
        return '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';
    }

    function selectCity(city) {
        cityInput.value = city.name_en;
        clearBtn.style.display = 'inline-flex';
        dropdown.style.display = 'none';
        updateSummary(parseFloat(city.price));
        showStatus('matched', `${checkIconSvg()} <span>Ville sélectionnée : <strong>${escapeHtml(city.name_en)}</strong> (${escapeHtml(city.name_ar)}) — Livraison : <strong>${formatCurrency(city.price)}</strong></span>`);
    }

    function selectManual(cityName) {
        const trimmed = (cityName || '').trim();
        if (!trimmed) {
            hideStatus();
            updateSummary(null);
            return;
        }

        cityInput.value = trimmed;
        clearBtn.style.display = 'inline-flex';
        dropdown.style.display = 'none';

        const matched = findMatch(trimmed);
        if (matched) {
            updateSummary(parseFloat(matched.price));
            showStatus('matched', `${checkIconSvg()} <span>Ville reconnue : <strong>${escapeHtml(matched.name_en)}</strong> (${escapeHtml(matched.name_ar)}) — Livraison : <strong>${formatCurrency(matched.price)}</strong></span>`);
        } else {
            updateSummary(40);
            showStatus('manual', `${checkIconSvg()} <span>Ville validée : <strong>${escapeHtml(trimmed)}</strong> — Tarif standard : <strong>${formatCurrency(40)}</strong></span>`);
        }
    }

    function renderDropdown(matches, query, exact) {
        dropdown.innerHTML = '';
        visibleItems = [];
        activeIndex = -1;

        if (matches.length > 0) {
            const header = document.createElement('div');
            header.className = 'city-dropdown-header solina-city-dropdown-header';
            header.innerHTML = `
                <span>Villes suggérées (${matches.length})</span>
                <span class="solina-city-dropdown-hint">Cliquez pour choisir</span>
            `;
            dropdown.appendChild(header);

            matches.forEach((c) => {
                const item = document.createElement('div');
                const isExact = exact && (exact.name_en.toLowerCase() === c.name_en.toLowerCase() || (exact.name_ar && exact.name_ar === c.name_ar));
                item.className = 'city-suggestion-item solina-city-item' + (isExact ? ' active' : '');
                item.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <div class="min-w-0">
                            <span class="solina-city-name">${escapeHtml(c.name_en)}</span>
                            <span class="solina-city-ar">(${escapeHtml(c.name_ar)})</span>
                        </div>
                        <span class="solina-city-price">${formatCurrency(c.price)}</span>
                    </div>
                `;
                item.addEventListener('mousedown', function(e) {
                    e.preventDefault();
                    selectCity(c);
                });
                dropdown.appendChild(item);
                visibleItems.push({ type: 'city', data: c, element: item });
            });

            const manualItem = document.createElement('div');
            manualItem.className = 'city-suggestion-item solina-city-item city-manual-choice solina-city-manual';
            manualItem.innerHTML = `
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <span class="min-w-0">Continuer avec « <strong>${escapeHtml(query)}</strong> » (autre ville)</span>
                    <span class="solina-city-price solina-city-price--muted">${formatCurrency(40)}</span>
                </div>
            `;
            manualItem.addEventListener('mousedown', function(e) {
                e.preventDefault();
                selectManual(query);
            });
            dropdown.appendChild(manualItem);
            visibleItems.push({ type: 'manual', data: query, element: manualItem });
        } else {
            const noMatch = document.createElement('div');
            noMatch.className = 'city-no-match-box solina-city-nomatch';
            noMatch.innerHTML = `
                <div class="solina-city-nomatch-title">Aucune ville trouvée pour « ${escapeHtml(query)} »</div>
                <div class="solina-city-nomatch-desc">Votre saisie sera automatiquement retenue au tarif standard de <strong>${formatCurrency(40)}</strong>.</div>
                <button type="button" class="solina-btn-outline solina-city-validate-btn">Valider « ${escapeHtml(query)} »</button>
            `;
            noMatch.addEventListener('mousedown', function(e) {
                e.preventDefault();
                selectManual(query);
            });
            dropdown.appendChild(noMatch);
            visibleItems.push({ type: 'manual', data: query, element: noMatch });
        }

        dropdown.style.display = 'block';
    }

    function onSearch() {
        const raw = cityInput.value;
        const normQ = normalizeText(raw);

        if (!normQ) {
            dropdown.style.display = 'none';
            clearBtn.style.display = 'none';
            hideStatus();
            updateSummary(null);
            return;
        }

        clearBtn.style.display = 'inline-flex';

        const exact = findMatch(raw);
        if (exact) {
            updateSummary(parseFloat(exact.price));
            showStatus('matched', `${checkIconSvg()} <span>Ville reconnue : <strong>${escapeHtml(exact.name_en)}</strong> (${escapeHtml(exact.name_ar)}) — Livraison : <strong>${formatCurrency(exact.price)}</strong></span>`);
        } else {
            updateSummary(40);
            showStatus('manual', `<span>Saisie personnalisée : <strong>${escapeHtml(raw.trim())}</strong> — Tarif standard : <strong>${formatCurrency(40)}</strong></span>`);
        }

        const rawTrim = raw.trim().toLowerCase();
        const matches = allCities.filter(c => {
            const en = normalizeText(c.name_en);
            const ar = (c.name_ar || '').trim().toLowerCase();
            return en.includes(normQ) || ar.includes(rawTrim);
        }).sort((a, b) => {
            const aStarts = normalizeText(a.name_en).startsWith(normQ);
            const bStarts = normalizeText(b.name_en).startsWith(normQ);
            if (aStarts && !bStarts) return -1;
            if (!aStarts && bStarts) return 1;
            return 0;
        }).slice(0, 10);

        renderDropdown(matches, raw.trim(), exact);
    }

    cityInput.addEventListener('input', onSearch);
    cityInput.addEventListener('focus', function() {
        if (cityInput.value.trim()) {
            onSearch();
        }
    });

    cityInput.addEventListener('blur', function() {
        setTimeout(function() {
            dropdown.style.display = 'none';
            const val = cityInput.value.trim();
            if (val) {
                selectManual(val);
            } else {
                hideStatus();
                updateSummary(null);
            }
        }, 200);
    });

    document.addEventListener('click', function(e) {
        const wrapper = cityInput.closest('.city-autocomplete-wrapper');
        if (wrapper && !wrapper.contains(e.target)) {
            dropdown.style.display = 'none';
        }
    });

    cityInput.addEventListener('keydown', function(e) {
        if (dropdown.style.display === 'none' || visibleItems.length === 0) {
            if (e.key === 'Enter') {
                const val = cityInput.value.trim();
                if (val) selectManual(val);
            }
            return;
        }

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeIndex = (activeIndex + 1) % visibleItems.length;
            highlightActive();
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeIndex = (activeIndex - 1 + visibleItems.length) % visibleItems.length;
            highlightActive();
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (activeIndex >= 0 && activeIndex < visibleItems.length) {
                const item = visibleItems[activeIndex];
                if (item.type === 'city') selectCity(item.data);
                else selectManual(item.data);
            } else {
                selectManual(cityInput.value);
            }
        } else if (e.key === 'Escape') {
            dropdown.style.display = 'none';
        }
    });

    function highlightActive() {
        visibleItems.forEach((it, idx) => {
            if (idx === activeIndex) {
                it.element.classList.add('active');
                it.element.scrollIntoView({ block: 'nearest' });
            } else {
                it.element.classList.remove('active');
            }
        });
    }

    clearBtn.addEventListener('click', function() {
        cityInput.value = '';
        clearBtn.style.display = 'none';
        dropdown.style.display = 'none';
        hideStatus();
        updateSummary(null);
        cityInput.focus();
    });

    // Form submit guard & loading feedback
    const checkoutForm = document.getElementById('checkout-form');
    const submitBtn = document.getElementById('checkout-submit-btn');
    const progressBar = document.getElementById('checkout-progress-bar');
    let isSubmitting = false;

    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            if (isSubmitting) {
                e.preventDefault();
                return false;
            }

            const val = cityInput.value.trim();
            if (val) {
                selectManual(val);
            }

            if (checkoutForm.checkValidity()) {
                isSubmitting = true;
                if (progressBar) {
                    progressBar.style.display = 'block';
                }
                if (submitBtn) {
                    submitBtn.classList.add('btn-checkout-submitting');
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span><span>Confirmation en cours...</span>';
                    setTimeout(function() {
                        submitBtn.disabled = true;
                    }, 20);
                }
            }
        });
    }

    // Initialize if city is pre-filled
    if (cityInput.value.trim()) {
        selectManual(cityInput.value.trim());
    }
});
</script>
@endpush
