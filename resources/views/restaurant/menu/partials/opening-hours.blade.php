{{-- The restaurant's own hours, above the meal times. --}}
@php
    $hours = \App\Support\MenuHours::settings((int) $location->id);
    $hoursNow = \App\Support\MenuHours::status((int) $location->id);
    $hoursOld = is_array(old('hours'));
@endphp
<details class="mh-card" @if(! $hours['on'] || $hoursOld) open @endif>
    <summary><strong>ساعات دوام المطعم</strong><span>{{ $hoursNow['text'] ?? 'غير ظاهرة للزبون' }}</span></summary>
    <form method="POST" action="{{ route('restaurant.menu.hours.update') }}">
        @csrf
        <input type="hidden" name="location_id" value="{{ $location->id }}">
        <p>تظهر للزبون في أول المنيو، وقبل الدفع إذا كان المطعم مغلقًا. لا تمنع إرسال الطلب.</p>
        @if($errors->has('hours') || $errors->has('hours.*'))<p class="mh-error" role="alert">{{ $errors->first('hours') ?: $errors->first('hours.*') }}</p>@endif
        @foreach(\App\Support\MenuHours::DAYS as $day => $name)
            @php($row = $hoursOld ? (array) old("hours.$day") : $hours['days'][$day])
            <div class="mh-day">
                <label><input type="checkbox" name="hours[{{ $day }}][open]" value="1" @checked($row['open'] ?? false)> {{ $name }}</label>
                <label>من <input type="time" name="hours[{{ $day }}][start]" required value="{{ $row['start'] ?? '' }}" aria-label="{{ $name }}: وقت الفتح"></label>
                <label>إلى <input type="time" name="hours[{{ $day }}][end]" required value="{{ $row['end'] ?? '' }}" aria-label="{{ $name }}: وقت الإغلاق"></label>
            </div>
        @endforeach
        <small>إذا كان الإغلاق بعد منتصف الليل، فاكتب الوقت كما هو. مثال: من 10:00 إلى 02:00.</small>
        <label class="mh-on"><input type="checkbox" name="hours_on" value="1" @checked($hoursOld ? old('hours_on') : $hours['on'])> إظهارها للزبون في المنيو</label>
        <button>حفظ ساعات الدوام</button>
    </form>
</details>
<style>
.mh-card{max-width:1400px;margin:0 auto 16px;padding:4px 16px;border:1px solid var(--border);border-radius:14px;background:var(--surface)}
.mh-card summary{display:flex;flex-wrap:wrap;align-items:center;gap:4px 14px;min-height:48px;cursor:pointer}
.mh-card summary span,.mh-card p,.mh-card small{color:var(--text-muted);font-size:.85rem;line-height:1.7}
.mh-card form{display:grid;gap:8px;max-width:620px;padding-bottom:14px}
.mh-card p{margin:0}
.mh-card .mh-error{color:#b42318}
.mh-day{display:grid;grid-template-columns:minmax(90px,1fr) auto auto;align-items:center;gap:6px 14px;padding:4px 0;border-bottom:1px solid var(--border)}
.mh-day label,.mh-on{display:flex;align-items:center;gap:8px;min-height:44px}
.mh-day input[type=time]{min-height:42px;padding:4px 8px;border:1px solid var(--border);border-radius:8px;background:transparent;color:inherit;font:inherit}
.mh-card input[type=checkbox]{width:1.2rem;height:1.2rem;accent-color:#a31240}
.mh-card button{justify-self:start;min-height:44px;padding:0 20px;border:0;border-radius:9px;background:#a31240;color:#fff;font:inherit;font-weight:700;cursor:pointer}
@media(max-width:520px){.mh-day{grid-template-columns:repeat(2,minmax(0,1fr))}.mh-day label:first-child{grid-column:1/-1;min-height:32px}.mh-day input[type=time]{flex:1;width:100%;min-width:0}}
</style>
