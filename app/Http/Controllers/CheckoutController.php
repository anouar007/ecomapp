<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\DeliveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    /**
     * Show the checkout form.
     */
    public function index()
    {
        $cart = session()->get('cart', []);
        
        if (empty($cart)) {
            return redirect()->route('shop.index')->with('error', __('Your cart is empty.'));
        }

        $total = 0;
        foreach ($cart as $id => $details) {
            $total += $details['price'] * $details['quantity'];
        }

        $cities = DeliveryService::getCities();

        return view('frontend.checkout.index', compact('cart', 'total', 'cities'));
    }

    /**
     * Process the checkout.
     */
    public function store(Request $request)
    {
        // Accept 0612345678, +212 612 345 678, 06-12-34-56-78... and store one form
        $phone = preg_replace('/[\s().-]+/', '', (string) $request->input('customer_phone'));
        $request->merge(['customer_phone' => preg_replace('/^(?:\+212|00212|212|0)?(?=[5-7]\d{8}$)/', '0', $phone)]);

        $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_phone' => ['required', 'regex:/^0[5-7]\d{8}$/'],
            'shipping_city' => 'required|string|max:255',
            'shipping_address' => 'required|string|max:255',
        ], [
            'required' => __('This field is required.'),
            'customer_phone.regex' => __('Enter a Moroccan number, for example 0612345678.'),
        ]);

        $cityName = trim($request->shipping_city);

        $cart = session()->get('cart', []);
        
        if (empty($cart)) {
            return redirect()->route('shop.index')->with('error', __('Your cart is empty.'));
        }

        $subtotal = 0;
        foreach ($cart as $id => $details) {
            $subtotal += $details['price'] * $details['quantity'];
        }

        // Calculate dynamic delivery fee from resolved city (defaulting to standard 40 DH if unlisted)
        $shippingCost = DeliveryService::getDeliveryCost($cityName, 40.0);
        $tax = 0;
        $total = $subtotal + $shippingCost;

        // Create Order
        $order = Order::create([
            'order_number' => 'ORD-' . strtoupper(Str::random(10)),
            'user_id' => auth()->id(), // Link to user if logged in
            'customer_name' => $request->customer_name,
            'customer_email' => auth()->user()?->email,
            'customer_phone' => $request->customer_phone,
            'shipping_address' => $request->shipping_address,
            'shipping_city' => $cityName,
            'shipping_zip'   => 'N/A',
            'shipping_country' => 'Morocco',
            'subtotal' => $subtotal,
            'tax' => $tax,
            'shipping_cost' => $shippingCost,
            'total' => $total,
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'cod',
        ]);

        // Create Order Items and Update Stock
        foreach ($cart as $id => $details) {
            $product = \App\Models\Product::find($id);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $id,
                'product_sku' => $product ? $product->sku : 'N/A',
                'product_name' => $details['name'],
                'price' => $details['price'],
                'quantity' => $details['quantity'],
                'subtotal' => $details['price'] * $details['quantity'],
            ]);

            // Decrement Stock
            if ($product && $product->track_inventory) {
                $product->decrement('stock', $details['quantity']);
            }
        }

        // Send Emails
        // Separately: a failed or missing customer email must not stop the notification to the shop
        if ($order->customer_email) {
            try {
                \Illuminate\Support\Facades\Mail::to($order->customer_email)->send(new \App\Mail\OrderConfirmation($order));
            } catch (\Exception $e) {
                \Log::error('Failed to send the order confirmation: ' . $e->getMessage());
            }
        }
        try {
            \Illuminate\Support\Facades\Mail::to(setting('contact_email', 'admin@speed.com'))->send(new \App\Mail\NewOrderNotification($order));
        } catch (\Exception $e) {
            \Log::error('Failed to send the new order notification: ' . $e->getMessage());
        }

        // Clear Cart
        session()->forget('cart');

        return redirect()->route('checkout.success', ['order' => $order->id]);
    }

    /**
     * Show success page.
     */
    public function success($id)
    {
        $order = Order::findOrFail($id);
        return view('frontend.checkout.success', compact('order'));
    }
}
