@extends('layouts.app')

@section('title', 'Corbeille Commandes')

@push('styles')
<style>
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
    .trash-mobile-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
</style>
@endpush

@section('content')
<div class="orders-index-page">
    <!-- En-tête Exécutif aligné sur Toutes les Commandes -->
    <div class="orders-hero-card is-all">
        <div class="orders-hero-main">
            <div class="d-flex align-items-center gap-2.5 min-w-0">
                <div class="orders-hero-icon" style="background: rgba(220, 38, 38, 0.1); color: #dc2626;">
                    <i class="fas fa-trash-restore"></i>
                </div>
                <div class="min-w-0">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h1 class="orders-hero-title text-truncate mb-0">Corbeille des Commandes</h1>
                        <span class="badge bg-dark text-white rounded-pill" style="font-size: 0.68rem;">
                            <i class="fas fa-shield-alt me-1"></i>Admin uniquement
                        </span>
                    </div>
                    <p class="text-muted small mb-0 d-none d-md-block">
                        Commandes supprimées conservées en sécurité — consultez, restaurez ou supprimez définitivement
                    </p>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-auto">
                @if(request('search') || (request('channel') && request('channel') !== 'all'))
                    <a href="{{ route('orders.trash') }}" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1.5 d-none d-md-inline-flex align-items-center gap-1.5 fw-semibold">
                        <i class="fas fa-rotate-left"></i> <span>Toutes ({{ number_format($trashedCount, 0, ',', ' ') }})</span>
                    </a>
                @endif
                <a href="{{ route('orders.all') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-2 d-inline-flex align-items-center gap-1.5 fw-semibold text-nowrap" style="font-size: 0.82rem;">
                    <i class="fas fa-arrow-left"></i>
                    <span class="d-none d-sm-inline">Commandes actives</span>
                    <span class="d-sm-none">Retour</span>
                </a>
            </div>
        </div>

        <div class="orders-hero-subbar">
            <div class="orders-channel-tabs" role="navigation" aria-label="Navigation Commandes">
                <a href="{{ route('orders.all') }}" class="orders-channel-tab">
                    <i class="fas fa-layer-group"></i>
                    <span>Toutes</span>
                </a>
                <a href="{{ route('orders.index') }}" class="orders-channel-tab">
                    <i class="fas fa-globe"></i>
                    <span>Site Web</span>
                </a>
                <a href="{{ route('orders.pos') }}" class="orders-channel-tab">
                    <i class="fas fa-cash-register"></i>
                    <span>Commandes POS</span>
                </a>
                <a href="{{ route('orders.staff-stats') }}" class="orders-channel-tab">
                    <i class="fas fa-user-check text-success"></i>
                    <span>Stats Équipe</span>
                </a>
                <a href="{{ route('orders.trash') }}" class="orders-channel-tab active">
                    <i class="fas fa-trash-restore text-danger"></i>
                    <span>Corbeille</span>
                </a>
            </div>

            <div class="orders-hero-metrics tabular-nums">
                <span class="orders-metric-chip">
                    <i class="fas fa-trash-alt text-danger"></i>
                    <strong class="orders-strong text-dark">{{ number_format($trashedCount, 0, ',', ' ') }}</strong>
                    <span>supprimée{{ $trashedCount > 1 ? 's' : '' }}</span>
                </span>
                <span class="orders-metric-chip is-revenue">
                    <i class="fas fa-coins"></i>
                    <strong class="orders-strong">{{ number_format((float) $trashedValue, 2, ',', ' ') }} DH</strong>
                    <span class="d-none d-sm-inline">valeur</span>
                </span>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-3" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm mb-3" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Barre de Recherche & Filtres rapides alignée sur Orders -->
    <div class="brand-card p-3 mb-3">
        <form method="GET" action="{{ route('orders.trash') }}" id="trashFilterForm">
            <div class="orders-toolbar-top d-flex align-items-center gap-2 flex-nowrap flex-md-wrap">
                <div class="brand-search-wrapper position-relative flex-grow-1 min-w-0" style="min-width: 140px;">
                    <i class="fas fa-search"></i>
                    <input type="text"
                           name="search"
                           id="trashSearchInput"
                           class="form-control {{ request('search') ? 'pe-5' : '' }}"
                           placeholder="Client, téléphone, email, N° commande..."
                           value="{{ request('search') }}">
                    @if(request('search'))
                        <a href="{{ request()->fullUrlWithQuery(['search' => null]) }}" class="orders-search-clear" title="Effacer la recherche">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </div>

                @if(request('channel') && request('channel') !== 'all')
                    <input type="hidden" name="channel" value="{{ request('channel') }}">
                @endif

                <button type="submit" class="btn btn-brand-dark btn-sm px-3 py-2 flex-shrink-0">
                    <i class="fas fa-search me-1"></i><span class="d-none d-sm-inline">Rechercher</span>
                </button>

                <div class="ms-md-auto d-none d-md-flex align-items-center gap-2">
                    <span class="badge bg-light text-secondary border px-2.5 py-2">
                        {{ $orders->total() }} résultat{{ $orders->total() > 1 ? 's' : '' }}
                    </span>
                    @if(request('search') || (request('channel') && request('channel') !== 'all'))
                        <a href="{{ route('orders.trash') }}" class="btn btn-sm btn-light border text-danger fw-semibold" title="Réinitialiser tous les filtres">
                            <i class="fas fa-times me-1"></i>Réinitialiser
                        </a>
                    @endif
                </div>
            </div>

            @php $activeChannel = request('channel', 'all'); @endphp
            <div class="orders-quick-chips mt-2.5" aria-label="Filtres par canal">
                <a href="{{ request()->fullUrlWithQuery(['channel' => 'all', 'page' => null]) }}"
                   class="orders-quick-chip {{ $activeChannel === 'all' ? 'active' : '' }}">
                    <i class="fas fa-layer-group"></i><span>Tous les canaux</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['channel' => 'website', 'page' => null]) }}"
                   class="orders-quick-chip {{ $activeChannel === 'website' ? 'active' : '' }}">
                    <i class="fas fa-globe text-primary"></i><span>Site Web</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['channel' => 'pos', 'page' => null]) }}"
                   class="orders-quick-chip {{ $activeChannel === 'pos' ? 'active' : '' }}">
                    <i class="fas fa-cash-register text-danger"></i><span>Caisse POS</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['channel' => 'devis', 'page' => null]) }}"
                   class="orders-quick-chip {{ $activeChannel === 'devis' ? 'active' : '' }}">
                    <i class="fas fa-file-signature text-warning"></i><span>Demandes de Devis</span>
                </a>
            </div>
        </form>
    </div>

    @if($orders->isEmpty())
        <div class="brand-card p-5 text-center">
            <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                <i class="fas fa-trash-alt text-muted fs-3"></i>
            </div>
            <h5 class="fw-bold mb-1">La corbeille est vide</h5>
            <p class="text-muted small mb-0">Aucune commande supprimée ne correspond à vos critères.</p>
        </div>
    @else
        <!-- Desktop Table (brand-table-card orders-table-card) -->
        <div class="brand-table-card orders-table-card d-none d-md-block">
            <div class="table-responsive">
                <table class="brand-table align-middle" style="width: 100%; min-width: 980px;">
                    <thead>
                        <tr>
                            <th>Commande</th>
                            <th>Canal</th>
                            <th>Client</th>
                            <th>Articles</th>
                            <th>Total</th>
                            <th>Statut d'origine</th>
                            <th>Supprimée par</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orders as $order)
                            @php
                                $totalQty = $order->items->sum('quantity');
                                $channelLabel = $order->is_devis ? 'Devis' : ($order->created_by ? 'POS' : 'Site Web');
                                $channelClass = $order->is_devis
                                    ? 'bg-warning-subtle text-warning-emphasis border-warning-subtle'
                                    : ($order->created_by ? 'bg-danger-subtle text-danger-emphasis border-danger-subtle' : 'bg-primary-subtle text-primary-emphasis border-primary-subtle');
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('orders.show', $order->id) }}" class="fw-bold text-dark text-decoration-none font-monospace">
                                        #{{ $order->order_number }}
                                    </a>
                                    <div class="text-muted" style="font-size: 0.76rem;">
                                        Créée le {{ $order->created_at?->format('d/m/Y H:i') }}
                                    </div>
                                </td>
                                <td>
                                    <span class="badge border {{ $channelClass }} rounded-pill">{{ $channelLabel }}</span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $order->customer_name ?: 'Client anonyme' }}</div>
                                    @if($order->customer_phone)
                                        <div class="text-muted" style="font-size: 0.78rem;">{{ $order->customer_phone }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($totalQty > 1)
                                        <span class="badge rounded-pill" style="background: linear-gradient(135deg, #fef08a 0%, #facc15 55%, #eab308 100%); color: #5c2d0c; border: 1.5px solid #ca8a04; font-weight: 700;">
                                            <i class="fas fa-box me-1"></i>{{ $totalQty }} articles
                                        </span>
                                    @else
                                        <span class="badge bg-light text-dark border rounded-pill">
                                            {{ $totalQty }} article
                                        </span>
                                    @endif
                                </td>
                                <td class="fw-bold text-dark tabular-nums">
                                    {{ number_format((float) $order->total, 2, ',', ' ') }} DH
                                </td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle rounded-pill">
                                        {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark small">
                                        <i class="fas fa-user-times text-danger me-1"></i>
                                        {{ $order->deletedByUser?->name ?? 'Système' }}
                                    </div>
                                    <div class="text-muted" style="font-size: 0.74rem;">
                                        {{ $order->deleted_at?->format('d/m/Y H:i') }}
                                    </div>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center gap-1.5">
                                        <a href="{{ route('orders.show', $order->id) }}"
                                           class="btn btn-sm btn-light border rounded-pill px-2.5"
                                           title="Voir les détails de la commande">
                                            <i class="fas fa-eye text-primary me-1"></i>Voir
                                        </a>
                                        <form method="POST" action="{{ route('orders.restore', $order->id) }}" class="d-inline js-trash-restore-form" data-order-number="{{ $order->order_number }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-2.5" title="Restaurer la commande">
                                                <i class="fas fa-undo me-1"></i>Restaurer
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('orders.force-delete', $order->id) }}" class="d-inline js-trash-force-delete-form" data-order-number="{{ $order->order_number }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2.5" title="Supprimer définitivement">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($orders->hasPages())
                <div class="p-3 border-top bg-white">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>

        <!-- Mobile Cards -->
        <div class="d-md-none d-flex flex-column gap-2.5">
            @foreach($orders as $order)
                @php
                    $totalQty = $order->items->sum('quantity');
                    $channelLabel = $order->is_devis ? 'Devis' : ($order->created_by ? 'POS' : 'Site Web');
                @endphp
                <div class="trash-mobile-card">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <a href="{{ route('orders.show', $order->id) }}" class="fw-bold text-dark text-decoration-none font-monospace">
                                #{{ $order->order_number }}
                            </a>
                            <div class="text-muted small">{{ $order->customer_name ?: 'Client anonyme' }}</div>
                        </div>
                        <span class="badge bg-light text-dark border rounded-pill">{{ $channelLabel }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center small text-muted mb-2">
                        <span>{{ $totalQty }} {{ $totalQty > 1 ? 'articles' : 'article' }}</span>
                        <span class="fw-bold text-dark fs-6">{{ number_format((float) $order->total, 2, ',', ' ') }} DH</span>
                    </div>
                    <div class="small text-muted mb-3">
                        Supprimée par <strong>{{ $order->deletedByUser?->name ?? 'Système' }}</strong> le {{ $order->deleted_at?->format('d/m/Y H:i') }}
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('orders.show', $order->id) }}" class="btn btn-sm btn-light border rounded-pill px-3">
                            <i class="fas fa-eye text-primary me-1"></i>Voir
                        </a>
                        <form method="POST" action="{{ route('orders.restore', $order->id) }}" class="flex-grow-1 js-trash-restore-form" data-order-number="{{ $order->order_number }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-success w-100 rounded-pill">
                                <i class="fas fa-undo me-1"></i>Restaurer
                            </button>
                        </form>
                        <form method="POST" action="{{ route('orders.force-delete', $order->id) }}" class="js-trash-force-delete-form" data-order-number="{{ $order->order_number }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3" title="Supprimer définitivement">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach

            @if($orders->hasPages())
                <div class="mt-2">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function() {
    document.querySelectorAll('.js-trash-restore-form').forEach(function(form) {
        if (form.dataset.bound === '1') return;
        form.dataset.bound = '1';
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            var orderNum = form.dataset.orderNumber || '';
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Restaurer la commande ?',
                    text: 'La commande #' + orderNum + ' sera remise dans la liste des commandes actives.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#198754',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Oui, restaurer',
                    cancelButtonText: 'Annuler'
                }).then(function(result) {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            } else if (confirm('Restaurer la commande #' + orderNum + ' ?')) {
                form.submit();
            }
        });
    });

    document.querySelectorAll('.js-trash-force-delete-form').forEach(function(form) {
        if (form.dataset.bound === '1') return;
        form.dataset.bound = '1';
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            var orderNum = form.dataset.orderNumber || '';
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Supprimer définitivement ?',
                    text: 'Action irréversible : la commande #' + orderNum + ' sera définitivement effacée de la base de données.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Supprimer définitivement',
                    cancelButtonText: 'Annuler'
                }).then(function(result) {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            } else if (confirm('Supprimer définitivement la commande #' + orderNum + ' ?')) {
                form.submit();
            }
        });
    });
})();
</script>
@endpush
