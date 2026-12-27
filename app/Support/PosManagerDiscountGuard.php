<?php

namespace App\Support;

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * How far a person may discount without a manager. The limit belongs to the
 * role and is set on the roles page; a role without its own keeps the default.
 */
final class PosManagerDiscountGuard
{
    private const KEY = 'role_discount_limits';

    /** @return array{percentage: float, fixed: float} */
    public static function defaults(): array
    {
        return [
            'percentage' => (float) config('tish_pos.manager_discount_percentage', 10),
            'fixed' => (float) config('tish_pos.manager_discount_fixed', 20),
        ];
    }

    /** @return array<int, array{percentage: float, fixed: float}> role id => its own limit */
    public static function roleLimits(): array
    {
        $saved = json_decode((string) SystemSetting::get(self::KEY, ''), true);

        return collect(is_array($saved) ? $saved : [])
            ->filter(fn ($row): bool => isset($row['percentage'], $row['fixed']))
            ->mapWithKeys(fn (array $row, $role): array => [(int) $role => [
                'percentage' => (float) $row['percentage'], 'fixed' => (float) $row['fixed'],
            ]])->all();
    }

    public static function saveRoleLimits(array $limits): void
    {
        SystemSetting::set(self::KEY, json_encode((object) $limits, JSON_THROW_ON_ERROR));
    }

    /** The person's limit: with several roles, the widest one. */
    public static function limitsFor(User $user): array
    {
        $own = array_values(array_intersect_key(self::roleLimits(), $user->roles->pluck('id', 'id')->all()));

        return $own === [] ? self::defaults() : [
            'percentage' => max(array_column($own, 'percentage')), 'fixed' => max(array_column($own, 'fixed')),
        ];
    }

    public static function requiresApproval(array $data, User $user): bool
    {
        $type = $data['discount_type'] ?? 'none';
        $value = (float) ($data['discount_value'] ?? 0);

        return $value > 0 && in_array($type, ['percentage', 'fixed'], true)
            && ! self::isManager($user)
            && $value > self::limitsFor($user)[$type];
    }

    public static function isManager(User $user): bool
    {
        return $user->isAdmin()
            || $user->hasRole('Branch Manager')
            || $user->can('restaurant_pos.discount.approve');
    }

    public static function message(User $user): string
    {
        $limit = self::limitsFor($user);

        return "هذا الخصم أكبر من المسموح لك: {$limit['percentage']}% أو {$limit['fixed']} ₪ للخصم الثابت. سجّل العملية من حساب مدير مخوّل.";
    }

    public static function assertAllowed(array $data, User $user): void
    {
        if (self::requiresApproval($data, $user)) {
            throw ValidationException::withMessages(['discount_value' => self::message($user)]);
        }
    }
}
