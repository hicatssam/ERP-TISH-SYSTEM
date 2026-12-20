<?php

namespace App\Services\Restaurant;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RestaurantTable;
use App\Models\RestaurantTableSession;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class TishTableCreditApprovalService
{
    // TISH-TABLE-CREDIT-APPROVAL-V510569

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'settlement' => $message,
        ]);
    }

    private function cents($value): int
    {
        return (int) round((float)$value * 100);
    }

    public function approve(
        User $actor,
        int $locationId,
        int $tableId,
        int $sessionId,
        int $orderId,
        int $customerId,
        int $expectedCents,
        string $reason
    ): array {

        // Separate safety switch for financial assignment.
        // No public endpoint is installed in this version.

        if (
            !config('tish_table_settlement.enabled', false)
            || !config(
                'tish_table_settlement.approval_enabled',
                false
            )
        ) {
            $this->fail('وظيفة اعتماد الآجل غير مفعلة.');
        }

        abort_unless(
            $actor->isAdmin()
            && $actor->can('restaurant_pos.use')
            && $actor->can('customers.view')
            && $actor->can('restaurant_tables.close_session'),
            403
        );

        $reason = trim($reason);

        if (
            mb_strlen($reason) < 8
            || mb_strlen($reason) > 300
            || $expectedCents <= 0
        ) {
            $this->fail('أدخل سبب اعتماد الذمة والمبلغ الصحيح.');
        }

        return DB::transaction(function () use (
            $actor,
            $locationId,
            $tableId,
            $sessionId,
            $orderId,
            $customerId,
            $expectedCents,
            $reason
        ): array {

            $table = RestaurantTable::query()
                ->forLocation($locationId)
                ->active()
                ->whereKey($tableId)
                ->lockForUpdate()
                ->firstOrFail();

            $sessions = RestaurantTableSession::query()
                ->where('restaurant_table_id',$table->id)
                ->where('location_id',$locationId)
                ->where('status','open')
                ->lockForUpdate()
                ->get();

            if (
                $sessions->count() !== 1
                || (int)$sessions->first()->id !== $sessionId
                || $sessions->first()->restaurant_dining_group_id !== null
            ) {
                $this->fail('جلسة الطاولة تغيرت أو تحتاج مراجعة.');
            }

            $order = Order::query()
                ->whereKey($orderId)
                ->where('location_id',$locationId)
                ->where('restaurant_table_id',$tableId)
                ->where('restaurant_table_session_id',$sessionId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                Gate::forUser($actor)->allows('view',$order),
                403
            );

            if (
                !$order->isRestaurantOrder()
                || $order->order_source !== 'restaurant_pos'
                || $order->statusValue() !== 'completed'
            ) {
                $this->fail('الطلب غير مؤهل لاعتماد الآجل.');
            }

            $invoices = Invoice::withTrashed()
                ->where('order_type','order')
                ->where('order_id',$order->id)
                ->lockForUpdate()
                ->get();

            if ($invoices->count() !== 1) {
                $this->fail('الفاتورة تحتاج مراجعة مالية.');
            }

            $invoice = $invoices->first();

            if (
                $invoice->trashed()
                || !$invoice->isActive()
                || (int)$invoice->location_id !== $locationId
            ) {
                $this->fail('الفاتورة غير صالحة للتسوية.');
            }

            $total = $this->cents($invoice->total_amount);
            $paid = $this->cents($invoice->paid_amount);
            $due = $this->cents($invoice->remaining_amount);

            if (
                $total !== $expectedCents
                || $this->cents($order->total_amount) !== $total
                || $paid !== 0
                || $due !== $total
            ) {
                $this->fail('تغيرت قيمة الفاتورة أو توجد دفعة سابقة.');
            }

            $payments = Payment::query()
                ->where('order_type','order')
                ->where('order_id',$order->id)
                ->lockForUpdate()
                ->get();

            if (
                $payments->isNotEmpty()
                || $invoice->customerPaymentAllocations()
                    ->lockForUpdate()->get()->isNotEmpty()
                || Refund::query()
                    ->where('order_type','order')
                    ->where('order_id',$order->id)
                    ->exists()
                || $order->activeKitchenTickets()->exists()
            ) {
                $this->fail('توجد عمليات مالية أو مطبخية تحتاج مراجعة.');
            }

            // Idempotent retry of an already approved order.

            if (
                $order->getRawOriginal('payment_arrangement')
                    === 'on_account'
                && (int)$order->customer_id === $customerId
                && (int)$invoice->customer_id === $customerId
            ) {
                return [
                    'ok'=>true,
                    'already_approved'=>true,
                    'order_id'=>$order->id,
                    'invoice_id'=>$invoice->id,
                    'customer_id'=>$customerId,
                    'outstanding_cents'=>$due,
                ];
            }

            // Never transfer an existing named customer's debt.

            if (
                $order->customer_id !== null
                || $invoice->customer_id !== null
                || $order->getRawOriginal('payment_arrangement')
                    !== 'pay_on_pickup'
                || $order->getRawOriginal('payment_status')
                    !== 'payment_pending'
            ) {
                $this->fail('الطلب مرتبط بحساب أو تسوية أخرى.');
            }

            $customer = Customer::query()
                ->accessibleBy($actor)
                ->availableAt($locationId)
                ->whereKey($customerId)
                ->lockForUpdate()
                ->first();

            if (!$customer || !$customer->allow_credit) {
                $this->fail('العميل غير مخول بالشراء الآجل.');
            }

            // Reuse the existing customer account balance.

            $balance = $this->cents(
                $customer->accountBalance()
            );

            $projected = max(0,$balance) + $due;

            if (
                $customer->credit_limit !== null
                && $projected >
                    $this->cents($customer->credit_limit)
            ) {
                $this->fail('المبلغ يتجاوز الحد الائتماني للعميل.');
            }

            // Existing advances need the original allocation engine.
            // Reject them in this restricted version.

            $customerPayments = $customer->customerPayments()
                ->whereIn(
                    'status',
                    ['confirmed','pending_verification']
                )
                ->lockForUpdate()
                ->get();

            foreach ($customerPayments as $payment) {

                if (
                    $payment->getRawOriginal('status')
                        !== 'confirmed'
                ) {
                    $this->fail('للعميل دفعة تحتاج تحققاً.');
                }

                $allocated = $payment->allocations()
                    ->lockForUpdate()
                    ->get()
                    ->sum('amount');

                if (
                    $this->cents($payment->amount)
                    > $this->cents($allocated)
                ) {
                    $this->fail('للعميل رصيد دائن يحتاج تخصيصاً مالياً.');
                }
            }

            if (!$invoice->issued_at) {
                $this->fail('تاريخ إصدار الفاتورة غير متاح.');
            }

            // Follow the existing invoice billing-cycle rules.

            $base = Carbon::parse(
                $invoice->issued_at->toDateTimeString()
            );

            $base = match ($customer->billing_cycle) {
                'monthly' => $base->endOfMonth(),
                'weekly' => $base->endOfWeek(),
                default => $base,
            };

            $dueAt = $base->addDays(
                max(0,(int)$customer->payment_terms_days)
            );

            $beforeOrder = $order->getRawOriginal();
            $beforeInvoice = $invoice->getRawOriginal();

            // No lifecycle events or recalculation.
            // Preserve original guest contact information.

            $order->forceFill([
                'customer_id'=>$customer->id,
                'payment_arrangement'=>'on_account',
            ])->saveQuietly();

            $invoice->forceFill([
                'customer_id'=>$customer->id,
                'due_at'=>$dueAt,
            ])->saveQuietly();

            $afterOrder = $order->fresh()->getRawOriginal();
            $afterInvoice = $invoice->fresh()->getRawOriginal();

            $orderChanges = array_diff_assoc(
                $afterOrder,
                $beforeOrder
            );

            $invoiceChanges = array_diff_assoc(
                $afterInvoice,
                $beforeInvoice
            );

            if (
                array_diff(
                    array_keys($orderChanges),
                    [
                        'customer_id',
                        'payment_arrangement',
                        'updated_at'
                    ]
                )
                || array_diff(
                    array_keys($invoiceChanges),
                    [
                        'customer_id',
                        'due_at',
                        'updated_at'
                    ]
                )
            ) {
                throw new \RuntimeException(
                    'UNEXPECTED_FINANCIAL_FIELD_CHANGE'
                );
            }

            ActivityLog::query()->create([
                'user_id'=>$actor->id,
                'action'=>'restaurant.table.credit_approved',
                'module'=>'restaurant',
                'record_type'=>'orders',
                'record_id'=>$order->id,
                'old_values'=>[
                    'customer_id'=>null,
                    'payment_arrangement'=>'pay_on_pickup',
                ],
                'new_values'=>[
                    'customer_id'=>$customer->id,
                    'payment_arrangement'=>'on_account',
                    'due_at'=>$dueAt->toDateTimeString(),
                ],
                'metadata'=>[
                    'invoice_id'=>$invoice->id,
                    'location_id'=>$locationId,
                    'table_id'=>$tableId,
                    'session_id'=>$sessionId,
                    'outstanding_cents'=>$due,
                    'reason'=>$reason,
                    'version'=>'V510569',
                    'payment_created'=>false,
                    'financial_amounts_changed'=>false,
                ],
                'ip_address'=>request()->ip(),
                'created_at'=>now(),
            ]);

            return [
                'ok'=>true,
                'already_approved'=>false,
                'order_id'=>$order->id,
                'invoice_id'=>$invoice->id,
                'customer_id'=>$customer->id,
                'outstanding_cents'=>$due,
            ];

        },3);
    }
}
