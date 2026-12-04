<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrderReadyStatusTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeAdmin(): User
    {
        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Admin');

        return $admin;
    }

    protected function makeOrder(User $admin, string $status = 'processing'): Order
    {
        $category = Category::create([
            'name' => 'Cat Ready ' . uniqid(),
            'slug' => 'cat-ready-' . uniqid(),
            'status' => 'active',
        ]);

        $product = Product::create([
            'name' => 'Produit Ready ' . uniqid(),
            'sku' => 'SKU-READY-' . uniqid(),
            'price' => 500.00,
            'stock' => 10,
            'stock_quantity' => 10,
            'status' => 'active',
            'category_id' => $category->id,
        ]);

        $order = Order::create([
            'order_number' => 'ORD-RDY-' . strtoupper(uniqid()),
            'user_id' => $admin->id,
            'created_by' => $admin->id,
            'customer_name' => 'Client Ready Test',
            'customer_email' => 'ready@example.com',
            'customer_phone' => '0612345678',
            'shipping_address' => 'Casablanca',
            'shipping_city' => 'Casablanca',
            'shipping_zip' => '20000',
            'shipping_country' => 'Morocco',
            'status' => $status,
            'payment_status' => 'pending',
            'payment_method' => 'cod',
            'stock_deducted' => false,
            'subtotal' => 500.00,
            'tax' => 0,
            'shipping_cost' => 0,
            'discount' => 0,
            'total' => 500.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'quantity' => 1,
            'price' => 500.00,
            'subtotal' => 500.00,
        ]);

        return $order;
    }

    public function test_order_can_be_updated_to_ready_status_via_quick_status_and_edit_form(): void
    {
        $admin = $this->makeAdmin();
        $order = $this->makeOrder($admin, 'processing');

        // 1. Quick status AJAX update to 'ready'
        $res = $this->actingAs($admin)->postJson(route('orders.quick-status', $order), [
            'status' => 'ready',
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.status', 'ready')
            ->assertJsonPath('order.status_label', 'Prête');

        $this->assertGreaterThanOrEqual(1, (int) $res->json('stats.ready'));
        $this->assertEquals('ready', $order->fresh()->status);

        // 2. Edit form displays 'Prête' right after 'En cours' and saves cleanly
        $editRes = $this->actingAs($admin)->get(route('orders.edit', $order));
        $editRes->assertOk()
            ->assertSeeInOrder(['En préparation (En cours)', 'Prête', 'Expédiée']);

        $updateRes = $this->actingAs($admin)->put(route('orders.update', $order), [
            'status' => 'ready',
            'payment_status' => 'pending',
            'delivery_type' => 'ozon',
        ]);
        $updateRes->assertRedirect(route('orders.show', $order));
        $this->assertEquals('ready', $order->fresh()->status);

        // 3. Orders index filters by 'ready' and renders unique lime theme
        $indexRes = $this->actingAs($admin)->get(route('orders.index', ['status' => 'ready']));
        $indexRes->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('kpi-theme-ready')
            ->assertSee('status-pill-ready')
            ->assertSee('Prête');

        // 4. Order show renders 'Prête' badge and stepper
        $showRes = $this->actingAs($admin)->get(route('orders.show', $order));
        $showRes->assertOk()
            ->assertSee('status-pill-ready')
            ->assertSee('order-hero-accent-ready')
            ->assertSee('Prête');
    }

    public function test_pos_order_accepts_ready_status(): void
    {
        $admin = $this->makeAdmin();
        $category = Category::create([
            'name' => 'Cat POS Ready ' . uniqid(),
            'slug' => 'cat-pos-ready-' . uniqid(),
            'status' => 'active',
        ]);
        $product = Product::create([
            'name' => 'Produit POS Ready ' . uniqid(),
            'sku' => 'SKU-POS-RDY-' . uniqid(),
            'price' => 300.00,
            'stock' => 5,
            'stock_quantity' => 5,
            'status' => 'active',
            'category_id' => $category->id,
        ]);

        $res = $this->actingAs($admin)->postJson(route('pos.order'), [
            'customer_name' => 'Client POS Prête',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'status' => 'ready',
            'delivery_type' => 'store',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'price' => 300.00,
                ],
            ],
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.status', 'ready');
    }

    public function test_en_traitement_status_works_across_orders_and_pos(): void
    {
        $admin = $this->makeAdmin();
        $order = $this->makeOrder($admin, 'pending');

        // 1. Quick status AJAX update to 'en_traitement'
        $res = $this->actingAs($admin)->postJson(route('orders.quick-status', $order), [
            'status' => 'en_traitement',
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.status', 'en_traitement')
            ->assertJsonPath('order.status_label', 'En Traitement');

        $this->assertGreaterThanOrEqual(1, (int) $res->json('stats.en_traitement'));
        $this->assertEquals('en_traitement', $order->fresh()->status);

        // 2. Edit form lists 'En Traitement' right after 'En attente'
        $this->actingAs($admin)->get(route('orders.edit', $order))
            ->assertOk()
            ->assertSeeInOrder(['En attente', 'En Traitement', 'Sur Commande']);

        // 3. Orders index filters by 'en_traitement' and renders #ffc708 theme
        $this->actingAs($admin)->get(route('orders.index', ['status' => 'en_traitement']))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('kpi-theme-en-traitement')
            ->assertSee('status-pill-en_traitement')
            ->assertSee('En Traitement');

        // 4. Order show renders 'En Traitement' badge and hero accent
        $this->actingAs($admin)->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('status-pill-en_traitement')
            ->assertSee('order-hero-accent-en_traitement')
            ->assertSee('En Traitement');
    }
}
