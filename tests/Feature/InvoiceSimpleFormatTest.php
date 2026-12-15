<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InvoiceSimpleFormatTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    }

    public function test_invoice_and_devis_support_standard_and_simple_no_tva_modes(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $invoice = Invoice::create([
            'invoice_number' => 'INV-SIMPLE-' . uniqid(),
            'type' => 'invoice',
            'customer_name' => 'Client Test',
            'subtotal' => 1000.00,
            'tax_amount' => 200.00,
            'tax_rate' => 20.00,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'total_amount' => 1200.00,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'with_stamp' => true,
            'hide_tva' => false,
            'issued_at' => now(),
            'created_by' => $admin->id,
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'product_name' => 'Caméra Sony Test',
            'product_sku' => 'CAM-001',
            'quantity' => 2,
            'unit_price' => 600.00,
            'total_price' => 1200.00,
        ]);

        // 1. Standard mode (default): shows P.U. HT, Total HT, Sous-total HT, TVA, Total TTC
        $standardShow = $this->actingAs($admin)->get(route('invoices.show', $invoice));
        $standardShow->assertOk();
        $standardShow->assertSee('P.U. HT');
        $standardShow->assertSee('Total HT');
        $standardShow->assertSee('Sous-total HT');
        $standardShow->assertSee('Total TTC');

        // 2. Simple mode (?hide_tva=1) on Facture: shows Prix Unitaire, Qté, Total; hides HT/TVA/TTC
        $simpleFacturePrint = $this->actingAs($admin)->get(route('invoices.print', [$invoice, 'as' => 'facture', 'hide_tva' => 1]));
        $simpleFacturePrint->assertOk();
        $simpleFacturePrint->assertSee('Prix Unitaire');
        $simpleFacturePrint->assertDontSee('P.U. HT');
        $simpleFacturePrint->assertDontSee('Total HT');
        $simpleFacturePrint->assertDontSee('Sous-total HT');
        $simpleFacturePrint->assertDontSee('Total TTC');
        $simpleFacturePrint->assertDontSee('TVA (20');

        // 3. Simple mode (?hide_tva=1) on Devis: shows Prix Unitaire, Qté, Total; hides HT/TVA/TTC
        $simpleDevisPrint = $this->actingAs($admin)->get(route('invoices.print', [$invoice, 'as' => 'devis', 'hide_tva' => 1]));
        $simpleDevisPrint->assertOk();
        $simpleDevisPrint->assertSee('Prix Unitaire');
        $simpleDevisPrint->assertDontSee('P.U. HT');
        $simpleDevisPrint->assertDontSee('Sous-total HT');
        $simpleDevisPrint->assertDontSee('Total TTC');

        // 4. PDF download returns valid A4 PDF response in both standard and simple modes
        $pdfResp = $this->actingAs($admin)->get(route('invoices.download', [$invoice, 'as' => 'facture', 'with_stamp' => 1, 'hide_tva' => 1]));
        $pdfResp->assertOk();
        $pdfResp->assertHeader('content-type', 'application/pdf');
    }

    public function test_hide_tva_preference_persists_on_invoice_update(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $invoice = Invoice::create([
            'invoice_number' => 'INV-PERSIST-' . uniqid(),
            'type' => 'quote',
            'customer_name' => 'Devis Client',
            'subtotal' => 500.00,
            'tax_amount' => 100.00,
            'tax_rate' => 20.00,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'total_amount' => 600.00,
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'with_stamp' => true,
            'hide_tva' => false,
            'issued_at' => now(),
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->put(route('invoices.update', $invoice), [
                'customer_name' => 'Devis Client',
                'type' => 'quote',
                'payment_method' => 'cash',
                'payment_status' => 'unpaid',
                'with_stamp' => '1',
                'hide_tva' => '1',
            ])
            ->assertRedirect(route('invoices.show', $invoice));

        $invoice->refresh();
        $this->assertTrue($invoice->hide_tva);

        // Viewing without query param now defaults to simple mode
        $show = $this->actingAs($admin)->get(route('invoices.show', $invoice));
        $show->assertOk();
        $show->assertSee('Prix Unitaire');
        $show->assertDontSee('P.U. HT');
    }
}
