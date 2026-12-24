<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->timestamps();
        });

        $defaults = [
            'Actualités',
            'Guides d\'achat',
            'Tutoriels',
            'Tests & Avis',
            'Conseils Pro',
            'Nouveautés',
        ];

        $existing = DB::table('articles')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category')
            ->all();

        $allNames = collect($defaults)
            ->merge($existing)
            ->map(fn ($n) => trim((string) $n))
            ->filter()
            ->unique(fn ($n) => mb_strtolower($n))
            ->values();

        $now = now();
        foreach ($allNames as $name) {
            $baseSlug = Str::slug($name) ?: 'categorie';
            $slug = $baseSlug;
            $i = 2;
            while (DB::table('article_categories')->where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $i++;
            }
            DB::table('article_categories')->insert([
                'name' => $name,
                'slug' => $slug,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('article_categories');
    }
};
