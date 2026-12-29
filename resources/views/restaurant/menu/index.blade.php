@extends('layouts.app')

@section('title', 'منيو المطعم')
@section('page-title', 'منيو المطعم')

@section('content')
@php
    $resolveImage = static fn (?string $image): ?string => \App\Support\PublicImageUrl::url($image);
@endphp

<div class="rm-page">
    <div class="rm-header">
        <div>
            <h1>منيو المطعم</h1>
            <p>
                الأصناف التي تظهر في نقطة البيع وقنوات طلب المطعم.
                المنتجات والمخزون يبقون منفصلين عن المنيو.
            </p>
        </div>

        <div class="rm-header-actions">
            @if($locations->count() > 1)
                <form method="GET" action="{{ route('restaurant.menu.index') }}">
                    <select name="location_id" class="rm-control" onchange="this.form.submit()">
                        @foreach($locations as $branch)
                            <option
                                value="{{ $branch->id }}"
                                @selected((int) $branch->id === (int) $location->id)
                            >
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif

            @can('restaurant_menu.manage')
                <a class="rm-btn rm-btn-light" href="{{ route('restaurant.menu.meal-schedules.index', ['location_id' => $location->id]) }}">مواعيد الفطور والغداء</a>
                <a class="rm-btn rm-btn-light" href="{{ route('restaurant.menu.notifications.index', ['location_id' => $location->id]) }}#offers">العروض والإشعارات</a>
                <a class="rm-btn rm-btn-light" href="{{ route('restaurant.menu.feedback.index', ['location_id' => $location->id]) }}">آراء الزبائن</a>
                <a class="rm-btn rm-btn-light" href="{{ route('restaurant.menu.season.index', ['location_id' => $location->id]) }}">تصميم المواسم</a>
                <button type="button" class="rm-btn rm-btn-primary" id="rmOpenAdd">
                    + إضافة صنف للمنيو
                </button>
            @endcan

            <a
                class="rm-btn rm-btn-light"
                href="{{ route('restaurant.takeaway-report.index', ['location_id' => $location->id]) }}"
            >
                تقرير Take Away
            </a>

            @can('restaurant_pos.use')
                <a
                    class="rm-btn rm-btn-light"
                    href="{{ route('restaurant.pos.index', ['location_id' => $location->id]) }}"
                >
                    فتح نقطة البيع
                </a>
            @endcan
        </div>
    </div>

    @if(session('success'))
        <div class="rm-alert rm-alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="rm-alert rm-alert-error">
            <strong>يرجى مراجعة البيانات:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(($missingProductCount ?? 0) > 0)
        <div class="rm-alert" role="status" style="background:#fffbef;border:1px solid #e8d29a;color:#5f461a">
            تم استبعاد {{ $missingProductCount }} صنف من العرض لأن المنتج المرتبط به محذوف أو غير موجود. لم يتم حذف سجلات المنيو أو الطلبات السابقة.
        </div>
    @endif

    @can('restaurant_menu.manage')
        @include('restaurant.menu.partials.new-items')
    @endcan

    <form method="GET" action="{{ route('restaurant.menu.index') }}" class="rm-filters">
        <input type="hidden" name="location_id" value="{{ $location->id }}">

        <div class="rm-search">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="11" cy="11" r="7"></circle>
                <path d="m20 20-3.5-3.5"></path>
            </svg>
            <input
                type="search"
                name="q"
                value="{{ request('q') }}"
                placeholder="ابحث باسم صنف المنيو أو SKU..."
            >
        </div>

        <select name="category_id" class="rm-control">
            <option value="">كل الفئات</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>
                    {{ $category->name_ar ?: $category->name }}
                </option>
            @endforeach
        </select>

        <select name="status" class="rm-control">

            <option value="">كل الحالات</option>
            <option value="archived" @selected(request('status') === 'archived')>
                الأصناف المحذوفة من المنيو
            </option>
            <option value="active" @selected(request('status') === 'active')>فعال في المنيو</option>
            <option value="inactive" @selected(request('status') === 'inactive')>معطل من المنيو</option>
            <option value="available" @selected(request('status') === 'available')>متاح في الفرع</option>
            <option value="unavailable" @selected(request('status') === 'unavailable')>غير متاح في الفرع</option>
            <option value="takeaway" @selected(request('status') === 'takeaway')>منتجات Take Away</option>
        </select>

        <button class="rm-btn rm-btn-primary" type="submit">تصفية</button>

        <a
            class="rm-btn rm-btn-light"
            href="{{ route('restaurant.menu.index', ['location_id' => $location->id]) }}"
        >
            مسح
        </a>
    </form>

    <div class="rm-stats">
        <div>
            <span>الفرع الحالي</span>
            <strong>{{ $location->name }}</strong>
        </div>
        <div>
            <span>الأصناف المطابقة</span>
            <strong>{{ $menuItems->total() }}</strong>
        </div>
        <div>
            <span>منتجات قابلة للإضافة</span>
            <strong>{{ $availableProducts->count() }}</strong>
        </div>
    </div>

    @can('restaurant_menu.manage')
        @php
            $pageItems = $menuItems->getCollection();
            $missingProductEnglish = $pageItems->filter(fn ($item) =>
                ! \App\Support\CustomerMenuLanguage::hasEnglishName(
                    $item->display_name, $item->product?->name
                )
            )->count();
            $missingCategoryEnglish = $pageItems
                ->filter(fn ($item) => $item->product?->category
                    && ! \App\Support\CustomerMenuLanguage::hasEnglishName(
                        $item->product->category->name, $item->product->category->name_ar
                    ))
                ->pluck('product.category.id')->unique()->count();
        @endphp
        @if($missingProductEnglish || $missingCategoryEnglish)
            <div role="status" style="margin:14px 0;padding:14px 17px;border:1px solid #e8d29a;border-right:4px solid #b9851c;border-radius:12px;background:#fffbef;line-height:1.9;color:#5f461a">
                <strong>الترجمات الإنجليزية الناقصة في هذه الصفحة</strong>
                <p style="margin:4px 0 7px">
                    {{ $missingProductEnglish }} صنف يحتاج اسمًا إنجليزيًا، و{{ $missingCategoryEnglish }} فئة تحتاج اسمًا إنجليزيًا.
                    تبديل لغة المنيو لا يترجم أسماء المنتجات تلقائيًا؛ يجب تسجيل الاسم الصحيح مرة واحدة في الكتالوج أو اسم العرض الإنجليزي.
                </p>
                <a href="{{ route('categories.index') }}" style="font-weight:700;text-decoration:underline">تعديل أسماء الفئات</a>
                · استخدم زر «تعديل» بجانب المنتج أدناه لوضع اسم العرض بالإنجليزية.
            </div>
        @endif
    @endcan

    
{{-- TISH-MENU-BULK-V51053 --}}
@can('restaurant_menu.manage')
<div id="tmbToolbar51053"
     data-url="{{ route('restaurant.menu.bulk-manage') }}"
     data-location="{{ $location->id }}"
     data-csrf="{{ csrf_token() }}">

    <label>
        <input type="checkbox" id="tmbSelectAll">
        تحديد منتجات الصفحة
    </label>

    <strong id="tmbCount">0 محدد</strong>

    <select id="tmbOperation" class="rm-control">
        <option value="">اختر الإجراء الجماعي</option>
        <option value="hide">إخفاء كامل</option>
        <option value="enable">تفعيل المنيو</option>
        <option value="pause">إيقاف البيع</option>
        <option value="resume">إتاحة للبيع</option>
        <option value="pos_off">إخفاء من POS</option>
        <option value="pos_on">إظهار في POS</option>
        <option value="qr_off">إخفاء من QR</option>
        <option value="qr_on">إظهار في QR</option>
        <option value="delivery_off">إخفاء من التوصيل</option>
        <option value="delivery_on">إظهار في التوصيل</option>
    </select>

    <button type="button"
            id="tmbApply"
            class="rm-btn rm-btn-primary"
            disabled>
        تنفيذ
    </button>

</div>
@endcan

<div class="rm-grid">
        @forelse($menuItems as $menuItem)
            @continue(!$menuItem->product)
            @php
                $product = $menuItem->product;
                $locationProduct = $product->locationProducts->first();
                $image = $resolveImage($menuItem->effectiveImage());
                $name = $menuItem->displayName();
                $category = $product->category?->name_ar ?: $product->category?->name ?: 'بدون فئة';
                $missingEnglishProduct = ! \App\Support\CustomerMenuLanguage::hasEnglishName(
                    $menuItem->display_name, $product->name
                );
                $missingEnglishCategory = $product->category
                    && ! \App\Support\CustomerMenuLanguage::hasEnglishName(
                        $product->category->name, $product->category->name_ar
                    );
                $price = $locationProduct?->local_selling_price ?? $product->base_selling_price;
                $available = (bool) ($locationProduct?->is_available ?? false);
                $inventoryModeLabel = match($menuItem->inventory_mode ?? 'auto') {
                    'recipe' => 'خصم الوصفة',
                    'product' => 'خصم المنتج',
                    default => 'تلقائي',
                };
            @endphp

            
