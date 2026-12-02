#!/usr/bin/env python3
"""TISH V29.11 - optional POS dark theme, compact refresh and embedded menu management."""
import argparse,shutil,subprocess,tempfile
from pathlib import Path
from datetime import datetime
FILE=Path('resources/views/restaurant/pos/index.blade.php')
MARK='TISH-POS-DARK-MENU-V2911'
JS="\n    // TISH-POS-DARK-MENU-V2911\n    const tishThemeButton = document.getElementById('tishPosThemeToggle');\n    const tishThemeKey = 'tish_pos_theme_v1_'+cashierUserId+'_'+locationId;\n    function tishSetPosTheme(dark) {\n        rbRoot.classList.toggle('tish-pos-dark',dark);\n        tishThemeButton.setAttribute('aria-pressed',String(dark));\n        tishThemeButton.textContent=dark?'الوضع النهاري':'الوضع الليلي';\n    }\n    try {tishSetPosTheme(localStorage.getItem(tishThemeKey)==='dark');}catch(_){tishSetPosTheme(false);}\n    tishThemeButton.addEventListener('click',()=>{\n        const dark=!rbRoot.classList.contains('tish-pos-dark');\n        tishSetPosTheme(dark);\n        try{localStorage.setItem(tishThemeKey,dark?'dark':'light');}catch(_){}\n    });\n    const menuLink=document.getElementById('tishPosMenuManage');\n    if(menuLink){\n        const dialog=document.createElement('dialog');\n        dialog.id='tishPosMenuDialog';\n        dialog.setAttribute('aria-label','إدارة منتجات المنيو');\n        const head=document.createElement('header');\n        const title=document.createElement('strong');title.textContent='إدارة منتجات المنيو';\n        const close=document.createElement('button');close.type='button';close.textContent='إغلاق والعودة للكاشير';\n        head.append(title,close);\n        const frame=document.createElement('iframe');\n        frame.title='إدارة المنيو بصلاحيات المستخدم الحالية';\n        dialog.append(head,frame);rbRoot.appendChild(dialog);\n        const url=new URL(menuLink.href,location.origin);\n        menuLink.addEventListener('click',event=>{\n            event.preventDefault();\n            if(url.origin!==location.origin || rbSubmitting || rbCheckoutSucceeded)return;\n            if(typeof dialog.showModal!=='function'){statusMessage('المتصفح لا يدعم نافذة الإدارة. حدّث المتصفح.','error');return;}\n            if(dialog.open)return;\n            frame.src=url.href;dialog.showModal();\n        });\n        frame.addEventListener('load',()=>{\n            try{\n                const doc=frame.contentDocument;\n                if(!doc || !doc.querySelector('.rm-page') || frame.contentWindow.location.pathname!==url.pathname)return;\n                if(doc.getElementById('tishEmbeddedMenuStyle'))return;\n                const style=doc.createElement('style');style.id='tishEmbeddedMenuStyle';\n                style.textContent='.dahab-sidebar,.dahab-topbar{display:none!important} .dahab-main{width:100%!important;max-width:none!important;margin:0!important;min-width:0!important;flex:1!important} .dahab-content{padding:12px!important;margin:0!important;min-width:0!important} .rm-page{max-width:none!important} .rm-header-actions a[href*=\"/restaurant/pos\"],.rm-header-actions a[href*=\"/takeaway-report\"]{display:none!important}';\n                doc.head.appendChild(style);\n                // The original forms, CSRF, validation, permissions and redirects remain intact.\n            }catch(_){}\n        });\n        close.addEventListener('click',()=>dialog.close());\n        dialog.addEventListener('close',()=>{\n            frame.src='about:blank';\n            if(cart.size)statusMessage('تم إغلاق إدارة المنيو. راجع أسعار وتوفر الطلب الحالي قبل التحصيل.','info');\n            if(!rbSubmitting&&!rbCheckoutSucceeded)document.getElementById('rbRefreshCatalog')?.click();\n            menuLink.focus();\n        });\n    }\n"
CSS="\n<style>\n/* TISH-POS-DARK-MENU-V2911 */\n#rbPosRoot.tish-pos-dark{\n    color-scheme:dark;--rb-bg:#111316;--rb-white:#1c2025;--rb-text:#f4f4f5;--rb-muted:#a9b0bb;\n    --rb-border:#383d45;--rb-border-2:#535a65;--rb-soft:#252a31;--rb-soft-2:#22262b;\n    --rb-orange:#f04a70;--rb-orange-hover:#dc355c;--rb-orange-soft:#41242e;--rb-green:#21864a;\n    --rb-navy:#2d3748;--rb-danger:#fb7185;--rb-sidebar-bg:#191c20;--rb-sidebar-text:#f4f4f5;\n    --theme-surface:#1c2025;--theme-bg:#111316;--theme-text:#f4f4f5;--theme-text-muted:#a9b0bb;--theme-border:#383d45;\n    --rb-shadow:none;\n}\n#rbPosRoot.tish-pos-dark :is(.rb-products-panel,.rb-order-panel,.rb-order-card,.rb-modal-dialog,.rb-drawer,.rb-product-card,.rb-control,.rb-search,.rb-btn-light,.rb-category-tab:not(.active),.rb-qty-btn,.rb-more-details){background-color:var(--rb-white);color:var(--rb-text);border-color:var(--rb-border)}\n#rbPosRoot.tish-pos-dark :is(.rb-summary-total,.rb-product-price,.rb-cart-item-price-line){color:#ff8ba5}\n#rbPosRoot.tish-pos-dark .rb-summary-total{background:#38242c}\n#rbPosRoot.tish-pos-dark :is(.rb-action-draft,.rb-action-kot,.tish-checkout-shortcuts>button,.rb-menu-view-btn:not(.is-active)){background:#252a31;color:#f4f4f5;border-color:#454a54}\n#rbPosRoot .rb-products-footer #rbRefreshCatalog{display:inline-flex;align-items:center;justify-content:center;width:34px;height:32px;border:1px solid var(--rb-border);border-radius:7px;background:var(--rb-soft);color:var(--rb-text);cursor:pointer;padding:0;text-decoration:none}\n#rbPosRoot .rb-products-footer #rbRefreshCatalog svg,#rbPosRoot .rb-products-footer #tishPosMenuManage svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex:0 0 auto}\n#rbPosRoot .rb-products-footer #tishPosMenuManage{display:inline-flex;align-items:center;gap:5px;padding:4px 6px;text-decoration:none;font-weight:700}\n#rbPosRoot #tishPosMenuDialog{position:fixed;inset:0;margin:auto;width:min(1320px,calc(100vw - 24px));height:calc(100dvh - 28px);max-width:none;max-height:none;padding:0;border:1px solid var(--rb-border);border-radius:14px;background:var(--rb-white);color:var(--rb-text);overflow:hidden}\n#rbPosRoot #tishPosMenuDialog[open]{display:flex;flex-direction:column}\n#rbPosRoot #tishPosMenuDialog::backdrop{background:rgba(0,0,0,.55)}\n#rbPosRoot #tishPosMenuDialog>header{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 16px;direction:rtl;border-bottom:1px solid var(--rb-border)}\n#rbPosRoot #tishPosMenuDialog>header button{border:1px solid var(--rb-border);background:var(--rb-soft);color:var(--rb-text);padding:8px 12px;border-radius:8px;font:inherit;font-weight:700;cursor:pointer}\n#rbPosRoot #tishPosMenuDialog iframe{flex:1;min-height:0;width:100%;border:0;background:#fff}\n</style>\n"
def once(s,a,b):
    if s.count(a)!=1:raise SystemExit('STOP: expected one anchor: '+a[:120])
    return s.replace(a,b,1)
