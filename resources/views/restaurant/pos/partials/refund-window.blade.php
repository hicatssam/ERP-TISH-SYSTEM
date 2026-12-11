{{-- TISH-POS-INLINE-REFUND-WINDOW-V291274381 --}}

@can('payments.refund')

<dialog id="tirDialog" dir="rtl"
    aria-labelledby="tirTitle">

    <header class="tir-header">

        <div>
            <h2 id="tirTitle">استرداد مبلغ</h2>
            <small id="tirOrder"></small>
        </div>

        <button type="button" id="tirClose"
            aria-label="إغلاق">×</button>

    </header>

    <div class="tir-content">

        <div id="tirMessage" role="status"
            aria-live="polite"></div>

        <form id="tirForm" method="dialog" hidden>

            <div class="tir-grid">

                <div>
                    <small>قيمة الدفعة</small>
                    <strong id="tirPaid"></strong>
                </div>

                <div>
                    <small>المتاح للاسترداد</small>
                    <strong id="tirAvailable"></strong>
                </div>

            </div>

            <label for="tirAmount">المبلغ المسترد *</label>

            <div class="tir-amount-row">

                <input id="tirAmount" name="amount"
                    type="number" min="0.01"
                    step="0.01" required>

                <button type="button" id="tirMax">
                    كامل المتاح
                </button>

            </div>

            <label for="tirMethod">طريقة الاسترداد *</label>

            <select id="tirMethod"
                name="payment_method_id" required></select>

            <div id="tirAccountField" hidden>

                <label for="tirAccount">
                    حساب الصرف *
                </label>

                <select id="tirAccount"
                    name="source_payment_account_id"
                    disabled></select>

            </div>

            <label for="tirReason">سبب الاسترداد *</label>

            <textarea id="tirReason" name="reason"
                minlength="5" maxlength="500"
                rows="3" required
                placeholder="سبب إرجاع المبلغ والمرجع إن وجد..."></textarea>

            <label class="tir-confirm">

                <input id="tirConfirm"
                    type="checkbox" required>

                <span>
                    أؤكد أن المبلغ أُعيد فعليًا للعميل.
                </span>

            </label>

            <div class="tir-warning">

                النظام يسجل الاسترداد محاسبيًا،
                ولا ينفذ حوالة بنكية خارجية.

            </div>

            <button type="submit"
                id="tirSubmit" class="tir-primary">

                تأكيد تسجيل الاسترداد

            </button>

        </form>

        <button type="button" id="tirVerify"
            class="tir-primary" hidden>

            التحقق من نتيجة الاسترداد

        </button>

    </div>

    <footer class="tir-footer">

        السلة الحالية محفوظة • جميع العمليات داخل الكاشير

    </footer>

</dialog>

<style>

.tir-entry{
    padding:10px;
    margin:6px 0;
    border:1px solid #a3124030;
    border-radius:9px;
    background:var(--rb-soft,#faf5f6);
}

.tir-entry small{
    display:block;
    margin-bottom:7px;
    font-size:11px;
}

.tir-entry bdi{
    font-weight:800;
    color:#168653;
}

.tir-open{
    display:block;
    width:100%;
    min-height:40px;
    padding:9px 12px;
    border:1px solid #a3124050;
    border-radius:8px;
    background:transparent;
    color:#a31240;
    font:inherit;
    font-weight:800;
    cursor:pointer;
}

.tir-history{
    border:1px solid #8883;
    padding:10px;
    border-radius:8px;
    margin:6px 0;
    font-size:12px;
}

.tir-history summary{cursor:pointer;font-weight:800}

.tir-history-row{
    border-top:1px solid #8883;
    padding-top:8px;
    margin-top:8px;
}

.tir-history-row small{
    display:block;
    opacity:.7;
}

.tir-history-row p{
    white-space:pre-wrap;
    overflow-wrap:anywhere;
}

#tirDialog{
    width:min(500px,94vw);
    max-width:94vw;
    max-height:90dvh;
    padding:0;
    margin:auto;
    border:0;
    border-radius:15px;
    background:var(--rb-surface,#fff);
    color:var(--rb-text,#30252a);
    overflow:hidden;
    box-shadow:0 20px 75px #0004;
}

#tirDialog[open]{
    display:flex;
    flex-direction:column;
}

#tirDialog::backdrop{
    background:#25131c88;
    backdrop-filter:blur(2px);
}

