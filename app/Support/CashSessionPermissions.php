<?php

namespace App\Support;

use App\Models\User;
use App\Models\CashSession;

final class CashSessionPermissions
{
    public static function granular(User $user): bool
    {
        return ! $user->isAdmin()
            && \App\Support\PosPermissions::granular($user);
    }

    public static function allows(User $user, string $action): bool
    {
        if ($user->isAdmin()) return true;

        if (! $user->checkPermissionTo('cash_sessions.manage', 'web')) {
            return false;
        }

        return ! self::granular($user)
            || $user->checkPermissionTo('cash_sessions.' . $action, 'web');
    }

    public static function owns(User $user, CashSession $session): bool
    {
        $employeeId = (int) ($user->employee?->id ?? 0);

        return $employeeId > 0
            && $employeeId === (int) $session->employee_id;
    }

    public static function sameBranch(User $user, CashSession $session): bool
    {
        $locationId = (int) ($user->primaryLocation()?->id ?? 0);

        return $locationId > 0
            && $locationId === (int) $session->location_id;
    }

    public static function canSession(
        User $user,
        CashSession $session,
        string $action
    ): bool {
        if ($user->isAdmin()) return true;

        if (! self::sameBranch($user, $session)) {
            return false;
        }

        return self::allows(
            $user,
            $action . (self::owns($user, $session) ? '_own' : '_others')
        );
    }
}
