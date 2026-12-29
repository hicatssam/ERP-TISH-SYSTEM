{{-- What customers see under «جديد المنيو», and how to stop it. --}}
<details class="rm-new" id="rmNew" @if(str_contains((string) session('success'), 'جديد')) open @endif>
    <summary>
        <b>الأصناف الجديدة عند الزبون</b>
        <span>{{ ! $newShown ? 'متوقفة' : ($newItems->isEmpty() ? 'لا توجد أصناف جديدة الآن' : $newItems->count().' ظاهرة الآن') }}</span>
    </summary>
    <div class="rm-new-body">
        <p>كل صنف تضيفه إلى المنيو يظهر تحت «جديد المنيو» لمدة {{ \App\Models\RestaurantMenuItem::NEW_FOR_DAYS }} يومًا. الإيقاف يزيل الإعلان فقط، ويبقى الصنف في المنيو.</p>
        <form method="POST" action="{{ route('restaurant.menu.new-items') }}" class="rm-new-actions">
            @csrf
            <input type="hidden" name="location_id" value="{{ $location->id }}">
            @if($newShown)
                <button class="rm-btn rm-btn-light" name="do" value="hide">إيقاف القسم كله</button>
            @else
                <button class="rm-btn rm-btn-primary" name="do" value="show">تشغيل القسم</button>
            @endif
            @if($newItems->isNotEmpty())
                <button class="rm-btn rm-btn-danger-soft" name="do" value="end_all">إلغاء «جديد» عن الكل</button>
            @endif
        </form>
        @foreach($newItems as $item)
            <form method="POST" action="{{ route('restaurant.menu.new-items') }}" class="rm-new-item">
                @csrf
                <input type="hidden" name="location_id" value="{{ $location->id }}">
                <input type="hidden" name="item" value="{{ $item->id }}">
                <span><b>{{ $item->displayName() }}</b> <small>حتى {{ $item->new_until->timezone('Asia/Gaza')->format('d/m') }}</small></span>
                <button class="rm-btn rm-btn-light" name="do" value="end" aria-label="إلغاء جديد عن {{ $item->displayName() }}">إلغاء «جديد»</button>
            </form>
        @endforeach
    </div>
</details>
