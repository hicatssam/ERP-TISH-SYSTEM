@php
    $location = $order->location;
    $displayOrderItems = \App\Support\CustomerReceiptOrder::sort($order->items);
    $menuCurrencySymbol = app(\App\Services\PrintThemeService::class)->settings()['currency_symbol'];
@endphp
<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    @php
        $brandLogo = null;
        $logoCandidates = [
            data_get($branding, 'logo'),
            data_get($branding, 'logo.url'),
            data_get($branding, 'logo.src'),
            data_get($branding, 'logo.path'),
            data_get($branding, 'logo.original_url'),
            data_get($branding, 'logo.public_url'),
            data_get($branding, 'logo_url'),
            data_get($branding, 'brand_logo'),
            data_get($branding, 'logo_small'),
            data_get($branding, 'favicon'),
            data_get($branding, 'assets.logo'),
            data_get($branding, 'assets.logo.url'),
            data_get($branding, 'assets.logo.original_url'),
            data_get($branding, 'assets.logo.public_url'),
            data_get($branding, 'logos.primary'),
            data_get($branding, 'logos.primary.url'),
        ];
        foreach ($logoCandidates as $logoCandidate) {
            if (is_array($logoCandidate)) {
                $logoCandidate = $logoCandidate['url']
                    ?? $logoCandidate['src']
                    ?? $logoCandidate['path']
                    ?? $logoCandidate['original_url']
                    ?? $logoCandidate['public_url']
                    ?? null;
            }
            if (!empty($logoCandidate)) {
                $brandLogo = $logoCandidate;
                break;
            }
        }
        $brandName = !empty($branding['name'])
            ? $branding['name']
            : (!empty($branding['brand_name']) ? $branding['brand_name'] : 'طلبك');
        if (is_string($brandLogo) && $brandLogo !== '' && !preg_match('/^(https?:|data:|blob:|\/\/|\/)/i', $brandLogo)) {
            $brandLogo = '/'.ltrim($brandLogo, '/');
        }
        $appDownloadUrl = $branding['app_download_url']
            ?? $branding['app_url']
            ?? $branding['mobile_app_url']
            ?? $branding['app_link']
            ?? null;
        $websiteUrl = $branding['website_url']
            ?? $branding['website']
            ?? $branding['url']
            ?? null;
    @endphp
    <title>تتبع {{ $order->order_number }} — {{ $brandName }}</title>
    {{-- The tracking page uses the existing local TISH icon; avoid a stale uploaded favicon URL. --}}
    <link rel="icon" type="image/png" href="{{ asset('assets/tish-paper/pwa/icon-192.png') }}">
    @include('customer-menu.partials.styles')
    @include('customer-menu.partials.pwa-head')
    <style>
        :root{
            --primary:{{ $theme['primary'] ?? '#704C34' }};
            --accent:{{ $theme['accent'] ?? '#D79A55' }};
            --bg:{{ $theme['background'] ?? '#F7F3EE' }};
            --surface:{{ $theme['surface'] ?? '#FFFFFF' }};
            --text:{{ $theme['text'] ?? '#241D18' }};
            --muted:{{ $theme['muted'] ?? '#7D746C' }};
            --radius:{{ $theme['radius'] ?? 18 }}px;
        }
        *{box-sizing:border-box}
        body{
            margin:0;
            min-height:100vh;
            background:
                radial-gradient(circle at 90% 0%, color-mix(in srgb,var(--accent) 20%,transparent), transparent 25rem),
                var(--bg);
            color:var(--text);
            font-family:Cairo,Tajawal,Arial,sans-serif;
            padding-bottom:calc(102px + var(--safe-bottom));
        }
        a{color:inherit;text-decoration:none}
        .wrap{width:min(820px,calc(100% - 30px));margin:auto}
        .appBar{
            background:var(--primary);
            color:#fff;
            font-size:.82rem;
        }
        .appBarInner{
            min-height:40px;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:12px;
        }
        .appHint{display:flex;align-items:center;gap:7px;opacity:.92}
        .appLinks{display:flex;align-items:center;gap:8px}
        .appLink{
            display:inline-flex;
            align-items:center;
            gap:7px;
            padding:6px 10px;
            border-radius:999px;
            font-weight:900;
            white-space:nowrap;
        }
        .downloadLink{background:var(--accent);color:var(--text)}
        .websiteLink{border:1px solid rgba(255,255,255,.28);color:#fff}
        .websiteLink img{width:20px;height:20px;object-fit:contain;border-radius:6px;background:#fff}
        .topbar{
            position:sticky;
            top:0;
            z-index:30;
            padding:18px 0;
            background:color-mix(in srgb,var(--bg) 92%,transparent);
            backdrop-filter:blur(12px);
        }
        .topin{display:flex;align-items:center;justify-content:space-between;gap:14px}
        .brand{display:flex;align-items:center;gap:10px}
        .brand img{width:42px;height:42px;object-fit:contain}
        .brand b,.brand small{display:block}
        .brand small{color:var(--muted);font-size:.76rem}
        .back{color:var(--primary);font-weight:900}
        .card{
            background:var(--surface);
            border:1px solid color-mix(in srgb,var(--text) 8%,transparent);
            border-radius:calc(var(--radius) + 5px);
            padding:clamp(20px,5vw,38px);
            box-shadow:0 22px 65px color-mix(in srgb,var(--text) 11%,transparent);
        }
        .orderHead{
            display:flex;
            align-items:flex-start;
            justify-content:space-between;
            gap:18px;
            padding-bottom:24px;
            border-bottom:1px solid color-mix(in srgb,var(--text) 9%,transparent);
        }
        .eyebrow{font-size:.78rem;color:var(--muted);font-weight:800}
        h1{margin:5px 0 0;font-size:clamp(25px,5vw,38px)}
        .status{
            display:inline-flex;
            align-items:center;
            gap:7px;
            padding:9px 13px;
            border-radius:999px;
            background:color-mix(in srgb,var(--accent) 22%,var(--surface));
            color:var(--primary);
            font-size:.82rem;
            font-weight:900;
            white-space:nowrap;
        }
        .statusDot{width:8px;height:8px;border-radius:50%;background:var(--accent)}
        .paymentSummary{display:flex;align-items:center;gap:12px;margin:0 0 16px;padding:15px 16px;border:1px solid color-mix(in srgb,var(--primary) 13%,var(--surface));border-radius:24px;background:var(--surface);box-shadow:0 8px 24px color-mix(in srgb,var(--text) 6%,transparent)}
        .paymentSummaryIcon{width:44px;height:44px;flex:0 0 44px;border-radius:50%;display:grid;place-items:center;background:color-mix(in srgb,var(--primary) 8%,var(--surface));color:var(--primary);font-size:1.05rem}
        .paymentSummaryText{flex:1;min-width:0;display:grid;gap:4px}
        .paymentSummaryText strong{font-size:.92rem}
        .paymentSummaryText small{font-size:.77rem;line-height:1.5;color:var(--muted)}
        .paymentSummaryBadge{display:inline-flex;align-items:center;justify-content:center;max-width:44%;border-radius:999px;padding:8px 11px;font-size:.75rem;line-height:1.35;text-align:center;font-weight:900;background:color-mix(in srgb,var(--primary) 9%,var(--surface));color:var(--primary)}
        .paymentSummaryBadge[data-payment-state="paid"]{background:#e3f5eb;color:#116b3c}
        .paymentSummaryBadge[data-payment-state="partial"],.paymentSummaryBadge[data-payment-state="review"]{background:#fff1d5;color:#875300}
        .paymentSummaryBadge[data-payment-state="refunded"]{background:#e9e9f4;color:#514d79}
        @media(max-width:400px){.paymentSummary{gap:9px;padding:12px}.paymentSummaryBadge{font-size:.7rem;padding:8px;max-width:43%}.paymentSummaryIcon{width:38px;height:38px;flex-basis:38px}}

        .progress{padding:28px 0 25px}
        .progressLine{display:grid;grid-template-columns:repeat(4,1fr);position:relative}
        .progressLine::before{
            content:"";
            position:absolute;
            top:17px;
            right:12.5%;
            left:12.5%;
            height:3px;
            background:color-mix(in srgb,var(--text) 12%,transparent);
        }
        .progressItem{position:relative;z-index:1;text-align:center;color:var(--muted);font-size:.74rem;font-weight:800}
        .progressItem .dot{
            display:grid;
            place-items:center;
            width:36px;
            height:36px;
            margin:0 auto 8px;
            border-radius:50%;
            background:var(--bg);
            border:3px solid color-mix(in srgb,var(--text) 13%,transparent);
            color:var(--muted);
            font-size:.8rem;
        }
        .progressItem.on{color:var(--primary)}
        .progressItem.on .dot{background:var(--primary);border-color:var(--primary);color:#fff}
        .progressItem.current .dot{box-shadow:0 0 0 5px color-mix(in srgb,var(--accent) 28%,transparent)}
        .progressItem[data-stage="3"].on .dot{background:var(--primary);border-color:var(--primary);color:#fff}
        .progressItem[data-stage="3"].current{color:var(--primary);font-weight:900}
        .notice{
            display:none;
            padding:12px 14px;
            margin-bottom:20px;
            border-radius:12px;
            background:color-mix(in srgb,var(--accent) 16%,var(--surface));
            color:var(--primary);
            font-size:.9rem;
        }
        .notice.show{display:block}
        .sectionTitle{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:4px 0 10px}
        .sectionTitle h2{font-size:1rem;margin:0}
        .live{font-size:.72rem;color:var(--muted)}
        .items{border-top:1px solid color-mix(in srgb,var(--text) 9%,transparent)}
        .item{display:flex;justify-content:space-between;gap:12px;padding:14px 0;border-bottom:1px solid color-mix(in srgb,var(--text) 9%,transparent)}
        .item small{display:block;color:var(--muted);margin-top:3px}
        .item b{white-space:nowrap;color:var(--primary)}
        .total{display:flex;justify-content:space-between;gap:12px;padding-top:20px;font-size:1.15rem;font-weight:900}
        .total span:last-child{color:var(--primary)}
        .footerActions{display:flex;gap:10px;margin-top:27px}
        .action{flex:1;text-align:center;padding:12px 14px;border-radius:12px;font-weight:900}
        .action.primary{background:var(--primary);color:#fff}
        .action.secondary{border:1px solid color-mix(in srgb,var(--primary) 20%,transparent);color:var(--primary)}
        .cancelled .progress{opacity:.42}
        .action{font-family:inherit;font-size:.85rem;cursor:pointer}
        .customer-alert-controls{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:16px 0}
        .customer-alert-controls button{border:1px solid var(--primary);background:var(--surface);color:var(--primary);border-radius:12px;padding:10px 16px;font:800 .82rem Cairo,Tajawal,Arial,sans-serif;cursor:pointer}
        .customer-alert-controls small{color:var(--muted)}
        .customer-status-alert{display:none;margin:10px 0;padding:13px;border-radius:12px;background:color-mix(in srgb,var(--accent) 18%,var(--surface));font-weight:800}
        .customer-status-alert.show{display:block}
        @media(max-width:560px){
            .wrap{width:min(100% - 20px,820px)}
            .topbar{padding:12px 0}
            .brand img{width:36px;height:36px}
            .orderHead{flex-direction:column}
            .status{align-self:flex-start}
            .progressItem{font-size:.65rem}
            .progressItem .dot{width:32px;height:32px}
            .progressLine::before{top:15px}
            .footerActions{flex-direction:column}
            .appBarInner{min-height:38px}
            .appHint{font-size:.72rem}
            .appHint span:last-child{max-width:145px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
            .appLink{padding:6px 8px;font-size:.74rem}
            .websiteLink span{display:none}
        }

        /* Order-status paper overlay, deliberately separate from system push. */
        .tish-status-overlay{position:fixed;inset:0;z-index:120;display:none;align-items:center;justify-content:center;padding:18px;background:rgba(25,12,11,.68);backdrop-filter:blur(5px)}
        .tish-status-overlay.is-open{display:flex}
        .tish-status-sheet{position:relative;width:min(100%,410px);max-height:min(90dvh,700px);overflow:auto;padding:30px 22px 24px;text-align:center;color:#251512;background:#f5e5c6;border:3px solid #271b17;box-shadow:12px 14px 0 #b92c24,0 24px 65px rgba(0,0,0,.45);clip-path:polygon(0 0,98% 0,100% 3%,99% 96%,96% 100%,2% 99%,0 96%,1% 3%);animation:tish-paper-open .48s cubic-bezier(.2,1.2,.25,1) both}
        .tish-status-close{position:absolute;top:10px;left:12px;border:2px solid #251512;background:transparent;border-radius:50%;width:36px;height:36px;font-weight:900;cursor:pointer}
        .tish-status-icon{position:relative;display:grid;place-items:center;margin:6px auto 14px;width:100px;height:100px;border:4px solid #271b17;border-radius:50%;background:#c52e27;color:white;font-size:48px}
        .tish-status-overlay[data-state="preparing"] .tish-status-icon::before{content:"♨";position:absolute;top:-30px;font-size:30px;animation:tish-steam 1.6s ease-in-out infinite}
        .tish-status-sheet h2{font-size:clamp(23px,6vw,32px);margin:8px 0;color:#c52e27}
        .tish-status-sheet p{margin:7px 0 12px;line-height:1.6}
        .tish-status-items{margin:15px 0;padding:12px;border-top:2px dashed #624d40;border-bottom:2px dashed #624d40;text-align:start;font-weight:700;font-size:.87rem}
        .tish-status-items span{display:block;margin:5px 0}
        .tish-status-actions{display:flex;gap:8px;margin-top:18px}
        .tish-status-actions button{flex:1;padding:12px 10px;cursor:pointer;border:2px solid #251512;font-weight:900;font-family:inherit;background:#c52e27;color:#fff}
        .tish-status-actions button:last-child{background:#f5e5c6;color:#251512}
        .tish-status-mini{position:fixed;z-index:90;bottom:calc(85px + env(safe-area-inset-bottom,0px));left:12px;right:12px;max-width:440px;margin:auto;display:none;align-items:center;justify-content:space-between;gap:10px;padding:12px 16px;background:#f5e5c6;color:#251512;border:2px solid #251512;box-shadow:4px 5px 0 #c52e27;border-radius:9px;cursor:pointer;font:900 .85rem Cairo,Tajawal,Arial,sans-serif}
        .tish-status-mini.is-visible{display:flex}
        @keyframes tish-paper-open{from{opacity:0;transform:translateY(80px) rotate(-5deg) scale(.82)}to{opacity:1;transform:none}}
        @keyframes tish-steam{50%{opacity:.3;transform:translateY(-12px)}}
        @media(prefers-reduced-motion:reduce){.tish-status-sheet,.tish-status-overlay[data-state="preparing"] .tish-status-icon::before{animation:none}}
    
/* TISH-STATUS-POPUP-PAPER-V1 */
#tishStatusOverlay .tish-status-sheet {
    width: min(100%, 400px) !important;
    max-height: 88dvh;
    overflow-y: auto;
    padding: 35px 22px 25px !important;
    border: 0 !important;
    border-radius: 0 !important;
    color: #252525 !important;
    background: #f3eee6
      url('/assets/tish-paper/paper/background.webp')
      center / 540px auto repeat !important;
    box-shadow: 9px 12px 0 #a91f17,
      0 25px 65px #0005 !important;
    clip-path: polygon(
      0 1%, 12% 0, 30% 1%, 51% 0,
      72% 1%, 90% 0, 100% 1%,
      99% 98%, 83% 100%, 60% 99%,
      37% 100%, 14% 99%, 0 100%
    );
}

#tishStatusOverlay .tish-status-sheet::before {
    content: "";
    position: absolute;
    top: 0;
    right: 0;
    left: 0;
    height: 18px;
    background: url('/assets/tish-paper/decor/red-torn-top.svg')
      center / 100% 100% no-repeat;
    pointer-events: none;
}

#tishStatusOverlay .tish-status-icon {
    width: 88px;
    height: 88px;
    border: 3px solid #252525;
    background: #a91f17;
    box-shadow: 4px 5px 0 #25252526;
}

#tishStatusOverlay .tish-status-sheet h2 {
    color: #a91f17 !important;
    font-weight: 950;
    font-size: clamp(24px, 6vw, 31px);
    line-height: 1.4;
    margin: 10px 0 !important;
}

#tishStatusOverlay .tish-status-sheet p {
    line-height: 1.75;
    font-weight: 650;
    margin: 8px 0 12px;
}

#tishStatusOverlay .tish-status-items {
    border-top: 1px dashed #866a53;
    border-bottom: 1px dashed #866a53;
    padding: 13px 4px !important;
    margin: 18px 0 !important;
    line-height: 1.8;
}

#tishStatusOverlay .tish-status-items span {
    margin: 7px 0;
}

#tishStatusOverlay .tish-status-actions {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    margin-top: 18px;
}

#tishStatusOverlay .tish-status-actions button {
    min-width: 0;
    min-height: 58px;
    padding: 12px 8px;
    border: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    background: transparent
      url('/assets/tish-paper/paper/nav-active.webp')
      center / 100% 100% no-repeat !important;
    color: #fff9ed !important;
    font-family: inherit;
    font-weight: 900;
    font-size: 15px;
    cursor: pointer;
}

#tishStatusOverlay .tish-status-actions button:last-child {
    background: transparent
      url('/assets/tish-paper/paper/category-ivory.webp')
      center / 100% 100% no-repeat !important;
    color: #252525 !important;
}

#tishStatusOverlay .tish-status-close {
    position: absolute;
    top: 17px;
    left: 17px;
    z-index: 3;
    border: 2px solid #252525;
    background: #f3eee6;
    color: #252525;
}

#tishStatusOverlay .tish-status-actions button:focus-visible,
#tishStatusOverlay .tish-status-close:focus-visible {
    outline: 3px solid #a91f17;
    outline-offset: 3px;
}

@media (max-width: 480px) {
    #tishStatusOverlay {
        padding: 14px;
    }
    #tishStatusOverlay .tish-status-sheet {
        padding: 30px 18px 20px !important;
    }
    #tishStatusOverlay .tish-status-actions button {
        font-size: 13px;
        min-height: 56px;
    }
}


/* TISH-TRACK-MINI-PAPER-V4 */
#tishStatusMini.tish-status-mini{
    position: fixed;
    left: 12px;
    right: 12px;
    bottom: calc(74px + env(safe-area-inset-bottom,0px));
    z-index: 60;

    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 12px !important;

    min-height: 58px !important;
    padding: 13px 18px 15px !important;

    background: transparent url('/assets/tish-paper/paper/category-ivory.webp') center/100% 100% no-repeat !important;
    border: 0 !important;
    outline: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    filter: none !important;
    clip-path: none !important;

    color: #2a241f !important;
    text-decoration: none !important;
}

#tishStatusMini.tish-status-mini:hover,
#tishStatusMini.tish-status-mini:active,
#tishStatusMini.tish-status-mini:focus,
#tishStatusMini.tish-status-mini:focus-visible{
    background: transparent url('/assets/tish-paper/paper/category-ivory.webp') center/100% 100% no-repeat !important;
    border: 0 !important;
    outline: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    color: #2a241f !important;
}

#tishStatusMini.tish-status-mini::before,
#tishStatusMini.tish-status-mini::after{
    content: none !important;
    display: none !important;
}

#tishStatusMini.tish-status-mini *{
    box-shadow: none !important;
}

#tishStatusMini.tish-status-mini > span{
    color: #2a241f !important;
    font-size: 12px !important;
    line-height: 1.45 !important;
    font-weight: 800 !important;
}

#tishStatusMini.tish-status-mini > span:first-child{
    flex: 1 1 auto !important;
    min-width: 0 !important;
    display: flex !important;
    align-items: center !important;
    gap: 8px !important;
}

#tishStatusMini.tish-status-mini > span:last-child{
    flex: 0 0 auto !important;
    white-space: nowrap !important;
    font-weight: 900 !important;
    text-decoration: none !important;
}

#tishStatusMini.tish-status-mini i,
#tishStatusMini.tish-status-mini .fa-solid,
#tishStatusMini.tish-status-mini .fa{
    color: #b32020 !important;
    font-size: 13px !important;
}

@media (max-width: 480px){
    #tishStatusMini.tish-status-mini{
        left: 10px;
        right: 10px;
        bottom: calc(72px + env(safe-area-inset-bottom,0px));
        min-height: 56px !important;
        padding: 12px 15px 14px !important;
    }

    #tishStatusMini.tish-status-mini > span{
        font-size: 11px !important;
    }
}

</style>
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-paper-v2.css') }}?v=paid-paper-20261224">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-fonts-v1.css') }}?v=2">

<style>
/* TISH-STATUS-BRAND-LOGO-V1 */
#tishStatusOverlay .tish-status-icon {
    background: transparent !important;
    border: 0 !important;
    box-shadow: none !important;
    width: 110px !important;
    height: 110px !important;
    overflow: visible !important;
}
#tishStatusOverlay .tish-status-icon img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
    filter: drop-shadow(0 5px 5px rgba(0,0,0,.12));
}
</style>



<style>
/* TISH-TRACK-REFERENCE-V8. Fine irregular paper silhouettes with independently sized edge strips and original menu grain.
   All tracking, payment, notification and invoice values remain server driven. */
