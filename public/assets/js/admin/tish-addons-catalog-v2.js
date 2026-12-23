(()=>{
'use strict';
function init(){
 const norm=s=>String(s??'').replace(/\s+/g,' ').trim();
 const table=[...document.querySelectorAll('table')].find(t=>{const h=norm(t.tHead?.textContent||'');return ['الإضافة','المواد والاستهلاك','المنتج','الحالة','الإدارة'].every(x=>h.includes(x))});
 if(!table||table.dataset.ta86Ready||table.tBodies.length!==1)return;
 // TISH-ADDON-CONSISTENCY-V5081
 const rows=[...table.tBodies[0].rows].filter(r=>r.dataset.addonId&&(r.cells.length===8||r.cells.length===6));
 const hasCost=table.tHead.rows[0].cells.length===8;
 const families=window.TishAddonFamiliesV5081||[];
 const byId=new Map();
 for(const f of families)for(const id of f.member_ids||[]){
   const k=String(id);if(!byId.has(k))byId.set(k,[]);byId.get(k).push(f);
 }
 // linked-only catalogs must render even with no custom records
 const make=(tag,cls,txt)=>{const n=document.createElement(tag);if(cls)n.className=cls;if(txt!==undefined)n.textContent=txt;return n};
 const label=c=>{const lines=(c.innerText||c.textContent).split('\n').map(norm).filter(Boolean);return lines[0]||norm(c.textContent)};
 const numeric=s=>/^\d+(?:[.,]\d+)?$/.test(s)?Number(s.replace(',','.')):null;
 const canonical=s=>norm(s).toLowerCase().replace(/[\u064B-\u065F\u0670\u0640]/g,'').replace(/[أإآ]/g,'ا');
 const records=rows.map(row=>{
  const c=row.cells,name=label(c[0]),state=norm(c[hasCost?6:4].textContent),cost=hasCost?norm(c[3].textContent):'غير متاح';
  const matches=byId.get(row.dataset.addonId)||[],family=matches.length===1?matches[0]:null;
  const inactive=/غير\s*مفعلة|مسودة|غير\s*نشطة|معطلة/.test(state);
  return {row,name,family,product:norm(c[hasCost?5:3].textContent),price:norm(c[1].textContent),materials:norm(c[2].textContent),cost,margin:hasCost?norm(c[4].textContent):'',active:!inactive&&/مفعلة|نشطة/.test(state),missing:hasCost&&(/غير مكتمل|غير متوفر/.test(cost)||!cost||/^[—–-]+$/.test(cost)),search:norm(row.textContent).toLowerCase()};
 });

 // TISH-UNIFIED-ADDON-CATALOG-V5090
 const linkedData=window.TishUnifiedAddonsV5090||{};
 const linkedProducts=new Map((linkedData.products||[]).map(p=>[String(p.id),p]));
 const linkedGroups=new Map();
 const statuses={active:'مفعلة',disabled:'معطلة',draft:'مسودة'};
 for(const [sid,links] of Object.entries(linkedData.links||{})){
   const source=linkedProducts.get(String(sid));
   if(!source)continue;
   const visible=(links||[]).filter(r=>Object.hasOwn(statuses,r.state));
   if(!visible.length)continue;
   const group={k:'linked:'+sid,name:source.name,source,linked:true,all:visible,records:[]};
   for(const r of visible){
     const parent=linkedProducts.get(String(r.parent));
     const product=parent?.name||('منتج #'+r.parent);
     const search=norm([source.name,source.name_en,source.category,product,parent?.name_en,'منتج مرتبط',statuses[r.state]].join(' ')).toLowerCase();
     if(linkedData.status&&((linkedData.status==='active')!==(r.state==='active')))continue;
     const q=norm(linkedData.q).toLowerCase();
     if(q&&!search.includes(q))continue;
     group.records.push({row:null,name:source.name,product,active:r.state==='active',state:r.state,missing:false,search,parentId:r.parent,price:source.price,linked:true});
   }
   if(group.records.length)linkedGroups.set(group.k,group);
 }

 const groups=new Map();
 for(const x of records){const k=x.family?'family:'+x.family.key:'record:'+x.row.dataset.addonId;if(!groups.has(k))groups.set(k,{k,name:x.family?.name||x.name,family:x.family,records:[]});groups.get(k).records.push(x)}
 for(const [k,g] of linkedGroups){groups.set(k,g);records.push(...g.records);}
 const list=[...groups.values()].sort((a,b)=>a.name.localeCompare(b.name,'ar'));
 const unique=(arr,key)=>[...new Set(arr.map(x=>x[key]).filter(Boolean))];
 const panel=make('section','ta86');panel.dir='rtl';
 const intro=make('div','ta86-intro');intro.append(make('h3','','كتالوج الإضافات الموحد'),make('p','','اضغط على أي مؤشر لتصفية الروابط، أو اختر بطاقة لإدارة الإضافة.'));
 panel.append(intro);
 const stats=make('div','ta86-stats');
 const modes=[['all','أنواع الإضافات',list.length],['active','روابط مفعلة',records.filter(x=>x.active).length],['inactive','روابط غير مفعلة',records.filter(x=>!x.active).length],['missing','تكلفة ناقصة (مخصصة)',records.filter(x=>x.missing).length]];
 let mode='all',selected=null,raw=false;
 const buttons=new Map();
 for(const [k,title,value] of modes){const b=make('button','ta86-stat');b.type='button';b.append(make('span','',title),make('strong','',String(value)));b.addEventListener('click',()=>{mode=k;selected=null;raw=false;draw()});stats.append(b);buttons.set(k,b)}
 panel.append(stats);
 const tools=make('div','ta86-tools'),search=make('input','ta86-input'),product=make('select','ta86-input'),toggle=make('button','ta86-secondary','سجلات الإضافات المخصصة');
 search.type='search';search.placeholder='ابحث في الكتالوج الحالي…';search.setAttribute('aria-label','بحث الإضافات');
 product.setAttribute('aria-label','تصفية حسب المنتج');
 const opt=(v,n)=>{const o=make('option','',n);o.value=v;product.append(o)};
 opt('','كل المنتجات');unique(records,'product').sort((a,b)=>a.localeCompare(b,'ar')).forEach(n=>opt(n,n));
 toggle.type='button';toggle.addEventListener('click',()=>{raw=!raw;selected=null;draw()});
 const kind=make('select','ta86-input');kind.setAttribute('aria-label','مصدر الإضافة');
 for(const [value,name] of [['','كل أنواع الإضافات'],['custom','إضافة مخصصة'],['linked','منتج موجود']]){const o=make('option','',name);o.value=value;kind.append(o);}
 kind.addEventListener('change',()=>{selected=null;draw()});
 tools.append(search,product,kind,toggle);panel.append(tools);
 const result=make('div','ta86-result');result.setAttribute('aria-live','polite');panel.append(result);
 const grid=make('div','ta86-grid');panel.append(grid);
 const detail=make('div','ta86-detail');detail.hidden=true;
 const title=make('h3',''),desc=make('p',''),close=make('button','ta86-secondary','إغلاق التفاصيل');close.type='button';
 close.addEventListener('click',()=>{selected=null;raw=false;draw()});
 detail.append(title,desc,close);
 const wrapper=table.closest('.table-responsive,.overflow-x-auto,.table-wrapper')||table;
 wrapper.before(panel);wrapper.before(detail);wrapper.classList.add('ta86-original');
 function match(x){return (!kind.value||(kind.value==='linked')===!!x.linked)&&(mode==='all'||(mode==='inactive'?!x.active:x[mode]))&&(!product.value||x.product===product.value)&&(!norm(search.value)||x.search.includes(norm(search.value).toLowerCase()))}


 // TISH-UNIFIED-ADDON-UX-V50901
 function compactMealsV50901(card,chips){
   const items=[...chips.children],limit=3;
   const block=make('div','t50901-meals'),head=make('div','t50901-meal-head');
   head.append(make('strong','','الوجبات المرتبطة ('+items.length+')'));
   const more=make('button','t50901-more');more.type='button';
   let expanded=false;
   function paint(){
     items.forEach((item,i)=>{item.hidden=!expanded&&i>=limit;});
     more.hidden=items.length<=limit;
     more.setAttribute('aria-expanded',String(expanded));
     more.textContent=expanded?'عرض أقل':'عرض '+Math.max(0,items.length-limit)+' أخرى';
   }
   more.addEventListener('click',()=>{expanded=!expanded;paint();});
   head.append(more);block.append(head,chips);card.append(block);paint();
 }

 function linkedCard(g,rr){
   const card=make('article','ta86-card');card.dataset.tish5079='1';card.dataset.linkedSource=String(g.source.id);
   const head=make('div','ta86-card-head');
   head.append(make('h4','',g.name),make('span','ta86-count',rr.length+' رابط في العرض'));card.append(head);
   card.append(make('span','t5090-kind linked','منتج موجود · '+g.source.category+' · سعر الفرع'));
   const n=g.all.filter(r=>r.state==='active').length,d=g.all.filter(r=>r.state==='draft').length;
   card.append(make('div','tish5079-state '+(n?'':'off'),[n+' مفعلة',g.all.length-n-d>0?(g.all.length-n-d)+' معطلة':'',d>0?d+' مسودة':''].filter(Boolean).join(' · ')));
   const facts=make('div','ta86-facts');
   const fact=(n,v)=>{const f=make('div','');f.append(make('span','',n),make('strong','',v));facts.append(f)};
   fact('السعر الأساسي ₪',g.source.price||'—');fact('التكلفة','غير محسوبة');
   fact('الاستهلاك','حسب المنتج الأصلي');card.append(facts);
   const chips=make('div','ta86-chips');
   for(const r of rr)chips.append(make('span','ta86-chip '+(r.active?'':'ta86-off'),r.product+' · '+statuses[r.state]));
   compactMealsV50901(card,chips);
   if(!g.source.eligible)card.append(make('div','ta86-warning','المنتج الأصلي غير منشور أو غير فعال؛ يمكن تعديل الروابط أو إزالتها دون تفعيله تلقائياً.'));
   const actions=make('div','t5090-linked-controls');
   const button=(text,fn,cls='')=>{const b=make('button',cls,text);b.type='button';b.addEventListener('click',fn);actions.append(b);return b};
   const edit=mode=>document.getElementById('t5085-create')?.dispatchEvent(new CustomEvent('tish:edit-linked-v5090',{detail:{id:String(g.source.id),mode}}));
   button('إدارة الوجبات المرتبطة',()=>edit('edit'),'t50901-primary');
   if(g.all.some(r=>r.state!=='active'))button('تفعيل',()=>edit('enable')).disabled=!g.source.eligible;
   if(n)button('تعطيل',()=>confirmLinked(g,'disable'));
   button('حذف الروابط',()=>confirmLinked(g,'archive'),'danger');
   card.append(actions);return card;
 }
 function confirmLinked(g,mode){
   const root=document.querySelector('.ac');if(!root)return;
   let dialog=document.getElementById('t5090-confirm');
   if(!dialog){dialog=make('dialog','');dialog.id='t5090-confirm';root.append(dialog);}
   if(typeof dialog.showModal!=='function'){alert('المتصفح لا يدعم نافذة التأكيد. استخدم نموذج الربط للتعطيل.');return;}
   if(dialog.open)return;
   dialog.replaceChildren();
   const f=make('form','');f.method='POST';f.action=linkedData.action;f.dataset.confirmBypass='1';
   for(const [name,value] of Object.entries({_token:linkedData.csrf,operation:'linked_product_save',linked_source:g.source.id,linked_mode:mode,linked_snapshot:linkedData.snapshots?.[g.source.id]||''})){
     const i=make('input','');i.type='hidden';i.name=name;i.value=String(value);f.append(i);
   }
   const archive=mode==='archive';
   f.append(make('h3','',archive?'حذف روابط المنتج':'تعطيل روابط المنتج'),make('p','',g.name+' — '+g.all.length+' رابط في النطاق الكامل.'));
   f.append(make('p','',archive?'سيتم حذف المسودات وأرشفة الروابط المنشورة حتى لا يظهر المنتج مرة أخرى كاقتراح تلقائي. المنتج الأصلي وفواتيره محفوظة.':'سيتم تعطيل الروابط المفعلة فقط، دون تغيير المنتج الأصلي أو المسودات.'));
   const label=make('label',''),check=make('input','');check.type='checkbox';check.name='linked_confirmed';check.value='1';check.required=true;label.append(check,document.createTextNode(' أؤكد الإجراء على كامل روابط هذا المنتج'));f.append(label);
   const actions=make('div','t5090-confirm-buttons'),cancel=make('button','','إلغاء'),submit=make('button','',archive?'حذف الروابط':'تعطيل الروابط');
   cancel.type='button';submit.type='submit';cancel.onclick=()=>{if(f.dataset.submitting!=='1')dialog.close()};
   actions.append(cancel,submit);f.append(actions);dialog.append(f);
   f.addEventListener('submit',e=>{if(!f.checkValidity()||f.dataset.submitting==='1'){e.preventDefault();return;}f.dataset.submitting='1';submit.disabled=true;cancel.disabled=true;submit.textContent='جاري الحفظ…';});
   dialog.oncancel=e=>{if(f.dataset.submitting==='1')e.preventDefault();};
   dialog.showModal();
 }

 function draw(){
  for(const [k,b] of buttons)b.setAttribute('aria-pressed',String(k===mode));
  grid.replaceChildren();let shown=0;
  for(const g of list){
   const rr=g.records.filter(match);if(!rr.length)continue;shown++;if(g.linked){grid.append(linkedCard(g,rr));continue;}
   const card=make('article','ta86-card'),head=make('div','ta86-card-head');
   if(g.family)card.dataset.addonFamily=g.family.key;
   head.append(make('h4','',g.name),make('span','ta86-count',unique(rr,'product').length+' منتج في العرض'));
   card.append(head,make('span','t5090-kind','إضافة مخصصة'));
   const prices=unique(rr,'price'),mats=unique(rr,'materials'),costs=unique(rr,'cost');
   const facts=make('div','ta86-facts');
   const fact=(n,v)=>{const d=make('div','');d.append(make('span','',n),make('strong','',v||'—'));facts.append(d)};
   fact('سعر البيع ₪',prices.length===1?prices[0]:'أسعار متعددة');
   if(hasCost)fact('تكلفة المواد ₪',costs.length===1?costs[0]:'تكاليف مختلفة');
   fact('الاستهلاك',mats.length===1?mats[0]:'استهلاك مختلف حسب الرابط');
   card.append(facts);
   const chips=make('div','ta86-chips');
   for(const p of unique(rr,'product')){
    const pr=rr.filter(x=>x.product===p),chip=make('span','ta86-chip '+(pr.some(x=>x.active)?'':'ta86-off'),p);
    chips.append(chip);
   }
   compactMealsV50901(card,chips);
   if(rr.some(x=>x.missing))card.append(make('div','ta86-warning','تكلفة تحتاج مراجعة'));
   if(prices.length>1||mats.length>1)card.append(make('div','ta86-warning','اختلاف بين السجلات — لا يتم دمجها تلقائيًا'));
   const actions=make('div','ta86-card-actions'),b=make('button','ta86-action','إدارة المنتجات'),history=make('button','ta86-secondary','السجلات');
   b.type=history.type='button';
   const showRecords=()=>{selected=g.k;raw=false;draw();detail.scrollIntoView({block:'nearest',behavior:'auto'})};
   b.addEventListener('click',()=>{if(g.family&&families.filter(f=>canonical(f.name)===canonical(g.name)).length===1&&window.TishCentralAddonUI?.open(g.name,b)){selected=null;raw=false;/* Keep clicked card in DOM; hide original details without rebuilding catalog. */detail.hidden=true;wrapper.classList.add('ta86-closed');toggle.textContent='سجلات الإضافات المخصصة';return}showRecords()});
   history.addEventListener('click',showRecords);
   actions.append(b,history);card.append(actions);grid.append(card);
  }
  result.textContent='عرض '+shown+' تعريف من '+list.length+'، ضمن '+records.length+' رابط مطابق لفلاتر الصفحة. تكلفة المنتجات المرتبطة غير محسوبة في هذا العرض؛ الإجراءات تعرض نطاقها الكامل قبل الحفظ.';
  const g=groups.get(selected);
  detail.hidden=!raw&&!g;
  wrapper.classList.toggle('ta86-closed',!raw&&!g);
  if(raw||g){
   title.textContent=raw?'السجلات الأصلية للإضافات المخصصة':g.name+' — روابط المنتجات';
   desc.textContent='استخدم أدوات التعديل ومحرر المنتج الأصلية. لا يتم تعديل الروابط أو دمج السجلات من هذا العرض.';
  }
  for(const x of records)if(x.row)x.row.classList.toggle('ta86-row-hidden',!(match(x)&&(raw||g?.records.includes(x))));
  toggle.textContent=raw?'إخفاء السجلات المخصصة':'سجلات الإضافات المخصصة';
 }
 search.addEventListener('input',()=>{selected=null;draw()});product.addEventListener('change',()=>{selected=null;draw()});
 table.dataset.ta86Ready='1';draw();
 document.dispatchEvent(new CustomEvent('tish:addons-catalog-ready'));
 console.info('TISH ADDONS CATALOG V2 READY',list.length,records.length);
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
// TISH-ADDON-DASHBOARD-UX-V5086
