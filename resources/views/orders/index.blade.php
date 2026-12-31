@push('styles')
<style>
    /* Professional Order KPI Cards Design */
    .order-kpi-card {
        position: relative;
        display: flex;
        flex-direction: column;
        justify-content: center;
        background: var(--kpi-bg, #ffffff);
        border-radius: 14px;
        padding: 12px 14px;
        border: 1.5px solid var(--kpi-border, #e2e8f0);
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04), 0 1px 2px rgba(15, 23, 42, 0.02);
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        text-decoration: none !important;
        overflow: hidden;
        min-height: 74px;
    }
    .order-kpi-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: var(--kpi-accent, #0f172a);
        opacity: 0.9;
        transition: height 0.2s ease, opacity 0.2s ease;
    }
    .order-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px -4px rgba(15, 23, 42, 0.1), 0 4px 8px -4px rgba(15, 23, 42, 0.04);
        border-color: var(--kpi-accent, #0f172a);
    }
    .order-kpi-card:hover::before {
        height: 4px;
        opacity: 1;
    }
    .order-kpi-card.active-filter {
        border: 2px solid var(--kpi-active-border, #0f172a) !important;
        background: var(--kpi-accent, #0f172a) !important;
        box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px var(--kpi-accent, #0f172a), 0 6px 14px -2px var(--kpi-ring, rgba(15, 23, 42, 0.28)) !important;
        transform: translateY(-1px);
    }
    .order-kpi-card.active-filter::before {
        height: 0;
        opacity: 0;
    }
    .order-kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 4px;
    }
    .order-kpi-check-wrap {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin: 0;
        cursor: pointer;
        flex-shrink: 0;
        z-index: 2;
    }
    .order-kpi-multi-checkbox {
        width: 15px;
        height: 15px;
        margin: 0 !important;
        cursor: pointer;
        border: 1.5px solid rgba(15, 23, 42, 0.35);
        background-color: rgba(255, 255, 255, 0.9);
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
    }
    .order-kpi-card.active-filter .order-kpi-multi-checkbox:checked {
        background-color: #0f172a;
        border-color: #ffffff;
    }
    .order-kpi-card .order-kpi-label {
        font-size: 0.76rem;
        font-weight: 700 !important;
        letter-spacing: 0.02em;
        color: var(--kpi-text, #475569);
        text-transform: capitalize;
        line-height: 1.2;
    }
    .order-kpi-badge {
        font-size: 0.82rem;
        font-weight: 800 !important;
        padding: 3px 8px;
        border-radius: 9999px;
        line-height: 1.2;
        letter-spacing: 0.02em;
        flex-shrink: 0;
        font-variant-numeric: tabular-nums;
    }
    .order-kpi-body {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        width: 100%;
    }
    .order-kpi-card .order-kpi-value {
        font-family: var(--font-heading, 'Outfit', sans-serif);
        font-size: 1.55rem;
        font-weight: 800 !important;
        line-height: 1.15;
        letter-spacing: -0.02em;
        color: var(--kpi-text, #0f172a);
        font-variant-numeric: tabular-nums;
    }
    .order-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
        transition: transform 0.2s ease;
    }
    .order-kpi-card:hover .order-kpi-icon {
        transform: scale(1.08);
    }
    .order-kpi-footer {
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 0.7rem;
        font-weight: 500;
        color: #64748b;
        margin-top: 6px;
        line-height: 1.2;
    }
    .order-kpi-card.active-filter .order-kpi-label,
    .order-kpi-card.active-filter .order-kpi-value,
    .order-kpi-card.active-filter .order-kpi-footer {
        color: #ffffff !important;
    }
    .order-kpi-card.active-filter .order-kpi-badge {
        background: rgba(255, 255, 255, 0.22) !important;
        color: #ffffff !important;
    }
    .order-kpi-card.active-filter .order-kpi-icon {
        background: rgba(255, 255, 255, 0.2) !important;
        color: #ffffff !important;
    }

    /* Status Color Themes (matched to status badges & mobile order cards with lighter tint) */
    .kpi-theme-all {
        --kpi-accent: #64748b;
        --kpi-active-border: #475569;
        --kpi-bg: rgba(100, 116, 139, 0.12);
        --kpi-border: #94a3b8;
        --kpi-text: #475569;
        --kpi-ring: rgba(100, 116, 139, 0.25);
    }
    .kpi-theme-all .order-kpi-icon {
        background: rgba(255, 255, 255, 0.88);
        color: #475569;
    }
    .kpi-theme-all .order-kpi-badge {
        background: rgba(255, 255, 255, 0.88);
        color: #475569;
    }

    .kpi-theme-pending {
        --kpi-accent: #c06700;
        --kpi-active-border: #9e5400;
        --kpi-bg: rgba(192, 103, 0, 0.12);
        --kpi-border: #e07b00;
        --kpi-text: #9e5400;
        --kpi-ring: rgba(192, 103, 0, 0.28);
    }
    .kpi-theme-pending .order-kpi-icon {
        background: rgba(255, 255, 255, 0.78);
        color: #c06700;
    }
    .kpi-theme-pending .order-kpi-badge {
        background: rgba(255, 255, 255, 0.78);
        color: #9e5400;
    }

    .kpi-theme-en-traitement {
        --kpi-accent: #ffc708;
        --kpi-active-border: #d9a400;
        --kpi-bg: rgba(255, 199, 8, 0.16);
        --kpi-border: #ffd644;
        --kpi-text: #856404;
        --kpi-ring: rgba(255, 199, 8, 0.32);
    }
    .kpi-theme-en-traitement .order-kpi-icon {
        background: rgba(255, 255, 255, 0.85);
        color: #ca9a00;
    }
    .kpi-theme-en-traitement .order-kpi-badge {
        background: rgba(255, 255, 255, 0.85);
        color: #856404;
    }
    .kpi-theme-en-traitement.active-filter .order-kpi-label,
    .kpi-theme-en-traitement.active-filter .order-kpi-value,
    .kpi-theme-en-traitement.active-filter .order-kpi-footer,
    .kpi-theme-en-traitement.active-filter .order-kpi-badge,
    .kpi-theme-en-traitement.active-filter .order-kpi-icon {
        color: #0f172a !important;
    }

    .order-benefit-pill.is-positive {
            background: #ffe000;
            color: black !important;
            border: 0.5px solid #000000 !important;
            border-radius: 9999px !important;
            font-weight: 500;
            box-shadow: 0 1px 2px rgba(202, 138, 4, 0.2) !important;
    }
    .order-remaining-pill {
        display: inline-flex;
        align-items: center;
        background: #dc2625;
        color: #ffffff;
        border: 1px solid #000000;
        border-radius: 9999px !important;
        font-size: 0.66rem;
        font-weight: 700;
        padding: 3px 9px;
        line-height: 1.2;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }
    .orders-index-page .orders-hero-subbar {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 0.75rem !important;
    }
    .orders-index-page .orders-channel-tabs {
        display: inline-flex !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        overflow-x: auto !important;
        white-space: nowrap !important;
        max-width: 100% !important;
        scrollbar-width: none;
        -ms-overflow-style: none;
    }
    .orders-index-page .orders-channel-tabs::-webkit-scrollbar {
        display: none;
    }
    .orders-index-page .orders-channel-tab {
        flex-shrink: 0 !important;
        white-space: nowrap !important;
    }
    @media (min-width: 1200px) {
        .orders-index-page .orders-kpi-grid .order-kpi-card {
            padding: 10px 12px;
            min-height: 66px;
        }
        .orders-index-page .orders-kpi-grid .order-kpi-value {
            font-size: 1.35rem;
        }
    }

    .kpi-theme-en-demande {
        --kpi-accent: #c61aff;
        --kpi-active-border: #a800e0;
        --kpi-bg: rgba(198, 26, 255, 0.12);
        --kpi-border: #d966ff;
        --kpi-text: #a800e0;
        --kpi-ring: rgba(198, 26, 255, 0.28);
    }
    .kpi-theme-en-demande .order-kpi-icon {
        background: rgba(255, 255, 255, 0.78);
        color: #c61aff;
    }
    .kpi-theme-en-demande .order-kpi-badge {
        background: rgba(255, 255, 255, 0.78);
        color: #a800e0;
    }

    .kpi-theme-reserved {
        --kpi-accent: #7c3aed;
        --kpi-active-border: #6d28d9;
        --kpi-bg: rgba(124, 58, 237, 0.12);
        --kpi-border: #a78bfa;
        --kpi-text: #6d28d9;
        --kpi-ring: rgba(124, 58, 237, 0.28);
    }
    .kpi-theme-reserved .order-kpi-icon {
        background: rgba(255, 255, 255, 0.78);
        color: #7c3aed;
    }
    .kpi-theme-reserved .order-kpi-badge {
        background: rgba(255, 255, 255, 0.78);
        color: #6d28d9;
    }

    .kpi-theme-processing {
        --kpi-accent: #2563eb;
        --kpi-active-border: #1d4ed8;
        --kpi-bg: rgba(37, 99, 235, 0.12);
        --kpi-border: #60a5fa;
        --kpi-text: #1d4ed8;
        --kpi-ring: rgba(37, 99, 235, 0.28);
    }
    .kpi-theme-processing .order-kpi-icon {
        background: rgba(255, 255, 255, 0.78);
        color: #2563eb;
    }
    .kpi-theme-processing .order-kpi-badge {
        background: rgba(255, 255, 255, 0.78);
        color: #1d4ed8;
    }

    .kpi-theme-ready {
        --kpi-accent: rgb(133 144 0);
        --kpi-active-border: rgb(107 116 0);
        --kpi-bg: rgba(133, 144, 0, 0.12);
        --kpi-border: rgba(133, 144, 0, 0.55);
        --kpi-text: rgb(107 116 0);
        --kpi-ring: rgba(133, 144, 0, 0.28);
    }
    .kpi-theme-ready .order-kpi-icon {
        background: rgba(255, 255, 255, 0.78);
        color: rgb(133 144 0);
    }
    .kpi-theme-ready .order-kpi-badge {
        background: rgba(255, 255, 255, 0.78);
        color: rgb(107 116 0);
    }

    .kpi-theme-shipped {
        --kpi-accent: #0093ac;
        --kpi-active-border: #0e7490;
        --kpi-bg: rgba(0, 147, 172, 0.12);
        --kpi-border: #38bdf8;
        --kpi-text: #0e7490;
        --kpi-ring: rgba(0, 147, 172, 0.28);
    }
    .kpi-theme-shipped .order-kpi-icon {
        background: rgba(255, 255, 255, 0.78);
        color: #0093ac;
    }
    .kpi-theme-shipped .order-kpi-badge {
        background: rgba(255, 255, 255, 0.78);
        color: #0e7490;
    }

    .kpi-theme-delivered {
        --kpi-accent: rgb(70 163 0);
        --kpi-active-border: rgb(56 130 0);
        --kpi-bg: rgba(70, 163, 0, 0.12);
        --kpi-border: rgba(70, 163, 0, 0.55);
        --kpi-text: rgb(56 130 0);
        --kpi-ring: rgba(70, 163, 0, 0.28);
    }
    .kpi-theme-delivered .order-kpi-icon {
        background: rgba(255, 255, 255, 0.78);
        color: rgb(70 163 0);
    }
    .kpi-theme-delivered .order-kpi-badge {
        background: rgba(255, 255, 255, 0.78);
        color: rgb(56 130 0);
    }

    .kpi-theme-cancelled {
        --kpi-accent: #dc2626;
        --kpi-active-border: #b91c1c;
        --kpi-bg: rgba(220, 38, 38, 0.12);
        --kpi-border: #f87171;
        --kpi-text: #b91c1c;
        --kpi-ring: rgba(220, 38, 38, 0.28);
    }
    .kpi-theme-cancelled .order-kpi-icon {
        background: rgba(255, 255, 255, 0.78);
        color: #dc2626;
    }
    .kpi-theme-cancelled .order-kpi-badge {
        background: rgba(255, 255, 255, 0.78);
        color: #b91c1c;
    }

    .kpi-theme-retour {
        --kpi-accent: #ea580c;
        --kpi-active-border: #c2410c;
        --kpi-bg: rgba(234, 88, 12, 0.12);
        --kpi-border: #fb923c;
        --kpi-text: #c2410c;
        --kpi-ring: rgba(234, 88, 12, 0.28);
    }
    .kpi-theme-retour .order-kpi-icon {
        background: rgba(255, 255, 255, 0.78);
        color: #ea580c;
    }
    .kpi-theme-retour .order-kpi-badge {
        background: rgba(255, 255, 255, 0.78);
        color: #c2410c;
    }

    .kpi-theme-livraison-incomplete {
        --kpi-accent: #059669;
        --kpi-active-border: #047857;
        --kpi-bg: rgba(16, 185, 129, 0.12);
        --kpi-border: #6ee7b7;
        --kpi-text: #065f46;
        --kpi-ring: rgba(16, 185, 129, 0.28);
    }
    .kpi-theme-livraison-incomplete .order-kpi-icon {
        background: rgba(255, 255, 255, 0.78);
        color: #059669;
    }
    .kpi-theme-livraison-incomplete .order-kpi-badge {
        background: rgba(255, 255, 255, 0.78);
        color: #065f46;
    }

    @media (max-width: 767.98px) {
        .order-kpi-card {
            padding: 6px 7px;
            min-height: 52px;
            border-radius: 10px;
            align-items: stretch;
            justify-content: center;
            text-align: left;
        }
        .order-kpi-card > div {
            width: 100%;
            display: block;
        }
        .order-kpi-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            gap: 4px;
            margin-bottom: 3px;
        }
        .order-kpi-check-wrap {
            margin-left: auto;
        }
        .order-kpi-multi-checkbox {
            width: 13px;
            height: 13px;
        }
        .order-kpi-card .order-kpi-label {
            font-size: 0.61rem;
            line-height: 1.15;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }
        .order-kpi-body {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 3px;
            width: 100%;
        }
        .order-kpi-card .order-kpi-value {
            font-size: 1.02rem;
            line-height: 1.05;
        }
        .order-kpi-card .order-kpi-badge {
            display: inline-block !important;
            font-size: 0.68rem;
            font-weight: 800;
            padding: 2px 6px;
            border-radius: 9999px;
            line-height: 1.15;
            flex-shrink: 0;
        }
    }
    .invreq-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.7rem;
        font-weight: 700 !important;
        padding: 4px 10px;
        border-radius: 999px !important;
        border: 1px solid #000000 !important;
        color: #ffffff !important;
        cursor: pointer;
        white-space: nowrap;
        line-height: 1.2;
        transition: all 0.15s ease;
    }
    .invreq-pill::after {
        display: none !important;
    }
    .invreq-pill .status-dot {
        background: #ffffff !important;
        box-shadow: 0 0 0 2.5px rgba(255, 255, 255, 0.32) !important;
    }
    .invreq-pill i.fa-chevron-down {
        color: #ffffff !important;
        font-size: 0.58rem;
    }
    .invreq-en_attente {
        background: #e06500 !important;
    }
    .invreq-created {
        background: #289ff9 !important;
    }
    .invreq-sent {
        background: rgb(70 163 0) !important;
    }
    .order-repeat-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.67rem;
        font-weight: 800;
        padding: 2px 8px;
        border-radius: 999px !important;
        line-height: 1.25;
        white-space: nowrap;
    }
    .order-repeat-badge.is-returning {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }
    .order-repeat-badge.is-vip {
        background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
        color: #92400e;
        border: 1px solid #f59e0b;
    }
    .order-repeat-badge.is-cancelled-history {
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
    }
</style>
@endpush

@extends('layouts.app')

@php
    $activeChannel = $channel ?? 'website';
    $isPosChannel = $activeChannel === 'pos';
    $isAllChannel = $activeChannel === 'all';
    $isDevisChannel = $activeChannel === 'devis';
    $isWebChannel = !$isPosChannel && !$isAllChannel && !$isDevisChannel;
    $indexRoute = $indexRoute ?? ($isPosChannel ? 'orders.pos' : ($isAllChannel ? 'orders.all' : ($isDevisChannel ? 'devis-requests.index' : 'orders.index')));
    $exportParams = array_merge(request()->all(), ['channel' => $activeChannel]);
    $pageTitle = $isDevisChannel
        ? 'Demandes de Devis'
        : ($isAllChannel
            ? 'Toutes les commandes (Site Web & POS)'
            : ($isPosChannel ? 'Commandes POS (Caisse)' : 'Commandes Site Web'));
    $heroSubtitle = $isDevisChannel
        ? 'Demandes de Devis du site web — stock non prélevé jusqu\'au passage en Facture et sortie du statut En attente'
        : ($isAllChannel
            ? 'Vue unifiée de toutes les commandes provenant du site web et de la caisse POS'
            : ($isPosChannel ? 'Ventes effectuées en boutique depuis la caisse POS' : 'Suivi complet des commandes clients provenant du site web'));
    $heroClass = $isAllChannel ? 'is-all' : ($isPosChannel ? 'is-pos' : 'is-web');
    $heroIcon = $isDevisChannel ? 'fa-file-signature' : ($isAllChannel ? 'fa-layer-group' : ($isPosChannel ? 'fa-cash-register' : 'fa-shopping-bag'));
@endphp

@section('title', $pageTitle)

@section('content')
@php
    $rawStatusParam = request()->input('status');
    $selectedStatuses = [];
    if (is_array($rawStatusParam)) {
        $selectedStatuses = $rawStatusParam;
    } elseif (is_string($rawStatusParam) && trim($rawStatusParam) !== '') {
        $selectedStatuses = explode(',', $rawStatusParam);
    }
    $selectedStatuses = array_values(array_unique(array_filter(array_map(
        fn ($s) => strtolower(trim((string) $s)),
        $selectedStatuses
    ))));

    $singleStatusUrl = function (string $stKey) use ($selectedStatuses, $indexRoute): string {
        $base = request()->except(['status', 'page']);
        if (count($selectedStatuses) === 1 && $selectedStatuses[0] === $stKey) {
            return route($indexRoute, $base);
        }
        return route($indexRoute, array_merge($base, ['status' => $stKey]));
    };

    $toggleStatusUrl = function (string $stKey) use ($selectedStatuses, $indexRoute): string {
        $next = in_array($stKey, $selectedStatuses, true)
            ? array_values(array_diff($selectedStatuses, [$stKey]))
            : array_values(array_merge($selectedStatuses, [$stKey]));
        $base = request()->except(['status', 'page']);
        if (empty($next)) {
            return route($indexRoute, $base);
        }
        return route($indexRoute, array_merge($base, ['status' => $next]));
    };
@endphp
<div class="orders-index-page">
    <!-- En-tête Exécutif Mobile-First -->
    <div class="orders-hero-card {{ $heroClass }}">
        <div class="orders-hero-main">
            <div class="d-flex align-items-center gap-2.5 min-w-0">
                <div class="orders-hero-icon">
                    <i class="fas {{ $heroIcon }}"></i>
                </div>
                <div class="min-w-0">
                    <h1 class="orders-hero-title text-truncate">{{ $pageTitle }}</h1>
                    <p class="text-muted small mb-0 d-none d-md-block">
                        {{ $heroSubtitle }}
                    </p>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-auto">
                @if(request('status') || request('payment_status') || request('tax_mode') || request('needs_invoice') || request('invoice_request_status') || request('delivery_type') || request('staff_id') || request('store_id') || request('edited') || request('search') || request('product_search') || request('sort'))
                    <a href="{{ route($indexRoute) }}" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1.5 d-none d-md-inline-flex align-items-center gap-1.5 fw-semibold">
                        <i class="fas fa-rotate-left"></i> <span>Toutes ({{ number_format($stats['total'] ?? 0, 0, ',', ' ') }})</span>
                    </a>
                @endif
                <a href="{{ route('export.orders.pdf', $exportParams) }}" data-no-spa="true" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1.5 d-none d-md-inline-flex align-items-center gap-1.5 fw-semibold">
                    <i class="fas fa-file-pdf text-danger"></i> <span>Exporter PDF</span>
                </a>
                <a href="{{ route('export.orders', $exportParams) }}" data-no-spa="true" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5 d-none d-md-inline-flex align-items-center gap-1.5 fw-semibold">
                    <i class="fas fa-file-csv text-success"></i> <span>Exporter CSV</span>
                </a>
                @if($isPosChannel)
                    <a href="{{ route('pos.index') }}" class="btn-brand-primary justify-content-center text-nowrap px-3 py-2" style="font-size: 0.82rem;">
                        <i class="fas fa-cash-register me-1"></i> <span class="d-none d-sm-inline">Ouvrir la caisse POS</span><span class="d-sm-none">Caisse</span>
                    </a>
                @elseif($isAllChannel)
                    <a href="{{ route('pos.index') }}" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-2 d-none d-lg-inline-flex align-items-center gap-1.5 fw-semibold text-nowrap" style="font-size: 0.82rem;">
                        <i class="fas fa-cash-register"></i> <span>Caisse POS</span>
                    </a>
                    <a href="{{ route('orders.create') }}" class="btn-brand-primary justify-content-center text-nowrap px-3 py-2" style="font-size: 0.82rem;">
                        <i class="fas fa-plus me-1"></i> <span class="d-none d-sm-inline">Nouvelle commande</span><span class="d-sm-none">Créer</span>
                    </a>
                @else
                    <a href="{{ route('orders.create') }}" class="btn-brand-primary justify-content-center text-nowrap px-3 py-2" style="font-size: 0.82rem;">
                        <i class="fas fa-plus me-1"></i> <span class="d-none d-sm-inline">Nouvelle commande</span><span class="d-sm-none">Créer</span>
                    </a>
                @endif
            </div>
        </div>

        <div class="orders-hero-subbar">
            <div class="orders-channel-tabs" role="navigation" aria-label="Navigation Commandes">
                <a href="{{ route('orders.all') }}" class="orders-channel-tab {{ $isAllChannel ? 'active' : '' }}">
                    <i class="fas fa-layer-group" style="{{ $isAllChannel ? 'color: #4f46e5;' : '' }}"></i>
                    <span>Toutes</span>
                </a>
                <a href="{{ route('orders.index') }}" class="orders-channel-tab {{ $isWebChannel ? 'active' : '' }}">
                    <i class="fas fa-globe {{ $isWebChannel ? 'text-primary' : '' }}"></i>
                    <span>Site Web</span>
                </a>
                <a href="{{ route('orders.pos') }}" class="orders-channel-tab {{ $isPosChannel ? 'active' : '' }}">
                    <i class="fas fa-cash-register {{ $isPosChannel ? 'text-danger' : '' }}"></i>
                    <span>Commandes POS</span>
                </a>
                <a href="{{ route('orders.staff-stats') }}" class="orders-channel-tab">
                    <i class="fas fa-user-check text-success"></i>
                    <span>Stats Équipe</span>
                </a>
                @if(auth()->check() && auth()->user()->hasAnyRole(['Admin', 'Super Admin']))
                    <a href="{{ route('orders.trash') }}" class="orders-channel-tab">
                        <i class="fas fa-trash-restore text-danger"></i>
                        <span>Corbeille</span>
                    </a>
                @endif
            </div>

            <div class="orders-hero-metrics tabular-nums">
                @if($isAllChannel && isset($stats['web_count'], $stats['pos_count']))
                    <a href="{{ route('orders.index', request()->except('page')) }}" class="orders-metric-chip text-decoration-none" title="Voir uniquement les commandes Site Web">
                        <i class="fas fa-globe text-primary"></i>
                        <strong class="orders-strong text-dark">{{ number_format($stats['web_count'], 0, ',', ' ') }}</strong>
                        <span>Web</span>
                    </a>
                    <a href="{{ route('orders.pos', request()->except('page')) }}" class="orders-metric-chip text-decoration-none" title="Voir uniquement les commandes POS">
                        <i class="fas fa-cash-register text-danger"></i>
                        <strong class="orders-strong text-dark">{{ number_format($stats['pos_count'], 0, ',', ' ') }}</strong>
                        <span>POS</span>
                    </a>
                @endif
                <span class="orders-metric-chip">
                    <i class="fas fa-receipt text-primary"></i>
                    <strong class="orders-strong text-dark" id="kpi-total-orders">{{ number_format($stats['total'] ?? $orders->total(), 0, ',', ' ') }}</strong>
                    <span>total</span>
                </span>
                <span class="orders-metric-chip" title="Nombre total d'articles dans les commandes filtrées">
                    <i class="fas fa-boxes-stacked text-secondary"></i>
                    <strong class="orders-strong text-dark" id="kpi-total-items">{{ number_format($stats['total_items'] ?? 0, 0, ',', ' ') }}</strong>
                    <span>articles</span>
                </span>
                @if(!empty($canViewBenefit))
                    <span class="orders-metric-chip is-revenue">
                        <i class="fas fa-coins"></i>
                        <strong class="orders-strong" id="kpi-revenue-orders">{{ currency($stats['revenue'] ?? 0) }}</strong>
                        <span class="d-none d-sm-inline">valeur</span>
                    </span>
                @endif
                @if(!empty($canViewBenefit) && array_key_exists('benefit', $stats))
                    @php
                        $totalFilteredBenefit = (float) ($stats['benefit'] ?? 0);
                        $totalFilteredMargin = (float) ($stats['benefit_margin'] ?? 0);
                        $benefitIsPos = $totalFilteredBenefit >= 0;
                    @endphp
                    <span class="orders-metric-chip"
                          id="kpi-benefit-chip"
                          style="background: {{ $benefitIsPos ? 'rgba(70, 163, 0, 0.12)' : '#fef2f2' }}; border-color: {{ $benefitIsPos ? 'rgba(70, 163, 0, 0.35)' : '#fecaca' }}; color: {{ $benefitIsPos ? 'rgb(56 130 0)' : '#dc2626' }};"
                          title="Bénéfice net FIFO des commandes filtrées (hors annulées) • Coût : {{ currency($stats['benefit_cost'] ?? 0) }}">
                        <i class="fas {{ $benefitIsPos ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down' }}"></i>
                        <strong class="orders-strong" id="kpi-benefit-orders">{{ $totalFilteredBenefit > 0 ? '+' : '' }}{{ currency($totalFilteredBenefit) }}</strong>
                        <span class="small fw-semibold">({{ number_format($totalFilteredMargin, 1, ',', '') }}%)</span>
                        <span class="d-none d-sm-inline">bénéfice</span>
                    </span>
                @endif
            </div>
        </div>
    </div>

    @php
        $totalOrdersCount = $stats['total'] ?? 0;
        $pendingPct = $totalOrdersCount > 0 ? round(($stats['pending'] / $totalOrdersCount) * 100, 1) : 0;
        $enTraitementPct = $totalOrdersCount > 0 ? round((($stats['en_traitement'] ?? 0) / $totalOrdersCount) * 100, 1) : 0;
        $enDemandePct = $totalOrdersCount > 0 ? round((($stats['en_demande'] ?? 0) / $totalOrdersCount) * 100, 1) : 0;
        $reservedPct = $totalOrdersCount > 0 ? round((($stats['reserved'] ?? 0) / $totalOrdersCount) * 100, 1) : 0;
        $processingPct = $totalOrdersCount > 0 ? round(($stats['processing'] / $totalOrdersCount) * 100, 1) : 0;
        $readyPct = $totalOrdersCount > 0 ? round((($stats['ready'] ?? 0) / $totalOrdersCount) * 100, 1) : 0;
        $shippedPct = $totalOrdersCount > 0 ? round(($stats['shipped'] / $totalOrdersCount) * 100, 1) : 0;
        $deliveredPct = $totalOrdersCount > 0 ? round(($stats['delivered'] / $totalOrdersCount) * 100, 1) : 0;
        $livraisonIncompletePct = $totalOrdersCount > 0 ? round((($stats['livraison_incomplete'] ?? 0) / $totalOrdersCount) * 100, 1) : 0;
        $cancelledPct = $totalOrdersCount > 0 ? round(($stats['cancelled'] / $totalOrdersCount) * 100, 1) : 0;
        $retourPct = $totalOrdersCount > 0 ? round((($stats['retour'] ?? 0) / $totalOrdersCount) * 100, 1) : 0;
    @endphp

    <!-- Delivery Status Cards -->
    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-6 g-2.5 mb-4 orders-kpi-grid">
        <!-- 0. Toutes les commandes (All orders) -->
        <div class="col mb-2">
            <a href="{{ route($indexRoute, request()->except(['status', 'page'])) }}" 
               class="order-kpi-card kpi-theme-all h-100 {{ empty($selectedStatuses) ? 'active-filter' : '' }}"
               title="Voir toutes les commandes">
                <div>
                    <div class="order-kpi-top">
                        <span class="order-kpi-label">Total</span>
                    </div>
                    <div class="order-kpi-body">
                        <div class="order-kpi-value" id="kpi-all-orders-card">{{ number_format($stats['total'] ?? 0, 0, ',', ' ') }}</div>
                        <span class="order-kpi-badge" id="kpi-all-orders-pct">100%</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- 1. En attente (pending) -->
        <div class="col mb-2">
            <a href="{{ $singleStatusUrl('pending') }}" 
               class="order-kpi-card kpi-theme-pending h-100 {{ in_array('pending', $selectedStatuses, true) ? 'active-filter' : '' }}"
               title="Filtrer : Commandes en attente">
                <div>
                    <div class="order-kpi-top">
                        <span class="order-kpi-label">En attente</span>
                        <label class="order-kpi-check-wrap" onclick="event.stopPropagation();" title="Sélection multiple">
                            <input type="checkbox" class="form-check-input order-kpi-multi-checkbox" value="pending" {{ in_array('pending', $selectedStatuses, true) ? 'checked' : '' }} aria-label="Sélection multiple En attente">
                        </label>
                    </div>
                    <div class="order-kpi-body">
                        <div class="order-kpi-value" id="kpi-pending-orders">{{ number_format($stats['pending'] ?? 0, 0, ',', ' ') }}</div>
                        <span class="order-kpi-badge" id="kpi-pending-pct">{{ $pendingPct }}%</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- 1a. En Traitement (en_traitement) -->
        <div class="col mb-2">
            <a href="{{ $singleStatusUrl('en_traitement') }}"
               class="order-kpi-card kpi-theme-en-traitement h-100 {{ in_array('en_traitement', $selectedStatuses, true) ? 'active-filter' : '' }}"
               title="Filtrer : Commandes en traitement">
                <div>
                    <div class="order-kpi-top">
                        <span class="order-kpi-label">En Traitement</span>
                        <label class="order-kpi-check-wrap" onclick="event.stopPropagation();" title="Sélection multiple">
                            <input type="checkbox" class="form-check-input order-kpi-multi-checkbox" value="en_traitement" {{ in_array('en_traitement', $selectedStatuses, true) ? 'checked' : '' }} aria-label="Sélection multiple En Traitement">
                        </label>
                    </div>
                    <div class="order-kpi-body">
                        <div class="order-kpi-value" id="kpi-en-traitement-orders">{{ number_format($stats['en_traitement'] ?? 0, 0, ',', ' ') }}</div>
                        <span class="order-kpi-badge" id="kpi-en-traitement-pct">{{ $enTraitementPct }}%</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- 1b. Sur Commande (en_demande) -->
        <div class="col mb-2">
            <a href="{{ $singleStatusUrl('en_demande') }}" 
               class="order-kpi-card kpi-theme-en-demande h-100 {{ in_array('en_demande', $selectedStatuses, true) ? 'active-filter' : '' }}"
               title="Filtrer : Commandes sur commande">
                <div>
                    <div class="order-kpi-top">
                        <span class="order-kpi-label">Sur Commande</span>
                        <label class="order-kpi-check-wrap" onclick="event.stopPropagation();" title="Sélection multiple">
                            <input type="checkbox" class="form-check-input order-kpi-multi-checkbox" value="en_demande" {{ in_array('en_demande', $selectedStatuses, true) ? 'checked' : '' }} aria-label="Sélection multiple Sur Commande">
                        </label>
                    </div>
                    <div class="order-kpi-body">
                        <div class="order-kpi-value" id="kpi-en-demande-orders">{{ number_format($stats['en_demande'] ?? 0, 0, ',', ' ') }}</div>
                        <span class="order-kpi-badge" id="kpi-en-demande-pct">{{ $enDemandePct }}%</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- 1c. Réservé (reserved) -->
        <div class="col mb-2">
            <a href="{{ $singleStatusUrl('reserved') }}"
               class="order-kpi-card kpi-theme-reserved h-100 {{ in_array('reserved', $selectedStatuses, true) ? 'active-filter' : '' }}"
               title="Filtrer : Commandes réservées">
                <div>
                    <div class="order-kpi-top">
                        <span class="order-kpi-label">Réservé</span>
                        <label class="order-kpi-check-wrap" onclick="event.stopPropagation();" title="Sélection multiple">
                            <input type="checkbox" class="form-check-input order-kpi-multi-checkbox" value="reserved" {{ in_array('reserved', $selectedStatuses, true) ? 'checked' : '' }} aria-label="Sélection multiple Réservé">
                        </label>
                    </div>
                    <div class="order-kpi-body">
                        <div class="order-kpi-value" id="kpi-reserved-orders">{{ number_format($stats['reserved'] ?? 0, 0, ',', ' ') }}</div>
                        <span class="order-kpi-badge" id="kpi-reserved-pct">{{ $reservedPct }}%</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- 2. En cours (processing) -->
        <div class="col mb-2">
            <a href="{{ $singleStatusUrl('processing') }}" 
               class="order-kpi-card kpi-theme-processing h-100 {{ in_array('processing', $selectedStatuses, true) ? 'active-filter' : '' }}"
               title="Filtrer : Commandes en cours de préparation">
                <div>
                    <div class="order-kpi-top">
                        <span class="order-kpi-label">En cours</span>
                        <label class="order-kpi-check-wrap" onclick="event.stopPropagation();" title="Sélection multiple">
                            <input type="checkbox" class="form-check-input order-kpi-multi-checkbox" value="processing" {{ in_array('processing', $selectedStatuses, true) ? 'checked' : '' }} aria-label="Sélection multiple En cours">
                        </label>
                    </div>
                    <div class="order-kpi-body">
                        <div class="order-kpi-value" id="kpi-processing-orders">{{ number_format($stats['processing'] ?? 0, 0, ',', ' ') }}</div>
                        <span class="order-kpi-badge" id="kpi-processing-pct">{{ $processingPct }}%</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- 2b. Prête (ready) -->
        <div class="col mb-2">
            <a href="{{ $singleStatusUrl('ready') }}"
               class="order-kpi-card kpi-theme-ready h-100 {{ in_array('ready', $selectedStatuses, true) ? 'active-filter' : '' }}"
               title="Filtrer : Commandes prêtes">
                <div>
                    <div class="order-kpi-top">
                        <span class="order-kpi-label">Prête</span>
                        <label class="order-kpi-check-wrap" onclick="event.stopPropagation();" title="Sélection multiple">
                            <input type="checkbox" class="form-check-input order-kpi-multi-checkbox" value="ready" {{ in_array('ready', $selectedStatuses, true) ? 'checked' : '' }} aria-label="Sélection multiple Prête">
                        </label>
                    </div>
                    <div class="order-kpi-body">
                        <div class="order-kpi-value" id="kpi-ready-orders">{{ number_format($stats['ready'] ?? 0, 0, ',', ' ') }}</div>
                        <span class="order-kpi-badge" id="kpi-ready-pct">{{ $readyPct }}%</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- 3. Expédiée (shipped) -->
        <div class="col mb-2">
            <a href="{{ $singleStatusUrl('shipped') }}" 
               class="order-kpi-card kpi-theme-shipped h-100 {{ in_array('shipped', $selectedStatuses, true) ? 'active-filter' : '' }}"
               title="Filtrer : Commandes expédiées en acheminement">
                <div>
                    <div class="order-kpi-top">
                        <span class="order-kpi-label">Expédiée</span>
                        <label class="order-kpi-check-wrap" onclick="event.stopPropagation();" title="Sélection multiple">
                            <input type="checkbox" class="form-check-input order-kpi-multi-checkbox" value="shipped" {{ in_array('shipped', $selectedStatuses, true) ? 'checked' : '' }} aria-label="Sélection multiple Expédiée">
                        </label>
                    </div>
                    <div class="order-kpi-body">
                        <div class="order-kpi-value" id="kpi-shipped-orders">{{ number_format($stats['shipped'] ?? 0, 0, ',', ' ') }}</div>
                        <span class="order-kpi-badge" id="kpi-shipped-pct">{{ $shippedPct }}%</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- 5. Livraison incomplète (livraison_incomplete) -->
        <div class="col mb-2">
            <a href="{{ $singleStatusUrl('livraison_incomplete') }}" 
               class="order-kpi-card kpi-theme-livraison-incomplete h-100 {{ in_array('livraison_incomplete', $selectedStatuses, true) ? 'active-filter' : '' }}"
               title="Filtrer : Commandes avec livraison incomplète">
                <div>
                    <div class="order-kpi-top">
                        <span class="order-kpi-label">Livraison incomplète</span>
                        <label class="order-kpi-check-wrap" onclick="event.stopPropagation();" title="Sélection multiple">
                            <input type="checkbox" class="form-check-input order-kpi-multi-checkbox" value="livraison_incomplete" {{ in_array('livraison_incomplete', $selectedStatuses, true) ? 'checked' : '' }} aria-label="Sélection multiple Livraison incomplète">
                        </label>
                    </div>
                    <div class="order-kpi-body">
                        <div class="order-kpi-value" id="kpi-livraison-incomplete-orders">{{ number_format($stats['livraison_incomplete'] ?? 0, 0, ',', ' ') }}</div>
                        <span class="order-kpi-badge" id="kpi-livraison-incomplete-pct">{{ $livraisonIncompletePct }}%</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- 6. Livrée (delivered) -->
        <div class="col mb-2">
            <a href="{{ $singleStatusUrl('delivered') }}" 
               class="order-kpi-card kpi-theme-delivered h-100 {{ in_array('delivered', $selectedStatuses, true) ? 'active-filter' : '' }}"
               title="Filtrer : Commandes livrées avec succès">
                <div>
                    <div class="order-kpi-top">
                        <span class="order-kpi-label">Livrée</span>
                        <label class="order-kpi-check-wrap" onclick="event.stopPropagation();" title="Sélection multiple">
                            <input type="checkbox" class="form-check-input order-kpi-multi-checkbox" value="delivered" {{ in_array('delivered', $selectedStatuses, true) ? 'checked' : '' }} aria-label="Sélection multiple Livrée">
                        </label>
                    </div>
                    <div class="order-kpi-body">
                        <div class="order-kpi-value" id="kpi-delivered-orders">{{ number_format($stats['delivered'] ?? 0, 0, ',', ' ') }}</div>
                        <span class="order-kpi-badge" id="kpi-delivered-pct">{{ $deliveredPct }}%</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- 7. Retour (retour) -->
        <div class="col mb-2">
            <a href="{{ $singleStatusUrl('retour') }}" 
               class="order-kpi-card kpi-theme-retour h-100 {{ in_array('retour', $selectedStatuses, true) ? 'active-filter' : '' }}"
               title="Filtrer : Commandes retournées">
                <div>
                    <div class="order-kpi-top">
                        <span class="order-kpi-label">Retour</span>
                        <label class="order-kpi-check-wrap" onclick="event.stopPropagation();" title="Sélection multiple">
                            <input type="checkbox" class="form-check-input order-kpi-multi-checkbox" value="retour" {{ in_array('retour', $selectedStatuses, true) ? 'checked' : '' }} aria-label="Sélection multiple Retour">
                        </label>
                    </div>
                    <div class="order-kpi-body">
                        <div class="order-kpi-value" id="kpi-retour-orders">{{ number_format($stats['retour'] ?? 0, 0, ',', ' ') }}</div>
                        <span class="order-kpi-badge" id="kpi-retour-pct">{{ $retourPct }}%</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- 5. Annulée (cancelled) -->
        <div class="col mb-2">
            <a href="{{ $singleStatusUrl('cancelled') }}" 
               class="order-kpi-card kpi-theme-cancelled h-100 {{ in_array('cancelled', $selectedStatuses, true) ? 'active-filter' : '' }}"
               title="Filtrer : Commandes annulées ou rejetées">
                <div>
                    <div class="order-kpi-top">
                        <span class="order-kpi-label">Annulée</span>
                        <label class="order-kpi-check-wrap" onclick="event.stopPropagation();" title="Sélection multiple">
                            <input type="checkbox" class="form-check-input order-kpi-multi-checkbox" value="cancelled" {{ in_array('cancelled', $selectedStatuses, true) ? 'checked' : '' }} aria-label="Sélection multiple Annulée">
                        </label>
                    </div>
                    <div class="order-kpi-body">
                        <div class="order-kpi-value" id="kpi-cancelled-orders">{{ number_format($stats['cancelled'] ?? 0, 0, ',', ' ') }}</div>
                        <span class="order-kpi-badge" id="kpi-cancelled-pct">{{ $cancelledPct }}%</span>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Barre de filtres unifiée + Raccourcis tactiles (Desktop & Mobile) -->
    <div class="orders-toolbar-card">
        <form method="GET" action="{{ route($indexRoute) }}" id="orderFilterForm">
            <!-- Row 1 : Champ Recherche + Recherche Produit + Bouton Toggle Mobile + Actions Desktop -->
            <div class="orders-toolbar-top d-flex align-items-center gap-2 flex-wrap">
                <div class="brand-search-wrapper position-relative flex-grow-1 min-w-0" style="min-width: 170px;">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" class="form-control {{ request('search') ? 'pe-5 is-filter-active' : '' }}"
                           placeholder="Client, téléphone, ville, email, N° commande..."
                           value="{{ request('search') }}">
                    @if(request('search'))
                        <a href="{{ request()->fullUrlWithQuery(['search' => null]) }}" class="orders-search-clear" title="Effacer la recherche">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </div>

                <div class="brand-search-wrapper position-relative flex-grow-1 min-w-0" style="min-width: 170px;">
                    <i class="fas fa-box-open"></i>
                    <input type="text" name="product_search" class="form-control {{ request('product_search') ? 'pe-5 is-filter-active' : '' }}"
                           placeholder="Rechercher par produit, SKU..."
                           value="{{ request('product_search') }}">
                    @if(request('product_search'))
                        <a href="{{ request()->fullUrlWithQuery(['product_search' => null]) }}" class="orders-search-clear" title="Effacer la recherche produit">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </div>

                @php
                    $hasDateFilter = request('date_preset') || request('date_from') || request('date_to') || request('date');
                    $hasNeedsInvoiceFilter = request()->boolean('needs_invoice') || request()->filled('invoice_request_status');
                    $hasActiveFilters = !empty($selectedStatuses) || request('payment_status') || request('tax_mode') || $hasNeedsInvoiceFilter || request('delivery_type') || request('staff_id') || request('store_id') || request()->boolean('edited') || $hasDateFilter;
                    $activeFilterCount = (count($selectedStatuses) > 0 ? 1 : 0) + collect(['payment_status', 'tax_mode', 'needs_invoice', 'invoice_request_status', 'delivery_type', 'staff_id', 'store_id', 'edited', 'date_preset', 'date_from', 'date_to', 'date'])->filter(fn($k) => request()->filled($k))->count();
                @endphp

                <!-- Bouton Drawer Filtres Mobile (d-md-none) -->
                <button type="button"
                        class="btn d-md-none {{ $hasActiveFilters ? 'btn-brand-primary' : 'btn-brand-light' }} d-inline-flex align-items-center gap-1.5 flex-shrink-0"
                        data-bs-toggle="collapse"
                        data-bs-target="#orderFiltersCollapse"
                        aria-expanded="{{ $hasActiveFilters ? 'true' : 'false' }}">
                    <i class="fas fa-sliders-h"></i>
                    <span>Filtres</span>
                    @if($activeFilterCount > 0)
                        <span class="badge bg-white text-dark px-1.5" style="font-size: 0.7rem;">{{ $activeFilterCount }}</span>
                    @endif
                </button>

                <!-- Compteur résultats & quick reset Desktop (d-none d-md-flex) -->
                <div class="ms-md-auto d-none d-md-flex align-items-center gap-2">
                    <span class="badge bg-light text-secondary border px-2.5 py-2">
                        {{ $orders->total() }} résultat{{ $orders->total() > 1 ? 's' : '' }}
                    </span>
                    @if(request('search') || request('product_search') || $hasActiveFilters || request()->filled('sort'))
                        <a href="{{ route($indexRoute) }}" class="btn btn-sm btn-light border text-danger fw-semibold" title="Réinitialiser tous les filtres">
                            <i class="fas fa-times me-1"></i>Réinitialiser
                        </a>
                    @endif
                </div>
            </div>

            <!-- Row 1b : Raccourcis filtres rapides en 1 clic (Swipeable sur Mobile) -->
            @php
                $isTodayPreset = request('date_preset') === 'today';
                $isUnconfirmedQuick = request('staff_id') === 'unconfirmed';
                $isEditedQuick = request()->boolean('edited');
                $quickTax = strtolower((string) request('tax_mode'));
                $quickDeliv = strtolower((string) request('delivery_type'));
                $quickDocType = strtolower((string) request('doc_type'));
            @endphp
            <div class="orders-quick-chips" aria-label="Filtres rapides">
                @if($isDevisChannel)
                    <a href="{{ $quickDocType === 'facture' ? request()->fullUrlWithQuery(['doc_type' => null, 'page' => null]) : request()->fullUrlWithQuery(['doc_type' => 'facture', 'page' => null]) }}"
                       class="orders-quick-chip {{ $quickDocType === 'facture' ? 'active' : '' }}">
                        <i class="fas fa-file-invoice text-success"></i><span>Factures</span>
                    </a>
                    <a href="{{ $quickDocType === 'devis' ? request()->fullUrlWithQuery(['doc_type' => null, 'page' => null]) : request()->fullUrlWithQuery(['doc_type' => 'devis', 'page' => null]) }}"
                       class="orders-quick-chip {{ $quickDocType === 'devis' ? 'active' : '' }}">
                        <i class="fas fa-file-signature text-secondary"></i><span>Devis</span>
                    </a>
                @endif
                <a href="{{ $isTodayPreset ? request()->fullUrlWithQuery(['date_preset' => null, 'date_from' => null, 'date_to' => null, 'page' => null]) : request()->fullUrlWithQuery(['date_preset' => 'today', 'date_from' => null, 'date_to' => null, 'page' => null]) }}"
                   class="orders-quick-chip {{ $isTodayPreset ? 'active' : '' }}">
                    <i class="far fa-calendar-check"></i><span>Aujourd'hui</span>
                </a>
                @if(!$isPosChannel)
                    <a href="{{ $isUnconfirmedQuick ? request()->fullUrlWithQuery(['staff_id' => null, 'page' => null]) : request()->fullUrlWithQuery(['staff_id' => 'unconfirmed', 'page' => null]) }}"
                       class="orders-quick-chip {{ $isUnconfirmedQuick ? 'active' : '' }}">
                        <i class="fas fa-clock"></i><span>Non confirmées</span>
                    </a>
                @endif
                <a href="{{ $isEditedQuick ? request()->fullUrlWithQuery(['edited' => null, 'page' => null]) : request()->fullUrlWithQuery(['edited' => 1, 'page' => null]) }}"
                   class="orders-quick-chip is-edited {{ $isEditedQuick ? 'active' : '' }}">
                    <i class="fas fa-pen-to-square"></i><span>Modifiées</span>
                    @if(($stats['edited_count'] ?? 0) > 0)
                        <span class="badge rounded-pill {{ $isEditedQuick ? 'bg-white text-dark' : 'bg-light text-secondary border' }} px-1.5 py-0" style="font-size: 0.65rem;">{{ $stats['edited_count'] }}</span>
                    @endif
                </a>
                <a href="{{ $quickTax === 'ht' ? request()->fullUrlWithQuery(['tax_mode' => null, 'page' => null]) : request()->fullUrlWithQuery(['tax_mode' => 'ht', 'page' => null]) }}"
                   class="orders-quick-chip is-ht {{ $quickTax === 'ht' ? 'active' : '' }}">
                    <span class="status-dot tax-dot-ht"></span><span>HT</span>
                </a>
                <a href="{{ $quickTax === 'ttc' ? request()->fullUrlWithQuery(['tax_mode' => null, 'page' => null]) : request()->fullUrlWithQuery(['tax_mode' => 'ttc', 'page' => null]) }}"
                   class="orders-quick-chip is-ttc {{ $quickTax === 'ttc' ? 'active' : '' }}">
                    <span class="status-dot tax-dot-ttc"></span><span>TTC</span>
                </a>
                @php
                    $quickInvReq = strtolower((string) request('invoice_request_status', ''));
                    $quickNeedsInv = request()->boolean('needs_invoice') || in_array($quickInvReq, ['all', 'client_pending', 'en_attente', 'created', 'sent'], true);
                @endphp
                <a href="{{ $quickInvReq === 'client_pending' ? request()->fullUrlWithQuery(['needs_invoice' => null, 'invoice_request_status' => null, 'page' => null]) : request()->fullUrlWithQuery(['needs_invoice' => 1, 'invoice_request_status' => 'client_pending', 'page' => null]) }}"
                   class="orders-quick-chip {{ $quickInvReq === 'client_pending' ? 'active' : '' }}"
                   title="Commandes où le client n'a pas encore reçu sa facture">
                    <i class="fas fa-file-invoice text-danger"></i><span>Client : À envoyer</span>
                </a>
                <a href="{{ $quickNeedsInv && $quickInvReq !== 'client_pending' ? request()->fullUrlWithQuery(['needs_invoice' => null, 'invoice_request_status' => null, 'page' => null]) : request()->fullUrlWithQuery(['needs_invoice' => 1, 'invoice_request_status' => null, 'page' => null]) }}"
                   class="orders-quick-chip {{ $quickNeedsInv && $quickInvReq !== 'client_pending' ? 'active' : '' }}">
                    <i class="fas fa-file-invoice"></i><span>Besoin d'une facture</span>
                </a>
                @if($quickNeedsInv)
                    <a href="{{ $quickInvReq === 'en_attente' ? request()->fullUrlWithQuery(['needs_invoice' => 1, 'invoice_request_status' => null, 'page' => null]) : request()->fullUrlWithQuery(['needs_invoice' => 1, 'invoice_request_status' => 'en_attente', 'page' => null]) }}"
                       class="orders-quick-chip {{ $quickInvReq === 'en_attente' ? 'active' : '' }}">
                        <i class="fas fa-clock text-warning"></i><span>À créer</span>
                    </a>
                    <a href="{{ $quickInvReq === 'created' ? request()->fullUrlWithQuery(['needs_invoice' => 1, 'invoice_request_status' => null, 'page' => null]) : request()->fullUrlWithQuery(['needs_invoice' => 1, 'invoice_request_status' => 'created', 'page' => null]) }}"
                       class="orders-quick-chip {{ $quickInvReq === 'created' ? 'active' : '' }}">
                        <i class="fas fa-file-circle-check text-primary"></i><span>Créée</span>
                    </a>
                    <a href="{{ $quickInvReq === 'sent' ? request()->fullUrlWithQuery(['needs_invoice' => 1, 'invoice_request_status' => null, 'page' => null]) : request()->fullUrlWithQuery(['needs_invoice' => 1, 'invoice_request_status' => 'sent', 'page' => null]) }}"
                       class="orders-quick-chip {{ $quickInvReq === 'sent' ? 'active' : '' }}">
                        <i class="fas fa-paper-plane text-success"></i><span>Envoyée</span>
                    </a>
                @endif
                <a href="{{ $quickDeliv === 'ozon' ? request()->fullUrlWithQuery(['delivery_type' => null, 'page' => null]) : request()->fullUrlWithQuery(['delivery_type' => 'ozon', 'page' => null]) }}"
                   class="orders-quick-chip {{ $quickDeliv === 'ozon' ? 'active' : '' }}">
                    <i class="fas fa-box-open"></i><span>Ozon</span>
                </a>
                <a href="{{ $quickDeliv === 'our_team' ? request()->fullUrlWithQuery(['delivery_type' => null, 'page' => null]) : request()->fullUrlWithQuery(['delivery_type' => 'our_team', 'page' => null]) }}"
                   class="orders-quick-chip {{ $quickDeliv === 'our_team' ? 'active' : '' }}">
                    <i class="fas fa-people-carry-box"></i><span>Livreur</span>
                </a>
                <a href="{{ $quickDeliv === 'store' ? request()->fullUrlWithQuery(['delivery_type' => null, 'page' => null]) : request()->fullUrlWithQuery(['delivery_type' => 'store', 'page' => null]) }}"
                   class="orders-quick-chip {{ $quickDeliv === 'store' ? 'active' : '' }}">
                    <i class="fas fa-store"></i><span>Store</span>
                </a>
                <a href="{{ $quickDeliv === 'autre' ? request()->fullUrlWithQuery(['delivery_type' => null, 'page' => null]) : request()->fullUrlWithQuery(['delivery_type' => 'autre', 'page' => null]) }}"
                   class="orders-quick-chip {{ $quickDeliv === 'autre' ? 'active' : '' }}">
                    <i class="fas fa-truck-arrow-right"></i><span>Autre</span>
                </a>
            </div>

            <!-- Quick Sort Bar (Toujours visible sur Mobile et Desktop) -->
            @php $quickSort = strtolower((string) request('sort', '')); @endphp
            <div class="orders-quick-chips" aria-label="Options de tri rapide">
                <span class="text-uppercase fw-bold text-muted d-inline-flex align-items-center gap-1 me-1" style="font-size: 0.66rem; letter-spacing: 0.05em; white-space: nowrap;">
                    <i class="fas fa-arrow-down-wide-short"></i> Tri :
                </span>
                <a href="{{ request()->fullUrlWithQuery(['sort' => null, 'page' => null]) }}"
                   class="orders-quick-chip {{ $quickSort === '' ? 'active' : '' }}">
                    <i class="fas fa-clock"></i><span>Plus récentes</span>
                </a>
                <a href="{{ $quickSort === 'total_desc' ? request()->fullUrlWithQuery(['sort' => null, 'page' => null]) : request()->fullUrlWithQuery(['sort' => 'total_desc', 'page' => null]) }}"
                   class="orders-quick-chip {{ $quickSort === 'total_desc' ? 'active' : '' }}">
                    <i class="fas fa-arrow-down-9-1"></i><span>Total ↓</span>
                </a>
                <a href="{{ $quickSort === 'total_asc' ? request()->fullUrlWithQuery(['sort' => null, 'page' => null]) : request()->fullUrlWithQuery(['sort' => 'total_asc', 'page' => null]) }}"
                   class="orders-quick-chip {{ $quickSort === 'total_asc' ? 'active' : '' }}">
                    <i class="fas fa-arrow-up-1-9"></i><span>Total ↑</span>
                </a>
                @if($canViewBenefit)
                    <a href="{{ $quickSort === 'benefit_desc' ? request()->fullUrlWithQuery(['sort' => null, 'page' => null]) : request()->fullUrlWithQuery(['sort' => 'benefit_desc', 'page' => null]) }}"
                       class="orders-quick-chip {{ $quickSort === 'benefit_desc' ? 'active' : '' }}">
                        <i class="fas fa-coins"></i><span>Bénéfice ↓</span>
                    </a>
                    <a href="{{ $quickSort === 'benefit_asc' ? request()->fullUrlWithQuery(['sort' => null, 'page' => null]) : request()->fullUrlWithQuery(['sort' => 'benefit_asc', 'page' => null]) }}"
                       class="orders-quick-chip {{ $quickSort === 'benefit_asc' ? 'active' : '' }}">
                        <i class="fas fa-coins"></i><span>Bénéfice ↑</span>
                    </a>
                @endif
            </div>

            <!-- Row 2 : Filtres Déroulants Structurés (Toujours visibles sur Desktop, repliables sur Mobile) -->
            <div class="collapse d-md-block {{ $hasActiveFilters ? 'show' : '' }}" id="orderFiltersCollapse">
                <div class="row g-3 align-items-end">
                    <!-- Statut de livraison (Multi-sélection) -->
                    @php
                        $statusNames = [
                            'pending' => '⏳ En attente',
                            'en_traitement' => '🔄 En Traitement',
                            'en_demande' => '📋 Sur Commande',
                            'reserved' => '🔖 Réservé',
                            'processing' => '⚙️ En cours',
                            'ready' => '📦 Prête',
                            'shipped' => '🚚 Expédiée',
                            'livraison_incomplete' => '📦 Livraison incomplète',
                            'delivered' => '✅ Livrée',
                            'retour' => '↩️ Retour',
                            'cancelled' => '❌ Annulée'
                        ];
                        $statusMultiBtnLabel = 'Tous les statuts';
                        if (count($selectedStatuses) === 1) {
                            $statusMultiBtnLabel = $statusNames[$selectedStatuses[0]] ?? ucfirst($selectedStatuses[0]);
                        } elseif (count($selectedStatuses) > 1) {
                            $statusMultiBtnLabel = count($selectedStatuses) . ' statuts sélectionnés';
                        }
                    @endphp
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="orders-filter-field">
                            <span class="orders-filter-label">Statut(s)</span>
                            <div id="orderStatusHiddenInputs">
                                @foreach($selectedStatuses as $stVal)
                                    <input type="hidden" name="status[]" value="{{ $stVal }}">
                                @endforeach
                            </div>
                            <div class="dropdown w-100">
                                <button type="button"
                                        id="orderStatusMultiBtn"
                                        class="form-select form-select-sm fw-semibold text-start text-truncate dropdown-toggle {{ !empty($selectedStatuses) ? 'is-filter-active' : '' }}"
                                        data-bs-toggle="dropdown"
                                        data-bs-auto-close="outside"
                                        aria-expanded="false">
                                    {{ $statusMultiBtnLabel }}
                                </button>
                                <div class="dropdown-menu p-2 shadow-lg border rounded-3" style="min-width: 230px; z-index: 1060;" aria-labelledby="orderStatusMultiBtn">
                                    <div class="d-flex justify-content-between align-items-center px-1 pb-1.5 mb-1.5 border-bottom">
                                        <span class="small fw-bold text-muted text-uppercase" style="font-size: 0.68rem;">Sélection multiple</span>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none fw-semibold" id="orderStatusMultiClearBtn" style="font-size: 0.72rem;">
                                            Tout effacer
                                        </button>
                                    </div>
                                    <div class="d-flex flex-column gap-1" style="max-height: 250px; overflow-y: auto;">
                                        @foreach($statusNames as $stKey => $stLabel)
                                            <label class="d-flex align-items-center gap-2 px-2 py-1 rounded-2 cursor-pointer mb-0" style="font-size: 0.8rem; cursor: pointer;" for="multi_st_{{ $stKey }}">
                                                <input type="checkbox"
                                                       id="multi_st_{{ $stKey }}"
                                                       class="form-check-input m-0 js-status-multi-checkbox"
                                                       value="{{ $stKey }}"
                                                       data-label="{{ $stLabel }}"
                                                       {{ in_array($stKey, $selectedStatuses, true) ? 'checked' : '' }}>
                                                <span class="fw-semibold text-dark">{{ $stLabel }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <div class="pt-2 mt-1.5 border-top d-flex gap-1.5">
                                        <button type="button" class="btn btn-sm btn-dark w-100 fw-semibold rounded-pill" id="orderStatusMultiApplyBtn">
                                            <i class="fas fa-check me-1"></i>Appliquer
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Statut de paiement -->
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="orders-filter-field">
                            <span class="orders-filter-label">Paiement</span>
                            <select name="payment_status" class="form-select form-select-sm {{ request()->filled('payment_status') ? 'is-filter-active' : '' }}">
                                <option value="">Tous paiements</option>
                                @php
                                    $paymentStatusNames = [
                                        'pending' => '⏳ En attente',
                                        'partial' => '⏳ Avance',
                                        'paid' => '💳 Payé',
                                        'failed' => '⚠️ Échoué',
                                        'refunded' => '↩️ Remboursé'
                                    ];
                                @endphp
                                @foreach($paymentStatusNames as $pstKey => $pstLabel)
                                    <option value="{{ $pstKey }}" {{ request('payment_status') == $pstKey ? 'selected' : '' }}>{{ $pstLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Régime Fiscal (TTC / HT) -->
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="orders-filter-field">
                            <span class="orders-filter-label">Régime</span>
                            <select name="tax_mode" class="form-select form-select-sm fw-semibold {{ request()->filled('tax_mode') ? 'is-filter-active' : '' }}">
                                <option value="">Tous (TTC / HT)</option>
                                <option value="ttc" {{ strtolower((string) request('tax_mode')) === 'ttc' ? 'selected' : '' }}>TTC</option>
                                <option value="ht" {{ strtolower((string) request('tax_mode')) === 'ht' ? 'selected' : '' }}>HT</option>
                            </select>
                        </div>
                    </div>

                    <!-- Besoin d'une facture / Statut demande -->
                    @php
                        $invReqFilterVal = strtolower((string) request('invoice_request_status', ''));
                        if ($invReqFilterVal === '' && request()->boolean('needs_invoice')) {
                            $invReqFilterVal = 'all';
                        }
                    @endphp
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="orders-filter-field">
                            <span class="orders-filter-label">Besoin d'une facture</span>
                            <select name="invoice_request_status" class="form-select form-select-sm fw-semibold {{ $invReqFilterVal !== '' ? 'is-filter-active' : '' }}">
                                <option value="">Toutes commandes</option>
                                <option value="all" {{ $invReqFilterVal === 'all' ? 'selected' : '' }}>Toutes demandes</option>
                                <option value="client_pending" {{ $invReqFilterVal === 'client_pending' ? 'selected' : '' }}>📩 Client : À envoyer</option>
                                <option value="en_attente" {{ $invReqFilterVal === 'en_attente' ? 'selected' : '' }}>⏳ À créer (En attente)</option>
                                <option value="created" {{ $invReqFilterVal === 'created' ? 'selected' : '' }}>✅ Créée</option>
                                <option value="sent" {{ $invReqFilterVal === 'sent' ? 'selected' : '' }}>📨 Envoyée</option>
                            </select>
                        </div>
                    </div>

                    <!-- Type de livraison (Store / Livreur / Ozon / Autre) -->
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="orders-filter-field">
                            <span class="orders-filter-label">Livraison</span>
                            <select name="delivery_type" class="form-select form-select-sm fw-semibold {{ request()->filled('delivery_type') ? 'is-filter-active' : '' }}">
                                <option value="">Toutes livraisons</option>
                                <option value="store" {{ strtolower((string) request('delivery_type')) === 'store' ? 'selected' : '' }}>Store</option>
                                <option value="our_team" {{ in_array(strtolower((string) request('delivery_type')), ['our_team', 'livreur'], true) ? 'selected' : '' }}>Livreur</option>
                                <option value="ozon" {{ strtolower((string) request('delivery_type')) === 'ozon' ? 'selected' : '' }}>Ozon</option>
                                <option value="autre" {{ strtolower((string) request('delivery_type')) === 'autre' ? 'selected' : '' }}>Autre</option>
                            </select>
                        </div>
                    </div>

                    <!-- Utilisateur (Confirmée par / Créée par) -->
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="orders-filter-field">
                            <span class="orders-filter-label">{{ $isAllChannel ? 'Utilisateur' : ($isPosChannel ? 'Créée par' : 'Confirmée par') }}</span>
                            <select name="staff_id" class="form-select form-select-sm fw-semibold {{ request()->filled('staff_id') ? 'is-filter-active' : '' }}">
                                <option value="">Tous utilisateurs</option>
                                @if(!$isPosChannel)
                                    <option value="unconfirmed" {{ request('staff_id') === 'unconfirmed' ? 'selected' : '' }}>⏳ Non confirmées</option>
                                @endif
                                @foreach($staffUsers ?? [] as $su)
                                    <option value="{{ $su->id }}" {{ (string) request('staff_id') === (string) $su->id ? 'selected' : '' }}>
                                        {{ $su->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Magasin / Dépôt source -->
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="orders-filter-field">
                            <span class="orders-filter-label">Dépôt</span>
                            <select name="store_id" class="form-select form-select-sm {{ request()->filled('store_id') ? 'is-filter-active' : '' }}">
                                <option value="">Tous les dépôts</option>
                                <option value="unassigned" {{ request('store_id') === 'unassigned' ? 'selected' : '' }}>⚠️ Dépôt à affecter</option>
                                @foreach($stores ?? [] as $st)
                                    <option value="{{ $st->id }}" {{ (string) request('store_id') === (string) $st->id ? 'selected' : '' }}>
                                        {{ $st->name }} ({{ $st->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Filtre de Date (Preset) -->
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="orders-filter-field">
                            <span class="orders-filter-label">Période</span>
                            @php
                                $datePresetActive = request()->filled('date_preset') || request()->filled('date_from') || request()->filled('date_to');
                                $dateFromVal = request('date_from', request('date_preset') ? ($stats['date_from'] ?? '') : '');
                                $dateToVal = request('date_to', request('date_preset') ? ($stats['date_to'] ?? '') : '');
                            @endphp
                            <select name="date_preset" id="orderDatePreset" class="form-select form-select-sm {{ $datePresetActive ? 'is-filter-active' : '' }}">
                                <option value="">📅 Toutes les dates</option>
                                <option value="today" {{ request('date_preset') == 'today' ? 'selected' : '' }}>Aujourd'hui</option>
                                <option value="yesterday" {{ request('date_preset') == 'yesterday' ? 'selected' : '' }}>Hier</option>
                                <option value="this_week" {{ request('date_preset') == 'this_week' ? 'selected' : '' }}>Cette semaine</option>
                                <option value="this_month" {{ request('date_preset') == 'this_month' ? 'selected' : '' }}>Ce mois-ci</option>
                                <option value="last_month" {{ request('date_preset') == 'last_month' ? 'selected' : '' }}>Mois dernier</option>
                                <option value="custom" {{ request('date_preset') == 'custom' || (!request('date_preset') && (request('date_from') || request('date_to'))) ? 'selected' : '' }}>Période personnalisée...</option>
                            </select>
                        </div>
                    </div>

                    <!-- Date de début (Du) -->
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="orders-filter-field">
                            <span class="orders-filter-label">Du</span>
                            <input type="date" name="date_from" id="orderDateFrom" class="form-control form-control-sm {{ !empty($dateFromVal) ? 'is-filter-active' : '' }}"
                                   value="{{ $dateFromVal }}"
                                   title="Date de début">
                        </div>
                    </div>

                    <!-- Date de fin (Au) -->
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="orders-filter-field">
                            <span class="orders-filter-label">Au</span>
                            <input type="date" name="date_to" id="orderDateTo" class="form-control form-control-sm {{ !empty($dateToVal) ? 'is-filter-active' : '' }}"
                                   value="{{ $dateToVal }}"
                                   title="Date de fin">
                        </div>
                    </div>

                    <!-- Tri (Total / Bénéfice) -->
                    @php $curSort = strtolower((string) request('sort', '')); @endphp
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="orders-filter-field">
                            <span class="orders-filter-label">Trier par</span>
                            <select name="sort" class="form-select form-select-sm fw-semibold {{ $curSort !== '' ? 'is-filter-active' : '' }}" onchange="this.form.submit()">
                                <option value="">Plus récentes</option>
                                <option value="total_desc" {{ $curSort === 'total_desc' ? 'selected' : '' }}>Total ↓ (décroissant)</option>
                                <option value="total_asc" {{ $curSort === 'total_asc' ? 'selected' : '' }}>Total ↑ (croissant)</option>
                                @if($canViewBenefit)
                                    <option value="benefit_desc" {{ $curSort === 'benefit_desc' ? 'selected' : '' }}>Bénéfice ↓ (décroissant)</option>
                                    <option value="benefit_asc" {{ $curSort === 'benefit_asc' ? 'selected' : '' }}>Bénéfice ↑ (croissant)</option>
                                @endif
                            </select>
                        </div>
                    </div>

                    <!-- Boutons Filtrer / Réinitialiser -->
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="orders-filter-field">
                            <span class="orders-filter-label" aria-hidden="true">&nbsp;</span>
                            <div class="orders-filter-actions">
                                <button type="submit" class="btn-brand-primary btn-sm flex-grow-1 justify-content-center" title="Appliquer les filtres">
                                    <i class="fas fa-filter me-1"></i> <span>Appliquer</span>
                                </button>
                                <a href="{{ route($indexRoute) }}" class="btn-brand-light btn-sm flex-shrink-0" title="Réinitialiser les filtres">
                                    <i class="fas fa-redo"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Bouton Exporter sur Mobile (d-md-none) -->
                    <div class="col-12 d-md-none mt-2 pt-2 border-top d-flex gap-2">
                        <a href="{{ route('export.orders.pdf', $exportParams) }}" data-no-spa="true" class="btn btn-sm btn-outline-danger flex-fill justify-content-center">
                            <i class="fas fa-file-pdf me-1"></i> Exporter PDF
                        </a>
                        <a href="{{ route('export.orders', $exportParams) }}" data-no-spa="true" class="btn btn-sm btn-outline-secondary flex-fill justify-content-center">
                            <i class="fas fa-file-csv me-1 text-success"></i> Exporter CSV
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Active Filter Badges with Quick Removal Pills -->
    @if(request('search') || $hasActiveFilters || request()->filled('sort'))
        <div class="d-flex align-items-center gap-2 flex-wrap mb-3 px-1">
            <span class="text-muted small fw-semibold">
                <i class="fas fa-filter text-primary me-1"></i> Filtres appliqués :
            </span>

            @if(request()->filled('sort'))
                @php
                    $sortLabels = [
                        'total_desc' => 'Total ↓',
                        'total_asc' => 'Total ↑',
                        'benefit_desc' => 'Bénéfice ↓',
                        'benefit_asc' => 'Bénéfice ↑',
                    ];
                    $sortKey = strtolower((string) request('sort'));
                @endphp
                <a href="{{ request()->fullUrlWithQuery(['sort' => null, 'page' => null]) }}" class="badge bg-white text-dark border rounded-pill px-2.5 py-1.5 text-decoration-none d-inline-flex align-items-center gap-1 shadow-2xs" title="Supprimer le tri">
                    <i class="fas fa-arrow-down-wide-short text-primary me-0.5"></i> Tri : {{ $sortLabels[$sortKey] ?? $sortKey }} <i class="fas fa-times text-muted ms-0.5"></i>
                </a>
            @endif

            @if(request('search'))
                <a href="{{ request()->fullUrlWithQuery(['search' => null]) }}" class="badge bg-white text-dark border rounded-pill px-2.5 py-1.5 text-decoration-none d-inline-flex align-items-center gap-1 shadow-2xs" title="Supprimer ce filtre">
                    Recherche : "{{ request('search') }}" <i class="fas fa-times text-muted ms-0.5"></i>
                </a>
            @endif
            @if(request('product_search'))
                <a href="{{ request()->fullUrlWithQuery(['product_search' => null]) }}" class="badge bg-white text-dark border rounded-pill px-2.5 py-1.5 text-decoration-none d-inline-flex align-items-center gap-1 shadow-2xs" title="Supprimer ce filtre">
                    Produit : "{{ request('product_search') }}" <i class="fas fa-times text-muted ms-0.5"></i>
                </a>
            @endif

            @if(request()->boolean('edited'))
                <a href="{{ request()->fullUrlWithQuery(['edited' => null]) }}" class="badge bg-white text-dark border rounded-pill px-2.5 py-1.5 text-decoration-none d-inline-flex align-items-center gap-1 shadow-2xs" title="Supprimer ce filtre">
                    <i class="fas fa-pen-to-square me-0.5" style="color: #6d28d9;"></i> Modifiées uniquement <i class="fas fa-times text-muted ms-0.5"></i>
                </a>
            @endif

            @if(!empty($selectedStatuses))
                @php
                    $statusBadgeLabels = [
                        'pending' => 'En attente',
                        'en_traitement' => 'En Traitement',
                        'en_demande' => 'Sur Commande',
                        'reserved' => 'Réservé',
                        'processing' => 'En cours',
                        'ready' => 'Prête',
                        'shipped' => 'Expédiée',
                        'delivered' => 'Livrée',
                        'livraison_incomplete' => 'Livraison incomplète',
                        'retour' => 'Retour',
                        'cancelled' => 'Annulée'
                    ];
                @endphp
                @foreach($selectedStatuses as $stVal)
                    <a href="{{ $toggleStatusUrl($stVal) }}" class="badge bg-white text-dark border rounded-pill px-2.5 py-1.5 text-decoration-none d-inline-flex align-items-center gap-1 shadow-2xs" title="Supprimer ce filtre">
                        Livraison : {{ $statusBadgeLabels[$stVal] ?? $stVal }} <i class="fas fa-times text-muted ms-0.5"></i>
                    </a>
                @endforeach
            @endif

            @if(request('payment_status'))
                @php
                    $payBadgeLabels = [
                        'pending' => 'En attente',
                        'partial' => 'Avance',
                        'paid' => 'Payé',
                        'failed' => 'Échoué',
                        'refunded' => 'Remboursé'
                    ];
                @endphp
                <a href="{{ request()->fullUrlWithQuery(['payment_status' => null]) }}" class="badge bg-white text-dark border rounded-pill px-2.5 py-1.5 text-decoration-none d-inline-flex align-items-center gap-1 shadow-2xs" title="Supprimer ce filtre">
                    Paiement : {{ $payBadgeLabels[request('payment_status')] ?? request('payment_status') }} <i class="fas fa-times text-muted ms-0.5"></i>
                </a>
            @endif

            @if(request('tax_mode'))
                <a href="{{ request()->fullUrlWithQuery(['tax_mode' => null]) }}" class="badge bg-white text-dark border rounded-pill px-2.5 py-1.5 text-decoration-none d-inline-flex align-items-center gap-1 shadow-2xs" title="Supprimer ce filtre">
                    <i class="fas fa-tag {{ strtolower((string) request('tax_mode')) === 'ht' ? 'text-warning' : 'text-primary' }} me-0.5"></i> Régime : {{ strtoupper((string) request('tax_mode')) }} <i class="fas fa-times text-muted ms-0.5"></i>
                </a>
            @endif

            @if(request()->boolean('needs_invoice') || request()->filled('invoice_request_status'))
                @php
                    $invReqBadgeStatus = strtolower((string) request('invoice_request_status', ''));
                    $invReqBadgeLabel = match ($invReqBadgeStatus) {
                        'client_pending' => 'Client : À envoyer',
                        'en_attente' => 'À créer',
                        'created' => 'Créée',
                        'sent' => 'Envoyée',
                        default => 'Toutes demandes',
                    };
                @endphp
                <a href="{{ request()->fullUrlWithQuery(['needs_invoice' => null, 'invoice_request_status' => null]) }}" class="badge bg-white text-dark border rounded-pill px-2.5 py-1.5 text-decoration-none d-inline-flex align-items-center gap-1 shadow-2xs" title="Supprimer ce filtre">
                    <i class="fas fa-file-invoice text-danger me-0.5"></i> Facture : {{ $invReqBadgeLabel }} <i class="fas fa-times text-muted ms-0.5"></i>
                </a>
            @endif

            @if(request('delivery_type'))
                @php
                    $deliveryTypeKey = strtolower((string) request('delivery_type'));
                    $deliveryTypeLabel = \App\Models\Order::DELIVERY_TYPES[$deliveryTypeKey] ?? ucfirst($deliveryTypeKey);
                @endphp
                <a href="{{ request()->fullUrlWithQuery(['delivery_type' => null]) }}" class="badge bg-white text-dark border rounded-pill px-2.5 py-1.5 text-decoration-none d-inline-flex align-items-center gap-1 shadow-2xs" title="Supprimer ce filtre">
                    <i class="fas fa-shipping-fast text-danger me-0.5"></i> Livraison : {{ $deliveryTypeLabel }} <i class="fas fa-times text-muted ms-0.5"></i>
                </a>
            @endif

            @if(request('staff_id'))
                @php
                    $selStaffObj = isset($staffUsers) && is_numeric(request('staff_id'))
                        ? $staffUsers->firstWhere('id', (int) request('staff_id'))
                        : null;
                    $staffFilterLabel = request('staff_id') === 'unconfirmed'
                        ? 'Non confirmées'
                        : ($selStaffObj?->name ?? '#' . request('staff_id'));
                @endphp
                <a href="{{ request()->fullUrlWithQuery(['staff_id' => null]) }}" class="badge bg-white text-dark border rounded-pill px-2.5 py-1.5 text-decoration-none d-inline-flex align-items-center gap-1 shadow-2xs" title="Supprimer ce filtre">
                    <i class="fas fa-user-check text-success me-0.5"></i> {{ $isAllChannel ? 'Utilisateur' : ($isPosChannel ? 'Créée par' : 'Confirmée par') }} : {{ $staffFilterLabel }} <i class="fas fa-times text-muted ms-0.5"></i>
                </a>
            @endif

            @if(request('store_id'))
                @php
                    $selectedStoreObj = isset($stores) && is_numeric(request('store_id'))
                        ? $stores->firstWhere('id', (int) request('store_id'))
                        : null;
                    $storeFilterLabel = request('store_id') === 'unassigned'
                        ? 'À affecter'
                        : ($selectedStoreObj?->name ?? '#' . request('store_id'));
                @endphp
                <a href="{{ request()->fullUrlWithQuery(['store_id' => null]) }}"
                   class="badge {{ $selectedStoreObj ? 'store-badge-themed' : 'bg-white text-dark border' }} rounded-pill px-2.5 py-1.5 text-decoration-none d-inline-flex align-items-center gap-1 shadow-2xs"
                   style="{{ $selectedStoreObj ? $selectedStoreObj->badge_style : '' }}"
                   title="Supprimer ce filtre">
                    <i class="fas fa-warehouse {{ $selectedStoreObj ? '' : 'text-primary' }} me-0.5"></i> Dépôt : {{ $storeFilterLabel }} <i class="fas fa-times {{ $selectedStoreObj ? '' : 'text-muted' }} ms-0.5"></i>
                </a>
            @endif

            @if($hasDateFilter)
                @php
                    $presetLabels = [
                        'today' => "Aujourd'hui",
                        'yesterday' => 'Hier',
                        'this_week' => 'Cette semaine',
                        'this_month' => 'Ce mois-ci',
                        'last_month' => 'Mois dernier',
                        'custom' => 'Personnalisé'
                    ];
                    $presetName = $presetLabels[request('date_preset')] ?? '';
                    $dateRangeFormatted = '';
                    if (!empty($stats['date_from']) && !empty($stats['date_to'])) {
                        if ($stats['date_from'] === $stats['date_to']) {
                            $dateRangeFormatted = \Carbon\Carbon::parse($stats['date_from'])->format('d/m/Y');
                        } else {
                            $dateRangeFormatted = \Carbon\Carbon::parse($stats['date_from'])->format('d/m/Y') . ' → ' . \Carbon\Carbon::parse($stats['date_to'])->format('d/m/Y');
                        }
                    } elseif (!empty($stats['date_from'])) {
                        $dateRangeFormatted = 'Depuis le ' . \Carbon\Carbon::parse($stats['date_from'])->format('d/m/Y');
                    } elseif (!empty($stats['date_to'])) {
                        $dateRangeFormatted = "Jusqu'au " . \Carbon\Carbon::parse($stats['date_to'])->format('d/m/Y');
                    }
                    $dateBadgeTitle = $presetName ? ($presetName . ($dateRangeFormatted ? " ({$dateRangeFormatted})" : '')) : $dateRangeFormatted;
                @endphp
                <a href="{{ request()->fullUrlWithQuery(['date_preset' => null, 'date_from' => null, 'date_to' => null, 'date' => null]) }}" class="badge bg-white text-dark border rounded-pill px-2.5 py-1.5 text-decoration-none d-inline-flex align-items-center gap-1 shadow-2xs" title="Supprimer le filtre de date">
                    <i class="far fa-calendar-alt text-primary me-0.5"></i> Date : {{ $dateBadgeTitle }} <i class="fas fa-times text-muted ms-0.5"></i>
                </a>
            @endif

            <a href="{{ route($indexRoute) }}" class="small text-danger fw-semibold text-decoration-none ms-1">
                Effacer tout
            </a>
        </div>
    @endif

    <!-- Mobile Orders Container (Touch First, d-block d-md-none) -->
    <div class="mobile-orders-container d-block d-md-none">
        <div class="d-flex align-items-center justify-content-between px-1 mb-2">
            <div class="d-flex align-items-center gap-2">
                <span class="fw-bold text-dark" style="font-size: 0.92rem; letter-spacing: -0.01em;">
                    <i class="fas fa-receipt text-danger me-1.5 opacity-75"></i>Commandes récentes
                </span>
                <span class="badge rounded-pill bg-danger-subtle text-danger fw-bold px-2 py-0.5" style="font-size: 0.72rem;">
                    {{ $orders->total() }}
                </span>
            </div>
            @if(request('status') || request('payment_status') || request('tax_mode') || request('delivery_type') || request('staff_id') || request('store_id') || request('edited') || request('search'))
                <a href="{{ route($indexRoute) }}" class="small text-danger fw-semibold text-decoration-none" style="font-size: 0.75rem;">
                    <i class="fas fa-times me-0.5"></i>Effacer filtres
                </a>
            @endif
        </div>

        @forelse($orders as $order)
            @include('orders.partials.mobile-order-card', [
                'order' => $order,
                'showChannelBadge' => $isAllChannel,
                'canViewBenefit' => $canViewBenefit ?? false,
                'orderBenefit' => ($orderBenefits ?? [])[$order->id] ?? null,
                'priorOrderCount' => ($priorOrderCounts ?? [])[$order->id] ?? 0,
                'cancelledOrderCount' => ($cancelledOrderCounts ?? [])[$order->id] ?? 0,
            ])
        @empty
            <div class="text-center py-5 bg-white rounded-4 border p-4 shadow-sm">
                <div class="brand-avatar mx-auto mb-3" style="width: 56px; height: 56px; font-size: 20px;">
                    <i class="fas fa-shopping-bag text-muted"></i>
                </div>
                <h6 class="fw-bold text-dark">Aucune commande trouvée</h6>
                <p class="text-muted small mb-0">Aucun enregistrement ne correspond à vos critères de recherche.</p>
                @if(request('search') || $hasActiveFilters)
                    <a href="{{ route($indexRoute) }}" class="btn-brand-primary btn-sm mt-3">
                        <i class="fas fa-redo me-1"></i> Réinitialiser les filtres
                    </a>
                @endif
            </div>
        @endforelse

        <!-- Mobile Pagination Footer -->
        @if($orders->hasPages())
            <div class="bg-white p-3 rounded-4 border shadow-sm mt-3 mb-4">
                <div class="text-muted small text-center mb-2">
                    Affichage de <span class="fw-semibold text-dark">{{ $orders->firstItem() ?? 0 }}</span> à <span class="fw-semibold text-dark">{{ $orders->lastItem() ?? 0 }}</span> sur <span class="fw-semibold text-dark">{{ $orders->total() }}</span>
                </div>
                <div class="d-flex justify-content-center">
                    {{ $orders->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- Tableau des commandes Desktop (d-none d-md-block) -->
    <div class="brand-table-card orders-table-card d-none d-md-block">
        <div class="table-responsive">
            <table class="brand-table align-middle" style="width: 100%; min-width: 1020px;">
                <thead>
                    <tr>
                        <th style="min-width: 130px; padding-left: 1.25rem;">N° Commande</th>
                        <th style="min-width: 220px;">Client</th>
                        <th style="min-width: 180px;">Articles</th>
                        @php
                            $hdrSort = strtolower((string) request('sort', ''));
                            $nextTotalSort = $hdrSort === 'total_desc' ? 'total_asc' : 'total_desc';
                            $nextBenefitSort = $hdrSort === 'benefit_desc' ? 'benefit_asc' : 'benefit_desc';
                        @endphp
                        <th class="text-end" style="min-width: 145px;">
                            <div class="d-inline-flex align-items-center justify-content-end gap-2">
                                <a href="{{ request()->fullUrlWithQuery(['sort' => $nextTotalSort, 'page' => null]) }}"
                                   class="text-decoration-none {{ in_array($hdrSort, ['total_desc', 'total_asc'], true) ? 'text-primary fw-bold' : 'text-reset' }}"
                                   title="Trier par Total">
                                    Total
                                    <i class="fas {{ $hdrSort === 'total_desc' ? 'fa-sort-down' : ($hdrSort === 'total_asc' ? 'fa-sort-up' : 'fa-sort opacity-50') }} ms-0.5"></i>
                                </a>
                                @if($canViewBenefit)
                                    <span class="text-muted opacity-25">|</span>
                                    <a href="{{ request()->fullUrlWithQuery(['sort' => $nextBenefitSort, 'page' => null]) }}"
                                       class="text-decoration-none {{ in_array($hdrSort, ['benefit_desc', 'benefit_asc'], true) ? 'text-success fw-bold' : 'text-muted' }}"
                                       style="font-size: 0.72rem;"
                                       title="Trier par Bénéfice">
                                        Bén.
                                        <i class="fas {{ $hdrSort === 'benefit_desc' ? 'fa-sort-down' : ($hdrSort === 'benefit_asc' ? 'fa-sort-up' : 'fa-sort opacity-50') }}"></i>
                                    </a>
                                @endif
                            </div>
                        </th>
                        <th class="text-center" style="min-width: 130px;">Livraison</th>
                        <th class="text-center" style="min-width: 130px;">Paiement</th>
                        <th style="min-width: 100px;">Date</th>
                        <th class="text-end" style="min-width: 110px; padding-right: 1.25rem;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                    <tr id="dt-order-row-{{ $order->id }}">
                        <td style="padding-left: 1.25rem;">
                            <div class="d-flex align-items-center gap-1">
                                <a href="{{ $order->isDevisRequest() ? route('devis-requests.show', $order) : route('orders.show', $order) }}" class="fw-bold text-primary text-decoration-none font-monospace">
                                    #{{ $order->order_number }}
                                </a>
                                <button type="button"
                                        class="order-copy-inline-btn"
                                        onclick="copyOrderNumber('{{ $order->order_number }}', this)"
                                        title="Copier le N° de commande">
                                    <i class="far fa-copy"></i>
                                </button>
                                <span id="dt-client-inv-icon-{{ $order->id }}"
                                      class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0 {{ $order->shouldHighlightClientInvoice() ? '' : 'd-none' }}"
                                      style="width: 22px; height: 22px; background: #dc2625; color: #ffffff; font-size: 0.68rem;"
                                      title="Facture client à envoyer (non encore envoyée)">
                                    <i class="fas fa-file-invoice"></i>
                                </span>
                            </div>
                            @if($order->isDevisRequest())
                                <div class="d-flex align-items-center gap-1 flex-wrap mt-1">
                                    <div class="dropdown d-inline-block">
                                        <button type="button"
                                                class="badge {{ $order->isDevisFacture() ? 'bg-success-subtle text-success border-success-subtle' : 'bg-secondary-subtle text-dark border-secondary-subtle' }} border rounded-pill px-2 py-0.5 dropdown-toggle"
                                                style="font-size: 0.66rem; cursor: pointer;"
                                                data-bs-toggle="dropdown"
                                                aria-expanded="false"
                                                title="Basculer entre Devis et Facture">
                                            <i class="fas {{ $order->isDevisFacture() ? 'fa-file-invoice' : 'fa-file-signature' }} me-1"></i>{{ $order->isDevisFacture() ? 'Facture' : 'Devis' }}
                                        </button>
                                        <ul class="dropdown-menu shadow-sm border rounded-3 p-1">
                                            <li>
                                                <button type="button" class="dropdown-item rounded-2 small py-1.5 {{ !$order->isDevisFacture() ? 'active' : '' }}"
                                                        onclick="window.updateOrderDevisDocType({{ $order->id }}, 'devis')">
                                                    <i class="fas fa-file-signature me-1.5"></i> Devis (Proforma)
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item rounded-2 small py-1.5 {{ $order->isDevisFacture() ? 'active' : '' }}"
                                                        onclick="window.updateOrderDevisDocType({{ $order->id }}, 'facture')">
                                                    <i class="fas fa-file-invoice me-1.5"></i> Passer en Facture
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                    <span class="badge {{ $order->stock_deducted ? 'bg-success-subtle text-success border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border-warning-subtle' }} border rounded-pill px-2 py-0.5" style="font-size: 0.66rem;">
                                        <i class="fas {{ $order->stock_deducted ? 'fa-check-circle' : 'fa-shield-halved' }} me-1"></i>{{ $order->stock_deducted ? 'Stock prélevé' : 'Non prélevé' }}
                                    </span>
                                </div>
                            @endif
                            @if($isAllChannel || $order->is_edited)
                                <div class="d-flex align-items-center gap-1 flex-wrap mt-1">
                                    @if($isAllChannel)
                                        @php $rowIsPos = $order->isPosOrder(); @endphp
                                        <span class="order-channel-pill is-compact {{ $rowIsPos ? 'is-pos' : 'is-web' }}">
                                            <i class="fas {{ $rowIsPos ? 'fa-cash-register' : 'fa-globe' }}"></i>
                                            <span>{{ $rowIsPos ? 'POS' : 'Site Web' }}</span>
                                        </span>
                                    @endif
                                    @if($order->is_edited)
                                        <span class="order-edited-pill" title="{{ $order->edited_tooltip }}">
                                            <i class="fas fa-pen-to-square"></i>
                                            <span>Modifiée</span>
                                        </span>
                                    @endif
                                </div>
                            @endif
                            @php $forcedOosItems = $order->forcedOutOfStockItems(); @endphp
                            @if($forcedOosItems->isNotEmpty())
                                <div class="mt-1">
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2 py-0.5"
                                          style="font-size: 0.66rem;"
                                          title="Contient un produit hors stock (forcé en stock) : {{ $forcedOosItems->pluck('display_name')->implode(', ') }}">
                                        <i class="fas fa-triangle-exclamation text-warning me-1"></i>Rupture ({{ $forcedOosItems->count() }})
                                    </span>
                                </div>
                            @endif
                            <div class="d-flex flex-column align-items-start gap-1 mt-1">
                                @if($order->createdByUser)
                                    <span class="order-staff-chip is-creator" title="Commande créée par {{ $order->createdByUser->name }} le {{ $order->created_at->format('d/m/Y à H:i') }}">
                                        <i class="fas fa-user-tie"></i>
                                        <span class="order-staff-chip-name">{{ $order->createdByUser->name }}</span>
                                    </span>
                                @endif
                                @if(!$order->isPosOrder() || ($order->confirmedByUser && (int) $order->confirmed_by !== (int) $order->created_by))
                                    <span class="order-staff-chip is-confirmed {{ $order->confirmedByUser ? '' : 'd-none' }}"
                                          id="dt-confirmed-by-{{ $order->id }}"
                                          title="{{ $order->confirmedByUser ? 'Confirmée par ' . $order->confirmedByUser->name . ($order->confirmed_at ? ' le ' . $order->confirmed_at->format('d/m/Y à H:i') : '') : '' }}">
                                        <i class="fas fa-user-check"></i>
                                        <span class="order-staff-chip-name" id="dt-confirmed-name-{{ $order->id }}">{{ $order->confirmedByUser?->name }}</span>
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="order-table-avatar {{ $order->is_blacklisted ? 'is-blacklisted' : '' }}">
                                    @if($order->is_blacklisted)
                                        <i class="fas fa-ban"></i>
                                    @else
                                        {{ strtoupper(substr($order->customer_name ?: 'C', 0, 1)) }}
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                        <span class="fw-bold {{ $order->is_blacklisted ? 'text-danger' : 'text-dark' }}" style="font-size: 0.92rem; {{ $order->is_blacklisted ? 'color: #dc2626 !important;' : '' }}">{{ $order->customer_name ?: 'Client invité' }}</span>
                                        @php $priorCount = (int) (($priorOrderCounts ?? [])[$order->id] ?? 0); @endphp
                                        @if($priorCount === 1)
                                            <span class="order-repeat-badge is-returning" title="Ce client a 1 commande livrée">
                                                <i class="fas fa-user-check"></i>
                                                <span>Déjà client</span>
                                            </span>
                                        @elseif($priorCount > 1)
                                            <span class="order-repeat-badge is-vip" title="Ce client a {{ $priorCount }} commandes livrées">
                                                <i class="fas fa-crown"></i>
                                                <span>Fidèle · {{ $priorCount }} cmds</span>
                                            </span>
                                        @endif
                                        @php $cancelledCount = (int) (($cancelledOrderCounts ?? [])[$order->id] ?? 0); @endphp
                                        @if($cancelledCount > 0)
                                            <span class="order-repeat-badge is-cancelled-history" title="Ce client a déjà annulé {{ $cancelledCount }} commande(s)">
                                                <i class="fas fa-ban"></i>
                                                <span>Annulé · {{ $cancelledCount }} cmd{{ $cancelledCount > 1 ? 's' : '' }}</span>
                                            </span>
                                        @endif
                                        @if($order->is_blacklisted)
                                            <span class="badge bg-danger text-white border border-danger-subtle fw-bold d-none" style="font-size: 0.68rem; padding: 2px 7px;" title="Client sur liste noire : {{ $order->blacklist_reason ?: 'Sans motif spécifié' }}">
                                                <i class="fas fa-ban me-1"></i>Liste Noire
                                            </span>
                                        @endif
                                        @php $tier = $order->customer_tier; @endphp
                                        <span class="badge {{ $tier['badge_class'] }} d-none" style="font-size: 0.68rem; padding: 2px 6px;" title="{{ $tier['description'] }}">
                                            <i class="fas {{ $tier['icon'] }} me-0.5"></i>{{ $tier['short'] }}
                                        </span>
                                    </div>
                                    <div class="text-muted small d-flex align-items-center gap-2 flex-wrap mt-1">
                                        @if($order->customer_phone)
                                            <a href="tel:{{ $order->customer_phone }}" class="text-dark fw-semibold text-decoration-none" title="Appeler {{ $order->customer_phone }}">
                                                <i class="fas fa-phone-alt text-primary me-1" style="font-size: 10px;"></i>{{ $order->customer_phone }}
                                            </a>
                                        @endif
                                        @if($order->shipping_city)
                                            <span class="text-muted" style="font-size: 0.76rem;">
                                                <i class="fas fa-map-marker-alt text-danger me-1" style="font-size: 10px;"></i>{{ $order->shipping_city }}
                                            </span>
                                        @endif
                                        @if($order->customer_email)
                                            <span class="text-truncate text-muted" style="max-width: 185px; font-size: 0.76rem;" title="{{ $order->customer_email }}">
                                                <i class="far fa-envelope me-1" style="font-size: 10px;"></i>{{ $order->customer_email }}
                                            </span>
                                        @elseif(!$order->customer_phone && !$order->shipping_city)
                                            <span class="fst-italic">Aucun contact</span>
                                        @endif
                                        @if($order->customer_record)
                                            <a href="{{ route('customers.show', $order->customer_record) }}" class="text-primary text-decoration-none" title="Consulter la fiche client et ses statistiques">
                                                <i class="fas fa-arrow-up-right-from-square" style="font-size: 10px;"></i>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            @php
                                $dtUndeliveredItems = strtolower((string) $order->status) === 'livraison_incomplete'
                                    ? $order->items->filter(fn($it) => (int) ($it->delivered_quantity ?? 0) < (int) $it->quantity)
                                    : collect();
                                $dtPreviewItems = $dtUndeliveredItems->isNotEmpty() ? $dtUndeliveredItems : $order->items;
                                $firstItem = $dtPreviewItems->first();
                                $dtFirstDisplayQty = $firstItem
                                    ? ($dtUndeliveredItems->isNotEmpty()
                                        ? max(1, (int) $firstItem->quantity - (int) ($firstItem->delivered_quantity ?? 0))
                                        : (int) $firstItem->quantity)
                                    : 0;
                                $dtPreviewOtherCount = max(0, $dtPreviewItems->count() - 1);
                            @endphp
                            @if($firstItem)
                                <div class="d-flex align-items-center gap-2">
                                    <div class="position-relative flex-shrink-0" style="width: 40px; height: 40px; border-radius: 8px; overflow: hidden; background: #ffffff; border: 1px solid #e2e8f0; padding: 2px; display: flex; align-items: center; justify-content: center;">
                                        <img src="{{ $firstItem->product_image }}" 
                                             alt="{{ $firstItem->clean_product_name }}" 
                                             style="width: 100%; height: 100%; object-fit: contain;" 
                                             onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';"
                                             loading="lazy">
                                        @if($dtPreviewOtherCount > 0)
                                            <span class="position-absolute bottom-0 end-0 badge rounded-pill bg-dark text-white fw-bold" style="font-size: 0.58rem; padding: 1px 4px; transform: translate(15%, 15%); box-shadow: 0 1px 3px rgba(0,0,0,0.2);">
                                                +{{ $dtPreviewOtherCount }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="min-w-0" style="max-width: 150px;">
                                        <div class="text-truncate fw-semibold text-dark small" title="{{ $firstItem->displayName }}">
                                            {{ $firstItem->clean_product_name }}
                                        </div>
                                        <div class="text-muted" style="font-size: 0.70rem;">
                                            @if($firstItem->variant_name)
                                                <span class="badge bg-light text-secondary border px-1 py-0 me-1" style="font-size: 0.65rem;">{{ $firstItem->variant_name }}</span>
                                            @endif
                                            <span>x{{ $dtFirstDisplayQty }}</span>
                                            @php $orderTotalQty = (int) $order->items->sum('quantity'); @endphp
                                            @if($orderTotalQty > 1)
                                                <span class="badge order-multi-items-gold-badge px-1.5 py-0 ms-1" style="font-size: 0.64rem;">{{ $orderTotalQty }} art.</span>
                                            @endif
                                        </div>
                                        @if($firstItem->product?->tags && $firstItem->product->tags->isNotEmpty())
                                            <div class="d-flex align-items-center gap-1 flex-wrap mt-1">
                                                @foreach($firstItem->product->tags as $pTag)
                                                    <span class="product-card-tag-badge" style="{{ $pTag->inline_style }} font-size: 0.54rem !important; padding: 1px 5px !important;">
                                                        @if(!empty($pTag->icon))
                                                            <i class="{{ $pTag->icon }}"></i>
                                                        @endif
                                                        <span>{{ $pTag->name }}</span>
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                        @php
                                            $orderStoreBadges = $order->items->pluck('store')->filter()->unique('id');
                                            $hasUnassignedItem = $order->items->whereNull('store_id')->isNotEmpty();
                                        @endphp
                                        <div class="d-flex align-items-center gap-1 flex-wrap mt-1">
                                            @foreach($orderStoreBadges as $stBadge)
                                                <span class="badge store-badge-themed px-1.5 py-0" style="font-size: 0.64rem; {{ $stBadge->badge_style }}" title="{{ $stBadge->name }}">
                                                    <i class="fas fa-warehouse me-0.5"></i>{{ $stBadge->name }}
                                                </span>
                                            @endforeach
                                            @if($hasUnassignedItem)
                                                <a href="{{ route('orders.show', $order) }}" class="badge bg-warning-subtle text-warning border border-warning-subtle px-1.5 py-0 text-decoration-none" style="font-size: 0.64rem;" title="Cliquer pour affecter un magasin / dépôt">
                                                    <i class="fas fa-store-slash me-0.5"></i>À affecter
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @else
                                <span class="badge bg-light text-secondary px-2.5 py-1 border" style="border-radius: 6px;">0 article</span>
                            @endif
                        </td>
                        <td class="text-end fw-bold text-dark fs-6 font-heading tabular-nums">
                            <div class="orders-strong" id="dt-order-total-{{ $order->id }}">{{ $order->formatted_total }}</div>
                            @php $orderTaxMode = $order->normalized_tax_mode; @endphp
                            <div class="dropdown d-inline-block mt-1">
                                <button type="button"
                                        class="tax-mode-pill tax-mode-{{ $orderTaxMode }} dropdown-toggle"
                                        data-bs-toggle="dropdown"
                                        data-bs-auto-close="true"
                                        data-bs-boundary="viewport"
                                        data-bs-popper-config='{"strategy":"fixed"}'
                                        aria-expanded="false"
                                        id="dt-tax-pill-{{ $order->id }}"
                                        title="Changer le régime TTC / HT">
                                    <span id="dt-tax-label-{{ $order->id }}">{{ $order->tax_mode_label }}</span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-lg border rounded-3 p-1.5 status-dropdown-menu tax-dropdown-menu text-start" aria-labelledby="dt-tax-pill-{{ $order->id }}">
                                    <li class="dropdown-header text-uppercase text-muted fw-bold px-2 py-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">Régime fiscal</li>
                                    <li>
                                        <button type="button" data-tax-mode="ttc" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $orderTaxMode === 'ttc' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'tax_mode', 'ttc')">
                                            <span><span class="status-dot tax-dot-ttc me-1.5"></span> TTC</span>
                                            @if($orderTaxMode === 'ttc') <i class="fas fa-check text-primary small"></i> @endif
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-tax-mode="ht" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $orderTaxMode === 'ht' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'tax_mode', 'ht')">
                                            <span><span class="status-dot tax-dot-ht me-1.5"></span> HT</span>
                                            @if($orderTaxMode === 'ht') <i class="fas fa-check text-warning small"></i> @endif
                                        </button>
                                    </li>
                                </ul>
                            </div>
                            @if($order->needs_invoice)
                                @php
                                    $invReqStatus = $order->invoice_request_status ?: 'en_attente';
                                    $invReqLabel = match ($invReqStatus) {
                                        'created' => 'Créée',
                                        'sent' => 'Envoyée',
                                        default => 'En attente',
                                    };
                                    $invReqIcon = match ($invReqStatus) {
                                        'created' => 'fa-file-circle-check',
                                        'sent' => 'fa-paper-plane',
                                        default => 'fa-clock',
                                    };
                                @endphp
                                <div class="dropdown d-inline-block mt-1">
                                    <button type="button"
                                            class="invreq-pill invreq-{{ $invReqStatus }} dropdown-toggle"
                                            data-bs-toggle="dropdown"
                                            data-bs-auto-close="true"
                                            data-bs-boundary="viewport"
                                            data-bs-popper-config='{"strategy":"fixed"}'
                                            aria-expanded="false"
                                            id="dt-invreq-pill-{{ $order->id }}"
                                            title="Statut de la facture{{ $order->invoice_request_type ? ' (' . ucfirst($order->invoice_request_type) . ')' : '' }}">
                                        <span class="status-dot" id="dt-invreq-icon-{{ $order->id }}"></span>
                                        <span id="dt-invreq-label-{{ $order->id }}">{{ $invReqLabel }}</span>
                                        @if($order->invoice_request_type)
                                            <span class="opacity-75" style="font-size: 0.6rem;">({{ ucfirst($order->invoice_request_type) }})</span>
                                        @endif
                                        <i class="fas fa-chevron-down ms-0.5"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border rounded-3 p-1.5 status-dropdown-menu text-start" aria-labelledby="dt-invreq-pill-{{ $order->id }}">
                                        <li class="dropdown-header text-uppercase text-muted fw-bold px-2 py-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">Statut Facture</li>
                                        <li>
                                            <button type="button" data-invreq-status="en_attente" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $invReqStatus === 'en_attente' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'invoice_request_status', 'en_attente')">
                                                <span><i class="fas fa-clock text-warning me-1.5"></i> En attente</span>
                                                @if($invReqStatus === 'en_attente') <i class="fas fa-check text-warning small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" data-invreq-status="created" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $invReqStatus === 'created' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'invoice_request_status', 'created')">
                                                <span><i class="fas fa-file-circle-check text-primary me-1.5"></i> Créée</span>
                                                @if($invReqStatus === 'created') <i class="fas fa-check text-primary small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" data-invreq-status="sent" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $invReqStatus === 'sent' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'invoice_request_status', 'sent')">
                                                <span><i class="fas fa-paper-plane text-success me-1.5"></i> Envoyée</span>
                                                @if($invReqStatus === 'sent') <i class="fas fa-check text-success small"></i> @endif
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            @endif
                            <div class="mt-1 {{ (float) ($order->remaining_amount ?? 0) > 0 ? '' : 'd-none' }}" id="dt-order-remaining-wrap-{{ $order->id }}">
                                <span class="order-remaining-pill" id="dt-order-remaining-{{ $order->id }}">
                                    Reste : {{ currency($order->remaining_amount ?? 0) }}
                                </span>
                                <div class="text-muted {{ $order->payment_due_date ? '' : 'd-none' }}" style="font-size: 0.64rem;" id="dt-order-due-{{ $order->id }}">
                                    {{ $order->payment_due_date ? 'Éch. ' . $order->payment_due_date->format('d/m/Y') : '' }}
                                </div>
                            </div>
                            @if(!empty($canViewBenefit) && isset($orderBenefits[$order->id]))
                                @php
                                    $ordBenefit = $orderBenefits[$order->id];
                                    $bCancelled = !empty($ordBenefit['is_cancelled']);
                                    $bHasCost = !empty($ordBenefit['has_cost']);
                                    $bProfit = (float) ($ordBenefit['profit'] ?? 0);
                                    $bMargin = (float) ($ordBenefit['margin'] ?? 0);
                                    $bCost = (float) ($ordBenefit['cost'] ?? 0);
                                    $bRev = (float) ($ordBenefit['revenue'] ?? 0);
                                    $bPillClass = $bCancelled || !$bHasCost ? 'is-muted' : ($bProfit >= 0 ? 'is-positive' : 'is-negative');
                                    $bPrefix = $bProfit > 0 ? '+' : '';
                                    $bTitle = $bCancelled
                                        ? 'Commande annulée — Bénéfice non comptabilisé'
                                        : ($bHasCost
                                            ? 'Bénéfice ' . (!empty($ordBenefit['is_fifo']) ? 'FIFO' : 'catalogue') . ' • Coût : ' . currency($bCost) . ' • CA articles : ' . currency($bRev) . (!empty($ordBenefit['has_missing_cost']) ? ' (coût manquant sur certains articles)' : '')
                                            : 'Prix d\'achat non défini pour les articles de cette commande');
                                @endphp
                                <div class="mt-1" id="dt-order-benefit-{{ $order->id }}">
                                    <span class="order-benefit-pill {{ $bPillClass }}" title="{{ $bTitle }}">
                                        @if($bCancelled)
                                            <span>—</span>
                                        @elseif(!$bHasCost)
                                            <span>N/D</span>
                                        @else
                                            <span>{{ $bPrefix }}{{ currency($bProfit) }}</span>
                                            <span class="order-benefit-margin">({{ number_format($bMargin, 1, ',', '') }}%)</span>
                                        @endif
                                    </span>
                                </div>
                            @endif
                        </td>
                        <td class="text-center">
                            @php
                                $stLower = strtolower($order->status);
                                $normalizedStatus = match($stLower) {
                                    'delivered', 'livrée' => 'delivered',
                                    'shipped', 'expédiée' => 'shipped',
                                    'ready', 'prête', 'prete' => 'ready',
                                    'processing', 'en cours' => 'processing',
                                    'en_traitement', 'en traitement' => 'en_traitement',
                                    'en_demande' => 'en_demande',
                                    'reserved', 'réservé' => 'reserved',
                                    'livraison_incomplete', 'livraison incomplète' => 'livraison_incomplete',
                                    'cancelled', 'annulée' => 'cancelled',
                                    'retour' => 'retour',
                                    default => 'pending'
                                };
                                $statusDot = match($normalizedStatus) {
                                    'delivered' => 'green',
                                    'livraison_incomplete' => 'livraison-incomplete',
                                    'shipped' => 'teal',
                                    'ready' => 'lime',
                                    'processing' => 'blue',
                                    'en_traitement' => 'gold',
                                    'en_demande' => 'indigo',
                                    'reserved' => 'purple',
                                    'cancelled' => 'red',
                                    'retour' => 'retour',
                                    default => 'amber'
                                };
                                $statusClass = match($normalizedStatus) {
                                    'delivered' => 'success',
                                    'livraison_incomplete' => 'livraison_incomplete',
                                    'cancelled' => 'danger',
                                    'retour' => 'retour',
                                    'shipped' => 'info',
                                    'ready' => 'lime',
                                    'processing' => 'primary',
                                    'en_traitement' => 'gold',
                                    'en_demande' => 'indigo',
                                    'reserved' => 'purple',
                                    default => 'warning'
                                };
                                $statusText = match($normalizedStatus) {
                                    'delivered' => 'Livrée',
                                    'livraison_incomplete' => 'Livraison incomplète',
                                    'shipped' => 'Expédiée',
                                    'ready' => 'Prête',
                                    'processing' => 'En cours',
                                    'en_traitement' => 'En Traitement',
                                    'en_demande' => 'Sur Commande',
                                    'reserved' => 'Réservé',
                                    'cancelled' => 'Annulée',
                                    'retour' => 'Retour',
                                    default => 'En attente'
                                };
                            @endphp
                            <div class="dropdown d-inline-block">
                                <button type="button" 
                                        class="brand-badge brand-badge-btn {{ $statusClass }} status-pill-{{ $normalizedStatus }} dropdown-toggle" 
                                        data-bs-toggle="dropdown" 
                                        data-bs-auto-close="true"
                                        data-bs-boundary="viewport"
                                        data-bs-popper-config='{"strategy":"fixed"}'
                                        data-current-status="{{ $normalizedStatus }}"
                                        data-en-traitement-reason="{{ $order->en_traitement_reason ?? '' }}"
                                        data-cancellation-reason="{{ $order->cancellation_reason ?? '' }}"
                                        data-retour-reason="{{ $order->retour_reason ?? '' }}"
                                        data-items='{{ json_encode($order->items->map(fn($it) => ["id" => $it->id, "name" => $it->clean_product_name, "variant" => $it->variant_name, "image" => $it->product_image, "quantity" => (int) $it->quantity, "delivered_quantity" => (int) ($it->delivered_quantity ?? 0)])->values(), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}'
                                        aria-expanded="false"
                                        id="dt-status-pill-{{ $order->id }}"
                                        title="Changer le statut de livraison">
                                    <span class="status-dot dot-{{ $statusDot }}" id="dt-status-dot-{{ $order->id }}"></span>
                                    <span id="dt-status-label-{{ $order->id }}">{{ $statusText }}</span>
                                    <i class="fas fa-chevron-down ms-0.5" style="font-size: 0.6rem;"></i>
                                </button>
                                <ul class="dropdown-menu shadow-lg border rounded-3 p-1.5 status-dropdown-menu" aria-labelledby="dt-status-pill-{{ $order->id }}">
                                    <li class="dropdown-header text-uppercase text-muted fw-bold px-2 py-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">Statut de livraison</li>
                                    <li>
                                        <button type="button" data-status="pending" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'pending' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'pending')">
                                            <span><span class="status-dot dot-amber me-1.5"></span> En attente</span>
                                            @if($normalizedStatus === 'pending') <i class="fas fa-check text-amber small"></i> @endif
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-status="en_traitement" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'en_traitement' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'en_traitement')">
                                            <span><span class="status-dot dot-gold me-1.5"></span> En Traitement</span>
                                            @if($normalizedStatus === 'en_traitement') <i class="fas fa-check text-gold small"></i> @endif
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-status="en_demande" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'en_demande' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'en_demande')">
                                            <span><span class="status-dot dot-indigo me-1.5"></span> Sur Commande</span>
                                            @if($normalizedStatus === 'en_demande') <i class="fas fa-check text-indigo small"></i> @endif
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-status="reserved" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'reserved' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'reserved')">
                                            <span><span class="status-dot dot-purple me-1.5"></span> Réservé</span>
                                            @if($normalizedStatus === 'reserved') <i class="fas fa-check text-purple small"></i> @endif
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-status="processing" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'processing' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'processing')">
                                            <span><span class="status-dot dot-blue me-1.5"></span> En cours</span>
                                            @if($normalizedStatus === 'processing') <i class="fas fa-check text-primary small"></i> @endif
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-status="ready" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'ready' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'ready')">
                                            <span><span class="status-dot dot-lime me-1.5"></span> Prête</span>
                                            @if($normalizedStatus === 'ready') <i class="fas fa-check text-lime small"></i> @endif
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-status="shipped" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'shipped' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'shipped')">
                                            <span><span class="status-dot dot-teal me-1.5"></span> Expédiée</span>
                                            @if($normalizedStatus === 'shipped') <i class="fas fa-check text-teal small"></i> @endif
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-status="livraison_incomplete" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'livraison_incomplete' ? 'active' : '' }}" style="color: #047857;" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'livraison_incomplete')">
                                            <span><span class="status-dot dot-livraison-incomplete me-1.5"></span> Livraison incomplète</span>
                                            @if($normalizedStatus === 'livraison_incomplete') <i class="fas fa-check small" style="color: #059669;"></i> @endif
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-status="delivered" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'delivered' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'delivered')">
                                            <span><span class="status-dot dot-green me-1.5"></span> Livrée</span>
                                            @if($normalizedStatus === 'delivered') <i class="fas fa-check text-delivered small"></i> @endif
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-status="retour" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedStatus === 'retour' ? 'active' : '' }}" style="color: #c2410c;" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'retour')">
                                            <span><span class="status-dot dot-retour me-1.5"></span> Retour</span>
                                            @if($normalizedStatus === 'retour') <i class="fas fa-check small" style="color: #ea580c;"></i> @endif
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-status="cancelled" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between text-danger {{ $normalizedStatus === 'cancelled' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'status', 'cancelled')">
                                            <span><span class="status-dot dot-red me-1.5"></span> Annulée</span>
                                            @if($normalizedStatus === 'cancelled') <i class="fas fa-check text-danger small"></i> @endif
                                        </button>
                                    </li>
                                </ul>
                            </div>
                            @php
                                $orderDeliveryType = $order->effective_delivery_type;
                                $orderDeliveryIcon = match ($orderDeliveryType) {
                                    'our_team' => 'fa-people-carry-box',
                                    'ozon' => 'fa-box-open',
                                    'autre' => 'fa-truck-arrow-right',
                                    default => 'fa-store',
                                };
                            @endphp
                            <div class="mt-1">
                                <div class="dropdown d-inline-block">
                                    <button type="button"
                                            class="delivery-type-pill delivery-type-{{ $orderDeliveryType }} dropdown-toggle"
                                            data-bs-toggle="dropdown"
                                            data-bs-auto-close="true"
                                            data-bs-boundary="viewport"
                                            data-bs-popper-config='{"strategy":"fixed"}'
                                            data-shipping-cost="{{ round((float) ($order->shipping_cost ?? 0), 2) }}"
                                            data-suggested-shipping="{{ \App\Services\DeliveryService::getDeliveryCost($order->shipping_city, 40.0) }}"
                                            data-shipping-city="{{ $order->shipping_city ?? '' }}"
                                            aria-expanded="false"
                                            id="dt-delivery-pill-{{ $order->id }}"
                                            title="Changer le type de livraison">
                                        <i class="fas {{ $orderDeliveryIcon }}" id="dt-delivery-icon-{{ $order->id }}"></i>
                                        <span id="dt-delivery-label-{{ $order->id }}">{{ $order->effective_delivery_type_label }}</span>
                                        <i class="fas fa-chevron-down"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border rounded-3 p-1.5 status-dropdown-menu text-start" aria-labelledby="dt-delivery-pill-{{ $order->id }}">
                                        <li class="dropdown-header text-uppercase text-muted fw-bold px-2 py-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">Type de livraison</li>
                                        <li>
                                            <button type="button" data-delivery-type="store" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $orderDeliveryType === 'store' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'delivery_type', 'store')">
                                                <span><span class="status-dot delivery-dot-store me-1.5"></span> Store</span>
                                                @if($orderDeliveryType === 'store') <i class="fas fa-check text-danger small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" data-delivery-type="our_team" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $orderDeliveryType === 'our_team' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'delivery_type', 'our_team')">
                                                <span><span class="status-dot delivery-dot-our_team me-1.5"></span> Livreur</span>
                                                @if($orderDeliveryType === 'our_team') <i class="fas fa-check text-primary small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" data-delivery-type="ozon" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $orderDeliveryType === 'ozon' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'delivery_type', 'ozon')">
                                                <span><span class="status-dot delivery-dot-ozon me-1.5"></span> Ozon</span>
                                                @if($orderDeliveryType === 'ozon') <i class="fas fa-check text-warning small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" data-delivery-type="autre" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $orderDeliveryType === 'autre' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'delivery_type', 'autre')">
                                                <span><span class="status-dot delivery-dot-autre me-1.5"></span> Autre</span>
                                                @if($orderDeliveryType === 'autre') <i class="fas fa-check text-purple small"></i> @endif
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <div class="mt-1 {{ ($normalizedStatus === 'en_traitement' && $order->en_traitement_reason) ? '' : 'd-none' }}" id="dt-en-traitement-reason-wrap-{{ $order->id }}">
                                <span class="badge bg-warning-subtle text-dark border border-warning text-wrap text-start px-2 py-1"
                                      style="font-size: 0.64rem; max-width: 170px; line-height: 1.25;"
                                      id="dt-en-traitement-reason-text-{{ $order->id }}"
                                      title="{{ $order->en_traitement_reason }}">
                                    <i class="fas fa-comment-dots text-warning-emphasis me-1"></i>{{ \Illuminate\Support\Str::limit($order->en_traitement_reason, 55) }}
                                </span>
                            </div>
                            <div class="mt-1 {{ ($normalizedStatus === 'cancelled' && $order->cancellation_reason) ? '' : 'd-none' }}" id="dt-cancel-reason-wrap-{{ $order->id }}">
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle text-wrap text-start px-2 py-1"
                                      style="font-size: 0.64rem; max-width: 170px; line-height: 1.25;"
                                      id="dt-cancel-reason-text-{{ $order->id }}"
                                      title="{{ $order->cancellation_reason }}">
                                    <i class="fas fa-comment-slash me-1"></i>{{ \Illuminate\Support\Str::limit($order->cancellation_reason, 55) }}
                                </span>
                            </div>
                            <div class="mt-1 {{ ($normalizedStatus === 'retour' && $order->retour_reason) ? '' : 'd-none' }}" id="dt-retour-reason-wrap-{{ $order->id }}">
                                <span class="badge text-wrap text-start px-2 py-1"
                                      style="font-size: 0.64rem; max-width: 170px; line-height: 1.25; background: #fff7ed; color: #9a3412; border: 1px solid #fdba74;"
                                      id="dt-retour-reason-text-{{ $order->id }}"
                                      title="{{ $order->retour_reason }}">
                                    <i class="fas fa-rotate-left me-1" style="color: #ea580c;"></i>{{ \Illuminate\Support\Str::limit($order->retour_reason, 55) }}
                                </span>
                            </div>
                            @php
                                $dtTotalQty = (int) $order->items->sum('quantity');
                                $dtDelivQty = (int) $order->items->sum('delivered_quantity');
                                $dtRemQty = max(0, $dtTotalQty - $dtDelivQty);
                                $dtRemainingList = $order->items->filter(fn($it) => (int) ($it->delivered_quantity ?? 0) < (int) $it->quantity)
                                    ->map(fn($it) => $it->clean_product_name . ' (reste ' . ((int) $it->quantity - (int) ($it->delivered_quantity ?? 0)) . ')')
                                    ->implode(', ');
                            @endphp
                            <div class="mt-1 {{ $normalizedStatus === 'livraison_incomplete' ? '' : 'd-none' }}" id="dt-partial-delivery-wrap-{{ $order->id }}">
                                <span class="badge text-wrap text-start px-2 py-1"
                                      style="font-size: 0.64rem; max-width: 185px; line-height: 1.25; background: #ecfdf5; color: #065f46; border: 1px solid #6ee7b7; cursor: pointer;"
                                      id="dt-partial-delivery-text-{{ $order->id }}"
                                      onclick="quickUpdateOrder({{ $order->id }}, 'status', 'livraison_incomplete')"
                                      title="Reste à livrer : {{ $dtRemainingList ?: 'Aucun' }} (Cliquer pour modifier)">
                                    <i class="fas fa-boxes-packing me-1" style="color: #059669;"></i>Livrés : {{ $dtDelivQty }}/{{ $dtTotalQty }} · Reste : {{ $dtRemQty }}
                                </span>
                            </div>
                            @php
                                $canEditDtOrder = auth()->user()?->can('manage_orders') || auth()->user()?->can('edit_orders');
                            @endphp
                            @if($order->ozon_tracking_number)
                                <div class="mt-1 d-flex align-items-center justify-content-center gap-1 flex-wrap">
                                    <span class="badge text-white fw-semibold px-2 py-0.5"
                                          style="font-size: 0.62rem; background: {{ $order->ozon_status_color ?: '#17171F' }};"
                                          title="Colis OzonExpress : {{ $order->ozon_tracking_number }}">
                                        <i class="fas fa-box-open me-1"></i>{{ $order->ozon_status_label ?: $order->ozon_tracking_number }}
                                    </span>
                                    @if($canEditDtOrder)
                                        <button type="button"
                                                class="btn btn-sm btn-light border rounded-pill px-1.5 py-0"
                                                style="font-size: 0.62rem;"
                                                onclick="syncListOrderOzon({{ $order->id }}, this)"
                                                title="Actualiser statut OzonExpress ({{ $order->ozon_tracking_number }})">
                                            <i class="fas fa-rotate"></i>
                                        </button>
                                    @endif
                                </div>
                            @elseif($orderDeliveryType === 'ozon' && $canEditDtOrder && strtolower((string) $order->status) !== 'cancelled')
                                <div class="mt-1">
                                    <a href="{{ route('orders.show', $order) }}?ozon=create"
                                       class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle text-decoration-none px-2 py-0.5"
                                       style="font-size: 0.62rem;"
                                       title="Créer un colis sur OzonExpress">
                                        <i class="fas fa-plus me-0.5"></i>Créer colis Ozon
                                    </a>
                                </div>
                            @endif
                        </td>
                        <td class="text-center">
                            @php
                                $payStatus = strtolower($order->payment_status);
                                $isPaid = in_array($payStatus, ['paid', 'payé']);
                                $pClass = match($payStatus) {
                                    'paid', 'payé' => 'paid',
                                    'partial', 'partiel' => 'partial',
                                    'failed', 'échoué' => 'failed',
                                    'refunded', 'remboursé' => 'refunded',
                                    default => 'pending'
                                };
                                $pText = match($payStatus) {
                                    'paid', 'payé' => 'Payé',
                                    'partial', 'partiel' => 'Avance',
                                    'failed', 'échoué' => 'Échoué',
                                    'refunded', 'remboursé' => 'Remboursé',
                                    default => 'En attente'
                                };
                                $pIcon = match($payStatus) {
                                    'paid', 'payé' => 'fa-check-circle',
                                    'partial', 'partiel' => 'fa-circle-half-stroke',
                                    'failed', 'échoué' => 'fa-exclamation-circle',
                                    'refunded', 'remboursé' => 'fa-undo',
                                    default => 'fa-clock'
                                };
                                $dtPayMethodLabel = $order->payment_method ? match(strtolower((string) $order->payment_method)) {
                                    'cod', 'cash_on_delivery' => 'COD',
                                    'cash' => 'Espèces',
                                    'card' => 'Carte',
                                    'virement', 'bank_transfer' => 'Virement',
                                    'cheque', 'chèque' => 'Chèque',
                                    'credit' => 'Crédit',
                                    'other' => 'Autre',
                                    default => ucfirst(str_replace('_', ' ', (string) $order->payment_method)),
                                } : null;
                            @endphp
                            @php
                                $normalizedPayStatus = match($payStatus) {
                                    'paid', 'payé' => 'paid',
                                    'partial', 'partiel' => 'partial',
                                    'failed', 'échoué' => 'failed',
                                    'refunded', 'remboursé' => 'refunded',
                                    default => 'pending'
                                };
                            @endphp
                            <div class="dropdown d-inline-block">
                                <button type="button"
                                        class="brand-badge brand-badge-btn pay-badge-{{ $pClass }} py-1 px-2.5 dropdown-toggle"
                                        data-bs-toggle="dropdown"
                                        data-bs-auto-close="true"
                                        data-bs-boundary="viewport"
                                        data-bs-popper-config='{"strategy":"fixed"}'
                                        data-total="{{ round((float) $order->total, 2) }}"
                                        data-paid-amount="{{ round((float) ($order->paid_amount ?? 0), 2) }}"
                                        data-due-date="{{ $order->payment_due_date?->format('Y-m-d') ?? '' }}"
                                        aria-expanded="false"
                                        id="dt-pay-pill-{{ $order->id }}"
                                        title="Changer le statut de paiement">
                                    <i class="fas {{ $pIcon }}" id="dt-pay-icon-{{ $order->id }}"></i>
                                    <span id="dt-pay-label-{{ $order->id }}">{{ $pText }}</span>
                                    <i class="fas fa-chevron-down ms-0.5" style="font-size: 0.55rem;"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-lg border rounded-3 p-1.5 status-dropdown-menu text-start" aria-labelledby="dt-pay-pill-{{ $order->id }}">
                                    <li class="dropdown-header text-uppercase text-muted fw-bold px-2 py-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">Statut de paiement</li>
                                    <li>
                                        <button type="button" data-payment-status="pending" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedPayStatus === 'pending' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'payment_status', 'pending')">
                                            <span><span class="status-dot dot-amber me-1.5"></span> En attente</span>
                                            @if($normalizedPayStatus === 'pending') <i class="fas fa-check text-warning small"></i> @endif
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-payment-status="partial" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedPayStatus === 'partial' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'payment_status', 'partial')">
                                            <span><span class="status-dot dot-blue me-1.5"></span> Avance</span>
                                            @if($normalizedPayStatus === 'partial') <i class="fas fa-check text-primary small"></i> @endif
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-payment-status="paid" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedPayStatus === 'paid' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'payment_status', 'paid')">
                                            <span><span class="status-dot dot-green me-1.5"></span> Payé</span>
                                            @if($normalizedPayStatus === 'paid') <i class="fas fa-check text-success small"></i> @endif
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-payment-status="failed" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedPayStatus === 'failed' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'payment_status', 'failed')">
                                            <span><span class="status-dot dot-red me-1.5"></span> Échoué</span>
                                            @if($normalizedPayStatus === 'failed') <i class="fas fa-check text-danger small"></i> @endif
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-payment-status="refunded" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedPayStatus === 'refunded' ? 'active' : '' }}" onclick="quickUpdateOrder({{ $order->id }}, 'payment_status', 'refunded')">
                                            <span><span class="status-dot dot-gray me-1.5"></span> Remboursé</span>
                                            @if($normalizedPayStatus === 'refunded') <i class="fas fa-check text-secondary small"></i> @endif
                                        </button>
                                    </li>
                                </ul>
                            </div>
                            @if($dtPayMethodLabel)
                                <div class="text-muted mt-1" style="font-size: 0.68rem;">
                                    <i class="fas fa-wallet opacity-75 me-0.5"></i>{{ $dtPayMethodLabel }}
                                </div>
                            @endif
                        </td>
                        <td class="tabular-nums">
                            <div class="text-dark fw-semibold small">{{ $order->created_at->format('d/m/Y') }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $order->created_at->format('H:i') }}</div>
                        </td>
                        <td class="text-end" style="padding-right: 1.25rem;">
                            <div class="action-buttons-group justify-content-end">
                                <a href="{{ route('orders.show', $order) }}" class="action-btn action-btn-view" title="Détails de la commande">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('orders.edit', $order) }}" class="action-btn action-btn-edit" title="Modifier la commande">
                                    <i class="fas fa-pencil-alt"></i>
                                </a>
                                @if($order->invoice)
                                    <a href="{{ route('invoices.show', $order->invoice) }}" class="action-btn action-btn-success" title="Voir la facture">
                                        <i class="fas fa-file-invoice"></i>
                                    </a>
                                @endif
                                @if(in_array($order->status, ['pending', 'cancelled']))
                                    <form method="POST" 
                                          action="{{ route('orders.destroy', $order->id) }}" 
                                          class="m-0 p-0 d-inline"
                                          data-confirm-delete="true"
                                          data-item-type="order"
                                          data-item-name="Commande #{{ $order->order_number }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="action-btn action-btn-delete" title="Supprimer la commande">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8">
                            <div class="text-center py-5">
                                <div class="brand-avatar mx-auto mb-3" style="width: 64px; height: 64px; font-size: 24px;">
                                    <i class="fas fa-shopping-bag text-muted"></i>
                                </div>
                                <h5 class="fw-bold text-dark">Aucune commande trouvée</h5>
                                <p class="text-muted">Aucun enregistrement ne correspond à vos critères de recherche.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($orders->hasPages())
        <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center">
            <span class="text-muted small">
                Affichage de {{ $orders->firstItem() ?? 0 }} à {{ $orders->lastItem() ?? 0 }} sur {{ $orders->total() }} commandes
            </span>
            <div>
                {{ $orders->links() }}
            </div>
        </div>
        @endif
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const filterControls = document.querySelectorAll('#orderFiltersCollapse select, #orderFiltersCollapse input[type="date"], .orders-toolbar-top input[name="search"], .orders-toolbar-top input[name="product_search"]');
    filterControls.forEach(el => {
        el.addEventListener('change', () => {
            el.classList.toggle('is-filter-active', String(el.value || '').trim() !== '');
        });
        el.addEventListener('input', () => {
            el.classList.toggle('is-filter-active', String(el.value || '').trim() !== '');
        });
    });
});

