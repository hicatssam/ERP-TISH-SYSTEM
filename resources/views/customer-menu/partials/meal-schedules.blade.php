@php
    $mealStatus = app(\App\Services\Restaurant\MealScheduleService::class)->publicStatus((int) $location->id);
    $mealEn = \App\Support\CustomerMenuLanguage::isEnglish();
    $mealLabels = $mealEn ? ['breakfast'=>'Breakfast','lunch'=>'Lunch'] : ['breakfast'=>'وجبات الفطور','lunch'=>'وجبات الغداء'];
    $mealClient = ['initial'=>$mealStatus,'url'=>route('customer-menu.meal-schedules',$location->code,false),'en'=>$mealEn];
@endphp
<section class="tish-meals" id="tishMealSchedule" aria-label="{{ $mealEn ? 'Meal times' : 'مواعيد الوجبات' }}" @if(!collect($mealStatus['windows'])->contains(fn($row)=>$row['enabled'] && $row['count'])) hidden @endif>
<style>
.tish-meals[hidden],.tish-meal-card[hidden],.tish-meal-card [hidden]{display:none!important}
.tish-meals{margin:20px 0 24px;color:#28221d;min-width:0}
.tish-meals h2{font-size:clamp(19px,3vw,28px);margin:0 0 14px;font-weight:900}
.tish-meals-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:clamp(10px,2vw,22px)}
.tish-meal-card{position:relative;isolation:isolate;display:flex;flex-direction:column;align-items:stretch;min-width:0;min-height:232px;padding:clamp(17px,2.5vw,28px);gap:8px;text-decoration:none!important;color:#28221d!important;background:none!important;border:0!important;box-shadow:none!important;transition:transform .22s ease}
.tish-meal-card::before{content:'';position:absolute;inset:0;z-index:-1;pointer-events:none;background:url('/assets/tish-paper/paper/category-ivory.webp') center/100% 100% no-repeat;filter:drop-shadow(0 5px 3px #573b2333)}
.tish-meal-heading{display:flex;align-items:center;justify-content:space-between;gap:8px;min-width:0}
.tish-meal-heading strong{font-size:clamp(15px,2.5vw,25px);font-weight:900;line-height:1.4;overflow-wrap:anywhere}
.meal-state-mark{flex:none;width:10px;height:10px;border-radius:50%;background:#a87528;box-shadow:0 0 0 4px #a8752820}
.tish-meal-card[data-state="open"] .meal-state-mark{background:#25834b;box-shadow:0 0 0 4px #25834b20}
.tish-meal-card[data-state="ended"] .meal-state-mark{background:#77716a;box-shadow:none}
.tish-meal-card .meal-hours{display:inline-block;align-self:flex-start;font-size:clamp(12px,1.7vw,16px);font-weight:800;color:#67594c;direction:ltr;unicode-bidi:isolate;font-variant-numeric:tabular-nums;white-space:nowrap}
.tish-meal-card .meal-message{font-size:clamp(11px,1.6vw,15px);color:#67594c;font-weight:700;line-height:1.45}
.meal-clock{display:flex;align-items:center;gap:3px;min-height:51px;color:#a91f17;font-weight:900;direction:ltr;unicode-bidi:isolate;font-variant-numeric:tabular-nums;line-height:1.15}
.meal-clock .meal-digit{display:inline-grid;place-items:center;min-width:1.6em;padding:5px 4px;background:#ac21170a;border:1px solid #a91f1725;border-radius:5px;font-size:clamp(22px,3.7vw,39px);letter-spacing:.015em}
.meal-clock .meal-colon{font-size:clamp(19px,3vw,32px);line-height:1;opacity:.8}
.meal-next{display:flex;flex-wrap:wrap;gap:5px;align-items:baseline;min-height:51px;color:#6c655c;font-size:clamp(14px,2vw,21px);font-weight:800}
.meal-next bdi{font-size:clamp(22px,3.3vw,36px);font-variant-numeric:tabular-nums}
.meal-progress{height:5px;width:100%;border-radius:4px;background:#a91f1719;overflow:hidden}
.meal-progress span{display:block;width:100%;height:100%;background:#a91f17;border-radius:4px;transition:width .8s linear}
.meal-cta{display:block;margin-top:auto;width:100%;text-align:center;padding:11px 8px;color:#fff4e7;background:url('/assets/tish-paper/paper/price-ticket.webp') center/100% 100% no-repeat;font-weight:900;font-size:clamp(11px,1.7vw,16px);line-height:1.4}
.tish-meal-card[data-state="upcoming"] .meal-cta,.tish-meal-card[data-state="ended"] .meal-cta{background:url('/assets/tish-paper/paper/nav-charcoal.webp') center/100% 100% no-repeat}
.tish-meal-card[data-state="open"]{cursor:pointer}
.tish-meal-card[data-state="open"]:hover{transform:translateY(-3px)}
.tish-meal-card[aria-disabled="true"]{cursor:default;transform:none!important}
.tish-meal-card[data-state="ended"]{color:#655f57!important}
.tish-meal-card[data-state="ended"]::before{filter:grayscale(1) brightness(.93) drop-shadow(0 3px 2px #573b2325)}
.tish-meal-card[data-state="ended"] .meal-cta{filter:grayscale(1);opacity:.68}
.tish-meal-card[data-state="ended"] .meal-hours,.tish-meal-card[data-state="ended"] .meal-message{color:#686158}
.tish-meal-card:focus-visible{outline:2px solid #a91f17;outline-offset:3px}
.tish-meals-all{display:inline-block;margin-top:12px;color:#a91f17!important;font-weight:800}
@media(max-width:600px){
 .tish-meals-grid{gap:8px}
 .tish-meal-card{min-height:190px;padding:14px 12px 17px;gap:6px}
 .meal-clock{min-height:40px;gap:2px}
 .meal-clock .meal-digit{font-size:clamp(17px,5.1vw,24px);min-width:1.5em;padding:3px 2px}
 .meal-clock .meal-colon{font-size:18px}
 .meal-next{min-height:40px}
 .meal-cta{padding:9px 5px}
}
@media(max-width:340px){.tish-meals-grid{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){.tish-meal-card,.meal-progress span{transition:none!important}}
/* TISH meal typography polish v1 — begin */
#tishMealSchedule{
    font-family:"TISH Noto",Arial,sans-serif!important;
}
#tishMealSchedule h2{
    font-family:inherit!important;font-size:clamp(19px,2.2vw,26px)!important;
    font-weight:800!important;line-height:1.45!important;margin-block-end:12px!important;
}
#tishMealSchedule .tish-meal-card{
    padding:clamp(18px,2.6vw,32px) clamp(16px,3vw,34px) clamp(20px,2.6vw,30px)!important;
    min-height:230px;gap:7px!important;text-align:center!important;
    font-family:inherit!important;justify-content:flex-start;
}
#tishMealSchedule .tish-meal-heading{
    position:relative;justify-content:center!important;padding-inline:16px;
}
#tishMealSchedule .tish-meal-heading strong{
    font-family:inherit!important;font-size:clamp(17px,2.1vw,23px)!important;
    font-weight:800!important;line-height:1.5!important;margin:0!important;
}
#tishMealSchedule .meal-state-mark{
    position:absolute;inset-inline-end:0;top:50%;transform:translateY(-50%);
    width:8px;height:8px;
}
#tishMealSchedule .meal-hours,
#tishMealSchedule .meal-message{
    align-self:center!important;font-family:inherit!important;
    text-align:center!important;line-height:1.55!important;white-space:normal!important;
    direction:inherit!important;
}
#tishMealSchedule .meal-hours{
    font-size:clamp(12px,1.45vw,15px)!important;font-weight:600!important;
}
#tishMealSchedule .meal-message{
    font-size:clamp(11px,1.25vw,13px)!important;font-weight:500!important;
}
#tishMealSchedule .meal-clock{
    justify-content:center!important;gap:3px!important;min-height:48px;
    margin:0!important;line-height:1!important;
}
#tishMealSchedule .meal-clock .meal-digit,
#tishMealSchedule .meal-clock .meal-colon{
    font-family:"TISH Oswald","TISH Noto",sans-serif!important;font-weight:700!important;
    font-size:clamp(27px,3.3vw,38px)!important;font-variant-numeric:tabular-nums;
    background:none!important;border:0!important;padding:0!important;line-height:1.15!important;
}
#tishMealSchedule .meal-clock .meal-digit{min-width:1.12em!important}
#tishMealSchedule .meal-clock .meal-colon{font-size:clamp(21px,2.7vw,30px)!important}
#tishMealSchedule .meal-next{justify-content:center!important;align-self:center;min-height:44px}
#tishMealSchedule .meal-next bdi{font-family:"TISH Oswald","TISH Noto",sans-serif!important;font-weight:600!important}
#tishMealSchedule .meal-cta{
    font-family:inherit!important;font-size:clamp(12px,1.45vw,15px)!important;
    font-weight:700!important;line-height:1.5!important;padding:9px 12px!important;
    align-self:center!important;width:100%!important;box-sizing:border-box;margin-top:auto!important;
}
html[lang="en"] #tishMealSchedule{font-family:"TISH Oswald","TISH Noto",sans-serif!important}
@media(max-width:600px){
    #tishMealSchedule .tish-meal-card{min-height:188px;padding:15px 13px 18px!important;gap:5px!important}
    #tishMealSchedule .tish-meal-heading{padding-inline:12px}
    #tishMealSchedule .meal-clock{min-height:36px}
    #tishMealSchedule .meal-clock .meal-digit{font-size:clamp(22px,6vw,29px)!important}
    #tishMealSchedule .meal-clock .meal-colon{font-size:20px!important}
    #tishMealSchedule .meal-cta{padding:7px 6px!important}
    #tishMealSchedule .tish-meals-grid:not(:has(> .tish-meal-card:not([hidden]) ~ .tish-meal-card:not([hidden]))) > .tish-meal-card:not([hidden]){
        grid-column:1/-1;width:100%;max-width:360px;justify-self:center;box-sizing:border-box;
    }
}
/* TISH meal typography polish v1 — end */
</style>
<h2>{{ $mealEn ? 'On the menu today' : 'وجبات اليوم' }}</h2>
<div class="tish-meals-grid">
@foreach($mealLabels as $key=>$label)
@php
    $window = $mealStatus['windows'][$key];
    $mealOpen = $window['state'] === 'open';
    $mealEnded = $window['state'] === 'ended';
    $mealLink = route('customer-menu.products',['location'=>$location->code,'meal'=>$key]);
    $remainingSeconds = max(0, (int) ceil((($mealOpen ? $window['ends_ms'] : $window['starts_ms']) - $mealStatus['server_ms']) / 1000));
    $mealDigits = [sprintf('%02d', intdiv($remainingSeconds,3600)),sprintf('%02d', intdiv($remainingSeconds % 3600,60)),sprintf('%02d',$remainingSeconds % 60)];
@endphp
<a class="tish-meal-card" data-meal="{{ $key }}" data-state="{{ $window['state'] }}" data-meal-url="{{ $mealLink }}" href="{{ $mealLink }}" @if(!$window['enabled'] || !$window['count']) hidden @endif>
    <span class="tish-meal-heading"><strong>{{ $label }}</strong><span class="meal-state-mark" aria-hidden="true"></span></span>
    <small class="meal-hours" dir="ltr">{{ $window['start'] }} – {{ $window['end'] }}</small>
    <small class="meal-message">{{ $mealOpen ? ($mealEn ? 'Available now • ends in' : 'متاح الآن • ينتهي خلال') : ($mealEnded ? ($mealEn ? 'Closed for today' : 'انتهى موعد اليوم') : ($mealEn ? 'Starts in' : 'يبدأ بعد')) }}</small>
    <span class="meal-clock" role="timer" aria-live="off" dir="ltr" @if($mealEnded) hidden @endif>
        <span class="meal-digit" data-part="hours">{{ $mealDigits[0] }}</span><span class="meal-colon" aria-hidden="true">:</span><span class="meal-digit" data-part="minutes">{{ $mealDigits[1] }}</span><span class="meal-colon" aria-hidden="true">:</span><span class="meal-digit" data-part="seconds">{{ $mealDigits[2] }}</span>
    </span>
    <span class="meal-next" @unless($mealEnded) hidden @endunless><span>{{ $mealEn ? 'Tomorrow' : 'غدًا' }}</span><bdi class="meal-next-time" dir="ltr">{{ $window['start'] }}</bdi></span>
    <span class="meal-progress" aria-hidden="true" @unless($mealOpen) hidden @endunless><span></span></span>
    <span class="meal-cta">{{ $mealOpen ? ($mealEn ? 'View meals' : 'عرض الوجبات') : ($mealEn ? 'Browse meals' : 'تصفّح الوجبات') }}</span>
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
<script src="{{ asset('assets/js/customer-menu/meal-schedules.js') }}?v=20261129a" defer></script>
