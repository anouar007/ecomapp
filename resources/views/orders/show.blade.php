@extends('layouts.app')

@section('title', ($order->isDevisRequest() ? ($order->isDevisFacture() ? 'Devis converti en Facture #' : 'Demande de Devis #') : 'Commande #') . $order->order_number)

@push('styles')
<style>
.order-history-filter-pill {
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #475569;
    border-radius: 9999px;
    padding: 0.25rem 0.72rem;
    font-size: 0.75rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
}
.order-history-filter-pill:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.order-history-filter-pill.active {
    background: #0f172a;
    color: #ffffff;
    border-color: #0f172a;
}
.order-history-timeline {
    position: relative;
    padding-left: 2rem;
}
.order-history-timeline::before {
    content: '';
    position: absolute;
    left: 13px;
    top: 8px;
    bottom: 8px;
    width: 2px;
    background: #e2e8f0;
}
.order-history-item {
    position: relative;
    padding-bottom: 1.15rem;
}
.order-history-item:last-child {
    padding-bottom: 0;
}
.order-history-node {
    position: absolute;
    left: -2rem;
    top: 2px;
    width: 28px;
    height: 28px;
    border-radius: 9999px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.72rem;
    border: 2px solid #ffffff;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.1);
    z-index: 2;
}
.order-history-card {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 0.85rem 1rem;
    transition: border-color 0.15s ease, background-color 0.15s ease;
}
.order-history-card:hover {
    background: #ffffff;
    border-color: #cbd5e1;
}
.order-diff-chip {
    display: inline-flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.35rem;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 0.22rem 0.55rem;
    font-size: 0.76rem;
}
</style>
@endpush

