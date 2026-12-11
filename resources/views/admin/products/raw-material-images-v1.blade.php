@extends('layouts.app')
@section('title','صور المواد الخام')
@section('page-title','صور المواد الخام')
@section('content')
<section class="trmi" dir="rtl">
    <div class="trmi-heading">
        <div><h2>مكتبة صور المواد الخام</h2><p>المواد الخام المستخدمة في الوصفات المعتمدة النشطة والمسودات الحالية فقط. لا تشمل الوصفات المؤرشفة.</p></div>
        <a class="btn btn-outline" href="{{ route('products.index') }}">المنتجات</a>
    </div>
    @if(session('raw_image_status'))<div class="trmi-message" role="status">{{ session('raw_image_status') }}</div>@endif
    @if($errors->any())<div class="trmi-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <div class="trmi-stats">
        <div><small>مواد الوصفات</small><strong>{{ $total }}</strong></div>
        <div><small>ضمن الوصفات الحالية</small><strong>{{ $actual }}</strong></div>
        <div><small>لديها صورة قابلة للعرض</small><strong>{{ $complete }}</strong></div>
        <div><small>بدون صورة قابلة للعرض</small><strong>{{ $total-$complete }}</strong></div>
    </div>
    <details class="trmi-bulk">
        <summary>رفع مجموعة صور دفعة واحدة</summary>
        <p>سمِّ كل ملف برقم المادة الظاهر على بطاقتها، مثال: <b>194.webp</b>. حتى 20 صورة في الدفعة. لا تُستبدل أي صورة محفوظة بهذه العملية.</p>
        <form method="POST" action="{{ route('products.raw-images.bulk') }}" enctype="multipart/form-data">
            @csrf
            <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required class="form-input" data-bulk-files>
            <div class="trmi-bulk-list" aria-live="polite"></div>
            <label><input type="checkbox" name="confirm" value="1" required> تأكدت من مطابقة أرقام الملفات للمواد.</label>
            <button class="btn btn-gold" type="submit">حفظ الدفعة</button>
        </form>
    </details>
    <div class="trmi-tools">
        <input type="search" id="trmi-search" class="form-input" placeholder="اسم المادة، الرقم أو SKU" aria-label="بحث">
        <select id="trmi-category" class="form-select" aria-label="الفئة">
            <option value="">جميع الفئات</option>
            @foreach($materials->pluck('category')->unique()->sort() as $category)<option value="{{ $category }}">{{ $category }}</option>@endforeach
        </select>
        <select id="trmi-status" class="form-select" aria-label="حالة الصورة">
            <option value="">كل الصور</option><option value="missing">بدون صورة</option><option value="present">لديها صورة</option>
        </select>
        <select id="trmi-usage" class="form-select" aria-label="حالة المادة">
            <option value="actual">النشطة أو المستخدمة</option><option value="all">كل المواد المسجلة</option><option value="active">النشطة فقط</option><option value="inactive">غير النشطة</option>
        </select>
    </div>
    <p id="trmi-results" aria-live="polite"></p>
    <div class="trmi-grid">
        @foreach($materials as $m)
        <article class="trmi-card" data-id="{{ $m['id'] }}" data-name="{{ $m['name'] }}" data-search="{{ $m['name'].' '.$m['en'].' '.$m['id'].' '.$m['sku'].' '.$m['barcode'] }}" data-category="{{ $m['category'] }}" data-present="{{ $m['image'] ? 1:0 }}" data-saved="{{ $m['image_path'] ? 1:0 }}" data-active="{{ $m['active'] ? 1:0 }}" data-actual="{{ $m['actual'] ? 1:0 }}">
            <div class="trmi-photo">
                <span class="trmi-placeholder" aria-hidden="true"><svg viewBox="0 0 32 32" width="42" height="42" fill="none" stroke="currentColor" stroke-width="1.4"><rect x="3" y="3" width="26" height="26" rx="4"/><circle cx="11" cy="11" r="3"/><path d="m4 25 9-9 6 6 4-4 6 6"/></svg><small>بدون صورة</small></span>
                @if($m['image'])<img loading="lazy" decoding="async" src="{{ $m['image'] }}" alt="{{ $m['name'] }}">@endif
                <span class="trmi-id">#{{ $m['id'] }}</span>
            </div>
            <div class="trmi-info">
                <h3>{{ $m['name'] }}</h3>
                <div style="font-size:.78rem;margin:5px 0;direction:ltr;text-align:right;font-variant-numeric:tabular-nums">{{ $m['barcode'] ?: '—' }} <small style="direction:rtl;display:inline-block">باركود</small></div>
                <p>{{ $m['category'] }} · {{ $m['unit'] ?: 'وحدة غير محددة' }}</p>
                <div class="trmi-tags"><span>{{ $m['active']?'نشطة':'غير نشطة' }}</span>
                @foreach(['inventory'=>'مخزون','recipe'=>'وصفات','addon'=>'إضافات','count'=>'جرد'] as $key=>$label)
                    @if(in_array($key,$m['usage'],true))<span>{{ $label }}</span>@endif
                @endforeach
                </div>
                @if(!$m['image']&&$m['image_path'])<small class="trmi-error">ملف الصورة السابق غير متاح. يمكن إصلاحه بالرفع الفردي.</small>@endif
                @php
    $tishRawCredit=null;
    foreach(glob(storage_path('app/private/tish-raw-images/batch-*.json')) ?: [] as $tishRawCreditsPath){
        if(!is_readable($tishRawCreditsPath)) continue;
        foreach(json_decode(file_get_contents($tishRawCreditsPath),true) ?: [] as $tishCreditEntry){
            if(($tishCreditEntry['id']??null)===$m['id'] && ($tishCreditEntry['path']??null)===$m['image_path']){
                $tishRawCredit=$tishCreditEntry;
                break 2;
            }
        }
    }
