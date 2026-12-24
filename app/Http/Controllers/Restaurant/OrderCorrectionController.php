<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderCorrectionController extends Controller
{
    private const ACTION = 'restaurant.order.delivery_followup';

    private function authorizeCorrection(Request $request, Order $order): void
    {
        $user = $request->user();

        abort_unless($user, 403);

        abort_unless(
            $order->isRestaurantOrder()
            && in_array(
                $order->statusValue(),
                ['confirmed', 'completed'],
                true
            ),
            422,
            'متابعة التسليم متاحة للطلبات المؤكدة والمكتملة فقط.'
        );

        if ($user->isAdmin()) {
            return;
        }

        abort_unless(
            $user->checkPermissionTo(
                'restaurant_orders.correct_delivery',
                'web'
            ),
            403
        );

        abort_unless(
            $user->can('restaurant_pos.use')
            || $user->can('orders.view'),
            403
        );

        abort_unless(
            $user->primaryLocation()?->id !== null
            && (int) $user->primaryLocation()->id
                === (int) $order->location_id,
            403
        );
    }

    private function history(Order $order)
    {
        return ActivityLog::query()
            ->where('action', self::ACTION)
            ->where('record_type', 'orders')
            ->where('record_id', $order->id);
    }

    public function handle(Request $request, Order $order)
    {
        $this->authorizeCorrection($request, $order);

        // TISH-ORDER-AMENDMENT-V39.9
        if (
            $request->isMethod('POST')
            && $request->input('operation') === 'amend'
        ) {
            $updated = app(
                \App\Services\Restaurant\TishOrderAmendmentService::class
            )->amend($request,$order);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'status' => $updated->statusValue(),
                    'total' => (float) $updated->total_amount,
                ])->header('Cache-Control', 'no-store, private');
            }

            return redirect()->route(
                'orders.delivery-correction',['order'=>$updated,'section'=>'items']
            )->with(
                'success',
                'تم تعديل الطلب والفاتورة بنجاح.'
            );
        }



        if ($request->isMethod('GET')) {
            $order->loadMissing(['items.modifiers', 'invoice']);

            $history = $this->history($order)
                ->with('user')
                ->latest('id')
                ->get();

            $ticket = null;

            if ($request->filled('ticket')) {
                $ticket = $history->firstWhere(
                    'id',
                    $request->integer('ticket')
                );

                abort_unless($ticket, 404);
            }

            return response()->view(
                'restaurant.order-correction',
                compact('order', 'history', 'ticket')
            )->header('Cache-Control', 'private, no-store');
        }

        $data = $request->validate([
            'order_item_id' => ['required', 'integer'],
            'quantity' => [
                'required',
                'numeric',
                'min:0.001',
                'max:999999',
                'decimal:0,3',
            ],
            'reason' => [
                'required',
                'string',
                'min:8',
                'max:500',
            ],
            'already_prepared' => ['accepted'],
            'request_key' => ['required', 'uuid'],
        ]);

        $logId = DB::transaction(function () use (
            $order, $data, $request
        ) {
            $locked = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            $this->authorizeCorrection($request, $locked);

            $history = $this->history($locked)->get();

            // Safe retry of the same request.
            $existing = $history->first(
                fn ($log) =>
                    ($log->metadata['request_key'] ?? null)
                    === $data['request_key']
            );

            if ($existing) {
                $same =
                    (int) ($existing->new_values['item_id'] ?? 0)
                        === (int) $data['order_item_id']
                    && abs(
                        (float) ($existing->new_values['quantity'] ?? 0)
                        - (float) $data['quantity']
                    ) < 0.0001
                    && ($existing->metadata['reason'] ?? null)
                        === trim($data['reason']);

                if (!$same) {
                    throw ValidationException::withMessages([
                        'request_key' => 'تغيرت بيانات المحاولة. افتح النموذج مجددًا.',
                    ]);
                }

                return $existing->id;
            }

            $item = $locked->items()
                ->with('modifiers')
                ->whereKey($data['order_item_id'])
                ->first();

            if (!$item || (float) $item->quantity <= 0) {
                throw ValidationException::withMessages([
                    'order_item_id' => 'الصنف غير موجود في الطلب الحالي.',
                ]);
            }

            $previous = $history
                ->filter(fn ($log) =>
                    (int) ($log->new_values['item_id'] ?? 0)
                    === (int) $item->id
                )
                ->sum(fn ($log) =>
                    (float) ($log->new_values['quantity'] ?? 0)
                );

            $quantity = round((float) $data['quantity'], 3);

            if (
                $previous + $quantity
                > (float) $item->quantity + 0.0001
            ) {
                throw ValidationException::withMessages([
                    'quantity' =>
                        'الكمية تتجاوز كمية الصنف الأصلية بعد احتساب المتابعات السابقة.',
                ]);
            }

            // Record a delivery follow-up only.
            // Do not change stock, invoice or payment.
            $log = ActivityLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => self::ACTION,
                'module' => 'restaurant',
                'record_type' => 'orders',
                'record_id' => $locked->id,

                'old_values' => [
                    'order_total' => $locked->total_amount,
                    'original_quantity' => $item->quantity,
                ],

                'new_values' => [
                    'item_id' => $item->id,
                    'product_name' => $item->product_name,
                    'variant' => $item->variant_name_snapshot,
                    'quantity' => $quantity,
                    'kitchen_notes' => $item->kitchen_notes,

                    'modifiers' => $item->modifiers
                        ->map(fn ($modifier) => [
                            'name' => $modifier->modifier_name_snapshot,
                            'quantity' => $modifier->quantity,
                        ])->values()->all(),

                    'order_total' => $locked->total_amount,
                    'additional_charge' => 0,
                ],

                'metadata' => [
                    'location_id' => $locked->location_id,
                    'order_number' => $locked->order_number,
                    'request_key' => $data['request_key'],
                    'reason' => trim($data['reason']),
                    'type' => 'prepared_item_not_delivered',
                    'employee_confirmed_prepared' => true,
                    'inventory_changed' => false,
                    'invoice_changed' => false,
                ],

                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);

            return $log->id;
        });

        return redirect()->route(
            'orders.delivery-correction',
            ['order' => $order, 'ticket' => $logId]
        )->with(
            'success',
            'تم تسجيل متابعة الصنف. لا يوجد مبلغ إضافي على العميل.'
        );
    }
}
