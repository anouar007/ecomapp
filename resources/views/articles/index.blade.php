@extends('layouts.app')

@section('title', 'Articles & Blog SEO')

@section('content')
<div class="container-fluid py-3 py-md-4 px-3 px-md-4">
    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h4 fw-bold text-dark mb-1">
                <i class="fas fa-newspaper text-danger me-2"></i>Articles & Blog SEO
            </h1>
            <p class="text-muted small mb-0">
                Créez et publiez des articles, guides et actualités pour améliorer votre référencement Google et informer vos clients.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-outline-dark btn-sm rounded-3 px-3 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#articleCategoriesModal">
                <i class="fas fa-folder-open me-1"></i> Catégories
            </button>
            <a href="{{ route('articles.public.index') }}" target="_blank" class="btn btn-outline-secondary btn-sm rounded-3 px-3 py-2 fw-semibold">
                <i class="fas fa-external-link-alt me-1"></i> Voir le blog public
            </a>
            <a href="{{ route('articles.create') }}" class="btn btn-danger btn-sm rounded-3 px-3 py-2 fw-semibold shadow-sm">
                <i class="fas fa-plus me-1"></i> Nouvel article
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-3" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- KPI Summary --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body py-3 px-3">
                    <div class="text-muted small fw-semibold mb-1">Total articles</div>
                    <div class="h4 fw-bold text-dark mb-0" id="artStatTotal">{{ $stats['total'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body py-3 px-3">
                    <div class="text-muted small fw-semibold mb-1">Publiés</div>
                    <div class="h4 fw-bold text-success mb-0" id="artStatPublished">{{ $stats['published'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body py-3 px-3">
                    <div class="text-muted small fw-semibold mb-1">Brouillons</div>
                    <div class="h4 fw-bold text-warning mb-0" id="artStatDraft">{{ $stats['draft'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body py-3 px-3">
                    <div class="text-muted small fw-semibold mb-1">Vues totales</div>
                    <div class="h4 fw-bold text-primary mb-0" id="artStatViews">{{ number_format($stats['views'], 0, ',', ' ') }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-search"></i></span>
                        <input type="text"
                               id="artSearchInput"
                               class="form-control border-start-0 bg-light"
                               value="{{ request('search') }}"
                               placeholder="Rechercher par titre, catégorie, tag...">
                        <button type="button" class="btn btn-dark px-3" id="artSearchBtn">Filtrer</button>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <select id="artCategorySelect" class="form-select bg-light">
                        <option value="">Toutes les catégories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-4 d-flex justify-content-md-end gap-1 flex-wrap">
                    <button type="button" class="btn btn-sm rounded-pill px-3 art-status-btn {{ $status === 'all' ? 'btn-dark' : 'btn-outline-secondary' }}" data-status="all">Tous</button>
                    <button type="button" class="btn btn-sm rounded-pill px-3 art-status-btn {{ $status === 'published' ? 'btn-success' : 'btn-outline-secondary' }}" data-status="published">Publiés</button>
                    <button type="button" class="btn btn-sm rounded-pill px-3 art-status-btn {{ $status === 'draft' ? 'btn-warning' : 'btn-outline-secondary' }}" data-status="draft">Brouillons</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Articles List Container (AJAX refreshed) --}}
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div id="articlesTableContainer">
            @include('articles.partials.table', ['articles' => $articles])
        </div>
    </div>
</div>

{{-- Manage Article Categories Modal --}}
<div class="modal fade" id="articleCategoriesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold"><i class="fas fa-folder-open text-danger me-2"></i>Gérer les catégories d'articles</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="input-group mb-3">
                    <input type="text" id="modalNewCatInput" class="form-control" placeholder="Nouvelle catégorie (ex: Drones, Tests...)">
                    <button type="button" class="btn btn-danger fw-semibold" id="modalNewCatBtn" onclick="createCategoryFromModal()">
                        <i class="fas fa-plus me-1"></i>Ajouter
                    </button>
                </div>

                <div id="modalCatList" class="list-group list-group-flush">
                    @foreach($categoryItems as $catItem)
                        @php $cnt = (int) ($articleCountsByCat[$catItem->name] ?? 0); @endphp
                        <div class="list-group-item d-flex align-items-center justify-content-between px-0 py-2" id="artCatRow-{{ $catItem->id }}">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-semibold text-dark">{{ $catItem->name }}</span>
                                <span class="badge bg-light text-secondary border rounded-pill">{{ $cnt }} {{ $cnt > 1 ? 'articles' : 'article' }}</span>
                            </div>
                            <button type="button"
                                    class="btn btn-sm btn-outline-danger"
                                    onclick="deleteCategoryFromModal({{ $catItem->id }}, @json($catItem->name))"
                                    title="Supprimer cette catégorie">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var indexUrl = @json(route('articles.index'));
    var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    var currentStatus = @json($status);

    var searchInput = document.getElementById('artSearchInput');
    var searchBtn = document.getElementById('artSearchBtn');
    var catSelect = document.getElementById('artCategorySelect');
    var tableContainer = document.getElementById('articlesTableContainer');

    async function fetchArticles(pageUrl) {
        var url = new URL(pageUrl || indexUrl, window.location.origin);
        url.searchParams.set('ajax', '1');
        var q = searchInput ? searchInput.value.trim() : '';
        var cat = catSelect ? catSelect.value : '';
        if (q) url.searchParams.set('search', q); else url.searchParams.delete('search');
        if (cat) url.searchParams.set('category', cat); else url.searchParams.delete('category');
        if (currentStatus && currentStatus !== 'all') url.searchParams.set('status', currentStatus); else url.searchParams.delete('status');

        try {
            var res = await fetch(url.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = await res.json();
            if (data.success && tableContainer) {
                tableContainer.innerHTML = data.html;
                if (data.stats) {
                    document.getElementById('artStatTotal').textContent = data.stats.total;
                    document.getElementById('artStatPublished').textContent = data.stats.published;
                    document.getElementById('artStatDraft').textContent = data.stats.draft;
                    document.getElementById('artStatViews').textContent = Number(data.stats.views).toLocaleString('fr-FR');
                }
            }
        } catch (e) {
            console.error(e);
        }
    }

    if (searchBtn) searchBtn.addEventListener('click', function () { fetchArticles(); });
    if (catSelect) catSelect.addEventListener('change', function () { fetchArticles(); });
    if (searchInput) {
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                fetchArticles();
            }
        });
        searchInput.addEventListener('input', function (e) {
            if (searchInput.value.endsWith(' ') || searchInput.value === '') {
                fetchArticles();
            }
        });
        searchInput.addEventListener('blur', function () { fetchArticles(); });
    }

    document.querySelectorAll('.art-status-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            currentStatus = btn.dataset.status || 'all';
            document.querySelectorAll('.art-status-btn').forEach(function (b) {
                b.className = 'btn btn-sm rounded-pill px-3 art-status-btn btn-outline-secondary';
            });
            btn.className = 'btn btn-sm rounded-pill px-3 art-status-btn ' + (currentStatus === 'published' ? 'btn-success' : (currentStatus === 'draft' ? 'btn-warning' : 'btn-dark'));
            fetchArticles();
        });
    });

    document.addEventListener('click', function (e) {
        var pageLink = e.target.closest('#articlesTableContainer .pagination a');
        if (pageLink) {
            e.preventDefault();
            fetchArticles(pageLink.href);
        }
    });

    window.toggleArticlePublish = async function (id, btn) {
        if (!btn) return;
        btn.disabled = true;
        try {
            var res = await fetch(@json(url('/dashboard/articles')) + '/' + id + '/toggle-publish', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            var data = await res.json();
            if (data.success) {
                fetchArticles();
            }
        } finally {
            btn.disabled = false;
        }
    };

    window.createCategoryFromModal = async function () {
        var inp = document.getElementById('modalNewCatInput');
        var btn = document.getElementById('modalNewCatBtn');
        var list = document.getElementById('modalCatList');
        var filterSel = document.getElementById('artCategorySelect');
        var name = (inp?.value || '').trim();
        if (!name) { if (inp) inp.focus(); return; }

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
            if (data.success && data.category) {
                if (!data.already_existed && list) {
                    var row = document.createElement('div');
                    row.className = 'list-group-item d-flex align-items-center justify-content-between px-0 py-2';
                    row.id = 'artCatRow-' + data.category.id;
                    row.innerHTML = '<div class="d-flex align-items-center gap-2">'
                        + '<span class="fw-semibold text-dark"></span>'
                        + '<span class="badge bg-light text-secondary border rounded-pill">0 article</span></div>'
                        + '<button type="button" class="btn btn-sm btn-outline-danger" title="Supprimer cette catégorie"><i class="fas fa-trash"></i></button>';
                    row.querySelector('.fw-semibold').textContent = data.category.name;
                    row.querySelector('button').onclick = function () { deleteCategoryFromModal(data.category.id, data.category.name); };
                    list.appendChild(row);
                }
                if (filterSel && !Array.from(filterSel.options).some(function (o) { return o.value === data.category.name; })) {
                    filterSel.add(new Option(data.category.name, data.category.name));
                }
                if (inp) inp.value = '';
            }
        } finally {
            if (btn) btn.disabled = false;
        }
    };

    window.deleteCategoryFromModal = async function (catId, catName) {
        if (!confirm('Supprimer la catégorie « ' + catName + ' » ?')) return;
        try {
            var res = await fetch(@json(url('/dashboard/articles/categories', [], false) ?? '/dashboard/articles/categories') + '/' + catId, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            var data = await res.json();
            if (data.success) {
                var row = document.getElementById('artCatRow-' + catId);
                if (row) row.remove();
            }
        } catch (e) {
            alert('Erreur lors de la suppression.');
        }
    };

    window.copyArticleLink = function (pathOrUrl, btn) {
        var directUrl = pathOrUrl;
        try {
            var parsed = new URL(pathOrUrl, window.location.origin);
            directUrl = window.location.origin + parsed.pathname;
        } catch (e) {}

        function markDone() {
            var orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check text-success"></i>';
            setTimeout(function () { btn.innerHTML = orig; }, 1400);
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(directUrl).then(markDone).catch(function () {
                var ta = document.createElement('textarea');
                ta.value = directUrl;
                ta.style.position = 'fixed';
                ta.style.top = '-9999px';
                document.body.appendChild(ta);
                ta.select();
                try { if (document.execCommand('copy')) markDone(); } finally { document.body.removeChild(ta); }
            });
        } else {
            var ta = document.createElement('textarea');
            ta.value = directUrl;
            ta.style.position = 'fixed';
            ta.style.top = '-9999px';
            document.body.appendChild(ta);
            ta.select();
            try { if (document.execCommand('copy')) markDone(); } finally { document.body.removeChild(ta); }
        }
    };
});
</script>
@endsection