@endphp
@if($tishRawCredit && $m['image_path']===$tishRawCredit['path'])
    <details style="font-size:.7rem;line-height:1.55;margin:5px 0">
        <summary>صورة مرجعية · المصدر والترخيص</summary>
        <div>{{ $tishRawCredit['title'] }} — {{ $tishRawCredit['author'] }}</div>
        <a target="_blank" rel="noopener noreferrer" href="{{ $tishRawCredit['source'] }}">Wikimedia Commons</a>
        @if(str_starts_with($tishRawCredit['license_url'],'https://') || str_starts_with($tishRawCredit['license_url'],'http://'))
            · <a target="_blank" rel="noopener noreferrer" href="{{ $tishRawCredit['license_url'] }}">{{ $tishRawCredit['license'] }}</a>
        @else
            · {{ $tishRawCredit['license'] }}
        @endif
        <div>تم تغيير الحجم والترميز إلى WebP؛ ليست صورة عبوة المورد.</div>
    </details>
@endif

                @if(str_starts_with((string)$m['image_path'],'products/raw-materials/reference-final-illustration-'))
    <div style="font-size:.72rem;line-height:1.6;margin:5px 0;color:var(--text-muted,#64748b)">رسم توضيحي للمادة — ليس صورة المنتج الفعلي. يمكن استبداله بصورة من المخزون.</div>
@elseif(str_starts_with((string)$m['image_path'],'products/raw-materials/reference-final-photo-'))
    <div style="font-size:.72rem;line-height:1.6;margin:5px 0;color:var(--text-muted,#64748b)">صورة مرجعية لقرص برجر نيء — لا تؤكد الوزن أو وصفة المنتج الفعلي.</div>
@endif

                <form method="POST" action="{{ route('products.raw-images.update',$m['id']) }}" enctype="multipart/form-data" class="trmi-upload">
                    @csrf
                    <input type="hidden" name="snapshot" value="{{ $m['snapshot'] }}">
                    <label class="trmi-file">{{ $m['image']?'تغيير الصورة':'اختيار صورة' }}<input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label>
                    <button class="btn btn-gold" disabled type="submit">حفظ</button>
                </form>
            </div>
        </article>
        @endforeach
    </div>
</section>
<link rel="stylesheet" href="{{ asset('assets/css/admin/tish-raw-material-images-v1.css') }}?v=1">
<script defer src="{{ asset('assets/js/admin/tish-raw-material-images-v1.js') }}?v=1"></script>
@endsection
