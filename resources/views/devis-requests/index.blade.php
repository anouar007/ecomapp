@extends('layouts.app')

@section('title', 'Demandes de Devis')

@push('styles')
<style>
.devis-page-hero {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 1.15rem 1.35rem;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    margin-bottom: 1rem;
}
.devis-hero-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: #0f172a;
    color: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    flex-shrink: 0;
}
.devis-kpi-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.75rem;
    margin-bottom: 1rem;
}
@media (min-width: 768px) {
    .devis-kpi-grid {
        grid-template-columns: repeat(5, minmax(0, 1fr));
    }
}
.devis-kpi-card {
    background: #ffffff;
    border: 1.5px solid #e2e8f0;
    border-radius: 14px;
    padding: 0.85rem 1rem;
    text-decoration: none !important;
    color: inherit;
    transition: all 0.16s ease;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.devis-kpi-card:hover {
    border-color: #94a3b8;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
}
.devis-kpi-card.is-active {
    border-color: #0f172a;
    background: #0f172a;
    color: #ffffff !important;
}
.devis-kpi-card.is-active .text-muted,
.devis-kpi-card.is-active .devis-kpi-val,
.devis-kpi-card.is-active .devis-kpi-lbl {
    color: #ffffff !important;
}
.devis-kpi-lbl {
    font-size: 0.74rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: #64748b;
}
.devis-kpi-val {
    font-size: 1.45rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.2;
    margin-top: 0.25rem;
    font-variant-numeric: tabular-nums;
}
.devis-rule-banner {
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-left: 3.5px solid #0f172a;
    border-radius: 12px;
    padding: 0.75rem 1rem;
    font-size: 0.82rem;
    color: #334155;
    margin-bottom: 1rem;
}
.devis-table-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}
.devis-doc-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.28rem 0.65rem;
    border-radius: 9999px;
    font-size: 0.74rem;
    font-weight: 700;
    border: 1px solid transparent;
}
.devis-doc-pill.is-devis {
    background: #f1f5f9;
    color: #0f172a;
    border-color: #cbd5e1;
}
.devis-doc-pill.is-facture {
    background: #ecfdf5;
    color: #047857;
    border-color: #a7f3d0;
}
.devis-stock-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.32rem;
    padding: 0.24rem 0.6rem;
    border-radius: 9999px;
    font-size: 0.72rem;
    font-weight: 600;
}
.devis-stock-pill.is-pending {
    background: #fffbeb;
    color: #b45309;
    border: 1px solid #fde68a;
}
.devis-stock-pill.is-deducted {
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #a7f3d0;
}
.devis-mobile-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 0.95rem;
    margin-bottom: 0.75rem;
}
</style>
@endpush

