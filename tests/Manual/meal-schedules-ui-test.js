// Standalone regression test: node tests/Manual/meal-schedules-ui-test.js
const fs=require('fs'),vm=require('vm'),assert=require('assert'),path=require('path');
const source=fs.readFileSync(path.join(__dirname,'../../public/assets/js/customer-menu/meal-schedules.js'),'utf8');
function fixture(lang,initialMs){
    let elapsed=0, render;
    const make=()=>({textContent:'',hidden:false,style:{},animate(){this.animated=(this.animated||0)+1;}});
    const nodes={};
    for(const k of ['.meal-hours','.meal-message','.meal-clock','.meal-cta','.meal-next','.meal-progress','.meal-next-time','[data-part="hours"]','[data-part="minutes"]','[data-part="seconds"]'])nodes[k]=make();
    nodes['.meal-progress'].firstElementChild=make();
    const attrs={};
    const card={dataset:{meal:'breakfast',mealUrl:'/menu/B01/products?meal=breakfast'},hidden:false,querySelector:k=>nodes[k],getAttribute:k=>attrs[k],setAttribute:(k,v)=>attrs[k]=v,removeAttribute:k=>delete attrs[k]};
    const root={querySelectorAll:()=>[card],addEventListener(){},contains:()=>true};
    const w={enabled:true,count:1,start:'08:00',end:'12:00',starts_ms:100000,ends_ms:14500000,next_start_ms:86500000,state:initialMs<100000?'upcoming':initialMs<14500000?'open':'ended'};
    const context={window:{TishMealSchedule:{en:lang==='en',initial:{server_ms:initialMs,windows:{breakfast:w},revision:'initial'}},matchMedia:()=>({matches:false})},document:{getElementById:()=>root,addEventListener(){}},performance:{now:()=>elapsed},setInterval(fn,ms){if(ms===1000)render=fn;},fetch:async()=>({ok:false})};
    vm.runInNewContext(source,context);
    return {card,nodes,attrs,tick(ms){elapsed+=ms;render();}};
}
for(const lang of ['ar','en']){
    const x=fixture(lang,99000);
    assert.equal(x.card.dataset.state,'upcoming');assert.equal(x.attrs.href,'/menu/B01/products?meal=breakfast');assert.equal(x.attrs['aria-disabled'],undefined);
    assert.equal(x.nodes['[data-part="seconds"]'].textContent,'01');
    x.tick(1000);
    assert.equal(x.card.dataset.state,'open');assert.equal(x.attrs.href,'/menu/B01/products?meal=breakfast');
    x.tick(1000);assert(x.nodes['[data-part="seconds"]'].animated>0);
    x.tick(14399000);
    assert.equal(x.card.dataset.state,'ended');assert.equal(x.attrs.href,'/menu/B01/products?meal=breakfast');assert.equal(x.attrs['tabindex'],undefined);
    assert.equal(x.nodes['.meal-clock'].hidden,true);assert.equal(x.nodes['.meal-next-time'].textContent,'08:00');
    assert.equal(x.nodes['.meal-message'].textContent,lang==='en'?'Closed for today':'انتهى موعد اليوم');
}
console.log('PASS: bilingual meal countdown, exact boundaries, browseable links and animation');

const cardSource=fs.readFileSync(path.join(__dirname,'../../public/assets/js/customer-menu/tish-product-circle-card-v8.js'),'utf8');
let closed=true, toasts=0, adds=0;
const product={id:152,name:'Breakfast toast',category_name:'Breakfast',available:true,price:20,requiresChoices:false};
const windowMock={CustomerMenu:{esc:String,isFavorite:()=>false,money:String,image:()=>'<img>',mealUnavailable:()=>closed,mealToast:()=>toasts++,addToCart:()=>{adds++;return true;}},setTimeout(){}};
vm.runInNewContext(cardSource,{window:windowMock,console});
const cards=windowMock.TishProductCircleCard;
const markup=cards.render(product,{});
assert(markup.includes('data-add="152"'));
assert(!markup.includes(' disabled'));
assert(!markup.includes('fa-clock'));
const button={disabled:false,dataset:{},querySelector:()=>null,classList:{add(){},remove(){}}};
assert.equal(cards.addFromButton(button,product,'/product/152'),false);
assert.equal(toasts,1);assert.equal(adds,0);
closed=false;
assert.equal(cards.addFromButton(button,product,'/product/152'),true);
assert.equal(adds,1);
console.log('PASS: normal product card, closed meal toast, add after opening');
