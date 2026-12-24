{{-- TISH-POS-V2-COMMAND-CENTER-V29127431 --}}

@php
    $v2Actor = auth()->user();

    $v2Can = fn(string $action): bool =>
        \App\Support\PosPermissions::allows($v2Actor, $action);

    $v2Tools = [
        [
            'group'=>'الطلبات',
            'label'=>'جميع الطلبات',
            'icon'=>'▤',
            'target'=>'rbV6OrdersBtn',
            'allowed'=>$v2Can('orders.recent')
        ],
        [
            'group'=>'الطلبات',
            'label'=>'طلبات QR والسجل',
            'icon'=>'▦',
            'target'=>'rbQrOrdersBtn',
            'allowed'=>$v2Can('qr.view')
        ],
        [
            'group'=>'الطلبات',
            'label'=>'المسودات',
            'icon'=>'▧',
            'target'=>'rbDraftListBtn',
            'allowed'=>$v2Can('drafts.view')
        ],
        [
            'group'=>'الطلبات',
            'label'=>'متابعة الطلبات',
            'icon'=>'◷',
            'target'=>'tishFollowupBtn',
            'allowed'=>$v2Can('followup.view')
        ],
        [
            'group'=>'التشغيل',
            'label'=>'إدارة الطاولات',
            'icon'=>'▥',
            'target'=>'rbTableOrderBtn',
            'allowed'=>$v2Can('orders.create')
        ],
        [
            'group'=>'التشغيل',
            'label'=>'توفر الأصناف',
            'icon'=>'□',
            'target'=>'rbManageAvailabilityBtn',
            'allowed'=>$v2Can('availability.manage')
        ],
        [
            'group'=>'المالية والتقارير',
            'label'=>'الفواتير وإعادة الطباعة',
            'icon'=>'▤',
            'target'=>'rbReceiptsBtn',
            'allowed'=>$v2Can('receipts.search')
        ],
        [
            'group'=>'الإعدادات',
            'label'=>'شاشة الزبون',
            'icon'=>'▣',
            'target'=>'rbCustomerScreenBtn',
            'allowed'=>$v2Can('customer_screen.view')
        ],
    ];

    $v2Links = [
        [
            'group'=>'المالية والتقارير',
            'label'=>'مركز التقارير الشامل',
            'route'=>'restaurant.pos.report-center',
            'allowed'=>\App\Http\Controllers\Restaurant\PosReportCenterController::allows($v2Actor)
        ],

        [
            'group'=>'التشغيل',
            'label'=>'المراقبة التشغيلية',
            'route'=>'restaurant.pos.operations-center',
            'allowed'=>\App\Http\Controllers\Restaurant\PosOperationsCenterController::allows($v2Actor)
        ],

        [
            'group'=>'المالية والتقارير',
            'label'=>'المركز المالي للكاشير',
            'route'=>'restaurant.pos.finance-center',
            'allowed'=>\App\Http\Controllers\Restaurant\PosFinanceCenterController::allows($v2Actor)
        ],


        [
            'group'=>'الطلبات',
            'label'=>'مركز الطلبات الموحد',
            'route'=>'restaurant.pos.order-center',
            'allowed'=>$v2Can('orders.recent')
                && $v2Can('orders.details')
                && \Illuminate\Support\Facades\Gate::allows(
                    'viewAny', \App\Models\Order::class
                )
        ],
        [
            'group'=>'التشغيل',
            'label'=>'مراقبة المطبخ',
            'route'=>'kitchen.tickets.index',
            'allowed'=>$v2Actor->can('kitchen.view')
                && $v2Can('kitchen.view_queued')
        ],
        [
            'group'=>'التشغيل',
            'label'=>'مخزون الفرع',
            'route'=>'inventory.index',
            'allowed'=>$v2Actor->can('inventory.view')
        ],
        [
            'group'=>'التشغيل',
            'label'=>'إدارة الطاولات الكاملة',
            'route'=>'restaurant.tables.index',
            'allowed'=>$v2Actor->can('restaurant_tables.view')
        ],
        [
            'group'=>'المالية والتقارير',
            'label'=>'العملاء والحسابات',
            'route'=>'customers.index',
            'allowed'=>$v2Actor->can('customers.view')
        ],
        [
            'group'=>'المالية والتقارير',
            'label'=>'المصروفات',
            'route'=>'costing.expenses.index',
            'allowed'=>$v2Actor->can('expenses.view')
        ],
        [
            'group'=>'المالية والتقارير',
            'label'=>'طرق الدفع',
            'route'=>'payment-methods.index',
            'allowed'=>$v2Actor->can('payment_methods.view')
        ],

        [
            'group'=>'المالية والتقارير',
            'label'=>'سجل QR الكامل / PDF',
            'route'=>'restaurant.pos.qr-history',
            'allowed'=>$v2Can('qr.view')
                && $v2Can('orders.details')
        ],
        [
            'group'=>'المالية والتقارير',
            'label'=>'إدارة الوردية',
            'route'=>'cash-sessions.index',
            // The cashier role works from the shift button instead of this page.
            'allowed'=>$v2Actor->can('cash_sessions.manage')
                && ! \App\Support\TishCashierMode::applies($v2Actor)
        ],
        [
            'group'=>'المالية والتقارير',
            'label'=>'مركز التقارير',
            'route'=>'reports.index',
            'allowed'=>$v2Actor->can('reports.view')
        ],
    ];
