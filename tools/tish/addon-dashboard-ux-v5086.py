#!/usr/bin/env python3
"""V50.86: compact addon dashboard UI; preserve existing forms and operations."""
import argparse, os, re, shutil, stat, subprocess, tempfile
from pathlib import Path
from datetime import datetime
MARK="TISH-ADDON-DASHBOARD-UX-V5086"
VIEW="resources/views/admin/products/addons-center.blade.php"
CAT="public/assets/js/admin/tish-addons-catalog-v2.js"
ASSET="resources/views/admin/products/partials/tish-addons-catalog-v2.blade.php"
CSS=r"""
/* TISH-ADDON-DASHBOARD-UX-V5086 */
.ac{gap:10px!important;min-width:0}
.ac .page-actions{margin:0!important;padding:0!important;min-height:0!important}
.ac .page-actions-title{font-size:20px;line-height:1.4}
.ac #t5085-create{padding:13px 16px;border-radius:12px}
.ac #t5085-create .t5085-top h2{font-size:16px;margin:0 0 3px}
.ac #t5085-create .t5085-top p{font-size:12px}
.ac #t5085-create .t5085-open{padding:10px 16px;min-height:40px}
.ac #t5085-create>details{margin-top:7px!important}
.ac .t5086-filters{padding:0 13px;border-radius:10px}
.ac .t5086-filters>summary{cursor:pointer;display:flex;align-items:center;gap:10px;min-height:42px;font-weight:650;font-size:13px;list-style:none}
.ac .t5086-filters>summary::-webkit-details-marker{display:none}
.ac .t5086-filters>summary:after{content:'+';margin-inline-start:auto;font-size:19px;color:#98143c}
.ac .t5086-filters[open]>summary:after{content:'−'}
.ac .t5086-filters .ac-flex{padding:0 0 12px;gap:8px}
.ac .t5086-filters .ac-input{min-height:38px;font-size:13px;max-width:100%}
.ac .t5086-filters .ac-flex>input[name=q]{flex:1 1 180px;min-width:0}
.ac .t5086-scope{font-size:11px;font-weight:400;color:var(--text-muted,#82717a)}
.ac .ta86{padding:13px!important;border-radius:12px!important}
.ac .ta86-intro{margin:0 0 9px!important;padding:0!important}
.ac .ta86-intro h3{font-size:17px!important;margin:0 0 4px!important}
.ac .ta86-intro p{font-size:12px!important;margin:0!important;line-height:1.5}
.ac .ta86-stats{display:grid!important;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px!important;margin:9px 0!important}
.ac .ta86-stat{display:flex!important;flex-direction:row!important;align-items:center!important;justify-content:space-between!important;text-align:start!important;gap:7px!important;padding:10px 12px!important;min-height:54px!important;height:auto!important;border-radius:9px!important}
.ac .ta86-stat span{font-size:12px!important;line-height:1.4}
.ac .ta86-stat strong{font-size:24px!important;line-height:1!important;font-variant-numeric:tabular-nums}
.ac .ta86-stat[aria-pressed=true]{border-color:#98143c!important;box-shadow:inset 0 -2px #98143c}
.ac .ta86-tools{display:grid!important;grid-template-columns:minmax(0,1fr) minmax(130px,230px) auto;gap:8px!important;margin:9px 0!important}
.ac .ta86-tools .ta86-input,.ac .ta86-tools .ta86-secondary{width:100%;min-width:0;min-height:39px!important;padding:8px 10px!important;font-size:13px!important}
.ac .ta86-result{font-size:11px!important;margin:7px 0 10px!important;line-height:1.6}
.ac .ta86-grid{display:grid!important;grid-template-columns:repeat(auto-fill,minmax(min(100%,290px),1fr));gap:10px!important;align-items:stretch}
.ac .ta86-card{min-width:0;padding:12px!important;border-radius:11px!important;display:flex!important;flex-direction:column!important;gap:9px!important;box-shadow:0 1px 5px #38232c06;transition:border-color .15s ease,box-shadow .15s ease}
.ac .ta86-card:hover{border-color:#b8758a!important;box-shadow:0 3px 12px #38232c0b}
.ac .ta86-card-head{align-items:flex-start!important;gap:7px!important;margin:0!important}
.ac .ta86-card h4{font-size:16px!important;line-height:1.5!important;margin:0!important;overflow-wrap:anywhere}
.ac .ta86-count{font-size:11px!important;white-space:normal!important;line-height:1.5}
.ac .ta86-card .tish5079-head{gap:7px;min-height:26px}
.ac .ta86-card .tish5079-img{width:42px;height:42px;border-radius:7px}
.ac .ta86-card .tish5079-state{font-size:11px}
.ac .ta86-facts{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px!important;margin:0!important}
.ac .ta86-facts>div{min-width:0;padding:8px!important;border-radius:7px!important;overflow-wrap:anywhere}
.ac .ta86-facts>div:last-child{grid-column:1/-1}
.ac .ta86-facts span{font-size:11px!important}
.ac .ta86-facts strong{font-size:13px!important;line-height:1.5!important}
.ac .ta86-chips{display:flex!important;flex-wrap:wrap!important;gap:4px!important;margin:0!important}
.ac .ta86-chip{font-size:11px!important;padding:4px 7px!important;line-height:1.4!important;white-space:normal!important}
.ac .ta86-warning{font-size:11px!important;padding:6px 8px!important;border-radius:6px!important}
.ac .ta86-card-actions{margin-top:auto!important;gap:6px!important}
.ac .ta86-card-actions button{min-height:36px!important;font-size:12px!important}
.ac .ta86-card .tish5079-controls{display:flex;flex-wrap:wrap;gap:5px;padding-top:8px;border-top:1px solid var(--border,#eee1e6)}
.ac .ta86-card .tish5079-controls button{flex:1 1 65px;min-height:34px;font-size:12px}
.ac :is(button,a,input,select,summary):focus-visible{outline:2px solid #98143c;outline-offset:2px}
@media(max-width:850px){.ac .ta86-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.ac .ta86-tools{grid-template-columns:minmax(0,1fr) auto}.ac .ta86-tools input{grid-column:1/-1}}
@media(max-width:480px){.ac .ta86-grid,.ac .ta86-tools{grid-template-columns:1fr}.ac .ta86-stat{padding:8px!important}.ac .ta86-stat strong{font-size:20px!important}.ac .t5086-scope{display:none}.ac .t5086-filters .ac-flex>*{max-width:100%}}
@media(prefers-reduced-motion:reduce){.ac .ta86-card{transition:none}}
"""
def swap(s,old,new,label):
    if s.count(old)!=1:raise SystemExit("Source contract differs: "+label+"; no changes")
    return s.replace(old,new,1)
