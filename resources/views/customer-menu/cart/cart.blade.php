@php($menuCurrencySymbol = app(\App\Services\PrintThemeService::class)->settings()['currency_symbol'])
<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Your cart' : 'سلة الطلب' }} - {{ $branding['name'] ?? config('app.name') }}</title>
@include('customer-menu.partials.meta-description')
@if(!empty($branding['favicon']))<link rel="icon" href="{{ $branding['favicon'] }}">@endif
@include('customer-menu.partials.styles')
@include('customer-menu.partials.css', ['bundle' => 'cart-page'])
@include('customer-menu.partials.pwa-head')


<!-- TISH-SMART-CART-V5069 -->
</head>
<body id="tishCart" class="crisp-customer-menu tish-paper tish-cart-page">
<div class="app crisp-menu-app">
<nav class="cart-reference-header" aria-label="التنقل بين الصفحات">
 <a class="cart-reference-back" href="{{ route('customer-menu.show', $location->code) }}" aria-label="رجوع"><i class="fa-solid {{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'fa-arrow-left' : 'fa-arrow-right' }}" aria-hidden="true"></i></a>
 <a class="cart-reference-brand" href="{{ route('customer-menu.show', $location->code) }}">
  <img src="{{ asset('assets/tish-paper/light-1/logo-disc-small.webp') }}" alt="" width="70" height="70">
  <span class="cart-reference-copy"><h1>سلة الطلب</h1><small>{{ $location->name }}</small></span>
 </a>
 <div class="cart-reference-actions">
  <div data-cm-language-host></div>
 </div>
</nav>

<main class="menu-area">
 <div class="shell">
  <div class="tish-cart-items-heading" id="cartItemsHeading" hidden><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i><h2>منتجات السلة</h2><a class="tc79-browse" href="{{ route('customer-menu.products', $location->code) }}"><i class="fa-solid fa-utensils" aria-hidden="true"></i>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Continue browsing' : 'كمّل تسوقك' }}</a></div>
  <div id="cartItems" aria-live="polite"></div>

  <div class="order-summary" aria-label="ملخص سلة الطلب">
   <div class="summary-row"><span>عدد الأصناف</span><span id="itemCount">0</span></div>
   <div class="cart-total"><strong>الإجمالي</strong><strong id="cartTotal" dir="ltr">0 {{ $menuCurrencySymbol }}</strong></div>
   <p class="cart-note">قد تُضاف رسوم توصيل حسب نوع الطلب.<span class="tish-note-next-step">تظهر بعد اختيار طريقة الاستلام في الخطوة التالية.</span></p>
  </div>
  <button class="checkout-start" id="checkoutStart" type="button" disabled>إتمام الطلب</button>
 </div>
</main>
</div>

@include('customer-menu.partials.bottom-nav', ['activeNav' => 'cart'])
@include('customer-menu.partials.pwa-install')
@include('customer-menu.partials.cart-engine')

<script>
const CM = window.CustomerMenu;


    document.addEventListener(
        'tish:availability-changed',
        () => renderCart()
    );

    function renderCart() {
    const rows = CM.cartRows();
    document.getElementById('cartItems').innerHTML = rows.length
        ? rows.map(x => {
            const modifierLine = (x.modifiers || []).length
                ? x.modifiers.map(m => `${m.name}${m.quantity > 1 ? ' ×' + m.quantity : ''}`).join('، ')
                : '';
            const subtitle = [x.variant_name, modifierLine].filter(Boolean).join(' — ');
            return `
          <article class="cart-row" aria-label="صنف في سلة الطلب">
            <span class="tish-cart-row-index" aria-hidden="true"></span>
            <div class="cart-thumb">${x.image ? `<img src="${CM.esc(x.image)}" data-fallback="${CM.esc(x.original_image && x.original_image !== x.image ? x.original_image : '')}" alt="" onerror="if(this.dataset.fallback){const f=this.dataset.fallback;this.dataset.fallback='';this.src=f;}else{this.style.display='none';}">` : ''}</div>
            <div class="row-copy">
              <strong>${CM.esc(x.name.split(' - ')[0])}</strong>
              ${subtitle ? `<span style="display:block;font-size:.74rem;color:var(--muted)">${CM.esc(subtitle)}</span>` : ''}
              ${CM.mealUnavailable(CM.product(x.product_id)) ? '<span style="display:block;color:#a91f17;font-weight:800">الوجبة خارج وقت الطلب — احذف الصنف للمتابعة</span>' : ''}
              <small class="tish-cart-line-price">${CM.money(x.price * x.quantity)}</small>
            </div>
            <div class="row-actions">
              <button type="button" data-dec="${CM.esc(x.key)}" aria-label="تقليل كمية ${CM.esc(x.name)}">−</button>
              <b>${x.quantity}</b>
              <button type="button" data-inc="${CM.esc(x.key)}" aria-label="زيادة كمية ${CM.esc(x.name)}">+</button>
              <button type="button" data-remove="${CM.esc(x.key)}" aria-label="حذف ${CM.esc(x.name)}"><i class="fa-solid fa-trash"></i></button>
            </div>
          </article>`;
        }).join('')
        : `<section class="tish-cart-empty-paper" aria-label="السلة فارغة">
          <div class="tish-cart-bag-art" aria-hidden="true">
            <img class="tish-cart-bag-illustration" src="{{ asset('assets/tish-paper/decor/kraft-cart-bag.webp') }}" width="274" height="336" alt="" loading="eager">
            <span class="tish-cart-spark spark-one"></span><span class="tish-cart-spark spark-two"></span>
          </div>
          <h2 class="tish-cart-empty-title">السلة فارغة.</h2>
          <a class="tish-cart-browse" href="${@json(route('customer-menu.products', $location->code))}">تصفح المنيو</a>
        </section>`;

    document.getElementById('cartItemsHeading').hidden = !rows.length;
    document.getElementById('itemCount').textContent = rows.reduce((s, r) => s + Number(r.quantity), 0);
    document.getElementById('cartTotal').textContent = CM.money(CM.cartTotal());
    document.getElementById('checkoutStart').disabled = !rows.length || CM.expiredMealRows().length > 0;
}

