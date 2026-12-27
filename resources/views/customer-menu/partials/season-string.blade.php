{{-- A string of holiday lights around the element it stands in. Nothing outside the season or with its lights off. --}}
@if(\App\Support\MenuSeason::current(request())['lights'] ?? false)
<i class="season-string{{ ($ring ?? false) ? ' season-string--ring' : '' }}" aria-hidden="true"></i>
@endif
