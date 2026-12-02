@php
    $selectedStoreId = $selectedStoreId ?? null;
    $selectedStore = $selectedStore ?? null;
    $stores = $stores ?? collect();

    if ($selectedStoreId) {
        $activeStoreRecord = $product->storeStocks->firstWhere('store_id', $selectedStoreId);
        $stock = (int) ($activeStoreRecord->quantity ?? 0);
        $threshold = (int) ($activeStoreRecord->min_quantity ?? 2);
        $storeLocation = $activeStoreRecord->location_code ?? null;
    } else {
        $stock = (int) ($product->stock ?? 0);
        $threshold = (int) ($product->low_stock_threshold ?? $product->min_stock ?? 10);
        $storeLocation = null;
    }

    $isTracked = (bool) $product->track_inventory;

    if (!$isTracked) {
        $statusClass = 'secondary';
        $statusLabel = 'Non suivi';
        $statusDot = 'dot-gray';
        $barColor = '#94a3b8';
        $percent = 0;
    } elseif ($stock <= 0) {
        $statusClass = 'danger';
        $statusLabel = 'Rupture';
        $statusDot = 'dot-red';
        $barColor = '#ef4444';
        $percent = 0;
    } elseif ($stock <= $threshold) {
        $statusClass = 'warning';
        $statusLabel = 'Faible';
        $statusDot = 'dot-amber';
        $barColor = '#f59e0b';
        $percent = max(12, min(100, ($stock / max(1, $threshold * 2)) * 100));
    } else {
        $statusClass = 'success';
        $statusLabel = 'En stock';
        $statusDot = 'dot-green';
        $barColor = '#10b981';
        $percent = min(100, ($stock / max(1, $threshold * 3)) * 100);
    }

    $daysText = '—';
    $badgeType = 'secondary';
    if ($isTracked && $stock > 0 && ($product->sold_last_30_days ?? 0) > 0) {
        $dailyVelocity = $product->sold_last_30_days / 30;
        $daysCalc = round($stock / $dailyVelocity);
        if ($daysCalc > 365) {
            $daysText = '> 1 an';
            $badgeType = 'success';
        } elseif ($daysCalc > 30) {
            $daysText = $daysCalc . ' j';
            $badgeType = 'success';
        } elseif ($daysCalc > 7) {
            $daysText = $daysCalc . ' j';
            $badgeType = 'warning';
        } else {
            $daysText = $daysCalc . ' j';
            $badgeType = 'danger';
        }
    } elseif ($isTracked && $stock <= 0) {
        $daysText = '0 j';
        $badgeType = 'danger';
    }

    $canManageCost = auth()->check() && (auth()->user()->hasRole('Admin') || auth()->user()->can('view_profitability'));
    $isAdmin = $canManageCost;
    $stockVal = ($canManageCost && $isTracked && $product->cost_price !== null && (float) $product->cost_price > 0)
        ? ($stock * (float) $product->cost_price)
        : null;
    $sellingPriceMob = (float) ($product->active_price ?? $product->price ?? 0);
    $unitBenefitMob = ($canManageCost && $product->cost_price !== null && (float) $product->cost_price > 0)
        ? round($sellingPriceMob - (float) $product->cost_price, 2)
        : null;
    $marginPctMob = ($unitBenefitMob !== null && $sellingPriceMob > 0)
        ? round(($unitBenefitMob / $sellingPriceMob) * 100, 1)
        : null;
@endphp

