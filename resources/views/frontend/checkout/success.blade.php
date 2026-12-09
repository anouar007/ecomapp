@extends('layouts.frontend')

@section('meta_title', (($order->isDevisRequest() && !$order->isDevisFacture()) ? __('Demande de Devis enregistrée') : __('Commande confirmée')) . ' #' . $order->order_number . ' — ' . setting('app_name', 'WINA SHOP'))

@php
    $isAr = app()->getLocale() === 'ar';
    $isDevisMode = $order->isDevisRequest() && !$order->isDevisFacture();
    $waRawPhone = setting('social_whatsapp', setting('contact_phone', '0629035777'));
    $waCleanPhone = preg_replace('/[^0-9]/', '', $waRawPhone);
    if (!str_starts_with($waCleanPhone, '212')) {
        $waCleanPhone = '212' . ltrim($waCleanPhone, '0');
    }
    $waMessage = $isAr 
        ? "مرحبا WINA SHOP، أود الاستفسار بخصوص " . ($isDevisMode ? "طلب عرض السعر رقم #" : "طلبيتي رقم #") . $order->order_number 
        : "Bonjour WINA SHOP, je vous contacte concernant " . ($isDevisMode ? "ma demande de devis #" : "ma commande #") . $order->order_number;
    $waLink = "https://wa.me/{$waCleanPhone}?text=" . urlencode($waMessage);

    $status = $order->status ?? 'pending';
    $paymentStatus = $order->payment_status ?? 'pending';

    $heroConfig = match($status) {
        'en_traitement' => [
            'badge' => __('Commande en traitement'),
            'badge_class' => 'bg-warning-subtle text-dark border border-warning',
            'badge_icon' => 'fas fa-spinner',
            'title' => __('Commande en traitement !'),
            'subtitle' => __('Votre commande est actuellement prise en charge par notre équipe.'),
            'icon' => 'fas fa-spinner',
        ],
        'reserved' => [
            'badge' => __('Commande réservée'),
            'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
            'badge_icon' => 'fas fa-bookmark',
            'title' => __('Commande réservée !'),
            'subtitle' => __('Vos articles ont bien été réservés par notre équipe. Nous vous tiendrons informé dès l\'étape suivante.'),
            'icon' => 'fas fa-bookmark',
        ],
        'processing' => [
            'badge' => __('Commande en préparation'),
            'badge_class' => 'bg-info-subtle text-info border border-info-subtle',
            'badge_icon' => 'fas fa-box-open',
            'title' => __('Commande en préparation !'),
            'subtitle' => __('Votre commande est actuellement en cours de préparation et de vérification par notre équipe logistique.'),
            'icon' => 'fas fa-box-open',
        ],
        'ready' => [
            'badge' => __('Commande prête'),
            'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
            'badge_icon' => 'fas fa-box-open',
            'title' => __('Votre commande est prête !'),
            'subtitle' => __('Votre commande est prête pour le retrait en boutique ou la remise au transporteur.'),
            'icon' => 'fas fa-box-open',
        ],
        'shipped' => [
            'badge' => __('Commande expédiée — En route'),
            'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
            'badge_icon' => 'fas fa-truck-fast',
            'title' => __('Votre commande est en route !'),
            'subtitle' => __('Votre colis a été remis à notre transporteur express et sera livré sous 24h à 48h partout au Maroc.'),
            'icon' => 'fas fa-truck-fast',
        ],
        'delivered' => [
            'badge' => __('Commande livrée avec succès'),
            'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
            'badge_icon' => 'fas fa-circle-check',
            'title' => __('Commande livrée !'),
            'subtitle' => __('Votre commande a été livrée avec succès. Merci d\'avoir choisi WINA SHOP pour votre équipement !'),
            'icon' => 'fas fa-check-double',
        ],
        'cancelled' => [
            'badge' => __('Commande annulée'),
            'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
            'badge_icon' => 'fas fa-circle-xmark',
            'title' => __('Commande annulée'),
            'subtitle' => __('Cette commande a été annulée. Contactez notre support WhatsApp si vous avez la moindre question.'),
            'icon' => 'fas fa-xmark',
        ],
        default => $isDevisMode ? [
            'badge' => __('Demande de Devis enregistrée'),
            'badge_class' => 'bg-dark-subtle text-dark border border-secondary-subtle',
            'badge_icon' => 'fas fa-file-signature',
            'title' => __('Merci pour votre demande de Devis !'),
            'subtitle' => $isAr
                ? "شكراً لثقتكم، {$order->customer_name} ! لقد توصلنا بطلب عرض السعر (Devis) الخاص بكم وسيقوم فريق WINA SHOP بالتواصل معكم قريباً."
                : "Merci pour votre confiance, {$order->customer_name} ! Nous avons bien reçu votre demande de Devis et notre équipe commerciale vous contactera très rapidement.",
            'icon' => 'fas fa-file-signature',
        ] : [
            'badge' => __('Commande validée avec succès'),
            'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
            'badge_icon' => 'fas fa-circle-check',
            'title' => __('Merci pour votre commande !'),
            'subtitle' => $isAr 
                ? "شكراً لثقتكم، {$order->customer_name} ! لقد تم استلام طلبكم وجاري تحضيره فوراً من طرف فريق WINA SHOP." 
                : "Merci pour votre confiance, {$order->customer_name} ! Nous avons bien reçu votre commande et nous la préparons dès maintenant.",
            'icon' => 'fas fa-check',
        ],
    };

    $isStep1Complete = true;
    $isStep2Complete = in_array($status, ['shipped', 'delivered']);
    $isStep2Active = in_array($status, ['pending', 'en_traitement', 'en_demande', 'reserved', 'processing', 'ready']);
    $isStep3Complete = ($status === 'delivered');
    $isStep3Active = ($status === 'shipped');
    $isStep4Complete = ($status === 'delivered');

    $step1Class = ($status === 'cancelled') ? 'is-cancelled' : 'is-complete';
    $step2Class = ($status === 'cancelled') ? '' : ($isStep2Complete ? 'is-complete' : ($isStep2Active ? 'is-active' : ''));
    $step3Class = ($status === 'cancelled') ? '' : ($isStep3Complete ? 'is-complete' : ($isStep3Active ? 'is-active' : ''));
    $step4Class = ($status === 'cancelled') ? '' : ($isStep4Complete ? 'is-active is-complete' : '');

    $stepperProgressPercent = match($status) {
        'pending' => 20,
        'en_traitement' => 28,
        'reserved' => 35,
        'processing' => 45,
        'ready' => 60,
        'shipped' => 75,
        'delivered' => 100,
        'cancelled' => 0,
        default => 20,
    };

    $statusLabel = match($status) {
        'pending' => $isDevisMode ? __('En attente') : __('Validée'),
        'en_traitement' => __('En Traitement'),
        'reserved' => __('Réservé'),
        'processing' => __('En préparation'),
        'ready' => __('Prête'),
        'shipped' => __('Expédiée'),
        'delivered' => __('Livrée'),
        'cancelled' => __('Annulée'),
        default => ucfirst($status),
    };

    $statusBadgeClass = match($status) {
        'pending' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'en_traitement' => 'bg-warning-subtle text-dark border border-warning',
        'reserved' => 'bg-primary-subtle text-primary border border-primary-subtle',
        'processing' => 'bg-info-subtle text-info border border-info-subtle',
        'ready' => 'bg-success-subtle text-success border border-success-subtle',
        'shipped' => 'bg-primary-subtle text-primary border border-primary-subtle',
        'delivered' => 'bg-success-subtle text-success border border-success-subtle',
        'cancelled' => 'bg-danger-subtle text-danger border border-danger-subtle',
        default => 'bg-light text-dark border',
    };

    $statusBadgeIcon = match($status) {
        'pending' => 'fas fa-clock text-warning',
        'en_traitement' => 'fas fa-spinner text-warning',
        'reserved' => 'fas fa-bookmark text-primary',
        'processing' => 'fas fa-box-open text-info',
        'ready' => 'fas fa-box-open text-success',
        'shipped' => 'fas fa-truck-fast text-primary',
        'delivered' => 'fas fa-circle-check text-success',
        'cancelled' => 'fas fa-circle-xmark text-danger',
        default => 'fas fa-clock text-secondary',
    };

    $paymentLabel = match($paymentStatus) {
        'paid' => __('Payé'),
        'partial' => __('Avance'),
        'failed' => __('Échoué'),
        'refunded' => __('Remboursé'),
        default => __('Commande validée'),
    };

    $paymentBadgeClass = match($paymentStatus) {
        'paid' => 'bg-success-subtle text-success border border-success-subtle',
        'partial' => 'bg-primary-subtle text-primary border border-primary-subtle',
        'failed' => 'bg-danger-subtle text-danger border border-danger-subtle',
        'refunded' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
        default => 'bg-white text-success border border-success-subtle',
    };
@endphp

