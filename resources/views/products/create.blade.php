@extends('layouts.app')

@section('title', 'Nouveau produit')

@push('styles')
<style>
    /* Product Form Styles */
    .product-form-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 24px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    }

    .product-form-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-bottom: 16px;
        margin-bottom: 20px;
        border-bottom: 1px solid #f1f5f9;
    }

    .product-form-card-title {
        font-family: var(--font-heading, 'Outfit', sans-serif);
        font-size: 1.1rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .product-form-card-subtitle {
        font-size: 0.8rem;
        color: #64748b;
        margin-top: 4px;
    }

    /* Multi Image Upload Grid */
    /* Multi Image Upload Grid */
    .multi-image-upload {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(135px, 1fr));
        gap: 14px;
        margin-top: 10px;
    }

    .image-upload-box {
        width: 100%;
        min-height: 160px;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        background: #ffffff;
        position: relative;
        overflow: hidden;
        transition: transform 0.2s cubic-bezier(0.2, 0, 0, 1), box-shadow 0.2s ease, border-color 0.2s ease;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        user-select: none;
        -webkit-user-select: none;
    }

    .image-upload-box.sortable-ghost {
        opacity: 0.35 !important;
        border: 2px dashed #3b82f6 !important;
        background: #eff6ff !important;
        transform: scale(0.96);
    }

    .image-upload-box.sortable-chosen {
        box-shadow: 0 10px 25px -5px rgba(59, 130, 246, 0.35) !important;
        border-color: #3b82f6 !important;
        cursor: grabbing !important;
    }

    .image-upload-box.sortable-drag {
        opacity: 0.95 !important;
        transform: rotate(2deg) scale(1.04);
        z-index: 9999 !important;
    }

    .image-upload-box.is-primary-card {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25), 0 4px 12px rgba(59, 130, 246, 0.12) !important;
    }

    .image-box-top-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 6px 8px;
        background: rgba(248, 250, 252, 0.95);
        border-bottom: 1px solid #f1f5f9;
        z-index: 3;
    }

    .image-drag-handle {
        width: 26px;
        height: 26px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #94a3b8;
        cursor: grab;
        touch-action: none !important; /* Critical for mobile touch dragging */
        transition: all 0.15s ease;
        background: #f1f5f9;
    }
    .image-drag-handle:hover,
    .image-drag-handle:active {
        color: #1e293b;
        background: #e2e8f0;
    }
    .image-drag-handle:active {
        cursor: grabbing;
    }

    .image-order-pill {
        font-size: 0.7rem;
        font-weight: 700;
        font-family: monospace;
        color: #475569;
        background: #e2e8f0;
        padding: 2px 7px;
        border-radius: 999px;
    }

    .image-remove-btn {
        background: rgba(239, 68, 68, 0.1);
        color: #ef4444;
        width: 24px;
        height: 24px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 14px;
        border: none;
        transition: all 0.15s ease;
        line-height: 1;
        padding: 0;
    }
    .image-remove-btn:hover {
        background: #dc2626;
        color: #ffffff;
        transform: scale(1.1);
    }

    .image-box-img-wrap {
        width: 100%;
        height: 95px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 6px;
        background: #ffffff;
        cursor: grab;
        touch-action: pan-y;
    }
    .image-box-img-wrap img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    .image-box-bottom-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 5px 6px;
        background: #f8fafc;
        border-top: 1px solid #f1f5f9;
        gap: 4px;
        z-index: 3;
    }

    .btn-make-primary {
        flex: 1;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        font-size: 0.7rem;
        font-weight: 600;
        padding: 3px 6px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
        text-overflow: ellipsis;
        overflow: hidden;
    }
    .btn-make-primary:hover {
        background: #eff6ff;
        border-color: #3b82f6;
        color: #2563eb;
    }
    .btn-make-primary.active {
        background: #eff6ff;
        border-color: #3b82f6;
        color: #1d4ed8;
        font-weight: 700;
        box-shadow: 0 1px 2px rgba(59, 130, 246, 0.15);
    }

    .image-reorder-arrows {
        display: inline-flex;
        gap: 2px;
    }
    .btn-arrow-move {
        width: 24px;
        height: 24px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #64748b;
        border-radius: 4px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.68rem;
        cursor: pointer;
        padding: 0;
        transition: all 0.15s ease;
    }
    .btn-arrow-move:hover,
    .btn-arrow-move:active {
        background: #e2e8f0;
        color: #0f172a;
    }

    /* Add button box */
    .image-upload-box-add {
        border: 2px dashed #cbd5e1 !important;
        background: #f8fafc !important;
        cursor: pointer !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center !important;
        min-height: 160px;
        transition: all 0.2s ease;
    }
    .image-upload-box-add:hover {
        border-color: #3b82f6 !important;
        background: #eff6ff !important;
    }

    .primary-badge-indicator {
        display: none;
    }

    /* Live Profit Box */
    .profit-calc-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 14px;
        margin-top: 14px;
        transition: all 0.2s ease;
    }

    /* Variation Cards 2-Row Layout */
    .variant-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 18px;
        transition: all 0.2s ease;
        position: relative;
    }
    .variant-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
    }
    .variant-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-bottom: 12px;
        margin-bottom: 14px;
        border-bottom: 1px solid #f1f5f9;
    }
    .variant-card-badge {
        font-size: 0.72rem;
        font-weight: 700;
        font-family: var(--bs-font-monospace, monospace);
        padding: 4px 10px;
        border-radius: 6px;
        background: #eff6ff;
        color: #2563eb;
        border: 1px solid #dbeafe;
    }
    .variant-card .form-label {
        font-size: 0.82rem;
        font-weight: 600;
        color: #334155;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .variant-card .form-control {
        font-size: 0.92rem;
        border-radius: 8px;
        padding: 8px 12px;
    }
    .variant-card .input-group-text {
        font-size: 0.82rem;
        border-radius: 8px;
        background: #f8fafc;
        color: #64748b;
    }

    @media (max-width: 767.98px) {
        .product-form-card {
            padding: 16px 14px;
            margin-bottom: 16px;
            border-radius: 14px;
        }
        .product-form-card-header {
            padding-bottom: 12px;
            margin-bottom: 14px;
        }
        .multi-image-upload {
            grid-template-columns: repeat(auto-fill, minmax(115px, 1fr));
            gap: 10px;
        }
        .product-form-card-title {
            font-size: 1rem;
        }
    }
</style>
@endpush

@section('content')
    <!-- En-tête de la page -->