@section('content')
@php
    $canEditDevis = auth()->check() && (
        auth()->user()->hasAnyRole(['Admin', 'Super Admin'])
        || auth()->user()->canAny(['manage_orders', 'edit_orders', 'manage_invoices'])
    );
    $statusMeta = [
        'pending' => ['label' => 'En attente', 'class' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle'],
        'en_traitement' => ['label' => 'En Traitement', 'class' => 'bg-warning-subtle text-dark border-warning'],
        'en_demande' => ['label' => 'Sur Commande', 'class' => 'bg-primary-subtle text-primary border-primary-subtle'],
        'reserved' => ['label' => 'Réservé', 'class' => 'bg-primary-subtle text-primary border-primary-subtle'],
        'processing' => ['label' => 'En cours', 'class' => 'bg-info-subtle text-info border-info-subtle'],
        'ready' => ['label' => 'Prête', 'class' => 'bg-success-subtle text-success border-success-subtle'],
        'shipped' => ['label' => 'Expédiée', 'class' => 'bg-primary-subtle text-primary border-primary-subtle'],
        'delivered' => ['label' => 'Livrée', 'class' => 'bg-success-subtle text-success border-success-subtle'],
        'retour' => ['label' => 'Retour', 'class' => 'text-dark border-warning-subtle', 'style' => 'background:#fff7ed;color:#c2410c;border-color:#fb923c;'],
        'cancelled' => ['label' => 'Annulée', 'class' => 'bg-danger-subtle text-danger border-danger-subtle'],
    ];
@endphp

<div class="devis-requests-page">
    {{-- Header --}}
    <div class="devis-page-hero d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <div class="devis-hero-icon">
                <i class="fas fa-file-signature"></i>
            </div>
            <div class="min-w-0">
                <h1 class="h5 fw-bold mb-0 text-dark">Demandes de Devis</h1>
                <p class="text-muted small mb-0">
                    Espace dédié aux demandes de Devis du site web — séparées des commandes.
                </p>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if(request()->hasAny(['search', 'status', 'doc_type', 'stock_state', 'date_from', 'date_to']))
                <a href="{{ route('devis-requests.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                    <i class="fas fa-rotate-left me-1"></i> Réinitialiser
                </a>
            @endif
            <a href="{{ route('export.orders', array_merge(request()->all(), ['channel' => 'devis'])) }}" data-no-spa="true" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                <i class="fas fa-file-csv me-1"></i> Exporter CSV
            </a>
        </div>
    </div>

    {{-- Stock Rule Reminder --}}
    <div class="devis-rule-banner d-flex align-items-center gap-2.5">
        <i class="fas fa-boxes-stacked text-dark"></i>
        <div>
            <strong>Règle de stock :</strong> Les produits d'une demande de Devis <strong>ne sont pas prélevés du stock</strong> tant que le document n'est pas passé en <strong>Facture</strong> <u>ET</u> que son statut n'a pas quitté <strong>En attente</strong>.
        </div>
    </div>

    {{-- KPI Filter Cards --}}
    <div class="devis-kpi-grid">
        <a href="{{ route('devis-requests.index') }}" class="devis-kpi-card {{ !request()->filled('status') && !request()->filled('doc_type') && !request()->filled('stock_state') ? 'is-active' : '' }}">
            <span class="devis-kpi-lbl">Total Demandes</span>
            <span class="devis-kpi-val">{{ number_format($stats['total'] ?? 0, 0, ',', ' ') }}</span>
        </a>
        <a href="{{ route('devis-requests.index', ['status' => 'pending']) }}" class="devis-kpi-card {{ request('status') === 'pending' ? 'is-active' : '' }}">
            <span class="devis-kpi-lbl">En attente</span>
            <span class="devis-kpi-val">{{ number_format($stats['pending'] ?? 0, 0, ',', ' ') }}</span>
        </a>
        <a href="{{ route('devis-requests.index', ['doc_type' => 'devis']) }}" class="devis-kpi-card {{ request('doc_type') === 'devis' ? 'is-active' : '' }}">
            <span class="devis-kpi-lbl">En Devis</span>
            <span class="devis-kpi-val">{{ number_format($stats['as_devis'] ?? 0, 0, ',', ' ') }}</span>
        </a>
        <a href="{{ route('devis-requests.index', ['doc_type' => 'facture']) }}" class="devis-kpi-card {{ request('doc_type') === 'facture' ? 'is-active' : '' }}">
            <span class="devis-kpi-lbl">Passés en Facture</span>
            <span class="devis-kpi-val">{{ number_format($stats['as_facture'] ?? 0, 0, ',', ' ') }}</span>
        </a>
        <a href="{{ route('devis-requests.index', ['stock_state' => 'deducted']) }}" class="devis-kpi-card {{ request('stock_state') === 'deducted' ? 'is-active' : '' }}">
            <span class="devis-kpi-lbl">Stock Prélevé</span>
            <span class="devis-kpi-val">{{ number_format($stats['stock_deducted'] ?? 0, 0, ',', ' ') }}</span>
        </a>
    </div>

    {{-- Filter Bar --}}
    <div class="card border-0 shadow-2xs rounded-4 mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('devis-requests.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label small text-muted fw-semibold mb-1">Recherche</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control border-start-0" placeholder="Réf DEV-..., client, société, ICE, téléphone...">
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-muted fw-semibold mb-1">Document</label>
                    <select name="doc_type" class="form-select form-select-sm">
                        <option value="">Tous</option>
                        <option value="devis" {{ request('doc_type') === 'devis' ? 'selected' : '' }}>Devis</option>
                        <option value="facture" {{ request('doc_type') === 'facture' ? 'selected' : '' }}>Facture</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-muted fw-semibold mb-1">Statut</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Tous les statuts</option>
                        @foreach($statusMeta as $stKey => $stInfo)
                            <option value="{{ $stKey }}" {{ request('status') === $stKey ? 'selected' : '' }}>{{ $stInfo['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-muted fw-semibold mb-1">Stock</label>
                    <select name="stock_state" class="form-select form-select-sm">
                        <option value="">Tous</option>
                        <option value="not_deducted" {{ request('stock_state') === 'not_deducted' ? 'selected' : '' }}>Non prélevé</option>
                        <option value="deducted" {{ request('stock_state') === 'deducted' ? 'selected' : '' }}>Prélevé</option>
                    </select>
                </div>
                <div class="col-6 col-md-2 d-grid">
                    <button type="submit" class="btn btn-sm btn-dark fw-semibold">
                        <i class="fas fa-filter me-1"></i> Filtrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Desktop Table --}}
    <div class="devis-table-card d-none d-lg-block">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3 py-2.5 small text-uppercase text-muted">Référence</th>
                        <th class="py-2.5 small text-uppercase text-muted">Client / Société</th>
                        <th class="py-2.5 small text-uppercase text-muted">Articles</th>
                        <th class="py-2.5 small text-uppercase text-muted">Total</th>
                        <th class="py-2.5 small text-uppercase text-muted">Document</th>
                        <th class="py-2.5 small text-uppercase text-muted">Statut</th>
                        <th class="py-2.5 small text-uppercase text-muted">Impact Stock</th>
                        <th class="pe-3 py-2.5 small text-uppercase text-muted text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($devisRequests as $devis)
                        @php
                            $isFactureDoc = $devis->isDevisFacture();
                            $stKey = strtolower((string) ($devis->status ?: 'pending'));
                            $stCfg = $statusMeta[$stKey] ?? ['label' => ucfirst($stKey), 'class' => 'bg-light text-dark border'];
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <a href="{{ route('devis-requests.show', $devis) }}" class="fw-bold text-dark text-decoration-none font-monospace">
                                    #{{ $devis->order_number }}
                                </a>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    {{ $devis->created_at?->format('d/m/Y H:i') }}
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $devis->customer_name }}</div>
                                @if(!empty($devis->customer_company))
                                    <div class="small text-secondary fw-medium">
                                        <i class="fas fa-building me-1 text-muted"></i>{{ $devis->customer_company }}
                                    </div>
                                @endif
                                <div class="small text-muted">
                                    {{ $devis->customer_phone }}
                                    @if(!empty($devis->shipping_city))
                                        &bull; {{ $devis->shipping_city }}
                                    @endif
                                </div>
                                @if(!empty($devis->ice))
                                    <span class="badge bg-light text-dark border font-monospace mt-0.5" style="font-size: 0.66rem;">ICE: {{ $devis->ice }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="small fw-semibold text-dark">
                                    {{ $devis->items->sum('quantity') }} unité{{ $devis->items->sum('quantity') > 1 ? 's' : '' }}
                                    <span class="text-muted fw-normal">({{ $devis->items->count() }} réf.)</span>
                                </div>
                                @if($firstItem = $devis->items->first())
                                    <div class="text-muted text-truncate" style="max-width: 210px; font-size: 0.74rem;">
                                        {{ html_entity_decode((string) $firstItem->product_name, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}
                                        @if($devis->items->count() > 1)
                                            +{{ $devis->items->count() - 1 }}
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="fw-bold text-dark font-monospace">{{ currency($devis->total) }}</span>
                            </td>
                            <td>
                                @if($canEditDevis)
                                    <div class="dropdown">
                                        <button class="devis-doc-pill {{ $isFactureDoc ? 'is-facture' : 'is-devis' }} dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="fas {{ $isFactureDoc ? 'fa-file-invoice' : 'fa-file-signature' }}"></i>
                                            <span>{{ $isFactureDoc ? 'Facture' : 'Devis' }}</span>
                                        </button>
                                        <ul class="dropdown-menu shadow-sm border rounded-3 p-1">
                                            <li>
                                                <button type="button" class="dropdown-item rounded-2 small py-1.5 {{ !$isFactureDoc ? 'active' : '' }}"
                                                        onclick="window.updateDevisWorkflow({{ $devis->id }}, { devis_document_type: 'devis' })">
                                                    <i class="fas fa-file-signature me-1.5"></i> Devis (Proforma)
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item rounded-2 small py-1.5 {{ $isFactureDoc ? 'active' : '' }}"
                                                        onclick="window.updateDevisWorkflow({{ $devis->id }}, { devis_document_type: 'facture' })">
                                                    <i class="fas fa-file-invoice me-1.5"></i> Convertir en Facture
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                @else
                                    <span class="devis-doc-pill {{ $isFactureDoc ? 'is-facture' : 'is-devis' }}">
                                        <i class="fas {{ $isFactureDoc ? 'fa-file-invoice' : 'fa-file-signature' }}"></i>
                                        <span>{{ $isFactureDoc ? 'Facture' : 'Devis' }}</span>
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($canEditDevis)
                                    <div class="dropdown">
                                        <button class="badge {{ $stCfg['class'] }} border rounded-pill px-2.5 py-1.5 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="cursor: pointer;">
                                            {{ $stCfg['label'] }}
                                        </button>
                                        <ul class="dropdown-menu shadow-sm border rounded-3 p-1">
                                            @foreach($statusMeta as $optKey => $optInfo)
                                                <li>
                                                    <button type="button" class="dropdown-item rounded-2 small py-1.5 {{ $stKey === $optKey ? 'active' : '' }}"
                                                            onclick="window.changeDevisStatus({{ $devis->id }}, '{{ $optKey }}', '{{ addslashes((string) ($devis->en_traitement_reason ?? '')) }}', '{{ addslashes((string) ($devis->cancellation_reason ?? '')) }}')">
                                                        {{ $optInfo['label'] }}
                                                    </button>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @else
                                    <span class="badge {{ $stCfg['class'] }} border rounded-pill px-2.5 py-1">{{ $stCfg['label'] }}</span>
                                @endif
                            </td>
                            <td>
                                @if($devis->stock_deducted)
                                    <span class="devis-stock-pill is-deducted" title="Converti en Facture et statut actif : stock prélevé">
                                        <i class="fas fa-check-circle"></i> Stock prélevé
                                    </span>
                                @else
                                    <span class="devis-stock-pill is-pending" title="{{ !$isFactureDoc ? 'Toujours en Devis' : 'Statut encore En attente' }}">
                                        <i class="fas fa-shield-halved"></i> Non prélevé
                                    </span>
                                @endif
                            </td>
                            <td class="pe-3 text-end">
                                <div class="d-inline-flex align-items-center gap-1">
                                    @if($devis->invoice)
                                        <a href="{{ route('invoices.print', ['invoice' => $devis->invoice->id, 'as' => 'facture']) }}" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-2.5" title="Imprimer Facture PDF">
                                            <i class="fas fa-file-invoice"></i>
                                        </a>
                                    @elseif($devis->quote)
                                        <a href="{{ route('invoices.print', ['invoice' => $devis->quote->id, 'as' => 'devis']) }}" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5" title="Imprimer Devis PDF">
                                            <i class="fas fa-print"></i>
                                        </a>
                                    @endif
                                    <a href="{{ route('devis-requests.show', $devis) }}" class="btn btn-sm btn-light border rounded-pill px-2.5" title="Gérer la demande">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @if($canEditDevis)
                                        <a href="{{ route('orders.edit', $devis) }}" class="btn btn-sm btn-light border rounded-pill px-2.5" title="Modifier articles / prix">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="fas fa-file-signature fs-2 mb-2 d-block opacity-50"></i>
                                    <div class="fw-semibold text-dark">Aucune demande de Devis trouvée</div>
                                    <div class="small">Les demandes de Devis confirmées sur le checkout apparaîtront ici, séparément des commandes.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile Cards --}}
    <div class="d-lg-none">
        @forelse($devisRequests as $devis)
            @php
                $isFactureDoc = $devis->isDevisFacture();
                $stKey = strtolower((string) ($devis->status ?: 'pending'));
                $stCfg = $statusMeta[$stKey] ?? ['label' => ucfirst($stKey), 'class' => 'bg-light text-dark border'];
            @endphp
            <div class="devis-mobile-card">
                <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                    <div>
                        <a href="{{ route('devis-requests.show', $devis) }}" class="fw-bold text-dark text-decoration-none font-monospace">
                            #{{ $devis->order_number }}
                        </a>
                        <div class="text-muted" style="font-size: 0.72rem;">{{ $devis->created_at?->format('d/m/Y H:i') }}</div>
                    </div>
                    <span class="fw-bold text-dark font-monospace">{{ currency($devis->total) }}</span>
                </div>

                <div class="mb-2">
                    <div class="fw-semibold text-dark small">{{ $devis->customer_name }}</div>
                    @if(!empty($devis->customer_company))
                        <div class="text-secondary small"><i class="fas fa-building me-1"></i>{{ $devis->customer_company }}</div>
                    @endif
                    <div class="text-muted" style="font-size: 0.75rem;">{{ $devis->customer_phone }} {{ $devis->shipping_city ? '• ' . $devis->shipping_city : '' }}</div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-1.5 mb-2.5">
                    <span class="devis-doc-pill {{ $isFactureDoc ? 'is-facture' : 'is-devis' }}">
                        <i class="fas {{ $isFactureDoc ? 'fa-file-invoice' : 'fa-file-signature' }}"></i>
                        <span>{{ $isFactureDoc ? 'Facture' : 'Devis' }}</span>
                    </span>
                    <span class="badge {{ $stCfg['class'] }} border rounded-pill px-2.5 py-1">{{ $stCfg['label'] }}</span>
                    @if($devis->stock_deducted)
                        <span class="devis-stock-pill is-deducted"><i class="fas fa-check-circle"></i> Stock prélevé</span>
                    @else
                        <span class="devis-stock-pill is-pending"><i class="fas fa-shield-halved"></i> Non prélevé</span>
                    @endif
                </div>

                <div class="d-flex align-items-center gap-2 pt-2 border-top">
                    <a href="{{ route('devis-requests.show', $devis) }}" class="btn btn-sm btn-outline-dark rounded-pill flex-fill fw-semibold">
                        <i class="fas fa-eye me-1"></i> Ouvrir
                    </a>
                    @if($canEditDevis && !$isFactureDoc)
                        <button type="button" class="btn btn-sm btn-dark rounded-pill flex-fill fw-semibold"
                                onclick="window.updateDevisWorkflow({{ $devis->id }}, { devis_document_type: 'facture' })">
                            <i class="fas fa-exchange-alt me-1"></i> En Facture
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="card border-0 shadow-2xs rounded-4 p-4 text-center text-muted">
                <i class="fas fa-file-signature fs-2 mb-2 opacity-50"></i>
                <div class="fw-semibold text-dark">Aucune demande de Devis</div>
            </div>
        @endforelse
    </div>

    @if($devisRequests->hasPages())
        <div class="mt-3">
            {{ $devisRequests->links() }}
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    var EN_TRAITEMENT_PRESETS = @json(\App\Models\Order::EN_TRAITEMENT_REASONS);
    var CANCEL_PRESETS = @json(\App\Models\Order::CANCELLATION_REASONS);
    var RETOUR_PRESETS = @json(\App\Models\Order::RETOUR_REASONS);

    window.updateDevisWorkflow = function (orderId, payload) {
        fetch('/devis-requests/' + orderId + '/workflow', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            body: JSON.stringify(payload)
        })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
        .then(function (res) {
            if (!res.ok || !res.data.success) {
                var msg = (res.data && res.data.message) || 'Impossible de mettre à jour la demande de Devis.';
                if (window.Swal) {
                    Swal.fire({ icon: 'error', title: 'Erreur', text: msg });
                } else {
                    alert(msg);
                }
                return;
            }
            window.location.reload();
        })
        .catch(function () {
            if (window.Swal) {
                Swal.fire({ icon: 'error', title: 'Erreur réseau', text: 'Veuillez réessayer.' });
            }
        });
    };

    window.changeDevisStatus = function (orderId, newStatus, existingEnTraitement, existingCancel) {
        if (newStatus === 'en_traitement' && window.Swal) {
            var optsHtml = EN_TRAITEMENT_PRESETS.map(function (p) {
                return '<button type="button" class="btn btn-sm btn-outline-secondary rounded-pill m-0.5 devis-preset-chip" data-val="' + p.replace(/"/g, '&quot;') + '">' + p + '</button>';
            }).join('');

            Swal.fire({
                title: 'Raison de mise en traitement',
                html: '<div class="text-start small mb-2">Choisissez ou saisissez la raison :</div>' +
                      '<div class="d-flex flex-wrap gap-1 mb-2" id="devis-et-chips">' + optsHtml + '</div>' +
                      '<textarea id="devis-et-input" class="form-control form-control-sm" rows="3" placeholder="Précisez la raison...">' + (existingEnTraitement || '') + '</textarea>',
                showCancelButton: true,
                confirmButtonText: 'Confirmer',
                cancelButtonText: 'Annuler',
                confirmButtonColor: '#0f172a',
                didOpen: function () {
                    document.querySelectorAll('#devis-et-chips .devis-preset-chip').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            var inp = document.getElementById('devis-et-input');
                            if (inp) inp.value = this.getAttribute('data-val') || '';
                        });
                    });
                },
                preConfirm: function () {
                    var val = (document.getElementById('devis-et-input')?.value || '').trim();
                    if (!val) {
                        Swal.showValidationMessage('La raison est obligatoire.');
                        return false;
                    }
                    return val;
                }
            }).then(function (r) {
                if (r.isConfirmed && r.value) {
                    window.updateDevisWorkflow(orderId, { status: 'en_traitement', en_traitement_reason: r.value });
                }
            });
            return;
        }

        if (newStatus === 'cancelled' && window.Swal) {
            var cancelHtml = CANCEL_PRESETS.map(function (p) {
                return '<button type="button" class="btn btn-sm btn-outline-danger rounded-pill m-0.5 devis-preset-chip" data-val="' + p.replace(/"/g, '&quot;') + '">' + p + '</button>';
            }).join('');

            Swal.fire({
                title: 'Raison d\'annulation',
                html: '<div class="text-start small mb-2">Choisissez ou saisissez la raison d\'annulation :</div>' +
                      '<div class="d-flex flex-wrap gap-1 mb-2" id="devis-cancel-chips">' + cancelHtml + '</div>' +
                      '<textarea id="devis-cancel-input" class="form-control form-control-sm" rows="3" placeholder="Raison d\'annulation...">' + (existingCancel || '') + '</textarea>',
                showCancelButton: true,
                confirmButtonText: 'Annuler le Devis',
                cancelButtonText: 'Fermer',
                confirmButtonColor: '#dc2626',
                didOpen: function () {
                    document.querySelectorAll('#devis-cancel-chips .devis-preset-chip').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            var inp = document.getElementById('devis-cancel-input');
                            if (inp) inp.value = this.getAttribute('data-val') || '';
                        });
                    });
                },
                preConfirm: function () {
                    var val = (document.getElementById('devis-cancel-input')?.value || '').trim();
                    if (!val) {
                        Swal.showValidationMessage('La raison d\'annulation est obligatoire.');
                        return false;
                    }
                    return val;
                }
            }).then(function (r) {
                if (r.isConfirmed && r.value) {
                    window.updateDevisWorkflow(orderId, { status: 'cancelled', cancellation_reason: r.value });
                }
            });
            return;
        }

        if (newStatus === 'retour' && window.Swal) {
            var retourHtml = RETOUR_PRESETS.map(function (p) {
                return '<button type="button" class="btn btn-sm btn-outline-danger rounded-pill m-0.5 devis-preset-chip" data-val="' + p.replace(/"/g, '&quot;') + '">' + p + '</button>';
            }).join('');

            Swal.fire({
                title: 'Raison du retour',
                html: '<div class="text-start small mb-2">Choisissez ou saisissez la raison du retour :</div>' +
                      '<div class="d-flex flex-wrap gap-1 mb-2" id="devis-retour-chips">' + retourHtml + '</div>' +
                      '<textarea id="devis-retour-input" class="form-control form-control-sm" rows="3" placeholder="Raison du retour..."></textarea>',
                showCancelButton: true,
                confirmButtonText: 'Confirmer le retour',
                cancelButtonText: 'Fermer',
                confirmButtonColor: '#ea580c',
                didOpen: function () {
                    document.querySelectorAll('#devis-retour-chips .devis-preset-chip').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            var inp = document.getElementById('devis-retour-input');
                            if (inp) inp.value = this.getAttribute('data-val') || '';
                        });
                    });
                },
                preConfirm: function () {
                    var val = (document.getElementById('devis-retour-input')?.value || '').trim();
                    if (!val) {
                        Swal.showValidationMessage('La raison du retour est obligatoire.');
                        return false;
                    }
                    return val;
                }
            }).then(function (r) {
                if (r.isConfirmed && r.value) {
                    window.updateDevisWorkflow(orderId, { status: 'retour', retour_reason: r.value });
                }
            });
            return;
        }

        window.updateDevisWorkflow(orderId, { status: newStatus });
    };
})();
</script>
@endpush