@section('content')
    @php
        $showTaxMode = $order->normalized_tax_mode;
        $showStLower = strtolower((string) $order->status);
        $normalizedShowStatus = match ($showStLower) {
            'delivered', 'livrée' => 'delivered',
            'livraison_incomplete', 'livraison incomplète' => 'livraison_incomplete',
            'shipped', 'expédiée' => 'shipped',
            'ready', 'prête', 'prete' => 'ready',
            'processing', 'en cours' => 'processing',
            'en_traitement', 'en traitement' => 'en_traitement',
            'en_demande' => 'en_demande',
            'reserved', 'réservé' => 'reserved',
            'cancelled', 'annulée' => 'cancelled',
            'retour' => 'retour',
            default => 'pending',
        };
        $showStatusText = match ($normalizedShowStatus) {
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
            default => 'En attente',
        };
        $showStatusDot = match ($normalizedShowStatus) {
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
            default => 'amber',
        };
        $showStatusClass = match ($normalizedShowStatus) {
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
            default => 'warning',
        };
        $showPayLower = strtolower((string) $order->payment_status);
        $showPayBadgeClass = match ($showPayLower) {
            'paid', 'payé' => 'pay-badge-paid',
            'partial', 'partiel' => 'pay-badge-partial',
            'failed', 'échoué' => 'pay-badge-failed',
            'refunded', 'remboursé' => 'pay-badge-refunded',
            default => 'pay-badge-pending',
        };
        $showPayIcon = match ($showPayLower) {
            'paid', 'payé' => 'fa-check-circle',
            'partial', 'partiel' => 'fa-circle-half-stroke',
            'failed', 'échoué' => 'fa-exclamation-circle',
            'refunded', 'remboursé' => 'fa-undo',
            default => 'fa-clock',
        };
        $normalizedShowPayStatus = match ($showPayLower) {
            'paid', 'payé' => 'paid',
            'partial', 'partiel' => 'partial',
            'failed', 'échoué' => 'failed',
            'refunded', 'remboursé' => 'refunded',
            default => 'pending',
        };
        $showPayShortLabel = match ($showPayLower) {
            'paid', 'payé' => 'Payé',
            'partial', 'partiel' => 'Avance',
            'failed', 'échoué' => 'Échoué',
            'refunded', 'remboursé' => 'Remboursé',
            default => 'En attente',
        };
        $showPayFullText = match ($showPayLower) {
            'paid', 'payé' => 'Règlement Confirmé (Payé)',
            'partial', 'partiel' => 'Avance',
            'failed', 'échoué' => 'Paiement Échoué',
            'refunded', 'remboursé' => 'Commande Remboursée',
            default => 'En attente de paiement',
        };
        $showMethodLabel = match (strtolower((string) $order->payment_method)) {
            'cash' => 'Espèces',
            'card' => 'Carte bancaire',
            'virement', 'bank_transfer' => 'Virement bancaire',
            'cheque', 'chèque' => 'Chèque',
            'credit' => 'Crédit client',
            'cod', 'cash_on_delivery' => 'COD (À la livraison)',
            'other' => 'Autre',
            default => ucfirst(str_replace('_', ' ', $order->payment_method ?: 'Non spécifié')),
        };
        $canEditOrderShow = auth()->user()?->can('manage_orders') || auth()->user()?->can('edit_orders') || ($order->isDevisRequest() && auth()->user()?->can('manage_invoices'));
        $isDevisShow = $order->isDevisRequest();
        $backRouteShow = $order->trashed()
            ? route('orders.trash')
            : ($isDevisShow ? route('devis-requests.index') : ($order->isPosOrder() ? route('orders.pos') : route('orders.index')));
        $backLabelShow = $order->trashed()
            ? 'Corbeille Commandes'
            : ($isDevisShow ? 'Demandes de Devis' : ($order->isPosOrder() ? 'Commandes POS' : 'Commandes Site Web'));
        $showCleanPhone = '';
        if ($order->customer_phone) {
            $showCleanPhone = preg_replace('/[^0-9]/', '', (string) $order->customer_phone);
            if (str_starts_with($showCleanPhone, '0')) {
                $showCleanPhone = '212' . substr($showCleanPhone, 1);
            }
        }
    @endphp

    <div class="order-show-page">
    @if($order->trashed())
        <div class="alert alert-danger border-danger-subtle rounded-4 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-danger text-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px;">
                    <i class="fas fa-trash-restore"></i>
                </div>
                <div>
                    <div class="fw-bold text-danger-emphasis">Cette commande est dans la corbeille (Admin uniquement)</div>
                    <div class="small text-muted">
                        Supprimée par <strong>{{ $order->deletedByUser?->name ?? 'Système' }}</strong>
                        le {{ $order->deleted_at?->format('d/m/Y à H:i') }}.
                        Les autres utilisateurs ne peuvent plus voir cette commande.
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('orders.trash') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                    <i class="fas fa-arrow-left me-1"></i> Retour à la corbeille
                </a>
                <form method="POST" action="{{ route('orders.restore', $order->id) }}" class="d-inline" onsubmit="return confirm('Restaurer la commande #{{ $order->order_number }} ?');">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">
                        <i class="fas fa-undo me-1"></i> Restaurer
                    </button>
                </form>
                <form method="POST" action="{{ route('orders.force-delete', $order->id) }}" class="d-inline" onsubmit="return confirm('Supprimer définitivement la commande #{{ $order->order_number }} ? Cette action est irréversible.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3">
                        <i class="fas fa-trash me-1"></i> Supprimer définitivement
                    </button>
                </form>
            </div>
        </div>
    @endif
    <!-- Executive Order Hero Header + 4-KPI Summary Strip -->
    <div class="order-show-hero order-hero-accent-{{ $normalizedShowStatus }}">
        <div class="order-show-hero-top">
            <div class="w-100 d-md-flex align-items-start justify-content-between gap-3">
                <!-- Mobile App Top Bar (< 768px) -->
                <div class="order-mobile-topbar d-flex d-md-none">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <a href="{{ $backRouteShow }}"
                           class="order-mobile-back-btn"
                           title="Retour">
                            <i class="fas fa-arrow-left"></i>
                        </a>
                        <div class="min-w-0">
                            <div class="d-flex align-items-center gap-1.5">
                                <h1 class="order-hero-title text-truncate">
                                    <span class="font-monospace text-dark">#{{ $order->order_number }}</span>
                                </h1>
                                <button type="button"
                                        class="order-copy-inline-btn"
                                        onclick="copyShowOrderNumber('{{ $order->order_number }}', this)"
                                        title="Copier le N° de commande">
                                    <i class="far fa-copy"></i>
                                </button>
                            </div>
                            <div class="text-muted" style="font-size: 0.72rem;">
                                {{ $order->created_at->format('d/m/Y à H:i') }}
                            </div>
                        </div>
                    </div>
                    <span class="order-channel-pill {{ $order->isPosOrder() ? 'is-pos' : 'is-web' }} flex-shrink-0">
                        <i class="fas {{ $order->isPosOrder() ? 'fa-store' : 'fa-globe' }}"></i>
                        <span>{{ $order->isPosOrder() ? 'POS' : 'Web' }}</span>
                    </span>
                </div>

                <!-- Left Title & Pills (Desktop & Pills Row shared cleanly with zero duplicate IDs) -->
                <div class="d-flex align-items-start gap-3 min-w-0 flex-grow-1">
                    <div class="order-show-hero-icon d-none d-md-flex">
                        <i class="fas {{ $order->isPosOrder() ? 'fa-cash-register' : 'fa-receipt' }}"></i>
                    </div>
                    <div class="min-w-0 flex-grow-1">
                        <div class="d-none d-md-flex align-items-center gap-2 text-muted small mb-1 flex-wrap">
                            <a href="{{ $backRouteShow }}" class="text-decoration-none text-muted fw-medium">
                                {{ $backLabelShow }}
                            </a>
                            <i class="fas fa-chevron-right" style="font-size: 9px;"></i>
                            <span class="text-dark fw-semibold font-monospace">#{{ $order->order_number }}</span>
                            <i class="fas fa-chevron-right" style="font-size: 9px;"></i>
                            <span class="text-muted">Détails</span>
                        </div>

                        <div class="d-flex align-items-center gap-2 flex-wrap order-hero-pills">
                            <span class="order-hero-title d-none d-md-inline">
                                {{ $isDevisShow ? ($order->isDevisFacture() ? 'Devis → Facture' : 'Demande de Devis') : 'Commande' }} <span class="font-monospace text-dark">#{{ $order->order_number }}</span>
                            </span>
                            <button type="button"
                                    class="order-copy-inline-btn d-none d-md-inline-flex"
                                    onclick="copyShowOrderNumber('{{ $order->order_number }}', this)"
                                    title="Copier le N° de commande">
                                <i class="far fa-copy"></i>
                            </button>

                            <span class="order-channel-pill {{ $order->isPosOrder() ? 'is-pos' : 'is-web' }} d-none d-md-inline-flex">
                                <i class="fas {{ $order->isPosOrder() ? 'fa-store' : 'fa-globe' }}"></i>
                                <span>{{ $order->isPosOrder() ? 'Caisse POS' : 'Site Web' }}</span>
                            </span>

                            @if($order->is_edited)
                                <span class="order-edited-pill" title="{{ $order->edited_tooltip }}">
                                    <i class="fas fa-pen-to-square"></i>
                                    <span>Modifiée</span>
                                </span>
                            @endif

                            @if($canEditOrderShow)
                                <div class="dropdown d-inline-block">
                                    <button type="button"
                                            class="brand-badge brand-badge-btn {{ $showStatusClass }} status-pill-{{ $normalizedShowStatus }} dropdown-toggle"
                                            data-bs-toggle="dropdown"
                                            data-bs-auto-close="true"
                                            data-current-status="{{ $normalizedShowStatus }}"
                                            data-en-traitement-reason="{{ $order->en_traitement_reason ?? '' }}"
                                            data-cancellation-reason="{{ $order->cancellation_reason ?? '' }}"
                                            data-retour-reason="{{ $order->retour_reason ?? '' }}"
                                            data-items='{{ json_encode($order->items->map(fn($it) => ["id" => $it->id, "name" => $it->clean_product_name, "variant" => $it->variant_name, "image" => $it->product_image, "quantity" => (int) $it->quantity, "delivered_quantity" => (int) ($it->delivered_quantity ?? 0)])->values(), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}'
                                            aria-expanded="false"
                                            id="show-status-pill-{{ $order->id }}"
                                            title="Changer le statut de la commande">
                                        <span class="status-dot dot-{{ $showStatusDot }}"></span>
                                        <span>{{ $showStatusText }}</span>
                                        <i class="fas fa-chevron-down ms-0.5" style="font-size: 0.6rem;"></i>
                                    </button>
                                    <ul class="dropdown-menu shadow-lg border rounded-3 p-1.5 status-dropdown-menu" aria-labelledby="show-status-pill-{{ $order->id }}">
                                        <li class="dropdown-header text-uppercase text-muted fw-bold px-2 py-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">Statut de livraison</li>
                                        <li>
                                            <button type="button" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedShowStatus === 'pending' ? 'active' : '' }}" onclick="quickUpdateShowStatus({{ $order->id }}, 'pending')">
                                                <span><span class="status-dot dot-amber me-1.5"></span> En attente</span>
                                                @if($normalizedShowStatus === 'pending') <i class="fas fa-check text-amber small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedShowStatus === 'en_traitement' ? 'active' : '' }}" onclick="quickUpdateShowStatus({{ $order->id }}, 'en_traitement')">
                                                <span><span class="status-dot dot-gold me-1.5"></span> En Traitement</span>
                                                @if($normalizedShowStatus === 'en_traitement') <i class="fas fa-check text-gold small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedShowStatus === 'en_demande' ? 'active' : '' }}" onclick="quickUpdateShowStatus({{ $order->id }}, 'en_demande')">
                                                <span><span class="status-dot dot-indigo me-1.5"></span> Sur Commande</span>
                                                @if($normalizedShowStatus === 'en_demande') <i class="fas fa-check text-indigo small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedShowStatus === 'reserved' ? 'active' : '' }}" onclick="quickUpdateShowStatus({{ $order->id }}, 'reserved')">
                                                <span><span class="status-dot dot-purple me-1.5"></span> Réservé</span>
                                                @if($normalizedShowStatus === 'reserved') <i class="fas fa-check text-purple small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedShowStatus === 'processing' ? 'active' : '' }}" onclick="quickUpdateShowStatus({{ $order->id }}, 'processing')">
                                                <span><span class="status-dot dot-blue me-1.5"></span> En cours</span>
                                                @if($normalizedShowStatus === 'processing') <i class="fas fa-check text-primary small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedShowStatus === 'ready' ? 'active' : '' }}" onclick="quickUpdateShowStatus({{ $order->id }}, 'ready')">
                                                <span><span class="status-dot dot-lime me-1.5"></span> Prête</span>
                                                @if($normalizedShowStatus === 'ready') <i class="fas fa-check text-lime small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedShowStatus === 'shipped' ? 'active' : '' }}" onclick="quickUpdateShowStatus({{ $order->id }}, 'shipped')">
                                                <span><span class="status-dot dot-teal me-1.5"></span> Expédiée</span>
                                                @if($normalizedShowStatus === 'shipped') <i class="fas fa-check text-teal small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedShowStatus === 'livraison_incomplete' ? 'active' : '' }}" style="color: #047857;" onclick="quickUpdateShowStatus({{ $order->id }}, 'livraison_incomplete')">
                                                <span><span class="status-dot dot-livraison-incomplete me-1.5"></span> Livraison incomplète</span>
                                                @if($normalizedShowStatus === 'livraison_incomplete') <i class="fas fa-check small" style="color: #059669;"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedShowStatus === 'delivered' ? 'active' : '' }}" onclick="quickUpdateShowStatus({{ $order->id }}, 'delivered')">
                                                <span><span class="status-dot dot-green me-1.5"></span> Livrée</span>
                                                @if($normalizedShowStatus === 'delivered') <i class="fas fa-check text-delivered small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedShowStatus === 'retour' ? 'active' : '' }}" style="color: #c2410c;" onclick="quickUpdateShowStatus({{ $order->id }}, 'retour')">
                                                <span><span class="status-dot dot-retour me-1.5"></span> Retour</span>
                                                @if($normalizedShowStatus === 'retour') <i class="fas fa-check small" style="color: #ea580c;"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between text-danger {{ $normalizedShowStatus === 'cancelled' ? 'active' : '' }}" onclick="quickUpdateShowStatus({{ $order->id }}, 'cancelled')">
                                                <span><span class="status-dot dot-red me-1.5"></span> Annulée</span>
                                                @if($normalizedShowStatus === 'cancelled') <i class="fas fa-check text-danger small"></i> @endif
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            @else
                                <span class="brand-badge brand-badge-btn {{ $showStatusClass }} status-pill-{{ $normalizedShowStatus }}">
                                    <span class="status-dot dot-{{ $showStatusDot }}"></span>
                                    <span>{{ $showStatusText }}</span>
                                </span>
                            @endif

                            <div class="dropdown d-inline-block">
                                <button type="button"
                                        class="tax-mode-pill tax-mode-{{ $showTaxMode }} dropdown-toggle"
                                        data-bs-toggle="dropdown"
                                        data-bs-auto-close="true"
                                        aria-expanded="false"
                                        id="show-tax-pill-{{ $order->id }}"
                                        title="Changer le régime TTC / HT">
                                    <span id="show-tax-label-{{ $order->id }}">{{ $order->tax_mode_label }}</span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                                <ul class="dropdown-menu shadow-lg border rounded-3 p-1.5 status-dropdown-menu tax-dropdown-menu" aria-labelledby="show-tax-pill-{{ $order->id }}">
                                    <li class="dropdown-header text-uppercase text-muted fw-bold px-2 py-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">Régime fiscal</li>
                                    <li>
                                        <button type="button" data-tax-mode="ttc" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $showTaxMode === 'ttc' ? 'active' : '' }}" onclick="quickUpdateShowTaxMode({{ $order->id }}, 'ttc')">
                                            <span><span class="status-dot tax-dot-ttc me-1.5"></span> TTC</span>
                                            @if($showTaxMode === 'ttc') <i class="fas fa-check text-primary small"></i> @endif
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" data-tax-mode="ht" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $showTaxMode === 'ht' ? 'active' : '' }}" onclick="quickUpdateShowTaxMode({{ $order->id }}, 'ht')">
                                            <span><span class="status-dot tax-dot-ht me-1.5"></span> HT</span>
                                            @if($showTaxMode === 'ht') <i class="fas fa-check text-warning small"></i> @endif
                                        </button>
                                    </li>
                                </ul>
                            </div>

                            @php
                                $showDeliveryType = $order->effective_delivery_type;
                                $showDeliveryIcon = match ($showDeliveryType) {
                                    'our_team' => 'fa-people-carry-box',
                                    'ozon' => 'fa-box-open',
                                    'autre' => 'fa-truck-arrow-right',
                                    default => 'fa-store',
                                };
                            @endphp
                            @if($canEditOrderShow)
                                <div class="dropdown d-inline-block">
                                    <button type="button"
                                            class="delivery-type-pill delivery-type-{{ $showDeliveryType }} dropdown-toggle"
                                            data-bs-toggle="dropdown"
                                            data-bs-auto-close="true"
                                            data-shipping-cost="{{ round((float) ($order->shipping_cost ?? 0), 2) }}"
                                            data-suggested-shipping="{{ \App\Services\DeliveryService::getDeliveryCost($order->shipping_city, 40.0) }}"
                                            data-shipping-city="{{ $order->shipping_city ?? '' }}"
                                            aria-expanded="false"
                                            id="show-delivery-pill-{{ $order->id }}"
                                            title="Changer le type de livraison">
                                        <i class="fas {{ $showDeliveryIcon }}" id="show-delivery-icon-{{ $order->id }}"></i>
                                        <span id="show-delivery-label-{{ $order->id }}">{{ $order->effective_delivery_type_label }}</span>
                                        <i class="fas fa-chevron-down"></i>
                                    </button>
                                    <ul class="dropdown-menu shadow-lg border rounded-3 p-1.5 status-dropdown-menu" aria-labelledby="show-delivery-pill-{{ $order->id }}">
                                        <li class="dropdown-header text-uppercase text-muted fw-bold px-2 py-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">Type de livraison</li>
                                        <li>
                                            <button type="button" data-delivery-type="store" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $showDeliveryType === 'store' ? 'active' : '' }}" onclick="quickUpdateShowDeliveryType({{ $order->id }}, 'store')">
                                                <span><span class="status-dot delivery-dot-store me-1.5"></span> Store</span>
                                                @if($showDeliveryType === 'store') <i class="fas fa-check text-danger small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" data-delivery-type="our_team" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $showDeliveryType === 'our_team' ? 'active' : '' }}" onclick="quickUpdateShowDeliveryType({{ $order->id }}, 'our_team')">
                                                <span><span class="status-dot delivery-dot-our_team me-1.5"></span> Livreur</span>
                                                @if($showDeliveryType === 'our_team') <i class="fas fa-check text-primary small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" data-delivery-type="ozon" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $showDeliveryType === 'ozon' ? 'active' : '' }}" onclick="quickUpdateShowDeliveryType({{ $order->id }}, 'ozon')">
                                                <span><span class="status-dot delivery-dot-ozon me-1.5"></span> Ozon</span>
                                                @if($showDeliveryType === 'ozon') <i class="fas fa-check text-warning small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" data-delivery-type="autre" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $showDeliveryType === 'autre' ? 'active' : '' }}" onclick="quickUpdateShowDeliveryType({{ $order->id }}, 'autre')">
                                                <span><span class="status-dot delivery-dot-autre me-1.5"></span> Autre</span>
                                                @if($showDeliveryType === 'autre') <i class="fas fa-check text-purple small"></i> @endif
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            @else
                                <span class="delivery-type-pill delivery-type-{{ $showDeliveryType }}" id="show-delivery-pill-{{ $order->id }}">
                                    <i class="fas {{ $showDeliveryIcon }}" id="show-delivery-icon-{{ $order->id }}"></i>
                                    <span id="show-delivery-label-{{ $order->id }}">{{ $order->effective_delivery_type_label }}</span>
                                </span>
                            @endif

                            @if($canEditOrderShow)
                                <div class="dropdown d-inline-block">
                                    <button type="button"
                                            class="brand-badge brand-badge-btn {{ $showPayBadgeClass }} dropdown-toggle"
                                            data-bs-toggle="dropdown"
                                            data-bs-auto-close="true"
                                            data-total="{{ round((float) $order->total, 2) }}"
                                            data-paid-amount="{{ round((float) ($order->paid_amount ?? 0), 2) }}"
                                            data-due-date="{{ $order->payment_due_date?->format('Y-m-d') ?? '' }}"
                                            aria-expanded="false"
                                            id="show-pay-pill-{{ $order->id }}"
                                            style="font-size: 0.72rem;"
                                            title="Changer le statut de paiement">
                                        <i class="fas {{ $showPayIcon }}"></i>
                                        <span>{{ $showPayShortLabel }}</span>
                                        <i class="fas fa-chevron-down ms-0.5" style="font-size: 0.55rem;"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border rounded-3 p-1.5 status-dropdown-menu" aria-labelledby="show-pay-pill-{{ $order->id }}">
                                        <li class="dropdown-header text-uppercase text-muted fw-bold px-2 py-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">Statut de paiement</li>
                                        <li>
                                            <button type="button" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedShowPayStatus === 'pending' ? 'active' : '' }}" onclick="quickUpdateShowPaymentStatus({{ $order->id }}, 'pending')">
                                                <span><span class="status-dot dot-amber me-1.5"></span> En attente</span>
                                                @if($normalizedShowPayStatus === 'pending') <i class="fas fa-check text-warning small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedShowPayStatus === 'partial' ? 'active' : '' }}" onclick="quickUpdateShowPaymentStatus({{ $order->id }}, 'partial')">
                                                <span><span class="status-dot dot-blue me-1.5"></span> Avance</span>
                                                @if($normalizedShowPayStatus === 'partial') <i class="fas fa-check text-primary small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedShowPayStatus === 'paid' ? 'active' : '' }}" onclick="quickUpdateShowPaymentStatus({{ $order->id }}, 'paid')">
                                                <span><span class="status-dot dot-green me-1.5"></span> Payé</span>
                                                @if($normalizedShowPayStatus === 'paid') <i class="fas fa-check text-success small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedShowPayStatus === 'failed' ? 'active' : '' }}" onclick="quickUpdateShowPaymentStatus({{ $order->id }}, 'failed')">
                                                <span><span class="status-dot dot-red me-1.5"></span> Échoué</span>
                                                @if($normalizedShowPayStatus === 'failed') <i class="fas fa-check text-danger small"></i> @endif
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item rounded-2 py-1.5 px-2 d-flex align-items-center justify-content-between {{ $normalizedShowPayStatus === 'refunded' ? 'active' : '' }}" onclick="quickUpdateShowPaymentStatus({{ $order->id }}, 'refunded')">
                                                <span><span class="status-dot dot-gray me-1.5"></span> Remboursé</span>
                                                @if($normalizedShowPayStatus === 'refunded') <i class="fas fa-check text-secondary small"></i> @endif
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            @else
                                <span class="brand-badge {{ $showPayBadgeClass }} d-inline-flex d-md-none" style="font-size: 0.7rem;" id="show-pay-pill-{{ $order->id }}">
                                    {{ $showPayShortLabel }}
                                </span>
                            @endif

                            @if($order->ozon_tracking_number)
                                <span class="brand-badge bg-dark text-white border border-dark" style="font-size: 0.72rem;" title="Numéro de suivi OzonExpress">
                                    <i class="fas fa-box-open text-warning me-1"></i>
                                    <span class="font-monospace">{{ $order->ozon_tracking_number }}</span>
                                </span>
                                @if($order->ozon_status_label)
                                    <span class="brand-badge text-white fw-bold"
                                          id="show-ozon-status-badge-{{ $order->id }}"
                                          style="font-size: 0.72rem; background: {{ $order->ozon_status_color ?: '#17171F' }}; border-color: transparent;">
                                        <i class="fas fa-truck-fast me-1"></i>{{ $order->ozon_status_label }}
                                    </span>
                                @endif
                                @if($canEditOrderShow)
                                    <button type="button"
                                            class="btn btn-sm btn-outline-dark rounded-pill px-2.5 py-1 fw-semibold order-ozon-hero-btn"
                                            style="font-size: 0.72rem;"
                                            onclick="syncOrderOzonTracking({{ $order->id }}, this)"
                                            title="Synchroniser le statut OzonExpress et mettre à jour la commande">
                                        <i class="fas fa-rotate me-1"></i>Actualiser Ozon
                                    </button>
                                @endif
                                <div class="dropdown d-inline-block">
                                    <button type="button"
                                            class="btn btn-sm btn-dark rounded-pill px-2.5 py-1 fw-semibold dropdown-toggle order-ozon-hero-btn"
                                            style="font-size: 0.72rem;"
                                            data-bs-toggle="dropdown"
                                            aria-expanded="false"
                                            title="Imprimer l'étiquette de livraison OzonExpress">
                                        <i class="fas fa-print me-1"></i>Étiquette
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border rounded-3 p-1.5">
                                        <li>
                                            <a class="dropdown-item rounded-2 py-1.5 px-2 small fw-semibold" href="{{ route('orders.ozon.delivery-label', [$order, 'format' => '10x10']) }}" target="_blank">
                                                <i class="fas fa-tag text-danger me-1.5"></i>Étiquette 10×10 cm
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item rounded-2 py-1.5 px-2 small fw-semibold" href="{{ route('orders.ozon.delivery-label', [$order, 'format' => 'a4']) }}" target="_blank">
                                                <i class="fas fa-file-pdf text-primary me-1.5"></i>Étiquette A4
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item rounded-2 py-1.5 px-2 small fw-semibold" href="{{ route('orders.ozon.delivery-label', [$order, 'format' => 'bl']) }}" target="_blank">
                                                <i class="fas fa-file-lines text-secondary me-1.5"></i>Bon de livraison PDF
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            @elseif($canEditOrderShow && strtolower((string) $order->status) !== 'cancelled')
                                <button type="button"
                                        class="btn btn-sm btn-warning text-dark rounded-pill px-3 py-1 fw-bold shadow-2xs order-ozon-hero-btn"
                                        style="font-size: 0.74rem;"
                                        onclick="openCreateOzonParcelModal()">
                                    <i class="fas fa-box-open me-1"></i>Créer colis OzonExpress
                                </button>
                            @endif
                        </div>

                        <!-- Mobile Highlight Strip: Total + 1-Tap Call / WhatsApp (< 768px) -->
                        <div class="order-mobile-hero-total d-flex d-md-none">
                            <div class="min-w-0">
                                <div class="text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.05em; font-weight: 700;">
                                    Total <span id="show-mobile-tax-label">{{ $order->tax_mode_label }}</span> &bull; {{ $order->items->sum('quantity') }} article{{ $order->items->sum('quantity') > 1 ? 's' : '' }}
                                </div>
                                <div class="order-mobile-hero-amount" id="show-mobile-hero-total">{{ currency($order->total) }}</div>
                            </div>
                            @if($order->customer_phone)
                                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                    <a href="tel:{{ $order->customer_phone }}" class="order-quick-contact-btn is-call" title="Appeler {{ $order->customer_name ?: 'le client' }}">
                                        <i class="fas fa-phone-alt"></i>
                                    </a>
                                    @if($showCleanPhone)
                                        <a href="https://wa.me/{{ $showCleanPhone }}" target="_blank" rel="noopener" class="order-quick-contact-btn is-whatsapp" title="WhatsApp">
                                            <i class="fab fa-whatsapp"></i>
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Boutons d'action Desktop (>= 992px, mobile utilise la barre tactile fixe en bas) -->
                <div class="brand-header-actions d-none d-lg-flex align-items-center gap-2 flex-wrap flex-shrink-0">
                    <a href="{{ $backRouteShow }}" class="btn btn-sm btn-light border rounded-pill px-3 py-1.5 text-secondary d-inline-flex align-items-center gap-1.5 shadow-2xs fw-semibold" title="Retour">
                        <i class="fas fa-arrow-left"></i> <span>Retour</span>
                    </a>

                    @if($isDevisShow && $canEditOrderShow)
                        @if(!$order->isDevisFacture())
                            <form action="{{ route('devis-requests.workflow', $order) }}" method="POST" class="d-inline-flex m-0 p-0">
                                @csrf
                                <input type="hidden" name="devis_document_type" value="facture">
                                <button type="submit" class="btn btn-sm btn-dark rounded-pill px-3 py-1.5 d-inline-flex align-items-center justify-content-center gap-1.5 shadow-sm text-white fw-semibold" title="Convertir cette demande de Devis en Facture">
                                    <i class="fas fa-exchange-alt"></i> <span>Passer en Facture</span>
                                </button>
                            </form>
                        @else
                            <form action="{{ route('devis-requests.workflow', $order) }}" method="POST" class="d-inline-flex m-0 p-0">
                                @csrf
                                <input type="hidden" name="devis_document_type" value="devis">
                                <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5 d-inline-flex align-items-center justify-content-center gap-1.5 shadow-2xs fw-semibold" title="Repasser en Devis">
                                    <i class="fas fa-undo"></i> <span>Repasser en Devis</span>
                                </button>
                            </form>
                        @endif
                    @endif

                    @if(!$order->invoice)
                        <form action="{{ route('orders.generate-invoice', $order) }}" method="POST" class="d-inline-flex m-0 p-0">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3 py-1.5 d-inline-flex align-items-center justify-content-center gap-1.5 shadow-2xs fw-semibold">
                                <i class="fas fa-file-invoice"></i> <span>Créer Facture</span>
                            </button>
                        </form>
                    @else
                        <a href="{{ route('invoices.show', $order->invoice) }}" class="btn btn-sm btn-success rounded-pill px-3 py-1.5 d-inline-flex align-items-center justify-content-center gap-1.5 shadow-sm text-white fw-semibold">
                            <i class="fas fa-file-invoice"></i> <span>Facture #{{ $order->invoice->invoice_number }}</span>
                        </a>
                        <a href="{{ route('invoices.delivery-note', $order->invoice) }}" class="btn btn-sm btn-info rounded-pill px-3 py-1.5 d-inline-flex align-items-center justify-content-center gap-1.5 shadow-sm text-white fw-semibold" style="background: #0284c7; border-color: #0284c7;" title="Consulter le Bon de Livraison conforme Maroc">
                            <i class="fas fa-truck-loading"></i> <span>BL #{{ $order->invoice->delivery_note_number }}</span>
                        </a>
                    @endif

                    @if(!$order->quote)
                        <form action="{{ route('orders.generate-quote', $order) }}" method="POST" class="d-inline-flex m-0 p-0">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-warning rounded-pill px-3 py-1.5 d-inline-flex align-items-center justify-content-center gap-1.5 shadow-2xs fw-semibold" style="color: #b45309; border-color: #fde68a; background: #fffdf5;">
                                <i class="fas fa-file-alt"></i> <span>Créer Devis</span>
                            </button>
                        </form>
                    @else
                        <a href="{{ route('invoices.show', $order->quote) }}" class="btn btn-sm btn-warning rounded-pill px-3 py-1.5 d-inline-flex align-items-center justify-content-center gap-1.5 shadow-sm fw-semibold" style="color: #78350f;">
                            <i class="fas fa-file-alt"></i> <span>Devis #{{ $order->quote->invoice_number }}</span>
                        </a>
                    @endif

                    @if($canEditOrderShow)
                        <a href="{{ route('orders.edit', $order) }}" class="btn btn-sm btn-danger rounded-pill px-3.5 py-1.5 shadow-xs d-inline-flex align-items-center gap-1.5 text-white fw-semibold" style="background: #dc2626; border-color: #dc2626;">
                            <i class="fas fa-pencil-alt"></i> <span>Modifier</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- KPI Strip (4 columns on Desktop, sleek 2x2 on Tablet/Mobile) -->
        <div class="order-show-kpi-grid">
            <div class="order-show-kpi-item d-none d-md-block">
                <div class="order-show-kpi-label">
                    <i class="fas fa-coins text-danger"></i>
                    <span>Total <span id="show-kpi-tax-label">{{ $order->tax_mode_label }}</span></span>
                </div>
                <div class="order-show-kpi-value order-money-strong text-danger" id="show-kpi-total">{{ currency($order->total) }}</div>
                <div class="order-show-kpi-sub">
                    Livraison : <strong id="show-kpi-shipping">{{ $order->shipping_cost > 0 ? currency($order->shipping_cost) : 'Gratuite' }}</strong>
                    @if($order->discount > 0)
                        &bull; Remise : <strong class="text-success">-{{ currency($order->discount) }}</strong>
                    @endif
                </div>
            </div>

            <div class="order-show-kpi-item">
                <div class="order-show-kpi-label">
                    <i class="fas fa-credit-card text-success"></i>
                    <span>Paiement</span>
                </div>
                <div class="d-flex align-items-center gap-1.5 flex-wrap">
                    <span class="brand-badge {{ $showPayBadgeClass }} py-0.5 px-2 d-none d-md-inline-flex" style="font-size: 0.72rem;">{{ $showPayShortLabel }}</span>
                    <span class="order-money-strong text-dark small">{{ $showMethodLabel }}</span>
                </div>
                <div class="order-show-kpi-sub">
                    @if((float) ($order->remaining_amount ?? 0) > 0)
                        Reste : <strong class="text-danger" id="show-kpi-remaining">{{ currency($order->remaining_amount) }}</strong>
                    @else
                        {{ $showPayFullText }}
                    @endif
                </div>
            </div>

            <div class="order-show-kpi-item">
                <div class="order-show-kpi-label">
                    <i class="fas fa-boxes-stacked text-primary"></i>
                    <span>Stock &amp; Articles</span>
                </div>
                <div class="order-show-kpi-value order-money-strong" style="font-size: 1.02rem;">
                    {{ $order->items->count() }} ligne{{ $order->items->count() > 1 ? 's' : '' }} &bull; {{ $order->items->sum('quantity') }} u.
                </div>
                <div class="order-show-kpi-sub">
                    @if($order->stock_deducted)
                        <span class="text-success fw-semibold"><i class="fas fa-check-circle me-1"></i>Stock déduit</span>
                    @elseif($isDevisShow)
                        <span class="text-secondary fw-semibold">
                            <i class="fas fa-shield-halved me-1"></i>Non déduit ({{ !$order->isDevisFacture() ? 'Devis' : 'Statut En attente' }})
                        </span>
                    @else
                        <span class="text-warning-emphasis fw-semibold"><i class="fas fa-clock me-1"></i>En attente</span>
                    @endif
                </div>
            </div>

            <div class="order-show-kpi-item d-none d-md-block">
                <div class="order-show-kpi-label">
                    <i class="far fa-calendar-alt text-secondary"></i>
                    <span>Client &amp; Date</span>
                </div>
                <div class="order-money-strong text-dark text-truncate" style="font-size: 0.96rem;">{{ $order->customer_name ?: 'Client invité' }}</div>
                <div class="order-show-kpi-sub text-truncate">
                    {{ $order->created_at->format('d/m/Y à H:i') }}
                    @if($order->shipping_city)
                        &bull; {{ $order->shipping_city }}
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Alerte Blacklist si client sur liste noire -->
    @if($order->is_blacklisted)
        <div class="alert alert-danger border-danger border-2 rounded-4 shadow-sm mb-4 d-flex align-items-start gap-3 p-3.5 bg-danger-subtle text-danger" role="alert">
            <div style="font-size: 1.6rem;" class="text-danger flex-shrink-0 mt-0.5">
                <i class="fas fa-triangle-exclamation"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="alert-heading fw-bold mb-0 text-danger d-flex align-items-center gap-2">
                        <span>ATTENTION : Client sur Liste Noire</span>
                        <span class="badge bg-danger text-white">Alerte sécurité</span>
                    </h5>
                    <form method="POST" action="{{ route('orders.toggle-blacklist', $order) }}" onsubmit="return confirm('Confirmer le retrait de ce client de la liste noire ?');">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger bg-white shadow-2xs rounded-pill px-3 py-1 fw-semibold">
                            <i class="fas fa-check-circle me-1 text-success"></i> Retirer de la liste noire
                        </button>
                    </form>
                </div>
                <div class="mt-1 text-danger-emphasis small">
                    <strong>Motif :</strong> {{ $order->blacklist_reason ?: 'Client blacklisté (motif non spécifié).' }}
                    @if($order->customer_record && $order->customer_record->blacklisted_at)
                        <span class="opacity-75 ms-2">&bull; Date d'inscription : {{ $order->customer_record->blacklisted_at->format('d/m/Y à H:i') }}</span>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Stepper de progression de la commande (Compact App Card sur Mobile, Horizontal Stepper sur Desktop) -->
    @php
        $steps = ['pending', 'en_traitement', 'en_demande', 'reserved', 'processing', 'ready', 'shipped', 'livraison_incomplete', 'delivered'];
        $currentStatusIndex = array_search(strtolower($order->status), $steps);
        if (strtolower($order->status) === 'cancelled') $currentStatusIndex = -1;
        $stepLabels = [
            'pending' => ['name' => 'En attente', 'short' => 'Attente', 'icon' => 'fa-clock'],
            'en_traitement' => ['name' => 'En Traitement', 'short' => 'Trait.', 'icon' => 'fa-spinner'],
            'en_demande' => ['name' => 'Sur Commande', 'short' => 'Cmd.', 'icon' => 'fa-clipboard-list'],
            'reserved' => ['name' => 'Réservé', 'short' => 'Réservé', 'icon' => 'fa-bookmark'],
            'processing' => ['name' => 'En préparation', 'short' => 'Prépa.', 'icon' => 'fa-cog'],
            'ready' => ['name' => 'Prête', 'short' => 'Prête', 'icon' => 'fa-box-open'],
            'shipped' => ['name' => 'Expédiée', 'short' => 'Expédiée', 'icon' => 'fa-truck-fast'],
            'livraison_incomplete' => ['name' => 'Livraison incomplète', 'short' => 'Partielle', 'icon' => 'fa-boxes-packing'],
            'delivered' => ['name' => 'Livrée', 'short' => 'Livrée', 'icon' => 'fa-circle-check'],
        ];
        $activeStepIdx = ($currentStatusIndex !== false && $currentStatusIndex >= 0) ? (int) $currentStatusIndex : 0;
        $activeStepKey = $steps[$activeStepIdx] ?? 'pending';
        $stepPercent = ($currentStatusIndex !== false && $currentStatusIndex >= 0 && count($steps) > 1)
            ? round(($currentStatusIndex / (count($steps) - 1)) * 100)
            : 0;
    @endphp

    @if(strtolower($order->status) === 'cancelled')
        <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-3 mb-md-4 d-flex align-items-start gap-3 p-3">
            <i class="fas fa-times-circle fs-3 text-danger mt-0.5"></i>
            <div class="flex-grow-1 min-w-0">
                <h6 class="fw-bold mb-0">Commande Annulée</h6>
                <div class="small opacity-75">
                    Cette commande a été annulée le {{ ($order->cancelled_at ?? $order->updated_at)->format('d/m/Y à H:i') }}@if($order->cancelledByUser) par <strong>{{ $order->cancelledByUser->name }}</strong>@endif. Aucun envoi n'est prévu.
                </div>
                @if($order->cancellation_reason)
                    <div class="mt-1.5 px-2.5 py-1.5 rounded-3 bg-white bg-opacity-75 border border-danger-subtle text-danger-emphasis small">
                        <strong><i class="fas fa-comment-slash me-1"></i>Raison d'annulation :</strong> {{ $order->cancellation_reason }}
                    </div>
                @endif
            </div>
        </div>
    @else
        <!-- Mobile Compact Progress Card (< 768px) -->
        <div class="order-mobile-progress-card d-block d-md-none">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="status-dot dot-{{ $showStatusDot }} flex-shrink-0"></span>
                    <span class="order-money-strong text-dark text-truncate" style="font-size: 0.88rem;">
                        {{ $stepLabels[$activeStepKey]['name'] ?? $showStatusText }}
                    </span>
                </div>
                <span class="badge bg-light text-secondary border" style="font-size: 0.7rem;">
                    Étape {{ $activeStepIdx + 1 }} / {{ count($steps) }}
                </span>
            </div>
            <div class="order-mobile-progress-track">
                <div class="order-mobile-progress-fill fill-{{ $normalizedShowStatus }}" style="width: {{ max(8, $stepPercent) }}%;"></div>
            </div>
            <div class="order-mobile-steps-dots">
                @foreach($steps as $idx => $stKey)
                    @php
                        $isDone = $idx < $currentStatusIndex;
                        $isCur = $idx === $currentStatusIndex;
                        $chipState = $isDone ? 'is-done' : ($isCur ? 'is-current' : '');
                    @endphp
                    <div class="order-mobile-step-chip {{ $chipState }}">
                        <div class="order-mobile-step-dot">
                            @if($isDone)
                                <i class="fas fa-check"></i>
                            @else
                                <i class="fas {{ $stepLabels[$stKey]['icon'] }}"></i>
                            @endif
                        </div>
                        <span class="order-mobile-step-lbl">{{ $stepLabels[$stKey]['short'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Desktop Full Horizontal Stepper (>= 768px) -->
        <div class="order-stepper-wrap d-none d-md-block mb-4">
            <div class="order-stepper">
                <div class="order-stepper-track">
                    <div class="order-stepper-progress" style="width: {{ $stepPercent }}%;"></div>
                </div>

                @foreach($steps as $idx => $stKey)
                    @php
                        $isDone = $idx < $currentStatusIndex;
                        $isCur = $idx === $currentStatusIndex;
                        $stClass = $isDone ? 'completed' : ($isCur ? 'active' : '');
                    @endphp
                    <div class="order-step-item {{ $stClass }}">
                        <div class="order-step-circle">
                            @if($isDone)
                                <i class="fas fa-check"></i>
                            @else
                                <i class="fas {{ $stepLabels[$stKey]['icon'] }}"></i>
                            @endif
                        </div>
                        <div class="order-step-text">
                            {{ $stepLabels[$stKey]['name'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @if(strtolower($order->status) === 'en_traitement' && $order->en_traitement_reason)
            <div class="alert alert-warning border border-warning rounded-4 shadow-sm mb-3 mb-md-4 d-flex align-items-start gap-3 p-3">
                <i class="fas fa-spinner fs-4 text-warning-emphasis mt-0.5"></i>
                <div class="flex-grow-1 min-w-0">
                    <h6 class="fw-bold mb-0 text-dark">Commande En Traitement</h6>
                    @if($order->en_traitement_at || $order->enTraitementByUser)
                        <div class="small text-muted">
                            Mise en traitement @if($order->en_traitement_at) le {{ $order->en_traitement_at->format('d/m/Y à H:i') }} @endif @if($order->enTraitementByUser) par <strong>{{ $order->enTraitementByUser->name }}</strong>@endif.
                        </div>
                    @endif
                    <div class="mt-1.5 px-2.5 py-1.5 rounded-3 bg-white bg-opacity-75 border border-warning text-dark small">
                        <strong><i class="fas fa-comment-dots text-warning-emphasis me-1"></i>Raison :</strong> {{ $order->en_traitement_reason }}
                    </div>
                </div>
            </div>
        @endif
        @if(strtolower($order->status) === 'retour' && $order->retour_reason)
            <div class="alert rounded-3 mt-2 mb-0 py-2 px-3 d-flex align-items-start gap-2" style="font-size: 0.84rem; background: #fff7ed; border: 1px solid #fdba74; color: #9a3412;">
                <i class="fas fa-rotate-left mt-0.5" style="color: #ea580c;"></i>
                <div>
                    <div class="fw-bold" style="color: #9a3412;">Commande en Retour</div>
                    @if($order->retour_at || $order->retourByUser)
                        <div class="small text-muted">
                            Retour enregistré @if($order->retour_at) le {{ $order->retour_at->format('d/m/Y à H:i') }} @endif @if($order->retourByUser) par <strong>{{ $order->retourByUser->name }}</strong>@endif.
                        </div>
                    @endif
                    <div class="mt-0.5 text-dark">
                        <strong><i class="fas fa-comment-dots me-1" style="color: #ea580c;"></i>Raison :</strong> {{ $order->retour_reason }}
                    </div>
                </div>
            </div>
        @endif
    @endif

    <!-- Mobile / Tablet Sticky Quick-Jump Section Pills (< 992px) -->
    <div class="order-mobile-nav-pills d-flex d-lg-none" aria-label="Navigation rapide de la commande">
        @if(filled($order->notes))
            <a href="#orderNotesSection" class="order-mobile-jump-pill" style="background: #fef3c7; border-color: #f59e0b; color: #92400e; font-weight: 700;">
                <i class="fas fa-thumbtack text-warning-emphasis"></i>
                <span>Notes</span>
            </a>
        @endif
        <a href="#orderItemsSection" class="order-mobile-jump-pill">
            <i class="fas fa-box-open text-danger"></i>
            <span>Articles ({{ $order->items->count() }})</span>
        </a>
        <a href="#orderClientSection" class="order-mobile-jump-pill">
            <i class="fas fa-user text-primary"></i>
            <span>Client &amp; Livraison</span>
        </a>
        <a href="#orderSummarySection" class="order-mobile-jump-pill">
            <i class="fas fa-calculator text-success"></i>
            <span>Résumé &amp; Paiement</span>
        </a>
        <a href="#orderHistorySection" class="order-mobile-jump-pill">
            <i class="fas fa-clock-rotate-left text-secondary"></i>
            <span>Historique ({{ ($orderHistory ?? collect())->count() }})</span>
        </a>
    </div>

    @php $forcedOosItems = $order->forcedOutOfStockItems(); @endphp
    @if($forcedOosItems->isNotEmpty())
        <div class="alert alert-warning border border-warning-subtle rounded-4 shadow-2xs mb-4 d-flex align-items-start gap-3" role="alert">
            <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                <i class="fas fa-triangle-exclamation"></i>
            </div>
            <div>
                <h6 class="fw-bold mb-1 text-dark">Produit(s) en rupture de stock réelle (affiché(s) « En stock » au client)</h6>
                <p class="small mb-1 text-dark">
                    Cette commande contient {{ $forcedOosItems->count() > 1 ? 'des articles actuellement hors stock' : 'un article actuellement hors stock' }} avec l'option <strong>Toujours en stock</strong>. Contactez le client pour lui proposer une alternative si nécessaire :
                </p>
                <ul class="small mb-0 ps-3 fw-semibold text-dark">
                    @foreach($forcedOosItems as $oosItem)
                        <li>{{ $oosItem->display_name }} <span class="text-muted fw-normal">(qté commandée : {{ $oosItem->quantity }})</span></li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="row g-3 g-lg-4 order-show-layout-row">
        <!-- Colonne Principale (Gauche) : Notes et Articles -->
        <div class="col-12 col-lg-8 order-show-main-col">
            <!-- Notes & Remarques (Mis en évidence en haut si présent) -->
            @if(filled($order->notes))
                <style>
                    .order-notes-highlight-card {
                        position: relative;
                        background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
                        border: 1.5px solid #f59e0b;
                        border-inline-start: 5px solid #d97706;
                        border-radius: 16px;
                        padding: 16px 18px;
                        box-shadow: 0 10px 24px rgba(245, 158, 11, 0.12);
                    }
                    .order-notes-icon-box {
                        width: 38px;
                        height: 38px;
                        border-radius: 11px;
                        background: #f59e0b;
                        color: #ffffff;
                        display: inline-flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 1rem;
                        flex-shrink: 0;
                        box-shadow: 0 4px 10px rgba(217, 119, 6, 0.28);
                    }
                    .order-notes-important-pill {
                        display: inline-flex;
                        align-items: center;
                        gap: 5px;
                        font-size: 0.68rem;
                        font-weight: 800;
                        letter-spacing: 0.03em;
                        text-transform: uppercase;
                        padding: 3px 9px;
                        border-radius: 999px;
                        background: #fde68a;
                        color: #78350f;
                        border: 1px solid rgba(217, 119, 6, 0.35);
                    }
                    .order-notes-body-box {
                        background: #ffffff;
                        border: 1px solid #fcd34d;
                        border-radius: 12px;
                        padding: 13px 16px;
                        color: #0f172a;
                        font-size: 0.95rem;
                        font-weight: 600;
                        line-height: 1.6;
                        white-space: pre-line;
                        word-break: break-word;
                    }
                    .order-notes-action-btn {
                        border: 1px solid rgba(217, 119, 6, 0.35);
                        background: rgba(255, 255, 255, 0.85);
                        color: #78350f;
                        font-size: 0.74rem;
                        font-weight: 700;
                        padding: 4px 10px;
                        border-radius: 8px;
                        text-decoration: none;
                        display: inline-flex;
                        align-items: center;
                        gap: 5px;
                        transition: all 0.15s ease;
                    }
                    .order-notes-action-btn:hover {
                        background: #ffffff;
                        border-color: #d97706;
                        color: #0f172a;
                    }
                </style>
                <div class="order-notes-highlight-card mb-4" id="orderNotesSection">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="order-notes-icon-box">
                                <i class="fas fa-note-sticky"></i>
                            </span>
                            <div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <h2 class="m-0 fw-bold text-dark" style="font-size: 1rem; letter-spacing: -0.01em;">
                                        Notes &amp; Remarques
                                    </h2>
                                    <span class="order-notes-important-pill">
                                        <i class="fas fa-bell"></i> Important
                                    </span>
                                </div>
                                <div class="text-muted" style="font-size: 0.74rem;">
                                    Instructions &amp; remarques associées à cette commande
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-1.5">
                            <button type="button"
                                    class="order-notes-action-btn"
                                    onclick="navigator.clipboard?.writeText(document.getElementById('orderNotesRawText')?.innerText || '').then(() => { this.innerHTML = '<i class=\'fas fa-check text-success\'></i> Copié'; setTimeout(() => { this.innerHTML = '<i class=\'far fa-copy\'></i> Copier'; }, 1800); })">
                                <i class="far fa-copy"></i> Copier
                            </button>
                            @if($canEditOrderShow)
                                <a href="{{ route('orders.edit', $order) }}#notes" class="order-notes-action-btn">
                                    <i class="fas fa-pen"></i> Modifier
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="order-notes-body-box" id="orderNotesRawText">{{ trim($order->notes) }}</div>
                </div>
            @endif

            <!-- Articles commandés -->
            <div class="product-form-card mb-4" id="orderItemsSection">
                <div class="product-form-card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h2 class="product-form-card-title m-0">
                            <i class="fas fa-box-open text-danger"></i> Articles commandés
                            @php $showTotalQty = (int) $order->items->sum('quantity'); @endphp
                            <span class="badge rounded-pill {{ $showTotalQty > 1 ? 'order-multi-items-gold-badge' : 'bg-light text-secondary border' }} px-2.5 ms-1" style="font-size: 0.72rem;">
                                {{ $showTotalQty }} article{{ $showTotalQty > 1 ? 's' : '' }}
                            </span>
                        </h2>
                        @if($order->stock_deducted)
                            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle" style="font-size: 0.72rem;">
                                <i class="fas fa-check-circle me-1"></i>Stock déduit
                            </span>
                        @else
                            <span class="badge rounded-pill bg-warning-subtle text-warning border border-warning-subtle" style="font-size: 0.72rem;">
                                <i class="fas fa-clock me-1"></i>Prélèvement en attente
                            </span>
                        @endif
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-wrap w-100 w-sm-auto justify-content-end">
                        @if(strtolower((string) $order->status) !== 'cancelled' && $canEditOrderShow)
                            <button type="button"
                                    class="btn btn-sm btn-danger rounded-pill px-3 py-1 fw-semibold text-white d-inline-flex align-items-center gap-1.5"
                                    style="background: #dc2626; border-color: #dc2626;"
                                    onclick="openAddOrderItemModal()">
                                <i class="fas fa-plus"></i><span>Ajouter un produit</span>
                            </button>
                        @endif

                        @if(isset($stores) && $stores->isNotEmpty() && $order->items->count() > 1)
                            <form action="{{ route('orders.update-stores', $order) }}" method="POST" class="d-flex align-items-center gap-1.5 m-0 flex-grow-1 flex-sm-grow-0 justify-content-end">
                                @csrf
                                <input type="hidden" name="apply_all" value="1">
                                <select name="bulk_store_id" class="form-select form-select-sm flex-grow-1 flex-sm-grow-0" style="min-width: 155px; max-width: 220px;" title="Affecter tous les articles à un magasin ou dépôt">
                                    <option value="">— Tout désaffecter —</option>
                                    @foreach($stores as $st)
                                        <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->code }})</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 fw-semibold text-nowrap flex-shrink-0" title="Appliquer ce dépôt à tous les articles">
                                    <i class="fas fa-warehouse me-1"></i>Tout affecter
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert alert-success border-0 rounded-3 py-2 px-3 small mb-3">
                        <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger border-0 rounded-3 py-2 px-3 small mb-3">
                        <i class="fas fa-exclamation-triangle me-1"></i> {{ session('error') }}
                    </div>
                @endif

                <!-- Desktop Table View -->
                <div class="table-responsive d-none d-md-block">
                    <table class="table align-middle mb-0 order-items-table">
                        <thead>
                            <tr>
                                <th class="border-0 ps-3">Produit</th>
                                <th class="border-0" style="min-width: 225px;">Magasin / Dépôt source</th>
                                <th class="border-0 text-center">P.U.</th>
                                <th class="border-0 text-center">Quantité</th>
                                <th class="border-0 text-end pe-3">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                @php
                                    $itemStoreStocks = $item->product ? $item->product->storeStocks->keyBy('store_id') : collect();
                                    $hasItemStoreAllocations = $itemStoreStocks->isNotEmpty();
                                    $assignedStockRow = $item->store_id ? $itemStoreStocks->get($item->store_id) : null;
                                @endphp
                                <tr>
                                    <td class="ps-3 py-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="order-item-thumb-box">
                                                <img src="{{ $item->product_image }}" 
                                                     alt="{{ $item->clean_product_name }}" 
                                                     style="width: 100%; height: 100%; object-fit: contain;"
                                                     onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';"
                                                     loading="lazy">
                                            </div>
                                            <div>
                                                @if($item->product)
                                                    <a href="{{ route('products.edit', $item->product) }}" class="fw-bold text-dark text-decoration-none d-block hover-danger">
                                                        {{ $item->clean_product_name }}
                                                    </a>
                                                @else
                                                    <span class="fw-bold text-dark d-block">{{ $item->clean_product_name }}</span>
                                                @endif
                                                <div class="d-flex align-items-center gap-1.5 flex-wrap mt-0.5">
                                                    <span class="text-muted small font-monospace">SKU: {{ $item->product_sku ?: ($item->product?->sku ?? 'N/A') }}</span>
                                                    @if($item->variant_name)
                                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-normal" style="font-size: 0.72rem;">
                                                            <i class="fas fa-layer-group me-1"></i>{{ $item->variant_name }}
                                                        </span>
                                                    @endif
                                                    @if($item->isForcedOutOfStock())
                                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle font-normal" style="font-size: 0.72rem;" title="Ce produit a un stock réel à 0 mais est forcé « En stock »">
                                                            <i class="fas fa-triangle-exclamation text-warning me-1"></i>Hors stock réel (Forcé en stock)
                                                        </span>
                                                    @endif
                                                </div>
                                                @if($item->product?->tags && $item->product->tags->isNotEmpty())
                                                    <div class="d-flex align-items-center gap-1 flex-wrap mt-1">
                                                        @foreach($item->product->tags as $pTag)
                                                            <span class="product-card-tag-badge" style="{{ $pTag->inline_style }} font-size: 0.58rem !important; padding: 1px 6px !important;">
                                                                @if(!empty($pTag->icon))
                                                                    <i class="{{ $pTag->icon }}"></i>
                                                                @endif
                                                                <span>{{ $pTag->name }}</span>
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                                @if(strtolower((string) $order->status) !== 'cancelled' && (auth()->user()?->can('manage_orders') || auth()->user()?->can('edit_orders')))
                                                    <div class="mt-1.5 d-flex align-items-center gap-1.5 flex-wrap">
                                                        <button type="button"
                                                                class="btn btn-sm btn-outline-secondary rounded-pill px-2.5 py-0.5 fw-semibold"
                                                                style="font-size: 0.72rem;"
                                                                onclick="openQuickEditItemPriceQty(this)"
                                                                data-update-url="{{ route('orders.items.update', [$order, $item]) }}"
                                                                data-product-name="{{ $item->display_name }}"
                                                                data-image="{{ $item->product_image }}"
                                                                data-price="{{ (float) $item->price }}"
                                                                data-cost-price="{{ (float) ($item->variant?->cost_price ?? $item->product?->cost_price ?? 0) }}"
                                                                data-quantity="{{ (int) $item->quantity }}">
                                                            <i class="fas fa-pen me-1"></i>Prix / Qté
                                                        </button>
                                                        <button type="button"
                                                                class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-0.5 fw-semibold replace-item-trigger"
                                                                style="font-size: 0.72rem;"
                                                                onclick="openReplaceItemModal(this)"
                                                                data-item-id="{{ $item->id }}"
                                                                data-replace-url="{{ route('orders.items.replace', [$order, $item]) }}"
                                                                data-product-id="{{ $item->product_id }}"
                                                                data-product-name="{{ $item->clean_product_name }}"
                                                                data-product-sku="{{ $item->product_sku ?: ($item->product?->sku ?? 'N/A') }}"
                                                                data-variant-name="{{ $item->variant_name ?? '' }}"
                                                                data-product-image="{{ $item->product_image }}"
                                                                data-store-id="{{ $item->store_id ?? '' }}"
                                                                data-store-name="{{ $item->store?->name ?? 'Non assigné' }}"
                                                                data-price="{{ (float) $item->price }}"
                                                                data-quantity="{{ (int) $item->quantity }}"
                                                                data-subtotal="{{ (float) ($item->subtotal ?? ($item->price * $item->quantity)) }}">
                                                            <i class="fas fa-right-left me-1"></i>Changer produit
                                                        </button>
                                                        @if($order->items->count() > 1)
                                                            <button type="button"
                                                                    class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-0.5 fw-semibold"
                                                                    style="font-size: 0.72rem;"
                                                                    onclick="deleteOrderItemPrompt(this)"
                                                                    data-delete-url="{{ route('orders.items.destroy', [$order, $item]) }}"
                                                                    data-product-name="{{ $item->display_name }}">
                                                                <i class="fas fa-trash-alt me-1"></i>Supprimer
                                                            </button>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <form action="{{ route('orders.items.update-store', [$order, $item]) }}"
                                              method="POST"
                                              class="item-store-form m-0"
                                              data-item-id="{{ $item->id }}">
                                            @csrf
                                            <div class="input-group input-group-sm">
                                                <select name="store_id"
                                                        class="form-select form-select-sm item-store-select"
                                                        aria-label="Magasin ou dépôt pour {{ $item->clean_product_name }}">
                                                    <option value="">— Non assigné —</option>
                                                    @foreach($stores ?? [] as $st)
                                                        @php
                                                            $stStock = $itemStoreStocks->get($st->id);
                                                            $stQty = $stStock ? (int) $stStock->quantity : 0;
                                                            $stLoc = $stStock?->location_code ? ' [' . $stStock->location_code . ']' : '';
                                                            $stLabel = $st->name . ($hasItemStoreAllocations ? " — Stock: {$stQty}{$stLoc}" : '');
                                                        @endphp
                                                        <option value="{{ $st->id }}" {{ (int) $item->store_id === (int) $st->id ? 'selected' : '' }}>
                                                            {{ $stLabel }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="btn btn-outline-primary px-2" title="Enregistrer ce dépôt">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </div>
                                            <div class="mt-1 d-flex align-items-center gap-1 flex-wrap item-store-meta" id="item-store-meta-{{ $item->id }}">
                                                @if($item->store)
                                                    <span class="badge store-badge-themed" style="font-size: 0.68rem; {{ $item->store->badge_style }}">
                                                        <i class="fas fa-warehouse me-1"></i>{{ $item->store->name }}
                                                    </span>
                                                    @if($assignedStockRow?->location_code)
                                                        <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">
                                                            <i class="fas fa-map-pin text-danger me-1"></i>{{ $assignedStockRow->location_code }}
                                                        </span>
                                                    @endif
                                                @else
                                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size: 0.68rem;">
                                                        <i class="fas fa-exclamation-circle me-1"></i>Dépôt à attribuer
                                                    </span>
                                                @endif
                                            </div>
                                        </form>
                                    </td>
                                    <td class="text-center py-3 fw-semibold text-secondary tabular-nums">
                                        @if($item->original_price && (float) $item->original_price > (float) $item->price)
                                            <del class="text-muted small d-block">{{ currency($item->original_price) }}</del>
                                            <span class="text-success fw-bold">{{ currency($item->price) }}</span>
                                        @else
                                            {{ currency($item->price) }}
                                        @endif
                                    </td>
                                    <td class="text-center py-3 tabular-nums">
                                        <span class="badge {{ (int) $item->quantity > 1 ? 'order-multi-items-gold-badge' : 'bg-light text-dark border' }} px-2.5 py-1.5 fw-bold" style="border-radius: 8px;">
                                            x{{ $item->quantity }}
                                        </span>
                                        @if($normalizedShowStatus === 'livraison_incomplete')
                                            @php
                                                $itDeliv = (int) ($item->delivered_quantity ?? 0);
                                                $itRem = max(0, (int) $item->quantity - $itDeliv);
                                            @endphp
                                            <div class="mt-1">
                                                @if($itRem === 0)
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0.5" style="font-size: 0.65rem;">
                                                        <i class="fas fa-check me-1"></i>Livré
                                                    </span>
                                                @elseif($itDeliv > 0)
                                                    <span class="badge px-2 py-0.5" style="font-size: 0.65rem; background:#ecfdf5; color:#065f46; border:1px solid #6ee7b7;">
                                                        {{ $itDeliv }}/{{ $item->quantity }} livré · Reste {{ $itRem }}
                                                    </span>
                                                @else
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-0.5" style="font-size: 0.65rem;">
                                                        <i class="fas fa-clock me-1"></i>À livrer ({{ $itRem }})
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-end pe-3 py-3 fw-bold text-dark font-heading tabular-nums">
                                        <div>{{ currency($item->subtotal ?? ($item->price * $item->quantity)) }}</div>
                                        @if(auth()->check() && auth()->user()->hasAnyRole(['Admin', 'Super Admin']))
                                            @php
                                                $itQtyPos = max(0, (int) $item->quantity);
                                                $itRev = max(0.0, (float) ($item->subtotal ?? ($item->price * $itQtyPos)));
                                                $itFifoQty = $item->relationLoaded('batchAllocations') ? (int) $item->batchAllocations->sum('quantity') : 0;
                                                $itFifoCost = $item->relationLoaded('batchAllocations') ? (float) $item->batchAllocations->sum('total_cost') : 0.0;
                                                $itCatUnitCost = (float) ($item->variant?->cost_price ?? $item->product?->cost_price ?? 0);
                                                $itTotalCost = $itFifoCost + (max(0, $itQtyPos - $itFifoQty) * $itCatUnitCost);
                                                $itHasCost = $itTotalCost > 0 || $itCatUnitCost > 0;
                                                $itBenefit = $itRev - $itTotalCost;
                                                $itMargin = $itRev > 0 ? round(($itBenefit / $itRev) * 100, 1) : 0.0;
                                            @endphp
                                            <div class="mt-1 d-flex flex-column align-items-end gap-1" style="font-family: inherit;">
                                                @if($itHasCost)
                                                    <span class="text-muted fw-semibold" style="font-size: 0.7rem;">
                                                        Coût : <strong class="text-dark">{{ currency($itTotalCost) }}</strong>
                                                    </span>
                                                    <span class="badge fw-bold px-2 py-0.5" style="font-size: 0.68rem; background: #000000; color: #ffffff; border: 1px solid #000000;">
                                                        {{ $itBenefit >= 0 ? '+' : '' }}{{ currency($itBenefit) }} ({{ $itMargin }}%)
                                                    </span>
                                                @else
                                                    <span class="badge bg-light text-muted border fw-normal px-2 py-0.5" style="font-size: 0.66rem;">
                                                        Coût N/D
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        @if($order->items->isNotEmpty())
                            @php
                                $itemsGrossTotal = (float) $order->items->sum(fn ($it) => $it->subtotal ?? ($it->price * $it->quantity));
                            @endphp
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="ps-3 small text-muted fw-semibold">
                                        Total des articles commandés
                                    </td>
                                    <td class="text-center tabular-nums">
                                        <span class="badge bg-white text-dark border fw-bold px-2.5 py-1">{{ $order->items->sum('quantity') }} u.</span>
                                    </td>
                                    <td class="text-end pe-3 fw-extrabold text-dark font-heading tabular-nums">
                                        {{ currency($itemsGrossTotal) }}
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>

                <!-- Mobile Items Cards (Touch-friendly) -->
                <div class="d-flex flex-column gap-3 d-md-none">
                    @foreach($order->items as $item)
                        @php
                            $itemStoreStocks = $item->product ? $item->product->storeStocks->keyBy('store_id') : collect();
                            $hasItemStoreAllocations = $itemStoreStocks->isNotEmpty();
                        @endphp
                        <div class="order-mobile-item-card">
                            <div class="d-flex align-items-start gap-3">
                                <div class="order-item-thumb-box" style="width: 52px; height: 52px;">
                                    <img src="{{ $item->product_image }}"
                                         alt="{{ $item->clean_product_name }}"
                                         style="width: 100%; height: 100%; object-fit: contain;"
                                         onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';"
                                         loading="lazy">
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    @if($item->product)
                                        <a href="{{ route('products.edit', $item->product) }}" class="order-mobile-item-name">
                                            {{ $item->clean_product_name }}
                                        </a>
                                    @else
                                        <div class="order-mobile-item-name">
                                            {{ $item->clean_product_name }}
                                        </div>
                                    @endif
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap mt-1">
                                        <span class="text-muted font-monospace" style="font-size: 0.72rem;">SKU: {{ $item->product_sku ?: ($item->product?->sku ?? 'N/A') }}</span>
                                        @if($item->variant_name)
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-normal" style="font-size: 0.68rem;">
                                                <i class="fas fa-layer-group me-1"></i>{{ $item->variant_name }}
                                            </span>
                                        @endif
                                        @if($item->isForcedOutOfStock())
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle font-normal" style="font-size: 0.68rem;">
                                                <i class="fas fa-triangle-exclamation text-warning me-1"></i>Hors stock réel
                                            </span>
                                        @endif
                                    </div>
                                    @if($item->product?->tags && $item->product->tags->isNotEmpty())
                                        <div class="d-flex align-items-center gap-1 flex-wrap mt-1">
                                            @foreach($item->product->tags as $pTag)
                                                <span class="product-card-tag-badge" style="{{ $pTag->inline_style }} font-size: 0.56rem !important; padding: 1px 5px !important;">
                                                    @if(!empty($pTag->icon))
                                                        <i class="{{ $pTag->icon }}"></i>
                                                    @endif
                                                    <span>{{ $pTag->name }}</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="order-mobile-item-pricebar tabular-nums">
                                <span class="badge {{ (int) $item->quantity > 1 ? 'order-multi-items-gold-badge' : 'bg-white text-dark border' }} fw-bold px-2 py-1" style="font-weight: 700 !important;">
                                    @if($item->original_price && (float) $item->original_price > (float) $item->price)
                                        <del class="text-muted me-1">{{ currency($item->original_price) }}</del>
                                        <span class="text-success order-money-strong fw-bold" style="font-weight: 700 !important;">{{ currency($item->price) }}</span> &times; {{ $item->quantity }}
                                    @else
                                        {{ currency($item->price) }} &times; {{ $item->quantity }}
                                    @endif
                                </span>
                                <span class="order-money-strong text-dark" style="font-size: 0.96rem;">
                                    {{ currency($item->subtotal ?? ($item->price * $item->quantity)) }}
                                </span>
                            </div>

                            @if(auth()->check() && auth()->user()->hasAnyRole(['Admin', 'Super Admin']))
                                @php
                                    $mobQtyPos = max(0, (int) $item->quantity);
                                    $mobRev = max(0.0, (float) ($item->subtotal ?? ($item->price * $mobQtyPos)));
                                    $mobFifoQty = $item->relationLoaded('batchAllocations') ? (int) $item->batchAllocations->sum('quantity') : 0;
                                    $mobFifoCost = $item->relationLoaded('batchAllocations') ? (float) $item->batchAllocations->sum('total_cost') : 0.0;
                                    $mobCatUnitCost = (float) ($item->variant?->cost_price ?? $item->product?->cost_price ?? 0);
                                    $mobTotalCost = $mobFifoCost + (max(0, $mobQtyPos - $mobFifoQty) * $mobCatUnitCost);
                                    $mobHasCost = $mobTotalCost > 0 || $mobCatUnitCost > 0;
                                    $mobBenefit = $mobRev - $mobTotalCost;
                                    $mobMargin = $mobRev > 0 ? round(($mobBenefit / $mobRev) * 100, 1) : 0.0;
                                @endphp
                                <div class="d-flex align-items-center justify-content-between gap-2 mt-2 px-2 py-1 rounded-3 border bg-white tabular-nums" style="font-size: 0.74rem;">
                                    @if($mobHasCost)
                                        <span class="text-muted">Coût : <strong class="text-dark">{{ currency($mobTotalCost) }}</strong></span>
                                        <span class="badge fw-bold px-2 py-0.5" style="font-size: 0.7rem; background: #000000; color: #ffffff; border: 1px solid #000000;">
                                            {{ $mobBenefit >= 0 ? '+' : '' }}{{ currency($mobBenefit) }} ({{ $mobMargin }}%)
                                        </span>
                                    @else
                                        <span class="text-muted">Coût : <span class="fst-italic">Non défini</span></span>
                                        <span class="badge bg-light text-muted border fw-normal px-2 py-0.5" style="font-size: 0.68rem;">Bénéfice N/D</span>
                                    @endif
                                </div>
                            @endif

                            <form action="{{ route('orders.items.update-store', [$order, $item]) }}"
                                  method="POST"
                                  class="item-store-form mt-2 m-0"
                                  data-item-id="{{ $item->id }}">
                                @csrf
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white text-primary px-2.5"><i class="fas fa-warehouse"></i></span>
                                    <select name="store_id" class="form-select item-store-select" style="min-height: 38px; font-size: 0.82rem;" aria-label="Dépôt pour {{ $item->clean_product_name }}">
                                        <option value="">— Non assigné —</option>
                                        @foreach($stores ?? [] as $st)
                                            @php
                                                $stStock = $itemStoreStocks->get($st->id);
                                                $stQty = $stStock ? (int) $stStock->quantity : 0;
                                                $stLoc = $stStock?->location_code ? ' [' . $stStock->location_code . ']' : '';
                                                $stLabel = $st->name . ($hasItemStoreAllocations ? " — {$stQty} dispo{$stLoc}" : '');
                                            @endphp
                                            <option value="{{ $st->id }}" {{ (int) $item->store_id === (int) $st->id ? 'selected' : '' }}>
                                                {{ $stLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-outline-primary px-3" style="min-height: 38px;" title="Enregistrer">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </div>
                            </form>

                            @if(strtolower((string) $order->status) !== 'cancelled' && (auth()->user()?->can('manage_orders') || auth()->user()?->can('edit_orders')))
                                <div class="mt-2 d-flex gap-1.5 flex-wrap">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary flex-fill fw-semibold"
                                            style="font-size: 0.78rem; min-height: 36px; border-radius: 9px;"
                                            onclick="openQuickEditItemPriceQty(this)"
                                            data-update-url="{{ route('orders.items.update', [$order, $item]) }}"
                                            data-product-name="{{ $item->display_name }}"
                                            data-image="{{ $item->product_image }}"
                                            data-price="{{ (float) $item->price }}"
                                            data-cost-price="{{ (float) ($item->variant?->cost_price ?? $item->product?->cost_price ?? 0) }}"
                                            data-quantity="{{ (int) $item->quantity }}">
                                        <i class="fas fa-pen me-1"></i>Prix / Qté
                                    </button>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary flex-fill fw-semibold replace-item-trigger"
                                            style="font-size: 0.78rem; min-height: 36px; border-radius: 9px;"
                                            onclick="openReplaceItemModal(this)"
                                            data-item-id="{{ $item->id }}"
                                            data-replace-url="{{ route('orders.items.replace', [$order, $item]) }}"
                                            data-product-id="{{ $item->product_id }}"
                                            data-product-name="{{ $item->clean_product_name }}"
                                            data-product-sku="{{ $item->product_sku ?: ($item->product?->sku ?? 'N/A') }}"
                                            data-variant-name="{{ $item->variant_name ?? '' }}"
                                            data-product-image="{{ $item->product_image }}"
                                            data-store-id="{{ $item->store_id ?? '' }}"
                                            data-store-name="{{ $item->store?->name ?? 'Non assigné' }}"
                                            data-price="{{ (float) $item->price }}"
                                            data-quantity="{{ (int) $item->quantity }}"
                                            data-subtotal="{{ (float) ($item->subtotal ?? ($item->price * $item->quantity)) }}">
                                        <i class="fas fa-right-left me-1"></i>Changer
                                    </button>
                                    @if($order->items->count() > 1)
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger fw-semibold px-2.5"
                                                style="font-size: 0.78rem; min-height: 36px; border-radius: 9px;"
                                                onclick="deleteOrderItemPrompt(this)"
                                                data-delete-url="{{ route('orders.items.destroy', [$order, $item]) }}"
                                                data-product-name="{{ $item->display_name }}"
                                                title="Supprimer cet article">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Historique complet & Traçabilité -->
            @php
                $historyCollection = $orderHistory ?? collect();
                $histStatusCount = $historyCollection->where('category', 'status')->count();
                $histStockCount = $historyCollection->where('category', 'stock')->count();
                $histPaymentCount = $historyCollection->where('category', 'payment')->count();
            @endphp
            <div class="product-form-card" id="orderHistorySection">
                <div class="product-form-card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h2 class="product-form-card-title m-0">
                        <i class="fas fa-clock-rotate-left text-danger"></i> Historique complet &amp; Traçabilité
                        <span class="badge bg-light text-dark border rounded-pill ms-1.5" id="orderHistoryVisibleCount">{{ $historyCollection->count() }}</span>
                    </h2>
                    <div class="d-flex flex-wrap gap-1.5 order-scroll-pills" id="orderHistoryFilters">
                        <button type="button" class="order-history-filter-pill active" data-history-cat="all">
                            Tout ({{ $historyCollection->count() }})
                        </button>
                        <button type="button" class="order-history-filter-pill" data-history-cat="status">
                            Statuts &amp; Modifs ({{ $histStatusCount }})
                        </button>
                        <button type="button" class="order-history-filter-pill" data-history-cat="stock">
                            Stock ({{ $histStockCount }})
                        </button>
                        <button type="button" class="order-history-filter-pill" data-history-cat="payment">
                            Paiements ({{ $histPaymentCount }})
                        </button>
                    </div>
                </div>

                @if($historyCollection->isNotEmpty())
                    <div class="order-history-timeline mt-2" id="orderHistoryTimeline">
                        @foreach($historyCollection as $event)
                            <div class="order-history-item" data-history-cat="{{ $event->category }}">
                                <div class="order-history-node {{ $event->badge_class }} border">
                                    <i class="{{ $event->icon }}"></i>
                                </div>
                                <div class="order-history-card">
                                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                                        <div class="fw-bold text-dark" style="font-size: 0.88rem;">
                                            {{ html_entity_decode((string) $event->title, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                                        </div>
                                        <div class="small text-muted d-flex align-items-center gap-2">
                                            @if($event->timestamp)
                                                <span title="{{ $event->timestamp->format('d/m/Y H:i:s') }}">
                                                    <i class="far fa-clock me-1"></i>{{ $event->timestamp->format('d/m/Y à H:i') }}
                                                </span>
                                                <span class="badge bg-white text-secondary border rounded-pill" style="font-size: 0.68rem;">
                                                    {{ $event->timestamp->diffForHumans() }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    @if($event->description)
                                        <div class="small text-secondary mb-2">{{ html_entity_decode((string) $event->description, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</div>
                                    @endif

                                    @if(!empty($event->changes))
                                        <div class="d-flex flex-wrap gap-1.5 mb-2">
                                            @foreach($event->changes as $chg)
                                                <div class="order-diff-chip">
                                                    <span class="fw-semibold text-secondary">{{ $chg['field'] }} :</span>
                                                    @if($chg['old'] !== null)
                                                        <span class="text-danger text-decoration-line-through">{{ html_entity_decode((string) $chg['old'], ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</span>
                                                        <i class="fas fa-arrow-right text-muted" style="font-size: 0.65rem;"></i>
                                                    @endif
                                                    <span class="fw-bold text-dark">{{ html_entity_decode((string) $chg['new'], ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if(!empty($event->meta))
                                        <div class="d-flex flex-wrap gap-1.5 mb-2">
                                            @foreach($event->meta as $mKey => $mVal)
                                                <div class="order-diff-chip">
                                                    <span class="fw-semibold text-secondary">{{ $mKey }} :</span>
                                                    <span class="fw-bold text-dark">{{ html_entity_decode((string) $mVal, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1.5 border-top border-light-subtle text-muted" style="font-size: 0.74rem;">
                                        <span>
                                            <i class="fas fa-user-shield me-1 text-secondary"></i>
                                            Par : <strong class="text-dark">{{ $event->actor }}</strong>
                                        </span>
                                        @if(!empty($event->ip))
                                            <span class="font-monospace">IP: {{ $event->ip }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div id="orderHistoryEmptyCat" class="text-center py-4 text-muted small d-none">
                        <i class="fas fa-filter fa-lg mb-2 opacity-25 d-block"></i>
                        Aucun événement dans cette catégorie pour cette commande.
                    </div>
                @else
                    <div class="text-center py-4 text-muted small">
                        <i class="fas fa-history fa-2x mb-2 opacity-25 d-block"></i>
                        Aucun historique détaillé enregistré pour cette commande.
                    </div>
                @endif
            </div>
        </div>

        <!-- Colonne Latérale (Droite) : Récapitulatif, Client & Paiement -->
        <div class="col-12 col-lg-4 order-show-side-col">
            <div class="order-show-sidebar">
            <!-- Récapitulatif Financier -->
            <div class="product-form-card mb-4" id="orderSummarySection">
                <div class="product-form-card-header d-flex align-items-center justify-content-between gap-2">
                    <h2 class="product-form-card-title mb-0">
                        <i class="fas fa-calculator text-success"></i> Récapitulatif Financier
                    </h2>
                    <span class="tax-mode-pill tax-mode-{{ $order->normalized_tax_mode }}" id="show-summary-tax-pill">{{ $order->tax_mode_label }}</span>
                </div>

                <div class="d-flex flex-column gap-3 tabular-nums">
                    <div class="d-flex justify-content-between align-items-center text-secondary small">
                        <span>Sous-total HT</span>
                        <span class="fw-semibold text-dark">{{ currency($order->subtotal) }}</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center text-secondary small">
                        <span>{{ setting('tax_label', 'TVA') }} ({{ floatval(setting('tax_rate', 20)) }}%)</span>
                        <span class="fw-semibold text-dark">{{ currency($order->tax) }}</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center text-secondary small">
                        <span>Frais de livraison</span>
                        <span class="fw-semibold text-dark" id="show-summary-shipping">{{ $order->shipping_cost > 0 ? currency($order->shipping_cost) : 'Gratuit' }}</span>
                    </div>

                    @if($order->discount > 0)
                        <div class="d-flex justify-content-between align-items-center text-success small">
                            <span>Remise</span>
                            <span class="fw-semibold">-{{ currency($order->discount) }}</span>
                        </div>
                    @endif

                    <div class="order-total-highlight d-flex justify-content-between align-items-center mt-1">
                        <span class="order-money-strong text-dark fs-6">Total <span id="show-total-tax-label">{{ $order->tax_mode_label }}</span></span>
                        <span class="order-money-strong text-danger fs-4" id="show-summary-total">{{ currency($order->total) }}</span>
                    </div>

                    @if((float) ($order->remaining_amount ?? 0) > 0 && (float) $order->total > 0)
                        @php
                            $paidProgressPct = min(100, max(0, round((((float) ($order->paid_amount ?? 0)) / (float) $order->total) * 100)));
                        @endphp
                        <div class="order-info-tile mt-1">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Réglé : <strong class="text-success">{{ currency($order->paid_amount ?? 0) }}</strong></span>
                                <span class="text-muted">Reste : <strong class="text-danger" id="show-summary-remaining">{{ currency($order->remaining_amount) }}</strong></span>
                            </div>
                            <div class="progress" style="height: 6px; border-radius: 999px; background: #e2e8f0;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: {{ $paidProgressPct }}%;" aria-valuenow="{{ $paidProgressPct }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    @endif

                    <!-- Statut du Paiement -->
                    <div class="mt-1 text-center py-2 px-3 rounded-pill {{ $showPayBadgeClass }} fw-semibold small">
                        <i class="fas fa-credit-card me-1.5"></i> {{ $showPayFullText }}
                    </div>

                    <!-- Accès rapide Documents (Mobile & Tablette) -->
                    <div class="d-flex d-lg-none flex-wrap gap-2 mt-1 pt-3 border-top">
                        @if(!$order->invoice)
                            <form action="{{ route('orders.generate-invoice', $order) }}" method="POST" class="flex-fill m-0 p-0">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-success w-100 fw-semibold">
                                    <i class="fas fa-file-invoice me-1"></i>Créer Facture
                                </button>
                            </form>
                        @else
                            <a href="{{ route('invoices.show', $order->invoice) }}" class="btn btn-sm btn-success flex-fill fw-semibold text-white">
                                <i class="fas fa-file-invoice me-1"></i>Facture #{{ $order->invoice->invoice_number }}
                            </a>
                            <a href="{{ route('invoices.delivery-note', $order->invoice) }}" class="btn btn-sm btn-info flex-fill fw-semibold text-white" style="background: #0284c7; border-color: #0284c7;">
                                <i class="fas fa-truck-loading me-1"></i>BL #{{ $order->invoice->delivery_note_number }}
                            </a>
                        @endif

                        @if(!$order->quote)
                            <form action="{{ route('orders.generate-quote', $order) }}" method="POST" class="flex-fill m-0 p-0">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-warning w-100 fw-semibold" style="color: #b45309; border-color: #fde68a; background: #fffdf5;">
                                    <i class="fas fa-file-alt me-1"></i>Créer Devis
                                </button>
                            </form>
                        @else
                            <a href="{{ route('invoices.show', $order->quote) }}" class="btn btn-sm btn-warning flex-fill fw-semibold" style="color: #78350f;">
                                <i class="fas fa-file-alt me-1"></i>Devis #{{ $order->quote->invoice_number }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Fiche Client & Livraison -->
            <div class="product-form-card mb-4 {{ $order->is_blacklisted ? 'border-danger' : '' }}" id="orderClientSection">
                <div class="product-form-card-header d-flex align-items-center justify-content-between">
                    <h2 class="product-form-card-title m-0">
                        <i class="fas fa-user-circle text-primary"></i> Client & Livraison
                    </h2>
                    @if($order->is_blacklisted)
                        <span class="badge bg-danger text-white fw-bold px-2 py-1" style="font-size: 0.72rem;">
                            <i class="fas fa-ban me-1"></i>Liste Noire
                        </span>
                    @endif
                </div>

                <div class="order-client-identity-box d-flex align-items-center gap-3 mb-3">
                    <div style="width: 48px; height: 48px; border-radius: 12px; background: {{ $order->is_blacklisted ? 'linear-gradient(135deg, #fee2e2 0%, #fca5a5 100%)' : 'linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%)' }}; color: {{ $order->is_blacklisted ? '#dc2626' : '#2563eb' }}; font-weight: 800; font-size: 1.15rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1.5px solid {{ $order->is_blacklisted ? '#f87171' : '#bfdbfe' }}; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);">
                        @if($order->is_blacklisted)
                            <i class="fas fa-ban"></i>
                        @else
                            {{ strtoupper(substr($order->customer_name ?: 'C', 0, 1)) }}
                        @endif
                    </div>
                    <div class="min-w-0 flex-grow-1">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold text-dark text-truncate" style="font-size: 1rem;">{{ $order->customer_name ?: 'Client de passage' }}</span>
                            @php $tier = $order->customer_tier; @endphp
                            <span class="badge {{ $tier['badge_class'] }}" style="font-size: 0.7rem; padding: 3px 8px;" title="{{ $tier['description'] }}">
                                <i class="fas {{ $tier['icon'] }} me-1"></i>{{ $tier['short'] }}
                            </span>
                            @if(($clientCancelledCount ?? 0) > 0)
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 0.7rem; padding: 3px 8px;" title="Ce client a déjà annulé {{ $clientCancelledCount }} commande(s)">
                                    <i class="fas fa-ban me-1"></i>Annulé · {{ $clientCancelledCount }} cmd{{ $clientCancelledCount > 1 ? 's' : '' }}
                                </span>
                            @endif
                        </div>
                        <div class="text-muted small mt-1 d-flex align-items-center justify-content-between gap-2 flex-wrap">
                            @if($order->customer_record)
                                <span><strong class="text-dark">{{ $order->customer_record->total_orders }}</strong> commande(s) &bull; <strong class="text-dark">{{ currency($order->customer_record->total_spent) }}</strong></span>
                                <a href="{{ route('customers.show', $order->customer_record) }}" class="badge bg-white text-primary border border-primary-subtle text-decoration-none px-2 py-1" title="Ouvrir la fiche client">
                                    <i class="fas fa-arrow-up-right-from-square me-1"></i>Fiche client
                                </a>
                            @else
                                <span>Nouvelle commande enregistrée</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="order-client-section-label">Coordonnées &amp; Adresse</div>
                <div class="d-flex flex-column gap-2 text-secondary small mb-3">
                    @if($order->customer_phone)
                        <div class="order-info-tile d-flex align-items-center gap-2">
                            <i class="fas fa-phone-alt text-primary flex-shrink-0" style="width: 16px;"></i>
                            <div class="min-w-0 flex-grow-1">
                                <span class="text-muted d-block" style="font-size: 0.68rem; line-height: 1.1;">Téléphone</span>
                                <a href="tel:{{ $order->customer_phone }}" class="text-decoration-none text-dark hover-danger fw-bold">{{ $order->customer_phone }}</a>
                            </div>
                            @php
                                $cleanPhone = preg_replace('/[^0-9]/', '', $order->customer_phone);
                                if (str_starts_with($cleanPhone, '0')) {
                                    $cleanPhone = '212' . substr($cleanPhone, 1);
                                }
                            @endphp
                            <a href="https://wa.me/{{ $cleanPhone }}" target="_blank" class="badge bg-success-subtle text-success border border-success-subtle text-decoration-none ms-auto px-2 py-1 flex-shrink-0" title="Contacter sur WhatsApp">
                                <i class="fab fa-whatsapp me-1"></i>WhatsApp
                            </a>
                        </div>
                    @endif

                    @if($order->customer_email)
                        <div class="order-info-tile d-flex align-items-center gap-2">
                            <i class="far fa-envelope text-primary flex-shrink-0" style="width: 16px;"></i>
                            <div class="min-w-0 flex-grow-1">
                                <span class="text-muted d-block" style="font-size: 0.68rem; line-height: 1.1;">Email</span>
                                <a href="mailto:{{ $order->customer_email }}" class="text-decoration-none text-dark hover-danger text-truncate d-block fw-semibold">{{ $order->customer_email }}</a>
                            </div>
                        </div>
                    @endif

                    @if(!$order->customer_phone && !$order->customer_email)
                        <div class="order-info-tile d-flex align-items-center gap-2 text-muted fst-italic">
                            <i class="fas fa-address-book opacity-50" style="width: 16px;"></i>
                            <span>Aucun téléphone ni email renseigné</span>
                        </div>
                    @endif

                    @if($order->shipping_address || $order->shipping_city)
                        <div class="order-info-tile d-flex align-items-start gap-2">
                            <i class="fas fa-map-marker-alt text-danger mt-1 flex-shrink-0" style="width: 16px;"></i>
                            <div class="min-w-0 flex-grow-1">
                                <span class="text-muted d-block mb-1" style="font-size: 0.68rem; line-height: 1.1;">Adresse de livraison</span>
                                @if($order->shipping_address)
                                    <div class="fw-semibold text-dark">{{ $order->shipping_address }}</div>
                                @endif
                                <div class="text-dark mt-1">
                                    @if($order->shipping_city)
                                        <span class="fw-bold">{{ $order->shipping_city }}</span>
                                    @endif
                                    @if($order->shipping_zip)
                                        <span>({{ $order->shipping_zip }})</span>
                                    @endif
                                    <span class="text-muted">&bull; {{ $order->shipping_country ?: 'Maroc' }}</span>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($order->invoice_company_name || $order->invoice_ice)
                        <div class="order-info-tile d-flex align-items-start gap-2">
                            <i class="fas fa-building text-indigo mt-1 flex-shrink-0" style="width: 16px; color: #4f46e5;"></i>
                            <div class="min-w-0 flex-grow-1">
                                <span class="text-muted d-block mb-1" style="font-size: 0.68rem; line-height: 1.1;">Facturation Société</span>
                                @if($order->invoice_company_name)
                                    <div class="fw-bold text-dark">{{ $order->invoice_company_name }}</div>
                                @endif
                                @if($order->invoice_ice)
                                    <div class="text-muted font-monospace" style="font-size: 0.74rem;">ICE : <strong class="text-dark">{{ $order->invoice_ice }}</strong></div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                <div class="order-client-section-label pt-2 border-top">Suivi &amp; Traitement</div>
                <div class="d-flex flex-column gap-2 text-secondary small">

                    @php
                        $tileDeliveryColor = match ($order->effective_delivery_type) {
                            'our_team' => '#1d4ed8',
                            'ozon' => '#b45309',
                            'autre' => '#6d28d9',
                            default => '#dc2626',
                        };
                        $tileDeliveryIcon = match ($order->effective_delivery_type) {
                            'our_team' => 'fa-people-carry-box',
                            'ozon' => 'fa-box-open',
                            'autre' => 'fa-truck-arrow-right',
                            default => 'fa-store',
                        };
                    @endphp
                    <div class="order-info-tile d-flex align-items-center justify-content-between gap-2" id="show-delivery-tile-wrap">
                        <span class="text-muted">
                            <i class="fas fa-shipping-fast me-1 text-danger"></i>Type de livraison
                        </span>
                        <span class="fw-bold d-inline-flex align-items-center gap-1" style="color: {{ $tileDeliveryColor }};" id="show-delivery-tile-val">
                            <i class="fas {{ $tileDeliveryIcon }}" id="show-delivery-tile-icon"></i>
                            <span id="show-delivery-tile-label">{{ $order->effective_delivery_type_label }}</span>
                        </span>
                    </div>

                    @if($order->isPosOrder() || $order->createdByUser)
                        <div class="order-info-tile d-flex align-items-center justify-content-between gap-2" id="show-created-by-tile">
                            <span class="text-muted">
                                <i class="fas fa-user-tie me-1 text-primary"></i>{{ $order->isPosOrder() ? 'Créée par (POS)' : 'Créée par' }}
                            </span>
                            <span class="fw-bold text-dark">
                                {{ $order->createdByUser?->name ?? 'Utilisateur inconnu' }}
                            </span>
                        </div>
                    @endif

                    @if(!$order->isPosOrder() || $order->confirmedByUser)
                        <div class="order-info-tile d-flex align-items-center justify-content-between gap-2" id="show-confirmed-by-tile">
                            <span class="text-muted">
                                <i class="fas fa-user-check me-1 text-success"></i>Confirmée par
                            </span>
                            @if($order->confirmedByUser)
                                <div class="text-end">
                                    <div class="fw-bold text-success">{{ $order->confirmedByUser->name }}</div>
                                    @if($order->confirmed_at)
                                        <div class="text-muted" style="font-size: 0.7rem;">{{ $order->confirmed_at->format('d/m/Y à H:i') }}</div>
                                    @endif
                                </div>
                            @else
                                <span class="text-muted fst-italic">En attente de confirmation</span>
                            @endif
                        </div>
                    @endif

                    @if($order->ozon_tracking_number)
                        <div class="order-info-tile d-flex flex-column gap-2" id="show-ozon-tile">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <span class="text-muted">
                                    <i class="fas fa-box-open me-1 text-warning"></i>Colis OzonExpress
                                </span>
                                <div class="d-flex align-items-center gap-1">
                                    <span class="font-monospace fw-bold text-dark">{{ $order->ozon_tracking_number }}</span>
                                    <button type="button" class="btn btn-sm btn-light border px-1.5 py-0" style="font-size: 0.68rem;" onclick="navigator.clipboard?.writeText('{{ $order->ozon_tracking_number }}')" title="Copier le tracking">
                                        <i class="far fa-copy"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                <span class="badge text-white fw-bold px-2 py-1"
                                      id="show-ozon-tile-status-{{ $order->id }}"
                                      style="background: {{ $order->ozon_status_color ?: '#17171F' }}; font-size: 0.72rem;">
                                    {{ $order->ozon_status_label ?: ($order->ozon_status_code ?: 'En attente') }}
                                </span>
                                @if($order->ozon_delivery_note_ref)
                                    <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.68rem;">
                                        BL: {{ $order->ozon_delivery_note_ref }}
                                    </span>
                                @elseif($order->ozon_synced_at)
                                    <span class="text-muted" style="font-size: 0.7rem;">
                                        Sync : {{ $order->ozon_synced_at->format('d/m H:i') }}
                                    </span>
                                @endif
                            </div>
                            @if($canEditOrderShow && !$order->ozon_delivery_note_ref)
                                <form action="{{ route('orders.ozon.save-bl-ref', $order) }}" method="POST" class="d-flex align-items-center gap-1 mt-1">
                                    @csrf
                                    <input type="text" name="ozon_delivery_note_ref" class="form-control form-control-sm font-monospace" style="font-size: 0.72rem; height: 28px;" placeholder="Réf. BL Ozon (ex: BL...)" required>
                                    <button type="submit" class="btn btn-sm btn-light border fw-semibold px-2" style="font-size: 0.7rem; height: 28px;" title="Associer un BL déjà créé sur OzonExpress">OK</button>
                                </form>
                            @endif
                            <div class="d-flex flex-wrap gap-2 mt-1">
                                @if($canEditOrderShow)
                                    <button type="button"
                                            class="btn btn-sm btn-outline-dark rounded-pill flex-fill fw-semibold"
                                            style="font-size: 0.74rem;"
                                            onclick="syncOrderOzonTracking({{ $order->id }}, this)">
                                        <i class="fas fa-rotate me-1"></i>Actualiser
                                    </button>
                                @endif
                                <div class="dropdown flex-fill">
                                    <button type="button"
                                            class="btn btn-sm btn-dark rounded-pill w-100 fw-semibold dropdown-toggle"
                                            style="font-size: 0.74rem;"
                                            data-bs-toggle="dropdown"
                                            aria-expanded="false">
                                        <i class="fas fa-print me-1"></i>Étiquette
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border rounded-3 p-1.5">
                                        <li>
                                            <a class="dropdown-item rounded-2 py-1.5 px-2 small fw-semibold" href="{{ route('orders.ozon.delivery-label', [$order, 'format' => '10x10']) }}" target="_blank">
                                                <i class="fas fa-tag text-danger me-1.5"></i>Étiquette 10×10 cm
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item rounded-2 py-1.5 px-2 small fw-semibold" href="{{ route('orders.ozon.delivery-label', [$order, 'format' => 'a4']) }}" target="_blank">
                                                <i class="fas fa-file-pdf text-primary me-1.5"></i>Étiquette A4
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item rounded-2 py-1.5 px-2 small fw-semibold" href="{{ route('orders.ozon.delivery-label', [$order, 'format' => 'bl']) }}" target="_blank">
                                                <i class="fas fa-file-lines text-secondary me-1.5"></i>Bon de livraison PDF
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    @elseif($canEditOrderShow && strtolower((string) $order->status) !== 'cancelled')
                        <div class="order-info-tile d-flex align-items-center justify-content-between gap-2">
                            <span class="text-muted">
                                <i class="fas fa-box-open me-1 text-warning"></i>OzonExpress
                            </span>
                            <button type="button"
                                    class="btn btn-sm btn-warning text-dark rounded-pill px-3 py-1 fw-bold"
                                    style="font-size: 0.72rem;"
                                    onclick="openCreateOzonParcelModal()">
                                <i class="fas fa-plus me-1"></i>Créer colis
                            </button>
                        </div>
                    @endif
                </div>

                <!-- Actions Blacklist et Historique Client -->
                <div class="pt-3 mt-3 border-top d-flex flex-column gap-2">
                    @if($order->customer_record)
                        <a href="{{ route('customers.show', $order->customer_record) }}" class="btn btn-sm btn-light border rounded-pill w-100 d-inline-flex align-items-center justify-content-center gap-1.5 fw-semibold shadow-2xs">
                            <i class="fas fa-user-clock text-primary"></i> <span>Voir l'historique complet du client</span>
                        </a>
                    @endif

                    @if($order->is_blacklisted)
                        <form method="POST" action="{{ route('orders.toggle-blacklist', $order) }}" onsubmit="return confirm('Confirmer le retrait de ce client de la liste noire ?');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-success rounded-pill w-100 d-inline-flex align-items-center justify-content-center gap-1.5 fw-semibold">
                                <i class="fas fa-check-circle"></i> <span>Retirer de la Liste Noire</span>
                            </button>
                        </form>
                    @else
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill w-100 d-inline-flex align-items-center justify-content-center gap-1.5 fw-semibold" data-bs-toggle="modal" data-bs-target="#blacklistOrderModal">
                            <i class="fas fa-ban"></i> <span>Ajouter à la Liste Noire</span>
                        </button>
                    @endif
                </div>
            </div>

            <!-- Détails du Règlement -->
            <div class="product-form-card" id="orderPaymentSection">
                <div class="product-form-card-header">
                    <h2 class="product-form-card-title">
                        <i class="fas fa-money-check-dollar text-secondary"></i> Modalités de Paiement
                    </h2>
                </div>

                <div class="d-flex flex-column gap-3 small">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Mode :</span>
                        @php
                            $orderMethodDisplay = match(strtolower((string) $order->payment_method)) {
                                'cash' => 'Espèces',
                                'card' => 'Carte bancaire',
                                'virement', 'bank_transfer' => 'Virement bancaire',
                                'cheque', 'chèque' => 'Chèque',
                                'cod', 'cash_on_delivery' => 'COD (À la livraison)',
                                'credit' => 'Crédit',
                                'other' => 'Autre',
                                default => ucfirst(str_replace('_', ' ', $order->payment_method ?: 'Non spécifié')),
                            };
                        @endphp
                        <span class="fw-bold text-dark">{{ $orderMethodDisplay }}</span>
                    </div>

                    @if($order->payment_status === 'partial' || (float) ($order->remaining_amount ?? 0) > 0)
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Payé :</span>
                            <span class="fw-bold text-success">{{ currency($order->paid_amount ?? 0) }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Reste à payer :</span>
                            <span class="fw-bold text-danger" id="show-payment-remaining">{{ currency($order->remaining_amount ?? 0) }}</span>
                        </div>
                        @if($order->payment_due_date)
                            @php
                                $isOverdue = $order->payment_due_date->isPast() && !$order->payment_due_date->isToday() && $order->payment_status !== 'paid';
                            @endphp
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted">Échéance :</span>
                                <span class="fw-bold {{ $isOverdue ? 'text-danger' : 'text-dark' }}">
                                    {{ $order->payment_due_date->format('d/m/Y') }}
                                    @if($isOverdue)
                                        <span class="badge bg-danger-subtle text-danger ms-1" style="font-size: 0.68rem;">En retard</span>
                                    @endif
                                </span>
                            </div>
                        @endif
                    @endif

                    @if($order->transaction_id)
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Réf. Transaction :</span>
                            <span class="font-monospace fw-semibold text-dark">{{ $order->transaction_id }}</span>
                        </div>
                    @endif

                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Date d'enregistrement :</span>
                        <span class="text-dark">{{ $order->created_at->format('d/m/Y à H:i') }}</span>
                    </div>

                    @php $orderPaymentAttachments = $order->payment_attachments_list; @endphp
                    @if(!empty($orderPaymentAttachments))
                        <div class="pt-2.5 mt-1 border-top">
                            <div class="text-muted mb-2 d-flex align-items-center justify-content-between">
                                <span><i class="fas fa-paperclip me-1"></i> Justificatifs / Documents ({{ count($orderPaymentAttachments) }})</span>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($orderPaymentAttachments as $att)
                                    <a href="{{ $att['url'] }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="d-inline-flex align-items-center gap-2 p-1.5 pe-2.5 rounded-3 border bg-light text-decoration-none text-dark"
                                       style="max-width: 100%;"
                                       title="Ouvrir {{ $att['name'] }}">
                                        @if($att['is_image'])
                                            <img src="{{ $att['url'] }}"
                                                 alt="{{ $att['name'] }}"
                                                 style="width: 36px; height: 36px; object-fit: cover; border-radius: 6px; border: 1px solid #e2e8f0; flex-shrink: 0;">
                                        @else
                                            <span class="d-inline-flex align-items-center justify-content-center rounded-2 bg-danger-subtle text-danger"
                                                  style="width: 36px; height: 36px; flex-shrink: 0;">
                                                <i class="fas fa-file-pdf"></i>
                                            </span>
                                        @endif
                                        <span class="text-truncate small fw-semibold" style="max-width: 150px;">{{ $att['name'] }}</span>
                                        <i class="fas fa-external-link-alt text-muted" style="font-size: 0.7rem;"></i>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($order->payment_status !== 'paid' && $order->customer_id)
                        <div class="pt-2.5 mt-1 border-top">
                            <a href="{{ route('customers.show', $order->customer_id) }}" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold w-100">
                                <i class="fas fa-wallet me-1.5"></i> Encaisser / Solde Client ({{ currency($order->customer->current_balance ?? $order->total) }})
                            </a>
                        </div>
                    @endif
                </div>
            </div>
            </div>
        </div>
    </div>

    <!-- Barre d'actions tactile fixe en bas (Mobile & Tablette < 992px) -->
    <div class="order-show-mobile-dock d-flex d-lg-none" aria-label="Actions rapides commande">
        @if(!$order->invoice)
            <form action="{{ route('orders.generate-invoice', $order) }}" method="POST" class="d-flex flex-fill m-0 p-0">
                @csrf
                <button type="submit" class="btn btn-outline-success order-dock-btn w-100">
                    <i class="fas fa-file-invoice"></i> <span>Facture</span>
                </button>
            </form>
        @else
            <a href="{{ route('invoices.show', $order->invoice) }}" class="btn btn-success order-dock-btn text-white">
                <i class="fas fa-file-invoice"></i> <span>Facture</span>
            </a>
        @endif

        @if($order->invoice)
            <a href="{{ route('invoices.delivery-note', $order->invoice) }}" class="btn btn-info order-dock-btn text-white" style="background: #0284c7; border-color: #0284c7;">
                <i class="fas fa-truck-loading"></i> <span>BL</span>
            </a>
        @elseif($order->quote)
            <a href="{{ route('invoices.show', $order->quote) }}" class="btn btn-warning order-dock-btn" style="color: #78350f;">
                <i class="fas fa-file-alt"></i> <span>Devis</span>
            </a>
        @else
            <form action="{{ route('orders.generate-quote', $order) }}" method="POST" class="d-flex flex-fill m-0 p-0">
                @csrf
                <button type="submit" class="btn btn-outline-warning order-dock-btn w-100" style="color: #b45309; border-color: #fde68a; background: #fffdf5;">
                    <i class="fas fa-file-alt"></i> <span>Devis</span>
                </button>
            </form>
        @endif

        @if($showCleanPhone)
            <a href="https://wa.me/{{ $showCleanPhone }}"
               target="_blank"
               rel="noopener"
               class="btn btn-success order-dock-icon-btn text-white"
               style="background: #16a34a; border-color: #16a34a;"
               title="Contacter sur WhatsApp">
                <i class="fab fa-whatsapp fs-6"></i>
            </a>
        @endif

        @if($canEditOrderShow)
            <a href="{{ route('orders.edit', $order) }}"
               class="btn btn-danger order-dock-btn text-white"
               style="background: #dc2626; border-color: #dc2626;">
                <i class="fas fa-pencil-alt"></i> <span>Modifier</span>
            </a>
        @endif
    </div>
    </div> <!-- /.order-show-page -->

    <!-- Modal d'ajout à la Liste Noire -->
    <div class="modal fade" id="blacklistOrderModal" tabindex="-1" aria-labelledby="blacklistOrderModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-bottom px-4 pt-4 pb-3" style="background: #fef2f2; border-top-left-radius: 16px; border-top-right-radius: 16px;">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width: 38px; height: 38px; border-radius: 10px; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; border: 1px solid #fecaca;">
                            <i class="fas fa-ban"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-danger mb-0" id="blacklistOrderModalLabel">Placer sur Liste Noire</h5>
                            <div class="text-muted small">Ce client sera signalé sur toutes ses commandes futures</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <form method="POST" action="{{ route('orders.toggle-blacklist', $order) }}">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="p-3 rounded-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                            <div class="small text-muted mb-1">Client concerné :</div>
                            <div class="fw-bold text-dark fs-6">{{ $order->customer_name ?: 'Client sans nom' }}</div>
                            <div class="small text-secondary">{{ $order->customer_phone ?: $order->customer_email }}</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark small">Motif du blacklistage <span class="text-danger">*</span></label>
                            <select name="reason_preset" class="form-select form-select-sm mb-2" onchange="if(this.value){ document.getElementById('customReason').value = this.value; }">
                                <option value="">-- Choisir un motif fréquent --</option>
                                <option value="Colis refusé à la livraison sans motif">Colis refusé à la livraison sans motif</option>
                                <option value="Fausse commande / Numéro injoignable">Fausse commande / Numéro injoignable</option>
                                <option value="Impayé / Chèque rejeté">Impayé / Chèque rejeté</option>
                                <option value="Comportement abusif / Harcèlement">Comportement abusif / Harcèlement</option>
                                <option value="Retours répétés injustifiés">Retours répétés injustifiés</option>
                            </select>
                            <textarea name="reason" id="customReason" class="form-control" rows="3" placeholder="Précisez la raison détaillée du blacklistage..." required>Colis refusé à la livraison sans motif</textarea>
                            <div class="form-text small">Cette note sera visible par tous les administrateurs lors de la réception de nouvelles commandes.</div>
                        </div>
                    </div>
                    <div class="modal-footer border-top px-4 py-3 bg-light" style="border-bottom-left-radius: 16px; border-bottom-right-radius: 16px;">
                        <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 py-1.5" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-sm btn-danger rounded-pill px-4 py-1.5 fw-semibold shadow-xs" style="background: #dc2626; border-color: #dc2626;">
                            <i class="fas fa-ban me-1.5"></i> Confirmer le Blacklistage
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if(strtolower((string) $order->status) !== 'cancelled' && (auth()->user()?->can('manage_orders') || auth()->user()?->can('edit_orders')))
    <!-- Modal Remplacement Produit & Stock -->
    <div class="modal fade" id="replaceOrderItemModal" tabindex="-1" aria-labelledby="replaceOrderItemModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-bottom px-3 px-sm-4 pt-3 pt-sm-4 pb-3" style="background: #eff6ff; border-top-left-radius: 16px; border-top-right-radius: 16px;">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <div style="width: 38px; height: 38px; border-radius: 10px; background: #dbeafe; color: #1d4ed8; display: flex; align-items: center; justify-content: center; font-size: 1rem; border: 1px solid #bfdbfe; flex-shrink: 0;">
                            <i class="fas fa-right-left"></i>
                        </div>
                        <div class="min-w-0">
                            <h5 class="modal-title fw-bold text-dark mb-0 text-truncate" id="replaceOrderItemModalLabel">Remplacer le produit</h5>
                            <div class="text-muted small text-truncate">Commande <span class="font-monospace fw-semibold">#{{ $order->order_number }}</span> &bull; Stock &amp; totaux</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close flex-shrink-0" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>

                <div class="modal-body p-3 p-sm-4">
                    <!-- Article actuel -->
                    <div class="p-3 rounded-3 mb-3 border" style="background: #f8fafc;" id="replaceOldItemCard">
                        <div class="text-uppercase text-muted fw-bold mb-2" style="font-size: 0.68rem; letter-spacing: 0.05em;">Article actuel</div>
                        <div class="d-flex align-items-center gap-3" id="replaceOldItemBanner">
                            <img id="replaceOldImg" src="{{ asset('images/camera/cat_cameras.jpg') }}" alt="" style="width: 44px; height: 44px; object-fit: contain; border-radius: 8px; background: #fff; border: 1px solid #e2e8f0; padding: 2px;">
                            <div class="min-w-0 flex-grow-1">
                                <div class="fw-bold text-dark text-truncate" id="replaceOldName">—</div>
                                <div class="small text-muted d-flex flex-wrap gap-2">
                                    <span class="font-monospace" id="replaceOldSku"></span>
                                    <span id="replaceOldStore"></span>
                                    <span id="replaceOldPriceQty" class="fw-semibold text-dark"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recherche du nouveau produit -->
                    <div class="mb-3 d-flex flex-column flex-grow-1 min-h-0">
                        <label for="replaceProductSearch" class="form-label fw-semibold text-dark small mb-2">
                            <i class="fas fa-search text-primary me-1"></i>1. Rechercher le produit (Nom ou SKU)
                        </label>
                        <div class="input-group replace-search-group">
                            <span class="input-group-text bg-white text-muted border-end-0"><i class="fas fa-search"></i></span>
                            <input type="text" id="replaceProductSearch" class="form-control border-start-0 ps-1" placeholder="Tapez un nom de produit ou un SKU..." autocomplete="off">
                        </div>
                        <div id="replaceProductResults" class="replace-product-results-box border rounded-3 mt-2 bg-white">
                            <div class="text-center text-muted small py-4">Chargement des produits...</div>
                        </div>
                    </div>

                    <!-- Configuration du produit sélectionné -->
                    <div id="replaceSelectedConfig" class="d-none border rounded-3 p-3" style="background: #f8fafc;">
                        <div class="d-flex align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                            <div class="d-flex align-items-center gap-3 min-w-0">
                                <img id="replaceNewImg" src="{{ asset('images/camera/cat_cameras.jpg') }}" alt="" style="width: 44px; height: 44px; object-fit: contain; border-radius: 8px; background: #fff; border: 1px solid #e2e8f0; padding: 2px; flex-shrink: 0;">
                                <div class="min-w-0">
                                    <div class="fw-bold text-dark text-truncate" id="replaceNewName">—</div>
                                    <div class="small text-muted font-monospace" id="replaceNewMeta">—</div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5 flex-shrink-0" onclick="clearReplacementSelection()">
                                <i class="fas fa-times me-1"></i>Changer
                            </button>
                        </div>

                        <div class="row g-3">
                            <!-- Variante (affichée uniquement si le produit en possède) -->
                            <div class="col-12 d-none" id="replaceVariantWrap">
                                <label for="replaceVariantSelect" class="form-label fw-semibold text-dark small mb-1">
                                    <i class="fas fa-layer-group text-primary me-1"></i>Variante <span class="text-danger">*</span>
                                </label>
                                <select id="replaceVariantSelect" class="form-select form-select-sm"></select>
                            </div>

                            <!-- Magasin / Dépôt source (Stock) -->
                            <div class="col-12 col-md-6">
                                <label for="replaceStoreSelect" class="form-label fw-semibold text-dark small mb-1">
                                    <i class="fas fa-warehouse text-primary me-1"></i>Dépôt / Magasin source (Stock)
                                </label>
                                <select id="replaceStoreSelect" class="form-select form-select-sm"></select>
                                <div id="replaceStockHint" class="small mt-1"></div>
                            </div>

                            <!-- Quantité -->
                            <div class="col-6 col-md-3">
                                <label for="replaceQuantityInput" class="form-label fw-semibold text-dark small mb-1">Quantité <span class="text-danger">*</span></label>
                                <input type="number" id="replaceQuantityInput" class="form-control form-control-sm fw-bold" min="1" max="9999" value="1">
                            </div>

                            <!-- Prix unitaire -->
                            <div class="col-6 col-md-3">
                                <label for="replacePriceInput" class="form-label fw-semibold text-dark small mb-1">Prix unitaire ({{ setting('currency_symbol', 'DH') }})</label>
                                <input type="number" id="replacePriceInput" class="form-control form-control-sm fw-bold" min="0" step="0.01">
                            </div>
                        </div>

                        <!-- Aperçu financier -->
                        <div class="mt-3 pt-2.5 border-top d-flex flex-wrap align-items-center justify-content-between gap-2 small" id="replacePricePreview">
                            <div>
                                <span class="text-muted">Sous-total ligne :</span>
                                <span id="replacePreviewLineOld" class="text-decoration-line-through text-muted ms-1">0</span>
                                <i class="fas fa-arrow-right text-muted mx-1" style="font-size: 0.7rem;"></i>
                                <strong id="replacePreviewLineNew" class="text-primary">0</strong>
                            </div>
                            <div>
                                <span class="text-muted">Nouveau total commande estimé :</span>
                                <strong id="replacePreviewOrderTotal" class="text-danger fs-6 ms-1">0</strong>
                            </div>
                        </div>

                        @if($order->stock_deducted)
                            <div class="alert alert-info border-0 rounded-3 py-2 px-3 small mt-3 mb-0">
                                <i class="fas fa-boxes-stacked me-1"></i>
                                Le stock déjà déduit de l'ancien produit sera automatiquement restitué, puis le nouveau produit sera prélevé depuis le dépôt choisi.
                            </div>
                        @else
                            <div class="alert alert-secondary border-0 rounded-3 py-2 px-3 small mt-3 mb-0">
                                <i class="fas fa-clock me-1"></i>
                                Le stock n'a pas encore été déduit sur cette commande ; il sera prélevé automatiquement lors du passage à <strong>Livrée</strong>.
                            </div>
                        @endif
                    </div>
                </div>

                <div class="modal-footer border-top px-3 px-sm-4 py-3 bg-light d-flex align-items-center justify-content-end gap-2" style="border-bottom-left-radius: 16px; border-bottom-right-radius: 16px;">
                    <button type="button" class="btn btn-light border rounded-pill px-3 py-2 fw-semibold" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" id="confirmReplaceItemBtn" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold shadow-xs" disabled onclick="submitReplaceOrderItem()">
                        <i class="fas fa-check me-1.5"></i> Confirmer le remplacement
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal : Créer un colis OzonExpress -->
    <div class="modal fade" id="createOzonParcelModal" tabindex="-1" aria-labelledby="createOzonParcelModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-bottom px-4 pt-4 pb-3" style="background: #fffbeb; border-top-left-radius: 16px; border-top-right-radius: 16px;">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width: 40px; height: 40px; border-radius: 10px; background: #fef3c7; color: #b45309; display: flex; align-items: center; justify-content: center; font-size: 1.05rem; border: 1px solid #fde68a;">
                            <i class="fas fa-box-open"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0" id="createOzonParcelModalLabel">Créer un colis OzonExpress</h5>
                            <div class="small text-muted">Commande #{{ $order->order_number }}</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body p-4">
                    @php
                        $isPaidNonPos = in_array(strtolower((string) $order->payment_status), ['paid', 'payé'], true)
                            && !$order->isPosOrder()
                            && strtolower((string) $order->payment_method) !== 'cod';
                        $ozonDefaultPrice = (float) ($order->remaining_amount ?? 0) > 0
                            ? round((float) $order->remaining_amount, 2)
                            : ($isPaidNonPos ? 0 : round((float) $order->total, 2));
                        $ozonDefaultNature = $order->items->map(fn ($it) => $it->clean_product_name . ' x' . $it->quantity)->implode(', ');
                    @endphp
                    <div id="ozonParcelErrorBox" class="alert alert-danger d-none rounded-3 small mb-3"></div>
                    <form id="createOzonParcelForm" onsubmit="submitCreateOzonParcel(event)">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small mb-1">Destinataire <span class="text-danger">*</span></label>
                                <input type="text" id="ozonReceiver" class="form-control" value="{{ $order->customer_name }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small mb-1">Téléphone <span class="text-danger">*</span></label>
                                <input type="text" id="ozonPhone" class="form-control" value="{{ $order->customer_phone }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small mb-1">
                                    Ville OzonExpress <span class="text-danger">*</span>
                                    <span class="text-muted fw-normal" id="ozonCityMatchHint">(Commande : {{ $order->shipping_city ?: 'Non précisée' }})</span>
                                </label>
                                <input type="text" id="ozonCityFilter" class="form-control form-control-sm mb-1" placeholder="Rechercher une ville OzonExpress...">
                                <select id="ozonCityId" class="form-select" required>
                                    <option value="">Chargement des villes...</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small mb-1">Montant COD à encaisser (MAD) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" id="ozonPrice" class="form-control fw-bold" value="{{ $ozonDefaultPrice }}" required>
                                <div class="form-text">0 DH si déjà payée ; sinon reste à payer / total.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small mb-1">Adresse complète <span class="text-danger">*</span></label>
                                <input type="text" id="ozonAddress" class="form-control" value="{{ $order->shipping_address }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small mb-1">Type d'expédition <span class="text-danger">*</span></label>
                                <select id="ozonStock" class="form-select">
                                    <option value="0" {{ setting('ozonexpress_default_stock', '0') == '0' ? 'selected' : '' }}>Ramassage (0)</option>
                                    <option value="1" {{ setting('ozonexpress_default_stock', '0') == '1' ? 'selected' : '' }}>Stock OzonExpress (1)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small mb-1">Ouverture du colis</label>
                                <select id="ozonOpen" class="form-select">
                                    <option value="1" {{ setting('ozonexpress_default_open', '1') == '1' ? 'selected' : '' }}>Autoriser l'ouverture (1)</option>
                                    <option value="2" {{ setting('ozonexpress_default_open', '1') == '2' ? 'selected' : '' }}>Ne pas ouvrir le colis (2)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small mb-1">Contenu (Nature)</label>
                                <input type="text" id="ozonNature" class="form-control" value="{{ \Illuminate\Support\Str::limit($ozonDefaultNature, 250, '') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small mb-1">Suivi personnalisé (Optionnel)</label>
                                <input type="text" id="ozonCustomTracking" class="form-control font-monospace" placeholder="Laisser vide pour génération auto">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small mb-1">Instructions / Note livreur</label>
                                <textarea id="ozonNote" class="form-control" rows="2">{{ $order->notes }}</textarea>
                            </div>
                            <div class="col-12 d-flex flex-wrap gap-4 pt-1">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="ozonFragile">
                                    <label class="form-check-label fw-semibold small" for="ozonFragile">Colis Fragile</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="ozonReplace">
                                    <label class="form-check-label fw-semibold small" for="ozonReplace">Colis Échange / Remplacement</label>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer border-top px-4 py-3 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" form="createOzonParcelForm" id="ozonParcelSubmitBtn" class="btn btn-warning text-dark fw-bold rounded-pill px-4 shadow-sm">
                        <i class="fas fa-paper-plane me-1"></i>Envoyer à OzonExpress
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

@push('scripts')
@php
    $replaceStoresPayload = ($stores ?? collect())->map(fn ($s) => [
        'id' => (int) $s->id,
        'name' => $s->name,
        'code' => $s->code,
        'is_default' => (bool) $s->is_default,
    ])->values();
@endphp
<script>
(function() {
function initOrderShow() {
    document.querySelectorAll('.item-store-form').forEach(form => {
        const select = form.querySelector('.item-store-select');
        let previousValue = select ? select.value : '';

        if (select) {
            select.addEventListener('change', function() {
                form.dispatchEvent(new Event('submit', { cancelable: true }));
            });
        }

        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            const itemId = form.getAttribute('data-item-id');
            const submitBtn = form.querySelector('button[type="submit"]');
            const storeId = select ? select.value : '';
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            }

            try {
                const response = await fetch(form.getAttribute('action'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ store_id: storeId || null })
                });

                const data = await response.json();
                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Impossible de mettre à jour le dépôt.');
                }

                previousValue = storeId;

                // Keep desktop and mobile selects for the same item synchronized
                document.querySelectorAll(`.item-store-form[data-item-id="${itemId}"] .item-store-select`).forEach(sel => {
                    sel.value = storeId;
                });

                const metaEl = document.getElementById(`item-store-meta-${itemId}`);
                if (metaEl) {
                    if (data.item && data.item.store_name) {
                        const locBadge = data.item.location_code
                            ? `<span class="badge bg-light text-secondary border" style="font-size: 0.68rem;"><i class="fas fa-map-pin text-danger me-1"></i>${data.item.location_code}</span>`
                            : '';
                        const bg = data.item.store_badge_bg || '#eff6ff';
                        const txt = data.item.store_badge_text || '#1d4ed8';
                        const bdr = data.item.store_badge_border || 'rgba(29, 78, 216, 0.32)';
                        metaEl.innerHTML = `<span class="badge store-badge-themed" style="font-size: 0.68rem; background-color: ${bg}; color: ${txt}; border-color: ${bdr};"><i class="fas fa-warehouse me-1"></i>${data.item.store_name}</span>${locBadge}`;
                    } else {
                        metaEl.innerHTML = `<span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size: 0.68rem;"><i class="fas fa-exclamation-circle me-1"></i>Dépôt à attribuer</span>`;
                    }
                }

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: data.message,
                        showConfirmButton: false,
                        timer: 2600,
                        timerProgressBar: true,
                    });
                }
            } catch (err) {
                if (select) {
                    select.value = previousValue;
                }
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Stock insuffisant / Erreur',
                        text: err.message,
                        confirmButtonColor: '#dc2626',
                    });
                } else {
                    alert(err.message);
                }
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-check"></i>';
                }
            }
        });
    });

    // Live zero-refresh filter for Order History timeline
    const historyFilterBtns = document.querySelectorAll('#orderHistoryFilters .order-history-filter-pill');
    const historyItems = document.querySelectorAll('#orderHistoryTimeline .order-history-item');
    const historyVisibleCount = document.getElementById('orderHistoryVisibleCount');
    const historyEmptyCat = document.getElementById('orderHistoryEmptyCat');

    historyFilterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const cat = this.dataset.historyCat || 'all';
            historyFilterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            let visible = 0;
            historyItems.forEach(item => {
                const match = cat === 'all' || item.dataset.historyCat === cat;
                item.classList.toggle('d-none', !match);
                if (match) visible++;
            });

            if (historyVisibleCount) historyVisibleCount.textContent = visible;
            if (historyEmptyCat) historyEmptyCat.classList.toggle('d-none', visible > 0);
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initOrderShow);
} else {
    initOrderShow();
}

window.copyShowOrderNumber = function(orderNum, btn) {
    if (!orderNum || !btn) return;
    const origHtml = btn.innerHTML;
    const ok = () => {
        btn.innerHTML = '<i class="fas fa-check text-success"></i>';
        setTimeout(() => { btn.innerHTML = origHtml; }, 1400);
    };
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(String(orderNum)).then(ok).catch(() => {});
    } else {
        const tmp = document.createElement('textarea');
        tmp.value = String(orderNum);
        tmp.style.position = 'fixed';
        tmp.style.left = '-9999px';
        document.body.appendChild(tmp);
        tmp.select();
        try { document.execCommand('copy'); ok(); } catch (e) {}
        document.body.removeChild(tmp);
    }
};

window.quickUpdateShowStatus = async function(orderId, value) {
    const pill = document.getElementById(`show-status-pill-${orderId}`);
    if (pill) {
        if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
            bootstrap.Dropdown.getInstance(pill)?.hide();
        }
        pill.classList.remove('show');
        pill.closest('.dropdown')?.querySelector('.dropdown-menu')?.classList.remove('show');
    }

    let cancellationReasonPayload = undefined;
    let enTraitementReasonPayload = undefined;
    let retourReasonPayload = undefined;
    let deliveredQuantitiesPayload = undefined;
    if (value === 'cancelled') {
        const existingReason = pill?.dataset.cancellationReason || '';
        const presets = @json(\App\Models\Order::CANCELLATION_REASONS);
        if (typeof Swal !== 'undefined') {
            const chipsHtml = presets.map(r => {
                const safe = String(r).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                return `<button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1 fw-semibold swal-show-cancel-preset" data-reason="${safe}" style="font-size:0.74rem;">${safe}</button>`;
            }).join('');
            const promptRes = await Swal.fire({
                title: "Raison d'annulation (obligatoire)",
                html: `
                    <div class="text-muted small mb-2.5">Indiquez pourquoi cette commande est annulée :</div>
                    <div class="d-flex flex-wrap justify-content-center gap-1.5 mb-3">${chipsHtml}</div>
                    <textarea id="swal-show-cancel-reason" class="form-control text-start" rows="3" maxlength="1000" placeholder="Saisissez la raison d'annulation..."></textarea>
                `,
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-times-circle me-1"></i> Confirmer l\'annulation',
                cancelButtonText: 'Retour',
                confirmButtonColor: '#dc2626',
                focusConfirm: false,
                didOpen: () => {
                    const inp = document.getElementById('swal-show-cancel-reason');
                    if (inp) {
                        inp.value = existingReason;
                        inp.focus();
                    }
                    document.querySelectorAll('.swal-show-cancel-preset').forEach(btn => {
                        btn.addEventListener('click', () => {
                            if (inp) {
                                inp.value = btn.dataset.reason || '';
                                inp.focus();
                            }
                        });
                    });
                },
                preConfirm: () => {
                    const inp = document.getElementById('swal-show-cancel-reason');
                    const val = String(inp ? inp.value : '').trim();
                    if (!val) {
                        Swal.showValidationMessage("Veuillez indiquer la raison d'annulation.");
                        return false;
                    }
                    return val;
                }
            });
            if (!promptRes.isConfirmed) return;
            cancellationReasonPayload = promptRes.value;
        } else {
            while (true) {
                const raw = window.prompt("Raison d'annulation (obligatoire) :", existingReason);
                if (raw === null) return;
                const clean = String(raw).trim();
                if (clean !== '') {
                    cancellationReasonPayload = clean;
                    break;
                }
                alert("La raison d'annulation est obligatoire.");
            }
        }
    } else if (value === 'en_traitement') {
        const existingReason = pill?.dataset.enTraitementReason || '';
        const presets = @json(\App\Models\Order::EN_TRAITEMENT_REASONS);
        if (typeof Swal !== 'undefined') {
            const chipsHtml = presets.map(r => {
                const safe = String(r).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                return `<button type="button" class="btn btn-sm btn-outline-warning text-dark border-warning rounded-pill px-2.5 py-1 fw-semibold swal-show-traitement-preset" data-reason="${safe}" style="font-size:0.74rem;">${safe}</button>`;
            }).join('');
            const promptRes = await Swal.fire({
                title: "Raison de mise en traitement (obligatoire)",
                html: `
                    <div class="text-muted small mb-2.5">Indiquez pourquoi cette commande passe en traitement :</div>
                    <div class="d-flex flex-wrap justify-content-center gap-1.5 mb-3">${chipsHtml}</div>
                    <textarea id="swal-show-traitement-reason" class="form-control text-start" rows="3" maxlength="1000" placeholder="Saisissez la raison de mise en traitement..."></textarea>
                `,
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-spinner me-1"></i> Confirmer la mise en traitement',
                cancelButtonText: 'Retour',
                confirmButtonColor: '#d97706',
                focusConfirm: false,
                didOpen: () => {
                    const inp = document.getElementById('swal-show-traitement-reason');
                    if (inp) {
                        inp.value = existingReason;
                        inp.focus();
                    }
                    document.querySelectorAll('.swal-show-traitement-preset').forEach(btn => {
                        btn.addEventListener('click', () => {
                            if (inp) {
                                inp.value = btn.dataset.reason || '';
                                inp.focus();
                            }
                        });
                    });
                },
                preConfirm: () => {
                    const inp = document.getElementById('swal-show-traitement-reason');
                    const val = String(inp ? inp.value : '').trim();
                    if (!val) {
                        Swal.showValidationMessage("Veuillez indiquer la raison de mise en traitement.");
                        return false;
                    }
                    return val;
                }
            });
            if (!promptRes.isConfirmed) return;
            enTraitementReasonPayload = promptRes.value;
        } else {
            while (true) {
                const raw = window.prompt("Raison de mise en traitement (obligatoire) :", existingReason);
                if (raw === null) return;
                const clean = String(raw).trim();
                if (clean !== '') {
                    enTraitementReasonPayload = clean;
                    break;
                }
                alert("La raison de mise en traitement est obligatoire.");
            }
        }
    } else if (value === 'livraison_incomplete') {
        let orderItems = [];
        try {
            orderItems = JSON.parse(pill?.dataset.items || '[]');
        } catch (e) {
            orderItems = [];
        }
        if (!Array.isArray(orderItems) || orderItems.length === 0) {
            alert('Cette commande ne contient aucun produit.');
            return;
        }
        const esc = (s) => String(s || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        const fallbackImg = @json(asset('images/camera/cat_cameras.jpg'));
        const rowsHtml = orderItems.map(it => {
            const qty = Math.max(1, parseInt(it.quantity, 10) || 1);
            const deliv = Math.min(qty, Math.max(0, parseInt(it.delivered_quantity, 10) || 0));
            const isChecked = deliv > 0;
            const imgUrl = esc(it.image || fallbackImg);
            return `
                <div class="d-flex align-items-center justify-content-between partial-show-deliv-row"
                     data-item-id="${it.id}"
                     data-max-qty="${qty}"
                     style="gap:12px; padding:12px 14px; border-radius:12px; border:1px solid ${isChecked ? '#6ee7b7' : '#e2e8f0'} !important; background:${isChecked ? '#ecfdf5' : '#ffffff'}; transition: background-color 0.15s ease, border-color 0.15s ease;">
                    <label class="d-flex align-items-center mb-0 text-start flex-grow-1" style="gap:12px; cursor:pointer; min-width:0;">
                        <input type="checkbox" class="form-check-input m-0 flex-shrink-0 js-show-partial-check" ${isChecked ? 'checked' : ''} style="width:18px; height:18px; cursor:pointer; accent-color:#059669;">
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
                        <input type="number" class="form-control form-control-sm text-center fw-bold js-show-partial-qty" min="0" max="${qty}" value="${isChecked ? deliv : 0}" style="width:54px; height:34px; border-radius:9px; border-color:${isChecked ? '#6ee7b7' : '#cbd5e1'}; background:#ffffff;" ${isChecked ? '' : 'disabled'}>
                        <span class="text-muted fw-semibold" style="font-size:0.76rem; min-width:24px;">/ ${qty}</span>
                    </div>
                </div>
            `;
        }).join('');

        const partialRes = await Swal.fire({
            title: '<div class="d-flex align-items-center justify-content-center fs-5 fw-bold text-dark" style="gap:10px;"><span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:36px; height:36px; background:#ecfdf5; color:#059669; border:1px solid #a7f3d0;"><i class="fas fa-boxes-packing" style="font-size:0.9rem;"></i></span><span>Produits livrés</span></div>',
            width: '620px',
            padding: '1.5rem 1.5rem 1.35rem',
            html: `
                <div class="text-muted" style="font-size:0.83rem; margin-bottom:14px;">Sélectionnez les produits déjà livrés et ajustez la quantité si besoin :</div>
                <div class="d-flex flex-column text-start" style="gap:10px; max-height:340px; overflow-y:auto; padding-right:2px;">${rowsHtml}</div>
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
                    const inp = row.querySelector('.js-show-partial-qty');
                    if (inp) inp.style.borderColor = checked ? '#6ee7b7' : '#cbd5e1';
                };
                document.querySelectorAll('.partial-show-deliv-row').forEach(row => {
                    const maxQ = parseInt(row.dataset.maxQty, 10) || 1;
                    const chk = row.querySelector('.js-show-partial-check');
                    const inp = row.querySelector('.js-show-partial-qty');
                    if (chk && inp) {
                        chk.addEventListener('change', () => {
                            if (chk.checked) {
                                inp.disabled = false;
                                if ((parseInt(inp.value, 10) || 0) <= 0) inp.value = maxQ;
                            } else {
                                inp.value = 0;
                                inp.disabled = true;
                            }
                            styleRow(row, chk.checked);
                        });
                        inp.addEventListener('input', () => {
                            let v = parseInt(inp.value, 10);
                            if (isNaN(v) || v < 0) v = 0;
                            if (v > maxQ) v = maxQ;
                            inp.value = v;
                            chk.checked = v > 0;
                            inp.disabled = v === 0;
                            styleRow(row, chk.checked);
                        });
                    }
                });
            },
            preConfirm: () => {
                const map = {};
                let hasAny = false;
                document.querySelectorAll('.partial-show-deliv-row').forEach(row => {
                    const id = row.dataset.itemId;
                    const maxQ = parseInt(row.dataset.maxQty, 10) || 1;
                    const chk = row.querySelector('.js-show-partial-check');
                    const inp = row.querySelector('.js-show-partial-qty');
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
        if (!partialRes.isConfirmed) return;
        deliveredQuantitiesPayload = partialRes.value;
    } else if (value === 'retour') {
        const existingReason = pill?.dataset.retourReason || '';
        const presets = @json(\App\Models\Order::RETOUR_REASONS);
        if (typeof Swal !== 'undefined') {
            const chipsHtml = presets.map(r => {
                const safe = String(r).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                return `<button type="button" class="btn btn-sm rounded-pill px-2.5 py-1 fw-semibold swal-show-retour-preset" data-reason="${safe}" style="font-size:0.74rem; color:#c2410c; border:1px solid #fb923c; background:#fff7ed;">${safe}</button>`;
            }).join('');
            const promptRes = await Swal.fire({
                title: "Raison du retour (obligatoire)",
                html: `
                    <div class="text-muted small mb-2.5">Indiquez pourquoi cette commande passe en statut Retour :</div>
                    <div class="d-flex flex-wrap justify-content-center gap-1.5 mb-3">${chipsHtml}</div>
                    <textarea id="swal-show-retour-reason" class="form-control text-start" rows="3" maxlength="1000" placeholder="Saisissez la raison du retour..."></textarea>
                `,
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-rotate-left me-1"></i> Confirmer le retour',
                cancelButtonText: 'Retour',
                confirmButtonColor: '#ea580c',
                focusConfirm: false,
                didOpen: () => {
                    const inp = document.getElementById('swal-show-retour-reason');
                    if (inp) {
                        inp.value = existingReason;
                        inp.focus();
                    }
                    document.querySelectorAll('.swal-show-retour-preset').forEach(btn => {
                        btn.addEventListener('click', () => {
                            if (inp) {
                                inp.value = btn.dataset.reason || '';
                                inp.focus();
                            }
                        });
                    });
                },
                preConfirm: () => {
                    const inp = document.getElementById('swal-show-retour-reason');
                    const val = String(inp ? inp.value : '').trim();
                    if (!val) {
                        Swal.showValidationMessage("Veuillez indiquer la raison du retour.");
                        return false;
                    }
                    return val;
                }
            });
            if (!promptRes.isConfirmed) return;
            retourReasonPayload = promptRes.value;
        } else {
            while (true) {
                const raw = window.prompt("Raison du retour (obligatoire) :", existingReason);
                if (raw === null) return;
                const clean = String(raw).trim();
                if (clean !== '') {
                    retourReasonPayload = clean;
                    break;
                }
                alert("La raison du retour est obligatoire.");
            }
        }
    }

    if (pill) {
        pill.style.opacity = '0.6';
        pill.style.pointerEvents = 'none';
    }

    const bodyPayload = { status: value };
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

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    try {
        const res = await fetch(`/orders/${orderId}/quick-status`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify(bodyPayload),
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'Impossible de modifier le statut.');
        }

        if (typeof Swal !== 'undefined') {
            await Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: data.message || 'Statut mis à jour',
                showConfirmButton: false,
                timer: 900,
            });
        }
        window.location.reload();
    } catch (err) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', title: 'Erreur', text: err.message, confirmButtonColor: '#dc2626' });
        } else {
            alert(err.message);
        }
        if (pill) {
            pill.style.opacity = '1';
            pill.style.pointerEvents = '';
        }
    }
};

window.quickUpdateShowPaymentStatus = async function(orderId, value) {
    const pill = document.getElementById(`show-pay-pill-${orderId}`);
    if (pill) {
        if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
            bootstrap.Dropdown.getInstance(pill)?.hide();
        }
        pill.classList.remove('show');
        pill.closest('.dropdown')?.querySelector('.dropdown-menu')?.classList.remove('show');
    }

    const bodyPayload = { payment_status: value };
    if (value === 'partial') {
        const total = Math.max(0, Math.round((parseFloat(pill?.dataset.total ?? '0') || 0) * 100) / 100);
        const existingPaid = Math.min(total, Math.max(0, Math.round((parseFloat(pill?.dataset.paidAmount ?? '0') || 0) * 100) / 100));
        const defaultPaid = existingPaid > 0 && existingPaid < total ? existingPaid : Math.round((total * 0.5) * 100) / 100;
        const curDue = pill?.dataset.dueDate || '';

        if (typeof Swal !== 'undefined') {
            const pctButtons = [25, 50, 75].map(pct => {
                const amt = Math.round((total * (pct / 100)) * 100) / 100;
                return `<button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1 fw-semibold swal-show-partial-pct" data-amount="${amt}" style="font-size:0.75rem;">${pct}% (${amt.toFixed(2)} DH)</button>`;
            }).join('');

            const promptRes = await Swal.fire({
                title: 'Avance',
                html: `
                    <div class="text-muted small mb-2">Total commande : <strong class="text-dark">${total.toFixed(2)} DH</strong></div>
                    <div class="mb-2 text-start">
                        <label class="form-label small fw-semibold mb-1">Montant payé (DH)</label>
                        <div class="input-group">
                            <input type="number" id="swal-show-partial-paid" class="form-control fw-bold" step="0.01" min="0" max="${total}" value="${defaultPaid.toFixed(2)}">
                            <span class="input-group-text fw-bold bg-light">DH</span>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-center gap-1.5 mb-2.5">${pctButtons}</div>
                    <div class="small fw-semibold mb-3 text-danger" id="swal-show-partial-rem">
                        Reste à payer : ${Math.max(0, total - defaultPaid).toFixed(2)} DH
                    </div>
                    <div class="text-start">
                        <label class="form-label small fw-semibold mb-1">Date d'échéance (optionnel)</label>
                        <input type="date" id="swal-show-partial-due" class="form-control form-control-sm" value="${curDue}">
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-check me-1"></i> Enregistrer',
                cancelButtonText: 'Annuler',
                confirmButtonColor: '#2563eb',
                focusConfirm: false,
                didOpen: () => {
                    const inp = document.getElementById('swal-show-partial-paid');
                    const remEl = document.getElementById('swal-show-partial-rem');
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
                    document.querySelectorAll('.swal-show-partial-pct').forEach(btn => {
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
                    const inp = document.getElementById('swal-show-partial-paid');
                    const dueInp = document.getElementById('swal-show-partial-due');
                    const val = parseFloat(String(inp ? inp.value : '').replace(',', '.'));
                    if (Number.isNaN(val) || val < 0 || val > total) {
                        Swal.showValidationMessage(`Veuillez saisir un montant entre 0 et ${total.toFixed(2)} DH.`);
                        return false;
                    }
                    if (total > 0 && val >= total) {
                        Swal.showValidationMessage("Pour un paiement total, choisissez plutôt « Payé ».");
                        return false;
                    }
                    return { paid_amount: Math.round(val * 100) / 100, payment_due_date: dueInp ? dueInp.value : '' };
                }
            });
            if (!promptRes.isConfirmed) return;
            bodyPayload.paid_amount = promptRes.value.paid_amount;
            bodyPayload.payment_due_date = promptRes.value.payment_due_date || null;
        } else {
            const raw = window.prompt(`Montant déjà payé en DH (Total : ${total.toFixed(2)} DH) :`, String(defaultPaid));
            if (raw === null) return;
            const parsed = parseFloat(String(raw).replace(',', '.'));
            if (Number.isNaN(parsed) || parsed < 0 || parsed > total) return;
            bodyPayload.paid_amount = Math.round(parsed * 100) / 100;
        }
    }

    if (pill) {
        pill.style.opacity = '0.6';
        pill.style.pointerEvents = 'none';
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    try {
        const res = await fetch(`/orders/${orderId}/quick-status`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify(bodyPayload),
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'Impossible de modifier le statut de paiement.');
        }

        if (typeof Swal !== 'undefined') {
            await Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: data.message || 'Statut de paiement mis à jour',
                showConfirmButton: false,
                timer: 900,
            });
        }
        window.location.reload();
    } catch (err) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', title: 'Erreur', text: err.message, confirmButtonColor: '#dc2626' });
        } else {
            alert(err.message);
        }
        if (pill) {
            pill.style.opacity = '1';
            pill.style.pointerEvents = '';
        }
    }
};

window.promptShowTtcInvoiceType = async function(defaultCompany = '', defaultIce = '') {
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
                    <label class="d-flex align-items-start gap-2 p-3 rounded-3 border bg-light" style="cursor: pointer;" for="swalShowTtcClient">
                        <input type="radio" name="swalShowTtcInvType" id="swalShowTtcClient" value="client" class="form-check-input mt-1" checked>
                        <div>
                            <div class="fw-bold text-dark small"><i class="fas fa-user-tie text-danger me-1"></i>Client (À envoyer au client)</div>
                            <div class="text-muted" style="font-size: 0.74rem;">La commande reste mise en avant jusqu'à l'envoi de la facture au client.</div>
                        </div>
                    </label>
                    <label class="d-flex align-items-start gap-2 p-3 rounded-3 border bg-light" style="cursor: pointer;" for="swalShowTtcWina">
                        <input type="radio" name="swalShowTtcInvType" id="swalShowTtcWina" value="wina" class="form-check-input mt-1">
                        <div>
                            <div class="fw-bold text-dark small"><i class="fas fa-building text-primary me-1"></i>Wina (Usage interne uniquement)</div>
                            <div class="text-muted" style="font-size: 0.74rem;">Facture interne Wina, sans envoi requis au client.</div>
                        </div>
                    </label>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Société (optionnel)</label>
                        <input type="text" id="swalShowTtcCompany" class="form-control form-control-sm" value="${String(defaultCompany || '').replace(/"/g, '&quot;')}" placeholder="Nom société">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">ICE (optionnel)</label>
                        <input type="text" id="swalShowTtcIce" class="form-control form-control-sm font-monospace" value="${String(defaultIce || '').replace(/"/g, '&quot;')}" placeholder="N° ICE">
                    </div>
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-check me-1"></i> Passer en TTC',
        cancelButtonText: 'Annuler',
        preConfirm: () => {
            const type = document.querySelector('input[name="swalShowTtcInvType"]:checked')?.value || 'client';
            const company = document.getElementById('swalShowTtcCompany')?.value?.trim() || '';
            const ice = document.getElementById('swalShowTtcIce')?.value?.trim() || '';
            return { invoice_request_type: type, customer_company: company, ice: ice };
        }
    });
    return res.isConfirmed ? res.value : null;
};

window.quickUpdateShowTaxMode = async function(orderId, value) {
    const pill = document.getElementById(`show-tax-pill-${orderId}`);
    if (pill) {
        if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
            bootstrap.Dropdown.getInstance(pill)?.hide();
        }
        pill.classList.remove('show');
        pill.closest('.dropdown')?.querySelector('.dropdown-menu')?.classList.remove('show');
    }

    let payload = { tax_mode: value };
    if (value === 'ttc' && pill && pill.classList.contains('tax-mode-ht')) {
        const chosenTtc = await promptShowTtcInvoiceType(@json($order->customer_company ?? ''), @json($order->ice ?? ''));
        if (chosenTtc === null) {
            return;
        }
        payload.invoice_request_type = chosenTtc.invoice_request_type;
        if (chosenTtc.customer_company) payload.customer_company = chosenTtc.customer_company;
        if (chosenTtc.ice) payload.ice = chosenTtc.ice;
    }

    if (pill) {
        pill.style.opacity = '0.6';
        pill.style.pointerEvents = 'none';
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    try {
        const res = await fetch(`/orders/${orderId}/quick-status`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (!res.ok || !data.success || !data.order) {
            throw new Error(data.message || 'Impossible de modifier le régime.');
        }

        const tm = (data.order.tax_mode || 'ht').toLowerCase() === 'ttc' ? 'ttc' : 'ht';
        const tmLabel = tm === 'ht' ? 'HT' : 'TTC';
        const tmCheckClass = tm === 'ht' ? 'text-warning' : 'text-primary';

        if (pill) {
            pill.className = `tax-mode-pill tax-mode-${tm} dropdown-toggle`;
            const lbl = document.getElementById(`show-tax-label-${orderId}`);
            if (lbl) lbl.textContent = tmLabel;
            const menu = pill.closest('.dropdown')?.querySelector('.dropdown-menu');
            if (menu) {
                menu.querySelectorAll('.dropdown-item').forEach(item => {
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

        const summaryPill = document.getElementById('show-summary-tax-pill');
        if (summaryPill) {
            summaryPill.className = `tax-mode-pill tax-mode-${tm}`;
            summaryPill.textContent = tmLabel;
        }
        const totalLbl = document.getElementById('show-total-tax-label');
        if (totalLbl) totalLbl.textContent = tmLabel;
        const kpiTaxLbl = document.getElementById('show-kpi-tax-label');
        if (kpiTaxLbl) kpiTaxLbl.textContent = tmLabel;
        const mobileTaxLbl = document.getElementById('show-mobile-tax-label');
        if (mobileTaxLbl) mobileTaxLbl.textContent = tmLabel;

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: data.message || `Régime mis à jour : ${tmLabel}`,
                showConfirmButton: false,
                timer: 2000,
                timerProgressBar: true,
            });
        }
    } catch (err) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', title: 'Erreur', text: err.message, confirmButtonColor: '#dc2626' });
        } else {
            alert(err.message);
        }
    } finally {
        if (pill) {
            pill.style.opacity = '1';
            pill.style.pointerEvents = '';
        }
    }
};

window.quickUpdateShowDeliveryType = async function(orderId, value) {
    const pill = document.getElementById(`show-delivery-pill-${orderId}`);
    if (pill) {
        if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
            bootstrap.Dropdown.getInstance(pill)?.hide();
        }
        pill.classList.remove('show');
        pill.closest('.dropdown')?.querySelector('.dropdown-menu')?.classList.remove('show');
    }

    let shippingCostPayload = 0;
    if (value !== 'store') {
        const labels = { our_team: 'Livreur', ozon: 'Ozon', autre: 'Autre', store: 'Store' };
        const typeLabel = labels[value] || value;
        const curShip = parseFloat(pill?.dataset.shippingCost ?? '0') || 0;
        const sugShip = parseFloat(pill?.dataset.suggestedShipping ?? '40') || 40;
        const cityName = pill?.dataset.shippingCity || '';
        const defaultPrice = curShip > 0 ? curShip : (sugShip > 0 ? sugShip : 40);
        const presets = Array.from(new Set([0, 20, 30, 40, sugShip].filter(v => !Number.isNaN(v) && v >= 0))).sort((a, b) => a - b);

        if (typeof Swal !== 'undefined') {
            const presetHtml = presets.map(p =>
                `<button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5 py-1 fw-semibold swal-ship-preset" data-price="${p}" style="font-size:0.78rem;">${p} DH</button>`
            ).join('');
            const cityHint = cityName ? `<div class="text-muted small mb-2"><i class="fas fa-map-marker-alt text-danger me-1"></i>Ville : <strong>${cityName}</strong></div>` : '';
            const resPrompt = await Swal.fire({
                title: `Frais de livraison — ${typeLabel}`,
                html: `
                    ${cityHint}
                    <div class="input-group input-group-lg mb-2.5">
                        <input type="number" id="swal-show-shipping-input" class="form-control fw-bold text-center" step="0.01" min="0" value="${defaultPrice}" placeholder="0.00">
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
                    const inp = document.getElementById('swal-show-shipping-input');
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
                    const inp = document.getElementById('swal-show-shipping-input');
                    const val = parseFloat(String(inp ? inp.value : '').replace(',', '.'));
                    if (Number.isNaN(val) || val < 0) {
                        Swal.showValidationMessage('Veuillez saisir un prix de livraison valide (≥ 0 DH).');
                        return false;
                    }
                    return Math.round(val * 100) / 100;
                }
            });
            if (!resPrompt.isConfirmed) return;
            shippingCostPayload = resPrompt.value;
        } else {
            const raw = window.prompt(`Prix de livraison (${typeLabel}) en DH :`, String(defaultPrice));
            if (raw === null) return;
            const parsed = parseFloat(String(raw).replace(',', '.'));
            if (Number.isNaN(parsed) || parsed < 0) return;
            shippingCostPayload = Math.round(parsed * 100) / 100;
        }
    }

    if (pill) {
        pill.style.opacity = '0.6';
        pill.style.pointerEvents = 'none';
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    try {
        const res = await fetch(`/orders/${orderId}/quick-status`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ delivery_type: value, shipping_cost: shippingCostPayload }),
        });
        const data = await res.json();
        if (!res.ok || !data.success || !data.order) {
            throw new Error(data.message || 'Impossible de modifier le type de livraison.');
        }

        const metaMap = {
            store: { label: 'Store', icon: 'fa-store', checkClass: 'text-danger', color: '#dc2626' },
            our_team: { label: 'Livreur', icon: 'fa-people-carry-box', checkClass: 'text-primary', color: '#1d4ed8' },
            ozon: { label: 'Ozon', icon: 'fa-box-open', checkClass: 'text-warning', color: '#b45309' },
            autre: { label: 'Autre', icon: 'fa-truck-arrow-right', checkClass: 'text-purple', color: '#6d28d9' },
        };
        const dt = metaMap[data.order.delivery_type] ? data.order.delivery_type : 'ozon';
        const info = metaMap[dt];
        const finalLabel = data.order.delivery_type_label || info.label;

        if (pill) {
            pill.className = `delivery-type-pill delivery-type-${dt} dropdown-toggle`;
            if (data.order.shipping_cost !== undefined) {
                pill.dataset.shippingCost = String(data.order.shipping_cost);
            }
            const iconEl = document.getElementById(`show-delivery-icon-${orderId}`);
            if (iconEl) iconEl.className = `fas ${info.icon}`;
            const lbl = document.getElementById(`show-delivery-label-${orderId}`);
            if (lbl) lbl.textContent = finalLabel;
            const menu = pill.closest('.dropdown')?.querySelector('.dropdown-menu');
            if (menu) {
                menu.querySelectorAll('.dropdown-item').forEach(item => {
                    const isSel = item.dataset.deliveryType === dt;
                    item.classList.toggle('active', isSel);
                    const chk = item.querySelector('.fa-check');
                    if (chk) chk.remove();
                    if (isSel) {
                        item.insertAdjacentHTML('beforeend', ` <i class="fas fa-check ${info.checkClass} small"></i>`);
                    }
                });
            }
        }

        const tileVal = document.getElementById('show-delivery-tile-val');
        if (tileVal) tileVal.style.color = info.color;
        const tileIcon = document.getElementById('show-delivery-tile-icon');
        if (tileIcon) tileIcon.className = `fas ${info.icon}`;
        const tileLbl = document.getElementById('show-delivery-tile-label');
        if (tileLbl) tileLbl.textContent = finalLabel;

        // Live-update shipping cost, order totals & remaining amounts
        if (data.order.total_formatted) {
            ['show-mobile-hero-total', 'show-kpi-total', 'show-summary-total'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.textContent = data.order.total_formatted;
            });
        }
        if (data.order.shipping_cost_formatted) {
            const sumShip = document.getElementById('show-summary-shipping');
            if (sumShip) sumShip.textContent = data.order.shipping_cost_formatted;
        }
        if (data.order.shipping_cost_formatted_fem) {
            const kpiShip = document.getElementById('show-kpi-shipping');
            if (kpiShip) kpiShip.textContent = data.order.shipping_cost_formatted_fem;
        }
        if (data.order.remaining_amount_formatted) {
            ['show-kpi-remaining', 'show-summary-remaining', 'show-payment-remaining'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.textContent = data.order.remaining_amount_formatted;
            });
        }
        if (typeof ORDER_REPLACE_CTX !== 'undefined' && data.order.total !== undefined) {
            ORDER_REPLACE_CTX.orderTotal = Number(data.order.total);
        }

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: data.message || `Type de livraison : ${finalLabel}`,
                showConfirmButton: false,
                timer: 2000,
                timerProgressBar: true,
            });
        }
    } catch (err) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', title: 'Erreur', text: err.message, confirmButtonColor: '#dc2626' });
        } else {
            alert(err.message);
        }
    } finally {
        if (pill) {
            pill.style.opacity = '1';
            pill.style.pointerEvents = '';
        }
    }
};

const ORDER_REPLACE_CTX = {
    searchUrl: @json(route('orders.products.search')),
    addUrl: @json(route('orders.items.add', $order)),
    orderTotal: @json((float) $order->total),
    stockDeducted: @json((bool) $order->stock_deducted),
    fallbackImg: @json(asset('images/camera/cat_cameras.jpg')),
    currencySymbol: @json(setting('currency_symbol', 'DH')),
    currencyPosition: @json(setting('currency_position', 'after')),
    currencyDecimals: @json((int) setting('currency_decimals', 2)),
    decimalSep: @json(setting('decimal_separator', '.')),
    thousandsSep: @json(setting('thousands_separator', ' ')),
    stores: @json($replaceStoresPayload),
};

const replaceState = {
    mode: 'replace',
    replaceUrl: '',
    oldStoreId: null,
    oldSubtotal: 0,
    oldQty: 1,
    products: [],
    selectedProduct: null,
    searchTimer: null,
};

function fmtOrderMoney(val) {
    const num = Number(val || 0);
    const dec = Number.isInteger(ORDER_REPLACE_CTX.currencyDecimals) ? ORDER_REPLACE_CTX.currencyDecimals : 2;
    const fixed = num.toFixed(dec);
    const parts = fixed.split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ORDER_REPLACE_CTX.thousandsSep);
    const numStr = parts.length > 1 ? parts.join(ORDER_REPLACE_CTX.decimalSep) : parts[0];
    return ORDER_REPLACE_CTX.currencyPosition === 'before'
        ? ORDER_REPLACE_CTX.currencySymbol + numStr
        : numStr + ' ' + ORDER_REPLACE_CTX.currencySymbol;
}

function escapeReplaceHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[s]));
}

window.openAddOrderItemModal = function() {
    const modalEl = document.getElementById('replaceOrderItemModal');
    if (!modalEl) return;

    replaceState.mode = 'add';
    replaceState.replaceUrl = ORDER_REPLACE_CTX.addUrl;
    replaceState.oldStoreId = null;
    replaceState.oldSubtotal = 0;
    replaceState.oldQty = 1;
    replaceState.selectedProduct = null;

    const titleEl = document.getElementById('replaceOrderItemModalLabel');
    if (titleEl) titleEl.textContent = 'Ajouter un produit à la commande';
    document.getElementById('replaceOldItemCard')?.classList.add('d-none');

    const searchInput = document.getElementById('replaceProductSearch');
    if (searchInput) searchInput.value = '';
    document.getElementById('replaceSelectedConfig')?.classList.add('d-none');
    const confirmBtn = document.getElementById('confirmReplaceItemBtn');
    if (confirmBtn) {
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '<i class="fas fa-plus me-1.5"></i> Ajouter à la commande';
    }

    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    fetchReplacementProducts('');
};

window.openReplaceItemModal = function(btn) {
    const modalEl = document.getElementById('replaceOrderItemModal');
    if (!modalEl) return;

    replaceState.mode = 'replace';
    replaceState.replaceUrl = btn.getAttribute('data-replace-url') || '';
    replaceState.oldStoreId = btn.getAttribute('data-store-id') ? parseInt(btn.getAttribute('data-store-id'), 10) : null;
    replaceState.oldSubtotal = parseFloat(btn.getAttribute('data-subtotal')) || 0;
    replaceState.oldQty = Math.max(1, parseInt(btn.getAttribute('data-quantity'), 10) || 1);
    replaceState.selectedProduct = null;

    const titleEl = document.getElementById('replaceOrderItemModalLabel');
    if (titleEl) titleEl.textContent = 'Remplacer le produit';
    document.getElementById('replaceOldItemCard')?.classList.remove('d-none');

    const oldName = btn.getAttribute('data-product-name') || 'Produit';
    const oldVariant = btn.getAttribute('data-variant-name') || '';
    const oldSku = btn.getAttribute('data-product-sku') || 'N/A';
    const oldStoreName = btn.getAttribute('data-store-name') || 'Non assigné';
    const oldPrice = parseFloat(btn.getAttribute('data-price')) || 0;
    const oldImg = btn.getAttribute('data-product-image') || ORDER_REPLACE_CTX.fallbackImg;

    document.getElementById('replaceOldImg').src = oldImg;
    document.getElementById('replaceOldName').textContent = oldVariant ? `${oldName} (${oldVariant})` : oldName;
    document.getElementById('replaceOldSku').textContent = `SKU: ${oldSku}`;
    document.getElementById('replaceOldStore').textContent = `Dépôt : ${oldStoreName}`;
    document.getElementById('replaceOldPriceQty').textContent = `${fmtOrderMoney(oldPrice)} × ${replaceState.oldQty} = ${fmtOrderMoney(replaceState.oldSubtotal)}`;

    const searchInput = document.getElementById('replaceProductSearch');
    if (searchInput) searchInput.value = '';
    document.getElementById('replaceSelectedConfig')?.classList.add('d-none');
    const confirmBtn = document.getElementById('confirmReplaceItemBtn');
    if (confirmBtn) {
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '<i class="fas fa-check me-1.5"></i> Confirmer le remplacement';
    }

    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    fetchReplacementProducts('');
};

window.openQuickEditItemPriceQty = async function(btn) {
    const updateUrl = btn.getAttribute('data-update-url');
    const name = btn.getAttribute('data-product-name') || 'Article';
    const imgUrl = btn.getAttribute('data-image') || ORDER_REPLACE_CTX.fallbackImg;
    const curPrice = parseFloat(btn.getAttribute('data-price') || '0') || 0;
    const costPrice = parseFloat(btn.getAttribute('data-cost-price') || '0') || 0;
    const curQty = Math.max(1, parseInt(btn.getAttribute('data-quantity') || '1', 10) || 1);
    if (!updateUrl) return;

    let newPrice = curPrice;
    let newQty = curQty;

    if (typeof Swal !== 'undefined') {
        const sym = escapeReplaceHtml(ORDER_REPLACE_CTX.currencySymbol);
        const res = await Swal.fire({
            title: '',
            width: 480,
            padding: '1.5rem',
            customClass: {
                popup: 'rounded-4 border-0 shadow-lg',
                htmlContainer: 'm-0 p-0',
                actions: 'd-flex gap-3 w-100 mt-4 px-0',
                confirmButton: 'btn btn-danger rounded-pill px-4 py-2 fw-bold flex-fill m-0',
                cancelButton: 'btn btn-light border rounded-pill px-4 py-2 fw-semibold text-secondary flex-fill m-0'
            },
            buttonsStyling: false,
            html: `
                <div class="text-start">
                    <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                        <img src="${escapeReplaceHtml(imgUrl)}" alt="" style="width: 48px; height: 48px; object-fit: contain; border-radius: 10px; background: #fff; border: 1px solid #e2e8f0; padding: 3px; flex-shrink: 0;" onerror="this.onerror=null;this.src='${escapeReplaceHtml(ORDER_REPLACE_CTX.fallbackImg)}';">
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-bold text-dark" style="font-size: 1.05rem; line-height: 1.25;">Modifier Prix &amp; Quantité</div>
                            <div class="text-muted text-truncate mt-1" style="font-size: 0.8rem;" title="${escapeReplaceHtml(name)}">${escapeReplaceHtml(name)}</div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-7">
                            <label class="form-label small fw-semibold text-dark mb-2">Prix unitaire</label>
                            <div class="input-group">
                                <input type="number" id="swal-edit-item-price" class="form-control fw-bold tabular-nums" style="height: 44px; border-top-left-radius: 10px; border-bottom-left-radius: 10px;" step="0.01" min="0" value="${curPrice.toFixed(2)}">
                                <span class="input-group-text bg-light text-muted fw-semibold small" style="border-top-right-radius: 10px; border-bottom-right-radius: 10px;">${sym}</span>
                            </div>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold text-dark mb-2">Quantité</label>
                            <div class="input-group">
                                <button type="button" class="btn btn-light border px-2" style="height: 44px; border-top-left-radius: 10px; border-bottom-left-radius: 10px;" onclick="const q=document.getElementById('swal-edit-item-qty'); if(q){q.value=Math.max(1,(parseInt(q.value,10)||1)-1); q.dispatchEvent(new Event('input'));}">
                                    <i class="fas fa-minus" style="font-size: 0.7rem;"></i>
                                </button>
                                <input type="number" id="swal-edit-item-qty" class="form-control fw-bold tabular-nums text-center px-1" style="height: 44px;" step="1" min="1" max="9999" value="${curQty}">
                                <button type="button" class="btn btn-light border px-2" style="height: 44px; border-top-right-radius: 10px; border-bottom-right-radius: 10px;" onclick="const q=document.getElementById('swal-edit-item-qty'); if(q){q.value=Math.min(9999,(parseInt(q.value,10)||1)+1); q.dispatchEvent(new Event('input'));}">
                                    <i class="fas fa-plus" style="font-size: 0.7rem;"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div id="swal-edit-cost-warning" class="d-none mt-3 px-3 py-2 rounded-3 bg-danger-subtle text-danger border border-danger-subtle fw-semibold d-flex align-items-center gap-2" style="font-size: 0.76rem;">
                        <i class="fas fa-triangle-exclamation flex-shrink-0"></i>
                        <span>Prix inférieur ou égal au coût d'achat (${costPrice.toFixed(2)} ${sym})</span>
                    </div>

                    <div class="mt-3 rounded-3 border d-flex align-items-center justify-content-between gap-3 tabular-nums" style="background: #f8fafc; padding: 14px 16px;">
                        <div>
                            <div class="text-muted text-uppercase fw-bold" style="font-size: 0.65rem; letter-spacing: 0.05em;">Sous-total</div>
                            <div class="fw-bold text-dark mt-1" style="font-size: 1.08rem;" id="swal-edit-line-total">${fmtOrderMoney(curPrice * curQty)}</div>
                        </div>
                        ${costPrice > 0 ? `
                        <div class="text-end">
                            <div class="text-muted" style="font-size: 0.72rem;">Coût : <strong class="text-dark">${costPrice.toFixed(2)} ${sym}</strong></div>
                            <div class="fw-bold mt-1" style="font-size: 0.9rem;" id="swal-edit-line-margin">—</div>
                        </div>` : ''}
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-save me-1"></i> Enregistrer',
            cancelButtonText: 'Annuler',
            focusConfirm: false,
            didOpen: () => {
                const inp = document.getElementById('swal-edit-item-price');
                const qtyInp = document.getElementById('swal-edit-item-qty');
                const warnEl = document.getElementById('swal-edit-cost-warning');
                const totalEl = document.getElementById('swal-edit-line-total');
                const marginEl = document.getElementById('swal-edit-line-margin');
                if (!inp) return;
                const syncModal = () => {
                    const pVal = Math.max(0, parseFloat(String(inp.value || '').replace(',', '.')) || 0);
                    const qVal = Math.max(1, parseInt(String(qtyInp?.value || '1'), 10) || 1);
                    const isLow = costPrice > 0 && pVal <= costPrice;
                    inp.classList.toggle('price-at-or-below-cost', isLow);
                    if (warnEl) warnEl.classList.toggle('d-none', !isLow);
                    if (totalEl) totalEl.textContent = fmtOrderMoney(pVal * qVal);
                    if (marginEl && costPrice > 0) {
                        const profit = (pVal - costPrice) * qVal;
                        marginEl.textContent = (profit >= 0 ? '+' : '') + fmtOrderMoney(profit);
                        marginEl.className = 'fw-bold ' + (profit > 0 ? 'text-success' : 'text-danger');
                    }
                };
                syncModal();
                inp.addEventListener('input', syncModal);
                qtyInp?.addEventListener('input', syncModal);
            },
            preConfirm: () => {
                const pVal = parseFloat(String(document.getElementById('swal-edit-item-price')?.value || '').replace(',', '.'));
                const qVal = parseInt(String(document.getElementById('swal-edit-item-qty')?.value || ''), 10);
                if (Number.isNaN(pVal) || pVal < 0) {
                    Swal.showValidationMessage('Veuillez saisir un prix unitaire valide (≥ 0).');
                    return false;
                }
                if (Number.isNaN(qVal) || qVal < 1) {
                    Swal.showValidationMessage('La quantité doit être au moins de 1.');
                    return false;
                }
                return { price: Math.round(pVal * 100) / 100, quantity: qVal };
            }
        });
        if (!res.isConfirmed || !res.value) return;
        newPrice = res.value.price;
        newQty = res.value.quantity;
    } else {
        const pRaw = window.prompt(`Nouveau prix unitaire pour ${name} :`, curPrice.toFixed(2));
        if (pRaw === null) return;
        const qRaw = window.prompt(`Nouvelle quantité pour ${name} :`, String(curQty));
        if (qRaw === null) return;
        newPrice = parseFloat(pRaw.replace(',', '.'));
        newQty = parseInt(qRaw, 10);
        if (Number.isNaN(newPrice) || newPrice < 0 || Number.isNaN(newQty) || newQty < 1) return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    try {
        const res = await fetch(updateUrl, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ price: newPrice, quantity: newQty }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'Impossible de mettre à jour cet article.');
        }
        if (typeof Swal !== 'undefined') {
            await Swal.fire({ icon: 'success', title: 'Mis à jour', text: data.message, timer: 1200, showConfirmButton: false });
        }
        window.location.reload();
    } catch (err) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', title: 'Erreur', text: err.message, confirmButtonColor: '#dc2626' });
        } else {
            alert(err.message);
        }
    }
};

window.deleteOrderItemPrompt = async function(btn) {
    const deleteUrl = btn.getAttribute('data-delete-url');
    const name = btn.getAttribute('data-product-name') || 'cet article';
    if (!deleteUrl) return;

    if (typeof Swal !== 'undefined') {
        const res = await Swal.fire({
            icon: 'warning',
            title: 'Supprimer cet article ?',
            html: `Voulez-vous retirer <strong>${escapeReplaceHtml(name)}</strong> de cette commande ?`,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-trash-alt me-1"></i> Supprimer',
            cancelButtonText: 'Annuler',
            confirmButtonColor: '#dc2626',
        });
        if (!res.isConfirmed) return;
    } else if (!window.confirm(`Retirer ${name} de la commande ?`)) {
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    try {
        const res = await fetch(deleteUrl, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'Impossible de supprimer cet article.');
        }
        if (typeof Swal !== 'undefined') {
            await Swal.fire({ icon: 'success', title: 'Article retiré', text: data.message, timer: 1200, showConfirmButton: false });
        }
        window.location.reload();
    } catch (err) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', title: 'Erreur', text: err.message, confirmButtonColor: '#dc2626' });
        } else {
            alert(err.message);
        }
    }
};

window.clearReplacementSelection = function() {
    replaceState.selectedProduct = null;
    document.getElementById('replaceSelectedConfig')?.classList.add('d-none');
    const confirmBtn = document.getElementById('confirmReplaceItemBtn');
    if (confirmBtn) confirmBtn.disabled = true;
    document.getElementById('replaceProductSearch')?.focus();
};

async function fetchReplacementProducts(query) {
    const box = document.getElementById('replaceProductResults');
    if (!box) return;
    box.innerHTML = '<div class="text-center text-muted small py-3"><i class="fas fa-spinner fa-spin me-1"></i>Recherche...</div>';

    try {
        const res = await fetch(`${ORDER_REPLACE_CTX.searchUrl}?q=${encodeURIComponent(query || '')}`, {
            headers: { 'Accept': 'application/json' },
        });
        const data = await res.json();
        replaceState.products = Array.isArray(data.products) ? data.products : [];
        renderReplacementResults(replaceState.products);
    } catch (e) {
        box.innerHTML = '<div class="text-center text-danger small py-3">Erreur lors du chargement des produits.</div>';
    }
}

function renderReplacementResults(products) {
    const box = document.getElementById('replaceProductResults');
    if (!box) return;

    if (!products.length) {
        box.innerHTML = '<div class="text-center text-muted small py-3">Aucun produit actif trouvé.</div>';
        return;
    }

    box.innerHTML = products.map((p, idx) => {
        const storeBadges = Array.isArray(p.store_stocks) && p.store_stocks.length
            ? p.store_stocks.map(s => {
                if (s.quantity > 0) {
                    const bg = escapeReplaceHtml(s.badge_bg_color || '#eff6ff');
                    const txt = escapeReplaceHtml(s.badge_text_color || '#1d4ed8');
                    const bdr = escapeReplaceHtml(s.badge_border_color || 'rgba(29, 78, 216, 0.32)');
                    return `<span class="badge border" style="font-size:0.65rem;background-color:${bg};color:${txt};border-color:${bdr} !important;">${escapeReplaceHtml(s.store_name)}: ${s.quantity}</span>`;
                }
                return `<span class="badge bg-light text-muted border" style="font-size:0.65rem;">${escapeReplaceHtml(s.store_name)}: ${s.quantity}</span>`;
            }).join(' ')
            : `<span class="badge bg-light text-secondary border" style="font-size:0.65rem;">Stock global : ${p.stock}</span>`;
        const isOut = p.track_inventory && !p.force_in_stock && p.stock <= 0;
        return `
            <button type="button"
                    class="w-100 text-start border-0 border-bottom bg-white p-3 d-flex align-items-center justify-content-between gap-3 replace-product-option"
                    style="cursor:pointer; transition: background 0.12s;"
                    onmouseover="this.style.background='#f8fafc'"
                    onmouseout="this.style.background='#ffffff'"
                    onclick="selectReplacementProductByIndex(${idx})">
                <div class="d-flex align-items-start gap-3 min-w-0 flex-grow-1">
                    <img src="${escapeReplaceHtml(p.image || ORDER_REPLACE_CTX.fallbackImg)}" alt="" style="width:48px;height:48px;object-fit:contain;border-radius:10px;background:#fff;border:1px solid #e2e8f0;padding:3px;flex-shrink:0;" onerror="this.onerror=null;this.src='${escapeReplaceHtml(ORDER_REPLACE_CTX.fallbackImg)}';">
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-bold text-dark small lh-sm" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">${escapeReplaceHtml(p.name)}${p.has_variants ? ' <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle ms-1" style="font-size:0.62rem;">Variantes</span>' : ''}</div>
                        <div class="text-muted mt-1" style="font-size:0.72rem;">SKU: <span class="font-monospace">${escapeReplaceHtml(p.sku)}</span> &bull; Stock : <strong class="${isOut ? 'text-danger' : 'text-success'}">${p.force_in_stock ? 'En stock (forcé)' : p.stock}</strong></div>
                        <div class="mt-2 d-flex flex-wrap gap-1">${storeBadges}</div>
                    </div>
                </div>
                <div class="text-end flex-shrink-0 d-flex flex-column align-items-end gap-1">
                    <div class="fw-bold text-danger tabular-nums" style="font-size:0.88rem;">${fmtOrderMoney(p.price)}</div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1 fw-semibold" style="font-size:0.68rem;">Choisir</span>
                </div>
            </button>
        `;
    }).join('');
}

window.selectReplacementProductByIndex = function(idx) {
    const product = replaceState.products[idx];
    if (!product) return;
    replaceState.selectedProduct = product;

    document.getElementById('replaceSelectedConfig')?.classList.remove('d-none');
    document.getElementById('replaceNewImg').src = product.image || ORDER_REPLACE_CTX.fallbackImg;
    document.getElementById('replaceNewName').textContent = product.name;
    document.getElementById('replaceNewMeta').textContent = `SKU: ${product.sku} • Stock total : ${product.force_in_stock ? 'Forcé en stock' : product.stock}`;

    const variantWrap = document.getElementById('replaceVariantWrap');
    const variantSelect = document.getElementById('replaceVariantSelect');
    const priceInput = document.getElementById('replacePriceInput');
    const qtyInput = document.getElementById('replaceQuantityInput');

    if (qtyInput) {
        qtyInput.value = replaceState.oldQty;
    }

    if (product.has_variants && Array.isArray(product.variants) && product.variants.length > 0 && variantWrap && variantSelect) {
        variantWrap.classList.remove('d-none');
        variantSelect.innerHTML = product.variants.map(v => {
            return `<option value="${v.id}" data-price="${v.price}" data-stock="${v.stock}">${escapeReplaceHtml(v.name)} — ${fmtOrderMoney(v.price)} (Stock: ${v.stock})</option>`;
        }).join('');
        const firstInStock = product.variants.find(v => v.stock > 0) || product.variants[0];
        if (firstInStock) {
            variantSelect.value = String(firstInStock.id);
            if (priceInput) priceInput.value = Number(firstInStock.price).toFixed(2);
        }
    } else if (variantWrap && variantSelect) {
        variantWrap.classList.add('d-none');
        variantSelect.innerHTML = '';
        if (priceInput) priceInput.value = Number(product.price).toFixed(2);
    }

    populateReplaceStoreOptions(product);
    updateReplaceLivePreview();

    const confirmBtn = document.getElementById('confirmReplaceItemBtn');
    if (confirmBtn) confirmBtn.disabled = false;

    if (window.innerWidth < 768) {
        document.getElementById('replaceSelectedConfig')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
};

function populateReplaceStoreOptions(product) {
    const storeSelect = document.getElementById('replaceStoreSelect');
    if (!storeSelect) return;

    const qty = Math.max(1, parseInt(document.getElementById('replaceQuantityInput')?.value, 10) || 1);
    const storeStockMap = new Map();
    (product.store_stocks || []).forEach(ss => {
        storeStockMap.set(Number(ss.store_id), ss);
    });
    const hasAllocations = storeStockMap.size > 0;

    let optionsHtml = '<option value="">— Non assigné (Stock global) —</option>';
    let bestStoreId = '';
    let bestQty = -1;

    ORDER_REPLACE_CTX.stores.forEach(st => {
        const ss = storeStockMap.get(Number(st.id));
        const stQty = ss ? Number(ss.quantity) : 0;
        const loc = ss && ss.location_code ? ` [${ss.location_code}]` : '';
        const label = hasAllocations ? `${st.name} (${st.code}) — Stock: ${stQty}${loc}` : `${st.name} (${st.code})`;
        optionsHtml += `<option value="${st.id}" data-stock="${stQty}">${escapeReplaceHtml(label)}</option>`;

        if (hasAllocations && stQty > bestQty) {
            bestQty = stQty;
            bestStoreId = String(st.id);
        }
    });

    storeSelect.innerHTML = optionsHtml;

    if (replaceState.oldStoreId) {
        const oldSs = storeStockMap.get(Number(replaceState.oldStoreId));
        if (!hasAllocations || (oldSs && Number(oldSs.quantity) >= qty)) {
            storeSelect.value = String(replaceState.oldStoreId);
            return;
        }
    }

    if (bestStoreId && bestQty > 0) {
        storeSelect.value = bestStoreId;
    } else {
        const defaultStore = ORDER_REPLACE_CTX.stores.find(s => s.is_default);
        if (defaultStore && !hasAllocations) {
            storeSelect.value = String(defaultStore.id);
        } else {
            storeSelect.value = bestStoreId || '';
        }
    }
}

function updateReplaceLivePreview() {
    const product = replaceState.selectedProduct;
    if (!product) return;

    const qty = Math.max(1, parseInt(document.getElementById('replaceQuantityInput')?.value, 10) || 1);
    const replacePriceInp = document.getElementById('replacePriceInput');
    const price = Math.max(0, parseFloat(replacePriceInp?.value) || 0);
    const variantSelForCost = document.getElementById('replaceVariantSelect');
    const selectedVarId = variantSelForCost && !document.getElementById('replaceVariantWrap')?.classList.contains('d-none')
        ? parseInt(variantSelForCost.value || '0', 10)
        : 0;
    const matchedVar = selectedVarId && Array.isArray(product.variants)
        ? product.variants.find(v => Number(v.id) === selectedVarId)
        : null;
    const activeCost = matchedVar && matchedVar.cost_price != null
        ? Number(matchedVar.cost_price)
        : (product.cost_price != null ? Number(product.cost_price) : 0);
    if (replacePriceInp) {
        replacePriceInp.classList.toggle('price-at-or-below-cost', activeCost > 0 && price <= activeCost);
    }
    const newLineSubtotal = price * qty;
    const estOrderTotal = Math.max(0, ORDER_REPLACE_CTX.orderTotal - replaceState.oldSubtotal + newLineSubtotal);

    const oldEl = document.getElementById('replacePreviewLineOld');
    const newEl = document.getElementById('replacePreviewLineNew');
    const totalEl = document.getElementById('replacePreviewOrderTotal');
    if (oldEl) oldEl.textContent = fmtOrderMoney(replaceState.oldSubtotal);
    if (newEl) newEl.textContent = fmtOrderMoney(newLineSubtotal);
    if (totalEl) totalEl.textContent = fmtOrderMoney(estOrderTotal);

    const hintEl = document.getElementById('replaceStockHint');
    if (!hintEl) return;

    if (product.force_in_stock || !product.track_inventory) {
        hintEl.className = 'small mt-1 text-success fw-semibold';
        hintEl.innerHTML = '<i class="fas fa-check-circle me-1"></i>Produit disponible (sans blocage de stock).';
        return;
    }

    const variantSel = document.getElementById('replaceVariantSelect');
    const selectedVarOpt = variantSel && !document.getElementById('replaceVariantWrap')?.classList.contains('d-none')
        ? variantSel.options[variantSel.selectedIndex]
        : null;
    const varOrGlobalStock = selectedVarOpt ? parseInt(selectedVarOpt.dataset.stock || '0', 10) : Number(product.stock || 0);

    const storeSel = document.getElementById('replaceStoreSelect');
    const storeId = storeSel ? storeSel.value : '';
    const hasAllocations = Array.isArray(product.store_stocks) && product.store_stocks.length > 0;
    const storeOpt = storeSel && storeSel.selectedIndex >= 0 ? storeSel.options[storeSel.selectedIndex] : null;
    const storeStock = storeOpt && storeOpt.dataset.stock !== undefined ? parseInt(storeOpt.dataset.stock, 10) : null;

    if (varOrGlobalStock < qty) {
        hintEl.className = 'small mt-1 text-danger fw-semibold';
        hintEl.innerHTML = `<i class="fas fa-exclamation-triangle me-1"></i>Stock global insuffisant (${varOrGlobalStock} dispo, ${qty} requis).`;
    } else if (storeId && hasAllocations && storeStock !== null && storeStock < qty) {
        hintEl.className = 'small mt-1 text-danger fw-semibold';
        hintEl.innerHTML = `<i class="fas fa-exclamation-triangle me-1"></i>Stock insuffisant dans ce dépôt (${storeStock} dispo, ${qty} requis).`;
    } else {
        const availDisplay = (storeId && hasAllocations && storeStock !== null) ? storeStock : varOrGlobalStock;
        hintEl.className = 'small mt-1 text-success fw-semibold';
        hintEl.innerHTML = `<i class="fas fa-check-circle me-1"></i>Disponible : ${availDisplay} unité(s).`;
    }
}

window.submitReplaceOrderItem = async function() {
    if (!replaceState.selectedProduct || !replaceState.replaceUrl) return;

    const btn = document.getElementById('confirmReplaceItemBtn');
    const variantWrap = document.getElementById('replaceVariantWrap');
    const variantSel = document.getElementById('replaceVariantSelect');
    const storeSel = document.getElementById('replaceStoreSelect');
    const qtyInput = document.getElementById('replaceQuantityInput');
    const priceInput = document.getElementById('replacePriceInput');

    const payload = {
        product_id: replaceState.selectedProduct.id,
        variant_id: (variantWrap && !variantWrap.classList.contains('d-none') && variantSel?.value)
            ? parseInt(variantSel.value, 10)
            : null,
        store_id: storeSel?.value ? parseInt(storeSel.value, 10) : null,
        quantity: Math.max(1, parseInt(qtyInput?.value, 10) || 1),
        price: priceInput?.value !== '' ? parseFloat(priceInput.value) : replaceState.selectedProduct.price,
    };

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1.5"></i>Mise à jour...';
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    try {
        const res = await fetch(replaceState.replaceUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify(payload),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success) {
            let errMsg = data.message || 'Impossible de remplacer cet article.';
            if (data.errors && typeof data.errors === 'object') {
                const firstErr = Object.values(data.errors).flat()[0];
                if (firstErr) errMsg = firstErr;
            }
            throw new Error(errMsg);
        }

        const modalEl = document.getElementById('replaceOrderItemModal');
        if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            bootstrap.Modal.getInstance(modalEl)?.hide();
        }

        if (typeof Swal !== 'undefined') {
            await Swal.fire({
                icon: 'success',
                title: replaceState.mode === 'add' ? 'Produit ajouté' : 'Produit remplacé',
                text: data.message,
                timer: 1400,
                showConfirmButton: false,
            });
        }
        window.location.reload();
    } catch (err) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', title: 'Stock insuffisant / Erreur', text: err.message, confirmButtonColor: '#dc2626' });
        } else {
            alert(err.message);
        }
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = replaceState.mode === 'add'
                ? '<i class="fas fa-plus me-1.5"></i> Ajouter à la commande'
                : '<i class="fas fa-check me-1.5"></i> Confirmer le remplacement';
        }
    }
};

document.getElementById('replaceProductSearch')?.addEventListener('input', function() {
    clearTimeout(replaceState.searchTimer);
    const q = this.value.trim();
    replaceState.searchTimer = setTimeout(() => fetchReplacementProducts(q), 250);
});

document.getElementById('replaceVariantSelect')?.addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    const priceInput = document.getElementById('replacePriceInput');
    if (opt && opt.dataset.price !== undefined && priceInput) {
        priceInput.value = Number(opt.dataset.price).toFixed(2);
    }
    updateReplaceLivePreview();
});

document.getElementById('replaceStoreSelect')?.addEventListener('change', updateReplaceLivePreview);
document.getElementById('replaceQuantityInput')?.addEventListener('input', updateReplaceLivePreview);
document.getElementById('replacePriceInput')?.addEventListener('input', updateReplaceLivePreview);
})();

