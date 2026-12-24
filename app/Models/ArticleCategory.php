<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ArticleCategory extends Model
{
    protected $fillable = ['name', 'slug'];

    protected static function booted(): void
    {
        static::saving(function (ArticleCategory $cat) {
            if (empty($cat->slug) && !empty($cat->name)) {
                $base = Str::slug($cat->name) ?: 'categorie';
                $slug = $base;
                $i = 2;
                while (static::query()
                    ->when($cat->id, fn ($q) => $q->where('id', '!=', $cat->id))
                    ->where('slug', $slug)
                    ->exists()) {
                    $slug = $base . '-' . $i++;
                }
                $cat->slug = $slug;
            }
        });
    }
}
