@extends('layouts.app')

@section('title', 'حماية رابط الدخول')

@section('content')
<style>
.sd{max-width:760px;margin:0 auto}
.sd-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:18px;margin-top:16px}
.sd-card h2{font-size:1.05rem;margin:0 0 8px}
.sd-card p,.sd-card li{line-height:1.9;margin:0 0 8px}
.sd-card ul{padding-inline-start:20px;margin:0 0 14px}
.sd-link{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0}
.sd-link input{flex:1 1 280px;min-width:0;direction:ltr;text-align:left}
</style>
<div class="sd">
    <a href="{{ route('settings.index') }}">إعدادات النظام</a>
    <h1 class="page-heading">حماية رابط الدخول</h1>

    <div class="sd-card">
        <h2>{{ $on ? 'الحماية شغالة' : 'الحماية متوقفة' }}</h2>
        @if($on)
            <p>صفحة الدخول ولوحة التحكم تفتح فقط من الأجهزة المسموحة. أي جهاز آخر تظهر له «الصفحة غير موجودة».</p>
            <label for="sdLink"><strong>رابط الموظفين</strong></label>
            <div class="sd-link">
                <input id="sdLink" class="form-control" readonly value="{{ $link }}">
                <button type="button" class="btn btn-primary" id="sdCopy">نسخ الرابط</button>
            </div>
            <p>افتحه مرة واحدة على كل جهاز جديد، وبعدها يدخل الجهاز كالمعتاد. لا تنشره، وأرسله إلى الموظف فقط.</p>
        @else
            <p>أي شخص يكتب رابط الموقع تظهر له صفحة الدخول. عند تشغيل الحماية:</p>
            <ul>
                <li>هذا الجهاز وكل جهاز داخل بحسابه الآن يبقى مسموحًا.</li>
                <li>الجهاز الجديد يحتاج رابط الموظفين مرة واحدة.</li>
                <li>المنيو والطلبات للزبائن لا تتغير.</li>
            </ul>
            <form method="POST" action="{{ route('settings.staff-door.update') }}">
                @csrf
                <button class="btn btn-primary" name="action" value="on">تشغيل الحماية</button>
            </form>
        @endif
    </div>

    @if($on)
        <div class="sd-card">
            <h2>رابط جديد</h2>
            <p>إذا وصل الرابط لشخص غريب أو ترك موظف العمل. الرابط القديم يتوقف، والأجهزة غير الداخلة الآن تحتاج الرابط الجديد.</p>
            <form method="POST" action="{{ route('settings.staff-door.update') }}">
                @csrf
                <button class="btn btn-outline" name="action" value="renew">إنشاء رابط جديد</button>
            </form>
        </div>
        <div class="sd-card">
            <h2>إيقاف الحماية</h2>
            <p>تعود صفحة الدخول للظهور للجميع.</p>
            <form method="POST" action="{{ route('settings.staff-door.update') }}">
                @csrf
                <button class="btn btn-outline" name="action" value="off">إيقاف الحماية</button>
            </form>
        </div>
        <script>
        document.getElementById('sdCopy').addEventListener('click', async event => {
            const input = document.getElementById('sdLink');
            input.select();
            try { await navigator.clipboard.writeText(input.value); } catch (_) { document.execCommand('copy'); }
            event.target.textContent = 'تم النسخ';
        });
        </script>
    @endif
</div>
@endsection
