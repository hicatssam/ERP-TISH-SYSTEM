{{-- TISH-MODIFIER-ADMIN-V484 --}}

@if(auth()->user()->isAdmin()
    && auth()->user()->can('products.update')
    && \App\Http\Controllers\Admin\TishProductAddonController::supported($product))

@php($tishAddons = \App\Http\Controllers\Admin\TishProductAddonController::panel($product))

<section class="card" id="tishAddonManager"
    style="max-width:1000px;margin-top:1rem">

<div class="card-body" dir="rtl">

    <h3 style="margin-bottom:8px">
        الإضافات والتخصيص
    </h3>

    <p style="line-height:1.7">
        خصص إضافات المنتج وسعرها وصورتها.
        يتم حفظ الإضافات بشكل مستقل عن بيانات المنتج الأساسية.
    </p>

    @if(session('tish_addon_status'))
        <p role="status" style="color:#19733e">
            {{ session('tish_addon_status') }}
        </p>
    @endif

    @if($errors->any())
        <ul style="color:#9e1737">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @if($tishAddons['blocked'])

        <p>توجد مجموعة مشتركة؛ تم منع تعديلها من هذه الواجهة.</p>

    @else

        @include('admin.products.partials.tish-addon-library')

@forelse($tishAddons['items'] as $item)

        <div style="border:1px solid #ddd;border-radius:12px;padding:16px;margin:12px 0">

            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">

                @if(!empty($item->configuration['tish_builder_layer']['image']))

                    <img
                        src="{{ $item->configuration['tish_builder_layer']['image'] }}"
                        alt=""
                        style="width:70px;height:60px;object-fit:contain">

                @endif

                <div style="flex:1">

                    <strong>{{ $item->name_ar ?: $item->name }}</strong>

                    <div>
                        زيادة السعر:
                        {{ rtrim(rtrim(number_format((float)$item->price_delta,2,'.',''),'0'),'.') }}
                    </div>

                    <div style="font-size:12px;line-height:1.6">

                        {{ $item->is_active ? 'مفعّلة' : 'غير مفعّلة' }}

                        — أقصى كمية: {{ $item->max_quantity }}

                    </div>

                </div>

            </div>

            @if($item->ingredientAdjustments->isNotEmpty())

                <p style="font-size:12px;margin:10px 0;line-height:1.7">

                    المادة الخام:

                    {{ $tishAddons['raw']->firstWhere('id',$item->ingredientAdjustments->first()->ingredient_product_id)?->name_ar
                        ?: '#'.$item->ingredientAdjustments->first()->ingredient_product_id }}

                    —

                    {{ (float)$item->ingredientAdjustments->first()->quantity_delta }}

                    {{ $item->ingredientAdjustments->first()->unit_snapshot }}

                </p>

            @endif

            <form method="POST"
                action="{{ route('products.tish-addons.store',$product) }}">

                @csrf

                <input type="hidden" name="modifier_id" value="{{ $item->id }}">

                @if($item->is_active)

                    <button class="btn btn-ghost"
                        type="submit"
                        name="operation"
                        value="disable">

                        تعطيل الإضافة

                    </button>

                @else

                    <label style="display:block;margin:8px 0;line-height:1.7">

                        <input type="checkbox"
                            name="confirm_publish"
                            value="1"
                            required>

                        راجعت السعر والمادة الخام ووحدة الخصم وتوفرها في الفروع.

                    </label>

                    <button class="btn btn-gold"
                        type="submit"
                        name="operation"
                        value="publish">

                        تفعيل الإضافة

                    </button>

                @endif

            </form>

            @if(!$item->is_active && !($item->configuration['tish_published'] ?? false))

                <details style="margin-top:12px">

                    <summary>تعديل المسودة</summary>

                    @include('admin.products.partials.tish-addon-fields',[
                        'addonItem'=>$item
                    ])

                </details>

            @endif

        </div>

        @empty

            <p style="padding:14px;border:1px dashed #ccc;border-radius:10px">
                لا توجد إضافات لهذا المنتج حاليًا.
            </p>

        @endforelse

        <details open style="margin-top:16px">

            <summary style="cursor:pointer">

                <strong>+ إضافة خيار جديد</strong>

            </summary>

            @include('admin.products.partials.tish-addon-fields',[
                'addonItem'=>null
            ])

        </details>

    @endif

</div>

</section>

@endif

@include('admin.products.partials.tish-addon-editor-assets')