@section('content')
<div class="bg-light checkout-page-wrapper py-3 py-md-5 order-success-page">
    <div class="container checkout-container">
        
        {{-- BREADCRUMB --}}
        <nav aria-label="breadcrumb" class="mb-3 d-none d-md-block">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none text-muted"><i class="fas fa-home me-1"></i>{{ __('Accueil') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('shop.index') }}" class="text-decoration-none text-muted">{{ __('Boutique') }}</a></li>
                <li class="breadcrumb-item active text-dark fw-bold" aria-current="page">{{ $isDevisMode ? __('Confirmation de Devis') : __('Confirmation de commande') }}</li>
            </ol>
        </nav>

        {{-- TOP ORDER CONFIRMATION & TIMELINE CARD --}}
        <div class="card checkout-card border-0 shadow-sm rounded-4 overflow-hidden mb-3 mb-md-4 order-success-hero" id="orderHeroCard">
            <div class="card-body p-3 p-sm-4 text-center position-relative">
                <div class="order-hero-bg-accent" id="heroAccentBar" style="display: none;"></div>
                
                {{-- Clean Confirmation Badge --}}
                <div class="order-success-icon-wrap" id="heroIconWrap">
                    <i class="{{ $heroConfig['icon'] }}" id="heroIconInner"></i>
                </div>

                <div class="mb-2">
                    <span class="badge {{ $heroConfig['badge_class'] }} rounded-pill px-3 py-1 font-monospace fw-semibold" style="font-size: 0.78rem;" id="heroBadge">
                        <i class="{{ $heroConfig['badge_icon'] }} me-1.5"></i>{{ $heroConfig['badge'] }}
                    </span>
                </div>

                <h1 class="h3 fw-bold font-heading text-dark mb-1" id="heroTitle">{{ $heroConfig['title'] }}</h1>
                <p class="text-muted small mb-3 mx-auto" style="max-width: 580px; line-height: 1.55;" id="heroSubtitle">
                    {{ $heroConfig['subtitle'] }}
                </p>

                {{-- Order Meta Info Pill Row --}}
                <div class="d-flex flex-wrap align-items-center justify-content-center gap-2">
                    {{-- Order Reference Pill --}}
                    <div class="d-inline-flex align-items-center gap-1.5 px-3 py-1.5 rounded-pill bg-light border small">
                        <span class="text-muted">{{ $isDevisMode ? __('Devis :') : __('Commande :') }}</span>
                        <strong class="font-monospace text-dark" id="orderRefText">#{{ $order->order_number }}</strong>
                        <button type="button" class="btn btn-sm btn-link text-muted p-0 ms-1 copy-ref-btn" onclick="copyOrderReference('{{ $order->order_number }}')" title="{{ __('Copier') }}">
                            <i class="far fa-copy" id="copyIcon"></i>
                        </button>
                    </div>

                    {{-- Live Tracker Pill --}}
                    <div class="d-inline-flex align-items-center gap-1.5 px-3 py-1.5 rounded-pill bg-white border small shadow-2xs" id="liveTrackerBadge" title="{{ __('Suivi automatique en temps réel') }}">
                        <span class="live-dot-pulse" id="liveDotPulse"></span>
                        <span class="text-dark small" id="liveSyncStatus">{{ __('Suivi en direct') }}</span>
                        <button type="button" class="btn btn-sm btn-link text-muted p-0 ms-1" id="manualRefreshBtn" onclick="refreshOrderStatus(true)" title="{{ __('Actualiser') }}">
                            <i class="fas fa-arrows-rotate" id="refreshIcon"></i>
                        </button>
                    </div>

                    {{-- WhatsApp Support Button --}}
                    <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-1.5 order-hero-wa-btn">
                        <i class="fab fa-whatsapp"></i>
                        <span class="fw-semibold">{{ __('Support WhatsApp') }}</span>
                    </a>
                </div>
            </div>

            {{-- 4-STEP TIMELINE STEPPER --}}
            <div class="order-stepper-wrap" id="orderStepperWrap">
                <div class="order-stepper d-flex justify-content-between position-relative">
                    <div class="order-stepper-line-track">
                        <div class="order-stepper-line-fill" id="stepperLineFill" style="width: {{ $stepperProgressPercent }}%;"></div>
                    </div>

                    <div class="order-step {{ $step1Class }}" id="step1">
                        <div class="order-step-circle">
                            <i class="fas fa-check" id="step1Icon"></i>
                        </div>
                        <div class="order-step-label">
                            <span class="order-step-title">{{ __('Validée') }}</span>
                            <span class="order-step-desc d-none d-sm-block">{{ $order->created_at ? $order->created_at->format('d/m/Y') : 'Aujourd\'hui' }}</span>
                        </div>
                    </div>

                    <div class="order-step {{ $step2Class }}" id="step2">
                        <div class="order-step-circle">
                            <i class="fas fa-box-open" id="step2Icon"></i>
                        </div>
                        <div class="order-step-label">
                            <span class="order-step-title">{{ __('Préparation') }}</span>
                            <span class="order-step-desc d-none d-sm-block">{{ __('Emballage soigné') }}</span>
                        </div>
                    </div>

                    <div class="order-step {{ $step3Class }}" id="step3">
                        <div class="order-step-circle">
                            <i class="fas fa-truck-fast" id="step3Icon"></i>
                        </div>
                        <div class="order-step-label">
                            <span class="order-step-title">{{ __('Expédition') }}</span>
                            <span class="order-step-desc d-none d-sm-block">{{ __('24h à 48h au Maroc') }}</span>
                        </div>
                    </div>

                    <div class="order-step {{ $step4Class }}" id="step4">
                        <div class="order-step-circle">
                            <i class="fas fa-circle-check" id="step4Icon"></i>
                        </div>
                        <div class="order-step-label">
                            <span class="order-step-title">{{ __('Livraison') }}</span>
                            <span class="order-step-desc d-none d-sm-block">{{ __('Réception du colis') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Cancelled alert if order is cancelled --}}
                <div id="cancelledAlert" class="alert alert-danger border-0 rounded-3 mb-0 mt-3 {{ $order->status === 'cancelled' ? '' : 'd-none' }}">
                    <div class="d-flex align-items-center gap-2 small">
                        <i class="fas fa-circle-xmark fs-5 text-danger"></i>
                        <div>
                            <strong>{{ __('Cette commande a été annulée.') }}</strong> {{ __('Contactez notre support WhatsApp pour toute information.') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 g-md-4">
            {{-- LEFT COLUMN: ORDERED ITEMS & SHIPPING INFO --}}
            <div class="col-lg-7">
                
                {{-- Order Notes Alert (if present) --}}
                <div id="orderNotesAlert" class="card checkout-card border-0 shadow-sm rounded-4 mb-3 mb-md-4 bg-white overflow-hidden {{ empty($order->notes) ? 'd-none' : '' }}" style="border-left: 3.5px solid #0284c7 !important;">
                    <div class="card-body p-3 d-flex align-items-start gap-2.5">
                        <i class="fas fa-bullhorn text-primary fs-5 mt-0.5"></i>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center justify-content-between mb-0.5">
                                <strong class="text-dark small fw-bold">{{ __('Note de suivi logistique') }}</strong>
                                <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2 py-0.5" style="font-size: 0.68rem;">{{ __('Direct') }}</span>
                            </div>
                            <p class="text-secondary small mb-0" id="orderNotesContent" style="white-space: pre-line;">{{ $order->notes }}</p>
                        </div>
                    </div>
                </div>

                {{-- CARD: ARTICLES COMMANDES --}}
                <div class="card checkout-card border-0 shadow-sm rounded-4 mb-3 mb-md-4 order-items-table overflow-hidden">
                    <div class="card-header bg-white p-3 p-sm-4 border-bottom d-flex align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <i class="fas {{ $isDevisMode ? 'fa-file-signature' : 'fa-bag-shopping' }} text-dark opacity-75"></i>
                            <h2 class="h6 fw-bold m-0 font-heading text-dark text-truncate">{{ $isDevisMode ? __('Articles demandés en Devis') : __('Articles commandés') }}</h2>
                            <span class="badge rounded-pill bg-light text-secondary border fw-semibold" style="font-size: 0.7rem;">{{ $order->items->sum('quantity') }}</span>
                        </div>
                        <span class="badge {{ $statusBadgeClass }} rounded-pill px-2.5 py-1 flex-shrink-0" id="orderStatusBadge">
                            <i class="{{ $statusBadgeIcon }} me-1" id="orderStatusBadgeIcon"></i><span id="orderStatusBadgeText">{{ $statusLabel }}</span>
                        </span>
                    </div>

                    <div class="card-body p-3 p-sm-4">
                        @foreach($order->items as $item)
                        @php
                            $prodImg = $item->product_image;
                            $prodUrl = $item->product_url;
                            $cleanItemName = html_entity_decode((string) $item->product_name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                            $cleanVariantName = !empty($item->variant_name)
                                ? html_entity_decode((string) $item->variant_name, ENT_QUOTES | ENT_HTML5, 'UTF-8')
                                : null;
                        @endphp
                        <div class="success-order-item-row {{ !$loop->last ? 'border-bottom' : '' }}">
                            {{-- Thumbnail with Quantity Badge --}}
                            <div class="position-relative flex-shrink-0">
                                <a href="{{ $prodUrl }}" target="_blank" rel="noopener" class="d-block">
                                    <img src="{{ $prodImg }}"
                                         alt="{{ $cleanItemName }}"
                                         width="58"
                                         height="58"
                                         class="order-item-thumb-box"
                                         onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';"
                                         loading="lazy">
                                </a>
                                <span class="success-qty-pill">{{ $item->quantity }}</span>
                            </div>

                            {{-- Product Name & Metadata --}}
                            <div class="success-item-info min-w-0">
                                <a href="{{ $prodUrl }}" class="success-item-title" target="_blank" rel="noopener" title="{{ $cleanItemName }}">
                                    {{ $cleanItemName }}
                                </a>
                                <div class="d-flex flex-wrap align-items-center gap-1.5 mt-1">
                                    @if($cleanVariantName)
                                        <span class="badge bg-light text-dark border" style="font-size: 0.68rem;">
                                            {{ $cleanVariantName }}
                                        </span>
                                    @endif
                                    @if(!empty($item->product_sku))
                                        <span class="badge bg-light text-muted border font-monospace" style="font-size: 0.66rem;">
                                            {{ $item->product_sku }}
                                        </span>
                                    @endif
                                    <span class="text-muted" style="font-size: 0.74rem;">
                                        {{ currency($item->price) }} × {{ $item->quantity }}
                                    </span>
                                </div>
                            </div>

                            {{-- Line Subtotal --}}
                            <div class="success-item-price text-end flex-shrink-0">
                                {{ currency($item->price * $item->quantity) }}
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- CARD: INFORMATIONS DE LIVRAISON & PAIEMENT --}}
                <div class="card checkout-card border-0 shadow-sm rounded-4 mb-3 mb-md-4">
                    <div class="card-header bg-white p-3 p-sm-4 border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-truck-fast text-danger"></i>
                            <h2 class="h5 fw-bold m-0 font-heading text-dark">{{ __('Informations de livraison & Suivi') }}</h2>
                        </div>
                    </div>
                    <div class="card-body p-3 p-sm-4">
                        <div class="row g-3">
                            {{-- Destinataire --}}
                            <div class="col-sm-6">
                                <div class="p-3 rounded-3 bg-light border h-100">
                                    <div class="text-muted small fw-semibold mb-1.5 text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                                        <i class="fas fa-user text-primary me-1"></i>{{ __('Destinataire') }}
                                    </div>
                                    <div class="fw-bold text-dark mb-1">{{ $order->customer_name }}</div>
                                    @if(!empty($order->customer_company))
                                    <div class="small text-secondary fw-semibold mb-1">
                                        <i class="fas fa-building text-secondary me-1.5 small"></i>{{ $order->customer_company }}
                                    </div>
                                    @endif
                                    <div class="small mb-1">
                                        <i class="fas fa-phone-alt text-danger me-1.5 small"></i>
                                        <a href="tel:{{ $order->customer_phone }}" class="text-dark text-decoration-none fw-medium">{{ $order->customer_phone }}</a>
                                    </div>
                                    @if($order->customer_email)
                                    <div class="small text-muted text-break">
                                        <i class="far fa-envelope text-muted me-1.5 small"></i>{{ $order->customer_email }}
                                    </div>
                                    @endif
                                    @if($order->ice)
                                    <div class="mt-2 pt-2 border-top small d-flex justify-content-between align-items-center">
                                        <span class="text-muted">{{ __('ICE :') }}</span>
                                        <span class="badge bg-white text-dark border font-monospace">{{ $order->ice }}</span>
                                    </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Adresse de livraison --}}
                            <div class="col-sm-6">
                                @php
                                    $isStorePickupOrder = str_starts_with((string) $order->shipping_address, 'Retrait au magasin de Casablanca');
                                    $successPickupPhone = $pickupPhone ?? '06 29 03 57 77';
                                    $successPickupTelHref = 'tel:' . preg_replace('/[^\d\+]/', '', $successPickupPhone);
                                    $successPickupMapsUrl = $pickupMapsUrl ?? 'https://maps.app.goo.gl/NfQmJQ1xqXSydiUk6';
                                @endphp
                                <div class="p-3 rounded-3 bg-light border h-100">
                                    <div class="text-muted small fw-semibold mb-1.5 text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                                        @if($isStorePickupOrder)
                                            <i class="fas fa-store text-success me-1"></i>{{ __('Pickup at Casablanca Store') }}
                                        @else
                                            <i class="fas fa-map-marker-alt text-danger me-1"></i>{{ __('Adresse de livraison') }}
                                        @endif
                                    </div>
                                    <div class="fw-bold text-dark mb-1">
                                        {{ $order->shipping_city }}
                                        @if($order->shipping_state)
                                        <span class="text-muted small fw-normal">({{ $order->shipping_state }})</span>
                                        @endif
                                    </div>
                                    <div class="small text-secondary mb-2" style="line-height: 1.4;">
                                        {{ $order->shipping_address }}
                                    </div>
                                    <div class="pt-2 border-top">
                                        @if($isStorePickupOrder)
                                            <div class="d-flex flex-wrap gap-1.5">
                                                <a href="{{ $successPickupTelHref }}" class="btn btn-sm btn-outline-success rounded-pill px-2 py-0.5 fw-semibold" style="font-size: 0.72rem;">
                                                    <i class="fas fa-phone-alt me-1"></i>{{ $successPickupPhone }}
                                                </a>
                                                <a href="{{ $successPickupMapsUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success rounded-pill px-2 py-0.5 fw-semibold" style="font-size: 0.72rem;">
                                                    <i class="fas fa-map-location-dot me-1"></i>{{ __('View location on Google Maps') }}
                                                </a>
                                            </div>
                                        @else
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5" style="font-size: 0.70rem;">
                                                <i class="fas fa-bolt me-1"></i>{{ __('Livraison Express 24/48h partout au Maroc') }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Statut de la commande --}}
                            <div class="col-12">
                                <div class="p-3 rounded-3 border bg-light d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2.5">
                                    <div class="d-flex align-items-center gap-2.5">
                                        <div class="rounded-circle bg-white border p-2 text-success shadow-2xs flex-shrink-0" style="width: 38px; height: 38px; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-check-circle fs-5"></i>
                                        </div>
                                        <div>
                                            <strong class="d-block text-dark small fw-bold">{{ __('Traitement de votre commande') }}</strong>
                                            <span class="text-muted small" style="font-size: 0.76rem;">{{ __('Votre commande a été confirmée avec succès. Elle est préparée avec soin pour une expédition express.') }}</span>
                                        </div>
                                    </div>
                                    <div class="flex-shrink-0">
                                        <span class="badge {{ $paymentBadgeClass }} px-2.5 py-1 rounded-pill" id="orderPaymentStatusBadge" style="font-size: 0.76rem;">
                                            <i class="{{ $order->payment_status === 'paid' ? 'fas fa-circle-check me-1' : 'fas fa-clock me-1' }}"></i>
                                            <span id="orderPaymentStatusText">{{ $paymentLabel }}</span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- RIGHT COLUMN: FINANCIAL SUMMARY, ACTIONS & NEXT STEPS --}}
            <div class="col-lg-5">

                @if(!empty($canAddUpsell) && isset($upsellProducts) && $upsellProducts->isNotEmpty())
                {{-- INLINE RE-OPEN SMART UPSELL BANNER (MINIMALIST) --}}
                <div class="upsell-reopen-banner mb-3 mb-md-4 no-print" role="button" tabindex="0" onclick="openSmartUpsellModal()" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();openSmartUpsellModal();}">
                    <div class="d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-2.5 min-w-0">
                            <div class="upsell-banner-thumbs flex-shrink-0">
                                @foreach($upsellProducts->take(3) as $thumbUp)
                                    <img src="{{ $thumbUp['image'] }}"
                                         alt="{{ $thumbUp['name'] }}"
                                         class="upsell-banner-thumb"
                                         onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';">
                                @endforeach
                            </div>
                            <div class="min-w-0">
                                <div class="text-muted fw-semibold" style="font-size: 0.67rem; letter-spacing: 0.04em; text-transform: uppercase;">
                                    {{ __('Livraison groupée offerte') }}
                                </div>
                                <div class="fw-bold text-dark text-truncate" style="font-size: 0.88rem;">
                                    {{ __('Complétez votre équipement') }}
                                </div>
                                <div class="text-muted text-truncate" style="font-size: 0.74rem;">
                                    {{ __(':count accessoires compatibles', ['count' => $upsellProducts->count()]) }}
                                </div>
                            </div>
                        </div>
                        <span class="btn btn-sm btn-dark rounded-pill fw-semibold px-3 py-1.5 flex-shrink-0" style="font-size: 0.75rem;">
                            {{ __('Voir') }} <i class="fas fa-arrow-right ms-1"></i>
                        </span>
                    </div>
                </div>
                @endif
                
                {{-- FINANCIAL SUMMARY CARD --}}
                <div class="card checkout-card border-0 shadow-sm rounded-4 mb-3 mb-md-4 order-summary-card">
                    <div class="card-header bg-white p-3 p-sm-4 border-bottom pb-3">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-receipt text-danger"></i>
                            <h2 class="h5 fw-bold m-0 font-heading text-dark">{{ __('Récapitulatif') }}</h2>
                        </div>
                    </div>

                    <div class="card-body p-3 p-sm-4">
                        @php
                            $itemsTotal = $order->items && $order->items->count() > 0 
                                ? $order->items->sum(fn($i) => (float)$i->price * (int)$i->quantity) 
                                : max(0, (float)$order->total - (float)$order->shipping_cost + (float)$order->discount);
                        @endphp
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">{{ __('Articles') }}</span>
                            <span class="fw-bold text-dark success-num">{{ currency($itemsTotal) }}</span>
                        </div>

                        <div class="d-flex justify-content-between mb-2 align-items-center">
                            <span class="text-muted small">{{ __('Frais de livraison') }}</span>
                            @if($order->shipping_cost > 0)
                                <span class="fw-bold text-dark success-num">{{ currency($order->shipping_cost) }}</span>
                            @else
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.72rem;">
                                    {{ __('Gratuite') }}
                                </span>
                            @endif
                        </div>

                        @if($order->discount > 0)
                        <div class="d-flex justify-content-between mb-2 text-danger">
                            <span class="small">{{ __('Remise') }}</span>
                            <span class="fw-bold success-num">-{{ currency($order->discount) }}</span>
                        </div>
                        @endif

                        <hr class="my-3 opacity-10">

                        <div class="d-flex justify-content-between align-items-center pt-1 pb-3">
                            <span class="h5 fw-bold mb-0 text-dark font-heading">{{ __('Total') }}</span>
                            <span class="h4 fw-bold text-dark mb-0 font-heading order-final-total success-num" id="orderFinalTotal">
                                {{ $order->formatted_total }}
                            </span>
                        </div>

                        {{-- ACTION BUTTONS --}}
                        <div class="d-grid gap-2">
                            <a href="{{ route('shop.index') }}" class="btn btn-primary w-100 fw-bold shadow-sm order-primary-action-btn success-action-btn">
                                <i class="fas fa-shopping-bag me-2"></i>{{ __('Continuer vos achats') }}
                            </a>

                            <button type="button" class="btn btn-outline-dark w-100 fw-semibold order-print-action-btn success-action-btn" onclick="window.print()">
                                <i class="fas fa-print me-2"></i>{{ $isDevisMode ? __('Imprimer la demande de Devis') : __('Imprimer le reçu') }}
                            </button>

                            <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success w-100 fw-semibold success-action-btn">
                                <i class="fab fa-whatsapp me-2"></i>{{ __('Besoin d\'aide ? WhatsApp') }}
                            </a>

                            @if(auth()->check())
                            <a href="{{ route('customer.orders') }}" class="btn btn-link text-muted small py-1 text-decoration-none text-center">
                                <i class="fas fa-clock-rotate-left me-1"></i>{{ __('Mes commandes') }}
                            </a>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- NEXT STEPS INFO CARD --}}
                <div class="card checkout-card border-0 shadow-sm rounded-4 mb-3 mb-md-4">
                    <div class="card-header bg-white p-3 p-sm-4 border-bottom">
                        <h3 class="h6 fw-bold m-0 font-heading text-dark">
                            <i class="fas fa-circle-info text-info me-2"></i>{{ __('Prochaines étapes') }}
                        </h3>
                    </div>
                    <div class="card-body p-3 p-sm-4">
                        <div class="d-flex flex-column gap-3 small text-secondary">
                            <div class="d-flex gap-2.5 align-items-start">
                                <span class="badge bg-light text-dark border rounded-circle flex-shrink-0" style="width: 22px; height: 22px; display: flex; align-items: center; justify-content: center; font-size: 0.72rem;">1</span>
                                <div>
                                    <strong class="text-dark d-block fw-bold mb-0.5">{{ __('Confirmation') }}</strong>
                                    <span class="text-muted" style="font-size: 0.76rem; line-height: 1.4;">{{ __('Un conseiller vous contactera par téléphone pour valider l\'adresse.') }}</span>
                                </div>
                            </div>

                            <div class="d-flex gap-2.5 align-items-start">
                                <span class="badge bg-light text-dark border rounded-circle flex-shrink-0" style="width: 22px; height: 22px; display: flex; align-items: center; justify-content: center; font-size: 0.72rem;">2</span>
                                <div>
                                    <strong class="text-dark d-block fw-bold mb-0.5">{{ __('Expédition rapide') }}</strong>
                                    <span class="text-muted" style="font-size: 0.76rem; line-height: 1.4;">{{ __('Colis sécurisé et remis au transporteur express sous 24h.') }}</span>
                                </div>
                            </div>

                            <div class="d-flex gap-2.5 align-items-start">
                                <span class="badge bg-light text-dark border rounded-circle flex-shrink-0" style="width: 22px; height: 22px; display: flex; align-items: center; justify-content: center; font-size: 0.72rem;">3</span>
                                <div>
                                    <strong class="text-dark d-block fw-bold mb-0.5">{{ __('Réception sécurisée') }}</strong>
                                    <span class="text-muted" style="font-size: 0.76rem; line-height: 1.4;">{{ __('Réceptionnez votre colis directement à votre adresse avec emballage d\'origine scellé.') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- REASSURANCE BADGES --}}
                <div class="card checkout-card border-0 shadow-sm rounded-4 p-2.5 bg-light">
                    <div class="row g-2 text-center">
                        <div class="col-6">
                            <div class="p-2 bg-white rounded-3 border">
                                <i class="fas fa-shield-halved text-success mb-1 small d-block"></i>
                                <span class="d-block text-dark small fw-bold" style="font-size: 0.72rem;">{{ __('Garantie officielle') }}</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 bg-white rounded-3 border">
                                <i class="fas fa-file-invoice text-primary mb-1 small d-block"></i>
                                <span class="d-block text-dark small fw-bold" style="font-size: 0.72rem;">{{ __('Facture avec ICE') }}</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 bg-white rounded-3 border">
                                <i class="fas fa-truck-fast text-danger mb-1 small d-block"></i>
                                <span class="d-block text-dark small fw-bold" style="font-size: 0.72rem;">{{ __('Livraison Express') }}</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 bg-white rounded-3 border">
                                <i class="fas fa-store text-warning mb-1 small d-block"></i>
                                <span class="d-block text-dark small fw-bold" style="font-size: 0.72rem;">{{ __('Showroom Casablanca') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>

{{-- PAGE POLISH & PRINT SPECIFIC STYLES --}}
<style>
    .order-success-page {
        background: #f6f7f9 !important;
        overflow-x: clip;
    }
    .order-success-page .checkout-card {
        border: 1px solid #e5e7eb !important;
        border-radius: 18px !important;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04) !important;
    }
    .order-success-page .card-header {
        border-bottom-color: #eceef2 !important;
    }
    .success-num {
        font-variant-numeric: tabular-nums;
    }
    .success-action-btn {
        height: 44px;
        border-radius: 11px !important;
        font-size: 0.88rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    /* Order items list — zero horizontal overflow on every viewport */
    .success-order-item-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 0;
        min-width: 0;
        max-width: 100%;
    }
    .success-order-item-row:first-child {
        padding-top: 2px;
    }
    .success-order-item-row:last-child {
        padding-bottom: 2px;
    }
    .order-item-thumb-box {
        width: 58px;
        height: 58px;
        object-fit: contain;
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        padding: 3px;
        display: block;
    }
    .success-qty-pill {
        position: absolute;
        top: -6px;
        inset-inline-end: -6px;
        min-width: 20px;
        height: 20px;
        padding: 0 5px;
        border-radius: 999px;
        background: #111827;
        color: #ffffff;
        font-size: 0.68rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #ffffff;
    }
    .success-item-info {
        flex: 1 1 auto;
        min-width: 0;
    }
    .success-item-title {
        font-weight: 700;
        color: #111827;
        text-decoration: none;
        font-size: 0.9rem;
        line-height: 1.35;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        word-break: break-word;
    }
    .success-item-title:hover {
        color: #c81e1e;
    }
    .success-item-price {
        font-weight: 800;
        color: #111827;
        font-size: 0.94rem;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    @media (max-width: 575.98px) {
        .order-success-page {
            padding-top: 12px !important;
            padding-bottom: 28px !important;
        }
        .order-success-page .checkout-container {
            padding-inline: 12px !important;
        }
        .order-success-page .checkout-card {
            border-radius: 16px !important;
        }
        .order-success-page #heroTitle {
            font-size: 1.28rem !important;
        }
        .order-success-page #heroSubtitle {
            font-size: 0.81rem !important;
        }
        .success-order-item-row {
            align-items: flex-start;
            gap: 10px;
            padding: 11px 0;
        }
        .order-item-thumb-box {
            width: 50px;
            height: 50px;
        }
        .success-item-title {
            font-size: 0.84rem;
        }
        .success-item-price {
            font-size: 0.85rem;
            padding-top: 1px;
        }
        .upsell-reopen-banner {
            padding: 11px 12px !important;
        }
        .upsell-banner-thumb {
            width: 30px !important;
            height: 30px !important;
        }
    }

    @media print {
        body {
            background: #ffffff !important;
            color: #000000 !important;
        }
        nav, header, footer, .whatsapp-float, .breadcrumb, .order-hero-wa-btn, .order-primary-action-btn, .order-print-action-btn, #mobileNavDrawer, #miniCart, #liveTrackerBadge {
            display: none !important;
        }
        .checkout-page-wrapper {
            background: #ffffff !important;
            padding: 0 !important;
        }
        .card {
            box-shadow: none !important;
            border: 1px solid #000000 !important;
            border-radius: 6px !important;
        }
        .col-lg-7, .col-lg-5 {
            width: 100% !important;
        }
    }
