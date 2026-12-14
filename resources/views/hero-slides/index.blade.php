@extends('layouts.app')

@section('title', 'Hero Slider')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Hero Slider Manager</h2>
            <p class="text-muted mb-0">Manage the slides displayed in the home page hero section.</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSlideModal">
            <i class="fas fa-plus me-2"></i>Add Slide
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            @if($slides->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-images fa-3x mb-3 opacity-25"></i>
                    <p class="mb-2">No custom hero slides yet.</p>
                    <small>While empty, the home page falls back to featured products or default slides.</small>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Image</th>
                                <th>Title &amp; Badge</th>
                                <th>Button</th>
                                <th>Order</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($slides as $slide)
                            <tr>
                                <td class="ps-4" style="width: 130px;">
                                    @if($slide->image_url)
                                        <img src="{{ $slide->image_url }}" alt="{{ $slide->title }}" class="rounded" style="width: 110px; height: 64px; object-fit: cover;">
                                    @else
                                        <div class="bg-light rounded d-flex align-items-center justify-content-center text-muted" style="width: 110px; height: 64px;">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if($slide->subtitle)
                                        <span class="badge bg-info bg-opacity-10 text-info mb-1">{{ $slide->subtitle }}</span>
                                    @endif
                                    <div class="fw-bold">{{ $slide->title }}</div>
                                    @if($slide->description)
                                        <small class="text-muted d-block">{{ Str::limit($slide->description, 80) }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if($slide->button_text || $slide->link)
                                        <span class="small fw-semibold">{{ $slide->button_text ?: 'Shop Now' }}</span>
                                        @if($slide->link)
                                            <small class="d-block text-muted text-truncate" style="max-width: 180px;">{{ $slide->link }}</small>
                                        @endif
                                    @else
                                        <span class="text-muted small">Default Shop Link</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-secondary">{{ $slide->sort_order }}</span></td>
                                <td>
                                    <span class="badge {{ $slide->status === 'active' ? 'bg-success' : 'bg-secondary' }}">
                                        {{ ucfirst($slide->status) }}
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-sm btn-outline-primary me-1"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editSlideModal{{ $slide->id }}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form action="{{ route('hero-slides.destroy', $slide->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this slide?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>

                            <!-- Edit Slide Modal -->
                            <div class="modal fade" id="editSlideModal{{ $slide->id }}" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <form action="{{ route('hero-slides.update', $slide->id) }}" method="POST" enctype="multipart/form-data" class="modal-content">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold">Edit Hero Slide</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-md-8">
                                                    <label class="form-label">Title *</label>
                                                    <input type="text" name="title" class="form-control" value="{{ $slide->title }}" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Badge / Subtitle</label>
                                                    <input type="text" name="subtitle" class="form-control" value="{{ $slide->subtitle }}" placeholder="e.g., New Collection">
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label">Description</label>
                                                    <textarea name="description" class="form-control" rows="2">{{ $slide->description }}</textarea>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Button Text</label>
                                                    <input type="text" name="button_text" class="form-control" value="{{ $slide->button_text }}" placeholder="Shop Now">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Button Link (URL)</label>
                                                    <input type="text" name="link" class="form-control" value="{{ $slide->link }}" placeholder="/shop">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Upload New Image</label>
                                                    <input type="file" name="image" class="form-control" accept="image/*">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Or Image URL</label>
                                                    <input type="url" name="image_url" class="form-control" placeholder="https://...">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Sort Order</label>
                                                    <input type="number" name="sort_order" class="form-control" value="{{ $slide->sort_order }}" min="0">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Status</label>
                                                    <select name="status" class="form-select">
                                                        <option value="active" {{ $slide->status === 'active' ? 'selected' : '' }}>Active</option>
                                                        <option value="inactive" {{ $slide->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Add Slide Modal -->
<div class="modal fade" id="addSlideModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('hero-slides.store') }}" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Add Hero Slide</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Title *</label>
                        <input type="text" name="title" class="form-control" required placeholder="e.g., Professional Printing Equipment">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Badge / Subtitle</label>
                        <input type="text" name="subtitle" class="form-control" placeholder="e.g., New Collection">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Short description shown under the title"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Button Text</label>
                        <input type="text" name="button_text" class="form-control" placeholder="Shop Now">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Button Link (URL)</label>
                        <input type="text" name="link" class="form-control" placeholder="/shop">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Upload Image</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Or Image URL</label>
                        <input type="url" name="image_url" class="form-control" placeholder="https://...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" selected>Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Slide</button>
            </div>
        </form>
    </div>
</div>
@endsection
