#!/usr/bin/env python3
"""TISH V50.70 additive menu layout/scroll patch. Dry run unless --apply."""
import argparse
import os
import shutil
import stat
import subprocess
import tempfile
from datetime import datetime
from pathlib import Path

MARK = "TISH-MENU-V5070-SCROLL-1"
CSS = r"""
/* TISH-MENU-V5070-SCROLL-1 */
html body.tish-category-viewer #tvRoot {
    box-sizing:border-box;
    padding-bottom:max(140px,calc(var(--tv5070-checkout,112px) + var(--tv-nav,80px) + 18px))!important;
}
html body.tish-category-viewer #tvLayout .tv-detail,
html body.tish-category-viewer #tvLayout .tv-preview {min-width:0}
html body.tish-category-viewer #tvSections .tv-rail,
html body.tish-category-viewer .tv5070-cat-nav {
    overflow-x:auto!important;overflow-y:hidden!important;
    overscroll-behavior-inline:contain;
    touch-action:pan-x pan-y;
    scrollbar-width:thin!important;
    scrollbar-color:#ad190f55 transparent;
    scroll-snap-type:x proximity;
    scroll-padding-inline:5px;
}
html body.tish-category-viewer #tvSections .tv-rail::-webkit-scrollbar,
html body.tish-category-viewer .tv5070-cat-nav::-webkit-scrollbar {
    display:block!important;height:5px;
}
html body.tish-category-viewer #tvSections .tv-rail::-webkit-scrollbar-thumb,
html body.tish-category-viewer .tv5070-cat-nav::-webkit-scrollbar-thumb {
    background:#ad190f55;border-radius:8px;
}
html body.tish-category-viewer .tv5070-moving {
    scroll-snap-type:none!important;scroll-behavior:auto!important;
}
html body.tish-category-viewer .tv5070-dragging,
html body.tish-category-viewer .tv5070-dragging * {
    cursor:grabbing!important;user-select:none!important;
}
html body.tish-category-viewer .tv5070-cat-nav {
    display:flex;gap:7px;padding:6px 3px 10px;margin:5px 0 8px;
}
html body.tish-category-viewer .tv5070-cat-nav[hidden] {display:none!important}
html body.tish-category-viewer .tv5070-cat-nav button {
    flex:0 0 auto;scroll-snap-align:start;border:1px solid #c7aa80;
    border-radius:7px;background:#f6e9d1;color:#543326;
    font:inherit;font-size:13px;font-weight:700;padding:8px 12px;
    white-space:nowrap;cursor:pointer;
}
html body.tish-category-viewer .tv5070-cat-nav button[aria-pressed="true"] {
    background:#ad190f;color:#fff4dd;border-color:#ad190f;
}
html body.tish-category-viewer #tvSections .tv-section {scroll-margin-top:24px}
html body.tish-category-viewer .tv5070-nav {
    display:flex;align-items:center;justify-content:center;gap:14px;margin:8px auto 2px;
}
html body.tish-category-viewer .tv5070-nav[hidden] {display:none!important}
html body.tish-category-viewer .tv5070-nav button {
    width:36px;height:36px;border-radius:50%;border:1px solid #b52b20;
    background:#f8ebd4;color:#ad190f;font:700 25px/1 system-ui;cursor:pointer;
}
html body.tish-category-viewer .tv5070-nav button:disabled {opacity:.33;cursor:default}
html body.tish-category-viewer .tv5070-cat-nav button:focus-visible,
html body.tish-category-viewer .tv5070-nav button:focus-visible,
html body.tish-category-viewer #tvStage:focus-visible {
    outline:2px solid #ad190f;outline-offset:3px;
}
@media (hover:hover) and (pointer:fine) {
    html body.tish-category-viewer #tvSections .tv-rail,
    html body.tish-category-viewer .tv5070-cat-nav {cursor:grab}
    html body.tish-category-viewer #tvSections .tv-rail img { -webkit-user-drag:none;user-select:none }
}
@media (min-width:1000px) {
    html body.tish-category-viewer .crisp-menu-app {
        width:100%!important;max-width:1200px!important;margin-inline:auto!important;
    }
    html body.tish-category-viewer .menu-area {width:100%;max-width:none!important}
    html body.tish-category-viewer #tvRoot {
        width:100%!important;max-width:1200px!important;margin-inline:auto;
        padding-inline:clamp(18px,3vw,40px);
    }
    html body.tish-category-viewer #tvLayout:not([hidden]) {
        grid-template-columns:minmax(0,1fr) minmax(0,1.15fr)!important;
        gap:clamp(24px,3vw,48px)!important;align-items:start;
    }
    html body.tish-category-viewer #tvLayout .tv-preview {position:sticky;top:24px}
    html body.tish-category-viewer #tvStage {
        height:clamp(350px,31vw,450px)!important;
    }
    html body.tish-category-viewer #tvStage .tv-slide {
        width:min(82%,420px)!important;
    }
    html body.tish-category-viewer #tvSections .tv-rail {gap:12px}
}
@media (prefers-reduced-motion:reduce) {
    html body.tish-category-viewer #tvRoot *,
    html body.tish-category-viewer .tv5070-cat-nav {scroll-behavior:auto!important}
}
"""
JS = r"""
/* TISH-MENU-V5070-SCROLL-1 */
;(() => {
    'use strict';
    const init = () => {
        if (!document.body.classList.contains('tish-category-viewer')) return;
        const root = document.getElementById('tvRoot');
        const stage = document.getElementById('tvStage');
        const dots = document.getElementById('tvDots');
        const sections = document.getElementById('tvSections');
        const checkout = document.getElementById('tvCheckout');
        if (!root || !stage || !dots || !sections || !checkout || root.dataset.tv5070Ready) return;
        root.dataset.tv5070Ready = '1';
        const english = document.documentElement.lang.toLowerCase().startsWith('en');
        const reduced = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
        const rtl = el => getComputedStyle(el).direction === 'rtl';
        const railSelector = '.tv-rail,.tv5070-cat-nav';
        const railOf = target => target instanceof Element ? target.closest(railSelector) : null;
        const wheelTimers = new WeakMap();
        let drag = null, suppress = null;
        function moveRail(rail, delta) {
            const max = Math.max(0, rail.scrollWidth - rail.clientWidth);
            if (max < 2) return false;
            const min = rtl(rail) ? -max : 0, upper = rtl(rail) ? 0 : max;
            const old = rail.scrollLeft;
            const next = Math.max(min, Math.min(upper, old + delta));
            if (Math.abs(next - old) < .5) return false;
            rail.classList.add('tv5070-moving');
            rail.scrollLeft = next;
            return true;
        }
        root.addEventListener('wheel', e => {
            const rail = railOf(e.target);
            if (!rail || e.ctrlKey || e.shiftKey || Math.abs(e.deltaX) > Math.abs(e.deltaY) || !e.deltaY) return;
            const scale = e.deltaMode === 1 ? 16 : e.deltaMode === 2 ? rail.clientWidth : 1;
            if (!moveRail(rail, e.deltaY * scale * (rtl(rail) ? -1 : 1))) return;
            e.preventDefault();
            clearTimeout(wheelTimers.get(rail));
            wheelTimers.set(rail, setTimeout(() => {
                if (!drag || drag.rail !== rail) rail.classList.remove('tv5070-moving');
            }, 160));
        }, {passive:false});
        root.addEventListener('pointerdown', e => {
            const rail = railOf(e.target);
            if (!rail || e.pointerType !== 'mouse' || e.button !== 0 ||
                rail.scrollWidth - rail.clientWidth < 2) return;
            drag = {rail, id:e.pointerId, x:e.clientX, y:e.clientY, last:e.clientX, moved:false};
            suppress = null;
        });
        window.addEventListener('pointermove', e => {
            if (!drag || e.pointerId !== drag.id) return;
            if (!drag.moved) {
                const dx = e.clientX - drag.x, dy = e.clientY - drag.y;
                if (Math.abs(dx) < 8) return;
                if (Math.abs(dy) > Math.abs(dx)) {drag = null; return;}
                drag.moved = true;
                drag.rail.classList.add('tv5070-dragging');
                try {drag.rail.setPointerCapture(e.pointerId);} catch (_) {}
            }
            e.preventDefault();
            moveRail(drag.rail, drag.last - e.clientX);
            drag.last = e.clientX;
        }, {passive:false});
        function endDrag(e) {
            if (!drag || (e && e.pointerId !== drag.id)) return;
            if (drag.moved) {
                suppress = {rail:drag.rail, until:performance.now() + 350};
                drag.rail.classList.remove('tv5070-dragging','tv5070-moving');
                try {drag.rail.releasePointerCapture(drag.id);} catch (_) {}
            }
            drag = null;
        }
        window.addEventListener('pointerup', endDrag);
        window.addEventListener('pointercancel', endDrag);
        window.addEventListener('blur', () => endDrag());
        root.addEventListener('click', e => {
            if (e.detail !== 0 && suppress && performance.now() < suppress.until &&
                railOf(e.target) === suppress.rail) {
                e.preventDefault();e.stopImmediatePropagation();suppress = null;
            }
        }, true);
        root.addEventListener('dragstart', e => {
            if (railOf(e.target)) e.preventDefault();
        });

        // Category shortcuts are built only from the existing rendered sections.
        const categoryNav = document.createElement('nav');
        categoryNav.className = 'tv5070-cat-nav';
        categoryNav.setAttribute('aria-label', english ? 'Product groups' : 'فئات الإضافات والمنتجات');
        sections.before(categoryNav);
        const groups = () => Array.from(sections.querySelectorAll('.tv-section'));
        let signature = '', chosen = 0;
        function markCategory(index) {
            chosen = index;
            Array.from(categoryNav.children).forEach((b,i) => b.setAttribute('aria-pressed',String(i === index)));
        }
        function rebuildCategories() {
            const labels = groups().map(s => s.querySelector('.tv-heading h2')?.textContent.trim() || '');
            const next = JSON.stringify(labels);
            if (signature === next) return;
            signature = next;
            categoryNav.replaceChildren();
            categoryNav.hidden = labels.length < 2 || labels.some(label => !label);
            if (categoryNav.hidden) return;
            labels.forEach((label,i) => {
                const b = document.createElement('button');
                b.type = 'button';b.textContent = label;
                b.addEventListener('click', () => {
                    const target = groups()[i];if (!target) return;
                    markCategory(i);
                    target.scrollIntoView({block:'start',inline:'nearest',behavior:reduced()?'instant':'smooth'});
                });
                categoryNav.append(b);
            });
            markCategory(Math.min(chosen, labels.length - 1));
        }
        new MutationObserver(rebuildCategories).observe(sections,{childList:true});
        rebuildCategories();

        // Reuse existing product controls; never synthesize purchase actions.
        const nav = document.createElement('div');
        nav.className = 'tv5070-nav';nav.hidden = true;
        const prev = document.createElement('button'), next = document.createElement('button');
        prev.type = next.type = 'button';
        prev.textContent = rtl(stage) ? '›' : '‹';
        next.textContent = rtl(stage) ? '‹' : '›';
        prev.setAttribute('aria-label',english?'Previous product':'المنتج السابق');
        next.setAttribute('aria-label',english?'Next product':'المنتج التالي');
        nav.append(prev,next);
        dots.closest('.tv-indicator')?.after(nav);
        const dotItems = () => Array.from(dots.querySelectorAll('.tv-dot,button')).filter((el,i,arr) =>
            !arr.some(other => other !== el && other.contains(el)));
        function activeDot(items) {
            const matches = items.map((el,i) =>
                el.matches('.active,.is-active,.current,.selected,.is-current,.on,[aria-current="true"],[aria-current="page"],[aria-selected="true"],[aria-pressed="true"]') ? i : -1).filter(i=>i>=0);
            return matches.length === 1 ? matches[0] : -1;
        }
        function syncNav() {
            const items = dotItems(), i = activeDot(items);
            nav.hidden = items.length < 2 || i < 0 || items.some(el=>typeof el.click !== 'function');
            prev.disabled = i <= 0;
            next.disabled = i < 0 || i >= items.length - 1;
        }
        let lastMove = 0;
        function navigate(step) {
            const items = dotItems(), i = activeDot(items);
            if (i < 0 || i + step < 0 || i + step >= items.length || nav.hidden) return false;
            if (document.body.classList.contains('tv-hero-moving') || performance.now() - lastMove < 380) return true;
            lastMove = performance.now();
            items[i+step].click();
            return true;
        }
        prev.addEventListener('click',()=>navigate(-1));
        next.addEventListener('click',()=>navigate(1));
        new MutationObserver(syncNav).observe(dots,{childList:true,subtree:true,attributes:true,attributeFilter:['class','aria-current','aria-selected','aria-pressed']});
        syncNav();
        if (!stage.hasAttribute('tabindex')) stage.tabIndex = 0;
        stage.addEventListener('keydown',e=>{
            if (e.target !== stage || !['ArrowLeft','ArrowRight'].includes(e.key)) return;
            const step = (e.key === 'ArrowRight' ? 1 : -1) * (rtl(stage) ? -1 : 1);
            if (navigate(step)) e.preventDefault();
        });
        stage.addEventListener('wheel',e=>{
            if (e.ctrlKey || e.shiftKey || (e.target instanceof Element && e.target.closest('button,a,input,select,textarea'))) return;
            // Vertical wheel browses products only over the hero. At edges page scroll remains native.
            const horizontal = Math.abs(e.deltaX) > Math.abs(e.deltaY);
            const delta = horizontal ? e.deltaX * (rtl(stage)?-1:1) : e.deltaY;
            if (Math.abs(delta) < 8) return;
            if (navigate(delta > 0 ? 1 : -1)) e.preventDefault();
        },{passive:false});
        const reserve = () => root.style.setProperty('--tv5070-checkout',Math.ceil(checkout.getBoundingClientRect().height || 112)+'px');
        if ('ResizeObserver' in window) new ResizeObserver(reserve).observe(checkout);
        window.addEventListener('resize',reserve,{passive:true});reserve();
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',init,{once:true});
    else init();
})();
"""

