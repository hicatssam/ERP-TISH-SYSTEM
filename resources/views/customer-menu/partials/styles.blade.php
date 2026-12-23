{{--
    Shared stylesheet for every public customer-menu page — light, card-based
    layout (pill category filters, rounded product cards, flat bottom nav).

    Every color comes from $theme (admin → Customer menu branding settings),
    never hard-coded, so switching the brand's primary/accent color updates
    every one of these pages instantly.
--}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Tajawal:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{
 --primary:{{ $theme['primary'] ?? '#C40035' }};
 --accent:{{ $theme['accent'] ?? '#FFCF25' }};
 --bg:{{ $theme['background'] ?? '#F7F2E8' }};
 --surface:{{ $theme['surface'] ?? '#FFFFFF' }};
 --text:{{ $theme['text'] ?? '#17130F' }};
 --muted:{{ $theme['muted'] ?? '#8A8177' }};
 --radius:{{ $theme['radius'] ?? 22 }}px;
 --line:{{ $theme['border'] ?? 'color-mix(in srgb, var(--text) 9%, transparent)' }};
 --shadow:0 14px 34px color-mix(in srgb, var(--text) 8%, transparent);
 --safe-bottom:env(safe-area-inset-bottom,0px);
 --on-primary:{{ $theme['on_primary'] ?? '#FFFFFF' }};
}
*{box-sizing:border-box}
html,body{margin:0;min-height:100%;font-family:{{ $theme['font_family'] ?? 'Tajawal' }},Tajawal,sans-serif;background:var(--bg);color:var(--text)}
body{overflow-x:hidden}
button,input,select,textarea{font:inherit}
button{cursor:pointer}
img{display:block;max-width:100%}
a{color:inherit;text-decoration:none}
[hidden]{display:none!important}

.app{width:100%;min-height:100vh}
.shell{width:min(560px,calc(100% - 28px));margin:auto}

/* ---------- headers ---------- */
.greet-head{padding:22px 0 6px}
.greet-head .hello{margin:0;font-size:1.5rem;font-weight:800}
.greet-head p{margin:4px 0 0;color:var(--muted);font-size:.9rem}
.greet-head .brandline{display:flex;align-items:center;gap:10px;margin-bottom:10px}
.greet-head .brandline img{width:34px;height:34px;border-radius:10px;object-fit:cover}
.greet-head .brandline .fallback{width:34px;height:34px;border-radius:10px;background:var(--primary);color:var(--on-primary);display:grid;place-items:center;font-weight:900}
.greet-head .brandline b{font-size:.86rem;color:var(--muted);font-weight:700}
.head-actions{margin-inline-start:auto;display:flex;gap:8px}
.icon-btn{width:42px;height:42px;border:1px solid var(--line);border-radius:14px;background:var(--surface);color:var(--text);position:relative;flex-shrink:0}
.badge{position:absolute;top:-5px;left:-5px;min-width:18px;height:18px;padding:0 4px;border-radius:20px;background:var(--primary);color:var(--on-primary);font-size:10px;font-weight:900;display:grid;place-items:center}

.page-head{display:flex;align-items:center;gap:14px;padding:20px 0 6px}
.page-head h1{margin:0;font-size:1.3rem}
.page-head p{margin:2px 0 0;color:var(--muted);font-size:.82rem}
.page-back{width:40px;height:40px;flex-shrink:0;display:grid;place-items:center;border-radius:13px;background:var(--surface);border:1px solid var(--line);color:var(--text);font-size:16px}

/* ---------- promo card ---------- */
.promo-card{
 margin:14px 0 6px;border-radius:var(--radius);padding:20px;position:relative;overflow:hidden;
 background:linear-gradient(120deg, color-mix(in srgb, var(--accent) 85%, white), var(--accent));
 color:color-mix(in srgb, var(--text) 92%, black);
}
.promo-card .tag{display:inline-block;background:color-mix(in srgb, var(--text) 88%, transparent);color:#fff;font-weight:900;font-size:1.3rem;padding:4px 10px;border-radius:10px;margin-bottom:8px}
.promo-card h3{margin:0 0 4px;font-size:1.05rem}
.promo-card p{margin:0;font-size:.82rem;opacity:.85}
.promo-card i.fa-bowl-food{position:absolute;left:14px;bottom:10px;font-size:3rem;opacity:.18}

/* ---------- pill categories ---------- */
.categories{display:flex;gap:10px;overflow:auto;padding:14px 0 6px;scrollbar-width:none}
.categories::-webkit-scrollbar{display:none}
.cat{flex:0 0 auto;border:1px solid var(--line);background:var(--surface);border-radius:16px;padding:9px 14px;color:var(--muted);font-weight:700;font-size:.82rem;display:flex;flex-direction:column;align-items:center;gap:6px;min-width:64px}
.cat img{width:34px;height:34px;border-radius:50%;object-fit:cover}
.cat.active{background:var(--primary);color:var(--on-primary);border-color:var(--primary)}

/* ---------- search + filter ---------- */
.tools{display:flex;gap:10px;align-items:center;margin:6px 0 4px}
.search{position:relative;flex:1}
.search i{position:absolute;right:15px;top:50%;transform:translateY(-50%);color:var(--muted)}
.search input{width:100%;height:48px;border:1px solid var(--line);border-radius:15px;background:var(--surface);padding:0 42px 0 14px;outline:none}
.search input:focus{border-color:var(--primary);box-shadow:0 0 0 3px color-mix(in srgb, var(--primary) 14%, transparent)}
.filter-square{width:48px;height:48px;flex-shrink:0;border:1px solid var(--line);border-radius:15px;background:var(--surface);color:var(--text)}
.filter-square.has-filters{background:var(--primary);border-color:var(--primary);color:var(--on-primary)}

/* ---------- section header ---------- */
.section-title{display:flex;align-items:end;justify-content:space-between;margin:16px 0 12px}
.section-title h2{margin:0;font-size:1.1rem;font-weight:800}
.section-title button,.section-title a{border:0;background:transparent;color:var(--primary);font-weight:800;font-size:.85rem}

/* ---------- dine-in table picker: small colored availability cards ---------- */
.table-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(78px,1fr));gap:9px;margin-top:6px}
.table-card{
 border:1.5px solid var(--line);background:var(--surface);border-radius:14px;padding:10px 6px;text-align:center;
 display:flex;flex-direction:column;align-items:center;gap:5px;font-weight:800;color:var(--text);
}
.table-card .dot{width:9px;height:9px;border-radius:50%}
.table-card .dot.available{background:#22a35c}
.table-card .dot.occupied{background:#d64545}
.table-card small{font-size:.68rem;font-weight:700;color:var(--muted)}
.table-card.occupied{opacity:.55;cursor:not-allowed;border-style:dashed}
.table-card.occupied small{color:#b3453f}
.table-card.available small{color:#1f8a4f}
.table-card.selected{border-color:var(--primary);background:color-mix(in srgb, var(--primary) 8%, var(--surface));box-shadow:0 0 0 2px color-mix(in srgb, var(--primary) 18%, transparent)}
.table-card:disabled{background:var(--bg)}
.table-legend{display:flex;gap:16px;margin:8px 0 2px;font-size:.76rem;color:var(--muted)}
.table-legend span{display:inline-flex;align-items:center;gap:6px}
.table-legend .dot{width:9px;height:9px;border-radius:50%}

/* ---------- payment method logos + upload field ---------- */
.payment-card .p-icon img{width:100%;height:100%;object-fit:contain;border-radius:10px}
.upload-field{border:1.5px dashed var(--line);border-radius:14px;padding:14px;text-align:center;background:var(--surface);cursor:pointer;display:block}
.upload-field i{font-size:1.3rem;color:var(--primary);display:block;margin-bottom:6px}
.upload-field span{font-size:.82rem;color:var(--muted);display:block}
.upload-field input[type=file]{display:none}
.upload-preview{margin-top:10px;display:flex;align-items:center;gap:10px;font-size:.82rem;color:var(--text)}
.upload-preview img{width:44px;height:44px;object-fit:cover;border-radius:10px;border:1px solid var(--line)}
.required-star{color:#d64545}

/* ---------- product grid ---------- */
.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.product{
 min-width:0;height:100%;position:relative;overflow:hidden;
 display:flex;flex-direction:column;background:var(--surface);
 border:1px solid color-mix(in srgb,var(--text) 8%,transparent);
 border-radius:var(--radius);box-shadow:0 8px 24px color-mix(in srgb,var(--text) 7%,transparent);
 transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease;
}
.product:active{transform:scale(.985)}
.product-media{
 display:block;height:auto;aspect-ratio:4/3;position:relative;overflow:hidden;
 background:color-mix(in srgb,var(--accent) 10%,var(--bg));
}
.product-media img{width:100%;height:100%;object-fit:cover;padding:0;background:var(--bg);transition:transform .28s ease}
.product:hover .product-media img{transform:scale(1.025)}
.product-placeholder{width:100%;height:100%;display:grid;place-items:center;font-size:1.6rem;font-weight:900;color:color-mix(in srgb,var(--primary) 60%,var(--muted))}
.fav{
 position:absolute;z-index:4;top:10px;left:10px;width:36px;height:36px;
 display:grid;place-items:center;border:1px solid rgba(255,255,255,.72);border-radius:12px;
 background:rgba(255,255,255,.94);color:var(--text);box-shadow:0 5px 16px rgba(0,0,0,.13);
 font-size:.9rem;backdrop-filter:blur(8px);
}
.fav.active{color:var(--primary);border-color:color-mix(in srgb,var(--primary) 24%,white)}
.product-status{
 position:absolute;z-index:3;top:10px;right:10px;display:inline-flex;align-items:center;gap:6px;
 max-width:calc(100% - 58px);padding:6px 9px;border-radius:999px;
 background:rgba(244,255,247,.94);color:#177245;box-shadow:0 5px 16px rgba(0,0,0,.1);
 font-size:.65rem;font-weight:900;backdrop-filter:blur(8px);
}
.product-status::before{content:"";width:7px;height:7px;border-radius:50%;background:#22a35c;flex:0 0 auto}
.product-status.is-unavailable{background:rgba(255,246,245,.96);color:#b42318}
.product-status.is-unavailable::before{background:#d64545}
.product-body{display:flex;flex:1;flex-direction:column;padding:11px 12px 12px}
.product-copy{display:block;min-width:0}
.sold-out{display:inline-block;margin:0 0 5px;padding:3px 7px;border-radius:999px;background:color-mix(in srgb,#d64545 10%,transparent);color:#b42318;font-size:.65rem;font-weight:900}
.product h3{
 display:-webkit-box;overflow:hidden;-webkit-box-orient:vertical;-webkit-line-clamp:2;
 margin:0;font-size:.92rem;line-height:1.45;font-weight:900;min-height:2.65em;
}
.product-desc{
 display:-webkit-box;overflow:hidden;-webkit-box-orient:vertical;-webkit-line-clamp:2;
 min-height:2.65em;margin:5px 0 10px;color:var(--muted);font-size:.7rem;line-height:1.45;
}
.product-rating{font-size:.72rem;color:var(--muted);margin:2px 0 6px}
.product-rating i{color:#f0b429}
.product-foot{display:grid;gap:8px;margin-top:auto}
.product-price-row{display:flex;align-items:center;justify-content:space-between;gap:8px;min-height:24px}
.price{font-weight:900;color:var(--primary);font-size:.95rem;white-space:nowrap}
.details{
 width:100%;min-height:39px;display:inline-flex;align-items:center;justify-content:center;gap:7px;
 border:0;background:var(--primary);color:var(--on-primary);border-radius:11px;
 padding:8px 10px;font-weight:900;font-size:.75rem;white-space:nowrap;
 box-shadow:0 6px 16px color-mix(in srgb,var(--primary) 20%,transparent);
}
.details:disabled{cursor:not-allowed;opacity:.5;box-shadow:none}
.empty{grid-column:1/-1;text-align:center;padding:50px 20px;color:var(--muted);background:var(--surface);border-radius:var(--radius);border:1px dashed var(--line)}

/* ---------- filter sheet ---------- */
.filter-sheet-overlay{position:fixed;inset:0;background:rgba(10,8,6,.5);z-index:150;display:none;align-items:flex-end;justify-content:center}
.filter-sheet-overlay.open{display:flex}
.filter-sheet{width:min(560px,100%);max-height:85dvh;overflow:auto;background:var(--surface);border-radius:24px 24px 0 0;padding:20px 20px calc(20px + var(--safe-bottom))}
.filter-sheet-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}
.filter-sheet-head h2{margin:0;font-size:1.1rem}
.filter-sheet-head button{border:0;background:transparent;color:var(--primary);font-weight:800;font-size:.85rem}
.filter-sheet .close-btn{width:36px;height:36px;border-radius:50%;background:var(--bg);border:0;color:var(--text)}
.filter-group{margin-bottom:18px}
.filter-group h4{margin:0 0 10px;font-size:.86rem;color:var(--muted)}
.chip-row{display:flex;flex-wrap:wrap;gap:8px}
.chip{border:1px solid var(--line);background:var(--surface);border-radius:999px;padding:9px 15px;font-weight:700;font-size:.82rem;color:var(--text)}
.chip.active{background:var(--primary);color:var(--on-primary);border-color:var(--primary)}
.filter-apply{width:100%;border:0;border-radius:15px;background:var(--primary);color:var(--on-primary);padding:14px;font-weight:900}

/* ---------- product detail ---------- */
.detail-media{height:280px;border-radius:var(--radius);background:color-mix(in srgb, var(--accent) 22%, var(--bg));position:relative;overflow:hidden;margin-top:8px}
.detail-media img{width:100%;height:100%;object-fit:contain;padding:14px}
.detail-media .fav{top:14px;left:14px;width:40px;height:40px;font-size:1rem}
.detail-body{padding:18px 0}
.detail-body h1,.detail-body h2{margin:0 0 6px;font-size:1.3rem}
.detail-description{color:var(--muted);line-height:1.75;white-space:pre-line;font-size:.9rem}
.detail-meta{display:flex;justify-content:space-between;align-items:center;margin-top:16px;padding-top:16px;border-top:1px solid var(--line)}
.detail-price{font-size:1.25rem;font-weight:900;color:var(--primary)}
.qty{display:flex;align-items:center;gap:12px}
.qty button{width:36px;height:36px;border-radius:11px;border:1px solid var(--line);background:var(--surface);font-size:1.1rem}
.qty strong{min-width:22px;text-align:center}
.add-detail{width:100%;border:0;border-radius:15px;background:var(--primary);color:var(--on-primary);padding:14px;font-weight:900;font-size:.95rem;margin-top:16px}
.add-detail:disabled{opacity:.5;cursor:not-allowed}
.detail-cart-link{width:100%;border:0;background:transparent;color:var(--muted);padding:10px;font-weight:800;font-size:.85rem}
.detail-cart-link span{display:inline-grid;place-items:center;min-width:20px;height:20px;padding:0 5px;border-radius:999px;background:var(--primary);color:var(--on-primary);margin-inline-start:5px;font-size:.72rem}
.related-row{display:flex;gap:12px;overflow:auto;padding:4px 0 10px;scrollbar-width:none}
.related-row::-webkit-scrollbar{display:none}
.related-row .product{flex:0 0 130px}

/* ---------- variant + modifier picker (product page) ---------- */
.picker-group{margin:18px 0}
.picker-group-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px}
.picker-group-head h4{margin:0;font-size:.92rem;font-weight:800}
.picker-group-head small{color:var(--muted);font-size:.74rem}
.picker-required{color:#d64545;font-size:.7rem;font-weight:800;background:color-mix(in srgb, #d64545 10%, transparent);padding:2px 8px;border-radius:8px}
.option-row{
 display:flex;align-items:center;gap:12px;border:1.5px solid var(--line);border-radius:14px;padding:12px 14px;margin-bottom:8px;background:var(--surface);cursor:pointer;
}
.option-row.selected{border-color:var(--primary);background:color-mix(in srgb, var(--primary) 6%, var(--surface))}
.option-row .mark{width:20px;height:20px;border:2px solid var(--line);flex-shrink:0;display:flex;align-items:center;justify-content:center}
.option-row .mark.round{border-radius:50%}
.option-row .mark.square{border-radius:6px}
.option-row.selected .mark{border-color:var(--primary)}
.option-row.selected .mark.round::after{content:"";width:10px;height:10px;border-radius:50%;background:var(--primary)}
.option-row.selected .mark.square::after{content:"\f00c";font-family:"Font Awesome 6 Free";font-weight:900;font-size:.6rem;color:var(--primary)}
.option-row .opt-copy{flex:1;font-weight:700;font-size:.88rem}
.option-row .opt-price{font-size:.8rem;color:var(--muted);font-weight:700}
.option-row .opt-price.has-cost{color:var(--primary)}
.modifier-qty{display:flex;align-items:center;gap:8px;margin-inline-start:10px}
.modifier-qty button{width:26px;height:26px;border-radius:8px;border:1px solid var(--line);background:var(--bg);font-size:.9rem}
.modifier-qty span{min-width:16px;text-align:center;font-size:.82rem;font-weight:800}
.picker-error{font-size:.76rem;color:#d64545;margin-top:4px}
.cart-row,.fav-row{display:grid;grid-template-columns:58px 1fr auto;gap:12px;align-items:center;padding:13px 0;border-bottom:1px solid var(--line)}
.cart-thumb,.fav-thumb{width:58px;height:58px;border-radius:15px;background:color-mix(in srgb, var(--accent) 22%, var(--bg));overflow:hidden}
.cart-thumb img,.fav-thumb img{width:100%;height:100%;object-fit:contain;padding:4px}
.row-copy strong{display:block;font-size:.9rem}
.row-copy small{color:var(--primary);font-weight:800;font-size:.82rem}
.row-actions{display:flex;align-items:center;gap:6px}
.row-actions button,.row-actions a{border:1px solid var(--line);background:var(--surface);border-radius:9px;min-width:30px;height:30px;display:inline-flex;align-items:center;justify-content:center;color:var(--text);font-size:.8rem}

/* ---------- cart summary ---------- */
.order-summary{background:var(--surface);border:1px solid var(--line);border-radius:var(--radius);padding:16px;margin:16px 0}
.eta-banner{display:flex;align-items:center;gap:10px;background:color-mix(in srgb, var(--accent) 16%, var(--surface));color:var(--primary);border-radius:14px;padding:12px 14px;margin:14px 0 0;font-weight:700;font-size:.86rem}
.eta-banner i{font-size:1rem}
.summary-row{display:flex;justify-content:space-between;font-size:.88rem;color:var(--muted);padding:5px 0}
.cart-total{display:flex;justify-content:space-between;font-size:1.1rem;font-weight:900;padding:14px 0 4px;border-top:1px solid var(--line);margin-top:6px}
.cart-note{font-size:.76rem;color:var(--muted);margin:2px 0 14px}
.checkout-start{width:100%;border:0;border-radius:15px;background:var(--primary);color:var(--on-primary);padding:14px;font-weight:900}
.checkout-start:disabled{opacity:.5}

/* ---------- checkout form ---------- */
.checkout-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.checkout-grid label{font-size:.82rem;font-weight:700;color:var(--muted)}
.checkout-grid input,.checkout-grid select,.checkout-grid textarea{display:block;width:100%;margin-top:6px;border:1px solid var(--line);border-radius:13px;background:var(--surface);padding:11px;outline:none;color:var(--text)}
.checkout-grid textarea{min-height:80px;resize:vertical}
.full{grid-column:1/-1}
.checkout-grid h3{margin:20px 0 4px;font-size:.95rem}

/* payment method cards, radio style */
.payment-methods{display:grid;gap:10px;margin:10px 0}
.payment-card{border:1px solid var(--line);background:var(--surface);border-radius:16px;padding:13px 14px;display:flex;align-items:center;gap:12px;text-align:right;width:100%}
.payment-card .radio{width:20px;height:20px;border-radius:50%;border:2px solid var(--line);flex-shrink:0;position:relative}
.payment-card.active .radio{border-color:var(--primary)}
.payment-card.active .radio::after{content:"";position:absolute;inset:3px;border-radius:50%;background:var(--primary)}
.payment-card .p-icon{width:38px;height:38px;border-radius:10px;background:color-mix(in srgb, var(--primary) 10%, transparent);color:var(--primary);display:grid;place-items:center;flex-shrink:0}
.payment-card .p-copy{flex:1;min-width:0}
.payment-card .p-copy strong{display:block;font-size:.88rem}
.payment-card .p-copy small{color:var(--muted);font-size:.75rem}
.payment-card.active{border-color:var(--primary);box-shadow:0 0 0 2px color-mix(in srgb, var(--primary) 14%, transparent)}

.error{color:#b3261e;font-size:.85rem;margin:8px 0}
.submit-order{width:100%;border:0;border-radius:15px;background:var(--primary);color:var(--on-primary);padding:14px;font-weight:900;margin-top:14px}
.submit-order:disabled{opacity:.6}

.orders-list{display:grid;gap:10px}
.order-card{border:1px solid var(--line);border-radius:16px;padding:14px;background:var(--surface)}
.order-card a{color:var(--primary);font-weight:800}

/* Mobile cart summary, kept above the existing bottom navigation. */
.cm-sticky-cart{display:none;align-items:center;gap:10px;padding:10px 12px;border:1px solid color-mix(in srgb,var(--on-primary) 16%,transparent);border-radius:17px;background:var(--primary);color:var(--on-primary);text-align:start;text-decoration:none;box-shadow:0 12px 30px color-mix(in srgb,var(--primary) 28%,transparent)}
.cm-sticky-cart-icon{width:38px;height:38px;display:grid;place-items:center;border-radius:12px;background:color-mix(in srgb,var(--on-primary) 16%,transparent);font-size:1.05rem}
.cm-sticky-cart-copy{display:grid;min-width:0;gap:2px}
.cm-sticky-cart-copy strong{font-size:.88rem}
.cm-sticky-cart-copy small{font-size:.71rem;opacity:.84}
.cm-sticky-cart-total{white-space:nowrap;font-size:.92rem}
.cm-sticky-cart-cta{display:flex;align-items:center;gap:6px;white-space:nowrap;border-radius:11px;padding:9px 11px;background:color-mix(in srgb,var(--on-primary) 16%,transparent);font-size:.76rem;font-weight:900}
.cm-sticky-cart:focus-visible{outline:3px solid var(--accent);outline-offset:2px}
.cm-sticky-cart:active{transform:scale(.985)}
.cm-sticky-cart:not([hidden]){animation:cmStickyCartIn .28s cubic-bezier(.2,.75,.2,1) both}
@keyframes cmStickyCartIn{from{opacity:0;transform:translateY(12px) scale(.98)}to{opacity:1;transform:none}}
.cm-sticky-cart.cm-cart-pulse:not([hidden]){animation:cmCartPulse .42s cubic-bezier(.2,.75,.2,1)}
@keyframes cmCartPulse{0%,100%{transform:scale(1)}45%{transform:scale(1.025)}}
@media(max-width:560px){
 .cm-sticky-cart:not([hidden]){position:fixed;z-index:101;left:12px;right:12px;bottom:calc(84px + var(--safe-bottom));display:grid;grid-template-columns:38px minmax(0,1fr) auto auto;gap:9px}
 .menu-area.cm-has-sticky-cart,.reference-home .menu-area.cm-has-sticky-cart{padding-bottom:calc(170px + var(--safe-bottom))!important}
 body.cm-has-sticky-cart .toast{bottom:calc(150px + var(--safe-bottom))}
 body.cm-has-sticky-cart .pwa-install-btn{bottom:calc(154px + var(--safe-bottom))}
}
@media(min-width:561px){.cm-sticky-cart{display:none!important}}
/* ---------- bottom nav (flat) ---------- */
.bottom-nav{display:none}
.toast{position:fixed;z-index:1500;bottom:96px;left:50%;transform:translate(-50%,20px);background:var(--text);color:#fff;padding:10px 16px;border-radius:999px;opacity:0;pointer-events:none;transition:.25s;font-size:.85rem}
.toast.show{opacity:1;transform:translate(-50%,0)}

/* ---------- PWA install button + iOS instructions sheet ---------- */
.pwa-install-btn{
 position:fixed;left:16px;bottom:calc(80px + var(--safe-bottom));z-index:90;
 display:flex;align-items:center;gap:8px;border:0;border-radius:999px;
 background:var(--primary);color:var(--on-primary);padding:11px 16px;
 font-weight:800;font-size:.8rem;box-shadow:0 10px 24px color-mix(in srgb, var(--primary) 40%, transparent);
}
.pwa-install-btn[hidden],.pwa-ios-sheet[hidden]{display:none!important}
.pwa-install-btn i{font-size:.9rem}
@media(min-width:560px){ .pwa-install-btn{ bottom:20px; } }

.pwa-ios-sheet{position:fixed;inset:0;background:rgba(10,8,6,.5);z-index:200;display:none;align-items:flex-end;justify-content:center}
.pwa-ios-sheet.open{display:flex}
.pwa-ios-card{width:min(420px,100%);background:var(--surface);border-radius:20px 20px 0 0;padding:22px;position:relative}
.pwa-ios-close{position:absolute;top:14px;left:14px;width:32px;height:32px;border-radius:50%;background:var(--bg);border:0;color:var(--text)}
.pwa-ios-card h3{margin:0 0 12px;font-size:1rem}
.pwa-ios-card ol{margin:0;padding-inline-start:20px;display:flex;flex-direction:column;gap:8px;font-size:.86rem;color:var(--muted)}
@media(min-width:560px){ .pwa-ios-card{border-radius:20px;margin-bottom:20px} }

.menu-area{padding-bottom:100px}

@media(min-width:560px){ .grid{grid-template-columns:repeat(3,minmax(0,1fr))} }

@media(max-width:560px){
 .bottom-nav{
  position:fixed;z-index:100;bottom:0;right:0;left:0;height:calc(76px + var(--safe-bottom));
  padding:7px 6px var(--safe-bottom);background:color-mix(in srgb,var(--surface) 96%,transparent);
  border-top:1px solid var(--line);box-shadow:0 -9px 30px rgba(25,18,20,.07);
  -webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px);
  display:grid;grid-template-columns:repeat(5,1fr);align-items:center;
 }
 .nav-btn{height:61px;border:0;background:transparent;color:var(--muted);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;font-size:11px;font-weight:800;position:relative}
 .nav-btn i{font-size:20px;transition:transform .2s ease}
 .nav-btn.active{color:var(--primary)}
 .nav-btn.active i{transform:translateY(-2px);font-size:22px}
 .nav-badge{position:absolute;top:0;left:50%;margin-left:9px;min-width:19px;height:19px;border:2px solid var(--surface);border-radius:12px;background:var(--primary);color:#fff;font-size:9px;font-weight:900;display:grid;place-items:center;padding:0 3px}
}

/* Subtle background brand watermark. Only the logo configured in settings is used. */
.cm-brand-watermark{
 position:fixed;inset:0;z-index:40;display:grid;place-items:center;
 pointer-events:none;overflow:hidden;isolation:isolate;
}
.cm-brand-watermark img{
 display:block;width:clamp(220px,52vw,340px);height:auto;max-height:52vh;
 object-fit:contain;opacity:.08;
 animation:cmWatermarkDrift 16s ease-in-out infinite;
 will-change:transform;
}
@keyframes cmWatermarkDrift{
 0%,100%{transform:translate3d(0,0,0) scale(1)}
 50%{transform:translate3d(0,-13px,0) scale(1.035)}
}
/* The image overlays opaque menu-area backgrounds at only 8% opacity. */
body.crisp-customer-menu > .app{position:relative;z-index:1}
@media(prefers-reduced-motion:reduce){
 .cm-brand-watermark img{animation:none!important;will-change:auto}
 .cm-sticky-cart:not([hidden]),.cm-cart-pulse{animation:none!important;transition:none!important}
}

body.tish-paper .page-head .tish-paper-sublogo{
 background:none!important;padding:0;
}
body.tish-paper .page-head .tish-paper-sublogo img{
 width:100%;height:100%;border-radius:50%;
}
</style>

<style>
/* Customer menu language control; respects the document's direction. */
.cm-language-switch {
 appearance:none; display:inline-flex; align-items:center; justify-content:center;
 flex-shrink:0; padding:7px 11px; min-height:36px;
 color:var(--text,#212529); background:var(--surface,#fff);
 border:1px solid var(--line,#d8dce4); border-radius:999px;
 font:700 12px/1.2 Cairo,Tajawal,Arial,sans-serif;
 cursor:pointer; white-space:nowrap; box-shadow:0 2px 9px rgba(0,0,0,.07);
}
.cm-language-switch:focus-visible{outline:3px solid var(--primary,#b07b20);outline-offset:3px}
.cm-language-switch:hover{border-color:var(--primary,#b07b20)}
.reference-actions .cm-language-switch { margin-inline-start:3px; }
.page-head .cm-language-switch { margin-inline-start:8px; }
.cm-language-floating {position:fixed;top:calc(12px + env(safe-area-inset-top,0px));inset-inline-end:12px;z-index:210}
[dir="ltr"] .crisp-customer-menu .page-head,
[dir="ltr"] .crisp-customer-menu .reference-header-row,
[dir="ltr"] .crisp-customer-menu .bottom-nav { direction:ltr; }
[dir="ltr"] .crisp-customer-menu .page-back i { transform:scaleX(-1); }
@media (max-width:420px){.cm-language-switch {padding:6px 9px;font-size:11px}}
</style>
<script src="{{ asset('assets/js/customer-menu/i18n.js') }}?v=1795860871"></script>

<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/client-identity.css') }}?v=3">

{{-- The last layer deliberately applies after the shared legacy/identity skins. --}}
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-circular-ui.css') }}?v=12">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-paper-v2.css') }}?v=2">
<style id="tish-product-card-client-theme">
/* TISH paper uses the same signature red for interactive accents. */
body.tish-paper {
    --primary: var(--tish-paper-red);
    --tish-card-primary: var(--tish-paper-red);
    --tish-card-on-primary: {{ $theme['on_primary'] ?? '#FFFFFF' }};
    --tish-card-ink: {{ $theme['text'] ?? '#352014' }};
    --tish-card-muted: {{ $theme['muted'] ?? '#9B8068' }};
    --tish-card-accent: var(--tish-paper-red);
    --tish-card-paper: {{ $theme['surface'] ?? '#F5E4CD' }};
}
</style>
{{-- Shared paper-theme text spacing for all public TISH screens. Does not affect ERP/admin. --}}
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-paper-typography-v7.css') }}?v=7">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-sticky-cart-paper.css') }}?v=1">
{{-- Paper install, cart and bag controls; scoped to public TISH pages only. --}}
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-paper-controls-v12.css') }}?v=14">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-paper-polish-v13.css') }}?v=17">
<script src="{{ asset('assets/js/customer-menu/tish-paper-controls-v12.js') }}?v=14" defer></script>

{{-- Responsive nav motion is shared by all customer TISH pages. --}}
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-nav-motion-v1.css') }}?v=2">
{{-- Common header shared by all customer-facing TISH subpages. --}}
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-unified-header-v1.css') }}?v=1">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-fonts-v1.css') }}?v=2">
<script src="{{ asset('assets/js/customer-menu/tish-visuals.js') }}?v=3" defer></script>

@include('customer-menu.partials.order-alert-toggle')

<style>
/* TISH-PAPER-TOAST-V1 */

body.tish-paper #toast.toast {
    --toast-accent: #a3261d;
    position: fixed !important;
    z-index: 1900 !important;
    left: 50% !important;
    bottom: calc(105px + env(safe-area-inset-bottom, 0px)) !important;
    width: max-content !important;
    max-width: min(440px, calc(100vw - 32px)) !important;
    box-sizing: border-box;
    padding: 18px 46px 20px !important;

    background: #fff1da
        url('/assets/tish-paper/paper/category-ivory.webp')
        center top / 100% 175% no-repeat !important;

    color: #493526 !important;
    border: 0 !important;
    border-radius: 5px !important;
    box-shadow: 0 8px 25px rgba(65, 38, 20, .20) !important;

    font-size: 14px !important;
    font-weight: 700 !important;
    line-height: 1.8 !important;
    white-space: normal !important;
    overflow-wrap: anywhere;
    text-align: start !important;

    opacity: 0 !important;
    visibility: hidden;
    transform: translate(-50%, 18px) !important;
    transition: opacity .25s, transform .3s, visibility .25s !important;
}

body.tish-paper #toast.toast.show {
    opacity: 1 !important;
    visibility: visible;
    transform: translate(-50%, 0) !important;
    pointer-events: auto !important;
}

body.tish-paper.cm-has-sticky-cart #toast.toast {
    bottom: calc(160px + env(safe-area-inset-bottom, 0px)) !important;
}

body.tish-paper #toast.toast::before {
    content: 'i';
    position: absolute;
    inset-inline-start: 12px;
    top: 18px;
    width: 25px;
    height: 25px;
    display: grid;
    place-items: center;
    background: var(--toast-accent);
    color: #fff4e2;
    border-radius: 50%;
    font: 800 16px/1 sans-serif;
}

body.tish-paper #toast.toast[data-kind="success"] {
    --toast-accent: #396845;
}

body.tish-paper #toast.toast[data-kind="success"]::before {
    content: '✓';
}

body.tish-paper #toast.toast[data-kind="warning"]::before {
    content: '!';
}

