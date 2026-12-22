<?php

declare(strict_types=1);

namespace Tests\Unit\Restaurant;

use App\Services\Restaurant\Hospitality\HospitalityPolicy;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class HospitalityPolicyTest extends TestCase
{
    public function test_append_preserves_original_due(): void
    {
        $policy = new HospitalityPolicy();

        self::assertSame([
            'gross_cents' => 21500,
            'hospitality_cents' => 4500,
            'net_cents' => 17000,
        ], $policy->appendComplimentary(
            17000, 0, 4500
        ));
    }

    public function test_convert_existing_item(): void
    {
        $policy = new HospitalityPolicy();

        self::assertSame([
            'gross_cents' => 17000,
            'hospitality_cents' => 4500,
            'net_cents' => 12500,
        ], $policy->convertItem(
            17000, 0, 4500
        ));
    }

    public function test_convert_entire_order(): void
    {
        $policy = new HospitalityPolicy();

        self::assertSame([
            'gross_cents' => 21500,
            'hospitality_cents' => 21500,
            'net_cents' => 0,
        ], $policy->convertOrder(21500));
    }

    public function test_multiple_hospitality_items(): void
    {
        $policy = new HospitalityPolicy();

        self::assertSame([
            'gross_cents' => 24500,
            'hospitality_cents' => 7500,
            'net_cents' => 17000,
        ], $policy->appendComplimentary(
            21500, 4500, 3000
        ));
    }

    public function test_rejects_excess_hospitality(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new HospitalityPolicy())->calculate(
            17000, 18000
        );
    }

    public function test_rejects_negative_amount(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new HospitalityPolicy())->calculate(
            17000, -4500
        );
    }

    public function test_rejects_invalid_item_conversion(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new HospitalityPolicy())->convertItem(
            17000, 4500, 13000
        );
    }

    public function test_rejects_zero_value_append(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new HospitalityPolicy())->appendComplimentary(
            17000, 0, 0
        );
    }

    public function test_rejects_integer_overflow(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new HospitalityPolicy())->appendComplimentary(
            PHP_INT_MAX, 0, 1
        );
    }

    public function test_unpaid_order_is_allowed(): void
    {
        (new HospitalityPolicy())->assertUnpaid(
            0, false, false, false
        );

        self::assertTrue(true);
    }
}
