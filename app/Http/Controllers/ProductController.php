<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductImage;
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
        $query = Product::with(['images', 'productCategory'])->latest();

        // Search
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('name_ar', 'like', "%{$search}%")
                  ->orWhere('name_fr', 'like', "%{$search}%")
                  ->orWhere('name_en', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('description_ar', 'like', "%{$search}%")
                  ->orWhere('description_fr', 'like', "%{$search}%")
                  ->orWhere('description_en', 'like', "%{$search}%")
                  ->orWhereHas('variants', function($vq) use ($search) {
                      $vq->where('sku', 'like', "%{$search}%");
                  });
            });
        }

        // Category Filter
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        $products = $query->paginate(20)->withQueryString();
        
        $categories = \App\Models\Category::where('status', 'active')->orderBy('name')->get();

        return view('products.index', compact('products', 'categories'));
    }

    /**
     * Show the form for creating a new product.
     */
    public function create()
    {
        $categories = \App\Models\Category::where('status', 'active')
            ->orderBy('name')
            ->get();
        
        return view('products.create', compact('categories'));
    }

    /**
     * Store a newly created product.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'name_fr' => ['nullable', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'name_ar' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:255', 'unique:products,sku'],
            'description' => ['nullable', 'string'],
            'description_fr' => ['nullable', 'string'],
            'description_en' => ['nullable', 'string'],
            'description_ar' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'images.*' => ['nullable', 'image'],
            'status' => ['required', 'in:active,inactive'],
            'variants' => ['nullable', 'array'],
            'variants.*.size' => ['nullable', 'string', 'max:255'],
            'variants.*.color' => ['nullable', 'string', 'max:255'],
            'variants.*.color_code' => ['nullable', 'string', 'max:7'],
            'variants.*.sku' => ['nullable', 'string', 'max:255'],
            'variants.*.price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.sale_price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.stock' => ['required_with:variants', 'integer', 'min:0'],
            'variants.*.color_image' => ['nullable', 'image'],
            'variants.*.style_key' => ['nullable', 'string', 'max:255'],
        ]);

        DB::beginTransaction();
        try {
            // Fallback for primary name fields if hidden ones are empty
            if (empty($validated['name_fr'])) {
                $validated['name_fr'] = $validated['name_ar'];
            }
            if (empty($validated['name'])) {
                $validated['name'] = $validated['name_ar'];
            }
            if (empty($validated['description_fr'])) {
                $validated['description_fr'] = $validated['description_ar'] ?? '';
            }
            if (empty($validated['description'])) {
                $validated['description'] = $validated['description_ar'] ?? '';
            }

            $product = Product::create(\Illuminate\Support\Arr::except($validated, ['variants']));

            // Handle multiple image uploads
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $index => $image) {
                    $path = $this->storeOptimizedImage($image, 'products');
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $path,
                        'sort_order' => $index,
                        'is_primary' => $index === 0, // First image is primary
                    ]);
                }
            }

            // Handle Variations
            if ($request->has('variants')) {
                foreach ($request->variants as $index => $variantData) {
                    // Color name can be empty
                    if (array_key_exists('color', $variantData) && $variantData['color'] === null) {
                        $variantData['color'] = '';
                    }

                    // Handle color image upload
                    $variantFiles = $request->file('variants');
                    if (isset($variantFiles[$index]['color_image'])) {
                        $imageFile = $variantFiles[$index]['color_image'];
                        $path = $this->storeOptimizedImage($imageFile, 'product_variants');
                        if ($path) {
                            $variantData['color_image'] = $path;
                        } else {
                            \Illuminate\Support\Facades\Log::error("Variant image store failed for index {$index} during creation");
                            unset($variantData['color_image']);
                        }
                    } else {
                        // Crucial: remove the UploadedFile object from variantData if it exists 
                        // to prevent Eloquent from saving the temp path string.
                        unset($variantData['color_image']);
                    }

                    // Final safety check to prevent legacy "0" from being saved
                    if (isset($variantData['color_image']) && ($variantData['color_image'] === 0 || $variantData['color_image'] === "0" || $variantData['color_image'] === false)) {
                        $variantData['color_image'] = null;
                    }

                    $product->variants()->create($variantData);
                }
                // Sync main stock
                $product->update(['stock' => $product->variants()->sum('stock')]);
            }

            DB::commit();
            
            return redirect()->route('products.index')
                ->with('success', 'Product created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to create product: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show the form for editing the specified product.
     */
    public function edit(Product $product)
    {
        $product->load(['images', 'productCategory', 'variants']);
        $categories = \App\Models\Category::where('status', 'active')
            ->orderBy('name')
            ->get();
        
        return view('products.edit', compact('product', 'categories'));
    }

    /**
     * Update the specified product.
     */
    public function update(Request $request, Product $product)
    {
        \Illuminate\Support\Facades\Log::info("UPDATE REQUEST v4", [
            'variants' => $request->input('variants', []),
            'files' => $request->allFiles()
        ]);

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'name_fr' => ['nullable', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'name_ar' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:255', 'unique:products,sku,' . $product->id],
            'description' => ['nullable', 'string'],
            'description_fr' => ['nullable', 'string'],
            'description_en' => ['nullable', 'string'],
            'description_ar' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'images.*' => ['nullable', 'image'],
            'status' => ['required', 'in:active,inactive'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['exists:product_images,id'],
            'variants' => ['nullable', 'array'],
            'variants.*.id' => ['nullable', 'exists:product_variants,id'],
            'variants.*.size' => ['nullable', 'string', 'max:255'],
            'variants.*.color' => ['nullable', 'string', 'max:255'],
            'variants.*.color_code' => ['nullable', 'string', 'max:7'],
            'variants.*.sku' => ['nullable', 'string', 'max:255'],
            'variants.*.price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.sale_price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.stock' => ['required_with:variants', 'integer', 'min:0'],
            'variants.*.color_image' => ['nullable', 'image'],
            'variants.*.style_key' => ['nullable', 'string', 'max:255'],
            'variants.*.remove_image' => ['nullable', 'boolean'],
        ]);

        DB::beginTransaction();
        try {
            // Fallback for primary name fields
            if (empty($validated['name_fr'])) {
                $validated['name_fr'] = $validated['name_ar'];
            }
            if (empty($validated['name'])) {
                $validated['name'] = $validated['name_ar'];
            }
            if (empty($validated['description_fr'])) {
                $validated['description_fr'] = $validated['description_ar'] ?? '';
            }
            if (empty($validated['description'])) {
                $validated['description'] = $validated['description_ar'] ?? '';
            }

            $product->update(\Illuminate\Support\Arr::except($validated, ['variants', 'remove_images']));

            // Handle image removal
            if ($request->has('remove_images')) {
                $imagesToRemove = ProductImage::whereIn('id', $request->remove_images)->get();
                foreach ($imagesToRemove as $img) {
                    Storage::disk('public')->delete($img->image_path);
                    $img->delete();
                }
            }

            // Handle new image uploads
            if ($request->hasFile('images')) {
                $currentMaxOrder = $product->images()->max('sort_order') ?? -1;
                foreach ($request->file('images') as $index => $image) {
                    $path = $this->storeOptimizedImage($image, 'products');
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $path,
                        'sort_order' => $currentMaxOrder + $index + 1,
                        'is_primary' => $product->images()->count() === 0 && $index === 0,
                    ]);
                }
            }

            // Handle variations
            if ($request->has('variants')) {
                $submittedVariantIds = collect($request->variants)->pluck('id')->filter()->toArray();
                
                // Delete removed variants
                $product->variants()->whereNotIn('id', $submittedVariantIds)->delete();

                foreach ($request->variants as $index => $variantData) {
                    $variantId = $variantData['id'] ?? null;
                    
                    // Color name can be empty
                    if (array_key_exists('color', $variantData) && $variantData['color'] === null) {
                        $variantData['color'] = '';
                    }
                    
                    // Handle color image upload
                    $variantFiles = $request->file('variants');
                    if (isset($variantFiles[$index]['color_image'])) {
                        $imageFile = $variantFiles[$index]['color_image'];
                        $path = $this->storeOptimizedImage($imageFile, 'product_variants');
                        if ($path) {
                            $variantData['color_image'] = $path;
                        } else {
                            \Illuminate\Support\Facades\Log::error("Variant image store failed for index {$index}");
                            unset($variantData['color_image']);
                        }
                    } elseif (isset($variantData['remove_image']) && $variantData['remove_image']) {
                        $variantData['color_image'] = null;
                    } else {
                        // Prevent the UploadedFile object from being string-casted to temp path
                        unset($variantData['color_image']);
                    }

                    // Final safety check to intercept any legacy "0" that might slip through
                    if (isset($variantData['color_image']) && ($variantData['color_image'] === 0 || $variantData['color_image'] === "0" || $variantData['color_image'] === false)) {
                        unset($variantData['color_image']);
                    }

                    \Illuminate\Support\Facades\Log::info("VARIANT {$index} DATA BEFORE DB UPDATE", $variantData);

                    if ($variantId) {
                        $product->variants()->where('id', $variantId)->update(
                            \Illuminate\Support\Arr::except($variantData, ['id', 'remove_image'])
                        );
                    } else {
                        $product->variants()->create($variantData);
                    }
                }

                // Sync main stock with variants total
                $product->update(['stock' => $product->variants()->sum('stock')]);
            } else {
                // If variants was submitted as empty array but was present, it means all were removed
                if ($request->exists('variants')) {
                    $product->variants()->delete();
                }
            }

            DB::commit();
            
            return redirect()->route('products.index')
                ->with('success', 'Product updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to update product: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Remove the specified product.
     */
    public function destroy(Product $product)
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

            $product->delete();

            DB::commit();
            
            return redirect()->route('products.index')
                ->with('success', 'Product deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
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
            'action' => 'required|string|in:delete,duplicate,increase_stock,decrease_stock,activate,deactivate',
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'exists:products,id',
            'stock_amount' => 'nullable|integer|min:1',
        ]);

        $productIds = $request->product_ids;
        $action = $request->action;
        $count = count($productIds);

        try {
            switch ($action) {
                case 'delete':
                    Product::whereIn('id', $productIds)->delete();
                    return response()->json([
                        'success' => true,
                        'message' => "{$count} product(s) deleted successfully."
                    ]);

                case 'duplicate':
                    $duplicated = 0;
                    foreach (Product::whereIn('id', $productIds)->with('images')->get() as $product) {
                        $newProduct = $product->replicate();
                        $newProduct->name = $product->name . ' (Copy)';
                        $newProduct->sku = $product->sku . '-COPY-' . time() . rand(100, 999);
                        $newProduct->slug = null; // Let the boot method generate a unique slug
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
                    $amount = $request->stock_amount ?? 10;
                    Product::whereIn('id', $productIds)->increment('stock', $amount);
                    return response()->json([
                        'success' => true,
                        'message' => "Stock increased by {$amount} for {$count} product(s)."
                    ]);

                case 'decrease_stock':
                    $amount = $request->stock_amount ?? 10;
                    Product::whereIn('id', $productIds)->decrement('stock', $amount);
                    // Ensure stock doesn't go negative
                    Product::whereIn('id', $productIds)->where('stock', '<', 0)->update(['stock' => 0]);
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
     * Store uploaded image in original quality.
     */
    private function storeOptimizedImage($file, string $directory = 'products'): string
    {
        return $file->store($directory, 'public');
    }
}
