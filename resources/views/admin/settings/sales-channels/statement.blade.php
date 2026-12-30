{{-- The statement of account on the channel's own page. --}}
@php
    $money = fn ($amount): string => '₪'.\App\Support\SmartNumber::format(abs((float) $amount), 2);
    $query = array_filter(['salesChannel' => $channel, 'from' => $from, 'to' => $to, 'location_id' => $location?->id]);
@endphp
<div class="card scs" id="channel-statement">
    <div class="card-header scs-head"><span class="card-title">كشف الحساب</span>
        <div class="scs-actions">
            <a class="btn btn-gold btn-sm" target="_blank" rel="noopener" href="{{ route('settings.sales-channels.statement', $query + ['format' => 'print']) }}">طباعة</a>
            <a class="btn btn-outline btn-sm" href="{{ route('settings.sales-channels.statement', $query + ['format' => 'pdf']) }}">PDF</a>
            <a class="btn btn-outline btn-sm" href="{{ route('settings.sales-channels.statement', $query + ['format' => 'xlsx']) }}">Excel</a>
        </div></div>
    <div class="card-body">
        <form method="GET" action="{{ route('settings.sales-channels.show', $channel) }}#channel-statement" class="scs-filter">
            <label>من<input type="date" name="from" class="form-input" value="{{ $from }}"></label>
            <label>إلى<input type="date" name="to" class="form-input" value="{{ $to }}"></label>
            @if($locations->count() > 1)<label>الفرع<select name="location_id" class="form-select"><option value="">كل الفروع</option>@foreach($locations as $place)<option value="{{ $place->id }}" @selected($location?->id === $place->id)>{{ $place->name }}</option>@endforeach</select></label>@endif
            <button class="btn btn-gold">عرض</button>
        </form>
        <div class="scs-sums">
            <div><small>رصيد أول الفترة {{ abs($statement['opening']) < 0.005 ? '' : ($statement['opening'] < 0 ? '(لنا)' : '(للقناة)') }}</small><strong>{{ $money($statement['opening']) }}</strong></div>
            <div><small>للقناة خلال الفترة</small><strong>{{ $money($statement['for_channel']) }}</strong></div>
            <div><small>لنا خلال الفترة</small><strong>{{ $money($statement['for_us']) }}</strong></div>
            <div class="is-main"><small>{{ $statement['closing'] < 0 ? 'الباقي لنا عند القناة' : 'الباقي علينا للقناة' }} آخر الفترة</small><strong>{{ $money($statement['closing']) }}</strong></div>
        </div>
        @include('admin.settings.sales-channels._movements', ['rows' => $statement['rows'], 'showBranch' => $locations->count() > 1 && ! $location,
            'opening' => $statement['opening'], 'closing' => $statement['closing'], 'forChannel' => $statement['for_channel'], 'forUs' => $statement['for_us']])
    </div>
</div>
<style>
.scs{margin-bottom:1.25rem;scroll-margin-top:80px}.scs-head,.scs-actions{display:flex;align-items:center;gap:.6rem;flex-wrap:wrap}.scs-head{justify-content:space-between}.scs-filter{display:flex;flex-wrap:wrap;gap:.75rem;align-items:end}.scs-filter label{display:grid;gap:.3rem;font-weight:700;font-size:.85rem}.scs-sums{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;margin:1rem 0}.scs-sums>div{padding:.9rem 1rem;border:1px solid var(--border);border-radius:12px}.scs-sums small{display:block;color:var(--text-muted)}.scs-sums strong{display:block;margin-top:.35rem;font-size:1.25rem}.scs-sums .is-main{border-color:var(--gold);background:var(--gold-ultra)}
</style>