@endphp

<button type="button"
    class="rb-btn rb-btn-light tish-v2-launcher"
    id="tishV2Launcher"
    title="مركز عمليات الكاشير"
    aria-haspopup="dialog">
    <span aria-hidden="true">▦</span>
    مركز العمليات
</button>

<dialog id="tishV2Center"
    class="tish-v2-center"
    dir="rtl"
    aria-labelledby="tishV2Title"
    data-pref-key="tish-pos-v2:{{ auth()->id() }}:{{ $location->id }}">

    <header class="tish-v2-header">
        <div>
            <small>TISH POS V2</small>
            <h2 id="tishV2Title">مركز عمليات المطعم</h2>
            <span>{{ $location->name }}</span>
        </div>

        <button type="button"
            id="tishV2Close"
            class="tish-v2-close"
            aria-label="إغلاق">
            ×
        </button>
    </header>

    <div class="tish-v2-content">

        <div class="tish-v2-toolbar">

            <input type="search"
                id="tishV2Search"
                placeholder="ابحث عن عملية..."
                aria-label="البحث عن عملية">

            <button type="button"
                id="tishV2Customize">
                تخصيص الأدوات
            </button>

            <button type="button"
                id="tishV2Reset"
                hidden>
                استعادة الكل
            </button>

        </div>

        <p id="tishV2Help" hidden>
            اختر الأدوات التي تريد ظهورها في مركز العمليات.
            التخصيص لا يغير صلاحيات المستخدم.
        </p>

        @foreach([
            'الطلبات',
            'التشغيل',
            'المالية والتقارير',
            'الإعدادات'
        ] as $group)

            <section class="tish-v2-section">

                <h3>{{ $group }}</h3>

                <div class="tish-v2-grid">

                    @foreach($v2Tools as $tool)

                        @continue(!$tool['allowed']
                            || $tool['group'] !== $group)

                        <div class="tish-v2-tool"
                            data-key="{{ $tool['target'] }}"
                            data-label="{{ $tool['label'] }}">

                            <button type="button"
                                data-native-target="{{ $tool['target'] }}">

                                <span class="tish-v2-icon"
                                    aria-hidden="true">
                                    {{ $tool['icon'] }}
                                </span>

                                <strong>{{ $tool['label'] }}</strong>

                                <small>فتح داخل الكاشير</small>

                            </button>

                        </div>

                    @endforeach

                    @foreach($v2Links as $tool)

                        @continue(!$tool['allowed']
                            || $tool['group'] !== $group
                            || !\Illuminate\Support\Facades\Route::has(
                                $tool['route']
                            ))

                        <div class="tish-v2-tool"
                            data-key="{{ $tool['route'] }}"
                            data-label="{{ $tool['label'] }}">

                            <a href="{{ route(
                                    $tool['route'],
                                    ['location_id'=>$location->id]
                                ) }}"
                                target="_blank"
                                rel="noopener"
                                @if(in_array($tool['route'],[
        'restaurant.pos.order-center',
        'restaurant.pos.finance-center',
        'restaurant.pos.operations-center',
        'restaurant.pos.report-center',
    ],true))
                                    data-v2-internal="1"
                                @endif>

                                <span class="tish-v2-icon"
                                    aria-hidden="true">↗</span>

                                <strong>{{ $tool['label'] }}</strong>

                                <small>فتح الصفحة المعتمدة</small>

                            </a>

                        </div>

                    @endforeach

                </div>

            </section>

        @endforeach

        <p id="tishV2Empty" hidden>
            لا توجد أدوات مطابقة.
        </p>

    </div>

    <footer class="tish-v2-footer">
        جميع العمليات تخضع لصلاحيات المستخدم الحالية.
    </footer>

