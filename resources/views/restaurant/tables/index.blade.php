@extends('layouts.app')

@section('title', 'الصالة والطاولات')

@section('content')
<div class="page-actions">
    <div>
        <div class="page-actions-title">الصالة والطاولات</div>
        <div style="margin-top:.25rem;color:var(--text-muted);font-size:.78rem">
            {{ $location->name }} — المناطق والطاولات والجلسات المفتوحة
        </div>
    </div>

    <div class="action-btns">
        @can('restaurant_pos.use')
            <a href="{{ route('restaurant.pos.index', ['location_id' => $location->id]) }}" class="btn btn-gold">
                نقطة البيع
            </a>
        @endcan
        <a href="{{ route('restaurant.dashboard', ['location_id' => $location->id]) }}" class="btn btn-ghost">اللوحة</a>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger" style="margin-bottom:1rem">
        <strong>تعذر تنفيذ العملية:</strong>
        <ul style="margin:.5rem 0 0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if($locations->count() > 1)
<div class="filter-row" style="margin-bottom:1rem">
    <form method="GET" class="filter-grid">
        <div class="filter-group">
            <label class="filter-label">الفرع</label>
            <select name="location_id" class="form-select" onchange="this.form.submit()">
                @foreach($locations as $branch)
                    <option value="{{ $branch->id }}" @selected((int) $branch->id === (int) $location->id)>
                        {{ $branch->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </form>
</div>
@endif

@php
    $sections = $areas->map(fn($area) => [
        'title' => $area->name,
        'tables' => $area->tables,
    ]);

    if($unassignedTables->isNotEmpty()) {
        $sections->push([
            'title' => 'بدون منطقة',
            'tables' => $unassignedTables,
        ]);
    }
@endphp

@php

    // TISH-TABLE-ARCHIVE-V40.3.1

    $allTables = $sections->flatMap(
        fn($section) => $section['tables']
    );

    $activeTablesV4031 = $allTables->filter(
        fn($table) => $table->is_active
    );

    $archivedTablesV4031 = $allTables->filter(
        fn($table) => !$table->is_active
    );

    $occupiedCount = $activeTablesV4031->filter(
        fn($table) => $table->activeSession !== null
    )->count();

    $disabledCount = $archivedTablesV4031->count();

    $freeCount = $activeTablesV4031->count()
        - $occupiedCount;

    $sections = $sections->map(function($section) {

        $section['tables'] = $section['tables']
            ->filter(fn($table) => $table->is_active)
            ->sortBy([
                ['sort_order','asc'],
                ['id','asc'],
            ])
            ->values();

        return $section;

    })->filter(
        fn($section) => $section['tables']->isNotEmpty()
    )->values();

    if ($archivedTablesV4031->isNotEmpty()) {

        $sections->push([
            'title'=>'الطاولات القديمة والمعطلة',
            'tables'=>$archivedTablesV4031->values(),
            'archive_v4031'=>true,
        ]);
    }

@endphp

<div class="table-live-summary" aria-label="ملخص حالة الطاولات">
    <div class="table-live-stat total"><span>الطاولات التشغيلية</span><strong id="t4031-active-count">{{ $activeTablesV4031->count() }}</strong><small>طاولة</small></div>
    <div class="table-live-stat occupied"><span>مشغولة الآن</span><strong id="occupied-count">{{ $occupiedCount }}</strong><small>قيد الخدمة</small></div>
    <div class="table-live-stat free"><span>متاحة الآن</span><strong id="free-count">{{ $freeCount }}</strong><small>جاهزة للاستقبال</small></div>
    <div class="table-live-stat disabled"><span>معطلة</span><strong id="disabled-count">{{ $disabledCount }}</strong><small>خارج الخدمة</small></div>
    <div class="table-live-connection"><i></i><span>تحديث مباشر كل 10 ثوانٍ</span></div>
</div>

@can('restaurant_tables.open_session')
<details class="dining-group-create">
    <summary>+ فتح زيارة لمجموعة طاولات (فاتورة تجميعية)</summary>
    <form method="POST" action="{{ route('restaurant.tables.groups.store') }}">
        @csrf
        <input type="hidden" name="location_id" value="{{ $location->id }}">
        <label>اسم المجموعة أو المؤسسة
            <input type="text" name="name" maxlength="150" required placeholder="مثال: مؤسسة ABC">
        </label>
        <label>عدد الضيوف
            <input type="number" name="guest_count" min="2" max="500" value="6" required>
        </label>
        <fieldset><legend>اختر طاولتين أو أكثر (المتاحة فقط)</legend>
            <div class="dining-group-table-choices">
                @foreach($allTables->filter(fn ($t) => $t->is_active && $t->activeSession === null) as $freeTable)
                    <label><input type="checkbox" name="table_ids[]" value="{{ $freeTable->id }}"> {{ $freeTable->displayName() }}</label>
                @endforeach
            </div>
        </fieldset>
        <label>ملاحظات الحجز <textarea name="notes" rows="2" maxlength="1000"></textarea></label>
        <button type="submit" class="btn btn-gold">فتح المجموعة وحجز الطاولات</button>
        <p>تنشأ جلسة مستقلة لكل طاولة مرتبطة بزيارة واحدة، مع كشف حساب تجميعي دون تعديل الفواتير القديمة.</p>
    </form>
</details>
<style>
.dining-group-create{margin:18px 0;padding:16px;border:1px solid var(--border,#e0d0c5);border-radius:13px;background:var(--surface,#fff)}
.dining-group-create summary{cursor:pointer;font-weight:900;font-size:1rem}
.dining-group-create form{display:grid;gap:12px;margin-top:14px}
.dining-group-create label{display:grid;gap:5px;font-weight:700}
.dining-group-create input[type=text],.dining-group-create input[type=number],.dining-group-create textarea{max-width:100%;width:100%;padding:10px;border:1px solid var(--border,#d9ccc3);border-radius:7px;background:var(--surface,#fff)}
.dining-group-table-choices{display:flex;flex-wrap:wrap;gap:9px}
.dining-group-table-choices label{display:flex;flex-direction:row;gap:7px;align-items:center;border:1px solid var(--border,#d9ccc3);border-radius:8px;padding:8px 12px}
.dining-group-create fieldset{border:1px solid var(--border,#d9ccc3);border-radius:8px;min-width:0}
</style>
@endcan

@can('restaurant_tables.manage')
<details class="table-management" @if($errors->any()) open @endif>
    <summary>
        <span>
            <strong>إدارة المناطق والطاولات</strong>
            <small>إضافة منطقة أو تجهيز طاولة جديدة</small>
        </span>
        <span class="management-toggle">فتح الإعدادات</span>
    </summary>

    <div class="restaurant-config-grid">
        <form method="POST" action="{{ route('restaurant.tables.areas.store') }}" class="management-form">
            @csrf
            <input type="hidden" name="location_id" value="{{ $location->id }}">
            <div class="management-form-title">إضافة منطقة</div>
            <div class="compact-form-grid area-form-grid">
                <div class="form-group">
                    <label class="form-label">اسم المنطقة *</label>
                    <input type="text" name="name" class="form-input" placeholder="مثال: الصالة الرئيسية" required>
                </div>
                <div class="form-group">
                    <label class="form-label">الكود</label>
                    <input type="text" name="code" class="form-input" placeholder="مثال: رئيسية">
                </div>
                <button class="btn btn-gold" type="submit">حفظ المنطقة</button>
            </div>
        </form>

        <form method="POST" action="{{ route('restaurant.tables.store') }}" class="management-form">
            @csrf
            <input type="hidden" name="location_id" value="{{ $location->id }}">
            <div class="management-form-title">إضافة طاولة</div>
            <div class="compact-form-grid table-create-grid">
                <div class="form-group">
                    <label class="form-label">كود الطاولة *</label>
                    <input type="text" name="code" class="form-input" placeholder="مثال: ط-01" required>
                </div>
                <div class="form-group">
                    <label class="form-label">اسم الطاولة</label>
                    <input type="text" name="name" class="form-input" placeholder="مثال: طاولة العائلة">
                </div>
                <div class="form-group">
                    <label class="form-label">المنطقة</label>
                    <select name="area_id" class="form-select">
                        <option value="">بدون منطقة</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}">{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">عدد المقاعد *</label>
                    <input type="number" min="1" max="100" name="capacity" class="form-input" value="4" required>
                </div>
                <button class="btn btn-gold" type="submit">حفظ الطاولة</button>
            </div>
        </form>
    </div>
</details>
@endcan

@forelse($sections as $section)

    @if($section['archive_v4031'] ?? false)

        <details class="t4031-archived-tables">

            <summary>
                الطاولات القديمة والمعطلة
                ({{ $section['tables']->count() }})
            </summary>

            <p class="t4031-archive-note">
                سجلات غير تشغيلية محفوظة للمراجعة
                دون حذف الجلسات والفواتير السابقة.
            </p>

    @endif


    <div class="card table-area-card">
        <div class="card-header table-area-header">
            <span class="card-title"><span class="area-icon">▦</span>{{ $section['title'] }}</span>
            <span class="area-count">
                {{ $section['tables']->count() }} طاولة
            </span>
        </div>

        <div class="card-body">
            <div class="restaurant-tables-grid">
                @foreach($section['tables'] as $table)
                    @php
                        $session = $table->activeSession;
                        $occupied = (bool) $session;
                        $openOrders = $session
                            ? $session->orders->filter(
                                fn($order) => !in_array(
                                    $order->status instanceof \BackedEnum ? $order->status->value : $order->status,
                                    ['completed','cancelled'],
                                    true
                                )
                            )->count()
                            : 0;
                    @endphp

                    <div
                        class="restaurant-table-card {{ $occupied ? 'is-occupied' : 'is-free' }} {{ !$table->is_active ? 'is-disabled' : '' }}"
                        data-table-id="{{ $table->id }}"
                    >
                        <div class="table-card-head">
                            <div>
                                <strong><span class="table-state-dot"></span>{{ $table->displayName() }}</strong>
                                <small>الكود: {{ $table->code }} · {{ $table->capacity }} مقاعد</small>
                            </div>
                            <span class="table-status">
                                {{ !$table->is_active ? 'معطلة' : ($occupied ? 'مشغولة' : 'متاحة') }}
                            </span>
                        </div>

                        @if($occupied)
                            <div class="table-session-info">
                                <span class="session-chip guest-count">{{ $session->guest_count }} ضيوف</span>
                                @if($session->diningGroup)
                                    <a class="session-chip" href="{{ route('restaurant.tables.groups.show', ['restaurantDiningGroup' => $session->diningGroup, 'location_id' => $location->id]) }}">مجموعة: {{ $session->diningGroup->name }}</a>
                                @endif
                                <span class="session-chip open-orders">{{ $openOrders }} طلب مفتوح</span>
                                <span class="session-duration" data-opened-at="{{ $session->opened_at?->toIso8601String() }}">منذ {{ $session->opened_at?->copy()?->timezone(\App\Support\BusinessTime::timezone())?->format('H:i') }}</span>
                            </div>
                        @else
                            <div class="table-session-info muted">
                                {{ $table->is_active ? 'الطاولة جاهزة لاستقبال الضيوف' : 'الطاولة خارج الخدمة' }}
                            </div>
                        @endif

                        

                            @error('table_delete')
                                @once
                                    <div role="alert"
                                         style="grid-column:1/-1;padding:10px;border:1px solid #e6b5bd;background:#fff5f6;color:#b42338;border-radius:8px;font-size:12px">
                                        {{ $message }}
                                    </div>
                                @endonce
                            @enderror

<div class="table-card-actions">

                            {{-- TISH-TABLE-DELETE-V39.4 --}}

                            @can('restaurant_tables.manage')

                                <form method="POST"
                                      action="{{ route('restaurant.tables.destroy', $table) }}"
                                      class="t394-delete-form"
                                      onsubmit="return confirm('هل أنت متأكد من حذف هذه الطاولة نهائيًا؟ لا يمكن التراجع عن الحذف.')">

                                    @csrf
                                    @method('DELETE')

                                    <input type="hidden"
                                           name="location_id"
                                           value="{{ $location->id }}">

                                    <input type="hidden"
                                           name="confirm_delete"
                                           value="1">

                                    <button type="submit"
                                            class="t394-delete-button"
                                            @disabled($table->isOccupied())
                                            title="{{ $table->isOccupied() ? 'أغلق الجلسة قبل الحذف' : 'حذف الطاولة نهائيًا' }}">

                                        <svg width="16"
                                             height="16"
                                             viewBox="0 0 24 24"
                                             fill="none"
                                             stroke="currentColor"
                                             stroke-width="1.7"
                                             stroke-linecap="round"
                                             stroke-linejoin="round"
                                             aria-hidden="true">

                                            <path d="M3 6h18M8 6V3h8v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/>

                                        </svg>

                                        حذف نهائي

                                    </button>

                                </form>

                            @endcan



                            {{-- TISH-TABLE-EDIT-V39 --}}

                            @can('restaurant_tables.manage')

                                @php
                                    $editingThisTable =
                                        (string) old('_table_edit_id')
                                        === (string) $table->id;
                                @endphp

                                <details
                                    class="t39-table-edit"
                                    @if($errors->any() && $editingThisTable)
                                        open
                                    @endif
                                >

                                    <summary class="btn btn-outline btn-sm">
                                        <svg width="17" height="17"
                                             viewBox="0 0 24 24"
                                             fill="none"
                                             stroke="currentColor"
                                             stroke-width="1.8"
                                             aria-hidden="true">
                                            <path d="M12 20h9"/>
                                            <path d="M16 4l4 4L8 20H4v-4z"/>
                                        </svg>
                                        تعديل الطاولة
                                    </summary>

                                    <form method="POST"
                                        action="{{ route('restaurant.tables.update', $table) }}"
                                        class="t39-table-edit-form">

                                        @csrf
                                        @method('PUT')

                                        <input type="hidden"
                                            name="location_id"
                                            value="{{ $location->id }}">

                                        <input type="hidden"
                                            name="_table_edit_id"
                                            value="{{ $table->id }}">

                                        <strong class="t39-edit-title">
                                            معلومات الطاولة
                                        </strong>

                                        <label class="t39-field t39-full">
                                            اسم الطاولة

                                            <input
                                                class="form-input"
                                                name="name"
                                                maxlength="120"
                                                value="{{ $editingThisTable ? old('name') : $table->name }}"
                                                placeholder="مثال: طاولة العائلة"
                                            >
                                        </label>

                                        <label class="t39-field">
                                            كود الطاولة

                                            <input
                                                class="form-input"
                                                name="code"
                                                maxlength="50"
                                                required
                                                value="{{ $editingThisTable ? old('code') : $table->code }}"
                                            >
                                        </label>

                                        <label class="t39-field">
                                            عدد المقاعد

                                            <input
                                                class="form-input"
                                                type="number"
                                                name="capacity"
                                                min="1"
                                                max="100"
                                                required
                                                value="{{ $editingThisTable ? old('capacity') : $table->capacity }}"
                                            >
                                        </label>

                                        <label class="t39-field t39-full">
                                            المنطقة

                                            <select
                                                name="area_id"
                                                class="form-select"
                                            >

                                                <option value="">
                                                    بدون منطقة
                                                </option>

                                                @foreach($areas as $editArea)

                                                    <option
                                                        value="{{ $editArea->id }}"
                                                        @selected(
                                                            (string) (
                                                                $editingThisTable
                                                                    ? old('area_id')
                                                                    : $table->area_id
                                                            ) === (string) $editArea->id
                                                        )
                                                    >
                                                        {{ $editArea->name }}
                                                    </option>

                                                @endforeach

                                            </select>

                                        </label>

                                        <label class="t39-field t39-full">
                                            ترتيب العرض

                                            <input
                                                type="number"
                                                name="sort_order"
                                                class="form-input"
                                                min="0"
                                                max="999999"
                                                required
                                                value="{{ $editingThisTable ? old('sort_order') : ($table->sort_order ?? 0) }}"
                                            >
                                        </label>

                                        <label class="t39-field t39-full">
                                            ملاحظات الطاولة

                                            <textarea
                                                name="notes"
                                                class="form-input"
                                                rows="2"
                                                maxlength="1000"
                                            >{{ $editingThisTable ? old('notes') : $table->notes }}</textarea>
                                        </label>

                                        <div class="t39-edit-hint">
                                            لن تتغير جلسات الطاولة أو
                                            الطلبات المرتبطة بها أو رمز QR.
                                        </div>

                                        <button type="submit"
                                            class="btn btn-gold t39-full">
                                            حفظ التعديلات
                                        </button>

                                    </form>

                                </details>

                            @endcan


                            {{-- TABLE-QR-PRINT-V1 --}}
                            @can('restaurant_tables.manage')
                                <a class="btn btn-outline btn-sm"
                                   target="_blank" rel="noopener"
                                   href="{{ route('restaurant.tables.qr.print', ['restaurantTable' => $table, 'location_id' => $location->id]) }}">
                                    QR الطاولة / طباعة
                                </a>
                            @endcan

                            @if($table->is_active && !$occupied)
                                @can('restaurant_tables.open_session')
                                    <form method="POST" action="{{ route('restaurant.tables.open', $table) }}" class="inline-session-form">
                                        @csrf
                                        <input type="hidden" name="location_id" value="{{ $location->id }}">
                                        <input type="number" name="guest_count" min="1" max="100" value="2" class="mini-input" title="عدد الضيوف">
                                        <button class="btn btn-gold btn-sm" type="submit">فتح الطاولة</button>
                                    </form>
                                @endcan
                            @elseif($occupied)
                                @can('restaurant_pos.use')
                                    <a href="{{ route('restaurant.pos.index', [
                                        'location_id' => $location->id,
                                        'table_id' => $table->id,
                                    ]) }}" class="btn btn-outline btn-sm">
                                        فتح الطلبات
                                    </a>
                                @endcan

                                <a class="btn btn-outline btn-sm" href="{{ route('restaurant.tables.account', ['restaurantTable' => $table, 'location_id' => $location->id]) }}">كشف حساب الجلسة</a>
                                @can('restaurant_tables.close_session')
                                    <form method="POST" action="{{ route('restaurant.tables.close', $table) }}" onsubmit="return confirm('هل غادر الضيوف وتمت تسوية حساب جميع الطلبات؟')">
                                        @csrf
                                        <input type="hidden" name="location_id" value="{{ $location->id }}">
                                        <label class="table-checkout-confirm"><input name="guests_departed" type="checkbox" value="1" required> أؤكد مغادرة الضيوف</label>
                                        <button class="btn btn-ghost btn-sm" type="submit">إخلاء الطاولة</button>
                                    </form>
                                @endcan
                            @endif

                            @can('restaurant_tables.manage')
                                <form method="POST" action="{{ route('restaurant.tables.toggle', $table) }}">
                                    @csrf
                                    <input type="hidden" name="location_id" value="{{ $location->id }}">
                                    <button class="btn btn-ghost btn-sm" type="submit">
                                        {{ $table->is_active ? 'تعطيل' : 'تفعيل' }}
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    @if($section['archive_v4031'] ?? false)
        </details>
    @endif

@empty
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <h3>لا توجد مناطق أو طاولات</h3>
                <p>أضف أول منطقة وطاولة لبدء تشغيل الجلسات.</p>
            </div>
        </div>
    </div>
@endforelse

<style>
.table-live-summary{display:grid;grid-template-columns:repeat(4,minmax(145px,1fr)) minmax(180px,.8fr);gap:.75rem;margin:1rem 0}
.table-live-stat,.table-live-connection{position:relative;border:1px solid var(--border);border-radius:16px;background:var(--surface);padding:.9rem 1rem;min-height:82px;display:grid;grid-template-columns:1fr auto;align-items:center;gap:.15rem .75rem;overflow:hidden}
.table-live-stat::before{content:"";position:absolute;inset-block:0;inset-inline-start:0;width:4px;background:var(--border)}
.table-live-stat span{font-size:.72rem;color:var(--text-muted);font-weight:700}.table-live-stat strong{font-size:1.65rem;grid-row:1/3;grid-column:2}.table-live-stat small{font-size:.62rem;color:var(--text-muted)}
.table-live-stat.total::before{background:#98143c}.table-live-stat.occupied::before{background:#d4af37}.table-live-stat.free::before{background:#16845b}.table-live-stat.disabled::before{background:#7b8794}
.table-live-stat.occupied strong{color:#b7791f}.table-live-stat.free strong{color:#16845b}.table-live-stat.disabled strong{color:#7b8794}
.table-live-connection{display:flex;justify-content:center;font-size:.67rem;color:var(--text-muted)}.table-live-connection i{width:8px;height:8px;border-radius:50%;background:#20a66a;box-shadow:0 0 0 5px rgba(32,166,106,.12);animation:livePulse 1.8s infinite}
.table-management{margin:0 0 1rem;border:1px solid var(--border);border-radius:16px;background:var(--surface);overflow:hidden}
.table-management>summary{list-style:none;cursor:pointer;padding:.9rem 1rem;display:flex;align-items:center;justify-content:space-between;gap:1rem}.table-management>summary::-webkit-details-marker{display:none}
.table-management>summary strong,.table-management>summary small{display:block}.table-management>summary small{margin-top:.2rem;color:var(--text-muted);font-size:.67rem}.management-toggle{padding:.4rem .75rem;border-radius:10px;background:var(--off-white);color:#98143c;font-size:.68rem;font-weight:800}.table-management[open] .management-toggle{font-size:0}.table-management[open] .management-toggle::after{content:"إغلاق الإعدادات";font-size:.68rem}
.restaurant-config-grid{display:grid;grid-template-columns:.75fr 1.55fr;border-top:1px solid var(--border)}.management-form{padding:1rem}.management-form+.management-form{border-inline-start:1px solid var(--border)}.management-form-title{font-weight:900;margin-bottom:.75rem}.compact-form-grid{display:grid;gap:.65rem;align-items:end}.area-form-grid{grid-template-columns:1.4fr 1fr auto}.table-create-grid{grid-template-columns:repeat(4,minmax(120px,1fr)) auto}.compact-form-grid .form-group{margin:0}
.table-area-card{margin-top:1rem;overflow:hidden}.table-area-header{background:linear-gradient(90deg,rgba(152,20,60,.045),transparent)}.table-area-header .card-title{display:flex;align-items:center;gap:.45rem}.area-icon{display:grid;place-items:center;width:28px;height:28px;border-radius:9px;background:rgba(152,20,60,.09);color:#98143c}.area-count{padding:.3rem .65rem;border-radius:999px;background:var(--off-white);color:var(--text-muted);font-size:.66rem;font-weight:700}

/* TISH-TABLES-UX-V2 */
.restaurant-tables-grid{
 display:grid!important;
 grid-template-columns:repeat(auto-fill,minmax(290px,380px))!important;
 gap:16px!important;
 justify-content:start;
 align-items:stretch;
}
.restaurant-table-card{
 width:100%;min-width:0;min-height:245px;
 padding:17px!important;border-radius:17px!important;
 display:flex;flex-direction:column;gap:12px;
}
.restaurant-table-card .table-card-head{
 display:flex;justify-content:space-between;align-items:flex-start;
 gap:12px;padding-bottom:10px;
 border-bottom:1px solid rgba(70,50,60,.10);
}
.restaurant-table-card .table-card-head strong{
 font-size:16px;font-weight:900;line-height:1.5;
}
.restaurant-table-card .table-session-info{
 padding:11px 12px;border-radius:10px;
 font-size:12px;line-height:1.6;
}
.restaurant-table-card .table-card-actions{
 display:grid!important;
 grid-template-columns:repeat(2,minmax(0,1fr))!important;
 gap:9px!important;align-items:stretch;
 margin-top:auto;padding-top:13px;
}
.restaurant-table-card .table-card-actions>*{
 min-width:0;margin:0!important;
}
.restaurant-table-card .table-card-actions .btn{
 display:inline-flex;align-items:center;justify-content:center;
 width:100%;min-width:0;min-height:43px;
 padding:9px 10px;border-radius:10px;
 font-size:12px;font-weight:800;
 line-height:1.5;text-align:center;white-space:normal;
}
.restaurant-table-card .inline-session-form{
 grid-column:1/-1;
 display:grid!important;
 grid-template-columns:70px minmax(0,1fr);
 gap:9px;align-items:center;
}
.restaurant-table-card .inline-session-form .mini-input{
 width:70px;min-width:0;height:45px;
 margin:0;text-align:center;border-radius:9px;
}
.restaurant-table-card .inline-session-form .btn{
 min-height:45px;
}
.restaurant-table-card .table-card-actions>a[href*="/qr/print"]{
 background:#fff!important;color:#a3153d!important;
 border:1px solid #d7a9b4!important;
}
.restaurant-table-card .table-card-actions>form[action*="/close"]{
 grid-column:1/-1;
}
@media(max-width:700px){
 .restaurant-tables-grid{
  grid-template-columns:minmax(0,1fr)!important;
 }
 .restaurant-table-card{
  min-height:0;padding:14px!important;
 }
}

.restaurant-tables-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(285px,1fr));gap:1rem}
.restaurant-table-card{position:relative;overflow:hidden;min-height:190px;padding:1.05rem;border:1px solid var(--border);border-radius:16px;background:var(--surface);display:flex;flex-direction:column;transition:transform .2s,border-color .2s,background .2s,box-shadow .2s}
.restaurant-table-card:hover{transform:translateY(-3px);box-shadow:0 12px 30px rgba(50,30,38,.08)}
.restaurant-table-card.is-occupied{border:2px solid #dc355d;background:linear-gradient(145deg,rgba(220,53,93,.14),rgba(220,53,93,.035));box-shadow:0 10px 28px rgba(220,53,93,.13);animation:occupiedGlow 2.5s ease-in-out infinite}
.restaurant-table-card.is-free{border:2px solid rgba(22,132,91,.55);background:linear-gradient(145deg,rgba(22,132,91,.12),rgba(22,132,91,.025));box-shadow:0 8px 24px rgba(22,132,91,.07)}
.restaurant-table-card.is-disabled{border-color:#a8afb7;background:#f1f2f3;opacity:.65;filter:grayscale(.35);animation:none}
.table-card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:.6rem}
.table-card-head strong{font-size:.95rem}.table-card-head strong,.table-card-head small{display:block}.table-card-head small{margin-top:.25rem;color:var(--text-muted);font-size:.65rem}
.table-status{padding:.3rem .65rem;border-radius:999px;background:var(--off-white);font-size:.63rem;font-weight:900}
.table-state-dot{display:inline-block;width:9px;height:9px;border-radius:50%;margin-inline-end:.4rem;vertical-align:middle;background:#20a66a;box-shadow:0 0 0 4px rgba(32,166,106,.1)}
.is-occupied .table-state-dot{background:#dc355d;box-shadow:0 0 0 5px rgba(220,53,93,.14);animation:livePulse 1.4s infinite}.is-free .table-state-dot{background:#16845b;box-shadow:0 0 0 5px rgba(22,132,91,.13)}.is-disabled .table-state-dot{background:#8b929a;box-shadow:none;animation:none}
.is-occupied .table-status{color:#a30f35;background:rgba(220,53,93,.13)}
.is-free .table-status{color:#096943;background:rgba(22,132,91,.13)}
.table-session-info{display:flex;gap:.45rem;flex-wrap:wrap;align-items:center;margin:.95rem 0;color:var(--text-muted);font-size:.68rem}.table-session-info.muted{padding:.55rem .7rem;border-radius:10px;background:rgba(22,132,91,.06);color:#16845b}.session-chip{padding:.32rem .55rem;border:1px solid rgba(212,175,55,.24);border-radius:9px;background:rgba(255,255,255,.55)}.session-duration{width:100%;margin-top:.15rem}
.table-card-actions{display:flex;gap:.45rem;flex-wrap:wrap;align-items:center;margin-top:auto;padding-top:.75rem;border-top:1px solid rgba(130,100,110,.1)}
.inline-session-form{display:flex;gap:.4rem;flex:1}.inline-session-form .btn{flex:1}.mini-input{width:64px;padding:.38rem;border:1px solid var(--border);border-radius:9px;background:var(--surface);color:var(--text);text-align:center}
@keyframes occupiedGlow{0%,100%{box-shadow:0 10px 25px rgba(220,53,93,.10)}50%{box-shadow:0 12px 34px rgba(220,53,93,.22)}}
@keyframes livePulse{0%,100%{transform:scale(1);opacity:1}50%{transform:scale(.75);opacity:.55}}
@media(max-width:1250px){.table-live-summary{grid-template-columns:repeat(4,1fr)}.table-live-connection{grid-column:1/-1;min-height:48px}.restaurant-config-grid{grid-template-columns:1fr}.management-form+.management-form{border-inline-start:0;border-top:1px solid var(--border)}.table-create-grid{grid-template-columns:repeat(2,minmax(150px,1fr)) auto}}
@media(max-width:800px){.table-live-summary{grid-template-columns:repeat(2,1fr)}.restaurant-tables-grid{grid-template-columns:1fr}.area-form-grid,.table-create-grid{grid-template-columns:1fr}.compact-form-grid .btn{width:100%}.table-management>summary{align-items:flex-start;flex-direction:column}}
@media(max-width:520px){.table-live-summary{grid-template-columns:1fr 1fr}.table-live-stat{padding:.75rem;min-height:75px}.table-live-stat strong{font-size:1.35rem}.page-actions{align-items:flex-start}.action-btns{width:100%;flex-wrap:wrap}}

/* TISH-TABLES-FINAL-LAYOUT-V3 */
.restaurant-tables-grid {
    display: grid !important;
    grid-template-columns: repeat(auto-fill, minmax(285px, 360px)) !important;
    justify-content: start !important;
    align-items: start !important;
    gap: 16px !important;
}

.restaurant-tables-grid > .restaurant-table-card {
    width: 100% !important;
    max-width: 360px !important;
    min-width: 0 !important;
    min-height: 245px !important;
    padding: 17px !important;
    border-radius: 16px !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 12px !important;
}

.restaurant-table-card .table-card-actions {
    display: grid !important;
    grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    gap: 9px !important;
    margin-top: auto !important;
    align-items: stretch !important;
}

.restaurant-table-card .table-card-actions > * {
    min-width: 0 !important;
    margin: 0 !important;
}

.restaurant-table-card .table-card-actions .btn {
    width: 100% !important;
    min-width: 0 !important;
    min-height: 43px !important;
    padding: 9px 10px !important;
    font-size: 12px !important;
    border-radius: 9px !important;
    line-height: 1.5 !important;
    white-space: normal !important;
    text-align: center !important;
    justify-content: center !important;
}

.restaurant-table-card .table-card-actions > .inline-session-form {
    grid-column: 1 / -1 !important;
    display: grid !important;
    grid-template-columns: 65px minmax(0, 1fr) !important;
    gap: 8px !important;
    width: 100% !important;
}

.restaurant-table-card .inline-session-form .mini-input {
    width: 65px !important;
    height: 44px !important;
    text-align: center !important;
    margin: 0 !important;
}

.restaurant-table-card .table-card-head {
    display: flex !important;
    justify-content: space-between !important;
    align-items: flex-start !important;
    gap: 10px !important;
    padding-bottom: 10px !important;
    border-bottom: 1px solid #e5d8dc !important;
}

.restaurant-table-card .table-card-actions > a[href*="/qr/print"] {
    background: #fff !important;
    color: #a3153d !important;
    border: 1px solid #d6a5b3 !important;
}

@media (max-width: 650px) {
    .restaurant-tables-grid {
        grid-template-columns: minmax(0, 1fr) !important;
    }
    .restaurant-tables-grid > .restaurant-table-card {
        max-width: none !important;
        min-height: 0 !important;
    }
}



/* TISH-TABLE-EDIT-STYLE-V39 */

.t39-table-edit{
    grid-column:1/-1;
    width:100%;
    min-width:0;
}

.t39-table-edit summary{
    list-style:none;
    cursor:pointer;
    gap:7px;
    color:#98143c!important;
    background:var(--surface,#fff);
}

.t39-table-edit summary::-webkit-details-marker{
    display:none;
}

.t39-table-edit[open] summary{
    background:rgba(152,20,60,.06);
}

.t39-table-edit-form{
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:11px;
    padding:13px;
    margin-top:9px;
    border:1px solid var(--border,#ded3d8);
    background:var(--surface,#fff);
    border-radius:12px;
}

.t39-edit-title{
    grid-column:1/-1;
    font-size:14px;
    font-weight:900;
    padding-bottom:6px;
    border-bottom:1px solid var(--border,#eee);
}

.t39-field{
    min-width:0;
    display:flex;
    flex-direction:column;
    gap:5px;
    font-size:12px;
    font-weight:800;
}

.t39-full{
    grid-column:1/-1;
}

.t39-field input,
.t39-field textarea,
.t39-field select{
    width:100%;
    min-width:0;
    min-height:40px;
    box-sizing:border-box;
    border-radius:8px;
    font-size:13px;
}

.t39-field textarea{
    resize:vertical;
}

.t39-edit-hint{
    grid-column:1/-1;
    color:var(--text-muted,#796b71);
    font-size:11px;
    line-height:1.6;
}

@media(max-width:420px){
    .t39-table-edit-form{
        grid-template-columns:minmax(0,1fr);
    }
}



/* TISH-TABLE-DELETE-STYLE-V39.4 */

.t394-delete-form{
    margin:0;
    display:flex;
    min-width:0;
}

.t394-delete-button{
    display:inline-flex;
    justify-content:center;
    align-items:center;
    gap:6px;
    min-height:34px;
    padding:7px 11px;
    border:1px solid #e6b5bd;
    border-radius:8px;
    background:#fff5f6;
    color:#b42338;
    font:inherit;
    font-size:12px;
    font-weight:800;
    cursor:pointer;
}

.t394-delete-button:not(:disabled):hover{
    background:#b42338;
    color:#fff;
    border-color:#b42338;
}

.t394-delete-button:disabled{
    opacity:.42;
    cursor:not-allowed;
}

.t394-delete-button:focus-visible{
    outline:2px solid #b42338;
    outline-offset:2px;
}

</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const feedUrl = @json(route('restaurant.tables.status-feed', ['location_id' => $location->id]));
    const connection = document.querySelector('.table-live-connection span');

    function durationLabel(openedAt) {
        if (!openedAt) return '';
        const minutes = Math.max(0, Math.floor((Date.now() - new Date(openedAt).getTime()) / 60000));
        if (minutes < 60) return 'منذ ' + minutes + ' دقيقة';
        const hours = Math.floor(minutes / 60);
        const remainder = minutes % 60;
        return 'منذ ' + hours + ' ساعة' + (remainder ? ' و' + remainder + ' دقيقة' : '');
    }

    async function refreshTables() {
        try {
            const response = await fetch(feedUrl, {
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                cache: 'no-store'
            });
            if (!response.ok) throw new Error('تعذر جلب حالة الطاولات');

            const data = await response.json();
            let occupied = 0;
            let disabled = 0;

            for (const table of data.tables) {
                if (table.active && table.occupied) occupied++;
                if (!table.active) disabled++;

                const card = document.querySelector('[data-table-id="' + table.id + '"]');
                if (!card) continue;

                const wasOccupied = card.classList.contains('is-occupied');
                const wasDisabled = card.classList.contains('is-disabled');
                if (wasOccupied !== table.occupied || wasDisabled !== !table.active) {
                    window.location.reload();
                    return;
                }

                const guests = card.querySelector('.guest-count');
                const orders = card.querySelector('.open-orders');
                const duration = card.querySelector('.session-duration');
                if (guests) guests.textContent = table.guest_count + ' ضيوف';
                if (orders) orders.textContent = table.open_orders + ' طلب مفتوح';
                if (duration) duration.textContent = durationLabel(table.opened_at);
            }

            const active = data.tables.filter(t => t.active).length;
            const free = active - occupied;
            document.getElementById('t4031-active-count').textContent = active;
            document.getElementById('occupied-count').textContent = occupied;
            document.getElementById('free-count').textContent = Math.max(0, free);
            document.getElementById('disabled-count').textContent = disabled;
            if (connection) connection.textContent = 'متصل — آخر تحديث الآن';
        } catch (error) {
            if (connection) connection.textContent = 'تعذر التحديث المباشر — ستتم إعادة المحاولة';
        }
    }

    refreshTables();
    window.setInterval(refreshTables, 10000);
});
</script>

<style>

.t4031-archived-tables {
    margin: 18px 0;
    border: 1px solid var(--border,#ddd);
    background: var(--surface,#fff);
    border-radius: 12px;
    padding: 14px;
}

.t4031-archived-tables > summary {
    cursor: pointer;
    font-weight: 800;
    padding: 8px;
    color: var(--text-muted,#777);
}

.t4031-archive-note {
    margin: 8px;
    font-size: 13px;
    color: var(--text-muted,#777);
}

.restaurant-tables-grid {
    grid-template-columns:
        repeat(4,minmax(0,1fr)) !important;
    gap: 12px !important;
}

.restaurant-tables-grid > .restaurant-table-card {
    width: 100% !important;
    max-width: none !important;
    min-width: 0 !important;
}

.restaurant-table-card .table-card-actions {
    flex-wrap: wrap;
}

@media(max-width:1150px) {

    .restaurant-tables-grid {
        grid-template-columns:
            repeat(3,minmax(0,1fr)) !important;
    }
}

@media(max-width:850px) {

    .restaurant-tables-grid {
        grid-template-columns:
            repeat(2,minmax(0,1fr)) !important;
    }
}

@media(max-width:480px) {

    .restaurant-tables-grid {
        grid-template-columns:
            minmax(0,1fr) !important;
    }
}

</style>
@endsection