body#tishTrack{
 --tp-ink:#211e1a;--tp-red:#b51c11;--tp-cream:#fff0df;--tp-green:#21742b;
 --tp-texture:url('data:image/webp;base64,UklGRu4AAABXRUJQVlA4IOIAAABwDACdASqsAKgAPqlUoU8mJKOmoElo0BUJaW7IYARG/OxrF2+wCmgF38o8q5v57t1PejBQWLu9yzY7X3Ru+R+sHCpJ9L3oPIaRAmyihGAhP46omNolNc/lBYz/mct3bT/DDIWdpJCEESoEeQAA/vVGRXwxJGPAup4LuJbf/eg3y4wMKeTy4CbBr+YUL6DlI4BgREvoQYtN1qcnv9eeHIrvubtl+/9Ui5sD0MoStdImzZ6Ea0zN1paKVDAdcmTK7vXYMO1zhRH6WxLHd1IZwZ5vYhqcB2BfyorS6hRwlMEP92AA');
 --tp-paper:var(--tp-texture),linear-gradient(145deg,#fff7ea,#ffeedb);
 --tp-edge:polygon(0.5% 12px,1.2% 5px,3.4% 1px,5.1% 3px,8.7% 0,11.8% 2px,15% 1px,18.5% 4px,21% 2px,25.3% 0,28.6% 3px,32.2% 1px,35.5% 2px,39.3% 0,43.1% 3px,47.4% 1px,51% 4px,54.4% 2px,58.6% 0,61.9% 2px,65% 1px,69.5% 4px,73.1% 0,76.3% 2px,80.8% 1px,84% 4px,87.5% 2px,91.6% 0,94.7% 2px,97.5% 1px,99% 5px,100% 13px,calc(100% - 2px) 11%,100% 20%,calc(100% - 3px) 29%,100% 38%,calc(100% - 1px) 47%,100% 56%,calc(100% - 3px) 65%,100% 74%,calc(100% - 2px) 85%,100% calc(100% - 12px),98.8% calc(100% - 5px),96.5% 100%,93.4% calc(100% - 3px),89.7% calc(100% - 1px),85.4% calc(100% - 4px),82.2% 100%,78.6% calc(100% - 2px),75.1% calc(100% - 1px),70.4% calc(100% - 4px),67% 100%,63.2% calc(100% - 2px),59.7% 100%,55.9% calc(100% - 3px),52.3% calc(100% - 1px),48.1% 100%,43.9% calc(100% - 3px),40.2% calc(100% - 1px),36.6% 100%,33% calc(100% - 4px),29.2% calc(100% - 2px),25.8% 100%,21.3% calc(100% - 2px),18% calc(100% - 1px),14.2% calc(100% - 4px),10.7% 100%,7.4% calc(100% - 2px),3.1% 100%,1% calc(100% - 6px),0 calc(100% - 13px),2px 85%,0 76%,3px 67%,0 58%,1px 49%,0 40%,3px 31%,0 22%,2px 13%); 
 --tp-ticket:polygon(3% 15%,7% 7%,12% 9%,18% 2%,24% 6%,32% 1%,40% 6%,49% 0,57% 4%,65% 1%,73% 6%,81% 0,88% 5%,95% 3%,98% 18%,100% 36%,97% 51%,100% 69%,96% 85%,90% 96%,81% 92%,74% 100%,65% 94%,56% 98%,47% 92%,39% 100%,31% 95%,23% 98%,15% 93%,8% 100%,3% 87%,0 67%,2% 49%,0 30%);
 --tp-shadow:0 4px 3px #78502d45,0 8px 8px #54341e1c;
 --tp-rays:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Cpath fill='%23b51c11' d='M38 14 17 0 30 17ZM29 23 0 12 19 26ZM26 31 8 35 25 35Z'/%3E%3C/svg%3E");
 background:var(--tish-paper-ivory,#f3eee6) url('/assets/tish-paper/paper/background.webp') center top / 540px auto repeat!important;background-blend-mode:normal!important;
 color:var(--tp-ink);padding-bottom:calc(83px + env(safe-area-inset-bottom,0px))!important;
}
body#tishTrack::before{height:17px!important;background:var(--tp-texture),#bd1c0e!important;background-size:172px 168px,auto!important;background-blend-mode:multiply!important;clip-path:polygon(0 0,100% 0,100% 43%,96% 47%,92% 38%,88% 65%,84% 46%,80% 62%,76% 51%,71% 72%,67% 55%,62% 79%,57% 55%,51% 82%,47% 61%,43% 90%,38% 70%,33% 95%,29% 73%,25% 92%,20% 79%,15% 100%,10% 80%,5% 100%,0 81%);z-index:1}
body#tishTrack::after{content:"";position:absolute;top:8px;left:0;width:76px;height:90px;background:url('/assets/tish-paper/decor/halftone.svg') center/contain no-repeat;pointer-events:none;z-index:0}
body#tishTrack .wrap{width:min(calc(100% - 26px),620px)!important;margin-inline:auto}
body#tishTrack .track-header{position:relative;z-index:2;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 8px 8px;min-height:73px}
body#tishTrack .track-brand{display:flex;align-items:center;gap:10px;min-width:0;flex:1}
body#tishTrack .track-brand img{width:clamp(58px,15.5vw,86px);height:clamp(58px,15.5vw,86px);flex-shrink:0;object-fit:contain;filter:drop-shadow(0 3px 2px #49311e66)}
body#tishTrack .track-brand-copy{min-width:0;display:flex;flex-direction:column;line-height:1.35;text-align:start}
body#tishTrack .track-brand-copy strong{font-size:clamp(16px,4.1vw,24px);font-weight:900;overflow-wrap:anywhere}
body#tishTrack .track-brand-copy small{font-size:clamp(10px,2.9vw,15px);color:#48413a;overflow-wrap:anywhere}
body#tishTrack .track-language{flex-shrink:0;display:flex;align-items:center}
body#tishTrack .track-language .cm-language-switch{border:0!important;border-radius:0!important;min-width:76px;min-height:40px;font-size:clamp(14px,3.4vw,19px)!important;font-weight:900!important;color:var(--tp-ink)!important;background:var(--tp-paper)!important;background-blend-mode:multiply!important;background-size:172px 168px,100%!important;clip-path:var(--tp-ticket);padding:8px 12px!important;text-decoration:underline;text-decoration-color:var(--tp-red);text-underline-offset:5px;text-decoration-thickness:2px}
body#tishTrack #trackingCard,body#tishTrack .track-summary,body#tishTrack #paymentSummary{position:relative;isolation:isolate;background:none!important;border:0!important;border-radius:0!important;clip-path:none!important;box-shadow:none!important;filter:drop-shadow(0 4px 2px #795a3766) drop-shadow(0 7px 5px #6b452526)}
body#tishTrack main.wrap{position:relative;isolation:isolate}
/* Five overlapping mask regions: 12px top/bottom, 9px sides, expandable centre.
   Unlike a stretched WebP or border-image, the tear depth is constant for every card height.
   The only paper texture is the original menu texture. Decorative pseudo-elements do not mask live content. */
body#tishTrack{
 --tp-mask:url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%20400%2012%22%20preserveAspectRatio%3D%22none%22%3E%3Cpath%20fill%3D%22black%22%20d%3D%22M0%2012%20L1%208%20L3%205%20L6%203.68%20L8%204.05%20L10%204.3%20L12%203.68%20L14%204.01%20L16%202.95%20L18%203.7%20L20%204.4%20L22%204.52%20L24%203.36%20L26%203.83%20L28%205.29%20L30%204.59%20L32%205.52%20L34%205.32%20L36%204.82%20L38%204.82%20L40%204.51%20L42%203.08%20L44%203.67%20L46%202.07%20L48%202.56%20L50%202.34%20L52%202.73%20L54%203.28%20L56%203.11%20L58%204.29%20L60%204.57%20L62%203.57%20L64%204.49%20L66%203.32%20L68%202.84%20L70%202.62%20L72%202.84%20L74%201.63%20L76%201.68%20L78%202.88%20L80%202.62%20L82%202.3%20L84%201.78%20L86%203.49%20L88%202.37%20L90%203.19%20L92%202.96%20L94%202.73%20L96%203.3%20L98%202.92%20L100%203.16%20L102%201.82%20L104%202.1%20L106%202.59%20L108%203.86%20L110%202.89%20L112%204.81%20L114%203.94%20L116%205.08%20L118%203.53%20L120%204.98%20L122%205.36%20L124%204.3%20L126%203.24%20L128%203.16%20L130%203.49%20L132%204.2%20L134%204.29%20L136%203.94%20L138%204.33%20L140%204.81%20L142%205.6%20L144%203.65%20L146%205.56%20L148%203.72%20L150%203.09%20L152%204.33%20L154%203.89%20L156%202.93%20L158%202.81%20L160%203.67%20L162%201.9%20L164%202.84%20L166%202.13%20L168%202.16%20L170%204.21%20L172%202.78%20L174%202.66%20L176%202.23%20L178%202.91%20L180%203.34%20L182%202.21%20L184%202.52%20L186%200.98%20L188%201.41%20L190%201.25%20L192%202.9%20L194%203.3%20L196%201.98%20L198%202.68%20L200%204.38%20L202%202.91%20L204%202.63%20L206%202.86%20L208%202.77%20L210%203.42%20L212%202.02%20L214%202.62%20L216%203.11%20L218%203.61%20L220%202.47%20L222%204.67%20L224%204.95%20L226%204.48%20L228%204.37%20L230%205.05%20L232%205.22%20L234%204.21%20L236%203.09%20L238%204.7%20L240%203.64%20L242%204.06%20L244%204.37%20L246%203.17%20L248%204.1%20L250%205.12%20L252%204.54%20L254%205.37%20L256%204.8%20L258%204.4%20L260%204.98%20L262%204.46%20L264%202.39%20L266%203.74%20L268%201.92%20L270%201.77%20L272%202.82%20L274%202.05%20L276%202.88%20L278%202.24%20L280%203.03%20L282%202.12%20L284%202.73%20L286%203.49%20L288%202.89%20L290%202.33%20L292%202.52%20L294%202.93%20L296%202.01%20L298%202.56%20L300%201.57%20L302%201.25%20L304%203.79%20L306%202.05%20L308%202.24%20L310%202.51%20L312%202.76%20L314%203.42%20L316%203.19%20L318%203.55%20L320%202.23%20L322%202.35%20L324%202.06%20L326%203.38%20L328%204.12%20L330%202.68%20L332%203.38%20L334%203.15%20L336%205.22%20L338%204.83%20L340%204.92%20L342%204.83%20L344%204.49%20L346%203.83%20L348%203%20L350%202.98%20L352%203.29%20L354%203.28%20L356%202.53%20L358%203.98%20L360%204.2%20L362%204.38%20L364%205.35%20L366%205.38%20L368%204.34%20L370%204.2%20L372%203.84%20L374%203.6%20L376%203.43%20L378%203.16%20L380%202.5%20L382%202.34%20L384%202.97%20L386%202.54%20L388%203.15%20L390%202.56%20L392%202.28%20L394%203.81%20L397%206%20L399%209%20L400%2012%20Z%22%2F%3E%3C%2Fsvg%3E"),url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%20400%2012%22%20preserveAspectRatio%3D%22none%22%3E%3Cpath%20fill%3D%22black%22%20d%3D%22M0%200%20H400%20L399%204%20L396%207%20L394%208.01%20L392%206.38%20L390%206.72%20L388%207.88%20L386%206.53%20L384%207.92%20L382%207.31%20L380%207.63%20L378%207.86%20L376%207.25%20L374%208.04%20L372%208.08%20L370%209.13%20L368%208.2%20L366%207.81%20L364%207.61%20L362%208.73%20L360%206.87%20L358%208.01%20L356%209.03%20L354%208.82%20L352%208.64%20L350%208.2%20L348%208.54%20L346%208.97%20L344%208.91%20L342%209.13%20L340%209.9%20L338%208.51%20L336%207.95%20L334%208.4%20L332%207.24%20L330%208.65%20L328%208.06%20L326%208.21%20L324%207.41%20L322%206.73%20L320%208.09%20L318%207.28%20L316%207.64%20L314%207.23%20L312%207.54%20L310%208.76%20L308%207.72%20L306%207.54%20L304%207.16%20L302%208.5%20L300%208.12%20L298%208.2%20L296%206.54%20L294%206.16%20L292%208.28%20L290%207.2%20L288%206.51%20L286%208.38%20L284%207.92%20L282%208.38%20L280%207.77%20L278%208.4%20L276%208.2%20L274%2010.02%20L272%2010.17%20L270%208.31%20L268%209.23%20L266%209.55%20L264%207.78%20L262%208.72%20L260%207.93%20L258%208.32%20L256%207.6%20L254%207.27%20L252%209.29%20L250%208.06%20L248%208.98%20L246%208.89%20L244%209.44%20L242%208.37%20L240%207.46%20L238%208.6%20L236%206.99%20L234%207.13%20L232%208.45%20L230%207.24%20L228%206.2%20L226%206.11%20L224%206.47%20L222%206.89%20L220%206.91%20L218%208.23%20L216%206.52%20L214%207.38%20L212%208.63%20L210%208.21%20L208%207.93%20L206%208.56%20L204%208.9%20L202%207.86%20L200%207.47%20L198%207.62%20L196%209.12%20L194%209%20L192%209.11%20L190%208.6%20L188%209.06%20L186%208.91%20L184%207.91%20L182%209.28%20L180%209.84%20L178%2010.28%20L176%208.42%20L174%209.32%20L172%209.72%20L170%208.94%20L168%207.76%20L166%208.08%20L164%207.17%20L162%208.28%20L160%206.36%20L158%207.64%20L156%206.12%20L154%208.05%20L152%206.63%20L150%207.12%20L148%208.18%20L146%208.63%20L144%208.1%20L142%207.22%20L140%207.53%20L138%207.98%20L136%207.08%20L134%207.83%20L132%208.2%20L130%208.39%20L128%207.87%20L126%208.42%20L124%208.51%20L122%206.79%20L120%207.2%20L118%207.32%20L116%209.08%20L114%208.79%20L112%209.95%20L110%209.06%20L108%208.44%20L106%2010.2%20L104%209.79%20L102%207.99%20L100%209.89%20L98%208.61%20L96%208.96%20L94%207.5%20L92%208.71%20L90%208%20L88%207.73%20L86%208.25%20L84%208.77%20L82%208.91%20L80%207.26%20L78%208.99%20L76%207.36%20L74%209.06%20L72%207.73%20L70%208.34%20L68%208.19%20L66%207.84%20L64%207.21%20L62%206.74%20L60%206.29%20L58%206.95%20L56%206.64%20L54%207.35%20L52%208.28%20L50%207.02%20L48%208.04%20L46%207.74%20L44%208.33%20L42%209.43%20L40%207.97%20L38%208.53%20L36%209.05%20L34%208.9%20L32%207.87%20L30%208.38%20L28%207.92%20L26%209.24%20L24%207.67%20L22%208.54%20L20%207.77%20L18%208.84%20L16%208.1%20L14%208.29%20L12%209.9%20L10%209.7%20L8%209.72%20L6%208.71%20L3%207%20L1%204%20Z%22%2F%3E%3C%2Fsvg%3E"),url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%209%20240%22%20preserveAspectRatio%3D%22none%22%3E%3Cpath%20fill%3D%22black%22%20d%3D%22M1.16%200%20L1.98%202%20L2.16%204%20L1.68%206%20L2.42%208%20L1.78%2010%20L1.53%2012%20L1.13%2014%20L1.62%2016%20L2.08%2018%20L2.27%2020%20L2.35%2022%20L1.53%2024%20L2.19%2026%20L2.01%2028%20L1.66%2030%20L0.63%2032%20L1.11%2034%20L0.91%2036%20L-0.02%2038%20L0.88%2040%20L0.81%2042%20L1.17%2044%20L1.42%2046%20L0.52%2048%20L1.06%2050%20L0.75%2052%20L0.88%2054%20L0.62%2056%20L0.67%2058%20L1.34%2060%20L2.31%2062%20L2.64%2064%20L2.08%2066%20L1.86%2068%20L2.35%2070%20L2.03%2072%20L1.23%2074%20L2%2076%20L2.07%2078%20L1.5%2080%20L1.64%2082%20L1.38%2084%20L1.21%2086%20L0.88%2088%20L0.88%2090%20L0.37%2092%20L0.86%2094%20L0.42%2096%20L0.25%2098%20L0.71%20100%20L0.83%20102%20L1.3%20104%20L0.74%20106%20L1.75%20108%20L1.7%20110%20L1.3%20112%20L0.75%20114%20L1.38%20116%20L1.46%20118%20L1.7%20120%20L2.62%20122%20L1.83%20124%20L2.68%20126%20L2.77%20128%20L1.83%20130%20L1.25%20132%20L1.84%20134%20L0.96%20136%20L1.12%20138%20L0.9%20140%20L1.96%20142%20L1%20144%20L1.04%20146%20L1.66%20148%20L0.65%20150%20L0.85%20152%20L0.28%20154%20L0.35%20156%20L0.35%20158%20L1.07%20160%20L1.13%20162%20L1.73%20164%20L1.44%20166%20L1.88%20168%20L1.63%20170%20L1.17%20172%20L1.71%20174%20L1.2%20176%20L1.36%20178%20L2.19%20180%20L2.69%20182%20L2.52%20184%20L2.89%20186%20L2.24%20188%20L1.67%20190%20L1.85%20192%20L1.16%20194%20L0.62%20196%20L0.97%20198%20L1.29%20200%20L1.69%20202%20L0.85%20204%20L0.8%20206%20L0.69%20208%20L0.89%20210%20L0.29%20212%20L0.24%20214%20L0.86%20216%20L0.88%20218%20L0.95%20220%20L1.14%20222%20L1.04%20224%20L1.24%20226%20L1.54%20228%20L2.24%20230%20L1.36%20232%20L2.02%20234%20L1.85%20236%20L1.3%20238%20L1.51%20240%20L9%20240%20V0%20Z%22%2F%3E%3C%2Fsvg%3E"),url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%209%20240%22%20preserveAspectRatio%3D%22none%22%3E%3Cpath%20fill%3D%22black%22%20d%3D%22M0%200%20H9%20L7.57%200%20L7.87%202%20L7.5%204%20L6.53%206%20L6.46%208%20L6.62%2010%20L7.01%2012%20L7.27%2014%20L7.66%2016%20L7.67%2018%20L7.24%2020%20L7.01%2022%20L6.97%2024%20L6.78%2026%20L6.66%2028%20L6.68%2030%20L7.02%2032%20L6.95%2034%20L7.88%2036%20L7.19%2038%20L8.54%2040%20L8.34%2042%20L8.27%2044%20L8.42%2046%20L8.87%2048%20L8.42%2050%20L8.56%2052%20L8.39%2054%20L8.43%2056%20L7.65%2058%20L7.55%2060%20L7.73%2062%20L8.76%2064%20L8.72%2066%20L8.57%2068%20L8.86%2070%20L7.83%2072%20L7.99%2074%20L7.58%2076%20L7.5%2078%20L7.55%2080%20L6.76%2082%20L6.86%2084%20L7.4%2086%20L7.48%2088%20L6.65%2090%20L7.84%2092%20L6.8%2094%20L7.08%2096%20L6.79%2098%20L7.34%20100%20L7.49%20102%20L6.33%20104%20L7.19%20106%20L6.91%20108%20L7.66%20110%20L7.27%20112%20L8.3%20114%20L7.9%20116%20L8.33%20118%20L8.47%20120%20L8.97%20122%20L8.54%20124%20L8.09%20126%20L8.59%20128%20L8.35%20130%20L7.5%20132%20L8%20134%20L7.89%20136%20L8.43%20138%20L7.98%20140%20L8.46%20142%20L8.38%20144%20L8.72%20146%20L8.02%20148%20L8.27%20150%20L7.93%20152%20L7.16%20154%20L6.47%20156%20L6.64%20158%20L6.67%20160%20L6.43%20162%20L7.1%20164%20L7%20166%20L7.61%20168%20L7.84%20170%20L6.87%20172%20L7.5%20174%20L6.74%20176%20L6.69%20178%20L7.29%20180%20L7.34%20182%20L7.39%20184%20L7.81%20186%20L7.71%20188%20L8.15%20190%20L7.63%20192%20L8.21%20194%20L8.73%20196%20L8.4%20198%20L8.61%20200%20L8.04%20202%20L7.86%20204%20L8.42%20206%20L8.08%20208%20L8.51%20210%20L8.35%20212%20L8.24%20214%20L8.67%20216%20L7.99%20218%20L8.25%20220%20L8.3%20222%20L8.46%20224%20L7.33%20226%20L7.52%20228%20L7.14%20230%20L6.86%20232%20L7.23%20234%20L6.59%20236%20L7.4%20238%20L7.54%20240%20L0%20240%20Z%22%2F%3E%3C%2Fsvg%3E"),linear-gradient(#000,#000);
 --tp-mask-size:100% 12px,100% 12px,9px calc(100% - 22px),9px calc(100% - 22px),calc(100% - 16px) calc(100% - 22px);
 --tp-mask-position:top center,bottom center,left center,right center,center;
 --tp-circle:url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%20100%20100%22%20preserveAspectRatio%3D%22none%22%3E%3Cpath%20fill%3D%22black%22%20d%3D%22M99.05%2050%20L99.06%2052.14%20L98.63%2054.25%20L98.05%2056.33%20L98.12%2058.48%20L98%2060.64%20L96.32%2062.41%20L95.44%2064.33%20L95.02%2066.39%20L94.53%2068.45%20L94.29%2070.65%20L92.87%2072.32%20L92.57%2074.58%20L91.31%2076.32%20L90.35%2078.25%20L88.95%2079.88%20L87.08%2081.11%20L85.71%2082.73%20L83.88%2083.88%20L82.2%2085.14%20L80.76%2086.66%20L79.63%2088.61%20L77.6%2089.42%20L76.13%2091.02%20L74.36%2092.2%20L72.62%2093.45%20L70.72%2094.43%20L68.4%2094.42%20L66.63%2095.7%20L64.44%2095.81%20L62.49%2096.62%20L60.45%2097.16%20L58.39%2097.57%20L56.29%2097.77%20L54.26%2098.69%20L52.14%2098.97%20L50%2099.01%20L47.87%2098.71%20L45.76%2098.47%20L43.69%2097.89%20L41.6%2097.65%20L39.69%2096.51%20L37.49%2096.67%20L35.42%2096.25%20L33.45%2095.48%20L31.47%2094.73%20L29.41%2094.16%20L27.31%2093.6%20L26%2091.57%20L24.02%2090.78%20L22.57%2089.17%20L20.51%2088.43%20L18.71%2087.29%20L16.87%2086.16%20L15.8%2084.2%20L13.58%2083.38%20L12.3%2081.64%20L10.84%2080.05%20L10.05%2077.98%20L9.05%2076.09%20L7.82%2074.35%20L7.55%2072.1%20L6.14%2070.45%20L5.03%2068.63%20L4.37%2066.61%20L3.93%2064.53%20L2.61%2062.7%20L2.01%2060.64%20L2.32%2058.41%20L1.96%2056.33%20L1.57%2054.24%20L2.23%2052.09%20L1.33%2050%20L1.77%2047.89%20L2.3%2045.83%20L1.71%2043.64%20L2.08%2041.55%20L2.13%2039.39%20L3.23%2037.47%20L3.38%2035.3%20L4.31%2033.37%20L5.42%2031.53%20L6.89%2029.9%20L7.23%2027.74%20L8%2025.75%20L8.82%2023.76%20L10.46%2022.31%20L11.6%2020.53%20L13%2018.95%20L13.67%2016.71%20L16.03%2016.03%20L17.66%2014.71%20L18.84%2012.86%20L21%2012.21%20L22.4%2010.58%20L24.31%209.67%20L25.81%208.1%20L27.25%206.3%20L29.49%206.01%20L31.28%204.81%20L33.24%203.94%20L35.3%203.39%20L37.54%203.49%20L39.61%203.11%20L41.67%202.76%20L43.78%202.73%20L45.81%202.16%20L47.86%200.94%20L50%200.69%20L52.15%200.74%20L54.23%201.66%20L56.33%201.92%20L58.42%202.22%20L60.49%202.69%20L62.55%203.16%20L64.6%203.7%20L66.58%204.44%20L68.42%205.54%20L70.57%205.88%20L72.7%206.4%20L74.38%207.77%20L75.98%209.21%20L77.84%2010.25%20L79.19%2011.96%20L80.89%2013.19%20L82.44%2014.6%20L84.26%2015.74%20L85.32%2017.64%20L87.27%2018.73%20L88.8%2020.23%20L90.13%2021.9%20L90.78%2024.02%20L91.75%2025.9%20L93.44%2027.39%20L93.5%2029.71%20L95.01%2031.36%20L95.53%2033.43%20L95.87%2035.54%20L97.07%2037.39%20L98.05%2039.35%20L98.63%2041.42%20L98.65%2043.59%20L98.87%2045.72%20L99.09%2047.86%20Z%22%2F%3E%3C%2Fsvg%3E");
 --tp-original-paper:var(--tish-paper-ivory,#f3eee6) url('/assets/tish-paper/paper/background.webp') center top/540px auto repeat;
}
body#tishTrack main.wrap::before,
body#tishTrack #trackingCard::before,body#tishTrack #trackingCard::after,
body#tishTrack .track-summary::before,body#tishTrack .track-summary::after,
body#tishTrack #paymentSummary::before,body#tishTrack #paymentSummary::after{
 content:"";position:absolute;inset:0;z-index:-1;pointer-events:none;border:0;
 background:var(--tp-original-paper);
 -webkit-mask-image:var(--tp-mask);mask-image:var(--tp-mask);
 -webkit-mask-size:var(--tp-mask-size);mask-size:var(--tp-mask-size);
 -webkit-mask-position:var(--tp-mask-position);mask-position:var(--tp-mask-position);
 -webkit-mask-repeat:no-repeat;mask-repeat:no-repeat;
 clip-path:none;box-shadow:none;
}
body#tishTrack main.wrap::before{inset:4px -3px 5px;z-index:-2;background:var(--tp-original-paper);filter:drop-shadow(0 3px 2px #6c462328)}
body#tishTrack #trackingCard::before,body#tishTrack .track-summary::before,body#tishTrack #paymentSummary::before{
 inset:-1px;z-index:-2;background:#fff9ef;
}
body#tishTrack #trackingCard::after{background:var(--tp-original-paper)}
body#tishTrack .track-summary::after,body#tishTrack #paymentSummary::after{
 background:linear-gradient(#fff9ed38,#fff4e626),url('/assets/tish-paper/paper/background.webp') center top/540px auto repeat;
}
body#tishTrack #trackingCard,body#tishTrack .track-summary,body#tishTrack #paymentSummary{
 filter:drop-shadow(0 3px 2px #65412436) drop-shadow(0 5px 4px #6c48251c);
}
body#tishTrack #trackingCard{padding:12px 12px 18px!important;margin-bottom:10px}
body#tishTrack .orderHead{display:block!important;padding:0 7px!important;border:0!important;text-align:start;line-height:1.35!important}
body#tishTrack .orderHead .eyebrow{display:block!important;font-size:clamp(17px,4.5vw,28px)!important;font-weight:900!important;color:var(--tp-ink)!important}
body#tishTrack .orderHead h1{display:block!important;position:relative;direction:ltr!important;text-align:inherit!important;font-size:clamp(23px,6.1vw,39px)!important;line-height:1.38!important;font-weight:900!important;margin:3px 0 8px!important;letter-spacing:-.04em;overflow-wrap:anywhere!important}
html[dir="rtl"] body#tishTrack .orderHead h1{text-align:right!important}
body#tishTrack .orderHead h1::before{content:"";display:inline-block;width:clamp(17px,6vw,35px);height:27px;background:var(--tp-rays) center/contain no-repeat;vertical-align:middle;margin-right:5px}
body#tishTrack .track-status-trigger{display:block;background:none;border:0;padding:0;margin:0;max-width:100%;font:inherit;color:inherit;cursor:pointer;filter:drop-shadow(0 3px 2px #65402450)}
body#tishTrack #label{display:inline-flex!important;align-items:center;gap:8px;padding:9px 18px!important;max-width:100%;min-height:36px;font-size:clamp(16px,4.5vw,26px)!important;line-height:1.4;font-weight:900;color:#fff9ee!important;border:0!important;border-radius:0!important;background:var(--tp-texture),#b51c11!important;background-blend-mode:multiply!important;background-size:172px 168px,auto!important;clip-path:var(--tp-ticket)}
body#tishTrack #label:is([data-order-state="ready"],[data-order-state="completed"]){background:var(--tp-texture),#268331!important;background-blend-mode:multiply!important}
body#tishTrack #label[data-order-state="loading"]{background:#766354!important}
body#tishTrack .statusDot{display:grid;place-items:center;width:21px;height:21px;flex:0 0 21px;background:#fff9ee;color:#a92417;border-radius:50%;font-size:12px}
body#tishTrack .statusDot i{display:block}
body#tishTrack #label:is([data-order-state="ready"],[data-order-state="completed"]) .statusDot{color:var(--tp-green)}
body#tishTrack .progress{padding:18px 0 19px!important}
body#tishTrack .progressLine{--dot:clamp(39px,11.8vw,66px);display:grid;grid-template-columns:repeat(4,minmax(0,1fr));align-items:start;gap:0}
body#tishTrack .progressLine::before{top:calc(var(--dot)/2);height:2px;background:#342c25}
body#tishTrack .progressItem{font-size:clamp(11px,3.25vw,18px)!important;font-weight:900;line-height:1.4!important;color:#665a50}
body#tishTrack .progressItem.on{color:var(--tp-ink)}
body#tishTrack .progressItem .dot{display:grid;place-items:center;width:var(--dot)!important;height:var(--dot)!important;margin:0 auto 7px!important;position:relative;background:var(--tp-texture),#e6d1b5!important;background-blend-mode:multiply!important;border:2px solid #fff3df!important;border-radius:49% 51% 48% 52% / 52% 48% 53% 47%!important;color:#7c6653!important;font-size:clamp(17px,5vw,29px)!important;box-shadow:0 3px 3px #65402455!important}
body#tishTrack .progressItem.on .dot{background:var(--tp-texture),#bd2115!important;background-blend-mode:multiply!important;color:#fff4e3!important;border:3px solid #fff2df!important;box-shadow:0 2px 0 #f7e8cf,0 4px 4px #51301566!important}
body#tishTrack .progressItem.current .dot{outline:2px solid var(--tp-red);outline-offset:2px}
body#tishTrack .progressItem.current .dot::before{content:"";position:absolute;left:-14px;top:-13px;width:22px;height:23px;background:var(--tp-rays) center/contain no-repeat}
body#tishTrack #paymentSummary{padding:11px 13px!important;margin:0 0 16px!important;display:flex;align-items:center;gap:9px}
body#tishTrack .paymentSummaryIcon{background:var(--tp-paper)!important;background-blend-mode:multiply!important;width:clamp(38px,10.8vw,58px);height:clamp(38px,10.8vw,58px);flex:0 0 clamp(38px,10.8vw,58px);color:var(--tp-red)!important;box-shadow:0 3px 3px #65402444;font-size:clamp(20px,5vw,28px)}
body#tishTrack .paymentSummaryText{gap:2px}
body#tishTrack .paymentSummaryText strong{font-size:clamp(16px,4.6vw,27px)!important;font-weight:900;line-height:1.3}
body#tishTrack .paymentSummaryText small{font-size:clamp(10px,3vw,16px)!important;color:#4e463d;line-height:1.5}
body#tishTrack #paymentBadge{max-width:45%;border-radius:0!important;clip-path:var(--tp-ticket);font-size:clamp(14px,4vw,23px)!important;padding:9px 15px!important;line-height:1.4}
body#tishTrack #paymentBadge[data-payment-state="paid"]{background:var(--tp-texture),#21802b!important;background-blend-mode:multiply!important;color:#fff!important;transform:rotate(-4deg)}
body#tishTrack #paymentBadge:is([data-payment-state="partial"],[data-payment-state="review"]){background:#fff1d5!important;color:#875300!important}
body#tishTrack #paymentBadge[data-payment-state="refunded"]{background:#e9e9f4!important;color:#514d79!important}
body#tishTrack .notice.show,body#tishTrack .customer-status-alert.show{margin:0 0 11px!important;padding:12px 10px!important;border:0!important;border-radius:0!important;background:var(--tp-texture),#ffdad3!important;background-blend-mode:multiply!important;clip-path:var(--tp-edge);color:#941b14!important;font-size:clamp(13px,3.8vw,22px)!important;text-align:center;font-weight:900;line-height:1.55!important}
body#tishTrack #eta.show{background:var(--tp-texture),#f7e7d0!important;background-blend-mode:multiply!important;color:#704a24!important;padding:7px 9px!important;font-size:clamp(10px,2.8vw,15px)!important}
body#tishTrack .customer-alert-controls{display:grid!important;justify-items:center;gap:5px;margin:13px 0 16px!important;text-align:center}
body#tishTrack .customer-alert-controls button{width:auto;max-width:100%;background:var(--tp-paper)!important;background-blend-mode:multiply!important;border:2px solid var(--tp-red)!important;border-radius:14px 11px 13px 10px!important;min-height:43px!important;padding:7px 13px!important;font-size:clamp(14px,3.85vw,22px)!important;font-weight:900;line-height:1.4;color:#981b13!important;box-shadow:0 3px 3px #67432944}
body#tishTrack .customer-alert-controls button[hidden]{display:none!important}
body#tishTrack .customer-alert-controls small{font-size:clamp(10px,2.9vw,15px)!important;color:#51473e;line-height:1.5}
body#tishTrack .track-summary{padding:0 14px 13px;margin:0}
body#tishTrack .track-summary .sectionTitle{position:relative;display:flex;align-items:center;justify-content:space-between;gap:6px;margin:0 -5px!important;padding:10px 5px 10px!important;border-bottom:1px solid #cab69e;box-shadow:0 4px 4px #62402516}
body#tishTrack .track-summary .sectionTitle h2{font-size:clamp(19px,5vw,30px)!important;font-weight:900;line-height:1.35}
body#tishTrack .track-summary .live{font-size:clamp(10px,2.7vw,14px)!important;color:#51473e}
body#tishTrack .track-summary .items{border-top:0!important}
body#tishTrack .track-summary .item{align-items:center;padding:11px 0!important;gap:10px;border-color:#b9a58d!important;font-weight:900;font-size:clamp(15px,4.1vw,24px)!important;line-height:1.4!important}
body#tishTrack .track-summary .item>span{min-width:0;overflow-wrap:anywhere}
body#tishTrack .track-summary .item small{font-size:clamp(10px,2.9vw,16px)!important;color:#544a40;font-weight:600;margin-top:2px}
body#tishTrack .track-summary .item b{color:#a21b13!important;font-size:clamp(17px,4.5vw,27px)!important;font-weight:900;flex-shrink:0}
body#tishTrack .track-summary .total{display:flex;align-items:center;justify-content:space-between;padding-top:12px!important;font-size:clamp(20px,5.1vw,31px)!important;font-weight:900}
body#tishTrack .track-summary .total span:last-child{color:#fff9eb!important;background:var(--tp-texture),#c51d0f!important;background-blend-mode:multiply!important;clip-path:var(--tp-ticket);padding:10px 17px!important;white-space:nowrap;font-weight:900}
body#tishTrack .footerActions{margin:12px 0 0!important}
body#tishTrack .bottom-nav{width:min(100%,646px)!important;min-height:calc(71px + env(safe-area-inset-bottom,0px))!important;padding:5px 5px calc(5px + env(safe-area-inset-bottom,0px))!important;background:var(--tp-texture),#292725!important;background-blend-mode:multiply!important;clip-path:polygon(0 3px,3% 0,7% 3px,12% 0,19% 3px,25% 0,32% 3px,39% 1px,45% 4px,52% 0,60% 3px,67% 1px,74% 3px,82% 0,90% 3px,96% 0,100% 3px,100% 100%,0 100%)}
body#tishTrack .bottom-nav .nav-btn{height:60px!important;min-height:60px!important;gap:4px!important;font-size:clamp(12px,3.25vw,18px)!important}
body#tishTrack .bottom-nav .nav-btn .tish-paper-nav-icon{display:block!important;width:clamp(27px,7.6vw,40px)!important;height:clamp(27px,7.6vw,40px)!important;max-height:none!important}
body#tishTrack .bottom-nav .nav-btn.active{background:var(--tp-texture),#c51d0f!important;background-blend-mode:multiply!important;clip-path:var(--tp-ticket)}
body#tishTrack #pwaInstallBtn.tish-paper-pin-control:not([hidden]){display:none!important}
@media(max-width:350px){body#tishTrack .wrap{width:calc(100% - 16px)!important}body#tishTrack #trackingCard{padding-inline:9px!important}body#tishTrack .track-summary{padding-inline:9px}body#tishTrack .track-brand{gap:6px}}
@media(min-width:600px){body#tishTrack #trackingCard{padding:20px!important}body#tishTrack .progress{padding-block:28px!important}body#tishTrack .track-summary{padding:0 20px 16px}}
@media print{body#tishTrack #trackingCard,body#tishTrack .track-summary{filter:none}}

/* Keep texture sizing local to the remaining textured controls, not the menu ticket assets. */
body#tishTrack :is(.statusDot,.customer-alert-controls button){background-size:172px 168px,auto!important}
body#tishTrack .track-language{filter:drop-shadow(0 3px 2px #65402444)}
body#tishTrack .customer-alert-controls #enableOrderAlerts{position:relative;justify-self:start;margin-inline-start:4px;filter:drop-shadow(0 2px 2px #795a3726)}
body#tishTrack .customer-alert-controls #enableOrderAlerts::before{content:"";position:absolute;left:-25px;top:-9px;width:23px;height:25px;background:var(--tp-rays) center/contain no-repeat;pointer-events:none}
html[dir="ltr"] body#tishTrack .customer-alert-controls #enableOrderAlerts::before{left:auto;right:-25px;transform:scaleX(-1)}
body#tishTrack .customer-alert-controls small{text-align:start;margin-inline:6px}
body#tishTrack .track-summary .sectionTitle{background:var(--tp-texture),#fff1df;background-size:172px 168px,auto;background-blend-mode:multiply}
body#tishTrack .bottom-nav{min-height:calc(74px + env(safe-area-inset-bottom,0px))!important}
body#tishTrack .bottom-nav .nav-btn{height:63px!important}
@media(max-width:360px){body#tishTrack .customer-alert-controls #enableOrderAlerts::before{display:none}body#tishTrack .track-brand img{width:52px;height:52px}}

/* The compact labels use the actual menu ticket assets at their original compact proportions.
   Pending/refund/payment-review semantics are unchanged. */
body#tishTrack .track-language .cm-language-switch{
 background:transparent url('/assets/tish-paper/paper/category-ivory.webp') center/100% 100% no-repeat!important;
 clip-path:none!important;background-blend-mode:normal!important;
}
body#tishTrack #label{
 background:transparent url('/assets/tish-paper/paper/price-ticket.webp') center/100% 100% no-repeat!important;
 background-blend-mode:normal!important;clip-path:none!important;
}
body#tishTrack #label:is([data-order-state="ready"],[data-order-state="completed"]),
body#tishTrack #paymentBadge[data-payment-state="paid"]{
 background:transparent url('/assets/tish-paper/paper/availability-green.webp') center/100% 100% no-repeat!important;
 background-blend-mode:normal!important;clip-path:none!important;
}
body#tishTrack #label[data-order-state="loading"]{background:#766354!important}
body#tishTrack .track-summary .total span:last-child{
 background:transparent url('/assets/tish-paper/paper/price-ticket.webp') center/100% 100% no-repeat!important;
 background-blend-mode:normal!important;clip-path:none!important;
}
body#tishTrack .bottom-nav .nav-btn.active{
 background:transparent url('/assets/tish-paper/paper/nav-active.webp') center/100% 100% no-repeat!important;
 background-blend-mode:normal!important;clip-path:none!important;
}
body#tishTrack .track-summary .sectionTitle{
 background:none!important;box-shadow:none!important;border-bottom:1px solid #cab69e;
}
body#tishTrack .notice.show,body#tishTrack .customer-status-alert.show{
 position:relative;isolation:isolate;background:none!important;clip-path:none!important;
 filter:drop-shadow(0 3px 2px #54362224);
}
body#tishTrack .notice.show::before,body#tishTrack .customer-status-alert.show::before{
 content:"";position:absolute;inset:0;z-index:-1;pointer-events:none;
 background:linear-gradient(#f5b5af77,#f5b5af77),url('/assets/tish-paper/paper/background.webp') center top/540px auto repeat;
 -webkit-mask-image:var(--tp-mask);mask-image:var(--tp-mask);
 -webkit-mask-size:var(--tp-mask-size);mask-size:var(--tp-mask-size);
 -webkit-mask-position:var(--tp-mask-position);mask-position:var(--tp-mask-position);
 -webkit-mask-repeat:no-repeat;mask-repeat:no-repeat;
}
body#tishTrack #eta.show::before{background:var(--tp-original-paper)}
/* Independent paper heading and circle faces, retaining the same icon sizes and state colours. */
body#tishTrack .track-summary .sectionTitle{isolation:isolate;border-bottom:0;filter:drop-shadow(0 2px 1px #63442422)}
body#tishTrack .track-summary .sectionTitle::before{
 content:"";position:absolute;inset:0 -3px;z-index:-1;pointer-events:none;
 background:var(--tp-original-paper);
 -webkit-mask-image:var(--tp-mask);mask-image:var(--tp-mask);
 -webkit-mask-size:var(--tp-mask-size);mask-size:var(--tp-mask-size);
 -webkit-mask-position:var(--tp-mask-position);mask-position:var(--tp-mask-position);
 -webkit-mask-repeat:no-repeat;mask-repeat:no-repeat;
}
body#tishTrack .progressItem .dot,body#tishTrack .paymentSummaryIcon{
 isolation:isolate;background:none!important;border-color:transparent!important;box-shadow:none!important;
 filter:drop-shadow(0 2px 2px #5436224d);
}
body#tishTrack .progressItem .dot::after,body#tishTrack .paymentSummaryIcon::after{
 content:"";position:absolute;inset:-2px;z-index:-1;pointer-events:none;
 background:var(--tp-original-paper);border:2px solid #fff3e2;
 -webkit-mask:var(--tp-circle) center/100% 100% no-repeat;mask:var(--tp-circle) center/100% 100% no-repeat;
}
body#tishTrack .paymentSummaryIcon{position:relative}
body#tishTrack .progressItem.on .dot::after{
 background:linear-gradient(#b51c11dd,#b51c11dd),url('/assets/tish-paper/paper/background.webp') center/180px auto repeat;
 background-blend-mode:multiply,normal;border:3px solid #fff0dd;
}
body#tishTrack .progressItem.on .dot{background:none!important;border-color:transparent!important;box-shadow:none!important}
body#tishTrack .progressItem.current .dot{outline:2px solid var(--tp-red);outline-offset:2px}
body#tishTrack .bottom-nav{
 background:#242322 url('/assets/tish-paper/decor/nav-background.svg') center/100% 100% no-repeat!important;
 background-blend-mode:normal!important;clip-path:none!important;
}
body#tishTrack::before{
 background:url('/assets/tish-paper/decor/red-torn-top.svg') center top/100% 100% no-repeat!important;
 background-blend-mode:normal!important;clip-path:none!important;
}


