<dialog id="rbOrderWorkflow" aria-labelledby="rbWorkflowTitle" dir="rtl">
    <header class="rbwf-head">
        <div><h2 id="rbWorkflowTitle">سير الطلبات</h2><small>{{ $location->name }} — الطلبات المفتوحة</small></div>
        <button type="button" class="rb-btn rb-btn-light" id="rbWorkflowClose" aria-label="إغلاق">×</button>
    </header>
    <div class="rbwf-tools">
        <input id="rbWorkflowSearch" type="search" placeholder="رقم الطلب أو اسم العميل" aria-label="البحث في الطلبات">
        <button type="button" id="rbWorkflowRefresh" class="rb-btn rb-btn-light">تحديث</button>
    </div>
    <p id="rbWorkflowStatus" role="status" aria-live="polite"></p>
    <div id="rbWorkflowList" class="rbwf-list" aria-label="الطلبات"></div>
    <footer class="rbwf-footer">
        <button type="button" class="rb-btn rb-btn-light" id="rbWorkflowPrev">السابق</button>
        <span id="rbWorkflowPage">1</span>
        <button type="button" class="rb-btn rb-btn-light" id="rbWorkflowNext">التالي</button>
    </footer>
</dialog>
<style>
#rbOrderWorkflow{position:fixed;inset:0 0 0 auto;margin:0;width:min(560px,100%);height:100dvh;max-width:100%;max-height:100%;padding:0;border:0;background:var(--rb-surface,#fff);color:var(--rb-text,#222);box-shadow:0 10px 40px #0003;overflow:hidden}
#rbOrderWorkflow[open]{display:flex;flex-direction:column}
#rbOrderWorkflow::backdrop{background:#0006}
#rbOrderWorkflow .rbwf-head,#rbOrderWorkflow .rbwf-tools,#rbOrderWorkflow .rbwf-footer{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:14px 16px;border-bottom:1px solid var(--rb-border,#ddd);flex:none}
#rbOrderWorkflow .rbwf-head h2{margin:0;font-size:1.3rem}
#rbOrderWorkflow .rbwf-head small{opacity:.75}
#rbOrderWorkflow .rbwf-tools input{flex:1;min-width:0;padding:10px;border:1px solid var(--rb-border,#ddd);border-radius:8px;font:inherit;background:var(--rb-surface,#fff);color:inherit}
#rbOrderWorkflow #rbWorkflowStatus{margin:0;padding:4px 16px;min-height:1.6em;font-size:.85rem;overflow-wrap:anywhere}
#rbOrderWorkflow .rbwf-list{flex:1;min-height:0;overflow:auto;overscroll-behavior:contain;padding:8px 16px 16px;display:grid;align-content:start;gap:10px}
#rbOrderWorkflow .rbwf-card{border:1px solid var(--rb-border,#ddd);border-radius:12px;padding:12px;display:grid;gap:8px}
#rbOrderWorkflow .rbwf-title,#rbOrderWorkflow .rbwf-ticket{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
#rbOrderWorkflow .rbwf-meta{font-size:.85rem;opacity:.85;line-height:1.6}
#rbOrderWorkflow .rbwf-ticket{border-top:1px solid var(--rb-border,#ddd);padding:8px 0}
#rbOrderWorkflow .rbwf-ticket small{display:block}
#rbOrderWorkflow .rbwf-card ul{margin:6px 0;padding-inline-start:20px;line-height:1.6}
#rbOrderWorkflow .rbwf-actions{display:flex;gap:8px;flex-wrap:wrap}
#rbOrderWorkflow button{min-height:42px}
#rbOrderWorkflow .rbwf-footer{border-top:1px solid var(--rb-border,#ddd);border-bottom:0}
#rbOrderWorkflow button:disabled{opacity:.5;cursor:not-allowed}
@media(max-width:600px){#rbOrderWorkflow{width:100%}}
</style>
<script>
(() => {
    const dialog = document.getElementById('rbOrderWorkflow');
    const trigger = document.getElementById('rbWorkflowBtn');
    if (!dialog || !trigger) return;
    const list = document.getElementById('rbWorkflowList');
    const status = document.getElementById('rbWorkflowStatus');
    const search = document.getElementById('rbWorkflowSearch');
    const prev = document.getElementById('rbWorkflowPrev');
    const next = document.getElementById('rbWorkflowNext');
    const refresh = document.getElementById('rbWorkflowRefresh');
    const url = {{ \Illuminate\Support\Js::from(route('restaurant.pos.qr-orders', [], false)) }};
    const locationId = {{ \Illuminate\Support\Js::from((int) $location->id) }};
    const csrf = {{ \Illuminate\Support\Js::from(csrf_token()) }};
    let page = 1, busy = false, loading = false, generation = 0, last = '', timer;
    const el = (tag, cls, text) => {
        const node = document.createElement(tag);
        if (cls) node.className = cls;
        if (text != null) node.textContent = String(text);
        return node;
    };
    function action(parent, href, label, kind) {
        if (!href) return;
        const target = new URL(href, window.location.origin);
        if (target.origin !== window.location.origin) return;
        const button = el('button', 'rb-btn rb-btn-primary', label);
        button.type = 'button';
        button.addEventListener('click', () => transition(target, kind));
        parent.append(button);
    }
    function render(data) {
        const fragment = document.createDocumentFragment();
        for (const order of data.orders || []) {
            const card = el('article','rbwf-card');
            const title = el('div','rbwf-title');
            title.append(el('strong','',order.number),el('span','',order.status));
            card.append(title,el('div','rbwf-meta',[order.source,order.service,order.customer].filter(Boolean).join(' · ')),
                el('div','rbwf-meta','الدفع: '+(order.payment_status || '—')+' · الإجمالي: '+Number(order.total || 0).toFixed(2)));
            const items = el('ul','');
            for (const item of order.items || []) items.append(el('li','',item.name+' × '+item.quantity));
            card.append(items);
            const flow = order.workflow || {};
            const actions = el('div','rbwf-actions');
            action(actions,flow.confirm_url,'تأكيد وإرسال للمطبخ','confirm');
            if (actions.childElementCount) card.append(actions);
            for (const ticket of flow.tickets || []) {
                const row = el('div','rbwf-ticket');
                const details = el('div','');
                details.append(el('strong','',ticket.station),el('small','',ticket.status));
                row.append(details);
                action(row,ticket.url,ticket.action,'ticket');
                card.append(row);
            }
            const finish = el('div','rbwf-actions');
            action(finish,flow.complete_url,'إكمال الطلب','complete');
            if (order.url) {
                const link = el('a','rb-btn rb-btn-light','تفاصيل الطلب');
                link.href = order.url; link.target='_blank';link.rel='noopener';
                finish.append(link);
            }
            if (finish.childElementCount) card.append(finish);
            fragment.append(card);
        }
        if (!fragment.childElementCount) fragment.append(el('p','','لا توجد طلبات مفتوحة مطابقة.'));
        list.replaceChildren(fragment);
    }
    function controls(hasMore) {
        prev.disabled = busy || loading || page <= 1;
        next.disabled = busy || loading || !hasMore;
        refresh.disabled = busy || loading;
        search.disabled = busy;
        list.querySelectorAll('button').forEach(b => b.disabled = busy || loading);
        document.getElementById('rbWorkflowPage').textContent = String(page);
    }
    let hasMore = false;
    async function load(quiet = false) {
        if (!dialog.open || busy || (quiet && loading)) return;
        const request = ++generation;
        loading = true;controls(hasMore);
        if (!quiet) status.textContent = 'جار تحميل الطلبات...';
        try {
            const endpoint = new URL(url,window.location.origin);
            endpoint.searchParams.set('location_id',locationId);
            endpoint.searchParams.set('scope','workflow');
            endpoint.searchParams.set('page',page);
            endpoint.searchParams.set('q',search.value.trim());
            const response = await fetch(endpoint,{headers:{Accept:'application/json'},credentials:'same-origin',cache:'no-store'});
            const data = await response.json();
            if (!response.ok || !Array.isArray(data.orders)) throw new Error('تعذر تحميل الطلبات.');
            if (request !== generation || !dialog.open) return;
            const snapshot = JSON.stringify(data);
            if (snapshot !== last) {render(data);last=snapshot;}
            hasMore = !!data.has_more;
            if (!quiet) status.textContent = '';
        } catch (error) {
            if (request === generation) status.textContent = error.message || 'تعذر الاتصال.';
        } finally {
            if (request === generation) {loading=false;controls(hasMore);}
        }
    }
    async function transition(target,kind) {
        if (busy || loading || !dialog.open) return;
        if (kind === 'confirm' && !window.confirm('تأكيد الطلب يخصم المخزون وينشئ الفاتورة ويرسل الطلب للمطبخ. تابع بعد مراجعة الدفع.')) return;
        if (kind === 'complete' && !window.confirm('هل تم تسليم الطلب ومراجعة الدفع؟')) return;
        busy=true;controls(hasMore);status.textContent='جار تنفيذ العملية...';
        let message;
        try {
            const response = await fetch(target,{method:'POST',credentials:'same-origin',headers:{Accept:'application/json','X-CSRF-TOKEN':csrf}});
            const data = await response.json().catch(()=>({}));
            if (!response.ok || data.success !== true) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'تعذر تأكيد العملية. تحقق من حالة الطلب قبل إعادة المحاولة.');
            message=data.message || 'تم تحديث الطلب.';
        } catch(error) { message=error.message || 'تعذر الاتصال. تحقق من حالة الطلب قبل إعادة المحاولة.'; }
        finally {
            busy=false;
            last='';
            await load(true);
            status.textContent=message;
            controls(hasMore);
        }
    }
    trigger.addEventListener('click',()=>{if(dialog.open)return;page=1;last='';hasMore=false;list.replaceChildren();dialog.showModal();load();});
    document.getElementById('rbWorkflowClose').addEventListener('click',()=>dialog.close());
    dialog.addEventListener('close',()=>{generation++;loading=false;clearTimeout(timer);trigger.focus();});
    refresh.addEventListener('click',()=>load());
    prev.addEventListener('click',()=>{if(page>1&&!busy&&!loading){page--;load();}});
    next.addEventListener('click',()=>{if(hasMore&&!busy&&!loading){page++;load();}});
    search.addEventListener('input',()=>{clearTimeout(timer);page=1;timer=setTimeout(()=>load(),300);});
    setInterval(()=>{if(dialog.open&&!busy&&!loading&&page===1&&!document.hidden)load(true);},15000);
})();
</script>
