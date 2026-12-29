@extends('layouts.app')
@section('title', 'المنتجات')
@php
    $currencySymbol = app(\App\Services\PrintThemeService::class)
        ->settings()['currency_symbol'];
@endphp

@push('styles')
<style>
    .table-barcode-preview {
        width: 150px;
        direction: ltr;
        text-align: center;
    }

    .table-barcode-svg {
        display: block;
        width: 150px;
        height: 48px;
        background: #fff;
        border-radius: 4px;
    }

    .table-barcode-number {
        margin-top: .15rem;
        font-family: monospace;
        font-size: .65rem;
        font-weight: 600;
        letter-spacing: .08em;
        color: var(--text-muted);
    }

    .table-barcode-invalid {
        display: none;
        color: #b42318;
        font-size: .7rem;
        direction: rtl;
    }

    .products-filter-card{
        margin-bottom:1rem;
        padding:1rem;
        background:var(--card-bg,#fff);
        border:1px solid var(--border);
        border-radius:16px;
        box-shadow:0 3px 12px rgba(15,23,42,.04);
    }

    .products-filter-form{
        display:grid;
        gap:1rem;
    }

    .products-filter-main{
        display:grid;
        grid-template-columns:minmax(260px,1.6fr) repeat(3,minmax(150px,1fr));
        gap:.75rem;
        align-items:end;
    }

    .products-filter-search,
    .products-filter-field{
        min-width:0;
    }

    .products-filter-label{
        display:block;
        margin-bottom:.4rem;
        font-size:.72rem;
        font-weight:800;
        color:var(--text-muted);
    }

    .products-search-wrap{
        position:relative;
    }

    .products-search-wrap svg{
        position:absolute;
        top:50%;
        right:.85rem;
        width:18px;
        height:18px;
        transform:translateY(-50%);
        color:var(--text-muted);
        pointer-events:none;
    }

    .products-search-wrap .form-input{
        padding-right:2.55rem;
    }

    .products-filter-footer{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:1rem;
        padding-top:.85rem;
        border-top:1px solid var(--border);
    }

    .products-active-filters{
        color:var(--text-muted);
        font-size:.7rem;
        font-weight:700;
    }

    .products-filter-actions{
        display:flex;
        gap:.55rem;
        flex-wrap:wrap;
    }

    @media(max-width:1280px){
        .products-filter-main{
            grid-template-columns:repeat(3,minmax(0,1fr));
        }

        .products-filter-search{
            grid-column:span 2;
        }
    }

    @media(max-width:760px){
        .products-filter-card{
            padding:.85rem;
            border-radius:14px;
        }

        .products-filter-main{
            grid-template-columns:1fr;
        }

        .products-filter-search{
            grid-column:auto;
        }

        .products-filter-footer{
            align-items:stretch;
            flex-direction:column;
        }

        .products-filter-actions{
            display:grid;
            grid-template-columns:1fr 1fr;
        }

        .products-filter-actions .btn{
            width:100%;
        }
    }
</style>
@endpush

@section('content')
<div class="page-actions" id="productsPageHeader">
    <div class="page-actions-title">المنتجات</div>
    <div class="action-btns">
        @can('products.update')
        @if(Route::has('catalog.index'))
        <a href="{{ route('catalog.index') }}" class="btn btn-outline">
            إعدادات المنتجات
        </a>
        @endif
        @endcan
        @can('products.create')
        <a href="#productCreateModal" class="btn btn-gold" id="openProductCreateModalButton">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            إضافة منتج
        </a>
        @endcan
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success" style="margin-bottom:1rem">{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger" style="margin-bottom:1rem">{{ session('error') }}</div>
@endif

<div class="products-filter-card">
    <form method="GET" action="{{ route('products.index') }}" class="products-filter-form">
        <div class="products-filter-main">
            <div class="products-filter-search">
                <label class="products-filter-label">بحث</label>
                <div class="products-search-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"/>
                        <path d="m21 21-4.35-4.35"/>
                    </svg>
                    <input
                        type="search"
                        name="q"
                        class="form-input"
                        placeholder="اسم المنتج / SKU / الباركود"
                        value="{{ request('q') }}"
                    >
                </div>
            </div>

            @if($filterLocations->isNotEmpty())
                <div class="products-filter-field">
                    <label class="products-filter-label">الفرع / المصنع</label>
                    <select name="location_id" class="form-select">
                        <option value="">كل الفروع والمصانع</option>
                        @foreach($filterLocations as $filterLocation)
                            <option
                                value="{{ $filterLocation->id }}"
                                @selected(
                                    (string) request('location_id')
                                    === (string) $filterLocation->id
                                )
                            >
                                {{ $filterLocation->name }}
                                — {{ $filterLocation->isFactory() ? 'مصنع' : 'فرع' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="products-filter-field">
                <label class="products-filter-label">الفئة</label>
                <select name="category_id" class="form-select">
                    <option value="">كل الفئات</option>
                    @foreach($categories as $category)
                        <option
                            value="{{ $category->id }}"
                            @selected(
                                (string) request('category_id')
                                === (string) $category->id
                            )
                        >
                            {{ $category->name_ar ?? $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="products-filter-field">
                <label class="products-filter-label">الحالة</label>
                <select name="status" class="form-select">
                    <option value="">كل الحالات</option>
                    <option value="active" @selected(request('status') === 'active')>نشط</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>معطل</option>
                </select>
            </div>

        </div>

        <div class="products-filter-footer">
            <div class="products-active-filters">
                @if(request()->hasAny(['q','location_id','category_id','status']))
                    <span>الفلاتر الحالية مطبقة — الترتيب تلقائي من الأقدم إلى الأحدث</span>
                @else
                    <span>جميع المنتجات مرتبة تلقائيًا حسب تاريخ إضافتها من الأقدم إلى الأحدث</span>
                @endif
            </div>

            <div class="products-filter-actions">
                <a href="{{ route('products.index', ['reset_filters' => 1]) }}" class="btn btn-outline">
                    مسح الفلاتر
                </a>
                <button class="btn btn-gold" type="submit">
                    تطبيق الفلاتر
                </button>
            </div>
        </div>
    </form>
</div>

<div class="table-wrap">
    <table class="data-table" id="productsTable">
        <thead>
            <tr>
                <th style="width:64px">الصورة</th>
                <th>الاسم</th>
                <th>الفئة</th>
                @if($brands->isNotEmpty())<th>العلامة</th>@endif
                @if($variantsEnabled)<th>النوع / المتغيرات</th>@endif
                <th>SKU</th>
                <th style="width:170px">الباركود</th>
                <th>الوحدة</th>
                <th>التوفر</th>
                <th>السعر الأساسي</th>
                <th>الحالة</th>
                <th>الإجراءات</th>
            </tr>
        </thead>
        <tbody>
        @forelse($products as $product)
            <tr>
                <td>
                    @if($productImageUrl = \App\Support\PublicImageUrl::url($product->image))
                        <img src="{{ \App\Support\PublicImageUrl::small($productImageUrl, \App\Support\PublicImageUrl::srcset($productImageUrl)) }}" alt="{{ $product->name }}" loading="lazy" decoding="async" width="44" height="44" style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid var(--border)">
                    @else
                        <div style="width:44px;height:44px;border-radius:8px;background:var(--surface);border:1px solid var(--border);display:flex;align-items:center;justify-content:center">
                            <svg viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="1.5" style="width:20px;height:20px"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
                        </div>
                    @endif
                </td>
                <td>
                    <strong>{{ $product->name_ar ?? $product->name }}</strong>
                    @if($product->name_ar)<div style="font-size:.75rem;color:var(--text-muted)">{{ $product->name }}</div>@endif
                </td>
                <td>{{ $product->category?->name_ar ?? $product->category?->name ?? '—' }}</td>
                @if($brands->isNotEmpty())
                    <td>{{ $product->brand?->displayName() ?? '—' }}</td>
                @endif
                @if($variantsEnabled)<td><span class="badge {{ ($product->product_type?->value ?? 'standard') === 'variant' ? 'badge-active' : 'badge-pending' }}">{{ ($product->product_type?->value ?? 'standard') === 'variant' ? 'متغير' : 'عادي' }}</span>@if($product->variants_count)<div style="font-size:.7rem;color:var(--text-muted);margin-top:.25rem">{{ $product->variants_count }} متغير</div>@endif</td>@endif
                <td><code>{{ $product->sku }}</code></td>
                <td>
                    @if($product->barcode)
                        <div class="table-barcode-preview">
                            <svg
                                class="table-barcode-svg js-ean13-barcode"
                                data-ean13="{{ $product->barcode }}"
                                viewBox="0 0 117 58"
                                role="img"
                                aria-label="باركود {{ $product->barcode }}"
                            ></svg>
                            <div class="table-barcode-invalid js-barcode-error">باركود غير صالح</div>
                            <div class="table-barcode-number">{{ $product->barcode }}</div>
                        </div>
                    @else
                        <span style="color:var(--text-muted)">—</span>
                    @endif
                </td>
                <td>{{ $product->unitDefinition?->displayName() ?? $product->unit }}</td>
                <td>
                    @if($product->locationProducts->isNotEmpty())
                        <div style="display:flex;gap:.25rem;flex-wrap:wrap">
                            @foreach($product->locationProducts->where('is_available', true)->take(3) as $locationProduct)
                                <span class="badge badge-blue">{{ $locationProduct->location?->name_ar ?? $locationProduct->location?->name ?? '—' }}</span>
                            @endforeach
                            @if($product->locationProducts->where('is_available', true)->count() > 3)
                                <span class="badge">+{{ $product->locationProducts->where('is_available', true)->count() - 3 }}</span>
                            @endif
                        </div>
                    @else
                        <span style="color:var(--text-muted)">غير مربوط بموقع</span>
                    @endif
                </td>
                <td>
                    {{ $currencySymbol }}{{ number_format((float)$product->base_selling_price, 2) }}
                    @foreach($product->locationProducts->where('is_available', true) as $priceLink)
                        @if($priceLink->local_selling_price !== null && (float) $priceLink->local_selling_price !== (float) $product->base_selling_price)
                            <small style="display:block;color:var(--text-muted)">
                                {{ $priceLink->location?->name }}: {{ $currencySymbol }}{{ number_format((float) $priceLink->local_selling_price, 2) }} (خاص)
                            </small>
                        @endif
                    @endforeach
                </td>
                <td><span class="badge {{ $product->is_active ? 'badge-active' : 'badge-inactive' }}">{{ $product->is_active ? 'نشط' : 'معطل' }}</span></td>
                <td>
                    <div class="actions">
                        <a href="{{ route('products.show', [$product, 'return_query' => http_build_query(request()->only(['q', 'category_id', 'status', 'location_id', 'page']))]) }}" class="btn btn-ghost btn-sm">عرض</a>

                        @can('products.update')
                            <a href="{{ route('products.edit', [$product, 'return_query' => http_build_query(request()->only(['q', 'category_id', 'status', 'location_id', 'page']))]) }}" class="btn btn-outline btn-sm">تعديل</a>
                        @endcan

                        @if($isAdmin ?? false)
                            <form
                                action="{{ route('products.destroy', $product) }}"
                                method="POST"
                                class="product-delete-form"
                                data-product-name="{{ $product->name_ar ?: $product->name }}"
                                data-confirm-title="تأكيد حذف المنتج"
                                data-confirm-type="danger"
                                data-confirm-text="حذف المنتج"
                                data-confirm="حذف «{{ $product->name_ar ?: $product->name }}» من الكتالوج؟ سيتم إخفاء المنتج من القوائم مع بقاء الطلبات والتقارير والسجلات السابقة محفوظة."
                            >
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="return_query" value="{{ http_build_query(request()->only(['q', 'category_id', 'status', 'location_id', 'page'])) }}">

                                <button
                                    type="submit"
                                    class="btn btn-sm product-delete-btn"
                                >
                                    حذف
                                </button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            @php
                $emptyColspan = 10
                    + ($variantsEnabled ? 1 : 0)
                    + ($brands->isNotEmpty() ? 1 : 0);
            @endphp
            <tr>
                <td colspan="{{ $emptyColspan }}">
                    <div class="empty-state-sm">لا توجد منتجات مطابقة للفلاتر الحالية.</div>
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>


 <div>
    {{ $products->withQueryString()->links() }}
    </div>


@can('products.create')
<div id="productCreateModal" class="product-create-modal" aria-hidden="true">
    <div class="product-create-dialog" role="dialog" aria-modal="true" aria-labelledby="productCreateModalTitle">
        <div class="product-create-header">
            <div>
                <span class="product-create-eyebrow">المنتجات</span>
                <h3 id="productCreateModalTitle">إضافة منتج جديد</h3>
                <p>أدخل بيانات المنتج واربطه بالفروع أو المصنع، وسيتم إنشاء SKU والباركود تلقائيًا.</p>
            </div>

            <a href="#productsPageHeader" class="product-create-close" id="closeProductCreateModalButton" aria-label="إغلاق" onclick="return closeProductCreateModal();">×</a>
        </div>

        <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data" class="product-create-form">
            @csrf
            <input type="hidden" name="return_query" value="{{ http_build_query(request()->only(['q', 'category_id', 'status', 'location_id', 'page'])) }}">

            <div class="product-create-body">
                @include('admin.products._form', [
                    'product' => null,
                    'categories' => $createCategories,
                    'locations' => $locations,
                    'managedLocation' => $managedLocation,
                    'canManageLocations' => $canManageLocations,
                    'units' => $units,
                    'brands' => $brands,
                    'variantsEnabled' => $variantsEnabled,
                ])
            </div>

            <div class="product-create-footer">
                <a href="#productsPageHeader" class="btn btn-ghost" id="cancelProductCreateModalButton" onclick="return closeProductCreateModal();">إلغاء</a>
                <button type="submit" class="btn btn-gold">حفظ المنتج</button>
            </div>
        </form>
    </div>
</div>
@endcan

@push('styles')
<style>
.product-delete-form{display:inline-flex;margin:0}
.product-delete-btn{
    border:1px solid #fecaca;
    background:#fff;
    color:#b91c1c;
}
.product-delete-btn:hover{
    background:#fef2f2;
    border-color:#fca5a5;
}
.product-create-modal{
    position:fixed;
    inset:0;
    z-index:99999;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:1rem;
    background:rgba(15,23,42,.62);
    backdrop-filter:blur(3px);
    opacity:0;
    visibility:hidden;
    pointer-events:none;
    transition:.18s ease;
    overscroll-behavior:contain;
}
.product-create-modal.is-open,
.product-create-modal:target{
    opacity:1;
    visibility:visible;
    pointer-events:auto;
}
.product-create-dialog{
    width:min(1120px,96vw);
    height:min(88vh,900px);
    max-height:88vh;
    display:grid;
    grid-template-rows:auto minmax(0,1fr);
    background:var(--card-bg,#fff);
    border:1px solid var(--border);
    border-radius:18px;
    box-shadow:0 24px 70px rgba(0,0,0,.28);
    overflow:hidden;
    transform:translateY(16px) scale(.985);
    transition:.18s ease;
}
.product-create-modal.is-open .product-create-dialog,
.product-create-modal:target .product-create-dialog{
    transform:translateY(0) scale(1);
}
.product-create-header{
    flex:0 0 auto;
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:1rem;
    padding:1.15rem 1.3rem;
    border-bottom:1px solid var(--border);
}
.product-create-eyebrow{
    display:block;
    margin-bottom:.2rem;
    color:var(--gold);
    font-size:.68rem;
    font-weight:900;
}
.product-create-header h3{
    margin:0;
    font-size:1.1rem;
    font-weight:900;
}
.product-create-header p{
    margin:.35rem 0 0;
    color:var(--text-muted);
    font-size:.75rem;
}
.product-create-close{
    text-decoration:none;
    width:40px;
    height:40px;
    flex:0 0 40px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    border:1px solid var(--border);
    border-radius:50%;
    background:var(--surface,#fff);
    color:var(--text-muted);
    font-size:1.5rem;
    line-height:1;
    cursor:pointer;
}
.product-create-form{
    min-height:0;
    display:grid;
    grid-template-rows:minmax(0,1fr) auto;
}
.product-create-body{
    min-height:0;
    overflow-y:auto;
    overflow-x:hidden;
    padding:1.2rem 1.3rem 2rem;
    overscroll-behavior:contain;
    scrollbar-gutter:stable;
    scrollbar-width:thin;
}
.product-create-body::-webkit-scrollbar{
    width:10px;
}
.product-create-body::-webkit-scrollbar-track{
    background:transparent;
}
.product-create-body::-webkit-scrollbar-thumb{
    background:rgba(100,116,139,.45);
    border-radius:999px;
    border:2px solid transparent;
    background-clip:padding-box;
}
.product-create-footer{
    display:flex;
    justify-content:flex-end;
    gap:.65rem;
    padding:1rem 1.3rem;
    border-top:1px solid var(--border);
    background:var(--off-white);
    position:sticky;
    bottom:0;
    z-index:2;
}
@media(max-width:720px){
    .product-create-modal{
        padding:max(.35rem, env(safe-area-inset-top, 0px))
            max(.35rem, env(safe-area-inset-right, 0px))
            max(.35rem, env(safe-area-inset-bottom, 0px))
            max(.35rem, env(safe-area-inset-left, 0px));
        align-items:stretch;
    }
    .product-create-dialog{
        width:100%;
        height:calc(100dvh - .7rem - env(safe-area-inset-top, 0px) - env(safe-area-inset-bottom, 0px));
        max-height:calc(100dvh - .7rem - env(safe-area-inset-top, 0px) - env(safe-area-inset-bottom, 0px));
        border-radius:14px;
    }
    .product-create-header{
        padding:1rem;
    }
    .product-create-body{
        padding:1rem 1rem 1.5rem;
    }
    .product-create-body :is(input:not([type="checkbox"]):not([type="radio"]), select, textarea) {
        font-size:16px !important;
        min-height:44px;
    }
    .product-create-footer{
        flex-direction:column-reverse;
        padding:.85rem 1rem;
    }
    .product-create-footer .btn{
        width:100%;
    }
}
</style>
@endpush

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.js-ean13-barcode').forEach(renderEan13Barcode);

    @if($errors->any())
        openProductCreateModal();
    @endif
});

let productCreateTrigger = null;

function openProductCreateModal() {
    const modal = document.getElementById('productCreateModal');
    if (!modal) return;

    productCreateTrigger = document.activeElement;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';

    const body = modal.querySelector('.product-create-body');
    if (body) body.scrollTop = 0;

    const firstInput = modal.querySelector('input[name="name"]');
    if (firstInput) setTimeout(() => firstInput.focus(), 80);
}

function closeProductCreateModal() {
    const modal = document.getElementById('productCreateModal');

    if (modal) {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
    }

    document.body.style.overflow = '';

    if (productCreateTrigger?.isConnected) productCreateTrigger.focus({preventScroll:true});
    productCreateTrigger = null;

    if (window.location.hash === '#productCreateModal') {
        if (window.history && window.history.replaceState) {
            window.history.replaceState(
                null,
                document.title,
                window.location.pathname + window.location.search
            );
        } else {
            window.location.hash = '';
        }
    }

    return false;
}

document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('productCreateModal');
    const openButton = document.getElementById('openProductCreateModalButton');
    const closeButton = document.getElementById('closeProductCreateModalButton');
    const cancelButton = document.getElementById('cancelProductCreateModalButton');

    if (openButton) {
        openButton.addEventListener('click', function(event) {
            event.preventDefault();
            openProductCreateModal();
        });
    }

    if (closeButton) {
        closeButton.addEventListener('click', function(event) {
            event.preventDefault();
            closeProductCreateModal();
        });
    }

    if (cancelButton) {
        cancelButton.addEventListener('click', function(event) {
            event.preventDefault();
            closeProductCreateModal();
        });
    }

    if (modal) {
        modal.addEventListener('click', function(event) {
            if (event.target === modal) {
                closeProductCreateModal();
            }
        });
    }
});

document.addEventListener('keydown', function(event) {
    const modal = document.getElementById('productCreateModal');
    if (!modal?.classList.contains('is-open')) return;

    if (event.key === 'Escape') {
        event.preventDefault();
        closeProductCreateModal();
        return;
    }

    if (event.key !== 'Tab') return;

    const focusable = Array.from(modal.querySelectorAll(
        'button:not([disabled]), a[href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
    )).filter(el => el.getClientRects().length > 0);
    if (!focusable.length) return;
    const first = focusable[0];
    const last = focusable[focusable.length-1];

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
});

function renderEan13Barcode(svg) {
    const value = String(svg.dataset.ean13 || '').replace(/\D/g, '');
    const wrapper = svg.closest('.table-barcode-preview');
    const error = wrapper ? wrapper.querySelector('.js-barcode-error') : null;

    if (!isValidEan13(value)) {
        svg.style.display = 'none';
        if (error) error.style.display = 'block';
        return;
    }

    const leftPatterns = {
        L: ['0001101', '0011001', '0010011', '0111101', '0100011', '0110001', '0101111', '0111011', '0110111', '0001011'],
        G: ['0100111', '0110011', '0011011', '0100001', '0011101', '0111001', '0000101', '0010001', '0001001', '0010111']
    };
    const rightPatterns = ['1110010', '1100110', '1101100', '1000010', '1011100', '1001110', '1010000', '1000100', '1001000', '1110100'];
    const parityPatterns = ['LLLLLL', 'LLGLGG', 'LLGGLG', 'LLGGGL', 'LGLLGG', 'LGGLLG', 'LGGGLL', 'LGLGLG', 'LGLGGL', 'LGGLGL'];

    const parity = parityPatterns[Number(value[0])];
    let modules = '101';

    for (let index = 1; index <= 6; index++) {
        modules += leftPatterns[parity[index - 1]][Number(value[index])];
    }

    modules += '01010';

    for (let index = 7; index <= 12; index++) {
        modules += rightPatterns[Number(value[index])];
    }

    modules += '101';
    svg.innerHTML = '';
    svg.setAttribute('shape-rendering', 'crispEdges');

    const namespace = 'http://www.w3.org/2000/svg';
    const background = document.createElementNS(namespace, 'rect');
    background.setAttribute('x', '0');
    background.setAttribute('y', '0');
    background.setAttribute('width', '117');
    background.setAttribute('height', '58');
    background.setAttribute('fill', '#fff');
    svg.appendChild(background);

    const quietZone = 11;

    for (let index = 0; index < modules.length; index++) {
        if (modules[index] !== '1') continue;

        const isGuardBar = index < 3 || (index >= 45 && index < 50) || index >= 92;
        const bar = document.createElementNS(namespace, 'rect');
        bar.setAttribute('x', String(quietZone + index));
        bar.setAttribute('y', '2');
        bar.setAttribute('width', '1');
        bar.setAttribute('height', isGuardBar ? '54' : '49');
        bar.setAttribute('fill', '#000');
        svg.appendChild(bar);
    }
}

function isValidEan13(value) {
    if (!/^\d{13}$/.test(value)) return false;

    const digits = value.split('').map(Number);
    const sum = digits.slice(0, 12).reduce(function (total, digit, index) {
        return total + digit * (index % 2 === 0 ? 1 : 3);
    }, 0);
    const expectedCheckDigit = (10 - (sum % 10)) % 10;

    return expectedCheckDigit === digits[12];
}
</script>
@endpush
