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
                <small>TISH — إدارة الصالة والحسابات</small>
            </div>

            <div class="t4032-tools">
                <button type="button" data-refresh>تحديث</button>
                <button type="button" data-close aria-label="إغلاق">×</button>
            </div>
        </header>

        <div class="t4032-body">

            <div class="t4032-shortcuts">
                @if($tishCanCreate && $tishPosActor->can('restaurant_tables.view') && $tishPosActor->can('restaurant_tables.open_session'))
                    <button type="button" data-merge-tables aria-haspopup="dialog">دمج طاولات لطلب واحد</button>
                @endif
                @if($tishPosAllowed('tables.transfer'))
                    <button type="button" data-transfer-order-picker aria-haspopup="dialog"
                        data-occupied="{{ $tishPosAllowed('tables.transfer_occupied') ? '1' : '0' }}">نقل طلب لطاولة أخرى</button>
                @endif
            </div>

            <div class="t4032-summary">
                <div><b data-count="total">—</b><small>إجمالي الطاولات</small></div>
                <div><b data-count="free">—</b><small>متاحة</small></div>
                <div><b data-count="busy">—</b><small>جلسة مفتوحة</small></div>
            </div>

            <div class="t4032-grid" data-grid></div>

            <div class="t4032-detail" data-detail>
                اختر طاولة لعرض حسابها وطلباتها.
            </div>

            <p class="t4032-feedback" data-feedback role="status"></p>

        </div>

        <footer class="t4032-foot">
            <small data-updated>بانتظار تحديث البيانات</small>
<label style="font-size:11px">
الورق
<select data-bill-width style="padding:3px;border:1px solid #ddd;border-radius:5px">
<option value="80">80mm</option>
<option value="58">58mm</option>
</select>
</label>

            <button type="button" data-close>
                العودة لاختيار الطاولة
            </button>
        </footer>

    </dialog>

</template>

