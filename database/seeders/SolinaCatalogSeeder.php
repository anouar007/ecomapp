<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Brand;
use App\Models\Setting;

class SolinaCatalogSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        foreach (['category_product', 'product_product_tag', 'product_tag_assignments', 'product_images', 'product_variants', 'products', 'categories', 'brands'] as $tbl) {
            if (\Illuminate\Support\Facades\Schema::hasTable($tbl)) {
                DB::table($tbl)->truncate();
            }
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $brand = Brand::create([
            'name' => 'Solina Gallery',
            'slug' => 'solina-gallery',
            'description' => 'Créations exclusives d’objets décoratifs et d’art de la table.',
            'status' => 'active',
            'sort_order' => 1,
        ]);

        $categoriesData = [
            [
                'slug' => 'cloches-et-presentoirs',
                'name' => 'Cloches & Présentoirs',
                'icon' => 'fas fa-bell-concierge',
                'image' => 'images/solina/univers-table.jpg',
                'description' => 'Cloches en verre gravé, présentoirs à étages et coupes sur pied aux finitions laiton et métal argenté.',
                'sort_order' => 1,
            ],
            [
                'slug' => 'art-de-la-table',
                'name' => 'Art de la Table',
                'icon' => 'fas fa-utensils',
                'image' => 'images/solina/univers-cadeaux.jpg',
                'description' => 'Porte-couverts ciselés, plateaux miroirs et accessoires de service raffinés pour sublimer vos réceptions.',
                'sort_order' => 2,
            ],
            [
                'slug' => 'sculptures-et-statuettes',
                'name' => 'Sculptures & Statuettes',
                'icon' => 'fas fa-chess-knight',
                'image' => 'images/solina/univers-sculptures.jpg',
                'description' => 'Statuettes décoratives en laiton brossé et pièces sculpturales sur socle bois noble.',
                'sort_order' => 3,
            ],
            [
                'slug' => 'vases-et-luminaire',
                'name' => 'Vases & Bougeoirs',
                'icon' => 'fas fa-seedling',
                'image' => 'images/solina/hero-editorial.jpg',
                'description' => 'Vases cannelés champagne et bougeoirs architecturaux en pierre de travertin et laiton.',
                'sort_order' => 4,
            ],
        ];

        $catMap = [];
        foreach ($categoriesData as $c) {
            $cat = Category::create([
                'name' => $c['name'],
                'name_fr' => $c['name'],
                'name_en' => $c['name'],
                'slug' => $c['slug'],
                'description' => $c['description'],
                'description_fr' => $c['description'],
                'icon' => $c['icon'],
                'image' => $c['image'],
                'status' => 'active',
                'sort_order' => $c['sort_order'],
            ]);
            $catMap[$c['slug']] = $cat;
        }

