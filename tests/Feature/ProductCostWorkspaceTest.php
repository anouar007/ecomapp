<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockBatch;
use App\Models\StockBatchAllocation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductCostWorkspaceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_team_member_with_only_manage_product_costs_can_manage_arrivage_costs_without_seeing_business_data(): void
    {
        $perm = Permission::firstOrCreate(['name' => 'manage_product_costs', 'guard_name' => 'web']);

        $staff = User::factory()->create(['status' => 'active']);
        $staff->givePermissionTo($perm);

        // Secret selling price (9876.54) & margin must NEVER leak into HTML or JSON on /product-costs
        $multiArrivalProduct = Product::create([
            'name' => 'Sony FX30 Cinema Line CostTest',
            'sku' => 'SKU-FX30-' . uniqid(),
            'price' => 9876.54,
            'sale_price' => 8765.43,
            'cost_price' => 400.00,
            'stock' => 10,
            'stock_quantity' => 10,
            'status' => 'active',
        ]);

        // Arrivage 1: 6 received, 2 sold, 4 available at 400 DH
        $batch1 = StockBatch::create([
            'product_id' => $multiArrivalProduct->id,
            'source_type' => 'shipment',
            'reference' => 'ARR-TEST-01',
            'supplier_name' => 'Sony Distri',
            'arrived_at' => now()->subDays(5),
            'initial_quantity' => 6,
            'remaining_quantity' => 4,
            'sold_quantity' => 2,
            'unit_cost' => 400.00,
            'total_cost' => 2400.00,
            'realized_revenue' => 2000.00,
            'realized_cost' => 800.00,
            'realized_profit' => 1200.00,
            'status' => 'selling',
        ]);

        $alloc1 = StockBatchAllocation::create([
            'stock_batch_id' => $batch1->id,
            'product_id' => $multiArrivalProduct->id,
            'quantity' => 2,
            'unit_cost' => 400.00,
            'unit_sell_price' => 1000.00,
            'total_cost' => 800.00,
            'total_revenue' => 2000.00,
            'profit' => 1200.00,
            'allocated_at' => now()->subDays(2),
        ]);

        // Arrivage 2: 6 received, 6 available, cost not yet filled (0 DH)
        $batch2 = StockBatch::create([
            'product_id' => $multiArrivalProduct->id,
            'source_type' => 'shipment',
            'reference' => 'ARR-TEST-02',
            'supplier_name' => 'Sony Import',
            'arrived_at' => now()->subDay(),
            'initial_quantity' => 6,
            'remaining_quantity' => 6,
            'sold_quantity' => 0,
            'unit_cost' => 0.00,
            'total_cost' => 0.00,
            'status' => 'waiting',
        ]);

        $variantProduct = Product::create([
            'name' => 'Filtre ND Variable CostTest',
            'sku' => 'SKU-ND-' . uniqid(),
            'price' => 7432.10,
            'cost_price' => null,
            'stock' => 0,
            'stock_quantity' => 0,
            'status' => 'active',
        ]);

        $v67 = ProductVariant::create([
            'product_id' => $variantProduct->id,
            'name' => '67mm',
            'sku' => 'ND-67-' . uniqid(),
            'price' => 7432.10,
            'cost_price' => null,
            'stock' => 0,
            'status' => 'active',
        ]);

        $v77 = ProductVariant::create([
            'product_id' => $variantProduct->id,
            'name' => '77mm',
            'sku' => 'ND-77-' . uniqid(),
            'price' => 7999.99,
            'cost_price' => null,
            'stock' => 0,
            'status' => 'active',
        ]);

        // 1. Restricted staff CANNOT access Dashboard, Profitability, or Admin batch endpoints (403)
        $this->actingAs($staff)->get(route('dashboard'))->assertStatus(403);
        $this->actingAs($staff)->get(route('products.index'))->assertStatus(403);
        $this->actingAs($staff)->get(route('reports.profitability'))->assertStatus(403);
        $this->actingAs($staff)->get(route('reports.profitability.product-batches', $multiArrivalProduct->id))->assertStatus(403);

        // 2. Restricted staff CAN access Coûts d'Achat workspace, sees each arrivage & available qty, and sees ZERO selling prices
        $pageRes = $this->actingAs($staff)->get(route('product-costs.index', ['search' => 'CostTest']));
        $pageRes->assertOk()
            ->assertSee("Saisie des Coûts d'Achat", false)
            ->assertSee('ARR-TEST-01')
            ->assertSee('ARR-TEST-02')
            ->assertSee('4 dispo')
            ->assertSee('6 dispo')
            ->assertDontSee('9876.54')
            ->assertDontSee('9,876.54')
            ->assertDontSee('9 876,54')
            ->assertDontSee('8765.43')
            ->assertDontSee('7432.10')
            ->assertDontSee('Bénéfices & Marges');

        // 3. Updating single arrivage cost updates batch2, recalculates weighted PMP ((4*400 + 6*500)/10 = 460), and leaks zero business fields
        $batchSaveRes = $this->actingAs($staff)->postJson(route('product-costs.batches.update', $batch2->id), [
            'unit_cost' => 500.00,
        ]);
        $batchSaveRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('batch_unit_cost', 500)
            ->assertJsonPath('batch_remaining_quantity', 6)
            ->assertJsonPath('cost_price', 460)
            ->assertJsonPath('is_complete', true)
            ->assertJsonMissing(['selling_price', 'unit_benefit', 'margin_percentage']);

        $this->assertEquals(500.00, (float) $batch2->fresh()->unit_cost);
        $this->assertEquals(460.00, (float) $multiArrivalProduct->fresh()->cost_price);

        // 4. Updating Arrivage 1 cost ALSO updates historical FIFO allocation profit cleanly
        $this->actingAs($staff)->postJson(route('product-costs.batches.update', $batch1->id), [
            'unit_cost' => 450.00,
        ])->assertOk();

        $this->assertEquals(900.00, (float) $alloc1->fresh()->total_cost);
        $this->assertEquals(1100.00, (float) $alloc1->fresh()->profit);
        $this->assertEquals(1100.00, (float) $batch1->fresh()->realized_profit);
        // Weighted PMP now: (4*450 + 6*500)/10 = 480
        $this->assertEquals(480.00, (float) $multiArrivalProduct->fresh()->cost_price);

        // 5. Saving variant costs on out-of-stock variant product still works cleanly
        $varSaveRes = $this->actingAs($staff)->postJson(route('product-costs.update', $variantProduct->id), [
            'variant_costs' => [
                $v67->id => 200,
                $v77->id => 300,
            ],
        ]);
        $varSaveRes->assertOk()
            ->assertJsonPath('cost_price', 250)
            ->assertJsonPath('is_complete', true);
    }

    public function test_admin_can_view_and_manage_arrivage_costs_and_available_quantities_on_profitability_page(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole($adminRole);

        $product = Product::create([
            'name' => 'Godox AD200 Pro ArrivageAdminTest',
            'sku' => 'SKU-AD200-' . uniqid(),
            'price' => 3500.00,
            'cost_price' => 2000.00,
            'stock' => 12,
            'stock_quantity' => 12,
            'status' => 'active',
        ]);

        $b1 = StockBatch::create([
            'product_id' => $product->id,
            'source_type' => 'shipment',
            'reference' => 'ARR-GDX-101',
            'arrived_at' => now()->subDays(10),
            'initial_quantity' => 5,
            'remaining_quantity' => 2,
            'sold_quantity' => 3,
            'unit_cost' => 1900.00,
            'total_cost' => 9500.00,
            'status' => 'selling',
        ]);

        $b2 = StockBatch::create([
            'product_id' => $product->id,
            'source_type' => 'shipment',
            'reference' => 'ARR-GDX-102',
            'arrived_at' => now()->subDay(),
            'initial_quantity' => 10,
            'remaining_quantity' => 10,
            'sold_quantity' => 0,
            'unit_cost' => 2100.00,
            'total_cost' => 21000.00,
            'status' => 'waiting',
        ]);

        // 1. Admin GET product batches endpoint returns each arrivage with remaining_quantity, unit_cost, and margin_pct
        $getRes = $this->actingAs($admin)->getJson(route('reports.profitability.product-batches', $product->id));
        $getRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('product.total_available_from_batches', 12)
            ->assertJsonCount(2, 'batches');

        // 2. Admin POST updateProductBatches updates each arrivage cost and recalculates weighted PMP ((2*1800 + 10*2040)/12 = 2000)
        $postRes = $this->actingAs($admin)->postJson(route('reports.profitability.update-product-batches', $product->id), [
            'batch_costs' => [
                $b1->id => 1800.00,
                $b2->id => 2040.00,
            ],
        ]);
        $postRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('product.cost_price', 2000);

        $this->assertEquals(1800.00, (float) $b1->fresh()->unit_cost);
        $this->assertEquals(2040.00, (float) $b2->fresh()->unit_cost);
        $this->assertEquals(2000.00, (float) $product->fresh()->cost_price);

        // 3. Profitability Admin pages render cleanly with arrivage counts & available qty
        $this->actingAs($admin)->get(route('reports.profitability', ['search' => 'ArrivageAdminTest']))
            ->assertOk()
            ->assertSee('Gestion des Coûts &amp; Arrivages', false)
            ->assertSee('12 dispo');

        $this->actingAs($admin)->get(route('reports.profitability.costs', ['search' => 'ArrivageAdminTest']))
            ->assertOk()
            ->assertSee('12 dispo');
    }
}
