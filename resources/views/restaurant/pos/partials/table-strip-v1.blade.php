
<section id="tishPosTableStripV1"
    data-location="{{ $location->id }}"
    data-feed="{{ route('restaurant.pos.tables.center.feed', ['location_id'=>$location->id]) }}"
    dir="rtl" hidden>

    <div class="tpts-head">
        <strong>طاولات الصالة</strong>
        <small data-strip-status>جار التحميل...</small>
        <button type="button" data-strip-refresh>تحديث ↻</button>
    </div>

    <div class="tpts-list" data-strip-list></div>
</section>

<style>
#tishPosTableStripV1 {
    padding:6px 10px;
    border-bottom:1px solid #e5d6dc;
}
#tishPosTableStripV1[hidden] {
    display:none!important;
}
#tishPosTableStripV1 .tpts-head {
    display:flex;
    align-items:center;
    gap:10px;
    margin-bottom:5px;
    font-size:12px;
}
#tishPosTableStripV1 .tpts-head small {
    opacity:.75;
}
#tishPosTableStripV1 .tpts-head button {
    margin-inline-start:auto;
    border:1px solid #ddd;
    border-radius:6px;
    padding:3px 9px;
    background:#fff;
    color:#98143c;
    cursor:pointer;
}
#tishPosTableStripV1 .tpts-list {
    display:flex;
    gap:6px;
    overflow-x:auto;
    padding:2px 2px 5px;
}
#tishPosTableStripV1 .tpts-table {
    flex:0 0 auto;
    min-width:88px;
    padding:5px 12px;
    border:1px solid #b9d9c4;
    border-radius:8px;
    background:#edf8f1;
    color:#267848;
    cursor:pointer;
    font:inherit;
}
#tishPosTableStripV1 .tpts-table strong,
#tishPosTableStripV1 .tpts-table small {
    display:block;
    white-space:nowrap;
}
#tishPosTableStripV1 .tpts-table small {
    font-size:10px;
    margin-top:2px;
}
#tishPosTableStripV1 .tpts-table.busy {
    background:#fff3dc;
    color:#996020;
    border-color:#e7c58b;
}
#tishPosTableStripV1 .tpts-table.settled {
    background:#edf0ff;
    color:#47598c;
    border-color:#c6cce9;
}
#tishPosTableStripV1 .tpts-table.review {
    background:#fff0ed;
    color:#a54038;
    border-color:#e5b6ad;
}
#tishPosTableStripV1 .tpts-table.selected {
    outline:2px solid #98143c;
    outline-offset:-2px;
}
#tishPosTableStripV1 .tpts-table:disabled {
    opacity:.55;
    cursor:wait;
}
@media print {
    #tishPosTableStripV1 {
        display:none!important;
    }
}
</style>

<script defer src="{{ asset('assets/js/tish-pos-table-strip-v131-20261220-124750.js') }}?v=133"></script>

<style>
/* TISH-TABLE-STRIP-COMPACT-V2 */

.rb-v6-shortcuts[hidden] {
    display: none !important;
}

#tishPosTableStripV1[hidden] {
    display: none !important;
}

#tishPosTableStripV1:not([hidden]) {
    display: flex !important;
    align-items: center;
    gap: 10px;
    padding: 5px 12px !important;
    margin: 0 !important;
    min-height: 54px;
    border-bottom: 1px solid #eee;
}

#tishPosTableStripV1 .tpts-head {
    display: flex !important;
    flex-direction: column;
    justify-content: center;
    gap: 2px;
    flex: 0 0 auto;
    margin: 0 !important;
}

#tishPosTableStripV1 [data-strip-list] {
    display: flex !important;
    flex: 1;
    gap: 6px;
    align-items: center;
    overflow-x: auto;
    min-width: 0;
    margin: 0 !important;
    padding: 2px !important;
}

#tishPosTableStripV1 .tpts-table {
    flex: 1 0 76px;
    min-height: 42px !important;
    padding: 4px 10px !important;
    border-radius: 7px !important;
    margin: 0 !important;
    transition: border-color .15s;
}

#tishPosTableStripV1 .tpts-table strong {
    font-size: 13px;
}

#tishPosTableStripV1 .tpts-table small {
    font-size: 11px;
}

#tishPosTableStripV1 .tpts-table.selected {
    border-color: #980d38 !important;
    box-shadow: inset 0 0 0 1px #980d38;
}

#tishPosTableStripV1 [data-strip-refresh] {
    flex-shrink: 0;
    font-size: 11px;
}

</style>


<style>
#tishSavedAccountV41 {
    flex: 0 0 auto;
    margin: 8px;
    padding: 12px;
    border: 1px solid #d8b7bf;
    border-radius: 12px;
    background: var(--rb-white, #fff);
    color: var(--rb-text, #222);
    font-size: 13px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
#tishSavedAccountV41 .tsa41-head,
#tishSavedAccountV41 .tsa41-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
}
#tishSavedAccountV41 .tsa41-head strong {
    font-size: 17px;
}
#tishSavedAccountV41 .tsa41-items {
    max-height: 200px;
    overflow-y: auto;
}
#tishSavedAccountV41 .tsa41-row {
    padding: 7px 0;
    border-bottom: 1px solid #8882;
}
#tishSavedAccountV41 .tsa41-order {
    padding: 6px;
    font-weight: bold;
    background: #8881;
    border-radius: 5px;
}
#tishSavedAccountV41 button {
    cursor: pointer;
    border: 1px solid #8884;
    border-radius: 7px;
    padding: 7px 10px;
}
#tishSavedAccountV41 .tsa41-manager {
    background: #751c35;
    color: white;
    font-weight: bold;
}
</style>

<style>
#tishSavedAccountV41 .tsa42-add {
    width: 100%;
    margin: 6px 0;
    background: #751c35;
    color: #fff;
    font-weight: 800;
    border: 0;
    border-radius: 8px;
    padding: 10px;
}
</style>

<style>
#tishSavedAccountV41 .tsa43-cancel {
    width: 100%;
    padding: 8px;
    margin: 4px 0;
    border: 1px solid #b42318;
    border-radius: 7px;
    background: #fff1f0;
    color: #b42318;
    font-weight: 700;
    cursor: pointer;
}
</style>

<style>
/* TISH-POS-UNIFIED-V51 */

#rbPosRoot .rb-order-panel.tish-saved-mode-v51
    > :not(#tishSavedAccountV41) {
    display: none !important;
}

#rbPosRoot .rb-order-panel.tish-saved-mode-v51 {
    overflow-y: auto !important;
}

#tishSavedAccountV41 {
    margin: 0 !important;
    padding: 14px !important;
    border: 0 !important;
    border-radius: 10px !important;
    min-height: 100%;
    box-sizing: border-box;
    gap: 12px !important;
}

#tishSavedAccountV41 .tsa41-head {
    padding-bottom: 12px;
    border-bottom: 1px solid #8883;
}

#tishSavedAccountV41 .tsa41-head strong {
    font-size: 19px;
}

#tishSavedAccountV41 .tsa41-items {
    max-height: none !important;
    overflow: visible !important;
    padding: 10px;
    background: #8881;
    border: 1px solid #8883;
    border-radius: 10px;
}

#tishSavedAccountV41 .tsa51-section-title {
    color: #16803c;
    font-size: 14px;
    font-weight: 800;
    padding-bottom: 10px;
}

#tishSavedAccountV41 .tsa41-row {
    min-height: 40px;
    padding: 10px 4px !important;
}

#tishSavedAccountV41 .tsa41-manager {
    min-height: 44px;
    margin-top: auto;
}

#tishSavedAccountV41 .tsa42-add {
    min-height: 40px;
}

#tishPosTableStripV1 .tpts-table {
    min-height: 52px !important;
}

#tishPosTableStripV1 .tpts-table.selected {
    background: #fff0f3 !important;
    color: #98143c !important;
}
</style>

<style>
/* TISH-TABLE-DESIGN-V112 */

#tishPosTableStripV1:not([hidden]){
    display:flex!important;
    flex-direction:column!important;
    align-items:stretch!important;
    gap:10px!important;
    padding:12px!important;
    background:var(--rb-white,#fff);
    border:1px solid #e5e7eb!important;
    border-radius:10px!important;
}

#tishPosTableStripV1 .tpts-head{
    display:flex!important;
    flex-direction:row!important;
    align-items:center!important;
    justify-content:space-between!important;
    width:100%!important;
    gap:10px!important;
}

#tishPosTableStripV1 .tpts-list{
    display:grid!important;
    grid-template-columns:repeat(8,minmax(0,1fr))!important;
    width:100%!important;
    gap:8px!important;
}

#tishPosTableStripV1 .tpts-table{
    position:relative;
    width:100%!important;
    min-width:0!important;
    min-height:74px!important;
    padding:10px 5px!important;
    border:1px solid #b7dfc4!important;
    border-radius:8px!important;
    background:#ecf8ef!important;
    color:#166534!important;
    box-shadow:none!important;
}

#tishPosTableStripV1 .tpts-table strong{
    font-size:14px!important;
    font-weight:800!important;
}

#tishPosTableStripV1 .tpts-table small{
    font-size:11px!important;
    margin-top:5px!important;
}

#tishPosTableStripV1 .tpts-table.busy{
    background:#fff0f0!important;
    color:#991b1b!important;
    border-color:#efbaba!important;
}

#tishPosTableStripV1 .tpts-table.review{
    background:#fff9e6!important;
    color:#92600b!important;
    border-color:#e9d69a!important;
}

#tishPosTableStripV1 .tpts-table.settled{
    background:#edf4ff!important;
    color:#1e40af!important;
    border-color:#b6d0f4!important;
}

#tishPosTableStripV1 .tpts-table.selected{
    border:2px solid #16a34a!important;
    box-shadow:0 2px 7px #16a34a25!important;
}

#tishPosTableStripV1 .tpts-table.selected::after{
    content:'✓';
    position:absolute;
    top:6px;
    left:6px;
    width:17px;
    height:17px;
    border-radius:50%;
    background:#16a34a;
    color:white;
    font-size:11px;
    line-height:17px;
    text-align:center;
}

@media(max-width:1000px){
    #tishPosTableStripV1 .tpts-list{
        grid-template-columns:repeat(4,minmax(0,1fr))!important;
    }
}
</style>

<style>
/* TISH-TABLE-STRIP-RESPONSIVE-V1 */

@media screen {
    #rbPosRoot #tishPosTableStripV1:not([hidden]) {
        flex: 0 0 auto !important;
        height: auto !important;
        max-height: none !important;
        overflow: visible !important;
        min-width: 0 !important;
        box-sizing: border-box;
    }

    #rbPosRoot #tishPosTableStripV1 [data-strip-list] {
        min-width: 0 !important;
        min-height: 60px !important;
        height: auto !important;
        max-height: none !important;
        overflow-x: auto !important;
        overflow-y: hidden !important;
        scrollbar-width: thin;
        align-items: center;
    }
}

