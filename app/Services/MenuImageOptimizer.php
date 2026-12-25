<?php

namespace App\Services;

use App\Support\PublicImageUrl;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Creates the small WebP copies that PublicImageUrl serves on the customer menu.
 *
 * Originals are only ever read. Every file written here is recorded, so
 * rollback() removes exactly these files and nothing made by hand.
 */
final class MenuImageOptimizer
{
    private const RECORD = 'tish-optimized/generated.json';

    private const MAX_PIXELS = 30_000_000;

    /** Widths wanted for a stored image, largest last. */
    public static function widths(string $path): array
    {
        return match (true) {
            str_starts_with($path, 'categories/') => [160],
            (bool) preg_match('#^(products|product-variants|restaurant-menu|menu-cutouts)/#', $path) => [300, 400, 500],
            (bool) preg_match('#^(customer-menu|banners|menu-banners)/#', $path) => [720, 1200],
            str_starts_with($path, 'branding/') && str_contains(strtolower(basename($path)), 'logo') => [512],
            default => [],
        };
    }

    /** Widths made by earlier versions: still served until the new copies exist. */
    public static function servedWidths(string $path): array
    {
        return array_values(array_unique([
            ...array_reverse(self::widths($path)),
            ...(str_starts_with($path, 'categories/') ? [200] : []),
        ]));
    }

    /** Copies for phones are shown at two to three pixels per dot, where a lower quality cannot be seen. */
    private static function quality(int $width): int
    {
        return [160 => 75, 400 => 72, 720 => 65][$width] ?? 80;
    }

    public static function relativePath(string $hash, int $width): string
    {
        return "tish-optimized/menu/{$hash}-{$width}.webp";
    }

    /** Strip the URL-like prefixes that older rows contain. */
    public static function diskPath(?string $path): ?string
    {
        $path = ltrim(str_replace('\\', '/', trim((string) $path)), '/');
        $path = (string) preg_replace('#^(storage/app/public/|public/storage/|storage/)#', '', $path);

        return $path !== '' && PublicImageUrl::allowedDiskPath($path) ? $path : null;
    }

    /**
     * @return array{status: string, created: array<int, string>, before: int, after: int}
     *                                                                                     status: created, ready, skipped (nothing to gain) or missing
     */
    public function optimize(?string $path, bool $force = false, bool $dryRun = false): array
    {
        $result = ['status' => 'missing', 'created' => [], 'before' => 0, 'after' => 0];
        $path = self::diskPath($path);
        $disk = Storage::disk('public');
        if ($path === null || ! $disk->exists($path)) {
            return $result;
        }

        $source = $disk->path($path);
        $widths = self::widths($path);
        $info = @getimagesize($source);
        if ($widths === [] || ! $info
            || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $info[0] * $info[1] > self::MAX_PIXELS) {
            return ['status' => 'skipped'] + $result;
        }

        $result['before'] = (int) filesize($source);
        $hash = hash_file('sha256', $source);
        $wanted = array_values(array_filter(
            $widths,
            fn (int $width): bool => $force || ! $disk->exists(self::relativePath($hash, $width))
        ));
        if ($wanted === []) {
            return ['status' => 'ready'] + $result;
        }

        $image = $this->read($source, $info[2]);
        $written = [];
        foreach ($wanted as $width) {
            $bytes = $this->encode($image, $width, self::quality($width));
            // A copy that is not smaller would only make the page slower.
            if (strlen($bytes) >= $result['before']) {
                continue;
            }
            $relative = self::relativePath($hash, $width);
            $result['after'] = strlen($bytes);
            $result['created'][] = $relative;
            if (! $dryRun) {
                $this->write($relative, $bytes);
                $written[$relative] = $path;
            }
        }
        imagedestroy($image);
        if ($written !== []) {
            $this->record($written);
        }

        return ['status' => $result['created'] === [] ? 'skipped' : 'created'] + $result;
    }

    /** @return array<int, string> files removed (or that would be removed) */
    public function rollback(bool $dryRun = false): array
    {
        $disk = Storage::disk('public');
        $files = array_values(array_filter(
            array_keys($this->recorded()),
            fn (string $file): bool => (bool) preg_match('#^tish-optimized/menu/[0-9a-f]{64}-\d+\.webp$#', $file)
                && $disk->exists($file)
        ));

        if (! $dryRun) {
            foreach ($files as $file) {
                $disk->delete($file);
            }
            $disk->delete(self::RECORD);
        }

        return $files;
    }

    private function read(string $source, int $type): \GdImage
    {
        $image = @imagecreatefromstring((string) file_get_contents($source));
        if (! $image) {
            throw new RuntimeException('The image could not be read.');
        }
        imagepalettetotruecolor($image);

        // Phone photos keep their rotation in EXIF, which WebP copies lose.
        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $angle = [3 => 180, 6 => -90, 8 => 90][(int) (@exif_read_data($source)['Orientation'] ?? 1)] ?? 0;
            if ($angle !== 0 && ($rotated = imagerotate($image, $angle, 0))) {
                $image = $rotated;
            }
        }

        return $image;
    }

    private function encode(\GdImage $image, int $width, int $quality): string
    {
        $sourceWidth = imagesx($image);
        $sourceHeight = imagesy($image);
        $width = min($width, $sourceWidth);
        $height = max(1, (int) round($sourceHeight * $width / $sourceWidth));

        $copy = imagecreatetruecolor($width, $height);
        imagealphablending($copy, false);
        imagesavealpha($copy, true);
        imagefill($copy, 0, 0, imagecolorallocatealpha($copy, 0, 0, 0, 127));
        imagecopyresampled($copy, $image, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight);

        ob_start();
        $encoded = imagewebp($copy, null, $quality);
        $bytes = (string) ob_get_clean();
        imagedestroy($copy);
        if (! $encoded || $bytes === '') {
            throw new RuntimeException('The WebP copy could not be created.');
        }

        return $bytes;
    }

    /** Write beside the target and rename: visitors never receive half a file. */
    private function write(string $relative, string $bytes): void
    {
        $disk = Storage::disk('public');
        $temporary = $relative.'.'.bin2hex(random_bytes(4)).'.tmp';
        if (! $disk->put($temporary, $bytes) || ! $disk->move($temporary, $relative)) {
            throw new RuntimeException('The WebP copy could not be saved.');
        }
    }

    private function recorded(): array
    {
        $disk = Storage::disk('public');

        return $disk->exists(self::RECORD) ? (array) json_decode((string) $disk->get(self::RECORD), true) : [];
    }

    private function record(array $written): void
    {
        $lock = fopen(storage_path('framework/menu-images.lock'), 'c');
        if ($lock) {
            flock($lock, LOCK_EX);
        }
        try {
            $this->write(self::RECORD, (string) json_encode(
                $written + $this->recorded(),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
            ));
        } finally {
            if ($lock) {
                fclose($lock);
            }
        }
    }
}
