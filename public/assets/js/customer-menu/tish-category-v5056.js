// TISH-ALL-STICKERS-V5068
// TISH-CENTERED-V5064
// TISH-CINEMATIC-V5061
// TISH-ORIGINAL-CARD-V5060
// TISH-FOCUS-V5059

// TISH-CATEGORY-PAPER-V5058
(()=>{'use strict';
const start=()=>{
 const CM=window.CustomerMenu,$=id=>document.getElementById(id);
 const fail=msg=>{const p=$('tvFallback')?.querySelector('p');if(p)p.textContent=msg;console.warn('TISH CATEGORY V5056',msg);};
 const data=JSON.parse($('tvData').textContent),tr=(a,b)=>data.english?b:a;
 if(!CM||!Array.isArray(CM.PRODUCTS)||typeof CM.addMealBundle!=='function'||typeof CM.money!=='function'){fail(tr('العارض غير متوافق؛ استخدم العرض العادي','Viewer unavailable; use standard view'));return;}
 const main=CM.product(data.current);
 const ids=new Set((Array.isArray(data.ids)?data.ids:[]).map(String));
 const list=CM.PRODUCTS.filter(p=>ids.has(String(p.id)));
 if(!main||!list.length||!list.some(p=>String(p.id)===String(main.id))){fail(tr('لم نجد منتجات الفئة','Category unavailable'));return;}
 
  const stage=$('tvStage'),states=new Map(),stocks=new Map(),liveProducts=new Map();
 const reduce=()=>matchMedia('(prefers-reduced-motion: reduce)').matches;
 const mk=(tag,cls,txt)=>{const n=document.createElement(tag);if(cls)n.className=cls;if(txt!==undefined)n.textContent=txt;return n;};
  const ensureAddonDiscStyles=()=>{if(document.getElementById('tishAddonDiscStylesV261'))return;const st=document.createElement('style');st.id='tishAddonDiscStylesV261';st.textContent=`/* TISH-ADDON-DISC-STYLE-V26.3 */

#tvSections .tv-card:has(.tv-addon-disc > img){
    opacity:1!important;
    filter:none!important;
}

#tvSections .tv-card .tv-disc.tv-addon-disc{
    position:relative!important;
    overflow:hidden!important;
    border-radius:50%!important;
    padding:0!important;
    isolation:isolate;
}

#tvSections .tv-card .tv-addon-disc:has(> img),
#tvSections .tv-card.blocked .tv-addon-disc:has(> img),
#tvSections .tv-card .tv-addon-disc:disabled:has(> img){
    background:#ad190f!important;
    opacity:1!important;
    filter:none!important;
    mix-blend-mode:normal!important;
}

#tvSections .tv-card .tv-addon-disc > img{
    position:absolute!important;
    inset:0!important;
    display:block!important;
    width:100%!important;
    height:100%!important;
    min-width:100%!important;
    min-height:100%!important;
    max-width:none!important;
    max-height:none!important;
    padding:0!important;
    margin:0!important;
    object-fit:cover!important;
    object-position:center!important;
    border-radius:0!important;
    transform:none!important;
    opacity:1!important;
    filter:none!important;
    mix-blend-mode:normal!important;
    pointer-events:none!important;
}

#tvSections .tv-card.blocked .tv-addon-disc{
    cursor:not-allowed;
}

#tvStage .tv-image-fallback{
    position:absolute;
    inset:16% 0 38%;
}

#tvSections .tv-card .tv-addon-disc .tv-image-fallback{
    display:grid;
    place-items:center;
    width:100%;
    height:100%;
    color:#f8eddc;
    background:#ad190f;
}



/* TISH-MENU-LAYOUT-V26.4 */

/* Meat image: +30% */

#tvSections .tv-card .tv-disc.tv-addon-disc.tv-zoom-meat > img{
    transform:scale(1.30)!important;
    transform-origin:center center!important;
}

/* Cheese and other modifiers: +12% */

#tvSections .tv-card .tv-disc.tv-addon-disc.tv-zoom-addon > img{
    transform:scale(1.12)!important;
    transform-origin:center center!important;
}

/* Keep the existing fries image size. */

#tvSections .tv-card .tv-disc.tv-addon-disc.tv-zoom-fries > img{
    transform:none!important;
}

/* Drinks: +20% */

#tvSections .tv-card .tv-disc.tv-zoom-drink{
    overflow:hidden!important;
}

#tvSections .tv-card .tv-disc.tv-zoom-drink > img{
    transform:scale(1.20)!important;
    transform-origin:center center!important;
    object-position:center!important;
}

/* Preserve circular clipping. */

#tvSections .tv-disc.tv-addon-disc,
#tvSections .tv-disc.tv-zoom-drink{
    border-radius:50%!important;
    overflow:hidden!important;
}

`;document.head.appendChild(st);};
 const button=(cls,txt,label)=>{const n=mk('button',cls,txt);n.type='button';if(label)n.setAttribute('aria-label',label);return n;};
 const id=x=>String(x),money=n=>CM.money(n);
 const wrap=i=>(i+list.length)%list.length;
 let index=list.findIndex(p=>id(p.id)===id(main.id)),drag=null,locked=false,busy=false,previous=null,stockAt=0,lastAttempt=0,stockPromise=null,priceAnim,stickerKeys=new Set(),activation=0;
 const current=()=>list[index],variant=(p,s)=>p.variants?.find(v=>id(v.id)===id(s.variant));
 const groups=(p,s)=>variant(p,s)?.modifier_groups??p.modifierGroups??[];
 function initChoices(p,s){s.mods=new Map();for(const g of groups(p,s))for(const m of g.modifiers||[])if(m.is_default===true||m.is_default===1||m.is_default==='1')s.mods.set(id(m.id),1);}
 function stateFor(p){let s=states.get(id(p.id));if(!s){s={qty:1,variant:p.isVariantProduct?(p.variants?.find(v=>v.is_default)||p.variants?.[0])?.id??null:null,mods:new Map(),sides:new Map(),scroll:new Map(),ingredients:false};initChoices(p,s);states.set(id(p.id),s);}return s;}
 const state=()=>stateFor(current());
 const base=(p,s)=>Number(variant(p,s)?.price??p.price);
 const modList=(p,s)=>groups(p,s).flatMap(g=>(g.modifiers||[]).map(m=>({g,m})));
 const total=()=>{const p=current(),s=state();return s.qty*(base(p,s)+modList(p,s).reduce((n,{m})=>n+Number(m.price_delta||0)*(s.mods.get(id(m.id))||0),0))+[...s.sides].reduce((n,[key,q])=>n+Number(CM.product(key)?.price||0)*q,0);};
 // TISH-MEAL-SAFE-V51033
 const pAvailable=p=>!!p
    &&p.available===true
    &&p.liveVisible!==false
    &&liveProducts.get(id(p.id))===true
    &&!CM.mealUnavailable?.(p);

 const mAvailable=m=>stocks.get(id(m.id))===true&&m.is_active!==false&&m.available!==false;
 const maxM=m=>(m.allow_quantity===true||m.allow_quantity===1||m.allow_quantity==='1')?Math.max(1,Math.min(20,Number(m.max_quantity)||1)):1;
 const category=p=>typeof p.category_name==='string'?p.category_name:(p.category_name?.name||p.category_name?.name_ar||'');
 const sideKind=p=>/مشروب|عصير|عصائر|drink|beverage|juice|smoothie/i.test(category(p))?'drinks':/مقبلات|بطاطا|بطاطس|appeti[sz]er|side dish|sides|fries|صوص|sauce|dip/i.test(category(p))?'sides':null;
 const complex=p=>p.isVariantProduct||p.requiresChoices||(p.modifierGroups||[]).some(g=>g.required||Number(g.min)>0||(g.modifiers||[]).some(m=>m.is_default));

 // TISH-LINKED-PRODUCTS-V5087
 const linked5087=JSON.parse(document.getElementById('tishLinkedProducts5087')?.textContent||'{"managed":[],"active":{}}');
 function linkedRowsV5087(parent,mods,catalog,data){
   const norm=s=>String(s||'').toLowerCase().replace(/[\u064b-\u065f\u0640]/g,'').replace(/[أإآ]/g,'ا').replace(/\s+/g,' ').trim();
   const own=String(parent.id),seen=new Set(),wanted=new Set((data.active?.[own]||[]).map(String));
   return catalog.filter(p=>{
     const key=String(p.id);if(key===own||!wanted.has(key)||seen.has(key))return false;
     const names=[norm(p.name),norm(p.name_ar),norm(p.name_en)].filter(Boolean);
     if(mods.some(m=>[norm(m.name),norm(m.name_ar),norm(m.name_en)].some(n=>n&&
       (names.includes(n)||(key==='200'&&/فرايز|بطاطس|بطاطا|fries/i.test(n))))))return false;
     seen.add(key);return true;
   });
 }

 const photo=(p,s)=>variant(p,s)?.cutout_image||variant(p,s)?.image||p.cutoutImage||p.image||'';
 // The copy the menu cards already downloaded; enough for every thumbnail.
 const smallPhoto=p=>p?.cutoutImage||p?.imageSmall||p?.image||'';
 // Without a picture the disc carries the restaurant's mark, and never looks broken.
 function noPicture(){const box=mk('span','tv-image-fallback'),logo=mk('img');logo.src='/assets/tish-paper/light-1/logo-disc-small.webp';logo.alt='';logo.draggable=false;logo.style.cssText='width:58%;max-width:110px;height:auto;border-radius:50%;pointer-events:none';logo.onerror=()=>logo.remove();box.append(logo);return box;}
 function image(parent,src,fallback,label){const img=mk('img');img.alt=label||'';img.draggable=false;img.decoding='async';if(src){img.src=src;img.onerror=()=>{if(fallback&&img.getAttribute('src')!==fallback){img.src=fallback;}else{img.remove();parent.append(noPicture());}};parent.append(img);}else parent.append(noPicture());}
 function urlFor(p,normal=false){const u=new URL(location.href);u.pathname=u.pathname.replace(/\/product\/\d+\/?$/,'/product/'+encodeURIComponent(p.id));u.searchParams.set('tish3d',normal?'0':'1');u.hash='';return u;}
 // One read-only availability request for the entire branch; fail closed when the contract is missing.
 async function refresh(force=false){
   if(stockPromise)return stockPromise;
   if(!force&&Date.now()-stockAt<12000)return true;
   lastAttempt=Date.now();stockPromise=(async()=>{try{
     const u=new URL(location.href);u.pathname=u.pathname.replace(/\/product\/\d+\/?$/,'/product-availability');u.searchParams.delete('tish3d');u.searchParams.delete('menu_from');u.hash='';
     const response=await fetch(u,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:globalThis.AbortSignal?.timeout?.(10000)});
     if(!response.ok)throw Error('HTTP '+response.status);
     const payload=await response.json();
     if(!Array.isArray(payload.products)||!Array.isArray(payload.modifier_availability))throw Error('availability contract');
     const products=new Map(),mods=new Map();
     for(const x of payload.products){const key=x.id??x.product_id;if(key!=null)products.set(id(key),x.available===true&&x.visible!==false);}
     for(const x of payload.modifier_availability)if(x.modifier_id!=null)mods.set(id(x.modifier_id),x.available===true);
     if(!products.has(id(current().id)))throw Error('missing current product');
     liveProducts.clear();stocks.clear();for(const [k,v] of products)liveProducts.set(k,v);for(const [k,v] of mods)stocks.set(k,v);stockAt=Date.now();return true;
   }catch(e){stockAt=0;stocks.clear();liveProducts.clear();console.warn('TISH CATEGORY STOCK',e);return false;}
   finally{stockPromise=null;}})();return stockPromise;
 }
 function notice(msg){

        const inline=$('tvNotice');

        if(inline){
            inline.textContent='';
            inline.hidden=true;
        }

        if(!msg)return;

        const success=
            /تمت إضافة|added to cart|✓/i.test(msg);

        if(success)CM.addedToast(msg);
        else CM.toast(msg,4000,'warning');
    }
 function selected(){const p=current(),s=state();return [...modList(p,s).filter(({m})=>s.mods.get(id(m.id))).map(({m})=>({key:'m'+m.id,name:m.name,q:s.mods.get(id(m.id)),price:Number(m.price_delta||0),kind:'mod',m})),...[...s.sides].map(([key,q])=>({key:'s'+key,name:CM.product(key)?.name||'',q,price:Number(CM.product(key)?.price||0),kind:'side',id:key}))];}
 const slots=[[76,18],[24,79],[82,73],[18,26],[50,91],[50,8]];
 function animateSticker(source,target,name){if(!source||reduce()||!target.animate)return;const a=source.getBoundingClientRect(),b=target.getBoundingClientRect();if(b.bottom<0||b.top>innerHeight)return;const clone=mk('span','tv-fly',name);clone.style.left=a.left+a.width/2+'px';clone.style.top=a.top+a.height/2+'px';document.body.append(clone);const anim=clone.animate([{transform:'translate(-50%,-50%) scale(.55)'},{transform:'translate(calc(-50% + '+(b.left+b.width/2-a.left-a.width/2)+'px),calc(-50% + '+(b.top+b.height/2-a.top-a.height/2)+'px)) scale(1)'}],{duration:420,easing:'cubic-bezier(.2,.8,.25,1)'});anim.onfinish=()=>clone.remove();anim.oncancel=()=>clone.remove();}
 function stickers(source=null){
 const overlay=stage.querySelector('.tv-slide[data-offset="0"] .tv-stickers');if(!overlay)return;
 const all=selected(),productKey=id(current().id);
 let rail=$('tvExtraStickers');
 if(!rail){rail=mk('div','tv-extra-stickers');rail.id='tvExtraStickers';rail.setAttribute('aria-label',tr('باقي الإضافات المختارة','More selected extras'));stage.after(rail);}
 if(rail.dataset.product!==productKey){rail.replaceChildren();rail.dataset.product=productKey;}
 const shown=all.slice(0,8),extra=all.slice(8);
 rail.hidden=!extra.length;
 overlay.classList.toggle('tv-stickers-dense',shown.length>6);
 const prior=new Map([...overlay.children,...rail.children].map(n=>[n.dataset.key,n])),keys=new Set();
 const count=shown.length,rows=Math.ceil(count/2);
 const ys=rows===1?[56]:rows===2?[38,68]:rows===3?[29,51,73]:[26,44,62,80];
 for(const [i,x] of all.entries()){
   keys.add(x.key);
   let b=prior.get(x.key);const fresh=!b,edge=i<shown.length;
   if(!b){b=button('tv-sticker tv-edge-tag','',tr('إزالة ','Remove ')+x.name);b.dataset.key=x.key;b.append(mk('span','tv-tag-name'),mk('small','tv-tag-value'));}
   b.classList.toggle('tv-extra-tag',!edge);
   b.querySelector('.tv-tag-name').textContent=x.name;
   b.querySelector('.tv-tag-value').textContent=x.q+' × '+money(x.price);
   b.title=x.name+' · '+x.q+' × '+money(x.price);
   b.setAttribute('aria-label',tr('إزالة ','Remove ')+b.title);
   if(edge){
     const row=Math.floor(i/2),right=i%2===0;
     b.style.left=(right?91:9)+'%';b.style.top=ys[row]+'%';b.style.setProperty('--tilt',right?'5deg':'-5deg');
   }else{b.style.removeProperty('left');b.style.removeProperty('top');b.style.setProperty('--tilt','0deg');}
   const host=edge?overlay:rail;if(b.parentElement!==host)host.append(b);
   b.onclick=()=>{if(busy||locked||heroMoving)return;if(x.kind==='mod')state().mods.delete(id(x.m.id));else state().sides.delete(x.id);paint();};
   if(fresh&&source&&!reduce()){b.animate?.([{opacity:0,scale:'.7'},{opacity:1,scale:'1.08'},{opacity:1,scale:'1'}],{duration:300,easing:'ease-out'});animateSticker(source,b,x.name);}
 }
 for(const [key,node] of prior)if(!keys.has(key))node.remove();
 stickerKeys=new Set(all.map(x=>x.key));
}
 let heroMoving=false;
 const heroDuration=380;
 function slideStep(){return Math.max(1,stage.clientWidth*.84);}
 function setHeroMoving(active){
   heroMoving=active;document.body.classList.toggle('tv-hero-moving',active);
   stage.setAttribute('aria-busy',String(active));
   const detail=document.querySelector('.tv-detail');if(detail)detail.inert=active;
   $('tvDots').inert=active;
   if(active){for(const key of ['tvBuy','tvMinus','tvPlus'])$(key).disabled=true;priceAnim?.cancel();$('tvTotal').parentElement.querySelectorAll('.tv-delta').forEach(n=>n.remove());}
 }
 function positions(dx=0,animated=false){
   const step=slideStep(),sign=document.documentElement.dir==='rtl'?-1:1;
   for(const el of stage.querySelectorAll('.tv-slide')){
     const offset=Number(el.dataset.offset),x=offset*step*sign+dx,d=Math.min(1.6,Math.abs(x/step)),reduced=reduce();
     const shift=x*.92,move='calc(-50% '+(shift<0?'- ':'+ ')+Math.abs(shift)+'px)';
     const depth=reduced?0:-d*145,turn=reduced?0:-x/step*38,scale=reduced?1:1-d*.18;
     el.style.transition=animated&&!reduced?'transform '+heroDuration+'ms cubic-bezier(.22,.82,.24,1),opacity '+heroDuration+'ms ease-out':'none';
     el.style.transform='translate3d('+move+',-50%,'+depth+'px) rotateY('+turn+'deg) scale('+scale+')';
     el.style.opacity=String(Math.max(0,Math.min(1,(1-d)/.55)));
     el.style.pointerEvents=offset===0&&!heroMoving?'auto':'none';
     el.style.zIndex=String(20-Math.round(d*8));
   }
 }
 /* The dish in front comes alive inside its disc: the still picture first, then a short silent
    video over it. Nothing is fetched for the dishes beside it, on a data saver or a very slow line. */
 let motionStop=()=>{};
 function motionAllowed(){const line=navigator.connection;return !reduce()&&!line?.saveData&&!/2g$/.test(line?.effectiveType||'');}
 function startMotion(){
   motionStop();
   const p=current(),slide=stage.querySelector('.tv-slide[data-offset="0"]');
   if(!p?.motion||!slide||!motionAllowed())return;
   const face=slide.querySelector('.tv-disc-face'),still=face.querySelector('.tv-card-art img');
   let video=null,timer=0,watcher=null,ended=false;
   const begin=()=>{
     if(ended||video||!slide.isConnected)return;
     video=mk('video','tv-motion');
     video.muted=true;video.defaultMuted=true;video.loop=true;video.playsInline=true;video.preload='auto';
     video.disablePictureInPicture=true;video.tabIndex=-1;
     for(const [key,value] of [['muted',''],['playsinline',''],['aria-hidden','true']])video.setAttribute(key,value);
     video.addEventListener('playing',()=>slide.classList.add('tv-moving'),{once:true});
     video.addEventListener('error',()=>{if(!ended)motionStop();},{once:true});
     video.src=p.motion;face.append(video);
     const name=mk('div','tv-motion-name',p.name);name.setAttribute('aria-hidden','true');slide.append(name);
     // It rests while the customer reads further down the page.
     const play=()=>video.play()?.catch?.(()=>{});
     if('IntersectionObserver' in window){watcher=new IntersectionObserver(([seen])=>{if(ended)return;if(seen.isIntersecting)play();else video.pause();},{threshold:.25});watcher.observe(slide);}
     else play();
   };
   // The page and the still picture come first.
   const wait=()=>{if(!ended)timer=setTimeout(begin,500);};
   const afterStill=()=>{if(!still||still.complete)wait();else{still.addEventListener('load',wait,{once:true});still.addEventListener('error',wait,{once:true});}};
   if(document.readyState==='complete')afterStill();else window.addEventListener('load',afterStill,{once:true});
   motionStop=()=>{
     if(ended)return;ended=true;clearTimeout(timer);watcher?.disconnect();slide.classList.remove('tv-moving');
     if(video){video.pause();video.removeAttribute('src');video.load();video.remove();}
     slide.querySelector('.tv-motion-name')?.remove();
   };
 }
 function stageRender(){
 motionStop();stage.replaceChildren();
 const offsets=list.length===1?[0]:[-1,0,1];
 for(const offset of offsets){
   const p=list[wrap(index+offset)],s=stateFor(p),el=mk('div','tv-slide');
   el.dataset.offset=offset;
   const face=mk('div','tv-disc-face'),photoBox=mk('div','tv-card-art');
   const picture=photo(p,s),first=picture===p.image?smallPhoto(p):picture;
   image(photoBox,first,p.image,p.name);face.append(photoBox);
   // Show the small copy at once, then sharpen only the item in front.
   if(offset===0&&first&&first!==picture){
     const shown=photoBox.querySelector('img'),large=new Image();
     large.onload=()=>{if(shown?.getAttribute('src')===first)shown.src=picture;};
     large.src=picture;
   }
   const infoBox=mk('div','tv-card-caption');
   infoBox.append(mk('strong','tv-card-title',p.name),mk('small','tv-card-category',category(p)));
   face.append(infoBox);
   el.append(face);
   if(offset===0){
     const fav=button('tv-fav',CM.isFavorite?.(p.id)?'♥':'♡',tr('المفضلة','Favorite'));
     fav.onclick=()=>{if(busy||locked)return;CM.toggleFavorite?.(p.id);fav.textContent=CM.isFavorite?.(p.id)?'♥':'♡';fav.setAttribute('aria-pressed',String(!!CM.isFavorite?.(p.id)));};
     fav.setAttribute('aria-pressed',String(!!CM.isFavorite?.(p.id)));
     const badge=mk('span','tv-card-badge');badge.setAttribute('role','status');
     el.append(fav,badge,mk('div','tv-stickers'));
   }else{el.setAttribute('aria-hidden','true');}
   stage.append(el);
 }
 positions();stickerKeys.clear();stickers();startMotion();

}
function updateHeroBadge(){
 const badge=stage.querySelector('.tv-slide[data-offset="0"] .tv-card-badge');
 if(!badge)return;
 
 const product=current();
 const available=pAvailable(product);
 const scheduled=!!product.mealPeriod;
 const saleAvailable=product.available===true
    &&product.liveVisible!==false
    &&liveProducts.get(id(product.id))===true;

 badge.classList.toggle('tv-meal-scheduled-v51033',scheduled);

 
 badge.textContent=stockAt
    ?(saleAvailable&&CM.mealUnavailable?.(product)
        ?CM.mealLabel(product)
        :available
            ?tr('متوفر','Available')
            :tr('غير متوفر حالياً','Currently unavailable'))
    :tr('جاري التحقق','Checking');

 badge.classList.toggle('tv-badge-available',!!stockAt&&available);
}
 
 // TISH-PRODUCT-NOTICE-V50990

 function productNoticeV50990(p){

    const root=document.getElementById('tishNoticeRoot50990');
    const dataNode=document.getElementById('tishNoticeData50990');

    if(!root||!dataNode)return;

    const card=root.querySelector('.tish50990-notice');

    if(!card)return;

    try{

        const cfg=JSON.parse(dataNode.textContent);

        const en=document.documentElement.lang
            .toLowerCase().startsWith('en');

        const title=en?cfg.title_en:cfg.title_ar;
        const body=en?cfg.body_en:cfg.body_ar;

        const visible=cfg.enabled
            &&cfg.products.map(String).includes(String(p.id))
            &&Boolean(String(title||'').trim());

        card.hidden=!visible;

        if(!visible)return;

        card.querySelector('.tish50990-title').textContent=title;
        card.querySelector('.tish50990-body').textContent=body||'';

        const img=card.querySelector('.tish50990-custom-art');
        const art=card.querySelector('.tish50990-default-art');

        img.hidden=!cfg.image;
        art.style.display=cfg.image?'none':'';

        if(cfg.image)img.src=cfg.image;
        else img.removeAttribute('src');

    }catch(error){
        card.hidden=true;
        console.warn('TISH notice:',error);
    }
 }


function info(){const p=current(),s=state();productNoticeV50990(p);$('tvName').textContent=p.name;$('tvDescription').textContent=String(data.descriptions?.[id(p.id)]||p.description||'').trim();$('tvCounter').textContent=(index+1)+' / '+list.length;$('tvStandard').href=urlFor(p,true).href;document.title=p.name+' - TISH';$('tvDots').replaceChildren(...list.map((p,i)=>{const b=button('tv-dot','',p.name);b.setAttribute('aria-current',String(i===index));b.onclick=()=>jump(i);return b;}));const text=data.ingredients?.[id(p.id)]||'';
/* TISH-RESTORE-INGREDIENTS-V50992 */

const ingredientsBox = $('tvIngredients');

const hasIngredients = String(text || '')
    .split(/[,،;\n]/)
    .some(x => x.trim().length > 0);

ingredientsBox.hidden = !hasIngredients;
ingredientsBox.style.removeProperty('display');
ingredientsBox.open = hasIngredients;

$('tvTags').replaceChildren(...String(text).split(/[,،;\n]/).map(x=>x.trim()).filter(Boolean).map(x=>mk('span','tv-tag',x)));$('tvVariants').replaceChildren();
   if(p.isVariantProduct)for(const v of p.variants||[]){const b=button('tv-variant',v.name+' · '+money(v.price));b.setAttribute('aria-pressed',String(id(v.id)===id(s.variant)));b.onclick=()=>{if(busy||locked)return;s.variant=v.id;initChoices(p,s);stageRender();info();sections();paint();};$('tvVariants').append(b);}
 }
 function modifierChange(g,m,d,source){if(busy||locked)return;const s=state(),key=id(m.id),old=s.mods.get(key)||0;if(d>0&&!mAvailable(m))return;const n=Math.max(0,Math.min(maxM(m),old+d));if(n===old)return;
   if(!old&&n>0){if(g.selection_type==='single'){for(const a of g.modifiers||[])s.mods.delete(id(a.id));}else if(Number(g.max)>0&&(g.modifiers||[]).filter(a=>s.mods.has(id(a.id))).length>=Number(g.max)){notice(tr('وصلت للحد الأقصى من الاختيارات','Maximum choices reached'));return;}}
   if(n)s.mods.set(key,n);else s.mods.delete(key);notice('');paint(source);
 }
 function sideChange(p,d,source){if(busy||locked)return;const s=state(),key=id(p.id),old=s.sides.get(key)||0;if(d>0&&(!pAvailable(p)||complex(p)))return;const n=Math.max(0,Math.min(50,old+d));if(n)s.sides.set(key,n);else s.sides.delete(key);if(n!==old){notice('');paint(source);}}
 ensureAddonDiscStyles();

 // TISH-PAPER-SELECTION-V38.7

 if(!document.getElementById('tishPaperSelectionV387')){

   const style=document.createElement('style');

   style.id='tishPaperSelectionV387';

   style.textContent=`

   #tvSections{

     --tv-paper-shape:polygon(
       50% 0%,57% 1%,64% 2%,70% 5%,
       77% 8%,82% 12%,88% 18%,92% 24%,
       95% 31%,98% 38%,99% 44%,100% 50%,
       99% 57%,97% 64%,94% 70%,90% 76%,
       86% 82%,80% 88%,74% 92%,67% 96%,
       61% 98%,54% 99%,48% 100%,41% 98%,
       34% 97%,28% 94%,22% 90%,17% 86%,
       12% 80%,8% 74%,5% 67%,2% 61%,
       1% 54%,0% 48%,1% 41%,3% 34%,
       6% 28%,10% 22%,15% 16%,21% 11%,
       28% 7%,35% 3%,42% 2%
     );

     --tv-paper-red:#b01910;
   }

   /* Original responsive card size is retained. */

   #tvSections .tv-card .tv-disc{

     position:relative!important;

     aspect-ratio:1/1;

     isolation:isolate;

     box-sizing:border-box!important;

     border:0!important;
     outline:0!important;
     border-radius:0!important;

     box-shadow:none!important;

     padding:0!important;

     overflow:hidden!important;

     background:var(--tv-paper-red)!important;

     clip-path:var(--tv-paper-shape)!important;

     -webkit-mask:none!important;
     mask:none!important;

     transition:
       background-color .18s ease,
       transform .18s ease;
   }

   /* Remove the previous pale/pink ring. */

   #tvSections .tv-card .tv-disc::before,
   #tvSections .tv-card .tv-disc::after{

     content:none!important;
     display:none!important;
   }

   /* Inner red paper layer. */

   #tvSections .tv-paper-inner-v387{

     position:absolute;

     inset:0;

     pointer-events:none;

     z-index:1;

     background:
       radial-gradient(
         ellipse at 35% 20%,
         #ce2717 0%,
         transparent 68%
       ),
       linear-gradient(
         155deg,
         #b71c10,
         #9f130c
       );

     clip-path:var(--tv-paper-shape);

     transition:inset .18s ease;
   }

   /* Original product photographs. */

   #tvSections .tv-card .tv-disc img{

     position:absolute!important;

     inset:7%!important;

     width:86%!important;
     height:86%!important;

     max-width:none!important;
     max-height:none!important;

     margin:0!important;

     object-fit:contain!important;
     object-position:center!important;

     border:0!important;

     border-radius:0!important;

     clip-path:none!important;

     background:transparent!important;

     transform:none!important;

     z-index:2;

     pointer-events:none;

     filter:drop-shadow(
       0 3px 3px rgba(65,12,5,.22)
     );
   }

   #tvSections .tv-card .tv-image-fallback{

     position:absolute;

     inset:0;

     display:grid;

     place-items:center;

     color:#fff;

     z-index:2;
   }

   /* WHITE TORN-PAPER SELECTION */

   #tvSections .tv-card.selected .tv-disc{

     background-color:#fffefa!important;

     background-image:
       repeating-linear-gradient(
         125deg,
         rgba(180,155,120,.035) 0px,
         rgba(180,155,120,.035) 1px,
         transparent 1px,
         transparent 4px
       )!important;
   }

   #tvSections .tv-card.selected
   .tv-paper-inner-v387{

     inset:4.5%;
   }

   /* Keyboard accessibility. */

   #tvSections .tv-card .tv-disc:focus-visible{

     background:#fffefa!important;
   }

   #tvSections .tv-card
   .tv-disc:focus-visible
   .tv-paper-inner-v387{

     inset:4.5%;
   }

   /* A small physical-paper press effect. */

   #tvSections .tv-card
   .tv-disc:not(:disabled):active{

     transform:scale(.95);
   }

   /* Balanced product names. */

   #tvSections .tv-card-name{

     line-height:1.35!important;

     text-align:center!important;

     min-height:2.7em;

     display:flex;

     align-items:center;

     justify-content:center;

     overflow-wrap:anywhere;
   }

   #tvSections .tv-card-price{

     font-weight:800!important;

     text-align:center;
   }

   @media(prefers-reduced-motion:reduce){

     #tvSections .tv-disc,
     #tvSections .tv-paper-inner-v387{

       transition:none!important;
     }
   }

   `;

   document.head.appendChild(style);
 }




 // TISH-PRODUCT-DISPLAY-V38.9

 if(!document.getElementById('tishProductDisplayV389')){

   const style=document.createElement('style');

   style.id='tishProductDisplayV389';

   style.textContent=`

   /* Balanced product cards */

   #tvSections .tv-card{

     box-sizing:border-box;

     display:flex;

     flex-direction:column;

     align-items:center;

     justify-content:flex-start;

     text-align:center;

     gap:5px;

     padding:6px 3px 10px;

     min-width:0;

   }

   /* Uniform paper circles */

   #tvSections .tv-card .tv-disc{

     --tv-paper-shape:polygon(
       50% 0%,58% 1%,65% 3%,72% 6%,
       79% 10%,85% 15%,90% 21%,94% 28%,
       97% 35%,99% 43%,100% 50%,
       99% 58%,97% 65%,94% 72%,
       89% 79%,84% 85%,78% 90%,
       71% 94%,64% 97%,56% 99%,
       48% 100%,40% 98%,33% 96%,
       26% 93%,20% 88%,14% 83%,
       9% 76%,5% 69%,2% 61%,
       1% 54%,0% 46%,2% 38%,
       4% 31%,8% 24%,13% 18%,
       19% 12%,27% 7%,34% 3%,42% 1%
     );

     position:relative!important;

     width:100%!important;
     max-width:112px!important;

     height:auto!important;
     min-height:0!important;

     aspect-ratio:1/1!important;

     flex:none!important;

     margin:0 auto 5px!important;

     background:#ad190f!important;

     border:0!important;

     box-shadow:none!important;

     clip-path:var(--tv-paper-shape)!important;

     transition:
       background-color .18s ease,
       transform .18s ease;

   }

   #tvSections .tv-card
   .tv-paper-inner-v387{

     inset:0;

     background:
       radial-gradient(
         ellipse at 40% 24%,
         rgba(218,50,30,.25),
         transparent 70%
       ),
       #ad190f;

   }

   
   /* TISH-IMAGE-CENTER-V38.9.1 */

   #tvSections .tv-card .tv-disc img,
   #tvSections .tv-card.selected .tv-disc img{

     position:absolute!important;

     inset:0!important;

     top:0!important;
     right:0!important;
     bottom:0!important;
     left:0!important;

     width:84%!important;
     height:84%!important;

     min-width:0!important;
     min-height:0!important;

     max-width:none!important;
     max-height:none!important;

     margin:auto!important;
     padding:0!important;

     display:block!important;

     object-fit:contain!important;
     object-position:50% 50%!important;

     transform:none!important;
     translate:none!important;
     rotate:none!important;
     scale:none!important;

     animation:none!important;

     clip-path:none!important;
     border:0!important;
     border-radius:0!important;

     background:transparent!important;

     z-index:2!important;

     filter:drop-shadow(
       0 2px 2px rgba(68,12,5,.18)
     );

   }

   /* White torn-paper edge when selected */

   #tvSections .tv-card.selected .tv-disc,
   #tvSections .tv-card .tv-disc:focus-visible{

     background:#fffefa!important;

   }

   #tvSections .tv-card.selected
   .tv-paper-inner-v387,

   #tvSections .tv-card
   .tv-disc:focus-visible
   .tv-paper-inner-v387{

     inset:4.5%!important;

   }

   /* Keep selection stable without resizing */

   #tvSections .tv-card.selected .tv-disc img{

     width:84%!important;
     height:84%!important;

   }

   #tvSections .tv-card
   .tv-disc:not(:disabled):active{

     transform:scale(.96)!important;

   }

   /* Consistent labels and prices */

   #tvSections .tv-card-name{

     width:100%;

     min-height:2.8em;

     display:flex!important;

     align-items:center;

     justify-content:center;

     text-align:center!important;

     line-height:1.4!important;

     font-size:clamp(12px,1.05vw,15px);

     font-weight:800;

     overflow-wrap:anywhere;

   }

   #tvSections .tv-card-price{

     min-height:20px;

     font-size:13px!important;

     font-weight:900!important;

     color:#a71910;

   }

   #tvSections .tv-controls{

     display:flex;

     align-items:center;

     justify-content:center;

     min-height:34px;

     gap:5px;

   }

   #tvSections .tv-rail{

     align-items:flex-start;

     scroll-padding-inline:8px;

     padding-block:6px 10px;

   }

   @media(max-width:600px){

     #tvSections .tv-card .tv-disc{

       max-width:92px!important;

     }

     #tvSections .tv-card-name{

       font-size:12px;

     }

   }

   @media(prefers-reduced-motion:reduce){

     #tvSections .tv-disc{

       transition:none!important;

     }

   }

   `;

   document.head.appendChild(style);

 }



 // TISH-SMART-CENTER-V38.9.2


 function tvVisibleBoundsV3892(data,w,h){

   let left=w,top=h,right=-1,bottom=-1;
   let transparent=0;

   for(let y=0;y<h;y++){

     for(let x=0;x<w;x++){

       const alpha=data[(y*w+x)*4+3];

       if(alpha<32){

         transparent++;
         continue;
       }

       left=Math.min(left,x);
       top=Math.min(top,y);
       right=Math.max(right,x);
       bottom=Math.max(bottom,y);
     }
   }

   if(right<left||bottom<top)return null;

   return {
     x:left,
     y:top,
     width:right-left+1,
     height:bottom-top+1,
     transparent:transparent/(w*h)
   };
 }

 function tvImageFitV3892(w,h,size){

   const scale=Math.min(

     size*.84/w,

     size*.84/h,

     size*.94/Math.hypot(w,h)
   );

   const width=w*scale;
   const height=h*scale;

   return {
     x:(size-width)/2,
     y:(size-height)/2,
     width,
     height
   };
 }


 function tvSmartCenterV3892(disc){

   const img=disc.querySelector('img');

   if(!img)return;

   if(!document.getElementById('tvSmartCenterStyleV3892')){

     const style=document.createElement('style');

     style.id='tvSmartCenterStyleV3892';

     style.textContent=`

       #tvSections .tv-card .tv-disc
       .tv-smart-photo-v3892{

         position:absolute!important;

         inset:0!important;

         width:100%!important;
         height:100%!important;

         display:block!important;

         margin:0!important;
         padding:0!important;

         border:0!important;

         background:transparent!important;

         transform:none!important;
         translate:none!important;

         pointer-events:none!important;

         z-index:2!important;

         filter:drop-shadow(
           0 2px 2px rgba(65,12,5,.22)
         );
       }

       #tvSections .tv-card .tv-disc
       img.tv-normalized-source-v3892{

         opacity:0!important;
       }

     `;

     document.head.appendChild(style);
   }

   function reset(){

     disc.querySelector(
       '.tv-smart-photo-v3892'
     )?.remove();

     img.classList.remove(
       'tv-normalized-source-v3892'
     );
   }

   function normalize(){

     reset();

     if(!img.naturalWidth||!img.naturalHeight)return;

     try{

       // Read a reduced copy for alpha analysis.

       const ratio=Math.min(
         1,
         384/Math.max(
           img.naturalWidth,
           img.naturalHeight
         )
       );

       const w=Math.max(
         1,Math.round(img.naturalWidth*ratio)
       );

       const h=Math.max(
         1,Math.round(img.naturalHeight*ratio)
       );

       const sample=document.createElement('canvas');

       sample.width=w;
       sample.height=h;

       const ctx=sample.getContext(
         '2d',{willReadFrequently:true}
       );

       if(!ctx)return;

       ctx.drawImage(img,0,0,w,h);

       const pixels=ctx.getImageData(
         0,0,w,h
       ).data;

       const bounds=tvVisibleBoundsV3892(
         pixels,w,h
       );

       // Opaque photographs retain original display.
       // No automatic background removal.

       if(!bounds||bounds.transparent<.03)return;

       const sx=img.naturalWidth/w;
       const sy=img.naturalHeight/h;

       const sourceX=bounds.x*sx;
       const sourceY=bounds.y*sy;

       const sourceW=bounds.width*sx;
       const sourceH=bounds.height*sy;

       const size=384;

       const fit=tvImageFitV3892(
         sourceW,sourceH,size
       );

       const canvas=document.createElement('canvas');

       canvas.width=size;
       canvas.height=size;

       canvas.className='tv-smart-photo-v3892';

       canvas.setAttribute('aria-hidden','true');

       const output=canvas.getContext('2d');

       if(!output)return;

       output.imageSmoothingEnabled=true;
       output.imageSmoothingQuality='high';

       output.drawImage(

         img,

         sourceX,sourceY,
         sourceW,sourceH,

         fit.x,fit.y,
         fit.width,fit.height
       );

       disc.appendChild(canvas);

       // Only hide the original after successful render.

       img.classList.add(
         'tv-normalized-source-v3892'
       );

     }catch(error){

       // Original image remains visible if normalization fails.

       reset();

       console.warn(
         'TISH image normalization fallback:',
         error
       );
     }
   }

   img.addEventListener('load',normalize);
   img.addEventListener('error',reset);

   if(img.complete&&img.naturalWidth){

     normalize();
   }
 }


 const cardData=new WeakMap();
 function card(desc){const a=mk('article','tv-card'),disc=button('tv-disc','',desc.name),name=mk('span','tv-card-name',desc.name),cost=mk('span','tv-card-price',money(desc.price)),controls=mk('div','tv-controls'),status=mk('small','tv-card-status');if(desc.kind==='mod'){

        disc.classList.add('tv-addon-disc');

        const addonName=String(desc.name||'');

        if(/لحمة|لحم|beef|patty/i.test(addonName)){

            disc.classList.add('tv-zoom-meat');

        }else if(/فرايز|fries|بطاطا|بطاطس/i.test(addonName)){

            disc.classList.add('tv-zoom-fries');

        }else{

            disc.classList.add('tv-zoom-addon');

        }

    }else if(
        desc.kind==='side' &&
        desc.p &&
        sideKind(desc.p)==='drinks'
    ){

        disc.classList.add('tv-zoom-drink');

    }image(disc,desc.src,desc.fallback,desc.name);
    const paper=mk('span','tv-paper-inner-v387');
    paper.setAttribute('aria-hidden','true');
    disc.prepend(paper);
    tvSmartCenterV3892(disc);
    if(desc.kind==='mod' && disc.querySelector('img')){
        for(const el of [a,disc,disc.querySelector('img')]){
            el.style.setProperty('opacity','1','important');
            el.style.setProperty('filter','none','important');
            el.style.setProperty('mix-blend-mode','normal','important');
        }
    }
    a.append(disc,name,cost,controls,status);cardData.set(a,{desc,disc,controls,status});return a;}
 
 // TISH-SAUCE-SECTION-V5077
 function tvSauceBucketsV5077(buckets,tr){
   const normalize=value=>String(value??'').normalize('NFKC')
     .replace(/[\u064B-\u065F\u0670\u0640]/g,'').trim().toLowerCase();
   const sauceName=value=>/(?:^|[\s\-_/])(?:sauces?|dips?|dressing|ketchup|mayonnaise|mayo|mustard|ranch|aioli|bbq|barbecue)(?=$|[\s\-_/])|صوص|سوس|صلص[هة]|تغميس|كاتشب|كتشب|مايونيز|مايون[يى]ز|رانش|باربكيو|باربيكيو|مستردة|خردل/.test(normalize(value));
   const sauceCategory=value=>/صوص|صلص[هة]|تغميس|(?:^|[\s\-_/])(?:sauces?|dips?|dressings?)(?=$|[\s\-_/])/.test(normalize(value));
   const categoryText=p=>[p?.category_name?.name,p?.category_name?.name_ar,
       typeof p?.category_name==='string'?p.category_name:'',
       p?.category?.name,p?.category?.name_ar].filter(Boolean).join(' ');
   const isSauce=(row,title)=>{
     if(row.kind==='mod'){
       const m=row.m||{},cfg=m.configuration||{};
       const type=normalize(cfg.tish_addon_category??m.addon_category??'');
       if(type==='sauce'||type==='sauces')return true;
       if(type==='addon'||type==='addons')return false;
       return sauceName([m.name,m.name_ar,m.name_en,row.name].filter(Boolean).join(' '))||
           sauceCategory([row.g?.name,row.g?.name_ar,title].filter(Boolean).join(' '));
     }
     // Existing standalone sides only; never introduce new catalog items.
     return row.kind==='side'&&sauceCategory(categoryText(row.p));
   };
   const additions=[],sauces=[],sections=[],seen=new Set();
   for(const [key,title,rows] of buckets){
     const rest=[];
     for(const row of rows){
       if(isSauce(row,title)){
         // Keep real modifier and standalone product identities distinct.
         const ident=row.kind+':'+String(row.key);
         if(!seen.has(ident)){seen.add(ident);sauces.push(row);}
       }else rest.push(row);
     }
     if(!rest.length)continue;
     const bucket=[key,title,rest];
     if(key.startsWith('section-'))sections.push(bucket);
     else additions.push(bucket);
   }
   /* TISH-DIRECT-ADDONS-V510543 */
   return [...additions,...(sauces.length?[['tish-sauces-v5077',tr('الصوصات','Sauces'),sauces]]:[]),...sections];
 }

 function sections(){const root=$('tvSections'),p=current(),s=state();root.replaceChildren();const buckets=[];
   for(const g of groups(p,s)){const rows=(g.modifiers||[]).map(m=>{const layer=m.configuration?.tish_builder_layer||m.builder_layer||{};const fries=/فرايز|fries|بطاطا/i.test(m.name||'')?CM.product(200):null;return{key:id(m.id),name:m.name,price:Number(m.price_delta||0),src:m.cutout_image||m.image_url||m.image||layer.image||layer.image_url||smallPhoto(fries),fallback:fries?.image||m.image,kind:'mod',g,m};});if(rows.length)buckets.push(['m'+g.id,g.name||tr('إضافات على مزاجك','Customize'),rows]);}
   const linked=linkedRowsV5087(p,modList(p,s).map(x=>x.m),CM.PRODUCTS,linked5087);
   const linkedRows=linked.map(a=>({key:id(a.id),name:a.name,price:Number(a.price),src:smallPhoto(a),fallback:a.image,kind:'side',p:a}));
   if(linkedRows.length)buckets.push(['linked-products-v5087',tr('منتجات مرتبطة بالوجبة','Pair with your meal'),linkedRows]);
   // Only the sections the manager offers with this item, in that order.
   const shownAlready=new Set(linkedRows.map(x=>x.key)),withheld=new Set((data.withheld?.[id(p.id)]||[]).map(String));
   for(const section of data.sections?.[id(p.id)]||[]){
     const rows=CM.PRODUCTS.filter(a=>id(a.category)===id(section)&&id(a.id)!==id(p.id)&&!withheld.has(id(a.id))&&!shownAlready.has(id(a.id)))
       .map(a=>({key:id(a.id),name:a.name,price:Number(a.price),src:smallPhoto(a),fallback:a.image,kind:'side',p:a}));
     if(rows.length)buckets.push(['section-'+section,category(rows[0].p),rows]);
   }
   for(const [key,title,rows] of tvSauceBucketsV5077(buckets,tr)){const section=mk('section','tv-section'),head=mk('div','tv-heading'),rail=mk('div','tv-rail');head.append(mk('h2','',title),mk('small','',tr('اسحب للمزيد ↔','Swipe ↔')));rail.tabIndex=0;rail.setAttribute('aria-label',title);rows.sort((a,b)=>Number(b.kind==='mod'?mAvailable(b.m):pAvailable(b.p))-Number(a.kind==='mod'?mAvailable(a.m):pAvailable(a.p)));for(const a of rows)rail.append(card(a));section.append(head,rail);root.append(section);rail.scrollLeft=s.scroll.get(key)||0;rail.addEventListener('scroll',()=>s.scroll.set(key,rail.scrollLeft),{passive:true});}
 }
 function controls(){const s=state();for(const node of $('tvSections').querySelectorAll('.tv-card')){const o=cardData.get(node),a=o.desc,isMod=a.kind==='mod',q=(isMod?s.mods:s.sides).get(a.key)||0,available=isMod?mAvailable(a.m):pAvailable(a.p),max=isMod?maxM(a.m):50,needs=!isMod&&complex(a.p);node.classList.toggle('selected',q>0);
    o.disc.setAttribute('aria-pressed',String(q>0));node.classList.toggle('blocked',!available);o.disc.disabled=!available||busy||locked;o.controls.replaceChildren();o.status.textContent=!available?tr('غير متوفر','Unavailable'):'';
   const change=(d,source)=>isMod?modifierChange(a.g,a.m,d,source):sideChange(a.p,d,source);
   if(needs){const link=mk('a','tv-standard',tr('اختيار التفاصيل','Choose options'));link.href=urlFor(a.p,true).href;o.controls.append(link);o.disc.onclick=()=>{if(available)location.href=link.href;};continue;}
   o.disc.onclick=()=>change(1,o.disc);
   if(q){const minus=button('tv-dec','−',tr('إنقاص ','Decrease ')+a.name);minus.disabled=busy||locked;minus.onclick=()=>change(-1,o.disc);o.controls.append(minus,mk('b','',q));}
   if(available){const plus=button('','+',tr('إضافة ','Add ')+a.name);plus.disabled=q>=max||busy||locked;plus.onclick=()=>change(1,o.disc);o.controls.append(plus);}
 }}


 // TISH-CART-REASONS-V38.6
 // TISH-PAPER-NOTICE-V38.8

 let tvLastUnavailableV388='';

 function tvReasonV386(message){

    // Remove the former persistent inline error.
    document.getElementById(
        'tvCartReasonV386'
    )?.remove();

    if(message){
        notice(message);
    }
 }

 function tvReportV386(message){

    tvReasonV386(message);
 }

 const unavailableText=p=>p.available===true&&p.liveVisible!==false&&liveProducts.get(id(p.id))===true&&CM.mealUnavailable?.(p)
    ?CM.mealLabel(p)
    :tr('غير متوفر حالياً','Currently unavailable');
 const checkFailed=()=>!stockAt&&!stockPromise&&lastAttempt>0;
 // The button always says why it cannot be pressed, and becomes the retry after a failed check.
 function paintBuy(p){
    const buy=$('tvBuy'),failed=!busy&&checkFailed(),checking=busy||(!stockAt&&!failed);
    buy.disabled=busy||locked||(!failed&&!pAvailable(p));
    buy.setAttribute('aria-busy',String(checking));
    buy.textContent=checking?tr('جارٍ التحقق من التوفر…','Checking availability…')
        :failed?tr('أعد المحاولة','Try again')
        :pAvailable(p)?tr('إضافة للسلة','Add to cart'):unavailableText(p);
 }

 function tvAvailabilityReasonV386(p){

    // Do not display a warning while the initial
    // availability request is still loading.

    if(!stockAt || !p){
        return;
    }

    if(pAvailable(p)){

        tvLastUnavailableV388='';
        return;
    }

    const key=String(p.id);

    // Avoid repeating the same notice every time
    // quantity or price is rendered.

    if(tvLastUnavailableV388===key){
        return;
    }

    tvLastUnavailableV388=key;

    // Orderable later today: the badge and the button already give the time.
    if(p.available===true&&CM.mealUnavailable?.(p)&&liveProducts.get(key)===true)return;

    notice(
        p.name+' — '+unavailableText(p)
    );
 }

 function paint(source=null,animate=true){const p=current(),s=state();controls();stickers(source);const n=total(),d=previous===null?0:n-previous;const el=$('tvTotal');el.textContent=money(n);$('tvQty').textContent=s.qty;$('tvMinus').disabled=s.qty<=1||busy||locked;$('tvPlus').disabled=s.qty>=50||busy||locked;paintBuy(p);if(!busy&&!locked)tvAvailabilityReasonV386(p);$('tvRetry').hidden=busy||!checkFailed();$('tvSold').hidden=pAvailable(p)||(!stockAt&&!checkFailed());$('tvSold').textContent=stockAt?unavailableText(p):checkFailed()?tr('تعذر التحقق من التوفر. تحقق من الاتصال ثم أعد المحاولة.','Could not check availability. Check your connection and try again.'):tr('جارٍ التحقق من التوفر…','Checking availability…');
   if(animate&&d&&!reduce()){priceAnim?.cancel();priceAnim=el.animate?.([{transform:'translateY(0) scale(1)'},{transform:'translateY(-9px) scale(1.18)'},{transform:'translateY(3px) scale(.94)'},{transform:'translateY(-3px) scale(1.04)'},{transform:'translateY(0) scale(1)'}],{duration:440,easing:'ease-out'});el.parentElement.querySelectorAll('.tv-delta').forEach(e=>e.remove());const f=mk('span','tv-delta',(d>0?'+':'−')+money(Math.abs(d)));f.style.color=d>0?'#39784f':'#ad190f';el.parentElement.append(f);f.onanimationend=()=>f.remove();}
   previous=n;updateHeroBadge();if(heroMoving){for(const key of ['tvBuy','tvMinus','tvPlus'])$(key).disabled=true;}
 }
 function render(){tvLastUnavailableV388='';tvReasonV386('');stageRender();info();sections();paint(null,false);notice('');}
 function finish(i,historyUpdate=true){
   index=wrap(i);locked=false;drag=null;setHeroMoving(false);
   render();
   if(historyUpdate)history.replaceState(history.state,'',urlFor(current()).href);
   if(!reduce())document.querySelector('.tv-detail')?.animate?.([{opacity:.76,transform:'translateY(3px)'},{opacity:1,transform:'translateY(0)'}],{duration:180,easing:'ease-out'});
 }
 function go(step){
   if(locked||busy||list.length<2)return;
   locked=true;setHeroMoving(true);
   const sign=document.documentElement.dir==='rtl'?1:-1,target=index+step;
   positions(step*slideStep()*sign,true);
   if(reduce())finish(target);else setTimeout(()=>finish(target),heroDuration+25);
 }
 function jump(i){
   if(busy||locked||heroMoving||i===index)return;
   if(i===wrap(index+1))go(1);else if(i===wrap(index-1))go(-1);else finish(i);
 }
 function cancelHero(){
   drag=null;setHeroMoving(false);positions(0,true);paint(null,false);
 }
 stage.addEventListener('pointerdown',e=>{
   if(locked||busy||list.length<2||e.target.closest('button')||(e.pointerType==='mouse'&&e.button!==0)||drag)return;
   drag={id:e.pointerId,x:e.clientX,y:e.clientY,axis:null,dx:0,t:performance.now()};stage.setPointerCapture(e.pointerId);
 });
 stage.addEventListener('pointermove',e=>{
   if(!drag||e.pointerId!==drag.id)return;
   const x=e.clientX-drag.x,y=e.clientY-drag.y;
   if(!drag.axis&&Math.max(Math.abs(x),Math.abs(y))>8)drag.axis=Math.abs(x)>Math.abs(y)*1.2?'x':'y';
   if(drag.axis!=='x')return;
   if(!heroMoving)setHeroMoving(true);
   drag.dx=Math.max(-slideStep(),Math.min(slideStep(),x));positions(drag.dx);
 });
 stage.addEventListener('pointerup',e=>{
   if(!drag||e.pointerId!==drag.id)return;
   const d=drag;drag=null;
   const velocity=Math.abs(d.dx)/Math.max(1,performance.now()-d.t);
   if(d.axis==='x'&&(Math.abs(d.dx)>Math.max(42,slideStep()*.17)||(Math.abs(d.dx)>25&&velocity>.65))){
     const sign=document.documentElement.dir==='rtl'?1:-1;go(d.dx*sign>0?1:-1);
   }else cancelHero();
 });
 stage.addEventListener('pointercancel',()=>{if(drag)cancelHero();});
 stage.addEventListener('lostpointercapture',()=>{if(drag)cancelHero();});
 $('tvIngredients').addEventListener('toggle',()=>{state().ingredients=$('tvIngredients').open;});
 $('tvPlus').onclick=()=>{if(!busy&&!locked){state().qty=Math.min(50,state().qty+1);paint();}};
 $('tvMinus').onclick=()=>{if(!busy&&!locked){state().qty=Math.max(1,state().qty-1);paint();}};
 function valid(p,s){if(!pAvailable(p))return unavailableText(p);if(p.isVariantProduct&&!variant(p,s))return tr('اختر النوع','Choose a variant');for(const g of groups(p,s)){const chosen=(g.modifiers||[]).filter(m=>s.mods.get(id(m.id)));const min=g.required?Math.max(1,Number(g.min)||0):Number(g.min)||0;if(chosen.length<min||Number(g.max)>0&&chosen.length>Number(g.max)||g.selection_type==='single'&&chosen.length>1)return tr('راجع اختيارات ','Check choices for ')+g.name;for(const m of chosen){const n=s.mods.get(id(m.id));if(!mAvailable(m)||!Number.isInteger(n)||n<1||n>maxM(m))return tr('راجع توفر الإضافة: ','Check add-on: ')+m.name;}}for(const [key,n] of s.sides){const a=CM.product(key);if(!pAvailable(a)||complex(a)||!Number.isInteger(n)||n<1||n>50)return tr('راجع توفر المنتجات الجانبية','Check side items');}return '';}
 $('tvBuy').onclick=async()=>{if(busy||locked)return;
    if(!stockAt){$('tvRetry').onclick();return;}
    tvReasonV386('');
    window.TishCartFailureV386=null;busy=true;paint(null,false);const p=current(),s=state();try{if(!await refresh(true)){tvReportV386(tr(
        'تعذر الاتصال للتحقق من توفر المنتج. أعد المحاولة.',
        'Unable to verify availability. Please retry.'
    ));return;}const error=valid(p,s);if(error){tvReportV386(error);return;}const modifiers=modList(p,s).filter(({m})=>s.mods.has(id(m.id))).map(({m})=>({modifier_id:m.id,quantity:s.mods.get(id(m.id))}));const sides=[...s.sides].map(([key,quantity])=>({id:key,quantity}));if(CM.addMealBundle(p.id,s.qty,{variantId:s.variant,modifiers},sides)!==true){tvReportV386(
        window.TishCartFailureV386?.message
        ||tr(
            'تعذر إكمال إضافة الوجبة. أعد المحاولة.',
            'Unable to add the meal. Please retry.'
        )
    );return;}tvReasonV386('');
    notice(tr('تمت إضافة الوجبة للسلة ✓','Meal added to cart ✓'));CM.syncBadges?.();}catch(e){console.error(e);tvReportV386(tr(
        'حدث خطأ أثناء إضافة الطلب. أعد المحاولة.',
        'An error occurred while adding the order.'
    ));}finally{busy=false;paint(null,false);}};
 $('tvRetry').onclick=async()=>{if(busy||stockPromise)return; $('tvRetry').disabled=true;try{const check=refresh(true);paint(null,false);const ok=await check;sections();paint(null,false);notice(ok?'':tr('تعذر التحقق من التوفر، استخدم العرض العادي','Availability check failed. Use standard view.'));}finally{$('tvRetry').disabled=false;}};
 function measure(){const nav=document.querySelector('.bottom-nav'),r=nav?.getBoundingClientRect();const b=r&&r.height&&r.bottom>=innerHeight-24?Math.max(0,innerHeight-r.top):0;const detail=document.querySelector('.tv-detail')?.getBoundingClientRect();if(detail&&detail.width>0){document.body.style.setProperty('--tv-dock-left',detail.left+'px');document.body.style.setProperty('--tv-dock-width',detail.width+'px');}document.body.style.setProperty('--tv-nav',b+'px');document.body.style.setProperty('--tv-buy',$('tvCheckout').offsetHeight+'px');}
 window.addEventListener('resize',()=>{positions();measure();},{passive:true});
 if(window.ResizeObserver){const ro=new ResizeObserver(measure);ro.observe($('tvCheckout'));const nav=document.querySelector('.bottom-nav');if(nav)ro.observe(nav);}
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)refresh().then(()=>paint(null,false));});
 document.addEventListener('tish:availability-changed',()=>{if(!document.hidden&&Date.now()-stockAt>30000&&Date.now()-lastAttempt>30000)refresh().then(()=>paint(null,false));});
 
 document.addEventListener(
    'tish:meal-window-changed',
    ()=>paint(null,false)
 );

 // Preload all category photos once, without opening additional product documents.
 list.forEach(p=>{const src=smallPhoto(p);if(src){const img=new Image();img.src=src;}});
 $('tvLayout').hidden=false;$('tvCheckout').hidden=false;$('tvFallback').hidden=true;render();measure();refresh().then(ok=>{sections();paint(null,false);if(!ok)notice(tr('تعذر التحقق من التوفر. استخدم العرض العادي أو أعد المحاولة.','Availability unavailable. Use standard view or retry.'));});console.info('TISH CATEGORY V5056 READY',list.length);
};
if(document.readyState==='complete')start();else window.addEventListener('load',start,{once:true});
})();

