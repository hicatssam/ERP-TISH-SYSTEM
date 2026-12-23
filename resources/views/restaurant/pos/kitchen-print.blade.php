<!doctype html>
<html lang="ar" dir="rtl">
<head>
    @include('layouts.print.fonts')
    <meta charset="utf-8">
    <title>تذكرة المطبخ — {{ $order->order_number }}</title>
    <style>
        *{box-sizing:border-box}body{font-family:Cairo,Arial,sans-serif;margin:0;padding:16px;color:#111}
        .receipt{width:80mm;max-width:100%;margin:0 auto}h1{text-align:center;font-size:18px;margin:0 0 6px}
        .meta{font-size:12px;line-height:1.7;border-block:1px dashed #888;padding:8px 0;margin:8px 0}
        h2{font-size:15px;margin:14px 0 5px}.item{display:flex;gap:8px;justify-content:space-between;border-bottom:1px dotted #bbb;padding:7px 0;font-size:13px}
        .notes{font-size:13px;color:#000;font-weight:800;margin:3px 0 8px}.no-print{margin:0 auto 12px;display:block}
        @media print{body{padding:0}.no-print{display:none}.receipt{width:80mm}}
    </style>
</head>
<body>
    <button class="no-print" type="button" onclick="window.focus(); window.print()">طباعة التذكرة</button>
    <div class="receipt">
        <h1>تذكرة المطبخ</h1>
        <div class="meta">
            <div><strong>{{ $order->order_number }}</strong> — {{ $order->location?->name }}</div>
            <div>الوقت: {{ ($order->confirmed_at ?? $order->created_at)?->copy()->timezone('Asia/Gaza')->format('Y-m-d H:i') }}</div>
            @if($order->restaurantTable)<div>الطاولة: {{ $order->restaurantTable->displayName() }}</div>@endif
            @php
                $creator = $order->creator;
                $creatorName = $creator
                    ? (trim((string)$creator->employee?->full_name)
                        ?: trim((string)$creator->username)
                        ?: $creator->displayName())
                    : 'غير مسجل';
            @endphp
            <div>منشئ الطلب / Cashier:
                <strong>{{ $creatorName }}</strong>
            </div>
        </div>
        


@foreach($order->kitchenTickets as $ticket)
            <h2>{{ $ticket->station?->name ?? 'المطبخ' }} · {{ $ticket->ticket_number }}</h2>
            @foreach($ticket->items as $item)
                @continue($item->cancelled_at !== null)
                <div class="item"><strong>{{ $item->product_name }}</strong><strong>× {{ (float) $item->quantity }}</strong></div>
                @if($item->kitchen_notes)<div class="notes">{{ $item->kitchen_notes }}</div>@endif
            @endforeach
        @endforeach

{{-- TISH-KITCHEN-ORDER-NOTES-V31.1 --}}
@if(filled($order->notes))
<div style="
    display:block;
    width:100%;
    box-sizing:border-box;
    border-top:1px dashed #000;
    padding:4px 0;
    margin:4px 0;
    color:#000;
    font-size:12px;
    line-height:1.4;
    text-align:right;
    direction:rtl;
    break-inside:avoid;
    page-break-inside:avoid;
    overflow-wrap:anywhere;
">
    <div style="font-size:11px;font-weight:800;">
        ملاحظات الطلب:
    </div>
    <div dir="auto"
         style="font-weight:700;white-space:pre-wrap;overflow-wrap:anywhere;">{{ trim((string)$order->notes) }}</div>
</div>
@endif

    </div>
    
<script>
// TISH-KITCHEN-PRINT-V28.1
(() => {

    let clicked = false;

    document.querySelector('.no-print')
        ?.addEventListener('click', () => {
            clicked = true;
        });

    if (new URLSearchParams(location.search).has('preview')) {
        return;
    }

    Promise.race([
        document.fonts?.ready || Promise.resolve(),
        new Promise(resolve => setTimeout(resolve,2500))
    ]).catch(() => {}).then(() => {

        if (!clicked) {
            window.focus();
            window.print();
        }

    });

})();
</script>


<script>
(() => {
    if (window.parent === window) return;
    if (window.name !== 'tish-pos-print-frame') return;

    let finished = false;

    // TISH-POS-DIRECT-PRINT-V30
    if (new URLSearchParams(window.location.search)
        .get('tish_direct') === '1') {

        window.addEventListener('afterprint', finishPrint);
    }


    function finishPrint() {
        if (finished) return;

        finished = true;

        window.parent.postMessage({
            type: 'tish-pos-print-finished'
        }, window.location.origin);
    }

    // V28.1: close only on explicit request.

    document.addEventListener('click', event => {
        const button = event.target.closest('button, a');

        if (!button) return;

        const text = button.textContent.trim();

        const handler = button.getAttribute('onclick') || '';

        if (
            handler.includes('window.close()')
            || /^(إغلاق|اغلاق|close|إغلاق\s*\/\s*close)$/i.test(text)
        ) {
            event.preventDefault();
            event.stopImmediatePropagation();
            finishPrint();
        }

    }, true);
})();
</script>

</body>
</html>

