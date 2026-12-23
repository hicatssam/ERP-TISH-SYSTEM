@extends('layouts.app')

@section('title', 'إدخال المخزون الافتتاحي')

@section('content')
<div id="tishOpeningV1" dir="rtl" style="max-width:100%;margin:0 auto;padding:16px;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
        <h2 style="margin:0;">إدخال المخزون الافتتاحي</h2>
        <small style="color:#6b7280;">لا ينشئ أوامر شراء أو فواتير موردين — تاريخ الانتهاء إلزامي للأصناف التي تتبع الصلاحية</small>
    </div>

    @if(session('success'))
        <div style="padding:12px 16px;background:#ecfdf5;border:1px solid #10b981;color:#065f46;border-radius:8px;margin-bottom:14px;">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div style="padding:12px 16px;background:#fef2f2;border:1px solid #ef4444;color:#991b1b;border-radius:8px;margin-bottom:14px;">
            <ul style="margin:0;padding-right:18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('inventory.opening-stock.store') }}" id="opening-stock-form" data-draft-endpoint="{{ route('inventory.opening-stock.drafts.save') }}">
        @csrf
        <input type="hidden" name="opening_token"
               value="{{ old('opening_token', $openingToken) }}">

        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px;margin-bottom:16px;">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;">
                <div>
                    <label class="form-label">الموقع / المخزن *</label>
                    <select name="location_id" class="form-input" style="width:100%;" required>
                        <option value="">اختر الموقع</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" @selected(old('location_id') == $loc->id)>{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">تاريخ الرصيد الافتتاحي *</label>
                    <input type="date" name="opening_date" class="form-input" style="width:100%;min-width:300px;" value="{{ old('opening_date', now()->toDateString()) }}" required>
                </div>
                <div>
                    <label class="form-label">العملة الأساسية — شيكل</label>
                    <input type="number" readonly step="1" min="1" max="1" name="exchange_rate" class="form-input" style="width:100%;min-width:300px;" value="1">
                </div>
                <div style="grid-column:1 / -1;">
                    <label class="form-label">ملاحظات</label>
                    <input type="text" name="note" class="form-input" style="width:100%;min-width:300px;" value="{{ old('note') }}" placeholder="مثال: جرد افتتاحي قبل بدء المشتريات الشهرية">
                </div>
            </div>
        </div>

        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                <strong>أصناف الرصيد الافتتاحي</strong>
    <span id="tish-opening-count"
          style="color:#64748b;font-size:13px;">0 صنف</span>
                <div style="display:flex;gap:8px;flex-wrap:wrap;"><button type="button" id="download-template-btn" class="btn btn-secondary" style="padding:8px 12px;">تحميل قالب CSV</button><label class="btn" style="padding:8px 12px;margin:0;cursor:pointer;border:1px solid #dc2626;color:#dc2626;background:#fff;border-radius:6px;font-weight:600;">استيراد Excel / CSV<input type="file" id="import-file-input" accept=".csv,.xlsx,.xls" style="display:none;"></label><button type="button" id="add-row-btn" class="btn btn-primary" style="padding:8px 14px;">+ إضافة صنف</button></div>
            </div>

            <div class="tish-opening-notice">
        الكميات المدخلة تضاف إلى الرصيد الموجود،
        ولا تستبدله. راجع الكميات والتكاليف قبل الحفظ.
    </div>
    <div id="import-status"  style="display:none;margin-bottom:12px;padding:10px 12px;border-radius:8px;font-size:13px;background:#f8fafc;border:1px solid #cbd5e1;"></div>

            <div class="tish-opening-table" style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;min-width:860px;">
                    <thead>
                        <tr style="background:#f9fafb;border-bottom:1px solid #e5e7eb;text-align:right;">
                            <th style="padding:8px;">الصنف *</th>
                            <th style="padding:8px;width:120px;">الكمية *</th>
                            <th style="padding:8px;width:130px;">تكلفة الوحدة (₪) *</th>
                            <th style="padding:8px;width:130px;">إجمالي السطر (₪)</th>
                            <th style="padding:8px;width:130px;">رقم الدفعة</th>
                            <th style="padding:8px;width:145px;">تاريخ الإنتاج</th>
                            <th style="padding:8px;width:145px;">تاريخ الانتهاء</th>
                            <th style="padding:8px;width:70px;">حذف</th>
                        </tr>
                    </thead>
                    <tbody id="rows-body"></tbody>
                </table>
            </div>

            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:16px;padding-top:14px;border-top:1px solid #e5e7eb;flex-wrap:wrap;gap:12px;">
                <div>
                    <strong>إجمالي قيمة الرصيد الافتتاحي (ILS):</strong>
                    <span id="grand-total" style="font-size:18px;font-weight:700;margin-right:6px;">0.00</span>
                </div>
                <button type="submit" formnovalidate class="btn btn-success" style="padding:10px 22px;font-weight:600;">حفظ كمسودة</button>
            </div>
        </div>
    </form>
