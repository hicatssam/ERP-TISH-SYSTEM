<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceFinancialReviewController extends Controller
{
    private function scoped(Request $request)
    {
        $user = $request->user();
        $query = Invoice::query()->where('order_type', 'order')->active()
            ->whereIn('order_id', \App\Models\Order::query()->whereNotNull('restaurant_service_type')->select('id'));
        if (! $user->isAdmin() && ! $user->can('financial.global.view')) {
            $location = $user->primaryLocation()?->id;
            abort_unless($location, 403);
            $query->where('location_id', $location);
        }
        return $query;
    }

    private function snapshot(Invoice $invoice): array
    {
        $payments = Payment::query()->where('order_type', 'order')
            ->where('order_id', $invoice->order_id)->orderBy('id')
            ->with(['refunds', 'corrections', 'paymentMethod'])->get();
        $allocations = $invoice->customerPaymentAllocations()->with('customerPayment')->orderBy('id')->get();
        // Only financial attributes; exclude payment proof and personal identifiers.
        return [
            'total' => (string) $invoice->total_amount,
            'discount' => (string) $invoice->discount_amount,
            'tax' => (string) $invoice->tax_amount,
            'paid' => (string) $invoice->paid_amount,
            'remaining' => (string) $invoice->remaining_amount,
            'location_id' => $invoice->location_id,
            'customer_id' => $invoice->customer_id,
            'payments' => $payments->map(fn ($p) => [
                'id' => $p->id, 'amount' => (string) $p->amount,
                'status' => $p->statusValue(), 'method' => $p->payment_method_id,
                'account' => $p->location_payment_account_id,
                'reference_hash' => hash('sha256', (string) $p->reference_number),
                'verified_by' => $p->verified_by,
                'verified_at' => (string) $p->verified_at,
                'refunds' => $p->refunds->sortBy('id')->map(fn ($v) => [$v->id, (string) $v->amount, (string) $v->updated_at])->values()->all(),
                'corrections' => $p->corrections->sortBy('id')->map(fn ($v) => [$v->id, (string) $v->updated_at])->values()->all(),
            ])->all(),
            'allocations' => $allocations->map(fn ($a) => [
                $a->id, (string) $a->amount, $a->customer_payment_id,
                $a->customerPayment?->getRawOriginal('status'),
                (string) $a->customerPayment?->updated_at,
            ])->all(),
        ];
    }

    private function hash(array $snapshot): string
    {
        return hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR));
    }

    public function index(Request $request)
    {
        $query = $this->scoped($request)->with(['location', 'issuedBy']);
        if ($request->filled('search')) {
            $query->where('invoice_number', 'like', '%' . $request->string('search') . '%');
        }
        $invoices = $query->latest('issued_at')->paginate(25)->withQueryString();
        $rows = [];
        foreach ($invoices as $invoice) {
            $snapshot = $this->snapshot($invoice);
            $hash = $this->hash($snapshot);
            $review = DB::table('invoice_financial_reviews')->where('invoice_id', $invoice->id)->latest('id')->first();
            $rows[$invoice->id] = [
                'snapshot' => $snapshot, 'hash' => $hash, 'review' => $review,
                'status' => $review && hash_equals($review->snapshot_hash, $hash) ? $review->decision : 'pending',
            ];
        }
        return view('finance.invoices.financial-review', compact('invoices', 'rows'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,returned'],
            'reason' => ['nullable', 'required_if:decision,returned', 'string', 'max:1000'],
            'reviews' => ['required', 'array', 'min:1', 'max:25'],
            'reviews.*' => ['required', 'regex:/^[a-f0-9]{64}$/'],
        ]);
        DB::transaction(function () use ($request, $data) {
            $ids = array_keys($data['reviews']);
            sort($ids, SORT_NUMERIC);
            foreach ($ids as $id) {
                abort_unless(ctype_digit((string) $id), 422);
                $invoice = $this->scoped($request)->lockForUpdate()->findOrFail($id);
                $snapshot = $this->snapshot($invoice);
                $hash = $this->hash($snapshot);
                abort_unless(hash_equals($hash, $data['reviews'][$id]), 409, 'تغيرت البيانات المالية. أعد تحميل الصفحة.');
                $last = DB::table('invoice_financial_reviews')->where('invoice_id', $id)->latest('id')->first();
                if ($last && $last->decision === $data['decision'] && hash_equals($last->snapshot_hash, $hash)) {
                    continue;
                }
                if ($data['decision'] === 'approved') {
                    abort_if(collect($snapshot['payments'])->contains('status', 'pending_verification'), 422, 'توجد دفعات بانتظار التحقق.');
                    abort_unless(bccomp($snapshot['remaining'], '0.00', 2) === 0 && bccomp($snapshot['total'], $snapshot['paid'], 2) === 0, 422, 'الفاتورة غير مسددة بالكامل.');
                }
                DB::table('invoice_financial_reviews')->insert([
                    'invoice_id' => $id, 'reviewed_by' => $request->user()->id,
                    'decision' => $data['decision'], 'snapshot_hash' => $hash,
                    'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR),
                    'reason' => $data['reason'] ?? null, 'created_at' => now(),
                ]);
            }
        });
        return back()->with('success', 'تم تسجيل المراجعة المالية.');
    }
}
