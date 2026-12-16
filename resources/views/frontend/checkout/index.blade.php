@extends('layouts.frontend')

@section('meta_title', __('Checkout') . ' — ' . setting('app_name', 'Full Frame House'))

@section('content')
@php
    $isArabic = app()->getLocale() === 'ar';
    // Same settings and defaults as the currency() helper, for the totals updated in the browser
    $money = [
        'symbol' => setting('currency_symbol', '$') ?: '$',
        'decimals' => (int) (setting('currency_decimals') ?: 2),
        'point' => (string) (setting('decimal_separator') ?: '.'),
        'thousands' => (string) (setting('thousands_separator') ?? ','),
        'before' => (setting('currency_position', 'before') ?: 'before') === 'before',
    ];
@endphp
<div class="ffh-wrap ffh-checkout">
    <nav class="ffh-crumbs" aria-label="{{ __('Breadcrumb') }}">
        <a href="{{ route('cart.index') }}">{{ __('My Cart') }}</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ __('Checkout') }}</span>
    </nav>
    <h1>{{ __('Checkout') }}</h1>

    <div class="ffh-co-layout">
        <form action="{{ route('checkout.store') }}" method="POST" id="checkout-form">
            @csrf
            <label class="ffh-co-field">
                <span>{{ __('Full name') }}</span>
                <input type="text" name="customer_name" value="{{ old('customer_name', auth()->user()?->name) }}" autocomplete="name" maxlength="255" required>
                @error('customer_name')<em role="alert">{{ $message }}</em>@enderror
            </label>
            <label class="ffh-co-field">
                <span>{{ __('Phone number') }}</span>
                <input type="tel" name="customer_phone" value="{{ old('customer_phone') }}" autocomplete="tel" inputmode="tel" placeholder="06 12 34 56 78" maxlength="20" dir="ltr" required>
                @error('customer_phone')<em role="alert">{{ $message }}</em>@enderror
            </label>
            <label class="ffh-co-field">
                <span>{{ __('City') }}</span>
                <input type="text" name="shipping_city" id="checkout-city" value="{{ old('shipping_city') }}" list="checkout-cities" autocomplete="address-level2" maxlength="255" required>
                @error('shipping_city')<em role="alert">{{ $message }}</em>@enderror
            </label>
            <datalist id="checkout-cities">
                @foreach($cities as $city)
                <option value="{{ $isArabic ? $city['name_ar'] : $city['name_en'] }}"></option>
                @endforeach
            </datalist>
            <label class="ffh-co-field">
                <span>{{ __('Address') }}</span>
                <input type="text" name="shipping_address" value="{{ old('shipping_address') }}" autocomplete="street-address" placeholder="{{ __('Neighbourhood, street, number') }}" maxlength="255" required>
                @error('shipping_address')<em role="alert">{{ $message }}</em>@enderror
            </label>
        </form>

        <aside class="ffh-co-summary" aria-label="{{ __('Order Summary') }}">
            <ul>
                @foreach($cart as $item)
                @php
                    $image = $item['image'] ?? null;
                    $image = !$image ? asset('images/camera/cat_cameras.jpg')
                        : (\Illuminate\Support\Str::startsWith($image, ['http', '/', 'images/']) ? asset(ltrim($image, '/')) : Storage::url($image));
                @endphp
                <li>
                    <img src="{{ $image }}" alt="" width="52" height="52">
                    <span><bdi>{{ $item['name'] }}</bdi><small>× {{ $item['quantity'] }}</small></span>
                    <strong><bdi>{{ currency($item['price'] * $item['quantity']) }}</bdi></strong>
                </li>
                @endforeach
            </ul>
            <dl>
                <div><dt>{{ __('Subtotal') }}</dt><dd><bdi>{{ currency($total) }}</bdi></dd></div>
                <div><dt>{{ __('Delivery') }}</dt><dd><bdi id="checkout-shipping">—</bdi></dd></div>
                <div class="is-total"><dt>{{ __('Total') }}</dt><dd><bdi id="checkout-total">{{ currency($total) }}</bdi></dd></div>
            </dl>
            <button type="submit" form="checkout-form" class="ffh-btn ffh-btn-red">{{ __('Confirm order') }}</button>
            <p>{{ __('Pay in cash on delivery.') }}</p>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Delivery fee as the city is typed. Same matching rule as DeliveryService::findCity.
(function () {
    const input = document.getElementById('checkout-city');
    const cities = @json($cities);
    const money = @json($money);
    const subtotal = @json((float) $total);

    function format(amount) {
        const [whole, fraction] = amount.toFixed(money.decimals).split('.');
        const number = whole.replace(/\B(?=(\d{3})+(?!\d))/g, money.thousands) + (fraction ? money.point + fraction : '');
        return money.before ? money.symbol + number : number + ' ' + money.symbol;
    }

    function update() {
        const typed = input.value.trim().toLowerCase();
        let fee = null;
        if (typed) {
            const city = cities.find(c => typed === c.name_en.toLowerCase() || typed === c.name_ar.toLowerCase())
                || cities.find(c => c.name_en.toLowerCase().startsWith(typed) || typed.startsWith(c.name_en.toLowerCase()));
            fee = city ? Number(city.price) : 40;
        }
        document.getElementById('checkout-shipping').textContent = fee === null ? '—' : format(fee);
        document.getElementById('checkout-total').textContent = format(subtotal + (fee || 0));
    }

    input.addEventListener('input', update);
    update();

    // One order per click
    document.getElementById('checkout-form').addEventListener('submit', () => {
        document.querySelector('[form="checkout-form"]').disabled = true;
    });
    window.addEventListener('pageshow', () => { document.querySelector('[form="checkout-form"]').disabled = false; });
})();
</script>
@endpush
