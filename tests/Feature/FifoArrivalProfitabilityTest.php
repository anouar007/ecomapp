<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockBatch;
use App\Models\StockBatchAllocation;
use App\Models\Store;
use App\Models\User;
use App\Services\FifoBatchService;
use App\Services\ProfitabilityService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FifoArrivalProfitabilityTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeAdmin(): User
    {
        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('Admin');

        return $admin;
    }

    protected function makeProduct(array $overrides = []): Product
    {
        $category = Category::create([
            'name' => 'Cat Profit ' . uniqid(),
            'slug' => 'cat-profit-' . uniqid(),
            'status' => 'active',
        ]);

        return Product::create(array_merge([
            'name' => 'Produit FIFO Benefit ' . uniqid(),
            'sku' => 'SKU-BENEFIT-' . uniqid(),
            'price' => 200.00,
            'sale_price' => null,
            'cost_price' => 100.00,
            'stock' => 0,
            'stock_quantity' => 0,
            'min_stock' => 1,
            'track_inventory' => true,
            'status' => 'active',
            'category_id' => $category->id,
        ], $overrides));
    }

    /**
     * Test strict FIFO depletion across arrivals:
     * Older arrival is depleted completely before taking from newer arrival.
     * Profit matches: Revenue - (Units1 * Cost1 + Units2 * Cost2).
     */
    public function test_strict_fifo_depletion_and_accurate_profit_across_multiple_arrivals(): void
    {
        $admin = $this->makeAdmin();
        $product = $this->makeProduct(['price' => 200.00, 'cost_price' => 100.00]);

        // Arrival #1 (10 days ago): 10 units @ 100 DH
        $product->adjustStock(10, 'in', $admin->id, [
            'unit_cost' => 100.00,
            'total_cost' => 1000.00,
            'arrived_at' => now()->subDays(10)->format('Y-m-d'),
            'reference_id' => 'ARR-01-OLDER',
        ]);

        // Arrival #2 (2 days ago): 10 units @ 150 DH
        $product->adjustStock(10, 'in', $admin->id, [
            'unit_cost' => 150.00,
            'total_cost' => 1500.00,
            'arrived_at' => now()->subDays(2)->format('Y-m-d'),
            'reference_id' => 'ARR-02-NEWER',
        ]);

        $batch1 = StockBatch::where('reference', 'ARR-01-OLDER')->firstOrFail();
        $batch2 = StockBatch::where('reference', 'ARR-02-NEWER')->firstOrFail();

        $this->assertEquals(10, $batch1->remaining_quantity);
        $this->assertEquals(10, $batch2->remaining_quantity);

        // Sale of 15 units @ 200 DH selling price
        $total = 15 * 200.00; // 3000.00 DH
        $order = Order::create([
            'order_number' => 'ORD-TEST-' . strtoupper(uniqid()),
            'user_id' => $admin->id,
            'created_by' => $admin->id,
            'customer_name' => 'Client Test FIFO',
            'customer_email' => 'client-fifo@example.com',
            'shipping_address' => 'Casablanca',
            'shipping_city' => 'Casablanca',
            'shipping_zip' => '20000',
            'shipping_country' => 'Morocco',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'stock_deducted' => false,
            'subtotal' => $total,
            'tax' => 0,
            'shipping_cost' => 0,
            'discount' => 0,
            'total' => $total,
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'quantity' => 15,
            'price' => 200.00,
            'subtotal' => $total,
        ]);

        // Deduct stock (triggers FifoBatchService::allocateForOrderItem)
        $order->deductStock($admin->id);

        $batch1->refresh();
        $batch2->refresh();

        // Batch 1 (older) must be 100% depleted (0 remaining, 10 sold)
        $this->assertEquals(0, $batch1->remaining_quantity);
        $this->assertEquals(10, $batch1->sold_quantity);
        $this->assertEquals('sold_out', $batch1->status);
        $this->assertEquals(2000.00, (float) $batch1->realized_revenue); // 10 * 200
        $this->assertEquals(1000.00, (float) $batch1->realized_cost);    // 10 * 100
        $this->assertEquals(1000.00, (float) $batch1->realized_profit);  // 2000 - 1000

        // Batch 2 (newer) must have 5 remaining and 5 sold
        $this->assertEquals(5, $batch2->remaining_quantity);
        $this->assertEquals(5, $batch2->sold_quantity);
        $this->assertEquals('selling', $batch2->status);
        $this->assertEquals(1000.00, (float) $batch2->realized_revenue); // 5 * 200
        $this->assertEquals(750.00, (float) $batch2->realized_cost);     // 5 * 150
        $this->assertEquals(250.00, (float) $batch2->realized_profit);   // 1000 - 750

        // Total realized profit = 1000 + 250 = 1250 DH
        $this->assertEquals(1250.00, (float) ($batch1->realized_profit + $batch2->realized_profit));

        // Allocations check
        $allocations = StockBatchAllocation::where('order_item_id', $orderItem->id)->orderBy('id')->get();
        $this->assertCount(2, $allocations);
        $this->assertEquals($batch1->id, $allocations[0]->stock_batch_id);
        $this->assertEquals(10, $allocations[0]->quantity);
        $this->assertEquals(100.00, (float) $allocations[0]->unit_cost);
        $this->assertEquals(1000.00, (float) $allocations[0]->profit);

        $this->assertEquals($batch2->id, $allocations[1]->stock_batch_id);
        $this->assertEquals(5, $allocations[1]->quantity);
        $this->assertEquals(150.00, (float) $allocations[1]->unit_cost);
        $this->assertEquals(250.00, (float) $allocations[1]->profit);

        // ProfitabilityService check for this product
        $service = app(ProfitabilityService::class);
        $prodBenefits = $service->getProductBenefits(now()->subDays(1), now()->addDays(1));
        $row = $prodBenefits->firstWhere('product_id', $product->id);

        $this->assertNotNull($row);
        $this->assertEquals(3000.00, (float) $row->total_revenue);
        $this->assertEquals(1750.00, (float) $row->total_cost);
        $this->assertEquals(1250.00, (float) $row->net_profit);
    }

    /**
     * Test that changing the selling price of an order item recalculates profit perfectly.
     */
    public function test_selling_price_change_dynamically_recalculates_profit(): void
    {
        $admin = $this->makeAdmin();
        $product = $this->makeProduct(['price' => 200.00, 'cost_price' => 100.00]);

        // Arrival 1: 10 units @ 100 DH
        $product->adjustStock(10, 'in', $admin->id, [
            'unit_cost' => 100.00,
            'total_cost' => 1000.00,
            'arrived_at' => now()->subDays(5)->format('Y-m-d'),
            'reference_id' => 'ARR-PRICE-1',
        ]);
        // Arrival 2: 10 units @ 150 DH
        $product->adjustStock(10, 'in', $admin->id, [
            'unit_cost' => 150.00,
            'total_cost' => 1500.00,
            'arrived_at' => now()->subDays(1)->format('Y-m-d'),
            'reference_id' => 'ARR-PRICE-2',
        ]);

        $order = Order::create([
            'order_number' => 'ORD-PRICE-' . strtoupper(uniqid()),
            'user_id' => $admin->id,
            'created_by' => $admin->id,
            'customer_name' => 'Client Price Change',
            'shipping_address' => 'Casablanca',
            'shipping_city' => 'Casablanca',
            'shipping_zip' => '20000',
            'shipping_country' => 'Morocco',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'stock_deducted' => false,
            'subtotal' => 3000.00,
            'total' => 3000.00,
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'quantity' => 15,
            'price' => 200.00,
            'subtotal' => 3000.00,
        ]);

        $order->deductStock($admin->id);

        // Initial profit: 3000 - 1750 = 1250 DH
        $service = app(ProfitabilityService::class);
        $row1 = $service->getProductBenefits(now()->subDays(1), now()->addDays(1))->firstWhere('product_id', $product->id);
        $this->assertEquals(1250.00, (float) $row1->net_profit);

        // Now change selling price to 180 DH (total: 15 * 180 = 2700 DH)
        $order->replaceItem($item, [
            'product_id' => $product->id,
            'quantity' => 15,
            'price' => 180.00,
        ], $admin->id);

        $batch1 = StockBatch::where('reference', 'ARR-PRICE-1')->first();
        $batch2 = StockBatch::where('reference', 'ARR-PRICE-2')->first();

        // Batch 1: 10 units sold @ 180 DH = 1800 DH revenue, 1000 DH cost, 800 DH profit
        $this->assertEquals(1800.00, (float) $batch1->realized_revenue);
        $this->assertEquals(1000.00, (float) $batch1->realized_cost);
        $this->assertEquals(800.00, (float) $batch1->realized_profit);

        // Batch 2: 5 units sold @ 180 DH = 900 DH revenue, 750 DH cost, 150 DH profit
        $this->assertEquals(900.00, (float) $batch2->realized_revenue);
        $this->assertEquals(750.00, (float) $batch2->realized_cost);
        $this->assertEquals(150.00, (float) $batch2->realized_profit);

        // Total profit now: 800 + 150 = 950 DH (2700 - 1750)
        $row2 = $service->getProductBenefits(now()->subDays(1), now()->addDays(1))->firstWhere('product_id', $product->id);
        $this->assertEquals(2700.00, (float) $row2->total_revenue);
        $this->assertEquals(1750.00, (float) $row2->total_cost);
        $this->assertEquals(950.00, (float) $row2->net_profit);
    }

    /**
     * Test order cancellation completely resets batch quantities and realized profit.
     */
    public function test_order_cancellation_restores_fifo_batches_and_reverses_profit(): void
    {
        $admin = $this->makeAdmin();
        $product = $this->makeProduct(['price' => 200.00, 'cost_price' => 100.00]);

        $product->adjustStock(5, 'in', $admin->id, [
            'unit_cost' => 120.00,
            'total_cost' => 600.00,
            'reference_id' => 'ARR-RESTORE',
        ]);

        $order = Order::create([
            'order_number' => 'ORD-RESTORE-' . strtoupper(uniqid()),
            'user_id' => $admin->id,
            'created_by' => $admin->id,
            'customer_name' => 'Client Cancel',
            'shipping_address' => 'Casablanca',
            'shipping_city' => 'Casablanca',
            'shipping_zip' => '20000',
            'shipping_country' => 'Morocco',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'stock_deducted' => false,
            'subtotal' => 600.00,
            'total' => 600.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'quantity' => 3,
            'price' => 200.00,
            'subtotal' => 600.00,
        ]);

        $order->deductStock($admin->id);

        $batch = StockBatch::where('reference', 'ARR-RESTORE')->first();
        $this->assertEquals(2, $batch->remaining_quantity);
        $this->assertEquals(3, $batch->sold_quantity);
        $this->assertEquals(240.00, (float) $batch->realized_profit); // 3 * (200 - 120) = 240

        // Cancel order and restore stock
        $order->restoreStock($admin->id, 'Annulation test');
        $batch->refresh();

        $this->assertEquals(5, $batch->remaining_quantity);
        $this->assertEquals(0, $batch->sold_quantity);
        $this->assertEquals(0.00, (float) $batch->realized_profit);
        $this->assertEquals(0.00, (float) $batch->realized_revenue);
        $this->assertEquals(0.00, (float) $batch->realized_cost);
    }

    /**
     * Test variant-level stock batches, POS quick-restock with cost, and checkout.
     */
    public function test_variant_quick_restock_with_cost_and_pos_checkout_profit(): void
    {
        $admin = $this->makeAdmin();
        $store = Store::create([
            'name' => 'Store Profit ' . uniqid(),
            'code' => 'SP-' . uniqid(),
            'type' => 'store',
            'is_active' => true,
        ]);

        $product = $this->makeProduct(['price' => 300.00, 'has_variants' => true]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Noir / 128GB',
            'sku' => 'SKU-VAR-' . uniqid(),
            'price' => 350.00,
            'cost_price' => 200.00,
            'stock' => 0,
            'status' => 'active',
        ]);

        // Restock variant via POS quick-restock with arrival cost
        $res = $this->actingAs($admin)->postJson(route('pos.quick-restock'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 5,
            'store_id' => $store->id,
            'unit_cost' => 220.00,
            'cost_input_mode' => 'unit',
        ]);
        $res->assertOk()->assertJson(['success' => true]);

        $variant->refresh();
        $this->assertEquals(5, $variant->stock);

        $batch = StockBatch::where('product_id', $product->id)
            ->where('variant_id', $variant->id)
            ->firstOrFail();
        $this->assertEquals(220.00, (float) $batch->unit_cost);
        $this->assertEquals(5, $batch->remaining_quantity);

        // Checkout 2 units of this variant at POS for 350 DH each
        $checkoutRes = $this->actingAs($admin)->postJson(route('pos.order'), [
            'customer_name' => 'Client POS Variant',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'status' => 'delivered',
            'delivery_type' => 'store',
            'store_id' => $store->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => $variant->id,
                    'quantity' => 2,
                    'price' => 350.00,
                    'store_id' => $store->id,
                ],
            ],
        ]);
        $checkoutRes->assertOk()->assertJson(['success' => true]);

        $batch->refresh();
        $this->assertEquals(3, $batch->remaining_quantity);
        $this->assertEquals(2, $batch->sold_quantity);
        $this->assertEquals(700.00, (float) $batch->realized_revenue); // 2 * 350
        $this->assertEquals(440.00, (float) $batch->realized_cost);    // 2 * 220
        $this->assertEquals(260.00, (float) $batch->realized_profit);  // 700 - 440 = 260 DH

        // Verify ProfitabilityService for this store
        $service = app(ProfitabilityService::class);
        $benefits = $service->getOverallBenefits(now()->subDays(1), now()->addDays(1), $store->id);
        $this->assertEquals(700.00, $benefits['total_revenue']);
        $this->assertEquals(440.00, $benefits['total_cost']);
        $this->assertEquals(260.00, $benefits['gross_profit']);
    }

    /**
     * Test sequential multi-order depletion through 3 distinct arrivals:
     * Order 1 (6 units) -> Arrival 1 (4 remaining)
     * Order 2 (8 units) -> exhausts Arrival 1 (4 units @ 50 DH) + takes 4 units from Arrival 2 (@ 70 DH)
     * Order 3 (10 units) -> exhausts Arrival 2 (6 units @ 70 DH) + takes 4 units from Arrival 3 (@ 90 DH)
     */
    public function test_sequential_orders_across_three_arrival_batches(): void
    {
        $admin = $this->makeAdmin();
        $product = $this->makeProduct(['price' => 150.00]);

        // Arrival 1: 10 units @ 50 DH
        $product->adjustStock(10, 'in', $admin->id, [
            'unit_cost' => 50.00,
            'total_cost' => 500.00,
            'arrived_at' => now()->subDays(20)->format('Y-m-d'),
            'reference_id' => 'ARR-LOT-1',
        ]);

        // Arrival 2: 10 units @ 70 DH
        $product->adjustStock(10, 'in', $admin->id, [
            'unit_cost' => 70.00,
            'total_cost' => 700.00,
            'arrived_at' => now()->subDays(10)->format('Y-m-d'),
            'reference_id' => 'ARR-LOT-2',
        ]);

        // Arrival 3: 10 units @ 90 DH
        $product->adjustStock(10, 'in', $admin->id, [
            'unit_cost' => 90.00,
            'total_cost' => 900.00,
            'arrived_at' => now()->subDays(1)->format('Y-m-d'),
            'reference_id' => 'ARR-LOT-3',
        ]);

        $batch1 = StockBatch::where('reference', 'ARR-LOT-1')->first();
        $batch2 = StockBatch::where('reference', 'ARR-LOT-2')->first();
        $batch3 = StockBatch::where('reference', 'ARR-LOT-3')->first();

        // Order 1: 6 units @ 150 DH
        $order1 = Order::create([
            'order_number' => 'ORD-SEQ-1',
            'user_id' => $admin->id,
            'customer_name' => 'Client 1',
            'shipping_address' => 'Casa',
            'shipping_city' => 'Casa',
            'shipping_zip' => '20000',
            'shipping_country' => 'Morocco',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'subtotal' => 900.00,
            'total' => 900.00,
            'stock_deducted' => false,
        ]);
        OrderItem::create([
            'order_id' => $order1->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'quantity' => 6,
            'price' => 150.00,
            'subtotal' => 900.00,
        ]);
        $order1->deductStock($admin->id);

        $batch1->refresh();
        $this->assertEquals(4, $batch1->remaining_quantity);
        $this->assertEquals(6, $batch1->sold_quantity);
        $this->assertEquals(600.00, (float) $batch1->realized_profit); // 6 * (150 - 50) = 600

        // Order 2: 8 units @ 150 DH (4 from batch1 @ 50 + 4 from batch2 @ 70)
        $order2 = Order::create([
            'order_number' => 'ORD-SEQ-2',
            'user_id' => $admin->id,
            'customer_name' => 'Client 2',
            'shipping_address' => 'Casa',
            'shipping_city' => 'Casa',
            'shipping_zip' => '20000',
            'shipping_country' => 'Morocco',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'subtotal' => 1200.00,
            'total' => 1200.00,
            'stock_deducted' => false,
        ]);
        OrderItem::create([
            'order_id' => $order2->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'quantity' => 8,
            'price' => 150.00,
            'subtotal' => 1200.00,
        ]);
        $order2->deductStock($admin->id);

        $batch1->refresh();
        $batch2->refresh();
        $this->assertEquals(0, $batch1->remaining_quantity);
        $this->assertEquals(10, $batch1->sold_quantity);
        $this->assertEquals('sold_out', $batch1->status);
        $this->assertEquals(1000.00, (float) $batch1->realized_profit); // 10 * (150 - 50) = 1000

        $this->assertEquals(6, $batch2->remaining_quantity);
        $this->assertEquals(4, $batch2->sold_quantity);
        $this->assertEquals(320.00, (float) $batch2->realized_profit); // 4 * (150 - 70) = 320

        // Order 3: 10 units @ 150 DH (6 from batch2 @ 70 + 4 from batch3 @ 90)
        $order3 = Order::create([
            'order_number' => 'ORD-SEQ-3',
            'user_id' => $admin->id,
            'customer_name' => 'Client 3',
            'shipping_address' => 'Casa',
            'shipping_city' => 'Casa',
            'shipping_zip' => '20000',
            'shipping_country' => 'Morocco',
            'status' => 'delivered',
            'payment_status' => 'paid',
            'subtotal' => 1500.00,
            'total' => 1500.00,
            'stock_deducted' => false,
        ]);
        OrderItem::create([
            'order_id' => $order3->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'quantity' => 10,
            'price' => 150.00,
            'subtotal' => 1500.00,
        ]);
        $order3->deductStock($admin->id);

        $batch2->refresh();
        $batch3->refresh();

        $this->assertEquals(0, $batch2->remaining_quantity);
        $this->assertEquals(10, $batch2->sold_quantity);
        $this->assertEquals('sold_out', $batch2->status);
        $this->assertEquals(800.00, (float) $batch2->realized_profit); // 10 * (150 - 70) = 800

        $this->assertEquals(6, $batch3->remaining_quantity);
        $this->assertEquals(4, $batch3->sold_quantity);
        $this->assertEquals('selling', $batch3->status);
        $this->assertEquals(240.00, (float) $batch3->realized_profit); // 4 * (150 - 90) = 240

        // Total profit across all 3 batches: 1000 + 800 + 240 = 2040 DH
        $totalProfit = (float) ($batch1->realized_profit + $batch2->realized_profit + $batch3->realized_profit);
        $this->assertEquals(2040.00, $totalProfit);

        // Check ProductBenefits
        $service = app(ProfitabilityService::class);
        $row = $service->getProductBenefits(now()->subDays(1), now()->addDays(1))->firstWhere('product_id', $product->id);
        $this->assertEquals(3600.00, (float) $row->total_revenue); // (6+8+10) * 150 = 3600
        $this->assertEquals(1560.00, (float) $row->total_cost);    // 500 + 700 + 360 = 1560
        $this->assertEquals(2040.00, (float) $row->net_profit);     // 3600 - 1560 = 2040
    }
}
