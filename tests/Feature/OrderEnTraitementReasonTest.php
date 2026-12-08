<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrderEnTraitementReasonTest extends TestCase
{
    use DatabaseTransactions;

    private function actingAsAdmin(): User
    {
        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole($role);
        $this->actingAs($admin);

        return $admin;
    }

    private function createPendingOrder(): Order
    {
        return Order::create([
            'order_number' => 'ORD-TR-' . strtoupper(uniqid()),
            'customer_name' => 'Client Traitement',
            'customer_email' => 'traitement@example.com',
            'customer_phone' => '0611223344',
            'shipping_address' => 'Casablanca',
            'shipping_city' => 'Casablanca',
            'shipping_zip' => '20000',
            'shipping_country' => 'Morocco',
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'cod',
            'subtotal' => 1500.00,
            'tax' => 0,
            'shipping_cost' => 0,
            'discount' => 0,
            'total' => 1500.00,
        ]);
    }

    public function test_quick_status_from_pending_to_en_traitement_requires_and_saves_reason(): void
    {
        $admin = $this->actingAsAdmin();
        $order = $this->createPendingOrder();

        // 1. Missing reason -> 422 validation error
        $failRes = $this->postJson("/orders/{$order->id}/quick-status", [
            'status' => 'en_traitement',
            'en_traitement_reason' => '   ',
        ]);

        $failRes->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['en_traitement_reason']]);
        $this->assertEquals('pending', $order->fresh()->status);

        // 2. Valid reason -> 200 and persisted
        $reason = 'Client a demandé d\'être rappelé plus tard';
        $okRes = $this->postJson("/orders/{$order->id}/quick-status", [
            'status' => 'en_traitement',
            'en_traitement_reason' => $reason,
        ]);

        $okRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.status', 'en_traitement')
            ->assertJsonPath('order.en_traitement_reason', $reason);

        $fresh = $order->fresh();
        $this->assertEquals('en_traitement', $fresh->status);
        $this->assertEquals($reason, $fresh->en_traitement_reason);
        $this->assertNotNull($fresh->en_traitement_at);
        $this->assertEquals($admin->id, $fresh->en_traitement_by);

        // 3. Show & Index views render the saved reason and preset config
        $showRes = $this->get(route('orders.show', $fresh->id));
        $showRes->assertOk()
            ->assertSee($reason)
            ->assertSee('Commande En Traitement');

        $indexRes = $this->get(route('orders.index'));
        $indexRes->assertOk()
            ->assertSee('ORDER_EN_TRAITEMENT_PRESETS');

        // 4. Moving from en_traitement to processing clears active en_traitement fields
        $nextRes = $this->postJson("/orders/{$order->id}/quick-status", [
            'status' => 'processing',
        ]);
        $nextRes->assertOk()->assertJsonPath('order.status', 'processing');

        $cleared = $order->fresh();
        $this->assertNull($cleared->en_traitement_reason);
        $this->assertNull($cleared->en_traitement_at);
        $this->assertNull($cleared->en_traitement_by);

        // 5. Moving back to en_traitement from a non-pending status (processing) ALSO requires reason
        $failFromProcessing = $this->postJson("/orders/{$order->id}/quick-status", [
            'status' => 'en_traitement',
            'en_traitement_reason' => '',
        ]);
        $failFromProcessing->assertStatus(422)
            ->assertJsonStructure(['errors' => ['en_traitement_reason']]);

        $okFromProcessing = $this->postJson("/orders/{$order->id}/quick-status", [
            'status' => 'en_traitement',
            'en_traitement_reason' => 'Vérification disponibilité stock / dépôt',
        ]);
        $okFromProcessing->assertOk()
            ->assertJsonPath('order.status', 'en_traitement')
            ->assertJsonPath('order.en_traitement_reason', 'Vérification disponibilité stock / dépôt');
    }

    public function test_edit_order_update_from_any_status_to_en_traitement_requires_reason(): void
    {
        $admin = $this->actingAsAdmin();
        $order = $this->createPendingOrder();
        $order->update(['status' => 'reserved']);

        // Missing reason -> validation error on en_traitement_reason
        $failRes = $this->from(route('orders.edit', $order->id))
            ->put(route('orders.update', $order->id), [
                'status' => 'en_traitement',
                'payment_status' => 'pending',
                'en_traitement_reason' => '',
            ]);

        $failRes->assertRedirect(route('orders.edit', $order->id))
            ->assertSessionHasErrors(['en_traitement_reason']);

        // Valid reason -> updates cleanly
        $okRes = $this->put(route('orders.update', $order->id), [
            'status' => 'en_traitement',
            'payment_status' => 'pending',
            'en_traitement_reason' => 'En attente de confirmation WhatsApp',
        ]);

        $okRes->assertSessionHasNoErrors();
        $fresh = $order->fresh();
        $this->assertEquals('en_traitement', $fresh->status);
        $this->assertEquals('En attente de confirmation WhatsApp', $fresh->en_traitement_reason);
        $this->assertEquals($admin->id, $fresh->en_traitement_by);
    }
}
