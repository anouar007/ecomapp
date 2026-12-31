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
        $cart = self::hydrateCartImages(session()->get('cart', []));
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
                    return response()->json([
                        'success' => false,
                        'message' => $errorMsg,
                        'requires_variant' => true
                    ], 422);
                }
                return back()->with('error', $errorMsg);
            }

            // Check stock based on variant or base product (skip if product is forced in stock)
            if (!$product->force_in_stock) {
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
            }
            
            $cart = session()->get('cart', []);
            $quantity = $request->integer('quantity', 1);
            if ($quantity < 1) {
                if ($isAjax) {
                    return response()->json([
                        'success' => false,
                        'message' => 'La quantité doit être au moins de 1.'
                    ], 422);
                }
                return back()->with('error', 'La quantité doit être au moins de 1.');
            }
            $cartKey = $variant ? "{$product->id}_{$variant->id}" : (string)$product->id;
            
            if (!$product->force_in_stock) {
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
            }

            $price = $variant ? (float)$variant->price : ($product->isOnSale() ? (float)$product->sale_price : (float)$product->price);
            $image = ($variant && $variant->image) ? $variant->image : $product->thumbnail;

            if (isset($cart[$cartKey])) {
                $cart[$cartKey]['quantity'] += $quantity;
                $cart[$cartKey]['image'] = $image;
            } else {
                $cart[$cartKey] = [
                    'product_id' => $product->id,
                    'variant_id' => $variant ? $variant->id : null,
                    'variant_name' => $variant ? $variant->name : null,
                    'name' => $product->name,
                    'quantity' => $quantity,
                    'price' => $price,
                    'image' => $image,
                    'category_name' => $product->category_name ?? 'Matériel Pro'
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
                    'message' => __('Equipment added to cart!'),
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

        if ($id && $quantity < 1) {
            return response()->json([
                'success' => false,
                'message' => 'La quantité doit être au moins de 1.'
            ], 422);
        }

        if ($id && $quantity > 0) {
            $cart = session()->get('cart', []);
            if (isset($cart[$id])) {
                // Check stock against variant or product (skip if product is forced in stock)
                $productId = $cart[$id]['product_id'] ?? explode('_', $id)[0];
                $product = Product::find($productId);
                if (!$product || !$product->force_in_stock) {
                    if (!empty($cart[$id]['variant_id'])) {
                        $variant = ProductVariant::find($cart[$id]['variant_id']);
                        if ($variant && $variant->stock < $quantity) {
                            return response()->json([
                                'success' => false,
                                'message' => "Seulement {$variant->stock} article(s) disponible(s) en stock pour '{$variant->name}'"
                            ], 400);
                        }
                    } else {
                        if ($product && $product->stock < $quantity) {
                            return response()->json([
                                'success' => false,
                                'message' => "Seulement {$product->stock} article(s) disponible(s) en stock"
                            ], 400);
                        }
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
     * Refresh cart item images from the database so every item always displays its current main product image.
     */
    public static function hydrateCartImages(array $cart): array
    {
        if (empty($cart)) {
            return $cart;
        }

        $productIds = [];
        $variantIds = [];
        foreach ($cart as $key => $details) {
            $prodId = (int) ($details['product_id'] ?? explode('_', (string) $key)[0]);
            if ($prodId > 0) {
                $productIds[] = $prodId;
            }
            if (!empty($details['variant_id'])) {
                $variantIds[] = (int) $details['variant_id'];
            }
        }

        $productIds = array_values(array_unique($productIds));
        if (empty($productIds)) {
            return $cart;
        }

        $products = Product::with(['images', 'primaryImage'])
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $variants = !empty($variantIds)
            ? \App\Models\ProductVariant::whereIn('id', array_values(array_unique($variantIds)))->get()->keyBy('id')
            : collect();

        foreach ($cart as $key => $details) {
            $prodId = (int) ($details['product_id'] ?? explode('_', (string) $key)[0]);
            $product = $products->get($prodId);
            if ($product) {
                $variantId = !empty($details['variant_id']) ? (int) $details['variant_id'] : null;
                $variant = $variantId ? $variants->get($variantId) : null;
                $cart[$key]['image'] = ($variant && !empty($variant->image_url))
                    ? $variant->image_url
                    : $product->thumbnail;
            }
        }

        return $cart;
    }

    /**
     * Return mini-cart items HTML for AJAX refresh.
     */
    public function miniCartItems()
    {
        $cart = self::hydrateCartImages(session()->get('cart', []));
        return view('frontend.cart.partials.mini-cart-items', compact('cart'));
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
