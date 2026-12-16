<?php

namespace App\View\Composers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Data shared by the storefront layout (header, search overlay, footer) and the home page.
 */
class StorefrontComposer
{
    /**
     * Categories of the main menu, in display order.
     */
    private const MENU = ['camera', 'objectifs', 'son', 'lumieres-materiel-de-studio', 'stabilisateurs', 'trepieds', 'sacs-de-camera'];

    /**
     * Logo path written by the first seeder, replaced by the brand files.
     */
    private const LEGACY_LOGO = 'images/camera/logo.png';

    private ?array $data = null;

    public function compose(View $view): void
    {
        $view->with($this->data ??= $this->data());
    }

    private function data(): array
    {
        $navCategories = Cache::remember('frontend_nav_categories', 3600, fn () => Category::where('status', 'active')
            ->where('slug', '!=', 'general')
            ->withCount(['products' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('sort_order', 'asc')
            ->get());

        $mainCategories = $navCategories
            ->whereIn('slug', self::MENU)
            ->sortBy(fn ($category) => array_search($category->slug, self::MENU));

        $phone = (string) setting('company_phone', '+212661987654');

        return [
            'navCategories' => $navCategories,
            'mainCategories' => $mainCategories->isNotEmpty() ? $mainCategories : $navCategories->take(7),
            'hasPromotions' => Cache::remember('frontend_has_promotions', 300, fn () => Product::where('status', 'active')->onSale()->exists()),
            'storeName' => setting('app_name', 'Full Frame House'),
            'storePhone' => $phone,
            'storePhoneHref' => 'tel:' . preg_replace('/[^0-9+]/', '', $phone),
            'customLogo' => $this->customLogo(),
        ];
    }

    /**
     * URL of the logo uploaded in the settings, or null to use the brand files.
     */
    private function customLogo(): ?string
    {
        $logo = setting('app_logo');

        if (!$logo || $logo === self::LEGACY_LOGO) {
            return null;
        }

        return asset(str_starts_with($logo, 'http') || str_starts_with($logo, 'images/') ? $logo : 'storage/' . $logo);
    }
}
