(()=>{
'use strict';
function init(){
 const norm=s=>String(s??'').replace(/\s+/g,' ').trim();
 const tables=[...document.querySelectorAll('table')];
 const table=tables.find(t=>{const h=norm(t.tHead?.textContent||t.querySelector('tr')?.textContent);return ['الإضافة','المواد والاستهلاك','تكلفة المواد','فرق السعر والتكلفة','المنتج','الحالة','الإدارة'].every(x=>h.includes(x));});
 if(!table||table.dataset.ta85Ready||table.tBodies.length!==1)return;
 const tbody=table.tBodies[0];
 const rows=[...tbody.rows].filter(row=>row.cells.length===8);
 if(!rows.length)return;
 table.dataset.ta85Ready='1';table.classList.add('ta85-table');
 const make=(tag,cls,txt)=>{const n=document.createElement(tag);if(cls)n.className=cls;if(txt!==undefined)n.textContent=txt;return n};
 const nameOf=cell=>{
  const first=cell.querySelector('strong,b,.fw-bold,.font-semibold,.font-bold');
  if(first&&norm(first.textContent))return norm(first.textContent);
  return norm((cell.innerText||cell.textContent).split('\n').find(x=>norm(x))||'');
 };
 const records=rows.map((row,index)=>{
  const c=row.cells,status=norm(c[6].textContent),cost=norm(c[3].textContent);
  const inactive=/غير\s*مفعلة|مسودة|غير\s*نشطة|معطلة/.test(status);
  const active=!inactive&&/مفعلة|نشطة/.test(status);
  const missing=/غير مكتملة|غير مكتمل|غير متوفرة|غير متوفر/.test(cost)||!cost||/^[—–-]+$/.test(cost);
  const name=nameOf(c[0]),product=norm(c[5].textContent);
  row.classList.add('ta85-row');if(missing)c[3].classList.add('ta85-cost-missing');
  if(active)c[6].classList.add('ta85-active');else if(inactive)c[6].classList.add('ta85-inactive');
  return {row,index,name,product,active,inactive,missing,search:norm(row.textContent).toLowerCase()};
 });
 const panel=make('section','ta85-panel');panel.dir='rtl';panel.setAttribute('aria-label','ملخص وإدارة الإضافات المعروضة');
 const top=make('div','ta85-top'),heading=make('div','ta85-heading');
 heading.append(make('h3','','نظرة عامة على الإضافات'),make('p','','المؤشرات والفلترة للنتائج المعروضة في الجدول الحالي؛ البحث الأصلي والفرع المحدد يبقيان كما هما.'));
 top.append(heading);panel.append(top);
 const metrics=make('div','ta85-metrics'),filters=make('div','ta85-filters');
 const statDefs=[['all','الإضافات المعروضة',records.length,''],['active','مفعلة',records.filter(x=>x.active).length,'green'],['inactive','غير مفعلة / مسودة',records.filter(x=>x.inactive).length,'neutral'],['missing','تكلفة غير مكتملة',records.filter(x=>x.missing).length,'amber']];
 let mode='all';
 const statButtons=new Map();
 for(const [key,label,n,color] of statDefs){
  const button=make('button','ta85-metric '+(color?'ta85-'+color:''));button.type='button';button.setAttribute('aria-pressed',String(key==='all'));button.append(make('span','',label),make('strong','',String(n)));
  button.addEventListener('click',()=>{mode=key;apply()});metrics.append(button);statButtons.set(key,button);
 }
 panel.append(metrics);
 const field=(label,node)=>{const wrap=make('label','ta85-field');wrap.append(make('span','',label),node);return wrap};
 const search=make('input','ta85-input');search.type='search';search.placeholder='اسم الإضافة، المنتج، المادة...';search.autocomplete='off';
 const product=make('select','ta85-input'),order=make('select','ta85-input');
 const option=(select,value,label)=>{const n=make('option','',label);n.value=value;select.append(n)};
 option(product,'','كل المنتجات المعروضة');
 const collator=new Intl.Collator('ar',{numeric:true,sensitivity:'base'});
 for(const name of [...new Set(records.map(x=>x.product).filter(Boolean))].sort(collator.compare))option(product,name,name);
 for(const [value,label] of [['original','الترتيب الأصلي'],['product','تجميع حسب المنتج'],['name','تجميع حسب اسم الإضافة'],['cost','التكاليف غير المكتملة أولًا']])option(order,value,label);
 const clear=make('button','ta85-reset','مسح الفلترة السريعة');clear.type='button';
 filters.append(field('بحث سريع في النتائج',search),field('المنتج',product),field('طريقة العرض',order),clear);panel.append(filters);
 const footer=make('div','ta85-footer'),count=make('span','ta85-count');count.setAttribute('aria-live','polite');
 footer.append(count,make('span','ta85-caption','اضغط على المؤشر لتصفية السجلات. الفرق هو سعر البيع ناقص تكلفة المواد فقط.'));panel.append(footer);
 const empty=make('div','ta85-empty','لا توجد إضافات مطابقة للفلترة السريعة.');empty.hidden=true;
 const wrapper=table.closest('.table-responsive,.overflow-x-auto,.table-wrapper')||table;
 wrapper.before(panel);wrapper.after(empty);
 function apply(){
  const q=norm(search.value).toLowerCase(),p=product.value,o=order.value;
  for(const [key,b] of statButtons)b.setAttribute('aria-pressed',String(key===mode));
  const matches=x=>(mode==='all'||x[mode])&&(!p||x.product===p)&&(!q||x.search.includes(q));
  const sorted=records.slice().sort((a,b)=>{
   if(o==='product')return collator.compare(a.product,b.product)||collator.compare(a.name,b.name)||a.index-b.index;
   if(o==='name')return collator.compare(a.name,b.name)||collator.compare(a.product,b.product)||a.index-b.index;
   if(o==='cost')return Number(b.missing)-Number(a.missing)||a.index-b.index;
   return a.index-b.index;
  });
  let n=0,last=null;
  for(const x of sorted){
   const visible=matches(x),group=o==='product'?x.product:o==='name'?x.name:null;
   x.row.classList.toggle('ta85-filtered',!visible);
   x.row.classList.toggle('ta85-group-start',visible&&group!==null&&group!==last);
   if(visible){n++;last=group;}
   tbody.append(x.row);
  }
  count.textContent='عرض '+n+' من '+records.length+' إضافة';
  empty.hidden=n!==0;
 }
 search.addEventListener('input',apply);product.addEventListener('change',apply);order.addEventListener('change',apply);
 clear.addEventListener('click',()=>{search.value='';product.value='';order.value='original';mode='all';apply()});
 apply();
 console.info('TISH ADDONS UX V1 READY',records.length);
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();