<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosBatchAppendService
{
    public function __construct(
        private OrderService $orders
    ) {}


    // TISH-BATCH-RECOVERY-V93

    public function recovery(
        Order $order,
        string $token,
        User $user,
        bool $cancel = false
    ): array {
        return DB::transaction(function () use (
            $order, $token, $user, $cancel
        ) {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            abort_unless(
                $user->can('update', $order)
                && \App\Support\TishPosNegativeStock::order(
                    $order, $user
                ),
                403
            );

            $token = strtolower($token);

            $meta = $order->public_order_meta ?? [];

            if (is_string($meta)) {
                $meta = json_decode(
                    $meta, true, 512, JSON_THROW_ON_ERROR
                );
            }

            if (!is_array($meta)) {
                throw ValidationException::withMessages([
                    'batch_token' => 'بيانات الطلب غير صالحة.'
                ]);
            }

            $previous =
                $meta['pos_batch_appends'][$token] ?? null;

            if ($previous) {
                abort_unless(
                    (int) ($previous['user_id'] ?? 0)
                        === (int) $user->id,
                    403
                );

                return [
                    'state' => 'committed',
                    'order_id' => $order->id,
                ];
            }

            $cancelled =
                $meta['pos_batch_cancelled'][$token] ?? null;

            if ($cancelled) {
                abort_unless(
                    (int) ($cancelled['user_id'] ?? 0)
                        === (int) $user->id,
                    403
                );

                return [
                    'state' => 'cancelled',
                    'order_id' => $order->id,
                ];
            }

            if (!$cancel) {
                return [
                    'state' => 'unknown',
                    'order_id' => $order->id,
                ];
            }

            $meta['pos_batch_cancelled'][$token] = [
                'user_id' => $user->id,
                'cancelled_at' => now()->toDateTimeString(),
            ];

            $order->forceFill([
                'public_order_meta' => $meta,
            ])->save();

            return [
                'state' => 'cancelled',
                'order_id' => $order->id,
            ];

        }, 3);
    }

    public function append(
        Order $order,
        array $data,
        User $user
    ): Order {
        return DB::transaction(function () use ($order, $data, $user) {

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            abort_unless(
                $user->can('update', $order)
                && \App\Support\TishPosNegativeStock::order($order, $user),
                403
            );

            $token = strtolower($data['batch_token']);

            $hash = hash(
                'sha256',
                json_encode(
                    [$user->id, $data],
                    JSON_THROW_ON_ERROR
                )
            );

            $meta = $order->public_order_meta ?? [];

            if (is_string($meta)) {
                $meta = json_decode(
                    $meta, true, 512, JSON_THROW_ON_ERROR
                );
            }

            if (!is_array($meta)) {
                throw ValidationException::withMessages([
                    'items' => 'بيانات الطلب الداخلية غير صالحة.'
                ]);
            }

            
            if (isset($meta['pos_batch_cancelled'][$token])) {
                throw ValidationException::withMessages([
                    'batch_token' =>
                        'تم إلغاء هذه العملية ولا يمكن تنفيذها.'
                ]);
            }

            $previous = $meta['pos_batch_appends'][$token] ?? null;


            if ($previous) {
                if (($previous['hash'] ?? null) !== $hash) {
                    throw ValidationException::withMessages([
                        'items' => 'رمز العملية مستخدم لطلب مختلف.'
                    ]);
                }

                return $order->fresh(['invoice']);
            }

            if (
                $order->statusValue() !== 'confirmed'
                || abs(
                    (float) $order->total_amount
                    - (float) $data['expected_total']
                ) > 0.004
            ) {
                throw ValidationException::withMessages([
                    'items' => 'تغير حساب الطلب. أعد تحميل الحساب.'
                ]);
            }

            foreach ($data['items'] as $index => $line) {

                $hex = substr(
                    hash('sha256', $token . ':' . $index),
                    0,
                    32
                );

                $hex[12] = '4';
                $hex[16] = '8';

                $line['append_token'] =
                    substr($hex, 0, 8) . '-' .
                    substr($hex, 8, 4) . '-' .
                    substr($hex, 12, 4) . '-' .
                    substr($hex, 16, 4) . '-' .
                    substr($hex, 20, 12);

                $line['expected_total'] =
                    (float) $order->total_amount;

                $order = $this->orders->appendPosLine(
                    $order,
                    $line,
                    $user
                );
            }

            $meta = $order->public_order_meta ?? [];

            if (is_string($meta)) {
                $meta = json_decode(
                    $meta, true, 512, JSON_THROW_ON_ERROR
                );
            }

            $meta['pos_batch_appends'][$token] = [
                'hash' => $hash,
                'user_id' => $user->id,
                'items_count' => count($data['items']),
                'created_at' => now()->toDateTimeString(),
            ];

            $order->forceFill([
                'public_order_meta' => $meta
            ])->save();

            return $order->fresh(['invoice']);

        }, 3);
    }
}
