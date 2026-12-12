#!/usr/bin/env python3
"""TISH V50.84 - compact order correction UX, idempotent time presentation.
No order, stock, payment, or accounting changes."""
import argparse, os, re, shutil, stat, subprocess, tempfile
from pathlib import Path
from datetime import datetime
MARK="TISH-POS-CORRECTION-UX-V5084"
VIEW="resources/views/restaurant/order-correction.blade.php"
DATE="public/assets/js/date-format.js"
CSS=r"""
/* TISH-POS-CORRECTION-UX-V5084 */
@media screen{
 body.tish5084{background:#f6f3f4;padding:14px;color:#38232c;font-family:system-ui,-apple-system,"Segoe UI",Arial,sans-serif;font-size:14px}
 .tish5084 .wrap{max-width:1040px}
 .tish5084 .panel{padding:16px 20px;margin-bottom:12px;border-radius:13px;box-shadow:0 2px 8px #38232c08}
 .tish5084 h1{font-size:20px;line-height:1.5;margin:0}
 .tish5084 h2{font-size:17px;line-height:1.5}
 .tish5084 .muted{font-size:12px;color:#74616a;line-height:1.7}
 .tish5084 .btn{min-height:38px;padding:9px 14px;font-size:13px;transition:background .15s ease}
 .tish5084 .btn:focus-visible,.tish5084 button:focus-visible,.tish5084 input:focus-visible,.tish5084 textarea:focus-visible,.tish5084 select:focus-visible{outline:2px solid #98143c;outline-offset:2px}
 .tish5084 .btn.outline:hover{background:#fff2f6}
 .tish5084 .btn:not(.outline):hover:not(:disabled){background:#79102e}
 .tish5084 .btn:disabled{opacity:.55;cursor:not-allowed}
 .tish5084 label{font-size:13px;margin:8px 0 5px}
 .tish5084 input:not([type=checkbox]),.tish5084 textarea,.tish5084 select{font-size:14px;padding:10px 12px;border-color:#ded4d9;border-radius:8px}
 .tish5084 input::placeholder,.tish5084 textarea::placeholder{color:#9a8992}
 .tish5084 .tish5084-summary{display:grid;grid-template-columns:1.3fr 1fr 1fr;gap:10px;align-items:stretch;margin:10px 0}
 .tish5084 .tish5084-stat{min-width:0;display:flex;flex-direction:column;gap:4px;background:#faf7f8;border:1px solid #eee4e8;border-radius:10px;padding:12px;overflow-wrap:anywhere}
 .tish5084 .tish5084-stat strong{font-size:16px}
 .tish5084 .tish5084-total strong{font-size:24px;color:#98143c;font-variant-numeric:tabular-nums}
 .tish5084 .tish5084-nav{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
 .tish5084 .tish5084-nav .btn{flex:1 1 160px}
 .tish5084 .tish5084-tabs{display:flex;gap:6px;padding:5px;background:#eee6e9;border:1px solid #e5dce0;border-radius:11px;margin:0 0 12px}
 .tish5084 .tish5084-tabs button{flex:1;min-height:40px;border:0;background:transparent;color:#64525c;font:inherit;font-weight:650;border-radius:8px;cursor:pointer}
 .tish5084 .tish5084-tabs button[aria-pressed=true]{background:#fff;color:#98143c;box-shadow:0 1px 5px #39232e15}
 .tish5084 .tish5084-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 14px}
 .tish5084 .tish5084-fields .tish5084-span{grid-column:1/-1}
 .tish5084 .tish5084-save{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:12px;padding-top:12px;border-top:1px solid #eee4e8}
 .tish5084 .tish5084-save .btn{min-width:185px}
 .tish5084 .tish-amend-form{padding:12px!important;background:#fdfbfc}
 .tish5084 [hidden]{display:none!important}
 @media(max-width:650px){
   body.tish5084{padding:8px}
   .tish5084 .panel{padding:12px}
   .tish5084 .tish5084-summary{grid-template-columns:1fr 1fr}
   .tish5084 .tish5084-summary .tish5084-stat:last-child{grid-column:1/-1}
   .tish5084 .tish5084-fields{grid-template-columns:1fr}
   .tish5084 .tish5084-save .btn{width:100%}
   .tish5084 .tish5084-tabs button{font-size:12px}
 }
 @media(prefers-reduced-motion:reduce){.tish5084 .btn{transition:none}}
}
"""
SUMMARY=r"""
        <h1>إدارة الطلب <bdi dir="ltr" style="font-size:14px;color:#85737b">{{ $order->order_number }}</bdi></h1>
        @php
            $tish5084At=$order->created_at?->copy()->timezone('Asia/Gaza');
        @endphp
        <div class="tish5084-summary">
            <div class="tish5084-stat tish5084-total">
                <span class="muted">إجمالي الفاتورة</span>
                <strong><bdi dir="ltr">{{ number_format((float)$order->total_amount,2) }} ₪</bdi></strong>
            </div>
            <div class="tish5084-stat">
                <span class="muted">العميل</span>
                <strong>{{ $order->customer?->name ?: $order->guest_name ?: 'غير محدد' }}</strong>
                <span class="muted">{{ $order->payment_arrangement?->label() ?? '—' }}</span>
            </div>
            <div class="tish5084-stat" data-date-format="off">
                <span class="muted">وقت إنشاء الطلب · غزة</span>
                @if($tish5084At)
                    <strong><bdi dir="ltr">{{ $tish5084At->format('g:i') }}</bdi> {{ $tish5084At->format('A')==='AM'?'صباحًا':'مساءً' }}</strong>
                    <span class="muted"><bdi dir="ltr">{{ $tish5084At->format('d/m/Y') }}</bdi></span>
                @else
                    <strong>—</strong>
                @endif
            </div>
        </div>
"""
TABS=r"""
    <nav class="tish5084-tabs" id="tish5084-tabs" aria-label="أقسام إدارة الطلب"
         data-initial="{{ old('guest_name')!==null ? 'customer' : (old('operation')==='amend' ? 'items' : (old('order_item_id')!==null ? 'delivery' : 'customer')) }}" hidden>
        <button type="button" data-section="customer" aria-pressed="false">بيانات العميل</button>
        <button type="button" data-section="items" aria-pressed="false">الأصناف والتعديلات</button>
        <button type="button" data-section="delivery" aria-pressed="false">متابعة التسليم</button>
    </nav>
"""
JS=r"""
<script>
(()=> {
  const nav=document.getElementById('tish5084-tabs');
  if(!nav)return;
  const sections=[...document.querySelectorAll('[data-tish5084-section]')];
  const buttons=[...nav.querySelectorAll('button[data-section]')];
  const available=new Set(sections.map(p=>p.dataset.tish5084Section));
  function show(key){
    if(!available.has(key))return;
    sections.forEach(p=>{p.hidden=p.dataset.tish5084Section!==key;});
    buttons.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.section===key)));
  }
  buttons.forEach(b=>{
    b.hidden=!available.has(b.dataset.section);
    b.addEventListener('click',()=>show(b.dataset.section));
  });
  const first=available.has(nav.dataset.initial)?nav.dataset.initial:available.values().next().value;
  if(first){nav.hidden=false;show(first);}
  const form=document.querySelector('#tish-guest-details form');
  if(form)form.addEventListener('submit',e=>{
    if(!form.checkValidity())return;
    if(form.dataset.submitting==='1'){e.preventDefault();return;}
    form.dataset.submitting='1';
    const b=form.querySelector('button[type=submit]');
    if(b){b.disabled=true;b.textContent='جاري الحفظ...';}
  });
})();
</script>
"""
# Avoid rewriting a time already marked AM/PM, including Arabic diacritics.
# Keep original source timestamp intact, never infer which of two contradictory suffixes is right.
TIME_HELPER=r"""
    // TISH-POS-CORRECTION-UX-V5084: explicit period is authoritative.
    const explicitPeriod = /(?:^|[^\p{L}\p{N}])\d{1,2}:\d{2}(?::\d{2})?[\s\u200e\u200f\u061c\u2066-\u2069]*(?:صباح[\u064b-\u065f]*ا?[\u064b-\u065f]*|مساء[\u064b-\u065f]*|AM\b|PM\b|[صم](?![\p{L}]))/iu;
    const timeOnly = /^\s*\d{1,2}:\d{2}(?::\d{2})?\s*$/;
    const alreadyMarked = (node,original) => {
        if (explicitPeriod.test(original)) return true;
        if (!timeOnly.test(original)) return false;
        // Blade often renders the numeric time in bdi and the period in a sibling.
        // Compare the same bare time, rather than modifying sibling text or guessing.
        const bare=original.trim();
        const suffix=String.raw+"";
        let parent=node.parentElement;
        for(let depth=0;parent&&depth<2;depth++,parent=parent.parentElement){
            const combined=parent.textContent||'';
            if(combined.length>300)break;
            const index=combined.indexOf(bare);
            if(index>=0&&explicitPeriod.test(combined.slice(index))) {
                const m=combined.slice(index).match(/^\d{1,2}:\d{2}(?::\d{2})?[\s\u200e\u200f\u061c\u2066-\u2069]*(?:صباح[\u064b-\u065f]*ا?[\u064b-\u065f]*|مساء[\u064b-\u065f]*|AM\b|PM\b|[صم](?![\p{L}]))/iu);
                if(m)return true;
            }
        }
        return false;
    };
"""
TIME_HELPER=TIME_HELPER.replace('        const suffix=String.raw+"";\n','')
TEST=r"""
const fs=require('fs'),vm=require('vm'),assert=require('assert');
const sandbox={window:{},document:{querySelector:()=>null,readyState:'loading',addEventListener:()=>{}},
MutationObserver:class{},Node:{TEXT_NODE:3,ELEMENT_NODE:1,DOCUMENT_NODE:9,DOCUMENT_FRAGMENT_NODE:11}};
vm.createContext(sandbox);
vm.runInContext(fs.readFileSync(process.argv[2],'utf8'),sandbox);
const f=sandbox.window.DahabDateFormatter;
assert(f);
for(const [raw,want] of [['04:01','4:01 صباحًا'],['16:01','4:01 مساءً'],['00:00','12:00 صباحًا'],['12:00','12:00 مساءً']]){
 assert.strictEqual(f.formatText(raw),want);
 assert.strictEqual(f.formatText(want),want);
}
for(const value of ['4:01 PM','4:01 AM','12/12/2026 4:01 مساءً','4:01 ص','4:01 م']){
 assert.strictEqual(f.formatText(value),value);
}
const parent={tagName:'BDI',closest:()=>null,textContent:'4:01',parentElement:{textContent:'4:01 مساءً'}};
const node={nodeType:3,parentElement:parent,nodeValue:'4:01'};
f.formatTree(node);assert.strictEqual(node.nodeValue,'4:01');
console.log('V5084_TIME_IDEMPOTENCE_FIXTURES_PASS');
"""
def swap(s,old,new,label):
    if s.count(old)!=1:raise SystemExit("Source contract differs: "+label+"; no changes")
    return s.replace(old,new,1)