/* TISH-TRACK-V10: one torn-paper bell, direct on/off control, no popover. */
body#tishTrack .track-header-actions{display:flex;align-items:center;gap:5px;flex:0 0 auto}
body#tishTrack #enableOrderAlerts{
 appearance:none;position:relative;isolation:isolate;display:grid;place-items:center;
 flex:0 0 44px;width:44px;height:44px;padding:0;border:0!important;
 background:none!important;box-shadow:none!important;cursor:pointer;
 color:#ad2117;font-size:23px;filter:drop-shadow(0 3px 2px #5436224a);
}
body#tishTrack #enableOrderAlerts::before{
 content:"";position:absolute;inset:0;z-index:-1;pointer-events:none;
 background:url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat;
}
body#tishTrack #enableOrderAlerts[data-alert-state="off"]{color:#8b3026}
body#tishTrack #enableOrderAlerts i{line-height:1}
body#tishTrack #enableOrderAlerts:focus-visible{outline:2px solid var(--tp-red);outline-offset:2px;border-radius:50%}
body#tishTrack #enableOrderAlerts:active{transform:scale(.94)}
body#tishTrack #enableOrderAlerts:disabled{cursor:wait;opacity:.65}
body#tishTrack .track-alert-sr{position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
@media(max-width:370px){
 body#tishTrack .track-header{gap:5px;padding-inline:3px}
 body#tishTrack .track-header-actions{gap:2px}
 body#tishTrack .track-language .cm-language-switch{min-width:57px;padding-inline:7px!important;font-size:12px!important}
 body#tishTrack .track-brand img{width:46px;height:46px}
}
@media(prefers-reduced-motion:reduce){body#tishTrack #enableOrderAlerts:active{transform:none}}
</style>

<style>
.tish-prep-clock[hidden]{display:none!important}
#eta:not(.show),#tishPopupEta:empty{display:none!important}
.tish-prep-clock{display:grid;justify-items:center;margin:12px auto;color:#b32017}
.tish-prep-ring{width:clamp(112px,34vw,150px);aspect-ratio:1;border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;position:relative;isolation:isolate;background:conic-gradient(#b32017 var(--prep-progress,0%),#dfc9ae 0);text-align:center}
.tish-prep-ring::before{content:"";position:absolute;inset:7px;border-radius:50%;background:#f7ead5;z-index:-1}
.tish-prep-digits{font-size:clamp(25px,7vw,36px);font-weight:900;line-height:1.2;font-variant-numeric:tabular-nums}
.tish-prep-ring small{font-size:.68rem;color:#5a3a2b;max-width:90px;line-height:1.4}
</style>

<!-- TISH-CUSTOMER-PAPER-V2 -->
<style>
#tishPopupClose {
    width:40px !important;
    height:40px !important;
    border:0 !important;
    border-radius:0 !important;
    background:#ebd8b8 !important;
    color:#a82416 !important;
    font-size:24px !important;
    font-weight:900 !important;
    clip-path:polygon(
        4% 0,96% 4%,100% 92%,
        89% 100%,5% 96%,0 10%
    );
    transform:rotate(-3deg);
    box-shadow:0 3px 8px #0002;
}
.tish-prep-ring {
    border-radius:50% !important;
    border:7px solid #e7d2ae !important;
    outline:1px dashed #ad916b;
    outline-offset:3px;
    box-shadow:0 5px 15px #59341426;
}
.tish-prep-digits {
    font-weight:900 !important;
    font-variant-numeric:tabular-nums;
    color:#a82416 !important;
}
</style>


<style>
#tishLiveInvoiceActions[hidden] {
    display:none !important;
}
#tishLiveInvoiceActions {
    margin-top:16px;
}
#saveInvoiceImage {
    font-weight:900;
}
</style>

<!-- TISH-CUSTOMER-FINAL-V6 -->
<style>

body#tishTrack #tishPaperBell {
    width:44px;
    height:44px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    background:#e9d4b4;
    background-image:url('/assets/tish-paper/paper/background.webp');
    color:#a91c13;
    border:0;
    border-radius:0;
    font-size:20px;
    font-weight:900;
    cursor:pointer;
    clip-path:polygon(
        4% 3%,96% 0,100% 92%,
        92% 100%,3% 95%,0 12%
    );
    filter:drop-shadow(0 3px 3px #59341430);
}

body#tishTrack #tishStatusMini {
    cursor:default !important;
}

.tish-popup-alert-settings {
    display:flex;
    align-items:center;
    justify-content:center;
    gap:10px;
    padding:12px 4px;
    margin-top:10px;
    border-top:1px dashed #b79c79;
    font-size:12px;
    color:#705438;
}

body#tishTrack .tish-popup-alert-settings #enableOrderAlerts {
    width:40px;
    height:40px;
    flex-shrink:0;
    border-radius:0;
    color:#a91c13;
    background:#ead6b5;
}

