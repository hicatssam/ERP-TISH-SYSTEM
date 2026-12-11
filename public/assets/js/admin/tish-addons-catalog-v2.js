(()=>{
'use strict';
function init(){
 const norm=s=>String(s??'').replace(/\s+/g,' ').trim();
 const table=[...document.querySelectorAll('table')].find(t=>{const h=norm(t.tHead?.textContent||'');return ['الإضافة','المواد والاستهلاك','تكلفة المواد','فرق السعر والتكلفة','المنتج','الحالة','الإدارة'].every(x=>h.includes(x))});
 if(!table||table.dataset.ta86Ready||table.tBodies.length!==1)return;
 const rows=[...table.tBodies[0].rows].filter(r=>r.cells.length===8);
 if(!rows.length)return;
 const make=(tag,cls,txt)=>{const n=document.createElement(tag);if(cls)n.className=cls;if(txt!==undefined)n.textContent=txt;return n};
 const label=c=>{const lines=(c.innerText||c.textContent).split('\n').map(norm).filter(Boolean);return lines[0]||norm(c.textContent)};
 const numeric=s=>/^\d+(?:[.,]\d+)?$/.test(s)?Number(s.replace(',','.')):null;
 const canonical=s=>norm(s).toLowerCase().replace(/[\u064B-\u065F\u0670\u0640]/g,'').replace(/[أإآ]/g,'ا');
 const records=rows.map(row=>{
  const c=row.cells, name=label(c[0]),state=norm(c[6].textContent),cost=norm(c[3].textContent);
  const inactive=/غير\s*مفعلة|مسودة|غير\s*نشطة|معطلة/.test(state);
  return {row,name,product:norm(c[5].textContent),price:norm(c[1].textContent),materials:norm(c[2].textContent),cost,margin:norm(c[4].textContent),active:!inactive&&/مفعلة|نشطة/.test(state),missing:/غير مكتمل|غير متوفر/.test(cost)||!cost||/^[—–-]+$/.test(cost),search:norm(row.textContent).toLowerCase()};
 });
 const groups=new Map();
 for(const x of records){const k=canonical(x.name);if(!groups.has(k))groups.set(k,{k,name:x.name,records:[]});groups.get(k).records.push(x)}
 const list=[...groups.values()].sort((a,b)=>a.name.localeCompare(b.name,'ar'));
 const unique=(arr,key)=>[...new Set(arr.map(x=>x[key]).filter(Boolean))];
 const panel=make('section','ta86');panel.dir='rtl';
 const intro=make('div','ta86-intro');intro.append(make('h3','','كتالوج الإضافات'),make('p','','اختر الإضافة لإدارة المنتجات المرتبطة بها أو راجع السجلات الفردية عند الحاجة.'));
 panel.append(intro);
 const stats=make('div','ta86-stats');
 const modes=[['all','أنواع الإضافات',list.length],['active','روابط مفعلة',records.filter(x=>x.active).length],['inactive','روابط غير مفعلة',records.filter(x=>!x.active).length],['missing','تكلفة غير مكتملة',records.filter(x=>x.missing).length]];
 let mode='all',selected=null,raw=false;
 const buttons=new Map();
 for(const [k,title,value] of modes){const b=make('button','ta86-stat');b.type='button';b.append(make('span','',title),make('strong','',String(value)));b.addEventListener('click',()=>{mode=k;selected=null;raw=false;draw()});stats.append(b);buttons.set(k,b)}
 panel.append(stats);
 const tools=make('div','ta86-tools'),search=make('input','ta86-input'),product=make('select','ta86-input'),toggle=make('button','ta86-secondary','عرض السجلات الأصلية');
 search.type='search';search.placeholder='ابحث عن إضافة أو منتج أو مادة';search.setAttribute('aria-label','بحث الإضافات');
 product.setAttribute('aria-label','تصفية حسب المنتج');
 const opt=(v,n)=>{const o=make('option','',n);o.value=v;product.append(o)};
 opt('','كل المنتجات');unique(records,'product').sort((a,b)=>a.localeCompare(b,'ar')).forEach(n=>opt(n,n));
 toggle.type='button';toggle.addEventListener('click',()=>{raw=!raw;selected=null;draw()});
 tools.append(search,product,toggle);panel.append(tools);
 const result=make('div','ta86-result');result.setAttribute('aria-live','polite');panel.append(result);
 const grid=make('div','ta86-grid');panel.append(grid);
 const detail=make('div','ta86-detail');detail.hidden=true;
 const title=make('h3',''),desc=make('p',''),close=make('button','ta86-secondary','إغلاق التفاصيل');close.type='button';
 close.addEventListener('click',()=>{selected=null;raw=false;draw()});
 detail.append(title,desc,close);
 const wrapper=table.closest('.table-responsive,.overflow-x-auto,.table-wrapper')||table;
 wrapper.before(panel);wrapper.before(detail);wrapper.classList.add('ta86-original');
 function match(x){return (mode==='all'||(mode==='inactive'?!x.active:x[mode]))&&(!product.value||x.product===product.value)&&(!norm(search.value)||x.search.includes(norm(search.value).toLowerCase()))}
 function draw(){
  for(const [k,b] of buttons)b.setAttribute('aria-pressed',String(k===mode));
  grid.replaceChildren();let shown=0;
  for(const g of list){
   const rr=g.records.filter(match);if(!rr.length)continue;shown++;
   const card=make('article','ta86-card'),head=make('div','ta86-card-head');
   head.append(make('h4','',g.name),make('span','ta86-count',unique(rr,'product').length+' منتج'));
   card.append(head);
   const prices=unique(rr,'price'),mats=unique(rr,'materials'),costs=unique(rr,'cost');
   const facts=make('div','ta86-facts');
   const fact=(n,v)=>{const d=make('div','');d.append(make('span','',n),make('strong','',v||'—'));facts.append(d)};
   fact('سعر البيع ₪',prices.length===1?prices[0]:'أسعار متعددة');
   fact('تكلفة المواد ₪',costs.length===1?costs[0]:'تكاليف مختلفة');
   fact('الاستهلاك',mats.length===1?mats[0]:'استهلاك مختلف حسب الرابط');
   card.append(facts);
   const chips=make('div','ta86-chips');
   for(const p of unique(rr,'product')){
    const pr=rr.filter(x=>x.product===p),chip=make('span','ta86-chip '+(pr.some(x=>x.active)?'':'ta86-off'),p);
    chips.append(chip);
   }
   card.append(chips);
   if(rr.some(x=>x.missing))card.append(make('div','ta86-warning','تكلفة تحتاج مراجعة'));
   if(prices.length>1||mats.length>1)card.append(make('div','ta86-warning','اختلاف بين السجلات — لا يتم دمجها تلقائيًا'));
   const actions=make('div','ta86-card-actions'),b=make('button','ta86-action','إدارة المنتجات'),history=make('button','ta86-secondary','السجلات');
   b.type=history.type='button';
   const showRecords=()=>{selected=g.k;raw=false;draw();detail.scrollIntoView({block:'nearest',behavior:'auto'})};
   b.addEventListener('click',()=>{if(window.TishCentralAddonUI?.open(g.name,b)){selected=null;raw=false;/* Keep clicked card in DOM; hide original details without rebuilding catalog. */detail.hidden=true;wrapper.classList.add('ta86-closed');toggle.textContent='عرض السجلات الأصلية';return}showRecords()});
   history.addEventListener('click',showRecords);
   actions.append(b,history);card.append(actions);grid.append(card);
  }
  result.textContent='عرض '+shown+' نوع إضافة من '+list.length+'، ضمن '+records.length+' سجل حالي';
  const g=groups.get(selected);
  detail.hidden=!raw&&!g;
  wrapper.classList.toggle('ta86-closed',!raw&&!g);
  if(raw||g){
   title.textContent=raw?'السجلات الأصلية':g.name+' — روابط المنتجات';
   desc.textContent='استخدم أدوات التعديل ومحرر المنتج الأصلية. لا يتم تعديل الروابط أو دمج السجلات من هذا العرض.';
  }
  for(const x of records)x.row.classList.toggle('ta86-row-hidden',!(match(x)&&(raw||g?.records.includes(x))));
  toggle.textContent=raw?'إخفاء السجلات الأصلية':'عرض السجلات الأصلية';
 }
 search.addEventListener('input',()=>{selected=null;draw()});product.addEventListener('change',()=>{selected=null;draw()});
 table.dataset.ta86Ready='1';draw();
 document.dispatchEvent(new CustomEvent('tish:addons-catalog-ready'));
 console.info('TISH ADDONS CATALOG V2 READY',list.length,records.length);
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();