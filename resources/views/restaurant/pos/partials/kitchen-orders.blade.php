
@can('kitchen.view')
<button data-tish-kitchen-toolbar type="button"
        class="rb-btn rb-btn-light"
        id="tishKitchenOpen">
    <svg viewBox="0 0 24 24"
         fill="none"
         stroke="currentColor"
         stroke-width="1.8"
         aria-hidden="true">
        <path d="M6 14a5 5 0 1 1 3-9
                 5 5 0 0 1 6 0
                 5 5 0 1 1 3 9v6H6z"/>
        <path d="M6 17h12"/>
    </svg>
    طلبات المطبخ
    <span data-tish-kitchen-badge id="tpkBadge" class="tpk-badge">—</span>
</button>

<dialog id="tpkDialog"
        dir="rtl"
        aria-labelledby="tpkTitle"
        data-date-format="off"
        data-feed="{{ route('kitchen.pos-feed') }}"
        data-location="{{ $location->id }}"
        data-start="{{ route('kitchen.tickets.start', ['ticket'=>'__TICKET__']) }}"
        data-ready="{{ route('kitchen.tickets.ready', ['ticket'=>'__TICKET__']) }}"
        data-serve="{{ route('kitchen.tickets.serve', ['ticket'=>'__TICKET__']) }}"
        data-priority="{{ route('kitchen.tickets.priority', ['ticket'=>'__TICKET__']) }}"
        data-can-start="{{ auth()->user()->can('kitchen.ticket.start') ? 1 : 0 }}"
        data-can-ready="{{ auth()->user()->can('kitchen.ticket.ready') ? 1 : 0 }}"
        data-can-serve="{{ auth()->user()->can('kitchen.ticket.serve') ? 1 : 0 }}"
        data-can-priority="{{ auth()->user()->can('kitchen.ticket.priority') ? 1 : 0 }}">

    <header class="tpk-header">
        <div>
            <h2 id="tpkTitle">طلبات المطبخ</h2>
            <small>{{ $location->name }} · متابعة مباشرة</small>
        </div>
        <div class="tpk-header-actions">
            <span id="tpkConnection" role="status">
                جار الاتصال...
            </span>
            <button type="button" id="tpkRefresh">تحديث</button>
            <button type="button"
                    id="tpkClose"
                    aria-label="إغلاق">×</button>
        </div>
    </header>

    <nav class="tpk-tabs" aria-label="نوع السجل">
        <button type="button" data-tpk-scope="active"
                aria-pressed="true">الطلبات النشطة</button>
        <button type="button" data-tpk-scope="history"
                aria-pressed="false">سجل المطبخ</button>
    </nav>

    <section class="tpk-stats">
        <button type="button" data-tpk-filter="all"
                aria-pressed="true">
            <strong id="tpkCountAll">—</strong>
            <span>الكل</span>
        </button>
        <button type="button" data-tpk-filter="queued">
            <strong id="tpkCountQueued">—</strong>
            <span>بانتظار التحضير</span>
        </button>
        <button type="button" data-tpk-filter="preparing">
            <strong id="tpkCountPreparing">—</strong>
            <span>قيد التحضير</span>
        </button>
        <button type="button" data-tpk-filter="ready">
            <strong id="tpkCountReady">—</strong>
            <span>جاهز للتسليم</span>
        </button>
    </section>

    <section class="tpk-history-stats" hidden>
        <button type="button" data-tpk-filter="all">
            <strong id="tpkHistoryAll">0</strong>
            <span>كل السجل</span>
        </button>
        <button type="button" data-tpk-filter="served">
            <strong id="tpkCountServed">0</strong>
            <span>تم التسليم</span>
        </button>
        <button type="button" data-tpk-filter="cancelled">
            <strong id="tpkCountCancelled">0</strong>
            <span>ملغاة</span>
        </button>
    </section>

    <section class="tpk-tools">
        <input type="date" id="tpkDate"
               value="{{ now('Asia/Gaza')->toDateString() }}"
               aria-label="تاريخ سجل المطبخ" hidden>
        <input id="tpkSearch" type="search"
               placeholder="ابحث برقم الطلب أو العميل أو الطاولة..."
               autocomplete="off"
               aria-label="البحث عن طلب">

        <select id="tpkStation" aria-label="محطة المطبخ">
            <option value="">كل المحطات</option>
        </select>
    </section>

    <div id="tpkMessage"
         class="tpk-message"
         role="status"
         hidden></div>

    <section id="tpkBoard" class="tpk-board">
        <div class="tpk-empty">جار تحميل الطلبات...</div>
    </section>

    <div class="tpk-pagination">
        <button type="button" id="tpkPrev">السابق</button>
        <span id="tpkPageInfo">—</span>
        <button type="button" id="tpkNext">التالي</button>
    </div>

    <footer class="tpk-footer">
        <span>المطبخ والكاشير متزامنان</span>
        <span>السلة الحالية محفوظة</span>
    </footer>
</dialog>

<link rel="stylesheet"
      href="{{ asset('assets/css/restaurant/pos-kitchen-orders.css') }}?v=235">

<script defer
        src="{{ asset('assets/js/restaurant/pos-kitchen-orders.js') }}?v=235">
</script>
@endcan


<style>
/* TISH-POS-ORDER-SORT-BADGE-V2894 */
html body [data-tish-kitchen-toolbar] {
    position:relative!important;
    overflow:visible!important;
}
html body [data-tish-kitchen-toolbar] [data-tish-kitchen-badge]:not([hidden]) {
    position:absolute!important;
    inset:auto!important;
    top:-8px!important;
    left:0!important;
    right:auto!important;
    bottom:auto!important;
    transform:translateX(-20%)!important;
    margin:0!important;
    min-width:23px;
    height:23px;
    padding:0 5px;
    border:2px solid #fff;
    border-radius:999px;
    background:#c8103d;
    color:#fff;
    font-size:11px;
    font-weight:900;
    line-height:19px;
    text-align:center;
    z-index:5;
    pointer-events:none;
    box-sizing:border-box;
}
html body [data-tish-kitchen-toolbar] [data-tish-kitchen-badge][hidden] {
    display:none!important;
}
</style>
