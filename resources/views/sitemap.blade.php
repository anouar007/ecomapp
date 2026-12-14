<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<!-- Developed by Elegant Boost (https://elegantboost.com/) -->
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xhtml="http://www.w3.org/1999/xhtml"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">

  {{-- Home Page --}}
  <url>
    <loc>{{ url('/') }}</loc>
    <xhtml:link rel="alternate" hreflang="fr" href="{{ url('/') }}"/>
    <xhtml:link rel="alternate" hreflang="en" href="{{ url('/') }}"/>
    <xhtml:link rel="alternate" hreflang="ar" href="{{ url('/') }}"/>
    <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/') }}"/>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>
    <lastmod>{{ now()->toAtomString() }}</lastmod>
  </url>

  {{-- Shop Index --}}
  <url>
    <loc>{{ route('shop.index') }}</loc>
    <xhtml:link rel="alternate" hreflang="fr" href="{{ route('shop.index') }}"/>
    <xhtml:link rel="alternate" hreflang="en" href="{{ route('shop.index') }}"/>
    <xhtml:link rel="alternate" hreflang="ar" href="{{ route('shop.index') }}"/>
    <xhtml:link rel="alternate" hreflang="x-default" href="{{ route('shop.index') }}"/>
    <changefreq>daily</changefreq>
    <priority>0.9</priority>
    <lastmod>{{ now()->toAtomString() }}</lastmod>
  </url>

  {{-- Category Pages --}}
  @foreach($categories as $category)
  @if($category->slug)
  <url>
    <loc>{{ route('shop.index', ['category' => $category->slug]) }}</loc>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
    <lastmod>{{ $category->updated_at->toAtomString() }}</lastmod>
  </url>
  @endif
  @endforeach

  {{-- Product Pages --}}
  @foreach($products as $product)
  <url>
    <loc>{{ route('shop.show', $product->id) }}</loc>
    <changefreq>weekly</changefreq>
    <priority>0.7</priority>
    <lastmod>{{ $product->updated_at->toAtomString() }}</lastmod>
  </url>
  @endforeach

</urlset>
