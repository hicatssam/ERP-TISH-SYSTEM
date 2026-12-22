<?php

declare(strict_types=1);

namespace Tests\Unit\Restaurant;

use App\Services\Restaurant\Hospitality\HospitalityLinePricing;
use PHPUnit\Framework\TestCase;
use InvalidArgumentException;

final class HospitalityLinePricingTest extends TestCase
{
    public function test_regular_item(): void
    {
        $this->assertSame([
            'gross_cents' => 4500,
            'discount_cents' => 0,
            'net_cents' => 4500,
        ], (new HospitalityLinePricing())->calculate(
            4500, false
        ));
    }

    public function test_complimentary_item(): void
    {
        $this->assertSame([
            'gross_cents' => 4500,
            'discount_cents' => 4500,
            'net_cents' => 0,
        ], (new HospitalityLinePricing())->calculate(
            4500, true
        ));
    }

    public function test_append_hospitality_to_existing_bill(): void
    {
        $result = (new HospitalityLinePricing())->summarize([
            [
                'gross_cents' => 17000,
                'complimentary' => false,
            ],
            [
                'gross_cents' => 4500,
                'complimentary' => true,
            ],
        ]);

        $this->assertSame([
            'gross_cents' => 21500,
            'hospitality_cents' => 4500,
            'net_cents' => 17000,
        ], $result);
    }

    public function test_convert_existing_item(): void
    {
        $result = (new HospitalityLinePricing())->summarize([
            [
                'gross_cents' => 12500,
                'complimentary' => false,
            ],
            [
                'gross_cents' => 4500,
                'complimentary' => true,
            ],
        ]);

        $this->assertSame([
            'gross_cents' => 17000,
            'hospitality_cents' => 4500,
            'net_cents' => 12500,
        ], $result);
    }

    public function test_multiple_complimentary_items(): void
    {
        $result = (new HospitalityLinePricing())->summarize([
            [
                'gross_cents' => 17000,
                'complimentary' => false,
            ],
            [
                'gross_cents' => 4500,
                'complimentary' => true,
            ],
            [
                'gross_cents' => 2500,
                'complimentary' => true,
            ],
        ]);

        $this->assertSame([
            'gross_cents' => 24000,
            'hospitality_cents' => 7000,
            'net_cents' => 17000,
        ], $result);
    }

    public function test_negative_amount_is_rejected(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new HospitalityLinePricing())->calculate(
            -100, true
        );
    }
}