body.tish-paper #toast.toast[data-kind="error"]::before {
    content: '!';
}

body.tish-paper #toast.toast::after {
    content: '';
    position: absolute;
    bottom: 6px;
    inset-inline: 12px;
    height: 3px;
    background: var(--toast-accent);

    clip-path: polygon(
        0 30%,20% 0,44% 25%,67% 0,
        88% 25%,100% 0,100% 75%,
        75% 100%,48% 75%,20% 100%,0 80%
    );
}

body.tish-paper .tish-toast-close {
    position: absolute;
    inset-inline-end: 9px;
    top: 10px;
    border: 0;
    background: transparent;
    color: #735d48;
    width: 28px;
    height: 28px;
    font-size: 22px;
    cursor: pointer;
}

@media (max-width: 480px) {
    body.tish-paper #toast.toast {
        font-size: 13px !important;
    }
}

@media (prefers-reduced-motion: reduce) {
    body.tish-paper #toast.toast {
        transition: none !important;
    }
}
</style>

<style>
/* TISH-PAPER-TOAST-V2 */

body.tish-paper #toast.toast {
    width: min(430px, calc(100vw - 32px)) !important;
    padding: 52px 30px 28px !important;

    background: transparent !important;
    box-shadow: none !important;
    border: 0 !important;

    text-align: center !important;
    font-size: 14px !important;
    font-weight: 600 !important;
    line-height: 1.9 !important;

    isolation: isolate;
}

