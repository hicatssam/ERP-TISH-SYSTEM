<?php

namespace Tests\Feature\Restaurant;

use App\Models\SystemSetting;
use App\Services\Restaurant\MealScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TishMealWindowTest extends TestCase
{
    use RefreshDatabase;

    public function test_meals_are_orderable_only_within_their_own_gaza_windows(): void
    {
        $service = app(MealScheduleService::class);
        SystemSetting::set($service->key(1), json_encode([
            'breakfast' => ['enabled'=>true, 'start'=>'08:00', 'end'=>'11:00', 'product_ids'=>[152]],
            'lunch' => ['enabled'=>true, 'start'=>'12:00', 'end'=>'16:00', 'product_ids'=>[200]],
        ]));
        try {
            foreach ([
                ['07:59:59','upcoming','upcoming',false,false],
                ['08:00:00','open','upcoming',true,false],
                ['11:00:00','ended','upcoming',false,false],
                ['12:00:00','ended','open',false,true],
                ['16:00:00','ended','ended',false,false],
            ] as [$time,$breakfast,$lunch,$allowBreakfast,$allowLunch]) {
                CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-29 '.$time, 'Asia/Gaza'));
                $status = $service->snapshot(1);
                $this->assertSame($breakfast, $status['windows']['breakfast']['state']);
                $this->assertSame($lunch, $status['windows']['lunch']['state']);
                $this->assertSame(152, array_key_first($status['assignments']));
                foreach ([152=>$allowBreakfast,200=>$allowLunch,999=>true] as $id=>$allowed) {
                    $accepted = true;
                    try { $service->assertOrderable(1, [$id]); }
                    catch (ValidationException $e) { $accepted = false; }
                    $this->assertSame($allowed, $accepted, "$time / $id");
                }
            }
            $this->assertSame('2026-11-30 08:00', CarbonImmutable::createFromTimestampMs($status['windows']['breakfast']['next_start_ms'], 'Asia/Gaza')->format('Y-m-d H:i'));
        } finally {
            CarbonImmutable::setTestNow();
        }
    }
}
