@extends('layouts.app')
@section('title', 'آراء الزبائن')
@section('page-title', 'آراء الزبائن')

@section('content')
@php
    $link = fn (array $with) => route('restaurant.menu.feedback.index', $with + ['location_id' => $location->id, 'days' => $days, 'show' => $only]);
    $most = max(1, ...array_values($report['stars']));
@endphp
<div class="of-page">
    <div class="of-head">
        <nav class="of-tabs" aria-label="الفترة">
            @foreach([7 => 'آخر 7 أيام', 30 => 'آخر 30 يومًا', 90 => 'آخر 90 يومًا'] as $value => $label)
                <a href="{{ $link(['days' => $value]) }}" @class(['on' => $days === $value]) @if($days === $value) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <form method="POST" action="{{ route('restaurant.menu.feedback.update') }}" class="of-ask">
            @csrf
            <input type="hidden" name="location_id" value="{{ $location->id }}">
            <input type="hidden" name="asks" value="{{ $asks ? 0 : 1 }}">
            <span>سؤال الزبون بإشعار بعد ساعة من استلام الطلب: <strong>{{ $asks ? 'مفعّل' : 'متوقف' }}</strong></span>
            <button class="of-btn">{{ $asks ? 'إيقاف' : 'تفعيل' }}</button>
        </form>
    </div>

    @if(session('success'))<p class="of-done" role="status">{{ session('success') }}</p>@endif

    @if($report['count'] === 0)
        <div class="of-card">لا توجد آراء في هذه الفترة. يظهر سؤال «كيف كان طلبك؟» للزبون في صفحة تتبع الطلب بعد استلامه.</div>
    @else
        <div class="of-grid">
            <section class="of-card">
                <h3>التقييم</h3>
                <p class="of-big">{{ number_format($report['average'], 1) }} <small>من 5</small></p>
                <p>{{ $report['count'] }} رأي، منها {{ $report['complaints'] }} بتقييم 3 أو أقل</p>
                @foreach($report['stars'] as $star => $count)
                    <div class="of-bar"><span>{{ $star }} ★</span><i><b style="width:{{ round($count / $most * 100) }}%"></b></i><span>{{ $count }}</span></div>
                @endforeach
            </section>
            <section class="of-card">
                <h3>أسباب الشكوى</h3>
                @forelse($report['reasons'] as $reason)
                    <div class="of-row"><span>{{ $reason['label'] }}</span><strong>{{ $reason['count'] }}</strong></div>
                @empty
                    <p>لم يحدد أحد سببًا.</p>
                @endforelse
            </section>
            <section class="of-card">
                <h3>أصناف في طلبات عليها شكوى</h3>
                @forelse($report['dishes'] as $dish)
                    <div class="of-row"><span>{{ $dish->name }}</span><strong>{{ $dish->complaints }} <small>من {{ $dish->orders }}</small></strong></div>
                @empty
                    <p>لا توجد.</p>
                @endforelse
                <small>التقييم على الطلب كله، فالصنف المتكرر هو الأولى بالفحص.</small>
            </section>
        </div>

        <nav class="of-tabs" aria-label="عرض">
            <a href="{{ $link(['show' => 'all']) }}" @class(['on' => $only === 'all'])>كل الآراء</a>
            <a href="{{ $link(['show' => 'complaints']) }}" @class(['on' => $only === 'complaints'])>الشكاوى فقط</a>
        </nav>

        @forelse($opinions as $opinion)
            <article class="of-card of-opinion">
                <div>
                    <span @class(['of-stars', 'low' => $opinion->rating <= 3]) aria-label="{{ $opinion->rating }} من 5">{{ str_repeat('★', $opinion->rating) }}<em>{{ str_repeat('★', 5 - $opinion->rating) }}</em></span>
                    @foreach(\App\Services\Restaurant\OrderFeedback::reasonLabels($opinion->reasons) as $label)<span class="of-chip">{{ $label }}</span>@endforeach
                </div>
                @if($opinion->note)<p class="of-note">{{ $opinion->note }}</p>@endif
                <small>
                    @can('orders.view')<a href="{{ route('orders.show', $opinion->order_id) }}">{{ $opinion->order?->order_number }}</a>@else{{ $opinion->order?->order_number }}@endcan
                    · {{ $opinion->created_at->timezone('Asia/Gaza')->format('d/m H:i') }}
                    @if($opinion->order?->customer) · {{ $opinion->order->customer->name }}
                        @if($opinion->order->customer->phone) · <a href="tel:{{ $opinion->order->customer->phone }}" dir="ltr">{{ $opinion->order->customer->phone }}</a>@endif
                    @endif
                    · {{ $opinion->order?->items->pluck('product_name')->unique()->implode('، ') }}
                </small>
            </article>
        @empty
            <div class="of-card">لا توجد شكاوى في هذه الفترة.</div>
        @endforelse
        {{ $opinions->links() }}
    @endif
</div>

<style>
.of-page{max-width:1200px;margin:auto;display:grid;gap:16px}
.of-page h3{margin:0 0 12px;font-size:17px}
.of-page p{margin:0 0 10px}
.of-head{display:flex;flex-wrap:wrap;gap:12px;justify-content:space-between;align-items:center}
.of-card{background:var(--theme-card-bg,transparent);border:1px solid #8883;border-radius:14px;padding:18px}
.of-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px}
.of-tabs{display:flex;flex-wrap:wrap;gap:8px}
.of-tabs a{padding:10px 16px;border:1px solid #8884;border-radius:10px;text-decoration:none;color:inherit}
.of-tabs a.on{background:#a3261d;border-color:#a3261d;color:#fff}
.of-ask{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
.of-btn{min-height:42px;padding:8px 18px;border:0;border-radius:9px;background:#a3261d;color:#fff;font:inherit;cursor:pointer}
.of-done{padding:12px 16px;border-radius:10px;background:#e3f4e9;color:#17683b}
.of-big{font-size:40px;font-weight:800;line-height:1.1}
.of-big small{font-size:15px;font-weight:400}
.of-bar{display:grid;grid-template-columns:36px 1fr 32px;gap:8px;align-items:center;margin-top:6px;font-variant-numeric:tabular-nums}
.of-bar i{height:10px;border-radius:6px;background:#8882;overflow:hidden}
.of-bar b{display:block;height:100%;border-radius:6px;background:#a3261d}
.of-row{display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-bottom:1px solid #8882}
.of-row small{font-weight:400;opacity:.75}
.of-opinion small{line-height:1.9;overflow-wrap:anywhere}
.of-note{margin:8px 0!important;font-size:16px;overflow-wrap:anywhere}
.of-stars{color:#b9770a;font-size:20px;letter-spacing:2px;margin-inline-end:8px}
.of-stars.low{color:#a3261d}
.of-stars em{color:#8884;font-style:normal}
.of-chip{display:inline-block;padding:4px 12px;border:1px solid #a3261d66;border-radius:16px;font-size:13px;margin-inline-end:4px}
</style>
@endsection
