(()=>{
'use strict';
const norm=s=>String(s??'').replace(/\s+/g,' ').trim();
const canonical=s=>norm(s).toLowerCase().replace(/[\u064B-\u065F\u0670\u0640]/g,'').replace(/[أإآ]/g,'ا');
function init(){
 const panel=document.querySelector('.tcad-panel'),select=document.getElementById('tcad-family');
 if(!panel||!select)return;
 const forms=[...panel.querySelectorAll('.tcad-form')];
 if(!forms.length)return;
 const make=(tag,cls,txt)=>{const n=document.createElement(tag);if(cls)n.className=cls;if(txt!==undefined)n.textContent=txt;return n};
 const header=panel.querySelector('.tcad-header');
 const close=make('button','tcad-btn tcad-close','×');close.type='button';close.setAttribute('aria-label','إغلاق النافذة');close.title='إغلاق';
 header.append(close);
 const title=panel.querySelector('#tcad-title');title.tabIndex=-1;
 const selector=panel.querySelector('.tcad-select');
 let lastTrigger=null;
 const dialog=document.createElement('dialog');
 const supported=typeof dialog.showModal==='function';
 if(supported){
  dialog.className='tcad-dialog';dialog.dir='rtl';dialog.setAttribute('aria-labelledby','tcad-title');
  document.body.append(dialog);dialog.append(panel);
 }
 function show(){for(const f of forms)f.hidden=f.dataset.family!==select.value;}
 function reveal(){
  panel.hidden=false;
  if(supported&&!dialog.open){dialog.showModal();document.documentElement.classList.add('tcad-modal-open')}
  title.focus({preventScroll:true});
  if(!supported)panel.scrollIntoView({block:'start',behavior:'auto'});
 }
 function open(name,trigger){
  const same=forms.filter(f=>canonical(f.dataset.familyName)===canonical(name));
  if(!same.length)return false;
  lastTrigger=trigger||null;
  selector.hidden=same.length===1;
  for(const o of select.options)o.hidden=same.length>1&&o.value!==''&&!same.some(f=>f.dataset.family===o.value);
  select.value=same.length===1?same[0].dataset.family:'';
  show();reveal();
  const active=forms.find(f=>!f.hidden);if(active)active.querySelector('.tcad-form-body')?.scrollTo(0,0);
  return true;
 }
 window.TishCentralAddonUI={open};
 function finishClose(){
  document.documentElement.classList.remove('tcad-modal-open');
  panel.hidden=true;
  if(lastTrigger?.isConnected)lastTrigger.focus();
 }
 function requestClose(){
  const dirty=forms.filter(f=>f.dataset.dirty==='1');
  if(dirty.length&&!window.confirm('هل تريد إغلاق النافذة وإلغاء التغييرات غير المحفوظة؟'))return;
  for(const f of dirty)f.querySelector('.tcad-reset')?.click();
  if(supported&&dialog.open)dialog.close();else finishClose();
 }
 close.addEventListener('click',requestClose);
 if(supported){
  dialog.addEventListener('cancel',e=>{e.preventDefault();requestClose()});
  dialog.addEventListener('close',finishClose);
  // A backdrop click is not a save/cancel action. Keep selections intact.
 }
 select.addEventListener('change',show);
 for(const f of forms){
  const inputs=[...f.querySelectorAll('input[name="products[]"]')],sync=f.querySelector('.tcad-sync'),price=f.querySelector('.tcad-price-input'),confirm=f.querySelector('[name=confirmed]'),save=f.querySelector('[type=submit]');
  const search=f.querySelector('.tcad-search'),review=f.querySelector('.tcad-review'),count=f.querySelector('.tcad-count');
  const category=make('select','form-control tcad-category');category.setAttribute('aria-label','فئة المنتجات');
  const options=(v,n)=>{const o=make('option','',n);o.value=v;category.append(o)};
  const relevant=new Set(inputs.filter(x=>x.closest('.tcad-product').dataset.existing==='1'||x.dataset.original==='1').map(x=>x.closest('.tcad-product').dataset.category));
  if(relevant.size)options('related','الفئات المرتبطة حاليًا');
  options('all','كل الفئات');options('selected','المنتجات المحددة فقط');
  const cats=[...new Set(inputs.map(x=>x.closest('.tcad-product').dataset.category).filter(Boolean))].sort((a,b)=>a.localeCompare(b,'ar'));
  for(const c of cats)options('cat:'+c,c);
  search.after(category);category.value=relevant.size?'related':'all';
  const visible=make('p','tcad-visible');visible.setAttribute('aria-live','polite');
  f.querySelector('.tcad-products').before(visible);
  const resetBtn=make('button','tcad-btn','إلغاء التغييرات');resetBtn.type='button';
  resetBtn.classList.add('tcad-reset');
  f.querySelector('.tcad-footer').insertBefore(resetBtn,save);
  if(supported){
   const body=make('div','tcad-form-body'),bottom=make('div','tcad-form-bottom');
   const reviewNode=f.querySelector('.tcad-review'),confirmNode=f.querySelector('.tcad-confirm'),footerNode=f.querySelector('.tcad-footer');
   for(const child of [...f.children]){
    if(child.matches('input[type="hidden"]'))continue;
    (child===reviewNode||child===confirmNode||child===footerNode?bottom:body).append(child);
   }
   const priceSection=body.querySelector('.tcad-price'),products=body.querySelector('.tcad-products');
   if(priceSection&&products)products.before(priceSection);
   f.append(body,bottom);
  }
  function filter(){
   const q=norm(search.value).toLowerCase(),cat=category.value;let n=0,hiddenSelected=0;
   for(const x of inputs){
    const row=x.closest('.tcad-product'),c=row.dataset.category;
    const ok=(cat==='all'||(cat==='related'&&relevant.has(c))||(cat==='selected'&&x.checked)||cat==='cat:'+c)&&norm(row.dataset.search).toLowerCase().includes(q);
    row.hidden=!ok;if(ok)n++;else if(x.checked)hiddenSelected++;
   }
   visible.textContent='عرض '+n+' من '+inputs.length+' منتج'+(hiddenSelected?' · '+hiddenSelected+' محددة خارج الفلتر':'');
  }
  function update(reset=true){
   const editable=inputs.filter(x=>!x.disabled),add=editable.filter(x=>x.checked&&x.dataset.original==='0'),remove=editable.filter(x=>!x.checked&&x.dataset.original==='1');
   count.textContent=inputs.filter(x=>x.checked).length+' منتج محدد';
   const changed=add.length||remove.length||sync.checked;
   f.dataset.dirty=changed?'1':'0';
   review.textContent=changed?'تغييرات غير محفوظة — تفعيل '+add.length+' · تعطيل '+remove.length+' · '+(sync.checked?'توحيد أسعار المحددة':'الأسعار الحالية محفوظة'):'لا توجد تغييرات على الروابط الحالية';
   price.disabled=!sync.checked;price.required=sync.checked;
   if(reset)confirm.checked=false;
   save.disabled=!confirm.checked||!changed;resetBtn.disabled=!changed;
   filter();
  }
  for(const x of inputs)x.addEventListener('change',()=>update());
  sync.addEventListener('change',()=>update());price.addEventListener('input',()=>update());confirm.addEventListener('change',()=>update(false));
  search.addEventListener('input',filter);category.addEventListener('change',filter);
  f.querySelectorAll('[data-select]').forEach(b=>b.addEventListener('click',()=>{for(const x of inputs)if(!x.disabled&&!x.closest('.tcad-product').hidden)x.checked=b.dataset.select==='all';update()}));
  resetBtn.addEventListener('click',()=>{for(const x of inputs)x.checked=x.dataset.original==='1';sync.checked=false;price.value=price.defaultValue;update()});
  f.addEventListener('submit',e=>{if(!confirm.checked||save.disabled){e.preventDefault();return}save.disabled=true;save.textContent='جارٍ الحفظ…';});
  update();
 }
 const preferred=panel.dataset.oldFamily;
 if(preferred&&forms.some(f=>f.dataset.family===preferred))select.value=preferred;
 show();
 if(preferred||panel.querySelector('.tcad-alert[role="alert"],.tcad-success[role="status"]')){
  selector.hidden=!!preferred&&forms.some(f=>f.dataset.family===preferred);
  reveal();
 }else panel.hidden=true;
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();