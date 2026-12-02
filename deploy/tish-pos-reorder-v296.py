#!/usr/bin/env python3
"""TISH V29.6: prepare a new cart from a completed order at current prices."""
import argparse,re,shutil,subprocess,tempfile
from pathlib import Path
from datetime import datetime
CTRL=Path('app/Http/Controllers/Restaurant/RestaurantPosController.php')
RECENT=Path('resources/views/restaurant/pos/partials/recent-orders.blade.php')
POS=Path('resources/views/restaurant/pos/index.blade.php')
MARK='TISH-POS-REORDER-V296'
JS="\n    // TISH-POS-REORDER-V296\n    let tishReorderBusy = false;\n    serverOrdersList.addEventListener('click', async event => {\n        const button = event.target.closest('[data-tish-reorder]');\n        if (!button || button.disabled || tishReorderBusy || rbSubmitting || rbCheckoutSucceeded) return;\n        event.preventDefault();\n        const canRestore = () => {\n            if (cart.size || rbSubmitting || rbCheckoutSucceeded) return false;\n            try { return !sessionStorage.getItem(posAttemptKey); } catch (_) { return false; }\n        };\n        if (!canRestore()) {\n            statusMessage('أكمل الطلب الحالي أو تحقق من محاولة الدفع السابقة قبل إعادة الطلب.','error');return;\n        }\n        let rows;\n        try { rows=JSON.parse(button.dataset.tishReorder); } catch (_) { return; }\n        if (!Array.isArray(rows) || !rows.length || rows.length>100) {\n            statusMessage('لا يمكن استعادة أصناف هذا الطلب تلقائيًا.','error');return;\n        }\n        tishReorderBusy=true;button.disabled=true;\n        try {\n            const products = await loadProductsByIds(rows.map(r=>r.id));\n            const available = new Map(products.map(p=>[Number(p.id),p]));\n            const restored = new Map();\n            for (const row of rows) {\n                const product=available.get(Number(row.id));\n                const qty=Number(row.quantity);\n                const reject=()=>{throw new Error('راجع الصنف وخياراته الحالية: '+String(row.name || row.id));};\n                if (!product || !Number.isSafeInteger(qty) || qty<1 || qty>10000 || !Array.isArray(row.modifiers)) reject();\n                const item=makeCartItem(product,row.variant,row.modifiers,qty,'');\n                if (!item || !Number.isFinite(Number(item.price)) || Number(item.price)<0) reject();\n                for (const group of applicableGroups(product,item.variant_id)) {\n                    const count=item.modifiers.filter(m=>group.modifiers.some(g=>Number(g.id)===Number(m.modifier_id))).length;\n                    const min=Math.max(Number(group.min_selections||0),group.is_required?1:0);\n                    const max=group.selection_type==='single'?1:group.max_selections;\n                    if (count<min || (max!=null && count>Number(max))) reject();\n                }\n                if (restored.has(item.key)) {\n                    const current=restored.get(item.key);\n                    if (current.quantity+qty>10000) reject();\n                    current.quantity+=qty;\n                } else restored.set(item.key,item);\n            }\n            const url=new URL(cartAvailabilityUrl,window.location.origin);\n            url.searchParams.set('location_id',String(locationId));\n            for(const id of new Set([...restored.values()].map(r=>Number(r.id)))) url.searchParams.append('ids[]',String(id));\n            [...restored.values()].forEach((item,i)=>{\n                url.searchParams.set('items['+i+'][product_id]',String(item.id));\n                if(item.variant_id)url.searchParams.set('items['+i+'][product_variant_id]',String(item.variant_id));\n                url.searchParams.set('items['+i+'][quantity]',String(item.quantity));\n            });\n            const response=await fetch(url,{headers:{Accept:'application/json'},credentials:'same-origin',cache:'no-store'});\n            if(!response.ok)throw new Error('تعذر فحص توفر الطلب حاليًا.');\n            const availability=await response.json();\n            if(!Array.isArray(availability.unavailable_ids) || availability.unavailable_ids.length || (availability.ingredient_shortages||[]).length)\n                throw new Error('بعض الأصناف أو مكوناتها غير متاحة حاليًا. لم تتغير السلة.');\n            if(!canRestore())throw new Error('تغير الطلب الحالي أثناء الفحص. لم تتم إعادة الطلب.');\n            // Never copy previous order/customer/payment data. Clear stale collection evidence.\n            manualReceipt.checked=false;\n            splitTenderToggle.checked=false;\n            splitConfirmations.forEach(f=>{f.checked=false;});\n            [referenceInput,senderNameInput,senderPhoneInput,senderAccountInput,...splitReferences,...splitAmounts].forEach(f=>{if(f)f.value='';});\n            const paid=form.querySelector('[name=\"paid_amount\"]');if(paid)paid.value='';\n            if (typeof tishCashReady !== 'undefined' && tishCashReady) tishCashInput.value='';\n            restored.forEach((item,key)=>cart.set(key,item));\n            syncPayment();\n            renderCart();\n            closeDrawer();\n            statusMessage('تم تحميل الأصناف بالسعر الحالي. راجع بيانات الطلب ثم اختر الدفع.','success');\n        }catch(error){statusMessage(error.message||'تعذرت إعادة الطلب.','error');}\n        finally{tishReorderBusy=false;button.disabled=false;}\n    });\n"
CSS="\n<style>\n/* TISH-POS-REORDER-V296 */\n#rbPosRoot .tish-reorder-btn{display:flex;justify-content:center;align-items:center;width:100%;min-height:36px;margin:5px 0;padding:6px;border:1px solid var(--rb-border,#ddd);border-radius:8px;background:var(--rb-white,#fff);color:var(--rb-text,#222);font:inherit;font-size:12px;font-weight:700;cursor:pointer}\n#rbPosRoot .tish-reorder-btn:hover:not(:disabled){border-color:#15803d;color:#15803d}\n#rbPosRoot .tish-reorder-btn:disabled{opacity:.5}\n</style>\n"
MARKUP="\n                {{-- TISH-POS-REORDER-V296 --}}\n                @if($statusValue === 'completed' && $order->items->isNotEmpty())\n                    @can('view', $order)\n                        <button type=\"button\" class=\"tish-reorder-btn\"\n                                data-tish-reorder=\"{{ json_encode($order->items->map(fn ($item) => [\n                                    'id' => (int) $item->product_id,\n                                    'variant' => $item->product_variant_id,\n                                    'quantity' => (float) $item->quantity,\n                                    'modifiers' => $item->modifiers->map(fn ($modifier) => [\n                                        'modifier_id' => (int) $modifier->modifier_id,\n                                        'quantity' => (int) $modifier->quantity,\n                                    ])->values()->all(),\n                                    'name' => $item->product_name,\n                                ])->values()->all(), JSON_INVALID_UTF8_SUBSTITUTE) }}\">\n                            إعادة الطلب — بالسعر الحالي\n                        </button>\n                    @endcan\n                @endif\n"
def once(s,a,b):
    if s.count(a)!=1:raise SystemExit('STOP: expected unique anchor: '+a[:120])
    return s.replace(a,b,1)
