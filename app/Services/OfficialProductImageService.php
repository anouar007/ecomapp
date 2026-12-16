<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PDO;
use Throwable;

class OfficialProductImageService
{
    private const SYSTEM_CURL = '/usr/bin/curl';

    protected ?PDO $sqlite = null;
    protected string $catalogDbPath;

    protected array $knownBrands = [
        'NiceFoto', 'Manbily', 'Ambitful', 'Amaran', 'Alvoxcon', 'VRIG', 'JJC',
        'Canon', 'Nikon', 'Sony', 'Fujifilm', 'Panasonic', 'Leica', 'Sigma', 'Tamron',
        'Olympus', 'OM System', 'Hasselblad', 'Pentax', 'Samyang', 'Tokina', 'Voigtlander',
        'Zhiyun', 'Moza', 'Feiyutech', 'Rode', 'Boya', 'Hollyland', 'Saramonic', 'Sennheiser',
        'DJI', 'GoPro', 'Insta360', 'Godox', 'Profoto', 'Nanlite', 'Elinchrom', 'Aputure',
        'Neewer', 'K&F Concept', 'K&F', 'SmallRig', 'Tilta', 'Falcam', 'Ulanzi', 'Manfrotto',
        'Benro', 'Sirui', 'Gitzo', 'Vanguard', 'Peak Design', 'Lowepro', 'Think Tank',
        'Tenba', 'Shimoda', 'PGYTECH', 'Urth', 'Hoya', 'B+W', 'NiSi', 'Haida', 'Lee Filters',
        'Cokin', 'Sandisk', 'Lexar', 'ProGrade', 'Angelbird', 'Kingston'
    ];

    protected array $shopifyStores = [
        'ulanzi' => 'https://www.ulanzi.com',
        'falcam' => 'https://www.ulanzi.com',
        'neewer' => 'https://neewer.com',
        'zhiyun' => 'https://store.zhiyun-tech.com',
        'nanlite' => 'https://nanliteus.com',
        'freewell' => 'https://www.freewellgear.com',
        'aputure' => 'https://shop.aputure.com',
    ];

    protected array $placeholderPatterns = [
        'images/camera/',
        'cat_cameras',
        'cat_lighting',
        'cat_drones',
        'cat_audio',
        'cat_gimbals',
        'hero_cinema_rig',
        'hero_lens_optics',
        'cleaning_kit',
        'prod_sony_a7iv',
        'prod_blackmagic_cine',
        'placeholder',
        'default',
        'AcePro&Ace',
        '-91.jpg',
        'category-banner',
        'no-image',
    ];

    public function __construct()
    {
        $dbCandidates = [
            database_path('catalogs/official_catalog.db'),
            database_path('catalogs/official_catalog.sqlite'),
            storage_path('app/catalogs/official_catalog.sqlite'),
            storage_path('app/catalogs/official_catalog.db'),
        ];

        $this->catalogDbPath = $dbCandidates[0];
        foreach ($dbCandidates as $candidate) {
            if (file_exists($candidate)) {
                $this->catalogDbPath = $candidate;
                break;
            }
        }

        $this->initSqlite();
    }

    protected function initSqlite(): void
    {
        if (file_exists($this->catalogDbPath)) {
            try {
                $this->sqlite = new PDO('sqlite:' . $this->catalogDbPath);
                $this->sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            } catch (Throwable $e) {
                Log::warning('OfficialProductImageService: Could not open SQLite catalog: ' . $e->getMessage());
                $this->sqlite = null;
            }
        }
    }

    /**
     * Check if a product already has a verified, non-placeholder image meeting quality threshold.
     */
    public function hasRealImage(Product $product, int $minWidth = 0): bool
    {
        $mainImg = $product->image ?: $product->main_image;
        if (empty($mainImg)) {
            return false;
        }

        if (str_starts_with($mainImg, 'images/camera/') || str_contains($mainImg, 'images/camera/')) {
            return false;
        }

        foreach ($this->placeholderPatterns as $ph) {
            if (stripos($mainImg, $ph) !== false) {
                return false;
            }
        }

        // If it's a storage path, verify the file exists on disk
        $cleanPath = ltrim(str_replace(['storage/', '/storage/'], '', $mainImg), '/');
        $fullPath = Storage::disk('public')->path($cleanPath);
        if (file_exists($fullPath)) {
            if ($minWidth > 0) {
                $imgInfo = @getimagesize($fullPath);
                if ($imgInfo && $imgInfo[0] < $minWidth) {
                    return false; // Below quality threshold
                }
            }
            return true;
        }

        // Check public folder
        if (file_exists(public_path($mainImg))) {
            if ($minWidth > 0) {
                $imgInfo = @getimagesize(public_path($mainImg));
                if ($imgInfo && $imgInfo[0] < $minWidth) {
                    return false;
                }
            }
            return true;
        }

        return false;
    }

    /**
     * Search and download the official image for a product.
     */
    /**
     * Search and download the official image for a product.
     */
    public function fetchForProduct(Product $product, bool $force = false, int $minWidth = 0, bool $force4k = false): ?string
    {
        if (!$force && $this->hasRealImage($product, $minWidth)) {
            return $product->image ?: $product->main_image;
        }

        $detectedBrand = $this->detectBrand($product->name);

        // Always find verified official image first
        $imageUrl = $this->findOfficialImageUrl($product->name, $detectedBrand);

        // If 4K mode requested and image found, upgrade to 4K studio master asset
        if ($force4k && $imageUrl) {
            $master4kUrl = $this->findOfficial4kMaster($product->name, $detectedBrand, $imageUrl);
            if ($master4kUrl) {
                $imageUrl = $master4kUrl;
            }
        }

        if (!$imageUrl) {
            return null;
        }

        $res = $this->downloadAndAttachImage($product, $imageUrl, $detectedBrand, true);
        return is_array($res) ? ($res['path'] ?? null) : $res;
    }

    /**
     * Find official image URL using 4 search stages (Zero Credit).
     */
    public function findOfficialImageUrl(string $productName, ?string $brand = null): ?string
    {
        $brand = $brand ?: $this->detectBrand($productName);

        // Stage 1: Fast SQLite Catalog Lookup (27,000+ indexed items, <1ms)
        $url = $this->searchSqliteCatalog($productName, $brand);
        if ($url) {
            return $url;
        }

        // Stage 2: Live Brand Shopify Suggest API (Ulanzi, Neewer, Zhiyun, Nanlite, Freewell, Aputure)
        if ($brand) {
            $brandLower = strtolower($brand);
            if (isset($this->shopifyStores[$brandLower])) {
                $url = $this->searchShopifyStore($this->shopifyStores[$brandLower], $productName, $brand);
                if ($url) {
                    return $url;
                }
            }
        }

        // Stage 3: Live Miss Numérique Search (Europe's leading photo retailer for Canon, Sony, Nikon, etc.)
        $url = $this->searchMissNumeriqueLive($productName, $brand);
        if ($url) {
            return $url;
        }

        // Stage 4: Open Wikimedia Commons API (Camera bodies, vintage gear, lenses)
        $url = $this->searchWikimediaCommons($productName, $brand);
        if ($url) {
            return $url;
        }

        return null;
    }

