@extends('layouts.app')

@section('title', $isEdit ? 'Modifier l\'article' : 'Nouvel article')

@section('content')
<div class="art-form-page">
    {{-- Top Header Bar --}}
    <div class="art-form-topbar">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <a href="{{ route('articles.index') }}" class="art-top-btn art-top-btn-light flex-shrink-0">
                <i class="fas fa-arrow-left"></i>
                <span>Retour</span>
            </a>
            <div class="min-w-0">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h1 class="h4 fw-bold text-dark mb-0 text-truncate">
                        {{ $isEdit ? 'Modifier l\'article' : 'Créer un nouvel article' }}
                    </h1>
                    @if($isEdit)
                        <span class="badge rounded-pill {{ $article->is_published ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning border border-warning-subtle' }}" style="font-size: 0.72rem; padding: 5px 12px;">
                            {{ $article->is_published ? 'Publié' : 'Brouillon' }}
                        </span>
                    @endif
                </div>
                @if($isEdit)
                    <div class="small text-muted text-truncate mt-1" style="max-width: 520px;">{{ $article->title }}</div>
                @else
                    <div class="small text-muted mt-1">Rédigez, optimisez le SEO et publiez sur votre boutique.</div>
                @endif
            </div>
        </div>

        <div class="art-topbar-actions flex-shrink-0">
            @if($isEdit)
                <a href="{{ route('articles.public.show', $article->slug) }}{{ $article->is_published ? '' : '?preview=1' }}"
                   target="_blank"
                   class="art-top-btn art-top-btn-outline">
                    <i class="fas fa-external-link-alt"></i>
                    <span>Prévisualiser</span>
                </a>
            @endif
            <button type="submit" form="articleForm" class="art-top-btn art-top-btn-primary">
                <i class="fas fa-save"></i>
                <span>{{ $isEdit ? 'Enregistrer' : 'Publier l\'article' }}</span>
            </button>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger rounded-3 border-0 shadow-sm mb-4">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $isEdit ? route('articles.update', $article, false) : route('articles.store', [], false) }}"
          method="POST"
          enctype="multipart/form-data"
          id="articleForm">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        <div class="row art-form-grid align-items-start">
            {{-- Left Column: Main Content & WYSIWYG --}}
            <div class="col-lg-8 art-form-main-col">
                <div class="card art-form-card">
                    <div class="card-body">
                        <div class="art-field-block">
                            <label class="art-label fw-bold text-dark">Titre de l'article <span class="text-danger">*</span></label>
                            <input type="text"
                                   name="title"
                                   id="artTitle"
                                   class="form-control form-control-lg fw-semibold art-field"
                                   value="{{ old('title', $article->title) }}"
                                   placeholder="Ex: Guide complet pour choisir sa caméra Sony Alpha en 2026"
                                   required>
                        </div>

                        <div class="row g-3 art-field-block align-items-start">
                            <div class="col-md-7">
                                <label class="art-label">URL / Slug SEO</label>
                                <div class="input-group art-input-group">
                                    <span class="input-group-text bg-light text-muted small">/articles/</span>
                                    <input type="text"
                                           name="slug"
                                           id="artSlug"
                                           class="form-control font-monospace art-field"
                                           value="{{ old('slug', $article->slug) }}"
                                           placeholder="genere-automatiquement-si-vide">
                                </div>
                            </div>
                            <div class="col-md-5">
                                <label class="art-label">Catégorie</label>
                                <div class="art-inline-row">
                                    <select name="category" id="artCategorySelect" class="form-select art-field flex-grow-1">
                                        <option value="">— Aucune catégorie —</option>
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat }}" {{ old('category', $article->category) === $cat ? 'selected' : '' }}>
                                                {{ $cat }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="button"
                                            class="art-inline-btn"
                                            onclick="toggleNewArticleCategoryBox()"
                                            title="Créer une nouvelle catégorie">
                                        <i class="fas fa-plus"></i>
                                        <span>Nouvelle</span>
                                    </button>
                                </div>
                                <div id="newArticleCategoryBox" class="mt-2 d-none">
                                    <div class="art-inline-row">
                                        <input type="text"
                                               id="newArticleCategoryInput"
                                               class="form-control art-field flex-grow-1"
                                               placeholder="Nom de la catégorie...">
                                        <button type="button"
                                                class="art-inline-btn art-inline-btn-red"
                                                id="newArticleCategorySaveBtn"
                                                onclick="createArticleCategoryInline()">
                                            Ajouter
                                        </button>
                                        <button type="button"
                                                class="art-inline-btn"
                                                onclick="toggleNewArticleCategoryBox()"
                                                title="Annuler">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="art-field-block">
                            <label class="art-label">Résumé / Introduction (Excerpt)</label>
                            <textarea name="excerpt"
                                      id="artExcerpt"
                                      rows="2"
                                      class="form-control art-field"
                                      placeholder="Court résumé affiché sur la liste des articles et utilisé pour le partage social...">{{ old('excerpt', $article->excerpt) }}</textarea>
                        </div>

                        {{-- Smart Visual WYSIWYG + HTML Editor --}}
                        <div>
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
                                <label class="form-label fw-bold text-dark mb-0 d-flex align-items-center gap-2 flex-wrap">
                                    <span>Contenu de l'article <span class="text-danger">*</span></span>
                                    <span class="badge bg-light text-muted border fw-normal" id="artWordCount" style="padding: 5px 11px;">0 mots · ~1 min</span>
                                </label>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <button type="button" class="art-tb-pill" data-bs-toggle="modal" data-bs-target="#articleAiPromptModal" title="Obtenir le prompt et modèle HTML pour IA">
                                        <i class="fas fa-robot text-primary"></i>
                                        <span>Prompt AI</span>
                                    </button>
                                    <div class="art-mode-switch" role="group">
                                        <button type="button" class="art-mode-btn is-active" id="btnModeVisual" onclick="setEditorMode('visual')">
                                            <i class="fas fa-eye"></i>
                                            <span>Visuel</span>
                                        </button>
                                        <button type="button" class="art-mode-btn" id="btnModeHtml" onclick="setEditorMode('html')">
                                            <i class="fas fa-code"></i>
                                            <span>HTML</span>
                                        </button>
                                    </div>
                                    <button type="button" class="art-tb-btn" id="btnEditorFullscreen" onclick="toggleEditorFullscreen()" title="Plein écran">
                                        <i class="fas fa-expand"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="art-editor-shell" id="artEditorShell">
                                {{-- Smart Toolbar --}}
                                <div class="art-editor-toolbar" id="editorToolbar">
                                    <button type="button" class="art-tb-btn" onclick="execFormat('undo')" title="Annuler (Ctrl+Z)"><i class="fas fa-undo"></i></button>
                                    <button type="button" class="art-tb-btn" onclick="execFormat('redo')" title="Rétablir (Ctrl+Y)"><i class="fas fa-redo"></i></button>
                                    <span class="art-tb-sep"></span>
                                    <button type="button" class="art-tb-btn fw-bold" data-cmd="h2" onclick="execFormat('formatBlock', '<h2>')" title="Titre H2">H2</button>
                                    <button type="button" class="art-tb-btn fw-bold" data-cmd="h3" onclick="execFormat('formatBlock', '<h3>')" title="Sous-titre H3">H3</button>
                                    <button type="button" class="art-tb-btn" onclick="execFormat('formatBlock', '<p>')" title="Paragraphe">P</button>
                                    <span class="art-tb-sep"></span>
                                    <button type="button" class="art-tb-btn" data-cmd="bold" onclick="execFormat('bold')" title="Gras (Ctrl+B)"><i class="fas fa-bold"></i></button>
                                    <button type="button" class="art-tb-btn" data-cmd="italic" onclick="execFormat('italic')" title="Italique (Ctrl+I)"><i class="fas fa-italic"></i></button>
                                    <button type="button" class="art-tb-btn" data-cmd="underline" onclick="execFormat('underline')" title="Souligné (Ctrl+U)"><i class="fas fa-underline"></i></button>
                                    <button type="button" class="art-tb-btn" onclick="execFormat('removeFormat')" title="Effacer le formatage"><i class="fas fa-eraser"></i></button>
                                    <span class="art-tb-sep"></span>
                                    <button type="button" class="art-tb-btn" data-cmd="insertUnorderedList" onclick="execFormat('insertUnorderedList')" title="Liste à puces"><i class="fas fa-list-ul"></i></button>
                                    <button type="button" class="art-tb-btn" data-cmd="insertOrderedList" onclick="execFormat('insertOrderedList')" title="Liste numérotée"><i class="fas fa-list-ol"></i></button>
                                    <button type="button" class="art-tb-btn" onclick="execFormat('formatBlock', '<blockquote>')" title="Citation / Astuce"><i class="fas fa-quote-right"></i></button>
                                    <button type="button" class="art-tb-btn" onclick="execFormat('insertHorizontalRule')" title="Séparateur"><i class="fas fa-minus"></i></button>
                                    <span class="art-tb-sep"></span>
                                    <button type="button" class="art-tb-btn" onclick="insertVisualLink()" title="Insérer un lien"><i class="fas fa-link"></i></button>
                                    <button type="button" class="art-tb-btn" onclick="triggerInlineImageUpload()" title="Insérer une image"><i class="fas fa-image"></i></button>
                                    <input type="file" id="artInlineImageInput" accept="image/jpeg,image/png,image/webp,image/avif" class="d-none">

                                    <div class="dropdown">
                                        <button type="button" class="art-tb-pill dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Insérer un modèle structuré">
                                            <i class="fas fa-layer-group"></i>
                                            <span>Modèles</span>
                                        </button>
                                        <ul class="dropdown-menu shadow-sm border-0 rounded-3">
                                            <li><button type="button" class="dropdown-item small fw-semibold" onclick="insertArticleTemplate('guide')"><i class="fas fa-book-open text-danger me-2"></i>Guide d'achat</button></li>
                                            <li><button type="button" class="dropdown-item small fw-semibold" onclick="insertArticleTemplate('review')"><i class="fas fa-star text-warning me-2"></i>Test & Avis produit</button></li>
                                            <li><button type="button" class="dropdown-item small fw-semibold" onclick="insertArticleTemplate('news')"><i class="fas fa-bolt text-primary me-2"></i>Actualité / Firmware</button></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><button type="button" class="dropdown-item small fw-semibold" onclick="insertArticleTemplate('tip')"><i class="fas fa-lightbulb text-success me-2"></i>Encadré Conseil Pro</button></li>
                                        </ul>
                                    </div>

                                    <button type="button" class="art-tb-pill" id="btnSmartStructure" onclick="smartStructureArticleContent()" title="Nettoyer et structurer automatiquement le texte">
                                        <i class="fas fa-wand-magic-sparkles text-primary"></i>
                                        <span>Structurer</span>
                                    </button>

                                    <button type="button" class="art-tb-pill art-tb-pill-red ms-auto" data-bs-toggle="modal" data-bs-target="#articleProductPickerModal">
                                        <i class="fas fa-box-open"></i>
                                        <span>Insérer un produit</span>
                                    </button>
                                </div>

                                {{-- Visual ContentEditable Area --}}
                                <div id="artVisualEditor"
                                     contenteditable="true"
                                     class="article-visual-editor"
                                     data-placeholder="Commencez à rédiger votre article ici, collez un texte ou utilisez « Modèles »...">{!! old('content', $article->content) !!}</div>

                                {{-- Raw HTML Textarea (synced; no native HTML5 required because d-none blocks focus) --}}
                                <textarea name="content"
                                          id="artContent"
                                          rows="16"
                                          class="form-control border-0 rounded-0 font-monospace d-none"
                                          style="font-size: 0.88rem; line-height: 1.65; padding: 20px 24px;">{{ old('content', $article->content) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SEO Card --}}
                <div class="card art-form-card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                            <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                <i class="fab fa-google text-primary"></i>
                                <span>Optimisation SEO & Aperçu Google</span>
                            </h6>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold"
                                        id="btnSmartGenerateSeo"
                                        onclick="smartGenerateArticleSeo(true)">
                                    <i class="fas fa-wand-magic-sparkles me-1"></i> Générer SEO
                                </button>
                                <span class="badge rounded-pill fw-bold" id="seoScoreBadge" style="padding: 6px 12px;">Score SEO : 0%</span>
                            </div>
                        </div>

                        <div class="progress mb-3" style="height: 6px;">
                            <div class="progress-bar" id="seoScoreBar" role="progressbar" style="width: 0%;"></div>
                        </div>

                        {{-- Live Google SERP Preview --}}
                        <div class="art-serp-preview">
                            <div class="small text-muted mb-1" style="font-size: 0.75rem;">
                                {{ url('/articles') }}/<span id="seoPreviewSlug">{{ $article->slug ?: 'mon-article' }}</span>
                            </div>
                            <div class="fw-semibold" style="color: #1a0dab; font-size: 1.05rem; line-height: 1.35;" id="seoPreviewTitle">
                                {{ old('meta_title', $article->meta_title ?: ($article->title ?: 'Titre de votre article sur Google')) }}
                            </div>
                            <div class="small text-secondary mt-1" style="line-height: 1.5;" id="seoPreviewDesc">
                                {{ old('meta_description', $article->meta_description ?: ($article->excerpt ?: 'La meta description apparaîtra ici pour inciter les clients à cliquer depuis Google...')) }}
                            </div>
                        </div>

                        <div class="art-field-block">
                            <label class="art-label">Meta Title (optionnel)</label>
                            <input type="text"
                                   name="meta_title"
                                   id="artMetaTitle"
                                   class="form-control art-field"
                                   value="{{ old('meta_title', $article->meta_title) }}"
                                   placeholder="Laissez vide pour utiliser le titre de l'article">
                        </div>

                        <div class="art-field-block">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="art-label mb-0">Meta Description (recommandé : 120–160 caractères)</label>
                                <span class="small text-muted" id="metaDescCount">0 / 160</span>
                            </div>
                            <textarea name="meta_description"
                                      id="artMetaDesc"
                                      rows="2"
                                      maxlength="320"
                                      class="form-control art-field"
                                      placeholder="Description optimisée pour les moteurs de recherche...">{{ old('meta_description', $article->meta_description) }}</textarea>
                        </div>

                        <div class="art-field-block">
                            <label class="art-label">Mots-clés SEO (séparés par des virgules)</label>
                            <input type="text"
                                   name="meta_keywords"
                                   id="artMetaKeywords"
                                   class="form-control art-field"
                                   value="{{ old('meta_keywords', $article->meta_keywords) }}"
                                   placeholder="caméra sony maroc, matériel vidéo casablanca, guide achat">
                        </div>

                        {{-- Real-time SEO Checklist --}}
                        <div class="row g-2 small pt-3 border-top" id="seoChecklist">
                            <div class="col-sm-6" id="chkTitle"><i class="far fa-circle text-muted me-1"></i> Titre clair (≥ 20 car.)</div>
                            <div class="col-sm-6" id="chkDesc"><i class="far fa-circle text-muted me-1"></i> Meta description (100–165 car.)</div>
                            <div class="col-sm-6" id="chkWords"><i class="far fa-circle text-muted me-1"></i> Contenu riche (≥ 250 mots)</div>
                            <div class="col-sm-6" id="chkHeadings"><i class="far fa-circle text-muted me-1"></i> Sous-titres H2 / H3 structurés</div>
                        </div>
                    </div>
                </div>

                {{-- Product Review & Verdict Card (Optional) --}}
                <div class="card art-form-card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-2 border-bottom">
                            <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                <i class="fas fa-star text-warning"></i>
                                <span>Test &amp; Verdict Produit (Optionnel)</span>
                            </h6>
                            <span class="small text-muted">Affiché comme fiche d'évaluation Google &amp; clients</span>
                        </div>

                        <div class="art-field-block">
                            <label class="art-label">Note globale (sur 5)</label>
                            <div class="art-inline-row flex-wrap">
                                <input type="number"
                                       name="review_rating"
                                       id="artReviewRating"
                                       step="0.1"
                                       min="1"
                                       max="5"
                                       class="form-control art-field"
                                       style="max-width: 130px;"
                                       value="{{ old('review_rating', $article->review_rating) }}"
                                       placeholder="Ex: 4.8">
                                <button type="button" class="art-inline-btn" onclick="document.getElementById('artReviewRating').value='5.0'">★ 5.0</button>
                                <button type="button" class="art-inline-btn" onclick="document.getElementById('artReviewRating').value='4.5'">★ 4.5</button>
                                <button type="button" class="art-inline-btn" onclick="document.getElementById('artReviewRating').value='4.0'">★ 4.0</button>
                                <button type="button" class="art-inline-btn" onclick="document.getElementById('artReviewRating').value=''">Effacer</button>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="art-label text-success">
                                    <i class="fas fa-check-circle me-1"></i>Points forts (1 par ligne)
                                </label>
                                <textarea name="review_pros"
                                          rows="4"
                                          class="form-control art-field"
                                          placeholder="Ex:&#10;Autofocus ultra rapide&#10;Excellente montée en ISO&#10;Tropicalisation robuste">{{ old('review_pros', $article->review_pros) }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="art-label text-danger">
                                    <i class="fas fa-exclamation-circle me-1"></i>Points faibles (1 par ligne)
                                </label>
                                <textarea name="review_cons"
                                          rows="4"
                                          class="form-control art-field"
                                          placeholder="Ex:&#10;Rolling shutter en 4K60&#10;Un seul slot CFexpress">{{ old('review_cons', $article->review_cons) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Sticky Sidebar (Publication, Image & Tags) --}}
            <div class="col-lg-4">
                <div class="art-form-sidebar">
                    <div class="card art-form-card">
                        <div class="card-body">
                            <h6 class="fw-bold text-dark mb-3 pb-2 border-bottom">Publication</h6>

                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input"
                                       type="checkbox"
                                       role="switch"
                                       id="artIsPublished"
                                       name="is_published"
                                       value="1"
                                       {{ old('is_published', $article->is_published ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="artIsPublished">
                                    Publier sur le site web
                                </label>
                            </div>

                            <div class="mb-4">
                                <label class="form-label small fw-semibold text-muted mb-2">Date de publication</label>
                                <input type="datetime-local"
                                       name="published_at"
                                       class="form-control art-field"
                                       value="{{ old('published_at', ($article->published_at ?? now())->format('Y-m-d\TH:i')) }}">
                            </div>

                            <button type="submit" class="btn btn-danger w-100 fw-bold py-2 rounded-pill shadow-sm">
                                <i class="fas fa-save me-1"></i> {{ $isEdit ? 'Enregistrer les modifications' : 'Publier / Enregistrer l\'article' }}
                            </button>
                        </div>
                    </div>

                    <div class="card art-form-card">
                        <div class="card-body">
                            <h6 class="fw-bold text-dark mb-3 pb-2 border-bottom">Image à la une</h6>

                            <div class="art-preview-stage mb-3">
                                <img src="{{ $article->image_url }}"
                                     id="artImagePreview"
                                     alt="Aperçu"
                                     class="art-preview-img">
                            </div>

                            <input type="file"
                                   name="featured_image"
                                   id="artImageInput"
                                   accept="image/jpeg,image/png,image/webp,image/avif"
                                   class="form-control form-control-sm mb-2">
                            <div class="form-text small">Format recommandé : 1200×630 px (Google, WhatsApp & Facebook).</div>

                        @if($isEdit && $article->featured_image)
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="removeImgCheck">
                                <label class="form-check-label small text-danger" for="removeImgCheck">Supprimer l'image actuelle</label>
                            </div>
                        @endif
                    </div>
                </div>

                    <div class="card art-form-card">
                        <div class="card-body">
                            <h6 class="fw-bold text-dark mb-3 pb-2 border-bottom">
                                <i class="fas fa-box-open text-danger me-1"></i> Produits testés / associés
                            </h6>

                            <div class="art-inline-row mb-2">
                                <input type="text"
                                       id="artLinkedProdSearch"
                                       class="form-control art-field flex-grow-1"
                                       placeholder="Chercher un produit à lier...">
                            </div>
                            <div id="artLinkedProdResults" class="list-group list-group-flush mb-3 d-none" style="max-height: 220px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 10px;"></div>

                            <div id="artSelectedProductsList" class="d-flex flex-column gap-2">
                                @foreach($article->products ?? [] as $linkedProd)
                                    <div class="d-flex align-items-center justify-content-between gap-2 p-2 rounded-3 bg-light border" data-linked-prod-id="{{ $linkedProd->id }}">
                                        <input type="hidden" name="product_ids[]" value="{{ $linkedProd->id }}">
                                        <div class="d-flex align-items-center gap-2 min-w-0">
                                            <img src="{{ $linkedProd->thumbnail }}" alt="" class="rounded border object-fit-contain bg-white flex-shrink-0" style="width: 38px; height: 38px;">
                                            <div class="min-w-0">
                                                <div class="fw-bold text-dark small text-truncate">{{ html_entity_decode((string) $linkedProd->name, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</div>
                                                <div class="text-danger fw-semibold" style="font-size: 0.72rem;">{{ number_format((float) $linkedProd->price, 0, ',', ' ') }} DH</div>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0" onclick="this.closest('[data-linked-prod-id]').remove()" title="Retirer">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                            <div class="form-text small mt-2">Les produits associés apparaissent dans l'article et l'article apparaît sur leur fiche produit.</div>
                        </div>
                    </div>

                    <div class="card art-form-card">
                        <div class="card-body">
                            <h6 class="fw-bold text-dark mb-3 pb-2 border-bottom">Tags</h6>
                            <input type="text"
                                   name="tags"
                                   id="artTags"
                                   class="form-control art-field"
                                   value="{{ old('tags', $article->tags) }}"
                                   placeholder="Sony, Podcast, Éclairage, Promo...">
                            <div class="form-text small mt-2">Séparez les tags par des virgules.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

{{-- AI Prompt & HTML Template Modal --}}
<div class="modal fade" id="articleAiPromptModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold"><i class="fas fa-robot text-primary me-2"></i>Prompt &amp; Modèle HTML pour IA (ChatGPT / Claude / Gemini)</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="art-label">Sujet / Nom du produit (pré-rempli depuis le titre)</label>
                    <input type="text" id="aiPromptTopicInput" class="form-control art-field" placeholder="Ex: Sony Alpha 7 IV, DJI Mini 4 Pro, Godox SL60II...">
                </div>

                <div class="mb-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <label class="art-label mb-0">Prompt prêt à copier</label>
                        <span class="small text-muted">Collez ensuite le résultat dans l'onglet <strong>HTML</strong></span>
                    </div>
                    <textarea id="aiPromptTemplateBox" rows="13" class="form-control font-monospace bg-light" style="font-size: 0.8rem; line-height: 1.55;" readonly></textarea>
                </div>

                <div class="d-flex align-items-center justify-content-end gap-2">
                    <button type="button" class="btn btn-light border rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">Fermer</button>
                    <button type="button" class="btn btn-primary rounded-pill px-4 fw-bold" onclick="copyAiArticlePrompt(this)">
                        <i class="fas fa-copy me-1"></i> Copier le prompt AI
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Product Picker Modal for Internal SEO Linking --}}
<div class="modal fade" id="articleProductPickerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold"><i class="fas fa-box-open text-danger me-2"></i>Insérer un produit dans l'article</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="art-inline-row mb-3">
                    <input type="text" id="artProdSearchInput" class="form-control art-field flex-grow-1" placeholder="Rechercher un produit par nom ou SKU...">
                    <button type="button" class="art-inline-btn art-inline-btn-dark" onclick="searchArticleProducts()">
                        <i class="fas fa-search"></i>
                        <span>Chercher</span>
                    </button>
                </div>
                <div id="artProdResults" class="list-group list-group-flush" style="max-height: 340px; overflow-y: auto;">
                    <div class="text-center text-muted py-4 small">Tapez un nom de produit pour l'insérer comme recommandation cliquable.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.art-form-page {
    max-width: 1360px;
    margin: 0 auto;
    padding: 24px 20px 56px;
}
.art-form-topbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 16px 22px;
    margin-bottom: 24px;
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 16px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
}
.art-form-grid {
    --bs-gutter-x: 24px;
    --bs-gutter-y: 24px;
}
.art-form-main-col {
    display: flex;
    flex-direction: column;
    gap: 24px;
}
.art-form-card {
    border: 1px solid #e5e7eb !important;
    border-radius: 16px !important;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.03) !important;
    background: #ffffff;
}
.art-form-card > .card-body {
    padding: 26px 28px;
}
.art-form-sidebar {
    display: flex;
    flex-direction: column;
    gap: 24px;
}
@media (min-width: 992px) {
    .art-form-sidebar {
        position: sticky;
        top: 84px;
    }
}
@media (max-width: 767.98px) {
    .art-form-page {
        padding: 16px 14px 40px;
    }
    .art-form-topbar {
        padding: 14px 16px;
        margin-bottom: 18px;
    }
    .art-form-card > .card-body {
        padding: 18px;
    }
    .art-form-main-col,
    .art-form-sidebar {
        gap: 18px;
    }
}
.art-serp-preview {
    padding: 16px 18px;
    border-radius: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    margin-bottom: 22px;
}
.art-topbar-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.art-top-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 40px;
    padding: 0 18px;
    border-radius: 999px;
    font-size: 0.84rem;
    font-weight: 700;
    text-decoration: none;
    border: 1px solid transparent;
    cursor: pointer;
    transition: all 0.15s ease;
}
.art-top-btn-light {
    background: #f8fafc;
    border-color: #e2e8f0;
    color: #334155;
}
.art-top-btn-light:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
    color: #0f172a;
}
.art-top-btn-outline {
    background: #ffffff;
    border-color: #2563eb;
    color: #2563eb;
}
.art-top-btn-outline:hover {
    background: #2563eb;
    color: #ffffff;
}
.art-top-btn-primary {
    background: #e61e24;
    border-color: #e61e24;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(230, 30, 36, 0.2);
}
.art-top-btn-primary:hover {
    background: #c8191e;
    border-color: #c8191e;
    color: #ffffff;
}
.art-field-block {
    margin-bottom: 22px;
}
.art-label {
    display: block;
    font-size: 0.82rem;
    font-weight: 600;
    color: #475569;
    margin-bottom: 8px;
}
.art-inline-row {
    display: flex;
    align-items: center;
    gap: 10px;
}
.art-inline-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-height: 40px;
    padding: 0 14px;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a;
    font-size: 0.82rem;
    font-weight: 700;
    white-space: nowrap;
    cursor: pointer;
    flex-shrink: 0;
    transition: all 0.15s ease;
}
.art-inline-btn:hover {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
}
.art-inline-btn-red {
    background: #e61e24;
    border-color: #e61e24;
    color: #ffffff;
}
.art-inline-btn-red:hover {
    background: #c8191e;
    border-color: #c8191e;
}
.art-inline-btn-dark {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
}
.art-mode-switch {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px;
    border-radius: 999px;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
}
.art-mode-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-height: 30px;
    padding: 0 13px;
    border-radius: 999px;
    border: 0;
    background: transparent;
    color: #475569;
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.15s ease;
}
.art-mode-btn.is-active {
    background: #0f172a;
    color: #ffffff;
}
.art-field:not(textarea),
.art-input-group > .form-control,
.art-input-group > .form-select,
.art-input-group > .btn,
.art-input-group > .input-group-text {
    min-height: 40px;
}
.art-editor-shell {
    border: 1px solid #cbd5e1;
    border-radius: 12px;
    overflow: hidden;
    background: #ffffff;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.art-editor-shell:focus-within {
    border-color: #0f172a;
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.08);
}
.art-editor-toolbar {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
    padding: 8px 10px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.art-tb-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 32px;
    padding: 0 8px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #334155;
    font-size: 0.8rem;
    cursor: pointer;
    transition: all 0.14s ease;
}
.art-tb-btn:hover {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
}
.art-tb-btn.is-active {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
}
.art-tb-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 32px;
    padding: 0 12px;
    border-radius: 999px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #334155;
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.14s ease;
}
.art-tb-pill:hover {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
}
.art-tb-pill-red {
    border-color: #fecaca;
    background: #fef2f2;
    color: #e61e24;
}
.art-tb-pill-red:hover {
    background: #e61e24;
    border-color: #e61e24;
    color: #ffffff;
}
.art-editor-shell.is-fullscreen {
    position: fixed;
    inset: 16px;
    z-index: 1080;
    display: flex;
    flex-direction: column;
    box-shadow: 0 25px 60px rgba(15, 23, 42, 0.28);
}
.art-editor-shell.is-fullscreen .article-visual-editor,
.art-editor-shell.is-fullscreen #artContent {
    flex: 1;
    max-height: none !important;
}
.art-tb-sep {
    width: 1px;
    height: 20px;
    background: #cbd5e1;
    margin: 0 2px;
}
.art-preview-stage {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 170px;
}
.art-preview-img {
    max-width: 100%;
    max-height: 185px;
    width: auto;
    height: auto;
    object-fit: contain;
    border-radius: 8px;
    display: block;
}
.article-visual-editor {
    padding: 22px 24px;
    min-height: 380px;
    max-height: 620px;
    overflow-y: auto;
    outline: none;
    font-size: 0.99rem;
    line-height: 1.75;
    color: #1e293b;
}
.article-visual-editor:empty::before {
    content: attr(data-placeholder);
    color: #94a3b8;
    pointer-events: none;
}
.article-visual-editor img {
    max-width: 100%;
    height: auto;
    border-radius: 10px;
    margin: 0.8rem 0;
}
.article-visual-editor hr {
    border: 0;
    border-top: 1px solid #e2e8f0;
    margin: 1.4rem 0;
}
.art-embed-card {
    margin: 1.25rem 0;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
    overflow: hidden;
}
.art-embed-link {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 14px 18px;
    text-decoration: none !important;
    color: inherit !important;
}
.art-embed-media {
    width: 82px;
    height: 82px;
    border-radius: 12px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    padding: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.art-embed-media img {
    max-width: 100%;
    max-height: 100%;
    width: auto;
    height: auto;
    object-fit: contain;
    margin: 0 !important;
    border-radius: 6px !important;
}
.art-embed-info {
    flex: 1;
    min-width: 0;
}
.art-embed-badge {
    display: inline-block;
    font-size: 0.65rem;
    font-weight: 800;
    letter-spacing: 0.06em;
    color: #e61e24;
    margin-bottom: 3px;
}
.art-embed-title {
    font-size: 0.96rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.3;
    margin-bottom: 3px;
}
.art-embed-sub {
    font-size: 0.74rem;
    color: #64748b;
    margin-bottom: 4px;
}
.art-embed-price {
    font-size: 0.98rem;
    font-weight: 800;
    color: #e61e24;
}
.art-embed-cta {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 9px 16px;
    border-radius: 999px;
    background: #e61e24;
    color: #ffffff !important;
    font-size: 0.78rem;
    font-weight: 700;
    white-space: nowrap;
    flex-shrink: 0;
}
.article-visual-editor h2 {
    font-size: 1.35rem;
    font-weight: 800;
    margin-top: 1.1rem;
    margin-bottom: 0.5rem;
    color: #0f172a;
}
.article-visual-editor h3 {
    font-size: 1.12rem;
    font-weight: 700;
    margin-top: 0.9rem;
    margin-bottom: 0.4rem;
    color: #0f172a;
}
.article-visual-editor blockquote {
    border-left: 4px solid #e61e24;
    background: #f8fafc;
    padding: 0.75rem 1rem;
    margin: 0.9rem 0;
    border-radius: 0 8px 8px 0;
}
</style>

<script>
var editorMode = 'visual';
var savedArticleRange = null;
var artProdSearchTimer = null;

function saveArticleSelection() {
    var visual = document.getElementById('artVisualEditor');
    var sel = window.getSelection ? window.getSelection() : null;
    if (!visual || !sel || sel.rangeCount === 0) return;
    var range = sel.getRangeAt(0);
    if (visual.contains(range.commonAncestorContainer)) {
        savedArticleRange = range.cloneRange();
    }
}

function insertProductCardHtml(prod) {
    var visual = document.getElementById('artVisualEditor');
    var ta = document.getElementById('artContent');
    var esc = function (s) {
        return String(s || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    };
    var prodUrl = prod.url;
    try {
        var u = new URL(prod.url, window.location.origin);
        prodUrl = u.pathname;
    } catch (e) {}

    var html = '<div class="art-embed-card" contenteditable="false">'
        + '<a href="' + esc(prodUrl) + '" target="_blank" rel="noopener" class="art-embed-link">'
        + '<div class="art-embed-media"><img src="' + esc(prod.image) + '" alt="' + esc(prod.name) + '"></div>'
        + '<div class="art-embed-info">'
        + '<span class="art-embed-badge">DISPONIBLE CHEZ WINA SHOP</span>'
        + '<div class="art-embed-title">' + esc(prod.name) + '</div>'
        + '<div class="art-embed-sub">Garantie officielle · Livraison 24-48h Maroc</div>'
        + '<div class="art-embed-price">' + esc(prod.price) + '</div>'
        + '</div>'
        + '<span class="art-embed-cta">Acheter maintenant →</span>'
        + '</a></div><p><br></p>';

    if (editorMode === 'visual' && visual) {
        visual.focus();
        if (savedArticleRange && window.getSelection) {
            var sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(savedArticleRange);
        }
        var inserted = document.execCommand('insertHTML', false, html);
        if (!inserted) {
            visual.insertAdjacentHTML('beforeend', html);
        }
        savedArticleRange = null;
        syncVisualToTextarea();
    } else if (ta) {
        ta.value += '\n' + html;
        updateWordAndSeoMetrics();
    }
    if (window.attachLinkedProduct) {
        window.attachLinkedProduct(prod);
    }
    var modalEl = document.getElementById('articleProductPickerModal');
    if (modalEl && window.bootstrap) {
        var m = bootstrap.Modal.getInstance(modalEl);
        if (m) m.hide();
    }
}

async function searchArticleProducts() {
    var inp = document.getElementById('artProdSearchInput');
    var box = document.getElementById('artProdResults');
    if (!box) return;
    box.innerHTML = '<div class="text-center py-3 small text-muted"><i class="fas fa-spinner fa-spin me-1"></i>Recherche...</div>';
    try {
        var searchUrl = @json(route('articles.search-products', [], false)) + '?q=' + encodeURIComponent(inp ? inp.value.trim() : '');
        var res = await fetch(searchUrl, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        var data = await res.json();
        var list = data.products || [];
        if (list.length === 0) {
            box.innerHTML = '<div class="text-center py-3 small text-muted">Aucun produit trouvé.</div>';
            return;
        }
        box.innerHTML = '';
        list.forEach(function (p) {
            var item = document.createElement('button');
            item.type = 'button';
            item.className = 'list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-3 py-2';
            item.innerHTML = '<div class="d-flex align-items-center gap-2 min-w-0">'
                + '<img src="' + p.image + '" class="rounded border object-fit-cover" style="width:40px;height:40px;">'
                + '<div class="min-w-0"><div class="fw-bold text-dark small text-truncate">' + p.name + '</div>'
                + '<div class="text-danger fw-semibold" style="font-size:0.75rem;">' + (p.sku ? p.sku + ' · ' : '') + p.price + '</div></div></div>'
                + '<span class="badge bg-dark rounded-pill">Insérer</span>';
            item.onclick = function () { insertProductCardHtml(p); };
            box.appendChild(item);
        });
    } catch (e) {
        box.innerHTML = '<div class="text-center py-3 small text-danger">Erreur de chargement.</div>';
    }
}

function syncVisualToTextarea() {
    var visual = document.getElementById('artVisualEditor');
    var ta = document.getElementById('artContent');
    if (!visual || !ta) return;
    if (editorMode === 'visual') {
        ta.value = visual.innerHTML;
    } else {
        visual.innerHTML = ta.value;
    }
    updateWordAndSeoMetrics();
}

function setEditorMode(mode) {
    var visual = document.getElementById('artVisualEditor');
    var ta = document.getElementById('artContent');
    var toolbar = document.getElementById('editorToolbar');
    var btnV = document.getElementById('btnModeVisual');
    var btnH = document.getElementById('btnModeHtml');
    if (!visual || !ta) return;

    if (mode === 'html') {
        ta.value = visual.innerHTML;
        visual.classList.add('d-none');
        ta.classList.remove('d-none');
        if (toolbar) toolbar.classList.add('opacity-50', 'pe-none');
        btnH.classList.add('is-active');
        btnV.classList.remove('is-active');
    } else {
        visual.innerHTML = ta.value;
        ta.classList.add('d-none');
        visual.classList.remove('d-none');
        if (toolbar) toolbar.classList.remove('opacity-50', 'pe-none');
        btnV.classList.add('is-active');
        btnH.classList.remove('is-active');
    }
    editorMode = mode;
}

function execFormat(cmd, val) {
    var visual = document.getElementById('artVisualEditor');
    if (!visual || editorMode !== 'visual') return;
    visual.focus();
    document.execCommand(cmd, false, val || null);
    syncVisualToTextarea();
    updateToolbarActiveStates();
}

function updateToolbarActiveStates() {
    if (editorMode !== 'visual') return;
    ['bold', 'italic', 'underline', 'insertUnorderedList', 'insertOrderedList'].forEach(function (cmd) {
        var btn = document.querySelector('.art-tb-btn[data-cmd="' + cmd + '"]');
        if (!btn) return;
        try {
            btn.classList.toggle('is-active', document.queryCommandState(cmd));
        } catch (e) {}
    });
}

function toggleEditorFullscreen() {
    var shell = document.getElementById('artEditorShell');
    var btn = document.getElementById('btnEditorFullscreen');
    if (!shell) return;
    var isFull = shell.classList.toggle('is-fullscreen');
    if (btn) {
        btn.classList.toggle('is-active', isFull);
        btn.innerHTML = isFull ? '<i class="fas fa-compress"></i>' : '<i class="fas fa-expand"></i>';
    }
}

function triggerInlineImageUpload() {
    var inp = document.getElementById('artInlineImageInput');
    if (inp) inp.click();
}

function insertArticleTemplate(type) {
    var visual = document.getElementById('artVisualEditor');
    var ta = document.getElementById('artContent');
    var templates = {
        guide: '<h2>Introduction</h2><p>Présentez le besoin du créateur ou photographe au Maroc et ce que ce guide va couvrir.</p>'
             + '<h2>1. Les critères essentiels à vérifier</h2><ul><li><strong>Qualité d\'image &amp; capteur :</strong> Détails clés.</li><li><strong>Ergonomie &amp; autonomie :</strong> Usage terrain.</li><li><strong>Budget &amp; compatibilité :</strong> Objectifs et accessoires.</li></ul>'
             + '<h2>2. Notre sélection recommandée chez WINA SHOP</h2><p>Utilisez « Insérer un produit » pour ajouter vos produits phares ici.</p>'
             + '<h2>Conclusion</h2><p>Résumé final et invitation à visiter notre showroom à Casablanca.</p>',
        review: '<h2>Présentation &amp; prise en main</h2><p>Design, poids et ergonomie sur le terrain.</p>'
              + '<h2>Qualité photo &amp; vidéo</h2><p>Performances en basse lumière, autofocus et dynamique.</p>'
              + '<h2>Points forts &amp; limites</h2><ul><li><strong>Points forts :</strong> ...</li><li><strong>À noter :</strong> ...</li></ul>'
              + '<h2>Verdict WINA SHOP</h2><p>Pour quel profil ce matériel est-il idéal au Maroc ?</p>',
        news: '<h2>Ce qui change avec cette nouveauté</h2><p>Résumé clair des améliorations ou fonctionnalités annoncées.</p>'
            + '<h2>Compatibilité &amp; installation</h2><p>Étapes importantes ou conseils pratiques pour les utilisateurs.</p>'
            + '<h2>Disponibilité au Maroc</h2><p>Retrouvez les modèles concernés chez WINA SHOP Casablanca avec garantie officielle.</p>',
        tip: '<blockquote><strong>Conseil Pro WINA SHOP :</strong> Astuce pratique pour optimiser vos prises de vue ou protéger votre matériel.</blockquote><p></p>'
    };
    var html = templates[type] || '';
    if (!html) return;
    if (editorMode === 'visual' && visual) {
        visual.focus();
        if (type === 'tip') {
            document.execCommand('insertHTML', false, html);
        } else if (!visual.textContent.trim()) {
            visual.innerHTML = html;
        } else {
            visual.insertAdjacentHTML('beforeend', html);
        }
        syncVisualToTextarea();
    } else if (ta) {
        ta.value = ta.value.trim() ? (ta.value + '\n' + html) : html;
        updateWordAndSeoMetrics();
    }
}

function sanitizePastedHtml(rawHtml) {
    var doc = new DOMParser().parseFromString(rawHtml, 'text/html');
    var allowed = new Set(['H1','H2','H3','H4','P','BR','STRONG','B','EM','I','U','UL','OL','LI','BLOCKQUOTE','A','HR','IMG']);
    function cleanNode(node) {
        if (node.nodeType === 3) return document.createTextNode(node.textContent);
        if (node.nodeType !== 1) return document.createDocumentFragment();
        if (node.classList && node.classList.contains('art-embed-card')) {
            return node.cloneNode(true);
        }
        var tag = node.tagName.toUpperCase();
        if (tag === 'H1') tag = 'H2';
        if (tag === 'DIV' || tag === 'SECTION' || tag === 'ARTICLE') tag = 'P';
        var frag = document.createDocumentFragment();
        Array.from(node.childNodes).forEach(function (child) {
            frag.appendChild(cleanNode(child));
        });
        if (!allowed.has(tag)) return frag;
        var el = document.createElement(tag.toLowerCase());
        if (tag === 'A' && node.getAttribute('href')) {
            el.setAttribute('href', node.getAttribute('href'));
            el.setAttribute('target', '_blank');
            el.setAttribute('rel', 'noopener');
        }
        if (tag === 'IMG' && node.getAttribute('src')) {
            el.setAttribute('src', node.getAttribute('src'));
            el.setAttribute('alt', node.getAttribute('alt') || 'Image article');
        }
        el.appendChild(frag);
        return el;
    }
    var out = document.createElement('div');
    Array.from(doc.body.childNodes).forEach(function (c) { out.appendChild(cleanNode(c)); });
    return out.innerHTML;
}

function smartStructureArticleContent() {
    var visual = document.getElementById('artVisualEditor');
    var ta = document.getElementById('artContent');
    if (!visual) return;
    var raw = editorMode === 'visual' ? visual.innerHTML : (ta?.value || '');
    var cleaned = sanitizePastedHtml(raw);
    var tmp = document.createElement('div');
    tmp.innerHTML = cleaned;
    var hasHeadings = tmp.querySelectorAll('h2, h3').length > 0;
    if (!hasHeadings) {
        Array.from(tmp.querySelectorAll('p')).forEach(function (p) {
            var txt = p.textContent.trim();
            if (txt.length >= 6 && txt.length <= 72 && !/[.!?]$/.test(txt) && txt.split(/\s+/).length <= 10) {
                var h2 = document.createElement('h2');
                h2.textContent = txt.replace(/:$/, '');
                p.replaceWith(h2);
            }
        });
    }
    Array.from(tmp.querySelectorAll('p')).forEach(function (p) {
        if (!p.textContent.trim() && !p.querySelector('img, hr')) p.remove();
    });
    if (editorMode === 'visual') {
        visual.innerHTML = tmp.innerHTML;
    } else if (ta) {
        ta.value = tmp.innerHTML;
    }
    syncVisualToTextarea();
    var btn = document.getElementById('btnSmartStructure');
    if (btn) {
        var orig = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check text-success"></i><span>Structuré !</span>';
        setTimeout(function () { btn.innerHTML = orig; }, 1400);
    }
}

function toggleNewArticleCategoryBox() {
    var box = document.getElementById('newArticleCategoryBox');
    var inp = document.getElementById('newArticleCategoryInput');
    if (!box) return;
    box.classList.toggle('d-none');
    if (!box.classList.contains('d-none') && inp) {
        inp.value = '';
        inp.focus();
    }
}

async function createArticleCategoryInline() {
    var inp = document.getElementById('newArticleCategoryInput');
    var sel = document.getElementById('artCategorySelect');
    var btn = document.getElementById('newArticleCategorySaveBtn');
    var box = document.getElementById('newArticleCategoryBox');
    var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    var name = (inp?.value || '').trim();
    if (!name) {
        if (inp) inp.focus();
        return;
    }

    if (btn) btn.disabled = true;
    try {
        var res = await fetch(@json(route('articles.categories.store', [], false)), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ name: name })
        });
        var data = await res.json();
        if (data.success && data.category && sel) {
            var opt = Array.from(sel.options).find(function (o) {
                return o.value.toLowerCase() === data.category.name.toLowerCase();
            });
            if (!opt) {
                opt = new Option(data.category.name, data.category.name, true, true);
                sel.add(opt);
            }
            sel.value = data.category.name;
            if (box) box.classList.add('d-none');
        }
    } catch (e) {
        alert('Impossible de créer la catégorie.');
    } finally {
        if (btn) btn.disabled = false;
    }
}