@media screen and (max-width:1280px),
       screen and (max-height:820px) {

    #rbPosRoot #tishPosTableStripV1:not([hidden]) {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        min-height: 66px !important;
        width: 100% !important;
        gap: 8px !important;
        padding: 4px 8px !important;
    }

    #rbPosRoot #tishPosTableStripV1 .tpts-head {
        flex: 0 0 auto !important;
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 2px !important;
        margin: 0 !important;
    }

    #rbPosRoot #tishPosTableStripV1 [data-strip-list] {
        display: flex !important;
        flex: 1 1 0% !important;
        flex-wrap: nowrap !important;
        min-height: 56px !important;
        padding: 2px 2px 5px !important;
        gap: 6px !important;
        margin: 0 !important;
    }

    #rbPosRoot #tishPosTableStripV1 .tpts-table {
        flex: 1 0 76px !important;
        min-width: 76px !important;
        min-height: 48px !important;
        max-height: none !important;
        padding: 4px 7px !important;
    }
}

@media screen and (max-width:620px) {
    #rbPosRoot #tishPosTableStripV1:not([hidden]) {
        flex-direction: column !important;
        align-items: stretch !important;
    }

    #rbPosRoot #tishPosTableStripV1 .tpts-head {
        flex-direction: row !important;
        flex-wrap: wrap;
        align-items: center !important;
    }

    #rbPosRoot #tishPosTableStripV1 [data-strip-list] {
        flex: 0 0 auto !important;
        width: 100%;
        box-sizing: border-box;
    }
}
</style>

<style>
/* TISH-V12-PRODUCT-SYNC */

#rbPosRoot .rb-product-card {
    position: relative;
}

#rbPosRoot .rb-product-card:not(.tish-v12-account-card):has(.rb-product-qty-badge:not([hidden])),
#rbPosRoot .rb-product-card.tish-v12-saved {
    outline: 2px solid #25915b;
    outline-offset: -2px;
}

#rbPosRoot .rb-product-card.tish-v12-new {
    outline: 2px solid #d4a02b;
    outline-offset: -2px;
}

#rbPosRoot .rb-product-card.tish-v12-pending {
    outline: 2px solid #d97706;
    outline-offset: -2px;
}

#rbPosRoot .tish-v12-account-card .rb-product-qty-badge {
    display: none !important;
}

#rbPosRoot .tish-v12-card-label {
    position: absolute;
    top: 6px;
    inset-inline-start: 6px;
    z-index: 2;
    max-width: calc(100% - 12px);
    padding: 4px 7px;
    border-radius: 6px;
    background: #dcfce7;
    color: #166534;
    font-size: 11px;
    font-weight: 800;
    pointer-events: none;
}

#rbPosRoot .tish-v12-new .tish-v12-card-label,
#rbPosRoot .tish-v12-pending .tish-v12-card-label {
    background: #fef3c7;
    color: #92400e;
}
</style>

<style>
/* TISH-V12-INVOICE-TARGET */

#tishSavedAccountV41
[data-tish-v12-invoice-path][aria-pressed="true"] {

    background: #e5f7eb !important;
    border: 1px solid #25915b !important;
    color: #166534 !important;
    font-weight: 800 !important;
}
</style>

<style>
/* TISH-V121-COMPACT-SIDEBAR */

#rbPosRoot #tishSavedAccountV41.tish11-panel {
    height: 100% !important;
    max-height: 100% !important;
    min-height: 0 !important;
    box-sizing: border-box !important;
    padding: 5px !important;
    margin: 0 !important;
    gap: 4px !important;
}

#rbPosRoot #tishSavedAccountV41 .tsa41-head {
    padding: 5px 8px !important;
    margin: 0 !important;
    gap: 4px !important;
}

#rbPosRoot #tishSavedAccountV41 .tsa41-head strong {
    font-size: 14px !important;
}

#rbPosRoot #tishSavedAccountV41 > small {
    padding: 2px 4px !important;
    margin: 0 !important;
}

#rbPosRoot #tishSavedAccountV41 .tish11-content {
    min-height: 0 !important;
    max-height: none !important;
    padding: 0 !important;
}

#rbPosRoot #tishSavedAccountV41 .tsa41-items {
    padding: 5px !important;
    margin: 0 !important;
}

#rbPosRoot #tishSavedAccountV41 .tsa51-section-title {
    padding: 4px 7px !important;
    margin-bottom: 4px !important;
}

#rbPosRoot #tishSavedAccountV41 .tsa41-order {
    padding: 3px 6px !important;
    margin: 4px 0 2px !important;
}

#rbPosRoot #tishSavedAccountV41 .tsa41-row {
    padding: 3px 4px !important;
    min-height: 24px !important;
    gap: 4px !important;
    font-size: 12px !important;
}

#rbPosRoot #tishSavedAccountV41 .tsa42-add {
    min-height: 32px !important;
    padding: 4px 6px !important;
    margin: 3px 0 !important;
}

#rbPosRoot #tishInlineBatchHostV82 {
    margin: 4px 0 !important;
    padding: 6px !important;
    border-radius: 8px !important;
}

#rbPosRoot #tishInlineBatchHostV82 > div {
    padding-block: 4px !important;
    margin-block: 3px !important;
}

#rbPosRoot #tishInlineBatchHostV82 > button {
    min-height: 34px !important;
    padding: 6px !important;
    margin-top: 4px !important;
}

#rbPosRoot #tishSavedAccountV41 .tish11-footer {
    flex: 0 0 auto !important;
    padding: 5px !important;
    margin: 0 !important;
}

#rbPosRoot #tishSavedAccountV41 .tish11-footer > .tsa41-row {
    padding: 3px 5px !important;
    margin-top: 2px !important;
    font-size: 12px !important;
}

#rbPosRoot #tishSavedAccountV41 .tish11-footer b {
    font-size: 15px !important;
}

#rbPosRoot #tishSavedAccountV41 .tish11-footer button {
    min-height: 32px !important;
    padding: 5px 8px !important;
    font-size: 12px !important;
}

#rbPosRoot #tishSavedAccountV41 .tish26-actions {
    gap: 4px !important;
    margin: 4px 0 !important;
}

/* Stronger product selection */

#rbPosRoot .rb-product-card.tish-v12-saved,
#rbPosRoot .rb-product-card:not(.tish-v12-account-card):has(.rb-product-qty-badge:not([hidden])) {
    background: #dcfce7 !important;
    outline: 3px solid #168044 !important;
    outline-offset: -3px !important;
}

#rbPosRoot .rb-product-card.tish-v12-saved .rb-product-info,
#rbPosRoot .rb-product-card:not(.tish-v12-account-card):has(.rb-product-qty-badge:not([hidden])) .rb-product-info {
    background: #dcfce7 !important;
    color: #14532d !important;
}

#rbPosRoot .rb-product-card.tish-v12-new {
    background: #fef3c7 !important;
    outline: 3px solid #d19a00 !important;
    outline-offset: -3px !important;
}

#rbPosRoot .rb-product-card.tish-v12-new .rb-product-info {
    background: #fef3c7 !important;
    color: #92400e !important;
}

#rbPosRoot .tish-v12-card-label {
    font-size: 13px !important;
    font-weight: 900 !important;
    padding: 5px 8px !important;
    border-radius: 6px !important;
    box-shadow: 0 2px 7px #0002;
}

#rbPosRoot .tish-v12-saved .tish-v12-card-label {
    background: #168044 !important;
    color: #fff !important;
}

#rbPosRoot .tish-v12-new .tish-v12-card-label {
    background: #eab308 !important;
    color: #422006 !important;
}

#rbPosRoot .rb-product-qty-badge:not([hidden]) {
    font-size: 15px !important;
    font-weight: 900 !important;
}

</style>

<style>
/* TISH-V122-TOUCH-RESPONSE */

#rbPosRoot .rb-product-card[data-product-id] {
    cursor: pointer;
    touch-action: manipulation;
    transition: none !important;
    -webkit-tap-highlight-color: transparent;
}

#rbPosRoot .rb-product-card[data-product-id]:active {
    outline: 3px solid #98163b !important;
    outline-offset: -3px;
}

#rbPosRoot .tish-v12-card-label {
    font-size: 13px !important;
    font-weight: 800 !important;
    padding: 5px 9px !important;
    pointer-events: none !important;
}
</style>

<style>
/* TISH-V123-CASHIER-LAYOUT */

@media screen and (min-width:821px) {

    #rbPosRoot .rb-product-card[data-product-id] {
        min-height:0 !important;
        border-radius:10px !important;
        box-shadow:none !important;
        transition:none !important;
        touch-action:manipulation;
    }

    #rbPosRoot .rb-product-card .rb-product-image {
        height:clamp(78px,11vh,115px) !important;
        padding:5px !important;
    }

    #rbPosRoot .rb-product-card .rb-product-info {
        padding:5px 7px !important;
    }

    #rbPosRoot .rb-product-card .rb-product-name {
        min-height:28px !important;
        font-size:14px !important;
        line-height:1.3 !important;
    }

    #rbPosRoot .rb-product-card .rb-product-bottom {
        padding-top:4px !important;
        margin-top:3px !important;
    }

    #rbPosRoot .rb-product-card .rb-product-plus {
        width:36px !important;
        height:36px !important;
        border-radius:9px !important;
    }
}

/* Saved and draft product distinction */

#rbPosRoot .rb-product-card.tish-v12-new {
    border:3px solid #d39a10 !important;
    background:#fff3c9 !important;
}

#rbPosRoot .rb-product-card.tish-v12-saved:not(.tish-v12-new) {
    border:3px solid #238b57 !important;
    background:#e6f6eb !important;
}

#rbPosRoot .tish-v12-card-label {
    font-weight:800 !important;
    border-radius:7px !important;
    box-shadow:none !important;
}

/* Fixed sidebar layout */

#rbPosRoot #tishSavedAccountV41.tish11-panel {
    min-height:0 !important;
    height:100% !important;
    max-height:100% !important;
    overflow:hidden !important;
    padding:5px !important;
    gap:5px !important;
}

#rbPosRoot #tishSavedAccountV41 .tish11-content {
    flex:1 1 0 !important;
    min-height:0 !important;
    max-height:none !important;
    overflow:hidden !important;
}

#rbPosRoot #tishSavedAccountV41 .tsa41-head {
    padding:5px 8px !important;
    flex-shrink:0;
}

#rbPosRoot #tishSavedAccountV41 .tsa41-items {
    padding:5px !important;
}

