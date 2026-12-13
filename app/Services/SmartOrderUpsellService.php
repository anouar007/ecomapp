<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SmartOrderUpsellService
{
    /**
     * Domain-specific companion keyword rules for photo/video/audio/studio gear.
     */
    private const COMPANION_RULES = [
        'camera|caméra|alpha|a7|a6\d{3}|fx3|fx30|eos|r5|r6|r7|r8|r10|r50|z6|z7|z8|z9|z50|lumix|gh6|gh7|s5|fuji|x-t|x-h|x-s|boitier|boîtier|mirrorless|reflex|dslr' => [
            'keywords' => ['carte mémoire', 'carte sd', 'sdxc', 'cfexpress', 'batterie', 'chargeur', 'sac', 'housse', 'trépied', 'trepied', 'micro', 'filtre', 'sangle', 'nettoyage', 'cage', 'objectif', 'protection écran'],
            'reason' => 'Indispensable pour votre appareil',
        ],
        'objectif|lens|mm f/|mm f1|mm f2|mm f4|fe |rf |nikkor|sigma|tamron|samyang|viltrox' => [
            'keywords' => ['filtre', 'uv', 'nd', 'cpl', 'polarisant', 'pare-soleil', 'bouchon', 'nettoyage', 'housse', 'sac', 'étui', 'bague'],
            'reason' => 'Protection & accessoires objectif',
        ],
        'godox|aputure|amaran|nanlite|smallrig.*led|flash|torche|led|cob|sl60|sl100|sl150|ml60|ml100|v1|v860|tt685|ad200|ad300|ad400|ad600|lumière|lumiere|ring light' => [
            'keywords' => ['softbox', 'boîte à lumière', 'boite a lumiere', 'octobox', 'parapluie', 'pied', 'trépied', 'trepied', 'statif', 'trigger', 'déclencheur', 'xpro', 'x2t', 'x3', 'batterie', 'np-f', 'v-mount', 'diffuseur', 'réflecteur', 'reflecteur', 'c-stand'],
            'reason' => 'Complément studio & éclairage',
        ],
        'micro|rode|røde|hollyland|lark|dji mic|boya|sennheiser|shure|zoom|tascam|audio|cravate|lavalier|shotgun' => [
            'keywords' => ['câble', 'cable', 'trs', 'trrs', 'xlr', 'adaptateur', 'perche', 'bonnette', 'deadcat', 'pied', 'support', 'casque', 'écouteur', 'enregistreur'],
            'reason' => 'Complément audio recommandé',
        ],
        'gimbal|stabilisateur|ronin|rs2|rs3|rs4|rs 2|rs 3|rs 4|zhiyun|weebill|crane|feiyu|osmo mobile|flow' => [
            'keywords' => ['poignée', 'handle', 'plaque', 'quick release', 'trépied', 'sac', 'valise', 'batterie', 'câble', 'support', 'moniteur', 'follow focus', 'contrepoids'],
            'reason' => 'Accessoire pour stabilisateur',
        ],
        'gopro|hero|insta360|x3|x4|x5|ace pro|osmo action|pocket 3|dji mini|mavic|air 3|avata|drone' => [
            'keywords' => ['microsd', 'carte mémoire', 'carte sd', 'batterie', 'chargeur', 'perche', 'selfie', 'trépied', 'filtre nd', 'housse', 'étui', 'sac', 'support', 'fixation', 'caisson'],
            'reason' => 'Accessoire indispensable',
        ],
        'trépied|trepied|tripod|monopode|manfrotto|benro|k&f|sirui|ulanzi' => [
            'keywords' => ['rotule', 'tête fluide', 'plaque', 'quick release', 'support téléphone', 'pince', 'sac', 'niveau'],
            'reason' => 'Compatible avec votre trépied',
        ],
    ];

    /**
     * Mutually exclusive camera ecosystems for compatibility filtering & boosting.
     */
    private const CAMERA_ECOSYSTEMS = [
        'sony' => 'sony|alpha|a7|a6\d{3}|fx3|fx30|zv-e|zv-1|np-fz100|np-fw50|e-mount|monture e|\bfe\b',
        'canon' => 'canon|\beos\b|rf-s|\brf\b|\bef-m\b|lp-e6|lp-e17|lp-e12|monture rf|monture ef',
        'nikon' => 'nikon|nikkor|en-el15|en-el25|z-mount|f-mount|monture z|\bz6\b|\bz7\b|\bz8\b|\bz9\b|\bz50\b|\bz30\b',
        'fujifilm' => 'fuji|fujifilm|np-w235|np-w126|x-mount|monture x|x-t\d|x-h\d|x-s\d|gfx',
        'panasonic' => 'panasonic|lumix|\bgh6\b|\bgh7\b|\bs5\b|dmw-blk22|l-mount',
    ];

    /**
     * Accessory buckets to guarantee diverse, complementary recommendations (no 5 SD cards).
     */
    private const ACCESSORY_BUCKETS = [
        'memory' => [
            'pattern' => 'carte mémoire|carte sd|microsd|sdxc|sdhc|cfexpress|lecteur de carte|ssd|disque dur',
            'label' => 'Stockage',
            'icon' => 'fas fa-sd-card',
        ],
        'power' => [
            'pattern' => 'batterie|chargeur|np-fz|np-f|lp-e|en-el|np-w|v-mount|power bank|alimentation|dummy',
            'label' => 'Énergie',
            'icon' => 'fas fa-battery-full',
        ],
        'bag' => [
            'pattern' => 'sac|housse|valise|étui|etui|mallette|pochette|backpack|sling',
            'label' => 'Transport',
            'icon' => 'fas fa-briefcase',
        ],
        'support' => [
            'pattern' => 'trépied|trepied|tripod|monopode|rotule|pied|statif|c-stand|plaque|cage|poignée|handle|perche|support',
            'label' => 'Support & Rig',
            'icon' => 'fas fa-compress-arrows-alt',
        ],
        'audio' => [
            'pattern' => 'micro|cravate|lavalier|shotgun|audio|enregistreur|casque|bonnette|deadcat|xlr|trs',
            'label' => 'Audio',
            'icon' => 'fas fa-microphone',
        ],
        'lighting' => [
            'pattern' => 'softbox|octobox|parapluie|diffuseur|réflecteur|reflecteur|flash|trigger|déclencheur|torche|led|cob|lumière|lumiere',
            'label' => 'Éclairage',
            'icon' => 'fas fa-lightbulb',
        ],
        'filter' => [
            'pattern' => 'filtre|nd|cpl|uv|polarisant|pare-soleil|bouchon|nettoyage|protection écran|verre trempé',
            'label' => 'Optique & Soin',
            'icon' => 'fas fa-bullseye',
        ],
        'cable' => [
            'pattern' => 'câble|cable|hdmi|usb-c|adaptateur|bague|transmetteur|moniteur',
            'label' => 'Connectique',
            'icon' => 'fas fa-plug',
        ],
    ];

    /**
     * Return smartly recommended + admin-configured custom in-stock products for a confirmed order.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getRecommendationsForOrder(Order $order, ?int $limit = null): Collection
    {
        $useConfigured = $limit === null;
        if ($useConfigured && !(bool) setting('checkout_upsell_enabled', true)) {
            return collect();
        }

        $smartLimit = $useConfigured
            ? max(0, min(12, (int) setting('checkout_upsell_smart_count', 5)))
            : max(0, $limit);
        $customLimit = $useConfigured
            ? max(0, min(12, (int) setting('checkout_upsell_custom_count', 0)))
            : 0;
        $orderMode = (string) setting('checkout_upsell_order_mode', 'smart_first');

        $order->loadMissing(['items.product.brand', 'items.product.productCategory', 'items.product.categories']);

        $orderedProductIds = $order->items
            ->pluck('product_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($orderedProductIds)) {
            return collect();
        }

        $customProductIds = [];
        if ($useConfigured && $customLimit > 0) {
            $rawCustom = setting('checkout_upsell_custom_product_ids', '[]');
            $decoded = is_array($rawCustom) ? $rawCustom : json_decode((string) $rawCustom, true);
            if (is_array($decoded)) {
                $customProductIds = array_values(array_unique(array_filter(array_map('intval', $decoded), fn ($id) => $id > 0)));
            }
        }

        $smartRows = $smartLimit > 0
            ? $this->computeSmartRows($order, $orderedProductIds, $smartLimit, $orderMode === 'custom_first' ? $customProductIds : [])
            : [];

        $smartPickedIds = array_map(fn ($r) => (int) $r['product']->id, $smartRows);
        $customRows = ($customLimit > 0 && !empty($customProductIds))
            ? $this->buildCustomRows($customProductIds, $orderedProductIds, $smartPickedIds, $customLimit)
            : [];

        $combined = $orderMode === 'custom_first'
            ? array_merge($customRows, $smartRows)
            : array_merge($smartRows, $customRows);

        return collect($combined)->values()->map(fn (array $row, int $index) => $this->formatRecommendationRow($row, $index))->values();
    }

    /**
     * Build admin-selected custom product rows in their configured order.
     *
     * @param  array<int>  $customProductIds
     * @param  array<int>  $orderedProductIds
     * @param  array<int>  $alreadyPickedIds
     * @return array<int, array<string, mixed>>
     */
    private function buildCustomRows(array $customProductIds, array $orderedProductIds, array $alreadyPickedIds, int $limit): array
    {
        $excludeIds = array_values(array_unique(array_merge($orderedProductIds, $alreadyPickedIds)));
        $candidateIds = array_values(array_diff($customProductIds, $excludeIds));
        if (empty($candidateIds) || $limit <= 0) {
            return [];
        }

        $products = Product::where('status', 'active')
            ->whereIn('id', $candidateIds)
            ->where(function ($q) {
                $q->where('stock', '>', 0)
                    ->orWhere('track_inventory', false);
            })
            ->with(['images', 'primaryImage', 'activeTags', 'brand', 'productCategory', 'variants' => function ($vq) {
                $vq->where('status', 'active')->where('stock', '>', 0)->orderBy('price');
            }])
            ->get()
            ->keyBy('id');

        $rows = [];
        foreach ($candidateIds as $pid) {
            if (count($rows) >= $limit) {
                break;
            }
            $p = $products->get($pid);
            if (!$p) {
                continue;
            }
            if ($p->has_variants && $p->variants->isEmpty()) {
                continue;
            }
            $pText = mb_strtolower($p->name . ' ' . ($p->productCategory?->name ?? '') . ' ' . ($p->brand?->name ?? ''));
            $bucketInfo = $this->classifyBucket($pText);

            $rows[] = [
                'product' => $p,
                'score' => 50,
                'reason' => 'Sélection recommandée',
                'reason_type' => 'custom',
                'for_product' => '',
                'bucket' => $bucketInfo['key'],
                'bucket_label' => $bucketInfo['label'],
                'bucket_icon' => $bucketInfo['icon'],
            ];
        }

        return $rows;
    }

    /**
     * Compute smart compatibility-matched product rows for an order.
     *
     * @param  array<int>  $orderedProductIds
     * @param  array<int>  $excludeCustomIds
     * @return array<int, array<string, mixed>>
     */
    private function computeSmartRows(Order $order, array $orderedProductIds, int $limit, array $excludeCustomIds = []): array
    {

        $orderedProducts = $order->items->pluck('product')->filter();
        $orderedBrandIds = $orderedProducts->pluck('brand_id')->filter()->unique()->values()->all();
        $orderedCategoryIds = $orderedProducts
            ->flatMap(function (Product $p) {
                $ids = $p->categories ? $p->categories->pluck('id')->all() : [];
                if ($p->category_id) {
                    $ids[] = $p->category_id;
                }
                return $ids;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        $maxOrderedPrice = (float) $order->items->max('price') ?: 0.0;

        // Per-item context: companion keywords, ecosystems, and model tokens
        $activeCompanionKeywords = [];
        $keywordMeta = [];
        $orderedEcosystems = [];
        $modelTokens = []; // token => short ordered product name
        $orderedFilterDiameters = []; // e.g. [67, 77] when a lens diameter is mentioned
        $primaryOrderedLabel = '';

        foreach ($order->items as $it) {
            $itemName = trim((string) ($it->product_name ?? ''));
            if ($primaryOrderedLabel === '' && $itemName !== '') {
                $primaryOrderedLabel = Str::limit($itemName, 34);
            }

            $catName = $it->product?->productCategory?->name ?? '';
            $brandName = $it->product?->brand?->name ?? '';
            $itemDesc = strip_tags((string) ($it->product?->description ?? ''));
            $itemText = mb_strtolower($itemName . ' ' . ($it->variant_name ?? '') . ' ' . $catName . ' ' . $brandName);

            // Detect explicit filter diameter on ordered lenses (e.g. "ø67mm", "filtre 77mm", "diamètre 82mm")
            if (preg_match_all('/(?:ø|diam[eè]tre|filtre|filter)\s*:?\s*(49|52|55|58|62|67|72|77|82|86|95)\s*mm/iu', $itemText . ' ' . mb_strtolower($itemDesc), $diamMatches)) {
                foreach ($diamMatches[1] as $d) {
                    $orderedFilterDiameters[(int) $d] = Str::limit($itemName, 26);
                }
            }

            // Detect camera ecosystems in ordered items
            foreach (self::CAMERA_ECOSYSTEMS as $eco => $ecoPattern) {
                if (preg_match('#(' . $ecoPattern . ')#iu', $itemText)) {
                    $orderedEcosystems[$eco] = true;
                }
            }

            // Extract distinctive model tokens (e.g. "A7 IV", "FX3", "RS 4", "AD200", "Pocket 3")
            foreach ($this->extractModelTokens($itemName) as $tok) {
                $modelTokens[$tok] = Str::limit($itemName, 28);
            }

            // Trigger companion rules per ordered item
            foreach (self::COMPANION_RULES as $pattern => $rule) {
                if (preg_match('#(' . $pattern . ')#iu', $itemText)) {
                    foreach ($rule['keywords'] as $kw) {
                        $activeCompanionKeywords[$kw] = true;
                        if (!isset($keywordMeta[$kw])) {
                            $keywordMeta[$kw] = [
                                'reason' => $rule['reason'],
                                'for_product' => Str::limit($itemName, 28),
                            ];
                        }
                    }
                }
            }
        }

        $activeCompanionKeywords = array_keys($activeCompanionKeywords);
        $orderedEcosystemKeys = array_keys($orderedEcosystems);

        // 1. Historical co-occurrence ("Frequently Bought Together")
        $coPurchaseCounts = DB::table('order_items as oi1')
            ->join('order_items as oi2', 'oi1.order_id', '=', 'oi2.order_id')
            ->join('orders', 'orders.id', '=', 'oi1.order_id')
            ->whereIn('oi1.product_id', $orderedProductIds)
            ->whereNotIn('oi2.product_id', $orderedProductIds)
            ->whereNotIn('orders.status', ['cancelled'])
            ->where('oi1.order_id', '!=', $order->id)
            ->groupBy('oi2.product_id')
            ->selectRaw('oi2.product_id, COUNT(DISTINCT oi1.order_id) as freq')
            ->orderByDesc('freq')
            ->limit(25)
            ->pluck('freq', 'oi2.product_id')
            ->all();

        // 2. Gather candidate pool (active, in-stock, not already in order or reserved custom picks)
        $candidateQuery = Product::where('status', 'active')
            ->whereNotIn('id', $orderedProductIds)
            ->when(!empty($excludeCustomIds), fn ($q) => $q->whereNotIn('id', $excludeCustomIds))
            ->where(function ($q) {
                $q->where('stock', '>', 0)
                  ->orWhere('track_inventory', false);
            })
            ->with(['images', 'primaryImage', 'activeTags', 'brand', 'productCategory', 'variants' => function ($vq) {
                $vq->where('status', 'active')->where('stock', '>', 0)->orderBy('price');
            }]);

        $coPurchaseIds = array_map('intval', array_keys($coPurchaseCounts));

        $candidates = (clone $candidateQuery)
            ->where(function ($q) use ($coPurchaseIds, $orderedBrandIds, $orderedCategoryIds, $activeCompanionKeywords, $modelTokens) {
                if (!empty($coPurchaseIds)) {
                    $q->orWhereIn('id', $coPurchaseIds);
                }
                if (!empty($orderedBrandIds)) {
                    $q->orWhereIn('brand_id', $orderedBrandIds);
                }
                if (!empty($orderedCategoryIds)) {
                    $q->orWhereIn('category_id', $orderedCategoryIds);
                }
                if (!empty($activeCompanionKeywords)) {
                    foreach (array_slice($activeCompanionKeywords, 0, 14) as $kw) {
                        $q->orWhere('name', 'like', '%' . $kw . '%');
                    }
                }
                foreach (array_slice(array_keys($modelTokens), 0, 4) as $tok) {
                    $q->orWhere('name', 'like', '%' . $tok . '%')
                      ->orWhere('description', 'like', '%' . $tok . '%');
                }
            })
            ->limit(120)
            ->get();

        // 3. Score every candidate with ecosystem compatibility & rich reasoning
        $scored = [];
        foreach ($candidates as $product) {
            if ($product->has_variants && $product->variants->isEmpty()) {
                continue;
            }

            $nameAndCat = mb_strtolower($product->name . ' ' . ($product->productCategory?->name ?? '') . ' ' . ($product->brand?->name ?? ''));
            $fullText = $nameAndCat . ' ' . mb_strtolower(strip_tags((string) ($product->description ?? '')));

            // Cross-ecosystem incompatibility guard:
            // If user bought a Sony camera (and NOT Canon/Nikon/Fuji/Panasonic), do NOT recommend Canon RF / Nikon Z / LP-E6 / EN-EL15 accessories.
            $candidateEcosystems = [];
            foreach (self::CAMERA_ECOSYSTEMS as $eco => $ecoPattern) {
                if (preg_match('#(' . $ecoPattern . ')#iu', $nameAndCat)) {
                    $candidateEcosystems[] = $eco;
                }
            }

            if (!empty($orderedEcosystemKeys) && !empty($candidateEcosystems)) {
                $hasMatchingEco = !empty(array_intersect($orderedEcosystemKeys, $candidateEcosystems));
                if (!$hasMatchingEco) {
                    // Incompatible camera mount/brand ecosystem -> skip
                    continue;
                }
            }

            // Optical filter diameter guard & exact match (e.g. 67mm filter for a 67mm lens)
            $exactFilterDiameter = null;
            if (!empty($orderedFilterDiameters) && preg_match('/\b(filtre|filter|nd\d*|cpl|uv|polarisant)\b/iu', $nameAndCat)) {
                if (preg_match('/\b(49|52|55|58|62|67|72|77|82|86|95)\s*mm\b/iu', $nameAndCat, $candDiam)) {
                    $d = (int) $candDiam[1];
                    if (isset($orderedFilterDiameters[$d])) {
                        $exactFilterDiameter = $d;
                    } else {
                        // Wrong filter thread diameter for the ordered lens -> skip
                        continue;
                    }
                }
            }

            $score = 0;
            $reason = 'Recommandé pour vous';
            $reasonType = 'companion';
            $forProduct = $primaryOrderedLabel;
            $price = (float) $product->active_price;

            // Signal 0: Exact optical filter diameter match
            if ($exactFilterDiameter !== null) {
                $score += 70;
                $reason = 'Diamètre ' . $exactFilterDiameter . 'mm exact';
                $reasonType = 'exact_match';
                $forProduct = $orderedFilterDiameters[$exactFilterDiameter] ?? $primaryOrderedLabel;
            }

            // Signal 1: Historical co-occurrence ("Frequently Bought Together")
            if (isset($coPurchaseCounts[$product->id])) {
                $freq = (int) $coPurchaseCounts[$product->id];
                $score += 65 + min(35, $freq * 10);
                $reason = 'Souvent acheté ensemble';
                $reasonType = 'co_purchase';
            }

            // Signal 2: Explicit model compatibility in name or description
            foreach ($modelTokens as $tok => $orderedShortName) {
                if (mb_strlen($tok) >= 3 && preg_match('#\b' . preg_quote($tok, '#') . '\b#iu', $fullText)) {
                    $score += 55;
                    if ($reasonType !== 'co_purchase') {
                        $reason = 'Compatible avec votre ' . $orderedShortName;
                        $reasonType = 'exact_match';
                        $forProduct = $orderedShortName;
                    }
                    break;
                }
            }

            // Signal 3: Matching camera ecosystem boost (e.g. NP-FZ100 or Sony E-mount for Sony Alpha)
            if (!empty($orderedEcosystemKeys) && !empty($candidateEcosystems)) {
                $score += 32;
                if ($reason === 'Recommandé pour vous') {
                    $reason = '100% compatible ' . ucfirst($orderedEcosystemKeys[0]);
                    $reasonType = 'ecosystem';
                }
            }

            // Signal 4: Smart companion accessory keyword match
            foreach ($activeCompanionKeywords as $kw) {
                if (mb_stripos($nameAndCat, $kw) !== false) {
                    $score += 45;
                    if ($reason === 'Recommandé pour vous') {
                        $reason = $keywordMeta[$kw]['reason'] ?? 'Accessoire recommandé';
                        $forProduct = $keywordMeta[$kw]['for_product'] ?? $primaryOrderedLabel;
                        $reasonType = 'companion';
                    }
                    break;
                }
            }

            // Signal 5: Same brand affinity
            if ($product->brand_id && in_array($product->brand_id, $orderedBrandIds, true)) {
                $score += 18;
                if ($reason === 'Recommandé pour vous') {
                    $reason = 'Même marque • ' . ($product->brand?->name ?? 'Compatible');
                    $reasonType = 'brand';
                }
            }

            // Signal 6: Practical add-on price affinity (accessories typically cheaper than main item)
            if ($maxOrderedPrice > 0 && $price > 0) {
                if ($price <= $maxOrderedPrice * 0.45) {
                    $score += 20;
                } elseif ($price <= $maxOrderedPrice * 0.85) {
                    $score += 10;
                } elseif ($price > $maxOrderedPrice * 1.5) {
                    // Slightly de-prioritize upsells way more expensive than what they bought
                    $score -= 10;
                }
            }

            // Signal 7: Promo / discount boost
            if ($product->sale_price !== null && (float) $product->sale_price > 0 && (float) $product->sale_price < (float) $product->price) {
                $score += 8;
            }

            $bucketInfo = $this->classifyBucket($nameAndCat);

            $scored[$product->id] = [
                'product' => $product,
                'score' => $score,
                'reason' => $reason,
                'reason_type' => $reasonType,
                'for_product' => $forProduct,
                'bucket' => $bucketInfo['key'],
                'bucket_label' => $bucketInfo['label'],
                'bucket_icon' => $bucketInfo['icon'],
            ];
        }

        // Sort descending by score
        uasort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);
        $sortedList = array_values($scored);

        // 4. Diversity selection: pick top 1 from distinct accessory buckets first, then backfill
        $selected = [];
        $usedBuckets = [];
        $usedIds = [];

        foreach ($sortedList as $row) {
            if (count($selected) >= $limit) {
                break;
            }
            $b = $row['bucket'];
            if ($b !== 'other' && isset($usedBuckets[$b])) {
                continue;
            }
            $selected[] = $row;
            $usedIds[(int) $row['product']->id] = true;
            if ($b !== 'other') {
                $usedBuckets[$b] = true;
            }
        }

        // Second pass: backfill remaining slots with highest-scoring remaining candidates
        if (count($selected) < $limit) {
            foreach ($sortedList as $row) {
                if (count($selected) >= $limit) {
                    break;
                }
                $pid = (int) $row['product']->id;
                if (isset($usedIds[$pid])) {
                    continue;
                }
                $selected[] = $row;
                $usedIds[$pid] = true;
            }
        }

        // 5. Fallback: fill remaining slots up to $limit with popular compatible active in-stock products
        if (count($selected) < $limit) {
            $excludeIds = array_merge($orderedProductIds, array_keys($usedIds));
            $needed = $limit - count($selected);

            $fallbacks = (clone $candidateQuery)
                ->whereNotIn('id', $excludeIds)
                ->orderByDesc('is_featured')
                ->orderByDesc('stock')
                ->limit($needed + 10)
                ->get();

            foreach ($fallbacks as $fb) {
                if (count($selected) >= $limit) {
                    break;
                }
                if ($fb->has_variants && $fb->variants->isEmpty()) {
                    continue;
                }
                $fbText = mb_strtolower($fb->name . ' ' . ($fb->productCategory?->name ?? '') . ' ' . ($fb->brand?->name ?? ''));
                if (!empty($orderedEcosystemKeys)) {
                    $fbEcos = [];
                    foreach (self::CAMERA_ECOSYSTEMS as $eco => $ecoPattern) {
                        if (preg_match('#(' . $ecoPattern . ')#iu', $fbText)) {
                            $fbEcos[] = $eco;
                        }
                    }
                    if (!empty($fbEcos) && empty(array_intersect($orderedEcosystemKeys, $fbEcos))) {
                        continue;
                    }
                }

                $bucketInfo = $this->classifyBucket($fbText);
                $selected[] = [
                    'product' => $fb,
                    'score' => 1,
                    'reason' => 'Populaire en boutique',
                    'reason_type' => 'popular',
                    'for_product' => $primaryOrderedLabel,
                    'bucket' => $bucketInfo['key'],
                    'bucket_label' => $bucketInfo['label'],
                    'bucket_icon' => $bucketInfo['icon'],
                ];
            }
        }

        return $selected;
    }

    /**
     * Format a selected recommendation row for frontend rendering.
     *
     * @return array<string, mixed>
     */
    private function formatRecommendationRow(array $row, int $index): array
    {
        /** @var Product $p */
        $p = $row['product'];
        $activeVariants = $p->has_variants
            ? $p->variants->map(fn ($v) => [
                'id' => (int) $v->id,
                'name' => $v->name,
                'price' => round((float) $v->price, 2),
                'price_formatted' => currency((float) $v->price),
                'stock' => (int) $v->stock,
            ])->values()->all()
            : [];

        $defaultVariant = !empty($activeVariants) ? $activeVariants[0] : null;
        $price = $defaultVariant ? (float) $defaultVariant['price'] : (float) $p->active_price;
        $regularPrice = $defaultVariant ? (float) $defaultVariant['price'] : (float) $p->price;
        $hasDiscount = $regularPrice > $price && $regularPrice > 0;
        $discountPercent = $hasDiscount ? (int) round((($regularPrice - $price) / $regularPrice) * 100) : 0;
        $effectiveStock = $defaultVariant ? (int) $defaultVariant['stock'] : (int) $p->stock;
        $lowStock = (bool) $p->track_inventory && $effectiveStock > 0 && $effectiveStock <= 5;
        $rawScore = (int) ($row['score'] ?? 1);
        $matchScore = min(99, max(84, 83 + (int) round(min(16, $rawScore / 8))));

        return [
            'product' => $p,
            'id' => (int) $p->id,
            'variant_id' => $defaultVariant ? (int) $defaultVariant['id'] : null,
            'variant_name' => $defaultVariant['name'] ?? null,
            'has_variants' => count($activeVariants) > 1,
            'variants' => $activeVariants,
            'name' => $p->name,
            'slug' => $p->slug,
            'url' => route('shop.show', $p->slug),
            'image' => $p->thumbnail,
            'price' => round($price, 2),
            'price_formatted' => currency($price),
            'regular_price' => round($regularPrice, 2),
            'has_discount' => $hasDiscount,
            'discount_percent' => $discountPercent,
            'regular_price_formatted' => currency($regularPrice),
            'stock' => $effectiveStock,
            'low_stock' => $lowStock,
            'match_score' => $matchScore,
            'is_top_pick' => $index === 0 && $rawScore >= 40,
            'reason' => $row['reason'],
            'reason_type' => $row['reason_type'],
            'for_product' => $row['for_product'],
            'bucket' => $row['bucket'],
            'bucket_label' => $row['bucket_label'],
            'bucket_icon' => $row['bucket_icon'],
            'brand' => $p->brand?->name,
            'category' => $p->productCategory?->name,
        ];
    }

    /**
     * Classify a candidate product into a functional accessory bucket for diversity.
     *
     * @return array{key: string, label: string, icon: string}
     */
    private function classifyBucket(string $text): array
    {
        foreach (self::ACCESSORY_BUCKETS as $key => $meta) {
            if (preg_match('#(' . $meta['pattern'] . ')#iu', $text)) {
                return [
                    'key' => $key,
                    'label' => $meta['label'],
                    'icon' => $meta['icon'],
                ];
            }
        }

        return [
            'key' => 'other',
            'label' => 'Accessoire',
            'icon' => 'fas fa-box-open',
        ];
    }

    /**
     * Extract distinctive hardware model tokens from an ordered product title
     * (e.g. "A7 IV", "FX3", "RS 4", "AD200", "Pocket 3", "Lark M2").
     *
     * @return array<int, string>
     */
    private function extractModelTokens(string $title): array
    {
        $tokens = [];

        // Multi-word known model patterns like "A7 IV", "RS 4", "Pocket 3", "Mini 4", "Lark M2"
        if (preg_match_all('/\b([A-Za-z]{1,6}\s?(?:IV|III|II|\d{1,4}[A-Za-z]{0,3}))\b/u', $title, $matches)) {
            foreach ($matches[1] as $m) {
                $clean = trim(preg_replace('/\s+/', ' ', $m));
                // Skip generic measurement tokens like "24mm", "128GB", "60W", "100cm"
                if (preg_match('/^\d+(mm|gb|tb|w|cm|m|hz|mah|v|k)$/i', $clean)) {
                    continue;
                }
                if (mb_strlen($clean) >= 3) {
                    $tokens[] = $clean;
                }
            }
        }

        return array_values(array_unique($tokens));
    }
}