body#tishTrack .tish-prep-ring {
    width:clamp(125px,38vw,165px);
    height:auto;
    aspect-ratio:1;
    box-sizing:border-box;
    border-radius:50%;
}

#tishLiveInvoiceActions {
    padding-top:14px;
    border-top:1px dashed #b79c79;
}

#saveInvoiceImage {
    background:#a91c13 !important;
    color:#fff5e5 !important;
    font-weight:900;
    border-radius:0 !important;
}

</style>

<style>
/* TISH-TRACK-PAPER-V281 */

body#tishTrack {
    --tp-mask-size:
        100% 15px,
        100% 15px,
        10px calc(100% - 28px),
        10px calc(100% - 28px),
        calc(100% - 18px) calc(100% - 28px);
}

/* Original torn red paper header */

body#tishTrack::before {
    height:15px!important;
    pointer-events:none;
}

body#tishTrack .track-header {
    padding-top:14px!important;
    padding-bottom:13px!important;
    gap:8px;
}

body#tishTrack .track-brand {
    min-width:0;
    gap:9px;
}

body#tishTrack .track-brand img {
    width:clamp(49px,14vw,76px)!important;
    height:clamp(49px,14vw,76px)!important;
    flex-shrink:0;
    filter:drop-shadow(0 3px 2px #38271966);
}

body#tishTrack .track-brand-copy strong {
    font-size:clamp(16px,4.5vw,25px)!important;
    font-weight:900!important;
    line-height:1.35;
}

body#tishTrack .track-brand-copy small {
    font-size:clamp(11px,3vw,16px)!important;
    line-height:1.5;
}

/* Main torn-paper card */

body#tishTrack main.wrap {
    width:min(calc(100% - 24px),620px)!important;
}

body#tishTrack #trackingCard {
    padding:17px 14px 20px!important;
    overflow:visible!important;
    filter:
        drop-shadow(0 4px 2px #51341d40)
        drop-shadow(0 8px 6px #76533126);
}

body#tishTrack #trackingCard::before {
    inset:-2px;
    background:#fff9ee;
}

body#tishTrack #trackingCard::after {
    background:
        linear-gradient(#fff9ee20,#fff6e418),
        url('/assets/tish-paper/paper/background.webp')
        center top/460px auto repeat;
}

/* Order heading */

body#tishTrack .orderHead {
    padding:0 5px!important;
}

body#tishTrack .orderHead .eyebrow {
    font-size:clamp(19px,5.1vw,31px)!important;
    font-weight:900!important;
    color:#252019!important;
}

body#tishTrack .orderHead h1 {
    font-size:clamp(25px,6.8vw,42px)!important;
    font-weight:900!important;
    letter-spacing:-.035em!important;
    line-height:1.35!important;
    margin:5px 0 12px!important;
}

body#tishTrack .orderHead h1::before {
    width:clamp(20px,6vw,36px);
    height:30px;
}

/* Torn order-status tickets */

body#tishTrack #label {
    padding:11px 20px!important;
    font-size:clamp(17px,4.7vw,27px)!important;
    font-weight:900!important;
    min-height:43px;
    background:
        url('/assets/tish-paper/paper/price-ticket.webp')
        center/100% 100% no-repeat!important;
}

body#tishTrack #label:is(
    [data-order-state="ready"],
    [data-order-state="completed"]
),
body#tishTrack #paymentBadge[data-payment-state="paid"] {
    background:
        linear-gradient(#298b35dd,#176b26e8),
        url('/assets/tish-paper/paper/background.webp')
        center/190px auto repeat!important;

    background-blend-mode:normal!important;
    clip-path:var(--tp-ticket)!important;
    color:#fff9ee!important;
}

body#tishTrack #label[data-order-state="loading"] {
    background:#766354!important;
}

body#tishTrack .statusDot {
    width:24px;
    height:24px;
    flex-basis:24px;
    font-size:14px;
}

/* Large paper stage icons */

body#tishTrack .progress {
    padding:26px 0 23px!important;
}

body#tishTrack .progressLine {
    --dot:clamp(42px,12.2vw,68px);
}

body#tishTrack .progressLine::before {
    height:2px;
    background:#342c25;
}

body#tishTrack .progressItem {
    font-size:clamp(11px,3.4vw,19px)!important;
    font-weight:900!important;
    line-height:1.4!important;
}

body#tishTrack .progressItem .dot {
    font-size:clamp(20px,5.5vw,31px)!important;
    margin-bottom:9px!important;
    filter:drop-shadow(0 4px 2px #54362255);
}

body#tishTrack .progressItem.on .dot::after {
    background:
        linear-gradient(#bb2418de,#a41910e8),
        url('/assets/tish-paper/paper/background.webp')
        center/170px auto repeat;
    background-blend-mode:normal;
    border:3px solid #fff1de;
}

body#tishTrack .progressItem.current .dot {
    outline:2px solid #b32017;
    outline-offset:4px;
}

/* Payment paper */

body#tishTrack #paymentSummary {
    padding:15px 12px!important;
    margin-bottom:16px!important;
    gap:10px;
    filter:
        drop-shadow(0 3px 2px #65412440)
        drop-shadow(0 6px 4px #6c48251c);
}

body#tishTrack .paymentSummaryIcon {
    width:clamp(43px,11vw,60px)!important;
    height:clamp(43px,11vw,60px)!important;
    flex-basis:clamp(43px,11vw,60px)!important;
}

body#tishTrack .paymentSummaryText {
    min-width:0;
}

body#tishTrack .paymentSummaryText strong {
    font-size:clamp(19px,4.8vw,29px)!important;
    font-weight:900!important;
    color:#252019;
}

body#tishTrack .paymentSummaryText small {
    font-size:clamp(11px,3.1vw,17px)!important;
    line-height:1.6;
}

body#tishTrack #paymentBadge {
    font-size:clamp(15px,4.1vw,24px)!important;
    font-weight:900!important;
    white-space:normal!important;
    overflow-wrap:anywhere;
    text-align:center;
    padding:11px 15px!important;
}

body#tishTrack #paymentBadge[data-payment-state="paid"] {
    transform:rotate(-4deg);
}

/* Customer status notice */

body#tishTrack #statusDescription.show {
    padding:14px 10px!important;
    font-size:clamp(14px,3.9vw,22px)!important;
    font-weight:900!important;
    line-height:1.55!important;
    margin-bottom:14px!important;
}

body#tishTrack #statusDescription.show::before {
    background:
        linear-gradient(#f5b5af88,#f5b5af88),
        url('/assets/tish-paper/paper/background.webp')
        center/460px auto repeat;
}

/* Main notification control */

body#tishTrack #tishMainAlerts {
    display:grid;
    justify-items:center;
    gap:7px;
    padding:2px 3px;
    margin:15px 0 19px;
}

body#tishTrack #tishMainAlertsButton {
    display:flex;
    align-items:center;
    justify-content:center;
    gap:9px;
    width:100%;
    max-width:100%;
    min-height:49px;
    padding:9px 12px;
    box-sizing:border-box;

    font:inherit;
    font-weight:900;
    font-size:clamp(14px,3.8vw,22px);
    line-height:1.5;

    color:#9e1b13;
    background:
        url('/assets/tish-paper/paper/category-ivory.webp')
        center/100% 100% no-repeat;

    border:2px solid #a42116;
    border-radius:13px 10px 15px 9px;
    box-shadow:0 4px 4px #65402435;
    cursor:pointer;
}

body#tishTrack #tishMainAlertsButton i {
    color:#bc801b;
    font-size:1.2em;
    flex-shrink:0;
}

body#tishTrack #tishMainAlertsButton[aria-pressed="true"] {
    color:#236b30;
    border-color:#236b30;
}

body#tishTrack #tishMainAlertsButton:disabled {
    opacity:.65;
    cursor:wait;
}

body#tishTrack #tishMainAlertsButton:focus-visible {
    outline:2px solid #ad2117;
    outline-offset:3px;
}

body#tishTrack #tishMainAlertsHint {
    color:#514438;
    font-size:clamp(11px,3.1vw,17px);
    text-align:center;
    line-height:1.5;
}

/* Independent paper order summary */

body#tishTrack .track-summary {
    padding:0 14px 15px!important;
    filter:
        drop-shadow(0 3px 2px #65412440)
        drop-shadow(0 6px 4px #6c482526);
}

body#tishTrack .track-summary::before {
    inset:-2px;
}

body#tishTrack .track-summary .sectionTitle {
    padding:13px 4px!important;
    margin:0 -5px!important;
}

body#tishTrack .track-summary .sectionTitle h2 {
    font-size:clamp(22px,5.4vw,34px)!important;
    font-weight:900!important;
    color:#252019;
}

body#tishTrack .track-summary .item {
    padding:13px 0!important;
    font-size:clamp(17px,4.4vw,26px)!important;
    font-weight:900!important;
}

body#tishTrack .track-summary .item small {
    font-size:clamp(11px,3.1vw,17px)!important;
}

body#tishTrack .track-summary .item b {
    font-size:clamp(18px,4.8vw,29px)!important;
    color:#a51e14!important;
    font-weight:900!important;
}

body#tishTrack .track-summary .total {
    padding-top:15px!important;
    font-size:clamp(23px,5.6vw,34px)!important;
}

body#tishTrack .track-summary .total span:last-child {
    padding:12px 19px!important;
    font-weight:900!important;
}

/* Preserve small mobile screens */

@media(max-width:370px) {

    body#tishTrack main.wrap {
        width:calc(100% - 16px)!important;
    }

    body#tishTrack #trackingCard {
        padding-inline:10px!important;
    }

    body#tishTrack .track-summary {
        padding-inline:10px!important;
    }

    body#tishTrack .orderHead h1 {
        font-size:23px!important;
    }

    body#tishTrack #paymentBadge {
        padding-inline:10px!important;
    }
}

@media print {
    body#tishTrack #tishMainAlerts {
        display:none!important;
    }
}

</style>


<style>
/* TISH-PAYMENT-RETRY-POPUP-V2821 */

body#tishTrack #tishPaymentRetry {
    background:none!important;
    filter:none!important;
    padding:0 3px!important;
    margin:12px 0 17px!important;
}

body#tishTrack #tishOpenRetry {
    display:flex;
    justify-content:center;
    align-items:center;
    gap:9px;
    width:100%;
    min-height:51px;
    padding:11px 17px;
    font-size:16px;
    font-weight:900;
    color:#fff7e6;
    background:transparent
        url('/assets/tish-paper/paper/nav-active.webp')
        center/100% 100% no-repeat!important;
    border:0;
    cursor:pointer;
    filter:drop-shadow(0 3px 2px #65412440);
}

body#tishTrack #tishRetryRemaining {
    display:block;
    margin:7px 0 0;
    text-align:center;
    font-size:12px;
    color:#70503a;
}

/* Modal positioned above the page and bottom navigation. */

body#tishTrack #tishRetryDialog {
    position:fixed;
    inset:0;
    margin:auto;

    width:calc(100% - 28px);
    max-width:450px;

    max-height:85vh;
    max-height:85dvh;

    box-sizing:border-box;
    overflow-y:auto;
    overscroll-behavior:contain;

    padding:26px 20px 22px;
    border:1px solid #bca384;
    border-radius:15px 11px 16px 12px;

    color:#38251d;

    background:#f3e5ce
        url('/assets/tish-paper/paper/background.webp')
        center/460px auto repeat;

    box-shadow:
        0 8px 20px #0004,
        0 18px 60px #0005;
}

body#tishTrack #tishRetryDialog:not([open]) {
    display:none!important;
}

body#tishTrack #tishRetryDialog::backdrop {
    background:rgba(31,21,15,.64);
    backdrop-filter:blur(3px);
}

/* Close button */

body#tishTrack #tishCloseRetry {
    position:sticky;
    top:0;
    float:inline-end;
    z-index:5;

    display:grid;
    place-items:center;
    width:39px;
    height:39px;
    min-height:39px;

    padding:0;
    margin:0 0 6px 8px;

    color:#a4211e;
    font-size:27px;
    font-weight:900;

    border:0;
    border-radius:0;

    background:transparent
        url('/assets/tish-paper/paper/category-ivory.webp')
        center/100% 100% no-repeat!important;
}

body#tishTrack #tishRetryDialog form {
    clear:both;
    display:grid;
    gap:13px;
}

body#tishTrack #tishRetryDialog h3 {
    font-size:21px;
    font-weight:900;
    line-height:1.5;
    color:#a4211e;
}

body#tishTrack #tishRetryDialog .tish-retry-mode {
    min-height:48px;
    box-sizing:border-box;
    padding:12px 15px;

    background:transparent
        url('/assets/tish-paper/paper/category-ivory.webp')
        center/100% 100% no-repeat;

    color:#38251d;
    font-weight:800;
}

body#tishTrack #tishRetryDialog
.tish-retry-mode:has(input:checked) {
    background:transparent
        url('/assets/tish-paper/paper/nav-active.webp')
        center/100% 100% no-repeat;

    color:#fff7e6;
}

body#tishTrack #tishRetryDialog input[type="radio"] {
    accent-color:#a4211e;
}

body#tishTrack #tishRetryDialog
input:not([type="radio"]) {
    font-size:16px;
    color:#38251d;
    background:#fff1da;
    border:1px solid #c3a98a;
    border-radius:4px;
}

body#tishTrack #tishRetryDialog input[type="file"] {
    font-size:13px;
    padding:9px;
}

body#tishTrack #tishRetryDialog
input[type="file"]::file-selector-button {
    border:0;
    background:#a4211e;
    color:#fff7e6;
    padding:8px 10px;
    font:inherit;
    font-weight:800;
    cursor:pointer;
}

body#tishTrack #tishRetryDialog button[type="submit"] {
    min-height:51px;
    font-size:16px;
}

body#tishTrack #tishRetryPopupFeedback {
    color:#a4211e;
    font-size:13px;
    font-weight:800;
    line-height:1.6;
    margin-top:10px;
    overflow-wrap:anywhere;
}

body#tishTrack #tishRetryPopupFeedback:empty {
    display:none;
}

body#tishTrack:has(#tishRetryDialog[open]) {
    overflow:hidden;
}

body#tishTrack:has(#tishRetryDialog[open])
#tishRetryFeedback {
    display:none!important;
}

@media(max-width:360px) {
    body#tishTrack #tishRetryDialog {
        padding:17px 13px;
        width:calc(100% - 18px);
    }
}

@media print {
    body#tishTrack #tishPaymentRetry {
        display:none!important;
    }
}

</style>


<style>
/* TISH-RETRY-PAPER-V2822 */

/* Original paper textures */

body#tishTrack #tishRetryDialog {
    --retry-paper:
        url('/assets/tish-paper/paper/background.webp');

    --retry-ivory:
        url('/assets/tish-paper/paper/category-ivory.webp');

    --retry-red:
        url('/assets/tish-paper/paper/nav-active.webp');

    --retry-edge:polygon(
        1% 2%, 8% 0%, 16% 2%, 24% 1%,
        33% 3%, 42% 0%, 51% 2%, 62% 1%,
        73% 3%, 82% 0%, 93% 2%, 99% 1%,
        100% 22%, 99% 48%, 100% 76%,
        99% 98%, 91% 100%, 80% 97%,
        69% 99%, 58% 97%, 47% 100%,
        36% 98%, 25% 100%, 14% 97%,
        3% 99%, 0% 98%, 1% 72%,
        0% 44%
    );

    border:0!important;
    border-radius:0!important;
    background:none!important;

    padding:24px 18px!important;

    isolation:isolate;

    box-shadow:none!important;

    filter:drop-shadow(0 9px 12px #2e1b1166);
}

/* Torn paper modal */

body#tishTrack #tishRetryDialog::before {
    content:"";
    position:absolute;
    inset:0;
    z-index:-2;

    background:
        #f4e6ce var(--retry-paper)
        center/460px auto repeat;

    clip-path:var(--retry-edge);

    pointer-events:none;
}

/* Paper fibre edges */

body#tishTrack #tishRetryDialog::after {
    content:"";
    position:absolute;
    inset:2px;
    z-index:-1;

    background:
        linear-gradient(#fff7e62b,#e0c29d12),
        var(--retry-paper)
        center/460px auto repeat;

    clip-path:var(--retry-edge);
    pointer-events:none;
}

/* Form spacing */

body#tishTrack #tishRetryDialog form {
    gap:15px!important;
}

body#tishTrack #tishRetryDialog h3 {
    font-size:22px!important;
    font-weight:900!important;
    color:#9e2116!important;
    line-height:1.5;
}

body#tishTrack #tishRetryDialog p {
    font-size:14px!important;
    font-weight:700!important;
    line-height:1.7;
}

body#tishTrack #tishRetryDialog small {
    color:#70503a!important;
    font-size:12px!important;
}

