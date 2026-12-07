<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Support\ArabicDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TishDisplayTimezoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_gaza_display_crosses_midnight_without_changing_storage_timezone(): void
    {
        SystemSetting::set('timezone', 'UTC');
        SystemSetting::set('display_timezone', 'Asia/Gaza');
        $original = CarbonImmutable::parse('2026-11-28 22:41:29', 'UTC');
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-28 22:55:02', 'UTC'));
        try {
            $this->assertSame('UTC', ArabicDate::timezone());
            $this->assertSame('Asia/Gaza', ArabicDate::displayTimezone());
            $this->assertSame('اليوم، الأحد · 12:41 صباحًا', ArabicDate::compactDateTime($original));
            $this->assertSame('اليوم، الأحد · 12:41 صباحًا', ArabicDate::compactDateTime('2026-11-28 22:41:29'));
            $this->assertSame('2026-11-28 22:41:29 +00:00', $original->format('Y-m-d H:i:s P'));
            $this->assertSame('اليوم، الأحد · 8:00 صباحًا', ArabicDate::dateWithOptionalTime('2026-11-29', '08:00'));
        } finally {
            CarbonImmutable::setTestNow();
        }
    }
}
