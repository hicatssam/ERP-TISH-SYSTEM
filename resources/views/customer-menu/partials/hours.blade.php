{{-- Open or closed, before the customer fills a basket. $closedOnly: say nothing while open. --}}
@if($menuHours = \App\Support\MenuHours::status((int) $location->id))
<p class="tish-hours" role="status" data-open="{{ $menuHours['open'] ? '1' : '0' }}" @if(($closedOnly ?? false) && $menuHours['open']) hidden @endif
   data-change="{{ $menuHours['change_ms'] }}" data-after="{{ $menuHours['after'] }}" data-closed-only="{{ ($closedOnly ?? false) ? '1' : '0' }}">{{ $menuHours['text'] }}</p>
<script>
(el=>{const wait=+el.dataset.change;
 // Longer waits than a timer can hold are longer than a page stays open.
 if(!el.dataset.after||wait>2e9)return;
 setTimeout(()=>{const open=el.dataset.open!=='1';el.dataset.open=open?'1':'0';el.textContent=el.dataset.after;el.hidden=open&&el.dataset.closedOnly==='1';},wait);
})(document.currentScript.previousElementSibling);
</script>
@endif
