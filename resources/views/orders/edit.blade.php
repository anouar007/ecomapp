@extends('layouts.app')

@section('title', 'Modifier la commande #' . $order->order_number)

@push('styles')
<style>
    .edit-order-item-row {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 14px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .edit-order-item-row:hover {
        border-color: #cbd5e1;
        box-shadow: 0 3px 10px rgba(15, 23, 42, 0.04);
    }
    .edit-order-item-row.is-new-row {
        border-color: #93c5fd;
        background: #f8fbff;
    }
    .edit-item-qty-stepper {
        display: inline-flex;
        align-items: center;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        overflow: hidden;
        height: 34px;
    }
    .edit-item-qty-stepper button {
        border: 0;
        background: #f8fafc;
        color: #334155;
        width: 28px;
        height: 100%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.72rem;
        cursor: pointer;
        transition: background 0.12s ease;
    }
    .edit-item-qty-stepper button:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .edit-item-qty-stepper input {
        border: 0 !important;
        box-shadow: none !important;
        width: 48px;
        text-align: center;
        font-weight: 700;
        font-size: 0.85rem;
        padding: 0 2px;
        height: 100%;
        -moz-appearance: textfield;
    }
    .edit-item-qty-stepper input::-webkit-outer-spin-button,
    .edit-item-qty-stepper input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .edit-quick-search-dropdown {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        right: 0;
        z-index: 1040;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        max-height: 320px;
        overflow-y: auto;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14);
    }
</style>
@endpush

