{{-- A returning customer's last order, one tap from the basket. It is remembered by this phone only,
     so the script right after the element decides before the page is painted and nothing jumps. --}}
<a class="tish-last-order" id="tishLastOrder" hidden data-cart="{{ route('customer-menu.cart', $location->code) }}" data-location="{{ $location->code }}">
 <i class="fa-solid fa-receipt" aria-hidden="true"></i>
 <span><strong>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Order it again' : 'اطلب طلبك الأخير مرة ثانية' }}</strong><small></small></span>
</a>
<script>
(el=>{try{
 const last=(JSON.parse(localStorage.getItem('customer_menu_orders')||'[]')||[]).filter(o=>o&&String(o.location||o.location_code||'')===el.dataset.location).pop();
 const token=/\/menu\/track\/([A-Za-z0-9_-]{20,80})/.exec(last?.url||'')?.[1];
 if(!token)return;
 el.querySelector('small').textContent=last.items||last.order_number||last.number||'';
 el.href=el.dataset.cart+'?again='+token;el.hidden=false;
}catch(e){}})(document.getElementById('tishLastOrder'));
</script>
