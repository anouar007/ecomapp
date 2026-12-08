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

                    {{-- Right Summary / Fallback Cost Input --}}
                    <div class="pcost-entry-side">
                        @if($hasBatches)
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
                        @elseif(!$hasVariants)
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
                        @else
                            <div class="d-flex align-items-center justify-content-end gap-2 flex-wrap">
                                @if($product->variants->count() > 1)
                                    <button type="button"
                                            class="btn btn-sm pcost-copy-variants-btn"
                                            onclick="copyFirstVariantCost({{ $product->id }})"
                                            title="Copier le 1er coût sur toutes les variantes">
                                        <i class="fas fa-clone me-1"></i>Même coût partout
                                    </button>
                                @endif
                                <button type="button"
                                        class="btn pcost-save-btn"
                                        id="pcost-save-btn-{{ $product->id }}"
                                        data-product-id="{{ $product->id }}"
                                        onclick="saveSingleProductCost({{ $product->id }})">
                                    <i class="fas fa-check"></i>
                                    <span>Enregistrer ({{ $product->variants->count() }})</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Per-Arrivage (StockBatch) List: Reference, Date, Quantity Available, and Editable Cost --}}
                @if($hasBatches)
                    <div class="pcost-batches-list">
                        @foreach($batches as $batch)
                            @php
                                $remQty = (int) $batch->remaining_quantity;
                                $initQty = (int) $batch->initial_quantity;
                                $bCost = (float) $batch->unit_cost;
                                $fifoLabel = match($batch->status) {
                                    'selling' => 'En vente FIFO',
                                    'active' => 'Prochain FIFO',
                                    'waiting' => 'En file',
                                    'sold_out' => 'Épuisé',
                                    default => ucfirst((string) $batch->status),
                                };
                                $fifoTone = match($batch->status) {
                                    'selling', 'active' => 'is-active-fifo',
                                    'waiting' => 'is-waiting-fifo',
                                    'sold_out' => 'is-soldout-fifo',
                                    default => 'is-waiting-fifo',
                                };
                            @endphp
                            <div class="pcost-batch-row {{ $remQty <= 0 ? 'is-depleted' : '' }} {{ $bCost <= 0 ? 'is-unpriced' : '' }}"
                                 id="pcost-batch-row-{{ $batch->id }}">
                                <div class="pcost-batch-meta min-w-0">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="pcost-batch-ref">
                                            <i class="fas fa-layer-group text-muted me-1"></i>{{ $batch->reference ?: ('LOT #' . $batch->id) }}
                                        </span>
                                        <span class="pcost-fifo-tag {{ $fifoTone }}">{{ $fifoLabel }}</span>
                                        @if($batch->variant?->name)
                                            <span class="pcost-sku-chip">{{ html_entity_decode((string) $batch->variant->name, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</span>
                                        @endif
                                        @if($batch->arrived_at)
                                            <span class="text-muted" style="font-size: 0.73rem;">
                                                <i class="far fa-calendar me-1"></i>{{ $batch->arrived_at->format('d/m/Y') }}
                                            </span>
                                        @endif
                                        @if($batch->store?->name)
                                            <span class="text-muted" style="font-size: 0.73rem;">
                                                <i class="fas fa-warehouse me-1"></i>{{ $batch->store->name }}
                                            </span>
                                        @endif
                                        @if(!empty($batch->supplier_name))
                                            <span class="text-muted" style="font-size: 0.73rem;">
                                                <i class="fas fa-building me-1"></i>{{ $batch->supplier_name }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="pcost-batch-controls">
                                    {{-- Quantity Available from this Arrivage --}}
                                    <span class="pcost-avail-pill {{ $remQty > 0 ? 'has-stock' : 'no-stock' }}"
                                          title="Quantité disponible sur la quantité initiale reçue dans cet arrivage">
                                        <strong>{{ $remQty }} dispo</strong>
                                        <span class="opacity-75">/ {{ $initQty }}</span>
                                    </span>

                                    {{-- Coût d'Achat of this Arrivage --}}
                                    <div class="input-group pcost-input-group pcost-batch-input-group">
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               inputmode="decimal"
                                               class="form-control pcost-number-input pcost-batch-input"
                                               id="pcost-batch-input-{{ $batch->id }}"
                                               data-product-id="{{ $product->id }}"
                                               data-batch-id="{{ $batch->id }}"
                                               data-initial="{{ $bCost > 0 ? number_format($bCost, 2, '.', '') : '' }}"
                                               value="{{ $bCost > 0 ? number_format($bCost, 2, '.', '') : '' }}"
                                               placeholder="Coût..."
                                               aria-label="Coût d'achat arrivage {{ $batch->reference }}">
                                        <span class="input-group-text pcost-currency-addon">DH</span>
                                    </div>

                                    <button type="button"
                                            class="btn pcost-batch-save-btn"
                                            id="pcost-batch-save-{{ $batch->id }}"
                                            onclick="saveSingleBatchCost({{ $batch->id }}, {{ $product->id }})"
                                            title="Enregistrer le coût de cet arrivage">
                                        <i class="fas fa-check"></i>
                                        <span class="d-none d-sm-inline">OK</span>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @elseif($hasVariants)
                    {{-- Fallback Per-Variant Cost Inputs when product has 0 arrivages --}}
                    <div class="pcost-variants-box">
                        @foreach($product->variants as $variant)
                            @php
                                $cleanVarName = html_entity_decode((string) $variant->name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                            @endphp
                            <div class="pcost-variant-row">
                                <div class="min-w-0">
                                    <span class="fw-semibold text-dark" style="font-size: 0.83rem;">{{ $cleanVarName }}</span>
                                    @if(!empty($variant->sku))
                                        <span class="pcost-sku-chip ms-1">{{ $variant->sku }}</span>
                                    @endif
                                </div>
                                <div class="input-group pcost-input-group pcost-variant-input-group">
                                    <input type="number"
                                           step="0.01"
                                           min="0"
                                           inputmode="decimal"
                                           class="form-control pcost-number-input pcost-variant-input"
                                           data-product-id="{{ $product->id }}"
                                           data-variant-id="{{ $variant->id }}"
                                           data-initial="{{ $variant->cost_price !== null ? number_format((float) $variant->cost_price, 2, '.', '') : '' }}"
                                           value="{{ $variant->cost_price !== null ? number_format((float) $variant->cost_price, 2, '.', '') : '' }}"
                                           placeholder="0.00"
                                           aria-label="Coût d'achat variante {{ $cleanVarName }}">
                                    <span class="input-group-text pcost-currency-addon">DH</span>
                                </div>
                            </div>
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