#rbPosRoot #tishSavedAccountV41 .tish271-order {
    gap:4px !important;
    padding:5px !important;
}

#rbPosRoot #tishSavedAccountV41 .tsa41-row {
    padding:4px 2px !important;
}

#rbPosRoot #tishSavedAccountV41 .tsa42-add {
    min-height:28px !important;
    padding:4px 6px !important;
}

#rbPosRoot #tishSavedAccountV41 .tish271-controls {
    gap:4px !important;
}

#rbPosRoot #tishSavedAccountV41 .tish271-controls a {
    padding:5px 4px !important;
}

/* Draft quantity and remove controls */

#rbPosRoot #tishInlineBatchHostV82 {
    padding:7px !important;
    margin:5px 0 !important;
    border-radius:9px !important;
}

#rbPosRoot #tishInlineBatchHostV82 .tish-v123-draft-row {
    display:flex !important;
    align-items:center !important;
    gap:6px !important;
    padding:5px 2px !important;
    min-height:40px !important;
}

#rbPosRoot #tishInlineBatchHostV82 .tish-v123-draft-row button {
    min-width:34px !important;
    width:34px !important;
    height:34px !important;
    padding:0 !important;
    border-radius:8px !important;
    font-size:19px !important;
    font-weight:800 !important;
    touch-action:manipulation;
}

#rbPosRoot #tishInlineBatchHostV82 .tish-v123-plus {
    background:#dcf4e5 !important;
    border:1px solid #bedfc9 !important;
    color:#177a41 !important;
}

#rbPosRoot #tishInlineBatchHostV82 .tish-v123-minus {
    background:#f0f2f5 !important;
    border:1px solid #d8dde4 !important;
    color:#374151 !important;
}

#rbPosRoot #tishInlineBatchHostV82 .tish-v123-remove {
    background:#fff0f1 !important;
    color:#b91c1c !important;
    border:1px solid #efc8cb !important;
    font-size:0 !important;
}

#rbPosRoot #tishInlineBatchHostV82 .tish-v123-remove::before {
    content:'حذف';
    font-size:11px;
}

/* Keep totals and checkout buttons visible */

#rbPosRoot #tishSavedAccountV41 .tish11-footer {
    flex:0 0 auto !important;
    display:grid !important;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:5px !important;
    padding:5px !important;
    box-shadow:none !important;
}

#rbPosRoot #tishSavedAccountV41 .tish11-footer > .tsa41-row {
    display:flex !important;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    gap:2px;
    margin:0 !important;
    padding:5px !important;
    background:#f5f6f8;
    border-radius:7px;
    font-size:11px !important;
}

#rbPosRoot #tishSavedAccountV41 .tish11-footer > .tsa41-row b {
    font-size:15px !important;
}

#rbPosRoot #tishSavedAccountV41 .tish11-footer > :not(.tsa41-row) {
    grid-column:1 / -1;
}

#rbPosRoot #tishSavedAccountV41 .tish26-actions {
    margin:0 !important;
    gap:4px !important;
}

#rbPosRoot #tishSavedAccountV41 .tish-v123-checkout {
    grid-column:1 / -1 !important;
    min-height:38px !important;
    font-size:14px !important;
}

#rbPosRoot #tishSavedAccountV41 .tish-v123-checkout:disabled {
    opacity:.5;
}

/* Pages instead of scrolling */

#rbPosRoot .tish-v123-page-hidden {
    display:none !important;
}

#rbPosRoot .tish-v123-page-nav {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:5px;
    flex:0 0 auto;
}

#rbPosRoot .tish-v123-page-nav[hidden] {
    display:none !important;
}

#rbPosRoot .tish-v123-page-nav button {
    min-height:30px;
    border:1px solid #ddd;
    background:#fff;
    border-radius:6px;
    padding:3px 8px;
}

/* Never clip controls on extremely short displays. */

#rbPosRoot #tishSavedAccountV41.tish-v123-overflow-fallback {
    overflow-y:auto !important;
}

#rbPosRoot #tishSavedAccountV41.tish-v123-overflow-fallback .tish11-content {
    flex:0 0 auto !important;
    overflow:visible !important;
}

</style>