<style>
.variant-image-picker { margin: 0 0 1rem; }
.variant-image-picker .vip-grid { display: flex; flex-wrap: wrap; gap: 8px; }
.variant-image-picker .vip-tile { position: relative; width: 64px; height: 64px; padding: 0; border: 2px solid #e5e7eb; border-radius: 10px; background: #fff; overflow: hidden; cursor: pointer; display: grid; place-items: center; color: #9ca3af; font-size: .7rem; transition: border-color .15s, box-shadow .15s; }
.variant-image-picker .vip-tile img { width: 100%; height: 100%; object-fit: cover; display: block; }
.variant-image-picker .vip-tile:hover { border-color: #9ca3af; }
.variant-image-picker .vip-tile.is-selected { border-color: #111827; box-shadow: 0 0 0 2px rgba(17,24,39,.15); }
.variant-image-picker .vip-tile.is-selected::after { content: "\f00c"; font-family: "Font Awesome 6 Free", "Font Awesome 5 Free"; font-weight: 900; position: absolute; top: 3px; right: 3px; width: 18px; height: 18px; border-radius: 50%; background: #111827; color: #fff; font-size: 9px; display: grid; place-items: center; }
.variant-image-picker .vip-empty { font-size: .78rem; color: #6b7280; }
</style>
    <style>
        @media (max-width: 767px) {
            .brand-header { flex-direction: column; align-items: stretch !important; gap: 12px; }
            .brand-header > div:first-child { min-width: 0; width: 100%; align-items: flex-start !important; }
            .brand-header > div:first-child > div:last-child { min-width: 0; flex: 1 1 auto; }
            .brand-header .text-truncate { max-width: 100% !important; }
            .brand-header .brand-title { font-size: 1.25rem; line-height: 1.25; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; white-space: normal; word-break: break-word; }
            .brand-header .brand-title .text-truncate { display: inline !important; white-space: normal; }
            .brand-header .brand-subtitle { margin-bottom: 0; }
            .brand-header .d-flex.text-muted.small { flex-wrap: wrap; row-gap: 2px; }
            .brand-header .d-flex.text-muted.small .text-truncate { max-width: 55vw !important; }
            .brand-header-actions { width: 100%; }
            .brand-header-actions #btn-save-product-top, .brand-header-actions .btn-brand-primary { flex: 1 1 100%; }
        }
    </style>
    <div class="brand-header">
        <div class="d-flex align-items-center gap-2.5">
            <div class="brand-header-icon flex-shrink-0">
                <i class="fas fa-plus"></i>
            </div>
            <div>
                <div class="d-flex align-items-center gap-2 text-muted small mb-1">
                    <a href="{{ route('products.index') }}" class="text-decoration-none text-muted">Produits</a>
                    <i class="fas fa-chevron-right" style="font-size: 10px;"></i>
                    <span class="text-dark fw-semibold">Ajouter un produit</span>
                </div>
                <h1 class="brand-title">Ajouter un produit</h1>
                <p class="brand-subtitle">Créez une nouvelle fiche produit dans votre catalogue avec tarifs et gestion du stock</p>
            </div>
        </div>
        <div class="brand-header-actions">
            <a href="{{ route('products.index') }}" class="btn btn-sm btn-light border rounded-pill px-3 py-1.5 text-muted fw-semibold d-inline-flex align-items-center">
                <i class="fas fa-arrow-left me-1.5"></i> <span>Retour aux produits</span>
            </a>
            <button type="submit" form="productForm" id="btn-create-product-top" class="btn-brand-primary flex-grow-1 flex-md-grow-0 justify-content-center text-nowrap px-3.5 py-1.5 shadow-sm rounded-pill" style="font-size: 0.84rem;">
                <i class="fas fa-save me-1.5"></i> <span>Enregistrer</span>
            </button>
        </div>
    </div>

    <!-- Alertes Erreurs -->
    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4">
            <div class="d-flex align-items-start gap-3">
                <i class="fas fa-exclamation-circle fs-5 mt-1"></i>
                <div>
                    <h6 class="fw-bold mb-1">Veuillez corriger les erreurs suivantes :</h6>
                    <ul class="mb-0 ps-3 small">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data" id="productForm" novalidate>
        @csrf

        <div class="row g-4">
            <!-- Colonne Principale (Gauche) -->
            <div class="col-12 col-lg-8">
                <!-- Galerie & Photographies -->
                <div class="product-form-card">
                    <div class="product-form-card-header">
                        <div>
                            <h2 class="product-form-card-title">
                                <i class="fas fa-images text-primary"></i> Galerie & Photographies Studio 4K
                            </h2>
                            <p class="product-form-card-subtitle">Ajoutez des visuels haute résolution pour la vitrine client</p>
                        </div>
                    </div>

                    <input type="hidden" name="primary_image_index" id="primary_image_index" value="0">

                    <div class="mb-3">
                        <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-2">
                            <span class="small text-muted d-flex align-items-center gap-1.5" style="font-size: 0.78rem;">
                                <i class="fas fa-hand-pointer text-primary"></i>
                                <span>Glissez-déposez pour réordonner les photos. Touchez <strong>★ Choisir</strong> pour désigner l'image principale.</span>
                            </span>
                            <span class="badge bg-light text-secondary border font-monospace" id="createImageCountBadge" style="font-size: 0.72rem;">
                                0 photo(s)
                            </span>
                        </div>

                        <div class="multi-image-upload" id="imagePreviewContainer">
                            <div class="image-upload-box image-upload-box-add" id="box-add-image" onclick="document.getElementById('images').click()" title="Ajouter des photos">
                                <i class="fas fa-cloud-upload-alt fs-3 text-muted mb-1.5"></i>
                                <span class="small text-muted fw-semibold" style="font-size: 0.74rem;">Téléverser des photos</span>
                                <span class="text-muted" style="font-size: 0.65rem;">JPEG, PNG, WEBP</span>
                            </div>
                        </div>

                        <input type="file" 
                               id="images" 
                               name="images[]" 
                               accept="image/*" 
                               multiple 
                               style="display: none;" 
                               onchange="handleMultipleImages(event)">
                    </div>

                    <div class="alert alert-light border rounded-3 p-3 mb-0 small text-muted">
                        <div class="d-flex align-items-center gap-2 mb-1 text-dark fw-semibold">
                            <i class="fas fa-wand-magic-sparkles text-warning"></i> Téléchargement automatique officiel
                        </div>
                        Si vous ne téléversez aucune image, le système recherchera et appliquera automatiquement le master officiel 4K Ultra-HD à partir du nom du produit dès l'enregistrement.
                    </div>

                    <!-- Marge interne & Espace vide de l'image (Padding) -->
                    <div class="mt-3 pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-2">
                            <label class="form-label fw-bold text-dark small mb-0 d-flex align-items-center gap-2">
                                <i class="fas fa-expand-alt text-primary"></i>
                                <span>Espace vide autour de l'image (Marge / Padding)</span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace px-2 py-0.5" id="imagePaddingBadge">0%</span>
                            </label>
                            <span class="small text-muted" style="font-size: 0.78rem;">
                                S'applique automatiquement sur les <strong>cartes de produits</strong> et la <strong>page produit</strong>
                            </span>
                        </div>

                        <div class="p-3 bg-light rounded-3 border">
                            <div class="row g-3 align-items-center">
                                <!-- Aperçu interactif en direct -->
                                <div class="col-auto">
                                    <div class="position-relative text-center bg-white rounded-3 border shadow-xs" style="width: 105px; height: 105px; display: flex; align-items: center; justify-content: center; overflow: hidden; background-image: radial-gradient(#cbd5e1 1px, transparent 1px); background-size: 8px 8px;">
                                        <img id="imagePaddingLivePreview" 
                                             src="{{ asset('images/camera/cat_cameras.jpg') }}" 
                                             alt="Aperçu marge" 
                                             style="width: 100%; height: 100%; object-fit: contain; box-sizing: border-box !important; transition: padding 0.15s ease; padding: 0;">
                                        <span class="position-absolute bottom-0 end-0 bg-dark text-white font-monospace px-1 rounded-top-start" style="font-size: 0.6rem; opacity: 0.85;" id="previewPaddingLabel">
                                            0%
                                        </span>
                                    </div>
                                    <div class="text-center mt-1">
                                        <span class="text-muted font-monospace" style="font-size: 0.68rem;">Aperçu direct</span>
                                    </div>
                                </div>

                                <!-- Contrôles : Curseur, Préréglages & Unités -->
                                <div class="col">
                                    <!-- Curseur pourcentage -->
                                    <div class="mb-2">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="small fw-semibold text-secondary" style="font-size: 0.75rem;">Ajustement par curseur :</span>
                                            <span class="small fw-bold text-primary font-monospace" id="sliderValueText" style="font-size: 0.78rem;">0%</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="small text-muted font-monospace" style="font-size: 0.72rem;">0%</span>
                                            <input type="range" 
                                                   class="form-range flex-grow-1" 
                                                   id="image_padding_range" 
                                                   min="0" 
                                                   max="35" 
                                                   step="1" 
                                                   value="0">
                                            <span class="small text-muted font-monospace" style="font-size: 0.72rem;">35%</span>
                                        </div>
                                    </div>

                                    <!-- Boutons de raccourcis rapides -->
                                    <div class="d-flex flex-wrap gap-1.5 align-items-center mb-2.5">
                                        <span class="small text-muted me-1" style="font-size: 0.75rem;">Préréglages :</span>
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0.5 px-2 text-nowrap img-pad-preset" data-val="0%" style="font-size: 0.73rem;">0% (Plein bord)</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0.5 px-2 text-nowrap img-pad-preset" data-val="5%" style="font-size: 0.73rem;">5%</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0.5 px-2 text-nowrap img-pad-preset" data-val="8%" style="font-size: 0.73rem;">8%</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0.5 px-2 text-nowrap img-pad-preset" data-val="10%" style="font-size: 0.73rem;">10%</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0.5 px-2 text-nowrap img-pad-preset" data-val="15%" style="font-size: 0.73rem;">15%</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0.5 px-2 text-nowrap img-pad-preset" data-val="20%" style="font-size: 0.73rem;">20%</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0.5 px-2 text-nowrap img-pad-preset" data-val="25%" style="font-size: 0.73rem;">25%</button>
                                    </div>

                                    <!-- Champ valeur libre multi-unités -->
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <div class="input-group input-group-sm" style="max-width: 290px;">
                                            <span class="input-group-text bg-white text-muted small"><i class="fas fa-ruler-combined me-1"></i> Valeur :</span>
                                            <input type="text" 
                                                   id="image_padding_input" 
                                                   name="image_padding" 
                                                   class="form-control font-monospace" 
                                                   value="{{ old('image_padding', '') }}" 
                                                   placeholder="Ex: 12%, 15px, 1.2rem">
                                            <button type="button" class="btn btn-white border text-danger" onclick="resetImagePadding()" title="Réinitialiser à 0%">
                                                <i class="fas fa-undo"></i>
                                            </button>
                                        </div>
                                        <span class="small text-muted" style="font-size: 0.73rem;">
                                            Prend en charge <code>%</code> (recommandé), <code>px</code>, <code>rem</code> ou <code>em</code>.
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Informations Générales -->
                <div class="product-form-card">
                    <div class="product-form-card-header">
                        <div>
                            <h2 class="product-form-card-title">
                                <i class="fas fa-box text-danger"></i> Informations Générales
                            </h2>
                            <p class="product-form-card-subtitle">Nom, référence SKU et détails de votre produit</p>
                        </div>
                    </div>

                    <div class="row g-3">
                        <!-- Nom du produit -->
                        <div class="col-12">
                            <label for="name" class="form-label fw-semibold text-dark">
                                Nom du produit <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   id="name" 
                                   name="name" 
                                   class="form-control form-control-lg @error('name') is-invalid @enderror" 
                                   value="{{ old('name') }}" 
                                   placeholder="ex: Caméra Sony Alpha 7 IV Plein Format" 
                                   required 
                                   autofocus>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- SKU & Générateur -->
                        <div class="col-12">
                            <label for="sku" class="form-label fw-semibold text-dark">
                                Référence SKU <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0">
                                    <i class="fas fa-barcode"></i>
                                </span>
                                <input type="text" 
                                       id="sku" 
                                       name="sku" 
                                       class="form-control font-monospace @error('sku') is-invalid @enderror" 
                                       value="{{ old('sku') }}" 
                                       placeholder="Généré automatiquement ou personnalisé" 
                                       required>
                                <button type="button" 
                                        onclick="generateSKU()" 
                                        class="btn btn-outline-secondary d-flex align-items-center gap-1.5"
                                        title="Générer un code SKU unique">
                                    <i class="fas fa-magic text-warning"></i>
                                    <span>Générer</span>
                                </button>
                            </div>
                            <div class="form-text small text-muted">
                                <i class="fas fa-info-circle me-1"></i> Identifiant unique pour la gestion des stocks et la caisse POS.
                            </div>
                            @error('sku')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Description Détaillée avec Smart Editor -->
                    <div class="mt-4">
                        @include('products.partials.smart-editor', ['value' => old('description')])
                    </div>
                </div>

                @include('products.partials.specifications-repeater', ['specifications' => []])

                <!-- Variations & Déclinaisons de Produit -->
                <div class="product-form-card" id="productVariationsCard">
                    <div class="product-form-card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div>
                            <h2 class="product-form-card-title">
                                <i class="fas fa-layer-group text-danger"></i> Variations & Déclinaisons
                            </h2>
                            <p class="product-form-card-subtitle">Ex: taille, couleur, finition ou kit avec objectif</p>
                        </div>
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" name="has_variants" id="hasVariantsToggle" value="1" {{ old('has_variants') ? 'checked' : '' }} onchange="toggleVariationsSection(this.checked)" style="width: 2.75em; height: 1.4em; cursor: pointer;">
                            <label class="form-check-label fw-bold text-dark ms-1 small" for="hasVariantsToggle" style="cursor: pointer;">
                                Activer les variations
                            </label>
                        </div>
                    </div>

                    <div id="variationsContainer" style="{{ old('has_variants') ? '' : 'display: none;' }}">
                        <div class="alert alert-light border rounded-3 p-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div class="small text-muted">
                                <i class="fas fa-info-circle text-primary me-1"></i>
                                Chaque variation possède son propre <strong>prix</strong> et <strong>stock</strong>. Le stock total sera synchronisé automatiquement.
                            </div>
                            <button type="button" class="btn btn-sm btn-brand-primary rounded-pill px-3 py-1.5" onclick="addVariantRow()">
                                <i class="fas fa-plus me-1"></i> Ajouter une variante
                            </button>
                        </div>

                        <!-- Dynamic 2-Row Variant Cards Container -->
                        <div id="variantsCardsContainer" class="d-flex flex-column gap-3 mb-3">
                            <!-- Populated dynamically via JS -->
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top px-1 flex-wrap gap-2">
                            <span class="badge bg-light text-secondary border px-2.5 py-1.5" id="variantSummaryBadge" style="font-size: 0.8rem;">
                                <i class="fas fa-boxes text-danger me-1"></i> <span id="variantCount">0</span> variante(s) &bull; Stock total : <strong id="variantTotalStock" class="text-dark">0</strong>
                            </span>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5" onclick="addVariantRow()">
                                <i class="fas fa-plus me-1"></i> + Variante supplémentaire
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Colonne Latérale (Droite) -->
            <div class="col-12 col-lg-4">
                <!-- Tarification & Rentabilité -->
                <div class="product-form-card">
                    <div class="product-form-card-header">
                        <h2 class="product-form-card-title">
                            <i class="fas fa-tag text-success"></i> Tarification
                        </h2>
                    </div>

                    <!-- Nouveau prix de vente -->
                    <div class="mb-3">
                        <label for="price" class="form-label fw-semibold text-dark d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-tag text-success me-1"></i> Nouveau prix (Prix de vente TTC) <span class="text-danger">*</span></span>
                            <span class="badge bg-success-subtle text-success small">Prix actuel</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">
                                <i class="fas fa-money-bill-wave"></i>
                            </span>
                            <input type="number" 
                                   id="price" 
                                   name="price" 
                                   class="form-control form-control-lg fw-bold @error('price') is-invalid @enderror" 
                                   value="{{ old('price') }}" 
                                   placeholder="0.00" 
                                   step="0.01" 
                                   min="0" 
                                   required 
                                   oninput="updatePricingAndProfit()">
                            <span class="input-group-text bg-light text-muted fw-bold">
                                {{ setting('currency_symbol', 'MAD') }}
                            </span>
                        </div>
                        <div class="form-text text-muted small mt-1">
                            Prix réel et effectif payé par le client.
                        </div>
                        @error('price')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Ancien prix (Prix barré / Promo) -->
                    <div class="mb-3">
                        <label for="old_price" class="form-label fw-semibold text-dark d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-history text-secondary me-1"></i> Ancien prix (Prix barré)</span>
                            <span class="badge bg-light text-muted border small">Optionnel</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">
                                <i class="fas fa-strikethrough"></i>
                            </span>
                            <input type="number" 
                                   id="old_price" 
                                   name="old_price" 
                                   class="form-control @error('old_price') is-invalid @enderror" 
                                   value="{{ old('old_price') }}" 
                                   placeholder="0.00" 
                                   step="0.01" 
                                   min="0" 
                                   oninput="updatePricingAndProfit()">
                            <span class="input-group-text bg-light text-muted fw-bold">
                                {{ setting('currency_symbol', 'MAD') }}
                            </span>
                        </div>
                        <div class="form-text text-muted small mt-1">
                            Affiché barré pour mettre en valeur la promotion (ex: <del class="text-muted">799 MAD</del> <strong class="text-success">599 MAD</strong>).
                        </div>
                        @error('old_price')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror

                        <!-- Promo pill live preview -->
                        <div id="promoBadgeBox" class="mt-2 p-2 rounded-3 bg-danger-subtle border border-danger-subtle text-danger small d-none align-items-center justify-content-between">
                            <span><i class="fas fa-fire me-1"></i> Remise : <strong id="promoPercentVal">-0%</strong></span>
                            <span class="text-muted" id="promoSavingsVal">Économie: 0.00 MAD</span>
                        </div>
                        <div id="promoWarningBox" class="mt-2 p-2 rounded-3 bg-warning-subtle text-warning-emphasis small d-none">
                            <i class="fas fa-exclamation-triangle me-1"></i> L'ancien prix doit être supérieur au nouveau prix pour appliquer une réduction.
                        </div>
                    </div>

                    <!-- Prix d'achat / revient -->
                    <div class="d-none mb-3">
                        <label for="cost_price" class="form-label fw-semibold text-dark">
                            Prix d'achat / revient ({{ setting('currency_symbol', 'MAD') }})
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">
                                <i class="fas fa-coins"></i>
                            </span>
                            <input type="number" 
                                   id="cost_price" 
                                   name="cost_price" 
                                   class="form-control @error('cost_price') is-invalid @enderror" 
                                   value="{{ old('cost_price') }}" 
                                   placeholder="0.00" 
                                   step="0.01" 
                                   min="0" 
                                   oninput="updatePricingAndProfit()">
                        </div>
                        <div class="form-text small text-muted">Votre coût d'achat unitaire pour estimer la marge.</div>
                        @error('cost_price')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Calcul en direct de la marge (Cartes KPI) -->
                    <div class="d-none profit-calc-box" id="profitCalcBox" style="display: none;">
                        <div class="row g-2 text-center">
                            <div class="col-6">
                                <div class="p-2 rounded-3 bg-white border border-success-subtle shadow-xs">
                                    <div class="text-muted small fw-semibold" style="font-size: 0.7rem;">Marge brute</div>
                                    <div class="fw-bold text-success fs-6" id="profitMarginVal">0%</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 rounded-3 bg-white border shadow-xs">
                                    <div class="text-muted small fw-semibold" style="font-size: 0.7rem;">Bénéfice net</div>
                                    <div class="fw-bold text-dark fs-6" id="profitAmountVal">0.00 MAD</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Organisation & Stock -->
                <div class="product-form-card">
                    <div class="product-form-card-header">
                        <h2 class="product-form-card-title">
                            <i class="fas fa-warehouse text-warning"></i> Organisation & Stock
                        </h2>
                    </div>

                    <!-- Catégories Multiples -->
                    @php
                        $selectedCategoryIds = old('category_ids', old('category_id') ? [(int)old('category_id')] : []);
                        if (!is_array($selectedCategoryIds)) {
                            $selectedCategoryIds = [$selectedCategoryIds];
                        }
                        $selectedCategoryIds = array_map('intval', $selectedCategoryIds);
                        $primaryCatId = old('category_id', $selectedCategoryIds[0] ?? null);
                    @endphp
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold text-dark mb-0">
                                <i class="fas fa-tags text-primary me-1"></i> Catégories assignées
                            </label>
                            <span class="badge bg-light text-primary border" id="categoryCountBadge">
                                <span id="selectedCatCount">{{ count($selectedCategoryIds) }}</span> sélectionnée(s)
                            </span>
                        </div>
                        <div class="form-text text-muted small mb-2">
                            Sélectionnez une ou plusieurs catégories où apparaîtra ce produit.
                        </div>

                        <!-- Badges des catégories sélectionnées -->
                        <div id="selectedCategoryChips" class="d-flex flex-wrap gap-1 mb-2 p-2 rounded bg-light border" style="min-height: 42px;">
                            @forelse($categories->whereIn('id', $selectedCategoryIds) as $selCat)
                                <span class="badge {{ (int)$primaryCatId === (int)$selCat->id ? 'bg-primary' : 'bg-secondary' }} d-inline-flex align-items-center gap-1 py-1 px-2 selected-chip" data-id="{{ $selCat->id }}">
                                    @if((int)$primaryCatId === (int)$selCat->id)
                                        <i class="fas fa-star text-warning" title="Catégorie Principale"></i>
                                    @endif
                                    <span class="text-truncate" style="max-width: 180px;">{{ $selCat->name }}</span>
                                    <button type="button" class="btn-close btn-close-white btn-sm ms-1 uncheck-cat-btn" data-id="{{ $selCat->id }}" style="font-size: 0.65rem;" aria-label="Supprimer"></button>
                                </span>
                            @empty
                                <span class="text-muted small fst-italic py-1 px-2 no-cat-placeholder">Aucune catégorie sélectionnée</span>
                            @endforelse
                        </div>

                        <!-- Champ de recherche de catégorie -->
                        <div class="input-group input-group-sm mb-2">
                            <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" id="categoryFilterInput" class="form-control" placeholder="Rechercher une catégorie..." autocomplete="off">
                            <button class="btn btn-outline-secondary" type="button" id="btnClearCatFilter" style="display: none;">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>

                        <!-- Liste scrollable des catégories avec checkboxes et bouton radio principale -->
                        <div class="category-selection-box border rounded p-2 bg-white" style="max-height: 220px; overflow-y: auto;">
                            @foreach($categories as $category)
                                @php
                                    $isCatChecked = in_array((int)$category->id, $selectedCategoryIds);
                                    $isPrimary = (int)$primaryCatId === (int)$category->id;
                                @endphp
                                <div class="category-item d-flex align-items-center justify-content-between py-1 px-2 rounded" data-name="{{ strtolower($category->breadcrumb) }}" style="transition: background 0.15s ease;">
                                    <div class="form-check mb-0 flex-grow-1 text-truncate">
                                        <input class="form-check-input category-checkbox" 
                                               type="checkbox" 
                                               name="category_ids[]" 
                                               value="{{ $category->id }}" 
                                               id="cat_cb_{{ $category->id }}"
                                               data-name="{{ $category->name }}"
                                               data-breadcrumb="{{ $category->breadcrumb }}"
                                               {{ $isCatChecked ? 'checked' : '' }}>
                                        <label class="form-check-label small text-truncate d-inline-block w-100" for="cat_cb_{{ $category->id }}" style="cursor: pointer;" title="{{ $category->breadcrumb }}">
                                            {{ $category->breadcrumb }}
                                        </label>
                                    </div>
                                    <div class="cat-primary-selector ms-2">
                                        <label class="badge {{ $isPrimary ? 'bg-primary text-white' : 'bg-light text-muted border' }} small py-1 px-2 radio-label" 
                                               style="font-size: 0.72rem; cursor: pointer;" 
                                               title="Définir comme catégorie principale">
                                            <input type="radio" 
                                                   name="category_id" 
                                                   value="{{ $category->id }}" 
                                                   class="d-none category-primary-radio" 
                                                   id="cat_primary_{{ $category->id }}"
                                                   {{ $isPrimary ? 'checked' : '' }}>
                                            <i class="fas fa-star {{ $isPrimary ? 'text-warning' : 'text-muted' }} me-1"></i>
                                            <span class="primary-text">{{ $isPrimary ? 'Principale' : 'Définir princ.' }}</span>
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <small class="text-muted" style="font-size: 0.75rem;">
                                <i class="fas fa-info-circle text-info"></i> L'étoile <i class="fas fa-star text-warning"></i> marque la catégorie principale.
                            </small>
                            <button type="button" class="btn btn-link btn-sm text-decoration-none text-danger p-0" id="btnDeselectAllCategories" style="font-size: 0.75rem;">
                                Tout désélectionner
                            </button>
                        </div>

                        @error('category_ids')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                        @error('category_id')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Marque du Produit -->
                    <div class="mb-4">
                        <label for="brand_id" class="form-label fw-bold text-dark d-flex align-items-center justify-content-between">
                            <span><i class="fas fa-tag text-primary me-1"></i> Marque</span>
                            @can('manage_products')
                                <a href="{{ route('brands.create') }}" target="_blank" class="small text-decoration-none text-primary" style="font-size: 0.78rem;">
                                    <i class="fas fa-plus-circle me-1"></i>Nouvelle marque
                                </a>
                            @endcan
                        </label>
                        <select name="brand_id" id="brand_id" class="form-select @error('brand_id') is-invalid @enderror">
                            <option value="">-- Sans marque / Autre --</option>
                            @foreach($brands ?? [] as $b)
                                <option value="{{ $b->id }}" {{ old('brand_id') == $b->id ? 'selected' : '' }}>
                                    {{ $b->name }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text text-muted small">
                            Associez ce produit à sa marque pour le filtre intelligent du shop.
                        </div>
                        @error('brand_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Tags & Badges Produit -->
                    <div class="d-none mb-4">
                        <label class="form-label fw-bold text-dark d-flex align-items-center justify-content-between">
                            <span><i class="fas fa-bolt text-danger me-1"></i> Tags & Badges</span>
                            @can('manage_products')
                                @role('Super Admin')<a href="{{ route('product-tags.index') }}" target="_blank" class="small text-decoration-none text-danger" style="font-size: 0.78rem;">
                                    <i class="fas fa-sliders-h me-1"></i>Gérer les tags
                                </a>@endrole
                            @endcan
                        </label>
                        @php $oldTagIds = array_map('intval', old('tag_ids', [])); @endphp
                        <div class="border rounded p-2.5 bg-light d-flex flex-wrap gap-2 product-card-tag-container" style="min-height: 48px;">
                            @forelse($productTags ?? [] as $pTag)
                                @php $isTagSelected = in_array((int) $pTag->id, $oldTagIds); @endphp
                                <label class="d-inline-flex align-items-center gap-1.5 border rounded px-2 py-1 bg-white shadow-2xs" style="cursor: pointer; border-color: {{ $isTagSelected ? '#dc2626' : '#e5e7eb' }} !important;">
                                    <input type="checkbox" name="tag_ids[]" value="{{ $pTag->id }}" class="form-check-input mt-0" {{ $isTagSelected ? 'checked' : '' }}>
                                    <span class="product-card-tag-badge" style="{{ $pTag->inline_style }} font-size: 0.68rem !important; padding: 2px 7px !important;">
                                        @if(!empty($pTag->icon))
                                            <i class="{{ $pTag->icon }}"></i>
                                        @endif
                                        <span>{{ $pTag->name }}</span>
                                    </span>
                                </label>
                            @empty
                                <span class="text-muted small">Aucun tag actif. @role('Super Admin')<a href="{{ route('product-tags.create') }}" target="_blank">Créer un tag</a>@endrole</span>
                            @endforelse
                        </div>
                        <div class="form-text text-muted small">
                            Les badges sélectionnés s'afficheront et s'adapteront automatiquement à la taille de la carte produit.
                        </div>
                    </div>

                    <!-- Statut -->
                    <div class="mb-3">
                        <label for="status" class="form-label fw-semibold text-dark">
                            Statut de visibilité <span class="text-danger">*</span>
                        </label>
                        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                            <option value="active" {{ old('status', 'active') == 'active' ? 'selected' : '' }}>🟢 Actif (Visible en ligne)</option>
                            <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>⚪ Inactif (Brouillon masqué)</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Ordre d'affichage / Priorité -->
                    <div class="mb-3">
                        <label for="sort_order" class="form-label fw-semibold text-dark d-flex align-items-center justify-content-between">
                            <span><i class="fas fa-sort-numeric-down text-primary me-1"></i> Ordre d'affichage / Priorité</span>
                            <span class="badge bg-light text-muted border font-monospace" style="font-size: 0.7rem;">0 = standard</span>
                        </label>
                        <input type="number" 
                               id="sort_order" 
                               name="sort_order" 
                               class="form-control @error('sort_order') is-invalid @enderror" 
                               value="{{ old('sort_order', 0) }}" 
                               min="0" 
                               placeholder="0">
                        <div class="form-text text-muted small">
                            Les produits avec un ordre prioritaire (ex: 1, 2, 3...) apparaissent en premier sur la boutique. Laissez 0 pour le classement automatique standard.
                        </div>
                        @error('sort_order')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Stock initial -->
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="stock" class="form-label fw-semibold text-dark mb-0">
                                    Stock <span class="text-danger">*</span>
                                </label>
                                <span class="badge bg-primary-subtle text-primary border small" id="stockVariantNotice" style="display: none; font-size: 0.65rem;">
                                    <i class="fas fa-layer-group me-1"></i> Variantes
                                </span>
                            </div>
                            <input type="number" 
                                   id="stock" 
                                   name="stock" 
                                   class="form-control @error('stock') is-invalid @enderror" 
                                   value="{{ old('stock', 0) }}" 
                                   placeholder="0" 
                                   min="0" 
                                   required>
                            @error('stock')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Stock d'alerte -->
                        <div class="col-6">
                            <label for="min_stock" class="form-label fw-semibold text-dark">
                                Seuil alerte <span class="text-danger">*</span>
                            </label>
                            <input type="number" 
                                   id="min_stock" 
                                   name="min_stock" 
                                   class="form-control @error('min_stock') is-invalid @enderror" 
                                   value="{{ old('min_stock', 5) }}" 
                                   placeholder="5" 
                                   min="0" 
                                   required>
                            @error('min_stock')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Disponibilité & Tag Spécial (Coming Soon / Arrivage) -->
                    <div class="d-none mt-3 pt-3 border-top">
                        <label class="form-label fw-semibold text-dark d-flex align-items-center justify-content-between mb-1">
                            <span><i class="fas fa-tag text-warning me-1"></i> Disponibilité & Tag Spécial</span>
                            <span class="badge bg-warning-subtle text-warning-emphasis border" style="font-size: 0.68rem;">Coming soon / Arrivage</span>
                        </label>
                        <p class="text-muted small mb-2" style="font-size: 0.75rem;">
                            Pour les produits à venir (stock 0), activez ce mode pour afficher un tag ORANGE et un bouton GOLD à la place de "Rupture".
                        </p>

                        <div class="mb-2">
                            <select id="availability_status" name="availability_status" class="form-select form-select-sm" onchange="toggleCustomStockTag(this.value)">
                                <option value="standard" {{ old('availability_status', 'standard') == 'standard' ? 'selected' : '' }}>
                                    Standard (Automatique selon stock : En stock / Rupture)
                                </option>
                                <option value="coming_soon" {{ old('availability_status') == 'coming_soon' ? 'selected' : '' }}>
                                    🟠 Bientôt disponible (Coming soon - Tag Orange & Bouton Gold)
                                </option>
                                <option value="preorder" {{ old('availability_status') == 'preorder' ? 'selected' : '' }}>
                                    🟡 Précommande / Sur commande (Tag Orange & Bouton Gold)
                                </option>
                                <option value="custom" {{ old('availability_status') == 'custom' ? 'selected' : '' }}>
                                    ✨ Tag Personnalisé (Texte libre - Tag Orange & Bouton Gold)
                                </option>
                            </select>
                        </div>

                        <div id="customStockTagContainer" class="mt-3" style="{{ in_array(old('availability_status'), ['coming_soon', 'preorder', 'custom']) ? '' : 'display: none;' }}">
                            
                            {{-- SECTION 1: TAG SUR LE PRIX --}}
                            <div class="p-3 mb-3 rounded-3 border bg-white shadow-sm">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="fw-bold small text-dark d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                                        <i class="fas fa-tag text-warning"></i> 1. Tag sur le Prix (Pastille)
                                    </span>
                                    <span class="badge bg-light text-muted border" style="font-size: 0.68rem;">Affiché à côté du prix</span>
                                </div>

                                <div class="mb-2.5">
                                    <label for="custom_stock_tag" class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.75rem;">
                                        Texte du Tag :
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light text-muted"><i class="fas fa-pen"></i></span>
                                        <input type="text" 
                                               id="custom_stock_tag" 
                                               name="custom_stock_tag" 
                                               class="form-control" 
                                               value="{{ old('custom_stock_tag') }}" 
                                               placeholder="Ex: Bientôt disponible, Précommande, Arrive bientôt..."
                                               oninput="updateCustomStockLivePreview()">
                                    </div>
                                    <div class="form-text text-muted" style="font-size: 0.7rem;">
                                        Laissez vide pour utiliser automatiquement "Bientôt disponible" (ou le libellé du statut).
                                    </div>
                                </div>

                                <div class="row g-2 pt-1">
                                    <div class="col-12 col-sm-4">
                                        <label for="custom_tag_color" class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.72rem;">
                                            Couleur texte
                                        </label>
                                        <div class="input-group input-group-sm">
                                            <input type="color" 
                                                   class="form-control form-control-color p-0 border flex-shrink-0" 
                                                   id="custom_tag_color_picker" 
                                                   value="{{ old('custom_tag_color') && str_starts_with(old('custom_tag_color'), '#') && strlen(old('custom_tag_color')) === 7 ? old('custom_tag_color') : '#ea580c' }}" 
                                                   style="width: 34px; height: 31px; border-radius: 6px 0 0 6px;" 
                                                   title="Choisir la couleur"
                                                   oninput="document.getElementById('custom_tag_color').value = this.value; updateCustomStockLivePreview();">
                                            <input type="text" 
                                                   class="form-control font-monospace text-uppercase" 
                                                   id="custom_tag_color" 
                                                   name="custom_tag_color" 
                                                   value="{{ old('custom_tag_color') }}" 
                                                   placeholder="#ea580c" 
                                                   style="font-size: 0.75rem;" 
                                                   oninput="syncPickerFromText('custom_tag_color', 'custom_tag_color_picker'); updateCustomStockLivePreview();">
                                        </div>
                                    </div>

                                    <div class="col-12 col-sm-4">
                                        <label for="custom_tag_bg" class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.72rem;">
                                            Couleur fond
                                        </label>
                                        <div class="input-group input-group-sm">
                                            <input type="color" 
                                                   class="form-control form-control-color p-0 border flex-shrink-0" 
                                                   id="custom_tag_bg_picker" 
                                                   value="{{ old('custom_tag_bg') && str_starts_with(old('custom_tag_bg'), '#') && strlen(old('custom_tag_bg')) === 7 ? old('custom_tag_bg') : '#fff7ed' }}" 
                                                   style="width: 34px; height: 31px; border-radius: 6px 0 0 6px;" 
                                                   title="Choisir la couleur de fond"
                                                   oninput="document.getElementById('custom_tag_bg').value = this.value; updateCustomStockLivePreview();">
                                            <input type="text" 
                                                   class="form-control font-monospace" 
                                                   id="custom_tag_bg" 
                                                   name="custom_tag_bg" 
                                                   value="{{ old('custom_tag_bg') }}" 
                                                   placeholder="#fff7ed" 
                                                   style="font-size: 0.75rem;" 
                                                   oninput="syncPickerFromText('custom_tag_bg', 'custom_tag_bg_picker'); updateCustomStockLivePreview();">
                                        </div>
                                    </div>

                                    <div class="col-12 col-sm-4">
                                        <label for="custom_tag_border" class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.72rem;">
                                            Bordure
                                        </label>
                                        <div class="input-group input-group-sm">
                                            <input type="color" 
                                                   class="form-control form-control-color p-0 border flex-shrink-0" 
                                                   id="custom_tag_border_picker" 
                                                   value="{{ old('custom_tag_border') && str_starts_with(old('custom_tag_border'), '#') && strlen(old('custom_tag_border')) === 7 ? old('custom_tag_border') : '#fb923c' }}" 
                                                   style="width: 34px; height: 31px; border-radius: 6px 0 0 6px;" 
                                                   title="Choisir la couleur de bordure"
                                                   oninput="document.getElementById('custom_tag_border').value = this.value; updateCustomStockLivePreview();">
                                            <input type="text" 
                                                   class="form-control font-monospace" 
                                                   id="custom_tag_border" 
                                                   name="custom_tag_border" 
                                                   value="{{ old('custom_tag_border') }}" 
                                                   placeholder="#fb923c" 
                                                   style="font-size: 0.75rem;" 
                                                   oninput="syncPickerFromText('custom_tag_border', 'custom_tag_border_picker'); updateCustomStockLivePreview();">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- SECTION 2: BOUTON D'ACTION --}}
                            <div class="p-3 mb-3 rounded-3 border bg-white shadow-sm">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="fw-bold small text-dark d-flex align-items-center gap-1.5" style="font-size: 0.8rem;">
                                        <i class="fas fa-hand-pointer text-warning"></i> 2. Bouton d'Action
                                    </span>
                                    <span class="badge bg-light text-muted border" style="font-size: 0.68rem;">Bouton principal</span>
                                </div>

                                <div class="mb-2.5">
                                    <label for="custom_stock_button_text" class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.75rem;">
                                        Texte du Bouton :
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light text-muted"><i class="fas fa-pen"></i></span>
                                        <input type="text" 
                                               id="custom_stock_button_text" 
                                               name="custom_stock_button_text" 
                                               class="form-control" 
                                               value="{{ old('custom_stock_button_text') }}" 
                                               placeholder="Ex: Bientôt disponible, En arrivage, Réserver..."
                                               oninput="updateCustomStockLivePreview()">
                                    </div>
                                    <div class="form-text text-muted" style="font-size: 0.7rem;">
                                        Laissez vide pour utiliser le même libellé que le tag ci-dessus.
                                    </div>
                                </div>

                                <div class="row g-2 pt-1">
                                    <div class="col-12 col-sm-4">
                                        <label for="custom_btn_color" class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.72rem;">
                                            Couleur texte
                                        </label>
                                        <div class="input-group input-group-sm">
                                            <input type="color" 
                                                   class="form-control form-control-color p-0 border flex-shrink-0" 
                                                   id="custom_btn_color_picker" 
                                                   value="{{ old('custom_btn_color') && str_starts_with(old('custom_btn_color'), '#') && strlen(old('custom_btn_color')) === 7 ? old('custom_btn_color') : '#ffffff' }}" 
                                                   style="width: 34px; height: 31px; border-radius: 6px 0 0 6px;" 
                                                   title="Choisir la couleur du texte"
                                                   oninput="document.getElementById('custom_btn_color').value = this.value; updateCustomStockLivePreview();">
                                            <input type="text" 
                                                   class="form-control font-monospace text-uppercase" 
                                                   id="custom_btn_color" 
                                                   name="custom_btn_color" 
                                                   value="{{ old('custom_btn_color') }}" 
                                                   placeholder="#ffffff" 
                                                   style="font-size: 0.75rem;" 
                                                   oninput="syncPickerFromText('custom_btn_color', 'custom_btn_color_picker'); updateCustomStockLivePreview();">
                                        </div>
                                    </div>

                                    <div class="col-12 col-sm-4">
                                        <label for="custom_btn_bg" class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.72rem;">
                                            Couleur fond
                                        </label>
                                        <div class="input-group input-group-sm">
                                            <input type="color" 
                                                   class="form-control form-control-color p-0 border flex-shrink-0" 
                                                   id="custom_btn_bg_picker" 
                                                   value="{{ old('custom_btn_bg') && str_starts_with(old('custom_btn_bg'), '#') && strlen(old('custom_btn_bg')) === 7 ? old('custom_btn_bg') : '#d97706' }}" 
                                                   style="width: 34px; height: 31px; border-radius: 6px 0 0 6px;" 
                                                   title="Choisir la couleur de fond"
                                                   oninput="document.getElementById('custom_btn_bg').value = this.value; updateCustomStockLivePreview();">
                                            <input type="text" 
                                                   class="form-control font-monospace" 
                                                   id="custom_btn_bg" 
                                                   name="custom_btn_bg" 
                                                   value="{{ old('custom_btn_bg') }}" 
                                                   placeholder="#d97706" 
                                                   style="font-size: 0.75rem;" 
                                                   oninput="syncPickerFromText('custom_btn_bg', 'custom_btn_bg_picker'); updateCustomStockLivePreview();">
                                        </div>
                                    </div>

                                    <div class="col-12 col-sm-4">
                                        <label for="custom_btn_border" class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.72rem;">
                                            Bordure
                                        </label>
                                        <div class="input-group input-group-sm">
                                            <input type="color" 
                                                   class="form-control form-control-color p-0 border flex-shrink-0" 
                                                   id="custom_btn_border_picker" 
                                                   value="{{ old('custom_btn_border') && str_starts_with(old('custom_btn_border'), '#') && strlen(old('custom_btn_border')) === 7 ? old('custom_btn_border') : '#b45309' }}" 
                                                   style="width: 34px; height: 31px; border-radius: 6px 0 0 6px;" 
                                                   title="Choisir la couleur de bordure"
                                                   oninput="document.getElementById('custom_btn_border').value = this.value; updateCustomStockLivePreview();">
                                            <input type="text" 
                                                   class="form-control font-monospace" 
                                                   id="custom_btn_border" 
                                                   name="custom_btn_border" 
                                                   value="{{ old('custom_btn_border') }}" 
                                                   placeholder="#b45309" 
                                                   style="font-size: 0.75rem;" 
                                                   oninput="syncPickerFromText('custom_btn_border', 'custom_btn_border_picker'); updateCustomStockLivePreview();">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- SECTION 3: PALETTES RAPIDES (PRESETS) --}}
                            <div class="mb-3 p-2.5 rounded-3 border bg-light">
                                <div class="text-muted small fw-bold mb-1.5" style="font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.5px;">
                                    <i class="fas fa-palette me-1"></i> Palettes de style rapides :
                                </div>
                                <div class="d-flex flex-wrap gap-1.5">
                                    <button type="button" class="btn btn-xs btn-outline-warning text-dark bg-white py-1 px-2 fw-semibold" style="font-size: 0.72rem;" onclick="applyStockStylePreset('default')" title="Orange & Or">
                                        🟠 Orange & Or
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-info text-dark bg-white py-1 px-2 fw-semibold" style="font-size: 0.72rem;" onclick="applyStockStylePreset('blue')" title="Bleu Saphir">
                                        🔵 Bleu Saphir
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-success text-dark bg-white py-1 px-2 fw-semibold" style="font-size: 0.72rem;" onclick="applyStockStylePreset('emerald')" title="Vert Émeraude">
                                        🟢 Émeraude
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-primary text-dark bg-white py-1 px-2 fw-semibold" style="font-size: 0.72rem;" onclick="applyStockStylePreset('purple')" title="Violet">
                                        🟣 Violet
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-dark bg-white py-1 px-2 fw-semibold" style="font-size: 0.72rem;" onclick="applyStockStylePreset('dark')" title="Noir Élégant">
                                        ⚫ Noir Élégant
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary bg-white py-1 px-2 fw-semibold ms-auto" style="font-size: 0.72rem;" onclick="applyStockStylePreset('clear')" title="Réinitialiser aux couleurs par défaut">
                                        <i class="fas fa-undo me-1"></i> Réinitialiser
                                    </button>
                                </div>
                            </div>

                            {{-- SECTION 4: APERÇU BOUTIQUE EN DIRECT --}}
                            <div class="p-3 rounded-3 bg-light border shadow-xs">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="text-muted small fw-bold" style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px;">
                                        <i class="fas fa-eye me-1 text-primary"></i> Aperçu Boutique en Temps Réel
                                    </span>
                                    <span class="badge bg-white text-muted border" style="font-size: 0.65rem;">Mise à jour directe</span>
                                </div>
                                <div class="d-flex align-items-center gap-2 mb-2.5">
                                    <span class="small text-muted" style="font-size: 0.75rem;">Tag prix :</span>
                                    <span id="previewStockBadge" 
                                          class="badge rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1 transition-all" 
                                          style="background: rgba(249, 115, 22, 0.12); border: 0.08em solid #fb923c; color: #ea580c; font-size: 0.75rem; font-weight: 700;">
                                        <i class="fas fa-clock" id="previewStockTagIcon" style="font-size: 10px;"></i>
                                        <span id="previewStockTagText">{{ old('custom_stock_tag') ?: 'Bientôt disponible' }}</span>
                                    </span>
                                </div>
                                <div>
                                    <span class="small text-muted d-block mb-1" style="font-size: 0.75rem;">Bouton produit :</span>
                                    <button type="button" 
                                            id="previewStockBtn" 
                                            class="btn btn-sm w-100 py-2 fw-bold d-inline-flex align-items-center justify-content-center gap-1.5 transition-all shadow-sm" 
                                            style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 50%, #b45309 100%); color: #fff; border: 1px solid rgba(180, 83, 9, 0.5); border-radius: 8px; pointer-events: none;">
                                        <i class="fas fa-clock" id="previewStockBtnIcon" style="font-size: 11px;"></i>
                                        <span id="previewStockBtnText">{{ old('custom_stock_button_text') ?: (old('custom_stock_tag') ?: 'Bientôt disponible') }}</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Boutons d'Action -->
                <div class="product-form-card">
                    <button type="submit" class="btn-brand-primary w-100 py-2.5 justify-content-center shadow-sm">
                        <i class="fas fa-check-circle me-2"></i> Créer le produit
                    </button>
                    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary w-100 py-2 mt-2 rounded-pill text-center d-block text-decoration-none">
                        Annuler
                    </a>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
document.getElementById('btn-create-product-top')?.addEventListener('click', function(e) {
    const form = document.getElementById('productForm');
    if (form) {
        e.preventDefault();
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    }
});

let selectedFiles = [];
let primaryImageIndex = 0;
let createSortableInstance = null;

function handleMultipleImages(event) {
    const files = Array.from(event.target.files);
    selectedFiles = selectedFiles.concat(files);
    displayImages();
}

function displayImages() {
    const container = document.getElementById('imagePreviewContainer');
    if (!container) return;

    if (selectedFiles.length === 0) {
        container.innerHTML = `
            <div class="image-upload-box image-upload-box-add" id="box-add-image" onclick="document.getElementById('images').click()" title="Ajouter des photos">
                <i class="fas fa-cloud-upload-alt fs-3 text-muted mb-1.5"></i>
                <span class="small text-muted fw-semibold" style="font-size: 0.74rem;">Téléverser des photos</span>
                <span class="text-muted" style="font-size: 0.65rem;">JPEG, PNG, WEBP</span>
            </div>
        `;
        const countBadge = document.getElementById('createImageCountBadge');
        if (countBadge) countBadge.textContent = '0 photo(s)';
        if (typeof refreshVariantImagePickers === 'function') refreshVariantImagePickers();
        updateFileInput();
        return;
    }

    container.innerHTML = '';
    
    selectedFiles.forEach((file, index) => {
        const isPrimary = (index === primaryImageIndex);
        const reader = new FileReader();
        reader.onload = function(e) {
            const box = document.createElement('div');
            box.className = 'image-upload-box ' + (isPrimary ? 'is-primary-card' : '');
            box.id = 'create-box-img-' + index;
            box.setAttribute('data-file-index', index);
            box.innerHTML = `
                <div class="image-box-top-bar">
                    <div class="image-drag-handle" title="Glisser pour déplacer"><i class="fas fa-grip-vertical"></i></div>
                    <span class="image-order-pill">#${index + 1}</span>
                    <button type="button" class="image-remove-btn" onclick="removeImage(${index})" title="Supprimer">&times;</button>
                </div>
                <div class="image-box-img-wrap" title="Glisser pour réordonner">
                    <img src="${e.target.result}" alt="Photo ${index + 1}">
                </div>
                <div class="image-box-bottom-bar">
                    <button type="button" class="btn-make-primary ${isPrimary ? 'active' : ''}" onclick="selectCreatePrimary(${index})" title="${isPrimary ? 'Image principale' : 'Définir comme principale'}">
                        <i class="${isPrimary ? 'fas fa-star text-warning' : 'far fa-star'}"></i>
                        <span class="btn-primary-text">${isPrimary ? 'Principale' : 'Choisir'}</span>
                    </button>
                    <div class="image-reorder-arrows d-flex d-md-none">
                        <button type="button" class="btn-arrow-move" onclick="moveCreateImage(${index}, -1)" title="Gauche"><i class="fas fa-chevron-left"></i></button>
                        <button type="button" class="btn-arrow-move" onclick="moveCreateImage(${index}, 1)" title="Droite"><i class="fas fa-chevron-right"></i></button>
                    </div>
                </div>
            `;
            const addBox = document.getElementById('box-add-image');
            if (addBox) {
                container.insertBefore(box, addBox);
            } else {
                container.appendChild(box);
            }

            if (isPrimary) {
                const livePrev = document.getElementById('imagePaddingLivePreview');
                if (livePrev) livePrev.src = e.target.result;
            }
        };
        reader.readAsDataURL(file);
    });
    
    // Add upload button at the end
    const uploadBox = document.createElement('div');
    uploadBox.className = 'image-upload-box image-upload-box-add';
    uploadBox.id = 'box-add-image';
    uploadBox.onclick = () => document.getElementById('images').click();
    uploadBox.innerHTML = `
        <i class="fas fa-plus fs-3 text-muted mb-1.5"></i>
        <span class="small text-muted fw-semibold" style="font-size: 0.74rem;">Ajouter</span>
    `;
    container.appendChild(uploadBox);
    
    const countBadge = document.getElementById('createImageCountBadge');
    if (countBadge) countBadge.textContent = selectedFiles.length + ' photo(s)';
    if (typeof refreshVariantImagePickers === 'function') refreshVariantImagePickers();

    updateFileInput();
    initCreateSortable();
}

function selectCreatePrimary(index) {
    if (index < 0 || index >= selectedFiles.length) return;
    primaryImageIndex = index;
    const input = document.getElementById('primary_image_index');
    if (input) input.value = primaryImageIndex;
    displayImages();
}

function moveCreateImage(fromIndex, dir) {
    const toIndex = fromIndex + dir;
    if (toIndex < 0 || toIndex >= selectedFiles.length) return;

    const tmp = selectedFiles[fromIndex];
    selectedFiles[fromIndex] = selectedFiles[toIndex];
    selectedFiles[toIndex] = tmp;

    if (primaryImageIndex === fromIndex) {
        primaryImageIndex = toIndex;
    } else if (primaryImageIndex === toIndex) {
        primaryImageIndex = fromIndex;
    }

    displayImages();
}

function initCreateSortable() {
    const container = document.getElementById('imagePreviewContainer');
    if (!container || selectedFiles.length <= 1) return;

    if (typeof Sortable === 'undefined') return;

    if (createSortableInstance) {
        createSortableInstance.destroy();
    }

    createSortableInstance = new Sortable(container, {
        animation: 200,
        handle: '.image-drag-handle, .image-box-img-wrap',
        draggable: '.image-upload-box:not(.image-upload-box-add)',
        ghostClass: 'sortable-ghost',
        chosenClass: 'sortable-chosen',
        dragClass: 'sortable-drag',
        touchStartThreshold: 3,
        onEnd: function() {
            const newOrderFiles = [];
            const boxes = container.querySelectorAll('.image-upload-box:not(.image-upload-box-add)');
            let newPrimary = 0;
            boxes.forEach((box, newIdx) => {
                const oldIdx = parseInt(box.getAttribute('data-file-index'), 10);
                if (!isNaN(oldIdx) && selectedFiles[oldIdx]) {
                    newOrderFiles.push(selectedFiles[oldIdx]);
                    if (oldIdx === primaryImageIndex) {
                        newPrimary = newIdx;
                    }
                }
            });
            selectedFiles = newOrderFiles;
            primaryImageIndex = newPrimary;
            displayImages();
        }
    });
}

function removeImage(index) {
    selectedFiles.splice(index, 1);
    if (primaryImageIndex >= selectedFiles.length) {
        primaryImageIndex = Math.max(0, selectedFiles.length - 1);
    }
    displayImages();
}

function updateFileInput() {
    const dataTransfer = new DataTransfer();
    selectedFiles.forEach(file => dataTransfer.items.add(file));
    const input = document.getElementById('images');
    if (input) input.files = dataTransfer.files;
    const primInput = document.getElementById('primary_image_index');
    if (primInput) primInput.value = primaryImageIndex;
}

// SKU Auto-Generation
function generateSKU() {
    const name = document.getElementById('name')?.value || '';
    const checkedPrimary = document.querySelector('input[name="category_id"]:checked');
    const primaryCatId = checkedPrimary ? checkedPrimary.value : (document.querySelector('input[name="category_ids[]"]:checked')?.value || null);
    let categoryPrefix = 'PROD';
    
    if (primaryCatId) {
        const cb = document.getElementById('cat_cb_' + primaryCatId);
        const categoryName = cb ? (cb.getAttribute('data-name') || cb.getAttribute('data-breadcrumb') || '') : '';
        const words = categoryName.split(/[\s\->]+/).filter(w => w.length > 0);
        if (words.length >= 2) {
            categoryPrefix = (words[0].substring(0, 2) + words[1].substring(0, 2)).toUpperCase();
        } else if (words.length === 1) {
            categoryPrefix = words[0].substring(0, 4).toUpperCase();
        }
    } else if (name) {
        const words = name.split(/\s+/).filter(w => w.length > 0);
        if (words.length >= 2) {
            categoryPrefix = (words[0].substring(0, 2) + words[1].substring(0, 2)).toUpperCase();
        } else if (words.length === 1) {
            categoryPrefix = words[0].substring(0, 4).toUpperCase();
        }
    }
    
    const randomNum = Math.floor(Math.random() * 90000) + 10000;
    const timestamp = Date.now().toString().slice(-4);
    const sku = `${categoryPrefix}-${timestamp}${randomNum}`.substring(0, 16);
    
    const skuInput = document.getElementById('sku');
    if (skuInput) {
        skuInput.value = sku;
        skuInput.style.backgroundColor = '#ecfdf5';
        setTimeout(() => {
            skuInput.style.backgroundColor = '';
        }, 600);
    }
}

// Live Pricing & Profit Calculation
function updatePricingAndProfit() {
    const price = parseFloat(document.getElementById('price').value) || 0;
    const oldPrice = parseFloat(document.getElementById('old_price').value) || 0;
    const cost = parseFloat(document.getElementById('cost_price').value) || 0;
    
    // 1. Promo Badge live preview
    const promoBox = document.getElementById('promoBadgeBox');
    const warningBox = document.getElementById('promoWarningBox');
    
    if (oldPrice > 0 && price > 0) {
        if (oldPrice > price) {
            const savings = oldPrice - price;
            const discountPercent = Math.round((savings / oldPrice) * 100);
            document.getElementById('promoPercentVal').textContent = '-' + discountPercent + '%';
            document.getElementById('promoSavingsVal').textContent = 'Économie: ' + savings.toFixed(2) + ' {{ setting("currency_symbol", "MAD") }}';
            promoBox.classList.remove('d-none');
            promoBox.classList.add('d-flex');
            warningBox.classList.add('d-none');
        } else {
            promoBox.classList.add('d-none');
            promoBox.classList.remove('d-flex');
            warningBox.classList.remove('d-none');
        }
    } else {
        promoBox.classList.add('d-none');
        promoBox.classList.remove('d-flex');
        warningBox.classList.add('d-none');
    }

    // 2. Profit margin calculation
    const profitBox = document.getElementById('profitCalcBox');
    if (price > 0 && cost > 0) {
        const profit = price - cost;
        const margin = ((profit / price) * 100).toFixed(1);
        
        profitBox.style.display = 'block';
        document.getElementById('profitMarginVal').textContent = margin + '%';
        document.getElementById('profitMarginVal').className = profit >= 0 ? 'fw-bold text-success' : 'fw-bold text-danger';
        document.getElementById('profitAmountVal').textContent = profit.toFixed(2) + ' {{ setting("currency_symbol", "MAD") }}';
    } else {
        profitBox.style.display = 'none';
    }
}
window.updateProfitCalc = updatePricingAndProfit;

document.addEventListener('DOMContentLoaded', function() {
    const skuField = document.getElementById('sku');
    if (!skuField.value) {
        generateSKU();
    }
    
    let nameTimeout;
    document.getElementById('name').addEventListener('input', function() {
        clearTimeout(nameTimeout);
        nameTimeout = setTimeout(() => {
            if (!document.getElementById('sku').value && this.value.length > 3) {
                generateSKU();
            }
        }, 800);
    });

    updateProfitCalc();

    // Multi-category selector management
    (function() {
        const filterInput = document.getElementById('categoryFilterInput');
        const clearBtn = document.getElementById('btnClearCatFilter');
        const items = document.querySelectorAll('.category-item');
        const checkboxes = document.querySelectorAll('.category-checkbox');
        const primaryRadios = document.querySelectorAll('.category-primary-radio');
        const chipsContainer = document.getElementById('selectedCategoryChips');
        const countSpan = document.getElementById('selectedCatCount');
        const deselectAllBtn = document.getElementById('btnDeselectAllCategories');

        // 1. Live Filter
        if (filterInput) {
            filterInput.addEventListener('input', function() {
                const query = this.value.trim().toLowerCase();
                if (clearBtn) clearBtn.style.display = query.length > 0 ? 'inline-block' : 'none';
                items.forEach(item => {
                    const name = item.getAttribute('data-name') || '';
                    item.style.display = name.includes(query) ? 'flex' : 'none';
                });
            });

            if (clearBtn) {
                clearBtn.addEventListener('click', function() {
                    filterInput.value = '';
                    clearBtn.style.display = 'none';
                    items.forEach(item => item.style.display = 'flex');
                    filterInput.focus();
                });
            }
        }

        // 2. Render chips & sync state
        function updateSelectedChips() {
            const checkedBoxes = Array.from(checkboxes).filter(cb => cb.checked);
            if (countSpan) countSpan.textContent = checkedBoxes.length;

            let checkedRadio = Array.from(primaryRadios).find(r => r.checked);
            if (checkedBoxes.length > 0 && (!checkedRadio || !document.getElementById('cat_cb_' + checkedRadio.value)?.checked)) {
                const firstRadio = document.getElementById('cat_primary_' + checkedBoxes[0].value);
                if (firstRadio) {
                    firstRadio.checked = true;
                    checkedRadio = firstRadio;
                }
            } else if (checkedBoxes.length === 0 && checkedRadio) {
                checkedRadio.checked = false;
                checkedRadio = null;
            }

            primaryRadios.forEach(r => {
                const label = r.closest('.radio-label');
                const star = label ? label.querySelector('.fa-star') : null;
                const text = label ? label.querySelector('.primary-text') : null;
                if (r.checked) {
                    if (label) label.className = 'badge bg-primary text-white small cursor-pointer py-1 px-2 radio-label';
                    if (star) star.className = 'fas fa-star text-warning me-1';
                    if (text) text.textContent = 'Principale';
                } else {
                    if (label) label.className = 'badge bg-light text-muted border small cursor-pointer py-1 px-2 radio-label';
                    if (star) star.className = 'fas fa-star text-muted me-1';
                    if (text) text.textContent = 'Définir princ.';
                }
            });

            if (!chipsContainer) return;

            if (checkedBoxes.length === 0) {
                chipsContainer.innerHTML = '<span class="text-muted small fst-italic py-1 px-2 no-cat-placeholder">Aucune catégorie sélectionnée</span>';
                return;
            }

            const primaryVal = checkedRadio ? checkedRadio.value : (checkedBoxes[0] ? checkedBoxes[0].value : null);
            let chipsHtml = '';
            checkedBoxes.forEach(cb => {
                const isPrim = cb.value === primaryVal;
                const catName = cb.getAttribute('data-name') || cb.value;
                const catBreadcrumb = cb.getAttribute('data-breadcrumb') || catName;
                chipsHtml += `
                    <span class="badge ${isPrim ? 'bg-primary' : 'bg-secondary'} d-inline-flex align-items-center gap-1 py-1 px-2 selected-chip" data-id="${cb.value}" title="${catBreadcrumb}">
                        ${isPrim ? '<i class="fas fa-star text-warning" title="Catégorie Principale"></i>' : ''}
                        <span class="text-truncate" style="max-width: 180px;">${catName}</span>
                        <button type="button" class="btn-close btn-close-white btn-sm ms-1 uncheck-cat-btn" data-id="${cb.value}" style="font-size: 0.65rem;" aria-label="Supprimer"></button>
                    </span>
                `;
            });
            chipsContainer.innerHTML = chipsHtml;
        }

        // 3. Checkbox events
        checkboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                if (this.checked) {
                    const currentlyChecked = Array.from(checkboxes).filter(c => c.checked);
                    if (currentlyChecked.length === 1) {
                        const r = document.getElementById('cat_primary_' + this.value);
                        if (r) r.checked = true;
                    }
                } else {
                    const r = document.getElementById('cat_primary_' + this.value);
                    if (r && r.checked) {
                        r.checked = false;
                        const remaining = Array.from(checkboxes).filter(c => c.checked);
                        if (remaining.length > 0) {
                            const nextR = document.getElementById('cat_primary_' + remaining[0].value);
                            if (nextR) nextR.checked = true;
                        }
                    }
                }
                updateSelectedChips();
                generateSKU();
            });
        });

        // 4. Primary radio changes
        primaryRadios.forEach(radio => {
            radio.addEventListener('change', function() {
                const cb = document.getElementById('cat_cb_' + this.value);
                if (cb && !cb.checked) {
                    cb.checked = true;
                }
                updateSelectedChips();
                generateSKU();
            });
        });

        // 5. Remove chip button
        chipsContainer.addEventListener('click', function(e) {
            const btn = e.target.closest('.uncheck-cat-btn');
            if (btn) {
                const catId = btn.getAttribute('data-id');
                const cb = document.getElementById('cat_cb_' + catId);
                if (cb) {
                    cb.checked = false;
                    cb.dispatchEvent(new Event('change'));
                }
            }
        });

        // 6. Deselect all
        if (deselectAllBtn) {
            deselectAllBtn.addEventListener('click', function() {
                checkboxes.forEach(cb => cb.checked = false);
                primaryRadios.forEach(r => r.checked = false);
                updateSelectedChips();
                generateSKU();
            });
        }

        updateSelectedChips();
    })();
});

/* ==========================================================================
   PRODUCT VARIATIONS MANAGEMENT
   ========================================================================== */
let variantIndex = 0;

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.innerText = text;
    return div.innerHTML;
}

