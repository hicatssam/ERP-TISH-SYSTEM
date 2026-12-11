(()=>{
'use strict';
function init(){
 const root=document.querySelector('.trmi');if(!root)return;
 const cards=[...root.querySelectorAll('.trmi-card')],byId=new Map(cards.map(c=>[c.dataset.id,c]));
 const s=root.querySelector('#trmi-search'),c=root.querySelector('#trmi-category'),p=root.querySelector('#trmi-status'),u=root.querySelector('#trmi-usage'),result=root.querySelector('#trmi-results');
 const norm=x=>String(x||'').toLowerCase().trim().replace(/\s+/g,' ');
 function filter(){let n=0;for(const card of cards){
  const d=card.dataset,show=(!s.value||norm(d.search).includes(norm(s.value)))&&(!c.value||c.value===d.category)&&(!p.value||(p.value==='present')===(d.present==='1'))&&(u.value==='all'||(u.value==='actual'&&d.actual==='1')||(u.value==='active'&&d.active==='1')||(u.value==='inactive'&&d.active==='0'));
  card.hidden=!show;if(show)n++;
 }result.textContent='عرض '+n+' من '+cards.length+' مادة خام';}
 [s,c,p,u].forEach(x=>x.addEventListener(x===s?'input':'change',filter));filter();
 for(const card of cards){
  const form=card.querySelector('.trmi-upload'),file=form.querySelector('input[type=file]'),save=form.querySelector('button'),photo=card.querySelector('.trmi-photo');
  let img=photo.querySelector('img'),initial=img?.getAttribute('src'),blob=null;
  function listen(image){image.addEventListener('error',()=>{image.hidden=true});image.addEventListener('load',()=>{image.hidden=false});}
  if(img)listen(img);
  file.addEventListener('change',()=>{
   if(blob)URL.revokeObjectURL(blob);blob=null;save.disabled=!file.files.length;
   if(!file.files.length){if(img){if(initial)img.src=initial;else img.remove()}return}
   if(!img||!img.isConnected){img=document.createElement('img');img.alt=card.dataset.name;photo.append(img);listen(img)}
   blob=URL.createObjectURL(file.files[0]);img.src=blob;img.hidden=false;
  });
  form.addEventListener('submit',()=>{save.disabled=true;save.textContent='جارٍ الحفظ…'});
 }
 const bulk=root.querySelector('[data-bulk-files]'),list=root.querySelector('.trmi-bulk-list'),form=bulk.closest('form'),button=form.querySelector('button');
 function validate(){
  list.replaceChildren();let valid=bulk.files.length>0&&bulk.files.length<=20;const seen=new Set();
  for(const f of bulk.files){
   const m=f.name.match(/^([1-9]\d*)\.(jpg|jpeg|png|webp)$/i),card=m&&byId.get(m[1]),ok=!!card&&card.dataset.saved!=='1'&&!seen.has(m[1])&&f.size<=4194304;
   const row=document.createElement('div');row.textContent=f.name+' — '+(card?card.dataset.name:'رقم غير مطابق')+(ok?'':' · يحتاج مراجعة');row.className=ok?'':'trmi-error';list.append(row);
   if(m)seen.add(m[1]);if(!ok)valid=false;
  }
  button.disabled=!valid;
 }bulk.addEventListener('change',validate);validate();
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();