const CM = window.CustomerMenu;


    document.addEventListener(
        'tish:availability-changed',
        () => renderCart()
    );

    function renderCart() {
    const rows = CM.cartRows();
    document.getElementById('cartItems').innerHTML = rows.length
        ? rows.map(x => {
            const modifierLine = (x.modifiers || []).length
                ? x.modifiers.map(m => `${m.name}${m.quantity > 1 ? ' ×' + m.quantity : ''}`).join('، ')
                : '';
            const subtitle = [x.variant_name, modifierLine].filter(Boolean).join(' — ');
            const blocked = CM.blockedReason(CM.product(x.product_id));
            return `
          <article class="cart-row" aria-label="صنف في سلة الطلب">
            <span class="tish-cart-row-index" aria-hidden="true"></span>
            <div class="cart-thumb">${x.image ? `<img src="${CM.esc(x.image)}" data-fallback="${CM.esc(x.original_image && x.original_image !== x.image ? x.original_image : '')}" alt="" onerror="if(this.dataset.fallback){const f=this.dataset.fallback;this.dataset.fallback='';this.src=f;}else{this.style.display='none';}">` : ''}</div>
            <div class="row-copy">
              <strong>${CM.esc(x.name.split(' - ')[0])}</strong>
              ${subtitle ? `<span style="display:block;font-size:.74rem;color:var(--muted)">${CM.esc(subtitle)}</span>` : ''}
              ${blocked ? `<span style="display:block;color:#a91f17;font-weight:800">${CM.esc(blocked)}</span>` : ''}
              <small class="tish-cart-line-price">${CM.money(x.price * x.quantity)}</small>
            </div>
            <div class="row-actions">
              <button type="button" data-dec="${CM.esc(x.key)}" aria-label="تقليل كمية ${CM.esc(x.name)}">−</button>
              <b>${x.quantity}</b>
              <button type="button" data-inc="${CM.esc(x.key)}" aria-label="زيادة كمية ${CM.esc(x.name)}">+</button>
              <button type="button" data-remove="${CM.esc(x.key)}" aria-label="حذف ${CM.esc(x.name)}"><i class="fa-solid fa-trash"></i></button>
            </div>
          </article>`;
        }).join('')
        : `<section class="tish-cart-empty-paper" aria-label="السلة فارغة">
          ${emptyBag()}
          <h2 class="tish-cart-empty-title">السلة فارغة.</h2>
          <a class="tish-cart-browse" href="${window.TishMenuData.cart.productsUrl}">تصفح المنيو</a>
        </section>`;

    document.getElementById('cartItemsHeading').hidden = !rows.length;
    document.getElementById('itemCount').textContent = rows.reduce((s, r) => s + Number(r.quantity), 0);
    document.getElementById('cartTotal').textContent = CM.money(CM.cartTotal());
    renderSuggestions(rows);
    document.getElementById('checkoutStart').disabled = !rows.length || CM.blockedRows().length > 0;
}

/* The empty bag; between the season's dates it is dressed for it, with the gifts standing in front. */
function emptyBag() {
    const season = document.querySelector('.season');
    const look = ['christmas', 'new_year'].find(name => season?.classList.contains(`season--${name}`));
    if (!look) return `<div class="tish-cart-bag-art" aria-hidden="true">
            <img class="tish-cart-bag-illustration" src="/assets/tish-paper/decor/kraft-cart-bag.webp" width="274" height="336" alt="" loading="eager">
            <span class="tish-cart-spark spark-one"></span><span class="tish-cart-spark spark-two"></span>
          </div>`;
    return `${season.classList.contains('season--lights') ? '<i class="season-string" aria-hidden="true"></i>' : ''}
          <div class="tish-cart-bag-art tish-cart-bag-art--season" aria-hidden="true">
            <img class="tish-cart-bag-illustration" src="/assets/tish-paper/season/bag-${look}.webp?v=1" width="520" height="470" alt="" loading="eager">
            <img class="season-gifts" src="/assets/tish-paper/season/gifts-${look}.webp?v=1" width="520" height="470" alt="" loading="eager">
          </div>`;
}

/* What goes with the basket, by the manager's rules. A section the customer
 * already chose from is not offered again, and only items that need no choices. */
