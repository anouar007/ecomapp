<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrderItemEditingTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeAdmin(): User
    {
        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Admin');

        return $admin;
    }

    protected function makeTrackedProduct(string $name, float $price, int $stock, ?Store $store = null): Product
    {
        $product = Product::factory()->create([
            'name' => $name,
            'sku' => 'SKU-' . strtoupper(uniqid()),
            'price' => $price,
            'sale_price' => null,
            'stock' => $stock,
            'stock_quantity' => $stock,
            'status' => 'active',
            'track_inventory' => true,
            'force_in_stock' => false,
        ]);

        if ($store) {
            ProductStock::create([
                'product_id' => $product->id,
                'store_id' => $store->id,
                'quantity' => $stock,
                'min_quantity' => 2,
            ]);
        }

        return $product;
    }

    public function test_edit_page_renders_interactive_items_editor_for_website_and_pos_orders(): void
    {
        $admin = $this->makeAdmin();
        $product = $this->makeTrackedProduct('Canon EOS R6 Test', 1500.00, 10);

        $webOrder = Order::create([
            'order_number' => 'ORD-WEDIT-' . strtoupper(uniqid()),
            'customer_name' => 'Website Edit Customer',
            'customer_email' => 'wedit@example.test',
            'shipping_address' => '15 Rue Atlas',
            'shipping_city' => 'Casablanca',
            'shipping_zip' => '20000',
            'shipping_country' => 'Morocco',
            'subtotal' => 1250.00,
            'tax' => 250.00,
            'shipping_cost' => 40.00,
            'discount' => 0,
            'total' => 1540.00,
            'tax_mode' => 'ttc',
            'delivery_type' => 'ozon',
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'cod',
        ]);
        OrderItem::create([
            'order_id' => $webOrder->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'price' => 1500.00,
            'quantity' => 1,
            'subtotal' => 1500.00,
        ]);

        $posOrder = Order::create([
            'order_number' => 'POS-PEDIT-' . strtoupper(uniqid()),
            'customer_name' => 'POS Edit Customer',
            'shipping_address' => 'Vente en boutique (POS)',
            'shipping_city' => 'En boutique',
            'shipping_zip' => '00000',
            'shipping_country' => 'Morocco',
            'subtotal' => 1500.00,
            'tax' => 0,
            'shipping_cost' => 0,
            'discount' => 0,
            'total' => 1500.00,
            'paid_amount' => 1500.00,
            'remaining_amount' => 0,
            'tax_mode' => 'ht',
            'delivery_type' => 'store',
            'status' => 'delivered',
            'stock_deducted' => true,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'notes' => 'Vente POS',
        ]);
        OrderItem::create([
            'order_id' => $posOrder->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'price' => 1500.00,
            'quantity' => 1,
            'subtotal' => 1500.00,
        ]);

        $this->actingAs($admin)->get(route('orders.edit', $webOrder))
            ->assertOk()
            ->assertSee('name="items_sync"', false)
            ->assertSee('Ajouter un produit')
            ->assertSee('Changer produit')
            ->assertSee($product->name);

        $this->actingAs($admin)->get(route('orders.edit', $posOrder))
            ->assertOk()
            ->assertSee('name="items_sync"', false)
            ->assertSee('Ajouter un produit')
            ->assertSee('Changer produit')
            ->assertSee($product->name);
    }

    public function test_update_website_order_adds_edits_prices_changes_and_deletes_products_and_syncs_invoice(): void
    {
        $admin = $this->makeAdmin();
        $store = Store::create([
            'name' => 'Magasin Web Test ' . uniqid(),
            'code' => 'MWT-' . strtoupper(substr(uniqid(), -4)),
            'type' => 'store',
            'is_active' => true,
        ]);

        $prodA = $this->makeTrackedProduct('Sony FX30 Body', 500.00, 10, $store);
        $prodB = $this->makeTrackedProduct('Rode Wireless Mic', 200.00, 10, $store);
        $prodC = $this->makeTrackedProduct('SanDisk 128GB SD', 300.00, 10, $store);
        $prodD = $this->makeTrackedProduct('SmallRig Cage', 350.00, 10, $store);

        $webOrder = Order::create([
            'order_number' => 'ORD-WSYNC-' . strtoupper(uniqid()),
            'customer_name' => 'Website Sync Client',
            'customer_email' => 'wsync@example.test',
            'shipping_address' => '22 Bd Anfa',
            'shipping_city' => 'Casablanca',
            'shipping_zip' => '20000',
            'shipping_country' => 'Morocco',
            'subtotal' => 750.00,
            'tax' => 150.00,
            'shipping_cost' => 40.00,
            'discount' => 0,
            'total' => 940.00,
            'tax_mode' => 'ht',
            'delivery_type' => 'ozon',
            'status' => 'pending',
            'stock_deducted' => false,
            'payment_status' => 'pending',
            'payment_method' => 'cod',
        ]);

        $itemA = OrderItem::create([
            'order_id' => $webOrder->id,
            'product_id' => $prodA->id,
            'store_id' => $store->id,
            'product_name' => $prodA->name,
            'product_sku' => $prodA->sku,
            'price' => 500.00,
            'quantity' => 1,
            'subtotal' => 500.00,
        ]);
        $itemB = OrderItem::create([
            'order_id' => $webOrder->id,
            'product_id' => $prodB->id,
            'store_id' => $store->id,
            'product_name' => $prodB->name,
            'product_sku' => $prodB->sku,
            'price' => 200.00,
            'quantity' => 2,
            'subtotal' => 400.00,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'FAC-WSYNC-' . strtoupper(uniqid()),
            'type' => 'invoice',
            'order_id' => $webOrder->id,
            'customer_name' => $webOrder->customer_name,
            'subtotal' => 750.00,
            'tax_amount' => 150.00,
            'tax_rate' => 20,
            'shipping_cost' => 40.00,
            'discount_amount' => 0,
            'total_amount' => 940.00,
            'payment_status' => 'unpaid',
            'issued_at' => now(),
            'created_by' => $admin->id,
        ]);
        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'product_id' => $prodA->id,
            'product_name' => $prodA->name,
            'product_sku' => $prodA->sku,
            'quantity' => 1,
            'unit_price' => 500.00,
            'total_price' => 500.00,
        ]);
        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'product_id' => $prodB->id,
            'product_name' => $prodB->name,
            'product_sku' => $prodB->sku,
            'quantity' => 2,
            'unit_price' => 200.00,
            'total_price' => 400.00,
        ]);

        // Step 1: While pending, edit Prod A price (500 -> 450) & qty (1 -> 2), delete Prod B, add Prod C (x1 @ 300)
        $this->actingAs($admin)->put(route('orders.update', $webOrder), [
            'status' => 'processing',
            'payment_status' => 'pending',
            'tax_mode' => 'ht',
            'delivery_type' => 'ozon',
            'shipping_cost' => 40.00,
            'payment_method' => 'cod',
            'items_sync' => 1,
            'items' => [
                [
                    'id' => $itemA->id,
                    'product_id' => $prodA->id,
                    'store_id' => $store->id,
                    'price' => 450.00,
                    'quantity' => 2,
                ],
                [
                    'id' => '',
                    'product_id' => $prodC->id,
                    'store_id' => $store->id,
                    'price' => 300.00,
                    'quantity' => 1,
                ],
            ],
        ])->assertRedirect(route('orders.show', $webOrder));

        $webOrder->refresh()->load('items');
        $this->assertCount(2, $webOrder->items);
        $this->assertNull(OrderItem::find($itemB->id));
        $this->assertEquals(1240.00, (float) $webOrder->total); // (450*2 + 300*1) + 40 shipping
        $this->assertFalse($webOrder->stock_deducted);
        $this->assertSame(10, (int) $prodA->fresh()->stock);

        // Linked invoice items & total are synchronized
        $invoice->refresh()->load('items');
        $this->assertCount(2, $invoice->items);
        $this->assertEquals(1240.00, (float) $invoice->total_amount);

        // Step 2: Replace Prod C with Prod D (x1 @ 350) AND transition to delivered -> deducts stock for Prod A (x2) & Prod D (x1)
        $itemC = $webOrder->items->firstWhere('product_id', $prodC->id);
        $this->actingAs($admin)->put(route('orders.update', $webOrder), [
            'status' => 'delivered',
            'payment_status' => 'paid',
            'tax_mode' => 'ht',
            'delivery_type' => 'ozon',
            'shipping_cost' => 40.00,
            'payment_method' => 'cod',
            'items_sync' => 1,
            'items' => [
                [
                    'id' => $itemA->id,
                    'product_id' => $prodA->id,
                    'store_id' => $store->id,
                    'price' => 450.00,
                    'quantity' => 2,
                ],
                [
                    'id' => $itemC->id,
                    'product_id' => $prodD->id,
                    'store_id' => $store->id,
                    'price' => 350.00,
                    'quantity' => 1,
                ],
            ],
        ])->assertRedirect(route('orders.show', $webOrder));

        $webOrder->refresh();
        $this->assertTrue($webOrder->stock_deducted);
        $this->assertEquals(1290.00, (float) $webOrder->total);
        $this->assertSame(8, (int) $prodA->fresh()->stock);
        $this->assertSame(10, (int) $prodC->fresh()->stock);
        $this->assertSame(9, (int) $prodD->fresh()->stock);
        $this->assertSame(8, (int) ProductStock::where('product_id', $prodA->id)->where('store_id', $store->id)->value('quantity'));
        $this->assertSame(9, (int) ProductStock::where('product_id', $prodD->id)->where('store_id', $store->id)->value('quantity'));
    }

    public function test_update_delivered_pos_order_adjusts_stock_deltas_and_partial_payment_balances(): void
    {
        $admin = $this->makeAdmin();
        $store = Store::create([
            'name' => 'Boutique POS Test ' . uniqid(),
            'code' => 'BPT-' . strtoupper(substr(uniqid(), -4)),
            'type' => 'store',
            'is_active' => true,
        ]);

        // Prod A has 0 remaining stock (already sold out after POS sale), Prod B has 4 remaining, Prod C has 10, Prod D has 6
        $prodA = $this->makeTrackedProduct('Godox AD200 Pro', 500.00, 0, $store);
        $prodB = $this->makeTrackedProduct('Tripod Pro', 200.00, 4, $store);
        $prodC = $this->makeTrackedProduct('Softbox 80cm', 100.00, 10, $store);
        $prodD = $this->makeTrackedProduct('Reflector 5in1', 250.00, 6, $store);

        $posOrder = Order::create([
            'order_number' => 'POS-PSYNC-' . strtoupper(uniqid()),
            'customer_name' => 'Client POS Boutique',
            'shipping_address' => 'Vente en boutique (POS)',
            'shipping_city' => 'En boutique',
            'shipping_zip' => '00000',
            'shipping_country' => 'Morocco',
            'subtotal' => 1200.00,
            'tax' => 0,
            'shipping_cost' => 0,
            'discount' => 0,
            'total' => 1200.00,
            'paid_amount' => 400.00,
            'remaining_amount' => 800.00,
            'tax_mode' => 'ht',
            'delivery_type' => 'store',
            'status' => 'delivered',
            'stock_deducted' => true,
            'payment_status' => 'partial',
            'payment_method' => 'cash',
            'notes' => 'Vente POS',
        ]);

        $itemA = OrderItem::create([
            'order_id' => $posOrder->id,
            'product_id' => $prodA->id,
            'store_id' => $store->id,
            'product_name' => $prodA->name,
            'product_sku' => $prodA->sku,
            'price' => 500.00,
            'quantity' => 2,
            'subtotal' => 1000.00,
        ]);
        $itemB = OrderItem::create([
            'order_id' => $posOrder->id,
            'product_id' => $prodB->id,
            'store_id' => $store->id,
            'product_name' => $prodB->name,
            'product_sku' => $prodB->sku,
            'price' => 200.00,
            'quantity' => 1,
            'subtotal' => 200.00,
        ]);

        // Edit Prod A price (500 -> 450, qty stays 2 even with 0 remaining stock!), delete Prod B (restores +1 -> 5), add Prod C (x3 @ 100 -> deducts 3 -> 7)
        $this->actingAs($admin)->put(route('orders.update', $posOrder), [
            'status' => 'delivered',
            'payment_status' => 'partial',
            'paid_amount' => 400.00,
            'tax_mode' => 'ht',
            'delivery_type' => 'store',
            'shipping_cost' => 0,
            'payment_method' => 'cash',
            'notes' => 'Vente POS modifiée',
            'items_sync' => 1,
            'items' => [
                [
                    'id' => $itemA->id,
                    'product_id' => $prodA->id,
                    'store_id' => $store->id,
                    'price' => 450.00,
                    'quantity' => 2,
                ],
                [
                    'id' => '',
                    'product_id' => $prodC->id,
                    'store_id' => $store->id,
                    'price' => 100.00,
                    'quantity' => 3,
                ],
            ],
        ])->assertRedirect(route('orders.show', $posOrder));

        $posOrder->refresh()->load('items');
        $this->assertCount(2, $posOrder->items);
        $this->assertEquals(1200.00, (float) $posOrder->total); // (450*2) + (100*3) = 1200
        $this->assertEquals(400.00, (float) $posOrder->paid_amount);
        $this->assertEquals(800.00, (float) $posOrder->remaining_amount);

        // Stock assertions: Prod A untouched (0), Prod B restored (4 -> 5), Prod C deducted (10 -> 7)
        $this->assertSame(0, (int) $prodA->fresh()->stock);
        $this->assertSame(5, (int) $prodB->fresh()->stock);
        $this->assertSame(7, (int) $prodC->fresh()->stock);
        $this->assertSame(5, (int) ProductStock::where('product_id', $prodB->id)->where('store_id', $store->id)->value('quantity'));
        $this->assertSame(7, (int) ProductStock::where('product_id', $prodC->id)->where('store_id', $store->id)->value('quantity'));

        // Now replace Prod C (x3) with Prod D (x1 @ 250) -> restores Prod C (+3 -> 10), deducts Prod D (-1 -> 5)
        $itemC = $posOrder->items->firstWhere('product_id', $prodC->id);
        $this->actingAs($admin)->put(route('orders.update', $posOrder), [
            'status' => 'delivered',
            'payment_status' => 'partial',
            'paid_amount' => 400.00,
            'tax_mode' => 'ht',
            'delivery_type' => 'store',
            'shipping_cost' => 0,
            'payment_method' => 'cash',
            'notes' => 'Vente POS modifiée',
            'items_sync' => 1,
            'items' => [
                [
                    'id' => $itemA->id,
                    'product_id' => $prodA->id,
                    'store_id' => $store->id,
                    'price' => 450.00,
                    'quantity' => 2,
                ],
                [
                    'id' => $itemC->id,
                    'product_id' => $prodD->id,
                    'store_id' => $store->id,
                    'price' => 250.00,
                    'quantity' => 1,
                ],
            ],
        ])->assertRedirect(route('orders.show', $posOrder));

        $posOrder->refresh();
        $this->assertEquals(1150.00, (float) $posOrder->total); // 900 + 250
        $this->assertEquals(750.00, (float) $posOrder->remaining_amount); // 1150 - 400
        $this->assertSame(10, (int) $prodC->fresh()->stock);
        $this->assertSame(5, (int) $prodD->fresh()->stock);
    }

    public function test_direct_ajax_item_endpoints_add_update_price_and_delete_with_last_item_guard(): void
    {
        $admin = $this->makeAdmin();
        $store = Store::create([
            'name' => 'Dépôt Direct Test ' . uniqid(),
            'code' => 'DDT-' . strtoupper(substr(uniqid(), -4)),
            'type' => 'warehouse',
            'is_active' => true,
        ]);

        $prod1 = $this->makeTrackedProduct('DJI Mic 2', 400.00, 8, $store);
        $prod2 = $this->makeTrackedProduct('DJI Osmo Pocket 3', 600.00, 5, $store);

        $posOrder = Order::create([
            'order_number' => 'POS-AJAX-' . strtoupper(uniqid()),
            'customer_name' => 'AJAX POS Client',
            'shipping_address' => 'Vente en boutique (POS)',
            'shipping_city' => 'Casablanca',
            'shipping_zip' => '00000',
            'shipping_country' => 'Morocco',
            'subtotal' => 400.00,
            'tax' => 0,
            'shipping_cost' => 0,
            'discount' => 0,
            'total' => 400.00,
            'paid_amount' => 400.00,
            'remaining_amount' => 0,
            'tax_mode' => 'ht',
            'delivery_type' => 'store',
            'status' => 'delivered',
            'stock_deducted' => true,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'notes' => 'Vente POS',
        ]);

        $item1 = OrderItem::create([
            'order_id' => $posOrder->id,
            'product_id' => $prod1->id,
            'store_id' => $store->id,
            'product_name' => $prod1->name,
            'product_sku' => $prod1->sku,
            'price' => 400.00,
            'quantity' => 1,
            'subtotal' => 400.00,
        ]);

        // Cannot delete the sole item on an order
        $this->actingAs($admin)
            ->deleteJson(route('orders.items.destroy', [$posOrder, $item1]))
            ->assertStatus(422);

        // Add Prod 2 (x2 @ 550 custom price)
        $addRes = $this->actingAs($admin)->postJson(route('orders.items.add', $posOrder), [
            'product_id' => $prod2->id,
            'store_id' => $store->id,
            'quantity' => 2,
            'price' => 550.00,
        ]);
        $addRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.total', 1500);
        $this->assertSame(3, (int) $prod2->fresh()->stock);

        $addedItemId = (int) $addRes->json('item.id');
        $addedItem = OrderItem::findOrFail($addedItemId);

        // Update price & quantity on Prod 1 (400 -> 350, qty 1 -> 2, deducts +1 from prod1: 8 -> 7)
        $this->actingAs($admin)->patchJson(route('orders.items.update', [$posOrder, $item1]), [
            'price' => 350.00,
            'quantity' => 2,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.total', 1800); // (350*2) + (550*2)
        $this->assertSame(7, (int) $prod1->fresh()->stock);

        // Delete addedItem (Prod 2 x2) -> restores +2 stock back to 5 and recalculates total to 700
        $this->actingAs($admin)
            ->deleteJson(route('orders.items.destroy', [$posOrder, $addedItem]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.total', 700);
        $this->assertSame(5, (int) $prod2->fresh()->stock);
    }

    public function test_edited_orders_show_modifiee_badge_and_support_edited_filter_on_orders_lists(): void
    {
        $admin = $this->makeAdmin();
        $tag = 'EDTAG' . strtoupper(uniqid());
        $product = $this->makeTrackedProduct('Tamron 28-75mm G2', 900.00, 10);

        $uneditedWeb = Order::create([
            'order_number' => 'ORD-UNED-' . strtoupper(uniqid()),
            'customer_name' => "Unedited Web {$tag}",
            'customer_email' => 'uned@example.test',
            'shipping_address' => '10 Rue Atlas',
            'shipping_city' => 'Rabat',
            'shipping_zip' => '10000',
            'shipping_country' => 'Morocco',
            'subtotal' => 750.00,
            'tax' => 150.00,
            'shipping_cost' => 0,
            'discount' => 0,
            'total' => 900.00,
            'tax_mode' => 'ht',
            'delivery_type' => 'ozon',
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'cod',
        ]);
        OrderItem::create([
            'order_id' => $uneditedWeb->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'price' => 900.00,
            'quantity' => 1,
            'subtotal' => 900.00,
        ]);

        $editedWeb = Order::create([
            'order_number' => 'ORD-EDIT-' . strtoupper(uniqid()),
            'customer_name' => "Edited Web {$tag}",
            'customer_email' => 'editweb@example.test',
            'shipping_address' => '20 Rue Atlas',
            'shipping_city' => 'Rabat',
            'shipping_zip' => '10000',
            'shipping_country' => 'Morocco',
            'subtotal' => 750.00,
            'tax' => 150.00,
            'shipping_cost' => 0,
            'discount' => 0,
            'total' => 900.00,
            'tax_mode' => 'ht',
            'delivery_type' => 'ozon',
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'cod',
        ]);
        $editedWebItem = OrderItem::create([
            'order_id' => $editedWeb->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'price' => 900.00,
            'quantity' => 1,
            'subtotal' => 900.00,
        ]);

        $editedPos = Order::create([
            'order_number' => 'POS-EDIT-' . strtoupper(uniqid()),
            'customer_name' => "Edited POS {$tag}",
            'shipping_address' => 'Vente en boutique (POS)',
            'shipping_city' => 'Casablanca',
            'shipping_zip' => '00000',
            'shipping_country' => 'Morocco',
            'subtotal' => 900.00,
            'tax' => 0,
            'shipping_cost' => 0,
            'discount' => 0,
            'total' => 900.00,
            'paid_amount' => 900.00,
            'remaining_amount' => 0,
            'tax_mode' => 'ht',
            'delivery_type' => 'store',
            'status' => 'delivered',
            'stock_deducted' => true,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'notes' => 'Vente POS',
        ]);
        $editedPosItem = OrderItem::create([
            'order_id' => $editedPos->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'price' => 900.00,
            'quantity' => 1,
            'subtotal' => 900.00,
        ]);

        // Routine quick-status transition alone does NOT mark uneditedWeb as edited
        $this->actingAs($admin)->postJson(route('orders.quick-status', $uneditedWeb), [
            'status' => 'processing',
            'channel' => 'website',
        ])->assertOk();
        $this->assertFalse((bool) $uneditedWeb->fresh()->is_edited);

        // Before editing items, orders list shows NO order-edited-pill for these orders
        $beforeHtml = $this->actingAs($admin)->get(route('orders.all', ['search' => $tag]))->assertOk()->getContent();
        $this->assertStringNotContainsString('order-edited-pill', $beforeHtml);

        // Edit price on Website order via Edit form, and edit price on POS order via item endpoint
        $this->actingAs($admin)->put(route('orders.update', $editedWeb), [
            'status' => 'pending',
            'payment_status' => 'pending',
            'tax_mode' => 'ht',
            'delivery_type' => 'ozon',
            'shipping_cost' => 0,
            'payment_method' => 'cod',
            'items_sync' => 1,
            'items' => [[
                'id' => $editedWebItem->id,
                'product_id' => $product->id,
                'price' => 820.00,
                'quantity' => 1,
            ]],
        ])->assertRedirect(route('orders.show', $editedWeb));

        $this->actingAs($admin)->patchJson(route('orders.items.update', [$editedPos, $editedPosItem]), [
            'price' => 850.00,
            'quantity' => 1,
        ])->assertOk();

        $editedWeb->refresh();
        $editedPos->refresh();
        $this->assertTrue($editedWeb->is_edited);
        $this->assertTrue($editedPos->is_edited);
        $this->assertSame($admin->id, $editedWeb->edited_by);
        $this->assertSame($admin->id, $editedPos->edited_by);
        $this->assertNotNull($editedWeb->edited_at);

        // Website orders list shows Modifiée badge on editedWeb, NOT on uneditedWeb
        $webListHtml = $this->actingAs($admin)->get(route('orders.index', ['search' => $tag]))->assertOk()->getContent();
        $this->assertStringContainsString('order-edited-pill', $webListHtml);
        $this->assertStringContainsString('Modifiée', $webListHtml);

        // POS orders list shows Modifiée badge on editedPos
        $posListHtml = $this->actingAs($admin)->get(route('orders.pos', ['search' => $tag]))->assertOk()->getContent();
        $this->assertStringContainsString('order-edited-pill', $posListHtml);

        // Filter ?edited=1 returns only edited orders and excludes uneditedWeb
        $this->actingAs($admin)->get(route('orders.all', ['search' => $tag, 'edited' => 1]))
            ->assertOk()
            ->assertSee($editedWeb->order_number)
            ->assertSee($editedPos->order_number)
            ->assertDontSee($uneditedWeb->order_number);
    }
}