function buildAiArticlePromptText(topic) {
    var subject = (topic || '').trim() || '[SUJET / NOM DU PRODUIT]';
    return 'Tu es un expert en matériel photo, vidéo, audio et studio au Maroc pour WINA SHOP (Casablanca).\n'
        + 'Rédige un article SEO complet en français sur le sujet : ' + subject + '.\n\n'
        + 'Règles strictes :\n'
        + '- Réponds uniquement avec du HTML propre (sans balises <html>, <head>, <body>, <h1> ni CSS inline).\n'
        + '- Utilise uniquement : <h2>, <h3>, <p>, <strong>, <ul>, <ol>, <li>, <blockquote>, <hr>, <a>.\n'
        + '- Longueur : 500 à 900 mots minimum pour un score SEO optimal.\n'
        + '- Mentionne naturellement le Maroc / Casablanca / WINA SHOP (garantie officielle, livraison 24-48h, devis INDH si pertinent).\n'
        + '- Respecte exactement la structure HTML ci-dessous :\n\n'
        + '<h2>Introduction : pourquoi ce matériel fait la différence</h2>\n'
        + '<p>Paragraphe d\'accroche clair qui présente le besoin des créateurs, photographes ou vidéastes au Maroc et ce que cet article va apporter.</p>\n\n'
        + '<h2>1. Présentation générale et prise en main</h2>\n'
        + '<p>Description détaillée du design, de l\'ergonomie, de la qualité de fabrication et des principales nouveautés.</p>\n'
        + '<h3>Points clés de la conception</h3>\n'
        + '<ul>\n'
        + '  <li><strong>Ergonomie &amp; poids :</strong> Détail concret pour le tournage ou le shooting terrain.</li>\n'
        + '  <li><strong>Connectique &amp; stockage :</strong> Ports, cartes mémoire et alimentation.</li>\n'
        + '  <li><strong>Robustesse :</strong> Fiabilité en usage professionnel.</li>\n'
        + '</ul>\n\n'
        + '<h2>2. Performances photo, vidéo et qualité sur le terrain</h2>\n'
        + '<p>Analyse approfondie des performances (capteur, autofocus, montée en ISO, dynamique, audio ou puissance d\'éclairage selon le produit).</p>\n\n'
        + '<blockquote>\n'
        + '  <strong>Conseil Pro WINA SHOP :</strong> Astuce concrète d\'utilisation, de réglage ou d\'accessoire complémentaire pour obtenir le meilleur rendu.\n'
        + '</blockquote>\n\n'
        + '<h2>3. Comparatif et pour quel profil est-il fait ?</h2>\n'
        + '<p>Expliquez à quel type de créateur ce produit convient le mieux.</p>\n'
        + '<ul>\n'
        + '  <li><strong>Idéal pour :</strong> Usage principal 1, usage principal 2.</li>\n'
        + '  <li><strong>À considérer avec :</strong> Accessoire recommandé (objectif, micro, trépied ou lumière).</li>\n'
        + '</ul>\n\n'
        + '<hr>\n\n'
        + '<h2>Verdict et disponibilité au Maroc chez WINA SHOP</h2>\n'
        + '<p>Conclusion claire résumant les atouts du produit, sa disponibilité dans notre showroom à Casablanca avec garantie officielle et livraison rapide partout au Maroc.</p>';
}

