<?php

namespace App\Models;

use App\Http\Middleware\FastGuestPageCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Article extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'category',
        'excerpt',
        'content',
        'featured_image',
        'tags',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'is_published',
        'published_at',
        'author_id',
        'views_count',
        'review_rating',
        'review_pros',
        'review_cons',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'views_count' => 'integer',
        'review_rating' => 'float',
    ];

    protected static function booted(): void
    {
        static::saving(function (Article $article) {
            if (empty($article->slug) && !empty($article->title)) {
                $article->slug = static::generateUniqueSlug($article->title, $article->id);
            }
            if ($article->is_published && empty($article->published_at)) {
                $article->published_at = now();
            }
        });

        static::saved(function () {
            static::clearSeoCaches();
        });

        static::deleted(function () {
            static::clearSeoCaches();
        });
    }

    public static function clearSeoCaches(): void
    {
        try {
            cache()->store('file')->forget('seo_sitemap_xml');
        } catch (\Throwable $e) {
            // ignore
        }
        try {
            if (class_exists(FastGuestPageCache::class)) {
                FastGuestPageCache::flush();
            }
        } catch (\Throwable $e) {
            // ignore
        }
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'article';
        $slug = $base;
        $counter = 2;

        while (static::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('slug', $slug)
            ->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'article_product')->withTimestamps();
    }

    public function getProsListAttribute(): array
    {
        if (empty($this->review_pros)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $this->review_pros))));
    }

    public function getConsListAttribute(): array
    {
        if (empty($this->review_cons)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $this->review_cons))));
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true)
            ->where(function ($q) {
                $q->whereNull('published_at')
                  ->orWhere('published_at', '<=', now());
            });
    }

    public function getImageUrlAttribute(): string
    {
        if (empty($this->featured_image)) {
            return asset('images/about/cat-cameras.jpg');
        }

        if (Str::startsWith($this->featured_image, ['http://', 'https://', '/'])) {
            return $this->featured_image;
        }

        if (Str::startsWith($this->featured_image, 'images/')) {
            return asset($this->featured_image);
        }

        return asset('storage/' . ltrim($this->featured_image, '/'));
    }

    public function getReadingTimeAttribute(): int
    {
        $words = str_word_count(strip_tags((string) $this->content));
        return max(1, (int) ceil($words / 200));
    }

    public function getTagsArrayAttribute(): array
    {
        if (empty($this->tags)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $this->tags))));
    }

    public function getSeoTitleAttribute(): string
    {
        return $this->meta_title ?: $this->title;
    }

    public function getSeoDescriptionAttribute(): string
    {
        if (!empty($this->meta_description)) {
            return $this->meta_description;
        }

        $source = $this->excerpt ?: strip_tags((string) $this->content);
        return Str::limit(trim(preg_replace('/\s+/', ' ', $source)), 160);
    }
}
