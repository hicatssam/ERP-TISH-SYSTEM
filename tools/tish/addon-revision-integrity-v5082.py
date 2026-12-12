#!/usr/bin/env python3
"""V50.82: use a single historical-revision predicate across addon admin operations.
No business data writes, migrations or automatic archival."""
import argparse, os, shutil, stat, subprocess, tempfile, re
from pathlib import Path
from datetime import datetime

MARK="TISH-ADDON-REVISION-INTEGRITY-V5082"
PRODUCT="app/Http/Controllers/Admin/TishProductAddonController.php"
CENTRAL="app/Http/Controllers/Admin/TishCentralAddonLinksController.php"
CENTER="app/Http/Controllers/Admin/TishAddonCenterController.php"

HELPER=r"""
    // TISH-ADDON-REVISION-INTEGRITY-V5082
    // Include reverse revision pointers even if the successor was soft deleted.
    // Do not confuse a disabled current option with a superseded option.
    public static function historicalIdsFromRows(iterable $rows): array
    {
        $ids=[];
        foreach ($rows as $m) {
            $cfg=$m->configuration??[];
            if (!empty($cfg['tish_replaced_by'])) $ids[(int)$m->id]=true;
            foreach (['tish_revision_of','tish_unit_fix_from'] as $key) {
                $previous=(int)($cfg[$key]??0);
                if ($previous>0) $ids[$previous]=true;
            }
        }
        return array_keys($ids);
    }

    public static function historicalIds(ModifierGroup $group): array
    {
        return self::historicalIdsFromRows(
            $group->modifiers()->withTrashed()->get(['id','configuration'])
        );
    }

    public static function currentItems(ModifierGroup $group): \Illuminate\Support\Collection
    {
        $history=array_fill_keys(self::historicalIds($group),true);
        return $group->modifiers()->with('ingredientAdjustments')->get()
            ->reject(fn($m)=>isset($history[(int)$m->id]))->values();
    }

    private static function normalizedAddonName($name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u',' ',
            str_replace(['أ','إ','آ'],'ا',
            preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u','',(string)$name)))));
    }

"""

def swap(s,old,new,label):
    if s.count(old)!=1:
        raise SystemExit("Source differs: "+label+" ("+str(s.count(old))+"); no changes")
    return s.replace(old,new,1)

def regex(s,pat,new,label):
    s,n=re.subn(pat,lambda m:new,s)
    if n!=1:raise SystemExit("Source differs: "+label+" ("+str(n)+"); no changes")
    return s