</style>

<script>
function copyOrderReference(refNumber) {
    if (navigator && navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(refNumber).then(showCopiedFeedback).catch(() => fallbackCopy(refNumber));
    } else {
        fallbackCopy(refNumber);
    }
}

function fallbackCopy(refNumber) {
    const tempInput = document.createElement('input');
    tempInput.value = refNumber;
    document.body.appendChild(tempInput);
    tempInput.select();
    try {
        document.execCommand('copy');
        showCopiedFeedback();
    } catch (e) {
        alert(refNumber);
    }
    document.body.removeChild(tempInput);
}

function showCopiedFeedback() {
    const icon = document.getElementById('copyIcon');
    if (icon) {
        icon.className = 'fas fa-check text-success';
        setTimeout(() => {
            icon.className = 'far fa-copy';
        }, 2000);
    }
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: '{{ __("Numéro de commande copié !") }}',
            showConfirmButton: false,
            timer: 2000,
            background: '#0f172a',
            color: '#ffffff'
        });
    }
}

/* REAL-TIME LIVE ORDER TRACKING SCRIPT */
let currentOrderStatus = '{{ $order->status }}';
let currentOrderPaymentStatus = '{{ $order->payment_status }}';
let currentOrderNotes = {!! json_encode($order->notes ?? '') !!};
let pollingTimer = null;
let isCheckingStatus = false;