body.tish-paper #toast.toast::before {
    inset: 0 !important;
    width: 100% !important;
    height: 100% !important;

    content: '' !important;

    background: #f6e7d0
        url('/assets/tish-paper/paper/category-ivory.webp')
        center / 100% 100% no-repeat !important;

    border-radius: 0 !important;
    z-index: -1;

    clip-path: polygon(
        0 4%, 8% 1%, 18% 3%, 29% 0,
        42% 3%, 55% 1%, 68% 3%,
        81% 1%, 94% 3%, 100% 1%,
        99% 25%, 100% 48%, 99% 75%,
        100% 97%, 85% 100%, 72% 97%,
        58% 100%, 43% 97%, 28% 100%,
        13% 97%, 0 100%
    );
}

body.tish-paper #toast.toast .tish-toast-message {
    display: block !important;
    width: 100% !important;
    margin: 0 auto !important;
    text-align: center !important;
    color: #493526 !important;
}

body.tish-paper #toast.toast .tish-toast-message::before {
    content: '!';
    position: absolute;
    top: 13px;
    left: 50%;
    transform: translateX(-50%);
    width: 27px;
    height: 27px;
    display: grid;
    place-items: center;
    color: #fff3df;
    background: var(--toast-accent);
    border-radius: 50%;
    font-weight: 800;
}

