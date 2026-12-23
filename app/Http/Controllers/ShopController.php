<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Models\ProductReview;
use App\Services\ProductSearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ShopController extends Controller
{
    /**
     * Display a listing of products.
     */
    /**
     * Shopping by use: each entry gathers the departments a shopper needs for that kind of work.
     */
    public const USES = [
        'reception' => ['label' => 'Art de Recevoir', 'sub' => 'Cloches, présentoirs & couverts', 'icon' => 'utensils', 'categories' => ['cloches-et-presentoirs', 'art-de-la-table']],
        'decor'     => ['label' => 'Décoration & Salon', 'sub' => 'Sculptures, vases & bougeoirs', 'icon' => 'gem', 'categories' => ['sculptures-et-statuettes', 'vases-et-luminaire']],
    ];

    public function index(Request $request)
    {
        $search = $request->get('q', '');

        // Save the search in the client's history (logged-in clients, first page only)
        if ($request->user() && is_string($search) && trim($search) !== '' && (int) $request->get('page', 1) <= 1) {
            try {
                \App\Models\SearchHistory::record($request->user()->id, $search);
            } catch (\Throwable $e) {
                report($e); // never break the shop page because of history
            }
        }

        $categorySlug = $request->get('category');
        $brandSlug = $request->get('brand');
        $minPrice = $request->filled('min_price') ? (float) $request->min_price : null;
        $maxPrice = $request->filled('max_price') ? (float) $request->max_price : null;
        $sort = $request->get('sort');

        // Build intelligent search query with relevance ranking
        $query = ProductSearchService::buildQuery(
            search: $search,
            categorySlug: $categorySlug,
            brandSlug: $brandSlug,
            minPrice: $minPrice,
            maxPrice: $maxPrice,
            sort: $sort
        );

        $activeUse = array_key_exists((string) $request->get('use'), self::USES) && empty($categorySlug)
            ? (string) $request->get('use')
            : null;
        if ($activeUse) {
            $useSlugs = self::USES[$activeUse]['categories'];
            $query->where(function ($q) use ($useSlugs) {
                $q->whereHas('productCategory', fn ($c) => $c->whereIn('slug', $useSlugs))
                  ->orWhereHas('categories', fn ($c) => $c->whereIn('categories.slug', $useSlugs));
            });
        }

        if ($request->boolean('in_stock')) {
            $query->where('products.stock', '>', 0);
        }

        $products = $query->with(['images', 'productCategory', 'brand', 'activeTags'])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->paginate(32)->withQueryString();

        $categories = Cache::remember('shop_catalog_categories', 3600, function () {
            // every active category from the database, in the admin's order;
            // counts only include products that are on sale
            return Category::where('status', 'active')
                ->withCount(['products' => fn ($q) => $q->where('products.status', 'active')])
                ->orderBy('sort_order')->orderBy('name')
                ->get();
        });

        // Smart brands contextually calculated based on active category & search
        $smartBrands = ProductSearchService::getSmartBrands($categorySlug, $search);
        $activeBrand = !empty($brandSlug) ? Brand::where('slug', $brandSlug)->first() : null;

        // Get matching categories for search chips if searching
        $matchingCategories = $request->filled('q')
            ? ProductSearchService::getMatchingCategories($search, 4)
            : collect();

        $popularSearches = ProductSearchService::getPopularSearches();

        $activeCategory = $categories->where('slug', $categorySlug)->first();
        $activeCategoryTitle = $activeCategory 
            ? $activeCategory->name 
            : ($request->filled('q') ? __('Résultats pour ":q"', ['q' => $request->q]) : ($activeUse ? self::USES[$activeUse]['label'] : __('Toute la collection')));

        // Track Category View and Search Query
        if ($activeCategory && (int) $request->get('page', 1) <= 1) {
            \App\Services\ViewTrackingService::trackCategoryView($activeCategory, $request);
        }
        if (is_string($search) && trim($search) !== '' && (int) $request->get('page', 1) <= 1) {
            \App\Services\ViewTrackingService::trackSearch($search, $products->total(), $request);
        }

        $uses = self::USES;
        $setupBand = \App\Services\CrossSellService::setupBand();

        $viewData = compact(
            'uses',
            'activeUse',
            'setupBand',
            'products',
            'categories',
            'activeCategory',
            'activeCategoryTitle',
            'matchingCategories',
            'popularSearches',
            'smartBrands',
            'activeBrand',
            'brandSlug'
        );

        if ($request->ajax() || $request->wantsJson()) {
            if ($request->header('Accept') === 'application/json' || $request->get('format') === 'json') {
                return response()->json([
                    'html' => view('frontend.shop.partials.product-grid', $viewData)->render(),
                    'total' => $products->total(),
                    'category_title' => $activeCategoryTitle,
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'matching_categories' => $matchingCategories,
                    'brands' => $smartBrands,
                    'active_brand' => $activeBrand ? ['id' => $activeBrand->id, 'name' => $activeBrand->name, 'slug' => $activeBrand->slug] : null,
                ]);
            }

            return view('frontend.shop.partials.product-grid', $viewData)->render();
        }

        return view('frontend.shop.index', $viewData);
    }

    /**
     * Display the specified product.
     */
    public function show(Request $request, $id)
    {
        $product = is_numeric($id)
            ? Product::with(['images', 'productCategory', 'categories', 'inventoryMovements', 'variants', 'brand', 'activeTags'])->findOrFail($id)
            : Product::with(['images', 'productCategory', 'categories', 'inventoryMovements', 'variants', 'brand', 'activeTags'])->where('slug', $id)->firstOrFail();
        
        // Track product view with date and device telemetry
        \App\Services\ViewTrackingService::trackProductView($product, $request);

        // Paginate approved reviews separately - 5 per page
        $reviews = ProductReview::where('product_id', $product->id)
            ->where('status', 'approved')
            ->orderBy('created_at', 'desc')
            ->paginate(5);
        
        // 1. Related products — find items in stock sharing any assigned category (10 products on slider)
        $categoryIds = $product->category_ids;
        $relatedProducts = Product::with(['images', 'activeTags', 'productCategory', 'brand'])
            ->where('status', 'active')
            ->where('stock', '>', 0)
            ->where('id', '!=', $product->id)
            ->where(function($q) use ($categoryIds) {
                if (!empty($categoryIds)) {
                    $q->whereIn('category_id', $categoryIds)
                      ->orWhereHas('categories', function($sub) use ($categoryIds) {
                          $sub->whereIn('categories.id', $categoryIds);
                      });
                }
            })
            ->take(10)
            ->get();

        // If fewer than 10 related in same category, supplement with same brand or latest active in-stock products
        if ($relatedProducts->count() < 10) {
            $excludeIds = $relatedProducts->pluck('id')->push($product->id)->all();
            $fillQuery = Product::with(['images', 'activeTags', 'productCategory', 'brand'])
                ->where('status', 'active')
                ->where('stock', '>', 0)
                ->whereNotIn('id', $excludeIds);

            if ($product->brand_id) {
                $fillQuery->orderByRaw("CASE WHEN brand_id = {$product->brand_id} THEN 0 ELSE 1 END");
            }

            $moreRelated = $fillQuery->latest()->take(10 - $relatedProducts->count())->get();
            $relatedProducts = $relatedProducts->concat($moreRelated);
        }

        // 2. Random products / Suggestions pour vous (10 in-stock products on slider)
        $excludeIdsForRandom = $relatedProducts->pluck('id')->push($product->id)->all();
        $randomProducts = Product::with(['images', 'activeTags', 'productCategory', 'brand'])
            ->where('status', 'active')
            ->where('stock', '>', 0)
            ->whereNotIn('id', $excludeIdsForRandom)
            ->inRandomOrder()
            ->take(10)
            ->get();

        if ($randomProducts->count() < 10) {
            $fallbackRandom = Product::with(['images', 'activeTags', 'productCategory', 'brand'])
                ->where('status', 'active')
                ->where('stock', '>', 0)
                ->where('id', '!=', $product->id)
                ->inRandomOrder()
                ->take(10)
                ->get();
            $randomProducts = $fallbackRandom;
        }

        return view('frontend.shop.show', compact('product', 'relatedProducts', 'randomProducts', 'reviews'));
    }

    /**
     * Return product data as JSON for Quick View.
     */
    public function json($id)
    {
        $product = Product::with('productCategory', 'primaryImage')->findOrFail($id);
        
        return response()->json([
            'id' => $product->id,
            'name' => $product->name,
            'description' => \Str::limit($product->description, 150),
            'formatted_price' => $product->formatted_price,
            'sale_price' => $product->sale_price,
            'formatted_sale_price' => $product->formatted_sale_price,
            'is_on_sale' => $product->isOnSale(),
            'discount_percentage' => $product->discount_percentage,
            'category_name' => $product->category_name,
            'main_image_url' => $product->thumbnail,
            'url' => route('shop.show', $product->id)
        ]);
    }

    /**
     * Return dynamic search results as JSON for navbar live search.
     */
    public function liveSearch(Request $request)
    {
        $q = trim($request->get('q', ''));
        $data = ProductSearchService::liveSearch($q, 8);
        if (mb_strlen($q) >= 2) {
            \App\Services\ViewTrackingService::trackSearch($q, (int)($data['count'] ?? count($data['products'] ?? [])), $request);
        }
        return response()->json($data);
    }
}
