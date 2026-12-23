<?php
namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

// TISH-POS-GUEST-DETAILS-V5083
final class TishOrderCustomerDetailsController extends Controller
{
    public static function allowed($actor, Order $order): bool
    {
        if (!$actor || !$order->isRestaurantOrder() || $order->isCustomerMenuOrder()) return false;
        if (!in_array($order->statusValue(),['draft','confirmed','completed'],true)) return false;
        if ($order->customer_id !== null || $order->invoice?->customer_id !== null) return false;
        $arrangement=$order->payment_arrangement?->value;
        if (!in_array($arrangement,['pay_on_pickup','pay_now','deposit','partial_payment','pending_verification'],true)) return false;
        if ($order->invoice && !$order->invoice->isActive()) return false;
        if (!Gate::forUser($actor)->allows('view',$order)) return false;
        if ($actor->isAdmin()) return true;
        return $actor->checkPermissionTo('restaurant_orders.amend','web')
            && (int)$actor->primaryLocation()?->id === (int)$order->location_id;
    }

    private static function details(Order $order): array
    {
        return ['guest_name'=>$order->guest_name,'guest_phone'=>$order->guest_phone,
            'delivery_address'=>$order->delivery_address];
    }

    public static function snapshot(Order $order): string
    {
        return hash('sha256',json_encode([self::details($order),$order->statusValue(),
            $order->customer_id,$order->invoice?->id,$order->invoice?->customer_id,
            $order->payment_arrangement?->value],JSON_THROW_ON_ERROR));
    }


    // TISH-CUSTOMER-PICKER-V50941
    public static function canAttach($actor, Order $order): bool
    {
        if (!self::allowed($actor,$order)) return false;

        if (!$actor->can('customers.view')) return false;

        $invoices = \App\Models\Invoice::withTrashed()
            ->where('order_type','order')
            ->where('order_id',$order->id)
            ->get();

        if ($invoices->count() > 1) return false;

        $invoice = $invoices->first();

        $payments = \App\Models\Payment::query()
            ->where('order_type','order')
            ->where('order_id',$order->id)
            ->get();

        if (\App\Models\Refund::query()
            ->where('order_type','order')
            ->where('order_id',$order->id)
            ->exists()) return false;

        if (!$invoice) {
            return $order->statusValue() === 'draft'
                && $payments->isEmpty();
        }

        if ($invoice->trashed()
            || !$invoice->isActive()
            || $invoice->customer_id !== null
            || (int)$invoice->location_id !== (int)$order->location_id
            || $invoice->customerPaymentAllocations()->exists()) {
            return false;
        }

        if (!in_array(
            $order->statusValue(),
            ['confirmed','completed'],true
        )) return false;

        // TISH-CUSTOMER-PICKUP-V50942
        if (
            $order->payment_arrangement?->value === 'pay_on_pickup'
            && $payments->isEmpty()
            && abs((float)$invoice->paid_amount) < 0.005
            && (float)$invoice->total_amount > 0
            && abs(
                (float)$invoice->remaining_amount
                - (float)$invoice->total_amount
            ) < 0.005
            && abs(
                (float)$order->total_amount
                - (float)$invoice->total_amount
            ) < 0.005
        ) {
            return true;
        }

        if ($payments->isEmpty()
            || $payments->contains(
                fn($p)=>!$p->isConfirmed()
            )) return false;

        return (float)$invoice->total_amount > 0
            && abs((float)$invoice->remaining_amount) < 0.005
            && abs(
                (float)$invoice->paid_amount
                - (float)$invoice->total_amount
            ) < 0.005
            && abs(
                (float)$payments->sum('amount')
                - (float)$invoice->paid_amount
            ) < 0.005
            && abs(
                (float)$order->total_amount
                - (float)$invoice->total_amount
            ) < 0.005;
    }

