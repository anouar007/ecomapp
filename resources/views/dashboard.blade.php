@extends('layouts.app')

@section('title', 'Tableau de bord')

@push('styles')
<style>
    #general,
    #section-quick-actions,
    #section-kpis,
    #section-finances,
    #section-charts,
    #section-operations,
    #section-orders,
    #section-stock,
    #section-audit {
        scroll-margin-top: 85px;
    }
    .stats-grid-pro {
        display: grid !important;
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
        gap: 1.25rem !important;
        margin-bottom: 1.5rem !important;
        width: 100% !important;
    }
    @media (max-width: 1200px) {
        .stats-grid-pro {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 1rem !important;
        }
    }
    @media (max-width: 576px) {
        .stats-grid-pro {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 0.625rem !important;
        }
    }
    .stats-grid-pro > * {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
    }
</style>
@endpush

@section('content')
<div class="dashboard-container" id="general">
    <!-- En-tête de page & Salutation (Clean & Pro) -->
    <div class="brand-header">
        <div class="d-flex align-items-center gap-2.5">
            <div class="brand-header-icon flex-shrink-0">
                <i class="fas fa-chart-pie"></i>
            </div>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h1 class="brand-title mb-0">Vue d'ensemble</h1>
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1.5" style="font-size: 0.74rem;">
                        <span class="stock-pulse-dot" style="width: 7px; height: 7px; background: #10b981; display: inline-block;"></span>
                        <span><strong class="live-clients-badge">{{ $stats['online_clients'] ?? 1 }}</strong> client(s) en ligne sur le site</span>
                    </span>
                </div>
                <p class="brand-subtitle mb-0 mt-1">Bienvenue, <strong>{{ auth()->user()->name }}</strong> &bull; Administration Wina Shop</p>
            </div>
        </div>
        <div class="brand-header-actions">
            <a href="{{ route('products.create') }}" class="btn-brand-primary">
                <i class="fas fa-plus"></i> <span>Nouveau produit</span>
            </a>
            <a href="{{ route('invoices.create') }}" class="btn-brand-outline">
                <i class="fas fa-file-invoice text-danger"></i> <span>+ Devis / Facture</span>
            </a>
        </div>
    </div>

    @php
        $authUser = auth()->user();
        $isAdmin = $authUser && $authUser->hasAnyRole(['Admin', 'Super Admin']);
        $canQuickActions = $isAdmin || ($authUser && $authUser->can('dashboard_quick_actions'));
        $canKpis = $isAdmin || ($authUser && $authUser->can('dashboard_kpis'));
        $canFinanceHub = $isAdmin || ($authUser && $authUser->can('dashboard_finance_hub'));
        $canCharts = $isAdmin || ($authUser && $authUser->can('dashboard_charts'));
        $canRecentOrders = $isAdmin || ($authUser && $authUser->can('dashboard_recent_orders'));
        $canStockAlerts = $isAdmin || ($authUser && $authUser->can('dashboard_stock_alerts'));
        $canActivityFeed = $isAdmin || ($authUser && $authUser->can('dashboard_activity_feed'));
    @endphp

    @if(!empty($notificationSummary) && (($notificationSummary['counts']['unread'] ?? 0) > 0 || ($notificationSummary['counts']['critical'] ?? 0) > 0))
    <!-- Rappels & Alertes Prioritaires Strip -->
    @php
        $topAlerts = array_slice($notificationSummary['items'] ?? [], 0, 3);
        $nKpis = $notificationSummary['kpis'] ?? [];
        $nCounts = $notificationSummary['counts'] ?? [];
    @endphp
    <div class="card border-0 rounded-4 shadow-sm mb-3.5 overflow-hidden" style="border: 1px solid #fecaca !important; background: linear-gradient(135deg, #fef2f2 0%, #ffffff 55%, #fffbeb 100%);">
        <div class="card-body p-3 p-md-3.5">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2.5">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-danger text-white" style="width: 30px; height: 30px; font-size: 0.82rem;">
                        <i class="fas fa-bell"></i>
                    </span>
                    <span class="fw-bold text-dark" style="font-size: 0.92rem;">Rappels & Alertes Prioritaires</span>
                    @if(($nCounts['critical'] ?? 0) > 0)
                        <span class="badge bg-danger text-white rounded-pill" style="font-size: 0.68rem;">{{ $nCounts['critical'] }} urgent(s)</span>
                    @endif
                    @if(($nKpis['credit_deadlines_count'] ?? 0) > 0)
                        <a href="{{ route('notifications.index', ['category' => 'credit']) }}" class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill text-decoration-none" style="font-size: 0.68rem;">
                            <i class="fas fa-hand-holding-dollar me-1"></i>{{ $nKpis['credit_deadlines_count'] }} crédit(s) à suivre
                        </a>
                    @endif
                    @if(($nKpis['pending_orders_count'] ?? 0) > 0)
                        <a href="{{ route('notifications.index', ['category' => 'orders']) }}" class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill text-decoration-none" style="font-size: 0.68rem;">
                            <i class="fas fa-clock me-1"></i>{{ $nKpis['pending_orders_count'] }} en attente
                        </a>
                    @endif
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.74rem;" onclick="window.WinaNotifications?.openReminderModal()">
                        <i class="fas fa-plus text-danger me-1"></i>Rappel
                    </button>
                    <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-danger rounded-pill px-3 py-1 fw-semibold" style="font-size: 0.74rem;">
                        Voir tout ({{ $nCounts['total_active'] ?? 0 }}) <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
            <div class="row g-2">
                @foreach($topAlerts as $tAlert)
                    <div class="col-12 col-md-4">
                        <a href="{{ $tAlert['url'] ?? route('notifications.index') }}" class="d-flex align-items-start gap-2.5 p-2.5 rounded-3 bg-white border text-decoration-none h-100 shadow-2xs" style="transition: transform 0.15s ease;">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width: 30px; height: 30px; background: {{ $tAlert['color'] }}18; color: {{ $tAlert['color'] }}; font-size: 0.8rem;">
                                <i class="{{ $tAlert['icon'] }}"></i>
                            </span>
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex align-items-center justify-content-between gap-1">
                                    <span class="fw-bold text-dark text-truncate" style="font-size: 0.78rem;">{{ $tAlert['title'] }}</span>
                                    @if(!empty($tAlert['due_label']))
                                        <span class="badge bg-light text-dark border flex-shrink-0" style="font-size: 0.62rem;">{{ $tAlert['due_label'] }}</span>
                                    @endif
                                </div>
                                <div class="text-muted text-truncate mt-0.5" style="font-size: 0.72rem;">{{ $tAlert['message'] }}</div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <!-- Synchronized Subnav Navigation Bar (Product Section Standard) -->
    <div class="subnav-pills-bar mb-3.5">
        <a href="#general" class="subnav-pill active" data-tab="general" onclick="switchDashboardTab('general', event)">
            <i class="fas fa-layer-group text-danger"></i>
            <span>Vue Générale</span>
        </a>
        @if($canFinanceHub)
        <a href="#finances" class="subnav-pill" data-tab="finances" onclick="switchDashboardTab('finances', event)">
            <i class="fas fa-network-wired text-success"></i>
            <span>Cockpit ERP & Trésorerie</span>
            <span class="badge rounded-pill bg-success-subtle text-success ms-1" style="font-size: 0.68rem;">P&L</span>
        </a>
        @endif
        @if($canCharts)
        <a href="#charts" class="subnav-pill" data-tab="charts" onclick="switchDashboardTab('charts', event)">
            <i class="fas fa-chart-line text-primary"></i>
            <span>Graphiques & Ventes</span>
        </a>
        @endif
        @if($canRecentOrders)
        <a href="#orders" class="subnav-pill" data-tab="orders" onclick="switchDashboardTab('orders', event)">
            <i class="fas fa-receipt text-warning"></i>
            <span>Commandes Récentes</span>
            @if(($quickStats['pending_orders'] ?? 0) > 0)
                <span class="badge rounded-pill bg-warning text-dark ms-1" style="font-size: 0.68rem;">{{ $quickStats['pending_orders'] }}</span>
            @endif
        </a>
        @endif
        @if($canStockAlerts)
        <a href="#stock" class="subnav-pill" data-tab="stock" onclick="switchDashboardTab('stock', event)">
            <i class="fas fa-boxes-stacked text-danger"></i>
            <span>Alertes Stock</span>
            @if(($quickStats['low_stock_total'] ?? 0) > 0)
                <span class="badge rounded-pill bg-danger text-white ms-1" style="font-size: 0.68rem;">{{ $quickStats['low_stock_total'] }}</span>
            @endif
        </a>
        @endif
        @if($canActivityFeed)
        <a href="#audit" class="subnav-pill" data-tab="audit" onclick="switchDashboardTab('audit', event)">
            <i class="fas fa-shield-alt text-dark"></i>
            <span>Journal d'Activité</span>
        </a>
        @endif
    </div>

    @if($canQuickActions)
    <!-- Quick Actions Pills (Barre d'accès rapide fluide & ERP) -->
    <div class="dashboard-quick-actions" id="section-quick-actions">
        <a href="{{ route('customers.index') }}" class="quick-action-pill border-success-subtle" title="Clients actuellement sur le site">
            <span class="quick-pill-icon" style="background: rgba(16, 185, 129, 0.12); color: #10b981;">
                <span class="stock-pulse-dot" style="width: 7px; height: 7px; background: #10b981; display: inline-block;"></span>
            </span>
            <span class="quick-pill-text text-dark">
                <strong><span class="live-clients-badge">{{ $stats['online_clients'] ?? 1 }}</span></strong> en ligne
            </span>
        </a>
        <a href="{{ route('orders.index', ['status' => 'pending']) }}" class="quick-action-pill">
            <span class="quick-pill-icon icon-warning"><i class="fas fa-clock"></i></span>
            <span class="quick-pill-text">En attente ({{ $quickStats['pending_orders'] ?? 0 }})</span>
        </a>
        <a href="{{ route('client-credits.index') }}" class="quick-action-pill" title="Créances & Dettes Clients">
            <span class="quick-pill-icon" style="background: #fee2e2; color: #dc2626;"><i class="fas fa-wallet"></i></span>
            <span class="quick-pill-text">Créances ({{ currency($erpFinancials['total_debtors'] ?? 0) }})</span>
        </a>
        <a href="{{ route('expenses.index') }}" class="quick-action-pill" title="Dépenses & Charges du Mois">
            <span class="quick-pill-icon" style="background: #ffedd5; color: #ea580c;"><i class="fas fa-file-invoice-dollar"></i></span>
            <span class="quick-pill-text">Charges mois ({{ currency($erpFinancials['month_expenses'] ?? 0) }})</span>
        </a>
        <a href="{{ route('reports.profitability') }}" class="quick-action-pill" title="Rapport Rentabilité & Marge Réelle">
            <span class="quick-pill-icon" style="background: #ecfdf5; color: #059669;"><i class="fas fa-chart-pie"></i></span>
            <span class="quick-pill-text">Rentabilité P&L</span>
        </a>
        <a href="{{ route('inventory.index') }}" class="quick-action-pill">
            <span class="quick-pill-icon icon-danger"><i class="fas fa-exclamation-triangle"></i></span>
            <span class="quick-pill-text">Stock critique ({{ $quickStats['low_stock_total'] ?? 0 }})</span>
        </a>
        <a href="{{ route('stores.index') }}" class="quick-action-pill" title="Points de Stockage & Dépôts">
            <span class="quick-pill-icon" style="background: #f3e8ff; color: #9333ea;"><i class="fas fa-warehouse"></i></span>
            <span class="quick-pill-text">Dépôts ({{ $erpFinancials['active_stores'] ?? 1 }})</span>
        </a>
        <a href="{{ route('invoices.index') }}" class="quick-action-pill">
            <span class="quick-pill-icon icon-info"><i class="fas fa-receipt"></i></span>
            <span class="quick-pill-text">Factures & Devis</span>
        </a>
        <a href="{{ route('activity-logs.index') }}" class="quick-action-pill" title="Journal d'Activité & Traçabilité">
            <span class="quick-pill-icon icon-dark"><i class="fas fa-shield-alt"></i></span>
            <span class="quick-pill-text">Journal d'Audit</span>
        </a>
    </div>
    @endif

    @if($canKpis)
    <!-- KPI Metric Stat Cards (Product Section Standard) -->
    <div class="stats-grid-pro mb-4" id="section-kpis">
        <!-- KPI 1 : Chiffre d'affaires -->
        <a href="{{ route('reports.profitability') }}" class="stat-kpi-card text-decoration-none h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-kpi-label text-truncate">Chiffre d'affaires</div>
                    <div class="stat-kpi-value text-dark">{{ currency($stats['total_revenue']) }}</div>
                    <div class="stat-kpi-sub text-muted">
                        @php $rGrowth = $stats['revenue_growth']; @endphp
                        <span class="badge {{ $rGrowth >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} border-0 me-1">
                            <i class="fas fa-arrow-{{ $rGrowth >= 0 ? 'up' : 'down' }} me-0.5"></i>{{ abs($rGrowth) }}%
                        </span>
                        <span>Aujourd'hui: {{ currency($quickStats['today_revenue'] ?? 0) }}</span>
                    </div>
                </div>
                <div class="stat-kpi-icon bg-primary-subtle text-primary flex-shrink-0">
                    <i class="fas fa-wallet"></i>
                </div>
            </div>
        </a>

        <!-- KPI 2 : Commandes -->
        <a href="{{ route('orders.index') }}" class="stat-kpi-card text-decoration-none h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-kpi-label text-truncate">Commandes totales</div>
                    <div class="stat-kpi-value text-dark">{{ number_format($stats['total_orders']) }}</div>
                    <div class="stat-kpi-sub text-muted">
                        <span>Web : <strong class="text-primary">{{ number_format($stats['website_orders'] ?? 0) }}</strong></span>
                        <span class="mx-1">&bull;</span>
                        <span>POS : <strong class="text-danger">{{ number_format($stats['pos_orders'] ?? 0) }}</strong></span>
                    </div>
                </div>
                <div class="stat-kpi-icon bg-success-subtle text-success flex-shrink-0">
                    <i class="fas fa-shopping-bag"></i>
                </div>
            </div>
        </a>

        <!-- KPI 3 : Catalogue articles -->
        <a href="{{ route('products.index') }}" class="stat-kpi-card text-decoration-none h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-kpi-label text-truncate">Articles Catalogue</div>
                    <div class="stat-kpi-value text-dark">{{ number_format($stats['total_products']) }}</div>
                    <div class="stat-kpi-sub text-muted">
                        @if(($quickStats['low_stock_total'] ?? 0) > 0)
                            <i class="fas fa-triangle-exclamation text-warning me-1"></i><strong class="text-warning">{{ $quickStats['low_stock_total'] }}</strong> stock faible
                        @else
                            <i class="fas fa-boxes-stacked text-success me-1"></i>Stock optimal
                        @endif
                    </div>
                </div>
                <div class="stat-kpi-icon bg-warning-subtle text-warning flex-shrink-0">
                    <i class="fas fa-box-open"></i>
                </div>
            </div>
        </a>

        <!-- KPI 4 : Clients -->
        <a href="{{ route('customers.index') }}" class="stat-kpi-card text-decoration-none h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-kpi-label text-truncate">Clients Boutique</div>
                    <div class="stat-kpi-value text-dark"><span class="total-clients-display">{{ number_format($stats['total_clients'] ?? $stats['total_users']) }}</span></div>
                    <div class="stat-kpi-sub text-muted">
                        <span class="stock-pulse-dot" style="width: 7px; height: 7px; background: #10b981; display: inline-block;"></span>
                        <strong class="text-success live-clients-badge">{{ $stats['online_clients'] ?? 1 }}</strong> en ligne
                    </div>
                </div>
                <div class="stat-kpi-icon bg-info-subtle text-info flex-shrink-0">
                    <i class="fas fa-users"></i>
                </div>
            </div>
        </a>
    </div>

    <!-- Répartition des Commandes : Site Web vs Caisse POS -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-6">
            <a href="{{ route('orders.index') }}" class="stat-kpi-card text-decoration-none h-100 d-block">
                <div class="d-flex align-items-center justify-content-between gap-3">
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-0.5" style="font-size: 0.7rem;">
                                <i class="fas fa-globe me-1"></i> Site Web
                            </span>
                            <span class="text-muted small">Aujourd'hui : <strong class="text-dark">{{ number_format($quickStats['today_website_orders'] ?? 0) }}</strong> ({{ currency($quickStats['today_website_revenue'] ?? 0) }})</span>
                        </div>
                        <div class="d-flex align-items-baseline gap-3 flex-wrap">
                            <div class="stat-kpi-value text-dark mb-0">{{ number_format($stats['website_orders'] ?? 0) }} <span class="fs-6 fw-normal text-muted">commandes</span></div>
                            <div class="text-primary fw-bold small">{{ currency($stats['website_revenue'] ?? 0) }}</div>
                        </div>
                    </div>
                    <div class="stat-kpi-icon bg-primary-subtle text-primary flex-shrink-0">
                        <i class="fas fa-globe"></i>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-12 col-md-6">
            <a href="{{ route('orders.pos') }}" class="stat-kpi-card text-decoration-none h-100 d-block">
                <div class="d-flex align-items-center justify-content-between gap-3">
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-0.5" style="font-size: 0.7rem;">
                                <i class="fas fa-cash-register me-1"></i> Caisse POS
                            </span>
                            <span class="text-muted small">Aujourd'hui : <strong class="text-dark">{{ number_format($quickStats['today_pos_orders'] ?? 0) }}</strong> ({{ currency($quickStats['today_pos_revenue'] ?? 0) }})</span>
                        </div>
                        <div class="d-flex align-items-baseline gap-3 flex-wrap">
                            <div class="stat-kpi-value text-dark mb-0">{{ number_format($stats['pos_orders'] ?? 0) }} <span class="fs-6 fw-normal text-muted">commandes</span></div>
                            <div class="text-danger fw-bold small">{{ currency($stats['pos_revenue'] ?? 0) }}</div>
                        </div>
                    </div>
                    <div class="stat-kpi-icon bg-danger-subtle text-danger flex-shrink-0">
                        <i class="fas fa-cash-register"></i>
                    </div>
                </div>
            </a>
        </div>
    </div>
    @endif

    @if($canFinanceHub)
    <!-- Executive ERP Synergy Hub (Cockpit Consolidé : Trésorerie, Dépenses, Bénéfice Net & Dépôts) -->
    <div class="card border-0 rounded-4 shadow-xs mb-4" id="section-finances" style="background: #ffffff; border: 1px solid #e2e8f0 !important; overflow: hidden;">
        <div class="card-header bg-white border-bottom border-slate-100 py-3 px-3.5 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2.5">
                <div class="card-header-icon flex-shrink-0" style="width: 36px; height: 36px; border-radius: 10px; background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 0.95rem;">
                    <i class="fas fa-network-wired"></i>
                </div>
                <div>
                    <h5 class="fw-bold text-dark m-0 fs-6 d-flex align-items-center gap-2">
                        <span>Cockpit Exécutif ERP & Trésorerie</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5" style="font-size: 0.68rem; font-weight: 600;">
                            <i class="fas fa-sync-alt me-1"></i> Synchronisé
                        </span>
                    </h5>
                    <p class="text-muted small mb-0">Vue consolidée : Créances clients, Charges d'exploitation, Rentabilité nette et Valorisation logistique</p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('reports.profitability') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5" style="font-size: 0.78rem;">
                    <i class="fas fa-file-invoice-dollar text-primary"></i> <span>Détails P&L</span>
                </a>
            </div>
        </div>

        <div class="card-body p-3.5">
            <div class="row g-3">
                <!-- 1. Trésorerie & Crédits Clients -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="h-100 p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0; display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge rounded-pill px-2 py-0.5 fw-semibold" style="font-size: 0.7rem; background: #fee2e2; color: #dc2626;">
                                    <i class="fas fa-wallet me-1"></i> CRÉANCES CLIENTS
                                </span>
                                <a href="{{ route('client-credits.index') }}" class="text-muted small text-decoration-none" title="Ouvrir le module Crédits">
                                    <i class="fas fa-arrow-up-right-from-square"></i>
                                </a>
                            </div>
                            <div class="fs-5 fw-bold text-dark font-monospace mb-1">
                                {{ currency($erpFinancials['total_debtors'] ?? 0) }}
                            </div>
                            <div class="small text-muted mb-2">
                                Restant dû par <strong>{{ $erpFinancials['debtor_count'] ?? 0 }} client(s)</strong>
                            </div>
                        </div>
                        <div class="pt-2 border-top border-slate-200 d-flex align-items-center justify-content-between small">
                            <span class="text-muted" style="font-size: 0.73rem;">Encaissé ce mois:</span>
                            <span class="fw-bold text-success font-monospace" style="font-size: 0.75rem;">+{{ currency($erpFinancials['collected_month'] ?? 0) }}</span>
                        </div>
                    </div>
                </div>

                <!-- 2. Charges & Dépenses d'Exploitation -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="h-100 p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0; display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge rounded-pill px-2 py-0.5 fw-semibold" style="font-size: 0.7rem; background: #ffedd5; color: #ea580c;">
                                    <i class="fas fa-receipt me-1"></i> DÉPENSES MOIS
                                </span>
                                <a href="{{ route('expenses.index') }}" class="text-muted small text-decoration-none" title="Ouvrir le module Dépenses">
                                    <i class="fas fa-arrow-up-right-from-square"></i>
                                </a>
                            </div>
                            <div class="fs-5 fw-bold text-dark font-monospace mb-1">
                                {{ currency($erpFinancials['month_expenses'] ?? 0) }}
                            </div>
                            <div class="small text-muted mb-2">
                                Charges décaissées ce mois
                            </div>
                        </div>
                        <div class="pt-2 border-top border-slate-200 d-flex align-items-center justify-content-between small">
                            <span class="text-muted" style="font-size: 0.73rem;">Charges récurrentes:</span>
                            <span class="fw-bold text-dark font-monospace" style="font-size: 0.75rem;">{{ currency($erpFinancials['monthly_burn_rate'] ?? 0) }}/m</span>
                        </div>
                    </div>
                </div>

                <!-- 3. Bénéfice Net Réel du Mois -->
                <div class="col-12 col-sm-6 col-xl-3">
                    @php
                        $netProfit = $erpFinancials['profitability']['net_profit'] ?? 0;
                        $marginRate = $erpFinancials['profitability']['margin_rate'] ?? 0;
                        $isProfitPositive = $netProfit >= 0;
                    @endphp
                    <div class="h-100 p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0; display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge rounded-pill px-2 py-0.5 fw-semibold" style="font-size: 0.7rem; background: {{ $isProfitPositive ? '#dcfce7' : '#fee2e2' }}; color: {{ $isProfitPositive ? '#16a34a' : '#dc2626' }};">
                                    <i class="fas fa-chart-line me-1"></i> BÉNÉFICE NET P&L
                                </span>
                                <a href="{{ route('reports.profitability') }}" class="text-muted small text-decoration-none" title="Ouvrir le rapport P&L">
                                    <i class="fas fa-arrow-up-right-from-square"></i>
                                </a>
                            </div>
                            <div class="fs-5 fw-bold {{ $isProfitPositive ? 'text-success' : 'text-danger' }} font-monospace mb-1">
                                {{ ($isProfitPositive ? '+' : '') . currency($netProfit) }}
                            </div>
                            <div class="small text-muted mb-2">
                                Après coûts d'achat & dépenses
                            </div>
                        </div>
                        <div class="pt-2 border-top border-slate-200 d-flex align-items-center justify-content-between small">
                            <span class="text-muted" style="font-size: 0.73rem;">Taux de marge net:</span>
                            <span class="fw-bold font-monospace {{ $marginRate >= 0 ? 'text-success' : 'text-danger' }}" style="font-size: 0.75rem;">{{ $marginRate }}%</span>
                        </div>
                    </div>
                </div>

                <!-- 4. Logistique & Valorisation Stocks -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="h-100 p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0; display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge rounded-pill px-2 py-0.5 fw-semibold" style="font-size: 0.7rem; background: #ede9fe; color: #7c3aed;">
                                    <i class="fas fa-boxes-stacked me-1"></i> STOCKS & DÉPÔTS
                                </span>
                                <a href="{{ route('inventory.index') }}" class="text-muted small text-decoration-none" title="Ouvrir l'inventaire">
                                    <i class="fas fa-arrow-up-right-from-square"></i>
                                </a>
                            </div>
                            <div class="fs-5 fw-bold text-dark font-monospace mb-1">
                                {{ currency($erpFinancials['stock_cost_valuation'] ?? 0) }}
                            </div>
                            <div class="small text-muted mb-2">
                                Valeur marchande au coût d'achat
                            </div>
                        </div>
                        <div class="pt-2 border-top border-slate-200 d-flex align-items-center justify-content-between small">
                            <span class="text-muted" style="font-size: 0.73rem;">Points de vente:</span>
                            <span class="fw-bold text-dark font-monospace" style="font-size: 0.75rem;">
                                <a href="{{ route('stores.index') }}" class="text-decoration-none text-dark">{{ $erpFinancials['active_stores'] ?? 1 }} dépôt(s) actif(s) &rarr;</a>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    @if($canCharts)
    <!-- Section Graphiques (Pro Dashboards Analytics) -->
    <div class="row g-3 g-md-4 dash-section" id="section-charts">
        <!-- Aperçu des revenus (Line Chart) -->
        <div class="col-lg-8">
            <div class="brand-table-card h-100 d-flex flex-column justify-content-between mb-0">
                <div class="card-header-pro">
                    <div class="d-flex align-items-center gap-2.5">
                        <div class="card-header-icon flex-shrink-0 icon-red">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark m-0 fs-6">Aperçu des revenus</h5>
                            <p class="text-muted small mb-0">7 derniers jours &bull; Total: <strong class="text-dark">{{ currency($chartData['weekly_total'] ?? 0) }}</strong></p>
                        </div>
                    </div>
                    <span class="live-status-pill">
                        <span class="live-dot"></span> En direct
                    </span>
                </div>
                <div class="card-body-pro flex-grow-1 d-flex flex-column justify-content-center">
                    <div class="chart-container-revenue">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Répartition des commandes (Donut Chart + Pro Progress Bars) -->
        <div class="col-lg-4">
            <div class="brand-table-card h-100 d-flex flex-column justify-content-between mb-0">
                <div class="card-header-pro">
                    <div class="d-flex align-items-center gap-2.5">
                        <div class="card-header-icon flex-shrink-0 icon-green">
                            <i class="fas fa-chart-pie"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark m-0 fs-6">Répartition commandes</h5>
                            <p class="text-muted small mb-0">Total: <strong>{{ $chartData['status_total'] ?? 0 }} commande(s)</strong></p>
                        </div>
                    </div>
                    <a href="{{ route('orders.index') }}" class="btn-action-link" title="Voir les commandes">
                        <i class="fas fa-arrow-right fs-xs"></i>
                    </a>
                </div>

                <div class="card-body-pro flex-grow-1 d-flex flex-column justify-content-between">
                    <div class="chart-container-donut my-1">
                        <canvas id="orderStatusChart"></canvas>
                    </div>

                    @php
                        $sTotal = max($chartData['status_total'] ?? 1, 1);
                        $compCount = $chartData['status_counts']['completed'] ?? 0;
                        $pendCount = $chartData['status_counts']['pending'] ?? 0;
                        $cancCount = $chartData['status_counts']['cancelled'] ?? 0;
                        $compPct = round(($compCount / $sTotal) * 100);
                        $pendPct = round(($pendCount / $sTotal) * 100);
                        $cancPct = round(($cancCount / $sTotal) * 100);
                    @endphp

                    <!-- Breakdown Bars Pro -->
                    <div class="donut-breakdown-list pt-2 border-top">
                        <div class="breakdown-item">
                            <div class="d-flex justify-content-between align-items-center small mb-1">
                                <span class="d-inline-flex align-items-center gap-1.5 fw-semibold text-dark">
                                    <span class="badge-dot dot-success"></span> Livrée / Complétée
                                </span>
                                <span class="font-monospace fw-bold text-dark">{{ $compCount }} ({{ $compPct }}%)</span>
                            </div>
                            <div class="progress progress-thin">
                                <div class="progress-bar bg-success" style="width: {{ $compPct }}%"></div>
                            </div>
                        </div>

                        <div class="breakdown-item mt-2">
                            <div class="d-flex justify-content-between align-items-center small mb-1">
                                <span class="d-inline-flex align-items-center gap-1.5 fw-semibold text-dark">
                                    <span class="badge-dot dot-warning"></span> En attente
                                </span>
                                <span class="font-monospace fw-bold text-dark">{{ $pendCount }} ({{ $pendPct }}%)</span>
                            </div>
                            <div class="progress progress-thin">
                                <div class="progress-bar bg-warning" style="width: {{ $pendPct }}%"></div>
                            </div>
                        </div>

                        <div class="breakdown-item mt-2">
                            <div class="d-flex justify-content-between align-items-center small mb-1">
                                <span class="d-inline-flex align-items-center gap-1.5 fw-semibold text-dark">
                                    <span class="badge-dot dot-danger"></span> Annulée
                                </span>
                                <span class="font-monospace fw-bold text-dark">{{ $cancCount }} ({{ $cancPct }}%)</span>
                            </div>
                            <div class="progress progress-thin">
                                <div class="progress-bar bg-danger" style="width: {{ $cancPct }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    @if($canRecentOrders || $canStockAlerts)
    <!-- Commandes récentes & Alertes stock (Alignement 100% harmonisé) -->
    <div class="row g-3 g-md-4" id="section-operations">
        @if($canRecentOrders)
        <!-- Commandes récentes -->
        <div class="{{ $canStockAlerts ? 'col-lg-8' : 'col-lg-12' }}" id="section-orders">
            <div class="brand-table-card h-100 mb-0 d-flex flex-column justify-content-between">
                <div>
                    <div class="card-header-pro">
                        <div class="d-flex align-items-center gap-2.5">
                            <div class="card-header-icon flex-shrink-0 icon-blue">
                                <i class="fas fa-receipt"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold text-dark m-0 fs-6">Commandes récentes</h5>
                                <p class="text-muted small mb-0">Dernières transactions enregistrées</p>
                            </div>
                        </div>
                        <a href="{{ route('orders.index') }}" class="btn-brand-light btn-sm d-inline-flex align-items-center gap-1.5">
                            <span>Voir tout</span>
                            <i class="fas fa-arrow-right fs-xs"></i>
                        </a>
                    </div>

                    {{-- Vue Desktop : Table Complète --}}
                    <div class="table-responsive d-none d-md-block">
                        <table class="brand-table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 22%;">Commande</th>
                                    <th style="width: 32%;">Client</th>
                                    <th style="width: 14%;" class="text-center">Articles</th>
                                    <th style="width: 16%;" class="text-center">Statut</th>
                                    <th style="width: 16%;" class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentOrders as $order)
                                <tr style="cursor: pointer;" onclick="window.location='{{ route('orders.show', $order) }}'">
                                    <td>
                                        <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                            <span class="order-ref-badge">
                                                #{{ $order->order_number }}
                                            </span>
                                            @if($order->isPosOrder())
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-1.5 py-0" style="font-size: 0.62rem;">POS</span>
                                            @else
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-1.5 py-0" style="font-size: 0.62rem;">Web</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2.5">
                                            <div class="brand-avatar flex-shrink-0" style="width: 34px; height: 34px; background: var(--gradient-dark); color: white; font-size: 0.75rem; font-weight: 700; border: 1px solid rgba(220, 38, 38, 0.25);">
                                                {{ strtoupper(substr($order->customer_name ?? 'C', 0, 1)) }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="fw-bold text-dark small text-truncate">{{ $order->customer_name }}</div>
                                                <div class="text-muted text-truncate" style="font-size: 0.72rem;">{{ Str::limit($order->customer_email, 22) }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $dashFirstItem = $order->items->first();
                                        @endphp
                                        <div class="d-inline-flex align-items-center gap-1.5">
                                            @if($dashFirstItem)
                                                <img src="{{ $dashFirstItem->product_image }}" alt="{{ $dashFirstItem->product_name }}"
                                                     width="28" height="28"
                                                     class="rounded border flex-shrink-0"
                                                     style="width: 28px; height: 28px; object-fit: contain; background: #ffffff; padding: 1px;"
                                                     onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';"
                                                     loading="lazy">
                                            @endif
                                            <span class="brand-badge info px-2 py-0.5" style="font-size: 0.65rem;">
                                                {{ $order->items_count }} {{ $order->items_count > 1 ? 'Articles' : 'Article' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $st = strtolower($order->status);
                                            $statusClass = match($st) {
                                                'completed', 'livrée', 'payée', 'delivered' => 'success',
                                                'pending', 'en attente' => 'warning',
                                                'en_traitement', 'en traitement' => 'gold',
                                                'en_demande', 'processing', 'en cours' => 'primary',
                                                'ready', 'prête', 'prete' => 'lime',
                                                'reserved', 'réservé' => 'purple',
                                                'shipped', 'expédiée' => 'info',
                                                'cancelled', 'annulée' => 'danger',
                                                default => 'secondary'
                                            };
                                            $statusLabel = match($st) {
                                                'completed' => 'Complétée',
                                                'pending' => 'En attente',
                                                'en_traitement', 'en traitement' => 'En Traitement',
                                                'en_demande' => 'Sur Commande',
                                                'reserved', 'réservé' => 'Réservé',
                                                'processing' => 'En cours',
                                                'ready', 'prête', 'prete' => 'Prête',
                                                'shipped' => 'Expédiée',
                                                'delivered', 'livrée' => 'Livrée',
                                                'cancelled', 'annulée' => 'Annulée',
                                                default => ucfirst($order->status)
                                            };
                                        @endphp
                                        <span class="brand-badge {{ $statusClass }}">
                                            {{ $statusLabel }}
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold text-dark font-monospace">
                                        {{ currency($order->total) }}
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="text-center py-5">
                                            <i class="fas fa-receipt text-muted opacity-25 fs-1 mb-3"></i>
                                            <p class="text-muted mb-0">Aucune commande enregistrée pour l'instant</p>
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Vue Mobile : Cartes Tactiles (Sans scroll horizontal) --}}
                    <div class="d-block d-md-none card-body-pro">
                        @forelse($recentOrders as $order)
                            @php
                                $st = strtolower($order->status);
                                $statusClass = match($st) {
                                    'completed', 'livrée', 'payée', 'delivered' => 'success',
                                    'pending', 'en attente' => 'warning',
                                    'en_traitement', 'en traitement' => 'gold',
                                    'en_demande', 'processing', 'en cours', 'shipped' => 'info',
                                    'ready', 'prête', 'prete' => 'lime',
                                    'reserved', 'réservé' => 'purple',
                                    'cancelled', 'annulée' => 'danger',
                                    default => 'secondary'
                                };
                                $statusLabel = match($st) {
                                    'completed' => 'Complétée',
                                    'pending' => 'En attente',
                                    'en_traitement', 'en traitement' => 'En Traitement',
                                    'en_demande' => 'Sur Commande',
                                    'reserved', 'réservé' => 'Réservé',
                                    'processing' => 'En cours',
                                    'ready', 'prête', 'prete' => 'Prête',
                                    'shipped' => 'Expédiée',
                                    'delivered', 'livrée' => 'Livrée',
                                    'cancelled', 'annulée' => 'Annulée',
                                    default => ucfirst($order->status)
                                };
                            @endphp
                            <a href="{{ route('orders.show', $order) }}" class="mobile-order-card d-block text-decoration-none mb-2.5">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="order-ref-badge">
                                        #{{ $order->order_number }}
                                    </span>
                                    <span class="brand-badge {{ $statusClass }} py-0.5 px-2" style="font-size: 11px;">
                                        {{ $statusLabel }}
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        @if($mobFirstDashItem = $order->items->first())
                                            <img src="{{ $mobFirstDashItem->product_image }}" alt="{{ $mobFirstDashItem->product_name }}"
                                                 width="32" height="32"
                                                 class="rounded border flex-shrink-0"
                                                 style="width: 32px; height: 32px; object-fit: contain; background: #ffffff; padding: 1px;"
                                                 onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';"
                                                 loading="lazy">
                                        @endif
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark small text-truncate">{{ $order->customer_name }}</div>
                                            <div class="text-muted" style="font-size: 11px;">
                                                <span>{{ $order->created_at->format('d/m/Y H:i') }}</span> &bull; 
                                                <span>{{ $order->items_count }} art.</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold text-dark font-monospace">{{ currency($order->total) }}</div>
                                        <div class="text-danger small" style="font-size: 11px;">Détails <i class="fas fa-chevron-right ms-0.5"></i></div>
                                    </div>
                                </div>
                            </a>
                        @empty
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-receipt opacity-25 fs-2 mb-2"></i>
                                <p class="small mb-0">Aucune commande récente</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
        @endif

        @if($canStockAlerts)
        <!-- Widget Alertes Stock (Design Pro Wina Shop) -->
        <div class="{{ $canRecentOrders ? 'col-lg-4' : 'col-lg-12' }}" id="section-stock">
            <div class="brand-table-card h-100 mb-0 d-flex flex-column justify-content-between">
                <div>
                    <div class="card-header-pro">
                        <div class="d-flex align-items-center gap-2.5">
                            <div class="card-header-icon icon-amber">
                                <i class="fas fa-boxes-stacked"></i>
                            </div>
                            <div class="min-w-0">
                                <h5 class="fw-bold text-dark m-0 fs-6">Alertes de stock</h5>
                                <p class="text-muted small mb-0 text-truncate">
                                    @if(($quickStats['low_stock_total'] ?? 0) > count($lowStockProducts))
                                        {{ count($lowStockProducts) }} plus urgents affichés
                                    @else
                                        Réapprovisionnement requis
                                    @endif
                                </p>
                            </div>
                        </div>
                        @if(($quickStats['low_stock_total'] ?? 0) > 0)
                            <span class="stock-header-badge">
                                <span class="badge-dot dot-danger"></span>
                                {{ $quickStats['low_stock_total'] }} {{ $quickStats['low_stock_total'] > 1 ? 'articles' : 'article' }}
                            </span>
                        @endif
                    </div>

                    <div class="card-body-pro">
                        @if(count($lowStockProducts) > 0)
                            <div class="stock-alert-list">
                                @foreach($lowStockProducts as $product)
                                    @php
                                        $stockVal = max(0, (int)$product->stock);
                                        $isOutOfStock = $stockVal === 0;
                                        $threshold = max(2, (int)($product->min_stock ?? 5));
                                        $pct = min(100, max(8, ($stockVal / $threshold) * 100));
                                    @endphp
                                    <a href="{{ route('products.edit', $product) }}" class="stock-alert-item" title="Modifier le produit {{ $product->name }}">
                                        <!-- Vignette Produit avec badge overlay -->
                                        <div class="stock-img-box flex-shrink-0">
                                            <img src="{{ $product->thumbnail }}" alt="{{ $product->name }}" onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';">
                                            @if($isOutOfStock)
                                                <span class="stock-img-pill" title="Rupture"><i class="fas fa-times"></i></span>
                                            @endif
                                        </div>

                                        <!-- Titre & Détails Produit -->
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="stock-item-title text-truncate">{{ $product->name }}</div>
                                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                                <span class="stock-sku-badge">{{ $product->sku ?? ('#'.$product->id) }}</span>
                                                @if((float)$product->active_price > 0)
                                                    <span class="stock-price-text">&bull; {{ currency($product->active_price) }}</span>
                                                @endif
                                            </div>
                                            <!-- Mini-jauge de niveau de stock -->
                                            <div class="stock-micro-progress mt-1.5">
                                                <div class="progress-bar {{ $isOutOfStock ? 'bg-danger' : 'bg-warning' }}" style="width: {{ $isOutOfStock ? '100%' : $pct.'%' }}; opacity: {{ $isOutOfStock ? '0.35' : '1' }};"></div>
                                            </div>
                                        </div>

                                        <!-- Badge Statut & Stock Restant -->
                                        <div class="text-end flex-shrink-0 ms-1 d-flex align-items-center gap-1.5">
                                            <div>
                                                @if($isOutOfStock)
                                                    <span class="stock-status-badge out-of-stock">
                                                        <i class="fas fa-ban"></i>
                                                        <span>Épuisé</span>
                                                    </span>
                                                    <div class="stock-count-sub text-danger font-monospace">0 en stock</div>
                                                @else
                                                    <span class="stock-status-badge low-stock">
                                                        <i class="fas fa-exclamation-triangle"></i>
                                                        <span>Critique</span>
                                                    </span>
                                                    <div class="stock-count-sub text-warning font-monospace">{{ $stockVal }} restant(s)</div>
                                                @endif
                                            </div>
                                            <i class="fas fa-chevron-right stock-chevron d-none d-sm-inline-block"></i>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-4">
                                <div class="brand-avatar mx-auto mb-3" style="background: #f0fdf4; color: #16a34a; width: 56px; height: 56px; font-size: 22px; border-radius: 14px;">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">Niveaux de stock parfaits</h6>
                                <p class="text-muted small mb-0">Tous vos produits sont au-dessus du seuil de réapprovisionnement.</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Footer Action Pro -->
                <div class="card-footer-pro">
                    <a href="{{ route('inventory.index') }}" class="btn-brand-primary stock-footer-cta">
                        <span>Gérer l'inventaire</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
        @endif
    </div>
    @endif

    @if($canActivityFeed)
    <!-- Traçabilité & Journal d'Activité en Direct (Audit Trail) -->
    <div class="card border-0 rounded-4 shadow-xs mt-3 mt-md-4 mb-2" id="section-audit" style="background: #ffffff; border: 1px solid #e2e8f0 !important;">
        <div class="card-header bg-white border-bottom border-slate-100 py-3 px-3.5 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2.5">
                <div class="card-header-icon flex-shrink-0 icon-dark" style="width: 36px; height: 36px; border-radius: 10px; background: #0f172a; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 0.95rem;">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div>
                    <h5 class="fw-bold text-dark m-0 fs-6 d-flex align-items-center gap-2">
                        <span>Journal d'Activité & Traçabilité en Direct</span>
                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-0.5" style="font-size: 0.68rem;">Audit Trail</span>
                    </h5>
                    <p class="text-muted small mb-0">Dernières opérations critiques enregistrées par vos collaborateurs</p>
                </div>
            </div>
            <a href="{{ route('activity-logs.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5" style="font-size: 0.78rem;">
                <span>Consulter le journal complet</span>
                <i class="fas fa-arrow-right fs-xs"></i>
            </a>
        </div>
        <div class="card-body p-0">
            @if(isset($erpFinancials['recent_activities']) && count($erpFinancials['recent_activities']) > 0)
                <div class="table-responsive">
                    <table class="brand-table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th style="width: 18%;">Date & Heure</th>
                                <th style="width: 20%;">Utilisateur / Rôle</th>
                                <th style="width: 15%;">Module</th>
                                <th style="width: 15%;">Action</th>
                                <th style="width: 32%;">Description de l'opération</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($erpFinancials['recent_activities'] as $act)
                            <tr>
                                <td class="text-muted small font-monospace">
                                    <i class="far fa-clock text-slate-400 me-1"></i>{{ $act->created_at->diffForHumans() }}
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="brand-avatar flex-shrink-0" style="width: 28px; height: 28px; font-size: 0.7rem; font-weight: 700; background: var(--gradient-dark); color: #ffffff;">
                                            {{ strtoupper(substr($act->user->name ?? 'S', 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark small text-truncate">{{ $act->user->name ?? 'Système' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border px-2 py-1" style="font-size: 0.72rem;">
                                        {{ ucfirst($act->module ?? 'Général') }}
                                    </span>
                                </td>
                                <td>
                                    <span class="brand-badge {{ in_array(strtolower($act->action ?? ''), ['delete', 'destroy', 'suppression', 'cancel']) ? 'danger' : (in_array(strtolower($act->action ?? ''), ['create', 'store', 'création']) ? 'success' : 'info') }} px-2 py-0.5" style="font-size: 0.68rem;">
                                        {{ ucfirst($act->action ?? 'Action') }}
                                    </span>
                                </td>
                                <td class="text-dark small text-truncate" style="max-width: 300px;">
                                    {{ $act->description ?? 'Opération effectuée' }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-shield-halved opacity-25 fs-2 mb-2"></i>
                    <p class="small mb-0">Toutes les actions système sont enregistrées en toute sécurité.</p>
                </div>
            @endif
        </div>
    </div>
    @endif

    @if(!$canQuickActions && !$canKpis && !$canFinanceHub && !$canCharts && !$canRecentOrders && !$canStockAlerts && !$canActivityFeed)
        <div class="card border-0 rounded-4 shadow-xs p-5 text-center bg-white border">
            <i class="fas fa-user-lock text-muted opacity-50 mb-3" style="font-size: 2.5rem;"></i>
            <h5 class="fw-bold text-dark">Accès limité au tableau de bord</h5>
            <p class="text-muted small mb-0">Aucune section du tableau de bord n'est activée pour votre rôle actuel. Utilisez le menu latéral pour accéder à vos sections autorisées.</p>
        </div>
    @endif
</div>

<!-- Chart.js Integration with Real Controller Data -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    (function() {
        function initDashboard() {
            const revenueCanvas = document.getElementById('revenueChart');
            if (!revenueCanvas) return;

            // Destroy existing charts if canvas reused
            if (typeof Chart !== 'undefined') {
                const oldRev = Chart.getChart(revenueCanvas);
                if (oldRev) oldRev.destroy();
                const statusCanvas = document.getElementById('orderStatusChart');
                if (statusCanvas) {
                    const oldStatus = Chart.getChart(statusCanvas);
                    if (oldStatus) oldStatus.destroy();
                }
            }

            const chartOptions = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#ffffff',
                        bodyColor: '#ffffff',
                        titleFont: { size: 12, family: "'Roboto', sans-serif" },
                        bodyFont: { size: 12, weight: 'normal', family: "'Roboto', sans-serif" },
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                return ' ' + context.parsed.y.toLocaleString() + ' DH';
                            }
                        }
                    }
                },
                scales: {
                    y: { 
                        beginAtZero: true, 
                        grid: { borderDash: [4, 4], color: '#f1f5f9' },
                        ticks: { 
                            color: '#94a3b8', 
                            font: { size: 10, family: "'Roboto', sans-serif" },
                            maxTicksLimit: 5,
                            callback: function(val) {
                                return val >= 1000 ? (val/1000) + 'k DH' : val + ' DH';
                            }
                        }
                    },
                    x: { 
                        grid: { display: false },
                        ticks: { 
                            color: '#94a3b8', 
                            font: { size: 10, family: "'Roboto', sans-serif" },
                            maxRotation: 0,
                            autoSkip: true,
                            maxTicksLimit: window.innerWidth < 576 ? 4 : 7
                        }
                    }
                }
            };

            // Dynamic Weekly Revenue Chart from Controller
            const revenueCtx = revenueCanvas.getContext('2d');
            const revGradient = revenueCtx.createLinearGradient(0, 0, 0, 240);
            revGradient.addColorStop(0, 'rgba(220, 38, 38, 0.22)');
            revGradient.addColorStop(1, 'rgba(220, 38, 38, 0.0)');

            const weeklyLabels = {!! json_encode($chartData['weekly_labels']) !!};
            const weeklyValues = {!! json_encode($chartData['weekly_values']) !!};

            new Chart(revenueCtx, {
                type: 'line',
                data: {
                    labels: weeklyLabels,
                    datasets: [{
                        label: 'Revenus',
                        data: weeklyValues,
                        borderColor: '#dc2626',
                        backgroundColor: revGradient,
                        borderWidth: 2.5,
                        tension: 0.35,
                        fill: true,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#dc2626',
                        pointBorderWidth: 2,
                        pointRadius: 3.5,
                        pointHoverRadius: 6
                    }]
                },
                options: chartOptions
            });

            // Dynamic Order Distribution Donut Chart
            const statusCanvas = document.getElementById('orderStatusChart');
            if (statusCanvas) {
                const statusCtx = statusCanvas.getContext('2d');
                const statusValues = {!! json_encode($chartData['status_values']) !!};

                new Chart(statusCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Complétée', 'En attente', 'Annulée'],
                        datasets: [{
                            data: statusValues,
                            backgroundColor: ['#10b981', '#f59e0b', '#dc2626'],
                            borderWidth: 0,
                            hoverOffset: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '74%',
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                padding: 10,
                                cornerRadius: 8,
                                callbacks: {
                                    label: function(context) {
                                        return ' ' + context.label + ': ' + context.parsed + ' commande(s)';
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // Auto-refresh real-time online clients count every 20 seconds
            if (window._liveClientsTimer) clearInterval(window._liveClientsTimer);
            window._liveClientsTimer = setInterval(function() {
                fetch("{{ route('dashboard.live-clients') }}")
                    .then(r => r.ok ? r.json() : null)
                    .then(data => {
                        if (data && typeof data.online_clients !== 'undefined') {
                            document.querySelectorAll('.live-clients-badge').forEach(el => {
                                el.textContent = data.online_clients;
                            });
                            document.querySelectorAll('.total-clients-display').forEach(el => {
                                el.textContent = Number(data.total_clients).toLocaleString('fr-FR');
                            });
                        }
                    })
                    .catch(() => {});
            }, 20000);

            // Sync initial hash and setup tracking
            syncHashTab();
            setupSectionObserver();
        }

        // Synchronized Subnav Navigation for Dashboard sections (#general, #finances, etc.)
        window.switchDashboardTab = function(tabName, ev) {
            if (ev && typeof ev.preventDefault === 'function') {
                ev.preventDefault();
            }
            if (!tabName) tabName = 'general';
            tabName = tabName.toLowerCase().replace('#', '');

            // Update subnav pill styles
            document.querySelectorAll('.subnav-pills-bar .subnav-pill').forEach(pill => {
                if (pill.getAttribute('data-tab') === tabName) {
                    pill.classList.add('active');
                } else {
                    pill.classList.remove('active');
                }
            });

            const targetMap = {
                general: document.getElementById('general'),
                finances: document.getElementById('section-finances'),
                charts: document.getElementById('section-charts'),
                orders: document.getElementById('section-orders') || document.getElementById('section-operations'),
                stock: document.getElementById('section-stock') || document.getElementById('section-operations'),
                audit: document.getElementById('section-audit')
            };

            const targetEl = targetMap[tabName];
            if (targetEl) {
                targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }

            try {
                history.replaceState(null, null, '#' + tabName);
            } catch (e) {}
        };

        function syncHashTab() {
            const hash = (window.location.hash || '').replace('#', '').toLowerCase();
            if (hash) {
                window.switchDashboardTab(hash);
            }
        }

        // Active section tracking via IntersectionObserver
        function setupSectionObserver() {
            if (!('IntersectionObserver' in window)) return;

            const observerOptions = {
                root: null,
                rootMargin: '-80px 0px -65% 0px',
                threshold: 0
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const id = entry.target.id;
                        let tab = 'general';
                        if (id === 'section-finances') tab = 'finances';
                        else if (id === 'section-charts') tab = 'charts';
                        else if (id === 'section-operations' || id === 'section-orders') tab = 'orders';
                        else if (id === 'section-stock') tab = 'stock';
                        else if (id === 'section-audit') tab = 'audit';

                        document.querySelectorAll('.subnav-pills-bar .subnav-pill').forEach(pill => {
                            pill.classList.toggle('active', pill.getAttribute('data-tab') === tab);
                        });
                    }
                });
            }, observerOptions);

            ['general', 'section-finances', 'section-charts', 'section-operations', 'section-audit'].forEach(id => {
                const el = document.getElementById(id);
                if (el) observer.observe(el);
            });
        }

        if (document.readyState !== 'loading') {
            initDashboard();
        } else {
            document.addEventListener('DOMContentLoaded', initDashboard);
        }

        window.addEventListener('hashchange', syncHashTab);
        document.addEventListener('spa:navigated', function() {
            setTimeout(initDashboard, 60);
        });
    })();
</script>
@endsection