<article class="rm-card {{ ! $menuItem->is_active ? 'is-inactive' : '' }}"
         data-tmb-id="{{ $menuItem->id }}">

    @can('restaurant_menu.manage')
    <label class="tmb-check">
        <input type="checkbox"
               class="tmb-item"
               value="{{ $menuItem->id }}">
        تحديد المنتج
    </label>
    @endcan

                @can('restaurant_menu.manage')
                    @if($missingEnglishProduct || $missingEnglishCategory)
                        <div style="padding:7px 12px;background:#fff8e8;color:#885615;font-size:12px;border-bottom:1px solid #efdcb9">
                            ناقص اسم إنجليزي: {{ $missingEnglishProduct ? 'المنتج' : '' }}
                            {{ $missingEnglishProduct && $missingEnglishCategory ? 'و' : '' }}
                            {{ $missingEnglishCategory ? 'الفئة' : '' }}
                            @if($missingEnglishCategory)
                                · <a href="{{ route('categories.edit', $product->category) }}" style="text-decoration:underline">تعديل الفئة</a>
                            @endif
                        </div>
                    @endif
                @endcan
                <div class="rm-card-main">
                    <div class="rm-card-image">
                        @if($image)
                            <img src="{{ \App\Support\PublicImageUrl::small($image, \App\Support\PublicImageUrl::srcset($image)) }}" alt="{{ $name }}" loading="lazy" decoding="async"
                                 onerror="this.hidden=true;this.nextElementSibling.hidden=false;">
                            <div class="rm-placeholder" hidden aria-hidden="true">
                                <svg viewBox="0 0 24 24">
                                    <rect x="3" y="3" width="18" height="18" rx="3"></rect>
                                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                    <path d="m21 15-5-5L5 21"></path>
                                </svg>
                            </div>
                        @else
                            <div class="rm-placeholder">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="3" y="3" width="18" height="18" rx="3"></rect>
                                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                    <path d="m21 15-5-5L5 21"></path>
                                </svg>
                            </div>
                        @endif

                        <span class="rm-availability-dot {{ $available ? 'ok' : 'off' }}" title="{{ $available ? 'متاح للبيع' : 'غير متاح للبيع' }}"></span>
                    </div>

                    <div class="rm-card-content">
                        <div class="rm-card-topline">
                            <span class="rm-category-chip">{{ $category }}</span>
                            <strong class="rm-price">₪{{ number_format((float) $price, 2) }}</strong>
                        </div>

                        <h3>{{ $name }}</h3>

                        <div class="rm-state-line">
                            <span class="rm-live-state {{ $available && $menuItem->is_active ? 'on' : 'off' }}">
                                <i></i>
                                {{ $available && $menuItem->is_active ? 'جاهز للبيع' : 'غير متاح للبيع' }}
                            </span>
                            <span class="rm-sku">{{ $product->sku ?: 'بدون SKU' }}</span>
                        </div>

                        <div class="rm-channel-list">
                            <span class="{{ ($product->is_active && $menuItem->is_active && $menuItem->show_in_pos) ? 'enabled' : '' }}">
                                <b>POS</b><small>{{ ($product->is_active && $menuItem->is_active && $menuItem->show_in_pos) ? 'ظاهر' : 'مخفي' }}</small>
                            </span>
                            <span class="{{ ($product->is_active && $menuItem->is_active && $menuItem->show_in_qr) ? 'enabled' : '' }}">
                                <b>QR</b><small>{{ ($product->is_active && $menuItem->is_active && $menuItem->show_in_qr) ? 'ظاهر' : 'مخفي' }}</small>
                            </span>
                            <span class="{{ ($product->is_active && $menuItem->is_active && $menuItem->show_in_delivery) ? 'enabled' : '' }}">
                                <b>توصيل</b><small>{{ ($product->is_active && $menuItem->is_active && $menuItem->show_in_delivery) ? 'ظاهر' : 'مخفي' }}</small>
                            </span>
                            <span class="{{ $menuItem->is_takeaway_item ? 'enabled takeaway' : '' }}">
                                <b>Take Away</b><small>{{ $menuItem->is_takeaway_item ? 'محدد' : 'غير محدد' }}</small>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="rm-card-footer">
                    <div class="rm-card-footer-meta">
                        <span>ترتيب العرض</span>
                        <strong>#{{ $menuItem->sort_order }}</strong>
                    </div>

                    @can('restaurant_menu.manage')
                        <div class="rm-card-actions">
{{-- TISH-MENU-LIFECYCLE-V51052 --}}
<button type="button"
    class="rm-icon-action danger"
    data-tml-open
    data-name="{{ $name }}"
    data-url="{{ route('restaurant.menu.manage-lifecycle',$menuItem) }}"
    data-active="{{ (int)$menuItem->is_active }}">

    {{ $menuItem->menu_archived_at ? 'استعادة أو أرشفة' : 'إزالة أو حذف' }}
</button>

<button type="button"
    class="rm-icon-action"
    data-tish-visibility
    data-name="{{ $name }}"
    data-url="{{ route('restaurant.menu.manage-visibility',$menuItem) }}"
    data-active="{{ (int)$menuItem->is_active }}"
    data-available="{{ (int)$available }}"
    data-pos="{{ (int)$menuItem->show_in_pos }}"
    data-qr="{{ (int)$menuItem->show_in_qr }}"

    data-delivery="{{ (int)$menuItem->show_in_delivery }}"
    data-addon-qr="{{ (int)$menuItem->show_as_addon_qr }}"
    data-addon-pos="{{ (int)$menuItem->show_as_addon_pos }}"
    data-snapshot="{{ hash('sha256',json_encode([
        (int)$menuItem->is_active,
        (int)$available,
        (int)$menuItem->show_in_pos,
        (int)$menuItem->show_in_qr,

        (int)$menuItem->show_in_delivery,
        (int)$menuItem->show_as_addon_qr,
        (int)$menuItem->show_as_addon_pos
    ])) }}">
    إدارة الظهور
</button>

                            <button
                                type="button"
                                class="rm-icon-action rm-edit-button"
                                data-editor="rmEditor{{ $menuItem->id }}"
                            >
                                <svg viewBox="0 0 24 24"><path d="M4 20h4l11-11-4-4L4 16z"></path><path d="m13.5 6.5 4 4"></path></svg>
                                تعديل
                            </button>

                            <form method="POST" action="{{ route('restaurant.menu.toggle-availability', $menuItem) }}">
                                @csrf
                                <input type="hidden" name="location_id" value="{{ $location->id }}">
                                <button type="submit" class="rm-icon-action {{ $available ? 'danger' : 'success' }}">
                                    <svg viewBox="0 0 24 24"><path d="M12 3v9"></path><path d="M7 5.5a8 8 0 1 0 10 0"></path></svg>
                                    {{ $available ? 'إيقاف مؤقت' : 'إتاحة للبيع' }}
                                </button>
                            </form>
                        </div>
                    @endcan
                </div>

                    @can('restaurant_menu.manage')
                        <div class="rm-editor" id="rmEditor{{ $menuItem->id }}" hidden>
                            <form
                                method="POST"
                                action="{{ route('restaurant.menu.update', $menuItem) }}"
                                enctype="multipart/form-data"
                            >
                                @csrf
                                @method('PUT')

                                <input type="hidden" name="location_id" value="{{ $location->id }}">

                                
    <div class="tme-summary">
        <div class="tme-image">
            @if($image)
                <img src="{{ $image }}"
                     alt="{{ $name }}"
                     loading="lazy"
                     onerror="this.hidden=true;this.nextElementSibling.hidden=false;">
                <span hidden>لا توجد صورة</span>
            @else
                <span>لا توجد صورة</span>
            @endif
        </div>
        <div class="tme-summary-info">
            <strong>{{ $name }}</strong>
            <small>{{ $category }}</small>
            <b>₪{{ number_format((float) $price, 2) }}</b>
        </div>
<div class="tme-media-controls"><div class="tme-upload">
                                        <label>صورة المنيو — يفضل PNG/WebP بخلفية شفافة</label>
                                        <input class="rm-control rm-file" type="file" name="image" accept=".png,.webp,.jpg,.jpeg,image/*">
                                    </div>@if($menuItem->image)
                                        <label class="rm-check rm-wide">
                                            <input type="checkbox" name="remove_image" value="1">
                                            <span>حذف صورة المنيو واستخدام صورة المنتج الأصلية</span>
                                        </label>
                                    @endif</div>

    </div>

    <div class="rm-form-grid">
        <div class="tme-section rm-wide">
            البيانات الأساسية
        </div>
    
                                    <div>
                                        <label>اسم العرض بالعربية</label>
                                        <input
                                            class="rm-control"
                                            type="text"
                                            name="display_name_ar"
                                            value="{{ $menuItem->display_name_ar }}"
                                            placeholder="{{ $product->name_ar ?: $product->name }}"
                                        >
                                    </div>

                                    <div>
                                        <label>اسم العرض بالإنجليزية</label>
                        @if($missingEnglishProduct)
                            <small style="display:block;color:#a15e11;margin:4px 0">الاسم الإنجليزي مفقود أو مكتوب بالعربية. أدخل الترجمة هنا ليظهر الاسم بالإنجليزية للعميل.</small>
                        @endif
                                        <input
                                            class="rm-control"
                                            type="text"
                                            name="display_name"
                                            value="{{ $menuItem->display_name }}"
                                            placeholder="{{ $product->name }}"
                                        >
                                    </div>

                                    <div>
                                        <label>سعر خاص لهذا الفرع (اختياري)</label>
                                        <input
                                            class="rm-control"
                                            type="number"
                                            name="selling_price"
                                            step="0.01"
                                            min="0"
                                            value="{{ $locationProduct?->local_selling_price }}"
                                            placeholder="{{ $product->base_selling_price }}"
                                        >
                                        <small>اتركه فارغًا لاستخدام السعر الأساسي ({{ $product->base_selling_price }}).</small>
                                    </div>

                                    <div>
                                        <label>الترتيب</label>
                                        <input
                                            class="rm-control"
                                            type="number"
                                            name="sort_order"
                                            min="0"
                                            value="{{ $menuItem->sort_order }}"
                                        >
                                    </div>

                                    <div class="tme-section rm-wide">إعدادات التشغيل</div>
<div>
                                        <label>آلية خصم المخزون</label>
                                        <select class="rm-control" name="inventory_mode" required>
                                            <option value="auto" @selected(($menuItem->inventory_mode ?? 'auto') === 'auto')>
                                                تلقائي — الوصفة إن وجدت وإلا المنتج
                                            </option>
                                            <option value="recipe" @selected(($menuItem->inventory_mode ?? 'auto') === 'recipe')>
                                                الوصفة — خصم المكونات
                                            </option>
                                            <option value="product" @selected(($menuItem->inventory_mode ?? 'auto') === 'product')>
                                                المنتج — خصم الصنف النهائي
                                            </option>
                                        </select>
                                    </div>
    {{-- TISH-MENU-PREPARATION-V29127321 --}}
    <div>
        <label>التحضير والطباعة للمطبخ</label>

        <select class="rm-control"
                name="requires_kitchen" required>
            <option value="1" @selected($menuItem->requires_kitchen !== false)>
                يحتاج تحضير — إرسال للمطبخ
            </option>
            <option value="0" @selected($menuItem->requires_kitchen === false)>
                جاهز للبيع — بدون تذكرة مطبخ
            </option>
        </select>

        <small>
            لا يؤثر هذا الإعداد على خصم المخزون
            أو ظهور الصنف في فاتورة العميل.
        </small>
    </div>
    

                                    

                                    

                                    <div class="rm-wide">
                                        <label>الوصف</label>
                                        <textarea class="rm-control rm-textarea" name="description" rows="3">{{ $menuItem->description }}</textarea>
                                    </div>
                                </div>

                                
    <div class="tme-section">
        الإتاحة وقنوات البيع
    </div>
    <div class="rm-checks">
    
                                    <label class="rm-check">
                                        <input type="hidden" name="is_active" value="0">
                                        <input type="checkbox" name="is_active" value="1" @checked($menuItem->is_active)>
                                        <span>فعال في المنيو</span>
                                    </label>

                                    <label class="rm-check">
                                        <input type="hidden" name="is_available" value="0">
                                        <input type="checkbox" name="is_available" value="1" @checked($available)>
                                        <span>متاح في هذا الفرع</span>
                                    </label>

                                    <label class="rm-check">
                                        <input type="hidden" name="is_new" value="0">
                                        <input type="checkbox" name="is_new" value="1" @checked($menuItem->isNew())>
                                        <span>«جديد» عند الزبون {{ $menuItem->isNew() ? 'حتى '.$menuItem->new_until->timezone('Asia/Gaza')->format('d/m') : 'لمدة 14 يومًا' }}</span>
                                    </label>

                                    <label class="rm-check">
                                        <input type="hidden" name="show_in_pos" value="0">
                                        <input type="checkbox" name="show_in_pos" value="1" @checked($menuItem->show_in_pos)>
                                        <span>يظهر في POS</span>
                                    </label>

                                    <label class="rm-check">
                                        <input type="hidden" name="show_in_qr" value="0">
                                        <input type="checkbox" name="show_in_qr" value="1" @checked($menuItem->show_in_qr)>
                                        <span>يظهر في QR</span>
                                    </label>

                                    <label class="rm-check">
                                        <input type="hidden" name="show_in_delivery" value="0">
                                        <input type="checkbox" name="show_in_delivery" value="1" @checked($menuItem->show_in_delivery)>
                                        <span>قنوات التوصيل</span>
                                    </label>

                                    <label class="rm-check">
                                        <input type="hidden" name="is_takeaway_item" value="0">
                                        <input type="checkbox" name="is_takeaway_item" value="1" @checked($menuItem->is_takeaway_item)>
                                        <span>منتج Take Away</span>
                                    </label>
                                </div>

                                <div class="rm-editor-actions">
                                    <button type="submit" class="rm-btn rm-btn-primary">حفظ التعديلات</button>
                                    <button type="button" class="rm-btn rm-btn-light rm-close-editor" data-editor="rmEditor{{ $menuItem->id }}">
                                        إلغاء
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endcan
            </article>
        @empty
            <div class="rm-empty">
                <strong>لا توجد أصناف في منيو المطعم لهذا الفرع.</strong>
                <span>أضف منتجات الكتالوج التي تريد بيعها في المطعم.</span>
            </div>
        @endforelse
    </div>

    @if($menuItems->hasPages())
        <div class="rm-pagination">
            {{ $menuItems->links() }}
        </div>
    @endif
