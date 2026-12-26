const CM=window.CustomerMenu;document.addEventListener("tish:availability-changed",()=>renderCart());function renderCart(){const e=CM.cartRows();document.getElementById("cartItems").innerHTML=e.length?e.map(t=>{const a=(t.modifiers||[]).length?t.modifiers.map(n=>`${n.name}${n.quantity>1?" ×"+n.quantity:""}`).join("، "):"",s=[t.variant_name,a].filter(Boolean).join(" — "),c=CM.blockedReason(CM.product(t.product_id));return`
          <article class="cart-row" aria-label="صنف في سلة الطلب">
            <span class="tish-cart-row-index" aria-hidden="true"></span>
            <div class="cart-thumb">${t.image?`<img src="${CM.esc(t.image)}" data-fallback="${CM.esc(t.original_image&&t.original_image!==t.image?t.original_image:"")}" alt="" onerror="if(this.dataset.fallback){const f=this.dataset.fallback;this.dataset.fallback='';this.src=f;}else{this.style.display='none';}">`:""}</div>
            <div class="row-copy">
              <strong>${CM.esc(t.name.split(" - ")[0])}</strong>
              ${s?`<span style="display:block;font-size:.74rem;color:var(--muted)">${CM.esc(s)}</span>`:""}
              ${c?`<span style="display:block;color:#a91f17;font-weight:800">${CM.esc(c)}</span>`:""}
              <small class="tish-cart-line-price">${CM.money(t.price*t.quantity)}</small>
            </div>
            <div class="row-actions">
              <button type="button" data-dec="${CM.esc(t.key)}" aria-label="تقليل كمية ${CM.esc(t.name)}">−</button>
              <b>${t.quantity}</b>
              <button type="button" data-inc="${CM.esc(t.key)}" aria-label="زيادة كمية ${CM.esc(t.name)}">+</button>
              <button type="button" data-remove="${CM.esc(t.key)}" aria-label="حذف ${CM.esc(t.name)}"><i class="fa-solid fa-trash"></i></button>
            </div>
          </article>`}).join(""):`<section class="tish-cart-empty-paper" aria-label="السلة فارغة">
          <div class="tish-cart-bag-art" aria-hidden="true">
            <img class="tish-cart-bag-illustration" src="/assets/tish-paper/decor/kraft-cart-bag.webp" width="274" height="336" alt="" loading="eager">
            <span class="tish-cart-spark spark-one"></span><span class="tish-cart-spark spark-two"></span>
          </div>
          <h2 class="tish-cart-empty-title">السلة فارغة.</h2>
          <a class="tish-cart-browse" href="${window.TishMenuData.cart.productsUrl}">تصفح المنيو</a>
        </section>`,document.getElementById("cartItemsHeading").hidden=!e.length,document.getElementById("itemCount").textContent=e.reduce((t,a)=>t+Number(a.quantity),0),document.getElementById("cartTotal").textContent=CM.money(CM.cartTotal()),document.getElementById("checkoutStart").disabled=!e.length||CM.blockedRows().length>0}document.addEventListener("click",e=>{const t=e.target.closest("[data-inc]");if(t){CM.changeCart(t.dataset.inc,1),renderCart();return}const a=e.target.closest("[data-dec]");if(a){CM.changeCart(a.dataset.dec,-1),renderCart();return}const s=e.target.closest("[data-remove]");if(s){CM.removeFromCart(s.dataset.remove),renderCart();return}}),document.getElementById("checkoutStart").addEventListener("click",()=>{!CM.cartRows().length||CM.blockedRows().length||(window.location.href=window.TishMenuData.cart.checkoutUrl)}),renderCart();const blockedNow=()=>CM.blockedRows().map(e=>e.key+CM.blockedReason(CM.product(e.product_id))).join("|");let blockedShown=blockedNow();setInterval(()=>{const e=blockedNow();e!==blockedShown&&(blockedShown=e,renderCart())},1e3);
