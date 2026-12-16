{{-- Storefront footer. Data comes from App\View\Composers\StorefrontComposer --}}
@php
    // Only real links are shown: the settings may hold "#" as a placeholder.
    $socialLinks = array_filter([
        'Instagram' => setting('social_instagram'),
        'Facebook'  => setting('social_facebook'),
        'LinkedIn'  => setting('social_linkedin'),
        'X'         => setting('social_twitter'),
    ], fn ($url) => $url && str_starts_with($url, 'http'));

    $whatsappDigits = preg_replace('/[^0-9]/', '', (string) setting('social_whatsapp', '+212661987654'));
    if ($whatsappDigits) {
        $socialLinks['WhatsApp'] = 'https://wa.me/' . $whatsappDigits;
    }
@endphp

<footer class="ffh-footer">
    <div class="ffh-wrap ffh-footer-grid">
        <div class="ffh-footer-brand">
            <img src="{{ $customLogo ?? asset('images/brand/logo-white.png') }}" alt="{{ $storeName }}" loading="lazy">
            <p>{{ __('Professional photo, video and sound equipment. Casablanca, Morocco.') }}</p>
            <p><a href="{{ $storePhoneHref }}"><bdi dir="ltr">{{ phone_display($storePhone) }}</bdi></a></p>
        </div>
        <div>
            <strong>{{ __('Shop') }}</strong>
            @foreach($mainCategories->take(5) as $navCat)
                <a href="{{ route('shop.index', ['category' => $navCat->slug]) }}">{{ $navCat->short_name }}</a>
            @endforeach
        </div>
        <div>
            <strong>{{ __('Help') }}</strong>
            <a href="{{ route('contact') }}#faq">{{ __('Delivery') }}</a>
            <a href="{{ route('about') }}#garantie">{{ __('Warranty and returns') }}</a>
            <a href="{{ route('contact') }}">{{ __('Business quote') }}</a>
            <a href="{{ route('contact') }}">{{ __('Contact') }}</a>
            <a href="{{ route('about') }}">{{ __('About') }}</a>
        </div>
        @if($socialLinks)
        <div>
            <strong>{{ __('Follow us') }}</strong>
            @foreach($socialLinks as $network => $url)
                <a href="{{ $url }}" target="_blank" rel="noopener">{{ $network }}</a>
            @endforeach
        </div>
        @endif
    </div>
    <div class="ffh-wrap ffh-footer-legal">&copy; {{ date('Y') }} {{ $storeName }} · <a href="{{ route('photo.credits') }}">{{ __('Photo credits') }}</a></div>
</footer>
