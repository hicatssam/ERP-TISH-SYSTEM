#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil,subprocess,sys
guard=Path('app/Http/Middleware/EnsureTishCashierWorkspace.php')
view=Path('resources/views/auth/login.blade.php')
files=[guard,view]
if not all(p.is_file() for p in files):sys.exit('Cashier Workspace V1 required')
old={p:p.read_text() for p in files}
if 'tish-login-history-v2' in old[view]:sys.exit('V2 already installed')
anchor="""        $user=$request->user();
        if (!TishCashierMode::applies($user)) return $next($request);
        $name=(string)$request->route()?->getName();"""
if old[guard].count(anchor)!=1 or old[view].count('</body>')!=1:sys.exit('Compatibility guard: live login files differ; no changes')
g=old[guard].replace(anchor,"        $user=$request->user();\n        $name=(string)$request->route()?->getName();\n\n        // A restored login page must never become a second entry point for an active cashier.\n        if (in_array($name,['login','login.post'],true)) {\n            if (TishCashierMode::applies($user)) {\n                $response=redirect()->route($user->must_change_password ? 'auth.change-password' : 'restaurant.pos.index');\n            } else {\n                $response=$next($request);\n            }\n            $response->headers->set('Cache-Control','private, no-store, no-cache, must-revalidate, max-age=0');\n            $response->headers->set('Pragma','no-cache');\n            $response->headers->set('Expires','0');\n            return $response;\n        }\n        if (!TishCashierMode::applies($user)) return $next($request);",1)
v=old[view].replace('</body>',"<script id=\"tish-login-history-v2\">\n(() => {\n    // A browser may restore an old login DOM without an HTTP request (BFCache).\n    // Revalidate once on history restoration; a normal reload does not loop.\n    let revalidating = false;\n    window.addEventListener('pageshow', (event) => {\n        const entry = performance.getEntriesByType?.('navigation')?.[0];\n        if (!event.persisted && entry?.type !== 'back_forward') return;\n        if (revalidating) return;\n        revalidating = true;\n        const form = document.getElementById('dahabLoginForm') || document.querySelector('form');\n        if (form) {\n            form.setAttribute('aria-busy','true');\n            form.inert = true;\n            form.style.visibility = 'hidden';\n        }\n        window.location.reload();\n    });\n})();\n</script>"+'\n</body>',1)
backup=Path('/root/tish-menu-backups')/('cashier-login-history-v2-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True)
for p in files:shutil.copy2(p,backup/p.name)
try:
    guard.write_text(g);view.write_text(v)
    subprocess.run(['php','-l',str(guard)],check=True)
    for cmd in ['view:clear','view:cache']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    compiled=[p for p in Path('storage/framework/views').glob('*.php') if str(view.resolve()) in p.read_text(errors='ignore')]
    if not compiled:raise RuntimeError('Compiled login missing')
    for p in compiled:subprocess.run(['php','-l',str(p)],check=True)
    smoke=r'''require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$app->make(\Illuminate\Contracts\Http\Kernel::class);
$router=$app['router'];
$u=\App\Models\User::where('username','sam-m')->firstOrFail();
$guard=new \App\Http\Middleware\EnsureTishCashierWorkspace();
if(!\App\Support\TishCashierMode::applies($u))throw new RuntimeException('Cashier role check failed');
foreach(['login'=>'GET','login.post'=>'POST'] as $name=>$method){
    $route=$router->getRoutes()->getByName($name);
    if(!$route)throw new RuntimeException('Missing route '.$name);
    $req=\Illuminate\Http\Request::create('/login',$method);
    $req->setRouteResolver(fn()=>$route);
    $req->setUserResolver(fn()=>$u);
    $response=$guard->handle($req,fn()=>response('unexpected',200));
    $target=route($u->must_change_password?'auth.change-password':'restaurant.pos.index');
    if($response->getStatusCode()!==302 || $response->headers->get('Location')!==$target || !$response->headers->hasCacheControlDirective('no-store'))throw new RuntimeException('Authenticated login test failed '.$name);
}
$route=$router->getRoutes()->getByName('login');
$req=\Illuminate\Http\Request::create('/login','GET');
$req->setRouteResolver(fn()=>$route);
$req->setUserResolver(fn()=>null);
$response=$guard->handle($req,fn()=>response('guest login',200));
if($response->getStatusCode()!==200 || !$response->headers->hasCacheControlDirective('no-store'))throw new RuntimeException('Guest login test failed');
echo 'PASS: authenticated cashier login redirects, guest login remains available, no-store headers'.PHP_EOL;
'''
    subprocess.run(['sudo','-u','user','php','-r',smoke],check=True)
    headers=subprocess.run(['curl','-fsS','--max-time','25','-D','-','-o','/dev/null','https://letstish.com/login'],capture_output=True,text=True,check=True).stdout
    if not any(line.lower().startswith('cache-control:') and 'no-store' in line.lower() for line in headers.splitlines()):raise RuntimeError('Public login no-store header missing')
    print('PASS: public guest login HTTP and no-store header')
    print('SUCCESS: TISH CASHIER LOGIN HISTORY V2')
    print('BACKUP:',backup)
    print('NO SESSION RESET; NO PASSWORD, ROLE OR RATE LIMIT CHANGES')
except Exception:
    for p in files:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
