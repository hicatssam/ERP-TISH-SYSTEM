const root=document.querySelector('#orders');
const menuT = text => window.CustomerMenuI18n.t(text);
const menuF = (key, values) => window.CustomerMenuI18n.format(key, values);
const locationCode=window.TishMenuData.myOrders.location;
const cartUrl=window.TishMenuData.myOrders.cartUrl;
const menuUrl=window.TishMenuData.myOrders.menuUrl;
const ordersKey='customer_menu_orders';
function esc(value){return String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));}

function localUrl(value){
    if(!value)return null;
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
    const token=/\/menu\/track\/([A-Za-z0-9_-]{20,80})/.exec(item.url)?.[1];
    const status=menuT(item.status_label||fallbackLabels[state]||'جاري تحديث الحالة');
    return `<a class="order" href="${esc(localUrl(item.url))}" data-order-index="${index}" data-state="${esc(state)}">
        <span class="orderIcon" aria-hidden="true"><i class="fa-solid fa-receipt" aria-hidden="true"></i><i class="fa-solid fa-check" aria-hidden="true"></i></span>
        <span class="orderInfo">
            <strong>${esc(menuF('طلب #{number}',{number:item.order_number||item.number||'—'}))}</strong>
            <small class="orderStatus" data-state="${esc(state)}"><i class="fa-solid fa-check" aria-hidden="true"></i><span>${esc(status)}</span></small>
            <small class="orderHint">${esc(menuT('اضغط لعرض التفاصيل وتتبع الحالة'))}</small>
        </span>
        <span class="arrow tish-paper-order-arrow" aria-hidden="true"><i class="fa-solid fa-arrow-left"></i></span>
    </a>${token?`<a class="orderAgain" href="${esc(cartUrl)}?again=${token}"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> ${esc(menuT('اطلبها مرة ثانية'))}</a>`:''}`;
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
                    const card=element.closest('.order');
                    const ask=!!data.feedback?.open;
                    card.classList.toggle('is-unrated',ask);
                    card.querySelector('.orderHint').textContent=menuT(ask?'كيف كان طلبك؟ اضغط وقيّمه':'اضغط لعرض التفاصيل وتتبع الحالة');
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