<style>/*TISH-TABLE-STRIP-FIX*/#rbPosRoot #tishPosTableStripV1:not([hidden]){display:flex!important;flex-direction:column!important;align-items:stretch!important;width:100%!important;min-height:auto!important;height:auto!important;max-height:none!important;gap:6px!important;padding:6px 10px!important;overflow:visible!important;flex-shrink:0!important;box-sizing:border-box!important}#rbPosRoot #tishPosTableStripV1 .tpts-head{display:flex!important;flex-direction:row!important;align-items:center!important;justify-content:space-between!important;width:100%!important;min-height:28px!important;gap:8px!important;margin:0!important}#rbPosRoot #tishPosTableStripV1 [data-strip-list],#rbPosRoot #tishPosTableStripV1 .tpts-list{display:flex!important;flex-direction:row!important;flex-wrap:nowrap!important;align-items:stretch!important;width:100%!important;min-width:0!important;min-height:50px!important;height:auto!important;max-height:none!important;gap:6px!important;padding:2px 2px 4px!important;margin:0!important;overflow-x:auto!important;overflow-y:hidden!important;scrollbar-width:thin}#rbPosRoot #tishPosTableStripV1 .tpts-table{flex:1 0 92px!important;min-width:86px!important;width:auto!important;min-height:46px!important;height:auto!important;padding:5px 8px!important;margin:0!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important}#rbPosRoot #tishPosTableStripV1 .tpts-table strong{font-size:13px!important;line-height:1.2!important;white-space:nowrap!important}#rbPosRoot #tishPosTableStripV1 .tpts-table small{font-size:10.5px!important;margin-top:2px!important;white-space:nowrap!important}</style>
<style>/*TISH-EMPTY-CART-FIT-FIX*/#rbPosRoot .rb-order-panel{height:calc(100dvh - 165px)!important;max-height:calc(100dvh - 165px)!important;overflow:hidden!important}#rbPosRoot .rb-cart-empty{padding:4px!important;min-height:0!important;gap:2px!important}#rbPosRoot .rb-cart-empty p,#rbPosRoot .rb-cart-empty small{margin:0!important;font-size:11px!important}#rbPosRoot #rbCartScroll,#rbPosRoot .rb-cart-scroll{min-height:40px!important}#rbPosRoot .rb-order-card .rb-order-summary{padding:1px 4px!important}#rbPosRoot .rb-order-card .rb-order-total,#rbPosRoot .rb-order-card strong{font-size:18px!important;line-height:1.1!important}#rbPosRoot .rb-order-card .rb-order-footer button{min-height:28px!important;padding:2px 6px!important;font-size:12px!important}</style>
<style>/*TISH-FINAL-MASTER-LAYOUT*/html,body{overflow:hidden!important}#rbPosRoot #tishPosTableStripV1:not([hidden]){display:flex!important;flex-direction:row!important;align-items:center!important;gap:8px!important;padding:2px 8px!important;min-height:32px!important}#rbPosRoot #tishPosTableStripV1 .tpts-head{width:auto!important;flex:0 0 auto!important;flex-direction:row!important;align-items:center!important;gap:6px!important;min-height:0!important;font-size:11.5px!important;white-space:nowrap!important}#rbPosRoot #tishPosTableStripV1 [data-strip-list],#rbPosRoot #tishPosTableStripV1 .tpts-list{flex:1 1 0%!important;min-height:28px!important;padding:0!important;gap:5px!important;align-items:center!important}#rbPosRoot #tishPosTableStripV1 .tpts-table{flex:1 0 78px!important;min-width:78px!important;min-height:26px!important;height:26px!important;padding:1px 6px!important;flex-direction:row!important;gap:5px!important;border-radius:6px!important}#rbPosRoot #tishPosTableStripV1 .tpts-table strong{font-size:11.5px!important;line-height:1!important;margin:0!important}#rbPosRoot #tishPosTableStripV1 .tpts-table small{font-size:10px!important;line-height:1!important;margin:0!important}#rbPosRoot .rb-order-panel,#rbPosRoot .rb-products-panel{height:calc(100dvh - 176px)!important;max-height:calc(100dvh - 176px)!important;min-height:0!important;overflow:hidden!important;box-sizing:border-box!important}#rbPosRoot .rb-order-panel{display:flex!important;flex-direction:column!important;gap:3px!important;padding:3px 5px!important}#rbPosRoot .rb-order-top-controls{flex:0 0 auto!important;gap:3px!important;margin:0!important;padding:0!important}#rbPosRoot .rb-order-top-controls .rb-control,#rbPosRoot .rb-order-top-controls .rb-search{min-height:28px!important;height:28px!important;padding:2px 6px!important}#rbPosRoot .rb-order-card{display:flex!important;flex-direction:column!important;flex:1 1 0%!important;min-height:0!important;height:100%!important;overflow:hidden!important;gap:2px!important;padding:4px 6px!important;margin:0!important}#rbPosRoot .rb-order-title-row{padding:0 0 2px!important;margin:0!important;min-height:22px!important}#rbPosRoot #rbCartScroll,#rbPosRoot .rb-cart-scroll{flex:1 1 0%!important;min-height:0!important;overflow-y:auto!important;padding:0!important;margin:0!important}#rbPosRoot .rb-cart-empty{padding:4px!important;min-height:0!important;gap:2px!important}#rbPosRoot .rb-cart-item{display:flex!important;flex-direction:column!important;padding:3px 5px!important;margin-bottom:2px!important;gap:2px!important}#rbPosRoot .rb-cart-item-foot{display:flex!important;flex-direction:row!important;align-items:center!important;justify-content:space-between!important;gap:4px!important;margin-top:2px!important;flex-wrap:nowrap!important}#rbPosRoot .rb-qty-control{display:flex!important;flex-direction:row!important;align-items:center!important;gap:3px!important;flex-shrink:0!important}#rbPosRoot .rb-qty-btn{width:25px!important;height:25px!important;min-width:25px!important;min-height:25px!important;padding:0!important;font-size:15px!important;font-weight:800!important;border-radius:6px!important;display:flex!important;align-items:center!important;justify-content:center!important}#rbPosRoot .rb-qty-btn[data-cart-action="minus"]{background:#fff1f2!important;color:#be123c!important;border:1px solid #fecdd3!important}#rbPosRoot .rb-qty-btn[data-cart-action="plus"]{background:#ecfdf5!important;color:#047857!important;border:1px solid #a7f3d0!important}#rbPosRoot .rb-qty-value{min-width:18px!important;text-align:center!important;font-weight:800!important;font-size:13px!important}#rbPosRoot .rb-add-note{display:flex!important;align-items:center!important;gap:3px!important;padding:2px 6px!important;height:25px!important;min-height:25px!important;font-size:10.5px!important;font-weight:700!important;border-radius:6px!important;background:#f8fafc!important;color:#334155!important;border:1px solid #cbd5e1!important;white-space:nowrap!important;cursor:pointer!important}#rbPosRoot .rb-add-note svg{width:12px!important;height:12px!important;flex-shrink:0!important}#rbPosRoot .rb-order-card .rb-order-actions{padding:2px 0!important;gap:3px!important;flex-shrink:0!important}#rbPosRoot .rb-order-card .rb-order-actions button{min-height:25px!important;padding:2px 4px!important;font-size:11px!important}#rbPosRoot .rb-order-card .rb-order-summary{padding:2px 4px!important;gap:1px!important;flex-shrink:0!important}#rbPosRoot .rb-order-card .rb-order-footer{padding:2px 0 0!important;gap:3px!important;flex-shrink:0!important}#rbPosRoot .rb-order-card .rb-order-footer button{min-height:27px!important;padding:2px 6px!important;font-size:12px!important}#rbPosRoot .rb-products-panel{display:flex!important;flex-direction:column!important;padding:5px 7px!important;gap:4px!important}#rbPosRoot .rb-products-panel .rb-search,#rbPosRoot .rb-products-panel .rb-control{height:30px!important;min-height:30px!important;padding:2px 8px!important;font-size:12px!important}#rbPosRoot .rb-category-tab{padding:3px 8px!important;min-height:26px!important;font-size:11.5px!important}#rbPosRoot #rbProductGrid{grid-template-columns:repeat(6,minmax(0,1fr))!important;gap:5px!important;padding:3px!important;flex:1 1 0%!important;min-height:0!important;overflow-y:auto!important}#rbPosRoot .rb-product-card[data-product-id]{min-height:0!important;border-radius:8px!important}#rbPosRoot .rb-product-card .rb-product-image{height:56px!important;padding:2px!important}#rbPosRoot .rb-product-card .rb-product-info{padding:3px 5px!important;gap:1px!important}#rbPosRoot .rb-product-card .rb-product-name{font-size:12px!important;line-height:1.15!important;min-height:22px!important;margin:0!important}#rbPosRoot .rb-product-card .rb-product-bottom{padding-top:2px!important;margin-top:1px!important}#rbPosRoot .rb-product-card .rb-product-plus{width:28px!important;height:28px!important;border-radius:7px!important}</style>
<style>/*TISH-CARD-QUICK-ACTIONS*/#rbPosRoot .rb-product-card .rb-product-image{position:relative!important}#rbPosRoot .tish-card-qa{position:absolute;top:3px;right:3px;z-index:6;display:none;flex-direction:row;gap:3px}#rbPosRoot .tish-qa-btn{width:24px;height:24px;border-radius:6px;border:1px solid rgba(0,0,0,.15);display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:800;cursor:pointer;padding:0;line-height:1;box-shadow:0 1px 3px rgba(0,0,0,.18)}#rbPosRoot .tish-qa-minus{background:#fff1f2;color:#be123c;border-color:#fda4af}#rbPosRoot .tish-qa-note{background:#ffffff;color:#1e293b;border-color:#cbd5e1;font-size:12px}</style><script>/*TISH-CARD-QUICK-ACTIONS*/(function(){if(window.__tishCardQuickActions)return;window.__tishCardQuickActions=true;function findCartItem(card){var pid=card.getAttribute("data-product-id")||"";var nameEl=card.querySelector(".rb-product-name");var name=nameEl?nameEl.textContent.trim():"";var items=document.querySelectorAll("#rbCartItems .rb-cart-item");for(var i=0;i<items.length;i++){var m=items[i].querySelector("[data-cart-action=\"minus\"]");var k=m?(m.getAttribute("data-id")||""):"";if(pid&&(k===pid||k.indexOf(pid+":")===0||k.indexOf(pid+"-")===0||k.indexOf(pid+"_")===0))return items[i];}if(name){for(var j=0;j<items.length;j++){if(items[j].textContent&&items[j].textContent.indexOf(name)!==-1)return items[j];}}return null;}function syncCards(){var cards=document.querySelectorAll("#rbProductGrid .rb-product-card[data-product-id]");for(var i=0;i<cards.length;i++){var card=cards[i],ci=findCartItem(card),bar=card.querySelector(".tish-card-qa");if(ci){if(!bar){var wrap=card.querySelector(".rb-product-image")||card;bar=document.createElement("div");bar.className="tish-card-qa";bar.innerHTML="<button type=\"button\" class=\"tish-qa-btn tish-qa-minus\" title=\"إنقاص الكمية\">−</button><button type=\"button\" class=\"tish-qa-btn tish-qa-note\" title=\"إضافة ملاحظة\">✎</button>";wrap.appendChild(bar);}bar.style.display="flex";}else if(bar){bar.style.display="none";}}}document.addEventListener("click",function(e){var btn=e.target.closest(".tish-qa-btn");if(!btn)return;e.preventDefault();e.stopPropagation();var card=btn.closest(".rb-product-card[data-product-id]");if(!card)return;var ci=findCartItem(card);if(!ci)return;if(btn.classList.contains("tish-qa-minus")){var m=ci.querySelector("[data-cart-action=\"minus\"]");if(m)m.click();}else if(btn.classList.contains("tish-qa-note")){var nw=ci.querySelector(".rb-item-note-wrap"),nt=ci.querySelector(".rb-add-note");if(nw&&nw.hidden&&nt)nt.click();setTimeout(function(){var inp=ci.querySelector(".rb-item-note");if(inp){ci.scrollIntoView({behavior:"smooth",block:"nearest"});inp.focus();}},60);}},true);var t=null;function sched(){clearTimeout(t);t=setTimeout(syncCards,60);}var obs=new MutationObserver(sched);function init(){var c=document.getElementById("rbCartItems"),g=document.getElementById("rbProductGrid");if(c)obs.observe(c,{childList:true,subtree:true});if(g)obs.observe(g,{childList:true,subtree:false});syncCards();}if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",init);else init();})();</script>
<style>/*TISH-CASHIER-TABLET-FIT*/@media (max-width:1180px){#rbPosRoot .rb-pos-header{padding:4px 8px!important;min-height:42px!important}#rbPosRoot .rb-pos-quickbar{flex-wrap:nowrap!important;overflow-x:auto!important;padding:3px 6px!important;gap:4px!important;scrollbar-width:none!important}#rbPosRoot .rb-pos-quickbar>*{flex-shrink:0!important;white-space:nowrap!important;font-size:11px!important;padding:4px 7px!important}#rbPosRoot .rb-order-panel,#rbPosRoot .rb-products-panel{height:calc(100dvh - 152px)!important;max-height:calc(100dvh - 152px)!important}#rbPosRoot .rb-order-top-controls .rb-control,#rbPosRoot .rb-order-top-controls .rb-search{height:28px!important;min-height:28px!important;padding:0 6px!important;line-height:26px!important;font-size:12px!important}#rbPosRoot .rb-order-card .rb-order-actions button{min-height:24px!important;font-size:10.5px!important;padding:1px 3px!important}#rbPosRoot .rb-order-card .rb-order-footer button{min-height:25px!important;padding:2px 4px!important;font-size:11.5px!important}#rbPosRoot #rbProductGrid{grid-template-columns:repeat(5,minmax(0,1fr))!important;gap:5px!important}#rbPosRoot .rb-product-card .rb-product-image{height:50px!important}#rbPosRoot .rb-product-card .rb-product-name{font-size:11.5px!important;min-height:20px!important}}</style>
<style>/*TISH-CARD-QA-UX*/#rbPosRoot .tish-card-qa{top:5px!important;left:5px!important;right:auto!important;flex-direction:column!important;gap:5px!important}#rbPosRoot .tish-qa-btn{width:22px!important;height:22px!important;border-radius:7px!important;font-size:13px!important;font-weight:800!important;box-shadow:0 1px 3px rgba(0,0,0,.08)!important;transition:all .12s ease!important}#rbPosRoot .tish-qa-btn:active{transform:scale(.92)!important}#rbPosRoot .tish-qa-minus{background:#ffffff!important;color:#e11d48!important;border:1.5px solid #e11d48!important}#rbPosRoot .tish-qa-minus:hover{background:#fff1f2!important}#rbPosRoot .tish-qa-note{background:#ffffff!important;color:#334155!important;border:1.5px solid #cbd5e1!important;font-size:11px!important}#rbPosRoot .tish-qa-note:hover{background:#f8fafc!important;border-color:#94a3b8!important}</style>
<style>/*TISH-HIDE-ORDER-SAVED-BANNER*/#rbPosRoot .rb-pos-flash,#rbPosRoot .rb-alert-success,#rbPosRoot .alert-success{display:none!important}</style><script>/*TISH-HIDE-ORDER-SAVED-BANNER*/(function(){function hideSaved(){try{var els=document.querySelectorAll("#rbPosRoot > div, #rbPosRoot .alert, #rbPosRoot [class*=alert], #rbPosRoot [class*=flash], #rbPosRoot [class*=notice], #rbPosRoot [class*=banner]");for(var i=0;i<els.length;i++){var t=(els[i].textContent||"").trim();if(t.indexOf("تم حفظ الطلب")!==-1&&t.length<200){els[i].style.setProperty("display","none","important");}}}catch(e){}try{if(window.location.search.indexOf("order_created=")!==-1){var u=new URL(window.location.href);u.searchParams.delete("order_created");window.history.replaceState({},"",u.toString());}}catch(e){}}hideSaved();document.addEventListener("DOMContentLoaded",hideSaved);var obs=new MutationObserver(hideSaved);if(document.body)obs.observe(document.body,{childList:true,subtree:true});else document.addEventListener("DOMContentLoaded",function(){obs.observe(document.body,{childList:true,subtree:true});});})();</script>
<style>/*TISH-APPEND-MODAL-FIX*/.tish-append-footer-fix{display:flex!important;flex-wrap:wrap!important;align-items:center!important;justify-content:space-between!important;gap:10px!important}.tish-append-batch-box{flex:1 0 100%!important;width:100%!important;order:-1!important;max-height:210px!important;overflow-y:auto!important;margin:0 0 6px 0!important;padding:10px 12px!important;box-sizing:border-box!important;background:#f8fafc!important;border-color:#e2e8f0!important}.tish-append-footer-fix>button{white-space:nowrap!important;height:42px!important;padding:0 18px!important;flex-shrink:0!important}</style><script>/*TISH-APPEND-MODAL-FIX*/(function(){function fixAppend(){var s=document.querySelectorAll("section");for(var i=0;i<s.length;i++){var st=s[i].querySelector("strong");if(st&&st.textContent.trim()==="الإضافات الجديدة"){s[i].classList.add("tish-append-batch-box");if(s[i].parentElement)s[i].parentElement.classList.add("tish-append-footer-fix");}}}fixAppend();var o=new MutationObserver(fixAppend);if(document.body)o.observe(document.body,{childList:true,subtree:true});else document.addEventListener("DOMContentLoaded",function(){o.observe(document.body,{childList:true,subtree:true});fixAppend();});})();</script>
<style>/*TISH-OPEN-TABLE-CLEAN-UI*/.tish-inline-host-clean{padding:6px 8px!important;gap:4px!important}.tish-inline-host-clean>div{padding:4px 6px!important;margin:2px 0!important;font-size:12.5px!important;border-radius:7px!important}.tish-inline-host-clean small{display:none!important}.tish-inline-expected{padding:6px 2px!important;margin:4px 0!important;font-size:14.5px!important;border-top:1px dashed #cbd5e1!important;color:#861238!important}.tish-inline-save-btn{background:#861238!important;color:#ffffff!important;border:none!important;border-radius:8px!important;min-height:34px!important;padding:5px 10px!important;font-size:12.5px!important;font-weight:700!important}.tish-inline-cancel-btn{background:#f8fafc!important;color:#475569!important;border:1px solid #cbd5e1!important;border-radius:8px!important;min-height:30px!important;padding:4px 10px!important;font-size:12px!important;font-weight:600!important}</style><script>/*TISH-OPEN-TABLE-CLEAN-UI*/(function(){function cleanOpenTable(){var spans=document.querySelectorAll("span");for(var i=0;i<spans.length;i++){if(spans[i].textContent&&spans[i].textContent.trim()==="إجمالي الفاتورة المتوقع"){var exp=spans[i].parentElement;if(exp){exp.classList.add("tish-inline-expected");var host=exp.parentElement;if(host){host.classList.add("tish-inline-host-clean");var btns=host.querySelectorAll("button");for(var b=0;b<btns.length;b++){var txt=(btns[b].textContent||"").trim();if(txt.indexOf("حفظ وإرسال")!==-1)btns[b].classList.add("tish-inline-save-btn");else if(txt.indexOf("إلغاء الأصناف")!==-1)btns[b].classList.add("tish-inline-cancel-btn");}}}}}}cleanOpenTable();var o=new MutationObserver(cleanOpenTable);if(document.body)o.observe(document.body,{childList:true,subtree:true});else document.addEventListener("DOMContentLoaded",function(){o.observe(document.body,{childList:true,subtree:true});cleanOpenTable();});})();</script>
<style>/*TISH-TABLE-PANEL-BRAND-UI*/#rbPosRoot #rbProductGrid .rb-product-card.tish-v12-account-card.tish-v12-saved:not(.tish-v12-new){border:2px solid #15803d!important;background:#ecfdf5!important}#rbPosRoot #rbProductGrid .rb-product-card.tish-v12-account-card.tish-v12-saved:not(.tish-v12-new) .rb-product-info,#rbPosRoot #rbProductGrid .rb-product-card.tish-v12-account-card.tish-v12-saved:not(.tish-v12-new) .rb-product-image{background:#ecfdf5!important}#rbPosRoot #rbProductGrid .rb-product-card.tish-v12-account-card.tish-v12-saved:not(.tish-v12-new) .tish-v12-card-label{background:#15803d!important}#rbPosRoot #rbProductGrid .rb-product-card.tish-v12-account-card.tish-v12-new{border:2px solid #861238!important;background:#fff1f2!important}#rbPosRoot #rbProductGrid .rb-product-card.tish-v12-account-card.tish-v12-new .rb-product-info,#rbPosRoot #rbProductGrid .rb-product-card.tish-v12-account-card.tish-v12-new .rb-product-image{background:#fff1f2!important}#rbPosRoot #rbProductGrid .rb-product-card.tish-v12-account-card.tish-v12-new .tish-v12-card-label{background:#861238!important}#rbPosRoot .rb-order-panel button.tish-brand-pay{background:#861238!important;color:#ffffff!important;border:none!important;border-radius:9px!important;min-height:38px!important;font-weight:800!important;font-size:13px!important;box-shadow:0 2px 6px rgba(134,18,56,.22)!important}#rbPosRoot .rb-order-panel button.tish-brand-pay:disabled{opacity:.55!important}#rbPosRoot .rb-order-panel button.tish-brand-proforma{background:#ffffff!important;color:#861238!important;border:1.5px solid #861238!important;border-radius:9px!important;min-height:34px!important;font-weight:700!important;font-size:12.5px!important;width:100%!important;display:flex!important;align-items:center!important;justify-content:center!important;box-sizing:border-box!important}#rbPosRoot .rb-order-panel button.tish-brand-proforma:hover{background:#fff1f2!important}#rbPosRoot .rb-order-panel button.tish-brand-proforma.tish-proforma-full{grid-column:1 / -1!important}#rbPosRoot .rb-order-panel button.tish-brand-manage{background:#fff1f2!important;color:#861238!important;border:1.5px solid #f5b8c6!important;border-radius:9px!important;min-height:34px!important;font-weight:700!important;font-size:12.5px!important}#rbPosRoot .rb-order-panel button.tish-brand-manage:hover{background:#ffe4e6!important}#rbPosRoot .rb-order-panel button.tish-brand-sub{background:#ffffff!important;color:#1f2937!important;border:1px solid #e5c6ce!important;border-radius:8px!important;min-height:30px!important;font-weight:700!important;font-size:12px!important}#rbPosRoot .rb-order-panel button.tish-brand-sub:hover{background:#fff1f2!important;border-color:#861238!important;color:#861238!important}#rbPosRoot .rb-order-panel .tish-brand-stat{line-height:1.55!important;overflow:visible!important;height:auto!important;min-height:0!important;padding:8px 4px!important}#rbPosRoot .rb-order-panel .tish-brand-stat-lbl{color:#475569!important;font-size:11.5px!important;font-weight:700!important;line-height:1.55!important;opacity:1!important;overflow:visible!important;display:block!important;padding-top:2px!important}#rbPosRoot .rb-order-panel .tish-inline-row-grid{display:grid!important;grid-template-columns:minmax(0,1fr) 104px 62px!important;align-items:center!important;gap:6px!important;flex-wrap:nowrap!important}#rbPosRoot .rb-order-panel .tish-inline-row-grid>.tish-ir-name{grid-column:1!important;min-width:0!important;white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important;text-align:right!important}#rbPosRoot .rb-order-panel .tish-inline-row-grid>.tish-ir-ctrl{grid-column:2!important;display:flex!important;align-items:center!important;justify-content:center!important;gap:4px!important;width:104px!important;flex-shrink:0!important}#rbPosRoot .rb-order-panel .tish-inline-row-grid>.tish-ir-price{grid-column:3!important;text-align:left!important;white-space:nowrap!important;font-weight:700!important}</style><script>/*TISH-TABLE-PANEL-BRAND-UI*/(function(){function styleTablePanel(){var root=document.getElementById("rbPosRoot");if(!root)return;var panel=root.querySelector(".rb-order-panel")||root;var btns=panel.querySelectorAll("button");for(var i=0;i<btns.length;i++){var t=(btns[i].textContent||"").trim();if(t.indexOf("تحصيل الدفع وإغلاق الطاولة")!==-1||t==="إغلاق الطاولة"||t==="إخلاء الطاولة"){btns[i].classList.add("tish-brand-pay");}else if(t==="فاتورة مؤقتة"){btns[i].classList.add("tish-brand-proforma");var parent=btns[i].parentElement,hasPaySibling=false;if(parent){var sibs=parent.querySelectorAll("button");for(var s=0;s<sibs.length;s++){if((sibs[s].textContent||"").trim()==="الدفع"){hasPaySibling=true;break;}}}btns[i].classList.toggle("tish-proforma-full",!hasPaySibling);}else if(t.indexOf("إدارة الحساب")!==-1){btns[i].classList.add("tish-brand-manage");}else if(t==="إدارة الطلب والمدفوعات"||t==="تعديل الأصناف"){btns[i].classList.add("tish-brand-sub");}}var els=panel.querySelectorAll("div,span,small,p,strong,label");for(var j=0;j<els.length;j++){if(els[j].children.length>0)continue;var tx=(els[j].textContent||"").trim();if(tx==="الإجمالي المحفوظ"||tx==="المدفوع"||tx==="المتبقي"){els[j].classList.add("tish-brand-stat-lbl");if(els[j].parentElement)els[j].parentElement.classList.add("tish-brand-stat");}else if(tx==="إجمالي الفاتورة المتوقع"&&els[j].parentElement&&els[j].parentElement.parentElement){var host=els[j].parentElement.parentElement;var rows=host.querySelectorAll("div");for(var r=0;r<rows.length;r++){var rw=rows[r];if(rw.children.length!==3)continue;var rt=rw.textContent||"";if(rt.indexOf("₪")===-1||rt.indexOf("×")===-1||!rw.querySelector("button"))continue;var nc=null,cc=null,pc=null;for(var q=0;q<3;q++){var ch=rw.children[q],ct=ch.textContent||"";if(ch.querySelector("button"))cc=ch;else if(ct.indexOf("₪")!==-1)pc=ch;else if(ct.indexOf("×")!==-1)nc=ch;}if(nc&&cc&&pc){rw.classList.add("tish-inline-row-grid");nc.classList.add("tish-ir-name");cc.classList.add("tish-ir-ctrl");pc.classList.add("tish-ir-price");}}}}}var tm=null;function sched(){clearTimeout(tm);tm=setTimeout(styleTablePanel,60);}var o=new MutationObserver(function(muts){if(window.__tishQuickBarLock)return;sched();});function init(){var root=document.getElementById("rbPosRoot")||document.body;o.observe(root,{childList:true,subtree:true});styleTablePanel();}if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",init);else init();})();</script>


<style>
/* TISH-V126-PROFESSIONAL */

#rbPosRoot {
    --t126-brand: #861238;
    --t126-green: #15803d;
    --t126-text: #1e293b;
    --t126-muted: #64748b;
    --t126-border: #e2e8f0;
    --t126-surface: #f5f6f8;
    --t126-white: #ffffff;
    color: var(--t126-text);
    font-family: inherit;
}

#rbPosRoot *,
#rbPosRoot *::before,
#rbPosRoot *::after {
    box-sizing: border-box;
}

/* HEADER AND NAVIGATION */

#rbPosRoot .rb-pos-header {
    background: #861238 !important;
    box-shadow: none !important;
}