#tirDialog [hidden]{
    display:none!important;
}

.tir-header{
    display:flex;
    align-items:center;
    justify-content:space-between;
    background:#871235;
    color:#fff;
    padding:14px 18px;
    flex-shrink:0;
}

.tir-header h2{
    font-size:20px;
    margin:0 0 3px;
    color:white;
}

#tirClose{
    width:36px;
    height:36px;
    background:#fff2;
    color:#fff;
    border:0;
    border-radius:8px;
    font-size:24px;
    cursor:pointer;
}

.tir-content{
    padding:16px;
    overflow:auto;
    min-height:0;
}

#tirForm{
    display:grid;
    gap:8px;
}

.tir-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:8px;
    margin-bottom:6px;
}

.tir-grid > div{
    border:1px solid #8883;
    border-radius:10px;
    padding:10px;
}

.tir-grid small{display:block;font-size:11px}

.tir-grid strong{
    display:block;
    margin-top:7px;
    font-size:20px;
    color:#168653;
}

#tirForm > label,
#tirAccountField label{
    font-size:12px;
    font-weight:800;
}

#tirForm input:not([type=checkbox]),
#tirForm select,
#tirForm textarea{
    width:100%;
    min-width:0;
    box-sizing:border-box;
    border:1px solid #8884;
    border-radius:8px;
    padding:9px 10px;
    background:transparent;
    color:inherit;
    font:inherit;
}

.tir-amount-row{
    display:flex;
    gap:6px;
}

#tirMax{
    border:1px solid #8884;
    background:transparent;
    color:inherit;
    border-radius:8px;
    padding:8px;
    white-space:nowrap;
    cursor:pointer;
}

#tirAccountField{
    display:grid;
    gap:7px;
}

.tir-confirm{
    display:flex;
    align-items:flex-start;
    gap:8px;
    margin-top:6px;
}

.tir-confirm input{
    accent-color:#a31240;
    flex-shrink:0;
}

.tir-warning,
#tirMessage:not(:empty){
    padding:10px;
    border-radius:8px;
    background:#d8942115;
    line-height:1.7;
    font-size:12px;
}

#tirMessage:not(:empty){margin-bottom:10px}

#tirMessage[data-state=success]{color:#168653}

#tirMessage[data-state=error]{color:#b42345}

.tir-primary{
    width:100%;
    border:0;
    border-radius:8px;
    background:#a31240;
    color:#fff;
    padding:12px;
    font:inherit;
    font-weight:800;
    cursor:pointer;
}

#tirDialog button:disabled{
    opacity:.5;
    cursor:not-allowed;
}

.tir-footer{
    padding:10px 16px;
    border-top:1px solid #8883;
    font-size:11px;
    opacity:.75;
    flex-shrink:0;
}

</style>

