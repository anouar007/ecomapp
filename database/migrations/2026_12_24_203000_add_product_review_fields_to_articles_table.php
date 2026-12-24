<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->decimal('review_rating', 2, 1)->nullable()->after('tags');
            $table->text('review_pros')->nullable()->after('review_rating');
            $table->text('review_cons')->nullable()->after('review_pros');
        });

        Schema::create('article_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['article_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_product');

        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['review_rating', 'review_pros', 'review_cons']);
        });
    }
};
