<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosDeliveryShippingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'access_pos', 'guard_name' => 'web']);
    }

    public function test_pos_order_adds_40_dh_for_ozon_20_dh_for_livreur_and_0_for_store(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $admin->givePermissionTo('access_pos');

        $product = Product::factory()->create([
            'price' => 100.00,
            'stock' => 20,
            'stock_quantity' => 20,
            'status' => 'active',
        ]);

        // 1. Ozon -> +40 DH
        $ozonResp = $this->actingAs($admin)->postJson(route('pos.order'), [
            'customer_name' => 'Client Ozon',
            'customer_phone' => '0612345678',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'status' => 'pending',
            'delivery_type' => 'ozon',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2, 'price' => 100.00],
            ],
        ]);

        $ozonResp->assertOk()->assertJsonPath('success', true);
        $ozonOrder = Order::findOrFail($ozonResp->json('order.id'));
        $this->assertEquals(200.00, (float) $ozonOrder->subtotal);
        $this->assertEquals(40.00, (float) $ozonOrder->shipping_cost);
        $this->assertEquals(240.00, (float) $ozonOrder->total);

        // 2. Livreur (our_team) -> +20 DH
        $livreurResp = $this->actingAs($admin)->postJson(route('pos.order'), [
            'customer_name' => 'Client Livreur',
            'customer_phone' => '0612345679',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'status' => 'pending',
            'delivery_type' => 'our_team',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2, 'price' => 100.00],
            ],
        ]);

        $livreurResp->assertOk()->assertJsonPath('success', true);
        $livreurOrder = Order::findOrFail($livreurResp->json('order.id'));
        $this->assertEquals(200.00, (float) $livreurOrder->subtotal);
        $this->assertEquals(20.00, (float) $livreurOrder->shipping_cost);
        $this->assertEquals(220.00, (float) $livreurOrder->total);

        // 3. Store -> 0 DH
        $storeResp = $this->actingAs($admin)->postJson(route('pos.order'), [
            'customer_name' => 'Client Store',
            'customer_phone' => '0612345680',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'status' => 'pending',
            'delivery_type' => 'store',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2, 'price' => 100.00],
            ],
        ]);

        $storeResp->assertOk()->assertJsonPath('success', true);
        $storeOrder = Order::findOrFail($storeResp->json('order.id'));
        $this->assertEquals(200.00, (float) $storeOrder->subtotal);
        $this->assertEquals(0.00, (float) $storeOrder->shipping_cost);
        $this->assertEquals(200.00, (float) $storeOrder->total);
    }
}