def patch(s):
    if MARK in s:return s
    for a in ['id="rbPosRoot"','const cashierUserId =','const locationId =','id="rbPosMoreTools"',"route('restaurant.menu.index'",'const rbRoot =','function statusMessage(']:
        if a not in s:raise SystemExit('STOP: missing '+a)
    a='<div class="rb-pos-more-tools-items">'
    s=once(s,a,a+'\n                    <button type="button" class="rb-btn rb-btn-light" id="tishPosThemeToggle" aria-pressed="false">الوضع الليلي</button>')
    a='<button type="button" id="rbRefreshCatalog" class="rb-menu-management-link" title="تحديث المنتجات والأسعار والتوفر من السيرفر">تحديث المنتجات</button>'
    s=once(s,a,'<button type="button" id="rbRefreshCatalog" class="rb-menu-management-link" title="تحديث المنتجات والأسعار والتوفر من السيرفر" aria-label="تحديث المنتجات"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5M5 9a8 8 0 0 1 14-3l1 6M4 12l1 6a8 8 0 0 0 14-3"/></svg></button>')
    a='class="rb-menu-management-link" title="راجع إتاحة الأصناف للفرع، الصور والأسعار">'
    s=once(s,a,'id="tishPosMenuManage" '+a)
    a='                            إدارة منتجات المنيو'
    s=once(s,a,'                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/><circle cx="8" cy="7" r="2"/><circle cx="16" cy="12" r="2"/><circle cx="10" cy="17" r="2"/></svg> إدارة المنيو')
    a="document.getElementById('rbPosMoreTools')?.addEventListener('click', event => {"
    s=once(s,a,JS+'\n    '+a)
    end=s.rfind('@endsection')
    if end<0:raise SystemExit('STOP: section end missing')
    return s[:end]+CSS+'\n'+s[end:]
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args();root=Path(args.root).resolve();p=root/FILE
    old=p.read_text(encoding='utf-8');new=patch(old)
    if old==new:print('ALREADY INSTALLED');return
    node=shutil.which('node')
    if node:
        with tempfile.NamedTemporaryFile(mode='w',suffix='.js',encoding='utf-8') as t:
            t.write(JS);t.flush();subprocess.run([node,'--check',t.name],check=True)
    print('PASS: POS footer, menu link and theme anchors')
    if args.check:print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-dark-menu-v2911-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    dest=backup/FILE;dest.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dest)
    artisan=['sudo','-u','user','/usr/bin/php8.5','-d','date.timezone=UTC','artisan']
    try:
        p.write_text(new,encoding='utf-8')
        subprocess.run(artisan+['view:cache'],cwd=root,check=True)
    except BaseException:
        shutil.copy2(dest,p)
        subprocess.run(artisan+['view:clear'],cwd=root,check=False)
        subprocess.run(artisan+['view:cache'],cwd=root,check=False)
        raise
    print('SUCCESS: TISH POS DARK MENU V29.11')
    print('SUCCESS: Optional dark theme, refresh icon, same-page authorized menu management')
    print('NO DATABASE OR PERMISSION CHANGES')
    print('BACKUP:',backup)
if __name__=='__main__':main()
