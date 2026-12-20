<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Services\Inventory\InventoryReconciliationPlanService;
use Illuminate\Http\Request;

class ReconciliationPlanController extends Controller
{
    public function show(
        Request $request,
        int $document,
        InventoryReconciliationPlanService $service
    ) {
        abort_unless(
            $request->user()->isAdmin() &&
            $request->user()->can('inventory.count'),
            403
        );

        $plan = $service->build($document);

        if ($request->expectsJson()) {
            return response()->json($plan);
        }

        return view(
            'inventory.reconciliation.plan',
            compact('plan')
        );
    }
}