        $productsData = [
            [
                'name' => 'Présentoir Double Coupelles avec Plateau',
                'slug' => 'presentoir-double-coupelles-avec-plateau',
                'sku' => 'SOL-PRE-001',
                'price' => 500,
                'category_slug' => 'cloches-et-presentoirs',
                'image' => 'images/solina/products/presentoir-double-coupelles.jpg',
                'description' => 'Présentoir sculptural composé de deux coupelles en métal argenté poli ornées de figurines équestres en laiton doré, reposant sur un plateau rectangulaire assorti à pieds boule.',
            ],
            [
                'name' => 'Coupe de Présentation sur Pied',
                'slug' => 'coupe-de-presentation-sur-pied',
                'sku' => 'SOL-COU-002',
                'price' => 250,
                'category_slug' => 'cloches-et-presentoirs',
                'image' => 'images/solina/products/coupe-presentation-pied.jpg',
                'description' => 'Coupe de présentation ronde en métal argenté miroir rehaussée d’une bordure ciselée dorée, d’un piédouche en laiton antique et d’un délicat cheval sculpté.',
            ],
            [
                'name' => 'Statuette Golfeur Décorative',
                'slug' => 'statuette-golfeur-decorative',
                'sku' => 'SOL-STA-003',
                'price' => 950,
                'category_slug' => 'sculptures-et-statuettes',
                'image' => 'images/solina/products/statuette-golfeur.jpg',
                'description' => 'Pièce maîtresse de caractère en laiton massif patiné représentant un golfeur en plein élan, montée sur un socle ovale en bois de noyer foncé.',
            ],
            [
                'name' => 'Cloche de Présentation en Verre Gravé',
                'slug' => 'cloche-de-presentation-en-verre-grave',
                'sku' => 'SOL-CLO-004',
                'price' => 850,
                'category_slug' => 'cloches-et-presentoirs',
                'image' => 'images/solina/products/cloche-verre-grave.jpg',
                'description' => 'Dôme en verre cristallin finement gravé de motifs floraux et étoilés, surmonté d’une prise équestre en laiton doré et accompagné de son plateau assorti.',
            ],
            [
                'name' => 'Porte-Couverts Triple Élégance',
                'slug' => 'porte-couverts-triple-elegance',
                'sku' => 'SOL-ART-005',
                'price' => 400,
                'category_slug' => 'art-de-la-table',
                'image' => 'images/solina/products/porte-couverts-triple.jpg',
                'description' => 'Serviteur de table à trois cylindres en acier poli bordés de frises dorées, blason gravé et poignée centrale sculptée en laiton antique.',
            ],
            [
                'name' => 'Plateau Miroir Bordure Laiton Ciselé',
                'slug' => 'plateau-miroir-bordure-laiton-cisele',
                'sku' => 'SOL-ART-006',
                'price' => 720,
                'category_slug' => 'art-de-la-table',
                'image' => 'images/solina/products/plateau-miroir-laiton.jpg',
                'description' => 'Plateau ovale à fond miroir biseauté ceint d’une galerie ajourée en laiton ciselé à la main avec poignées latérales délicates.',
            ],
            [
                'name' => 'Vase Cannelé Champagne Impérial',
                'slug' => 'vase-cannele-champagne-imperial',
                'sku' => 'SOL-VAS-007',
                'price' => 650,
                'category_slug' => 'vases-et-luminaire',
                'image' => 'images/solina/products/vase-cannele-champagne.jpg',
                'description' => 'Vase architectural à cannelures verticales en laiton brossé finition champagne doux, idéal pour magnifier vos compositions florales.',
            ],
            [
                'name' => 'Duo de Bougeoirs Travertin & Laiton',
                'slug' => 'duo-de-bougeoirs-travertin-et-laiton',
                'sku' => 'SOL-VAS-008',
                'price' => 480,
                'category_slug' => 'vases-et-luminaire',
                'image' => 'images/solina/products/duo-bougeoirs-travertin.jpg',
                'description' => 'Ensemble de deux bougeoirs asymétriques associant la minéralité du travertin beige adouci à l’éclat chaleureux de coupelles en laiton brossé.',
            ],
        ];

        $createdIds = [];
        foreach ($productsData as $idx => $p) {
            $cat = $catMap[$p['category_slug']];
            $prod = Product::create([
                'name' => $p['name'],
                'name_fr' => $p['name'],
                'name_en' => $p['name'],
                'slug' => $p['slug'],
                'sku' => $p['sku'],
                'description' => $p['description'],
                'description_fr' => $p['description'],
                'price' => $p['price'],
                'cost_price' => round($p['price'] * 0.55),
                'stock' => 15,
                'stock_quantity' => 15,
                'min_stock' => 2,
                'low_stock_threshold' => 3,
                'track_inventory' => true,
                'category' => $cat->name,
                'category_id' => $cat->id,
                'brand_id' => $brand->id,
                'image' => $p['image'],
                'status' => 'active',
                'availability_status' => 'in_stock',
                'sort_order' => $idx + 1,
            ]);

            ProductImage::create([
                'product_id' => $prod->id,
                'image_path' => $p['image'],
                'sort_order' => 1,
                'is_primary' => true,
            ]);

            DB::table('category_product')->insertOrIgnore([
                'category_id' => $cat->id,
                'product_id' => $prod->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $createdIds[] = $prod->id;
        }

        Setting::updateOrCreate(
            ['key' => 'home_section_featured_products'],
            ['value' => json_encode($createdIds)]
        );
        Setting::updateOrCreate(
            ['key' => 'home_section_new_arrivals_products'],
            ['value' => json_encode(array_slice($createdIds, 3, 5))]
        );
        Setting::updateOrCreate(
            ['key' => 'company_email'],
            ['value' => 'contact@solinagallery.ma']
        );
        Setting::updateOrCreate(
            ['key' => 'company_address'],
            ['value' => 'Casablanca, Maroc']
        );

        Cache::flush();
    }
}
