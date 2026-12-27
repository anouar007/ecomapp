@extends('layouts.app')

@section('title', "Saisie Coût d'Achat")

@section('content')
<style>
    .pcost-page-wrap {
        max-width: 1160px;
        margin: 0 auto;
        padding-bottom: 84px;
    }
    .pcost-header-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        padding: 18px 22px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        margin-bottom: 16px;
    }
    .pcost-progress-track {
        height: 7px;
        border-radius: 999px;
        background: #f1f5f9;
        overflow: hidden;
    }
    .pcost-progress-fill {
        height: 100%;
        border-radius: 999px;
        background: #111827;
        transition: width 0.25s ease;
    }
    .pcost-status-tabs {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    .pcost-tab-btn {
        border: 1px solid #e5e7eb;
        background: #f8fafc;
        color: #475569;
        font-size: 0.8rem;
        font-weight: 600;
        padding: 6px 13px;
        border-radius: 999px !important;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .pcost-tab-btn:hover {
        border-color: #cbd5e1;
        color: #0f172a;
    }
    .pcost-tab-btn.active {
        background: #111827;
        border-color: #111827;
        color: #ffffff;
    }
    .pcost-tab-count {
        font-size: 0.72rem;
        font-weight: 700;
        padding: 1px 7px;
        border-radius: 999px;
        background: rgba(15, 23, 42, 0.08);
        color: inherit;
    }
    .pcost-tab-btn.active .pcost-tab-count {
        background: rgba(255, 255, 255, 0.2);
    }

    .pcost-filter-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        padding: 14px 16px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        margin-bottom: 16px;
    }
    .pcost-search-wrap {
        position: relative;
    }
    .pcost-search-icon {
        position: absolute;
        top: 50%;
        inset-inline-start: 13px;
        transform: translateY(-50%);
        color: #94a3b8;
        pointer-events: none;
    }
    .pcost-search-input {
        padding-inline-start: 38px !important;
        padding-inline-end: 36px !important;
        height: 42px;
        border-radius: 10px !important;
        border: 1px solid #d1d5db;
        font-size: 0.88rem;
    }
    .pcost-search-input:focus {
        border-color: #111827;
        box-shadow: 0 0 0 3px rgba(17, 24, 39, 0.08);
    }
    .pcost-search-clear {
        position: absolute;
        top: 50%;
        inset-inline-end: 10px;
        transform: translateY(-50%);
        border: 0;
        background: #f1f5f9;
        color: #64748b;
        width: 22px;
        height: 22px;
        border-radius: 50% !important;
        font-size: 0.7rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .pcost-filter-select {
        height: 42px;
        border-radius: 10px !important;
        border: 1px solid #d1d5db;
        font-size: 0.84rem;
    }

    .pcost-list-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        padding: 14px 16px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        position: relative;
        min-height: 180px;
    }
    .pcost-list-card.is-loading {
        opacity: 0.55;
        pointer-events: none;
    }
    .pcost-rows-wrap {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .pcost-item-card {
        border: 1px solid #e5e7eb;
        border-radius: 13px;
        padding: 12px 14px;
        background: #ffffff;
        transition: border-color 0.16s ease, background-color 0.16s ease, box-shadow 0.16s ease;
    }
    .pcost-item-card:hover {
        border-color: #cbd5e1;
    }
    .pcost-item-card.is-dirty {
        border-color: #f59e0b;
        background: #fffdf5;
    }
    .pcost-item-card.just-saved {
        border-color: #10b981;
        background: #f0fdf4;
    }
    .pcost-item-main {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }
    .pcost-identity {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
        flex: 1 1 auto;
    }
    .pcost-thumb {
        width: 54px;
        height: 54px;
        border-radius: 10px;
        border: 1px solid #eceef2;
        background: #ffffff;
        padding: 3px;
        object-fit: contain;
        flex-shrink: 0;
    }
    .pcost-title {
        font-size: 0.91rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.35;
        word-break: break-word;
    }
    .pcost-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.68rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px !important;
    }
    .pcost-status-pill.is-ok {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }
    .pcost-status-pill.is-todo {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
    }
    .pcost-sku-chip {
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 0.69rem;
        font-weight: 600;
        padding: 1.5px 7px;
        border-radius: 6px;
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
    }
    .pcost-meta-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.69rem;
        font-weight: 600;
        color: #64748b;
    }
    .pcost-sell-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.69rem;
        font-weight: 700;
        padding: 2px 9px;
        border-radius: 999px !important;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }
    .pcost-arrivage-summary-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.7rem;
        font-weight: 600;
        padding: 2px 9px;
        border-radius: 999px !important;
        background: #f1f5f9;
        color: #0f172a;
        border: 1px solid #cbd5e1;
    }
    .pcost-arrivage-summary-chip.is-muted {
        color: #64748b;
        border-color: #e2e8f0;
    }

    /* Per-Arrivage (StockBatch) List */
    .pcost-batches-list {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed #e5e7eb;
        display: flex;
        flex-direction: column;
        gap: 7px;
    }
    .pcost-batch-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 8px 11px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .pcost-batch-row.is-unpriced {
        background: #fffbeb;
        border-color: #fcd34d;
    }
    .pcost-batch-row.is-depleted {
        opacity: 0.78;
    }
    .pcost-batch-row.just-saved {
        background: #ecfdf5;
        border-color: #34d399;
    }
    .pcost-batch-ref {
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 0.76rem;
        font-weight: 700;
        color: #0f172a;
    }
    .pcost-fifo-tag {
        font-size: 0.65rem;
        font-weight: 700;
        padding: 1.5px 7px;
        border-radius: 999px !important;
    }
    .pcost-fifo-tag.is-active-fifo {
        background: #dcfce7;
        color: #166534;
    }
    .pcost-fifo-tag.is-waiting-fifo {
        background: #e2e8f0;
        color: #334155;
    }
    .pcost-fifo-tag.is-soldout-fifo {
        background: #f1f5f9;
        color: #64748b;
    }
    .pcost-batch-controls {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }
    .pcost-avail-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.74rem;
        padding: 4px 10px;
        border-radius: 999px !important;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }
    .pcost-avail-pill.has-stock {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }
    .pcost-avail-pill.no-stock {
        background: #f1f5f9;
        color: #64748b;
        border: 1px solid #e2e8f0;
    }
    .pcost-batch-input-group {
        width: 152px;
    }
    .pcost-batch-input-group .pcost-number-input {
        height: 35px;
        font-size: 0.87rem;
    }
    .pcost-batch-save-btn {
        height: 35px;
        padding: 0 11px;
        border-radius: 9px !important;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #0f172a;
        font-size: 0.76rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.15s ease;
    }
    .pcost-batch-save-btn:hover:not(:disabled) {
        background: #111827;
        border-color: #111827;
        color: #ffffff;
    }
    .pcost-latest-badge {
        font-size: 0.65rem;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 999px !important;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        white-space: nowrap;
    }
    .pcost-older-toggle-row {
        display: flex;
        align-items: center;
        justify-content: flex-start;
    }
    .pcost-toggle-batches-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 5px 12px;
        border-radius: 999px !important;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 0.75rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .pcost-toggle-batches-btn:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .pcost-toggle-batches-btn[aria-expanded="true"] {
        background: #0f172a;
        border-color: #0f172a;
        color: #ffffff;
    }
    .pcost-toggle-batches-btn[aria-expanded="true"] .pcost-toggle-chevron {
        transform: rotate(180deg);
    }
    .pcost-toggle-chevron {
        font-size: 0.68rem;
        transition: transform 0.15s ease;
    }
    .pcost-older-todo-pill {
        font-size: 0.66rem;
        font-weight: 700;
        padding: 1px 7px;
        border-radius: 999px !important;
        background: #fef3c7;
        color: #b45309;
    }
    .pcost-older-batches {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    .pcost-entry-side {
        flex-shrink: 0;
    }
    .pcost-input-row {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .pcost-input-group {
        width: 175px;
    }
    .pcost-number-input {
        height: 40px;
        font-weight: 700;
        font-size: 0.92rem;
        color: #0f172a;
        text-align: right;
        font-variant-numeric: tabular-nums;
        border-color: #cbd5e1;
    }
    .pcost-number-input:focus {
        border-color: #111827;
        box-shadow: none;
    }
    .pcost-currency-addon {
        background: #f8fafc;
        border-color: #cbd5e1;
        font-size: 0.76rem;
        font-weight: 700;
        color: #475569;
    }
    .pcost-save-btn {
        height: 40px;
        padding: 0 14px;
        border-radius: 10px !important;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #334155;
        font-size: 0.8rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .pcost-save-btn:hover:not(:disabled),
    .pcost-item-card.is-dirty .pcost-save-btn {
        background: #111827;
        border-color: #111827;
        color: #ffffff;
    }
    .pcost-copy-variants-btn {
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        font-size: 0.73rem;
        font-weight: 600;
        border-radius: 8px !important;
        height: 34px;
        padding: 0 10px;
    }
    .pcost-copy-variants-btn:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .pcost-variants-list {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed #e5e7eb;
        display: flex;
        flex-direction: column;
        gap: 9px;
    }
    .pcost-variant-card {
        padding: 10px 12px;
        border-radius: 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .pcost-variant-card.is-missing {
        border-left: 3px solid #f59e0b;
    }
    .pcost-variant-card.is-complete {
        border-left: 3px solid #10b981;
    }
    .pcost-variant-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }
    .pcost-variant-name {
        font-size: 0.85rem;
        font-weight: 700;
        color: #0f172a;
    }
    .pcost-variant-batches {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }
    .pcost-variant-batches .pcost-batch-row {
        background: #ffffff;
    }
    .pcost-variant-batches .pcost-batch-row.is-unpriced {
        background: #fffbeb;
    }
    .pcost-variant-input-group {
        width: 148px;
        flex-shrink: 0;
    }
    .pcost-variant-input-group .pcost-number-input {
        height: 34px;
        font-size: 0.85rem;
    }

    .pcost-empty-icon {
        width: 54px;
        height: 54px;
        border-radius: 14px;
        background: #f1f5f9;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
    }

    /* Floating Bulk Save Bar */
    .pcost-bulk-bar {
        position: fixed;
        bottom: 18px;
        left: 50%;
        transform: translateX(-50%) translateY(120%);
        z-index: 1050;
        background: #111827;
        color: #ffffff;
        border-radius: 14px;
        padding: 10px 16px;
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.28);
        display: flex;
        align-items: center;
        gap: 14px;
        opacity: 0;
        pointer-events: none;
        transition: transform 0.22s ease, opacity 0.22s ease;
    }
    .pcost-bulk-bar.is-visible {
        transform: translateX(-50%) translateY(0);
        opacity: 1;
        pointer-events: auto;
    }

    @media (max-width: 767.98px) {
        .pcost-header-card,
        .pcost-filter-card,
        .pcost-list-card {
            padding: 12px;
            border-radius: 14px;
        }
        .pcost-item-card {
            padding: 14px;
            gap: 10px;
        }
        .pcost-item-main {
            flex-direction: column;
            align-items: stretch;
            gap: 10px;
        }
        .pcost-identity {
            align-items: flex-start;
            gap: 12px;
        }
        .pcost-input-row {
            width: 100%;
        }
        .pcost-input-group {
            flex: 1 1 auto;
            width: auto;
        }
        .pcost-save-btn {
            height: 40px;
            padding: 0 14px;
        }
        .pcost-variants-box {
            grid-template-columns: 1fr;
        }
        .pcost-variant-card {
            padding: 10px 12px;
        }
        .pcost-variant-card-header {
            flex-direction: column;
            align-items: stretch;
            gap: 8px;
        }
        .pcost-variant-input-group {
            width: 100%;
        }
        .pcost-batch-row {
            flex-direction: column;
            align-items: stretch;
            gap: 10px;
            padding: 10px 12px;
        }
        .pcost-batch-controls {
            width: 100%;
            flex-wrap: nowrap;
            align-items: center;
            gap: 6px;
        }
        .pcost-batch-input-group {
            flex: 1 1 auto;
            min-width: 0;
            width: auto;
        }
        .pcost-batch-save-btn {
            height: 36px;
            padding: 0 12px;
            flex-shrink: 0;
        }
        .pcost-entry-side {
            width: 100%;
            padding-top: 10px;
            border-top: 1px dashed #e2e8f0;
        }
        .pcost-entry-side > div {
            width: 100%;
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px !important;
            align-items: center;
        }
        .pcost-entry-side > div > .text-end {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-align: left !important;
            margin: 0 !important;
            padding: 6px 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
        }
        .pcost-entry-side .pcost-copy-variants-btn,
        .pcost-entry-side .pcost-save-btn {
            width: 100%;
            justify-content: center;
        }
        .pcost-entry-side > div > .pcost-save-btn:only-child,
        .pcost-entry-side > div > .text-end + .pcost-save-btn:last-child {
            grid-column: 1 / -1;
        }
        .pcost-bulk-bar {
            left: 12px;
            right: 12px;
            transform: translateY(120%);
            justify-content: space-between;
        }
        .pcost-bulk-bar.is-visible {
            transform: translateY(0);
        }
    }
</style>

<div class="pcost-page-wrap">
    {{-- Header & Operational Progress (Zero Financial / Margin Data) --}}
    <div class="pcost-header-card">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
            <div>
                <h1 class="h4 fw-bold text-dark mb-1" style="letter-spacing: -0.02em;">
                    Saisie des Coûts d'Achat
                </h1>
                <p class="text-muted small mb-0">
                    Gérez le coût d'achat de chaque arrivage et consultez la quantité disponible par arrivage. Appuyez sur <kbd class="bg-light text-dark border">Entrée</kbd> pour enregistrer rapidement.
                </p>
            </div>

            <div class="pcost-status-tabs" role="tablist" aria-label="Filtrer par état de saisie">
                <button type="button"
                        class="pcost-tab-btn {{ $costStatus === 'all' ? 'active' : '' }}"
                        data-cost-status="all"
                        onclick="setPcostStatusTab('all')">
                    <span>Tous</span>
                    <span class="pcost-tab-count" id="pcostCountTotal">{{ $counts['total'] }}</span>
                </button>
                <button type="button"
                        class="pcost-tab-btn {{ $costStatus === 'missing' ? 'active' : '' }}"
                        data-cost-status="missing"
                        onclick="setPcostStatusTab('missing')">
                    <span>À renseigner</span>
                    <span class="pcost-tab-count" id="pcostCountMissing">{{ $counts['missing'] }}</span>
                </button>
                <button type="button"
                        class="pcost-tab-btn {{ $costStatus === 'completed' ? 'active' : '' }}"
                        data-cost-status="completed"
                        onclick="setPcostStatusTab('completed')">
                    <span>Renseignés</span>
                    <span class="pcost-tab-count" id="pcostCountCompleted">{{ $counts['completed'] }}</span>
                </button>
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-between small mb-1.5">
            <span class="text-muted fw-medium">Progression du catalogue</span>
            <span class="fw-bold text-dark" id="pcostPctLabel">{{ $counts['pct'] }}% complété ({{ $counts['completed'] }} / {{ $counts['total'] }})</span>
        </div>
        <div class="pcost-progress-track">
            <div class="pcost-progress-fill" id="pcostProgressFill" style="width: {{ $counts['pct'] }}%;"></div>
        </div>
    </div>

    {{-- Live Instant Search & Category/Brand Filters --}}
    <div class="pcost-filter-card">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-6">
                <div class="pcost-search-wrap">
                    <i class="fas fa-magnifying-glass pcost-search-icon"></i>
                    <input type="search"
                           id="pcostSearchInput"
                           class="form-control pcost-search-input"
                           value="{{ request('search') }}"
                           placeholder="Rechercher par nom de produit, code SKU, marque..."
                           autocomplete="off">
                    <button type="button"
                            id="pcostSearchClear"
                            class="pcost-search-clear {{ request()->filled('search') ? '' : 'd-none' }}"
                            onclick="clearPcostSearch()"
                            aria-label="Effacer la recherche">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <select id="pcostCategoryFilter" class="form-select pcost-filter-select" aria-label="Filtrer par catégorie">
                    <option value="">Toutes les catégories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ (string) request('category') === (string) $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                        @foreach($cat->children as $child)
                            <option value="{{ $child->id }}" {{ (string) request('category') === (string) $child->id ? 'selected' : '' }}>
                                &nbsp;&nbsp;↳ {{ $child->name }}
                            </option>
                        @endforeach
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3">
                <select id="pcostBrandFilter" class="form-select pcost-filter-select" aria-label="Filtrer par marque">
                    <option value="">Toutes les marques</option>
                    @foreach($brands as $brand)
                        <option value="{{ $brand->id }}" {{ (string) request('brand') === (string) $brand->id ? 'selected' : '' }}>
                            {{ $brand->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- Product List Container (Updated Live Without Refresh) --}}
    <div class="pcost-list-card" id="pcostListContainer">
        @include('product-costs.partials.list', ['products' => $products])
    </div>
</div>

{{-- Floating Batch Save Bar --}}
<div class="pcost-bulk-bar" id="pcostBulkBar">
    <div class="small fw-semibold">
        <span id="pcostDirtyCount">0</span> produit(s) modifié(s)
    </div>
    <button type="button" class="btn btn-sm btn-light fw-bold px-3 py-1.5 rounded-3" id="pcostBulkSaveBtn" onclick="saveAllDirtyProductCosts()">
        <i class="fas fa-check-double me-1"></i> Tout enregistrer
    </button>
</div>

<script>
(function () {
    var indexUrl = @json(route('product-costs.index'));
    var bulkUrl = @json(route('product-costs.bulk'));
    var updateBaseUrl = @json(url('/product-costs'));
    var updateBatchBaseUrl = @json(url('/product-costs/batches'));
    var currentStatusFilter = @json($costStatus);
    var searchTimer = null;
    var activeFetchController = null;
    var dirtyProductIds = new Set();

    function getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    }

    function showPcostToast(icon, title) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icon,
                title: title,
                showConfirmButton: false,
                timer: 1800,
                background: '#111827',
                color: '#ffffff'
            });
        }
    }

    function syncCountsUI(counts) {
        if (!counts) return;
        var elTot = document.getElementById('pcostCountTotal');
        var elMis = document.getElementById('pcostCountMissing');
        var elCom = document.getElementById('pcostCountCompleted');
        var elPct = document.getElementById('pcostPctLabel');
        var elFill = document.getElementById('pcostProgressFill');

        if (elTot) elTot.textContent = counts.total;
        if (elMis) elMis.textContent = counts.missing;
        if (elCom) elCom.textContent = counts.completed;
        if (elPct) elPct.textContent = counts.pct + '% complété (' + counts.completed + ' / ' + counts.total + ')';
        if (elFill) elFill.style.width = counts.pct + '%';
    }

    function syncBulkBar() {
        var bar = document.getElementById('pcostBulkBar');
        var countEl = document.getElementById('pcostDirtyCount');
        if (!bar || !countEl) return;
        countEl.textContent = String(dirtyProductIds.size);
        bar.classList.toggle('is-visible', dirtyProductIds.size > 0);
    }

    function evaluateCardDirtyState(productId) {
        var card = document.getElementById('pcost-card-' + productId);
        if (!card) return;
        var inputs = card.querySelectorAll('.pcost-number-input');
        var isDirty = false;
        inputs.forEach(function (inp) {
            var cur = String(inp.value ?? '').trim();
            var init = String(inp.dataset.initial ?? '').trim();
            var curNum = cur === '' ? '' : Number(cur).toFixed(2);
            var initNum = init === '' ? '' : Number(init).toFixed(2);
            if (curNum !== initNum) {
                isDirty = true;
            }
        });

        card.classList.toggle('is-dirty', isDirty);
        if (isDirty) {
            dirtyProductIds.add(Number(productId));
        } else {
            dirtyProductIds.delete(Number(productId));
        }
        syncBulkBar();
    }

    function markCardSaved(productId, resData) {
        var card = document.getElementById('pcost-card-' + productId);
        if (!card) return;

        if (resData.batches && resData.batches.length > 0) {
            resData.batches.forEach(function (b) {
                var bInp = document.getElementById('pcost-batch-input-' + b.id);
                var bRow = document.getElementById('pcost-batch-row-' + b.id);
                if (bInp) {
                    var fmtB = b.unit_cost !== null && b.unit_cost !== undefined && Number(b.unit_cost) > 0
                        ? Number(b.unit_cost).toFixed(2)
                        : '';
                    bInp.value = fmtB;
                    bInp.dataset.initial = fmtB;
                }
                if (bRow) {
                    bRow.classList.toggle('is-unpriced', !(Number(b.unit_cost) > 0));
                }
            });
        }

        if (resData.variants && resData.variants.length > 0) {
            resData.variants.forEach(function (v) {
                var vInp = card.querySelector('.pcost-variant-input[data-variant-id="' + v.id + '"]');
                if (vInp) {
                    var formatted = v.cost_price !== null && v.cost_price !== undefined ? Number(v.cost_price).toFixed(2) : '';
                    vInp.value = formatted;
                    vInp.dataset.initial = formatted;
                }
                var vCard = document.getElementById('pcost-variant-card-' + v.id);
                var vBadge = document.getElementById('pcost-variant-badge-' + v.id);
                var vHasUnpricedBatch = vCard ? vCard.querySelectorAll('.pcost-batch-row.is-unpriced').length > 0 : false;
                var vOk = !vHasUnpricedBatch && v.cost_price !== null && v.cost_price !== undefined && Number(v.cost_price) > 0;
                if (vCard) {
                    vCard.classList.toggle('is-complete', vOk);
                    vCard.classList.toggle('is-missing', !vOk);
                }
                if (vBadge) {
                    vBadge.className = 'pcost-status-pill ' + (vOk ? 'is-ok' : 'is-todo');
                    vBadge.innerHTML = vOk
                        ? '<i class="fas fa-check-circle"></i> <span>Renseigné</span>'
                        : '<i class="fas fa-clock"></i> <span>À renseigner</span>';
                }
            });
        }

        var inp = document.getElementById('pcost-input-' + productId);
        if (inp) {
            var formattedMain = resData.cost_price !== null && resData.cost_price !== undefined ? Number(resData.cost_price).toFixed(2) : '';
            inp.value = formattedMain;
            inp.dataset.initial = formattedMain;
        }

        var avgEl = document.getElementById('pcost-avg-cost-' + productId);
        if (avgEl) {
            avgEl.textContent = (resData.cost_price !== null && resData.cost_price !== undefined && Number(resData.cost_price) > 0)
                ? (Number(resData.cost_price).toFixed(2) + ' DH')
                : 'Non défini';
        }

        var badge = document.getElementById('pcost-badge-' + productId);
        if (badge) {
            if (resData.is_complete) {
                badge.className = 'pcost-status-pill is-ok';
                badge.innerHTML = '<i class="fas fa-check-circle"></i> <span>Renseigné</span>';
            } else {
                badge.className = 'pcost-status-pill is-todo';
                badge.innerHTML = '<i class="fas fa-clock"></i> <span>À renseigner</span>';
            }
        }

        card.classList.remove('is-dirty');
        card.classList.toggle('is-complete', !!resData.is_complete);
        card.classList.toggle('is-missing', !resData.is_complete);
        card.classList.add('just-saved');
        setTimeout(function () { card.classList.remove('just-saved'); }, 900);

        dirtyProductIds.delete(Number(productId));
        syncBulkBar();
    }

    function collectCardPayload(productId) {
        var card = document.getElementById('pcost-card-' + productId);
        if (!card) return null;
        var batchInputs = card.querySelectorAll('.pcost-batch-input');
        var variantInputs = card.querySelectorAll('.pcost-variant-input');

        if (batchInputs.length > 0 || variantInputs.length > 0) {
            var payload = { product_id: Number(productId) };
            if (batchInputs.length > 0) {
                var batchCosts = {};
                batchInputs.forEach(function (bInp) {
                    var bid = bInp.dataset.batchId;
                    var raw = String(bInp.value ?? '').trim();
                    batchCosts[bid] = raw === '' ? 0 : parseFloat(raw);
                });
                payload.batch_costs = batchCosts;
            }
            if (variantInputs.length > 0) {
                var variantCosts = {};
                variantInputs.forEach(function (vInp) {
                    var vid = vInp.dataset.variantId;
                    var raw = String(vInp.value ?? '').trim();
                    variantCosts[vid] = raw === '' ? null : parseFloat(raw);
                });
                payload.variant_costs = variantCosts;
            }
            return payload;
        }

        var inp = document.getElementById('pcost-input-' + productId);
        var rawVal = inp ? String(inp.value ?? '').trim() : '';
        return { product_id: Number(productId), cost_price: rawVal === '' ? null : parseFloat(rawVal) };
    }

    window.saveSingleBatchCost = async function (batchId, productId, focusNextOnSuccess) {
        var bInp = document.getElementById('pcost-batch-input-' + batchId);
        if (!bInp) return;
        var raw = String(bInp.value ?? '').trim();
        var unitCost = raw === '' ? 0 : parseFloat(raw);
        if (Number.isNaN(unitCost) || unitCost < 0) {
            showPcostToast('error', 'Veuillez saisir un coût valide.');
            return;
        }

        var btn = document.getElementById('pcost-batch-save-' + batchId);
        var origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        }

        try {
            var res = await fetch(updateBatchBaseUrl + '/' + batchId, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ unit_cost: unitCost })
            });

            var data = await res.json();
            if (!res.ok || !data.success) {
                var errMsg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : "Impossible d'enregistrer.");
                throw new Error(errMsg);
            }

            var bRow = document.getElementById('pcost-batch-row-' + batchId);
            if (bRow) {
                bRow.classList.add('just-saved');
                setTimeout(function () { bRow.classList.remove('just-saved'); }, 900);
            }

            markCardSaved(productId, data);
            evaluateCardDirtyState(productId);
            syncCountsUI(data.counts);
            showPcostToast('success', data.message || 'Arrivage enregistré');

            if (focusNextOnSuccess) {
                var allInputs = Array.from(document.querySelectorAll('#pcostListContainer .pcost-number-input')).filter(function (el) {
                    return el.offsetParent !== null;
                });
                var idx = allInputs.indexOf(bInp);
                if (idx >= 0 && idx + 1 < allInputs.length) {
                    allInputs[idx + 1].focus();
                    allInputs[idx + 1].select();
                }
            }
        } catch (err) {
            showPcostToast('error', err.message || "Erreur lors de l'enregistrement.");
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    };

    window.toggleOlderBatches = function (key) {
        var box = document.getElementById('pcost-older-batches-' + key);
        var btn = document.getElementById('pcost-toggle-batches-' + key);
        if (!box || !btn) return;
        var isHidden = box.classList.contains('d-none');
        box.classList.toggle('d-none', !isHidden);
        btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        var label = btn.querySelector('.pcost-toggle-label');
        if (label) {
            var totalCount = btn.dataset.totalCount || '';
            label.textContent = isHidden
                ? 'Masquer les autres arrivages'
                : ('Voir tous les arrivages et stocks (' + totalCount + ')');
        }
    };

    window.copyFirstVariantCost = function (productId) {
        var card = document.getElementById('pcost-card-' + productId);
        if (!card) return;
        var inputs = Array.from(card.querySelectorAll('.pcost-variant-primary-input'));
        if (inputs.length < 2) return;
        var firstNonEmpty = inputs.find(function (i) { return String(i.value || '').trim() !== ''; }) || inputs[0];
        var val = firstNonEmpty.value;
        if (String(val || '').trim() === '') {
            firstNonEmpty.focus();
            return;
        }
        inputs.forEach(function (i) { i.value = val; });
        evaluateCardDirtyState(productId);
    };

    window.saveSingleProductCost = async function (productId, focusNextOnSuccess) {
        var payload = collectCardPayload(productId);
        if (!payload) return;

        var btn = document.getElementById('pcost-save-btn-' + productId);
        var origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        }

        try {
            var res = await fetch(updateBaseUrl + '/' + productId, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            });

            var data = await res.json();
            if (!res.ok || !data.success) {
                var errMsg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : "Impossible d'enregistrer.");
                throw new Error(errMsg);
            }

            markCardSaved(productId, data);
            syncCountsUI(data.counts);
            showPcostToast('success', 'Coût d\'achat enregistré');

            if (focusNextOnSuccess) {
                var allInputs = Array.from(document.querySelectorAll('#pcostListContainer .pcost-number-input')).filter(function (el) {
                    return el.offsetParent !== null;
                });
                var activeEl = document.activeElement;
                var idx = allInputs.indexOf(activeEl);
                if (idx >= 0 && idx + 1 < allInputs.length) {
                    allInputs[idx + 1].focus();
                    allInputs[idx + 1].select();
                }
            }
        } catch (err) {
            showPcostToast('error', err.message || "Erreur lors de l'enregistrement.");
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    };

    window.saveAllDirtyProductCosts = async function () {
        if (dirtyProductIds.size === 0) return;
        var items = [];
        dirtyProductIds.forEach(function (pid) {
            var p = collectCardPayload(pid);
            if (p) items.push(p);
        });
        if (!items.length) return;

        var btn = document.getElementById('pcostBulkSaveBtn');
        var origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Enregistrement...';
        }

        try {
            var res = await fetch(bulkUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ items: items })
            });

            var data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || "Erreur lors de l'enregistrement groupé.");
            }

            (data.updated || []).forEach(function (row) {
                markCardSaved(row.product_id, row);
            });
            syncCountsUI(data.counts);
            showPcostToast('success', data.message);
        } catch (err) {
            showPcostToast('error', err.message || "Impossible d'enregistrer les modifications.");
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    };

    async function fetchProductCostsList(customUrl) {
        var container = document.getElementById('pcostListContainer');
        if (!container) return;

        if (activeFetchController) {
            activeFetchController.abort();
        }
        activeFetchController = new AbortController();

        var urlObj;
        if (customUrl) {
            urlObj = new URL(customUrl, window.location.origin);
        } else {
            urlObj = new URL(indexUrl, window.location.origin);
            var q = (document.getElementById('pcostSearchInput')?.value || '').trim();
            var cat = document.getElementById('pcostCategoryFilter')?.value || '';
            var br = document.getElementById('pcostBrandFilter')?.value || '';
            if (q) urlObj.searchParams.set('search', q);
            if (cat) urlObj.searchParams.set('category', cat);
            if (br) urlObj.searchParams.set('brand', br);
            if (currentStatusFilter && currentStatusFilter !== 'all') {
                urlObj.searchParams.set('cost_status', currentStatusFilter);
            }
        }

        var browserUrl = new URL(urlObj.toString());
        browserUrl.searchParams.delete('ajax');
        window.history.replaceState({}, '', browserUrl.pathname + browserUrl.search);

        urlObj.searchParams.set('ajax', '1');
        container.classList.add('is-loading');

        try {
            var res = await fetch(urlObj.toString(), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: activeFetchController.signal
            });
            var data = await res.json();
            if (data && data.success) {
                container.innerHTML = data.html;
                dirtyProductIds.clear();
                syncBulkBar();
                syncCountsUI(data.counts);
            }
        } catch (err) {
            if (err.name !== 'AbortError') {
                console.error(err);
            }
        } finally {
            container.classList.remove('is-loading');
        }
    }

    window.setPcostStatusTab = function (status) {
        currentStatusFilter = status;
        document.querySelectorAll('.pcost-tab-btn').forEach(function (btn) {
            btn.classList.toggle('active', btn.dataset.costStatus === status);
        });
        fetchProductCostsList();
    };

    window.clearPcostSearch = function () {
        var inp = document.getElementById('pcostSearchInput');
        var clr = document.getElementById('pcostSearchClear');
        if (inp) {
            inp.value = '';
            inp.focus();
        }
        if (clr) clr.classList.add('d-none');
        fetchProductCostsList();
    };

    function bindPcostEvents() {
        var searchInp = document.getElementById('pcostSearchInput');
        var clearBtn = document.getElementById('pcostSearchClear');
        var catSel = document.getElementById('pcostCategoryFilter');
        var brandSel = document.getElementById('pcostBrandFilter');
        var listContainer = document.getElementById('pcostListContainer');

        if (searchInp) {
            var lastPcostSearch = searchInp.value;
            searchInp.addEventListener('input', function (e) {
                if (clearBtn) clearBtn.classList.toggle('d-none', !this.value.trim());
                var val = this.value;
                if ((e.data === ' ' || val.endsWith(' ')) && val !== lastPcostSearch) {
                    lastPcostSearch = val;
                    fetchProductCostsList();
                } else if (val === '' && lastPcostSearch !== '') {
                    lastPcostSearch = '';
                    fetchProductCostsList();
                }
            });
            searchInp.addEventListener('blur', function () {
                if (this.value !== lastPcostSearch) {
                    lastPcostSearch = this.value;
                    fetchProductCostsList();
                }
            });
            searchInp.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    lastPcostSearch = this.value;
                    fetchProductCostsList();
                }
            });
        }
        if (catSel) catSel.addEventListener('change', function () { fetchProductCostsList(); });
        if (brandSel) brandSel.addEventListener('change', function () { fetchProductCostsList(); });

        if (listContainer) {
            listContainer.addEventListener('input', function (e) {
                if (e.target && e.target.classList.contains('pcost-number-input')) {
                    var pid = e.target.dataset.productId;
                    if (pid) evaluateCardDirtyState(pid);
                }
            });

            listContainer.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && e.target && e.target.classList.contains('pcost-number-input')) {
                    e.preventDefault();
                    var pid = e.target.dataset.productId;
                    var bid = e.target.dataset.batchId;
                    if (bid && pid) {
                        window.saveSingleBatchCost(Number(bid), Number(pid), true);
                    } else if (pid) {
                        window.saveSingleProductCost(Number(pid), true);
                    }
                }
            });

            listContainer.addEventListener('click', function (e) {
                var pageLink = e.target.closest('.pcost-pagination-links a');
                if (pageLink && pageLink.href) {
                    e.preventDefault();
                    fetchProductCostsList(pageLink.href);
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindPcostEvents);
    } else {
        bindPcostEvents();
    }
})();
</script>
@endsection
