<?php

namespace App\Http\Controllers;

use App\Models\BenefitGroup;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Services\ProductSearchService;
use App\Services\ProfitabilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BenefitGroupController extends Controller
{
    protected function authorizeAccess(): void
    {
        abort_if(
            !auth()->check() || (!auth()->user()->hasAnyRole(['Admin', 'Super Admin']) && !auth()->user()->can('view_profitability') && !auth()->user()->can('view_reports')),
            403,
            'Accès réservé aux Administrateurs.'
        );
    }

    public function index(Request $request, ProfitabilityService $profitabilityService)
    {
        $this->authorizeAccess();
        $preset = $request->input('preset', 'this_month');
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $startDate = Carbon::parse($request->start_date)->startOfDay();
            $endDate = Carbon::parse($request->end_date)->endOfDay();
            $preset = 'custom';
        } else {
            [$startDate, $endDate] = match ($preset) {
                'today' => [now()->startOfDay(), now()->endOfDay()],
                'yesterday' => [now()->subDay()->startOfDay(), now()->subDay()->endOfDay()],
                'this_week' => [now()->startOfWeek(), now()->endOfWeek()],
                'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
                'all' => [Carbon::create(2020, 1, 1)->startOfDay(), now()->endOfDay()],
                default => [now()->startOfMonth(), now()->endOfMonth()],
            };
        }

        $storeId = $request->filled('store_id') ? (int) $request->store_id : null;

        $groups = BenefitGroup::orderByDesc('id')->get();
        $brands = Brand::orderBy('name')->get(['id', 'name']);
        $categories = Category::orderBy('name')->get(['id', 'name', 'parent_id']);
        $products = Product::orderBy('name')->get(['id', 'name', 'sku', 'price', 'cost_price', 'brand_id', 'category_id']);
        $stores = Store::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);

        $brandMap = $brands->keyBy('id');
        $categoryMap = $categories->keyBy('id');
        $productMap = $products->keyBy('id');

        $groupCards = $groups->map(function (BenefitGroup $group) use ($profitabilityService, $startDate, $endDate, $storeId, $brandMap, $categoryMap, $productMap) {
            $matchedIds = $group->resolveMatchedProductIds();
            $metrics = $profitabilityService->getCustomProductIdsSummary($matchedIds, $startDate, $endDate, $storeId);

            return [
                'group' => $group,
                'matched_count' => count($matchedIds),
                'metrics' => $metrics,
                'selected_brands' => collect($group->brand_ids ?? [])->map(fn ($id) => $brandMap->get((int) $id))->filter()->values(),
                'selected_categories' => collect($group->category_ids ?? [])->map(fn ($id) => $categoryMap->get((int) $id))->filter()->values(),
                'selected_products' => collect($group->product_ids ?? [])->map(fn ($id) => $productMap->get((int) $id))->filter()->values(),
            ];
        });

        return view('profitability.groups', compact(
            'groupCards',
            'brands',
            'categories',
            'products',
            'stores',
            'preset',
            'startDate',
            'endDate',
            'storeId'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeAccess();
        $validated = $this->validateGroup($request);
        BenefitGroup::create(array_merge($validated, [
            'created_by' => Auth::id(),
        ]));

        return redirect()->route('reports.profitability.groups')->with('success', 'Groupe de bénéfices créé avec succès.');
    }

    public function update(Request $request, BenefitGroup $benefitGroup)
    {
        $this->authorizeAccess();
        $validated = $this->validateGroup($request);
        $benefitGroup->update($validated);

        return redirect()->route('reports.profitability.groups')->with('success', 'Groupe de bénéfices mis à jour.');
    }

    public function destroy(BenefitGroup $benefitGroup)
    {
        $this->authorizeAccess();
        $benefitGroup->delete();

        return redirect()->route('reports.profitability.groups')->with('success', 'Groupe de bénéfices supprimé.');
    }

    public function show(Request $request, BenefitGroup $benefitGroup, ProfitabilityService $profitabilityService)
    {
        $this->authorizeAccess();
        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->start_date)->startOfDay()
            : now()->startOfMonth();
        $endDate = $request->filled('end_date')
            ? Carbon::parse($request->end_date)->endOfDay()
            : now()->endOfMonth();
        $storeId = $request->filled('store_id') ? (int) $request->store_id : null;

        $matchedIds = $benefitGroup->resolveMatchedProductIds();
        $breakdown = $profitabilityService->getCustomProductIdsBreakdown($matchedIds, $startDate, $endDate, $storeId);

        return response()->json([
            'success' => true,
            'group' => [
                'id' => $benefitGroup->id,
                'name' => $benefitGroup->name,
                'color' => $benefitGroup->color,
                'matched_count' => count($matchedIds),
            ],
            'items' => $breakdown,
        ]);
    }

    /**
     * Search products using the same ProductSearchService engine as the Products page.
     */
    public function searchProducts(Request $request)
    {
        $this->authorizeAccess();

        $search = trim((string) $request->input('q', ''));
        $query = Product::query()
            ->select(['products.id', 'products.name', 'products.sku', 'products.brand_id', 'products.category_id', 'products.image'])
            ->with(['brand:id,name', 'productCategory:id,name', 'primaryImage:id,product_id,image_path,is_primary']);

        if ($search !== '') {
            $matchedIds = ProductSearchService::getSearchProductIds(
                search: $search,
                activeOnly: false
            );
            if (empty($matchedIds)) {
                return response()->json(['success' => true, 'products' => []]);
            }
            $idList = implode(',', array_map('intval', $matchedIds));
            $query->whereIn('products.id', $matchedIds)
                ->orderByRaw("FIELD(products.id, {$idList})");
        } else {
            $query->orderBy('products.name');
        }

        $products = $query->limit(60)->get()->map(function (Product $p) {
            return [
                'id' => (int) $p->id,
                'name' => $p->name,
                'sku' => $p->sku ?: 'N/A',
                'brand' => $p->brand?->name,
                'category' => $p->productCategory?->name,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'products' => $products,
        ]);
    }

    protected function validateGroup(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'string', 'max:20'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'brand_ids' => ['nullable', 'array'],
            'brand_ids.*' => ['integer', 'exists:brands,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);

        $productIds = array_values(array_unique(array_map('intval', $data['product_ids'] ?? [])));
        $brandIds = array_values(array_unique(array_map('intval', $data['brand_ids'] ?? [])));
        $categoryIds = array_values(array_unique(array_map('intval', $data['category_ids'] ?? [])));

        if (empty($productIds) && empty($brandIds) && empty($categoryIds)) {
            abort(422, 'Veuillez sélectionner au moins un produit, une marque ou une catégorie.');
        }

        return [
            'name' => trim($data['name']),
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'color' => !empty($data['color']) ? trim((string) $data['color']) : '#dc2626',
            'product_ids' => $productIds,
            'brand_ids' => $brandIds,
            'category_ids' => $categoryIds,
        ];
    }
}
