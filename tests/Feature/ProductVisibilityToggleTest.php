<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductVisibilityToggleTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'manage_products', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'view_products', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'access_pos', 'guard_name' => 'web']);
    }

    public function test_admin_can_toggle_product_visibility_from_products_list(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $admin->givePermissionTo(['manage_products', 'view_products', 'access_pos']);

        $product = Product::factory()->create([
            'status' => 'active',
            'stock' => 5,
            'stock_quantity' => 5,
        ]);

        // Visible on website while active
        $this->get(route('shop.show', $product->slug ?: $product->id))->assertOk();

        // 1. Toggle active -> inactive (hidden from website)
        $this->actingAs($admin)
            ->postJson(route('products.toggle-visibility', $product))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'inactive')
            ->assertJsonPath('is_active', false);

        $product->refresh();
        $this->assertEquals('inactive', $product->status);

        // Hidden from website even via direct link (by id, slug, or json)
        $this->get(route('shop.show', $product->id))->assertNotFound();
        if ($product->slug) {
            $this->get(route('shop.show', $product->slug))->assertNotFound();
        }
        $this->get(route('product.json', $product->id))->assertNotFound();

        // Still visible in POS even when hidden from website
        $this->actingAs($admin)
            ->getJson(route('pos.search', ['query' => $product->sku]))
            ->assertOk()
            ->assertSee($product->name);

        // 2. Toggle inactive -> active (visible on website)
        $this->actingAs($admin)
            ->postJson(route('products.toggle-visibility', $product))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'active')
            ->assertJsonPath('is_active', true);

        $product->refresh();
        $this->assertEquals('active', $product->status);
        $this->get(route('shop.show', $product->slug ?: $product->id))->assertOk();
    }
}
