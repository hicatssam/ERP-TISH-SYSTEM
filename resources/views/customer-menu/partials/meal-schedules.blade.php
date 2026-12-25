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
<style>
.tish-meals[hidden],.tish-meal-card[hidden],.tish-meal-card [hidden]{display:none!important}
.tish-meals{margin:20px 0 24px;color:#28221d;min-width:0}
.tish-meals h2{font-size:clamp(19px,3vw,28px);margin:0 0 14px;font-weight:900}
.tish-meals-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:clamp(10px,2vw,22px)}
.tish-meal-card{position:relative;isolation:isolate;display:flex;flex-direction:column;align-items:stretch;min-width:0;min-height:232px;padding:clamp(17px,2.5vw,28px);gap:8px;text-decoration:none!important;color:#28221d!important;background:none!important;border:0!important;box-shadow:none!important;transition:transform .22s ease}
.tish-meal-card::before{content:'';position:absolute;inset:0;z-index:-1;pointer-events:none;background:url('/assets/tish-paper/light-1/category-ivory.webp') center/100% 100% no-repeat;filter:drop-shadow(0 5px 3px #573b2333)}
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
.meal-cta{display:block;margin-top:auto;width:100%;text-align:center;padding:11px 8px;color:#fff4e7;background:url('/assets/tish-paper/light-1/price-ticket.webp') center/100% 100% no-repeat;font-weight:900;font-size:clamp(11px,1.7vw,16px);line-height:1.4}
.tish-meal-card[data-state="upcoming"] .meal-cta,.tish-meal-card[data-state="ended"] .meal-cta{background:url('/assets/tish-paper/light-1/nav-charcoal.webp') center/100% 100% no-repeat}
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

/* Compact 12-hour display; preserve the existing TISH paper textures. */
.tish-meals{margin:18px 0 24px}
.tish-meals h2{margin-bottom:10px}
.tish-meals-grid{gap:clamp(8px,1.6vw,18px);max-width:1120px;margin-inline:auto}
.tish-meal-card{min-height:220px;padding:clamp(16px,2vw,23px) clamp(17px,2.4vw,27px) clamp(19px,2.5vw,28px);gap:7px}
.tish-meal-heading strong{font-size:clamp(16px,2.2vw,23px)}
.tish-meal-card .meal-hours{direction:inherit;white-space:normal;font-size:clamp(13px,1.7vw,17px);color:#493d30;font-weight:800;line-height:1.5}
.tish-meal-card .meal-message{font-size:clamp(12px,1.5vw,15px);color:#544637}
.tish-meal-card[data-state="open"] .meal-message{color:#32563b}
.meal-clock{justify-content:center;gap:2px;min-height:43px;margin:1px 0;color:#a91f17}
.meal-clock .meal-digit{font-size:clamp(23px,3.1vw,34px);padding:2px 0;background:transparent;border:0;min-width:1.24em;letter-spacing:0}
.meal-clock .meal-colon{font-size:clamp(18px,2.6vw,27px)}
.meal-next{min-height:43px;justify-content:center;align-items:center;gap:5px;font-size:clamp(12px,1.7vw,17px);color:#4e453b}
.meal-next bdi{font-size:clamp(18px,2.4vw,24px);white-space:nowrap}
.meal-progress{height:3px;background:#a91f1720}
.meal-cta{font-size:clamp(13px,1.6vw,16px);padding:10px 6px;min-height:39px}
.tish-meal-card[data-state="ended"]{color:#4e453b!important}
.tish-meal-card[data-state="ended"]::before{filter:grayscale(.65) brightness(.98) drop-shadow(0 3px 2px #573b2325)}
.tish-meal-card[data-state="ended"] .meal-hours,.tish-meal-card[data-state="ended"] .meal-message{color:#51483d}
.tish-meal-card[data-state="ended"] .meal-cta{opacity:.9}
@media(max-width:600px){
 .tish-meal-card{min-height:186px;padding:13px 12px 17px;gap:5px}
 .tish-meal-heading strong{font-size:clamp(14px,3.8vw,18px)}
 .tish-meal-card .meal-hours{font-size:12px}
 .tish-meal-card .meal-message{font-size:11px}
 .meal-clock{min-height:33px}
 .meal-clock .meal-digit{font-size:clamp(20px,5.2vw,25px)}
 .meal-clock .meal-colon{font-size:19px}
 .meal-next{min-height:33px;font-size:11px}
 .meal-next bdi{font-size:19px}
 .meal-cta{min-height:34px;padding:8px 5px;font-size:12px}
}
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

/* TISH-MEAL-PAPER-V5 */

#tishMealSchedule {
    --meal-brand-red:#9a170f;
    --meal-brand-paper:#f5e4cd;
    --meal-brand-black:#252322;
}

/* Active meal red paper */

#tishMealSchedule .tish-meal-card[data-state="open"] {
    color:#fff0d8 !important;
}

#tishMealSchedule .tish-meal-card[data-state="open"]::before {
    background-color:#9a170f !important;
    background-blend-mode:multiply !important;
    filter:drop-shadow(0 4px 3px #49050030) !important;
}

#tishMealSchedule .tish-meal-card[data-state="open"]
:is(.tish-meal-heading strong,.meal-hours,.meal-message) {
    color:#fff0d8 !important;
}

#tishMealSchedule .tish-meal-card[data-state="open"]
:is(.meal-clock,.meal-digit,.meal-colon) {
    color:#fff0d8 !important;
    text-shadow:0 1px 2px #49050040;
}

#tishMealSchedule .tish-meal-card[data-state="open"]
.meal-progress {
    background:#ffffff30 !important;
}

#tishMealSchedule .tish-meal-card[data-state="open"]
.meal-progress > span {
    background:#f5e4cd !important;
}

/* Ivory order button */

#tishMealSchedule .tish-meal-card[data-state="open"]
.meal-cta {
    color:#9a170f !important;
    background:transparent
        url('/assets/tish-paper/light-1/category-ivory.webp')
        center/100% 100% no-repeat !important;
    font-weight:900 !important;
}

#tishMealSchedule .tish-meal-card[data-state="open"]
.meal-state-mark {
    background:#48db79 !important;
    box-shadow:0 0 0 3px #48db7930 !important;
}

/* Closed meal paper */

#tishMealSchedule .tish-meal-card[data-state="ended"]::before,
#tishMealSchedule .tish-meal-card[data-state="disabled"]::before {
    filter:grayscale(.9) brightness(.92)
        drop-shadow(0 4px 3px #37251c25) !important;
}

#tishMealSchedule .tish-meal-card[data-state="ended"]
:is(.tish-meal-heading strong,.meal-hours,.meal-message,.meal-next) {
    color:#49423a !important;
}

#tishMealSchedule .tish-meal-card[data-state="ended"]
.meal-cta {
    color:#f5e4cd !important;
    background:transparent
        url('/assets/tish-paper/light-1/nav-charcoal.webp')
        center/100% 100% no-repeat !important;
}

/* TISH-MEAL-PAPER-V5 END */


/* TISH-MEAL-TORN-PAPER-V51 */

#tishMealSchedule
.tish-meal-card[data-state="open"]::before {

    background:#9a170f
        url('/assets/tish-paper/light-1/category-ivory.webp')
        center/100% 100% no-repeat !important;

    background-blend-mode:multiply !important;

    -webkit-mask:
        url('/assets/tish-paper/light-1/category-ivory.webp')
        center/100% 100% no-repeat !important;

    mask:
        url('/assets/tish-paper/light-1/category-ivory.webp')
        center/100% 100% no-repeat !important;

    filter:none !important;
}

#tishMealSchedule
.tish-meal-card[data-state="open"] {
    background:transparent !important;
    filter:drop-shadow(0 4px 3px #43201430);
}

/* TISH-MEAL-TORN-PAPER-V51 END */

</style>

<style>
/* TISH-MEAL-PAPER-V287 */
/* TISH-MEAL-PAPER-V2871 */
#tishMealSchedule .tish-meal-card > .tish-meal-art {
    display:none;
    pointer-events:none;
}
#tishMealSchedule .tish-meal-card > .tish-meal-cherry {
    display:none;
    pointer-events:none;
}
/* Stable layout for available and unavailable meals. */
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) {
    position:relative;
    isolation:isolate;
    display:grid!important;
    grid-template-columns:minmax(0,1fr) minmax(0,.76fr);
    grid-template-rows:auto auto auto minmax(0,1fr) auto auto;
    align-items:center!important;
    align-content:stretch;
    column-gap:clamp(8px,1.5vw,20px)!important;
    row-gap:7px!important;
    min-height:250px;
    text-align:center!important;
}
/* Original torn-paper background: no rectangular overlay. */
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):not([hidden]) > .tish-meal-art {
    display:block;
    grid-column:2;
    grid-row:1/6;
    position:relative;
    z-index:1;
    align-self:center;
    justify-self:center;
    width:100%;
    max-width:192px;
    aspect-ratio:1;
    background-position:center;
    background-size:contain;
    background-repeat:no-repeat;
    filter:drop-shadow(0 4px 3px rgba(51,20,12,.35));
}
#tishMealSchedule .tish-meal-card[data-meal="breakfast"] > .tish-meal-art {
    background-image:url('/assets/tish-paper/light-1/breakfast-v287.webp');
}
#tishMealSchedule .tish-meal-card[data-meal="lunch"] > .tish-meal-art {
    background-image:url('/assets/tish-paper/light-1/lunch-v287.webp');
}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > :is(.tish-meal-heading,.meal-hours,.meal-message,.meal-clock,.meal-next,.meal-progress,.meal-cta) {
    position:relative;
    z-index:1;
    min-width:0;
    grid-column:1;
    justify-self:stretch;
}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .tish-meal-heading {grid-row:1; padding-inline:10px;}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-hours {grid-row:2;}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-message {grid-row:3;}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > :is(.meal-clock,.meal-next) {grid-row:4;}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-progress {grid-row:5;width:100%;}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-cta {grid-row:6;grid-column:1/-1;width:100%!important;margin-top:4px!important;}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-clock .meal-digit {font-size:clamp(22px,2.6vw,38px)!important;}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-clock .meal-colon {font-size:clamp(16px,1.8vw,27px)!important;}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-clock {gap:2px!important;}
/* Mobile: keep both cards, place the sticker above the timer so digits
   remain readable even in a narrow half-width tile. */
@media(max-width:760px) {
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) {
        grid-template-columns:minmax(0,1fr);
        grid-template-rows:auto auto auto auto minmax(0,1fr) auto auto;
        min-height:250px;
        row-gap:4px!important;
    }
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):not([hidden]) > .tish-meal-art {
        grid-row:1;grid-column:1;
        max-width:clamp(60px,18vw,106px);
        width:100%;
    }
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .tish-meal-heading {grid-row:2;}
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-hours {grid-row:3;}
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-message {grid-row:4;}
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > :is(.meal-clock,.meal-next) {grid-row:5;}
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-progress {grid-row:6;}
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-cta {grid-row:7;}
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-clock .meal-digit {font-size:clamp(18px,5vw,29px)!important;}
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-clock .meal-colon {font-size:clamp(14px,3.5vw,20px)!important;}
}
#tishMealSchedule .tish-meal-card[hidden],
#tishMealSchedule .tish-meal-card > [hidden] {display:none!important;}
/* Keep the original paper background and desaturate only the illustration. */
#tishMealSchedule .tish-meal-card:not([data-state="open"]) > .tish-meal-art {
    filter:grayscale(1) saturate(0) opacity(.85) drop-shadow(0 3px 2px rgba(51,20,12,.24));
}
#tishMealSchedule .tish-meal-card > .tish-meal-cherry {
    display:none!important;
}
#tishMealSchedule .tish-meal-card:has(> .tish-meal-art) > .meal-next {
    flex-wrap:wrap;
    justify-content:center!important;
    white-space:normal;
    gap:3px 5px!important;
    line-height:1.5;
    min-width:0;
}
#tishMealSchedule .tish-meal-card:has(> .tish-meal-art) > .meal-next bdi {
    font-size:clamp(16px,2.2vw,23px)!important;
}
#tishMealSchedule .tish-meal-card:has(> .tish-meal-art) > .tish-meal-heading {
    position:static!important;
}
#tishMealSchedule .tish-meal-card:has(> .tish-meal-art) .meal-state-mark {
    position:absolute!important;
    inset-inline-end:clamp(18px,3vw,32px)!important;
    top:21px!important;
    transform:none!important;
    z-index:2;
}
@media(max-width:760px) {
    #tishMealSchedule .tish-meal-card:has(> .tish-meal-art) > .meal-next bdi {
        font-size:clamp(15px,4.2vw,20px)!important;
    }
    #tishMealSchedule .tish-meal-card:has(> .tish-meal-art) .meal-state-mark {
        inset-inline-end:17px!important;
        top:18px!important;
    }
}

