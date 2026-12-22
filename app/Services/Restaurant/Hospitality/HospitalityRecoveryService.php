<?php

declare(strict_types=1);

namespace App\Services\Restaurant\Hospitality;

use App\Models\Order;
use App\Models\User;
use App\Models\PosHospitalityEvent;
use App\Models\PosHospitalityCancellation;
use App\Support\PosComplimentaryGuard;
use App\Support\TishPosNegativeStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class HospitalityRecoveryService
{
    public function resolve(
        Order $order,
        User $actor,
        string $token,
        bool $cancel = false
    ): array {
        if (!Str::isUuid($token)) {
            throw ValidationException::withMessages([
                'operation_token' => 'رمز العملية غير صالح.',
            ]);
        }

        $token = strtolower($token);

        return DB::transaction(function () use (
            $order,
            $actor,
            $token,
            $cancel
        ): array {
            $locked = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            abort_unless(
                $actor->can('update', $locked)
                && $actor->can('orders.create')
                && HospitalityPolicy::allowsRecovery($actor)
                && TishPosNegativeStock::order(
                    $locked, $actor
                ),
                403
            );

            $event = PosHospitalityEvent::query()
                ->where('operation_token', $token)
                ->lockForUpdate()
                ->first();

            if ($event) {
                abort_unless(
                    (int) $event->order_id === (int) $locked->id
                    && (int) $event->actor_id === (int) $actor->id,
                    403
                );

                return [
                    'state' => 'committed',
                    'event_id' => (int) $event->id,
                    'mode' => $event->mode,
                    'invoice_id' => (int) $event->invoice_id,
                    'order_item_id' => $event->order_item_id,
                ];
            }

            $record = PosHospitalityCancellation::query()
                ->where('order_id', $locked->id)
                ->where('operation_token', $token)
                ->lockForUpdate()
                ->first();

            if ($record) {
                abort_unless(
                    (int) $record->actor_id === (int) $actor->id,
                    403
                );

                return ['state' => 'cancelled'];
            }

            if (!$cancel) {
                return ['state' => 'not_found'];
            }

            PosHospitalityCancellation::query()->create([
                'operation_token' => $token,
                'order_id' => $locked->id,
                'actor_id' => $actor->id,
            ]);

            return ['state' => 'cancelled'];

        }, 3);
    }
}
