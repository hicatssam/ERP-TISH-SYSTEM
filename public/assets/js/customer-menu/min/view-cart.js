const CM=window.CustomerMenu;document.addEventListener("tish:availability-changed",()=>renderCart());function renderCart(){const a=CM.cartRows();document.getElementById("cartItems").innerHTML=a.length?a.map(t=>{const e=(t.modifiers||[]).length?t.modifiers.map(i=>`${i.name}${i.quantity>1?" ×"+i.quantity:""}`).join("، "):"",s=[t.variant_name,e].filter(Boolean).join(" — ");return`
          <article class="cart-row" aria-label="صنف في سلة الطلب">
            <span class="tish-cart-row-index" aria-hidden="true"></span>
            <div class="cart-thumb">${t.image?`<img src="${CM.esc(t.image)}" data-fallback="${CM.esc(t.original_image&&t.original_image!==t.image?t.original_image:"")}" alt="" onerror="if(this.dataset.fallback){const f=this.dataset.fallback;this.dataset.fallback='';this.src=f;}else{this.style.display='none';}">`:""}</div>
            <div class="row-copy">
              <strong>${CM.esc(t.name.split(" - ")[0])}</strong>
              ${s?`<span style="display:block;font-size:.74rem;color:var(--muted)">${CM.esc(s)}</span>`:""}
              ${CM.mealUnavailable(CM.product(t.product_id))?'<span style="display:block;color:#a91f17;font-weight:800">الوجبة خارج وقت الطلب — احذف الصنف للمتابعة</span>':""}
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
        </section>`,document.getElementById("cartItemsHeading").hidden=!a.length,document.getElementById("itemCount").textContent=a.reduce((t,e)=>t+Number(e.quantity),0),document.getElementById("cartTotal").textContent=CM.money(CM.cartTotal()),document.getElementById("checkoutStart").disabled=!a.length||CM.expiredMealRows().length>0}document.addEventListener("click",a=>{const t=a.target.closest("[data-inc]");if(t){CM.changeCart(t.dataset.inc,1),renderCart();return}const e=a.target.closest("[data-dec]");if(e){CM.changeCart(e.dataset.dec,-1),renderCart();return}const s=a.target.closest("[data-remove]");if(s){CM.removeFromCart(s.dataset.remove),renderCart();return}}),document.getElementById("checkoutStart").addEventListener("click",()=>{!CM.cartRows().length||CM.expiredMealRows().length||(window.location.href=window.TishMenuData.cart.checkoutUrl)}),renderCart(),setInterval(()=>{const a=CM.expiredMealRows().map(t=>t.key).join("|");a!==window.tishCartMealExpiry&&(window.tishCartMealExpiry=a,renderCart())},1e3);
