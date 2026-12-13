<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\SmartOrderUpsellService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CheckoutUpsellAdminTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        \App\Models\Setting::clearRuntimeCache();
        parent::tearDown();
    }

    protected function createAdminUser(): User
    {
        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $user = User::create([
            'name' => 'Admin Upsell Test',
            'email' => 'admin_upsell_' . Str::random(6) . '@test.local',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_admin_can_configure_smart_and_custom_checkout_upsell_products_and_counts(): void
    {
        $admin = $this->createAdminUser();
        $category = Category::first() ?? Category::create([
            'name' => 'Upsell Cat',
            'slug' => 'upsell-cat-' . Str::lower(Str::random(5)),
            'is_active' => true,
        ]);

        $orderedProduct = Product::create([
            'name' => 'Sony Alpha A7 IV Camera',
            'slug' => 'sony-a7iv-' . Str::lower(Str::random(5)),
            'sku' => 'UPS-CAM-' . Str::upper(Str::random(4)),
            'category_id' => $category->id,
            'price' => 25000,
            'stock' => 5,
            'track_inventory' => true,
            'status' => 'active',
        ]);

        $custom1 = Product::create([
            'name' => 'Custom Tripod Pro X1',
            'slug' => 'custom-tripod-' . Str::lower(Str::random(5)),
            'sku' => 'UPS-C1-' . Str::upper(Str::random(4)),
            'category_id' => $category->id,
            'price' => 890,
            'stock' => 10,
            'track_inventory' => true,
            'status' => 'active',
        ]);

        $custom2 = Product::create([
            'name' => 'Custom LED Panel M2',
            'slug' => 'custom-led-' . Str::lower(Str::random(5)),
            'sku' => 'UPS-C2-' . Str::upper(Str::random(4)),
            'category_id' => $category->id,
            'price' => 650,
            'stock' => 8,
            'track_inventory' => true,
            'status' => 'active',
        ]);

        // 1. Page renders and product search returns custom1
        $this->actingAs($admin)->get(route('checkout-upsell.index'))
            ->assertOk()
            ->assertSee('Propositions Post-Checkout', false);

        $this->actingAs($admin)->getJson(route('checkout-upsell.search-products', ['q' => 'Custom Tripod Pro X1']))
            ->assertOk()
            ->assertJsonFragment(['id' => $custom1->id]);

        // 2. Save configuration: 2 smart + 2 custom, custom_first
        $this->actingAs($admin)->post(route('checkout-upsell.update'), [
            'checkout_upsell_enabled' => '1',
            'checkout_upsell_smart_count' => 2,
            'checkout_upsell_custom_count' => 2,
            'checkout_upsell_order_mode' => 'custom_first',
            'custom_product_ids' => [$custom1->id, $custom2->id],
        ])->assertRedirect(route('checkout-upsell.index'));

        // 3. Verify SmartOrderUpsellService returns custom1, custom2 first + up to 2 smart items
        $order = Order::create([
            'order_number' => 'ORD-UPS-' . Str::upper(Str::random(6)),
            'customer_name' => 'Test Client',
            'customer_phone' => '0612345678',
            'shipping_address' => 'Casablanca',
            'shipping_city' => 'Casablanca',
            'shipping_zip' => '20000',
            'shipping_country' => 'Morocco',
            'subtotal' => 25000,
            'tax' => 0,
            'shipping_cost' => 0,
            'total' => 25000,
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'cod',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $orderedProduct->id,
            'product_name' => $orderedProduct->name,
            'product_sku' => $orderedProduct->sku,
            'price' => 25000,
            'quantity' => 1,
            'subtotal' => 25000,
        ]);

        $recs = app(SmartOrderUpsellService::class)->getRecommendationsForOrder($order);
        $recIds = $recs->pluck('id')->all();

        $this->assertSame($custom1->id, $recIds[0] ?? null);
        $this->assertSame($custom2->id, $recIds[1] ?? null);
        $this->assertLessThanOrEqual(4, count($recIds));
        $this->assertSame(count($recIds), count(array_unique($recIds)), 'No duplicate product IDs allowed.');

        // 4. Disable upsell -> returns empty collection
        $this->actingAs($admin)->post(route('checkout-upsell.update'), [
            'checkout_upsell_smart_count' => 2,
            'checkout_upsell_custom_count' => 2,
            'checkout_upsell_order_mode' => 'smart_first',
            'custom_product_ids' => [$custom1->id],
        ])->assertRedirect(route('checkout-upsell.index'));

        $this->assertCount(0, app(SmartOrderUpsellService::class)->getRecommendationsForOrder($order));
    }
}
