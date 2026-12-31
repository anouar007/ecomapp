<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockBatch;
use App\Services\FifoBatchService;
use App\Services\ProductSearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductCostController extends Controller
{
    /**
     * Display the dedicated Coût d'Achat & Arrivages workspace with zero selling-price / profit / business exposure.
     */
    public function index(Request $request, FifoBatchService $fifoService)
    {
        $query = Product::query()
            ->select([
                'products.id',
                'products.name',
                'products.sku',
                'products.image',
                'products.brand_id',
                'products.category_id',
                'products.stock',
                'products.price',
                'products.sale_price',
                'products.cost_price',
                'products.status',
                'products.updated_at',
            ])
            ->with([
                'primaryImage:id,product_id,image_path,is_primary',
                'images:id,product_id,image_path,is_primary,sort_order',
                'brand:id,name',
                'productCategory:id,name',
                'tags',
                'variants' => function ($q) {
                    $q->select(['id', 'product_id', 'name', 'sku', 'stock', 'price', 'cost_price', 'status', 'sort_order'])
                      ->orderBy('sort_order')
                      ->orderBy('id');
                },
            ]);

        // Smart search (exact same engine as Products page: multi-word, SKU, variant SKU, brand, ID)
        if ($request->filled('search')) {
            $matchedIds = ProductSearchService::getSearchProductIds(
                search: (string) $request->search,
                activeOnly: false
            );
            if (empty($matchedIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $idList = implode(',', array_map('intval', $matchedIds));
                $query->whereIn('products.id', $matchedIds)
                      ->reorder()
                      ->orderByRaw("FIELD(products.id, {$idList})");
            }
        } else {
            $query->orderByDesc('products.id');
        }

        // Category filter (including subcategories)
        if ($request->filled('category')) {
            $catId = (int) $request->category;
            $cat = Category::with('children:id,parent_id')->find($catId);
            $targetCategoryIds = ($cat && $cat->children->isNotEmpty())
                ? $cat->children->pluck('id')->push($cat->id)->all()
                : [$catId];

            $query->where(function ($q) use ($targetCategoryIds) {
                $q->whereIn('products.category_id', $targetCategoryIds)
                  ->orWhereHas('categories', function ($sub) use ($targetCategoryIds) {
                      $sub->whereIn('categories.id', $targetCategoryIds);
                  });
            });
        }

        // Brand filter
        if ($request->filled('brand')) {
            $query->where('products.brand_id', (int) $request->brand);
        }

        // Cost completion status filter (checks product cost, variant costs, and any unpriced active arrivage batch)
        $costStatus = (string) $request->input('cost_status', 'all');
        if ($costStatus === 'missing') {
            $this->applyMissingCostFilter($query, true);
        } elseif ($costStatus === 'completed') {
            $this->applyMissingCostFilter($query, false);
        }

        $products = $query->paginate(25)->withQueryString();

        // Ensure stocked products on the current page have an initial arrivage batch if none exists yet, then load stockBatches
        foreach ($products->getCollection() as $prod) {
            $fifoService->ensureOpeningBatchesForProduct($prod);
        }
        $products->getCollection()->load([
            'stockBatches' => function ($q) {
                $q->select([
                    'id',
                    'product_id',
                    'variant_id',
                    'store_id',
                    'source_type',
                    'reference',
                    'supplier_name',
                    'arrived_at',
                    'initial_quantity',
                    'remaining_quantity',
                    'sold_quantity',
                    'unit_cost',
                    'status',
                ])
                ->with(['store:id,name', 'variant:id,name,sku,price'])
                ->reorder()
                ->orderByDesc('arrived_at')
                ->orderByDesc('id');
            },
        ]);

        $counts = $this->computeCompletionCounts();

        if ($request->ajax() || $request->boolean('ajax')) {
            return response()->json([
                'success' => true,
                'html' => view('product-costs.partials.list', compact('products'))->render(),
                'counts' => $counts,
            ]);
        }

        $categories = Category::whereNull('parent_id')
            ->with('children:id,parent_id,name')
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name']);

        $brands = Brand::orderBy('name')->get(['id', 'name']);

        return view('product-costs.index', compact('products', 'categories', 'brands', 'counts', 'costStatus'));
    }

    /**
     * Save Coût d'Achat for a single specific Arrivage (StockBatch) via AJAX.
     * Strictly returns zero selling-price, margin, or financial valuation fields.
     */
    public function updateBatch(Request $request, StockBatch $stockBatch, FifoBatchService $fifoService)
    {
        $validated = $request->validate([
            'unit_cost' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        ], [
            'unit_cost.required' => 'Veuillez saisir le coût d\'achat de cet arrivage.',
            'unit_cost.numeric' => 'Veuillez saisir un montant valide.',
            'unit_cost.min' => 'Le coût d\'achat ne peut pas être négatif.',
        ]);

        $oldUnitCost = round((float) $stockBatch->unit_cost, 2);
        $updatedBatch = $fifoService->updateBatchUnitCost($stockBatch, (float) $validated['unit_cost']);
        $product = Product::with([
            'variants' => fn ($q) => $q->select(['id', 'product_id', 'cost_price'])->orderBy('sort_order')->orderBy('id'),
            'stockBatches' => fn ($q) => $q->select(['id', 'product_id', 'variant_id', 'unit_cost', 'remaining_quantity'])->reorder()->orderByDesc('arrived_at')->orderByDesc('id'),
        ])->findOrFail($updatedBatch->product_id);

        if ($oldUnitCost !== round((float) $updatedBatch->unit_cost, 2) && class_exists(ActivityLog::class)) {
            ActivityLog::log(
                'updated',
                $product,
                [
                    'old' => ['batch_reference' => $updatedBatch->reference, 'unit_cost' => $oldUnitCost],
                    'new' => ['batch_reference' => $updatedBatch->reference, 'unit_cost' => round((float) $updatedBatch->unit_cost, 2)],
                ],
                "Mise à jour Coût d'Achat arrivage {$updatedBatch->reference} pour « {$product->name} »"
            );
        }

        return response()->json([
            'success' => true,
            'message' => "Coût de l'arrivage {$updatedBatch->reference} enregistré.",
            'product_id' => (int) $product->id,
            'batch_id' => (int) $updatedBatch->id,
            'batch_unit_cost' => round((float) $updatedBatch->unit_cost, 2),
            'batch_remaining_quantity' => (int) $updatedBatch->remaining_quantity,
            'cost_price' => $product->cost_price !== null ? round((float) $product->cost_price, 2) : null,
            'is_complete' => $this->isProductCostComplete($product),
            'variants' => $product->variants->map(fn ($v) => [
                'id' => (int) $v->id,
                'cost_price' => $v->cost_price !== null ? round((float) $v->cost_price, 2) : null,
            ])->values()->all(),
            'batches' => $product->stockBatches->map(fn ($b) => [
                'id' => (int) $b->id,
                'unit_cost' => round((float) $b->unit_cost, 2),
                'remaining_quantity' => (int) $b->remaining_quantity,
            ])->values()->all(),
            'counts' => $this->computeCompletionCounts(),
        ]);
    }

    /**
     * Save Coût d'Achat for a single product (all its arrivages, variants, or catalog cost) via AJAX.
     * Strictly returns zero selling-price, margin, or financial valuation fields.
     */
    public function update(Request $request, Product $product, FifoBatchService $fifoService)
    {
        $validated = $request->validate([
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'variant_costs' => ['nullable', 'array'],
            'variant_costs.*' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'batch_costs' => ['nullable', 'array'],
            'batch_costs.*' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
        ], [
            'cost_price.numeric' => 'Veuillez saisir un montant valide.',
            'cost_price.min' => 'Le coût d\'achat ne peut pas être négatif.',
            'variant_costs.*.numeric' => 'Veuillez saisir un montant valide pour chaque variante.',
            'variant_costs.*.min' => 'Le coût d\'achat ne peut pas être négatif.',
            'batch_costs.*.numeric' => 'Veuillez saisir un montant valide pour chaque arrivage.',
            'batch_costs.*.min' => 'Le coût d\'achat ne peut pas être négatif.',
        ]);

        $result = $this->applyProductCostUpdate($product, $validated, $fifoService);

        return response()->json([
            'success' => true,
            'message' => "Coût d'achat enregistré pour « {$product->name} ».",
            'product_id' => (int) $product->id,
            'cost_price' => $result['cost_price'],
            'is_complete' => $result['is_complete'],
            'variants' => $result['variants'],
            'batches' => $result['batches'],
            'counts' => $this->computeCompletionCounts(),
        ]);
    }

    /**
     * Save multiple modified Coûts d'Achat / Arrivages in one batch request.
     */
    public function bulkUpdate(Request $request, FifoBatchService $fifoService)
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.cost_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'items.*.variant_costs' => ['nullable', 'array'],
            'items.*.variant_costs.*' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'items.*.batch_costs' => ['nullable', 'array'],
            'items.*.batch_costs.*' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
        ]);

        $updated = [];
        $products = Product::with(['variants', 'stockBatches'])
            ->whereIn('id', collect($validated['items'])->pluck('product_id'))
            ->get()
            ->keyBy('id');

        foreach ($validated['items'] as $row) {
            $product = $products->get((int) $row['product_id']);
            if (!$product) {
                continue;
            }
            $res = $this->applyProductCostUpdate($product, $row, $fifoService);
            $updated[] = [
                'product_id' => (int) $product->id,
                'cost_price' => $res['cost_price'],
                'is_complete' => $res['is_complete'],
                'variants' => $res['variants'],
                'batches' => $res['batches'],
            ];
        }

        return response()->json([
            'success' => true,
            'message' => count($updated) . ' produit(s) mis à jour avec succès.',
            'updated' => $updated,
            'counts' => $this->computeCompletionCounts(),
        ]);
    }

    /**
     * Apply arrivage batch_costs, variant_costs, or catalog cost_price safely without altering stock quantities.
     *
     * @return array{cost_price: ?float, is_complete: bool, variants: array<int, array{id: int, cost_price: ?float}>, batches: array<int, array{id: int, unit_cost: float, remaining_quantity: int}>}
     */
    private function applyProductCostUpdate(Product $product, array $data, FifoBatchService $fifoService): array
    {
        return DB::transaction(function () use ($product, $data, $fifoService) {
            $oldCost = $product->cost_price !== null ? round((float) $product->cost_price, 2) : null;
            $variants = $product->variants()->orderBy('sort_order')->orderBy('id')->get();
            $hasVariants = $variants->isNotEmpty();

            if (!empty($data['batch_costs']) && is_array($data['batch_costs'])) {
                $batchesById = StockBatch::where('product_id', $product->id)
                    ->whereIn('id', array_map('intval', array_keys($data['batch_costs'])))
                    ->get()
                    ->keyBy('id');

                foreach ($data['batch_costs'] as $batchId => $rawVal) {
                    $batch = $batchesById->get((int) $batchId);
                    if (!$batch) {
                        continue;
                    }
                    $newBatchCost = ($rawVal !== null && $rawVal !== '') ? round((float) $rawVal, 2) : 0.0;
                    $fifoService->updateBatchUnitCost($batch, $newBatchCost);
                }
            }

            if ($hasVariants && isset($data['variant_costs']) && is_array($data['variant_costs'])) {
                foreach ($variants as $variant) {
                    if (!array_key_exists($variant->id, $data['variant_costs']) && !array_key_exists((string) $variant->id, $data['variant_costs'])) {
                        continue;
                    }
                    $rawVal = $data['variant_costs'][$variant->id] ?? $data['variant_costs'][(string) $variant->id] ?? null;
                    $newVarCost = ($rawVal !== null && $rawVal !== '') ? round((float) $rawVal, 2) : null;
                    ProductVariant::whereKey($variant->id)->update(['cost_price' => $newVarCost]);

                    // If this variant has exactly 1 opening batch with unit_cost 0, keep it synced too
                    $varBatches = StockBatch::where('product_id', $product->id)->where('variant_id', $variant->id)->get();
                    if ($varBatches->count() === 1 && $newVarCost !== null) {
                        $fifoService->updateBatchUnitCost($varBatches->first(), $newVarCost);
                    }
                }

                $allCleared = collect($data['variant_costs'])->every(fn ($v) => $v === null || $v === '');
                if ($allCleared) {
                    Product::whereKey($product->id)->update(['cost_price' => null]);
                } else {
                    $product->recalculateCostFromVariants();
                }
            } elseif (empty($data['batch_costs'])) {
                $rawCost = $data['cost_price'] ?? null;
                $newCost = ($rawCost !== null && $rawCost !== '') ? round((float) $rawCost, 2) : null;
                Product::whereKey($product->id)->update(['cost_price' => $newCost]);

                // If simple product has 1 single batch, keep that batch synced when catalog cost is updated directly
                $prodBatches = StockBatch::where('product_id', $product->id)->whereNull('variant_id')->get();
                if ($prodBatches->count() === 1 && $newCost !== null) {
                    $fifoService->updateBatchUnitCost($prodBatches->first(), $newCost);
                }
            }

            $fresh = $product->fresh([
                'variants' => fn ($q) => $q->select(['id', 'product_id', 'cost_price'])->orderBy('sort_order')->orderBy('id'),
                'stockBatches' => fn ($q) => $q->select(['id', 'product_id', 'variant_id', 'unit_cost', 'remaining_quantity'])->reorder()->orderByDesc('arrived_at')->orderByDesc('id'),
            ]);
            $freshCost = $fresh->cost_price !== null ? round((float) $fresh->cost_price, 2) : null;

            if ($oldCost !== $freshCost && class_exists(ActivityLog::class)) {
                ActivityLog::log(
                    'updated',
                    $product,
                    [
                        'old' => ['cost_price' => $oldCost],
                        'new' => ['cost_price' => $freshCost],
                    ],
                    "Saisie Coût d'Achat pour « {$product->name} »"
                );
            }

            return [
                'cost_price' => $freshCost,
                'is_complete' => $this->isProductCostComplete($fresh),
                'variants' => $fresh->variants->map(fn ($v) => [
                    'id' => (int) $v->id,
                    'cost_price' => $v->cost_price !== null ? round((float) $v->cost_price, 2) : null,
                ])->values()->all(),
                'batches' => $fresh->stockBatches->map(fn ($b) => [
                    'id' => (int) $b->id,
                    'unit_cost' => round((float) $b->unit_cost, 2),
                    'remaining_quantity' => (int) $b->remaining_quantity,
                ])->values()->all(),
            ];
        });
    }

    private function isProductCostComplete(Product $product): bool
    {
        if ($product->variants && $product->variants->isNotEmpty()) {
            if (!$product->variants->every(fn ($v) => $v->cost_price !== null && (float) $v->cost_price > 0)) {
                return false;
            }
        } else {
            $hasCost = $product->cost_price !== null && (float) $product->cost_price > 0;
            if (!$hasCost) {
                return false;
            }
        }
        if ($product->stockBatches && $product->stockBatches->isNotEmpty()) {
            if ($product->stockBatches->contains(fn ($b) => (int) $b->remaining_quantity > 0 && (float) $b->unit_cost <= 0)) {
                return false;
            }
        }

        return true;
    }

    private function applyMissingCostFilter($query, bool $missing = true): void
    {
        $missingCallback = function ($q) {
            $q->where(function ($simple) {
                $simple->whereDoesntHave('variants')
                    ->where(function ($c) {
                        $c->whereNull('products.cost_price')
                            ->orWhere('products.cost_price', '<=', 0);
                    });
            })->orWhere(function ($var) {
                $var->whereHas('variants', function ($sub) {
                    $sub->whereNull('cost_price')->orWhere('cost_price', '<=', 0);
                });
            })->orWhereHas('stockBatches', function ($sub) {
                $sub->where('remaining_quantity', '>', 0)
                    ->where('unit_cost', '<=', 0);
            });
        };

        if ($missing) {
            $query->where($missingCallback);
        } else {
            $query->whereNot($missingCallback);
        }
    }

    /**
     * Return purely operational product counts (no monetary or margin metrics).
     *
     * @return array{total: int, completed: int, missing: int, pct: int}
     */
    private function computeCompletionCounts(): array
    {
        $total = (int) Product::count();
        if ($total === 0) {
            return ['total' => 0, 'completed' => 0, 'missing' => 0, 'pct' => 0];
        }

        $missingQuery = Product::query();
        $this->applyMissingCostFilter($missingQuery, true);
        $missing = (int) $missingQuery->count();

        $completed = max(0, $total - $missing);
        $pct = (int) round(($completed / $total) * 100);

        return [
            'total' => $total,
            'completed' => $completed,
            'missing' => $missing,
            'pct' => $pct,
        ];
    }
}