def replace_version(text, name, old):
    old_tag = name + "') }}?v=" + old
    new_tag = name + "') }}?v=5076"
    if text.count(old_tag) != 1:
        raise SystemExit("Unexpected asset version: " + name + "; no files changed")
    return text.replace(old_tag, new_tag, 1)

def write_atomic(path, data, info):
    fd, tmp = tempfile.mkstemp(prefix=".tish5070-", dir=path.parent)
    try:
        with os.fdopen(fd, "wb") as handle:
            handle.write(data)
        os.chmod(tmp, stat.S_IMODE(info.st_mode))
        if os.geteuid() == 0:
            os.chown(tmp, info.st_uid, info.st_gid)
        os.replace(tmp, path)
    finally:
        if os.path.exists(tmp):
            os.unlink(tmp)

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--root", required=True, type=Path)
    parser.add_argument("--apply", action="store_true")
    args = parser.parse_args()
    root = args.root.resolve()
    if not (root / "artisan").is_file():
        raise SystemExit("Laravel root not found")
    css, js, view = [root / p for p in (
        "public/assets/css/customer-menu/tish-category-v5056.css",
        "public/assets/js/customer-menu/tish-category-v5056.js",
        "resources/views/customer-menu/category-viewer-v5056.blade.php",
    )]
    files = [css, js, view]
    for path in files:
        if not path.is_file() or path.is_symlink() or not path.resolve().is_relative_to(root):
            raise SystemExit("Missing or unsafe path: " + str(path))
    raw = {p:p.read_bytes() for p in files}
    old = {p:raw[p].decode("utf-8") for p in files}
    states = [MARK in old[css], MARK in old[js], "tish-category-v5056.css') }}?v=5076" in old[view] and "tish-category-v5056.js') }}?v=5076" in old[view]]
    if all(states):
        print("V5070_ALREADY_INSTALLED");return
    if any(states):
        raise SystemExit("Partial installation or conflicting version; no files changed")
    for token in ("tvRoot","tvLayout","tvStage","tvDots","tvSections","tvCheckout","tv-indicator"):
        if token not in old[view]: raise SystemExit("Unexpected view: " + token)
    for token in (".tv-rail",".tv-slide",".tv-preview","#tvCheckout"):
        if token not in old[css]: raise SystemExit("Unexpected CSS: " + token)
    for token in ("tv-rail","tv-section","tv-heading","pointerdown","tv-dot"):
        if token not in old[js]: raise SystemExit("Unexpected JS: " + token)
    newview = replace_version(old[view], "tish-category-v5056.css", "5068")
    newview = replace_version(newview, "tish-category-v5056.js", "5075")
    changed = {css:(old[css]+"\n"+CSS).encode(),js:(old[js]+"\n"+JS).encode(),view:newview.encode()}
    node = shutil.which("node")
    if not node:
        raise SystemExit("Node.js is required to syntax-check the complete JS before changes")
    with tempfile.TemporaryDirectory() as tmp:
        test = Path(tmp)/"tish.js";test.write_bytes(changed[js])
        subprocess.run([node,"--check",str(test)],check=True)
    print("V5070_JS_SYNTAX_OK")
    for path in files:
        print("PATCH:",path.relative_to(root),len(raw[path]),"->",len(changed[path]))
    if not args.apply:
        print("V5070_DRY_RUN_OK - no source changes");return
    backup = Path("/root/tish-menu-backups") / ("menu-v5070-scroll-" + datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700)
    info = {p:p.stat() for p in files}
    for path in files:
        target = backup/path.relative_to(root);target.parent.mkdir(parents=True,exist_ok=True)
        shutil.copy2(path,target)
    try:
        for path in files:
            if path.read_bytes() != raw[path]:
                raise RuntimeError("Source changed during patch: "+str(path))
        for path in files:
            write_atomic(path,changed[path],info[path])
    except BaseException:
        for path in files:
            if path.read_bytes() == changed[path]:
                write_atomic(path,raw[path],info[path])
        raise
    print("V5070_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("No database, order, pricing or stock changes.")
    print("Clear Laravel view cache and perform browser tests before wider rollout.")

if __name__ == "__main__":
    main()
