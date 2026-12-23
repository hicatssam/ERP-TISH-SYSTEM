{{-- Preserve legacy invoice rendering when the view is included without a public order. --}}
@if(isset($order) && isset($branding))
@php
    /** Public customer invoice: live accounting values, no mocked totals. */
    $printSettings = app(\App\Services\PrintThemeService::class)->settings();
    $english = \App\Support\CustomerMenuLanguage::isEnglish();
    $currency = $invoice->currency?->symbol ?? $printSettings['currency_symbol'] ?? '₪';
    $number = $invoice->invoice_number ?? $invoice->number ?? ('INV-' . $invoice->id);
    $issuedAt = ($invoice->issued_at ?? $invoice->created_at ?? $order->created_at ?? now())->copy()->timezone('Asia/Gaza');
    $businessName = $branding['name'] ?? $printSettings['business_name'] ?? 'Tish Restaurant';
    // Match the real torn-paper TISH emblem used in the menu and PNG export.
    $logo = asset('assets/tish-paper/brand/logo-disc.webp');
    $branchName = $invoice->location?->name ?? $order->location?->name ?? '—';

    $lines = \App\Support\CustomerReceiptOrder::sort($invoice->items)->map(fn ($row) => [
        'description' => $english
            ? \App\Support\CustomerMenuLanguage::englishName($row->product?->name, $row->description, $row->product?->name_ar)
            : ($row->description ?: ($row->product?->name_ar ?: $row->product?->name ?: 'صنف')), 
        'quantity' => (float) $row->quantity,
        'unit_price' => (float) $row->unit_price,
        'line_total' => (float) $row->line_total,
    ]);

    if ($lines->isEmpty()) {
        $lines = \App\Support\CustomerReceiptOrder::sort($order->items)->map(fn ($row) => [
            'description' => $row->product_name ?: 'صنف',
            'quantity' => (float) $row->quantity,
            'unit_price' => (float) $row->unit_price,
            'line_total' => (float) $row->line_total,
        ]);
    }

    $subtotal = (float) $invoice->subtotal;
    $discount = (float) ($invoice->discount_amount ?? 0);
    $tax = (float) ($invoice->tax_amount ?? 0);
    $total = (float) $invoice->total_amount;
    // Reflect the actual order payment confirmation; invoice creation does not imply payment.
    $paymentStatus = $order->payment_status instanceof \BackedEnum
        ? $order->payment_status->value
        : (string) ($order->payment_status ?? '');
    $paymentArrangement = $order->payment_arrangement instanceof \BackedEnum
        ? $order->payment_arrangement->value
        : (string) ($order->payment_arrangement ?? '');
    $refundSummary = $invoice->refundSummary();
    if ($refundSummary['state']) {
        $paymentStatus = $refundSummary['state'];
    }
    $paymentLabels = [
        'payment_pending' => ['في انتظار الدفع', 'Payment pending', 'pending'],
        'partially_paid' => ['مدفوع جزئيًا', 'Partially paid', 'partial'],
        'paid' => ['مدفوع', 'Paid', 'paid'],
        'pending_payment_verification' => ['بانتظار التحقق من الدفع', 'Payment under review', 'review'],
        'partially_refunded' => ['مستردة جزئيًا', 'Partially refunded', 'refunded'],
        'refunded' => ['مستردة بالكامل', 'Fully refunded', 'refunded'],
    ];
    $paymentInfo = $paymentLabels[$paymentStatus] ?? ['الحالة غير متاحة', 'Payment status unavailable', 'unknown'];
    $paymentLabel = $paymentInfo[$english ? 1 : 0];
    $payOnPickup = $paymentStatus === 'payment_pending' && $paymentArrangement === 'pay_on_pickup';
