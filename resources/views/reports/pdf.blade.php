
{{-- TISH-REPORT-CURRENCY-V1 --}}
@php
    $tishCurrencyTheme = app(\App\Services\PrintThemeService::class)->settings();

    $tishCurrencySymbol = trim((string) (
        $tishCurrencyTheme['currency_symbol']
        ?? $tishCurrencyTheme['currency_code']
        ?? ''
    ));

    $tishMoneyColumns = match ($type ?? '') {
        'orders' => [3],
        'invoices' => [3, 4, 5],
        'payments' => [3],
        'collections' => [2],
        'daily-sales' => [2, 3, 4, 5],
        'monthly-sales' => [2, 3, 4, 5],
        'branch-sales' => [2, 3, 4, 5],
        'product-sales' => [2],
        'cash-sessions' => [2, 3, 4, 5, 8, 9, 10],
        'outstanding' => [2, 3, 4],
        'payment-method-sales' => [2, 3, 4],
        'sales-channel-sales' => [2, 3, 4, 5, 6, 7],
        default => [],
    };

    $tishDisplayMoney = static function ($value, $index)
        use ($tishMoneyColumns, $tishCurrencySymbol) {

        if (
            !in_array($index, $tishMoneyColumns, true)
            || $tishCurrencySymbol === ''
            || !is_scalar($value)
        ) {
            return $value;
        }

        $text = trim((string) $value);

        if (!is_numeric(str_replace(',', '', $text))) {
            return $value;
        }

        return $text . ' ' . $tishCurrencySymbol;
    };
@endphp

@php
    $reportPrintTheme = app(\App\Services\PrintThemeService::class)->settings();
    $summaryRows = collect($summary ?? []);
    $formattedRows = collect($formattedRows ?? []);
    $dateFromFormatted = !empty($dateFrom)
        ? \App\Support\ArabicDate::date($dateFrom, false)
        : '—';
    $dateToFormatted = !empty($dateTo)
        ? \App\Support\ArabicDate::date($dateTo, false)
        : '—';
@endphp

@extends('layouts.pdf')

@section('paper_orientation', 'portrait')
@section('document_title', $title ?? 'تقرير')
@section('document_number', '')
@section('document_date', \App\Support\ArabicDate::dateTime(now(), false))
@section('document_subtitle', 'الفترة: ' . $dateFromFormatted . ' — ' . $dateToFormatted . (($type ?? '') === 'cake-production' ? (' | ' . (($cakeMode ?? 'all') === 'plan' ? 'خطة العمل المفتوحة' : 'سجل الطلبات الكامل')) : ''))
@section('document_meta', 'عدد السجلات: ' . number_format((int) ($total ?? $formattedRows->count())))
@section('signature_right', 'إعداد التقرير')
@section('signature_left', 'اعتماد الإدارة')

{{-- TISH-INVOICE-PDF-FINAL-V29127232 --}}
@php
    $tishInvoicePdf = ($type ?? '') === 'invoices'
        && in_array('الحساب المستلم', $columns ?? [], true)
        && in_array('تفاصيل التحصيل', $columns ?? [], true);

    $tishInvoiceWidths = [4,10,9,7,7,7,9,14,13,6,14];

    $tishMethodColors = [
        'بنك فلسطين' => ['#1d4ed8', '#edf3ff'],
        'جوال باي' => ['#7e22ce', '#f4edfc'],
        'بال باي' => ['#0e7490', '#e9f7f8'],
        'نقداً' => ['#166534', '#eaf6ed'],
        'نقدًا' => ['#166534', '#eaf6ed'],
        'نقدي' => ['#166534', '#eaf6ed'],
    ];
@endphp

