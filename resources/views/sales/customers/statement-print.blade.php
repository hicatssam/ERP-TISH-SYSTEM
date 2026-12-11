@php
    $customerStatementTheme = app(\App\Services\PrintThemeService::class)->settings();
    $customerStatementCurrency = $customerStatementTheme['currency_symbol'];
@endphp

@extends('layouts.print')

@section('pdf_mode', '0')
@section('paper_orientation', 'portrait')
@section('document_title', 'كشف حساب عميل')
@section('document_number', 'CUS-' . $customer->id)
@section('document_date', now()->format('Y-m-d H:i'))
@section('document_subtitle', $customer->name)
@section('document_meta', 'النطاق: ' . ($selectedLocation?->name ?? 'جميع الفروع'))
@section('signature_right', 'إعداد الكشف')
@section('signature_left', 'اعتماد الإدارة')

@push('print_styles')
<style>
    .customer-statement-meta { width: 100%; margin-bottom: 10px; }
    .customer-statement-meta td {
        padding: 7px;
        border: 1px solid #e5e7eb;
        background: #f8fafc;
        vertical-align: top;
    }
    .customer-statement-amount { direction: ltr; text-align: left; white-space: nowrap; }
</style>
@endpush

@section('print_content')
    
    {{-- TISH-CUSTOMER-PDF-V2 --}}

    <table class="customer-statement-meta"
           cellpadding="0" cellspacing="0">
        <tr>
            <td style="width:50%">
                <strong>بيانات العميل</strong>
                <p>الاسم: {{ $customer->name }}</p>
                <p>الهاتف: {{ $customer->phone ?: '—' }}</p>
                <p>نوع العميل: {{ $customer->typeLabel() }}</p>

                @if($customer->secondary_phone)
                    <p>الهاتف البديل: {{ $customer->secondary_phone }}</p>
                @endif

                @if($customer->address)
                    <p>العنوان: {{ $customer->address }}</p>
                @endif
            </td>

            <td style="width:50%">
                <strong>نطاق الكشف</strong>
                <p>الفرع: {{ $selectedLocation?->name ?? 'جميع الفروع' }}</p>
                <p>من: {{ request('date_from') ?: 'بداية الحساب' }}</p>
                <p>إلى: {{ request('date_to') ?: 'حتى الآن' }}</p>
                <p>عدد الحركات: {{ collect($statement['rows'])->count() }}</p>
            </td>
        </tr>
    </table>


    

    <div class="print-section">
        <div class="print-section-title">تفاصيل الحركات</div>
        <table class="print-table" cellpadding="0" cellspacing="0">
            <thead>
                <tr>
                    <th>التاريخ</th><th>الفرع</th><th>الحركة</th><th>المرجع</th>
                    <th>البيان</th><th>مدين</th><th>دائن</th><th>الرصيد</th>
                </tr>
            </thead>
            <tbody>
                @if(abs((float) $statement['opening_balance']) > 0.0001)
                    <tr>
                        <td colspan="5"><strong>الرصيد الافتتاحي</strong></td>
                        <td></td><td></td>
                        <td class="customer-statement-amount">{{ number_format((float) $statement['opening_balance'], 2) }} {{ $customerStatementCurrency }}</td>
                    </tr>
                @endif
                @forelse($statement['rows'] as $row)
                    <tr>
                        <td>{{ $row['date']?->format('Y-m-d') }}</td>
                        <td>{{ $row['location'] }}</td>
                        <td>{{ $row['type_label'] }}</td>
                        <td>{{ $row['reference'] }}</td>
                        <td>{{ $row['description'] }}</td>
                        <td class="customer-statement-amount">{{ (float) $row['debit'] > 0 ? number_format((float) $row['debit'], 2) . ' ' . $customerStatementCurrency : '—' }}</td>
                        <td class="customer-statement-amount">{{ (float) $row['credit'] > 0 ? number_format((float) $row['credit'], 2) . ' ' . $customerStatementCurrency : '—' }}</td>
                        <td class="customer-statement-amount"><strong>{{ number_format((float) $row['balance'], 2) }} {{ $customerStatementCurrency }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="print-empty">لا توجد حركات ضمن الفترة المحددة.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
<table class="print-summary" cellpadding="0" cellspacing="0">
        <tr>
            <td><div class="print-summary-label">الرصيد السابق</div><strong class="print-summary-value">{{ number_format((float) $statement['opening_balance'], 2) }} {{ $customerStatementCurrency }}</strong></td>
            <td><div class="print-summary-label">مدين الفترة</div><strong class="print-summary-value">{{ number_format((float) $statement['period_debit'], 2) }} {{ $customerStatementCurrency }}</strong></td>
            <td><div class="print-summary-label">دائن الفترة</div><strong class="print-summary-value">{{ number_format((float) $statement['period_credit'], 2) }} {{ $customerStatementCurrency }}</strong></td>
            <td><div class="print-summary-label">الرصيد الختامي</div><strong class="print-summary-value">{{ number_format((float) $statement['closing_balance'], 2) }} {{ $customerStatementCurrency }}</strong></td>
            <td><div class="print-summary-label">المتأخر الحالي</div><strong class="print-summary-value">{{ number_format((float) $summary['overdue'], 2) }} {{ $customerStatementCurrency }}</strong></td>
        <td>
        <div class="print-summary-label">المستحق الحالي</div>
        <strong class="print-summary-value">
            {{ number_format((float)($summary['balance'] ?? 0),2) }}
            {{ $customerStatementCurrency }}
        </strong>
    </td></tr>
    </table>

    <div style="margin-top:12px;color:#6b7280;font-size:8pt">
        يعرض هذا الكشف الحركات المالية ضمن الفترة والنطاق المحددين.
        المستحق والمتأخر الحالي يعكسان حالة الحساب الحالية.
    </div>

@endsection
