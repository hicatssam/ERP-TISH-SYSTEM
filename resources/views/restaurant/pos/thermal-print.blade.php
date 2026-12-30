
{{-- TISH-PRINT-ACTIVE-LINES-V39.9 --}}
@php
    if (isset($invoice)
        && $invoice instanceof \App\Models\Invoice) {

        $invoice->loadMissing('items');

        $invoice->setRelation(
            'items',
            $invoice->items->filter(
                fn($line)=>(float)$line->quantity>0
            )->values()
        );
    }

    foreach ([$order ?? null,$sourceOrder ?? null] as $printOrderV399) {

        if ($printOrderV399 instanceof \App\Models\Order) {

            $printOrderV399->loadMissing('items');

            $printOrderV399->setRelation(
                'items',
                $printOrderV399->items->filter(
                    fn($line)=>(float)$line->quantity>0
                )->values()
            );
        }
    }
@endphp

@php
    $theme = app(\App\Services\PrintThemeService::class)->settings();
    $logo = app(\App\Services\PrintThemeService::class)->customerInvoiceLogoSource();
    $currency = $invoice?->currency?->symbol ?: ($theme['currency_symbol'] ?? '₪');
    $money = fn ($n) => number_format((float)$n,2);
    $qty = fn ($n) => rtrim(rtrim(number_format((float)$n,3,'.',''),'0'),'.');
    $refund = $invoice?->refundSummary();
    $state = $refund['state'] ?? $invoice?->paymentStatusValue();
    $paymentLabel = match(true) {
        $invoice && !$invoice->isActive() => 'ملغاة',
        $state === 'refunded' => 'مستردة بالكامل',
        $state === 'partially_refunded' => 'مستردة جزئيًا',
        $state === 'paid' => 'مدفوعة',
        $state === 'partially_paid' => 'مدفوعة جزئيًا',
        $order->payments()->where('status','pending_verification')->exists() => 'بانتظار التحقق',
        default => 'غير مدفوعة',
    };
    $tickets = $includeKitchen ? $order->kitchenTickets : collect();

    // TISH-ADDITIONS-PRINT-FILTER-V34
    $tishAdditionIds = null;

    if ($includeKitchen && request()->filled('addition_token')) {
        // One token per saved edit; several edits may share one ticket.
        $tishTokens = is_string(request()->query('addition_token'))
            ? array_unique(explode(',', request()->query('addition_token'))) : [];

        abort_unless(
            $tishTokens !== [] && count($tishTokens) <= 20
                && collect($tishTokens)->every(fn ($token) => \Illuminate\Support\Str::isUuid($token)),
            422
        );

        $tishMeta = $order->public_order_meta ?? [];

        if (is_string($tishMeta)) {
            $tishMeta = json_decode($tishMeta, true);
        }

        $tishAdditionIds = collect();

        foreach ($tishTokens as $tishToken) {
            $tishEdit = $tishMeta['pos_unified_edits'][$tishToken] ?? null;

            abort_unless(is_array($tishEdit), 404);

            abort_unless(
                (int) ($tishEdit['user_id'] ?? 0) === (int) auth()->id(),
                403
            );

            $tishAdditionIds = $tishAdditionIds->merge($tishEdit['appended_item_ids'] ?? []);
        }

        $tishAdditionIds = $tishAdditionIds->map(fn ($id) => (int) $id)->unique()->values();

        abort_if($tishAdditionIds->isEmpty(), 422);

        $tickets = $tickets->filter(
            fn ($ticket) => $ticket->items->contains(
                fn ($item) => $tishAdditionIds->contains(
                    (int) $item->order_item_id
                )
            )
        )->values();
    }
    // Count printed rows, not units: ten burgers on one row do not require ten rows.
    $densityFor = static fn (int $rows): string => match (true) {
        $rows >= 10 => 'dense',
        $rows >= 5 => 'compact',
        default => 'normal',
    };
    $invoiceDensity = $densityFor($invoice?->items?->count() ?? 0);
    // Use the original order's customer and creator, never the current viewer.
    $customerName = $invoice ? (trim((string) $order->customer?->name) ?: trim((string) $order->guest_name) ?: 'عميل نقدي / Walk-in') : null;
    $cashier = $order->creator;
    $cashierName = $cashier
        ? (trim((string) $cashier->employee?->full_name) ?: trim((string) $cashier->username) ?: $cashier->displayName())
        : 'غير مسجل / Unknown';
    $kitchenDensity = $densityFor((int) $tickets->sum(fn ($ticket) => $ticket->items->count()));
    $service = $order->restaurant_service_type?->label() ?? 'طلب مطعم';
    $serviceEn = match($order->restaurant_service_type?->value) {
        'dine_in' => 'Dine-in', 'takeaway' => 'Takeaway', 'outdoor' => 'Curbside pickup',
        'delivery' => 'Delivery', 'phone' => 'Phone', 'web' => 'Web', default => 'Restaurant order',
    };
    $paymentEn = match($paymentLabel) {
        'ملغاة' => 'Cancelled', 'مستردة بالكامل' => 'Fully refunded',
        'مستردة جزئيًا' => 'Partially refunded', 'مدفوعة' => 'Paid',
        'مدفوعة جزئيًا' => 'Partially paid', 'بانتظار التحقق' => 'Pending verification',
        default => 'Unpaid',
    };
    $kitchenStatusEn = ['queued'=>'Awaiting preparation','preparing'=>'Preparing','ready'=>'Ready','served'=>'Served','cancelled'=>'Cancelled'];
    $invoiceAt = ($invoice?->issued_at ?? $invoice?->created_at)?->copy()->setTimezone('Asia/Gaza');
    $kitchenAt = ($order->confirmed_at ?? $order->created_at)?->copy()->setTimezone('Asia/Gaza');
    $weekdays = ['Sunday'=>'الأحد','Monday'=>'الاثنين','Tuesday'=>'الثلاثاء','Wednesday'=>'الأربعاء','Thursday'=>'الخميس','Friday'=>'الجمعة','Saturday'=>'السبت'];
    $dayLabel = fn ($at) => $at ? ($weekdays[$at->format('l')] ?? '').' / '.$at->format('l') : '—';
    // Keep the original transaction description and only supplement it with
    // the other language from existing catalogue fields when present.
    $otherName = function ($snapshot, $model) {
        $snapshot = trim((string) $snapshot);
        $hasArabic = preg_match('/\p{Arabic}/u', $snapshot);
        $candidate = trim((string) ($hasArabic ? $model?->name : $model?->name_ar));
        if ($candidate === '' || $snapshot === '' || mb_stripos($snapshot, $candidate) !== false) return null;
        if ($hasArabic && preg_match('/\p{Arabic}/u', $candidate)) return null;
        if (!$hasArabic && !preg_match('/\p{Arabic}/u', $candidate)) return null;
        return $candidate;
    };