@push('print_styles')
<style>
    .report-summary-table {
        width: 100%;
        margin-bottom: 8px;
        table-layout: fixed;
        border-collapse: collapse;
    }

    .report-summary-table td {
        width: 25%;
        padding: 7px 6px;
        border: 1px solid #dfe4e9;
        background: #f8fafc;
        text-align: center;
        vertical-align: middle;
    }

    .report-summary-label {
        color: #6b7280;
        font-size: 6.6pt;
    }

    .report-summary-value {
        margin-top: 2px;
        color: {{ $reportPrintTheme['secondary_color'] ?? '#111827' }};
        font-size: 9.5pt;
        font-weight: bold;
    }

    .report-warning {
        margin-top: 8px;
        padding: 7px;
        border: 1px solid #e4c379;
        background: #fff9e8;
        color: #805410;
        font-size: 6.8pt;
    }
</style>

@if($tishInvoicePdf)
<style>
    table.tish-invoice-pdf {
        width:100%;
        border-collapse:collapse;
    }

    .tish-invoice-pdf th {
        font-size:8.5pt;
        font-weight:bold;
        background-color:#861238;
        color:#ffffff;
        padding:4px 2px;
        border:1px solid #701030;
        text-align:center;
    }

    .tish-invoice-pdf td {
        font-size:8.5pt;
        line-height:1.2;
        padding:3px 2px;
        border:1px solid #ded9dc;
        vertical-align:middle;
        text-align:center;
    }

    .tish-invoice-pdf thead {
        display:table-header-group;
    }

    .tish-invoice-pdf tr {
        page-break-inside:avoid;
    }

    .report-summary-table td {
        padding:5px 4px;
    }

    .report-summary-label {
        font-size:8pt;
    }

    .report-summary-value {
        color:#861238;
        font-size:13pt;
    }
</style>
@endif
@endpush

