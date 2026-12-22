<?php

declare(strict_types=1);

namespace App\Services\Restaurant\Hospitality;

use App\Models\User;
use App\Support\PosComplimentaryGuard;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class HospitalityPolicy
{
    public const MODE_APPEND = 'append_item';
    public const MODE_ITEM = 'convert_item';
    public const MODE_ORDER = 'convert_order';

    // TISH-HOSPITALITY-GRANULAR-PERMISSIONS-V1

    public static function allows(User $actor, string $mode): bool
    {
        $permission = match ($mode) {
            self::MODE_APPEND => 'restaurant_pos.hospitality.append_item',
            self::MODE_ITEM => 'restaurant_pos.hospitality.convert_item',
            self::MODE_ORDER => 'restaurant_pos.hospitality.convert_order',
            default => null,
        };

        return $permission !== null
            && $actor->can('restaurant_pos.use')
            && $actor->can('orders.create')
            && (
                $actor->isAdmin()
                || $actor->checkPermissionTo($permission, 'web')
            );
    }

    public static function allowsRecovery(User $actor): bool
    {
        return self::allows($actor, self::MODE_APPEND)
            || self::allows($actor, self::MODE_ITEM)
            || self::allows($actor, self::MODE_ORDER);
    }

    public function authorize(
        User $actor,
        string $reason,
        string $mode
    ): string {
        $this->assertMode($mode);

        abort_unless(self::allows($actor, $mode), 403);

        $reason = trim($reason);

        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 300) {
            throw ValidationException::withMessages([
                'reason' => 'سبب الضيافة مطلوب من 3 إلى 300 حرف.',
            ]);
        }

        return $reason;
    }

    public function assertMode(string $mode): void
    {
        if (!in_array($mode, [
            self::MODE_APPEND,
            self::MODE_ITEM,
            self::MODE_ORDER,
        ], true)) {
            throw ValidationException::withMessages([
                'mode' => 'عملية الضيافة غير معتمدة.',
            ]);
        }
    }

    public function assertUnpaid(
        int $paidCents,
        bool $hasPaymentRecords,
        bool $hasAllocations,
        bool $hasRefunds
    ): void {
        if (
            $paidCents !== 0
            || $hasPaymentRecords
            || $hasAllocations
            || $hasRefunds
        ) {
            throw ValidationException::withMessages([
                'order' =>
                    'توجد حركات مالية مرتبطة بالحساب. '
                    . 'يلزم إجراء تسوية إدارية أولاً.',
            ]);
        }
    }

    public function calculate(
        int $grossCents,
        int $hospitalityCents
    ): array {
        if (
            $grossCents < 0
            || $hospitalityCents < 0
            || $hospitalityCents > $grossCents
        ) {
            throw new InvalidArgumentException(
                'Invalid hospitality monetary values.'
            );
        }

        return [
            'gross_cents' => $grossCents,
            'hospitality_cents' => $hospitalityCents,
            'net_cents' => $grossCents - $hospitalityCents,
        ];
    }

    public function appendComplimentary(
        int $existingGrossCents,
        int $existingHospitalityCents,
        int $newItemCents
    ): array {
        $this->calculate(
            $existingGrossCents,
            $existingHospitalityCents
        );

        if (
            $newItemCents <= 0
            || $newItemCents >
                PHP_INT_MAX - $existingGrossCents
        ) {
            throw new InvalidArgumentException(
                'Invalid complimentary item value.'
            );
        }

        return $this->calculate(
            $existingGrossCents + $newItemCents,
            $existingHospitalityCents + $newItemCents
        );
    }

    public function convertItem(
        int $grossCents,
        int $existingHospitalityCents,
        int $itemNetCents
    ): array {
        $current = $this->calculate(
            $grossCents,
            $existingHospitalityCents
        );

        if (
            $itemNetCents <= 0
            || $itemNetCents > $current['net_cents']
        ) {
            throw new InvalidArgumentException(
                'Invalid item conversion value.'
            );
        }

        return $this->calculate(
            $grossCents,
            $existingHospitalityCents + $itemNetCents
        );
    }

    public function convertOrder(
        int $grossCents
    ): array {
        return $this->calculate(
            $grossCents,
            $grossCents
        );
    }
}
