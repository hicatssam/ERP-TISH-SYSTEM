<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin()
            || $user->checkPermissionTo('orders.view');
    }

    public function view(User $user, Order $order): bool
    {
        // TISH-POS-SECURITY-V29127293
        if (
            $order->isRestaurantOrder()
            && ! \App\Support\PosPermissions::allows(
                $user, 'orders.details'
            )
        ) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->checkPermissionTo('orders.view')
            && $this->belongsToUserLocation($user, $order);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin()
            || $user->checkPermissionTo('orders.create');
    }

    public function update(User $user, Order $order): bool
    {
        // TISH-POS-SECURITY-V29127293
        if (
            $order->isRestaurantOrder()
            && ! \App\Support\PosPermissions::allows(
                $user, 'drafts.update'
            )
        ) {
            return false;
        }

        if (! in_array(
            $this->statusValue($order),
            ['draft', 'confirmed'],
            true
        )) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->checkPermissionTo('orders.update')
            && $this->belongsToUserLocation($user, $order);
    }

    public function confirm(User $user, Order $order): bool
    {
        // TISH-POS-SECURITY-V29127293
        if (
            $order->isRestaurantOrder()
            && ! \App\Support\PosPermissions::allows(
                $user, 'orders.confirm'
            )
        ) {
            return false;
        }

        if ($this->statusValue($order) !== 'draft') {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->checkPermissionTo('orders.confirm')
            && $this->belongsToUserLocation($user, $order);
    }

    public function cancel(User $user, Order $order): bool
    {

        // TISH-CANCELLATION-PERMISSIONS-V1
        if (
            $order->isRestaurantOrder()
            && $this->statusValue($order) === 'confirmed'
            && !$user->isAdmin()
            && !$user->checkPermissionTo(
                'restaurant_pos.cancellation.confirmed', 'web'
            )
        ) {
            return false;
        }

        if (
            $order->isRestaurantOrder()
            && $this->statusValue($order) === 'draft'
            && ! \App\Support\PosPermissions::allows(
                $user, 'drafts.cancel'
            )
        ) {
            return false;
        }

        if (! in_array(
            $this->statusValue($order),
            ['draft', 'confirmed'],
            true
        )) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        // A missing optional permission must deny safely rather than trigger HTTP 500.
        return $user->checkPermissionTo('orders.cancel', 'web')
            && $this->belongsToUserLocation($user, $order);
    }

    public function complete(User $user, Order $order): bool
    {
        // TISH-POS-SECURITY-V29127293
        if (
            $order->isRestaurantOrder()
            && ! \App\Support\PosPermissions::allows(
                $user, 'orders.complete'
            )
        ) {
            return false;
        }

        if ($this->statusValue($order) !== 'confirmed') {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->checkPermissionTo('orders.complete')
            && $this->belongsToUserLocation($user, $order);
    }

    public function delete(User $user, Order $order): bool
    {
        return $user->isAdmin();
    }

    private function statusValue(Order $order): string
    {
        return $order->status instanceof \BackedEnum
            ? $order->status->value
            : (string) $order->status;
    }

    /** A list asks this for every order; the branch is read once per request. */
    private static function primaryLocationId(User $user): ?int
    {
        $request = request();
        $key = 'order-policy.primary-location.'.$user->getKey();
        if (! $request->attributes->has($key)) {
            $request->attributes->set($key, $user->primaryLocation()?->id);
        }

        return $request->attributes->get($key);
    }

    private function belongsToUserLocation(
        User $user,
        Order $order
    ): bool {
        $locationId = self::primaryLocationId($user);

        return $locationId !== null
            && (int) $order->location_id === (int) $locationId;
    }
}
