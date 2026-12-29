@extends('layouts.app')
@section('title', 'تصميم المواسم')
@section('page-title', 'تصميم المواسم')

@section('content')
<div class="sn-page">
    <div class="sn-card sn-now">
        <strong>{{ $live ? 'يظهر للزبون الآن تصميم '.$looks[$live]['label'] : 'يظهر للزبون الآن التصميم الأصلي' }}</strong>
        <p>يبدأ التصميم الموسمي وينتهي تلقائيًا حسب التاريخ. لا تتغير ألوان المنيو وصوره وإعداداته الأصلية، وتعود تلقائيًا بعد آخر يوم.</p>
        @if(collect($seasons)->contains('on', true))
            <form method="POST" action="{{ route('restaurant.menu.season.original') }}" class="sn-original">@csrf<button class="sn-btn">العودة إلى التصميم الأصلي الآن</button><span>يوقف كل التصاميم الموسمية فورًا</span></form>
        @endif
        @if($previewing)<a class="sn-link" href="{{ $menu }}?season=off">إنهاء المعاينة على جهازي</a>@endif
    </div>
    @if(session('success'))<p class="sn-done" role="status">{{ session('success') }}</p>@endif
    @foreach($seasons as $key => $season)
        @php
            $mine = old('look') === $key;
            $value = fn (string $name) => $mine ? old($name) : $season[$name];
            $states = ['live' => 'ظاهر للزبائن', 'waiting' => 'يبدأ تلقائيًا '.$season['from'], 'over' => 'انتهى', 'off' => 'متوقف'];
        @endphp
        <form method="POST" action="{{ route('restaurant.menu.season.update') }}" class="sn-card sn-card--{{ $key }}">
            @csrf
            <input type="hidden" name="look" value="{{ $key }}">
            <header><h3>{{ $looks[$key]['label'] }}</h3><span class="sn-state sn-state--{{ $state($season) }}">{{ $states[$state($season)] }}</span></header>
            <p>{{ $looks[$key]['about'] }}</p>
            @if($mine && $errors->any())<p class="sn-error" role="alert">{{ $errors->first() }}</p>@endif
            <div class="sn-fields">
                <label>أول يوم<input type="date" name="from" required value="{{ $value('from') }}"></label>
                <label>آخر يوم<input type="date" name="to" required value="{{ $value('to') }}"></label>
                <label>جملة الترحيب (اختياري)<input name="ar" maxlength="50" placeholder="مثال: {{ $looks[$key]['ar'] }}" value="{{ $value('ar') }}"></label>
                <label>جملة الترحيب بالإنجليزي (اختياري)<input name="en" maxlength="50" dir="ltr" placeholder="{{ $looks[$key]['en'] }}" value="{{ $value('en') }}"></label>
            </div>
            <p class="sn-hint">إذا تركت الجملة فارغة فلن يظهر أي نص للزبون.</p>
            <label class="sn-check"><input type="checkbox" name="falling" value="1" @checked($mine ? old('falling') : $season['falling'])> {{ $key === 'christmas' ? 'ثلج خفيف' : 'قصاصات احتفال' }} عند فتح الصفحة (يتوقف تلقائيًا، ولا يظهر في صفحة الدفع)</label>
            <label class="sn-check"><input type="checkbox" name="lights" value="1" @checked($mine ? old('lights') : $season['lights'])> أضواء متحركة حول بطاقات الأصناف</label>
            <div class="sn-actions">
                <button class="sn-btn" name="on" value="1">{{ $season['on'] ? 'حفظ' : 'تشغيل بهذه التواريخ' }}</button>
                @if($season['on'])<button class="sn-btn sn-btn--light" name="on" value="0">إيقاف والعودة إلى الأصلي</button>@endif
                <a class="sn-link" href="{{ $menu }}?season={{ $key }}" target="_blank" rel="noopener">معاينة على جهازي فقط</a>
            </div>
        </form>
    @endforeach
</div>
<style>
.sn-page{max-width:900px;margin:auto;display:grid;gap:16px}
.sn-card{padding:18px 20px;border:1px solid #8884;border-radius:14px;min-width:0}
.sn-card p{margin:6px 0 14px;line-height:1.7}
.sn-now p{margin-bottom:0}
.sn-card header{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.sn-card h3{margin:0;font-size:20px}
.sn-state{padding:5px 12px;border-radius:99px;background:#8882;font-size:13px}
.sn-state--live{background:#14532d;color:#fff}
.sn-state--waiting{background:#92400e;color:#fff}
.sn-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.sn-fields label{display:grid;gap:6px;font-size:14px}
.sn-fields input{width:100%;min-width:0;min-height:44px;padding:8px 10px;border:1px solid #8886;border-radius:8px;background:transparent;color:inherit;font:inherit}
.sn-card .sn-hint{margin:8px 0 0;font-size:13px;opacity:.8}
.sn-check{display:flex;align-items:center;gap:8px;min-height:44px;margin-top:8px;font-size:14px}
.sn-actions{display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin-top:8px}
.sn-btn{min-height:44px;padding:0 20px;border:1px solid #a3261d;border-radius:8px;background:#a3261d;color:#fff;font:inherit;font-weight:700;cursor:pointer}
.sn-btn--light{background:transparent;color:#a3261d}
.sn-original{display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px;margin-top:14px}
.sn-link{display:inline-flex;align-items:center;min-height:44px;color:#a3261d;font-weight:700}
.sn-done{padding:12px 16px;border-radius:10px;background:#e8f5ec;color:#14532d}
.sn-error{color:#b42318}
@media(max-width:600px){.sn-fields{grid-template-columns:1fr}}
</style>
@endsection