<div class="mobile-inventory-card my-2 p-3 bg-white border rounded-3 shadow-sm" id="mobile-inventory-card-{{ $product->id }}">
    <!-- Main Info Row -->
    <div class="d-flex align-items-start gap-2">
        <div class="mobile-inv-avatar flex-shrink-0" style="width: 48px; height: 48px; border-radius: 10px; border: 1px solid #e2e8f0; overflow: hidden; background: #f8fafc;">
            <img src="{{ $product->thumbnail }}"
                 alt="{{ $product->name }}"
                 loading="lazy"
                 style="width: 100%; height: 100%; object-fit: cover;"
                 onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';">
        </div>

        <div class="min-w-0 flex-grow-1">
            <a href="{{ route('products.edit', $product) }}" class="fw-bold text-dark text-decoration-none d-block text-truncate" style="font-size: 0.88rem; line-height: 1.3;" title="{{ $product->name }}">
                {{ $product->name }}
            </a>
            <div class="d-flex align-items-center gap-1.5 flex-wrap mt-0.5">
                <span class="badge bg-light text-secondary border font-monospace px-1.5 py-0.5" style="font-size: 0.64rem;">
                    {{ $product->sku ?? 'SANS-SKU' }}
                </span>
                @if($storeLocation)
                    <span class="badge bg-info-subtle text-info border border-info-subtle font-monospace px-1.5 py-0.5" style="font-size: 0.64rem;">
                        <i class="fas fa-map-pin me-0.5"></i>{{ $storeLocation }}
                    </span>
                @endif
                <span class="text-muted small text-truncate" style="font-size: 0.7rem; max-width: 130px;">
                    {{ $product->productCategory->name ?? ($product->category->name ?? 'Non classé') }}
                </span>
            </div>
            @if($product->variants && $product->variants->isNotEmpty())
            <div class="mt-1 d-flex flex-wrap gap-1 align-items-center">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-1.5 py-0.5" style="font-size: 0.62rem;">
                    <i class="fas fa-layer-group me-1"></i>{{ $product->variants->count() }} var.
                </span>
                @foreach($product->variants as $variant)
                    @php
                        $vStoreRec = $selectedStoreId ? $variant->storeStocks->firstWhere('store_id', $selectedStoreId) : null;
                        $vDisplayStock = $selectedStoreId ? (int) ($vStoreRec->quantity ?? 0) : (int) ($variant->stock ?? 0);
                        $vTooltip = $selectedStoreId ? "{$vDisplayStock} dans ce dépôt · {$variant->stock} au total" : "{$vDisplayStock} au total";
                    @endphp
                    <button type="button"
                            class="badge {{ $vDisplayStock <= 0 ? 'bg-danger-subtle text-danger' : 'bg-light text-secondary border' }} px-1.5 py-0.5"
                            style="font-size: 0.63rem;"
                            data-mob-variant-btn="{{ $product->id }}-{{ $variant->id }}"
                            onclick="openAdjustModal({{ $product->id }}, {{ $selectedStoreId ? $selectedStoreId : 'null' }}, {{ $variant->id }})"
                            title="{{ $variant->name }} : {{ $vTooltip }}">
                        {{ $variant->name }}: <strong class="text-dark" data-inv-variant-badge="{{ $product->id }}-{{ $variant->id }}">{{ $vDisplayStock }}</strong>
                    </button>
                @endforeach
            </div>
            @endif
        </div>

        <div class="text-end flex-shrink-0">
            <div class="d-flex align-items-baseline justify-content-end gap-1">
                <span class="fw-extrabold fs-6 text-dark font-heading" id="mob-stock-val-{{ $product->id }}">{{ $stock }}</span>
                <span class="text-muted small" style="font-size: 0.68rem;">u.</span>
            </div>
            <span class="brand-badge {{ $statusClass }} d-inline-flex align-items-center gap-1 py-0.5 px-1.5 mt-0.5" id="mob-stock-badge-{{ $product->id }}" style="font-size: 0.65rem;">
                <span class="status-dot {{ $statusDot }}" style="width: 5px; height: 5px;"></span>
                <span>{{ $statusLabel }}</span>
            </span>
        </div>
    </div>

    @if($isTracked)
    <div class="w-100 my-2" style="background: #f1f5f9; height: 4px; border-radius: 999px; overflow: hidden;">
        <div id="mob-stock-bar-{{ $product->id }}" style="width: {{ $percent }}%; height: 100%; background: {{ $barColor }}; border-radius: 999px; transition: width 0.3s ease;"></div>
    </div>
    @endif

    <!-- Per-store distribution pills inside mobile card -->
    @if($stores->isNotEmpty() && !$selectedStoreId)
    <div class="d-flex flex-wrap gap-1.5 my-2">
        @foreach($stores as $st)
            @php
                $stRec = $product->storeStocks->firstWhere('store_id', $st->id);
                $stQty = (int) ($stRec->quantity ?? 0);
                $stLoc = $stRec->location_code ?? null;
            @endphp
            <button type="button"
                    class="badge store-badge-themed border d-inline-flex align-items-center gap-1 px-2 py-1"
                    style="font-size: 0.66rem; {{ $st->badge_style }} {{ $stQty <= 0 ? 'opacity: 0.65;' : '' }}"
                    data-mob-store-pill="{{ $product->id }}-{{ $st->id }}"
                    onclick="openAdjustModal({{ $product->id }}, {{ $st->id }})"
                    title="Gérer le stock sur {{ $st->name }}">
                <i class="fas {{ $st->type === 'warehouse' ? 'fa-warehouse' : 'fa-store' }}"></i>
                <span>{{ $st->name }}: <strong data-mob-store-qty>{{ $stQty }}</strong></span>
                <span class="font-monospace opacity-75 {{ $stLoc ? '' : 'd-none' }}" data-mob-store-loc>{{ $stLoc ? '(' . $stLoc . ')' : '' }}</span>
            </button>
        @endforeach
    </div>
    @endif

    <!-- Metrics Row -->
    <div class="d-flex align-items-center justify-content-between text-muted small py-1.5 px-2 bg-light rounded-2 border my-2" style="font-size: 0.72rem;">
        <div class="d-flex align-items-center gap-1.5 text-truncate">
            <span>Seuil: <strong class="text-secondary">{{ $threshold }}</strong></span>
            @if($selectedStoreId)
                <span class="text-muted opacity-50">•</span>
                <span>Total global: <strong class="text-dark">{{ (int)($product->stock ?? 0) }}</strong></span>
            @elseif($daysText !== '—')
                <span class="text-muted opacity-50">•</span>
                <span class="badge bg-{{ $badgeType }}-subtle text-{{ $badgeType }} border px-1.5 py-0.5" style="font-size: 0.65rem;">
                    <i class="fas fa-hourglass-half me-0.5"></i>{{ $daysText }}
                </span>
            @endif
        </div>
        <div class="text-end flex-shrink-0 ps-1">
            @if($canManageCost)
                <span class="fw-bold text-dark font-heading" id="mob-stock-val-cost-{{ $product->id }}">{{ $stockVal !== null ? currency($stockVal) : '—' }}</span>
            @else
                <span class="text-muted">—</span>
            @endif
        </div>
    </div>

    <!-- Actions Toolbar -->
    <div class="d-flex align-items-center justify-content-between pt-1">
        <div class="text-muted small d-flex flex-wrap align-items-center gap-1.5" style="font-size: 0.72rem;" @if($canManageCost) id="mob-pmp-wrap-{{ $product->id }}" @endif>
            @if($canManageCost && $product->cost_price !== null && (float) $product->cost_price > 0)
                <span id="mob-pmp-line-{{ $product->id }}">PMP : <strong class="text-dark" id="mob-pmp-val-{{ $product->id }}">{{ currency($product->cost_price) }}</strong></span>
                <span class="badge {{ $unitBenefitMob >= 0 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' }}" id="mob-benefit-val-{{ $product->id }}" style="font-size: 0.65rem;">
                    Bén. {{ $unitBenefitMob >= 0 ? '+' : '' }}{{ currency($unitBenefitMob) }}/u ({{ $marginPctMob }}%)
                </span>
            @elseif($canManageCost)
                <span class="d-none" id="mob-pmp-line-{{ $product->id }}">PMP : <strong class="text-dark" id="mob-pmp-val-{{ $product->id }}"></strong></span>
                <span class="badge d-none" id="mob-benefit-val-{{ $product->id }}" style="font-size: 0.65rem;"></span>
            @endif
        </div>

        <div class="mobile-action-btns">
            @if($isTracked)
            <button type="button"
                    class="mobile-act-btn mobile-act-adjust"
                    onclick="openAdjustModal({{ $product->id }}, {{ $selectedStoreId ? $selectedStoreId : 'null' }})"
                    title="Ajuster le stock">
                <i class="fas fa-sliders-h"></i>
                <span>Ajuster</span>
            </button>
            @endif

            @if($stores->count() >= 2)
            <button type="button"
                    class="mobile-act-btn mobile-act-view"
                    onclick="openInventoryTransferModal({{ $product->id }}, {{ $selectedStoreId ? $selectedStoreId : 'null' }})"
                    title="Transférer entre magasins">
                <i class="fas fa-arrow-right-arrow-left text-primary"></i>
            </button>
            @endif

            @if($canManageCost)
            <a href="{{ route('inventory.arrivals', ['product_id' => $product->id]) }}"
               class="mobile-act-btn mobile-act-view"
               title="Lots &amp; Arrivages FIFO">
                <i class="fas fa-layer-group text-success"></i>
            </a>
            @endif

            <a href="{{ route('inventory.movements', array_filter(['product_id' => $product->id, 'store_id' => $selectedStoreId])) }}"
               class="mobile-act-btn mobile-act-view"
               title="Historique des mouvements">
                <i class="fas fa-history"></i>
            </a>

            <a href="{{ route('products.edit', $product) }}"
               class="mobile-act-btn mobile-act-edit"
               title="Modifier la fiche produit">
                <i class="fas fa-pencil-alt"></i>
            </a>
        </div>
    </div>
</div>
