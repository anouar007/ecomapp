<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class BenefitGroup extends Model
{
    protected $fillable = [
        'name',
        'description',
        'color',
        'product_ids',
        'brand_ids',
        'category_ids',
        'created_by',
    ];

    protected $casts = [
        'product_ids' => 'array',
        'brand_ids' => 'array',
        'category_ids' => 'array',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Resolve all unique product IDs matching this group's products, brands, and categories.
     *
     * @return array<int, int>
     */
    public function resolveMatchedProductIds(): array
    {
        $productIds = array_values(array_filter(array_map('intval', $this->product_ids ?? [])));
        $brandIds = array_values(array_filter(array_map('intval', $this->brand_ids ?? [])));
        $categoryIds = array_values(array_filter(array_map('intval', $this->category_ids ?? [])));

        if (empty($productIds) && empty($brandIds) && empty($categoryIds)) {
            return [];
        }

        $query = Product::query()->select('products.id');
        $query->where(function ($q) use ($productIds, $brandIds, $categoryIds) {
            if (!empty($productIds)) {
                $q->orWhereIn('products.id', $productIds);
            }
            if (!empty($brandIds)) {
                $q->orWhereIn('products.brand_id', $brandIds);
            }
            if (!empty($categoryIds)) {
                $q->orWhereIn('products.category_id', $categoryIds);
                $q->orWhereExists(function ($sub) use ($categoryIds) {
                    $sub->select(DB::raw(1))
                        ->from('category_product')
                        ->whereColumn('category_product.product_id', 'products.id')
                        ->whereIn('category_product.category_id', $categoryIds);
                });
            }
        });

        return $query->pluck('products.id')->map(fn ($id) => (int) $id)->unique()->values()->all();
    }
}
