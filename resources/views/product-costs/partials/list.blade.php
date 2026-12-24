@if($products->isEmpty())
    <div class="pcost-empty-state text-center py-5 px-3">
        <div class="pcost-empty-icon mx-auto mb-3">
            <i class="fas fa-box-open"></i>
        </div>
        <h6 class="fw-bold text-dark mb-1">Aucun produit trouvé</h6>
        <p class="text-muted small mb-0">Essayez un autre mot-clé, code SKU, marque ou filtre.</p>
    </div>
@else
    <div class="pcost-rows-wrap">
        @foreach($products as $product)
            @php
                $hasVariants = $product->variants->isNotEmpty();
                $batches = $product->stockBatches ?? collect();
                $hasBatches = $batches->isNotEmpty();
                $totalAvailableFromBatches = (int) $batches->sum('remaining_quantity');
                $hasUnpricedBatch = $hasBatches && $batches->contains(fn ($b) => (float) $b->unit_cost <= 0);
                $isComplete = !$hasUnpricedBatch && ($hasVariants
                    ? $product->variants->every(fn ($v) => $v->cost_price !== null && (float) $v->cost_price > 0)
                    : ($product->cost_price !== null && (float) $product->cost_price > 0));
                $thumbUrl = $product->thumbnail;
                $cleanTitle = html_entity_decode((string) $product->name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $batchesByVariant = $hasVariants ? $batches->groupBy(fn ($b) => (int) ($b->variant_id ?: 0)) : collect();
            @endphp

            <div class="pcost-item-card {{ $isComplete ? 'is-complete' : 'is-missing' }}"
                 id="pcost-card-{{ $product->id }}"
                 data-product-id="{{ $product->id }}"
                 data-has-variants="{{ $hasVariants ? '1' : '0' }}"
                 data-has-batches="{{ $hasBatches ? '1' : '0' }}">

                <div class="pcost-item-main">
                    {{-- Product Identity (Thumbnail + Title + SKU + Brand/Category + Total Available) --}}
                    <div class="pcost-identity">
                        <img src="{{ $thumbUrl }}"
                             alt="{{ $cleanTitle }}"
                             class="pcost-thumb"
                             loading="lazy"
                             onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';">

                        <div class="min-w-0 flex-grow-1">
                            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                <span class="pcost-status-pill {{ $isComplete ? 'is-ok' : 'is-todo' }}" id="pcost-badge-{{ $product->id }}">
                                    @if($isComplete)
                                        <i class="fas fa-check-circle"></i> <span>Renseigné</span>
                                    @else
                                        <i class="fas fa-clock"></i> <span>À renseigner</span>
                                    @endif
                                </span>

                                @if(!empty($product->sku))
                                    <span class="pcost-sku-chip">{{ $product->sku }}</span>
                                @endif

                                @if($hasVariants)
                                    <span class="pcost-arrivage-summary-chip">
                                        <i class="fas fa-code-branch"></i>
                                        <span>{{ $product->variants->count() }} variantes</span>
                                    </span>
                                @endif

                                @if($hasBatches)
                                    <span class="pcost-arrivage-summary-chip">
                                        <i class="fas fa-truck-ramp-box"></i>
                                        <span>{{ $batches->count() }} {{ $batches->count() > 1 ? 'arrivages' : 'arrivage' }}</span>
                                        <span>•</span>
                                        <strong>{{ $totalAvailableFromBatches }} dispo</strong>
                                    </span>
                                @else
                                    <span class="pcost-arrivage-summary-chip is-muted">
                                        <i class="fas fa-box"></i> <span>0 arrivage en stock</span>
                                    </span>
                                @endif

                                @if($product->brand?->name)
                                    <span class="pcost-meta-chip"><i class="fas fa-tag"></i> {{ $product->brand->name }}</span>
                                @endif

                                @if($product->productCategory?->name)
                                    <span class="pcost-meta-chip"><i class="fas fa-folder"></i> {{ $product->productCategory->name }}</span>
                                @endif
                            </div>

                            <div class="pcost-title" title="{{ $cleanTitle }}">{{ $cleanTitle }}</div>
                        </div>
                    </div>

                    {{-- Right Summary / Actions --}}
                    <div class="pcost-entry-side">
                        @if($hasVariants)
                            <div class="d-flex align-items-center justify-content-end gap-2 flex-wrap">
                                @if($hasBatches)
                                    <div class="text-end me-1">
                                        <div class="text-muted" style="font-size: 0.68rem; font-weight: 600;">Coût moyen actif</div>
                                        <div class="fw-bold text-dark" style="font-size: 0.92rem; font-variant-numeric: tabular-nums;" id="pcost-avg-cost-{{ $product->id }}">
                                            {{ ($product->cost_price !== null && (float) $product->cost_price > 0) ? number_format((float) $product->cost_price, 2, '.', ' ') . ' DH' : 'Non défini' }}
                                        </div>
                                    </div>
                                @endif
                                @if($product->variants->count() > 1)
                                    <button type="button"
                                            class="btn btn-sm pcost-copy-variants-btn"
                                            onclick="copyFirstVariantCost({{ $product->id }})"
                                            title="Appliquer le 1er coût saisi à toutes les variantes">
                                        <i class="fas fa-clone me-1"></i>Même coût partout
                                    </button>
                                @endif
                                <button type="button"
                                        class="btn pcost-save-btn"
                                        id="pcost-save-btn-{{ $product->id }}"
                                        data-product-id="{{ $product->id }}"
                                        onclick="saveSingleProductCost({{ $product->id }})">
                                    <i class="fas fa-check-double"></i>
                                    <span>Enregistrer ({{ $product->variants->count() }})</span>
                                </button>
                            </div>
                        @elseif($hasBatches)
                            <div class="d-flex align-items-center justify-content-end gap-2.5 flex-wrap">
                                <div class="text-end">
                                    <div class="text-muted" style="font-size: 0.68rem; font-weight: 600;">Coût moyen actif</div>
                                    <div class="fw-bold text-dark" style="font-size: 0.92rem; font-variant-numeric: tabular-nums;" id="pcost-avg-cost-{{ $product->id }}">
                                        {{ ($product->cost_price !== null && (float) $product->cost_price > 0) ? number_format((float) $product->cost_price, 2, '.', ' ') . ' DH' : 'Non défini' }}
                                    </div>
                                </div>

                                @if($batches->count() > 1)
                                    <button type="button"
                                            class="btn pcost-save-btn"
                                            id="pcost-save-btn-{{ $product->id }}"
                                            data-product-id="{{ $product->id }}"
                                            onclick="saveSingleProductCost({{ $product->id }})">
                                        <i class="fas fa-check-double"></i>
                                        <span>Enregistrer tout</span>
                                    </button>
                                @endif
                            </div>
                        @else
                            <div class="pcost-input-row">
                                <div class="input-group pcost-input-group">
                                    <input type="number"
                                           step="0.01"
                                           min="0"
                                           inputmode="decimal"
                                           class="form-control pcost-number-input pcost-catalog-input"
                                           id="pcost-input-{{ $product->id }}"
                                           data-product-id="{{ $product->id }}"
                                           data-initial="{{ $product->cost_price !== null ? number_format((float) $product->cost_price, 2, '.', '') : '' }}"
                                           value="{{ $product->cost_price !== null ? number_format((float) $product->cost_price, 2, '.', '') : '' }}"
                                           placeholder="0.00"
                                           aria-label="Coût d'achat pour {{ $cleanTitle }}">
                                    <span class="input-group-text pcost-currency-addon">DH</span>
                                </div>

                                <button type="button"
                                        class="btn pcost-save-btn"
                                        id="pcost-save-btn-{{ $product->id }}"
                                        data-product-id="{{ $product->id }}"
                                        onclick="saveSingleProductCost({{ $product->id }})">
                                    <i class="fas fa-check"></i>
                                    <span>Enregistrer</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                @if($hasVariants)
                    {{-- Per-Variant Cost & Arrivage Management --}}
                    <div class="pcost-variants-list">
                        @foreach($product->variants as $variant)
                            @php
                                $cleanVarName = html_entity_decode((string) $variant->name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                                $varBatches = $batchesByVariant->get((int) $variant->id, collect());
                                $varHasBatches = $varBatches->isNotEmpty();
                                $varAvail = $varHasBatches ? (int) $varBatches->sum('remaining_quantity') : (int) ($variant->stock ?? 0);
                                $varHasUnpriced = $varHasBatches && $varBatches->contains(fn ($b) => (float) $b->unit_cost <= 0);
                                $varComplete = !$varHasUnpriced && ($variant->cost_price !== null && (float) $variant->cost_price > 0);
                            @endphp
                            <div class="pcost-variant-card {{ $varComplete ? 'is-complete' : 'is-missing' }}"
                                 id="pcost-variant-card-{{ $variant->id }}">
                                <div class="pcost-variant-card-header">
                                    <div class="d-flex align-items-center gap-2 flex-wrap min-w-0">
                                        <span class="pcost-status-pill {{ $varComplete ? 'is-ok' : 'is-todo' }}"
                                              id="pcost-variant-badge-{{ $variant->id }}">
                                            @if($varComplete)
                                                <i class="fas fa-check-circle"></i> <span>Renseigné</span>
                                            @else
                                                <i class="fas fa-clock"></i> <span>À renseigner</span>
                                            @endif
                                        </span>
                                        <span class="pcost-variant-name">{{ $cleanVarName }}</span>
                                        @if(!empty($variant->sku))
                                            <span class="pcost-sku-chip">{{ $variant->sku }}</span>
                                        @endif
                                        <span class="pcost-avail-pill {{ $varAvail > 0 ? 'has-stock' : 'no-stock' }}">
                                            <strong>{{ $varAvail }} en stock</strong>
                                        </span>
                                        @if($varHasBatches)
                                            <span class="pcost-meta-chip">
                                                <i class="fas fa-layer-group"></i> {{ $varBatches->count() }} {{ $varBatches->count() > 1 ? 'arrivages' : 'arrivage' }}
                                            </span>
                                        @endif
                                    </div>

                                    @if(!$varHasBatches)
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="input-group pcost-input-group pcost-variant-input-group">
                                                <input type="number"
                                                       step="0.01"
                                                       min="0"
                                                       inputmode="decimal"
                                                       class="form-control pcost-number-input pcost-variant-input pcost-variant-primary-input"
                                                       data-product-id="{{ $product->id }}"
                                                       data-variant-id="{{ $variant->id }}"
                                                       data-initial="{{ $variant->cost_price !== null ? number_format((float) $variant->cost_price, 2, '.', '') : '' }}"
                                                       value="{{ $variant->cost_price !== null ? number_format((float) $variant->cost_price, 2, '.', '') : '' }}"
                                                       placeholder="0.00"
                                                       aria-label="Coût d'achat variante {{ $cleanVarName }}">
                                                <span class="input-group-text pcost-currency-addon">DH</span>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                @if($varHasBatches)
                                    <div class="pcost-variant-batches">
                                        @foreach($varBatches as $batch)
                                            @if($loop->index === 1)
                                                @php
                                                    $varOlderUnpriced = $varBatches->slice(1)->filter(fn ($b) => (float) $b->unit_cost <= 0)->count();
                                                @endphp
                                                <div class="pcost-older-toggle-row">
                                                    <button type="button"
                                                            class="pcost-toggle-batches-btn"
                                                            id="pcost-toggle-batches-v-{{ $variant->id }}"
                                                            data-total-count="{{ $varBatches->count() }}"
                                                            onclick="toggleOlderBatches('v-{{ $variant->id }}')"
                                                            aria-expanded="false"
                                                            aria-controls="pcost-older-batches-v-{{ $variant->id }}">
                                                        <i class="fas fa-layer-group"></i>
                                                        <span class="pcost-toggle-label">Voir tous les arrivages et stocks ({{ $varBatches->count() }})</span>
                                                        @if($varOlderUnpriced > 0)
                                                            <span class="pcost-older-todo-pill">{{ $varOlderUnpriced }} à renseigner</span>
                                                        @endif
                                                        <i class="fas fa-chevron-down pcost-toggle-chevron"></i>
                                                    </button>
                                                </div>
                                                <div class="pcost-older-batches d-none" id="pcost-older-batches-v-{{ $variant->id }}">
                                            @endif

                                            @include('product-costs.partials.batch-row', [
                                                'batch' => $batch,
                                                'product' => $product,
                                                'isLatest' => ($loop->first && $varBatches->count() > 1),
                                                'isVariantPrimary' => $loop->first,
                                                'hideVariantChip' => true,
                                            ])

                                            @if($loop->last && $varBatches->count() > 1)
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach

                        @if($batchesByVariant->has(0))
                            @php $unassignedBatches = $batchesByVariant->get(0); @endphp
                            <div class="pcost-variant-card">
                                <div class="pcost-variant-card-header">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="pcost-variant-name text-muted">Arrivages sans variante assignée</span>
                                        <span class="pcost-meta-chip">{{ $unassignedBatches->count() }} {{ $unassignedBatches->count() > 1 ? 'lots' : 'lot' }}</span>
                                    </div>
                                </div>
                                <div class="pcost-variant-batches">
                                    @foreach($unassignedBatches as $batch)
                                        @include('product-costs.partials.batch-row', [
                                            'batch' => $batch,
                                            'product' => $product,
                                            'isLatest' => false,
                                            'isVariantPrimary' => false,
                                            'hideVariantChip' => true,
                                        ])
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @elseif($hasBatches)
                    {{-- Simple Product Per-Arrivage List: Latest Arrivage shown by default; older arrivages behind toggle button --}}
                    <div class="pcost-batches-list">
                        @foreach($batches as $batch)
                            @if($loop->index === 1)
                                @php
                                    $olderUnpricedCount = $batches->slice(1)->filter(fn ($b) => (float) $b->unit_cost <= 0)->count();
                                @endphp
                                <div class="pcost-older-toggle-row">
                                    <button type="button"
                                            class="pcost-toggle-batches-btn"
                                            id="pcost-toggle-batches-{{ $product->id }}"
                                            data-total-count="{{ $batches->count() }}"
                                            onclick="toggleOlderBatches('{{ $product->id }}')"
                                            aria-expanded="false"
                                            aria-controls="pcost-older-batches-{{ $product->id }}">
                                        <i class="fas fa-layer-group"></i>
                                        <span class="pcost-toggle-label">Voir tous les arrivages et stocks ({{ $batches->count() }})</span>
                                        @if($olderUnpricedCount > 0)
                                            <span class="pcost-older-todo-pill">{{ $olderUnpricedCount }} à renseigner</span>
                                        @endif
                                        <i class="fas fa-chevron-down pcost-toggle-chevron"></i>
                                    </button>
                                </div>
                                <div class="pcost-older-batches d-none" id="pcost-older-batches-{{ $product->id }}">
                            @endif

                            @include('product-costs.partials.batch-row', [
                                'batch' => $batch,
                                'product' => $product,
                                'isLatest' => ($loop->first && $batches->count() > 1),
                                'isVariantPrimary' => false,
                                'hideVariantChip' => false,
                            ])

                            @if($loop->last && $batches->count() > 1)
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    @if($products->hasPages())
        <div class="pcost-pagination-wrap d-flex align-items-center justify-content-between flex-wrap gap-2 pt-3 mt-3 border-top">
            <div class="small text-muted">
                Affichage de <strong>{{ $products->firstItem() }}</strong> à <strong>{{ $products->lastItem() }}</strong> sur <strong>{{ $products->total() }}</strong> produits
            </div>
            <div class="pcost-pagination-links">
                {{ $products->links() }}
            </div>
        </div>
    @endif
@endif
