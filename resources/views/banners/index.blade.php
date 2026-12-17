@extends('layouts.app')

@section('title', 'Promo banners')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/management.css') }}">
@endpush

@section('content')
<div class="container-fluid py-4">
    <h1 class="h3 mb-1">Promo banners</h1>
    <p class="text-muted mb-4">The pictures at the top of the home page: the big slider and the three small banners beside it. <a href="{{ route('home') }}" target="_blank">See the home page</a></p>

    @if($errors->any())
        <div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <h2 class="h5 mb-3">Add a banner</h2>
            <form action="{{ route('banners.store') }}" method="POST" enctype="multipart/form-data" class="row g-3">
                @csrf
                <div class="col-md-6">
                    <label class="form-label" for="position">Place</label>
                    <select class="form-select" id="position" name="position">
                        @foreach($positions as $key => [$label, $size])
                            <option value="{{ $key }}" @selected(old('position') === $key)>{{ $label }}, best size {{ $size }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="image">Picture (JPG, PNG or WebP, 4 MB at most)</label>
                    <input class="form-control" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="title">Name (read aloud to blind visitors)</label>
                    <input class="form-control" id="title" name="title" value="{{ old('title') }}" placeholder="Year-end sale on Insta360">
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="link">Opens</label>
                    <input class="form-control" id="link" name="link" value="{{ old('link', '/shop?sale=1') }}" placeholder="/shop?sale=1">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="sort_order">Order</label>
                    <input class="form-control" type="number" id="sort_order" name="sort_order" min="0" max="999" value="{{ old('sort_order', 0) }}">
                </div>
                <div class="col-12"><button class="btn btn-primary" type="submit">Add banner</button></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            @forelse($banners as $banner)
                <div class="d-flex flex-wrap align-items-center gap-3 py-3 {{ $loop->last ? '' : 'border-bottom' }}">
                    <img src="{{ $banner->image_url }}" alt="" style="width: 160px; height: 90px; object-fit: cover; border-radius: 8px;">
                    <div class="flex-grow-1">
                        <div class="fw-semibold">{{ $banner->title ?: 'No name' }}</div>
                        <div class="text-muted small">{{ $positions[$banner->position][0] ?? $banner->position }}, order {{ $banner->sort_order }}@if($banner->link), opens {{ $banner->link }}@endif</div>
                    </div>
                    <span class="badge {{ $banner->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $banner->status === 'active' ? 'Shown' : 'Hidden' }}</span>
                    <form action="{{ route('banners.toggle', $banner) }}" method="POST">
                        @csrf @method('PATCH')
                        <button class="btn btn-sm btn-outline-secondary">{{ $banner->status === 'active' ? 'Hide' : 'Show' }}</button>
                    </form>
                    <form action="{{ route('banners.destroy', $banner) }}" method="POST" onsubmit="return confirm('Delete this banner?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </div>
            @empty
                <p class="text-muted mb-0">No banners yet. Until you add one, the home page shows your promo products and featured cameras.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
