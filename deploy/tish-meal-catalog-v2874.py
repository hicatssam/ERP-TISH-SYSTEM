#!/usr/bin/env python3
"""TISH V28.7.4 - resolve conflicting meal/category filters and retain menu scroll."""
import argparse
from pathlib import Path
from datetime import datetime
import re
import shutil
import subprocess

PRODUCTS = Path('resources/views/customer-menu/products.blade.php')
PARTIAL = Path('resources/views/customer-menu/partials/meal-schedules.blade.php')
MARKER = 'TISH-MEAL-CATALOG-V2874'

def products_patch(old):
    if MARKER in old:
        return old
    anchors = ['const activeMeal =', 'function renderProducts() {',
               '(!activeMeal || p.mealPeriod === activeMeal)',
               'activeCat = btn.dataset.cat;', "p.category === String(activeCat)",
               "document.getElementById('categories').addEventListener('click', e => {"]
    for a in anchors:
        if a not in old:
            raise SystemExit('STOP: catalogue anchor not found: '+a)
    start = 'function renderProducts() {'
    if old.count(start) != 1:
        raise SystemExit('STOP: ambiguous catalogue renderer')
    new = old.replace(start, """// TISH-MEAL-CATALOG-V2874
function tishMealHasCategory(cat) {
    if (!activeMeal || String(cat) === 'all') return true;
    return CM.PRODUCTS.some(p => p.mealPeriod === activeMeal &&
        String(p.category) === String(cat));
}
function renderProducts() {
    // A stale category from a different meal must not hide every meal item.
    if (activeMeal && !tishMealHasCategory(activeCat)) {
        activeCat = 'all';
        document.querySelectorAll('#categories [data-cat]').forEach(btn =>
            btn.classList.toggle('active', btn.dataset.cat === 'all'));
    }""", 1)
    anchor = "    activeCat = btn.dataset.cat;"
    if new.count(anchor) != 1:
        raise SystemExit('STOP: ambiguous category click handler')
    new = new.replace(anchor, """    // A category outside the meal scope is a request for the normal catalogue.
    // Reload the server's unrestricted list instead of guessing missing products.
    if (activeMeal && !tishMealHasCategory(btn.dataset.cat)) {
        const url = new URL(location.href);
        url.searchParams.delete('meal');
        url.searchParams.delete('search');
        url.searchParams.delete('q');
        url.searchParams.set('category', btn.dataset.cat);
        url.hash = 'categories';
        location.assign(url.href);
        return;
    }
""" + anchor, 1)
    # Correct misleading empty-state text without claiming no published meal items
    # when a search or a price/category filter is the cause.
    a = "activeMeal ? 'لا توجد أصناف منشورة لهذه الوجبة.' : 'لا توجد أصناف مطابقة.'"
    if new.count(a) != 1:
        raise SystemExit('STOP: empty message anchor not found')
    new = new.replace(a, """activeMeal && !CM.PRODUCTS.some(p => p.mealPeriod === activeMeal) ? 'لا توجد أصناف منشورة لهذه الوجبة.' : 'لا توجد أصناف مطابقة للتصفية الحالية.'""", 1)
    return new

def partial_patch(old):
    if 'TISH-MEAL-SCROLL-RESET-V2874' in old:
        return old
    if 'TISH-MEAL-SCROLL-V2872' not in old:
        raise SystemExit('STOP: install V28.7.2 scroll first')
    a = "if (currentMeal && currentMeal !== card.dataset.meal) return;"
    if old.count(a) != 1:
        raise SystemExit('STOP: scroll anchor not found exactly once')
    old = old.replace(a, """/* TISH-MEAL-SCROLL-RESET-V2874 */
        if (currentMeal && currentMeal !== card.dataset.meal) {
            const url = new URL(card.href, location.href);
            if (url.origin !== location.origin) return;
            event.preventDefault();
            event.stopPropagation();
            url.hash = 'categories';
            location.assign(url.href);
            return;
        }
        // On the products page, discard stale category/search/price filters
        // before scrolling. The existing product eligibility checks remain.
        if (document.getElementById('resultCount')) {
            const search = document.getElementById('searchInput');
            if (search && search.value) {
                search.value = '';
                search.dispatchEvent(new Event('input', {bubbles:true}));
            }
            document.querySelector('#categories [data-cat="all"]')?.click();
            document.getElementById('resetFilters')?.click();
        }""", 1)
    return old

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--root', default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check', action='store_true')
    args = ap.parse_args()
    root = Path(args.root).resolve()
    changes = {}
    for rel, patch in [(PRODUCTS, products_patch), (PARTIAL, partial_patch)]:
        old = (root / rel).read_text(encoding='utf-8')
        new = patch(old)
        if new != old:
            changes[rel] = new
    print('PASS: catalogue filter and scroll anchors')
    if args.check or not changes:
        print('CHECK ONLY - no changes' if args.check else 'ALREADY INSTALLED')
        return
    backup = Path('/root/tish-backups/meal-catalog-v2874-' + datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    for rel in changes:
        dest = backup / rel
        dest.parent.mkdir(parents=True, exist_ok=True)
        shutil.copy2(root / rel, dest)
    artisan = ['sudo', '-u', 'user', '/usr/bin/php8.5', 'artisan']
    try:
        for rel, new in changes.items():
            (root / rel).write_text(new, encoding='utf-8')
        subprocess.run(artisan + ['view:cache'], cwd=root, check=True)
    except BaseException:
        for rel in changes:
            shutil.copy2(backup / rel, root / rel)
        subprocess.run(artisan + ['view:clear'], cwd=root, check=False)
        subprocess.run(artisan + ['view:cache'], cwd=root, check=False)
        raise
    print('SUCCESS: TISH MEAL CATALOG V28.7.4')
    print('SUCCESS: conflicting meal/category filters resolved')
    print('SUCCESS: stale filters reset on menu scroll')
    print('SUCCESS: availability checks, database and cart untouched')
    print('BACKUP:', backup)

if __name__ == '__main__':
    main()