function refreshOrderStatus(isManual = false) {
    if (isCheckingStatus) return;
    isCheckingStatus = true;

    const refreshIcon = document.getElementById('refreshIcon');
    if (refreshIcon) {
        refreshIcon.classList.add('fa-spin');
    }

    const liveStatusText = document.getElementById('liveSyncStatus');

    fetch('{{ route('checkout.liveStatus', $order->id) }}', {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        cache: 'no-store'
    })
    .then(response => {
        if (!response.ok) throw new Error('Live status fetch failed');
        return response.json();
    })
    .then(data => {
        if (!data || !data.success) return;

        const hasStatusChanged = (data.status !== currentOrderStatus);
        const hasPaymentChanged = (data.payment_status !== currentOrderPaymentStatus);
        const hasNotesChanged = ((data.notes ?? '') !== (currentOrderNotes ?? ''));

        if (hasStatusChanged || hasPaymentChanged || hasNotesChanged) {
            applyOrderUpdates(data, {
                status: hasStatusChanged,
                payment: hasPaymentChanged,
                notes: hasNotesChanged
            });

            currentOrderStatus = data.status;
            currentOrderPaymentStatus = data.payment_status;
            currentOrderNotes = data.notes ?? '';
        } else if (isManual) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'info',
                    title: '{{ __("Votre commande est à jour") }}',
                    showConfirmButton: false,
                    timer: 2000,
                    background: '#0f172a',
                    color: '#ffffff'
                });
            }
        }

        if (liveStatusText) {
            liveStatusText.textContent = '{{ __("Statut à jour") }}';
        }
    })
    .catch(err => {
        console.warn('Live order status check notice:', err);
    })
    .finally(() => {
        isCheckingStatus = false;
        if (refreshIcon) {
            setTimeout(() => refreshIcon.classList.remove('fa-spin'), 350);
        }
    });
}

