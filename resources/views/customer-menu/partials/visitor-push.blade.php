@include('customer-menu.partials.css', ['bundle' => 'visitor-push'])

<dialog id="tvpDialog" aria-labelledby="tvpTitle" aria-describedby="tvpDescription">
    <button type="button" id="tvpClose" aria-label="إغلاق">×</button>
    <div id="tvpIcon" aria-hidden="true">
    <span class="tvp-ring tvp-ring-left">((</span>
    <span class="tvp-bell">🔔</span>
    <span class="tvp-ring tvp-ring-right">))</span>
</div>
    <h2 id="tvpTitle">خليك قريب من تش!</h2>
    <p id="tvpDescription"></p>
    <button type="button" id="tvpEnable"></button>
    <button type="button" id="tvpLater"></button>
    <p id="tvpMessage" role="status" aria-live="polite"></p>
</dialog>

<button type="button" id="tvpManage" hidden></button>
<div id="tvpToast" role="status" aria-live="polite" hidden></div>

@include('customer-menu.partials.js', ['script' => 'view-visitor-push', 'pageKey' => 'visitorPush', 'pageData' => [
    'csrf' => csrf_token(),
    'keyUrl' => route('customer-menu.push.public-key'),
]])


@include('customer-menu.partials.js', ['script' => 'view-service-bell'])
