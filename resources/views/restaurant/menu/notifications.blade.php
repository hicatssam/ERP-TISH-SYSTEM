@extends('layouts.app')
@section('title','إشعارات الزبائن')
@section('page-title','إشعارات الزبائن')

@section('content')

@include('restaurant.menu.partials.closure-notifications')



<style>
.tn-page{max-width:1200px;margin:auto;display:grid;gap:18px}
.tn-panel{padding:20px;border:1px solid #8884;border-radius:14px}
.tn-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}
.tn-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.tn-number{font-size:32px;font-weight:800;color:#a3261d}
.tn-input{width:100%;padding:10px;margin:6px 0 12px;border:1px solid #8885;border-radius:8px;background:transparent;color:inherit}
.tn-btn{background:#a3261d;color:#fff!important;border:0;border-radius:8px;padding:12px 20px;cursor:pointer;text-decoration:none}
.tn-table{width:100%;border-collapse:collapse}
.tn-table td,.tn-table th{padding:12px;border-bottom:1px solid #8883;text-align:start}
@media(max-width:760px){.tn-grid,.tn-stats{grid-template-columns:1fr}}
</style>

@php
$labels=[
 'breakfast_opening'=>'افتتاح الفطور',
 'breakfast_closing'=>'انتهاء الفطور',
 'lunch_opening'=>'افتتاح الغداء',
 'lunch_closing'=>'انتهاء الغداء'
];
@endphp

<div class="tn-page">

<h2>مركز إشعارات الزبائن — {{ $location->code }}</h2>

@if(session('success'))
<div class="tn-panel">{{ session('success') }}</div>
@endif

@foreach($errors->all() as $error)
<p style="color:red">{{ $error }}</p>
@endforeach

<div class="tn-stats">
@foreach(['subscribers'=>'المشتركون','sent'=>'الإرسال المقبول','failed'=>'الإرسال الفاشل'] as $key=>$label)
<div class="tn-panel">
{{ $label }}
<div class="tn-number">{{ $stats[$key] }}</div>
</div>
@endforeach
</div>

<form method="POST" action="{{ route('restaurant.menu.notifications.update') }}">
@csrf

<input type="hidden" name="location_id" value="{{ $location->id }}">

<div class="tn-panel">
<h3>الإعدادات العامة</h3>

@unless(config('tish-meal-push.enabled'))
<p style="color:#b7791f">الإرسال العام متوقف لحين الاختبار.</p>
@endunless

<input type="hidden" name="enabled" value="0">

<label>
<input type="checkbox" name="enabled" value="1" @checked(old('enabled',$settings['enabled']))>
تفعيل الإرسال التلقائي
</label>

<p>التذكير قبل انتهاء الوجبة بالدقائق</p>

<input class="tn-input" type="number"
name="reminder_minutes" min="5" max="120"
value="{{ old('reminder_minutes',$settings['reminder_minutes']) }}">
</div>

<div class="tn-grid" style="margin-top:16px">

@foreach($labels as $key=>$label)

@php
[$period,$event]=explode('_',$key);
$row=$settings['events'][$key];
$window=$windows[$period];
$time=$event==='opening'?$window['start']:
\Carbon\CarbonImmutable::createFromTimestampMs(
$window['ends_ms'],'Asia/Gaza'
)->subMinutes((int)$settings['reminder_minutes'])->format('H:i');
@endphp

<div class="tn-panel">
<h3>{{ $label }}</h3>
<p>موعد الإرسال: {{ $time }}</p>
<p>{{ $window['enabled']?'الوجبة مفعلة':'الوجبة متوقفة' }}</p>

<input type="hidden" name="events[{{ $key }}][enabled]" value="0">

<label>
<input type="checkbox" name="events[{{ $key }}][enabled]"
value="1" @checked(old("events.$key.enabled",$row['enabled']))>
تفعيل الإشعار
</label>

@foreach(['ar'=>'العربية','en'=>'English'] as $lang=>$name)

<p>العنوان — {{ $name }}</p>

<input class="tn-input" maxlength="100"
name="events[{{ $key }}][title_{{ $lang }}]"
placeholder="العنوان الافتراضي"
value="{{ old("events.$key.title_$lang",$row["title_$lang"]) }}">

<p>الرسالة — {{ $name }}</p>

<textarea class="tn-input" rows="3" maxlength="240"
name="events[{{ $key }}][body_{{ $lang }}]"
placeholder="الرسالة الافتراضية">{{ old("events.$key.body_$lang",$row["body_$lang"]) }}</textarea>

@endforeach

</div>
@endforeach

</div>

<button type="submit" class="tn-btn" style="margin-top:18px">
حفظ إعدادات الإشعارات
</button>

</form>

<div class="tn-panel">
<h3>سجل الإشعارات</h3>
<div style="overflow:auto">
<table class="tn-table">
<thead>
<tr><th>التاريخ</th><th>الإشعار</th><th>الحالة</th><th>HTTP</th></tr>
</thead>
<tbody>
@forelse($history as $entry)
<tr>
<td>{{ $entry->service_date->format('Y-m-d') }}</td>
<td>{{ $labels[$entry->meal_period.'_'.$entry->event_type] ?? $entry->event_type }}</td>
<td>{{ $entry->status }}</td>
<td>{{ $entry->http_status ?? '—' }}</td>
</tr>
@empty
<tr><td colspan="4">لا توجد إشعارات مرسلة بعد.</td></tr>
@endforelse
</tbody>
</table>
</div>
</div>

@include('restaurant.menu.partials.offers')

<a href="{{ route('restaurant.menu.meal-schedules.index',['location_id'=>$location->id]) }}">
العودة إلى مواعيد الوجبات
</a>

</div>

<style>
/* TISH-NOTIFICATION-UI-V2 */
.tn-page{
    --tn-accent:#a3261d;
    gap:22px;
    max-width:1440px;
}
.tn-page *{box-sizing:border-box}
.tn-page>h2{font-size:26px;font-weight:800;margin:0}
.tn-panel{
    background:var(--theme-card-bg,transparent);
    border:1px solid #8883;
    border-radius:16px;
    padding:22px;
    box-shadow:0 3px 12px #00000006;
}
.tn-stats{gap:16px}
.tn-stats>.tn-panel{
    position:relative;
    overflow:hidden;
    min-height:125px;
}
.tn-stats>.tn-panel::after{
    content:'';
    position:absolute;
    inset-inline-start:0;
    top:20%;
    height:60%;
    width:4px;
    background:var(--tn-accent);
    border-radius:8px;
}
.tn-number{
    font-size:36px;
    margin-top:12px;
    font-variant-numeric:tabular-nums;
}
.tn-tabs{
    display:flex;
    gap:8px;
    padding:7px;
    border:1px solid #8883;
    border-radius:12px;
    overflow:auto;
}
.tn-tab,.tn-event-tab{
    font:inherit;
    color:inherit;
    border:1px solid transparent;
    background:transparent;
    border-radius:9px;
    padding:12px 18px;
    cursor:pointer;
    white-space:nowrap;
}
.tn-tab.active,.tn-event-tab.active{
    background:#a3261d;
    color:#fff;
}
.tn-event-tabs{
    display:flex;
    gap:8px;
    flex-wrap:wrap;
    margin:16px 0;
}
.tn-event-tab{border-color:#8884}
.tn-page [hidden]{display:none!important}
.tn-input{
    min-height:44px;
    outline:none;
    transition:border-color .15s;
}
.tn-input:focus{
    border-color:#a3261d;
    box-shadow:0 0 0 3px #a3261d18;
}
.tn-page input[type=checkbox]{
    accent-color:#a3261d;
    width:18px;
    height:18px;
    vertical-align:middle;
}
.tn-editor{
    display:grid;
    grid-template-columns:minmax(0,1fr) minmax(260px,340px);
    gap:20px;
    align-items:start;
}
.tn-editor .tn-grid{
    grid-template-columns:1fr;
    margin-top:0!important;
}
.tn-preview{
    background:linear-gradient(150deg,#eadbc2,#c5a786);
    border-radius:24px;
    padding:28px 16px;
    color:#30271f;
    position:sticky;
    top:20px;
}
.tn-preview-time{
    font-size:36px;
    text-align:center;
    font-weight:800;
    margin-bottom:25px;
}
.tn-notification{
    background:#fffaf2;
    padding:16px;
    border-radius:16px;
    box-shadow:0 8px 20px #55341b22;
    overflow-wrap:anywhere;
}
.tn-notification-brand{
    display:flex;
    align-items:center;
    gap:8px;
    font-size:12px;
    margin-bottom:14px;
}
.tn-logo{
    background:#a3261d;
    color:#fff;
    padding:8px;
    border-radius:9px;
    font-weight:800;
}
.tn-preview-caption{
    font-size:12px;
    text-align:center;
    margin-top:20px;
}
.tn-status{
    display:inline-block;
    padding:5px 12px;
    border-radius:20px;
    font-size:12px;
    font-weight:700;
}
.tn-status-sent{background:#e3f4e9;color:#17683b}
.tn-status-failed{background:#fce6e6;color:#ad2525}
.tn-status-sending{background:#fff0ce;color:#8a6215}
.tn-btn{transition:opacity .15s;min-height:44px}
.tn-btn:hover{opacity:.87}
@media(max-width:900px){
    .tn-editor{grid-template-columns:1fr}
    .tn-preview{position:static}
}
@media(max-width:600px){
    .tn-panel{padding:16px}
    .tn-stats{grid-template-columns:repeat(2,minmax(0,1fr))}
    .tn-tab,.tn-event-tab{padding:10px;font-size:13px}
}
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const page = document.querySelector('.tn-page');
    if (!page) return;

    const form = page.querySelector('form');
    const stats = page.querySelector('.tn-stats');
    const grid = form?.querySelector('.tn-grid');
    const general = form?.querySelector('.tn-panel');
    const history = [...page.children].find(
        el => el.querySelector('.tn-table')
    );

    if (!form || !stats || !grid || !general || !history) return;

    const panels = [...grid.querySelectorAll(':scope > .tn-panel')];

    if (panels.length !== 4) return;

    const tabs = document.createElement('div');
    tabs.className = 'tn-tabs';
    tabs.setAttribute('role','tablist');

    const eventTabs = document.createElement('div');
    eventTabs.className = 'tn-event-tabs';

    const editor = document.createElement('div');
    editor.className = 'tn-editor';

    const preview = document.createElement('aside');
    preview.className = 'tn-preview';

    preview.innerHTML = `
        <div class="tn-preview-time">08:00</div>
        <div class="tn-notification">
            <div class="tn-notification-brand">
                <span class="tn-logo">TISH</span>
                <strong>TISH Restaurant</strong>
            </div>
            <strong class="tn-preview-title"></strong>
            <p class="tn-preview-body"></p>
        </div>
        <div class="tn-preview-caption">معاينة مباشرة للإشعار</div>
        <button type="button" class="tn-event-tab" data-lang="ar">AR</button>
        <button type="button" class="tn-event-tab" data-lang="en">EN</button>
    `;

    stats.after(tabs);
    grid.before(eventTabs);
    grid.before(editor);
    editor.append(grid,preview);

    let selected = 0;
    let language = 'ar';

    const defaults = [
        ['صباحك أحلى مع تش','الفطور جاهز! ابدأ يومك مع TISH.'],
        ['ما زال هناك وقت للفطور معنا!','اطلب وجبتك قبل انتهاء الفطور.'],
        ['حان وقت الغداء','وجبات تش جاهزة لطلباتكم.'],
        ['اطلب وجبتك المفضلة قبل فوات الوقت!','اقترب وقت انتهاء الغداء.']
    ];

    const defaultsEn = [
        ['Good morning from TISH!','Breakfast is ready.'],
        ['Still time for breakfast!','Order before breakfast ends.'],
        ['Lunch is served!','Your favorites are ready.'],
        ['Last call for lunch!','Order before lunch service ends.']
    ];

    function updatePreview(){
        const panel = panels[selected];
        const title = panel.querySelector(
            `input[name$="[title_${language}]"]`
        );
        const body = panel.querySelector(
            `textarea[name$="[body_${language}]"]`
        );

        const fallback = language === 'ar'
            ? defaults[selected] : defaultsEn[selected];

        preview.querySelector('.tn-preview-title').textContent =
            title?.value || fallback[0];

        preview.querySelector('.tn-preview-body').textContent =
            body?.value || fallback[1];

        const match = panel.textContent.match(/\d{2}:\d{2}/);

        preview.querySelector('.tn-preview-time').textContent =
            match ? match[0] : '--:--';

        preview.querySelector('.tn-notification').dir =
            language === 'ar' ? 'rtl' : 'ltr';

        preview.querySelectorAll('[data-lang]').forEach(b => {
            b.classList.toggle('active',b.dataset.lang===language);
        });
    }

    panels.forEach((panel,i)=>{
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'tn-event-tab';
        button.textContent = panel.querySelector('h3').textContent;

        button.onclick = ()=>{
            selected=i;

            panels.forEach((p,j)=>p.hidden=i!==j);

            [...eventTabs.children].forEach((b,j)=>
                b.classList.toggle('active',i===j)
            );

            updatePreview();
        };

        eventTabs.append(button);
    });

    const offers = document.getElementById('tnOffers');

    [
        ['offers','العروض'],
        ['campaigns','تذكير الوجبات'],
        ['settings','الإعدادات العامة'],
        ['history','سجل الإرسال']
    ].forEach(([key,label])=>{
        const button = document.createElement('button');

        button.type='button';
        button.className='tn-tab';
        button.textContent=label;
        button.setAttribute('role','tab');

        button.onclick=()=>{
            [...tabs.children].forEach(b=>{
                b.classList.toggle('active',b===button);
                b.setAttribute('aria-selected',String(b===button));
            });

            offers.hidden=key!=='offers';
            form.hidden=key==='history'||key==='offers';
            history.hidden=key!=='history';
            general.hidden=key!=='settings';
            eventTabs.hidden=key!=='campaigns';
            editor.hidden=key!=='campaigns';
        };

        tabs.append(button);
    });

    preview.querySelectorAll('[data-lang]').forEach(button=>{
        button.onclick=()=>{
            language=button.dataset.lang;
            updatePreview();
        };
    });

    form.addEventListener('input',updatePreview);

    history.querySelectorAll('tbody tr').forEach(tr=>{
        const cell=tr.cells[2];
        if(!cell)return;

        const status=cell.textContent.trim();

        const labels={
            sent:'مقبول',
            failed:'فشل الإرسال',
            sending:'قيد الإرسال'
        };

        if(!labels[status])return;

        const badge=document.createElement('span');
        badge.className='tn-status tn-status-'+status;
        badge.textContent=labels[status];

        cell.replaceChildren(badge);
    });

    eventTabs.firstElementChild.click();
    tabs.firstElementChild.click();

    if(page.querySelector('[role="alert"]')){
        page.querySelector('[role="alert"]').scrollIntoView();
    }
});
</script>

@endsection
