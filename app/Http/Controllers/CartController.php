<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Coupon;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * Display the cart.
     */
    public function index(Request $request)
    {
        $cart = session()->get('cart', []);
        $total = 0;
        
        foreach ($cart as $id => $details) {
            $total += (float)$details['price'] * (int)$details['quantity'];
        }

        // Support ?promo=CODE or ?ref=CODE in URL
        $urlPromo = $request->input('promo') ?? $request->input('ref');
        if (!empty($urlPromo) && !empty($cart)) {
            $code = strtoupper(trim($urlPromo));
            $coupon = Coupon::where('code', $code)->first();
            if ($coupon) {
                $validation = $coupon->isValid($total, auth()->check() ? auth()->user()->email : null, array_values($cart));
                if ($validation['valid']) {
                    $discount = $coupon->calculateDiscount($total, array_values($cart));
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

        $appliedCoupon = null;
        $discount = 0.0;
        if (session()->has('applied_coupon')) {
            $sessionCoupon = session()->get('applied_coupon');
            $coupon = Coupon::find($sessionCoupon['id'] ?? null) ?? Coupon::where('code', $sessionCoupon['code'] ?? '')->first();
            if ($coupon) {
                $validation = $coupon->isValid($total, auth()->check() ? auth()->user()->email : null, array_values($cart));
                if ($validation['valid']) {
                    $discount = $coupon->calculateDiscount($total, array_values($cart));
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

        return view('frontend.cart.index', compact('cart', 'total', 'discount', 'appliedCoupon'));
    }

    /**
     * Helper to get list of distinct product IDs present in cart.
     */
    private function getCartProductIds(array $cart): array
    {
        $ids = [];
        foreach ($cart as $k => $item) {
            if (isset($item['product_id'])) {
                $ids[] = (int) $item['product_id'];
            } else {
                $parts = explode('_', (string) $k);
                if (!empty($parts[0])) {
                    $ids[] = (int) $parts[0];
                }
            }
        }
        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * Add item to cart.
     */
    public function addToCart(Request $request, $id)
    {
        try {
            $product = Product::with(['images', 'primaryImage', 'productCategory', 'variants'])->findOrFail($id);
            $isAjax = $request->wantsJson() || $request->ajax();
            
            $variant = null;
            if ($request->filled('variant_id')) {
                $variant = $product->variants()->find($request->variant_id);
                if (!$variant) {
                    if ($isAjax) {
                        return response()->json(['success' => false, 'message' => 'Déclinaison introuvable'], 404);
                    }
                    return back()->with('error', 'Déclinaison introuvable');
                }
            } elseif ($product->has_variants && $product->variants()->exists()) {
                $errorMsg = app()->getLocale() === 'ar' ? 'يرجى اختيار خيار / نوع قبل الإضافة إلى السلة' : (app()->getLocale() === 'en' ? 'Please select an option before adding to cart' : 'Veuillez sélectionner une option avant d\'ajouter au panier');
                if ($isAjax) {
                    $activeVariants = $product->variants()
                        ->where('status', 'active')
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get(['id', 'name', 'price', 'stock', 'color_code', 'image']);
                    if ($activeVariants->isEmpty()) {
                        $activeVariants = $product->variants()->orderBy('id')->get(['id', 'name', 'price', 'stock', 'color_code', 'image']);
                    }

                    return response()->json([
                        'success' => false,
                        'message' => $errorMsg,
                        'requires_variant' => true,
                        'product' => [
                            'id' => $product->id,
                            'name' => $product->name,
                            'image' => $product->thumbnail,
                            'url' => route('shop.show', $product->slug ?: $product->id),
                        ],
                        'variants' => $activeVariants->map(function ($v) use ($product) {
                            $vImg = $product->thumbnail;
                            if (!empty($v->image)) {
                                $cleanVImg = ltrim($v->image, '/');
                                if (str_starts_with($v->image, 'http')) {
                                    $vImg = $v->image;
                                } elseif (str_starts_with($cleanVImg, 'images/') || file_exists(public_path($cleanVImg))) {
                                    $vImg = asset($cleanVImg);
                                } else {
                                    $vImg = \Illuminate\Support\Facades\Storage::url($v->image);
                                }
                            }
                            return [
                                'id' => $v->id,
                                'name' => $v->name,
                                'price' => (float) $v->price,
                                'formatted_price' => currency($v->price),
                                'stock' => (int) $v->stock,
                                'in_stock' => (int) $v->stock > 0,
                                'color_code' => $v->color_code,
                                'image' => $vImg,
                            ];
                        })->values(),
                    ], 422);
                }
                return back()->with('error', $errorMsg);
            }

            // Check stock based on variant or base product
            if ($variant) {
                if (!$variant->isInStock()) {
                    if ($isAjax) {
                        return response()->json([
                            'success' => false,
                            'message' => "La variante '{$variant->name}' est actuellement en rupture de stock"
                        ], 400);
                    }
                    return back()->with('error', "La variante '{$variant->name}' est actuellement en rupture de stock");
                }
            } else {
                if (!$product->isInStock()) {
                    if ($isAjax) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Ce produit est actuellement en rupture de stock'
                        ], 400);
                    }
                    return back()->with('error', 'Ce produit est actuellement en rupture de stock');
                }
            }
            
            $cart = session()->get('cart', []);
            $quantity = $request->integer('quantity', 1);
            $cartKey = $variant ? "{$product->id}_{$variant->id}" : (string)$product->id;
            
            $maxStock = $variant ? (int)$variant->stock : (int)$product->stock;
            $currentQty = isset($cart[$cartKey]) ? $cart[$cartKey]['quantity'] : 0;
            
            if (($currentQty + $quantity) > $maxStock) {
                $varLabel = $variant ? " pour la variante '{$variant->name}'" : "";
                if ($isAjax) {
                    return response()->json([
                        'success' => false,
                        'message' => "Seulement {$maxStock} article(s) disponible(s) en stock{$varLabel}"
                    ], 400);
                }
                return back()->with('error', "Seulement {$maxStock} article(s) disponible(s) en stock{$varLabel}");
            }

            $price = $variant ? (float)$variant->price : ($product->isOnSale() ? (float)$product->sale_price : (float)$product->price);
            $image = ($variant && $variant->image) ? $variant->image : $product->thumbnail;

            if (isset($cart[$cartKey])) {
                $cart[$cartKey]['quantity'] += $quantity;
            } else {
                $cart[$cartKey] = [
                    'product_id' => $product->id,
                    'variant_id' => $variant ? $variant->id : null,
                    'variant_name' => $variant ? $variant->name : null,
                    'name' => $product->name,
                    'quantity' => $quantity,
                    'price' => $price,
                    'image' => $image,
                    'category_name' => $product->category_name ?? 'Collection Solina'
                ];
            }

            session()->put('cart', $cart);

            if ($isAjax) {
                $cartCount = array_sum(array_column($cart, 'quantity'));
                $total = 0;
                foreach ($cart as $item) {
                    $total += $item['price'] * $item['quantity'];
                }
                return response()->json([
                    'success' => true, 
                    'message' => 'Pièce ajoutée à votre panier',
                    'cartCount' => $cartCount,
                    'cartTotal' => currency($total),
                    'rawTotal' => $total,
                    'productId' => (int) $id,
                    'cartKey' => $cartKey,
                    'cartProductIds' => $this->getCartProductIds($cart)
                ]);
            }

            return redirect()->back()->with('success', 'Produit ajouté au panier !');
        } catch (\Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
            return redirect()->back()->with('error', 'Erreur lors de l\'ajout au panier : ' . $e->getMessage());
        }
    }

    /**
     * Update item quantity.
     */
    public function update(Request $request)
    {
        $id = (string) $request->id;
        $quantity = (int) $request->quantity;

        if ($id && $quantity > 0) {
            $cart = session()->get('cart', []);
            if (isset($cart[$id])) {
                // Check stock against variant or product
                if (!empty($cart[$id]['variant_id'])) {
                    $variant = ProductVariant::find($cart[$id]['variant_id']);
                    if ($variant && $variant->stock < $quantity) {
                        return response()->json([
                            'success' => false,
                            'message' => "Seulement {$variant->stock} article(s) disponible(s) en stock pour '{$variant->name}'"
                        ], 400);
                    }
                } else {
                    $productId = $cart[$id]['product_id'] ?? $id;
                    $product = Product::find($productId);
                    if ($product && $product->stock < $quantity) {
                        return response()->json([
                            'success' => false,
                            'message' => "Seulement {$product->stock} article(s) disponible(s) en stock"
                        ], 400);
                    }
                }

                $cart[$id]['quantity'] = $quantity;
                session()->put('cart', $cart);

                $total = 0;
                foreach ($cart as $item) {
                    $total += $item['price'] * $item['quantity'];
                }
                $itemTotal = $cart[$id]['price'] * $quantity;
                $cartCount = array_sum(array_column($cart, 'quantity'));

                return response()->json([
                    'success'        => true,
                    'cartCount'      => $cartCount,
                    'quantity'       => $quantity,
                    'itemTotal'      => currency($itemTotal),
                    'cartTotal'      => currency($total),
                    'rawTotal'       => $total,
                    'isEmpty'        => count($cart) === 0,
                    'cartProductIds' => $this->getCartProductIds($cart),
                ]);
            }
        }

        return response()->json(['success' => false, 'message' => 'Article introuvable dans le panier'], 400);
    }

    /**
     * Remove item from cart.
     */
    public function remove(Request $request)
    {
        $id = (string) $request->id;
        if ($id) {
            $cart = session()->get('cart', []);
            if (isset($cart[$id])) {
                unset($cart[$id]);
                session()->put('cart', $cart);
            }

            $total = 0;
            foreach ($cart as $item) {
                $total += $item['price'] * $item['quantity'];
            }
            $cartCount = array_sum(array_column($cart, 'quantity'));

            return response()->json([
                'success' => true,
                'cartCount' => $cartCount,
                'cartTotal' => currency($total),
                'isEmpty' => count($cart) === 0,
                'removedId' => $id,
                'cartProductIds' => $this->getCartProductIds($cart)
            ]);
        }

        return response()->json(['success' => false], 400);
    }

    /**
     * Return mini-cart items HTML for AJAX refresh.
     */
    public function miniCartItems()
    {
        $cart = session()->get('cart', []);
        return view('frontend.cart.partials.mini-cart-items', compact('cart'));
    }

    /**
     * The "Ajouté au panier" panel: what was just added, what goes with it, and the cart total.
     */
    public function added(int $id)
    {
        $product = Product::with(['images', 'productCategory', 'brand'])->findOrFail($id);
        $cart = session()->get('cart', []);
        $inCartIds = \App\Services\CrossSellService::cartProductIds();
        $suggestions = \App\Services\CrossSellService::goesWith($product, 3, $inCartIds, \App\Services\CrossSellService::cartDepartments());

        if ($suggestions->isEmpty()) {
            $suggestions = Product::where('status', 'active')
                ->where('id', '!=', $product->id)
                ->whereNotIn('id', $inCartIds)
                ->with(['images', 'productCategory'])
                ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$product->category_id])
                ->orderByDesc('id')
                ->take(3)
                ->get();
        }

        $total = 0;
        foreach ($cart as $line) {
            $total += $line['price'] * $line['quantity'];
        }
        $count = array_sum(array_column($cart, 'quantity'));

        return response()->json([
            'html' => view('frontend.cart.partials.added-panel', compact('product', 'suggestions', 'total', 'count', 'inCartIds'))->render(),
            'cartCount' => $count,
        ]);
    }

    /**
     * Return mini-cart footer HTML for AJAX refresh.
     */
    public function miniCartFooter()
    {
        $cart = session()->get('cart', []);
        $total = 0;
        foreach ($cart as $details) {
            $total += $details['price'] * $details['quantity'];
        }
        
        if (count($cart) === 0) {
            return '';
        }
        
        return view('frontend.cart.partials.mini-cart-footer', compact('total'));
    }

    /**
     * Apply promo code to cart session.
     */
    public function applyCoupon(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
        ]);

        $code = strtoupper(trim($request->code));
        $coupon = Coupon::where('code', $code)->first();

        if (!$coupon) {
            return response()->json([
                'success' => false,
                'message' => __('Code promo invalide ou introuvable.')
            ], 404);
        }

        $cart = session()->get('cart', []);
        if (empty($cart)) {
            return response()->json([
                'success' => false,
                'message' => __('Votre panier est vide.')
            ], 400);
        }

        $subtotal = 0;
        foreach ($cart as $item) {
            $subtotal += (float)$item['price'] * (int)$item['quantity'];
        }

        $customerEmail = auth()->check() ? auth()->user()->email : $request->customer_email;
        $validation = $coupon->isValid($subtotal, $customerEmail, array_values($cart));

        if (!$validation['valid']) {
            return response()->json([
                'success' => false,
                'message' => $validation['message']
            ], 422);
        }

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

        return response()->json([
            'success' => true,
            'message' => __('Code promo ":code" appliqué avec succès !', ['code' => $coupon->code]),
            'coupon' => [
                'code' => $coupon->code,
                'discount' => $discount,
                'formatted_discount' => currency($discount),
                'is_free_shipping' => $coupon->isFreeShipping(),
            ],
            'subtotal' => currency($subtotal),
            'newTotal' => currency(max(0, $subtotal - $discount)),
            'rawDiscount' => $discount,
        ]);
    }

    /**
     * Remove applied promo code from session.
     */
    public function removeCoupon()
    {
        session()->forget('applied_coupon');
        $cart = session()->get('cart', []);
        $subtotal = 0;
        foreach ($cart as $item) {
            $subtotal += (float)$item['price'] * (int)$item['quantity'];
        }

        return response()->json([
            'success' => true,
            'message' => __('Code promo retiré.'),
            'cartTotal' => currency($subtotal),
            'rawTotal' => $subtotal,
        ]);
    }
}
