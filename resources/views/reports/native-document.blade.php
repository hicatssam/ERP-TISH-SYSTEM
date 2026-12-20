@extends(($pdfMode ?? false) ? 'layouts.pdf' : 'layouts.print')
@section('paper_orientation', 'portrait')
@section('document_title', $title)
@section('document_date', \App\Support\ArabicDate::dateTime(now(), false))
@section('document_subtitle', 'تقرير حسب الفلاتر المختارة')
@section('print_content')
@if($truncated)
    <p class="print-soft-box">تنبيه: بعض الأقسام تعرض أول {{ $cap }} سجل فقط. إجمالي الصفوف قبل الاختصار: {{ $total }}. قلّل نطاق الفلاتر أو استخدم الطباعة الكاملة.</p>
@endif
@foreach($sections as $section)
<div class="print-section">
    <h2>{{ $section['title'] }}</h2>
    <table class="print-table">
        <thead><tr>@foreach($section['columns'] as $column)<th>{{ $column }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse($section['rows'] as $row)
            <tr>@foreach($row as $value)<td>{{ $value instanceof \BackedEnum ? $value->value : $value }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($section['columns']) }}">لا توجد بيانات ضمن الفلاتر المختارة.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endforeach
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