body.tish-paper #toast.toast[data-kind="success"]
.tish-toast-message::before {
    content: '✓';
}

body.tish-paper #toast.toast::after {
    bottom: 12px !important;
    left: 20% !important;
    right: 20% !important;
    height: 2px !important;
}

body.tish-paper #toast.toast .tish-toast-close {
    top: 10px !important;
    left: 12px !important;
    right: auto !important;
}

@media(max-width:480px) {
    body.tish-paper #toast.toast {
        padding: 48px 22px 26px !important;
        font-size: 13px !important;
    }
}

/* TISH-PAPER-TOAST-V3 */

body.tish-paper #toast.toast{
    position:fixed!important;
    top:50%!important;
    bottom:auto!important;
    left:50%!important;
    right:auto!important;

    width:min(370px,calc(100vw - 36px))!important;
    min-height:116px!important;
    height:auto!important;

    box-sizing:border-box!important;
    margin:0!important;
    padding:25px 32px!important;

    background:transparent!important;
    border:0!important;
    border-radius:0!important;
    box-shadow:none!important;

    isolation:isolate!important;
    overflow:visible!important;

    color:#503927!important;
    text-align:center!important;

    transform:translate(-50%,-45%) scale(.96)!important;

    filter:drop-shadow(0 6px 5px #38261738);
}