function renderSuggestions(rows) {
    const { sections, withheld } = window.TishMenuData.cart.suggest;
    const inCart = new Set(rows.map(row => String(row.product_id)));
    const chosen = new Set([...inCart].map(id => CM.product(id)?.category));
    const groups = new Map();
    for (const id of inCart) for (const section of sections[id] || []) {
        if (chosen.has(String(section))) continue;
        const group = groups.get(section) || groups.set(section, new Set()).get(section);
        for (const p of CM.PRODUCTS) {
            if (p.category === String(section) && !CM.blockedReason(p) && !(withheld[id] || []).includes(Number(p.id))
                && !p.requiresChoices && !p.isVariantProduct
                && !p.modifierGroups.some(g => g.required || Number(g.min) > 0 || (g.modifiers || []).some(m => m.is_default))) group.add(p);
        }
    }
    // One from each section in turn, so drinks are not pushed out by a long list of sides.
    const lists = [...groups.values()].map(group => [...group]), offered = [];
    for (let i = 0; offered.length < 6 && lists.some(list => i < list.length); i++) {
        for (const list of lists) if (list[i] && offered.length < 6 && !offered.includes(list[i])) offered.push(list[i]);
    }
    const box = document.getElementById('cartSuggest');
    box.hidden = !offered.length;
    box.querySelector('div').innerHTML = offered.map(p => `<button type="button" data-suggest="${CM.esc(p.id)}">
        <span class="cart-suggest-photo">${CM.image(p)}</span><strong>${CM.esc(p.name)}</strong><span>${CM.money(p.price)}</span><b aria-hidden="true">+</b></button>`).join('');
}

document.addEventListener('click', e => {
    const more = e.target.closest('[data-suggest]'); if (more) { CM.addToCart(more.dataset.suggest); renderCart(); return; }
    const inc = e.target.closest('[data-inc]'); if (inc) { CM.changeCart(inc.dataset.inc, 1); renderCart(); return; }
    const dec = e.target.closest('[data-dec]'); if (dec) { CM.changeCart(dec.dataset.dec, -1); renderCart(); return; }
    const rm = e.target.closest('[data-remove]'); if (rm) { CM.removeFromCart(rm.dataset.remove); renderCart(); return; }
});

document.getElementById('checkoutStart').addEventListener('click', () => {
    if (!CM.cartRows().length || CM.blockedRows().length) return;
    window.location.href = window.TishMenuData.cart.checkoutUrl;
});

// "Order again": the address is cleaned first, so refreshing the page does not repeat it.
const again = window.TishMenuData.cart.again;
if (again) {
    const address = new URL(window.location.href);
    address.searchParams.delete('again');
    window.history.replaceState(null, '', address);
    const english = document.documentElement.lang.startsWith('en');
    const { added, missed } = CM.orderAgain(again);
    const box = document.getElementById('cartAgain');
    box.hidden = false;
    // The same dish ordered twice is told once.
    const rows = missed.filter((row, i) => missed.findIndex(other => other.name === row.name && other.reason === row.reason) === i);
    box.classList.toggle('is-missing', !added);
    box.innerHTML = `<header><i class="fa-solid ${added ? 'fa-check' : 'fa-clock'}" aria-hidden="true"></i><strong>${added
        ? (english ? 'Your earlier order is in the basket, at today\u2019s prices.' : 'أعدنا طلبك السابق إلى السلة بأسعار اليوم.')
        : (english ? 'Nothing from that order can be ordered right now.' : 'أصناف طلبك السابق غير متوفرة الآن.')}</strong>
        <button type="button" data-close-again aria-label="${english ? 'Close' : 'إغلاق'}">×</button></header>`
        + (rows.length && added ? `<p>${english ? 'Not added:' : 'أصناف لم تُضف:'}</p>` : '')
        + (rows.length ? `<ul>${rows.map(row => {
            const p = row.id === null ? null : CM.product(row.id);
            // What the customer can do about it: when it is back, or its new options.
            const why = row.reason || !p
                ? `<small>${CM.esc(p ? CM.stateLabel(p) : (english ? 'No longer on the menu' : 'لم يعد متوفرًا في المنيو'))}</small>`
                : `<a href="${CM.esc(window.TishMenuData.cart.productUrl.replace(/0$/, row.id))}">${english ? 'Its options changed, choose again' : 'تغيّرت خياراته، اختره من جديد'}</a>`;
            return `<li><span class="cart-again-photo">${p ? CM.image(p) : ''}</span><div><b>${CM.esc(row.name)}</b>${why}</div></li>`;
        }).join('')}</ul>` : '');
    box.querySelector('[data-close-again]').addEventListener('click', () => { box.hidden = true; });
}

renderCart();
// A meal time that starts or ends while the page is open changes the basket at once.
const blockedNow = () => CM.blockedRows().map(row => row.key + CM.blockedReason(CM.product(row.product_id))).join('|');
let blockedShown = blockedNow();
setInterval(() => {
    const blocked = blockedNow();
    if (blocked !== blockedShown) {
        blockedShown = blocked;
        renderCart();
    }
}, 1000);
