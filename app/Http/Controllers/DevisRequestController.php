<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DevisRequestController extends Controller
{
    /**
     * Display the dedicated separate page for checkout Devis requests (never mixed with Orders).
     */
    public function index(Request $request)
    {
        return app(OrderController::class)->devisRequests($request);
    }

    /**
     * Show details of a Devis request (reusing the rich order show workspace with Devis/Facture banner & controls).
     */
    public function show(Order $order)
    {
        if (!$order->isDevisRequest()) {
            return redirect()->route('orders.show', $order);
        }

        // Delegate rendering to OrderController::show which loads full item/store/history context
        return app(OrderController::class)->show($order);
    }

    /**
     * Switch a Devis request document type between 'devis' and 'facture' (or convert to Facture + optional status update),
     * enforcing the strict stock rule:
     * Stock is ONLY deducted when BOTH devis_document_type === 'facture' AND status is out of 'pending' (not 'cancelled').
     */
    public function updateDocumentAndStatus(Request $request, Order $order)
    {
        if (!$order->isDevisRequest()) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Cet enregistrement n\'est pas une demande de Devis.'], 422);
            }
            return redirect()->route('orders.show', $order);
        }

        $validated = $request->validate([
            'devis_document_type' => ['nullable', 'in:devis,facture'],
            'status' => ['nullable', 'in:pending,en_traitement,en_demande,reserved,processing,ready,shipped,delivered,cancelled,retour'],
            'en_traitement_reason' => ['nullable', 'string', 'max:1000'],
            'cancellation_reason' => ['nullable', 'string', 'max:1000'],
            'retour_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $newDocType = $validated['devis_document_type'] ?? ($order->devis_document_type ?: 'devis');
        $newStatus = $validated['status'] ?? $order->status;

        $cleanCancelReason = trim((string) ($validated['cancellation_reason'] ?? ''));
        if ($newStatus === 'cancelled' && $order->status !== 'cancelled' && $cleanCancelReason === '') {
            $msg = "Veuillez indiquer la raison d'annulation.";
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $cleanEnTraitementReason = trim((string) ($validated['en_traitement_reason'] ?? ''));
        if ($newStatus === 'en_traitement' && $cleanEnTraitementReason === '' && empty($order->en_traitement_reason)) {
            $msg = "Veuillez indiquer la raison de mise en traitement.";
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $cleanRetourReason = trim((string) ($validated['retour_reason'] ?? ''));
        if ($newStatus === 'retour' && $cleanRetourReason === '' && empty($order->retour_reason)) {
            $msg = "Veuillez indiquer la raison du retour.";
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        DB::transaction(function () use ($order, $newDocType, $newStatus, $cleanCancelReason, $cleanEnTraitementReason, $cleanRetourReason) {
            $oldDocType = (string) ($order->devis_document_type ?: 'devis');
            $oldStatus = (string) $order->status;
            $wasStockDeducted = (bool) $order->stock_deducted;

            // If reverting back to 'devis' or a non-deducted status while stock was already deducted, restore stock BEFORE saving
            $willDeduct = ($newDocType === 'facture') && in_array(strtolower($newStatus), Order::STOCK_DEDUCTED_STATUSES, true);
            if (!$willDeduct && $wasStockDeducted) {
                $restoreReason = match (true) {
                    $newStatus === 'cancelled' => "Annulation Devis/Facture #{$order->order_number}" . ($cleanCancelReason !== '' ? " : {$cleanCancelReason}" : ''),
                    $newStatus === 'retour' => "Retour Devis/Facture #{$order->order_number}" . ($cleanRetourReason !== '' ? " : {$cleanRetourReason}" : ''),
                    $newDocType === 'devis' => "Retour en Devis #{$order->order_number} (restitution stock)",
                    default => "Retour statut En attente Devis/Facture #{$order->order_number}",
                };
                $order->restoreStock(Auth::id(), $restoreReason);
            }

            $order->devis_document_type = $newDocType;
            $order->status = $newStatus;

            if ($newStatus === 'en_traitement') {
                if ($cleanEnTraitementReason !== '') {
                    $order->en_traitement_reason = $cleanEnTraitementReason;
                }
                $order->en_traitement_at = ($oldStatus !== 'en_traitement' || !$order->en_traitement_at) ? now() : $order->en_traitement_at;
                $order->en_traitement_by = ($oldStatus !== 'en_traitement' || !$order->en_traitement_by) ? Auth::id() : $order->en_traitement_by;
            } elseif ($oldStatus === 'en_traitement') {
                $order->en_traitement_reason = null;
                $order->en_traitement_at = null;
                $order->en_traitement_by = null;
            }

            if ($newStatus === 'cancelled') {
                if ($cleanCancelReason !== '') {
                    $order->cancellation_reason = $cleanCancelReason;
                }
                $order->cancelled_at = ($oldStatus !== 'cancelled' || !$order->cancelled_at) ? now() : $order->cancelled_at;
                $order->cancelled_by = ($oldStatus !== 'cancelled' || !$order->cancelled_by) ? Auth::id() : $order->cancelled_by;
            } elseif ($oldStatus === 'cancelled') {
                $order->cancellation_reason = null;
                $order->cancelled_at = null;
                $order->cancelled_by = null;
            }

            if ($newStatus === 'retour') {
                if ($cleanRetourReason !== '') {
                    $order->retour_reason = $cleanRetourReason;
                }
                $order->retour_at = ($oldStatus !== 'retour' || !$order->retour_at) ? now() : $order->retour_at;
                $order->retour_by = ($oldStatus !== 'retour' || !$order->retour_by) ? Auth::id() : $order->retour_by;
            } elseif ($oldStatus === 'retour') {
                $order->retour_reason = null;
                $order->retour_at = null;
                $order->retour_by = null;
            }
                $order->cancellation_reason = null;
                $order->cancelled_at = null;
                $order->cancelled_by = null;
            }

            if ($newStatus === 'delivered' && $oldStatus !== 'delivered' && $newDocType === 'facture') {
                $order->payment_status = 'paid';
                $order->paid_amount = $order->total;
                $order->remaining_amount = 0;
            }

            $order->save();

            // Ensure official Invoice (type = 'invoice') exists when converted to Facture
            if ($newDocType === 'facture') {
                $this->ensureOfficialInvoiceForDevis($order);
            }

            // Enforce exact stock deduction rule: ONLY when Facture AND status !== 'pending' && status !== 'cancelled'
            $order->refresh();
            $order->syncDevisStockState(
                Auth::id(),
                "Validation Facture & statut actif pour Devis #{$order->order_number}"
            );

            if ($order->customer_id && ($customer = $order->customer)) {
                $customer->recalculateMetrics();
            }

            if (class_exists(ActivityLog::class) && ($oldDocType !== $newDocType || $oldStatus !== $newStatus)) {
                ActivityLog::log(
                    'updated',
                    $order,
                    [
                        'old' => ['devis_document_type' => $oldDocType, 'status' => $oldStatus, 'stock_deducted' => $wasStockDeducted],
                        'new' => ['devis_document_type' => $newDocType, 'status' => $newStatus, 'stock_deducted' => (bool) $order->fresh()->stock_deducted],
                    ],
                    "Mise à jour Demande de Devis #{$order->order_number} (" . strtoupper($newDocType) . " • Statut : {$newStatus})"
                );
            }
        });

        $order->refresh()->load(['invoice', 'quote']);

        $stockNote = $order->stock_deducted
            ? 'Stock prélevé avec succès.'
            : ($order->isDevisFacture()
                ? 'Facture enregistrée (le stock sera prélevé dès que le statut quittera « En attente »).'
                : 'Enregistré en tant que Devis (aucun prélèvement de stock).');

        $message = "Demande #{$order->order_number} mise à jour. {$stockNote}";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'devis' => [
                    'id' => $order->id,
                    'devis_document_type' => $order->devis_document_type,
                    'status' => $order->status,
                    'stock_deducted' => (bool) $order->stock_deducted,
                    'invoice_id' => $order->invoice?->id,
                    'invoice_number' => $order->invoice?->invoice_number,
                    'quote_id' => $order->quote?->id,
                ],
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Create (or sync) the official Facture (`invoices.type = 'invoice'`) from the Devis request.
     */
    protected function ensureOfficialInvoiceForDevis(Order $order): Invoice
    {
        $existing = Invoice::where('order_id', $order->id)->where('type', 'invoice')->first();
        if ($existing) {
            return $existing;
        }

        $order->loadMissing('items.product');

        $taxRate = floatval(setting('tax_rate', 20));
        $shippingCost = floatval($order->shipping_cost ?? 0);
        $discountAmount = floatval($order->discount ?? 0);
        $totalAmount = floatval($order->total);

        $productsSubtotal = max(0, $totalAmount - $shippingCost + $discountAmount);
        $subtotalNet = $taxRate > 0 ? round($productsSubtotal / (1 + ($taxRate / 100)), 2) : $productsSubtotal;
        $taxAmount = round($productsSubtotal - $subtotalNet, 2);

        $invoice = Invoice::create([
            'invoice_number' => Invoice::generateInvoiceNumber(),
            'type' => 'invoice',
            'order_id' => $order->id,
            'customer_name' => $order->customer_name ?? 'Client',
            'customer_company' => $order->customer_company ?? null,
            'customer_email' => $order->customer_email ?? null,
            'customer_phone' => $order->customer_phone ?? null,
            'ice' => $order->ice ?? null,
            'customer_address' => $order->shipping_address ?? null,
            'subtotal' => $subtotalNet,
            'tax_amount' => $taxAmount,
            'tax_rate' => $taxRate,
            'discount_amount' => $discountAmount,
            'shipping_cost' => $shippingCost,
            'total_amount' => $totalAmount,
            'payment_method' => $order->payment_method ?? 'cod',
            'payment_status' => $order->payment_status === 'paid' ? 'paid' : 'unpaid',
            'stock_deducted' => (bool) $order->stock_deducted,
            'with_stamp' => true,
            'issued_at' => now(),
            'created_by' => Auth::id() ?? $order->user_id ?? \App\Models\User::value('id'),
        ]);

        foreach ($order->items as $orderItem) {
            $invoice->items()->create([
                'product_id' => $orderItem->product_id,
                'variant_id' => $orderItem->variant_id,
                'product_name' => $orderItem->product_name,
                'variant_name' => $orderItem->variant_name,
                'product_sku' => $orderItem->product_sku ?? ($orderItem->product?->sku ?? null),
                'quantity' => (int) $orderItem->quantity,
                'unit_price' => round((float) $orderItem->price, 2),
                'total_price' => round((float) ($orderItem->subtotal ?? ($orderItem->price * $orderItem->quantity)), 2),
            ]);
        }

        return $invoice;
    }
}