body.tish-paper #toast.toast.show{
    transform:translate(-50%,-50%) scale(1)!important;
}

body.tish-paper #toast.toast::before{
    content:""!important;
    position:absolute!important;
    inset:0!important;
    width:100%!important;
    height:100%!important;

    border:0!important;
    border-radius:0!important;
    box-shadow:none!important;

    background:#f4e5cd
        url('/assets/tish-paper/paper/background.webp')
        center/cover no-repeat!important;

    -webkit-mask:none!important;
    mask:none!important;

    clip-path:polygon(
        1% 5%,6% 3%,12% 5%,18% 2%,
        24% 4%,30% 1%,36% 4%,42% 2%,
        48% 4%,54% 1%,60% 4%,66% 2%,
        72% 4%,78% 1%,84% 4%,90% 2%,
        98% 5%,99% 27%,98% 48%,
        100% 72%,98% 96%,92% 98%,
        85% 96%,78% 99%,71% 97%,
        64% 99%,57% 96%,50% 99%,
        43% 97%,36% 99%,29% 96%,
        22% 99%,15% 97%,8% 99%,
        1% 95%,2% 72%,0% 48%,2% 24%
    )!important;

    transform:none!important;
    z-index:-1!important;
    pointer-events:none!important;
}

body.tish-paper #toast.toast::after{
    content:none!important;
    display:none!important;
}

