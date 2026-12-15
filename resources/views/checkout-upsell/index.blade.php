@extends('layouts.app')

@section('title', 'Upsell Post-Checkout')

@push('styles')
<style>
.upsell-admin-hero {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 1.15rem 1.35rem;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    margin-bottom: 1rem;
}
.upsell-hero-icon {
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
.upsell-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}
.upsell-selected-row {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.7rem 0.85rem;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #ffffff;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.upsell-selected-row:hover {
    border-color: #cbd5e1;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
}
.upsell-thumb {
    width: 46px;
    height: 46px;
    border-radius: 10px;
    object-fit: contain;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    padding: 3px;
    flex-shrink: 0;
}
.upsell-search-result {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.6rem 0.75rem;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #f8fafc;
    transition: background 0.15s ease, border-color 0.15s ease;
}
.upsell-search-result:hover {
    background: #ffffff;
    border-color: #94a3b8;
}
</style>
@endpush

@section('content')
<div class="checkout-upsell-admin-page">
    <div class="upsell-admin-hero d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <div class="upsell-hero-icon">
                <i class="fas fa-wand-magic-sparkles"></i>
            </div>
            <div class="min-w-0">
                <h1 class="h5 fw-bold mb-0 text-dark">Propositions Post-Checkout (Upsell)</h1>
                <p class="text-muted small mb-0">
                    Gérez le nombre de produits intelligents (Smart) et sélectionnez vos produits personnalisés proposés après confirmation de commande.
                </p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-light text-dark border rounded-pill px-3 py-2 fw-semibold" id="upsellTotalPreviewBadge">
                <span id="previewSmartCount">{{ $smartCount }}</span> Smart + <span id="previewCustomCount">{{ $customCount }}</span> Personnalisé(s)
            </span>
        </div>
    </div>

    <form method="POST" action="{{ route('checkout-upsell.update') }}" id="checkoutUpsellForm">
        @csrf

        <div class="row g-3">
            {{-- Left Column: Counts & Rules --}}
            <div class="col-12 col-lg-5">
                <div class="upsell-card p-3 p-md-4 h-100">
                    <h2 class="h6 fw-bold text-dark mb-3 d-flex align-items-center gap-2">
                        <i class="fas fa-sliders text-secondary"></i>
                        <span>Paramètres d'affichage</span>
                    </h2>

                    <div class="form-check form-switch p-3 rounded-3 bg-light border mb-3 d-flex align-items-center justify-content-between">
                        <div>
                            <label class="form-check-label fw-bold text-dark d-block" for="checkout_upsell_enabled">
                                Activer les propositions après commande
                            </label>
                            <span class="text-muted small">Affiche la fenêtre de proposition sur la page de confirmation.</span>
                        </div>
                        <input class="form-check-input ms-3 flex-shrink-0" type="checkbox" role="switch"
                               id="checkout_upsell_enabled" name="checkout_upsell_enabled" value="1"
                               style="width: 2.6rem; height: 1.35rem;"
                               {{ $enabled ? 'checked' : '' }}>
                    </div>

                    <div class="mb-3">
                        <label for="checkout_upsell_smart_count" class="form-label fw-semibold small text-dark mb-1">
                            Nombre de produits intelligents (Smart)
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-brain text-primary"></i></span>
                            <input type="number" min="0" max="12" id="checkout_upsell_smart_count" name="checkout_upsell_smart_count"
                                   class="form-control fw-bold" value="{{ old('checkout_upsell_smart_count', $smartCount) }}" required>
                            <span class="input-group-text bg-light text-muted small">produits (0–12)</span>
                        </div>
                        <div class="form-text small">
                            Produits compatibles sélectionnés automatiquement selon la commande du client. Mettez <strong>0</strong> pour n'afficher que vos produits personnalisés.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="checkout_upsell_custom_count" class="form-label fw-semibold small text-dark mb-1">
                            Nombre de produits personnalisés à proposer
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-thumbtack text-danger"></i></span>
                            <input type="number" min="0" max="12" id="checkout_upsell_custom_count" name="checkout_upsell_custom_count"
                                   class="form-control fw-bold" value="{{ old('checkout_upsell_custom_count', $customCount) }}" required>
                            <span class="input-group-text bg-light text-muted small">produits (0–12)</span>
                        </div>
                        <div class="form-text small">
                            Nombre maximum de produits piochés dans votre liste personnalisée ci-contre (en évitant les doublons avec la commande).
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="checkout_upsell_order_mode" class="form-label fw-semibold small text-dark mb-1">
                            Ordre d'affichage
                        </label>
                        <select id="checkout_upsell_order_mode" name="checkout_upsell_order_mode" class="form-select">
                            <option value="smart_first" {{ $orderMode === 'smart_first' ? 'selected' : '' }}>
                                Produits intelligents (Smart) d'abord, puis personnalisés
                            </option>
                            <option value="custom_first" {{ $orderMode === 'custom_first' ? 'selected' : '' }}>
                                Produits personnalisés d'abord, puis intelligents (Smart)
                            </option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-dark w-100 rounded-pill fw-bold py-2.5">
                        <i class="fas fa-save me-1.5"></i> Enregistrer la configuration
                    </button>
                </div>
            </div>

            {{-- Right Column: Custom Products Selector --}}
            <div class="col-12 col-lg-7">
                <div class="upsell-card p-3 p-md-4 h-100">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div>
                            <h2 class="h6 fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                <i class="fas fa-boxes-stacked text-secondary"></i>
                                <span>Produits personnalisés sélectionnés</span>
                            </h2>
                            <span class="text-muted small">Ajoutez, réordonnez ou retirez les produits à proposer manuellement.</span>
                        </div>
                        <span class="badge bg-dark text-white rounded-pill px-2.5 py-1" id="selectedCustomTotalBadge">
                            {{ $customProducts->count() }} sélectionné(s)
                        </span>
                    </div>

                    {{-- Search Box to Add Products --}}
                    <div class="mb-3">
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" id="upsellProductSearchInput" class="form-control border-start-0 border-end-0"
                                   placeholder="Rechercher un produit par nom, marque, catégorie ou SKU..." autocomplete="off">
                            <button type="button" class="btn btn-light border border-start-0 text-muted d-none" id="upsellClearSearchBtn" title="Effacer">
                                <i class="fas fa-times"></i>
                            </button>
                            <button type="button" class="btn btn-outline-dark fw-semibold" id="upsellProductSearchBtn">
                                Rechercher
                            </button>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-1.5">
                            <span class="text-muted" style="font-size: 0.72rem;">Recherche instantanée par nom, SKU, marque ou catégorie.</span>
                            <span id="upsellAutoSaveStatus" class="small fw-semibold text-success d-none">
                                <i class="fas fa-check-circle me-1"></i>Enregistré automatiquement
                            </span>
                        </div>
                    </div>

                    {{-- Search Results Box --}}
                    <div id="upsellSearchResultsBox" class="mb-3 d-none">
                        <div class="d-flex align-items-center justify-content-between mb-1.5">
                            <span class="small fw-bold text-secondary">Résultats de recherche</span>
                            <button type="button" class="btn btn-link btn-sm text-muted p-0 text-decoration-none" id="upsellCloseSearchBtn">
                                Fermer
                            </button>
                        </div>
                        <div id="upsellSearchResultsList" class="d-flex flex-column gap-2" style="max-height: 240px; overflow-y: auto;"></div>
                    </div>

                    {{-- Selected Custom Products List --}}
                    <div id="upsellSelectedList" class="d-flex flex-column gap-2">
                        @forelse($customProducts as $prod)
                            <div class="upsell-selected-row" data-product-id="{{ $prod->id }}">
                                <input type="hidden" name="custom_product_ids[]" value="{{ $prod->id }}">
                                <img src="{{ $prod->thumbnail }}" alt="{{ $prod->name }}" class="upsell-thumb"
                                     onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';">
                                <div class="min-w-0 flex-grow-1">
                                    <div class="fw-semibold text-dark text-truncate small">{{ $prod->name }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">
                                        <span class="font-monospace">{{ $prod->sku ?: 'N/A' }}</span>
                                        &bull; <strong class="text-dark">{{ currency((float) $prod->active_price) }}</strong>
                                        &bull; <span class="{{ (int) $prod->stock > 0 ? 'text-success' : 'text-danger' }}">Stock : {{ (int) $prod->stock }}</span>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 upsell-move-up" title="Monter">
                                        <i class="fas fa-arrow-up"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 upsell-move-down" title="Descendre">
                                        <i class="fas fa-arrow-down"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 upsell-remove-btn" title="Retirer">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div id="upsellSelectedEmpty" class="text-center py-4 rounded-3 border bg-light text-muted small">
                                <i class="fas fa-box-open fs-4 mb-1.5 d-block opacity-50"></i>
                                Aucun produit personnalisé sélectionné. Utilisez la recherche ci-dessus pour en ajouter.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var smartInput = document.getElementById('checkout_upsell_smart_count');
    var customInput = document.getElementById('checkout_upsell_custom_count');
    var previewSmart = document.getElementById('previewSmartCount');
    var previewCustom = document.getElementById('previewCustomCount');

    function syncCountsPreview() {
        if (previewSmart && smartInput) previewSmart.textContent = Math.max(0, parseInt(smartInput.value || '0', 10));
        if (previewCustom && customInput) previewCustom.textContent = Math.max(0, parseInt(customInput.value || '0', 10));
    }
    if (smartInput) smartInput.addEventListener('input', syncCountsPreview);
    if (customInput) customInput.addEventListener('input', syncCountsPreview);

    var searchInput = document.getElementById('upsellProductSearchInput');
    var clearSearchBtn = document.getElementById('upsellClearSearchBtn');
    var searchBtn = document.getElementById('upsellProductSearchBtn');
    var resultsBox = document.getElementById('upsellSearchResultsBox');
    var resultsList = document.getElementById('upsellSearchResultsList');
    var closeSearchBtn = document.getElementById('upsellCloseSearchBtn');
    var selectedList = document.getElementById('upsellSelectedList');
    var totalBadge = document.getElementById('selectedCustomTotalBadge');
    var autoSaveStatus = document.getElementById('upsellAutoSaveStatus');
    var upsellForm = document.getElementById('upsellConfigForm');
    var fallbackThumb = '{{ asset('images/camera/cat_cameras.jpg') }}';

    var autoSaveTimer = null;
    function triggerAutoSave() {
        if (!upsellForm) return;
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(function () {
            if (autoSaveStatus) {
                autoSaveStatus.classList.remove('d-none', 'text-danger');
                autoSaveStatus.classList.add('text-muted');
                autoSaveStatus.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Enregistrement...';
            }
            fetch(upsellForm.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new FormData(upsellForm)
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (autoSaveStatus) {
                    if (data && data.success) {
                        autoSaveStatus.classList.remove('text-muted', 'text-danger');
                        autoSaveStatus.classList.add('text-success');
                        autoSaveStatus.innerHTML = '<i class="fas fa-check-circle me-1"></i>Enregistré automatiquement';
                        setTimeout(function () {
                            if (autoSaveStatus) autoSaveStatus.classList.add('d-none');
                        }, 2500);
                    } else {
                        autoSaveStatus.classList.remove('text-muted', 'text-success');
                        autoSaveStatus.classList.add('text-danger');
                        autoSaveStatus.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i>Erreur d\'enregistrement';
                    }
                }
            })
            .catch(function () {
                if (autoSaveStatus) {
                    autoSaveStatus.classList.remove('text-muted', 'text-success');
                    autoSaveStatus.classList.add('text-danger');
                    autoSaveStatus.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i>Erreur réseau';
                }
            });
        }, 120);
    }

    function updateSelectedCountBadge() {
        var count = selectedList ? selectedList.querySelectorAll('.upsell-selected-row').length : 0;
        if (totalBadge) totalBadge.textContent = count + ' sélectionné(s)';
        var emptyEl = document.getElementById('upsellSelectedEmpty');
        if (count > 0 && emptyEl) {
            emptyEl.remove();
        } else if (count === 0 && !emptyEl && selectedList) {
            selectedList.innerHTML = '<div id="upsellSelectedEmpty" class="text-center py-4 rounded-3 border bg-light text-muted small">' +
                '<i class="fas fa-box-open fs-4 mb-1.5 d-block opacity-50"></i>' +
                'Aucun produit personnalisé sélectionné. Utilisez la recherche ci-dessus pour en ajouter.</div>';
        }
    }

    function isAlreadySelected(pid) {
        return !!selectedList?.querySelector('.upsell-selected-row[data-product-id="' + pid + '"]');
    }

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str || '';
        return div.innerHTML;
    }

    function addProductToSelected(prod) {
        if (!selectedList || isAlreadySelected(prod.id)) return false;
        var row = document.createElement('div');
        row.className = 'upsell-selected-row';
        row.setAttribute('data-product-id', prod.id);
        row.innerHTML =
            '<input type="hidden" name="custom_product_ids[]" value="' + prod.id + '">' +
            '<img src="' + escapeHtml(prod.image) + '" alt="' + escapeHtml(prod.name) + '" class="upsell-thumb">' +
            '<div class="min-w-0 flex-grow-1">' +
                '<div class="fw-semibold text-dark text-truncate small">' + escapeHtml(prod.name) + '</div>' +
                '<div class="text-muted" style="font-size: 0.74rem;">' +
                    '<span class="font-monospace">' + escapeHtml(prod.sku) + '</span>' +
                    ' &bull; <strong class="text-dark">' + escapeHtml(prod.price_formatted) + '</strong>' +
                    ' &bull; <span class="' + (prod.stock > 0 ? 'text-success' : 'text-danger') + '">Stock : ' + prod.stock + '</span>' +
                '</div>' +
            '</div>' +
            '<div class="d-flex align-items-center gap-1 flex-shrink-0">' +
                '<button type="button" class="btn btn-sm btn-light border rounded-pill px-2 upsell-move-up" title="Monter"><i class="fas fa-arrow-up"></i></button>' +
                '<button type="button" class="btn btn-sm btn-light border rounded-pill px-2 upsell-move-down" title="Descendre"><i class="fas fa-arrow-down"></i></button>' +
                '<button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 upsell-remove-btn" title="Retirer"><i class="fas fa-trash-alt"></i></button>' +
            '</div>';
        var imgEl = row.querySelector('img');
        if (imgEl) {
            imgEl.onerror = function () { this.onerror = null; this.src = fallbackThumb; };
        }
        selectedList.appendChild(row);
        updateSelectedCountBadge();

        // Automatically bump custom_count if it was 0 so the admin's selection takes effect immediately
        if (customInput && parseInt(customInput.value || '0', 10) === 0) {
            customInput.value = '1';
            syncCountsPreview();
        }
        triggerAutoSave();
        return true;
    }

    var activeSearchController = null;
    var searchDebounceTimer = null;

    function syncSearchButtonState(productId, added) {
        if (!resultsList) return;
        var resultRow = resultsList.querySelector('.upsell-search-result[data-product-id="' + productId + '"]');
        if (!resultRow) return;
        var btn = resultRow.querySelector('.upsell-add-result-btn');
        if (!btn) return;
        if (added) {
            btn.disabled = true;
            btn.className = 'btn btn-sm btn-success rounded-pill px-3 fw-semibold flex-shrink-0 upsell-add-result-btn';
            btn.innerHTML = '<i class="fas fa-check me-1"></i>Ajouté';
        } else {
            btn.disabled = false;
            btn.className = 'btn btn-sm btn-dark rounded-pill px-3 fw-semibold flex-shrink-0 upsell-add-result-btn';
            btn.innerHTML = '<i class="fas fa-plus me-1"></i>Ajouter';
        }
    }

    function runProductSearch() {
        if (!searchInput || !resultsBox || !resultsList) return;
        var q = searchInput.value.trim();

        if (activeSearchController) {
            activeSearchController.abort();
        }
        activeSearchController = typeof AbortController !== 'undefined' ? new AbortController() : null;

        resultsBox.classList.remove('d-none');
        resultsList.innerHTML = '<div class="text-center py-3 text-muted small"><i class="fas fa-spinner fa-spin me-1"></i> Recherche...</div>';

        fetch('{{ route("checkout-upsell.search-products") }}?q=' + encodeURIComponent(q), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store',
            signal: activeSearchController ? activeSearchController.signal : undefined
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            var items = data.products || [];
            if (items.length === 0) {
                resultsList.innerHTML = '<div class="text-center py-3 text-muted small">Aucun produit actif trouvé pour « ' + escapeHtml(q) + ' ».</div>';
                return;
            }
            resultsList.innerHTML = '';
            items.forEach(function (prod) {
                var added = isAlreadySelected(prod.id);
                var itemEl = document.createElement('div');
                itemEl.className = 'upsell-search-result';
                itemEl.setAttribute('data-product-id', prod.id);
                itemEl.innerHTML =
                    '<img src="' + escapeHtml(prod.image) + '" alt="' + escapeHtml(prod.name) + '" class="upsell-thumb">' +
                    '<div class="min-w-0 flex-grow-1">' +
                        '<div class="fw-semibold text-dark text-truncate small">' + escapeHtml(prod.name) + '</div>' +
                        '<div class="text-muted" style="font-size: 0.74rem;">' +
                            '<span class="font-monospace">' + escapeHtml(prod.sku) + '</span> &bull; ' +
                            '<strong class="text-dark">' + escapeHtml(prod.price_formatted) + '</strong> &bull; ' +
                            '<span class="' + (prod.stock > 0 ? 'text-success' : 'text-danger') + '">Stock : ' + prod.stock + '</span>' +
                        '</div>' +
                    '</div>' +
                    '<button type="button" ' + (added ? 'disabled ' : '') + 'class="btn btn-sm ' + (added ? 'btn-success' : 'btn-dark') + ' rounded-pill px-3 fw-semibold flex-shrink-0 upsell-add-result-btn">' +
                        (added ? '<i class="fas fa-check me-1"></i>Ajouté' : '<i class="fas fa-plus me-1"></i>Ajouter') +
                    '</button>';

                var imgEl = itemEl.querySelector('img');
                if (imgEl) {
                    imgEl.onerror = function () { this.onerror = null; this.src = fallbackThumb; };
                }

                var btn = itemEl.querySelector('.upsell-add-result-btn');
                if (btn) {
                    btn.addEventListener('click', function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        if (isAlreadySelected(prod.id)) return;
                        addProductToSelected(prod);
                        syncSearchButtonState(prod.id, true);
                    });
                }
                resultsList.appendChild(itemEl);
            });
        })
        .catch(function (err) {
            if (err && err.name === 'AbortError') return;
            resultsList.innerHTML = '<div class="text-center py-3 text-danger small">Erreur lors de la recherche.</div>';
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            if (clearSearchBtn) clearSearchBtn.classList.toggle('d-none', !searchInput.value);
            clearTimeout(searchDebounceTimer);
            searchDebounceTimer = setTimeout(runProductSearch, 220);
        });
        searchInput.addEventListener('focus', function () {
            if (resultsBox && resultsBox.classList.contains('d-none')) {
                runProductSearch();
            }
        });
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(searchDebounceTimer);
                runProductSearch();
            }
        });
    }
    if (clearSearchBtn && searchInput) {
        clearSearchBtn.addEventListener('click', function () {
            searchInput.value = '';
            clearSearchBtn.classList.add('d-none');
            runProductSearch();
            searchInput.focus();
        });
    }
    if (searchBtn) searchBtn.addEventListener('click', function () {
        clearTimeout(searchDebounceTimer);
        runProductSearch();
    });
    if (closeSearchBtn) {
        closeSearchBtn.addEventListener('click', function () {
            if (resultsBox) resultsBox.classList.add('d-none');
        });
    }

    if (selectedList) {
        selectedList.addEventListener('click', function (e) {
            var removeBtn = e.target.closest('.upsell-remove-btn');
            if (removeBtn) {
                var row = removeBtn.closest('.upsell-selected-row');
                var removedId = row ? row.getAttribute('data-product-id') : null;
                if (row) row.remove();
                updateSelectedCountBadge();
                if (removedId) syncSearchButtonState(removedId, false);
                triggerAutoSave();
                return;
            }
            var upBtn = e.target.closest('.upsell-move-up');
            if (upBtn) {
                var rowUp = upBtn.closest('.upsell-selected-row');
                if (rowUp && rowUp.previousElementSibling && rowUp.previousElementSibling.classList.contains('upsell-selected-row')) {
                    selectedList.insertBefore(rowUp, rowUp.previousElementSibling);
                    triggerAutoSave();
                }
                return;
            }
            var downBtn = e.target.closest('.upsell-move-down');
            if (downBtn) {
                var rowDown = downBtn.closest('.upsell-selected-row');
                if (rowDown && rowDown.nextElementSibling && rowDown.nextElementSibling.classList.contains('upsell-selected-row')) {
                    selectedList.insertBefore(rowDown.nextElementSibling, rowDown);
                    triggerAutoSave();
                }
            }
        });
    }
})();
</script>
@endpush
