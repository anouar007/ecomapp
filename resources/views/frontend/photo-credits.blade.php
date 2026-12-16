@extends('layouts.frontend')

@section('meta_title', __('Photo credits') . ' — ' . setting('app_name', 'Full Frame House'))

@section('content')
<div class="container py-5">
    <h1 class="h3 fw-bold mb-2">{{ __('Photo credits') }}</h1>
    <p class="text-muted mb-4">{{ __('Photographs from Wikimedia Commons, cropped and resized for this website.') }}</p>
    <ul class="list-group">
        @foreach(config('photo_credits') as $photo)
        <li class="list-group-item">
            <a href="{{ $photo['source'] }}" target="_blank" rel="noopener"><bdi>{{ $photo['title'] }}</bdi></a><br>
            <small class="text-muted">
                <bdi>{{ $photo['author'] }}</bdi> ·
                @if($photo['licence_url'])
                    <a href="{{ $photo['licence_url'] }}" target="_blank" rel="noopener license"><bdi>{{ $photo['licence'] }}</bdi></a>
                @else
                    <bdi>{{ $photo['licence'] }}</bdi>
                @endif
            </small>
        </li>
        @endforeach
    </ul>
</div>
@endsection
