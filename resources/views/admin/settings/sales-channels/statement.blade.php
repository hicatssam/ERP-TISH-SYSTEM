@extends('layouts.app')
@section('title', 'كشف حساب '.$channel->name)
@section('content')
@php
    $money = fn ($amount): string => '₪'.\App\Support\SmartNumber::format(abs((float) $amount), 2);
    $query = array_filter(['salesChannel' => $channel, 'from' => $from, 'to' => $to, 'location_id' => $location?->id]);
@endphp
<div class="page-header scs-head"><div><h1 class="page-heading">كشف حساب {{ $channel->name }}</h1><p class="page-subheading">{{ $from }} — {{ $to }}</p></div>
    <div class="scs-actions">
        <a class="btn btn-gold" target="_blank" rel="noopener" href="{{ route('settings.sales-channels.statement', $query + ['format' => 'print']) }}">طباعة</a>
        <a class="btn btn-ghost" href="{{ route('settings.sales-channels.statement', $query + ['format' => 'pdf']) }}">PDF</a>
        <a class="btn btn-ghost" href="{{ route('settings.sales-channels.statement', $query + ['format' => 'xlsx']) }}">Excel</a>
        <a class="btn btn-ghost" href="{{ route('settings.sales-channels.show', $channel) }}">رجوع</a>
    </div></div>
@if($errors->any())<div class="scs-error" role="alert">{{ $errors->first() }}</div>@endif
<div class="card scs-gap"><div class="card-body"><form method="GET" class="scs-filter">
    <label>من<input type="date" name="from" class="form-input" value="{{ $from }}"></label>
    <label>إلى<input type="date" name="to" class="form-input" value="{{ $to }}"></label>
    @if($locations->count() > 1)<label>الفرع<select name="location_id" class="form-select"><option value="">كل الفروع</option>@foreach($locations as $place)<option value="{{ $place->id }}" @selected($location?->id === $place->id)>{{ $place->name }}</option>@endforeach</select></label>@endif
    <button class="btn btn-gold">عرض</button>
</form></div></div>
<div class="scs-sums scs-gap">
    <div class="card"><small>رصيد أول الفترة {{ $statement['opening'] < 0 ? '(لنا)' : '(للقناة)' }}</small><strong>{{ $money($statement['opening']) }}</strong></div>
    <div class="card"><small>للقناة خلال الفترة</small><strong>{{ $money($statement['for_channel']) }}</strong></div>
    <div class="card"><small>لنا خلال الفترة</small><strong>{{ $money($statement['for_us']) }}</strong></div>
    <div class="card is-main"><small>{{ $statement['closing'] < 0 ? 'الباقي لنا عند القناة' : 'الباقي علينا للقناة' }}</small><strong>{{ $money($statement['closing']) }}</strong></div>
</div>
<div class="card"><div class="card-body">
    @include('admin.settings.sales-channels._movements', ['rows' => $statement['rows'], 'showBranch' => $locations->count() > 1 && ! $location,
        'opening' => $statement['opening'], 'closing' => $statement['closing'], 'forChannel' => $statement['for_channel'], 'forUs' => $statement['for_us']])
</div></div>
<style>
.scs-head,.scs-actions{display:flex;align-items:center;gap:.6rem;flex-wrap:wrap}.scs-head{justify-content:space-between}.scs-gap{margin-bottom:1rem}.scs-filter{display:flex;flex-wrap:wrap;gap:.75rem;align-items:end}.scs-filter label{display:grid;gap:.3rem;font-weight:700;font-size:.85rem}.scs-sums{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem}.scs-sums .card{padding:1rem}.scs-sums small{display:block;color:var(--text-muted)}.scs-sums strong{display:block;margin-top:.35rem;font-size:1.25rem}.scs-sums .is-main{border-color:var(--gold);background:var(--gold-ultra)}.scs-error{padding:.8rem 1rem;margin-bottom:1rem;color:#b42318;background:#fef3f2;border:1px solid #fecdca;border-radius:12px}.sc-table-wrap{overflow:auto}
</style>
@endsection