</div>

@can('restaurant_menu.manage')
<div class="rm-modal" id="rmAddModal" hidden>
    <div class="rm-modal-backdrop" data-rm-close></div>

    <div class="rm-modal-dialog">
        <div class="rm-modal-head">
            <div>
                <h2>إضافة صنف للمنيو</h2>
                <p>اختر Product موجودًا بالفعل ثم حدّد كيف سيظهر للعميل والكاشير.</p>
            </div>
            <button type="button" data-rm-close>×</button>
        </div>

        <form
            method="POST"
            action="{{ route('restaurant.menu.store') }}"
            enctype="multipart/form-data"
        >
            @csrf
            <input type="hidden" name="location_id" value="{{ $location->id }}">

            <div class="rm-modal-body">
                <div class="rm-form-grid">
                    <div class="rm-wide">
                        <label>المنتج *</label>
                        <select class="rm-control" name="product_id" id="rmProductSelect" required>
                            <option value="">اختر منتجًا من الكتالوج</option>
                            @foreach($availableProducts as $product)
                                <option
                                    value="{{ $product->id }}"
                                    data-price="{{ $product->locationProducts->first()?->local_selling_price }}"
                                    data-base-price="{{ $product->base_selling_price }}"
                                    data-name-ar="{{ $product->name_ar }}"
                                    data-name="{{ $product->name }}"
                                >
                                    {{ $product->name_ar ?: $product->name }}
                                    {{ $product->sku ? ' — ' . $product->sku : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label>اسم العرض بالعربية</label>
                        <input class="rm-control" name="display_name_ar" id="rmDisplayNameAr" type="text">
                    </div>

                    <div>
                        <label>اسم العرض بالإنجليزية</label>
                        <input class="rm-control" name="display_name" id="rmDisplayName" type="text">
                    </div>

                    <div>
                        <label>سعر خاص للفرع (اختياري)</label>
                        <input
                            class="rm-control"
                            name="selling_price"
                            id="rmSellingPrice"
                            type="number"
                            step="0.01"
                            min="0"
                            value="{{ old('selling_price') }}"
                            placeholder="السعر الأساسي"
                        >
                        <small>اتركه فارغًا لاستخدام السعر الأساسي.</small>
                    </div>

                    <div>
                        <label>الترتيب</label>
                        <input class="rm-control" name="sort_order" type="number" min="0" value="0">
                    </div>

                    <div>
                        <label>آلية خصم المخزون *</label>
                        <select class="rm-control" name="inventory_mode" required>
                            <option value="auto" selected>تلقائي — الوصفة إن وجدت وإلا المنتج</option>
                            <option value="recipe">الوصفة — خصم المكونات</option>
                            <option value="product">المنتج — خصم الصنف النهائي</option>
                        </select>
                    </div>
    {{-- TISH-MENU-PREPARATION-V29127321 --}}
    <div>
        <label>التحضير والطباعة للمطبخ</label>

        <select class="rm-control"
                name="requires_kitchen" required>
            <option value="1" selected>
                يحتاج تحضير — إرسال للمطبخ
            </option>
            <option value="0" >
                جاهز للبيع — بدون تذكرة مطبخ
            </option>
        </select>

        <small>
            لا يؤثر هذا الإعداد على خصم المخزون
            أو ظهور الصنف في فاتورة العميل.
        </small>
    </div>
    

                    <div class="rm-wide">
                        <label>صورة المنيو — PNG/WebP شفافة هي الأفضل</label>
                        <input class="rm-control rm-file" name="image" type="file" accept=".png,.webp,.jpg,.jpeg,image/*">
                    </div>

                    <div class="rm-wide">
                        <label>وصف المنيو</label>
                        <textarea class="rm-control rm-textarea" name="description" rows="3"></textarea>
                    </div>
                </div>

                <div class="rm-checks">
                    <label class="rm-check">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" checked>
                        <span>فعال في المنيو</span>
                    </label>

                    <label class="rm-check">
                        <input type="hidden" name="is_available" value="0">
                        <input type="checkbox" name="is_available" value="1" checked>
                        <span>متاح في الفرع</span>
                    </label>

                    <label class="rm-check">
                        <input type="hidden" name="is_new" value="0">
                        <input type="checkbox" name="is_new" value="1" checked>
                        <span>«جديد» عند الزبون لمدة 14 يومًا</span>
                    </label>

                    <label class="rm-check">
                        <input type="hidden" name="show_in_pos" value="0">
                        <input type="checkbox" name="show_in_pos" value="1" checked>
                        <span>يظهر في POS</span>
                    </label>

                    <label class="rm-check">
                        <input type="hidden" name="show_in_qr" value="0">
                        <input type="checkbox" name="show_in_qr" value="1" checked>
                        <span>يظهر في QR</span>
                    </label>

                    <label class="rm-check">
                        <input type="hidden" name="show_in_delivery" value="0">
                        <input type="checkbox" name="show_in_delivery" value="1" checked>
                        <span>قنوات التوصيل</span>
                    </label>

                    <label class="rm-check">
                        <input type="hidden" name="is_takeaway_item" value="0">
                        <input type="checkbox" name="is_takeaway_item" value="1">
                        <span>منتج Take Away</span>
                    </label>
                </div>
            </div>

            <div class="rm-modal-foot">
                <button type="button" class="rm-btn rm-btn-light" data-rm-close>إلغاء</button>
                <button type="submit" class="rm-btn rm-btn-primary">إضافة إلى المنيو</button>
            </div>
        </form>
    </div>
</div>
@endcan

<style>
.rm-page,
.rm-page * {
    box-sizing: border-box;
}

.rm-page,
.rm-modal {
    --rm-accent: var(--theme-accent, var(--gold, #d7a514));
    --rm-primary: var(--theme-primary, #1f2937);
    --rm-surface: var(--theme-surface, #ffffff);
    --rm-bg: var(--theme-bg, #f5f6f8);
    --rm-text: var(--theme-text, #20242c);
    --rm-muted: var(--theme-muted, #747b86);
    --rm-border: var(--theme-border, #e3e6eb);
    --rm-success: var(--theme-success, #159b62);
    --rm-danger: var(--theme-danger, #d64545);

    color: var(--rm-text);
    direction: rtl;
}

.rm-page {
    color: var(--rm-text);
    direction: rtl;
}

.rm-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 16px;
}

.rm-header h1 {
    margin: 0;
    font-size: 1.25rem;
    font-weight: 900;
}

.rm-header p {
    margin: 5px 0 0;
    color: var(--rm-muted);
    font-size: .78rem;
}

.rm-header-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.rm-btn {
    min-height: 39px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 13px;
    border: 1px solid var(--rm-border);
    border-radius: 9px;
    background: var(--rm-surface);
    color: var(--rm-text);
    font: inherit;
    font-size: .72rem;
    font-weight: 850;
    text-decoration: none;
    cursor: pointer;
}

.rm-btn-primary {
    color: #fff;
    background: var(--rm-accent);
    border-color: var(--rm-accent);
}

.rm-btn-light {
    background: var(--rm-surface);
}

.rm-new { margin-bottom: 16px; border: 1px solid #e6dccb; border-radius: 14px; background: #fff; }
.rm-new summary { display: flex; flex-wrap: wrap; gap: 6px 14px; align-items: center; justify-content: space-between; min-height: 52px; padding: 10px 16px; cursor: pointer; }
.rm-new summary span { color: #7a6a58; font-size: .9rem; }
.rm-new-body { padding: 0 16px 14px; }
.rm-new-body p { margin: 0 0 12px; color: #5c5046; line-height: 1.8; }
.rm-new-actions { display: flex; flex-wrap: wrap; gap: 8px; }
.rm-new-item { display: flex; gap: 12px; align-items: center; justify-content: space-between; margin-top: 10px; padding-top: 10px; border-top: 1px solid #eee5d8; }
.rm-new-item small { color: #7a6a58; }

.rm-btn-danger-soft {
    color: var(--rm-danger);
    background: color-mix(in srgb, var(--rm-danger) 7%, var(--rm-surface));
    border-color: color-mix(in srgb, var(--rm-danger) 25%, var(--rm-border));
}

.rm-btn-success-soft {
    color: var(--rm-success);
    background: color-mix(in srgb, var(--rm-success) 7%, var(--rm-surface));
    border-color: color-mix(in srgb, var(--rm-success) 25%, var(--rm-border));
}

.rm-alert {
    margin-bottom: 14px;
    padding: 11px 13px;
    border-radius: 10px;
    font-size: .75rem;
}

.rm-alert-success {
    color: #12643f;
    background: #effbf5;
    border: 1px solid #cceedd;
}

.rm-alert-error {
    color: #952c2c;
    background: #fff5f5;
    border: 1px solid #f3cccc;
}

.rm-alert ul {
    margin: 6px 0 0;
}

.rm-filters {
    display: grid;
    grid-template-columns: minmax(260px, 1fr) 190px 190px auto auto;
    gap: 8px;
    margin-bottom: 14px;
    padding: 12px;
    background: var(--rm-surface);
    border: 1px solid var(--rm-border);
    border-radius: 13px;
}

.rm-control {
    width: 100%;
    min-width: 0;
    min-height: 39px;
    padding: 0 10px;
    color: var(--rm-text);
    background: var(--rm-surface);
    border: 1px solid var(--rm-border);
    border-radius: 8px;
    outline: none;
    font: inherit;
    font-size: .72rem;
}

.rm-control:focus {
    border-color: var(--rm-accent);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--rm-accent) 10%, transparent);
}

.rm-search {
    min-height: 39px;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 10px;
    background: var(--rm-surface);
    border: 1px solid var(--rm-border);
    border-radius: 8px;
}

.rm-search svg {
    width: 16px;
    height: 16px;
    fill: none;
    stroke: var(--rm-muted);
    stroke-width: 1.7;
}

.rm-search input {
    width: 100%;
    min-width: 0;
    border: 0;
    outline: 0;
    background: transparent;
    color: var(--rm-text);
    font: inherit;
    font-size: .72rem;
}

.rm-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 14px;
}

.rm-stats > div {
    padding: 12px 14px;
    background: var(--rm-surface);
    border: 1px solid var(--rm-border);
    border-radius: 12px;
}

.rm-stats span,
.rm-stats strong {
    display: block;
}

.rm-stats span {
    color: var(--rm-muted);
    font-size: .63rem;
}

.rm-stats strong {
    margin-top: 4px;
    font-size: 1rem;
    font-weight: 900;
}

.rm-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(380px, 1fr));
    gap: 14px;
    align-items: start;
}

/* صنف واحد: عرض متوازن بدون تمدد كامل أو فراغ كبير */
.rm-grid:has(> .rm-card:only-child) {
    grid-template-columns: minmax(520px, 720px);
    justify-content: start;
}

.rm-card {
    overflow: hidden;
    min-width: 0;
    background: var(--rm-surface);
    border: 1px solid var(--rm-border);
    border-radius: 16px;
    box-shadow: 0 5px 22px rgba(15, 23, 42, .045);
    transition: transform .16s ease, box-shadow .16s ease, border-color .16s ease;
}

.rm-card:hover {
    transform: translateY(-2px);
    border-color: color-mix(in srgb, var(--rm-accent) 34%, var(--rm-border));
    box-shadow: 0 12px 30px rgba(15, 23, 42, .08);
}

.rm-card.is-inactive {
    opacity: .68;
}

.rm-card-main {
    display: grid;
    grid-template-columns: 126px minmax(0, 1fr);
    gap: 13px;
    padding: 13px;
    direction: rtl;
}

.rm-card-image {
    position: relative;
    width: 126px;
    height: 126px;
    display: grid;
    place-items: center;
    overflow: hidden;
    background: color-mix(in srgb, var(--rm-bg) 72%, var(--rm-surface));
    border: 1px solid color-mix(in srgb, var(--rm-border) 74%, transparent);
    border-radius: 14px;
}

.rm-card-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    display: block;
}

.rm-placeholder {
    width: 58px;
    height: 58px;
    display: grid;
    place-items: center;
    color: #c7ccd4;
    border: 1px dashed #d5d9df;
    border-radius: 15px;
}

.rm-placeholder[hidden],
.rm-card-image img[hidden] { display: none; }

.rm-placeholder svg {
    width: 27px;
    height: 27px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.4;
}

.rm-availability-dot {
    position: absolute;
    top: 8px;
    right: 8px;
    width: 10px;
    height: 10px;
    border: 2px solid var(--rm-surface);
    border-radius: 50%;
    box-shadow: 0 2px 6px rgba(15, 23, 42, .16);
}

.rm-availability-dot.ok { background: var(--rm-success); }
.rm-availability-dot.off { background: var(--rm-danger); }

.rm-card-content {
    min-width: 0;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.rm-card-topline {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.rm-category-chip {
    max-width: 62%;
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
    padding: 4px 7px;
    color: var(--rm-muted);
    background: var(--rm-bg);
    border-radius: 7px;
    font-size: .56rem;
    font-weight: 800;
}

.rm-price {
    color: var(--rm-accent);
    font-size: .88rem;
    font-weight: 950;
    white-space: nowrap;
    direction: ltr;
}

.rm-card-content h3 {
    margin: 9px 0 0;
    overflow: hidden;
    color: var(--rm-text);
    font-size: .9rem;
    font-weight: 950;
    line-height: 1.45;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.rm-state-line {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-top: 6px;
}

.rm-live-state {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    color: var(--rm-muted);
    font-size: .56rem;
    font-weight: 850;
}

.rm-live-state i {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

.rm-live-state.on { color: var(--rm-success); }
.rm-live-state.off { color: var(--rm-danger); }

.rm-sku {
    max-width: 48%;
    overflow: hidden;
    color: var(--rm-muted);
    font-size: .52rem;
    white-space: nowrap;
    text-overflow: ellipsis;
    direction: ltr;
}

.rm-channel-list {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 5px;
    margin-top: 12px;
}

.rm-channel-list span {
    min-width: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 1px;
    min-height: 37px;
    color: var(--rm-muted);
    background: var(--rm-bg);
    border: 1px solid transparent;
    border-radius: 9px;
}

.rm-channel-list span.enabled {
    color: var(--rm-accent);
    background: color-mix(in srgb, var(--rm-accent) 8%, var(--rm-surface));
    border-color: color-mix(in srgb, var(--rm-accent) 18%, var(--rm-border));
}

.rm-channel-list span.takeaway {
    color: #0f6b4f;
    background: #edf9f4;
    border-color: #bfe6d8;
}

.rm-channel-list b {
    font-size: .58rem;
    font-weight: 950;
}

.rm-channel-list small {
    font-size: .47rem;
    font-weight: 700;
    opacity: .78;
}

.rm-card-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    min-height: 50px;
    padding: 8px 12px;
    background: color-mix(in srgb, var(--rm-bg) 50%, var(--rm-surface));
    border-top: 1px solid var(--rm-border);
}

.rm-card-footer-meta {
    display: flex;
    align-items: center;
    gap: 6px;
    color: var(--rm-muted);
    font-size: .53rem;
}

.rm-card-footer-meta strong {
    color: var(--rm-text);
    font-size: .6rem;
}

.rm-card-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
    margin: 0;
}

.rm-card-actions form { margin: 0; }

.rm-icon-action {
    min-height: 31px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    padding: 0 9px;
    border: 1px solid var(--rm-border);
    border-radius: 8px;
    background: var(--rm-surface);
    color: var(--rm-text);
    font: inherit;
    font-size: .56rem;
    font-weight: 850;
    cursor: pointer;
    transition: .14s ease;
}

.rm-icon-action:hover {
    border-color: color-mix(in srgb, var(--rm-accent) 38%, var(--rm-border));
    color: var(--rm-accent);
}

.rm-icon-action svg {
    width: 12px;
    height: 12px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.rm-icon-action.danger {
    color: var(--rm-danger);
    background: color-mix(in srgb, var(--rm-danger) 5%, var(--rm-surface));
    border-color: color-mix(in srgb, var(--rm-danger) 18%, var(--rm-border));
}

.rm-icon-action.success {
    color: var(--rm-success);
    background: color-mix(in srgb, var(--rm-success) 5%, var(--rm-surface));
    border-color: color-mix(in srgb, var(--rm-success) 18%, var(--rm-border));
}

.rm-editor {
    margin-top: 10px;
    padding-top: 11px;
    border-top: 1px dashed var(--rm-border);
}

.rm-editor[hidden] {
    display: none;
}

.rm-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 9px;
}

.rm-form-grid label {
    display: block;
    margin-bottom: 4px;
    color: var(--rm-muted);
    font-size: .6rem;
    font-weight: 800;
}

.rm-wide {
    grid-column: 1 / -1;
}

.rm-textarea {
    height: auto;
    padding: 9px 10px;
    resize: vertical;
}

.rm-file {
    padding-top: 7px;
}

.rm-checks {
    display: flex;
    gap: 9px 14px;
    flex-wrap: wrap;
    margin-top: 11px;
}

.rm-check {
    display: inline-flex !important;
    align-items: center;
    gap: 6px;
    color: var(--rm-text) !important;
    font-size: .62rem !important;
    cursor: pointer;
}

.rm-check input[type="checkbox"] {
    accent-color: var(--rm-accent);
}

.rm-editor-actions {
    display: flex;
    justify-content: flex-end;
    gap: 7px;
    margin-top: 11px;
}

.rm-empty {
    grid-column: 1 / -1;
    min-height: 260px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: var(--rm-muted);
    background: var(--rm-surface);
    border: 1px dashed var(--rm-border);
    border-radius: 14px;
    text-align: center;
}

.rm-empty strong {
    color: var(--rm-text);
    font-size: .85rem;
}

.rm-empty span {
    margin-top: 5px;
    font-size: .65rem;
}

.rm-pagination {
    margin-top: 16px;
}

/* Modal */
.rm-modal {
    position: fixed;
    inset: 0;
    z-index: 2147482500;
    display: grid;
    place-items: center;
    padding: 24px;
    direction: rtl;
    color: var(--rm-text, #20242c);
    isolation: isolate;
}

.rm-modal[hidden] {
    display: none !important;
}

.rm-modal-backdrop {
    position: absolute;
    inset: 0;
    z-index: 0;
    background: rgba(15, 23, 42, .48);
    backdrop-filter: blur(1.5px);
    -webkit-backdrop-filter: blur(1.5px);
}

.rm-modal-dialog {
    position: relative;
    z-index: 2;
    width: min(780px, 96vw);
    max-height: min(88vh, 780px);
    overflow: auto;

    /* Important: this must be fully opaque. */
    background: var(--rm-surface, #ffffff);
    color: var(--rm-text, #20242c);
    opacity: 1;
    border: 1px solid var(--rm-border, #e3e6eb);
    border-radius: 16px;
    box-shadow: 0 28px 90px rgba(15, 23, 42, .30);
}

.rm-modal-head,
.rm-modal-foot {
    position: sticky;
    z-index: 3;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 18px;
    background: var(--rm-surface, #ffffff);
}

.rm-modal-head {
    top: 0;
    justify-content: space-between;
    border-bottom: 1px solid var(--rm-border, #e3e6eb);
}

.rm-modal-head h2 {
    margin: 0;
    color: var(--rm-text, #20242c);
    font-size: 1.05rem;
    font-weight: 900;
}

.rm-modal-head p {
    margin: 5px 0 0;
    color: var(--rm-muted, #747b86);
    font-size: .75rem;
    line-height: 1.65;
}

.rm-modal-head > button {
    width: 36px;
    height: 36px;
    display: grid;
    place-items: center;
    flex: 0 0 36px;
    border: 1px solid var(--rm-border, #e3e6eb);
    border-radius: 9px;
    background: var(--rm-bg, #f5f6f8);
    color: var(--rm-text, #20242c);
    cursor: pointer;
    font-size: 1.2rem;
    font-weight: 700;
}

.rm-modal-body {
    padding: 18px;
    background: var(--rm-surface, #ffffff);
}

.rm-modal .rm-form-grid {
    gap: 14px 12px;
}

.rm-modal .rm-form-grid label {
    margin-bottom: 6px;
    color: var(--rm-text, #20242c);
    font-size: .74rem;
    font-weight: 850;
}

.rm-modal .rm-control {
    min-height: 43px;
    padding-inline: 12px;
    background: var(--rm-surface, #ffffff);
    color: var(--rm-text, #20242c);
    border-color: var(--rm-border, #e3e6eb);
    font-size: .78rem;
}

.rm-modal select.rm-control {
    cursor: pointer;
}

.rm-modal .rm-textarea {
    min-height: 92px;
    padding: 10px 12px;
}

.rm-modal .rm-file {
    padding-top: 8px;
    padding-bottom: 8px;
}

.rm-modal .rm-checks {
    margin-top: 16px;
    padding: 12px;
    gap: 10px 16px;
    background: var(--rm-bg, #f5f6f8);
    border: 1px solid var(--rm-border, #e3e6eb);
    border-radius: 10px;
}

.rm-modal .rm-check {
    color: var(--rm-text, #20242c) !important;
    font-size: .72rem !important;
    font-weight: 750;
}

.rm-modal-foot {
    bottom: 0;
    justify-content: flex-end;
    border-top: 1px solid var(--rm-border, #e3e6eb);
}

.rm-modal-foot .rm-btn {
    min-width: 110px;
}

@media (max-width: 1250px) {
    .rm-grid {
        grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
    }

    .rm-grid:has(> .rm-card:only-child) {
        grid-template-columns: minmax(480px, 680px);
    }
}

@media (max-width: 900px) {
    .rm-header {
        flex-direction: column;
    }

    .rm-filters {
        grid-template-columns: 1fr 1fr;
    }

    .rm-search {
        grid-column: 1 / -1;
    }

    .rm-grid {
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    }

    .rm-grid:has(> .rm-card:only-child) {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (max-width: 600px) {
    .rm-stats,
    .rm-grid,
    .rm-form-grid,
    .rm-filters {
        grid-template-columns: 1fr;
    }

    .rm-channel-list {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .rm-card-main {
        grid-template-columns: 96px minmax(0, 1fr);
        gap: 10px;
        padding: 10px;
    }

    .rm-card-image {
        width: 96px;
        height: 96px;
    }

    .rm-card-footer {
        align-items: stretch;
        flex-direction: column;
    }

    .rm-card-actions,
    .rm-card-actions form,
    .rm-icon-action {
        width: 100%;
    }

    .rm-search,
    .rm-wide {
        grid-column: auto;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const addModal = document.getElementById('rmAddModal');
    const openAdd = document.getElementById('rmOpenAdd');

    /*
     * The modal lives outside .rm-page, and some ERP layouts create their own
     * stacking contexts. Moving it to <body> keeps it above the main layout
     * while .rm-modal now carries the theme variables itself.
     */
    if (addModal && addModal.parentElement !== document.body) {
        document.body.appendChild(addModal);
    }

    function openModal() {
        if (!addModal) return;

        addModal.hidden = false;
        addModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        window.setTimeout(() => {
            addModal.querySelector('select, input, textarea, button')?.focus();
        }, 50);
    }

    function closeModal() {
        if (!addModal) return;

        addModal.hidden = true;
        addModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    openAdd?.addEventListener('click', openModal);

    addModal?.querySelectorAll('[data-rm-close]').forEach(element => {
        element.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && addModal && !addModal.hidden) {
            closeModal();
        }
    });


    document.querySelectorAll('.rm-edit-button').forEach(button => {
        button.addEventListener('click', () => {

            const editor = document.getElementById(
                button.dataset.editor
            );

            const dialog = document.getElementById(
                'tmlEditor51052'
            );

            if (!editor || !dialog) return;

            const slot = dialog.querySelector(
                '[data-tml-editor-slot]'
            );

            const placeholder = document.createComment(
                'tish-editor-location'
            );

            editor.before(placeholder);

            slot.appendChild(editor);

            editor.hidden = false;

            dialog.addEventListener('close', () => {

                editor.hidden = true;

                placeholder.replaceWith(editor);

            }, {once:true});

            dialog.showModal();
        });
    });


    document.querySelectorAll('.rm-close-editor').forEach(button => {
        button.addEventListener('click', () => {
            const editor = document.getElementById(button.dataset.editor);
            if (editor) {
                const dialog = editor.closest('dialog');

                if (dialog && dialog.open) {
                    dialog.close();
                } else {
                    editor.hidden = true;
                }
            }
        });
    });

    const productSelect = document.getElementById('rmProductSelect');
    const displayNameAr = document.getElementById('rmDisplayNameAr');
    const displayName = document.getElementById('rmDisplayName');
    const sellingPrice = document.getElementById('rmSellingPrice');

    productSelect?.addEventListener('change', () => {
        const option = productSelect.options[productSelect.selectedIndex];

        if (!option?.value) {
            if (sellingPrice) { sellingPrice.value = ''; sellingPrice.placeholder = 'السعر الأساسي'; }
            return;
        }

        if (displayNameAr && !displayNameAr.value) {
            displayNameAr.value = option.dataset.nameAr || '';
        }

        if (displayName && !displayName.value) {
            displayName.value = option.dataset.name || '';
        }

        if (sellingPrice) {
            sellingPrice.value = option.dataset.price || '';
            sellingPrice.placeholder = option.dataset.basePrice || 'السعر الأساسي';
        }
    });

    @if($errors->any() && old('product_id'))
        openModal();
    @endif
});
</script>

{{-- TISH-MENU-CENTER-V51051 --}}

@can('restaurant_menu.manage')
<dialog id="tishMenuControl51051" class="tmc51051" dir="rtl">
    <form method="POST" id="tishMenuControlForm51051">
        @csrf
        <input type="hidden" name="location_id" value="{{ $location->id }}">
        <input type="hidden" name="expected_state" id="tmcSnapshot">

        <header>
            <div>
                <h2>إدارة ظهور المنتج</h2>
                <p id="tmcProductName"></p>
            </div>
            <button type="button" data-tmc-close>×</button>
        </header>

        <section>
            <input type="hidden" name="is_active" value="0">
            <label>
                <input type="checkbox" name="is_active" value="1" id="tmcActive">
                تفعيل المنتج في المنيو
            </label>

            <input type="hidden" name="is_available" value="0">
            <label>
                <input type="checkbox" name="is_available" value="1" id="tmcAvailable">
                متاح للبيع في الفرع
            </label>

            <h3>قنوات الظهور</h3>

            <input type="hidden" name="show_in_pos" value="0">
            <label>
                <input type="checkbox" name="show_in_pos" value="1" id="tmcPos">
                الكاشير POS
            </label>

            <input type="hidden" name="show_in_qr" value="0">
            <label>
                <input type="checkbox" name="show_in_qr" value="1" id="tmcQr">
                المنيو الإلكتروني QR
            </label>

            <input type="hidden" name="show_in_delivery" value="0">
            <label>
                <input type="checkbox" name="show_in_delivery" value="1" id="tmcDelivery">
                التوصيل
            </label>


            {{-- TISH-ADDON-VISIBILITY-V51054 --}}
            <h3>الظهور كإضافة مرتبطة</h3>

            <input type="hidden" name="show_as_addon_qr" value="0">

            <label>
                <input type="checkbox"
                       name="show_as_addon_qr"
                       value="1"
                       id="tmcAddonQr">
                الظهور كإضافة داخل المنيو
            </label>

            <input type="hidden" name="show_as_addon_pos" value="0">

            <label>
                <input type="checkbox"
                       name="show_as_addon_pos"
                       value="1"
                       id="tmcAddonPos">
                الظهور كإضافة داخل الكاشير
            </label>

            <p style="font-size:12px;line-height:1.8">
                تعطيل الإضافة لا يحذف الروابط الأصلية.
                إعدادات الإخفاء والتوفر العامة تبقى سارية.
            </p>

            <p class="tmc-note">
                إخفاء المنتج بالكامل يحافظ على إعدادات القنوات
                والأسعار والمخزون.
            </p>

            <div class="tmc-actions">
                <button type="button" id="tmcHide">إخفاء كامل</button>
                <button type="button" id="tmcPause">إيقاف البيع</button>
                <button type="button" id="tmcEnable">إعادة التفعيل</button>
            </div>
        </section>

        <footer>
            <button type="button" data-tmc-close>إلغاء</button>
            <button type="submit" class="tmc-primary">حفظ التعديلات</button>
        </footer>
    </form>
</dialog>
@endcan

<dialog id="tishMenuAlert51051" class="tmc51051" dir="rtl">
    <header>
        <h2 id="tmcAlertTitle">تنبيه النظام</h2>
        <button type="button" data-tmc-close>×</button>
    </header>
    <section id="tmcAlertMessage"></section>
    <footer>
        <button type="button" class="tmc-primary" data-tmc-close>حسنًا</button>
    </footer>
</dialog>

<style>
.tmc51051{
    border:1px solid #e9d8df;
    border-radius:18px;
    padding:0;
    color:var(--rm-text,#302029);
    background:var(--rm-surface,#fff);
    width:min(470px,94vw);
    max-height:88vh;
    overflow:auto;
    box-shadow:0 24px 80px #0004;
}
.tmc51051::backdrop{
    background:#27101db0;
    backdrop-filter:blur(3px)
}
.tmc51051 header,.tmc51051 footer{
    padding:16px 20px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;
}
.tmc51051 header{border-bottom:1px solid #eadfe4}
.tmc51051 footer{border-top:1px solid #eadfe4}
.tmc51051 h2{font-size:18px;margin:0}
.tmc51051 h3{font-size:15px;margin:18px 0 8px}
.tmc51051 p{font-size:13px;margin:6px 0}
.tmc51051 section{padding:18px 20px}
.tmc51051 label{
    display:flex;
    align-items:center;
    gap:12px;
    padding:12px;
    margin:6px 0;
    border:1px solid #e9dfe4;
    border-radius:9px;
    cursor:pointer;
}
.tmc51051 input[type=checkbox]{
    width:19px;height:19px;
    accent-color:#a31240;
}
.tmc51051 button{
    border:1px solid #e6d7df;
    background:var(--rm-surface,#fff);
    color:inherit;
    border-radius:9px;
    padding:10px 14px;
    font:inherit;
    cursor:pointer;
}
.tmc51051 button.tmc-primary{
    background:#a31240;color:#fff;
    border-color:#a31240;
}
.tmc-note{
    padding:12px;
    border-radius:9px;
    background:#fff5e5;
    color:#79541f;
}
.tmc-actions{display:flex;gap:6px;flex-wrap:wrap;margin-top:12px}
.rm-card-actions{flex-wrap:wrap}
</style>

<script>
document.addEventListener('DOMContentLoaded',()=>{
    const modal=document.getElementById('tishMenuControl51051');
    const alertModal=document.getElementById('tishMenuAlert51051');
    const form=document.getElementById('tishMenuControlForm51051');

    const el=id=>document.getElementById(id);

    for(const d of [modal,alertModal]){
        if(!d)continue;
        document.body.appendChild(d);
        d.querySelectorAll('[data-tmc-close]').forEach(b=>{
            b.addEventListener('click',()=>d.close());
        });
    }

    document.querySelectorAll('[data-tish-visibility]').forEach(b=>{
        b.addEventListener('click',()=>{
            form.action=b.dataset.url;
            el('tmcProductName').textContent=b.dataset.name;
            el('tmcSnapshot').value=b.dataset.snapshot;
            el('tmcActive').checked=b.dataset.active==='1';
            el('tmcAvailable').checked=b.dataset.available==='1';
            el('tmcPos').checked=b.dataset.pos==='1';
            el('tmcQr').checked=b.dataset.qr==='1';

            el('tmcDelivery').checked=b.dataset.delivery==='1';
            el('tmcAddonQr').checked=b.dataset.addonQr==='1';
            el('tmcAddonPos').checked=b.dataset.addonPos==='1';

            modal.showModal();
        });
    });

    el('tmcHide')?.addEventListener('click',()=>{
        el('tmcActive').checked=false;
    });
    el('tmcPause')?.addEventListener('click',()=>{
        el('tmcAvailable').checked=false;
    });
    el('tmcEnable')?.addEventListener('click',()=>{
        el('tmcActive').checked=true;
        el('tmcAvailable').checked=true;
    });

    const messages=[
        ...document.querySelectorAll(
            '.rm-page .rm-alert-success,.rm-page .rm-alert-error'
        )
    ];

    if(messages.length&&alertModal){
        const error=messages.some(x=>x.classList.contains('rm-alert-error'));
        el('tmcAlertTitle').textContent=error?'تعذر تنفيذ العملية':'تمت العملية بنجاح';
        el('tmcAlertMessage').textContent=messages.map(x=>x.textContent.trim()).join('\n');
        messages.forEach(x=>x.hidden=true);
        alertModal.showModal();
    }
});
</script>


{{-- TISH-MENU-LIFECYCLE-V51052 --}}

@can('restaurant_menu.manage')

<dialog id="tmlEditor51052"
        class="tmc51051 tml-editor-dialog"
        dir="rtl">

    <header>
        <h2>تعديل صنف المنيو</h2>
        <button type="button" data-tml-close>×</button>
    </header>

    <div data-tml-editor-slot></div>

</dialog>

<dialog id="tmlLifecycle51052"
        class="tmc51051"
        dir="rtl">

    <form method="POST" id="tmlLifecycleForm">

        @csrf

        <input type="hidden"
               name="location_id"
               value="{{ $location->id }}">

        <input type="hidden"
               name="expected_active"
               id="tmlExpected">

        <header>
            <div>
                <h2>إدارة إزالة المنتج</h2>
                <p id="tmlName"></p>
            </div>

            <button type="button"
                    data-tml-close>×</button>
        </header>

        <section>

            <label class="tml-choice">
                <input type="radio"
                       name="operation"
                       value="remove"
                       checked>

                <span>
                    <strong>إزالة من عرض المنيو</strong>
                    <small>
                        إخفاء الصنف من قنوات الفرع مع
                        إمكانية إعادة تفعيله.
                    </small>
                </span>
            </label>

            @if(auth()->user()
                && auth()->user()->isAdmin()
                && auth()->user()->can('products.update'))

            <label class="tml-choice">
                <input type="radio"
                       name="operation"
                       value="archive">

                <span>
                    <strong>أرشفة من الكتالوج</strong>
                    <small>
                        إجراء على مستوى جميع الفروع.
                        يحافظ على التاريخ المالي والمخزني.
                    </small>
                </span>
            </label>

            @endif


            <label class="tml-choice">
                <input type="radio"
                       name="operation"
                       value="restore">

                <span>
                    <strong>استعادة الصنف إلى المنيو</strong>
                    <small>
                        إرجاع الصنف إلى الإدارة بحالة معطلة،
                        دون تغيير المخزون أو الأسعار.
                    </small>
                </span>
            </label>

            <p class="tmc-note">
                لا يتم حذف الفواتير أو حركات المخزون.
                الحذف المادي من قاعدة البيانات غير متاح
                في هذه المرحلة.
            </p>

            <label>
                <input type="checkbox"
                       name="confirmed"
                       value="1"
                       required>
                أؤكد تنفيذ الإجراء المحدد
            </label>

        </section>

        <footer>
            <button type="button"
                    data-tml-close>إلغاء</button>

            <button type="submit"
                    class="tml-danger">
                تأكيد الإجراء
            </button>
        </footer>

    </form>
</dialog>

<dialog id="tmlConfirm51052"
        class="tmc51051"
        dir="rtl">

    <header>
        <h2>تأكيد تغيير حالة المنتج</h2>
        <button type="button" data-tml-close>×</button>
    </header>

    <section>
        <p id="tmlConfirmMessage"></p>

        <p class="tmc-note">
            يتغير توفر المنتج في الفرع فقط.
            لن تتغير الأسعار أو الأرصدة أو الطلبات السابقة.
        </p>
    </section>

    <footer>
        <button type="button" data-tml-close>إلغاء</button>

        <button type="button"
                class="tmc-primary"
                id="tmlConfirmAction">تأكيد</button>
    </footer>

</dialog>

@endcan

<style>
.tml-editor-dialog{
    width:min(820px,95vw)!important;
    max-height:90vh;
}

.tml-editor-dialog .rm-editor{
    padding:18px;
    margin:0;
    border:0;
    background:transparent;
}

.tml-editor-dialog .rm-form-grid{
    display:grid;
    gap:14px;
}

.tml-editor-dialog > header{
    position:sticky;
    top:0;
    z-index:5;
    background:var(--rm-surface,#fff);
}

.tml-editor-dialog .rm-editor[hidden]{
    display:none!important;
}

.tml-choice{
    align-items:flex-start!important;
}

.tml-choice span{
    display:grid;
    gap:6px;
}

.tml-choice small{
    font-size:12px;
    color:var(--rm-muted,#777);
    line-height:1.8;
}

.tml-danger{
    background:#a31240!important;
    border-color:#a31240!important;
    color:#fff!important;
}

.rm-card-actions{
    display:flex;
    flex-wrap:wrap;
    gap:5px;
}

.rm-card-actions .rm-icon-action{
    min-height:32px;
    white-space:nowrap;
}

@media(max-width:600px){
    .tml-editor-dialog .rm-form-grid{
        grid-template-columns:1fr;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded',()=>{

    const lifecycle = document.getElementById(
        'tmlLifecycle51052'
    );

    const editor = document.getElementById(
        'tmlEditor51052'
    );

    const confirmDialog = document.getElementById(
        'tmlConfirm51052'
    );

    for(const dialog of [
        lifecycle,editor,confirmDialog
    ]){
        if(!dialog)continue;

        document.body.appendChild(dialog);

        dialog.querySelectorAll('[data-tml-close]')
            .forEach(button=>{
                button.addEventListener(
                    'click',
                    ()=>dialog.close()
                );
            });
    }

    const form = document.getElementById(
        'tmlLifecycleForm'
    );

    document.querySelectorAll('[data-tml-open]')
        .forEach(button=>{

            button.addEventListener('click',()=>{


                form.reset();

                const archived =
                    new URLSearchParams(location.search)
                        .get('status') === 'archived';

                const restore = form.querySelector(
                    'input[name="operation"][value="restore"]'
                );

                const remove = form.querySelector(
                    'input[name="operation"][value="remove"]'
                );

                if (restore) {
                    restore.disabled = !archived;
                    restore.closest('label').hidden = !archived;
                    restore.checked = archived;
                }

                if (remove) {
                    remove.disabled = archived;
                    remove.closest('label').hidden = archived;
                    remove.checked = !archived;
                }

                form.action = button.dataset.url;

                document.getElementById(
                    'tmlName'
                ).textContent = button.dataset.name;

                document.getElementById(
                    'tmlExpected'
                ).value = button.dataset.active;

                lifecycle.showModal();

            });

        });

    let pendingForm = null;

    let approvedForm = null;

    document.querySelectorAll(
        '.rm-card-actions form[action*="toggle-availability"]'
    ).forEach(f=>{

        f.addEventListener('submit',event=>{

            if(approvedForm===f){
                approvedForm=null;
                return;
            }

            event.preventDefault();

            pendingForm=f;

            const card = f.closest('.rm-card');

            const name = card?.querySelector(
                'h3'
            )?.textContent?.trim() || '';

            const action = f.querySelector(
                'button[type=submit]'
            )?.textContent?.trim() || '';

            document.getElementById(
                'tmlConfirmMessage'
            ).textContent =
                'هل تريد '+action+' للمنتج: '+name+'؟';

            confirmDialog.showModal();

        });
    });

    document.getElementById('tmlConfirmAction')
        ?.addEventListener('click',()=>{

            if(!pendingForm)return;

            const current = pendingForm;

            pendingForm=null;

            approvedForm=current;

            confirmDialog.close();

            current.requestSubmit();

        });

    confirmDialog?.addEventListener('close',()=>{
        pendingForm=null;
    });

});
</script>


{{-- TISH-MENU-BULK-V51053 --}}

@can('restaurant_menu.manage')

<dialog id="tmbConfirm51053"
        class="tmc51051" dir="rtl">

    <header>
        <h2>تأكيد العملية الجماعية</h2>
        <button type="button" id="tmbClose">×</button>
    </header>

    <section>
        <p id="tmbMessage"></p>
        <p class="tmc-note">
            لن تتغير الأسعار أو الكميات المخزنية
            أو الطلبات السابقة.
        </p>
    </section>

    <footer>
        <button type="button" id="tmbCancel">
            إلغاء
        </button>
        <button type="button"
                class="tmc-primary"
                id="tmbConfirm">
            تأكيد التنفيذ
        </button>
    </footer>
</dialog>

@endcan

<style>
#tmbToolbar51053{
    display:flex;
    flex-wrap:wrap;
    align-items:center;
    gap:12px;
    padding:14px;
    margin:14px 0;
    border:1px solid #e7d7de;
    border-radius:12px;
    background:var(--rm-surface,#fff);
}

#tmbToolbar51053 label,.tmb-check{
    display:flex;
    align-items:center;
    gap:8px;
    font-weight:700;
    cursor:pointer;
}

#tmbToolbar51053 input,.tmb-check input{
    width:18px;
    height:18px;
    accent-color:#a31240;
}

#tmbToolbar51053 select{
    flex:1;
    min-width:180px;
}

#tmbToolbar51053 button:disabled{
    opacity:.45;
    cursor:not-allowed;
}

.tmb-check{
    padding:9px 12px;
    font-size:12px;
    border-bottom:1px solid #eadfe4;
}
</style>

<script>
document.addEventListener('DOMContentLoaded',()=>{

    const bar=document.getElementById('tmbToolbar51053');

    if(!bar)return;

    const el=id=>document.getElementById(id);

    const checks=[
        ...document.querySelectorAll('.tmb-item')
    ];

    const all=el('tmbSelectAll');
    const op=el('tmbOperation');
    const apply=el('tmbApply');

    const dialog=el('tmbConfirm51053');

    document.body.appendChild(dialog);

    let busy=false;

    function selected(){
        return checks.filter(x=>x.checked)
            .map(x=>Number(x.value));
    }

    function sync(){

        const n=selected().length;

        el('tmbCount').textContent=n+' محدد';

        all.checked=n>0&&n===checks.length;
        all.indeterminate=n>0&&n<checks.length;

        apply.disabled=busy||!n||!op.value;
    }

    all.addEventListener('change',()=>{
        checks.forEach(x=>x.checked=all.checked);
        sync();
    });

    checks.forEach(x=>{
        x.addEventListener('change',sync);
    });

    op.addEventListener('change',sync);

    function notify(message,error=false){

        const popup=el('tishMenuAlert51051');

        if(!popup)return;

        el('tmcAlertTitle').textContent=
            error?'تعذر تنفيذ العملية':'تمت العملية بنجاح';

        el('tmcAlertMessage').textContent=message;

        if(!popup.open)popup.showModal();
    }

    function updateCard(row){

        const card=document.querySelector(
            '.rm-card[data-tmb-id="'+row.id+'"]'
        );

        if(!card)return;

        const active=!!row.active;
        const available=!!row.available;
        const ready=active&&available&&row.product_active;

        card.classList.toggle('is-inactive',!active);

        const state=card.querySelector('.rm-live-state');

        if(state){
            state.classList.toggle('on',ready);
            state.classList.toggle('off',!ready);
            state.replaceChildren(
                document.createElement('i'),
                document.createTextNode(
                    ready?'جاهز للبيع':'غير متاح للبيع'
                )
            );
        }

        const dot=card.querySelector('.rm-availability-dot');

        if(dot){
            dot.classList.toggle('ok',available);
            dot.classList.toggle('off',!available);
            dot.title=available?'متاح في الفرع':'غير متاح في الفرع';
        }

        const channels=card.querySelectorAll(
            '.rm-channel-list > span'
        );

        [row.pos,row.qr,row.delivery]
            .forEach((value,index)=>{

                const channel=channels[index];

                if(!channel)return;

                const visible=
                    active&&row.product_active&&!!value;

                channel.classList.toggle(
                    'enabled',visible
                );

                const small=channel.querySelector('small');

                if(small){
                    small.textContent=visible?'ظاهر':'مخفي';
                }
            });

        const visibility=card.querySelector(
            '[data-tish-visibility]'
        );

        if(visibility){

            for(const key of [
                'active','available','pos','qr','delivery',

                'snapshot','addonQr','addonPos'
            ]){
                visibility.dataset[key]=String(row[key]);
            }
        }

        const lifecycle=card.querySelector('[data-tml-open]');

        if(lifecycle){
            lifecycle.dataset.active=String(row.active);
        }

        const form=card.querySelector(
            'form[action*="toggle-availability"]'
        );

        const toggle=form?.querySelector('button[type=submit]');

        if(toggle){

            toggle.classList.toggle('danger',available);
            toggle.classList.toggle('success',!available);

            const svg=toggle.querySelector('svg');

            toggle.replaceChildren();

            if(svg)toggle.appendChild(svg);

            toggle.append(
                available?' إيقاف مؤقت':' إتاحة للبيع'
            );
        }

        const editor=card.querySelector('.rm-editor');

        if(editor){

            const fields={
                is_active:row.active,
                is_available:row.available,
                show_in_pos:row.pos,
                show_in_qr:row.qr,
                show_in_delivery:row.delivery
            };

            for(const [name,value] of Object.entries(fields)){

                const input=editor.querySelector(
                    'input[type="checkbox"][name="'+name+'"]'
                );

                if(input)input.checked=!!value;
            }
        }
    }

    apply.addEventListener('click',()=>{

        if(busy||!selected().length||!op.value)return;

        el('tmbMessage').textContent=
            'تنفيذ '+op.selectedOptions[0].textContent+
            ' على '+selected().length+' صنف؟';

        dialog.showModal();
    });

    el('tmbClose').onclick=()=>dialog.close();
    el('tmbCancel').onclick=()=>dialog.close();

    el('tmbConfirm').onclick=async()=>{

        if(busy)return;

        busy=true;
        sync();

        el('tmbConfirm').disabled=true;

        try{

            const response=await fetch(bar.dataset.url,{
                method:'POST',
                credentials:'same-origin',
                headers:{
                    'Accept':'application/json',
                    'Content-Type':'application/json',
                    'X-CSRF-TOKEN':bar.dataset.csrf
                },
                body:JSON.stringify({
                    location_id:Number(bar.dataset.location),
                    items:selected(),
                    operation:op.value,
                    confirmed:true
                })
            });

            const result=await response.json();

            if(!response.ok||!result.success){

                throw new Error(
                    result.message||'تعذر تحديث المنتجات.'
                );
            }

            result.items.forEach(updateCard);

            checks.forEach(x=>x.checked=false);

            dialog.close();

            notify(result.message);

        }catch(error){

            dialog.close();

            notify(
                'تعذر تأكيد نتيجة الحفظ. حدّث الصفحة قبل إعادة المحاولة. '+error.message,
                true
            );

        }finally{

            busy=false;

            el('tmbConfirm').disabled=false;

            sync();
        }
    };

    sync();
});
</script>


{{-- TISH-MENU-DELETE-FIX-V510544 --}}

<style>
#tishMenuAlert51051 {
    z-index:2147483647!important;
}

#tishMenuAlert51051::backdrop {
    background:rgba(30,10,20,.65)!important;
    backdrop-filter:blur(3px);
}

#tishMenuAlert51051 header,
#tishMenuAlert51051 footer,
#tishMenuAlert51051 section {
    background:var(--rm-surface,#fff);
}

#tishMenuAlert51051 section {
    white-space:pre-line;
    line-height:1.9;
    font-size:14px;
}

.tml-choice[hidden] {
    display:none!important;
}

.tmc51051 button:disabled {
    opacity:.5;
    cursor:not-allowed;
}
</style>

<script>
document.addEventListener('DOMContentLoaded',()=>{

    const alertPopup=document.getElementById(
        'tishMenuAlert51051'
    );

    if(!alertPopup)return;

    function bringAlertToFront(){

        if(!alertPopup.open)return;

        const otherDialogs=[
            ...document.querySelectorAll('dialog[open]')
        ].filter(d=>d!==alertPopup);

        if(otherDialogs.length){

            alertPopup.close();
            alertPopup.showModal();
        }
    }

    setTimeout(bringAlertToFront,80);

    const lifecycle=document.getElementById(
        'tmlLifecycleForm'
    );

    lifecycle?.addEventListener('submit',()=>{

        const button=lifecycle.querySelector(
            'button[type="submit"]'
        );

        if(button){
            button.disabled=true;
            button.textContent='جاري التنفيذ...';
        }
    });

    window.addEventListener('pageshow',()=>{

        const button=lifecycle?.querySelector(
            'button[type="submit"]'
        );

        if(button){
            button.disabled=false;
            button.textContent='تأكيد الإجراء';
        }

        setTimeout(bringAlertToFront,80);
    });

});
</script>


{{-- TISH-MENU-MODAL-FIX-V510545 --}}

<style>
dialog.tmc51051[open]{
    position:fixed!important;
    inset:0!important;
    margin:auto!important;
    height:fit-content;
    max-width:94vw!important;
    max-height:88dvh!important;
    transform:none!important;
    overflow:auto!important;
}

#tmlLifecycle51052,
#tishMenuAlert51051,
#tmlConfirm51052{
    width:min(470px,94vw)!important;
}

dialog.tmc51051::backdrop{
    background:rgba(30,12,21,.58)!important;
    backdrop-filter:blur(3px);
}

#tmlLifecycle51052 header,
#tmlLifecycle51052 footer{
    background:var(--rm-surface,#fff);
}

#tmlLifecycle51052 button:disabled{
    opacity:.55;
    cursor:wait;
}

#tishMenuAlert51051 section{
    white-space:pre-line;
    line-height:1.9;
}
</style>

<script>
(function(){

    function init(){

        const form=document.getElementById(
            'tmlLifecycleForm'
        );

        const modal=document.getElementById(
            'tmlLifecycle51052'
        );

        if(!form||!modal)return;

        let submitting=false;

        const button=form.querySelector(
            'button[type="submit"]'
        );

        function reset(){

            submitting=false;

            if(button){
                button.disabled=false;
                button.textContent='تأكيد الإجراء';
            }
        }

        function submitOnce(event){

            if(event){
                event.preventDefault();
                event.stopImmediatePropagation();
            }

            if(submitting)return;

            if(!form.reportValidity()){
                reset();
                return;
            }

            submitting=true;

            if(button){
                button.disabled=true;
                button.textContent='جاري التنفيذ...';
            }

            if(modal.open){
                modal.close();
            }

            try{

                // The user already confirmed inside
                // the lifecycle dialog.
                // Submit without a second global prompt.

                HTMLFormElement.prototype.submit.call(form);

            }catch(error){

                reset();

                const alertPopup=document.getElementById(
                    'tishMenuAlert51051'
                );

                document.getElementById(
                    'tmcAlertTitle'
                ).textContent='تعذر تنفيذ العملية';

                document.getElementById(
                    'tmcAlertMessage'
                ).textContent='تعذر إرسال الطلب. حاول مرة أخرى.';

                if(alertPopup&&!alertPopup.open){
                    alertPopup.showModal();
                }
            }
        }

        // Scope the exception strictly to this form.

        document.addEventListener('submit',event=>{

            if(event.target===form){
                submitOnce(event);
            }

        },true);

        document.addEventListener('click',event=>{

            const target=event.target;

            if(!(target instanceof Element))return;

            const clicked=target.closest(
                '#tmlLifecycleForm button[type="submit"]'
            );

            if(clicked){
                submitOnce(event);
            }

        },true);

        window.addEventListener('pageshow',reset);

        reset();
    }

    if(document.readyState==='loading'){
        document.addEventListener(
            'DOMContentLoaded',init
        );
    }else{
        init();
    }

})();
</script>

<style>
/* TISH-MENU-EDITOR-V510585 */

[id^="rmEditor"] {
    --editor-accent:#861334;
    --editor-border:#ded5d9;
    --editor-text:#251c21;
    direction:rtl;
    color:var(--editor-text);
}

[id^="rmEditor"] .rm-form-grid {
    display:grid!important;
    grid-template-columns:repeat(2,minmax(0,1fr))!important;
    gap:17px 16px!important;
    align-items:start!important;
}

[id^="rmEditor"] .rm-form-grid > div {
    min-width:0!important;
}

[id^="rmEditor"] .rm-wide {
    grid-column:1/-1!important;
}

[id^="rmEditor"] .rm-form-grid label:not(.rm-check) {
    display:block!important;
    width:auto!important;
    height:auto!important;
    min-height:0!important;
    padding:0!important;
    margin:0 0 7px!important;
    border:0!important;
    border-radius:0!important;
    background:transparent!important;
    box-shadow:none!important;
    font-size:13px!important;
    font-weight:750!important;
    line-height:1.5!important;
    color:#34232b!important;
}

[id^="rmEditor"] .rm-control {
    display:block!important;
    width:100%!important;
    min-width:0!important;
    box-sizing:border-box!important;
    min-height:44px!important;
    height:auto!important;
    padding:10px 12px!important;
    border:1px solid var(--editor-border)!important;
    border-radius:9px!important;
    background:#fff!important;
    color:var(--editor-text)!important;
    font-family:inherit!important;
    font-size:13px!important;
    line-height:1.6!important;
    opacity:1!important;
    box-shadow:none!important;
}

[id^="rmEditor"] .rm-control:focus {
    outline:none!important;
    border-color:var(--editor-accent)!important;
    box-shadow:0 0 0 3px #86133415!important;
}

[id^="rmEditor"] input[name="display_name"] {
    direction:ltr!important;
    text-align:left!important;
}

[id^="rmEditor"] input[name="selling_price"],
[id^="rmEditor"] input[name="sort_order"] {
    direction:ltr!important;
    text-align:right!important;
    font-variant-numeric:tabular-nums;
}

[id^="rmEditor"] small {
    display:block;
    margin-top:6px;
    font-size:11px!important;
    line-height:1.65!important;
    color:#74666e!important;
}

[id^="rmEditor"] textarea {
    min-height:85px!important;
    resize:vertical;
}

[id^="rmEditor"] input[type="file"] {
    background:#faf7f8!important;
    border:1px dashed #bcaab2!important;
    min-height:54px!important;
    padding:10px!important;
}

[id^="rmEditor"] input[type="file"]::file-selector-button {
    border:0;
    border-radius:7px;
    background:#861334;
    color:#fff;
    font:inherit;
    font-weight:700;
    padding:8px 13px;
    margin-inline-end:8px;
    cursor:pointer;
}

[id^="rmEditor"] .rm-check {
    display:flex!important;
    align-items:center!important;
    gap:8px!important;
    min-height:40px;
    padding:9px 11px!important;
    border:1px solid #e6dce0!important;
    border-radius:8px!important;
    background:#faf7f8!important;
    font-size:12px!important;
    font-weight:600!important;
}

[id^="rmEditor"] input[type="checkbox"] {
    accent-color:#861334;
    width:17px!important;
    height:17px!important;
    flex:none;
}

[id^="rmEditor"] .rm-btn {
    border-radius:9px!important;
    min-height:42px!important;
    font-weight:750!important;
    padding:10px 18px!important;
}

[id^="rmEditor"] button[type="submit"].rm-btn {
    background:#861334!important;
    color:#fff!important;
    border-color:#861334!important;
}

[id^="rmEditor"] .rm-modal-head {
    border-bottom:1px solid #eadfe3!important;
    padding:16px 20px!important;
}

[id^="rmEditor"] .rm-modal-body {
    padding:20px!important;
}

@media(max-width:600px) {
    [id^="rmEditor"] .rm-form-grid {
        grid-template-columns:minmax(0,1fr)!important;
        gap:13px!important;
    }

    [id^="rmEditor"] .rm-modal-body {
        padding:14px!important;
    }
}
</style>

<style>
/* TISH-MENU-EDITOR-V510586 */

#tmlEditor51052[open] {
    display:flex!important;
    flex-direction:column!important;
    width:min(880px,96vw)!important;
    max-height:90vh!important;
    max-height:90dvh!important;
    overflow:hidden!important;
    padding:0!important;
}

#tmlEditor51052 > header {
    flex:0 0 auto!important;
    padding:12px 20px!important;
    background:#fff!important;
}

#tmlEditor51052 > [data-tml-editor-slot] {
    flex:1 1 auto;
    min-height:0;
    overflow-y:auto!important;
    overscroll-behavior:contain;
}

#tmlEditor51052 .rm-editor {
    padding:14px 18px 0!important;
    margin:0!important;
    border:0!important;
}

#tmlEditor51052 .tme-summary {
    display:flex;
    align-items:center;
    gap:14px;
    padding:12px;
    margin-bottom:14px;
    border:1px solid #eadfe3;
    border-radius:12px;
    background:#faf7f8;
}

#tmlEditor51052 .tme-image {
    width:78px;
    height:78px;
    flex:0 0 78px;
    display:grid;
    place-items:center;
    overflow:hidden;
    border-radius:10px;
    background:#f1e9ec;
}

#tmlEditor51052 .tme-image img {
    width:100%;
    height:100%;
    object-fit:contain;
}

#tmlEditor51052 .tme-image [hidden] {
    display:none!important;
}

#tmlEditor51052 .tme-image span {
    font-size:11px;
    color:#74666e;
}

#tmlEditor51052 .tme-summary-info {
    display:grid;
    gap:4px;
    min-width:0;
}

#tmlEditor51052 .tme-summary-info strong {
    font-size:17px;
    color:#251c21;
}

#tmlEditor51052 .tme-summary-info b {
    font-size:15px;
    color:#861334;
}

#tmlEditor51052 .tme-section {
    font-size:14px;
    font-weight:800;
    color:#861334;
    background:#f8f3f5;
    border-inline-start:3px solid #861334;
    padding:8px 12px;
    border-radius:6px;
    margin:4px 0;
}

#tmlEditor51052 .rm-form-grid {
    gap:11px 14px!important;
}

#tmlEditor51052 .rm-control {
    min-height:40px!important;
    padding:8px 11px!important;
    font-size:14px!important;
}

#tmlEditor51052 textarea {
    min-height:65px!important;
}

#tmlEditor51052 .rm-checks {
    display:grid!important;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:8px!important;
    margin:10px 0 14px!important;
}

#tmlEditor51052 .rm-checks .rm-check {
    width:100%;
    box-sizing:border-box;
    min-height:38px!important;
    font-size:12px!important;
}

#tmlEditor51052 .rm-editor-actions {
    position:sticky!important;
    bottom:0!important;
    z-index:20!important;
    display:flex!important;
    gap:10px!important;
    margin:12px -18px 0!important;
    padding:12px 18px!important;
    background:#fff!important;
    border-top:1px solid #eadfe3;
    box-shadow:0 -5px 15px rgba(0,0,0,.05);
}

#tmlEditor51052 .rm-editor-actions button {
    min-width:110px;
}

#tmlEditor51052 .rm-editor-actions button[type="submit"] {
    flex:1;
}

@media(max-width:600px) {
    #tmlEditor51052 .rm-checks {
        grid-template-columns:repeat(2,minmax(0,1fr));
    }

    #tmlEditor51052 .rm-form-grid {
        grid-template-columns:minmax(0,1fr)!important;
    }
}
</style>


<style>
/* TISH-MENU-EDITOR-V510587 */

#tmlEditor51052[open] {
    width:min(1000px,96vw)!important;
    max-height:94vh!important;
    max-height:94dvh!important;
}

#tmlEditor51052 > header {
    padding:9px 16px!important;
}

#tmlEditor51052 .rm-editor {
    padding:10px 16px 0!important;
}

#tmlEditor51052 .tme-summary {
    display:grid!important;
    grid-template-columns:64px minmax(120px,1fr) minmax(0,1.5fr);
    gap:12px!important;
    padding:8px 12px!important;
    margin-bottom:8px!important;
}

#tmlEditor51052 .tme-image {
    width:64px!important;
    height:64px!important;
}

#tmlEditor51052 .tme-media-controls {
    min-width:0;
    display:grid;
    gap:4px;
}

#tmlEditor51052 .tme-upload label {
    display:block;
    font-size:12px!important;
    font-weight:700;
    margin-bottom:4px;
}

#tmlEditor51052 .tme-upload input {
    width:100%;
    min-width:0;
    box-sizing:border-box;
    font-size:12px!important;
    padding:5px!important;
}

#tmlEditor51052 .tme-section {
    padding:5px 10px!important;
    margin:2px 0!important;
    font-size:13px!important;
}

