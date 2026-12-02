<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\ProductVariant;
use App\Models\ProductVariantStock;
use App\Models\StockBatch;
use App\Models\Store;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class InventoryParityAuditTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected Store $storeCasablanca;
    protected Store $storeRabat;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $this->admin = User::firstOrCreate(
            ['email' => 'admin_inventory_audit@example.com'],
            [
                'name' => 'Inventory Auditor',
                'password' => bcrypt('secret123'),
                'status' => 'active',
            ]
        );
        $this->admin->assignRole('Admin');

        $this->storeCasablanca = Store::firstOrCreate(
            ['name' => 'Dépôt Casa Audit'],
            [
                'code' => 'CASA-AUDIT',
                'is_active' => true,
                'is_default' => true,
                'city' => 'Casablanca',
            ]
        );

        $this->storeRabat = Store::firstOrCreate(
            ['name' => 'Dépôt Rabat Audit'],
            [
                'code' => 'RABAT-AUDIT',
                'is_active' => true,
                'is_default' => false,
                'city' => 'Rabat',
            ]
        );
    }

    /**
     * Test simple product: stock adjustments, store allocations, and orders maintain perfect parity.
     */
    public function test_simple_product_inventory_lifecycle_parity(): void
    {
        // 1. Create a simple product with 20 units initial stock
        $product = Product::create([
            'name' => 'Produit Simple Audit ' . uniqid(),
            'sku' => 'SIMP-' . strtoupper(uniqid()),
            'price' => 150.00,
            'cost_price' => 90.00,
            'stock' => 20,
            'stock_quantity' => 20,
            'track_inventory' => true,
            'has_variants' => false,
            'is_active' => true,
        ]);

        ProductStock::create([
            'product_id' => $product->id,
            'store_id' => $this->storeCasablanca->id,
            'quantity' => 20,
            'min_quantity' => 3,
        ]);

        // 2. Adjust stock: add 10 units in Store Casablanca
        $adjusted = $product->adjustStock(10, 'in', $this->admin->id, [
            'store_id' => $this->storeCasablanca->id,
            'reason' => 'Arrivage +10',
            'unit_cost' => 85.00,
        ]);
        $this->assertTrue($adjusted);

        $product->refresh();
        $this->assertEquals(30, $product->stock);
        $this->assertEquals(30, ProductStock::where('product_id', $product->id)->where('store_id', $this->storeCasablanca->id)->value('quantity'));

        // 3. Create an order that deducts 5 units from Store Casablanca
        $order = Order::create([
            'order_number' => 'ORD-' . strtoupper(uniqid()),
            'customer_name' => 'Client Test',
            'customer_phone' => '0612345678',
            'shipping_address' => '123 Boulevard d Anfa',
            'shipping_city' => 'Casablanca',
            'shipping_zip' => '20000',
            'subtotal' => 750.00,
            'total' => 750.00,
            'status' => 'pending',
            'delivery_type' => 'store',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'store_id' => $this->storeCasablanca->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'price' => 150.00,
            'quantity' => 5,
            'subtotal' => 750.00,
        ]);

        $order->deductStock($this->admin->id, 'Test deduction');
        $this->assertTrue($order->stock_deducted);

        $product->refresh();
        $this->assertEquals(25, $product->stock);
        $this->assertEquals(25, ProductStock::where('product_id', $product->id)->where('store_id', $this->storeCasablanca->id)->value('quantity'));

        // 4. Cancel order and verify stock restoration
        $order->restoreStock($this->admin->id, 'Test cancellation');
        $this->assertFalse($order->stock_deducted);

        $product->refresh();
        $this->assertEquals(30, $product->stock);
        $this->assertEquals(30, ProductStock::where('product_id', $product->id)->where('store_id', $this->storeCasablanca->id)->value('quantity'));
    }

    /**
     * Test variant product: verify that store stocks, parent stock, and variant stocks stay in sync.
     */
    public function test_variant_product_inventory_parity_invariants(): void
    {
        // 1. Create a product with 2 variants
        $product = Product::create([
            'name' => 'Produit Variantes Audit ' . uniqid(),
            'sku' => 'VAR-' . strtoupper(uniqid()),
            'price' => 200.00,
            'stock' => 0,
            'stock_quantity' => 0,
            'track_inventory' => true,
            'has_variants' => true,
            'is_active' => true,
        ]);

        $v1 = $product->variants()->create([
            'name' => '128GB Noir',
            'sku' => $product->sku . '-128',
            'price' => 200.00,
            'cost_price' => 120.00,
            'stock' => 15,
            'min_stock' => 3,
            'status' => 'active',
        ]);

        $v2 = $product->variants()->create([
            'name' => '256GB Argent',
            'sku' => $product->sku . '-256',
            'price' => 280.00,
            'cost_price' => 160.00,
            'stock' => 25,
            'min_stock' => 5,
            'status' => 'active',
        ]);

        // Sync parent stock from variants
        $product->syncStockFromVariants();
        $this->assertEquals(40, $product->fresh()->stock);

        // Seed initial store allocation in Store Casablanca: v1 = 10, v2 = 20 (and in Rabat: v1 = 5, v2 = 5)
        ProductVariantStock::create(['product_variant_id' => $v1->id, 'store_id' => $this->storeCasablanca->id, 'quantity' => 10]);
        ProductVariantStock::create(['product_variant_id' => $v1->id, 'store_id' => $this->storeRabat->id, 'quantity' => 5]);

        ProductVariantStock::create(['product_variant_id' => $v2->id, 'store_id' => $this->storeCasablanca->id, 'quantity' => 20]);
        ProductVariantStock::create(['product_variant_id' => $v2->id, 'store_id' => $this->storeRabat->id, 'quantity' => 5]);

        // Parent ProductStock per store
        ProductStock::create(['product_id' => $product->id, 'store_id' => $this->storeCasablanca->id, 'quantity' => 30]);
        ProductStock::create(['product_id' => $product->id, 'store_id' => $this->storeRabat->id, 'quantity' => 10]);

        // Verify Invariant: sum of variants in Casa (10 + 20 = 30) matches ProductStock Casa (30)
        $casaVarSum = ProductVariantStock::whereIn('product_variant_id', [$v1->id, $v2->id])
            ->where('store_id', $this->storeCasablanca->id)
            ->sum('quantity');
        $this->assertEquals(30, $casaVarSum);
        $this->assertEquals(30, ProductStock::where('product_id', $product->id)->where('store_id', $this->storeCasablanca->id)->value('quantity'));

        // 2. Adjust variant v1 (+4 units in Store Casablanca)
        $adjOk = $product->adjustStock(4, 'in', $this->admin->id, [
            'variant_id' => $v1->id,
            'store_id' => $this->storeCasablanca->id,
            'reason' => 'Arrivage v1',
            'unit_cost' => 115.00,
        ]);
        $this->assertTrue($adjOk);

        $v1->refresh();
        $product->refresh();

        // Global v1 stock: 15 + 4 = 19
        $this->assertEquals(19, $v1->stock);
        // Parent total stock: 19 + 25 = 44
        $this->assertEquals(44, $product->stock);

        // Store Casablanca v1 stock: 10 + 4 = 14
        $this->assertEquals(14, ProductVariantStock::quantityFor($v1->id, $this->storeCasablanca->id));
        // Store Casablanca parent stock: 30 + 4 = 34
        $this->assertEquals(34, ProductStock::where('product_id', $product->id)->where('store_id', $this->storeCasablanca->id)->value('quantity'));

        // 3. Create an order with v1 (3 units) fulfilled from Store Casablanca
        $order = Order::create([
            'order_number' => 'ORD-' . strtoupper(uniqid()),
            'customer_name' => 'Client Variant',
            'customer_phone' => '0698765432',
            'shipping_address' => '456 Boulevard Zerktouni',
            'shipping_city' => 'Casablanca',
            'shipping_zip' => '20000',
            'subtotal' => 600.00,
            'total' => 600.00,
            'status' => 'pending',
            'delivery_type' => 'store',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variant_id' => $v1->id,
            'variant_name' => $v1->name,
            'store_id' => $this->storeCasablanca->id,
            'product_name' => $product->name,
            'product_sku' => $v1->sku,
            'price' => 200.00,
            'quantity' => 3,
            'subtotal' => 600.00,
        ]);

        $order->deductStock($this->admin->id, 'Commande livrée');
        $this->assertTrue($order->stock_deducted);

        $v1->refresh();
        $product->refresh();

        // Global v1 stock: 19 - 3 = 16
        $this->assertEquals(16, $v1->stock);
        // Parent total stock: 16 + 25 = 41
        $this->assertEquals(41, $product->stock);

        // Store Casablanca v1 stock: 14 - 3 = 11
        $this->assertEquals(11, ProductVariantStock::quantityFor($v1->id, $this->storeCasablanca->id));
        // Store Casablanca parent stock: 34 - 3 = 31
        $this->assertEquals(31, ProductStock::where('product_id', $product->id)->where('store_id', $this->storeCasablanca->id)->value('quantity'));

        // 4. Cancel order and verify complete restoration
        $order->restoreStock($this->admin->id, 'Commande annulée');
        $this->assertFalse($order->stock_deducted);

        $v1->refresh();
        $product->refresh();

        $this->assertEquals(19, $v1->stock);
        $this->assertEquals(44, $product->stock);
        $this->assertEquals(14, ProductVariantStock::quantityFor($v1->id, $this->storeCasablanca->id));
        $this->assertEquals(34, ProductStock::where('product_id', $product->id)->where('store_id', $this->storeCasablanca->id)->value('quantity'));
    }

    /**
     * Test exact count adjustment (Inventaire) on variant without existing store stock allocation.
     */
    public function test_variant_exact_count_adjustment_without_prior_store_stock(): void
    {
        $product = Product::create([
            'name' => 'Produit Sans PVS ' . uniqid(),
            'sku' => 'VARNOPVS-' . strtoupper(uniqid()),
            'price' => 100.00,
            'stock' => 15,
            'stock_quantity' => 15,
            'track_inventory' => true,
            'has_variants' => true,
            'is_active' => true,
        ]);

        $v = $product->variants()->create([
            'name' => 'Taille Unique',
            'sku' => $product->sku . '-TU',
            'price' => 100.00,
            'stock' => 15,
            'min_stock' => 2,
            'status' => 'active',
        ]);
        $product->syncStockFromVariants();

        // Notice: ProductVariantStock row does NOT exist yet for $v
        $this->assertFalse(ProductVariantStock::where('product_variant_id', $v->id)->exists());

        // Perform exact count adjustment: inventory count says there are 15 units in Casablanca
        $response = $this->actingAs($this->admin)->postJson(route('inventory.process-adjustment', $product), [
            'product_id' => $product->id,
            'variant_id' => $v->id,
            'store_id' => $this->storeCasablanca->id,
            'adjustment_type' => 'adjustment',
            'quantity' => 15, // Exact count matches current stock 15
            'reason' => 'Comptage physique inventaire 15',
        ]);

        $response->assertJson(['success' => true]);

        $v->refresh();
        $product->refresh();

        // CRITICAL CHECK: Count was 15, current was 15. Stock must NOT double to 30!
        $this->assertEquals(15, $v->stock, 'Variant stock should remain 15, not double to 30!');
        $this->assertEquals(15, $product->stock, 'Product total stock should remain 15!');
        $this->assertEquals(15, ProductVariantStock::quantityFor($v->id, $this->storeCasablanca->id));
    }

    /**
     * Test POS order processing with variants: verifies variant deduction, parent sync, and movement audit.
     */
    public function test_pos_order_processes_variant_stock_with_fifo_and_movements(): void
    {
        $product = Product::create([
            'name' => 'POS Variant Product ' . uniqid(),
            'sku' => 'POSVAR-' . strtoupper(uniqid()),
            'price' => 300.00,
            'stock' => 0,
            'stock_quantity' => 0,
            'track_inventory' => true,
            'has_variants' => true,
            'is_active' => true,
        ]);

        $v1 = $product->variants()->create([
            'name' => 'Bleu 64GB',
            'sku' => $product->sku . '-64',
            'price' => 300.00,
            'cost_price' => 200.00,
            'stock' => 12,
            'min_stock' => 2,
            'status' => 'active',
        ]);

        $v2 = $product->variants()->create([
            'name' => 'Rouge 128GB',
            'sku' => $product->sku . '-128',
            'price' => 350.00,
            'cost_price' => 240.00,
            'stock' => 8,
            'min_stock' => 2,
            'status' => 'active',
        ]);

        $product->syncStockFromVariants();
        $this->assertEquals(20, $product->fresh()->stock);

        ProductVariantStock::create([
            'product_variant_id' => $v1->id,
            'store_id' => $this->storeCasablanca->id,
            'quantity' => 12,
        ]);
        ProductVariantStock::create([
            'product_variant_id' => $v2->id,
            'store_id' => $this->storeCasablanca->id,
            'quantity' => 8,
        ]);
        ProductStock::create([
            'product_id' => $product->id,
            'store_id' => $this->storeCasablanca->id,
            'quantity' => 20,
        ]);

        // Place a POS order for 2 units of v1 (delivered)
        $response = $this->actingAs($this->admin)->postJson(route('pos.order'), [
            'customer_name' => 'Client Comptoir POS',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'delivery_type' => 'store',
            'status' => 'delivered',
            'store_id' => $this->storeCasablanca->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => $v1->id,
                    'quantity' => 2,
                    'price' => 300.00,
                    'store_id' => $this->storeCasablanca->id,
                ],
            ],
        ]);

        $response->assertJson(['success' => true]);

        $v1->refresh();
        $product->refresh();

        // Variant stock decremented: 12 - 2 = 10
        $this->assertEquals(10, $v1->stock);
        // Parent total stock: 10 + 8 = 18
        $this->assertEquals(18, $product->stock);

        // Store variant stock decremented: 12 - 2 = 10
        $this->assertEquals(10, ProductVariantStock::quantityFor($v1->id, $this->storeCasablanca->id));
        // Store parent stock decremented: 20 - 2 = 18
        $this->assertEquals(18, ProductStock::where('product_id', $product->id)->where('store_id', $this->storeCasablanca->id)->value('quantity'));

        // Verify OrderItem contains variant_id
        $order = Order::latest('id')->first();
        $this->assertNotNull($order);
        $item = $order->items->first();
        $this->assertNotNull($item);
        $this->assertEquals($v1->id, $item->variant_id);
        $this->assertEquals('Bleu 64GB', $item->variant_name);

        // Verify InventoryMovement records variant_id
        $movement = InventoryMovement::where('product_id', $product->id)
            ->where('variant_id', $v1->id)
            ->where('reference_type', 'order')
            ->where('reference_id', $order->id)
            ->first();
        $this->assertNotNull($movement);
        $this->assertEquals(2, $movement->quantity);
        $this->assertEquals('out', $movement->type);
    }

    /**
     * Test POS quick restock with variants: adds units to the specific variant and syncs parent product.
     */
    public function test_pos_quick_restock_supports_variants(): void
    {
        $product = Product::create([
            'name' => 'Restock Variant ' . uniqid(),
            'sku' => 'RESTOCK-' . strtoupper(uniqid()),
            'price' => 100.00,
            'stock' => 0,
            'stock_quantity' => 0,
            'track_inventory' => true,
            'has_variants' => true,
            'is_active' => true,
        ]);

        $v = $product->variants()->create([
            'name' => 'Version Standard',
            'sku' => $product->sku . '-STD',
            'price' => 100.00,
            'stock' => 0,
            'min_stock' => 1,
            'status' => 'active',
        ]);
        $product->syncStockFromVariants();

        ProductVariantStock::create([
            'product_variant_id' => $v->id,
            'store_id' => $this->storeCasablanca->id,
            'quantity' => 0,
        ]);
        ProductStock::create([
            'product_id' => $product->id,
            'store_id' => $this->storeCasablanca->id,
            'quantity' => 0,
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('pos.quick-restock'), [
            'product_id' => $product->id,
            'variant_id' => $v->id,
            'quantity' => 7,
            'store_id' => $this->storeCasablanca->id,
        ]);

        $response->assertJson([
            'success' => true,
            'variant_id' => $v->id,
            'store_id' => $this->storeCasablanca->id,
            'added_quantity' => 7,
        ]);
        $this->assertStringContainsString($v->name, $response->json('message'));

        $v->refresh();
        $product->refresh();

        $this->assertEquals(7, $v->stock);
        $this->assertEquals(7, $product->stock);
        $this->assertEquals(7, ProductVariantStock::quantityFor($v->id, $this->storeCasablanca->id));
        $this->assertEquals(7, ProductStock::where('product_id', $product->id)->where('store_id', $this->storeCasablanca->id)->value('quantity'));
    }
}