let ozonCitiesCache = null;

function renderOzonCitiesDropdown(filterText = '') {
    const select = document.getElementById('ozonCityId');
    if (!select || !Array.isArray(ozonCitiesCache)) return;
    const needle = filterText.trim().toLowerCase();
    const orderCity = @json(mb_strtolower(trim((string) $order->shipping_city)));
    const prevVal = select.value;

    const filtered = needle
        ? ozonCitiesCache.filter(c => c.name.toLowerCase().includes(needle))
        : ozonCitiesCache;

    const norm = (s) => String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim().toLowerCase();
    const orderCityNorm = norm(orderCity);

    select.innerHTML = '<option value="">-- Choisir une ville OzonExpress --</option>';
    let exactId = '';
    let startsId = '';
    let containsId = '';

    filtered.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c.id;
        opt.textContent = c.name;
        if (!prevVal && orderCityNorm) {
            const cand = norm(c.name);
            if (!exactId && cand === orderCityNorm) {
                exactId = c.id;
            } else if (!startsId && (cand.startsWith(orderCityNorm) || orderCityNorm.startsWith(cand))) {
                startsId = c.id;
            } else if (!containsId && (cand.includes(orderCityNorm) || orderCityNorm.includes(cand))) {
                containsId = c.id;
            }
        }
        select.appendChild(opt);
    });

    const matchedId = (!filterText.trim() && @json(app(\App\Services\OzonExpressService::class)->matchCity($order->shipping_city, $order->shipping_address)['id'] ?? ''))
        || exactId || startsId || containsId;

    if (prevVal && filtered.some(c => c.id === prevVal)) {
        select.value = prevVal;
    } else if (matchedId) {
        select.value = matchedId;
    }
}

