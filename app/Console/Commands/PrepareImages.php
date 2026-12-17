<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Support\CardImage;
use Illuminate\Console\Command;

class PrepareImages extends Command
{
    protected $signature = 'images:prepare';

    protected $description = 'Make the light image copies now, so that no visitor waits for them';

    public function handle(): int
    {
        CardImage::withoutTimeLimit();

        $this->withProgressBar(Product::with('images')->where('status', 'active')->lazyById(100), function (Product $product) {
            $product->card_image;
            $product->large_image;
            $product->images->each->large_url;
        });
        Category::whereNotNull('image')->get()->reject->icon_image->each->tile_image;

        $this->newLine();
        $this->info('Images are ready.');

        return self::SUCCESS;
    }
}
