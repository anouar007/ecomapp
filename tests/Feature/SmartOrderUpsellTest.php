<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\SmartOrderUpsellService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SmartOrderUpsellTest extends TestCase
{
    use DatabaseTransactions;

    public function test_smart_upsell_filters_incompatible_ecosystems_diversifies_buckets_and_supports_add_and_undo(): void
    {
        $sonyBrand = Brand::create([
            'name' => 'Sony Upsell ' . uniqid(),
            'slug' => 'sony-upsell-' . uniqid(),
            'status' => 'active',
        ]);

        $canonBrand = Brand::create([
            'name' => 'Canon Upsell ' . uniqid(),
            'slug' => 'canon-upsell-' . uniqid(),
            'status' => 'active',
        ]);

        $cat = Category::create([
            'name' => 'Cameras Upsell ' . uniqid(),
            'slug' => 'cameras-upsell-' . uniqid(),
            'status' => 'active',
        ]);

        $camera = Product::create([
            'name' => 'Sony Alpha A7 IV Boîtier',
            'sku' => 'SKU-CAM-' . uniqid(),
            'price' => 24000.00,
            'stock' => 5,
            'stock_quantity' => 5,
            'status' => 'active',
            'brand_id' => $sonyBrand->id,
            'category_id' => $cat->id,
        ]);

        // Incompatible Canon battery should NEVER be recommended for a Sony Alpha camera
        $incompatibleCanon = Product::create([
            'name' => 'Batterie Canon LP-E6NH EOS R5',
            'sku' => 'SKU-INC-' . uniqid(),
            'price' => 750.00,
            'stock' => 15,
            'stock_quantity' => 15,
            'status' => 'active',
            'brand_id' => $canonBrand->id,
            'category_id' => $cat->id,
        ]);

        // 5 diverse compatible accessories + 1 duplicate-bucket SD card to verify diversity
        $accessories = [];
        foreach ([
            ['Carte Mémoire SDXC 128GB Pro', 450.00, 'Compatible avec Sony A7 IV'],
            ['Carte Mémoire SDXC 256GB Extra', 800.00, 'Carte rapide'],
            ['Batterie NP-FZ100 Sony', 850.00, 'Batterie officielle pour A7 IV'],
            ['Sac Caméra Professionnel', 650.00, 'Transport sécurisé'],
            ['Trépied Vidéo Fluide', 1200.00, 'Stabilité studio'],
            ['Micro Cravate Sans Fil', 950.00, 'Audio clair'],
        ] as [$name, $price, $desc]) {
            $accessories[] = Product::create([
                'name' => $name,
                'description' => $desc,
                'sku' => 'SKU-ACC-' . uniqid(),
                'price' => $price,
                'stock' => 10,
                'stock_quantity' => 10,
                'status' => 'active',
                'brand_id' => $sonyBrand->id,
                'category_id' => $cat->id,
            ]);
        }

        $order = Order::create([
            'order_number' => 'ORD-UP-' . strtoupper(uniqid()),
            'customer_name' => 'Client Upsell',
            'customer_email' => 'upsell@example.com',
            'customer_phone' => '0612345678',
            'shipping_address' => 'Casablanca',
            'shipping_city' => 'Casablanca',
            'shipping_zip' => '20000',
            'shipping_country' => 'Morocco',
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'cod',
            'stock_deducted' => true,
            'subtotal' => 24000.00,
            'tax' => 0,
            'shipping_cost' => 0,
            'discount' => 0,
            'total' => 24000.00,
        ]);

        $mainOrderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $camera->id,
            'product_name' => $camera->name,
            'product_sku' => $camera->sku,
            'quantity' => 1,
            'price' => 24000.00,
            'subtotal' => 24000.00,
        ]);

        // 1. Service returns 5 diverse, compatible products (excludes ordered camera AND incompatible Canon battery)
        $recs = app(SmartOrderUpsellService::class)->getRecommendationsForOrder($order, 5);
        $this->assertCount(5, $recs);
        $this->assertFalse($recs->pluck('id')->contains($camera->id));
        $this->assertFalse($recs->pluck('id')->contains($incompatibleCanon->id));

        // Verify diversity: at least 4 distinct buckets represented across the 5 recommendations
        $this->assertGreaterThanOrEqual(4, $recs->pluck('bucket')->unique()->count());

        // 2. Success page renders pro modal + reopen banner for the session that placed the order
        $successRes = $this->withSession(['checkout_recent_order_id' => $order->id])
            ->get(route('checkout.success', ['order' => $order->id]));

        $successRes->assertOk()
            ->assertSee('smartUpsellModal')
            ->assertSee('upsell-reopen-banner')
            ->assertSee('Complétez votre équipement');

        // 3. One-click upsell with quantity=2 adds accessory directly to the order and returns order_item_id
        Mail::fake();
        $chosen = $accessories[0]; // 450 DH, stock 10
        $addRes = $this->withSession(['checkout_recent_order_id' => $order->id])
            ->postJson(route('checkout.success.add-upsell', ['order' => $order->id]), [
                'product_id' => $chosen->id,
                'quantity' => 2,
            ]);

        $addRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order_total', 24900);

        Mail::assertSent(\App\Mail\OrderConfirmation::class, function ($mail) use ($order) {
            return $mail->hasTo($order->customer_email) && $mail->isUpdated === true;
        });

        $addedOrderItemId = (int) $addRes->json('order_item_id');
        $this->assertGreaterThan(0, $addedOrderItemId);
        $this->assertEquals(24900.00, (float) $order->fresh()->total);
        $this->assertEquals(8, (int) $chosen->fresh()->stock);

        // 3b. Confirmation email renders cleanly and its order link ALWAYS works (even without session after upsell add)
        $mailable = new \App\Mail\OrderConfirmation($order->fresh());
        $emailHtml = $mailable->render();
        $expectedEmailUrl = route('checkout.success', ['order' => $order->order_number]);
        $this->assertStringContainsString('Merci pour votre commande !', $emailHtml);
        $this->assertStringContainsString($expectedEmailUrl, $emailHtml);

        $this->flushSession()
            ->get($expectedEmailUrl)
            ->assertOk()
            ->assertSee($mainOrderItem->product_name)
            ->assertSee($chosen->name);

        // Re-seed session for undo assertions below
        $this->withSession([
            'checkout_recent_order_id' => $order->id,
            'checkout_upsell_item_ids' => [$order->id => [$addedOrderItemId]],
        ]);

        // 4. Cannot remove the original main order item via upsell undo endpoint (403)
        $blockMainRemove = $this->postJson(route('checkout.success.remove-upsell', [
            'order' => $order->id,
            'item' => $mainOrderItem->id,
        ]));
        $blockMainRemove->assertStatus(403);

        // 5. Undo removes the upsell item and restores order total & stock
        $undoRes = $this->postJson(route('checkout.success.remove-upsell', [
            'order' => $order->id,
            'item' => $addedOrderItemId,
        ]));
        $undoRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order_total', 24000);

        $this->assertEquals(24000.00, (float) $order->fresh()->total);
        $this->assertEquals(10, (int) $chosen->fresh()->stock);

        // 6. Unauthorized visitor without matching session is blocked (403)
        $unauthRes = $this->flushSession()
            ->postJson(route('checkout.success.add-upsell', ['order' => $order->id]), [
                'product_id' => $accessories[2]->id,
                'quantity' => 1,
            ]);
        $unauthRes->assertStatus(403);
    }
}
