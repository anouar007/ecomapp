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
            @if(!empty($isLatest))
                <span class="pcost-latest-badge">Dernier</span>
            @endif
            <span class="pcost-batch-ref">{{ $batch->reference ?: ('LOT #' . $batch->id) }}</span>
            @if(empty($hideVariantChip) && $batch->variant?->name)
                <span class="text-muted" style="font-size: 0.73rem;">· {{ html_entity_decode((string) $batch->variant->name, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</span>
            @endif
            @if($batch->arrived_at)
                <span class="text-muted" style="font-size: 0.73rem;">· {{ $batch->arrived_at->format('d/m/Y') }}</span>
            @endif
        </div>
    </div>

    <div class="pcost-batch-controls">
        {{-- Quantity Available from this Arrivage --}}
        <span class="pcost-avail-pill {{ $remQty > 0 ? 'has-stock' : 'no-stock' }}"
              title="Quantité disponible sur la quantité initiale reçue dans cet arrivage">
            <strong>{{ $remQty }}</strong> / {{ $initQty }}
        </span>

        {{-- Coût d'Achat of this Arrivage --}}
        <div class="input-group pcost-input-group pcost-batch-input-group">
            <input type="number"
                   step="0.01"
                   min="0"
                   inputmode="decimal"
                   class="form-control pcost-number-input pcost-batch-input {{ !empty($isVariantPrimary) ? 'pcost-variant-primary-input' : '' }}"
                   id="pcost-batch-input-{{ $batch->id }}"
                   data-product-id="{{ $product->id }}"
                   data-batch-id="{{ $batch->id }}"
                   @if($batch->variant_id) data-variant-id="{{ $batch->variant_id }}" @endif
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
