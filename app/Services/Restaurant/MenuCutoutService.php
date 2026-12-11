<?php

namespace App\Services\Restaurant;

use App\Support\PublicImageUrl;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Optional, non-destructive transparent artwork cache for the public Tish menu.
 * Original product photos remain untouched; no database columns are required.
 */
class MenuCutoutService
{
    public function enabled(): bool
    {
        return (bool) config('menu_cutouts.enabled', false);
    }

    public function outputPath(string $source): string
    {
        return 'menu-cutouts/'.sha1(trim(str_replace('\\', '/', $source))).'.png';
    }

    public function sourceFile(?string $source): ?string
    {
        if (! is_string($source) || trim($source) === '') {
            return null;
        }

        // Only images already on our server. Never fetch arbitrary image URLs.
        $file = PublicImageUrl::localPath($source);
        if (! $file || ! is_file($file) || ! is_readable($file)) {
            return null;
        }

        $real = realpath($file);
        $publicRoot = realpath(public_path());
        $storageRoot = realpath(Storage::disk('public')->path(''));
        if (! $real || ! (($publicRoot && str_starts_with($real, $publicRoot.DIRECTORY_SEPARATOR))
            || ($storageRoot && str_starts_with($real, $storageRoot.DIRECTORY_SEPARATOR)))) {
            return null;
        }

        if (! in_array(strtolower(pathinfo($real, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }

        if (@filesize($real) > 12 * 1024 * 1024) {
            return null;
        }

        $info = @getimagesize($real);
        if (! $info || ! in_array($info['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)
            || ($info[0] * $info[1]) > 30000000) {
            return null;
        }

        return $real;
    }

    public function needsGeneration(?string $source, bool $force = false): bool
    {
        if (! $this->enabled() || ! $this->sourceFile($source)) {
            return false;
        }

        return $force || $this->cutoutUrl($source) === null;
    }

    public function cutoutUrl(?string $source): ?string
    {
        if (! $this->enabled() || ! $source) {
            return null;
        }

        $original = $this->sourceFile($source);
        if (! $original) {
            return null;
        }

        $path = $this->outputPath($source);
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return null;
        }

        $converted = $disk->path($path);
        if (! is_file($converted) || @filesize($converted) < 100 || @filemtime($converted) < @filemtime($original)) {
            return null;
        }


        // TISH-CUTOUT-FAST-IMAGE-V17-2
        $fastUrl = PublicImageUrl::url($path);

        if (is_string($fastUrl)
            && str_starts_with(
                $fastUrl,
                '/storage/tish-optimized/'
            )) {
            return $fastUrl;
        }

        // Optional offline-generated WebP derivative. The PNG is authoritative
        // and its timestamp/size version the derivative and its browser URL.
        // Never encode or resize during a customer request.
        $version = @filemtime($converted).'-'.@filesize($converted);
        $webp = substr($path, 0, -4).'.v1-'.$version.'.webp';
        $webpFile = $disk->path($webp);
        if (is_file($webpFile) && is_readable($webpFile)
            && @filesize($webpFile) > 0
            && @filesize($webpFile) < @filesize($converted)
            && @filemtime($webpFile) >= @filemtime($converted)) {
            return route('customer-menu.assets.show', [
                'path' => substr($webp, 0, -5).'/webp',
            ], false);
        }

        // Use the already-secured image route; no storage symlink is necessary.
        return PublicImageUrl::url($path);
    }


    // TISH-AUTO-WEBP-V2
    private function generateWebp(string $file): bool
    {
        if (!function_exists('imagewebp') || !is_file($file)) {
            return false;
        }

        clearstatcache(true, $file);

        $size = filesize($file);
        $mtime = filemtime($file);

        $target = substr($file, 0, -4)
            .'.v1-'.$mtime.'-'.$size.'.webp';

        if (
            is_file($target)
            && filesize($target) > 0
            && filesize($target) < $size
            && filemtime($target) >= $mtime
            && (@getimagesize($target)['mime'] ?? '') === 'image/webp'
        ) {
            return true;
        }

        $temp = $target.'.'.bin2hex(random_bytes(6)).'.tmp';

        $src = null;
        $dst = null;

        try {
            $info = @getimagesize($file);

            if (
                !$info
                || $info['mime'] !== 'image/png'
                || $info[0] * $info[1] > 30000000
            ) {
                return false;
            }

            $src = imagecreatefrompng($file);

            if (!$src) return false;

            $width = imagesx($src);
            $height = imagesy($src);

            $ratio = min(1, 800 / max($width, $height));

            $w = max(1, (int) round($width * $ratio));
            $h = max(1, (int) round($height * $ratio));

            $dst = imagecreatetruecolor($w, $h);

            imagealphablending($dst, false);
            imagesavealpha($dst, true);

            imagefill(
                $dst, 0, 0,
                imagecolorallocatealpha($dst, 0, 0, 0, 127)
            );

            imagecopyresampled(
                $dst, $src, 0, 0, 0, 0,
                $w, $h, $width, $height
            );

            if (!imagewebp($dst, $temp, 85)) {
                return false;
            }

            clearstatcache(true, $temp);
            clearstatcache(true, $file);

            if (
                !is_file($temp)
                || filesize($temp) <= 0
                || filesize($temp) >= $size
                || (@getimagesize($temp)['mime'] ?? '') !== 'image/webp'
                || filesize($file) !== $size
                || filemtime($file) !== $mtime
            ) {
                return false;
            }

            return rename($temp, $target);

        } catch (\Throwable $e) {

            \Illuminate\Support\Facades\Log::warning(
                'TISH WebP conversion failed',
                ['error' => $e->getMessage()]
            );

            return false;

        } finally {

            if ($src instanceof \GdImage) imagedestroy($src);
            if ($dst instanceof \GdImage) imagedestroy($dst);

            if (is_file($temp)) @unlink($temp);
        }
    }

    public function generate(string $source, bool $force = false): bool
    {
        if (! $this->needsGeneration($source, $force)) {
            return false;
        }

        $original = $this->sourceFile($source);
        if (! $original) {
            return false;
        }

        $disk = Storage::disk('public');
        $disk->makeDirectory('menu-cutouts');
        $target = $disk->path($this->outputPath($source));
        $temp = $target.'.'.bin2hex(random_bytes(8)).'.png';

        try {
            $process = new Process([
                (string) config('menu_cutouts.python', base_path('.venv-menu-cutouts/bin/python')),
                base_path('scripts/remove_menu_background.py'),
                '--input', $original,
                '--output', $temp,
                '--model', (string) config('menu_cutouts.model', 'u2net'),
            ]);
            $process->setTimeout((int) config('menu_cutouts.timeout', 360));
            $process->run();

            if (! $process->isSuccessful()) {
                throw new RuntimeException('Background removal failed: '.mb_substr($process->getErrorOutput(), 0, 800));
            }

            $info = is_file($temp) ? @getimagesize($temp) : false;
            if (! $info || ($info['mime'] ?? '') !== 'image/png' || @filesize($temp) < 100) {
                throw new RuntimeException('Background removal returned an invalid PNG.');
            }

            if (! @rename($temp, $target)) {
                throw new RuntimeException('Unable to save processed image.');
            }

            $this->generateWebp($target);

            return true;
        } finally {
            if (is_file($temp)) {
                @unlink($temp);
            }
        }
    }
}
