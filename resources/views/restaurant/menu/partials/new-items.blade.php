{{-- What customers see under «نزل جديد», and how to stop it. --}}
<details class="rm-new" id="rmNew" @if(str_contains((string) session('success'), 'جديد')) open @endif>
    <summary>
        <b>الأصناف الجديدة عند الزبون</b>
        <span>{{ ! $newShown ? 'متوقفة' : ($newItems->isEmpty() ? 'ما في أصناف جديدة هلا' : $newItems->count().' ظاهرة هلا') }}</span>
    </summary>
    <div class="rm-new-body">
        <p>كل صنف تضيفه للمنيو بيظهر تحت «نزل جديد» لمدة {{ \App\Models\RestaurantMenuItem::NEW_FOR_DAYS }} يوم. الإيقاف بيشيل الإعلان بس، والصنف بيضل في المنيو.</p>
        <form method="POST" action="{{ route('restaurant.menu.new-items') }}" class="rm-new-actions">
            @csrf
            <input type="hidden" name="location_id" value="{{ $location->id }}">
            @if($newShown)
                <button class="rm-btn rm-btn-light" name="do" value="hide">أوقف القسم كله</button>
            @else
                <button class="rm-btn rm-btn-primary" name="do" value="show">شغّل القسم</button>
            @endif
            @if($newItems->isNotEmpty())
                <button class="rm-btn rm-btn-danger-soft" name="do" value="end_all">الغِ «جديد» عن الكل</button>
            @endif
        </form>
        @foreach($newItems as $item)
            <form method="POST" action="{{ route('restaurant.menu.new-items') }}" class="rm-new-item">
                @csrf
                <input type="hidden" name="location_id" value="{{ $location->id }}">
                <input type="hidden" name="item" value="{{ $item->id }}">
                <span><b>{{ $item->displayName() }}</b> <small>حتى {{ $item->new_until->timezone('Asia/Gaza')->format('d/m') }}</small></span>
                <button class="rm-btn rm-btn-light" name="do" value="end" aria-label="الغِ جديد عن {{ $item->displayName() }}">الغِ «جديد»</button>
            </form>
        @endforeach
    </div>
</details>
