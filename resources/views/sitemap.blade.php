<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xhtml="http://www.w3.org/1999/xhtml"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">

@php
    $appendLang = function (string $u, string $lang): string {
        return $u . (str_contains($u, '?') ? '&' : '?') . 'lang=' . $lang;
    };
@endphp

  {{-- Home Page --}}
  <url>
    <loc>{{ url('/') }}</loc>
    <xhtml:link rel="alternate" hreflang="fr" href="{{ $appendLang(url('/'), 'fr') }}"/>
    <xhtml:link rel="alternate" hreflang="fr-MA" href="{{ $appendLang(url('/'), 'fr') }}"/>
    <xhtml:link rel="alternate" hreflang="ar" href="{{ $appendLang(url('/'), 'ar') }}"/>
    <xhtml:link rel="alternate" hreflang="ar-MA" href="{{ $appendLang(url('/'), 'ar') }}"/>
    <xhtml:link rel="alternate" hreflang="en" href="{{ $appendLang(url('/'), 'en') }}"/>
    <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/') }}"/>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>
    <lastmod>{{ now()->toAtomString() }}</lastmod>
  </url>

  {{-- Shop Catalog --}}
  <url>
    <loc>{{ route('shop.index') }}</loc>
    <xhtml:link rel="alternate" hreflang="fr" href="{{ $appendLang(route('shop.index'), 'fr') }}"/>
    <xhtml:link rel="alternate" hreflang="fr-MA" href="{{ $appendLang(route('shop.index'), 'fr') }}"/>
    <xhtml:link rel="alternate" hreflang="ar" href="{{ $appendLang(route('shop.index'), 'ar') }}"/>
    <xhtml:link rel="alternate" hreflang="ar-MA" href="{{ $appendLang(route('shop.index'), 'ar') }}"/>
    <xhtml:link rel="alternate" hreflang="en" href="{{ $appendLang(route('shop.index'), 'en') }}"/>
    <xhtml:link rel="alternate" hreflang="x-default" href="{{ route('shop.index') }}"/>
    <changefreq>daily</changefreq>
    <priority>0.9</priority>
    <lastmod>{{ now()->toAtomString() }}</lastmod>
  </url>

  {{-- About Page --}}
  @if(Route::has('about'))
  <url>
    <loc>{{ route('about') }}</loc>
    <xhtml:link rel="alternate" hreflang="fr" href="{{ $appendLang(route('about'), 'fr') }}"/>
    <xhtml:link rel="alternate" hreflang="fr-MA" href="{{ $appendLang(route('about'), 'fr') }}"/>
    <xhtml:link rel="alternate" hreflang="ar" href="{{ $appendLang(route('about'), 'ar') }}"/>
    <xhtml:link rel="alternate" hreflang="ar-MA" href="{{ $appendLang(route('about'), 'ar') }}"/>
    <xhtml:link rel="alternate" hreflang="en" href="{{ $appendLang(route('about'), 'en') }}"/>
    <xhtml:link rel="alternate" hreflang="x-default" href="{{ route('about') }}"/>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
    <lastmod>{{ now()->toAtomString() }}</lastmod>
  </url>
  @endif

  {{-- Contact Page --}}
  @if(Route::has('contact'))
  <url>
    <loc>{{ route('contact') }}</loc>
    <xhtml:link rel="alternate" hreflang="fr" href="{{ $appendLang(route('contact'), 'fr') }}"/>
    <xhtml:link rel="alternate" hreflang="fr-MA" href="{{ $appendLang(route('contact'), 'fr') }}"/>
    <xhtml:link rel="alternate" hreflang="ar" href="{{ $appendLang(route('contact'), 'ar') }}"/>
    <xhtml:link rel="alternate" hreflang="ar-MA" href="{{ $appendLang(route('contact'), 'ar') }}"/>
    <xhtml:link rel="alternate" hreflang="en" href="{{ $appendLang(route('contact'), 'en') }}"/>
    <xhtml:link rel="alternate" hreflang="x-default" href="{{ route('contact') }}"/>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
    <lastmod>{{ now()->toAtomString() }}</lastmod>
  </url>
  @endif

  {{-- Category Pages --}}
  @foreach($categories as $category)
  @if($category->slug)
  @php $catUrl = route('shop.index', ['category' => $category->slug]); @endphp
  <url>
    <loc>{{ $catUrl }}</loc>
    <xhtml:link rel="alternate" hreflang="fr" href="{{ $appendLang($catUrl, 'fr') }}"/>
    <xhtml:link rel="alternate" hreflang="fr-MA" href="{{ $appendLang($catUrl, 'fr') }}"/>
    <xhtml:link rel="alternate" hreflang="ar" href="{{ $appendLang($catUrl, 'ar') }}"/>
    <xhtml:link rel="alternate" hreflang="ar-MA" href="{{ $appendLang($catUrl, 'ar') }}"/>
    <xhtml:link rel="alternate" hreflang="en" href="{{ $appendLang($catUrl, 'en') }}"/>
    <xhtml:link rel="alternate" hreflang="x-default" href="{{ $catUrl }}"/>
    <changefreq>daily</changefreq>
    <priority>0.85</priority>
    <lastmod>{{ $category->updated_at ? $category->updated_at->toAtomString() : now()->toAtomString() }}</lastmod>
  </url>
  @endif
  @endforeach

  {{-- Brand Catalog Pages --}}
  @if(isset($brands))
  @foreach($brands as $brand)
  @if($brand->slug)
  @php $brandUrl = route('shop.index', ['brand' => $brand->slug]); @endphp
  <url>
    <loc>{{ $brandUrl }}</loc>
    <xhtml:link rel="alternate" hreflang="fr" href="{{ $appendLang($brandUrl, 'fr') }}"/>
    <xhtml:link rel="alternate" hreflang="fr-MA" href="{{ $appendLang($brandUrl, 'fr') }}"/>
    <xhtml:link rel="alternate" hreflang="ar" href="{{ $appendLang($brandUrl, 'ar') }}"/>
    <xhtml:link rel="alternate" hreflang="ar-MA" href="{{ $appendLang($brandUrl, 'ar') }}"/>
    <xhtml:link rel="alternate" hreflang="en" href="{{ $appendLang($brandUrl, 'en') }}"/>
    <xhtml:link rel="alternate" hreflang="x-default" href="{{ $brandUrl }}"/>
    <changefreq>weekly</changefreq>
    <priority>0.80</priority>
    <lastmod>{{ $brand->updated_at ? $brand->updated_at->toAtomString() : now()->toAtomString() }}</lastmod>
  </url>
  @endif
  @endforeach
  @endif

  {{-- Product Pages with Multilingual Links and Google Images --}}
  @foreach($products as $product)
  @php $prodUrl = route('shop.show', $product->slug ?: $product->id); @endphp
  <url>
    <loc>{{ $prodUrl }}</loc>
    <xhtml:link rel="alternate" hreflang="fr" href="{{ $appendLang($prodUrl, 'fr') }}"/>
    <xhtml:link rel="alternate" hreflang="fr-MA" href="{{ $appendLang($prodUrl, 'fr') }}"/>
    <xhtml:link rel="alternate" hreflang="ar" href="{{ $appendLang($prodUrl, 'ar') }}"/>
    <xhtml:link rel="alternate" hreflang="ar-MA" href="{{ $appendLang($prodUrl, 'ar') }}"/>
    <xhtml:link rel="alternate" hreflang="en" href="{{ $appendLang($prodUrl, 'en') }}"/>
    <xhtml:link rel="alternate" hreflang="x-default" href="{{ $prodUrl }}"/>
    <changefreq>daily</changefreq>
    <priority>0.9</priority>
    <lastmod>{{ $product->updated_at ? $product->updated_at->toAtomString() : now()->toAtomString() }}</lastmod>
    
    {{-- Primary Product Image --}}
    @if($product->thumbnail)
    <image:image>
      <image:loc>{{ str_starts_with($product->thumbnail, 'http') ? $product->thumbnail : url($product->thumbnail) }}</image:loc>
      <image:title>{{ htmlspecialchars($product->name, ENT_XML1, 'UTF-8') }}</image:title>
      <image:caption>{{ htmlspecialchars($product->name . ' — ' . setting('app_name', 'Solina Gallery'), ENT_XML1, 'UTF-8') }}</image:caption>
    </image:image>
    @endif

    {{-- Additional Gallery Images --}}
    @if($product->relationLoaded('images') && $product->images)
    @foreach($product->images->take(4) as $galImg)
    @if(!empty($galImg->image_path))
    @php
      $galUrl = str_starts_with($galImg->image_path, 'http') 
        ? $galImg->image_path 
        : asset('storage/' . $galImg->image_path);
    @endphp
    <image:image>
      <image:loc>{{ $galUrl }}</image:loc>
      <image:title>{{ htmlspecialchars($product->name . ' - Vue détaillée', ENT_XML1, 'UTF-8') }}</image:title>
      <image:caption>{{ htmlspecialchars($product->name . ' — Décoration & art de la table au Maroc', ENT_XML1, 'UTF-8') }}</image:caption>
    </image:image>
    @endif
    @endforeach
    @endif
  </url>
  @endforeach

  {{-- Dynamic CMS Pages --}}
  @if(isset($pages))
  @foreach($pages as $page)
  @if($page->slug)
  @php $pageUrl = url('/page/' . $page->slug); @endphp
  <url>
    <loc>{{ $pageUrl }}</loc>
    <xhtml:link rel="alternate" hreflang="fr" href="{{ $appendLang($pageUrl, 'fr') }}"/>
    <xhtml:link rel="alternate" hreflang="fr-MA" href="{{ $appendLang($pageUrl, 'fr') }}"/>
    <xhtml:link rel="alternate" hreflang="ar" href="{{ $appendLang($pageUrl, 'ar') }}"/>
    <xhtml:link rel="alternate" hreflang="ar-MA" href="{{ $appendLang($pageUrl, 'ar') }}"/>
    <xhtml:link rel="alternate" hreflang="en" href="{{ $appendLang($pageUrl, 'en') }}"/>
    <xhtml:link rel="alternate" hreflang="x-default" href="{{ $pageUrl }}"/>
    <changefreq>monthly</changefreq>
    <priority>0.6</priority>
    <lastmod>{{ $page->updated_at ? $page->updated_at->toAtomString() : now()->toAtomString() }}</lastmod>
  </url>
  @endif
  @endforeach
  @endif

</urlset>
