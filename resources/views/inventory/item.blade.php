{{-- One material, opened beside the stock list. --}}
@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ','), '0'), '.');
    $step = $row['whole'] ? '1' : '0.001';
    $aside = array_filter(['محجوز لطلبات' => $row['reserved'], 'باعه الكاشير ولم يُخصم بعد' => $row['pending'], 'منتهي الصلاحية' => $row['expired'],
        'بلا تاريخ صلاحية' => $row['undated'], 'تالف' => $row['damaged'], 'في الطريق' => $row['in_transit']]);
@endphp
<style>
.iv-card{display:grid;gap:14px;padding:18px}
.iv-card header{display:flex;gap:12px;align-items:center}
.iv-card header>div{flex:1;min-width:0}
.iv-card header h2{font-size:1.12rem;font-weight:800}
.iv-close{width:44px;height:44px;border:0;border-radius:12px;background:rgba(128,128,128,.12);color:inherit;font-size:1.4rem;cursor:pointer}
.iv-big{display:flex;align-items:baseline;gap:8px}
.iv-big strong{font-size:2.3rem;line-height:1.1;font-weight:850}
.iv-facts{display:grid;grid-template-columns:1fr 1fr;gap:1px;border:1px solid var(--border);border-radius:12px;background:var(--border);overflow:hidden}
.iv-facts div{display:grid;gap:2px;padding:9px 12px;background:var(--surface)}
.iv-facts span{font-size:.76rem;color:var(--text-muted)}
.iv-pick{display:grid;grid-auto-flow:column;grid-auto-columns:1fr;gap:6px}
.iv-pick button{min-height:46px;border:1px solid var(--border);border-radius:12px;background:var(--surface);color:inherit;font:inherit;font-weight:700;cursor:pointer}
.iv-pick button[aria-pressed=true]{border-color:var(--iv-main);background:rgba(138,21,56,.08);color:var(--iv-main)}
.iv-pane{display:grid;gap:10px;padding:14px;border:1px solid var(--border);border-radius:12px}
.iv-pane label{display:grid;gap:4px;font-size:.85rem}
.iv-pane .form-input{min-height:46px;width:100%}
.iv-reasons{display:grid;grid-template-columns:1fr 1fr;gap:6px;margin:0;padding:0;border:0}
.iv-reasons label{display:flex;gap:8px;align-items:center;min-height:44px;padding:0 12px;border:1px solid var(--border);border-radius:10px}
.iv-reasons label:has(:checked){border-color:var(--iv-main);background:rgba(138,21,56,.06)}
.iv-log{display:grid;margin:0;padding:0;list-style:none}
.iv-log li{display:grid;grid-template-columns:1fr auto;gap:0 10px;padding:9px 0;border-bottom:1px solid var(--border);font-size:.88rem}
.iv-log li:last-child{border:0}
.iv-log small{color:var(--text-muted);font-size:.76rem}
.iv-log li>*:nth-child(even){text-align:end}
</style>
<div class="iv-card">
    <header>
        @if($row['image'])<img class="iv-pic" src="{{ $row['image'] }}" alt="">@else<span class="iv-pic" aria-hidden="true">{{ mb_substr($row['name'], 0, 1) }}</span>@endif
        <div><h2>{{ $row['name'] }}</h2><span class="iv-muted">{{ $row['category'] }} · {{ $location->name }}</span></div>
        <button type="button" class="iv-close" data-close aria-label="إغلاق">×</button>
    </header>
    <div class="alert alert-success" role="status" data-done hidden></div>

    <div>
        <div class="iv-big {{ $row['available'] <= 0 ? 'iv-bad' : ($row['state'] === 'low' ? 'iv-warn' : 'iv-good') }}"><strong class="iv-num">{{ $fmt($row['available']) }}</strong> {{ $row['unit'] }}</div>
        @if($inPacks = \App\Support\StockUnit::inPacks((float) $row['available'], $pack, $row['unit']))<p class="iv-muted">{{ $inPacks }}</p>@endif
        @if($aside || abs($row['on_hand'] - $row['available']) > 0.0005)
            <p class="iv-muted">في النظام <span class="iv-num">{{ $fmt($row['on_hand']) }}</span>@foreach($aside as $label => $quantity) · {{ $label }} <span class="iv-num">{{ $fmt($quantity) }}</span>@endforeach</p>
        @endif
        @if($row['batch_mismatch'])<p class="iv-bad">تواريخ الصلاحية المسجلة لا تطابق الرصيد. <a href="{{ route('inventory.entry') }}">اجرد المادة</a> ليضبطها النظام.</p>@endif
    </div>

    <div class="iv-facts">
        <div><span>يكفي</span><strong>{{ $row['days_left'] === null ? 'لا يوجد استهلاك كافٍ للحساب' : ($row['available'] <= 0 ? 'نفد' : \App\Services\Inventory\TishCurrentStockService::daysLabel($row['days_left'])) }}</strong></div>
        <div><span>الاستهلاك اليومي</span><strong>@if($row['daily'] > 0)<span class="iv-num" style="font-size:inherit;color:inherit">{{ $fmt(round($row['daily'], $row['daily'] < 1 ? 3 : 1)) }}</span> {{ $row['unit'] }}@else — @endif</strong></div>
        <div><span>تكلفة الوحدة</span><strong>{{ $row['cost'] > 0 ? '₪'.$fmt($row['cost']) : 'غير مسجلة' }}</strong></div>
        <div><span>حد التنبيه</span><strong>{{ $row['minimum'] > 0 ? $fmt($row['minimum']).' '.$row['unit'] : 'غير محدد' }}</strong></div>
    </div>

    @if($can['set_up'])
        <p class="iv-row iv-muted" style="justify-content:space-between">{{ $pack ? "ال{$pack['name']} فيها ".$fmt($pack['size'])." {$row['unit']}." : "تُعدّ بال{$row['unit']}." }}
            <button type="button" class="iv-nodate" data-pack-edit data-id="{{ $row['product_id'] }}" data-name="{{ $row['name'] }}" data-unit="{{ $row['unit'] }}" data-code="{{ $pack['code'] ?? '' }}" data-size="{{ $pack['size'] ?? '' }}">{{ $pack ? 'تعديل العبوة' : 'عدّ بالكرتونة' }}</button></p>
        <p class="iv-row iv-muted" style="justify-content:space-between">{{ $tracksExpiry ? 'يُطلب تاريخ انتهائها عند الجرد والاستلام.' : 'لا يُطلب تاريخ انتهائها.' }}
            <button type="button" class="iv-nodate" data-dated="{{ $tracksExpiry ? 0 : 1 }}" data-id="{{ $row['product_id'] }}" data-name="{{ $row['name'] }}">{{ $tracksExpiry ? 'بلا تاريخ انتهاء' : 'لها تاريخ انتهاء' }}</button></p>
    @endif

    @if($can['count'] || $can['write_off'] || $can['minimum'])
        <div class="iv-pick">
            @if($can['count'])<button type="button" data-show="count" aria-pressed="false">جرد</button>@endif
            @if($can['write_off'])<button type="button" data-show="off" aria-pressed="false">هدر / تلف</button>@endif
            @if($can['minimum'])<button type="button" data-show="minimum" aria-pressed="false">حد التنبيه</button>@endif
        </div>
    @endif

    @if($can['count'])
        <form class="iv-pane" data-pane="count" data-count hidden method="POST" action="{{ route('inventory.entry.store') }}" data-confirm-bypass="1"
              data-quantity="{{ $row['on_hand'] }}" data-pending="{{ $row['pending'] }}" data-cost="{{ $row['cost'] }}" data-pack="{{ $pack['size'] ?? 0 }}" data-unit="{{ $row['unit'] }}">
            <input type="hidden" name="location_id" value="{{ $location->id }}"><input type="hidden" name="product_id" value="{{ $row['product_id'] }}">
            @if($pack)<label>كم {{ $pack['name'] }} على الرف الآن؟ (فيها {{ $fmt($pack['size']) }} {{ $row['unit'] }})
                <input class="form-input" name="packs" type="number" min="0" step="any" inputmode="decimal"></label>@endif
            <label>{{ $pack ? "وكم {$row['unit']} زيادة خارج ال{$pack['name']}؟ (إن وجد)" : "كم الموجود على الرف الآن؟ ({$row['unit']})" }}
                <input class="form-input" name="actual_quantity" type="number" min="0" step="{{ $step }}" inputmode="decimal" @required(! $pack)></label>
            <strong data-difference aria-live="polite"></strong>
            <label data-when-more="cost" hidden>تكلفة الوحدة ₪ (اختياري)<input class="form-input" name="unit_cost" type="number" min="0" step="0.0001" inputmode="decimal" value="{{ $row['cost'] > 0 ? $row['cost'] : '' }}"></label>
            @if($tracksExpiry)<label data-when-more="expiry" hidden>تاريخ انتهاء الكمية الزائدة<input class="form-input" name="expiry_date" type="date" min="{{ now()->addDay()->toDateString() }}"></label>@endif
            <p class="iv-bad" role="alert" data-error></p>
            <button class="btn btn-gold" type="submit">حفظ الجرد</button>
        </form>
    @endif
    @if($can['write_off'])
        <form class="iv-pane" data-pane="off" hidden method="POST" action="{{ route('inventory.adjust') }}" data-confirm-bypass="1">
            <input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <input type="hidden" name="location_id" value="{{ $location->id }}"><input type="hidden" name="product_id" value="{{ $row['product_id'] }}">
            <label>الكمية التي ستخرج ({{ $row['unit'] }})
                <input class="form-input" name="quantity" type="number" min="{{ $step }}" max="{{ $row['on_hand'] }}" step="{{ $step }}" inputmode="decimal" required></label>
            <fieldset class="iv-reasons">
                @foreach(\App\Services\Inventory\StockEntryService::WRITE_OFF_REASONS as $reason)
                    <label><input type="radio" name="reason" value="{{ $reason->value }}" @checked($loop->first)> {{ $reason->label() }}</label>
                @endforeach
            </fieldset>
            <input class="form-input" name="note" maxlength="255" placeholder="ملاحظة (اختياري)" aria-label="ملاحظة">
            <p class="iv-bad" role="alert" data-error></p>
            <button class="btn btn-gold" type="submit">إخراج الكمية</button>
        </form>
    @endif
    @if($can['minimum'])
        <form class="iv-pane" data-pane="minimum" hidden method="POST" action="{{ route('inventory.item.minimum', $row['product_id']) }}" data-confirm-bypass="1">
            <input type="hidden" name="location_id" value="{{ $location->id }}">
            <label>نبّهني عندما يبقى ({{ $row['unit'] }})
                <input class="form-input" name="minimum" type="number" min="0" step="0.001" inputmode="decimal" value="{{ $row['minimum'] > 0 ? $row['minimum'] : '' }}" required></label>
            @if($row['daily'] > 0)<span class="iv-muted">استهلاك 3 أيام يساوي <span class="iv-num">{{ $fmt(round($row['daily'] * 3, 1)) }}</span> {{ $row['unit'] }}</span>@endif
            <p class="iv-bad" role="alert" data-error></p>
            <button class="btn btn-gold" type="submit">حفظ الحد</button>
        </form>
    @endif

    @if($batches->isNotEmpty())
        <section><h3 class="iv-muted">الدفعات</h3>
            <ul class="iv-log">
                @foreach($batches as $batch)
                    <li><span>{{ $batch->expiry_date ? 'ينتهي '.\Illuminate\Support\Carbon::parse($batch->expiry_date)->format('d/m/Y') : 'بلا تاريخ صلاحية' }}</span>
                        <strong class="iv-num">{{ $fmt($batch->available_quantity) }}</strong><small>{{ $batch->batch_number }}</small>
                        <small class="iv-bad">{{ $batch->expiry_date && \Illuminate\Support\Carbon::parse($batch->expiry_date)->toDateString() < today()->toDateString() ? 'منتهية' : '' }}</small></li>
                @endforeach
            </ul></section>
    @endif

    @if($prices->isNotEmpty())
        <section><h3 class="iv-muted">أسعار الشراء</h3>
            <ul class="iv-log">
                @foreach($prices as $index => $purchase)
                    @php $percent = isset($prices[$index + 1]) ? \App\Services\Procurement\PurchasePriceService::percent($prices[$index + 1]['price'], $purchase['price']) : 0.0; @endphp
                    <li><span>{{ $purchase['supplier'] }}</span>
                        <strong class="iv-num">₪{{ \App\Services\Procurement\PurchasePriceService::money($purchase['price']) }}</strong>
                        <small>{{ $purchase['day'] }}{{ $purchase['package'] ? " · {$purchase['package']} ₪".$fmt($purchase['paid']) : '' }}</small>
                        <small class="{{ $percent > 0 ? 'iv-bad' : 'iv-good' }}">@if(abs($percent) >= 0.1)<span class="iv-num">{{ $percent > 0 ? '+' : '' }}{{ $percent }}%</span>@endif</small></li>
                @endforeach
            </ul></section>
    @endif

    <section><h3 class="iv-muted">آخر الحركات</h3>
        @if($movements->isEmpty())<p class="iv-muted">لا توجد حركات بعد.</p>@else
            <ul class="iv-log">
                @foreach($movements as $movement)
                    @php $in = $movement->isIncrease(); @endphp
                    <li><span>{{ $movement->reason?->label() }}</span><strong class="iv-num {{ $in ? 'iv-good' : 'iv-bad' }}">{{ $in ? '+' : '-' }}{{ $fmt($movement->quantity) }}</strong>
                        <small>{{ \App\Support\TishDisplayTime::format($movement->created_at, 'd/m H:i') }}{{ $movement->creator ? ' · '.$movement->creator->display_name : '' }}</small>
                        <small>بقي <span class="iv-num">{{ $fmt($movement->balance_after) }}</span></small></li>
                @endforeach
            </ul>
            <a class="btn btn-ghost" href="{{ route('inventory.movements', ['product_id' => $row['product_id'], 'location_id' => $location->id]) }}">كل الحركات</a>
        @endif
    </section>
</div>