/* TISH-MEAL-SPACING-V2873 */
#tishMealSchedule .tish-meals-grid {
    align-items:stretch!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) {
    box-sizing:border-box;
    min-width:0;
    min-height:278px!important;
    padding:24px clamp(22px,2.7vw,36px) 26px!important;
    grid-template-columns:minmax(0,1.12fr) minmax(0,.88fr);
    grid-template-rows:minmax(32px,auto) minmax(25px,auto) minmax(24px,auto) minmax(58px,1fr) 4px minmax(40px,auto);
    column-gap:clamp(10px,1.5vw,22px)!important;
    row-gap:6px!important;
    align-self:stretch!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > :is(.tish-meal-heading,.meal-hours,.meal-message,.meal-clock,.meal-next,.meal-progress,.meal-cta) {
    margin:0!important;
    min-width:0;
    max-width:100%;
    box-sizing:border-box;
    align-self:center!important;
    justify-self:stretch!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .tish-meal-heading {
    padding:0!important;
    text-align:center!important;
    justify-content:center!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .tish-meal-heading strong {
    font-size:clamp(18px,2vw,24px)!important;
    line-height:1.35!important;
    margin:0!important;
    overflow-wrap:break-word;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-hours {
    font-size:clamp(13px,1.4vw,16px)!important;
    font-weight:600!important;
    line-height:1.5!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-message {
    font-size:clamp(12px,1.2vw,14px)!important;
    line-height:1.45!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-clock:not([hidden]) {
    display:flex!important;
    align-items:center!important;
    justify-content:center!important;
    gap:2px!important;
    min-height:48px!important;
    white-space:nowrap;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-clock .meal-digit {
    font-size:clamp(24px,2.7vw,38px)!important;
    line-height:1.15!important;
    min-width:1.05em!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-clock .meal-colon {
    font-size:clamp(17px,1.8vw,27px)!important;
    line-height:1.15!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-next:not([hidden]) {
    display:flex!important;
    flex-direction:column!important;
    align-items:center!important;
    justify-content:center!important;
    gap:1px!important;
    min-height:48px!important;
    line-height:1.4!important;
    font-size:clamp(12px,1.3vw,15px)!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-next bdi {
    font-size:clamp(19px,2.1vw,26px)!important;
    line-height:1.3!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-art,
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .tish-meal-art {
    max-width:178px;
    width:100%;
    margin:0!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-progress:not([hidden]) {
    height:3px!important;
    min-height:3px!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-cta {
    width:100%!important;
    min-height:40px!important;
    padding:8px 12px!important;
    margin:0!important;
    display:flex!important;
    align-items:center!important;
    justify-content:center!important;
    line-height:1.4!important;
    font-size:clamp(13px,1.4vw,16px)!important;
    align-self:end!important;
}
/* Phones: a low card — drawing beside the name, then times. The whole card
   is the link, so the separate order strip is not repeated here. */
@media(max-width:760px) {
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) {
        grid-template-columns:40px minmax(0,1fr);
        grid-template-rows:auto auto auto auto 3px;
        min-height:0!important;
        padding:16px 14px 18px!important;
        column-gap:7px!important;
        row-gap:2px!important;
    }
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .tish-meal-art {grid-column:1!important;grid-row:1!important;max-width:40px;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .tish-meal-heading {grid-column:2!important;grid-row:1!important;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .tish-meal-heading strong {font-size:clamp(14px,3.8vw,17px)!important;top:0!important;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-hours {grid-column:1/-1!important;grid-row:2!important;font-size:clamp(12px,3.2vw,13px)!important;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-message {grid-column:1/-1!important;grid-row:3!important;font-size:12px!important;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > :is(.meal-clock,.meal-next) {grid-column:1/-1!important;grid-row:4!important;min-height:26px!important;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-progress {grid-column:1/-1!important;grid-row:5!important;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-clock .meal-digit {font-size:20px!important;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-clock .meal-colon {font-size:15px!important;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-next bdi {font-size:15px!important;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-next {flex-direction:row!important;gap:4px!important;font-size:12px!important;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-cta {display:none!important;}
}
#tishMealSchedule .tish-meal-card[hidden],
#tishMealSchedule .tish-meal-card > [hidden] {display:none!important;}
</style>

<h2>{{ $mealEn ? 'On the menu today' : 'وجبات اليوم' }}</h2>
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





<style>
/* TISH-MEAL-TITLE-POSITION-V29127284 */

html body #tishMealSchedule
.tish-meals-grid
.tish-meal-card[data-meal]
> .tish-meal-heading strong {
    position:relative!important;
    top:12px!important;
}

@media(max-width:760px) {
    html body #tishMealSchedule
    .tish-meals-grid
    .tish-meal-card[data-meal]
    > .tish-meal-heading strong {
        top:0!important;
    }
}
</style>


{{-- TISH-MEAL-NAV-V493 --}}

<style>

html body #tishMealSchedule
a.tish-meal-card:not([hidden]) {
    cursor:pointer;
    -webkit-tap-highlight-color:transparent;
}

html body #productGrid {
    scroll-margin-top:85px;
}

</style>