function syncAiPromptModal() {
    var topicInp = document.getElementById('aiPromptTopicInput');
    var box = document.getElementById('aiPromptTemplateBox');
    if (box) {
        box.value = buildAiArticlePromptText(topicInp ? topicInp.value : '');
    }
}

function copyAiArticlePrompt(btn) {
    var box = document.getElementById('aiPromptTemplateBox');
    if (!box) return;
    var text = box.value;
    function markCopied() {
        if (!btn) return;
        var orig = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check me-1"></i> Prompt copié !';
        setTimeout(function () { btn.innerHTML = orig; }, 1600);
    }
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(markCopied).catch(function () {
            box.select();
            box.setSelectionRange(0, text.length);
            if (document.execCommand('copy')) markCopied();
        });
    } else {
        box.select();
        box.setSelectionRange(0, text.length);
        if (document.execCommand('copy')) markCopied();
    }
}

function insertVisualLink() {
    var url = prompt('Entrez l\'URL du lien (ex: https://winashop.com/shop) :', 'https://');
    if (!url) return;
    execFormat('createLink', url);
}

function smartTrimText(str, maxLen) {
    var clean = String(str || '').replace(/\s+/g, ' ').trim();
    if (clean.length <= maxLen) return clean;
    var cut = clean.slice(0, maxLen - 1);
    var lastSpace = cut.lastIndexOf(' ');
    if (lastSpace > Math.floor(maxLen * 0.6)) {
        cut = cut.slice(0, lastSpace);
    }
    return cut.replace(/[,:;.\-–]+$/, '') + '…';
}