@endphp
<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>طباعة / Print {{ $order->order_number }}</title>
@include('layouts.print.fonts')
<style>
*{box-sizing:border-box}body{margin:0;background:#eee;color:#111;font:12px Cairo,Arial,sans-serif}.toolbar{padding:10px;display:flex;flex-wrap:wrap;justify-content:center;gap:8px;background:white}.toolbar button,.toolbar a{font:inherit;padding:8px;border:1px solid #888;background:white;color:#111;border-radius:4px;text-decoration:none;cursor:pointer}.receipt{width:{{ $paperWidth === 58 ? 46 : 64 }}mm;max-width:100%;margin:12px auto;padding:1.5mm;background:white;line-height:1.55;overflow-wrap:anywhere}h1,h2,p{margin:0}h1{text-align:center;font-size:17px}h2{font-size:14px;margin-top:9px}.center{text-align:center}.logo{display:block;max-width:30mm;max-height:18mm;margin:0 auto 5px;filter:grayscale(1)}.meta{border-block:1px dashed;padding:5px 0;margin:7px 0}.number{text-align:center;font-size:22px;font-weight:bold}table{width:100%;border-collapse:collapse;font-size:11px}td,th{padding:5px 1px;border-bottom:1px dotted #888;text-align:right;vertical-align:top}.amount{text-align:left;direction:ltr;white-space:nowrap}.line{display:flex;justify-content:space-between;gap:5px}.total{border-top:2px solid;font-size:15px;font-weight:bold;padding-top:5px}.status{border:1px solid;text-align:center;font-weight:bold;margin:8px 0;padding:4px}.kitchen-item{border-bottom:1px dashed;padding:6px 0;break-inside:avoid}.kitchen-item .line{font-size:15px;font-weight:bold}.note{font-weight:bold}.cancelled{text-decoration:line-through}

/* Kitchen copy uses the same paper width, logo, font and dotted rules as the customer invoice. */
.kitchen-copy .kitchen-title{font-size:14px;font-weight:700}
.kitchen-copy .kitchen-meta .line{align-items:baseline;gap:4px}
.kitchen-copy .kitchen-meta .line>span:last-child{text-align:left}
.kitchen-copy .kitchen-order{font-size:14px;font-weight:900}
.kitchen-copy .kitchen-order bdi{overflow-wrap:anywhere}
.kitchen-copy .kitchen-service{border:1.5px solid #111;padding:4px 3px;margin:6px 0 8px;break-inside:avoid}
.kitchen-copy .kitchen-service strong{display:block;font-size:17px;line-height:1.3}
.kitchen-copy .kitchen-service span{display:block;font-size:13px;font-weight:800}
.kitchen-copy .kitchen-station{break-after:avoid;page-break-after:avoid}
.kitchen-copy .kitchen-station h2{font-size:13px;margin:8px 0 0}
.kitchen-copy .kitchen-station-meta{font-size:10px;gap:4px;align-items:baseline}
.kitchen-copy .kitchen-table{table-layout:fixed;margin-top:4px;font-size:13px}
.kitchen-copy .kitchen-qty-col{width:22%}
.kitchen-copy .kitchen-table th{border-block:1px solid #111;font-size:11px;padding:4px 2px}
.kitchen-copy .kitchen-table td{padding:6px 2px;border-bottom:1px dotted #555;vertical-align:top}
.kitchen-copy .kitchen-qty{text-align:center;font-weight:900;font-variant-numeric:tabular-nums}
.kitchen-copy td.kitchen-qty{font-size:16px}
.kitchen-copy .kitchen-name{font-size:14px;line-height:1.45}
.kitchen-copy .kitchen-notes{margin-top:3px;padding:3px 5px;border-inline-start:2px solid #111;font-size:11px;line-height:1.5;white-space:pre-wrap;overflow-wrap:anywhere}
.kitchen-copy .kitchen-cancel{font-size:11px;font-weight:900;border:1px solid #111;padding:2px;margin-top:3px}
.kitchen-copy .kitchen-footer{border-top:2px solid #111;margin-top:8px;padding-top:5px;font-size:11px;font-weight:700}
.kitchen-copy .kitchen-item{break-inside:avoid;page-break-inside:avoid}
@if($paperWidth === 58)
.kitchen-copy .kitchen-order,.kitchen-copy .kitchen-name{font-size:12px}
.kitchen-copy .kitchen-service strong{font-size:15px}
.kitchen-copy .kitchen-station-meta{flex-wrap:wrap}
@endif

/* Compact bilingual labels, without shrinking the operational quantities. */
.receipt .en{display:block;font-size:.83em;font-weight:500;line-height:1.3;direction:ltr;unicode-bidi:isolate}
.receipt .bi-label{min-width:0}
.receipt .meta .line{align-items:baseline;padding:2px 0}
.receipt .meta .line>span:last-child{text-align:left}
.receipt .meta bdi{direction:ltr;text-align:left}
.receipt .day-value{font-weight:700;text-align:left}
.receipt .doc-title{font-size:14px;font-weight:700}
.receipt .item-alt{display:block;font-size:10px;line-height:1.35;font-weight:500;margin-top:2px;overflow-wrap:anywhere}
.receipt th .en{font-size:9px}
.receipt .status .en{font-size:11px}
.receipt .time-zone{font-size:9px;margin-top:2px}
.receipt .kitchen-service strong .en{font-size:12px}
.receipt .customer-copy{font-variant-numeric:tabular-nums}
@if($paperWidth === 58)
.receipt .meta,.receipt .line{font-size:10px}
.receipt .total{font-size:13px}
.receipt th .en{font-size:8px}
.receipt .item-alt{font-size:9px}
.receipt .amount{font-size:10px}
@endif
/* Fit within the printable area of narrow thermal drivers.
   Keep the page length automatic and wrap content rather than clipping it. */
.receipt .line>*{min-width:0;overflow-wrap:anywhere}
.receipt .line>bdi{flex-shrink:0;max-width:62%;white-space:normal;text-align:left}
.receipt .meta .line>bdi{flex-shrink:1}
.receipt .customer-copy,.customer-copy{font-variant-numeric:tabular-nums}
.customer-copy table{table-layout:fixed;width:100%}
.customer-copy th:nth-child(1){width:42%}
.customer-copy th:nth-child(2){width:12%}
.customer-copy th:nth-child(3),.customer-copy th:nth-child(4){width:23%}
.customer-copy td,.customer-copy th{overflow-wrap:anywhere;white-space:normal}
.customer-copy td.amount{font-size:10px;font-variant-numeric:tabular-nums}
.receipt img{max-width:100%;object-fit:contain}
.receipt .logo{max-width:26mm}
.receipt .kitchen-station-meta{flex-wrap:wrap}
@if($paperWidth === 58)
.customer-copy table{font-size:10px}
.customer-copy td.amount{font-size:9px}
@endif
/* Compact bilingual thermal design. The 64/46 mm safe widths stay intact. */
.receipt{line-height:1.3}
.receipt .logo{max-width:23mm;max-height:15mm;margin-bottom:2px}
.receipt h1{font-size:15px;line-height:1.25}
.receipt .doc-title,.receipt .kitchen-title{font-size:11px;margin-top:2px}
.receipt .doc-title .en,.receipt .kitchen-title .en,
.receipt .line .bi-label .en,.receipt .line .service-value .en,
.receipt .status .en{display:inline;font-size:.85em;font-weight:inherit}
.receipt .meta{border-block:1px solid #111;padding:3px 0;margin:5px 0}
.receipt .meta .line{padding:1px 0;font-size:10px;align-items:baseline;gap:3px}
.receipt .meta .line>span:first-child{flex:0 1 43%}
.receipt .meta .line>span:last-child,.receipt .meta .line>bdi{flex:1;text-align:left;font-weight:700;max-width:none}
.receipt .date-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.1fr) minmax(0,.9fr);border-top:1px solid #111;margin-top:3px;padding-top:3px;text-align:center;break-inside:avoid}
.receipt .date-cell{padding:1px 2px;min-width:0;overflow-wrap:anywhere}
.receipt .date-cell+.date-cell{border-inline-start:1px solid #777}
.receipt .date-label{display:block;font-size:9px;line-height:1.25}
.receipt .date-value{display:block;font-size:10px;font-weight:800;margin-top:2px;line-height:1.25}
.receipt .date-cell .en{font-size:9px}
.receipt .date-grid .time-zone{font-size:8px;line-height:1.2}
.customer-copy table,.kitchen-copy .kitchen-table{font-size:10px;margin:4px 0 0}
.receipt table thead th{background:#111;color:#fff;font-weight:800;padding:3px 1px;border-bottom:1px solid #111;line-height:1.2;print-color-adjust:exact;-webkit-print-color-adjust:exact}
.receipt table thead .en{font-size:8px;color:inherit;margin-top:1px}
.customer-copy th:nth-child(1){width:44%}
.customer-copy th:nth-child(2){width:14%;text-align:center}
.customer-copy th:nth-child(3),.customer-copy th:nth-child(4){width:21%;text-align:center}
.customer-copy td:nth-child(2){text-align:center}
.customer-copy td.amount{font-size:10px;text-align:center}
.customer-copy td:first-child{font-weight:700}
.customer-copy td,.kitchen-copy .kitchen-table td{padding:3px 1px;vertical-align:middle}
.receipt tbody tr{break-inside:avoid;page-break-inside:avoid}
.receipt .item-alt{font-size:9px;margin-top:1px;line-height:1.25;font-weight:500}
.receipt .summary{margin-top:3px;font-size:10px}
.receipt .summary .line{padding:1px 0;align-items:baseline;gap:3px}
.receipt .summary .line .bi-label{flex:1}
.receipt .summary .total{margin:3px 0;padding:4px 0;border-block:1.5px solid #111;font-size:14px}
.receipt .summary .total .en{font-size:10px}
.receipt .status{border:1px solid #111;border-radius:2px;padding:3px 2px;margin:5px 0;font-size:10px;line-height:1.3;break-inside:avoid}
.receipt .status .en{font-size:9px}
.receipt .receipt-footer{border-top:1px solid #111;padding-top:3px;font-weight:700;font-size:10px}
.kitchen-copy .kitchen-service{margin:4px 0;padding:3px 2px}
.kitchen-copy .kitchen-service strong{font-size:14px}
.kitchen-copy .kitchen-service strong .en{display:inline;font-size:11px}
.kitchen-copy .kitchen-station h2{font-size:12px;margin-top:5px}
.kitchen-copy .kitchen-name{font-size:12px}
.kitchen-copy .kitchen-table td.kitchen-qty{font-size:15px}
.kitchen-copy .kitchen-notes{font-size:10px;margin-top:2px;padding:2px 3px}
.kitchen-copy .kitchen-footer{margin-top:5px;padding-top:3px}
@if($paperWidth === 58)
.receipt .meta .line{font-size:9px}
.receipt .date-label,.receipt .date-value,.receipt .date-cell .en{font-size:8px}
.receipt .date-cell{padding-inline:1px}
.customer-copy table,.customer-copy td.amount{font-size:9px}
.customer-copy th:nth-child(1){width:40%}
.customer-copy th:nth-child(2){width:16%}
.customer-copy th:nth-child(3),.customer-copy th:nth-child(4){width:22%}
.receipt .summary .total{font-size:12px}
@endif
/* Adaptive density: compress product rows only, not financial totals or instructions.
   A finite lower limit protects thermal legibility; long orders may grow in length. */
.receipt{--item-font:10px;--item-alt-font:9px;--item-pad:2px;--kitchen-name-font:12px;--kitchen-qty-font:15px;--kitchen-note-font:10px}
.receipt[data-density="compact"]{--item-font:9.5px;--item-alt-font:8.5px;--item-pad:1.5px;--kitchen-name-font:11.5px;--kitchen-qty-font:14px}
.receipt[data-density="dense"]{--item-font:9px;--item-alt-font:8px;--item-pad:1px;--kitchen-name-font:11px;--kitchen-qty-font:13px}
.customer-copy table,.customer-copy td.amount{font-size:var(--item-font)}
.customer-copy tbody td,.kitchen-copy .kitchen-table tbody td{padding:var(--item-pad) 1px;line-height:1.25}
.receipt .item-alt{font-size:var(--item-alt-font);line-height:1.2;margin-top:0}
.kitchen-copy .kitchen-name{font-size:var(--kitchen-name-font);line-height:1.25}
.kitchen-copy .kitchen-table td.kitchen-qty{font-size:var(--kitchen-qty-font);vertical-align:top}
.kitchen-copy .kitchen-notes{font-size:var(--kitchen-note-font);line-height:1.3;margin-top:1px;padding:1px 3px}
.kitchen-copy .kitchen-cancel{font-size:11px;line-height:1.3;margin-top:1px}
.receipt .discount-line{font-weight:800}
.receipt .discount-line>bdi{font-weight:900}
.receipt .social-footer{display:flex;align-items:center;justify-content:center;gap:4px;flex-wrap:wrap;margin-top:3px;font-size:9px;line-height:1.25;color:#111}
.receipt .social-footer svg{width:11px;height:11px;flex:none}
.receipt .social-footer a{color:inherit;text-decoration:none;font-weight:800}
.receipt .social-footer bdi{white-space:nowrap}
@if($paperWidth === 58)
.receipt[data-density="normal"]{--item-font:9px;--item-alt-font:8px;--kitchen-name-font:11px}
.receipt[data-density="compact"],.receipt[data-density="dense"]{--item-font:9px;--item-alt-font:8px;--kitchen-name-font:10.5px}
@endif
/* Inline bilingual item names and column headings: no forced second line. */
.receipt{line-height:1.18}
.receipt .logo{max-width:19mm;max-height:12mm;margin-bottom:1px}
.receipt h1{font-size:13px;line-height:1.1;margin:1px 0}
.receipt .doc-title,.receipt .kitchen-title{font-size:10px;margin-top:1px}
.receipt .meta{border-block:1px solid #111;padding:2px 0;margin:3px 0}
.receipt .meta .line{padding:.5px 0;font-size:9px;align-items:baseline;gap:2px}
.receipt .meta .line>span:first-child{flex:0 1 41%}
.receipt .meta .line>span:last-child,.receipt .meta .line>bdi{flex:1;text-align:left;font-weight:700;max-width:none}
.receipt .date-grid{display:grid;grid-template-columns:minmax(0,.9fr) minmax(0,1fr) minmax(0,.9fr);border-top:1px solid #111;margin-top:2px;padding-top:2px;text-align:center;break-inside:avoid}
.receipt .date-cell{padding:0 2px;min-width:0;overflow-wrap:anywhere}
.receipt .date-cell+.date-cell{border-inline-start:1px solid #777}
.receipt .date-label,.receipt .date-grid .time-zone{display:none}
.receipt .date-value{display:block;font-size:10px;font-weight:800;margin-top:0;line-height:1.1}
.receipt table thead th{font-size:8.5px;line-height:1.05;vertical-align:middle;overflow-wrap:normal;word-break:normal;padding:2px 1px}
.receipt table thead th .en{display:inline;font-size:7px;margin:0;white-space:nowrap}
.customer-copy th:nth-child(1){width:40%}
.customer-copy th:nth-child(2){width:16%}
.customer-copy th:nth-child(3),.customer-copy th:nth-child(4){width:22%}
.customer-copy td,.kitchen-copy .kitchen-table td{padding:1px 1px;vertical-align:middle}
.receipt .item-alt{display:inline;margin:0;line-height:inherit;overflow-wrap:anywhere}
.receipt .item-alt bdi{white-space:normal;overflow-wrap:anywhere}
.receipt .item-separator{font-weight:400}
.receipt .summary{margin-top:1px;font-size:8.7px}
.receipt .summary .line{padding:0;align-items:baseline;gap:2px;line-height:1.12}
.receipt .summary .total{margin:1px 0;padding:1px 0;border-block:1px solid #111;font-size:10.4px}
.receipt .summary .total .en{font-size:8px}
.receipt .status{border:1px solid #111;border-radius:2px;padding:1px 1px;margin:3px 0;font-size:8.8px;line-height:1.12;break-inside:avoid}
.receipt .receipt-footer{border-top:1px solid #111;padding-top:2px;font-weight:700;font-size:9px}
.receipt .social-footer{gap:3px;margin-top:2px;font-size:8.5px;line-height:1.15}
.receipt .social-footer svg{width:10px;height:10px}
.kitchen-copy .kitchen-name{display:inline}
.kitchen-copy .kitchen-item td:first-child{vertical-align:top}
@if($paperWidth === 58)
.receipt table thead th{font-size:8px}
.receipt table thead th .en{font-size:6.8px}
.customer-copy th:nth-child(1){width:38%}
.customer-copy th:nth-child(2){width:18%}
.receipt .meta .line{font-size:8.5px}
.receipt .date-value{font-size:9px}
.receipt .summary .total{font-size:10px}
@endif
@page{size:auto;margin:0}
@media print{body{background:white}.toolbar{display:none!important}.receipt{margin:0 auto;max-width:100%}.receipt+.receipt{break-before:page;page-break-before:always}body[data-mode="customer"] .kitchen-copy,body[data-mode="kitchen"] .customer-copy{display:none}body[data-mode="kitchen"] .kitchen-copy{break-before:auto;page-break-before:auto}}

/* TISH FINAL COMPACT START */

/* Compact product rows */
.customer-copy{
    --item-font:9px;
    --item-alt-font:8px;
    --item-pad:1px;
    font-variant-numeric:tabular-nums;
}

.customer-copy[data-density="compact"],
.customer-copy[data-density="dense"]{
    --item-font:9px;
    --item-alt-font:8px;
    --item-pad:0.5px;
}

.customer-copy table{
    table-layout:fixed;
    margin-top:2px;
    font-size:var(--item-font);
}

.customer-copy th:nth-child(1){width:50%}
.customer-copy th:nth-child(2){width:12%}
.customer-copy th:nth-child(3),
.customer-copy th:nth-child(4){width:19%}

.customer-copy table thead th{
    font-size:8px;
    padding:2px 0.5px;
    line-height:1.1;
}

.customer-copy table thead th .en{
    font-size:7px;
}

.customer-copy tbody td{
    padding:var(--item-pad) 0.5px;
    line-height:1.12;
    vertical-align:middle;
}

.customer-copy td.amount{
    font-size:var(--item-font);
    white-space:nowrap;
}

.customer-copy .item-alt{
    display:inline;
    font-size:var(--item-alt-font);
    line-height:inherit;
    margin:0;
}

/* Uniform financial summary */
.receipt.customer-copy .summary{
    font-size:9px;
    font-weight:400;
    line-height:1.15;
    margin-top:1px;
}

.receipt.customer-copy .summary .line{
    padding:0.5px 0;
    margin:0;
    gap:3px;
    align-items:baseline;
    font-size:9px;
    font-weight:400;
    line-height:1.15;
}

.receipt.customer-copy .summary .line .bi-label,
.receipt.customer-copy .summary .line .en,
.receipt.customer-copy .summary .line>bdi{
    font-size:inherit;
    font-weight:400;
    line-height:inherit;
}

.receipt.customer-copy .summary .line>bdi{
    min-width:25%;
    direction:ltr;
    text-align:left;
    font-variant-numeric:tabular-nums;
}

.receipt.customer-copy .summary .total{
    font-size:10.5px;
    font-weight:700;
    margin:1px 0;
    padding:1px 0;
    border-block:1px solid #111;
}

.receipt.customer-copy .summary .total .bi-label,
.receipt.customer-copy .summary .total>bdi{
    font-weight:700;
}

.receipt.customer-copy .summary .total .en{
    font-size:8px;
    font-weight:700;
}

.receipt.customer-copy .status{
    margin:2px 0;
    padding:1px;
    font-size:8.5px;
    font-weight:600;
    line-height:1.15;
}

.receipt.customer-copy .status .en{
    font-size:inherit;
    font-weight:inherit;
}

.receipt.customer-copy .receipt-footer{
    padding-top:1px;
    font-size:8.5px;
}

@if($paperWidth === 58)
.customer-copy th:nth-child(1){width:44%}
.customer-copy th:nth-child(2){width:14%}
.customer-copy th:nth-child(3),
.customer-copy th:nth-child(4){width:21%}
@endif

/* TISH FINAL COMPACT END */


/* TISH DATE TABLE START */

.receipt.customer-copy .date-grid{
    grid-template-columns:40% 33% 27%;
    direction:rtl;
    border-top:1px solid #111;
    margin-top:2px;
    padding:2px 0 0;
    align-items:center;
}

.receipt.customer-copy .date-cell{
    border:0;
    padding:0 1px;
    text-align:center;
    line-height:1.15;
    font-size:9px;
}

.receipt.customer-copy .date-label,
.receipt.customer-copy .time-zone{
    display:none;
}

.receipt.customer-copy .date-value{
    display:inline;
    margin:0;
    font-size:9px;
    font-weight:600;
    line-height:1.15;
}

.receipt.customer-copy .date-cell .en:not(.time-zone){
    display:inline;
    margin-inline-start:2px;
    font-size:8px;
    font-weight:500;
}

.receipt.customer-copy table{
    margin-top:2px;
    table-layout:fixed;
}

.receipt.customer-copy th:nth-child(1){width:46%}
.receipt.customer-copy th:nth-child(2){width:14%}
.receipt.customer-copy th:nth-child(3),
.receipt.customer-copy th:nth-child(4){width:20%}

.receipt.customer-copy table thead th{
    padding:2px 1px;
    font-size:8px;
    font-weight:700;
    text-align:center;
    line-height:1.1;
    white-space:normal;
}

.receipt.customer-copy table thead th .en{
    display:inline;
    font-size:7px;
    font-weight:500;
    margin-inline-start:1px;
    white-space:nowrap;
}

.receipt.customer-copy tbody td{
    padding:0.8px 1px;
    line-height:1.12;
    vertical-align:middle;
}

.receipt.customer-copy td:first-child{
    font-size:9px;
    font-weight:600;
}

.receipt.customer-copy .item-alt{
    display:inline;
    font-size:8px;
    font-weight:500;
    line-height:inherit;
}

@if($paperWidth === 58)
.receipt.customer-copy th:nth-child(1){width:42%}
.receipt.customer-copy th:nth-child(2){width:16%}
.receipt.customer-copy th:nth-child(3),
.receipt.customer-copy th:nth-child(4){width:21%}

.receipt.customer-copy .date-value{
    font-size:8px;
}
@endif

/* TISH DATE TABLE END */


/* TISH POLISH START */

.receipt.customer-copy .meta{
    border-width:1px;
    margin:2px 0;
    padding:2px 0;
}

.receipt.customer-copy .meta .line{
    font-size:9px;
    padding:0.4px 0;
    line-height:1.15;
}

.receipt.customer-copy .meta .line>bdi,
.receipt.customer-copy .meta .line>span:last-child{
    font-weight:600;
}

/* Day, date and time */

.receipt.customer-copy .date-grid{
    grid-template-columns:45% 31% 24%;
    direction:rtl;
    align-items:center;
    margin-top:2px;
    padding:2px 0;
    border-top:1px solid #111;
}

.receipt.customer-copy .date-cell{
    border:0;
    padding:0 1px;
    font-size:9px;
    text-align:center;
    line-height:1.1;
}

.receipt.customer-copy .date-value{
    display:inline;
    font-size:9px;
    font-weight:600;
    line-height:1.1;
}

.receipt.customer-copy .weekday-separator{
    display:inline;
    font-size:8px;
    font-weight:400;
}

.receipt.customer-copy .date-cell .weekday-en{
    display:inline;
    font-size:8px;
    font-weight:500;
    margin:0;
    white-space:nowrap;
}

/* Product table */

.receipt.customer-copy th:nth-child(1){width:45%}
.receipt.customer-copy th:nth-child(2){width:15%}
.receipt.customer-copy th:nth-child(3),
.receipt.customer-copy th:nth-child(4){width:20%}

.receipt.customer-copy table thead th{
    text-align:center;
    padding:2px 0.5px;
    font-size:8px;
    font-weight:600;
    line-height:1.1;
}

.receipt.customer-copy .heading-ar{
    font-size:inherit;
    font-weight:600;
}

.receipt.customer-copy .heading-separator{
    font-size:6px;
    font-weight:400;
}

.receipt.customer-copy table thead th .en{
    display:inline;
    font-size:7px;
    font-weight:500;
    margin:0;
}

.receipt.customer-copy tbody td{
    padding:0.8px 0.5px;
    line-height:1.12;
    border-bottom:1px dotted #999;
    vertical-align:middle;
}

.receipt.customer-copy td:first-child{
    font-size:9px;
    font-weight:600;
    word-break:normal;
    overflow-wrap:anywhere;
}

.receipt.customer-copy .item-alt,
.receipt.customer-copy .item-alt bdi{
    font-size:8px;
    font-weight:400;
    word-break:normal;
    overflow-wrap:normal;
}

/* Payment summary */

.receipt.customer-copy .summary .total{
    font-size:10px;
    border-width:1px;
    padding:1px 0;
    margin:1px 0;
}

.receipt.customer-copy .summary .line:not(.total){
    font-size:9px;
    font-weight:400;
    padding:0.4px 0;
    line-height:1.1;
}

.receipt.customer-copy .status{
    font-size:8.5px;
    border-width:1px;
    padding:1px;
    margin:2px 0;
}

.receipt.customer-copy .social-footer{
    margin-top:1px;
    font-size:8.5px;
}

@if($paperWidth === 58)
.receipt.customer-copy .date-value{
    font-size:8px;
}
.receipt.customer-copy .date-cell .weekday-en{
    font-size:7.5px;
}
@endif

/* TISH POLISH END */


/* TISH KITCHEN FINAL START */

.receipt.kitchen-copy{
    line-height:1.18;
    font-variant-numeric:tabular-nums;
}

.receipt.kitchen-copy .logo{
    max-width:19mm;
    max-height:12mm;
    margin-bottom:1px;
}

.receipt.kitchen-copy h1{
    font-size:13px;
    margin:1px 0;
}

.receipt.kitchen-copy .kitchen-title{
    font-size:10px;
    margin:1px 0;
}

.receipt.kitchen-copy .meta{
    padding:2px 0;
    margin:2px 0;
    border-width:1px;
}

.receipt.kitchen-copy .kitchen-order{
    font-size:10px;
    font-weight:700;
}

/* Compact day, date and time */

.receipt.kitchen-copy .date-grid{
    grid-template-columns:45% 31% 24%;
    direction:rtl;
    align-items:center;
    padding:2px 0;
    margin-top:2px;
    border-top:1px solid #111;
}

.receipt.kitchen-copy .date-cell{
    padding:0 1px;
    border:0;
    text-align:center;
    line-height:1.1;
}

.receipt.kitchen-copy .date-label,
.receipt.kitchen-copy .time-zone{
    display:none;
}

.receipt.kitchen-copy .date-value{
    display:inline;
    margin:0;
    font-size:9px;
    font-weight:600;
    line-height:1.1;
}

.receipt.kitchen-copy .weekday-separator,
.receipt.kitchen-copy .weekday-en{
    display:inline;
    font-size:8px;
    font-weight:500;
    white-space:nowrap;
}

/* Service and kitchen station */

.receipt.kitchen-copy .kitchen-service{
    border-width:1px;
    margin:2px 0;
    padding:2px;
}

.receipt.kitchen-copy .kitchen-service strong{
    font-size:12px;
    line-height:1.15;
}

.receipt.kitchen-copy .kitchen-service strong .en{
    display:inline;
    font-size:10px;
}

.receipt.kitchen-copy .kitchen-station h2{
    font-size:10px;
    margin:2px 0 1px;
    text-align:right;
    line-height:1.2;
}

.receipt.kitchen-copy .kitchen-station h2 .en{
    display:inline;
    font-size:8px;
    font-weight:500;
}

.receipt.kitchen-copy .kitchen-station-meta{
    font-size:9px;
    margin:0;
    padding:1px 0;
    gap:2px;
    line-height:1.15;
}

/* Compact items and clear quantities */

.receipt.kitchen-copy .kitchen-table{
    margin-top:2px;
    table-layout:fixed;
}

.receipt.kitchen-copy .kitchen-qty-col{
    width:22%;
}

.receipt.kitchen-copy .kitchen-table thead th{
    font-size:9px;
    padding:2px 1px;
    text-align:center;
    line-height:1.1;
}

.receipt.kitchen-copy .heading-separator{
    font-size:7px;
}

.receipt.kitchen-copy .kitchen-table th .en{
    display:inline;
    font-size:8px;
    font-weight:500;
}

.receipt.kitchen-copy .kitchen-table tbody td{
    padding:1px 1px;
    border-bottom:1px dotted #888;
    vertical-align:middle;
    line-height:1.15;
}

.receipt.kitchen-copy .kitchen-name{
    display:inline;
    font-size:var(--kitchen-name-font);
    font-weight:650;
    line-height:1.15;
}

.receipt.kitchen-copy .item-alt{
    display:inline;
    font-size:9px;
    font-weight:400;
    margin:0;
    line-height:inherit;
}

.receipt.kitchen-copy td.kitchen-qty{
    font-size:var(--kitchen-qty-font);
    font-weight:800;
}

.receipt.kitchen-copy .kitchen-notes{
    font-size:10px;
    margin-top:1px;
    padding:1px 3px;
    line-height:1.25;
}

.receipt.kitchen-copy .kitchen-footer{
    border-top:1px solid #111;
    margin-top:3px;
    padding-top:2px;
    font-size:9px;
    line-height:1.15;
}

@if($paperWidth === 58)
.receipt.kitchen-copy .date-value{
    font-size:8px;
}
.receipt.kitchen-copy .weekday-en{
    font-size:7.5px;
}
.receipt.kitchen-copy .item-alt{
    font-size:8px;
}
@endif

/* TISH KITCHEN FINAL END */


/* TISH KITCHEN FONT START */

.receipt.kitchen-copy{
    --table-name-size:10.5px;
}

.receipt.kitchen-copy[data-density="compact"]{
    --table-name-size:10px;
}

.receipt.kitchen-copy[data-density="dense"]{
    --table-name-size:9.5px;
}

.receipt.kitchen-copy .kitchen-name,
.receipt.kitchen-copy .item-alt,
.receipt.kitchen-copy .item-alt bdi{
    font-size:var(--table-name-size);
    font-weight:500;
    line-height:1.2;
    letter-spacing:0;
}

.receipt.kitchen-copy .kitchen-table thead th,
.receipt.kitchen-copy .kitchen-table thead th .en{
    font-size:9px;
    font-weight:600;
    line-height:1.15;
}

.receipt.kitchen-copy .heading-separator,
.receipt.kitchen-copy .item-separator{
    font-size:inherit;
    font-weight:400;
    padding-inline:1px;
}

.receipt.kitchen-copy .kitchen-table tbody td{
    padding:1px 2px;
    vertical-align:middle;
    line-height:1.2;
}

.receipt.kitchen-copy td.kitchen-qty{
    font-size:13px;
    font-weight:700;
    text-align:center;
    vertical-align:middle;
}

@if($paperWidth === 58)
.receipt.kitchen-copy[data-density]{
    --table-name-size:9px;
}

.receipt.kitchen-copy .kitchen-table thead th,
.receipt.kitchen-copy .kitchen-table thead th .en{
    font-size:8px;
}
@endif

/* TISH KITCHEN FONT END */


/* TISH UNIFIED FINAL START */

.receipt:is(.customer-copy,.kitchen-copy){
    --unified-font:9.5px;
    --unified-padding:1px;
    line-height:1.2;
    padding:1.5mm;
    font-variant-numeric:tabular-nums;
}

.receipt[data-density="compact"]{
    --unified-font:9.5px;
    --unified-padding:0.7px;
}

.receipt[data-density="dense"]{
    --unified-font:9px;
    --unified-padding:0.5px;
}

/* Shared branding */

.receipt:is(.customer-copy,.kitchen-copy) .logo{
    max-width:19mm;
    max-height:12mm;
    margin:0 auto 1px;
}

.receipt:is(.customer-copy,.kitchen-copy) h1{
    font-size:13px;
    font-weight:700;
    line-height:1.15;
    margin:1px 0;
}

.receipt:is(.customer-copy,.kitchen-copy)
:is(.doc-title,.kitchen-title){
    font-size:10px;
    font-weight:600;
    line-height:1.15;
    margin:1px 0 2px;
}

/* Shared document information */

.receipt:is(.customer-copy,.kitchen-copy) .meta{
    border-block:1px solid #333;
    padding:1px 0;
    margin:2px 0;
}

.receipt:is(.customer-copy,.kitchen-copy) .meta .line{
    font-size:9px;
    font-weight:400;
    line-height:1.2;
    padding:0.5px 0;
    gap:3px;
}

.receipt:is(.customer-copy,.kitchen-copy) .meta .line>bdi,
.receipt:is(.customer-copy,.kitchen-copy) .meta .line>span:last-child{
    font-weight:600;
}

/* Shared date row */

.receipt:is(.customer-copy,.kitchen-copy) .date-grid{
    grid-template-columns:45% 31% 24%;
    direction:rtl;
    align-items:center;
    border-top:1px solid #333;
    padding:2px 0;
    margin:2px 0 0;
    gap:0;
}

.receipt:is(.customer-copy,.kitchen-copy) .date-cell{
    border:0;
    padding:0 1px;
    text-align:center;
    line-height:1.15;
}

.receipt:is(.customer-copy,.kitchen-copy) .date-cell:first-child{
    display:flex;
    align-items:center;
    justify-content:center;
    flex-wrap:wrap;
    gap:2px;
}

.receipt:is(.customer-copy,.kitchen-copy) .date-value{
    display:inline;
    font-size:9px;
    font-weight:600;
    margin:0;
}

.receipt:is(.customer-copy,.kitchen-copy) .weekday-en,
.receipt:is(.customer-copy,.kitchen-copy) .weekday-separator{
    display:inline;
    font-size:8px;
    font-weight:500;
    margin:0;
}

/* Shared product tables */

.receipt:is(.customer-copy,.kitchen-copy) table{
    table-layout:fixed;
    width:100%;
    margin:2px 0 0;
    border-collapse:collapse;
    font-size:var(--unified-font);
}

.receipt:is(.customer-copy,.kitchen-copy) table thead th{
    background:#111;
    color:#fff;
    padding:2px 1px;
    font-size:8px;
    font-weight:600;
    line-height:1.15;
    text-align:center;
    border:0;
}

.receipt:is(.customer-copy,.kitchen-copy) table thead th .en{
    display:inline;
    font-size:inherit;
    font-weight:inherit;
    margin:0;
}

.receipt:is(.customer-copy,.kitchen-copy) .heading-separator{
    font-size:7px;
    font-weight:400;
}

.receipt:is(.customer-copy,.kitchen-copy) table thead th:first-child{
    text-align:right;
}

.receipt:is(.customer-copy,.kitchen-copy) table tbody tr{
    border:0;
    padding:0;
}

.receipt:is(.customer-copy,.kitchen-copy) table tbody td{
    padding:var(--unified-padding) 1px;
    border:0;
    border-bottom:1px dotted #888;
    line-height:1.2;
    vertical-align:middle;
}

.receipt:is(.customer-copy,.kitchen-copy) table tbody td:first-child,
.receipt.kitchen-copy .kitchen-name,
.receipt:is(.customer-copy,.kitchen-copy) .item-alt,
.receipt:is(.customer-copy,.kitchen-copy) .item-alt bdi{
    font-size:var(--unified-font);
    font-weight:500;
    line-height:1.2;
    word-break:normal;
    overflow-wrap:anywhere;
}

.receipt:is(.customer-copy,.kitchen-copy) .item-alt{
    display:inline;
    margin:0;
}

.receipt:is(.customer-copy,.kitchen-copy) .item-separator{
    font-weight:400;
    padding-inline:1px;
}

/* Customer invoice columns */

.receipt.customer-copy th:nth-child(1){width:46%}
.receipt.customer-copy th:nth-child(2){width:14%}
.receipt.customer-copy th:nth-child(3),
.receipt.customer-copy th:nth-child(4){width:20%}

.receipt.customer-copy td.amount{
    font-size:var(--unified-font);
    font-weight:400;
    white-space:normal;
}

/* Kitchen ticket */

.receipt.kitchen-copy .kitchen-qty-col{
    width:21%;
}

.receipt.kitchen-copy td.kitchen-qty{
    font-size:13px;
    font-weight:700;
    text-align:center;
    vertical-align:middle;
}

.receipt.kitchen-copy .kitchen-service{
    border:1px solid #333;
    margin:2px 0;
    padding:1px;
}

.receipt.kitchen-copy .kitchen-service strong{
    font-size:10.5px;
    line-height:1.2;
}

.receipt.kitchen-copy .kitchen-station h2{
    font-size:9.5px;
    font-weight:600;
    margin:1px 0;
    line-height:1.2;
}

.receipt.kitchen-copy .kitchen-station-meta{
    font-size:8.5px;
    align-items:center;
    padding:1px 0;
    line-height:1.2;
    gap:3px;
}

/* Shared visual hierarchy */

.receipt.customer-copy .summary .total{
    font-size:10.5px;
    border-width:1px;
    padding:1px 0;
    margin:1px 0;
}

.receipt.customer-copy .summary .line:not(.total){
    font-size:9px;
    font-weight:400;
    line-height:1.15;
    padding:0.5px 0;
}

.receipt.customer-copy .status{
    font-size:8.5px;
    border-width:1px;
    padding:1px;
    margin:2px 0;
}

.receipt.kitchen-copy .kitchen-footer,
.receipt.customer-copy .receipt-footer{
    border-top:1px solid #333;
    font-size:8.5px;
    font-weight:600;
    line-height:1.15;
    margin-top:2px;
    padding-top:2px;
}

.receipt.customer-copy .social-footer{
    margin-top:1px;
    font-size:8.5px;
}

@if($paperWidth === 58)

.receipt:is(.customer-copy,.kitchen-copy)[data-density]{
    --unified-font:9px;
}

.receipt.customer-copy th:nth-child(1){width:42%}
.receipt.customer-copy th:nth-child(2){width:16%}
.receipt.customer-copy th:nth-child(3),
.receipt.customer-copy th:nth-child(4){width:21%}

.receipt.kitchen-copy .kitchen-qty-col{width:23%}

.receipt:is(.customer-copy,.kitchen-copy) .date-value{
    font-size:8px;
}

.receipt:is(.customer-copy,.kitchen-copy) .weekday-en{
    font-size:7.5px;
}

@endif

/* TISH UNIFIED FINAL END */


/* TISH TIME QTY START */

.receipt:is(.customer-copy,.kitchen-copy) .date-grid{
    grid-template-columns:40% 27% 33%;
    align-items:center;
}

.receipt:is(.customer-copy,.kitchen-copy) .date-value{
    font-size:9px;
    font-weight:600;
}

.receipt:is(.customer-copy,.kitchen-copy) .time-period{
    font-size:7.5px;
    font-weight:500;
    white-space:nowrap;
}

.receipt:is(.customer-copy,.kitchen-copy)
.date-cell:last-child{
    text-align:center;
    line-height:1.15;
}

.receipt.kitchen-copy td.kitchen-qty{
    font-size:11px;
    font-weight:600;
    line-height:1.15;
    text-align:center;
    vertical-align:middle;
}

.receipt.kitchen-copy th.kitchen-qty,
.receipt.kitchen-copy th.kitchen-qty .en{
    font-size:8px;
    font-weight:600;
}

.receipt.customer-copy tbody td:nth-child(2){
    font-size:var(--unified-font, 9.5px);
    font-weight:500;
    text-align:center;
    vertical-align:middle;
}

@if($paperWidth === 58)

.receipt:is(.customer-copy,.kitchen-copy) .time-period{
    font-size:7px;
}

.receipt.kitchen-copy td.kitchen-qty{
    font-size:10px;
}

@endif

/* TISH TIME QTY END */


/* TISH-THERMAL-BOLD-V1 */

.receipt.customer-copy,
.receipt.customer-copy * {
    color: #000 !important;
}

.receipt.customer-copy {
    font-weight: 700 !important;
}

.receipt.customer-copy .line,
.receipt.customer-copy .line span,
.receipt.customer-copy .line bdi,
.receipt.customer-copy .date-cell,
.receipt.customer-copy .date-value,
.receipt.customer-copy tbody td,
.receipt.customer-copy tbody td *,
.receipt.customer-copy strong,
.receipt.customer-copy b {
    font-weight: 700 !important;
}

.receipt.customer-copy .bi-label,
.receipt.customer-copy .en {
    font-weight: 600 !important;
}

.receipt.customer-copy h1,
.receipt.customer-copy .doc-title {
    font-weight: 800 !important;
}

.receipt.customer-copy .grand-total,
.receipt.customer-copy .grand-total * {
    font-weight: 800 !important;
}

.receipt.customer-copy thead,
.receipt.customer-copy thead *,
.receipt.customer-copy th,
.receipt.customer-copy th * {
    color: #fff !important;
    font-weight: 700 !important;
}

@media print {
    .receipt.customer-copy {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}

/* TISH-THERMAL-BOLD-V1 END */

</style>
<style id="tish-kitchen-v50983">

.tish50983 {
    padding:2mm!important;
    min-height:0!important;
    line-height:1.2!important;
    color:#000!important;
}

.tish50983 .en,
.tish50983 .item-alt,
.tish50983 .heading-separator {
    display:none!important;
}

.tish50983 .k83-header {
    text-align:center;
    border-bottom:2px solid #000;
    padding-bottom:3px;
    margin-bottom:3px;
}

.tish50983 .k83-invoice {
    font-size:24px!important;
    font-weight:900!important;
    line-height:1.15!important;
    overflow-wrap:anywhere;
}

.tish50983 .k83-order,
.tish50983 .k83-date {
    font-size:12px!important;
    font-weight:700!important;
    margin:1px 0!important;
}

.tish50983 .k83-service {
    font-size:16px!important;
    font-weight:900!important;
    margin:2px 0!important;
}

.tish50983 .k83-warning,
.tish50983 .k83-item-state {
    font-size:12px!important;
    font-weight:800!important;
}

.tish50983 .kitchen-station {
    margin:3px 0!important;
    padding:0!important;
}

.tish50983 .kitchen-station h2 {
    font-size:13px!important;
    margin:2px 0!important;
}

.tish50983 .kitchen-station-meta {
    font-size:12px!important;
}

.tish50983 .kitchen-table {
    width:100%!important;
    border-collapse:collapse!important;
    table-layout:fixed!important;
    margin:0!important;
}

.tish50983 .kitchen-table td,
.tish50983 .kitchen-table th {
    padding:3px 1px!important;
    vertical-align:top!important;
}

.tish50983 .kitchen-name {
    font-size:19px!important;
    font-weight:900!important;
    line-height:1.2!important;
    overflow-wrap:anywhere;
}

.tish50983 td.kitchen-qty {
    font-size:24px!important;
    font-weight:900!important;
    line-height:1.15!important;
    text-align:center!important;
}

.tish50983 .kitchen-qty-col {
    width:19%!important;
}

.tish50983 .kitchen-notes,
.tish50983 .kitchen-notes div,
.tish50983 .kitchen-notes strong {
    font-size:14px!important;
    font-weight:800!important;
    line-height:1.2!important;
    margin:1px 0!important;
    padding:0!important;
}

.tish50983 .k83-group {
    border-top:2px solid #000;
    border-bottom:1px solid #000;
    padding:3px 0;
    font-size:14px;
    font-weight:900;
    text-align:center;
}

.tish50983 .kitchen-footer {
    font-size:11px!important;
    padding:3px 0!important;
    margin:3px 0!important;
}

@media print {
    .tish50983 tr {
        break-inside:avoid;
        page-break-inside:avoid;
    }
}

</style>


<style>

/* TISH-KITCHEN-FONT-V50984 */

.receipt.kitchen-copy .kitchen-name {
    font-size:18px!important;
    font-weight:800!important;
    color:#000!important;
    line-height:1.2!important;
}

.receipt.kitchen-copy .item-alt {
    font-size:14px!important;
    font-weight:700!important;
    color:#000!important;
}

.receipt.kitchen-copy td.kitchen-qty,
.receipt.kitchen-copy td.kitchen-qty bdi {
    font-size:22px!important;
    font-weight:900!important;
    color:#000!important;
    line-height:1.1!important;
}

.receipt.kitchen-copy .kitchen-notes,
.receipt.kitchen-copy .kitchen-notes div,
.receipt.kitchen-copy .kitchen-notes strong {
    font-size:15px!important;
    font-weight:800!important;
    color:#000!important;
    line-height:1.25!important;
}

.receipt.kitchen-copy .kitchen-table td {
    padding-top:3px!important;
    padding-bottom:3px!important;
}

.receipt.kitchen-copy .kitchen-table th {
    font-size:14px!important;
    font-weight:800!important;
}

</style>


<style id="tish-kitchen-final-v50985">

/* TISH-KITCHEN-FINAL-V50985 */

.tish50983 .k83-header {
    padding-bottom:2px!important;
    margin-bottom:2px!important;
}

.tish50983 .k83-service,
.tish50983 .k83-date {
    display:inline-block!important;
    vertical-align:middle!important;
    margin:1px 2px!important;
}

.tish50983 .k83-service {
    font-size:15px!important;
}

.tish50983 .k83-date {
    font-size:11px!important;
}

.tish50983 .k83-order {
    margin-bottom:2px!important;
}

.tish50983 .kitchen-station {
    display:flex!important;
    align-items:center!important;
    justify-content:space-between!important;
    gap:5px!important;
    margin:2px 0!important;
    padding:0!important;
}

.tish50983 .kitchen-station h2 {
    margin:0!important;
    font-size:13px!important;
    font-weight:800!important;
}

.tish50983 .kitchen-station-meta {
    margin:0!important;
    padding:0!important;
    font-size:12px!important;
    font-weight:800!important;
}

.tish50983 .kitchen-station-meta > bdi {
    display:none!important;
}

.tish50983 .kitchen-table td {
    padding:2px 1px!important;
}

.tish50983 .kitchen-name {
    font-size:19px!important;
    font-weight:900!important;
    line-height:1.15!important;
}

.tish50983 td.kitchen-qty {
    font-size:24px!important;
    font-weight:900!important;
}

.tish50983 .k83-item-state {
    font-size:11px!important;
    line-height:1.15!important;
}

.tish50983 .kitchen-footer {
    margin-top:2px!important;
    padding:2px 0!important;
}

</style>

</head><body data-mode="all">
<div class="toolbar"><button data-print="all">طباعة المستندات / Print documents</button>
@if($invoice && $tickets->isNotEmpty())<button data-print="customer">فاتورة العميل فقط / Invoice only</button><button data-print="kitchen">المطبخ فقط / Kitchen only</button>@endif
<a href="{{ request()->fullUrlWithQuery(['width'=>$paperWidth === 80 ? 58 : 80,'preview'=>1]) }}">{{ $paperWidth === 80 ? '58 mm' : '80 mm' }}</a><button onclick="window.close()">إغلاق / Close</button></div>
@if($invoice)
{{-- Two copies of the invoice in one print job, each on its own page. The kitchen ticket stays single. --}}
<?php ob_start(); ?>
<section class="receipt customer-copy" data-document="invoice" data-density="{{ $invoiceDensity }}"
    data-number="{{ $order->order_number }}" data-customer="{{ $customerName }}" data-phone="{{ $order->customer?->phone ?: $order->guest_phone }}">

{{-- TISH-COMPACT-INVOICE-V510580 --}}

<style>
.receipt.customer-copy .tish580-header {
    display:grid;
    grid-template-columns:
        minmax(0,1.2fr)
        minmax(0,.8fr)
        minmax(0,1fr);
    direction:ltr;
    align-items:center;
    gap:3px;
    width:100%;
    margin:0 0 5px;
    color:#111;
    break-inside:avoid;
}

.receipt.customer-copy .tish580-contact,
.receipt.customer-copy .tish580-address {
    min-width:0;
    font-size:9px;
    font-weight:700;
    line-height:1.5;
    border-top:3px double #111;
    padding-top:4px;
    overflow-wrap:anywhere;
}

.receipt.customer-copy .tish580-contact {
    direction:ltr;
    text-align:left;
}

.receipt.customer-copy .tish580-address {
    direction:rtl;
    text-align:right;
}

.receipt.customer-copy .tish580-name {
    font-size:11px;
    font-weight:900;
}

.receipt.customer-copy .tish580-logo {
    min-width:0;
    display:flex;
    justify-content:center;
    align-items:center;
}

.receipt.customer-copy .tish580-logo img.logo {
    display:block;
    width:auto!important;
    height:auto!important;
    max-width:100%!important;
    max-height:20mm!important;
    margin:0!important;
    object-fit:contain;
    filter:grayscale(1);
}

.receipt.customer-copy .tish580-contact a {
    color:inherit;
    text-decoration:none;
}

.receipt.customer-copy .tish580-header ~ h1 {
    display:none!important;
}

@if((int)$paperWidth === 58)

.receipt.customer-copy .tish580-header {
    grid-template-columns:minmax(0,1fr);
    gap:2px;
}

.receipt.customer-copy .tish580-logo {
    order:-1;
}

.receipt.customer-copy .tish580-logo img.logo {
    max-width:19mm!important;
    max-height:14mm!important;
}

.receipt.customer-copy .tish580-address,
.receipt.customer-copy .tish580-contact {
    text-align:center;
    border:0;
    padding:0;
    font-size:9px;
}

@endif

/* TISH-INVOICE-ICONS-V510581 */

.receipt.customer-copy .tish581-icon {
    display:inline-block;
    width:9px;
    height:9px;
    min-width:9px;
    flex:0 0 9px;
    vertical-align:middle;
    color:#000;
}

.receipt.customer-copy .tish581-contact {
    display:flex;
    align-items:center;
    justify-content:flex-start;
    gap:2px;
    direction:ltr;
    font-size:inherit;
    color:#000;
    text-decoration:none;
}

.receipt.customer-copy .tish581-location {
    display:flex;
    align-items:center;
    justify-content:flex-start;
    gap:2px;
    direction:rtl;
}

@if((int)$paperWidth === 58)

.receipt.customer-copy .tish581-contact,
.receipt.customer-copy .tish581-location {
    justify-content:center;
}

@endif

</style>

<div class="tish580-header">

    <div class="tish580-contact">

        <div>
            <a class="tish581-contact" href="tel:+972595060888"><svg class="tish581-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 A19.8 19.8 0 0 1 3 5.2 2 2 0 0 1 5 3h3 a2 2 0 0 1 2 1.7l.5 3 a2 2 0 0 1-.6 2.1l-1.3 1.3 a16 16 0 0 0 5.4 5.4l1.3-1.3 a2 2 0 0 1 2.1-.6l3 .5a2 2 0 0 1 1.6 1.8z"/></svg>
                +972595060888
            </a>
        </div>

        <div>
            <a class="tish581-contact" href="https://www.letstish.com/menu"><svg class="tish581-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><ellipse cx="12" cy="12" rx="4.5" ry="10"/><path d="M2 12h20"/></svg>
                www.letstish.com
            </a>
        </div>

        <div>
            <a class="tish581-contact" href="https://www.instagram.com/lets.tish/"><svg class="tish581-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="0.8" fill="currentColor"/></svg>
                &#64;lets.tish
            </a>
        </div>

    </div>

    <div class="tish580-logo">
        @if($logo)
            <img class="logo"
                 src="{{ $logo }}"
                 alt="TISH">
        @endif
    </div>

    <div class="tish580-address">

        <div class="tish580-name">
            مطعم تش
        </div>

        <div class="tish581-location"><svg class="tish581-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0z"/><circle cx="12" cy="10" r="2.8"/></svg><span>غزة - الميناء</span></div>

        <div>شارع المؤسسات</div>

    </div>

</div>



<h1>{{ preg_match('/^tish\s+resturant$/i', trim((string) ($theme['business_name'] ?? ''))) ? 'TISH Restaurant' : ($theme['business_name'] ?: 'TISH') }}</h1><p class="center doc-title">فاتورة العميل / <span class="en" lang="en">Customer Invoice</span></p>
<div class="meta">
<div class="line"><span class="bi-label">الطلب / <span class="en" lang="en">Order</span></span><bdi>{{ $order->order_number }}</bdi></div>
<div class="line"><span class="bi-label">الفاتورة / <span class="en" lang="en">Invoice</span></span><bdi>{{ $invoice->invoice_number }}</bdi></div>
@if($order->salesChannel && $order->salesChannel->type !== \App\Enums\SalesChannelType::Direct && $order->salesChannel->type !== \App\Enums\SalesChannelType::Website)
<div class="line"><span class="bi-label">القناة / <span class="en" lang="en">Channel</span></span><span><bdi>{{ $order->salesChannel->name }}</bdi>@if($order->sales_channel_reference) — <bdi>{{ $order->sales_channel_reference }}</bdi>@endif</span></div>
@endif
<div class="line"><span class="bi-label">العميل / <span class="en" lang="en">Customer</span></span><span><bdi>{{ $customerName }}</bdi></span></div>

{{-- TISH-CUSTOMER-PHONE-V1 --}}
@if(filled($order->guest_phone) || filled($invoice->customer?->phone) || filled($invoice->customer?->secondary_phone))
<div class="line">
    <span class="bi-label">الجوال / <span class="en" lang="en">Phone</span></span>
    <span><bdi dir="ltr">{{ $order->guest_phone ?: ($invoice->customer?->phone ?: $invoice->customer?->secondary_phone) }}</bdi></span>
</div>
@endif


<div class="line"><span class="bi-label">نوع الطلب / <span class="en" lang="en">Service</span></span><span class="service-value">{{ $service }} / <span class="en" lang="en">{{ $serviceEn }}</span></span></div>
@if($order->restaurantTable)<div class="line"><span class="bi-label">الطاولة / <span class="en" lang="en">Table</span></span><span>{{ $order->restaurantTable->displayName() }}</span></div>@endif
<div class="date-grid">
    <div class="date-cell"><span class="date-label">اليوم / Day</span><strong class="date-value">{{ $invoiceAt ? ($weekdays[$invoiceAt->format('l')] ?? '—') : '—' }}</strong><span class="weekday-separator"> / </span><bdi class="en weekday-en" lang="en" dir="ltr">{{ $invoiceAt?->format('l') ?? '—' }}</bdi></div>
    <div class="date-cell"><span class="date-label">التاريخ / Date</span><bdi class="date-value">{{ $invoiceAt?->format('d/m/Y') ?? '—' }}</bdi></div>
    <div class="date-cell"><span class="date-label">الوقت / Time</span><bdi class="date-value">{{ $invoiceAt?->format('g:i') ?? '—' }}@if($invoiceAt)<span class="time-period" dir="rtl"> {{ $invoiceAt->format('A') === 'AM' ? 'صباحًا' : 'مساءً' }}</span><bdi class="time-period" dir="ltr"> / {{ $invoiceAt->format('A') }}</bdi>@endif</bdi><span class="en time-zone">Gaza / غزة</span></div>
</div>
</div>
<table><thead><tr><th><span class="heading-ar" dir="rtl">الصنف</span><span class="heading-separator"> / </span><bdi class="en" lang="en" dir="ltr">Item</bdi></th><th><span class="heading-ar" dir="rtl">عدد</span><span class="heading-separator"> / </span><bdi class="en" lang="en" dir="ltr">Qty</bdi></th><th class="amount"><span class="heading-ar" dir="rtl">سعر</span><span class="heading-separator"> / </span><bdi class="en" lang="en" dir="ltr">Price</bdi></th><th class="amount"><span class="heading-ar" dir="rtl">مجموع</span><span class="heading-separator"> / </span><bdi class="en" lang="en" dir="ltr">Total</bdi></th></tr></thead><tbody>
@foreach($invoice->items as $item)
@php($description = $item->description ?: ($item->product?->name_ar ?: $item->product?->name ?: 'صنف'))
<tr><td>{{ $description }}@if($alternate = $otherName($description, $item->product))<span class="item-alt"><span class="item-separator" aria-hidden="true"> / </span><bdi>{{ $alternate }}</bdi></span>@endif

{{-- TISH-HOSPITALITY-RECEIPT-ITEM-V1 --}}

<?php if ((bool) $item->is_complimentary): ?>

    <div style="font-size:10px;font-weight:bold;">
        ضيافة / Complimentary
    </div>

<?php endif; ?>

</td><td>{{ $qty($item->quantity) }}</td><td class="amount">{{ $money($item->unit_price) }}</td><td class="amount">{{ $money($item->line_total) }}</td></tr>@endforeach
</tbody></table>
<div class="summary">
@if((float)$invoice->discount_amount>0 || (float)$invoice->tax_amount>0 || $money($invoice->subtotal) !== $money($invoice->total_amount))
<div class="line"><span class="bi-label">المجموع الفرعي / <span class="en" lang="en">Subtotal</span></span><bdi>{{ $money($invoice->subtotal) }}</bdi></div>
@endif
@if((float)$invoice->tax_amount>0)<div class="line"><span class="bi-label">الضريبة / <span class="en" lang="en">Tax</span></span><bdi>{{ $money($invoice->tax_amount) }}</bdi></div>@endif
@if((float)$invoice->discount_amount>0)<div class="line discount-line"><span class="bi-label">الخصم / <span class="en" lang="en">Discount</span></span><bdi>-{{ $money($invoice->discount_amount) }}</bdi></div>@endif
@if((float)$order->channel_discount_amount>0)<div class="line discount-line"><span class="bi-label">خصم القناة / <span class="en" lang="en">Channel discount</span></span><bdi>-{{ $money($order->channel_discount_amount) }}</bdi></div>@endif
<div class="line total"><span class="bi-label">الإجمالي / <span class="en" lang="en">Grand total</span></span><bdi>{{ $money($invoice->total_amount) }} {{ $currency }}</bdi></div>
@if(($refund['refunded'] ?? 0)>0)<div class="line"><span class="bi-label">المسترد / <span class="en" lang="en">Refunded</span></span><bdi>{{ $money($refund['refunded']) }}</bdi></div>@endif
<div class="line"><span class="bi-label">صافي المدفوع / <span class="en" lang="en">Net paid</span></span><bdi>{{ $money($invoice->paid_amount) }}</bdi></div>
@if($invoice->isActive() && (float)$invoice->remaining_amount>0)<div class="line"><span class="bi-label">المتبقي / <span class="en" lang="en">Balance due</span></span><bdi>{{ $money($invoice->remaining_amount) }}</bdi></div>@endif
@foreach($order->payments as $payment)
@if(($payment->status instanceof \BackedEnum ? $payment->status->value : $payment->status)==='confirmed')
<div class="line"><span>{{ $payment->paymentMethod?->name_ar ?: $payment->paymentMethod?->name }}@if($payment->paymentMethod?->name_ar && $payment->paymentMethod?->name && $payment->paymentMethod->name !== $payment->paymentMethod->name_ar)<span class="en"><bdi>{{ $payment->paymentMethod->name }}</bdi></span>@endif</span><bdi>{{ $money($payment->amount) }}</bdi></div>
@endif
@endforeach
</div>


{{-- TISH-ORDER-FOLLOWUP-NOTES-V29127361 --}}
<?php
    $printFollowupNotes = \App\Models\OrderFollowupNote::query()
        ->where('order_id', $order->id)
        ->where('print_on_invoice', true)
        ->orderBy('id')
        ->get();
?>

<?php if ($printFollowupNotes->isNotEmpty()): ?>
<div style="border-top:1px dashed #111;
            margin:5px 0;
            padding:5px 0;
            font-size:10px;
            text-align:right;
            overflow-wrap:anywhere;">

    <strong>ملاحظات إضافية / Additional notes</strong>

    <?php foreach ($printFollowupNotes as $followupNote): ?>

        <div style="margin-top:4px;white-space:pre-wrap;">
            <?php echo e($followupNote->body); ?>
        </div>

        <?php if ($followupNote->created_at): ?>
        <small dir="ltr">
            <?php echo e(
                $followupNote->created_at->copy()
                    ->timezone('Asia/Gaza')
                    ->format('d/m/Y H:i')
            ); ?>
        </small>
        <?php endif; ?>

    <?php endforeach; ?>

</div>
<?php endif; ?>





<!-- TISH-HOSPITALITY-THERMAL-V2 -->

<?php

$receiptHospitality = 0.0;
$receiptFullHospitality = false;

if (
    isset($order, $invoice)
    && $invoice
    && $order->getRawOriginal('status') !== 'cancelled'
    && $invoice->getRawOriginal('status') === 'active'
) {
    $receiptFullHospitality =
        $order->getRawOriginal('payment_arrangement')
        === 'complimentary';

    $receiptHospitality = (float)
        \App\Models\InvoiceItem::query()
            ->where('invoice_id', $invoice->id)
            ->where('is_complimentary', true)
            ->sum('discount_amount');

    if ($receiptFullHospitality) {
        $receiptHospitality +=
            (float) $invoice->discount_amount;
    }

    $receiptHospitality = round(
        $receiptHospitality, 2
    );
}

?>

<?php if ($receiptFullHospitality): ?>

    <div class="status">
        ضيافة / Complimentary
    </div>

<?php else: ?>

    <div class="status">
        <?php echo e($paymentLabel); ?> /
        <span class="en" lang="en">
            <?php echo e($paymentEn); ?>
        </span>
    </div>

<?php endif; ?>

<?php if ($receiptHospitality > 0): ?>

    <div class="line">
        <span>قيمة الضيافة / Hospitality</span>
        <bdi>
            <?php echo e(
                number_format($receiptHospitality, 2)
            ); ?>
        </bdi>
    </div>

<?php endif; ?>

<?php if ($receiptFullHospitality): ?>

    <div class="line">
        <span>المبلغ المحصل / Collected</span>
        <bdi>0.00</bdi>
    </div>

<?php endif; ?>
<div class="line" style="border-top:1px dashed #111;
        padding:2px 0;font-size:8.5px;font-weight:700;">
    <span>الكاشير / Cashier</span>
    <bdi>{{ $cashierName }}</bdi>
</div>
<p class="center receipt-footer">{{ $theme['footer_text'] ?: 'شكرًا لاختياركم TISH' }}@if(empty($theme['footer_text']))<span class="en" lang="en">Thank you for choosing TISH</span>@endif</p>


<style>
/* TISH-INVOICE-TYPOGRAPHY-V510584 */

.receipt.customer-copy .tish580-contact,
.receipt.customer-copy .tish580-address {
    font-size:10px !important;
    font-weight:700;
    line-height:1.4;
}

.receipt.customer-copy .tish580-name {
    font-size:12px !important;
    font-weight:900;
    line-height:1.35;
}

.receipt.customer-copy .tish581-icon {
    width:9px;
    height:9px;
    flex:0 0 9px;
}

.receipt.customer-copy .receipt-footer {
    font-size:11px !important;
    font-weight:800;
    line-height:1.3;
    padding-top:3px;
    margin-bottom:0;
}

@if((int)$paperWidth === 58)

.receipt.customer-copy .tish580-contact,
.receipt.customer-copy .tish580-address {
    font-size:9px !important;
}

.receipt.customer-copy .receipt-footer {
    font-size:10px !important;
}

@endif
</style>

{{-- TISH-INVOICE-SLOGAN-V510583 --}}
<div style="text-align:center;
            font-size:13px;
            font-weight:900;
            line-height:1.3;
            margin-top:1px;
            color:#000;
            direction:rtl;">
    مـبـنـشـبـهـش
</div>

</section>
<?php echo str_repeat(ob_get_clean(), 2); ?>
@endif
@if($tickets->isNotEmpty() || ($includeKitchen && $tishAdditionIds !== null))
<section class="receipt kitchen-copy tish50983" data-document="kitchen" data-density="{{ $kitchenDensity }}">

<?php
/* TISH-KITCHEN-SAFE-V50983 */

$order->loadMissing([
    'invoice',
    'items.modifiers',
    'kitchenTickets.items'
]);

$k83Invoice = $order->invoice;
$k83Routed = [];

foreach ($order->kitchenTickets as $k83Ticket) {
    foreach ($k83Ticket->items as $k83Line) {
        $k83Routed[(int) $k83Line->order_item_id] = true;
    }
}

$k83Status = $order->status;

if ($k83Status instanceof \BackedEnum) {
    $k83Status = $k83Status->value;
}
?>

<div class="k83-header">

<div class="k83-invoice" dir="ltr">
<?php echo e(
    $k83Invoice
        ? $k83Invoice->invoice_number
        : $order->order_number
); ?>
</div>

<div class="k83-order" dir="ltr">
<?php echo e(
    $k83Invoice
        ? $order->order_number
        : 'لم تصدر فاتورة بعد'
); ?>
</div>

<div class="k83-service">
<?php echo e($service); ?>

<?php if ($order->restaurantTable): ?>
 · <?php echo e(
    $order->restaurantTable->displayName()
); ?>
<?php endif; ?>
</div>

<div style="text-align:center;font-size:11px;
        font-weight:700;line-height:1.3;">
    منشئ الطلب / Cashier:
    <?php echo e($cashierName); ?>
</div>
<div class="k83-date">
<?php
if ($kitchenAt) {
    echo e($kitchenAt->format('d/m/Y g:i'));
    echo $kitchenAt->format('A') === 'AM'
        ? ' صباحًا' : ' مساءً';
}
?>
</div>

<?php if ($k83Status === 'completed'): ?>
<div class="k83-warning">
طلب مكتمل — لا يعاد التحضير
</div>
<?php elseif ($k83Status === 'cancelled'): ?>
<div class="k83-warning">
طلب ملغي — لا يحضر
</div>
<?php endif; ?>

</div>

@foreach($tickets as $ticket)
        <div class="kitchen-station">
            <h2>{{ $ticket->station?->name ?? 'المطبخ' }} <bdi class="en" lang="en">Kitchen station</bdi></h2>
            <div class="line kitchen-station-meta"><bdi>{{ $ticket->ticket_number }}</bdi><span>{{ $ticket->status?->label() }}<span class="en" lang="en">{{ $kitchenStatusEn[$ticket->status?->value ?? ''] ?? '' }}</span></span></div>
        </div>
        <table class="kitchen-table">
            <colgroup><col><col class="kitchen-qty-col"></colgroup>
            <thead><tr><th scope="col"><span dir="rtl">الصنف</span><span class="heading-separator"> / </span><bdi class="en" lang="en" dir="ltr">Item</bdi></th><th scope="col" class="kitchen-qty"><span dir="rtl">عدد</span><span class="heading-separator"> / </span><bdi class="en" lang="en" dir="ltr">Qty</bdi></th></tr></thead>
            <tbody>
            


@foreach($ticket->items as $item)
        @continue($tishAdditionIds !== null && !$tishAdditionIds->contains((int) $item->order_item_id))
                @php($cancelled = $item->status === \App\Enums\KitchenTicketStatus::CANCELLED)
                <tr class="kitchen-item">
                    <td>
                        <strong class="kitchen-name {{ $cancelled ? 'cancelled' : '' }}">{{ $item->product_name }}</strong>@if($alternate = $otherName($item->product_name, $item->product))<span class="item-alt {{ isset($cancelled) && $cancelled ? 'cancelled' : '' }}"><span class="item-separator" aria-hidden="true"> / </span><bdi>{{ $alternate }}</bdi></span>@endif
                        @if($cancelled)<div class="kitchen-cancel">ملغي — لا يُحضّر<span class="en" lang="en">Cancelled — do not prepare</span></div>@endif
                        @if($item->kitchen_notes)<div class="kitchen-notes"><strong>ملاحظات / إضافات <span class="en" lang="en">Notes / Add-ons</span></strong><div>{{ $item->kitchen_notes }}</div></div>@endif

<?php
$k83LineState = $item->status;

if ($k83LineState instanceof \BackedEnum) {
    $k83LineState = $k83LineState->value;
}

$k83Labels = [
    'served' => 'تم التسليم',
    'ready' => 'جاهز',
    'preparing' => 'قيد التحضير'
];

$k85TicketState = $ticket->status;

if ($k85TicketState instanceof \BackedEnum) {
    $k85TicketState = $k85TicketState->value;
}

$k85Uniform = true;

foreach ($ticket->items as $k85Line) {
    $k85State = $k85Line->status;

    if ($k85State instanceof \BackedEnum) {
        $k85State = $k85State->value;
    }

    if ($k85State !== $k85TicketState) {
        $k85Uniform = false;
        break;
    }
}

if (
    isset($k83Labels[$k83LineState])
    && !$k85Uniform
) {
    echo '<div class="k83-item-state">'
        . e($k83Labels[$k83LineState])
        . '</div>';
}
?>

                    </td>
                    <td class="kitchen-qty {{ $cancelled ? 'cancelled' : '' }}"><bdi>{{ $qty($item->quantity) }}</bdi></td>
                </tr>
            @endforeach
            
<tr class="tish-kitchen-order-notes-row">
    <td colspan="2" style="padding:0;">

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

    </td>
</tr>
</tbody>
        </table>
    @endforeach
    

<?php
$k83Other = [];

foreach ($order->items as $k83Item) {
    if (
        !isset($k83Routed[(int) $k83Item->id])
        && (
            $tishAdditionIds === null
            || $tishAdditionIds->contains((int) $k83Item->id)
        )
    ) {
        $k83Other[] = $k83Item;
    }
}
?>

<?php if (count($k83Other)): ?>

<div class="k83-group">
أصناف خارج التحضير
</div>

<table class="kitchen-table">
<colgroup>
    <col>
    <col class="kitchen-qty-col">
</colgroup>

<tbody>

<?php foreach ($k83Other as $k83Item): ?>

<tr class="kitchen-item">

<td>

<strong class="kitchen-name">
<?php echo e($k83Item->product_name); ?>
</strong>

<?php if ($k83Item->variant_name_snapshot): ?>
<div class="kitchen-notes">
<?php echo e($k83Item->variant_name_snapshot); ?>
</div>
<?php endif; ?>

<?php foreach ($k83Item->modifiers as $k83Mod): ?>
<div class="kitchen-notes">
+ <?php echo e($k83Mod->modifier_name_snapshot); ?>
×<?php echo e($qty($k83Mod->quantity)); ?>
</div>
<?php endforeach; ?>

<?php if ($k83Item->kitchen_notes): ?>
<div class="kitchen-notes">
<?php echo e($k83Item->kitchen_notes); ?>
</div>
<?php endif; ?>

</td>

<td class="kitchen-qty">
<?php echo e($qty($k83Item->quantity)); ?>
</td>

</tr>

<?php endforeach; ?>

</tbody>
</table>

<?php endif; ?>

<div class="kitchen-footer center">نسخة المطبخ — ليست فاتورة<span class="en" lang="en">Kitchen copy — not an invoice</span></div>
</section>
@endif
<script>

/* TISH-PRINT-ENGINE-V28.1 */

(() => {

    let requested = false;

    function printNow(mode = 'all') {

        requested = true;

        document.body.dataset.mode =
            ['all','customer','kitchen'].includes(mode)
            ? mode : 'all';

        try {
            window.focus();
        } catch (_) {}

        // Manual printing must run directly
        // inside the cashier's click event.
        window.print();
    }

    document.querySelectorAll('[data-print]')
        .forEach(button => {

            button.type = 'button';

            button.addEventListener('click', () => {
                printNow(button.dataset.print);
            });

        });

    window.addEventListener('afterprint', () => {
        document.body.dataset.mode = 'all';
    });

    // Preload assets independently of manual printing.
    const assetsReady = Promise.allSettled([
        document.fonts?.ready || Promise.resolve(),

        ...Array.from(document.images).map(img =>
            Promise.resolve().then(() =>
                typeof img.decode === 'function'
                ? img.decode() : undefined
            )
        )
    ]);

    if (!new URLSearchParams(location.search).has('preview')) {

        Promise.race([
            assetsReady,
            new Promise(resolve => setTimeout(resolve,2500))
        ]).then(() => {

            if (!requested) printNow('all');

        });

    }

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

    // V28.1: keep preview open until explicitly closed.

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

</body></html>