@section('print_content')
    @if($summaryRows->isNotEmpty())
        <div class="print-section">
            @foreach($summaryRows->chunk($tishInvoicePdf ? 3 : 4) as $summaryChunk)
                <table class="report-summary-table" cellpadding="0" cellspacing="0">
                    <tr>
                        @foreach($summaryChunk as $label => $value)
                            <td>
                                <div class="report-summary-label">{{ $label }}</div>
                                <div class="report-summary-value">{{ $value }}</div>
                            </td>
                        @endforeach

                        @for($i = $summaryChunk->count(); $i < ($tishInvoicePdf ? 3 : 4); $i++)
                            <td>&nbsp;</td>
                        @endfor
                    </tr>
                </table>
            @endforeach
        </div>
    @endif

    @if($type === 'cake-production')
        <div class="print-section" style="font-size:9pt;color:#374151;margin:6px 0 12px">
            {{ ($cakeMode ?? 'all') === 'plan' ? 'خطة العمل المفتوحة: الطلبات الجارية وليست رصيد القطع غير المصنعة.' : 'جميع الطلبات خلال الفترة، بما فيها الطلبات الجاهزة والمكتملة.' }}
            المحجوز ضمن كميات الفروع، والطلبات الخاصة متعددة الطبقات تُحسب طلبًا واحدًا. القيم غير المحددة تتطلب مراجعة.
        </div>
    @endif

    <div class="print-section">
        @if($formattedRows->isNotEmpty())
            @if($type === 'cake-production')
                @include('reports.partials.cake-production-groups', ['cakeRows' => $rows, 'cakeMode' => $cakeMode ?? 'all', 'cakePrint' => true])
            @else
            <table class="print-table{{ $tishInvoicePdf ? ' tish-invoice-pdf' : '' }}" cellpadding="0" cellspacing="0">
                @if(!empty($columns))
                    <thead>
                        <tr>
                            @foreach($columns as $column)
                                @if($tishInvoicePdf)
                                    <th width="{{ $tishInvoiceWidths[$loop->index] ?? 9 }}%"
                                        style="background-color:#861238;color:#ffffff;font-size:8.5pt;padding:4px 2px;text-align:center">
                                        {{ $column }}
                                    </th>
                                @else
                                    <th>{{ $column }}</th>
                                @endif
                            @endforeach
                        </tr>
                    </thead>
                @endif
                <tbody>
                    @foreach($formattedRows as $row)
                        <tr>
                            @php
                                $tishEvenRow = $loop->even;
                            @endphp

                            @foreach($row as $value)
                                @if($tishInvoicePdf)
                                    @php
                                        $i = $loop->index;
                                        $txt = (string) $value;
                                        $color = '#28303d';
                                        $bg = $tishEvenRow ? '#f8f4f5' : '#ffffff';
                                        $weight = 'normal';

                                        if ($i === 0) {
                                            $color = '#861238';
                                            $weight = 'bold';
                                        }

                                        if (in_array($i, [3,4,5], true)) {
                                            $weight = 'bold';
                                        }

                                        if ($i === 4 && (float) str_replace(',', '', $txt) > 0) {
                                            $color = '#166534';
                                        }

                                        if ($i === 5 && (float) str_replace(',', '', $txt) > 0) {
                                            $color = '#b91c1c';
                                            $bg = '#fff0f0';
                                        }

                                        if ($i === 6) {
                                            $weight = 'bold';

                                            if (isset($tishMethodColors[trim($txt)])) {
                                                [$color, $bg] = $tishMethodColors[trim($txt)];
                                            }
                                        }

                                        if ($i === 7) {
                                            if (str_contains($txt, 'الحساب غير محدد')) {
                                                $color = '#92400e';
                                                $bg = '#fff5df';
                                            } elseif (trim($txt) !== '—') {
                                                $color = '#166534';
                                            }
                                        }

                                        if ($i === 8) {
                                            if (str_contains($txt, 'بانتظار التحقق')) {
                                                $color = '#92400e';
                                                $bg = '#fff5df';
                                            } elseif (str_contains($txt, 'مرفوض')) {
                                                $color = '#b91c1c';
                                            } elseif (str_contains($txt, 'مرتجع') || str_contains($txt, 'مسترد') || str_contains($txt, 'مصحح')) {
                                                $color = '#6b21a8';
                                            } elseif (str_contains($txt, 'مؤكد')) {
                                                $color = '#166534';
                                            }
                                        }

                                        if ($i === 9) {
                                            $color = $txt === 'نشطة' ? '#166534' : '#b91c1c';
                                            $weight = 'bold';
                                        }
                                    @endphp

                                    <td style="background-color:{{ $bg }};color:{{ $color }};font-weight:{{ $weight }};font-size:8.5pt;padding:3px 2px;text-align:center">
                                        {!! nl2br(e($txt)) !!}
                                    </td>
                                @else
                                    <td @if(str_starts_with((string) $value, '-')) dir="ltr" @endif>{{ $tishDisplayMoney($value, $loop->index) }}</td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        @else
            <div class="print-soft-box print-empty">لا توجد بيانات للفترة المحددة.</div>
        @endif
    </div>

    @if($truncated ?? false)
        <div class="report-warning">
            <strong>تنبيه:</strong>
            يعرض التقرير أول {{ number_format((int) ($cap ?? 0)) }}
            سجل فقط من أصل {{ number_format((int) ($total ?? 0)) }} سجل.
            للحصول على كامل البيانات استخدم تصدير Excel أو قلّل نطاق التاريخ.
        </div>
    @endif



@endsection


{{-- TISH-COMPACT-REPORTS-V2 --}}
@push('print_styles')
<style>

.print-table {
    width: 100%;
    border-collapse: collapse;
}

.print-table th,
.print-table td {
    padding: 3px 3px;
    line-height: 1.2;
    vertical-align: middle;
    white-space: normal;
    overflow-wrap: break-word;
}

.print-table thead {
    display: table-header-group;
}

.print-table tr {
    page-break-inside: avoid;
}

.report-summary-table {
    margin-bottom: 4px;
}

.report-summary-table td {
    padding: 4px 3px;
}

.report-summary-value {
    margin-top: 1px;
}

.report-warning {
    margin-top: 4px;
    padding: 4px;
}

.print-section {
    margin-bottom: 5px;
}

</style>
@endpush

@section('compact_report', '1')