function applyOrderUpdates(data, flags) {
    if (flags.status) {
        showUpdateToast('{{ __("Mise à jour de votre commande") }}', '{{ __("Nouveau statut :") }} ' + data.status_label, 'success');
    } else if (flags.payment) {
        showUpdateToast('{{ __("Statut de paiement mis à jour") }}', data.payment_status_label, 'info');
    } else if (flags.notes) {
        showUpdateToast('{{ __("Nouvelle note de suivi reçue") }}', data.notes, 'info');
    }

    if (data.hero) {
        const heroBadge = document.getElementById('heroBadge');
        if (heroBadge) {
            heroBadge.className = 'badge ' + data.hero.badge_class + ' rounded-pill px-3 py-1 font-monospace fw-semibold';
            heroBadge.innerHTML = '<i class="' + data.hero.badge_icon + ' me-1.5"></i>' + data.hero.badge_text;
        }

        const heroTitle = document.getElementById('heroTitle');
        if (heroTitle) {
            heroTitle.textContent = data.hero.title;
        }

        const heroSubtitle = document.getElementById('heroSubtitle');
        if (heroSubtitle) {
            heroSubtitle.textContent = data.hero.subtitle;
        }

        const heroIconInner = document.getElementById('heroIconInner');
        if (heroIconInner) {
            heroIconInner.className = data.hero.icon;
        }
    }

    updateStepperClasses(data.status);

    const orderStatusBadge = document.getElementById('orderStatusBadge');
    if (orderStatusBadge) {
        orderStatusBadge.className = 'badge rounded-pill px-2.5 py-1 ' + data.status_badge_class;
        orderStatusBadge.innerHTML = '<i class="' + data.status_badge_icon + ' me-1" id="orderStatusBadgeIcon"></i><span id="orderStatusBadgeText">' + data.status_label + '</span>';
    }

    const paymentStatusBadge = document.getElementById('orderPaymentStatusBadge');
    if (paymentStatusBadge) {
        paymentStatusBadge.className = 'badge rounded-pill px-2.5 py-1 flex-shrink-0 ' + data.payment_badge_class;
        const iconClass = (data.payment_status === 'paid') ? 'fas fa-circle-check me-1 text-success' : 'fas fa-clock me-1';
        paymentStatusBadge.innerHTML = '<i class="' + iconClass + '"></i><span id="orderPaymentStatusText">' + data.payment_status_label + '</span>';
    }

    const orderNotesAlert = document.getElementById('orderNotesAlert');
    const orderNotesContent = document.getElementById('orderNotesContent');
    if (orderNotesAlert && orderNotesContent) {
        if (data.notes && data.notes.trim() !== '') {
            orderNotesContent.textContent = data.notes;
            orderNotesAlert.classList.remove('d-none');
        } else {
            orderNotesAlert.classList.add('d-none');
        }
    }

    const cancelledAlert = document.getElementById('cancelledAlert');
    if (cancelledAlert) {
        if (data.status === 'cancelled') {
            cancelledAlert.classList.remove('d-none');
        } else {
            cancelledAlert.classList.add('d-none');
        }
    }
}

function updateStepperClasses(status) {
    const s1 = document.getElementById('step1');
    const s2 = document.getElementById('step2');
    const s3 = document.getElementById('step3');
    const s4 = document.getElementById('step4');
    const lineFill = document.getElementById('stepperLineFill');

    if (!s1 || !s2 || !s3 || !s4) return;

    [s1, s2, s3, s4].forEach(el => el.classList.remove('is-complete', 'is-active', 'is-cancelled'));

    if (status === 'cancelled') {
        s1.classList.add('is-cancelled');
        if (lineFill) lineFill.style.width = '0%';
        return;
    }

    if (status === 'pending') {
        s1.classList.add('is-complete');
        s2.classList.add('is-active');
        if (lineFill) lineFill.style.width = '20%';
    } else if (status === 'en_traitement') {
        s1.classList.add('is-complete');
        s2.classList.add('is-active');
        if (lineFill) lineFill.style.width = '28%';
    } else if (status === 'reserved') {
        s1.classList.add('is-complete');
        s2.classList.add('is-active');
        if (lineFill) lineFill.style.width = '35%';
    } else if (status === 'processing') {
        s1.classList.add('is-complete');
        s2.classList.add('is-active');
        if (lineFill) lineFill.style.width = '45%';
    } else if (status === 'ready') {
        s1.classList.add('is-complete');
        s2.classList.add('is-active');
        if (lineFill) lineFill.style.width = '60%';
    } else if (status === 'shipped') {
        s1.classList.add('is-complete');
        s2.classList.add('is-complete');
        s3.classList.add('is-active');
        if (lineFill) lineFill.style.width = '75%';
    } else if (status === 'delivered') {
        s1.classList.add('is-complete');
        s2.classList.add('is-complete');
        s3.classList.add('is-complete');
        s4.classList.add('is-complete', 'is-active');
        if (lineFill) lineFill.style.width = '100%';
    }
}

function showUpdateToast(title, text, icon) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: icon || 'info',
            title: title,
            text: text,
            showConfirmButton: false,
            timer: 4500,
            timerProgressBar: true,
            background: '#0f172a',
            color: '#ffffff'
        });
    }
}

function startPolling(interval) {
    stopPolling();
    pollingTimer = setInterval(refreshOrderStatus, interval);
}

function stopPolling() {
    if (pollingTimer) {
        clearInterval(pollingTimer);
        pollingTimer = null;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    startPolling(5000);
    setTimeout(refreshOrderStatus, 2500);

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            startPolling(20000);
        } else {
            startPolling(5000);
            refreshOrderStatus();
        }
    });

    window.addEventListener('focus', () => {
        refreshOrderStatus();
    });
});
</script>