<script>
(()=>{
    const dialog=document.getElementById('tirDialog');
    if(!dialog) return;

    const $=id=>document.getElementById(id);
    const form=$('tirForm');
    const method=$('tirMethod');
    const account=$('tirAccount');

    let context=null;
    let busy=false;
    let options=[];
    let originalAccount='';
    let token='';
    let csrf='';
    let maximum=0;

    const money=n=>
        '₪'+Number(n).toFixed(2);

    const localUrl=value=>{
        const url=new URL(value,location.origin);

        if(url.origin!==location.origin){
            throw new Error('Invalid origin');
        }

        return url;
    };

    function message(text,state=''){
        $('tirMessage').textContent=text;
        $('tirMessage').dataset.state=state;
    }

    function setBusy(value){

        busy=value;

        $('tirClose').disabled=value;
        $('tirSubmit').disabled=value;
        $('tirVerify').disabled=value;

        form.querySelectorAll(
            'input,textarea,select,button'
        ).forEach(node=>{
            node.disabled=value;
        });

        if(!value) syncAccount();
    }

    function storageKey(){
        return 'tish-inline-refund:'
            +context.location+':'+context.payment;
    }

    async function request(url,settings={}){
        const controller=new AbortController();
        const timer=setTimeout(
            ()=>controller.abort(),20000
        );

        try{
            return await fetch(url,{
                credentials:'same-origin',
                cache:'no-store',
                ...settings,
                signal:controller.signal
            });
        }finally{
            clearTimeout(timer);
        }
    }

    function syncAccount(){

        const banking=method.selectedOptions[0]
            ?.dataset.banking==='1';

        const old=account.value;

        account.replaceChildren(
            new Option('اختر حساب الصرف','')
        );

        if(banking){

            options.filter(
                row=>row.method===method.value
            ).forEach(row=>{
                account.add(
                    new Option(row.text,row.value)
                );
            });

            const eligible=Array.from(account.options);

            if(eligible.some(o=>o.value===old)&&old){
                account.value=old;
            }else if(
                eligible.some(o=>o.value===originalAccount)
            ){
                account.value=originalAccount;
            }
        }

        $('tirAccountField').hidden=!banking;

        account.disabled=!banking||busy;
        account.required=banking;

        $('tirSubmit').disabled=busy
            || !method.value
            || (banking&&account.options.length<2);
    }

    async function loadForm(){

        // Read the original authorized form without
        // opening or rendering its page.

        const response=await request(context.source,{
            redirect:'error',
            headers:{Accept:'text/html'}
        });

        if(!response.ok){
            throw new Error('Original form unavailable');
        }

        const doc=new DOMParser().parseFromString(
            await response.text(),'text/html'
        );

        const source=doc.getElementById(
            'orderRefund'+context.payment
        )?.querySelector('form');

        if(!source){
            throw new Error('Refund no longer available');
        }

        const action=localUrl(
            source.getAttribute('action')
        );

        if(action.href!==context.action.href){
            throw new Error('Action mismatch');
        }

        const amount=source.elements.namedItem('amount');

        const sourceMethod=source.elements.namedItem(
            'payment_method_id'
        );

        const sourceAccount=source.elements.namedItem(
            'source_payment_account_id'
        );

        token=source.elements.namedItem(
            'request_token'
        )?.value||'';

        csrf=source.elements.namedItem('_token')?.value||'';

        maximum=Number(amount?.max);

        if(!token||!csrf||!sourceMethod
            ||!Number.isFinite(maximum)||maximum<=0){
            throw new Error('Invalid refund form');
        }

        $('tirAmount').max=maximum.toFixed(2);
        $('tirAmount').value='';

        $('tirPaid').textContent=money(context.amount);
        $('tirAvailable').textContent=money(maximum);

        method.replaceChildren(
            new Option('اختر طريقة الاسترداد','')
        );

        Array.from(sourceMethod.options)
            .filter(o=>o.value&&!o.disabled)
            .forEach(o=>{

                const option=new Option(
                    o.textContent.trim(),o.value
                );

                option.dataset.banking=
                    o.dataset.banking||'0';

                method.add(option);
            });

        method.value=sourceMethod.value;

        originalAccount=
            sourceAccount?.dataset.original||'';

        options=Array.from(sourceAccount?.options||[])
            .filter(o=>o.value&&!o.disabled)
            .map(o=>({
                value:o.value,
                method:o.dataset.method,
                text:o.textContent.trim()
            }));

        form.hidden=false;

        syncAccount();

        message('');
    }

    async function verifyResult(){

        const url=new URL(context.status.href);

        url.searchParams.set('request_token',token);
        url.searchParams.set(
            'location_id',context.location
        );

        const response=await request(url,{
            redirect:'error',
            headers:{Accept:'application/json'}
        });

        if(!response.ok){
            throw new Error('Verification failed');
        }

        const result=await response.json();

        if(result.found===true){

            sessionStorage.removeItem(storageKey());

            form.hidden=true;
            $('tirVerify').hidden=true;

            message(
                'تم تسجيل استرداد '+money(result.amount)
                    +' بنجاح — رقم العملية #'
                    +result.refund_id,
                'success'
            );

            // Use the existing drawer refresh.
            // Never reload the POS or clear its cart.

            $('rbRefreshRecentOrders')?.click();

            document.dispatchEvent(
                new CustomEvent('tish:refund-confirmed')
            );

            return true;
        }

        return false;
    }

    function uncertain(){

        form.hidden=true;

        $('tirVerify').hidden=false;

        message(
            'لم يتم تأكيد نتيجة التسجيل بعد. '
            +'لا تعِد الاسترداد قبل التحقق من العملية.',
            'error'
        );
    }

    document.addEventListener('click',async event=>{

        const trigger=event.target.closest?.(
            '[data-tir-payment]'
        );

        if(!trigger) return;

        event.preventDefault();
        event.stopImmediatePropagation();

        if(busy||dialog.open) return;

        try{

            const d=trigger.dataset;

            if(!/^\d+$/.test(d.tirPayment)) return;

            context={
                payment:d.tirPayment,
                location:d.tirLocation,
                order:d.tirOrder,
                amount:Number(d.tirAmount),
                source:localUrl(d.tirSource),
                action:localUrl(d.tirAction),
                status:localUrl(d.tirStatus)
            };

            form.reset();
            form.hidden=true;
            $('tirVerify').hidden=true;

            $('tirOrder').textContent=context.order;

            const host=document.fullscreenElement
                ||document.body;

            host.append(dialog);

            dialog.showModal();

            setBusy(true);

            const existing=sessionStorage.getItem(
                storageKey()
            );

            if(existing){

                token=existing;
                uncertain();

                if(await verifyResult()) return;

            }else{

                message('جاري تحميل بيانات الاسترداد...');

                await loadForm();
            }

        }catch(error){

            message(
                'تعذر تحميل الاسترداد أو التحقق منه. '
                +'أغلق النافذة وحاول التحقق مرة أخرى.',
                'error'
            );

        }finally{

            setBusy(false);
        }
    },true);

    method.addEventListener('change',syncAccount);

    $('tirMax').addEventListener('click',()=>{
        $('tirAmount').value=maximum.toFixed(2);
    });

    form.addEventListener('submit',async event=>{

        event.preventDefault();

        if(busy||form.hidden||!context) return;

        const reason=$('tirReason').value.trim();
        const amount=Number($('tirAmount').value);

        if(reason.length<5||reason.length>500
            || !Number.isFinite(amount)
            || amount<=0||amount>maximum
            || !$('tirConfirm').checked
            || !form.reportValidity()){

            message(
                'راجع المبلغ والسبب وتأكيد إرجاع المال.',
                'error'
            );

            return;
        }

        let savedPending=false;

        try{

            if(sessionStorage.getItem(storageKey())){
                uncertain();
                return;
            }

            const body=new FormData(form);

            body.set('_token',csrf);
            body.set('request_token',token);
            body.set('reason',reason);

            body.set(
                'order_refund_payment_id',
                context.payment
            );

            sessionStorage.setItem(
                storageKey(),token
            );

            savedPending=true;

            setBusy(true);

            message('جاري تسجيل الاسترداد...');

            let rejected=false;
            let errorMessage='';

            try{

                const response=await request(
                    context.action,{
                        method:'POST',
                        body,
                        redirect:'manual',
                        headers:{
                            Accept:'application/json',
                            'X-CSRF-TOKEN':csrf,
                            'X-Requested-With':'XMLHttpRequest'
                        }
                    }
                );

                if([403,419,422].includes(response.status)){

                    const data=await response.json();

                    rejected=true;

                    errorMessage=Object.values(
                        data.errors||{}
                    ).flat().join(' ')
                        || data.message
                        || 'تعذر تسجيل الاسترداد.';
                }

            }catch(error){
                // A network error does not prove
                // that the financial operation failed.
            }

            if(await verifyResult()) return;

            if(rejected){

                sessionStorage.removeItem(storageKey());

                savedPending=false;

                form.hidden=false;

                $('tirConfirm').checked=false;

                message(errorMessage,'error');

                return;
            }

            uncertain();

        }catch(error){

            if(savedPending){

                uncertain();

            }else{

                message(
                    'تعذر تجهيز العملية؛ لم يتم إرسال الاسترداد.',
                    'error'
                );
            }

        }finally{

            setBusy(false);
        }
    });

    $('tirVerify').addEventListener('click',async()=>{

        if(busy) return;

        setBusy(true);

        try{

            if(!await verifyResult()) uncertain();

        }catch(error){

            uncertain();

        }finally{

            setBusy(false);
        }
    });

    $('tirClose').addEventListener('click',()=>{

        if(!busy) dialog.close();
    });

    dialog.addEventListener('cancel',event=>{

        if(busy) event.preventDefault();
    });

})();
</script>

@endcan
