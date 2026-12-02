<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerTransaction;
use App\Models\InventoryMovement;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\ProductVariant;
use App\Models\ProductVariantStock;
use App\Models\StockAlert;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosTerminalTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeAdmin(): User
    {
        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Admin');

        return $admin;
    }

    public function test_pos_index_search_and_order_checkout_with_receipt_work(): void
    {
        $admin = $this->makeAdmin();

        $store = Store::firstOrCreate(
            ['code' => 'POS-TEST-STORE'],
            ['name' => 'Dépôt POS Test', 'is_active' => true, 'is_default' => false, 'sort_order' => 99]
        );

        $product = Product::create([
            'name' => 'PosTestCameraUnique',
            'slug' => 'pos-test-camera-unique-' . uniqid(),
            'sku' => 'POS-SKU-' . uniqid(),
            'price' => 1500,
            'stock' => 10,
            'stock_quantity' => 10,
            'status' => 'active',
        ]);

        ProductStock::create([
            'product_id' => $product->id,
            'store_id' => $store->id,
            'quantity' => 10,
        ]);

        // 1. POS terminal page renders cleanly without duplicate top-level const declarations or pre-selected payment/delivery/status
        $indexRes = $this->actingAs($admin)->get(route('pos.index'));
        $indexRes->assertStatus(200)
            ->assertSee('Caisse POS')
            ->assertSee('id="paymentMethod" value=""', false)
            ->assertSee('id="paymentStatus" value=""', false)
            ->assertSee('id="orderStatus" value=""', false)
            ->assertSee('id="orderDeliveryType" value=""', false)
            ->assertDontSee('const HELD_STORAGE_KEY');

        // 2. POS product search returns product & store stock
        $this->actingAs($admin)
            ->getJson(route('pos.search', ['query' => 'PosTestCameraUnique', 'store_id' => $store->id]))
            ->assertStatus(200)
            ->assertJsonFragment([
                'id' => $product->id,
                'stock' => 10,
            ]);

        // 3. POS cash checkout creates order, deducts store & global stock, and returns receipt URL
        $orderRes = $this->actingAs($admin)
            ->postJson(route('pos.order'), [
                'customer_name' => 'Client POS Test',
                'customer_phone' => '0611223344',
                'customer_city' => 'Casablanca',
                'save_customer' => true,
                'store_id' => $store->id,
                'payment_method' => 'cash',
                'payment_status' => 'paid',
                'status' => 'delivered',
                'delivery_type' => 'store',
                'amount_received' => 3000,
                'discount_amount' => 10,
                'discount_type' => 'percent',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 2,
                        'price' => 1500,
                        'discount_amount' => 0,
                        'discount_type' => 'percent',
                    ],
                ],
            ]);

        $orderRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.total', 2700);

        $orderId = $orderRes->json('order.id');
        $this->assertNotNull($orderId);

        $this->assertSame(8, (int) $product->fresh()->stock);
        $this->assertSame(8, (int) ProductStock::where('product_id', $product->id)->where('store_id', $store->id)->value('quantity'));
        $this->assertTrue(Customer::where('phone', '0611223344')->exists());

        // 4. Receipt 80mm renders cleanly
        $this->actingAs($admin)
            ->get(route('pos.receipt', $orderId))
            ->assertStatus(200)
            ->assertSee('PosTestCameraUnique');
    }

    public function test_pos_shows_out_of_stock_products_and_quick_restocks_into_store_for_immediate_checkout(): void
    {
        $admin = $this->makeAdmin();

        $store = Store::firstOrCreate(
            ['code' => 'POS-RESTOCK-ST'],
            ['name' => 'Dépôt Quick Restock', 'is_active' => true, 'is_default' => true, 'sort_order' => 1]
        );

        $outProduct = Product::create([
            'name' => 'PosOutOfStockLensUnique',
            'slug' => 'pos-out-of-stock-lens-' . uniqid(),
            'sku' => 'POS-OOS-' . uniqid(),
            'price' => 2200,
            'stock' => 0,
            'stock_quantity' => 0,
            'low_stock_threshold' => 2,
            'track_inventory' => true,
            'status' => 'active',
        ]);

        StockAlert::create([
            'product_id' => $outProduct->id,
            'alert_type' => 'out_of_stock',
            'threshold_value' => 0,
            'current_stock' => 0,
            'triggered_at' => now(),
        ]);

        // 1. POS page includes quick-restock controls & stock filter
        $this->actingAs($admin)
            ->get(route('pos.index'))
            ->assertStatus(200)
            ->assertSee('id="stockFilter"', false)
            ->assertSee('En rupture (0)')
            ->assertSee('openPosQuickRestock');

        // 2. POS search shows out-of-stock products in both 'all' and 'out_of_stock' views
        $this->actingAs($admin)
            ->getJson(route('pos.search', ['query' => 'PosOutOfStockLensUnique', 'stock_filter' => 'all']))
            ->assertStatus(200)
            ->assertJsonFragment([
                'id' => $outProduct->id,
                'stock' => 0,
            ]);

        $this->actingAs($admin)
            ->getJson(route('pos.search', ['query' => 'PosOutOfStockLensUnique', 'stock_filter' => 'out_of_stock']))
            ->assertStatus(200)
            ->assertJsonFragment([
                'id' => $outProduct->id,
                'stock' => 0,
            ]);

        // 3. Quick restock from POS adds quantity into selected store, logs movement, clears out_of_stock alert, and returns sellable product
        $restockRes = $this->actingAs($admin)
            ->postJson(route('pos.quick-restock'), [
                'product_id' => $outProduct->id,
                'quantity' => 5,
                'store_id' => $store->id,
                'active_store_id' => $store->id,
            ]);

        $restockRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('store_id', $store->id)
            ->assertJsonPath('added_quantity', 5)
            ->assertJsonPath('product.id', $outProduct->id)
            ->assertJsonPath('product.stock', 5)
            ->assertJsonPath('product.global_stock', 5);

        $this->assertSame(5, (int) $outProduct->fresh()->stock);
        $this->assertSame(5, (int) ProductStock::where('product_id', $outProduct->id)->where('store_id', $store->id)->value('quantity'));
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $outProduct->id,
            'type' => 'in',
            'quantity' => 5,
            'reference_type' => 'pos_restock',
            'to_location_id' => $store->id,
        ]);
        $this->assertNotNull(StockAlert::where('product_id', $outProduct->id)->where('alert_type', 'out_of_stock')->value('acknowledged_at'));

        // 4. Cashier can immediately sell the restocked product via POS checkout
        $orderRes = $this->actingAs($admin)
            ->postJson(route('pos.order'), [
                'customer_name' => 'Client Après Restock',
                'store_id' => $store->id,
                'payment_method' => 'cash',
                'payment_status' => 'paid',
                'status' => 'delivered',
                'delivery_type' => 'store',
                'items' => [
                    [
                        'product_id' => $outProduct->id,
                        'quantity' => 2,
                        'price' => 2200,
                    ],
                ],
            ]);

        $orderRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.total', 4400);

        $this->assertSame(3, (int) $outProduct->fresh()->stock);
        $this->assertSame(3, (int) ProductStock::where('product_id', $outProduct->id)->where('store_id', $store->id)->value('quantity'));
    }

    public function test_pos_supports_cheque_and_cod_and_uploads_payment_attachments(): void
    {
        Storage::fake('public');
        $admin = $this->makeAdmin();

        $store = Store::firstOrCreate(
            ['code' => 'POS-DOCS-ST'],
            ['name' => 'Dépôt Docs POS', 'is_active' => true, 'is_default' => false, 'sort_order' => 88]
        );

        $product = Product::create([
            'name' => 'PosChequeDocProduct',
            'slug' => 'pos-cheque-doc-product-' . uniqid(),
            'sku' => 'POS-DOC-' . uniqid(),
            'price' => 1200,
            'stock' => 10,
            'stock_quantity' => 10,
            'status' => 'active',
        ]);

        ProductStock::create([
            'product_id' => $product->id,
            'store_id' => $store->id,
            'quantity' => 10,
        ]);

        // 1. POS page exposes compact payment pills for Chèque & COD and file uploader
        $this->actingAs($admin)
            ->get(route('pos.index'))
            ->assertStatus(200)
            ->assertSee('data-method="cheque"', false)
            ->assertSee('data-method="cod"', false)
            ->assertSee('id="posPaymentAttachmentsInput"', false);

        // 2. POS checkout via FormData with payment_method='cheque' + image & PDF documents
        $chequeImg = UploadedFile::fake()->image('cheque_client.jpg', 320, 180);
        $docPdf = UploadedFile::fake()->create('justificatif.pdf', 150, 'application/pdf');

        $chequeRes = $this->actingAs($admin)->post(
            route('pos.order'),
            [
                'customer_name' => 'Client Chèque Test',
                'customer_phone' => '0612345678',
                'store_id' => $store->id,
                'payment_method' => 'cheque',
                'payment_status' => 'paid',
                'status' => 'delivered',
                'delivery_type' => 'store',
                'save_customer' => '0',
                'is_partial_payment' => '0',
                'items' => json_encode([
                    [
                        'product_id' => $product->id,
                        'quantity' => 1,
                        'price' => 1200,
                    ],
                ]),
                'payment_attachments' => [$chequeImg, $docPdf],
            ],
            ['Accept' => 'application/json']
        );

        $chequeRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.payment_method', 'cheque')
            ->assertJsonCount(2, 'order.payment_attachments');

        $chequeOrder = Order::findOrFail($chequeRes->json('order.id'));
        $attachments = $chequeOrder->payment_attachments;
        $this->assertIsArray($attachments);
        $this->assertCount(2, $attachments);
        $this->assertSame('cheque_client.jpg', $attachments[0]['name']);
        $this->assertSame('justificatif.pdf', $attachments[1]['name']);
        Storage::disk('public')->assertExists($attachments[0]['path']);
        Storage::disk('public')->assertExists($attachments[1]['path']);

        // 3. Order show page displays Chèque label & uploaded attachments, receipt displays CHÈQUE
        $this->actingAs($admin)
            ->get(route('orders.show', $chequeOrder))
            ->assertStatus(200)
            ->assertSee('Chèque')
            ->assertSee('cheque_client.jpg')
            ->assertSee('justificatif.pdf');

        $this->actingAs($admin)
            ->get(route('pos.receipt', $chequeOrder))
            ->assertStatus(200)
            ->assertSee('CHÈQUE');

        // 4. POS checkout with payment_method='cod'
        $codRes = $this->actingAs($admin)
            ->postJson(route('pos.order'), [
                'customer_name' => 'Client COD Test',
                'customer_phone' => '0622334455',
                'store_id' => $store->id,
                'payment_method' => 'cod',
                'payment_status' => 'paid',
                'status' => 'delivered',
                'delivery_type' => 'store',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 1,
                        'price' => 1200,
                    ],
                ],
            ]);

        $codRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.payment_method', 'cod');

        $codOrder = Order::findOrFail($codRes->json('order.id'));
        $this->actingAs($admin)
            ->get(route('orders.show', $codOrder))
            ->assertStatus(200)
            ->assertSee('COD (À la livraison)');

        $this->actingAs($admin)
            ->get(route('pos.receipt', $codOrder))
            ->assertStatus(200)
            ->assertSee('COD');
    }

    public function test_pos_partial_payment_and_payment_status_updates_match_orders_workflow(): void
    {
        $admin = $this->makeAdmin();

        $store = Store::firstOrCreate(
            ['code' => 'POS-PARTIAL-ST'],
            ['name' => 'Dépôt Partiel POS', 'is_active' => true, 'is_default' => false, 'sort_order' => 89]
        );

        $product = Product::create([
            'name' => 'PosPartialParityCamera',
            'slug' => 'pos-partial-parity-' . uniqid(),
            'sku' => 'POS-PART-' . uniqid(),
            'price' => 1000,
            'stock' => 20,
            'stock_quantity' => 20,
            'status' => 'active',
        ]);

        ProductStock::create([
            'product_id' => $product->id,
            'store_id' => $store->id,
            'quantity' => 20,
        ]);

        // 1. POS page exposes interactive payment status pill, 25/50/75% presets, and optional due date
        $this->actingAs($admin)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertSee('id="posPaymentStatusPill"', false)
            ->assertSee('Avance', false)
            ->assertSee('setPosPartialPercent(25)', false)
            ->assertSee('setPosPartialPercent(50)', false)
            ->assertSee('setPosPartialPercent(75)', false)
            ->assertSee("Date d'échéance (optionnel)", false);

        // 2. Partial payment with named customer WITHOUT payment_due_date (optional)
        $partialPhone = '0698' . str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $partialRes = $this->actingAs($admin)->postJson(route('pos.order'), [
            'customer_name' => 'Client Partiel Sans Échéance',
            'customer_phone' => $partialPhone,
            'customer_city' => 'Casablanca',
            'store_id' => $store->id,
            'payment_method' => 'cash',
            'delivery_type' => 'store',
            'status' => 'delivered',
            'payment_status' => 'partial',
            'is_partial_payment' => true,
            'paid_amount' => 400.00,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'price' => 1000,
                ],
            ],
        ]);

        $partialRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.payment_status', 'partial')
            ->assertJsonPath('order.payment_status_label', 'Avance')
            ->assertJsonPath('order.paid_amount', 400)
            ->assertJsonPath('order.remaining_amount', 600)
            ->assertJsonPath('order.payment_due_date', null);

        $partialOrder = Order::findOrFail($partialRes->json('order.id'));
        $this->assertSame('partial', $partialOrder->payment_status);
        $this->assertEquals(400.00, (float) $partialOrder->paid_amount);
        $this->assertEquals(600.00, (float) $partialOrder->remaining_amount);
        $this->assertNull($partialOrder->payment_due_date);

        $invoice = Invoice::where('order_id', $partialOrder->id)->first();
        $this->assertNotNull($invoice);
        $this->assertSame('partial', $invoice->payment_status);
        $this->assertNull($invoice->due_date);

        $payment = Payment::where('invoice_id', $invoice->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals(400.00, (float) $payment->amount);

        $customer = Customer::where('phone', $partialPhone)->first();
        $this->assertNotNull($customer);
        $this->assertEquals(600.00, (float) $customer->current_balance);

        $trx = CustomerTransaction::where('order_id', $partialOrder->id)->first();
        $this->assertNotNull($trx);
        $this->assertSame('credit_given', $trx->type);
        $this->assertStringNotContainsString('Échéance', (string) $trx->notes);

        $this->actingAs($admin)
            ->get(route('pos.receipt', $partialOrder))
            ->assertOk()
            ->assertSee('AVANCE')
            ->assertSee('Reste à payer')
            ->assertDontSee('Échéance :');

        // 3. Partial payment on walk-in ("Client de passage") without phone succeeds and creates no fake Customer row
        $walkInCountBefore = Customer::whereRaw("LOWER(name) = 'client de passage'")->count();

        $walkInRes = $this->actingAs($admin)->postJson(route('pos.order'), [
            'customer_name' => 'Client de passage',
            'store_id' => $store->id,
            'payment_method' => 'virement',
            'delivery_type' => 'store',
            'status' => 'delivered',
            'payment_status' => 'partial',
            'is_partial_payment' => true,
            'paid_amount' => 300.00,
            'payment_due_date' => '2026-12-20',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'price' => 1000,
                ],
            ],
        ]);

        $walkInRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.payment_status', 'partial')
            ->assertJsonPath('order.paid_amount', 300)
            ->assertJsonPath('order.remaining_amount', 700)
            ->assertJsonPath('order.payment_due_date', '20/12/2026');

        $walkInOrder = Order::findOrFail($walkInRes->json('order.id'));
        $this->assertSame('partial', $walkInOrder->payment_status);
        $this->assertDatabaseHas('invoices', [
            'order_id' => $walkInOrder->id,
            'payment_status' => 'partial',
        ]);
        $this->assertSame(
            $walkInCountBefore,
            Customer::whereRaw("LOWER(name) = 'client de passage'")->count()
        );

        // 4. payment_status = 'pending' sets pending order with 0 paid & 0 remaining
        $pendingRes = $this->actingAs($admin)->postJson(route('pos.order'), [
            'customer_name' => 'Client Attente POS',
            'store_id' => $store->id,
            'payment_method' => 'cash',
            'delivery_type' => 'store',
            'status' => 'delivered',
            'payment_status' => 'pending',
            'is_partial_payment' => false,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'price' => 1000,
                ],
            ],
        ]);

        $pendingRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.payment_status', 'pending')
            ->assertJsonPath('order.payment_status_label', 'En attente')
            ->assertJsonPath('order.paid_amount', 0)
            ->assertJsonPath('order.remaining_amount', 0);

        // 5. Partial payment with paid_amount >= total returns 422
        $invalidPartialRes = $this->actingAs($admin)->postJson(route('pos.order'), [
            'customer_name' => 'Client Trop Payé',
            'store_id' => $store->id,
            'payment_method' => 'cash',
            'delivery_type' => 'store',
            'status' => 'delivered',
            'payment_status' => 'partial',
            'is_partial_payment' => true,
            'paid_amount' => 1000.00,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'price' => 1000,
                ],
            ],
        ]);

        $invalidPartialRes->assertStatus(422)
            ->assertJsonPath('success', false);

        // 6. Quick-status transition from orders page updates both POS Order and POS Invoice to paid
        $this->actingAs($admin)->postJson(route('orders.quick-status', $partialOrder), [
            'payment_status' => 'paid',
            'channel' => 'pos',
        ])->assertOk()
            ->assertJsonPath('order.payment_status', 'paid')
            ->assertJsonPath('order.paid_amount', 1000)
            ->assertJsonPath('order.remaining_amount', 0);

        $partialOrder->refresh();
        $invoice->refresh();
        $this->assertSame('paid', $partialOrder->payment_status);
        $this->assertEquals(1000.00, (float) $partialOrder->paid_amount);
        $this->assertEquals(0.00, (float) $partialOrder->remaining_amount);
        $this->assertSame('paid', $invoice->payment_status);
    }

    public function test_pos_products_include_and_filter_product_tags(): void
    {
        $admin = $this->makeAdmin();
        $uniq = strtoupper(uniqid());

        $activeTag = \App\Models\ProductTag::create([
            'name' => "Occasion {$uniq}",
            'icon' => 'fas fa-certificate',
            'style_type' => 'solid',
            'bg_color' => '#7c3aed',
            'text_color' => '#ffffff',
            'shape' => 'pill',
            'status' => 'active',
            'is_discount_tag' => false,
            'sort_order' => 1,
        ]);

        $inactiveTag = \App\Models\ProductTag::create([
            'name' => "Masqué {$uniq}",
            'style_type' => 'solid',
            'bg_color' => '#64748b',
            'text_color' => '#ffffff',
            'shape' => 'rounded',
            'status' => 'inactive',
            'is_discount_tag' => false,
            'sort_order' => 2,
        ]);

        $taggedProduct = Product::create([
            'name' => "TaggedCamera {$uniq}",
            'slug' => 'tagged-cam-' . strtolower($uniq),
            'sku' => 'TAG-SKU-' . $uniq,
            'price' => 1200,
            'stock' => 5,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);
        $taggedProduct->tags()->sync([$activeTag->id, $inactiveTag->id]);

        $untaggedProduct = Product::create([
            'name' => "UntaggedCamera {$uniq}",
            'slug' => 'untagged-cam-' . strtolower($uniq),
            'sku' => 'UNTAG-SKU-' . $uniq,
            'price' => 800,
            'stock' => 5,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        // 1. POS page renders the tag filter and product card tag badge renderer
        $this->actingAs($admin)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertSee('id="tagFilter"', false)
            ->assertSee("Occasion {$uniq}")
            ->assertSee('pos-product-tags', false)
            ->assertSee('product-card-tag-badge', false);

        // 2. POS search returns active tags (with icon & inline_style) and excludes inactive tags
        $searchRes = $this->actingAs($admin)
            ->getJson(route('pos.search', ['query' => $uniq]))
            ->assertOk();

        $items = collect($searchRes->json());
        $foundTagged = $items->firstWhere('id', $taggedProduct->id);
        $foundUntagged = $items->firstWhere('id', $untaggedProduct->id);

        $this->assertNotNull($foundTagged);
        $this->assertNotNull($foundUntagged);
        $this->assertCount(1, $foundTagged['tags']);
        $this->assertSame("Occasion {$uniq}", $foundTagged['tags'][0]['name']);
        $this->assertSame('fas fa-certificate', $foundTagged['tags'][0]['icon']);
        $this->assertStringContainsString('--tag-bg:', $foundTagged['tags'][0]['inline_style']);
        $this->assertSame([], $foundUntagged['tags']);

        // 3. Filtering POS search by tag_id returns only products carrying that active tag
        $filteredRes = $this->actingAs($admin)
            ->getJson(route('pos.search', ['query' => $uniq, 'tag_id' => $activeTag->id]))
            ->assertOk();

        $filteredIds = collect($filteredRes->json())->pluck('id')->all();
        $this->assertContains($taggedProduct->id, $filteredIds);
        $this->assertNotContains($untaggedProduct->id, $filteredIds);
    }

    public function test_pos_quick_restocks_out_of_stock_variant_and_allows_instant_checkout(): void
    {
        $admin = $this->makeAdmin();

        $store = Store::firstOrCreate(
            ['code' => 'POS-VAR-RESTOCK-STORE'],
            ['name' => 'Store POS Variant Restock', 'is_active' => true, 'is_default' => true]
        );

        $uniq = uniqid();
        $product = Product::create([
            'name' => "Sony Alpha 7 IV Test {$uniq}",
            'slug' => "sony-alpha-7-iv-test-{$uniq}",
            'sku' => "SKU-SONY-{$uniq}",
            'price' => 23000.00,
            'stock' => 0,
            'stock_quantity' => 0,
            'status' => 'active',
            'has_variants' => true,
        ]);

        $vSony = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'SONY',
            'sku' => "SKU-SONY-{$uniq}-1",
            'price' => 23000.00,
            'stock' => 10,
            'min_stock' => 1,
            'status' => 'active',
        ]);
        ProductVariantStock::create([
            'product_variant_id' => $vSony->id,
            'store_id' => $store->id,
            'quantity' => 10,
        ]);

        $vNikon = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'NIKON',
            'sku' => "SKU-SONY-{$uniq}-2",
            'price' => 23000.00,
            'stock' => 0,
            'min_stock' => 1,
            'status' => 'active',
        ]);
        ProductVariantStock::create([
            'product_variant_id' => $vNikon->id,
            'store_id' => $store->id,
            'quantity' => 0,
        ]);

        $product->syncStockFromVariants();

        ProductStock::create([
            'product_id' => $product->id,
            'store_id' => $store->id,
            'quantity' => 10,
        ]);

        // 1. In POS search, NIKON variant is returned with stock 0 (Rupture)
        $searchRes = $this->actingAs($admin)
            ->getJson(route('pos.search', ['query' => $uniq]))
            ->assertOk();

        $found = collect($searchRes->json())->firstWhere('id', $product->id);
        $this->assertNotNull($found);
        $this->assertTrue($found['has_variants']);
        $this->assertCount(2, $found['variants']);
        $foundNikon = collect($found['variants'])->firstWhere('id', $vNikon->id);
        $this->assertEquals(0, $foundNikon['stock']);

        // 2. Restock NIKON directly from POS quick-restock modal WITH cost price
        $restockRes = $this->actingAs($admin)
            ->postJson(route('pos.quick-restock'), [
                'product_id' => $product->id,
                'variant_id' => $vNikon->id,
                'quantity' => 6,
                'unit_cost' => 18000.00,
                'cost_input_mode' => 'unit',
                'store_id' => $store->id,
                'active_store_id' => $store->id,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('variant_id', $vNikon->id)
            ->assertJsonPath('store_id', $store->id)
            ->assertJsonPath('added_quantity', 6)
            ->assertJsonPath('unit_cost', 18000)
            ->assertJsonPath('total_cost', 108000);

        $this->assertStringContainsString('NIKON', $restockRes->json('message'));

        // Check variant stock updated in DB and parent stock synced
        $this->assertEquals(6, (int) $vNikon->fresh()->stock);
        $this->assertEquals(16, (int) $product->fresh()->stock);
        $this->assertEquals(18000.00, (float) $vNikon->fresh()->cost_price);
        $this->assertEquals(6, ProductVariantStock::quantityFor($vNikon->id, $store->id));
        $this->assertEquals(16, (int) ProductStock::where('product_id', $product->id)->where('store_id', $store->id)->value('quantity'));

        // Check inventory movement logged with variant_id and cost metrics
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'variant_id' => $vNikon->id,
            'type' => 'in',
            'quantity' => 6,
            'unit_cost' => 18000.00,
            'total_cost' => 108000.00,
            'reference_type' => 'pos_restock',
            'to_location_id' => $store->id,
        ]);

        // 3. Immediately sell restocked NIKON variant in POS order
        $orderRes = $this->actingAs($admin)
            ->postJson(route('pos.order'), [
                'customer_name' => 'Acheteur Nikon Restock',
                'store_id' => $store->id,
                'payment_method' => 'cash',
                'payment_status' => 'paid',
                'status' => 'delivered',
                'delivery_type' => 'store',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'variant_id' => $vNikon->id,
                        'price' => 23000.00,
                        'quantity' => 2,
                        'store_id' => $store->id,
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        // Verify variant stock decremented to 4 (6 - 2 = 4)
        $this->assertEquals(4, (int) $vNikon->fresh()->stock);
        $this->assertEquals(14, (int) $product->fresh()->stock);
        $this->assertEquals(4, ProductVariantStock::quantityFor($vNikon->id, $store->id));
        $this->assertEquals(14, (int) ProductStock::where('product_id', $product->id)->where('store_id', $store->id)->value('quantity'));
    }
}

