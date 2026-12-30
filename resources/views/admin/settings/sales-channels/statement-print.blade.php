@extends(($pdfMode ?? false) ? 'layouts.pdf' : 'layouts.print')

@section('pdf_mode', ($pdfMode ?? false) ? '1' : '0')
@section('document_title', 'كشف حساب قناة بيع')
@section('document_number', $channel->name)
@section('document_date', now()->timezone(\App\Support\ArabicDate::timezone())->format('Y-m-d H:i'))
@section('document_subtitle', $channel->name.($location ? ' · '.$location->name : ''))
@section('document_meta', 'الفترة: '.$from.' — '.$to)
@section('signature_right', 'إعداد الكشف')
@section('signature_left', 'توقيع القناة')

@section('print_content')
    <div class="print-section">
        <div class="print-section-title">{{ $statement['closing'] < 0 ? 'الباقي للمطعم عند القناة' : 'الباقي على المطعم للقناة' }}: ₪{{ \App\Support\SmartNumber::format(abs($statement['closing']), 2) }}</div>
        @include('admin.settings.sales-channels._movements', ['plain' => true, 'rows' => $statement['rows'], 'showBranch' => $locations->count() > 1 && ! $location,
            'opening' => $statement['opening'], 'closing' => $statement['closing'], 'forChannel' => $statement['for_channel'], 'forUs' => $statement['for_us']])
    </div>
@endsection
