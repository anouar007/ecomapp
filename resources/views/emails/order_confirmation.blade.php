<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f8f9fa; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .header { text-align: center; border-bottom: 2px solid #f0f0f0; padding-bottom: 20px; margin-bottom: 30px; }
        .logo { font-size: 24px; font-weight: bold; color: #3b82f6; text-decoration: none; }
        .order-info { background: #f8fbff; padding: 20px; border-radius: 6px; border: 1px solid #e2e8f0; margin-bottom: 30px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th { text-align: start; padding: 12px; border-bottom: 2px solid #eee; color: #666; font-size: 14px; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
        .total-row td { border-bottom: none; font-weight: bold; font-size: 18px; color: #3b82f6; }
        .footer { text-align: center; margin-top: 40px; font-size: 12px; color: #999; }
        .btn { display: inline-block; padding: 12px 24px; background: #3b82f6; color: white; text-decoration: none; border-radius: 30px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="{{ url('/') }}" class="logo">{{ setting('app_name', 'Speed Store') }}</a>
        </div>

        <h2>{{ __('Thank you for your order!') }} 🎉</h2>
        <p>{{ __('Hello :name,', ['name' => $order->customer_name]) }}</p>
        <p>{{ __('We have received your order and are preparing it. We will check your details and let you know when it is on its way.') }}</p>

        <div class="order-info">
            <strong>{{ __('Order Number') }}:</strong> #{{ $order->order_number }}<br>
            <strong>{{ __('Date') }}:</strong> {{ $order->created_at->translatedFormat('d M Y') }}<br>
            <strong>{{ __('Status') }}:</strong> {{ __(ucfirst($order->status)) }}
        </div>

        <h3>{{ __('Order Summary') }}</h3>
        <table>
            <thead>
                <tr>
                    <th>{{ __('Product') }}</th>
                    <th>{{ __('Quantity') }}</th>
                    <th style="text-align: end;">{{ __('Price') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td style="text-align: end;">{{ currency($item->subtotal) }}</td>
                </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="2" style="text-align: end;">{{ __('Total') }}:</td>
                    <td style="text-align: end;">{{ $order->formatted_total }}</td>
                </tr>
            </tbody>
        </table>

        <h3>{{ __('SHIPPING ADDRESS') }}</h3>
        <p>
            {{ $order->shipping_address }}<br>
            {{ $order->shipping_city }}<br>
            {{ __($order->shipping_country) }}
        </p>

        <p style="text-align: center; margin-top: 30px;">
            <a href="{{ route('customer.orders.show', $order) }}" class="btn">{{ __('View Order Status') }}</a>
        </p>

        <div class="footer">
            &copy; {{ date('Y') }} {{ setting('company_name') }}. {{ __('All rights reserved.') }}
        </div>
    </div>
</body>
</html>
