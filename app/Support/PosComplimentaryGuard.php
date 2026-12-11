<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Validation\ValidationException;

final class PosComplimentaryGuard
{
    public static function allows(User $user): bool
    {
        return $user->isAdmin()
            || $user->checkPermissionTo(
                'restaurant_pos.complimentary.create',
                'web'
            );
    }

    public static function assertAllowed(
        array $data,
        User $user
    ): void {
        if (($data['payment_arrangement'] ?? null)
            !== 'complimentary') {
            return;
        }

        if (!self::allows($user)
            || !$user->can('restaurant_pos.use')
            || !$user->can('orders.create')) {

            throw ValidationException::withMessages([
                'payment_arrangement' =>
                    'لا تمتلك صلاحية اعتماد طلبات الضيافة.',
            ]);
        }

        $reason=trim((string)(
            $data['complimentary_reason'] ?? ''
        ));

        if (mb_strlen($reason)<3 ||
            mb_strlen($reason)>300) {

            throw ValidationException::withMessages([
                'complimentary_reason' =>
                    'يجب توضيح سبب الضيافة.',
            ]);
        }

        if (!in_array(
                ($data['pos_action'] ?? 'bill_payment'),
                ['bill_payment','bill_print'],
                true
            )
            || !empty($data['payment_method_id'])
            || !empty($data['split_payments'])
            || (float)($data['paid_amount'] ?? 0)!=0
            || !empty($data['payment_proof'])
            || (float)($data['discount_value'] ?? 0)!=0) {

            throw ValidationException::withMessages([
                'payment_arrangement' =>
                    'لا يمكن دمج الضيافة مع دفعات أو خصومات أخرى.',
            ]);
        }
    }
}
