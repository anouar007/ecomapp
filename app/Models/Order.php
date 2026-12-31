<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use HasFactory, SoftDeletes, \App\Traits\LogsActivity;

    public const DELIVERY_TYPES = [
        'store' => 'Store',
        'our_team' => 'Livreur',
        'ozon' => 'Ozon',
        'autre' => 'Autre',
    ];

    public const INVOICE_REQUEST_STATUSES = [
        'en_attente' => 'En attente',
        'created' => 'Créée',
        'sent' => 'Envoyée',
    ];

    public const INVOICE_REQUEST_TYPES = [
        'client' => 'Client',
        'wina' => 'Wina',
    ];

    public function shouldHighlightClientInvoice(): bool
    {
        return (bool) $this->needs_invoice
            && $this->invoice_request_type === 'client'
            && ($this->invoice_request_status ?: 'en_attente') !== 'sent';
    }

    /**
     * Order statuses for which inventory must be deducted.
     * Orders in 'pending', 'en_traitement', 'en_demande', or 'cancelled' must NOT deduct stock.
     */
    public const STOCK_DEDUCTED_STATUSES = [
        'reserved',
        'processing',
        'ready',
        'shipped',
        'delivered',
        'livraison_incomplete',
    ];

    public const CANCELLATION_REASONS = [
        'Client injoignable / Ne répond pas',
        'Client a changé d\'avis',
        'Produit en rupture de stock',
        'Commande en double',
        'Adresse / Téléphone invalide',
        'Délai de livraison trop long',
        'Prix / Frais de livraison refusés',
    ];

    public const EN_TRAITEMENT_REASONS = [
        'Client ne répond pas (1er appel)',
        'Client a demandé d\'être rappelé plus tard',
        'En attente de confirmation WhatsApp',
        'Vérification disponibilité stock / dépôt',
        'En attente de virement / preuve de paiement',
        'Modification de commande demandée par le client',
        'Confirmation d\'adresse / ville de livraison',
    ];

    public const RETOUR_REASONS = [
        'Client absent / Injoignable à la livraison',
        'Colis refusé par le client',
        'Produit défectueux / Endommagé',
        'Erreur de produit / Mauvaise référence',
        'Client a changé d\'avis',
        'Délai de livraison dépassé',
        'Adresse incorrecte / Incomplète',
    ];

    protected $fillable = [
        'order_number',
        'is_devis',
        'devis_document_type',
        'user_id',
        'created_by',
        'confirmed_by',
        'confirmed_at',
        'customer_id',
        'customer_name',
        'customer_company',
        'customer_email',
        'customer_phone',
        'ice',
        'shipping_address',
        'shipping_city',
        'shipping_state',
        'shipping_zip',
        'shipping_country',
        'subtotal',
        'tax',
        'shipping_cost',
        'discount',
        'coupon_id',
        'coupon_code',
        'total',
        'tax_mode',
        'needs_invoice',
        'invoice_request_type',
        'invoice_request_status',
        'delivery_type',
        'ozon_tracking_number',
        'ozon_city_id',
        'ozon_city_name',
        'ozon_status_code',
        'ozon_status_label',
        'ozon_status_color',
        'ozon_delivery_note_ref',
        'ozon_delivered_fee',
        'ozon_returned_fee',
        'ozon_refused_fee',
        'ozon_synced_at',
        'ozon_payload',
        'paid_amount',
        'remaining_amount',
        'status',
        'en_traitement_reason',
        'en_traitement_at',
        'en_traitement_by',
        'cancellation_reason',
        'cancelled_at',
        'cancelled_by',
        'retour_reason',
        'retour_at',
        'retour_by',
        'deleted_by',
        'stock_deducted',
        'is_edited',
        'edited_at',
        'edited_by',
        'edit_summary',
        'payment_status',
        'payment_method',
        'payment_due_date',
        'payment_attachments',
        'transaction_id',
        'notes',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
        'payment_due_date' => 'date',
        'payment_attachments' => 'array',
        'confirmed_at' => 'datetime',
        'en_traitement_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'retour_at' => 'datetime',
        'edited_at' => 'datetime',
        'stock_deducted' => 'boolean',
        'is_edited' => 'boolean',
        'is_devis' => 'boolean',
        'ozon_delivered_fee' => 'decimal:2',
        'ozon_returned_fee' => 'decimal:2',
        'ozon_refused_fee' => 'decimal:2',
        'ozon_synced_at' => 'datetime',
        'ozon_payload' => 'array',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            if (empty($order->order_number)) {
                $order->order_number = 'ORD-' . strtoupper(uniqid());
            }
        });

        static::updating(function ($order) {
            // Permanently record the FIRST user who moves an order out of 'pending' ('En attente')
            if (
                empty($order->confirmed_by)
                && $order->isDirty('status')
                && strtolower((string) $order->getOriginal('status')) === 'pending'
                && strtolower((string) $order->status) !== 'pending'
            ) {
                $actorId = Auth::id();
                if ($actorId) {
                    $order->confirmed_by = $actorId;
                    $order->confirmed_at = $order->confirmed_at ?? now();
                }
            }
        });

        static::created(function ($order) {
            if (empty($order->customer_id)) {
                $cleanName = mb_strtolower(trim((string) ($order->customer_name ?? '')));
                $hasContact = !empty(trim((string) ($order->customer_phone ?? '')))
                    || !empty(trim((string) ($order->customer_email ?? '')));
                if (!$hasContact && in_array($cleanName, ['', 'client de passage', 'walk-in customer'], true)) {
                    return;
                }

                try {
                    $customer = Customer::findOrCreateFromOrder($order);
                    $order->customer_id = $customer->id;
                    $order->saveQuietly();
                } catch (\Throwable $e) {
                    // Ignore background sync errors
                }
            }
        });
    }

    /**
     * Get the customer associated with the order.
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * Get the staff user who created the POS / manual order.
     */
    public function createdByUser()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the first user who changed the order status from pending ('En attente').
     */
    public function confirmedByUser()
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /**
     * Get the matching Customer record (via customer_id or phone/email fallback).
     */
    public function getCustomerRecordAttribute()
    {
        if ($this->customer_id) {
            return $this->customer;
        }

        if (!empty($this->customer_phone)) {
            $customer = Customer::where('phone', trim($this->customer_phone))->first();
            if ($customer) return $customer;
        }

        if (!empty($this->customer_email)) {
            return Customer::where('email', trim($this->customer_email))->first();
        }

        return null;
    }

    /**
     * Check if customer is on the blacklist.
     */
    public function getIsBlacklistedAttribute(): bool
    {
        $c = $this->customer_record;
        return $c ? (bool) $c->is_blacklisted : false;
    }

    /**
     * Get the blacklist reason if blacklisted.
     */
    public function getBlacklistReasonAttribute(): ?string
    {
        $c = $this->customer_record;
        return $c ? $c->blacklist_reason : null;
    }

    /**
     * Get the customer loyalty tier.
     */
    public function getCustomerTierAttribute(): array
    {
        $c = $this->customer_record;
        if ($c) {
            return $c->tier;
        }

        return [
            'key' => 'bronze',
            'label' => 'Nouveau Client',
            'short' => 'Bronze',
            'icon' => 'fa-seedling',
            'badge_class' => 'bg-light text-secondary border',
            'style' => 'background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;',
            'description' => 'Nouveau client (Première commande)',
        ];
    }

    /**
     * Get the user that owns the order.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the admin/staff user who moved the order to En Traitement.
     */
    public function enTraitementByUser()
    {
        return $this->belongsTo(User::class, 'en_traitement_by');
    }

    /**
     * Get the admin/staff user who cancelled the order.
     */
    public function cancelledByUser()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Get the admin/staff user who marked the order as Retour.
     */
    public function retourByUser()
    {
        return $this->belongsTo(User::class, 'retour_by');
    }

    /**
     * Get the user who moved the order to trash (soft-deleted).
     */
    public function deletedByUser()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /**
     * Get the admin/staff user who last edited the order.
     */
    public function editedByUser()
    {
        return $this->belongsTo(User::class, 'edited_by');
    }

    /**
     * Mark this order as having been edited after creation.
     */
    public function markAsEdited(?int $userId = null, ?string $summary = null): void
    {
        $uid = $userId ?? Auth::id();
        $cleanSummary = $summary !== null ? mb_substr(trim($summary), 0, 250) : $this->edit_summary;

        $this->forceFill([
            'is_edited' => true,
            'edited_at' => now(),
            'edited_by' => $uid ?: $this->edited_by,
            'edit_summary' => $cleanSummary !== '' ? $cleanSummary : 'Commande modifiée',
        ])->saveQuietly();
    }

    /**
     * Scope a query to only include orders that have been edited.
     */
    public function scopeEdited($query)
    {
        return $query->where('is_edited', true);
    }

    /**
     * Rich French tooltip explaining who edited the order, when, and what changed.
     */
    public function getEditedTooltipAttribute(): string
    {
        $parts = ['Commande modifiée'];
        if ($this->relationLoaded('editedByUser') ? $this->editedByUser : ($this->edited_by ? $this->editedByUser : null)) {
            $parts[0] .= ' par ' . $this->editedByUser->name;
        }
        if ($this->edited_at) {
            $parts[0] .= ' le ' . $this->edited_at->format('d/m/Y à H:i');
        }
        if (!empty($this->edit_summary)) {
            $parts[] = $this->edit_summary;
        }

        return implode(' — ', $parts);
    }

    /**
     * Get the order items.
     */
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get the coupon applied to the order.
     */
    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * Get the invoice associated with the order.
     */
    public function invoice()
    {
        return $this->hasOne(Invoice::class)->where('type', 'invoice');
    }

    /**
     * Get the quote associated with the order.
     */
    public function quote()
    {
        return $this->hasOne(Invoice::class)->where('type', 'quote');
    }

    /**
     * Get formatted total.
     */
    public function getFormattedTotalAttribute()
    {
        return currency($this->total);
    }

    /**
     * Normalize order fiscal regime tag to 'ht' or 'ttc' (defaulting to 'ht').
     */
    public function getNormalizedTaxModeAttribute(): string
    {
        return strtolower((string) ($this->tax_mode ?: 'ht')) === 'ttc' ? 'ttc' : 'ht';
    }

    /**
     * Human-readable uppercase label ('TTC' or 'HT').
     */
    public function getTaxModeLabelAttribute(): string
    {
        return $this->normalized_tax_mode === 'ht' ? 'HT' : 'TTC';
    }

    /**
     * Normalize any external/alias delivery type input ('livreur' -> 'our_team')
     * to a canonical key in DELIVERY_TYPES, or null if invalid.
     */
    public static function normalizeDeliveryType(?string $value): ?string
    {
        $val = strtolower(trim((string) $value));
        if ($val === 'livreur') {
            return 'our_team';
        }

        return array_key_exists($val, self::DELIVERY_TYPES) ? $val : null;
    }

    /**
     * Normalize POS / order delivery type ('store', 'our_team' [Livreur], 'ozon', 'autre', or null).
     */
    public function getNormalizedDeliveryTypeAttribute(): ?string
    {
        return self::normalizeDeliveryType($this->delivery_type);
    }

    /**
     * Human-readable label for the delivery type ('Store', 'Livreur', 'Ozon', 'Autre', or null).
     */
    public function getDeliveryTypeLabelAttribute(): ?string
    {
        $key = $this->normalized_delivery_type;

        return $key !== null ? self::DELIVERY_TYPES[$key] : null;
    }

    /**
     * Determine whether this website order selected in-store pickup ("Retrait au magasin").
     */
    public function isStorePickupOrder(): bool
    {
        $addr = mb_strtolower(trim((string) $this->shipping_address));

        return str_starts_with($addr, 'retrait au magasin');
    }

    /**
     * Effective delivery type with automatic fallback for legacy/default orders
     * ('store' for POS or in-store pickup orders, 'ozon' for standard website deliveries).
     */
    public function getEffectiveDeliveryTypeAttribute(): string
    {
        if ($this->normalized_delivery_type !== null) {
            return $this->normalized_delivery_type;
        }

        return ($this->isPosOrder() || $this->isStorePickupOrder()) ? 'store' : 'ozon';
    }

    /**
     * Effective human-readable label for delivery type ('Store', 'Livreur', 'Ozon', or 'Autre').
     */
    public function getEffectiveDeliveryTypeLabelAttribute(): string
    {
        return self::DELIVERY_TYPES[$this->effective_delivery_type] ?? 'Ozon';
    }

    /**
     * Update shipping_cost and recalculate order total, payment balances,
     * linked invoices, and customer metrics cleanly.
     */
    public function applyShippingCost(float $newShippingCost): void
    {
        $oldShipping = round((float) ($this->shipping_cost ?? 0), 2);
        $newShipping = max(0.0, round($newShippingCost, 2));
        $delta = round($newShipping - $oldShipping, 2);

        if (abs($delta) < 0.005) {
            return;
        }

        $newTotal = max(0.0, round(((float) $this->total) + $delta, 2));

        $this->shipping_cost = $newShipping;
        $this->total = $newTotal;

        if ($this->payment_status === 'paid') {
            $this->paid_amount = $newTotal;
            $this->remaining_amount = 0;
        } elseif ($this->payment_status === 'partial' || (float) ($this->paid_amount ?? 0) > 0) {
            $paidNow = round((float) ($this->paid_amount ?? 0), 2);
            if ($paidNow >= $newTotal) {
                $this->payment_status = 'paid';
                $this->paid_amount = $newTotal;
                $this->remaining_amount = 0;
            } else {
                $this->remaining_amount = round($newTotal - $paidNow, 2);
            }
        } elseif ((float) ($this->remaining_amount ?? 0) > 0) {
            $this->remaining_amount = $newTotal;
        }

        $this->save();

        // Sync linked Invoices / Quotes if any exist for this order
        $linkedDocs = Invoice::where('order_id', $this->id)->get();
        foreach ($linkedDocs as $doc) {
            $docOldShipping = round((float) ($doc->getRawOriginal('shipping_cost') ?? $doc->shipping_cost ?? 0), 2);
            $docDelta = round($newShipping - $docOldShipping, 2);
            $docTotal = max(0.0, round(((float) ($doc->getRawOriginal('total_amount') ?? $doc->total_amount ?? 0)) + $docDelta, 2));

            $doc->update([
                'shipping_cost' => $newShipping,
                'total_amount' => $docTotal,
            ]);
        }

        if ($this->customer_id && ($customer = Customer::find($this->customer_id))) {
            $customer->recalculateMetrics();
        }
    }

    /**
     * Determine whether the order is tagged as Hors Taxes (HT).
     */
    public function isHt(): bool
    {
        return $this->normalized_tax_mode === 'ht';
    }

    /**
     * Get status badge class.
     */
    public function getStatusBadgeClassAttribute()
    {
        return match($this->status) {
            'pending' => 'badge-warning',
            'en_traitement' => 'badge-gold',
            'en_demande' => 'badge-primary',
            'reserved' => 'badge-primary',
            'processing' => 'badge-info',
            'ready' => 'badge-lime',
            'shipped' => 'badge-primary',
            'delivered' => 'badge-success',
            'livraison_incomplete' => 'badge-livraison-incomplete',
            'cancelled' => 'badge-danger',
            'retour' => 'badge-retour',
            default => 'badge-secondary',
        };
    }

    /**
     * Get payment status badge class.
     */
    public function getPaymentStatusBadgeClassAttribute()
    {
        return match($this->payment_status) {
            'pending' => 'badge-warning',
            'paid' => 'badge-success',
            'failed' => 'badge-danger',
            'refunded' => 'badge-secondary',
            default => 'badge-secondary',
        };
    }

    /**
     * Summary of distinct assigned stores across this order's items.
     */
    public function getAssignedStoresAttribute()
    {
        return $this->items
            ->pluck('store')
            ->filter()
            ->unique('id')
            ->values();
    }

    /**
     * Adjust store-level ProductStock quantity without mutating global products.stock directly.
     */
    protected function adjustStoreStockDelta(int $productId, int $storeId, int $delta, ?int $variantId = null): ?array
    {
        if ($delta === 0) {
            return null;
        }

        // Keep the per-store variant (déclinaison) quantity in sync with the store movement
        $varBefore = $variantId ? ProductVariantStock::quantityFor($variantId, $storeId) : null;
        ProductVariantStock::applyDelta($variantId, $storeId, $delta);
        $varAfter = $variantId ? ProductVariantStock::quantityFor($variantId, $storeId) : null;

        $storeStock = ProductStock::where('product_id', $productId)
            ->where('store_id', $storeId)
            ->lockForUpdate()
            ->first();

        if ($delta < 0) {
            if (!$storeStock) {
                return $variantId ? ['before' => $varBefore ?? 0, 'after' => $varAfter ?? 0] : null;
            }
            $before = (int) $storeStock->quantity;
            $after = max(0, $before + $delta);
            $storeStock->update(['quantity' => $after]);

            return [
                'before' => $variantId ? ($varBefore ?? $before) : $before,
                'after' => $variantId ? ($varAfter ?? $after) : $after,
            ];
        }

        if (!$storeStock) {
            $storeStock = ProductStock::create([
                'product_id' => $productId,
                'store_id' => $storeId,
                'quantity' => 0,
                'min_quantity' => 2,
            ]);
        }

        $before = (int) $storeStock->quantity;
        $after = $before + $delta;
        $storeStock->update(['quantity' => $after]);

        return [
            'before' => $variantId ? ($varBefore ?? $before) : $before,
            'after' => $variantId ? ($varAfter ?? $after) : $after,
        ];
    }

    /**
     * Deduct inventory (per-item store + variant/global stock) once for this order.
     */
    public function deductStock(?int $userId = null, ?string $reason = null): void
    {
        if ($this->stock_deducted) {
            return;
        }

        DB::transaction(function () use ($userId, $reason) {
            $this->loadMissing(['items.product', 'items.variant']);
            $uid = $userId ?? Auth::id();
            $note = $reason ?: "Sortie commande #{$this->order_number}";

            foreach ($this->items as $item) {
                $qty = max(0, (int) $item->quantity);
                if ($qty <= 0 || !$item->product) {
                    continue;
                }

                $storeId = $item->store_id ? (int) $item->store_id : null;
                $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
                if (!$product) {
                    continue;
                }

                if ($item->variant_id) {
                    $variant = ProductVariant::whereKey($item->variant_id)->lockForUpdate()->first();
                    $variantBefore = (int) ($variant?->stock ?? 0);
                    $deductVar = min($variantBefore, $qty);
                    if ($variant && $deductVar > 0) {
                        $variant->decrement('stock', $deductVar);
                    }
                    $variant?->syncParentProductStock();

                    $storeRes = $storeId ? $this->adjustStoreStockDelta($product->id, $storeId, -$qty, (int) $item->variant_id) : null;
                    InventoryMovement::create([
                        'product_id' => $product->id,
                        'variant_id' => $item->variant_id,
                        'type' => 'out',
                        'quantity' => $qty,
                        'stock_before' => $storeRes ? $storeRes['before'] : $variantBefore,
                        'stock_after' => $storeRes ? $storeRes['after'] : max(0, $variantBefore - $qty),
                        'reference_type' => 'order',
                        'reference_id' => $this->id,
                        'from_location_id' => $storeId,
                        'reason' => $note,
                        'created_by' => $uid,
                    ]);
                } elseif ((bool) ($product->track_inventory ?? true)) {
                    $globalBefore = (int) ($product->stock ?? 0);
                    $newGlobal = max(0, $globalBefore - $qty);
                    $product->update([
                        'stock' => $newGlobal,
                        'stock_quantity' => $newGlobal,
                    ]);

                    $storeRes = $storeId ? $this->adjustStoreStockDelta($product->id, $storeId, -$qty) : null;
                    InventoryMovement::create([
                        'product_id' => $product->id,
                        'variant_id' => null,
                        'type' => 'out',
                        'quantity' => $qty,
                        'stock_before' => $storeRes ? $storeRes['before'] : $globalBefore,
                        'stock_after' => $storeRes ? $storeRes['after'] : $newGlobal,
                        'reference_type' => 'order',
                        'reference_id' => $this->id,
                        'from_location_id' => $storeId,
                        'reason' => $note,
                        'created_by' => $uid,
                    ]);

                    $product->checkStockLevel();
                }

                app(\App\Services\FifoBatchService::class)->allocateForOrderItem($item);
            }

            $this->stock_deducted = true;
            $this->saveQuietly();
        });
    }

    /**
     * Restore inventory (per-item store + variant/global stock) when order is reverted/cancelled/deleted.
     */
    public function restoreStock(?int $userId = null, ?string $reason = null): void
    {
        if (!$this->stock_deducted) {
            return;
        }

        DB::transaction(function () use ($userId, $reason) {
            $this->loadMissing(['items.product', 'items.variant']);
            $uid = $userId ?? Auth::id();
            $note = $reason ?: "Restitution commande #{$this->order_number}";

            foreach ($this->items as $item) {
                $qty = max(0, (int) $item->quantity);
                if ($qty <= 0 || !$item->product_id) {
                    continue;
                }

                $storeId = $item->store_id ? (int) $item->store_id : null;
                $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
                if (!$product) {
                    continue;
                }

                if ($item->variant_id) {
                    $variant = ProductVariant::whereKey($item->variant_id)->lockForUpdate()->first();
                    $variantBefore = (int) ($variant?->stock ?? 0);
                    if ($variant) {
                        $variant->increment('stock', $qty);
                        $variant->syncParentProductStock();
                    }

                    $storeRes = $storeId ? $this->adjustStoreStockDelta($product->id, $storeId, $qty, (int) $item->variant_id) : null;
                    InventoryMovement::create([
                        'product_id' => $product->id,
                        'variant_id' => $item->variant_id,
                        'type' => 'return',
                        'quantity' => $qty,
                        'stock_before' => $storeRes ? $storeRes['before'] : $variantBefore,
                        'stock_after' => $storeRes ? $storeRes['after'] : ($variantBefore + $qty),
                        'reference_type' => 'order',
                        'reference_id' => $this->id,
                        'to_location_id' => $storeId,
                        'reason' => $note,
                        'created_by' => $uid,
                    ]);
                } elseif ((bool) ($product->track_inventory ?? true)) {
                    $globalBefore = (int) ($product->stock ?? 0);
                    $newGlobal = $globalBefore + $qty;
                    $product->update([
                        'stock' => $newGlobal,
                        'stock_quantity' => $newGlobal,
                    ]);

                    $storeRes = $storeId ? $this->adjustStoreStockDelta($product->id, $storeId, $qty) : null;
                    InventoryMovement::create([
                        'product_id' => $product->id,
                        'variant_id' => null,
                        'type' => 'return',
                        'quantity' => $qty,
                        'stock_before' => $storeRes ? $storeRes['before'] : $globalBefore,
                        'stock_after' => $storeRes ? $storeRes['after'] : $newGlobal,
                        'reference_type' => 'order',
                        'reference_id' => $this->id,
                        'to_location_id' => $storeId,
                        'reason' => $note,
                        'created_by' => $uid,
                    ]);

                    $product->checkStockLevel();
                }
            }

            app(\App\Services\FifoBatchService::class)->reverseAllocationsForOrder($this);

            $this->stock_deducted = false;
            $this->saveQuietly();
        });
    }

    /**
     * Assign or reassign the fulfilling store/magasin/dépôt for a specific order item,
     * keeping store stocks and audit movements synchronized cleanly.
     */
    public function reassignItemStore(OrderItem $item, ?int $newStoreId, ?int $userId = null): array
    {
        if ((int) $item->order_id !== (int) $this->id) {
            throw new \InvalidArgumentException("Cet article n'appartient pas à cette commande.");
        }

        $newStoreId = $newStoreId ? (int) $newStoreId : null;
        $oldStoreId = $item->store_id ? (int) $item->store_id : null;

        if ($oldStoreId === $newStoreId) {
            $store = $newStoreId ? Store::find($newStoreId) : null;
            return [
                'changed' => false,
                'store_id' => $newStoreId,
                'store_name' => $store?->name,
                'stock_deducted' => (bool) $this->stock_deducted,
            ];
        }

        return DB::transaction(function () use ($item, $oldStoreId, $newStoreId, $userId) {
            $uid = $userId ?? Auth::id();
            $qty = max(0, (int) $item->quantity);
            $newStore = $newStoreId ? Store::findOrFail($newStoreId) : null;
            $oldStore = $oldStoreId ? Store::find($oldStoreId) : null;
            $product = $item->product;
            $trackInventory = $product ? (bool) ($product->track_inventory ?? true) : false;

            if ($newStoreId && $qty > 0 && $item->product_id && $trackInventory) {
                if ($item->variant_id) {
                    $hasVarAllocations = ProductVariantStock::where('product_variant_id', $item->variant_id)->exists();
                    if ($hasVarAllocations) {
                        $targetStock = ProductVariantStock::where('product_variant_id', $item->variant_id)
                            ->where('store_id', $newStoreId)
                            ->lockForUpdate()
                            ->first();
                        $available = (int) ($targetStock?->quantity ?? 0);
                        if ($available < $qty) {
                            $varLabel = $item->variant_name ? " ({$item->variant_name})" : '';
                            throw new \InvalidArgumentException(
                                "Stock insuffisant dans « {$newStore->name} » pour {$item->product_name}{$varLabel} ({$available} disponible(s), {$qty} requis)."
                            );
                        }
                    }
                } else {
                    $hasStoreAllocations = ProductStock::where('product_id', $item->product_id)->exists();
                    if ($hasStoreAllocations) {
                        $targetStock = ProductStock::where('product_id', $item->product_id)
                            ->where('store_id', $newStoreId)
                            ->lockForUpdate()
                            ->first();
                        $available = (int) ($targetStock?->quantity ?? 0);
                        if ($available < $qty) {
                            throw new \InvalidArgumentException(
                                "Stock insuffisant dans « {$newStore->name} » pour {$item->product_name} ({$available} disponible(s), {$qty} requis)."
                            );
                        }
                    }
                }
            }

            // If this order has already deducted stock, shift the deduction cleanly between stores
            // without changing global products.stock.
            if ($this->stock_deducted && $qty > 0 && $item->product_id && $trackInventory) {
                if ($oldStoreId) {
                    $resOld = $this->adjustStoreStockDelta($item->product_id, $oldStoreId, $qty, $item->variant_id ? (int) $item->variant_id : null);
                    InventoryMovement::create([
                        'product_id' => $item->product_id,
                        'variant_id' => $item->variant_id,
                        'type' => 'return',
                        'quantity' => $qty,
                        'stock_before' => $resOld ? $resOld['before'] : 0,
                        'stock_after' => $resOld ? $resOld['after'] : $qty,
                        'reference_type' => 'order',
                        'reference_id' => $this->id,
                        'to_location_id' => $oldStoreId,
                        'reason' => "Réaffectation commande #{$this->order_number}" . ($newStore ? " → {$newStore->name}" : ''),
                        'created_by' => $uid,
                    ]);
                }

                if ($newStoreId) {
                    $resNew = $this->adjustStoreStockDelta($item->product_id, $newStoreId, -$qty, $item->variant_id ? (int) $item->variant_id : null);
                    InventoryMovement::create([
                        'product_id' => $item->product_id,
                        'variant_id' => $item->variant_id,
                        'type' => 'out',
                        'quantity' => $qty,
                        'stock_before' => $resNew ? $resNew['before'] : 0,
                        'stock_after' => $resNew ? $resNew['after'] : 0,
                        'reference_type' => 'order',
                        'reference_id' => $this->id,
                        'from_location_id' => $newStoreId,
                        'reason' => "Prélèvement commande #{$this->order_number} ({$newStore->name})",
                        'created_by' => $uid,
                    ]);
                }

                if ($product) {
                    $product->checkStockLevel();
                }
            }

            $item->store_id = $newStoreId;
            $item->save();

            if (class_exists(ActivityLog::class)) {
                ActivityLog::log(
                    'updated',
                    $this,
                    [
                        'old' => ['store_id' => $oldStoreId],
                        'new' => ['store_id' => $newStoreId, 'item_id' => $item->id],
                    ],
                    "Dépôt article « {$item->product_name} » (Commande #{$this->order_number}) : " . ($oldStore?->name ?? 'Non assigné') . " → " . ($newStore?->name ?? 'Non assigné')
                );
            }

            return [
                'changed' => true,
                'store_id' => $newStoreId,
                'store_name' => $newStore?->name,
                'stock_deducted' => (bool) $this->stock_deducted,
            ];
        });
    }

    /**
     * Detect whether order->discount is already baked into item subtotals (e.g. POS orders)
     * rather than subtracted separately from sum(items.subtotal).
     */
    public function detectDiscountBakedInItems(): bool
    {
        $this->loadMissing('items');
        $itemsSum = round((float) $this->items->sum(
            fn (OrderItem $it) => $it->subtotal !== null
                ? (float) $it->subtotal
                : ((float) $it->price * (int) $it->quantity)
        ), 2);
        $shippingCost = round((float) ($this->shipping_cost ?? 0), 2);
        $orderDiscount = round((float) ($this->discount ?? 0), 2);
        $orderTotal = round((float) $this->total, 2);

        return $orderDiscount > 0 && abs(($itemsSum + $shippingCost) - $orderTotal) < 0.05;
    }

    /**
     * Restore a given quantity of stock for an order item (used when stock_deducted is true).
     */
    protected function restoreItemStockUnits(OrderItem $item, int $qty, ?int $uid, string $reason): void
    {
        if (!$this->stock_deducted || $qty <= 0 || !$item->product_id) {
            return;
        }

        $oldProduct = Product::whereKey((int) $item->product_id)->lockForUpdate()->first();
        if (!$oldProduct) {
            return;
        }

        $oldVariantId = $item->variant_id ? (int) $item->variant_id : null;
        $oldStoreId = $item->store_id ? (int) $item->store_id : null;

        if ($oldVariantId) {
            $oldVariant = ProductVariant::whereKey($oldVariantId)->lockForUpdate()->first();
            $varBefore = (int) ($oldVariant?->stock ?? 0);
            if ($oldVariant) {
                $oldVariant->increment('stock', $qty);
                $oldVariant->syncParentProductStock();
            }

            $storeRes = $oldStoreId ? $this->adjustStoreStockDelta($oldProduct->id, $oldStoreId, $qty, $oldVariantId) : null;
            InventoryMovement::create([
                'product_id' => $oldProduct->id,
                'variant_id' => $oldVariantId,
                'type' => 'return',
                'quantity' => $qty,
                'stock_before' => $storeRes ? $storeRes['before'] : $varBefore,
                'stock_after' => $storeRes ? $storeRes['after'] : ($varBefore + $qty),
                'reference_type' => 'order',
                'reference_id' => $this->id,
                'to_location_id' => $oldStoreId,
                'reason' => $reason,
                'created_by' => $uid,
            ]);
        } elseif ((bool) ($oldProduct->track_inventory ?? true)) {
            $globalBefore = (int) ($oldProduct->stock ?? 0);
            $newGlobal = $globalBefore + $qty;
            $oldProduct->update([
                'stock' => $newGlobal,
                'stock_quantity' => $newGlobal,
            ]);

            $storeRes = $oldStoreId ? $this->adjustStoreStockDelta($oldProduct->id, $oldStoreId, $qty) : null;
            InventoryMovement::create([
                'product_id' => $oldProduct->id,
                'variant_id' => null,
                'type' => 'return',
                'quantity' => $qty,
                'stock_before' => $storeRes ? $storeRes['before'] : $globalBefore,
                'stock_after' => $storeRes ? $storeRes['after'] : $newGlobal,
                'reference_type' => 'order',
                'reference_id' => $this->id,
                'to_location_id' => $oldStoreId,
                'reason' => $reason,
                'created_by' => $uid,
            ]);

            $oldProduct->checkStockLevel();
        }
    }

    /**
     * Validate global/variant and store stock availability when inventory is strictly tracked.
     */
    protected function validateTargetStockAvailability(
        Product $product,
        ?ProductVariant $variant,
        ?int $storeId,
        int $requiredQty,
        ?Store $store = null
    ): void {
        if ($requiredQty <= 0) {
            return;
        }

        $trackInventory = (bool) ($product->track_inventory ?? true);
        $forceInStock = (bool) ($product->force_in_stock ?? true);

        if (!$trackInventory || $forceInStock) {
            return;
        }

        // Unconverted or pending Devis requests do not deduct stock yet, so editing/adding items
        // on a Devis request before stock deduction should never be blocked by stock shortages.
        if ($this->isDevisRequest() && !$this->stock_deducted) {
            return;
        }

        if ($variant) {
            $avail = (int) ($variant->stock ?? 0);
            if ($avail < $requiredQty) {
                throw new \InvalidArgumentException(
                    "Stock insuffisant pour {$product->name} ({$variant->name}) : {$avail} disponible(s), {$requiredQty} requis."
                );
            }
        } else {
            $avail = (int) ($product->stock ?? 0);
            if ($avail < $requiredQty) {
                throw new \InvalidArgumentException(
                    "Stock insuffisant pour {$product->name} : {$avail} disponible(s), {$requiredQty} requis."
                );
            }
        }

        if ($storeId) {
            if ($variant) {
                $hasVarAllocations = ProductVariantStock::where('product_variant_id', $variant->id)->exists();
                if ($hasVarAllocations) {
                    $targetVarStock = ProductVariantStock::where('product_variant_id', $variant->id)
                        ->where('store_id', $storeId)
                        ->lockForUpdate()
                        ->first();
                    $storeAvail = (int) ($targetVarStock?->quantity ?? 0);
                    if ($storeAvail < $requiredQty) {
                        $storeName = $store?->name ?? Store::whereKey($storeId)->value('name') ?? "#{$storeId}";
                        throw new \InvalidArgumentException(
                            "Stock insuffisant dans « {$storeName} » pour {$product->name} ({$variant->name}) : {$storeAvail} disponible(s), {$requiredQty} requis."
                        );
                    }
                }
            } else {
                $hasStoreAllocations = ProductStock::where('product_id', $product->id)->exists();
                if ($hasStoreAllocations) {
                    $targetStock = ProductStock::where('product_id', $product->id)
                        ->where('store_id', $storeId)
                        ->lockForUpdate()
                        ->first();
                    $storeAvail = (int) ($targetStock?->quantity ?? 0);
                    if ($storeAvail < $requiredQty) {
                        $storeName = $store?->name ?? Store::whereKey($storeId)->value('name') ?? "#{$storeId}";
                        throw new \InvalidArgumentException(
                            "Stock insuffisant dans « {$storeName} » pour {$product->name} ({$storeAvail} disponible(s), {$requiredQty} requis)."
                        );
                    }
                }
            }
        }
    }

    /**
     * Deduct a given quantity of stock for a product/variant/store (used when stock_deducted is true).
     */
    protected function deductTargetStockUnits(
        Product $product,
        ?ProductVariant $variant,
        ?int $storeId,
        int $qty,
        ?int $uid,
        string $reason
    ): void {
        if (!$this->stock_deducted || $qty <= 0) {
            return;
        }

        $trackInventory = (bool) ($product->track_inventory ?? true);

        if ($variant) {
            $varBefore = (int) ($variant->stock ?? 0);
            $deductVar = min($varBefore, $qty);
            if ($deductVar > 0) {
                $variant->decrement('stock', $deductVar);
            }
            $variant->syncParentProductStock();

            $storeRes = $storeId ? $this->adjustStoreStockDelta($product->id, $storeId, -$qty, (int) $variant->id) : null;
            InventoryMovement::create([
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'type' => 'out',
                'quantity' => $qty,
                'stock_before' => $storeRes ? $storeRes['before'] : $varBefore,
                'stock_after' => $storeRes ? $storeRes['after'] : max(0, $varBefore - $qty),
                'reference_type' => 'order',
                'reference_id' => $this->id,
                'from_location_id' => $storeId,
                'reason' => $reason,
                'created_by' => $uid,
            ]);
        } elseif ($trackInventory) {
            $globalBefore = (int) ($product->stock ?? 0);
            $newGlobal = max(0, $globalBefore - $qty);
            $product->update([
                'stock' => $newGlobal,
                'stock_quantity' => $newGlobal,
            ]);

            $storeRes = $storeId ? $this->adjustStoreStockDelta($product->id, $storeId, -$qty) : null;
            InventoryMovement::create([
                'product_id' => $product->id,
                'variant_id' => null,
                'type' => 'out',
                'quantity' => $qty,
                'stock_before' => $storeRes ? $storeRes['before'] : $globalBefore,
                'stock_after' => $storeRes ? $storeRes['after'] : $newGlobal,
                'reference_type' => 'order',
                'reference_id' => $this->id,
                'from_location_id' => $storeId,
                'reason' => $reason,
                'created_by' => $uid,
            ]);

            $product->checkStockLevel();
        }
    }

    /**
     * Recalculate order subtotal, tax, discount, total, payment balances,
     * linked Invoices/Quotes (items + totals), credit ledger, and customer metrics.
     */
    public function recalculateFinancialsAndSync(bool $discountBakedInItems = false): float
    {
        $this->load('items');
        $newItemsSum = round((float) $this->items->sum(
            fn (OrderItem $it) => $it->subtotal !== null
                ? (float) $it->subtotal
                : ((float) $it->price * (int) $it->quantity)
        ), 2);

        $shippingCost = round((float) ($this->shipping_cost ?? 0), 2);
        $oldOrderDiscount = round((float) ($this->discount ?? 0), 2);

        if ($discountBakedInItems) {
            $newOrderDiscount = round((float) $this->items->sum('discount_amount'), 2);
            $newTotal = max(0.0, round($newItemsSum + $shippingCost, 2));
        } else {
            $newOrderDiscount = min($oldOrderDiscount, $newItemsSum);
            $newTotal = max(0.0, round($newItemsSum + $shippingCost - $newOrderDiscount, 2));
        }

        if ($this->isPosOrder() && (float) $this->tax == 0.0) {
            $newTax = 0.0;
            $newSubtotalNet = $newTotal;
        } else {
            $taxRate = floatval(setting('tax_rate', 20)) / 100;
            $newTax = $taxRate > 0 ? round($newItemsSum - ($newItemsSum / (1 + $taxRate)), 2) : 0.0;
            $newSubtotalNet = round($newItemsSum - $newTax, 2);
        }

        $oldRemaining = round((float) ($this->remaining_amount ?? 0), 2);

        $orderUpdates = [
            'subtotal' => $newSubtotalNet,
            'tax' => $newTax,
            'discount' => $newOrderDiscount,
            'total' => $newTotal,
        ];

        if ($this->payment_status === 'paid') {
            $orderUpdates['paid_amount'] = $newTotal;
            $orderUpdates['remaining_amount'] = 0;
        } elseif ($this->payment_status === 'partial' || (float) ($this->paid_amount ?? 0) > 0) {
            $paidNow = round((float) ($this->paid_amount ?? 0), 2);
            if ($paidNow >= $newTotal && $newTotal > 0) {
                $orderUpdates['payment_status'] = 'paid';
                $orderUpdates['paid_amount'] = $newTotal;
                $orderUpdates['remaining_amount'] = 0;
            } else {
                $clampedPaid = min($newTotal, max(0.0, $paidNow));
                $orderUpdates['paid_amount'] = $clampedPaid;
                $orderUpdates['remaining_amount'] = max(0.0, round($newTotal - $clampedPaid, 2));
            }
        } elseif ($this->payment_method === 'credit' || $oldRemaining > 0) {
            $orderUpdates['remaining_amount'] = $newTotal;
        }

        $this->update($orderUpdates);

        // Sync customer credit ledger transaction if a credit_given row exists for this order
        $newRemaining = round((float) ($this->remaining_amount ?? 0), 2);
        $remDelta = round($newRemaining - $oldRemaining, 2);
        if (abs($remDelta) >= 0.01 && $this->customer_id) {
            $creditTx = CustomerTransaction::where('order_id', $this->id)
                ->where('type', 'credit_given')
                ->latest('id')
                ->first();
            if ($creditTx && ($customer = Customer::find($this->customer_id))) {
                $creditTx->update([
                    'amount' => $newRemaining,
                    'balance_after' => round((float) $creditTx->balance_after + $remDelta, 2),
                ]);
                $customer->applyBalanceDelta($remDelta);
            }
        }

        // Synchronize linked Invoices / Quotes (items + financial totals)
        $linkedDocs = Invoice::where('order_id', $this->id)->with('items')->get();
        foreach ($linkedDocs as $doc) {
            $existingDocItems = $doc->items->values();
            foreach ($this->items->values() as $idx => $orderItem) {
                $invPayload = [
                    'product_id' => $orderItem->product_id,
                    'variant_id' => $orderItem->variant_id,
                    'product_name' => $orderItem->product_name,
                    'variant_name' => $orderItem->variant_name,
                    'product_sku' => $orderItem->product_sku,
                    'quantity' => (int) $orderItem->quantity,
                    'unit_price' => round((float) $orderItem->price, 2),
                    'total_price' => round((float) ($orderItem->subtotal ?? ($orderItem->price * $orderItem->quantity)), 2),
                ];

                if ($existingDocItems->has($idx)) {
                    $existingDocItems->get($idx)->update($invPayload);
                } else {
                    $doc->items()->create($invPayload);
                }
            }

            if ($existingDocItems->count() > $this->items->count()) {
                foreach ($existingDocItems->slice($this->items->count()) as $extraInvItem) {
                    $extraInvItem->delete();
                }
            }

            $docShipping = round((float) ($this->shipping_cost ?? 0), 2);
            $docTaxableProducts = max(0.0, round($newTotal - $docShipping, 2));
            $docRate = floatval($doc->getRawOriginal('tax_rate') ?? $doc->tax_rate ?? 20);
            $docSubtotalNet = $docRate > 0 ? round($docTaxableProducts / (1 + ($docRate / 100)), 2) : $docTaxableProducts;
            $docTax = round($docTaxableProducts - $docSubtotalNet, 2);

            $docPaymentStatus = match ($this->payment_status) {
                'paid' => 'paid',
                'partial' => 'partial',
                'pending', 'failed' => 'unpaid',
                default => $doc->payment_status,
            };

            $doc->update([
                'subtotal' => $docSubtotalNet,
                'tax_amount' => $docTax,
                'discount_amount' => $newOrderDiscount,
                'shipping_cost' => $docShipping,
                'total_amount' => $newTotal,
                'payment_status' => $docPaymentStatus,
            ]);
        }

        if ($this->customer_id && ($customer = Customer::find($this->customer_id))) {
            $customer->recalculateMetrics();
        }

        return $newTotal;
    }

    /**
     * Atomically update or replace an order item (product, variant, store, quantity, or unit price),
     * adjusting stock only by the required delta when stock_deducted is true and recalculating order,
     * payment balances, linked invoices/quotes, and customer metrics.
     */
    public function replaceItem(OrderItem $item, array $data, ?int $userId = null, ?bool $discountBakedOverride = null, bool $deferRecalculate = false): array
    {
        if ((int) $item->order_id !== (int) $this->id) {
            throw new \InvalidArgumentException("Cet article n'appartient pas à cette commande.");
        }

        if (strtolower((string) $this->status) === 'cancelled') {
            throw new \InvalidArgumentException("Impossible de modifier les produits d'une commande annulée.");
        }

        return DB::transaction(function () use ($item, $data, $userId, $discountBakedOverride, $deferRecalculate) {
            $uid = $userId ?? Auth::id();
            $discountBakedInItems = $discountBakedOverride ?? $this->detectDiscountBakedInItems();

            $oldProductId = $item->product_id ? (int) $item->product_id : null;
            $oldVariantId = $item->variant_id ? (int) $item->variant_id : null;
            $oldStoreId = $item->store_id ? (int) $item->store_id : null;
            $oldQty = max(0, (int) $item->quantity);
            $oldProductName = (string) $item->product_name;
            $oldVariantName = $item->variant_name;
            $oldPrice = round((float) $item->price, 2);
            $oldOrderTotal = round((float) $this->total, 2);
            $oldStore = $oldStoreId ? Store::find($oldStoreId) : null;

            $newProductId = isset($data['product_id']) ? (int) $data['product_id'] : (int) $oldProductId;
            $newVariantId = array_key_exists('variant_id', $data)
                ? (!empty($data['variant_id']) ? (int) $data['variant_id'] : null)
                : $oldVariantId;
            $newStoreId = array_key_exists('store_id', $data)
                ? (!empty($data['store_id']) ? (int) $data['store_id'] : null)
                : $oldStoreId;
            $newQuantity = max(1, (int) ($data['quantity'] ?? ($oldQty ?: 1)));
            $newStore = $newStoreId ? Store::findOrFail($newStoreId) : null;

            $sameTarget = ($oldProductId === $newProductId)
                && ((int) ($oldVariantId ?? 0) === (int) ($newVariantId ?? 0))
                && ((int) ($oldStoreId ?? 0) === (int) ($newStoreId ?? 0));

            if ($sameTarget) {
                $newProduct = Product::with('variants')->whereKey($newProductId)->lockForUpdate()->firstOrFail();
                $newVariant = $newVariantId
                    ? ProductVariant::where('product_id', $newProduct->id)->whereKey($newVariantId)->lockForUpdate()->first()
                    : null;

                $qtyDelta = $newQuantity - $oldQty;
                if ($qtyDelta > 0) {
                    $requiredAvailable = $this->stock_deducted ? $qtyDelta : $newQuantity;
                    $this->validateTargetStockAvailability($newProduct, $newVariant, $newStoreId, $requiredAvailable, $newStore);
                    $this->deductTargetStockUnits(
                        $newProduct,
                        $newVariant,
                        $newStoreId,
                        $qtyDelta,
                        $uid,
                        "Ajout quantité commande #{$this->order_number} (+{$qtyDelta} {$newProduct->name})"
                    );
                } elseif ($qtyDelta < 0) {
                    $this->restoreItemStockUnits(
                        $item,
                        abs($qtyDelta),
                        $uid,
                        "Réduction quantité commande #{$this->order_number} ({$qtyDelta} {$oldProductName})"
                    );
                }
            } else {
                // Restore old item stock FIRST if stock was already deducted
                if ($this->stock_deducted && $oldQty > 0 && $oldProductId) {
                    $this->restoreItemStockUnits(
                        $item,
                        $oldQty,
                        $uid,
                        "Modification produit commande #{$this->order_number} (retour {$oldProductName})"
                    );
                    app(\App\Services\FifoBatchService::class)->reverseAllocationsForOrderItem($item);
                }

                // Lock & validate new product, variant & store stock
                $newProduct = Product::with('variants')->whereKey($newProductId)->lockForUpdate()->firstOrFail();
                $newVariant = null;
                if ($newVariantId) {
                    $newVariant = ProductVariant::where('product_id', $newProduct->id)
                        ->whereKey($newVariantId)
                        ->lockForUpdate()
                        ->first();
                    if (!$newVariant) {
                        throw new \InvalidArgumentException('La variante sélectionnée est introuvable pour ce produit.');
                    }
                } elseif ($newProduct->has_variants && $newProduct->variants->isNotEmpty()) {
                    throw new \InvalidArgumentException('Veuillez sélectionner une variante pour ce produit.');
                }

                $this->validateTargetStockAvailability($newProduct, $newVariant, $newStoreId, $newQuantity, $newStore);

                $this->deductTargetStockUnits(
                    $newProduct,
                    $newVariant,
                    $newStoreId,
                    $newQuantity,
                    $uid,
                    "Modification produit commande #{$this->order_number} (sortie {$newProduct->name})"
                );
            }

            $catalogPrice = round($newVariant ? (float) $newVariant->price : (float) $newProduct->active_price, 2);
            $newUnitPrice = (isset($data['price']) && $data['price'] !== '' && $data['price'] !== null)
                ? round(max(0.0, (float) $data['price']), 2)
                : ($sameTarget ? $oldPrice : $catalogPrice);
            $newSubtotal = round($newUnitPrice * $newQuantity, 2);
            $newSku = ($newVariant && !empty($newVariant->sku))
                ? $newVariant->sku
                : ($newProduct->sku ?: 'N/A');

            $referencePrice = ($sameTarget && $item->original_price && (float) $item->original_price > $catalogPrice)
                ? round((float) $item->original_price, 2)
                : $catalogPrice;
            $perUnitDiscount = max(0.0, round($referencePrice - $newUnitPrice, 2));

            $priceChanged = abs($newUnitPrice - $oldPrice) >= 0.005;
            $qtyChanged = $newQuantity !== $oldQty;
            $anythingChanged = !$sameTarget || $priceChanged || $qtyChanged;

            $item->update([
                'product_id' => $newProduct->id,
                'variant_id' => $newVariant?->id,
                'store_id' => $newStoreId,
                'product_name' => $newProduct->name,
                'variant_name' => $newVariant?->name,
                'product_sku' => $newSku,
                'price' => $newUnitPrice,
                'original_price' => $perUnitDiscount > 0 ? $referencePrice : null,
                'discount_amount' => $perUnitDiscount > 0 ? round($perUnitDiscount * $newQuantity, 2) : 0,
                'discount_type' => $perUnitDiscount > 0 ? 'fixed' : null,
                'discount_value' => $perUnitDiscount > 0 ? $perUnitDiscount : 0,
                'quantity' => $newQuantity,
                'subtotal' => $newSubtotal,
            ]);

            if ($this->stock_deducted && $anythingChanged) {
                if ($sameTarget) {
                    app(\App\Services\FifoBatchService::class)->reverseAllocationsForOrderItem($item);
                }
                app(\App\Services\FifoBatchService::class)->allocateForOrderItem($item->fresh());
            } elseif (!$this->stock_deducted && \App\Models\StockBatchAllocation::where('order_item_id', $item->id)->exists()) {
                app(\App\Services\FifoBatchService::class)->reverseAllocationsForOrderItem($item);
            }

            $newTotal = $deferRecalculate
                ? $oldOrderTotal
                : $this->recalculateFinancialsAndSync($discountBakedInItems);

            $oldLabel = $oldProductName . ($oldVariantName ? " ({$oldVariantName})" : '');
            $newLabel = $newProduct->name . ($newVariant ? " ({$newVariant->name})" : '');

            if ($anythingChanged) {
                $shortSummary = ($oldProductId === $newProductId && (int) ($oldVariantId ?? 0) === (int) ($newVariantId ?? 0))
                    ? "Article modifié : {$newLabel} (x{$newQuantity} à {$newUnitPrice} DH)"
                    : "Produit remplacé : {$oldLabel} → {$newLabel}";

                if (!$deferRecalculate) {
                    $this->markAsEdited($uid, $shortSummary);
                }

                if (class_exists(ActivityLog::class)) {
                    $desc = ($oldProductId === $newProductId && (int) ($oldVariantId ?? 0) === (int) ($newVariantId ?? 0))
                        ? "Modification article « {$newLabel} » (Commande #{$this->order_number}) : x{$oldQty} à {$oldPrice} DH → x{$newQuantity} à {$newUnitPrice} DH"
                        : "Remplacement produit (Commande #{$this->order_number}) : « {$oldLabel} » (x{$oldQty}, " . ($oldStore?->name ?? 'Non assigné') . ") → « {$newLabel} » (x{$newQuantity}, " . ($newStore?->name ?? 'Non assigné') . ')';

                    ActivityLog::log(
                        'updated',
                        $this,
                        [
                            'old' => [
                                'product_name' => $oldLabel,
                                'quantity' => $oldQty,
                                'price' => $oldPrice,
                                'store_id' => $oldStoreId,
                                'total' => $oldOrderTotal,
                            ],
                            'new' => [
                                'product_name' => $newLabel,
                                'quantity' => $newQuantity,
                                'price' => $newUnitPrice,
                                'store_id' => $newStoreId,
                                'total' => $newTotal,
                            ],
                        ],
                        $desc
                    );
                }
            }

            return [
                'changed' => $anythingChanged,
                'old_label' => $oldLabel,
                'new_label' => $newLabel,
                'old_total' => $oldOrderTotal,
                'new_total' => $newTotal,
                'item' => $item->fresh(['product', 'variant', 'store']),
                'order' => $this->fresh(['items.product', 'items.variant', 'items.store']),
            ];
        });
    }

    /**
     * Add a new product/variant line item to this order, deducting stock when stock_deducted is true
     * and synchronizing order totals, payment balances, invoices/quotes, and customer metrics.
     */
    public function addItem(array $data, ?int $userId = null, ?bool $discountBakedOverride = null, bool $deferRecalculate = false): array
    {
        if (strtolower((string) $this->status) === 'cancelled') {
            throw new \InvalidArgumentException("Impossible d'ajouter un produit à une commande annulée.");
        }

        return DB::transaction(function () use ($data, $userId, $discountBakedOverride, $deferRecalculate) {
            $uid = $userId ?? Auth::id();
            $discountBakedInItems = $discountBakedOverride ?? $this->detectDiscountBakedInItems();
            $oldOrderTotal = round((float) $this->total, 2);

            $productId = (int) $data['product_id'];
            $variantId = !empty($data['variant_id']) ? (int) $data['variant_id'] : null;
            $storeId = !empty($data['store_id']) ? (int) $data['store_id'] : null;
            $quantity = max(1, (int) ($data['quantity'] ?? 1));
            $store = $storeId ? Store::findOrFail($storeId) : null;

            $product = Product::with('variants')->whereKey($productId)->lockForUpdate()->firstOrFail();
            $variant = null;
            if ($variantId) {
                $variant = ProductVariant::where('product_id', $product->id)
                    ->whereKey($variantId)
                    ->lockForUpdate()
                    ->first();
                if (!$variant) {
                    throw new \InvalidArgumentException('La variante sélectionnée est introuvable pour ce produit.');
                }
            } elseif ($product->has_variants && $product->variants->isNotEmpty()) {
                throw new \InvalidArgumentException('Veuillez sélectionner une variante pour ce produit.');
            }

            $this->validateTargetStockAvailability($product, $variant, $storeId, $quantity, $store);

            $this->deductTargetStockUnits(
                $product,
                $variant,
                $storeId,
                $quantity,
                $uid,
                "Ajout article commande #{$this->order_number} (sortie {$product->name})"
            );

            $catalogPrice = round($variant ? (float) $variant->price : (float) $product->active_price, 2);
            $unitPrice = (isset($data['price']) && $data['price'] !== '' && $data['price'] !== null)
                ? round(max(0.0, (float) $data['price']), 2)
                : $catalogPrice;
            $subtotal = round($unitPrice * $quantity, 2);
            $sku = ($variant && !empty($variant->sku))
                ? $variant->sku
                : ($product->sku ?: 'N/A');
            $perUnitDiscount = max(0.0, round($catalogPrice - $unitPrice, 2));

            $item = OrderItem::create([
                'order_id' => $this->id,
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'store_id' => $storeId,
                'product_name' => $product->name,
                'variant_name' => $variant?->name,
                'product_sku' => $sku,
                'price' => $unitPrice,
                'original_price' => $perUnitDiscount > 0 ? $catalogPrice : null,
                'discount_amount' => $perUnitDiscount > 0 ? round($perUnitDiscount * $quantity, 2) : 0,
                'discount_type' => $perUnitDiscount > 0 ? 'fixed' : null,
                'discount_value' => $perUnitDiscount > 0 ? $perUnitDiscount : 0,
                'quantity' => $quantity,
                'subtotal' => $subtotal,
            ]);

            if ($this->stock_deducted) {
                app(\App\Services\FifoBatchService::class)->allocateForOrderItem($item);
            }

            $newTotal = $deferRecalculate
                ? $oldOrderTotal
                : $this->recalculateFinancialsAndSync($discountBakedInItems);

            $label = $product->name . ($variant ? " ({$variant->name})" : '');
            if (!$deferRecalculate) {
                $this->markAsEdited($uid, "Produit ajouté : {$label} (x{$quantity} à {$unitPrice} DH)");
            }
            if (class_exists(ActivityLog::class)) {
                ActivityLog::log(
                    'created',
                    $item,
                    [
                        'new' => [
                            'product_name' => $label,
                            'quantity' => $quantity,
                            'price' => $unitPrice,
                            'store_id' => $storeId,
                        ],
                    ],
                    "Ajout article « {$label} » (x{$quantity} à {$unitPrice} DH) sur la commande #{$this->order_number}"
                );
            }

            return [
                'label' => $label,
                'old_total' => $oldOrderTotal,
                'new_total' => $newTotal,
                'item' => $item->fresh(['product', 'variant', 'store']),
                'order' => $this->fresh(['items.product', 'items.variant', 'items.store']),
            ];
        });
    }

    /**
     * Remove an order item, restoring stock & reversing FIFO allocations when stock_deducted is true,
     * and synchronizing order totals, payment balances, invoices/quotes, and customer metrics.
     */
    public function removeItem(OrderItem $item, ?int $userId = null, ?bool $discountBakedOverride = null, bool $deferRecalculate = false, bool $allowTemporaryEmpty = false): array
    {
        if ((int) $item->order_id !== (int) $this->id) {
            throw new \InvalidArgumentException("Cet article n'appartient pas à cette commande.");
        }

        if (strtolower((string) $this->status) === 'cancelled' && !$allowTemporaryEmpty) {
            throw new \InvalidArgumentException("Impossible de supprimer un article d'une commande annulée.");
        }

        if (!$allowTemporaryEmpty && $this->items()->count() <= 1) {
            throw new \InvalidArgumentException("Une commande doit contenir au moins un article. Annulez ou supprimez la commande si nécessaire.");
        }

        return DB::transaction(function () use ($item, $userId, $discountBakedOverride, $deferRecalculate) {
            $uid = $userId ?? Auth::id();
            $discountBakedInItems = $discountBakedOverride ?? $this->detectDiscountBakedInItems();
            $oldOrderTotal = round((float) $this->total, 2);
            $oldQty = max(0, (int) $item->quantity);
            $oldPrice = round((float) $item->price, 2);
            $oldStoreId = $item->store_id ? (int) $item->store_id : null;
            $label = $item->product_name . ($item->variant_name ? " ({$item->variant_name})" : '');

            if ($this->stock_deducted && $oldQty > 0 && $item->product_id) {
                $this->restoreItemStockUnits(
                    $item,
                    $oldQty,
                    $uid,
                    "Suppression article commande #{$this->order_number} (retour {$item->product_name})"
                );
            }
            app(\App\Services\FifoBatchService::class)->reverseAllocationsForOrderItem($item);

            if (class_exists(ActivityLog::class)) {
                ActivityLog::log(
                    'deleted',
                    $this,
                    [
                        'old' => [
                            'product_name' => $label,
                            'quantity' => $oldQty,
                            'price' => $oldPrice,
                            'store_id' => $oldStoreId,
                        ],
                    ],
                    "Retrait article « {$label} » (x{$oldQty}) de la commande #{$this->order_number}"
                );
            }

            $item->delete();

            $newTotal = $deferRecalculate
                ? $oldOrderTotal
                : $this->recalculateFinancialsAndSync($discountBakedInItems);

            if (!$deferRecalculate) {
                $this->markAsEdited($uid, "Produit retiré : {$label} (x{$oldQty})");
            }

            return [
                'label' => $label,
                'old_total' => $oldOrderTotal,
                'new_total' => $newTotal,
                'order' => $this->fresh(['items.product', 'items.variant', 'items.store']),
            ];
        });
    }

    /**
     * Synchronize the full order items list from the edit order form:
     * removes omitted items, updates/replaces kept items, adds new items,
     * and recalculates totals, payments, invoices/quotes, and customer metrics atomically.
     */
    public function syncItemsFromPayload(array $submittedItems, ?int $userId = null): array
    {
        $normalizedRows = array_values(array_filter($submittedItems, fn ($r) => is_array($r) && !empty($r['product_id'])));
        if (empty($normalizedRows)) {
            throw new \InvalidArgumentException('La commande doit contenir au moins un produit.');
        }

        return DB::transaction(function () use ($normalizedRows, $userId) {
            $uid = $userId ?? Auth::id();
            $this->load('items');
            $discountBakedInItems = $this->detectDiscountBakedInItems();
            $existingById = $this->items->keyBy('id');

            $keptIds = collect($normalizedRows)
                ->pluck('id')
                ->filter(fn ($id) => !empty($id) && is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->all();

            $summaryParts = [];

            // 1. Remove deleted items first so their stock is freed before validating additions/replacements
            $removedLabels = [];
            foreach ($existingById as $existingId => $existingItem) {
                if (!in_array((int) $existingId, $keptIds, true)) {
                    $remRes = $this->removeItem($existingItem, $uid, $discountBakedInItems, true, true);
                    $removedLabels[] = $remRes['label'];
                }
            }
            if (!empty($removedLabels)) {
                $summaryParts[] = count($removedLabels) === 1
                    ? "Retiré : {$removedLabels[0]}"
                    : count($removedLabels) . ' articles retirés';
            }

            // 2. Update/replace existing items & add newly added items
            $seenIds = [];
            $updatedLabels = [];
            $addedLabels = [];
            foreach ($normalizedRows as $row) {
                $rowId = (!empty($row['id']) && is_numeric($row['id'])) ? (int) $row['id'] : null;
                if ($rowId && $existingById->has($rowId) && !in_array($rowId, $seenIds, true)) {
                    $seenIds[] = $rowId;
                    $updRes = $this->replaceItem($existingById->get($rowId), $row, $uid, $discountBakedInItems, true);
                    if (!empty($updRes['changed'])) {
                        $updatedLabels[] = $updRes['new_label'];
                    }
                } else {
                    $addRes = $this->addItem($row, $uid, $discountBakedInItems, true);
                    $addedLabels[] = $addRes['label'];
                }
            }
            if (!empty($updatedLabels)) {
                $summaryParts[] = count($updatedLabels) === 1
                    ? "Modifié : {$updatedLabels[0]}"
                    : count($updatedLabels) . ' articles modifiés';
            }
            if (!empty($addedLabels)) {
                $summaryParts[] = count($addedLabels) === 1
                    ? "Ajouté : {$addedLabels[0]}"
                    : count($addedLabels) . ' articles ajoutés';
            }

            $newTotal = $this->recalculateFinancialsAndSync($discountBakedInItems);
            $itemsChanged = !empty($summaryParts);

            if ($itemsChanged) {
                $this->markAsEdited($uid, implode(' • ', $summaryParts));
            }

            return [
                'items_changed' => $itemsChanged,
                'summary' => implode(' • ', $summaryParts),
                'new_total' => $newTotal,
                'order' => $this->fresh(['items.product', 'items.variant', 'items.store']),
            ];
        });
    }

    /**
     * Scope a query to exclude Devis requests (standard Orders only).
     */
    public function scopeRegularOrders($query)
    {
        return $query->where(function ($q) {
            $q->where('is_devis', false)->orWhereNull('is_devis');
        });
    }

    /**
     * Scope a query to include all realized sales channels for /orders/all:
     * Website orders + POS orders + Devis requests converted to Facture.
     */
    public function scopeAllSales($query)
    {
        return $query->where(function ($q) {
            $q->where('is_devis', false)
                ->orWhereNull('is_devis')
                ->orWhere(function ($dq) {
                    $dq->where('is_devis', true)
                        ->where('devis_document_type', 'facture');
                });
        });
    }

    /**
     * Scope a query to only include Devis requests from checkout.
     */
    public function scopeDevisRequests($query)
    {
        return $query->where('is_devis', true);
    }

    /**
     * Determine whether this record originated as a Devis request.
     */
    public function isDevisRequest(): bool
    {
        return (bool) ($this->is_devis ?? false);
    }

    /**
     * Determine whether a Devis request has been converted to Facture.
     */
    public function isDevisFacture(): bool
    {
        return $this->isDevisRequest() && strtolower((string) ($this->devis_document_type ?? '')) === 'facture';
    }

    /**
     * Determine whether this order/devis should currently have its stock deducted.
     * - Regular orders: ONLY when status is in STOCK_DEDUCTED_STATUSES (reserved, processing, ready, shipped, delivered).
     * - Devis requests: ONLY when converted to Facture AND status is in STOCK_DEDUCTED_STATUSES.
     */
    public function shouldHaveStockDeducted(): bool
    {
        $status = strtolower((string) ($this->status ?? 'pending'));

        if ($this->isDevisRequest()) {
            return $this->isDevisFacture() && in_array($status, self::STOCK_DEDUCTED_STATUSES, true);
        }

        return in_array($status, self::STOCK_DEDUCTED_STATUSES, true);
    }

    /**
     * Synchronize stock deduction/restoration idempotently based on the current status (and Facture state for Devis).
     */
    public function syncStockState(?int $userId = null, ?string $customReason = null): void
    {
        $shouldDeduct = $this->shouldHaveStockDeducted();

        if ($shouldDeduct && !$this->stock_deducted) {
            $this->deductStock(
                $userId ?? Auth::id(),
                $customReason ?: ($this->isDevisRequest()
                    ? "Validation Devis en Facture #{$this->order_number}"
                    : "Sortie stock commande #{$this->order_number}")
            );
            if ($this->invoice && !$this->invoice->stock_deducted) {
                $this->invoice->update(['stock_deducted' => true]);
            }
        } elseif (!$shouldDeduct && $this->stock_deducted) {
            $this->restoreStock(
                $userId ?? Auth::id(),
                $customReason ?: ($this->isDevisRequest()
                    ? "Retour stock Devis #{$this->order_number}"
                    : "Restitution stock commande #{$this->order_number}")
            );
            if ($this->invoice && $this->invoice->stock_deducted) {
                $this->invoice->update(['stock_deducted' => false]);
            }
        }
    }

    /**
     * Determine whether this order/devis should currently have its stock deducted.
     * For Devis requests: ONLY when converted to Facture AND status is out of 'pending' (and not 'cancelled').
     */
    public function shouldHaveStockDeductedForDevis(): bool
    {
        return $this->shouldHaveStockDeducted();
    }

    /**
     * Enforce the exact Devis stock rule idempotently.
     */
    public function syncDevisStockState(?int $userId = null, ?string $customReason = null): void
    {
        if (!$this->isDevisRequest()) {
            return;
        }

        $this->syncStockState($userId, $customReason);
    }

    /**
     * Scope a query to only include POS (in-store) orders (excluding Devis requests).
     */
    public function scopePos($query)
    {
        return $query->regularOrders()->where(function ($q) {
            $q->whereIn('shipping_address', ['Vente en boutique (POS)', 'Walk-in Customer'])
                ->orWhere('notes', 'like', '%POS%');
        });
    }

    /**
     * Scope a query to only include website / non-POS orders (excluding Devis requests).
     */
    public function scopeWebsite($query)
    {
        return $query->regularOrders()->where(function ($q) {
            $q->where(function ($sub) {
                $sub->whereNull('shipping_address')
                    ->orWhereNotIn('shipping_address', ['Vente en boutique (POS)', 'Walk-in Customer']);
            })->where(function ($sub) {
                $sub->whereNull('notes')
                    ->orWhere('notes', 'not like', '%POS%');
            });
        });
    }

    /**
     * Determine whether this order originated from the POS terminal.
     */
    public function isPosOrder(): bool
    {
        $address = (string) ($this->shipping_address ?? '');
        $notes = (string) ($this->notes ?? '');

        return in_array($address, ['Vente en boutique (POS)', 'Walk-in Customer'], true)
            || stripos($notes, 'POS') !== false;
    }

    /**
     * Get order items whose product is forced in stock while currently out of real stock.
     */
    public function forcedOutOfStockItems()
    {
        return $this->items->filter(fn (OrderItem $item) => $item->isForcedOutOfStock())->values();
    }

    /**
     * Normalized list of payment attachments (cheque photos, transfer slips, PDFs, etc.).
     */
    public function getPaymentAttachmentsListAttribute(): array
    {
        $raw = $this->payment_attachments;
        if (!is_array($raw) || empty($raw)) {
            return [];
        }

        $items = [];
        foreach ($raw as $entry) {
            $path = is_array($entry) ? ($entry['path'] ?? '') : (is_string($entry) ? $entry : '');
            $path = ltrim(trim((string) $path), '/');
            if ($path === '') {
                continue;
            }

            $name = is_array($entry) && !empty($entry['name'])
                ? (string) $entry['name']
                : basename($path);
            $mime = is_array($entry) ? (string) ($entry['mime'] ?? '') : '';
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $isImage = ($mime !== '' && str_starts_with(strtolower($mime), 'image/'))
                || in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);

            $url = (str_starts_with($path, 'http://') || str_starts_with($path, 'https://'))
                ? $path
                : asset('storage/' . $path);

            $items[] = [
                'path' => $path,
                'url' => $url,
                'name' => $name,
                'mime' => $mime,
                'is_image' => $isImage,
            ];
        }

        return $items;
    }
}