body.tish-paper #toast.toast .tish-toast-message{
    position:relative!important;

    background:none!important;
    border:0!important;
    box-shadow:none!important;

    color:#503927!important;
    font-size:16px!important;
    font-weight:800!important;
    line-height:1.8!important;

    padding:0!important;
    margin:0!important;
}

body.tish-paper #toast.toast .tish-toast-message::before{
    display:grid!important;
    place-items:center!important;

    width:32px!important;
    height:32px!important;

    margin:0 auto 10px!important;

    font-size:19px!important;
    border-radius:50%!important;
    box-shadow:none!important;
}

body.tish-paper #toast.toast .tish-toast-close{
    position:absolute!important;

    top:14px!important;
    left:14px!important;
    right:auto!important;

    width:28px!important;
    height:28px!important;

    padding:0!important;
    border:0!important;
    border-radius:0!important;

    background:transparent!important;
    box-shadow:none!important;
    color:#a3160d!important;
    font-size:22px!important;

    display:grid!important;
    place-items:center!important;

    z-index:5!important;
}

@media(max-width:360px){
    body.tish-paper #toast.toast{
        padding:23px 22px!important;
    }

    body.tish-paper #toast.toast .tish-toast-message{
        font-size:14px!important;
    }
}

/* TISH-PAPER-TOAST-V3 END */