#rbPosRoot .rb-pos-quickbar {
    gap: 5px !important;
    padding: 5px 8px !important;
    flex-wrap: nowrap !important;
    overflow-x: auto !important;
    scrollbar-width: thin;
}

#rbPosRoot .rb-pos-quickbar > * {
    flex-shrink: 0;
    border-radius: 8px !important;
    white-space: nowrap;
}

/* TABLE STRIP */

#rbPosRoot #tishPosTableStripV1:not([hidden]) {
    background: #ffffff !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 10px !important;
    padding: 5px 8px !important;
    gap: 8px !important;
}

#rbPosRoot #tishPosTableStripV1 .tpts-table {
    min-height: 34px !important;
    height: auto !important;
    border-radius: 8px !important;
    box-shadow: none !important;
    background: #edf8f1 !important;
    color: #166534 !important;
    border: 1px solid #b9dfc6 !important;
}

#rbPosRoot #tishPosTableStripV1 .tpts-table.busy {
    background: #fff1f2 !important;
    color: #9f1239 !important;
    border-color: #f0bdc9 !important;
}

#rbPosRoot #tishPosTableStripV1 .tpts-table.review {
    background: #fff7e6 !important;
    color: #92400e !important;
    border-color: #efd59b !important;
}

#rbPosRoot #tishPosTableStripV1 .tpts-table.settled {
    background: #eff6ff !important;
    color: #1d4ed8 !important;
    border-color: #bfdbfe !important;
}

