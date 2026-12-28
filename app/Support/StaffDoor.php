<?php

namespace App\Support;

use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Keeps strangers away from the sign-in page. While it is on, only a device that
 * opened the private staff link, or that has already signed in, sees the panel.
 * It comes on top of the password and the permissions and replaces neither.
 */
final class StaffDoor
{
    public const COOKIE = 'tish_staff_device';

    public static function isOn(): bool
    {
        return SystemSetting::get('staff_door_on', '0') === '1' && self::key() !== '';
    }

    public static function turnOn(): void
    {
        if (self::key() === '') {
            self::renew();
        }
        SystemSetting::set('staff_door_on', '1');
    }

    public static function turnOff(): void
    {
        SystemSetting::set('staff_door_on', '0');
    }

    /** A new link: the old one stops working, and so do devices that are not signed in now. */
    public static function renew(): void
    {
        SystemSetting::set('staff_door_key', Str::random(40));
    }

    public static function link(): ?string
    {
        return self::key() === '' ? null : route('staff-door', ['key' => self::key()]);
    }

    public static function opensWith(string $key): bool
    {
        return self::key() !== '' && hash_equals(self::key(), $key);
    }

    public static function knows(Request $request): bool
    {
        $value = $request->cookie(self::COOKIE);

        return is_string($value) && self::key() !== '' && hash_equals(self::mark(), $value);
    }

    public static function cookie(): Cookie
    {
        // 400 days is the longest a browser keeps a cookie.
        return cookie(self::COOKIE, self::mark(), 400 * 24 * 60, '/', null, request()->isSecure(), true, false, 'lax');
    }

    private static function key(): string
    {
        return (string) SystemSetting::get('staff_door_key', '');
    }

    private static function mark(): string
    {
        return hash('sha256', 'staff-door|'.self::key());
    }
}
