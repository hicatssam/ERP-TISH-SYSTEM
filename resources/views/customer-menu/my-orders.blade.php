<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
@php
    $brandLogo = $branding['logo'] ?? $branding['logo_small'] ?? $branding['favicon'] ?? null;
    $brandName = $branding['name'] ?? 'طلباتك';
@endphp
<title>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'My orders' : 'طلباتي' }} — {{ $brandName }}</title>
@if(!empty($branding['favicon']))<link rel="icon" href="{{ $branding['favicon'] }}">@endif
@include('customer-menu.partials.styles')
@include('customer-menu.partials.css', ['bundle' => 'my-orders'])
</head>
<body class="cm-my-orders tish-paper">
<header class="topbar cm-unified-header-outer"><div class="wrap">
@include('customer-menu.partials.unified-header', ['backUrl' => route('customer-menu.show',$location->code)])
</div></header>
<main class="wrap">
<div class="titleRow"><h1>طلباتي<span class="tish-orders-spark" aria-hidden="true"></span></h1></div>
<section id="orders" class="orders" aria-live="polite"></section>
</main>
@include('customer-menu.partials.bottom-nav', ['activeNav' => 'orders'])
@include('customer-menu.partials.nav-badge-sync')
<script>
const root=document.querySelector('#orders');
const menuT = text => window.CustomerMenuI18n.t(text);
const menuF = (key, values) => window.CustomerMenuI18n.format(key, values);
const locationCode=@json($location->code);
const menuUrl=@json(route('customer-menu.show',$location->code));
const ordersKey='customer_menu_orders';
function esc(value){return String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));}

function localUrl(value){
    try {
        const url=new URL(String(value||''),window.location.origin);
        return url.origin===window.location.origin?url.href:null;
    } catch(e) { return null; }
}

function statusUrl(item){
    const explicit=localUrl(item.status_url);
    if(explicit)return explicit;
    const track=localUrl(item.url);
    return track?track.replace(/\/$/,'')+'/status':null;
}

const fallbackLabels={
    received:'تم استلام الطلب',accepted:'تم تأكيد الطلب',preparing:'قيد التحضير',
    ready:'الطلب جاهز',completed:'تم التسليم',cancelled:'تم إلغاء الطلب'
};

let rows=[];try{rows=JSON.parse(localStorage.getItem(ordersKey)||'[]')||[]}catch(e){rows=[]}
rows=rows
    .filter(item=>item&&String(item.location||item.location_code||'')===String(locationCode)&&localUrl(item.url))
    .slice(-30)
    .reverse();

root.innerHTML=rows.length?rows.map((item,index)=>{
    const state=String(item.state||'received').toLowerCase();
    const status=menuT(item.status_label||fallbackLabels[state]||'جاري تحديث الحالة');
    return `<a class="order" href="${esc(localUrl(item.url))}" data-order-index="${index}" data-state="${esc(state)}">
        <span class="orderIcon" aria-hidden="true"><i class="fa-solid fa-receipt" aria-hidden="true"></i><i class="fa-solid fa-check" aria-hidden="true"></i></span>
        <span class="orderInfo">
            <strong>${esc(menuF('طلب #{number}',{number:item.order_number||item.number||'—'}))}</strong>
            <small class="orderStatus" data-state="${esc(state)}"><i class="fa-solid fa-check" aria-hidden="true"></i><span>${esc(status)}</span></small>
            <small>اضغط لعرض التفاصيل وتتبع الحالة</small>
        </span>
        <span class="arrow tish-paper-order-arrow" aria-hidden="true"><i class="fa-solid fa-arrow-left"></i></span>
    </a>`;
}).join(''):`<div class="empty"><div class="emptyIcon" aria-hidden="true"><i class="fa-solid fa-receipt"></i></div><h2>لا توجد طلبات بعد</h2><p>بعد إرسال أول طلب سيظهر هنا تلقائيًا.</p><a class="primary" href="${menuUrl}">ابدأ طلبًا جديدًا</a></div>`;

let refreshingStatuses = false;
async function refreshStatuses(){
    if(document.hidden||!rows.length||refreshingStatuses)return;
    refreshingStatuses=true;
    try {
        // Keep at most four requests in flight, even for a returning customer
        // with 30 saved orders. The open order tracking page remains 5-second live.
        let nextIndex=0;
        const updateOne=async()=>{
            while(nextIndex<rows.length&&!document.hidden){
                const index=nextIndex++;
                const item=rows[index];
                const endpoint=statusUrl(item);
                if(!endpoint)continue;
                try {
                    const response=await fetch(endpoint,{headers:{Accept:'application/json'},cache:'no-store'});
                    if(!response.ok)continue;
                    const data=await response.json();
                    const element=root.querySelector(`[data-order-index="${index}"] .orderStatus`);
                    if(!element)continue;
                    const state=String(data.state||'received').toLowerCase();
                    element.dataset.state=state;
                    element.closest('.order').dataset.state=state;
                    element.querySelector('span').textContent=menuT(data.label||fallbackLabels[state]||'تم تحديث الطلب');
                } catch(error) { /* Keep the last known state while offline. */ }
            }
        };
        await Promise.all(Array.from({length:Math.min(4,rows.length)},()=>updateOne()));
    }finally{
        refreshingStatuses=false;
    }
}

refreshStatuses();
setInterval(refreshStatuses,20000);
document.addEventListener('visibilitychange',()=>{
    if(!document.hidden)refreshStatuses();
});
</script>

@include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'floating'])
</body></html>
