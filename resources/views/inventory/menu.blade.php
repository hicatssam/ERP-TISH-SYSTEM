@extends('layouts.app')
@section('title', 'خصم المنيو من المخزون')
@section('page-title', 'خصم المنيو من المخزون')

@push('styles')
<style>
.mn-table td:last-child{text-align:end}
.mn-table .mn-act{display:flex;flex-wrap:wrap;gap:6px;justify-content:flex-end}
.mn-table form{margin:0}
.mn-group>summary{padding:14px;cursor:pointer;font-weight:800}
.mn-group>h2{padding:14px;font-size:1rem}
@media (max-width:720px){
  .mn-table thead{display:none}
  .mn-table tr{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:4px 10px;align-items:center;padding:11px 12px;border-bottom:1px solid var(--border)}
  .mn-table tr:last-child{border-bottom:0}
  .iv .mn-table td{padding:0;border:0}
  .mn-table td:last-child,.mn-table .mn-cost{grid-column:1/-1}
  .mn-table .mn-cost:empty{display:none}
  .mn-table .mn-cost{order:1}.mn-table td:last-child{order:2}
  .mn-table td:last-child:empty{display:none}
  .mn-table .mn-act{justify-content:flex-start}
}
</style>
@endpush

@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ','), '0'), '.');
    $fix = $groups->get('fix', collect());
    $asIs = $groups->get('as_is', collect());
    $ready = $groups->get('ready', collect());
    $missed = $fix->sum('missed') + $ready->sum('missed');
    $user = auth()->user();
    $canChange = $user->can('restaurant_menu.manage');
    $canWrite = \App\Http\Controllers\Inventory\DishRecipeController::allows($user);
    $sections = array_filter([
        ['تحتاج تصليحاً', $fix, true],
        ['تُباع جاهزة وتُخصم من رصيدها', $asIs, false],
        ['تخصم مكوّناتها', $ready, false],
    ], fn (array $section): bool => $section[1]->isNotEmpty());
@endphp

@section('content')
@include('inventory.partials.ui', ['ivLocationId' => $location->id])
<div class="iv">
    <div class="iv-head">
        <div><h1>خصم المنيو من المخزون</h1>
            <p>الصنف الذي لا وصفة له يُباع كالمعتاد، لكن خبزه ولحمه لا يُخصمان من المخزون.@if($costs) التكلفة من الوصفة بأسعار اليوم، والنسبة هي حصة المواد من سعر البيع.@endif</p></div>
        @if($locations->count() > 1)
            <select class="form-select" style="width:auto" aria-label="الموقع" onchange="location.href='{{ route('inventory.menu') }}?location_id='+this.value">
                @foreach($locations as $option)<option value="{{ $option->id }}" @selected($option->id === $location->id)>{{ $option->name }}</option>@endforeach
            </select>
        @endif
    </div>

    <div class="iv-stats">
        <div class="iv-stat"><strong class="{{ $fix->isEmpty() ? 'iv-good' : 'iv-bad' }}">{{ $fix->count() }}</strong><span>تحتاج تصليحاً</span></div>
        <div class="iv-stat"><strong class="iv-good">{{ $ready->count() }}</strong><span>تخصم مكوّناتها</span></div>
        <div class="iv-stat"><strong>{{ $asIs->count() }}</strong><span>تُباع جاهزة</span></div>
        <div class="iv-stat"><strong class="{{ $missed > 0 ? 'iv-warn' : '' }}">{{ $fmt($missed) }}</strong><span>بيعت بلا خصم مكوّنات، آخر {{ $days }} يوماً</span></div>
    </div>

    @if($sections === [])
        <div class="iv-panel iv-empty"><strong>لا توجد أصناف في منيو هذا الفرع</strong></div>
    @endif
    @foreach($sections as [$title, $rows, $open])
        <details class="iv-panel mn-group" @if($open || $fix->isEmpty()) open @endif>
            <summary>{{ $title }} <span class="iv-muted">({{ $rows->count() }})</span></summary>
            <table class="iv-table mn-table">
                <thead><tr><th>الصنف</th>@if($costs)<th>تكلفته وسعره</th>@endif<th>بيع آخر {{ $days }} يوماً</th><th></th></tr></thead>
                <tbody>
                @foreach($rows as $row)
                    <tr data-menu="{{ $row['product_id'] }}">
                        <td><strong>{{ $row['name'] }}</strong>
                            @if($row['reason'])<div class="iv-muted">{{ $row['reason'] }}</div>@endif</td>
                        @if($costs)<td class="mn-cost">@foreach($row['costs'] as $line)
                            <div>@if($line['size']){{ $line['size'] }}: @endif
                                @if($line['cost'] === null)<span class="iv-warn">تكلفته ناقصة</span> <span class="iv-muted">بلا سعر: {{ implode('، ', array_slice($line['missing'], 0, 3)) }}{{ count($line['missing']) > 3 ? '…' : '' }}</span>
                                @else<span class="iv-num">₪{{ $fmt($line['cost']) }}</span> من <span class="iv-num">₪{{ $fmt($line['price']) }}</span>
                                    @if($line['share'] !== null)<b class="iv-num {{ $line['share'] > 40 ? 'iv-bad' : ($line['share'] > 33 ? 'iv-warn' : 'iv-good') }}">{{ $line['share'] }}%</b>@endif
                                @endif</div>@endforeach</td>@endif
                        <td><span class="iv-num">{{ $fmt($row['sold']) }}</span>
                            @if($row['missed'] > 0)<div class="iv-muted iv-warn">منها <span class="iv-num">{{ $fmt($row['missed']) }}</span> بلا خصم</div>@endif</td>
                        <td><div class="mn-act">
                            @if($row['state'] === 'fix')
                                @if($row['can_switch'])
                                    @if($canChange)@include('inventory.partials.menu-mode', ['mode' => 'auto', 'label' => 'اخصم من الوصفة', 'look' => 'btn-gold'])@endif
                                @elseif($canWrite)<a class="btn btn-gold btn-sm" href="{{ route('inventory.menu.recipe', $row['id']) }}">{{ $row['recipe_id'] ? 'كمّل الوصفة' : 'اكتب وصفته' }}</a>
                                @elseif($row['recipe_id'])
                                    @can('recipes.view')<a class="btn btn-gold btn-sm" href="{{ route('production.recipes.show', $row['recipe_id']) }}">افتح الوصفة</a>@endcan
                                @else
                                    @can('recipes.create')<a class="btn btn-gold btn-sm" href="{{ route('production.recipes.create', ['product_id' => $row['product_id']]) }}">أضف وصفة</a>@endcan
                                @endif
                                @if($canChange && ! $row['can_switch'])@include('inventory.partials.menu-mode', ['mode' => 'product', 'label' => 'يُباع جاهزاً', 'look' => 'btn-outline'])@endif
                            @elseif($row['state'] === 'as_is')
                                @if($canChange)@include('inventory.partials.menu-mode', ['mode' => 'auto', 'label' => 'نحضّره بوصفة', 'look' => 'btn-ghost'])@endif
                            @elseif($canWrite)<a class="btn btn-ghost btn-sm" href="{{ route('inventory.menu.recipe', $row['id']) }}">الوصفة</a>
                            @else
                                @can('recipes.view')<a class="btn btn-ghost btn-sm" href="{{ route('production.recipes.show', $row['recipe_id']) }}">الوصفة</a>@endcan
                            @endif
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </details>
    @endforeach
</div>
@endsection