</div>

<template id="row-template">
    <tr style="border-bottom:1px solid #f1f5f9;">
        <td style="padding:6px;">
            <div style="position:relative;min-width:290px;">
                <input type="hidden" name="items[__IDX__][product_id]" class="os-product-id" required>
                <input type="text"
                       class="form-input os-product-combo"
                       list="os-products-list"
                       placeholder="ابحث واختر الصنف (عربي أو SKU)..."
                       autocomplete="off"
                       style="width:100%;"
                       required>
            </div>
        </td>
        <td style="padding:6px;"><input type="number" step="0.001" min="0.001" name="items[__IDX__][quantity]" class="form-input qty-input" style="width:100%;min-width:300px;" required></td>
        <td style="padding:6px;"><input type="number" step="0.0001" min="0" name="items[__IDX__][unit_cost]" class="form-input cost-input" style="width:100%;min-width:300px;" required></td>
        <td style="padding:6px;"><input type="text" class="form-input line-total" style="width:100%;background:#f9fafb;" readonly value="0.00"></td>
        <td style="padding:6px;"><input type="text" name="items[__IDX__][batch_number]" class="form-input" style="width:100%;min-width:300px;" placeholder="اختياري"></td>
        <td style="padding:6px;"><input type="date" name="items[__IDX__][manufacturing_date]" class="form-input" style="width:100%;min-width:300px;"></td>
        <td style="padding:6px;"><input type="date" name="items[__IDX__][expiry_date]" class="form-input" style="width:100%;min-width:300px;"></td>
        <td style="padding:6px;text-align:center;">
            <button type="button" class="remove-row-btn" style="border:none;background:#fee2e2;color:#991b1b;border-radius:6px;padding:6px 10px;cursor:pointer;">×</button>
        </td>
    </tr>
</template>

