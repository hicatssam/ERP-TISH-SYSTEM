<?php

namespace App\Support;

/**
 * Links for the merged customer-menu stylesheets.
 *
 * The bundles are listed in resources/css/customer-menu-bundles.json and built
 * by scripts/build-menu-css.mjs. When a merged file is missing, the original
 * files are linked one by one, so a page never loses its styling.
 */
final class CustomerMenuCss
{
    private const DIRECTORY = 'assets/css/customer-menu/';

    private static ?array $manifest = null;

    /** @return array<int, string> */
    public static function urls(string $bundle): array
    {
        self::$manifest ??= (array) json_decode(
            (string) @file_get_contents(resource_path('css/customer-menu-bundles.json')),
            true
        );

        $entry = self::$manifest[$bundle]
            ?? throw new \InvalidArgumentException("Unknown customer menu stylesheet bundle [{$bundle}].");
        $merged = self::DIRECTORY."bundle-{$bundle}.min.css";

        if (! empty($entry['version']) && is_file(public_path($merged))) {
            return [asset($merged).'?v='.$entry['version']];
        }

        return array_map(
            static fn (string $file): string => asset(self::DIRECTORY.$file)
                .'?v='.(int) @filemtime(public_path(self::DIRECTORY.$file)),
            $entry['files']
        );
    }
}