#tmlEditor51052 .rm-form-grid {
    gap:7px 12px!important;
}

#tmlEditor51052 .rm-form-grid label {
    margin-bottom:3px!important;
    font-size:13px!important;
}

#tmlEditor51052 .rm-control {
    min-height:36px!important;
    height:auto!important;
    padding:6px 10px!important;
    font-size:14px!important;
}

#tmlEditor51052 small {
    font-size:11px!important;
    line-height:1.5!important;
}

#tmlEditor51052 textarea.rm-control {
    min-height:48px!important;
    height:48px!important;
}

#tmlEditor51052 .rm-checks {
    gap:6px!important;
    margin:6px 0 8px!important;
}

#tmlEditor51052 .rm-checks .rm-check {
    min-height:32px!important;
    padding:5px 9px!important;
}

#tmlEditor51052 .rm-editor-actions {
    margin:8px -16px 0!important;
    padding:9px 16px!important;
    justify-content:flex-start!important;
}

#tmlEditor51052 .rm-editor-actions button[type="submit"] {
    flex:0 1 190px!important;
}

@media(max-width:600px) {
    #tmlEditor51052 .tme-summary {
        grid-template-columns:60px minmax(0,1fr)!important;
    }

    #tmlEditor51052 .tme-media-controls {
        grid-column:1/-1;
    }

    #tmlEditor51052 .rm-editor-actions button[type="submit"] {
        flex:1!important;
    }
}

</style>

@endsection
