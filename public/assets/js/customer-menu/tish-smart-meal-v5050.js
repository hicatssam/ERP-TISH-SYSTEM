/* TISH SMART MEAL BUILDER V5050 — enhances existing product picker, never changes catalog or inventory. */
(function(){
'use strict';
const boot=()=>{
 const CM=window.CustomerMenu, picker=document.getElementById('pickerContainer'), media=document.getElementById('detailMedia'), add=document.getElementById('detailAdd'), meta=document.querySelector('.detail-meta'), priceOld=document.getElementById('detailPrice');
 if(!CM||!picker||!media||!add||!meta||!priceOld||typeof CM.addMealBundle!=='function'||typeof currentPrice!=='function'||typeof selectedModifiers==='undefined'||typeof modifierGroups==='undefined'||typeof PRODUCT_ID==='undefined'||typeof add.onclick!=='function') {console.warn('TISH Smart Meal: compatibility guard, original page retained');return;}
 if(document.getElementById('tishSmartCheckout'))return;
 const en=document.documentElement.lang.toLowerCase().startsWith('en'), tr=(a,b)=>en?b:a;
 const reduce=()=>window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 const create=(tag,cls,text)=>{const x=document.createElement(tag);if(cls)x.className=cls;if(text!==undefined)x.textContent=text;return x;};
 const btn=(cls,label,text)=>{const x=create('button',cls,text);x.type='button';x.setAttribute('aria-label',label);return x;};
 const safeUrl=v=>{try{if(!v||typeof v!=='string')return '';const u=new URL(v,location.href);return u.protocol==='https:'||u.protocol==='http:'?u.href:'';}catch(_){return '';}};
 const picture=(parent,url,fallback)=>{if(url){const img=create('img');img.alt='';img.loading='lazy';img.decoding='async';img.src=url;img.onerror=()=>{if(fallback&&img.src!==fallback){img.src=fallback;}else{img.remove();parent.append(create('span','ts-icon','+'));}};parent.append(img);}else{const i=create('i','fa-solid fa-utensils');i.setAttribute('aria-hidden','true');parent.append(i);}};
 const modById=id=>(modifierGroups||[]).flatMap(g=>g.modifiers||[]).find(m=>String(m.id)===String(id));
 const unavailable=(row,m)=>row.matches('[disabled],[aria-disabled="true"],[data-available="0"],[data-available="false"],.disabled,.unavailable,.sold-out,.is-unavailable,.modifier-unavailable,.out-of-stock,.tish-stock-unavailable-v112')||m?.available===false||m?.available===0||m?.available==='0'||m?.is_available===false||m?.is_available===0;
 const oldSection=document.querySelector('.tish-complete-meal');
 const chosen=new Map(), sideEntries=new Map(), sourceEntries=new Map(), categoryKinds=new Map();
 const categoryName=p=>typeof p.category_name==='string'?p.category_name:(p.category_name?.name||'');
 const classify=p=>{const s=categoryName(p).toLowerCase();if(/مشروب|عصير|عصائر|drink|beverage|juice|smoothie/.test(s))return 'drinks';if(/مقبلات|بطاطا|بطاطس|appeti[sz]er|side dish|sides|fries|صوص|sauce|dip/.test(s))return 'sides';return null;};
 const detailUrl=id=>{const u=new URL(location.href);if(!/\/product\/\d+\/?$/.test(u.pathname))return '';u.pathname=u.pathname.replace(/\/product\/\d+\/?$/,'/product/'+encodeURIComponent(id));u.hash='';return u.href;};
 oldSection?.querySelectorAll('[data-addon-group]').forEach(group=>{
   const kind=group.dataset.addonGroup==='drinks'?'drinks':'sides';
   group.querySelectorAll('.tish-addon-card').forEach(card=>{
     const b=card.querySelector('[data-addon-id]'), a=card.querySelector('.tish-addon-photo'), url=a?.getAttribute('href')||'';
     const id=b?.dataset.addonId||url.match(/\/product\/(\d+)(?:[/?#]|$)/)?.[1];
     const p=id&&CM.product(id);if(!p||String(p.id)===String(PRODUCT_ID))return;
     sourceEntries.set(String(p.id),{p,kind,url:safeUrl(url)});
     const key=String(p.category||'');if(key&&key!=='uncategorized'){if(categoryKinds.has(key)&&categoryKinds.get(key)!==kind)categoryKinds.set(key,null);else if(!categoryKinds.has(key))categoryKinds.set(key,kind);}
   });
 });
 (CM.PRODUCTS||[]).forEach(p=>{
   const id=String(p.id);if(id===String(PRODUCT_ID))return;
   const known=sourceEntries.get(id), kind=known?.kind||classify(p)||categoryKinds.get(String(p.category||''));
   if(!kind)return;
   const complex=!!(p.isVariantProduct||p.requiresChoices||(p.modifierGroups||[]).some(g=>g.required||Number(g.min)>0||(g.modifiers||[]).some(m=>m.is_default)));
   sideEntries.set(id,{p,kind,complex,url:known?.url||detailUrl(id)});
 });
 const oldIngredients=document.querySelector('.tish-ingredients-simple');
 if(oldIngredients&&oldIngredients.parentElement?.tagName!=='DETAILS'){
   const details=create('details','ts-ingredients'), summary=create('summary','',tr('مكونات الوجبة','Ingredients'));
   oldIngredients.before(details);details.append(summary,oldIngredients);
 }
 const sections=create('div','ts-sections');
 picker.after(sections);
 const sideNodes=new Map();
 const scrollPositions=new Map();
 function rememberScroll(rail,key){rail.addEventListener('scroll',()=>scrollPositions.set(key,rail.scrollLeft),{passive:true});if(scrollPositions.has(key))rail.scrollLeft=scrollPositions.get(key);}
 function header(title){
   const h=create('div','ts-heading'), label=create('h3','',title), hint=create('small','',tr('اسحب للمزيد ↔','Swipe for more ↔'));
   h.append(label,hint);return h;
 }
 function scrollArrows(rail){
   const controls=create('div','ts-arrows');
   const previous=btn('ts-arrow',tr('السابق','Previous'),'‹'), next=btn('ts-arrow',tr('التالي','Next'),'›');
   previous.onclick=()=>rail.scrollBy({left:-(rail.clientWidth*.75),behavior:reduce()?'instant':'smooth'});
   next.onclick=()=>rail.scrollBy({left:rail.clientWidth*.75,behavior:reduce()?'instant':'smooth'});
   controls.append(previous,next);return controls;
 }
 let origin=null;
 function markOrigin(node){const r=node?.getBoundingClientRect();origin=r?{x:r.left+r.width/2,y:r.top+r.height/2}:null;}
 function canChoose(entry){const p=CM.product(entry.p.id);return !!(p&&p.available&&!entry.complex);}
 function sideChange(id,delta,source){
   const entry=sideEntries.get(id);if(!entry)return;
   const old=chosen.get(id)||0;
   if(delta>0&&!canChoose(entry)){CM.toast(tr('هذا المنتج غير متوفر أو يحتاج لاختيار تفاصيل','This item is unavailable or requires options'));return;}
   const inCart=CM.cartRows().filter(r=>String(r.product_id)===id&&!r.variant_id&&!(r.modifiers||[]).length).reduce((s,r)=>s+Number(r.quantity||0),0);
   const n=Math.max(0,Math.min(50,Math.max(0,50-inCart),old+delta));
   if(n===old)return;
   markOrigin(source);if(n)chosen.set(id,n);else chosen.delete(id);
   pulse(source);sync(true);
 }
 for(const kind of ['drinks','sides']){
   const list=[...sideEntries.values()].filter(x=>x.kind===kind).sort((a,b)=>Number(!!b.p.available)-Number(!!a.p.available));
   if(!list.length)continue;
   const section=create('section','ts-section'), head=header(kind==='drinks'?tr('كمّل وجبتك','Complete your meal'):tr('المقبلات','Sides'));
   const rail=create('div','ts-rail');rail.setAttribute('aria-label',head.firstChild.textContent);rail.tabIndex=0;
   head.append(scrollArrows(rail));section.append(head,rail);sections.append(section);
   for(const entry of list){
     const p=entry.p,id=String(p.id), card=create('article','ts-side');
     const disc=btn('ts-disc',p.name);picture(disc,safeUrl(p.cutoutImage||p.image),safeUrl(p.image));
     const name=create('span','ts-name',p.name), cost=create('span','ts-cost',CM.money(p.price)), controls=create('div','ts-controls');
     const minus=btn('ts-small',tr('إنقاص ','Decrease ')+p.name,'−'), count=create('span','ts-count','0'), plus=btn('ts-small ts-plus',tr('إضافة ','Add ')+p.name,'+');
     const status=create('small','ts-status');
     if(entry.complex&&entry.url){const a=create('a','ts-options',tr('اختيار التفاصيل','Choose options'));a.href=entry.url;controls.append(a);disc.onclick=()=>{if(p.available)location.href=entry.url;};}
     else if(entry.complex){disc.disabled=true;status.textContent=tr('يتطلب تفاصيل','Options required');}
     else{controls.append(minus,count,plus);disc.onclick=()=>sideChange(id,1,disc);plus.onclick=()=>sideChange(id,1,disc);minus.onclick=()=>sideChange(id,-1,disc);}
     card.append(disc,name,cost,controls,status);rail.append(card);sideNodes.set(id,{card,disc,minus,count,plus,status,controls,entry});
   }
 }
 // Keep the server's original suggestions as fallback until enhancement is ready.
 const overlay=create('div','ts-stickers');overlay.id='tishSmartStickers';media.append(overlay);
 const summary=create('div','ts-selection-summary');media.after(summary);
 const checkout=create('section','ts-checkout');checkout.id='tishSmartCheckout';
 const totals=create('div','ts-total-wrap'), caption=create('small','',tr('إجمالي الطلب','Order total')), totalEl=create('strong','ts-total');totalEl.setAttribute('aria-live','polite');
 totals.append(caption,totalEl);meta.prepend(totals);checkout.append(meta,add);document.body.append(checkout);
 document.body.classList.add('tish-smart-ready');
 if(oldSection)oldSection.hidden=true;
 function measure(){
   const nav=document.querySelector('.bottom-nav'), r=nav?.getBoundingClientRect(), style=nav&&getComputedStyle(nav);
   const bottom=r&&r.height>0&&(style.position==='fixed'||style.position==='sticky')&&r.top<innerHeight&&r.bottom>=innerHeight-24?Math.max(0,innerHeight-r.top):0;
   document.body.style.setProperty('--ts-nav',bottom+'px');document.body.style.setProperty('--ts-checkout',checkout.offsetHeight+'px');
 }
 window.addEventListener('resize',measure,{passive:true});
 if(window.ResizeObserver){const ro=new ResizeObserver(measure);ro.observe(checkout);const nav=document.querySelector('.bottom-nav');if(nav)ro.observe(nav);}
 function pulse(el){if(el?.animate&&!reduce()){el.tsPulse?.cancel();el.tsPulse=el.animate([{transform:'scale(1)'},{transform:'scale(.91)'},{transform:'scale(1.07)'},{transform:'scale(1)'}],{duration:280,easing:'ease-out'});}}
 function decorate(){
   picker.querySelectorAll('.picker-group').forEach((group,index)=>{
     const rows=[...group.querySelectorAll('.option-row[data-modifier]')];if(!rows.length)return;
     let rail=group.querySelector(':scope > .ts-rail');
     if(!rail){
       rail=create('div','ts-rail ts-mod-rail');rail.tabIndex=0;rail.setAttribute('aria-label',group.querySelector('h4')?.textContent||tr('إضافات على مزاجك','Customize'));
       rows[0].before(rail);rows.forEach(r=>rail.append(r));
       const h=group.querySelector('.picker-group-head');if(h){h.classList.add('ts-mod-heading');h.append(create('small','ts-swipe-hint',tr('اسحب ↔','Swipe ↔')),scrollArrows(rail));}
       rememberScroll(rail,'mod-'+(group.dataset.group||index));
     }
     rows.forEach(row=>{
       const id=row.dataset.modifier,m=modById(id);
       row.classList.add('ts-mod');
       if(!row.querySelector(':scope > .ts-disc')){
         const disc=create('span','ts-disc'), existing=row.querySelector('img');
         const layer=m?.configuration?.tish_builder_layer||m?.builder_layer||{};
         const url=safeUrl(existing?.getAttribute('src')||m?.cutout_image||m?.image_url||m?.image||layer.image||layer.image_url);
         picture(disc,url,safeUrl(m?.image));row.prepend(disc);
       }
       const blocked=unavailable(row,m);
       row.classList.toggle('ts-blocked',blocked);
       const c=row.querySelector('.opt-copy');
       if(c&&!c.getAttribute('title'))c.setAttribute('title',m?.name||c.textContent.trim());
       // Existing picker controls and availability attributes are intentionally retained.
       const plus=row.querySelector('[data-qty-plus]');if(plus)plus.disabled=blocked||Number(selectedModifiers[id]||0)>=Number(m?.max_quantity||plus.dataset.max||20);
       const minus=row.querySelector('[data-qty-minus]');if(minus)minus.disabled=blocked;

       // TISH-COMPACT-MODIFIERS-V5053

       let label = row.querySelector('.ts-clean-label');

       if(!label){
         label=create('span','ts-clean-label');
         row.append(label);
       }

       label.textContent=m?.name || '';

       let cost=row.querySelector('.ts-clean-cost');

       if(!cost){
         cost=create('span','ts-clean-cost');
         row.append(cost);
       }

       cost.textContent=Number(m?.price_delta||0)
         ? '+'+CM.money(m.price_delta)
         : tr('مجاني','Free');

       let status=row.querySelector('.ts-clean-status');

       if(!status){
         status=create('small','ts-clean-status');
         row.append(status);
       }

       status.textContent=blocked
         ? tr('غير متوفر','Unavailable')
         : '';

       let control=row.querySelector('.ts-mod-select');

       if(!control){
         control=btn('ts-mod-select',
           tr('اختيار الإضافة','Select add-on'),'+');
         row.append(control);
       }

       control.disabled=blocked;

       control.textContent=selectedModifiers[id]
         ? '✓'
         : '+';

       control.hidden=!!row.querySelector('.modifier-qty');

       control.setAttribute(
         'aria-pressed',
         String(!!selectedModifiers[id])
       );

     });
     // Sort unavailable rows last, without resetting the user's scroll position.
     const ordered=[...rail.querySelectorAll(':scope > .ts-mod')];
     const sorted=ordered.slice().sort((a,b)=>Number(a.classList.contains('ts-blocked'))-Number(b.classList.contains('ts-blocked')));
     if(sorted.some((n,i)=>n!==ordered[i])){const left=rail.scrollLeft;sorted.forEach(r=>rail.append(r));rail.scrollLeft=left;}
   });
 }
 function selection(){
   const result=[];
   for(const g of modifierGroups||[])for(const m of g.modifiers||[]){const q=Number(selectedModifiers[m.id]||0);if(q>0)result.push({key:'m'+m.id,id:String(m.id),name:m.name,q,kind:'mod',cost:Number(m.price_delta||0)});}
   for(const [id,q] of chosen){const p=CM.product(id);if(p&&q>0)result.push({key:'p'+id,id,name:p.name,q,kind:'side',cost:Number(p.price||0)});}
   return result;
 }
 function removeSelection(item,node){
   if(item.kind==='side'){sideChange(item.id,-item.q,node);return;}
   const row=[...picker.querySelectorAll('[data-modifier]')].find(r=>r.dataset.modifier===item.id);
   if(row&&!unavailable(row,modById(item.id)))row.click();
 }
 let lastStickerKeys=new Set();
 const slots={
  1:[[76,20]],2:[[76,20],[24,78]],3:[[76,20],[84,66],[24,78]],
  4:[[76,20],[84,65],[24,80],[16,38]],
  5:[[76,19],[84,49],[72,82],[28,82],[16,47]],
  6:[[72,15],[85,42],[78,78],[22,78],[15,44],[28,20]],
  7:[[50,9],[79,22],[85,53],[73,82],[27,82],[15,53],[21,24]],
  8:[[50,9],[80,21],[85,50],[78,79],[50,90],[22,79],[15,50],[20,23]]
 };
 function flySticker(target,item){
   if(!origin||reduce()||!target.animate)return;
   const r=target.getBoundingClientRect();
   if(r.bottom<0||r.top>innerHeight||origin.y<0||origin.y>innerHeight)return;
   const clone=create('span','ts-flying-sticker',item.name);
   clone.style.left=origin.x+'px';clone.style.top=origin.y+'px';document.body.append(clone);
   const a=clone.animate([{transform:'translate(-50%,-50%) scale(.55)',opacity:1},{transform:'translate(calc(-50% + '+(r.left+r.width/2-origin.x)+'px),calc(-50% + '+(r.top+r.height/2-origin.y)+'px)) scale(.95)',opacity:.85}],{duration:420,easing:'cubic-bezier(.2,.8,.25,1)'});
   a.onfinish=()=>{clone.remove();pulse(target);};a.oncancel=()=>clone.remove();
 }
 function paintStickers(list,animate){
   const shown=list.length>8?list.slice(0,7):list.slice(0,8), overflow=list.length>8?list.length-7:0;
   const positions=slots[Math.max(1,shown.length+(overflow?1:0))];
   const prior=new Map([...overlay.children].map(x=>[x.dataset.key,x]));
   const keys=new Set();
   shown.forEach((item,i)=>{
     keys.add(item.key);let node=prior.get(item.key);
     if(!node){node=btn('ts-sticker',tr('إزالة ','Remove ')+item.name);node.dataset.key=item.key;node.append(create('span','ts-sticker-name'),create('small','ts-sticker-count'));overlay.append(node);}
     node.querySelector('.ts-sticker-name').textContent=item.name;
     node.querySelector('.ts-sticker-count').textContent='×'+item.q+' · '+CM.money(item.cost*item.q);
     node.title=item.name+' ×'+item.q;
     node.onclick=()=>removeSelection(item,node);
     const [x,y]=positions[i];node.style.left=x+'%';node.style.top=y+'%';node.style.setProperty('--ts-tilt',(i%2?7:-7)+'deg');
     if(animate&&!lastStickerKeys.has(item.key)){if(!reduce()&&node.animate)node.animate([{opacity:0,scale:'.55'},{opacity:1,scale:'1.1'},{opacity:1,scale:'1'}],{duration:360});flySticker(node,item);}
   });
   if(overflow){
     const key='more';keys.add(key);let node=prior.get(key);
     if(!node){node=btn('ts-sticker ts-more',tr('عرض كل الاختيارات','View all choices'));node.dataset.key=key;overlay.append(node);}
     node.textContent='+'+overflow;const [x,y]=positions[shown.length];node.style.left=x+'%';node.style.top=y+'%';node.onclick=()=>summary.scrollIntoView({block:'nearest',behavior:reduce()?'instant':'smooth'});
   }
   for(const [k,node] of prior)if(!keys.has(k))node.remove();
   lastStickerKeys=new Set(shown.map(a=>a.key));
   summary.replaceChildren();summary.hidden=!list.length;
   if(list.length){
     summary.append(create('small','',tr('اختياراتك','Your selections')));
     const line=create('div','ts-summary-chips');
     for(const item of list){const b=btn('ts-summary-chip',tr('إزالة ','Remove ')+item.name,item.name+' ×'+item.q+' ×');b.onclick=()=>removeSelection(item,b);line.append(b);}
     summary.append(line);
   }
 }
 let previous=null;
 function sync(animate){
   const mealQty=Math.max(1,Number(document.getElementById('detailQty')?.textContent)||1);
   for(const [id,nodes] of sideNodes){
     const p=CM.product(id), n=chosen.get(id)||0, blocked=!p?.available;
     nodes.card.classList.toggle('ts-selected',n>0);nodes.card.classList.toggle('ts-blocked',blocked);
     nodes.disc.disabled=blocked||(nodes.entry.complex&&!nodes.entry.url);
     nodes.minus.disabled=n===0;nodes.plus.disabled=blocked||n>=50;nodes.count.textContent=n;
     if(!nodes.entry.complex){nodes.controls.classList.toggle('ts-zero',n===0);}
     nodes.status.textContent=blocked?tr('غير متوفر','Unavailable'):(nodes.entry.complex&&!nodes.entry.url?tr('يتطلب تفاصيل','Options required'):'');
   }
   const list=selection();
   const next=Math.round((Number(currentPrice())*mealQty+list.filter(x=>x.kind==='side').reduce((sum,x)=>sum+x.cost*x.q,0))*100)/100;
   if(!Number.isFinite(next))return;
   const delta=previous===null?0:Math.round((next-previous)*100)/100;
   if(previous!==next)totalEl.textContent=CM.money(next);
   if(animate&&delta&&!reduce()&&totalEl.animate){
     totalEl.tsBounce?.cancel();totalEl.tsBounce=totalEl.animate([{transform:'translateY(0) scale(1)'},{transform:'translateY(-9px) scale(1.18)'},{transform:'translateY(3px) scale(.94)'},{transform:'translateY(-3px) scale(1.04)'},{transform:'translateY(0) scale(1)'}],{duration:440,easing:'ease-out'});
     totals.querySelectorAll('.ts-delta').forEach(x=>x.remove());
     const f=create('span','ts-delta '+(delta>0?'ts-positive':'ts-negative'),(delta>0?'+':'−')+CM.money(Math.abs(delta)));f.setAttribute('aria-hidden','true');totals.append(f);f.addEventListener('animationend',()=>f.remove(),{once:true});
   }
   previous=next;
   paintStickers(list,animate);origin=null;
 }
 // Keep existing picker/variant handlers; enforce known disabled and max states before selection.
 picker.addEventListener('click',e=>{
   const row=e.target.closest('.option-row[data-modifier]');if(!row)return;
   const m=modById(row.dataset.modifier),id=row.dataset.modifier;
   if(unavailable(row,m)){e.preventDefault();e.stopImmediatePropagation();return;}
   const group=(modifierGroups||[]).find(g=>(g.modifiers||[]).some(x=>String(x.id)===id));
   const isQty=!!e.target.closest('[data-qty-plus],[data-qty-minus]');
   if(!isQty&&!selectedModifiers[id]&&group&&group.selection_type!=='single'&&Number(group.max)>1&&(group.modifiers||[]).filter(x=>selectedModifiers[x.id]).length>=Number(group.max)){
     e.preventDefault();e.stopImmediatePropagation();CM.toast(tr('وصلت للحد الأقصى لهذه الإضافات','Maximum choices reached'));return;
   }
   if(e.target.closest('[data-qty-plus]')&&Number(selectedModifiers[id]||0)>=Number(m?.max_quantity||20)){e.preventDefault();e.stopImmediatePropagation();return;}
   markOrigin(row.querySelector('.ts-disc')||row);
   if(e.target.closest('[data-qty-minus]')&&Number(selectedModifiers[id]||0)===1){
     e.preventDefault();e.stopImmediatePropagation();row.click();
   }
 },true);
 let frame=0;
 const observer=new MutationObserver(()=>schedule());
 function watch(){observer.observe(picker,{childList:true,subtree:true,attributes:true,attributeFilter:['class','aria-disabled','data-available','disabled']});}
 function schedule(){if(frame)return;frame=requestAnimationFrame(()=>{frame=0;observer.disconnect();try{decorate();sync(true);}finally{watch();}});}
 picker.addEventListener('click',schedule);
 document.getElementById('detailPlus')?.addEventListener('click',()=>schedule());
 document.getElementById('detailMinus')?.addEventListener('click',()=>schedule());
 const qtyNode=document.getElementById('detailQty');if(qtyNode)new MutationObserver(schedule).observe(qtyNode,{childList:true,characterData:true,subtree:true});
 // Existing add handler still validates variant, modifier and stock rules.
 // Temporarily route its single addToCart call through the transactional client bundle.
 const originalHandler=add.onclick, originalAdd=CM.addToCart;
 let committing=false, lastCommit=0;
 add.onclick=function(e){
   if(committing||Date.now()-lastCommit<700)return;
   const sides=[...chosen].filter(([,q])=>q>0).map(([id,quantity])=>({id,quantity}));
   if(!sides.length){lastCommit=Date.now();return originalHandler.call(this,e);}
   for(const row of sides){const entry=sideEntries.get(row.id);if(!entry||!canChoose(entry)){CM.toast(tr('راجع الأصناف غير المتوفرة','Check unavailable items'));return;}}
   committing=true;let success=false;
   const bridge=function(id,qty,options){
     if(String(id)!==String(PRODUCT_ID))return originalAdd.call(CM,id,qty,options);
     if(success)return false;
     success=CM.addMealBundle(id,qty,options,sides)===true;
     if(success)lastCommit=Date.now();
     return success;
   };
   const restore=()=>{if(CM.addToCart===bridge)CM.addToCart=originalAdd;committing=false;if(success)sync(false);};
   CM.addToCart=bridge;
   try{const result=originalHandler.call(this,e);if(result&&typeof result.then==='function')return Promise.resolve(result).finally(restore);restore();return result;}
   catch(error){restore();throw error;}
 };
 decorate();sync(false);watch();measure();

 // TISH-PRODUCT-SWIPE-V5055

 const swipeProduct = CM.product(PRODUCT_ID);

 const swipeProducts = CM.PRODUCTS.filter(p =>
    String(p.category) === String(swipeProduct?.category)
    && p.available
 );

 const swipeIndex = swipeProducts.findIndex(p =>
    String(p.id) === String(PRODUCT_ID)
 );

 if(swipeProducts.length > 1 && swipeIndex >= 0){

    const nav = create('div','ts-product-swipe-nav');

    const prev = btn(
        'ts-product-swipe-arrow',
        tr('المنتج السابق','Previous product'),
        '‹'
    );

    const next = btn(
        'ts-product-swipe-arrow',
        tr('المنتج التالي','Next product'),
        '›'
    );

    const counter = create(
        'span',
        'ts-product-counter',
        (swipeIndex+1)+' / '+swipeProducts.length
    );

    const hint = create(
        'small',
        'ts-product-hint',
        tr('اسحب لتصفح الوجبات','Swipe to browse')
    );

    nav.append(prev,counter,next);
    media.after(nav);
    nav.after(hint);

    let navigating=false;

    function navigateProduct(step){

        if(navigating || committing)return;

        const index=(
            swipeIndex+step+swipeProducts.length
        )%swipeProducts.length;

        const target=swipeProducts[index];

        if(!target)return;

        const url=detailUrl(target.id);

        if(!url)return;

        if(selection().length ||
           Number(document.getElementById(
              'detailQty'
           )?.textContent)>1){

            const proceed=window.confirm(tr(
                'لديك اختيارات لم تضفها للسلة. الانتقال لوجبة أخرى؟',
                'You have unsaved choices. Switch product?'
            ));

            if(!proceed)return;
        }

        navigating=true;

        if(!reduce() && media.animate){

            const animation=media.animate([
                {
                    opacity:1,
                    translate:'0 0'
                },
                {
                    opacity:.3,
                    translate:(step>0?'28px':'-28px')+' 0'
                }
            ],{
                duration:160,
                easing:'ease-out',
                fill:'forwards'
            });

            animation.onfinish=()=>location.assign(url);
            animation.oncancel=()=>location.assign(url);

        }else{
            location.assign(url);
        }
    }

    prev.onclick=()=>navigateProduct(-1);
    next.onclick=()=>navigateProduct(1);

    // Preload only adjacent product images.

    [-1,1].forEach(step=>{

        const p=swipeProducts[
            (swipeIndex+step+swipeProducts.length)
            %swipeProducts.length
        ];

        const url=safeUrl(p.cutoutImage||p.image);

        if(url){
            const img=new Image();
            img.src=url;
        }
    });

    let gesture=null;

    media.addEventListener('touchstart',e=>{

        if(e.touches.length!==1)return;

        if(e.target.closest(
            'button,a,input,.ts-sticker'
        ))return;

        const p=e.touches[0];

        gesture={
            x:p.clientX,
            y:p.clientY
        };

    },{passive:true,capture:true});

    media.addEventListener('touchend',e=>{

        if(!gesture)return;

        const p=e.changedTouches[0];

        const dx=p.clientX-gesture.x;
        const dy=p.clientY-gesture.y;

        gesture=null;

        if(Math.abs(dx)<55)return;

        if(Math.abs(dx)<Math.abs(dy)*1.4)return;

        const rtl=
            document.documentElement.dir==='rtl';

        navigateProduct(
            rtl
                ? (dx>0?1:-1)
                : (dx<0?1:-1)
        );

    },{passive:true,capture:true});

    media.addEventListener('touchcancel',()=>{
        gesture=null;
    },{passive:true});

    // Find the old thumbnail navigation conservatively.

    const candidates=[
        ...media.querySelectorAll('div,nav,aside'),
        ...Array.from(
            media.parentElement?.children||[]
        ).filter(el=>
            el!==media &&
            el!==nav &&
            el!==hint
        )
    ];

    const legacy=candidates.filter(el=>{

        if(el.id==='tishSmartStickers')return false;

        if(el.contains(media))return false;

        if(el.contains(overlay))return false;

        if(el.querySelector('h1,#pickerContainer'))
            return false;

        const text=el.textContent.trim();

        const imgs=el.querySelectorAll('img').length;

        return imgs>=2 &&
            text.length<70 &&
            /\d+\s*\/\s*\d+/.test(text);

    }).sort((a,b)=>
        a.querySelectorAll('*').length-
        b.querySelectorAll('*').length
    )[0];

    if(legacy){
        legacy.classList.add(
            'ts-old-product-navigation'
        );
    }

    console.info(
        'TISH PRODUCT SWIPE V5055',
        swipeProducts.length,
        'legacy nav found:',!!legacy
    );
 }

 // Preserve horizontal position when picker re-renders.

 picker.addEventListener('click',e=>{

    const rail=e.target.closest('.ts-mod-rail');

    if(!rail)return;

    const group=rail.closest('.picker-group');

    const index=Array.from(
        picker.querySelectorAll('.picker-group')
    ).indexOf(group);

    scrollPositions.set(
        'mod-'+(group.dataset.group||index),
        rail.scrollLeft
    );

 },true);

 // TISH-PRODUCT-SWIPE-V5055-END

 console.info('TISH SMART MEAL V5050 READY');
};
if(document.readyState==='complete')boot();else window.addEventListener('load',boot,{once:true});
})();
