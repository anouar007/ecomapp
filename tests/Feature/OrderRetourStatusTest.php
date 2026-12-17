<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrderRetourStatusTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'manage_orders', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'view_orders', 'guard_name' => 'web']);
    }

    public function test_changing_order_to_retour_requires_reason(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $admin->givePermissionTo(['manage_orders', 'view_orders']);

        $order = Order::create([
            'order_number' => 'RET-REQ-' . uniqid(),
            'customer_name' => 'Client Retour',
            'customer_email' => 'retour@example.com',
            'customer_phone' => '0612345678',
            'shipping_address' => '123 Test St',
            'shipping_city' => 'Casablanca',
            'shipping_state' => 'Casablanca-Settat',
            'shipping_zip' => '20000',
            'shipping_country' => 'MA',
            'subtotal' => 200,
            'total' => 200,
            'status' => 'shipped',
            'stock_deducted' => false,
        ]);

        // Quick-status without retour_reason returns 422
        $this->actingAs($admin)
            ->postJson(route('orders.quick-status', $order), [
                'status' => 'retour',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['retour_reason']);

        $order->refresh();
        $this->assertEquals('shipped', $order->status);
    }

    public function test_changing_order_to_retour_with_reason_saves_audit_and_restores_stock(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $admin->givePermissionTo(['manage_orders', 'view_orders']);

        $product = Product::factory()->create(['stock' => 10, 'stock_quantity' => 10, 'price' => 100]);

        $order = Order::create([
            'order_number' => 'RET-OK-' . uniqid(),
            'customer_name' => 'Client Retour OK',
            'customer_email' => 'retour-ok@example.com',
            'customer_phone' => '0612345678',
            'shipping_address' => '123 Test St',
            'shipping_city' => 'Casablanca',
            'shipping_state' => 'Casablanca-Settat',
            'shipping_zip' => '20000',
            'shipping_country' => 'MA',
            'subtotal' => 200,
            'total' => 200,
            'status' => 'pending',
            'stock_deducted' => false,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'price' => 100,
            'quantity' => 2,
            'subtotal' => 200,
        ]);

        // Deduct stock first by moving to shipped
        $this->actingAs($admin)
            ->postJson(route('orders.quick-status', $order), ['status' => 'shipped'])
            ->assertOk();

        $product->refresh();
        $this->assertEquals(8, (int) $product->stock);

        // Now move to retour with reason
        $this->actingAs($admin)
            ->postJson(route('orders.quick-status', $order), [
                'status' => 'retour',
                'retour_reason' => 'Colis refusé par le client',
            ])
            ->assertOk()
            ->assertJsonPath('order.status', 'retour')
            ->assertJsonPath('order.retour_reason', 'Colis refusé par le client');

        $order->refresh();
        $product->refresh();

        $this->assertEquals('retour', $order->status);
        $this->assertEquals('Colis refusé par le client', $order->retour_reason);
        $this->assertEquals($admin->id, $order->retour_by);
        $this->assertNotNull($order->retour_at);
        $this->assertFalse((bool) $order->stock_deducted);
        $this->assertEquals(10, (int) $product->stock);

        // Order show & index render Retour cleanly
        $this->actingAs($admin)->get(route('orders.show', $order))->assertOk()->assertSee('Colis refusé par le client');
        $this->actingAs($admin)->get(route('orders.all', ['status' => 'retour']))->assertOk()->assertSee($order->order_number);
    }
}