def atom(p,data,info):
    fd,tmp=tempfile.mkstemp(prefix=".tish5086-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(data)
        os.chmod(tmp,stat.S_IMODE(info.st_mode))
        if os.geteuid()==0:os.chown(tmp,info.st_uid,info.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",required=True,type=Path);ap.add_argument("--apply",action="store_true");a=ap.parse_args()
    root=a.root.resolve();paths=[root/x for x in (VIEW,CAT,ASSET)]
    for p in paths:
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe or missing "+str(p))
    raw={p:p.read_bytes() for p in paths};v,j,asset=[raw[p].decode() for p in paths]
    if all(MARK in x for x in (v,j,asset)):print("V5086_ALREADY_INSTALLED");return
    if any(MARK in x for x in (v,j,asset)):raise SystemExit("Partial V5086 installation")
    if "TISH-CENTRAL-ADDON-CREATE-V5085" not in v or "TISH-ADDON-CONSISTENCY-V5081" not in j:raise SystemExit("V5085/V5081 required")
    # Preserve server filters and old values; hide only their duplicate toolbar
    # behind a native disclosure. Active filters always open on page load.
    old='<div class="ac-panel"><form method="GET" class="ac-flex">'
    new="""<details class="ac-panel t5086-filters" @if(request()->filled('q') || request()->filled('status') || request()->filled('location_id')) open @endif>
<summary>فلاتر متقدمة <span class="t5086-scope">الفرع وحالة الرابط والبحث في السجلات</span><span class="t5086-scope">{{ $addons->total() }} رابطًا في النطاق الحالي</span></summary>
<form method="GET" class="ac-flex">"""
    v=swap(v,old,new,"server filter toolbar")
    v=swap(v,'<span>{{ $addons->total() }} إضافة</span></form></div>','</form></details>',"filter close")
    v=swap(v,'<h2>إدارة الإضافات المركزية</h2>','<h2>إنشاء وربط الإضافات</h2>',"creation title")
    # Inject scoped overrides after current creation/catalog style includes.
    if v.count('@endsection')!=1:raise SystemExit("Unexpected section structure")
    v=v.replace('@endsection','<style>\n'+CSS+'\n</style>\n@endsection',1)
    # Do not change grouping/filtering or action dispatch logic.
    j=swap(j,"'تكلفة غير مكتملة',records.filter(x=>x.missing).length","'روابط بتكلفة ناقصة',records.filter(x=>x.missing).length","cost metric label")
    j=swap(j,"'اختر الإضافة لإدارة المنتجات المرتبطة بها أو راجع السجلات الفردية عند الحاجة.'","'اضغط على أي مؤشر لتصفية الروابط، أو اختر بطاقة لإدارة الإضافة.'","catalog hint")
    j=swap(j,"search.placeholder='ابحث عن إضافة أو منتج أو مادة'","search.placeholder='ابحث في الكتالوج الحالي…'","search label")
    j=swap(j,"'عرض السجلات الأصلية'","'عرض السجلات الأصلية'","raw controls") if j.count("'عرض السجلات الأصلية'")==1 else j
    j+="\n// "+MARK+"\n"
    # Update only the catalog JS version, leaving any existing CSS and other assets untouched.
    pattern=r"(tish-addons-catalog-v2\.js'\)\s*\}\}\?v=)[^\"'\s<>]+"
    asset,n=re.subn(pattern,lambda m:m.group(1)+"5086",asset)
    if n!=1:raise SystemExit("Catalog version source differs")
    asset+="\n{{-- "+MARK+" --}}\n"
    changed={p:x.encode() for p,x in zip(paths,(v,j,asset))}
    compile_php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    with tempfile.TemporaryDirectory() as d:
        d=Path(d)
        for i,p in enumerate(paths):
            content=changed[p]
            if p.suffix==".js":
                t=d/f"{i}.js";t.write_bytes(content);subprocess.run(["node","--check",str(t)],check=True)
            else:
                content=subprocess.run(["runuser","-u","user","--","php","-r",compile_php],cwd=root,input=content,stdout=subprocess.PIPE,check=True).stdout
                t=d/f"{i}.php";t.write_bytes(content);subprocess.run(["php","-l",str(t)],check=True)
    print("V5086_SOURCE_SYNTAX_CHECKS_OK")
    print("V5086_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("addon-dashboard-ux-v5086-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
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
    print("V5086_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("UI only. Existing filters, forms, routes, permissions and business records retained.")
if __name__=="__main__":main()