<style>
#tishTableCenter4032 {
    width:min(940px,95vw);
    max-width:95vw;
    max-height:91dvh;
    margin:auto;
    padding:0;
    overflow:hidden;
    border:1px solid #ead8df;
    border-radius:17px;
    background:#fff;
    color:#37252c;
    box-shadow:0 25px 90px #32131d55;
    font-family:inherit;
}
#tishTableCenter4032:not([open]){display:none}
#tishTableCenter4032[open]{display:flex;flex-direction:column}
#tishTableCenter4032::backdrop{background:#2a101966;backdrop-filter:blur(3px)}
#tishTableCenter4032 *{box-sizing:border-box}
.t4032-head{
    background:#98143c;color:white;
    padding:14px 17px;display:flex;
    align-items:center;justify-content:space-between;gap:10px
}
.t4032-head strong{font-size:18px}
.t4032-head small{display:block;margin-top:4px;color:#ffe5ed}
.t4032-tools{display:flex;gap:6px}
#tishTableCenter4032 button,
#tishTableCenter4032 a.t4032-action{
    font:inherit;font-weight:750;cursor:pointer;
    border:1px solid #e3d0d7;border-radius:8px;
    background:#fff;color:#98143c;
    padding:9px 12px;text-decoration:none;text-align:center
}
#tishTableCenter4032 .t4032-head button{
    color:white;background:#ffffff15;border-color:#ffffff44
}
#tishTableCenter4032 button:disabled{opacity:.45;cursor:not-allowed}
.t4032-body{min-height:0;overflow:auto;padding:12px 16px}
.t4032-shortcuts{display:flex;gap:8px}
#tishTableCenter4032 .t4032-shortcuts button{
    flex:1;margin-bottom:8px;background:#fcf3f6;font-size:14px;padding:9px 6px
}
#tishTableCenter4032 .t4032-shortcuts button:hover{background:#98143c;color:white}
.t4032-summary{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:10px}
.t4032-summary>div{border:1px solid #e9dfe3;border-radius:9px;padding:7px;text-align:center}
.t4032-summary b{display:block;font-size:21px}
.t4032-summary small{font-size:11px;color:#77656c}
.t4032-summary [data-count="free"]{color:#267848}
.t4032-summary [data-count="busy"]{color:#9a661c}
.t4032-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
#tishTableCenter4032 .t4032-card{
    display:grid;gap:3px;justify-items:center;
    padding:9px 5px;min-height:112px;
    background:#edf8f1;border:1px solid #bbd9c5;color:#286647
}
#tishTableCenter4032 .t4032-card.due{
    background:#fff4df;border-color:#ead2a1;color:#996020
}
#tishTableCenter4032 .t4032-card.settled{
    background:#edf0ff;border-color:#c6cce9;color:#47598c
}
#tishTableCenter4032 .t4032-card.review{
    background:#fff0ed;border-color:#e5b6ad;color:#a54038
}
#tishTableCenter4032 .t4032-card.selected{
    outline:2px solid #98143c;outline-offset:-2px
}
.t4032-number{
    position:relative;border:1px solid currentColor;
    border-radius:8px;padding:3px 18px;
    min-width:56px;font-size:20px;font-weight:900
}
.t4032-card small{font-size:10px;font-weight:650}
.t4032-card strong{font-size:12px}
.t4032-card .money{font-size:13px;font-weight:850}
.t4032-detail{margin-top:12px;border:1px solid #e8dde1;padding:12px;border-radius:12px;background:#fff}
.t4032-detail h3{margin:0 0 7px;font-size:17px}
.t4032-balances{display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin:9px 0}
.t4032-balances>div{background:#f8f3f5;border-radius:7px;padding:8px;text-align:center}
.t4032-balances small{display:block;color:#77656c;font-size:11px}
.t4032-balances b{font-size:15px}
.t4032-actions{display:flex;gap:7px;flex-wrap:wrap;margin:8px 0}
#tishTableCenter4032 .primary{background:#98143c;color:white;border-color:#98143c}
.t4032-order{border-top:1px solid #eee3e7;padding:9px 0}
.t4032-order-head{display:flex;justify-content:space-between;gap:8px;font-size:12px}
.t4032-order .t4032-actions button,
.t4032-order .t4032-actions a{font-size:11px;padding:7px 9px}
.t4032-feedback{margin:8px 0 0;color:#98143c;font-size:12px}
.t4032-foot{border-top:1px solid #ebdfe3;padding:9px 15px;display:flex;justify-content:space-between;align-items:center;gap:9px}
.t4032-foot small{color:#77656c;font-size:11px}
.t4032-transfer{display:grid;gap:7px;padding:10px;background:#f8f3f5;border-radius:8px}
.t4032-transfer select,.t4032-transfer textarea{
    width:100%;padding:9px;border:1px solid #dbcbd1;border-radius:7px;font:inherit
}
.t4032-launch{
    background:#98143c!important;color:#fff!important;
    border:0;border-radius:8px;padding:8px 12px;
    font:inherit;font-size:12px;font-weight:800;cursor:pointer
}
@media(max-width:580px){
    #tishTableCenter4032{max-width:98vw;width:98vw;max-height:95dvh}
    .t4032-body{padding:9px}
    .t4032-grid{gap:5px}
    #tishTableCenter4032 .t4032-card{padding:6px 2px;min-height:100px}
    .t4032-number{min-width:40px;padding:2px 9px}
    .t4032-card small{font-size:9px}
    .t4032-card .money{font-size:11px}
    .t4032-foot{padding:8px}
}
@media print{
    #tishTableCenter4032,.t4032-launch{display:none!important}
}


/* TISH-COMPACT-TABLES-V40.3.3 */

#tishTableCenter4032 {
    width:min(960px,96vw);
    max-width:96vw;
    max-height:94dvh;
}

#tishTableCenter4032 .t4032-head {
    padding:10px 14px;
}

#tishTableCenter4032 .t4032-body {
    padding:9px 12px;
}

#tishTableCenter4032 .t4032-summary {
    margin-bottom:8px;
}

#tishTableCenter4032 .t4032-summary>div {
    padding:5px;
}

#tishTableCenter4032 .t4032-summary b {
    font-size:18px;
}

#tishTableCenter4032 .t4032-card {
    min-height:88px;
    padding:5px 3px;
    gap:2px;
}

#tishTableCenter4032 .t4032-number {
    font-size:18px;
    padding:2px 15px;
}

#tishTableCenter4032 .t4032-detail {
    margin-top:8px;
    padding:9px;
}

#tishTableCenter4032 .t4032-foot {
    padding:7px 12px;
}

#tishTableCenter4032 .t4032-order {
    padding:6px 0;
}

#tishTableCenter4032 .t4032-balances {
    margin:6px 0;
}

#tishTableCenter4032 .t4032-actions {
    margin:5px 0;
}




/* TISH-COMPACT-DETAILS-V40.3.4 */

#tishTableCenter4032 .t4034-items {
    border:1px solid #eadce2;
    background:#faf7f8;
    border-radius:8px;
    margin:6px 0;
    padding:5px 9px;
}

#tishTableCenter4032 .t4034-item {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:10px;
    padding:5px 0;
    border-bottom:1px solid #efe5e9;
    font-size:12px;
}

#tishTableCenter4032 .t4034-item:last-child {
    border-bottom:0;
}

#tishTableCenter4032 .t4034-item b {
    white-space:nowrap;
    font-variant-numeric:tabular-nums;
}

#tishTableCenter4032 .t4032-order-head {
    font-size:13px;
}

#tishTableCenter4032 .t4032-order {
    padding:8px 0;
}

#tishTableCenter4032 .t4032-balances b {
    font-size:18px;
}

#tishTableCenter4032 .t4032-actions {
    gap:6px;
}



/* TISH-HIDE-TABLE-SHORTCUT-V4037 */
#rbTableOrderBtn[hidden] {
    display:none!important;
}
</style>

<script defer src="{{ asset('assets/js/tish-table-center-v4032.js') }}?v=5103"></script>
