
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
    $reportPrintTheme = app(
        \App\Services\PrintThemeService::class
    )->settings();

    $printedAt = now();

    $dateFromFormatted = ! empty($dateFrom)
        ? \App\Support\ArabicDate::date(
            $dateFrom,
            false
        )
        : '—';

    $dateToFormatted = ! empty($dateTo)
        ? \App\Support\ArabicDate::date(
            $dateTo,
            false
        )
        : '—';

    $reportRows = collect($rows ?? []);
    $summaryRows = collect($summary ?? []);

    $formattedRows = collect($formattedRows ?? [])->values();

    $columnCount = count($columns ?? []);

    if ($columnCount > 0) {
        $formattedRows = $formattedRows->map(
            function (array $row) use ($columnCount) {
                $row = array_values($row);

                if (count($row) > $columnCount) {
                    $row = array_slice($row, 0, $columnCount);
                }

                while (count($row) < $columnCount) {
                    $row[] = '—';
                }

                return $row;
            }
        );
    }

    $recordCount = (int) ($total ?? $reportRows->count());
@endphp

@extends(($pdfMode ?? false) ? 'layouts.pdf' : 'layouts.print')

@section('pdf_mode', ($pdfMode ?? false) ? '1' : '0')
@section('paper_orientation', 'portrait')

@section('document_title', $title ?? 'تقرير')
@section('document_number', '')
@section(
    'document_date',
    \App\Support\ArabicDate::dateTime(
        $printedAt,
        false
    )
)

@section(
    'document_subtitle',
    'الفترة: ' . $dateFromFormatted . ' — ' . $dateToFormatted
    . (($type ?? '') === 'cake-production' ? (' | ' . (($cakeMode ?? 'all') === 'plan' ? 'خطة العمل المفتوحة' : 'سجل الطلبات الكامل')) : '')
)

@section(
    'document_meta',
    'عدد السجلات: ' . number_format($recordCount)
)

@section('signature_right', 'إعداد التقرير')
@section('signature_left', 'اعتماد الإدارة')

@push('print_styles')
<style>
    .report-warning {
        margin-top: 10px;
        padding: 7px 8px;
        border: 1px solid #e4c379;
        background: #fff9e8;
        color: #805410;
        font-size: 7.5pt;
    }

    .report-warning strong {
        font-weight: 900;
    }

    .report-summary-table {
        width: 100%;
        margin-bottom: 9px;
        table-layout: fixed;
    }

    .report-summary-table td {
        width: 25%;
        padding: 7px 8px;
        border: 1px solid #dfe4e9;
        text-align: center;
        vertical-align: middle;
        background: #f8fafc;
    }

    .report-summary-label {
        color: #6b7280;
        font-size: 7.2pt;
    }

    .report-summary-value {
        margin-top: 2px;
        color: {{ $reportPrintTheme['secondary_color'] ?? '#111827' }};
        font-size: 10.5pt;
        font-weight: bold;
    }
</style>
@endpush

@section('print_content')
    @if($summaryRows->isNotEmpty())
        <div class="print-section">
            @foreach($summaryRows->chunk(4) as $summaryChunk)
                <table
                    class="report-summary-table"
                    cellpadding="0"
                    cellspacing="0"
                >
                    <tr>
                        @foreach($summaryChunk as $label => $value)
                            <td>
                                <div class="report-summary-label">
                                    {{ $label }}
                                </div>

                                <div class="report-summary-value">
                                    {{ $value }}
                                </div>
                            </td>
                        @endforeach

                        @for($i = $summaryChunk->count(); $i < 4; $i++)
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
            <table
                class="print-table"
                cellpadding="0"
                cellspacing="0"
            >
                @if(! empty($columns))
                    <thead>
                        <tr>
                            @foreach($columns as $column)
                                <th>{{ $column }}</th>
                            @endforeach
                        </tr>
                    </thead>
                @endif

                <tbody>
                    @foreach($formattedRows as $row)
                        <tr>
                            @foreach($row as $value)
                                <td style="text-align:center" @if(str_starts_with((string) $value, '-')) dir="ltr" @endif>
                                    {{ $tishDisplayMoney($value, $loop->index) }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        @else
            <div class="print-soft-box print-empty">
                لا توجد بيانات للفترة المحددة.
            </div>
        @endif
    </div>

    @if($truncated ?? false)
        <div class="report-warning">
            <strong>تنبيه:</strong>
            يعرض التقرير أول
            {{ number_format((int) ($cap ?? 0)) }}
            سجل فقط من أصل
            {{ number_format((int) ($total ?? 0)) }}
            سجل.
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
