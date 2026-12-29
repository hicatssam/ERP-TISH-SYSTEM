{{-- The talk itself: used by the assistant's page and by its floating window. --}}
<div class="assistant-messages" data-assistant-messages role="log" aria-live="polite">
    <div class="assistant-message assistant-message--bot">أهلًا! اكتب سؤالك أو اختر من الأسئلة الجاهزة. ويمكنك المتابعة بكلمة واحدة، مثل: «وأمس؟»</div>
    @if(! $available)
        <div class="assistant-message assistant-message--bot assistant-message--error">لا توجد موضوعات مفعّلة لهذا الحساب أو أن المساعد متوقف من إعدادات النظام. تواصل مع مدير النظام.</div>
    @endif
</div>

<div class="assistant-suggestions assistant-suggestions--ready" data-assistant-ready role="group" aria-label="أسئلة مقترحة" @if(! $suggestions) hidden @endif>
    @foreach($suggestions as $suggestion)
        <button type="button" data-suggestion="{{ $suggestion }}" @disabled(! $available)>{{ $suggestion }}</button>
    @endforeach
</div>

<form class="assistant-form" data-assistant-form>
    @csrf
    <textarea name="question" maxlength="500" rows="2" placeholder="اكتب سؤالك هنا…" aria-label="سؤالك للمساعد" required @disabled(! $available)></textarea>
    <button type="submit" @disabled(! $available)>إرسال</button>
</form>
