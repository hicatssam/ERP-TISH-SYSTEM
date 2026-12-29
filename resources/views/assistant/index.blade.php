@extends('layouts.app')

@section('title', 'المساعد الذكي')
@section('page-title', 'المساعد الذكي')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/assistant-chat.css') }}?v=1">
<style>
    .assistant-shell { max-width: 1040px; margin: 0 auto; direction: rtl; font-family: inherit; }
    .assistant-hero { color: var(--theme-sidebar-text, #fff); background: var(--theme-sidebar-bg, #0a2948); padding: 30px; border-radius: 22px 22px 0 0; display: flex; align-items: center; justify-content: space-between; gap: 24px; }
    .assistant-hero h1 { margin: 5px 0; font-size: clamp(1.4rem, 2.5vw, 2rem); color: inherit; }
    .assistant-hero p { margin: 0; opacity: .78; }
    .assistant-kicker { color: var(--theme-sidebar-active, #c98516); font-size: .85rem; font-weight: 700; }
    .assistant-spark { font-size: 3rem; color: var(--theme-sidebar-active, #c98516); }
    .assistant-panel { background: var(--theme-surface, #fff); border: 1px solid var(--theme-border, #dde2e7); border-top: 0; border-radius: 0 0 22px 22px; box-shadow: 0 18px 45px #11182712; overflow: hidden; }
    .assistant-notice { padding: 13px 25px; background: color-mix(in srgb, var(--theme-accent, #c98516) 11%, var(--theme-surface, #fff)); color: var(--theme-text, #172435); font-size: .88rem; border-bottom: 1px solid var(--theme-border, #dde2e7); }
    .assistant-scope { display:flex; gap:7px; flex-wrap:wrap; padding:15px 25px 0; }
    .assistant-scope-chip { border-radius:999px; padding:5px 10px; color:var(--theme-text, #172435); background:color-mix(in srgb, var(--theme-accent, #c98516) 10%, var(--theme-surface, #fff)); border:1px solid color-mix(in srgb, var(--theme-accent, #c98516) 32%, var(--theme-border, #dde2e7)); font-size:.76rem; }
    .assistant-topics summary { cursor: pointer; padding: 13px 25px 0; font-size: .85rem; color: var(--theme-text-muted, #687482); }
    @media (max-width: 650px) { .assistant-hero, .assistant-notice { padding-left: 16px; padding-right: 16px; } .assistant-hero { padding-block: 18px; } .assistant-spark { display: none; } .assistant-topics summary { padding-inline: 16px; } .assistant-panel .assistant-messages { min-height: 0; max-height: none; } }
</style>
@endpush

@section('content')
<section class="assistant-shell" aria-label="المساعد الذكي">
    <header class="assistant-hero">
        <div>
            <span class="assistant-kicker">{{ $businessName }} · قراءة وتحليل</span>
            <h1>المساعد الذكي</h1>
            <p>اسأل بكلماتك عن المبيعات والربح والمخزون والمصروفات، وتظهر الأرقام نفسها التي في صفحات النظام.</p>
        </div>
        <span class="assistant-spark" aria-hidden="true">✦</span>
    </header>

    <div class="assistant-panel" id="assistantChat">
        <div class="assistant-notice">
            يعتمد الرد على صلاحياتك والفروع المتاحة لك، وتبقى بيانات النظام على الخادم.
            @if($configured)<span> الأسئلة غير المعتادة فقط يُرسل نصها إلى خدمة الذكاء، بلا أي بيانات.</span>@endif
            @if($allowActionSuggestions)
                <span> يمكنك لاحقًا تفعيل اقتراح إجراءات تتطلب تأكيدك.</span>
            @else
                <span> المساعد في وضع القراءة والتحليل ولا ينشئ أو يعدّل أو يؤكد أي عملية.</span>
            @endif
        </div>
        @if($allowedTopics)
            <details class="assistant-topics"><summary>الموضوعات المتاحة لك ({{ count($allowedTopics) }})</summary>
            <div class="assistant-scope">
                @foreach($allowedTopics as $topic)
                    @if(isset($topicDefinitions[$topic]))
                        <span class="assistant-scope-chip" title="{{ $topicDefinitions[$topic]['description'] }}">{{ $topicDefinitions[$topic]['label'] }}</span>
                    @endif
                @endforeach
            </div>
            </details>
        @endif
        @include('assistant.partials.chat', ['available' => $assistantAvailable, 'suggestions' => $showSuggestions ? $suggestions : []])
    </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/assistant-chat.js') }}?v=1"></script>
<script>
    window.ErpAssistant.mount(document.getElementById('assistantChat'), { user: @json((string) auth()->id()), ask: @json(route('assistant.ask')) });
</script>
@endpush
