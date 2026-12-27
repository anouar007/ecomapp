<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\ProductTag;
use App\Models\ProductVariant;
use App\Models\ProductVariantStock;
use App\Models\StockAlert;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class POSController extends Controller
{
    /**
     * Display POS terminal interface.
     */
    public function index()
    {
        $categories = Category::where('status', 'active')
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $brands = Brand::where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        $productTags = ProductTag::active()
            ->where('is_discount_tag', false)
            ->get(['id', 'name', 'icon']);

        $customers = Customer::where('status', 'active')
            ->select('id', 'name', 'email', 'phone', 'city', 'customer_code', 'credit_limit', 'current_balance')
            ->orderBy('name')
            ->get();

        $stores = Store::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $defaultStore = $stores->firstWhere('is_default', true) ?? $stores->first();

        $todayPosQuery = Order::pos()
            ->whereDate('created_at', today())
            ->where('status', '!=', 'cancelled');

        $todayPosCount = (clone $todayPosQuery)->count();
        $todayPosTotal = (float) (clone $todayPosQuery)->sum('total');

        return view('pos.index', compact(
            'categories',
            'brands',
            'productTags',
            'customers',
            'stores',
            'defaultStore',
            'todayPosCount',
            'todayPosTotal'
        ));
    }

    /**
     * Search products for POS (by name, SKU, variant SKU, category + subcategories/pivot, brand, and store stock).
     */
    public function search(Request $request)
    {
        $query = trim((string) $request->get('query', ''));
        $categoryId = $request->filled('category_id') ? (int) $request->get('category_id') : null;
        $brandId = $request->filled('brand_id') ? (int) $request->get('brand_id') : null;
        $tagId = $request->filled('tag_id') ? (int) $request->get('tag_id') : null;
        $storeId = $request->filled('store_id') ? (int) $request->get('store_id') : null;
        $stockFilter = (string) $request->get('stock_filter', 'all');

        $categoryIds = null;
        if ($categoryId) {
            $childIds = Category::where('parent_id', $categoryId)->pluck('id')->all();
            $categoryIds = array_values(array_unique(array_merge([$categoryId], $childIds)));
        }

        $matchedIds = null;
        if ($query !== '') {
            $matchedIds = \App\Services\ProductSearchService::getSearchProductIds(
                search: $query,
                activeOnly: false
            );
        }

        $productsQuery = Product::query()
            ->when($stockFilter === 'in_stock', function ($q) {
                $q->where('stock', '>', 0);
            })
            ->when($stockFilter === 'low_stock', function ($q) {
                $q->where('stock', '>', 0)->where('stock', '<=', 5);
            })
            ->when($stockFilter === 'out_of_stock' && !$storeId, function ($q) {
                $q->where('stock', '<=', 0);
            })
            ->when($query !== '', function ($q) use ($matchedIds) {
                if (empty($matchedIds)) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->whereIn('products.id', $matchedIds);
                }
            })
            ->when($categoryIds, function ($q) use ($categoryIds) {
                $q->where(function ($catQ) use ($categoryIds) {
                    $catQ->whereIn('category_id', $categoryIds)
                        ->orWhereHas('categories', function ($relQ) use ($categoryIds) {
                            $relQ->whereIn('categories.id', $categoryIds);
                        });
                });
            })
            ->when($brandId, function ($q) use ($brandId) {
                $q->where('brand_id', $brandId);
            })
            ->when($tagId, function ($q) use ($tagId) {
                $q->whereHas('activeTags', function ($tq) use ($tagId) {
                    $tq->where('product_tags.id', $tagId);
                });
            })
            ->with(['images', 'primaryImage', 'productCategory', 'storeStocks.store', 'activeTags']);

        if ($query !== '' && !empty($matchedIds)) {
            $idList = implode(',', array_map('intval', $matchedIds));
            $productsQuery->orderByRaw("FIELD(products.id, {$idList})");
        } else {
            $productsQuery->orderByRaw('CASE WHEN stock > 0 THEN 0 ELSE 1 END, name ASC');
        }

        $products = $productsQuery
            ->limit(250)
            ->get()
            ->map(fn ($product) => $this->formatPosProduct($product, $storeId))
            ->when($stockFilter === 'in_stock', fn ($col) => $col->filter(fn ($p) => $p['stock'] > 0))
            ->when($stockFilter === 'low_stock', fn ($col) => $col->filter(fn ($p) => $p['stock'] > 0 && $p['stock'] <= 5))
            ->when($stockFilter === 'out_of_stock', fn ($col) => $col->filter(fn ($p) => $p['stock'] <= 0))
            ->values();

        return response()->json($products);
    }

    /**
     * Format a Product model into the normalized POS catalog payload.
     */
    protected function formatPosProduct(Product $product, ?int $storeId = null): array
    {
        $product->loadMissing(['images', 'primaryImage', 'productCategory', 'storeStocks.store', 'activeTags', 'variants.storeStocks']);

        $tagsList = $product->activeTags
            ->map(fn (ProductTag $tag) => [
                'id' => (int) $tag->id,
                'name' => $tag->name,
                'icon' => $tag->icon,
                'inline_style' => $tag->inline_style,
            ])
            ->values()
            ->all();

        $categoryName = null;
        if ($product->productCategory) {
            $categoryName = $product->productCategory->name;
        } elseif (isset($product->category) && is_string($product->category)) {
            $categoryName = $product->category;
        }

        $globalStock = max(0, (int) $product->stock);
        if ($globalStock <= 0) {
            $availableStock = 0;
            $storesList = [];
        } else {
            $availableStock = $globalStock;
            if ($storeId && $product->storeStocks->isNotEmpty()) {
                $storeRow = $product->storeStocks->firstWhere('store_id', $storeId);
                $availableStock = max(0, (int) ($storeRow?->quantity ?? 0));
            }

            $storesList = $product->storeStocks
                ->filter(fn ($s) => $s->store && $s->store->is_active && (int) $s->quantity > 0)
                ->sortBy(fn ($s) => $s->store->sort_order ?? 999)
                ->map(fn ($s) => [
                    'id' => (int) $s->store_id,
                    'name' => $s->store->name,
                    'code' => $s->store->code,
                    'quantity' => (int) $s->quantity,
                    'badge_bg_color' => $s->store->resolved_badge_bg_color,
                    'badge_text_color' => $s->store->resolved_badge_text_color,
                    'badge_border_color' => $s->store->resolved_border_color,
                ])
                ->values()
                ->all();
        }

        $hasVariants = (bool) ($product->has_variants && $product->variants->isNotEmpty());
        $variantsList = [];
        if ($hasVariants) {
            $variantsList = $product->variants->map(function ($v) use ($storeId, $product) {
                $vStoreRec = $storeId ? $v->storeStocks->firstWhere('store_id', $storeId) : null;
                $vStock = $storeId && $v->storeStocks->isNotEmpty()
                    ? (int) ($vStoreRec->quantity ?? 0)
                    : (int) ($v->stock ?? 0);

                return [
                    'id' => (int) $v->id,
                    'name' => $v->name,
                    'sku' => $v->sku ?: ($product->sku ?: 'N/A'),
                    'price' => (float) ($v->price ?? $product->active_price),
                    'cost_price' => $v->cost_price !== null ? (float) $v->cost_price : ($product->cost_price !== null ? (float) $product->cost_price : null),
                    'stock' => $vStock,
                    'global_stock' => (int) ($v->stock ?? 0),
                    'image' => $v->image_url ?: $product->thumbnail,
                    'store_stocks' => (object) $v->storeQuantityMap(),
                ];
            })->values()->all();
        }

        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'price' => (float) $product->active_price,
            'cost_price' => $product->cost_price !== null ? (float) $product->cost_price : null,
            'regular_price' => (float) $product->price,
            'sale_price' => $product->sale_price !== null ? (float) $product->sale_price : null,
            'stock' => $availableStock,
            'global_stock' => $globalStock,
            'has_variants' => $hasVariants,
            'variants' => $variantsList,
            'stores' => $storesList,
            'tags' => $tagsList,
            'category' => $categoryName,
            'image' => $product->thumbnail,
        ];
    }

    /**
     * Quickly add stock to a product (in the chosen store or default store) directly from POS.
     */
    public function quickRestock(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99999'],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'active_store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'total_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'cost_input_mode' => ['nullable', 'in:unit,total'],
        ], [
            'quantity.min' => 'La quantité ajoutée doit être d\'au moins 1.',
            'unit_cost.min' => 'Le prix d\'achat unitaire ne peut pas être négatif.',
            'total_cost.min' => 'Le coût total ne peut pas être négatif.',
        ]);

        $product = Product::findOrFail((int) $validated['product_id']);
        $qty = (int) $validated['quantity'];
        $targetStoreId = !empty($validated['store_id'])
            ? (int) $validated['store_id']
            : Product::defaultStoreId();
        $activeStoreId = !empty($validated['active_store_id'])
            ? (int) $validated['active_store_id']
            : null;

        $options = [
            'store_id' => $targetStoreId,
            'reference_type' => 'pos_restock',
            'reason' => 'Approvisionnement rapide depuis la caisse POS',
        ];
        if (!empty($validated['variant_id'])) {
            $options['variant_id'] = (int) $validated['variant_id'];
        }

        if ($request->filled('unit_cost')) {
            $rawCost = (float) $validated['unit_cost'];
            $mode = $validated['cost_input_mode'] ?? 'unit';
            if ($mode === 'total' && $qty > 0) {
                $options['total_cost'] = round($rawCost, 2);
                $options['unit_cost'] = round($rawCost / $qty, 2);
            } else {
                $options['unit_cost'] = round($rawCost, 2);
                $options['total_cost'] = round($rawCost * $qty, 2);
            }
        } elseif ($request->filled('total_cost')) {
            $rawCost = (float) $validated['total_cost'];
            $options['total_cost'] = round($rawCost, 2);
            $options['unit_cost'] = $qty > 0 ? round($rawCost / $qty, 2) : round($rawCost, 2);
        }

        $adjusted = $product->adjustStock($qty, 'in', Auth::id(), $options);

        if (!$adjusted) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible d\'ajouter le stock pour ce produit.',
            ], 422);
        }

        $product->refresh();
        $product->syncStockFields((int) $product->stock, true);

        if ((int) $product->stock > 0) {
            StockAlert::where('product_id', $product->id)
                ->where('alert_type', 'out_of_stock')
                ->whereNull('acknowledged_at')
                ->update([
                    'acknowledged_at' => now(),
                    'acknowledged_by' => Auth::id(),
                    'notes' => 'Réapprovisionné depuis la caisse POS',
                ]);
        }

        if ((int) $product->stock > $product->getEffectiveThreshold()) {
            StockAlert::where('product_id', $product->id)
                ->where('alert_type', 'low_stock')
                ->whereNull('acknowledged_at')
                ->update([
                    'acknowledged_at' => now(),
                    'acknowledged_by' => Auth::id(),
                    'notes' => 'Réapprovisionné depuis la caisse POS',
                ]);
        }

        $formatted = $this->formatPosProduct($product->fresh(), $activeStoreId);
        $storeName = $targetStoreId ? (Store::whereKey($targetStoreId)->value('name') ?: null) : null;
        $variantName = !empty($validated['variant_id']) ? ProductVariant::whereKey((int) $validated['variant_id'])->value('name') : null;
        $restockMsg = "+{$qty} unité(s) ajoutée(s)" . ($variantName ? " pour {$variantName}" : '') . ($storeName ? " dans {$storeName}" : '') . '.';

        return response()->json([
            'success' => true,
            'message' => $restockMsg,
            'store_id' => $targetStoreId,
            'variant_id' => !empty($validated['variant_id']) ? (int) $validated['variant_id'] : null,
            'added_quantity' => $qty,
            'unit_cost' => $options['unit_cost'] ?? null,
            'total_cost' => $options['total_cost'] ?? null,
            'product' => $formatted,
        ]);
    }

    /**
     * Process POS order with per-item discounts, optional client saving (name, phone, city),
     * and store-level stock deduction.
     */
    public function processOrder(Request $request)
    {
        if ($request->filled('customer_phone')) {
            $request->merge([
                'customer_phone' => $this->normalizePhone10((string) $request->input('customer_phone')),
            ]);
        }

        if (is_string($request->input('items'))) {
            $decodedItems = json_decode($request->input('items'), true);
            if (is_array($decodedItems)) {
                $request->merge(['items' => $decodedItems]);
            }
        }

        foreach (['save_customer', 'is_partial_payment', 'needs_invoice'] as $boolField) {
            if ($request->has($boolField) && is_string($request->input($boolField))) {
                $parsedBool = filter_var($request->input($boolField), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($parsedBool !== null) {
                    $request->merge([$boolField => $parsedBool]);
                }
            }
        }

        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'regex:/^\d{10}$/'],
            'customer_city' => ['nullable', 'string', 'max:100'],
            'save_customer' => ['nullable', 'boolean'],
            'store_id' => ['nullable', 'exists:stores,id'],
            'payment_method' => ['required', 'string', 'max:50'],
            'payment_status' => [
                Rule::requiredIf(fn () => $request->input('payment_method') !== 'credit' && !$request->boolean('is_partial_payment')),
                'nullable',
                'string',
                'in:paid,partial,pending',
            ],
            'amount_received' => ['nullable', 'numeric', 'min:0'],
            'is_partial_payment' => ['nullable', 'boolean'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_due_date' => ['nullable', 'date'],
            'status' => ['required', 'string', 'in:delivered,pending,en_traitement,en_demande,reserved,processing,ready,shipped'],
            'delivery_type' => ['required', 'string', 'in:store,our_team,livreur,ozon,autre'],
            'tax_mode' => ['nullable', 'string', 'in:ttc,ht'],
            'needs_invoice' => ['nullable', 'boolean'],
            'invoice_request_type' => ['nullable', 'string', 'in:none,client,wina'],
            'customer_company' => ['nullable', 'string', 'max:255'],
            'ice' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', 'string', 'in:percent,fixed'],
            'payment_attachments' => ['nullable', 'array', 'max:10'],
            'payment_attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,gif,pdf', 'max:10240'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_type' => ['nullable', 'string', 'in:percent,fixed'],
            'items.*.store_id' => ['nullable', 'exists:stores,id'],
        ], [
            'payment_method.required' => 'Veuillez sélectionner un mode de paiement.',
            'payment_status.required' => 'Veuillez sélectionner un statut de paiement.',
            'status.required' => 'Veuillez sélectionner un statut de commande.',
            'delivery_type.required' => 'Veuillez sélectionner un type de livraison.',
            'customer_phone.regex' => 'Le numéro de téléphone doit contenir exactement 10 chiffres.',
            'payment_attachments.*.mimes' => 'Format non supporté (JPG, PNG, WEBP, GIF ou PDF uniquement).',
            'payment_attachments.*.max' => 'Chaque document ne doit pas dépasser 10 Mo.',
        ]);

        $storedAttachments = [];
        DB::beginTransaction();
        try {
            $explicitStoreId = !empty($validated['store_id']) ? (int) $validated['store_id'] : null;
            $fallbackStoreId = Store::where('is_active', true)->where('is_default', true)->value('id')
                ?? Store::where('is_active', true)->orderBy('sort_order')->value('id');
            $storeId = $explicitStoreId ?? $fallbackStoreId;

            $itemsNetSubtotal = 0;
            $totalItemDiscounts = 0;
            $orderItems = [];

            // Validate stock and calculate per-item discounts + totals
            foreach ($validated['items'] as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['product_id']);
                $variantId = !empty($item['variant_id']) ? (int) $item['variant_id'] : null;
                $variant = $variantId ? ProductVariant::where('product_id', $product->id)->lockForUpdate()->find($variantId) : null;
                $qty = (int) $item['quantity'];

                $availableStock = $variant ? (int) ($variant->stock ?? 0) : (int) ($product->stock ?? 0);
                if ($availableStock < $qty) {
                    DB::rollBack();
                    $nameLabel = $product->name . ($variant ? " ({$variant->name})" : '');
                    return response()->json([
                        'success' => false,
                        'message' => "Stock insuffisant pour {$nameLabel}. Disponible : {$availableStock}",
                    ], 400);
                }

                $itemExplicitStoreId = !empty($item['store_id']) ? (int) $item['store_id'] : $explicitStoreId;
                $itemStoreId = $itemExplicitStoreId ?? $storeId;

                if ($variant) {
                    $hasVarAllocations = ProductVariantStock::where('product_variant_id', $variant->id)->where('quantity', '>', 0)->exists();
                    if ($hasVarAllocations) {
                        if ($itemExplicitStoreId) {
                            $varStoreQty = ProductVariantStock::quantityFor($variant->id, $itemExplicitStoreId);
                            if ($varStoreQty < $qty) {
                                $storeName = Store::where('id', $itemExplicitStoreId)->value('name') ?? 'ce dépôt';
                                DB::rollBack();
                                return response()->json([
                                    'success' => false,
                                    'message' => "Stock insuffisant dans {$storeName} pour {$product->name} ({$variant->name}) ({$varStoreQty} disponible(s)).",
                                ], 400);
                            }
                            $itemStoreId = $itemExplicitStoreId;
                        } else {
                            $defaultVarQty = $fallbackStoreId ? ProductVariantStock::quantityFor($variant->id, $fallbackStoreId) : 0;
                            if ($defaultVarQty >= $qty) {
                                $itemStoreId = $fallbackStoreId;
                            } else {
                                $bestStoreId = ProductVariantStock::where('product_variant_id', $variant->id)
                                    ->where('quantity', '>=', $qty)
                                    ->orderByDesc('quantity')
                                    ->value('store_id');
                                if ($bestStoreId) {
                                    $itemStoreId = (int) $bestStoreId;
                                }
                            }
                        }
                    }
                } else {
                    $hasPositiveStoreAllocations = ProductStock::where('product_id', $product->id)
                        ->where('quantity', '>', 0)
                        ->exists();
                    if ($hasPositiveStoreAllocations) {
                        if ($itemExplicitStoreId) {
                            $storeStock = ProductStock::where('product_id', $product->id)
                                ->where('store_id', $itemExplicitStoreId)
                                ->lockForUpdate()
                                ->first();
                            $storeQty = (int) ($storeStock?->quantity ?? 0);
                            if ($storeQty < $qty) {
                                $storeName = Store::where('id', $itemExplicitStoreId)->value('name') ?? 'ce dépôt';
                                DB::rollBack();
                                return response()->json([
                                    'success' => false,
                                    'message' => "Stock insuffisant dans {$storeName} pour {$product->name} ({$storeQty} disponible(s)).",
                                ], 400);
                            }
                            $itemStoreId = $itemExplicitStoreId;
                        } else {
                            $defaultStock = $fallbackStoreId
                                ? ProductStock::where('product_id', $product->id)->where('store_id', $fallbackStoreId)->lockForUpdate()->first()
                                : null;
                            if ($defaultStock && (int) $defaultStock->quantity >= $qty) {
                                $itemStoreId = $fallbackStoreId;
                            } else {
                                $bestStock = ProductStock::where('product_id', $product->id)
                                    ->where('quantity', '>=', $qty)
                                    ->orderByDesc('quantity')
                                    ->lockForUpdate()
                                    ->first();
                                if ($bestStock) {
                                    $itemStoreId = (int) $bestStock->store_id;
                                }
                            }
                        }
                    }
                }

                $unitPrice = round((float) $item['price'], 2);
                $lineGross = round($unitPrice * $qty, 2);

                $itemDiscountValue = round((float) ($item['discount_amount'] ?? 0), 2);
                $itemDiscountType = $item['discount_type'] ?? 'fixed';
                $lineDiscount = 0.0;

                if ($itemDiscountValue > 0 && $lineGross > 0) {
                    if ($itemDiscountType === 'percent') {
                        $lineDiscount = round(($lineGross * min($itemDiscountValue, 100)) / 100, 2);
                    } else {
                        $lineDiscount = round(min($itemDiscountValue, $lineGross), 2);
                    }
                }

                $lineNet = max(0.0, round($lineGross - $lineDiscount, 2));
                $effectiveUnitPrice = $qty > 0 ? round($lineNet / $qty, 2) : $unitPrice;

                $itemsNetSubtotal += $lineNet;
                $totalItemDiscounts += $lineDiscount;

                $sku = $variant && !empty($variant->sku) ? $variant->sku : ($product->sku ?? 'N/A');

                $orderItems[] = [
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'variant_name' => $variant?->name,
                    'product_name' => $product->name,
                    'product_sku' => $sku,
                    'price' => $effectiveUnitPrice,
                    'original_price' => $unitPrice,
                    'discount_amount' => $lineDiscount,
                    'discount_type' => $itemDiscountValue > 0 ? $itemDiscountType : null,
                    'discount_value' => $itemDiscountValue,
                    'quantity' => $qty,
                    'subtotal' => $lineNet,
                    'item_store_id' => $itemStoreId,
                ];
            }

            // Global order discount (applied after per-item discounts)
            $globalDiscount = 0.0;
            $discountAmount = (float) ($validated['discount_amount'] ?? 0);
            $discountType = $validated['discount_type'] ?? 'fixed';

            if ($discountAmount > 0 && $itemsNetSubtotal > 0) {
                if ($discountType === 'percent') {
                    $globalDiscount = round(($itemsNetSubtotal * min($discountAmount, 100)) / 100, 2);
                } else {
                    $globalDiscount = round(min($discountAmount, $itemsNetSubtotal), 2);
                }
            }

            $orderItems = $this->allocateGlobalDiscountToItems($orderItems, $itemsNetSubtotal, $globalDiscount);

            $orderDeliveryType = Order::normalizeDeliveryType($validated['delivery_type']) ?? 'store';
            $shippingCost = match ($orderDeliveryType) {
                'ozon' => 40.0,
                'our_team' => 20.0,
                default => 0.0,
            };

            $itemsTotalAfterDiscount = max(0.0, round($itemsNetSubtotal - $globalDiscount, 2));
            $total = round($itemsTotalAfterDiscount + $shippingCost, 2);
            $totalDiscount = round($totalItemDiscounts + $globalDiscount, 2);

            $tax = 0.0;
            $subtotalNet = $itemsTotalAfterDiscount;

            $customerName = trim($validated['customer_name']);
            $customerPhone = !empty($validated['customer_phone']) ? trim($validated['customer_phone']) : null;
            $customerCity = !empty($validated['customer_city']) ? trim($validated['customer_city']) : null;
            $customerEmail = !empty($validated['customer_email']) ? trim($validated['customer_email']) : null;
            $saveCustomer = !empty($validated['save_customer']);
            $isGenericWalkIn = $customerName === '' || in_array(mb_strtolower($customerName), ['client de passage', 'walk-in customer'], true);
            $requestedPayStatus = !empty($validated['payment_status']) ? strtolower((string) $validated['payment_status']) : null;

            if ($validated['payment_method'] === 'credit') {
                $isPartialPayment = false;
                $orderPaymentStatus = 'pending';
                $paidNow = 0.0;
                $remainingAmount = $total;
                $dueDate = !empty($validated['payment_due_date']) ? (string) $validated['payment_due_date'] : now()->addDays(30)->toDateString();
            } elseif (!empty($validated['is_partial_payment']) || $requestedPayStatus === 'partial') {
                $isPartialPayment = true;
                $orderPaymentStatus = 'partial';
                $paidNow = round((float) ($validated['paid_amount'] ?? 0), 2);
                if ($paidNow < 0 || ($total > 0 && $paidNow >= $total) || ($total <= 0 && $paidNow > 0)) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Pour un paiement total, choisissez plutôt « Payé » — le montant payé maintenant doit être inférieur au total.',
                    ], 422);
                }

                $remainingAmount = max(0.0, round($total - $paidNow, 2));
                $dueDate = !empty($validated['payment_due_date']) ? (string) $validated['payment_due_date'] : null;
            } elseif ($requestedPayStatus === 'pending') {
                $isPartialPayment = false;
                $orderPaymentStatus = 'pending';
                $paidNow = 0.0;
                $remainingAmount = 0.0;
                $dueDate = !empty($validated['payment_due_date']) ? (string) $validated['payment_due_date'] : null;
            } else {
                $isPartialPayment = false;
                $orderPaymentStatus = 'paid';
                $paidNow = $total;
                $remainingAmount = 0.0;
                $dueDate = null;
            }

            // Resolve existing or newly saved customer (link real customers for credit & partial payment tracking)
            $customer = null;
            if (!empty($validated['customer_id'])) {
                $customer = Customer::find($validated['customer_id']);
                if ($customer && $saveCustomer) {
                    $updates = [];
                    if ($customerName !== '' && $customerName !== $customer->name) {
                        $updates['name'] = $customerName;
                    }
                    if ($customerPhone !== null) {
                        $updates['phone'] = $customerPhone;
                    }
                    if ($customerCity !== null) {
                        $updates['city'] = $customerCity;
                    }
                    if (!empty($updates)) {
                        $customer->update($updates);
                    }
                }
            } elseif ($saveCustomer || ($isPartialPayment && (!$isGenericWalkIn || $customerPhone !== null || $customerEmail !== null))) {
                if ($customerPhone) {
                    $customer = Customer::where('phone', $customerPhone)->first();
                }
                if (!$customer && $customerEmail) {
                    $customer = Customer::where('email', $customerEmail)->first();
                }

                if ($customer) {
                    $customer->update(array_filter([
                        'name' => $customerName ?: null,
                        'phone' => $customerPhone,
                        'city' => $customerCity,
                    ], fn ($v) => $v !== null));
                } else {
                    $phoneDigits = $customerPhone ? preg_replace('/[^0-9]/', '', $customerPhone) : '';
                    $fallbackEmail = $customerEmail ?: ('pos_' . ($phoneDigits ?: uniqid()) . '_' . substr(uniqid(), -4) . '@wina.local');
                    $customer = Customer::create([
                        'name' => $customerName,
                        'email' => $fallbackEmail,
                        'phone' => $customerPhone,
                        'city' => $customerCity,
                        'country' => 'Morocco',
                        'status' => 'active',
                    ]);
                }
            }

            // Credit validation for registered customer
            if ($customer && $validated['payment_method'] === 'credit') {
                $availableCredit = $customer->credit_limit - $customer->current_balance;

                if ($customer->credit_limit <= 0) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Ce client n\'a pas de plafond de crédit configuré.',
                    ], 400);
                }

                if ($customer->hasReachedCreditLimit($total)) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Crédit insuffisant. Total : ' . currency($total)
                            . ', Crédit disponible : ' . currency($availableCredit) . '.',
                    ], 400);
                }
            }

            $notes = trim((string) ($validated['notes'] ?? ''));
            $orderStatus = $validated['status'];
            $orderTaxMode = strtolower((string) ($validated['tax_mode'] ?? 'ht')) === 'ttc' ? 'ttc' : 'ht';
            $rawInvType = strtolower(trim((string) ($validated['invoice_request_type'] ?? '')));
            $needsInvoice = in_array($rawInvType, ['client', 'wina'], true) || !empty($validated['needs_invoice']);
            $invoiceRequestType = $needsInvoice
                ? (in_array($rawInvType, ['client', 'wina'], true) ? $rawInvType : 'client')
                : null;
            $customerCompany = trim((string) ($validated['customer_company'] ?? ''));
            $customerIce = trim((string) ($validated['ice'] ?? ''));
            $shouldDeductStock = in_array(strtolower((string) $orderStatus), Order::STOCK_DEDUCTED_STATUSES, true);

            $uploadedFiles = $request->file('payment_attachments', []);
            if (!is_array($uploadedFiles)) {
                $uploadedFiles = $uploadedFiles ? [$uploadedFiles] : [];
            }
            foreach ($uploadedFiles as $file) {
                if ($file && $file->isValid()) {
                    $path = $file->store('orders/payment-documents', 'public');
                    $storedAttachments[] = [
                        'path' => $path,
                        'name' => $file->getClientOriginalName(),
                        'mime' => $file->getClientMimeType(),
                        'size' => $file->getSize(),
                        'uploaded_at' => now()->toIso8601String(),
                    ];
                }
            }

            $order = Order::create([
                'user_id' => Auth::id(),
                'created_by' => Auth::id(),
                'customer_id' => $customer?->id,
                'customer_name' => $customerName,
                'customer_company' => $customerCompany !== '' ? $customerCompany : ($customer?->company ?? null),
                'customer_email' => $customerEmail ?? $customer?->email,
                'customer_phone' => $customerPhone ?? $customer?->phone,
                'ice' => $customerIce !== '' ? $customerIce : ($customer?->ice ?? null),
                'shipping_address' => 'Vente en boutique (POS)',
                'shipping_city' => $customerCity ?? $customer?->city ?? 'En boutique',
                'shipping_zip' => '00000',
                'shipping_country' => 'Morocco',
                'subtotal' => $subtotalNet,
                'tax' => $tax,
                'shipping_cost' => $shippingCost,
                'discount' => $totalDiscount,
                'total' => $total,
                'tax_mode' => $orderTaxMode,
                'needs_invoice' => $needsInvoice,
                'invoice_request_type' => $invoiceRequestType,
                'invoice_request_status' => $needsInvoice ? 'en_attente' : null,
                'delivery_type' => $orderDeliveryType,
                'paid_amount' => $paidNow,
                'remaining_amount' => $remainingAmount,
                'status' => $orderStatus,
                'stock_deducted' => false,
                'payment_status' => $orderPaymentStatus,
                'payment_method' => $validated['payment_method'],
                'payment_due_date' => $dueDate,
                'payment_attachments' => !empty($storedAttachments) ? $storedAttachments : null,
                'notes' => $notes !== '' ? $notes : 'Vente POS',
            ]);

            foreach ($orderItems as $itemData) {
                $targetStoreId = $itemData['item_store_id'] ?? $storeId;
                unset($itemData['item_store_id']);

                OrderItem::create(array_merge($itemData, [
                    'order_id' => $order->id,
                    'store_id' => $targetStoreId,
                ]));
            }

            if ($shouldDeductStock) {
                $order->deductStock(Auth::id(), "Vente POS #{$order->order_number}");
            }

            if ($customer && $validated['payment_method'] === 'credit') {
                $invoice = Invoice::create([
                    'invoice_number' => Invoice::generateInvoiceNumber(),
                    'order_id' => $order->id,
                    'customer_name' => $customer->name,
                    'customer_email' => $customer->email,
                    'customer_phone' => $customer->phone,
                    'subtotal' => $subtotalNet,
                    'tax_amount' => $tax,
                    'tax_rate' => floatval(setting('tax_rate', 20)),
                    'ice' => $customer->ice ?? null,
                    'discount_amount' => $totalDiscount,
                    'total_amount' => $total,
                    'payment_method' => 'credit',
                    'payment_status' => 'unpaid',
                    'notes' => 'Vente POS à crédit',
                    'issued_at' => now(),
                    'due_date' => $dueDate,
                    'created_by' => Auth::id(),
                ]);

                if (method_exists($customer, 'recordTransaction')) {
                    $customer->recordTransaction([
                        'type' => 'credit_given',
                        'amount' => (float) $total,
                        'payment_method' => 'credit',
                        'order_id' => $order->id,
                        'invoice_id' => $invoice->id,
                        'store_id' => $storeId,
                        'payment_date' => now(),
                        'proof_image_path' => $storedAttachments[0]['path'] ?? null,
                        'notes' => "Vente POS à crédit #{$order->order_number}",
                    ]);
                } else {
                    $customer->applyBalanceDelta((float) $total);
                }
            } elseif ($isPartialPayment) {
                $invoice = Invoice::create([
                    'invoice_number' => Invoice::generateInvoiceNumber(),
                    'order_id' => $order->id,
                    'customer_name' => $customer?->name ?? $customerName,
                    'customer_email' => $customer?->email ?? $customerEmail,
                    'customer_phone' => $customer?->phone ?? $customerPhone,
                    'subtotal' => $subtotalNet,
                    'tax_amount' => $tax,
                    'tax_rate' => floatval(setting('tax_rate', 20)),
                    'ice' => $customer?->ice ?? null,
                    'discount_amount' => $totalDiscount,
                    'total_amount' => $total,
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => 'partial',
                    'stock_deducted' => $shouldDeductStock,
                    'notes' => 'Vente POS paiement partiel (Acompte : ' . currency($paidNow) . ', Reste : ' . currency($remainingAmount) . ')',
                    'issued_at' => now(),
                    'due_date' => $dueDate,
                    'created_by' => Auth::id(),
                ]);

                foreach ($orderItems as $itemData) {
                    InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'product_id' => $itemData['product_id'],
                        'product_name' => $itemData['product_name'],
                        'product_sku' => $itemData['product_sku'] ?? null,
                        'quantity' => $itemData['quantity'],
                        'unit_price' => $itemData['price'],
                        'total_price' => $itemData['subtotal'],
                    ]);
                }

                if ($paidNow > 0) {
                    Payment::create([
                        'invoice_id' => $invoice->id,
                        'amount' => $paidNow,
                        'payment_method' => $validated['payment_method'],
                        'status' => 'completed',
                        'payment_date' => now()->toDateString(),
                        'notes' => "Acompte POS #{$order->order_number}",
                        'created_by' => Auth::id(),
                    ]);
                }

                if ($customer && $remainingAmount > 0) {
                    $dueSuffix = $dueDate
                        ? ' (Échéance : ' . \Carbon\Carbon::parse($dueDate)->format('d/m/Y') . ')'
                        : '';
                    if (method_exists($customer, 'recordTransaction')) {
                        $customer->recordTransaction([
                            'type' => 'credit_given',
                            'amount' => (float) $remainingAmount,
                            'payment_method' => $validated['payment_method'],
                            'order_id' => $order->id,
                            'invoice_id' => $invoice->id,
                            'store_id' => $storeId,
                            'payment_date' => now(),
                            'proof_image_path' => $storedAttachments[0]['path'] ?? null,
                            'notes' => "Reste à payer POS #{$order->order_number}{$dueSuffix}",
                        ]);
                    } else {
                        $customer->applyBalanceDelta((float) $remainingAmount);
                    }
                }
            }

            if ($customer) {
                $customer->increment('total_orders');
                $customer->increment('total_spent', $total);
                $customer->update(['last_order_at' => now()]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Vente enregistrée avec succès',
                'order' => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'status' => $order->status,
                    'tax_mode' => $order->normalized_tax_mode,
                    'tax_mode_label' => $order->tax_mode_label,
                    'delivery_type' => $order->normalized_delivery_type,
                    'delivery_type_label' => $order->delivery_type_label,
                    'stock_deducted' => (bool) $order->stock_deducted,
                    'total' => (float) $order->total,
                    'paid_amount' => (float) $order->paid_amount,
                    'remaining_amount' => (float) $order->remaining_amount,
                    'payment_status' => $order->payment_status,
                    'payment_status_label' => match ($order->payment_status) {
                        'paid' => 'Payé',
                        'partial' => 'Avance',
                        default => 'En attente',
                    },
                    'payment_due_date' => $order->payment_due_date?->format('d/m/Y'),
                    'payment_due_date_iso' => $order->payment_due_date?->format('Y-m-d'),
                    'discount' => (float) $order->discount,
                    'payment_method' => $order->payment_method,
                    'payment_attachments' => $order->payment_attachments_list,
                    'created_by' => $order->created_by,
                    'created_by_name' => Auth::user()?->name,
                    'show_url' => route('orders.show', $order),
                    'receipt_url' => route('pos.receipt', $order),
                ],
                'customer' => $customer ? [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'phone' => $customer->phone,
                    'city' => $customer->city,
                    'customer_code' => $customer->customer_code,
                    'credit_limit' => (float) $customer->credit_limit,
                    'current_balance' => (float) $customer->current_balance,
                ] : null,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            foreach ($storedAttachments as $att) {
                if (!empty($att['path'])) {
                    Storage::disk('public')->delete($att['path']);
                }
            }
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du traitement : ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Normalize a phone number to a 10-digit local format when possible.
     */
    protected function normalizePhone10(?string $raw): string
    {
        $digits = preg_replace('/\D+/', '', (string) ($raw ?? ''));
        if (str_starts_with($digits, '212') && strlen($digits) === 12) {
            $digits = '0' . substr($digits, 3);
        } elseif (str_starts_with($digits, '00212') && strlen($digits) === 14) {
            $digits = '0' . substr($digits, 5);
        }

        return $digits;
    }

    /**
     * Proportionally allocate global discount across eligible order items by price share.
     */
    protected function allocateGlobalDiscountToItems(array $orderItems, float $itemsNetSubtotal, float $globalDiscount): array
    {
        if ($globalDiscount <= 0 || $itemsNetSubtotal <= 0 || empty($orderItems)) {
            return $orderItems;
        }

        $lastEligibleIdx = null;
        foreach ($orderItems as $idx => $item) {
            if ((float) ($item['subtotal'] ?? 0) > 0) {
                $lastEligibleIdx = $idx;
            }
        }

        if ($lastEligibleIdx === null) {
            return $orderItems;
        }

        $allocated = 0.0;
        foreach ($orderItems as $idx => $item) {
            $lineNet = (float) ($item['subtotal'] ?? 0);
            if ($lineNet <= 0) {
                continue;
            }

            if ($idx === $lastEligibleIdx) {
                $globalShare = round(min($lineNet, max(0.0, $globalDiscount - $allocated)), 2);
            } else {
                $globalShare = round(min($lineNet, $globalDiscount * ($lineNet / $itemsNetSubtotal)), 2);
                $allocated = round($allocated + $globalShare, 2);
            }

            $combinedDiscount = round((float) ($item['discount_amount'] ?? 0) + $globalShare, 2);
            $finalLineNet = max(0.0, round($lineNet - $globalShare, 2));
            $qty = (int) ($item['quantity'] ?? 1);

            $orderItems[$idx]['discount_amount'] = $combinedDiscount;
            $orderItems[$idx]['subtotal'] = $finalLineNet;
            $orderItems[$idx]['price'] = $qty > 0
                ? round($finalLineNet / $qty, 2)
                : (float) ($item['original_price'] ?? 0);

            if ($orderItems[$idx]['discount_type'] === null && $globalShare > 0) {
                $orderItems[$idx]['discount_type'] = 'fixed';
                $orderItems[$idx]['discount_value'] = $globalShare;
            }
        }

        return $orderItems;
    }

    /**
     * Render printable 80mm thermal POS receipt for an order.
     */
    public function receipt(Order $order)
    {
        $order->load(['items.store', 'customer', 'user']);

        return view('pos.receipt', compact('order'));
    }
}