    /**
     * Stage 1: Search the SQLite catalog with strict model matching and universal anti-accessory filter.
     */
    protected function searchSqliteCatalog(string $productName, ?string $brand): ?string
    {
        if (!$this->sqlite) {
            return null;
        }

        $brand = $brand ?: $this->detectBrand($productName);

        // Strip parenthetical notes like dimensions (21.6 x 14.6") or (5,7")
        $nameNoParens = trim(preg_replace('/\([^)]*\)/', '', $productName));
        // Strip physical units (e.g. 3.5mm, 15mm, 100w, 2400mah) so they aren't confused with product model numbers
        $nameCleanUnits = trim(preg_replace('/\b\d+(\.\d+)?\s*(mm|cm|m|kg|g|w|v|mah|hz|khz|fps|bit|gb|tb|in|inch|pouces)\b/i', '', $nameNoParens));

        $cleanName = $this->cleanText($nameCleanUnits ?: $nameNoParens ?: $productName);

        // Fast-path: Exact match on title or clean title in official_catalog
        try {
            $stmtExact = $this->sqlite->prepare("
                SELECT image_url FROM official_catalog 
                WHERE (LOWER(title) = ? OR LOWER(title_clean) = ?)
                  AND image_url NOT LIKE '%default.jpg'
                  AND image_url NOT LIKE '%-91.jpg'
                  AND image_url NOT LIKE '%AcePro&Ace.jpg'
                  AND image_url NOT LIKE '%category-banner%'
                  AND image_url NOT LIKE '%placeholder%'
                ORDER BY CASE WHEN source != 'MissNumerique' THEN 0 ELSE 1 END, id ASC
                LIMIT 1
            ");
            $stmtExact->execute([strtolower($productName), strtolower($cleanName)]);
            $exactUrl = $stmtExact->fetchColumn();
            if ($exactUrl && preg_match('/\.(?:jpg|jpeg|png|webp)/i', $exactUrl)) {
                return $exactUrl;
            }
        } catch (\Throwable $e) {}

        $noise = ['camera', 'camescope', 'appareil', 'boitier', 'nu', 'seul', 'tres', 'bonne', 'occasion', 'noir', 'black', 'gris', 'silver', 'blanc', 'white', 'professionnel', 'uhd', '4k', '8k', '5 7k', 'combo', 'pack', 'edition', 'standard', 'adventure', 'creator'];
        $tokens = array_values(array_filter(explode(' ', $cleanName), fn($t) => (strlen($t) > 1 || is_numeric($t)) && !in_array($t, $noise)));

        if (empty($tokens)) {
            $tokens = array_values(array_filter(explode(' ', $cleanName), fn($t) => strlen($t) > 1 || is_numeric($t)));
        }

        // Extract key model identifiers (numbers, alphanumeric codes like "r5", "a7", "z8", "6600", "fx5", "g7", "xa60", "action", "pocket", "360")
        $modelTokens = [];
        for ($i = 0; $i < count($tokens); $i++) {
            $t = $tokens[$i];
            if (in_array($t, ['alpha', 'eos', 'lumix', 'fx', 'z', 'r', 'x']) && isset($tokens[$i + 1]) && (is_numeric($tokens[$i + 1]) || strlen($tokens[$i + 1]) <= 3)) {
                $modelTokens[] = $t . $tokens[$i + 1];
                if ($t === 'alpha') {
                    $modelTokens[] = 'a' . $tokens[$i + 1];
                }
            }
            if (preg_match('/[0-9]/', $t) || in_array($t, ['ii', 'iii', 'iv', 'v', 'vi', 'pro', 'max', 'air', 'mini', 'plus', 'ultra', 'pocket', 'action'])) {
                $modelTokens[] = $t;
            }
        }
        $modelTokens = array_values(array_unique($modelTokens));

        $query = "SELECT brand, title, title_clean, image_url, source FROM official_catalog WHERE 1=1";
        $params = [];

        if ($brand && strtolower($brand) !== 'generic' && strtolower($brand) !== 'unknown') {
            $query .= " AND (LOWER(brand) = ? OR LOWER(title) LIKE ?)";
            $params[] = strtolower($brand);
            $params[] = '%' . strtolower($brand) . '%';
        }

        $multiDigitModels = array_filter($modelTokens, fn($m) => strlen($m) >= 2);
        $strictModels = !empty($multiDigitModels) ? $multiDigitModels : $modelTokens;
        if (!empty($strictModels)) {
            foreach (array_slice($strictModels, 0, 3) as $sm) {
                // If model is like 'xa60b' or '3028d' or '200xs', also allow base without letter suffix
                if (preg_match('/^([a-z]*\d+[a-z]?)[a-z]$/i', $sm, $mBase)) {
                    $query .= " AND (LOWER(title) LIKE ? OR LOWER(title) LIKE ?)";
                    $params[] = '%' . $sm . '%';
                    $params[] = '%' . $mBase[1] . '%';
                } elseif (preg_match('/^(\d+)in(\d+)$/i', $sm, $mIn)) {
                    // e.g. 5in1 -> 5 in 1
                    $query .= " AND (LOWER(title) LIKE ? OR LOWER(title) LIKE ?)";
                    $params[] = '%' . $sm . '%';
                    $params[] = '%' . $mIn[1] . ' in ' . $mIn[2] . '%';
                } elseif (strlen($sm) === 1 && is_numeric($sm)) {
                    // Word bounded digit
                    $query .= " AND (title_clean LIKE ? OR title_clean LIKE ? OR title_clean LIKE ?)";
                    $params[] = '% ' . $sm . ' %';
                    $params[] = '% ' . $sm;
                    $params[] = $sm . ' %';
                } else {
                    $query .= " AND LOWER(title) LIKE ?";
                    $params[] = '%' . $sm . '%';
                }
            }
        } else {
            $brandClean = strtolower($brand ?? '');
            $contentTokens = array_values(array_filter($tokens, fn($t) => $t !== $brandClean && strlen($t) > 2));
            foreach (array_slice($contentTokens, 0, 2) as $cToken) {
                $query .= " AND LOWER(title) LIKE ?";
                $params[] = '%' . $cToken . '%';
            }
        }

        $query .= " ORDER BY CASE WHEN source != 'MissNumerique' THEN 0 ELSE 1 END, id ASC LIMIT 100";

        try {
            $stmt = $this->sqlite->prepare($query);
            $stmt->execute($params);
            $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($candidates)) {
                return null;
            }

            return $this->pickBestCandidate($candidates, $cleanName, $tokens, $modelTokens);
        } catch (Throwable $e) {
            Log::warning('OfficialProductImageService: SQLite search error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Stage 2: Search Shopify store suggest.json endpoint.
     */
    protected function searchShopifyStore(string $domain, string $productName, string $brand): ?string
    {
        try {
            // Strip brand name from query for better internal store search
            $searchQuery = trim(preg_replace('/\b' . preg_quote($brand, '/') . '\b/i', '', $productName));
            if (strlen($searchQuery) < 3) {
                $searchQuery = $productName;
            }

            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36'
            ])->timeout(5)->get($domain . '/search/suggest.json', [
                'q' => $searchQuery,
                'resources[type]' => 'product'
            ]);

            if (!$response->successful()) {
                return null;
            }

            $data = $response->json();
            $products = $data['resources']['results']['products'] ?? [];
            if (empty($products)) {
                return null;
            }

            // Pick the first result that has a valid image
            foreach ($products as $p) {
                $img = $p['image'] ?? null;
                if ($img && (str_starts_with($img, 'http://') || str_starts_with($img, 'https://'))) {
                    // Ensure HTTPS and full resolution
                    $cleanImg = preg_replace('/_small|_compact|_medium|_large|_grande/', '', $img);
                    if (str_starts_with($cleanImg, '//')) {
                        $cleanImg = 'https:' . $cleanImg;
                    }
                    return $cleanImg;
                }
            }
        } catch (Throwable $e) {
            Log::info("Shopify search failed for {$domain}: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Stage 3: Search Miss Numérique live search.
     */
    protected function searchMissNumeriqueLive(string $productName, ?string $brand): ?string
    {
        try {
            $brand = $brand ?: $this->detectBrand($productName);
            $searchQuery = $this->cleanSearchQuery($productName, $brand);
            $url = 'https://www.mnphotovideo.com/search.php?q=' . urlencode($searchQuery);

            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
            ])->timeout(7)->get($url);

            if (!$response->successful()) {
                return null;
            }

            $html = $response->body();

            // Extract product page links
            if (!preg_match_all('/<a[^>]+title=\"([^\"]+)\"[^>]+href=\"(\/[^\"]+-p-(\d+)\.html)\"/i', $html, $matches, PREG_SET_ORDER)) {
                return null;
            }

            $targetClean = $this->cleanText($productName);
            $targetIsAccessory = $this->isAccessory($targetClean);
            $targetTokens = array_values(array_filter(explode(' ', $targetClean), fn($t) => strlen($t) > 1 || is_numeric($t)));
            $modelTokens = [];
            for ($i = 0; $i < count($targetTokens); $i++) {
                $t = $targetTokens[$i];
                if (in_array($t, ['alpha', 'eos', 'lumix', 'fx', 'z', 'r', 'x']) && isset($targetTokens[$i + 1]) && (is_numeric($targetTokens[$i + 1]) || strlen($targetTokens[$i + 1]) <= 3)) {
                    $modelTokens[] = $t . $targetTokens[$i + 1];
                    if ($t === 'alpha') {
                        $modelTokens[] = 'a' . $targetTokens[$i + 1];
                    }
                }
                if (preg_match('/[0-9]/', $t) || in_array($t, ['ii', 'iii', 'iv', 'v', 'vi', 'pro', 'max', 'air', 'mini', 'plus', 'ultra', 'pocket', 'action'])) {
                    $modelTokens[] = $t;
                }
            }
            $modelTokens = array_values(array_unique($modelTokens));

            foreach (array_slice($matches, 0, 10) as $m) {
                $candTitle = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $candClean = $this->cleanText($candTitle);
                $candLink = 'https://www.mnphotovideo.com' . $m[2];

                // If target is NOT accessory, reject accessory products
                if (!$targetIsAccessory && $this->isAccessory($candClean)) {
                    continue;
                }

                // Check brand match
                if ($brand && strtolower($brand) !== 'unknown' && !str_contains($candClean, strtolower($brand))) {
                    continue;
                }

                // Check core model match (must match primary model identifier, not just "ii" or "pro")
                $modifiers = ['ii', 'iii', 'iv', 'v', 'vi', 'pro', 'max', 'air', 'mini', 'plus', 'ultra', 'pocket', 'action', 'mark'];
                $coreModels = array_values(array_filter($modelTokens, fn($m) => !in_array($m, $modifiers)));

                if (!empty($coreModels)) {
                    $hasCoreMatch = false;
                    foreach ($coreModels as $cm) {
                        if (preg_match('/\b' . preg_quote($cm, '/') . '\b/i', $candClean)) {
                            $hasCoreMatch = true;
                            break;
                        } elseif (preg_match('/^([a-z]+\d+)[a-z]$/', $cm, $mb) && preg_match('/\b' . preg_quote($mb[1], '/') . '\b/i', $candClean)) {
                            $hasCoreMatch = true;
                            break;
                        }
                    }
                    if (!$hasCoreMatch) {
                        continue;
                    }
                } elseif (!empty($modelTokens)) {
                    $hasModelMatch = false;
                    foreach ($modelTokens as $mt) {
                        if (preg_match('/\b' . preg_quote($mt, '/') . '\b/i', $candClean)) {
                            $hasModelMatch = true;
                            break;
                        }
                    }
                    if (!$hasModelMatch) {
                        continue;
                    }
                }

                // Check conflicting explicit multi-digit numbers (e.g. 6700 vs 6600)
                if (preg_match('/\b(\d{3,5})\b/', $targetClean, $targetNum)) {
                    if (!str_contains($candClean, $targetNum[1])) {
                        continue;
                    }
                }

                // Check generation tokens (ii, iii, iv, v, vi)
                $generationTokens = ['ii', 'iii', 'iv', 'v', 'vi'];
                foreach ($generationTokens as $gen) {
                    if (in_array($gen, $modelTokens)) {
                        if (!preg_match('/(\b|[0-9a-z])' . preg_quote($gen, '/') . '\b/i', $candClean)) {
                            continue 2;
                        }
                    }
                }

                // Compound camera model check (e.g. a7ii vs a7iv, a7iii, a7r, a6700)
                if (preg_match('/\b(a\d+[a-z]*|alpha\s*\d+[a-z]*|r\d+[a-z]*|z\d+[a-z]*|x-t\d+[a-z]*|action\s*\d+|pocket\s*\d+|hero\s*\d+)\s*(ii|iii|iv|v|vi)?\b/i', $targetClean, $targetCamMatch)) {
                    $targetCam = str_replace('alpha', 'a', preg_replace('/\s+/', '', strtolower($targetCamMatch[0])));
                    if (preg_match('/\b(a\d+[a-z]*|alpha\s*\d+[a-z]*|r\d+[a-z]*|z\d+[a-z]*|x-t\d+[a-z]*|action\s*\d+|pocket\s*\d+|hero\s*\d+)\s*(ii|iii|iv|v|vi)?\b/i', $candClean, $candCamMatch)) {
                        $candCam = str_replace('alpha', 'a', preg_replace('/\s+/', '', strtolower($candCamMatch[0])));
                        if ($targetCam !== $candCam) {
                            continue;
                        }
                    }
                }

                // Fetch product page to get official og:image
                $pageRes = Http::withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)'
                ])->timeout(5)->get($candLink);

                if ($pageRes->successful()) {
                    if (preg_match('/<meta\s+property=[\x22\x27]og:image[\x22\x27]\s+content=[\x22\x27](https?:\/\/[^\x22\s]+?\.(?:jpg|jpeg|png|webp)[^\x22\x27]*)/i', $pageRes->body(), $imgMatch)) {
                        $imgUrl = html_entity_decode($imgMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        if (str_starts_with($imgUrl, 'http://')) {
                            $imgUrl = 'https://' . substr($imgUrl, 7);
                        }
                        if (str_contains($imgUrl, '/images/produits/large/')) {
                            $imgUrl = str_replace('/images/produits/large/', '/images/produits/big/', $imgUrl);
                        }
                        return $imgUrl;
                    }
                }
            }
        } catch (Throwable $e) {
            Log::info('MissNumérique live search failed: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Stage 4: Search Wikimedia Commons for camera equipment.
     */
    protected function searchWikimediaCommons(string $productName, ?string $brand): ?string
    {
        try {
            $brand = $brand ?: $this->detectBrand($productName);
            $cleanName = $this->cleanSearchQuery($productName, $brand);

            // If Sony Alpha camera, also include ILCE model code if known
            $altTerms = [];
            if (preg_match('/\b(ilce-[0-9a-z]+)\b/i', $productName, $ilceM)) {
                $altTerms[] = $ilceM[1];
            } elseif (preg_match('/\ba(\d{4})\b/i', $cleanName, $aNum)) {
                $altTerms[] = 'ILCE-' . $aNum[1];
            } elseif (preg_match('/\ba7\s*(ii|iii|iv|v|r|s)?\b/i', $cleanName, $a7M)) {
                $altTerms[] = 'ILCE-7' . strtoupper($a7M[1] ?? '');
            }

            $searchTerms = trim(($brand ?: '') . ' ' . $cleanName);
            if (!empty($altTerms)) {
                $searchTerms .= ' OR ' . implode(' OR ', $altTerms);
            }

            $searchUrl = 'https://commons.wikimedia.org/w/api.php?action=query&list=search&srsearch=' . urlencode($searchTerms) . '&srnamespace=6&format=json&srlimit=15';

            $response = Http::withHeaders([
                'User-Agent' => 'CameraOfficialCatalog/1.0 (ecome-store)'
            ])->timeout(6)->get($searchUrl);

            if (!$response->successful()) {
                return null;
            }

            $results = $response->json()['query']['search'] ?? [];
            if (empty($results)) {
                return null;
            }

            $targetClean = $this->cleanText($productName);
            $targetIsAccessory = $this->isAccessory($targetClean);
            $targetTokens = array_values(array_filter(explode(' ', $targetClean), fn($t) => strlen($t) > 1 || is_numeric($t)));
            $modelTokens = [];
            for ($i = 0; $i < count($targetTokens); $i++) {
                $t = $targetTokens[$i];
                if (in_array($t, ['alpha', 'eos', 'lumix', 'fx', 'z', 'r', 'x']) && isset($targetTokens[$i + 1]) && (is_numeric($targetTokens[$i + 1]) || strlen($targetTokens[$i + 1]) <= 3)) {
                    $modelTokens[] = $t . $targetTokens[$i + 1];
                    if ($t === 'alpha') {
                        $modelTokens[] = 'a' . $targetTokens[$i + 1];
                    }
                }
                if (preg_match('/[0-9]/', $t) || in_array($t, ['ii', 'iii', 'iv', 'v', 'vi', 'pro', 'max', 'air', 'mini', 'plus', 'ultra', 'pocket', 'action'])) {
                    $modelTokens[] = $t;
                }
            }
            $modelTokens = array_values(array_unique($modelTokens));

            $modifiers = ['ii', 'iii', 'iv', 'v', 'vi', 'pro', 'max', 'air', 'mini', 'plus', 'ultra', 'pocket', 'action', 'mark'];
            $coreModels = array_values(array_filter($modelTokens, fn($m) => !in_array($m, $modifiers)));

            $candidates = [];
            foreach (array_slice($results, 0, 15) as $res) {
                $title = $res['title'] ?? '';
                $cleanTitle = $this->cleanText($title);
                $tLow = strtolower($title);

                // STRICT REJECTION: Reject store displays, shop counters, expos, rear views, unboxings, multiple bodies
                $rejectPatterns = [
                    'display', 'showroom', 'shop', 'store', 'mall', 'counter', 'window', 'showcase', 'shelf',
                    'bodies', 'rear', 'lateral', 'crop', 'side view', 'back view', 'bottom view', 'top view',
                    'inside', 'box', 'unboxing', 'strap', 'booth', 'expo', 'fair', 'convention',
                    'comparison', 'vs ', 'sample', 'test', 'event', 'john lewis', 'best buy', 'ck camera',
                    'bluewater', 'at ck', 'hands-on', 'hands on', 'review'
                ];
                foreach ($rejectPatterns as $rp) {
                    if (str_contains($tLow, $rp)) {
                        continue 2;
                    }
                }

                if (!$targetIsAccessory && $this->isAccessory($cleanTitle)) {
                    continue;
                }

                // Check brand match
                if ($brand && strtolower($brand) !== 'unknown' && !str_contains($cleanTitle, strtolower($brand))) {
                    continue;
                }

                // Check core model match
                if (!empty($coreModels)) {
                    $hasCoreMatch = false;
                    foreach ($coreModels as $cm) {
                        if (preg_match('/\b' . preg_quote($cm, '/') . '\b/i', $cleanTitle) || str_contains($cleanTitle, $cm)) {
                            $hasCoreMatch = true;
                            break;
                        }
                    }
                    if (!$hasCoreMatch) {
                        continue;
                    }
                } elseif (!empty($modelTokens)) {
                    $hasModelMatch = false;
                    foreach ($modelTokens as $mt) {
                        if (preg_match('/\b' . preg_quote($mt, '/') . '\b/i', $cleanTitle) || str_contains($cleanTitle, $mt)) {
                            $hasModelMatch = true;
                            break;
                        }
                    }
                    if (!$hasModelMatch) {
                        continue;
                    }
                }

                // STRICT RULE: Enforce generation matching (ii, iii, iv, v, vi)
                $generationTokens = ['ii', 'iii', 'iv', 'v', 'vi'];
                foreach ($generationTokens as $gen) {
                    if (in_array($gen, $modelTokens)) {
                        if (!preg_match('/(\b|[0-9a-z])' . preg_quote($gen, '/') . '\b/i', $cleanTitle)) {
                            continue 2;
                        }
                    }
                }

                $score = 0;

                // Massive boost for studio front views and primary catalog packshots
                if (str_contains($tLow, 'front view') || str_contains($tLow, 'front')) $score += 60;
                if (str_contains($tLow, 'studio') || str_contains($tLow, 'white background')) $score += 50;
                if (preg_match('/-\s*01\./i', $tLow) || str_ends_with($tLow, '- 01.jpg')) $score += 40;
                if (str_contains($tLow, 'without body cap') || str_contains($tLow, 'with body cap')) $score += 30;
                if (str_contains($tLow, 'body')) $score += 15;

                $candidates[] = [
                    'title' => $title,
                    'score' => $score
                ];
            }

            if (empty($candidates)) {
                return null;
            }

            usort($candidates, fn($a, $b) => $b['score'] <=> $a['score']);
            $bestCandidate = $candidates[0]['title'];

            // Get direct file URL for best candidate
            $infoUrl = 'https://commons.wikimedia.org/w/api.php?action=query&titles=' . urlencode($bestCandidate) . '&prop=imageinfo&iiprop=url|size&format=json';
            $infoRes = Http::withHeaders([
                'User-Agent' => 'CameraOfficialCatalog/1.0 (ecome-store)'
            ])->timeout(5)->get($infoUrl);

            if ($infoRes->successful()) {
                $pages = $infoRes->json()['query']['pages'] ?? [];
                foreach ($pages as $p) {
                    $imgUrl = $p['imageinfo'][0]['url'] ?? null;
                    if ($imgUrl && !str_ends_with(strtolower($imgUrl), '.svg')) {
                        return $imgUrl;
                    }
                }
            }
        } catch (Throwable $e) {
            Log::info('Wikimedia search failed: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Download the official image, store it on disk, and update the Product model.
     */
    public function downloadAndAttachImage(Product $product, string $imageUrl, ?string $brand = null, bool $isPrimary = true): ?array
    {
        try {
            $imageUrl = html_entity_decode($imageUrl, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $imageUrl = str_replace(' ', '%20', $imageUrl);

            // Automatically upgrade Miss Numérique images from /large/ (320x240) to /big/ (640x480 high-res)
            if (str_contains($imageUrl, '/images/produits/large/')) {
                $imageUrl = str_replace('/images/produits/large/', '/images/produits/big/', $imageUrl);
            }

            // Upgrade Shopify images to original master resolution (1600x1600 / 2048x2048)
            if (str_contains($imageUrl, 'cdn.shopify.com')) {
                $imageUrl = preg_replace('/_(?:small|compact|medium|large|grande|pico|icon|\d+x\d*)\./i', '.', $imageUrl);
                // Strip width limiting query params like ?width=500
                $imageUrl = preg_replace('/(\?|&)width=\d+/i', '', $imageUrl);
            }

            // Upgrade SmallRig images to high-res if available
            if (str_contains($imageUrl, 'static.smallrig.com') && str_contains($imageUrl, '/small/')) {
                $imageUrl = str_replace('/small/', '/public/', $imageUrl);
            }

            if (!$this->isPublicUrl($imageUrl)) {
                Log::warning("Refused image address {$imageUrl} for product #{$product->id}");
                return null;
            }

            $sources = [$imageUrl];
            if (str_contains($imageUrl, '/images/produits/big/')) {
                $sources[] = str_replace('/images/produits/big/', '/images/produits/large/', $imageUrl);
            }

            $body = null;
            $info = false;
            foreach ($sources as $source) {
                $body = $this->fetchMany([$source], 30)[0];
                $info = $body === null ? false : @getimagesizefromstring($body);
                if ($info) {
                    break;
                }
            }

            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
            $ext = $info ? ($extensions[$info['mime']] ?? null) : null;

            // An error page or a tracking pixel is not a product photo.
            if (!$ext || strlen($body) < 3000) {
                Log::warning("Not a usable image at {$imageUrl} for product #{$product->id}");
                return null;
            }

            $uniqueSuffix = time() . '_' . Str::random(6);
            $filename = $product->id . '_' . Str::slug(substr($product->name, 0, 30)) . '_' . $uniqueSuffix . '.' . $ext;
            $relativeDir = 'products/official';
            $fullStorageDir = storage_path('app/public/' . $relativeDir);

            if (!file_exists($fullStorageDir)) {
                mkdir($fullStorageDir, 0755, true);
            }

            $relativePath = $relativeDir . '/' . $filename;
            $fullSavedPath = storage_path('app/public/' . $relativePath);
            file_put_contents($fullSavedPath, $body);

            // Compute dimensions & quality
            $info = @getimagesize($fullSavedPath);
            $width = $info[0] ?? null;
            $height = $info[1] ?? null;
            $quality = 'sd';
            if ($width >= 2000 || $height >= 2000) {
                $quality = '4k';
            } elseif ($width >= 1200 || $height >= 1200) {
                $quality = 'fhd';
            } elseif ($width < 600 && $height < 600) {
                $quality = 'low';
            }

            // The shared stock pictures make way for the product's first real photo.
            if ($isPrimary) {
                ProductImage::where('product_id', $product->id)->where('image_path', 'like', 'images/camera/%')->delete();
            }

            if ($isPrimary) {
                // Update product main image and dimensions
                $product->update([
                    'image' => $relativePath,
                    'image_width' => $width,
                    'image_height' => $height,
                    'image_quality' => $quality,
                ]);

                // Demote existing primary images
                ProductImage::where('product_id', $product->id)
                    ->where('is_primary', true)
                    ->update(['is_primary' => false]);

                $productImage = ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $relativePath,
                    'sort_order' => 0,
                    'is_primary' => true,
                ]);
            } else {
                // Append as additional gallery image
                $maxSort = (int)(ProductImage::where('product_id', $product->id)->max('sort_order') ?? 0);
                $productImage = ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $relativePath,
                    'sort_order' => $maxSort + 1,
                    'is_primary' => false,
                ]);

                // If product currently has no main image or placeholder, promote this as main
                if (empty($product->image) || str_contains($product->image, 'cat_cameras') || str_contains($product->image, 'placeholder') || str_contains($product->image, 'images/camera/')) {
                    $product->update([
                        'image' => $relativePath,
                        'image_width' => $width,
                        'image_height' => $height,
                        'image_quality' => $quality,
                    ]);
                    ProductImage::where('product_id', $product->id)->where('image_path', 'like', 'images/camera/%')->delete();
                    ProductImage::where('product_id', $product->id)->update(['is_primary' => false]);
                    $productImage->update(['is_primary' => true]);
                }
            }

            // Clear cache
            Cache::forget('frontend_home_data');
            Cache::forget('frontend_nav_categories');
            Cache::forget('shop_catalog_categories');

            return [
                'path' => $relativePath,
                'image_url' => asset('storage/' . $relativePath),
                'image_id' => $productImage->id,
                'is_primary' => (bool)$productImage->is_primary,
                'sort_order' => $productImage->sort_order,
                'width' => $width,
                'height' => $height,
                'quality' => $quality,
                'badge_html' => $product->image_quality_badge,
            ];
        } catch (Throwable $e) {
            Log::error("Error saving image for product #{$product->id}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Batch sync all products that lack a real official image.
     */
    public function syncAllMissing(int $limit = 0, ?string $brandFilter = null, ?callable $onProgress = null): array
    {
        $query = Product::query();

        if ($brandFilter) {
            $query->where('name', 'LIKE', '%' . $brandFilter . '%');
        }

        $allProducts = $query->orderBy('id', 'asc')->get();
        $stats = [
            'total_checked' => 0,
            'already_had_image' => 0,
            'downloaded' => 0,
            'failed' => 0,
            'processed' => 0,
        ];

        foreach ($allProducts as $product) {
            if ($limit > 0 && $stats['downloaded'] >= $limit) {
                break;
            }

            $stats['total_checked']++;

            if ($this->hasRealImage($product)) {
                $stats['already_had_image']++;
                continue;
            }

            $stats['processed']++;
            $result = $this->fetchForProduct($product);

            if ($result) {
                $stats['downloaded']++;
                $status = 'success';
            } else {
                $stats['failed']++;
                $status = 'not_found';
            }

            if ($onProgress) {
                $onProgress($product, $status, $result, $stats);
            }
        }

        return $stats;
    }

    /**
     * Detect brand name from product name string.
     */
    public function detectBrand(string $name): string
    {
        // Normalize compound brand prefixes like NiceFotoL- or Insta60
        $normalizedName = preg_replace('/^(NiceFoto)[a-zA-Z]?-/i', 'NiceFoto ', $name);
        $normalizedName = preg_replace('/\bInsta60\b/i', 'Insta360', $normalizedName);
        $clean = ' ' . $this->cleanText($normalizedName) . ' ';

        $earliestBrand = null;
        $earliestPos = PHP_INT_MAX;

        foreach ($this->knownBrands as $b) {
            $bClean = ' ' . $this->cleanText($b) . ' ';
            $pos = strpos($clean, $bClean);
            if ($pos !== false && $pos < $earliestPos) {
                $earliestPos = $pos;
                $earliestBrand = $b;
            }
        }

        if ($earliestBrand) {
            return $earliestBrand === 'K&F' ? 'K&F Concept' : $earliestBrand;
        }

        $words = explode(' ', trim($name));
        return $words[0] ?? 'Unknown';
    }

    /**
     * Clean text helper for fuzzy matching.
     */
    /**
     * Clean text helper for fuzzy matching.
     */
    public function cleanText(string $text): string
    {
        // Normalize unicode hyphens, dashes, and non-breaking spaces
        $text = str_replace(["\u{2010}", "\u{2011}", "\u{2012}", "\u{2013}", "\u{2014}", "\u{2015}", "\u{00A0}"], ['-', '-', '-', '-', '-', '-', ' '], $text);
        $text = Str::ascii(strtolower($text));
        return trim(preg_replace('/[^a-z0-9]+/i', ' ', $text));
    }

    protected function cleanSearchQuery(string $name, ?string $brand): string
    {
        $clean = $this->cleanText($name);
        $noise = ['boitier nu', 'kit', 'officiel', 'original', 'pack', 'black', 'noir', 'silver', 'argent', 'tres bonne occasion', 'edition'];
        foreach ($noise as $nw) {
            $clean = trim(preg_replace('/\b' . preg_quote($nw, '/') . '\b/', '', $clean));
        }
        return preg_replace('/\s+/', ' ', $clean);
    }

    public function isCameraBody(string $text): bool
    {
        $clean = $this->cleanText($text);
        if ($this->isAccessory($clean)) {
            return false;
        }
        return (bool) (
            preg_match('/\b(camera|appareil|boitier|eos|alpha|lumix|powershot|instax|hero|osmo|cinema|camescope|reflex|hybride|mirrorless)\b/i', $clean)
            || preg_match('/\b(a7|a7r|a7s|a9|a1|a6000|a6100|a6300|a6400|a6500|a6600|a6700|fx2|fx3|fx5|fx6|fx9|zv 1|zv e10)\b/i', $clean)
            || preg_match('/\b(x t\d|x h\d|x s\d0|x pro\d|x100[a-z]*|gfx)\b/i', $clean)
            || preg_match('/\b(r3|r5|r6|r7|r8|r10|r50|r100|1d|5d|6d|7d|90d|850d|250d|2000d)\b/i', $clean)
            || preg_match('/\b(z5|z6|z7|z8|z9|z30|z50|zf|d6|d850|d780|d7500)\b/i', $clean)
        );
    }

    protected array $accessoryTerms = [
        'cage', 'housse', 'etui', 'case', 'protect', 'batterie', 'battery', 'chargeur', 'charger',
        'bague', 'filtre', 'filter', 'bouchon', 'parasoleil', 'sunhood', 'courroie', 'fixation',
        'plateau', 'bracket', 'rig', 'vis', 'cable', 'poignee', 'handle', 'alimentation', 'power',
        'oeilleton', 'eyecup', 'declencheur', 'telecommande', 'remote', 'dragonne', 'sangle', 'strap',
        'verre trempe', 'protection', 'porte', 'pince', 'clamp', 'support', 'mount', 'adaptateur',
        'adapter', 'cover', 'lens cap', 'capuchon', 'pare soleil', 'moniteur', 'monitor', 'rod',
        'matte box', 'baseplate', 'sac', 'bag', 'valise', 'coque', 'caisson', 'ecouvillons', 'swab',
        'bonnette', 'pare-brise', 'tapis', 'silicone', 'arm', 'bras', 'cold shoe', 'griffe',
        'accessoire', 'accessoires', 'plongee', 'diving',
        'epauliere', 'epaulieres', 'shoulder', 'shoulder rig', 'harnais', 'harness', 'ventouse',
        'rotule', 'trepied', 'tripod', 'monopode', 'monopod', 'perche', 'selfie stick', 'follow focus',
        'transmetteur', 'recepteur', 'diffuseur', 'diffuser', 'softbox', 'reflecteur', 'reflector', 'parapluie', 'umbrella', 'speedlite',
        'plaque', 'plate', 'rail', 'torche', 'doigt', 'vis de', 'embout',
        'snoot', 'boite a lumiere', 'lantern', 'lanterne', 'light stand', 'stand', 'pied', 'boom', 'boompole',
        'nettoyage', 'cleaning', 'kit de nettoyage', 'carte memoire', 'memory card', 'micro sd', 'sd card'
    ];

    public function isAccessory(string $text): bool
    {
        $clean = ' ' . $this->cleanText($text) . ' ';
        foreach ($this->accessoryTerms as $acc) {
            $accClean = ' ' . $this->cleanText($acc) . ' ';
            if (str_contains($clean, $accClean)) {
                return true;
            }
        }
        return false;
    }

    public function getAccessorySubtypes(string $text): array
    {
        $clean = ' ' . $this->cleanText($text) . ' ';
        $subtypes = [
            'hood' => ['pare soleil', 'parasoleil', 'sunhood', 'sunshade'],
            'cage' => ['cage'],
            'handle' => ['poignee', 'handle', 'grip'],
            'battery' => ['batterie', 'battery', 'accumulateur', 'pile'],
            'charger' => ['chargeur', 'charger', 'hub de charge', 'charging case', 'socle de charge', 'station de charge'],
            'diving_case' => ['plongee', 'caisson de plongee', 'boitier de plongee', 'dive case'],
            'lens_guard' => ['lens guard', 'lens cap', 'protection d objectif', 'protege objectif', 'cache objectif'],
            'screen_protector' => ['protection d ecran', 'protecteur d ecran', 'screen protector', 'verre trempe'],
            'remote' => ['telecommande', 'remote', 'declencheur'],
            'clamp' => ['pince', 'clamp', 'super clamp', 'crabe'],
            'mic' => ['micro', 'microphone'],
            'mic_adapter' => ['mic adaptateur', 'adaptateur micro', 'audio adapter'],
            'cable' => ['cable', 'cordon'],
            'filter' => ['filtre', 'filter', 'polariseur', 'cpl', 'nd', 'uv'],
            'strap' => ['sangle', 'strap', 'dragonne', 'harnais'],
            'bag' => ['etui', 'housse', 'sac', 'case', 'valise', 'backpack'],
            'memory_card' => ['carte memoire', 'sd card', 'micro sd', 'memory card', 'cfexpress'],
            'plate' => ['plaque', 'plate', 'l plate', 'plateau'],
        ];

        $found = [];
        foreach ($subtypes as $key => $words) {
            foreach ($words as $w) {
                if (str_contains($clean, ' ' . $w . ' ')) {
                    $found[] = $key;
                    break;
                }
            }
        }
        return $found;
    }

    protected function pickBestCandidate(array $candidates, string $targetClean, array $tokens, array $modelTokens): ?string
    {
        $targetIsAccessory = $this->isAccessory($targetClean);
        $targetIsCamera = $this->isCameraBody($targetClean);
        $bestUrl = null;
        $bestScore = -1;

        // Check if target specifies bundle type (combo, adventure, creator, standard)
        $targetHasCombo = str_contains($targetClean, 'combo');
        $targetHasAdventure = str_contains($targetClean, 'adventure');
        $targetHasStandard = str_contains($targetClean, 'standard');
        $targetSubtypes = $this->getAccessorySubtypes($targetClean);

        foreach ($candidates as $cand) {
            $imgUrl = $cand['image_url'] ?? '';
            if (empty($imgUrl) || !preg_match('/\.(?:jpg|jpeg|png|webp)/i', $imgUrl)) {
                continue;
            }

            // STRICT RULE 9: Reject generic category banners & placeholder URLs
            if (preg_match('/(default\.jpg|AcePro&Ace\.jpg|category-banner|placeholder|-91\.jpg)/i', $imgUrl)) {
                continue;
            }

            $titleClean = $this->cleanText($cand['title'] ?? $cand['title_clean'] ?? '');
            $candIsAccessory = $this->isAccessory($titleClean) || $this->isAccessory($cand['title'] ?? '');

            // STRICT RULE 1: If target is a camera body (or not an accessory), REJECT ALL accessory candidates!
            if ($targetIsCamera && $candIsAccessory) {
                continue;
            }

            // STRICT RULE 2: If target IS an accessory, candidate must NOT be a camera body!
            if ($targetIsAccessory && ($this->isCameraBody($titleClean) || $this->isCameraBody($cand['title'] ?? ''))) {
                continue;
            }

            // STRICT RULE 8: Accessory Functional Subtype Consistency
            if (!empty($targetSubtypes)) {
                $candSubtypes = $this->getAccessorySubtypes($titleClean . ' ' . ($cand['title'] ?? ''));
                $mutuallyExclusive = [
                    'hood' => ['cage', 'handle', 'battery', 'charger', 'bag'],
                    'cage' => ['hood', 'handle', 'battery', 'charger', 'diving_case', 'bag'],
                    'battery' => ['charger', 'hood', 'cage', 'diving_case', 'mic', 'cable'],
                    'charger' => ['battery', 'hood', 'cage', 'diving_case', 'mic'],
                    'diving_case' => ['battery', 'charger', 'hood', 'cage', 'lens_guard'],
                    'lens_guard' => ['diving_case', 'battery', 'charger', 'hood'],
                    'clamp' => ['bag', 'strap', 'hood', 'battery'],
                    'remote' => ['battery', 'charger', 'bag', 'hood'],
                    'cable' => ['battery', 'charger', 'hood', 'cage', 'mic'],
                ];

                $hasConflict = false;
                foreach ($targetSubtypes as $tSub) {
                    if (isset($mutuallyExclusive[$tSub])) {
                        foreach ($mutuallyExclusive[$tSub] as $conflictSub) {
                            if (in_array($conflictSub, $candSubtypes) && !in_array($tSub, $candSubtypes)) {
                                $hasConflict = true;
                                break 2;
                            }
                        }
                    }
                }
                if ($hasConflict) {
                    continue;
                }
            }

            // STRICT RULE 3: Reject conflicting product lines (Action vs Pocket)
            if (str_contains($targetClean, 'action') && !str_contains($targetClean, 'pocket') && str_contains($titleClean, 'pocket')) {
                continue;
            }
            if (str_contains($targetClean, 'pocket') && !str_contains($targetClean, 'action') && str_contains($titleClean, 'action')) {
                continue;
            }

            // STRICT RULE 4: Reject conflicting generation digits (e.g. Action 4 vs Action 3 or 5 or 6)
            if (preg_match('/\b(action|hero|osmo|a|x|fx|r|z)\s*(\d+)\b/i', $targetClean, $targetModelMatch)) {
                $series = strtolower($targetModelMatch[1]);
                $gen = $targetModelMatch[2];
                if (preg_match('/\b' . preg_quote($series, '/') . '\s*(\d+)\b/i', $titleClean, $candModelMatch)) {
                    if ($candModelMatch[1] !== $gen) {
                        continue;
                    }
                }
            }

            // STRICT RULE 5: Enforce generation matching (ii, iii, iv, v, vi)
            $generationTokens = ['ii', 'iii', 'iv', 'v', 'vi'];
            foreach ($generationTokens as $gen) {
                if (in_array($gen, $modelTokens)) {
                    if (!preg_match('/(\b|[0-9a-z])' . preg_quote($gen, '/') . '\b/i', $titleClean)) {
                        continue 2;
                    }
                }
            }

            // STRICT RULE 6: Compound camera model check (e.g. a7ii vs a7iv, a7iii, a7r, a6700 vs a6600)
            if (preg_match('/\b(a\d+[a-z]*|alpha\s*\d+[a-z]*|r\d+[a-z]*|z\d+[a-z]*|x-t\d+[a-z]*|action\s*\d+|pocket\s*\d+|hero\s*\d+)\s*(ii|iii|iv|v|vi)?\b/i', $targetClean, $targetCamMatch)) {
                $targetCam = str_replace('alpha', 'a', preg_replace('/\s+/', '', strtolower($targetCamMatch[0])));
                if (preg_match('/\b(a\d+[a-z]*|alpha\s*\d+[a-z]*|r\d+[a-z]*|z\d+[a-z]*|x-t\d+[a-z]*|action\s*\d+|pocket\s*\d+|hero\s*\d+)\s*(ii|iii|iv|v|vi)?\b/i', $titleClean, $candCamMatch)) {
                    $candCam = str_replace('alpha', 'a', preg_replace('/\s+/', '', strtolower($candCamMatch[0])));
                    if ($targetCam !== $candCam) {
                        continue;
                    }
                }
            }

            // STRICT RULE 7: Brand consistency check
            $targetBrand = strtolower($this->detectBrand($targetClean));
            $candBrand = strtolower($cand['brand'] ?? '');
            $candTitleBrand = strtolower($this->detectBrand($cand['title'] ?? ''));

            $isBrandMatch = ($targetBrand !== 'unknown') && ($candBrand === $targetBrand || $candTitleBrand === $targetBrand || str_contains($titleClean, $targetBrand));

            if ($targetBrand !== 'unknown' && !$isBrandMatch && ($candTitleBrand !== 'unknown' || ($candBrand !== 'unknown' && !empty($candBrand)))) {
                continue;
            }

            $score = 0;

            // Brand match bonus
            if ($isBrandMatch) {
                $score += 30;
            }

            // Official manufacturer source bonus (Insta360, DJI, SmallRig, KFConcept, etc.)
            if (($cand['source'] ?? '') !== 'MissNumerique') {
                $score += 35;
            }

            // If target is camera, strongly favor body packshots
            if ($targetIsCamera) {
                if (preg_match('/\b(boitier|boîtier|body only|appareil|camera|caméra)\b/i', $titleClean)) {
                    $score += 40;
                }
                if (str_contains($titleClean, 'boitier nu') || str_contains($titleClean, 'body only') || str_contains($titleClean, 'boitier seul')) {
                    $score += 30;
                }
            }

            // Model tokens match check
            $matchedModels = 0;
            $hasDigitModel = !empty(array_filter($modelTokens, fn($mt) => (bool) preg_match('/[0-9]/', $mt)));
            $matchedDigitModel = false;

            foreach ($modelTokens as $mt) {
                $isDigit = (bool) preg_match('/[0-9]/', $mt);
                if (preg_match('/\b' . preg_quote($mt, '/') . '(cm|mm|m|g|gb|go|w)?\b/i', $titleClean)) {
                    $matchedModels++;
                    if ($isDigit) $matchedDigitModel = true;
                    $score += 25;
                } elseif (preg_match('/^([a-z]*\d+[a-z]?)[a-z]$/i', $mt, $mb) && preg_match('/\b' . preg_quote($mb[1], '/') . '(cm|mm|m|g|gb|go|w)?\b/i', $titleClean)) {
                    $matchedModels++;
                    if ($isDigit) $matchedDigitModel = true;
                    $score += 20;
                } elseif (preg_match('/^(\d+)in(\d+)$/i', $mt, $mb) && preg_match('/\b' . preg_quote($mb[1] . ' in ' . $mb[2], '/') . '\b/i', $titleClean)) {
                    $matchedModels++;
                    if ($isDigit) $matchedDigitModel = true;
                    $score += 20;
                }
            }

            // If target has numeric model tokens, require at least one numeric match
            if ($hasDigitModel && !$matchedDigitModel) {
                continue;
            }

            // If target has model tokens, require at least one match
            if (!empty($modelTokens) && $matchedModels === 0) {
                continue;
            }

            // Combo / Adventure / Standard bundle match
            if ($targetHasAdventure && str_contains($titleClean, 'adventure')) {
                $score += 35;
            }
            if ($targetHasStandard && str_contains($titleClean, 'standard')) {
                $score += 30;
            }
            if ($targetHasCombo && str_contains($titleClean, 'combo')) {
                $score += 25;
            }

            // Exact phrase match bonus
            if (str_contains($titleClean, $targetClean)) {
                $score += 50;
            }

            // General token overlap
            foreach ($tokens as $tk) {
                if (str_contains($titleClean, $tk)) {
                    $score += 2;
                }
            }

            if ($score > $bestScore && $score >= 35) {
                $bestScore = $score;
                $bestUrl = $cand['image_url'];
            }
        }

        return $bestUrl;
    }

    protected function cacheInSqlite(string $brand, string $title, string $imageUrl, string $source): void
    {
        if (!$this->sqlite) {
            return;
        }

        try {
            $stmt = $this->sqlite->prepare("
                INSERT INTO official_catalog (brand, title, title_clean, image_url, source)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $brand,
                $title,
                $this->cleanText($title),
                $imageUrl,
                $source
            ]);
        } catch (Throwable $e) {
            // Silently ignore insert conflicts
        }
    }

    /**
     * Find verified official 4K / Ultra-HD studio master asset for a product.
     */
    public function findOfficial4kMaster(string $productName, ?string $brand, string $currentUrl): ?string
    {
        // 1. If current URL is from a known master CDN that supports high-res
        if (str_contains($currentUrl, 'cdn.shopify.com')) {
            $upgraded = preg_replace('/_(?:small|compact|medium|large|grande|pico|icon|\d+x\d*)\./i', '.', $currentUrl);
            return preg_replace('/(\?|&)width=\d+/i', '', $upgraded);
        }
        if (str_contains($currentUrl, 'djicdn.com') || str_contains($currentUrl, 'djiits.com')) {
            return preg_replace('/@\d+x\.png/i', '@ultra.png', $currentUrl);
        }
        if (str_contains($currentUrl, 'upload.wikimedia.org')) {
            return $currentUrl;
        }
        if (str_contains($currentUrl, 'bhphoto')) {
            return preg_replace('/images\d+x\d+/i', 'images2500x2500', $currentUrl);
        }
        if (str_contains($currentUrl, 'media-amazon.com') || str_contains($currentUrl, 'images-amazon.com')) {
            return preg_replace('/(?:\._AC_SL\d+_|\._SL\d+_|\._AC_)/i', '._AC_SL2500_', $currentUrl);
        }
        if (str_contains($currentUrl, '/images/produits/')) {
            return str_replace('/images/produits/large/', '/images/produits/big/', $currentUrl);
        }
        if (str_contains($currentUrl, 'static.smallrig.com') && str_contains($currentUrl, '/small/')) {
            return str_replace('/small/', '/public/', $currentUrl);
        }

        return $currentUrl;
    }

    /**
     * Search images for a product. Every result returned has been downloaded far enough
     * to prove it is reachable and is an image, and carries its measured size.
     * Results that match the product name best come first, then the largest.
     */
    public function find4kCandidates(string $productName, ?string $brand = null, int $minWidth = 800, int $limit = 48): array
    {
        $brand = $brand ?: $this->detectBrand($productName);
        $pool = [];

        $add = function (string $url, string $title, string $source, bool $official, ?string $thumb = null) use (&$pool) {
            $url = $this->safeUrl($url);
            if (!isset($pool[$url])) {
                $pool[$url] = [
                    'url' => $url,
                    'thumbnail' => $thumb ? $this->safeUrl($thumb) : $url,
                    'title' => $this->plainText($title),
                    'source' => $this->plainText($source),
                    'is_official' => $official,
                ];
            }
        };

        $officialUrl = $this->findOfficialImageUrl($productName, $brand);
        if ($officialUrl) {
            $add($this->findOfficial4kMaster($productName, $brand, $officialUrl), $productName, 'Catalogue Officiel Fabricant', true);
        }

        foreach ($this->searchCatalogCandidates($productName, $brand, 12) as $match) {
            $add($match['url'], $match['title'], $match['source'], true);
        }

        $wikiUrl = $this->searchWikimediaCommons($productName, $brand);
        if ($wikiUrl) {
            $add($wikiUrl, rawurldecode(basename(parse_url($wikiUrl, PHP_URL_PATH))), 'Wikimedia Commons', false);
        }

        foreach ($this->searchWebCandidates($productName, $brand, max($limit, 48) + 16) as $web) {
            $add($web['url'], $web['title'], $web['source'], str_starts_with($web['source'], 'Site Marque '), $web['thumbnail']);
        }

        $candidates = $this->verifyCandidates(array_values($pool), $minWidth);

        foreach ($candidates as &$candidate) {
            [$candidate['relevance'], $candidate['exact_model']] = $this->relevance(
                $productName,
                $candidate['title'] . ' ' . rawurldecode($candidate['url'])
            );
        }
        unset($candidate);

        usort($candidates, fn ($a, $b) =>
            [$b['exact_model'], $b['relevance'], $b['is_official'], $b['width'] * $b['height']]
            <=> [$a['exact_model'], $a['relevance'], $a['is_official'], $a['width'] * $a['height']]);

        return array_slice($candidates, 0, $limit);
    }

    /**
     * Download the start of every candidate in parallel. Keep the ones that are
     * really images of at least $minWidth on their longer side.
     */
    protected function verifyCandidates(array $candidates, int $minWidth): array
    {
        $verified = [];

        foreach (array_chunk($candidates, 16) as $chunk) {
            $requests = [];
            foreach ($chunk as $i => $candidate) {
                $requests[$i] = $candidate['url'];
            }

            foreach ($this->fetchMany($requests, 7, '0-262143') as $i => $data) {
                $info = $data === null ? false : @getimagesizefromstring($data);
                if (!$info || max($info[0], $info[1]) < $minWidth) {
                    continue;
                }
                [$w, $h] = $info;
                $is4k = max($w, $h) >= 2000;
                $verified[] = $chunk[$i] + [
                    'width' => $w,
                    'height' => $h,
                    'is_4k' => $is4k,
                    'is_fhd' => max($w, $h) >= 1200,
                    'quality' => ($is4k ? '4K Ultra-HD' : (max($w, $h) >= 1200 ? 'Full HD' : 'HD')) . " ({$w}×{$h})",
                    'score' => $is4k ? 90 : 80,
                ];
            }
        }

        return $verified;
    }

    /**
     * GET several URLs at once. Returns the body per key, or null when the request failed.
     */
    protected function fetchMany(array $urls, int $timeout, ?string $range = null): array
    {
        // Some PHP builds (XAMPP on macOS) look host names up one at a time, so
        // dozens of sites queue behind each other. The system's curl does not.
        if (!(curl_version()['features'] & CURL_VERSION_ASYNCHDNS) && is_executable(self::SYSTEM_CURL) && function_exists('proc_open')) {
            return $this->fetchManyWithSystemCurl($urls, $timeout, $range);
        }

        $multi = curl_multi_init();
        $handles = [];

        foreach ($urls as $key => $url) {
            $handle = curl_init($url);
            curl_setopt_array($handle, $this->curlOptions($url, $timeout));
            if ($range) {
                curl_setopt($handle, CURLOPT_RANGE, $range);
            }
            curl_multi_add_handle($multi, $handle);
            $handles[$key] = $handle;
        }

        do {
            $status = curl_multi_exec($multi, $running);
            if ($running) {
                curl_multi_select($multi, 0.2);
            }
        } while ($running && $status === CURLM_OK);

        $bodies = [];
        foreach ($handles as $key => $handle) {
            $code = curl_getinfo($handle, CURLINFO_HTTP_CODE);
            // Nothing that was answered by this machine or the local network is used.
            $public = filter_var(curl_getinfo($handle, CURLINFO_PRIMARY_IP), FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
            $bodies[$key] = ($code >= 200 && $code < 300 && $public) ? curl_multi_getcontent($handle) : null;
            curl_multi_remove_handle($multi, $handle);
        }
        curl_multi_close($multi);

        return $bodies;
    }

    /**
     * Same contract as fetchMany, using one parallel run of the system's curl.
     * Arguments are passed as a list, so no shell ever reads the addresses.
     */
    protected function fetchManyWithSystemCurl(array $urls, int $timeout, ?string $range): array
    {
        $bodies = array_fill_keys(array_keys($urls), null);
        if (!$urls) {
            return $bodies;
        }

        $directory = sys_get_temp_dir() . '/images-' . bin2hex(random_bytes(8));
        mkdir($directory, 0700);

        $command = [self::SYSTEM_CURL, '--parallel', '--parallel-max', '32', '--silent'];
        $files = [];
        foreach (array_values($urls) as $n => $url) {
            $files[$n] = $directory . '/' . $n;
            $options = $this->curlOptions($url, $timeout);
            if ($n > 0) {
                $command[] = '--next';
            }
            array_push($command,
                '--globoff', '--location', '--max-redirs', '5',
                '--proto', '=http,https', '--proto-redir', '=http,https',
                '--connect-timeout', (string) $options[CURLOPT_CONNECTTIMEOUT] * 2,
                '--max-time', (string) $timeout,
                '--user-agent', $options[CURLOPT_USERAGENT],
                '--write-out', '%{filename_effective}\t%{http_code}\t%{remote_ip}\n',
                '--output', $files[$n]
            );
            foreach ($options[CURLOPT_HTTPHEADER] as $header) {
                array_push($command, '--header', $header);
            }
            if ($range) {
                array_push($command, '--range', $range);
            }
            array_push($command, '--url', $url);
        }

        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
        if (is_resource($process)) {
            $report = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            proc_close($process);

            $keys = array_keys($urls);
            foreach (explode("\n", trim($report)) as $line) {
                [$file, $code, $ip] = array_pad(explode("\t", $line), 3, '');
                $n = array_search($file, $files, true);
                $public = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
                if ($n !== false && $code >= 200 && $code < 300 && $public && is_file($file)) {
                    $bodies[$keys[$n]] = file_get_contents($file);
                }
            }
        }

        array_map('unlink', glob($directory . '/*'));
        rmdir($directory);

        return $bodies;
    }

    /**
     * The search and the download use the same request, so what is shown can be saved.
     */
    protected function curlOptions(string $url, int $timeout): array
    {
        $host = parse_url($url, PHP_URL_HOST);

        return [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
            CURLOPT_HTTPHEADER => [
                'Accept: image/webp,image/png,image/jpeg,text/html;q=0.8,*/*;q=0.5',
                'Accept-Language: fr-FR,fr;q=0.9,en-US;q=0.8,en;q=0.7',
                'Referer: https://' . $host . '/',
            ],
        ];
    }

    /**
     * Only web addresses on the public internet: never this machine or the local network.
     */
    protected function isPublicUrl(string $url): bool
    {
        static $hosts = [];

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = (string) parse_url($url, PHP_URL_HOST);
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        return $hosts[$host] ??= (bool) filter_var(
            gethostbyname(trim($host, '[]')),
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );
    }

    /** Titles come from other websites and are shown in the admin page. */
    protected function plainText(string $text): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(str_replace(['<', '>', '"', "'", '`', '\\'], [' ', ' ', '’', '’', '’', ' '], $text));
    }

    protected function safeUrl(string $url): string
    {
        return str_replace([' ', '"', "'", '<', '>', '`', '\\'], ['%20', '%22', '%27', '%3C', '%3E', '%60', '%5C'], $url);
    }

    /**
     * How well a title or address matches the product: [share of words found,
     * whether the model names (words with digits, or short codes such as "ZR") are all there].
     */
    protected function relevance(string $productName, string $text): array
    {
        $generic = ['camera', 'cinema', 'plein', 'format', 'full', 'frame', 'avec', 'pour', 'with', 'for', 'and', 'the',
            'de', 'la', 'le', 'du', 'des', 'kit', 'combo', 'pro', 'boitier', 'nu', 'body', 'objectif', 'lens', 'mirrorless',
            'digital', 'appareil', 'photo', 'standard', 'uniquement'];

        $words = array_values(array_diff(array_unique(explode(' ', $this->cleanText($productName))), $generic));
        if (!$words) {
            return [0.0, false];
        }

        $haystack = ' ' . $this->cleanText($text) . ' ';
        $found = array_filter($words, fn ($word) => str_contains($haystack, ' ' . $word . ' '));
        $models = array_filter($words, fn ($word) => preg_match('/\d/', $word) || strlen($word) <= 2);

        return [
            count($found) / count($words),
            $models ? !array_diff($models, $found) : count($found) === count($words),
        ];
    }

    /**
     * Search multiple high-res candidates from SQLite catalog.
     */
    public function searchCatalogCandidates(string $productName, ?string $brand = null, int $limit = 12): array
    {
        if (!$this->sqlite) {
            return [];
        }

        $brand = $brand ?: $this->detectBrand($productName);
        $cleanName = $this->cleanText($productName);
        $nameNoParens = trim(preg_replace('/\([^)]*\)/', '', $productName));
        $cleanModel = trim(preg_replace('/\b\d+(\.\d+)?\s*(mm|cm|m|kg|g|w|v|mah|hz|khz|fps|bit|gb|tb|in|inch|pouces)\b/i', '', $nameNoParens));

        $candidates = [];
        $seen = [];

        try {
            $searchTerms = array_unique(array_filter([$cleanName, $cleanModel, $productName]));
            foreach ($searchTerms as $term) {
                if (strlen($term) < 3) continue;
                $stmt = $this->sqlite->prepare("
                    SELECT title, image_url, source FROM official_catalog
                    WHERE (title_clean LIKE ? OR title LIKE ?)
                      AND image_url NOT LIKE '%default.jpg'
                      AND image_url NOT LIKE '%-91.jpg'
                      AND image_url NOT LIKE '%AcePro&Ace.jpg'
                      AND image_url NOT LIKE '%placeholder%'
                      AND image_url NOT LIKE '%category-banner%'
                    LIMIT ?
                ");
                $stmt->execute(['%' . $term . '%', '%' . $term . '%', $limit]);
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $rawUrl = $row['image_url'];
                    $upgraded = $this->findOfficial4kMaster($productName, $brand, $rawUrl);
                    if (!isset($seen[$upgraded])) {
                        $seen[$upgraded] = true;
                        $candidates[] = [
                            'url' => $upgraded,
                            'thumbnail' => $upgraded,
                            'width' => 2000,
                            'height' => 2000,
                            'title' => $row['title'],
                            'source' => 'Catalogue Officiel (' . ($row['source'] ?? 'Fabricant') . ')',
                            'is_official' => true,
                            'is_4k' => true,
                            'is_fhd' => true,
                            'score' => 98,
                        ];
                    }
                    if (count($candidates) >= $limit) break 2;
                }
            }
        } catch (\Throwable $e) {
            Log::info("Catalog candidate search error: " . $e->getMessage());
        }

        return $candidates;
    }

    /**
     * Search high-resolution product images across the open web (retailers, distributors, camera shops).
     */
    public function searchWebCandidates(string $productName, ?string $brand = null, int $limit = 48): array
    {
        $brand = $brand ?: $this->detectBrand($productName);
        $cleanName = trim(preg_replace('/\([^)]*\)/', '', $productName));
        $cleanName = trim(preg_replace('/\b\d+(\.\d+)?\s*(mm|cm|m|kg|g|w|v|mah|hz|khz|fps|bit|gb|tb|in|inch|pouces)\b/i', '', $cleanName));
        $cleanName = preg_replace('/\s+/', ' ', $cleanName);

        $queries = [
            $cleanName . ' studio packshot white background',
            $cleanName . ' official photography high resolution',
            $cleanName . ' camera angle front back side',
            $cleanName . ' packshot 4k',
            $cleanName . ' studio photography',
        ];

        if ($brand && stripos($cleanName, $brand) === false) {
            $queries[] = $brand . ' ' . $cleanName . ' camera';
            $queries[] = $brand . ' ' . $cleanName . ' studio packshot';
        }

        $candidates = [];
        $seenUrls = [];

        $pages = $this->fetchMany(array_map(
            fn ($query) => 'https://www.bing.com/images/search?q=' . urlencode($query) . '&qft=+filterui:imagesize-large&form=HDRSC2',
            $queries
        ), 8);

        foreach ($pages as $index => $html) {
            $searchQuery = $queries[$index];
            if (count($candidates) >= $limit) {
                break;
            }

            try {
                if (!$html || strlen($html) < 2000) {
                    continue;
                }

                if (!preg_match_all('/class="iusc"[^\>]*m="([^"]+)"/i', $html, $matches)) {
                    continue;
                }

                foreach ($matches[1] as $rawJson) {
                    if (count($candidates) >= $limit) {
                        break;
                    }

                    $decoded = html_entity_decode($rawJson, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $data = json_decode($decoded, true);
                    if (!$data || empty($data['murl'])) {
                        continue;
                    }

                    $rawUrl = $data['murl'];

                    if (!preg_match('/\.(?:jpe?g|png|webp)(\?.*)?$/i', $rawUrl)) {
                        continue;
                    }
                    if (str_contains($rawUrl, 'data:image') || str_contains($rawUrl, 'base64')) {
                        continue;
                    }
                    foreach ($this->placeholderPatterns as $ph) {
                        if (stripos($rawUrl, $ph) !== false) {
                            continue 2;
                        }
                    }

                    $upgradedUrl = $this->findOfficial4kMaster($productName, $brand, $rawUrl);

                    if (isset($seenUrls[$upgradedUrl]) || isset($seenUrls[$rawUrl])) {
                        continue;
                    }
                    $seenUrls[$upgradedUrl] = true;
                    $seenUrls[$rawUrl] = true;

                    $title = $data['t'] ?? $productName;
                    $pageUrl = $data['purl'] ?? '';
                    $pageHost = parse_url($pageUrl, PHP_URL_HOST) ?: parse_url($upgradedUrl, PHP_URL_HOST);

                    $sourceName = 'Distributeur Web';
                    if (str_contains($pageHost, 'amazon.')) {
                        $sourceName = 'Amazon Studio Master';
                    } elseif (str_contains($pageHost, 'bhphotovideo.com')) {
                        $sourceName = 'B&H Photo Video';
                    } elseif (str_contains($pageHost, 'adorama.com')) {
                        $sourceName = 'Adorama Studio';
                    } elseif (str_contains($pageHost, 'walmart.com')) {
                        $sourceName = 'Walmart Retail';
                    } elseif (str_contains($pageHost, 'cameralabs.com') || str_contains($pageHost, 'dpreview.com')) {
                        $sourceName = 'Presse / Test Photo';
                    } elseif ($brand && stripos($pageHost, str_replace([' ', '&', '-'], '', strtolower($brand))) !== false) {
                        $sourceName = 'Site Marque ' . $brand;
                    } elseif ($pageHost) {
                        $sourceName = preg_replace('/^www\./i', '', $pageHost);
                    }

                    $estWidth = 2000;
                    $estHeight = 2000;
                    if (preg_match('/(?:_SL|_AC_SL)(\d+)_/i', $upgradedUrl, $mDim)) {
                        $estWidth = (int)$mDim[1];
                        $estHeight = (int)$mDim[1];
                    } elseif (preg_match('/(\d{3,4})x(\d{3,4})/i', $upgradedUrl, $mDim)) {
                        $estWidth = (int)$mDim[1];
                        $estHeight = (int)$mDim[2];
                    } elseif (str_contains($upgradedUrl, 'images2500x2500')) {
                        $estWidth = 2500;
                        $estHeight = 2500;
                    }

                    $is4k = ($estWidth >= 2000 || $estHeight >= 2000);
                    $isFhd = ($estWidth >= 1200 || $estHeight >= 1200);

                    $candidates[] = [
                        'url' => $upgradedUrl,
                        'thumbnail' => $data['turl'] ?? $upgradedUrl,
                        'width' => $estWidth,
                        'height' => $estHeight,
                        'title' => html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                        'source' => $sourceName,
                        'page_url' => $pageUrl,
                        'quality' => $is4k ? "4K Ultra-HD ({$estWidth}×{$estHeight})" : "Full HD ({$estWidth}×{$estHeight})",
                        'is_official' => false,
                        'is_4k' => $is4k,
                        'is_fhd' => $isFhd,
                        'score' => $is4k ? 90 : 80,
                    ];
                }
            } catch (Throwable $e) {
                Log::warning("Web image search failed for query '{$searchQuery}': " . $e->getMessage());
            }
        }

        return $candidates;
    }

    /**
     * Apply a specific 4K image directly to a product (primary or gallery).
     */
    public function apply4kImage(Product $product, string $imageUrl, bool $isPrimary = true): ?array
    {
        return $this->downloadAndAttachImage($product, $imageUrl, $this->detectBrand($product->name), $isPrimary);
    }

    /**
     * Batch upgrade multiple products to 4K Studio Quality.
     */
    public function bulkUpgrade4k(array $productIds, int $minWidth = 1400): array
    {
        $products = Product::whereIn('id', $productIds)->get();
        $upgraded = 0;
        $failed = 0;
        $details = [];

        foreach ($products as $product) {
            set_time_limit(90);
            $candidates = array_values(array_filter(
                $this->find4kCandidates($product->name, null, $minWidth, 48),
                fn ($candidate) => $candidate['exact_model'] && $candidate['relevance'] >= 0.6
                    // A main product picture, not a wide banner or a tall strip.
                    && $candidate['width'] / $candidate['height'] >= 0.75
                    && $candidate['width'] / $candidate['height'] <= 1.6
            ));
            if (!empty($candidates)) {
                $oldWidth = $product->image_width ?? 0;
                $saved = $this->apply4kImage($product, $candidates[0]['url'], true);
                $savedPath = is_array($saved) ? ($saved['path'] ?? null) : $saved;
                if ($savedPath) {
                    $product->refresh();
                    $upgraded++;
                    $details[] = [
                        'id' => $product->id,
                        'name' => $product->name,
                        'status' => 'success',
                        'old_resolution' => $oldWidth ? "{$oldWidth}px" : 'SD',
                        'new_resolution' => "{$product->image_width}×{$product->image_height}",
                        'quality' => $product->image_quality,
                        'url' => asset('storage/' . $savedPath),
                    ];
                    continue;
                }
            }

            $failed++;
            $details[] = [
                'id' => $product->id,
                'name' => $product->name,
                'status' => 'not_found',
            ];
        }

        return [
            'total' => count($products),
            'upgraded' => $upgraded,
            'failed' => $failed,
            'details' => $details,
        ];
    }
}

