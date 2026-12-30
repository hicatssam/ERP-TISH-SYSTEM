{{-- For the channel: what adds to its due. For us: what lowers it. --}}
@php
    $amount = fn ($value): string => '₪'.\App\Support\SmartNumber::format((float) $value, 2);
    $side = fn (float $value): string => abs($value) < 0.005 ? '₪0' : $amount(abs($value)).($value > 0 ? ' للقناة' : ' لنا');
    $links = ! ($plain ?? false);
@endphp
<div class="sc-table-wrap"><table class="{{ $links ? 'data-table' : 'print-table' }}">
    <thead><tr><th>التاريخ</th><th>البيان</th><th>الطلب / السند</th><th>رقمه عند القناة</th>@if($showBranch)<th>الفرع</th>@endif<th>للقناة</th><th>لنا</th><th>الرصيد</th></tr></thead>
    <tbody>
        @isset($opening)<tr><td>{{ $from }}</td><td colspan="{{ $showBranch ? 6 : 5 }}">رصيد أول الفترة</td><td><strong>{{ $side($opening) }}</strong></td></tr>@endisset
        @forelse($rows as $row)
            <tr>
                <td>{{ $row['date'] }}</td><td>{{ $row['label'] }}</td>
                <td>
                    @if($row['order'])@if($links && auth()->user()->can('orders.view'))<a href="{{ route('orders.show', $row['order']) }}">{{ $row['order']->order_number }}</a>@else{{ $row['order']->order_number }}@endif
                    @elseif($row['voucher'])@if($links && auth()->user()->can('accounting.books.view'))<a href="{{ route('accounting.books.vouchers.show', $row['voucher']) }}">{{ $row['voucher']->number }}</a>@else{{ $row['voucher']->number }}@endif
                    @else — @endif
                </td>
                <td><bdi>{{ $row['order']?->sales_channel_reference ?: '—' }}</bdi></td>
                @if($showBranch)<td>{{ $row['branch'] }}</td>@endif
                <td>{{ $row['amount'] > 0 ? $amount($row['amount']) : '' }}</td><td>{{ $row['amount'] < 0 ? $amount(-$row['amount']) : '' }}</td>
                <td><strong>{{ $side($row['balance']) }}</strong></td>
            </tr>
        @empty<tr><td colspan="{{ $showBranch ? 8 : 7 }}">لا توجد حركات.</td></tr>@endforelse
        @isset($closing)<tr><th colspan="{{ $showBranch ? 5 : 4 }}">مجموع الفترة والرصيد</th><th>{{ $amount($forChannel) }}</th><th>{{ $amount($forUs) }}</th><th>{{ $side($closing) }}</th></tr>@endisset
    </tbody>
</table></div>