/* Paper selection cards */

body#tishTrack #tishRetryDialog .tish-retry-mode {
    position:relative;
    isolation:isolate;

    min-height:54px!important;

    background:none!important;
    border:0!important;
    border-radius:0!important;

    padding:13px 16px!important;

    font-size:15px!important;
    font-weight:800!important;

    color:#38251d!important;

    filter:drop-shadow(0 3px 2px #65412430);
}

body#tishTrack #tishRetryDialog
.tish-retry-mode::before {
    content:"";
    position:absolute;
    inset:0;
    z-index:-1;

    background:
        #f5e8d2 var(--retry-paper)
        center/310px auto repeat;

    clip-path:var(--retry-edge);
    pointer-events:none;
}

body#tishTrack #tishRetryDialog
.tish-retry-mode:has(input:checked) {
    background:none!important;
    color:#fff6e6!important;
}

body#tishTrack #tishRetryDialog
.tish-retry-mode:has(input:checked)::before {
    background:
        linear-gradient(#ad2016dd,#981a11ee),
        var(--retry-paper)
        center/250px auto repeat;
}

/* Handmade radio circles */

body#tishTrack #tishRetryDialog
input[type="radio"] {
    appearance:none!important;
    -webkit-appearance:none!important;

    width:21px!important;
    height:21px!important;
    flex:0 0 21px;

    border:2px solid #ad9272!important;
    border-radius:47% 53% 49% 51%!important;

    background:
        var(--retry-paper)
        center/100px auto repeat!important;

    margin:0!important;
    cursor:pointer;
}

body#tishTrack #tishRetryDialog
input[type="radio"]:checked {
    border-color:#fff1dc!important;
    background:
        radial-gradient(
            circle,
            #fff1dc 0 36%,
            transparent 40%
        )!important;
}

/* Field labels */

body#tishTrack #tishRetryDialog
:is(
    #tishRetrySender,
    #tishRetryReference,
    #tishRetryLast4,
    #tishRetryProof
) {
    display:grid;
    gap:7px;

    color:#432c1d;
    font-size:14px;
    font-weight:800;
}

body#tishTrack #tishRetryDialog [hidden] {
    display:none!important;
}

/* All text inputs: torn ivory paper */

body#tishTrack #tishRetryDialog
input[type="text"] {
    width:100%!important;
    min-height:53px!important;
    box-sizing:border-box;

    border:0!important;
    border-radius:0!important;

    padding:13px 17px!important;
    margin:0!important;

    font-size:16px!important;
    font-weight:700!important;

    color:#432c1d!important;

    background:
        linear-gradient(#fff6df66,#fff6df66),
        var(--retry-paper)
        center/290px auto repeat!important;

    clip-path:var(--retry-edge);

    box-shadow:none!important;
    filter:drop-shadow(0 2px 2px #65412440);

    outline:none;
}

body#tishTrack #tishRetryDialog
input[type="text"]:focus {
    background:
        linear-gradient(#fffaf099,#fffaf099),
        var(--retry-paper)
        center/290px auto repeat!important;
}

body#tishTrack #tishRetryDialog
:is(
    #tishRetrySender,
    #tishRetryReference,
    #tishRetryLast4
):focus-within {
    color:#a4211e;
    filter:drop-shadow(0 0 2px #a4211e40);
}

/* Paper upload area */

body#tishTrack #tishRetryProof {
    position:relative;
    padding:16px!important;

    background:
        var(--retry-paper)
        center/300px auto repeat!important;

    border:1px dashed #aa8e6d!important;
    border-radius:0!important;

    box-shadow:0 3px 4px #65412420;
}

body#tishTrack #tishRetryDialog
input[type="file"] {
    background:none!important;
    border:0!important;
    border-radius:0!important;

    padding:8px 0!important;
    color:#70503a!important;
    font-size:12px!important;
}

body#tishTrack #tishRetryDialog
input[type="file"]::file-selector-button {
    min-height:40px;

    padding:10px 15px;
    margin-inline-end:8px;

    background:
        var(--retry-red)
        center/100% 100% no-repeat!important;

    color:#fff6e6!important;
    border:0!important;
    border-radius:0!important;

    font-family:inherit;
    font-weight:900;
}

/* Red torn-paper submit button */

body#tishTrack #tishRetryDialog
button[type="submit"] {
    min-height:55px!important;

    background:
        var(--retry-red)
        center/100% 100% no-repeat!important;

    border:0!important;
    border-radius:0!important;

    color:#fff6e6!important;

    font-size:16px!important;
    font-weight:900!important;

    filter:drop-shadow(0 4px 3px #65412444);
}

/* Circular paper close button */

body#tishTrack #tishCloseRetry {
    width:43px!important;
    height:43px!important;

    background:
        url('/assets/tish-paper/paper/product-disc.webp')
        center/100% 100% no-repeat!important;

    color:#a4211e!important;

    border:0!important;
    border-radius:0!important;

    font-size:28px!important;

    filter:drop-shadow(0 3px 2px #65412444);
}

/* Keyboard accessibility */

body#tishTrack #tishRetryDialog
button:focus-visible,
body#tishTrack #tishRetryDialog
input[type="radio"]:focus-visible,
body#tishTrack #tishRetryDialog
input[type="file"]:focus-visible {
    outline:2px solid #a4211e!important;
    outline-offset:3px!important;
}

@media(max-width:360px) {
    body#tishTrack #tishRetryDialog {
        padding:18px 12px!important;
    }

    body#tishTrack #tishRetryDialog h3 {
        font-size:19px!important;
    }
}

</style>


<style>
/* TISH-CUSTOMER-RETRY-RESULT-V283 */

body#tishTrack #tishRetryFeedback:not(:empty) {
    padding:12px 14px;
    margin:0 0 15px;
    font-size:13px;
    font-weight:800;
    line-height:1.75;
    color:#8f2117;
    text-align:center;

    background:
        linear-gradient(#f5c1ad70,#f5c1ad70),
        url('/assets/tish-paper/paper/background.webp')
        center/360px auto repeat;

    clip-path:var(--tp-edge);

    filter:drop-shadow(0 3px 2px #65412433);
}

body#tishTrack #tishRetryFeedback:empty {
    display:none!important;
}

</style>


<style>
/* TISH-INVOICE-PAPER-V285 */

/* Hide the redundant invoice preview link.
   Keep its route available for other integrations. */

body#tishTrack #tishLiveInvoiceActions a:not(#invoiceImageDownload):not(#invoiceImageOpen) {
    display:none!important;
}

/* Paper invoice action area */

body#tishTrack #tishLiveInvoiceActions {
    display:block!important;
    padding:15px 2px 5px!important;
    margin-top:14px!important;

    border-top:1px dashed #b79c79!important;
    background:none!important;
}

body#tishTrack #tishLiveInvoiceActions[hidden] {
    display:none!important;
}

/* Original TISH red paper texture */

body#tishTrack #saveInvoiceImage {
    position:relative;
    isolation:isolate;

    display:flex!important;
    align-items:center;
    justify-content:center;
    flex-direction:row!important;
    gap:10px!important;

    width:100%!important;
    min-height:58px!important;
    box-sizing:border-box;

    padding:15px 20px!important;
    margin:0!important;

    background:none!important;
    border:0!important;
    border-radius:0!important;

    color:#fff5e5!important;

    font:inherit;
    font-size:clamp(15px,4.3vw,22px)!important;
    font-weight:900!important;
    line-height:1.5!important;

    box-shadow:none!important;
    filter:drop-shadow(0 4px 3px #65412444);

    cursor:pointer;

    transition:transform .15s ease,
               filter .15s ease;
}

/* Torn red paper behind the text */

body#tishTrack #saveInvoiceImage::before {
    content:"";
    position:absolute;
    inset:0;
    z-index:-1;

    background:
        url('/assets/tish-paper/paper/price-ticket.webp')
        center/100% 100% no-repeat;

    pointer-events:none;
}

body#tishTrack #saveInvoiceImage i {
    font-size:22px!important;
    color:#fff5e5!important;
    flex-shrink:0;
}

body#tishTrack #saveInvoiceImage:active {
    transform:scale(.97);
}

body#tishTrack #saveInvoiceImage:focus-visible {
    outline:2px solid #a4211e;
    outline-offset:4px;
}

body#tishTrack #saveInvoiceImage:disabled {
    opacity:.6;
    cursor:wait;
    transform:none;
}

@media(prefers-reduced-motion:reduce) {
    body#tishTrack #saveInvoiceImage {
        transition:none;
    }

    body#tishTrack #saveInvoiceImage:active {
        transform:none;
    }
}

@media print {
    body#tishTrack #tishLiveInvoiceActions {
        display:none!important;
    }
}

</style>


<style>
body .tish-track-back-row {
    display:flex;
    justify-content:flex-end;
    align-items:center;
    margin:0 0 10px;
    min-width:0;
}
body #tishTrackBack.tish-track-back-link {
    display:inline-flex !important;
    align-items:center;
    justify-content:center;
    gap:7px;
    min-height:44px;
    padding:6px 17px;
    text-decoration:none;
    color:#a91c13 !important;
    font-weight:900;
    font-size:14px;
    line-height:1.3;
    background:#eddfc5 url('/assets/tish-paper/paper/category-ivory.webp') center/100% 100% no-repeat;
    border:0;
    border-radius:0;
    box-shadow:0 2px 4px #42261525;
    clip-path:polygon(2% 5%,24% 1%,44% 5%,66% 0,98% 4%,100% 48%,98% 96%,71% 99%,46% 95%,23% 100%,1% 96%,0 50%);
}
body #tishTrackBack:focus-visible {outline:2px solid #a91c13;outline-offset:-4px;}
body #tishTrackBack:active {opacity:.8;}
</style>

<style>
/* TISH-INVOICE-DIALOG-V3 */
body #tishInvoicePngPanel {
    position:fixed !important;
    inset:0 !important;
    width:min(94vw,480px) !important;
    max-width:94vw !important;
    height:fit-content !important;
    max-height:85vh !important;
    max-height:85dvh !important;
    margin:auto !important;
    padding:16px !important;
    box-sizing:border-box !important;
    overflow:auto !important;
    overscroll-behavior:contain;
    color:#26201b !important;
    background:#f4e5cc url('/assets/tish-paper/paper/background.webp') center/cover !important;
    border:2px solid #a91c13 !important;
    border-radius:12px !important;
    box-shadow:0 10px 48px #0008 !important;
    z-index:2147483647 !important;
    transform:none !important;
    opacity:1 !important;
    visibility:visible !important;
    pointer-events:auto !important;
    text-align:center !important;
    font:700 14px/1.6 Cairo,Tajawal,Arial,sans-serif !important;
}
body #tishInvoicePngPanel:not([open]) {display:none !important;}
body #tishInvoicePngPanel[open] {display:block !important;}
body #tishInvoicePngPanel::backdrop {background:rgba(25,18,15,.76);}
body #tishInvoicePngPanel[data-fallback][open] {box-shadow:0 0 0 100vmax #211814cc !important;}
body #tishInvoicePngPanel .tish-dialog-header {
    display:flex !important; align-items:center !important;
    justify-content:space-between !important; gap:12px !important;
    margin-bottom:12px !important;
}
body #tishInvoicePngPanel .tish-dialog-title {font-size:19px !important; font-weight:900 !important;}
body #tishInvoicePngPanel .tish-png-action,
body #tishInvoicePngPanel #tishInvoicePngClose {
    min-height:44px !important;
    box-sizing:border-box !important;
    align-items:center !important; justify-content:center !important;
    gap:8px !important;
    margin:5px 0 !important; padding:10px 12px !important;
    color:#a91c13 !important; background:#fff3de !important;
    border:1px solid #a91c13 !important; border-radius:6px !important;
    font:900 14px/1.5 Cairo,Tajawal,Arial,sans-serif !important;
    text-decoration:none !important; text-align:center !important;
    opacity:1 !important; visibility:visible !important; pointer-events:auto !important;
    position:relative !important; inset:auto !important; transform:none !important;
    height:auto !important; overflow:visible !important;
}
body #tishInvoicePngPanel .tish-png-action {width:100% !important; max-width:100% !important;}
body #tishInvoicePngPanel #tishInvoicePngClose {width:44px !important; flex:0 0 44px !important; display:flex !important;}
body #tishInvoicePngPanel #tishInvoicePngDownload {background:#a91c13 !important;color:white !important;}
body #tishInvoicePngPanel #tishInvoicePngPreview {
    width:100% !important; max-width:100% !important; height:auto !important;
    max-height:none !important; object-fit:contain !important; margin:12px 0 !important;
    pointer-events:auto !important; -webkit-touch-callout:default !important;
    user-select:auto !important; border:1px solid #bda486 !important;
    position:static !important; transform:none !important; opacity:1 !important;
}
body #tishInvoicePngPanel [hidden] {display:none !important;}
body #tishInvoicePngPanel #tishInvoicePngHint,
body #tishInvoicePngFeedback {color:#554231 !important; font-size:13px !important; line-height:1.6 !important;}
</style>

<style>
/* TISH-PAID-PAPER-V8 */
html body.tish-paper.tish-paper-track #paymentBadge[data-payment-state="paid"],
html body #paymentBadge[data-payment-state="paid"] {
    background-color:#257d35 !important;
    background-image:linear-gradient(rgba(15,83,31,.36),rgba(15,83,31,.36)),url('/assets/tish-paper/paper/availability-green.webp') !important;
    background-size:100% 100%,100% 100% !important;
    background-position:center !important;
    background-repeat:no-repeat !important;
    background-blend-mode:normal !important;
    color:#fff !important;
    -webkit-text-fill-color:#fff !important;
    font-weight:900 !important;
    opacity:1 !important;
    filter:none !important;
    border:0 !important;
    border-radius:0 !important;
    clip-path:polygon(1% 7%,15% 2%,33% 5%,51% 0,72% 4%,98% 2%,100% 28%,98% 54%,100% 94%,76% 98%,53% 95%,29% 100%,1% 96%,2% 65%,0 39%);
}
</style>

<style id="tish-paid-paper-v50883">
/* TISH-CUSTOMER-PAID-PAPER-V50883 */
html body#tishTrack #paymentBadge[data-payment-state="paid"],
html body.tish-paper.tish-paper-track #paymentBadge[data-payment-state="paid"]{
    display:inline-flex!important;align-items:center;justify-content:center;
    background:transparent url('{{ asset('assets/tish-paper/paper/availability-green.webp') }}') center/100% 100% no-repeat!important;
    background-blend-mode:normal!important;
    color:#fff!important;font-weight:900!important;
    border:0!important;border-radius:0!important;box-shadow:none!important;
    clip-path:none!important;-webkit-mask:none!important;mask:none!important;
    min-width:78px;padding:9px 19px!important;line-height:1.4;
    text-align:center;text-shadow:0 1px 2px #163e2290;
}
</style>

</head>
<body id="tishTrack" class="tish-paper tish-paper-track">
    @if($appDownloadUrl || $websiteUrl)
        <div class="appBar">
            <div class="wrap appBarInner">
                <span class="appHint">
                    <span aria-hidden="true">📱</span>
                    <span>اطلب أسرع من تطبيق {{ $brandName }}</span>
                </span>
                <div class="appLinks">
                    @if($websiteUrl)
                        <a class="appLink websiteLink" href="{{ $websiteUrl }}" target="_blank" rel="noopener">
                            @if($brandLogo)
                                <img src="{{ $brandLogo }}" alt="">
                            @endif
                            <span>الموقع</span>
                        </a>
                    @endif
                    @if($appDownloadUrl)
                        <a class="appLink downloadLink" href="{{ $appDownloadUrl }}" target="_blank" rel="noopener">
                            تحميل التطبيق <span aria-hidden="true">↓</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif
    <header class="wrap track-header">
        <a class="track-brand" href="{{ route('customer-menu.show', $location->code) }}" aria-label="الرئيسية">
            <img src="{{ asset('assets/tish-paper/brand/logo-disc.webp') }}" alt="" width="65" height="65">
            <span class="track-brand-copy">
                <strong>{{ $branding['name'] ?? $brandName }}</strong>
                <small>{{ $location->name }}</small>
            </span>
        </a>
        <div class="track-header-actions">
            
<button type="button" id="tishPaperBell"
        aria-label="إشعارات الطلب"
        aria-haspopup="dialog"
        aria-controls="tishStatusOverlay">
    <i class="fa-solid fa-bell" aria-hidden="true"></i>
