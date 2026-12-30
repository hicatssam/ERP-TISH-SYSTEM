@php
    use App\Enums\ChannelCollector;
    use App\Enums\CommissionBase;
    use App\Enums\DeliveryFeeRecipient;
    use App\Enums\DiscountType;
    use App\Enums\SalesChannelType;
    use App\Enums\SettlementCycle;
    $channel = $channel ?? new \App\Models\SalesChannel();
    $number = fn (string $field): string => (string) old($field, \App\Support\SmartNumber::format((float) ($channel->{$field} ?? 0), 3, '.', ''));
    $hasDiscount = (bool) old('has_discount', (float) $channel->discount_value > 0);
    $moreOpen = $errors->hasAny(['slug', 'sort_order', 'description', 'delivery_fee_recipient', 'settlement_days', 'api_key', 'notes']);
    $enumValue = fn ($value, $fallback = '') => $value instanceof \BackedEnum ? $value->value : ($value ?? $fallback);
@endphp

@if($errors->any())
    <div class="sc-alert sc-alert-danger">
        <strong>يرجى تصحيح البيانات التالية:</strong>
        <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="sc-form-grid" id="scForm">
    <section class="card sc-section">
        <div class="card-header"><span class="card-title">القناة</span></div>
        <div class="card-body sc-grid sc-grid-2">
            <div class="form-group">
                <label class="form-label" for="sc-name">اسم القناة *</label>
                <input id="sc-name" name="name" class="form-input" value="{{ old('name', $channel->name) }}" required maxlength="150" placeholder="مثال: سنبل">
                @error('name')<span class="form-error">{{ $message }}</span>@enderror
            </div>
            <div class="form-group">
                <label class="form-label" for="sc-type">نوع القناة *</label>
                <select id="sc-type" name="type" class="form-select" required>
                    @foreach(SalesChannelType::cases() as $case)
                        <option value="{{ $case->value }}" @selected(old('type', $enumValue($channel->type, 'delivery_app')) === $case->value)>{{ $case->label() }}</option>
                    @endforeach
                </select>
            </div>
            @php
    $logoUrl = $channel->logo_url;
    $logoInitials = mb_strtoupper(mb_substr($channel->name ?: 'قناة', 0, 2));
@endphp

<div class="form-group sc-logo-field">
    <label class="form-label" for="channel-logo">شعار القناة</label>

    <div class="sc-logo-upload">
        <div class="sc-logo-preview">
            @if($logoUrl)
                <img
                    id="channel-logo-preview"
                    src="{{ $logoUrl }}"
                    alt="شعار {{ $channel->name }}"
                    onerror="this.hidden = true; this.nextElementSibling.hidden = false;"
                >
            @else
                <img id="channel-logo-preview" alt="" hidden>
            @endif

            <span
                id="channel-logo-fallback"
                class="sc-logo-fallback"
                @if($logoUrl) hidden @endif
            >
                {{ $logoInitials }}
            </span>
        </div>

        <div style="flex:1">
            <input
                id="channel-logo"
                type="file"
                name="logo"
                class="form-input"
                accept="image/jpeg,image/png,image/webp"
            >

            <small class="form-help">
                JPG أو PNG أو WEBP، بحد أقصى 4MB.
            </small>

            @if($channel->exists && $channel->logo)
                <label class="sc-check"><input type="checkbox" name="remove_logo" value="1"> حذف الشعار الحالي</label>
            @endif

            @error('logo')
                <span class="form-error">{{ $message }}</span>
            @enderror
        </div>
    </div>