<script>
(function () {
    const tbody = document.getElementById('rows-body');
    const tpl = document.getElementById('row-template').innerHTML;
    const addBtn = document.getElementById('add-row-btn');
    const grandTotalEl = document.getElementById('grand-total');
    let idx = 0;

    function recalc() {
        let total = 0;
        tbody.querySelectorAll('tr').forEach(tr => {
            const q = parseFloat(tr.querySelector('.qty-input')?.value || 0);
            const c = parseFloat(tr.querySelector('.cost-input')?.value || 0);
            const line = (isNaN(q) ? 0 : q) * (isNaN(c) ? 0 : c);
            const lt = tr.querySelector('.line-total');
            if (lt) lt.value = line.toFixed(2);
            total += line;
        });
        grandTotalEl.textContent = total.toFixed(2);
    }

    function addRow() {
        const html = tpl.replace(/__IDX__/g, idx++);
        const wrap = document.createElement('tbody');
        wrap.innerHTML = html;
        const tr = wrap.firstElementChild;
        tr.querySelector('.remove-row-btn').addEventListener('click', () => {
            if (tbody.children.length > 1) {
                tr.remove();
                recalc();
            }
        });
        tr.querySelectorAll('.qty-input, .cost-input').forEach(inp => inp.addEventListener('input', recalc));
        tbody.appendChild(tr);
        recalc();
    }

    addBtn.addEventListener('click', addRow);
    addRow();
    window.__osImportHelper = {
        addPopulatedRow: function(data) {
            const html = tpl.replace(/__IDX__/g, idx++);
            const wrap = document.createElement("tbody");
            wrap.innerHTML = html;
            const tr = wrap.firstElementChild;
            tr.querySelector(".remove-row-btn").addEventListener("click", () => {
                if (tbody.children.length > 1) {
                    tr.remove();
                    recalc();
                }
            });
            tr.querySelectorAll(".qty-input, .cost-input").forEach(inp => inp.addEventListener("input", recalc));

            const hid = tr.querySelector(".os-product-id");
            const combo = tr.querySelector(".os-product-combo");
            if (hid) hid.value = data.product_id || "";
            if (combo) combo.value = data.label || "";

            const qtyEl = tr.querySelector(".qty-input");
            const costEl = tr.querySelector(".cost-input");
            const batchEl = tr.querySelector("input[name$=\"[batch_number]\"]");
            const mfgEl = tr.querySelector("input[name$=\"[manufacturing_date]\"]");
            const expEl = tr.querySelector("input[name$=\"[expiry_date]\"]");

            if (qtyEl && data.quantity !== undefined) qtyEl.value = data.quantity;
            if (costEl && data.unit_cost !== undefined) costEl.value = data.unit_cost;
            if (batchEl && data.batch_number) batchEl.value = data.batch_number;
            if (mfgEl && data.manufacturing_date) mfgEl.value = data.manufacturing_date;
            if (expEl && data.expiry_date) expEl.value = data.expiry_date;

            if (!data.product_id) {
                tr.style.background = "#fef2f2";
            }
            tbody.appendChild(tr);
            recalc();
        },
        clearIfSingleEmptyRow: function() {
            if (tbody.children.length === 1) {
                const tr = tbody.firstElementChild;
                const pid = tr.querySelector(".os-product-id")?.value || "";
                const q = tr.querySelector(".qty-input")?.value || "";
                if (!pid && !q) {
                    tbody.innerHTML = "";
                }
            }
        }
    };
})();
</script>
<script>
document.addEventListener("input", function (e) {
    const q = e.target.value.trim().toLowerCase();
    const sel = e.target.closest("td")?.querySelector("select");
    if (!sel) return;
    Array.from(sel.options).forEach((opt, i) => {
        if (i === 0) return;
        const match = !q || opt.text.toLowerCase().includes(q);
        opt.hidden = !match;
    });
});
</script>

@php
$__osProducts = $products->map(function ($item) {
    $unitMap = ['piece' => 'حبة', 'kg' => 'كغم', 'g' => 'غرام', 'liter' => 'لتر', 'ml' => 'مل', 'box' => 'علبة', 'pack' => 'باكت'];
    $u = $item->unit ? ($unitMap[strtolower($item->unit)] ?? $item->unit) : '';
    $label = ($item->name_ar ?: $item->name) . ($u ? ' [' . $u . ']' : '') . ($item->sku ? ' — ' . $item->sku : '');
    if (isset($item->is_active) && !$item->is_active) {
        $label .= ' (غير مفعّل)';
    }
    return ['id' => $item->id, 'sku' => (string)($item->sku ?? ''), 'name_ar' => (string)($item->name_ar ?? $item->name ?? ''), 'label' => $label,
        'tracks_batch' => (bool) $item->tracks_batch,
        'tracks_expiry' => (bool) $item->tracks_expiry];
})->values();
@endphp