@if(!empty($canAddUpsell) && isset($upsellProducts) && $upsellProducts->isNotEmpty())
@php
    $primaryOrderedItemName = html_entity_decode((string) (optional($order->items->first())->product_name ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $primaryOrderedShort = \Illuminate\Support\Str::limit($primaryOrderedItemName, 36);
@endphp
<style>
    .upsell-reopen-banner {
        background: #ffffff;
        border-radius: 16px;
        padding: 13px 16px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        border: 1px solid #e5e7eb;
        cursor: pointer;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    }
    .upsell-reopen-banner:hover {
        transform: translateY(-1px);
        border-color: #cbd5e1;
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.08);
    }
    .upsell-banner-thumbs {
        display: flex;
        align-items: center;
    }
    .upsell-banner-thumb {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        object-fit: contain;
        background: #ffffff;
        padding: 3px;
        border: 1.5px solid #e5e7eb;
        margin-inline-start: -10px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
    }
    .upsell-banner-thumb:first-child {
        margin-inline-start: 0;
    }

    #smartUpsellModal {
        z-index: 100050 !important;
    }
    #smartUpsellModal .modal-dialog {
        max-width: 1180px;
        margin: 1.5rem auto;
    }
    #smartUpsellModal .modal-content {
        border: 1px solid #e5e7eb;
        border-radius: 20px !important;
        overflow: hidden;
        box-shadow: 0 24px 64px rgba(15, 23, 42, 0.2);
        background: #ffffff;
    }
    .upsell-mobile-handle-wrap {
        display: none;
    }
    .upsell-modal-header {
        background: #ffffff;
        color: #111827;
        padding: 1.2rem 1.6rem 1.05rem;
        border-bottom: 1px solid #eceef2;
        flex-shrink: 0;
    }
    .upsell-confirmed-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 999px;
        background: #f3f4f6;
        color: #111827;
        border: 1px solid #e5e7eb;
        margin-bottom: 8px;
        line-height: 1.2;
    }
    .upsell-confirmed-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #16a34a;
        flex-shrink: 0;
    }
    #smartUpsellModal .upsell-modal-title {
        color: #111827 !important;
        font-size: 1.26rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1.25;
        margin: 0 0 4px 0;
    }
    .upsell-modal-subtitle {
        color: #6b7280 !important;
        font-size: 0.84rem;
        line-height: 1.45;
        margin: 0;
    }
    .upsell-modal-subtitle strong {
        color: #111827 !important;
        font-weight: 600;
    }
    .upsell-close-btn {
        width: 36px;
        height: 36px;
        border-radius: 50% !important;
        border: 1px solid #e5e7eb;
        background: #f9fafb;
        color: #4b5563 !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.92rem;
        cursor: pointer;
        flex-shrink: 0;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }
    .upsell-close-btn:hover {
        background: #f3f4f6;
        border-color: #d1d5db;
        color: #111827 !important;
    }

    #smartUpsellModal .upsell-grid-body {
        padding: 1.25rem 1.6rem;
        background: #f6f7f9;
        flex: 1 1 auto;
        overflow-y: auto;
        overflow-x: hidden;
        min-height: 0;
        -webkit-overflow-scrolling: touch;
    }
    .upsell-cards-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 14px;
        align-items: stretch;
    }
    .upsell-card-slot {
        min-width: 0;
        display: flex;
        flex-direction: column;
    }
    .upsell-card-slot .featured-pro-card.selection-card {
        width: 100% !important;
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    }
    .upsell-card-slot.is-added .featured-pro-card.selection-card {
        border-color: #111827 !important;
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.09) !important;
    }
    .upsell-variant-select {
        font-size: 0.72rem;
        padding: 4px 24px 4px 8px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        background-color: #ffffff;
        color: #1f2937;
        width: 100%;
        font-weight: 600;
        margin-bottom: 6px;
    }
    .upsell-undo-btn {
        border: 1px solid #d1d5db;
        background: #ffffff;
        color: #374151;
        font-size: 0.74rem;
        font-weight: 600;
        min-width: 36px;
        padding: 0 9px;
        border-radius: 10px;
        cursor: pointer;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.15s ease;
    }
    .upsell-undo-btn:hover {
        border-color: #111827;
        background: #f3f4f6;
        color: #111827;
    }

    .upsell-modal-footer {
        background: #ffffff;
        border-top: 1px solid #eceef2;
        padding: 0.95rem 1.6rem;
        flex-shrink: 0;
    }
    .upsell-footer-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }
    .upsell-footer-total-wrap {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .upsell-footer-total-label {
        font-size: 0.82rem;
        font-weight: 500;
        color: #6b7280;
    }
    .upsell-footer-total-val {
        font-size: 1.2rem;
        font-weight: 800;
        color: #111827;
        letter-spacing: -0.02em;
        font-variant-numeric: tabular-nums;
        transition: transform 0.18s ease;
    }
    .upsell-footer-total-val.is-bumped {
        transform: scale(1.05);
    }
    .upsell-footer-added-pill {
        font-size: 0.72rem;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
        background: #111827;
        color: #ffffff;
    }
    .upsell-footer-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .upsell-btn-kit {
        height: 42px;
        padding: 0 16px;
        border-radius: 10px !important;
        border: 1px solid #d1d5db !important;
        background: #ffffff !important;
        color: #111827 !important;
        font-size: 0.82rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .upsell-btn-kit:hover:not(:disabled) {
        background: #f3f4f6 !important;
        border-color: #9ca3af !important;
        color: #111827 !important;
    }
    .upsell-btn-done {
        height: 42px;
        padding: 0 22px;
        border-radius: 10px !important;
        background: #111827 !important;
        border: 1px solid #111827 !important;
        color: #ffffff !important;
        font-size: 0.83rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .upsell-btn-done:hover {
        background: #1f2937 !important;
        border-color: #1f2937 !important;
    }

    @media (max-width: 1119.98px) {
        .upsell-cards-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    @media (max-width: 767.98px) {
        #smartUpsellModal {
            padding: 0 !important;
        }
        #smartUpsellModal .modal-dialog {
            margin: 0 !important;
            max-width: 100% !important;
            width: 100% !important;
            height: 100dvh;
            max-height: 100dvh;
            display: flex;
            align-items: flex-end;
        }
        #smartUpsellModal .modal-content {
            border-radius: 22px 22px 0 0 !important;
            border: 0;
            max-height: 92dvh;
            width: 100%;
            display: flex;
            flex-direction: column;
            box-shadow: 0 -12px 40px rgba(15, 23, 42, 0.22);
        }
        .upsell-mobile-handle-wrap {
            display: flex;
            justify-content: center;
            padding: 9px 0 3px;
            background: #ffffff;
            flex-shrink: 0;
            touch-action: none;
        }
        .upsell-mobile-handle {
            width: 40px;
            height: 4px;
            border-radius: 999px;
            background: #d1d5db;
        }
        .upsell-modal-header {
            padding: 6px 14px 11px;
        }
        .upsell-confirmed-pill {
            font-size: 0.68rem;
            padding: 3px 9px;
            margin-bottom: 6px;
        }
        #smartUpsellModal .upsell-modal-title {
            font-size: 1.08rem;
            margin-bottom: 2px;
        }
        .upsell-modal-subtitle {
            font-size: 0.76rem;
            line-height: 1.38;
        }
        .upsell-close-btn {
            width: 32px;
            height: 32px;
            font-size: 0.85rem;
        }

        #smartUpsellModal .upsell-grid-body {
            padding: 10px 10px 14px;
        }
        .upsell-cards-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 9px;
            align-items: stretch;
        }
        /* Tune homepage card proportions slightly inside the 2-column mobile modal so nothing clips */
        #smartUpsellModal .featured-pro-card.selection-card {
            padding: 7px !important;
        }
        #smartUpsellModal .featured-pro-card .featured-pro-img-box {
            height: 132px !important;
            min-height: 132px !important;
            max-height: 132px !important;
            margin-bottom: 6px !important;
        }
        #smartUpsellModal .featured-pro-card .pcard-price-current {
            font-size: 0.95rem !important;
        }
        #smartUpsellModal .featured-pro-card .featured-stock-pill {
            font-size: 0.6rem !important;
            padding: 1.5px 5px !important;
        }
        #smartUpsellModal .featured-pro-card .pcard-price-old {
            font-size: 0.72rem !important;
        }
        #smartUpsellModal .featured-pro-card .featured-pro-btn {
            font-size: 0.76rem !important;
            height: 34px !important;
            min-height: 34px !important;
            padding-inline: 8px !important;
        }

        .upsell-modal-footer {
            padding: 10px 14px calc(12px + env(safe-area-inset-bottom, 0px));
            box-shadow: 0 -4px 16px rgba(15, 23, 42, 0.05);
        }
        .upsell-footer-inner {
            flex-direction: column;
            align-items: stretch;
            gap: 8px;
        }
        .upsell-footer-total-wrap {
            justify-content: space-between;
            width: 100%;
        }
        .upsell-footer-total-val {
            font-size: 1.1rem;
        }
        .upsell-footer-actions {
            width: 100%;
            gap: 8px;
        }
        .upsell-btn-kit {
            flex: 0 0 auto;
            height: 44px;
            padding: 0 13px;
            font-size: 0.78rem;
        }
        .upsell-btn-done {
            flex: 1 1 auto;
            height: 44px;
            padding: 0 14px;
            font-size: 0.82rem;
        }
    }
</style>