function toggleVariationsSection(enable) {
    const container = document.getElementById('variationsContainer');
    const notice = document.getElementById('stockVariantNotice');
    const mainStock = document.getElementById('stock');
    if (!container) return;
    container.style.display = enable ? 'block' : 'none';
    if (notice) notice.style.display = enable ? 'inline-block' : 'none';
    if (mainStock) {
        if (enable) {
            mainStock.setAttribute('readonly', 'readonly');
            mainStock.classList.add('bg-light');
        } else {
            mainStock.removeAttribute('readonly');
            mainStock.classList.remove('bg-light');
        }
    }
    if (enable) {
        const cardsContainer = document.getElementById('variantsCardsContainer');
        if (cardsContainer && cardsContainer.children.length === 0) {
            addVariantRow();
        }
    }
    recalculateVariantSummary();
}

function updateVariantTitlePreview(input, cardId) {
    const card = document.getElementById(cardId);
    if (!card) return;
    const preview = card.querySelector('.variant-title-preview');
    if (preview) {
        preview.textContent = input.value ? `— ${input.value}` : '';
    }
}

function addVariantRow(data = {}) {
    const container = document.getElementById('variantsCardsContainer');
    if (!container) return;

    const rowId = 'variant_card_' + variantIndex;
    const defaultPrice = (data.price !== undefined && data.price !== '') ? data.price : (document.getElementById('price') ? document.getElementById('price').value : '');
    const defaultCost = (data.cost_price !== undefined && data.cost_price !== '') ? data.cost_price : (document.getElementById('cost_price') ? document.getElementById('cost_price').value : '');
    const defaultStock = (data.stock !== undefined && data.stock !== '') ? data.stock : '10';
    const defaultMinStock = (data.min_stock !== undefined && data.min_stock !== '') ? data.min_stock : '5';
    const defaultName = data.name || '';
    const defaultSku = data.sku || '';
    const variantDbId = data.id || '';

    const card = document.createElement('div');
    card.id = rowId;
    card.className = 'variant-card shadow-2xs';
    card.innerHTML = `
        <div class="variant-card-header">
            <div class="d-flex align-items-center gap-2">
                <span class="variant-card-badge">
                    <i class="fas fa-layer-group me-1"></i> Variante <span class="variant-num-label">#${container.children.length + 1}</span>
                </span>
                <span class="variant-title-preview fw-bold text-dark small">${escapeHtml(defaultName ? '— ' + defaultName : '')}</span>
            </div>
            <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1.5" onclick="removeVariantRow('${rowId}')" title="Supprimer cette variante">
                <i class="fas fa-trash-alt"></i>
                <span class="d-none d-sm-inline" style="font-size: 0.76rem;">Supprimer</span>
            </button>
        </div>

        ${variantDbId ? `<input type="hidden" name="variants[${variantIndex}][id]" value="${variantDbId}">` : ''}

        <!-- Ligne 1 : Nom, SKU et Prix de vente -->
        <div class="row g-3 mb-3">
            <div class="col-12 col-md-5">
                <label class="form-label">
                    <span>Nom de la déclinaison <span class="text-danger">*</span></span>
                    <span class="text-muted fw-normal" style="font-size: 0.72rem;">(ex: Petit, Grand, Laiton...)</span>
                </label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-tag"></i></span>
                    <input type="text" 
                           name="variants[${variantIndex}][name]" 
                           class="form-control fw-bold text-dark variant-name-input" 
                           placeholder="ex: Grand modèle" 
                           value="${escapeHtml(defaultName)}" 
                           required 
                           oninput="updateVariantTitlePreview(this, '${rowId}'); recalculateVariantSummary()">
                </div>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label">
                    <span>SKU spécifique</span>
                    <span class="text-muted fw-normal" style="font-size: 0.72rem;">(optionnel)</span>
                </label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                    <input type="text" 
                           name="variants[${variantIndex}][sku]" 
                           class="form-control font-monospace text-uppercase" 
                           placeholder="ex: SDCARD-512" 
                           value="${escapeHtml(defaultSku)}">
                </div>
            </div>

            <div class="col-12 col-sm-6 col-md-4">
                <label class="form-label">
                    <span>Prix de vente TTC <span class="text-danger">*</span></span>
                </label>
                <div class="input-group">
                    <input type="number" 
                           step="0.01" 
                           min="0" 
                           name="variants[${variantIndex}][price]" 
                           class="form-control fw-bold text-primary variant-price-input" 
                           placeholder="0.00" 
                           value="${defaultPrice}" 
                           required 
                           oninput="recalculateVariantSummary()">
                    <span class="input-group-text fw-bold text-dark">DH</span>
                </div>
            </div>
        </div>

                <!-- Image de la variante -->
        <div class="variant-image-picker" data-variant-index="${variantIndex}">
            <label class="form-label">
                <span>Image de la déclinaison</span>
                <span class="text-muted fw-normal" style="font-size: 0.72rem;">(optionnel, choisie parmi les photos du produit)</span>
            </label>
            <input type="hidden" name="variants[${variantIndex}][image]" value="${escapeHtml(data.image || '')}">
            <div class="vip-grid"></div>
        </div>

        <!-- Ligne 2 : Prix d'achat, Stock disponible et Seuil d'alerte -->
        <div class="row g-3">
            <div class="d-none col-12 col-sm-4 col-md-4">
                <label class="form-label">
                    <span>Prix de revient / d'achat</span>
                    <span class="text-muted fw-normal" style="font-size: 0.72rem;">(HT)</span>
                </label>
                <div class="input-group">
                    <input type="number" 
                           step="0.01" 
                           min="0" 
                           name="variants[${variantIndex}][cost_price]" 
                           class="form-control" 
                           placeholder="0.00" 
                           value="${defaultCost}">
                    <span class="input-group-text">DH</span>
                </div>
            </div>

            <div class="col-12 col-sm-4 col-md-4">
                <label class="form-label">
                    <span>Stock disponible <span class="text-danger">*</span></span>
                </label>
                <div class="input-group">
                    <span class="input-group-text bg-success-subtle text-success border-success-subtle"><i class="fas fa-boxes"></i></span>
                    <input type="number" 
                           min="0" 
                           name="variants[${variantIndex}][stock]" 
                           class="form-control fw-bold variant-stock-input" 
                           placeholder="0" 
                           value="${defaultStock}" 
                           required 
                           oninput="recalculateVariantSummary()">
                </div>
            </div>

            <div class="col-12 col-sm-4 col-md-4">
                <label class="form-label">
                    <span>Seuil d'alerte stock</span>
                    <span class="text-muted fw-normal" style="font-size: 0.72rem;">(min)</span>
                </label>
                <div class="input-group">
                    <span class="input-group-text bg-warning-subtle text-warning border-warning-subtle"><i class="fas fa-bell"></i></span>
                    <input type="number" 
                           min="0" 
                           name="variants[${variantIndex}][min_stock]" 
                           class="form-control" 
                           placeholder="5" 
                           value="${defaultMinStock}">
                </div>
            </div>
        </div>
    `;

    container.appendChild(card);
    variantIndex++;
    recalculateVariantSummary();
    refreshVariantImagePickers();
}