/* TISH-MENU-V5070-SCROLL-1 */
;(() => {
    'use strict';
    const init = () => {
        if (!document.body.classList.contains('tish-category-viewer')) return;
        const root = document.getElementById('tvRoot');
        const stage = document.getElementById('tvStage');
        const dots = document.getElementById('tvDots');
        const sections = document.getElementById('tvSections');
        const checkout = document.getElementById('tvCheckout');
        if (!root || !stage || !dots || !sections || !checkout || root.dataset.tv5070Ready) return;
        root.dataset.tv5070Ready = '1';
        const english = document.documentElement.lang.toLowerCase().startsWith('en');
        const reduced = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
        const rtl = el => getComputedStyle(el).direction === 'rtl';
        const railSelector = '.tv-rail,.tv5070-cat-nav';
        const railOf = target => target instanceof Element ? target.closest(railSelector) : null;
        const wheelTimers = new WeakMap();
        let drag = null, suppress = null;
        function moveRail(rail, delta) {
            const max = Math.max(0, rail.scrollWidth - rail.clientWidth);
            if (max < 2) return false;
            const min = rtl(rail) ? -max : 0, upper = rtl(rail) ? 0 : max;
            const old = rail.scrollLeft;
            const next = Math.max(min, Math.min(upper, old + delta));
            if (Math.abs(next - old) < .5) return false;
            rail.classList.add('tv5070-moving');
            rail.scrollLeft = next;
            return true;
        }
        root.addEventListener('wheel', e => {
            const rail = railOf(e.target);
            if (!rail || e.ctrlKey || e.shiftKey || Math.abs(e.deltaX) > Math.abs(e.deltaY) || !e.deltaY) return;
            const scale = e.deltaMode === 1 ? 16 : e.deltaMode === 2 ? rail.clientWidth : 1;
            if (!moveRail(rail, e.deltaY * scale * (rtl(rail) ? -1 : 1))) return;
            e.preventDefault();
            clearTimeout(wheelTimers.get(rail));
            wheelTimers.set(rail, setTimeout(() => {
                if (!drag || drag.rail !== rail) rail.classList.remove('tv5070-moving');
            }, 160));
        }, {passive:false});
        root.addEventListener('pointerdown', e => {
            const rail = railOf(e.target);
            if (!rail || e.pointerType !== 'mouse' || e.button !== 0 ||
                rail.scrollWidth - rail.clientWidth < 2) return;
            drag = {rail, id:e.pointerId, x:e.clientX, y:e.clientY, last:e.clientX, moved:false};
            suppress = null;
        });
        window.addEventListener('pointermove', e => {
            if (!drag || e.pointerId !== drag.id) return;
            if (!drag.moved) {
                const dx = e.clientX - drag.x, dy = e.clientY - drag.y;
                if (Math.abs(dx) < 8) return;
                if (Math.abs(dy) > Math.abs(dx)) {drag = null; return;}
                drag.moved = true;
                drag.rail.classList.add('tv5070-dragging');
                try {drag.rail.setPointerCapture(e.pointerId);} catch (_) {}
            }
            e.preventDefault();
            moveRail(drag.rail, drag.last - e.clientX);
            drag.last = e.clientX;
        }, {passive:false});
        function endDrag(e) {
            if (!drag || (e && e.pointerId !== drag.id)) return;
            if (drag.moved) {
                suppress = {rail:drag.rail, until:performance.now() + 350};
                drag.rail.classList.remove('tv5070-dragging','tv5070-moving');
                try {drag.rail.releasePointerCapture(drag.id);} catch (_) {}
            }
            drag = null;
        }
        window.addEventListener('pointerup', endDrag);
        window.addEventListener('pointercancel', endDrag);
        window.addEventListener('blur', () => endDrag());
        root.addEventListener('click', e => {
            if (e.detail !== 0 && suppress && performance.now() < suppress.until &&
                railOf(e.target) === suppress.rail) {
                e.preventDefault();e.stopImmediatePropagation();suppress = null;
            }
        }, true);
        root.addEventListener('dragstart', e => {
            if (railOf(e.target)) e.preventDefault();
        });

        // Category shortcuts are built only from the existing rendered sections.
        const categoryNav = document.createElement('nav');
        categoryNav.className = 'tv5070-cat-nav';
        categoryNav.setAttribute('aria-label', english ? 'Product groups' : 'فئات الإضافات والمنتجات');
        sections.before(categoryNav);
        const groups = () => Array.from(sections.querySelectorAll('.tv-section'));
        let signature = '', chosen = 0;
        function markCategory(index) {
            chosen = index;
            Array.from(categoryNav.children).forEach((b,i) => b.setAttribute('aria-pressed',String(i === index)));
        }
        function rebuildCategories() {
            const labels = groups().map(s => s.querySelector('.tv-heading h2')?.textContent.trim() || '');
            const next = JSON.stringify(labels);
            if (signature === next) return;
            signature = next;
            categoryNav.replaceChildren();
            categoryNav.hidden = labels.length < 2 || labels.some(label => !label);
            if (categoryNav.hidden) return;
            labels.forEach((label,i) => {
                const b = document.createElement('button');
                b.type = 'button';b.textContent = label;
                b.addEventListener('click', () => {
                    const target = groups()[i];if (!target) return;
                    markCategory(i);
                    target.scrollIntoView({block:'start',inline:'nearest',behavior:reduced()?'instant':'smooth'});
                });
                categoryNav.append(b);
            });
            markCategory(Math.min(chosen, labels.length - 1));
        }
        new MutationObserver(rebuildCategories).observe(sections,{childList:true});
        rebuildCategories();

        // Reuse existing product controls; never synthesize purchase actions.
        const nav = document.createElement('div');
        nav.className = 'tv5070-nav';nav.hidden = true;
        const prev = document.createElement('button'), next = document.createElement('button');
        prev.type = next.type = 'button';
        prev.textContent = rtl(stage) ? '›' : '‹';
        next.textContent = rtl(stage) ? '‹' : '›';
        prev.setAttribute('aria-label',english?'Previous product':'المنتج السابق');
        next.setAttribute('aria-label',english?'Next product':'المنتج التالي');
        nav.append(prev,next);
        dots.closest('.tv-indicator')?.after(nav);
        const dotItems = () => Array.from(dots.querySelectorAll('.tv-dot,button')).filter((el,i,arr) =>
            !arr.some(other => other !== el && other.contains(el)));
        function activeDot(items) {
            const matches = items.map((el,i) =>
                el.matches('.active,.is-active,.current,.selected,.is-current,.on,[aria-current="true"],[aria-current="page"],[aria-selected="true"],[aria-pressed="true"]') ? i : -1).filter(i=>i>=0);
            return matches.length === 1 ? matches[0] : -1;
        }
        function syncNav() {
            const items = dotItems(), i = activeDot(items);
            nav.hidden = items.length < 2 || i < 0 || items.some(el=>typeof el.click !== 'function');
            prev.disabled = i <= 0;
            next.disabled = i < 0 || i >= items.length - 1;
        }
        let lastMove = 0;
        function navigate(step) {
            const items = dotItems(), i = activeDot(items);
            if (i < 0 || i + step < 0 || i + step >= items.length || nav.hidden) return false;
            if (document.body.classList.contains('tv-hero-moving') || performance.now() - lastMove < 380) return true;
            lastMove = performance.now();
            items[i+step].click();
            return true;
        }
        prev.addEventListener('click',()=>navigate(-1));
        next.addEventListener('click',()=>navigate(1));
        new MutationObserver(syncNav).observe(dots,{childList:true,subtree:true,attributes:true,attributeFilter:['class','aria-current','aria-selected','aria-pressed']});
        syncNav();
        if (!stage.hasAttribute('tabindex')) stage.tabIndex = 0;
        stage.addEventListener('keydown',e=>{
            if (e.target !== stage || !['ArrowLeft','ArrowRight'].includes(e.key)) return;
            const step = (e.key === 'ArrowRight' ? 1 : -1) * (rtl(stage) ? -1 : 1);
            if (navigate(step)) e.preventDefault();
        });
        stage.addEventListener('wheel',e=>{
            if (e.ctrlKey || e.shiftKey || (e.target instanceof Element && e.target.closest('button,a,input,select,textarea'))) return;
            // Vertical wheel browses products only over the hero. At edges page scroll remains native.
            const horizontal = Math.abs(e.deltaX) > Math.abs(e.deltaY);
            const delta = horizontal ? e.deltaX * (rtl(stage)?-1:1) : e.deltaY;
            if (Math.abs(delta) < 8) return;
            if (navigate(delta > 0 ? 1 : -1)) e.preventDefault();
        },{passive:false});
        const reserve = () => root.style.setProperty('--tv5070-checkout',Math.ceil(checkout.getBoundingClientRect().height || 112)+'px');
        if ('ResizeObserver' in window) new ResizeObserver(reserve).observe(checkout);
        window.addEventListener('resize',reserve,{passive:true});reserve();
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',init,{once:true});
    else init();
})();


/* TISH-DIRECT-ADDONS-NAV-V510543 */
(function(){
    function syncAddonSections(){

        const root=document.getElementById('tvSections');

        if(!root)return;

        const normalize=text=>
            String(text||'').replace(/\s+/g,' ').trim();

        const names=new Set([
            'إضافات على مزاجك',
            'اضافات على مزاجك',
            'إضافات علي مزاجك',
            'إضافات على كيفك',
            'الإضافات',
            'Customize',
            'Add-ons',
            'Additions'
        ]);

        const nav=document.querySelector('.tv5070-cat-nav');

        if(nav){

            nav.querySelectorAll('button').forEach(button=>{

                const label=normalize(button.textContent);

                if(names.has(label)){

                    button.dataset.tishAddonNavHidden='1';
                    button.hidden=true;

                    if(button.getAttribute('aria-pressed')==='true'){
                        button.setAttribute('aria-pressed','false');
                    }
                }
            });
        }

        root.querySelectorAll('.tv-section .tv-heading h2')
            .forEach(heading=>{

                const label=normalize(heading.textContent);

                if(names.has(label)){

                    const title=document.documentElement.lang
                        .startsWith('en')
                        ? 'Add-ons'
                        : 'الإضافات';

                    if(heading.textContent!==title){
                        heading.textContent=title;
                    }
                }
            });
    }

    function init(){

        const root=document.getElementById('tvRoot');

        if(!root)return;

        syncAddonSections();

        const observer=new MutationObserver(()=>{
            syncAddonSections();
        });

        observer.observe(root,{
            childList:true,
            subtree:true
        });
    }

    if(document.readyState==='loading'){
        document.addEventListener('DOMContentLoaded',init);
    }else{
        init();
    }
})();

