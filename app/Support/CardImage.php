<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

/**
 * Light copies of the shop's photos: a square one for product cards (url) and a
 * resized one that keeps its shape for larger or other uses (fit).
 *
 *  - Photo on white (or transparent): the empty border is trimmed, so every product
 *    fills the card to the same degree.
 *  - Nearly square photo: fills the card.
 *  - Wide or tall photo: shown whole, over a blurred copy of itself.
 *
 * The original file and the database are never touched. The copy is made once and
 * reused until the original changes. Returns null when no copy can be made, and the
 * card then shows the original.
 */
class CardImage
{
    private const SIZE = 600; // twice the widest card, for sharp phone screens
    private const FOLDER = 'cards';
    private const VERSION = 3; // raise it to rebuild every copy
    private const MAX_PIXELS = 30_000_000;
    private const SECONDS_PER_REQUEST = 1.5;

    private static float $spent = 0;
    private static float $limit = self::SECONDS_PER_REQUEST;

    public static function url(?string $path): ?string
    {
        return self::copy($path, 0);
    }

    /** The whole photo, no larger than $max pixels on its longest side. */
    public static function fit(?string $path, int $max): ?string
    {
        return self::copy($path, $max);
    }

    /** For the command line, where no visitor is waiting. */
    public static function withoutTimeLimit(): void
    {
        self::$limit = INF;
    }

    private static function copy(?string $path, int $max): ?string
    {
        $source = self::locate($path);
        if (!$source || !function_exists('imagecreatetruecolor') || !file_exists(public_path('storage'))) {
            return null;
        }

        // WebP is about a third lighter; not every PHP can write it.
        $type = function_exists('imagewebp') ? 'webp' : 'jpg';
        $name = self::FOLDER . '/' . md5($path . '|' . filemtime($source) . '|' . $max . '|' . self::VERSION) . '.' . $type;
        $target = storage_path('app/public/' . $name);

        if (!is_file($target)) {
            // A page full of new photos must not keep the visitor waiting; the rest are made on later visits.
            if (self::$spent >= self::$limit) {
                return null;
            }

            $start = microtime(true);
            $made = self::make($source, $target, $max);
            self::$spent += microtime(true) - $start;

            if (!$made) {
                return null;
            }
        }

        return asset('storage/' . $name);
    }

    /** The photo on disk. Addresses on other websites are not fetched. */
    private static function locate(?string $path): ?string
    {
        if (!$path || preg_match('#^https?://#i', $path) || str_contains($path, '..')) {
            return null;
        }

        $path = ltrim($path, '/');
        $file = match (true) {
            str_starts_with($path, 'images/') => public_path($path),
            str_starts_with($path, 'storage/') => storage_path('app/public/' . substr($path, 8)),
            default => storage_path('app/public/' . $path),
        };

        return is_file($file) ? $file : null;
    }

    private static function make(string $source, string $target, int $max): bool
    {
        try {
            $size = @getimagesize($source);
            if (!$size || $size[0] * $size[1] > self::MAX_PIXELS || !self::fitsInMemory($size[0] * $size[1])) {
                return false;
            }

            $photo = @imagecreatefromstring(file_get_contents($source));
            if (!$photo) {
                return false;
            }
            $photo = self::flatten(self::upright($photo, $source, $size[2]));
            $width = imagesx($photo);
            $height = imagesy($photo);

            if ($max) {
                $scale = min(1, $max / max($width, $height));
                $card = $scale < 1 ? imagescale($photo, (int) round($width * $scale), (int) round($height * $scale), IMG_BICUBIC) : $photo;
            } else {
                $card = self::square($photo);
            }

            if (!is_dir(dirname($target))) {
                @mkdir(dirname($target), 0755, true);
            }

            // Written aside first, so a visitor never receives half a file.
            $partial = $target . '.' . bin2hex(random_bytes(4));

            if (str_ends_with($target, '.webp')) {
                $written = @imagewebp($card, $partial, 80);
            } else {
                imageinterlace($card, true); // appears progressively on slow connections
                $written = @imagejpeg($card, $partial, 82);
            }

            return $written && @rename($partial, $target);
        } catch (\Throwable $e) {
            Log::warning("Could not make a card image from {$source}: " . $e->getMessage());

            return false;
        }
    }