// ---- Variant image picker ----
function getVariantImageOptions() {
    window.__vipUrls = window.__vipUrls || new WeakMap();
    return (typeof selectedFiles !== 'undefined' ? selectedFiles : []).map((file, i) => {
        if (!window.__vipUrls.has(file)) window.__vipUrls.set(file, URL.createObjectURL(file));
        return { value: 'new:' + i, url: window.__vipUrls.get(file), key: file.name + '|' + file.size + '|' + file.lastModified };
    });
}
function refreshVariantImagePickers() {
    const options = getVariantImageOptions();
    document.querySelectorAll('.variant-image-picker').forEach(picker => {
        const input = picker.querySelector('input[type="hidden"]');
        const grid = picker.querySelector('.vip-grid');
        if (!input || !grid) return;
        if (input.dataset.fileKey) {
            const m = options.find(o => o.key === input.dataset.fileKey);
            input.value = m ? m.value : '';
            if (!m) delete input.dataset.fileKey;
        }
        if (input.value && !options.some(o => o.value === input.value)) input.value = '';
        grid.innerHTML = '';
        if (!options.length) {
            grid.innerHTML = '<span class="vip-empty">Ajoutez des photos dans la galerie pour pouvoir en choisir une.</span>';
            return;
        }
        const mk = (value, html, title) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'vip-tile' + (input.value === value ? ' is-selected' : '');
            b.title = title;
            b.setAttribute('aria-pressed', input.value === value ? 'true' : 'false');
            b.innerHTML = html;
            b.addEventListener('click', () => { input.value = value; const o = options.find(x => x.value === value); if (o && o.key) input.dataset.fileKey = o.key; else delete input.dataset.fileKey; refreshVariantImagePickers(); });
            grid.appendChild(b);
        };
        mk('', '<span>Aucune</span>', 'Aucune image spécifique');
        options.forEach((o, i) => mk(o.value, '<img src="' + o.url + '" alt="Photo ' + (i + 1) + '" loading="lazy">', 'Photo ' + (i + 1)));
    });
}
document.addEventListener('DOMContentLoaded', refreshVariantImagePickers);

