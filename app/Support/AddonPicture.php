<?php

namespace App\Support;

use App\Models\Modifier;

/** The picture of an add-on in the customer menu and in the add-ons page. */
class AddonPicture
{
    private const DIRECTORY = '/assets/tish-paper/builder/';

    /** What the add-ons without a picture of their own show, by the words of their name. The first that fits. */
    private const KNOWN = [
        '/فرايز|fries/iu' => 'modifier-1eba190d-e2c2-4b59-ae2a-b0979e24c503.webp',
        '/دجاج|chicken/iu' => 'central-addon-53e97391ed7adfe65edb5de2e9913748.webp',
        '/جبن.*(?:بيضاء|ابيض|أبيض)|white cheese/iu' => 'central-addon-38380a7f5e71faf137862ad038aeb28d.webp',
        '/جبن.*(?:صفراء|اصفر|أصفر)|yellow cheese/iu' => 'modifier-9cc37af2-c228-4c3d-a73c-7e2d36fbc3cc.webp',
        '/لحم.*140|140.*meat/iu' => 'central-addon-3c38dfe6adae769b54a6e4a3d72c520e.webp',
        '/لحم.*90|90.*meat/iu' => 'central-addon-25179aadd0f23c37c2f3072608ab6d77.webp',
    ];

    public static function for(Modifier $modifier): ?string
    {
        $saved = is_array($modifier->configuration) ? $modifier->configuration : [];
        $path = self::existing($saved['tish_central_image'] ?? null) ?? self::existing($saved['tish_builder_layer']['image'] ?? null);
        if ($path === null) {
            foreach (self::KNOWN as $words => $file) {
                if (preg_match($words, $modifier->name.' '.$modifier->name_ar) && ($path = self::existing(self::DIRECTORY.$file)) !== null) {
                    break;
                }
            }
        }

        return $path === null ? null : asset(ltrim($path, '/'));
    }

    /** The saved path, or the same picture in another format: some were saved as PNG and later made into WebP. */
    public static function existing(mixed $path): ?string
    {
        if (! is_string($path) || ! preg_match('~^('.self::DIRECTORY.'[a-zA-Z0-9_-]+)\.(png|webp|jpg|jpeg)$~D', $path, $parts)) {
            return null;
        }
        foreach (array_unique([$parts[2], 'webp', 'png', 'jpg', 'jpeg']) as $format) {
            if (is_file(public_path(ltrim("{$parts[1]}.{$format}", '/')))) {
                return "{$parts[1]}.{$format}";
            }
        }

        return null;
    }
}