def atom(p,data,info):
    fd,tmp=tempfile.mkstemp(prefix=".tish5084-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(data)
        os.chmod(tmp,stat.S_IMODE(info.st_mode))
        if os.geteuid()==0:os.chown(tmp,info.st_uid,info.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",required=True,type=Path);ap.add_argument("--apply",action="store_true");a=ap.parse_args();root=a.root.resolve()
    paths=[root/VIEW,root/DATE]
    for p in paths:
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe/missing "+str(p))
    raw={p:p.read_bytes() for p in paths};v,j=[raw[p].decode() for p in paths]
    if all(MARK in s for s in (v,j)):print("V5084_ALREADY_INSTALLED");return
    if any(MARK in s for s in (v,j)):raise SystemExit("Partial installation")
    if "TISH-POS-GUEST-DETAILS-V5083" not in v:raise SystemExit("V5083 required")
    v=swap(v,"    </style>",CSS+"\n    </style>","CSS insertion")
    v=swap(v,"<body>",'<body @if(!$ticket) class="tish5084" @endif>',"screen scope")
    start=v.index("        <h1>تعديل ومتابعة الطلب</h1>")
    end=v.index('        <div class="grid" style="margin-top:12px">',start)
    v=v[:start]+SUMMARY+'        <div class="tish5084-nav">'+v[end+len('        <div class="grid" style="margin-top:12px">'):]
    v=swap(v,"    {{-- TISH-POS-GUEST-DETAILS-V5083 --}}",TABS+"\n    {{-- TISH-POS-GUEST-DETAILS-V5083 --}}","tabs insertion")
    v=swap(v,'<div class="panel" id="tish-guest-details">','<div class="panel" id="tish-guest-details" data-tish5084-section="customer">',"customer tab")
    v=swap(v,'<div class="panel">\n            <h2>العميل المرتبط بالطلب</h2>','<div class="panel" data-tish5084-section="customer">\n            <h2>العميل المرتبط بالطلب</h2>',"linked customer tab")
    v=swap(v,'                <label for="guest5083-name">','                <div class="tish5084-fields"><div>\n                <label for="guest5083-name">',"name field")
    v=swap(v,'                <label for="guest5083-phone">','                </div><div>\n                <label for="guest5083-phone">',"phone field")
    v=swap(v,'                <label for="guest5083-address">','                </div><div class="tish5084-span">\n                <label for="guest5083-address">',"address field")
    v=swap(v,'                <button type="submit" class="btn full">حفظ بيانات العميل</button>','                </div></div>\n                <div class="tish5084-save"><span class="muted">تعديل بيانات التواصل فقط، دون تغيير المدفوعات.</span><button type="submit" class="btn">حفظ بيانات العميل</button></div>',"compact save")
    v=swap(v,'<div class="panel" id="tish-order-amendment">','<div class="panel" id="tish-order-amendment" data-tish5084-section="items">',"items tab")
    for heading,section in [('سجل تعديلات الفاتورة','items'),('صنف لم يصل للزبون','delivery'),('سجل متابعات التسليم','delivery')]:
        pattern=r'<div class="panel">(\s*<h2>'+re.escape(heading)+r'</h2>)'
        v,n=re.subn(pattern,lambda m:'<div class="panel" data-tish5084-section="'+section+'">'+m.group(1),v)
        if n!=1:raise SystemExit("Section differs: "+heading)
    v=swap(v,"</body>",JS+"\n</body>","tab script")
    # Protect already formatted time/date fields in correction screen from global rewriting.
    v=v.replace('<bdi>{{ $time->format(\'g:i\') }}</bdi>','<bdi data-date-format="off">{{ $time->format(\'g:i\') }}</bdi>')
    v=v.replace("->format('d/m/Y g:i A')","->format('d/m/Y g:i').' '.($entry->created_at?->copy()->timezone('Asia/Gaza')->format('A')==='AM'?'صباحًا':'مساءً')")
    # Existing global formatter is reused; no mutation of database time or form inputs.
    j=swap(j,"    const formatText = text => {",TIME_HELPER+"\n    const formatText = text => {\n        if (explicitPeriod.test(text)) return text;","global formatText guard")
    j=swap(j,"        const original = node.nodeValue || '';","        const original = node.nodeValue || '';\n        if (alreadyMarked(node,original)) return;","split period guard")
    # Existing timezone meta wins; fallback for TISH only.
    if "|| 'Asia/Jerusalem';" in j:j=swap(j,"|| 'Asia/Jerusalem';","|| 'Asia/Gaza';","timezone fallback")
    changed={paths[0]:v.encode(),paths[1]:j.encode()}
    compile_php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    with tempfile.TemporaryDirectory() as d:
        d=Path(d);compiled=d/"view.php"
        compiled.write_bytes(subprocess.run(["runuser","-u","user","--","php","-r",compile_php],cwd=root,input=v.encode(),stdout=subprocess.PIPE,check=True).stdout)
        subprocess.run(["php","-l",str(compiled)],check=True)
        js=d/"date.js";js.write_text(j);subprocess.run(["node","--check",str(js)],check=True)
        ui=d/"ui.js";ui.write_text(JS.split("<script>",1)[1].split("</script>",1)[0]);subprocess.run(["node","--check",str(ui)],check=True)
        test=d/"test.js";test.write_text(TEST);subprocess.run(["node",str(test),str(js)],check=True)
    print("V5084_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("pos-correction-ux-v5084-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700);info={p:p.stat() for p in paths}
    for p in paths:
        dest=backup/p.relative_to(root);dest.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dest)
    try:
        if any(p.read_bytes()!=raw[p] for p in paths):raise RuntimeError("Concurrent source change")
        for p in paths:atom(p,changed[p],info[p])
    except BaseException:
        for p in paths:
            if p.read_bytes()==changed[p]:atom(p,raw[p],info[p])
        raise
    print("V5084_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("No business records changed. Existing forms and routes retained.")
if __name__=="__main__":main()
