{{-- Offers to customers: written once, sent now, at a set time, or every week. --}}
@php
    $statuses = ['active' => 'يعمل', 'paused' => 'متوقف مؤقتًا', 'finished' => 'انتهى', 'cancelled' => 'ملغى'];
    $reasons = ['late' => 'لم يُرسل: تأخر الخادم عن الموعد', 'night' => 'لم يُرسل: خارج ساعات الإرسال',
        'closed' => 'لم يُرسل: المطعم مغلق', 'limit' => 'لم يُرسل: وصل الزبائن عرضان خلال 7 أيام'];
    $when = old('when', 'weekly');
@endphp
<section id="tnOffers" class="tn-offers">
    <p class="tn-offers-note">
        <strong>{{ $offerAudience }}</strong> {{ $offerAudience === 1 ? 'جهاز وافق' : 'أجهزة وافقت' }} على استقبال العروض من أصل {{ $stats['subscribers'] }} مشترك.
        من اشترك سابقًا وافق على تذكير الوجبات فقط، لذلك يسأله المنيو مرة واحدة إن كان يريد العروض أيضًا.
    </p>

    <form method="POST" action="{{ route('restaurant.menu.offers.store') }}" enctype="multipart/form-data" class="tn-editor" id="tnOfferForm">
        @csrf
        <input type="hidden" name="location_id" value="{{ $location->id }}">

        <div class="tn-panel">
            <h3>عرض جديد</h3>

            <label class="tn-label" for="tnOfferProduct">الصنف الذي يفتح عند الضغط (اختياري)</label>
            <select class="tn-input" name="product_id" id="tnOfferProduct">
                <option value="">يفتح المنيو</option>
                @foreach($offerItems as $item)
                    <option value="{{ $item['id'] }}" data-name="{{ $item['name'] }}" data-image="{{ $item['image'] }}" @selected((string) old('product_id') === (string) $item['id'])>{{ $item['name'] }}{{ $item['new'] ? ' — جديد' : '' }}</option>
                @endforeach
            </select>
            <button type="button" class="tn-event-tab" id="tnOfferNew" hidden>اكتب إعلان «صنف جديد» لهذا الصنف</button>

            <label class="tn-label" for="tnOfferTitle">العنوان</label>
            <input class="tn-input" name="title_ar" id="tnOfferTitle" maxlength="60" required value="{{ old('title_ar') }}" placeholder="عرض الخميس وصل">

            <label class="tn-label" for="tnOfferBody">النص</label>
            <textarea class="tn-input" name="body_ar" id="tnOfferBody" rows="3" maxlength="160" required placeholder="اليوم فقط…">{{ old('body_ar') }}</textarea>

            <label class="tn-label" for="tnOfferImage">صورة (اختياري، وإلا تظهر صورة الصنف)</label>
            <input class="tn-input" type="file" name="image" id="tnOfferImage" accept="image/jpeg,image/png,image/webp">

            <details @if(old('title_en') || old('body_en')) open @endif>
                <summary>النص بالإنجليزي لمن يستخدم المنيو بالإنجليزي</summary>
                <input class="tn-input" dir="ltr" name="title_en" maxlength="60" value="{{ old('title_en') }}" placeholder="Title" aria-label="العنوان بالإنجليزي">
                <textarea class="tn-input" dir="ltr" name="body_en" rows="2" maxlength="160" placeholder="Text" aria-label="النص بالإنجليزي">{{ old('body_en') }}</textarea>
            </details>

            <fieldset class="tn-when">
                <legend class="tn-label">متى يُرسل؟</legend>
                @foreach(['weekly' => 'كل أسبوع', 'later' => 'بموعد محدد', 'now' => 'الآن'] as $value => $label)
                    <label><input type="radio" name="when" value="{{ $value }}" @checked($when === $value)> {{ $label }}</label>
                @endforeach
            </fieldset>

            <div class="tn-when-row" data-when="weekly">
                <label>اليوم
                    <select class="tn-input" name="weekday">
                        @foreach(\App\Services\Restaurant\OfferCampaigns::DAYS as $number => $day)
                            <option value="{{ $number }}" @selected((int) old('weekday', 4) === $number)>{{ $day }}</option>
                        @endforeach
                    </select>
                </label>
                <label>الساعة
                    <input class="tn-input" type="time" name="send_time" min="{{ \App\Services\Restaurant\OfferCampaigns::FROM }}" max="20:59" value="{{ old('send_time', '12:00') }}">
                </label>
                <label>آخر يوم (اختياري)
                    <input class="tn-input" type="date" name="ends_on" value="{{ old('ends_on') }}">
                </label>
            </div>
            <div class="tn-when-row" data-when="later">
                <label>التاريخ والساعة
                    <input class="tn-input" type="datetime-local" name="send_at" value="{{ old('send_at') }}">
                </label>
            </div>

            <small class="tn-offers-rule">الإرسال بين 10 صباحًا و9 مساءً، وبحد أقصى عرضان لكل زبون خلال 7 أيام. الإشعار لا يغيّر الأسعار: عدّل سعر العرض من المنيو.</small>
            <button type="submit" class="tn-btn" id="tnOfferSave">حفظ العرض</button>
        </div>

        <aside class="tn-preview">
            <div class="tn-notification" dir="rtl">
                <div class="tn-notification-brand"><span class="tn-logo">TISH</span><strong>TISH Restaurant</strong></div>
                <strong id="tnOfferPreviewTitle"></strong>
                <p id="tnOfferPreviewBody"></p>
                <img id="tnOfferPreviewImage" alt="" hidden>
            </div>
            <div class="tn-preview-caption">هكذا يصل الإشعار. الصورة تظهر على أندرويد فقط.</div>
        </aside>
    </form>

    <div class="tn-offer-list">
        @forelse($offers as $offer)
            @php
                $sentRuns = $offer->runs->where('status', '!=', 'skipped');
                $last = $offer->runs->first();
            @endphp
            <article class="tn-panel tn-offer">
                @if($offer->image)<img src="{{ \App\Support\PublicImageUrl::url($offer->image) }}" alt="" loading="lazy">@endif
                <div class="tn-offer-main">
                    <strong>{{ $offer->title_ar }}</strong>
                    <span class="tn-status tn-offer-{{ $offer->status }}">{{ $statuses[$offer->status] }}</span>
                    <p>{{ $offer->body_ar }}</p>
                    <small>
                        {{ $offer->schedule === 'weekly' ? 'كل '.\App\Services\Restaurant\OfferCampaigns::DAYS[$offer->weekday].' الساعة '.$offer->send_time : 'مرة واحدة' }}
                        · {{ $offer->product ? 'يفتح '.($offer->product->name_ar ?: $offer->product->name) : 'يفتح المنيو' }}
                        @if($offer->next) · القادم {{ $offer->next->format('d/m H:i') }}@endif
                    </small>
                    @if($last?->reason)<small class="tn-offer-warning">{{ $last->run_date->format('d/m') }} — {{ $reasons[$last->reason] ?? $last->reason }}</small>@endif
                </div>
                <dl class="tn-offer-numbers">
                    <div><dt>وصل</dt><dd>{{ $sentRuns->sum('sent') }}</dd></div>
                    <div><dt>فتحه</dt><dd>{{ $sentRuns->sum('opened') }}</dd></div>
                    <div><dt>مرات</dt><dd>{{ $sentRuns->count() }}</dd></div>
                </dl>
                <div class="tn-offer-actions">
                    <button type="button" class="tn-event-tab" data-offer-test="{{ route('restaurant.menu.offers.test', $offer->id) }}">جرّبه على جهازي</button>
                    <button type="button" class="tn-event-tab" data-offer-copy="{{ json_encode($offer->only(['title_ar', 'body_ar', 'title_en', 'body_en', 'product_id']), JSON_UNESCAPED_UNICODE) }}">نسخ لعرض جديد</button>
                    @if(in_array($offer->status, ['active', 'paused'], true))
                        <form method="POST" action="{{ route('restaurant.menu.offers.update', $offer->id) }}">
                            @csrf
                            <input type="hidden" name="location_id" value="{{ $location->id }}">
                            @if($offer->schedule === 'weekly')
                                <button class="tn-event-tab" name="action" value="{{ $offer->status === 'paused' ? 'resume' : 'pause' }}">{{ $offer->status === 'paused' ? 'تشغيل' : 'إيقاف مؤقت' }}</button>
                            @endif
                            <button class="tn-event-tab" name="action" value="cancel" onclick="return confirm('إلغاء هذا العرض نهائيًا؟')">إلغاء</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="tn-panel">لا توجد عروض بعد. اكتب أول عرض في الأعلى، مثل عرض كل خميس.</div>
        @endforelse
    </div>
    <p id="tnOfferMessage" role="status" aria-live="polite"></p>
