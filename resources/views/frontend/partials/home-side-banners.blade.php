{{-- Three small banners beside the slider: the uploaded one for each place, else a built-in one. --}}
@php
    $defaults = [
        $bestDiscount
            ? ['href' => route('shop.index', ['sale' => 1]), 'title' => __('Promotions'), 'text' => __('Up to :percent off', ['percent' => $bestDiscount . '%']), 'class' => 'is-red', 'image' => null]
            : ['href' => route('shop.index', ['category' => 'lumieres-materiel-de-studio']), 'title' => __('Light your set'), 'text' => __('Flashes, LED lights and softboxes'), 'class' => 'is-red', 'image' => 'images/camera/cat_lighting.jpg'],
        ['href' => route('shop.index', ['sort' => 'newest']), 'title' => __('New arrivals'), 'text' => __('The latest gear in the shop'), 'class' => '', 'image' => 'images/camera/cat_gimbals.jpg'],
        ['href' => route('contact'), 'title' => __('Request a quote'), 'text' => __('For companies, invoiced with your ICE'), 'class' => '', 'image' => 'images/camera/about_showroom.jpg'],
    ];
@endphp
<div class="ffh-side">
    @foreach(['side_top', 'side_bottom', 'wide_middle'] as $i => $place)
        @if($banner = $sideBanners->get($place))
            <a class="ffh-side-item" @if($banner->href) href="{{ $banner->href }}" @endif>
                <img class="ffh-side-full" src="{{ $banner->image_url }}" alt="{{ $banner->title }}">
            </a>
        @else
            @php $tile = $defaults[$i]; @endphp
            <a class="ffh-side-item {{ $tile['class'] }}" href="{{ $tile['href'] }}">
                @if($tile['image'])
                    <img class="ffh-side-photo" src="{{ \App\Support\CardImage::fit($tile['image'], 800) ?? asset($tile['image']) }}" alt="">
                @endif
                <span class="ffh-side-text">
                    <strong>{{ $tile['title'] }}</strong>
                    <span>{{ $tile['text'] }}</span>
                </span>
            </a>
        @endif
    @endforeach
</div>
