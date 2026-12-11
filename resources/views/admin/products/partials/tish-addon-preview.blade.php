
<div class="tve-editor"
    data-tve-editor
    data-product-action="{{ route('products.update',$product) }}"
    data-base-price="{{ $product->base_selling_price }}">

    <div class="tve-editor-title">
        <strong>معاينة الإضافة على المنتج</strong>
        <small>اسحب الطبقة لتحديد موقعها</small>
    </div>

    <div class="tve-layout">

        <div>

            <div class="tve-stage" data-tve-stage>

                <div class="tve-paper-disc"></div>

                <img data-tve-base
                    class="tve-base"
                    alt="صورة المنتج"
                    draggable="false"
                    hidden>

                <span data-tve-placeholder
                    class="tve-placeholder">
                    صورة المنتج
                </span>

                <div data-tve-layer
                    class="tve-layer"
                    hidden>

                    <img data-tve-image
                        alt=""
                        draggable="false">

                    <span class="tve-corner top-start"></span>
                    <span class="tve-corner top-end"></span>
                    <span class="tve-corner bottom-start"></span>

                    <span class="tve-corner resize"
                        data-tve-resize
                        title="تغيير الحجم"></span>

                </div>

            </div>

            <div class="tve-preview-note">

                معاينة تقريبية قبل الحفظ.

                <label class="tve-reference-picker">

                    اختيار صورة مرجعية للمعاينة

                    <input type="file"
                        accept="image/*"
                        data-tve-reference>

                </label>

                <small>
                    الصورة المرجعية لا تستبدل صورة المنتج المحفوظة.
                </small>

            </div>

        </div>

        <div class="tve-controls">

            <strong>التحكم بالطبقة</strong>

            <label>
                العرض

                <span data-tve-width-value></span>

                <input type="range"
                    min="1" max="100" step="0.1"
                    data-tve-range="width">
            </label>

            <label>
                الارتفاع

                <span data-tve-height-value></span>

                <input type="range"
                    min="1" max="100" step="0.1"
                    data-tve-range="height">
            </label>

            <label>
                الموضع الأفقي

                <input type="range"
                    min="0" max="100" step="0.1"
                    data-tve-range="x">
            </label>

            <label>
                الموضع العمودي

                <input type="range"
                    min="0" max="100" step="0.1"
                    data-tve-range="y">
            </label>

            <button type="button"
                class="btn btn-ghost tve-reset"
                data-tve-reset>
                إعادة ضبط الموضع
            </button>

            <div class="tve-price-summary">

                <div>
                    <span>السعر الأساسي للمنتج</span>
                    <strong data-tve-original>—</strong>
                </div>

                <div>
                    <span>زيادة سعر الإضافة</span>
                    <strong data-tve-extra>—</strong>
                </div>

                <div class="tve-total">
                    <span>السعر مع إضافة واحدة</span>
                    <strong data-tve-total>—</strong>
                </div>

            </div>

            <small>
                المعاينة تعتمد السعر الأساسي، دون أسعار الفروع والخصومات.
            </small>

        </div>

    </div>

</div>