function removeVariantRow(rowId) {
    const row = document.getElementById(rowId);
    if (row) {
        row.remove();
        recalculateVariantSummary();
    }
}

function recalculateVariantSummary() {
    const toggle = document.getElementById('hasVariantsToggle');
    if (!toggle || !toggle.checked) return;

    const container = document.getElementById('variantsCardsContainer');
    if (!container) return;

    const cards = container.querySelectorAll('.variant-card');
    let totalStock = 0;
    cards.forEach((card, idx) => {
        const numLabel = card.querySelector('.variant-num-label');
        if (numLabel) {
            numLabel.textContent = '#' + (idx + 1);
        }
        const stockInput = card.querySelector('.variant-stock-input');
        if (stockInput) {
            totalStock += parseInt(stockInput.value, 10) || 0;
        }
    });

    const countEl = document.getElementById('variantCount');
    const totalStockEl = document.getElementById('variantTotalStock');
    if (countEl) countEl.textContent = cards.length;
    if (totalStockEl) totalStockEl.textContent = totalStock;

    const mainStockInput = document.getElementById('stock');
    if (mainStockInput) {
        mainStockInput.value = totalStock;
    }
}

function initImagePaddingControl() {
    const range = document.getElementById('image_padding_range');
    const input = document.getElementById('image_padding_input');
    const badge = document.getElementById('imagePaddingBadge');
    const preview = document.getElementById('imagePaddingLivePreview');
    const label = document.getElementById('previewPaddingLabel');
    const sliderText = document.getElementById('sliderValueText');
    if (!range || !input) return;

    function applyPadding(val, fromRange = false) {
        val = (val || '').trim();
        let cssVal = val;
        if (cssVal && !isNaN(cssVal)) {
            cssVal = cssVal + '%';
        }
        if (!cssVal || cssVal === '0' || cssVal === '0%' || cssVal === '0px') {
            cssVal = '';
        }

        if (preview) {
            preview.style.padding = cssVal || '0';
        }
        if (badge) {
            badge.textContent = cssVal || '0%';
        }
        if (label) {
            label.textContent = cssVal || '0%';
        }

        if (fromRange) {
            input.value = val === '0' ? '' : val + '%';
            if (sliderText) sliderText.textContent = val + '%';
        } else {
            const num = parseInt(val, 10);
            if (!isNaN(num) && val.includes('%')) {
                range.value = Math.min(35, Math.max(0, num));
                if (sliderText) sliderText.textContent = range.value + '%';
            } else if (cssVal === '') {
                range.value = 0;
                if (sliderText) sliderText.textContent = '0%';
            } else if (!isNaN(num)) {
                range.value = Math.min(35, Math.max(0, num));
                if (sliderText) sliderText.textContent = range.value + '%';
            }
        }
    }

    range.addEventListener('input', function() {
        applyPadding(this.value, true);
    });

    input.addEventListener('input', function() {
        applyPadding(this.value, false);
    });

    document.querySelectorAll('.img-pad-preset').forEach(btn => {
        btn.addEventListener('click', function() {
            const v = this.getAttribute('data-val');
            input.value = v === '0%' ? '' : v;
            const num = parseInt(v, 10) || 0;
            range.value = num;
            applyPadding(input.value, false);
        });
    });

    window.resetImagePadding = function() {
        input.value = '';
        range.value = 0;
        applyPadding('', false);
    };
}