</dialog>

<style>
.tish-v2-launcher{
    font-weight:900!important;
    color:#a31240!important;
    border:1px solid #a3124033!important;
}

.tish-v2-center{
    width:min(920px,96vw);
    max-width:96vw;
    max-height:90dvh;
    padding:0;
    margin:auto;
    border:1px solid #e5dce0;
    border-radius:18px;
    background:#fff;
    color:#30252a;
    box-shadow:0 25px 80px #0004;
    font-family:inherit;
}

.tish-v2-center::backdrop{
    background:#23131c88;
    backdrop-filter:blur(3px);
}

.tish-v2-header{
    background:linear-gradient(120deg,#72112f,#a31240);
    color:#fff;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:20px;
    gap:15px;
}

.tish-v2-header h2{
    color:#fff;
    margin:5px 0;
    font-size:22px;
}

.tish-v2-close{
    border:0;
    border-radius:10px;
    width:40px;
    height:40px;
    font-size:24px;
    color:#fff;
    background:#ffffff22;
    cursor:pointer;
}

.tish-v2-content{
    padding:20px;
    overflow:auto;
}

.tish-v2-toolbar{
    display:flex;
    flex-wrap:wrap;
    gap:8px;
    margin-bottom:18px;
}

.tish-v2-toolbar input,
.tish-v2-toolbar button{
    border:1px solid #e4d9de;
    border-radius:9px;
    padding:10px 12px;
    font:inherit;
    background:#fff;
    color:#30252a;
}

.tish-v2-toolbar input{
    flex:1;
    min-width:150px;
}

.tish-v2-toolbar button{
    cursor:pointer;
    color:#a31240;
    font-weight:700;
}

.tish-v2-section{
    margin-bottom:20px;
}

.tish-v2-section h3{
    font-size:14px;
    margin:0 0 9px;
    color:#871235;
}

.tish-v2-grid{
    display:grid;
    grid-template-columns:
        repeat(auto-fit,minmax(160px,1fr));
    gap:10px;
}

.tish-v2-tool{
    border:1px solid #eadfe4;
    border-radius:12px;
    overflow:hidden;
    background:#faf7f8;
}

.tish-v2-tool > button,
.tish-v2-tool > a{
    border:0;
    width:100%;
    box-sizing:border-box;
    background:transparent;
    color:#30252a;
    text-decoration:none;
    display:flex;
    flex-direction:column;
    align-items:flex-start;
    gap:6px;
    padding:13px;
    cursor:pointer;
    text-align:right;
    font:inherit;
}

.tish-v2-tool > button:hover,
.tish-v2-tool > a:hover{
    background:#a312400a;
}

.tish-v2-tool small{
    color:#75656c;
    font-size:10px;
}

.tish-v2-icon{
    font-size:22px;
    color:#a31240;
}

.tish-v2-pref{
    padding:8px 12px;
    display:flex;
    gap:8px;
    align-items:center;
    border-top:1px solid #eadfe4;
    font-size:12px;
}

.tish-v2-footer{
    border-top:1px solid #eadfe4;
    padding:12px 20px;
    color:#75656c;
    font-size:11px;
}

.tish-v2-center [hidden]{
    display:none!important;
}

@@media(max-width:600px){
    .tish-v2-content{padding:12px}
    .tish-v2-grid{
        grid-template-columns:repeat(2,minmax(0,1fr))
    }
    .tish-v2-header h2{font-size:18px}
}

</style>

<script>
(function(){
    function boot(){

        const dialog=document.getElementById('tishV2Center');
        const launcher=document.getElementById('tishV2Launcher');

        if(!dialog || !launcher) return;

        const search=document.getElementById('tishV2Search');
        const customize=document.getElementById('tishV2Customize');
        const reset=document.getElementById('tishV2Reset');

        const tools=[...dialog.querySelectorAll('.tish-v2-tool')];

        const storageKey=dialog.dataset.prefKey;

        let hidden=new Set();
        let editing=false;

        try{
            const saved=JSON.parse(
                localStorage.getItem(storageKey)||'[]'
            );

            if(Array.isArray(saved)){
                hidden=new Set(saved.filter(x=>typeof x==='string'));
            }
        }catch(e){}

        function persist(){
            try{
                localStorage.setItem(
                    storageKey,
                    JSON.stringify([...hidden])
                );
            }catch(e){}
        }

        function nativeAvailable(card){

            const trigger=card.querySelector('[data-native-target]');

            if(!trigger) return true;

            const original=document.getElementById(
                trigger.dataset.nativeTarget
            );

            return !!original
                && !original.hidden
                && getComputedStyle(original).display!=='none';
        }

        function render(){

            const query=search.value.trim().toLowerCase();

            let count=0;

            tools.forEach(card=>{

                const key=card.dataset.key;

                const available=nativeAvailable(card);

                const match=card.dataset.label
                    .toLowerCase().includes(query);

                card.hidden=!(
                    available
                    && match
                    && (editing || !hidden.has(key))
                );

                const checkbox=card.querySelector('input');

                if(checkbox){
                    checkbox.checked=!hidden.has(key);
                    checkbox.parentElement.hidden=!editing;
                }

                if(!card.hidden) count++;
            });

            dialog.querySelectorAll(
                '.tish-v2-section'
            ).forEach(section=>{
                section.hidden=![...section.querySelectorAll(
                    '.tish-v2-tool'
                )].some(card=>!card.hidden);
            });

            reset.hidden=!editing;

            document.getElementById(
                'tishV2Help'
            ).hidden=!editing;

            document.getElementById(
                'tishV2Empty'
            ).hidden=count!==0;
        }

        tools.forEach(card=>{

            const target=card.querySelector(
                '[data-native-target]'
            );

            if(target){

                target.addEventListener('click',()=>{

                    if(editing) return;

                    const original=document.getElementById(
                        target.dataset.nativeTarget
                    );

                    if(!nativeAvailable(card)
                        || original.disabled) return;

                    dialog.close();

                    original.click();
                });
            }

            card.querySelector('a')?.addEventListener(
                'click',event=>{
                    if(editing) event.preventDefault();
                }
            );

            const label=document.createElement('label');
            label.className='tish-v2-pref';
            label.hidden=true;

            const checkbox=document.createElement('input');
            checkbox.type='checkbox';

            checkbox.checked=!hidden.has(card.dataset.key);

            checkbox.addEventListener('change',()=>{

                if(checkbox.checked){
                    hidden.delete(card.dataset.key);
                }else{
                    hidden.add(card.dataset.key);
                }

                persist();
                render();
            });

            label.append(
                checkbox,
                document.createTextNode('إظهار الأداة')
            );

            card.append(label);
        });

        launcher.addEventListener('click',()=>{

            const host=document.fullscreenElement||document.body;

            if(dialog.parentElement!==host){
                host.append(dialog);
            }

            editing=false;
            customize.textContent='تخصيص الأدوات';

            search.value='';

            render();

            if(!dialog.open) dialog.showModal();

            search.focus();
        });

        document.getElementById(
            'tishV2Close'
        ).addEventListener('click',()=>dialog.close());

        search.addEventListener('input',render);

        customize.addEventListener('click',()=>{

            editing=!editing;

            customize.textContent=editing
                ?'تم التخصيص'
                :'تخصيص الأدوات';

            render();
        });

        reset.addEventListener('click',()=>{

            hidden.clear();
            persist();
            render();
        });

        document.addEventListener('keydown',event=>{

            if(!event.altKey
                || event.ctrlKey
                || event.metaKey
                || event.shiftKey
                || event.repeat
                || event.defaultPrevented) return;

            if(event.target?.closest?.(
                'input,textarea,select,[contenteditable="true"]'
            )) return;

            if(document.querySelector('dialog[open]')) return;

            const checkout=document.getElementById(
                'rbPaymentArrangement'
            );

            if(checkout?.getClientRects().length) return;

            const shortcuts={
                KeyG:'tishV2QuickHospitality',
                KeyQ:'rbQrOrdersBtn',
                KeyT:'rbTableOrderBtn',
                KeyR:'tishV2Launcher'
            };

            const id=shortcuts[event.code];

            if(!id) return;

            const button=document.getElementById(id);

            if(!button || button.hidden || button.disabled
                || (!button.getClientRects().length
                    && !button.closest('.rb-pos-more-tools-items'))) return;

            event.preventDefault();
            button.click();
        });
    }

    if(document.readyState==='loading'){
        document.addEventListener('DOMContentLoaded',boot);
    }else{
        boot();
    }
})();
</script>


{{-- TISH POS V2 INTERNAL ORDER WINDOW --}}

<style>
#tishV2OrderWindow{
    padding:0;
    border:0;
    border-radius:15px;
    width:min(1450px,96vw);
    height:92dvh;
    max-width:96vw;
    max-height:92dvh;
    overflow:hidden;
    margin:auto;
}
#tishV2OrderWindow[open]{
    display:flex;
    flex-direction:column;
}
#tishV2OrderWindow::backdrop{background:#23131c88}
#tishV2OrderWindow header{
    background:#871235;
    color:#fff;
    padding:12px 18px;
    display:flex;
    gap:12px;
    justify-content:space-between;
    align-items:center;
}
#tishV2OrderWindow iframe{
    border:0;
    width:100%;
    flex:1;
    min-height:0;
    background:#fff;
}
#tishV2OrderWindow button{
    border:0;
    color:#fff;
    background:#ffffff22;
    padding:8px 14px;
    border-radius:8px;
    cursor:pointer;
}
#tishV2OrderWindow a{color:#fff}
</style>

