@extends(($pdfMode ?? false) ? 'layouts.pdf' : 'layouts.print')
{{-- Goes to the channel: names both sides instead of "us", and dates that stay true on paper. --}}
@php
    // The PDF's Arabic font has no shekel sign, and the PDF would move a sign of another font to the other side.
    [$before, $after] = ($pdfMode ?? false) ? ['<bdo dir="ltr"><span style="font-family:dejavusans">₪</span>', '</bdo>'] : ['₪', ''];
    $money = fn ($value) => new \Illuminate\Support\HtmlString($before.\App\Support\SmartNumber::format(abs((float) $value), 2).$after);
    $side = fn ($value) => new \Illuminate\Support\HtmlString($money(abs((float) $value) < 0.005 ? 0 : $value).(abs((float) $value) < 0.005 ? '' : ($value > 0 ? ' للقناة' : ' للمطعم')));
    $day = fn ($value): string => \Illuminate\Support\Str::after(\App\Support\ArabicDate::date($value, false), '، ');
    $showBranch = $locations->count() > 1 && ! $location;
    $orders = $statement['rows']->pluck('order')->filter()->unique('id')->reject(fn ($order) => $order->statusValue() === 'cancelled');
    $settled = abs($statement['closing']) < 0.005;
    $theme = app(\App\Services\PrintThemeService::class)->settings();
    $brandColor = $theme['primary_color'];
@endphp