@section('content')
    @php
        $isPosOrderEdit = $order->isPosOrder();
        $discountBakedEdit = $order->detectDiscountBakedInItems();
        $unbakedOrderDiscount = $discountBakedEdit ? 0.0 : round((float) ($order->discount ?? 0), 2);
        $posZeroTaxMode = $isPosOrderEdit && (float) $order->tax == 0.0;
        $editTaxRatePct = floatval(setting('tax_rate', 20));
        $fallbackThumb = asset('images/camera/cat_cameras.jpg');

        $editStoresPayload = ($stores ?? collect())->map(fn ($st) => [
            'id' => (int) $st->id,
            'name' => $st->name,
            'code' => $st->code,
            'is_default' => (bool) $st->is_default,
            'badge_bg_color' => $st->resolved_badge_bg_color,
            'badge_text_color' => $st->resolved_badge_text_color,
            'badge_border_color' => $st->resolved_border_color,
        ])->values()->all();

        // Hydrate initial items from old('items') on validation error, or from $order->items
        $oldItemsInput = old('items');
        $initialEditItems = [];

        if (is_array($oldItemsInput) && !empty($oldItemsInput)) {
            $oldProdIds = collect($oldItemsInput)->pluck('product_id')->filter()->unique()->values()->all();
            $loadedProducts = \App\Models\Product::with(['images', 'primaryImage', 'variants', 'storeStocks.store'])
                ->whereIn('id', $oldProdIds)
                ->get()
                ->keyBy('id');

            foreach (array_values($oldItemsInput) as $idx => $oldRow) {
                $pid = !empty($oldRow['product_id']) ? (int) $oldRow['product_id'] : null;
                $prod = $pid ? $loadedProducts->get($pid) : null;
                $vid = !empty($oldRow['variant_id']) ? (int) $oldRow['variant_id'] : null;
                $variantObj = ($prod && $vid) ? $prod->variants->firstWhere('id', $vid) : null;

                $initialEditItems[] = [
                    'row_key' => 'r' . $idx,
                    'id' => !empty($oldRow['id']) ? (int) $oldRow['id'] : null,
                    'product_id' => $pid,
                    'product_name' => $prod ? $prod->name : ($oldRow['product_name'] ?? 'Produit'),
                    'product_sku' => $variantObj ? ($variantObj->sku ?: ($prod?->sku ?: 'N/A')) : ($prod?->sku ?: 'N/A'),
                    'image' => ($variantObj && !empty($variantObj->image_url)) ? $variantObj->image_url : ($prod ? $prod->thumbnail : $fallbackThumb),
                    'has_variants' => $prod ? ((bool) $prod->has_variants && $prod->variants->isNotEmpty()) : false,
                    'variant_id' => $vid,
                    'variant_name' => $variantObj?->name ?? '',
                    'variants' => $prod ? $prod->variants->map(fn ($v) => [
                        'id' => (int) $v->id,
                        'name' => $v->name,
                        'sku' => $v->sku ?: ($prod->sku ?: 'N/A'),
                        'price' => round((float) $v->price, 2),
                        'cost_price' => $v->cost_price !== null ? round((float) $v->cost_price, 2) : ($prod->cost_price !== null ? round((float) $prod->cost_price, 2) : 0),
                        'stock' => (int) ($v->stock ?? 0),
                        'image' => $v->image_url ?: $prod->thumbnail,
                    ])->values()->all() : [],
                    'store_id' => !empty($oldRow['store_id']) ? (int) $oldRow['store_id'] : null,
                    'store_stocks' => $prod ? $prod->storeStocks->map(fn ($ss) => [
                        'store_id' => (int) $ss->store_id,
                        'quantity' => (int) $ss->quantity,
                        'location_code' => $ss->location_code,
                    ])->values()->all() : [],
                    'price' => round(max(0.0, (float) ($oldRow['price'] ?? 0)), 2),
                    'cost_price' => $variantObj && $variantObj->cost_price !== null ? round((float) $variantObj->cost_price, 2) : ($prod && $prod->cost_price !== null ? round((float) $prod->cost_price, 2) : 0),
                    'catalog_price' => $variantObj ? round((float) $variantObj->price, 2) : ($prod ? round((float) $prod->active_price, 2) : 0),
                    'quantity' => max(1, (int) ($oldRow['quantity'] ?? 1)),
                    'is_new' => empty($oldRow['id']),
                ];
            }
        } else {
            foreach ($order->items->values() as $idx => $item) {
                $prod = $item->product;
                $initialEditItems[] = [
                    'row_key' => 'r' . $idx,
                    'id' => (int) $item->id,
                    'product_id' => $item->product_id ? (int) $item->product_id : null,
                    'product_name' => $item->clean_product_name,
                    'product_sku' => $item->product_sku ?: ($prod?->sku ?: 'N/A'),
                    'image' => $item->product_image,
                    'has_variants' => $prod ? ((bool) $prod->has_variants && $prod->variants->isNotEmpty()) : false,
                    'variant_id' => $item->variant_id ? (int) $item->variant_id : null,
                    'variant_name' => $item->variant_name ?? '',
                    'variants' => $prod ? $prod->variants->map(fn ($v) => [
                        'id' => (int) $v->id,
                        'name' => $v->name,
                        'sku' => $v->sku ?: ($prod->sku ?: 'N/A'),
                        'price' => round((float) $v->price, 2),
                        'cost_price' => $v->cost_price !== null ? round((float) $v->cost_price, 2) : ($prod->cost_price !== null ? round((float) $prod->cost_price, 2) : 0),
                        'stock' => (int) ($v->stock ?? 0),
                        'image' => $v->image_url ?: $prod->thumbnail,
                    ])->values()->all() : [],
                    'store_id' => $item->store_id ? (int) $item->store_id : null,
                    'store_stocks' => $prod ? $prod->storeStocks->map(fn ($ss) => [
                        'store_id' => (int) $ss->store_id,
                        'quantity' => (int) $ss->quantity,
                        'location_code' => $ss->location_code,
                    ])->values()->all() : [],
                    'price' => round((float) $item->price, 2),
                    'cost_price' => $item->variant && $item->variant->cost_price !== null ? round((float) $item->variant->cost_price, 2) : ($prod && $prod->cost_price !== null ? round((float) $prod->cost_price, 2) : 0),
                    'catalog_price' => $item->original_price
                        ? round((float) $item->original_price, 2)
                        : ($item->variant ? round((float) $item->variant->price, 2) : ($prod ? round((float) $prod->active_price, 2) : round((float) $item->price, 2))),
                    'quantity' => max(1, (int) $item->quantity),
                    'is_new' => false,
                ];
            }
        }
    @endphp

    <!-- En-tête de page (Clean & Pro) -->
    <div class="brand-header">
        <div class="d-flex align-items-center gap-2.5">
            <div class="brand-header-icon flex-shrink-0">
                <i class="fas fa-pencil-alt"></i>
            </div>
            <div>
                <div class="d-flex align-items-center gap-2 text-muted small mb-1 flex-wrap">
                    @php
                        $isDevisEdit = $order->isDevisRequest();
                        $editListRoute = $isDevisEdit ? route('devis-requests.index') : ($isPosOrderEdit ? route('orders.pos') : route('orders.index'));
                        $editListLabel = $isDevisEdit ? 'Demandes de Devis' : ($isPosOrderEdit ? 'Commandes POS' : 'Commandes Site Web');
                        $editDetailRoute = $isDevisEdit ? route('devis-requests.show', $order) : route('orders.show', $order);
                    @endphp
                    <a href="{{ $editListRoute }}" class="text-decoration-none text-muted">{{ $editListLabel }}</a>
                    <i class="fas fa-chevron-right" style="font-size: 10px;"></i>
                    <a href="{{ $editDetailRoute }}" class="text-decoration-none text-muted font-monospace">#{{ $order->order_number }}</a>
                    <i class="fas fa-chevron-right" style="font-size: 10px;"></i>
                    <span class="text-secondary fw-semibold">Modifier</span>
                </div>
                <h1 class="brand-title">Modifier : <span class="font-monospace">#{{ $order->order_number }}</span></h1>
                <p class="brand-subtitle d-flex align-items-center gap-2 flex-wrap">
                    <span class="order-channel-pill is-compact {{ $isPosOrderEdit ? 'is-pos' : 'is-web' }}">
                        <i class="fas {{ $isPosOrderEdit ? 'fa-cash-register' : 'fa-globe' }}"></i>
                        <span>{{ $isPosOrderEdit ? 'POS' : 'Site Web' }}</span>
                    </span>
                    <span>Client : <strong>{{ $order->customer_name ?: 'Client invité' }}</strong> &bull; Total : <strong id="editHeaderOrderTotal">{{ $order->formatted_total }}</strong></span>
                    <span class="tax-mode-pill tax-mode-{{ $order->normalized_tax_mode }}">{{ $order->tax_mode_label }}</span>
                </p>
            </div>
        </div>

        <div class="brand-header-actions">
            <a href="{{ $editDetailRoute }}" class="btn btn-sm btn-light border rounded-pill px-3 py-1.5 text-muted fw-semibold d-inline-flex align-items-center gap-1.5 shadow-2xs">
                <i class="fas fa-arrow-left"></i> <span>Retour aux détails</span>
            </a>
        </div>
    </div>

    <!-- Alertes Erreurs -->
    @if(session('error'))
        <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4">
            <div class="d-flex align-items-center gap-3">
                <i class="fas fa-exclamation-triangle fs-5"></i>
                <div>{{ session('error') }}</div>
            </div>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4">
            <div class="d-flex align-items-start gap-3">
                <i class="fas fa-exclamation-circle fs-5 mt-1"></i>
                <div>
                    <h6 class="fw-bold mb-1">Veuillez corriger les erreurs suivantes :</h6>
                    <ul class="mb-0 ps-3 small">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <form action="{{ route('orders.update', $order) }}" method="POST" id="orderEditForm">
        @csrf
        @method('PUT')
        <input type="hidden" name="items_sync" value="1">

        <div class="row g-4">
            <!-- Colonne Principale (Gauche) -->
            <div class="col-12 col-lg-8">
                <!-- Statuts de la commande -->
                <div class="product-form-card mb-4">
                    <div class="product-form-card-header">
                        <div>
                            <h2 class="product-form-card-title">
                                <i class="fas fa-truck-fast text-danger"></i> 1. Statuts & Traitement
                            </h2>
                            <p class="product-form-card-subtitle">Mettez à jour l'état logistique et la validation du paiement</p>
                        </div>
                    </div>

                    <div class="row g-3">
                        <!-- Statut de livraison -->
                        <div class="col-12 col-sm-6">
                            <label for="status" class="form-label fw-semibold text-dark">
                                Statut de livraison <span class="text-danger">*</span>
                            </label>
                            <select id="status" name="status" data-original-status="{{ strtolower((string) $order->status) }}" class="form-select fw-bold @error('status') is-invalid @enderror" required>
                                <option value="pending" {{ old('status', $order->status) == 'pending' ? 'selected' : '' }}>⏳ En attente</option>
                                <option value="en_traitement" {{ old('status', $order->status) == 'en_traitement' ? 'selected' : '' }}>🔄 En Traitement</option>
                                <option value="en_demande" {{ old('status', $order->status) == 'en_demande' ? 'selected' : '' }}>📋 Sur Commande</option>
                                <option value="reserved" {{ old('status', $order->status) == 'reserved' ? 'selected' : '' }}>🔖 Réservé</option>
                                <option value="processing" {{ old('status', $order->status) == 'processing' ? 'selected' : '' }}>⚙️ En préparation (En cours)</option>
                                <option value="ready" {{ old('status', $order->status) == 'ready' ? 'selected' : '' }}>📦 Prête</option>
                                <option value="shipped" {{ old('status', $order->status) == 'shipped' ? 'selected' : '' }}>🚚 Expédiée</option>
                                <option value="delivered" {{ old('status', $order->status) == 'delivered' ? 'selected' : '' }}>✅ Livrée (Déduire le stock)</option>
                                <option value="retour" {{ old('status', $order->status) == 'retour' ? 'selected' : '' }}>↩️ Retour</option>
                                <option value="cancelled" {{ old('status', $order->status) == 'cancelled' ? 'selected' : '' }}>❌ Annulée</option>
                            </select>
                            <div class="form-text small text-muted mt-1.5">
                                <i class="fas fa-info-circle text-primary me-1"></i>Le passage à "Livrée" déduit automatiquement le stock des articles s'il ne l'est pas encore.
                            </div>
                            @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Statut de paiement -->
                        <div class="col-12 col-sm-6">
                            <label for="payment_status" class="form-label fw-semibold text-dark">
                                Statut de paiement <span class="text-danger">*</span>
                            </label>
                            <select id="payment_status" name="payment_status" class="form-select @error('payment_status') is-invalid @enderror" required>
                                <option value="pending" {{ old('payment_status', $order->payment_status) == 'pending' ? 'selected' : '' }}>⏳ En attente de règlement</option>
                                <option value="partial" {{ old('payment_status', $order->payment_status) == 'partial' ? 'selected' : '' }}>🌗 Avance</option>
                                <option value="paid" {{ old('payment_status', $order->payment_status) == 'paid' ? 'selected' : '' }}>💳 Payé / Encaissé</option>
                                <option value="failed" {{ old('payment_status', $order->payment_status) == 'failed' ? 'selected' : '' }}>⚠️ Échoué / Refusé</option>
                                <option value="refunded" {{ old('payment_status', $order->payment_status) == 'refunded' ? 'selected' : '' }}>↩️ Remboursé</option>
                            </select>
                            <div class="form-text small text-muted mt-1.5">
                                Met à jour la facturation et les reçus associés.
                            </div>
                            @error('payment_status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Détails du paiement partiel (affiché si statut = Avance) -->
                        @php
                            $isPartialEdit = old('payment_status', $order->payment_status) === 'partial'
                                || $errors->has('paid_amount')
                                || $errors->has('payment_due_date');
                            $editOrderTotal = round((float) $order->total, 2);
                            $editPaidVal = old('paid_amount', number_format((float) ($order->paid_amount ?? 0), 2, '.', ''));
                            $editDueVal = old('payment_due_date', $order->payment_due_date?->format('Y-m-d') ?? '');
                        @endphp
                        <div class="col-12 {{ $isPartialEdit ? '' : 'd-none' }}" id="partialPaymentWrapper">
                            <div class="p-3 rounded-3 bg-primary-subtle border border-primary-subtle">
                                <div class="row g-2.5 align-items-end">
                                    <div class="col-12 col-md-7">
                                        <label for="paid_amount" class="form-label fw-bold text-primary-emphasis mb-1">
                                            <i class="fas fa-circle-half-stroke text-primary me-1"></i> Montant déjà payé (DH)
                                        </label>
                                        <div class="input-group input-group-sm">
                                            <input type="number"
                                                   step="0.01"
                                                   min="0"
                                                   max="{{ $editOrderTotal }}"
                                                   id="paid_amount"
                                                   name="paid_amount"
                                                   data-order-total="{{ $editOrderTotal }}"
                                                   value="{{ $editPaidVal }}"
                                                   class="form-control bg-white fw-bold @error('paid_amount') is-invalid @enderror">
                                            <span class="input-group-text fw-semibold">DH</span>
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-1.5 mt-1.5">
                                            <div class="d-flex flex-wrap gap-1" id="editPartialPctBtns">
                                                @foreach([25, 50, 75] as $pct)
                                                    @php $pctAmt = round($editOrderTotal * ($pct / 100), 2); @endphp
                                                    <button type="button"
                                                            class="btn btn-xs btn-outline-primary bg-white rounded-pill px-2 py-0 fw-semibold edit-partial-pct-btn"
                                                            style="font-size: 0.7rem;"
                                                            data-pct="{{ $pct }}"
                                                            data-amount="{{ number_format($pctAmt, 2, '.', '') }}">
                                                        {{ $pct }}% ({{ number_format($pctAmt, 2, '.', '') }} DH)
                                                    </button>
                                                @endforeach
                                            </div>
                                            <span class="small fw-bold text-danger" id="editPartialRemainingLabel">
                                                Reste : {{ number_format(max(0, $editOrderTotal - (float) $editPaidVal), 2, '.', '') }} DH
                                            </span>
                                        </div>
                                        @error('paid_amount')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-12 col-md-5">
                                        <label for="payment_due_date" class="form-label fw-semibold text-primary-emphasis mb-1">
                                            Date d'échéance (optionnel)
                                        </label>
                                        <input type="date"
                                               id="payment_due_date"
                                               name="payment_due_date"
                                               value="{{ $editDueVal }}"
                                               class="form-control form-control-sm bg-white @error('payment_due_date') is-invalid @enderror">
                                        @error('payment_due_date')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Raison de mise en traitement (obligatoire si statut = En Traitement) -->
                        @php
                            $isEnTraitementEdit = old('status', $order->status) === 'en_traitement' || $errors->has('en_traitement_reason');
                        @endphp
                        <div class="col-12 {{ $isEnTraitementEdit ? '' : 'd-none' }}" id="enTraitementReasonWrapper">
                            <div class="p-3 rounded-3 bg-warning-subtle border border-warning">
                                <label for="en_traitement_reason" class="form-label fw-bold text-dark mb-1.5">
                                    <i class="fas fa-comment-dots text-warning-emphasis me-1"></i> Raison de mise en traitement <span class="text-danger">*</span>
                                </label>
                                <div class="d-flex flex-wrap gap-1.5 mb-2">
                                    @foreach(\App\Models\Order::EN_TRAITEMENT_REASONS as $presetTraitReason)
                                        <button type="button"
                                                class="btn btn-xs btn-outline-warning text-dark border-warning rounded-pill px-2.5 py-0.5 fw-semibold bg-white edit-traitement-preset-btn"
                                                style="font-size: 0.72rem;"
                                                data-reason="{{ $presetTraitReason }}">
                                            {{ $presetTraitReason }}
                                        </button>
                                    @endforeach
                                </div>
                                <textarea id="en_traitement_reason"
                                          name="en_traitement_reason"
                                          rows="2"
                                          maxlength="1000"
                                          class="form-control bg-white @error('en_traitement_reason') is-invalid @enderror"
                                          placeholder="Expliquez pourquoi cette commande passe en traitement..."
                                          {{ $isEnTraitementEdit ? 'required' : '' }}>{{ old('en_traitement_reason', $order->en_traitement_reason) }}</textarea>
                                @error('en_traitement_reason')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Raison d'annulation (obligatoire si statut = Annulée) -->
                        @php
                            $isCancelledEdit = old('status', $order->status) === 'cancelled' || $errors->has('cancellation_reason');
                        @endphp
                        <div class="col-12 {{ $isCancelledEdit ? '' : 'd-none' }}" id="cancellationReasonWrapper">
                            <div class="p-3 rounded-3 bg-danger-subtle border border-danger-subtle">
                                <label for="cancellation_reason" class="form-label fw-bold text-danger-emphasis mb-1.5">
                                    <i class="fas fa-comment-slash text-danger me-1"></i> Raison d'annulation <span class="text-danger">*</span>
                                </label>
                                <div class="d-flex flex-wrap gap-1.5 mb-2">
                                    @foreach(\App\Models\Order::CANCELLATION_REASONS as $presetReason)
                                        <button type="button"
                                                class="btn btn-xs btn-outline-danger rounded-pill px-2.5 py-0.5 fw-semibold bg-white edit-cancel-preset-btn"
                                                style="font-size: 0.72rem;"
                                                data-reason="{{ $presetReason }}">
                                            {{ $presetReason }}
                                        </button>
                                    @endforeach
                                </div>
                                <textarea id="cancellation_reason"
                                          name="cancellation_reason"
                                          rows="2"
                                          maxlength="1000"
                                          class="form-control bg-white @error('cancellation_reason') is-invalid @enderror"
                                          placeholder="Expliquez pourquoi cette commande est annulée..."
                                          {{ $isCancelledEdit ? 'required' : '' }}>{{ old('cancellation_reason', $order->cancellation_reason) }}</textarea>
                                @error('cancellation_reason')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        @php
                            $isRetourEdit = old('status', $order->status) === 'retour' || $errors->has('retour_reason');
                        @endphp
                        <div class="col-12 {{ $isRetourEdit ? '' : 'd-none' }}" id="retourReasonWrapper">
                            <div class="p-3 rounded-3" style="background: #fff7ed; border: 1px solid #fdba74;">
                                <label for="retour_reason" class="form-label fw-bold mb-1.5" style="color: #9a3412;">
                                    <i class="fas fa-rotate-left me-1" style="color: #ea580c;"></i> Raison du retour <span class="text-danger">*</span>
                                </label>
                                <div class="d-flex flex-wrap gap-1.5 mb-2">
                                    @foreach(\App\Models\Order::RETOUR_REASONS as $presetRetourReason)
                                        <button type="button"
                                                class="btn btn-xs rounded-pill px-2.5 py-0.5 fw-semibold bg-white edit-retour-preset-btn"
                                                style="font-size: 0.72rem; color: #c2410c; border: 1px solid #fb923c;"
                                                data-reason="{{ $presetRetourReason }}">
                                            {{ $presetRetourReason }}
                                        </button>
                                    @endforeach
                                </div>
                                <textarea id="retour_reason"
                                          name="retour_reason"
                                          rows="2"
                                          maxlength="1000"
                                          class="form-control bg-white @error('retour_reason') is-invalid @enderror"
                                          placeholder="Expliquez pourquoi cette commande est retournée..."
                                          {{ $isRetourEdit ? 'required' : '' }}>{{ old('retour_reason', $order->retour_reason) }}</textarea>
                                @error('retour_reason')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Régime Fiscal (TTC / HT) -->
                        <div class="col-12 col-sm-6">
                            <label for="tax_mode" class="form-label fw-semibold text-dark">
                                Régime (TTC / HT)
                            </label>
                            <select id="tax_mode" name="tax_mode" class="form-select fw-bold @error('tax_mode') is-invalid @enderror">
                                @php $editTaxMode = old('tax_mode', $order->normalized_tax_mode); @endphp
                                <option value="ttc" {{ $editTaxMode === 'ttc' ? 'selected' : '' }}>TTC — Toutes Taxes Comprises</option>
                                <option value="ht" {{ $editTaxMode === 'ht' ? 'selected' : '' }}>HT — Hors Taxes</option>
                            </select>
                            <div class="form-text small text-muted mt-1.5">
                                Étiquette visible dans le tableau et les cartes des commandes.
                            </div>
                            @error('tax_mode')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Type de livraison -->
                        <div class="col-12 col-sm-6">
                            <label for="delivery_type" class="form-label fw-semibold text-dark">
                                Type de livraison
                            </label>
                            @php
                                $editDeliveryType = old('delivery_type', $order->normalized_delivery_type);
                                $editSuggestedShipping = \App\Services\DeliveryService::getDeliveryCost($order->shipping_city, 40.0);
                            @endphp
                            <select id="delivery_type" name="delivery_type" data-suggested-shipping="{{ $editSuggestedShipping }}" class="form-select fw-semibold @error('delivery_type') is-invalid @enderror">
                                <option value="" {{ empty($editDeliveryType) ? 'selected' : '' }}>— Non spécifié —</option>
                                <option value="store" {{ $editDeliveryType === 'store' ? 'selected' : '' }}>Store (0 DH)</option>
                                <option value="our_team" {{ $editDeliveryType === 'our_team' ? 'selected' : '' }}>Livreur</option>
                                <option value="ozon" {{ $editDeliveryType === 'ozon' ? 'selected' : '' }}>Ozon</option>
                                <option value="autre" {{ $editDeliveryType === 'autre' ? 'selected' : '' }}>Autre</option>
                            </select>
                            <div class="form-text small text-muted mt-1.5">
                                Canal d'expédition ou de remise (POS / Boutique).
                            </div>
                            @error('delivery_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Frais de livraison -->
                        <div class="col-12 col-sm-6">
                            <label for="shipping_cost" class="form-label fw-semibold text-dark">
                                Frais de livraison (DH)
                            </label>
                            <div class="input-group">
                                <input type="number"
                                       step="0.01"
                                       min="0"
                                       id="shipping_cost"
                                       name="shipping_cost"
                                       value="{{ old('shipping_cost', number_format((float) ($order->shipping_cost ?? 0), 2, '.', '')) }}"
                                       {{ $editDeliveryType === 'store' ? 'readonly' : '' }}
                                       class="form-control fw-bold @error('shipping_cost') is-invalid @enderror">
                                <span class="input-group-text fw-semibold">DH</span>
                            </div>
                            <div class="d-flex flex-wrap gap-1 mt-1.5" id="edit-shipping-presets">
                                @foreach(collect([0, 20, 30, 40, $editSuggestedShipping])->unique()->sort()->values() as $presetCost)
                                    <button type="button"
                                            class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0 fw-semibold edit-ship-preset-btn"
                                            style="font-size: 0.7rem;"
                                            data-price="{{ $presetCost }}">
                                        {{ $presetCost }} DH
                                    </button>
                                @endforeach
                            </div>
                            <div class="form-text small text-muted mt-1" id="edit-shipping-hint">
                                {{ $editDeliveryType === 'store' ? 'Store sélectionné : frais automatiquement fixés à 0 DH.' : 'Le total de la commande est recalculé automatiquement.' }}
                            </div>
                            @error('shipping_cost')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Mode et Détails du Règlement -->
                <div class="product-form-card mb-4">
                    <div class="product-form-card-header">
                        <div>
                            <h2 class="product-form-card-title">
                                <i class="fas fa-credit-card text-success"></i> 2. Modalités de Règlement
                            </h2>
                            <p class="product-form-card-subtitle">Méthode de paiement et identifiant de transaction</p>
                        </div>
                    </div>

                    <div class="row g-3">
                        <!-- Mode de paiement -->
                        <div class="col-12 col-sm-6">
                            <label for="payment_method" class="form-label fw-semibold text-dark">
                                Mode de règlement
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0">
                                    <i class="fas fa-wallet"></i>
                                </span>
                                <input type="text" 
                                       id="payment_method" 
                                       name="payment_method" 
                                       class="form-control @error('payment_method') is-invalid @enderror" 
                                       value="{{ old('payment_method', $order->payment_method) }}" 
                                       placeholder="ex: Espèces, Carte bancaire, Virement">
                            </div>
                            @error('payment_method')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- ID de transaction -->
                        <div class="col-12 col-sm-6">
                            <label for="transaction_id" class="form-label fw-semibold text-dark">
                                Référence de transaction
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0">
                                    <i class="fas fa-barcode"></i>
                                </span>
                                <input type="text" 
                                       id="transaction_id" 
                                       name="transaction_id" 
                                       class="form-control font-monospace @error('transaction_id') is-invalid @enderror" 
                                       value="{{ old('transaction_id', $order->transaction_id) }}" 
                                       placeholder="ex: TRX-9988221">
                            </div>
                            @error('transaction_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- 3. Articles & Produits de la commande (Ajout, Modification Prix/Qté, Changement & Suppression) -->
                <div class="product-form-card mb-4" id="editOrderItemsCard">
                    <div class="product-form-card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div>
                            <h2 class="product-form-card-title mb-0 d-flex align-items-center gap-2 flex-wrap">
                                <span><i class="fas fa-boxes-stacked text-primary"></i> 3. Articles &amp; Produits de la commande</span>
                                <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1" style="font-size: 0.72rem;" id="editItemsCountBadge">
                                    {{ count($initialEditItems) }} article{{ count($initialEditItems) > 1 ? 's' : '' }}
                                </span>
                            </h2>
                            <p class="product-form-card-subtitle mb-0">
                                Ajoutez des produits, modifiez les prix unitaires ou quantités, remplacez ou supprimez des articles
                            </p>
                        </div>

                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            @if(isset($stores) && $stores->isNotEmpty())
                                <div class="d-flex align-items-center gap-1.5">
                                    <select id="bulkApplyEditStore" class="form-select form-select-sm" style="min-width: 165px;">
                                        <option value="">— Non assigné —</option>
                                        @foreach($stores as $st)
                                            <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->code }})</option>
                                        @endforeach
                                    </select>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5 fw-semibold text-nowrap" onclick="applyBulkStoreEdit()">
                                        <i class="fas fa-check-double me-1"></i>Dépôt à tous
                                    </button>
                                </div>
                            @endif

                            <button type="button"
                                    class="btn btn-sm btn-brand-primary rounded-pill px-3 py-1.5 fw-bold text-nowrap"
                                    onclick="openEditProductModal('add')">
                                <i class="fas fa-plus me-1"></i> Ajouter un produit
                            </button>
                        </div>
                    </div>

                    <!-- Barre de recherche rapide pour ajout en 1 clic -->
                    <div class="position-relative mb-3">
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-primary">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text"
                                   id="editQuickAddSearch"
                                   class="form-control bg-light border-start-0"
                                   autocomplete="off"
                                   placeholder="Rechercher un produit par nom, référence ou SKU pour l'ajouter rapidement...">
                            <button type="button" class="btn btn-outline-primary fw-semibold" onclick="openEditProductModal('add')">
                                <i class="fas fa-sliders-h me-1"></i> Catalogue
                            </button>
                        </div>
                        <div id="editQuickSearchDropdown" class="edit-quick-search-dropdown d-none"></div>
                    </div>

                    <!-- Liste interactive des lignes articles -->
                    <div id="editOrderItemsContainer" class="d-flex flex-column gap-2.5">
                        @foreach($initialEditItems as $idx => $it)
                            @php
                                $rowKey = $it['row_key'];
                                $rowSubtotal = round($it['price'] * $it['quantity'], 2);
                                $ssMap = collect($it['store_stocks'])->keyBy('store_id');
                                $hasAlloc = $ssMap->isNotEmpty();
                            @endphp
                            <div class="edit-order-item-row {{ !empty($it['is_new']) ? 'is-new-row' : '' }}" data-row-key="{{ $rowKey }}">
                                <input type="hidden" name="items[{{ $idx }}][id]" class="edit-item-id-input" value="{{ $it['id'] ?? '' }}">
                                <input type="hidden" name="items[{{ $idx }}][product_id]" class="edit-item-product-id-input" value="{{ $it['product_id'] }}">
                                @if(empty($it['has_variants']))
                                    <input type="hidden" name="items[{{ $idx }}][variant_id]" class="edit-item-variant-hidden" value="{{ $it['variant_id'] ?? '' }}">
                                @endif

                                <div class="row g-2.5 align-items-center">
                                    <!-- Produit + Variante + Bouton Changer -->
                                    <div class="col-12 col-md-4">
                                        <div class="d-flex align-items-start gap-2.5">
                                            <div style="width: 46px; height: 46px; border-radius: 10px; overflow: hidden; background: #fff; border: 1px solid #e2e8f0; flex-shrink: 0; padding: 2px; display: flex; align-items: center; justify-content: center;">
                                                <img src="{{ $it['image'] ?: $fallbackThumb }}"
                                                     alt="{{ $it['product_name'] }}"
                                                     class="edit-item-thumb"
                                                     style="width: 100%; height: 100%; object-fit: contain;"
                                                     onerror="this.onerror=null; this.src='{{ $fallbackThumb }}';">
                                            </div>
                                            <div class="min-w-0 flex-grow-1">
                                                <div class="fw-bold text-dark small text-truncate edit-item-name" title="{{ $it['product_name'] }}">
                                                    {{ $it['product_name'] }}
                                                </div>
                                                <div class="text-muted d-flex align-items-center gap-1.5 flex-wrap" style="font-size: 0.72rem;">
                                                    <span class="font-monospace edit-item-sku">SKU: {{ $it['product_sku'] }}</span>
                                                </div>

                                                @if(!empty($it['has_variants']) && !empty($it['variants']))
                                                    <select name="items[{{ $idx }}][variant_id]"
                                                            class="form-select form-select-sm mt-1 edit-item-variant-select"
                                                            style="font-size: 0.75rem; padding-top: 2px; padding-bottom: 2px;"
                                                            onchange="onEditRowVariantChange('{{ $rowKey }}', this)">
                                                        @foreach($it['variants'] as $v)
                                                            <option value="{{ $v['id'] }}"
                                                                    data-price="{{ $v['price'] }}"
                                                                    data-sku="{{ $v['sku'] }}"
                                                                    data-image="{{ $v['image'] }}"
                                                                    {{ (int) ($it['variant_id'] ?? 0) === (int) $v['id'] ? 'selected' : '' }}>
                                                                {{ $v['name'] }} — {{ number_format((float) $v['price'], 2, '.', ' ') }} DH (Stock: {{ $v['stock'] }})
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                @elseif(!empty($it['variant_name']))
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle mt-1" style="font-size: 0.68rem;">
                                                        {{ $it['variant_name'] }}
                                                    </span>
                                                @endif

                                                <div class="mt-1">
                                                    <button type="button"
                                                            class="btn btn-xs btn-outline-primary rounded-pill px-2 py-0 fw-semibold"
                                                            style="font-size: 0.7rem;"
                                                            onclick="openEditProductModal('replace', '{{ $rowKey }}')">
                                                        <i class="fas fa-right-left me-1"></i>Changer produit
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Magasin / Dépôt -->
                                    <div class="col-12 col-sm-5 col-md-3">
                                        <label class="form-label small text-muted mb-0.5 d-md-none" style="font-size: 0.7rem;">Magasin / Dépôt</label>
                                        <select name="items[{{ $idx }}][store_id]"
                                                class="form-select form-select-sm edit-item-store-select"
                                                onchange="onEditRowStoreChange('{{ $rowKey }}', this)">
                                            <option value="">— Non assigné —</option>
                                            @foreach($stores ?? [] as $st)
                                                @php
                                                    $stRow = $ssMap->get($st->id);
                                                    $stQty = $stRow ? (int) $stRow['quantity'] : 0;
                                                    $stLoc = !empty($stRow['location_code']) ? ' [' . $stRow['location_code'] . ']' : '';
                                                    $stLabel = $st->name . ($hasAlloc ? " — Stock: {$stQty}{$stLoc}" : '');
                                                @endphp
                                                <option value="{{ $st->id }}" {{ (string) ($it['store_id'] ?? '') === (string) $st->id ? 'selected' : '' }}>
                                                    {{ $stLabel }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- Prix Unitaire -->
                                    <div class="col-6 col-sm-3 col-md-2">
                                        <label class="form-label small text-muted mb-0.5" style="font-size: 0.68rem;">Prix U. (DH)</label>
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               name="items[{{ $idx }}][price]"
                                               value="{{ number_format((float) $it['price'], 2, '.', '') }}"
                                               class="form-control form-control-sm fw-bold tabular-nums edit-item-price-input {{ ($it['cost_price'] ?? 0) > 0 && (float) $it['price'] <= (float) ($it['cost_price'] ?? 0) ? 'price-at-or-below-cost' : '' }}"
                                               oninput="onEditRowPriceOrQtyInput('{{ $rowKey }}')">
                                    </div>

                                    <!-- Quantité -->
                                    <div class="col-6 col-sm-4 col-md-3">
                                        <div class="d-flex align-items-end justify-content-between gap-2">
                                            <div>
                                                <label class="form-label small text-muted mb-0.5 d-block" style="font-size: 0.68rem;">Qté</label>
                                                <div class="edit-item-qty-stepper">
                                                    <button type="button" onclick="stepEditRowQty('{{ $rowKey }}', -1)" title="Diminuer">
                                                        <i class="fas fa-minus"></i>
                                                    </button>
                                                    <input type="number"
                                                           step="1"
                                                           min="1"
                                                           max="9999"
                                                           name="items[{{ $idx }}][quantity]"
                                                           value="{{ (int) $it['quantity'] }}"
                                                           class="tabular-nums edit-item-qty-input"
                                                           oninput="onEditRowPriceOrQtyInput('{{ $rowKey }}')">
                                                    <button type="button" onclick="stepEditRowQty('{{ $rowKey }}', 1)" title="Augmenter">
                                                        <i class="fas fa-plus"></i>
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="text-end ms-auto">
                                                <div class="fw-extrabold text-dark small tabular-nums edit-item-subtotal-label">
                                                    {{ currency($rowSubtotal) }}
                                                </div>
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-danger border-0 px-2 py-0.5 mt-0.5 edit-remove-item-btn"
                                                        onclick="removeEditItemRow('{{ $rowKey }}')"
                                                        title="Supprimer cet article de la commande">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Notes de commande -->
                <div class="product-form-card">
                    <div class="product-form-card-header">
                        <div>
                            <h2 class="product-form-card-title">
                                <i class="fas fa-comment-dots text-warning"></i> 4. Notes & Commentaires Internes
                            </h2>
                            <p class="product-form-card-subtitle">Instructions particulières pour l'équipe ou le livreur</p>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <textarea id="notes" 
                                  name="notes" 
                                  class="form-control @error('notes') is-invalid @enderror" 
                                  rows="4" 
                                  placeholder="Notes d'expédition, instructions livreur, remarques client...">{{ old('notes', $order->notes) }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Colonne Latérale (Droite) : Résumé et Actions -->
            <div class="col-12 col-lg-4">
                <!-- Résumé Rapide -->
                <div class="product-form-card mb-4 position-sticky" style="top: 20px;">
                    <div class="product-form-card-header">
                        <h2 class="product-form-card-title">
                            <i class="fas fa-receipt text-primary"></i> Synthèse Commande
                        </h2>
                    </div>

                    <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                        <div style="width: 42px; height: 42px; border-radius: 12px; background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%); color: #dc2626; font-weight: 800; font-size: 1rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1.5px solid #fca5a5;">
                            {{ strtoupper(substr($order->customer_name ?: 'C', 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-bold text-dark text-truncate">{{ $order->customer_name ?: 'Client invité' }}</div>
                            <div class="text-muted small text-truncate">{{ $order->customer_email ?: ($order->customer_phone ?: 'Aucun contact') }}</div>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-2 small tabular-nums">
                        <div class="d-flex justify-content-between align-items-center text-secondary">
                            <span>Total articles :</span>
                            <span class="fw-bold text-dark" id="editSummaryItemsCount">{{ $order->items->count() }} ({{ $order->items->sum('quantity') }} unités)</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center text-secondary">
                            <span>Sous-total HT :</span>
                            <span class="fw-semibold text-dark" id="editSummarySubtotalHt">{{ currency($order->subtotal) }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center text-secondary">
                            <span>TVA :</span>
                            <span class="fw-semibold text-dark" id="editSummaryTax">{{ currency($order->tax) }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center text-secondary">
                            <span>Livraison :</span>
                            <span class="fw-semibold text-dark" id="editSummaryShipping">{{ (float) $order->shipping_cost > 0 ? currency($order->shipping_cost) : 'Gratuite' }}</span>
                        </div>
                        @if($unbakedOrderDiscount > 0)
                            <div class="d-flex justify-content-between align-items-center text-success">
                                <span>Remise commande :</span>
                                <span class="fw-semibold" id="editSummaryDiscount">-{{ currency($unbakedOrderDiscount) }}</span>
                            </div>
                        @endif
                        <div class="pt-2 border-top d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark fs-6">Montant Total :</span>
                            <span class="fw-extrabold font-heading text-danger fs-5" id="editSummaryOrderTotal">{{ $order->formatted_total }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center text-muted" style="font-size: 0.75rem;">
                            <span>Enregistrée le :</span>
                            <span>{{ $order->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top">
                        <button type="submit" class="btn-brand-primary w-100 py-2.5 justify-content-center shadow-sm fw-bold">
                            <i class="fas fa-save me-2"></i> Enregistrer les modifications
                        </button>
                        <a href="{{ $editDetailRoute }}" class="btn btn-outline-secondary w-100 py-2 mt-2 rounded-pill text-center d-block text-decoration-none fw-semibold">
                            Annuler
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- Modal : Ajouter ou Remplacer un Produit -->
    <div class="modal fade" id="editOrderProductModal" tabindex="-1" aria-labelledby="editOrderProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom bg-light py-3 px-4">
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="editOrderProductModalLabel">
                            <i class="fas fa-box-open text-primary me-1.5"></i>
                            <span id="editModalTitleText">Ajouter un produit à la commande</span>
                        </h5>
                        <div class="small text-muted" id="editModalSubtitleText">Recherchez dans le catalogue et ajustez la variante, le dépôt, la quantité et le prix</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>

                <div class="modal-body p-3 p-md-4">
                    <div class="mb-3">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                            <input type="text"
                                   id="editModalProductSearch"
                                   class="form-control border-start-0"
                                   autocomplete="off"
                                   placeholder="Rechercher par nom de produit, SKU ou déclinaison...">
                        </div>
                    </div>

                    <div id="editModalProductResults" class="border rounded-3 overflow-auto mb-3" style="max-height: 240px; background: #ffffff;">
                        <div class="text-center text-muted small py-3">Chargement du catalogue...</div>
                    </div>

                    <!-- Configuration du produit sélectionné -->
                    <div id="editModalSelectedConfig" class="d-none p-3 rounded-3 border bg-light">
                        <div class="d-flex align-items-center gap-2.5 mb-3 pb-2.5 border-bottom">
                            <img id="editModalSelImg" src="{{ $fallbackThumb }}" alt="" style="width: 48px; height: 48px; object-fit: contain; border-radius: 8px; background: #fff; border: 1px solid #e2e8f0; padding: 2px;">
                            <div class="min-w-0 flex-grow-1">
                                <div class="fw-bold text-dark small text-truncate" id="editModalSelName"></div>
                                <div class="text-muted" style="font-size: 0.74rem;" id="editModalSelMeta"></div>
                            </div>
                        </div>

                        <div class="row g-2.5">
                            <div class="col-12 col-md-6 d-none" id="editModalVariantWrap">
                                <label class="form-label small fw-semibold text-dark mb-1">Variante / Déclinaison</label>
                                <select id="editModalVariantSelect" class="form-select form-select-sm"></select>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold text-dark mb-1">Magasin / Dépôt source</label>
                                <select id="editModalStoreSelect" class="form-select form-select-sm"></select>
                            </div>

                            <div class="col-6 col-md-4">
                                <label class="form-label small fw-semibold text-dark mb-1">Prix unitaire (DH)</label>
                                <input type="number" id="editModalPriceInput" class="form-control form-control-sm fw-bold" step="0.01" min="0">
                            </div>

                            <div class="col-6 col-md-4">
                                <label class="form-label small fw-semibold text-dark mb-1">Quantité</label>
                                <input type="number" id="editModalQtyInput" class="form-control form-control-sm fw-bold" step="1" min="1" max="9999" value="1">
                            </div>

                            <div class="col-12 col-md-4 d-flex flex-column justify-content-end">
                                <div class="small text-muted">Sous-total ligne :</div>
                                <div class="fw-extrabold text-danger fs-6 tabular-nums" id="editModalLineTotal">0.00 DH</div>
                            </div>
                        </div>
                        <div id="editModalStockHint" class="small mt-2"></div>
                    </div>
                </div>

                <div class="modal-footer bg-light border-top py-2.5 px-4">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Annuler</button>
                    <button type="button"
                            id="editModalConfirmBtn"
                            class="btn btn-sm btn-brand-primary rounded-pill px-3.5 fw-bold"
                            disabled
                            onclick="confirmEditModalSelection()">
                        <i class="fas fa-check me-1"></i> Confirmer
                    </button>
                </div>
            </div>
        </div>
    </div>

@push('scripts')
<script>
const EDIT_ORDER_CTX = {
    searchUrl: @json(route('orders.products.search')),
    fallbackImg: @json($fallbackThumb),
    stores: @json($editStoresPayload),
    initialItems: @json($initialEditItems),
    posZeroTaxMode: @json($posZeroTaxMode),
    taxRate: @json($editTaxRatePct / 100),
    unbakedOrderDiscount: @json($unbakedOrderDiscount),
    currencySymbol: @json(setting('currency_symbol', 'DH')),
    currencyPosition: @json(setting('currency_position', 'after')),
    currencyDecimals: @json((int) setting('currency_decimals', 2)),
    decimalSep: @json(setting('decimal_separator', '.')),
    thousandsSep: @json(setting('thousands_separator', ' ')),
};

const editOrderState = {
    rows: new Map(),
    nextCounter: EDIT_ORDER_CTX.initialItems.length + 1,
    modalMode: 'add', // 'add' | 'replace'
    targetRowKey: null,
    modalProducts: [],
    selectedModalProduct: null,
    modalSearchTimer: null,
    quickSearchTimer: null,
    quickProducts: [],
};

EDIT_ORDER_CTX.initialItems.forEach(it => {
    editOrderState.rows.set(String(it.row_key), Object.assign({}, it));
});

function fmtEditMoney(val) {
    const num = Number(val || 0);
    const dec = Number.isInteger(EDIT_ORDER_CTX.currencyDecimals) ? EDIT_ORDER_CTX.currencyDecimals : 2;
    const fixed = num.toFixed(dec);
    const parts = fixed.split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, EDIT_ORDER_CTX.thousandsSep);
    const numStr = parts.length > 1 ? parts.join(EDIT_ORDER_CTX.decimalSep) : parts[0];
    return EDIT_ORDER_CTX.currencyPosition === 'before'
        ? EDIT_ORDER_CTX.currencySymbol + numStr
        : numStr + ' ' + EDIT_ORDER_CTX.currencySymbol;
}

function escEditHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[s]));
}

function buildEditStoreSelectOptions(storeStocks, selectedStoreId) {
    const map = new Map();
    (storeStocks || []).forEach(ss => map.set(Number(ss.store_id), ss));
    const hasAlloc = map.size > 0;

    let html = '<option value="">— Non assigné —</option>';
    EDIT_ORDER_CTX.stores.forEach(st => {
        const ss = map.get(Number(st.id));
        const qty = ss ? Number(ss.quantity) : 0;
        const loc = ss && ss.location_code ? ` [${ss.location_code}]` : '';
        const label = st.name + (hasAlloc ? ` — Stock: ${qty}${loc}` : '');
        const sel = String(selectedStoreId ?? '') === String(st.id) ? 'selected' : '';
        html += `<option value="${st.id}" data-stock="${qty}" ${sel}>${escEditHtml(label)}</option>`;
    });
    return html;
}

function pickSmartStoreId(product, preferredStoreId, qty) {
    const map = new Map();
    (product.store_stocks || []).forEach(ss => map.set(Number(ss.store_id), Number(ss.quantity)));
    const hasAlloc = map.size > 0;

    if (preferredStoreId) {
        if (!hasAlloc || (map.get(Number(preferredStoreId)) || 0) >= qty) {
            return Number(preferredStoreId);
        }
    }

    let bestId = null;
    let bestQty = 0;
    map.forEach((stQty, stId) => {
        if (stQty > bestQty) {
            bestQty = stQty;
            bestId = stId;
        }
    });
    if (bestId) return bestId;

    const def = EDIT_ORDER_CTX.stores.find(s => s.is_default);
    return def ? Number(def.id) : null;
}

function reindexEditItemInputNames() {
    const rowEls = document.querySelectorAll('#editOrderItemsContainer .edit-order-item-row');
    rowEls.forEach((rowEl, idx) => {
        const idInp = rowEl.querySelector('.edit-item-id-input');
        const pidInp = rowEl.querySelector('.edit-item-product-id-input');
        const varHidden = rowEl.querySelector('.edit-item-variant-hidden');
        const varSelect = rowEl.querySelector('.edit-item-variant-select');
        const storeSel = rowEl.querySelector('.edit-item-store-select');
        const priceInp = rowEl.querySelector('.edit-item-price-input');
        const qtyInp = rowEl.querySelector('.edit-item-qty-input');

        if (idInp) idInp.name = `items[${idx}][id]`;
        if (pidInp) pidInp.name = `items[${idx}][product_id]`;
        if (varHidden) varHidden.name = `items[${idx}][variant_id]`;
        if (varSelect) varSelect.name = `items[${idx}][variant_id]`;
        if (storeSel) storeSel.name = `items[${idx}][store_id]`;
        if (priceInp) priceInp.name = `items[${idx}][price]`;
        if (qtyInp) qtyInp.name = `items[${idx}][quantity]`;
    });
}

function renderEditRowHtml(rowData, idx) {
    const rowKey = rowData.row_key;
    const subtotal = Math.max(0, Number(rowData.price || 0) * Math.max(1, parseInt(rowData.quantity, 10) || 1));
    const storeOpts = buildEditStoreSelectOptions(rowData.store_stocks, rowData.store_id);
    const imgSrc = rowData.image || EDIT_ORDER_CTX.fallbackImg;

    let variantControlHtml = '';
    let hiddenVariantInput = '';
    if (rowData.has_variants && Array.isArray(rowData.variants) && rowData.variants.length > 0) {
        const vOpts = rowData.variants.map(v => {
            const sel = Number(rowData.variant_id || 0) === Number(v.id) ? 'selected' : '';
            return `<option value="${v.id}" data-price="${v.price}" data-sku="${escEditHtml(v.sku)}" data-image="${escEditHtml(v.image || imgSrc)}" ${sel}>${escEditHtml(v.name)} — ${Number(v.price).toFixed(2)} DH (Stock: ${v.stock})</option>`;
        }).join('');
        variantControlHtml = `
            <select name="items[${idx}][variant_id]"
                    class="form-select form-select-sm mt-1 edit-item-variant-select"
                    style="font-size: 0.75rem; padding-top: 2px; padding-bottom: 2px;"
                    onchange="onEditRowVariantChange('${escEditHtml(rowKey)}', this)">
                ${vOpts}
            </select>
        `;
    } else {
        hiddenVariantInput = `<input type="hidden" name="items[${idx}][variant_id]" class="edit-item-variant-hidden" value="${rowData.variant_id || ''}">`;
        if (rowData.variant_name) {
            variantControlHtml = `<span class="badge bg-primary-subtle text-primary border border-primary-subtle mt-1" style="font-size: 0.68rem;">${escEditHtml(rowData.variant_name)}</span>`;
        }
    }

    return `
        <div class="edit-order-item-row ${rowData.is_new ? 'is-new-row' : ''}" data-row-key="${escEditHtml(rowKey)}">
            <input type="hidden" name="items[${idx}][id]" class="edit-item-id-input" value="${rowData.id || ''}">
            <input type="hidden" name="items[${idx}][product_id]" class="edit-item-product-id-input" value="${rowData.product_id}">
            ${hiddenVariantInput}

            <div class="row g-2.5 align-items-center">
                <div class="col-12 col-md-4">
                    <div class="d-flex align-items-start gap-2.5">
                        <div style="width: 46px; height: 46px; border-radius: 10px; overflow: hidden; background: #fff; border: 1px solid #e2e8f0; flex-shrink: 0; padding: 2px; display: flex; align-items: center; justify-content: center;">
                            <img src="${escEditHtml(imgSrc)}"
                                 alt="${escEditHtml(rowData.product_name)}"
                                 class="edit-item-thumb"
                                 style="width: 100%; height: 100%; object-fit: contain;"
                                 onerror="this.onerror=null; this.src='${escEditHtml(EDIT_ORDER_CTX.fallbackImg)}';">
                        </div>
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-bold text-dark small text-truncate edit-item-name" title="${escEditHtml(rowData.product_name)}">
                                ${escEditHtml(rowData.product_name)}
                            </div>
                            <div class="text-muted d-flex align-items-center gap-1.5 flex-wrap" style="font-size: 0.72rem;">
                                <span class="font-monospace edit-item-sku">SKU: ${escEditHtml(rowData.product_sku || 'N/A')}</span>
                            </div>
                            ${variantControlHtml}
                            <div class="mt-1">
                                <button type="button"
                                        class="btn btn-xs btn-outline-primary rounded-pill px-2 py-0 fw-semibold"
                                        style="font-size: 0.7rem;"
                                        onclick="openEditProductModal('replace', '${escEditHtml(rowKey)}')">
                                    <i class="fas fa-right-left me-1"></i>Changer produit
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-5 col-md-3">
                    <label class="form-label small text-muted mb-0.5 d-md-none" style="font-size: 0.7rem;">Magasin / Dépôt</label>
                    <select name="items[${idx}][store_id]"
                            class="form-select form-select-sm edit-item-store-select"
                            onchange="onEditRowStoreChange('${escEditHtml(rowKey)}', this)">
                        ${storeOpts}
                    </select>
                </div>

                <div class="col-6 col-sm-3 col-md-2">
                    <label class="form-label small text-muted mb-0.5" style="font-size: 0.68rem;">Prix U. (DH)</label>
                    <input type="number"
                           step="0.01"
                           min="0"
                           name="items[${idx}][price]"
                           value="${Number(rowData.price || 0).toFixed(2)}"
                           class="form-control form-control-sm fw-bold tabular-nums edit-item-price-input ${Number(rowData.cost_price || 0) > 0 && Number(rowData.price || 0) <= Number(rowData.cost_price || 0) ? 'price-at-or-below-cost' : ''}"
                           oninput="onEditRowPriceOrQtyInput('${escEditHtml(rowKey)}')">
                </div>

                <div class="col-6 col-sm-4 col-md-3">
                    <div class="d-flex align-items-end justify-content-between gap-2">
                        <div>
                            <label class="form-label small text-muted mb-0.5 d-block" style="font-size: 0.68rem;">Qté</label>
                            <div class="edit-item-qty-stepper">
                                <button type="button" onclick="stepEditRowQty('${escEditHtml(rowKey)}', -1)" title="Diminuer">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <input type="number"
                                       step="1"
                                       min="1"
                                       max="9999"
                                       name="items[${idx}][quantity]"
                                       value="${Math.max(1, parseInt(rowData.quantity, 10) || 1)}"
                                       class="tabular-nums edit-item-qty-input"
                                       oninput="onEditRowPriceOrQtyInput('${escEditHtml(rowKey)}')">
                                <button type="button" onclick="stepEditRowQty('${escEditHtml(rowKey)}', 1)" title="Augmenter">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>

                        <div class="text-end ms-auto">
                            <div class="fw-extrabold text-dark small tabular-nums edit-item-subtotal-label">
                                ${fmtEditMoney(subtotal)}
                            </div>
                            <button type="button"
                                    class="btn btn-sm btn-outline-danger border-0 px-2 py-0.5 mt-0.5 edit-remove-item-btn"
                                    onclick="removeEditItemRow('${escEditHtml(rowKey)}')"
                                    title="Supprimer cet article de la commande">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
}

window.onEditRowPriceOrQtyInput = function(rowKey) {
    const rowEl = document.querySelector(`#editOrderItemsContainer .edit-order-item-row[data-row-key="${rowKey}"]`);
    const state = editOrderState.rows.get(String(rowKey));
    if (!rowEl || !state) return;

    const priceInp = rowEl.querySelector('.edit-item-price-input');
    const qtyInp = rowEl.querySelector('.edit-item-qty-input');
    const subLbl = rowEl.querySelector('.edit-item-subtotal-label');

    const price = Math.max(0, parseFloat(priceInp?.value || '0') || 0);
    const qty = Math.max(1, parseInt(qtyInp?.value || '1', 10) || 1);

    state.price = price;
    state.quantity = qty;

    if (priceInp) {
        const itemCost = Number(state.cost_price || 0);
        priceInp.classList.toggle('price-at-or-below-cost', itemCost > 0 && price <= itemCost);
    }

    if (subLbl) {
        subLbl.textContent = fmtEditMoney(price * qty);
    }

    recalculateEditOrderTotals();
};

window.stepEditRowQty = function(rowKey, delta) {
    const rowEl = document.querySelector(`#editOrderItemsContainer .edit-order-item-row[data-row-key="${rowKey}"]`);
    if (!rowEl) return;
    const qtyInp = rowEl.querySelector('.edit-item-qty-input');
    if (!qtyInp) return;

    const cur = Math.max(1, parseInt(qtyInp.value || '1', 10) || 1);
    const next = Math.max(1, cur + delta);
    qtyInp.value = String(next);
    window.onEditRowPriceOrQtyInput(rowKey);
};

window.onEditRowStoreChange = function(rowKey, sel) {
    const state = editOrderState.rows.get(String(rowKey));
    if (state) {
        state.store_id = sel.value ? parseInt(sel.value, 10) : null;
    }
};

window.onEditRowVariantChange = function(rowKey, sel) {
    const rowEl = document.querySelector(`#editOrderItemsContainer .edit-order-item-row[data-row-key="${rowKey}"]`);
    const state = editOrderState.rows.get(String(rowKey));
    if (!rowEl || !state || !sel) return;

    const opt = sel.options[sel.selectedIndex];
    if (!opt) return;

    const newVarId = opt.value ? parseInt(opt.value, 10) : null;
    const newPrice = opt.dataset.price !== undefined ? parseFloat(opt.dataset.price) : state.price;
    const newSku = opt.dataset.sku || state.product_sku;
    const newImg = opt.dataset.image || state.image;

    state.variant_id = newVarId;
    state.price = newPrice;
    state.product_sku = newSku;
    state.image = newImg;

    const priceInp = rowEl.querySelector('.edit-item-price-input');
    if (priceInp) priceInp.value = Number(newPrice).toFixed(2);
    const skuEl = rowEl.querySelector('.edit-item-sku');
    if (skuEl) skuEl.textContent = `SKU: ${newSku}`;
    const thumbEl = rowEl.querySelector('.edit-item-thumb');
    if (thumbEl && newImg) thumbEl.src = newImg;

    window.onEditRowPriceOrQtyInput(rowKey);
};

window.removeEditItemRow = function(rowKey) {
    if (editOrderState.rows.size <= 1) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Au moins un article requis',
                text: 'Une commande doit contenir au moins un produit. Utilisez « Changer produit » pour remplacer cet article ou annulez la commande.',
                confirmButtonColor: '#dc2626',
            });
        } else {
            alert('Une commande doit contenir au moins un produit.');
        }
        return;
    }

    const rowEl = document.querySelector(`#editOrderItemsContainer .edit-order-item-row[data-row-key="${rowKey}"]`);
    if (rowEl) rowEl.remove();
    editOrderState.rows.delete(String(rowKey));

    reindexEditItemInputNames();
    recalculateEditOrderTotals();
};

window.applyBulkStoreEdit = function() {
    const bulkVal = document.getElementById('bulkApplyEditStore')?.value ?? '';
    document.querySelectorAll('#editOrderItemsContainer .edit-order-item-row').forEach(rowEl => {
        const sel = rowEl.querySelector('.edit-item-store-select');
        const rk = rowEl.getAttribute('data-row-key');
        if (sel) {
            sel.value = bulkVal;
            if (rk && editOrderState.rows.has(rk)) {
                editOrderState.rows.get(rk).store_id = bulkVal ? parseInt(bulkVal, 10) : null;
            }
        }
    });
};

function recalculateEditOrderTotals() {
    let itemsCount = 0;
    let totalUnits = 0;
    let itemsSum = 0;

    editOrderState.rows.forEach(st => {
        itemsCount += 1;
        const q = Math.max(1, parseInt(st.quantity, 10) || 1);
        const p = Math.max(0, parseFloat(st.price) || 0);
        totalUnits += q;
        itemsSum += (p * q);
    });
    itemsSum = Math.round(itemsSum * 100) / 100;

    const shipInp = document.getElementById('shipping_cost');
    const delivSel = document.getElementById('delivery_type');
    const shippingCost = (delivSel && delivSel.value === 'store')
        ? 0
        : Math.max(0, parseFloat(shipInp?.value || '0') || 0);

    const effDiscount = Math.min(EDIT_ORDER_CTX.unbakedOrderDiscount, itemsSum);
    const newTotal = Math.max(0, Math.round((itemsSum + shippingCost - effDiscount) * 100) / 100);

    let tax = 0;
    let subtotalHt = newTotal;
    if (!EDIT_ORDER_CTX.posZeroTaxMode) {
        tax = EDIT_ORDER_CTX.taxRate > 0
            ? Math.round((itemsSum - (itemsSum / (1 + EDIT_ORDER_CTX.taxRate))) * 100) / 100
            : 0;
        subtotalHt = Math.round((itemsSum - tax) * 100) / 100;
    }

    const badgeEl = document.getElementById('editItemsCountBadge');
    if (badgeEl) badgeEl.textContent = `${itemsCount} article${itemsCount > 1 ? 's' : ''}`;

    const cntEl = document.getElementById('editSummaryItemsCount');
    if (cntEl) cntEl.textContent = `${itemsCount} (${totalUnits} unité${totalUnits > 1 ? 's' : ''})`;

    const htEl = document.getElementById('editSummarySubtotalHt');
    if (htEl) htEl.textContent = fmtEditMoney(subtotalHt);

    const taxEl = document.getElementById('editSummaryTax');
    if (taxEl) taxEl.textContent = fmtEditMoney(tax);

    const shipEl = document.getElementById('editSummaryShipping');
    if (shipEl) shipEl.textContent = shippingCost > 0 ? fmtEditMoney(shippingCost) : 'Gratuite';

    const discEl = document.getElementById('editSummaryDiscount');
    if (discEl) discEl.textContent = '-' + fmtEditMoney(effDiscount);

    const totEl = document.getElementById('editSummaryOrderTotal');
    if (totEl) totEl.textContent = fmtEditMoney(newTotal);

    const hdrTotEl = document.getElementById('editHeaderOrderTotal');
    if (hdrTotEl) hdrTotEl.textContent = fmtEditMoney(newTotal);

    // Sync partial payment (Avance) max, presets, and remaining amount
    const paidInp = document.getElementById('paid_amount');
    const remLbl = document.getElementById('editPartialRemainingLabel');
    if (paidInp) {
        paidInp.max = newTotal.toFixed(2);
        paidInp.dataset.orderTotal = newTotal.toFixed(2);
        const paidNow = Math.max(0, parseFloat(paidInp.value || '0') || 0);
        if (remLbl) {
            remLbl.textContent = `Reste : ${Math.max(0, newTotal - paidNow).toFixed(2)} DH`;
        }
    }
    document.querySelectorAll('.edit-partial-pct-btn').forEach(btn => {
        const pct = parseInt(btn.dataset.pct || '0', 10);
        if (pct > 0) {
            const amt = (newTotal * (pct / 100)).toFixed(2);
            btn.dataset.amount = amt;
            btn.textContent = `${pct}% (${amt} DH)`;
        }
    });
}

// --- Modal Add / Replace Product ---
window.openEditProductModal = function(mode, rowKey = null) {
    editOrderState.modalMode = mode === 'replace' ? 'replace' : 'add';
    editOrderState.targetRowKey = rowKey;
    editOrderState.selectedModalProduct = null;

    const titleEl = document.getElementById('editModalTitleText');
    const subEl = document.getElementById('editModalSubtitleText');
    const confirmBtn = document.getElementById('editModalConfirmBtn');

    if (editOrderState.modalMode === 'replace' && rowKey && editOrderState.rows.has(String(rowKey))) {
        const cur = editOrderState.rows.get(String(rowKey));
        if (titleEl) titleEl.textContent = `Changer l'article : ${cur.product_name}`;
        if (subEl) subEl.textContent = 'Choisissez le nouveau produit de remplacement, sa variante, son dépôt et son prix';
    } else {
        if (titleEl) titleEl.textContent = 'Ajouter un produit à la commande';
        if (subEl) subEl.textContent = 'Recherchez dans le catalogue et ajustez la variante, le dépôt, la quantité et le prix';
    }

    document.getElementById('editModalSelectedConfig')?.classList.add('d-none');
    if (confirmBtn) confirmBtn.disabled = true;

    const searchInp = document.getElementById('editModalProductSearch');
    if (searchInp) searchInp.value = '';

    const modalEl = document.getElementById('editOrderProductModal');
    if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
        setTimeout(() => searchInp?.focus(), 220);
    }

    fetchEditModalProducts('');
};

async function fetchEditModalProducts(q) {
    const box = document.getElementById('editModalProductResults');
    if (!box) return;
    box.innerHTML = '<div class="text-center text-muted small py-3"><i class="fas fa-spinner fa-spin me-1"></i>Recherche...</div>';

    try {
        const res = await fetch(`${EDIT_ORDER_CTX.searchUrl}?q=${encodeURIComponent(q || '')}`, {
            headers: { 'Accept': 'application/json' },
        });
        const data = await res.json();
        editOrderState.modalProducts = Array.isArray(data.products) ? data.products : [];
        renderEditModalProducts(editOrderState.modalProducts);
    } catch (e) {
        box.innerHTML = '<div class="text-center text-danger small py-3">Impossible de charger le catalogue.</div>';
    }
}

function renderEditModalProducts(products) {
    const box = document.getElementById('editModalProductResults');
    if (!box) return;

    if (!products.length) {
        box.innerHTML = '<div class="text-center text-muted small py-3">Aucun produit trouvé.</div>';
        return;
    }

    box.innerHTML = products.map((p, idx) => {
        const isOut = p.track_inventory && !p.force_in_stock && p.stock <= 0;
        const storeBadges = Array.isArray(p.store_stocks) && p.store_stocks.length
            ? p.store_stocks.map(s => `<span class="badge ${s.quantity > 0 ? 'bg-primary-subtle text-primary border-primary-subtle' : 'bg-light text-muted'} border" style="font-size:0.64rem;">${escEditHtml(s.store_name)}: ${s.quantity}</span>`).join(' ')
            : `<span class="badge bg-light text-secondary border" style="font-size:0.64rem;">Stock: ${p.stock}</span>`;

        return `
            <button type="button"
                    class="w-100 text-start border-0 border-bottom bg-white p-2.5 d-flex align-items-center justify-content-between gap-2"
                    style="cursor:pointer;"
                    onclick="selectEditModalProduct(${idx})">
                <div class="d-flex align-items-center gap-2.5 min-w-0 flex-grow-1">
                    <img src="${escEditHtml(p.image || EDIT_ORDER_CTX.fallbackImg)}" alt="" style="width:40px;height:40px;object-fit:contain;border-radius:8px;background:#fff;border:1px solid #e2e8f0;padding:2px;flex-shrink:0;" onerror="this.onerror=null;this.src='${escEditHtml(EDIT_ORDER_CTX.fallbackImg)}';">
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-bold text-dark small text-truncate">${escEditHtml(p.name)}${p.has_variants ? ' <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size:0.62rem;">Variantes</span>' : ''}</div>
                        <div class="text-muted" style="font-size:0.7rem;">SKU: <span class="font-monospace">${escEditHtml(p.sku)}</span> &bull; Stock : <strong class="${isOut ? 'text-danger' : 'text-success'}">${p.force_in_stock ? 'En stock (forcé)' : p.stock}</strong></div>
                        <div class="mt-0.5 d-flex flex-wrap gap-1">${storeBadges}</div>
                    </div>
                </div>
                <div class="text-end flex-shrink-0">
                    <div class="fw-bold text-danger small">${fmtEditMoney(p.price)}</div>
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-2 mt-1" style="font-size:0.65rem;">Sélectionner</span>
                </div>
            </button>
        `;
    }).join('');
}

window.selectEditModalProduct = function(idx) {
    const product = editOrderState.modalProducts[idx];
    if (!product) return;
    populateEditModalSelection(product);
};

function populateEditModalSelection(product) {
    editOrderState.selectedModalProduct = product;
    document.getElementById('editModalSelectedConfig')?.classList.remove('d-none');
    document.getElementById('editModalSelImg').src = product.image || EDIT_ORDER_CTX.fallbackImg;
    document.getElementById('editModalSelName').textContent = product.name;
    document.getElementById('editModalSelMeta').textContent = `SKU: ${product.sku} • Stock total : ${product.force_in_stock ? 'Forcé en stock' : product.stock}`;

    const varWrap = document.getElementById('editModalVariantWrap');
    const varSel = document.getElementById('editModalVariantSelect');
    const storeSel = document.getElementById('editModalStoreSelect');
    const priceInp = document.getElementById('editModalPriceInput');
    const qtyInp = document.getElementById('editModalQtyInput');

    const targetRow = (editOrderState.modalMode === 'replace' && editOrderState.targetRowKey)
        ? editOrderState.rows.get(String(editOrderState.targetRowKey))
        : null;
    const defaultQty = targetRow ? Math.max(1, parseInt(targetRow.quantity, 10) || 1) : 1;
    if (qtyInp) qtyInp.value = String(defaultQty);

    if (product.has_variants && Array.isArray(product.variants) && product.variants.length > 0 && varWrap && varSel) {
        varWrap.classList.remove('d-none');
        varSel.innerHTML = product.variants.map(v =>
            `<option value="${v.id}" data-price="${v.price}" data-stock="${v.stock}" data-sku="${escEditHtml(v.sku)}" data-name="${escEditHtml(v.name)}" data-image="${escEditHtml(v.image || product.image || EDIT_ORDER_CTX.fallbackImg)}">${escEditHtml(v.name)} — ${fmtEditMoney(v.price)} (Stock: ${v.stock})</option>`
        ).join('');
        const chosen = product.variants.find(v => v.stock > 0) || product.variants[0];
        if (chosen) {
            varSel.value = String(chosen.id);
            if (priceInp) priceInp.value = Number(chosen.price).toFixed(2);
        }
    } else if (varWrap && varSel) {
        varWrap.classList.add('d-none');
        varSel.innerHTML = '';
        if (priceInp) priceInp.value = Number(product.price).toFixed(2);
    }

    // Prefer existing row's store or first existing row's store
    let preferredStoreId = targetRow?.store_id ?? null;
    if (!preferredStoreId && editOrderState.rows.size > 0) {
        const firstRow = editOrderState.rows.values().next().value;
        preferredStoreId = firstRow?.store_id ?? null;
    }
    const smartStoreId = pickSmartStoreId(product, preferredStoreId, defaultQty);
    if (storeSel) {
        storeSel.innerHTML = buildEditStoreSelectOptions(product.store_stocks, smartStoreId);
    }

    updateEditModalPreview();
    const confirmBtn = document.getElementById('editModalConfirmBtn');
    if (confirmBtn) confirmBtn.disabled = false;
}

function updateEditModalPreview() {
    const product = editOrderState.selectedModalProduct;
    if (!product) return;

    const qty = Math.max(1, parseInt(document.getElementById('editModalQtyInput')?.value || '1', 10) || 1);
    const price = Math.max(0, parseFloat(document.getElementById('editModalPriceInput')?.value || '0') || 0);
    const lineTotEl = document.getElementById('editModalLineTotal');
    if (lineTotEl) lineTotEl.textContent = fmtEditMoney(price * qty);

    const hintEl = document.getElementById('editModalStockHint');
    if (!hintEl) return;

    if (product.force_in_stock || !product.track_inventory) {
        hintEl.className = 'small mt-2 text-success fw-semibold';
        hintEl.innerHTML = '<i class="fas fa-check-circle me-1"></i>Produit disponible (sans blocage de stock).';
        return;
    }

    const varWrap = document.getElementById('editModalVariantWrap');
    const varSel = document.getElementById('editModalVariantSelect');
    const varOpt = (varWrap && !varWrap.classList.contains('d-none') && varSel) ? varSel.options[varSel.selectedIndex] : null;
    const globalOrVarStock = varOpt ? parseInt(varOpt.dataset.stock || '0', 10) : Number(product.stock || 0);

    const storeSel = document.getElementById('editModalStoreSelect');
    const storeId = storeSel?.value || '';
    const hasAlloc = Array.isArray(product.store_stocks) && product.store_stocks.length > 0;
    const storeOpt = (storeSel && storeSel.selectedIndex >= 0) ? storeSel.options[storeSel.selectedIndex] : null;
    const storeStock = (storeOpt && storeOpt.dataset.stock !== undefined) ? parseInt(storeOpt.dataset.stock, 10) : null;

    if (globalOrVarStock < qty) {
        hintEl.className = 'small mt-2 text-danger fw-semibold';
        hintEl.innerHTML = `<i class="fas fa-exclamation-triangle me-1"></i>Attention : stock insuffisant (${globalOrVarStock} dispo, ${qty} demandé).`;
    } else if (storeId && hasAlloc && storeStock !== null && storeStock < qty) {
        hintEl.className = 'small mt-2 text-danger fw-semibold';
        hintEl.innerHTML = `<i class="fas fa-exclamation-triangle me-1"></i>Attention : stock insuffisant dans ce dépôt (${storeStock} dispo, ${qty} demandé).`;
    } else {
        const disp = (storeId && hasAlloc && storeStock !== null) ? storeStock : globalOrVarStock;
        hintEl.className = 'small mt-2 text-success fw-semibold';
        hintEl.innerHTML = `<i class="fas fa-check-circle me-1"></i>Stock disponible : ${disp} unité(s).`;
    }
}

window.confirmEditModalSelection = function() {
    const product = editOrderState.selectedModalProduct;
    if (!product) return;

    const varWrap = document.getElementById('editModalVariantWrap');
    const varSel = document.getElementById('editModalVariantSelect');
    const storeSel = document.getElementById('editModalStoreSelect');
    const priceInp = document.getElementById('editModalPriceInput');
    const qtyInp = document.getElementById('editModalQtyInput');

    const hasVar = product.has_variants && Array.isArray(product.variants) && product.variants.length > 0 && varWrap && !varWrap.classList.contains('d-none');
    const varOpt = (hasVar && varSel) ? varSel.options[varSel.selectedIndex] : null;
    const variantId = varOpt ? parseInt(varOpt.value, 10) : null;
    const variantName = varOpt ? (varOpt.dataset.name || '') : '';
    const sku = varOpt ? (varOpt.dataset.sku || product.sku) : (product.sku || 'N/A');
    const img = varOpt ? (varOpt.dataset.image || product.image) : (product.image || EDIT_ORDER_CTX.fallbackImg);
    const storeId = storeSel?.value ? parseInt(storeSel.value, 10) : null;
    const price = Math.max(0, parseFloat(priceInp?.value || '0') || 0);
    const quantity = Math.max(1, parseInt(qtyInp?.value || '1', 10) || 1);

    const container = document.getElementById('editOrderItemsContainer');
    if (!container) return;

    if (editOrderState.modalMode === 'replace' && editOrderState.targetRowKey && editOrderState.rows.has(String(editOrderState.targetRowKey))) {
        const rk = String(editOrderState.targetRowKey);
        const existing = editOrderState.rows.get(rk);
        const updatedRow = {
            row_key: rk,
            id: existing.id, // keep existing OrderItem ID so backend replaces it atomically
            product_id: product.id,
            product_name: product.name,
            product_sku: sku,
            image: img,
            has_variants: Boolean(product.has_variants && product.variants?.length),
            variant_id: variantId,
            variant_name: variantName,
            variants: product.variants || [],
            store_id: storeId,
            store_stocks: product.store_stocks || [],
            price: price,
            quantity: quantity,
            is_new: existing.is_new,
        };
        editOrderState.rows.set(rk, updatedRow);

        const oldDom = container.querySelector(`.edit-order-item-row[data-row-key="${rk}"]`);
        if (oldDom) {
            oldDom.outerHTML = renderEditRowHtml(updatedRow, 0);
        }
    } else {
        const rk = 'new_' + (editOrderState.nextCounter++);
        const newRow = {
            row_key: rk,
            id: null,
            product_id: product.id,
            product_name: product.name,
            product_sku: sku,
            image: img,
            has_variants: Boolean(product.has_variants && product.variants?.length),
            variant_id: variantId,
            variant_name: variantName,
            variants: product.variants || [],
            store_id: storeId,
            store_stocks: product.store_stocks || [],
            price: price,
            quantity: quantity,
            is_new: true,
        };
        editOrderState.rows.set(rk, newRow);
        container.insertAdjacentHTML('beforeend', renderEditRowHtml(newRow, editOrderState.rows.size - 1));
    }

    reindexEditItemInputNames();
    recalculateEditOrderTotals();

    const modalEl = document.getElementById('editOrderProductModal');
    if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bootstrap.Modal.getInstance(modalEl)?.hide();
    }
};

// Quick inline search bar in Section 3
function initEditQuickSearch() {
    const inp = document.getElementById('editQuickAddSearch');
    const dd = document.getElementById('editQuickSearchDropdown');
    if (!inp || !dd) return;

    inp.addEventListener('input', function() {
        clearTimeout(editOrderState.quickSearchTimer);
        const q = this.value.trim();
        if (q.length < 1) {
            dd.classList.add('d-none');
            return;
        }
        editOrderState.quickSearchTimer = setTimeout(async () => {
            dd.classList.remove('d-none');
            dd.innerHTML = '<div class="p-2.5 text-center text-muted small"><i class="fas fa-spinner fa-spin me-1"></i>Recherche...</div>';
            try {
                const res = await fetch(`${EDIT_ORDER_CTX.searchUrl}?q=${encodeURIComponent(q)}`, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                editOrderState.quickProducts = Array.isArray(data.products) ? data.products : [];
                if (!editOrderState.quickProducts.length) {
                    dd.innerHTML = '<div class="p-2.5 text-center text-muted small">Aucun produit trouvé.</div>';
                    return;
                }
                dd.innerHTML = editOrderState.quickProducts.map((p, idx) => `
                    <button type="button"
                            class="w-100 text-start border-0 border-bottom bg-white px-3 py-2 d-flex align-items-center justify-content-between gap-2"
                            style="cursor:pointer;"
                            onclick="quickAddEditProduct(${idx})">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <img src="${escEditHtml(p.image || EDIT_ORDER_CTX.fallbackImg)}" alt="" style="width:34px;height:34px;object-fit:contain;border-radius:6px;border:1px solid #e2e8f0;padding:1px;background:#fff;">
                            <div class="min-w-0">
                                <div class="fw-bold text-dark small text-truncate">${escEditHtml(p.name)}</div>
                                <div class="text-muted" style="font-size:0.7rem;">SKU: ${escEditHtml(p.sku)} &bull; Stock: ${p.force_in_stock ? 'En stock' : p.stock}</div>
                            </div>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <div class="fw-bold text-danger small">${fmtEditMoney(p.price)}</div>
                            <span class="badge bg-success-subtle text-success rounded-pill" style="font-size:0.65rem;"><i class="fas fa-plus me-0.5"></i>Ajouter</span>
                        </div>
                    </button>
                `).join('');
            } catch (e) {
                dd.classList.add('d-none');
            }
        }, 220);
    });

    document.addEventListener('click', (e) => {
        if (!inp.contains(e.target) && !dd.contains(e.target)) {
            dd.classList.add('d-none');
        }
    });
}

window.quickAddEditProduct = function(idx) {
    const product = editOrderState.quickProducts[idx];
    const dd = document.getElementById('editQuickSearchDropdown');
    const inp = document.getElementById('editQuickAddSearch');
    if (dd) dd.classList.add('d-none');
    if (inp) inp.value = '';
    if (!product) return;

    // If product has variants, open the configuration modal pre-selected on this product
    if (product.has_variants && Array.isArray(product.variants) && product.variants.length > 0) {
        editOrderState.modalMode = 'add';
        editOrderState.targetRowKey = null;
        editOrderState.modalProducts = editOrderState.quickProducts;
        const modalEl = document.getElementById('editOrderProductModal');
        if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
        renderEditModalProducts(editOrderState.modalProducts);
        populateEditModalSelection(product);
        return;
    }

    let preferredStoreId = null;
    if (editOrderState.rows.size > 0) {
        preferredStoreId = editOrderState.rows.values().next().value?.store_id ?? null;
    }
    const smartStoreId = pickSmartStoreId(product, preferredStoreId, 1);

    const rk = 'new_' + (editOrderState.nextCounter++);
    const newRow = {
        row_key: rk,
        id: null,
        product_id: product.id,
        product_name: product.name,
        product_sku: product.sku || 'N/A',
        image: product.image || EDIT_ORDER_CTX.fallbackImg,
        has_variants: false,
        variant_id: null,
        variant_name: '',
        variants: [],
        store_id: smartStoreId,
        store_stocks: product.store_stocks || [],
        price: Number(product.price || 0),
        quantity: 1,
        is_new: true,
    };

    editOrderState.rows.set(rk, newRow);
    const container = document.getElementById('editOrderItemsContainer');
    if (container) {
        container.insertAdjacentHTML('beforeend', renderEditRowHtml(newRow, editOrderState.rows.size - 1));
    }
    reindexEditItemInputNames();
    recalculateEditOrderTotals();
};

function syncOrderEditStatusColor(sel) {
    if (!sel) return;
    const themeMap = {
        'pending':       { bg: '#c06700', border: '#9e5400', color: '#ffffff' },
        'en_traitement': { bg: '#ffc708', border: '#d9a400', color: '#1e293b' },
        'en_demande':    { bg: '#c61aff', border: '#a800e0', color: '#ffffff' },
        'reserved':   { bg: '#7c3aed', border: '#6d28d9', color: '#ffffff' },
        'processing': { bg: '#2563eb', border: '#1d4ed8', color: '#ffffff' },
        'ready':      { bg: 'rgb(133 144 0)', border: 'rgb(107 116 0)', color: '#ffffff' },
        'shipped':    { bg: '#0093ac', border: '#0e7490', color: '#ffffff' },
        'delivered':  { bg: 'rgb(70 163 0)', border: 'rgb(56 130 0)', color: '#ffffff' },
        'cancelled':  { bg: '#dc2626', border: '#b91c1c', color: '#ffffff' },
        'retour':     { bg: '#ea580c', border: '#c2410c', color: '#ffffff' }
    };
    const theme = themeMap[(sel.value || '').toLowerCase()] || themeMap.pending;
    sel.style.backgroundColor = theme.bg;
    sel.style.borderColor = theme.border;
    sel.style.color = theme.color;
}

(function () {
    function initOrderEditPage() {
        const statusSelect = document.getElementById('status');
        const paySelect = document.getElementById('payment_status');
        if (!statusSelect || statusSelect.dataset.statusBound === '1') return;
        statusSelect.dataset.statusBound = '1';

        initEditQuickSearch();

        document.getElementById('editModalProductSearch')?.addEventListener('input', function() {
            clearTimeout(editOrderState.modalSearchTimer);
            const q = this.value.trim();
            editOrderState.modalSearchTimer = setTimeout(() => fetchEditModalProducts(q), 220);
        });
        document.getElementById('editModalVariantSelect')?.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            const priceInp = document.getElementById('editModalPriceInput');
            const imgEl = document.getElementById('editModalSelImg');
            if (opt && opt.dataset.price !== undefined && priceInp) {
                priceInp.value = Number(opt.dataset.price).toFixed(2);
            }
            if (opt && opt.dataset.image && imgEl) {
                imgEl.src = opt.dataset.image;
            }
            updateEditModalPreview();
        });
        document.getElementById('editModalStoreSelect')?.addEventListener('change', updateEditModalPreview);
        document.getElementById('editModalPriceInput')?.addEventListener('input', updateEditModalPreview);
        document.getElementById('editModalQtyInput')?.addEventListener('input', updateEditModalPreview);

        const cancelWrapper = document.getElementById('cancellationReasonWrapper');
        const cancelTextarea = document.getElementById('cancellation_reason');
        const enTraitementWrapper = document.getElementById('enTraitementReasonWrapper');
        const enTraitementTextarea = document.getElementById('en_traitement_reason');
        const retourWrapper = document.getElementById('retourReasonWrapper');
        const retourTextarea = document.getElementById('retour_reason');
        const origStatusVal = (statusSelect?.dataset.originalStatus || '').toLowerCase();

        function syncCancellationReasonField(shouldFocus = false) {
            if (!cancelWrapper || !cancelTextarea) return;
            const isCancelled = (statusSelect.value || '').toLowerCase() === 'cancelled';
            cancelWrapper.classList.toggle('d-none', !isCancelled);
            cancelTextarea.required = isCancelled;
            if (isCancelled && shouldFocus) {
                cancelTextarea.focus();
            }
        }

        function syncEnTraitementReasonField(shouldFocus = false) {
            if (!enTraitementWrapper || !enTraitementTextarea) return;
            const isEnTraitement = (statusSelect.value || '').toLowerCase() === 'en_traitement';
            enTraitementWrapper.classList.toggle('d-none', !isEnTraitement);
            enTraitementTextarea.required = isEnTraitement;
            if (isEnTraitement && shouldFocus) {
                enTraitementTextarea.focus();
            }
        }

        function syncRetourReasonField(shouldFocus = false) {
            if (!retourWrapper || !retourTextarea) return;
            const isRetour = (statusSelect.value || '').toLowerCase() === 'retour';
            retourWrapper.classList.toggle('d-none', !isRetour);
            retourTextarea.required = isRetour;
            if (isRetour && shouldFocus) {
                retourTextarea.focus();
            }
        }

        document.querySelectorAll('.edit-retour-preset-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                if (retourTextarea) {
                    retourTextarea.value = btn.dataset.reason || '';
                    retourTextarea.focus();
                }
            });
        });

        document.querySelectorAll('.edit-traitement-preset-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                if (enTraitementTextarea) {
                    enTraitementTextarea.value = btn.dataset.reason || '';
                    enTraitementTextarea.focus();
                }
            });
        });

        document.querySelectorAll('.edit-cancel-preset-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                if (cancelTextarea) {
                    cancelTextarea.value = btn.dataset.reason || '';
                    cancelTextarea.focus();
                }
            });
        });

        const partialWrapper = document.getElementById('partialPaymentWrapper');
        const paidAmountInput = document.getElementById('paid_amount');
        const partialRemainingLabel = document.getElementById('editPartialRemainingLabel');

        function updateEditPartialRemaining() {
            if (!paidAmountInput || !partialRemainingLabel) return;
            const total = parseFloat(paidAmountInput.dataset.orderTotal || '0') || 0;
            const paid = parseFloat(paidAmountInput.value || '0') || 0;
            const rem = Math.max(0, total - paid);
            partialRemainingLabel.textContent = `Reste : ${rem.toFixed(2)} DH`;
        }

        function syncPartialPaymentField() {
            if (!partialWrapper || !paySelect) return;
            const isPartial = (paySelect.value || '').toLowerCase() === 'partial';
            partialWrapper.classList.toggle('d-none', !isPartial);
            if (isPartial) updateEditPartialRemaining();
        }

        if (paySelect) {
            syncPartialPaymentField();
            paySelect.addEventListener('change', syncPartialPaymentField);
        }
        if (paidAmountInput) {
            paidAmountInput.addEventListener('input', updateEditPartialRemaining);
        }
        document.querySelectorAll('.edit-partial-pct-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                if (paidAmountInput) {
                    paidAmountInput.value = btn.dataset.amount || '0';
                    updateEditPartialRemaining();
                    paidAmountInput.focus();
                }
            });
        });

        syncOrderEditStatusColor(statusSelect);
        syncCancellationReasonField(false);
        syncEnTraitementReasonField(false);
        syncRetourReasonField(false);
        statusSelect.addEventListener('change', function() {
            syncOrderEditStatusColor(this);
            syncCancellationReasonField(true);
            syncEnTraitementReasonField(true);
            syncRetourReasonField(true);
        });
            syncOrderEditStatusColor(this);
            syncCancellationReasonField(true);
            syncEnTraitementReasonField(true);
            if (this.value === 'delivered' && paySelect) {
                paySelect.value = 'paid';
                syncPartialPaymentField();
            }
        });

        const deliverySelect = document.getElementById('delivery_type');
        const shippingInput = document.getElementById('shipping_cost');
        const shippingHint = document.getElementById('edit-shipping-hint');
        if (deliverySelect && shippingInput) {
            shippingInput.addEventListener('input', recalculateEditOrderTotals);
            deliverySelect.addEventListener('change', function () {
                const val = this.value;
                const suggested = parseFloat(this.dataset.suggestedShipping || '40') || 40;
                if (val === 'store') {
                    shippingInput.value = '0.00';
                    shippingInput.readOnly = true;
                    if (shippingHint) shippingHint.textContent = 'Store sélectionné : frais automatiquement fixés à 0 DH.';
                } else {
                    shippingInput.readOnly = false;
                    if (shippingHint) shippingHint.textContent = 'Saisissez ou confirmez le prix de livraison — le total sera recalculé automatiquement.';
                    const current = parseFloat(shippingInput.value || '0') || 0;
                    if (current === 0 && val !== '') {
                        shippingInput.value = suggested.toFixed(2);
                    }
                    shippingInput.focus();
                    shippingInput.select();
                }
                recalculateEditOrderTotals();
            });
            document.querySelectorAll('.edit-ship-preset-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    if (deliverySelect.value === 'store') return;
                    const p = parseFloat(btn.dataset.price || '0') || 0;
                    shippingInput.value = p.toFixed(2);
                    recalculateEditOrderTotals();
                    shippingInput.focus();
                });
            });
        }

        recalculateEditOrderTotals();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initOrderEditPage);
    } else {
        initOrderEditPage();
    }
})();
</script>
@endpush
@endsection
