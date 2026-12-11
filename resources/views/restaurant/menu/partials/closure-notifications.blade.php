@php
    $closurePushReady = config('tish-meal-push.enabled')
        && app(\App\Services\Restaurant\TishWebPushSender::class)->available();

    $closureHistory = \Illuminate\Support\Facades\DB::table(
        'tish_closure_push_deliveries'
    )->where('location_id',$location->id)
        ->orderByDesc('id')->limit(30)->get();
@endphp

<style>
.tish-closure-center{
    border:1px solid var(--border,#ddd);
    background:var(--surface,#fff);
    border-radius:14px;
    padding:18px;
    margin-bottom:20px;
    color:var(--text);
}
.tish-closure-grid{
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:14px;
}
.tish-closure-card{
    border:1px solid var(--border,#ddd);
    border-radius:10px;
    padding:15px;
}
.tish-closure-card h3{font-size:1rem;margin:0 0 10px}
.tish-closure-card p{line-height:1.8;font-size:.88rem}
.tish-closure-send{
    width:100%;
    border:0;
    border-radius:8px;
    padding:12px;
    background:#a31240;
    color:#fff;
    cursor:pointer;
    font:inherit;
    font-weight:700;
    margin-top:10px;
}
.tish-closure-send:disabled{
    opacity:.45;cursor:not-allowed;
}
.tish-closure-history{
    width:100%;
    border-collapse:collapse;
    font-size:.8rem;
}
.tish-closure-history td,
.tish-closure-history th{
    padding:8px;
    text-align:start;
    border-bottom:1px solid var(--border,#ddd);
}
@media(max-width:650px){
    .tish-closure-grid{grid-template-columns:1fr}
}
</style>

<section class="tish-closure-center" dir="rtl">

    <h2>تنبيهات عطلة المطعم</h2>

    <p>المشتركون النشطون: <strong>{{ $stats['subscribers'] }}</strong></p>

    @if(session('success'))
        <p role="status">{{ session('success') }}</p>
    @endif

    @error('closure_notice')
        <p role="alert">{{ $message }}</p>
    @enderror

    @if(!$closurePushReady)
        <p role="alert" style="color:#b56c22">
            خدمة الإشعارات معطلة حاليًا.
            يجب تفعيلها قبل الإرسال.
        </p>
    @endif

    <div class="tish-closure-grid">

        @foreach([
            'friday'=>[
                'عطلة يوم الجمعة',
                'زبائن تش الغاليين، الجمعة عطلتنا الأسبوعية. بنستناكم السبت!'
            ],
            'today'=>[
                'المطعم مغلق اليوم',
                'زبائننا الغاليين، بنعتذر عن استقبال طلباتكم اليوم. بنشوفكم قريبًا!'
            ]
        ] as $type=>$notice)

            <form class="tish-closure-card"
                method="POST"
                action="{{ route('restaurant.menu.notifications.update',['location_id'=>$location->id]) }}"
                onsubmit="if(!confirm('تأكيد إرسال التنويه للمشتركين في هذا الفرع؟'))return false; this.querySelector('button').disabled=true;">

                @csrf

                <input type="hidden" name="closure_notice"
                    value="{{ $type }}">

                <h3>{{ $notice[0] }}</h3>

                <p>{{ $notice[1] }}</p>

                <label>
                    <input type="checkbox" name="confirm_send"
                        value="1" required
                        @disabled(!$closurePushReady)>
                    أؤكد صحة موعد العطلة
                </label>

                <button type="submit"
                    class="tish-closure-send"
                    @disabled(!$closurePushReady)>
                    إرسال الإشعار الآن
                </button>

            </form>

        @endforeach

    </div>

    <details style="margin-top:16px">
        <summary>سجل آخر 30 محاولة إرسال</summary>

        <div style="overflow-x:auto">
            <table class="tish-closure-history">
                <thead>
                    <tr>
                        <th>تاريخ العطلة</th>
                        <th>المشترك</th>
                        <th>الحالة</th>
                        <th>الموظف</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($closureHistory as $delivery)
                        <tr>
                            <td>{{ $delivery->closure_date }}</td>
                            <td>#{{ $delivery->subscription_id }}</td>
                            <td>{{ [
                                'accepted'=>'قبله مزود الإشعارات',
                                'failed'=>'فشل',
                                'unknown'=>'غير مؤكد',
                                'sending'=>'قيد المعالجة'
                            ][$delivery->status] ?? $delivery->status }}</td>
                            <td>#{{ $delivery->created_by }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">لا توجد إشعارات سابقة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </details>

</section>