def patch_ctrl(s):
    if MARK in s:return s
    m=list(re.finditer(r'\$recentOrders\s*=\s*Order::query\(\)[\s\S]*?->get\(\);',s))
    if len(m)!=1:raise SystemExit('STOP: recent order query missing')
    part=m[0].group()
    a="'kitchenTickets',"
    part=once(part,a,a+"\n                // "+MARK+"\n                'items.modifiers',")
    return s[:m[0].start()]+part+s[m[0].end():]
def patch_recent(s):
    if MARK in s:return s
    a="@if($order->invoice &&"
    return once(s,a,MARKUP+'\n                '+a)
def patch_pos(s):
    if MARK in s:return s
    for a in ['function loadProductsByIds(ids)','function makeCartItem(','function applicableGroups(','const cartAvailabilityUrl =','const posAttemptKey =','const splitReferences =','const splitAmounts =','let rbSubmitting =','TISH-POS-PAYMENT-SHORTCUTS-V295']:
        if a not in s:raise SystemExit('STOP: missing '+a)
    a="serverOrdersList.addEventListener('click', async event => {\n        const button = event.target.closest('[data-pos-status]');"
    s=once(s,a,JS+'\n    '+a)
    i=s.rfind('@endsection')
    if i<0:raise SystemExit('STOP: section end missing')
    return s[:i]+CSS+'\n'+s[i:]
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args();root=Path(args.root).resolve()
    changes={}
    for rel,fn in [(CTRL,patch_ctrl),(RECENT,patch_recent),(POS,patch_pos)]:
        old=(root/rel).read_text(encoding='utf-8');new=fn(old)
        if old!=new:changes[rel]=new
    if not changes:print('ALREADY INSTALLED');return
    php='/usr/bin/php8.5'
    if CTRL in changes:
        with tempfile.NamedTemporaryFile(mode='w',suffix='.php',encoding='utf-8') as t:
            t.write(changes[CTRL]);t.flush();subprocess.run([php,'-l',t.name],check=True)
    node=shutil.which('node')
    if node:
        with tempfile.NamedTemporaryFile(mode='w',suffix='.js',encoding='utf-8') as t:
            t.write(JS);t.flush();subprocess.run([node,'--check',t.name],check=True)
    print('PASS: recent order, catalog lookup, cart and availability anchors')
    if args.check:print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-reorder-v296-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    for rel in changes:
        dest=backup/rel;dest.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(root/rel,dest)
    artisan=['sudo','-u','user',php,'-d','date.timezone=UTC','artisan']
    try:
        for rel,new in changes.items():(root/rel).write_text(new,encoding='utf-8')
        subprocess.run([php,'-l',str(root/CTRL)],check=True)
        subprocess.run(artisan+['view:cache'],cwd=root,check=True)
    except BaseException:
        for rel in changes:shutil.copy2(backup/rel,root/rel)
        subprocess.run(artisan+['view:clear'],cwd=root,check=False)
        subprocess.run(artisan+['view:cache'],cwd=root,check=False)
        raise
    print('SUCCESS: TISH POS REORDER V29.6')
    print('SUCCESS: Completed order items rebuilt from current branch catalog and availability')
    print('SUCCESS: Empty cart required; no previous payment or invoice copied')
    print('NO DATABASE WRITES OR PAYMENT SERVICE CHANGES')
    print('BACKUP:',backup)
if __name__=='__main__':main()
