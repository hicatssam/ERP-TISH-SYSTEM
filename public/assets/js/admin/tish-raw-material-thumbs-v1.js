(()=>{
'use strict';
function init(){
 const data=document.getElementById('tish-raw-thumbs-data');if(!data)return;
 let list;try{list=JSON.parse(data.textContent)}catch{return}
 const norm=s=>String(s||'').replace(/\s+/g,' ').trim().toLowerCase(),byName=new Map(),byId=new Map();
 for(const m of list){byId.set(String(m.id),m);for(const name of m.names){const k=norm(name);if(!k)continue;if(byName.has(k)&&byName.get(k)?.id!==m.id)byName.set(k,null);else if(!byName.has(k))byName.set(k,m)}}
 // Restrict decoration to product/material columns; never guess by partial names.
 function decorate(){
  for(const table of document.querySelectorAll('main table')){
   const header=table.tHead?.rows[table.tHead.rows.length-1];if(!header)continue;
   const columns=[...header.cells].map((c,i)=>({c,i})).filter(({c})=>/^(المنتج|اسم المنتج|المنتج \/ المادة|المادة|اسم المادة|المادة الخام|الصنف|اسم الصنف|product|material)$/i.test(norm(c.textContent))).map(x=>x.i);
   for(const body of table.tBodies)for(const row of body.rows)for(const i of columns){
    const cell=row.cells[i];if(!cell||cell.querySelector('img'))continue;
    let m=null;
    const id=cell.dataset.productId||row.dataset.productId;
    if(id)m=byId.get(String(id));
    if(!id){
     const names=[...cell.querySelectorAll('strong,b,.product-name,.material-name')].map(n=>norm(n.textContent));
     names.push(norm((cell.innerText||'').split('\n')[0]),norm(cell.textContent));
     const matches=[...new Set(names.map(n=>byName.get(n)).filter(Boolean))];if(matches.length===1)m=matches[0];
    }
    if(!m?.url)continue;
    const img=document.createElement('img');img.className='tish-raw-thumb';img.src=m.url;img.alt='';img.loading='lazy';img.decoding='async';img.addEventListener('error',()=>img.hidden=true);cell.prepend(img);
   }
  }
 }
 decorate();
 // Handle dynamically refreshed rows, with a single queued pass.
 const root=document.querySelector('main.dahab-content')||document.querySelector('main');
 if(root){let queued=false;new MutationObserver(records=>{if(queued||!records.some(r=>[...r.addedNodes].some(n=>n.nodeType===1&&!n.matches('.tish-raw-thumb'))))return;queued=true;requestAnimationFrame(()=>{queued=false;decorate()})}).observe(root,{subtree:true,childList:true})}
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();