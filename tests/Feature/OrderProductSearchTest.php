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

class OrderProductSearchTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'manage_orders', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'view_orders', 'guard_name' => 'web']);
    }

    public function test_orders_can_be_filtered_by_product_name_and_sku(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $admin->givePermissionTo(['manage_orders', 'view_orders']);

        $sonyProduct = Product::factory()->create([
            'name' => 'Sony Alpha FX3 Cinema Camera',
            'sku' => 'SONY-FX3-TEST',
            'price' => 1000,
            'stock' => 5,
            'stock_quantity' => 5,
        ]);

        $godoxProduct = Product::factory()->create([
            'name' => 'Godox AD800 Pro Flash',
            'sku' => 'GODOX-AD800-TEST',
            'price' => 500,
            'stock' => 5,
            'stock_quantity' => 5,
        ]);

        $common = [
            'customer_name' => 'Client Produit',
            'customer_email' => 'prod@example.com',
            'customer_phone' => '0612345678',
            'shipping_address' => '123 Test St',
            'shipping_city' => 'Casablanca',
            'shipping_state' => 'Casablanca-Settat',
            'shipping_zip' => '20000',
            'shipping_country' => 'MA',
            'subtotal' => 1000,
            'total' => 1000,
            'status' => 'pending',
            'stock_deducted' => false,
        ];

        $sonyOrder = Order::create(array_merge($common, [
            'order_number' => 'PSEARCH-SONY-' . uniqid(),
        ]));
        OrderItem::create([
            'order_id' => $sonyOrder->id,
            'product_id' => $sonyProduct->id,
            'product_name' => $sonyProduct->name,
            'product_sku' => $sonyProduct->sku,
            'price' => 1000,
            'quantity' => 1,
            'subtotal' => 1000,
        ]);

        $godoxOrder = Order::create(array_merge($common, [
            'order_number' => 'PSEARCH-GODOX-' . uniqid(),
            'subtotal' => 500,
            'total' => 500,
        ]));
        OrderItem::create([
            'order_id' => $godoxOrder->id,
            'product_id' => $godoxProduct->id,
            'product_name' => $godoxProduct->name,
            'product_sku' => $godoxProduct->sku,
            'price' => 500,
            'quantity' => 1,
            'subtotal' => 500,
        ]);

        // Filter by product name tokens ("Sony FX3")
        $resp = $this->actingAs($admin)->get(route('orders.all', [
            'product_search' => 'Sony FX3',
        ]));

        $resp->assertOk();
        $resp->assertSee($sonyOrder->order_number);
        $resp->assertDontSee($godoxOrder->order_number);

        // Filter by product SKU ("GODOX-AD800-TEST")
        $skuResp = $this->actingAs($admin)->get(route('orders.all', [
            'product_search' => 'GODOX-AD800-TEST',
        ]));

        $skuResp->assertOk();
        $skuResp->assertSee($godoxOrder->order_number);
        $skuResp->assertDontSee($sonyOrder->order_number);
    }
}
