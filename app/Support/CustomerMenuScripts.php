<?php

namespace App\Support;

/**
 * Links for the customer-menu scripts.
 *
 * The scripts are listed in resources/js/customer-menu-scripts.json and
 * minified by scripts/build-menu-js.mjs. When a minified file is missing, the
 * original is linked, so a page never loses its behaviour.
 */
final class CustomerMenuScripts
{
    private const DIRECTORY = 'assets/js/customer-menu/';

    private static ?array $manifest = null;

    public static function url(string $script): string
    {
        self::$manifest ??= (array) json_decode(
            (string) @file_get_contents(resource_path('js/customer-menu-scripts.json')),
            true
        );

        $version = self::$manifest[$script]
            ?? throw new \InvalidArgumentException("Unknown customer menu script [{$script}].");
        $minified = self::DIRECTORY."min/{$script}.js";

        if ($version !== '' && is_file(public_path($minified))) {
            return asset($minified).'?v='.$version;
        }

        $original = self::DIRECTORY."{$script}.js";

        return asset($original).'?v='.(int) @filemtime(public_path($original));
    }
}
