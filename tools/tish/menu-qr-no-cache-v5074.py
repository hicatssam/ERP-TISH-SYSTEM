#!/usr/bin/env python3
"""V50.74: prevent caching dynamic menu/table pages. Preserve carts and tokens."""
import argparse, os, re, shutil, stat, subprocess, tempfile
from pathlib import Path
from datetime import datetime

MARK = "TISH-QR-NO-CACHE-V5074"
ROUTES = "routes/customer-ordering.php"
MIDDLEWARE = "app/Http/Middleware/TishMenuContextNoCache.php"
PHP = r"""<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class TishMenuContextNoCache
{
    // TISH-QR-NO-CACHE-V5074
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only dynamic menu reads. Keep assets, manifest, writes and
        // payment/stock processing unchanged.
        if (in_array($request->method(), ['GET', 'HEAD'], true)
            && ! $request->routeIs('customer-menu.manifest', 'customer-menu.push.public-key')) {
            $response->headers->set('Cache-Control', 'private, no-store, no-cache, max-age=0, must-revalidate');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Thu, 01 Jan 1970 00:00:00 GMT');
            $response->headers->set('CDN-Cache-Control', 'no-store');
            $response->headers->set('Surrogate-Control', 'no-store');
            $response->headers->set('X-Tish-Menu-Context', 'v5074');
        }

        return $response;
    }
}
"""
def write(p,data,info=None):
    fd,tmp=tempfile.mkstemp(prefix=".tish5074-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f: f.write(data)
        if info is None:
            info=p.parent.stat()
            mode=0o644
        else:
            mode=stat.S_IMODE(info.st_mode)
        os.chmod(tmp,mode)
        if os.geteuid()==0: os.chown(tmp,info.st_uid,info.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp): os.unlink(tmp)

def main():
    parser=argparse.ArgumentParser()
    parser.add_argument("--root",required=True,type=Path)
    parser.add_argument("--apply",action="store_true")
    a=parser.parse_args()
    root=a.root.resolve()
    if not (root/"artisan").is_file(): raise SystemExit("Laravel root missing")
    routes=root/ROUTES; mw=root/MIDDLEWARE
    if not routes.is_file() or routes.is_symlink() or mw.is_symlink() or not mw.parent.is_dir():
        raise SystemExit("Unexpected routes/middleware paths")
    if root not in routes.resolve().parents or root not in mw.resolve().parents:
        raise SystemExit("Unsafe source path")
    controller=root/"app/Http/Controllers/CustomerOrdering/CustomerMenuController.php"
    request=root/"app/Http/Requests/CustomerOrdering/StoreCustomerMenuOrderRequest.php"
    checkout=root/"app/Http/Controllers/Customer/CheckoutController.php"
    for p in (controller,request,checkout):
        if "TISH-QR-CONTEXT-V5072" not in p.read_text():
            raise SystemExit("Required QR V50.72 missing: "+str(p))
    original=routes.read_bytes()
    source=original.decode()
    if MARK in source and mw.is_file() and mw.read_text()==PHP:
        print("V5074_ALREADY_INSTALLED")
        return
    if MARK in source or mw.exists():
        raise SystemExit("Existing middleware or partial patch; review required")
    anchor="Route::prefix('menu')->name('customer-menu.')->group(function (): void {"
    if source.count(anchor)!=1:
        raise SystemExit("Menu route group differs; no changes")
    replacement=("// "+MARK+"\n"
        "Route::prefix('menu')->name('customer-menu.')\n"
        "    ->middleware(\\App\\Http\\Middleware\\TishMenuContextNoCache::class)\n"
        "    ->group(function (): void {")
    changed=source.replace(anchor,replacement,1).encode()
    # Report live worker behavior without modifying assets or push handlers.
    worker=root/"public/sw.js"
    if worker.is_file():
        s=worker.read_text()
        print("SW_NAVIGATION_BYPASS:", "FOUND" if re.search(r"request\.mode\s*===\s*['\"]navigate['\"]",s) else "UNCONFIRMED")
    with tempfile.TemporaryDirectory() as d:
        for name,content in (("routes.php",changed),("middleware.php",PHP.encode())):
            p=Path(d)/name;p.write_bytes(content)
            subprocess.run(["php","-l",str(p)],check=True)
    print("PATCH:",ROUTES)
    print("CREATE:",MIDDLEWARE)
    print("V5074_DRY_RUN_OK")
    if not a.apply: return
    backup=Path("/root/tish-menu-backups")/("qr-no-cache-v5074-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700)
    dst=backup/ROUTES;dst.parent.mkdir(parents=True);shutil.copy2(routes,dst)
    info=routes.stat()
    try:
        if routes.read_bytes()!=original or mw.exists():
            raise RuntimeError("Concurrent source change")
        write(mw,PHP.encode())
        write(routes,changed,info)
    except BaseException:
        if routes.read_bytes()==changed: write(routes,original,info)
        if mw.is_file() and mw.read_text()==PHP: mw.unlink()
        raise
    print("V5074_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("No QR token, cart storage, database or payment changes.")
    print("Clear route cache; verify public response headers and real browser behavior.")

if __name__=="__main__": main()
