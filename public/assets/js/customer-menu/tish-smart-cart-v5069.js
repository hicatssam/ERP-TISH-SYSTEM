// TISH-CART-DIRECT-REMOVE-V5077
// TISH-CART-GRID-V5076
// TISH-CART-PRICE-REMOVE-V5074
// TISH-CART-DESKTOP-V5073
// TISH-CART-CONTROLS-V5072
// TISH-CART-COMPACT-V5071
// TISH-CART-LAYOUT-V5070
(()=>{
'use strict';
function boot(){
const CM=window.CustomerMenu,root=document.getElementById('cartItems'),total=document.getElementById('cartTotal'),count=document.getElementById('itemCount'),checkout=document.getElementById('checkoutStart'),summary=total?.closest('.order-summary');
if(!CM||!root||!total||!count||!checkout||!summary||typeof CM.cartRows!=='function'||typeof CM.cartTotal!=='function')return;
if(document.body.classList.contains('tish-cart-v5069'))return;
const en=document.documentElement.lang.startsWith('en'),tr=(a,b)=>en?b:a,reduce=()=>matchMedia('(prefers-reduced-motion: reduce)').matches;
const make=(tag,cls,txt)=>{const n=document.createElement(tag);if(cls)n.className=cls;if(txt!==undefined)n.textContent=txt;return n};
const money=n=>CM.money(n),num=n=>Number.isFinite(Number(n))?Number(n):0;
let ingredients={};try{ingredients=JSON.parse(document.getElementById('tc69Data')?.textContent||'{}')}catch(e){console.warn('TISH cart ingredients unavailable',e)}
const opened=new Set();let last=null,frame=0,observer,ro,priceAnim;
const kind=p=>{const c=String(p?.category_name?.name||p?.category_name?.name_ar||p?.category_name||'');return /مشروب|عصير|عصائر|drink|beverage|juice|smoothie/i.test(c)?'drinks':/مقبلات|بطاطا|بطاطس|appeti[sz]er|side dish|^sides$|fries|صوص|sauce|dip/i.test(c)?'sides':'meals'};
const labels={meals:tr('الوجبات والمنتجات','Meals & products'),drinks:tr('المشروبات','Drinks'),sides:tr('المقبلات','Sides')};
function line(parent,label,value,cls=''){const n=make('div','tc69-line '+cls),v=make('strong','',value);v.dir='ltr';n.append(make('span','',label),v);parent.append(n);return n;}
function img(host,src,fallback,name){
 if(!src){host.append(make('i','fa-solid fa-utensils'));return}
 const pic=make('img');pic.alt=name||'';pic.decoding='async';pic.loading='lazy';pic.src=src;
 pic.onerror=()=>{if(fallback&&pic.getAttribute('src')!==fallback)pic.src=fallback;else{pic.remove();host.append(make('i','fa-solid fa-utensils'));}};host.append(pic);
}
function imageFor(m,p,row){
 const groups=p?.variants?.find(v=>String(v.id)===String(row.variant_id))?.modifier_groups??p?.modifierGroups??[];
 const d=groups.flatMap(g=>g.modifiers||[]).find(x=>String(x.id)===String(m.modifier_id));
 const layer=d?.configuration?.tish_builder_layer||d?.builder_layer||{};
 const fries=/فرايز|fries|بطاطا/i.test(m.name||'')?CM.product?.(200):null;
 return d?.cutout_image||d?.image_url||d?.image||layer.image||layer.image_url||fries?.cutoutImage||fries?.image||'';
}


function bindRemoveV5077(btn,key){
 key=String(key);
 btn.dataset.tishCartRemove=key;
 btn.removeAttribute('data-remove');
 btn.type='button';
 btn.disabled=false;
 btn.removeAttribute('aria-disabled');
 btn.onclick=function(e){
   e.preventDefault();e.stopImmediatePropagation();
   if(btn.disabled)return;
   if(!CM.cartRows().some(row=>String(row.key)===key))return;
   btn.disabled=true;
   try{
     CM.removeFromCart(key);
     if(CM.cartRows().some(row=>String(row.key)===key))throw Error('Cart item was not removed');
     if(typeof renderCart==='function')renderCart();
     else if(typeof window.renderCart==='function')window.renderCart();
     else throw Error('Cart renderer not found');
   }catch(error){
     console.error('TISH remove failed',error);
     if(!CM.cartRows().some(row=>String(row.key)===key)){
       window.location.reload();
     }else{
       btn.disabled=false;
       CM.toast?.(tr('تعذر حذف الصنف، حاول مرة أخرى','Could not remove item. Please try again.'));
     }
   }
 };
}

// The round buttons are torn paper discs, like the rest of the menu.
const paperDisc=name=>'url(/assets/tish-paper/light-1/'+name+'.webp) center/100% 100% no-repeat';
function isolateCard(card){
 const set=(node,values)=>{if(node)for(const [k,v] of Object.entries(values))node.style.setProperty(k,v,'important');};
 card.classList.add('tc70-card','tc71-card');
 set(card,{display:'flex','flex-direction':'column','flex-wrap':'nowrap','grid-template':'none','align-items':'stretch','justify-content':'flex-start',width:'100%','min-width':'0','max-width':'100%',height:'auto','min-height':'0','max-height':'none',position:'relative',padding:'12px',gap:'7px'});
 for(const child of card.querySelectorAll(':scope > div'))set(child,{'grid-area':'auto',width:'100%','max-width':'100%','min-width':'0','flex':'0 0 auto','align-self':'stretch',position:'relative',inset:'auto',transform:'none',margin:'0',height:'auto','min-height':'0'});
 const head=card.querySelector('.tc69-head'),copy=card.querySelector('.tc69-copy'),thumb=card.querySelector('.tc69-thumb'),rm=card.querySelector('[data-remove],[data-tish-cart-remove]');
 if(!head||!copy||!thumb||!rm)return;
 if(rm.parentElement!==head)head.append(rm);
 const small=window.innerWidth<360,size=small?'68px':'82px';
 set(head,{display:'grid','grid-template-columns':size+' minmax(0,1fr) 32px','grid-template-rows':'auto','align-items':'center',gap:'7px'});
 set(thumb,{'grid-area':'1/1/2/2',width:size,height:size,'min-width':size,'max-width':size,margin:'0'});
 set(copy,{'grid-area':'1/2/2/3',width:'100%','min-width':'0','max-width':'100%',display:'flex','flex-direction':'column','align-items':'stretch',position:'relative',inset:'auto',transform:'none',gap:'3px'});
 set(card.querySelector('.tc69-name'),{width:'100%','min-width':'0','max-width':'none','writing-mode':'horizontal-tb','white-space':'normal','word-break':'normal','overflow-wrap':'break-word','font-size':'17px','line-height':'1.35','text-align':'start'});
 set(rm,{position:'absolute',top:'0',left:en?'auto':'0',right:en?'0':'auto',bottom:'auto','grid-area':'auto',display:'grid','place-items':'center',width:'32px',height:'32px','min-width':'32px','min-height':'32px',margin:'0','z-index':'5',background:'transparent',color:'#ad190f'});
 const qty=card.querySelector('.tc69-qty');
 set(qty,{display:'flex','flex-direction':'row','justify-content':'flex-start','align-items':'center',width:'auto','align-self':'flex-start',background:'none',border:'0','box-shadow':'none',padding:'0',margin:'3px 0 0',gap:'7px'});

 const controls=card.querySelector('.tc69-qty');
 for(const [attr,label,background,color] of [['data-inc','+',paperDisc('disc-red'),'#fff7e7'],['data-dec','−',paperDisc('product-disc'),'#ad190f']]){
   const btn=controls?.querySelector('['+attr+']');if(!btn)continue;
   btn.classList.add('tc72-quantity-button');btn.textContent=label;
   set(btn,{display:'inline-flex','align-items':'center','justify-content':'center',position:'relative',inset:'auto',width:'40px',height:'40px','min-width':'40px','min-height':'40px','max-width':'40px','max-height':'40px',flex:'0 0 40px',padding:'0',margin:'0',background:background,color:color,border:'0','border-radius':'0','box-shadow':'none','font-size':'23px','font-weight':'900','line-height':'1','text-indent':'0','text-shadow':'none',opacity:'1',visibility:'visible',overflow:'visible','clip-path':'none',mask:'none',transform:'none'});
 }
 set(controls?.querySelector('b'),{display:'inline-flex','align-items':'center','justify-content':'center',width:'23px','min-width':'23px',height:'40px',flex:'0 0 23px',background:'none',border:'0','font-size':'17px','font-weight':'900',color:'#40291b',margin:'0',padding:'0'});


 const deleteIcon=rm.querySelector('i');
 rm.classList.add('tc74-remove');
 set(rm,{position:'absolute',top:'0',left:en?'auto':'0',right:en?'0':'auto',bottom:'auto',width:'44px',height:'44px','min-width':'44px','min-height':'44px','max-width':'44px','max-height':'44px',display:'inline-flex','align-items':'center','justify-content':'center',background:paperDisc('disc-red'),color:'#fff4df','border-radius':'0',border:'0','box-shadow':'none',padding:'0',margin:'0','clip-path':'none',mask:'none',transform:'none',opacity:'1',visibility:'visible','z-index':'5'});
 if(deleteIcon)set(deleteIcon,{color:'#fff4df','font-size':'19px','line-height':'1',margin:'0',padding:'0',opacity:'1',visibility:'visible'});
 set(head,{'grid-template-columns':size+' minmax(0,1fr) 44px'});
 const unit=card.querySelector('.tc69-unit');
 set(unit,{'font-size':'14px','line-height':'1.45',color:'#60442d','font-weight':'600','text-align':'start','white-space':'normal'});
 const unitAmount=unit?.querySelector('.tc74-money');
 set(unitAmount,{display:'inline-block',direction:'ltr','unicode-bidi':'isolate','white-space':'nowrap',color:'#ad190f','font-weight':'800'});
 for(const price of card.querySelectorAll('.tc69-mod-price,.tc69-subtotal')){
   set(price,{display:'inline-block',direction:'ltr','unicode-bidi':'isolate','white-space':'nowrap','font-size':price.classList.contains('tc69-subtotal')?'22px':'14px','font-weight':'900','line-height':'1.25',color:'#ad190f','flex':'0 0 auto','font-variant-numeric':'tabular-nums'});
 }
 for(const price of card.querySelectorAll('.tc69-mod-copy small'))set(price,{'font-size':'12px','line-height':'1.35',color:'#60442d',direction:'ltr','unicode-bidi':'isolate','white-space':'normal'});

 set(card.querySelector('.tc69-footer'),{display:'flex','flex-direction':'row','justify-content':'space-between','align-items':'center',padding:'6px 0 0'});

 // The remove control participates in the header grid, not an absolute overlay.
 const px=small?'68px':'82px';
 set(head,{'grid-template-columns':px+' minmax(0,1fr) 52px','grid-template-rows':'auto','align-items':'start','justify-items':'stretch','padding':'3px 3px 0','box-sizing':'border-box',gap:'8px'});
 set(thumb,{'align-self':'center'});
 set(copy,{'align-self':'center'});
 set(rm,{position:'static',inset:'auto',top:'auto',bottom:'auto',left:'auto',right:'auto','inset-inline-start':'auto','inset-inline-end':'auto','grid-area':'1 / 3 / 2 / 4','align-self':'start','justify-self':'center',margin:'4px 0 0',width:'44px',height:'44px','min-width':'44px','max-width':'44px','min-height':'44px','max-height':'44px',transform:'none',translate:'none'});
 set(unit,{display:'flex','flex-direction':'row','flex-wrap':'wrap','align-items':'baseline','justify-content':'flex-start',gap:'3px 6px',width:'100%','min-width':'0',margin:'0',padding:'0','font-size':'13px','line-height':'1.5'});
 set(unit?.querySelector('.tc76-unit-label'),{'font-size':'13px','font-weight':'600',color:'#60442d','white-space':'normal'});
 for(const amount of card.querySelectorAll('.tc74-money,.tc69-subtotal,.tc69-mod-price')){
  set(amount,{'font-family':'Arial, sans-serif','font-size':amount.classList.contains('tc69-subtotal')?'20px':'14px','font-weight':'700','line-height':'1.5','letter-spacing':'0',direction:'ltr','unicode-bidi':'isolate','white-space':'nowrap','font-variant-numeric':'tabular-nums',margin:'0',padding:'0','text-align':'end'});
 }
 const footer=card.querySelector('.tc69-footer');
 set(footer,{display:footer?.hidden?'none':'flex','align-items':'center','justify-content':'space-between',gap:'8px','min-height':'34px',padding:'8px 3px 0','box-sizing':'border-box'});


 const removeKey=rm.dataset.tishCartRemove??rm.dataset.remove;
 if(removeKey!==undefined){
   set(head,{'grid-template-columns':size+' minmax(0,1fr) 52px'});
   set(rm,{position:'static',inset:'auto',top:'auto',bottom:'auto',left:'auto',right:'auto','inset-inline-start':'auto','inset-inline-end':'auto','grid-area':'1 / 3 / 2 / 4','align-self':'start','justify-self':'center',margin:'4px 0 0',width:'44px',height:'44px','min-width':'44px','max-width':'44px','min-height':'44px','max-height':'44px','pointer-events':'auto','touch-action':'manipulation','z-index':'5',transform:'none',translate:'none'});
   bindRemoveV5077(rm,removeKey);
 }

}

function decorate(card,x){
 const p=CM.product?.(x.product_id),blocked=CM.blockedReason(p),q=num(x.quantity),mods=Array.isArray(x.modifiers)?x.modifiers:[],extra=mods.reduce((s,m)=>s+num(m.price_delta)*num(m.quantity),0),base=num(x.price)-extra;
 const signature=JSON.stringify([x.key,q,x.price,x.name,mods,blocked]);
 if(card.dataset.tc69Signature===signature&&card.querySelector('.tc69-head'))return;
 const oldActions=card.querySelector('.row-actions'),inc=card.querySelector('[data-inc]'),dec=card.querySelector('[data-dec]'),rm=card.querySelector('[data-remove],[data-tish-cart-remove]');
 if(!inc||!dec||!rm)throw Error('Cart controls unavailable for '+x.key);
 const oldQty=oldActions?.querySelector('b,.tish-cart-qty');
 const qty=oldQty||make('b','',String(q));qty.textContent=String(q);
 const head=make('div','tc69-head'),thumb=make('div','tc69-thumb');img(thumb,x.image,x.original_image,x.name);
 const copy=make('div','tc69-copy'),name=make('h3','tc69-name',p?.name||x.name);
 copy.append(name);if(x.variant_name)copy.append(make('small','tc69-variant',x.variant_name));
 if(blocked)copy.append(make('p','tc69-blocked',blocked));
 const unit=make('div','tc69-unit');const amount=make('b','tc74-money',money(base));amount.dir='ltr';const unitLabel=make('span','tc76-unit-label',tr('سعر القطعة:','Unit price:'));unit.append(unitLabel,amount);copy.append(unit);
 const controls=make('div','tc69-qty');
 inc.setAttribute('aria-label',tr('زيادة كمية ','Increase quantity ')+x.name);dec.setAttribute('aria-label',tr('إنقاص كمية ','Decrease quantity ')+x.name);
 controls.append(dec,qty,inc);copy.append(controls);head.append(thumb,copy,rm);
 const content=make('div','tc69-content');
 if(mods.length){
 const extras=make('div','tc69-mods'),heading=make('div','tc69-mod-heading');heading.append(make('i','fa-solid fa-paperclip'),make('strong','',tr('الإضافات المختارة','Selected add-ons')));extras.append(heading);
 for(const m of mods){
 const n=num(m.quantity)*q,row=make('div','tc69-mod-row'),art=make('span','tc69-mod-art');img(art,imageFor(m,p,x),'',m.name);
 const desc=make('div','tc69-mod-copy');desc.append(make('strong','',m.name),make('small','',money(num(m.price_delta))+' × '+n));const price=make('strong','tc69-mod-price',money(num(m.price_delta)*n));price.dir='ltr';row.append(art,desc,price);extras.append(row);
 }content.append(extras);
 }
 const ing=ingredients[String(x.product_id)];
 if(typeof ing==='string'&&ing.trim()){
 const d=make('details','tc69-ingredients'),s=make('summary','',tr('مكونات الوجبة','Ingredients')),p=make('p','',ing.trim());d.append(s,p);d.open=opened.has(String(x.key));d.addEventListener('toggle',()=>{if(d.open)opened.add(String(x.key));else opened.delete(String(x.key))});content.append(d);
 }
 // One piece without add-ons costs what is written beside its name.
 const footer=make('div','tc69-footer');if(q===1&&!extra)footer.hidden=true;footer.append(make('span','',tr('إجمالي الصنف','Item total')));const value=make('strong','tc69-subtotal',money(num(x.price)*q));value.dir='ltr';footer.append(value);
 card.replaceChildren(head,content,footer);card.dataset.tc69Signature=signature;card.dataset.tc69Kind=kind(p);
}
// The button is grey while an item cannot be ordered: name the item and say what to do.
function blockedNote(names){
 if(!names.length)return '';
 return names.length===1
  ?tr('الصنف «'+names[0]+'» غير متاح الآن. احذفه من السلة لتكمل الطلب.','“'+names[0]+'” is not available right now. Remove it from your basket to continue.')
  :tr('غير متاح الآن: '+names.join('، ')+'. احذفها من السلة لتكمل الطلب.','Not available right now: '+names.join(', ')+'. Remove them from your basket to continue.');
}
const reason=make('p','tc69-reason');reason.id='tc69Reason';reason.setAttribute('role','status');reason.hidden=true;
const dock=make('div','tc69-dock'),details=make('details','tc69-summary'),label=make('summary','',tr('ملخص الطلب','Order summary')),breakdown=make('div','tc69-breakdown');
details.append(label,breakdown);
const note=summary.querySelector('.cart-note');
const totalRow=total.closest('.cart-total');
const countRow=count.closest('.summary-row');
if(!totalRow||!countRow)return;
details.insertBefore(countRow,breakdown);dock.append(details,totalRow);
if(window.matchMedia('(min-width:960px)').matches)details.open=true;
if(note)dock.append(note);
dock.append(reason,checkout);summary.after(dock);
summary.hidden=true;summary.setAttribute('aria-hidden','true');
checkout.textContent=tr('المتابعة إلى الدفع','Continue to payment');
function measure(){
 const nav=document.querySelector('.bottom-nav,.tish-bottom-nav,.crisp-bottom-nav'),r=nav?.getBoundingClientRect();
 const bottom=r&&r.height&&r.bottom>=innerHeight-28?Math.max(0,innerHeight-r.top):76;
 document.body.style.setProperty('--tc69-nav',bottom+'px');
 document.body.style.setProperty('--tc69-dock',dock.offsetHeight+'px');
 const host=root.getBoundingClientRect();
 if(host.width>0){document.body.style.setProperty('--tc69-left',Math.max(0,host.left)+'px');document.body.style.setProperty('--tc69-width',host.width+'px');}
}
function paint(){
 const rows=CM.cartRows(),map=new Map(rows.map(x=>[String(x.key),x])),cards=[...root.querySelectorAll('.cart-row')],sums={meals:0,drinks:0,sides:0,mods:0};
 // Preserve order engine and original empty-cart renderer. Match by stable line key, not by position.
 if(cards.length!==rows.length)throw Error('Cart rows mismatch');
 const pairs=cards.map(card=>[card,map.get(String(card.querySelector('[data-inc]')?.dataset.inc))]);
 if(pairs.some(([card,x])=>!x||!card.querySelector('[data-inc]')||!card.querySelector('[data-dec]')||!card.querySelector('[data-remove],[data-tish-cart-remove]')))throw Error('Cart line key/control mismatch');
 for(const [card,x] of pairs){
 decorate(card,x);isolateCard(card);const extra=(x.modifiers||[]).reduce((s,m)=>s+num(m.price_delta)*num(m.quantity),0),q=num(x.quantity);
 sums[kind(CM.product?.(x.product_id))]+=(num(x.price)-extra)*q;sums.mods+=extra*q;
 }
 if(rows.length&&!root.querySelector('.tc69-group')){
 // One kind of dishes needs no title of its own under the title of the page.
 const keys=['meals','drinks','sides'].filter(k=>pairs.some(([card])=>card.dataset.tc69Kind===k));const frag=document.createDocumentFragment();
 for(const k of keys){const group=pairs.filter(([card])=>card.dataset.tc69Kind===k);
 const section=make('section','tc69-group');if(keys.length>1)section.append(make('h2','tc69-group-title',labels[k]));
 for(const [card] of group)section.append(card);frag.append(section);
 }root.replaceChildren(frag);
 }
 breakdown.replaceChildren();
 // A single part would only repeat the total under it.
 const parts=[['meals',labels.meals],['mods',tr('الإضافات','Add-ons')],['drinks',labels.drinks],['sides',labels.sides]].filter(([k])=>sums[k]!==0);
 if(parts.length>1)for(const [k,l] of parts)line(breakdown,l,money(sums[k]));
 const next=num(CM.cartTotal());total.textContent=money(next);
 count.textContent=String(rows.reduce((s,x)=>s+num(x.quantity),0));
 dock.hidden=!rows.length;if(!rows.length)checkout.disabled=true;
 const why=blockedNote([...new Set(CM.blockedRows().map(x=>CM.product?.(x.product_id)?.name||x.name))]);
 if(reason.textContent!==why)reason.textContent=why;
 reason.hidden=!why;if(note)note.hidden=!!why;
 if(why)checkout.setAttribute('aria-describedby',reason.id);else checkout.removeAttribute('aria-describedby');
 if(last!==null&&next!==last&&!reduce()){priceAnim?.cancel();priceAnim=total.animate?.([{transform:'translateY(0) scale(1)'},{transform:'translateY(-7px) scale(1.13)'},{transform:'translateY(2px) scale(.97)'},{transform:'translateY(0) scale(1)'}],{duration:440,easing:'ease-out'});}
 last=next;measure();
}
let failed=false;
function restore(e){
 if(failed)return;failed=true;console.error('TISH cart visual fallback',e);
 observer?.disconnect();ro?.disconnect();document.body.classList.remove('tish-cart-v5069');
 summary.hidden=false;summary.removeAttribute('aria-hidden');summary.append(countRow,totalRow);if(note){note.hidden=false;summary.append(note);}summary.after(checkout);dock.remove();
 if(typeof window.renderCart==='function')window.renderCart();
}
function watch(){if(!failed)observer.observe(root,{childList:true,subtree:true});}
function schedule(){if(frame||failed)return;frame=requestAnimationFrame(()=>{frame=0;observer.disconnect();try{paint()}catch(e){restore(e)}finally{watch()}});}
document.body.classList.add('tish-cart-v5069');

const pin=document.getElementById('pwaInstallBtn');
if(pin){pin.hidden=true;pin.style.setProperty('display','none','important');pin.setAttribute('aria-hidden','true');pin.tabIndex=-1;}

observer=new MutationObserver(schedule);
try{paint();watch()}catch(e){restore(e);return;}
document.addEventListener('click',e=>{
 if(failed||reduce())return;
 const control=e.target.closest('#cartItems [data-remove],#cartItems [data-dec]');if(!control)return;
 const key=control.dataset.remove??control.dataset.dec;
 const row=CM.cartRows().find(x=>String(x.key)===String(key));
 if(!row||(!control.hasAttribute('data-remove')&&Number(row.quantity)>1))return;
 const card=control.closest('.cart-row'),rect=card?.getBoundingClientRect();if(!card||!rect||!rect.height)return;
 const ghost=card.cloneNode(true);
 queueMicrotask(()=>{
  if(CM.cartRows().some(x=>String(x.key)===String(key)))return;
  ghost.classList.add('tc69-ghost');ghost.setAttribute('aria-hidden','true');ghost.inert=true;
  ghost.querySelectorAll('[id]').forEach(n=>n.removeAttribute('id'));
  const layer=make('div','tc69-ghost-layer');layer.setAttribute('aria-hidden','true');layer.inert=true;
  layer.style.cssText='position:fixed;z-index:1000;pointer-events:none;left:'+rect.left+'px;top:'+rect.top+'px;width:'+rect.width+'px;height:'+rect.height+'px;';
  ghost.classList.remove('cart-row');ghost.style.cssText='padding:12px;background:#f7ead2;border:1px solid #d4b991;border-radius:5px;color:#40291b;height:100%;overflow:hidden;';layer.append(ghost);document.body.append(layer);
  const anim=layer.animate([{opacity:1,transform:'scale(1)'},{opacity:0,transform:'translateY(-8px) scale(.94)'}],{duration:210,easing:'ease-in'});
  anim.finished.then(()=>layer.remove(),()=>layer.remove());
 });
},true);
document.addEventListener('customer-menu:cart-changed',schedule);
window.addEventListener('resize',measure,{passive:true});
if(window.ResizeObserver){ro=new ResizeObserver(measure);ro.observe(dock);}
console.info('TISH SMART CART V5069 READY');
}
if(document.readyState==='complete')boot();else window.addEventListener('load',boot,{once:true});
})();