@extends('layouts.frontend')

@section('meta_title', 'Commande confirmée #' . $order->order_number . ' — ' . setting('app_name', 'Solina Gallery'))

@section('content')
<div class="solina-cart-page solina-confirm-page">
    <div class="clk-wrap solina-cart-wrap" style="max-width: 780px;">

        {{-- ── 3-Step Indicator ── --}}
        <div class="solina-confirm-steps-wrap">
            <ol class="solina-cart-steps" aria-label="Étapes de commande">
                <li class="is-done">
                    <span class="step-num" aria-hidden="true">
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                    </span>
                    <span class="step-label">Panier</span>
                </li>
                <li class="step-sep" aria-hidden="true"></li>
                <li class="is-done">
                    <span class="step-num" aria-hidden="true">
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                    </span>
                    <span class="step-label">Livraison</span>
                </li>
                <li class="step-sep" aria-hidden="true"></li>
                <li class="is-active" aria-current="step">
                    <span class="step-num">03</span>
                    <span class="step-label">Confirmation</span>
                </li>
            </ol>
        </div>

        {{-- ── Editorial Confirmation Card ── --}}
        <div class="solina-order-confirm-card">
            <div class="solina-order-confirm-head">
                <div class="solina-order-confirm-badge">
                    <span class="solina-order-confirm-icon" aria-hidden="true">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                    </span>
                    <span class="solina-order-confirm-eyebrow">MERCI POUR VOTRE CONFIANCE</span>
                </div>
                <h1 class="solina-order-confirm-title">Votre commande est confirmée</h1>
                <p class="solina-order-confirm-sub">
                    Notre équipe vous contactera prochainement par téléphone pour confirmer l’expédition de votre sélection. Le règlement s’effectue en espèces à la livraison.
                </p>
                <span class="solina-order-ref-pill">Réf. #{{ $order->order_number }}</span>
            </div>

            {{-- Client & Delivery Details --}}
            <div class="solina-order-confirm-section solina-order-confirm-client">
                <h2 class="solina-checkout-block-eyebrow mb-3">INFORMATIONS DE LIVRAISON</h2>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <span class="solina-order-meta-label">Nom complet</span>
                        <div class="solina-order-meta-val">{{ $order->customer_name }}</div>
                    </div>
                    <div class="col-sm-6">
                        <span class="solina-order-meta-label">Téléphone</span>
                        <div class="solina-order-meta-val">{{ $order->customer_phone }}</div>
                    </div>
                    @if($order->customer_email)
                    <div class="col-sm-6">
                        <span class="solina-order-meta-label">Adresse e-mail</span>
                        <div class="solina-order-meta-val text-break">{{ $order->customer_email }}</div>
                    </div>
                    @endif
                    <div class="{{ $order->customer_email ? 'col-sm-6' : 'col-12' }}">
                        <span class="solina-order-meta-label">Ville &amp; Adresse de livraison</span>
                        <div class="solina-order-meta-val">
                            {{ $order->shipping_city }}@if($order->shipping_address) — {{ $order->shipping_address }}@endif
                        </div>
                    </div>
                    <div class="col-12">
                        <span class="solina-order-meta-label">Mode de règlement</span>
                        <div class="solina-order-meta-val">Paiement à la livraison (Espèces)</div>
                    </div>
                </div>
            </div>

            {{-- Ordered Pieces --}}
            <div class="solina-order-confirm-section">
                <h2 class="solina-checkout-block-eyebrow mb-3">PIÈCES COMMANDÉES</h2>
                <div class="solina-order-confirm-items">
                    @foreach($order->items as $item)
                    <div class="solina-checkout-item">
                        <div class="solina-checkout-item-thumb">
                            <img src="{{ $item->product_image }}"
                                 alt="{{ $item->product_name }}"
                                 width="62" height="62"
                                 onerror="this.onerror=null; this.src='{{ asset('images/solina/hero-editorial.jpg') }}';">
                            <span class="solina-checkout-item-qty">{{ $item->quantity }}</span>
                        </div>
                        <div class="solina-checkout-item-meta flex-grow-1 min-w-0">
                            <div class="solina-checkout-item-name">{{ $item->product_name }}</div>
                            @if(!empty($item->variant_name))
                                <span class="solina-cart-variant solina-cart-variant--compact">{{ $item->variant_name }}</span>
                            @endif
                            <div class="solina-checkout-item-unit">Qté : {{ $item->quantity }} × <span class="solina-checkout-unit-price">{{ currency($item->price) }}</span></div>
                        </div>
                        <div class="solina-checkout-item-total">{{ currency($item->price * $item->quantity) }}</div>
                    </div>
                    @endforeach
                </div>

                <div class="solina-order-confirm-totals">
                    @php
                        $itemsSubtotal = $order->items->sum(fn($i) => (float) $i->price * (int) $i->quantity);
                    @endphp
                    <div class="solina-cart-summary-row mb-2">
                        <span>Sous-total</span>
                        <strong>{{ currency($itemsSubtotal) }}</strong>
                    </div>

                    <div class="solina-cart-summary-row">
                        <span>Livraison</span>
                        @if(($order->shipping_cost ?? 0) > 0)
                            <strong>{{ currency($order->shipping_cost) }}</strong>
                        @else
                            <span class="solina-cart-free-shipping">Gratuit</span>
                        @endif
                    </div>

                    @if(($order->discount ?? 0) > 0)
                    <div class="solina-cart-summary-row is-discount mt-2">
                        <span>Réduction</span>
                        <strong>-{{ currency($order->discount) }}</strong>
                    </div>
                    @endif

                    <div class="solina-cart-summary-divider my-3"></div>

                    <div class="solina-cart-total-row mb-0">
                        <div>
                            <span class="solina-cart-total-label">Total</span>
                            <span class="solina-cart-total-tax">Taxes incluses</span>
                        </div>
                        <strong class="solina-cart-total-amount">{{ $order->formatted_total }}</strong>
                    </div>
                </div>

                <div class="solina-order-confirm-actions">
                    <a href="{{ route('shop.index') }}" class="solina-btn-primary solina-cart-empty-btn">
                        <span>Continuer mes achats</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14"/>
                            <path d="M12 5l7 7-7 7"/>
                        </svg>
                    </a>
                    <a href="{{ route('home') }}" class="solina-btn-outline solina-cart-continue-btn">
                        Retour à l’accueil
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