window.promptTtcInvoiceType = async function(defaultCompany = '', defaultIce = '') {
    if (typeof Swal === 'undefined') {
        const ans = window.prompt('Facture pour Client (client) ou Wina interne (wina) ?', 'client');
        if (!ans) return null;
        return { invoice_request_type: ans.toLowerCase().trim() === 'wina' ? 'wina' : 'client', customer_company: defaultCompany, ice: defaultIce };
    }
    const res = await Swal.fire({
        title: '',
        width: 460,
        padding: '1.5rem',
        customClass: {
            popup: 'rounded-4 border-0 shadow-lg',
            htmlContainer: 'm-0 p-0',
            actions: 'd-flex gap-3 w-100 mt-4 px-0',
            confirmButton: 'btn btn-primary rounded-pill px-4 py-2 fw-bold flex-fill m-0',
            cancelButton: 'btn btn-light border rounded-pill px-4 py-2 fw-semibold text-secondary flex-fill m-0',
        },
        buttonsStyling: false,
        html: `
            <div class="text-start">
                <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                    <div style="width: 40px; height: 40px; border-radius: 10px; background: #eff6ff; color: #1d4ed8; display: flex; align-items: center; justify-content: center; border: 1px solid #bfdbfe; flex-shrink: 0;">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-dark" style="font-size: 1.02rem;">Passage en TTC · Type de facture</div>
                        <div class="text-muted small">Pour qui la facture doit-elle être créée ?</div>
                    </div>
                </div>
                <div class="d-flex flex-column gap-2 mb-3">
                    <label class="d-flex align-items-start gap-2 p-3 rounded-3 border bg-light" style="cursor: pointer;" for="ttcTypeClient">
                        <input type="radio" name="swalTtcInvType" id="ttcTypeClient" value="client" class="form-check-input mt-1" checked>
                        <div>
                            <div class="fw-bold text-dark small"><i class="fas fa-user-tie text-danger me-1"></i>Client (À envoyer au client)</div>
                            <div class="text-muted" style="font-size: 0.74rem;">La commande reste mise en avant jusqu'à l'envoi de la facture au client.</div>
                        </div>
                    </label>
                    <label class="d-flex align-items-start gap-2 p-3 rounded-3 border bg-light" style="cursor: pointer;" for="ttcTypeWina">
                        <input type="radio" name="swalTtcInvType" id="ttcTypeWina" value="wina" class="form-check-input mt-1">
                        <div>
                            <div class="fw-bold text-dark small"><i class="fas fa-building text-primary me-1"></i>Wina (Usage interne uniquement)</div>
                            <div class="text-muted" style="font-size: 0.74rem;">Facture interne Wina, sans envoi requis au client.</div>
                        </div>
                    </label>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Société (optionnel)</label>
                        <input type="text" id="swalTtcCompany" class="form-control form-control-sm" value="${String(defaultCompany || '').replace(/"/g, '&quot;')}" placeholder="Nom société">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">ICE (optionnel)</label>
                        <input type="text" id="swalTtcIce" class="form-control form-control-sm font-monospace" value="${String(defaultIce || '').replace(/"/g, '&quot;')}" placeholder="N° ICE">
                    </div>
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-check me-1"></i> Passer en TTC',
        cancelButtonText: 'Annuler',
        preConfirm: () => {
            const type = document.querySelector('input[name="swalTtcInvType"]:checked')?.value || 'client';
            const company = document.getElementById('swalTtcCompany')?.value?.trim() || '';
            const ice = document.getElementById('swalTtcIce')?.value?.trim() || '';
            return { invoice_request_type: type, customer_company: company, ice: ice };
        }
    });
    return res.isConfirmed ? res.value : null;
};

window.syncListOrderOzon = async function(orderId, btnEl) {
    const origHtml = btnEl ? btnEl.innerHTML : '';
    if (btnEl) {
        btnEl.disabled = true;
        btnEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    }
    try {
        const res = await fetch(`/orders/${orderId}/ozon/sync-tracking`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            }
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'Erreur synchronisation OzonExpress.');
        }
        window.location.reload();
    } catch (err) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', title: 'Erreur OzonExpress', text: err.message, confirmButtonColor: '#dc2626' });
        } else {
            alert(err.message);
        }
        if (btnEl) {
            btnEl.disabled = false;
            btnEl.innerHTML = origHtml;
        }
    }
};
</script>
@endpush
@endsection

@push('scripts')
<script>
    function copyOrderNumber(orderNum, btn) {
        if (!orderNum) return;
        const textToCopy = orderNum.toString().trim();
        
        const showSuccess = function() {
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check text-success"></i>';
            setTimeout(function() {
                btn.innerHTML = originalHtml;
            }, 1500);
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(textToCopy).then(showSuccess).catch(function() {
                fallbackCopy(textToCopy, showSuccess);
            });
        } else {
            fallbackCopy(textToCopy, showSuccess);
        }
    }

    function fallbackCopy(text, callback) {
        const temp = document.createElement('textarea');
        temp.value = text;
        temp.style.position = 'fixed';
        temp.style.left = '-9999px';
        document.body.appendChild(temp);
        temp.focus();
        temp.select();
        try {
            document.execCommand('copy');
            if (callback) callback();
        } catch (e) {
            console.error('Copy failed:', e);
        }
        document.body.removeChild(temp);
    }

    /**
     * Helper to immediately close any dropdown for an order
     */
    function closeOrderDropdowns(orderId) {
        const toggles = [
            document.getElementById(`dt-status-pill-${orderId}`),
            document.getElementById(`dt-pay-pill-${orderId}`),
            document.getElementById(`dt-tax-pill-${orderId}`),
            document.getElementById(`dt-delivery-pill-${orderId}`),
            document.getElementById(`mob-status-pill-${orderId}`),
            document.getElementById(`mob-pay-pill-${orderId}`),
            document.getElementById(`mob-tax-pill-${orderId}`),
            document.getElementById(`mob-delivery-pill-${orderId}`)
        ].filter(Boolean);

        toggles.forEach(btn => {
            if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                const inst = bootstrap.Dropdown.getInstance(btn);
                if (inst) inst.hide();
            }
            btn.classList.remove('show');
            btn.setAttribute('aria-expanded', 'false');
            const parent = btn.closest('.dropdown');
            if (parent) {
                parent.querySelectorAll('.dropdown-menu.show').forEach(m => m.classList.remove('show'));
            }
        });

        // Close any other open status dropdown menu immediately
        document.querySelectorAll('.status-dropdown-menu.show').forEach(m => {
            m.classList.remove('show');
            const toggle = m.closest('.dropdown')?.querySelector('[data-bs-toggle="dropdown"]');
            if (toggle) {
                toggle.classList.remove('show');
                toggle.setAttribute('aria-expanded', 'false');
                if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                    const inst = bootstrap.Dropdown.getInstance(toggle);
                    if (inst) inst.hide();
                }
            }
        });
    }

    /**
     * Quick In-Place Status & Payment Status Updater
     */
    async function promptDeliveryShippingPrice(deliveryType, currentShipping, suggestedShipping, cityName) {
        const labels = { our_team: 'Livreur', ozon: 'Ozon', autre: 'Autre', store: 'Store' };
        const typeLabel = labels[deliveryType] || deliveryType;
        const defaultPrice = currentShipping > 0 ? currentShipping : (suggestedShipping > 0 ? suggestedShipping : 40);
        const presets = Array.from(new Set([0, 20, 30, 40, suggestedShipping].filter(v => !Number.isNaN(v) && v >= 0))).sort((a, b) => a - b);

        if (typeof Swal === 'undefined') {
            const raw = window.prompt(`Prix de livraison (${typeLabel}) en DH :`, String(defaultPrice));
            if (raw === null) return null;
            const parsed = parseFloat(String(raw).replace(',', '.'));
            return Number.isNaN(parsed) || parsed < 0 ? null : parsed;
        }

        const presetHtml = presets.map(p =>
            `<button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5 py-1 fw-semibold swal-ship-preset" data-price="${p}" style="font-size:0.78rem;">${p} DH</button>`
        ).join('');

        const cityHint = cityName ? `<div class="text-muted small mb-2"><i class="fas fa-map-marker-alt text-danger me-1"></i>Ville : <strong>${cityName}</strong></div>` : '';

        const result = await Swal.fire({
            title: `Frais de livraison — ${typeLabel}`,
            html: `
                ${cityHint}
                <div class="input-group input-group-lg mb-2.5">
                    <input type="number" id="swal-shipping-cost-input" class="form-control fw-bold text-center" step="0.01" min="0" value="${defaultPrice}" placeholder="0.00">
                    <span class="input-group-text fw-bold bg-light">DH</span>
                </div>
                <div class="d-flex flex-wrap justify-content-center gap-1.5 mt-2">${presetHtml}</div>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-check me-1"></i> Enregistrer',
            cancelButtonText: 'Annuler',
            confirmButtonColor: '#dc2626',
            focusConfirm: false,
            didOpen: () => {
                const inp = document.getElementById('swal-shipping-cost-input');
                if (inp) {
                    inp.focus();
                    inp.select();
                    inp.addEventListener('keydown', (e) => {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            Swal.clickConfirm();
                        }
                    });
                }
                document.querySelectorAll('.swal-ship-preset').forEach(btn => {
                    btn.addEventListener('click', () => {
                        if (inp) {
                            inp.value = btn.dataset.price;
                            inp.focus();
                        }
                    });
                });
            },
            preConfirm: () => {
                const inp = document.getElementById('swal-shipping-cost-input');
                const val = parseFloat(String(inp ? inp.value : '').replace(',', '.'));
                if (Number.isNaN(val) || val < 0) {
                    Swal.showValidationMessage('Veuillez saisir un prix de livraison valide (≥ 0 DH).');
                    return false;
                }
                return Math.round(val * 100) / 100;
            }
        });

        return result.isConfirmed ? result.value : null;
    }

    window.ORDER_CANCELLATION_PRESETS = @json(\App\Models\Order::CANCELLATION_REASONS);
    window.ORDER_EN_TRAITEMENT_PRESETS = @json(\App\Models\Order::EN_TRAITEMENT_REASONS);
    window.ORDER_RETOUR_PRESETS = @json(\App\Models\Order::RETOUR_REASONS);

    async function promptPartialDeliveryItems(items = []) {
        if (!Array.isArray(items) || items.length === 0) {
            if (typeof Swal !== 'undefined') {
                await Swal.fire({
                    icon: 'warning',
                    title: 'Aucun produit',
                    text: 'Cette commande ne contient aucun produit à sélectionner.',
                    confirmButtonColor: '#4f46e5'
                });
            } else {
                alert('Cette commande ne contient aucun produit.');
            }
            return null;
        }

        const esc = (s) => String(s || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        const fallbackImg = @json(asset('images/camera/cat_cameras.jpg'));
        const rowsHtml = items.map(it => {
            const qty = Math.max(1, parseInt(it.quantity, 10) || 1);
            const deliv = Math.min(qty, Math.max(0, parseInt(it.delivered_quantity, 10) || 0));
            const isChecked = deliv > 0;
            const imgUrl = esc(it.image || fallbackImg);
            return `
                <div class="d-flex align-items-center justify-content-between partial-deliv-row"
                     data-item-id="${it.id}"
                     data-max-qty="${qty}"
                     style="gap:12px; padding:12px 14px; border-radius:12px; border:1px solid ${isChecked ? '#6ee7b7' : '#e2e8f0'} !important; background:${isChecked ? '#ecfdf5' : '#ffffff'}; transition: background-color 0.15s ease, border-color 0.15s ease;">
                    <label class="d-flex align-items-center mb-0 text-start flex-grow-1" style="gap:12px; cursor:pointer; min-width:0;">
                        <input type="checkbox" class="form-check-input m-0 flex-shrink-0 js-partial-item-check" ${isChecked ? 'checked' : ''} style="width:18px; height:18px; cursor:pointer; accent-color:#059669;">
                        <div style="width:48px; height:48px; border-radius:10px; overflow:hidden; background:#ffffff; border:1px solid #e2e8f0; flex-shrink:0; padding:4px; display:flex; align-items:center; justify-content:center;">
                            <img src="${imgUrl}" alt="${esc(it.name)}" style="width:100%; height:100%; object-fit:contain;" onerror="this.onerror=null; this.src='${esc(fallbackImg)}';">
                        </div>
                        <span class="min-w-0 flex-grow-1">
                            <span class="d-block fw-semibold text-dark" style="font-size:0.84rem; line-height:1.35; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">${esc(it.name)}</span>
                            <span class="d-flex align-items-center flex-wrap mt-1.5" style="gap:6px;">
                                ${it.variant ? `<span class="badge bg-white text-secondary border px-2 py-0.5" style="font-size:0.66rem;">${esc(it.variant)}</span>` : ''}
                                <span class="badge bg-light text-secondary border px-2 py-0.5" style="font-size:0.67rem;">Commandé : <strong class="text-dark">${qty}</strong></span>
                            </span>
                        </span>
                    </label>
                    <div class="d-flex align-items-center flex-shrink-0" style="gap:6px; padding-left:6px;">
                        <span class="text-muted d-none d-sm-inline" style="font-size:0.73rem; font-weight:600;">Livré</span>
                        <input type="number" class="form-control form-control-sm text-center fw-bold js-partial-item-qty" min="0" max="${qty}" value="${isChecked ? deliv : 0}" style="width:54px; height:34px; border-radius:9px; border-color:${isChecked ? '#6ee7b7' : '#cbd5e1'}; background:#ffffff;" ${isChecked ? '' : 'disabled'}>
                        <span class="text-muted fw-semibold" style="font-size:0.76rem; min-width:24px;">/ ${qty}</span>
                    </div>
                </div>
            `;
        }).join('');

        const res = await Swal.fire({
            title: '<div class="d-flex align-items-center justify-content-center fs-5 fw-bold text-dark" style="gap:10px;"><span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:36px; height:36px; background:#ecfdf5; color:#059669; border:1px solid #a7f3d0;"><i class="fas fa-boxes-packing" style="font-size:0.9rem;"></i></span><span>Produits livrés</span></div>',
            width: '620px',
            padding: '1.5rem 1.5rem 1.35rem',
            html: `
                <div class="text-muted" style="font-size:0.83rem; margin-bottom:14px;">Sélectionnez les produits déjà livrés et ajustez la quantité si besoin :</div>
                <div class="d-flex align-items-center justify-content-between" style="gap:10px; margin-bottom:10px; padding:0 2px;">
                    <span class="text-uppercase fw-bold text-muted" style="font-size:0.68rem; letter-spacing:0.05em;">${items.length} produit${items.length > 1 ? 's' : ''} dans la commande</span>
                    <div class="d-flex align-items-center" style="gap:8px;">
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" id="swal-partial-check-all" style="font-size:0.75rem; color:#059669;">Tout cocher</button>
                        <span class="text-muted" style="font-size:0.7rem;">·</span>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold text-secondary" id="swal-partial-uncheck-all" style="font-size:0.75rem;">Tout décocher</button>
                    </div>
                </div>
                <div class="d-flex flex-column text-start" style="gap:10px; max-height:340px; overflow-y:auto; padding-right:2px;">${rowsHtml}</div>
                <div class="d-flex align-items-center justify-content-between small fw-semibold" style="margin-top:14px; padding:10px 14px; border-radius:12px; background:#ecfdf5; color:#065f46; border:1px solid #6ee7b7;" id="swal-partial-summary">
                    <span><i class="fas fa-check-circle me-1.5" style="color:#059669;"></i>Livrés : <strong id="swal-partial-deliv-sum">0</strong></span>
                    <span><i class="fas fa-clock me-1.5 text-warning"></i>Reste à livrer : <strong id="swal-partial-rem-sum">0</strong></span>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-check me-1"></i> Enregistrer',
            cancelButtonText: 'Annuler',
            confirmButtonColor: '#059669',
            focusConfirm: false,
            didOpen: () => {
                const htmlBox = Swal.getHtmlContainer();
                if (htmlBox) {
                    htmlBox.style.margin = '10px 0 0 0';
                    htmlBox.style.padding = '0';
                }
                const actionsBox = Swal.getActions();
                if (actionsBox) {
                    actionsBox.style.marginTop = '18px';
                    actionsBox.style.gap = '10px';
                }
                const confirmBtn = Swal.getConfirmButton();
                if (confirmBtn) {
                    confirmBtn.style.setProperty('background', '#059669', 'important');
                    confirmBtn.style.setProperty('border-color', '#047857', 'important');
                    confirmBtn.style.setProperty('border-radius', '10px', 'important');
                    confirmBtn.style.setProperty('padding', '10px 22px', 'important');
                    confirmBtn.style.setProperty('box-shadow', '0 4px 12px rgba(5, 150, 105, 0.25)', 'important');
                }
                const cancelBtn = Swal.getCancelButton();
                if (cancelBtn) {
                    cancelBtn.style.setProperty('border-radius', '10px', 'important');
                    cancelBtn.style.setProperty('padding', '10px 20px', 'important');
                }
                const styleRow = (row, checked) => {
                    row.style.background = checked ? '#ecfdf5' : '#ffffff';
                    row.style.setProperty('border-color', checked ? '#6ee7b7' : '#e2e8f0', 'important');
                    const inp = row.querySelector('.js-partial-item-qty');
                    if (inp) inp.style.borderColor = checked ? '#6ee7b7' : '#cbd5e1';
                };
                const updateSummary = () => {
                    let delivSum = 0;
                    let totalSum = 0;
                    document.querySelectorAll('.partial-deliv-row').forEach(row => {
                        const maxQ = parseInt(row.dataset.maxQty, 10) || 1;
                        const chk = row.querySelector('.js-partial-item-check');
                        const inp = row.querySelector('.js-partial-item-qty');
                        totalSum += maxQ;
                        if (chk && chk.checked) {
                            const v = Math.min(maxQ, Math.max(0, parseInt(inp?.value, 10) || 0));
                            delivSum += v;
                        }
                    });
                    const dEl = document.getElementById('swal-partial-deliv-sum');
                    const rEl = document.getElementById('swal-partial-rem-sum');
                    if (dEl) dEl.textContent = `${delivSum} / ${totalSum}`;
                    if (rEl) rEl.textContent = `${Math.max(0, totalSum - delivSum)}`;
                };

                document.querySelectorAll('.partial-deliv-row').forEach(row => {
                    const maxQ = parseInt(row.dataset.maxQty, 10) || 1;
                    const chk = row.querySelector('.js-partial-item-check');
                    const inp = row.querySelector('.js-partial-item-qty');
                    if (chk && inp) {
                        chk.addEventListener('change', () => {
                            if (chk.checked) {
                                inp.disabled = false;
                                if ((parseInt(inp.value, 10) || 0) <= 0) {
                                    inp.value = maxQ;
                                }
                            } else {
                                inp.value = 0;
                                inp.disabled = true;
                            }
                            styleRow(row, chk.checked);
                            updateSummary();
                        });
                        inp.addEventListener('input', () => {
                            let v = parseInt(inp.value, 10);
                            if (isNaN(v) || v < 0) v = 0;
                            if (v > maxQ) v = maxQ;
                            inp.value = v;
                            chk.checked = v > 0;
                            inp.disabled = v === 0;
                            styleRow(row, chk.checked);
                            updateSummary();
                        });
                    }
                });
                document.getElementById('swal-partial-check-all')?.addEventListener('click', () => {
                    document.querySelectorAll('.partial-deliv-row').forEach(row => {
                        const maxQ = parseInt(row.dataset.maxQty, 10) || 1;
                        const chk = row.querySelector('.js-partial-item-check');
                        const inp = row.querySelector('.js-partial-item-qty');
                        if (chk && inp) {
                            chk.checked = true;
                            inp.disabled = false;
                            inp.value = maxQ;
                            styleRow(row, true);
                        }
                    });
                    updateSummary();
                });
                document.getElementById('swal-partial-uncheck-all')?.addEventListener('click', () => {
                    document.querySelectorAll('.partial-deliv-row').forEach(row => {
                        const chk = row.querySelector('.js-partial-item-check');
                        const inp = row.querySelector('.js-partial-item-qty');
                        if (chk && inp) {
                            chk.checked = false;
                            inp.value = 0;
                            inp.disabled = true;
                            styleRow(row, false);
                        }
                    });
                    updateSummary();
                });
                updateSummary();
            },
            preConfirm: () => {
                const map = {};
                let hasAny = false;
                document.querySelectorAll('.partial-deliv-row').forEach(row => {
                    const id = row.dataset.itemId;
                    const maxQ = parseInt(row.dataset.maxQty, 10) || 1;
                    const chk = row.querySelector('.js-partial-item-check');
                    const inp = row.querySelector('.js-partial-item-qty');
                    const qty = (chk && chk.checked) ? Math.min(maxQ, Math.max(0, parseInt(inp?.value, 10) || 0)) : 0;
                    map[id] = qty;
                    if (qty > 0) hasAny = true;
                });
                if (!hasAny) {
                    Swal.showValidationMessage('Veuillez sélectionner au moins un produit livré.');
                    return false;
                }
                return map;
            }
        });

        return res.isConfirmed ? res.value : null;
    }

    async function promptRetourReason(existingReason = '') {
        if (typeof Swal === 'undefined') {
            while (true) {
                const raw = window.prompt("Raison du retour (obligatoire) :", existingReason || '');
                if (raw === null) return null;
                const clean = String(raw).trim();
                if (clean !== '') return clean;
                alert("La raison du retour est obligatoire.");
            }
        }

        const chipsHtml = (window.ORDER_RETOUR_PRESETS || []).map(r => {
            const safe = String(r).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            return `<button type="button" class="btn btn-sm rounded-pill px-2.5 py-1 fw-semibold swal-retour-preset" data-reason="${safe}" style="font-size:0.74rem; color:#c2410c; border:1px solid #fb923c; background:#fff7ed;">${safe}</button>`;
        }).join('');

        const res = await Swal.fire({
            title: "Raison du retour (obligatoire)",
            html: `
                <div class="text-muted small mb-2.5">Indiquez pourquoi cette commande passe en statut Retour :</div>
                <div class="d-flex flex-wrap justify-content-center gap-1.5 mb-3">${chipsHtml}</div>
                <textarea id="swal-retour-reason-input" class="form-control text-start" rows="3" maxlength="1000" placeholder="Saisissez la raison du retour..."></textarea>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-rotate-left me-1"></i> Confirmer le retour',
            cancelButtonText: 'Retour',
            confirmButtonColor: '#ea580c',
            focusConfirm: false,
            didOpen: () => {
                const inp = document.getElementById('swal-retour-reason-input');
                if (inp) {
                    inp.value = existingReason || '';
                    inp.focus();
                }
                document.querySelectorAll('.swal-retour-preset').forEach(btn => {
                    btn.addEventListener('click', () => {
                        if (inp) {
                            inp.value = btn.dataset.reason || '';
                            inp.focus();
                        }
                    });
                });
            },
            preConfirm: () => {
                const inp = document.getElementById('swal-retour-reason-input');
                const val = String(inp ? inp.value : '').trim();
                if (!val) {
                    Swal.showValidationMessage("Veuillez indiquer la raison du retour.");
                    return false;
                }
                return val;
            }
        });

        return res.isConfirmed ? res.value : null;
    }

    async function promptEnTraitementReason(existingReason = '') {
        if (typeof Swal === 'undefined') {
            while (true) {
                const raw = window.prompt("Raison de mise en traitement (obligatoire) :", existingReason || '');
                if (raw === null) return null;
                const clean = String(raw).trim();
                if (clean !== '') return clean;
                alert("La raison de mise en traitement est obligatoire.");
            }
        }

        const chipsHtml = (window.ORDER_EN_TRAITEMENT_PRESETS || []).map(r => {
            const safe = String(r).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            return `<button type="button" class="btn btn-sm btn-outline-warning text-dark border-warning rounded-pill px-2.5 py-1 fw-semibold swal-traitement-preset" data-reason="${safe}" style="font-size:0.74rem;">${safe}</button>`;
        }).join('');

        const res = await Swal.fire({
            title: "Raison de mise en traitement (obligatoire)",
            html: `
                <div class="text-muted small mb-2.5">Indiquez pourquoi cette commande passe en traitement :</div>
                <div class="d-flex flex-wrap justify-content-center gap-1.5 mb-3">${chipsHtml}</div>
                <textarea id="swal-traitement-reason-input" class="form-control text-start" rows="3" maxlength="1000" placeholder="Saisissez la raison de mise en traitement..."></textarea>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-spinner me-1"></i> Confirmer la mise en traitement',
            cancelButtonText: 'Retour',
            confirmButtonColor: '#d97706',
            focusConfirm: false,
            didOpen: () => {
                const inp = document.getElementById('swal-traitement-reason-input');
                if (inp) {
                    inp.value = existingReason || '';
                    inp.focus();
                }
                document.querySelectorAll('.swal-traitement-preset').forEach(btn => {
                    btn.addEventListener('click', () => {
                        if (inp) {
                            inp.value = btn.dataset.reason || '';
                            inp.focus();
                        }
                    });
                });
            },
            preConfirm: () => {
                const inp = document.getElementById('swal-traitement-reason-input');
                const val = String(inp ? inp.value : '').trim();
                if (!val) {
                    Swal.showValidationMessage("Veuillez indiquer la raison de mise en traitement.");
                    return false;
                }
                return val;
            }
        });

        return res.isConfirmed ? res.value : null;
    }

    async function promptCancellationReason(existingReason = '') {
        if (typeof Swal === 'undefined') {
            while (true) {
                const raw = window.prompt("Raison d'annulation (obligatoire) :", existingReason || '');
                if (raw === null) return null;
                const clean = String(raw).trim();
                if (clean !== '') return clean;
                alert("La raison d'annulation est obligatoire.");
            }
        }

        const chipsHtml = (window.ORDER_CANCELLATION_PRESETS || []).map(r => {
            const safe = String(r).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            return `<button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1 fw-semibold swal-cancel-preset" data-reason="${safe}" style="font-size:0.74rem;">${safe}</button>`;
        }).join('');

        const res = await Swal.fire({
            title: "Raison d'annulation (obligatoire)",
            html: `
                <div class="text-muted small mb-2.5">Indiquez pourquoi cette commande est annulée :</div>
                <div class="d-flex flex-wrap justify-content-center gap-1.5 mb-3">${chipsHtml}</div>
                <textarea id="swal-cancel-reason-input" class="form-control text-start" rows="3" maxlength="1000" placeholder="Saisissez la raison d'annulation..."></textarea>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-times-circle me-1"></i> Confirmer l\'annulation',
            cancelButtonText: 'Retour',
            confirmButtonColor: '#dc2626',
            focusConfirm: false,
            didOpen: () => {
                const inp = document.getElementById('swal-cancel-reason-input');
                if (inp) {
                    inp.value = existingReason || '';
                    inp.focus();
                }
                document.querySelectorAll('.swal-cancel-preset').forEach(btn => {
                    btn.addEventListener('click', () => {
                        if (inp) {
                            inp.value = btn.dataset.reason || '';
                            inp.focus();
                        }
                    });
                });
            },
            preConfirm: () => {
                const inp = document.getElementById('swal-cancel-reason-input');
                const val = String(inp ? inp.value : '').trim();
                if (!val) {
                    Swal.showValidationMessage("Veuillez indiquer la raison d'annulation.");
                    return false;
                }
                return val;
            }
        });

        return res.isConfirmed ? res.value : null;
    }

    async function promptPartialPaymentDetails(orderTotal, currentPaid = 0, currentDueDate = '') {
        const total = Math.max(0, Math.round((parseFloat(orderTotal) || 0) * 100) / 100);
        const existingPaid = Math.min(total, Math.max(0, Math.round((parseFloat(currentPaid) || 0) * 100) / 100));
        const defaultPaid = existingPaid > 0 && existingPaid < total
            ? existingPaid
            : Math.round((total * 0.5) * 100) / 100;

        if (typeof Swal === 'undefined') {
            const raw = window.prompt(`Montant déjà payé en DH (Total : ${total.toFixed(2)} DH) :`, String(defaultPaid));
            if (raw === null) return null;
            const parsed = parseFloat(String(raw).replace(',', '.'));
            if (Number.isNaN(parsed) || parsed < 0 || parsed > total) return null;
            return { paid_amount: Math.round(parsed * 100) / 100, payment_due_date: currentDueDate || '' };
        }

        const pctButtons = [25, 50, 75].map(pct => {
            const amt = Math.round((total * (pct / 100)) * 100) / 100;
            return `<button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1 fw-semibold swal-partial-pct" data-amount="${amt}" style="font-size:0.75rem;">${pct}% (${amt.toFixed(2)} DH)</button>`;
        }).join('');

        const res = await Swal.fire({
            title: 'Avance',
            html: `
                <div class="text-muted small mb-2">Total commande : <strong class="text-dark">${total.toFixed(2)} DH</strong></div>
                <div class="mb-2 text-start">
                    <label class="form-label small fw-semibold mb-1">Montant payé (DH)</label>
                    <div class="input-group">
                        <input type="number" id="swal-partial-paid-input" class="form-control fw-bold" step="0.01" min="0" max="${total}" value="${defaultPaid.toFixed(2)}">
                        <span class="input-group-text fw-bold bg-light">DH</span>
                    </div>
                </div>
                <div class="d-flex flex-wrap justify-content-center gap-1.5 mb-2.5">${pctButtons}</div>
                <div class="small fw-semibold mb-3 text-danger" id="swal-partial-remaining-preview">
                    Reste à payer : ${Math.max(0, total - defaultPaid).toFixed(2)} DH
                </div>
                <div class="text-start">
                    <label class="form-label small fw-semibold mb-1">Date d'échéance (optionnel)</label>
                    <input type="date" id="swal-partial-due-input" class="form-control form-control-sm" value="${currentDueDate || ''}">
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-check me-1"></i> Enregistrer',
            cancelButtonText: 'Annuler',
            confirmButtonColor: '#2563eb',
            focusConfirm: false,
            didOpen: () => {
                const inp = document.getElementById('swal-partial-paid-input');
                const remEl = document.getElementById('swal-partial-remaining-preview');
                const updateRem = () => {
                    const v = parseFloat(String(inp?.value || '0').replace(',', '.')) || 0;
                    const rem = Math.max(0, total - v);
                    if (remEl) remEl.textContent = `Reste à payer : ${rem.toFixed(2)} DH`;
                };
                if (inp) {
                    inp.focus();
                    inp.select();
                    inp.addEventListener('input', updateRem);
                }
                document.querySelectorAll('.swal-partial-pct').forEach(btn => {
                    btn.addEventListener('click', () => {
                        if (inp) {
                            inp.value = btn.dataset.amount || '0';
                            updateRem();
                            inp.focus();
                        }
                    });
                });
            },
            preConfirm: () => {
                const inp = document.getElementById('swal-partial-paid-input');
                const dueInp = document.getElementById('swal-partial-due-input');
                const val = parseFloat(String(inp ? inp.value : '').replace(',', '.'));
                if (Number.isNaN(val) || val < 0 || val > total) {
                    Swal.showValidationMessage(`Veuillez saisir un montant entre 0 et ${total.toFixed(2)} DH.`);
                    return false;
                }
                if (total > 0 && val >= total) {
                    Swal.showValidationMessage("Pour un paiement total, choisissez plutôt « Payé ».");
                    return false;
                }
                return {
                    paid_amount: Math.round(val * 100) / 100,
                    payment_due_date: dueInp ? dueInp.value : ''
                };
            }
        });

        return res.isConfirmed ? res.value : null;
    }

    /**
     * Quick Update Order Status, Payment Status, Tax Mode or Delivery Type via AJAX
     */
    async function quickUpdateOrder(orderId, field, value) {
        if (!orderId || !field || !value) return;

        // Auto close dropdown immediately on click
        closeOrderDropdowns(orderId);

        let shippingCostPayload = undefined;
        let cancellationReasonPayload = undefined;
        let enTraitementReasonPayload = undefined;
        let retourReasonPayload = undefined;
        let deliveredQuantitiesPayload = undefined;
        let partialPaidPayload = undefined;
        let partialDueDatePayload = undefined;
        let invoiceRequestTypePayload = undefined;
        let companyNamePayload = undefined;
        let icePayload = undefined;

        if (field === 'tax_mode' && value === 'ttc') {
            const sourceTaxPill = document.getElementById(`dt-tax-pill-${orderId}`) || document.getElementById(`mob-tax-pill-${orderId}`);
            const isCurrentlyHt = !sourceTaxPill || sourceTaxPill.classList.contains('tax-mode-ht');
            if (isCurrentlyHt) {
                const chosenTtc = await promptTtcInvoiceType();
                if (chosenTtc === null) {
                    return;
                }
                invoiceRequestTypePayload = chosenTtc.invoice_request_type;
                if (chosenTtc.customer_company) companyNamePayload = chosenTtc.customer_company;
                if (chosenTtc.ice) icePayload = chosenTtc.ice;
            }
        }
        if (field === 'status' && value === 'cancelled') {
            const sourceStatusPill = document.getElementById(`dt-status-pill-${orderId}`) || document.getElementById(`mob-status-pill-${orderId}`);
            const existingReason = sourceStatusPill?.dataset.cancellationReason || '';
            const chosenReason = await promptCancellationReason(existingReason);
            if (chosenReason === null) {
                return;
            }
            cancellationReasonPayload = chosenReason;
        } else if (field === 'status' && value === 'en_traitement') {
            const sourceStatusPill = document.getElementById(`dt-status-pill-${orderId}`) || document.getElementById(`mob-status-pill-${orderId}`);
            const existingReason = sourceStatusPill?.dataset.enTraitementReason || '';
            const chosenReason = await promptEnTraitementReason(existingReason);
            if (chosenReason === null) {
                return;
            }
            enTraitementReasonPayload = chosenReason;
        } else if (field === 'status' && value === 'retour') {
            const sourceStatusPill = document.getElementById(`dt-status-pill-${orderId}`) || document.getElementById(`mob-status-pill-${orderId}`);
            const existingReason = sourceStatusPill?.dataset.retourReason || '';
            const chosenReason = await promptRetourReason(existingReason);
            if (chosenReason === null) {
                return;
            }
            retourReasonPayload = chosenReason;
        } else if (field === 'status' && value === 'livraison_incomplete') {
            const sourceStatusPill = document.getElementById(`dt-status-pill-${orderId}`) || document.getElementById(`mob-status-pill-${orderId}`);
            let orderItems = [];
            try {
                orderItems = JSON.parse(sourceStatusPill?.dataset.items || '[]');
            } catch (e) {
                orderItems = [];
            }
            const chosenMap = await promptPartialDeliveryItems(orderItems);
            if (chosenMap === null) {
                return;
            }
            deliveredQuantitiesPayload = chosenMap;
        } else if (field === 'payment_status' && value === 'partial') {
            const sourcePayPill = document.getElementById(`dt-pay-pill-${orderId}`) || document.getElementById(`mob-pay-pill-${orderId}`);
            const total = parseFloat(sourcePayPill?.dataset.total ?? '0') || 0;
            const curPaid = parseFloat(sourcePayPill?.dataset.paidAmount ?? '0') || 0;
            const curDue = sourcePayPill?.dataset.dueDate || '';
            const chosenPartial = await promptPartialPaymentDetails(total, curPaid, curDue);
            if (chosenPartial === null) {
                return;
            }
            partialPaidPayload = chosenPartial.paid_amount;
            partialDueDatePayload = chosenPartial.payment_due_date;
        } else if (field === 'delivery_type') {
            if (value === 'store') {
                shippingCostPayload = 0;
            } else {
                const sourcePill = document.getElementById(`dt-delivery-pill-${orderId}`) || document.getElementById(`mob-delivery-pill-${orderId}`);
                const curShip = parseFloat(sourcePill?.dataset.shippingCost ?? '0') || 0;
                const sugShip = parseFloat(sourcePill?.dataset.suggestedShipping ?? '40') || 40;
                const cityName = sourcePill?.dataset.shippingCity || '';
                const chosenPrice = await promptDeliveryShippingPrice(value, curShip, sugShip, cityName);
                if (chosenPrice === null) {
                    return;
                }
                shippingCostPayload = chosenPrice;
            }
        }

        // Visual loading indicator on triggering pill (using pointerEvents instead of disabled)
        const dtPillId = field === 'status'
            ? `dt-status-pill-${orderId}`
            : (field === 'tax_mode' ? `dt-tax-pill-${orderId}` : (field === 'invoice_request_status' ? `dt-invreq-pill-${orderId}` : (field === 'delivery_type' ? `dt-delivery-pill-${orderId}` : `dt-pay-pill-${orderId}`)));
        const mobPillId = field === 'status'
            ? `mob-status-pill-${orderId}`
            : (field === 'tax_mode' ? `mob-tax-pill-${orderId}` : (field === 'invoice_request_status' ? `mob-invreq-pill-${orderId}` : (field === 'delivery_type' ? `mob-delivery-pill-${orderId}` : `mob-pay-pill-${orderId}`)));
        const dtPill = document.getElementById(dtPillId);
        const mobPill = document.getElementById(mobPillId);
        
        if (dtPill) {
            dtPill.style.opacity = '0.6';
            dtPill.style.pointerEvents = 'none';
        }
        if (mobPill) {
            mobPill.style.opacity = '0.6';
            mobPill.style.pointerEvents = 'none';
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            const urlParams = new URLSearchParams(window.location.search);
            const bodyPayload = {
                [field]: value,
                channel: '{{ $channel ?? 'website' }}',
                filter_edited: urlParams.get('edited') || '',
                filter_tax_mode: urlParams.get('tax_mode') || '',
                filter_needs_invoice: urlParams.get('needs_invoice') || '',
                filter_invoice_request_status: urlParams.get('invoice_request_status') || '',
                filter_delivery_type: urlParams.get('delivery_type') || '',
                filter_staff_id: urlParams.get('staff_id') || '',
                date_from: urlParams.get('date_from') || '{{ $stats['date_from'] ?? '' }}',
                date_to: urlParams.get('date_to') || '{{ $stats['date_to'] ?? '' }}',
                date_preset: urlParams.get('date_preset') || ''
            };
            if (shippingCostPayload !== undefined) {
                bodyPayload.shipping_cost = shippingCostPayload;
            }
            if (cancellationReasonPayload !== undefined) {
                bodyPayload.cancellation_reason = cancellationReasonPayload;
            }
            if (enTraitementReasonPayload !== undefined) {
                bodyPayload.en_traitement_reason = enTraitementReasonPayload;
            }
            if (retourReasonPayload !== undefined) {
                bodyPayload.retour_reason = retourReasonPayload;
            }
            if (deliveredQuantitiesPayload !== undefined) {
                bodyPayload.delivered_quantities = deliveredQuantitiesPayload;
            }
            if (invoiceRequestTypePayload !== undefined) {
                bodyPayload.invoice_request_type = invoiceRequestTypePayload;
            }
            if (companyNamePayload !== undefined) {
                bodyPayload.customer_company = companyNamePayload;
            }
            if (icePayload !== undefined) {
                bodyPayload.ice = icePayload;
            }
            if (partialPaidPayload !== undefined) {
                bodyPayload.paid_amount = partialPaidPayload;
                bodyPayload.payment_due_date = partialDueDatePayload || null;
            }

            fetch(`/orders/${orderId}/quick-status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(bodyPayload)
            })
        .then(response => {
            if (!response.ok) {
                return response.json().then(err => { throw err; });
            }
            return response.json();
        })
        .then(data => {
            if (data.success && data.order) {
                // Update Order row and mobile card UI
                updateOrderUI(orderId, data.order);

                // Update KPI metrics counters live
                if (data.stats) {
                    updateKPIStats(data.stats);
                }

                // Modern Toast Notification
                if (typeof Swal !== 'undefined') {
                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2000,
                        timerProgressBar: true,
                        didOpen: (toast) => {
                            toast.addEventListener('mouseenter', Swal.stopTimer);
                            toast.addEventListener('mouseleave', Swal.resumeTimer);
                        }
                    });
                    Toast.fire({
                        icon: 'success',
                        title: data.message || 'Mise à jour effectuée avec succès'
                    });
                }
            } else {
                throw new Error(data.message || 'Erreur lors de la mise à jour');
            }
        })
        .catch(error => {
            console.error('Quick update error:', error);
            const msg = error.message || (error.errors ? Object.values(error.errors).flat().join('<br>') : 'Impossible de modifier le statut');
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    html: msg,
                    confirmButtonColor: '#dc2626'
                });
            } else {
                alert(msg);
            }
        })
        .finally(() => {
            if (dtPill) {
                dtPill.style.opacity = '1';
                dtPill.style.pointerEvents = '';
            }
            if (mobPill) {
                mobPill.style.opacity = '1';
                mobPill.style.pointerEvents = '';
            }
        });
    }

    /**
     * Dynamically update badges, icons, labels, and dropdown states for both desktop and mobile
     */
    function updateOrderUI(orderId, order) {
        // --- Delivery Status ---
        const st = (order.status || '').toLowerCase();
        const stMap = {
            'pending': { label: 'En attente', dot: 'amber', badgeClass: 'warning status-pill-pending', textClass: 'text-amber', mobBg: '#c06700', mobColor: '#ffffff', mobBorder: '#000000' },
            'en_traitement': { label: 'En Traitement', dot: 'gold', badgeClass: 'gold status-pill-en_traitement', textClass: 'text-gold', mobBg: '#ffc708', mobColor: '#000000', mobBorder: '#000000' },
            'en_demande': { label: 'Sur Commande', dot: 'indigo', badgeClass: 'indigo status-pill-en_demande', textClass: 'text-indigo', mobBg: '#c61aff', mobColor: '#ffffff', mobBorder: '#000000' },
            'reserved': { label: 'Réservé', dot: 'purple', badgeClass: 'purple status-pill-reserved', textClass: 'text-purple', mobBg: '#7c3aed', mobColor: '#ffffff', mobBorder: '#000000' },
            'processing': { label: 'En cours', dot: 'blue', badgeClass: 'primary status-pill-processing', textClass: 'text-primary', mobBg: '#2563eb', mobColor: '#ffffff', mobBorder: '#000000' },
            'ready': { label: 'Prête', dot: 'lime', badgeClass: 'lime status-pill-ready', textClass: 'text-lime', mobBg: 'rgb(133 144 0)', mobColor: '#ffffff', mobBorder: '#000000' },
            'shipped': { label: 'Expédiée', dot: 'teal', badgeClass: 'info status-pill-shipped', textClass: 'text-teal', mobBg: '#0093ac', mobColor: '#ffffff', mobBorder: '#000000' },
            'delivered': { label: 'Livrée', dot: 'green', badgeClass: 'success status-pill-delivered', textClass: 'text-delivered', mobBg: 'rgb(70 163 0)', mobColor: '#ffffff', mobBorder: '#000000' },
            'livraison_incomplete': { label: 'Livraison incomplète', dot: 'livraison-incomplete', badgeClass: 'livraison_incomplete status-pill-livraison_incomplete', textClass: 'text-success', mobBg: '#059669', mobColor: '#ffffff', mobBorder: '#000000' },
            'cancelled': { label: 'Annulée', dot: 'red', badgeClass: 'danger status-pill-cancelled', textClass: 'text-danger', mobBg: '#dc2626', mobColor: '#ffffff', mobBorder: '#000000' },
            'retour': { label: 'Retour', dot: 'retour', badgeClass: 'retour status-pill-retour', textClass: 'text-warning-emphasis', mobBg: '#ea580c', mobColor: '#ffffff', mobBorder: '#000000' }
        };
        const sInfo = stMap[st] || { label: order.status_label || st, dot: 'amber', badgeClass: 'warning status-pill-pending', textClass: 'text-amber', mobBg: '#c06700', mobColor: '#ffffff', mobBorder: '#9e5400' };

        // Desktop Delivery Badge
        const dtStatusPill = document.getElementById(`dt-status-pill-${orderId}`);
        if (dtStatusPill) {
            dtStatusPill.dataset.currentStatus = st;
            dtStatusPill.dataset.enTraitementReason = order.en_traitement_reason || '';
            dtStatusPill.dataset.cancellationReason = order.cancellation_reason || '';
            dtStatusPill.dataset.retourReason = order.retour_reason || '';
            if (Array.isArray(order.items_delivery)) {
                dtStatusPill.dataset.items = JSON.stringify(order.items_delivery.map(it => ({
                    id: it.id,
                    name: it.product_name,
                    variant: it.variant_name,
                    image: it.image,
                    quantity: it.quantity,
                    delivered_quantity: it.delivered_quantity
                })));
            }
            dtStatusPill.className = `brand-badge brand-badge-btn ${sInfo.badgeClass} dropdown-toggle`;
            const dtLabel = document.getElementById(`dt-status-label-${orderId}`);
            if (dtLabel) dtLabel.textContent = sInfo.label;
            const dtDot = document.getElementById(`dt-status-dot-${orderId}`);
            if (dtDot) dtDot.className = `status-dot dot-${sInfo.dot}`;

            const dtMenu = dtStatusPill.closest('.dropdown')?.querySelector('.dropdown-menu');
            if (dtMenu) {
                dtMenu.querySelectorAll('.dropdown-item').forEach(item => {
                    const fn = item.getAttribute('onclick') || '';
                    const isSelected = fn.includes(`'${st}'`);
                    item.classList.toggle('active', isSelected);
                    const check = item.querySelector('.fa-check');
                    if (check) check.remove();
                    if (isSelected) {
                        item.insertAdjacentHTML('beforeend', ` <i class="fas fa-check ${sInfo.textClass} small"></i>`);
                    }
                });
            }
        }

        // Mobile Order Card Border Color
        const mobCard = document.getElementById(`mobile-order-card-${orderId}`);
        if (mobCard) {
            const normalizedStMap = {
                'pending': 'pending',
                'en_traitement': 'en_traitement',
                'en traitement': 'en_traitement',
                'en_demande': 'en_demande',
                'reserved': 'reserved',
                'réservé': 'reserved',
                'processing': 'processing',
                'en cours': 'processing',
                'ready': 'ready',
                'prête': 'ready',
                'prete': 'ready',
                'shipped': 'shipped',
                'expédiée': 'shipped',
                'delivered': 'delivered',
                'livrée': 'delivered',
                'livraison_incomplete': 'livraison_incomplete',
                'livraison incomplète': 'livraison_incomplete',
                'cancelled': 'cancelled',
                'annulée': 'cancelled',
                'retour': 'retour'
            };
            const normalizedSt = normalizedStMap[st] || 'pending';
            mobCard.classList.remove(
                'mobile-order-status-pending',
                'mobile-order-status-en_traitement',
                'mobile-order-status-en_demande',
                'mobile-order-status-reserved',
                'mobile-order-status-processing',
                'mobile-order-status-ready',
                'mobile-order-status-shipped',
                'mobile-order-status-delivered',
                'mobile-order-status-livraison_incomplete',
                'mobile-order-status-cancelled',
                'mobile-order-status-retour'
            );
            mobCard.classList.add(`mobile-order-status-${normalizedSt}`);
        }

        // Mobile Delivery Badge
        const mobStatusPill = document.getElementById(`mob-status-pill-${orderId}`);
        if (mobStatusPill) {
            mobStatusPill.dataset.currentStatus = st;
            mobStatusPill.dataset.enTraitementReason = order.en_traitement_reason || '';
            mobStatusPill.dataset.cancellationReason = order.cancellation_reason || '';
            mobStatusPill.dataset.retourReason = order.retour_reason || '';
            if (Array.isArray(order.items_delivery)) {
                mobStatusPill.dataset.items = JSON.stringify(order.items_delivery.map(it => ({
                    id: it.id,
                    name: it.product_name,
                    variant: it.variant_name,
                    image: it.image,
                    quantity: it.quantity,
                    delivered_quantity: it.delivered_quantity
                })));
            }
            mobStatusPill.style.background = sInfo.mobBg;
            mobStatusPill.style.color = sInfo.mobColor;
            mobStatusPill.style.setProperty('border', `1px solid ${sInfo.mobBorder}`, 'important');
            mobStatusPill.classList.toggle('status-pill-en_traitement', st === 'en_traitement');
            const mobLabel = document.getElementById(`mob-status-label-${orderId}`);
            if (mobLabel) mobLabel.textContent = sInfo.label;
            const mobDot = document.getElementById(`mob-status-dot-${orderId}`);
            if (mobDot) mobDot.className = `status-dot dot-${sInfo.dot}`;

            const mobMenu = mobStatusPill.closest('.dropdown')?.querySelector('.dropdown-menu');
            if (mobMenu) {
                mobMenu.querySelectorAll('.dropdown-item').forEach(item => {
                    const fn = item.getAttribute('onclick') || '';
                    const isSelected = fn.includes(`'${st}'`);
                    item.classList.toggle('active', isSelected);
                    const check = item.querySelector('.fa-check');
                    if (check) check.remove();
                    if (isSelected) {
                        item.insertAdjacentHTML('beforeend', ` <i class="fas fa-check ${sInfo.textClass} small"></i>`);
                    }
                });
            }
        }

        // --- En Traitement Reason Badge / Banner ---
        const enTraitementReason = (order.en_traitement_reason || '').trim();
        const showEnTraitementReason = st === 'en_traitement' && enTraitementReason !== '';

        const dtTraitWrap = document.getElementById(`dt-en-traitement-reason-wrap-${orderId}`);
        const dtTraitText = document.getElementById(`dt-en-traitement-reason-text-${orderId}`);
        if (dtTraitWrap && dtTraitText) {
            dtTraitWrap.classList.toggle('d-none', !showEnTraitementReason);
            if (showEnTraitementReason) {
                const truncated = enTraitementReason.length > 55 ? `${enTraitementReason.slice(0, 52)}...` : enTraitementReason;
                dtTraitText.title = enTraitementReason;
                dtTraitText.innerHTML = '';
                const ic = document.createElement('i');
                ic.className = 'fas fa-comment-dots text-warning-emphasis me-1';
                dtTraitText.appendChild(ic);
                dtTraitText.appendChild(document.createTextNode(truncated));
            }
        }

        const mobTraitWrap = document.getElementById(`mob-en-traitement-reason-wrap-${orderId}`);
        const mobTraitText = document.getElementById(`mob-en-traitement-reason-text-${orderId}`);
        if (mobTraitWrap && mobTraitText) {
            mobTraitWrap.classList.toggle('d-none', !showEnTraitementReason);
            if (showEnTraitementReason) {
                mobTraitText.textContent = enTraitementReason;
            }
        }

        const dtRetourWrap = document.getElementById(`dt-retour-reason-wrap-${orderId}`);
        const dtRetourText = document.getElementById(`dt-retour-reason-text-${orderId}`);
        const retourReason = (order.retour_reason || '').trim();
        const showRetourReason = st === 'retour' && retourReason !== '';
        if (dtRetourWrap && dtRetourText) {
            dtRetourWrap.classList.toggle('d-none', !showRetourReason);
            if (showRetourReason) {
                const truncatedRetour = retourReason.length > 55 ? `${retourReason.slice(0, 52)}...` : retourReason;
                dtRetourText.title = retourReason;
                dtRetourText.innerHTML = '';
                const ic = document.createElement('i');
                ic.className = 'fas fa-rotate-left me-1';
                dtRetourText.appendChild(ic);
                dtRetourText.appendChild(document.createTextNode(truncatedRetour));
            }
        }

        // --- Livraison Incomplète Summary ---
        const showPartialDeliv = st === 'livraison_incomplete';
        const dtPartialWrap = document.getElementById(`dt-partial-delivery-wrap-${orderId}`);
        const dtPartialText = document.getElementById(`dt-partial-delivery-text-${orderId}`);
        if (dtPartialWrap && dtPartialText) {
            dtPartialWrap.classList.toggle('d-none', !showPartialDeliv);
            if (showPartialDeliv) {
                const delivQty = order.delivered_qty ?? 0;
                const totalQty = order.total_qty ?? 0;
                const remQty = Math.max(0, totalQty - delivQty);
                const remNames = Array.isArray(order.items_delivery)
                    ? order.items_delivery.filter(it => it.remaining_quantity > 0).map(it => `${it.product_name} (reste ${it.remaining_quantity})`).join(', ')
                    : '';
                dtPartialText.title = `Reste à livrer : ${remNames || 'Aucun'} (Cliquer pour modifier)`;
                dtPartialText.innerHTML = `<i class="fas fa-boxes-packing me-1" style="color:#059669;"></i>Livrés : ${delivQty}/${totalQty} · Reste : ${remQty}`;
            }
        }

        const mobPartialWrap = document.getElementById(`mob-partial-delivery-wrap-${orderId}`);
        const mobPartialText = document.getElementById(`mob-partial-delivery-text-${orderId}`);
        if (mobPartialWrap && mobPartialText) {
            mobPartialWrap.classList.toggle('d-none', !showPartialDeliv);
            if (showPartialDeliv && Array.isArray(order.items_delivery)) {
                const escP = (s) => String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                const remList = order.items_delivery.filter(it => it.remaining_quantity > 0);
                const remNames = remList.map(it => `${escP(it.product_name)} (${it.remaining_quantity})`).join(', ');
                mobPartialText.innerHTML = `Reste à livrer : <strong>${remNames || 'Aucun'}</strong>`;
            }
        }

        // --- Cancellation Reason Badge / Banner ---
        const cancelReason = (order.cancellation_reason || '').trim();
        const showCancelReason = st === 'cancelled' && cancelReason !== '';

        const dtCancelWrap = document.getElementById(`dt-cancel-reason-wrap-${orderId}`);
        const dtCancelText = document.getElementById(`dt-cancel-reason-text-${orderId}`);
        if (dtCancelWrap && dtCancelText) {
            dtCancelWrap.classList.toggle('d-none', !showCancelReason);
            if (showCancelReason) {
                const truncated = cancelReason.length > 55 ? `${cancelReason.slice(0, 52)}...` : cancelReason;
                dtCancelText.title = cancelReason;
                dtCancelText.innerHTML = '';
                const ic = document.createElement('i');
                ic.className = 'fas fa-comment-slash me-1';
                dtCancelText.appendChild(ic);
                dtCancelText.appendChild(document.createTextNode(truncated));
            }
        }

        const mobCancelWrap = document.getElementById(`mob-cancel-reason-wrap-${orderId}`);
        const mobCancelText = document.getElementById(`mob-cancel-reason-text-${orderId}`);
        if (mobCancelWrap && mobCancelText) {
            mobCancelWrap.classList.toggle('d-none', !showCancelReason);
            if (showCancelReason) {
                mobCancelText.textContent = cancelReason;
            }
        }

        // --- Payment Status ---
        const pst = (order.payment_status || '').toLowerCase();
        const pstMap = {
            'paid': { label: 'Payé', icon: 'fa-check-circle', badgeClass: 'paid', textClass: 'text-success', mobClass: 'paid' },
            'partial': { label: 'Avance', icon: 'fa-circle-half-stroke', badgeClass: 'partial', textClass: 'text-primary', mobClass: 'partial' },
            'pending': { label: 'En attente', icon: 'fa-clock', badgeClass: 'pending', textClass: 'text-warning', mobClass: 'pending' },
            'failed': { label: 'Échoué', icon: 'fa-exclamation-circle', badgeClass: 'failed', textClass: 'text-danger', mobClass: 'failed' },
            'refunded': { label: 'Remboursé', icon: 'fa-undo', badgeClass: 'refunded', textClass: 'text-secondary', mobClass: 'refunded' }
        };
        const pInfo = pstMap[pst] || { label: order.payment_status_label || pst, icon: 'fa-clock', badgeClass: 'pending', textClass: 'text-warning', mobClass: 'pending' };

        // Desktop Payment Badge (Interactive dropdown pill)
        const dtPayPill = document.getElementById(`dt-pay-pill-${orderId}`);
        if (dtPayPill) {
            dtPayPill.className = `brand-badge brand-badge-btn pay-badge-${pInfo.badgeClass} py-1 px-2.5 dropdown-toggle`;
            if (order.total !== undefined) dtPayPill.dataset.total = String(order.total);
            if (order.paid_amount !== undefined) dtPayPill.dataset.paidAmount = String(order.paid_amount);
            dtPayPill.dataset.dueDate = order.payment_due_date || '';
            const dtPayLabel = document.getElementById(`dt-pay-label-${orderId}`);
            if (dtPayLabel) dtPayLabel.textContent = pInfo.label;
            const dtPayIcon = document.getElementById(`dt-pay-icon-${orderId}`);
            if (dtPayIcon) dtPayIcon.className = `fas ${pInfo.icon}`;

            const dtPayMenu = dtPayPill.closest('.dropdown')?.querySelector('.dropdown-menu');
            if (dtPayMenu) {
                dtPayMenu.querySelectorAll('.dropdown-item').forEach(item => {
                    const isSel = item.dataset.paymentStatus === pst;
                    item.classList.toggle('active', isSel);
                    const chk = item.querySelector('.fa-check');
                    if (chk) chk.remove();
                    if (isSel) {
                        item.insertAdjacentHTML('beforeend', ` <i class="fas fa-check ${pInfo.textClass} small"></i>`);
                    }
                });
            }
        }

        // Mobile Payment Pill (Interactive dropdown pill)
        const mobPayPill = document.getElementById(`mob-pay-pill-${orderId}`);
        if (mobPayPill) {
            mobPayPill.className = `mobile-order-pay-pill ${pInfo.mobClass} dropdown-toggle`;
            if (order.total !== undefined) mobPayPill.dataset.total = String(order.total);
            if (order.paid_amount !== undefined) mobPayPill.dataset.paidAmount = String(order.paid_amount);
            mobPayPill.dataset.dueDate = order.payment_due_date || '';
            const mobPayLabel = document.getElementById(`mob-pay-label-${orderId}`);
            if (mobPayLabel) mobPayLabel.textContent = pInfo.label;
            const mobPayIcon = document.getElementById(`mob-pay-icon-${orderId}`);
            if (mobPayIcon) mobPayIcon.className = `fas ${pInfo.icon}`;

            const mobPayMenu = mobPayPill.closest('.dropdown')?.querySelector('.dropdown-menu');
            if (mobPayMenu) {
                mobPayMenu.querySelectorAll('.dropdown-item').forEach(item => {
                    const isSel = item.dataset.paymentStatus === pst;
                    item.classList.toggle('active', isSel);
                    const chk = item.querySelector('.fa-check');
                    if (chk) chk.remove();
                    if (isSel) {
                        item.insertAdjacentHTML('beforeend', ` <i class="fas fa-check ${pInfo.textClass} small"></i>`);
                    }
                });
            }
        }

        // --- Need Facture Status Tag & Client Invoice Icon ---
        const dtClientInvIcon = document.getElementById(`dt-client-inv-icon-${orderId}`);
        if (dtClientInvIcon) {
            dtClientInvIcon.classList.toggle('d-none', !order.highlight_client_invoice);
        }
        const mobClientInvIcon = document.getElementById(`mob-client-inv-icon-${orderId}`);
        if (mobClientInvIcon) {
            mobClientInvIcon.classList.toggle('d-none', !order.highlight_client_invoice);
        }

        if (!order.needs_invoice || !order.invoice_request_status) {
            ['dt', 'mob'].forEach(prefix => {
                const pill = document.getElementById(`${prefix}-invreq-pill-${orderId}`);
                if (pill) {
                    pill.closest('.dropdown')?.remove();
                }
            });
        } else {
            const ir = order.invoice_request_status;
            const typeTag = order.invoice_request_type === 'client' ? ' (Client)' : (order.invoice_request_type === 'wina' ? ' (Wina)' : '');
            const irLabel = (ir === 'created' ? 'Créée' : (ir === 'sent' ? 'Envoyée' : 'En attente')) + typeTag;
            const irIcon = ir === 'created' ? 'fas fa-file-circle-check' : (ir === 'sent' ? 'fas fa-paper-plane' : 'fas fa-clock');
            const irCheckClass = ir === 'created' ? 'text-primary' : (ir === 'sent' ? 'text-success' : 'text-warning');

            ['dt', 'mob'].forEach(prefix => {
                let pill = document.getElementById(`${prefix}-invreq-pill-${orderId}`);
                if (!pill && order.needs_invoice) {
                    const anchorPill = document.getElementById(prefix === 'dt' ? `dt-tax-pill-${orderId}` : `mob-tax-pill-${orderId}`);
                    const anchorWrap = anchorPill?.closest('.dropdown');
                    if (anchorWrap) {
                        const wrapClass = prefix === 'dt' ? 'dropdown d-inline-block mt-1' : 'dropdown d-inline-block';
                        const menuAlign = prefix === 'dt' ? 'dropdown-menu-end ' : '';
                        anchorWrap.insertAdjacentHTML('afterend', `
                            <div class="${wrapClass}">
                                <button type="button"
                                        class="invreq-pill invreq-${ir} dropdown-toggle"
                                        data-bs-toggle="dropdown"
                                        data-bs-auto-close="true"
                                        data-bs-boundary="viewport"
                                        data-bs-popper-config='{"strategy":"fixed"}'
                                        aria-expanded="false"
                                        id="${prefix}-invreq-pill-${orderId}"
                                        title="Statut de la demande de facture">
                                    <span class="status-dot" id="${prefix}-invreq-icon-${orderId}"></span>
                                    <span id="${prefix}-invreq-label-${orderId}">${irLabel}</span>
                                    <i class="fas fa-chevron-down ms-0.5"></i>
                                </button>
                                <ul class="dropdown-menu ${menuAlign}shadow-lg border rounded-3 p-1.5 status-dropdown-menu text-start" aria-labelledby="${prefix}-invreq-pill-${orderId}">
                                    <li class="dropdown-header text-uppercase text-muted fw-bold px-2 py-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">Statut facture</li>
                                    <li>
                                        <button type="button" data-invreq-status="en_attente" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between" onclick="quickUpdateOrder(${orderId}, 'invoice_request_status', 'en_attente')">
                                            <span><i class="fas fa-clock text-warning me-1.5"></i> En attente</span>
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-invreq-status="created" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between" onclick="quickUpdateOrder(${orderId}, 'invoice_request_status', 'created')">
                                            <span><i class="fas fa-file-circle-check text-primary me-1.5"></i> Créée</span>
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-invreq-status="sent" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between" onclick="quickUpdateOrder(${orderId}, 'invoice_request_status', 'sent')">
                                            <span><i class="fas fa-paper-plane text-success me-1.5"></i> Envoyée</span>
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        `);
                        pill = document.getElementById(`${prefix}-invreq-pill-${orderId}`);
                    }
                }
                if (!pill) return;
                pill.className = `invreq-pill invreq-${ir} dropdown-toggle`;
                const lbl = document.getElementById(`${prefix}-invreq-label-${orderId}`);
                if (lbl) lbl.textContent = irLabel;
                const ic = document.getElementById(`${prefix}-invreq-icon-${orderId}`);
                if (ic) ic.className = 'status-dot';
                const menu = pill.closest('.dropdown')?.querySelector('.dropdown-menu');
                if (menu) {
                    menu.querySelectorAll('.dropdown-item').forEach(item => {
                        const isSel = item.dataset.invreqStatus === ir;
                        item.classList.toggle('active', isSel);
                        const chk = item.querySelector('.fa-check');
                        if (chk) chk.remove();
                        if (isSel) {
                            item.insertAdjacentHTML('beforeend', ` <i class="fas fa-check ${irCheckClass} small"></i>`);
                        }
                    });
                }
            });
        }

        // --- TTC / HT Fiscal Tag ---
        if (order.tax_mode) {
            const tm = (order.tax_mode || 'ht').toLowerCase() === 'ttc' ? 'ttc' : 'ht';
            const tmLabel = tm === 'ht' ? 'HT' : 'TTC';
            const tmCheckClass = tm === 'ht' ? 'text-warning' : 'text-primary';

            const dtTaxPill = document.getElementById(`dt-tax-pill-${orderId}`);
            if (dtTaxPill) {
                dtTaxPill.className = `tax-mode-pill tax-mode-${tm} dropdown-toggle`;
                const dtTaxLabel = document.getElementById(`dt-tax-label-${orderId}`);
                if (dtTaxLabel) dtTaxLabel.textContent = tmLabel;
                const dtTaxMenu = dtTaxPill.closest('.dropdown')?.querySelector('.dropdown-menu');
                if (dtTaxMenu) {
                    dtTaxMenu.querySelectorAll('.dropdown-item').forEach(item => {
                        const isSel = item.dataset.taxMode === tm;
                        item.classList.toggle('active', isSel);
                        const chk = item.querySelector('.fa-check');
                        if (chk) chk.remove();
                        if (isSel) {
                            item.insertAdjacentHTML('beforeend', ` <i class="fas fa-check ${tmCheckClass} small"></i>`);
                        }
                    });
                }
            }

            const mobTaxPill = document.getElementById(`mob-tax-pill-${orderId}`);
            if (mobTaxPill) {
                mobTaxPill.className = `tax-mode-pill tax-mode-${tm} dropdown-toggle`;
                const mobTaxLabel = document.getElementById(`mob-tax-label-${orderId}`);
                if (mobTaxLabel) mobTaxLabel.textContent = tmLabel;
                const mobTaxMenu = mobTaxPill.closest('.dropdown')?.querySelector('.dropdown-menu');
                if (mobTaxMenu) {
                    mobTaxMenu.querySelectorAll('.dropdown-item').forEach(item => {
                        const isSel = item.dataset.taxMode === tm;
                        item.classList.toggle('active', isSel);
                        const chk = item.querySelector('.fa-check');
                        if (chk) chk.remove();
                        if (isSel) {
                            item.insertAdjacentHTML('beforeend', ` <i class="fas fa-check ${tmCheckClass} small"></i>`);
                        }
                    });
                }
            }
        }

        // --- Delivery Type Tag (Store / Livreur / Ozon / Autre) ---
        if (order.delivery_type) {
            const delivMetaMap = {
                store: { label: 'Store', icon: 'fa-store', checkClass: 'text-danger' },
                our_team: { label: 'Livreur', icon: 'fa-people-carry-box', checkClass: 'text-primary' },
                ozon: { label: 'Ozon', icon: 'fa-box-open', checkClass: 'text-warning' },
                autre: { label: 'Autre', icon: 'fa-truck-arrow-right', checkClass: 'text-purple' }
            };
            const dt = delivMetaMap[order.delivery_type] ? order.delivery_type : 'ozon';
            const dInfo = delivMetaMap[dt];

            [
                { pill: `dt-delivery-pill-${orderId}`, icon: `dt-delivery-icon-${orderId}`, label: `dt-delivery-label-${orderId}` },
                { pill: `mob-delivery-pill-${orderId}`, icon: `mob-delivery-icon-${orderId}`, label: `mob-delivery-label-${orderId}` }
            ].forEach(cfg => {
                const pillEl = document.getElementById(cfg.pill);
                if (!pillEl) return;
                pillEl.className = `delivery-type-pill delivery-type-${dt} dropdown-toggle`;
                if (order.shipping_cost !== undefined) {
                    pillEl.dataset.shippingCost = String(order.shipping_cost);
                }
                const iconEl = document.getElementById(cfg.icon);
                if (iconEl) iconEl.className = `fas ${dInfo.icon}`;
                const lblEl = document.getElementById(cfg.label);
                if (lblEl) lblEl.textContent = order.delivery_type_label || dInfo.label;
                const menuEl = pillEl.closest('.dropdown')?.querySelector('.dropdown-menu');
                if (menuEl) {
                    menuEl.querySelectorAll('.dropdown-item').forEach(item => {
                        const isSel = item.dataset.deliveryType === dt;
                        item.classList.toggle('active', isSel);
                        const chk = item.querySelector('.fa-check');
                        if (chk) chk.remove();
                        if (isSel) {
                            item.insertAdjacentHTML('beforeend', ` <i class="fas fa-check ${dInfo.checkClass} small"></i>`);
                        }
                    });
                }
            });
        }

        // --- Order Total & Remaining Amount (updated when shipping_cost changes) ---
        if (order.total_formatted) {
            const dtTotalEl = document.getElementById(`dt-order-total-${orderId}`);
            if (dtTotalEl) dtTotalEl.textContent = order.total_formatted;
            const mobTotalEl = document.getElementById(`mob-order-total-${orderId}`);
            if (mobTotalEl) mobTotalEl.textContent = order.total_formatted;
        }
        if (order.remaining_amount !== undefined) {
            const dtRemWrap = document.getElementById(`dt-order-remaining-wrap-${orderId}`);
            const dtRemEl = document.getElementById(`dt-order-remaining-${orderId}`);
            if (dtRemEl && order.remaining_amount_formatted) {
                dtRemEl.textContent = `Reste : ${order.remaining_amount_formatted}`;
            }
            if (dtRemWrap) {
                dtRemWrap.classList.toggle('d-none', Number(order.remaining_amount) <= 0);
            }
            const dtDueEl = document.getElementById(`dt-order-due-${orderId}`);
            if (dtDueEl) {
                if (order.payment_due_date_formatted && Number(order.remaining_amount) > 0) {
                    dtDueEl.textContent = `Éch. ${order.payment_due_date_formatted}`;
                    dtDueEl.classList.remove('d-none');
                } else {
                    dtDueEl.textContent = '';
                    dtDueEl.classList.add('d-none');
                }
            }
            const mobRemWrap = document.getElementById(`mob-order-remaining-wrap-${orderId}`);
            const mobRemEl = document.getElementById(`mob-order-remaining-${orderId}`);
            if (mobRemEl && order.remaining_amount_formatted) {
                mobRemEl.textContent = `Reste : ${order.remaining_amount_formatted}`;
            }
            if (mobRemWrap) {
                mobRemWrap.classList.toggle('d-none', Number(order.remaining_amount) <= 0);
            }
        }

        // --- Staff Confirmation Attribution (First user moving off pending) ---
        if (order.confirmed_by_name) {
            const dtConf = document.getElementById(`dt-confirmed-by-${orderId}`);
            const dtConfName = document.getElementById(`dt-confirmed-name-${orderId}`);
            if (dtConf && dtConfName) {
                dtConfName.textContent = order.confirmed_by_name;
                dtConf.title = `Confirmée par ${order.confirmed_by_name}${order.confirmed_at_formatted ? ' le ' + order.confirmed_at_formatted : ''}`;
                dtConf.classList.remove('d-none');
            }
            const mobStaffRow = document.getElementById(`mob-staff-row-${orderId}`);
            if (mobStaffRow) {
                mobStaffRow.classList.remove('d-none');
            }
            const mobConf = document.getElementById(`mob-confirmed-by-${orderId}`);
            const mobConfName = document.getElementById(`mob-confirmed-name-${orderId}`);
            if (mobConf && mobConfName) {
                mobConfName.textContent = `Confirmée : ${order.confirmed_by_name}`;
                mobConf.classList.remove('d-none');
            }
        }
    }

    /**
     * Update real-time KPI metrics for all delivery statuses
     */
    function updateKPIStats(stats) {
        if (!stats) return;
        const total = stats.total !== undefined ? Number(stats.total) : null;

        if (total !== null) {
            const el = document.getElementById('kpi-total-orders');
            if (el) el.textContent = new Intl.NumberFormat('fr-FR').format(total);
            const elCard = document.getElementById('kpi-all-orders-card');
            if (elCard) elCard.textContent = new Intl.NumberFormat('fr-FR').format(total);
        }

        const calcPct = (val) => {
            if (!total || total <= 0 || val === undefined || val === null) return '0%';
            const pct = Math.round((Number(val) / total) * 100 * 10) / 10;
            return pct + '%';
        };

        if (stats.pending !== undefined) {
            const el = document.getElementById('kpi-pending-orders');
            if (el) el.textContent = new Intl.NumberFormat('fr-FR').format(stats.pending);
            const pctEl = document.getElementById('kpi-pending-pct');
            if (pctEl) pctEl.textContent = calcPct(stats.pending);
        }
        if (stats.en_traitement !== undefined) {
            const el = document.getElementById('kpi-en-traitement-orders');
            if (el) el.textContent = new Intl.NumberFormat('fr-FR').format(stats.en_traitement);
            const pctEl = document.getElementById('kpi-en-traitement-pct');
            if (pctEl) pctEl.textContent = calcPct(stats.en_traitement);
        }
        if (stats.en_demande !== undefined) {
            const el = document.getElementById('kpi-en-demande-orders');
            if (el) el.textContent = new Intl.NumberFormat('fr-FR').format(stats.en_demande);
            const pctEl = document.getElementById('kpi-en-demande-pct');
            if (pctEl) pctEl.textContent = calcPct(stats.en_demande);
        }
        if (stats.reserved !== undefined) {
            const el = document.getElementById('kpi-reserved-orders');
            if (el) el.textContent = new Intl.NumberFormat('fr-FR').format(stats.reserved);
            const pctEl = document.getElementById('kpi-reserved-pct');
            if (pctEl) pctEl.textContent = calcPct(stats.reserved);
        }
        if (stats.processing !== undefined) {
            const el = document.getElementById('kpi-processing-orders');
            if (el) el.textContent = new Intl.NumberFormat('fr-FR').format(stats.processing);
            const pctEl = document.getElementById('kpi-processing-pct');
            if (pctEl) pctEl.textContent = calcPct(stats.processing);
        }
        if (stats.ready !== undefined) {
            const el = document.getElementById('kpi-ready-orders');
            if (el) el.textContent = new Intl.NumberFormat('fr-FR').format(stats.ready);
            const pctEl = document.getElementById('kpi-ready-pct');
            if (pctEl) pctEl.textContent = calcPct(stats.ready);
        }
        if (stats.shipped !== undefined) {
            const el = document.getElementById('kpi-shipped-orders');
            if (el) el.textContent = new Intl.NumberFormat('fr-FR').format(stats.shipped);
            const pctEl = document.getElementById('kpi-shipped-pct');
            if (pctEl) pctEl.textContent = calcPct(stats.shipped);
        }
        if (stats.delivered !== undefined) {
            const el = document.getElementById('kpi-delivered-orders');
            if (el) el.textContent = new Intl.NumberFormat('fr-FR').format(stats.delivered);
            const pctEl = document.getElementById('kpi-delivered-pct');
            if (pctEl) pctEl.textContent = calcPct(stats.delivered);
        }
        if (stats.livraison_incomplete !== undefined) {
            const el = document.getElementById('kpi-livraison-incomplete-orders');
            if (el) el.textContent = new Intl.NumberFormat('fr-FR').format(stats.livraison_incomplete);
            const pctEl = document.getElementById('kpi-livraison-incomplete-pct');
            if (pctEl) pctEl.textContent = calcPct(stats.livraison_incomplete);
        }
        if (stats.retour !== undefined) {
            const el = document.getElementById('kpi-retour-orders');
            if (el) el.textContent = new Intl.NumberFormat('fr-FR').format(stats.retour);
            const pctEl = document.getElementById('kpi-retour-pct');
            if (pctEl) pctEl.textContent = calcPct(stats.retour);
        }
        if (stats.cancelled !== undefined) {
            const el = document.getElementById('kpi-cancelled-orders');
            if (el) el.textContent = new Intl.NumberFormat('fr-FR').format(stats.cancelled);
            const pctEl = document.getElementById('kpi-cancelled-pct');
            if (pctEl) pctEl.textContent = calcPct(stats.cancelled);
        }
        if (stats.revenue_formatted !== undefined) {
            const el = document.getElementById('kpi-revenue-orders');
            if (el) el.textContent = stats.revenue_formatted;
        }
    }

    /**
     * Initialize dropdowns with fixed Popper strategy so they never get clipped by table bounds
     */
    function initStatusDropdowns() {
        if (typeof bootstrap === 'undefined' || !bootstrap.Dropdown) return;
        const triggers = document.querySelectorAll('.brand-badge-btn[data-bs-toggle="dropdown"], .tax-mode-pill[data-bs-toggle="dropdown"], .mobile-order-badge[data-bs-toggle="dropdown"], .mobile-order-pay-pill[data-bs-toggle="dropdown"]');
        triggers.forEach(el => {
            bootstrap.Dropdown.getOrCreateInstance(el, {
                autoClose: true,
                popperConfig: function(defaultBsPopperConfig) {
                    return {
                        ...defaultBsPopperConfig,
                        strategy: 'fixed',
                        modifiers: [
                            ...(defaultBsPopperConfig?.modifiers || []),
                            {
                                name: 'preventOverflow',
                                options: {
                                    boundary: 'viewport',
                                    padding: 8
                                }
                            },
                            {
                                name: 'flip',
                                options: {
                                    fallbackPlacements: ['top', 'bottom']
                                }
                            }
                        ]
                    };
                }
            });
        });
    }

    // Auto-close any status dropdown as soon as an item inside is clicked
    document.addEventListener('click', function(e) {
        const item = e.target.closest('.status-dropdown-menu .dropdown-item');
        if (item) {
            const menu = item.closest('.dropdown-menu');
            if (menu) {
                menu.classList.remove('show');
                const toggle = menu.closest('.dropdown')?.querySelector('[data-bs-toggle="dropdown"]');
                if (toggle) {
                    toggle.classList.remove('show');
                    toggle.setAttribute('aria-expanded', 'false');
                    if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                        const inst = bootstrap.Dropdown.getInstance(toggle);
                        if (inst) inst.hide();
                    }
                }
            }
        }
    });

    function syncOrderStatusFilterColor() {
        const btn = document.getElementById('orderStatusMultiBtn');
        const hiddenWrap = document.getElementById('orderStatusHiddenInputs');
        const checkboxes = Array.from(document.querySelectorAll('.js-status-multi-checkbox'));
        if (!btn || !hiddenWrap) return;

        const checked = checkboxes.filter(cb => cb.checked);
        hiddenWrap.innerHTML = '';
        checked.forEach(cb => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'status[]';
            inp.value = cb.value;
            hiddenWrap.appendChild(inp);
        });

        if (checked.length === 0) {
            btn.textContent = 'Tous les statuts';
            btn.style.removeProperty('background-color');
            btn.style.removeProperty('border-color');
            btn.style.removeProperty('color');
            return;
        }

        if (checked.length === 1) {
            btn.textContent = checked[0].dataset.label || checked[0].value;
            const themeMap = {
                'pending':       { bg: '#c06700', border: '#9e5400', color: '#ffffff' },
                'en_traitement': { bg: '#ffc708', border: '#d9a400', color: '#1e293b' },
                'en_demande':    { bg: '#c61aff', border: '#a800e0', color: '#ffffff' },
                'reserved':      { bg: '#7c3aed', border: '#6d28d9', color: '#ffffff' },
                'processing':    { bg: '#2563eb', border: '#1d4ed8', color: '#ffffff' },
                'ready':         { bg: 'rgb(133 144 0)', border: 'rgb(107 116 0)', color: '#ffffff' },
                'shipped':       { bg: '#0093ac', border: '#0e7490', color: '#ffffff' },
                'delivered':     { bg: 'rgb(70 163 0)', border: 'rgb(56 130 0)', color: '#ffffff' },
                'retour':        { bg: '#ea580c', border: '#c2410c', color: '#ffffff' },
                'cancelled':     { bg: '#dc2626', border: '#b91c1c', color: '#ffffff' }
            };
            const theme = themeMap[checked[0].value] || null;
            if (theme) {
                btn.style.backgroundColor = theme.bg;
                btn.style.borderColor = theme.border;
                btn.style.color = theme.color;
            }
            return;
        }

        btn.textContent = checked.length + ' statuts sélectionnés';
        btn.style.backgroundColor = '#0f172a';
        btn.style.borderColor = '#0f172a';
        btn.style.color = '#ffffff';
    }

    (function () {
        function initOrdersIndexView() {
            initStatusDropdowns();
            syncOrderStatusFilterColor();

            const multiCheckboxes = document.querySelectorAll('.js-status-multi-checkbox');
            multiCheckboxes.forEach(cb => {
                if (cb.dataset.bound === '1') return;
                cb.dataset.bound = '1';
                cb.addEventListener('change', syncOrderStatusFilterColor);
            });

            if (!window._orderKpiMultiBound) {
                window._orderKpiMultiBound = true;
                document.addEventListener('change', function(e) {
                    const kpiCb = e.target.closest('.order-kpi-multi-checkbox');
                    if (!kpiCb) return;
                    const val = kpiCb.value;
                    const isChecked = kpiCb.checked;
                    document.querySelectorAll('.js-status-multi-checkbox').forEach(dropCb => {
                        if (dropCb.value === val) dropCb.checked = isChecked;
                    });
                    syncOrderStatusFilterColor();
                    const form = document.getElementById('orderFilterForm');
                    if (form) form.requestSubmit();
                });
            }

            const clearBtn = document.getElementById('orderStatusMultiClearBtn');
            if (clearBtn && clearBtn.dataset.bound !== '1') {
                clearBtn.dataset.bound = '1';
                clearBtn.addEventListener('click', function() {
                    document.querySelectorAll('.js-status-multi-checkbox').forEach(cb => { cb.checked = false; });
                    syncOrderStatusFilterColor();
                    const btn = document.getElementById('orderStatusMultiBtn');
                    if (btn && window.bootstrap) bootstrap.Dropdown.getOrCreateInstance(btn).hide();
                    const form = document.getElementById('orderFilterForm');
                    if (form) form.requestSubmit();
                });
            }

            const applyBtn = document.getElementById('orderStatusMultiApplyBtn');
            if (applyBtn && applyBtn.dataset.bound !== '1') {
                applyBtn.dataset.bound = '1';
                applyBtn.addEventListener('click', function() {
                    syncOrderStatusFilterColor();
                    const btn = document.getElementById('orderStatusMultiBtn');
                    if (btn && window.bootstrap) bootstrap.Dropdown.getOrCreateInstance(btn).hide();
                    const form = document.getElementById('orderFilterForm');
                    if (form) form.requestSubmit();
                });
            }
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initOrdersIndexView);
        } else {
            initOrdersIndexView();
        }
        document.addEventListener('spa:navigated', initOrdersIndexView);
    })();

    document.addEventListener('DOMContentLoaded', function() {
        initStatusDropdowns();
        syncOrderStatusFilterColor();

        // Auto-handle Date Preset Selection
        const datePresetSelect = document.getElementById('orderDatePreset');
        const fromInput = document.getElementById('orderDateFrom');
        const toInput = document.getElementById('orderDateTo');
        const form = document.getElementById('orderFilterForm');

        if (datePresetSelect && form) {
            datePresetSelect.addEventListener('change', function() {
                const val = this.value;
                const today = new Date();
                const pad = (n) => String(n).padStart(2, '0');
                const formatDate = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;

                if (val === 'today') {
                    const todayStr = formatDate(today);
                    if (fromInput) fromInput.value = todayStr;
                    if (toInput) toInput.value = todayStr;
                    form.submit();
                } else if (val === 'yesterday') {
                    const y = new Date(today);
                    y.setDate(y.getDate() - 1);
                    const yStr = formatDate(y);
                    if (fromInput) fromInput.value = yStr;
                    if (toInput) toInput.value = yStr;
                    form.submit();
                } else if (val === 'this_week') {
                    const curr = new Date(today);
                    const day = curr.getDay();
                    const diff = curr.getDate() - (day === 0 ? 6 : day - 1); // Monday
                    const firstDay = new Date(curr.setDate(diff));
                    const lastDay = new Date(firstDay);
                    lastDay.setDate(lastDay.getDate() + 6);
                    if (fromInput) fromInput.value = formatDate(firstDay);
                    if (toInput) toInput.value = formatDate(lastDay);
                    form.submit();
                } else if (val === 'this_month') {
                    const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
                    const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
                    if (fromInput) fromInput.value = formatDate(firstDay);
                    if (toInput) toInput.value = formatDate(lastDay);
                    form.submit();
                } else if (val === 'last_month') {
                    const firstDay = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                    const lastDay = new Date(today.getFullYear(), today.getMonth(), 0);
                    if (fromInput) fromInput.value = formatDate(firstDay);
                    if (toInput) toInput.value = formatDate(lastDay);
                    form.submit();
                } else if (val === '') {
                    if (fromInput) fromInput.value = '';
                    if (toInput) toInput.value = '';
                    form.submit();
                }
            });
        }
    });

    window.updateOrderDevisDocType = function (orderId, docType) {
        fetch('/devis-requests/' + orderId + '/workflow', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            body: JSON.stringify({ devis_document_type: docType })
        })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
        .then(function (res) {
            if (!res.ok || !res.data.success) {
                var msg = (res.data && res.data.message) || 'Erreur lors de la mise à jour.';
                if (window.Swal) Swal.fire({ icon: 'error', title: 'Erreur', text: msg });
                else alert(msg);
                return;
            }
            window.location.reload();
        })
        .catch(function () {
            if (window.Swal) Swal.fire({ icon: 'error', title: 'Erreur réseau', text: 'Veuillez réessayer.' });
        });
    };
</script>
@endpush
