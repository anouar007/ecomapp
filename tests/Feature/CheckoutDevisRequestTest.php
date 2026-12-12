<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CheckoutDevisRequestTest extends TestCase
{
    use DatabaseTransactions;

    protected function createAdminUser(): User
    {
        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $user = User::create([
            'name' => 'Admin Devis Test',
            'email' => 'admin_devis_' . Str::random(6) . '@test.local',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole($role);

        return $user;
    }

    protected function createStockedProduct(int $qty = 10): array
    {
        $store = Store::where('is_active', true)->orderByDesc('is_default')->first()
            ?? Store::create([
                'name' => 'Magasin Devis Test',
                'code' => 'DEV-ST-' . Str::upper(Str::random(4)),
                'city' => 'Casablanca',
                'is_active' => true,
                'is_default' => true,
            ]);

        $category = Category::first() ?? Category::create([
            'name' => 'Cat Devis Test',
            'slug' => 'cat-devis-' . Str::lower(Str::random(5)),
            'is_active' => true,
        ]);

        $product = Product::create([
            'name' => 'Camera Devis Test ' . Str::upper(Str::random(4)),
            'slug' => 'camera-devis-test-' . Str::lower(Str::random(6)),
            'sku' => 'SKU-DEV-' . Str::upper(Str::random(5)),
            'category_id' => $category->id,
            'price' => 4500.00,
            'cost_price' => 3000.00,
            'stock' => $qty,
            'stock_quantity' => $qty,
            'track_inventory' => true,
            'force_in_stock' => false,
            'status' => 'active',
        ]);

        ProductStock::updateOrCreate(
            ['product_id' => $product->id, 'store_id' => $store->id],
            ['quantity' => $qty, 'min_quantity' => 1]
        );

        return [$product, $store];
    }

    public function test_checkout_confirmed_as_devis_does_not_deduct_stock_and_stays_on_separate_admin_page(): void
    {
        $admin = $this->createAdminUser();
        [$product, $store] = $this->createStockedProduct(10);

        // Render checkout page and ensure Devis option is visible
        $cart = [
            (string) $product->id => [
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => 4500.00,
                'quantity' => 3,
                'image' => null,
            ],
        ];

        $this->withSession(['cart' => $cart])
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Demande de Devis', false);

        // Submit checkout as 'devis'
        $response = $this->withSession(['cart' => $cart])->post(route('checkout.store'), [
            'checkout_type' => 'devis',
            'customer_name' => 'Youssef B2B Client',
            'customer_company' => 'Atlas Production SARL',
            'ice' => '001122334455667',
            'customer_email' => 'youssef.devis@test.local',
            'customer_phone' => '0612345678',
            'customer_phone_confirmation' => '0612345678',
            'delivery_method' => 'delivery',
            'shipping_address' => '123 Bd Zerktouni',
            'shipping_city' => 'Casablanca',
        ]);
        $response->assertSessionHasNoErrors();

        $devis = Order::where('customer_email', 'youssef.devis@test.local')->latest('id')->first();
        $this->assertNotNull($devis, 'Devis request record must be created.');
        $response->assertRedirect(route('checkout.success', ['order' => $devis->id]));

        // Verify Devis flags & linked Quote
        $this->assertTrue($devis->is_devis);
        $this->assertSame('devis', $devis->devis_document_type);
        $this->assertSame('pending', $devis->status);
        $this->assertFalse((bool) $devis->stock_deducted);
        $this->assertStringStartsWith('DEV-', $devis->order_number);
        $this->assertNotNull($devis->quote, 'Official Quote (Devis) document must be created.');

        // CRITICAL: Product stock, store stock, and inventory movements MUST be untouched
        $this->assertSame(10, (int) $product->fresh()->stock);
        $this->assertSame(10, (int) ProductStock::where('product_id', $product->id)->where('store_id', $store->id)->value('quantity'));
        $this->assertSame(0, InventoryMovement::where('reference_type', 'order')->where('reference_id', $devis->id)->count());

        // Confirmation page displays Devis confirmation and does NOT expose post-purchase stock upsell
        $this->get(route('checkout.success', ['order' => $devis->id]))
            ->assertOk()
            ->assertSee('Merci pour votre demande de Devis', false)
            ->assertSee('Atlas Production SARL', false);

        // SEPARATE ADMIN PAGE CHECK:
        // Must NOT appear on /orders (Website) or /orders/pos (POS)
        $this->actingAs($admin)->get(route('orders.index'))
            ->assertOk()
            ->assertDontSee($devis->order_number);

        $this->actingAs($admin)->get(route('orders.pos'))
            ->assertOk()
            ->assertDontSee($devis->order_number);

        // Appears on /orders/all (with Devis tag) and on /devis-requests
        $this->actingAs($admin)->get(route('orders.all', ['doc_type' => 'devis']))
            ->assertOk()
            ->assertSee($devis->order_number)
            ->assertSee('Devis', false);

        // MUST appear on separate /devis-requests page
        $this->actingAs($admin)->get(route('devis-requests.index'))
            ->assertOk()
            ->assertSee($devis->order_number)
            ->assertSee('Youssef B2B Client', false)
            ->assertSee('Non prélevé', false);
    }

    public function test_stock_is_only_deducted_when_both_converted_to_facture_and_status_leaves_en_attente(): void
    {
        $admin = $this->createAdminUser();
        [$product, $store] = $this->createStockedProduct(10);

        $cart = [
            (string) $product->id => [
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => 4500.00,
                'quantity' => 4,
                'image' => null,
            ],
        ];

        $this->withSession(['cart' => $cart])->post(route('checkout.store'), [
            'checkout_type' => 'devis',
            'customer_name' => 'Karim Studio',
            'customer_email' => 'karim.studio@test.local',
            'customer_phone' => '0622334455',
            'customer_phone_confirmation' => '0622334455',
            'delivery_method' => 'delivery',
            'shipping_address' => 'Quartier Gauthier',
            'shipping_city' => 'Casablanca',
        ]);

        $devis = Order::where('customer_email', 'karim.studio@test.local')->latest('id')->firstOrFail();
        $this->assertSame(10, (int) $product->fresh()->stock);

        // CASE 1: Change status from 'pending' (En attente) to 'processing' (En cours), STILL 'devis' -> NO stock deduction!
        $this->actingAs($admin)->postJson(route('devis-requests.workflow', $devis), [
            'status' => 'processing',
        ])->assertOk()->assertJsonPath('devis.stock_deducted', false);

        $this->assertSame('devis', $devis->fresh()->devis_document_type);
        $this->assertSame('processing', $devis->fresh()->status);
        $this->assertFalse((bool) $devis->fresh()->stock_deducted);
        $this->assertSame(10, (int) $product->fresh()->stock);

        // Revert back to 'pending' (En attente) and convert to 'facture' -> STILL 'pending', so NO stock deduction!
        $this->actingAs($admin)->postJson(route('devis-requests.workflow', $devis), [
            'devis_document_type' => 'facture',
            'status' => 'pending',
        ])->assertOk()->assertJsonPath('devis.stock_deducted', false);

        $this->assertSame('facture', $devis->fresh()->devis_document_type);
        $this->assertSame('pending', $devis->fresh()->status);
        $this->assertNotNull($devis->fresh()->invoice, 'Official Facture record must exist.');
        $this->assertFalse((bool) $devis->fresh()->stock_deducted);
        $this->assertSame(10, (int) $product->fresh()->stock);

        // Once converted to Facture, it MUST appear on /orders/all with the Facture tag (still not on /orders/pos)
        $this->actingAs($admin)->get(route('orders.all'))
            ->assertOk()
            ->assertSee($devis->order_number)
            ->assertSee('Facture', false);

        $this->actingAs($admin)->get(route('orders.pos'))
            ->assertOk()
            ->assertDontSee($devis->order_number);

        // CASE 3: Now BOTH conditions are met: Document is 'facture' AND status changes from 'pending' -> 'processing'!
        // Stock MUST now be deducted (10 - 4 = 6) exactly once!
        $this->actingAs($admin)->postJson(route('devis-requests.workflow', $devis), [
            'status' => 'processing',
        ])->assertOk()->assertJsonPath('devis.stock_deducted', true);

        $this->assertTrue((bool) $devis->fresh()->stock_deducted);
        $this->assertSame(6, (int) $product->fresh()->stock);
        $this->assertSame(6, (int) ProductStock::where('product_id', $product->id)->where('store_id', $store->id)->value('quantity'));

        // Changing status further to 'shipped' or 'delivered' does NOT double-deduct stock
        $this->actingAs($admin)->postJson(route('devis-requests.workflow', $devis), [
            'status' => 'shipped',
        ])->assertOk()->assertJsonPath('devis.stock_deducted', true);
        $this->assertSame(6, (int) $product->fresh()->stock);

        // Reverting status back to 'pending' (En attente) cleanly restores stock back to 10
        $this->actingAs($admin)->postJson(route('devis-requests.workflow', $devis), [
            'status' => 'pending',
        ])->assertOk()->assertJsonPath('devis.stock_deducted', false);
        $this->assertSame(10, (int) $product->fresh()->stock);

        // Also test reverse order via OrderController::quickUpdateStatus:
        // Move Facture out of pending via quick-status -> deducts stock to 6!
        $this->actingAs($admin)->postJson(route('orders.quick-status', $devis), [
            'status' => 'ready',
        ])->assertOk();
        $this->assertTrue((bool) $devis->fresh()->stock_deducted);
        $this->assertSame(6, (int) $product->fresh()->stock);

        // Move to en_traitement and then from en_traitement to processing
        $this->actingAs($admin)->postJson(route('orders.quick-status', $devis), [
            'status' => 'en_traitement',
            'en_traitement_reason' => 'Vérification stock',
        ])->assertOk();
        $this->assertSame('en_traitement', $devis->fresh()->status);

        $this->actingAs($admin)->postJson(route('orders.quick-status', $devis), [
            'status' => 'processing',
        ])->assertOk();
        $this->assertSame('processing', $devis->fresh()->status);

        // Test full lifecycle transitions: processing -> delivered -> cancelled -> pending
        $this->actingAs($admin)->postJson(route('orders.quick-status', $devis), [
            'status' => 'delivered',
        ])->assertOk();
        $this->assertSame('delivered', $devis->fresh()->status);
        $this->assertTrue((bool) $devis->fresh()->stock_deducted);

        $this->actingAs($admin)->postJson(route('orders.quick-status', $devis), [
            'status' => 'cancelled',
            'cancellation_reason' => 'Client a annulé',
        ])->assertOk();
        $this->assertSame('cancelled', $devis->fresh()->status);
        $this->assertFalse((bool) $devis->fresh()->stock_deducted);
        $this->assertSame(10, (int) $product->fresh()->stock);

        $this->actingAs($admin)->postJson(route('orders.quick-status', $devis), [
            'status' => 'pending',
        ])->assertOk();
        $this->assertSame('pending', $devis->fresh()->status);
        $this->assertFalse((bool) $devis->fresh()->stock_deducted);
    }
}