</button>

            <span class="track-alert-sr" id="alertPermissionHint" role="status" aria-live="polite">التنبيهات غير مفعّلة.</span>
            <div class="track-language" data-cm-language-host></div>
        </div>
    </header>

    <main class="wrap" style="padding-bottom:12px">
        <section class="card" id="trackingCard">

            {{-- TISH-TRACK-BACK-V1 --}}
            <div class="tish-track-back-row">
                <a id="tishTrackBack" class="tish-track-back-link"
                   href="{{ route('customer-menu.my-orders', $order->location->code) }}"
                   aria-label="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Back to previous page' : 'الرجوع للصفحة السابقة' }}">
                    <i class="fa-solid {{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'fa-arrow-left' : 'fa-arrow-right' }}" aria-hidden="true"></i>
                    <span>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Back' : 'رجوع' }}</span>
                </a>
            </div>

            <div class="orderHead">
                <div>
                    <span class="eyebrow">تفاصيل الطلب</span>
                    <h1><bdi>{{ $order->order_number }}#</bdi></h1>
                </div>
                <div class="track-status-trigger" id="tishStatusMini">
                <span class="status" id="label" data-order-state="loading" aria-live="polite">
                    <span class="statusDot" aria-hidden="true"><i id="trackStateIcon" class="fa-solid fa-bag-shopping"></i></span>
                    <span id="tishStatusMiniText">جاري تحديث الحالة</span>
                </span>
                </div>
            </div>

            <div class="progress" aria-label="مراحل الطلب">
                <div class="progressLine">
                    <div class="progressItem on" data-stage="0">
                        <span class="dot"><i class="fa-solid fa-bag-shopping"></i></span>
                        <span>تم الاستلام</span>
                    </div>
                    <div class="progressItem" data-stage="1">
                        <span class="dot"><i class="fa-solid fa-check"></i></span>
                        <span>تم التأكيد</span>
                    </div>
                    <div class="progressItem" data-stage="2">
                        <span class="dot"><i class="fa-solid fa-fire-burner"></i></span>
                        <span>قيد التحضير</span>
                    </div>
                    <div class="progressItem" data-stage="3">
                        <span class="dot"><i class="fa-solid fa-house"></i></span>
                        <span>جاهز</span>
                    </div>
                </div>
            </div>

            <style>
                body#tishTrack #paymentBadge[data-payment-state="rejected"] {
                    background:#f4d8ce!important;
                    color:#981b13!important;
                    transform:none!important;
                    font-weight:900!important;
                }
            </style>

            <div class="paymentSummary" id="paymentSummary" aria-live="polite" aria-atomic="true">
                <div class="paymentSummaryIcon" aria-hidden="true"><i class="fa-solid fa-credit-card"></i></div>
                <div class="paymentSummaryText">
                    <strong>حالة الدفع</strong>
                    <small id="paymentDescription">يتم تحديث حالة الدفع تلقائيًا.</small>
                </div>
                <span class="paymentSummaryBadge" id="paymentBadge" data-payment-state="unknown">جاري التحديث</span>
            </div>

            {{-- TISH-LATE-PROOF-V276 --}}
            <section id="tishLateProof" hidden>
                <form id="tishLateProofForm"
                    method="POST"
                    enctype="multipart/form-data"
                    action="{{ route('customer-menu.payment-proof', ['token' => $order->public_token]) }}">

                    @csrf

                    <strong>إرفاق إثبات التحويل</strong>

                    <p>يمكنك إرفاق إشعار الدفع دون إنشاء طلب جديد.</p>

                    <label class="tish-late-proof-picker">
                        <i class="fa-solid fa-cloud-arrow-up"
                            aria-hidden="true"></i>

                        <span>اختر صورة أو PDF</span>

                        <input type="file"
                            name="payment_proof"
                            accept=".jpg,.jpeg,.png,.webp,.pdf"
                            required>
                    </label>

                    <small>الحد الأقصى 5 ميجابايت</small>

                    <button type="submit">
                        إرسال إثبات الدفع
                    </button>
                </form>
            </section>

            <div id="tishLateProofFeedback"
                role="status" aria-live="polite"></div>

            <style>
                #tishLateProof[hidden] {
                    display:none!important;
                }

                #tishLateProof {
                    padding:20px;
                    margin:0 0 14px;
                    background:url('/assets/tish-paper/paper/category-ivory.webp')
                        center/100% 100% no-repeat;
                    color:#38251d;
                }

                #tishLateProof form {
                    display:grid;
                    gap:10px;
                }

                #tishLateProof strong {
                    font-size:1.05rem;
                    font-weight:900;
                    color:#a4211e;
                }

                #tishLateProof p,
                #tishLateProof small {
                    font-size:.82rem;
                    color:#625044;
                    margin:0;
                }

                #tishLateProof .tish-late-proof-picker {
                    display:grid;
                    justify-items:center;
                    text-align:center;
                    gap:8px;
                    padding:16px;
                    border:1px dashed #ac9276;
                    color:#a4211e;
                    cursor:pointer;
                }

                #tishLateProof input {
                    width:100%;
                    max-width:100%;
                    font-size:.78rem;
                    color:#38251d;
                }

                #tishLateProof button {
                    min-height:48px;
                    border:0;
                    background:transparent
                        url('/assets/tish-paper/paper/nav-active.webp')
                        center/100% 100% no-repeat;
                    color:#fff7e6;
                    font:inherit;
                    font-weight:900;
                    cursor:pointer;
                }

                #tishLateProof button:disabled {
                    opacity:.55;
                    cursor:wait;
                }

                #tishLateProofFeedback {
                    color:#625044;
                    font-size:.85rem;
                    line-height:1.6;
                    overflow-wrap:anywhere;
                }

                #tishLateProofFeedback:empty {
                    display:none;
                }
            </style>


            {{-- TISH-PAYMENT-RETRY-V282 --}}

            <section id="tishPaymentRetry" hidden>

                {{-- TISH-PAYMENT-RETRY-POPUP-V2821 --}}

                <button type="button"
                    id="tishOpenRetry"
                    aria-haspopup="dialog"
                    aria-controls="tishRetryDialog">

                    <i class="fa-solid fa-rotate-right"
                        aria-hidden="true"></i>

                    <span
                        data-retry-ar="إعادة تقديم الحوالة"
                        data-retry-en="Resubmit transfer">
                    </span>

                </button>

                <small id="tishRetryRemaining"
                    data-retry-ar="متبقي لديك محاولة إضافية واحدة فقط."
                    data-retry-en="You have one additional attempt remaining.">
                </small>

                <dialog id="tishRetryDialog"
                    aria-labelledby="tishRetryDialogTitle">

                    <button type="button"
                        id="tishCloseRetry"
                        aria-label="إغلاق">
                        ×
                    </button>

                <form id="tishPaymentRetryForm"
                    method="POST"
                    enctype="multipart/form-data"
                    action="{{ route('customer-menu.payment-retry', ['token' => $order->public_token]) }}">

                    @csrf

                    <h3 id="tishRetryDialogTitle"
                        data-retry-ar="إعادة تقديم إثبات التحويل"
                        data-retry-en="Resubmit transfer evidence"></h3>

                    <p data-retry-ar="يمكنك إعادة تقديم الحوالة مرة واحدة فقط."
                        data-retry-en="You can resubmit your transfer only once."></p>

                    <small data-retry-ar="لا تحول المبلغ مرة أخرى إذا كنت قد أرسلته بالفعل."
                        data-retry-en="Do not send the amount again if you already transferred it."></small>

                    <fieldset id="tishRetryModes">

                        @foreach(['upload','reference','manual'] as $mode)

                            <label class="tish-retry-mode"
                                data-mode="{{ $mode }}">

                                <input type="radio"
                                    name="payment_evidence_mode"
                                    value="{{ $mode }}"
                                    disabled>

                                <span></span>

                            </label>

                        @endforeach

                    </fieldset>

                    <label id="tishRetrySender" hidden>
                        <span data-retry-ar="اسم صاحب الحساب"
                            data-retry-en="Sender's account name"></span>

                        <input type="text"
                            name="sender_name"
                            maxlength="150"
                            autocomplete="off"
                            disabled>
                    </label>

                    <label id="tishRetryReference" hidden>
                        <span data-retry-ar="الرقم المرجعي"
                            data-retry-en="Transaction reference"></span>

                        <input type="text"
                            name="payment_reference"
                            maxlength="120"
                            autocomplete="off"
                            disabled>
                    </label>

                    <label id="tishRetryLast4" hidden>
                        <span data-retry-ar="آخر أربعة أرقام (اختياري)"
                            data-retry-en="Last 4 digits (optional)"></span>

                        <input type="text"
                            name="sender_account_last4"
                            inputmode="numeric"
                            pattern="[0-9]{4}"
                            maxlength="4"
                            autocomplete="off"
                            disabled>
                    </label>

                    <label id="tishRetryProof" hidden>
                        <span data-retry-ar="إرفاق صورة أو PDF"
                            data-retry-en="Attach image or PDF"></span>

                        <input type="file"
                            name="payment_proof"
                            accept=".jpg,.jpeg,.png,.webp,.pdf"
                            disabled>
                        <small>Max 5 MB</small>
                    </label>

                    <button type="submit"
                        data-retry-ar="إعادة إرسال الحوالة للتحقق"
                        data-retry-en="Resubmit transfer for review">
                    </button>

                </form>

                    <div id="tishRetryPopupFeedback"
                        role="status"
                        aria-live="polite"></div>

                </dialog>

            </section>

            <div id="tishRetryFeedback"
                role="status"
                aria-live="polite"></div>

            <style>
                body#tishTrack #tishPaymentRetry {
                    padding:18px;
                    margin:0 0 18px;
                    color:#38251d;
                    background:url('/assets/tish-paper/paper/category-ivory.webp')
                        center/100% 100% no-repeat;
                    filter:drop-shadow(0 4px 3px #65412430);
                }

                body#tishTrack #tishPaymentRetry [hidden],
                body#tishTrack #tishPaymentRetry[hidden] {
                    display:none!important;
                }

                #tishPaymentRetry form {
                    display:grid;
                    gap:12px;
                }

                #tishPaymentRetry h3 {
                    color:#a4211e;
                    font-weight:900;
                    margin:0;
                }

                #tishPaymentRetry p,
                #tishPaymentRetry small {
                    line-height:1.7;
                    margin:0;
                    color:#70503a;
                }

                #tishRetryModes {
                    display:grid;
                    gap:8px;
                    min-width:0;
                    border:0;
                    padding:0;
                    margin:0;
                }

                #tishPaymentRetry .tish-retry-mode {
                    display:flex;
                    align-items:center;
                    gap:8px;
                    padding:13px;
                    cursor:pointer;
                    background:#f9ecd5;
                    color:#38251d;
                }

                #tishPaymentRetry .tish-retry-mode:has(input:checked) {
                    background:url('/assets/tish-paper/paper/nav-active.webp')
                        center/100% 100% no-repeat;
                    color:#fff7e6;
                }

                #tishPaymentRetry input:not([type="radio"]) {
                    display:block;
                    width:100%;
                    min-width:0;
                    box-sizing:border-box;
                    min-height:45px;
                    border:1px solid #bca384;
                    background:#fff4df;
                    color:#38251d;
                    font:inherit;
                    padding:10px;
                    margin-top:5px;
                }

                #tishPaymentRetry button {
                    min-height:49px;
                    background:url('/assets/tish-paper/paper/nav-active.webp')
                        center/100% 100% no-repeat;
                    border:0;
                    color:#fff7e6;
                    font:inherit;
                    font-weight:900;
                    cursor:pointer;
                }

                #tishPaymentRetry button:disabled {
                    opacity:.55;
                    cursor:wait;
                }

                #tishRetryFeedback {
                    color:#70503a;
                    font-weight:800;
                    line-height:1.6;
                    overflow-wrap:anywhere;
                }

                #tishRetryFeedback:empty {
                    display:none;
                }
            </style>

            <div class="notice" id="statusDescription"></div>
            <div class="tish-prep-clock" id="tishMainPrepClock" hidden>
                <div class="tish-prep-ring" role="timer" aria-live="off">
                    <strong class="tish-prep-digits" dir="ltr">--:--</strong>
                    <small>الوقت التقديري المتبقي</small>
                </div>
            </div>
            <div class="notice" id="eta"></div>
            <div class="customer-status-alert" id="customerStatusAlert" role="status" aria-live="polite"></div>

            <div class="notice" id="customerMessage"></div>


            {{-- TISH-TRACK-PAPER-V281 --}}
            <section id="tishMainAlerts">

                <button type="button"
                    id="tishMainAlertsButton"
                    aria-pressed="false"
                    aria-describedby="tishMainAlertsHint"
                    disabled>

                    <i class="fa-solid fa-bell"
                        aria-hidden="true"></i>

                    <span id="tishMainAlertsText">
                        تفعيل صوت وإشعارات الطلب
                    </span>

                </button>

                <small id="tishMainAlertsHint">
                    فعّل التنبيهات لتسمع صوتًا عند تغيّر حالة الطلب.
                </small>

            </section>

            <div class="track-summary">
            <div class="sectionTitle">
                <h2>ملخص الطلب</h2>
                <span class="live">تحديث تلقائي</span>
            </div>
            
<div class="items tish-receipt-v5">

    <div class="tish-receipt-row tish-receipt-head">
        <span>الصنف</span>
        <span>الكمية</span>
        <span>السعر</span>
    </div>

    @foreach($displayOrderItems as $item)

        @php
            $qty = (float) $item->quantity;
            $addons = $item->modifiers;

            $addonUnitTotal = (float) $addons
                ->sum('total_delta_snapshot');

            $baseTotal = round(
                (float) $item->line_total
                - ($addonUnitTotal * $qty), 2
            );

            $formatQty = static fn ($value) =>
                rtrim(rtrim(number_format(
                    (float) $value, 3, '.', ''
                ), '0'), '.');
        @endphp

        <div class="tish-receipt-group">

            <div class="tish-receipt-row tish-receipt-main">

                <span>
                    {{ $item->product
                        ? \App\Support\CustomerMenuLanguage::name(
                            $item->product->name,
                            $item->product->name_ar
                        )
                        : $item->product_name }}
                </span>

                <bdi>{{ $formatQty($qty) }}</bdi>

                <bdi>
                    {{ $menuCurrencySymbol }}
                    {{ number_format($baseTotal, 2) }}
                </bdi>

            </div>

            @foreach($addons as $addon)

                <div class="tish-receipt-row tish-receipt-addon">

                    <span>
                        + {{ $addon->modifier_name_snapshot }}
                    </span>

                    <bdi>
                        {{ $formatQty(
                            (float) $addon->quantity * $qty
                        ) }}
                    </bdi>

                    <bdi>
                        {{ $menuCurrencySymbol }}
                        {{ number_format(
                            (float) $addon->total_delta_snapshot
                            * $qty, 2
                        ) }}
                    </bdi>

                </div>

            @endforeach

        </div>

    @endforeach

</div>

<div class="total">
                <span>الإجمالي</span>
                <span><bdi>{{ $menuCurrencySymbol }} {{ number_format($order->total_amount,2) }}</bdi></span>
            </div>

            </div>

            <div class="footerActions" id="tishLiveInvoiceActions" hidden>
                    <button class="action secondary" id="saveInvoiceImage" type="button"><i class="fa-solid fa-download" aria-hidden="true"></i> حفظ الفاتورة كصورة</button>
                    <span id="tishInvoicePngFeedback" role="status" aria-live="polite"></span>
                    

                    <a class="action secondary" href="{{ route('customer-menu.invoice', ['token' => $order->public_token]) }}">
                        عرض الفاتورة
                    </a>
            </div>
        </section>
    </main>


    
        <style>
        /* TISH-TRACKING-ADDONS-V1 */

        .tish-track-popup-item {
            display:block;
            width:100%;
            min-width:0;
            text-align:start;
            padding:8px 0;
        }

        .tish-track-modifier-list {
            display:flex!important;
            flex-direction:column;
            align-items:stretch;
            gap:5px;
            margin:8px 0 2px;
            padding-inline-start:10px;
            border-inline-start:2px solid
                rgba(158,34,25,.35);
            text-align:start;
        }

        .tish-track-modifier {
            display:flex!important;
            justify-content:space-between;
            align-items:baseline;
            gap:8px;
            font-size:.82rem!important;
            font-weight:600!important;
            color:#624735!important;
            line-height:1.5;
            white-space:normal!important;
            overflow-wrap:anywhere;
        }

        .tish-track-modifier bdi {
            flex-shrink:0;
        }

        .tish-status-sheet {
            max-height:90vh;
            max-height:90dvh;
            overflow-y:auto;
        }

        </style>
        
<style>
/* TISH-TRACK-LAYOUT-V3 */

.track-summary .tish-summary-item {
    display:grid!important;
    grid-template-columns:minmax(0,1fr) auto;
    align-items:start!important;
    gap:16px;
    padding:18px 0!important;
}

.track-summary .tish-summary-item > span {
    min-width:0;
    width:100%;
    font-size:1.25rem!important;
}

.track-summary .tish-summary-item > b {
    align-self:start;
    white-space:nowrap;
    font-size:1.25rem!important;
}

.track-summary .tish-track-modifier-list {
    display:flex!important;
    width:100%;
    box-sizing:border-box;
    background:rgba(118,77,43,.055);
    padding:12px!important;
    margin-top:12px!important;
    border:1px dashed rgba(118,77,43,.25);
    border-radius:7px;
    gap:9px!important;
}

.track-summary .tish-summary-addons-title {
    font-size:.95rem!important;
    color:#8e1c15;
    padding-bottom:6px;
}

.track-summary .tish-track-modifier {
    font-size:.92rem!important;
    gap:12px;
    align-items:center!important;
}

.track-summary .tish-track-modifier > span {
    min-width:0;
    overflow-wrap:anywhere;
}

.track-summary .tish-track-modifier bdi {
    white-space:nowrap;
    font-size:.85rem!important;
}

@media(max-width:600px){
    .track-summary .tish-summary-item {
        grid-template-columns:minmax(0,1fr);
        gap:8px;
    }

    .track-summary .tish-summary-item > b {
        justify-self:end;
    }
}

</style>

<style>
/* TISH-TRACK-RECEIPT-V5 */

.track-summary .tish-receipt-v5 {
    display:block!important;
    width:100%;
    padding:0!important;
    margin:0!important;
}

.track-summary .tish-receipt-row {
    display:grid!important;
    grid-template-columns:minmax(0,1fr) 65px 100px;
    align-items:center;
    gap:10px;
    padding:11px 4px;
    border-bottom:1px solid rgba(105,72,39,.13);
    font-size:1rem;
    line-height:1.6;
}

.track-summary .tish-receipt-row > span:first-child {
    min-width:0;
    overflow-wrap:anywhere;
    text-align:start;
}

.track-summary .tish-receipt-row > :nth-child(2) {
    text-align:center;
}

.track-summary .tish-receipt-row > :last-child {
    text-align:end;
    white-space:nowrap;
}

.track-summary .tish-receipt-head {
    font-size:.85rem;
    font-weight:700;
    color:#85694e;
    border-bottom:1px dashed #bba68b;
}

.track-summary .tish-receipt-main {
    font-weight:800;
    font-size:1.12rem;
    color:#38271a;
}

.track-summary .tish-receipt-addon {
    color:#59422e;
    font-size:.95rem;
}

.track-summary .tish-receipt-main > :last-child,
.track-summary .tish-receipt-addon > :last-child {
    color:#a51c15;
    font-weight:700;
}

.track-summary .tish-receipt-group + .tish-receipt-group {
    margin-top:10px;
    border-top:1px dashed #bba68b;
}

.track-summary .tish-receipt-group:last-child
.tish-receipt-row:last-child {
    border-bottom:0;
}

@media(max-width:600px) {

    .track-summary .tish-receipt-row {
        grid-template-columns:minmax(0,1fr) 42px 78px;
        gap:5px;
        padding:9px 0;
        font-size:.86rem;
    }

    .track-summary .tish-receipt-main {
        font-size:.95rem;
    }

    .track-summary .tish-receipt-head {
        font-size:.78rem;
    }
}

</style>

<style>
/* TISH-UI-UNIFIED-V6 */

.track-summary .tish-receipt-row {
    padding:8px 4px!important;
    gap:10px;
    align-items:center;
    font-variant-numeric:tabular-nums;
}

.track-summary .tish-receipt-row > :last-child {
    text-align:center!important;
}

.track-summary .tish-receipt-row > :nth-child(2) {
    text-align:center!important;
}

.track-summary .tish-receipt-head {
    color:#70563d!important;
    font-size:.88rem!important;
    font-weight:700!important;
}

.track-summary .tish-receipt-addon {
    color:#39291e!important;
    font-size:1rem!important;
    font-weight:500;
}

.track-summary .tish-receipt-addon > span {
    padding-inline-start:8px;
}

.track-summary .tish-receipt-main {
    font-weight:800!important;
}

.track-summary .tish-receipt-row bdi {
    unicode-bidi:isolate;
}

.track-summary .tish-receipt-group {
    min-width:0;
}

.track-summary .total {
    margin-top:10px;
}

@media(max-width:600px) {

    .track-summary .tish-receipt-row {
        grid-template-columns:minmax(0,1fr) 44px 82px;
        padding:8px 0!important;
        gap:5px;
    }

    .track-summary .tish-receipt-addon {
        font-size:.88rem!important;
    }

    .track-summary .tish-receipt-head {
        font-size:.78rem!important;
    }

    .track-summary .tish-receipt-addon > span {
        padding-inline-start:4px;
    }
}

</style>

<style>
/* TISH-PAYMENT-PAPER-COLORS-V8 */

body#tishTrack #paymentBadge {
    border:0!important;
    border-radius:0!important;
    clip-path:var(--tp-ticket);
    font-weight:900!important;
    transform:rotate(-3deg);
    background-blend-mode:multiply!important;
}

body#tishTrack #paymentBadge[data-payment-state="paid"] {
    background:var(--tp-texture),#287b35!important;
    color:#ffffff!important;
}

body#tishTrack #paymentBadge[data-payment-state="pending"] {
    background:var(--tp-texture),#dfd0b9!important;
    color:#67513d!important;
}

body#tishTrack #paymentBadge[data-payment-state="review"] {
    background:var(--tp-texture),#e6d29b!important;
    color:#79521c!important;
}

body#tishTrack #paymentBadge[data-payment-state="partial"] {
    background:var(--tp-texture),#d9b565!important;
    color:#634316!important;
}

body#tishTrack #paymentBadge[data-payment-state="partial-refund"] {
    background:var(--tp-texture),#e5b49b!important;
    color:#843f24!important;
}

body#tishTrack #paymentBadge[data-payment-state="refunded"] {
    background:var(--tp-texture),#a44238!important;
    color:#fff2df!important;
}

