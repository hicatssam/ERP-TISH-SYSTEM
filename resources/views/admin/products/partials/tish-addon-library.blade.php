
@php($tishLibrary = \App\Http\Controllers\Admin\TishProductAddonController::library($product))

<section style="
    border:1px solid #e7d9de;
    border-radius:12px;
    padding:16px;
    margin:16px 0;
    background:#faf6f8;
">

    <div style="
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:10px;
        flex-wrap:wrap;
    ">

        <strong style="color:#871235">

            مكتبة الإضافات

        </strong>

        <small>إعادة استخدام الإضافات</small>

    </div>

    <p style="font-size:13px;line-height:1.8;margin:8px 0">

        انسخ إضافة من منتج آخر، مع صورتها وسعرها
        والمادة الخام المرتبطة بها.

    </p>

    @if(count($tishLibrary))

        <form method="POST"
            action="{{ route('products.tish-addons.store',$product) }}">

            @csrf

            <input type="hidden"
                name="operation"
                value="copy">

            <label>

                اختر الإضافة المطلوبة

                <select name="source_modifier_id"
                    class="form-control"
                    required>

                    <option value="">
                        اختر المنتج والإضافة
                    </option>

                    @foreach($tishLibrary as $entry)

                        <optgroup label="{{ $entry['product'] }}">

                            @foreach($entry['items'] as $option)

                                <option value="{{ $option['id'] }}">

                                    {{ $option['name'] }}

                                    — +{{ $option['price'] }}

                                    {{ $option['active'] ? '' : '(غير مفعّلة)' }}

                                </option>

                            @endforeach

                        </optgroup>

                    @endforeach

                </select>

            </label>

            <button type="submit"
                class="btn btn-gold"
                style="margin-top:12px">

                نسخ الإضافة كمسودة

            </button>

        </form>

        <small style="display:block;margin-top:10px;line-height:1.7">

            النسخة مستقلة عن الإضافة الأصلية
            ولن تظهر للزبائن قبل تفعيلها.

        </small>

    @else

        <div style="
            border:1px dashed #d8c5ce;
            padding:12px;
            border-radius:9px;
            font-size:13px;
            line-height:1.8;
        ">

            لا توجد إضافات قابلة للنسخ حاليًا.
            أنشئ أول إضافة من قسم «إضافة خيار جديد»،
            لتتمكن من استخدامها في المنتجات الأخرى.

        </div>

    @endif

</section>

