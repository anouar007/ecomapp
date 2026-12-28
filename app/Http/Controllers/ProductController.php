<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductImage;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    /**
     * Display a listing of products.
     */
    public function index(Request $request)
    {
        $query = Product::with(['images', 'productCategory', 'categories', 'variants', 'tags'])
            ->orderByRaw('CASE WHEN products.sort_order > 0 THEN 0 ELSE 1 END ASC')
            ->orderBy('products.sort_order', 'asc')
            ->latest();

        // Search by product name, SKU code (including variant SKUs), ID or brand
        if ($request->filled('search')) {
            $matchedIds = \App\Services\ProductSearchService::getSearchProductIds(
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
        }

        // Category Filter (supports parent category with subcategories & multiple categories)
        if ($request->filled('category')) {
            $catId = $request->category;
            $cat = \App\Models\Category::with('children')->find($catId);
            $targetCategoryIds = ($cat && $cat->children->isNotEmpty())
                ? $cat->children->pluck('id')->push($cat->id)->all()
                : [$catId];

            $query->where(function($q) use ($targetCategoryIds) {
                $q->whereIn('products.category_id', $targetCategoryIds)
                  ->orWhereHas('categories', function($sub) use ($targetCategoryIds) {
                      $sub->whereIn('categories.id', $targetCategoryIds);
                  });
            });
        }

        // Image Quality Filter
        if ($request->filled('quality')) {
            $q = $request->quality;
            if ($q === 'needs_upgrade') {
                $query->where(function($sub) {
                    $sub->whereIn('image_quality', ['sd', 'low', 'placeholder', 'missing', 'unknown'])
                        ->orWhereNull('image_quality');
                });
            } elseif ($q === '4k') {
                $query->where('image_quality', '4k');
            } elseif ($q === 'fhd') {
                $query->where('image_quality', 'fhd');
            } elseif ($q === 'sd') {
                $query->where('image_quality', 'sd');
            } elseif ($q === 'missing') {
                $query->where(function($sub) {
                    $sub->whereIn('image_quality', ['placeholder', 'missing'])
                        ->orWhereNull('image');
                });
            }
        }

        // Stock Filter (aligned with each product's min_stock / low_stock_threshold)
        $thresholdExpr = 'COALESCE(min_stock, low_stock_threshold, 5)';
        if ($request->filled('stock_status')) {
            if ($request->stock_status === 'in_stock') {
                $query->whereRaw("stock > {$thresholdExpr}");
            } elseif ($request->stock_status === 'low_stock') {
                $query->where('stock', '>', 0)->whereRaw("stock <= {$thresholdExpr}");
            } elseif ($request->stock_status === 'out_of_stock') {
                $query->where('stock', '<=', 0);
            } elseif ($request->stock_status === 'coming_soon') {
                $query->whereIn('availability_status', ['coming_soon', 'preorder', 'custom']);
            } elseif ($request->stock_status === 'alert') {
                $query->whereRaw("stock <= {$thresholdExpr}");
            }
        }

        // Product Status Filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Parse strict Y-m-d date filter helper
        $parseDateFilter = static function (?string $raw): ?string {
            $raw = trim((string) $raw);
            if ($raw === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
                return null;
            }
            try {
                $dt = \Carbon\Carbon::createFromFormat('Y-m-d', $raw);
                return ($dt && $dt->format('Y-m-d') === $raw) ? $raw : null;
            } catch (\Throwable $e) {
                return null;
            }
        };

        // Created Date Range Filter
        $createdFrom = $parseDateFilter($request->input('created_from'));
        $createdTo = $parseDateFilter($request->input('created_to'));
        if ($createdFrom && $createdTo && $createdFrom > $createdTo) {
            [$createdFrom, $createdTo] = [$createdTo, $createdFrom];
        }
        if ($createdFrom) {
            $query->whereDate('products.created_at', '>=', $createdFrom);
        }
        if ($createdTo) {
            $query->whereDate('products.created_at', '<=', $createdTo);
        }

        // Updated Date Range Filter
        $updatedFrom = $parseDateFilter($request->input('updated_from'));
        $updatedTo = $parseDateFilter($request->input('updated_to'));
        if ($updatedFrom && $updatedTo && $updatedFrom > $updatedTo) {
            [$updatedFrom, $updatedTo] = [$updatedTo, $updatedFrom];
        }
        if ($updatedFrom) {
            $query->whereDate('products.updated_at', '>=', $updatedFrom);
        }
        if ($updatedTo) {
            $query->whereDate('products.updated_at', '<=', $updatedTo);
        }

        // Optional Date Sorting
        $sortBy = (string) $request->input('sort_by', '');
        if ($sortBy === 'created_desc') {
            $query->reorder()->orderBy('products.created_at', 'desc')->orderBy('products.id', 'desc');
        } elseif ($sortBy === 'created_asc') {
            $query->reorder()->orderBy('products.created_at', 'asc')->orderBy('products.id', 'asc');
        } elseif ($sortBy === 'updated_desc') {
            $query->reorder()->orderBy('products.updated_at', 'desc')->orderBy('products.id', 'desc');
        } elseif ($sortBy === 'updated_asc') {
            $query->reorder()->orderBy('products.updated_at', 'asc')->orderBy('products.id', 'asc');
        }

        $products = $query->paginate(20)->withQueryString();
        
        $categories = \App\Models\Category::where('status', 'active')->orderBy('name')->get();

        $stats = [
            'total' => Product::count(),
            'in_stock' => Product::whereRaw("stock > {$thresholdExpr}")->count(),
            'low_stock' => Product::where('stock', '>', 0)->whereRaw("stock <= {$thresholdExpr}")->count(),
            'out_of_stock' => Product::where('stock', '<=', 0)->count(),
            'active' => Product::where('status', 'active')->count(),
            'inactive' => Product::where('status', 'inactive')->count(),
            'four_k' => Product::where('image_quality', '4k')->count(),
            'fhd' => Product::where('image_quality', 'fhd')->count(),
            'needs_upgrade' => Product::whereIn('image_quality', ['sd', 'low', 'placeholder', 'missing', 'unknown'])->orWhereNull('image_quality')->count(),
        ];
        $qualityStats = $stats;

        return view('products.index', compact('products', 'categories', 'qualityStats', 'stats'));
    }

    /**
     * Display the specified product.
     */
    public function show(Product $product)
    {
        return redirect()->route('products.edit', $product);
    }

    /**
     * Show the form for creating a new product.
     */
    public function create()
    {
        $categories = \App\Models\Category::where('status', 'active')
            ->orderBy('name')
            ->get();
        $brands = Brand::where('status', 'active')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $productTags = \App\Models\ProductTag::where('status', 'active')
            ->where('is_discount_tag', false)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        
        return view('products.create', compact('categories', 'brands', 'productTags'));
    }

    /**
     * Store a newly created product.
     */
    public function store(Request $request)
    {
        if ($request->has('category_id') && empty($request->category_id)) {
            $request->merge(['category_id' => null]);
        }
        if ($request->has('brand_id') && empty($request->brand_id)) {
            $request->merge(['brand_id' => null]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:255', 'unique:products,sku'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'old_price' => ['nullable', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'images.*' => ['nullable', 'image', 'max:2048'],
            'status' => ['required', 'in:active,inactive'],
            'force_in_stock' => ['nullable', 'boolean'],
            'availability_status' => ['nullable', 'string', 'in:standard,coming_soon,preorder,custom'],
            'custom_stock_tag' => ['nullable', 'string', 'max:100'],
            'custom_stock_button_text' => ['nullable', 'string', 'max:100'],
            'custom_tag_color' => ['nullable', 'string', 'max:30'],
            'custom_tag_bg' => ['nullable', 'string', 'max:50'],
            'custom_tag_border' => ['nullable', 'string', 'max:50'],
            'custom_btn_color' => ['nullable', 'string', 'max:30'],
            'custom_btn_bg' => ['nullable', 'string', 'max:120'],
            'custom_btn_border' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'image_padding' => ['nullable', 'string', 'max:50'],
        ], $this->productValidationMessages(), $this->productValidationAttributes());

        $validated['sort_order'] = isset($validated['sort_order']) && $validated['sort_order'] !== '' ? (int) $validated['sort_order'] : 0;
        $validated['force_in_stock'] = $request->has('force_in_stock')
            ? $request->boolean('force_in_stock')
            : true;
        $validated['availability_status'] = $request->input('availability_status', 'standard') ?: 'standard';
        $validated['custom_stock_tag'] = trim((string) $request->input('custom_stock_tag', '')) ?: null;
        $validated['custom_stock_button_text'] = trim((string) $request->input('custom_stock_button_text', '')) ?: null;
        $validated['custom_tag_color'] = trim((string) $request->input('custom_tag_color', '')) ?: null;
        $validated['custom_tag_bg'] = trim((string) $request->input('custom_tag_bg', '')) ?: null;
        $validated['custom_tag_border'] = trim((string) $request->input('custom_tag_border', '')) ?: null;
        $validated['custom_btn_color'] = trim((string) $request->input('custom_btn_color', '')) ?: null;
        $validated['custom_btn_bg'] = trim((string) $request->input('custom_btn_bg', '')) ?: null;
        $validated['custom_btn_border'] = trim((string) $request->input('custom_btn_border', '')) ?: null;

        if ($request->has('image_padding')) {
            $rawPadding = trim((string) $request->input('image_padding'));
            $validated['image_padding'] = ($rawPadding === '' || $rawPadding === '0' || $rawPadding === '0%' || $rawPadding === '0px') ? null : $rawPadding;
        }

        $categoryIds = [];
        if ($request->has('category_ids') && is_array($request->category_ids)) {
            $categoryIds = array_values(array_unique(array_filter(array_map('intval', $request->category_ids))));
        }
        $primaryCategoryId = $request->filled('category_id') ? (int) $request->category_id : ($categoryIds[0] ?? null);
        if ($primaryCategoryId && !in_array($primaryCategoryId, $categoryIds)) {
            $categoryIds[] = $primaryCategoryId;
        }
        $validated['category_id'] = $primaryCategoryId;
        unset($validated['category_ids']);

        $newPrice = floatval($validated['price']);
        $hasOldPrice = $request->filled('old_price') && is_numeric($request->old_price) && floatval($request->old_price) > 0;

        if ($hasOldPrice) {
            $oldPrice = floatval($request->old_price);
            if ($oldPrice > $newPrice) {
                $validated['price'] = $oldPrice;
                $validated['sale_price'] = $newPrice;
            } else {
                return back()->withErrors(['old_price' => "L'ancien prix doit être supérieur au nouveau prix de vente."])->withInput();
            }
        } elseif ($request->has('sale_price')) {
            $validated['sale_price'] = $request->sale_price ? floatval($request->sale_price) : null;
        } else {
            $validated['price'] = $newPrice;
            $validated['sale_price'] = null;
        }
        unset($validated['old_price']);

        if (empty($validated['slug'])) {
            $baseSlug = \Illuminate\Support\Str::slug($validated['name']);
            $slug = $baseSlug ?: 'product';
            $counter = 1;
            while (Product::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }
            $validated['slug'] = $slug;
        }

        DB::beginTransaction();
        try {
            // Process variations if submitted
            $rawVariants = $request->input('variants', []);
            $validVariants = [];
            if ($request->boolean('has_variants') && is_array($rawVariants)) {
                foreach ($rawVariants as $v) {
                    if (!empty($v['name']) && isset($v['price']) && is_numeric($v['price'])) {
                        $validVariants[] = $v;
                    }
                }
            }

            if (!empty($validVariants)) {
                $validated['stock'] = (int) array_sum(array_column($validVariants, 'stock'));
                $validated['price'] = floatval($validVariants[0]['price']);
            }

            $product = Product::create($validated);
            $product->categories()->sync($categoryIds);
            if ($request->has('tag_ids') && is_array($request->tag_ids)) {
                $product->tags()->sync(array_values(array_unique(array_filter(array_map('intval', $request->tag_ids)))));
            }

            // Create product variants
            if (!empty($validVariants)) {
                foreach ($validVariants as $idx => $vData) {
                    $product->variants()->create([
                        'name' => trim($vData['name']),
                        'sku' => !empty($vData['sku']) ? trim($vData['sku']) : ($product->sku ? "{$product->sku}-" . ($idx + 1) : null),
                        'price' => floatval($vData['price']),
                        'cost_price' => !empty($vData['cost_price']) && is_numeric($vData['cost_price']) ? floatval($vData['cost_price']) : null,
                        'stock' => intval($vData['stock'] ?? 0),
                        'min_stock' => intval($vData['min_stock'] ?? 5),
                        'status' => $vData['status'] ?? 'active',
                        'sort_order' => $idx,
                    ]);
                }
            }

            // Seed default active store stock when created via catalog with initial stock
            if ((int) ($product->stock ?? 0) > 0 && ($defaultStoreId = Product::defaultStoreId())) {
                \App\Models\ProductStock::create([
                    'product_id' => $product->id,
                    'store_id' => $defaultStoreId,
                    'quantity' => (int) $product->stock,
                    'min_quantity' => max(1, (int) ($product->min_stock ?? 2)),
                ]);

                foreach ($product->variants as $var) {
                    $vStock = (int) ($var->stock ?? 0);
                    if ($vStock > 0) {
                        \App\Models\ProductVariantStock::create([
                            'product_variant_id' => $var->id,
                            'store_id' => $defaultStoreId,
                            'quantity' => $vStock,
                        ]);
                    }
                }

                \App\Models\InventoryMovement::create([
                    'product_id' => $product->id,
                    'type' => 'in',
                    'quantity' => (int) $product->stock,
                    'stock_before' => 0,
                    'stock_after' => (int) $product->stock,
                    'to_location_id' => $defaultStoreId,
                    'reason' => 'Stock initial lors de la création produit',
                    'created_by' => \Illuminate\Support\Facades\Auth::id() ?? \App\Models\User::value('id'),
                ]);
            }

            // Handle multiple image uploads
            if ($request->hasFile('images')) {
                $primaryIndex = (int) $request->input('primary_image_index', 0);
                foreach ($request->file('images') as $index => $image) {
                    $path = $image->store('products', 'public');
                    $isPrimary = ($index === $primaryIndex) || ($index === 0 && !$request->has('primary_image_index'));
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $path,
                        'sort_order' => $index,
                        'is_primary' => $isPrimary,
                    ]);
                    if ($isPrimary) {
                        $product->image = $path;
                        $product->save();
                    }
                }
            } else {
                // Automatically search & download official product image from brand website
                try {
                    app(\App\Services\OfficialProductImageService::class)->fetchForProduct($product);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("Could not auto-fetch official image for product #{$product->id}: " . $e->getMessage());
                }
            }

            DB::commit();
            \App\Http\Middleware\FastGuestPageCache::flush();

            return redirect()->route('products.index')
                ->with('success', 'Product created successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', $this->formatProductExceptionMessage($e, true))->withInput();
        }
    }

    /**
     * Show the form for editing the specified product.
     */
    public function edit(Request $request, Product $product)
    {
        // Ensure legacy single image is represented as a ProductImage record if relation is empty
        if ($product->images->isEmpty() && !empty($product->image)) {
            $product->images()->create([
                'image_path' => $product->image,
                'sort_order' => 0,
                'is_primary' => true,
            ]);
            $product->load('images');
        }

        $product->load('images', 'productCategory', 'categories', 'variants', 'brand', 'tags');
        $categories = \App\Models\Category::where('status', 'active')
            ->orderBy('name')
            ->get();
        $brands = Brand::where('status', 'active')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $productTags = \App\Models\ProductTag::where('status', 'active')
            ->where('is_discount_tag', false)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        
        $returnUrl = $request->input('return_url');
        if (!$returnUrl && url()->previous() && url()->previous() !== url()->current() && !str_contains(url()->previous(), '/login')) {
            $returnUrl = url()->previous();
        }

        return view('products.edit', compact('product', 'categories', 'brands', 'productTags', 'returnUrl'));
    }

    /**
     * Update the specified product.
     */
    public function update(Request $request, Product $product)
    {
        if ($request->has('category_id') && empty($request->category_id)) {
            $request->merge(['category_id' => null]);
        }
        if ($request->has('brand_id') && empty($request->brand_id)) {
            $request->merge(['brand_id' => null]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:255', 'unique:products,sku,' . $product->id],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'old_price' => ['nullable', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'images.*' => ['nullable', 'image', 'max:2048'],
            'status' => ['required', 'in:active,inactive'],
            'force_in_stock' => ['nullable', 'boolean'],
            'availability_status' => ['nullable', 'string', 'in:standard,coming_soon,preorder,custom'],
            'custom_stock_tag' => ['nullable', 'string', 'max:100'],
            'custom_stock_button_text' => ['nullable', 'string', 'max:100'],
            'custom_tag_color' => ['nullable', 'string', 'max:30'],
            'custom_tag_bg' => ['nullable', 'string', 'max:50'],
            'custom_tag_border' => ['nullable', 'string', 'max:50'],
            'custom_btn_color' => ['nullable', 'string', 'max:30'],
            'custom_btn_bg' => ['nullable', 'string', 'max:120'],
            'custom_btn_border' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'image_padding' => ['nullable', 'string', 'max:50'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['exists:product_images,id'],
        ], $this->productValidationMessages(), $this->productValidationAttributes());

        if (array_key_exists('sort_order', $validated)) {
            $validated['sort_order'] = isset($validated['sort_order']) && $validated['sort_order'] !== '' ? (int) $validated['sort_order'] : 0;
        }
        $validated['force_in_stock'] = $request->has('force_in_stock')
            ? $request->boolean('force_in_stock')
            : (bool) ($product->force_in_stock ?? true);
        $validated['availability_status'] = $request->input('availability_status', 'standard') ?: 'standard';
        $validated['custom_stock_tag'] = trim((string) $request->input('custom_stock_tag', '')) ?: null;
        $validated['custom_stock_button_text'] = trim((string) $request->input('custom_stock_button_text', '')) ?: null;
        $validated['custom_tag_color'] = trim((string) $request->input('custom_tag_color', '')) ?: null;
        $validated['custom_tag_bg'] = trim((string) $request->input('custom_tag_bg', '')) ?: null;
        $validated['custom_tag_border'] = trim((string) $request->input('custom_tag_border', '')) ?: null;
        $validated['custom_btn_color'] = trim((string) $request->input('custom_btn_color', '')) ?: null;
        $validated['custom_btn_bg'] = trim((string) $request->input('custom_btn_bg', '')) ?: null;
        $validated['custom_btn_border'] = trim((string) $request->input('custom_btn_border', '')) ?: null;

        if ($request->has('image_padding')) {
            $rawPadding = trim((string) $request->input('image_padding'));
            $validated['image_padding'] = ($rawPadding === '' || $rawPadding === '0' || $rawPadding === '0%' || $rawPadding === '0px') ? null : $rawPadding;
        }

        $categoryIds = [];
        if ($request->has('category_ids') && is_array($request->category_ids)) {
            $categoryIds = array_values(array_unique(array_filter(array_map('intval', $request->category_ids))));
        }
        $primaryCategoryId = $request->filled('category_id') ? (int) $request->category_id : ($categoryIds[0] ?? null);
        if ($primaryCategoryId && !in_array($primaryCategoryId, $categoryIds)) {
            $categoryIds[] = $primaryCategoryId;
        }
        $validated['category_id'] = $primaryCategoryId;
        unset($validated['category_ids']);

        $newPrice = floatval($validated['price']);
        $hasOldPrice = $request->filled('old_price') && is_numeric($request->old_price) && floatval($request->old_price) > 0;

        if ($hasOldPrice) {
            $oldPrice = floatval($request->old_price);
            if ($oldPrice > $newPrice) {
                $validated['price'] = $oldPrice;
                $validated['sale_price'] = $newPrice;
            } else {
                return back()->withErrors(['old_price' => "L'ancien prix doit être supérieur au nouveau prix de vente."])->withInput();
            }
        } elseif ($request->has('sale_price')) {
            $validated['sale_price'] = $request->sale_price ? floatval($request->sale_price) : null;
        } else {
            $validated['price'] = $newPrice;
            $validated['sale_price'] = null;
        }
        unset($validated['old_price']);

        if (empty($product->slug)) {
            $baseSlug = \Illuminate\Support\Str::slug($validated['name']);
            $slug = $baseSlug ?: 'product';
            $counter = 1;
            while (Product::where('slug', $slug)->where('id', '!=', $product->id)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }
            $validated['slug'] = $slug;
        }

        DB::beginTransaction();
        try {
            // Process variations if submitted
            $rawVariants = $request->input('variants', []);
            $validVariants = [];
            if ($request->boolean('has_variants') && is_array($rawVariants)) {
                foreach ($rawVariants as $v) {
                    if (!empty($v['name']) && isset($v['price']) && is_numeric($v['price'])) {
                        $validVariants[] = $v;
                    }
                }
            }

            $oldStock = (int) ($product->stock ?? 0);

            if (!empty($validVariants)) {
                $validated['stock'] = (int) array_sum(array_column($validVariants, 'stock'));
            }

            $product->update($validated);
            $product->categories()->sync($categoryIds);
            $tagIds = ($request->has('tag_ids') && is_array($request->tag_ids))
                ? array_values(array_unique(array_filter(array_map('intval', $request->tag_ids))))
                : [];
            $product->tags()->sync($tagIds);

            // Synchronize product variants
            if (!empty($validVariants)) {
                $submittedIds = array_filter(array_column($validVariants, 'id'));
                if (!empty($submittedIds)) {
                    ProductVariant::where('product_id', $product->id)->whereNotIn('id', $submittedIds)->delete();
                } else {
                    ProductVariant::where('product_id', $product->id)->delete();
                }

                $keptIds = [];
                foreach ($validVariants as $idx => $vData) {
                    $vPayload = [
                        'name' => trim($vData['name']),
                        'sku' => !empty($vData['sku']) ? trim($vData['sku']) : ($product->sku ? "{$product->sku}-" . ($idx + 1) : null),
                        'price' => floatval($vData['price']),
                        'cost_price' => !empty($vData['cost_price']) && is_numeric($vData['cost_price']) ? floatval($vData['cost_price']) : null,
                        'stock' => intval($vData['stock'] ?? 0),
                        'min_stock' => intval($vData['min_stock'] ?? 5),
                        'status' => $vData['status'] ?? 'active',
                        'sort_order' => $idx,
                    ];

                    if (!empty($vData['id']) && ($existing = ProductVariant::where('product_id', $product->id)->find($vData['id']))) {
                        $existing->update($vPayload);
                        $keptIds[] = $existing->id;
                    } else {
                        $newV = $product->variants()->create($vPayload);
                        $keptIds[] = $newV->id;
                        $initVarStock = intval($vData['stock'] ?? 0);
                        if ($initVarStock > 0 && ($defaultStoreId = Product::defaultStoreId())) {
                            \App\Models\ProductVariantStock::create([
                                'product_variant_id' => $newV->id,
                                'store_id' => $defaultStoreId,
                                'quantity' => $initVarStock,
                            ]);
                        }
                    }
                }

                // Recalculate parent product total stock and keep stock_quantity synced
                $totalStock = (int) ProductVariant::where('product_id', $product->id)->sum('stock');
                $product->syncStockFields($totalStock);
            } elseif (!$request->boolean('has_variants')) {
                // If user toggled off variations, remove existing variants
                $product->variants()->delete();
            }

            // Reconcile store allocations (product_stocks) with edited product stock & record movement
            $targetStock = (int) ($product->stock ?? 0);
            if ($targetStock !== $oldStock) {
                $product->syncStockFields($targetStock);
                $defaultStoreId = Product::defaultStoreId();
                $storeRows = \App\Models\ProductStock::where('product_id', $product->id)->lockForUpdate()->get();

                if ($storeRows->isNotEmpty()) {
                    $storeSum = (int) $storeRows->sum('quantity');
                    $delta = $targetStock - $storeSum;

                    if ($delta > 0 && $defaultStoreId) {
                        $defRow = $storeRows->firstWhere('store_id', $defaultStoreId) ?? $storeRows->first();
                        $defRow->update(['quantity' => (int) $defRow->quantity + $delta]);
                    } elseif ($delta < 0) {
                        $toDeduct = abs($delta);
                        $orderedRows = $storeRows->sortBy(fn ($r) => ($defaultStoreId && (int) $r->store_id === $defaultStoreId) ? 0 : 1);
                        foreach ($orderedRows as $sr) {
                            if ($toDeduct <= 0) {
                                break;
                            }
                            $take = min($toDeduct, max(0, (int) $sr->quantity));
                            if ($take > 0) {
                                $sr->update(['quantity' => (int) $sr->quantity - $take]);
                                $toDeduct -= $take;
                            }
                        }
                    }
                } elseif ($targetStock > 0 && $defaultStoreId) {
                    \App\Models\ProductStock::create([
                        'product_id' => $product->id,
                        'store_id' => $defaultStoreId,
                        'quantity' => $targetStock,
                        'min_quantity' => max(1, (int) ($product->min_stock ?? 2)),
                    ]);
                }

                \App\Models\InventoryMovement::create([
                    'product_id' => $product->id,
                    'type' => 'adjustment',
                    'quantity' => abs($targetStock - $oldStock),
                    'stock_before' => $oldStock,
                    'stock_after' => $targetStock,
                    'reason' => 'Mise à jour fiche produit',
                    'created_by' => \Illuminate\Support\Facades\Auth::id() ?? \App\Models\User::value('id'),
                ]);
            }

            // Handle image removal
            if ($request->has('remove_images')) {
                $imagesToRemove = ProductImage::whereIn('id', $request->remove_images)->get();
                foreach ($imagesToRemove as $img) {
                    Storage::disk('public')->delete($img->image_path);
                    $img->delete();
                }
            }

            // Handle primary image selection
            if ($request->filled('primary_image_id')) {
                $primaryId = (int) $request->primary_image_id;
                $targetPrimary = ProductImage::where('product_id', $product->id)->where('id', $primaryId)->first();
                if ($targetPrimary) {
                    ProductImage::where('product_id', $product->id)->update(['is_primary' => false]);
                    $targetPrimary->update(['is_primary' => true]);
                    $product->image = $targetPrimary->image_path;
                    $product->save();
                }
            }

            // Handle image reordering
            if ($request->has('image_order') && is_array($request->image_order)) {
                foreach ($request->image_order as $idx => $imgId) {
                    ProductImage::where('product_id', $product->id)
                        ->where('id', (int) $imgId)
                        ->update(['sort_order' => (int) $idx]);
                }
            }

            // Handle individual image paddings
            if ($request->has('image_paddings') && is_array($request->image_paddings)) {
                foreach ($request->image_paddings as $imgId => $padVal) {
                    $raw = trim((string) $padVal);
                    $clean = ($raw === '' || $raw === '0' || $raw === '0%' || $raw === '0px') ? null : $raw;
                    ProductImage::where('product_id', $product->id)
                        ->where('id', (int) $imgId)
                        ->update(['image_padding' => $clean]);
                }
            }

            // Handle new image uploads
            if ($request->hasFile('images')) {
                $currentMaxOrder = $product->images()->max('sort_order') ?? -1;
                foreach ($request->file('images') as $index => $image) {
                    $path = $image->store('products', 'public');
                    $isFirstEver = $product->images()->count() === 0 && $index === 0;
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $path,
                        'sort_order' => $currentMaxOrder + $index + 1,
                        'is_primary' => $isFirstEver,
                    ]);
                    if ($isFirstEver) {
                        $product->image = $path;
                        $product->save();
                    }
                }
            }

            // Ensure at least one image is primary if images exist
            if ($product->images()->count() > 0 && !$product->images()->where('is_primary', true)->exists()) {
                $firstRemaining = $product->images()->orderBy('sort_order')->first();
                if ($firstRemaining) {
                    $firstRemaining->update(['is_primary' => true]);
                    $product->image = $firstRemaining->image_path;
                    $product->save();
                }
            }

            DB::commit();
            \App\Http\Middleware\FastGuestPageCache::flush();

            $returnUrl = $request->input('return_url');
            if ($returnUrl) {
                $cleanUrl = strtok($returnUrl, '#');
                $redirectUrl = $cleanUrl . '#product-row-' . $product->id;
            } else {
                $redirectUrl = route('products.index') . '#product-row-' . $product->id;
            }
            
            return redirect()->to($redirectUrl)
                ->with('success', 'Produit mis à jour avec succès.')
                ->with('updated_product_id', $product->id);
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', $this->formatProductExceptionMessage($e, false))->withInput();
        }
    }

    private function productValidationMessages(): array
    {
        return [
            'name.required' => 'Le nom du produit est obligatoire.',
            'name.max' => 'Le nom du produit ne doit pas dépasser 255 caractères.',
            'sku.required' => 'Le SKU (référence) est obligatoire.',
            'sku.unique' => 'Ce SKU est déjà utilisé par un autre produit. Veuillez saisir une référence unique.',
            'price.required' => 'Le prix de vente est obligatoire.',
            'price.numeric' => 'Le prix de vente doit être un nombre valide.',
            'price.min' => 'Le prix de vente ne peut pas être négatif.',
            'old_price.numeric' => "L'ancien prix doit être un nombre valide.",
            'old_price.min' => "L'ancien prix ne peut pas être négatif.",
            'cost_price.numeric' => "Le prix d'achat doit être un nombre valide.",
            'cost_price.min' => "Le prix d'achat ne peut pas être négatif.",
            'stock.required' => 'La quantité en stock est obligatoire.',
            'stock.integer' => 'La quantité en stock doit être un nombre entier.',
            'stock.min' => 'La quantité en stock ne peut pas être négative.',
            'min_stock.required' => 'Le seuil de stock minimum est obligatoire.',
            'min_stock.integer' => 'Le seuil de stock minimum doit être un nombre entier.',
            'min_stock.min' => 'Le seuil de stock minimum ne peut pas être négatif.',
            'category_id.exists' => 'La catégorie sélectionnée est invalide.',
            'category_ids.*.exists' => 'Une des catégories sélectionnées est invalide.',
            'brand_id.exists' => 'La marque sélectionnée est invalide.',
            'images.*.image' => 'Chaque fichier envoyé doit être une image valide (JPG, PNG, WEBP, GIF).',
            'images.*.max' => 'Chaque image ne doit pas dépasser 2 Mo.',
            'status.required' => 'Le statut du produit (Actif / Inactif) est obligatoire.',
            'status.in' => 'Le statut sélectionné est invalide.',
        ];
    }

    private function productValidationAttributes(): array
    {
        return [
            'name' => 'nom du produit',
            'sku' => 'SKU',
            'price' => 'prix de vente',
            'old_price' => 'ancien prix',
            'cost_price' => "prix d'achat",
            'stock' => 'stock',
            'min_stock' => 'stock minimum',
            'category_id' => 'catégorie',
            'brand_id' => 'marque',
            'images.*' => 'image',
            'status' => 'statut',
        ];
    }

    private function formatProductExceptionMessage(\Throwable $e, bool $isCreate): string
    {
        $raw = $e->getMessage();
        if (str_contains($raw, 'product_variants_sku_unique')) {
            return "Le SKU d'une des variantes est déjà utilisé par un autre produit ou une autre variante. Veuillez modifier le SKU en doublon.";
        }
        if (str_contains($raw, 'products_sku_unique')) {
            return "Ce SKU est déjà utilisé par un autre produit. Veuillez saisir une référence unique.";
        }
        if (str_contains($raw, 'products_slug_unique')) {
            return "Un produit avec un nom ou lien URL similaire existe déjà. Veuillez modifier légèrement le nom du produit.";
        }
        if (str_contains($raw, 'Data too long')) {
            return "Une des valeurs saisies dépasse la longueur maximale autorisée.";
        }
        $prefix = $isCreate
            ? "Impossible de créer le produit : "
            : "Impossible de mettre à jour le produit : ";

        return $prefix . $raw;
    }

    /**
     * Remove the specified product.
     */
    public function destroy(Request $request, Product $product)
    {
        DB::beginTransaction();
        try {
            // Delete all product images
            foreach ($product->images as $image) {
                Storage::disk('public')->delete($image->image_path);
                $image->delete();
            }

            // Delete old single image if exists
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $productId = $product->id;
            $productName = $product->name;
            $product->delete();

            \Illuminate\Support\Facades\Cache::forget('frontend_home_data');
            \Illuminate\Support\Facades\Cache::forget('shop_catalog_categories');

            DB::commit();

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Produit "' . $productName . '" supprimé avec succès.',
                    'product_id' => $productId,
                ]);
            }
            
            return redirect()->route('products.index')
                ->with('success', 'Product deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la suppression du produit: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Failed to delete product: ' . $e->getMessage());
        }
    }

    /**
     * Import products from Excel file.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'], // 10MB max
        ]);

        try {
            $import = new \App\Imports\ProductsImport();
            $import->import($request->file('file'));

            $errors = $import->errors();
            $importedCount = $import->getImportedCount();

            if ($errors->isNotEmpty()) {
                $errorMessages = $errors->take(5)->map(function ($failure) {
                    return "Row {$failure->row()}: " . implode(', ', $failure->errors());
                })->implode('; ');

                return redirect()->route('products.index')
                    ->with('warning', "Imported {$importedCount} products with some errors: {$errorMessages}");
            }

            return redirect()->route('products.index')
                ->with('success', "Successfully imported {$importedCount} products.");

        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            $failures = $e->failures();
            $errorMessages = collect($failures)->take(5)->map(function ($failure) {
                return "Row {$failure->row()}: " . implode(', ', $failure->errors());
            })->implode('; ');

            return redirect()->route('products.index')
                ->with('error', "Import failed: {$errorMessages}");

        } catch (\Exception $e) {
            return redirect()->route('products.index')
                ->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    /**
     * Download sample Excel template for product import.
     */
    public function downloadTemplate()
    {
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\ProductTemplateExport(),
            'products_import_template.xlsx'
        );
    }

    /**
     * Handle bulk actions on multiple products.
     */
    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|string|in:delete,duplicate,increase_stock,decrease_stock,activate,deactivate,set_image_padding',
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'exists:products,id',
            'stock_amount' => 'nullable|integer|min:1',
            'image_padding' => 'nullable|string|max:50',
        ]);

        $productIds = $request->product_ids;
        $action = $request->action;
        $count = count($productIds);

        try {
            switch ($action) {
                case 'delete':
                    $prods = Product::whereIn('id', $productIds)->with('images')->get();
                    foreach ($prods as $p) {
                        foreach ($p->images as $img) {
                            Storage::disk('public')->delete($img->image_path);
                            $img->delete();
                        }
                        if ($p->image) {
                            Storage::disk('public')->delete($p->image);
                        }
                        $p->delete();
                    }
                    \Illuminate\Support\Facades\Cache::forget('frontend_home_data');
                    \Illuminate\Support\Facades\Cache::forget('shop_catalog_categories');
                    return response()->json([
                        'success' => true,
                        'message' => "{$count} produit(s) supprimé(s) avec succès.",
                        'deleted_ids' => $productIds
                    ]);

                case 'duplicate':
                    $duplicated = 0;
                    foreach (Product::whereIn('id', $productIds)->with('images')->get() as $product) {
                        $newProduct = $product->replicate();
                        $newProduct->name = $product->name . ' (Copy)';
                        $newProduct->sku = $product->sku . '-COPY-' . time() . rand(100, 999);
                        $newProduct->save();
                        
                        // Duplicate the product images
                        foreach ($product->images as $image) {
                            $newProduct->images()->create([
                                'image_path' => $image->image_path,
                                'is_primary' => $image->is_primary,
                                'sort_order' => $image->sort_order,
                            ]);
                        }
                        
                        $duplicated++;
                    }
                    return response()->json([
                        'success' => true,
                        'message' => "{$duplicated} product(s) duplicated successfully."
                    ]);

                case 'increase_stock':
                    $amount = max(1, (int) ($request->stock_amount ?? 10));
                    DB::transaction(function () use ($productIds, $amount) {
                        $defaultStoreId = Product::defaultStoreId();
                        foreach (Product::whereIn('id', $productIds)->get() as $prod) {
                            $targetStoreId = $prod->storeStocks()->orderByRaw($defaultStoreId ? "CASE WHEN store_id = {$defaultStoreId} THEN 0 ELSE 1 END" : 'store_id')->value('store_id') ?? $defaultStoreId;
                            $prod->adjustStock($amount, 'in', \Illuminate\Support\Facades\Auth::id(), [
                                'store_id' => $targetStoreId,
                                'reason' => 'Augmentation groupée (catalogue produits)',
                            ]);
                        }
                    });
                    return response()->json([
                        'success' => true,
                        'message' => "Stock increased by {$amount} for {$count} product(s)."
                    ]);

                case 'decrease_stock':
                    $amount = max(1, (int) ($request->stock_amount ?? 10));
                    DB::transaction(function () use ($productIds, $amount) {
                        $defaultStoreId = Product::defaultStoreId();
                        foreach (Product::whereIn('id', $productIds)->get() as $prod) {
                            $hasStores = $prod->storeStocks()->exists();
                            if ($hasStores) {
                                $remaining = $amount;
                                $storeRows = $prod->storeStocks()
                                    ->where('quantity', '>', 0)
                                    ->orderByRaw($defaultStoreId ? "CASE WHEN store_id = {$defaultStoreId} THEN 0 ELSE 1 END" : 'store_id')
                                    ->orderByDesc('quantity')
                                    ->get();
                                foreach ($storeRows as $ss) {
                                    if ($remaining <= 0) {
                                        break;
                                    }
                                    $take = min($remaining, (int) $ss->quantity);
                                    if ($take > 0) {
                                        $prod->adjustStock($take, 'out', \Illuminate\Support\Facades\Auth::id(), [
                                            'store_id' => $ss->store_id,
                                            'reason' => 'Diminution groupée (catalogue produits)',
                                        ]);
                                        $remaining -= $take;
                                    }
                                }
                            } else {
                                $take = min($amount, max(0, (int) $prod->stock));
                                if ($take > 0) {
                                    $prod->adjustStock($take, 'out', \Illuminate\Support\Facades\Auth::id(), [
                                        'reason' => 'Diminution groupée (catalogue produits)',
                                    ]);
                                }
                            }
                        }
                    });
                    return response()->json([
                        'success' => true,
                        'message' => "Stock decreased by {$amount} for {$count} product(s)."
                    ]);

                case 'activate':
                    Product::whereIn('id', $productIds)->update(['status' => 'active']);
                    return response()->json([
                        'success' => true,
                        'message' => "{$count} product(s) activated successfully."
                    ]);

                case 'deactivate':
                    Product::whereIn('id', $productIds)->update(['status' => 'inactive']);
                    return response()->json([
                        'success' => true,
                        'message' => "{$count} product(s) deactivated successfully."
                    ]);

                case 'set_image_padding':
                    $rawPadding = trim((string) ($request->image_padding ?? ''));
                    $val = ($rawPadding === '' || $rawPadding === '0' || $rawPadding === '0%' || $rawPadding === '0px') ? null : $rawPadding;
                    Product::whereIn('id', $productIds)->update(['image_padding' => $val]);
                    \Illuminate\Support\Facades\Cache::forget('frontend_home_data');
                    return response()->json([
                        'success' => true,
                        'message' => "Marge d'image ({$val}) appliquée à {$count} produit(s)."
                    ]);

                default:
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid action specified.'
                    ], 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Search 4K high-resolution candidates for a product.
     */
    public function search4kImages(Request $request, Product $product)
    {
        $service = app(\App\Services\OfficialProductImageService::class);
        $userQuery = trim((string)$request->input('q'));
        
        $cleanQuery = $service->cleanStudioSearchQuery($product->name);
        $query = !empty($userQuery) ? $userQuery : $cleanQuery;
        $brand = $service->detectBrand($query ?: $product->name);
        
        $candidates = $service->find4kCandidates($query, $brand, 300, 28, $product->sku);

        return response()->json([
            'success' => true,
            'query' => $query,
            'clean_query' => $cleanQuery,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'count' => count($candidates),
            'candidates' => $candidates,
        ]);
    }

    /**
     * Apply a selected 4K image directly to a product.
     */
    public function apply4kImage(Request $request, Product $product)
    {
        $request->validate([
            'image_url' => ['required', 'string'],
            'fallback_url' => ['nullable', 'string'],
        ]);

        $service = app(\App\Services\OfficialProductImageService::class);
        $path = $service->apply4kImage($product, $request->input('image_url'), $request->input('fallback_url'));

        if (!$path) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de télécharger cette photo. Veuillez en sélectionner une autre parmi les résultats.',
            ], 422);
        }

        $product->refresh();
        $fullUrl = asset('storage/' . $path);

        return response()->json([
            'success' => true,
            'message' => 'Photo de produit appliquée avec succès !',
            'image_id' => optional($product->primaryImage)->id,
            'image_path' => $path,
            'image_url' => $fullUrl,
            'width' => $product->image_width,
            'height' => $product->image_height,
            'quality' => $product->image_quality,
            'badge_html' => $product->image_quality_badge,
        ]);
    }

    /**
     * Studio Quality Hub view for managing and upgrading product images to 4K.
     */
    public function imageQualityHub(Request $request)
    {
        $query = Product::with(['productCategory'])->latest();

        if ($request->filled('search')) {
            $matchedIds = \App\Services\ProductSearchService::getSearchProductIds(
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
        }

        if ($request->filled('quality')) {
            $q = $request->quality;
            if ($q === 'needs_upgrade') {
                $query->where(function($sub) {
                    $sub->whereIn('image_quality', ['sd', 'low', 'placeholder', 'missing', 'unknown'])
                        ->orWhereNull('image_quality');
                });
            } elseif ($q === '4k') {
                $query->where('image_quality', '4k');
            } elseif ($q === 'fhd') {
                $query->where('image_quality', 'fhd');
            } elseif ($q === 'sd') {
                $query->where('image_quality', 'sd');
            } elseif ($q === 'missing') {
                $query->whereIn('image_quality', ['placeholder', 'missing'])->orWhereNull('image');
            }
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        $products = $query->paginate(24)->withQueryString();
        $categories = \App\Models\Category::where('status', 'active')->orderBy('name')->get();

        $qualityStats = [
            'total' => Product::count(),
            'four_k' => Product::where('image_quality', '4k')->count(),
            'fhd' => Product::where('image_quality', 'fhd')->count(),
            'needs_upgrade' => Product::whereIn('image_quality', ['sd', 'low', 'placeholder', 'missing', 'unknown'])->orWhereNull('image_quality')->count(),
            'missing' => Product::whereIn('image_quality', ['placeholder', 'missing'])->orWhereNull('image')->count(),
        ];

        return view('products.quality_hub', compact('products', 'categories', 'qualityStats'));
    }

    /**
     * Batch upgrade products to 4K studio quality.
     */
    public function bulkUpgrade4k(Request $request)
    {
        $productIds = $request->input('product_ids', []);
        if (empty($productIds)) {
            return response()->json([
                'success' => false,
                'message' => 'No products selected for 4K upgrade.',
            ], 422);
        }

        $service = app(\App\Services\OfficialProductImageService::class);
        $result = $service->bulkUpgrade4k($productIds, 800);

        return response()->json([
            'success' => true,
            'message' => "Mise à niveau terminée : {$result['upgraded']} produit(s) mis à niveau en qualité Studio 4K !",
            'data' => $result,
        ]);
    }

    /**
     * Upload an image inserted inside the rich smart editor.
     */
    public function uploadEditorImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp,svg|max:12288',
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('products/descriptions', 'public');
            $url = asset('storage/' . $path);

            return response()->json([
                'success' => true,
                'url' => $url,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'No image provided',
        ], 422);
    }

    /**
     * Update the display order / priority of a product.
     */
    public function updateOrder(Request $request, Product $product)
    {
        $validated = $request->validate([
            'sort_order' => ['required', 'integer', 'min:0', 'max:999999'],
        ]);

        $product->update([
            'sort_order' => (int) $validated['sort_order'],
        ]);

        \Illuminate\Support\Facades\Cache::forget('frontend_home_data');
        \Illuminate\Support\Facades\Cache::forget('shop_catalog_categories');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Ordre mis à jour avec succès.',
                'product_id' => $product->id,
                'sort_order' => $product->sort_order,
            ]);
        }

        return back()->with('success', 'Ordre mis à jour avec succès.');
    }

    /**
     * Reorder images for a product via drag and drop or touch controls (AJAX).
     */
    public function reorderImages(Request $request, Product $product)
    {
        $request->validate([
            'order' => 'required|array|min:1',
            'order.*' => 'integer|exists:product_images,id',
        ]);

        foreach ($request->order as $index => $imageId) {
            ProductImage::where('product_id', $product->id)
                ->where('id', (int) $imageId)
                ->update(['sort_order' => (int) $index]);
        }

        \Illuminate\Support\Facades\Cache::forget('frontend_home_data');
        \App\Http\Middleware\FastGuestPageCache::flush();

        return response()->json([
            'success' => true,
            'message' => 'Ordre des photos enregistré avec succès.',
        ]);
    }

    /**
     * Set a specific product image as the primary / main image (AJAX).
     */
    public function makePrimaryImage(Request $request, Product $product, ProductImage $image)
    {
        if ($image->product_id !== $product->id) {
            return response()->json([
                'success' => false,
                'message' => "Cette image n'appartient pas à ce produit.",
            ], 403);
        }

        ProductImage::where('product_id', $product->id)->update(['is_primary' => false]);
        $image->update(['is_primary' => true]);

        // Keep product.image in sync
        $product->image = $image->image_path;
        $product->save();
        $product->unsetRelation('primaryImage');
        $product->unsetRelation('images');

        \Illuminate\Support\Facades\Cache::forget('frontend_home_data');
        \Illuminate\Support\Facades\Cache::forget('shop_catalog_categories');
        \App\Http\Middleware\FastGuestPageCache::flush();

        return response()->json([
            'success' => true,
            'image_id' => $image->id,
            'thumbnail' => $product->thumbnail,
            'message' => 'Image principale sélectionnée avec succès.',
        ]);
    }

    /**
     * Update padding for a single product image (AJAX).
     */
    public function updateSingleImagePadding(Request $request, Product $product, ProductImage $image)
    {
        if ($image->product_id !== $product->id) {
            return response()->json([
                'success' => false,
                'message' => "Cette image n'appartient pas à ce produit.",
            ], 403);
        }

        $validated = $request->validate([
            'image_padding' => ['nullable', 'string', 'max:50'],
        ]);

        $raw = trim((string) ($validated['image_padding'] ?? ''));
        $padding = ($raw === '' || $raw === '0' || $raw === '0%' || $raw === '0px') ? null : $raw;

        $image->update(['image_padding' => $padding]);

        if ($image->is_primary) {
            $product->update(['image_padding' => $padding]);
        }

        \Illuminate\Support\Facades\Cache::forget('frontend_home_data');
        \Illuminate\Support\Facades\Cache::forget('shop_catalog_categories');

        return response()->json([
            'success' => true,
            'image_id' => $image->id,
            'image_padding' => $image->image_padding,
            'image_padding_style' => $image->image_padding_style,
            'message' => 'Marge de l\'image enregistrée.',
        ]);
    }

    /**
     * Apply a padding value to all images of this product at once (AJAX).
     */
    public function applyPaddingToAllImages(Request $request, Product $product)
    {
        $validated = $request->validate([
            'image_padding' => ['nullable', 'string', 'max:50'],
        ]);

        $raw = trim((string) ($validated['image_padding'] ?? ''));
        $padding = ($raw === '' || $raw === '0' || $raw === '0%' || $raw === '0px') ? null : $raw;

        $product->images()->update(['image_padding' => $padding]);
        $product->update(['image_padding' => $padding]);

        \Illuminate\Support\Facades\Cache::forget('frontend_home_data');
        \Illuminate\Support\Facades\Cache::forget('shop_catalog_categories');

        return response()->json([
            'success' => true,
            'image_padding' => $padding,
            'message' => 'Marge appliquée à toutes les photos du produit.',
        ]);
    }

    /**
     * Toggle product visibility on the website (active <-> inactive) from the products list.
     */
    public function toggleVisibility(Product $product)
    {
        $isCurrentlyActive = strtolower((string) $product->status) === 'active';
        $newStatus = $isCurrentlyActive ? 'inactive' : 'active';

        $product->update(['status' => $newStatus]);

        \Illuminate\Support\Facades\Cache::forget('frontend_home_data');
        \Illuminate\Support\Facades\Cache::forget('shop_catalog_categories');
        \App\Http\Middleware\FastGuestPageCache::flush();

        return response()->json([
            'success' => true,
            'product_id' => $product->id,
            'status' => $newStatus,
            'is_active' => $newStatus === 'active',
            'message' => $newStatus === 'active'
                ? 'Produit visible sur le site web.'
                : 'Produit masqué sur le site web.',
        ]);
    }
}

