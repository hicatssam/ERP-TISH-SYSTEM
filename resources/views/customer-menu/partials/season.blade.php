{{-- The holiday look between its two dates. Decoration only: nothing here can be pressed or read aloud. --}}
@if($season = \App\Support\MenuSeason::current(request()))
@php($seasonFalls = $season['falling'] && !request()->routeIs('customer-menu.checkout*'))
<div class="season season--{{ $season['look'] }}{{ $season['lights'] ? ' season--lights' : '' }}" aria-hidden="true">
 <div class="season-pattern"></div>
 <div class="season-garland"></div>
 @if($season['look'] === 'christmas')
 <div class="season-foot"><i></i></div>
 @endif
 @if($seasonFalls)
 <div class="season-fall">@for($i = 0; $i < 10; $i++)<i style="--x:{{ ($i * 37 + 5) % 100 }}%;--wait:{{ ($i * 53 % 80) / 10 }}s;--time:{{ 8 + $i * 7 % 6 }}s;--size:{{ 9 + $i * 5 % 8 }}px;--drift:{{ ($i * 29 % 60) - 30 }}px"></i>@endfor</div>
 @endif
</div>
@if($season['look'] === 'christmas')
<div class="season-drift" aria-hidden="true"></div>
@if($season['lights'])<div class="season-bar" aria-hidden="true"></div>@endif
{{-- The village closes the page, so it waits until the page has its full length. --}}
<script>addEventListener('load',function(){document.querySelector('.season').classList.add('season--settled')})</script>
@endif
@if($season['preview'])
<a class="season-preview" href="?season=off">معاينة لك فقط: {{ \App\Support\MenuSeason::LOOKS[$season['look']]['label'] }} · إنهاء</a>
@endif
@if($season['lights'])
@include('customer-menu.partials.js', ['script' => 'view-season-lights'])
@endif
@if($season['look'] === 'new_year' && request()->routeIs('customer-menu.show'))
@include('customer-menu.partials.js', ['script' => 'view-season'])
@endif
@endif
