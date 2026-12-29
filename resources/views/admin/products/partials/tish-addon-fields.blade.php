
@php($adj=$addonItem?->ingredientAdjustments->first())

@php($layer=$addonItem?->configuration['tish_builder_layer'] ?? [])

<form method="POST"
    enctype="multipart/form-data"
    action="{{ route('products.tish-addons.store',$product) }}"
    style="margin:16px 0">

    @csrf

    <input type="hidden" name="operation" value="save">

    @if($addonItem)
        <input type="hidden" name="modifier_id" value="{{ $addonItem->id }}">
    @endif

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">

        <label>
            اسم الإضافة بالعربية

            <input class="form-control"
                name="name_ar"
                required
                maxlength="180"
                value="{{ $addonItem?->name_ar }}">
        </label>

        <label>
            اسم الإضافة بالإنجليزية

            <input class="form-control"
                name="name"
                required
                maxlength="180"
                value="{{ $addonItem?->name }}">
        </label>

        <label>
            زيادة السعر

            <input class="form-control"
                name="price_delta"
                required
                type="number"
                min="0"
                max="10000"
                step="0.01"
                value="{{ $addonItem ? (float)$addonItem->price_delta : '' }}">
        </label>

        <label>
            أقصى كمية لكل قطعة

            <input class="form-control"
                name="max_quantity"
                required
                type="number"
                min="1"
                max="20"
                value="{{ $addonItem?->max_quantity ?? 1 }}">
        </label>

        <label>
            المادة الخام المرتبطة

            <select class="form-control"
                name="ingredient_product_id"
                required>

                <option value="">اختر المادة الخام</option>

                @foreach($tishAddons['raw'] as $raw)

                    <option value="{{ $raw->id }}"

                        @selected((int)($adj?->ingredient_product_id ?? 0)===(int)$raw->id)>

                        {{ $raw->name_ar ?: $raw->name }}

                        — {{ \App\Support\StockUnit::label($raw->getRawOriginal('unit')) ?: 'وحدة المخزون' }}

                    </option>

                @endforeach

            </select>
        </label>

        <label>
            كمية الخصم بوحدة المخزون

            <input class="form-control"
                name="quantity_delta"
                required
                type="number"
                min="0.001"
                max="10000"
                step="0.001"
                value="{{ $adj ? (float)$adj->quantity_delta : '' }}">
        </label>

        <label>
            صورة الطبقة الشفافة (اختياري)

            <input class="form-control"
                type="file"
                name="layer"
                accept="image/png,image/webp">
        </label>

    </div>

    @if($addonPicture = $addonItem ? \App\Support\AddonPicture::for($addonItem) : null)

        <img src="{{ $addonPicture }}"
            alt="الطبقة الحالية"
            style="max-width:100px;max-height:90px;object-fit:contain">

    @endif

    <details style="margin:14px 0">

        <summary>موقع الطبقة داخل صورة المنتج (%)</summary>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:8px;margin:10px 0">

            @foreach([
                'x'=>['من اليسار',15],
                'y'=>['من الأعلى',40],
                'width'=>['العرض',70],
                'height'=>['الارتفاع',15]
            ] as $key=>$def)

            <label>

                {{ $def[0] }}

                <input class="form-control"
                    name="{{ $key }}"
                    type="number"
                    required
                    min="{{ in_array($key,['width','height']) ? 1 : 0 }}"
                    max="100"
                    step="0.1"
                    value="{{ $layer[$key] ?? $def[1] }}">

            </label>

            @endforeach

        </div>

    </details>

    @include('admin.products.partials.tish-addon-preview')

    <button class="btn btn-gold" type="submit">

        حفظ كمسودة

    </button>

</form>
