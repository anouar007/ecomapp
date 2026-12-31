<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Store;
use App\Services\DeliveryService;
use App\Services\MailConfigService;
use App\Mail\OrderConfirmation;
use App\Mail\NewOrderNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public const CASABLANCA_PICKUP_ADDRESS = '01 Rue 102, Hay Wiam, Al Oulfa';
    public const CASABLANCA_PICKUP_MAPS_URL = 'https://maps.app.goo.gl/NfQmJQ1xqXSydiUk6';
    public const CASABLANCA_PICKUP_PHONE = '06 29 03 57 77';

    /**
     * Show the checkout form.
     */
    public function index(Request $request)
    {
        $cart = CartController::hydrateCartImages(session()->get('cart', []));
        
        if (empty($cart)) {
            return redirect()->route('shop.index')->with('error', 'Votre panier est vide.');
        }

        // Support referral or promo code passed in URL (e.g. ?promo=CODE or ?ref=CODE)
        $urlPromo = $request->input('promo') ?? $request->input('ref');
        if (!empty($urlPromo)) {
            $code = strtoupper(trim($urlPromo));
            $coupon = Coupon::where('code', $code)->first();
            if ($coupon) {
                $subtotal = 0;
                foreach ($cart as $d) {
                    $subtotal += (float)$d['price'] * (int)$d['quantity'];
                }
                $validation = $coupon->isValid($subtotal, auth()->check() ? auth()->user()->email : null, array_values($cart));
                if ($validation['valid']) {
                    $discount = $coupon->calculateDiscount($subtotal, array_values($cart));
                    session()->put('applied_coupon', [
                        'id' => $coupon->id,
                        'code' => $coupon->code,
                        'name' => $coupon->name,
                        'type' => $coupon->type,
                        'value' => (float)$coupon->value,
                        'is_free_shipping' => $coupon->isFreeShipping(),
                        'discount' => $discount,
                    ]);
                }
            }
        }

        $subtotal = 0;
        foreach ($cart as $id => $details) {
            $itemQty = (int) ($details['quantity'] ?? 0);
            $itemPrice = max(0.0, (float) ($details['price'] ?? 0));
            if ($itemQty < 1) {
                return redirect()->route('cart.index')->with('error', 'Quantité invalide détectée dans votre panier. Veuillez vérifier vos articles.');
            }
            $subtotal += $itemPrice * $itemQty;
        }

        // Verify currently applied coupon
        $appliedCoupon = null;
        $discount = 0.0;
        if (session()->has('applied_coupon')) {
            $sessionCoupon = session()->get('applied_coupon');
            $coupon = Coupon::find($sessionCoupon['id'] ?? null) ?? Coupon::where('code', $sessionCoupon['code'] ?? '')->first();
            if ($coupon) {
                $validation = $coupon->isValid($subtotal, auth()->check() ? auth()->user()->email : null, array_values($cart));
                if ($validation['valid']) {
                    $discount = $coupon->calculateDiscount($subtotal, array_values($cart));
                    $appliedCoupon = [
                        'id' => $coupon->id,
                        'code' => $coupon->code,
                        'name' => $coupon->name,
                        'type' => $coupon->type,
                        'value' => (float)$coupon->value,
                        'is_free_shipping' => $coupon->isFreeShipping(),
                        'discount' => $discount,
                    ];
                    session()->put('applied_coupon', $appliedCoupon);
                } else {
                    session()->forget('applied_coupon');
                }
            } else {
                session()->forget('applied_coupon');
            }
        }

        $total = max(0, $subtotal - $discount);
        $cities = DeliveryService::getCities();
        $pickupStore = $this->resolveCasablancaPickupStore();
        $pickupAddress = $pickupStore?->address ?: self::CASABLANCA_PICKUP_ADDRESS;
        $pickupMapsUrl = self::CASABLANCA_PICKUP_MAPS_URL;
        $pickupPhone = $pickupStore?->phone ?: self::CASABLANCA_PICKUP_PHONE;

        $checkoutCartHash = $this->computeCartHash($cart);
        $checkoutSubmitToken = Str::random(40);
        session()->put('checkout_cart_hash', $checkoutCartHash);
        session()->put('checkout_submit_token', $checkoutSubmitToken);

        return view('frontend.checkout.index', compact(
            'cart',
            'subtotal',
            'discount',
            'appliedCoupon',
            'total',
            'cities',
            'pickupStore',
            'pickupAddress',
            'pickupMapsUrl',
            'pickupPhone',
            'checkoutCartHash',
            'checkoutSubmitToken'
        ));
    }

    /**
     * Compute a deterministic integrity hash for the current cart items so checkout submission
     * cannot silently confirm a different cart than what was rendered to the customer.
     */
    protected function computeCartHash(array $cart): string
    {
        $normalized = [];

        foreach ($cart as $id => $details) {
            $productId = (int) ($details['product_id'] ?? explode('_', (string) $id)[0]);
            $variantId = isset($details['variant_id']) && $details['variant_id'] !== ''
                ? (int) $details['variant_id']
                : null;

            $normalized[] = [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity' => (int) ($details['quantity'] ?? 0),
                'price' => number_format((float) ($details['price'] ?? 0), 2, '.', ''),
            ];
        }

        usort($normalized, function (array $a, array $b): int {
            return [$a['product_id'], $a['variant_id'] ?? 0, $a['price'], $a['quantity']]
                <=> [$b['product_id'], $b['variant_id'] ?? 0, $b['price'], $b['quantity']];
        });

        return hash('sha256', (string) json_encode($normalized));
    }

    /**
     * Resolve the active Casablanca pickup store (falling back to default active store).
     */
    protected function resolveCasablancaPickupStore(): ?Store
    {
        return Store::where('is_active', true)
            ->where(function ($q) {
                $q->where('city', 'like', '%casablanca%')
                    ->orWhere('name', 'like', '%casablanca%');
            })
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->first()
            ?? Store::where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('sort_order')
                ->first();
    }

    /**
     * Process the checkout.
     */
    public function store(Request $request)
    {
        $deliveryMethod = $request->input('delivery_method', 'delivery');
        $isStorePickup = $deliveryMethod === 'pickup_casablanca';
        $checkoutType = strtolower(trim((string) $request->input('checkout_type', 'order')));
        $isDevisRequest = $checkoutType === 'devis';

        $request->validate([
            'checkout_type' => 'nullable|in:order,devis',
            'customer_name' => 'required|string|max:255',
            'customer_company' => 'nullable|string|max:255',
            'customer_email' => 'nullable|email|max:255',
            'customer_phone' => [
                'required',
                'string',
                'max:30',
                function ($attribute, $value, $fail) {
                    if ($this->normalizeAndValidatePhone((string) $value) === null) {
                        $fail('Veuillez saisir un numéro de téléphone valide (ex : 06 12 34 56 78 ou +212 6 12 34 56 78).');
                    }
                },
            ],
            'customer_phone_confirmation' => [
                'required',
                'string',
                'max:30',
                function ($attribute, $value, $fail) use ($request) {
                    $primary = $this->normalizeAndValidatePhone((string) $request->input('customer_phone', ''));
                    $confirm = $this->normalizeAndValidatePhone((string) $value);
                    if ($confirm === null) {
                        $fail('Veuillez confirmer avec un numéro de téléphone valide.');
                        return;
                    }
                    if ($primary !== null && $primary !== $confirm) {
                        $fail(__('Phone numbers do not match.'));
                    }
                },
            ],
            'delivery_method' => 'nullable|in:delivery,pickup_casablanca',
            'shipping_address' => (($isStorePickup || $isDevisRequest) ? 'nullable' : 'required') . '|string|max:255',
            'shipping_city' => (($isStorePickup || $isDevisRequest) ? 'nullable' : 'required') . '|string|max:255',
            'shipping_city_custom' => 'nullable|string|max:255',
            'ice' => 'nullable|string|max:50',
            'shipping_state' => 'nullable|string|max:255',
        ], [
            'customer_name.required' => 'Veuillez saisir votre nom complet.',
            'customer_phone.required' => 'Veuillez saisir votre numéro de téléphone.',
            'customer_phone_confirmation.required' => 'Veuillez confirmer votre numéro de téléphone.',
            'shipping_address.required' => 'Veuillez renseigner votre adresse de livraison.',
            'shipping_city.required' => 'Veuillez sélectionner ou saisir votre ville.',
        ]);

        // Normalize & clean customer phone & email
        $rawPhone = trim($request->customer_phone);
        $cleanPhone = $this->normalizeAndValidatePhone($rawPhone) ?? preg_replace('/[^\d\+]/', '', $rawPhone);
        $cleanEmail = !empty($request->customer_email) ? trim(strtolower((string)$request->customer_email)) : null;

        $pickupStore = $isStorePickup ? $this->resolveCasablancaPickupStore() : null;
        if ($isDevisRequest) {
            $cityName = trim((string) ($request->shipping_city ?? '')) ?: 'Non spécifiée';
            $shippingAddress = trim((string) ($request->shipping_address ?? '')) ?: 'Demande de Devis';
        } elseif ($isStorePickup) {
            $cityName = $pickupStore?->city ?: 'Casablanca';
            $pickupAddress = $pickupStore?->address ?: self::CASABLANCA_PICKUP_ADDRESS;
            $shippingAddress = 'Retrait au magasin de Casablanca — ' . $pickupAddress;
        } else {
            // Determine actual city name (support manual entry if city is not in the list)
            $cityName = trim($request->shipping_city ?? '');
            if ($cityName === '__other__' || empty($cityName)) {
                $cityName = trim($request->shipping_city_custom ?? '');
                if (empty($cityName)) {
                    return back()->withInput()->withErrors(['shipping_city' => 'Veuillez renseigner le nom de votre ville.']);
                }
            }
            $shippingAddress = trim((string) $request->shipping_address);
        }

        $cart = session()->get('cart', []);
        
        if (empty($cart)) {
            return redirect()->route('shop.index')->with('error', 'Votre panier est vide.');
        }

        // Verify cart snapshot hash so stale/cached pages or cross-tab mutations never confirm the wrong items
        $currentCartHash = $this->computeCartHash($cart);
        $submittedCartHash = trim((string) $request->input('checkout_cart_hash', ''));
        $sessionCartHash = (string) session()->get('checkout_cart_hash', '');

        if ($submittedCartHash !== '' && !hash_equals($currentCartHash, $submittedCartHash)) {
            Log::warning('Checkout aborted due to cart snapshot hash mismatch (submitted vs session)', [
                'session_prefix' => substr((string) session()->getId(), 0, 8),
                'submitted_hash' => $submittedCartHash,
                'current_hash' => $currentCartHash,
                'customer_email' => $cleanEmail,
            ]);
            return redirect()->route('checkout.index')
                ->withInput()
                ->with('error', 'Votre panier a été modifié entre-temps. Veuillez vérifier vos articles avant de confirmer votre commande.');
        }

        if ($submittedCartHash === '' && $sessionCartHash !== '' && !hash_equals($currentCartHash, $sessionCartHash)) {
            Log::warning('Checkout aborted due to missing/stale cart snapshot hash against active session hash', [
                'session_prefix' => substr((string) session()->getId(), 0, 8),
                'session_hash' => $sessionCartHash,
                'current_hash' => $currentCartHash,
                'customer_email' => $cleanEmail,
            ]);
            return redirect()->route('checkout.index')
                ->withInput()
                ->with('error', 'Votre panier a été modifié entre-temps. Veuillez vérifier vos articles avant de confirmer votre commande.');
        }

        // Enforce single-use submission token and atomic file lock to stop duplicate/concurrent submissions
        $submittedToken = trim((string) $request->input('checkout_submit_token', ''));
        $sessionToken = (string) session()->get('checkout_submit_token', '');
        $submitLock = null;

        if ($submittedToken !== '') {
            if ($sessionToken !== '' && !hash_equals($sessionToken, $submittedToken)) {
                Log::warning('Checkout aborted due to stale/replayed submission token', [
                    'session_prefix' => substr((string) session()->getId(), 0, 8),
                    'customer_email' => $cleanEmail,
                ]);
                return redirect()->route('checkout.index')
                    ->with('error', 'Cette page de commande a expiré ou a déjà été soumise. Veuillez vérifier votre panier.');
            }

            $submitLock = Cache::store('file')->lock('checkout_submit_' . hash('sha256', $submittedToken), 15);
            if (!$submitLock->get()) {
                return redirect()->route('checkout.index')
                    ->with('error', 'Votre commande est déjà en cours de traitement. Veuillez patienter quelques secondes.');
            }
        }

        // Validate stock availability before processing (skipped for Devis requests, which do not deduct stock yet)
        if (!$isDevisRequest) {
            foreach ($cart as $id => $details) {
                $productId = $details['product_id'] ?? explode('_', (string)$id)[0];
                $variantId = $details['variant_id'] ?? null;
                $qty = (int)$details['quantity'];

                $product = Product::find($productId);
                if ($product && $product->force_in_stock) {
                    continue;
                }

                if ($variantId) {
                    $variant = \App\Models\ProductVariant::find($variantId);
                    if ($variant && $variant->stock < $qty) {
                        return redirect()->route('cart.index')->with('error', "La variante \"{$variant->name}\" pour \"{$details['name']}\" n'a que {$variant->stock} unité(s) en stock.");
                    }
                } else {
                    if ($product && $product->track_inventory && $product->stock < $qty) {
                        return redirect()->route('cart.index')->with('error', "Le produit \"{$product->name}\" n'a que {$product->stock} unité(s) en stock.");
                    }
                }
            }
        }

        $subtotal = 0;
        foreach ($cart as $id => $details) {
            $itemQty = (int) ($details['quantity'] ?? 0);
            $itemPrice = max(0.0, (float) ($details['price'] ?? 0));
            if ($itemQty < 1) {
                return redirect()->route('cart.index')->with('error', 'Quantité invalide détectée dans votre panier. Veuillez vérifier vos articles.');
            }
            $subtotal += $itemPrice * $itemQty;
        }

        // Resolve coupon if submitted or stored in session
        $couponCode = strtoupper(trim($request->input('coupon_code') ?? session('applied_coupon.code', '')));
        $coupon = !empty($couponCode) ? Coupon::where('code', $couponCode)->first() : null;
        $discount = 0.0;
        $isFreeShipping = false;

        if ($coupon) {
            $validation = $coupon->isValid($subtotal, $request->customer_email, array_values($cart));
            if ($validation['valid']) {
                $discount = $coupon->calculateDiscount($subtotal, array_values($cart));
                $isFreeShipping = $coupon->isFreeShipping();
            } else {
                $coupon = null; // Ineligible coupon ignored
            }
        }

        // Calculate dynamic delivery fee from resolved city (or 0 for Devis requests / Casablanca store pickup / free shipping coupon)
        $shippingCost = ($isDevisRequest || $isStorePickup || $isFreeShipping)
            ? 0.0
            : DeliveryService::getDeliveryCost($cityName, 40.0);

        $taxRateSetting = floatval(setting('tax_rate', 20)) / 100;
        $tax = $taxRateSetting > 0 ? ($subtotal - ($subtotal / (1 + $taxRateSetting))) : 0;
        $subtotalNet = $subtotal - $tax;
        $total = max(0, $subtotal + $shippingCost - $discount); // Total TTC including shipping minus discount

        $order = null;
        try {
            try {
                $order = DB::transaction(function () use ($request, $cleanPhone, $cleanEmail, $shippingAddress, $cityName, $isStorePickup, $pickupStore, $subtotalNet, $tax, $shippingCost, $discount, $coupon, $total, $cart, $subtotal, $isDevisRequest) {
                    $orderPrefix = $isDevisRequest ? 'DEV-' : 'ORD-';
                    $cleanCompany = !empty($request->customer_company) ? trim((string) $request->customer_company) : null;
                    $cleanIce = !empty($request->ice) ? trim((string) $request->ice) : null;

                    // Create Order / Devis Request
                    $order = Order::create([
                        'order_number' => $orderPrefix . strtoupper(Str::random(10)),
                        'is_devis' => $isDevisRequest,
                        'devis_document_type' => $isDevisRequest ? 'devis' : 'order',
                        'user_id' => auth()->id(), // Link to user if logged in
                        'customer_name' => $request->customer_name,
                        'customer_company' => $cleanCompany,
                        'customer_email' => $cleanEmail,
                        'customer_phone' => $cleanPhone ?: $request->customer_phone,
                        'ice' => $cleanIce,
                        'shipping_address' => $shippingAddress,
                        'shipping_city' => $cityName,
                        'shipping_state' => $request->shipping_state,
                        'shipping_zip' => 'N/A',
                        'shipping_country' => 'Morocco',
                        'subtotal' => $subtotalNet,
                        'tax' => $tax,
                        'shipping_cost' => $shippingCost,
                        'discount' => $discount,
                        'coupon_id' => $coupon?->id,
                        'coupon_code' => $coupon?->code,
                        'total' => $total,
                        'tax_mode' => 'ht',
                        'delivery_type' => $isStorePickup ? 'store' : 'ozon',
                        'status' => 'pending',
                        'stock_deducted' => false,
                        'payment_status' => 'pending',
                        'payment_method' => 'cod',
                    ]);

                    // Create Order Items (and Update Stock ONLY for regular orders — NEVER on Devis creation)
                    foreach ($cart as $id => $details) {
                        $productId = $details['product_id'] ?? explode('_', (string)$id)[0];
                        $variantId = $details['variant_id'] ?? null;
                        $variantName = $details['variant_name'] ?? null;
                        $product = Product::find($productId);
                        $price = (float)$details['price'];
                        $qty = max(1, (int) $details['quantity']);
                        $unitPrice = max(0.0, (float) $details['price']);

                        $variantObj = $variantId ? \App\Models\ProductVariant::find($variantId) : null;
                        $itemSku = $variantObj && !empty($variantObj->sku) ? $variantObj->sku : ($product && !empty($product->sku) ? $product->sku : 'N/A');

                        $defaultStoreIdForOrder = ($isStorePickup && $pickupStore) ? $pickupStore->id : Product::defaultStoreId();

                        OrderItem::create([
                            'order_id' => $order->id,
                            'product_id' => $productId,
                            'variant_id' => $variantId,
                            'store_id' => $defaultStoreIdForOrder,
                            'variant_name' => $variantName,
                            'product_sku' => $itemSku,
                            'product_name' => $details['name'],
                            'price' => $price,
                            'quantity' => $qty,
                            'subtotal' => $price * $qty,
                        ]);

                        // Website orders & Devis requests start as 'pending' ('En attente') so stock is NOT deducted
                        // until status changes to reserved / processing / ready / shipped / delivered.
                        continue;

                        // Decrement Stock (variant + per-store + global stock & stock_quantity + audit movement)
                        $usedStoreId = null;
                        if ($variantId) {
                            $variant = \App\Models\ProductVariant::find($variantId);
                            if ($variant) {
                                $stockBefore = (int) ($variant->stock ?? 0);
                                $deductVar = min($stockBefore, $qty);
                                $variant->stock = max(0, $stockBefore - $deductVar);
                                $variant->save();
                                $variant->syncParentProductStock();
                                $actorId = auth()->id() ?? $order->user_id ?? \App\Models\User::value('id');
                                if ($actorId) {
                                    \App\Models\InventoryMovement::create([
                                        'product_id' => $variant->product_id,
                                        'variant_id' => $variant->id,
                                        'type' => 'out',
                                        'quantity' => $qty,
                                        'stock_before' => $stockBefore,
                                        'stock_after' => (int) $variant->stock,
                                        'reference_type' => 'order',
                                        'reference_id' => $order->id,
                                        'reason' => "Commande en ligne #{$order->order_number}",
                                        'created_by' => $actorId,
                                    ]);
                                }
                            }
                        } elseif ($product && $product->track_inventory) {
                            $stockBefore = (int) ($product->stock ?? 0);
                            $defaultStoreId = ($isStorePickup && $pickupStore) ? $pickupStore->id : Product::defaultStoreId();
                            $remaining = $qty;
                            $storeStocks = \App\Models\ProductStock::where('product_id', $product->id)
                                ->where('quantity', '>', 0)
                                ->orderByRaw($defaultStoreId ? "CASE WHEN store_id = {$defaultStoreId} THEN 0 ELSE 1 END" : 'store_id')
                                ->orderByDesc('quantity')
                                ->lockForUpdate()
                                ->get();

                            foreach ($storeStocks as $ss) {
                                if ($remaining <= 0) {
                                    break;
                                }
                                $take = min($remaining, (int) $ss->quantity);
                                if ($take > 0) {
                                    if ($usedStoreId === null) {
                                        $usedStoreId = (int) $ss->store_id;
                                    }
                                    $ss->update(['quantity' => (int) $ss->quantity - $take]);
                                    $remaining -= $take;
                                }
                            }

                            if ($usedStoreId) {
                                \App\Models\OrderItem::where('order_id', $order->id)
                                    ->where('product_id', $product->id)
                                    ->whereNull('store_id')
                                    ->orderByDesc('id')
                                    ->limit(1)
                                    ->update(['store_id' => $usedStoreId]);
                                $createdItem->store_id = $usedStoreId;
                            }

                            $newGlobal = $product->syncStockFromStores(-$qty);
                            $actorId = auth()->id() ?? $order->user_id ?? \App\Models\User::value('id');
                            if ($actorId) {
                                \App\Models\InventoryMovement::create([
                                    'product_id' => $product->id,
                                    'type' => 'out',
                                    'quantity' => $qty,
                                    'stock_before' => $stockBefore,
                                    'stock_after' => $newGlobal,
                                    'from_location_id' => $usedStoreId,
                                    'reference_type' => 'order',
                                    'reference_id' => $order->id,
                                    'reason' => "Commande en ligne #{$order->order_number}",
                                    'created_by' => $actorId,
                                ]);
                            }
                        }

                        app(\App\Services\FifoBatchService::class)->allocateForOrderItem($createdItem);
                    }

                    // Record coupon usage and award affiliate points
                    if ($coupon) {
                        $matchedCustomer = null;
                        if (!empty($cleanEmail) || !empty($cleanPhone)) {
                            $matchedCustomer = Customer::where(function ($q) use ($cleanEmail, $cleanPhone) {
                                if (!empty($cleanEmail)) {
                                    $q->where('email', $cleanEmail);
                                }
                                if (!empty($cleanPhone)) {
                                    $q->orWhere('phone', $cleanPhone);
                                }
                            })->first();
                        }
                        $coupon->recordUsage($order->id, $cleanEmail ?: $request->customer_email, $discount, $subtotal, $matchedCustomer?->id);
                    }

                    // For Devis requests, generate the linked official Quote (Devis) document immediately (with stock_deducted = false)
                    if ($isDevisRequest) {
                        $taxRateVal = floatval(setting('tax_rate', 20));
                        $quoteCreatorId = auth()->id() ?? $order->user_id ?? \App\Models\User::value('id');
                        if ($quoteCreatorId) {
                            $quoteDoc = \App\Models\Invoice::create([
                                'invoice_number' => \App\Models\Invoice::generateInvoiceNumber(),
                                'type' => 'quote',
                                'order_id' => $order->id,
                                'customer_name' => $order->customer_name,
                                'customer_company' => $cleanCompany,
                                'customer_email' => $order->customer_email,
                                'customer_phone' => $order->customer_phone,
                                'ice' => $cleanIce,
                                'customer_address' => $order->shipping_address,
                                'subtotal' => round((float) $subtotalNet, 2),
                                'tax_amount' => round((float) $tax, 2),
                                'tax_rate' => $taxRateVal,
                                'discount_amount' => round((float) $discount, 2),
                                'shipping_cost' => round((float) $shippingCost, 2),
                                'total_amount' => round((float) $total, 2),
                                'payment_method' => 'cod',
                                'payment_status' => 'unpaid',
                                'stock_deducted' => false,
                                'with_stamp' => true,
                                'issued_at' => now(),
                                'created_by' => $quoteCreatorId,
                            ]);

                            $order->load('items');
                            foreach ($order->items as $ordItem) {
                                $quoteDoc->items()->create([
                                    'product_id' => $ordItem->product_id,
                                    'variant_id' => $ordItem->variant_id,
                                    'product_name' => $ordItem->product_name,
                                    'variant_name' => $ordItem->variant_name,
                                    'product_sku' => $ordItem->product_sku,
                                    'quantity' => (int) $ordItem->quantity,
                                    'unit_price' => round((float) $ordItem->price, 2),
                                    'total_price' => round((float) ($ordItem->subtotal ?? ($ordItem->price * $ordItem->quantity)), 2),
                                ]);
                            }
                        }
                    }

                    return $order;
                });
            } catch (\Exception $e) {
                Log::error('Checkout transaction failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
                return back()->withInput()->with('error', 'Une erreur est survenue lors de la création de votre commande. Veuillez réessayer.');
            }

            // Clear Cart, coupon session & checkout snapshot tokens
            session()->forget(['cart', 'applied_coupon', 'checkout_cart_hash', 'checkout_submit_token']);
            session()->put('last_order_id', $order->id);
            session()->put('last_order_number', $order->order_number);

            if (!auth()->check() && $request->hasSession()) {
                $request->session()->migrate(true);
            }
        } finally {
            if ($submitLock) {
                try {
                    $submitLock->release();
                } catch (\Throwable $e) {
                    // Ignore lock release edge cases
                }
            }
        }

        // Reload committed order snapshot with fresh item relations before sending emails
        $freshOrder = Order::with(['items.product.images', 'items.product.primaryImage', 'items.variant'])
            ->findOrFail($order->id);

        // Send Emails (Customer confirmation + Admin order notification)
        $sendEmails = function () use ($freshOrder, $order) {
            try {
                if ((int) $freshOrder->id !== (int) $order->id || (string) $freshOrder->order_number !== (string) $order->order_number) {
                    Log::error('Checkout email aborted due to order identity mismatch', [
                        'expected_id' => $order->id,
                        'expected_number' => $order->order_number,
                        'loaded_id' => $freshOrder->id,
                        'loaded_number' => $freshOrder->order_number,
                    ]);
                    return;
                }

                if ($freshOrder->isPosOrder()) {
                    return;
                }

                MailConfigService::applyConfig();

                $adminRecipients = array_map('strtolower', MailConfigService::getOrderNotificationRecipients());
                $customerEmail = !empty($freshOrder->customer_email) ? trim(strtolower((string)$freshOrder->customer_email)) : null;
                $itemsAudit = $freshOrder->items->map(fn($item) => $item->product_name . ' x' . $item->quantity)->values()->all();

                // 1. Customer confirmation email
                if (!empty($customerEmail) && filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
                    try {
                        Log::info("Sending order confirmation email to {$customerEmail} for order #{$freshOrder->order_number}", [
                            'order_id' => $freshOrder->id,
                            'order_number' => $freshOrder->order_number,
                            'customer_name' => $freshOrder->customer_name,
                            'customer_email' => $customerEmail,
                            'total' => $freshOrder->total,
                            'items_count' => $freshOrder->items->count(),
                            'items' => $itemsAudit,
                        ]);
                        Mail::to($customerEmail)->send(new OrderConfirmation($freshOrder));
                        Log::info("Order confirmation email successfully sent to {$customerEmail} for order #{$freshOrder->order_number}");
                    } catch (\Throwable $e) {
                        Log::error("Failed to send customer confirmation email for order #{$freshOrder->order_number}: " . $e->getMessage());
                    }
                } elseif (empty($customerEmail) || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
                    Log::warning("Skipped customer confirmation email for order #{$freshOrder->order_number}: invalid or empty email '{$freshOrder->customer_email}'");
                }

                // 2. Admin order notification email
                $notificationsEnabled = (bool)setting('order_notifications_enabled', true);
                if ($notificationsEnabled) {
                    $recipients = MailConfigService::getOrderNotificationRecipients();
                    if (!empty($recipients)) {
                        try {
                            Log::info("Sending admin notification to " . implode(', ', $recipients) . " for order #{$freshOrder->order_number}");
                            Mail::to($recipients)->send(new NewOrderNotification($freshOrder));
                            Log::info("Admin order notification successfully sent for order #{$freshOrder->order_number}");
                        } catch (\Throwable $e) {
                            Log::error("Failed to send admin notification email for order #{$freshOrder->order_number}: " . $e->getMessage());
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::error("Failed to send checkout emails for order #{$freshOrder->order_number}: " . $e->getMessage(), [
                    'trace' => $e->getTraceAsString()
                ]);
            }
        };

        // Execute immediately to prevent FastCGI / shared hosting from dropping background tasks before SMTP completes
        try {
            $sendEmails();
        } catch (\Throwable $e) {
            Log::error('Synchronous email execution failed: ' . $e->getMessage());
        }

        session()->put('checkout_recent_order_id', $order->id);

        return redirect()->route('checkout.success', ['order' => $order->id]);
    }

    /**
     * Show success page.
     */
    public function success($id)
    {
        $query = Order::with(['items.product.images', 'items.product.primaryImage', 'items.variant', 'quote', 'invoice']);
        $order = ctype_digit((string) $id)
            ? $query->where('id', (int) $id)->firstOrFail()
            : $query->where('order_number', (string) $id)->firstOrFail();

        $pickupStore = $this->resolveCasablancaPickupStore();
        $pickupMapsUrl = self::CASABLANCA_PICKUP_MAPS_URL;
        $pickupPhone = $pickupStore?->phone ?: self::CASABLANCA_PICKUP_PHONE;

        $isOrderOwner = (int) session('checkout_recent_order_id') === (int) $order->id
            || (auth()->check() && (int) auth()->id() === (int) $order->user_id);
        $canAddUpsell = !$order->isDevisRequest()
            && $isOrderOwner
            && in_array(strtolower((string) $order->status), ['pending', 'en_traitement'], true);

        $upsellProducts = $canAddUpsell
            ? app(\App\Services\SmartOrderUpsellService::class)->getRecommendationsForOrder($order)
            : collect();

        return view('frontend.checkout.success', compact('order', 'pickupMapsUrl', 'pickupPhone', 'upsellProducts', 'canAddUpsell'));
    }

    /**
     * One-click post-purchase upsell: add a recommended product directly to the just-confirmed order.
     */
    public function addUpsellItem(Request $request, $id)
    {
        $order = ctype_digit((string) $id)
            ? Order::findOrFail((int) $id)
            : Order::where('order_number', (string) $id)->firstOrFail();

        $isOrderOwner = (int) session('checkout_recent_order_id') === (int) $order->id
            || (auth()->check() && (int) auth()->id() === (int) $order->user_id);

        if (!$isOrderOwner) {
            return response()->json([
                'success' => false,
                'message' => __('Action non autorisée pour cette commande.'),
            ], 403);
        }

        if ($order->isDevisRequest() || !in_array(strtolower((string) $order->status), ['pending', 'en_traitement'], true)) {
            return response()->json([
                'success' => false,
                'message' => __('Cette commande ne peut plus être modifiée en ligne.'),
            ], 422);
        }

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        try {
            $actorId = auth()->id() ?? $order->user_id ?? \App\Models\User::value('id');
            $result = $order->addItem([
                'product_id' => (int) $validated['product_id'],
                'variant_id' => !empty($validated['variant_id']) ? (int) $validated['variant_id'] : null,
                'quantity' => (int) ($validated['quantity'] ?? 1),
                'store_id' => Product::defaultStoreId(),
            ], $actorId);

            $freshOrder = $result['order'];
            $addedItem = $result['item'] ?? null;

            if ($addedItem) {
                $sessionKey = 'checkout_upsell_item_ids.' . $order->id;
                $trackedIds = (array) session($sessionKey, []);
                $trackedIds[] = (int) $addedItem->id;
                session()->put($sessionKey, array_values(array_unique($trackedIds)));
            }

            $this->sendUpdatedCustomerOrderEmail($freshOrder);

            return response()->json([
                'success' => true,
                'message' => __('Produit ajouté à votre commande avec succès !'),
                'order_item_id' => $addedItem ? (int) $addedItem->id : null,
                'order_total' => round((float) $freshOrder->total, 2),
                'order_total_formatted' => currency($freshOrder->total),
                'items_count' => (int) $freshOrder->items->sum('quantity'),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Upsell addItem failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => __('Impossible d\'ajouter ce produit pour le moment.'),
            ], 500);
        }
    }

    /**
     * Undo a post-purchase upsell item added during the current confirmation session.
     */
    public function removeUpsellItem(Request $request, $id, $itemId)
    {
        $order = ctype_digit((string) $id)
            ? Order::findOrFail((int) $id)
            : Order::where('order_number', (string) $id)->firstOrFail();

        $isOrderOwner = (int) session('checkout_recent_order_id') === (int) $order->id
            || (auth()->check() && (int) auth()->id() === (int) $order->user_id);

        if (!$isOrderOwner) {
            return response()->json([
                'success' => false,
                'message' => __('Action non autorisée pour cette commande.'),
            ], 403);
        }

        if ($order->isDevisRequest() || !in_array(strtolower((string) $order->status), ['pending', 'en_traitement'], true)) {
            return response()->json([
                'success' => false,
                'message' => __('Cette commande ne peut plus être modifiée en ligne.'),
            ], 422);
        }

        $sessionKey = 'checkout_upsell_item_ids.' . $order->id;
        $trackedIds = array_map('intval', (array) session($sessionKey, []));
        if (!in_array((int) $itemId, $trackedIds, true)) {
            return response()->json([
                'success' => false,
                'message' => __('Cet article ne peut pas être retiré ici.'),
            ], 403);
        }

        $item = $order->items()->where('id', (int) $itemId)->first();
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => __('Article introuvable dans cette commande.'),
            ], 404);
        }

        try {
            $actorId = auth()->id() ?? $order->user_id ?? \App\Models\User::value('id');
            $result = $order->removeItem($item, $actorId);
            $freshOrder = $result['order'];

            $remainingIds = array_values(array_diff($trackedIds, [(int) $itemId]));
            session()->put($sessionKey, $remainingIds);

            $this->sendUpdatedCustomerOrderEmail($freshOrder);

            return response()->json([
                'success' => true,
                'message' => __('Article retiré de votre commande.'),
                'order_total' => round((float) $freshOrder->total, 2),
                'order_total_formatted' => currency($freshOrder->total),
                'items_count' => (int) $freshOrder->items->sum('quantity'),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Upsell removeItem failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => __('Impossible de retirer cet article pour le moment.'),
            ], 500);
        }
    }

    /**
     * Re-send the updated OrderConfirmation email to the client after post-checkout upsell changes.
     */
    protected function sendUpdatedCustomerOrderEmail(Order $order): void
    {
        try {
            $customerEmail = !empty($order->customer_email) ? trim(strtolower((string) $order->customer_email)) : null;
            if (empty($customerEmail) || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
                return;
            }

            MailConfigService::applyConfig();

            $freshOrder = Order::with(['items.product.images', 'items.product.primaryImage', 'items.variant'])
                ->find($order->id);
            if ($freshOrder) {
                Mail::to($customerEmail)->send(new OrderConfirmation($freshOrder, true));
            }
        } catch (\Throwable $e) {
            Log::warning("Failed to send updated order confirmation email for #{$order->order_number}: " . $e->getMessage());
        }
    }

    /**
     * Return real-time status and details of the order for live tracking.
     */
    public function liveStatus($id)
    {
        $query = Order::with(['items.product.images', 'items.product.primaryImage', 'items.variant']);
        $order = ctype_digit((string) $id)
            ? $query->where('id', (int) $id)->firstOrFail()
            : $query->where('order_number', (string) $id)->firstOrFail();

        $status = $order->status;
        $paymentStatus = $order->payment_status;

        $stepIndex = match($status) {
            'pending' => 1,
            'en_traitement' => 2,
            'reserved' => 2,
            'processing' => 2,
            'ready' => 2,
            'shipped' => 3,
            'delivered' => 4,
            'cancelled' => -1,
            'retour' => -1,
            default => 1,
        };

        $statusLabel = match($status) {
            'pending' => __('Validée'),
            'en_traitement' => __('En Traitement'),
            'reserved' => __('Réservé'),
            'processing' => __('En préparation'),
            'ready' => __('Prête'),
            'shipped' => __('Expédiée'),
            'delivered' => __('Livrée'),
            'cancelled' => __('Annulée'),
            'retour' => __('Retour'),
            default => ucfirst($status),
        };

        $statusBadgeClass = match($status) {
            'pending' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'en_traitement' => 'bg-warning-subtle text-dark border border-warning',
            'reserved' => 'bg-primary-subtle text-primary border border-primary-subtle',
            'processing' => 'bg-info-subtle text-info border border-info-subtle',
            'ready' => 'bg-success-subtle text-success border border-success-subtle',
            'shipped' => 'bg-primary-subtle text-primary border border-primary-subtle',
            'delivered' => 'bg-success-subtle text-success border border-success-subtle',
            'cancelled' => 'bg-danger-subtle text-danger border border-danger-subtle',
            'retour' => 'bg-danger-subtle text-danger border border-danger-subtle',
            default => 'bg-light text-dark border',
        };

        $statusBadgeIcon = match($status) {
            'pending' => 'fas fa-clock text-warning',
            'en_traitement' => 'fas fa-spinner text-warning',
            'reserved' => 'fas fa-bookmark text-primary',
            'processing' => 'fas fa-box-open text-info',
            'ready' => 'fas fa-box-check text-success',
            'shipped' => 'fas fa-truck-fast text-primary',
            'delivered' => 'fas fa-circle-check text-success',
            'cancelled' => 'fas fa-circle-xmark text-danger',
            'retour' => 'fas fa-rotate-left text-danger',
            default => 'fas fa-clock text-secondary',
        };

        $paymentLabel = match($paymentStatus) {
            'paid' => __('Payé'),
            'partial' => __('Avance'),
            'failed' => __('Échoué'),
            'refunded' => __('Remboursé'),
            default => __('Commande validée'),
        };

        $paymentBadgeClass = match($paymentStatus) {
            'paid' => 'bg-success-subtle text-success border border-success-subtle',
            'partial' => 'bg-primary-subtle text-primary border border-primary-subtle',
            'failed' => 'bg-danger-subtle text-danger border border-danger-subtle',
            'refunded' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
            default => 'bg-white text-success border border-success-subtle',
        };

        $hero = match($status) {
            'en_traitement' => [
                'badge_text' => __('Commande en traitement'),
                'badge_class' => 'bg-warning-subtle text-dark border border-warning',
                'badge_icon' => 'fas fa-spinner me-1.5',
                'title' => __('Commande en traitement !'),
                'subtitle' => __('Votre commande est actuellement prise en charge par notre équipe.'),
                'icon' => 'fas fa-spinner',
                'accent' => 'linear-gradient(90deg, #ffc708 0%, #eab308 50%, #10b981 100%)',
                'icon_bg' => 'linear-gradient(135deg, #ffc708 0%, #eab308 100%)',
                'icon_glow' => 'rgba(255, 199, 8, 0.38)',
            ],
            'reserved' => [
                'badge_text' => __('Commande réservée'),
                'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'badge_icon' => 'fas fa-bookmark me-1.5',
                'title' => __('Commande réservée !'),
                'subtitle' => __('Vos articles ont bien été réservés par notre équipe. Nous vous tiendrons informé dès l\'étape suivante.'),
                'icon' => 'fas fa-bookmark',
                'accent' => 'linear-gradient(90deg, #7c3aed 0%, #6d28d9 50%, #10b981 100%)',
                'icon_bg' => 'linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%)',
                'icon_glow' => 'rgba(124, 58, 237, 0.35)',
            ],
            'processing' => [
                'badge_text' => __('Commande en cours de préparation'),
                'badge_class' => 'bg-info-subtle text-info border border-info-subtle',
                'badge_icon' => 'fas fa-box-open me-1.5',
                'title' => __('Commande en préparation !'),
                'subtitle' => __('Votre commande est actuellement en cours de préparation et de vérification par notre équipe logistique.'),
                'icon' => 'fas fa-box-open',
                'accent' => 'linear-gradient(90deg, #0284c7 0%, #0369a1 50%, #10b981 100%)',
                'icon_bg' => 'linear-gradient(135deg, #0284c7 0%, #0369a1 100%)',
                'icon_glow' => 'rgba(2, 132, 199, 0.35)',
            ],
            'ready' => [
                'badge_text' => __('Commande prête'),
                'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                'badge_icon' => 'fas fa-box-check me-1.5',
                'title' => __('Votre commande est prête !'),
                'subtitle' => __('Votre commande est prête pour le retrait en boutique ou la remise au transporteur.'),
                'icon' => 'fas fa-box-check',
                'accent' => 'linear-gradient(90deg, rgb(133 144 0) 0%, rgb(107 116 0) 50%, rgb(70 163 0) 100%)',
                'icon_bg' => 'linear-gradient(135deg, rgb(133 144 0) 0%, rgb(107 116 0) 100%)',
                'icon_glow' => 'rgba(133, 144, 0, 0.35)',
            ],
            'shipped' => [
                'badge_text' => __('Commande expédiée — En cours de livraison'),
                'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'badge_icon' => 'fas fa-truck-fast me-1.5',
                'title' => __('Votre commande est en route !'),
                'subtitle' => __('Votre colis a été remis à notre transporteur express et sera livré sous 24h à 48h.'),
                'icon' => 'fas fa-truck-fast',
                'accent' => 'linear-gradient(90deg, #3b82f6 0%, #1d4ed8 50%, #059669 100%)',
                'icon_bg' => 'linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%)',
                'icon_glow' => 'rgba(59, 130, 246, 0.35)',
            ],
            'delivered' => [
                'badge_text' => __('Commande livrée avec succès'),
                'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                'badge_icon' => 'fas fa-circle-check me-1.5',
                'title' => __('Commande livrée !'),
                'subtitle' => __('Votre commande a été livrée avec succès. Merci d\'avoir choisi WINA SHOP !'),
                'icon' => 'fas fa-check-double',
                'accent' => 'linear-gradient(90deg, #10b981 0%, #059669 100%)',
                'icon_bg' => 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                'icon_glow' => 'rgba(16, 185, 129, 0.35)',
            ],
            'cancelled' => [
                'badge_text' => __('Commande annulée'),
                'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                'badge_icon' => 'fas fa-circle-xmark me-1.5',
                'title' => __('Commande annulée'),
                'subtitle' => __('Cette commande a été annulée. Contactez notre support WhatsApp si vous avez la moindre question.'),
                'icon' => 'fas fa-xmark',
                'accent' => 'linear-gradient(90deg, #ef4444 0%, #b91c1c 100%)',
                'icon_bg' => 'linear-gradient(135deg, #ef4444 0%, #b91c1c 100%)',
                'icon_glow' => 'rgba(239, 68, 68, 0.35)',
            ],
            default => [
                'badge_text' => __('Commande enregistrée avec succès'),
                'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                'badge_icon' => 'fas fa-circle-check me-1.5',
                'title' => __('Order confirmed!'),
                'subtitle' => __('Thank you for your trust,') . ' ' . $order->customer_name . ' ! ' . __('We have received your order and are preparing it right away.'),
                'icon' => 'fas fa-check',
                'accent' => 'linear-gradient(90deg, #10b981 0%, #059669 50%, #dc2626 100%)',
                'icon_bg' => 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                'icon_glow' => 'rgba(16, 185, 129, 0.35)',
            ],
        };

        return response()->json([
            'success' => true,
            'id' => $order->id,
            'order_number' => $order->order_number,
            'customer_name' => $order->customer_name,
            'status' => $order->status,
            'status_label' => $statusLabel,
            'status_badge_class' => $statusBadgeClass,
            'status_badge_icon' => $statusBadgeIcon,
            'payment_status' => $order->payment_status,
            'payment_status_label' => $paymentLabel,
            'payment_badge_class' => $paymentBadgeClass,
            'notes' => $order->notes,
            'step_index' => $stepIndex,
            'hero' => $hero,
            'updated_at' => $order->updated_at ? $order->updated_at->toIso8601String() : null,
            'updated_at_formatted' => $order->updated_at ? $order->updated_at->format('H:i:s') : null,
        ]);
    }

    /**
     * Normalize and validate a checkout phone number (Moroccan local/international or E.164 international).
     */
    protected function normalizeAndValidatePhone(string $raw): ?string
    {
        $trimmed = trim($raw);
        if ($trimmed === '' || preg_match('/[a-zA-Z]/', $trimmed)) {
            return null;
        }

        // Only digits, spaces, +, -, ., (, ) allowed
        if (preg_match('/[^\d\s\+\-\.\(\)]/', $trimmed)) {
            return null;
        }

        $compact = preg_replace('/[\s\-\.\(\)]+/', '', $trimmed);
        if (str_starts_with($compact, '00')) {
            $compact = '+' . substr($compact, 2);
        }

        // Moroccan with country code (+212 or 212)
        if (preg_match('/^(?:\+?212)0?([5-8]\d{8})$/', $compact, $m)) {
            return '0' . $m[1];
        }
        if (preg_match('/^\+?212/', $compact)) {
            return null;
        }

        // Moroccan local 10 digits (05/06/07/08 + 8 digits) or 9 digits without leading 0
        if (preg_match('/^0([5-8]\d{8})$/', $compact, $m)) {
            return '0' . $m[1];
        }
        if (preg_match('/^([5-8]\d{8})$/', $compact, $m)) {
            return '0' . $m[1];
        }
        if (str_starts_with($compact, '0')) {
            return null;
        }

        // Valid international E.164 (+ followed by 8-15 digits, not starting with 0, not all identical digits)
        if (preg_match('/^\+[1-9]\d{7,14}$/', $compact)) {
            $digits = substr($compact, 1);
            if (! preg_match('/^(\d)\1+$/', $digits)) {
                return $compact;
            }
        }

        return null;
    }

    /**
     * Reverse-geocode browser GPS coordinates into a street address and matched delivery city.
     */
    public function reverseGeocode(Request $request)
    {
        $validated = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lon' => 'required|numeric|between:-180,180',
        ]);

        $latFmt = number_format((float) $validated['lat'], 6, '.', '');
        $lonFmt = number_format((float) $validated['lon'], 6, '.', '');
        $mapsUrl = "https://www.google.com/maps?q={$latFmt},{$lonFmt}";

        try {
            $response = Http::timeout(6)
                ->withHeaders([
                    'User-Agent' => 'WinaShopCheckout/1.0 (+' . config('app.url') . ')',
                ])
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'format' => 'jsonv2',
                    'lat' => $latFmt,
                    'lon' => $lonFmt,
                    'addressdetails' => 1,
                    'accept-language' => app()->getLocale() === 'ar' ? 'ar,fr' : 'fr,en',
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $addr = is_array($data['address'] ?? null) ? $data['address'] : [];

                $streetLine = trim(($addr['house_number'] ?? '') . ' ' . ($addr['road'] ?? $addr['pedestrian'] ?? $addr['residential'] ?? ''));
                $area = trim((string) ($addr['neighbourhood'] ?? $addr['suburb'] ?? $addr['quarter'] ?? ''));
                $district = trim((string) ($addr['city_district'] ?? ''));

                $parts = array_values(array_unique(array_filter([$streetLine, $area, $district], fn ($v) => $v !== '')));
                $resolvedAddress = !empty($parts)
                    ? Str::limit(implode(', ', $parts), 240, '')
                    : Str::limit((string) ($data['display_name'] ?? "Position GPS ({$latFmt}, {$lonFmt})"), 240, '');

                $resolvedCity = null;
                $cityCandidates = [];
                foreach (['city', 'town', 'village', 'municipality', 'county', 'state_district', 'state'] as $key) {
                    $val = trim((string) ($addr[$key] ?? ''));
                    if ($val !== '') {
                        $cityCandidates[$key] = $val;
                        $matched = DeliveryService::findCity($val);
                        if ($matched && !empty($matched['name_en'])) {
                            $resolvedCity = $matched['name_en'];
                            break;
                        }
                    }
                }
                if ($resolvedCity === null) {
                    foreach (['city', 'town', 'village', 'municipality'] as $fallbackKey) {
                        if (!empty($cityCandidates[$fallbackKey])) {
                            $resolvedCity = $cityCandidates[$fallbackKey];
                            break;
                        }
                    }
                }

                return response()->json([
                    'success' => true,
                    'address' => $resolvedAddress,
                    'city' => $resolvedCity,
                    'maps_url' => $mapsUrl,
                    'fallback' => false,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Reverse geocode fallback triggered: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'address' => "Position GPS ({$latFmt}, {$lonFmt})",
            'city' => null,
            'maps_url' => $mapsUrl,
            'fallback' => true,
        ]);
    }
}
