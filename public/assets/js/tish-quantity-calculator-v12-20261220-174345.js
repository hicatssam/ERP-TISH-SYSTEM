(function () {
    'use strict';

    if (window.TishQuantityCalculatorV1) return;
    window.TishQuantityCalculatorV1 = true;

    const style = document.createElement('style');

    style.textContent = `
    .tqc-wrap {
        display:flex;
        align-items:center;
        gap:5px;
        width:100%;
    }

    .tqc-wrap input {
        flex:1;
        min-width:65px!important;
        width:100%!important;
    }

    .tqc-trigger {
        display:inline-flex;
        align-items:center;
        justify-content:center;
        width:38px;
        height:38px;
        flex-shrink:0;
        border:1px solid #881337;
        border-radius:8px;
        background:#fff5f7;
        color:#881337;
        cursor:pointer;
    }

    .tqc-trigger:hover {
        background:#881337;
        color:#fff;
    }

    .tqc-dialog {
        position:fixed!important;
        top:50%!important;
        left:50%!important;
        right:auto!important;
        bottom:auto!important;
        inset-inline-start:auto;
        margin:0!important;
        transform:translate(-50%,-50%)!important;
        height:fit-content!important;
        max-height:calc(100dvh - 32px)!important;
        overflow-y:auto!important;
        box-sizing:border-box!important;
        width:min(520px,calc(100vw - 24px));
        max-height:90vh;
        padding:0;
        border:1px solid #e2e8f0;
        border-radius:16px;
        background:white;
        color:#172033;
        box-shadow:0 20px 70px #0003;
        font-family:inherit;
    }

    .tqc-dialog::backdrop {
        background:rgba(15,23,42,.58);
    }

    .tqc-head {
        background:#881337;
        color:white;
        padding:16px 20px;
        display:flex;
        justify-content:space-between;
        align-items:center;
    }

    .tqc-head strong {
        font-size:18px;
    }

    .tqc-close {
        background:transparent;
        color:white;
        border:0;
        font-size:26px;
        cursor:pointer;
    }

    .tqc-body {
        padding:18px;
    }

    .tqc-grid {
        display:grid;
        grid-template-columns:1fr 1fr;
        gap:12px;
    }

    .tqc-field {
        display:flex;
        flex-direction:column;
        gap:6px;
        font-size:13px;
        font-weight:600;
    }

    .tqc-field input {
        width:100%;
        min-width:0!important;
        height:43px;
        box-sizing:border-box;
        border:1px solid #cbd5e1;
        border-radius:8px;
        padding:8px 10px;
        font-size:17px;
    }

    .tqc-full {
        grid-column:1/-1;
    }

    .tqc-product {
        font-size:15px;
        font-weight:700;
        margin-bottom:12px;
        overflow-wrap:anywhere;
    }

    .tqc-hint {
        color:#64748b;
        font-size:12px;
        line-height:1.8;
        margin:10px 0;
    }

    .tqc-result {
        background:#f8fafc;
        border:1px solid #e2e8f0;
        border-radius:10px;
        padding:14px;
        margin-top:14px;
    }

    .tqc-result strong {
        display:block;
        color:#881337;
        font-size:32px;
        font-variant-numeric:tabular-nums;
        margin-top:5px;
    }

    .tqc-actions {
        display:flex;
        gap:8px;
        padding:14px 18px;
        border-top:1px solid #e2e8f0;
    }

    .tqc-actions button {
        padding:12px;
        border-radius:8px;
        cursor:pointer;
        font-weight:700;
    }

    .tqc-apply {
        flex:1;
        border:0;
        background:#881337;
        color:white;
    }

    .tqc-apply:disabled {
        opacity:.45;
        cursor:not-allowed;
    }

    .tqc-reset {
        background:white;
        border:1px solid #cbd5e1;
    }

    .tqc-error {
        color:#b91c1c;
        font-size:13px;
        margin-top:8px;
    }

    @media(max-width:480px) {
        .tqc-body {padding:12px}
        .tqc-grid {gap:8px}
    }
    `;

    document.head.appendChild(style);

    const icon = `
    <svg width="20" height="20" viewBox="0 0 24 24"
         fill="none" stroke="currentColor"
         stroke-width="1.7" aria-hidden="true">
        <rect x="5" y="2" width="14" height="20" rx="2"/>
        <path d="M8 6h8M8 11h2M14 11h2M8 15h2M14 15h2M8 19h2M14 19h2"/>
    </svg>`;

    const dialog = document.createElement('dialog');

    dialog.className = 'tqc-dialog';
    dialog.dir = 'rtl';

    dialog.innerHTML = `
        <div class="tqc-head">
            <strong>حاسبة الكميات والتعبئة</strong>
            <button type="button" class="tqc-close"
                    aria-label="إغلاق">×</button>
        </div>

        <div class="tqc-body">

            <div class="tqc-product"></div>
       <div data-unit-name
            style="color:#881337;font-weight:700;margin-bottom:12px">
       </div>

            <div class="tqc-hint">
                أدخل محتويات الكرتونة والعبوة بوحدة
                التخزين الأساسية للصنف.
                لا تحسب العبوات الموجودة داخل الكراتين مرتين.
            </div>

            <div class="tqc-grid">

                <label class="tqc-field">
                    عدد الكراتين الكاملة
                    <input data-key="cartons"
                           type="number" min="0"
                           step="1" value="0">
                </label>

                <label class="tqc-field">
                    عدد العبوات داخل الكرتونة
                    <input data-key="packsPerCarton"
                           type="number" min="1"
                           step="1" value="1">
                </label>

                <label class="tqc-field">
                    <span data-pack-label>كمية العبوة</span>
                    <input data-key="unitsPerPack"
                           type="number" min="0.001"
                           step="0.001" value="1">
                </label>

                <label class="tqc-field">
                    عدد العبوات خارج الكراتين
                    <input data-key="packs"
                           type="number" min="0"
                           step="1" value="0">
                </label>

                <label class="tqc-field tqc-full">
                    <span data-loose-label>الكمية السائبة</span>
                    <input data-key="loose"
                           type="number" min="0"
                           step="0.001" value="0">
                </label>

            </div>

            <div class="tqc-result">
                إجمالي الكمية المحسوبة
                <strong data-result>0</strong>
                <div data-breakdown class="tqc-hint"></div>
            </div>

            <div class="tqc-error" role="alert"></div>
        </div>

        <div class="tqc-actions">
            <button type="button" class="tqc-apply">
                اعتماد الكمية
            </button>

            <button type="button" class="tqc-reset">
                تصفير الحاسبة
            </button>
        </div>
    `;

    document.body.appendChild(dialog);

    let target = null;
    let activeUnit = null;
    let touched = false;

    const units = {
        piece:['حبة','عدد الحبات','الحبات المنفردة',true],
        kg:['كغم','وزن العبوة','الوزن السائب',false],
        g:['غرام','وزن العبوة','الوزن السائب',false],
        gram:['غرام','وزن العبوة','الوزن السائب',false],
        liter:['لتر','حجم العبوة','الحجم السائب',false],
        ml:['مل','حجم العبوة','الحجم السائب',false],
        box:['علبة','عدد العلب','العلب المنفردة',true],
        pack:['رزمة','عدد الرزم','الرزم المنفردة',true],
        carton:['كرتونة','عدد الكراتين','الكراتين المنفردة',true],
        cup:['كوب','عدد الأكواب','الأكواب المنفردة',true],
        dish:['طبق','عدد الأطباق','الأطباق المنفردة',true]
    };

    const aliases = {
        'حبة':'piece',
        'قطعة':'piece',
        'كغم':'kg',
        'كغ':'kg',
        'كيلو':'kg',
        'غرام':'gram',
        'جرام':'gram',
        'لتر':'liter',
        'مل':'ml',
        'علبة':'box',
        'باكت':'pack',
        'عبوة':'pack',
        'رزمة':'pack',
        'كرتونة':'carton',
        'كوب':'cup',
        'طبق':'dish'
    };

    function resolveUnit(input,label){

        let code=String(
            input.dataset.tqcUnit ||
            input.closest('form')?.dataset.tqcBatchUnit ||
            ''
        ).trim().toLowerCase();

        // Extract unit without regular expressions.
        if(!code){

            const start=label.indexOf('[');
            const end=label.indexOf(']',start+1);

            if(start>=0 && end>start){
                code=label.slice(start+1,end)
                    .trim().toLowerCase();
            }
        }

        code=aliases[code] || code;

        return units[code] || null;
    }

    function updateUnitLabels(){

        const unitLabel=dialog.querySelector('[data-unit-name]');
        const packLabel=dialog.querySelector('[data-pack-label]');
        const looseLabel=dialog.querySelector('[data-loose-label]');

        if(!activeUnit){
            unitLabel.textContent='وحدة التخزين غير محددة';
            packLabel.textContent='كمية العبوة';
            looseLabel.textContent='الكمية السائبة';
            return;
        }

        const [unit,pack,loose,integer]=activeUnit;

        unitLabel.textContent='وحدة التخزين: '+unit;
        packLabel.textContent=pack+' ('+unit+')';
        looseLabel.textContent=loose+' ('+unit+')';

        fields.unitsPerPack.step=integer?'1':'0.001';
        fields.unitsPerPack.min=integer?'1':'0.001';
        fields.loose.step=integer?'1':'0.001';
    }
    let calculated = null;

    const fields = {};

    dialog.querySelectorAll('[data-key]').forEach(el => {
        fields[el.dataset.key] = el;
    });

    const result = dialog.querySelector('[data-result]');
    const breakdown = dialog.querySelector('[data-breakdown]');
    const error = dialog.querySelector('.tqc-error');
    const apply = dialog.querySelector('.tqc-apply');

    function format(value) {
        return String(Number(value.toFixed(3)));
    }

    function calculate() {

        calculated = null;
        apply.disabled = true;
        error.textContent = '';

        if(!activeUnit){
            result.textContent='—';
            breakdown.textContent='';
            error.textContent='اختر المادة أولاً لتحديد وحدة التخزين.';
            return;
        }

        const values = {};

        for (const [key, el] of Object.entries(fields)) {

            if (el.value.trim() === '' ||
                !el.validity.valid ||
                !Number.isFinite(el.valueAsNumber)) {

                result.textContent = '—';
                breakdown.textContent = '';
                error.textContent = 'راجع جميع القيم المدخلة.';
                return;
            }

            values[key] = el.valueAsNumber;
        }

        const cartons =
            values.cartons *
            values.packsPerCarton *
            values.unitsPerPack;

        const packs =
            values.packs *
            values.unitsPerPack;

        const raw = cartons + packs + values.loose;

        const total = Math.round(raw * 1000) / 1000;

        if (!Number.isFinite(total) ||
            Math.abs(raw-total)>0.0000001 ||
            total > 999999) {

            result.textContent = '—';
            error.textContent = 'الكمية تتجاوز الدقة أو الحد المسموح.';
            return;
        }

        result.textContent = format(total) +
        (activeUnit ? ' '+activeUnit[0] : '');

        breakdown.textContent =
            'الكراتين: ' + format(cartons) +
            ' | العبوات: ' + format(packs) +
            ' | السائب: ' + format(values.loose);

        if (!target ||
            !target.isConnected ||
            target.disabled ||
            target.readOnly) {

            error.textContent = 'حقل الكمية غير متاح.';
            return;
        }

        const probe = target.cloneNode();

        probe.value = format(total);

        if (!probe.validity.valid) {

            if(!touched && total===0){
                return;
            }

            error.textContent =
                'الكمية لا تتوافق مع الحد أو الدقة المسموحة لهذا الحقل.';

            return;
        }

        calculated = total;
        apply.disabled = false;
    }

    function reset() {

        fields.cartons.value = '0';
        fields.packsPerCarton.value = '1';
        fields.unitsPerPack.value = '1';
        fields.packs.value = '0';
        fields.loose.value = '0';

        calculate();
    }

    function openCalculator(input) {

        if (input.disabled || input.readOnly) return;

        const productId=input.closest('tr')
            ?.querySelector('.os-product-id');

        if(productId && !productId.value){
            alert('اختر المادة أولاً ثم افتح الحاسبة.');
            return;
        }

        target = input;

        const row = input.closest('tr');

        const productInput = row?.querySelector(
            'input[list], .os-product-search'
        );

        const label =
            productInput?.value ||
            row?.cells?.[0]?.textContent?.trim() ||
            'حساب الكمية بالوحدة الأساسية';

        dialog.querySelector('.tqc-product')
            .textContent = label;

        activeUnit=resolveUnit(input,label);

        updateUnitLabels();

        touched=false;

        reset();

        calculate();

        if (!dialog.open) {
            dialog.showModal();
        }
    }

    dialog.addEventListener('input',()=>{
        touched=true;
        calculate();
    });

    dialog.querySelector('.tqc-close')
        .addEventListener('click', () => dialog.close());

    dialog.querySelector('.tqc-reset')
        .addEventListener('click', reset);

    dialog.addEventListener('close', () => {
        target = null;
        calculated = null;
    });

    apply.addEventListener('click', () => {

        calculate();

        if (calculated === null || !target) return;

        target.value = format(calculated);

        target.dispatchEvent(
            new Event('input', {bubbles:true})
        );

        target.dispatchEvent(
            new Event('change', {bubbles:true})
        );

        const previousTarget = target;

        dialog.close();

        previousTarget.focus();
    });

    function eligible(input) {

        if (!(input instanceof HTMLInputElement)) return false;

        if (input.type !== 'number') return false;

        if (input.disabled || input.readOnly) return false;

        const name = input.name || '';

        return (
            /^items\[[^\]]+\]\[(quantity|actual_quantity)\]$/.test(name) ||
            /^existing_batches\[[^\]]+\]$/.test(name) ||
            /^new_batches\[[^\]]+\]\[quantity\]$/.test(name)
        );
    }

    function attach(input) {

        if (!eligible(input)) return;

        if (input.closest('.tqc-wrap')) return;

        if (!input.closest('form')) return;

        const wrapper = document.createElement('div');

        wrapper.className = 'tqc-wrap';

        const button = document.createElement('button');

        button.type = 'button';
        button.className = 'tqc-trigger';
        button.title = 'حاسبة الكراتين والعبوات';
        button.setAttribute('aria-label', button.title);
        button.innerHTML = icon;

        input.parentNode.insertBefore(wrapper, input);

        wrapper.appendChild(input);
        wrapper.appendChild(button);

        button.addEventListener('click', () => {
            openCalculator(input);
        });
    }

    function scan() {

        document.querySelectorAll('input[type="number"]')
            .forEach(attach);
    }

    let scheduled = false;

    const observer = new MutationObserver(() => {

        if (scheduled) return;

        scheduled = true;

        requestAnimationFrame(() => {
            scheduled = false;
            scan();
        });
    });

    observer.observe(document.body, {
        childList:true,
        subtree:true
    });

    scan();

})();
