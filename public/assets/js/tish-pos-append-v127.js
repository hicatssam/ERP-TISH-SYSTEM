
(function(){

const el=id=>document.getElementById(id);
const modal=el('ta36Dialog');

if(!modal)return;

const product=el('ta36Product');
const variant=el('ta36Variant');
const qty=el('ta36Qty');
const mods=el('ta36Modifiers');
const notes=el('ta36Notes');
const save=el('ta36Save');
const print=el('ta36Print');

let url=null;
let data=null;
let busy=false;
let pending=null;
let completed=false;

let storageKey=null;

// TISH-HOSPITALITY-PRODUCT-V1

let hospitalityContext = null;
let hospitalitySending = false;

const hospitalityReason = document.createElement('textarea');

hospitalityReason.placeholder = 'سبب اعتماد الضيافة';
hospitalityReason.maxLength = 300;
hospitalityReason.minLength = 3;
hospitalityReason.rows = 2;
hospitalityReason.hidden = true;

hospitalityReason.style.cssText =
    'width:100%;box-sizing:border-box;padding:10px;' +
    'border:1px solid #15803d;border-radius:8px';

save.before(hospitalityReason);

function hospitalityStorageKey() {
    return 'tish-hospitality-v1:' + url.pathname;
}

function resetHospitalityMode() {
    hospitalityContext = null;
    hospitalityReason.hidden = true;
    hospitalityReason.disabled = false;
    hospitalityReason.value = '';
}



const money=n=>'₪'+Number(n||0).toFixed(2);

function feedback(msg,error=false){
    el('ta36Feedback').textContent=msg;
    el('ta36Feedback').style.color=error?'#b91c1c':'#168044';
}

function option(value,label){
    return new Option(label,String(value));
}


// TISH-APPEND-UI-V36.2

function renderBalance(number,balance){

    const target=el('ta36Order');

    target.replaceChildren();

    const heading=document.createElement('div');

    heading.className='ta36-number';
    heading.textContent=number;

    target.append(heading);

    for(const [label,value,cls] of [
        ['الإجمالي',balance.total,'total'],
        ['المدفوع',balance.paid,'paid'],
        ['المتبقي',balance.remaining,'remaining']
    ]){

        const box=document.createElement('div');
        box.className='ta36-stat '+cls;

        const caption=document.createElement('small');
        caption.textContent=label;

        const amount=document.createElement('strong');
        amount.textContent=money(value);

        box.append(caption,amount);

        target.append(box);
    }
}

function makeStepper(input){

    const wrap=document.createElement('div');
    wrap.className='ta36-stepper';

    input.replaceWith(wrap);

    function button(symbol,delta,label){

        const b=document.createElement('button');

        b.type='button';
        b.className='ta36-step-btn';
        b.textContent=symbol;
        b.setAttribute('aria-label',label);

        b.addEventListener('click',()=>{

            if(input.disabled)return;

            const min=input.min===''?0:Number(input.min);
            const max=input.max===''?10000:Number(input.max);

            let value=Number(input.value)||0;

            value=Math.min(
                max,Math.max(min,value+delta)
            );

            input.value=String(
                Math.round(value*1000)/1000
            );

            input.dispatchEvent(
                new Event('input',{bubbles:true})
            );
        });

        return b;
    }

    wrap.append(
        button('−',-1,'تقليل الكمية'),
        input,
        button('+',1,'زيادة الكمية')
    );

    return wrap;
}

makeStepper(qty);

// TISH-BATCH-CART-V62


const batchCart = [];

// TISH-BATCH-DRAFT-V83

const batchDrafts = new Map();

// TISH-DRAFT-LIFECYCLE-V88
let restoringBatchDraft = false;

// TISH-DRAFT-GUARD-V91
let draftConflict = false;

function rememberBatchDraft(){
    if(restoringBatchDraft || draftConflict)return;
    if(!storageKey || !batchEnabled ||
       pending || completed || !data)return;

    if(!batchCart.length){
        batchDrafts.delete(storageKey);
        return;
    }

    batchDrafts.set(storageKey,{
        expectedTotal:Number(data.balance.total),
        items:JSON.parse(JSON.stringify(batchCart))
    });
}

function restoreBatchDraft(){
    if(!storageKey || !batchEnabled ||
       pending || !data)return false;

    const draft=batchDrafts.get(storageKey);

    if(!draft)return false;

    if(draft.expectedTotal !== Number(data.balance.total)){
        draftConflict=false;
        try{if(storageKey && typeof batchDrafts!=="undefined"){batchDrafts.delete(storageKey);}}catch(_){}
        return false;

        batchCart.splice(
            0,batchCart.length,
            ...JSON.parse(JSON.stringify(draft.items))
        );

        feedback(
            'تغير الحساب منذ تجهيز الإضافات. يجب مراجعة المسودة.',
            true
        );
        return false;
    }

    batchCart.splice(
        0,batchCart.length,
        ...JSON.parse(JSON.stringify(draft.items))
    );

    syncBatchControls();

    return true;
}


const batchBox = document.createElement('section');
batchBox.hidden = true;
batchBox.style.cssText =
    'border:1px solid #ddd;border-radius:10px;padding:12px;margin:10px 0';

const batchTitle = document.createElement('strong');
batchTitle.textContent = 'الإضافات الجديدة';

const batchList = document.createElement('div');

const batchTotal = document.createElement('strong');
batchTotal.style.cssText =
    'display:block;padding:10px 0;color:#861238';

batchBox.append(batchTitle,batchList,batchTotal);



// TISH-INLINE-CONTROLS-V87

document.addEventListener('tish:inline-batch-change',event=>{
    const d=event.detail;

    if(!d || !batchEnabled || !url ||
       busy || pending || completed || draftConflict ||
       d.orderPath!==url.pathname)return;

    const index=Number(d.index);

    if(!Number.isInteger(index) ||
       index<0 || index>=batchCart.length)return;

    const line=batchCart[index];

    // TISH-V126-SAFE-DRAFT-NOTES
    if(d.action==='note'){
        if(Number(d.product_id)!==Number(line.product_id))return;
        if(typeof d.note!=='string')return;
        if(d.note.length>500)return;

        line.kitchen_notes=d.note.trim();
        syncBatchControls();
        return;
    }

    if(d.product_id!==undefined &&
       Number(d.product_id)!==Number(line.product_id))return;

    if(d.action==='plus'){
        line.quantity=Math.min(
            10000,
            Math.round((Number(line.quantity)+1)*1000)/1000
        );
    }else if(d.action==='minus'){
        if(Number(line.quantity)<=1){
            batchCart.splice(index,1);
        }else{
            line.quantity=Math.round(
                (Number(line.quantity)-1)*1000
            )/1000;
        }
    }else if(d.action==='remove'){
        batchCart.splice(index,1);
    }else{
        return;
    }

    syncBatchControls();
});


// TISH-INLINE-SAVE-V89


// TISH-SIMPLE-POS-V99

document.addEventListener(
    'tish:inline-batch-save',
    async event=>{

        const d=event.detail;

        if(!d || !batchEnabled || !url || !data ||
           busy || completed || draftConflict ||
           d.orderPath!==url.pathname)return;

        if(pending){

            if(!modal.open)modal.showModal();

            renderRecoveryV96();

            return;
        }

        if(!batchCart.length)return;

        busy=true;
        syncBatchControls();

        let ready=false;

        try{

            const response=await fetch(url,{
                credentials:'same-origin',
                cache:'no-store',
                headers:{Accept:'application/json'}
            });

            const current=await response.json();

            if(!response.ok ||
               current.batch_append_enabled!==true){

                throw Error(
                    current.message ||
                    'تعذر التحقق من الفاتورة.'
                );
            }

            if(current.order_number!==data.order_number ||
               Number(current.balance.total)!==
               Number(data.balance.total)){

                draftConflict=true;

                throw Error(
                    'تغير الحساب. راجع الإضافات قبل الحفظ.'
                );
            }

            // Verify product and option prices.

            for(const line of batchCart){

                const p=(current.products||[]).find(
                    x=>Number(x.id)===Number(line.product_id)
                );

                if(!p){
                    draftConflict=true;
                    throw Error('أحد الأصناف لم يعد متاحاً.');
                }

                const v=(p.variants||[]).find(
                    x=>Number(x.id)===
                       Number(line.product_variant_id)
                );

                if(line.product_variant_id && !v){
                    draftConflict=true;
                    throw Error('تغيرت خيارات أحد الأصناف.');
                }

                let price=Number(v?.price ?? p.price);

                const groups=(p.modifier_groups||[])
                    .filter(g=>!g.product_variant_id ||
                        Number(g.product_variant_id)===
                        Number(line.product_variant_id));

                for(const m of line.modifiers||[]){

                    const option=groups
                        .flatMap(g=>g.modifiers||[])
                        .find(x=>Number(x.id)===
                            Number(m.modifier_id));

                    if(!option){
                        draftConflict=true;
                        throw Error('تغيرت إضافات أحد الأصناف.');
                    }

                    price+=Number(option.price_delta)*
                           Number(m.quantity);
                }

                if(!Number.isFinite(price) ||
                   Math.abs(price-line.unitPrice)>0.0001){

                    draftConflict=true;

                    throw Error(
                        'تغير سعر أحد الأصناف. أعد تجهيز المسودة.'
                    );
                }
            }

            data=current;
            ready=true;

        }catch(error){

            window.tishPosNotice(error.message);

        }finally{

            busy=false;
            syncBatchControls();
        }

        if(ready){
            save.disabled=false;
            save.click();
        }
    }
);

// TISH-DRAFT-DISCARD-V92

document.addEventListener('tish:inline-batch-discard',async event=>{
    const d=event.detail;

    if(!d || !batchEnabled || !url ||
       !data || busy || pending || completed ||
       d.orderPath!==url.pathname)return;

    const discardKey=storageKey;

    if(!await window.tishPosAsk('هل تريد تجاهل الإضافات غير المحفوظة؟')){
        return;
    }

    // Another order or a running save may have replaced this draft meanwhile.
    if(storageKey!==discardKey || !batchEnabled || !data ||
       busy || pending || completed)return;

    try{if(sessionStorage.getItem(storageKey)){clearPending();}}catch(_){}

    batchDrafts.delete(storageKey);
    batchCart.length=0;

    draftConflict=false;
    restoringBatchDraft=false;

    freezeInputs(false);
    syncBatchControls();
    feedback('تم تجاهل الإضافات غير المحفوظة.');
});


// TISH-DRAFT-RESTORE-V97

window.tishDraftSummaryV97=function(appendUrl){

    const u=new URL(appendUrl,location.href);

    if(u.origin!==location.origin)return null;

    const key='tish-pos-append-v36:'+u.pathname;

    const draft=batchDrafts.get(key);

    let hasPending=false;

    try{
        hasPending=!!sessionStorage.getItem(key);
    }catch(_){
        return null;
    }

    if(!draft && !hasPending)return null;

    return {
        count:draft?.items?.length||0,
        items:(draft?.items||[]).map(line=>({
            product_id:Number(line.product_id),
            quantity:Number(line.quantity)
        })),
        pending:hasPending,
        total:(draft?.items||[]).reduce(
            (sum,line)=>sum+
                Number(line.quantity)*Number(line.unitPrice),
            0
        )
    };
};

function publishInlineBatchV85(){




    // TISH-INLINE-EVENT-V85

    if(!batchEnabled || !url || !data)return;

    document.dispatchEvent(
        new CustomEvent('tish:inline-batch',{
            detail:{
                orderPath:url.pathname,
                orderNumber:data.order_number,
                items:batchCart.map(line=>({
                    // TISH-V12-PRODUCT-SYNC
                    product_id:Number(line.product_id),
                    kitchen_notes:String(line.kitchen_notes||''),
                    product_variant_id:line.product_variant_id||null,
                    modifiers:JSON.parse(JSON.stringify(line.modifiers||[])),

                    name:line.name,
                    quantity:Number(line.quantity),
                    unitPrice:Number(line.unitPrice)
                })),
                savedTotal:Number(data.balance.total),
                conflict:draftConflict,
                pending:!!pending,
                busy:busy,
                completed:completed
            }
        })
    );
}

function renderBatchCart(){

    // TISH-V123-HIDDEN-RENDER-OPTIMIZATION
    rememberBatchDraft();
    publishInlineBatchV85();

    if (!modal.open) return;

    batchList.replaceChildren();

    let total=0;

    batchCart.forEach((line,index)=>{

        total+=line.unitPrice*line.quantity;

        const row=document.createElement('div');

        row.style.cssText=
            'display:flex;align-items:center;gap:8px;'+
            'padding:8px 0;border-bottom:1px solid #eee';

        const name=document.createElement('span');
        name.style.flex='1';
        name.textContent=line.name;

        function button(label,fn){

            const b=document.createElement('button');
            b.type='button';
            b.textContent=label;

            b.style.cssText=
                'min-width:30px;height:30px;border:1px solid #ddd;'+
                'border-radius:6px;background:#fff;cursor:pointer';

            b.disabled=busy||!!pending||completed||draftConflict;

            b.addEventListener('click',()=>{

                if(busy||pending||completed||draftConflict)return;

                fn();
                syncBatchControls();
            });

            return b;
        }

        const count=document.createElement('b');
        count.textContent=line.quantity;

        const amount=document.createElement('b');
        amount.textContent=money(line.unitPrice*line.quantity);

        row.append(
            name,
            button('−',()=>{
                if(line.quantity<=1){
                    batchCart.splice(index,1);
                }else{
                    line.quantity=
                        Math.round((line.quantity-1)*1000)/1000;
                }
            }),
            count,
            button('+',()=>{
                line.quantity=Math.min(10000,line.quantity+1);
            }),
            amount,
            button('×',()=>batchCart.splice(index,1))
        );

        batchList.append(row);
    });

    batchTotal.textContent=
        'قيمة الإضافات قبل الخصم: '+money(total);
}

// Refresh hidden cart only when its dialog opens.
new MutationObserver(() => {
    if (modal.open) renderBatchCart();
}).observe(modal, {
    attributes: true,
    attributeFilter: ['open']
});

save.before(batchBox);

// TISH-BATCH-CART-V63

const batchAdd = document.createElement('button');

batchAdd.type = 'button';
batchAdd.textContent = '+ إضافة إلى السلة';
batchAdd.hidden = true;

batchAdd.style.cssText =
    'width:100%;padding:10px;margin:8px 0;'+
    'border:1px solid #861238;border-radius:8px;'+
    'background:#fff;color:#861238;font-weight:bold';

batchBox.before(batchAdd);


// TISH-BATCH-SAVE-V64

let batchEnabled = false;


function syncBatchControls(){

    if (hospitalityContext) {

        batchAdd.hidden = true;
        batchBox.hidden = true;

        save.disabled =
            busy || hospitalitySending ||
            completed || !data ||
            (!hospitalityContext.record &&
                (!selected() ||
                 !qty.checkValidity() ||
                 Number(qty.value) <= 0 ||
                 hospitalityReason.value.trim().length < 3 ||
                 [...mods.querySelectorAll('input')]
                     .some(i => !i.checkValidity())));

        save.textContent = hospitalityContext.record
            ? 'استعادة عملية الضيافة'
            : 'اعتماد الضيافة وإرسال الصنف للمطبخ';

        return;
    }


    batchAdd.hidden = !batchEnabled;
    batchAdd.disabled =
        busy || !!pending || completed || draftConflict || !selected();

    batchBox.hidden =
        !batchEnabled || batchCart.length === 0;

    if(batchEnabled){
        save.disabled = busy || completed || draftConflict ||
            (!pending && batchCart.length === 0 &&
             (!modal.open || !selected() ||
              !qty.checkValidity() ||
              Number(qty.value)<=0 ||
              [...mods.querySelectorAll('input')]
                  .some(i=>!i.checkValidity())));

        if(!pending && !completed){
            save.textContent = 'حفظ وإرسال الإضافات للمطبخ';
        }
    }

    renderBatchCart();
}

function collectBatchLine(){


    const p = selected();

    if(!p || !qty.checkValidity())return null;

    if(Number(qty.value)<=0)return null;

    if([...mods.querySelectorAll('input')]
        .some(i=>!i.checkValidity())){

        feedback('تحقق من كميات الإضافات.',true);
        return null;
    }

    const v = (p.variants||[]).find(
        x=>Number(x.id)===Number(variant.value)
    );

    let unitPrice = Number(v?.price ?? p.price ?? 0);

    for(const i of mods.querySelectorAll('input[data-modifier]')){
        unitPrice += Number(i.dataset.price||0) *
                     Number(i.value||0);
    }

    return {
        product_id:Number(p.id),
        product_variant_id:variant.value
            ?Number(variant.value):null,
        quantity:Number(qty.value),
        kitchen_notes:notes.value,
        modifiers:selectedModifiers(),
        name:p.name+(v?' — '+v.name:''),
        unitPrice:unitPrice
    };
}

batchAdd.addEventListener('click',()=>{

    if(busy||pending||completed||draftConflict)return;

    if(batchCart.length>=30){
        feedback('الحد الأقصى 30 صنفاً في العملية.',true);
        return;
    }

    const line=collectBatchLine();

    if(!line){
        feedback('تحقق من الصنف والكمية والإضافات.',true);
        return;
    }

    batchCart.push(line);

    batchBox.hidden=false;

    renderBatchCart();

    qty.value='1';
    notes.value='';

    drawProduct();

    feedback('تمت إضافة الصنف إلى السلة دون حفظه.');

    // TISH-DIRECT-SAVE-FIX
    product.selectedIndex = -1;
    drawProduct();
    syncBatchControls();


});



function selected(){
    return (data?.products||[]).find(
        p=>Number(p.id)===Number(product.value)
    );
}

function selectedModifiers(){
    return [...mods.querySelectorAll('input[data-modifier]')]
        .filter(i=>Number(i.value)>0)
        .map(i=>({
            modifier_id:Number(i.dataset.modifier),
            quantity:Number(i.value)
        }));
}

function updatePrice(){
    const p=selected();
    const v=(p?.variants||[]).find(
        x=>Number(x.id)===Number(variant.value)
    );

    let price=Number(v?.price ?? p?.price ?? 0);

    for(const i of mods.querySelectorAll('input[data-modifier]')){
        price+=Number(i.dataset.price||0)*Number(i.value||0);
    }

    const priceBox=el('ta36Price');

    const caption=document.createElement('small');
    caption.textContent='قيمة الإضافة قبل الخصم';

    const value=document.createElement('strong');
    value.textContent=money(price*Number(qty.value||0));

    priceBox.replaceChildren(caption,value);

    mods.querySelectorAll('input[data-modifier]').forEach(i=>{
        i.closest('.ta36-mod')?.classList.toggle(
            'is-selected',Number(i.value)>0
        );
    });

    save.disabled=busy||completed||!p||
        !qty.checkValidity()||
        Number(qty.value)<=0;

    syncBatchControls();
}

function drawModifiers(){
    mods.replaceChildren();

    const p=selected();
    if(!p)return;

    const groups=(p.modifier_groups||[])
        .filter(g=>!g.product_variant_id||
            Number(g.product_variant_id)===Number(variant.value))
        .sort((a,b)=>Number(!!b.product_variant_id)-
            Number(!!a.product_variant_id));

    const seen=new Set();

    for(const g of groups){

        if(seen.has(g.id))continue;
        seen.add(g.id);

        const fs=document.createElement('fieldset');
        const legend=document.createElement('legend');

        legend.textContent=g.name+
            (g.is_required?' — مطلوب':'');

        fs.append(legend);

        for(const m of g.modifiers||[]){

            const row=document.createElement('div');
            row.className='ta36-mod';

            const name=document.createElement('span');

            name.className='ta36-mod-info';

            const title=document.createElement('span');
            title.className='ta36-mod-name';
            title.textContent=m.name;

            const cost=document.createElement('small');
            cost.className='ta36-mod-price';
            cost.textContent='+ '+money(m.price_delta);

            name.append(title,cost);

            const input=document.createElement('input');

            input.type='number';
            input.min='0';
            input.max=String(
                m.allow_quantity?Math.max(1,m.max_quantity):1
            );
            input.step='1';
            input.value=m.is_default?'1':'0';
            input.dataset.modifier=m.id;
            input.dataset.price=m.price_delta;

            input.addEventListener('input',()=>{
                if(g.selection_type==='single'&&Number(input.value)>0){
                    fs.querySelectorAll('input').forEach(x=>{
                        if(x!==input)x.value='0';
                    });
                }
                updatePrice();
            });

            input.setAttribute(
                'aria-label','كمية '+m.name
            );

            row.append(name,input);

            makeStepper(input);

            fs.append(row);
        }

        mods.append(fs);
    }

    updatePrice();
}

function drawProduct(){
    const p=selected();

    variant.replaceChildren();

    const variants=p?.variants||[];

    el('ta36VariantBox').hidden=variants.length===0;

    for(const v of variants){
        variant.append(option(v.id,v.name+' — '+money(v.price)));
    }

    const def=variants.find(v=>v.is_default);
    if(def)variant.value=String(def.id);

    drawModifiers();
}

function freezeInputs(value){
    [product,variant,qty,notes,...mods.querySelectorAll('input')]
        .forEach(i=>i.disabled=value);

    modal.querySelectorAll('.ta36-step-btn')
        .forEach(b=>b.disabled=value);
}

function clearPending(){
    pending=null;
    draftConflict=false;
    restoringBatchDraft=false;
    completed=false;
    try{if(storageKey)sessionStorage.removeItem(storageKey);}catch(_){}
    try{if(storageKey && typeof batchDrafts!=="undefined"){batchDrafts.delete(storageKey);}}catch(_){}
}


// TISH-V122-FAST-SELECTION

window.tishTryFastAppendV122 = function(href, requestedProduct) {

    if (busy || completed || draftConflict || pending ||
        !batchEnabled || !data || !url || modal.open) {
        return false;
    }

    const target = new URL(href, location.href);

    if (target.origin !== location.origin ||
        target.origin !== url.origin ||
        target.pathname !== url.pathname ||
        target.search !== url.search) {
        return false;
    }

    try {
        if (sessionStorage.getItem(storageKey)) return false;
    } catch (_) {
        return false;
    }

    const p = (data.products || []).find(
        x => String(x.id) === String(requestedProduct)
    );

    if (!p || (p.variants || []).length ||
        (p.modifier_groups || []).some(
            g => (g.modifiers || []).length
        )) {
        return false;
    }

    if (batchCart.length >= 30) return false;

    // TISH-V123-DIRECT-LINE
    const unitPrice = Number(p.price ?? 0);

    if (!Number.isFinite(unitPrice) ||
        unitPrice < 0 ||
        !Number.isInteger(Number(p.id))) {
        return false;
    }

    const line = {
        product_id: Number(p.id),
        product_variant_id: null,
        quantity: 1,
        kitchen_notes: '',
        modifiers: [],
        name: p.name,
        unitPrice: unitPrice
    };

    const existing = batchCart.find(x =>
        x.product_id === line.product_id &&
        !x.product_variant_id &&
        !x.kitchen_notes &&
        !x.modifiers.length &&
        x.unitPrice === line.unitPrice
    );

    if (existing) {
        existing.quantity = Math.min(
            10000, Number(existing.quantity) + 1
        );
    } else {
        batchCart.push(line);
    }

    restoringBatchDraft = false;

    syncBatchControls();

    return true;
};


async function tishOpenAppendV122(btn){

    if (busy || hospitalitySending || modal.open)
        return 'blocked';

    resetHospitalityMode();

    const requestedUrl = new URL(
        btn.dataset.tishAppendUrl, location.href
    );

    if (requestedUrl.origin !== location.origin)
        return 'blocked';

    try {

        const record = JSON.parse(
            sessionStorage.getItem(
                'tish-hospitality-v1:' +
                requestedUrl.pathname
            ) || 'null'
        );

        if (record && !btn.dataset.tishHospitalityUrl) {

            window.tishPosNotice('استعد عملية الضيافة المعلقة أولاً.');
            return 'blocked';
        }

        if (btn.dataset.tishHospitalityUrl) {

            const endpoint = new URL(
                btn.dataset.tishHospitalityUrl,
                location.href
            );

            if (endpoint.origin !== location.origin ||
                endpoint.pathname !==
                    requestedUrl.pathname.replace(
                        /\/append-item$/, '/hospitality'
                    )) return 'blocked';

            if (record &&
                (record.endpoint !== endpoint.href ||
                 record.payload?.mode !== 'append_item')) {

                window.tishPosNotice('توجد عملية ضيافة أخرى معلقة.');
                return 'blocked';
            }

            if (window.tishDraftSummaryV97?.(
                requestedUrl.href
            )) {

                window.tishPosNotice('احفظ مسودة الإضافات العادية أولاً.');
                return 'blocked';
            }

            hospitalityContext = {
                endpoint: endpoint.href,
                record
            };

            hospitalityReason.hidden = false;

            if (record) {
                hospitalityReason.value =
                    record.payload.reason;

                hospitalityReason.disabled = true;
            }
        }

    } catch (_) {

        window.tishPosNotice('تعذر قراءة سجل العمليات المعلقة.');
        return 'blocked';
    }



    if(!btn||busy)return 'blocked';

    // TISH-DIRECT-CLICK-V2721
    const directClick =
        !!btn.dataset.tishAppendProductId;

    let directAdded = false;

    url=new URL(btn.dataset.tishAppendUrl,location.href);

    if(url.origin!==location.origin)return;

    storageKey='tish-pos-append-v36:'+url.pathname;

    data=null;
    pending=null;
    completed=false;
    batchEnabled=false;
    draftConflict=false;
    restoringBatchDraft=true;
    batchCart.length=0;
    batchBox.hidden=true;
    batchAdd.hidden=true;


    product.replaceChildren();
    variant.replaceChildren();
    mods.replaceChildren();
    qty.value='1';
    notes.value='';
    print.hidden=true;
    save.disabled=true;
    save.textContent='إضافة الصنف وتحديث الفاتورة';

    freezeInputs(false);

    feedback('جاري تحميل الفاتورة والأصناف...');
    el('ta36Order').textContent='';

    if(!directClick && !modal.open){
        modal.showModal();
    }

    busy=true;

    try{

        const response=await fetch(url,{
            credentials:'same-origin',
            cache:'no-store',
            headers:{Accept:'application/json'}
        });

        const result=await response.json();

        if(!response.ok)throw Error(
            result.message||'تعذر تحميل الفاتورة.'
        );

        data=result;
        batchEnabled=result.batch_append_enabled===true;

        if (hospitalityContext) {
            batchEnabled = false;
        }



        renderBalance(
            data.order_number,data.balance
        );

        for(const p of data.products||[]){
            product.append(option(p.id,p.name));
        }


        const requestedProduct =
            btn.dataset.tishAppendProductId;

        try{
            pending=JSON.parse(
                sessionStorage.getItem(storageKey)||'null'
            );
        }catch(error){
            data=null;
            freezeInputs(true);
            throw Error(
                'تعذر قراءة بيانات استعادة الحفظ.'
            );
        }

        if(requestedProduct && !pending){

            const exists=(data.products||[]).some(
                p=>String(p.id)===String(requestedProduct)
            );

            if(!exists){
                data=null;
                throw Error(
                    'هذا المنتج غير متاح للإضافة إلى الفاتورة.'
                );
            }

            product.value=String(requestedProduct);
        }

        drawProduct();

        if(pending){

            if(pending.batch_token){
                batchEnabled=true;
            }

            freezeInputs(true);

            save.textContent='استكمال محاولة الإضافة السابقة';

            feedback(
                'توجد محاولة سابقة لم يصل تأكيدها. استكملها دون إنشاء عملية جديدة.'
            );

        }else{

            feedback('');


            restoreBatchDraft();

            if(draftConflict){
                freezeInputs(true);
                throw Error(
                    'تغير إجمالي الفاتورة. المسودة محفوظة وتحتاج إلى مراجعة.'
                );
            }

            // TISH-DIRECT-PRODUCT-V90

            const directProduct = selected();

            if(batchEnabled &&
               requestedProduct &&
               directProduct &&
               !pending &&
               !(directProduct.variants || []).length &&
               !mods.querySelector('input') &&
               batchCart.length < 30){

                const line = collectBatchLine();

                if(line){

                    const existing = batchCart.find(x =>
                        x.product_id === line.product_id &&
                        !x.product_variant_id &&
                        !x.kitchen_notes &&
                        !x.modifiers.length &&
                        x.unitPrice === line.unitPrice
                    );

                    if(existing){

                        existing.quantity = Math.min(
                            10000,
                            Number(existing.quantity) + 1
                        );

                    }else{

                        batchCart.push(line);

                    }

                    restoringBatchDraft = false;

                    rememberBatchDraft();
                    syncBatchControls();

                    directAdded = true;

                    if(modal.open){
                        modal.close();
                    }
                }
            }


        }

    }catch(error){

        feedback(error.message,true);

    }finally{

        restoringBatchDraft=false;
        busy=false;

        updatePrice();

        if(pending)save.disabled=false;
        renderRecoveryV96();

        // Publish final unlocked state.
        publishInlineBatchV85();

        // Options, errors and recovery still use
        // the existing protected dialog.
        if(directClick && !directAdded && !modal.open){
            modal.showModal();
        }
    }
    return directAdded
        ? 'added'
        : modal.open ? 'dialog' : 'blocked';
}

document.addEventListener('click', e => {
    const btn = e.target.closest('[data-tish-append-url]');
    if (!btn) return;

    void tishOpenAppendV122(btn);
});

window.tishOpenAppendHospitality = function(href, hospitalityUrl) {
    return tishOpenAppendV122({
        dataset: {tishAppendUrl: href, tishHospitalityUrl: hospitalityUrl}
    });
};

window.tishOpenAppendProductV122 = function(href, productId) {
    return tishOpenAppendV122({
        dataset: {
            tishAppendUrl: href,
            tishAppendProductId: String(productId)
        }
    });
};

product.addEventListener('change',drawProduct);
variant.addEventListener('change',drawModifiers);
qty.addEventListener('input',updatePrice);


// TISH-RECOVERY-UI-V96

const recoveryBox=document.createElement('div');

recoveryBox.hidden=true;
recoveryBox.style.cssText=
    'padding:10px;margin:8px 0;'+
    'border:1px solid #d9b36c;border-radius:8px;';

save.before(recoveryBox);

function renderRecoveryV96(){

    recoveryBox.replaceChildren();

    recoveryBox.hidden=
        !pending?.batch_token || completed;

    if(recoveryBox.hidden)return;

    for(const [label,action] of [
        ['التحقق من حالة الحفظ','status'],
        ['إلغاء محاولة الحفظ المعلقة','cancel']
    ]){

        const button=document.createElement('button');

        button.type='button';
        button.textContent=label;
        button.disabled=busy;

        button.style.cssText=
            'display:block;width:100%;padding:9px;'+
            'margin:5px 0;border:1px solid #ddd;'+
            'border-radius:7px;background:white;';

        button.addEventListener('click',()=>{
            recoverBatchV96(action);
        });

        recoveryBox.appendChild(button);
    }
}

async function recoverBatchV96(action){

    if(busy || !pending?.batch_token || !url)return;

    if(action==='cancel'){
        const token=pending.batch_token;

        if(!await window.tishPosAsk('إلغاء محاولة الحفظ غير المؤكدة؟')){
            return;
        }

        if(busy || !url || pending?.batch_token!==token)return;
    }

    busy=true;
    save.disabled=true;
    freezeInputs(true);
    renderRecoveryV96();

    try{

        const endpoint=new URL(url.href);

        const payload={
            batch_recovery:action,
            batch_token:pending.batch_token
        };

        const headers={
            Accept:'application/json'
        };

        const options={
            credentials:'same-origin',
            cache:'no-store',
            headers:headers
        };

        if(action==='cancel'){

            const csrf=document.querySelector(
                'meta[name="csrf-token"]'
            )?.content || document.querySelector(
                'input[name="_token"]'
            )?.value;

            if(!csrf)throw Error('حدّث جلسة الكاشير.');

            headers['X-CSRF-TOKEN']=csrf;
            headers['Content-Type']='application/json';

            options.method='POST';
            options.body=JSON.stringify(payload);

        }else{

            for(const [key,value] of Object.entries(payload)){
                endpoint.searchParams.set(key,value);
            }
        }

        const response=await fetch(endpoint,options);
        const result=await response.json();

        if(!response.ok){
            throw Error(
                result.message || 'تعذر التحقق من العملية.'
            );
        }

        if(result.state==='unknown'){

            feedback(
                'الحفظ غير مؤكد. أعد المحاولة بنفس الرمز أو ألغها بأمان.'
            );

            return;
        }

        if(!['committed','cancelled'].includes(result.state)){
            throw Error('حالة العملية غير معروفة.');
        }

        clearPending();
        batchDrafts.delete(storageKey);
        batchCart.length=0;
        completed=true;

        feedback(result.state==='committed'
            ? 'تم التأكد من حفظ الإضافات سابقاً.'
            : 'تم إلغاء العملية ومنع تنفيذها لاحقاً.');

        document.dispatchEvent(
            new CustomEvent('tish:account-refresh',{
                detail:{orderPath:url.pathname}
            })
        );

    }catch(error){

        feedback(error.message,true);

    }finally{

        busy=false;
        updatePrice();
        renderRecoveryV96();

        if(pending && !completed)save.disabled=false;
    }
}


hospitalityReason.addEventListener(
    'input', syncBatchControls
);

async function saveHospitalityProduct() {

    if (!hospitalityContext || busy ||
        hospitalitySending || completed || !data)
        return;

    const context = hospitalityContext;

    if (pending) {
        feedback('استكمل عملية الإضافة العادية أولاً.', true);
        return;
    }

    const csrf = document.querySelector(
        'meta[name="csrf-token"]'
    )?.content || document.querySelector(
        'input[name="_token"]'
    )?.value;

    if (!csrf) {
        feedback('حدّث جلسة الكاشير.', true);
        return;
    }

    try {

        if (!context.record) {

            const line = collectBatchLine();
            const reason = hospitalityReason.value.trim();

            if (!line || reason.length < 3) {
                feedback('تحقق من الصنف وسبب الضيافة.', true);
                return;
            }

            const record = {
                endpoint: context.endpoint,
                payload: {
                    mode: 'append_item',
                    operation_token: crypto.randomUUID(),
                    reason,
                    expected_total_cents:
                        Math.round(Number(data.balance.total) * 100),
                    item: {
                        product_id: line.product_id,
                        product_variant_id: line.product_variant_id,
                        quantity: line.quantity,
                        kitchen_notes: line.kitchen_notes,
                        modifiers: line.modifiers
                    }
                }
            };

            sessionStorage.setItem(
                hospitalityStorageKey(),
                JSON.stringify(record)
            );

            context.record = record;
        }

        busy = true;
        hospitalitySending = true;

        freezeInputs(true);
        hospitalityReason.disabled = true;

        syncBatchControls();

        feedback('جاري اعتماد صنف الضيافة...');

        const response = await fetch(context.endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify(context.record.payload)
        });

        const result = await response.json();

        if (!response.ok || !result.ok) {

            throw Error(
                Object.values(result.errors || {})
                    .flat()[0] ||
                result.message ||
                'تعذر تأكيد العملية.'
            );
        }

        if (result.operation_token !==
                context.record.payload.operation_token ||
            result.mode !== 'append_item' ||
            String(result.order_id) !==
                url.pathname.match(
                    /\/orders\/(\d+)\/append-item$/
                )?.[1]) {

            throw Error('تعذر مطابقة نتيجة العملية.');
        }

        sessionStorage.removeItem(
            hospitalityStorageKey()
        );

        context.record = null;

        completed = true;

        const orderPath = url.pathname;

        resetHospitalityMode();

        // Use the existing account refresh flow,
        // without the legacy full-page reload.
        batchEnabled = true;

        if (modal.open) {
            modal.close();
        } else {
            document.dispatchEvent(
                new CustomEvent('tish:account-refresh', {
                    detail: {orderPath}
                })
            );
        }

    } catch (error) {

        feedback(
            error.message +
            ' — استعد العملية نفسها قبل المتابعة.',
            true
        );

    } finally {

        busy = false;
        hospitalitySending = false;

        if (hospitalityContext) {

            hospitalityReason.disabled =
                !!hospitalityContext.record;

            if (!hospitalityContext.record) {
                freezeInputs(false);
            }

            syncBatchControls();
        }
    }
}

save.addEventListener('click',async()=>{

    if (hospitalityContext) {
        await saveHospitalityProduct();
        return;
    }




    if(busy||completed||draftConflict||!data||!url)return;

    if(!pending && batchEnabled){

        if(modal.open && selected()){
            if(batchCart.length>=30){
                feedback('الحد الأقصى 30 صنفاً.',true);
                return;
            }

            const line=collectBatchLine();

            if(!line){
                feedback('تحقق من الصنف والكمية والإضافات.',true);
                return;
            }

            batchCart.push(line);
            product.selectedIndex=-1;
            rememberBatchDraft();
        }

        if(!batchCart.length)return;

        pending={
            batch_token:crypto.randomUUID(),
            expected_total:Number(data.balance.total),
            items:batchCart.map(line=>({
                product_id:line.product_id,
                product_variant_id:line.product_variant_id,
                quantity:line.quantity,
                kitchen_notes:line.kitchen_notes,
                modifiers:line.modifiers
            }))
        };

        try{
            sessionStorage.setItem(
                storageKey,JSON.stringify(pending)
            );
        }catch(_){
            pending=null;
            feedback('تعذر تأمين استعادة العملية.',true);
            return;
        }

    }

    if(!pending){

        if(!selected()||!qty.checkValidity())return;

        const invalid=[...mods.querySelectorAll('input')]
            .some(i=>!i.checkValidity());

        if(invalid){
            feedback('تحقق من كميات الإضافات.',true);
            return;
        }

        pending={
            append_token:crypto.randomUUID(),
            expected_total:Number(data.balance.total),
            product_id:Number(product.value),
            product_variant_id:variant.value
                ?Number(variant.value):null,
            quantity:Number(qty.value),
            kitchen_notes:notes.value,
            modifiers:selectedModifiers()
        };

        try{
            sessionStorage.setItem(
                storageKey,JSON.stringify(pending)
            );
        }catch(_){}
    }

    busy=true;
    save.disabled=true;
    freezeInputs(true);
    syncBatchControls();

    feedback(batchEnabled
        ? 'جاري حفظ جميع الإضافات...'
        : 'جاري إضافة الصنف إلى الفاتورة...');

    try{

        const csrf=document.querySelector(
            'meta[name="csrf-token"]'
        )?.content||document.querySelector(
            'input[name="_token"]'
        )?.value;

        if(!csrf)throw Error('حدّث جلسة الكاشير.');

        const response=await fetch(url,{
            method:'POST',
            credentials:'same-origin',
            headers:{
                Accept:'application/json',
                'Content-Type':'application/json',
                'X-CSRF-TOKEN':csrf
            },
            body:JSON.stringify(pending)
        });

        const result=await response.json();

        if(!response.ok||!result.ok){

            // TISH-BATCH-RECOVERY-V79
            if(response.status===422 && !pending?.batch_token){

                clearPending();
                freezeInputs(false);

                save.textContent='إضافة الصنف وتحديث الفاتورة';
            }

            throw Error(
                Object.values(result.errors||{}).flat()[0]||
                result.message||
                'تعذر تحديث الفاتورة.'
            );
        }

        clearPending();

        batchDrafts.delete(storageKey);
        batchCart.length=0;
        completed=true;
        syncBatchControls();

        renderBalance(
            result.order_number,result.balance
        );

        feedback(result.message ||
            'تم تحديث الفاتورة نفسها.');

        save.textContent='تم الحفظ';

        if(batchEnabled && modal.open){
            modal.close();
        }else if(batchEnabled){

            document.dispatchEvent(
                new CustomEvent('tish:account-refresh',{
                    detail:{orderPath:url.pathname}
                })
            );
        }


        if(result.invoice_print_url){
            print.href=result.invoice_print_url;
            print.hidden=false;
        }

    }catch(error){

        feedback(error.message,true);

        if(pending){

            save.textContent='استكمال محاولة الإضافة';

            if(batchEnabled && !modal.open){
                modal.showModal();
            }

            renderRecoveryV96();
        }

    }finally{

        busy=false;
        updatePrice();

        if(pending&&!completed)save.disabled=false;
        renderRecoveryV96();
    }
});


el('ta36Close').addEventListener('click',()=>{
    if(busy)return;

    rememberBatchDraft();
    modal.close();
});

modal.addEventListener('cancel',e=>{
    if(busy){
        e.preventDefault();
        return;
    }

    rememberBatchDraft();
});

modal.addEventListener('close',()=>{
    
    if(!completed)return;

    // The open table account refreshes in place below.
    if(!batchEnabled && !window.tishSavedAccountActiveV51){
        location.reload();
        return;
    }

    if(url){
        document.dispatchEvent(
            new CustomEvent('tish:account-refresh',{
                detail:{orderPath:url.pathname}
            })
        );
    }

});

})();
