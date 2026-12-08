<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockBatch;
use App\Services\FifoBatchService;
use App\Services\ProfitabilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfitabilityController extends Controller
{
    protected ProfitabilityService $profitabilityService;

    public function __construct(ProfitabilityService $profitabilityService)
    {
        $this->profitabilityService = $profitabilityService;
    }

    /**
     * Display the Profitability & Margins Executive Dashboard.
     * STRICTLY ADMIN ONLY.
     */
    public function index(Request $request)
    {
        // Enforce strict admin access or view_profitability permission
        abort_if(!auth()->check() || (!auth()->user()->hasRole('Admin') && !auth()->user()->can('view_profitability')), 403, 'Accès strictement réservé aux Administrateurs.');

        $period = $request->get('period', 'month');
        [$startDate, $endDate] = $this->resolveDateRange($period, $request->get('start_date'), $request->get('end_date'));

        $sortBy = $request->get('sort', 'profit_desc');
        $search = trim((string) $request->get('search', ''));
        $marginFilter = $request->get('margin_filter', 'all');
        $storeId = $request->filled('store_id') ? (int) $request->get('store_id') : null;
        $perPage = in_array((int) $request->get('per_page', 25), [15, 25, 50, 100], true) ? (int) $request->get('per_page', 25) : 25;
        $currentPage = max(1, (int) $request->get('page', 1));

        $overall = $this->profitabilityService->getOverallBenefits($startDate, $endDate, $storeId);
        $productBenefits = $this->profitabilityService->getProductBenefits(
            $startDate,
            $endDate,
            0,
            $sortBy,
            $storeId,
            $search !== '' ? $search : null,
            $marginFilter !== 'all' ? $marginFilter : null
        );

        $benefitProductIds = $productBenefits->pluck('product_id')->filter()->unique()->values()->all();
        $benefitProductsById = !empty($benefitProductIds)
            ? Product::with(['images', 'primaryImage'])->whereIn('id', $benefitProductIds)->get()->keyBy('id')
            : collect();

        $batchStatsByProductId = !empty($benefitProductIds)
            ? DB::table('stock_batches')
                ->whereIn('product_id', $benefitProductIds)
                ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
                ->groupBy('product_id')
                ->selectRaw('
                    product_id,
                    COUNT(*) as batches_count,
                    COALESCE(SUM(remaining_quantity), 0) as avail_qty,
                    MIN(CASE WHEN unit_cost > 0 THEN unit_cost ELSE NULL END) as min_unit_cost,
                    MAX(CASE WHEN unit_cost > 0 THEN unit_cost ELSE NULL END) as max_unit_cost
                ')
                ->get()
                ->keyBy('product_id')
            : collect();

        $productBenefits->each(function ($item) use ($benefitProductsById, $batchStatsByProductId) {
            $prod = $benefitProductsById->get($item->product_id);
            $item->resolved_thumbnail = $prod
                ? $prod->thumbnail
                : Product::resolveImageUrl($item->product_image ?? null);

            $bStat = $batchStatsByProductId->get($item->product_id);
            $item->batches_count = $bStat ? (int) $bStat->batches_count : 0;
            $item->batches_avail_qty = $bStat ? (int) $bStat->avail_qty : (int) ($item->catalog_stock ?? 0);
            $item->batches_min_cost = ($bStat && $bStat->min_unit_cost !== null) ? round((float) $bStat->min_unit_cost, 2) : null;
            $item->batches_max_cost = ($bStat && $bStat->max_unit_cost !== null) ? round((float) $bStat->max_unit_cost, 2) : null;
        });

        $totalProductsCount = $productBenefits->count();
        $lastPage = max(1, (int) ceil($totalProductsCount / $perPage));
        $currentPage = min($currentPage, $lastPage);
        $pagedProducts = new \Illuminate\Pagination\LengthAwarePaginator(
            $productBenefits->slice(($currentPage - 1) * $perPage, $perPage)->values(),
            $totalProductsCount,
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $productDataset = $productBenefits->map(function ($item) {
            $imgSrc = $item->resolved_thumbnail ?? Product::resolveImageUrl($item->product_image ?? null);
            $isSold = (bool) ($item->is_sold ?? ($item->quantity_sold > 0));
            $isNeg = $item->has_cost && ($isSold ? $item->net_profit < 0 : $item->unit_margin < 0);
            $isLow = $item->has_cost && !$isNeg && $item->margin_percentage < 15;

            return [
                'id' => (int) $item->product_id,
                'n' => (string) ($item->product_name ?? ''),
                'sk' => (string) ($item->product_sku ?? ''),
                'br' => (string) ($item->brand_name ?? ''),
                'ct' => (string) ($item->category_name ?? ''),
                'im' => $imgSrc,
                'st' => (int) ($item->catalog_stock ?? 0),
                'q' => (int) $item->quantity_sold,
                'p' => round((float) $item->avg_selling_price, 2),
                'cp' => round((float) $item->cost_price, 2),
                'r' => round((float) $item->total_revenue, 2),
                'tc' => round((float) $item->total_cost, 2),
                'np' => round((float) $item->net_profit, 2),
                'um' => round((float) ($item->unit_margin ?? 0), 2),
                'm' => (float) $item->margin_percentage,
                'sh' => (float) ($item->profit_share ?? 0),
                'so' => $isSold ? 1 : 0,
                'hc' => $item->has_cost ? 1 : 0,
                'ng' => $isNeg ? 1 : 0,
                'lw' => $isLow ? 1 : 0,
                'hl' => ($item->has_cost && !$isNeg && !$isLow) ? 1 : 0,
                'bc' => (int) ($item->batches_count ?? 0),
                'av' => (int) ($item->batches_avail_qty ?? ($item->catalog_stock ?? 0)),
                'cmin' => $item->batches_min_cost ?? null,
                'cmax' => $item->batches_max_cost ?? null,
            ];
        })->values();

        $brandBenefits = $this->profitabilityService->getBrandBenefits($startDate, $endDate, $storeId);
        $categoryBenefits = $this->profitabilityService->getCategoryBenefits($startDate, $endDate, $storeId);
        $expenseBenefits = $this->profitabilityService->getExpenseBreakdown($startDate, $endDate, $storeId);
        $trends = $this->profitabilityService->getTimelineTrends($startDate, $endDate, $storeId);
        $storeOverview = $this->profitabilityService->getStoreOverview($startDate, $endDate);
        $stores = \App\Models\Store::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $selectedStore = $storeId ? $stores->firstWhere('id', $storeId) : null;

        // Missing cost warnings
        $missingCostCount = Product::where('cost_price', '<=', 0)->orWhereNull('cost_price')->count();

        return view('reports.profitability', compact(
            'overall',
            'productBenefits',
            'pagedProducts',
            'productDataset',
            'perPage',
            'currentPage',
            'lastPage',
            'brandBenefits',
            'categoryBenefits',
            'expenseBenefits',
            'trends',
            'storeOverview',
            'stores',
            'selectedStore',
            'storeId',
            'period',
            'startDate',
            'endDate',
            'sortBy',
            'search',
            'marginFilter',
            'missingCostCount'
        ));
    }

    /**
     * Dedicated Product Cost Management interface for Profitability.
     * STRICTLY ADMIN ONLY.
     */
    public function manageCosts(Request $request)
    {
        abort_if(!auth()->check() || (!auth()->user()->hasRole('Admin') && !auth()->user()->can('view_profitability')), 403, 'Accès strictement réservé aux Administrateurs.');

        $search = trim((string)$request->get('search', ''));
        $status = $request->get('status', 'all');
        $categoryId = $request->get('category_id');
        $brandId = $request->get('brand_id');
        $sort = $request->get('sort', 'name_asc');

        // Global Statistics for KPIs
        $totalProducts = Product::count();
        $configuredCount = Product::where('cost_price', '>', 0)->count();
        $missingCostCount = Product::where(function ($q) {
            $q->whereNull('cost_price')->orWhere('cost_price', '<=', 0);
        })->count();

        $stockStats = Product::selectRaw('
            SUM(COALESCE(stock, stock_quantity, 0)) as total_stock,
            SUM(COALESCE(stock, stock_quantity, 0) * COALESCE(cost_price, 0)) as total_cost_value,
            SUM(COALESCE(stock, stock_quantity, 0) * COALESCE(price, 0)) as total_retail_value
        ')->first();

        $totalStockUnits = (int)($stockStats->total_stock ?? 0);
        $totalStockCostValue = (float)($stockStats->total_cost_value ?? 0);
        $totalStockRetailValue = (float)($stockStats->total_retail_value ?? 0);
        $potentialGrossProfit = $totalStockRetailValue - $totalStockCostValue;
        $coveragePercent = $totalProducts > 0 ? round(($configuredCount / $totalProducts) * 100, 1) : 0;

        // Query products with filters
        $query = Product::with([
            'category',
            'brand',
            'images',
            'primaryImage',
            'stockBatches' => fn ($q) => $q->select(['id', 'product_id', 'reference', 'remaining_quantity', 'initial_quantity', 'unit_cost', 'status', 'arrived_at'])->orderByDesc('arrived_at')->orderByDesc('id'),
        ]);

        if ($search !== '') {
            $matchedIds = \App\Services\ProductSearchService::getSearchProductIds(
                search: $search,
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
        }

        if ($status === 'missing') {
            $query->where(function ($q) {
                $q->whereNull('cost_price')->orWhere('cost_price', '<=', 0);
            });
        } elseif ($status === 'configured') {
            $query->where('cost_price', '>', 0);
        } elseif ($status === 'negative_margin') {
            $query->where('cost_price', '>', 0)
                  ->whereRaw('cost_price > price');
        } elseif ($status === 'low_margin') {
            $query->where('cost_price', '>', 0)
                  ->whereRaw('cost_price > (price * 0.85)');
        }

        if (!empty($categoryId)) {
            $query->where('category_id', $categoryId);
        }

        if (!empty($brandId)) {
            $query->where('brand_id', $brandId);
        }

        switch ($sort) {
            case 'name_desc':
                $query->orderBy('name', 'desc');
                break;
            case 'price_asc':
                $query->orderBy('price', 'asc');
                break;
            case 'price_desc':
                $query->orderBy('price', 'desc');
                break;
            case 'cost_asc':
                $query->orderBy('cost_price', 'asc');
                break;
            case 'cost_desc':
                $query->orderBy('cost_price', 'desc');
                break;
            case 'stock_desc':
                $query->orderByRaw('COALESCE(stock, stock_quantity, 0) DESC');
                break;
            case 'name_asc':
            default:
                $query->orderBy('name', 'asc');
                break;
        }

        $products = $query->paginate(30)->withQueryString();
        $categories = \App\Models\Category::orderBy('name')->get(['id', 'name']);
        $brands = \App\Models\Brand::orderBy('name')->get(['id', 'name']);

        return view('reports.profitability_costs', compact(
            'products',
            'categories',
            'brands',
            'totalProducts',
            'configuredCount',
            'missingCostCount',
            'totalStockUnits',
            'totalStockCostValue',
            'totalStockRetailValue',
            'potentialGrossProfit',
            'coveragePercent',
            'search',
            'status',
            'categoryId',
            'brandId',
            'sort'
        ));
    }

    /**
     * Return all FIFO Arrivages (StockBatch) for a product with available quantities, unit costs, and margins (Admin).
     */
    public function productBatches(Product $product, FifoBatchService $fifoService)
    {
        abort_if(!auth()->check() || (!auth()->user()->hasRole('Admin') && !auth()->user()->can('view_profitability')), 403);

        $fifoService->ensureOpeningBatchesForProduct($product);

        $batches = StockBatch::with(['store:id,name', 'variant:id,name,sku,price', 'shipment:id,reference'])
            ->where('product_id', $product->id)
            ->orderByDesc('arrived_at')
            ->orderByDesc('id')
            ->get();

        $sellPrice = round((float) ($product->active_price ?? $product->price ?? 0), 2);
        $activeCost = round((float) ($product->fresh()->cost_price ?? 0), 2);

        return response()->json([
            'success' => true,
            'product' => [
                'id' => (int) $product->id,
                'name' => $product->name,
                'sku' => $product->sku ?: 'SANS-SKU',
                'selling_price' => $sellPrice,
                'selling_price_formatted' => currency($sellPrice),
                'active_cost' => $activeCost,
                'active_cost_formatted' => $activeCost > 0 ? currency($activeCost) : 'Non défini',
                'catalog_stock' => (int) ($product->stock ?? 0),
                'total_available_from_batches' => (int) $batches->sum('remaining_quantity'),
            ],
            'batches' => $batches->map(function (StockBatch $b) use ($sellPrice) {
                $bSell = $b->variant ? round((float) ($b->variant->price ?? $sellPrice), 2) : $sellPrice;
                $uCost = round((float) $b->unit_cost, 2);
                $uMargin = round($bSell - $uCost, 2);
                $mPct = $bSell > 0 ? round(($uMargin / $bSell) * 100, 1) : 0.0;

                return [
                    'id' => (int) $b->id,
                    'reference' => $b->reference ?: ('LOT #' . $b->id),
                    'source_type' => $b->source_type,
                    'source_label' => $b->source_label,
                    'supplier_name' => $b->supplier_name,
                    'store_name' => $b->store?->name ?? 'Dépôt principal',
                    'variant_id' => $b->variant_id ? (int) $b->variant_id : null,
                    'variant_name' => $b->variant?->name,
                    'arrived_at_formatted' => $b->arrived_at ? $b->arrived_at->format('d/m/Y') : '—',
                    'status' => $b->status,
                    'status_label' => $b->status_label,
                    'initial_quantity' => (int) $b->initial_quantity,
                    'sold_quantity' => (int) $b->sold_quantity,
                    'remaining_quantity' => (int) $b->remaining_quantity,
                    'unit_cost' => $uCost,
                    'unit_cost_formatted' => currency($uCost),
                    'selling_price' => $bSell,
                    'unit_margin' => $uMargin,
                    'unit_margin_formatted' => ($uMargin >= 0 ? '+' : '') . currency($uMargin),
                    'margin_pct' => $mPct,
                ];
            })->values()->all(),
        ]);
    }

    /**
     * Save updated unit costs per Arrivage (StockBatch) directly from the Admin Profitability pages.
     */
    public function updateProductBatches(Request $request, Product $product, FifoBatchService $fifoService)
    {
        abort_if(!auth()->check() || (!auth()->user()->hasRole('Admin') && !auth()->user()->can('view_profitability')), 403);

        $validated = $request->validate([
            'batch_costs' => ['nullable', 'array'],
            'batch_costs.*' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
        ]);

        DB::transaction(function () use ($product, $validated, $fifoService) {
            if (!empty($validated['batch_costs']) && is_array($validated['batch_costs'])) {
                $batchesById = StockBatch::where('product_id', $product->id)
                    ->whereIn('id', array_map('intval', array_keys($validated['batch_costs'])))
                    ->get()
                    ->keyBy('id');

                foreach ($validated['batch_costs'] as $batchId => $rawVal) {
                    $batch = $batchesById->get((int) $batchId);
                    if (!$batch) {
                        continue;
                    }
                    $newCost = ($rawVal !== null && $rawVal !== '') ? round((float) $rawVal, 2) : 0.0;
                    $fifoService->updateBatchUnitCost($batch, $newCost);
                }
            } elseif (array_key_exists('cost_price', $validated)) {
                $newCatalogCost = ($validated['cost_price'] !== null && $validated['cost_price'] !== '')
                    ? round((float) $validated['cost_price'], 2)
                    : null;
                Product::whereKey($product->id)->update(['cost_price' => $newCatalogCost]);

                $singleBatch = StockBatch::where('product_id', $product->id)->whereNull('variant_id')->get();
                if ($singleBatch->count() === 1 && $newCatalogCost !== null) {
                    $fifoService->updateBatchUnitCost($singleBatch->first(), $newCatalogCost);
                }
            }
        });

        $freshProduct = $product->fresh();
        if (class_exists(ActivityLog::class)) {
            ActivityLog::log(
                'updated',
                $freshProduct,
                ['new' => ['cost_price' => $freshProduct->cost_price]],
                "Mise à jour des coûts par arrivage pour « {$freshProduct->name} »"
            );
        }

        $effectivePrice = (float) ($freshProduct->active_price ?? $freshProduct->price ?? 0);
        $cost = (float) ($freshProduct->cost_price ?? 0);
        $profit = $effectivePrice - $cost;
        $marginPct = $effectivePrice > 0 ? round(($profit / $effectivePrice) * 100, 1) : 0.0;
        $markupPct = $cost > 0 ? round(($profit / $cost) * 100, 1) : 0.0;

        return response()->json([
            'success' => true,
            'message' => "Coûts d'arrivage enregistrés pour « {$freshProduct->name} ».",
            'product' => [
                'id' => (int) $freshProduct->id,
                'cost_price' => round($cost, 2),
                'cost_price_formatted' => number_format($cost, 2, ',', ' ') . ' DH',
                'effective_price' => round($effectivePrice, 2),
                'effective_price_formatted' => number_format($effectivePrice, 2, ',', ' ') . ' DH',
                'profit' => round($profit, 2),
                'profit_formatted' => number_format($profit, 2, ',', ' ') . ' DH',
                'margin_percentage' => $marginPct,
                'markup_percentage' => $markupPct,
            ],
        ]);
    }

    /**
     * Quick AJAX/Form update for product cost price directly from profitability report.
     */
    public function updateCostPrice(Request $request, Product $product)
    {
        abort_if(!auth()->check() || (!auth()->user()->hasRole('Admin') && !auth()->user()->can('view_profitability')), 403);

        $validated = $request->validate([
            'cost_price' => ['required', 'numeric', 'min:0'],
        ]);

        $product->update(['cost_price' => $validated['cost_price']]);

        if ($request->wantsJson() || $request->ajax()) {
            $effectivePrice = (float) ($product->active_price ?? 0);
            $cost = (float)$product->cost_price;
            $profit = $effectivePrice - $cost;
            $marginPct = $effectivePrice > 0 ? round(($profit / $effectivePrice) * 100, 1) : 0;
            $markupPct = $cost > 0 ? round(($profit / $cost) * 100, 1) : 0;

            return response()->json([
                'success' => true,
                'message' => "Prix d'achat enregistré pour \"{$product->name}\".",
                'product' => [
                    'id' => $product->id,
                    'cost_price' => $cost,
                    'cost_price_formatted' => number_format($cost, 2, ',', ' ') . ' DH',
                    'effective_price' => $effectivePrice,
                    'effective_price_formatted' => number_format($effectivePrice, 2, ',', ' ') . ' DH',
                    'profit' => $profit,
                    'profit_formatted' => number_format($profit, 2, ',', ' ') . ' DH',
                    'margin_percentage' => $marginPct,
                    'markup_percentage' => $markupPct,
                ]
            ]);
        }

        return back()->with('success', "Prix d'achat mis à jour pour \"{$product->name}\" : " . number_format($product->cost_price, 2, ',', ' ') . " DH.");
    }

    /**
     * Batch update multiple product costs at once.
     */
    public function updateBatchCosts(Request $request)
    {
        abort_if(!auth()->check() || (!auth()->user()->hasRole('Admin') && !auth()->user()->can('view_profitability')), 403);

        $validated = $request->validate([
            'costs' => ['required', 'array'],
            'costs.*.id' => ['required', 'exists:products,id'],
            'costs.*.cost_price' => ['required', 'numeric', 'min:0'],
        ]);

        $updated = 0;
        foreach ($validated['costs'] as $item) {
            Product::where('id', $item['id'])->update(['cost_price' => $item['cost_price']]);
            $updated++;
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "{$updated} prix d'achat mis à jour avec succès.",
                'updated_count' => $updated,
            ]);
        }

        return back()->with('success', "{$updated} prix d'achat mis à jour avec succès.");
    }

    /**
     * Export profitability report to CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        abort_if(!auth()->check() || !auth()->user()->hasRole('Admin'), 403);

        $period = $request->get('period', 'month');
        [$startDate, $endDate] = $this->resolveDateRange($period, $request->get('start_date'), $request->get('end_date'));
        $sortBy = $request->get('sort', 'profit_desc');
        $storeId = $request->filled('store_id') ? (int) $request->get('store_id') : null;
        $search = trim((string) $request->get('search', ''));
        $marginFilter = $request->get('margin_filter', 'all');

        $productBenefits = $this->profitabilityService->getProductBenefits(
            $startDate,
            $endDate,
            0,
            $sortBy,
            $storeId,
            $search !== '' ? $search : null,
            $marginFilter !== 'all' ? $marginFilter : null
        );

        $filename = 'benefices_marges_' . $startDate->format('Y-m-d') . '_au_' . $endDate->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($productBenefits) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM for Excel

            fputcsv($handle, [
                'Produit',
                'SKU',
                'Marque',
                'Catégorie',
                'Quantité Vendue',
                'Prix Vente Moyen (DH)',
                'Prix de Revient (DH)',
                'Chiffre Affaires (DH)',
                'Coût Total (DH)',
                'Bénéfice Net (DH)',
                'Marge Brute (%)'
            ], ';');

            foreach ($productBenefits as $p) {
                fputcsv($handle, [
                    $p->product_name,
                    $p->product_sku ?? 'N/A',
                    $p->brand_name ?? 'N/A',
                    $p->category_name ?? 'N/A',
                    $p->quantity_sold,
                    number_format($p->avg_selling_price, 2, '.', ''),
                    number_format($p->cost_price, 2, '.', ''),
                    number_format($p->total_revenue, 2, '.', ''),
                    number_format($p->total_cost, 2, '.', ''),
                    number_format($p->net_profit, 2, '.', ''),
                    $p->margin_percentage . '%',
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Resolve date range based on period key.
     */
    private function resolveDateRange(string $period, ?string $start = null, ?string $end = null): array
    {
        return match ($period) {
            'today' => [Carbon::today(), Carbon::today()],
            'yesterday' => [Carbon::yesterday(), Carbon::yesterday()],
            'week' => [Carbon::now()->subDays(6), Carbon::today()],
            'month' => [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()],
            'last_month' => [Carbon::now()->subMonth()->startOfMonth(), Carbon::now()->subMonth()->endOfMonth()],
            'year' => [Carbon::now()->startOfYear(), Carbon::now()->endOfYear()],
            'custom' => [
                $start ? Carbon::parse($start) : Carbon::now()->startOfMonth(),
                $end ? Carbon::parse($end) : Carbon::now()->endOfMonth(),
            ],
            default => [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()],
        };
    }
}

