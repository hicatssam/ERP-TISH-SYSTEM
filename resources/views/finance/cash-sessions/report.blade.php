<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>تقرير إغلاق وردية الكاشير #{{ $session->id }}</title>
<style>
body{font-family:Tahoma,Arial,sans-serif;max-width:820px;margin:35px auto;padding:16px;color:#292127}
h1{font-size:24px}table{border-collapse:collapse;width:100%;margin:20px 0}
td,th{border:1px solid #ddd;padding:11px;text-align:right}
th{background:#f5f5f5;width:45%}.actions{margin:15px 0}
button{padding:10px 22px;background:#861337;color:white;border:0;border-radius:6px;cursor:pointer}
@media print{.actions{display:none}body{margin:0;max-width:none}}
</style>
</head>
<body>
<h1>تقرير إغلاق وردية الكاشير</h1>
<p>رقم الوردية: #{{ $session->id }} — الحالة: مغلقة</p>
<div class="actions"><button type="button" onclick="window.print()">طباعة التقرير</button></div>
<table>
<tr><th>الموظف</th><td>{{ $session->employee?->full_name }}</td></tr>
<tr><th>الفرع</th><td>{{ $session->location?->name }}</td></tr>
<tr><th>وقت الفتح</th><td>{{ $session->opened_at?->copy()?->timezone(\App\Support\ArabicDate::timezone())?->format('Y-m-d H:i:s') }}</td></tr>
<tr><th>وقت الإغلاق</th><td>{{ $session->closed_at?->copy()?->timezone(\App\Support\ArabicDate::timezone())?->format('Y-m-d H:i:s') }}</td></tr>
<tr><th>الرصيد الافتتاحي</th><td>{{ number_format((float)$session->opening_balance,2) }} ₪</td></tr>
<tr><th>المقبوض نقدًا</th><td>{{ number_format((float)$session->cash_received,2) }} ₪</td></tr>
<tr><th>المرتجعات النقدية</th><td>{{ number_format((float)$session->cash_refunds,2) }} ₪</td></tr>
<tr><th>مصروفات من الدرج</th><td>{{ number_format((float)$session->cash_expenses,2) }} ₪</td></tr>
<tr><th>الرصيد المتوقع</th><td>{{ number_format((float)$session->expected_cash,2) }} ₪</td></tr>
<tr><th>الرصيد الفعلي</th><td>{{ number_format((float)$session->actual_cash,2) }} ₪</td></tr>
<tr><th>العجز أو الزيادة</th><td>{{ number_format((float)$session->variance,2) }} ₪</td></tr>
<tr><th>أغلقها</th><td>{{ $session->closedBy?->name ?? $session->closed_by }}</td></tr>
<tr><th>ملاحظات الإغلاق</th><td>{{ $session->closing_note ?: '—' }}</td></tr>
</table>
<p style="font-size:12px;color:#666">هذا التقرير يخص الصندوق المرتبط بالكاشير فقط. حركات خزينة الفرع اليومية لها تقرير تسوية مستقل ولا تُضاف تلقائيًا إلى هذا الرصيد.</p>


{{-- TISH-COMPLIMENTARY-SHIFT-V291274051 --}}

<section dir="rtl"
    style="margin:16px 0;padding:15px;
    border:1px solid #a3124055;
    border-radius:10px;
    break-inside:avoid;">

    <h3 style="color:#a31240;margin:0 0 12px">
        ملخص الضيافة / Hospitality
    </h3>

    @if(isset($complimentarySummary))

        <table style="width:100%;border-collapse:collapse">

            <tr>
                <td style="padding:8px">
                    عدد طلبات الضيافة
                </td>

                <td style="padding:8px;font-weight:bold">
                    {{ $complimentarySummary['count'] }}
                </td>
            </tr>

            <tr>
                <td style="padding:8px">
                    إجمالي قيمة الضيافة
                </td>

                <td style="padding:8px;color:#a31240;font-weight:bold">
                    {{ number_format((float)$complimentarySummary['value'],2) }} ₪
                </td>
            </tr>


            {{-- TISH-HOSPITALITY-SHIFT-UI-V2 --}}

            <tr>
                <td style="padding:8px">
                    عدد حسابات الضيافة الكاملة
                </td>
                <td style="padding:8px">
                    {{ $complimentarySummary['full_count'] }}
                </td>
            </tr>

            <tr>
                <td style="padding:8px">
                    قيمة الضيافة الكاملة
                </td>
                <td style="padding:8px">
                    {{ number_format(
                        (float)$complimentarySummary['full_value'],2
                    ) }} ₪
                </td>
            </tr>

            <tr>
                <td style="padding:8px">
                    عدد حسابات الضيافة الجزئية
                </td>
                <td style="padding:8px">
                    {{ $complimentarySummary['partial_count'] }}
                </td>
            </tr>

            <tr>
                <td style="padding:8px">
                    قيمة الضيافة الجزئية
                </td>
                <td style="padding:8px">
                    {{ number_format(
                        (float)$complimentarySummary['partial_value'],2
                    ) }} ₪
                </td>
            </tr>

            <tr>
                <td style="padding:8px">
                    طلبات الضيافة الملغاة
                </td>

                <td style="padding:8px">
                    {{ $complimentarySummary['cancelled'] }}
                </td>
            </tr>

            <tr>
                <td style="padding:8px">
                    المبلغ المحصل مقابل الأصناف المجانية
                </td>

                <td style="padding:8px;font-weight:bold">
                    0.00 ₪
                </td>
            </tr>

        </table>

        <p style="font-size:12px">
            لا تدخل قيمة الضيافة ضمن النقد المطلوب تسليمه.
        </p>

    @else

        <p>
            تعذر تحديد بيانات الضيافة لهذه الوردية بدقة.
        </p>

    @endif

</section>

</body>
</html>