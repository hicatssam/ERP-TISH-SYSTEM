<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Where the food sits in a dish photo, and the red it was photographed on.
 *
 * The photos share a red backdrop, but not its shade, and a sandwich can sit much
 * higher in its picture than a burger. The menu card uses these two facts to stand
 * every dish at the same place and to carry the photo's own red to the paper.
 */
final class DishPhoto
{
    private const KEY = 'tish-dish-photos-v1';

    private const GRID = 60;

    /** Larger pictures wait for their small copy (menu:optimize-images). */
    private const MAX_PIXELS = 3_000_000;

    /** The card shows the photo at this share of its own size, starting this far above its top. */
    private const SIZE = 84;

    private const TOP = -7.5;

    /**
     * @param  iterable<string|null>  $urls  addresses returned by PublicImageUrl
     * @return array<string, array{down: float, red: string}> only the photos that need or allow it
     */
    public static function looks(iterable $urls): array
    {
        $known = (array) Cache::get(self::KEY, []);
        $looks = $seen = [];
        foreach ($urls as $url) {
            $file = self::file($url);
            if ($file === null) {
                continue;
            }
            $key = $url.'|'.filemtime($file);
            $seen[$key] = $known[$key] ?? self::measure($file) ?? false;
            if ($seen[$key]) {
                $looks[$url] = $seen[$key];
            }
        }
        if (array_diff_key($seen, $known) !== []) {
            Cache::forever(self::KEY, array_slice($seen + $known, 0, 1000, true));
        }

        return $looks;
    }

    private static function file(?string $url): ?string
    {
        if (! str_starts_with((string) $url, '/storage/')) {
            return null;
        }
        $path = rawurldecode(substr($url, 9));
        $file = str_contains($path, '..') ? '' : Storage::disk('public')->path($path);

        return is_file($file) && is_readable($file) ? $file : null;
    }

    /** @return array{down: float, red: string}|null */
    public static function measure(string $file): ?array
    {
        $info = @getimagesize($file);
        // A picture that is not square is cropped by the card, so its places cannot be read from the file.
        if (! $info || $info[0] * $info[1] > self::MAX_PIXELS || abs($info[0] / $info[1] - 1) > .03
            || ! ($photo = @imagecreatefromstring((string) file_get_contents($file)))) {
            return null;
        }
        $n = self::GRID;
        $small = imagecreatetruecolor($n, $n);
        imagealphablending($small, false);
        imagecopyresampled($small, $photo, 0, 0, 0, 0, $n, $n, $info[0], $info[1]);
        $at = fn (int $x, int $y): array => array_values(imagecolorsforindex($small, imagecolorat($small, $x, $y)));

        // The backdrop: the middle value down both sides, where a wide dish covers only a few rows.
        $sides = [];
        for ($y = 12; $y < 48; $y++) {
            foreach ([2, 3, $n - 4, $n - 3] as $x) {
                $sides[] = $at($x, $y);
            }
        }
        $middle = function (int $channel) use ($sides): int {
            $values = array_column($sides, $channel);
            sort($values);

            return $values[intdiv(count($values), 2)];
        };
        [$red, $green, $blue, $clear] = array_map($middle, [0, 1, 2, 3]);
        if ($clear > 10 || $red < 80 || $green > 50 || $blue > 50) {
            return null;
        }

        $top = $bottom = null;
        for ($y = 0; $y < $n; $y++) {
            $food = 0;
            for ($x = 0; $x < $n; $x++) {
                [$r, $g, $b] = $at($x, $y);
                // Food, or the black plate under it. Its shadow on the red stays red.
                $food += $g > 70 || ($r < 60 && $b > 25) ? 1 : 0;
            }
            if ($food >= 3) {
                $top ??= $y;
                $bottom = $y + 1;
            }
        }
        if ($top === null) {
            return null;
        }
        $place = fn (int $row): float => self::TOP + $row / $n * self::SIZE;
        // Between the badge and the name: centred at 42% of the card, never lower than 60%.
        $down = min(42 - ($place($top) + $place($bottom)) / 2, 60 - $place($bottom));

        return ['down' => round(max(0, min(14, $down)), 1), 'red' => sprintf('#%02x%02x%02x', $red, $green, $blue)];
    }
}
