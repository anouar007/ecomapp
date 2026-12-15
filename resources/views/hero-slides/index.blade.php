@extends('layouts.app')

@section('title', 'Hero Slider')

@push('styles')
<style>
    .slide-preview-card {
        position: relative;
        border-radius: 14px;
        overflow: hidden;
        min-height: 200px;
        background: linear-gradient(135deg, #001529 0%, #002442 55%, #0a3358 100%);
        color: #fff;
        display: flex;
        align-items: center;
        padding: 24px;
        border: 1px solid rgba(0, 212, 200, 0.28);
    }
    .slide-preview-bg {
        position: absolute;
        inset: 0;
        background-size: cover;
        background-position: center;
        opacity: 0.35;
        transition: opacity .25s;
    }
    .slide-preview-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(105deg, rgba(0, 21, 41, .92) 0%, rgba(0, 36, 66, .75) 55%, rgba(0, 168, 160, .25) 100%);
    }
    .slide-preview-body {
        position: relative;
        z-index: 2;
        max-width: 75%;
    }
    .slide-preview-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 50px;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        background: rgba(0, 222, 204, 0.16);
        border: 1px solid rgba(0, 222, 204, 0.45);
        color: #00decc;
        margin-bottom: 10px;
    }
    .slide-preview-title {
        font-size: 1.35rem;
        font-weight: 800;
        line-height: 1.2;
        margin-bottom: 8px;
        color: #fff;
    }
    .slide-preview-desc {
        font-size: 0.85rem;
        color: rgba(255, 255, 255, .82);
        margin-bottom: 14px;
    }
    .slide-preview-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 16px;
        border-radius: 8px;
        background: linear-gradient(135deg, #00decc 0%, #008490 100%);
        color: #002442;
        font-weight: 700;
        font-size: 0.78rem;
    }
    .slide-preview-thumb {
        position: relative;
        z-index: 2;
        margin-left: auto;
        width: 140px;
        height: 96px;
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid rgba(0, 222, 204, 0.4);
        background: rgba(255, 255, 255, 0.08);
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .slide-preview-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .upload-drop-zone {
        border: 2px dashed #cbd5e1;
        border-radius: 12px;
        padding: 18px;
        text-align: center;
        cursor: pointer;
        background: #f8fafc;
        transition: border-color .2s, background .2s;
    }
    .upload-drop-zone:hover {
        border-color: var(--primary-color, #00A8A0);
        background: rgba(0, 168, 160, 0.05);
    }
    .slide-row-thumb {
        width: 128px;
        height: 74px;
        object-fit: cover;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Hero Slider Manager</h2>
            <p class="text-muted mb-0">Customize the slides, images, text, and call-to-action buttons on your home page hero.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ url('/') }}" target="_blank" class="btn btn-outline-secondary">
                <i class="fas fa-external-link-alt me-2"></i>View Home
            </a>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSlideModal">
                <i class="fas fa-plus me-2"></i>Add Slide
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>{{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            @if($slides->isEmpty())
                <div class="text-center py-5 px-3 text-muted">
                    <i class="fas fa-images fa-3x mb-3 opacity-25"></i>
                    <h5 class="fw-bold text-dark">No custom hero slides yet</h5>
                    <p class="mb-3">Add your first slide to replace the default fallback slides on the home page.</p>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSlideModal">
                        <i class="fas fa-plus me-2"></i>Create First Slide
                    </button>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Preview</th>
                                <th>Content</th>
                                <th>CTA Button</th>
                                <th>Order</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($slides as $slide)
                            <tr>
                                <td class="ps-4" style="width: 150px;">
                                    @if($slide->image_url)
                                        <img src="{{ $slide->image_url }}" alt="{{ $slide->title }}" class="slide-row-thumb">
                                    @else
                                        <div class="bg-light rounded d-flex align-items-center justify-content-center text-muted slide-row-thumb">
                                            <i class="fas fa-image fa-lg"></i>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if($slide->subtitle)
                                        <span class="badge bg-info bg-opacity-10 text-info mb-1">{{ $slide->subtitle }}</span>
                                    @endif
                                    <div class="fw-bold fs-6">{{ $slide->title }}</div>
                                    @if($slide->description)
                                        <small class="text-muted d-block">{{ Str::limit($slide->description, 90) }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $slide->button_text ?: 'Shop Now' }}</span>
                                    @if($slide->link)
                                        <small class="d-block text-muted text-truncate mt-1" style="max-width: 190px;">{{ $slide->link }}</small>
                                    @endif
                                </td>
                                <td><span class="badge bg-secondary">#{{ $slide->sort_order }}</span></td>
                                <td>
                                    <form action="{{ route('hero-slides.toggle', $slide->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm {{ $slide->status === 'active' ? 'btn-success' : 'btn-outline-secondary' }}" title="Click to toggle status">
                                            <i class="fas {{ $slide->status === 'active' ? 'fa-eye' : 'fa-eye-slash' }} me-1"></i>
                                            {{ ucfirst($slide->status) }}
                                        </button>
                                    </form>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-sm btn-outline-primary me-1"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editSlideModal{{ $slide->id }}">
                                        <i class="fas fa-pen me-1"></i>Edit
                                    </button>
                                    <form action="{{ route('hero-slides.destroy', $slide->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this slide?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete slide">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>

                            <!-- Edit Slide Modal -->
                            <div class="modal fade slide-editor-modal" id="editSlideModal{{ $slide->id }}" tabindex="-1">
                                <div class="modal-dialog modal-lg modal-dialog-centered">
                                    <form action="{{ route('hero-slides.update', $slide->id) }}" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow-lg">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header border-bottom">
                                            <h5 class="modal-title fw-bold"><i class="fas fa-pen-to-square me-2 text-primary"></i>Edit Hero Slide</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <!-- Live Preview -->
                                            <div class="slide-preview-card mb-4">
                                                <div class="slide-preview-bg" style="background-image: url('{{ $slide->image_url }}');"></div>
                                                <div class="slide-preview-overlay"></div>
                                                <div class="slide-preview-body">
                                                    <span class="slide-preview-badge" data-preview="subtitle">{{ $slide->subtitle ?: setting('app_name', 'SPEXON') }}</span>
                                                    <div class="slide-preview-title" data-preview="title">{{ $slide->title }}</div>
                                                    <div class="slide-preview-desc" data-preview="description">{{ Str::limit($slide->description ?: 'Your slide description will appear here.', 110) }}</div>
                                                    <span class="slide-preview-btn"><span data-preview="button_text">{{ $slide->button_text ?: 'Shop Now' }}</span> <i class="fas fa-arrow-right"></i></span>
                                                </div>
                                                <div class="slide-preview-thumb d-none d-sm-flex">
                                                    @if($slide->image_url)
                                                        <img src="{{ $slide->image_url }}" alt="Preview" data-preview-img>
                                                    @else
                                                        <i class="fas fa-image fa-2x text-white-50"></i>
                                                        <img src="" alt="Preview" data-preview-img class="d-none">
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="row g-3">
                                                <div class="col-md-8">
                                                    <label class="form-label fw-semibold">Title *</label>
                                                    <input type="text" name="title" class="form-control" value="{{ $slide->title }}" data-live="title" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label fw-semibold">Badge / Subtitle</label>
                                                    <input type="text" name="subtitle" class="form-control" value="{{ $slide->subtitle }}" data-live="subtitle" placeholder="e.g., New Collection">
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label fw-semibold">Description</label>
                                                    <textarea name="description" class="form-control" rows="2" data-live="description">{{ $slide->description }}</textarea>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold">Button Text</label>
                                                    <input type="text" name="button_text" class="form-control" value="{{ $slide->button_text }}" data-live="button_text" placeholder="Shop Now">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold">Button Link (URL)</label>
                                                    <input type="text" name="link" class="form-control" value="{{ $slide->link }}" placeholder="/shop">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold">Replace Image (Upload)</label>
                                                    <label class="upload-drop-zone w-100 mb-0">
                                                        <i class="fas fa-cloud-upload-alt fa-lg text-primary mb-1 d-block"></i>
                                                        <span class="small text-muted d-block" data-file-label>Click to choose an image (JPG, PNG, WEBP)</span>
                                                        <input type="file" name="image" class="d-none" accept="image/*" data-live-file>
                                                    </label>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold">Or Paste Image URL</label>
                                                    <input type="url" name="image_url" class="form-control mb-2" placeholder="https://..." data-live-url>
                                                    <div class="row g-2">
                                                        <div class="col-6">
                                                            <label class="form-label fw-semibold small mb-1">Sort Order</label>
                                                            <input type="number" name="sort_order" class="form-control form-control-sm" value="{{ $slide->sort_order }}" min="0">
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label fw-semibold small mb-1">Status</label>
                                                            <select name="status" class="form-select form-select-sm">
                                                                <option value="active" {{ $slide->status === 'active' ? 'selected' : '' }}>Active</option>
                                                                <option value="inactive" {{ $slide->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save me-2"></i>Save Changes</button>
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
<div class="modal fade slide-editor-modal" id="addSlideModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="{{ route('hero-slides.store') }}" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow-lg">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-2 text-primary"></i>Add Hero Slide</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Live Preview -->
                <div class="slide-preview-card mb-4">
                    <div class="slide-preview-bg"></div>
                    <div class="slide-preview-overlay"></div>
                    <div class="slide-preview-body">
                        <span class="slide-preview-badge" data-preview="subtitle">{{ setting('app_name', 'SPEXON') }}</span>
                        <div class="slide-preview-title" data-preview="title">Your Hero Slide Title</div>
                        <div class="slide-preview-desc" data-preview="description">Short description shown under the title on the home page.</div>
                        <span class="slide-preview-btn"><span data-preview="button_text">Shop Now</span> <i class="fas fa-arrow-right"></i></span>
                    </div>
                    <div class="slide-preview-thumb d-none d-sm-flex">
                        <i class="fas fa-image fa-2x text-white-50"></i>
                        <img src="" alt="Preview" data-preview-img class="d-none">
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Title *</label>
                        <input type="text" name="title" class="form-control" required data-live="title" placeholder="e.g., Professional Printing Equipment">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Badge / Subtitle</label>
                        <input type="text" name="subtitle" class="form-control" data-live="subtitle" placeholder="e.g., New Collection">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="2" data-live="description" placeholder="Short description shown under the title"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Button Text</label>
                        <input type="text" name="button_text" class="form-control" data-live="button_text" placeholder="Shop Now">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Button Link (URL)</label>
                        <input type="text" name="link" class="form-control" placeholder="/shop">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Upload Image</label>
                        <label class="upload-drop-zone w-100 mb-0">
                            <i class="fas fa-cloud-upload-alt fa-lg text-primary mb-1 d-block"></i>
                            <span class="small text-muted d-block" data-file-label>Click to choose an image (JPG, PNG, WEBP)</span>
                            <input type="file" name="image" class="d-none" accept="image/*" data-live-file>
                        </label>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Or Paste Image URL</label>
                        <input type="url" name="image_url" class="form-control mb-2" placeholder="https://..." data-live-url>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label fw-semibold small mb-1">Sort Order</label>
                                <input type="number" name="sort_order" class="form-control form-control-sm" value="0" min="0">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold small mb-1">Status</label>
                                <select name="status" class="form-select form-select-sm">
                                    <option value="active" selected>Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4"><i class="fas fa-plus me-2"></i>Create Slide</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.slide-editor-modal').forEach(modal => {
    const updatePreviewImage = (src) => {
        const bg = modal.querySelector('.slide-preview-bg');
        const img = modal.querySelector('[data-preview-img]');
        const thumbWrap = modal.querySelector('.slide-preview-thumb');
        const placeholderIcon = thumbWrap ? thumbWrap.querySelector('i.fa-image') : null;
        if (bg) bg.style.backgroundImage = src ? `url('${src}')` : 'none';
        if (img && src) {
            img.src = src;
            img.classList.remove('d-none');
            if (placeholderIcon) placeholderIcon.classList.add('d-none');
        }
    };

    modal.querySelectorAll('[data-live]').forEach(input => {
        input.addEventListener('input', () => {
            const key = input.dataset.live;
            const target = modal.querySelector(`[data-preview="${key}"]`);
            if (!target) return;
            const val = input.value.trim();
            target.textContent = val || input.placeholder || '';
        });
    });

    const fileInput = modal.querySelector('[data-live-file]');
    if (fileInput) {
        fileInput.addEventListener('change', () => {
            const file = fileInput.files && fileInput.files[0];
            if (!file) return;
            const label = modal.querySelector('[data-file-label]');
            if (label) label.textContent = file.name;
            const reader = new FileReader();
            reader.onload = (e) => updatePreviewImage(e.target.result);
            reader.readAsDataURL(file);
        });
    }

    const urlInput = modal.querySelector('[data-live-url]');
    if (urlInput) {
        urlInput.addEventListener('input', () => {
            const val = urlInput.value.trim();
            if (val) updatePreviewImage(val);
        });
    }
});
</script>
@endpush
