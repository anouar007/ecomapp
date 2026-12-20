<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Picks the products we put in front of shoppers who did not search for them:
 * "Ça va avec" after an add, the "Complétez votre setup" band in the shop grid,
 * the "Les clients ont aussi pris" rail and the accessory checkbox on the product page.
 *
 * Everything returned is active, in stock and priced.
 */
class CrossSellService
{
    /** Department of the product added → departments whose items go with it, in order. */
    private const GOES_WITH = [
        'camera'                      => ['carte-memoire-lecteur', 'son', 'sacs-de-camera'],
        'objectifs'                   => ['filtres-nd-cpl-polarise', 'kit-de-nettoyage', 'sacs-de-camera'],
        'stabilisateurs'              => ['carte-memoire-lecteur', 'sacs-de-camera', 'son'],
        'son'                         => ['lumieres-materiel-de-studio', 'trepieds', 'sacs-de-camera'],
        'materiel-de-podcast'         => ['son', 'lumieres-materiel-de-studio', 'trepieds'],
        'lumieres-materiel-de-studio' => ['trepieds', 'son', 'sacs-de-camera'],
        'trepieds'                    => ['sacs-de-camera', 'lumieres-materiel-de-studio', 'kit-de-nettoyage'],
        'accessoires-insta360'        => ['carte-memoire-lecteur', 'sacs-de-camera', 'kit-de-nettoyage'],
    ];

    private const DEFAULT_GOES_WITH = ['carte-memoire-lecteur', 'sacs-de-camera', 'kit-de-nettoyage'];

    /**
     * Batteries and chargers are never suggested automatically: the catalogue does not say
     * which body each one fits, and a wrong battery is worse than no suggestion.
     */
    private const BRAND_LOCKED = ['batterie-chargeur'];

    /** Typical price of a sensible pick in each department, in DH. */
    private const TARGET_PRICE = [
        'carte-memoire-lecteur' => 500, 'son' => 2900, 'sacs-de-camera' => 1200, 'trepieds' => 900,
        'filtres-nd-cpl-polarise' => 600, 'kit-de-nettoyage' => 400, 'lumieres-materiel-de-studio' => 1500,
    ];

    /** Name patterns that keep each department to its core items. */
    private const NAME_HINTS = [
        'carte-memoire-lecteur'       => ['Carte mémoire%', 'Carte Memoire%', 'SanDisk%', 'Lexar%', 'Sony CFexpress%', 'Sony TOUGH%'],
        'son'                         => ['DJI Mic%', 'RODE VideoMic%', 'RODE Wireless%', 'Hollyland Lark%', 'Godox WMic%', '%Micro %', 'Micro %'],
        'filtres-nd-cpl-polarise'     => ['%filtre%', '%Filter%'],
        'trepieds'                    => ['Trépied%', 'Trepied%', '%Tripod%', 'Pied %', '%Light Stand%', '%Monopode%'],
        'batterie-chargeur'           => ['%Batterie%', '%Battery%'],
        'sacs-de-camera'              => ['%Sac %', 'Sac%', '%Sling%', '%Backpack%', '%Sac à dos%', '%Valise%'],
        'lumieres-materiel-de-studio' => ['%LED%', '%Softbox%', '%Panneau%'],
    ];

    /** Words that mark parts, adapters and model-specific items: never suggested on their own. */
    private const NAME_EXCLUDES = ['%adaptateur%', '%câble%', '%cable%', '%factice%', '%plaque%', '%station%', '%chargeur%',
        '%pince%', '%plateforme%', '%support%', '%étui%', '%etui%', '% pour %', '%bonnette%', '%HJA%', '%TRS%', '%boompole%',
        '%Mavic%', '%Air 2%', '%Osmo%', '%Pocket%', '%GoPro%', '%iPhone%', '%Phone%', '%Mobile%', '%Desktop%', '%Clavier%', '%Insta360%'];

    /** Accessory brands shoppers already trust, shown first when nothing else decides. */
    private const TRUSTED = ['%Sony%', '%SanDisk%', '%Peak Design%', 'DJI%', 'RODE%', 'Godox%', 'SmallRig%', 'Manfrotto%', '%Lexar%'];

    /** Small, frequently forgotten items for the shop grid band and the rail. */
    private const SETUP_DEPARTMENTS = ['carte-memoire-lecteur', 'sacs-de-camera', 'son', 'kit-de-nettoyage', 'trepieds'];

