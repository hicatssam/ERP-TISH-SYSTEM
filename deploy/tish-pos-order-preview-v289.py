#!/usr/bin/env python3
"""TISH V28.9 - authorized read-only POS order detail dialog."""
import argparse, re, shutil, subprocess, tempfile
from pathlib import Path
from datetime import datetime

CTRL=Path('app/Http/Controllers/Sales/OrderController.php')
POS=Path('resources/views/restaurant/pos/index.blade.php')
PREVIEW=Path('resources/views/sales/orders/partials/pos-preview.blade.php')
MODAL=Path('resources/views/restaurant/pos/partials/order-preview.blade.php')
MARKER='TISH-POS-ORDER-PREVIEW-V289'
PREVIEW_TEXT="<div data-tish-order-preview dir=\"rtl\">\n    @php\n        $previewLabel = static function ($value) {\n            if (is_object($value) && method_exists($value, 'label')) return $value->label();\n            return $value instanceof \\BackedEnum ? $value->value : ($value ?: '—');\n        };\n        $previewMoney = static fn ($amount) => '₪' . number_format((float) $amount, 2);\n    @endphp\n    <div class=\"topv-head\">\n        <div><small>رقم الطلب</small><h2 dir=\"ltr\">{{ $order->order_number }}</h2></div>\n        <div class=\"topv-status\"><span>{{ $previewLabel($order->status) }}</span><span>{{ $previewLabel($order->payment_status) }}</span></div>\n    </div>\n    <div class=\"topv-meta\">\n        <div><small>العميل</small><strong>{{ $order->customer?->name ?: ($order->guest_name ?: 'عميل نقدي') }}</strong></div>\n        <div><small>الفرع</small><strong>{{ $order->location?->name ?? '—' }}</strong></div>\n        <div><small>نوع الخدمة</small><strong>{{ $previewLabel($order->restaurant_service_type) }}</strong></div>\n        @if($order->restaurantTable)\n            <div><small>الطاولة</small><strong>{{ $order->restaurantTable->displayName() }}</strong></div>\n        @endif\n        @if($order->invoice)\n            <div><small>الفاتورة</small><strong>{{ $order->invoice->invoice_number }}</strong></div>\n        @endif\n        @if($order->salesChannel)\n            <div><small>قناة البيع</small><strong>{{ $order->salesChannel->name }}</strong></div>\n        @endif\n    </div>\n    @if(filled($order->notes))\n        <div class=\"topv-note\"><strong>ملاحظات الطلب</strong><div>{{ $order->notes }}</div></div>\n    @endif\n    <h3>أصناف الطلب</h3>\n    <div class=\"topv-table-wrap\">\n        <table class=\"topv-table\">\n            <thead><tr><th>الصنف</th><th>الكمية</th><th>سعر الوحدة</th><th>الإجمالي</th></tr></thead>\n            <tbody>\n            @forelse($order->items as $item)\n                <tr>\n                    <td><strong>{{ $item->product_name ?: ($item->product?->name_ar ?: ($item->product?->name ?: 'صنف')) }}</strong>\n                        @if(filled($item->variant_name_snapshot))<small>{{ $item->variant_name_snapshot }}</small>@endif\n                        @if(filled($item->kitchen_notes))<small>{{ $item->kitchen_notes }}</small>@endif\n                        @if((float)$item->discount_amount > 0)<small>خصم الصنف: <bdi>{{ $previewMoney($item->discount_amount) }}</bdi></small>@endif\n                    </td>\n                    <td><bdi>{{ rtrim(rtrim(number_format((float)$item->quantity,3,'.',''),'0'),'.') }}</bdi></td>\n                    <td><bdi>{{ $previewMoney($item->unit_price) }}</bdi></td>\n                    <td><bdi>{{ $previewMoney($item->line_total) }}</bdi></td>\n                </tr>\n            @empty\n                <tr><td colspan=\"4\">لا توجد أصناف.</td></tr>\n            @endforelse\n            </tbody>\n        </table>\n    </div>\n    <div class=\"topv-totals\">\n        <div><span>المجموع الفرعي</span><bdi>{{ $previewMoney($order->subtotal) }}</bdi></div>\n        <div class=\"topv-discount\"><span>خصم الطلب</span><bdi>{{ $previewMoney($order->discount_amount) }}</bdi></div>\n        @if((float)($order->channel_discount_amount ?? 0) != 0)\n            <div class=\"topv-discount\"><span>خصم قناة البيع</span><bdi>{{ $previewMoney($order->channel_discount_amount) }}</bdi></div>\n        @endif\n        @if((float)($order->delivery_fee ?? 0) != 0)\n            <div><span>رسوم التوصيل</span><bdi>{{ $previewMoney($order->delivery_fee) }}</bdi></div>\n        @endif\n        @if((float)$order->tax_amount != 0)\n            <div><span>الضريبة</span><bdi>{{ $previewMoney($order->tax_amount) }}</bdi></div>\n        @endif\n        <div class=\"topv-final\"><strong>الإجمالي النهائي</strong><strong><bdi>{{ $previewMoney($order->total_amount) }}</bdi></strong></div>\n        @if($order->invoice)\n            <div><span>المدفوع حسب الفاتورة</span><bdi>{{ $previewMoney($order->invoice->paid_amount) }}</bdi></div>\n            <div><span>المتبقي حسب الفاتورة</span><bdi>{{ $previewMoney($order->invoice->remaining_amount) }}</bdi></div>\n        @endif\n    </div>\n    <h3>الدفعات المسجلة</h3>\n    <div class=\"topv-table-wrap\"><table class=\"topv-table\">\n        <thead><tr><th>طريقة الدفع</th><th>المبلغ المسجل</th><th>الحالة</th></tr></thead>\n        <tbody>\n        @forelse($order->payments as $payment)\n            <tr><td>{{ $payment->paymentMethod?->name_ar ?: ($payment->paymentMethod?->name ?: '—') }}</td>\n                <td><bdi>{{ $previewMoney($payment->amount) }}</bdi></td><td>{{ $previewLabel($payment->status) }}</td></tr>\n        @empty\n            <tr><td colspan=\"3\">لا توجد دفعات مسجلة.</td></tr>\n        @endforelse\n        </tbody>\n    </table></div>\n    @if($order->kitchenTickets->isNotEmpty())\n        <h3>حالة المطبخ</h3>\n        <div class=\"topv-meta\">\n            @foreach($order->kitchenTickets as $ticket)\n                <div><small>{{ $ticket->station?->name ?? 'المطبخ' }}</small><strong>{{ $previewLabel($ticket->status) }}</strong></div>\n            @endforeach\n        </div>\n    @endif\n</div>\n"
MODAL_TEXT="{{-- TISH-POS-ORDER-PREVIEW-V289 --}}\n<style>\n#tishPosOrderPreview{box-sizing:border-box;width:min(860px,calc(100vw - 24px));max-height:min(90dvh,900px);padding:0;border:1px solid #d8dce2;border-radius:18px;background:var(--rb-surface,#fff);color:var(--rb-text,#17202a);box-shadow:0 18px 80px #0005;overflow:hidden;direction:rtl}\n#tishPosOrderPreview::backdrop{background:#11182799}\n#tishPosOrderPreview:not([open]){display:none!important}\n#tishPosOrderPreview[open]{display:flex;flex-direction:column}\n#tishPosOrderPreview *{box-sizing:border-box}\n#tishPosOrderPreview .topv-bar,#tishPosOrderPreview .topv-footer{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:13px 18px;background:var(--rb-surface,#fff);border-bottom:1px solid var(--rb-border,#e5e7eb);flex:none}\n#tishPosOrderPreview .topv-footer{border-top:1px solid var(--rb-border,#e5e7eb);border-bottom:0;flex-wrap:wrap}\n#tishPosOrderPreview .topv-body{overflow:auto;overscroll-behavior:contain;padding:18px;min-height:0}\n#tishPosOrderPreview .topv-btn{border:1px solid var(--rb-border,#d8dce2);border-radius:9px;padding:9px 14px;font:inherit;font-weight:700;background:transparent;color:inherit;text-decoration:none;cursor:pointer}\n#tishPosOrderPreview .topv-primary{background:#98143c;color:white;border-color:#98143c}\n#tishPosOrderPreview h2{font-size:1.2rem;margin:3px 0}#tishPosOrderPreview h3{font-size:.95rem;margin:18px 0 9px}\n#tishPosOrderPreview .topv-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}\n#tishPosOrderPreview .topv-status{display:flex;gap:6px;flex-wrap:wrap}\n#tishPosOrderPreview .topv-status span{border:1px solid var(--rb-border,#d8dce2);border-radius:20px;padding:5px 10px;font-size:.78rem;font-weight:700}\n#tishPosOrderPreview .topv-meta{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px;margin-top:12px}\n#tishPosOrderPreview .topv-meta>div,#tishPosOrderPreview .topv-note{border:1px solid var(--rb-border,#e5e7eb);border-radius:10px;padding:10px;overflow-wrap:anywhere}\n#tishPosOrderPreview .topv-note{margin-top:10px;white-space:pre-wrap}\n#tishPosOrderPreview small{display:block;opacity:.8;font-size:.76rem;line-height:1.6}\n#tishPosOrderPreview .topv-table-wrap{overflow:auto;border:1px solid var(--rb-border,#e5e7eb);border-radius:10px}\n#tishPosOrderPreview .topv-table{border-collapse:collapse;width:100%;font-size:.83rem}\n#tishPosOrderPreview .topv-table th,#tishPosOrderPreview .topv-table td{padding:10px;text-align:start;border-bottom:1px solid var(--rb-border,#e5e7eb);vertical-align:top}\n#tishPosOrderPreview .topv-table bdi{white-space:nowrap}\n#tishPosOrderPreview .topv-table tr:last-child td{border-bottom:0}\n#tishPosOrderPreview .topv-totals{margin:14px 0 0;margin-inline-start:auto;width:min(100%,360px);border:1px solid var(--rb-border,#e5e7eb);border-radius:10px;padding:12px}\n#tishPosOrderPreview .topv-totals>div{display:flex;justify-content:space-between;gap:12px;padding:5px 0;font-size:.9rem}\n#tishPosOrderPreview .topv-discount{color:#15803d;font-weight:700}\n#tishPosOrderPreview .topv-final{font-size:1.08rem!important;border-top:1px solid var(--rb-border,#d8dce2);margin-top:5px;padding-top:10px!important}\n@media(max-width:600px){#tishPosOrderPreview .topv-body{padding:12px}#tishPosOrderPreview .topv-bar,#tishPosOrderPreview .topv-footer{padding:10px 12px}#tishPosOrderPreview .topv-table th,#tishPosOrderPreview .topv-table td{padding:8px 6px}}\n</style>\n<dialog id=\"tishPosOrderPreview\" aria-labelledby=\"tishPosOrderPreviewTitle\">\n    <div class=\"topv-bar\"><strong id=\"tishPosOrderPreviewTitle\">تفاصيل الطلب</strong><button type=\"button\" class=\"topv-btn\" data-topv-close aria-label=\"إغلاق\">✕</button></div>\n    <div class=\"topv-body\" data-topv-body aria-live=\"polite\"></div>\n    <div class=\"topv-footer\"><button type=\"button\" class=\"topv-btn\" data-topv-refresh>تحديث التفاصيل</button><a class=\"topv-btn\" data-topv-full href=\"#\" target=\"_blank\" rel=\"noopener\">فتح صفحة الطلب الكاملة</a><button type=\"button\" class=\"topv-btn topv-primary\" data-topv-close>إغلاق</button></div>\n</dialog>\n<script>\n(function(){\n    'use strict';\n    const dialog=document.getElementById('tishPosOrderPreview');\n    if(!dialog || typeof dialog.showModal!=='function' || dialog.dataset.bound) return;\n    dialog.dataset.bound='1';\n    const body=dialog.querySelector('[data-topv-body]');\n    const full=dialog.querySelector('[data-topv-full]');\n    const refresh=dialog.querySelector('[data-topv-refresh]');\n    const route=new URL(@json(route('orders.show', ['order'=>'__TISH_ORDER__'], false)),location.origin);\n    const parts=route.pathname.split('__TISH_ORDER__');\n    if(parts.length!==2) return;\n    let active=null, controller=null, trigger=null;\n    function isOrderLink(url){\n        if(url.origin!==location.origin || !url.pathname.startsWith(parts[0]) || !url.pathname.endsWith(parts[1]))return false;\n        const key=url.pathname.slice(parts[0].length,parts[1].length ? -parts[1].length : undefined);\n        return /^[A-Za-z0-9_-]+$/.test(key) && key!=='create';\n    }\n    async function load(){\n        if(!active || !dialog.open)return;\n        controller?.abort();\n        const request=new AbortController();\n        controller=request;\n        const url=new URL(active.href);\n        url.searchParams.set('pos_preview','1');\n        body.textContent='جار تحميل تفاصيل الطلب...';\n        body.setAttribute('aria-busy','true');\n        refresh.disabled=true;\n        try{\n            const response=await fetch(url.href,{signal:request.signal,credentials:'same-origin',cache:'no-store',headers:{Accept:'text/html'}});\n            if(!response.ok)throw new Error('HTTP '+response.status);\n            const doc=new DOMParser().parseFromString(await response.text(),'text/html');\n            const content=doc.querySelector('[data-tish-order-preview]');\n            if(!content)throw new Error('Preview unavailable');\n            if(request.signal.aborted || !dialog.open)return;\n            body.replaceChildren(document.importNode(content,true));\n            body.scrollTop=0;\n        }catch(error){\n            if(request.signal.aborted || !dialog.open)return;\n            body.textContent='تعذر تحميل تفاصيل الطلب. جرّب تحديث التفاصيل أو افتح صفحة الطلب الكاملة.';\n        }finally{\n            if(controller===request){body.removeAttribute('aria-busy');refresh.disabled=false;}\n        }\n    }\n    document.addEventListener('click',function(e){\n        if(e.defaultPrevented||e.button!==0||e.ctrlKey||e.metaKey||e.altKey||e.shiftKey||dialog.contains(e.target))return;\n        const link=e.target.closest('a[href]');\n        if(!link||link.hasAttribute('download'))return;\n        let url;\n        try{url=new URL(link.href,location.href);}catch(_){return;}\n        if(!isOrderLink(url))return;\n        e.preventDefault();\n        e.stopImmediatePropagation();\n        trigger=link;\n        active=url;\n        full.href=url.href;\n        // Keep the preview available in the cashier's native fullscreen mode.\n        if(!dialog.open){\n            const parent=document.fullscreenElement || document.body;\n            if(dialog.parentNode!==parent)parent.appendChild(dialog);\n            dialog.showModal();\n        }\n        load();\n    },true);\n    dialog.querySelectorAll('[data-topv-close]').forEach(btn=>btn.addEventListener('click',()=>dialog.close()));\n    refresh.addEventListener('click',load);\n    dialog.addEventListener('close',()=>{\n        controller?.abort();\n        controller=null;\n        active=null;\n        refresh.disabled=false;\n        body.removeAttribute('aria-busy');\n        body.replaceChildren();\n        if(trigger?.isConnected)trigger.focus({preventScroll:true});\n        trigger=null;\n    });\n})();\n</script>\n"

