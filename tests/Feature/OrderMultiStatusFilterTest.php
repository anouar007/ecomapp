<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrderMultiStatusFilterTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'manage_orders', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'view_orders', 'guard_name' => 'web']);
    }

    public function test_orders_can_be_filtered_by_multiple_statuses(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $admin->givePermissionTo(['manage_orders', 'view_orders']);

        $common = [
            'customer_name' => 'Multi Status Client',
            'customer_email' => 'multi@example.com',
            'customer_phone' => '0612345678',
            'shipping_address' => '123 Test St',
            'shipping_city' => 'Casablanca',
            'shipping_state' => 'Casablanca-Settat',
            'shipping_zip' => '20000',
            'shipping_country' => 'MA',
            'subtotal' => 100,
            'total' => 100,
            'stock_deducted' => false,
        ];

        $pendingOrder = Order::create(array_merge($common, [
            'order_number' => 'MULTI-PEND-' . uniqid(),
            'status' => 'pending',
        ]));

        $retourOrder = Order::create(array_merge($common, [
            'order_number' => 'MULTI-RET-' . uniqid(),
            'status' => 'retour',
            'retour_reason' => 'Test retour',
        ]));

        $deliveredOrder = Order::create(array_merge($common, [
            'order_number' => 'MULTI-DEL-' . uniqid(),
            'status' => 'delivered',
        ]));

        // Filter by array status[]=pending&status[]=retour
        $resp = $this->actingAs($admin)->get(route('orders.all', [
            'status' => ['pending', 'retour'],
        ]));

        $resp->assertOk();
        $resp->assertSee($pendingOrder->order_number);
        $resp->assertSee($retourOrder->order_number);
        $resp->assertDontSee($deliveredOrder->order_number);
        $resp->assertSee('2 statuts sélectionnés');

        // Also works with comma-separated status=pending,delivered
        $commaResp = $this->actingAs($admin)->get(route('orders.all', [
            'status' => 'pending,delivered',
        ]));
        $commaResp->assertOk();
        $commaResp->assertSee($pendingOrder->order_number);
        $commaResp->assertSee($deliveredOrder->order_number);
        $commaResp->assertDontSee($retourOrder->order_number);
    }
}