/* TISH-TOAST-LAYOUT-V31 */

body.tish-paper #toast.toast{
    display:flex!important;
    flex-direction:column!important;
    align-items:center!important;
    justify-content:center!important;

    width:min(350px,calc(100vw - 32px))!important;

    height:auto!important;
    min-height:0!important;
    max-height:80dvh!important;

    padding:24px 32px 28px!important;
    gap:0!important;

    box-sizing:border-box!important;
}

body.tish-paper #toast.toast .tish-toast-message{
    position:static!important;

    display:flex!important;
    flex-direction:column!important;
    align-items:center!important;
    justify-content:center!important;

    width:100%!important;
    min-height:0!important;

    margin:0!important;
    padding:0!important;
    gap:10px!important;

    transform:none!important;
    font-size:15px!important;
    line-height:1.9!important;
    font-weight:700!important;

    text-align:center!important;
    white-space:normal!important;
    overflow-wrap:break-word!important;
}

body.tish-paper #toast.toast .tish-toast-message::before{
    position:static!important;

    inset:auto!important;
    top:auto!important;
    bottom:auto!important;
    left:auto!important;
    right:auto!important;

    transform:none!important;
    translate:none!important;

    display:grid!important;
    place-items:center!important;

    width:34px!important;
    height:34px!important;
    flex:0 0 34px!important;

    margin:0!important;
    padding:0!important;

    font-size:21px!important;
    line-height:1!important;

    animation:none!important;
    border-radius:50%!important;
    color:#fff4df!important;
}

