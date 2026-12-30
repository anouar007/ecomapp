<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TopMoroccoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $jsonPath = database_path('seeders/data/top170_morocco.json');
        if (!file_exists($jsonPath)) {
            $this->command?->error("Missing catalog file: {$jsonPath}");
            return;
        }

        $items = json_decode(file_get_contents($jsonPath), true);
        if (!is_array($items) || empty($items)) {
            $this->command?->error('Catalog JSON is empty or invalid.');
            return;
        }

        $categories = Category::all()->keyBy('slug');

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        foreach ([
            'category_product',
            'product_images',
            'product_variants',
            'product_tag',
            'product_tags',
            'wishlists',
            'inventory_movements',
            'stock_alerts',
            'product_reviews',
            'products',
        ] as $tbl) {
            if (Schema::hasTable($tbl)) {
                DB::table($tbl)->truncate();
            }
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $brandCache = [];
        $orderCounter = 1;

        foreach ($items as $row) {
            $cat = $categories->get($row['category_slug']);
            if (!$cat) {
                continue;
            }

            $brandName = trim((string) ($row['brand'] ?? ''));
            $brandId = null;
            if ($brandName !== '') {
                $brandSlug = Str::slug($brandName);
                if (!isset($brandCache[$brandSlug])) {
                    $brand = Brand::firstOrCreate(
                        ['slug' => $brandSlug],
                        ['name' => $brandName, 'status' => 'active']
                    );
                    $brandCache[$brandSlug] = $brand->id;
                }
                $brandId = $brandCache[$brandSlug];
            }

            $slug = Str::slug($row['name']);
            if (Product::where('slug', $slug)->exists()) {
                $slug .= '-' . strtolower($row['sku']);
            }

            $stock = (int) ($row['stock'] ?? 10);
            $product = Product::create([
                'name'                => $row['name'],
                'sku'                 => $row['sku'],
                'slug'                => $slug,
                'description'         => $row['description'],
                'price'               => (float) $row['price'],
                'sale_price'          => $row['sale_price'] !== null ? (float) $row['sale_price'] : null,
                'stock_quantity'      => $stock,
                'stock'               => $stock,
                'low_stock_threshold' => 3,
                'min_stock'           => 3,
                'track_inventory'     => true,
                'category'            => $cat->name,
                'category_id'         => $cat->id,
                'brand_id'            => $brandId,
                'image'               => $row['image'],
                'status'              => 'active',
                'availability_status' => 'in_stock',
                'sort_order'          => $orderCounter++,
            ]);

            if (!empty($row['image'])) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $row['image'],
                    'sort_order' => 0,
                    'is_primary' => true,
                ]);
            }

            if (Schema::hasTable('category_product')) {
                DB::table('category_product')->insertOrIgnore([
                    'product_id'  => $product->id,
                    'category_id' => $cat->id,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }
        }

        Cache::flush();
        $this->command?->info('Seeded ' . Product::count() . ' top-selling Morocco products across ' . $categories->count() . ' categories.');
    }
}
