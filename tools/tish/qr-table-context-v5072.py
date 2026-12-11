#!/usr/bin/env python3
"""V50.72: keep validated table QR context across menu navigation.
Dry run by default. No database changes. Applies only to known source anchors.
"""
import argparse, os, re, shutil, stat, subprocess, tempfile
from pathlib import Path
from datetime import datetime

MARK = "TISH-QR-CONTEXT-V5072"
PATHS = [
    "app/Http/Controllers/CustomerOrdering/CustomerMenuController.php",
    "app/Http/Controllers/Customer/CheckoutController.php",
    "app/Http/Requests/CustomerOrdering/StoreCustomerMenuOrderRequest.php",
    "resources/views/customer-menu/checkout/checkout.blade.php",
    "resources/views/customer-menu/partials/cart-engine.blade.php",
]
def once(s, old, new, label):
    if s.count(old) != 1:
        raise SystemExit("Unexpected source anchor: "+label+"; no files changed")
    return s.replace(old,new,1)

def atomic(p, data, info):
    fd,tmp=tempfile.mkstemp(prefix=".tish5072-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f: f.write(data)
        os.chmod(tmp,stat.S_IMODE(info.st_mode))
        if os.geteuid()==0: os.chown(tmp,info.st_uid,info.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp): os.unlink(tmp)

def main():
    parser=argparse.ArgumentParser()
    parser.add_argument("--root",required=True,type=Path)
    parser.add_argument("--apply",action="store_true")
    args=parser.parse_args()
    root=args.root.resolve()
    if not (root/"artisan").is_file(): raise SystemExit("Laravel root missing")
    paths=[root/x for x in PATHS]
    for p in paths:
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:
            raise SystemExit("Missing or unsafe source: "+str(p))
    raw={p:p.read_bytes() for p in paths}
    old=[raw[p].decode("utf-8") for p in paths]
    flags=[MARK in s for s in old]
    if all(flags): print("V5072_ALREADY_INSTALLED");return
    if any(flags): raise SystemExit("Partial install; no files changed")
    show,checkout,request,view,cart=old
    service=(root/"app/Services/Restaurant/CustomerOrderingService.php").read_text()
    for anchor in ("$this->tables->resolveForOrder(", "'restaurant_table_id' => $table?->id", "'restaurant_table_session_id' => $openedSession?->id", "RestaurantTableQrResolver::class"):
        if anchor not in service: raise SystemExit("Missing existing service guard: "+anchor)
    # The ordinary home link has no qr parameter. Preserve the verified
    # branch-specific session unless the customer explicitly leaves the table.
    oldline="$qrToken = (string) $request->query('qr', '');"
    if "public function show(Request $request, Location $location)" not in show or "$request->session()->forget($sessionKey);" not in show:
        raise SystemExit("Unknown menu QR flow")
    show=once(show,oldline,r"""// TISH-QR-CONTEXT-V5072
        $qrContextKey = 'tish_table_qr_' . $location->id;
        if ($request->boolean('leave_table') && ! $request->query->has('qr')) {
            $request->session()->forget($qrContextKey);
        }
        $qrToken = (string) $request->query(
            'qr', $request->session()->get($qrContextKey, '')
        );""","menu home QR token")
    show=once(show,"$sessionKey = 'tish_table_qr_' . $location->id;",r"""// An explicit invalid QR must not silently switch to takeaway.
        abort_if($qrToken !== '' && ! $qrTable, 422, 'رمز الطاولة غير صالح؛ يرجى مسح رمز الطاولة مجدداً.');
        $sessionKey = 'tish_table_qr_' . $location->id;""","menu home session")
    # Preserve the existing active-table/branch verification in checkout.
    if "tish_table_qr_" not in checkout or "->where('qr_token', $tableQrToken)" not in checkout or "->active()" not in checkout:
        raise SystemExit("Unknown checkout QR resolver")
    checkout=once(checkout,"if (! $qrTable) {",r"""// TISH-QR-CONTEXT-V5072
        abort_if($tableQrToken !== '' && ! $qrTable, 422, 'رمز الطاولة غير صالح؛ يرجى مسح رمز الطاولة مجدداً.');
        if (! $qrTable) {""","checkout validation")
    # In table mode the only offered service is dine-in. Keep the settings
    # guard: if dine-in is disabled it is not re-enabled here.
    checkout=once(checkout,"""->filter(fn ($option) => $qrTable
                || ($option['value'] ?? null) !== 'dine_in')""", """->filter(fn ($option) => $qrTable
                ? ($option['value'] ?? null) === 'dine_in'
                : ($option['value'] ?? null) !== 'dine_in')""","checkout service options")
    # Normalize from the server session before Laravel's validation. Check
    # conflicts, never trust a raw table id or substitute an arbitrary table.
    request=once(request,"protected function prepareForValidation(): void\n    {",r"""protected function prepareForValidation(): void
    {
        // TISH-QR-CONTEXT-V5072
        $location = $this->route('location');
        if ($location instanceof \App\Models\Location) {
            $storedQr = $this->hasSession()
                ? $this->session()->get('tish_table_qr_' . $location->id, '')
                : '';
            $postedQr = $this->input('qr_token');
            if (filled($storedQr) || filled($postedQr)) {
                if ((filled($postedQr) && ! is_string($postedQr))
                    || (filled($storedQr) && ! is_string($storedQr))
                    || (filled($storedQr) && filled($postedQr)
                        && ! hash_equals($storedQr, $postedQr))) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'qr_token' => 'تغيرت الطاولة. أعد مسح رمز QR الخاص بطاولتك.',
                    ]);
                }
                $qr = filled($storedQr) ? $storedQr : $postedQr;
                $table = app(\App\Services\Restaurant\RestaurantTableQrResolver::class)
                    ->resolve($location, $qr);
                $postedTable = $this->input('restaurant_table_id');
                if (filled($postedTable)
                    && (! is_scalar($postedTable) || (string) $postedTable !== (string) $table->id)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'restaurant_table_id' => 'الطاولة لا تطابق رمز QR.',
                    ]);
                }
                $this->merge([
                    'service_type' => RestaurantServiceType::DineIn->value,
                    'restaurant_table_id' => (int) $table->id,
                    'qr_token' => $qr,
                ]);
            }
        }
""","order request pre-validation")
    if "'qr_token' =>" not in request or "RestaurantServiceType::DineIn" not in request:
        raise SystemExit("Existing QR validation missing")
    # Add an explicit exit link in checkout; no order or cart is cleared.
    anchor='<div id="tableField"'
    if anchor not in view or "const qrTable = @json($selectedTable ?? null);" not in view or 'name="qr_token"' not in view:
        raise SystemExit("Unknown checkout table markup")
    view=once(view,anchor,r"""{{-- TISH-QR-CONTEXT-V5072 --}}
    @if($selectedTable ?? null)
    <div class="full" style="margin-block:8px;padding:10px;border:1px solid #d5bd98;border-radius:8px">
        <strong>{{ \App\Support\CustomerMenuLanguage::current() === 'en' ? 'Your table: ' : 'طاولتك: ' }}{{ $selectedTable['name'] }}</strong>
        <a href="{{ route('customer-menu.show', ['location' => $location->code, 'leave_table' => 1]) }}" style="display:block;margin-top:6px;text-decoration:underline">
            {{ \App\Support\CustomerMenuLanguage::current() === 'en' ? 'Leave table mode' : 'الخروج من وضع الطاولة' }}
        </a>
    </div>
    @endif
    """+anchor,"checkout table display")
    cart=once(cart,"const INITIAL_TABLE = @json($selectedTable ?? null);",r"""const INITIAL_TABLE = @json($selectedTable ?? null);
    // TISH-QR-CONTEXT-V5072
    if (@json(request()->boolean('leave_table') && !request()->query->has('qr'))) {
        try { sessionStorage.removeItem(TABLE_KEY); } catch (e) {}
    }""","browser table context")
    new=[show,checkout,request,view,cart]
    changed={p:s.encode("utf-8") for p,s in zip(paths,new)}
    with tempfile.TemporaryDirectory() as d:
        for i,p in enumerate(paths[:3]):
            tmp=Path(d)/f"check-{i}.php"
            tmp.write_bytes(changed[p])
            subprocess.run(["php","-l",str(tmp)],check=True)
    for p in paths: print("PATCH:",p.relative_to(root))
    print("V5072_SOURCE_GUARDS_OK")
    if not args.apply:
        print("V5072_DRY_RUN_OK");return
    backup=Path("/root/tish-menu-backups")/("qr-table-v5072-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700)
    info={p:p.stat() for p in paths}
    for p in paths:
        dest=backup/p.relative_to(root);dest.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dest)
    try:
        for p in paths:
            if p.read_bytes()!=raw[p]: raise RuntimeError("Concurrent edit: "+str(p))
        for p in paths: atomic(p,changed[p],info[p])
    except BaseException:
        for p in paths:
            if p.read_bytes()==changed[p]: atomic(p,raw[p],info[p])
        raise
    print("V5072_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("No database changes. Test real QR navigation and checkout before declaring success.")

if __name__=="__main__":
    main()