</section>

<style>
.tn-offers{display:grid;gap:18px}
.tn-offers-note,.tn-offers-rule{line-height:1.8;margin:0}
.tn-offers-rule{display:block;margin:6px 0 14px;opacity:.8}
.tn-label{display:block;font-weight:700;margin-top:6px}
.tn-offers details{margin:4px 0 12px}
.tn-offers summary{cursor:pointer;padding:8px 0}
.tn-when{border:0;padding:0;margin:0 0 8px;display:flex;flex-wrap:wrap;gap:8px 20px}
.tn-when legend{margin-bottom:6px}
.tn-when input{accent-color:#a3261d;width:18px;height:18px;vertical-align:middle}
.tn-when label{min-height:32px;display:inline-flex;align-items:center;gap:6px;cursor:pointer}
.tn-when-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:0 14px}
#tnOfferNew{margin:0 0 10px}
#tnOfferPreviewImage{width:100%;aspect-ratio:2/1;object-fit:cover;border-radius:10px}
.tn-offer-list{display:grid;gap:12px}
.tn-offer{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:14px 18px;align-items:center}
.tn-offer>img{width:84px;height:84px;object-fit:cover;border-radius:12px}
.tn-offer-main{grid-column:2;overflow-wrap:anywhere}
.tn-offer-main p{margin:6px 0}
.tn-offer-main small{display:block;opacity:.8}
.tn-offer-warning{color:#a3261d;opacity:1!important;margin-top:4px}
.tn-offer-numbers{display:flex;gap:18px;margin:0;text-align:center}
.tn-offer-numbers dt{font-size:12px;opacity:.75}
.tn-offer-numbers dd{margin:0;font-size:24px;font-weight:800;font-variant-numeric:tabular-nums}
.tn-offer-actions{grid-column:1/-1;display:flex;flex-wrap:wrap;gap:8px}
.tn-offer-actions form{display:flex;gap:8px}
.tn-offer-actions .tn-event-tab{padding:9px 14px;min-height:40px}
.tn-offer-active{background:#e3f4e9;color:#17683b}
.tn-offer-paused{background:#fff0ce;color:#8a6215}
.tn-offer-finished,.tn-offer-cancelled{background:#ececec;color:#555}
@media(max-width:600px){
    .tn-offer{grid-template-columns:auto minmax(0,1fr)}
    .tn-offer>img{width:60px;height:60px;align-self:start}
    .tn-offer-numbers{grid-column:1/-1;justify-content:space-around}
}
</style>

<script>
(() => {
    const form = document.getElementById('tnOfferForm');
    const field = name => form.elements[name];
    const product = document.getElementById('tnOfferProduct');
    const announce = document.getElementById('tnOfferNew');
    const picture = document.getElementById('tnOfferPreviewImage');
    const message = document.getElementById('tnOfferMessage');
    let file = null;

    function preview() {
        const chosen = product.selectedOptions[0];
        const image = file || chosen.dataset.image || '';
        document.getElementById('tnOfferPreviewTitle').textContent = field('title_ar').value || 'عنوان العرض';
        document.getElementById('tnOfferPreviewBody').textContent = field('body_ar').value || 'نص العرض يظهر هنا.';
        picture.hidden = !image;
        if (image) picture.src = image;
        announce.hidden = !product.value;
        form.querySelectorAll('[data-when]').forEach(row => { row.hidden = row.dataset.when !== field('when').value; });
        document.getElementById('tnOfferSave').textContent = field('when').value === 'now' ? 'إرسال العرض الآن' : 'حفظ العرض';
    }

    announce.addEventListener('click', () => {
        field('title_ar').value = ('جديد في تش: ' + product.selectedOptions[0].dataset.name).slice(0, 60);
        field('body_ar').value = 'متوفر في المنيو من اليوم. كن أول من يجربه!';
        preview();
    });

    field('image').addEventListener('change', () => {
        if (file) URL.revokeObjectURL(file);
        file = field('image').files[0] ? URL.createObjectURL(field('image').files[0]) : null;
        preview();
    });

    form.addEventListener('input', preview);
    form.addEventListener('submit', event => {
        if (field('when').value === 'now' && !confirm('إرسال العرض الآن إلى {{ $offerAudience }} جهاز؟')) return event.preventDefault();
        document.getElementById('tnOfferSave').disabled = true;
    });

    document.querySelectorAll('[data-offer-copy]').forEach(button => button.addEventListener('click', () => {
        Object.entries(JSON.parse(button.dataset.offerCopy)).forEach(([name, value]) => { field(name).value = value ?? ''; });
        preview();
        form.scrollIntoView({behavior: 'smooth'});
    }));

    document.querySelectorAll('[data-offer-test]').forEach(button => button.addEventListener('click', async () => {
        button.disabled = true;
        try {
            const registration = await navigator.serviceWorker?.getRegistration('/');
            const phone = (await registration?.pushManager?.getSubscription())?.toJSON();
            if (!phone) throw new Error('افتح المنيو من هذا الجهاز وفعّل الإشعارات، ثم جرّب من جديد.');
            const response = await fetch(button.dataset.offerTest, {
                method: 'POST', headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': @json(csrf_token())},
                body: JSON.stringify({location_id: @json($location->id), endpoint: phone.endpoint, auth: phone.keys.auth}),
            });
            message.textContent = (await response.json()).message;
        } catch (error) {
            message.textContent = error.message;
        } finally {
            button.disabled = false;
            message.scrollIntoView({block: 'nearest'});
        }
    }));

    preview();
})();
</script>
