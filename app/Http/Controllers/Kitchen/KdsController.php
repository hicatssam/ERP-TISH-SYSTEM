<?php

namespace App\Http\Controllers\Kitchen;

use App\Enums\KitchenTicketStatus;
use App\Http\Controllers\Controller;
use App\Models\KitchenStation;
use App\Models\KitchenTicket;
use App\Models\SystemSetting;
use App\Services\Kitchen\KitchenContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KdsController extends Controller
{
    public function __construct(
        private readonly KitchenContextService $context
    ) {
    }

    public function index(Request $request)
    {
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        $locations = $this->context->selectableLocations(
            $request->user()
        );

        $stations = KitchenStation::query()
            ->forLocation($location->id)
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'code',
                'target_minutes',
                'is_default',
            ]);

        $settings = [
            'poll_seconds' => max(
                2,
                min(
                    15,
                    (int) SystemSetting::get(
                        'kds_poll_seconds',
                        3
                    )
                )
            ),
            'warning_minutes' => max(
                1,
                (int) SystemSetting::get(
                    'kds_warning_minutes',
                    10
                )
            ),
            'critical_minutes' => max(
                2,
                (int) SystemSetting::get(
                    'kds_critical_minutes',
                    20
                )
            ),
            'sound_enabled' => (bool) SystemSetting::get(
                'kds_sound_enabled',
                true
            ),
            'sound_volume' => max(
                0,
                min(
                    100,
                    (int) SystemSetting::get(
                        'kds_sound_volume',
                        70
                    )
                )
            ),
        ];

        if (
            $settings['critical_minutes']
            <= $settings['warning_minutes']
        ) {
            $settings['critical_minutes'] =
                $settings['warning_minutes'] + 1;
        }

        return view(
            'kitchen.kds.index',
            compact(
                'location',
                'locations',
                'stations',
                'settings',
            )
        );
    }

    public function feed(Request $request): JsonResponse
    {
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        $stationId = $request->integer('station_id') ?: null;

        if ($stationId) {
            abort_unless(
                KitchenStation::query()
                    ->forLocation($location->id)
                    ->whereKey($stationId)
                    ->exists(),
                403,
                'محطة المطبخ لا تتبع الفرع المحدد.'
            );
        }

        $warningMinutes = max(
            1,
            (int) SystemSetting::get(
                'kds_warning_minutes',
                10
            )
        );

        $criticalMinutes = max(
            $warningMinutes + 1,
            (int) SystemSetting::get(
                'kds_critical_minutes',
                20
            )
        );

        $tickets = KitchenTicket::query()
            ->forLocation($location->id)
            ->open()
            ->when(
                $stationId,
                fn ($query) => $query->where(
                    'kitchen_station_id',
                    $stationId
                )
            )
            ->with([
                'station:id,name,code,target_minutes',
                'order:id,order_number,restaurant_service_type,restaurant_table_id,waiter_id,guest_count,notes,created_at',
                'order.restaurantTable:id,area_id,code,name',
                'order.restaurantTable.area:id,name',
                'order.waiter:id,employee_id,username',
                'order.waiter.employee:id,full_name',
                'items:id,kitchen_ticket_id,product_name,quantity,status,kitchen_notes,routing_source',
            ])
            ->orderByDesc('priority')
            ->orderBy('queued_at')
            ->orderBy('id')
            ->limit(120)
            ->get();

        $payload = $tickets->map(
            function (KitchenTicket $ticket) use (
                $warningMinutes,
                $criticalMinutes
            ): array {
                $ageSeconds = $ticket->ageSeconds();
                $ageMinutes = intdiv($ageSeconds, 60);

                $timing = 'normal';

                if ($ageMinutes >= $criticalMinutes) {
                    $timing = 'critical';
                } elseif ($ageMinutes >= $warningMinutes) {
                    $timing = 'warning';
                }

                $order = $ticket->order;
                $table = $order?->restaurantTable;

                return [
                    'id' => $ticket->id,
                    'ticket_number' => $ticket->ticket_number,
                    'status' => $ticket->statusValue(),
                    'status_label' => $ticket->status?->label(),
                    'priority' => $ticket->priority,
                    'urgent' => $ticket->isUrgent(),
                    'station' => [
                        'id' => $ticket->station?->id,
                        'name' => $ticket->station?->name,
                        'target_minutes' => $ticket->station?->target_minutes,
                    ],
                    'order' => [
                        'id' => $order?->id,
                        'number' => $order?->order_number,
                        'service_type' => $order?->restaurant_service_type?->value
                            ?? $order?->restaurant_service_type,
                        'service_type_label' => $order?->restaurant_service_type?->label(),
                        'guest_count' => $order?->guest_count,
                        'waiter' => $order?->waiter?->employee?->full_name
                            ?? $order?->waiter?->username,
                        'notes' => $order?->notes,
                    ],
                    'table' => $table
                        ? [
                            'id' => $table->id,
                            'name' => $table->displayName(),
                            'area' => $table->area?->name,
                        ]
                        : null,
                    'items' => $ticket->items
                        ->map(
                            fn ($item) => [
                                'id' => $item->id,
                                'name' => $item->product_name,
                                'quantity' => (float) $item->quantity,
                                'status' => $item->status instanceof \BackedEnum
                                    ? $item->status->value
                                    : (string) $item->status,
                                'kitchen_notes' => $item->kitchen_notes,
                                'routing_source' => $item->routing_source instanceof \BackedEnum
                                    ? $item->routing_source->value
                                    : $item->routing_source,
                            ]
                        )
                        ->values(),
                    'queued_at' => $ticket->queued_at?->toIso8601String(),
                    'age_seconds' => $ageSeconds,
                    'timing' => $timing,
                    'updated_at' => $ticket->updated_at?->toIso8601String(),
                ];
            }
        )->values();

        return response()->json([
            'location_id' => $location->id,
            'server_time' => now()->toIso8601String(),
            'latest_ticket_id' => (int) ($tickets->max('id') ?? 0),
            'counts' => [
                'queued' => $tickets
                    ->filter(
                        fn (KitchenTicket $ticket) =>
                            $ticket->statusValue() === KitchenTicketStatus::QUEUED->value
                    )
                    ->count(),
                'preparing' => $tickets
                    ->filter(
                        fn (KitchenTicket $ticket) =>
                            $ticket->statusValue() === KitchenTicketStatus::PREPARING->value
                    )
                    ->count(),
                'ready' => $tickets
                    ->filter(
                        fn (KitchenTicket $ticket) =>
                            $ticket->statusValue() === KitchenTicketStatus::READY->value
                    )
                    ->count(),
                'urgent' => $tickets
                    ->filter(fn (KitchenTicket $ticket) => $ticket->isUrgent())
                    ->count(),
            ],
            'tickets' => $payload,
        ]);
    }

    // TISH-POS-KITCHEN-HISTORY-V234
    public function posFeed(Request $request): JsonResponse
    {
        $data = $request->validate([
            'location_id' => ['required', 'integer'],
            'scope' => ['nullable', 'in:active,history'],
            'status' => [
                'nullable',
                'in:queued,preparing,ready,served,cancelled'
            ],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'station_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'counts_only' => ['nullable', 'boolean'],
        ]);

        $location = $this->context->resolveLocation(
            $request->user(),
            (int) $data['location_id']
        );

        $base = KitchenTicket::query()
            ->forLocation($location->id);

        $activeCounts = (clone $base)
            ->open()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [
            'queued' => (int) ($activeCounts['queued'] ?? 0),
            'preparing' => (int) ($activeCounts['preparing'] ?? 0),
            'ready' => (int) ($activeCounts['ready'] ?? 0),
        ];

        if ($request->boolean('counts_only')) {
            return response()->json([
                'location_id' => $location->id,
                'counts' => $counts,
            ])->header('Cache-Control', 'private, no-store');
        }

        $scope = $data['scope'] ?? 'active';

        $date = $data['date']
            ?? now('Asia/Gaza')->toDateString();

        $start = \Carbon\CarbonImmutable::parse(
            $date,
            'Asia/Gaza'
        )->startOfDay();

        $end = $start->addDay();

        $startUtc = $start->utc();
        $endUtc = $end->utc();

        $history = (clone $base)->where(
            function ($query) use ($startUtc, $endUtc) {
                $query->where(function ($q) use (
                    $startUtc, $endUtc
                ) {
                    $q->where('status', 'served')
                        ->where('served_at', '>=', $startUtc)
                        ->where('served_at', '<', $endUtc);
                })->orWhere(function ($q) use (
                    $startUtc, $endUtc
                ) {
                    $q->where('status', 'cancelled')
                        ->where('cancelled_at', '>=', $startUtc)
                        ->where('cancelled_at', '<', $endUtc);
                });
            }
        );

        $historyCounts = (clone $history)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts['served'] =
            (int) ($historyCounts['served'] ?? 0);

        $counts['cancelled'] =
            (int) ($historyCounts['cancelled'] ?? 0);

        $query = $scope === 'history'
            ? $history
            : (clone $base)->open();

        if (!empty($data['status'])) {
            $query->where('status', $data['status']);
        }

        if (!empty($data['station_id'])) {
            $stationId = (int) $data['station_id'];

            abort_unless(
                KitchenStation::query()
                    ->forLocation($location->id)
                    ->whereKey($stationId)
                    ->exists(),
                403
            );

            $query->where(
                'kitchen_station_id',
                $stationId
            );
        }

        if (!empty($data['q'])) {
            $term = trim($data['q']);

            $query->where(function ($q) use ($term) {
                $q->where(
                    'ticket_number',
                    'like',
                    "%{$term}%"
                )->orWhereHas('order', function ($o) use ($term) {
                    $o->where(
                        'order_number',
                        'like',
                        "%{$term}%"
                    )->orWhereHas('customer', function ($customer) use ($term) {
                        $customer->where(
                            'name',
                            'like',
                            "%{$term}%"
                        );
                    })->orWhereHas('restaurantTable', function ($table) use ($term) {
                        $table->where(
                            'name',
                            'like',
                            "%{$term}%"
                        )->orWhere(
                            'code',
                            'like',
                            "%{$term}%"
                        );
                    });
                });
            });
        }

        $query->with([
            'station:id,name,code,target_minutes',
            'order:id,order_number,restaurant_service_type,restaurant_table_id,customer_id,guest_count,notes,created_at',
            'order.customer:id,name',
            'order.restaurantTable:id,area_id,code,name',
            'order.restaurantTable.area:id,name',
            'items:id,kitchen_ticket_id,product_name,quantity,status,kitchen_notes',
        ]);

        if ($scope === 'active') {
            $query->orderByDesc('priority')
                ->orderBy('queued_at')
                ->orderBy('id');
        } else {
            $query->orderByDesc('updated_at')
                ->orderByDesc('id');
        }

        $page = $query->paginate(40);

        $payload = $page->getCollection()->map(
            function (KitchenTicket $ticket): array {

                $order = $ticket->order;
                $table = $order?->restaurantTable;

                $terminal = $ticket->status?->isTerminal()
                    ?? false;

                $endedAt = $ticket->served_at
                    ?? $ticket->cancelled_at;

                $age = $terminal && $endedAt && $ticket->queued_at
                    ? max(
                        0,
                        (int) $ticket->queued_at
                            ->diffInSeconds($endedAt)
                    )
                    : $ticket->ageSeconds();

                return [
                    'id' => $ticket->id,
                    'ticket_number' => $ticket->ticket_number,
                    'status' => $ticket->statusValue(),
                    'status_label' => $ticket->status?->label(),
                    'urgent' => $ticket->isUrgent(),
                    'terminal' => $terminal,

                    'station' => [
                        'id' => $ticket->station?->id,
                        'name' => $ticket->station?->name,
                        'target_minutes' =>
                            $ticket->station?->target_minutes,
                    ],

                    'order' => [
                        'id' => $order?->id,
                        'number' => $order?->order_number,
                        'customer' => $order?->customer?->name,
                        'service_type' =>
                            $order?->restaurant_service_type?->value,
                        'service_type_label' =>
                            $order?->restaurant_service_type?->label(),
                        'guest_count' => $order?->guest_count,
                        'notes' => $order?->notes,
                    ],

                    'table' => $table ? [
                        'id' => $table->id,
                        'name' => $table->displayName(),
                        'area' => $table->area?->name,
                    ] : null,

                    'items' => $ticket->items->map(
                        fn ($item) => [
                            'id' => $item->id,
                            'name' => $item->product_name,
                            'quantity' => (float) $item->quantity,
                            'status' => $item->status instanceof \BackedEnum
                                ? $item->status->value
                                : (string) $item->status,
                            'kitchen_notes' => $item->kitchen_notes,
                        ]
                    )->values(),

                    'queued_at' =>
                        $ticket->queued_at?->toIso8601String(),

                    'started_at' =>
                        $ticket->started_at?->toIso8601String(),

                    'ready_at' =>
                        $ticket->ready_at?->toIso8601String(),

                    'served_at' =>
                        $ticket->served_at?->toIso8601String(),

                    'cancelled_at' =>
                        $ticket->cancelled_at?->toIso8601String(),

                    'updated_at' =>
                        $ticket->updated_at?->toIso8601String(),

                    'age_seconds' => $age,
                ];
            }
        )->values();

        $stations = KitchenStation::query()
            ->forLocation($location->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'location_id' => $location->id,
            'server_time' => now()->toIso8601String(),
            'date' => $date,
            'scope' => $scope,
            'counts' => $counts,
            'stations' => $stations,
            'tickets' => $payload,
            'pagination' => [
                'page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'has_more' => $page->hasMorePages(),
            ],
        ])->header('Cache-Control', 'private, no-store');
    }

}
