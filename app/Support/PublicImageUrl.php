<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

final class PublicImageUrl
{
    private const DISK_PREFIXES = [
        'images/sweets-menu/',
        'branding/',
        'products/',
        'product-variants/',
        'menu-cutouts/',
        'categories/',
        'customer-menu/',
        'customer-display/',
        'menu-banners/',
        'banners/',
        'restaurant-menu/',
        'payment-methods/',
    ];


    // TISH-OPTIMIZED-IMAGE-V17

    private static function optimizedImageUrl(
        string $path
    ): ?string {
        if (!app()->bound('request') ||
            app()->runningInConsole()) {
            return null;
        }

        $route = request()->route()?->getName();

        $profile = match ($route) {
            'restaurant.pos.index',
            'restaurant.pos.catalog',
            'restaurant.pos.pulse' => 'pos',

            'customer-menu.show',
            'customer-menu.products',
            'customer-menu.product.show',
            'customer-menu.cart',
            'customer-menu.checkout',
            'customer-menu.favorites' => 'menu',

            default => null,
        };

        if (!$profile) {
            return null;
        }

        // TISH-EXTRA-FAST-IMAGES-V17-3

        $extraSize = null;

        if ($profile === 'menu') {
            $extraSize = match (true) {
                str_starts_with($path, 'categories/') => 320,

                str_starts_with($path, 'branding/') =>
                    str_contains(
                        strtolower(basename($path)), 'favicon'
                    ) ? 96 : (
                        str_contains(
                            strtolower(basename($path)), 'logo'
                        ) ? 512 : null
                    ),

                str_starts_with($path, 'customer-menu/'),
                str_starts_with($path, 'banners/'),
                str_starts_with($path, 'menu-banners/') => 1200,

                str_starts_with($path, 'product-variants/') => 600,

                default => null,
            };
        }

        if ($extraSize === null && !preg_match(
            '#^(products|menu-cutouts|restaurant-menu|product-variants)/#',
            $path
        )) {
            return null;
        }

        try {
            $disk = Storage::disk('public');
            $source = $disk->path($path);

            if (!is_file($source) ||
                !is_readable($source)) {
                return null;
            }

            $key = 'tish-image-hash-v17:'.hash(
                'sha256',
                $path.'|'.filemtime($source).'|'.filesize($source)
            );

            $hash = \Illuminate\Support\Facades\Cache::remember(
                $key,
                86400,
                fn () => hash_file('sha256', $source)
            );

            if (!$hash) {
                return null;
            }

            // Copies made by MenuImageOptimizer first, then the older
            // hand-made ones, then (below) the original image.
            $suffixes = [$extraSize !== null ? '-'.$extraSize : ''];
            if ($profile === 'menu') {
                $widths = \App\Services\MenuImageOptimizer::servedWidths($path);
                $suffixes = [...array_map(fn (int $width): string => '-'.$width, $widths), ...$suffixes];
            }

            $candidates = array_map(fn (string $suffix): string => "tish-optimized/{$profile}/{$hash}{$suffix}.webp", $suffixes);
            if ($profile === 'pos') {
                // The cashier's cards are small: the menu's smallest copy fits them.
                $candidates[] = \App\Services\MenuImageOptimizer::relativePath($hash, 300);
            }

            foreach ($candidates as $relative) {

                if (self::servedFile($relative)) {
                    return '/storage/'.$relative;
                }
            }

        } catch (\Throwable $e) {
            // The original image remains the fallback.
        }

        return null;
    }

    private static function servedFile(string $relative): bool
    {
        $local = realpath(Storage::disk('public')->path($relative));

        return $local !== false
            && realpath(public_path('storage/'.$relative)) === $local
            && is_file($local) && is_readable($local);
    }

    /**
     * srcset for an address returned by url(), or null when the smaller
     * copies do not exist.
     */
    public static function srcset(?string $url): ?string
    {
        if (! preg_match('#^/storage/(tish-optimized/menu/[0-9a-f]{64})-(500|1200)\.webp$#', (string) $url, $match)) {
            return null;
        }

        // 300 and 800 are the copies made before the smaller phone sizes existed.
        foreach ($match[2] === '500' ? [400, 300] : [720, 800] as $small) {
            if (self::servedFile("{$match[1]}-{$small}.webp")) {
                return "/storage/{$match[1]}-{$small}.webp {$small}w, {$url} {$match[2]}w";
            }
        }

        return null;
    }

    /** The smallest address in a srcset() value, or the full address without one. */
    public static function small(?string $url, ?string $srcset): ?string
    {
        return $srcset ? strtok($srcset, ' ') : $url;
    }

    public static function url(?string $path): ?string
    {
        $path = trim((string) $path);

        if ($path === '') {
            return null;
        }

        if (preg_match('#^(https?://|//|data:image/)#i', $path)) {
            return $path;
        }

        $normalized = ltrim(str_replace('\\', '/', $path), '/');

        if (str_contains($normalized, '..') || str_contains($normalized, "\0")) {
            return null;
        }

        foreach (['storage/app/public/', 'public/storage/', 'storage/'] as $prefix) {
            if (str_starts_with($normalized, $prefix)) {
                $normalized = substr($normalized, strlen($prefix));
                break;
            }
        }

        if (self::allowedDiskPath($normalized) && Storage::disk('public')->exists($normalized)) {

            $optimized = self::optimizedImageUrl($normalized);

            if ($optimized !== null) {
                return $optimized;
            }

            // Prefer the already-public file when the deployment's storage
            // mapping points to this exact disk file. Static-only web server
            // rules may otherwise intercept image requests to the Laravel route.
            $local = realpath(Storage::disk('public')->path($normalized));
            $web = realpath(public_path('storage/'.$normalized));

            if ($local !== false && $web === $local && is_file($web) && is_readable($web)) {
                return '/storage/'.implode('/', array_map('rawurlencode', explode('/', $normalized)));
            }

            // Preserve delivery on installations without a working storage link.
            return route('customer-menu.assets.show', ['path' => $normalized], false);
        }

        if (is_file(public_path($normalized))) {
            return asset($normalized);
        }

        return null;
    }

    /**
     * Resolve a local branding image for server-side rendering without relying
     * on public/storage symlinks. Remote URLs are never fetched here.
     */
    public static function localPath(?string $path): ?string
    {
        $path = trim((string) $path);
        if ($path === '' || preg_match('#^(https?://|//|data:)#i', $path)) {
            return null;
        }
        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        if (str_contains($normalized, '..') || str_contains($normalized, "\0")) {
            return null;
        }
        foreach (['storage/app/public/', 'public/storage/', 'storage/'] as $prefix) {
            if (str_starts_with($normalized, $prefix)) {
                $normalized = substr($normalized, strlen($prefix));
                break;
            }
        }
        if (self::allowedDiskPath($normalized) && Storage::disk('public')->exists($normalized)) {
            $local = Storage::disk('public')->path($normalized);
            return is_file($local) && is_readable($local) ? $local : null;
        }
        $local = public_path($normalized);
        return is_file($local) && is_readable($local) ? $local : null;
    }

    public static function allowedDiskPath(string $path): bool
    {
        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0")) {
            return false;
        }

        $prefix = collect(self::DISK_PREFIXES)
            ->first(fn (string $candidate): bool => str_starts_with($path, $candidate));

        if ($prefix === null) {
            return false;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($extension, $prefix === 'images/sweets-menu/'
            ? ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif', 'avif']
            : ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'ico'], true);
    }
}
