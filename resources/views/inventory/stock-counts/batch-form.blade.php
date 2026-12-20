
@php
    $review = json_decode($item->batch_review ?? 'null', true);

    $targets = collect($review['existing_batches'] ?? [])
        ->keyBy('batch_id');

    $newRows = $review['new_batches'] ?? [];

    $activeError = (string)old('batch_item_id')
        === (string)$item->id;

    if ($activeError) {
        $newRows = old('new_batches', $newRows);
    }

    if (empty($newRows)) {
        $newRows = [[]];
    }
@endphp

<form data-tqc-batch-unit="{{ $product->unit }}" method="POST"
      action="{{ route('stock-counts.update', $stockCount) }}"
      style="margin-top:16px">

    @csrf
    @method('PUT')

    <input type="hidden"
           name="batch_item_id"
           value="{{ $item->id }}">

    @if($review)
        <p style="color:var(--success)">
            تم حفظ مسودة الدفعات.
        </p>

        @if(abs((float)$review['actual_quantity'] -
                (float)$item->actual_quantity) > 0.0005)
            <p style="color:var(--error)">
                تغيرت كمية الجرد. أعد مراجعة الدفعات.
            </p>
        @endif
    @endif

    @if($activeError)
        @foreach($errors->all() as $message)
            <p style="color:var(--error)">
                {{ $message }}
            </p>
        @endforeach
    @endif

    @if($batches->isNotEmpty())
        <h4>الكميات الفعلية للدفعات الحالية</h4>

        @foreach($batches as $batch)
            <div style="display:flex;align-items:center;
                        flex-wrap:wrap;gap:12px;margin:10px 0">

                <span>
                    {{ $batch->batch_number ?? 'بدون رقم' }}
                    #{{ $batch->id }}
                </span>

                <input type="number"
                       class="form-input"
                       style="max-width:140px"
                       name="existing_batches[{{ $batch->id }}]"
                       min="0"
                       max="{{ $batch->available_quantity }}"
                       step="{{ $product->unit === 'piece' ? '1' : '0.001' }}"
                       value="{{ $activeError ? old('existing_batches.'.$batch->id) : ($targets->get($batch->id)['actual_quantity'] ?? '') }}"
                       required>

                <small>
                    الرصيد الحالي:
                    {{ $batch->available_quantity }}
                </small>
            </div>
        @endforeach
    @endif

    <h4 style="margin:16px 0">
        الدفعات الجديدة
    </h4>

    @php
        $fields = [
            'batch_number' => ['رقم الدفعة','text'],
            'quantity' => ['الكمية','number'],
            'manufacturing_date' => ['تاريخ الإنتاج','date'],
            'expiry_date' => ['تاريخ الصلاحية','date'],
            'unit_cost' => ['تكلفة وحدة التخزين الأساسية','number'],
        ];
    @endphp

    <div data-batch-rows>
        @foreach($newRows as $index => $row)
            <div data-batch-row
                 style="display:grid;
                 grid-template-columns:repeat(auto-fit,minmax(135px,1fr));
                 gap:10px;padding:12px;margin-bottom:10px;
                 border:1px solid var(--border);border-radius:8px">

                @foreach($fields as $key => [$label,$type])
                    <label>
                        <small>{{ $label }}</small>

                        <input class="form-input"
                               type="{{ $type }}"
                               name="new_batches[{{ $index }}][{{ $key }}]"
                               value="{{ $row[$key] ?? '' }}"
                               @if($type === 'number')
                                   min="0"
                                   step="{{ $key === 'unit_cost' ? '0.0001' : ($product->unit === 'piece' ? '1' : '0.001') }}"
                               @endif>
                    </label>
                @endforeach

                <button type="button"
                        class="btn btn-ghost btn-sm"
                        onclick="this.closest('[data-batch-row]').remove()">
                    حذف السطر
                </button>
            </div>
        @endforeach
    </div>

    <template>
        <div data-batch-row
             style="display:grid;
             grid-template-columns:repeat(auto-fit,minmax(135px,1fr));
             gap:10px;padding:12px;margin-bottom:10px;
             border:1px solid var(--border);border-radius:8px">

            @foreach($fields as $key => [$label,$type])
                <label>
                    <small>{{ $label }}</small>

                    <input class="form-input"
                           type="{{ $type }}"
                           name="new_batches[__INDEX__][{{ $key }}]"
                           @if($type === 'number')
                               min="0"
                               step="{{ $key === 'unit_cost' ? '0.0001' : ($product->unit === 'piece' ? '1' : '0.001') }}"
                           @endif>
                </label>
            @endforeach

            <button type="button"
                    class="btn btn-ghost btn-sm"
                    onclick="this.closest('[data-batch-row]').remove()">
                حذف السطر
            </button>
        </div>
    </template>

    <div style="display:flex;gap:10px;flex-wrap:wrap">

        <button type="button"
                class="btn btn-outline btn-sm"
                onclick="
                    const form = this.closest('form');
                    const box = form.querySelector('[data-batch-rows]');
                    if(box.children.length >= 20) return;
                    const clone = form.querySelector('template').content.cloneNode(true);
                    const index = Date.now() + '_' + Math.random().toString(36).slice(2);
                    clone.querySelectorAll('[name]').forEach(el => {
                        el.name = el.name.replace('__INDEX__',index);
                    });
                    box.appendChild(clone);
                ">
            + إضافة دفعة
        </button>

        <button class="btn btn-gold btn-sm" type="submit">
            حفظ مسودة الدفعات
        </button>

    </div>

    <p style="color:var(--text-muted);margin-top:12px;font-size:.85rem">
        حفظ البيانات لا يؤدي إلى اعتماد أو تعديل المخزون.
    </p>

</form>

{{-- TISH-QUANTITY-CALCULATOR-V1 --}}
<script defer src="{{ asset('assets/js/tish-quantity-calculator-v12-20261220-174345.js') }}"></script>
