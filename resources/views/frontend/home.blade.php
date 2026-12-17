@extends('layouts.frontend')

@section('meta_title', setting('app_name', 'Full Frame House') . ' — ' . __('Cinema Equipment, 8K Cameras & Pro Optics in Morocco'))
@section('meta_description', __('Discover our catalogue of cinema cameras, full-frame hybrid bodies, professional lenses, stabilizers and studio lighting in Morocco.'))

@section('json_ld')
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "WebSite",
  "name": "{{ setting('app_name', 'Full Frame House') }}",
  "url": "{{ url('/') }}"
}
</script>
@endsection

@section('content')
@php
    $fallbackImg = asset('images/camera/cat_cameras.jpg');
    $address = trim((string) setting('company_address', ''));
    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($storeName . ' ' . ($address ?: 'Casablanca'));
    $waNumber = setting('social_whatsapp', '+212661987654');
    $waLink = $waNumber ? 'https://wa.me/' . preg_replace('/[^0-9]/', '', $waNumber) : '';
    $waText = app()->getLocale() === 'ar'
        ? urlencode('مرحباً، أنا مهتم بمعداتكم الصوتية البصرية.')
        : urlencode('Bonjour, je suis intéressé par vos caméras et matériel audiovisuel.');
@endphp

{{-- Mobile category shortcuts --}}
<nav class="ffh-pills" aria-label="{{ __('Categories') }}">
    @foreach($mainCategories as $navCat)
        <a href="{{ route('shop.index', ['category' => $navCat->slug]) }}">{{ $navCat->short_name }}</a>
    @endforeach
</nav>