document.addEventListener('DOMContentLoaded', function() {
    initImagePaddingControl();
    const serverVariants = {!! json_encode(old('variants', [])) !!};
    if (Array.isArray(serverVariants) && serverVariants.length > 0) {
        serverVariants.forEach(v => addVariantRow(v));
        const toggle = document.getElementById('hasVariantsToggle');
        if (toggle) {
            toggle.checked = true;
            toggleVariationsSection(true);
        }
    }
});

window.toggleCustomStockTag = function(val) {
    const container = document.getElementById('customStockTagContainer');
    if (!container) return;
    if (val === 'standard') {
        container.style.display = 'none';
    } else {
        container.style.display = 'block';
        updateCustomStockLivePreview();
    }
};

window.syncPickerFromText = function(textId, pickerId) {
    const textVal = document.getElementById(textId)?.value.trim() || '';
    const picker = document.getElementById(pickerId);
    if (picker && textVal.startsWith('#') && (textVal.length === 7 || textVal.length === 4)) {
        if (textVal.length === 7) {
            picker.value = textVal;
        }
    }
};

window.applyStockStylePreset = function(preset) {
    const presets = {
        'default': {
            tagColor: '#ea580c', tagBg: '#fff7ed', tagBorder: '#fb923c',
            btnColor: '#ffffff', btnBg: 'linear-gradient(135deg, #f59e0b 0%, #d97706 50%, #b45309 100%)', btnBorder: '#b45309'
        },
        'blue': {
            tagColor: '#0284c7', tagBg: '#f0f9ff', tagBorder: '#38bdf8',
            btnColor: '#ffffff', btnBg: 'linear-gradient(135deg, #0284c7 0%, #0369a1 100%)', btnBorder: '#0284c7'
        },
        'emerald': {
            tagColor: '#059669', tagBg: '#ecfdf5', tagBorder: '#34d399',
            btnColor: '#ffffff', btnBg: 'linear-gradient(135deg, #059669 0%, #047857 100%)', btnBorder: '#059669'
        },
        'purple': {
            tagColor: '#7c3aed', tagBg: '#f5f3ff', tagBorder: '#a78bfa',
            btnColor: '#ffffff', btnBg: 'linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%)', btnBorder: '#7c3aed'
        },
        'dark': {
            tagColor: '#1e293b', tagBg: '#f1f5f9', tagBorder: '#94a3b8',
            btnColor: '#ffffff', btnBg: 'linear-gradient(135deg, #1e293b 0%, #0f172a 100%)', btnBorder: '#020617'
        },
        'clear': {
            tagColor: '', tagBg: '', tagBorder: '',
            btnColor: '', btnBg: '', btnBorder: ''
        }
    };

    const p = presets[preset];
    if (!p) return;

    const fields = [
        ['custom_tag_color', p.tagColor],
        ['custom_tag_bg', p.tagBg],
        ['custom_tag_border', p.tagBorder],
        ['custom_btn_color', p.btnColor],
        ['custom_btn_bg', p.btnBg],
        ['custom_btn_border', p.btnBorder]
    ];

    fields.forEach(([id, val]) => {
        const textInput = document.getElementById(id);
        const pickerInput = document.getElementById(id + '_picker');
        if (textInput) textInput.value = val;
        if (pickerInput && val.startsWith('#') && val.length === 7) {
            pickerInput.value = val;
        }
    });

    updateCustomStockLivePreview();
};