<script>
(function(){

    document.addEventListener('click',event=>{

        const link=event.target.closest?.(
            '#tishV2Center a[data-v2-internal]'
        );

        if(!link || event.defaultPrevented
            || event.ctrlKey || event.metaKey
            || event.shiftKey || event.altKey) return;

        const url=new URL(link.href,window.location.origin);

        if(url.origin!==window.location.origin) return;

        if(typeof HTMLDialogElement==='undefined'
            || !HTMLDialogElement.prototype.showModal) return;

        event.preventDefault();

        const center=document.getElementById('tishV2Center');

        let dialog=document.getElementById('tishV2OrderWindow');

        if(!dialog){

            dialog=document.createElement('dialog');
            dialog.id='tishV2OrderWindow';
            dialog.dir='rtl';
            dialog.setAttribute(
                'aria-label','مركز الطلبات الموحد'
            );

            const header=document.createElement('header');
            const title=document.createElement('strong');
            title.textContent='مركز الطلبات الموحد';

            const external=document.createElement('a');
            external.target='_blank';
            external.rel='noopener';
            external.textContent='فتح مستقل';
            external.dataset.orderExternal='1';

            const close=document.createElement('button');
            close.type='button';
            close.textContent='إغلاق ×';

            close.addEventListener(
                'click',()=>dialog.close()
            );

            const frame=document.createElement('iframe');
            frame.title='سجل الطلبات الموحد';

            header.append(title,external,close);
            dialog.append(header,frame);

            dialog.addEventListener('close',()=>{

                frame.src='about:blank';

                if(center && !center.open){
                    center.showModal();
                }
            });
        }

        const host=document.fullscreenElement||document.body;

        if(dialog.parentElement!==host){
            host.append(dialog);
        }

        dialog.querySelector(
            '[data-order-external]'
        ).href=url.href;

        dialog.querySelector('header strong').textContent =
            url.pathname.endsWith('/report-center')
                ? 'مركز التقارير الشامل'
                : url.pathname.endsWith('/operations-center')
                    ? 'المراقبة التشغيلية'
                : url.pathname.endsWith('/finance-center')
                    ? 'المركز المالي للكاشير'
                    : 'مركز الطلبات الموحد';

        dialog.querySelector('iframe').src=url.href;

        if(center?.open) center.close();

        if(!dialog.open) dialog.showModal();

    });

})();
</script>
