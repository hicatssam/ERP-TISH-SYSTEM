#!/usr/bin/env python3
"""TISH V28.9.2 - safe order management inside POS preview."""
import argparse
from pathlib import Path
from datetime import datetime
import shutil
import subprocess
PREVIEW=Path('resources/views/sales/orders/partials/pos-preview.blade.php')
MODAL=Path('resources/views/restaurant/pos/partials/order-preview.blade.php')
BANK=Path('resources/views/sales/orders/partials/bank-transfers.blade.php')
MARKER='TISH-POS-PREVIEW-ACTIONS-V2892'
ACTIONS="{{-- TISH-POS-PREVIEW-ACTIONS-V2892 --}}\n@php\n    $topvActor = auth()->user();\n    $topvState = $order->statusValue();\n    $topvPending = $order->payments->contains(fn ($p) => $p->isPendingVerification());\n    $topvArrangement = $order->payment_arrangement instanceof \\BackedEnum ? $order->payment_arrangement->value : $order->payment_arrangement;\n    $topvPaymentState = $order->payment_status instanceof \\BackedEnum ? $order->payment_status->value : $order->payment_status;\n    $topvTickets = $order->kitchenTickets->map(fn ($t) => $t->statusValue());\n    $topvWaiting = $topvTickets->intersect(['queued','preparing'])->isNotEmpty();\n    $topvReady = $topvTickets->contains('ready');\n    $topvCanReview = $topvActor->can('payments.verify') && $order->payments->contains(fn ($p) =>\n        $p->isPendingVerification() && $topvActor->can('view', $p) && $topvActor->can('verify', $p));\n    $topvCanRefund = $topvActor->can('payments.refund') && $order->payments->contains(fn ($p) =>\n        $topvActor->can('view', $p) && $topvActor->can('refund', $p)\n        && ($p->location_payment_account_id !== null || in_array((string) $p->paymentMethod?->type, ['bank_transfer','electronic_wallet'], true)));\n@endphp\n<div class=\"topv-actions\" data-topv-actions>\n    @if($order->invoice && $order->isRestaurantOrder() && ((int) $order->created_by === (int) auth()->id() || $topvActor->can('invoices.view')))\n        <a class=\"topv-btn\" href=\"{{ route('restaurant.pos.orders.invoice-print', $order) }}\" target=\"_blank\" rel=\"noopener\">طباعة الفاتورة</a>\n    @endif\n    @if($topvState === 'draft')\n        @can('update', $order)\n            <button type=\"button\" class=\"topv-btn\" data-topv-manage=\"{{ route('orders.edit', $order) }}\">تعديل الطلب</button>\n        @endcan\n    @endif\n    @if($order->isRestaurantOrder() && !$topvPending && $topvState === 'draft' && (!in_array($topvArrangement,['pay_now','pending_verification'],true) || $topvPaymentState === 'paid'))\n        @can('confirm', $order)\n            <button type=\"button\" class=\"topv-btn topv-primary\" data-topv-status=\"confirm\" data-topv-url=\"{{ route('restaurant.pos.orders.status', $order) }}\" data-topv-token=\"{{ csrf_token() }}\">تأكيد الطلب وإرساله للمطبخ</button>\n        @endcan\n    @endif\n    @if($order->isRestaurantOrder() && !$topvPending && $topvState === 'confirmed' && !$topvWaiting)\n        @can('complete', $order)\n            @if($topvReady)\n                @can('kitchen.ticket.serve')\n                    <button type=\"button\" class=\"topv-btn topv-primary\" data-topv-status=\"serve_complete\" data-topv-url=\"{{ route('restaurant.pos.orders.status', $order) }}\" data-topv-token=\"{{ csrf_token() }}\">تسليم وإكمال الطلب</button>\n                @endcan\n            @else\n                <button type=\"button\" class=\"topv-btn topv-primary\" data-topv-status=\"complete\" data-topv-url=\"{{ route('restaurant.pos.orders.status', $order) }}\" data-topv-token=\"{{ csrf_token() }}\">إكمال الطلب</button>\n            @endif\n        @endcan\n    @endif\n    @if($topvCanReview && !$order->isCustomerMenuOrder())\n        <button type=\"button\" class=\"topv-btn\" data-topv-manage=\"{{ route('orders.show', $order) }}#tishPosManagePayments\">مراجعة واعتماد أو رفض الحوالات</button>\n    @endif\n    @if($topvCanReview && $order->isCustomerMenuOrder())\n        <small>حوالة QR معلقة: استخدم شاشة اعتماد حوالات QR الأصلية للمطابقة والتحقق.</small>\n    @endif\n    @if($topvCanRefund)\n        <button type=\"button\" class=\"topv-btn\" data-topv-manage=\"{{ route('orders.show', $order) }}#tishPosManagePayments\">استرداد حوالة</button>\n    @endif\n</div>\n"
CSS="\n/* TISH-POS-PREVIEW-ACTIONS-V2892 */\n#tishPosOrderPreview .topv-actions{display:flex;flex-wrap:wrap;gap:8px;padding:12px 0;margin-bottom:8px;border-bottom:1px solid var(--rb-border,#e5e7eb);align-items:center}\n#tishPosOrderPreview .topv-actions small{flex-basis:100%}\n#tishPosOrderPreview .topv-btn:disabled{opacity:.55;cursor:wait}\n#tishPosOrderPreview .topv-notice{padding:9px 18px;border-bottom:1px solid var(--rb-border,#e5e7eb);font-size:.85rem;overflow-wrap:anywhere}\n#tishPosOrderPreview .topv-notice[hidden]{display:none}\n#tishPosOrderPreview .topv-notice[data-error=\"1\"]{color:#b42318}\nhtml body dialog#tishPosOrderPreview[open].topv-managing{width:min(1180px,calc(100vw - 32px))!important;height:calc(100dvh - 32px)!important;max-height:calc(100dvh - 32px)!important}\n#tishPosOrderPreview.topv-managing .topv-body{display:flex;flex-direction:column;gap:8px;padding:10px}\n#tishPosOrderPreview .topv-frame{flex:1 1 auto;width:100%;min-height:0;border:1px solid var(--rb-border,#e5e7eb);border-radius:10px;background:white}\n#tishPosOrderPreview .topv-manage-nav{display:flex;gap:8px;align-items:center;flex-wrap:wrap}\n"
JS="\n    // TISH-POS-PREVIEW-ACTIONS-V2892\n    const notice=dialog.querySelector('[data-topv-notice]');\n    let statusBusy=false;\n    function message(value,error=false){\n        notice.textContent=value||'';\n        notice.hidden=!value;\n        notice.dataset.error=error?'1':'0';\n    }\n    function leaveManagement(){\n        dialog.classList.remove('topv-managing');\n        refresh.disabled=false;\n    }\n    function manage(url){\n        if(statusBusy)return;\n        const dest=new URL(url,location.href);\n        if(dest.origin!==location.origin)return;\n        controller?.abort();\n        controller=null;\n        dialog.classList.add('topv-managing');\n        message('استخدم نموذج النظام الأصلي، ثم ارجع للتفاصيل بعد الحفظ. إذا لم تظهر الصفحة افتحها في تبويب منفصل.');\n        refresh.disabled=true;\n        const nav=document.createElement('div');\n        nav.className='topv-manage-nav';\n        const back=document.createElement('button');\n        back.type='button';back.className='topv-btn';back.textContent='العودة لتفاصيل الطلب';\n        back.addEventListener('click',()=>{\n            if(!window.confirm('العودة للتفاصيل؟ تأكد من حفظ أي تغييرات أولًا.'))return;\n            leaveManagement();message('');load();\n        });\n        const fallback=document.createElement('a');\n        fallback.className='topv-btn';fallback.href=dest.href;fallback.target='_blank';fallback.rel='noopener';fallback.textContent='فتح النموذج في تبويب منفصل';\n        nav.append(back,fallback);\n        const frame=document.createElement('iframe');\n        frame.className='topv-frame';frame.title='نموذج إدارة الطلب';frame.src=dest.href;\n        body.removeAttribute('aria-busy');\n        body.replaceChildren(nav,frame);\n    }\n    dialog.addEventListener('click',async e=>{\n        const management=e.target.closest('[data-topv-manage]');\n        if(management){e.preventDefault();manage(management.dataset.topvManage);return;}\n        const button=e.target.closest('[data-topv-status]');\n        if(!button || button.disabled || statusBusy)return;\n        const action=button.dataset.topvStatus;\n        if(!['confirm','complete','serve_complete'].includes(action))return;\n        if(!window.confirm('هل تريد تنفيذ العملية: '+button.textContent.trim()+'؟'))return;\n        const dest=new URL(button.dataset.topvUrl,location.href);\n        if(dest.origin!==location.origin)return;\n        statusBusy=true;\n        const controls=[...dialog.querySelectorAll('[data-topv-status],[data-topv-manage],[data-topv-close],[data-topv-refresh]')];\n        controls.forEach(c=>c.disabled=true);\n        message('جار تنفيذ العملية...');\n        try{\n            const response=await fetch(dest.href,{method:'POST',credentials:'same-origin',\n                headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':button.dataset.topvToken},\n                body:JSON.stringify({action})});\n            const data=await response.json();\n            if(!response.ok || data.ok!==true)throw new Error(Object.values(data.errors||{}).flat()[0]||data.message||'تعذر تنفيذ العملية.');\n            message('تم تحديث حالة الطلب بنجاح.');\n            await load();\n        }catch(error){\n            message((error.message||'تعذر الاتصال.')+' حدّث التفاصيل وتحقق من الحالة قبل إعادة المحاولة.',true);\n            // Keep action controls locked until a fresh read; avoid blind retry.\n            button.disabled=true;\n        }finally{\n            statusBusy=false;\n            dialog.querySelectorAll('[data-topv-close],[data-topv-refresh]').forEach(c=>c.disabled=false);\n        }\n    });\n    dialog.addEventListener('cancel',e=>{if(statusBusy)e.preventDefault();});\n    dialog.addEventListener('close',()=>{leaveManagement();message('');});\n"
def once(s,a,b):
    if s.count(a)!=1:
        raise SystemExit('STOP: expected anchor once: '+a[:120])
    return s.replace(a,b,1)
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args()
    root=Path(args.root).resolve()
    originals={rel:(root/rel).read_text(encoding='utf-8') for rel in (PREVIEW,MODAL,BANK)}
    preview,modal,bank=(originals[rel] for rel in (PREVIEW,MODAL,BANK))
    if MARKER in preview and MARKER in modal and 'id="tishPosManagePayments"' in bank:
        print('ALREADY INSTALLED');return
    if MARKER in preview or MARKER in modal or 'id="tishPosManagePayments"' in bank:
        raise SystemExit('STOP: partial installation')
    if 'TISH-POS-PREVIEW-CENTER-V2891' not in modal:
        raise SystemExit('STOP: install V28.9.1 first')
    if 'refundPaymentAccounts' not in bank or "route('payments.refund'" not in bank:
        raise SystemExit('STOP: current order refund form not found; inspect actual server')
    ctrl=(root/'app/Http/Controllers/Restaurant/RestaurantPosController.php').read_text(encoding='utf-8')
    if not all(x in ctrl for x in ['public function orderStatus(', 'serve_complete', 'confirmOrder(', 'completeOrder(']):
        raise SystemExit('STOP: POS status handler not found')
    preview=once(preview,'    <div class="topv-meta">',ACTIONS+'    <div class="topv-meta">') if preview.count('    <div class="topv-meta">')==1 else preview.replace('    <div class="topv-meta">',ACTIONS+'    <div class="topv-meta">',1)
    if MARKER not in preview:
        raise SystemExit('STOP: preview meta anchor missing')
    modal=once(modal,'</style>',CSS+'\n</style>')
    modal=once(modal,'    <div class="topv-body" data-topv-body aria-live="polite"></div>',
        '    <div class="topv-notice" data-topv-notice role="status" hidden></div>\n    <div class="topv-body" data-topv-body aria-live="polite"></div>')
    modal=once(modal,"    dialog.querySelectorAll('[data-topv-close]')",JS+"\n    dialog.querySelectorAll('[data-topv-close]')")
    bank=once(bank,'<div class="card order-bank-transfers-card">','<div class="card order-bank-transfers-card" id="tishPosManagePayments">')
    changes={PREVIEW:preview,MODAL:modal,BANK:bank}
    print('PASS: existing preview, centered dialog, refund form and status endpoint')
    if args.check:
        print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-preview-actions-v2892-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    for rel in changes:
        dest=backup/rel;dest.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(root/rel,dest)
    artisan=['sudo','-u','user','/usr/bin/php8.5','-d','date.timezone=UTC','artisan']
    try:
        for rel,new in changes.items():
            (root/rel).write_text(new,encoding='utf-8')
        subprocess.run(artisan+['view:cache'],cwd=root,check=True)
    except BaseException:
        for rel in changes:shutil.copy2(backup/rel,root/rel)
        subprocess.run(artisan+['view:clear'],cwd=root,check=False)
        subprocess.run(artisan+['view:cache'],cwd=root,check=False)
        raise
    print('SUCCESS: TISH POS PREVIEW ACTIONS V28.9.2')
    print('SUCCESS: Permission-aware print, confirmation, completion and service actions')
    print('SUCCESS: Original edit and eligible transfer/refund forms open in modal frame')
    print('QR TRANSFER MATCHING REMAINS IN ORIGINAL QR WORKFLOW')
    print('DATABASE NOT MODIFIED BY INSTALLER')
    print('BACKUP:',backup)
if __name__=='__main__':
    main()
