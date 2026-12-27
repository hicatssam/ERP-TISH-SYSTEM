@php
    $mealStatus = app(\App\Services\Restaurant\MealScheduleService::class)->publicStatus((int) $location->id);
    $mealEn = \App\Support\CustomerMenuLanguage::isEnglish();
    $mealLabels = $mealEn ? ['breakfast'=>'Breakfast','lunch'=>'Lunch'] : ['breakfast'=>'وجبات الفطور','lunch'=>'وجبات الغداء'];
    $mealClient = ['initial'=>$mealStatus,'url'=>route('customer-menu.meal-schedules',$location->code,false),'en'=>$mealEn];
    // Display only: the stored 24-hour values and server cutoff are unchanged.
    $mealTime12 = function (string $time) use ($mealEn): string {
        [$hour, $minute] = array_map('intval', explode(':', $time));
        $period = $hour >= 12 ? ($mealEn ? 'PM' : 'م') : ($mealEn ? 'AM' : 'ص');
        return (string) ($hour % 12 ?: 12).($minute ? ':'.sprintf('%02d', $minute) : '').' '.$period;
    };
    $mealRange = fn ($start, $end) => $mealEn
        ? $mealTime12($start).' – '.$mealTime12($end)
        : 'من '.$mealTime12($start).' إلى '.$mealTime12($end);
@endphp
<section class="tish-meals" id="tishMealSchedule" aria-label="{{ $mealEn ? 'Meal times' : 'مواعيد الوجبات' }}" @if(!collect($mealStatus['windows'])->contains(fn($row)=>$row['enabled'] && $row['count'])) hidden @endif>


{{-- Hidden from the start in Arabic: hiding it after loading made the cards jump. --}}
<h2 @if(! $mealEn) hidden @endif>{{ $mealEn ? 'On the menu today' : 'وجبات اليوم' }}</h2>
<div class="tish-meals-grid">
@foreach($mealLabels as $key=>$label)
@php
    $window = $mealStatus['windows'][$key];
    $mealOpen = $window['state'] === 'open';
    $mealEnded = $window['state'] === 'ended';
    $mealHoliday = !$window['service_day'];
    $mealNextDay = $mealEn
        ? $window['next_start_day_en']
        : $window['next_start_day_ar'];
    $mealLink = route('customer-menu.products',['location'=>$location->code,'meal'=>$key]).'#productGrid';
    $remainingSeconds = max(0, (int) ceil((($mealOpen ? $window['ends_ms'] : $window['starts_ms']) - $mealStatus['server_ms']) / 1000));
    $mealDigits = [sprintf('%02d', intdiv($remainingSeconds,3600)),sprintf('%02d', intdiv($remainingSeconds % 3600,60)),sprintf('%02d',$remainingSeconds % 60)];
@endphp
<a class="tish-meal-card" data-meal="{{ $key }}" data-state="{{ $window['state'] }}" data-meal-url="{{ $mealLink }}" href="{{ $mealLink }}" @if(!$window['enabled'] || !$window['count']) hidden @endif>
    @if(in_array($key, ['breakfast', 'lunch'], true))
        <span class="tish-meal-cherry" aria-hidden="true"></span>
        <span class="tish-meal-art" aria-hidden="true"></span>
    @endif
    <span class="tish-meal-heading"><strong>{{ $label }}</strong><span class="meal-state-mark" aria-hidden="true"></span></span>
    <small class="meal-hours" dir="{{ $mealEn ? 'ltr' : 'rtl' }}">{{ $mealRange($window['start'], $window['end']) }}</small>
    <small class="meal-message">{{ $mealOpen ? ($mealEn ? 'Available now · ends in' : 'متاح الآن · ينتهي بعد') : ($mealEnded ? ($mealHoliday
        ? ($mealEn ? 'Closed today' : 'عطلة اليوم')
        : ($mealEn ? 'Closed for today' : 'انتهى موعد اليوم')) : ($mealEn ? 'Starts in' : 'يبدأ بعد')) }}</small>
    <span class="meal-clock" role="timer" aria-live="off" dir="ltr" @if($mealEnded) hidden @endif>
        <span class="meal-digit" data-part="hours">{{ $mealDigits[0] }}</span><span class="meal-colon" aria-hidden="true">:</span><span class="meal-digit" data-part="minutes">{{ $mealDigits[1] }}</span><span class="meal-colon" aria-hidden="true">:</span><span class="meal-digit" data-part="seconds">{{ $mealDigits[2] }}</span>
    </span>
    <span class="meal-next" @unless($mealEnded) hidden @endunless><span>{{ $mealEn ? 'Next: '.$mealNextDay.' at' : 'الموعد القادم: '.$mealNextDay.' الساعة' }}</span><bdi class="meal-next-time" dir="{{ $mealEn ? 'ltr' : 'rtl' }}">{{ $mealTime12($window['start']) }}</bdi></span>
    <span class="meal-progress" aria-hidden="true" @unless($mealOpen) hidden @endunless><span></span></span>
    <span class="meal-cta">{{ $mealOpen ? ($mealEn ? 'Order now' : 'اطلب الآن') : ($mealEn ? 'Browse meals' : 'تصفّح الوجبات') }}</span>
</a>
@endforeach
</div>
@if(request()->query('meal') === 'breakfast' || request()->query('meal') === 'lunch')
<a href="{{ route('customer-menu.products',$location->code) }}" class="tish-meals-all">{{ $mealEn ? 'View all meals' : 'عرض كل الأصناف' }}</a>
@endif
</section>
<script>
window.TishMealSchedule = {{ \Illuminate\Support\Js::from($mealClient) }};
</script>
<script src="{{ asset('assets/js/customer-menu/meal-schedules.js') }}?v=20261203weekly1" defer></script>


{{-- TISH-MEAL-NAV-V493 --}}