#rbPosRoot #tishPosTableStripV1 .tpts-table.selected {
    background: #861238 !important;
    border: 2px solid #861238 !important;
    color: #ffffff !important;
    padding-inline-start: 23px !important;
}

#rbPosRoot #tishPosTableStripV1 .tpts-table.selected::after {
    top: 50% !important;
    transform: translateY(-50%);
}

/* WORKSPACE */

#rbPosRoot .rb-products-panel,
#rbPosRoot .rb-order-panel {
    background: #f5f6f8 !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 12px !important;
    min-height: 0 !important;
    height: calc(100dvh - 190px) !important;
    max-height: calc(100dvh - 190px) !important;
    overflow: hidden !important;
}

#rbPosRoot .rb-products-panel {
    padding: 7px !important;
    gap: 6px !important;
}

#rbPosRoot .rb-products-panel .rb-search,
#rbPosRoot .rb-products-panel .rb-control {
    background: #ffffff !important;
    border-radius: 8px !important;
    min-height: 34px !important;
    height: 34px !important;
}

#rbPosRoot .rb-category-tab {
    border-radius: 8px !important;
    padding: 5px 9px !important;
    min-height: 30px !important;
    font-weight: 600 !important;
}

/* PRODUCT GRID */

#rbPosRoot #rbProductGrid {
    grid-template-columns:
        repeat(auto-fill,minmax(145px,1fr)) !important;
    gap: 8px !important;
    padding: 4px !important;
    align-content: start !important;
    min-height: 0 !important;
    overflow-y: auto !important;
}

#rbPosRoot #rbProductGrid .rb-product-card[data-product-id] {
    background: #ffffff !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 11px !important;
    box-shadow: none !important;
    min-height: 0 !important;
    height: auto !important;
    transition: none !important;
    overflow: hidden !important;
    touch-action: manipulation;
}

#rbPosRoot #rbProductGrid .rb-product-card .rb-product-image {
    height: 108px !important;
    min-height: 108px !important;
    max-height: none !important;
    padding: 4px !important;
    background: #f8fafc !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
}

#rbPosRoot #rbProductGrid .rb-product-card .rb-product-image img {
    width: 100% !important;
    height: 100% !important;
    max-width: 100% !important;
    max-height: 100% !important;
    object-fit: contain !important;
    object-position: center !important;
}

#rbPosRoot #rbProductGrid .rb-product-card .rb-product-info {
    background: transparent !important;
    padding: 6px 8px !important;
    color: #1e293b !important;
}

#rbPosRoot #rbProductGrid .rb-product-card .rb-product-name {
    font-size: 13px !important;
    font-weight: 700 !important;
    line-height: 1.35 !important;
    min-height: 22px !important;
}

#rbPosRoot #rbProductGrid .rb-product-card .rb-product-plus {
    background: #861238 !important;
    color: #ffffff !important;
    width: 32px !important;
    height: 32px !important;
    border-radius: 8px !important;
}

/* CONSISTENT GREEN SELECTION */

#rbPosRoot #rbProductGrid
.rb-product-card[data-product-id].tish-v12-account-card.tish-v12-new:not(.tish-v12-pending),

#rbPosRoot #rbProductGrid
.rb-product-card[data-product-id].tish-v12-account-card.tish-v12-saved:not(.tish-v12-pending),

#rbPosRoot #rbProductGrid
.rb-product-card[data-product-id]:not(.tish-v12-account-card):has(.rb-product-qty-badge:not([hidden])) {
    background: #ecfdf5 !important;
    border: 2px solid #15803d !important;
    outline: 1px solid #15803d !important;
    outline-offset: -2px !important;
}

#rbPosRoot #rbProductGrid
.rb-product-card.tish-v12-account-card.tish-v12-new:not(.tish-v12-pending) .rb-product-image,

#rbPosRoot #rbProductGrid
.rb-product-card.tish-v12-account-card.tish-v12-saved:not(.tish-v12-pending) .rb-product-image,

#rbPosRoot #rbProductGrid
.rb-product-card.tish-v12-account-card.tish-v12-new:not(.tish-v12-pending) .rb-product-info,

#rbPosRoot #rbProductGrid
.rb-product-card.tish-v12-account-card.tish-v12-saved:not(.tish-v12-pending) .rb-product-info {
    background: #ecfdf5 !important;
    color: #14532d !important;
}

#rbPosRoot #rbProductGrid
.rb-product-card.tish-v12-account-card:not(.tish-v12-pending)
.tish-v12-card-label {
    background: #15803d !important;
    color: white !important;
    border-radius: 50% !important;
    width: 27px !important;
    height: 27px !important;
}

#rbPosRoot #rbProductGrid
.rb-product-card.tish-v12-pending {
    outline: 2px solid #d97706 !important;
}

#rbPosRoot #rbProductGrid
.rb-product-card.tish-v12-pending .tish-v12-card-label {
    background: #a16207 !important;
}

/* TABLE ACCOUNT */

#rbPosRoot .rb-order-panel {
    padding: 5px !important;
    min-height: 0 !important;
}

#rbPosRoot #tishSavedAccountV41.tish11-panel {
    display: flex !important;
    flex-direction: column !important;
    flex: 1 1 0 !important;
    min-height: 0 !important;
    height: 100% !important;
    max-height: 100% !important;
    overflow: hidden !important;
    background: #f5f6f8 !important;
    border: 0 !important;
    border-radius: 10px !important;
    padding: 5px !important;
    gap: 5px !important;
}

#rbPosRoot #tishSavedAccountV41 .tsa41-head {
    flex: 0 0 auto !important;
    background: #861238 !important;
    color: white !important;
    padding: 8px !important;
    border-radius: 9px !important;
}

#rbPosRoot #tishSavedAccountV41 .tsa41-head strong {
    color: #ffffff !important;
    font-size: 14px !important;
}

#rbPosRoot #tishSavedAccountV41 .tsa41-head button {
    background: #ffffff !important;
    color: #861238 !important;
}

#rbPosRoot #tishSavedAccountV41 > small {
    flex: 0 0 auto !important;
    color: #64748b !important;
}

#rbPosRoot .tish126-meta {
    flex: 0 0 auto;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px;
    font-size: 11px;
}

#rbPosRoot .tish126-meta span {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 4px 6px;
    color: #475569;
}

#rbPosRoot .tish126-kitchen {
    color: #92400e !important;
    background: #fff7e6 !important;
}

/* SCROLL ONLY ITEM CONTENT */

#rbPosRoot #tishSavedAccountV41 .tish11-content {
    flex: 1 1 0% !important;
    min-height: 0 !important;
    height: auto !important;
    max-height: none !important;
    overflow-y: auto !important;
    overflow-x: hidden !important;
    overscroll-behavior: contain;
    scrollbar-width: thin;
    padding: 2px !important;
}

#rbPosRoot #tishSavedAccountV41 .tsa41-items {
    background: #ffffff !important;
    border: 1px solid #dce6df !important;
    border-radius: 9px !important;
    padding: 6px !important;
}

#rbPosRoot #tishSavedAccountV41 .tsa51-section-title {
    color: #166534 !important;
    background: #edf8f1 !important;
    border-radius: 6px !important;
    padding: 6px !important;
    font-size: 13px !important;
    font-weight: 800 !important;
}

#rbPosRoot #tishSavedAccountV41 .tsa41-items .tsa41-row {
    background: #ffffff !important;
    color: #1e293b !important;
    border-bottom: 1px solid #edf0f3 !important;
    min-height: 34px !important;
    padding: 5px !important;
    font-size: 12px !important;
}

/* DRAFT ITEMS */

#rbPosRoot #tishInlineBatchHostV82:not([hidden]) {
    background: #fffbeb !important;
    border: 1px solid #e9d8a6 !important;
    border-radius: 9px !important;
    padding: 6px !important;
    margin: 6px 0 !important;
}

#rbPosRoot #tishInlineBatchHostV82[hidden] {
    display: none !important;
}

#rbPosRoot #tishInlineBatchHostV82 .tish-v123-draft-row {
    background: #ffffff !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 8px !important;
    padding: 5px !important;
    min-height: 38px !important;
    gap: 4px !important;
}

#rbPosRoot #tishInlineBatchHostV82 .tish-v123-draft-row button {
    width: 30px !important;
    min-width: 30px !important;
    height: 30px !important;
    min-height: 30px !important;
    border-radius: 7px !important;
}

#rbPosRoot #tishInlineBatchHostV82 .tish-inline-save-btn {
    background: #15803d !important;
    color: #ffffff !important;
    border: 0 !important;
    min-height: 36px !important;
    font-weight: 800 !important;
}

#rbPosRoot #tishInlineBatchHostV82 .tish-inline-cancel-btn {
    background: #ffffff !important;
    color: #64748b !important;
}

/* FIXED TOTALS AND PAYMENT */

#rbPosRoot #tishSavedAccountV41 .tish11-footer {
    flex: 0 0 auto !important;
    display: grid !important;
    grid-template-columns: repeat(3,minmax(0,1fr)) !important;
    background: #ffffff !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 9px !important;
    gap: 4px !important;
    padding: 5px !important;
    margin: 0 !important;
    max-height: none !important;
    box-shadow: none !important;
}

#rbPosRoot #tishSavedAccountV41
.tish11-footer > .tsa41-row {
    display: flex !important;
    flex-direction: column !important;
    justify-content: center !important;
    align-items: center !important;
    background: #f5f6f8 !important;
    padding: 4px !important;
    margin: 0 !important;
    border: 0 !important;
    border-radius: 7px !important;
    min-width: 0 !important;
    font-size: 11px !important;
}