document.addEventListener('click', e => {
    const inc = e.target.closest('[data-inc]'); if (inc) { CM.changeCart(inc.dataset.inc, 1); renderCart(); return; }
    const dec = e.target.closest('[data-dec]'); if (dec) { CM.changeCart(dec.dataset.dec, -1); renderCart(); return; }
    const rm = e.target.closest('[data-remove]'); if (rm) { CM.removeFromCart(rm.dataset.remove); renderCart(); return; }
});

document.getElementById('checkoutStart').addEventListener('click', () => {
    if (!CM.cartRows().length || CM.expiredMealRows().length) return;
    window.location.href = @json(route('customer-menu.checkout', $location->code));
});

renderCart();
setInterval(() => {
    const expired = CM.expiredMealRows().map(row => row.key).join('|');
    if (expired !== window.tishCartMealExpiry) {
        window.tishCartMealExpiry = expired;
        renderCart();
    }
}, 1000);
</script>


<script>
(function(){

    const root=document.getElementById('cartItems');
    if(!root)return;

    function formatMoney(text){
        return text.replace(
            /(\d+)\.(\d+)/g,
            (_,whole,decimal)=>{
                const d=decimal.replace(/0+$/,'');
                return d?whole+'.'+d:whole;
            }
        );
    }

    function formatElement(el){
        if(!el)return;
        const before=el.textContent;
        const after=formatMoney(before);

        if(before!==after){
            el.textContent=after;
        }
    }

    function refresh(){

        root.querySelectorAll('.cart-row').forEach(row=>{

            const price=row.querySelector(
                '.tish-cart-line-price'
            );

            const inc=row.querySelector('[data-inc]');
            const dec=row.querySelector('[data-dec]');
            const remove=row.querySelector('[data-remove]');

            const info=price?.parentElement;
            const qty=inc?.parentElement;

            if(info && info!==row){
                info.classList.add('tish-v17-info');
            }

            if(qty && qty!==row && qty.contains(dec)){
                qty.classList.add('tish-v17-qty');
            }

            if(remove && remove.parentElement!==row){
                row.appendChild(remove);
            }

            formatElement(price);
        });

        formatElement(
            document.getElementById('cartTotal')
        );
    }

    let pending=false;

    function schedule(){
        if(pending)return;
        pending=true;

        requestAnimationFrame(()=>{
            pending=false;
            refresh();
        });
    }

    refresh();

    new MutationObserver(schedule).observe(root,{
        childList:true,
        subtree:true,
        characterData:true
    });

    const total=document.getElementById('cartTotal');

    if(total){
        new MutationObserver(schedule).observe(total,{
            childList:true,
            characterData:true,
            subtree:true
        });
    }

})();
</script>


@include('customer-menu.partials.cart-ingredients-v5069')
<script defer src="{{ asset('assets/js/customer-menu/tish-smart-cart-v5069.js') }}?v=5077"></script>
<script id="tish-cart-responsive-v5079">
(()=>{
 function init(){
  if(!document.body.classList.contains('tish-cart-v5069'))return;
  const details=document.querySelector('.tc69-dock .tc69-summary');
  const mq=window.matchMedia('(min-width:960px)');
  if(details){
    details.open=mq.matches;
    const change=e=>{details.open=e.matches;};
    if(mq.addEventListener)mq.addEventListener('change',change);else mq.addListener(change);
  }
 }
 if(document.readyState==='complete')requestAnimationFrame(init);
 else window.addEventListener('load',()=>requestAnimationFrame(init),{once:true});
})();
</script>

@include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'floating'])
</body>
</html>