<div class="ffh-wrap ffh-home">

    {{-- HERO: one slider, one slide per main category (uploaded promo banners come first) --}}
    @php $slideCount = $heroBanners->count() + count($categorySlides); @endphp
    @if($slideCount)
    <section class="ffh-hero ffh-hero--categories" id="ffhHero" aria-roledescription="{{ __('carousel') }}" aria-label="{{ __('Categories') }}">
        <div class="ffh-hero-stage">
            <div class="ffh-slides">
                @foreach($heroBanners as $i => $banner)
                <div class="ffh-slide ffh-slide--banner {{ $i === 0 ? 'is-active' : '' }}" role="group" aria-roledescription="{{ __('slide') }}" aria-label="{{ ($i + 1) . ' / ' . $slideCount }}">
                    <a @if($banner->href) href="{{ $banner->href }}" @endif>
                        <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" @if($i > 0) loading="lazy" @else fetchpriority="high" @endif>
                    </a>
                </div>
                @endforeach
                @foreach($categorySlides as $i => $slide)
                @php
                    $n = $heroBanners->count() + $i;
                    $category = $slide['category'];
                    $link = route('shop.index', ['category' => $category->slug]);
                @endphp
                <div class="ffh-slide {{ $n === 0 ? 'is-active' : '' }}" role="group" aria-roledescription="{{ __('slide') }}" aria-label="{{ ($n + 1) . ' / ' . $slideCount }}">
                    <div class="ffh-slide-copy">
                        <{{ $n === 0 ? 'h1' : 'h2' }} class="ffh-slide-title">{{ $category->short_name }}</{{ $n === 0 ? 'h1' : 'h2' }}>
                        <p class="ffh-slide-text">{{ __($slide['text']) }}</p>
                        <div class="ffh-slide-actions">
                            <a href="{{ $link }}" class="ffh-btn ffh-btn-red">{{ __('Shop now') }}</a>
                        </div>
                    </div>
                    <a class="ffh-slide-media" href="{{ $link }}" tabindex="-1" aria-hidden="true">
                        <img src="{{ asset($slide['image']) }}" alt="" @if($n > 0) loading="lazy" @else fetchpriority="high" @endif onerror="this.onerror=null; this.src='{{ $fallbackImg }}';">
                    </a>
                </div>
                @endforeach
            </div>

            @if($slideCount > 1)
            <div class="ffh-hero-arrows">
                <button type="button" data-hero-step="-1" aria-label="{{ __('Previous') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 5l-7 7 7 7"></path></svg></button>
                <button type="button" data-hero-step="1" aria-label="{{ __('Next') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 5l7 7-7 7"></path></svg></button>
            </div>
            <div class="ffh-hero-dots">
                @for($i = 0; $i < $slideCount; $i++)
                <button type="button" data-hero-go="{{ $i }}" aria-label="{{ __('Slide :number', ['number' => $i + 1]) }}" @if($i === 0) aria-current="true" @endif><span><span class="ffh-progress"></span></span></button>
                @endfor
            </div>
            @endif
        </div>
    </section>
    @endif

    {{-- COMMITMENTS --}}
    <section class="ffh-facts" aria-label="{{ __('Our Commitments') }}">
        <span><strong>{{ __('Delivery in 24 to 48 h') }}</strong> {{ __('across Morocco') }}</span>
        <span><strong>{{ __('2-Year Warranty') }}</strong> {{ __('on new equipment') }}</span>
        <span><strong>{{ __('Invoices with ICE') }}</strong> {{ __('for companies') }}</span>
        <span><strong>{{ __('Showroom') }}</strong> {{ __('Monday to Saturday') }}</span>
    </section>

    {{-- CATEGORIES --}}
    @if($homeCategories->isNotEmpty())
    <section class="ffh-section" id="categories">
        <div class="ffh-cats-head">
            <h2 class="ffh-h2">{{ __('Shop by category') }}</h2>
            <div class="ffh-cats-nav">
                <button type="button" data-cats-step="-1" aria-label="{{ __('Previous') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 5l-7 7 7 7"></path></svg></button>
                <button type="button" data-cats-step="1" aria-label="{{ __('Next') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 5l7 7-7 7"></path></svg></button>
            </div>
        </div>
        <div class="ffh-cats ffh-cats-slider" id="ffhCats">
            @foreach($homeCategories as $category)
            <a href="{{ route('shop.index', ['category' => $category->slug]) }}" class="ffh-cat {{ $category->icon_image ? 'ffh-cat--icon' : '' }}">
                <img src="{{ $category->icon_image ?? $category->tile_image }}" alt="" loading="lazy" onerror="this.onerror=null; this.src='{{ $fallbackImg }}';">
                <span class="ffh-cat-text">
                    <span class="ffh-cat-name">{{ $category->short_name }}</span>
                    <span class="ffh-cat-count">{{ trans_choice('{1} :count product|[0,*] :count products', $category->products_count) }}</span>
                </span>
                <span class="ffh-cat-arrow"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span>
            </a>
            @endforeach
        </div>
    </section>
    @endif

    {{-- NEW ARRIVALS --}}
    @if(count($newArrivals))
    <section class="ffh-section" id="ffhArrivals">
        <div class="ffh-arrivals-head">
            <h2 class="ffh-h2">{{ __('New arrivals') }}</h2>
            <div class="ffh-tabs" role="tablist" aria-label="{{ __('New arrivals') }}">
                @foreach($newArrivals as $i => $tab)
                <button type="button" role="tab" id="arrivals-tab-{{ $i }}" aria-controls="arrivals-{{ $i }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" @if($i > 0) tabindex="-1" @endif>{{ $tab['category']->short_name }}</button>
                @endforeach
            </div>
            @foreach($newArrivals as $i => $tab)
            <a class="ffh-arrivals-all" data-arrivals-link="{{ $i }}" href="{{ route('shop.index', ['category' => $tab['category']->slug]) }}" @if($i > 0) hidden @endif>{{ __('See all: :name (:count)', ['name' => $tab['category']->short_name, 'count' => $tab['category']->products_count]) }}</a>
            @endforeach
        </div>

        @foreach($newArrivals as $i => $tab)
        <div class="ffh-products" role="tabpanel" id="arrivals-{{ $i }}" aria-labelledby="arrivals-tab-{{ $i }}" @if($i > 0) hidden @endif>
            @foreach($tab['products'] as $product)
                @include('frontend.partials.product-card')
            @endforeach
        </div>
        @endforeach
    </section>
    @endif

    {{-- PODCAST --}}
    @isset($features['podcast'])
        @include('frontend.partials.home-feature', ['feature' => $features['podcast']])
    @endisset

    {{-- COMPLETE YOUR KIT --}}
    @if(count($kitCategories))
    <section class="ffh-section">
        <h2 class="ffh-h2">{{ __('Complete your kit') }}</h2>
        <div class="ffh-kit">
            @foreach($kitCategories as $item)
            <a href="{{ route('shop.index', ['category' => $item['category']->slug]) }}">
                @if($item['category']->icon_image)
                    <img src="{{ $item['category']->icon_image }}" alt="" width="48" height="48" loading="lazy">
                @else
                    <i class="fas {{ $item['icon'] }}" aria-hidden="true"></i>
                @endif
                <span>
                    <strong>{{ $item['category']->short_name }}</strong>
                    <span>{{ __('From') }} <bdi>{{ currency($item['category']->lowest_price) }}</bdi></span>
                </span>
            </a>
            @endforeach
        </div>
    </section>
    @endif

    {{-- LIGHTING --}}
    @isset($features['lighting'])
        @include('frontend.partials.home-feature', ['feature' => $features['lighting']])
    @endisset

    {{-- BRANDS --}}
    <section class="ffh-section">
        <h2 class="ffh-h2">{{ __('Shop by brand') }}</h2>
        <div class="ffh-brand-tiles">
            @foreach([
                ['Sony', 'images/brands/sony.jpg', 'Full-frame and cinema cameras'],
                ['Canon', 'images/brands/canon.jpg', 'EOS cameras and RF lenses'],
                ['DJI', 'images/slides/dji-rs.jpg', 'Stabilizers and Osmo cameras'],
                ['Godox', 'images/brands/godox.jpg', 'Flashes and LED lights'],
                ['Insta360', 'images/brands/insta360.jpg', '360° and action cameras'],
            ] as [$brand, $image, $text])
            <a href="{{ route('shop.index', ['q' => $brand]) }}" class="ffh-cat">
                <img src="{{ asset($image) }}" alt="" loading="lazy">
                <span class="ffh-cat-text">
                    <span class="ffh-cat-name">{{ $brand }}</span>
                    <span class="ffh-cat-count">{{ __($text) }}</span>
                </span>
                <span class="ffh-cat-arrow"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span>
            </a>
            @endforeach
        </div>
        <p class="ffh-brands">
            <span>{{ __('Also in the shop') }}</span>
            @foreach(['SmallRig' => 'SmallRig', 'RØDE' => 'Rode', 'Nikon' => 'Nikon', 'Hollyland' => 'Hollyland', 'Blackmagic' => 'Blackmagic'] as $brand => $query)
            <a href="{{ route('shop.index', ['q' => $query]) }}">{{ $brand }}</a>
            @endforeach
        </p>
    </section>

    {{-- SHOWROOM --}}
    <section class="ffh-showroom">
        <img src="{{ asset('images/camera/about_showroom.jpg') }}" alt="{{ __('Cameras on display') }}" loading="lazy">
        <div>
            <h2>{{ __('Visit the showroom before you buy') }}</h2>
            <p>{{ __('Bring your camera body: we mount the lens, balance the gimbal and test the microphone. Balancing and firmware updates are free.') }}</p>
            <dl>
                @if($address)
                <div><dt>{{ __('Address') }}</dt><dd>{{ $address }}</dd></div>
                @else
                <div><dt>{{ __('City') }}</dt><dd>{{ __('Casablanca') }}</dd></div>
                @endif
                <div><dt>{{ __('Opening hours') }}</dt><dd>{{ __('Monday to Saturday, 9am to 7pm') }}</dd></div>
                <div><dt>{{ __('Phone') }}</dt><dd><a href="{{ $storePhoneHref }}"><bdi dir="ltr">{{ phone_display($storePhone) }}</bdi></a></dd></div>
            </dl>
            <div class="ffh-showroom-actions">
                <a href="{{ $mapsUrl }}" class="ffh-btn ffh-btn-red" target="_blank" rel="noopener">{{ __('Directions') }}</a>
            </div>
        </div>
    </section>

    {{-- BUSINESS --}}
    <section class="ffh-business">
        <div>
            <h2>{{ __('Production company, agency or institution?') }}</h2>
            <p>{{ __('Send us your equipment list: we reply with a quote within 2 business hours, and invoice with your ICE.') }}</p>
        </div>
        <div class="ffh-business-actions">
            <a href="{{ route('contact') }}" class="ffh-btn ffh-btn-white">{{ __('Request a quote') }}</a>
            @if($waLink)
            <a href="{{ $waLink }}?text={{ $waText }}" class="ffh-btn ffh-btn-ghost" target="_blank" rel="noopener">WhatsApp</a>
            @endif
        </div>
    </section>

    {{-- FAQ --}}
    <section class="ffh-faq">
        <div>
            <h2>{{ __('Frequently Asked Questions') }}</h2>
            <p>{{ __('Another question?') }} <a href="{{ route('contact') }}" class="ffh-link">{{ __('Contact Us') }}</a></p>
        </div>
        <div>
            @foreach([
                'What are the delivery times and terms across Morocco?' => 'We ship in 24h on the Casablanca-Rabat-Marrakech axis...',
                'How does the 2-year manufacturer warranty work?' => 'As an authorized reseller, our products benefit from the official manufacturer warranty...',
                'Can we test cameras and lenses at the showroom?' => 'Yes, our Casablanca showroom has a dedicated testing area...',
                'Do you issue official ICE invoices for companies?' => 'Absolutely. All our sales include a legal invoice with ICE, IF, RC...',
            ] as $question => $answer)
            <details @if($loop->first) open @endif>
                <summary>{{ __($question) }}</summary>
                <p>{{ __($answer) }}</p>
            </details>
            @endforeach
        </div>
    </section>
