<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductReviewArticlesSeeder extends Seeder
{
    public function run(): void
    {
        $authorId = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['Admin', 'Super Admin']))->value('id')
            ?? User::query()->value('id');

        $groups = [
            [
                'category' => 'Tests Caméras & Objectifs',
                'category_ids' => [1, 2, 17],
                'limit' => 10,
                'type' => 'camera_lens',
            ],
            [
                'category' => 'Tests Micros & Audio',
                'category_ids' => [4, 11],
                'limit' => 10,
                'type' => 'mic',
            ],
            [
                'category' => 'Tests Éclairage & Studio',
                'category_ids' => [3],
                'limit' => 10,
                'type' => 'light',
            ],
            [
                'category' => 'Tests Accessoires & Stabilisation',
                'category_ids' => [5, 7, 8, 9, 10, 12, 14],
                'limit' => 10,
                'type' => 'other',
            ],
        ];

        $usedProductIds = [];
        $usedNames = [];
        $createdCount = 0;
        $dayOffset = 0;

        foreach ($groups as $group) {
            ArticleCategory::firstOrCreate(['name' => $group['category']]);

            $candidatesQuery = Product::query()
                ->where('status', 'active')
                ->where('name', 'not like', '%Test%')
                ->where('name', 'not like', '%Invoiceable%')
                ->where('name', 'not like', '%Reviewable%')
                ->where('name', 'not like', '%Demo%')
                ->where('name', 'not like', '%Switch Gigabit%')
                ->where('name', '!=', 'Wireless Mic System')
                ->where('name', '!=', 'Camera Pro 4K')
                ->where('price', '>', 0)
                ->whereNotIn('id', $usedProductIds)
                ->where(function ($q) use ($group) {
                    $q->whereIn('category_id', $group['category_ids'])
                      ->orWhereHas('categories', fn ($sub) => $sub->whereIn('categories.id', $group['category_ids']));
                });

            if ($group['type'] === 'camera_lens') {
                $candidatesQuery
                    ->where('name', 'not like', '%SmallRig%')
                    ->where('name', 'not like', '%Cage%')
                    ->where('name', 'not like', '%Plaque%')
                    ->where(function ($q) {
                        $q->where('name', 'like', '%Sony%')
                          ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', '%Sony%'));
                    })
                    ->orderByRaw('CASE WHEN category_id = 1 THEN 0 ELSE 1 END');
            }

            $candidates = $candidatesQuery
                ->with(['brand:id,name', 'primaryImage:id,product_id,image_path,is_primary', 'images:id,product_id,image_path,is_primary,sort_order'])
                ->orderByDesc('stock')
                ->orderByDesc('id')
                ->limit(40)
                ->get();

            $products = $candidates->filter(function ($p) use (&$usedNames) {
                $key = mb_strtolower(trim(html_entity_decode((string) $p->name, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                if (isset($usedNames[$key])) {
                    return false;
                }
                $usedNames[$key] = true;
                return true;
            })->take($group['limit'])->values();

            foreach ($products as $index => $product) {
                $usedProductIds[] = $product->id;
                $cleanName = html_entity_decode((string) $product->name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $brandName = $product->brand?->name ? trim((string) $product->brand->name) : '';
                $priceFormatted = number_format((float) $product->price, 0, ',', ' ') . ' DH';
                $productPath = '/shop/' . ($product->slug ?: $product->id);
                $thumb = $this->resolveRelativeImage($product);

                $title = Str::limit($this->buildTitle($cleanName, $group['type'], $index), 240, '');
                $slug = Str::slug(Str::limit($title, 180, ''));

                if (Article::where('slug', $slug)->exists()) {
                    $slug = Article::generateUniqueSlug($title);
                }

                [$rating, $pros, $cons, $content, $excerpt, $tags, $metaTitle, $metaDesc, $metaKeywords] =
                    $this->buildArticlePayload($cleanName, $brandName, $priceFormatted, $productPath, $thumb, $group['type'], $group['category'], $index);

                $article = Article::create([
                    'title' => $title,
                    'slug' => $slug,
                    'category' => $group['category'],
                    'excerpt' => $excerpt,
                    'content' => $content,
                    'featured_image' => $thumb,
                    'tags' => $tags,
                    'review_rating' => $rating,
                    'review_pros' => implode("\n", $pros),
                    'review_cons' => implode("\n", $cons),
                    'meta_title' => $metaTitle,
                    'meta_description' => $metaDesc,
                    'meta_keywords' => $metaKeywords,
                    'is_published' => true,
                    'published_at' => now()->subHours($dayOffset * 11 + ($index * 3)),
                    'author_id' => $authorId,
                    'views_count' => rand(24, 240),
                ]);

                $article->products()->sync([$product->id]);
                $createdCount++;
                $dayOffset++;
            }
        }

        Article::clearSeoCaches();

        $this->command?->info("Created {$createdCount} product review articles.");
    }

    private function resolveRelativeImage(Product $product): ?string
    {
        $path = $product->primaryImage?->image_path
            ?? $product->images->first()?->image_path
            ?? $product->image;

        if (empty($path)) {
            return null;
        }

        $path = ltrim((string) $path, '/');
        if (Str::startsWith($path, ['http://', 'https://', 'images/', 'storage/'])) {
            return $path;
        }

        return $path;
    }

    private function buildTitle(string $name, string $type, int $index): string
    {
        $templates = match ($type) {
            'camera_lens' => [
                "Test & Avis {$name} : performances et verdict au Maroc",
                "{$name} : test complet sur le terrain et qualité d'image",
                "Avis Pro sur le {$name} : faut-il l'adopter en 2026 ?",
            ],
            'mic' => [
                "Test Audio {$name} : clarté vocale, portée et avis complet",
                "{$name} : le meilleur choix pour podcast et tournage au Maroc ?",
                "Avis & Test {$name} : prise de son professionnelle sans compromis",
            ],
            'light' => [
                "Test Éclairage {$name} : puissance, rendu IRC et avis studio",
                "{$name} : test complet pour studio photo, vidéo et YouTube",
                "Avis Pro {$name} : un éclairage studio incontournable au Maroc",
            ],
            default => [
                "Test & Avis {$name} : fiabilité et performance au quotidien",
                "{$name} : pourquoi cet équipement est indispensable en tournage",
                "Avis complet {$name} : test pratique chez WINA SHOP Casablanca",
            ],
        };

        return $templates[$index % count($templates)];
    }

    private function buildArticlePayload(
        string $name,
        string $brand,
        string $price,
        string $productPath,
        ?string $thumb,
        string $type,
        string $category,
        int $index
    ): array {
        $ratings = [4.9, 4.8, 4.7, 4.8, 4.6, 4.9, 4.7, 4.8, 4.7, 4.9];
        $rating = $ratings[$index % count($ratings)];

        $imgSrc = $thumb
            ? (Str::startsWith($thumb, ['http://', 'https://'])
                ? $thumb
                : (Str::startsWith($thumb, ['images/', 'storage/']) ? '/' . ltrim($thumb, '/') : '/storage/' . ltrim($thumb, '/')))
            : '/images/about/cat-cameras.jpg';

        $specCopy = match ($type) {
            'camera_lens' => [
                'intro' => "Conçu pour les photographes exigeants, réalisateurs et créateurs de contenu au Maroc, le <strong>{$name}</strong> combine précision optique, réactivité et fiabilité sur le terrain.",
                'design' => "Dès la prise en main, le <strong>{$name}</strong> inspire confiance grâce à une construction soignée, des commandes ergonomiques et une finition pensée pour les longues journées de tournage ou de shooting en extérieur comme en studio.",
                'bullets' => [
                    ['Qualité optique &amp; piqué', 'Rendu net jusque dans les bords avec un contraste naturel et une colorimétrie fidèle.'],
                    ['Réactivité &amp; autofocus', 'Mise au point fluide et silencieuse adaptée aussi bien à la photo d\'action qu\'à la vidéo 4K.'],
                    ['Fiabilité terrain', 'Conception robuste prête pour les productions exigeantes à Casablanca, Marrakech ou en déplacement.'],
                ],
                'perf' => "Sur le terrain, le <strong>{$name}</strong> délivre des images propres avec une excellente gestion des hautes lumières et des détails précis en basse luminosité. Les créateurs apprécieront la constance du rendu et la facilité d'intégration dans un workflow professionnel.",
                'tip' => "Associez le {$name} à une carte mémoire haute vitesse (V60/V90) et à un filtre ND variable pour exploiter pleinement vos grandes ouvertures en plein soleil au Maroc.",
                'profiles' => 'Photographes de portrait et mariage, vidéastes commerciaux, agences de production et créateurs YouTube exigeants.',
                'pros' => ['Piqué et rendu des couleurs professionnels', 'Autofocus rapide, précis et silencieux', 'Construction solide et prise en main équilibrée', 'Disponible avec garantie officielle au Maroc'],
                'cons' => ['Demande des accessoires compatibles de qualité pour en tirer 100 %', 'Stock souvent très demandé au showroom'],
            ],
            'mic' => [
                'intro' => "Une image parfaite perd tout son impact sans un son irréprochable. Le <strong>{$name}</strong> s'impose comme une référence fiable pour obtenir une voix claire, présente et sans parasites.",
                'design' => "Compact, intuitif et rapide à installer, le <strong>{$name}</strong> a été pensé pour les interviews, podcasts, tournages documentaires et vidéos réseaux sociaux où chaque seconde compte.",
                'bullets' => [
                    ['Clarté vocale naturelle', 'Restitution fidèle des fréquences de la voix tout en limitant les bruits ambiants indésirables.'],
                    ['Connectivité universelle', 'Compatibilité rapide avec boîtiers hybrides, caméras cinéma, smartphones et interfaces audio.'],
                    ['Autonomie &amp; mobilité', 'Format léger et endurant pour enregistrer sereinement toute la journée.'],
                ],
                'perf' => "Lors de nos essais au showroom WINA SHOP à Casablanca, le <strong>{$name}</strong> a offert un signal propre avec une excellente marge de gain et zéro décrochage en conditions réelles d'interview et de studio podcast.",
                'tip' => "Surveillez toujours vos niveaux entre -12 dB et -6 dB au casque et utilisez la bonnette anti-vent fournie lors des tournages en extérieur.",
                'profiles' => 'Podcasteurs, journalistes, créateurs TikTok/Reels/YouTube, formateurs et équipes de production audiovisuelle.',
                'pros' => ['Voix nette, chaleureuse et intelligible dès la prise', 'Mise en service immédiate sans réglages complexes', 'Format compact adapté aux tournages mobiles', 'Excellent rapport qualité/prix au Maroc'],
                'cons' => ['Nécessite un bon placement par rapport à la source sonore', 'Prévoir un adaptateur si votre appareil est dépourvu d\'entrée dédiée'],
            ],
            'light' => [
                'intro' => "L'éclairage est la signature visuelle de toute production photo ou vidéo réussie. Le <strong>{$name}</strong> offre une lumière puissante, homogène et fidèle pour sublimer vos sujets.",
                'design' => "Doté d'un châssis robuste et d'une interface claire, le <strong>{$name}</strong> permet d'ajuster rapidement l'intensité et la température de couleur pour s'adapter à chaque ambiance de studio ou de plateau.",
                'bullets' => [
                    ['Indice de rendu des couleurs élevé (IRC/TLCI)', 'Peaux naturelles et couleurs produits exactes sans dominante verte ou magenta.'],
                    ['Contrôle précis de l\'intensité', 'Variation progressive fluide sans scintillement (flicker-free) même à haute cadence d\'images.'],
                    ['Compatibilité modeleurs studio', 'Montage facile avec softboxes, parapluies ou diffuseurs pour sculpter la lumière.'],
                ],
                'perf' => "En configuration studio chez WINA SHOP, le <strong>{$name}</strong> assure un éclairement régulier et silencieux, idéal pour les interviews, packs e-commerce, portraits beauté et plateaux YouTube.",
                'tip' => "Combinez ce projecteur avec une softbox octogonale ou un diffuseur large placé à 45° du sujet pour obtenir des ombres douces et un rendu cinéma immédiat.",
                'profiles' => 'Studios photo &amp; e-commerce, créateurs YouTube, agences de communication et vidéastes corporate.',
                'pros' => ['Lumière fidèle (IRC élevé) pour des tons chair parfaits', 'Réglages simples et précis de la puissance', 'Fonctionnement stable sans scintillement en vidéo', 'Compatible avec les accessoires studio standards'],
                'cons' => ['Prévoir un pied studio stable pour les modeleurs volumineux', 'Accessoires de diffusion parfois vendus séparément'],
            ],
            default => [
                'intro' => "Les détails techniques font la différence sur un tournage professionnel. Le <strong>{$name}</strong> répond aux besoins réels des créateurs à la recherche de stabilité, sécurité et efficacité.",
                'design' => "Fabriqué avec des matériaux durables et bien usinés, le <strong>{$name}</strong> s'intègre facilement dans un rig caméra, un sac de tournage ou un setup studio sans alourdir votre équipement.",
                'bullets' => [
                    ['Ergonomie &amp; sécurité', 'Maintien fiable de votre matériel même lors de mouvements dynamiques ou de longs déplacements.'],
                    ['Gain de temps au montage', 'Fixation et réglage rapides pour rester concentré sur le cadrage et la créativité.'],
                    ['Polyvalence terrain', 'Adapté aussi bien aux configurations légères qu\'aux setups professionnels complets.'],
                ],
                'perf' => "Testé sur plusieurs configurations au showroom WINA SHOP Casablanca, le <strong>{$name}</strong> apporte un vrai confort d'utilisation, une excellente stabilité et une durabilité rassurante au quotidien.",
                'tip' => "Vérifiez toujours l'équilibrage et le serrage de vos fixations avant chaque séquence pour prolonger la durée de vie de votre équipement.",
                'profiles' => 'Vidéastes, photographes nomades, créateurs de contenu, sociétés de production et prestataires événementiels.',
                'pros' => ['Fabrication robuste et finitions précises', 'Installation rapide sur le terrain', 'Améliore nettement le confort et la fiabilité de tournage', 'Disponible immédiatement chez WINA SHOP Maroc'],
                'cons' => ['Vérifier la compatibilité exacte avec votre boîtier ou cage', 'Nécessite un minimum de prise en main pour exploiter tous les réglages'],
            ],
        };

        $embedCard = '<div class="art-embed-card" contenteditable="false">'
            . '<a href="' . e($productPath) . '" target="_blank" rel="noopener" class="art-embed-link">'
            . '<div class="art-embed-media"><img src="' . e($imgSrc) . '" alt="' . e($name) . '"></div>'
            . '<div class="art-embed-info">'
            . '<span class="art-embed-badge">DISPONIBLE CHEZ WINA SHOP</span>'
            . '<div class="art-embed-title">' . e($name) . '</div>'
            . '<div class="art-embed-sub">Garantie officielle · Livraison 24-48h Maroc</div>'
            . '<div class="art-embed-price">' . e($price) . '</div>'
            . '</div>'
            . '<span class="art-embed-cta">Acheter maintenant →</span>'
            . '</a></div>';

        $content = '<h2>Introduction : pourquoi choisir le ' . e($name) . ' ?</h2>'
            . '<p>' . $specCopy['intro'] . ' Proposé au tarif de <strong>' . e($price) . '</strong>, il offre un équilibre remarquable entre performance professionnelle et accessibilité au Maroc.</p>'
            . '<h2>1. Design, ergonomie et qualité de fabrication</h2>'
            . '<p>' . $specCopy['design'] . '</p>'
            . '<h3>Points clés de conception</h3>'
            . '<ul>'
            . '<li><strong>' . $specCopy['bullets'][0][0] . ' :</strong> ' . $specCopy['bullets'][0][1] . '</li>'
            . '<li><strong>' . $specCopy['bullets'][1][0] . ' :</strong> ' . $specCopy['bullets'][1][1] . '</li>'
            . '<li><strong>' . $specCopy['bullets'][2][0] . ' :</strong> ' . $specCopy['bullets'][2][1] . '</li>'
            . '</ul>'
            . '<h2>2. Performances sur le terrain et rendu professionnel</h2>'
            . '<p>' . $specCopy['perf'] . '</p>'
            . '<blockquote><strong>Conseil Pro WINA SHOP :</strong> ' . $specCopy['tip'] . '</blockquote>'
            . $embedCard
            . '<h2>3. Pour quel profil ce produit est-il idéal ?</h2>'
            . '<p>Ce modèle s\'adresse particulièrement aux profils suivants :</p>'
            . '<ul>'
            . '<li><strong>Utilisateurs ciblés :</strong> ' . $specCopy['profiles'] . '</li>'
            . '<li><strong>Accompagnement WINA SHOP :</strong> Conseils personnalisés, essai en showroom à Casablanca et facturation officielle avec ICE / TVA ou devis proforma INDH.</li>'
            . '</ul>'
            . '<hr>'
            . '<h2>Verdict final et disponibilité au Maroc</h2>'
            . '<p>Avec une note globale de <strong>' . number_format($rating, 1) . '/5</strong>, le <strong>' . e($name) . '</strong> constitue un investissement sûr et durable. Commandez-le en ligne avec livraison express 24-48h partout au Maroc ou venez le découvrir dans notre showroom à Casablanca.</p>';

        $excerpt = Str::limit(strip_tags($specCopy['intro'] . ' Disponible chez WINA SHOP Casablanca à ' . $price . '.'), 185);
        $metaTitle = Str::limit($name . ' — Test & Prix Maroc | WINA SHOP', 62, '');
        $metaDesc = Str::limit("Découvrez notre test complet du {$name} ({$price}) au Maroc : points forts, performances et disponibilité chez WINA SHOP Casablanca.", 156, '…');

        $tagParts = array_filter([
            $brand ? ($brand . ' Maroc') : null,
            $category,
            'Test & Avis',
            'WINA SHOP',
        ]);
        $tags = implode(', ', $tagParts);
        $metaKeywords = Str::limit(implode(', ', array_filter([
            $name,
            $brand ? ($brand . ' Maroc') : null,
            'prix Maroc',
            'matériel photo vidéo Casablanca',
            'WINA SHOP',
        ])), 240, '');

        return [
            $rating,
            $specCopy['pros'],
            $specCopy['cons'],
            $content,
            $excerpt,
            $tags,
            $metaTitle,
            $metaDesc,
            $metaKeywords,
        ];
    }
}
