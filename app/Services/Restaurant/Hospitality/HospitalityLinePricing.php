<?php

declare(strict_types=1);

namespace App\Services\Restaurant\Hospitality;

use InvalidArgumentException;

final class HospitalityLinePricing
{
    public function calculate(
        int $grossCents,
        bool $complimentary
    ): array {
        if ($grossCents < 0) {
            throw new InvalidArgumentException(
                'Negative line value is not allowed.'
            );
        }

        $discount = $complimentary
            ? $grossCents
            : 0;

        return [
            'gross_cents' => $grossCents,
            'discount_cents' => $discount,
            'net_cents' => $grossCents - $discount,
        ];
    }

    public function summarize(array $lines): array
    {
        $gross = 0;
        $discount = 0;
        $net = 0;

        foreach ($lines as $line) {
            $result = $this->calculate(
                $line['gross_cents'],
                $line['complimentary']
            );

            $gross += $result['gross_cents'];
            $discount += $result['discount_cents'];
            $net += $result['net_cents'];
        }

        return [
            'gross_cents' => $gross,
            'hospitality_cents' => $discount,
            'net_cents' => $net,
        ];
    }
}
