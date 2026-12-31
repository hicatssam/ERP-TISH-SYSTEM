{{-- TISH-TABLE-CENTER-V40.3.2 --}}

<template id="tishTableCenterTemplate4032">

    <dialog id="tishTableCenter4032"
        dir="rtl"
        data-location="{{ $location->id }}"
        data-feed="{{ route('restaurant.pos.tables.center.feed', ['location_id'=>$location->id]) }}"
        data-csrf="{{ csrf_token() }}"
        aria-labelledby="t4032Title">

        <header class="t4032-head">
            <div>
                <strong id="t4032Title">إدارة طاولات المطعم</strong>
                <small data-updated>بانتظار تحديث البيانات</small>
            </div>

            <div class="t4032-tools">
                <button type="button" data-refresh>تحديث</button>
                <button type="button" data-close aria-label="إغلاق">×</button>
            </div>
        </header>

        <div class="t4032-body">
          <section class="t4032-hall" aria-label="طاولات الصالة">

            <div class="t4032-shortcuts">
                @if($tishCanCreate && $tishPosActor->can('restaurant_tables.view') && $tishPosActor->can('restaurant_tables.open_session'))
                    <button type="button" data-merge-tables aria-haspopup="dialog">دمج طاولات لطلب واحد</button>
                @endif
                @if($tishPosAllowed('tables.transfer'))
                    <button type="button" data-transfer-order-picker aria-haspopup="dialog"
                        data-occupied="{{ $tishPosAllowed('tables.transfer_occupied') ? '1' : '0' }}">نقل طلب لطاولة أخرى</button>
                @endif
            </div>

            <div class="t4032-summary" role="group" aria-label="عرض الطاولات">
                <button type="button" data-filter="total" aria-pressed="true">الكل <b data-count="total">—</b></button>
                <button type="button" data-filter="free" aria-pressed="false">متاحة <b data-count="free">—</b></button>
                <button type="button" data-filter="busy" aria-pressed="false">مشغولة <b data-count="busy">—</b></button>
            </div>
            <input type="search" data-table-search aria-label="بحث في الطاولات والطلبات والفواتير"
                placeholder="ابحث عن طاولة أو رقم طلب أو فاتورة" autocomplete="off">
            <div class="t4032-grid" data-grid></div>
          </section>
          <section class="t4032-detail" data-detail aria-label="حساب الطاولة" hidden></section>
        </div>

        <p class="t4032-feedback" data-feedback role="status"></p>
        <footer class="t4032-foot">
            <button type="button" data-list hidden>كل الطاولات</button>
            <label>ورق الطباعة
                <select data-bill-width>
                    <option value="80">80 مم</option>
                    <option value="58">58 مم</option>
                </select>
            </label>
            <button type="button" data-close data-return>العودة للكاشير</button>
        </footer>

    </dialog>

</template>

