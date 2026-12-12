<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrderStatusStockRulesTest extends TestCase
{
    use DatabaseTransactions;

    protected function createAdminUser(): User
    {
        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $user = User::create([
            'name' => 'Admin Stock Test',
            'email' => 'admin_stock_' . Str::random(6) . '@test.local',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole($role);

        return $user;
    }

    protected function createStockedProduct(int $qty = 10): array
    {
        $store = Store::where('is_active', true)->orderByDesc('is_default')->first()
            ?? Store::create([
                'name' => 'Magasin Stock Test',
                'code' => 'STK-ST-' . Str::upper(Str::random(4)),
                'city' => 'Casablanca',
                'is_active' => true,
                'is_default' => true,
            ]);

        $category = Category::first() ?? Category::create([
            'name' => 'Cat Stock Test',
            'slug' => 'cat-stock-' . Str::lower(Str::random(5)),
            'is_active' => true,
        ]);

        $product = Product::create([
            'name' => 'Camera Stock Test ' . Str::upper(Str::random(4)),
            'slug' => 'camera-stock-test-' . Str::lower(Str::random(6)),
            'sku' => 'SKU-STK-' . Str::upper(Str::random(5)),
            'category_id' => $category->id,
            'price' => 3200.00,
            'cost_price' => 2100.00,
            'stock' => $qty,
            'stock_quantity' => $qty,
            'track_inventory' => true,
            'force_in_stock' => false,
            'status' => 'active',
        ]);

        ProductStock::updateOrCreate(
            ['product_id' => $product->id, 'store_id' => $store->id],
            ['quantity' => $qty, 'min_quantity' => 1]
        );

        return [$product, $store];
    }

    public function test_website_order_does_not_deduct_stock_until_reserved_processing_ready_shipped_or_delivered_and_restores_on_pending_en_traitement_cancelled(): void
    {
        $admin = $this->createAdminUser();
        [$product, $store] = $this->createStockedProduct(10);

        $cart = [
            (string) $product->id => [
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => 3200.00,
                'quantity' => 3,
                'image' => null,
            ],
        ];

        $this->withSession(['cart' => $cart])->post(route('checkout.store'), [
            'checkout_type' => 'order',
            'customer_name' => 'Client Website Stock',
            'customer_email' => 'web.stock@test.local',
            'customer_phone' => '0612345678',
            'customer_phone_confirmation' => '0612345678',
            'delivery_method' => 'delivery',
            'shipping_address' => '10 Rue Atlas',
            'shipping_city' => 'Casablanca',
        ]);

        $order = Order::where('customer_email', 'web.stock@test.local')->latest('id')->firstOrFail();
        $this->assertSame('pending', $order->status);
        $this->assertFalse((bool) $order->stock_deducted);
        $this->assertSame(10, (int) $product->fresh()->stock);

        // Moving to en_traitement must NOT deduct stock
        $this->actingAs($admin)->postJson(route('orders.quick-status', $order), [
            'status' => 'en_traitement',
            'en_traitement_reason' => 'Client injoignable',
        ])->assertOk();
        $this->assertFalse((bool) $order->fresh()->stock_deducted);
        $this->assertSame(10, (int) $product->fresh()->stock);

        // Moving to reserved MUST deduct stock (10 -> 7)
        $this->actingAs($admin)->postJson(route('orders.quick-status', $order), [
            'status' => 'reserved',
        ])->assertOk();
        $this->assertTrue((bool) $order->fresh()->stock_deducted);
        $this->assertSame(7, (int) $product->fresh()->stock);

        // Moving between processing / ready / shipped / delivered keeps stock at 7 (no double deduction)
        foreach (['processing', 'ready', 'shipped', 'delivered'] as $activeStatus) {
            $this->actingAs($admin)->postJson(route('orders.quick-status', $order), [
                'status' => $activeStatus,
            ])->assertOk();
            $this->assertTrue((bool) $order->fresh()->stock_deducted);
            $this->assertSame(7, (int) $product->fresh()->stock);
        }

        // Moving from delivered back to en_traitement MUST restore stock (7 -> 10)
        $this->actingAs($admin)->postJson(route('orders.quick-status', $order), [
            'status' => 'en_traitement',
            'en_traitement_reason' => 'Retour pour vérification',
        ])->assertOk();
        $this->assertFalse((bool) $order->fresh()->stock_deducted);
        $this->assertSame(10, (int) $product->fresh()->stock);

        // Deduct again via processing (10 -> 7), then revert to pending -> restores (7 -> 10)
        $this->actingAs($admin)->postJson(route('orders.quick-status', $order), ['status' => 'processing'])->assertOk();
        $this->assertSame(7, (int) $product->fresh()->stock);

        $this->actingAs($admin)->postJson(route('orders.quick-status', $order), ['status' => 'pending'])->assertOk();
        $this->assertFalse((bool) $order->fresh()->stock_deducted);
        $this->assertSame(10, (int) $product->fresh()->stock);

        // Deduct again via ready (10 -> 7), then cancel -> restores (7 -> 10)
        $this->actingAs($admin)->postJson(route('orders.quick-status', $order), ['status' => 'ready'])->assertOk();
        $this->assertSame(7, (int) $product->fresh()->stock);

        $this->actingAs($admin)->postJson(route('orders.quick-status', $order), [
            'status' => 'cancelled',
            'cancellation_reason' => 'Client a annulé',
        ])->assertOk();
        $this->assertFalse((bool) $order->fresh()->stock_deducted);
        $this->assertSame(10, (int) $product->fresh()->stock);
    }

    public function test_pos_order_created_with_pending_or_en_traitement_does_not_deduct_stock_until_active_status(): void
    {
        $admin = $this->createAdminUser();
        [$product, $store] = $this->createStockedProduct(10);

        $posRes = $this->actingAs($admin)->postJson(route('pos.order'), [
            'store_id' => $store->id,
            'customer_name' => 'Client POS En Attente',
            'payment_method' => 'cash',
            'payment_status' => 'pending',
            'delivery_type' => 'store',
            'status' => 'pending',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 3200.00,
                ],
            ],
        ]);
        $posRes->assertOk()->assertJsonPath('success', true);
        $orderId = $posRes->json('order.id');
        $posOrder = Order::findOrFail($orderId);

        $this->assertFalse((bool) $posOrder->stock_deducted);
        $this->assertSame(10, (int) $product->fresh()->stock);

        // Transition POS order to 'processing' -> deducts stock (10 -> 8)
        $this->actingAs($admin)->postJson(route('orders.quick-status', $posOrder), [
            'status' => 'processing',
        ])->assertOk();
        $this->assertTrue((bool) $posOrder->fresh()->stock_deducted);
        $this->assertSame(8, (int) $product->fresh()->stock);
    }
}
