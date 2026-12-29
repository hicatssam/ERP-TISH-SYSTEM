{{-- The assistant over any page of the panel. Only this button is loaded with the page; the rest comes when it is opened. --}}
@auth
@if(! request()->routeIs('assistant.*', 'restaurant.pos.*', 'kitchen.*', 'auth.*')
    && app(\App\Services\Assistant\AssistantAccessService::class)->canUse(auth()->user()))
<style>
    .assistant-float { position: fixed; z-index: 150; left: 20px; bottom: 20px; width: 56px; height: 56px; display: grid; place-items: center; padding: 0; border: 2px solid var(--theme-surface, #fff); border-radius: 50%; background: var(--theme-sidebar-bg, #0a2948); color: var(--theme-sidebar-text, #fff); box-shadow: 0 8px 24px #11182747; cursor: pointer; touch-action: none; user-select: none; -webkit-user-select: none; transition: transform .15s ease; }
    .assistant-float:hover { transform: scale(1.06); }
    .assistant-float:focus-visible { outline: 3px solid var(--theme-accent, #c98516); outline-offset: 2px; }
    .assistant-float svg { width: 27px; height: 27px; pointer-events: none; }
    .assistant-float.is-dragged { transition: none; cursor: grabbing; }
    .assistant-float[hidden] { display: none; }
    @media (max-width: 650px) { .assistant-float { left: 14px; bottom: 14px; width: 52px; height: 52px; } }
    @media print { .assistant-float { display: none; } }
</style>
<button type="button" class="assistant-float" id="assistantFloat" aria-label="فتح المساعد الذكي" aria-haspopup="dialog" aria-expanded="false" title="المساعد الذكي (اسحبه لتغيير مكانه)"
    data-user="{{ auth()->id() }}" data-ask="{{ route('assistant.ask') }}" data-start="{{ route('assistant.start') }}"
    data-css="{{ asset('assets/css/assistant-chat.css') }}?v=1" data-chat="{{ asset('assets/js/assistant-chat.js') }}?v=1">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="m12 2 1.7 6.3L20 10l-6.3 1.7L12 18l-1.7-6.3L4 10l6.3-1.7L12 2Z"/><path d="m20 17 .8 2.2L23 20l-2.2.8L20 23l-.8-2.2L17 20l2.2-.8L20 17Z"/></svg>
</button>
<template id="assistantFloatWindow">
    <section class="assistant-float-panel" role="dialog" aria-label="المساعد الذكي" hidden>
        <header class="assistant-float-head">
            <strong>المساعد الذكي</strong>
            <button type="button" data-assistant-new aria-label="محادثة جديدة" title="محادثة جديدة"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></button>
            <a href="{{ route('assistant.index') }}" aria-label="فتح في صفحة كاملة" title="فتح في صفحة كاملة"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></svg></a>
            <button type="button" data-assistant-close aria-label="إغلاق" title="إغلاق"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
        </header>
        @include('assistant.partials.chat', ['available' => true, 'suggestions' => []])
    </section>
</template>
<script defer src="{{ asset('assets/js/assistant-float.js') }}?v=1"></script>
@endif
@endauth