</style>
<div class="tish-status-overlay" id="tishStatusOverlay" role="dialog" aria-modal="true" aria-labelledby="tishPopupTitle" aria-hidden="true">
        <div class="tish-status-sheet">
            <button type="button" class="tish-status-close" id="tishPopupClose" aria-label="إغلاق">×</button>
            <div class="tish-status-icon" aria-hidden="true"><img src="/assets/tish-paper/brand/tish-logo.svg" alt=""></div>
            <small>طلب #{{ $order->order_number }}</small>
            <h2 id="tishPopupTitle">حالة طلبك</h2>
            <p id="tishPopupDescription"></p>
            <div class="tish-status-items">
                @foreach($displayOrderItems as $item)
                    
        <div class="tish-track-popup-item">
            <strong>
                {{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }}
                ×
                {{ $item->product ? \App\Support\CustomerMenuLanguage::name($item->product->name, $item->product->name_ar) : $item->product_name }}
            </strong>
        
        @if($item->modifiers->isNotEmpty())
            <span class="tish-track-modifier-list">
                @foreach($item->modifiers as $addon)
                    <span class="tish-track-modifier">
                        <span>
                            + {{ $addon->modifier_name_snapshot }}
                        </span>
                        <bdi>× {{ $addon->quantity }}</bdi>
                    </span>
                @endforeach
            </span>
        @endif
    
        </div>
        
                @endforeach
            </div>
            <div class="tish-prep-clock" id="tishPopupPrepClock" hidden>
                <div class="tish-prep-ring" role="timer" aria-live="off">
                    <strong class="tish-prep-digits" dir="ltr">--:--</strong>
                    <small>الوقت التقديري المتبقي</small>
                </div>
            </div>
            <p id="tishPopupEta"></p>
            <div class="tish-popup-alert-settings">
        <button type="button" id="enableOrderAlerts" data-alert-state="off" aria-pressed="false" aria-label="تفعيل صوت وإشعارات الطلب" title="تفعيل صوت وإشعارات الطلب" aria-describedby="alertPermissionHint">
                <i class="fa-solid fa-bell-slash" aria-hidden="true"></i>
            </button>
        <span>تفعيل أو إيقاف صوت وإشعارات الطلب</span>
    </div>
    <div class="tish-status-actions">
                <button type="button" id="tishPopupFollow">متابعة طلبي</button>
                <button type="button" id="tishPopupDismiss">إغلاق</button>
            </div>
        </div>
    </div>

    {{-- Tracking belongs to My Orders; all destinations use the order's branch. --}}
    @include('customer-menu.partials.bottom-nav', ['activeNav' => 'orders'])
    @include('customer-menu.partials.nav-badge-sync')
    {{-- Register the service worker without adding a floating install control to tracking. --}}
    <script>
    if ('serviceWorker' in navigator && window.isSecureContext) {
        navigator.serviceWorker.register('/sw.js', {updateViaCache:'none'})
            .then(registration => registration.update()).catch(() => {});
    }
    </script>
    <script src="{{ asset('assets/js/customer-menu/tish-invoice-image-v3.js') }}?v=287"></script>

    <script>
        const menuT = text => window.CustomerMenuI18n.t(text);
        const menuF = (key, values) => window.CustomerMenuI18n.format(key, values);
        const url = @json(route('customer-menu.status',$order->public_token));
        const initialStatus = @json($statusPayload ?? null);
        const label = document.querySelector('#label span:last-child');
        const paymentBadge = document.getElementById('paymentBadge');

        const lateProof = document.getElementById('tishLateProof');
        const lateProofForm = document.getElementById('tishLateProofForm');
        const lateProofFeedback = document.getElementById('tishLateProofFeedback');

        let lateProofBusy = false;
        let lateProofUploaded = false;

        lateProofForm.addEventListener('submit', async event => {
            event.preventDefault();

            if (lateProofBusy || lateProofUploaded) return;

            const input = lateProofForm.querySelector(
                '[name="payment_proof"]'
            );

            const file = input.files?.[0];

            if (!file || file.size > 5 * 1024 * 1024) {
                lateProofFeedback.textContent = menuT(
                    'اختر ملفًا لا يتجاوز 5 ميجابايت.'
                );
                return;
            }

            lateProofBusy = true;

            const button = lateProofForm.querySelector(
                '[type="submit"]'
            );

            button.disabled = true;

            lateProofFeedback.textContent =
                menuT('جاري رفع إثبات الدفع...');

            try {

                const response = await fetch(lateProofForm.action, {
                    method:'POST',
                    credentials:'same-origin',
                    cache:'no-store',
                    headers:{Accept:'application/json'},
                    body:new FormData(lateProofForm)
                });

                const result = await response.json();

                if (!response.ok || result.ok !== true) {
                    throw new Error(
                        Object.values(result.errors || {}).flat()[0]
                        || 'تعذر رفع إثبات الدفع.'
                    );
                }

                lateProofUploaded = true;
                lateProofForm.reset();
                lateProof.hidden = true;

                lateProofFeedback.textContent = menuT(
                    'تم إرفاق الإثبات. الحوالة بانتظار التحقق.'
                );

                poll();

            } catch (error) {

                lateProofFeedback.textContent =
                    menuT(error.message || 'تعذر رفع الملف.');

                poll();

            } finally {

                lateProofBusy = false;
                button.disabled = false;
            }
        });
        const paymentDescription = document.getElementById('paymentDescription');
        const eta = document.querySelector('#eta');
        const statusDescription = document.querySelector('#statusDescription');
        const customerMessage = document.querySelector('#customerMessage');
        const card = document.querySelector('#trackingCard');
        const stages = [...document.querySelectorAll('[data-stage]')];

        const statusText = {
            pending: 'تم استلام الطلب',
            received: 'تم استلام الطلب',
            confirmed: 'تم تأكيد الطلب',
            accepted: 'تم تأكيد الطلب',
            preparing: 'جاري تجهيز طلبك',
            ready: 'طلبك جاهز',
            completed: 'تم إكمال الطلب',
            cancelled: 'تم إلغاء الطلب',
            canceled: 'تم إلغاء الطلب'
        };

        const alertsButton = document.getElementById('enableOrderAlerts');
        const alertsHint = document.getElementById('alertPermissionHint');
        const alertBox = document.getElementById('customerStatusAlert');
        const orderNumber = @json((string) $order->order_number);
        const alertKey = 'tish-order-alerts:' + orderNumber;
        let lastNotifiedState = null;
        let lastNotifiedMessage = null;
        let alertsEnabled = sessionStorage.getItem(alertKey) === 'enabled';
        let audioContext = null;
        const pushKeyUrl = @json(route('customer-menu.push.public-key'));
        const pushSaveUrl = @json(route('customer-menu.push.save', $order->public_token));
        const pushDeleteUrl = @json(route('customer-menu.push.delete', $order->public_token));
        const csrfToken = @json(csrf_token());
        const pushEnabledKey = 'tish-push:' + url;
        let pushSubscribed = localStorage.getItem(pushEnabledKey) === 'yes';
        let pushErrorMessage = '';
        let alertsBusy = false;
        function base64UrlToBytes(base64) {
            const binary = atob(base64.replace(/-/g, '+').replace(/_/g, '/') + '='.repeat((4 - base64.length % 4) % 4));
            return Uint8Array.from(binary, char => char.charCodeAt(0));
        }
        async function enableTishBackgroundPush() {
            if (!('serviceWorker' in navigator) || !('PushManager' in window) || !window.isSecureContext) {
                throw new Error('هذا الجهاز لا يدعم إشعارات الخلفية على هذه الصفحة.');
            }
            const configResponse = await fetch(pushKeyUrl, {cache:'no-store', credentials:'same-origin'});
            if (!configResponse.ok) throw new Error('تعذر قراءة إعدادات إشعارات الخلفية.');
            const config = await configResponse.json();
            if (!config.enabled || !config.public_key) throw new Error('إشعارات الخلفية تحتاج إعداد مفاتيح VAPID على السيرفر.');
            if (!('Notification' in window)) throw new Error('إشعارات النظام غير مدعومة على هذا الجهاز.');
            if (Notification.permission !== 'granted') {
                const permission = await Notification.requestPermission();
                if (permission !== 'granted') throw new Error('لم يتم منح إذن الإشعارات.');
            }
            const registration = await navigator.serviceWorker.register('/sw.js', {scope:'/'});
            const ready = await navigator.serviceWorker.ready;
            const subscribed = await ready.pushManager.getSubscription();
            const subscription = subscribed || await ready.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: base64UrlToBytes(config.public_key)
            });
            const json = subscription.toJSON();
            const response = await fetch(pushSaveUrl, {
                method:'POST', credentials:'same-origin',
                headers:{'Content-Type':'application/json', Accept:'application/json', 'X-CSRF-TOKEN':csrfToken},
                body:JSON.stringify({endpoint:json.endpoint, keys:json.keys})
            });
            if (!response.ok) throw new Error('تعذر حفظ اشتراك الجهاز في السيرفر.');
            pushSubscribed = true;
            localStorage.setItem(pushEnabledKey, 'yes');
            refreshAlertsHint();
        }

        const tishOverlay = document.getElementById('tishStatusOverlay');
        const tishMini = document.getElementById('tishStatusMini');
        const tishPopupTitle = document.getElementById('tishPopupTitle');
        const tishPopupDescription = document.getElementById('tishPopupDescription');
        const tishPopupEta = document.getElementById('tishPopupEta');
        let lastPopupState = '';
        let tishDeadlineMs = null;
        let tishDurationSeconds = 0;
        let tishClockOffsetMs = 0;
        const prepClocks = [document.getElementById('tishMainPrepClock'), document.getElementById('tishPopupPrepClock')];
        const tishTimeFormat = seconds => {
            const minutes = Math.floor(seconds / 60);
            return String(minutes).padStart(2, '0') + ':' + String(seconds % 60).padStart(2, '0');
        };
        function hideTishCountdown() {
            prepClocks.forEach(clock => { clock.hidden = true; });
        }
        function renderTishCountdown() {
            const data = window.tishLatestTracking || {};
            if (!tishDeadlineMs || data.state !== 'preparing') {
                hideTishCountdown();
                return;
            }
            const remaining = Math.max(0, Math.ceil((tishDeadlineMs - (Date.now() - tishClockOffsetMs)) / 1000));
            const progress = Math.max(0, Math.min(100, remaining / Math.max(1, tishDurationSeconds) * 100));
            prepClocks.forEach(clock => {
                clock.hidden = false;
                clock.querySelector('.tish-prep-ring').style.setProperty('--prep-progress', progress + '%');
                clock.querySelector('.tish-prep-digits').textContent = tishTimeFormat(remaining);
            });
            const notes = [];
            if (!remaining) notes.push(menuT('انتهى الوقت التقديري، ننتظر تحديث المطبخ'));
            if (data.preparation_has_queued_tickets) notes.push(menuT('بعض الأصناف ما زالت بانتظار التحضير'));
            const message = notes.join(' · ');
            eta.textContent = message;
            eta.classList.toggle('show', Boolean(message));
            tishPopupEta.textContent = message;
        }
        setInterval(renderTishCountdown, 1000);
        function setTishDeadline(data) {
            const serverNow = Date.parse(data.server_time || '');
            if (Number.isFinite(serverNow)) tishClockOffsetMs = Date.now() - serverNow;
            const date = data.state === 'preparing' && typeof data.preparation_deadline_at === 'string'
                ? Date.parse(data.preparation_deadline_at) : NaN;
            tishDeadlineMs = Number.isFinite(date) ? date : null;
            tishDurationSeconds = Number(data.preparation_duration_seconds) || 0;
            if (!tishDeadlineMs) hideTishCountdown();
        }
        function showTishEstimate(data) {
            // The preparation clock and its messages are visible only while
            // the kitchen is preparing the order. No queue countdown.
            const state = String(data.state || '').toLowerCase();
            let message = '';
            if (state === 'preparing') {
                if (tishDeadlineMs) { renderTishCountdown(); return; }
                message = menuT(data.preparation_has_queued_tickets
                    ? 'بعض الأصناف ما زالت بانتظار التحضير'
                    : 'بانتظار تحديث وقت التحضير من المطعم');
            }
            hideTishCountdown();
            eta.textContent = message;
            eta.classList.toggle('show', Boolean(message));
            tishPopupEta.textContent = message;
        }
        function closeTishPopup() {
            tishOverlay.classList.remove('is-open');
            tishOverlay.setAttribute('aria-hidden','true');
            tishMini.classList.add('is-visible');
            document.getElementById('tishPaperBell')?.focus();
        }
        function openTishPopup(data) {
            const state = String(data.state || 'received').toLowerCase();
            tishOverlay.dataset.state = state;
            tishPopupTitle.textContent = ({
                received:'وصلنا طلبك!', accepted:'اعتمدنا طلبك!',
                preparing:'طلبك على السماش 🔥',ready:'طلبك جاهز، بالعافية!',
                completed:'بالعافية عليك!',cancelled:'تم إلغاء الطلب'
            })[state] || data.label || 'تحديث طلبك';
            tishPopupDescription.textContent = data.customer_message || data.description || '';
            showTishEstimate(data);
            tishOverlay.classList.add('is-open');
            tishOverlay.setAttribute('aria-hidden','false');
            tishMini.classList.remove('is-visible');
            document.getElementById('tishPopupClose').focus();
        }
        ['tishPopupClose','tishPopupDismiss','tishPopupFollow'].forEach(id => {
            document.getElementById(id)?.addEventListener('click',closeTishPopup);
        });
        document.getElementById('tishPaperBell')?.addEventListener('click',() => {
            if (window.tishLatestTracking) openTishPopup(window.tishLatestTracking);
        });
        document.addEventListener('keydown',event => {
            if (event.key === 'Escape' && tishOverlay.classList.contains('is-open')) closeTishPopup();
        });
        tishOverlay?.addEventListener('click',event => {
            if (event.target === tishOverlay) closeTishPopup();
        });

        // An original, synthesized smash sizzle; no external audio assets.
        function playTishSmash() {
            if (!alertsEnabled) return;
            try {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return;
                audioContext = audioContext || new Ctx();
                if (audioContext.state !== 'running') return;
                const now = audioContext.currentTime;
                const duration = .34;
                const buffer = audioContext.createBuffer(1, Math.ceil(audioContext.sampleRate * duration), audioContext.sampleRate);
                const channel = buffer.getChannelData(0);
                for (let i = 0; i < channel.length; i++) {
                    const t = i / audioContext.sampleRate;
                    channel[i] = (Math.random() * 2 - 1) * Math.exp(-t * 13);
                }
                const noise = audioContext.createBufferSource();
                noise.buffer = buffer;
                const filter = audioContext.createBiquadFilter();
                filter.type = 'lowpass';
                filter.frequency.setValueAtTime(1300, now);
                filter.frequency.exponentialRampToValueAtTime(240, now + duration);
                const gain = audioContext.createGain();
                gain.gain.setValueAtTime(.0001, now);
                gain.gain.exponentialRampToValueAtTime(.34, now + .015);
                gain.gain.exponentialRampToValueAtTime(.0001, now + duration);
                noise.connect(filter).connect(gain).connect(audioContext.destination);
                noise.start(now);
                noise.stop(now + duration);
            } catch (error) { console.warn('TISH smash unavailable:', error); }
        }

        function playOrderChime() {
            if (!alertsEnabled) return;
            try {
                const AudioContext = window.AudioContext || window.webkitAudioContext;
                if (!AudioContext) return;
                audioContext = audioContext || new AudioContext();
                if (audioContext.state === 'suspended') audioContext.resume().catch(() => {});
                if (audioContext.state !== 'running') return;
                [0, 0.16].forEach((delay, index) => {
                    const oscillator = audioContext.createOscillator();
                    const gain = audioContext.createGain();
                    oscillator.type = 'sine';
                    oscillator.frequency.value = index ? 880 : 660;
                    gain.gain.setValueAtTime(.0001, audioContext.currentTime + delay);
                    gain.gain.exponentialRampToValueAtTime(.13, audioContext.currentTime + delay + .015);
                    gain.gain.exponentialRampToValueAtTime(.0001, audioContext.currentTime + delay + .22);
                    oscillator.connect(gain).connect(audioContext.destination);
                    oscillator.start(audioContext.currentTime + delay);
                    oscillator.stop(audioContext.currentTime + delay + .23);
                });
            } catch (error) { console.warn('Audio notification unavailable:', error); }
        }

        function refreshAlertsHint() {
            if (!alertsButton || !alertsHint) return;
            const enabled = alertsEnabled || pushSubscribed;
            alertsButton.dataset.alertState = enabled ? 'on' : 'off';
            alertsButton.setAttribute('aria-pressed', String(enabled));
            const icon = alertsButton.querySelector('i');
            if (icon) icon.className = 'fa-solid ' + (enabled ? 'fa-bell' : 'fa-bell-slash');
            const action = menuT(enabled ? 'إيقاف صوت وإشعارات الطلب' : 'تفعيل صوت وإشعارات الطلب');
            const detail = pushErrorMessage
                ? menuT(enabled && alertsEnabled && !pushSubscribed
                    ? 'التنبيهات داخل الصفحة مفعّلة. إشعارات الخلفية غير متاحة حاليًا.'
                    : 'تعذر تحديث إشعارات الخلفية. حاول مرة أخرى.')
                : menuT(pushSubscribed && alertsEnabled
                    ? 'الصوت وإشعارات الخلفية مفعّلان على هذا الجهاز.'
                    : (pushSubscribed ? 'إشعارات الخلفية مفعّلة.' : (alertsEnabled ? 'التنبيهات داخل الصفحة مفعّلة.' : 'التنبيهات غير مفعّلة.')));
            alertsButton.setAttribute('aria-label', action);
            alertsButton.title = action + ' — ' + detail;
            alertsHint.textContent = detail;
            alertsButton.disabled = alertsBusy;
            alertsButton.setAttribute('aria-busy', String(alertsBusy));
        }

        async function disableTishOrderPush() {
            if (!pushSubscribed) return;
            if (!('serviceWorker' in navigator)) throw new Error('Service worker unavailable');
            const registration = await navigator.serviceWorker.getRegistration('/');
            const subscription = await registration?.pushManager?.getSubscription();
            if (subscription) {
                const response = await fetch(pushDeleteUrl, {
                    method:'DELETE', credentials:'same-origin',
                    headers:{'Content-Type':'application/json', Accept:'application/json', 'X-CSRF-TOKEN':csrfToken},
                    body:JSON.stringify({endpoint:subscription.endpoint})
                });
                if (!response.ok) throw new Error('Order push removal failed');
            }
            // Remove this order only; the shared browser subscription is used by other orders.
            pushSubscribed = false;
            localStorage.removeItem(pushEnabledKey);
        }

        alertsButton?.addEventListener('click', async () => {
            if (alertsBusy) return;
            const turningOff = alertsEnabled || pushSubscribed;
            alertsBusy = true;
            pushErrorMessage = '';
            if (turningOff) {
                alertsEnabled = false;
                sessionStorage.removeItem(alertKey);
            } else {
                alertsEnabled = true;
                sessionStorage.setItem(alertKey, 'enabled');
            }
            refreshAlertsHint();
            try {
                if (turningOff) {
                    await disableTishOrderPush();
                } else {
                    try {
                        const AudioContext = window.AudioContext || window.webkitAudioContext;
                        if (AudioContext) {
                            audioContext = audioContext || new AudioContext();
                            await audioContext.resume();
                        }
                    } catch (error) { console.warn('Audio could not start:', error); }
                    if ('Notification' in window && Notification.permission === 'default' && window.isSecureContext) {
                        try { await Notification.requestPermission(); } catch (error) {}
                    }
                    await enableTishBackgroundPush();
                }
            } catch (error) {
                pushErrorMessage = String(error.message || error);
                console.warn('TISH order notification update:', error);
            } finally {
                alertsBusy = false;
                refreshAlertsHint();
            }
        });
        refreshAlertsHint();

        function notifyStatusChange(data) {
            const state = String(data.state || '').toLowerCase();
            const message = String(data.customer_message || '');
            // Initial render is not a change and must never play a false alert.
            if (lastNotifiedState === null) {
                lastNotifiedState = state;
                lastNotifiedMessage = message;
                lastPopupState = state;
                window.tishLatestTracking = data;

                if (['received','accepted','confirmed'].includes(state)) {
                    const key = 'tish-first-popup:' + orderNumber + ':' + state;
                    try {
                        if (!sessionStorage.getItem(key)) {
                            sessionStorage.setItem(key, '1');
                            openTishPopup(data);
                        }
                    } catch (_) {}
                }
                tishMini.classList.add('is-visible');
                document.getElementById('tishStatusMiniText').textContent = menuT(data.label || 'متابعة الطلب');
                return;
            }
            if (state === lastNotifiedState && message === lastNotifiedMessage) return;
            lastNotifiedState = state;
            lastNotifiedMessage = message;
            // Only real state transitions open the paper card; a customer message alone
            // still uses the existing text alert without replaying the status animation.
            // TISH-CUSTOMER-TRACK-V3
            if (
                state !== lastPopupState &&
                ['received','accepted','confirmed'].includes(state)
            ) openTishPopup(data);
            lastPopupState = state;
            const title = menuT(data.label || statusText[state] || 'تحديث طلبك');
            alertBox.textContent = title + (message ? ' — ' + menuF('رسالة من الفرع: {message}', {message}) : '');
            alertBox.classList.remove('show');
            if (alertsEnabled) {
                if (state === 'preparing') {
                    // localStorage allows tabs to deduplicate audible transition.
                    const soundKey = 'tish-smash:' + url + ':' + (data.event_at || state);
                    if (localStorage.getItem(soundKey) !== 'played') {
                        localStorage.setItem(soundKey, 'played');
                        playTishSmash();
                    }
                } else {
                    playOrderChime();
                }
                if (navigator.vibrate) navigator.vibrate([120, 60, 120]);
                if (!pushSubscribed && 'Notification' in window && Notification.permission === 'granted') {
                    try {
                        const notification = new Notification(title, {
                            body: menuT(message || data.description || 'تم تحديث حالة طلبك.'),
                            tag: 'tish-order-status-' + orderNumber,
                        });
                        notification.onclick = () => { window.focus(); notification.close(); };
                    } catch (error) { console.warn('System notification unavailable:', error); }
                }
            }
        }


        // TISH-PAYMENT-RETRY-V282

        const retrySection =
            document.getElementById('tishPaymentRetry');

        const retryForm =
            document.getElementById('tishPaymentRetryForm');

        const retryFeedback =
            document.getElementById('tishRetryFeedback');

        let retryBusy = false;
        let retrySent = false;

        // TISH-PAYMENT-RETRY-POPUP-V2821

        const retryDialog =
            document.getElementById('tishRetryDialog');

        const retryOpenButton =
            document.getElementById('tishOpenRetry');

        const retryCloseButton =
            document.getElementById('tishCloseRetry');

        const retryPopupFeedback =
            document.getElementById('tishRetryPopupFeedback');

        retryOpenButton.addEventListener('click', () => {

            if (retrySection.hidden || retrySent) return;

            retryCloseButton.setAttribute(
                'aria-label',
                retryEnglish() ? 'Close' : 'إغلاق'
            );

            retryPopupFeedback.textContent =
                retryFeedback.textContent;

            if (!retryDialog.open) {
                retryDialog.showModal();
            }
        });

        retryCloseButton.addEventListener('click', () => {
            retryDialog.close();
        });

        new MutationObserver(() => {

            retryPopupFeedback.textContent =
                retryFeedback.textContent;

        }).observe(retryFeedback, {
            childList:true,
            characterData:true,
            subtree:true
        });

        function retryEnglish() {
            return document.documentElement.lang
                .toLowerCase().startsWith('en')
                || document.documentElement.dir === 'ltr';
        }

        function applyRetryFields() {

            const mode = retryForm.querySelector(
                'input[name="payment_evidence_mode"]:checked'
            )?.value;

            const fields = [
                ['tishRetrySender', mode === 'manual' || mode === 'reference', true],
                ['tishRetryReference', mode === 'reference', true],
                ['tishRetryLast4', mode === 'manual' || mode === 'reference', false],
                ['tishRetryProof', mode === 'upload', true]
            ];

            for (const [id, visible, required] of fields) {

                const field = document.getElementById(id);
                const input = field.querySelector('input');

                field.hidden = !visible;
                input.disabled = !visible;
                input.required = visible && required;
            }
        }

        function syncPaymentRetry(data) {

            if (retryBusy) return;

            const policy = data.payment_retry || {};

            retrySection.hidden =
                retrySent || policy.available !== true;

            if (retrySection.hidden) {

                if (retryDialog.open) {
                    retryDialog.close();
                }

                const review = String(
                    data.payment_review_state || ''
                );

                const paymentStatus = String(
                    data.payment_status || ''
                );

                const orderState = String(
                    data.state || ''
                );

                if (
                    paymentStatus === 'paid'
                    || ['cancelled','completed'].includes(orderState)
                ) {

                    retryFeedback.textContent = '';
                    return;
                }

                if (
                    policy.used
                    && review === 'pending_verification'
                ) {

                    retryFeedback.textContent = retryEnglish()

                        ? 'Your final transfer attempt is under review.'

                        : 'تم استلام المحاولة الأخيرة، وجاري التحقق من الحوالة.';

                    return;
                }

                if (
                    policy.used
                    && data.payment_review_state === 'rejected'
                ) {
                    retryFeedback.textContent = retryEnglish()
                        ? 'Your final attempt was not approved. Please contact the restaurant.'
                        : 'لم يتم اعتماد المحاولة الأخيرة. لا توجد محاولات إضافية، يرجى التواصل مع المطعم.';
                }

                return;
            }

            const english = retryEnglish();

            retrySection.querySelectorAll(
                '[data-retry-ar]'
            ).forEach(el => {
                el.textContent = english
                    ? el.dataset.retryEn
                    : el.dataset.retryAr;
            });

            const modes = policy.modes || [];

            const labels = {
                upload: ['إرفاق إشعار التحويل','Upload receipt'],
                reference: ['إدخال الرقم المرجعي','Transaction reference'],
                manual: ['إدخال اسم المحوّل','Sender account name']
            };

            const radios = [
                ...retryForm.querySelectorAll(
                    'input[name="payment_evidence_mode"]'
                )
            ];

            for (const radio of radios) {

                const allowed = modes.includes(radio.value);

                radio.disabled = !allowed;
                radio.closest('label').hidden = !allowed;

                if (!allowed) radio.checked = false;

                radio.nextElementSibling.textContent =
                    labels[radio.value][english ? 1 : 0];
            }

            if (!radios.some(r => r.checked)) {
                const first = radios.find(r => !r.disabled);
                if (first) first.checked = true;
            }

            applyRetryFields();
        }

        retryForm.addEventListener('change', event => {

            if (event.target.name === 'payment_evidence_mode') {
                applyRetryFields();
            }
        });

        retryForm.addEventListener('submit', async event => {

            event.preventDefault();

            if (retryBusy || retrySent || retrySection.hidden) {
                return;
            }

            if (!retryForm.reportValidity()) return;

            const file = retryForm.querySelector(
                '[name="payment_proof"]'
            ).files[0];

            const proofInput = retryForm.querySelector(
                '[name="payment_proof"]'
            );

            if (!proofInput.disabled && file
                && file.size > 5 * 1024 * 1024) {

                retryFeedback.textContent =
                    retryEnglish()
                        ? 'Maximum file size is 5 MB.'
                        : 'الحد الأقصى لحجم الملف 5 ميجابايت.';

                return;
            }

            const confirmed = window.confirm(
                retryEnglish()
                    ? 'This is your only additional attempt. Submit now?'
                    : 'هذه محاولتك الإضافية الوحيدة. هل تريد إرسالها الآن؟'
            );

            if (!confirmed) return;

            retryBusy = true;

            const button = retryForm.querySelector(
                'button[type="submit"]'
            );

            button.disabled = true;

            retryFeedback.textContent = retryEnglish()
                ? 'Submitting...'
                : 'جاري إعادة تقديم الحوالة...';

            try {

                const response = await fetch(retryForm.action, {
                    method:'POST',
                    credentials:'same-origin',
                    cache:'no-store',
                    headers:{Accept:'application/json'},
                    body:new FormData(retryForm)
                });

                const result = await response.json();

                if (!response.ok || !result.ok) {
                    throw new Error(
                        Object.values(result.errors || {}).flat()[0]
                        || result.message
                        || 'تعذر إرسال الحوالة.'
                    );
                }

                retrySent = true;

                if (retryDialog.open) {
                    retryDialog.close();
                }

                retryForm.reset();

                retrySection.hidden = true;

                retryFeedback.textContent = retryEnglish()
                    ? 'Your transfer is under review.'
                    : 'تم إرسال الحوالة مجددًا، وهي بانتظار التحقق.';

            } catch (error) {

                retryFeedback.textContent =
                    String(error.message || 'تعذر الاتصال.');

            } finally {

                retryBusy = false;
                button.disabled = false;

                poll();
            }
        });

        function updateTracking(data) {

            syncPaymentRetry(data);


            window.tishLatestTracking = data;
            setTishDeadline(data);
            document.getElementById('tishStatusMiniText').textContent = menuT(data.label || 'متابعة الطلب');
            // The backend already computes the correct step (1=received,
            // 2=accepted, 3=preparing, 4=ready/completed) from the real
            // kitchen ticket states — trust it directly instead of
            // re-guessing progress from the order's own status field,
            // which never actually changes to "preparing"/"ready" itself.
            const state = String(data.state || 'received').toLowerCase();
            const cancelled = ['cancelled', 'canceled'].includes(state);
            // State is authoritative if a stale or inconsistent step value is returned.
            const stepsByState = {
                pending: 1, received: 1, confirmed: 2, accepted: 2,
                preparing: 3, ready: 4, completed: 4
            };
            const serverStep = Number(data.step);
            const resolvedStep = stepsByState[state] ?? (Number.isFinite(serverStep) ? serverStep : 1);
            const stage = cancelled ? 0 : Math.max(0, Math.min(3, resolvedStep - 1));

            stages.forEach(item => {
                const value = Number(item.dataset.stage);
                item.classList.toggle('on', !cancelled && value <= stage);
                item.classList.toggle('current', !cancelled && value === stage);
                if (!cancelled && value === stage) item.setAttribute('aria-current', 'step');
                else item.removeAttribute('aria-current');
            });

            card.classList.toggle('cancelled', cancelled);
            document.getElementById('label').dataset.orderState = state;
            const stateIcon = document.getElementById('trackStateIcon');
            stateIcon.className = 'fa-solid ' + ({
                pending:'fa-bag-shopping', received:'fa-bag-shopping',
                accepted:'fa-check', confirmed:'fa-check', preparing:'fa-fire-burner',
                ready:'fa-check', completed:'fa-check', cancelled:'fa-xmark', canceled:'fa-xmark'
            }[state] || 'fa-clock');
            label.textContent = menuT(data.label || statusText[state] || 'جاري تجهيز طلبك');
            statusDescription.textContent = menuT(data.description || '');
            statusDescription.classList.toggle('show', Boolean(data.description));

            customerMessage.textContent = data.customer_message
                ? menuF('رسالة من الفرع: {message}', {message:data.customer_message})
                : '';
            customerMessage.classList.toggle('show', Boolean(data.customer_message));

            const paymentStatus = String(data.payment_status || '').toLowerCase();
            const paymentArrangement = String(data.payment_arrangement || '').toLowerCase();
            // Only use server-confirmed payment_status; order preparation never implies paid.
            const paymentStates = {
                payment_pending: ['في انتظار الدفع', 'لم يتم تأكيد الدفع بعد.', 'pending'],
                partially_paid: ['مدفوع جزئيًا', 'تم استلام جزء من المبلغ.', 'partial'],
                paid: ['مدفوع', 'تم تأكيد دفع الطلب.', 'paid'],
                pending_payment_verification: ['بانتظار التحقق', 'جاري التحقق من وصول الحوالة لدى المطعم.', 'review'],
                partially_refunded: ['مسترجع جزئيًا', 'تم استرجاع جزء من المبلغ.', 'partial-refund'],
                refunded: ['مسترجع', 'تم استرجاع المبلغ.', 'refunded']
            };
            const stateInfo = paymentStates[paymentStatus] || ['الحالة غير متاحة', 'يرجى التواصل مع المطعم لتأكيد حالة الدفع.', 'unknown'];
            const payOnPickup = paymentStatus === 'payment_pending' && paymentArrangement === 'pay_on_pickup';
            if (!lateProofBusy) {
                lateProof.hidden =
                    lateProofUploaded
                    || data.can_upload_payment_proof !== true;
            }

            paymentBadge.textContent = menuT(stateInfo[0]);
            paymentBadge.dataset.paymentState = stateInfo[2];
            paymentDescription.textContent = menuT(payOnPickup ? 'الدفع عند الاستلام — لم يتم تحصيل المبلغ بعد.' : stateInfo[1]);

            // TISH-PAYMENT-TRACKING-V2793

            const reviewState = String(
                data.payment_review_state || ''
            );

            const english =
                !!window.CustomerMenuI18n?.isEnglish;

            if (reviewState === 'rejected') {

                paymentBadge.textContent = english
                    ? 'Not approved'
                    : 'الحوالة مرفوضة';

                paymentBadge.dataset.paymentState = 'rejected';

                paymentDescription.textContent = english
                    ? 'Your transfer was not approved. Please contact the restaurant.'
                    : 'لم يتم اعتماد حوالتك. يرجى التواصل مع المطعم.';

            } else if (
                reviewState === 'pending_verification'
            ) {

                paymentBadge.textContent = english
                    ? 'Under review'
                    : 'بانتظار التحقق';

                paymentBadge.dataset.paymentState = 'review';

                paymentDescription.textContent = english
                    ? 'The restaurant is verifying your transfer.'
                    : 'جاري التحقق من وصول الحوالة لدى المطعم.';

            } else if (payOnPickup) {

                paymentBadge.textContent = english
                    ? 'Pay on pickup'
                    : 'الدفع عند الاستلام';

            }

            showTishEstimate(data);

            const invoiceActions = document.getElementById('tishLiveInvoiceActions');

            if (invoiceActions) {
                invoiceActions.hidden = !(
                    ['ready','completed'].includes(state)
                    && data.invoice_available === true
                );
            }

            notifyStatusChange(data);
        }

        let polling = false;
        async function poll() {
            if (polling) return;
            polling = true;
            try {
                const endpoint = new URL(url, location.href);
                endpoint.searchParams.set('_fresh', Date.now().toString());
                const response = await fetch(endpoint.toString(), {
                    method: 'GET',
                    headers: {Accept:'application/json', 'Cache-Control':'no-cache'},
                    cache: 'no-store',
                    credentials: 'same-origin'
                });
                if (!response.ok) throw new Error('Status HTTP ' + response.status);
                const data = await response.json();
                updateTracking(data);
            } catch (error) {
                console.warn('Order tracking status refresh failed:', error);
                // Keep the last successfully received status visible during a temporary outage.
            } finally {
                polling = false;
            }
        }



        if (initialStatus) {
            updateTracking(initialStatus);
        }

        poll();
        setInterval(poll, 5000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) poll();
        });
        window.addEventListener('pageshow', poll);
    </script>
    <script>
        // Export an actual PNG receipt locally, without screenshot permissions,
        // cross-origin libraries or server-side file storage.
        if (initialStatus) {
            updateTracking(initialStatus);
        }
    </script>
{{-- TISH: meal reminders removed from tracking page --}}