<datalist id="os-products-list"></datalist>

<script>
(function () {
    const items = @json($__osProducts);
    const dl = document.getElementById('os-products-list');
    if (dl && Array.isArray(items)) {
        dl.replaceChildren();
        items.forEach(function(it) {
            const option = document.createElement('option');
            option.value = String(it.label || '');
            option.dataset.id = String(it.id);
            dl.appendChild(option);
        });
    }

    function syncCombo(input) {
        const wrap = input.parentElement;
        const hidden = wrap ? wrap.querySelector('.os-product-id') : null;
        if (!hidden || !dl) return;
        const val = input.value.trim();
        let matchedId = '';
        for (let i = 0; i < dl.options.length; i++) {
            if (dl.options[i].value === val) {
                matchedId = dl.options[i].getAttribute('data-id') || '';
                break;
            }
        }
        hidden.value = matchedId;
    }

    document.addEventListener('input', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('os-product-combo')) {
            syncCombo(e.target);
        }
    });

    document.addEventListener('change', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('os-product-combo')) {
            syncCombo(e.target);
        }
    });

    const form = document.getElementById('opening-stock-form');
    if (form) {
        form.addEventListener('submit', function (e) {
            const combos = form.querySelectorAll('.os-product-combo');
            for (let i = 0; i < combos.length; i++) {
                const c = combos[i];
                syncCombo(c);
                const h = c.parentElement ? c.parentElement.querySelector('.os-product-id') : null;
                if (!h || !h.value) {
                    e.preventDefault();
                    c.focus();
                    alert('يرجى اختيار صنف صحيح من القائمة المنسدلة.');
                    return;
                }
            }
        });
    }
})();
</script>
<style>
  /* توسيع حاوية الصفحة بالكامل */
  .os-full-wrap,
  #opening-stock-form {
    width: 100% !important;
    max-width: 100% !important;
  }
  .os-page-container,
  .content-wrapper,
  main {
    max-width: 100% !important;
  }

  /* ترحيل وتوزيع الحقول العلوية بدون تداخل */
  .os-top-grid,
  #opening-stock-form .form-row,
  #opening-stock-form .grid {
    display: grid !important;
    grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
    gap: 16px !important;
    align-items: end !important;
  }
  #opening-stock-form .form-input,
  #opening-stock-form select,
  #opening-stock-form input[type="date"],
  #opening-stock-form input[type="number"],
  #opening-stock-form input[type="text"] {
    width: 100% !important;
    min-width: 0 !important;
    box-sizing: border-box !important;
  }

  /* ضبط الجدول ومنع التداخل والالتفاف */
  .os-table-wrap {
    width: 100% !important;
    overflow-x: auto !important;
    -webkit-overflow-scrolling: touch;
  }
  .os-table-wrap table {
    width: 100% !important;
    table-layout: auto !important;
    border-collapse: collapse !important;
  }
  .os-table-wrap th,
  .os-table-wrap td {
    padding: 10px 8px !important;
    vertical-align: middle !important;
    white-space: nowrap !important;
  }
  .os-table-wrap th:nth-child(1),
  .os-table-wrap td:nth-child(1) {
    min-width: 300px !important;
    width: 28% !important;
  }
  .os-table-wrap th:nth-child(2),
  .os-table-wrap td:nth-child(2) {
    min-width: 110px !important;
  }
  .os-table-wrap th:nth-child(3),
  .os-table-wrap td:nth-child(3) {
    min-width: 120px !important;
  }
  .os-table-wrap th:nth-child(4),
  .os-table-wrap td:nth-child(4) {
    min-width: 120px !important;
    text-align: center !important;
  }
  .os-table-wrap th:nth-child(5),
  .os-table-wrap td:nth-child(5) {
    min-width: 130px !important;
  }
  .os-table-wrap th:nth-child(6),
  .os-table-wrap td:nth-child(6),
  .os-table-wrap th:nth-child(7),
  .os-table-wrap td:nth-child(7) {
    min-width: 140px !important;
  }

  @media (max-width: 1100px) {
    .os-top-grid,
    #opening-stock-form .form-row,
    #opening-stock-form .grid {
      grid-template-columns: 1fr !important;
    }
  }