    private function attachCustomer(Request $request, Order $order)
    {
        abort_unless(
            self::canAttach($request->user(),$order),403
        );

        $v=$request->validate([
            'customer_id'=>'required|integer|min:1',
            'customer_snapshot'=>'required|string|size:64',
        ]);

        DB::transaction(function() use($request,$order,$v){

            $locked=Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $invoices=\App\Models\Invoice::withTrashed()
                ->where('order_type','order')
                ->where('order_id',$locked->id)
                ->lockForUpdate()
                ->get();

            abort_if($invoices->count()>1,409);

            $invoice=$invoices->first();

            $locked->setRelation('invoice',$invoice);

            \App\Models\Payment::query()
                ->where('order_type','order')
                ->where('order_id',$locked->id)
                ->lockForUpdate()
                ->get();

            if ($invoice) {
                $invoice->customerPaymentAllocations()
                    ->lockForUpdate()->get();
            }

            abort_unless(
                self::canAttach($request->user(),$locked),403
            );

            if (!hash_equals(
                self::snapshot($locked),
                $v['customer_snapshot']
            )) {
                throw ValidationException::withMessages([
                    'customer_id'=>'تغير الطلب. حدّث الصفحة قبل الحفظ.'
                ]);
            }

            $customer=\App\Models\Customer::query()
                ->accessibleBy($request->user())
                ->availableAt((int)$locked->location_id)
                ->whereKey($v['customer_id'])
                ->lockForUpdate()
                ->first();

            if (!$customer) {
                throw ValidationException::withMessages([
                    'customer_id'=>'العميل غير متاح لهذا الفرع.'
                ]);
            }

            $before=[
                'customer_id'=>$locked->customer_id,
                'invoice_customer_id'=>$invoice?->customer_id,
                ...self::details($locked),
            ];

            $after=[
                'customer_id'=>$customer->id,
                'guest_name'=>$customer->name,
                'guest_phone'=>$customer->phone,
            ];

            // Keep the actual order delivery address.
            // Never replace it with a different saved address.
            $locked->forceFill($after)->saveQuietly();

            if ($invoice) {
                $invoice->forceFill([
                    'customer_id'=>$customer->id
                ])->saveQuietly();
            }

            ActivityLog::query()->create([
                'user_id'=>$request->user()->id,
                'action'=>'restaurant.order.customer_attached',
                'module'=>'restaurant',
                'record_type'=>'orders',
                'record_id'=>$locked->id,
                'old_values'=>$before,
                'new_values'=>[
                    ...$after,
                    'invoice_customer_id'=>$invoice?->customer_id,
                ],
                'metadata'=>[
                    'location_id'=>$locked->location_id,
                    'invoice_id'=>$invoice?->id,
                    'financial_amounts_changed'=>false,
                ],
                'ip_address'=>$request->ip(),
                'created_at'=>now(),
            ]);
        },3);

        return redirect()
            ->route('orders.delivery-correction',$order)
            ->with('success',
                'تم ربط العميل بالطلب بنجاح دون تغيير مبالغ الفاتورة أو المدفوعات.'
            );
    }

    public function store(Request $request, Order $order)
    {

        if ($request->input('customer_operation') === 'attach') {
            return $this->attachCustomer($request,$order);
        }


        abort_unless(self::allowed($request->user(),$order),403);
        $v=$request->validate([
            'guest_name'=>'required|string|max:150',
            'guest_phone'=>'nullable|string|max:30',
            'delivery_address'=>'nullable|string|max:255',
            'customer_snapshot'=>'required|string|size:64',
        ]);
        DB::transaction(function() use($request,$order,$v){
            $locked=Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $locked->setRelation('invoice',$locked->invoice()->lockForUpdate()->first());
            abort_unless(self::allowed($request->user(),$locked),403);
            if (!hash_equals(self::snapshot($locked),$v['customer_snapshot'])) {
                throw ValidationException::withMessages(['guest_name'=>'تغيرت بيانات الطلب. حدّث الصفحة قبل الحفظ.']);
            }
            $before=self::details($locked);
            $after=$before;
            foreach (array_keys($before) as $key) {
                if (array_key_exists($key,$v)) $after[$key]=isset($v[$key])?trim($v[$key]):null;
            }
            if (blank($after['guest_name'])) throw ValidationException::withMessages(['guest_name'=>'أدخل اسم العميل.']);
            if ($before===$after) return;
            // Only contact metadata; do not fire order lifecycle or accounting observers.
            $locked->forceFill($after)->saveQuietly();
            ActivityLog::query()->create([
                'user_id'=>$request->user()->id,'action'=>'restaurant.order.guest_details_corrected',
                'module'=>'restaurant','record_type'=>'orders','record_id'=>$locked->id,
                'old_values'=>$before,'new_values'=>$after,
                'metadata'=>['location_id'=>$locked->location_id,'invoice_id'=>$locked->invoice?->id,
                    'financial_change'=>false],
                'ip_address'=>$request->ip(),'created_at'=>now(),
            ]);
        },3);
        return redirect()->route('orders.delivery-correction',$order)
            ->with('success','تم حفظ بيانات العميل دون تغيير الفاتورة أو المدفوعات أو المخزون.');
    }
}
