<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\OpenCashSessionRequest;
use App\Http\Requests\Finance\CloseCashSessionRequest;
use App\Models\CashSession;
use App\Models\Order;
use App\Services\Finance\CashSessionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CashSessionController extends Controller
{
    public function __construct(private readonly CashSessionService $sessions)
    {
    }

    public function index()
    {
        $user = Auth::user();
        $query = CashSession::with(['employee', 'location', 'closedBy']);

        if (\App\Support\CashSessionPermissions::granular($user)) {
            $own = \App\Support\CashSessionPermissions::allows($user, 'view_own');
            $others = \App\Support\CashSessionPermissions::allows($user, 'view_others');

            abort_unless($own || $others, 403);

            if ($own && ! $others) {
                $query->where('employee_id', $user->employee?->id ?? 0);
            }

            if (! $own && $others) {
                $query->where('employee_id', '!=', $user->employee?->id ?? 0);
            }
        }

        if (! $user->isAdmin()) {
            $locationId = $user->primaryLocation()?->id;
            $query->where('location_id', $locationId);
        }

        $sessions = $query->latest('opened_at')->paginate(20);
        $activeSession = CashSession::where('employee_id', $user->employee?->id)
            ->where('status', 'open')->first();

        $pendingOrders = $activeSession
            ? $this->sessions->pendingOrderCount($activeSession)
            : 0;

        return view('finance.cash-sessions.index', compact('sessions', 'activeSession', 'pendingOrders'));
    }

    public function open(OpenCashSessionRequest $request)
    {
        $this->authorize('open', CashSession::class);

        $user     = Auth::user();
        $employee = $user->employee;

        if (! $employee) {
            return back()->with('error', 'لا يوجد سجل موظف مرتبط بهذا الحساب.');
        }

        $locationId = $user->primaryLocation()?->id;
        abort_unless($locationId, 403, 'لا يوجد موقع رئيسي مرتبط بالحساب.');

        $this->sessions->open($user, $employee, (int) $locationId, $request->validated('opening_balance'));

        return back()->with('success', 'تم فتح جلسة الكاشير.');
    }

    public function close(CloseCashSessionRequest $request, CashSession $cashSession)
    {
        $this->authorize('close', $cashSession);

        $this->sessions->close(Auth::user(), $cashSession, $request->validated());

        return back()->with('success', 'تم إغلاق جلسة الكاشير.');
    }
    public function report(CashSession $cashSession): \Illuminate\View\View
    {
        if (\App\Support\CashSessionPermissions::granular(Auth::user())) {
            abort_unless(
                \App\Support\CashSessionPermissions::canSession(
                    Auth::user(), $cashSession, 'report'
                ),
                403
            );
        } else {
            $this->authorize('view', $cashSession);
        }
        abort_unless(! $cashSession->isOpen(), 404, 'تقرير الإغلاق متاح فقط للورديات المغلقة.');


        
// TISH-HOSPITALITY-SHIFT-V2

        $cashierUserIds = DB::table('users')
            ->where('employee_id', $cashSession->employee_id)
            ->pluck('id');

        $complimentarySummary = null;

        if (
            $cashierUserIds->count() === 1
            && $cashSession->closed_at
        ) {

            $query = Order::query()
                ->where('location_id', $cashSession->location_id)
                ->where('created_by', $cashierUserIds->first())
                ->where('order_source', 'restaurant_pos')
                ->where('created_at', '>=', $cashSession->opened_at)
                ->where('created_at', '<=', $cashSession->closed_at)
                ->where(function ($q) {
                    $q->where(
                        'payment_arrangement',
                        'complimentary'
                    )->orWhereHas('items', function ($items) {
                        $items->where('is_complimentary', true)
                            ->where('discount_amount', '>', 0);
                    });
                });

            $approved = (clone $query)
                ->whereIn('status', ['confirmed', 'completed']);

            $full = (clone $approved)
                ->where('payment_arrangement', 'complimentary');

            $partial = (clone $approved)
                ->where(function ($q) {
                    $q->whereNull('payment_arrangement')
                        ->orWhere(
                            'payment_arrangement',
                            '!=',
                            'complimentary'
                        );
                });

            $lineValue = static function ($orders): float {

                return (float) \App\Models\OrderItem::query()
                    ->whereIn(
                        'order_id',
                        (clone $orders)->select('orders.id')
                    )
                    ->where('is_complimentary', true)
                    ->sum('discount_amount');
            };

            $fullValue = round(
                (float) (clone $full)->sum('discount_amount')
                + $lineValue($full),
                2
            );

            $partialValue = round(
                $lineValue($partial),
                2
            );

            $complimentarySummary = [
                'count' => (clone $approved)->count(),

                'value' => round(
                    $fullValue + $partialValue,
                    2
                ),

                'full_count' => (clone $full)->count(),

                'full_value' => $fullValue,

                'partial_count' => (clone $partial)->count(),

                'partial_value' => $partialValue,

                'cancelled' => (clone $query)
                    ->where('status', 'cancelled')
                    ->count(),
            ];
        }

        return view('finance.cash-sessions.report', [
            'session' => $cashSession->load(['employee', 'location', 'closedBy']),
            'complimentarySummary' => $complimentarySummary,
        ]);
    }
}