</style>
<script>
(function () {
    const products = @json($__osProducts);
    const byId = new Map();
    const bySku = new Map();
    const byName = new Map();
    if (Array.isArray(products)) {
        products.forEach(p => {
            byId.set(String(p.id), p);
            if (p.sku) bySku.set(String(p.sku).trim().toLowerCase(), p);
            if (p.name_ar) byName.set(String(p.name_ar).trim().toLowerCase(), p);
        });
    }

    function normAr(str) {
        return String(str || "")
            .toLowerCase()
            .replace(/[أإآا]/g, "ا")
            .replace(/ى/g, "ي")
            .replace(/ة/g, "ه")
            .replace(/[\u064B-\u065F]/g, "")
            .replace(/\s+/g, " ")
            .trim();
    }
    const RAW_ALIAS_SKU = {
        "فانتا": "BRG-ING-ORANGE-SODA",
        "كولا زيرو": "BRG-ING-COLA-ZERO",
        "كوكاكولا": "BRG-ING-COLA",
        "مياه معدنية": "BRG-ING-WATER",
        "جبنة موزاريلا": "BRG-ING-MOZZARELLA",
        "جبنة شيدر": "BRG-ING-CHEDDAR",
        "جبنة شيدر ابيض شرائح": "TISH-RAW-CHEDDAR-WHITE-SLICE",
        "جبنة شيدر اصفر شرائح": "TISH-RAW-CHEDDAR-YELLOW-SLICE",
        "جبنة عيميك": "TISH-RAW-EMEK",
        "جبنة ايدام احمر": "TISH-RAW-EDAM",
        "جبنة رومي فلمنك": "TISH-RAW-FLEMISH",
        "جبنة mamas ابيض": "TISH-RAW-MAMAS-W",
        "جبنة mamas اصفر": "TISH-RAW-MAMAS-Y",
        "جبنة بلدية": "BRG-ING-BALADI-CHEESE",
        "جبنة فيتا": "BRG-ING-FETA",
        "لبنة حامضة": "TISH-RAW-LABNEH",
        "لبن رايب": "TISH-RAW-YOGURT",
        "شرائح سلامي": "TISH-RAW-SALAMI",
        "بسطرما": "BRG-ING-PASTRAMI",
        "حليب": "BRG-ING-MILK",
        "كريمة طبخ": "TISH-RAW-COOKING-CREAM",
        "كريمة حلويات": "TISH-RAW-DESSERT-CREAM",
        "زبدة hana ابيض": "TISH-RAW-BUTTER",
        "مشروم معلب": "TISH-RAW-CANNED-MUSHROOM",
        "زيتون اخضر معلب": "TISH-RAW-GREEN-OLIVES",
        "زيتون اسود معلب": "TISH-RAW-BLACK-OLIVES",
        "زيت زيتون": "BRG-ING-OLIVE-OIL",
        "خل": "TISH-RAW-VINEGAR",
        "كاتشاب وجبات": "TISH-RAW-KETCHUP",
        "كاتشاب": "TISH-RAW-KETCHUP",
        "كاتشاب جلن": "TISH-RAW-KETCHUP",
        "صوص باربكيو": "BRG-ING-BBQ",
        "مايونيز": "BRG-ING-MAYO",
        "بقسماط": "BRG-ING-CRUMBS",
        "بقسماط وزن": "BRG-ING-CRUMBS",
        "فلفل هلابينو": "BRG-ING-JALAPENO",
        "سكر": "TISH-RAW-SUGAR",
        "ملح": "BRG-ING-SEASONING"
    };
    const ALIAS_SKU = {};
    Object.keys(RAW_ALIAS_SKU).forEach(k => {
        ALIAS_SKU[normAr(k)] = String(RAW_ALIAS_SKU[k]).trim().toLowerCase();
    });
    const byNormName = new Map();
    if (Array.isArray(products)) {
        products.forEach(p => {
            const k = normAr(p.name_ar || p.label || "");
            if (k && !byNormName.has(k)) byNormName.set(k, p);
        });
    }
    const statusEl = document.getElementById("import-status");
    const fileInput = document.getElementById("import-file-input");
    const tplBtn = document.getElementById("download-template-btn");

    function showStatus(msg, isError) {
        if (!statusEl) return;
        statusEl.style.display = "block";
        statusEl.style.background = isError ? "#fef2f2" : "#f0fdf4";
        statusEl.style.borderColor = isError ? "#fecaca" : "#bbf7d0";
        statusEl.style.color = isError ? "#991b1b" : "#166534";
        statusEl.textContent = msg;
    }

    function parseCsvLine(line, delim) {
        const out = [];
        let cur = "", inQuotes = false;
        for (let i = 0; i < line.length; i++) {
            const ch = line[i];
            if (ch === "\"") {
                if (inQuotes && line[i + 1] === "\"") { cur += "\""; i++; }
                else inQuotes = !inQuotes;
            } else if (ch === delim && !inQuotes) {
                out.push(cur.trim());
                cur = "";
            } else {
                cur += ch;
            }
        }
        out.push(cur.trim());
        return out;
    }

    function parseCsvText(text) {
        const clean = text.replace(/^\uFEFF/, "");
        const lines = clean.split(/\r?\n/).filter(l => l.trim() !== "");
        if (lines.length < 2) return [];
        const delim = (lines[0].match(/;/g) || []).length > (lines[0].match(/,/g) || []).length ? ";" : ",";
        const headers = parseCsvLine(lines[0], delim).map(h => h.toLowerCase());
        const rows = [];
        for (let i = 1; i < lines.length; i++) {
            const cols = parseCsvLine(lines[i], delim);
            const obj = {};
            headers.forEach((h, idx) => { obj[h] = cols[idx] ?? ""; });
            rows.push(obj);
        }
        return rows;
    }

    function normalizeDate(val) {
        if (!val) return "";
        const s = String(val).trim();
        if (/^\d{4}-\d{2}-\d{2}$/.test(s)) return s;
        const m = s.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);
        if (m) {
            const dd = m[1].padStart(2, "0");
            const mm = m[2].padStart(2, "0");
            return `${m[3]}-${mm}-${dd}`;
        }
        return "";
    }

    function matchProduct(row) {
        const idVal = String(row.product_id ?? row.id ?? "").trim();
        if (idVal && byId.has(idVal)) return byId.get(idVal);

        const skuVal = String(row.sku ?? row.code ?? "").trim().toLowerCase();
        if (skuVal && bySku.has(skuVal)) return bySku.get(skuVal);

        const rawName = String(row.name_ar ?? row.name ?? row.product ?? "").trim();
        if (rawName) {
            const lower = rawName.toLowerCase();
            if (byName.has(lower)) return byName.get(lower);

            const norm = normAr(rawName);
            if (byNormName.has(norm)) return byNormName.get(norm);

            const aliasSku = (ALIAS_SKU[rawName] || ALIAS_SKU[norm] || "").toLowerCase();
            if (aliasSku && bySku.has(aliasSku)) return bySku.get(aliasSku);
        }
        return null;
    }

    function applyRows(rows) {
        if (!Array.isArray(rows) || rows.length === 0) {
            showStatus("الملف فارغ أو لا يحتوي على صفوف صالحة.", true);
            return;
        }
        window.__osImportHelper?.clearIfSingleEmptyRow();
        
        let matched = 0, unmatched = 0;
        rows.forEach(r => {
            const prod = matchProduct(r);
            const qty = Number(String(r.quantity ?? r.qty ?? "").trim().replace(",", ".") || NaN);
            const cost = Number(String(r.unit_cost ?? r.cost ?? "").trim().replace(",", ".") || NaN);
            if (prod) matched++; else unmatched++;
            window.__osImportHelper?.addPopulatedRow({
                product_id: prod ? prod.id : "",
                label: prod ? prod.label : (r.sku || r.name_ar || r.product_id || ""),
                quantity: isNaN(qty) ? "" : qty,
                unit_cost: isNaN(cost) ? "" : cost,
                batch_number: r.batch_number ?? r.batch ?? "",
                manufacturing_date: normalizeDate(r.manufacturing_date ?? r.mfg_date ?? ""),
                expiry_date: normalizeDate(r.expiry_date ?? r.exp_date ?? ""),
            });
        });
        showStatus(
            `تم سحب ${rows.length} صف: ${matched} مطابق` + (unmatched ? `، و${unmatched} غير مطابق (مظلل بالأحمر للمراجعة قبل الحفظ).` : " — راجع الكميات والتكاليف والصلاحية."),
            unmatched > 0
        );
    }

    if (tplBtn) {
        tplBtn.addEventListener("click", function () {
            const csv = "\uFEFFsku,product_id,quantity,unit_cost,batch_number,manufacturing_date,expiry_date\n";
            const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
            const url = URL.createObjectURL(blob);
            const a = document.createElement("a");
            a.href = url;
            a.download = "opening-stock-template.csv";
            a.click();
            URL.revokeObjectURL(url);
        });
    }

    if (fileInput) {
        fileInput.addEventListener("change", function (e) {
            const file = e.target.files && e.target.files[0];
            if (!file) return;
            const ext = file.name.split(".").pop().toLowerCase();
            if (ext === "csv") {
                const reader = new FileReader();
                reader.onload = () => applyRows(parseCsvText(String(reader.result || "")));
                reader.readAsText(file, "UTF-8");
            } else if ((ext === "xlsx" || ext === "xls") && window.XLSX) {
                const reader = new FileReader();
                reader.onload = () => {
                    const wb = window.XLSX.read(new Uint8Array(reader.result), { type: "array" });
                    const sheet = wb.Sheets[wb.SheetNames[0]];
                    const rows = window.XLSX.utils.sheet_to_json(sheet, { defval: "" });
                    applyRows(rows);
                };
                reader.readAsArrayBuffer(file);
            } else {
                showStatus("لقراءة .xlsx/.xls مباشرة يلزم تضمين SheetJS، أو احفظ الملف بصيغة CSV (UTF-8) واستورده فوراً.", true);
            }
            fileInput.value = "";
        });
    }
})();
</script>