<div class="modal fade" id="smartUpsellModal" tabindex="-1" aria-labelledby="smartUpsellModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" id="smartUpsellModalContent">
            <div class="upsell-mobile-handle-wrap" id="upsellSwipeHandle" aria-hidden="true">
                <div class="upsell-mobile-handle"></div>
            </div>

            <div class="upsell-modal-header">
                <div class="d-flex align-items-start justify-content-between gap-2">
                    <div class="min-w-0">
                        <div class="upsell-confirmed-pill">
                            <span class="upsell-confirmed-dot"></span>
                            <span>{{ __('Commande #:num confirmée', ['num' => $order->order_number]) }}</span>
                            <span class="text-muted">•</span>
                            <span>{{ __('Livraison 0 DH en plus') }}</span>
                        </div>
                        <h5 class="upsell-modal-title" id="smartUpsellModalLabel">
                            {{ __('Complétez votre équipement') }}
                        </h5>
                        <p class="upsell-modal-subtitle">
                            @if($primaryOrderedShort)
                                {{ __('Sélection compatible avec votre') }} <strong>{{ $primaryOrderedShort }}</strong>. {{ __('Ajoutez en 1 clic dans le même colis.') }}
                            @else
                                {{ __('Ajoutez un accessoire en 1 clic : il sera expédié dans le même colis sans frais supplémentaires.') }}
                            @endif
                        </p>
                    </div>
                    <button type="button" class="upsell-close-btn" data-bs-dismiss="modal" aria-label="{{ __('Fermer') }}">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>

            <div class="modal-body upsell-grid-body">
                @php
                    $autoDiscountTag = \App\Models\ProductTag::discountTag();
                    $discountCorner = \App\Models\ProductTag::normalizePosition($autoDiscountTag->position);
                @endphp
                <div class="upsell-cards-grid" id="upsellCardsTrack">
                    @foreach($upsellProducts as $up)
                        @php
                            /** @var \App\Models\Product $product */
                            $product = $up['product'];
                            $cardTags = $product->relationLoaded('activeTags') ? $product->activeTags : $product->activeTags()->get();
                            $visibleCardTags = $cardTags->filter(fn($t) => !empty($t->icon) || trim((string) $t->name) !== '');
                            $tagsByPosition = $visibleCardTags->groupBy(fn($t) => \App\Models\ProductTag::normalizePosition($t->position));
                            $hasAutoDiscount = $product->isOnSale() && $product->discount_percentage > 0 && $autoDiscountTag->status === 'active';
                            $cardUrl = route('shop.show', $product->slug ?: $product->id);
                            $cardAltTitle = $product->name . ' — Prix Maroc WINA SHOP';
                        @endphp
                        <div class="upsell-card-slot" id="upsell-card-{{ $product->id }}" data-product-id="{{ $product->id }}">
                            {{-- 100% Homepage Product Card Structure --}}
                            <div class="featured-pro-card selection-card product-card-tag-container h-100 d-flex flex-column justify-content-between position-relative">
                                {{-- Product Image with clean white background --}}
                                <div class="featured-pro-img-box mb-2 position-relative">
                                    @foreach(\App\Models\ProductTag::VALID_POSITIONS as $cornerPos)
                                        @php
                                            $cornerTags = $tagsByPosition->get($cornerPos, collect());
                                            $showDiscountHere = $hasAutoDiscount && $discountCorner === $cornerPos;
                                        @endphp
                                        @if($cornerTags->isNotEmpty() || $showDiscountHere)
                                            <div class="product-card-tags-slot pos-{{ $cornerPos }}">
                                                @foreach($cornerTags as $cTag)
                                                    <span class="product-card-tag-badge {{ $cTag->pulse_animation ? 'tag-pulse' : '' }}" style="{{ $cTag->inline_style }}">
                                                        @if(!empty($cTag->icon))
                                                            <i class="{{ $cTag->icon }}" aria-hidden="true"></i>
                                                        @endif
                                                        @if(trim((string) $cTag->name) !== '')
                                                            <span>{{ $cTag->name }}</span>
                                                        @endif
                                                    </span>
                                                @endforeach
                                                @if($showDiscountHere)
                                                    <span class="product-card-tag-badge product-discount-auto-badge {{ $autoDiscountTag->pulse_animation ? 'tag-pulse' : '' }}" style="{{ $autoDiscountTag->inline_style }}">
                                                        @if(!empty($autoDiscountTag->icon))
                                                            <i class="{{ $autoDiscountTag->icon }}" aria-hidden="true"></i>
                                                        @endif
                                                        <span>{{ $autoDiscountTag->formatDiscountLabel($product->discount_percentage) }}</span>
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    @endforeach

                                    <a href="{{ $cardUrl }}" target="_blank" rel="noopener" class="w-100 h-100 d-flex align-items-center justify-content-center" aria-label="{{ $product->name }}" title="{{ $cardAltTitle }}">
                                        <img src="{{ $product->card_thumbnail }}"
                                             alt="{{ $cardAltTitle }}"
                                             width="220"
                                             height="220"
                                             loading="lazy"
                                             decoding="async"
                                             onerror="if(!this.dataset.triedThumb){this.dataset.triedThumb='1';this.src='{{ $product->thumbnail }}';}else{this.onerror=null;this.src='{{ asset('images/camera/cat_cameras.jpg') }}';}"
                                             @if($product->primary_image_padding_style) style="padding: {{ $product->primary_image_padding_style }} !important;" @endif>
                                    </a>
                                </div>

                                {{-- Product Info --}}
                                <div class="featured-pro-body mb-1 flex-grow-1 d-flex flex-column justify-content-between">
                                    <div>
                                        <h3 class="featured-pro-title">
                                            <a href="{{ $cardUrl }}" target="_blank" rel="noopener" title="{{ $cardAltTitle }}">
                                                {{ $product->name }}
                                            </a>
                                        </h3>
                                    </div>

                                    <div>
                                        @if(!empty($up['has_variants']) && !empty($up['variants']))
                                            <select class="form-select form-select-sm upsell-variant-select"
                                                    aria-label="{{ __('Choisir une option') }}"
                                                    onchange="onUpsellVariantChange(this, {{ $product->id }})">
                                                @foreach($up['variants'] as $v)
                                                    <option value="{{ $v['id'] }}"
                                                            data-price-formatted="{{ $v['price_formatted'] }}"
                                                            data-stock="{{ $v['stock'] }}">
                                                        {{ $v['name'] }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        @endif

                                        {{-- Price formatted dynamically exactly as on the homepage card --}}
                                        <div class="pcard-price mb-0">
                                            <div class="pcard-price-main-line d-flex align-items-center justify-content-start gap-2 w-100">
                                                @if($product->isOnSale())
                                                    <span class="pcard-price-current text-nowrap" id="upsell-price-{{ $product->id }}">{{ $product->formatted_sale_price }}</span>
                                                @elseif($product->price && $product->price > 0)
                                                    <span class="pcard-price-current text-nowrap" id="upsell-price-{{ $product->id }}">{{ $product->formatted_price }}</span>
                                                @else
                                                    <span class="pcard-price-current text-nowrap" id="upsell-price-{{ $product->id }}">{{ __('Sur devis') }}</span>
                                                @endif

                                                <span class="featured-stock-pill featured-stock-badge-corner featured-stock-pill--in">
                                                    <i class="fas fa-check-circle" aria-hidden="true"></i><span class="featured-stock-label">{{ __('In stock') }}</span>
                                                </span>
                                            </div>

                                            @if($product->formatted_card_old_price)
                                                <span class="pcard-price-old text-nowrap">{{ $product->formatted_card_old_price }}</span>
                                            @else
                                                <span class="pcard-price-old text-nowrap invisible" aria-hidden="true">&nbsp;</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- Full-width Action Button (exact homepage .featured-pro-btn) --}}
                                <div class="featured-pro-action mt-auto pt-0">
                                    <div class="w-100" id="upsell-controls-{{ $product->id }}">
                                        <button type="button"
                                                class="btn w-100 featured-pro-btn upsell-add-btn"
                                                id="upsell-add-btn-{{ $product->id }}"
                                                data-product-id="{{ $product->id }}"
                                                data-variant-id="{{ $up['variant_id'] ?? '' }}"
                                                onclick="addSmartUpsellToOrder(this)">
                                            <span class="d-none d-sm-inline">{{ $isAr ? 'أضف إلى الطلب' : __('Ajouter à ma commande') }}</span>
                                            <span class="d-inline d-sm-none">{{ $isAr ? '+ أضف' : __('+ Ajouter') }}</span>
                                        </button>
                                    </div>

                                    <div class="d-none align-items-stretch gap-1.5 w-100" id="upsell-added-state-{{ $product->id }}">
                                        <button type="button" class="btn w-100 featured-pro-btn is-in-cart" disabled>
                                            <i class="fas fa-check" style="font-size: 11px;"></i>
                                            <span>{{ $isAr ? 'تمت الإضافة' : __('Ajouté') }}</span>
                                        </button>
                                        <button type="button"
                                                class="upsell-undo-btn"
                                                id="upsell-undo-btn-{{ $product->id }}"
                                                data-product-id="{{ $product->id }}"
                                                data-order-item-id=""
                                                onclick="removeSmartUpsellFromOrder(this)"
                                                title="{{ __('Retirer de la commande') }}">
                                            <i class="fas fa-rotate-left"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="upsell-modal-footer">
                <div class="upsell-footer-inner">
                    <div class="upsell-footer-total-wrap">
                        <span class="upsell-footer-total-label" id="upsellFooterTotalLabel">{{ __('Total actuel') }}</span>
                        <div class="d-flex align-items-center gap-2">
                            <span class="upsell-footer-total-val" id="upsellModalOrderTotal">{{ currency($order->total) }}</span>
                            <span class="upsell-footer-added-pill d-none" id="upsellAddedSummaryPill"></span>
                        </div>
                    </div>
                    <div class="upsell-footer-actions">
                        <button type="button" class="btn upsell-btn-kit" id="upsellAddAllBtn" onclick="addAllSmartUpsells()">
                            <span>{{ __('Tout ajouter') }}</span>
                        </button>
                        <button type="button" class="btn upsell-btn-done" id="upsellModalDoneBtn" data-bs-dismiss="modal">
                            <span>{{ __('Non merci, voir ma commande') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const upsellOrderKey = 'wina_upsell_shown_{{ $order->order_number }}';
    const upsellAddEndpoint = @json(route('checkout.success.add-upsell', ['order' => $order->id]));
    const upsellRemoveBase = @json(route('checkout.success.remove-upsell', ['order' => $order->id, 'item' => '__ITEM_ID__']));
    const totalSuggestions = {{ $upsellProducts->count() }};
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    let upsellItemsAdded = 0;
    let upsellMutated = false;

    window.openSmartUpsellModal = function () {
        const modalEl = document.getElementById('smartUpsellModal');
        if (!modalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) return;
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    };

    window.onUpsellVariantChange = function (selectEl, productId) {
        const opt = selectEl.options[selectEl.selectedIndex];
        if (!opt) return;
        const addBtn = document.getElementById('upsell-add-btn-' + productId);
        if (addBtn) addBtn.dataset.variantId = opt.value;

        const priceEl = document.getElementById('upsell-price-' + productId);
        if (priceEl && opt.dataset.priceFormatted) {
            priceEl.textContent = opt.dataset.priceFormatted;
        }
    };

    function syncUpsellModalChrome(orderTotalFormatted) {
        if (orderTotalFormatted) {
            const totalEl = document.getElementById('upsellModalOrderTotal');
            if (totalEl) {
                totalEl.textContent = orderTotalFormatted;
                totalEl.classList.add('is-bumped');
                setTimeout(function () { totalEl.classList.remove('is-bumped'); }, 220);
            }
        }

        const totalLabelEl = document.getElementById('upsellFooterTotalLabel');
        if (totalLabelEl) {
            totalLabelEl.textContent = upsellItemsAdded > 0 ? '{{ __("Nouveau total") }}' : '{{ __("Total actuel") }}';
        }

        const summaryPill = document.getElementById('upsellAddedSummaryPill');
        if (summaryPill) {
            if (upsellItemsAdded > 0) {
                summaryPill.textContent = '+' + upsellItemsAdded + ' {{ __("ajouté(s)") }}';
                summaryPill.classList.remove('d-none');
            } else {
                summaryPill.classList.add('d-none');
            }
        }

        const addAllBtn = document.getElementById('upsellAddAllBtn');
        if (addAllBtn) {
            addAllBtn.classList.toggle('d-none', upsellItemsAdded >= totalSuggestions);
        }

        const doneBtn = document.getElementById('upsellModalDoneBtn');
        if (doneBtn) {
            if (upsellItemsAdded > 0) {
                doneBtn.innerHTML = '<i class="fas fa-check"></i> <span>{{ __("Terminer & voir ma commande") }} (' + upsellItemsAdded + ')</span>';
            } else {
                doneBtn.innerHTML = '<span>{{ __("Non merci, voir ma commande") }}</span>';
            }
        }
    }

    function showUpsellToast(icon, title) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icon,
                title: title,
                showConfirmButton: false,
                timer: 2200,
                background: '#111827',
                color: '#ffffff',
            });
        }
    }

    window.addSmartUpsellToOrder = async function (btn, silentToast) {
        if (!btn || btn.disabled) return false;
        const productId = parseInt(btn.dataset.productId, 10);
        const variantId = btn.dataset.variantId ? parseInt(btn.dataset.variantId, 10) : null;
        if (!productId) return false;

        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        try {
            const res = await fetch(upsellAddEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    product_id: productId,
                    variant_id: variantId,
                    quantity: 1,
                }),
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || '{{ __("Erreur lors de l\'ajout.") }}');
            }

            upsellItemsAdded++;
            upsellMutated = true;

            const card = document.getElementById('upsell-card-' + productId);
            if (card) card.classList.add('is-added');

            const controls = document.getElementById('upsell-controls-' + productId);
            const addedState = document.getElementById('upsell-added-state-' + productId);
            const undoBtn = document.getElementById('upsell-undo-btn-' + productId);
            if (controls) controls.classList.add('d-none');
            if (addedState) {
                addedState.classList.remove('d-none');
                addedState.classList.add('d-flex');
            }
            if (undoBtn && data.order_item_id) {
                undoBtn.dataset.orderItemId = String(data.order_item_id);
            }

            const variantSelect = card ? card.querySelector('.upsell-variant-select') : null;
            if (variantSelect) variantSelect.disabled = true;

            btn.disabled = false;
            btn.innerHTML = originalHtml;

            syncUpsellModalChrome(data.order_total_formatted);
            if (!silentToast) {
                showUpsellToast('success', data.message);
            }
            return true;
        } catch (err) {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            showUpsellToast('error', err.message || '{{ __("Impossible d\'ajouter ce produit.") }}');
            return false;
        }
    };

    window.addAllSmartUpsells = async function () {
        const addAllBtn = document.getElementById('upsellAddAllBtn');
        const pendingBtns = Array.from(document.querySelectorAll('#smartUpsellModal .upsell-card-slot:not(.is-added) .upsell-add-btn'));
        if (!pendingBtns.length) return;

        const origHtml = addAllBtn ? addAllBtn.innerHTML : '';
        if (addAllBtn) {
            addAllBtn.disabled = true;
            addAllBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        }

        let addedNow = 0;
        for (const btn of pendingBtns) {
            const ok = await window.addSmartUpsellToOrder(btn, true);
            if (ok) addedNow++;
        }

        if (addAllBtn) {
            addAllBtn.disabled = false;
            addAllBtn.innerHTML = origHtml;
        }

        if (addedNow > 0) {
            showUpsellToast('success', '+' + addedNow + ' {{ __("accessoires ajoutés à votre commande !") }}');
        }
    };

    window.removeSmartUpsellFromOrder = async function (undoBtn) {
        if (!undoBtn || undoBtn.disabled) return;
        const productId = parseInt(undoBtn.dataset.productId, 10);
        const orderItemId = parseInt(undoBtn.dataset.orderItemId, 10);
        if (!productId || !orderItemId) return;

        undoBtn.disabled = true;
        const origHtml = undoBtn.innerHTML;
        undoBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        try {
            const url = upsellRemoveBase.replace('__ITEM_ID__', String(orderItemId));
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || '{{ __("Impossible de retirer cet article.") }}');
            }

            upsellItemsAdded = Math.max(0, upsellItemsAdded - 1);
            upsellMutated = true;

            const card = document.getElementById('upsell-card-' + productId);
            if (card) card.classList.remove('is-added');

            const controls = document.getElementById('upsell-controls-' + productId);
            const addedState = document.getElementById('upsell-added-state-' + productId);
            if (controls) controls.classList.remove('d-none');
            if (addedState) {
                addedState.classList.add('d-none');
                addedState.classList.remove('d-flex');
            }
            const variantSelect = card ? card.querySelector('.upsell-variant-select') : null;
            if (variantSelect) variantSelect.disabled = false;

            undoBtn.dataset.orderItemId = '';
            undoBtn.disabled = false;
            undoBtn.innerHTML = origHtml;

            syncUpsellModalChrome(data.order_total_formatted);
            showUpsellToast('info', data.message);
        } catch (err) {
            undoBtn.disabled = false;
            undoBtn.innerHTML = origHtml;
            showUpsellToast('error', err.message || '{{ __("Impossible de retirer cet article.") }}');
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('smartUpsellModal');
        if (!modalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) return;

        modalEl.addEventListener('shown.bs.modal', function () {
            document.querySelectorAll('.modal-backdrop').forEach(function (bd) {
                bd.style.zIndex = '100040';
            });
        });

        modalEl.addEventListener('hidden.bs.modal', function () {
            if (upsellMutated) {
                window.location.reload();
            }
        });

        // Native mobile swipe-down on handle to dismiss bottom sheet
        const handleEl = document.getElementById('upsellSwipeHandle');
        const contentEl = document.getElementById('smartUpsellModalContent');
        if (handleEl && contentEl) {
            let startY = null;
            handleEl.addEventListener('touchstart', function (e) {
                startY = e.touches && e.touches[0] ? e.touches[0].clientY : null;
                contentEl.style.transition = 'none';
            }, { passive: true });
            handleEl.addEventListener('touchmove', function (e) {
                if (startY === null || !e.touches || !e.touches[0]) return;
                const dy = Math.max(0, e.touches[0].clientY - startY);
                contentEl.style.transform = 'translateY(' + dy + 'px)';
            }, { passive: true });
            handleEl.addEventListener('touchend', function (e) {
                if (startY === null) return;
                const endY = e.changedTouches && e.changedTouches[0] ? e.changedTouches[0].clientY : startY;
                const dy = endY - startY;
                startY = null;
                contentEl.style.transition = 'transform 0.2s ease';
                contentEl.style.transform = '';
                if (dy > 75) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                }
            }, { passive: true });
        }

        try {
            if (!sessionStorage.getItem(upsellOrderKey)) {
                sessionStorage.setItem(upsellOrderKey, '1');
                setTimeout(function () {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }, 650);
            }
        } catch (_) {
            setTimeout(function () {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }, 650);
        }
    });
})();
</script>
@endif
@endsection
