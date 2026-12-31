<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProfitabilityService
{
    /**
     * Subquery aggregating exact FIFO allocated quantities and costs per order item.
     */
    private function fifoAllocationsSubquery()
    {
        return DB::table('stock_batch_allocations')
            ->whereNotNull('order_item_id')
            ->groupBy('order_item_id')
            ->selectRaw('order_item_id, SUM(quantity) as fifo_qty, SUM(total_cost) as fifo_cost');
    }

    /**
     * SQL expression combining FIFO allocated cost with fallback catalog cost for unallocated units.
     */
    private function itemCostSqlExpression(): string
    {
        return 'COALESCE(fifo_alloc.fifo_cost, 0) + (GREATEST(0, GREATEST(0, order_items.quantity) - COALESCE(fifo_alloc.fifo_qty, 0)) * COALESCE(product_variants.cost_price, products.cost_price, 0))';
    }

    /**
     * Restrict joined `orders` rows to realized sales:
     * - Normal orders (not cancelled)
     * - OR Devis requests that have been converted to Facture AND moved out of 'pending' (not cancelled)
     */
    private function applyRealizedSalesOrderFilter($query): void
    {
        $query->whereNotIn('orders.status', ['cancelled'])
            ->where(function ($q) {
                $q->where('orders.is_devis', false)
                    ->orWhereNull('orders.is_devis')
                    ->orWhere(function ($dq) {
                        $dq->where('orders.is_devis', true)
                            ->where('orders.devis_document_type', 'facture')
                            ->whereNotIn('orders.status', ['pending', 'cancelled']);
                    });
            });
    }

    /**
     * SQL expression representing actual item revenue factoring in custom prices and item discounts.
     */
    private function itemRevenueSqlExpression(): string
    {
        return 'GREATEST(0, COALESCE(order_items.subtotal, order_items.price * GREATEST(0, order_items.quantity)))';
    }

    /**
     * Sort an Order Eloquent query by exact FIFO-aware net benefit (orders without complete cost or cancelled sort last).
     */
    public function applyOrderBenefitSort($query, string $direction = 'desc'): void
    {
        $dir = strtolower($direction) === 'asc' ? 'ASC' : 'DESC';
        $fifoAlloc = $this->fifoAllocationsSubquery();
        $costExpr = $this->itemCostSqlExpression();
        $revExpr = $this->itemRevenueSqlExpression();
        $hasCostCond = '(COALESCE(fifo_alloc.fifo_cost, 0) > 0 OR COALESCE(product_variants.cost_price, products.cost_price, 0) > 0)';
        $costedRevExpr = "CASE WHEN {$hasCostCond} THEN {$revExpr} ELSE 0 END";

        $benefitSub = DB::table('order_items')
            ->join('orders as o_ben', 'order_items.order_id', '=', 'o_ben.id')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('product_variants', 'order_items.variant_id', '=', 'product_variants.id')
            ->leftJoinSub($fifoAlloc, 'fifo_alloc', fn ($join) => $join->on('order_items.id', '=', 'fifo_alloc.order_item_id'))
            ->groupBy('order_items.order_id', 'o_ben.status', 'o_ben.discount')
            ->selectRaw("
                order_items.order_id,
                CASE
                    WHEN LOWER(COALESCE(o_ben.status, '')) = 'cancelled'
                      OR COUNT(*) = 0
                      OR SUM(CASE WHEN NOT {$hasCostCond} THEN 1 ELSE 0 END) > 0
                    THEN NULL
                    ELSE (
                        SUM({$costedRevExpr})
                        - GREATEST(0, COALESCE(o_ben.discount, 0) - SUM(CASE WHEN {$hasCostCond} THEN COALESCE(order_items.discount_amount, 0) ELSE 0 END))
                        - SUM({$costExpr})
                    )
                END as computed_benefit
            ");

        if (empty($query->getQuery()->columns)) {
            $query->select('orders.*');
        }

        $query->leftJoinSub($benefitSub, 'order_benefit_sort', fn ($join) => $join->on('orders.id', '=', 'order_benefit_sort.order_id'))
            ->orderByRaw('CASE WHEN order_benefit_sort.computed_benefit IS NULL THEN 1 ELSE 0 END ASC')
            ->orderByRaw("order_benefit_sort.computed_benefit {$dir}")
            ->orderByDesc('orders.id');
    }

    /**
     * Batch-compute exact FIFO-aware benefit, cost, and margin for a set of order IDs.
     *
     * @param  array<int>  $orderIds
     * @return array<int, array{revenue: float, cost: float, profit: float, margin: float, has_cost: bool, has_missing_cost: bool, is_fifo: bool, is_cancelled: bool}>
     */
    public function getOrderBenefitsMap(array $orderIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $orderIds), fn ($id) => $id > 0)));
        if (empty($ids)) {
            return [];
        }

        $fifoAlloc = $this->fifoAllocationsSubquery();
        $costExpr = $this->itemCostSqlExpression();
        $revExpr = $this->itemRevenueSqlExpression();
        $hasCostCond = '(COALESCE(fifo_alloc.fifo_cost, 0) > 0 OR COALESCE(product_variants.cost_price, products.cost_price, 0) > 0)';
        $costedRevExpr = "CASE WHEN {$hasCostCond} THEN {$revExpr} ELSE 0 END";

        $rows = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('product_variants', 'order_items.variant_id', '=', 'product_variants.id')
            ->leftJoinSub($fifoAlloc, 'fifo_alloc', fn ($join) => $join->on('order_items.id', '=', 'fifo_alloc.order_item_id'))
            ->whereIn('order_items.order_id', $ids)
            ->groupBy('order_items.order_id', 'orders.status', 'orders.discount')
            ->selectRaw("
                order_items.order_id,
                orders.status as order_status,
                COALESCE(orders.discount, 0) as order_discount,
                SUM(CASE WHEN {$hasCostCond} THEN COALESCE(order_items.discount_amount, 0) ELSE 0 END) as item_discounts,
                SUM({$costedRevExpr}) as items_revenue,
                SUM({$costExpr}) as total_cost,
                SUM(COALESCE(fifo_alloc.fifo_qty, 0)) as fifo_qty,
                SUM(CASE WHEN NOT {$hasCostCond} THEN 1 ELSE 0 END) as uncosted_items,
                COUNT(*) as items_count
            ")
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $orderId = (int) $row->order_id;
            $isCancelled = strtolower((string) $row->order_status) === 'cancelled';

            $itemsCount = (int) ($row->items_count ?? 0);
            $uncostedItems = (int) ($row->uncosted_items ?? 0);
            // Only calculate benefit when ALL products in the order have a cost price
            $hasCost = $itemsCount > 0 && $uncostedItems === 0;

            $itemsRevenue = (float) ($row->items_revenue ?? 0);
            $orderDiscount = (float) ($row->order_discount ?? 0);
            $itemDiscounts = (float) ($row->item_discounts ?? 0);
            $unbakedDiscount = max(0.0, $orderDiscount - $itemDiscounts);

            $revenue = ($hasCost && !$isCancelled) ? max(0.0, round($itemsRevenue - $unbakedDiscount, 2)) : 0.0;
            $cost = ($hasCost && !$isCancelled) ? round((float) ($row->total_cost ?? 0), 2) : 0.0;
            $profit = ($hasCost && !$isCancelled) ? round($revenue - $cost, 2) : 0.0;
            $margin = ($hasCost && !$isCancelled && $revenue > 0) ? round(($profit / $revenue) * 100, 1) : 0.0;

            $map[$orderId] = [
                'revenue' => $revenue,
                'cost' => $cost,
                'profit' => $profit,
                'margin' => $margin,
                'has_cost' => $hasCost,
                'has_missing_cost' => $uncostedItems > 0,
                'is_fifo' => (int) ($row->fifo_qty ?? 0) > 0,
                'is_cancelled' => $isCancelled,
            ];
        }

        return $map;
    }

    /**
     * Compute aggregate FIFO-aware revenue, cost, benefit, and margin for all non-cancelled orders
     * matching a filtered Order query (subquery of order IDs).
     *
     * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $orderIdSubquery
     * @return array{revenue: float, cost: float, profit: float, margin: float}
     */
    public function getFilteredOrdersBenefitSummary($orderIdSubquery): array
    {
        $fifoAlloc = $this->fifoAllocationsSubquery();
        $costExpr = $this->itemCostSqlExpression();
        $revExpr = $this->itemRevenueSqlExpression();
        $hasCostCond = '(COALESCE(fifo_alloc.fifo_cost, 0) > 0 OR COALESCE(product_variants.cost_price, products.cost_price, 0) > 0)';
        $costedRevExpr = "CASE WHEN {$hasCostCond} THEN {$revExpr} ELSE 0 END";

        $perOrder = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('product_variants', 'order_items.variant_id', '=', 'product_variants.id')
            ->leftJoinSub($fifoAlloc, 'fifo_alloc', fn ($join) => $join->on('order_items.id', '=', 'fifo_alloc.order_item_id'))
            ->whereIn('orders.id', $orderIdSubquery)
            ->whereNotIn('orders.status', ['cancelled'])
            ->groupBy('orders.id', 'orders.discount')
            ->havingRaw("COUNT(*) > 0 AND SUM(CASE WHEN NOT {$hasCostCond} THEN 1 ELSE 0 END) = 0")
            ->selectRaw("
                orders.id,
                CASE WHEN SUM({$costedRevExpr}) > 0
                    THEN GREATEST(0, SUM({$costedRevExpr}) - GREATEST(0, COALESCE(orders.discount, 0) - SUM(CASE WHEN {$hasCostCond} THEN COALESCE(order_items.discount_amount, 0) ELSE 0 END)))
                    ELSE 0
                END as order_revenue,
                SUM({$costExpr}) as order_cost
            ");

        $totals = DB::query()
            ->fromSub($perOrder, 'ord_summary')
            ->selectRaw('COALESCE(SUM(order_revenue), 0) as total_revenue, COALESCE(SUM(order_cost), 0) as total_cost')
            ->first();

        $revenue = round((float) ($totals->total_revenue ?? 0), 2);
        $cost = round((float) ($totals->total_cost ?? 0), 2);
        $profit = round($revenue - $cost, 2);
        $margin = $revenue > 0 ? round(($profit / $revenue) * 100, 1) : 0.0;

        return [
            'revenue' => $revenue,
            'cost' => $cost,
            'profit' => $profit,
            'margin' => $margin,
        ];
    }

    /**
     * Compute overall financial benefits and margins over a period, factoring in Operating Expenses.
     */
    public function getOverallBenefits(Carbon $startDate, Carbon $endDate, ?int $storeId = null): array
    {
        $from = $startDate->copy()->startOfDay();
        $to = $endDate->copy()->endOfDay();
        $fifoAlloc = $this->fifoAllocationsSubquery();
        $costExpr = $this->itemCostSqlExpression();
        $revExpr = $this->itemRevenueSqlExpression();

        $data = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('product_variants', 'order_items.variant_id', '=', 'product_variants.id')
            ->leftJoinSub($fifoAlloc, 'fifo_alloc', fn ($join) => $join->on('order_items.id', '=', 'fifo_alloc.order_item_id'))
            ->whereBetween('orders.created_at', [$from, $to])
            ->tap(fn ($q) => $this->applyRealizedSalesOrderFilter($q))
            ->when($storeId, fn($q) => $q->where('order_items.store_id', $storeId))
            ->selectRaw("
                COUNT(DISTINCT orders.id) as orders_count,
                SUM(order_items.quantity) as items_sold,
                SUM({$revExpr}) as total_revenue,
                SUM({$costExpr}) as total_cost,
                SUM(CASE WHEN COALESCE(fifo_alloc.fifo_cost, 0) <= 0 AND (COALESCE(product_variants.cost_price, products.cost_price, 0) <= 0) THEN {$revExpr} ELSE 0 END) as uncosted_revenue,
                COUNT(DISTINCT CASE WHEN COALESCE(fifo_alloc.fifo_cost, 0) <= 0 AND (COALESCE(product_variants.cost_price, products.cost_price, 0) <= 0) THEN products.id END) as uncosted_products_sold
            ")
            ->first();

        // Total Operating Expenses in this period (optionally scoped by store)
        $totalExpenses = (float) DB::table('expenses')
            ->whereBetween('expense_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->where('status', 'paid')
            ->when($storeId, fn($q) => $q->where('store_id', $storeId))
            ->sum('amount');

        $revenue = (float) ($data->total_revenue ?? 0);
        $cost = (float) ($data->total_cost ?? 0);
        
        // Gross Profit (Marge Brute Ventes - Coût Achat Marchandises)
        $grossProfit = $revenue - $cost;
        $grossMargin = $revenue > 0 ? round(($grossProfit / $revenue) * 100, 2) : 0;
        $markup = $cost > 0 ? round(($grossProfit / $cost) * 100, 2) : 0;

        // General Net Profit (Bénéfice Net Réel Global = Marge Brute - Dépenses d'exploitation)
        $netProfit = $grossProfit - $totalExpenses;
        $netMargin = $revenue > 0 ? round(($netProfit / $revenue) * 100, 2) : 0;

        $ordersCount = (int) ($data->orders_count ?? 0);
        $itemsSold = (int) ($data->items_sold ?? 0);
        $avgProfitPerOrder = $ordersCount > 0 ? round($netProfit / $ordersCount, 2) : 0;
        $uncostedRevenue = (float) ($data->uncosted_revenue ?? 0);
        $uncostedProductsSold = (int) ($data->uncosted_products_sold ?? 0);

        // Fixed Recurring Monthly Burn Rate (Charges Fixes d'Exploitation)
        $monthlyBurnRate = (float) DB::table('recurring_expenses')
            ->where('is_active', true)
            ->when($storeId, fn($q) => $q->where('store_id', $storeId))
            ->sum('amount');

        // Seuil de rentabilité (Point Mort en Chiffre d'Affaires) = Charges Fixes / Taux de Marge Brute
        $breakEvenRevenue = 0;
        $breakEvenAchieved = false;
        $breakEvenProgress = 0;
        $remainingMarginToBreakEven = 0;

        if ($grossMargin > 0 && $monthlyBurnRate > 0) {
            $breakEvenRevenue = round(($monthlyBurnRate / ($grossMargin / 100)), 2);
            $breakEvenProgress = round(min(100, max(0, ($grossProfit / $monthlyBurnRate) * 100)), 1);
            $breakEvenAchieved = $grossProfit >= $monthlyBurnRate;
            $remainingMarginToBreakEven = max(0, $monthlyBurnRate - $grossProfit);
        }

        return [
            'total_revenue'                  => $revenue,
            'total_cost'                     => $cost,
            'gross_profit'                   => $grossProfit,
            'gross_margin'                   => $grossMargin,
            'total_expenses'                 => $totalExpenses,
            'net_profit'                     => $netProfit,
            'margin_percentage'              => $netMargin,
            'markup_percentage'              => $markup,
            'orders_count'                   => $ordersCount,
            'items_sold'                     => $itemsSold,
            'avg_profit_per_order'           => $avgProfitPerOrder,
            'uncosted_revenue'               => $uncostedRevenue,
            'uncosted_products_sold'         => $uncostedProductsSold,
            'monthly_burn_rate'              => $monthlyBurnRate,
            'break_even_revenue'             => $breakEvenRevenue,
            'break_even_progress'            => $breakEvenProgress,
            'break_even_achieved'            => $breakEvenAchieved,
            'remaining_margin_to_break_even' => $remainingMarginToBreakEven,
        ];
    }

    /**
     * Compute benefits broken down across all products (sold + catalog).
     */
    public function getProductBenefits(
        Carbon $startDate,
        Carbon $endDate,
        int $limit = 0,
        string $sortBy = 'profit_desc',
        ?int $storeId = null,
        ?string $search = null,
        ?string $marginFilter = null
    ): Collection {
        $from = $startDate->copy()->startOfDay();
        $to = $endDate->copy()->endOfDay();
        $fifoAlloc = $this->fifoAllocationsSubquery();
        $costExpr = $this->itemCostSqlExpression();
        $revExpr = $this->itemRevenueSqlExpression();

        $salesSub = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('product_variants', 'order_items.variant_id', '=', 'product_variants.id')
            ->leftJoinSub($fifoAlloc, 'fifo_alloc', fn ($join) => $join->on('order_items.id', '=', 'fifo_alloc.order_item_id'))
            ->whereBetween('orders.created_at', [$from, $to])
            ->tap(fn ($q) => $this->applyRealizedSalesOrderFilter($q))
            ->when($storeId, fn($q) => $q->where('order_items.store_id', $storeId))
            ->groupBy('order_items.product_id')
            ->selectRaw("
                order_items.product_id,
                SUM(order_items.quantity) as quantity_sold,
                (SUM({$revExpr}) / NULLIF(SUM(order_items.quantity), 0)) as avg_selling_price,
                SUM({$revExpr}) as total_revenue,
                SUM({$costExpr}) as total_cost
            ");

        $query = DB::table('products')
            ->leftJoinSub($salesSub, 'sales', fn($join) => $join->on('products.id', '=', 'sales.product_id'))
            ->leftJoin('brands', 'products.brand_id', '=', 'brands.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->when($storeId, function ($q) use ($storeId) {
                $q->where(function ($sub) use ($storeId) {
                    $sub->whereRaw('COALESCE(sales.quantity_sold, 0) > 0')
                        ->orWhereExists(function ($st) use ($storeId) {
                            $st->select(DB::raw(1))
                                ->from('product_stocks')
                                ->whereColumn('product_stocks.product_id', 'products.id')
                                ->where('product_stocks.store_id', $storeId)
                                ->where('product_stocks.quantity', '>', 0);
                        });
                });
            })
            ->when($search !== null && trim($search) !== '', function ($q) use ($search) {
                $matchedIds = ProductSearchService::getSearchProductIds(
                    search: trim($search),
                    activeOnly: false
                );
                if (empty($matchedIds)) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->whereIn('products.id', $matchedIds);
                }
            })
            ->selectRaw('
                products.id as product_id,
                products.name as product_name,
                products.sku as product_sku,
                products.image as product_image,
                products.price as current_price,
                COALESCE(products.stock, products.stock_quantity, 0) as catalog_stock,
                COALESCE(products.cost_price, 0) as cost_price,
                brands.name as brand_name,
                categories.name as category_name,
                COALESCE(sales.quantity_sold, 0) as quantity_sold,
                COALESCE(sales.avg_selling_price, products.price, 0) as avg_selling_price,
                COALESCE(sales.total_revenue, 0) as total_revenue,
                COALESCE(sales.total_cost, 0) as total_cost,
                (COALESCE(sales.total_revenue, 0) - COALESCE(sales.total_cost, 0)) as net_profit
            ');

        $results = $query->get();
        $totalGroupProfit = (float) $results->where('net_profit', '>', 0)->sum('net_profit');

        $mapped = $results->map(function ($item) use ($totalGroupProfit) {
            $qty = (int) $item->quantity_sold;
            $revenue = (float) $item->total_revenue;
            $cost = (float) $item->total_cost;
            $profit = (float) $item->net_profit;
            $unitSell = (float) $item->avg_selling_price;
            $unitCost = $qty > 0 && $cost > 0 ? round($cost / $qty, 2) : (float) $item->cost_price;

            $item->quantity_sold = $qty;
            $item->catalog_stock = (int) $item->catalog_stock;
            $item->has_cost = ((float) $item->cost_price > 0) || ($qty > 0 && $cost > 0);
            $item->is_sold = $qty > 0;

            if ($qty > 0 && $revenue > 0) {
                $item->margin_percentage = round(($profit / $revenue) * 100, 1);
                $item->is_catalog_margin = false;
            } elseif ($unitSell > 0 && $item->has_cost) {
                $item->margin_percentage = round((($unitSell - $unitCost) / $unitSell) * 100, 1);
                $item->is_catalog_margin = true;
            } else {
                $item->margin_percentage = 0.0;
                $item->is_catalog_margin = $qty === 0;
            }

            $item->unit_margin = round($unitSell - $unitCost, 2);
            $item->markup_percentage = $cost > 0 ? round(($profit / $cost) * 100, 1) : null;
            $item->profit_share = ($totalGroupProfit > 0 && $profit > 0) ? round(($profit / $totalGroupProfit) * 100, 1) : 0;

            return $item;
        });

        if ($marginFilter && $marginFilter !== 'all') {
            $mapped = $mapped->filter(function ($item) use ($marginFilter) {
                return match ($marginFilter) {
                    'sold_only' => $item->is_sold,
                    'missing_cost' => !$item->has_cost,
                    'negative' => $item->has_cost && ($item->is_sold ? $item->net_profit < 0 : $item->unit_margin < 0),
                    'low' => $item->has_cost && $item->margin_percentage >= 0 && $item->margin_percentage < 15,
                    'healthy' => $item->has_cost && $item->margin_percentage >= 15,
                    default => true,
                };
            })->values();
        }

        $sorted = match ($sortBy) {
            'quantity_desc' => $mapped->sortBy([['quantity_sold', 'desc'], ['total_revenue', 'desc'], ['product_name', 'asc']]),
            'revenue_desc' => $mapped->sortBy([['total_revenue', 'desc'], ['quantity_sold', 'desc'], ['product_name', 'asc']]),
            'profit_asc' => $mapped->sortBy([['net_profit', 'asc'], ['unit_margin', 'asc'], ['product_name', 'asc']]),
            'margin_desc' => $mapped->sortBy([['margin_percentage', 'desc'], ['net_profit', 'desc'], ['product_name', 'asc']]),
            'margin_asc' => $mapped->sortBy([['margin_percentage', 'asc'], ['net_profit', 'asc'], ['product_name', 'asc']]),
            'name_asc' => $mapped->sortBy('product_name', SORT_NATURAL | SORT_FLAG_CASE),
            default => $mapped->sortBy([['net_profit', 'desc'], ['quantity_sold', 'desc'], ['product_name', 'asc']]),
        };

        $sorted = $sorted->values();
        return $limit > 0 ? $sorted->take($limit)->values() : $sorted;
    }

    /**
     * Compute benefits broken down by Brand.
     */
    public function getBrandBenefits(Carbon $startDate, Carbon $endDate, ?int $storeId = null): Collection
    {
        $fifoAlloc = $this->fifoAllocationsSubquery();
        $costExpr = $this->itemCostSqlExpression();
        $revExpr = $this->itemRevenueSqlExpression();

        $brands = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('product_variants', 'order_items.variant_id', '=', 'product_variants.id')
            ->leftJoinSub($fifoAlloc, 'fifo_alloc', fn ($join) => $join->on('order_items.id', '=', 'fifo_alloc.order_item_id'))
            ->leftJoin('brands', 'products.brand_id', '=', 'brands.id')
            ->whereBetween('orders.created_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->tap(fn ($q) => $this->applyRealizedSalesOrderFilter($q))
            ->when($storeId, fn($q) => $q->where('order_items.store_id', $storeId))
            ->selectRaw("
                COALESCE(brands.id, 0) as brand_id,
                COALESCE(brands.name, 'Sans Marque') as brand_name,
                brands.logo as brand_logo,
                COUNT(DISTINCT products.id) as products_count,
                SUM(order_items.quantity) as items_sold,
                SUM({$revExpr}) as total_revenue,
                SUM({$costExpr}) as total_cost,
                (SUM({$revExpr}) - SUM({$costExpr})) as net_profit
            ")
            ->groupBy('brands.id', 'brands.name', 'brands.logo')
            ->orderBy('net_profit', 'desc')
            ->get();

        $overallProfit = (float) $brands->sum('net_profit');

        return $brands->map(function ($b) use ($overallProfit) {
            $revenue = (float) $b->total_revenue;
            $cost = (float) $b->total_cost;
            $profit = (float) $b->net_profit;
            $b->margin_percentage = $revenue > 0 ? round(($profit / $revenue) * 100, 1) : 0;
            $b->profit_share = ($overallProfit > 0 && $profit > 0) ? round(($profit / $overallProfit) * 100, 1) : 0;
            return $b;
        });
    }

    /**
     * Compute benefits broken down by Category.
     */
    public function getCategoryBenefits(Carbon $startDate, Carbon $endDate, ?int $storeId = null): Collection
    {
        $fifoAlloc = $this->fifoAllocationsSubquery();
        $costExpr = $this->itemCostSqlExpression();
        $revExpr = $this->itemRevenueSqlExpression();

        $categories = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('product_variants', 'order_items.variant_id', '=', 'product_variants.id')
            ->leftJoinSub($fifoAlloc, 'fifo_alloc', fn ($join) => $join->on('order_items.id', '=', 'fifo_alloc.order_item_id'))
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->whereBetween('orders.created_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->tap(fn ($q) => $this->applyRealizedSalesOrderFilter($q))
            ->when($storeId, fn($q) => $q->where('order_items.store_id', $storeId))
            ->selectRaw("
                COALESCE(categories.id, 0) as category_id,
                COALESCE(categories.name, 'Non Catégorisé') as category_name,
                COUNT(DISTINCT products.id) as products_count,
                SUM(order_items.quantity) as items_sold,
                SUM({$revExpr}) as total_revenue,
                SUM({$costExpr}) as total_cost,
                (SUM({$revExpr}) - SUM({$costExpr})) as net_profit
            ")
            ->groupBy('categories.id', 'categories.name')
            ->orderBy('net_profit', 'desc')
            ->get();

        $overallProfit = (float) $categories->sum('net_profit');

        return $categories->map(function ($c) use ($overallProfit) {
            $revenue = (float) $c->total_revenue;
            $cost = (float) $c->total_cost;
            $profit = (float) $c->net_profit;
            $c->margin_percentage = $revenue > 0 ? round(($profit / $revenue) * 100, 1) : 0;
            $c->profit_share = ($overallProfit > 0 && $profit > 0) ? round(($profit / $overallProfit) * 100, 1) : 0;
            return $c;
        });
    }

    /**
     * Get day-by-day (or monthly) financial timeline trends for Chart.js including expenses.
     */
    public function getTimelineTrends(Carbon $startDate, Carbon $endDate, ?int $storeId = null): array
    {
        $diffDays = $startDate->diffInDays($endDate);
        $groupByFormat = $diffDays > 62 ? '%Y-%m' : '%Y-%m-%d';
        $displayFormat = $diffDays > 62 ? 'M Y' : 'd/m';
        $fifoAlloc = $this->fifoAllocationsSubquery();
        $costExpr = $this->itemCostSqlExpression();
        $revExpr = $this->itemRevenueSqlExpression();

        $rawTrends = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('product_variants', 'order_items.variant_id', '=', 'product_variants.id')
            ->leftJoinSub($fifoAlloc, 'fifo_alloc', fn ($join) => $join->on('order_items.id', '=', 'fifo_alloc.order_item_id'))
            ->whereBetween('orders.created_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->tap(fn ($q) => $this->applyRealizedSalesOrderFilter($q))
            ->when($storeId, fn($q) => $q->where('order_items.store_id', $storeId))
            ->selectRaw("
                DATE_FORMAT(orders.created_at, '{$groupByFormat}') as period_key,
                SUM({$revExpr}) as revenue,
                SUM({$costExpr}) as cost
            ")
            ->groupBy('period_key')
            ->orderBy('period_key', 'asc')
            ->get()
            ->keyBy('period_key');

        $rawExpenses = DB::table('expenses')
            ->whereBetween('expense_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->where('status', 'paid')
            ->when($storeId, fn($q) => $q->where('store_id', $storeId))
            ->selectRaw("
                DATE_FORMAT(expense_date, '{$groupByFormat}') as period_key,
                SUM(amount) as expense
            ")
            ->groupBy('period_key')
            ->get()
            ->keyBy('period_key');

        $labels = [];
        $revenues = [];
        $costs = [];
        $expenses = [];
        $grossProfits = [];
        $profits = [];
        $margins = [];

        $current = $startDate->copy();
        while ($current->lte($endDate)) {
            $key = $diffDays > 62 ? $current->format('Y-m') : $current->format('Y-m-d');
            $label = $diffDays > 62 ? $current->translatedFormat('M Y') : $current->format('d/m');

            if (!in_array($label, $labels)) {
                $labels[] = $label;
                $row = $rawTrends->get($key);
                $expRow = $rawExpenses->get($key);

                $rev = (float) ($row->revenue ?? 0);
                $cst = (float) ($row->cost ?? 0);
                $exp = (float) ($expRow->expense ?? 0);
                $gross = $rev - $cst;
                $prf = $gross - $exp;
                $mrg = $rev > 0 ? round(($prf / $rev) * 100, 1) : 0;

                $revenues[] = $rev;
                $costs[] = $cst;
                $expenses[] = $exp;
                $grossProfits[] = $gross;
                $profits[] = $prf;
                $margins[] = $mrg;
            }

            if ($diffDays > 62) {
                $current->addMonth();
            } else {
                $current->addDay();
            }
        }

        return [
            'labels'        => $labels,
            'revenues'      => $revenues,
            'costs'         => $costs,
            'expenses'      => $expenses,
            'gross_profits' => $grossProfits,
            'profits'       => $profits,
            'margins'       => $margins,
        ];
    }

    /**
     * Get operating expenses breakdown by category over a period.
     */
    public function getExpenseBreakdown(Carbon $startDate, Carbon $endDate, ?int $storeId = null): Collection
    {
        $breakdown = DB::table('expenses')
            ->whereBetween('expense_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->where('status', 'paid')
            ->when($storeId, fn($q) => $q->where('store_id', $storeId))
            ->selectRaw('
                category,
                COUNT(*) as count,
                SUM(amount) as total_amount
            ')
            ->groupBy('category')
            ->orderBy('total_amount', 'desc')
            ->get();

        $overallExpenses = (float) $breakdown->sum('total_amount');

        return $breakdown->map(function ($item) use ($overallExpenses) {
            $catMeta = \App\Models\Expense::$categories[$item->category] ?? [
                'label' => ucfirst($item->category),
                'badge' => 'bg-light text-secondary border',
                'icon'  => 'fas fa-receipt',
            ];

            $amount = (float) $item->total_amount;
            $item->label = $catMeta['label'];
            $item->badge = $catMeta['badge'];
            $item->icon = $catMeta['icon'];
            $item->total_amount = $amount;
            $item->share_percentage = $overallExpenses > 0 ? round(($amount / $overallExpenses) * 100, 1) : 0;

            return $item;
        });
    }

    /**
     * Consolidated financial & logistics overview per active store / warehouse.
     */
    public function getStoreOverview(Carbon $startDate, Carbon $endDate): Collection
    {
        $stores = DB::table('stores')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $stockByStore = DB::table('product_stocks')
            ->join('products', 'product_stocks.product_id', '=', 'products.id')
            ->selectRaw('
                product_stocks.store_id,
                SUM(product_stocks.quantity) as stock_units,
                SUM(product_stocks.quantity * COALESCE(products.cost_price, 0)) as cost_valuation,
                SUM(product_stocks.quantity * COALESCE(products.price, 0)) as retail_valuation
            ')
            ->groupBy('product_stocks.store_id')
            ->get()
            ->keyBy('store_id');

        $expensesByStore = DB::table('expenses')
            ->whereNotNull('store_id')
            ->where('status', 'paid')
            ->whereBetween('expense_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->selectRaw('store_id, SUM(amount) as total_expenses')
            ->groupBy('store_id')
            ->get()
            ->keyBy('store_id');

        $collectionsByStore = DB::table('customer_transactions')
            ->whereNotNull('store_id')
            ->where('type', 'payment_received')
            ->whereBetween('payment_date', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->selectRaw('store_id, SUM(amount) as total_collected')
            ->groupBy('store_id')
            ->get()
            ->keyBy('store_id');

        $arrivalsByStore = DB::table('shipments')
            ->whereNotNull('store_id')
            ->where('status', 'received')
            ->whereBetween('received_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->selectRaw('store_id, COUNT(*) as arrivals_count, SUM(total_landed_cost) as landed_cost')
            ->groupBy('store_id')
            ->get()
            ->keyBy('store_id');

        $fifoAlloc = $this->fifoAllocationsSubquery();
        $costExpr = $this->itemCostSqlExpression();
        $revExpr = $this->itemRevenueSqlExpression();

        $salesByStore = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('product_variants', 'order_items.variant_id', '=', 'product_variants.id')
            ->leftJoinSub($fifoAlloc, 'fifo_alloc', fn ($join) => $join->on('order_items.id', '=', 'fifo_alloc.order_item_id'))
            ->whereNotNull('order_items.store_id')
            ->whereBetween('orders.created_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->tap(fn ($q) => $this->applyRealizedSalesOrderFilter($q))
            ->selectRaw("
                order_items.store_id,
                COUNT(DISTINCT orders.id) as orders_count,
                SUM(order_items.quantity) as items_sold,
                SUM({$revExpr}) as total_revenue,
                SUM({$costExpr}) as total_cost
            ")
            ->groupBy('order_items.store_id')
            ->get()
            ->keyBy('store_id');

        return $stores->map(function ($store) use ($stockByStore, $expensesByStore, $collectionsByStore, $arrivalsByStore, $salesByStore) {
            $stock = $stockByStore->get($store->id);
            $exp = (float) ($expensesByStore->get($store->id)->total_expenses ?? 0);
            $col = (float) ($collectionsByStore->get($store->id)->total_collected ?? 0);
            $arr = $arrivalsByStore->get($store->id);
            $sales = $salesByStore->get($store->id);

            $rev = (float) ($sales->total_revenue ?? 0);
            $cogs = (float) ($sales->total_cost ?? 0);
            $grossProfit = $rev - $cogs;
            $netProfit = $grossProfit - $exp;
            $grossMargin = $rev > 0 ? round(($grossProfit / $rev) * 100, 1) : 0;

            return (object) [
                'id' => $store->id,
                'name' => $store->name,
                'code' => $store->code,
                'type' => $store->type,
                'stock_units' => (int) ($stock->stock_units ?? 0),
                'cost_valuation' => (float) ($stock->cost_valuation ?? 0),
                'retail_valuation' => (float) ($stock->retail_valuation ?? 0),
                'period_revenue' => $rev,
                'period_cogs' => $cogs,
                'period_gross_profit' => $grossProfit,
                'period_net_profit' => $netProfit,
                'margin_percentage' => $grossMargin,
                'orders_count' => (int) ($sales->orders_count ?? 0),
                'items_sold' => (int) ($sales->items_sold ?? 0),
                'period_expenses' => $exp,
                'period_collections' => $col,
                'arrivals_count' => (int) ($arr->arrivals_count ?? 0),
                'arrivals_landed_cost' => (float) ($arr->landed_cost ?? 0),
                'net_cash_flow' => $col - $exp,
            ];
        });
    }

    /**
     * Compute aggregate FIFO-aware revenue, cost, benefit, and margin for a custom list of product IDs.
     */
    public function getCustomProductIdsSummary(array $productIds, Carbon $startDate, Carbon $endDate, ?int $storeId = null): array
    {
        if (empty($productIds)) {
            return [
                'revenue' => 0.0,
                'cost' => 0.0,
                'profit' => 0.0,
                'margin' => 0.0,
                'units_sold' => 0,
                'orders_count' => 0,
            ];
        }

        $fifoAlloc = $this->fifoAllocationsSubquery();
        $costExpr = $this->itemCostSqlExpression();
        $revExpr = $this->itemRevenueSqlExpression();

        $query = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('product_variants', 'order_items.variant_id', '=', 'product_variants.id')
            ->leftJoinSub($fifoAlloc, 'fifo_alloc', fn ($join) => $join->on('order_items.id', '=', 'fifo_alloc.order_item_id'))
            ->whereIn('order_items.product_id', $productIds)
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->whereNull('orders.deleted_at');

        $this->applyRealizedSalesOrderFilter($query);
        if ($storeId) {
            $query->where('order_items.store_id', $storeId);
        }

        $row = $query->selectRaw("
            COALESCE(SUM({$revExpr}), 0) as total_revenue,
            COALESCE(SUM({$costExpr}), 0) as total_cost,
            COALESCE(SUM(GREATEST(0, order_items.quantity)), 0) as units_sold,
            COUNT(DISTINCT orders.id) as orders_count
        ")->first();

        $revenue = round((float) ($row->total_revenue ?? 0), 2);
        $cost = round((float) ($row->total_cost ?? 0), 2);
        $profit = round($revenue - $cost, 2);
        $margin = $revenue > 0 ? round(($profit / $revenue) * 100, 1) : 0.0;

        return [
            'revenue' => $revenue,
            'cost' => $cost,
            'profit' => $profit,
            'margin' => $margin,
            'units_sold' => (int) ($row->units_sold ?? 0),
            'orders_count' => (int) ($row->orders_count ?? 0),
        ];
    }

    /**
     * Per-product breakdown for a custom list of product IDs over a date range.
     */
    public function getCustomProductIdsBreakdown(array $productIds, Carbon $startDate, Carbon $endDate, ?int $storeId = null): array
    {
        if (empty($productIds)) {
            return [];
        }

        $fifoAlloc = $this->fifoAllocationsSubquery();
        $costExpr = $this->itemCostSqlExpression();
        $revExpr = $this->itemRevenueSqlExpression();

        $query = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('product_variants', 'order_items.variant_id', '=', 'product_variants.id')
            ->leftJoinSub($fifoAlloc, 'fifo_alloc', fn ($join) => $join->on('order_items.id', '=', 'fifo_alloc.order_item_id'))
            ->whereIn('order_items.product_id', $productIds)
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->whereNull('orders.deleted_at');

        $this->applyRealizedSalesOrderFilter($query);
        if ($storeId) {
            $query->where('order_items.store_id', $storeId);
        }

        $rows = $query->groupBy('order_items.product_id', 'products.name', 'products.sku')
            ->selectRaw("
                order_items.product_id,
                COALESCE(products.name, MAX(order_items.product_name)) as product_name,
                COALESCE(products.sku, MAX(order_items.product_sku), 'N/A') as sku,
                COALESCE(SUM(GREATEST(0, order_items.quantity)), 0) as units_sold,
                COALESCE(SUM({$revExpr}), 0) as revenue,
                COALESCE(SUM({$costExpr}), 0) as cost
            ")
            ->orderByDesc(DB::raw("COALESCE(SUM({$revExpr}), 0) - COALESCE(SUM({$costExpr}), 0)"))
            ->get();

        return $rows->map(function ($r) {
            $rev = round((float) $r->revenue, 2);
            $cost = round((float) $r->cost, 2);
            $profit = round($rev - $cost, 2);
            $margin = $rev > 0 ? round(($profit / $rev) * 100, 1) : 0.0;

            return [
                'product_id' => (int) $r->product_id,
                'name' => $r->product_name,
                'sku' => $r->sku,
                'units_sold' => (int) $r->units_sold,
                'revenue' => $rev,
                'cost' => $cost,
                'profit' => $profit,
                'margin' => $margin,
            ];
        })->values()->all();
    }
}

