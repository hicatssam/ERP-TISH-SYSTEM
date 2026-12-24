<?php

namespace App\Support;

use App\Models\User;
use App\Models\PaymentMethod;

final class PosPermissions
{

    // TISH-POS-GRANULAR-ENFORCEMENT-V29127297
    public static function granular(User $user): bool
    {
        if ($user->isAdmin()) {
            return false;
        }

        // The loaded roles: the same answer as a query, asked once per request.
        return $user->roles->contains(
            fn ($role): bool => (int) $role->id === 3 && $role->guard_name === 'web'
        )
            || $user->checkPermissionTo(
                'restaurant_pos.use', 'web'
            )
            || $user->checkPermissionTo(
                'restaurant_pos.granular', 'web'
            );
    }


    public static function allows(User $user, string $action): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! self::granular($user)) {
            return true;
        }

        return $user->checkPermissionTo(
            'restaurant_pos.' . $action, 'web'
        );
    }

    public static function require(
        User $user, string $action
    ): void {
        abort_unless(
            self::allows($user, $action),
            403,
            'لا تمتلك صلاحية تنفيذ هذه العملية في نقطة البيع.'
        );
    }

    public static function assertCheckout(
        array $data, User $user
    ): void {
        self::require($user, 'orders.create');

        $action = $data['pos_action'] ?? 'bill_payment';

        if ($action === 'kot_print') {
            self::require($user, 'kitchen.dispatch');
            self::require($user, 'kitchen.print');
        }

        if ($action === 'bill_print') {
            self::require($user, 'invoice.print');
        }

        if ((float) ($data['discount_value'] ?? 0) > 0) {
            $discount = $data['discount_type'] ?? 'none';

            if (in_array($discount, ['fixed', 'percentage'], true)) {
                self::require($user, 'discount.' . $discount);
            }
        }

        if ($action === 'kot_print') {
            return;
        }

        $arrangement = $data['payment_arrangement'] ?? '';

        if ($arrangement === 'complimentary') {
            PosComplimentaryGuard::assertAllowed($data,$user);
            return;
        }

        if ($arrangement === 'on_account') {
            self::require($user, 'payments.credit');
        }

        if ($arrangement === 'pay_on_pickup') {
            self::require($user, 'payments.pickup');
        }

        if (in_array($arrangement, ['deposit', 'partial_payment'], true)) {
            self::require($user, 'payments.partial');
        }

        if (in_array($arrangement, ['on_account', 'pay_on_pickup'], true)) {
            return;
        }

        $methods = [];

        if (! empty($data['split_payments'])) {
            self::require($user, 'payments.split');

            foreach ($data['split_payments'] as $part) {
                $methods[] = $part['payment_method_id'] ?? null;
            }
        } elseif (! empty($data['payment_method_id'])) {
            $methods[] = $data['payment_method_id'];
        }

        foreach ($methods as $id) {
            $method = PaymentMethod::query()->active()->findOrFail($id);

            self::require(
                $user,
                $method->type === 'cash'
                    ? 'payments.cash'
                    : 'payments.electronic'
            );
        }
    }
}