<style>
#tishTableCenter4032 {
    --wine:#98143c; --line:#e8dce1;
    width:min(1100px,96vw);max-width:96vw;max-height:94dvh;
    margin:auto;padding:0;overflow:hidden;
    border:1px solid var(--line);border-radius:16px;
    background:white;color:#37252c;box-shadow:0 25px 90px #32131d55;
    font-family:inherit;font-size:14px;line-height:1.5;
}
#tishTableCenter4032:not([open]),#tishTableCenter4032 [hidden],#rbTableOrderBtn[hidden]{display:none!important}
#tishTableCenter4032[open]{display:flex;flex-direction:column}
#tishTableCenter4032::backdrop{background:#2a101966;backdrop-filter:blur(3px)}
#tishTableCenter4032 *{box-sizing:border-box}
#tishTableCenter4032 :focus-visible{outline:3px solid #217594;outline-offset:1px}
.t4032-head,.t4032-foot,.t4032-title,.t4032-order-head,.t4034-item{
    display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap
}
.t4032-head{background:#98143c;color:white;padding:10px 16px}
.t4032-head strong{font-size:18px}
.t4032-head small{display:block;color:#ffe2ec}
.t4032-tools,.t4032-shortcuts,.t4032-summary,.t4032-actions{display:flex;gap:6px}
#tishTableCenter4032 button,#tishTableCenter4032 a.t4032-action,
#tishTableCenter4032 select,#tishTableCenter4032 textarea,#tishTableCenter4032 [data-table-search]{
    font:inherit;border:1px solid #dfcdd4;border-radius:8px;
    background:#fff;color:#37252c;padding:7px 10px;min-height:38px
}
#tishTableCenter4032 button,#tishTableCenter4032 a.t4032-action{
    font-weight:700;cursor:pointer;color:var(--wine);text-decoration:none;text-align:center
}
#tishTableCenter4032 .t4032-head button{color:white;background:#ffffff15;border-color:#ffffff66}
#tishTableCenter4032 button:disabled{opacity:.55;cursor:not-allowed}
#tishTableCenter4032 button:hover:not(:disabled),#tishTableCenter4032 .t4032-action:hover{box-shadow:inset 0 0 0 1px currentColor}
.t4032-body{min-height:0;display:grid;grid-template-columns:minmax(0,1fr);overflow:hidden}
.t4032-body.has-table{grid-template-columns:minmax(320px,36%) minmax(0,1fr);height:min(665px,74dvh)}
.t4032-hall,.t4032-detail{overflow:auto;min-width:0;min-height:0;padding:14px;overscroll-behavior:contain}
.t4032-hall{background:#fcfafb}
.t4032-shortcuts button,.t4032-summary button{flex:1;min-width:0}
#tishTableCenter4032 .t4032-shortcuts button{margin-bottom:10px;background:#fff4f7;font-size:13px}
#tishTableCenter4032 .t4032-summary button{color:#69545d;font-size:13px;padding:5px}
.t4032-summary b{padding-inline:4px;font-size:15px}
#tishTableCenter4032 .primary,#tishTableCenter4032 .t4032-summary button[aria-pressed=true]{
    background:var(--wine);color:white;border-color:var(--wine)
}
#tishTableCenter4032 [data-table-search]{width:100%;margin:10px 0}
.t4032-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
.has-table .t4032-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
.t4032-grid p{grid-column:1/-1;text-align:center}
#tishTableCenter4032 .t4032-card{
    display:grid;align-content:center;justify-items:center;min-height:94px;
    gap:2px;padding:8px 4px;overflow-wrap:anywhere;background:#edf8f1;border-color:#bbd9c5;color:#22603e
}
#tishTableCenter4032 .t4032-card.due{background:#fff4df;border-color:#ead2a1;color:#895313}
#tishTableCenter4032 .t4032-card.settled{background:#edf0ff;border-color:#c6cce9;color:#47598c}
#tishTableCenter4032 .t4032-card.review{background:#fff0ed;border-color:#e5b6ad;color:#943a30}
#tishTableCenter4032 .t4032-card.selected{box-shadow:inset 0 0 0 2px var(--wine);border-color:var(--wine)}
.t4032-card strong{font-size:16px}
.t4032-card small,.t4032-card .money{font-size:12px}
.t4032-detail{border-inline-start:1px solid var(--line);overflow-wrap:anywhere}
.t4032-title h3{font-size:18px;margin:0}
.t4032-detail small,.t4032-foot label{color:#715e66;font-size:12px}
.t4032-balances{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;margin:10px 0}
.t4032-balances>div{background:#f8f4f5;border-radius:9px;padding:8px 10px}
.t4032-balances>div:nth-child(3){background:#fff0f4;color:var(--wine)}
.t4032-balances b{font-size:18px;display:block}
.t4032-detail b,.t4032-card .money,.t4032-order-head span{font-variant-numeric:tabular-nums}
.t4032-actions{flex-wrap:wrap;margin:8px 0;font-size:13px;align-items:center}
.t4032-order{margin-top:12px;border:1px solid var(--line);border-radius:12px;padding:10px}
.t4032-order-meta{display:flex;gap:4px 14px;flex-wrap:wrap;margin-top:4px}
.t4034-items{border-top:1px solid var(--line);margin-top:8px}
.t4034-items summary{color:#653648;font-weight:700;cursor:pointer;padding:9px 2px 4px}
.t4034-item{padding:7px 6px;flex-wrap:nowrap;font-size:13px}
.t4034-item:nth-child(even){background:#faf7f8}
.t4034-item a{color:#851238;text-underline-offset:3px;text-decoration-color:#d4a8b6}
.t4034-item b{white-space:nowrap}
.t4032-feedback{margin:0;padding:6px 14px;color:var(--wine);background:#fff6f8;font-size:13px}
.t4032-feedback:empty{display:none}
.t4032-foot{border-top:1px solid var(--line);padding:8px 14px;font-size:13px}
.t4032-transfer{display:grid;gap:8px;padding:10px;background:#f8f3f5;border-radius:8px}
.t4032-transfer select,.t4032-transfer textarea{width:100%;min-width:0}
.t4032-launch{
    background:#98143c!important;color:#fff!important;border:0;border-radius:8px;padding:8px 12px;
    font:inherit;font-size:12px;font-weight:800;cursor:pointer
}
@media(max-width:800px){
    .t4032-body.has-table{grid-template-columns:minmax(0,1fr)}
    .t4032-body.has-table .t4032-hall{display:none}
    .t4032-detail{border:0}
    .t4032-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
}
@media(max-width:540px){
    .t4032-head,.t4032-foot,.t4032-hall,.t4032-detail{padding:8px}
    .t4032-head strong{font-size:15px}
    .t4032-head small{font-size:10px}
    .t4032-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    .t4032-balances>div{padding:6px}
    .t4032-balances b{font-size:14px}
    .t4032-foot{gap:4px;font-size:12px}
    #tishTableCenter4032 .t4032-foot button,#tishTableCenter4032 select{padding:6px}
    .t4032-actions>*{flex:1 1 42%}
}
@media print{#tishTableCenter4032,.t4032-launch{display:none!important}}
</style>

<script defer src="{{ asset('assets/js/tish-table-center-v4032.js') }}?v=5104"></script>