@section('pdf_mode', ($pdfMode ?? false) ? '1' : '0')
@section('compact_report', '1')
@section('document_title', 'كشف حساب')
@section('document_subtitle', $channel->name)
@section('document_number', 'CH-'.$channel->id.'-'.str_replace('-', '', $to))
@section('document_date', \App\Support\ArabicDate::dateTime(now(), false))
{{-- Drawn below: the restaurant's own signature belongs over its side, with room for the channel to sign. --}}
@section('show_signatures', '0')

@push('print_styles')
<style>
    .cs-terms { width: 100%; margin-bottom: 8px; }
    .cs-terms td { padding: 4px 6px; border: 1px solid #e2e6ea; font-size: 7.6pt; text-align: right; }
    .cs-terms .cs-label { width: 15%; background: #f4f5f7; color: #6b7280; }
    .cs-terms .cs-value { width: 35%; font-weight: bold; }
    .cs-table td { text-align: center; }
    .cs-table .cs-text { text-align: right; }
    .cs-table tbody tr.cs-total td { background: #f4f5f7; font-weight: bold; border-top: 2px solid {{ $brandColor }}; }
    .cs-result { width: 100%; margin-top: 10px; page-break-inside: avoid; }
    .cs-result td { padding: 9px 12px; background: {{ $brandColor }}; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: right; }
    .cs-result .cs-amount { width: 30%; text-align: left; font-size: 12pt; }
    .cs-sign { width: 100%; margin-top: 14px; page-break-inside: avoid; }
    .cs-sign td { text-align: center; font-size: 7.6pt; }
    .cs-sign .cs-space { height: 74px; vertical-align: bottom; }
    .cs-sign .cs-line { width: 36%; padding-top: 5px; border-top: 1px solid #9ca3af; color: #4b5563; }
</style>
@endpush

@section('print_content')
    <table class="cs-terms" cellpadding="0" cellspacing="0">
        <tr>
            <td class="cs-label">القناة</td><td class="cs-value">{{ $channel->name }}</td>
            <td class="cs-label">الفترة</td><td class="cs-value">{{ $day($from) }} — {{ $day($to) }}</td>
        </tr>
        <tr>
            <td class="cs-label">العمولة المتفق عليها</td><td class="cs-value">{{ $channel->commissionLabel() }}</td>
            <td class="cs-label">الفرع</td><td class="cs-value">{{ $location?->name ?? ($locations->count() > 1 ? 'كل الفروع' : $locations->first()?->name) }}</td>
        </tr>
    </table>

    <table class="print-summary" cellpadding="0" cellspacing="0">
        <tr>
            <td><div class="print-summary-label">رصيد أول الفترة</div><strong class="print-summary-value">{{ $side($statement['opening']) }}</strong></td>
            <td><div class="print-summary-label">عدد الطلبات</div><strong class="print-summary-value">{{ number_format($orders->count()) }}</strong></td>
            <td><div class="print-summary-label">قيمة الطلبات</div><strong class="print-summary-value">{{ $money($orders->sum('total_amount')) }}</strong></td>
            <td><div class="print-summary-label">للقناة خلال الفترة</div><strong class="print-summary-value">{{ $money($statement['for_channel']) }}</strong></td>
            <td><div class="print-summary-label">للمطعم خلال الفترة</div><strong class="print-summary-value">{{ $money($statement['for_us']) }}</strong></td>
        </tr>
    </table>

    <div class="print-section">
        <table class="print-table cs-table" cellpadding="0" cellspacing="0">
            <thead><tr><th>التاريخ</th><th>البيان</th><th>الطلب / السند</th><th>رقمه عند القناة</th>@if($showBranch)<th>الفرع</th>@endif<th>قيمة الطلب</th><th>للقناة</th><th>للمطعم</th><th>الرصيد</th></tr></thead>
            <tbody>
                <tr><td>{{ $day($from) }}</td><td class="cs-text" colspan="{{ $showBranch ? 7 : 6 }}">رصيد أول الفترة</td><td><strong>{{ $side($statement['opening']) }}</strong></td></tr>
                @forelse($statement['rows'] as $row)
                    <tr>
                        <td>{{ $day($row['date']) }}</td>
                        <td class="cs-text">{{ $row['label'] }}</td>
                        <td><bdi dir="ltr">{{ $row['order']?->order_number ?? $row['voucher']?->number ?? '—' }}</bdi></td>
                        <td><bdi dir="ltr">{{ $row['order']?->sales_channel_reference ?: '—' }}</bdi></td>
                        @if($showBranch)<td>{{ $row['branch'] }}</td>@endif
                        <td>{{ $row['order'] ? $money($row['order']->total_amount) : '—' }}</td>
                        <td>{{ $row['amount'] > 0 ? $money($row['amount']) : '—' }}</td>
                        <td>{{ $row['amount'] < 0 ? $money($row['amount']) : '—' }}</td>
                        <td><strong>{{ $side($row['balance']) }}</strong></td>
                    </tr>
                @empty
                    <tr><td class="print-empty" colspan="{{ $showBranch ? 9 : 8 }}">لا توجد حركات في هذه الفترة.</td></tr>
                @endforelse
                <tr class="cs-total">
                    <td class="cs-text" colspan="{{ $showBranch ? 6 : 5 }}">مجموع الفترة والرصيد</td>
                    <td>{{ $money($statement['for_channel']) }}</td><td>{{ $money($statement['for_us']) }}</td><td>{{ $side($statement['closing']) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <table class="cs-result" cellpadding="0" cellspacing="0"><tr>
        <td>{{ $settled ? 'الحساب مسدّد حتى '.$day($to) : ($statement['closing'] > 0 ? 'المبلغ المستحق للقناة على المطعم' : 'المبلغ المستحق للمطعم على القناة').' حتى '.$day($to) }}</td>
        <td class="cs-amount">{{ $money($statement['closing']) }}</td>
    </tr></table>

    @if(! empty($theme['show_signatures']))
        <table class="cs-sign" cellpadding="0" cellspacing="0">
            <tr><td style="width:7%"></td><td class="cs-space">@if(! empty($theme['signature_src']))<img src="{{ $theme['signature_src'] }}" alt="" style="height:62px">@else&nbsp;@endif</td><td style="width:14%"></td><td class="cs-space">&nbsp;</td><td style="width:7%"></td></tr>
            <tr><td></td><td class="cs-line">اعتماد المطعم</td><td></td><td class="cs-line">توقيع القناة</td><td></td></tr>
        </table>
    @endif
@endsection