<style>
/* TISH-INVENTORY-V1 */
#tishOpeningV1 {
    width:100%;
    box-sizing:border-box;
    color:#172033;
}
#tishOpeningV1 h2 {
    font-size:25px;
    font-weight:800;
    color:#881337;
}
#opening-stock-form .form-input {
    min-width:0!important;
    min-height:42px;
    border:1px solid #d5dce5;
    border-radius:8px;
    padding:8px 10px;
}
#opening-stock-form .form-input:focus {
    outline:2px solid #881337;
    outline-offset:1px;
}
#opening-stock-form .tish-opening-table {
    border:1px solid #e2e8f0;
    border-radius:10px;
}
#opening-stock-form table {
    min-width:1050px!important;
}
#opening-stock-form th {
    background:#881337;
    color:white;
    padding:12px 8px!important;
}
#opening-stock-form td {
    padding:9px 6px!important;
}
#opening-stock-form td:first-child {
    min-width:250px;
}
#opening-stock-form td:first-child > div {
    min-width:230px!important;
}
#opening-stock-form tbody tr:nth-child(even) {
    background:#f8fafc;
}
#opening-stock-form button[type=submit] {
    background:#881337!important;
    color:white!important;
    border:0;
    border-radius:8px;
}
#opening-stock-form button:disabled {
    opacity:.55;
    cursor:not-allowed;
}
.tish-opening-notice {
    background:#fffbeb;
    color:#92400e;
    border:1px solid #fde68a;
    border-radius:8px;
    padding:12px;
    margin:12px 0;
    font-size:13px;
}
#opening-stock-form .tish-required-expiry {
    border-color:#b91c1c!important;
}
</style>