function smartGenerateArticleSeo(forceOverwrite) {
    var titleEl = document.getElementById('artTitle');
    var catEl = document.getElementById('artCategorySelect') || document.querySelector('[name="category"]');
    var excerptEl = document.getElementById('artExcerpt');
    var metaTitleEl = document.getElementById('artMetaTitle');
    var metaDescEl = document.getElementById('artMetaDesc');
    var metaKwEl = document.getElementById('artMetaKeywords');
    var tagsEl = document.getElementById('artTags');
    var visual = document.getElementById('artVisualEditor');
    var ta = document.getElementById('artContent');
    var btn = document.getElementById('btnSmartGenerateSeo');

    var title = (titleEl?.value || '').trim();
    var category = (catEl?.value || '').trim();
    var html = (editorMode === 'visual' && visual) ? visual.innerHTML : (ta?.value || '');
    var plain = html.replace(/<[^>]+>/g, ' ').replace(/&nbsp;/gi, ' ').replace(/\s+/g, ' ').trim();

    if (!title && !plain) {
        if (titleEl) titleEl.focus();
        return;
    }

    // Extract headings (H2/H3)
    var tmpDiv = document.createElement('div');
    tmpDiv.innerHTML = html;
    var headings = Array.from(tmpDiv.querySelectorAll('h2, h3'))
        .map(function (h) { return h.textContent.trim(); })
        .filter(Boolean);

    // 1. Smart Meta Title (sweet spot: 45-62 chars)
    if (metaTitleEl && (forceOverwrite || !metaTitleEl.value.trim())) {
        var baseTitle = title || (headings[0] || 'Guide Matériel Photo & Vidéo');
        var suffix = ' | WINA SHOP';
        var marocSuffix = ' Maroc | WINA SHOP';
        if (baseTitle.toLowerCase().indexOf('wina shop') !== -1) {
            metaTitleEl.value = smartTrimText(baseTitle, 64);
        } else if (baseTitle.toLowerCase().indexOf('maroc') === -1 && (baseTitle.length + marocSuffix.length) <= 64) {
            metaTitleEl.value = baseTitle + marocSuffix;
        } else if ((baseTitle.length + suffix.length) <= 64) {
            metaTitleEl.value = baseTitle + suffix;
        } else {
            metaTitleEl.value = smartTrimText(baseTitle, 62);
        }
    }

    // 2. Smart Meta Description (sweet spot: 120-158 chars)
    var rawSource = (excerptEl?.value || '').trim() || plain;
    if (excerptEl && !excerptEl.value.trim() && plain) {
        excerptEl.value = smartTrimText(plain, 190);
    }

    if (metaDescEl && (forceOverwrite || !metaDescEl.value.trim())) {
        var desc = rawSource || title;
        if (desc.length < 95 && headings.length > 0) {
            desc += ' — ' + headings.slice(0, 2).join(', ') + '.';
        }
        if (desc.length < 115) {
            desc += ' Conseils pro et matériel disponible au Maroc chez WINA SHOP Casablanca.';
        }
        metaDescEl.value = smartTrimText(desc, 158);
    }

    // 3. Smart Keywords & Tags extraction
    var stopWords = new Set(['le','la','les','un','une','des','du','de','et','ou','en','dans','pour','par','avec','sur','sous','est','sont','qui','que','quoi','comment','quel','quelle','quels','quelles','votre','vos','notre','nos','chez','plus','bien','tout','tous','pourquoi','cette','cet','ces','aux','au']);
    var knownBrands = ['Sony','Canon','Nikon','Fujifilm','DJI','Godox','Amaran','Rode','Hollyland','SmallRig','Insta360','Sigma','Tamron','Manbily','Zhiyun','Blackmagic','Nicefoto','Saramonic'];

    var kwList = [];
    var pushKw = function (w) {
        var clean = String(w || '').trim();
        if (!clean || clean.length < 2) return;
        var exists = kwList.some(function (x) { return x.toLowerCase() === clean.toLowerCase(); });
        if (!exists) kwList.push(clean);
    };

    if (category) pushKw(category);
    var combinedText = [title, plain, headings.join(' ')].join(' ');
    knownBrands.forEach(function (brand) {
        if (new RegExp('\\b' + brand + '\\b', 'i').test(combinedText)) {
            pushKw(brand + ' Maroc');
        }
    });

    // Extract meaningful words from title
    title.replace(/[^a-zA-Z0-9À-ÿ\s-]/g, ' ').split(/\s+/).forEach(function (word) {
        if (word.length >= 4 && !stopWords.has(word.toLowerCase())) {
            pushKw(word);
        }
    });

    headings.slice(0, 2).forEach(function (h) {
        if (h.length <= 40) pushKw(h);
    });

    pushKw('matériel photo vidéo Maroc');
    pushKw('WINA SHOP Casablanca');

    if (metaKwEl && (forceOverwrite || !metaKwEl.value.trim())) {
        metaKwEl.value = kwList.slice(0, 9).join(', ');
    }
    if (tagsEl && !tagsEl.value.trim()) {
        tagsEl.value = kwList.slice(0, 5).join(', ');
    }

    updateWordAndSeoMetrics();

    if (btn) {
        var origHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check text-success me-1"></i> SEO généré !';
        setTimeout(function () { btn.innerHTML = origHtml; }, 1600);
    }
}