    /** Running out of memory would break the whole page, so very large photos are left as they are. */
    private static function fitsInMemory(int $pixels): bool
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        return $limit <= 0 || memory_get_usage() + $pixels * 11 < $limit;
    }

    private static function square(\GdImage $photo): \GdImage
    {
        $width = imagesx($photo);
        $height = imagesy($photo);
        $card = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($card, 0, 0, imagecolorallocate($card, 255, 255, 255));

        if ($box = self::productOnWhite($photo)) {
            self::place($card, $photo, $box, (int) (self::SIZE * 0.88));
        } elseif ($width / $height >= 0.9 && $width / $height <= 1.12) {
            $side = min($width, $height);
            imagecopyresampled($card, $photo, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), self::SIZE, self::SIZE, $side, $side);
        } else {
            self::backdrop($card, $photo);
            self::place($card, $photo, [0, 0, $width, $height], self::SIZE);
        }

        return $card;
    }

    /** Phone photos are often stored sideways with a note saying how to turn them. */
    private static function upright(\GdImage $photo, string $source, int $type): \GdImage
    {
        if ($type !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
            return $photo;
        }

        $angle = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($source)['Orientation'] ?? 1] ?? 0;

        return $angle ? imagerotate($photo, $angle, 0) : $photo;
    }

    private static function flatten(\GdImage $photo): \GdImage
    {
        $flat = imagecreatetruecolor(imagesx($photo), imagesy($photo));
        imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $photo, 0, 0, 0, 0, imagesx($photo), imagesy($photo));

        return $flat;
    }

    /**
     * When the photo's edges are white, the rectangle [x, y, width, height] holding
     * the product; otherwise null.
     */
    private static function productOnWhite(\GdImage $photo): ?array
    {
        $scale = min(1, 300 / max(imagesx($photo), imagesy($photo)));
        $w = max(1, (int) round(imagesx($photo) * $scale));
        $h = max(1, (int) round(imagesy($photo) * $scale));
        $small = imagecreatetruecolor($w, $h);
        imagecopyresampled($small, $photo, 0, 0, 0, 0, $w, $h, imagesx($photo), imagesy($photo));

        $isWhite = function (int $x, int $y) use ($small): bool {
            $rgb = imagecolorat($small, $x, $y);

            return min(($rgb >> 16) & 255, ($rgb >> 8) & 255, $rgb & 255) >= 238;
        };

        $edge = $white = 0;
        for ($x = 0; $x < $w; $x++) {
            $edge += 2;
            $white += $isWhite($x, 0) + $isWhite($x, $h - 1);
        }
        for ($y = 0; $y < $h; $y++) {
            $edge += 2;
            $white += $isWhite(0, $y) + $isWhite($w - 1, $y);
        }
        if ($white / $edge < 0.92) {
            return null;
        }

        $left = $w;
        $top = $h;
        $right = $bottom = -1;
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                if (!$isWhite($x, $y)) {
                    $left = min($left, $x);
                    $right = max($right, $x);
                    $top = min($top, $y);
                    $bottom = max($bottom, $y);
                }
            }
        }
        if ($right < 0) {
            return null;
        }

        // One sample of slack on each side so that nothing at the edge is shaved off.
        $x = max(0, (int) floor(($left - 1) / $scale));
        $y = max(0, (int) floor(($top - 1) / $scale));

        return [
            $x,
            $y,
            min(imagesx($photo), (int) ceil(($right + 2) / $scale)) - $x,
            min(imagesy($photo), (int) ceil(($bottom + 2) / $scale)) - $y,
        ];
    }

    /** Scale a rectangle of the photo to fit $room pixels and centre it on the card. */
    private static function place(\GdImage $card, \GdImage $photo, array $box, int $room): void
    {
        [$x, $y, $width, $height] = $box;
        $scale = $room / max($width, $height);
        $w = max(1, (int) round($width * $scale));
        $h = max(1, (int) round($height * $scale));

        imagecopyresampled($card, $photo, intdiv(self::SIZE - $w, 2), intdiv(self::SIZE - $h, 2), $x, $y, $w, $h, $width, $height);
    }

    /** A soft, slightly darkened copy of the photo filling the card. */
    private static function backdrop(\GdImage $card, \GdImage $photo): void
    {
        $side = min(imagesx($photo), imagesy($photo));
        $tiny = imagecreatetruecolor(40, 40);
        imagecopyresampled($tiny, $photo, 0, 0, intdiv(imagesx($photo) - $side, 2), intdiv(imagesy($photo) - $side, 2), 40, 40, $side, $side);
        for ($i = 0; $i < 6; $i++) {
            imagefilter($tiny, IMG_FILTER_GAUSSIAN_BLUR);
        }
        imagefilter($tiny, IMG_FILTER_BRIGHTNESS, -25);

        // Enlarged in two steps with another blur between them; one jump from 40px looks blocky.
        $soft = imagecreatetruecolor(200, 200);
        imagecopyresampled($soft, $tiny, 0, 0, 0, 0, 200, 200, 40, 40);
        for ($i = 0; $i < 12; $i++) {
            imagefilter($soft, IMG_FILTER_GAUSSIAN_BLUR);
        }
        imagecopyresampled($card, $soft, 0, 0, 0, 0, self::SIZE, self::SIZE, 200, 200);
    }
}
