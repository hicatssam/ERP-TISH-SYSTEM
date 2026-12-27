const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const js = fs.readFileSync(path.resolve(__dirname,'../../public/assets/js/customer-menu/tish-paper-motion-v10.js'),'utf8');
function setup(support = true, reduced = false) {
  const observed = [];
  const callbacks=[];
  class MockObserver {
    constructor(callback, options){this.callback=callback;this.options=options;callbacks.push(this);}
    observe(el){observed.push(el);}
    unobserve(){}
  }
  const body={classList:{add(){},remove(){}}};
  const win={matchMedia:()=>({matches:reduced,addEventListener(){}}),requestAnimationFrame:cb=>cb(),setTimeout:cb=>{},};
  if(support) win.IntersectionObserver=MockObserver;
  const document={body,querySelectorAll:()=>[],createElement:()=>({className:'',style:{setProperty(){}},setAttribute(){}})};
  vm.runInNewContext(js,{window:win,document,console});
  return {win,document,observed,callbacks};
}
function mockCard(id){const classes=new Set();return {
 dataset:{id:String(id)},style:{setProperty(name,value){this[name]=value}},classList:{add(...x){x.forEach(a=>classes.add(a))},remove(...x){x.forEach(a=>classes.delete(a))},contains(x){return classes.has(x)}},addEventListener(){},removeEventListener(){},classes};}
test('graceful no-IntersectionObserver keeps product cards visible',()=>{
  const {win}=setup(false);const c=mockCard(1);win.TishPaperMotion.observe({querySelectorAll:()=>[c]});
  assert(c.classes.has('paper-motion-done'));
});
test('reduced motion skips observer and reveals cards immediately',()=>{
  const {win,callbacks}=setup(true,true);const c=mockCard(2);win.TishPaperMotion.observe({querySelectorAll:()=>[c]});
  assert(c.classes.has('paper-motion-done')); assert.equal(callbacks.length,0);
});
test('stagger is 0/50/100/150 and cards are ready before they are scrolled into view',()=>{
  const {win,callbacks}=setup(true);const cards=[0,1,2,3,4].map(mockCard);
  win.TishPaperMotion.observe({querySelectorAll:()=>cards});
  assert.deepEqual(cards.map(c=>c.style['--paper-delay']),['0ms','50ms','100ms','150ms','0ms']);
  assert.equal(callbacks[0].options.threshold,0);
  assert.match(callbacks[0].options.rootMargin,/^300px 0px 300px/);
  callbacks[0].callback([{isIntersecting:true,target:cards[0]}]);
  assert(cards[0].classes.has('paper-motion-visible'));
});
test('no second reveal for same product after re-render',()=>{
  const {win,callbacks}=setup(true);const a=mockCard(1);
  win.TishPaperMotion.observe({querySelectorAll:()=>[a]});
  callbacks[0].callback([{isIntersecting:true,target:a}]);
  const b=mockCard(1);win.TishPaperMotion.observe({querySelectorAll:()=>[b]});
  assert(b.classes.has('paper-motion-done'));
});
test('motion API exposes category and favorite synchronization',()=>{
  const {win}=setup(true);
  assert.equal(typeof win.TishPaperMotion.categories,'function');
  assert.equal(typeof win.TishPaperMotion.syncFavorites,'function');
});

test('favorite sync updates ARIA and heart without recreating catalog DOM',()=>{
  const {win,document}=setup(true,true);
  const flags=new Set(),attrs={};
  const icon={className:'fa-regular fa-heart'};
  const heart={dataset:{fav:'42'},classList:{toggle(name,on){if(on)flags.add(name);else flags.delete(name);}},setAttribute(name,val){attrs[name]=val},querySelector(sel){return sel==='i'?icon:null},closest(){return {querySelector(){return {textContent:'برجر دجاج'}}}}};
  document.querySelectorAll=()=>[heart];
  win.TishPaperMotion.syncFavorites('42',true);
  assert.equal(attrs['aria-pressed'],'true');
  assert.equal(icon.className,'fa-solid fa-heart');
  win.TishPaperMotion.syncFavorites('42',false);
  assert.equal(attrs['aria-pressed'],'false');
  assert.equal(icon.className,'fa-regular fa-heart');
});