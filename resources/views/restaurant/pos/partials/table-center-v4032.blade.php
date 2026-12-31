{{-- TISH-TABLE-CENTER-V40.3.2 --}}

<template id="tishTableCenterTemplate4032">

    <dialog id="tishTableCenter4032"
        dir="rtl"
        data-location="{{ $location->id }}"
        data-can-start="{{ $tishCanCreate ? 1 : 0 }}"
        data-feed="{{ route('restaurant.pos.tables.center.feed', ['location_id'=>$location->id]) }}"
        data-csrf="{{ csrf_token() }}"
        aria-labelledby="t4032Title">

        <header class="t4032-head">
            <div>
                <strong id="t4032Title">طاولات المطعم</strong>
                <small data-updated>بانتظار تحديث البيانات</small>
            </div>

            <div class="t4032-tools">
                <button type="button" data-list hidden>كل الطاولات</button>
                <button type="button" data-refresh>تحديث</button>
                <button type="button" data-close data-return aria-label="إغلاق">×</button>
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
                        data-occupied="{{ $tishPosAllowed('tables.transfer_occupied') ? '1' : '0' }}">نقل طلب</button>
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
        <label data-paper hidden>ورق الطباعة
            <select data-bill-width>
                <option value="80">80 مم</option>
                <option value="58">58 مم</option>
            </select>
        </label>

        <template data-line-editor>
            <form class="t4032-inline">
                <div class="t4032-line-top">
                    <label for="hallQuantity">الكمية الجديدة</label>
                    <div class="t4032-step" dir="ltr">
                        <button type="button" data-step="-1" aria-label="تقليل الكمية">−</button>
                        <input id="hallQuantity" name="quantity" type="number" min="0" step="0.001" required inputmode="decimal">
                        <button type="button" data-step="1" aria-label="زيادة الكمية">+</button>
                    </div>
                </div>
                <div class="t4032-line-top t4032-delta" aria-live="polite">
                    <span data-difference></span><strong data-result></strong>
                </div>
                <div class="t4032-presets" role="group" aria-label="سبب التعديل">
                    <button type="button">تغيير طلب الزبون</button>
                    <button type="button">خطأ في الكمية</button>
                    <button type="button">الصنف لم يصل للزبون</button>
                    <button type="button" data-custom>سبب آخر</button>
                </div>
                <textarea hidden name="reason" aria-label="سبب آخر" rows="2"
                    placeholder="اكتب السبب من 8 أحرف على الأقل" minlength="8" maxlength="500"></textarea>
                <small data-note></small>
                <label hidden data-refund><input type="checkbox" name="refunded"> <span></span></label>
                <label><input type="checkbox" name="approved" required> أؤكد تعديل الكمية وقيمة الفاتورة</label>
                <span role="alert"></span>
                <div class="t4032-actions">
                    <button type="submit" class="primary" disabled>تأكيد التعديل</button>
                    <button type="button" data-abort>تراجع</button>
                </div>
            </form>
        </template>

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