body.tish-paper #toast.toast[data-kind="success"]
.tish-toast-message::before{
    background:#386b4a!important;
    content:"✓"!important;
}

body.tish-paper #toast.toast[data-kind="warning"]
.tish-toast-message::before{
    background:#a3160d!important;
    content:"!"!important;
}

body.tish-paper #toast.toast[data-kind="error"]
.tish-toast-message::before{
    background:#8d1710!important;
    content:"×"!important;
}

body.tish-paper #toast.toast .tish-toast-close{
    position:absolute!important;
    top:13px!important;
    left:14px!important;
    right:auto!important;
    transform:none!important;
    margin:0!important;
    width:28px!important;
    height:28px!important;
    z-index:20!important;
}

body.tish-paper #toast.toast.show
.tish-toast-message::before{
    animation:tishToastIconPop .35s ease-out!important;
}

@keyframes tishToastIconPop{
    0%{transform:scale(.7);}
    65%{transform:scale(1.12);}
    100%{transform:scale(1);}
}

@media(max-width:360px){
    body.tish-paper #toast.toast{
        padding:22px 25px 25px!important;
    }

    body.tish-paper #toast.toast .tish-toast-message{
        font-size:14px!important;
    }
}

@media(prefers-reduced-motion:reduce){
    body.tish-paper #toast.toast.show
    .tish-toast-message::before{
        animation:none!important;
    }
}

/* TISH-TOAST-LAYOUT-V31 END */

</style>


<style>
/* TISH-PAYMENT-LOGO-V251 */

#paymentMethods .payment-card .p-icon,
#paymentMethods .payment-card:hover .p-icon,
#paymentMethods .payment-card.active .p-icon {
    background: transparent !important;
    background-color: transparent !important;
    background-image: none !important;
    box-shadow: none !important;
    border-color: transparent !important;
}

#paymentMethods .payment-card .payment-method-logo {
    background: transparent !important;
    background-color: transparent !important;
    box-shadow: none !important;
    border: none !important;
    object-fit: contain !important;
}

#paymentMethods .payment-card .p-icon::before,
#paymentMethods .payment-card .p-icon::after {
    background: transparent !important;
    box-shadow: none !important;
}
</style>

<style id="tish-paper-badge-v510550">

/* TISH-PAPER-BADGE-V510550 */

html body.tish-paper .tish-circle-badge--available,
html body.tish-paper .tish-circle-badge--soldout {

    border: 0 !important;
    border-radius: 0 !important;

    background-image:
        url('/assets/tish-paper/paper/background.webp') !important;

    background-blend-mode: multiply !important;
    background-size: 120px 120px !important;

    color: #fff4dc !important;
    -webkit-text-fill-color: #fff4dc !important;

    font-weight: 800 !important;
    text-shadow: none !important;

    clip-path: polygon(
        2% 4%,
        13% 2%,
        25% 5%,
        39% 1%,
        54% 4%,
        69% 2%,
        85% 5%,
        98% 1%,
        97% 23%,
        100% 40%,
        97% 62%,
        99% 81%,
        96% 98%,
        81% 96%,
        64% 100%,
        49% 97%,
        33% 100%,
        16% 96%,
        1% 98%,
        4% 77%,
        1% 56%,
        3% 34%
    );

    box-shadow: none !important;
}

html body.tish-paper .tish-circle-badge--available {
    background-color: #326247 !important;
}

html body.tish-paper .tish-circle-badge--soldout {
    background-color: #a32524 !important;
}

html body.tish-paper .tish-circle-availability-dot {
    display: none !important;
}

</style>

