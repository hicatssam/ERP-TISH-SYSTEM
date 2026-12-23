<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Services\Inventory\ReconciliationApprovalService;
use Illuminate\Http\Request;

class ReconciliationApprovalController extends Controller
{
    public function approve(
        Request $request,
        int $document,
        ReconciliationApprovalService $approval
    ) {
        abort_unless(
            $request->user()->isAdmin() &&
            $request->user()->can('inventory.count'),
            403
        );

        abort_unless(
            config('inventory_reconciliation.posting_enabled', false),
            403,
            'ترحيل الجرد غير مفعل حالياً.'
        );

        $data = $request->validate([
            'mode' => ['required', 'in:selected,all'],
            'items' => ['required_if:mode,selected', 'array', 'max:500'],
            'items.*' => ['required', 'integer', 'min:1', 'distinct'],
            'confirmed' => ['required', 'accepted'],
            'revisions' => ['required', 'array', 'max:500'],
            'revisions.*' => ['required', 'integer', 'min:1'],
            'deferred' => ['sometimes', 'array', 'max:500'],
            'deferred.*' => ['array', 'max:1000'],
            'deferred.*.*.consumption_id' => [
                'required', 'integer', 'min:1'
            ],
            'deferred.*.*.pending_quantity' => [
                'required', 'numeric', 'gt:0', 'decimal:0,3'
            ],
            'deferred_confirmed' => ['sometimes', 'array'],
            'deferred_confirmed.*' => ['accepted'],
        ]);


        // TISH V440 DEFERRED CONFIRMATION

        $confirmedDeferred = [];

        $selectedIds = array_map(
            'intval',
            $data['items'] ?? []
        );

        foreach (($data['deferred'] ?? []) as $id => $rows) {

            if (
                $data['mode'] === 'selected' &&
                !in_array((int)$id,$selectedIds,true)
            ) {
                continue;
            }

            if (!isset($data['deferred_confirmed'][$id])) {
                continue;
            }

            $confirmedDeferred[(int)$id] = $rows;
        }

        try {
            $result = $approval->approve(
                $document,
                (int)$request->user()->id,
                $data['items'] ?? [],
                $data['mode'] === 'all',
                $confirmedDeferred,
                $data['revisions']
            );
        } catch (\Illuminate\Database\QueryException $e) {
            throw $e;
        } catch (\RuntimeException $e) {

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], 409);
            }

            return back()->withErrors([
                'approval' => $e->getMessage(),
            ]);
        }


        if ($request->expectsJson()) {
            return response()->json($result);
        }

        return redirect()
            ->route('inventory.reconciliation.index', [
                'document' => $document,
            ])
            ->with(
                'success',
                'تم اعتماد '.$result['posted_now'].' مادة بنجاح.'
            );
    }
}