#rbPosRoot #tishSavedAccountV41
.tish11-footer > .tsa41-row b {
    font-size: 16px !important;
    line-height: 1.3 !important;
}

#rbPosRoot #tishSavedAccountV41
.tish11-footer > .tsa41-row:nth-child(3) {
    background: #fff1f2 !important;
    color: #861238 !important;
}

#rbPosRoot #tishSavedAccountV41[data-payment-state="settled"]
.tish11-footer > .tsa41-row:nth-child(3) {
    background: #ecfdf5 !important;
    color: #166534 !important;
}

#rbPosRoot #tishSavedAccountV41
.tish11-footer > :not(.tsa41-row) {
    grid-column: 1 / -1 !important;
}

#rbPosRoot #tishSavedAccountV41 .tish11-footer button {
    min-height: 30px !important;
    padding: 4px 7px !important;
    border-radius: 7px !important;
    font-size: 12px !important;
    font-weight: 700 !important;
}

#rbPosRoot #tishSavedAccountV41 .tish-v123-checkout {
    background: #861238 !important;
    color: #ffffff !important;
    min-height: 38px !important;
    font-size: 13px !important;
    font-weight: 800 !important;
    box-shadow: none !important;
}

#rbPosRoot #tishSavedAccountV41 .tish-v123-checkout:disabled {
    opacity: .5 !important;
}

#rbPosRoot #tishSavedAccountV41 .tish126-actions {
    gap: 4px !important;
    margin: 0 !important;
}

/* KEYBOARD ACCESSIBILITY */

#rbPosRoot button:focus-visible,
#rbPosRoot a:focus-visible {
    outline: 2px solid #2563eb !important;
    outline-offset: 2px !important;
}

/* TABLETS AND SHORT CASHIER DISPLAYS */

@media (max-width: 1180px) {

    #rbPosRoot #rbProductGrid {
        grid-template-columns:
            repeat(auto-fill,minmax(120px,1fr)) !important;
        gap: 6px !important;
    }

    #rbPosRoot #rbProductGrid
    .rb-product-card .rb-product-image {
        height: 88px !important;
        min-height: 88px !important;
    }

    #rbPosRoot .rb-products-panel,
    #rbPosRoot .rb-order-panel {
        height: calc(100dvh - 165px) !important;
        max-height: calc(100dvh - 165px) !important;
    }
}

@media (max-height: 680px) {

    #rbPosRoot #rbProductGrid
    .rb-product-card .rb-product-image {
        height: 76px !important;
        min-height: 76px !important;
    }

    #rbPosRoot #tishSavedAccountV41 .tsa41-head {
        padding: 4px 6px !important;
    }

    #rbPosRoot .tish126-meta span {
        padding: 2px 4px !important;
        font-size: 10px !important;
    }

    #rbPosRoot #tishSavedAccountV41 .tish11-footer {
        gap: 3px !important;
        padding: 3px !important;
    }

    #rbPosRoot #tishSavedAccountV41
    .tish11-footer button {
        min-height: 27px !important;
    }
}

/* Extremely small screens: keep controls reachable. */

@media (max-width: 700px), (max-height: 450px) {

    html:has(#rbPosRoot),
    body:has(#rbPosRoot) {
        overflow-y: auto !important;
    }

    #rbPosRoot .rb-products-panel,
    #rbPosRoot .rb-order-panel {
        height: auto !important;
        max-height: none !important;
        overflow: visible !important;
    }

    #rbPosRoot #tishSavedAccountV41.tish11-panel {
        height: auto !important;
        max-height: none !important;
        overflow: visible !important;
    }

    #rbPosRoot #tishSavedAccountV41 .tish11-content {
        flex: 0 0 auto !important;
        max-height: 45dvh !important;
    }
}

</style>



<style>
/* TISH-V126-CARD-ACTIONS-UI */

#rbPosRoot #rbProductGrid .rb-product-image{
    position:relative!important;
}

#rbPosRoot .tish126-card-actions{
    position:absolute;
    top:5px;
    left:5px;
    display:flex;
    flex-direction:column;
    gap:5px;
    z-index:12;
}

#rbPosRoot .tish126-card-action{
    width:27px;
    height:27px;
    display:flex;
    align-items:center;
    justify-content:center;
    background:#fff;
    border:1px solid #cbd5e1;
    border-radius:7px;
    font-weight:800;
    cursor:pointer;
    color:#334155;
}

#rbPosRoot .tish126-minus{
    color:#be123c;
    border-color:#fda4af;
}

#rbPosRoot
.rb-product-card.tish-v12-account-card
.tish-card-qa{
    display:none!important;
}

#rbPosRoot #rbProductGrid
.rb-product-card.tish-v12-account-card.tish-v12-new:not(.tish-v12-pending)
.tish-v12-card-label{
    background:#15803d!important;
    color:#fff!important;
}

#rbPosRoot #rbProductGrid
.rb-product-card.tish-v12-account-card.tish-v12-new:not(.tish-v12-pending)
.rb-product-image,

#rbPosRoot #rbProductGrid
.rb-product-card.tish-v12-account-card.tish-v12-new:not(.tish-v12-pending)
.rb-product-info{
    background:#ecfdf5!important;
}

#rbPosRoot #rbProductGrid.rb-compact-view
.rb-product-card .rb-product-image{
    display:none!important;
}

</style>


<style>
/* TISH-V126-FIXED-SAVE */

#rbPosRoot .tish126-fixed-save:not([hidden]){
    display:flex!important;
    flex:0 0 auto!important;
    gap:5px;
    padding:5px;
    background:#fff;
    border:1px solid #e2e8f0;
    border-radius:9px;
}

#rbPosRoot .tish126-fixed-save[hidden]{
    display:none!important;
}

#rbPosRoot .tish126-original-save{
    display:none!important;
}

#rbPosRoot .tish126-save{
    flex:1;
    min-height:36px;
    border:0;
    border-radius:7px;
    background:#15803d;
    color:#fff;
    font-weight:800;
    font-size:12px;
}

#rbPosRoot .tish126-discard{
    border:1px solid #fecaca;
    border-radius:7px;
    background:#fff;
    color:#b91c1c;
    padding:5px;
    font-size:11px;
}

#rbPosRoot .tish126-fixed-save button:disabled{
    opacity:.5;
    cursor:not-allowed;
}
</style>

<style>
/* TISH-V127-PRODUCT-ACTIONS */

#rbPosRoot #rbProductGrid
.rb-product-card .tish-card-qa,

#rbPosRoot #rbProductGrid
.rb-product-card .tish126-card-actions{
    position:absolute!important;
    top:5px!important;
    left:5px!important;
    right:auto!important;
    flex-direction:row!important;
    gap:4px!important;
    z-index:12!important;
}

#rbPosRoot #rbProductGrid
.rb-product-card .tish-qa-btn,

#rbPosRoot #rbProductGrid
.rb-product-card .tish126-card-action{
    width:30px!important;
    height:30px!important;
    border-radius:9px!important;
    background:#fff!important;
    box-shadow:0 2px 5px #00000018!important;
    font-size:16px!important;
    font-weight:800!important;
}

#rbPosRoot #rbProductGrid
.rb-product-card .tish-qa-minus,

#rbPosRoot #rbProductGrid
.rb-product-card .tish126-minus{
    color:#e11d48!important;
    border:1px solid #fda4af!important;
}

#rbPosRoot #rbProductGrid
.rb-product-card .tish-qa-note,

#rbPosRoot #rbProductGrid
.rb-product-card .tish126-note{
    color:#334155!important;
    border:1px solid #cbd5e1!important;
}

#rbPosRoot #rbProductGrid
.rb-product-card .tish-qa-btn:active,

#rbPosRoot #rbProductGrid
.rb-product-card .tish126-card-action:active{
    transform:scale(.92);
}

#rbPosRoot #rbProductGrid
.rb-product-card.tish-v12-account-card
.tish-card-qa{
    display:none!important;
}

#rbPosRoot #rbProductGrid
.rb-product-card .tish-v12-card-label{
    top:5px!important;
    right:5px!important;
    left:auto!important;
}

#rbPosRoot #rbProductGrid
.rb-product-card.tish-v12-new:not(.tish-v12-pending),

#rbPosRoot #rbProductGrid
.rb-product-card:has(.rb-product-qty-badge:not([hidden])){
    border-color:#15803d!important;
    background:#ecfdf5!important;
}

</style>

<style>
/* TISH-V129-UI */

#rbPosRoot .tish-v129-actions {
    display:grid !important;
    grid-template-columns:repeat(2,minmax(0,1fr)) !important;
    gap:5px !important;
    width:100% !important;
    align-items:stretch !important;
}

#rbPosRoot .tish-v129-actions > button {
    min-height:34px !important;
    padding:7px 8px !important;
    border-radius:7px !important;
    font-size:12px !important;
    font-weight:700 !important;
    margin:0 !important;
    line-height:1.3 !important;
    box-shadow:none !important;
}

#rbPosRoot .tish-v129-actions > .tish-v129-primary {
    grid-column:1 / -1 !important;
    min-height:39px !important;
    background:#861238 !important;
    color:#fff !important;
    border:1px solid #861238 !important;
}

#rbPosRoot .tish-v129-actions > .tish-v129-cancel {
    grid-column:auto !important;
    background:#fff !important;
    color:#b91c1c !important;
    border:1px solid #b91c1c !important;
}

#rbPosRoot .tish-v129-actions > .tish-v129-close {
    grid-column:auto !important;
    background:#fff !important;
    color:#861238 !important;
    border:1px solid #861238 !important;
}

#rbPosRoot .tish-v129-actions > .tish-v129-close:disabled {
    background:#f1f5f9 !important;
    color:#94a3b8 !important;
    border-color:#cbd5e1 !important;
    opacity:1 !important;
}

#rbPosRoot .tish-v129-add {
    grid-column:1 / -1 !important;
    background:#168044 !important;
    border:1px solid #168044 !important;
    color:#fff !important;
    min-height:36px !important;
    padding:7px 10px !important;
    border-radius:7px !important;
    font-size:12px !important;
    font-weight:700 !important;
    margin-bottom:3px !important;
}

#rbPosRoot .tish-v129-actions > button:not(:disabled):hover,
#rbPosRoot .tish-v129-add:not(:disabled):hover {
    filter:brightness(.94);
}

#rbPosRoot .tish-v129-actions > button:focus-visible,
#rbPosRoot .tish-v129-add:focus-visible {
    outline:2px solid #64748b;
    outline-offset:2px;
}