function updateWordAndSeoMetrics() {
    var titleEl = document.getElementById('artTitle');
    var slugEl = document.getElementById('artSlug');
    var excerptEl = document.getElementById('artExcerpt');
    var metaTitleEl = document.getElementById('artMetaTitle');
    var metaDescEl = document.getElementById('artMetaDesc');
    var ta = document.getElementById('artContent');
    var wordBadge = document.getElementById('artWordCount');
    var metaDescCount = document.getElementById('metaDescCount');

    var html = ta ? ta.value : '';
    var plain = html.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
    var words = plain ? plain.split(' ').length : 0;
    if (wordBadge) {
        var mins = Math.max(1, Math.ceil(words / 200));
        wordBadge.textContent = words + ' mot' + (words > 1 ? 's' : '') + ' · ~' + mins + ' min';
    }

    var titleLen = (titleEl ? titleEl.value.trim().length : 0);
    var descLen = (metaDescEl ? metaDescEl.value.trim().length : 0);
    var hasHeadings = /<h[23][^>]*>/i.test(html);
    var hasTags = (document.getElementById('artTags')?.value.trim().length || 0) > 0;

    if (metaDescCount) {
        metaDescCount.textContent = descLen + ' / 160';
        metaDescCount.className = 'small ' + (descLen > 160 ? 'text-danger fw-bold' : 'text-muted');
    }

    var score = 0;
    var okTitle = titleLen >= 20;
    var okDesc = descLen >= 100 && descLen <= 165;
    var okWords = words >= 250;
    if (okTitle) score += 25;
    if (okDesc) score += 25;
    if (okWords) score += 25;
    if (hasHeadings) score += 15;
    if (hasTags) score += 10;

    var setChk = function (id, ok, txt) {
        var el = document.getElementById(id);
        if (!el) return;
        el.innerHTML = (ok ? '<i class="fas fa-check-circle text-success me-1"></i>' : '<i class="far fa-circle text-muted me-1"></i>') + txt;
    };
    setChk('chkTitle', okTitle, 'Titre clair (≥ 20 car.)');
    setChk('chkDesc', okDesc, 'Meta description (100–165 car.)');
    setChk('chkWords', okWords, 'Contenu riche (≥ 250 mots)');
    setChk('chkHeadings', hasHeadings, 'Sous-titres H2 / H3 structurés');

    var badge = document.getElementById('seoScoreBadge');
    var bar = document.getElementById('seoScoreBar');
    if (badge && bar) {
        badge.textContent = 'Score SEO : ' + score + '%';
        var tone = score >= 80 ? 'success' : (score >= 50 ? 'warning' : 'danger');
        badge.className = 'badge rounded-pill px-3 py-1.5 fw-bold bg-' + tone + '-subtle text-' + tone + ' border border-' + tone + '-subtle';
        bar.style.width = score + '%';
        bar.className = 'progress-bar bg-' + tone;
    }

    var previewTitle = document.getElementById('seoPreviewTitle');
    var previewSlug = document.getElementById('seoPreviewSlug');
    var previewDesc = document.getElementById('seoPreviewDesc');
    if (previewTitle) previewTitle.textContent = (metaTitleEl?.value || titleEl?.value || 'Titre de votre article sur Google').trim();
    if (previewSlug) previewSlug.textContent = (slugEl?.value || 'mon-article').trim();
    if (previewDesc) previewDesc.textContent = (metaDescEl?.value || excerptEl?.value || 'La meta description apparaîtra ici...').trim();
}