</div>
            <div class="form-group sc-toggle-wrap">
                <input type="hidden" name="is_active" value="0">
                <label class="sc-toggle">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $channel->exists ? $channel->is_active : true))>
                    <span></span><strong>القناة مفعّلة</strong>
                </label>
                <small class="form-help">القناة المفعّلة تظهر للكاشير في نقطة البيع.</small>
            </div>
        </div>
    </section>

    <section class="card sc-section">
        <div class="card-header"><span class="card-title">العمولة والحساب</span></div>
        <div class="card-body sc-grid sc-grid-2">
            <div class="form-group sc-span-2">
                <label class="form-label" for="sc-collected">مين بيقبض من الزبون؟ *</label>
                <select id="sc-collected" name="collected_by" class="form-select" required>
                    @foreach(ChannelCollector::cases() as $case)
                        <option value="{{ $case->value }}" @selected(old('collected_by', $enumValue($channel->collected_by, 'restaurant')) === $case->value)>{{ $case->label() }}</option>
                    @endforeach
                </select>
                @if($channel->exists)<small class="form-help">التغيير يسري على الطلبات الجديدة فقط.</small>@endif
            </div>
            <div class="form-group">
                <label class="form-label" for="sc-commission">عمولة القناة على كل طلب *</label>
                <div class="sc-amount">
                    <input id="sc-commission" type="number" inputmode="decimal" name="commission_value" class="form-input" min="0" step="any" value="{{ $channel->exists ? $number('commission_value') : old('commission_value') }}" placeholder="مثال: 7" required>
                    <select name="commission_type" class="form-select" aria-label="نوع العمولة" required>
                        @foreach(DiscountType::cases() as $case)
                            <option value="{{ $case->value }}" @selected(old('commission_type', $enumValue($channel->commission_type, 'percentage')) === $case->value)>{{ $case === DiscountType::Percentage ? '%' : '₪' }}</option>
                        @endforeach
                    </select>
                </div>
                @error('commission_value')<span class="form-error">{{ $message }}</span>@enderror
            </div>
            <div class="form-group">
                <label class="form-label" for="sc-cycle">موعد المحاسبة مع القناة *</label>
                <select id="sc-cycle" name="settlement_cycle" class="form-select" required>
                    @foreach(SettlementCycle::cases() as $case)
                        <option value="{{ $case->value }}" @selected(old('settlement_cycle', $enumValue($channel->settlement_cycle, 'monthly')) === $case->value)>{{ $case->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sc-span-2">
                <input type="hidden" name="has_discount" value="0">
                <label class="sc-toggle">
                    <input type="checkbox" name="has_discount" value="1" id="sc-has-discount" @checked($hasDiscount)>
                    <span></span><strong>خصم للزبون على طلبات هذه القناة</strong>
                </label>
            </div>
            <div class="sc-span-2 sc-grid sc-grid-3 sc-discount" id="sc-discount">
                <div class="form-group">
                    <label class="form-label" for="sc-discount-value">قيمة الخصم</label>
                    <div class="sc-amount">
                        <input id="sc-discount-value" type="number" inputmode="decimal" name="discount_value" class="form-input" min="0" step="any" value="{{ $number('discount_value') }}">
                        <select name="discount_type" class="form-select" aria-label="نوع الخصم">
                            @foreach(DiscountType::cases() as $case)
                                <option value="{{ $case->value }}" @selected(old('discount_type', $enumValue($channel->discount_type, 'percentage')) === $case->value)>{{ $case === DiscountType::Percentage ? '%' : '₪' }}</option>
                            @endforeach
                        </select>
                    </div>
                    @error('discount_value')<span class="form-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label" for="sc-funded">حصة القناة من الخصم</label>
                    <div class="sc-suffix"><input id="sc-funded" type="number" inputmode="decimal" name="discount_funded_by_channel" class="form-input" min="0" max="100" step="any" value="{{ $number('discount_funded_by_channel') }}"><span>%</span></div>
                    <small class="form-help">0 يعني أن المطعم يتحمل الخصم كله.</small>
                    @error('discount_funded_by_channel')<span class="form-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label" for="sc-base">العمولة تُحسب</label>
                    <select id="sc-base" name="commission_base" class="form-select">
                        @foreach(CommissionBase::cases() as $case)
                            <option value="{{ $case->value }}" @selected(old('commission_base', $enumValue($channel->commission_base, 'net_sales')) === $case->value)>{{ $case === CommissionBase::NetSales ? 'بعد الخصم' : 'قبل الخصم' }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="sc-span-2 sc-example" id="sc-example" aria-live="polite" hidden>
                <small>مثال على طلب بقيمة ₪100</small>
                <div><span>يدفع الزبون <bdi data-example="customer"></bdi></span><span>عمولة القناة <bdi data-example="commission"></bdi></span><strong>صافي المطعم <bdi data-example="net"></bdi></strong></div>
                <small id="sc-example-settle"></small>
            </div>
        </div>
    </section>

    <details class="card sc-section sc-more" @if($moreOpen) open @endif>
        <summary class="card-header"><span class="card-title">إعدادات إضافية</span><small>اختيارية</small></summary>
        <div class="card-body sc-grid sc-grid-2">
            <div class="form-group">
                <label class="form-label" for="sc-delivery">أجرة التوصيل لمن؟</label>
                <select id="sc-delivery" name="delivery_fee_recipient" class="form-select">
                    @foreach(DeliveryFeeRecipient::cases() as $case)
                        <option value="{{ $case->value }}" @selected(old('delivery_fee_recipient', $enumValue($channel->delivery_fee_recipient, 'channel')) === $case->value)>{{ $case->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="sc-days">مهلة الدفع بعد موعد المحاسبة</label>
                <div class="sc-suffix"><input id="sc-days" type="number" inputmode="numeric" name="settlement_days" class="form-input" min="0" max="365" value="{{ old('settlement_days', $channel->settlement_days ?? 0) }}"><span>يوم</span></div>
                @error('settlement_days')<span class="form-error">{{ $message }}</span>@enderror
            </div>
            <div class="form-group">
                <label class="form-label" for="sc-order">ترتيب الظهور عند الكاشير</label>
                <input id="sc-order" type="number" inputmode="numeric" name="sort_order" class="form-input" min="0" max="9999" value="{{ old('sort_order', $channel->sort_order ?? 0) }}">
                <small class="form-help">الرقم الأصغر يظهر أولًا.</small>
            </div>
            <div class="form-group">
                <label class="form-label" for="sc-slug">المعرّف بالإنجليزية</label>
                <input id="sc-slug" name="slug" class="form-input" dir="ltr" value="{{ old('slug', $channel->slug) }}" placeholder="يُنشأ تلقائيًا">
                @error('slug')<span class="form-error">{{ $message }}</span>@enderror
            </div>
            <div class="form-group sc-span-2">
                <label class="form-label" for="sc-notes">ملاحظات الاتفاق</label>
                <textarea id="sc-notes" name="notes" class="form-textarea" rows="3" placeholder="مثال: رقم المسؤول، شروط الاتفاق">{{ old('notes', $channel->notes) }}</textarea>
            </div>
            <div class="form-group sc-span-2">
                <label class="form-label" for="sc-description">الوصف</label>
                <textarea id="sc-description" name="description" class="form-textarea" rows="2">{{ old('description', $channel->description) }}</textarea>
            </div>
            <div class="form-group sc-span-2">
                <label class="form-label" for="sc-key">مفتاح الربط (API Key)</label>
                <input id="sc-key" type="password" name="api_key" class="form-input" autocomplete="new-password" placeholder="{{ $channel->exists && $channel->api_key ? 'اتركه فارغًا للإبقاء على المفتاح الحالي' : '' }}">
                <small class="form-help">يُحفظ مشفّرًا فقط. الطلبات لا تصل من التطبيق تلقائيًا بعد.</small>
                @if($channel->exists && $channel->api_key)<label class="sc-check"><input type="checkbox" name="remove_api_key" value="1"> حذف المفتاح الحالي</label>@endif
            </div>
        </div>
    </details>
</div>

<style>
.sc-form-grid{display:grid;gap:1.25rem}.sc-section{overflow:visible}.sc-grid{display:grid;gap:1rem}.sc-grid-2{grid-template-columns:repeat(2,minmax(0,1fr))}.sc-grid-3{grid-template-columns:repeat(3,minmax(0,1fr))}.sc-span-2{grid-column:1/-1}.sc-alert{margin-bottom:1rem;padding:1rem 1.2rem;border-radius:12px}.sc-alert-danger{color:#b42318;background:#fff1f0;border:1px solid #fecdca}.sc-alert ul{margin:.5rem 0 0}.form-error{display:block;margin-top:.35rem;color:#dc3545;font-size:.82rem}.form-help{display:block;margin-top:.35rem;color:var(--text-muted);font-size:.78rem}.sc-toggle-wrap{display:flex;flex-direction:column;justify-content:center;gap:.6rem}.sc-toggle{display:flex;align-items:center;gap:.65rem;cursor:pointer}.sc-toggle>input{position:absolute;opacity:0}.sc-toggle span{width:44px;height:24px;padding:3px;background:#aaa;border-radius:20px;transition:.2s}.sc-toggle span:after{content:'';display:block;width:18px;height:18px;background:#fff;border-radius:50%;transition:.2s}.sc-toggle input:checked+span{background:var(--gold)}.sc-toggle input:checked+span:after{transform:translateX(-20px)}.sc-check{display:flex;align-items:center;gap:.4rem;color:var(--text-muted);font-size:.85rem}.sc-suffix{position:relative}.sc-suffix span{position:absolute;inset-inline-end:14px;top:50%;transform:translateY(-50%);color:var(--gold);font-weight:800}.sc-suffix input{padding-inline-end:38px}@media(max-width:850px){.sc-grid-2,.sc-grid-3{grid-template-columns:1fr}.sc-span-2{grid-column:auto}}


.sc-logo-field {
    grid-column: span 1;
}

.sc-logo-upload {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.sc-logo-preview {
    width: 84px;
    height: 84px;
    flex: 0 0 84px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border: 1px solid rgba(188, 145, 48, .3);
    border-radius: 14px;
    background: var(--gold-ultra);
}

.sc-logo-preview img {
    display: block;
    width: 100%;
    height: 100%;
    padding: 6px;
    object-fit: contain;
    background: #fff;
}

.sc-logo-fallback {
    color: var(--gold);
    font-size: 1.15rem;
    font-weight: 800;
}

.sc-logo-preview [hidden]{display:none}
.sc-form-grid select.form-select{padding-inline-end:34px;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%238b1238' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:left 12px center;background-size:14px}
.sc-amount{display:grid;grid-template-columns:minmax(0,1fr) 84px;gap:.5rem}
.sc-amount select{font-weight:800;text-align:center}
.sc-discount[hidden],.sc-example[hidden]{display:none}
.sc-toggle input:focus-visible+span{outline:2px solid var(--gold);outline-offset:2px}
.sc-example{padding:.9rem 1rem;border-radius:12px;background:var(--gold-ultra)}
.sc-example small{color:var(--text-muted)}
.sc-example>div{display:flex;flex-wrap:wrap;gap:.4rem 1.75rem;margin-top:.35rem}
.sc-example bdi{font-weight:800}
.sc-more>summary{display:flex;align-items:center;gap:.6rem;cursor:pointer;list-style:none}
.sc-more>summary::-webkit-details-marker{display:none}
.sc-more>summary small{color:var(--text-muted)}
.sc-more>summary::after{content:'+';margin-inline-start:auto;color:var(--gold);font-size:1.3rem;font-weight:800;line-height:1}
.sc-more[open]>summary::after{content:'−'}
.sc-more:not([open])>summary{border-bottom:0}
</style>

<script>
    (() => {
        const input = document.getElementById('channel-logo');
        const preview = document.getElementById('channel-logo-preview');
        const fallback = document.getElementById('channel-logo-fallback');

        if (!input || !preview || !fallback) {
            return;
        }

        input.addEventListener('change', () => {
            const file = input.files?.[0];

            if (!file || !file.type.startsWith('image/')) {
                return;
            }

            preview.src = URL.createObjectURL(file);
            preview.hidden = false;
            fallback.hidden = true;
        });
    })();

    (() => {
        const form = document.getElementById('scForm')?.closest('form');
        if (!form) return;
        const field = name => form.elements[name];
        const hasDiscount = document.getElementById('sc-has-discount');
        const example = document.getElementById('sc-example');
        const cents = value => Math.floor(value * 100 + 1e-6) / 100;
        const money = value => '₪' + Number(value.toFixed(2));
        // The same sums as SalesChannelPricingService, on an order of 100.
        const share = (name, base) => {
            const value = Math.max(0, Number(field(name + '_value').value) || 0);
            return field(name + '_type').value === 'percentage' ? cents(base * Math.min(value, 100) / 100) : Math.min(value, base);
        };
        const draw = () => {
            document.getElementById('sc-discount').hidden = !hasDiscount.checked;
            const discount = hasDiscount.checked ? share('discount', 100) : 0;
            const customer = 100 - discount;
            const commission = share('commission', field('commission_base').value === 'gross_sales' ? 100 : customer);
            const funded = cents(discount * Math.min(100, Number(field('discount_funded_by_channel').value) || 0) / 100);
            const show = { customer, commission, net: Math.max(0, customer + funded - commission) };
            Object.entries(show).forEach(([name, value]) => { example.querySelector(`[data-example="${name}"]`).textContent = money(value); });
            const collector = field('collected_by').value;
            const net = Math.max(0, customer + funded - commission);
            document.getElementById('sc-example-settle').textContent = collector === 'channel'
                ? `القناة تقبض ${money(customer)} وتحوّل لك ${money(net)}.`
                : collector === 'either' ? 'الكاشير يحدد في كل طلب مين قبض، والحساب يمشي على أساسه.'
                    : `أنت تقبض ${money(customer)} وتدفع للقناة ${money(Math.max(0, commission - funded))}.`;
            example.hidden = !commission && !discount;
        };
        form.addEventListener('input', draw);
        form.addEventListener('change', draw);
        draw();
    })();
</script>