#rbPosRoot .tish-v129-actions > div {
    grid-column:1 / -1 !important;
}

@media(max-width:900px) {
    #rbPosRoot .tish-v129-actions > button {
        min-height:32px !important;
        font-size:11px !important;
        padding:5px !important;
    }
}
</style>

<style>
/* TISH-V130-INLINE-CANCEL */

.tish130-dialog {
    width:min(480px,calc(100vw - 24px));
    max-height:90vh;
    max-height:90dvh;
    padding:0;
    border:1px solid #e2e8f0;
    border-radius:12px;
    background:#fff;
    color:#172033;
    font-family:inherit;
    box-shadow:0 20px 65px #0004;
    overflow:auto;
}

.tish130-dialog::backdrop {
    background:rgba(15,23,42,.58);
}

.tish130-header {
    position:sticky;
    top:0;
    z-index:2;
    background:#861238;
    color:#fff;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:12px 16px;
    font-size:16px;
}

.tish130-exit {
    background:transparent;
    color:#fff;
    border:0;
    font-size:25px;
    cursor:pointer;
}

.tish130-body {
    padding:14px;
    display:grid;
    gap:9px;
    font-size:13px;
}

.tish130-body label {
    display:block;
    font-weight:700;
    margin:5px 0;
}

.tish130-body select,
.tish130-body textarea {
    box-sizing:border-box;
    width:100%;
    padding:9px;
    border:1px solid #cbd5e1;
    border-radius:7px;
    background:#fff;
    color:#172033;
    font:inherit;
}

.tish130-number {
    color:#64748b;
    padding:5px 0;
}

.tish130-item {
    display:flex;
    justify-content:space-between;
    gap:8px;
    padding:8px;
    border-bottom:1px solid #e2e8f0;
}

.tish130-total {
    background:#fff1f2;
    color:#861238;
    border-radius:7px;
    padding:10px;
    margin-top:6px;
    font-size:15px;
    font-weight:800;
}

.tish130-split {
    padding:9px;
    margin-top:8px;
    background:#f8fafc;
    border:1px solid #e2e8f0;
    border-radius:7px;
}

.tish130-dialog [hidden] {
    display:none !important;
}

.tish130-departure {
    display:flex !important;
    align-items:center;
    gap:8px;
    background:#f8fafc;
    padding:10px;
    border-radius:7px;
    cursor:pointer;
}

.tish130-departure input {
    width:17px;
    height:17px;
    accent-color:#861238;
}

.tish130-error {
    color:#b91c1c;
    white-space:pre-wrap;
    font-weight:600;
}

.tish130-error:empty {
    display:none;
}

.tish130-footer {
    position:sticky;
    bottom:0;
    background:#fff;
    padding:10px 14px;
    display:grid;
    grid-template-columns:1fr 2fr;
    gap:8px;
    border-top:1px solid #e2e8f0;
}

.tish130-footer button {
    padding:10px;
    min-height:40px;
    border-radius:7px;
    font:inherit;
    font-weight:700;
    cursor:pointer;
}

.tish130-back {
    background:#fff;
    color:#334155;
    border:1px solid #cbd5e1;
}

.tish130-submit {
    background:#b91c1c;
    color:#fff;
    border:1px solid #b91c1c;
}

.tish130-footer button:disabled {
    opacity:.5;
    cursor:not-allowed;
}
</style>


<style>
/* TISH-HOSPITALITY-UI-POLISH-V1 */

#rbPosRoot #tishSavedAccountV41 button.tish-hospitality-action {
    background: #eaf6ef !important;
    color: #17643b !important;
    border: 1px solid #a8d5b9 !important;
    border-radius: 7px !important;
    min-height: 32px !important;
    padding: 5px 10px !important;
    font-size: 12px !important;
    font-weight: 700 !important;
    line-height: 1.4 !important;
    box-shadow: none !important;
    transition: background-color .15s ease,
                border-color .15s ease;
}

#rbPosRoot #tishSavedAccountV41 button.tish-hospitality-action:not(:disabled):hover {
    background: #d6efdf !important;
    border-color: #6eb98b !important;
    color: #104d2c !important;
}

#rbPosRoot #tishSavedAccountV41 button.tish-hospitality-action:focus-visible {
    outline: 2px solid #168044 !important;
    outline-offset: 2px !important;
}

#rbPosRoot #tishSavedAccountV41 button.tish-hospitality-action:disabled {
    background: #f1f3f5 !important;
    color: #64748b !important;
    border-color: #d5dbe1 !important;
    opacity: .75 !important;
    cursor: not-allowed !important;
}

#rbPosRoot #tishSavedAccountV41 button.tish-hospitality-item {
    min-height: 28px !important;
    font-size: 11.5px !important;
    padding: 3px 9px !important;
    margin-bottom: 5px !important;
}

#rbPosRoot #tishSavedAccountV41 .tish11-footer button {
    border-radius: 7px !important;
    font-weight: 700 !important;
}

</style>

<style>
/* TISH-CANCEL-LAYOUT-V2 */

dialog.tish130-dialog[open] {
    position: fixed !important;
    inset: 0 !important;
    margin: auto !important;
    transform: none !important;
    display: flex !important;
    flex-direction: column !important;
    width: min(620px, calc(100vw - 24px)) !important;
    max-width: calc(100vw - 24px) !important;
    height: fit-content !important;
    min-height: 0 !important;
    max-height: calc(100vh - 24px) !important;
    max-height: calc(100dvh - 24px) !important;
    padding: 0 !important;
    overflow: hidden !important;
    box-sizing: border-box !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 12px !important;
    background: #fff !important;
    color: #1e293b !important;
    box-shadow: 0 20px 65px rgba(15,23,42,.25) !important;
    font-size: 13px !important;
}

dialog.tish130-dialog::backdrop {
    background: rgba(15,23,42,.55) !important;
}

.tish130-dialog > .tish130-header {
    flex: 0 0 auto !important;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 12px !important;
    padding: 10px 16px !important;
    background: #8e123b !important;
    color: #fff !important;
}

.tish130-dialog .tish130-header strong {
    font-size: 15px !important;
    line-height: 1.5 !important;
}

.tish130-dialog .tish130-exit {
    width: 32px !important;
    height: 32px !important;
    flex-shrink: 0 !important;
    border: 1px solid rgba(255,255,255,.4) !important;
    border-radius: 7px !important;
    background: transparent !important;
    color: #fff !important;
    cursor: pointer;
}

.tish130-dialog > .tish130-body {
    flex: 1 1 auto !important;
    min-height: 0 !important;
    max-height: none !important;
    overflow-y: auto !important;
    overflow-x: hidden !important;
    overscroll-behavior: contain;
    scrollbar-width: thin;
    padding: 12px 16px !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 8px !important;
}

.tish130-dialog > .tish130-body > * {
    flex-shrink: 0 !important;
    min-width: 0 !important;
}

.tish130-dialog .tish130-body form {
    display: flex !important;
    flex-direction: column !important;
    gap: 7px !important;
    margin: 0 !important;
}

.tish130-dialog .tish130-body label {
    font-size: 12px !important;
    font-weight: 600 !important;
    margin: 0 !important;
    line-height: 1.6 !important;
}

.tish130-dialog select,
.tish130-dialog textarea {
    box-sizing: border-box !important;
    width: 100% !important;
    min-width: 0 !important;
    max-width: 100% !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 7px !important;
    padding: 8px 10px !important;
    background: #fff !important;
    color: #1e293b !important;
    font-size: 13px !important;
    margin: 0 !important;
}

.tish130-dialog select {
    min-height: 36px !important;
}

.tish130-dialog textarea {
    height: 60px !important;
    min-height: 48px !important;
    max-height: 140px !important;
    resize: vertical !important;
}

.tish130-dialog .tish130-item {
    display: flex !important;
    justify-content: space-between !important;
    align-items: center !important;
    gap: 10px !important;
    padding: 6px 9px !important;
    background: #f8fafc !important;
    border-bottom: 1px solid #e2e8f0 !important;
}

.tish130-dialog .tish130-number,
.tish130-dialog .tish130-total {
    padding: 7px 9px !important;
    font-weight: 700 !important;
    background: #f1f5f9 !important;
}

.tish130-dialog .tish130-split:not([hidden]) {
    display: grid !important;
    grid-template-columns: minmax(0,1fr);
    gap: 6px !important;
    padding: 10px !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 8px !important;
    background: #f8fafc !important;
}

.tish130-dialog .tish130-split[hidden] {
    display: none !important;
}

.tish130-dialog .tish130-split label {
    margin-top: 5px !important;
    color: #334155 !important;
}

.tish130-dialog .tish130-departure {
    display: flex !important;
    align-items: center !important;
    gap: 8px !important;
    padding: 9px !important;
    background: #f8fafc !important;
    border-radius: 7px !important;
}

.tish130-dialog .tish130-error {
    color: #b91c1c !important;
    white-space: pre-wrap !important;
    overflow-wrap: anywhere !important;
}

.tish130-dialog .tish130-error:empty {
    display: none !important;
}

.tish130-dialog > .tish130-footer {
    position: static !important;
    flex: 0 0 auto !important;
    display: grid !important;
    grid-template-columns: minmax(80px,1fr) minmax(0,2fr) !important;
    align-items: stretch !important;
    gap: 10px !important;
    padding: 12px 16px !important;
    background: #fff !important;
    border-top: 1px solid #e2e8f0 !important;
    box-shadow: 0 -4px 12px rgba(15,23,42,.05) !important;
}

.tish130-dialog .tish130-footer button {
    width: 100% !important;
    min-width: 0 !important;
    min-height: 42px !important;
    padding: 9px 12px !important;
    border-radius: 8px !important;
    font-size: 13px !important;
    font-weight: 700 !important;
    white-space: normal !important;
    cursor: pointer;
}

.tish130-dialog .tish130-back {
    background: #fff !important;
    color: #334155 !important;
    border: 1px solid #cbd5e1 !important;
}

.tish130-dialog .tish130-submit {
    background: #8e123b !important;
    color: #fff !important;
    border: 1px solid #8e123b !important;
}

.tish130-dialog .tish130-submit:not(:disabled):hover {
    background: #72102f !important;
}

.tish130-dialog button:disabled {
    opacity: .5 !important;
    cursor: not-allowed !important;
}

.tish130-dialog :focus-visible {
    outline: 2px solid #a94768 !important;
    outline-offset: 2px;
}

@media (max-width: 480px), (max-height: 550px) {
    .tish130-dialog > .tish130-body {
        padding: 8px 12px !important;
    }

    .tish130-dialog > .tish130-header,
    .tish130-dialog > .tish130-footer {
        padding: 8px 12px !important;
    }
}
</style>