<script>
(function(){
    const form = document.getElementById('opening-stock-form');
    const body = document.getElementById('rows-body');
    const products = @json($__osProducts);
    const oldRows = @json(old('items', []));
    const map = new Map(products.map(p => [String(p.id), p]));

    if (!form || !body) return;

    if (Object.keys(oldRows).length && window.__osImportHelper) {
        window.__osImportHelper.clearIfSingleEmptyRow();

        Object.values(oldRows).forEach(row => {
            const p = map.get(String(row.product_id));
            window.__osImportHelper.addPopulatedRow({
                ...row,
                product_id:p ? p.id : '',
                label:p ? p.label : ''
            });
        });
    }

    function refresh(){
        const rows = body.querySelectorAll('tr');

        document.getElementById('tish-opening-count')
            .textContent = rows.length + ' سطر';

        rows.forEach(tr => {
            const id = tr.querySelector('.os-product-id');
            const p = map.get(String(id?.value || ''));
            const exp = tr.querySelector(
                'input[name$="[expiry_date]"]'
            );
            const cost = tr.querySelector('.cost-input');

            if (exp) {
                exp.required = !!p?.tracks_expiry;
                exp.classList.toggle(
                    'tish-required-expiry',
                    exp.required && !exp.value
                );
            }

            if (cost) cost.required = true;
        });
    }

    body.addEventListener('input', () => queueMicrotask(refresh));
    body.addEventListener('change', () => queueMicrotask(refresh));

    new MutationObserver(refresh).observe(body, {
        childList:true
    });

    form.addEventListener('submit', function(e){
        if (e.defaultPrevented) return;

        refresh();

        if (!form.checkValidity()) {
            e.preventDefault();
            form.reportValidity();
            return;
        }

        const rows = body.querySelectorAll('tr');

        if (!rows.length || rows.length > 100) {
            e.preventDefault();
            alert('الحد المسموح 100 سطر في النموذج.');
            return;
        }

        const zero = Array.from(rows).some(tr =>
            Number(tr.querySelector('.cost-input')?.value) === 0
        );

        const total = document.getElementById('grand-total')
            .textContent;

        const msg = 'سيتم إضافة الكميات إلى الرصيد الحالي.'
            + '\nإجمالي القيمة: ' + total + ' ₪'
            + (zero ? '\nتنبيه: توجد أصناف بتكلفة صفر.' : '')
            + '\nهل تريد تأكيد التسجيل؟';

        if (!confirm(msg)) {
            e.preventDefault();
            return;
        }

        const btn = form.querySelector('button[type=submit]');
        btn.disabled = true;
        btn.textContent = 'جاري التسجيل...';
    });

    window.addEventListener('pageshow', function(){
        const btn = form.querySelector('button[type=submit]');
        if(btn){
            btn.disabled = false;
            btn.textContent = 'حفظ كمسودة';
        }
    });

    refresh();
})();
</script>


{{-- TISH-QUANTITY-CALCULATOR-V1 --}}
<script defer src="{{ asset('assets/js/tish-quantity-calculator-v12-20261220-174345.js') }}"></script>

{{-- TISH OPENING DRAFTS V21 --}}
<script defer src="{{ asset('assets/js/tish-opening-drafts-v21-20261220-175644.js') }}"></script>
@endsection
