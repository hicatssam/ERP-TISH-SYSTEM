#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil, subprocess, sys, re
policy=Path('app/Support/TishCashierMode.php')
middleware=Path('app/Http/Middleware/EnsureTishCashierWorkspace.php')
bootstrap=Path('bootstrap/app.php')
auth=Path('app/Http/Controllers/Auth/LoginController.php')
layout=Path('resources/views/layouts/app.blade.php')
pos=Path('resources/views/restaurant/pos/index.blade.php')
recent=Path('resources/views/restaurant/pos/partials/recent-orders.blade.php')
files=[policy,middleware,bootstrap,auth,layout,pos]
if not all(p.is_file() for p in [bootstrap,auth,layout,pos,recent]):sys.exit('Required live POS files missing')
if policy.exists() or middleware.exists():sys.exit('Cashier workspace already exists; no files changed')
def once(s,a,b):
    if s.count(a)!=1:sys.exit('Compatibility guard: '+a[:100])
    return s.replace(a,b,1)
b=bootstrap.read_text()
# Register in the web group after normal session setup; keep all original middleware.
anchor=r'$middleware->appendToGroup('
match=re.search(r'\$middleware->appendToGroup\(\s*[\'"]web[\'"]',b)
if not match:sys.exit('Web middleware anchor missing')
b=b[:match.start()]+r"$middleware->appendToGroup('web', \App\Http\Middleware\EnsureTishCashierWorkspace::class);"+'\n        '+b[match.start():]
a=auth.read_text()
a=once(a,"        return redirect()->intended(route('dashboard'));","        if (\\App\\Support\\TishCashierMode::applies($user)) {\n            $request->session()->forget('url.intended');\n            return redirect()->route('restaurant.pos.index');\n        }\n\n"+"        return redirect()->intended(route('dashboard'));")
l=layout.read_text()
l=once(l,'<body class="dahab-body">',r'<body class="dahab-body{{ \App\Support\TishCashierMode::applies(auth()->user()) ? " tish-cashier-only" : "" }}">')
l=once(l,'</head>',"<style id=\"tish-cashier-only-v1\">\nhtml body.tish-cashier-only #sidebar,html body.tish-cashier-only #sidebarOverlay,\nhtml body.tish-cashier-only .dahab-topbar,html body.tish-cashier-only #sidebarToggle{display:none!important}\nhtml body.tish-cashier-only .dahab-main{margin:0!important;width:100%!important;max-width:none!important;min-width:0!important}\nhtml body.tish-cashier-only .dahab-content{margin:0!important;padding:0!important;width:100%!important;max-width:none!important}\nhtml body.tish-cashier-only .rb-pos a.rb-back-system,\nhtml body.tish-cashier-only .rb-pos a[href*=\"/restaurant/menu\"],\nhtml body.tish-cashier-only .rb-pos a[href*=\"/payment-methods\"],\nhtml body.tish-cashier-only #rbDraftPreviewOpen{display:none!important}\nhtml body.tish-cashier-only a.rb-server-order-card{pointer-events:none!important;cursor:default!important}\nhtml body.tish-cashier-only .tish-cashier-logout{display:inline-flex;margin:0;flex:0 0 auto}\n</style>"+'\n</head>')
l=l.replace('</head>',"<script id=\"tish-cashier-nav-v1\">\ndocument.addEventListener('DOMContentLoaded',function(){\n if(!document.body.classList.contains('tish-cashier-only'))return;\n function restrictLinks(root){\n  root.querySelectorAll('a[href]').forEach(function(a){\n   let u;try{u=new URL(a.href,location.href)}catch(e){return}\n   if(u.origin!==location.origin)return;\n   if(/^\\/orders\\/[^/]+\\/?$/.test(u.pathname)||a.matches('.rb-back-system')){\n    a.removeAttribute('href');a.setAttribute('aria-disabled','true');a.tabIndex=-1;\n   }\n  });\n }\n restrictLinks(document);\n const root=document.getElementById('rbPosRoot');\n if(root)new MutationObserver(function(records){\n  records.forEach(function(r){r.addedNodes.forEach(function(n){\n   if(n.nodeType===1){if(n.matches('a[href]'))restrictLinks(n.parentElement||root);else restrictLinks(n);}\n  });});\n }).observe(root,{childList:true,subtree:true});\n});\n</script>"+'\n</head>',1)
p=pos.read_text()
# Blade attribute values can contain PHP => and ->; do not split at the first >.
# Match whole quoted attribute values, then identify the actual back-system class.
anchor_pattern=r"""<a\b(?:"[^"]*"|'[^']*'|[^"'<>])*?>[\s\S]*?</a\s*>"""
matches=[m for m in re.finditer(anchor_pattern,p,re.I) if re.search(r"""class\s*=\s*["'][^"']*\brb-back-system\b[^"']*["']""",m.group(),re.I) and "restaurant.dashboard" in m.group()]
if len(matches)!=1:sys.exit('POS back link compatibility guard')
m=matches[0]
p=p[:m.start()]+"@if(\\App\\Support\\TishCashierMode::applies(auth()->user()))\n            <form method=\"POST\" action=\"{{ route('logout') }}\" class=\"tish-cashier-logout\">\n                @csrf\n                <button type=\"submit\" class=\"rb-btn rb-btn-light\" title=\"تسجيل الخروج من حساب الكاشير\">تسجيل الخروج</button>\n            </form>\n            @else\n            __BACK__\n            @endif".replace('__BACK__',m.group())+p[m.end():]
# Keep live recent-order template byte-for-byte; access is enforced by middleware.
backup=Path('/root/tish-menu-backups')/('cashier-workspace-v1-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True)
existing={p for p in files if p.exists()}
for f in existing:shutil.copy2(f,backup/f.name)
try:
    for f,s in [(policy,"<?php\nnamespace App\\Support;\n\nfinal class TishCashierMode\n{\n    public static function applies($user): bool\n    {\n        if (!$user || $user->isAdmin()) return false;\n        // Explicit cashier roles only; never infer role from username or POS permission.\n        foreach ($user->getRoleNames() as $role) {\n            $name=mb_strtolower(trim(preg_replace('/[\\s_-]+/u',' ',(string)$role)));\n            if (in_array($name, ['cashier','restaurant cashier','pos cashier','كاشير','الكاشير','كاشير مطعم','كاشير المطعم','أمين صندوق','امين صندوق'],true)) return true;\n        }\n        return false;\n    }\n    public static function allows(string $name): bool\n    {\n        if (str_starts_with($name,'restaurant.pos.')) return true;\n        return in_array($name,[\n            'logout','auth.change-password','auth.change-password.post',\n            'pwa.cashier-manifest','pwa.cashier-icon','pwa.icon','pwa.manifest',\n            'profile.image','health.up',\n            'notifications.count','notifications.recent','notifications.check-new',\n            'notifications.pending-order-alerts','notifications.read','notifications.read-all',\n            'restaurant.tables.status-feed','restaurant.tables.account',\n            'restaurant.tables.open','restaurant.tables.close',\n            'restaurant.tables.groups.store','restaurant.tables.groups.show',\n        ],true);\n    }\n}\n"),(middleware,"<?php\nnamespace App\\Http\\Middleware;\n\nuse App\\Support\\TishCashierMode;\nuse Closure;\nuse Illuminate\\Http\\Request;\nuse Symfony\\Component\\HttpFoundation\\Response;\n\nfinal class EnsureTishCashierWorkspace\n{\n    public function handle(Request $request, Closure $next): Response\n    {\n        $user=$request->user();\n        if (!TishCashierMode::applies($user)) return $next($request);\n        $name=(string)$request->route()?->getName();\n        if (TishCashierMode::allows($name)) {\n            $response=$next($request);\n            if ($request->isMethod('GET') && str_contains((string)$response->headers->get('Content-Type'),'text/html')) {\n                $response->headers->set('Cache-Control','private, no-store, max-age=0');\n            }\n            return $response;\n        }\n        if ($request->expectsJson() || !in_array($request->method(),['GET','HEAD'],true)) {\n            abort(403,'هذا الحساب مخصص لنقطة البيع.');\n        }\n        return redirect()->route($user->must_change_password ? 'auth.change-password' : 'restaurant.pos.index')\n            ->header('Cache-Control','private, no-store, max-age=0');\n    }\n}\n"),(bootstrap,b),(auth,a),(layout,l),(pos,p)]:
        f.parent.mkdir(parents=True,exist_ok=True)
        f.write_text(s)
        if f not in existing:f.chmod(0o644)
    for f in [policy,middleware,bootstrap,auth]:subprocess.run(['php','-l',str(f)],check=True)
    # Require the actual cashier role and POS permissions before enabling the change.
    smoke=r'''require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$u=\App\Models\User::where('username','sam-m')->firstOrFail();
echo 'SAM-M roles: '.$u->getRoleNames()->implode(', ').PHP_EOL;
if(!\App\Support\TishCashierMode::applies($u))throw new RuntimeException('SAM-M cashier role not recognized; no deployment');
if(!$u->is_active || !$u->can('restaurant_pos.use') || !$u->can('restaurant.view'))throw new RuntimeException('SAM-M POS permissions missing');
if(!$u->primaryLocation()?->is_active)throw new RuntimeException('SAM-M has no active primary location');
$admins=\App\Models\User::query()->whereHas('roles',fn($q)=>$q->whereIn('name',['Admin','super-admin'])->where('guard_name','web'))->with('roles')->get();
foreach($admins as $admin){
    if(\App\Support\TishCashierMode::applies($admin))throw new RuntimeException('Admin incorrectly restricted');
}
echo 'PASS: existing administrator accounts exempt ('.$admins->count().')'.PHP_EOL;
$app->make(\Illuminate\Contracts\Http\Kernel::class);
$router=$app['router'];
foreach(['restaurant.pos.index','logout','auth.change-password'] as $n)if(!$router->getRoutes()->getByName($n))throw new RuntimeException('Missing route '.$n);
foreach(['dashboard','products.index','restaurant.dashboard','financial.dashboard','orders.show'] as $n)if(\App\Support\TishCashierMode::allows($n))throw new RuntimeException('Unexpected allowed route '.$n);
echo 'PASS: role, POS permission, location, admin exception and route policy'.PHP_EOL;
$guard=new \App\Http\Middleware\EnsureTishCashierWorkspace();
foreach(['dashboard','restaurant.dashboard','restaurant.pos.index','logout'] as $n){
    $req=\Illuminate\Http\Request::create('/','GET');
    $req->setUserResolver(fn()=>$u);
    $req->setRouteResolver(fn()=>$router->getRoutes()->getByName($n));
    $response=$guard->handle($req,fn($r)=>response('allowed',200));
    $expected=\App\Support\TishCashierMode::allows($n)?200:302;
    if($response->getStatusCode()!==$expected)throw new RuntimeException('Middleware test failed: '.$n);
    if($expected===302 && $response->headers->get('Location')!==route($u->must_change_password?'auth.change-password':'restaurant.pos.index'))throw new RuntimeException('Redirect target incorrect');
}
$pos=$router->getRoutes()->getByName('restaurant.pos.index');
$stack=$router->gatherRouteMiddleware($pos);
if(!in_array(\App\Http\Middleware\EnsureTishCashierWorkspace::class,$stack,true))throw new RuntimeException('Cashier guard missing from actual POS middleware stack');
$dash=$router->getRoutes()->getByName('dashboard');
if(!$dash || !in_array(\App\Http\Middleware\EnsureTishCashierWorkspace::class,$router->gatherRouteMiddleware($dash),true))throw new RuntimeException('Cashier guard missing from dashboard middleware stack');
echo 'PASS: cashier middleware redirects dashboard and allows POS/logout'.PHP_EOL;
'''
    subprocess.run(['sudo','-u','user','php','-r',smoke],check=True)
    for cmd in ['route:clear','view:clear','view:cache']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    found=set()
    for f in Path('storage/framework/views').glob('*.php'):
        t=f.read_text(errors='ignore')
        for src in [layout,pos]:
            if str(src.resolve()) in t:
                subprocess.run(['php','-l',str(f)],check=True);found.add(src)
    if found!={layout,pos}:raise RuntimeError('Compiled POS views missing')
    print('SUCCESS: TISH CASHIER WORKSPACE V1')
    print('BACKUP:',backup)
    print('ROLE-BASED POS REDIRECT AND SERVER ROUTE GUARD; NO ROLE OR DATABASE CHANGES')
except Exception:
    for f in files:
        if f in existing:shutil.copy2(backup/f.name,f)
        else:f.unlink(missing_ok=True)
    for cmd in ['route:clear','view:clear']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=False)
    raise