window.updateCustomStockLivePreview = function() {
    const statusVal = document.getElementById('availability_status')?.value || 'coming_soon';
    const defaultTagText = (statusVal === 'preorder') ? 'Précommande' : 'Bientôt disponible';

    const tagTextInput = document.getElementById('custom_stock_tag');
    const btnTextInput = document.getElementById('custom_stock_button_text');

    const tagText = (tagTextInput && tagTextInput.value.trim()) ? tagTextInput.value.trim() : defaultTagText;
    const btnText = (btnTextInput && btnTextInput.value.trim()) ? btnTextInput.value.trim() : tagText;

    const tagEl = document.getElementById('previewStockTagText');
    const tagIconEl = document.getElementById('previewStockTagIcon');
    const tagBadgeEl = document.getElementById('previewStockBadge');

    const btnEl = document.getElementById('previewStockBtnText');
    const btnIconEl = document.getElementById('previewStockBtnIcon');
    const btnBadgeEl = document.getElementById('previewStockBtn');

    if (tagEl) tagEl.textContent = tagText;
    if (btnEl) btnEl.textContent = btnText;

    // Tag colors
    const tagColor = document.getElementById('custom_tag_color')?.value.trim();
    const tagBg = document.getElementById('custom_tag_bg')?.value.trim();
    const tagBorder = document.getElementById('custom_tag_border')?.value.trim();

    if (tagBadgeEl) {
        tagBadgeEl.style.color = tagColor || '#ea580c';
        tagBadgeEl.style.backgroundColor = tagBg || 'rgba(249, 115, 22, 0.12)';
        tagBadgeEl.style.border = tagBorder ? `0.08em solid ${tagBorder}` : '0.08em solid #fb923c';
    }
    if (tagIconEl) {
        tagIconEl.style.color = tagColor || '#ea580c';
    }

    // Button colors
    const btnColor = document.getElementById('custom_btn_color')?.value.trim();
    const btnBg = document.getElementById('custom_btn_bg')?.value.trim();
    const btnBorder = document.getElementById('custom_btn_border')?.value.trim();

    if (btnBadgeEl) {
        btnBadgeEl.style.color = btnColor || '#ffffff';
        btnBadgeEl.style.background = btnBg || 'linear-gradient(135deg, #f59e0b 0%, #d97706 50%, #b45309 100%)';
        btnBadgeEl.style.borderColor = btnBorder || 'rgba(180, 83, 9, 0.5)';
    }
    if (btnIconEl) {
        btnIconEl.style.color = btnColor || '#ffffff';
    }
};

window.updateCustomTagPreview = function(val) {
    updateCustomStockLivePreview();
};
</script>
@endpush