document.addEventListener('DOMContentLoaded', function () {
    var titleEl = document.getElementById('artTitle');
    var slugEl = document.getElementById('artSlug');
    var visual = document.getElementById('artVisualEditor');
    var ta = document.getElementById('artContent');
    var form = document.getElementById('articleForm');
    var imgInput = document.getElementById('artImageInput');
    var imgPreview = document.getElementById('artImagePreview');
    var isEdit = @json($isEdit);

    function slugify(str) {
        return String(str || '')
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    if (visual) {
        visual.addEventListener('input', syncVisualToTextarea);
        visual.addEventListener('keyup', function () { saveArticleSelection(); updateToolbarActiveStates(); });
        visual.addEventListener('mouseup', function () { saveArticleSelection(); updateToolbarActiveStates(); });
        visual.addEventListener('paste', function (e) {
            var cd = e.clipboardData || window.clipboardData;
            if (!cd) return;
            var htmlData = cd.getData('text/html');
            if (htmlData) {
                e.preventDefault();
                var cleanHtml = sanitizePastedHtml(htmlData);
                document.execCommand('insertHTML', false, cleanHtml);
                syncVisualToTextarea();
            }
        });
    }

    var inlineImgInput = document.getElementById('artInlineImageInput');
    if (inlineImgInput) {
        inlineImgInput.addEventListener('change', async function () {
            var file = inlineImgInput.files && inlineImgInput.files[0];
            if (!file) return;
            var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            var fd = new FormData();
            fd.append('image', file);
            try {
                var res = await fetch(@json(route('articles.upload-image', [], false)), {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd
                });
                var data = await res.json();
                if (data.success && data.url) {
                    var imgHtml = '<p><img src="' + data.url + '" alt="Image article"></p>';
                    if (editorMode === 'visual' && visual) {
                        visual.focus();
                        document.execCommand('insertHTML', false, imgHtml);
                        syncVisualToTextarea();
                    } else if (ta) {
                        ta.value += '\n' + imgHtml;
                        updateWordAndSeoMetrics();
                    }
                }
            } catch (err) {
                alert('Impossible d\'importer l\'image.');
            } finally {
                inlineImgInput.value = '';
            }
        });
    }
    if (ta) {
        ta.addEventListener('input', updateWordAndSeoMetrics);
    }
    if (form) {
        form.addEventListener('submit', function (e) {
            if (editorMode === 'visual' && visual && ta) {
                ta.value = visual.innerHTML;
            }
            var plain = (ta?.value || '').replace(/<[^>]+>/g, '').replace(/&nbsp;/gi, '').trim();
            if (!plain) {
                e.preventDefault();
                alert('Veuillez saisir le contenu de l\'article.');
                if (editorMode === 'visual' && visual) visual.focus();
                else if (ta) ta.focus();
            }
        });
    }

    if (titleEl) {
        titleEl.addEventListener('input', function () {
            if (!isEdit && slugEl && !slugEl.dataset.touched) {
                slugEl.value = slugify(titleEl.value);
            }
            updateWordAndSeoMetrics();
        });
    }
    if (slugEl) {
        slugEl.addEventListener('input', function () {
            slugEl.dataset.touched = '1';
            updateWordAndSeoMetrics();
        });
    }
    var catSel = document.getElementById('artCategorySelect');
    if (catSel) catSel.addEventListener('change', updateWordAndSeoMetrics);
    var newCatInp = document.getElementById('newArticleCategoryInput');
    if (newCatInp) {
        newCatInp.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                createArticleCategoryInline();
            }
        });
    }

    ['artExcerpt', 'artMetaTitle', 'artMetaDesc', 'artTags'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener('input', updateWordAndSeoMetrics);
    });
    updateWordAndSeoMetrics();

    if (imgInput && imgPreview) {
        imgInput.addEventListener('change', function () {
            var file = imgInput.files && imgInput.files[0];
            if (file) {
                var reader = new FileReader();
                reader.onload = function (e) { imgPreview.src = e.target.result; };
                reader.readAsDataURL(file);
            }
        });
    }

    var aiModalEl = document.getElementById('articleAiPromptModal');
    var aiTopicInp = document.getElementById('aiPromptTopicInput');
    if (aiModalEl) {
        aiModalEl.addEventListener('show.bs.modal', function () {
            if (aiTopicInp && titleEl && !aiTopicInp.value.trim()) {
                aiTopicInp.value = titleEl.value.trim();
            }
            syncAiPromptModal();
        });
    }
    if (aiTopicInp) {
        aiTopicInp.addEventListener('input', syncAiPromptModal);
    }

    var linkedSearchInp = document.getElementById('artLinkedProdSearch');
    var linkedResultsBox = document.getElementById('artLinkedProdResults');
    var linkedListBox = document.getElementById('artSelectedProductsList');
    var linkedSearchTimer = null;

    window.attachLinkedProduct = function (p) {
        if (!linkedListBox || !p || !p.id) return;
        if (linkedListBox.querySelector('[data-linked-prod-id="' + p.id + '"]')) {
            if (linkedResultsBox) linkedResultsBox.classList.add('d-none');
            return;
        }
        var row = document.createElement('div');
        row.className = 'd-flex align-items-center justify-content-between gap-2 p-2 rounded-3 bg-light border';
        row.setAttribute('data-linked-prod-id', String(p.id));
        row.innerHTML = '<input type="hidden" name="product_ids[]" value="' + p.id + '">'
            + '<div class="d-flex align-items-center gap-2 min-w-0">'
            + '<img src="' + p.image + '" alt="" class="rounded border object-fit-contain bg-white flex-shrink-0" style="width: 38px; height: 38px;">'
            + '<div class="min-w-0"><div class="fw-bold text-dark small text-truncate"></div>'
            + '<div class="text-danger fw-semibold" style="font-size: 0.72rem;"></div></div></div>'
            + '<button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0" title="Retirer"><i class="fas fa-times"></i></button>';
        row.querySelector('.fw-bold').textContent = p.name;
        row.querySelector('.text-danger').textContent = p.price;
        row.querySelector('button').onclick = function () { row.remove(); };
        linkedListBox.appendChild(row);
        if (linkedResultsBox) linkedResultsBox.classList.add('d-none');
        if (linkedSearchInp) linkedSearchInp.value = '';
    };

    async function searchLinkedProducts() {
        if (!linkedSearchInp || !linkedResultsBox) return;
        var q = linkedSearchInp.value.trim();
        if (q.length < 2) {
            linkedResultsBox.classList.add('d-none');
            return;
        }
        linkedResultsBox.classList.remove('d-none');
        linkedResultsBox.innerHTML = '<div class="p-2 text-center small text-muted"><i class="fas fa-spinner fa-spin me-1"></i>Recherche...</div>';
        try {
            var res = await fetch(@json(route('articles.search-products', [], false)) + '?q=' + encodeURIComponent(q), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = await res.json();
            var list = data.products || [];
            if (!list.length) {
                linkedResultsBox.innerHTML = '<div class="p-2 text-center small text-muted">Aucun produit trouvé.</div>';
                return;
            }
            linkedResultsBox.innerHTML = '';
            list.forEach(function (p) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-2 py-2';
                btn.innerHTML = '<div class="d-flex align-items-center gap-2 min-w-0">'
                    + '<img src="' + p.image + '" class="rounded border object-fit-contain bg-white" style="width:32px;height:32px;">'
                    + '<div class="min-w-0"><div class="fw-semibold text-dark small text-truncate"></div>'
                    + '<div class="text-danger" style="font-size:0.72rem;"></div></div></div>'
                    + '<span class="badge bg-dark rounded-pill">+ Associer</span>';
                btn.querySelector('.fw-semibold').textContent = p.name;
                btn.querySelector('.text-danger').textContent = p.price;
                btn.onclick = function () { window.attachLinkedProduct(p); };
                linkedResultsBox.appendChild(btn);
            });
        } catch (e) {
            linkedResultsBox.innerHTML = '<div class="p-2 text-center small text-danger">Erreur.</div>';
        }
    }

    if (linkedSearchInp) {
        linkedSearchInp.addEventListener('input', function () {
            clearTimeout(linkedSearchTimer);
            linkedSearchTimer = setTimeout(searchLinkedProducts, 250);
        });
    }

    var prodSearch = document.getElementById('artProdSearchInput');
    if (prodSearch) {
        prodSearch.addEventListener('input', function () {
            clearTimeout(artProdSearchTimer);
            artProdSearchTimer = setTimeout(searchArticleProducts, 250);
        });
        prodSearch.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(artProdSearchTimer);
                searchArticleProducts();
            }
        });
    }
    var modalEl = document.getElementById('articleProductPickerModal');
    if (modalEl) {
        modalEl.addEventListener('show.bs.modal', saveArticleSelection);
        modalEl.addEventListener('shown.bs.modal', function () {
            searchArticleProducts();
            if (prodSearch) prodSearch.focus();
        });
    }
});
</script>
@endsection