def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args()
    root=Path(args.root).resolve()
    ctrl=(root/CTRL).read_text(encoding='utf-8')
    pos=(root/POS).read_text(encoding='utf-8')
    if MARKER in ctrl and MARKER in pos and (root/PREVIEW).exists() and (root/MODAL).exists():
        print('ALREADY INSTALLED')
        return
    if MARKER in ctrl or MARKER in pos or (root/PREVIEW).exists() or (root/MODAL).exists():
        raise SystemExit('STOP: partial installation or existing preview files')
    start=ctrl.find('public function show(Request $request, Order $order)')
    end=ctrl.find('public function ',start+len('public function ')) if start>=0 else -1
    if start<0 or end<0:
        raise SystemExit('STOP: show method not found')
    section=ctrl[start:end]
    anchor="return view('sales.orders.show', compact("
    if section.count(anchor)!=1 or 'ensureOrderAccess(' not in section or "$order->load(" not in section:
        raise SystemExit('STOP: show method access/load/return anchors missing')
    for relation in ["'items.product'", "'payments.paymentMethod'", "'invoice'", "'salesChannel'", "'kitchenTickets.station'"]:
        if relation not in section:
            raise SystemExit('STOP: required relation missing '+relation)
    # Preserve existing authorization and loaded relations. No new route.
    section=section.replace(anchor,"""// TISH-POS-ORDER-PREVIEW-V289
        if ($request->query('pos_preview') === '1') {
            return response()->view('sales.orders.partials.pos-preview', ['order' => $order])
                ->header('Cache-Control', 'private, no-store');
        }

        """+anchor,1)
    ctrl_new=ctrl[:start]+section+ctrl[end:]
    idx=pos.rfind('@endsection')
    if idx<0:
        raise SystemExit('STOP: POS section end missing')
    pos_new=pos[:idx]+"{{-- TISH-POS-ORDER-PREVIEW-V289 --}}\n@include('restaurant.pos.partials.order-preview')\n"+pos[idx:]
    php='/usr/bin/php8.5'
    with tempfile.NamedTemporaryFile(suffix='.php',mode='w',encoding='utf-8') as tmp:
        tmp.write(ctrl_new);tmp.flush()
        subprocess.run([php,'-l',tmp.name],check=True)
    print('PASS: authorized show method, order relations, POS section and PHP syntax')
    if args.check:
        print('CHECK ONLY - no changes')
        return
    backup=Path('/root/tish-backups/pos-order-preview-v289-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    for rel in (CTRL,POS):
        dest=backup/rel
        dest.parent.mkdir(parents=True,exist_ok=True)
        shutil.copy2(root/rel,dest)
    artisan=['sudo','-u','user',php,'-d','date.timezone=UTC','artisan']
    created=[]
    try:
        for rel,content in [(PREVIEW,PREVIEW_TEXT),(MODAL,MODAL_TEXT)]:
            p=root/rel
            p.parent.mkdir(parents=True,exist_ok=True)
            with p.open('x',encoding='utf-8') as f:
                created.append(p)
                f.write(content)
            p.chmod(0o644)
        (root/CTRL).write_text(ctrl_new,encoding='utf-8')
        (root/POS).write_text(pos_new,encoding='utf-8')
        subprocess.run([php,'-l',str(root/CTRL)],check=True)
        subprocess.run(artisan+['view:cache'],cwd=root,check=True)
    except BaseException:
        for rel in (CTRL,POS):
            shutil.copy2(backup/rel,root/rel)
        for p in created:p.unlink(missing_ok=True)
        subprocess.run(artisan+['view:clear'],cwd=root,check=False)
        subprocess.run(artisan+['view:cache'],cwd=root,check=False)
        raise
    print('SUCCESS: TISH POS ORDER PREVIEW V28.9')
    print('SUCCESS: Same authorized order route, read-only modal, cart preserved')
    print('SUCCESS: Existing full-page order link available as fallback')
    print('DATABASE AND PAYMENT OPERATIONS UNCHANGED')
    print('BACKUP:',backup)
if __name__=='__main__':
    main()
