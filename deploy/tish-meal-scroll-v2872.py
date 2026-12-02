#!/usr/bin/env python3
"""TISH V28.7.2 - scroll meal cards to the local menu without changing order rules."""
import argparse
from datetime import datetime
from pathlib import Path
import shutil
import subprocess

PARTIAL = Path('resources/views/customer-menu/partials/meal-schedules.blade.php')
MARKER = 'TISH-MEAL-SCROLL-V2872'
ADD = r"""
<script>
/* TISH-MEAL-SCROLL-V2872 */
(function () {
    'use strict';
    const root = document.getElementById('tishMealSchedule');
    if (!root || root.dataset.mealScrollBound === '1') return;
    root.dataset.mealScrollBound = '1';

    function localMenu() {
        for (const id of ['menuCatalog', 'catalogTitle', 'categoriesTitle', 'categories', 'productGrid']) {
            const section = document.getElementById(id);
            if (!section || root.contains(section) || !section.getClientRects().length) continue;
            if (!(root.compareDocumentPosition(section) & Node.DOCUMENT_POSITION_FOLLOWING)) continue;
            return section;
        }
        return null;
    }

    // The existing timer's capture listener still guards disabled cards.
    root.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0 ||
            event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const card = event.target.closest('a.tish-meal-card[data-meal]');
        if (!card || !root.contains(card) || card.hidden ||
            card.getAttribute('aria-disabled') === 'true' ||
            !['breakfast', 'lunch'].includes(card.dataset.meal) ||
            !['open', 'upcoming', 'ended'].includes(card.dataset.state)) return;

        const target = localMenu();
        // Preserve existing filtered link if there is no local menu.
        if (!target) return;
        // On a page already restricted to a different meal, keep its original
        // link rather than displaying the wrong restricted catalogue.
        const currentMeal = new URLSearchParams(location.search).get('meal');
        if (currentMeal && currentMeal !== card.dataset.meal) return;

        event.preventDefault();
        event.stopPropagation();
        const reduce = window.matchMedia &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const top = Math.max(0, window.scrollY + target.getBoundingClientRect().top - 92);
        window.scrollTo({top:top, behavior:reduce ? 'instant' : 'smooth'});
    });
})();
</script>
"""

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--root', default='/home/user/htdocs/srv2185190.hstgr.cloud')
    parser.add_argument('--check', action='store_true')
    args = parser.parse_args()
    root = Path(args.root).resolve()
    p = root / PARTIAL
    old = p.read_text(encoding='utf-8')
    if MARKER in old:
        print('ALREADY INSTALLED: V28.7.2')
        return
    for needle in ['id="tishMealSchedule"', 'class="tish-meal-card"', 'data-meal=', 'data-state=', 'meal-schedules.js']:
        if needle not in old:
            raise SystemExit('STOP: Missing anchor '+needle)
    home = (root / 'resources/views/customer-menu/show.blade.php').read_text(encoding='utf-8')
    if not any('id="'+x+'"' in home for x in ['menuCatalog','catalogTitle','categoriesTitle','categories','productGrid']):
        raise SystemExit('STOP: No known local menu anchor')
    new = old.rstrip() + '\n' + ADD + '\n'
    print('PASS: Meal markup and local menu anchor')
    if args.check:
        print('CHECK ONLY - no changes')
        return
    backup = Path('/root/tish-backups/meal-scroll-v2872-' + datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    dest = backup / PARTIAL
    dest.parent.mkdir(parents=True, exist_ok=True)
    shutil.copy2(p, dest)
    artisan = ['sudo','-u','user','/usr/bin/php8.5','artisan']
    try:
        p.write_text(new, encoding='utf-8')
        subprocess.run(artisan + ['view:cache'], cwd=root, check=True)
    except BaseException:
        shutil.copy2(dest, p)
        subprocess.run(artisan + ['view:clear'], cwd=root, check=False)
        subprocess.run(artisan + ['view:cache'], cwd=root, check=False)
        raise
    print('SUCCESS: TISH MEAL SCROLL V28.7.2')
    print('SUCCESS: Scroll to local menu, preserve existing navigation fallback')
    print('SUCCESS: Timer, availability checks, cart and database unchanged')
    print('BACKUP:', backup)

if __name__ == '__main__':
    main()
