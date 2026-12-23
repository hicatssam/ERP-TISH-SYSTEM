
(() => {
    'use strict';

    const dialog = document.getElementById('tpkDialog');
    if (!dialog) return;

    const byId = id => document.getElementById(id);
    const board = byId('tpkBoard');
    const cfg = dialog.dataset;
    const csrf = document.querySelector(
        'meta[name="csrf-token"]'
    )?.content || '';

    const labels = {
        queued:'بانتظار التحضير',
        preparing:'قيد التحضير',
        ready:'جاهز للتسليم',
        served:'تم التسليم',
        cancelled:'ملغي'
    };

    const stages = ['queued','preparing','ready','served'];
    const stageNames = ['استلام','تحضير','جاهز','تسليم'];

    const actions = {
        queued:['start','بدء التحضير'],
        preparing:['ready','الطلب جاهز'],
        ready:['serve','تسليم الطلب']
    };

    let tickets = [];
    // TISH-POS-KITCHEN-V235
    let filter = 'all';
    let scope = 'active';
    let page = 1;
    let lastPage = 1;
    let searchTimer;
    let stationList = [];
    let busy = false;
    let sequence = 0;
    let pollTimer;
    let lastSync = 0;
    let failed = false;
    let messageTimer;

    const pending = new Set();

    const esc = value => String(value ?? '')
        .replace(/&/g,'&amp;')
        .replace(/</g,'&lt;')
        .replace(/>/g,'&gt;')
        .replace(/"/g,'&quot;')
        .replace(/'/g,'&#39;');

    const can = action => cfg[
        'can'+action.charAt(0).toUpperCase()+action.slice(1)
    ] === '1';

    const duration = value => {
        const n = Math.max(0,Math.floor(Number(value)||0));
        return [
            Math.floor(n/3600),
            Math.floor(n%3600/60),
            n%60
        ].map(v=>String(v).padStart(2,'0')).join(':');
    };

    const timeFormatter = new Intl.DateTimeFormat(
        'ar-PS-u-nu-latn',{
            timeZone:'Asia/Gaza',
            hour:'numeric',
            minute:'2-digit',
            hour12:true
        }
    );

    const dateFormatter = new Intl.DateTimeFormat(
        'ar-PS-u-nu-latn',{
            timeZone:'Asia/Gaza',
            weekday:'long',
            day:'numeric',
            month:'long',
            year:'numeric'
        }
    );

    function arrival(value) {
        if (!value) return '—';
        const date = new Date(value);
        if (!Number.isFinite(date.getTime())) return '—';

        return timeFormatter.format(date)
            .replace(/\s*ص$/,' صباحًا')
            .replace(/\s*م$/,' مساءً')
            +' · '+dateFormatter.format(date);
    }

    function connection(message,error=false) {
        byId('tpkConnection').textContent = message;
        byId('tpkConnection').dataset.error = error?'1':'0';
    }

    function message(text,error=false) {
        const node = byId('tpkMessage');
        clearTimeout(messageTimer);
        node.hidden = false;
        node.textContent = text;
        node.dataset.error = error?'1':'0';
        messageTimer = setTimeout(()=>{
            node.hidden=true;
        },6000);
    }

    function tableLabel(t) {
        return t.table
            ? [t.table.area,t.table.name]
                .filter(Boolean).join(' — ')
            : t.order?.service_type_label
                || ({
                    dine_in:'داخل المطعم',
                    takeaway:'سفري',
                    delivery:'توصيل'
                }[t.order?.service_type])
                || '—';
    }

    function renderTicket(t) {
        const index = stages.indexOf(t.status);
        const action = actions[t.status];
        const id = Number(t.id);

        const timeline = stageNames.map((name,i)=>
            `<span class="tpk-step ${
                i===index?'is-current':
                i<index?'is-done':''
            }">${name}</span>`
        ).join('');

        const items = (t.items||[]).map(item=>`
            <div class="tpk-item">
                <div>
                    <strong>${esc(item.name)}</strong>
                    ${item.kitchen_notes
                        ? `<small>${esc(item.kitchen_notes)}</small>`
                        : ''}
                </div>
                <b>×${esc(item.quantity)}</b>
            </div>
        `).join('');

        const actionButton = action && can(action[0])
            ? `<button type="button"
                 class="tpk-action"
                 data-action="${action[0]}"
                 data-ticket="${id}">
                 ${action[1]}
               </button>` : '';

        const priority = can('priority') &&
            ['queued','preparing','ready'].includes(t.status)
            ? `<button type="button"
                 class="tpk-priority"
                 data-action="priority"
                 data-ticket="${id}"
                 data-urgent="${t.urgent?0:1}"
                 aria-label="${t.urgent?'إلغاء العاجل':'تحديد عاجل'}">
                 ${t.urgent?'★':'☆'}
               </button>` : '';

        return `
            <div class="tpk-card-head">
                <div>
                    <b class="tpk-number">
                        ${esc(t.order?.number||t.ticket_number)}
                    </b>

                    <span class="tpk-status">
                        ${esc(labels[t.status]||t.status_label)}
                        ${t.urgent?' · عاجل':''}
                    </span>
                    <small class="tpk-sub">
                        ${esc(t.station?.name)}
                    </small>
                    <small class="tpk-sub">
                        ${esc(tableLabel(t))}
                    </small>
                    ${t.order?.customer
                        ? `<small class="tpk-sub">العميل:
                           ${esc(t.order.customer)}</small>`
                        : ''}
                </div>
                <div>
                    <b class="tpk-age"
                       data-tpk-age
                       dir="ltr"
                       data-date-format="off">
                       ${duration(t.age_seconds)}
                    </b>
                    <small class="tpk-sub">
                        ${t.terminal?'إجمالي مدة التذكرة':'منذ الاستلام'}
                    </small>
                </div>
            </div>

            <small class="tpk-sub">
                وصل ${esc(arrival(t.queued_at))}
            </small>





            <div class="tpk-items">${items}</div>

            ${t.order?.notes
                ? `<div class="tpk-notes">${esc(t.order.notes)}</div>`
                : ''}

            ${t.status==='cancelled'
        ? '<strong class="tpk-cancelled">تم إلغاء التذكرة</strong>'
        : `<div class="tpk-timeline">${timeline}</div>`}

        <details class="tpk-stage-details">
            <summary>تفاصيل مراحل التنفيذ</summary>
            ${[
                ['وقت الوصول',t.queued_at],
                ['بدء التحضير',t.started_at],
                ['وقت الجاهزية',t.ready_at],
                ['وقت التسليم',t.served_at],
                ['وقت الإلغاء',t.cancelled_at]
            ].filter(row=>row[1]).map(row=>`
                <div class="tpk-stage-row">
                    <span>${row[0]}</span>
                    <small>${esc(arrival(row[1]))}</small>
                </div>
            `).join('')}
        </details>

            <div class="tpk-actions">
                ${actionButton}
                ${priority}
            </div>
        `;
    }

    const cards = new Map();

    function render() {

        const visible = tickets;

        const ids = new Set(visible.map(t=>String(t.id)));

        for (const [id,entry] of cards) {
            if (!ids.has(id)) {
                entry.el.remove();
                cards.delete(id);
            }
        }

        board.querySelector('.tpk-empty')?.remove();

        if (!visible.length) {
            const empty = document.createElement('div');
            empty.className='tpk-empty';
            empty.textContent=failed
                ? 'تعذر تحميل البيانات.'
                : 'لا توجد طلبات مطابقة.';
            board.appendChild(empty);
            return;
        }

        visible.forEach((t,i)=>{
            const id = String(t.id);

            // Age changes alone must not rebuild a card.
            const signature = JSON.stringify({
                ...t,
                age_seconds:0
            });

            let entry = cards.get(id);

            if (!entry) {
                const el = document.createElement('article');
                el.className='tpk-card';
                entry={el,signature:null};
                cards.set(id,entry);
            }

            if (entry.signature!==signature) {
                const detailsOpen=entry.el.querySelector(
                    '.tpk-stage-details'
                )?.open;

                entry.el.innerHTML=renderTicket(t);

                if (detailsOpen) {
                    entry.el.querySelector(
                        '.tpk-stage-details'
                    ).open=true;
                }
                entry.el.dataset.state=t.status;
                entry.el.dataset.urgent=t.urgent?'1':'0';
                entry.signature=signature;
            }

            const before=board.children[i];
            if (before!==entry.el) {
                const _ref=(before&&before.parentNode===board)?before:null;try{board.insertBefore(entry.el,_ref);}catch(e){board.appendChild(entry.el);}
            }

            entry.el.querySelectorAll(
                'button[data-action]'
            ).forEach(button=>{
                button.disabled=pending.has(id)||failed;
            });
        });

        updateTimers();
    }

    function updateTimers() {
        if (!dialog.open) return;

        const elapsed = lastSync
            ? Math.floor((Date.now()-lastSync)/1000)
            : 0;

        tickets.forEach(t=>{
            const entry=cards.get(String(t.id));
            const el=entry?.el.querySelector('[data-tpk-age]');
            if (!el) return;

            const age=Math.max(0,Number(t.age_seconds)||0)
                +(t.terminal?0:Math.max(0,elapsed));

            el.textContent=duration(age);

            const target=Number(t.station?.target_minutes||0);
            el.dataset.late=!t.terminal&&target>0&&age>=target*60?'1':'0';
        });
    }

    function updateCounts(data) {
        const c=data.counts||{};
        const q=Number(c.queued??0);
        const p=Number(c.preparing??0);
        const r=Number(c.ready??0);

        byId('tpkCountQueued').textContent=q;
        byId('tpkCountPreparing').textContent=p;
        byId('tpkCountReady').textContent=r;
        byId('tpkCountAll').textContent=q+p+r;
        byId('tpkBadge').textContent=q+p+r;

        if (c.served !== undefined) {
            byId('tpkCountServed').textContent=c.served;
            byId('tpkCountCancelled').textContent=c.cancelled;
            byId('tpkHistoryAll').textContent=
                Number(c.served)+Number(c.cancelled);
        }
    }


    function updateStations() {
        const select=byId('tpkStation');
        const old=select.value;

        const expected=[
            {value:'',text:'كل المحطات'},
            ...stationList.map(station=>({
                value:String(station.id),
                text:String(station.name ?? '')
            }))
        ];

        const unchanged=
            select.options.length===expected.length
            && expected.every((option,index)=>
                select.options[index].value===option.value
                && select.options[index].text===option.text
            );

        if(unchanged) return;

        select.replaceChildren(
            new Option('كل المحطات',''),
            ...stationList.map(s=>
                new Option(s.name,String(s.id))
            )
        );

        select.value=stationList.some(
            s=>String(s.id)===old
        )?old:'';
    }

    async function request(url,options={},timeout=10000) {
        const controller=new AbortController();
        const timer=setTimeout(()=>controller.abort(),timeout);

        try {
            const response=await fetch(url,{
                ...options,
                credentials:'same-origin',
                cache:'no-store',
                redirect:'error',
                signal:controller.signal,
                headers:{
                    Accept:'application/json',
                    'X-Requested-With':'XMLHttpRequest',
                    ...(options.headers||{})
                }
            });

            const data=await response.json();

            if (!response.ok) {
                throw new Error(
                    Object.values(data.errors||{})
                        .flat().join(' ')
                    ||data.message
                    ||`HTTP ${response.status}`
                );
            }

            return data;

        } finally {
            clearTimeout(timer);
        }
    }

    async function load(force=false) {
        if ((!force && busy) || document.hidden) return false;

        const version=++sequence;
        busy=true;

        try {
            const url=new URL(cfg.feed,location.origin);
            url.searchParams.set('location_id',cfg.location);

            const full=dialog.open;

            if (!full) {
                url.searchParams.set('counts_only','1');
            } else {
                url.searchParams.set('scope',scope);
                url.searchParams.set('page',String(page));

                if (scope==='history') {
                    url.searchParams.set(
                        'date',byId('tpkDate').value
                    );
                }

                if (filter!=='all') {
                    url.searchParams.set('status',filter);
                }

                const station=byId('tpkStation').value;
                const q=byId('tpkSearch').value.trim();

                if (station) {
                    url.searchParams.set('station_id',station);
                }

                if (q) {
                    url.searchParams.set('q',q.slice(0,100));
                }
            }

            const data=await request(url);

            if (version!==sequence) return false;

            if (!full) {
                updateCounts(data);
                failed=false;
                return true;
            }

            if (!Array.isArray(data.tickets)) {
                throw new Error('استجابة المطبخ غير صالحة');
            }

            tickets=data.tickets;
            stationList=data.stations||[];
            lastPage=Number(data.pagination?.last_page||1);

            if (page>lastPage) {
                page=lastPage;
                return await load(true);
            }

            byId('tpkPageInfo').textContent=
                'صفحة '+page+' من '+lastPage+
                ' · '+Number(data.pagination?.total||0)+' تذكرة';

            byId('tpkPrev').disabled=page<=1;
            byId('tpkNext').disabled=page>=lastPage;

            lastSync=Date.now();
            failed=false;

            updateCounts(data);

            if (dialog.open) {
                updateStations();
                render();
            }

            connection('متصل · تحديث مباشر');
            return true;

        } catch(error) {
            if (version!==sequence) return false;

            failed=true;
            connection('تعذر الاتصال — إعادة المحاولة',true);

            // Keep the last successful data visible.
            if (dialog.open) render();

            return false;

        } finally {
            if (version===sequence) busy=false;
        }
    }

    async function perform(button) {
        const id=String(button.dataset.ticket||'');
        const action=button.dataset.action;

        if (!/^\d+$/.test(id)
            || !['start','ready','serve','priority'].includes(action)
            || !can(action)
            || pending.has(id)
            || failed
        ) return;

        pending.add(id);
        render();

        try {
            const options={
                method:'POST',
                headers:{
                    'X-CSRF-TOKEN':csrf
                }
            };

            if (action==='priority') {
                options.body=new URLSearchParams({
                    urgent:button.dataset.urgent||'0'
                });
            }

            const data=await request(
                cfg[action].replace('__TICKET__',id),
                options,
                15000
            );

            if (data.success!==true) {
                throw new Error('تعذر تأكيد نتيجة العملية');
            }

            message(data.message||'تم تحديث الطلب.');

            if (!await load(true)) {
                message(
                    'تم تنفيذ العملية، لكن تعذر تحديث العرض.',
                    true
                );
            }

        } catch(error) {
            failed=true;

            message(
                'تعذر تأكيد النتيجة. جاري التحقق من حالة الطلب.',
                true
            );

            const verified=await load(true);

            if (!verified) {
                connection('يجب إعادة الاتصال قبل المتابعة',true);
            }

        } finally {
            pending.delete(id);
            if (dialog.open) render();
        }
    }

    async function poll() {
        clearTimeout(pollTimer);

        await load();

        pollTimer=setTimeout(
            poll,
            dialog.open
                ? (scope==='active'?3000:15000)
                : 15000
        );
    }

    byId('tishKitchenOpen').addEventListener('click',()=>{
        if (!dialog.open) {
            dialog.showModal();
            board.scrollTop=0;
        }
        updateStations();
        render();
        load(true);
        poll();
    });

    byId('tpkClose').addEventListener('click',()=>{
        dialog.close();
    });

    byId('tpkRefresh').addEventListener('click',()=>{
        load(true);
    });

    dialog.addEventListener('close',()=>{
        clearTimeout(pollTimer);
        pollTimer=setTimeout(poll,15000);
    });


    function changeQuery() {
        board.scrollTop=0;
        page=1;
        load(true);
    }

    function changeScope(next) {
        scope=next;
        filter='all';
        page=1;

        dialog.querySelectorAll('[data-tpk-scope]')
            .forEach(b=>b.setAttribute(
                'aria-pressed',
                String(b.dataset.tpkScope===scope)
            ));

        dialog.querySelectorAll('[data-tpk-filter]')
            .forEach(b=>b.setAttribute(
                'aria-pressed',
                String(b.dataset.tpkFilter==='all')
            ));

        dialog.querySelector('.tpk-stats').hidden=
            scope==='history';

        dialog.querySelector('.tpk-history-stats').hidden=
            scope!=='history';

        byId('tpkDate').hidden=scope!=='history';

        board.scrollTop=0;
        tickets=[];
        render();
        load(true);
    }

    dialog.querySelectorAll('[data-tpk-scope]').forEach(b=>{
        b.addEventListener('click',()=>{
            changeScope(b.dataset.tpkScope);
        });
    });

    dialog.querySelectorAll('[data-tpk-filter]').forEach(b=>{
        b.addEventListener('click',()=>{
            filter=b.dataset.tpkFilter;

            dialog.querySelectorAll('[data-tpk-filter]')
                .forEach(other=>other.setAttribute(
                    'aria-pressed',
                    String(
                        other.dataset.tpkFilter===filter
                    )
                ));

            changeQuery();
        });
    });

    byId('tpkSearch').addEventListener('input',()=>{
        clearTimeout(searchTimer);
        searchTimer=setTimeout(changeQuery,300);
    });

    byId('tpkStation').addEventListener('change',changeQuery);
    byId('tpkDate').addEventListener('change',changeQuery);

    byId('tpkPrev').addEventListener('click',()=>{
        if (page>1) {
            page--;
            board.scrollTop=0;
            load(true);
        }
    });

    byId('tpkNext').addEventListener('click',()=>{
        if (page<lastPage) {
            page++;
            board.scrollTop=0;
            load(true);
        }
    });

    board.addEventListener('click',event=>{
        const button=event.target.closest('[data-action]');
        if (button) perform(button);
    });

    // Protect the active POS from its global function-key
    // shortcuts while the kitchen dialog is open.
    window.addEventListener('keydown',event=>{
        if (!dialog.open) return;

        if (/^F([1-9]|1[0-2])$/.test(event.key)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    },true);

    document.addEventListener('visibilitychange',()=>{
        if (!document.hidden) load(true);
    });

    setInterval(updateTimers,1000);
    poll();
})();
