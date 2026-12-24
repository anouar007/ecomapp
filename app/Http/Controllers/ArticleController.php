<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ArticleController extends Controller
{
    public const DEFAULT_CATEGORIES = [
        'Actualités',
        'Guides d\'achat',
        'Tutoriels',
        'Tests & Avis',
        'Conseils Pro',
        'Nouveautés',
    ];

    /**
     * Dashboard: List and filter articles.
     */
    public function index(Request $request)
    {
        $query = Article::query()->with('author:id,name');

        if ($request->filled('search')) {
            $term = trim((string) $request->search);
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                  ->orWhere('slug', 'like', "%{$term}%")
                  ->orWhere('category', 'like', "%{$term}%")
                  ->orWhere('tags', 'like', "%{$term}%")
                  ->orWhere('excerpt', 'like', "%{$term}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', (string) $request->category);
        }

        $status = (string) $request->input('status', 'all');
        if ($status === 'published') {
            $query->where('is_published', true);
        } elseif ($status === 'draft') {
            $query->where('is_published', false);
        }

        $articles = $query->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => Article::count(),
            'published' => Article::where('is_published', true)->count(),
            'draft' => Article::where('is_published', false)->count(),
            'views' => (int) Article::sum('views_count'),
        ];

        $categoryItems = ArticleCategory::orderBy('name')->get();
        $articleCountsByCat = Article::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $categories = $categoryItems->pluck('name')
            ->merge($articleCountsByCat->keys())
            ->unique()
            ->sort()
            ->values();

        if ($request->ajax() || $request->boolean('ajax')) {
            return response()->json([
                'success' => true,
                'html' => view('articles.partials.table', compact('articles'))->render(),
                'stats' => $stats,
            ]);
        }

        return view('articles.index', compact('articles', 'stats', 'categories', 'categoryItems', 'articleCountsByCat', 'status'));
    }

    /**
     * Dashboard: Show create form.
     */
    public function create()
    {
        $categories = ArticleCategory::orderBy('name')->pluck('name')->all();
        return view('articles.form', [
            'article' => new Article([
                'is_published' => true,
                'published_at' => now(),
                'category' => $categories[0] ?? 'Actualités',
            ]),
            'categories' => $categories,
            'isEdit' => false,
        ]);
    }

    /**
     * Dashboard: Store a new article.
     */
    public function store(Request $request)
    {
        $validated = $this->validateArticle($request);

        $slug = !empty($validated['slug'])
            ? Article::generateUniqueSlug($validated['slug'])
            : Article::generateUniqueSlug($validated['title']);

        $imagePath = null;
        if ($request->hasFile('featured_image')) {
            $imagePath = $request->file('featured_image')->store('articles', 'public');
        }

        $isPublished = $request->boolean('is_published');

        $categoryName = trim((string) ($validated['category'] ?? ''));
        if ($categoryName !== '') {
            ArticleCategory::firstOrCreate(['name' => $categoryName]);
        }

        $article = Article::create([
            'title' => $validated['title'],
            'slug' => $slug,
            'category' => $categoryName !== '' ? $categoryName : null,
            'excerpt' => $validated['excerpt'] ?? null,
            'content' => $validated['content'],
            'featured_image' => $imagePath,
            'tags' => $validated['tags'] ?? null,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'meta_keywords' => $validated['meta_keywords'] ?? null,
            'is_published' => $isPublished,
            'published_at' => $validated['published_at'] ?? ($isPublished ? now() : null),
            'author_id' => auth()->id(),
            'review_rating' => $validated['review_rating'] ?? null,
            'review_pros' => $validated['review_pros'] ?? null,
            'review_cons' => $validated['review_cons'] ?? null,
        ]);

        $productIds = array_values(array_unique(array_filter(array_map('intval', $validated['product_ids'] ?? []))));
        $article->products()->sync($productIds);

        if (class_exists(ActivityLog::class)) {
            ActivityLog::log('created', $article, ['title' => $article->title], "Article créé : « {$article->title} »");
        }

        return redirect()
            ->route('articles.index')
            ->with('success', "L'article « {$article->title} » a été créé avec succès.");
    }

    /**
     * Dashboard: Show edit form.
     */
    public function edit(Article $article)
    {
        $article->load(['products' => function ($q) {
            $q->select(['products.id', 'products.name', 'products.slug', 'products.sku', 'products.price', 'products.image'])
              ->with(['primaryImage:id,product_id,image_path,is_primary', 'images:id,product_id,image_path,is_primary,sort_order']);
        }]);

        $categories = ArticleCategory::orderBy('name')->pluck('name')
            ->when($article->category, fn ($c) => $c->push($article->category))
            ->unique()
            ->values()
            ->all();

        return view('articles.form', [
            'article' => $article,
            'categories' => $categories,
            'isEdit' => true,
        ]);
    }

    /**
     * Dashboard: Update an article.
     */
    public function update(Request $request, Article $article)
    {
        $validated = $this->validateArticle($request, $article->id);

        $slug = !empty($validated['slug'])
            ? Article::generateUniqueSlug($validated['slug'], $article->id)
            : Article::generateUniqueSlug($validated['title'], $article->id);

        $imagePath = $article->featured_image;
        if ($request->boolean('remove_image') && $imagePath && !Str::startsWith($imagePath, ['http://', 'https://', 'images/'])) {
            Storage::disk('public')->delete($imagePath);
            $imagePath = null;
        }
        if ($request->hasFile('featured_image')) {
            if ($imagePath && !Str::startsWith($imagePath, ['http://', 'https://', 'images/'])) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('featured_image')->store('articles', 'public');
        }

        $isPublished = $request->boolean('is_published');

        $categoryName = trim((string) ($validated['category'] ?? ''));
        if ($categoryName !== '') {
            ArticleCategory::firstOrCreate(['name' => $categoryName]);
        }

        $article->update([
            'title' => $validated['title'],
            'slug' => $slug,
            'category' => $categoryName !== '' ? $categoryName : null,
            'excerpt' => $validated['excerpt'] ?? null,
            'content' => $validated['content'],
            'featured_image' => $imagePath,
            'tags' => $validated['tags'] ?? null,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'meta_keywords' => $validated['meta_keywords'] ?? null,
            'is_published' => $isPublished,
            'published_at' => $validated['published_at'] ?? ($isPublished ? ($article->published_at ?? now()) : null),
            'review_rating' => $validated['review_rating'] ?? null,
            'review_pros' => $validated['review_pros'] ?? null,
            'review_cons' => $validated['review_cons'] ?? null,
        ]);

        $productIds = array_values(array_unique(array_filter(array_map('intval', $validated['product_ids'] ?? []))));
        $article->products()->sync($productIds);
        Article::clearSeoCaches();

        if (class_exists(ActivityLog::class)) {
            ActivityLog::log('updated', $article, ['title' => $article->title], "Article mis à jour : « {$article->title} »");
        }

        return redirect()
            ->route('articles.index')
            ->with('success', "L'article « {$article->title} » a été mis à jour.");
    }

    /**
     * Dashboard: Create a new article category via AJAX.
     */
    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ], [
            'name.required' => 'Veuillez saisir le nom de la catégorie.',
        ]);

        $name = trim($validated['name']);
        $existing = ArticleCategory::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();
        $category = $existing ?: ArticleCategory::create(['name' => $name]);

        return response()->json([
            'success' => true,
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ],
            'already_existed' => (bool) $existing,
        ]);
    }

    /**
     * Dashboard: Delete an article category via AJAX.
     */
    public function destroyCategory(ArticleCategory $articleCategory)
    {
        $articleCategory->delete();

        return response()->json([
            'success' => true,
        ]);
    }

    /**
     * Dashboard: Upload an inline image from the article editor.
     */
    public function uploadEditorImage(Request $request)
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:5120'],
        ]);

        $path = $request->file('image')->store('articles/inline', 'public');

        return response()->json([
            'success' => true,
            'url' => asset('storage/' . ltrim($path, '/')),
        ]);
    }

    /**
     * Dashboard: Search active products to insert internal SEO links/cards into articles.
     */
    public function searchProducts(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $query = \App\Models\Product::query()
            ->where('status', 'active')
            ->with(['primaryImage:id,product_id,image_path,is_primary', 'images:id,product_id,image_path,is_primary,sort_order'])
            ->select(['id', 'name', 'slug', 'sku', 'price', 'image']);

        if ($q !== '') {
            if (class_exists(\App\Services\ProductSearchService::class)) {
                $matchedIds = \App\Services\ProductSearchService::getSearchProductIds(search: $q, activeOnly: true);
                if (empty($matchedIds)) {
                    return response()->json(['products' => []]);
                }
                $idList = implode(',', array_map('intval', array_slice($matchedIds, 0, 15)));
                $query->whereIn('id', array_slice($matchedIds, 0, 15))
                      ->orderByRaw("FIELD(id, {$idList})");
            } else {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('sku', 'like', "%{$q}%");
                })->latest('id');
            }
        } else {
            $query->latest('id');
        }

        $products = $query->limit(12)
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => html_entity_decode((string) $p->name, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'sku' => (string) ($p->sku ?? ''),
                'price' => number_format((float) $p->price, 0, ',', ' ') . ' DH',
                'url' => route('shop.show', $p->slug ?: $p->id),
                'image' => $p->thumbnail,
            ]);

        return response()->json(['products' => $products]);
    }

    /**
     * Dashboard: Toggle published status via AJAX.
     */
    public function togglePublish(Article $article)
    {
        $newState = !$article->is_published;
        $article->update([
            'is_published' => $newState,
            'published_at' => $newState ? ($article->published_at ?? now()) : $article->published_at,
        ]);

        return response()->json([
            'success' => true,
            'is_published' => $article->is_published,
            'message' => $article->is_published ? 'Article publié sur le site.' : 'Article passé en brouillon.',
        ]);
    }

    /**
     * Dashboard: Delete an article.
     */
    public function destroy(Article $article)
    {
        $title = $article->title;
        if ($article->featured_image && !Str::startsWith($article->featured_image, ['http://', 'https://', 'images/'])) {
            Storage::disk('public')->delete($article->featured_image);
        }
        $article->delete();

        if (class_exists(ActivityLog::class)) {
            ActivityLog::log('deleted', null, ['title' => $title], "Article supprimé : « {$title} »");
        }

        return redirect()
            ->route('articles.index')
            ->with('success', "L'article « {$title} » a été supprimé.");
    }

    /**
     * Frontend: Public Articles / Blog listing page.
     */
    public function publicIndex(Request $request)
    {
        $query = Article::published()->with('author:id,name');

        if ($request->filled('q')) {
            $term = trim((string) $request->q);
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                  ->orWhere('excerpt', 'like', "%{$term}%")
                  ->orWhere('tags', 'like', "%{$term}%")
                  ->orWhere('category', 'like', "%{$term}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', (string) $request->category);
        }

        if ($request->filled('tag')) {
            $tag = trim((string) $request->tag);
            $query->where('tags', 'like', "%{$tag}%");
        }

        $articles = $query->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $categories = Article::published()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        $popularArticles = Article::published()
            ->select(['id', 'title', 'slug', 'featured_image', 'category', 'published_at', 'created_at', 'views_count'])
            ->orderByDesc('views_count')
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();

        $popularTags = Article::published()
            ->whereNotNull('tags')
            ->where('tags', '!=', '')
            ->pluck('tags')
            ->flatMap(fn ($t) => array_map('trim', explode(',', (string) $t)))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->keys()
            ->take(12)
            ->values();

        return view('frontend.articles.index', compact('articles', 'categories', 'popularArticles', 'popularTags'));
    }

    /**
     * Frontend: Public single article detail page with full SEO, OpenGraph, and JSON-LD Article schema.
     */
    public function publicShow(Request $request, string $slug)
    {
        $canPreview = auth()->check() && (auth()->user()->hasAnyRole(['Admin', 'Super Admin']) || auth()->user()->can('manage_content'));

        $articleQuery = Article::with([
            'author:id,name',
            'products' => function ($q) {
                $q->where('products.status', 'active')
                  ->select(['products.id', 'products.name', 'products.slug', 'products.sku', 'products.price', 'products.image'])
                  ->with(['primaryImage:id,product_id,image_path,is_primary', 'images:id,product_id,image_path,is_primary,sort_order']);
            },
        ])->where('slug', $slug);
        if (!($canPreview && $request->boolean('preview'))) {
            $articleQuery->published();
        }

        $article = $articleQuery->firstOrFail();

        if (!($canPreview && $request->boolean('preview'))) {
            $article->increment('views_count');
        }

        $relatedArticles = Article::published()
            ->where('id', '!=', $article->id)
            ->when($article->category, fn ($q) => $q->orderByRaw('CASE WHEN category = ? THEN 0 ELSE 1 END', [$article->category]))
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return view('frontend.articles.show', compact('article', 'relatedArticles'));
    }

    private function validateArticle(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'content' => ['required', 'string'],
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:5120'],
            'tags' => ['nullable', 'string', 'max:500'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'meta_keywords' => ['nullable', 'string', 'max:500'],
            'published_at' => ['nullable', 'date'],
            'review_rating' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'review_pros' => ['nullable', 'string', 'max:2000'],
            'review_cons' => ['nullable', 'string', 'max:2000'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
        ], [
            'title.required' => 'Le titre de l\'article est obligatoire.',
            'content.required' => 'Le contenu de l\'article est obligatoire.',
            'featured_image.image' => 'Le fichier doit être une image valide (JPG, PNG, WebP).',
            'featured_image.max' => 'L\'image ne doit pas dépasser 5 Mo.',
        ]);
    }
}