def atomic(p,data,info):
    fd,tmp=tempfile.mkstemp(prefix=".tish5082-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(data)
        os.chmod(tmp,stat.S_IMODE(info.st_mode))
        if os.geteuid()==0:os.chown(tmp,info.st_uid,info.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)

def main():
    ap=argparse.ArgumentParser()
    ap.add_argument("--root",required=True,type=Path)
    ap.add_argument("--apply",action="store_true")
    a=ap.parse_args();root=a.root.resolve()
    paths=[root/x for x in (PRODUCT,CENTRAL,CENTER)]
    for p in paths:
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:
            raise SystemExit("Unsafe or missing "+str(p))
    raw={p:p.read_bytes() for p in paths}
    s,c,e=[raw[p].decode() for p in paths]
    if all(MARK in x for x in (s,c,e)):print("V5082_ALREADY_INSTALLED");return
    if any(MARK in x for x in (s,c,e)):raise SystemExit("Partial V5082 install")
    if not all("TISH-ADDON-CONSISTENCY-V5081" in x for x in (s,c,e)):
        raise SystemExit("V5081 prerequisite missing")
    anchor="    public static function panel(Product $product): array"
    s=swap(s,anchor,HELPER+anchor,"product helper insertion")
    # Product editor and library must never offer historical versions.
    s=regex(s,r"\$group->modifiers\(\)\s*->with\('ingredientAdjustments'\)->get\(\)\s*(?=:\s*collect\(\))",
            "self::currentItems($group)","product panel records")
    s=swap(s,"foreach ($group->modifiers as $item) {","foreach (self::currentItems($group) as $item) {","library current records")
    s=swap(s,"$sourceGroup=$source->group()->firstOrFail();",
            """$sourceGroup=$source->group()->firstOrFail();
            if (in_array((int)$source->id,self::historicalIds($sourceGroup),true)) {
                self::reject('هذه نسخة تاريخية. اختر الإضافة الحالية من المكتبة.');
            }""","copy source history")
    s=swap(s,"$existing=$group->modifiers()->get();","$existing=self::currentItems($group);","copy capacity")
    # Do not allow another current copy with the same name (including an inactive
    # draft). Offer the existing option rather than silently duplicating it.
    s=regex(s,r"""if \(\$existing->contains\(fn\(\$item\)=>\s*\(int\)\(\$item->configuration\['tish_copied_from'\] \?\? 0\)\s*===\(int\)\$source->id\s*\)\) \{""",
            """if ($existing->contains(fn($item)=>
                self::normalizedAddonName($item->name_ar ?: $item->name)
                ===self::normalizedAddonName($source->name_ar ?: $source->name)
            )) {""","copy duplicate check")
    s=swap(s,"تم نسخ هذه الإضافة لهذا المنتج مسبقًا.","توجد نسخة حالية من هذه الإضافة لهذا المنتج؛ عدّلها أو فعّلها بدل إنشاء نسخة أخرى.","copy message")
    # Edit/publish/delete all use exactly the same predicate.
    s=regex(s,r"""if \(\$item && \(!empty\(\$item->configuration\['tish_replaced_by'\]\) \|\|\s*\$group->modifiers\(\)->withTrashed\(\)->where\('configuration->tish_revision_of', \$item->id\)->exists\(\)\)\) \{""",
            "if ($item && in_array((int)$item->id,self::historicalIds($group),true)) {","historical write guard")
    s=swap(s,"$group->modifiers()->count()>=50","self::currentItems($group)->count()>=50","new addon capacity")
    # A revision replaces one current identity; it does not add a current option.
    s=regex(s,r"""if \(\$revision && \$group->modifiers\(\)->count\(\) >= 50\) \{\s*self::reject\('وصلت المجموعة إلى حد الإضافات\. راجع المسؤول\.'\);\s*\}""",
            "// A revision does not consume an additional current addon slot.","revision capacity")
    # Ensure a new save or rename cannot create another current same-name option.
    # This check is under the original product transaction and lock.
    anchor="                    $previous = $revision ? $item : null;"
    s=swap(s,anchor,anchor+"""
                    $candidateName=self::normalizedAddonName($v['name_ar'] ?: $v['name']);
                    $existingName=$item ? self::normalizedAddonName($item->name_ar ?: $item->name) : null;
                    if ((!$item || $candidateName!==$existingName)
                        && self::currentItems($group)->contains(fn($other)=>
                            (int)$other->id!==(int)($item?->id??0)
                            && self::normalizedAddonName($other->name_ar ?: $other->name)===$candidateName)) {
                        self::reject('توجد نسخة حالية بنفس الاسم لهذا المنتج؛ استخدم النسخة الحالية أو اختر اسمًا مختلفًا.');
                    }
""","save duplicate guard")
    # Central catalog: use both reverse pointers and explicit replacement flags.
    c=regex(c,r"""\$revisions = \$g->modifiers\(\)->withTrashed\(\)->get\(\['id','configuration'\]\);\s*\$superseded = \$revisions->map\(fn\(\$m\) => \(int\)\(\$m->configuration\['tish_revision_of'\] \?\? 0\)\)->filter\(\)->all\(\);""",
            "// TISH-ADDON-REVISION-INTEGRITY-V5082\n            $superseded = TishProductAddonController::historicalIds($g);","central history")
    # Center: use the same logic globally. Retain an active historical anomaly in
    # the admin report for diagnosis, never allow it to become a central target.
    e=regex(e,r"""\$previousIds=Modifier::withTrashed\(\)->get\(\['id','configuration'\]\)->flatMap\(fn\(\$m\)=>\[\s*\(int\)\(\$m->configuration\['tish_revision_of'\]\?\?0\),\s*\(int\)\(\$m->configuration\['tish_unit_fix_from'\]\?\?0\)\s*\]\)->filter\(\)->unique\(\)->values\(\);""",
            "// TISH-ADDON-REVISION-INTEGRITY-V5082\n   $previousIds=TishProductAddonController::historicalIdsFromRows(Modifier::withTrashed()->get(['id','configuration']));","center history")
    changed={p:x.encode() for p,x in zip(paths,(s,c,e))}
    with tempfile.TemporaryDirectory() as d:
        for i,p in enumerate(paths):
            t=Path(d)/f"{i}.php";t.write_bytes(changed[p])
            subprocess.run(["php","-l",str(t)],check=True)
        # Execute the exact candidate pure predicate, not the installed class.
        # PHP fixture includes a disabled current row and soft-deleted successors.
        t=Path(d)/"fixture.php"
        t.write_text("<?php\nclass Fixture {\n"+HELPER.split("    public static function historicalIds(ModifierGroup",1)[0]+r"""
}
$rows=[
 (object)['id'=>1,'configuration'=>[]],
 (object)['id'=>2,'configuration'=>[]],
 (object)['id'=>8,'configuration'=>['tish_revision_of'=>1]],
 (object)['id'=>9,'configuration'=>['tish_revision_of'=>2],'deleted_at'=>'2026-12-08'],
 (object)['id'=>43,'configuration'=>[]],
 (object)['id'=>51,'configuration'=>[],'is_active'=>false],
 (object)['id'=>60,'configuration'=>['tish_replaced_by'=>61]],
 (object)['id'=>61,'configuration'=>['tish_unit_fix_from'=>62]],
 (object)['id'=>62,'configuration'=>[]],
];
$ids=Fixture::historicalIdsFromRows($rows);sort($ids);
if($ids!==[1,2,60,62])throw new RuntimeException('History predicate mismatch');
echo "V5082_HISTORY_FIXTURE_PASS\n";
""")
        subprocess.run(["php",str(t)],check=True)
    for p in paths:print("PATCH:",p.relative_to(root))
    print("V5082_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("addon-revision-v5082-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700);info={p:p.stat() for p in paths}
    for p in paths:
        dst=backup/p.relative_to(root);dst.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dst)
    try:
        for p in paths:
            if p.read_bytes()!=raw[p]:raise RuntimeError("Concurrent source change: "+str(p))
        for p,data in changed.items():atomic(p,data,info[p])
    except BaseException:
        for p,data in changed.items():
            if p.read_bytes()==data:atomic(p,raw[p],info[p])
        raise
    print("V5082_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("No business records, prices, stock, order references or historical data changed.")
if __name__=="__main__":main()
