<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\RestaurantArea;
use App\Models\RestaurantTable;
use App\Services\ActivityLogger;
use App\Services\Restaurant\RestaurantContextService;
use App\Services\Restaurant\RestaurantTableService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Http\JsonResponse;

class RestaurantTableController extends Controller
{
    public function __construct(
        private readonly RestaurantContextService $context,
        private readonly RestaurantTableService $tables
    ) {
    }

    public function index(Request $request)
    {
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        $locations = $this->context->selectableLocations($request->user());

        $areas = RestaurantArea::query()
            ->forLocation($location->id)
            ->with([
                'tables' => fn ($query) => $query
                    ->with([
                        'activeSession.openedBy.employee',
                        'activeSession.diningGroup',
                        'activeSession.orders',
                    ])
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->orderBy('code'),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $unassignedTables = RestaurantTable::query()
            ->forLocation($location->id)
            ->whereNull('area_id')
            ->with([
                'activeSession.openedBy.employee',
                        'activeSession.diningGroup',
                'activeSession.orders',
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('code')
            ->get();

        return view('restaurant.tables.index', compact(
            'location',
            'locations',
            'areas',
            'unassignedTables',
        ));
    }

    public function statusFeed(Request $request): JsonResponse
    {
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        $tables = RestaurantTable::query()
            ->forLocation($location->id)
            ->with(['activeSession.orders.kitchenTickets'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function (RestaurantTable $table): array {
                $session = $table->activeSession;
                $openOrders = $session
                    ? $session->orders->filter(function ($order): bool {
                        $status = $order->status instanceof \BackedEnum ? $order->status->value : (string) $order->status;
                        if (in_array($status, ['completed', 'cancelled'], true)) {
                            return false;
                        }
                        $tickets = $order->relationLoaded('kitchenTickets') ? $order->kitchenTickets : $order->kitchenTickets()->get();
                        if ($tickets->isEmpty()) {
                            return true;
                        }
                        return $tickets->contains(function ($ticket): bool {
                            $tStatus = $ticket->status instanceof \BackedEnum ? $ticket->status->value : (string) $ticket->status;
                            return ! in_array($tStatus, ['served', 'completed', 'cancelled'], true);
                        });
                    })->count()
                    : 0;

                return [
                    'id' => $table->id,
                    'active' => (bool) $table->is_active,
                    'occupied' => $session !== null,
                    'session_id' => $session?->id,
                    'group_id' => $session?->restaurant_dining_group_id,
                    'guest_count' => $session?->guest_count ?? 0,
                    'open_orders' => $openOrders,
                    'opened_at' => $session?->opened_at?->toIso8601String(),
                ];
            });

        return response()->json([
            'location_id' => $location->id,
            'generated_at' => now()->toIso8601String(),
            'tables' => $tables,
        ]);
    }

    public function storeArea(Request $request)
    {
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('restaurant_areas', 'name')
                    ->where('location_id', $location->id)
                    ->whereNull('deleted_at'),
            ],
            'code' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $area = RestaurantArea::query()->create([
            ...$data,
            'location_id' => $location->id,
            'is_active' => true,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        ActivityLogger::log(
            userId: $request->user()->id,
            action: 'restaurant.area.created',
            module: 'restaurant',
            recordType: 'restaurant_areas',
            recordId: $area->id,
            newValues: $area->only([
                'location_id', 'name', 'code', 'sort_order', 'is_active',
            ])
        );

        return back()->with('success', 'تم إنشاء منطقة المطعم.');
    }

    public function storeTable(Request $request)
    {
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        $data = $request->validate([
            'area_id' => [
                'nullable',
                'integer',
                Rule::exists('restaurant_areas', 'id')
                    ->where('location_id', $location->id)
                    ->whereNull('deleted_at'),
            ],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('restaurant_tables', 'code')
                    ->where('location_id', $location->id)
                    ->whereNull('deleted_at'),
            ],
            'name' => ['nullable', 'string', 'max:120'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $table = RestaurantTable::query()->create([
            ...$data,
            'location_id' => $location->id,
            'is_active' => true,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        ActivityLogger::log(
            userId: $request->user()->id,
            action: 'restaurant.table.created',
            module: 'restaurant',
            recordType: 'restaurant_tables',
            recordId: $table->id,
            newValues: $table->only([
                'location_id', 'area_id', 'code', 'name',
                'capacity', 'sort_order', 'is_active',
            ])
        );

        return back()->with('success', 'تم إنشاء الطاولة.');
    }


    // TISH-TABLE-EDIT-V39

    public function updateTable(
        Request $request,
        RestaurantTable $restaurantTable
    ) {

        abort_unless(
            $request->user()->can(
                'restaurant_tables.manage'
            ),
            403
        );

        $location=$this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        abort_unless(
            (int)$restaurantTable->location_id
                === (int)$location->id,
            403
        );

        $data=$request->validate([

            'name'=>[
                'nullable',
                'string',
                'max:120',
            ],

            'code'=>[
                'required',
                'string',
                'max:50',

                Rule::unique(
                    'restaurant_tables','code'
                )
                    ->where(
                        'location_id',$location->id
                    )
                    ->ignore($restaurantTable->id),
            ],

            'area_id'=>[
                'nullable',
                'integer',

                Rule::exists(
                    'restaurant_areas','id'
                )
                    ->where(
                        'location_id',$location->id
                    )
                    ->whereNull('deleted_at'),
            ],

            'capacity'=>[
                'required',
                'integer',
                'min:1',
                'max:100',
            ],

            'sort_order'=>[
                'required',
                'integer',
                'min:0',
                'max:999999',
            ],

            'notes'=>[
                'nullable',
                'string',
                'max:1000',
            ],

        ],[

            'code.unique'=>
                'كود الطاولة مستخدم بالفعل في هذا الفرع.',

            'code.required'=>
                'يرجى إدخال كود الطاولة.',

            'area_id.exists'=>
                'المنطقة المختارة لا تتبع هذا الفرع.',

            'capacity.min'=>
                'عدد المقاعد يجب أن يكون مقعدًا واحدًا على الأقل.',

            'capacity.max'=>
                'عدد المقاعد يجب ألا يتجاوز 100.',

        ]);

        $fields=[
            'name',
            'code',
            'area_id',
            'capacity',
            'sort_order',
            'notes',
        ];

        \Illuminate\Support\Facades\DB::transaction(
            function () use (
                $restaurantTable,
                $location,
                $request,
                $data,
                $fields
            ) {

                $table=RestaurantTable::query()
                    ->where(
                        'location_id',$location->id
                    )
                    ->lockForUpdate()
                    ->findOrFail(
                        $restaurantTable->id
                    );

                $before=$table->only($fields);

                $table->update([

                    'name'=>$data['name'] ?? null,

                    'code'=>$data['code'],

                    'area_id'=>$data['area_id'] ?? null,

                    'capacity'=>(int)$data['capacity'],

                    'sort_order'=>(int)$data['sort_order'],

                    'notes'=>$data['notes'] ?? null,

                ]);

                ActivityLogger::log(
                    userId:$request->user()->id,
                    action:'restaurant.table.updated',
                    module:'restaurant',
                    recordType:'restaurant_tables',
                    recordId:$table->id,
                    oldValues:$before,
                    newValues:$table->only($fields),
                    metadata:[
                        'location_id'=>$location->id
                    ]
                );
            }
        );

        return redirect()->route(
            'restaurant.tables.index',
            ['location_id'=>$location->id]
        )->with(
            'success',
            'تم تحديث معلومات الطاولة بنجاح.'
        );
    }



    // TISH-TABLE-DELETE-V39.4

    public function destroyTable(
        Request $request,
        RestaurantTable $restaurantTable
    ) {

        abort_unless(
            $request->user()->can(
                'restaurant_tables.manage'
            ),
            403
        );

        $request->validate([
            'confirm_delete'=>['required','accepted'],
        ]);

        $location=$this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        abort_unless(
            (int)$restaurantTable->location_id
                === (int)$location->id,
            403
        );

        \Illuminate\Support\Facades\DB::transaction(
            function () use (
                $restaurantTable,
                $location,
                $request
            ) {

                $table=RestaurantTable::query()
                    ->where(
                        'location_id',$location->id
                    )
                    ->lockForUpdate()
                    ->findOrFail(
                        $restaurantTable->id
                    );

                if($table->activeSession()->exists()){

                    throw
                    \Illuminate\Validation\ValidationException::withMessages([
                        'table_delete'=>
                            'لا يمكن حذف طاولة مشغولة. أغلق الجلسة أولًا.',
                    ]);
                }

                // Check raw database records, including
                // soft-deleted historical orders.

                foreach ([
                    'orders',
                    'restaurant_table_sessions'
                ] as $relatedTable) {

                    if(
                        \Illuminate\Support\Facades\DB::table(
                            $relatedTable
                        )
                        ->where(
                            'restaurant_table_id',
                            $table->id
                        )
                        ->exists()
                    ){

                        throw
                        \Illuminate\Validation\ValidationException::withMessages([
                            'table_delete'=>
                                'لا يمكن حذف الطاولة نهائيًا لارتباطها بسجلات سابقة. يمكنك تعطيلها بدلًا من حذفها.',
                        ]);
                    }
                }

                // Detect other database dependencies
                // before allowing permanent deletion.
                // Never cascade-delete business records.

                $references=
                    \Illuminate\Support\Facades\DB::select(
                        "SELECT
                            TABLE_SCHEMA AS schema_name,
                            TABLE_NAME AS table_name,
                            COLUMN_NAME AS column_name,
                            REFERENCED_COLUMN_NAME AS parent_column
                         FROM information_schema.KEY_COLUMN_USAGE
                         WHERE REFERENCED_TABLE_SCHEMA=DATABASE()
                         AND REFERENCED_TABLE_NAME='restaurant_tables'"
                    );

                foreach($references as $reference){

                    if(
                        $reference->schema_name
                        !==
                        \Illuminate\Support\Facades\DB::getDatabaseName()
                    ){

                        throw
                        \Illuminate\Validation\ValidationException::withMessages([
                            'table_delete'=>
                                'توجد ارتباطات خارجية تمنع حذف الطاولة.',
                        ]);
                    }

                    $value=$table->getAttribute(
                        $reference->parent_column
                    );

                    if(
                        $value!==null
                        &&
                        \Illuminate\Support\Facades\DB::table(
                            $reference->table_name
                        )
                        ->where(
                            $reference->column_name,
                            $value
                        )
                        ->exists()
                    ){

                        throw
                        \Illuminate\Validation\ValidationException::withMessages([
                            'table_delete'=>
                                'الطاولة مرتبطة بسجلات أخرى ولا يمكن حذفها نهائيًا.',
                        ]);
                    }
                }

                // Check additional table references
                // without foreign-key constraints.

                $columns=
                    \Illuminate\Support\Facades\DB::select(
                        "SELECT TABLE_NAME AS table_name
                         FROM information_schema.COLUMNS
                         WHERE TABLE_SCHEMA=DATABASE()
                         AND COLUMN_NAME='restaurant_table_id'"
                    );

                foreach($columns as $column){

                    if(
                        \Illuminate\Support\Facades\DB::table(
                            $column->table_name
                        )
                        ->where(
                            'restaurant_table_id',
                            $table->id
                        )
                        ->exists()
                    ){

                        throw
                        \Illuminate\Validation\ValidationException::withMessages([
                            'table_delete'=>
                                'توجد سجلات مرتبطة بالطاولة تمنع حذفها.',
                        ]);
                    }
                }

                $tableId=$table->id;

                $before=$table->only([
                    'location_id',
                    'area_id',
                    'code',
                    'name',
                    'capacity',
                    'sort_order',
                    'is_active',
                    'notes',
                ]);

                // Actual permanent deletion.

                if(!$table->forceDelete()){

                    throw new \RuntimeException(
                        'Table deletion failed.'
                    );
                }

                ActivityLogger::log(
                    userId:$request->user()->id,
                    action:'restaurant.table.deleted',
                    module:'restaurant',
                    recordType:'restaurant_tables',
                    recordId:$tableId,
                    oldValues:$before,
                    newValues:null,
                    metadata:[
                        'location_id'=>$location->id,
                        'permanent'=>true,
                    ]
                );
            }
        );

        return redirect()->route(
            'restaurant.tables.index',
            ['location_id'=>$location->id]
        )->with(
            'success',
            'تم حذف الطاولة نهائيًا بنجاح.'
        );
    }


    public function toggleTable(
        Request $request,
        RestaurantTable $restaurantTable
    ) {
        // TISH-TABLE-LOCK-V40.3.1

        abort_unless(
            $request->user()->can('restaurant_tables.manage'),
            403
        );

        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        abort_unless(
            (int)$restaurantTable->location_id
                === (int)$location->id,
            403
        );

        \Illuminate\Support\Facades\DB::transaction(
            function () use (
                $request,$restaurantTable,$location
            ) {

                $table = RestaurantTable::query()
                    ->whereKey($restaurantTable->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless(
                    (int)$table->location_id
                        === (int)$location->id,
                    403
                );

                $hasOpenSessions =
                    $table->sessions()
                        ->where('status','open')
                        ->exists();

                $hasOpenOrders =
                    $table->orders()
                        ->whereNotIn(
                            'status',
                            ['completed','cancelled']
                        )
                        ->exists();

                if ($hasOpenSessions || $hasOpenOrders) {

                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'restaurant_table_id' =>
                            'لا يمكن تغيير حالة طاولة مرتبطة بجلسة أو طلب مفتوح.',
                    ]);
                }

                $before = (bool)$table->is_active;

                $table->update([
                    'is_active'=>!$before,
                ]);

                \App\Models\ActivityLog::query()->create([

                    'user_id'=>$request->user()->id,

                    'action'=>'restaurant.table.status_changed',

                    'module'=>'restaurant',

                    'record_type'=>'restaurant_tables',

                    'record_id'=>$table->id,

                    'old_values'=>[
                        'is_active'=>$before,
                    ],

                    'new_values'=>[
                        'is_active'=>!$before,
                    ],

                    'metadata'=>[
                        'location_id'=>$location->id,
                        'version'=>'V40.3.1',
                    ],

                    'created_at'=>now(),

                ]);
            }
        );

        return back()->with(
            'success',
            'تم تحديث حالة الطاولة.'
        );
    }

    public function openSession(Request $request, RestaurantTable $restaurantTable)
    {
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        abort_unless(
            (int) $restaurantTable->location_id === (int) $location->id,
            403
        );

        $data = $request->validate([
            'guest_count' => ['required', 'integer', 'min:1', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $session = $this->tables->open(
            $restaurantTable,
            $request->user(),
            (int) $data['guest_count'],
            $data['notes'] ?? null
        );

        $this->tables->notifyOpened($session);

        return back()->with('success', 'تم فتح جلسة الطاولة.');
    }

    public function account(Request $request, RestaurantTable $restaurantTable, \App\Services\Restaurant\RestaurantTableAccountService $accounts)
    {
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );
        abort_unless((int) $restaurantTable->location_id === (int) $location->id, 403);

        $session = $restaurantTable->activeSession()->first();
        abort_unless($session, 404, 'لا توجد جلسة مفتوحة لهذه الطاولة.');

        $account = $accounts->summary($session);

        return view('restaurant.tables.account', [
            'location' => $location,
            'table' => $restaurantTable,
            'session' => $session,
            'account' => $account,
        ]);
    }

    public function closeSession(Request $request, RestaurantTable $restaurantTable)
    {
        $validated = $request->validate([
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
        ]);

        $location = $this->context->resolveLocation(
            $request->user(),
            isset($validated['location_id'])
                ? (int) $validated['location_id']
                : null
        );

        abort_unless(
            (int) $restaurantTable->location_id === (int) $location->id,
            403
        );

        $data = $request->validate([
            'guests_departed' => ['required', 'accepted'],
        ]);


        // TISH-TABLE-MANAGEMENT-V29127341
        if ($request->expectsJson()) {
            $expected = $request->validate([
                'expected_session_id' => ['required', 'integer', 'min:1'],
                'close_group' => ['sometimes', 'boolean'],
                'expected_group_id' => ['nullable', 'integer', 'min:1'],
            ]);

            $session = \Illuminate\Support\Facades\DB::transaction(
                function () use ($restaurantTable, $request, $expected) {
                    $table = \App\Models\RestaurantTable::query()
                        ->lockForUpdate()
                        ->findOrFail($restaurantTable->id);

                    $current = $table->activeSession()
                        ->lockForUpdate()
                        ->first();

                    abort_unless(
                        $current &&
                        (int) $current->id === (int) $expected['expected_session_id'],
                        409,
                        'تغيرت جلسة الطاولة. حدّث الحالة أولًا.'
                    );

                    // TISH-GROUP-CLOSE-V29127342
                    if ($current->restaurant_dining_group_id) {
                        $groupId = (int) $current->restaurant_dining_group_id;

                        abort_unless(
                            $request->boolean('close_group') &&
                            (int) ($expected['expected_group_id'] ?? 0) === $groupId,
                            409,
                            'يجب تأكيد إخلاء المجموعة الحالية.'
                        );

                        $group = \App\Models\RestaurantDiningGroup::query()
                            ->where('location_id', $table->location_id)
                            ->findOrFail($groupId);

                        abort_unless($group->isOpen(), 409);

                        $members = \App\Models\RestaurantTableSession::query()
                            ->where('restaurant_dining_group_id', $groupId)
                            ->where('location_id', $table->location_id)
                            ->where('status', 'open')
                            ->orderBy('restaurant_table_id')
                            ->get();

                        abort_unless($members->isNotEmpty(), 409);

                        $tables = \App\Models\RestaurantTable::query()
                            ->where('location_id', $table->location_id)
                            ->whereIn('id', $members->pluck('restaurant_table_id'))
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->get()
                            ->keyBy('id');

                        abort_unless($tables->count() === $members->count(), 409);

                        foreach ($members as $member) {
                            $actual = $tables[$member->restaurant_table_id]
                                ->activeSession()->lockForUpdate()->first();

                            abort_unless(
                                $actual &&
                                (int) $actual->id === (int) $member->id,
                                409,
                                'تغيرت إحدى جلسات المجموعة.'
                            );
                        }

                        $summary = app(
                            \App\Services\Restaurant\RestaurantDiningGroupService::class
                        )->statement($group->fresh());

                        if ($summary['outstanding_cents'] > 0 ||
                            $summary['requires_review']) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                'group' => 'يجب تسوية حساب المجموعة بالكامل قبل الإخلاء.',
                            ]);
                        }

                        $closed = collect();

                        foreach ($members as $member) {
                            $closed->push($this->tables->close(
                                $tables[$member->restaurant_table_id],
                                $request->user(),
                                true
                            ));
                        }

                        return $closed;
                    }

                    abort_if(
                        $request->boolean('close_group'),
                        409,
                        'تغير ارتباط الطاولة بالمجموعة.'
                    );

                    $account = app(
                        \App\Services\Restaurant\RestaurantTableAccountService::class
                    )->summary($current);

                    if (
                        $account['outstanding_cents'] > 0 ||
                        $account['requires_review'] ||
                        $current->orders()
                            ->whereNotIn('status', ['completed', 'cancelled'])
                            ->exists()
                    ) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'table' => 'يجب إنهاء الطلبات وتسوية الحساب قبل إخلاء الطاولة.',
                        ]);
                    }

                    return collect([$this->tables->close(
                        $table,
                        $request->user(),
                        true
                    )]);
                },
                3
            );

            foreach ($session as $closedSession) {
                $this->tables->notifyClosed($closedSession);
            }

            return response()->json([
                'ok' => true,
                'message' => 'تم إخلاء الطاولة بنجاح.',
            ]);
        }

        $session = $this->tables->close(
            $restaurantTable,
            $request->user(),
            (bool) $data['guests_departed']
        );

        $this->tables->notifyClosed($session);

        return back()->with('success', 'تم إغلاق جلسة الطاولة.');
    }
}
