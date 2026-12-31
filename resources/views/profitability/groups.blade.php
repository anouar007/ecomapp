@extends('layouts.app')

@section('title', 'Groupes de Bénéfices')

@section('content')
<div class="container-fluid py-3 px-2 px-md-4">
    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.72rem;">
                    <i class="fas fa-layer-group me-1"></i>Analyse Personnalisée
                </span>
            </div>
            <h1 class="h4 fw-bold text-dark m-0">Groupes de Bénéfices</h1>
            <p class="text-muted small mb-0 mt-1">Créez des groupes personnalisés (produits, marques, catégories ou combinaisons) pour suivre leur chiffre d'affaires, coût et bénéfice.</p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('reports.profitability') }}" class="btn btn-light border rounded-pill px-3 py-2 fw-semibold small text-secondary">
                <i class="fas fa-arrow-left me-1"></i>Bénéfices &amp; Marges
            </a>
            <button type="button" class="btn btn-danger rounded-pill px-4 py-2 fw-bold shadow-sm" onclick="openBenefitGroupModal()">
                <i class="fas fa-plus me-1"></i>Nouveau Groupe
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 rounded-3 shadow-sm d-flex align-items-center gap-2 mb-4">
            <i class="fas fa-check-circle"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('reports.profitability.groups') }}" class="card border rounded-4 shadow-2xs p-3 mb-4 bg-white">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small fw-bold text-muted mb-1">Période</label>
                <select name="preset" class="form-select form-select-sm" onchange="if(this.value !== 'custom') this.form.submit()">
                    <option value="today" {{ $preset === 'today' ? 'selected' : '' }}>Aujourd'hui</option>
                    <option value="yesterday" {{ $preset === 'yesterday' ? 'selected' : '' }}>Hier</option>
                    <option value="this_week" {{ $preset === 'this_week' ? 'selected' : '' }}>Cette semaine</option>
                    <option value="this_month" {{ $preset === 'this_month' ? 'selected' : '' }}>Ce mois-ci</option>
                    <option value="last_month" {{ $preset === 'last_month' ? 'selected' : '' }}>Mois dernier</option>
                    <option value="all" {{ $preset === 'all' ? 'selected' : '' }}>Tout l'historique</option>
                    <option value="custom" {{ $preset === 'custom' ? 'selected' : '' }}>Personnalisée</option>
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small fw-bold text-muted mb-1">Du</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate->toDateString() }}">
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small fw-bold text-muted mb-1">Au</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate->toDateString() }}">
            </div>
            <div class="col-6 col-md-3 col-lg-3">
                <label class="form-label small fw-bold text-muted mb-1">Dépôt / Magasin</label>
                <select name="store_id" class="form-select form-select-sm">
                    <option value="">Tous les dépôts</option>
                    @foreach($stores as $st)
                        <option value="{{ $st->id }}" {{ (string) $storeId === (string) $st->id ? 'selected' : '' }}>{{ $st->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-dark btn-sm rounded-pill px-4 fw-semibold flex-grow-1" style="height: 34px;">
                    <i class="fas fa-filter me-1"></i>Appliquer
                </button>
                <a href="{{ route('reports.profitability.groups') }}" class="btn btn-light border btn-sm rounded-pill px-3 fw-semibold" style="height: 34px; display: inline-flex; align-items: center;">
                    <i class="fas fa-rotate-left"></i>
                </a>
            </div>
        </div>
    </form>

    <!-- Groups Grid -->
    @if($groupCards->isEmpty())
        <div class="card border rounded-4 p-5 text-center bg-white shadow-2xs">
            <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger" style="width: 64px; height: 64px; font-size: 1.5rem;">
                <i class="fas fa-layer-group"></i>
            </div>
            <h5 class="fw-bold text-dark">Aucun groupe de bénéfices</h5>
            <p class="text-muted small mx-auto mb-4" style="max-width: 440px;">
                Regroupez vos produits, marques ou catégories (par exemple : <em>Caméras Sony + Objectifs</em> ou <em>Éclairage Godox</em>) pour analyser leur rentabilité combinée.
            </p>
            <div>
                <button type="button" class="btn btn-danger rounded-pill px-4 py-2 fw-bold" onclick="openBenefitGroupModal()">
                    <i class="fas fa-plus me-1"></i>Créer mon premier groupe
                </button>
            </div>
        </div>
    @else
        <div class="row g-3">
            @foreach($groupCards as $card)
                @php
                    $g = $card['group'];
                    $m = $card['metrics'];
                    $accent = $g->color ?: '#dc2626';
                @endphp
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card border rounded-4 shadow-2xs h-100 bg-white overflow-hidden">
                        <div style="height: 4px; background: {{ $accent }};"></div>
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="rounded-circle flex-shrink-0" style="width: 10px; height: 10px; background: {{ $accent }};"></span>
                                        <h5 class="fw-bold text-dark mb-0 text-truncate">{{ $g->name }}</h5>
                                    </div>
                                    @if($g->description)
                                        <p class="text-muted small mb-0 mt-1">{{ $g->description }}</p>
                                    @endif
                                </div>
                                <span class="badge bg-light text-dark border rounded-pill px-2 py-1 flex-shrink-0" style="font-size: 0.72rem;">
                                    {{ $card['matched_count'] }} produit{{ $card['matched_count'] > 1 ? 's' : '' }}
                                </span>
                            </div>

                            <!-- Criteria Chips -->
                            <div class="d-flex flex-wrap gap-1 mb-3">
                                @foreach($card['selected_brands'] as $b)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;">
                                        <i class="fas fa-tag me-1"></i>{{ $b->name }}
                                    </span>
                                @endforeach
                                @foreach($card['selected_categories'] as $c)
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.68rem;">
                                        <i class="fas fa-folder me-1"></i>{{ $c->name }}
                                    </span>
                                @endforeach
                                @if($card['selected_products']->isNotEmpty())
                                    <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle" style="font-size: 0.68rem;">
                                        <i class="fas fa-box me-1"></i>+{{ $card['selected_products']->count() }} produit(s) spécifique(s)
                                    </span>
                                @endif
                            </div>

                            <!-- KPIs -->
                            <div class="row g-2 mt-auto mb-3 tabular-nums">
                                <div class="col-6">
                                    <div class="p-2 rounded-3 border bg-light" style="background: #f8fafc !important;">
                                        <div class="text-muted" style="font-size: 0.68rem;">Chiffre d'affaires</div>
                                        <div class="fw-bold text-dark" style="font-size: 0.95rem;">{{ currency($m['revenue']) }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-2 rounded-3 border bg-light" style="background: #f8fafc !important;">
                                        <div class="text-muted" style="font-size: 0.68rem;">Coût total</div>
                                        <div class="fw-bold text-dark" style="font-size: 0.95rem;">{{ currency($m['cost']) }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-2 rounded-3 border" style="background: #000000; color: #ffffff;">
                                        <div style="font-size: 0.68rem; color: #cbd5e1;">Bénéfice net</div>
                                        <div class="fw-bold" style="font-size: 0.98rem;">{{ $m['profit'] >= 0 ? '+' : '' }}{{ currency($m['profit']) }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-2 rounded-3 border bg-light" style="background: #f8fafc !important;">
                                        <div class="text-muted" style="font-size: 0.68rem;">Marge / Ventes</div>
                                        <div class="fw-bold text-dark" style="font-size: 0.95rem;">{{ $m['margin'] }}% <span class="text-muted fw-normal" style="font-size: 0.72rem;">({{ $m['units_sold'] }} u.)</span></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="pt-2 border-top d-flex align-items-center justify-content-between gap-2">
                                <button type="button"
                                        class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-semibold"
                                        onclick="openGroupBreakdownModal({{ $g->id }})">
                                    <i class="fas fa-chart-bar me-1"></i>Détails
                                </button>
                                <div class="d-flex align-items-center gap-1">
                                    <button type="button"
                                            class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold"
                                            onclick='openBenefitGroupModal(@json($g))'>
                                        <i class="fas fa-pen me-1"></i>Modifier
                                    </button>
                                    <form method="POST" action="{{ route('reports.profitability.groups.destroy', $g) }}" class="m-0" onsubmit="return confirm('Supprimer ce groupe ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light border text-danger rounded-pill px-2" title="Supprimer">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<!-- Modal Create / Edit Group -->
<div class="modal fade" id="benefitGroupModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form method="POST" id="benefitGroupForm" action="{{ route('reports.profitability.groups.store') }}" class="modal-content border-0 shadow-lg rounded-4">
            @csrf
            <input type="hidden" name="_method" id="benefitGroupMethod" value="POST">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0" id="benefitGroupModalTitle">Nouveau Groupe de Bénéfices</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label class="form-label small fw-bold">Nom du groupe <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="bgName" class="form-control" placeholder="Ex : Caméras & Objectifs Sony" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Couleur</label>
                        <input type="color" name="color" id="bgColor" class="form-control form-control-color w-100" value="#dc2626">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Description (optionnel)</label>
                        <input type="text" name="description" id="bgDescription" class="form-control" placeholder="Ex : Suivi de marge pour la gamme Sony">
                    </div>
                </div>

                <div class="row g-3">
                    <!-- Marques -->
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100 bg-light" style="background: #f8fafc !important;">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-bold small text-dark"><i class="fas fa-tag text-primary me-1"></i>Marques</span>
                                <span class="badge bg-primary-subtle text-primary" id="bgBrandCount">0</span>
                            </div>
                            <input type="text" class="form-control form-control-sm mb-2" placeholder="Filtrer les marques..." oninput="filterBgList('bgBrandsList', this.value)">
                            <div id="bgBrandsList" class="d-flex flex-column gap-1" style="max-height: 170px; overflow-y: auto;">
                                @foreach($brands as $brand)
                                    <label class="d-flex align-items-center gap-2 px-2 py-1 rounded-2 bg-white border small mb-0" style="cursor: pointer;" data-search="{{ mb_strtolower($brand->name) }}">
                                        <input type="checkbox" name="brand_ids[]" value="{{ $brand->id }}" class="form-check-input m-0 bg-brand-cb" onchange="updateBgCounts()">
                                        <span class="text-truncate">{{ $brand->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Catégories -->
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100 bg-light" style="background: #f8fafc !important;">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-bold small text-dark"><i class="fas fa-folder text-warning me-1"></i>Catégories</span>
                                <span class="badge bg-warning-subtle text-warning-emphasis" id="bgCatCount">0</span>
                            </div>
                            <input type="text" class="form-control form-control-sm mb-2" placeholder="Filtrer les catégories..." oninput="filterBgList('bgCatsList', this.value)">
                            <div id="bgCatsList" class="d-flex flex-column gap-1" style="max-height: 170px; overflow-y: auto;">
                                @foreach($categories as $cat)
                                    <label class="d-flex align-items-center gap-2 px-2 py-1 rounded-2 bg-white border small mb-0" style="cursor: pointer;" data-search="{{ mb_strtolower($cat->name) }}">
                                        <input type="checkbox" name="category_ids[]" value="{{ $cat->id }}" class="form-check-input m-0 bg-cat-cb" onchange="updateBgCounts()">
                                        <span class="text-truncate">{{ $cat->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Produits spécifiques -->
                    <div class="col-12">
                        <div class="border rounded-3 p-3 bg-light" style="background: #f8fafc !important;">
                            <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-2">
                                <span class="fw-bold small text-dark"><i class="fas fa-box text-danger me-1"></i>Produits spécifiques</span>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" style="font-size: 0.72rem;" onclick="selectAllVisibleBgProducts(true)">Tout cocher</button>
                                    <span class="text-muted">·</span>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none fw-semibold" style="font-size: 0.72rem;" onclick="selectAllVisibleBgProducts(false)">Décocher</button>
                                    <span class="badge bg-danger-subtle text-danger" id="bgProdCount">0</span>
                                </div>
                            </div>
                            <div id="bgSelectedProductInputs"></div>
                            <input type="text" id="bgProdSearchInput" class="form-control form-control-sm mb-2" placeholder="Rechercher comme sur la page Produits (nom, multi-mots, SKU, marque)..." oninput="debouncedBgProductSearch(this.value)">
                            <div id="bgProdsList" class="d-flex flex-column gap-1" style="max-height: 240px; overflow-y: auto;">
                                @foreach($products->take(60) as $prod)
                                    <label class="d-flex align-items-center justify-content-between gap-2 px-2 py-1 rounded-2 bg-white border small mb-0" style="cursor: pointer;">
                                        <span class="d-flex align-items-center gap-2 min-w-0">
                                            <input type="checkbox" value="{{ $prod->id }}" class="form-check-input m-0 bg-prod-cb" onchange="toggleBgProductId({{ $prod->id }}, this.checked)">
                                            <span class="text-truncate fw-semibold">{{ $prod->name }}</span>
                                        </span>
                                        <span class="text-muted font-monospace flex-shrink-0" style="font-size: 0.7rem;">{{ $prod->sku }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light border rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">
                    <i class="fas fa-save me-1"></i>Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Breakdown -->
<div class="modal fade" id="benefitGroupBreakdownModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold mb-0" id="bgBreakdownTitle">Détails du groupe</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body p-4" id="bgBreakdownBody">
                <div class="text-center text-muted py-4">Chargement...</div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
let selectedBgProductIds = new Set();
let bgProdSearchTimer = null;

function escBgHtml(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function syncBgProductHiddenInputs() {
    const holder = document.getElementById('bgSelectedProductInputs');
    if (!holder) return;
    holder.innerHTML = '';
    selectedBgProductIds.forEach(id => {
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = 'product_ids[]';
        inp.value = String(id);
        holder.appendChild(inp);
    });
    updateBgCounts();
}

window.toggleBgProductId = function(id, checked) {
    const numId = Number(id);
    if (checked) {
        selectedBgProductIds.add(numId);
    } else {
        selectedBgProductIds.delete(numId);
    }
    syncBgProductHiddenInputs();
};

window.selectAllVisibleBgProducts = function(checked) {
    document.querySelectorAll('#bgProdsList .bg-prod-cb').forEach(cb => {
        cb.checked = checked;
        const numId = Number(cb.value);
        if (checked) selectedBgProductIds.add(numId);
        else selectedBgProductIds.delete(numId);
    });
    syncBgProductHiddenInputs();
};

window.debouncedBgProductSearch = function(query) {
    clearTimeout(bgProdSearchTimer);
    bgProdSearchTimer = setTimeout(() => fetchBgProducts(query), 220);
};

async function fetchBgProducts(query) {
    const listEl = document.getElementById('bgProdsList');
    if (!listEl) return;
    listEl.innerHTML = '<div class="text-center text-muted small py-3"><i class="fas fa-spinner fa-spin me-1"></i>Recherche...</div>';

    try {
        const res = await fetch(@json(route('reports.profitability.groups.search-products')) + '?q=' + encodeURIComponent(String(query || '').trim()), {
            headers: { 'Accept': 'application/json' }
        });
        const data = await res.json();
        const items = Array.isArray(data.products) ? data.products : [];
        if (items.length === 0) {
            listEl.innerHTML = '<div class="text-center text-muted small py-3">Aucun produit trouvé.</div>';
            return;
        }
        listEl.innerHTML = items.map(p => {
            const isChecked = selectedBgProductIds.has(Number(p.id)) ? 'checked' : '';
            const meta = [p.sku, p.brand, p.category].filter(Boolean).join(' · ');
            return `
                <label class="d-flex align-items-center justify-content-between gap-2 px-2 py-1 rounded-2 bg-white border small mb-0" style="cursor: pointer;">
                    <span class="d-flex align-items-center gap-2 min-w-0">
                        <input type="checkbox" value="${Number(p.id)}" class="form-check-input m-0 bg-prod-cb" ${isChecked} onchange="toggleBgProductId(${Number(p.id)}, this.checked)">
                        <span class="text-truncate fw-semibold">${escBgHtml(p.name)}</span>
                    </span>
                    <span class="text-muted font-monospace flex-shrink-0" style="font-size: 0.7rem;">${escBgHtml(meta)}</span>
                </label>
            `;
        }).join('');
    } catch (e) {
        listEl.innerHTML = '<div class="text-center text-danger small py-3">Erreur lors de la recherche.</div>';
    }
}

function filterBgList(containerId, query) {
    const q = String(query || '').trim().toLowerCase();
    document.querySelectorAll(`#${containerId} label`).forEach(lbl => {
        const hay = lbl.getAttribute('data-search') || '';
        lbl.classList.toggle('d-none', q !== '' && !hay.includes(q));
    });
}

function updateBgCounts() {
    document.getElementById('bgBrandCount').textContent = document.querySelectorAll('.bg-brand-cb:checked').length;
    document.getElementById('bgCatCount').textContent = document.querySelectorAll('.bg-cat-cb:checked').length;
    document.getElementById('bgProdCount').textContent = selectedBgProductIds.size;
}

window.openBenefitGroupModal = function(group = null) {
    const form = document.getElementById('benefitGroupForm');
    const methodInp = document.getElementById('benefitGroupMethod');
    const titleEl = document.getElementById('benefitGroupModalTitle');

    document.querySelectorAll('.bg-brand-cb, .bg-cat-cb, .bg-prod-cb').forEach(cb => cb.checked = false);
    selectedBgProductIds = new Set();
    const searchInp = document.getElementById('bgProdSearchInput');
    if (searchInp) searchInp.value = '';

    if (group && group.id) {
        titleEl.textContent = 'Modifier le groupe : ' + group.name;
        form.action = `/reports/profitability/groups/${group.id}`;
        methodInp.value = 'PUT';
        document.getElementById('bgName').value = group.name || '';
        document.getElementById('bgDescription').value = group.description || '';
        document.getElementById('bgColor').value = group.color || '#dc2626';

        (group.brand_ids || []).forEach(id => {
            const cb = document.querySelector(`.bg-brand-cb[value="${id}"]`);
            if (cb) cb.checked = true;
        });
        (group.category_ids || []).forEach(id => {
            const cb = document.querySelector(`.bg-cat-cb[value="${id}"]`);
            if (cb) cb.checked = true;
        });
        (group.product_ids || []).forEach(id => {
            selectedBgProductIds.add(Number(id));
        });
    } else {
        titleEl.textContent = 'Nouveau Groupe de Bénéfices';
        form.action = @json(route('reports.profitability.groups.store'));
        methodInp.value = 'POST';
        document.getElementById('bgName').value = '';
        document.getElementById('bgDescription').value = '';
        document.getElementById('bgColor').value = '#dc2626';
    }

    syncBgProductHiddenInputs();
    fetchBgProducts('');
    bootstrap.Modal.getOrCreateInstance(document.getElementById('benefitGroupModal')).show();
};

window.openGroupBreakdownModal = async function(groupId) {
    const body = document.getElementById('bgBreakdownBody');
    const title = document.getElementById('bgBreakdownTitle');
    body.innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin me-1"></i>Chargement...</div>';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('benefitGroupBreakdownModal')).show();

    const params = new URLSearchParams({
        start_date: @json($startDate->toDateString()),
        end_date: @json($endDate->toDateString()),
    });
    @if($storeId)
        params.set('store_id', @json((string) $storeId));
    @endif

    try {
        const res = await fetch(`/reports/profitability/groups/${groupId}?${params.toString()}`, {
            headers: { 'Accept': 'application/json' }
        });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error('Erreur de chargement.');

        title.textContent = data.group.name + ` (${data.group.matched_count} produits)`;
        if (!data.items || data.items.length === 0) {
            body.innerHTML = '<div class="text-center text-muted py-4">Aucune vente enregistrée sur cette période pour ce groupe.</div>';
            return;
        }

        const rowsHtml = data.items.map(it => `
            <tr>
                <td>
                    <div class="fw-semibold text-dark small">${it.name}</div>
                    <div class="text-muted font-monospace" style="font-size: 0.7rem;">${it.sku}</div>
                </td>
                <td class="text-center fw-bold tabular-nums">${it.units_sold}</td>
                <td class="text-end tabular-nums">${Number(it.revenue).toFixed(2)} DH</td>
                <td class="text-end tabular-nums text-muted">${Number(it.cost).toFixed(2)} DH</td>
                <td class="text-end tabular-nums">
                    <span class="badge" style="background:#000;color:#fff;">${it.profit >= 0 ? '+' : ''}${Number(it.profit).toFixed(2)} DH (${it.margin}%)</span>
                </td>
            </tr>
        `).join('');

        body.innerHTML = `
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-muted">
                            <th>Produit</th>
                            <th class="text-center">Qté</th>
                            <th class="text-end">CA</th>
                            <th class="text-end">Coût</th>
                            <th class="text-end">Bénéfice</th>
                        </tr>
                    </thead>
                    <tbody>${rowsHtml}</tbody>
                </table>
            </div>
        `;
    } catch (err) {
        body.innerHTML = `<div class="alert alert-danger mb-0">${err.message}</div>`;
    }
};
</script>
@endpush
@endsection
