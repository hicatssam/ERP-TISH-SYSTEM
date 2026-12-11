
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
    try{sessionStorage.removeItem(storageKey)}catch(_){}
}

document.addEventListener('click',async e=>{

    const btn=e.target.closest('[data-tish-append-url]');

    if(!btn||busy)return;

    url=new URL(btn.dataset.tishAppendUrl,location.href);

    if(url.origin!==location.origin)return;

    storageKey='tish-pos-append-v36:'+url.pathname;

    data=null;
    pending=null;
    completed=false;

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

    if(!modal.open)modal.showModal();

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

        renderBalance(
            data.order_number,data.balance
        );

        for(const p of data.products||[]){
            product.append(option(p.id,p.name));
        }

        drawProduct();

        try{
            pending=JSON.parse(
                sessionStorage.getItem(storageKey)||'null'
            );
        }catch(_){}

        if(pending){

            freezeInputs(true);

            save.textContent='استكمال محاولة الإضافة السابقة';

            feedback(
                'توجد محاولة سابقة لم يصل تأكيدها. استكملها دون إنشاء عملية جديدة.'
            );

        }else{

            feedback('');

        }

    }catch(error){

        feedback(error.message,true);

    }finally{

        busy=false;

        updatePrice();

        if(pending)save.disabled=false;
    }
});

product.addEventListener('change',drawProduct);
variant.addEventListener('change',drawModifiers);
qty.addEventListener('input',updatePrice);

save.addEventListener('click',async()=>{

    if(busy||completed||!data||!url)return;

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

    feedback('جاري إضافة الصنف إلى الفاتورة...');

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

            if(response.status===422){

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

        completed=true;

        renderBalance(
            result.order_number,result.balance
        );

        feedback('تمت إضافة الصنف إلى الفاتورة نفسها.');

        save.textContent='تم الحفظ';

        if(result.invoice_print_url){
            print.href=result.invoice_print_url;
            print.hidden=false;
        }

    }catch(error){

        feedback(error.message,true);

        if(pending){
            save.textContent='استكمال محاولة الإضافة';
        }

    }finally{

        busy=false;
        updatePrice();

        if(pending&&!completed)save.disabled=false;
    }
});

el('ta36Close').addEventListener('click',()=>{
    if(!busy)modal.close();
});

modal.addEventListener('cancel',e=>{
    if(busy)e.preventDefault();
});

modal.addEventListener('close',()=>{
    if(completed)location.reload();
});

})();
