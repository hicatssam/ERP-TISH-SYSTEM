#!/usr/bin/env python3
"""V50.83: correct guest contact details without changing invoice ownership or money."""
import argparse, json, os, re, shutil, stat, subprocess, tempfile
from pathlib import Path
from datetime import datetime
MARK="TISH-POS-GUEST-DETAILS-V5083"
ROUTES="routes/web.php"
VIEW="resources/views/restaurant/order-correction.blade.php"
CTRL="app/Http/Controllers/Restaurant/TishOrderCustomerDetailsController.php"
CTRL_TEXT=r"""<?php
namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

// TISH-POS-GUEST-DETAILS-V5083
final class TishOrderCustomerDetailsController extends Controller
{
    public static function allowed($actor, Order $order): bool
    {
        if (!$actor || !$order->isRestaurantOrder() || $order->isCustomerMenuOrder()) return false;
        if (!in_array($order->statusValue(),['draft','confirmed','completed'],true)) return false;
        if ($order->customer_id !== null || $order->invoice?->customer_id !== null) return false;
        $arrangement=$order->payment_arrangement?->value;
        if (!in_array($arrangement,['pay_on_pickup','pay_now','deposit','partial_payment','pending_verification'],true)) return false;
        if ($order->invoice && !$order->invoice->isActive()) return false;
        if (!Gate::forUser($actor)->allows('view',$order)) return false;
        if ($actor->isAdmin()) return true;
        return $actor->checkPermissionTo('restaurant_orders.amend','web')
            && (int)$actor->primaryLocation()?->id === (int)$order->location_id;
    }

    private static function details(Order $order): array
    {
        return ['guest_name'=>$order->guest_name,'guest_phone'=>$order->guest_phone,
            'delivery_address'=>$order->delivery_address];
    }

    public static function snapshot(Order $order): string
    {
        return hash('sha256',json_encode([self::details($order),$order->statusValue(),
            $order->customer_id,$order->invoice?->id,$order->invoice?->customer_id,
            $order->payment_arrangement?->value],JSON_THROW_ON_ERROR));
    }

    public function store(Request $request, Order $order)
    {
        abort_unless(self::allowed($request->user(),$order),403);
        $v=$request->validate([
            'guest_name'=>'required|string|max:150',
            'guest_phone'=>'nullable|string|max:30',
            'delivery_address'=>'nullable|string|max:255',
            'customer_snapshot'=>'required|string|size:64',
        ]);
        DB::transaction(function() use($request,$order,$v){
            $locked=Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $locked->setRelation('invoice',$locked->invoice()->lockForUpdate()->first());
            abort_unless(self::allowed($request->user(),$locked),403);
            if (!hash_equals(self::snapshot($locked),$v['customer_snapshot'])) {
                throw ValidationException::withMessages(['guest_name'=>'تغيرت بيانات الطلب. حدّث الصفحة قبل الحفظ.']);
            }
            $before=self::details($locked);
            $after=$before;
            foreach (array_keys($before) as $key) {
                if (array_key_exists($key,$v)) $after[$key]=isset($v[$key])?trim($v[$key]):null;
            }
            if (blank($after['guest_name'])) throw ValidationException::withMessages(['guest_name'=>'أدخل اسم العميل.']);
            if ($before===$after) return;
            // Only contact metadata; do not fire order lifecycle or accounting observers.
            $locked->forceFill($after)->saveQuietly();
            ActivityLog::query()->create([
                'user_id'=>$request->user()->id,'action'=>'restaurant.order.guest_details_corrected',
                'module'=>'restaurant','record_type'=>'orders','record_id'=>$locked->id,
                'old_values'=>$before,'new_values'=>$after,
                'metadata'=>['location_id'=>$locked->location_id,'invoice_id'=>$locked->invoice?->id,
                    'financial_change'=>false],
                'ip_address'=>$request->ip(),'created_at'=>now(),
            ]);
        },3);
        return redirect()->route('orders.delivery-correction',$order)
            ->with('success','تم حفظ بيانات العميل دون تغيير الفاتورة أو المدفوعات أو المخزون.');
    }
}
"""
UI=r"""
    {{-- TISH-POS-GUEST-DETAILS-V5083 --}}
    @if(\App\Http\Controllers\Restaurant\TishOrderCustomerDetailsController::allowed(auth()->user(),$order))
        <div class="panel" id="tish-guest-details">
            <h2>تعديل بيانات العميل</h2>
            <p class="muted">لتصحيح الاسم والهاتف والعنوان للطلب غير المرتبط بحساب عميل. لا تتغير قيمة الفاتورة أو الذمة المالية.</p>
            <form method="POST" action="{{ route('orders.guest-details.update',$order) }}">
                @csrf
                <input type="hidden" name="customer_snapshot" value="{{ \App\Http\Controllers\Restaurant\TishOrderCustomerDetailsController::snapshot($order) }}">
                <label for="guest5083-name">اسم العميل</label>
                <input id="guest5083-name" name="guest_name" maxlength="150" required value="{{ old('guest_name',$order->guest_name) }}">
                <label for="guest5083-phone">رقم الهاتف (اختياري)</label>
                <input id="guest5083-phone" name="guest_phone" type="tel" maxlength="30" value="{{ old('guest_phone',$order->guest_phone) }}">
                <label for="guest5083-address">عنوان التوصيل (اختياري)</label>
                <textarea id="guest5083-address" name="delivery_address" rows="2" maxlength="255">{{ old('delivery_address',$order->delivery_address) }}</textarea>
                <button type="submit" class="btn full">حفظ بيانات العميل</button>
            </form>
        </div>
    @elseif($order->customer_id !== null)
        <div class="panel">
            <h2>العميل المرتبط بالطلب</h2>
            <div>{{ $order->customer?->name ?: 'عميل مسجل' }}</div>
            <p class="muted">تغيير الحساب المرتبط بالفاتورة يحتاج إجراءً محاسبيًا منفصلًا.</p>
        </div>
    @endif
"""
PROBE=r"""require 'vendor/autoload.php';
$app=require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$routes=app('router')->getRoutes()->getRoutes();
$found=array_values(array_filter($routes,fn($r)=>$r->getName()==='orders.delivery-correction'));
if(!$found) throw new \RuntimeException('Existing correction route missing');
$get=collect($found)->first(fn($r)=>in_array('GET',$r->methods(),true))??$found[0];
$post=collect($routes)->first(fn($r)=>$r->uri()===$get->uri()&&$r->getDomain()===$get->getDomain()&&in_array('POST',$r->methods(),true));
if(!$post) throw new \RuntimeException('Existing POST correction route missing');
echo json_encode(['uri'=>$post->uri(),'domain'=>$post->getDomain(),'middleware'=>$post->gatherMiddleware(),
'excluded'=>$post->excludedMiddleware(),'action'=>$post->getActionName()],JSON_THROW_ON_ERROR);"""
def atomic(p,data,info=None):
    fd,tmp=tempfile.mkstemp(prefix=".tish5083-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(data)
        os.chmod(tmp,stat.S_IMODE(info.st_mode) if info else 0o644)
        if os.geteuid()==0:
            st=info or p.parent.stat();os.chown(tmp,st.st_uid,st.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",type=Path,required=True);ap.add_argument("--apply",action="store_true");a=ap.parse_args()
    root=a.root.resolve();rp=root/ROUTES;vp=root/VIEW;cp=root/CTRL
    for p in (rp,vp):
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Missing or unsafe "+str(p))
    if cp.is_symlink() or not cp.parent.is_dir() or root not in cp.parent.resolve().parents:raise SystemExit("Unsafe controller path")
    raw={rp:rp.read_bytes(),vp:vp.read_bytes()};r,v=[raw[p].decode() for p in (rp,vp)]
    if MARK in r and MARK in v and cp.is_file() and MARK in cp.read_text():print("V5083_ALREADY_INSTALLED");return
    if MARK in r or MARK in v or cp.exists():raise SystemExit("Partial V5083 or controller collision")
    if "TISH-ORDER-AMENDMENT-V39.9" not in v:raise SystemExit("Existing correction view differs")
    meta=json.loads(subprocess.run(["runuser","-u","user","--","php","-r",PROBE],cwd=root,check=True,stdout=subprocess.PIPE).stdout)
    if meta["domain"] is not None or meta["excluded"] or not re.fullmatch(r"[^{}]*\{order\}/[A-Za-z0-9/_-]+",meta["uri"]):
        raise SystemExit("Correction route domain/binding/middleware exclusions differ")
    mw=meta["middleware"]
    if not all(isinstance(m,str) and re.fullmatch(r"[A-Za-z0-9_\\:.,| -]+",m) for m in mw):raise SystemExit("Unsupported middleware")
    if not any(m=="auth" or m.startswith("auth:") for m in mw) or "web" not in mw:raise SystemExit("Existing route auth/web middleware missing")
    if any(m.startswith("can:") for m in mw):raise SystemExit("Existing route has policy middleware; inspect before adding route")
    def quote(s):return "'"+s.replace("\\","\\\\").replace("'","\\'")+"'"
    middleware="["+",".join(quote(m) for m in mw)+"]"
    if "?>" in r or "orders.guest-details.update" in r:raise SystemExit("Routes source collision or closing tag")
    r+="\n// "+MARK+"\n\\Illuminate\\Support\\Facades\\Route::post("+quote("/"+meta["uri"]+"/guest-details")+", [\\App\\Http\\Controllers\\Restaurant\\TishOrderCustomerDetailsController::class,'store'])\n    ->middleware("+middleware+")->name('orders.guest-details.update');\n"
    anchor="    {{-- TISH-ORDER-AMENDMENT-V39.9 --}}"
    if v.count(anchor)!=1:raise SystemExit("View insertion anchor differs")
    v=v.replace(anchor,UI+"\n"+anchor,1)
    changed={rp:r.encode(),vp:v.encode(),cp:CTRL_TEXT.encode()}
    # Validate the current live schema before installation. Do not write rows.
    schema=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
foreach(['orders'=>['guest_name','guest_phone','delivery_address','customer_id'],'invoices'=>['customer_id','order_id','order_type'],'activity_logs'=>['user_id','action','module','record_type','record_id','old_values','new_values','metadata','ip_address','created_at']] as $t=>$cols){foreach($cols as $c)if(!\Illuminate\Support\Facades\Schema::hasColumn($t,$c))throw new \RuntimeException('Missing '.$t.'.'.$c);}
foreach(['isRestaurantOrder','isCustomerMenuOrder','statusValue','invoice'] as $m)if(!method_exists(\App\Models\Order::class,$m))throw new \RuntimeException('Missing Order::'.$m);
if(!method_exists(\App\Models\Invoice::class,'isActive'))throw new \RuntimeException('Missing invoice status helper');
echo "V5083_SCHEMA_CONTRACT_OK\n";"""
    subprocess.run(["runuser","-u","user","--","php","-r",schema],cwd=root,check=True)
    compile_php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    with tempfile.TemporaryDirectory() as d:
        for i,(p,data) in enumerate(changed.items()):
            if p==vp:data=subprocess.run(["runuser","-u","user","--","php","-r",compile_php],cwd=root,input=data,stdout=subprocess.PIPE,check=True).stdout
            t=Path(d)/f"{i}.php";t.write_bytes(data);subprocess.run(["php","-l",str(t)],check=True)
    print("V5083_EXISTING_ROUTE:",meta["uri"],"MIDDLEWARE:",",".join(mw))
    print("V5083_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("pos-guest-details-v5083-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700);info={p:p.stat() for p in raw}
    for p in raw:
        dest=backup/p.relative_to(root);dest.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dest)
    try:
        if cp.exists() or any(p.read_bytes()!=data for p,data in raw.items()):raise RuntimeError("Concurrent source change")
        for p in (cp,vp,rp):atomic(p,changed[p],info.get(p))
    except BaseException:
        for p in raw:
            if p.read_bytes()==changed[p]:atomic(p,raw[p],info[p])
        if cp.is_file() and cp.read_bytes()==changed[cp]:cp.unlink()
        raise
    print("V5083_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("No orders, invoices, payment records or inventory changed during installation.")
if __name__=="__main__":main()