</div>

{{-- WHATSAPP --}}
@if($waLink)
<a href="{{ $waLink }}?text={{ $waText }}"
   class="whatsapp-float"
   target="_blank"
   rel="noopener noreferrer"
   title="{{ __('Contact Us') }}">
    <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
    </svg>
</a>
@endif

@endsection

@push('scripts')
<script>
// Category slider: the arrows move one screen of cards.
(function () {
    const track = document.getElementById('ffhCats');
    if (!track) return;
    const buttons = document.querySelectorAll('[data-cats-step]');
    const forward = getComputedStyle(track).direction === 'rtl' ? -1 : 1;

    buttons.forEach(btn => btn.addEventListener('click', () => {
        track.scrollBy({ left: forward * Number(btn.dataset.catsStep) * track.clientWidth, behavior: 'smooth' });
    }));

    function update() {
        const position = Math.abs(track.scrollLeft);
        buttons[0].disabled = position < 2;
        buttons[1].disabled = position > track.scrollWidth - track.clientWidth - 2;
    }
    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
})();
</script>
<script>
// Featured products: the progress bar of the active product drives the slider,
// so pausing the bar (hover, focus, hidden tab) pauses the slider too.
(function () {
    const hero = document.getElementById('ffhHero');
    if (!hero) return;

    const slides = hero.querySelectorAll('.ffh-slide');
    let current = 0;
    if (slides.length < 2) return;

    function go(index) {
        current = (index + slides.length) % slides.length;
        slides.forEach((slide, i) => slide.classList.toggle('is-active', i === current));
        hero.querySelectorAll('[data-hero-go]').forEach(btn => {
            if (Number(btn.dataset.heroGo) === current) btn.setAttribute('aria-current', 'true');
            else btn.removeAttribute('aria-current');
        });
    }

    hero.addEventListener('click', e => {
        const tab = e.target.closest('[data-hero-go]');
        const arrow = e.target.closest('[data-hero-step]');
        if (tab) go(Number(tab.dataset.heroGo));
        else if (arrow) go(current + Number(arrow.dataset.heroStep));
    });
    hero.addEventListener('animationend', e => {
        if (e.animationName === 'ffh-progress') go(current + 1);
    });
    document.addEventListener('visibilitychange', () => hero.classList.toggle('is-paused', document.hidden));
})();

// New arrivals tabs
(function () {
    const root = document.getElementById('ffhArrivals');
    if (!root) return;

    const tabs = [...root.querySelectorAll('[role="tab"]')];
    function select(index, focus) {
        tabs.forEach((tab, i) => {
            const on = i === index;
            tab.setAttribute('aria-selected', on);
            tab.tabIndex = on ? 0 : -1;
            document.getElementById(tab.getAttribute('aria-controls')).hidden = !on;
            root.querySelector(`[data-arrivals-link="${i}"]`).hidden = !on;
        });
        if (focus) tabs[index].focus();
    }
    tabs.forEach((tab, i) => {
        tab.addEventListener('click', () => select(i));
        tab.addEventListener('keydown', e => {
            if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
            e.preventDefault();
            const forward = (e.key === 'ArrowRight') !== (document.dir === 'rtl');
            select((i + (forward ? 1 : -1) + tabs.length) % tabs.length, true);
        });
    });
})();
</script>
@endpush