<script>
(function () {

    const original =
        document.getElementById('enableOrderAlerts');

    const button =
        document.getElementById('tishMainAlertsButton');

    const label =
        document.getElementById('tishMainAlertsText');

    const hint =
        document.getElementById('tishMainAlertsHint');

    if (!original || !button || !label || !hint) return;

    function synchronize() {

        const english =
            !!window.CustomerMenuI18n?.isEnglish;

        const enabled =
            original.getAttribute('aria-pressed') === 'true';

        button.disabled = original.disabled;

        button.setAttribute(
            'aria-pressed',
            String(enabled)
        );

        label.textContent = enabled

            ? (english
                ? 'Turn off order alerts'
                : 'إيقاف صوت وإشعارات الطلب')

            : (english
                ? 'Enable order sounds and notifications'
                : 'تفعيل صوت وإشعارات الطلب');

        hint.textContent = enabled

            ? (english
                ? 'Manage your order notification settings here.'
                : 'يمكنك التحكم بتنبيهات طلبك من هنا.')

            : (english
                ? 'Enable alerts to hear order status updates.'
                : 'فعّل التنبيهات لتسمع صوتًا عند تغيّر حالة الطلب.');

        const icon = button.querySelector('i');

        if (icon) {
            icon.className = enabled
                ? 'fa-solid fa-bell'
                : 'fa-solid fa-bell-slash';
        }
    }

    button.addEventListener('click', function () {

        if (!original.disabled) {
            original.click();
        }

        synchronize();
    });

    const observer = new MutationObserver(synchronize);

    observer.observe(original, {
        attributes:true,
        attributeFilter:[
            'aria-pressed',
            'data-alert-state',
            'disabled'
        ]
    });

    observer.observe(document.documentElement, {
        attributes:true,
        attributeFilter:['lang','dir']
    });

    synchronize();

})();
</script>

    @include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'floating'])

<dialog id="tishInvoicePngPanel" aria-labelledby="tishInvoiceDialogTitle" aria-modal="true">
                        <div class="tish-dialog-header">
                            <strong class="tish-dialog-title" id="tishInvoiceDialogTitle">{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Invoice image' : 'صورة الفاتورة' }}</strong>
                            <button id="tishInvoicePngClose" type="button" autofocus aria-label="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Close' : 'إغلاق' }}">×</button>
                        </div>

                        <a class="tish-png-action" id="tishInvoicePngDownload" hidden style="display:none"><i class="fa-solid fa-download" aria-hidden="true"></i> {{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Download PNG' : 'تنزيل الصورة PNG' }}</a>
                        <button class="tish-png-action" id="tishInvoicePngOpen" hidden style="display:none" type="button"><i class="fa-solid fa-image" aria-hidden="true"></i> {{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'View invoice image' : 'عرض صورة الفاتورة' }}</button>
                        <button class="tish-png-action" id="tishInvoicePngShare" hidden style="display:none" type="button"><i class="fa-solid fa-share-nodes" aria-hidden="true"></i> {{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Share image' : 'مشاركة الصورة' }}</button>
                        <img id="tishInvoicePngPreview" hidden style="display:none" alt="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Invoice image' : 'صورة الفاتورة' }}">
                        <p id="tishInvoicePngHint"></p>
                    </dialog>
<!-- TISH-LIVE-INVOICE-SAVE-COMPAT-V1 -->
<script src="{{ asset('assets/js/customer-menu/tish-invoice-image-v2.js') }}?v=paper-v9-20261212"></script>
<script>
(function () {
        const saveInvoiceButton = document.getElementById('saveInvoiceImage');
        @php
            $receiptArtAssets = [
                'background' => asset('assets/tish-paper/paper/background.webp'),
                'paper' => asset('assets/tish-paper/paper/category-ivory.webp'),
                'redTop' => asset('assets/tish-paper/decor/red-torn-top.svg'),
                'redPrice' => asset('assets/tish-paper/paper/price-ticket.webp'),
                'lightning' => asset('assets/tish-paper/decor/lightning.svg'),
                'halftone' => asset('assets/tish-paper/decor/halftone.svg'),
                'logo' => $brandLogo,
                'logoFallback' => asset('assets/tish-paper/brand/logo-disc.webp'),
                'logoDisc' => asset('assets/tish-paper/brand/logo-disc.webp'),
            ];
        @endphp
        const liveInvoiceUrl = @json(route('customer-menu.invoice', ['token' => $order->public_token]));
        const receiptArtAssets = {{ \Illuminate\Support\Js::from($receiptArtAssets) }};

        const download = document.getElementById('tishInvoicePngDownload');
        const openImage = document.getElementById('tishInvoicePngOpen');
        const share = document.getElementById('tishInvoicePngShare');
        const feedback = document.getElementById('tishInvoicePngFeedback');
        const panel = document.getElementById('tishInvoicePngPanel');
        const preview = document.getElementById('tishInvoicePngPreview');
        const hint = document.getElementById('tishInvoicePngHint');
        if (!saveInvoiceButton || !download || !openImage || !share || !feedback || !panel || !preview || !hint) return;
        const english = document.documentElement.lang.toLowerCase().startsWith('en');
        const embedded = /Instagram|FBAN|FBAV|FB_IAB/i.test(navigator.userAgent);
        const localized = (ar, en) => english ? en : ar;
        openImage.addEventListener('click', () => {
            preview.hidden = false;
            preview.style.setProperty('display', 'block', 'important');
            preview.scrollIntoView({block:'center', behavior:'smooth'});
        });

        const closeDialogButton = document.getElementById('tishInvoicePngClose');
        const closeDialog = () => {
            if (typeof panel.close === 'function' && panel.open) {
                panel.close();
            } else {
                panel.removeAttribute('open');
                panel.removeAttribute('data-fallback');
            }
            saveInvoiceButton.focus({preventScroll:true});
        };
        const openDialog = () => {
            if (panel.hasAttribute('open')) return;
            if (typeof panel.showModal === 'function') {
                try { panel.showModal(); }
                catch (_) {
                    panel.setAttribute('data-fallback','');
                    panel.setAttribute('open','');
                }
            } else {
                panel.setAttribute('data-fallback','');
                panel.setAttribute('open','');
            }
            panel.scrollTop = 0;
        };
        closeDialogButton.addEventListener('click', closeDialog);
        panel.addEventListener('cancel', event => { event.preventDefault(); closeDialog(); });
        panel.addEventListener('click', event => {
            if (event.target !== panel) return;
            const rect = panel.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right ||
                event.clientY < rect.top || event.clientY > rect.bottom) closeDialog();
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && panel.hasAttribute('data-fallback') && panel.hasAttribute('open')) closeDialog();
        });

        let busy = false, objectUrl = null, file = null;
        const show = el => {
            el.hidden = false;
            el.style.setProperty('display', el === preview ? 'block' : 'flex', 'important');
            el.style.setProperty('visibility', 'visible', 'important');
        };
        const hide = el => { el.hidden = true; el.style.setProperty('display', 'none', 'important'); };
        const say = message => { feedback.textContent = message; };

        share.addEventListener('click', () => {
            if (!file || typeof navigator.share !== 'function') return;
            try {
                Promise.resolve(navigator.share({files:[file], title:file.name})).catch(error => {
                    if (error.name !== 'AbortError') say('استخدم تنزيل الصورة أو فتحها للحفظ.');
                });
            } catch (error) { say('استخدم تنزيل الصورة أو فتحها للحفظ.'); }
        });

        saveInvoiceButton.addEventListener('click', async () => {
            if (busy) return;
            busy = true;
            saveInvoiceButton.disabled = true;
            const oldLabel = saveInvoiceButton.innerHTML;
            saveInvoiceButton.textContent = 'جارٍ تجهيز صورة الفاتورة...';
            say('');
            let timer, renderTimer;
            const abort = new AbortController();
            try {
                if (!window.TishPaperInvoiceImage?.create) throw new Error('PNG exporter unavailable');
                const endpoint = new URL(liveInvoiceUrl, location.href);
                if (endpoint.origin !== location.origin) throw new Error('Unexpected invoice origin');
                endpoint.searchParams.set('json', '1');
                timer = setTimeout(() => abort.abort(), 15000);
                const response = await fetch(endpoint, {
                    credentials:'same-origin', cache:'no-store', signal:abort.signal,
                    headers:{Accept:'application/json'}
                });
                if (!response.ok) throw new Error('Invoice HTTP ' + response.status);
                if (!(response.headers.get('content-type') || '').includes('application/json'))
                    throw new Error('Invoice response is not JSON');
                const receipt = await response.json();
                clearTimeout(timer);
                if (!receipt || !receipt.number || !Array.isArray(receipt.items))
                    throw new Error('Invalid invoice JSON');
                const blob = await Promise.race([
                    window.TishPaperInvoiceImage.create(receipt, receiptArtAssets),
                    new Promise((_, reject) => {
                        renderTimer = setTimeout(() => reject(new Error('PNG rendering timed out')), 25000);
                    })
                ]);
                if (!blob || !blob.size || blob.type !== 'image/png') throw new Error('Invalid PNG');
                const filename = 'Tish-Invoice-' + String(receipt.number).replace(/[^a-zA-Z0-9_-]/g, '_') + '.png';
                const nextUrl = URL.createObjectURL(blob);
                if (objectUrl) URL.revokeObjectURL(objectUrl);
                objectUrl = nextUrl;
                download.href = objectUrl;
                download.download = filename;
                preview.src = objectUrl;
                show(preview);
                hint.textContent = embedded
                    ? localized('إذا منع إنستغرام الحفظ، افتح القائمة ⋮ واختر فتح في المتصفح، ثم احفظ الفاتورة. يمكنك أيضاً تصوير الفاتورة المعروضة.',
                        'If Instagram blocks saving, use ⋮ to open in your browser and save, or screenshot the preview.')
                    : localized('يمكنك الضغط مطولاً على الصورة أو استخدام زر التنزيل أو المشاركة.',
                        'Long-press the image or use Download or Share.');
                show(download);
                show(openImage);
                hide(share);
                file = null;
                try {
                    if (typeof File === 'function' && typeof navigator.share === 'function') {
                        file = new File([blob], filename, {type:'image/png'});
                        if (typeof navigator.canShare !== 'function' || navigator.canShare({files:[file]})) show(share);
                    }
                } catch (error) { file = null; }
                say(localized('صورة الفاتورة جاهزة للحفظ.', 'Invoice image is ready.'));
                // In-app WebViews frequently ignore asynchronous blob downloads.
                // Keep the image in the current page and require a fresh tap.
                openDialog();
            } catch (error) {
                console.error('TISH live invoice save:', error);
                say('تعذر تجهيز الصورة. أعد المحاولة أو استخدم عرض الفاتورة.');
            } finally {
                clearTimeout(timer);
                clearTimeout(renderTimer);
                busy = false;
                saveInvoiceButton.disabled = false;
                saveInvoiceButton.innerHTML = oldLabel;
            }
        });
        window.addEventListener('pagehide', event => {
            if (!event.persisted && objectUrl) URL.revokeObjectURL(objectUrl);
        });

})();
</script>

<script>
(function () {
    const back = document.getElementById('tishTrackBack');
    if (!back) return;
    back.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
        try {
            const previous = new URL(document.referrer);
            const current = new URL(location.href);
            // Never send the customer to an external or admin page.
            if (previous.origin === current.origin &&
                (previous.pathname === '/menu' || previous.pathname.startsWith('/menu/')) &&
                previous.pathname !== current.pathname &&
                history.length > 1) {
                event.preventDefault();
                history.back();
            }
        } catch (_) { /* Native link falls back to this branch's My Orders. */ }
    });
})();
</script>
</body>
</html>

