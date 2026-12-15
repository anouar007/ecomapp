<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceController extends Controller
{
    /**
     * Display a listing of invoices.
     */
    public function index(Request $request)
    {
        $query = Invoice::with(['items.product.images', 'items.product.primaryImage', 'items.variant', 'creator', 'order']);

        // Search by invoice number or customer name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'LIKE', "%{$search}%")
                  ->orWhere('customer_name', 'LIKE', "%{$search}%")
                  ->orWhere('customer_email', 'LIKE', "%{$search}%");
            });
        }

        // Filter by payment status
        if ($request->filled('status')) {
            $query->byStatus($request->status);
        }

        // Filter by type
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Filter by payment method
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        // Filter by date range
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->byDateRange($request->start_date, $request->end_date);
        }

        // Filter by stamp
        if ($request->filled('with_stamp')) {
            if ($request->with_stamp === '1' || $request->with_stamp === 'yes' || $request->with_stamp === 'true') {
                $query->where('with_stamp', true);
            } elseif ($request->with_stamp === '0' || $request->with_stamp === 'no' || $request->with_stamp === 'false') {
                $query->where('with_stamp', false);
            }
        }

        $invoices = $query->orderBy('created_at', 'desc')->paginate(15);

        // Calculate summary statistics
        $stats = [
            'total_invoices' => Invoice::where('type', 'invoice')->count(),
            'total_quotes' => Invoice::where('type', 'quote')->count(),
            'paid_amount' => Invoice::where('type', 'invoice')->byStatus('paid')->sum('total_amount'),
            'unpaid_amount' => Invoice::where('type', 'invoice')->byStatus('unpaid')->sum('total_amount'),
            'paid_count' => Invoice::where('type', 'invoice')->byStatus('paid')->count(),
            'unpaid_count' => Invoice::where('type', 'invoice')->byStatus('unpaid')->count(),
            'total_revenue' => Invoice::where('type', 'invoice')->where('payment_status', '!=', 'cancelled')->sum('total_amount'),
        ];

        return view('invoices.index', compact('invoices', 'stats'));
    }

    /**
     * Show the form for creating a new invoice.
     */
    public function create()
    {
        $products = Product::with(['images', 'primaryImage'])->where('status', 'active')->get();
        $customers = \App\Models\Customer::all();
        return view('invoices.create', compact('products', 'customers'));
    }

    /**
     * Store a newly created invoice.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'nullable|email|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'customer_address' => 'nullable|string',
            'ice' => 'nullable|string',
            'type' => 'required|in:invoice,quote',
            'payment_method' => 'required|in:cash,card,bank_transfer,cod,other',
            'payment_status' => 'required|in:paid,unpaid,partial,cancelled',
            'with_stamp' => 'nullable',
            'hide_tva' => 'nullable',
            'notes' => 'nullable|string',
            'due_date' => 'nullable|date',
            'shipping_cost' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable',
            'items.*.product_name' => 'nullable|string|max:255',
            'items.*.product_sku' => 'nullable|string|max:100',
            'items.*.unit_price_ht' => 'nullable|numeric|min:0',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        try {
            DB::beginTransaction();

            // Get dynamic tax rate from settings
            $taxRate = floatval(setting('tax_rate', 20));
            $shippingCost = floatval($request->input('shipping_cost', 0));

            // Calculate totals
            $subtotalNet = 0;
            $itemsData = [];

            foreach ($validated['items'] as $index => $item) {
                $rawProductId = $item['product_id'] ?? null;
                $productId = (!empty($rawProductId) && $rawProductId !== 'custom') ? intval($rawProductId) : null;
                $product = $productId ? Product::find($productId) : null;

                $productName = !empty($item['product_name']) 
                    ? trim($item['product_name']) 
                    : ($product ? $product->name : null);

                if (!$productName) {
                    if (!$product) {
                        continue;
                    }
                    $productName = $product->name;
                }

                $productSku = !empty($item['product_sku']) 
                    ? trim($item['product_sku']) 
                    : ($product ? $product->sku : null);

                $quantity = max(1, intval($item['quantity'] ?? 1));

                // Determine unit price HT & unit price TTC
                if (isset($item['unit_price_ht']) && is_numeric($item['unit_price_ht'])) {
                    $unitPriceHt = floatval($item['unit_price_ht']);
                    $unitPriceTtc = $taxRate > 0 ? round($unitPriceHt * (1 + ($taxRate / 100)), 2) : $unitPriceHt;
                } elseif (isset($item['unit_price']) && is_numeric($item['unit_price'])) {
                    $unitPriceTtc = floatval($item['unit_price']);
                    $unitPriceHt = $taxRate > 0 ? round($unitPriceTtc / (1 + ($taxRate / 100)), 2) : $unitPriceTtc;
                } elseif ($product) {
                    $unitPriceTtc = floatval($product->active_price);
                    $unitPriceHt = $taxRate > 0 ? round($unitPriceTtc / (1 + ($taxRate / 100)), 2) : $unitPriceTtc;
                } else {
                    $unitPriceHt = 0;
                    $unitPriceTtc = 0;
                }

                $totalPriceTtc = round($unitPriceTtc * $quantity, 2);
                $totalPriceHt = round($unitPriceHt * $quantity, 2);
                $subtotalNet += $totalPriceHt;

                $itemsData[] = [
                    'product_id' => $product ? $product->id : null,
                    'product_name' => $productName,
                    'product_sku' => $productSku,
                    'quantity' => $quantity,
                    'unit_price' => $unitPriceTtc,
                    'total_price' => $totalPriceTtc,
                ];
            }

            if (empty($itemsData)) {
                return back()->withErrors(['items' => 'Veuillez ajouter au moins un produit valide.'])->withInput();
            }

            $taxAmount = round($subtotalNet * ($taxRate / 100), 2);
            $totalAmount = round($subtotalNet + $taxAmount + $shippingCost, 2);

            // Create invoice
            $invoice = Invoice::create([
                'invoice_number' => Invoice::generateInvoiceNumber(),
                'type' => $validated['type'],
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'] ?? null,
                'customer_phone' => $validated['customer_phone'] ?? null,
                'customer_address' => $validated['customer_address'] ?? null,
                'ice' => $validated['ice'] ?? null,
                'subtotal' => $subtotalNet,
                'tax_amount' => $taxAmount,
                'tax_rate' => $taxRate,
                'discount_amount' => 0,
                'shipping_cost' => $shippingCost,
                'total_amount' => $totalAmount,
                'payment_method' => $validated['payment_method'],
                'payment_status' => $validated['payment_status'],
                'with_stamp' => $request->has('with_stamp') ? $request->boolean('with_stamp') : true,
                'hide_tva' => $request->boolean('hide_tva'),
                'notes' => $validated['notes'] ?? null,
                'issued_at' => now(),
                'due_date' => $validated['due_date'] ?? null,
                'created_by' => Auth::id(),
            ]);

            // Create invoice items
            foreach ($itemsData as $itemData) {
                $invoice->items()->create($itemData);
            }

            // Create Accounting Entry
            $this->createAccountingEntry($invoice);

            // Deduct stock if paid
            if ($invoice->type === 'invoice' && $invoice->payment_status === 'paid' && !$invoice->stock_deducted) {
                $fifo = app(\App\Services\FifoBatchService::class);
                foreach ($invoice->items as $item) {
                    if ($item->product) {
                        $item->product->decrement('stock', $item->quantity);
                        $fifo->allocateForSale(
                            $item->product,
                            (int) $item->quantity,
                            (float) $item->unit_price,
                            [
                                'invoice_id' => $invoice->id,
                                'variant_id' => $item->variant_id ? (int) $item->variant_id : null,
                            ]
                        );
                    }
                }
                $invoice->update(['stock_deducted' => true]);
            }

            DB::commit();

            // Reconcile customer balance delta without overwriting manual ledger entries
            if ($delta = $this->invoiceOutstandingAmount($invoice)) {
                if ($customer = $this->resolveCustomerForInvoice($invoice)) {
                    $customer->applyBalanceDelta($delta);
                }
            }

            return redirect()->route('invoices.show', $invoice)
                ->with('success', 'Invoice created successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to create invoice: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Display the specified invoice.
     */
    public function show(Request $request, Invoice $invoice)
    {
        $invoice->load(['items.product.images', 'items.product.primaryImage', 'items.variant', 'creator', 'order', 'payments']);
        
        $docType = $request->get('as', $request->get('type'));
        if ($docType && in_array(strtolower($docType), ['devis', 'quote'])) {
            $invoice->view_as = 'quote';
        } elseif ($docType && in_array(strtolower($docType), ['facture', 'invoice'])) {
            $invoice->view_as = 'invoice';
        }

        $withStamp = $request->has('with_stamp') ? $request->boolean('with_stamp') : ($invoice->with_stamp ?? true);
        $hideTva = $request->has('hide_tva') ? $request->boolean('hide_tva') : (bool) ($invoice->hide_tva ?? false);
        return view('invoices.show', compact('invoice', 'withStamp', 'hideTva'));
    }

    /**
     * Show the form for editing the specified invoice.
     */
    public function edit(Invoice $invoice)
    {
        if (!$invoice->canEdit()) {
            return redirect()->route('invoices.show', $invoice)
                ->with('error', 'This invoice cannot be edited.');
        }

        $invoice->load(['items.product.images', 'items.product.primaryImage', 'items.variant']);

        return view('invoices.edit', compact('invoice'));
    }

    /**
     * Update the specified invoice.
     */
    public function update(Request $request, Invoice $invoice)
    {
        if (!$invoice->canEdit()) {
            return redirect()->route('invoices.show', $invoice)
                ->with('error', 'This invoice cannot be edited.');
        }

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'nullable|email|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'customer_address' => 'nullable|string',
            'ice' => 'nullable|string',
            'type' => 'required|in:invoice,quote',
            'payment_method' => 'required|in:cash,card,bank_transfer,cod,other',
            'payment_status' => 'required|in:paid,unpaid,partial,cancelled',
            'with_stamp' => 'nullable',
            'hide_tva' => 'nullable',
            'notes' => 'nullable|string',
            'due_date' => 'nullable|date',
            'shipping_cost' => 'nullable|numeric|min:0',
        ]);

        $validated['with_stamp'] = $request->has('with_stamp') ? $request->boolean('with_stamp') : false;
        $validated['hide_tva'] = $request->boolean('hide_tva');

        if ($request->has('shipping_cost')) {
            $oldShipping = floatval($invoice->shipping_cost ?? 0);
            $newShipping = floatval($request->input('shipping_cost', 0));
            $validated['shipping_cost'] = $newShipping;
            $validated['total_amount'] = max(0, floatval($invoice->total_amount) - $oldShipping + $newShipping);
        }
        
        $originalStatus = $invoice->payment_status;
        $previousRemaining = $this->invoiceOutstandingAmount($invoice);
        $invoice->update($validated);

        if ($invoice->type === 'invoice') {
            // Determine if the stock was already deducted by a linked order
            $orderStockDeducted = $invoice->order_id && $invoice->order && $invoice->order->stock_deducted;

            // Handle stock deduction on payment (for Devis requests, stock requires non-pending status too)
            if ($validated['payment_status'] === 'paid' && !$invoice->stock_deducted && !$orderStockDeducted) {
                if ($invoice->order_id && $invoice->order) {
                    if ($invoice->order->isDevisRequest()) {
                        if ((string) $invoice->order->devis_document_type !== 'facture') {
                            $invoice->order->update(['devis_document_type' => 'facture']);
                        }
                        $invoice->order->syncDevisStockState(Auth::id(), "Facture payée #{$invoice->invoice_number}");
                    } else {
                        $invoice->order->deductStock(Auth::id(), "Facture payée #{$invoice->invoice_number}");
                        $invoice->update(['stock_deducted' => true]);
                    }
                } else {
                    $fifo = app(\App\Services\FifoBatchService::class);
                    foreach ($invoice->items as $item) {
                        if ($item->product) {
                            $item->product->decrement('stock', $item->quantity);
                            $fifo->allocateForSale(
                                $item->product,
                                (int) $item->quantity,
                                (float) $item->unit_price,
                                [
                                    'invoice_id' => $invoice->id,
                                    'variant_id' => $item->variant_id ? (int) $item->variant_id : null,
                                ]
                            );
                        }
                    }
                    $invoice->update(['stock_deducted' => true]);
                }
            }
            
            // Handle stock restoration if reverted from paid
            if ($originalStatus === 'paid' && $validated['payment_status'] !== 'paid' && $invoice->stock_deducted) {
                if ($invoice->order_id && $invoice->order) {
                    $invoice->order->restoreStock(Auth::id(), "Révocation paiement facture #{$invoice->invoice_number}");
                } else {
                    foreach ($invoice->items as $item) {
                        if ($item->product) {
                            $item->product->increment('stock', $item->quantity);
                        }
                    }
                    app(\App\Services\FifoBatchService::class)->reverseAllocationsForInvoice($invoice);
                }
                $invoice->update(['stock_deducted' => false]);
            }
        }

        // Reconcile customer balance by delta without wiping manual transactions
        $invoice->refresh();
        $delta = $this->invoiceOutstandingAmount($invoice) - $previousRemaining;
        if (abs($delta) >= 0.01 && ($customer = $this->resolveCustomerForInvoice($invoice))) {
            $customer->applyBalanceDelta($delta);
        }

        return redirect()->route('invoices.show', $invoice)
            ->with('success', __('Invoice updated successfully!'));
    }

    /**
     * Remove the specified invoice.
     */
    public function destroy(Invoice $invoice)
    {
        if ($invoice->isPaid()) {
            return back()->with('error', __('Paid invoices cannot be deleted.'));
        }

        $customer = $this->resolveCustomerForInvoice($invoice);
        $delta = -$this->invoiceOutstandingAmount($invoice);
        
        // Restore stock if it was deducted by this invoice
        if ($invoice->stock_deducted) {
            if ($invoice->order_id && $invoice->order) {
                $invoice->order->restoreStock(Auth::id(), "Suppression facture #{$invoice->invoice_number}");
            } else {
                foreach ($invoice->items as $item) {
                    if ($item->product) {
                        $item->product->increment('stock', $item->quantity);
                    }
                }
                app(\App\Services\FifoBatchService::class)->reverseAllocationsForInvoice($invoice);
            }
        }

        $invoice->delete();

        // Adjust customer balance cleanly by delta
        if ($customer && abs($delta) >= 0.01) {
            $customer->applyBalanceDelta($delta);
        }

        return redirect()->route('invoices.index')
            ->with('success', __('Invoice deleted successfully!'));
    }

    protected function resolveCustomerForInvoice(Invoice $invoice): ?\App\Models\Customer
    {
        if ($invoice->customer_email) {
            $customer = \App\Models\Customer::where('email', $invoice->customer_email)->first();
            if ($customer) {
                return $customer;
            }
        }
        if ($invoice->order_id && $invoice->order && $invoice->order->customer_id) {
            return $invoice->order->customer;
        }
        return null;
    }

    protected function invoiceOutstandingAmount(Invoice $invoice): float
    {
        if ($invoice->type === 'invoice' && in_array($invoice->payment_status, ['unpaid', 'partial'])) {
            return (float) $invoice->remaining_balance;
        }
        return 0.0;
    }

    /**
     * Download invoice as PDF.
     */
    public function download(Request $request, Invoice $invoice)
    {
        $invoice->load(['items.product.images', 'items.product.primaryImage', 'items.variant', 'creator', 'order']);
        
        $docType = $request->get('as', $request->get('type'));
        if ($docType && in_array(strtolower($docType), ['devis', 'quote'])) {
            $invoice->view_as = 'quote';
        } elseif ($docType && in_array(strtolower($docType), ['facture', 'invoice'])) {
            $invoice->view_as = 'invoice';
        }

        $withStamp = $request->has('with_stamp') ? $request->boolean('with_stamp') : ($invoice->with_stamp ?? true);
        $hideTva = $request->has('hide_tva') ? $request->boolean('hide_tva') : (bool) ($invoice->hide_tva ?? false);

        try {
            // Clean any existing output buffers to prevent PDF corruption
            if (ob_get_length()) {
                ob_end_clean();
            }

            $pdf = Pdf::loadView('invoices.pdf', compact('invoice', 'withStamp', 'hideTva'))
                ->setPaper('a4', 'portrait');

            $prefix = $invoice->isQuote() ? 'Devis-' : 'Facture-';
            $num = $invoice->display_number ?? $invoice->invoice_number;
            $filename = $prefix . str_replace(['#', '/', '\\', ' '], '-', $num) . ($withStamp ? '-Cachet' : '') . '.pdf';

            return $pdf->download($filename);
        } catch (\Exception $e) {
            \Log::error('PDF generation failed: ' . $e->getMessage());
            return back()->with('error', 'Unable to generate PDF: ' . $e->getMessage());
        }
    }

    /**
     * Display printable invoice.
     */
    public function print(Request $request, Invoice $invoice)
    {
        $invoice->load(['items.product.images', 'items.product.primaryImage', 'items.variant', 'creator', 'order']);
        
        $docType = $request->get('as', $request->get('type'));
        if ($docType && in_array(strtolower($docType), ['devis', 'quote'])) {
            $invoice->view_as = 'quote';
        } elseif ($docType && in_array(strtolower($docType), ['facture', 'invoice'])) {
            $invoice->view_as = 'invoice';
        }

        $withStamp = $request->has('with_stamp') ? $request->boolean('with_stamp') : ($invoice->with_stamp ?? true);
        $hideTva = $request->has('hide_tva') ? $request->boolean('hide_tva') : (bool) ($invoice->hide_tva ?? false);
        return view('invoices.print', compact('invoice', 'withStamp', 'hideTva'));
    }

    /**
     * Display warranty / guarantee certificate for invoice.
     */
    public function guarantee(Request $request, Invoice $invoice)
    {
        $invoice->load(['items.product.images', 'items.product.primaryImage', 'items.variant', 'creator', 'order']);
        $withStamp = $request->has('with_stamp') ? $request->boolean('with_stamp') : ($invoice->with_stamp ?? true);
        return view('invoices.guarantee', compact('invoice', 'withStamp'));
    }

    /**
     * Download guarantee certificate as PDF.
     */
    public function downloadGuarantee(Request $request, Invoice $invoice)
    {
        $invoice->load(['items.product.images', 'items.product.primaryImage', 'items.variant', 'creator', 'order']);
        $withStamp = $request->has('with_stamp') ? $request->boolean('with_stamp') : ($invoice->with_stamp ?? true);

        try {
            // Clean any existing output buffers to prevent PDF corruption
            if (ob_get_length()) {
                ob_end_clean();
            }

            $pdf = Pdf::loadView('invoices.guarantee_pdf', compact('invoice', 'withStamp'))
                ->setPaper('a4', 'portrait');

            $filename = 'Guarantee-' . str_replace(['#', '/', '\\', ' '], '-', $invoice->invoice_number) . ($withStamp ? '-Stamped' : '') . '.pdf';

            return $pdf->download($filename);
        } catch (\Exception $e) {
            \Log::error('Guarantee PDF generation failed: ' . $e->getMessage());
            return back()->with('error', 'Unable to generate Guarantee PDF: ' . $e->getMessage());
        }
    }

    /**
     * Display printable guarantee certificate.
     */
    public function printGuarantee(Request $request, Invoice $invoice)
    {
        $invoice->load(['items.product.images', 'items.product.primaryImage', 'items.variant', 'creator', 'order']);
        $withStamp = $request->has('with_stamp') ? $request->boolean('with_stamp') : ($invoice->with_stamp ?? true);
        return view('invoices.guarantee_print', compact('invoice', 'withStamp'));
    }

    /**
     * Display Moroccan delivery note (Bon de Livraison).
     */
    public function deliveryNote(Request $request, Invoice $invoice)
    {
        $invoice->load(['items.product.images', 'items.product.primaryImage', 'items.variant', 'creator', 'order']);
        $withStamp = $request->has('with_stamp') ? $request->boolean('with_stamp') : ($invoice->with_stamp ?? true);
        return view('invoices.delivery_note', compact('invoice', 'withStamp'));
    }

    /**
     * Download Moroccan delivery note (Bon de Livraison) as PDF.
     */
    public function downloadDeliveryNote(Request $request, Invoice $invoice)
    {
        $invoice->load(['items.product.images', 'items.product.primaryImage', 'items.variant', 'creator', 'order']);
        $withStamp = $request->has('with_stamp') ? $request->boolean('with_stamp') : ($invoice->with_stamp ?? true);

        try {
            // Clean any existing output buffers to prevent PDF corruption
            if (ob_get_length()) {
                ob_end_clean();
            }

            $pdf = Pdf::loadView('invoices.delivery_note_pdf', compact('invoice', 'withStamp'))
                ->setPaper('a4', 'portrait');

            $filename = 'Bon-de-Livraison-' . str_replace(['#', '/', '\\', ' '], '-', $invoice->delivery_note_number) . ($withStamp ? '-Cachet' : '') . '.pdf';

            return $pdf->download($filename);
        } catch (\Exception $e) {
            \Log::error('Delivery Note PDF generation failed: ' . $e->getMessage());
            return back()->with('error', 'Unable to generate Delivery Note PDF: ' . $e->getMessage());
        }
    }

    /**
     * Display printable Moroccan delivery note (Bon de Livraison).
     */
    public function printDeliveryNote(Request $request, Invoice $invoice)
    {
        $invoice->load(['items.product.images', 'items.product.primaryImage', 'items.variant', 'creator', 'order']);
        $withStamp = $request->has('with_stamp') ? $request->boolean('with_stamp') : ($invoice->with_stamp ?? true);
        return view('invoices.delivery_note_print', compact('invoice', 'withStamp'));
    }

    /**
     * Send invoice or devis via email to client.
     */
    public function email(Request $request, Invoice $invoice)
    {
        $invoice->load(['items.product.images', 'items.product.primaryImage', 'items.variant']);
        $recipientEmail = trim($request->input('recipient_email', $invoice->customer_email ?? ''));

        if (empty($recipientEmail) || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            $msg = __('L\'adresse email du client est invalide ou non renseignée.');
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        // Save email to invoice if it was missing or if user requested to update it
        if (empty($invoice->customer_email) || $request->boolean('update_customer_email')) {
            $invoice->update(['customer_email' => $recipientEmail]);
        }

        $as = strtolower($request->input('as', $invoice->isQuote() ? 'devis' : 'facture'));
        $withStamp = $request->has('with_stamp') ? $request->boolean('with_stamp') : ($invoice->with_stamp ?? true);
        $subject = $request->input('subject');
        $customMessage = $request->input('custom_message');
        $sendCopy = $request->boolean('send_copy');

        try {
            $mail = new \App\Mail\InvoiceEmail(
                invoice: $invoice,
                as: $as,
                withStamp: $withStamp,
                customSubject: $subject,
                customMessage: $customMessage
            );

            $mailer = \Illuminate\Support\Facades\Mail::to($recipientEmail);

            // Never CC company/admin email addresses so admins only receive new website order emails.
            $mailer->send($mail);

            $docLabel = $as === 'devis' ? 'Le devis' : 'La facture';
            $successMsg = __(':doc #:num a été envoyé(e) avec succès à :email.', [
                'doc' => $docLabel,
                'num' => $invoice->display_number ?? $invoice->invoice_number,
                'email' => $recipientEmail
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $successMsg]);
            }

            return back()->with('success', $successMsg);
        } catch (\Exception $e) {
            \Log::error('Invoice email sending failed: ' . $e->getMessage());
            $errorMsg = __('Échec de l\'envoi de l\'email : ') . $e->getMessage();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $errorMsg], 500);
            }

            return back()->with('error', $errorMsg);
        }
    }

    /**
     * Generate invoice from an existing order.
     */
    public function generateFromOrder(Request $request, Order $order)
    {
        $type = $request->get('type');
        
        // If type is not in request, check route name
        if (!$type) {
            $type = Route::currentRouteName() === 'orders.generate-quote' ? 'quote' : 'invoice';
        }

        // Check if invoice/quote already exists for this order
        $existing = Invoice::where('order_id', $order->id)->where('type', $type)->first();
        if ($existing) {
            return redirect()->route('invoices.show', $existing)
                ->with('info', ucfirst($type) . ' already exists for this order.');
        }

        try {
            DB::beginTransaction();

            $taxRate = floatval(setting('tax_rate', 20));
            $shippingCost = floatval($order->shipping_cost ?? 0);
            $discountAmount = floatval($order->discount ?? 0);
            $totalAmount = floatval($order->total);
            
            // Taxable products amount (TTC) excluding shipping and after discount
            $productsSubtotal = max(0, $totalAmount - $shippingCost + $discountAmount);
            $subtotalNet = $taxRate > 0 ? round($productsSubtotal / (1 + ($taxRate / 100)), 2) : $productsSubtotal;
            $taxAmount = round($productsSubtotal - $subtotalNet, 2);

            // Create invoice
            $invoice = Invoice::create([
                'invoice_number' => Invoice::generateInvoiceNumber(),
                'type' => $type,
                'order_id' => $order->id,
                'customer_name' => $order->customer_name ?? 'Walk-in Customer',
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
                'payment_method' => $order->payment_method ?? 'cash',
                'payment_status' => $order->payment_status === 'paid' ? 'paid' : 'unpaid',
                'with_stamp' => true,
                'notes' => null,
                'issued_at' => now(),
                'due_date' => null,
                'created_by' => Auth::id(),
            ]);

            // Create invoice items from order items
            foreach ($order->items as $orderItem) {
                $invoice->items()->create([
                    'product_id' => $orderItem->product_id,
                    'product_name' => $orderItem->product_name,
                    'product_sku' => $orderItem->product_sku ?? ($orderItem->product->sku ?? null),
                    'quantity' => $orderItem->quantity,
                    'unit_price' => $orderItem->price,
                    'total_price' => $orderItem->price * $orderItem->quantity,
                ]);
            }

            DB::commit();

            // Deduct stock if paid (and if order hasn't already done it, respecting Devis stock rules)
            if ($invoice->type === 'invoice' && !$invoice->stock_deducted) {
                if ($order->isDevisRequest()) {
                    if ((string) $order->devis_document_type !== 'facture') {
                        $order->update(['devis_document_type' => 'facture']);
                    }
                    $order->syncDevisStockState(Auth::id(), "Facture générée #{$invoice->invoice_number}");
                } elseif ($invoice->payment_status === 'paid' && !$order->stock_deducted) {
                    $order->deductStock(Auth::id(), "Facture générée #{$invoice->invoice_number}");
                    $invoice->update(['stock_deducted' => true]);
                }
            }

            // Reconcile customer balance delta (skip if a credit_given ledger entry already covers this order)
            $existingOrderCredit = \App\Models\CustomerTransaction::where('order_id', $order->id)
                ->where('type', 'credit_given')
                ->first();
            if ($existingOrderCredit) {
                $existingOrderCredit->update(['invoice_id' => $invoice->id]);
            } elseif ($delta = $this->invoiceOutstandingAmount($invoice)) {
                if ($customer = $this->resolveCustomerForInvoice($invoice)) {
                    $customer->applyBalanceDelta($delta);
                }
            }

            // Create Accounting Entry
            $this->createAccountingEntry($invoice);

            return redirect()->route('invoices.show', $invoice)
                ->with('success', 'Invoice generated successfully from order!');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to generate invoice: ' . $e->getMessage()]);
        }
    }

    /**
     * Create accounting entries for the invoice.
     */
    private function createAccountingEntry(Invoice $invoice)
    {
        // 1. Sales Entry
        $salesAccount = Account::where('code', '7111')->first();
        $vatAccount = Account::where('code', '4455')->first();
        $customerAccount = Account::where('code', '3421')->first();
        
        if (!$salesAccount || !$vatAccount || !$customerAccount) return;

        $year = $invoice->issued_at->format('Y');

        $entry = JournalEntry::create([
            'date' => $invoice->issued_at,
            'reference' => $invoice->invoice_number,
            'description' => 'Invoice ' . $invoice->invoice_number,
            'journal_type' => 'SALES',
            'fiscal_year' => $year,
        ]);

        // Debit Client
        JournalEntryLine::create([
            'journal_entry_id' => $entry->id,
            'account_id' => $customerAccount->id,
            'debit' => $invoice->total_amount,
            'credit' => 0,
        ]);

        // Credit Sales (Net)
        JournalEntryLine::create([
            'journal_entry_id' => $entry->id,
            'account_id' => $salesAccount->id,
            'debit' => 0,
            'credit' => $invoice->subtotal,
        ]);

        // Credit VAT
        if ($invoice->tax_amount > 0) {
            JournalEntryLine::create([
                'journal_entry_id' => $entry->id,
                'account_id' => $vatAccount->id,
                'debit' => 0,
                'credit' => $invoice->tax_amount,
            ]);
        }

        // 2. Payment Entry (if paid)
        if ($invoice->payment_status === 'paid') {
            $bankAccount = Account::where('code', '5141')->first();
            $cashAccount = Account::where('code', '5161')->first();
            
            $debitAccount = in_array($invoice->payment_method, ['cash', 'cod']) ? $cashAccount : $bankAccount;

            if ($debitAccount) {
                $paymentEntry = JournalEntry::create([
                    'date' => $invoice->issued_at,
                    'reference' => 'PAY-' . $invoice->invoice_number,
                    'description' => 'Payment for ' . $invoice->invoice_number,
                    'journal_type' => in_array($invoice->payment_method, ['cash', 'cod']) ? 'CASH' : 'BANK',
                    'fiscal_year' => $year,
                ]);

                // Debit Bank/Cash
                JournalEntryLine::create([
                    'journal_entry_id' => $paymentEntry->id,
                    'account_id' => $debitAccount->id,
                    'debit' => $invoice->total_amount,
                    'credit' => 0,
                ]);

                // Credit Client
                JournalEntryLine::create([
                    'journal_entry_id' => $paymentEntry->id,
                    'account_id' => $customerAccount->id,
                    'debit' => 0,
                    'credit' => $invoice->total_amount,
                ]);
            }
        }
    }

    /**
     * Quick update payment status via AJAX.
     */
    public function quickUpdateStatus(Request $request, Invoice $invoice)
    {
        $request->validate([
            'payment_status' => 'required|in:paid,unpaid,partial,cancelled',
        ]);

        $newStatus = $request->payment_status;
        $invoice->payment_status = $newStatus;
        $invoice->save();

        // If invoice is linked to an order, sync the order's payment_status
        if ($invoice->order) {
            $orderPayStatus = match($newStatus) {
                'paid' => 'paid',
                'cancelled' => 'failed',
                'partial' => 'pending',
                default => 'pending'
            };
            $invoice->order->update(['payment_status' => $orderPayStatus]);
        }

        $stats = [
            'total_invoices' => Invoice::where('type', 'invoice')->count(),
            'total_quotes' => Invoice::where('type', 'quote')->count(),
            'paid_amount' => Invoice::where('type', 'invoice')->byStatus('paid')->sum('total_amount'),
            'unpaid_amount' => Invoice::where('type', 'invoice')->byStatus('unpaid')->sum('total_amount'),
            'total_revenue' => Invoice::where('type', 'invoice')->where('payment_status', '!=', 'cancelled')->sum('total_amount'),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Document #' . ($invoice->display_number ?? $invoice->invoice_number) . ' mis à jour avec succès.',
            'invoice' => [
                'id' => $invoice->id,
                'payment_status' => $invoice->payment_status,
                'status_label' => match($invoice->payment_status) {
                    'paid' => 'Payé',
                    'unpaid' => 'Impayé',
                    'partial' => 'Avance',
                    'cancelled' => 'Annulé',
                    default => ucfirst($invoice->payment_status)
                },
                'status_color' => $invoice->status_color,
            ],
            'stats' => [
                'total_invoices' => $stats['total_invoices'],
                'total_quotes' => $stats['total_quotes'],
                'paid_count' => Invoice::where('type', 'invoice')->byStatus('paid')->count(),
                'unpaid_count' => Invoice::where('type', 'invoice')->byStatus('unpaid')->count(),
                'paid_amount_formatted' => currency($stats['paid_amount']),
                'unpaid_amount_formatted' => currency($stats['unpaid_amount']),
                'total_revenue_formatted' => currency($stats['total_revenue']),
            ]
        ]);
    }

    /**
     * Smartly parse text lines and match them against active catalog products.
     */
    public function smartMatchText(Request $request)
    {
        $rawText = (string) $request->input('text', '');
        $lines = array_filter(array_map('trim', preg_split('/[\r\n]+/', $rawText)));

        if (empty($lines)) {
            return response()->json([
                'success' => false,
                'message' => 'Veuillez saisir au moins une ligne de texte.',
                'items' => [],
            ]);
        }

        $allProducts = Product::with(['images', 'primaryImage'])->where('status', 'active')->get();
        $taxRate = floatval(setting('tax_rate', 20)) / 100;

        $accessoryTokens = ['cage', 'filtre', 'filter', 'batterie', 'battery', 'chargeur', 'charger', 'adaptateur', 'adapter', 'housse', 'sac', 'case', 'poignee', 'poignée', 'support', 'cable', 'câble', 'sangle', 'protection', 'parasoleil', 'bouchon', 'vis', 'plaque', 'fixation'];

        $parsedItems = [];

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);
            if ($line === '') continue;

            $qty = 1;
            // 1. Extract quantity (prefix: "2x fx3", "2 * fx3", "2 fx3", suffix: "fx3 x2", "fx3 x 2")
            if (preg_match('/^(\d+)\s*(?:[xX*]\s*|\s+)(.+)$/', $line, $m)) {
                $qty = max(1, (int)$m[1]);
                $line = trim($m[2]);
            } elseif (preg_match('/^(.+?)\s+(?:[xX*]\s*|\*\s*)(\d+)$/', $line, $m)) {
                $line = trim($m[1]);
                $qty = max(1, (int)$m[2]);
            }
            // Strip leading bullet marks (- , * , 1. , etc.)
            $line = preg_replace('/^[•\-\*\d+\.\s]+/', '', $line);
            $line = trim($line);
            if ($line === '') continue;

            // 2. Normalize and tokenize query
            $qLower = strtolower($line);
            $qExpanded = preg_replace('/([a-z]+)(\d+)/i', '$1 $2', $qLower);
            $qExpanded = preg_replace('/(\d+)([a-z]+)/i', '$1 $2', $qExpanded);
            $qTokens = array_filter(explode(' ', preg_replace('/[^a-z0-9]/', ' ', $qExpanded)));
            $qTokens = array_values(array_unique($qTokens));

            $wantsAccessory = false;
            foreach ($accessoryTokens as $at) {
                if (in_array($at, $qTokens)) {
                    $wantsAccessory = true;
                    break;
                }
            }

            $scored = [];
            foreach ($allProducts as $p) {
                $pNameLower = strtolower($p->name);
                $pSkuLower = strtolower($p->sku ?? '');
                $pExpanded = preg_replace('/([a-z]+)(\d+)/i', '$1 $2', $pNameLower);
                $pExpanded = preg_replace('/(\d+)([a-z]+)/i', '$1 $2', $pExpanded);
                $pTokens = array_filter(explode(' ', preg_replace('/[^a-z0-9]/', ' ', $pExpanded)));

                $score = 0;

                // Exact SKU match
                if ($pSkuLower === $qLower) {
                    $score += 5000;
                } elseif (str_contains($pSkuLower, $qLower)) {
                    $score += 1500;
                }

                // Substring match in full name
                if (str_contains($pNameLower, $qLower)) {
                    $score += 2000;
                }
                if (str_contains($pExpanded, $qExpanded)) {
                    $score += 1800;
                }

                // Token matches
                $matched = 0;
                foreach ($qTokens as $tok) {
                    if (strlen($tok) === 1 && !is_numeric($tok)) continue;
                    if (in_array($tok, $pTokens)) {
                        $score += 400;
                        $matched++;
                    } elseif (str_contains($pNameLower, $tok)) {
                        $score += 200;
                        $matched++;
                    }
                }

                $coverage = count($qTokens) > 0 ? ($matched / count($qTokens)) : 0;
                $score += ($coverage * 800);

                // Accessory penalty if query didn't ask for it
                if (!$wantsAccessory) {
                    foreach ($accessoryTokens as $at) {
                        if (in_array($at, $pTokens) || str_contains($pNameLower, 'smallrig')) {
                            $score -= 1500;
                            break;
                        }
                    }
                }

                // Brand priority
                if (!empty($qTokens[0])) {
                    $first = $qTokens[0];
                    if (str_starts_with($pNameLower, $first) || str_starts_with($pNameLower, 'objectif ' . $first) || str_starts_with($pNameLower, 'caméra ' . $first) || str_starts_with($pNameLower, 'appareil ' . $first)) {
                        $score += 500;
                    }
                    if ($first === 'sony' && str_contains($pNameLower, 'sigma') && !in_array('sigma', $qTokens)) {
                        $score -= 800;
                    }
                }

                // Bonus if in stock
                if ($p->stock > 0) $score += 50;

                if ($matched > 0 && ($coverage >= 0.5 || $score > 500)) {
                    $pSelling = $p->active_price;
                    $pPriceHt = $taxRate > 0 ? ($pSelling / (1 + $taxRate)) : $pSelling;
                    $scored[] = [
                        'id' => $p->id,
                        'name' => $p->name,
                        'sku' => $p->sku,
                        'thumbnail' => $p->thumbnail,
                        'price_ttc' => $pSelling,
                        'price_ht' => round($pPriceHt, 2),
                        'stock' => $p->stock,
                        'score' => $score,
                        'coverage' => round($coverage * 100),
                    ];
                }
            }

            usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);

            $best = $scored[0] ?? null;
            $alternatives = array_slice($scored, 1, 4);

            $parsedItems[] = [
                'original' => $rawLine,
                'parsed_query' => $line,
                'qty' => $qty,
                'matched' => !is_null($best),
                'best' => $best,
                'alternatives' => $alternatives,
            ];
        }

        return response()->json([
            'success' => true,
            'items' => $parsedItems,
            'count' => count($parsedItems),
        ]);
    }
}