@endphp
<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light">
<title>{{ $english ? 'Invoice' : 'فاتورة رقم' }} {{ $number }} — {{ $businessName }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Tajawal:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-invoice-v2.css') }}?v=6">
@include('customer-menu.partials.order-alert-toggle')

<style>
.tish-paper-table-head th {
    padding:12px 5px;
    color:#a82416;
    border-bottom:1px dashed #ad916b;
    font-weight:800;
}
.tish-invoice-items td {
    padding:14px 5px !important;
    vertical-align:middle;
}
.tish-paper-qty {
    text-align:center;
    font-weight:700;
    width:18%;
}
.tish-invoice-item-money {
    white-space:nowrap;
    width:27%;
}
@media(max-width:480px) {
    .tish-invoice-items table {
        width:100%;
        font-size:13px;
    }
}
</style>


<style>
.tish-invoice-customer {
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:12px;
    padding:15px 8px;
    margin:10px 0;
    border-top:1px dashed #a9906e;
    border-bottom:1px dashed #a9906e;
}
.tish-invoice-customer div {
    display:flex;
    flex-direction:column;
    gap:5px;
    overflow-wrap:anywhere;
}
.tish-invoice-customer span {
    font-size:12px;
    color:#796347;
}
.tish-invoice-customer strong {
    font-size:15px;
    color:#30251c;
    font-weight:800;
}
</style>


<style id="tish-paid-paper-v50883">
/* TISH-CUSTOMER-PAID-PAPER-V50883 */
html body.tish-customer-invoice .tish-invoice-payment[data-payment-state="paid"] strong{
    display:inline-flex;align-items:center;justify-content:center;
    background:transparent url('{{ asset('assets/tish-paper/paper/availability-green.webp') }}') center/100% 100% no-repeat!important;
    background-blend-mode:normal!important;
    color:#fff!important;font-weight:900!important;
    border:0!important;border-radius:0!important;box-shadow:none!important;
    clip-path:none!important;-webkit-mask:none!important;mask:none!important;
    min-width:74px;padding:8px 16px!important;line-height:1.4;text-align:center;
    text-shadow:0 1px 2px #163e2290;
}
@media print{
    html body.tish-customer-invoice .tish-invoice-payment[data-payment-state="paid"] strong{
        -webkit-print-color-adjust:exact;print-color-adjust:exact;
    }
}
</style>

</head>
<body class="tish-customer-invoice">
<div class="tish-invoice-toolbar" aria-label="{{ $english ? 'Invoice actions' : 'إجراءات الفاتورة' }}">
 <a href="{{ route('customer-menu.track', ['token' => $order->public_token]) }}">{{ $english ? 'Track order' : 'تتبع الطلب' }}</a>
 <a href="{{ route('customer-menu.show', $order->location->code) }}">{{ $english ? 'Menu' : 'المنيو' }}</a>
 <button type="button" onclick="window.print()">{{ $english ? 'Print invoice' : 'طباعة الفاتورة' }}</button>
</div>
<main class="tish-invoice-paper" aria-label="{{ $english ? 'TISH order invoice' : 'فاتورة طلب TISH' }}">
 <header class="tish-invoice-header">
  <div class="tish-invoice-brand">
   <img class="tish-invoice-logo" src="{{ $logo }}" alt="{{ $businessName }}">
   <div class="tish-invoice-brand-copy">
    <strong>{{ $businessName }}</strong>
    <span>{{ $branchName }}</span>
   </div>
  </div>
  <div class="tish-invoice-heading">
   <img class="tish-invoice-bolt" src="{{ asset('assets/tish-paper/decor/lightning.svg') }}" alt="" aria-hidden="true">
   <h1>{{ $english ? 'Invoice No.' : 'فاتورة رقم' }} <bdi dir="ltr">{{ $number }}</bdi></h1>
  </div>
  <div class="tish-invoice-meta" aria-label="{{ $english ? 'Invoice issue date and time' : 'تاريخ ووقت إصدار الفاتورة' }}">
   <div class="tish-invoice-datetime-part">
    <span>{{ $english ? 'Issue date' : 'تاريخ الإصدار' }}</span>
    <time dir="ltr" datetime="{{ $issuedAt->format('Y-m-d') }}">{{ $issuedAt->format('Y-m-d') }}</time>
   </div>
   <div class="tish-invoice-datetime-part">
    <span>{{ $english ? 'Time' : 'الوقت' }}</span>
    <time dir="ltr" datetime="{{ $issuedAt->format('Y-m-d\TH:i:sP') }}">{{ \App\Support\TishDisplayTime::format($issuedAt, 'H:i') }}</time>
   </div>
  </div>
  <div class="tish-invoice-payment" role="status" data-payment-state="{{ $paymentInfo[2] }}">
   <span class="tish-invoice-payment-label">{{ $english ? 'Payment status' : 'حالة الدفع' }}</span>
   <strong>{{ $paymentLabel }}</strong>
   @if($payOnPickup)<small>{{ $english ? 'Pay on pickup — not collected yet' : 'الدفع عند الاستلام — لم يتم التحصيل بعد' }}</small>@endif
  </div>
  <p class="tish-invoice-order-reference">{{ $english ? 'Order number:' : 'رقم الطلب:' }} <bdi dir="ltr">{{ $order->order_number }}</bdi></p>
 
  {{-- TISH-INVOICE-BRANDING-V510579 --}}
  <div style="width:100%;text-align:center;
              padding:8px 4px;line-height:1.6;
              font-size:12px;overflow-wrap:anywhere">

      <strong>مطعم تش</strong>

      <div>غزة - الميناء - شارع المؤسسات</div>

      <div>
          <a href="tel:+972595060888"
             dir="ltr"
             style="color:inherit">
              +972595060888
          </a>
      </div>

      <div>
          <a href="https://www.letstish.com/menu"
             style="color:inherit">
              www.letstish.com
          </a>
      </div>

      <div>
          <a href="https://www.instagram.com/lets.tish/"
             style="color:inherit" dir="ltr">
              &#64;lets.tish
          </a>
      </div>

  </div>
 </header>
    

 
  {{-- TISH-INVOICE-CUSTOMER-V3 --}}
  <section class="tish-invoice-customer">
   <div>
    <span>{{ $english ? 'Customer name' : 'اسم العميل' }}</span>
    <strong>{{ $order->guest_name ?: ($order->customer?->name ?: '—') }}</strong>
   </div>
   <div>
    <span>{{ $english ? 'Mobile number' : 'رقم الموبايل' }}</span>
    <strong dir="ltr">{{ $order->guest_phone ?: ($order->customer?->phone ?: '—') }}</strong>
   </div>
  </section>

 <section class="tish-invoice-items" aria-label="{{ $english ? 'Items' : 'الأصناف' }}">
  <table>
   <thead class="tish-paper-table-head">
    <tr>
     <th>{{ $english ? 'Item' : 'الصنف' }}</th>
     <th>{{ $english ? 'Qty' : 'الكمية' }}</th>
     <th>{{ $english ? 'Total' : 'الإجمالي' }}</th>
    </tr>
   </thead>
   <tbody>
   @forelse($lines as $line)
    <tr>
     <td class="tish-invoice-item-title">{{ $line['description'] }}</td>
     <td class="tish-paper-qty" dir="ltr">
      {{ rtrim(rtrim(number_format($line['quantity'], 3, '.', ''), '0'), '.') }}
     </td>
     <td class="tish-invoice-item-money" dir="ltr">
      {{ $currency }} {{ number_format($line['line_total'], 2) }}
     </td>
    </tr>
   @empty
    <tr><td class="tish-invoice-no-items" colspan="3">{{ $english ? 'No invoice items.' : 'لا توجد أصناف في الفاتورة.' }}</td></tr>
   @endforelse
   </tbody>
  </table>
 </section>

 <section class="tish-invoice-totals" aria-label="{{ $english ? 'Invoice summary' : 'ملخص الفاتورة' }}">
  <div class="tish-invoice-total-row">
   <strong>{{ $english ? 'Subtotal:' : 'المجموع الفرعي:' }}</strong>
   <span dir="ltr">{{ $currency }} {{ number_format($subtotal, 2) }}</span>
  </div>
  <div class="tish-invoice-total-row">
   <strong>{{ $english ? 'Discount:' : 'الخصم:' }}</strong>
   <span dir="ltr">{{ $currency }} {{ number_format($discount, 2) }}</span>
  </div>
  <div class="tish-invoice-total-row">
   <strong>{{ $english ? 'Tax:' : 'الضريبة:' }}</strong>
   <span dir="ltr">{{ $currency }} {{ number_format($tax, 2) }}</span>
  </div>
  @if($refundSummary['refunded'] > 0)
  <div class="tish-invoice-total-row"><strong>{{ $english ? 'Collected before refunds:' : 'التحصيل قبل الاسترداد:' }}</strong><span dir="ltr">{{ $currency }} {{ number_format($refundSummary['collected'], 2) }}</span></div>
  <div class="tish-invoice-total-row"><strong>{{ $english ? 'Refunded:' : 'المسترد:' }}</strong><span dir="ltr">-{{ $currency }} {{ number_format($refundSummary['refunded'], 2) }}</span></div>
  <div class="tish-invoice-total-row"><strong>{{ $english ? 'Net paid:' : 'صافي المدفوع:' }}</strong><span dir="ltr">{{ $currency }} {{ number_format($refundSummary['net'], 2) }}</span></div>
  @endif
  @if(!$invoice->isActive())<div class="tish-invoice-total-row"><strong>{{ $english ? 'Invoice cancelled' : 'الفاتورة ملغاة' }}</strong></div>@endif
  <div class="tish-invoice-grand">
   <strong>{{ $english ? 'Total:' : 'الإجمالي:' }}</strong>
   <span dir="ltr">{{ $currency }} {{ number_format($total, 2) }}</span>
  </div>
 </section>
 @if($invoice->notes)
  <p class="tish-invoice-notes">{{ $invoice->notes }}</p>
 @endif
</main>
<script>
window.addEventListener('load', function () {
  // Preserve the legacy public invoice auto-print behavior.
  const ready = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
  ready.then(function () {
    Promise.all(Array.from(document.images).map(function (image) {
      return image.decode ? image.decode().catch(function () {}) : Promise.resolve();
    })).then(function () {});
  });
});
</script>
</body>
</html>
@else
@include('finance.invoices.print')
@endif