.t4032-head,.t4032-title,.t4032-line-top{
    display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap
}
.t4032-head{background:var(--wine);color:white;padding:10px 16px}
.t4032-head strong{font-size:18px}
.t4032-head small{display:block;color:#ffe2ec}
.t4032-tools,.t4032-shortcuts,.t4032-summary,.t4032-actions,.t4032-tabs,.t4032-presets,.t4032-step{display:flex;align-items:center;gap:7px}
#tishTableCenter4032 :where(button,a.t4032-action,select,textarea,input:not([type=checkbox])){
    font:inherit;border:1px solid #ded4d8;border-radius:10px;color:#37252c;padding:7px 10px;
    background:white;min-height:41px;min-width:0
}
#tishTableCenter4032 :where(button,a.t4032-action){
    font-weight:700;cursor:pointer;color:var(--wine);text-decoration:none;text-align:center;
    display:inline-flex;align-items:center;justify-content:center;gap:6px;white-space:normal
}
#tishTableCenter4032 .t4032-head button{color:white;background:#ffffff15;border-color:#ffffff66}
#tishTableCenter4032 button:disabled{opacity:.55;cursor:not-allowed}
#tishTableCenter4032 button:hover:not(:disabled),#tishTableCenter4032 .t4032-action:hover{box-shadow:inset 0 0 0 1px currentColor}
#tishTableCenter4032 svg{width:19px;height:19px;flex:none}
.t4032-body{min-height:0;display:grid;grid-template-columns:minmax(0,1fr);overflow:hidden}
.t4032-body.has-table{grid-template-columns:minmax(300px,35%) minmax(0,1fr);height:min(720px,81dvh)}
.t4032-hall,.t4032-detail,.t4032-scroll{min-width:0;min-height:0;overscroll-behavior:contain}
.t4032-hall{display:flex;flex-direction:column;gap:12px;background:#fdfbfc;overflow:auto;padding:16px}
.t4032-shortcuts{order:2;flex-wrap:wrap}
.t4032-shortcuts:empty{display:none}
.t4032-shortcuts button,.t4032-summary button{flex:1;min-width:0}
#tishTableCenter4032 .t4032-shortcuts button{font-size:13px}
#tishTableCenter4032 .t4032-shortcuts [data-merge-tables]{flex:2}
.has-table .t4032-shortcuts [data-transfer-order-picker]{display:none!important}
.t4032-summary{border-radius:12px;padding:4px;background:#f1edef;gap:2px}
#tishTableCenter4032 .t4032-summary button{color:#69545d;font-size:13px;padding:4px;border:0;background:transparent;min-height:35px}
#tishTableCenter4032 .t4032-summary button[aria-pressed=true]{color:var(--wine);background:#fff;box-shadow:0 1px 5px #36172e0d}
#tishTableCenter4032 .primary,#tishTableCenter4032 .t4032-tabs [aria-pressed=true]{background:var(--wine);color:white;border-color:var(--wine)}
#tishTableCenter4032 [data-table-search]{width:100%}
.t4032-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px;align-content:start;padding:3px;margin:-3px;overflow:auto;min-height:95px}
.has-table .t4032-grid{grid-template-columns:repeat(2,minmax(0,1fr));flex:1}
.t4032-grid p{grid-column:1/-1;text-align:center}
#tishTableCenter4032 .t4032-card{
    display:grid;align-content:center;justify-items:center;min-height:87px;
    gap:4px;padding:7px 4px;overflow-wrap:anywhere;color:#22603e;border-radius:14px
}
#tishTableCenter4032 .t4032-card.due{background:#fff6f7;border-color:#efc6d2;color:#911332}
#tishTableCenter4032 .t4032-card.settled{background:#f0f6ff;border-color:#c5d7ee;color:#3c5d8c}
#tishTableCenter4032 .t4032-card.review{background:#fff9e9;border-color:#f5d391;color:#915012}
#tishTableCenter4032 .t4032-card.selected{color:white;background:var(--wine);border-color:var(--wine)}
.t4032-card strong{font-size:17px}
.t4032-card small{font-size:13px;color:inherit}
.t4032-detail{display:flex;flex-direction:column;border-inline-start:1px solid var(--line);overflow-wrap:anywhere}
.t4032-title{padding:14px 18px 10px;flex:none;max-height:25%;overflow:auto}
.t4032-title h3{font-size:20px;margin:0;display:flex;align-items:center;gap:9px;flex-wrap:wrap}
.t4032-title .t4032-tag{font-size:12px;background:#fff2d8;color:#925011;padding:4px 10px;border-radius:20px}
.t4032-detail small{color:#715e66;font-size:13px}
.t4032-detail b,.t4032-card small,.t4032-detail bdi{font-variant-numeric:tabular-nums}
.t4032-tabs{overflow:auto;padding:3px 16px 8px;flex:none}
#tishTableCenter4032 .t4032-tabs button{flex:none;font-size:13px}
.t4032-order{flex:1;min-height:0;display:flex;flex-direction:column}
.t4032-scroll{overflow:auto;flex:1;padding:0 18px 8px}
.t4032-scroll>p{margin:8px 0}
.t4032-cols{background:#f6f3f4;color:#72666c;border-radius:8px;padding:7px 11px;font-size:13px}
.t4034-item{border-bottom:1px solid #f0ebed}
#tishTableCenter4032 .t4032-line{display:flex;width:100%;text-align:start;text-decoration:none;align-items:center;
    padding:7px 10px;gap:12px;border:none;color:#33252c;font-size:15px;min-height:51px}
.t4032-line .t4032-qty{min-width:32px;text-align:center;color:var(--wine);padding:3px 8px;border-radius:8px;border:1px solid var(--line);background:#fcf8f9}
.t4032-line .t4032-name{flex:1;text-align:start}
.t4032-line .t4032-name small{font-weight:400;color:#844a30;margin-inline-start:6px}
.t4032-line bdi{white-space:nowrap;font-weight:700}
.t4032-line svg{color:#99868f}
.t4034-item a.t4032-line:hover{background:#fcf8f9}
#tishTableCenter4032 .t4032-line[aria-expanded=true]{background:#fff5f8;color:var(--wine)}
.t4032-dock{padding:13px 18px;max-height:44%;overflow:auto;box-shadow:0 -4px 10px #4c1f3206;border-top:1px solid var(--line)}
.t4032-dock .t4032-actions>*{flex:1}
#tishTableCenter4032 .t4032-dock button{min-height:51px;padding:6px;font-size:15px}
#tishTableCenter4032 .t4032-dock .primary{font-size:17px;flex:2}
.t4032-balances{display:flex;gap:4px 15px;flex-wrap:wrap;margin-bottom:8px;font-size:13px}
.t4032-options,.t4032-transfer,.t4032-inline{display:grid;gap:9px;padding:12px;background:#fbf7f8;border-radius:12px;margin-bottom:8px}
.t4032-options .t4032-actions,.t4032-presets{flex-wrap:wrap}
.t4032-transfer select,.t4032-transfer textarea,.t4032-inline textarea{width:100%;min-width:0}
.t4032-inline{background:#fff9fa;border:1px solid #e1b4c1;font-size:14px}
#tishTableCenter4032.t4032-editing :is(.t4032-dock,.t4032-hall,.t4032-title button,.t4032-head button){opacity:.53}
.t4032-inline label,.t4032-transfer label{display:flex;align-items:center;gap:6px}
.t4032-inline [type=checkbox],.t4032-transfer [type=checkbox]{width:18px;height:18px;accent-color:var(--wine);flex:none}
.t4032-step button{width:42px}
.t4032-step input{width:80px;text-align:center}
.t4032-inline [type=submit]{flex:1}
#tishTableCenter4032 .t4032-presets button{font-size:13px;min-height:37px}
#tishTableCenter4032 .t4032-presets button[aria-pressed=true]{background:#fce9ef;border-color:var(--wine)}
.t4032-delta{background:#f7e9ed;border-radius:9px;padding:9px 12px;color:#7c1331}
.t4032-inline [role=alert],.t4032-inline [data-refund]{color:#991f22}
.t4032-inline [role=alert]:empty{display:none}
.t4032-feedback{max-height:14dvh;overflow:auto;margin:0;padding:6px 14px;color:var(--wine);background:#fff6f8;font-size:13px}
.t4032-feedback:empty{display:none}
.t4032-launch{
    background:#98143c!important;color:#fff!important;border:0;border-radius:8px;padding:8px 12px;
    font:inherit;font-size:12px;font-weight:800;cursor:pointer
}
@media(max-width:800px){
    .t4032-body.has-table{grid-template-columns:minmax(0,1fr);height:83dvh}
    .t4032-body.has-table .t4032-hall{display:none}
    .t4032-detail{border:0}
    .t4032-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
}
@media(max-width:540px){
    #tishTableCenter4032{max-width:100vw;width:100%;max-height:98dvh}
    .t4032-head,.t4032-hall,.t4032-title,.t4032-dock{padding:9px}
    .t4032-head strong{font-size:14px}
    .t4032-head small{font-size:10px}
    .t4032-tools,.t4032-actions{gap:5px}
    #tishTableCenter4032 .t4032-head button{font-size:12px;padding:5px 7px}
    .t4032-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    .t4032-title h3{font-size:17px}
    .t4032-title .t4032-tag,.t4032-detail small{font-size:11px}
    .t4032-scroll{padding:0 9px 6px}
    #tishTableCenter4032 .t4032-line{font-size:14px;gap:6px;padding:6px}
    #tishTableCenter4032 .t4032-dock button{font-size:12px;flex-direction:column;gap:2px;padding:5px 2px}
    #tishTableCenter4032 .t4032-dock .primary{font-size:15px}
    .t4032-inline{padding:8px}
    .t4032-line-top{font-size:13px}
}
@media(max-height:600px){
    .t4032-head,.t4032-title,.t4032-dock{padding-block:5px}
    .t4032-dock{max-height:49%}
    .t4032-head small{font-size:10px}
    #tishTableCenter4032 .t4032-dock button{min-height:40px}
}
@media print{#tishTableCenter4032,.t4032-launch{display:none!important}}
</style>

<script defer src="{{ asset('assets/js/tish-table-center-v4032.js') }}?v=5105"></script>