window.openCreateOzonParcelModal = async function() {
    const modalEl = document.getElementById('createOzonParcelModal');
    if (!modalEl) return;
    const errBox = document.getElementById('ozonParcelErrorBox');
    if (errBox) { errBox.classList.add('d-none'); errBox.textContent = ''; }

    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();

    if (!ozonCitiesCache) {
        try {
            const res = await fetch(@json(route('ozonexpress.cities')), { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            if (json.success && Array.isArray(json.cities)) {
                ozonCitiesCache = json.cities;
                renderOzonCitiesDropdown();
            }
        } catch (e) {
            const select = document.getElementById('ozonCityId');
            if (select) select.innerHTML = '<option value="">Impossible de charger les villes</option>';
        }
    } else {
        renderOzonCitiesDropdown(document.getElementById('ozonCityFilter')?.value || '');
    }
};

document.getElementById('ozonCityFilter')?.addEventListener('input', function() {
    renderOzonCitiesDropdown(this.value);
});

window.submitCreateOzonParcel = async function(e) {
    e.preventDefault();
    const btn = document.getElementById('ozonParcelSubmitBtn');
    const errBox = document.getElementById('ozonParcelErrorBox');
    const citySelect = document.getElementById('ozonCityId');
    const selectedCityName = citySelect?.options[citySelect.selectedIndex]?.text || '';

    if (errBox) { errBox.classList.add('d-none'); errBox.textContent = ''; }
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Création en cours...';
    }

    try {
        const res = await fetch(@json(route('orders.ozon.create-parcel', $order)), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({
                receiver: document.getElementById('ozonReceiver')?.value || '',
                phone: document.getElementById('ozonPhone')?.value || '',
                city_id: citySelect?.value || '',
                city_name: selectedCityName,
                address: document.getElementById('ozonAddress')?.value || '',
                price: document.getElementById('ozonPrice')?.value || 0,
                stock: document.getElementById('ozonStock')?.value || '0',
                open: document.getElementById('ozonOpen')?.value || '1',
                fragile: document.getElementById('ozonFragile')?.checked ? 1 : 0,
                replace: document.getElementById('ozonReplace')?.checked ? 1 : 0,
                nature: document.getElementById('ozonNature')?.value || '',
                note: document.getElementById('ozonNote')?.value || '',
                tracking_number: document.getElementById('ozonCustomTracking')?.value || '',
            })
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'Impossible de créer le colis OzonExpress.');
        }

        if (typeof Swal !== 'undefined') {
            await Swal.fire({
                icon: 'success',
                title: 'Colis OzonExpress créé',
                text: data.message,
                confirmButtonColor: '#059669'
            });
        }
        window.location.reload();
    } catch (err) {
        if (errBox) {
            errBox.textContent = err.message;
            errBox.classList.remove('d-none');
        } else {
            alert(err.message);
        }
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-paper-plane me-1"></i>Envoyer à OzonExpress';
        }
    }
};

window.syncOrderOzonTracking = async function(orderId, btnEl) {
    const origHtml = btnEl ? btnEl.innerHTML : '';
    if (btnEl) {
        btnEl.disabled = true;
        btnEl.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Sync...';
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
            throw new Error(data.message || 'Erreur lors de la synchronisation OzonExpress.');
        }
        if (typeof Swal !== 'undefined') {
            await Swal.fire({
                icon: 'success',
                title: 'Statut OzonExpress synchronisé',
                text: data.message + (data.data?.internal_status_changed ? ` (Statut commande -> ${data.data.internal_status})` : ''),
                confirmButtonColor: '#059669'
            });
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

@if(request('ozon') === 'create' && !$order->ozon_tracking_number && $canEditOrderShow)
document.addEventListener('DOMContentLoaded', () => {
    window.openCreateOzonParcelModal();
});
@endif
</script>
@endpush
@endsection