    /**
     * Up to $limit products that go with $product, one per department,
     * same brand first, never something already in the cart.
     */
    public static function goesWith(Product $product, int $limit = 3, array $excludeIds = [], array $skipDepartments = []): Collection
    {
        $slug = $product->productCategory?->slug;
        $departments = self::GOES_WITH[$slug] ?? self::DEFAULT_GOES_WITH;
        $exclude = array_values(array_unique(array_merge($excludeIds, [$product->id])));

        $picked = collect();
        foreach ($departments as $dept) {
            if ($picked->count() >= $limit) {
                break;
            }
            if (in_array($dept, self::BRAND_LOCKED, true) || in_array($dept, $skipDepartments, true)) {
                continue;
            }
            $query = self::inDepartment($dept)
                ->whereNotIn('products.id', array_merge($exclude, $picked->pluck('id')->all()))
                // Accessories should cost less than what they go with
                ->when((float) $product->price > 0, fn ($q) => $q->where('products.price', '<', (float) $product->price));

            $item = self::rank($query, $dept)->first();
            if ($item) {
                $picked->push($item);
            }
        }

        return $picked;
    }

    private static function inDepartment(string $dept)
    {
        $query = self::available()->whereHas('productCategory', fn ($c) => $c->where('slug', $dept));
        if (!empty(self::NAME_HINTS[$dept])) {
            $query->where(function ($q) use ($dept) {
                foreach (self::NAME_HINTS[$dept] as $pattern) {
                    $q->orWhere('products.name', 'like', $pattern);
                }
            });
        }
        foreach (self::NAME_EXCLUDES as $pattern) {
            $query->where('products.name', 'not like', $pattern);
        }
        return $query;
    }

    private static function rank($query, string $dept)
    {
        $cases = implode(' OR ', array_fill(0, count(self::TRUSTED), 'products.name LIKE ?'));
        $target = self::TARGET_PRICE[$dept] ?? 800;
        return $query->orderByRaw("(CASE WHEN {$cases} THEN 0 ELSE 1 END)", self::TRUSTED)
            ->orderByDesc('products.views_count')
            ->orderByRaw('ABS(products.price - ?)', [$target]);
    }

    /** Four cheap essentials for the "Complétez votre setup" band. */
    public static function setupBand(int $limit = 4): Collection
    {
        $ids = Cache::remember('crosssell_setup_band_ids', 600, function () use ($limit) {
            $ids = [];
            foreach (self::SETUP_DEPARTMENTS as $dept) {
                if (count($ids) >= $limit) {
                    break;
                }
                $item = self::rank(self::inDepartment($dept)
                    ->whereBetween('products.price', [150, 3500])
                    ->whereNotIn('products.id', $ids), $dept)
                    ->value('products.id');
                if ($item) {
                    $ids[] = $item;
                }
            }
            return $ids;
        });

        return self::byIds($ids);
    }

    /** Popular items under 3 500 DH for the "Les clients ont aussi pris" rail. */
    public static function alsoBought(int $limit = 6, array $excludeIds = []): Collection
    {
        $ids = Cache::remember('crosssell_also_bought_ids', 600, function () {
            $ids = [];
            foreach (['carte-memoire-lecteur', 'son', 'sacs-de-camera', 'trepieds', 'kit-de-nettoyage', 'filtres-nd-cpl-polarise'] as $dept) {
                $more = self::rank(self::inDepartment($dept)
                    ->whereBetween('products.price', [150, 3500])
                    ->whereNotIn('products.id', $ids), $dept)
                    ->limit(2)->pluck('products.id')->all();
                $ids = array_merge($ids, $more);
            }
            return $ids;
        });

        return self::byIds(array_values(array_diff($ids, $excludeIds)))->take($limit)->values();
    }

    /** Departments already covered by an accessory in the cart (cameras and lenses don't count). */
    public static function cartDepartments(): array
    {
        $ids = self::cartProductIds();
        if (empty($ids)) {
            return [];
        }
        $accessoryDepartments = array_unique(array_merge(...array_values(self::GOES_WITH)));

        return Product::whereIn('products.id', $ids)
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->pluck('categories.slug')
            ->unique()
            ->intersect($accessoryDepartments)
            ->values()
            ->all();
    }

    /** Product ids currently in the session cart. */
    public static function cartProductIds(): array
    {
        return collect(session('cart', []))
            ->map(fn ($item, $key) => (int) ($item['product_id'] ?? $key))
            ->unique()->values()->all();
    }

    private static function available()
    {
        return Product::query()
            ->with(['images', 'productCategory', 'brand'])
            ->where('products.status', 'active')
            ->where('products.stock', '>', 0)
            ->where('products.price', '>', 0)
            ->whereDoesntHave('variants');
    }

    private static function byIds(array $ids): Collection
    {
        if (empty($ids)) {
            return collect();
        }
        $items = self::available()->whereIn('products.id', $ids)->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $items->get($id))->filter()->values();
    }
}
