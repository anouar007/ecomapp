@if($articles->isEmpty())
    <div class="text-center py-5 px-3">
        <div class="mb-3 text-muted" style="font-size: 2.2rem;"><i class="fas fa-newspaper"></i></div>
        <h6 class="fw-bold text-dark mb-1">Aucun article pour le moment</h6>
        <p class="text-muted small mb-3">Créez votre premier article pour booster votre SEO et informer vos clients.</p>
        <a href="{{ route('articles.create') }}" class="btn btn-danger btn-sm rounded-pill px-4">
            <i class="fas fa-plus me-1"></i> Créer un article
        </a>
    </div>
@else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3" style="width: 72px;">Image</th>
                    <th>Article & SEO</th>
                    <th>Catégorie</th>
                    <th class="text-center">Score SEO</th>
                    <th>Statut</th>
                    <th class="text-center">Vues</th>
                    <th>Date</th>
                    <th class="text-end pe-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($articles as $article)
                    @php
                        $publicUrl = route('articles.public.show', $article->slug);
                    @endphp
                    <tr>
                        <td class="ps-3">
                            <img src="{{ $article->image_url }}"
                                 alt="{{ $article->title }}"
                                 class="rounded-3 object-fit-cover border"
                                 style="width: 58px; height: 42px;">
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{{ $article->title }}</div>
                            <div class="small text-muted text-truncate" style="max-width: 380px;">
                                <span class="font-monospace">/articles/{{ $article->slug }}</span>
                                @if($article->excerpt)
                                    · {{ \Illuminate\Support\Str::limit($article->excerpt, 70) }}
                                @endif
                            </div>
                        </td>
                        <td>
                            @if($article->category)
                                <span class="badge bg-light text-dark border">{{ $article->category }}</span>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @php
                                $seoScore = 0;
                                if (mb_strlen((string) $article->title) >= 20) $seoScore += 25;
                                $descLen = mb_strlen((string) ($article->meta_description ?: $article->excerpt));
                                if ($descLen >= 80 && $descLen <= 200) $seoScore += 25;
                                if (str_word_count(strip_tags((string) $article->content)) >= 250) $seoScore += 25;
                                if (!empty($article->featured_image)) $seoScore += 15;
                                if (!empty($article->tags) || !empty($article->meta_keywords)) $seoScore += 10;
                                $seoTone = $seoScore >= 80 ? 'success' : ($seoScore >= 50 ? 'warning' : 'danger');
                            @endphp
                            <span class="badge rounded-pill bg-{{ $seoTone }}-subtle text-{{ $seoTone }} border border-{{ $seoTone }}-subtle fw-bold">
                                {{ $seoScore }}%
                            </span>
                        </td>
                        <td>
                            <button type="button"
                                    onclick="toggleArticlePublish({{ $article->id }}, this)"
                                    class="btn btn-sm rounded-pill px-2.5 fw-semibold {{ $article->is_published ? 'btn-success-subtle text-success border border-success-subtle' : 'btn-warning-subtle text-warning border border-warning-subtle' }}"
                                    title="Cliquer pour changer le statut">
                                <i class="fas {{ $article->is_published ? 'fa-check-circle' : 'fa-clock' }} me-1"></i>
                                {{ $article->is_published ? 'Publié' : 'Brouillon' }}
                            </button>
                        </td>
                        <td class="text-center fw-semibold text-secondary">
                            {{ number_format($article->views_count, 0, ',', ' ') }}
                        </td>
                        <td class="small text-muted">
                            {{ ($article->published_at ?? $article->created_at)?->format('d/m/Y') }}
                        </td>
                        <td class="text-end pe-3">
                            <div class="d-inline-flex align-items-center gap-1">
                                <button type="button"
                                        class="btn btn-sm btn-outline-secondary"
                                        onclick="copyArticleLink(@json($publicUrl), this)"
                                        title="Copier le lien de partage">
                                    <i class="fas fa-share-alt"></i>
                                </button>
                                <a href="{{ $article->is_published ? $publicUrl : ($publicUrl . '?preview=1') }}"
                                   target="_blank"
                                   class="btn btn-sm btn-outline-primary"
                                   title="Voir l'article">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('articles.edit', $article) }}"
                                   class="btn btn-sm btn-outline-dark"
                                   title="Modifier">
                                    <i class="fas fa-pen"></i>
                                </a>
                                <form action="{{ route('articles.destroy', $article) }}"
                                      method="POST"
                                      class="d-inline"
                                      onsubmit="return confirm('Supprimer définitivement cet article ?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($articles->hasPages())
        <div class="p-3 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="small text-muted">
                Affichage de {{ $articles->firstItem() }} à {{ $articles->lastItem() }} sur {{ $articles->total() }} articles
            </div>
            <div>{{ $articles->links() }}</div>
        </div>
    @endif
@endif
