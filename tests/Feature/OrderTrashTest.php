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

class OrderTrashTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Manager', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'manage_orders', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'view_orders', 'guard_name' => 'web']);
    }

    public function test_deleting_order_soft_deletes_it_and_records_deleted_by(): void
    {
        $staff = User::factory()->create();
        $staff->assignRole('Manager');
        $staff->givePermissionTo(['manage_orders', 'view_orders']);

        $product = Product::factory()->create(['stock' => 10, 'stock_quantity' => 10, 'price' => 100]);

        $order = Order::create([
            'order_number' => 'TRASH-TEST-' . uniqid(),
            'customer_name' => 'Client Test',
            'customer_email' => 'client@example.com',
            'customer_phone' => '0612345678',
            'shipping_address' => '123 Test Street',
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

        $response = $this->actingAs($staff)->delete(route('orders.destroy', $order));

        $response->assertRedirect(route('orders.index'));
        $response->assertSessionHas('success', 'Order deleted successfully.');

        // Excluded from normal queries
        $this->assertNull(Order::find($order->id));

        // Still present in trash with deleted_by and items intact
        $trashed = Order::onlyTrashed()->find($order->id);
        $this->assertNotNull($trashed);
        $this->assertEquals($staff->id, $trashed->deleted_by);
        $this->assertCount(1, $trashed->items);
    }

    public function test_non_admin_cannot_access_trash_restore_or_force_delete(): void
    {
        $staff = User::factory()->create();
        $staff->assignRole('Manager');
        $staff->givePermissionTo(['manage_orders', 'view_orders']);

        $order = Order::create([
            'order_number' => 'TRASH-NA-' . uniqid(),
            'customer_name' => 'Client NonAdmin',
            'customer_email' => 'nonadmin@example.com',
            'customer_phone' => '0612345678',
            'shipping_address' => '123 Test Street',
            'shipping_city' => 'Casablanca',
            'shipping_state' => 'Casablanca-Settat',
            'shipping_zip' => '20000',
            'shipping_country' => 'MA',
            'subtotal' => 100,
            'total' => 100,
            'status' => 'pending',
        ]);
        $order->delete();

        $this->actingAs($staff)->get(route('orders.trash'))->assertStatus(403);
        $this->actingAs($staff)->get(route('orders.show', $order->id))->assertStatus(404);
        $this->actingAs($staff)->post(route('orders.restore', $order->id))->assertStatus(403);
        $this->actingAs($staff)->delete(route('orders.force-delete', $order->id))->assertStatus(403);
    }

    public function test_admin_can_view_trash_restore_and_force_delete_orders(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $product = Product::factory()->create(['stock' => 10, 'stock_quantity' => 10, 'price' => 150]);

        $orderToRestore = Order::create([
            'order_number' => 'TRASH-RESTORE-' . uniqid(),
            'customer_name' => 'Restore Client',
            'customer_email' => 'restore@example.com',
            'customer_phone' => '0611111111',
            'shipping_address' => '123 Test Street',
            'shipping_city' => 'Casablanca',
            'shipping_state' => 'Casablanca-Settat',
            'shipping_zip' => '20000',
            'shipping_country' => 'MA',
            'subtotal' => 150,
            'total' => 150,
            'status' => 'pending',
            'stock_deducted' => false,
        ]);
        OrderItem::create([
            'order_id' => $orderToRestore->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'price' => 150,
            'quantity' => 1,
            'subtotal' => 150,
        ]);
        $orderToRestore->deleted_by = $admin->id;
        $orderToRestore->saveQuietly();
        $orderToRestore->delete();

        $orderToForceDelete = Order::create([
            'order_number' => 'TRASH-FORCE-' . uniqid(),
            'customer_name' => 'Force Delete Client',
            'customer_email' => 'forcedelete@example.com',
            'customer_phone' => '0622222222',
            'shipping_address' => '123 Test Street',
            'shipping_city' => 'Casablanca',
            'shipping_state' => 'Casablanca-Settat',
            'shipping_zip' => '20000',
            'shipping_country' => 'MA',
            'subtotal' => 300,
            'total' => 300,
            'status' => 'cancelled',
            'stock_deducted' => false,
        ]);
        $orderToForceDelete->delete();

        // Admin views trash and can inspect a trashed order's details
        $this->actingAs($admin)
            ->get(route('orders.trash'))
            ->assertOk()
            ->assertSee($orderToRestore->order_number)
            ->assertSee($orderToForceDelete->order_number)
            ->assertSee(route('orders.show', $orderToRestore->id));

        $this->actingAs($admin)
            ->get(route('orders.show', $orderToRestore->id))
            ->assertOk()
            ->assertSee($orderToRestore->order_number)
            ->assertSee('Cette commande est dans la corbeille');

        // Admin restores first order
        $this->actingAs($admin)
            ->post(route('orders.restore', $orderToRestore->id))
            ->assertRedirect(route('orders.trash'));

        $restored = Order::find($orderToRestore->id);
        $this->assertNotNull($restored);
        $this->assertNull($restored->deleted_at);
        $this->assertNull($restored->deleted_by);

        // Admin permanently deletes second order
        $this->actingAs($admin)
            ->delete(route('orders.force-delete', $orderToForceDelete->id))
            ->assertRedirect(route('orders.trash'));

        $this->assertNull(Order::withTrashed()->find($orderToForceDelete->id));
    }
}
