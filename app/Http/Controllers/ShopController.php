<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ShopController extends Controller
{
    /**
     * Steps of the price slider. The last position means "no maximum".
     */
    private const PRICE_STOPS = [0, 100, 250, 500, 1000, 2000, 5000, 10000, 20000, 40000];

    /**
     * Display a listing of products.
     */
    public function index(Request $request)
    {
        // Every filter is plain text: ignore hand-written lists such as ?q[]=x
        foreach ($request->query() as $key => $value) {
            if (is_array($value)) {
                $request->query->remove($key);
            }
        }

        // Products that can be bought come first, whatever the order
        $query = $this->filtered($request)->orderByRaw('stock > 0 DESC');

        match ($request->get('sort')) {
            // Products without a price ("on request") go last
            'price_asc' => $query->orderByRaw('price <= 0')->orderBy('price'),
            'newest' => $query->orderByDesc('created_at'),
            default => $query->orderByDesc('price'),
        };

        // Same price or date: keep a fixed order, so that no product is repeated or skipped between pages
        $products = $query->orderByDesc('id')
            ->with(['primaryImage', 'images', 'productCategory'])
            ->paginate(12)->withQueryString();

        $categories = Cache::remember('shop_catalog_categories', 3600, function () {
            return Category::withCount('products')->get();
        });

        $search = $this->search($request);
        $brands = $this->brands($request);
        $category = $categories->firstWhere('slug', $request->category);
        $title = match (true) {
            $search !== '' => __('Results for') . ' « ' . $search . ' »',
            $category !== null => $category->short_name,
            $request->boolean('sale') => __('Promotions'),
            count($brands) === 1 => $brands[0],
            default => __('All products'),
        };

        $data = compact('products', 'categories', 'title') + [
            'facets' => $this->facets($request, $categories),
            'priceStops' => self::PRICE_STOPS,
        ];

        return $request->ajax()
            ? view('frontend.shop.partials.product-grid', $data)
            : view('frontend.shop.index', $data);
    }

    /**
     * Active products matching the filters of the request, except the one named in $except.
     */
    private function filtered(Request $request, ?string $except = null)
    {
        $query = Product::where('status', 'active');

        if ($request->filled('category') && $except !== 'category') {
            $query->whereHas('productCategory', fn ($q) => $q->where('slug', $request->category));
        }

        $search = $this->search($request);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('sku', 'like', '%' . $search . '%')
                  ->orWhere('description', 'like', '%' . $search . '%')
                  ->orWhereHas('productCategory', fn ($cat) => $cat->where('name', 'like', '%' . $search . '%'));
            });
        }

        $brands = $this->brands($request);
        if ($brands && $except !== 'brands') {
            $query->whereIn('id', array_merge(...array_values(array_intersect_key(Product::idsByBrand(), array_flip($brands))) ?: [[]]));
        }

        if ($request->boolean('stock') && $except !== 'stock') {
            $query->where('stock', '>', 0);
        }

        if ($request->boolean('sale')) {
            $query->onSale();
        }

        if ($request->filled('min_price')) {
            $query->where('price', '>=', (float) $request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float) $request->max_price)->where('price', '>', 0);
        }

        return $query;
    }

    /**
     * Search words (?q=, or the older ?search= and ?brand=).
     */
    private function search(Request $request): string
    {
        $search = $request->input('q') ?? $request->input('search') ?? $request->input('brand');

        return is_string($search) ? trim($search) : '';
    }

    /**
     * Brands ticked in the filters (?brands=Sony,Canon).
     *
     * @return string[]
     */
    private function brands(Request $request): array
    {
        $brands = $request->input('brands');

        return is_string($brands) ? array_values(array_filter(array_map('trim', explode(',', $brands)))) : [];
    }

    /**
     * Number of products behind each filter option, given the other filters.
     */
    private function facets(Request $request, $categories): array
    {
        $byCategory = $this->filtered($request, 'category')
            ->selectRaw('category_id, COUNT(*) AS total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        $found = $this->filtered($request, 'brands')->pluck('id')->flip();

        return [
            'categories' => $categories->mapWithKeys(fn ($category) => [$category->slug => (int) ($byCategory[$category->id] ?? 0)])->all(),
            'brands' => array_map(fn ($ids) => $found->only($ids)->count(), Product::idsByBrand()),
            'stock' => $this->filtered($request, 'stock')->where('stock', '>', 0)->count(),
        ];
    }

    /**
     * Display the specified product.
     */
    public function show($id)
    {
        // For now using ID, later can switch to slug if added
        $product = Product::with(['images', 'productCategory', 'inventoryMovements'])->findOrFail($id);
        
        // Related products — eager-load images so main_image accessor works in view
        $relatedProducts = Product::with(['images', 'productCategory'])
            ->where('status', 'active')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->orderByRaw('stock > 0 DESC')
            ->take(4)
            ->get();

        return view('frontend.shop.show', compact('product', 'relatedProducts'));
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
        if (mb_strlen($q) < 1) {
            return response()->json([
                'success' => true,
                'query' => '',
                'count' => 0,
                'categories' => [],
                'products' => [],
                'all_url' => route('shop.index', [], false)
            ]);
        }

        $cacheKey = 'live_search_' . md5(mb_strtolower($q));
        $data = Cache::remember($cacheKey, 300, function () use ($q) {
            // 1. Matching Categories Suggestions
            $matchingCategories = Category::where('status', 'active')
                ->where(function($cq) use ($q) {
                    $cq->where('name', 'like', '%' . $q . '%')
                       ->orWhere('slug', 'like', '%' . $q . '%');
                })
                ->withCount(['products' => function($pq) {
                    $pq->where('status', 'active');
                }])
                ->take(3)
                ->get()
                ->map(function($cat) {
                    return [
                        'name' => __($cat->name),
                        'slug' => $cat->slug,
                        'count' => $cat->products_count,
                        'url' => route('shop.index', ['category' => $cat->slug], false),
                    ];
                });

            // 2. Multi-word Product Matching
            $terms = array_values(array_filter(explode(' ', $q), fn($t) => mb_strlen(trim($t)) > 0));

            $query = Product::where('status', 'active')
                ->where(function ($builder) use ($q, $terms) {
                    // Direct full phrase match
                    $builder->where('name', 'like', '%' . $q . '%')
                        ->orWhere('sku', 'like', '%' . $q . '%')
                        ->orWhere('description', 'like', '%' . $q . '%')
                        ->orWhereHas('productCategory', function ($catQuery) use ($q) {
                            $catQuery->where('name', 'like', '%' . $q . '%');
                        });

                    // Or all individual keywords match
                    if (count($terms) > 1) {
                        $builder->orWhere(function($sub) use ($terms) {
                            foreach ($terms as $term) {
                                $sub->where(function($termSub) use ($term) {
                                    $termSub->where('name', 'like', '%' . $term . '%')
                                            ->orWhere('sku', 'like', '%' . $term . '%')
                                            ->orWhereHas('productCategory', function ($cq) use ($term) {
                                                $cq->where('name', 'like', '%' . $term . '%');
                                            });
                                });
                            }
                        });
                    }
                })
                ->with(['productCategory', 'images']);

            $totalCount = $query->count();
            $products = $query->take(6)->get();

            $results = $products->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'category' => __($product->category_name ?? 'Matériel Caméra'),
                    'price' => $product->formatted_price,
                    'is_sale' => $product->isOnSale(),
                    'sale_price' => $product->isOnSale() ? $product->formatted_sale_price : null,
                    'discount' => $product->discount_percentage,
                    'in_stock' => $product->isInStock(),
                    'image' => $product->card_image ?? $product->thumbnail,
                    'url' => route('shop.show', $product->id, false),
                ];
            });

            return [
                'success' => true,
                'query' => $q,
                'count' => $totalCount,
                'categories' => $matchingCategories,
                'products' => $results,
                'all_url' => route('shop.index', ['q' => $q], false)
            ];
        });

        return response()->json($data);
    }
}
