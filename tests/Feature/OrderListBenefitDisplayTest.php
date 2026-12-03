<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrderListBenefitDisplayTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeAdmin(): User
    {
        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Admin');

        return $admin;
    }

    protected function makeNonAdminStaff(): User
    {
        Role::firstOrCreate(['name' => 'Vendeur', 'guard_name' => 'web']);
        foreach (['view_orders', 'manage_orders', 'access_pos'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
        $staff = User::factory()->create(['status' => 'active']);
        $staff->assignRole('Vendeur');
        $staff->givePermissionTo(['view_orders', 'manage_orders', 'access_pos']);

        return $staff;
    }

    public function test_admin_sees_exact_fifo_order_benefit_on_list_and_cards_while_non_admin_does_not(): void
    {
        $admin = $this->makeAdmin();
        $staff = $this->makeNonAdminStaff();

        $category = Category::create([
            'name' => 'Cat Benefit List ' . uniqid(),
            'slug' => 'cat-benefit-list-' . uniqid(),
            'status' => 'active',
        ]);

        $product = Product::create([
            'name' => 'Produit Benefit List ' . uniqid(),
            'sku' => 'SKU-BEN-LIST-' . uniqid(),
            'price' => 250.00,
            'cost_price' => 100.00,
            'stock' => 0,
            'stock_quantity' => 0,
            'track_inventory' => true,
            'status' => 'active',
            'category_id' => $category->id,
        ]);

        // Arrival 1 (older): 2 units @ 100 DH
        $product->adjustStock(2, 'in', $admin->id, [
            'unit_cost' => 100.00,
            'total_cost' => 200.00,
            'arrived_at' => now()->subDays(5)->format('Y-m-d'),
            'reference_id' => 'ARR-LIST-1',
        ]);

        // Arrival 2 (newer): 5 units @ 150 DH
        $product->adjustStock(5, 'in', $admin->id, [
            'unit_cost' => 150.00,
            'total_cost' => 750.00,
            'arrived_at' => now()->subDays(1)->format('Y-m-d'),
            'reference_id' => 'ARR-LIST-2',
        ]);

        // Order of 3 units @ 250 DH = 750 DH revenue
        // FIFO cost = 2*100 + 1*150 = 350 DH -> Benefit = +400.00 DH (53,3%)
        $order = Order::create([
            'order_number' => 'ORD-BEN-' . strtoupper(uniqid()),
            'user_id' => $admin->id,
            'created_by' => $admin->id,
            'customer_name' => 'Client Benefit List',
            'customer_email' => 'benefit-list@example.com',
            'customer_phone' => '0612345678',
            'shipping_address' => 'Casablanca',
            'shipping_city' => 'Casablanca',
            'shipping_zip' => '20000',
            'shipping_country' => 'Morocco',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'stock_deducted' => false,
            'subtotal' => 750.00,
            'tax' => 0,
            'shipping_cost' => 0,
            'discount' => 0,
            'total' => 750.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'quantity' => 3,
            'price' => 250.00,
            'subtotal' => 750.00,
        ]);

        $order->deductStock($admin->id);

        // 1. Admin sees exact FIFO benefit on Website orders list & mobile card
        $adminRes = $this->actingAs($admin)->get(route('orders.index', ['search' => $order->order_number]));
        $adminRes->assertOk()
            ->assertSee('dt-order-benefit-' . $order->id)
            ->assertSee('mob-order-benefit-' . $order->id)
            ->assertSee('+400,00 DH')
            ->assertSee('(53,3%)');

        // 2. Admin also sees it on All Orders page
        $allRes = $this->actingAs($admin)->get(route('orders.all', ['search' => $order->order_number]));
        $allRes->assertOk()
            ->assertSee('dt-order-benefit-' . $order->id)
            ->assertSee('+400,00 DH');

        // 3. Non-admin staff NEVER sees benefit pills or profit numbers
        $staffRes = $this->actingAs($staff)->get(route('orders.index', ['search' => $order->order_number]));
        $staffRes->assertOk()
            ->assertSee($order->order_number)
            ->assertDontSee('dt-order-benefit-' . $order->id)
            ->assertDontSee('mob-order-benefit-' . $order->id)
            ->assertDontSee('order-benefit-pill')
            ->assertDontSee('+400,00 DH');
    }
}
