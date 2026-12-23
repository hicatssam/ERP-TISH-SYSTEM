<?php

namespace App\Http\Controllers\Sales;

use App\Enums\LocationType;
use App\Http\Controllers\Controller;
use App\Models\BranchReceivingInvoice;
use App\Models\BranchShipment;
use App\Models\BranchShipmentTrip;
use App\Models\ShowroomCakeRequest;
use App\Models\ShowroomSweetsRequest;
use App\Models\SpecialCakeOrder;
use App\Models\User;
use App\Services\Delivery\BranchDeliveryService;
use App\Services\Delivery\BranchDeliveryTripService;
use App\Services\PrintThemeService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\ActivityLogger;
use Illuminate\View\View;

class BranchShipmentController extends Controller
{
    public function __construct(
        private readonly BranchDeliveryService $delivery,
        private readonly BranchDeliveryTripService $trips,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($this->canViewShipmentList($user), 403);

        $query = BranchShipment::query()
            ->with(['source', 'fromLocation', 'toLocation', 'receivingInvoice', 'trips'])
            ->where('multi_trip_enabled', true);

        if (! $user->isAdmin()) {
            $locations = $this->userLocationIds($user);

            if ($this->isBranchViewer($user)) {
                // The branch's dispatcher trips are incoming shipments only.
                // A factory or unrelated branch must never grant a branch
                // employee visibility into somebody else's delivery.
                $query->whereIn('to_location_id', $locations);
            } elseif (! $user->can('branch_shipments.manage')) {
                // Preserve dispatcher/factory access to their outgoing trips.
                $query->whereIn('from_location_id', $locations);
            }
        }

        return view('sales.branch-shipments.index', [
            'shipments' => $query->latest()->paginate(25),
        ]);
    }

    public function create(
        Request $request,
        string $sourceType,
        int $sourceId
    ): RedirectResponse {
        $source = $this->delivery->resolveSource($sourceType, $sourceId);

        abort_unless(
            $this->canFactoryOperate($request->user(), $source),
            403,
            'هذه العملية متاحة للمصنع المرتبط بالطلب فقط.'
        );

        $shipment = $this->delivery->createShipment(
            $source,
            $request->user()
        );

        return redirect()
            ->route('branch-shipments.show', $shipment)
            ->with('success', 'تم فتح الطلبية وتجهيز كشف الكميات. تُعتمد فاتورة الاستلام عند اكتمال كل الأصناف.');
    }

    public function show(
        Request $request,
        BranchShipment $branchShipment
    ): View {
        $this->assertShipmentAccess(
            $request->user(),
            $branchShipment
        );

        $branchShipment->load([
            'source',
            'fromLocation',
            'toLocation',
            'driver.employee',
            'loadedBy.employee',
            'dispatchedBy.employee',
            'arrivedBy.employee',
            'receivedBy.employee',
            'receivingInvoice.items',
            'trips.items.invoiceItem',
            'trips.driver.employee',
            'trips.loadedBy.employee',
            'trips.receivedBy.employee',
        ]);

        $drivers = User::query()
            ->where('is_active', true)
            ->with('employee')
            ->orderBy('username')
            ->get();

        return view('sales.branch-shipments.show', [
            'shipment' => $branchShipment,
            'invoice' => $branchShipment->receivingInvoice,
            'sourceNumber' => $this->delivery->sourceNumber($branchShipment->source),
            'sourceLabel' => $this->delivery->sourceLabel($branchShipment->source),
            'sourceUrl' => $this->delivery->sourceRoute($branchShipment->source),
            'drivers' => $drivers,
            'tripProgress' => $branchShipment->multi_trip_enabled
                ? $this->trips->progress($branchShipment) : null,
            'canCloseShort' => $this->canCloseShort($request->user(), $branchShipment),
            'canFactoryOperate' => $this->canFactoryOperate(
                $request->user(),
                $branchShipment->source
            ),
            'canDriverOperate' => $this->canDriverOperate(
                $request->user(),
                $branchShipment
            ),
            'canReceive' => $this->canReceive(
                $request->user(),
                $branchShipment
            ),
        ]);
    }


    /**
     * Set a planning window for this specific branch shipment.
     * The schedule is never a substitute for the actual loading/receiving timestamps.
     */
    public function updateSchedule(
        Request $request,
        BranchShipment $branchShipment
    ): RedirectResponse {
        $branchShipment->loadMissing('source');
        abort_unless(
            $this->canFactoryOperate($request->user(), $branchShipment->source),
            403,
            'تحديد المواعيد متاح للمصنع المسؤول عن الطلب فقط.'
        );

        $data = $request->validate([
            'planned_loading_at' => ['nullable', 'date'],
            'planned_receiving_at' => [
                'nullable', 'date',
                ...($request->filled('planned_loading_at') ? ['after_or_equal:planned_loading_at'] : []),
            ],
        ]);

        // The form sends branch-local wall time; storage is UTC.
        foreach (['planned_loading_at', 'planned_receiving_at'] as $field) {
            if (filled($data[$field] ?? null)) {
                $data[$field] = \App\Support\BusinessTime::fromLocal((string) $data[$field]);
            }
        }

        DB::transaction(function () use ($branchShipment, $data, $request): void {
            $locked = BranchShipment::query()
                ->lockForUpdate()
                ->findOrFail($branchShipment->id);

            if (
                $locked->status !== BranchShipment::PENDING_LOADING
                || $locked->loaded_at !== null
                || $locked->trips()->exists()
            ) {
                throw ValidationException::withMessages([
                    'schedule' => 'لا يمكن تغيير المواعيد بعد بدء التحميل. الأوقات الفعلية محفوظة في سجل الشحنة.',
                ]);
            }

            $before = $locked->only(['planned_loading_at', 'planned_receiving_at']);
            $locked->update([
                'planned_loading_at' => $data['planned_loading_at'] ?? null,
                'planned_receiving_at' => $data['planned_receiving_at'] ?? null,
            ]);

            ActivityLogger::log(
                userId: $request->user()->id,
                action: 'branch_shipment.schedule_updated',
                module: 'delivery',
                recordType: 'branch_shipments',
                recordId: $locked->id,
                oldValues: $before,
                newValues: $locked->only(['planned_loading_at', 'planned_receiving_at']),
                metadata: [
                    'from_location_id' => $locked->from_location_id,
                    'to_location_id' => $locked->to_location_id,
                ],
            );
        });

        return redirect()->route('branch-shipments.show', $branchShipment)
            ->with('success', 'تم حفظ وقت التحميل والاستلام المتوقع لهذا الفرع.');
    }

    public function closeShort(Request $request, BranchShipment $branchShipment): RedirectResponse
    {
        abort_unless($this->canCloseShort($request->user(), $branchShipment), 403);

        $data = $request->validate([
            'closure_reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $invoice = $this->trips->closeShort($branchShipment, $request->user(), trim($data['closure_reason']));

        return redirect()->route('branch-receiving-invoices.show', $invoice)
            ->with('success', 'أغلقت الطلبية بنقص موثق، وأصدرت فاتورة بالكميات المستلمة فقط.');
    }

    public function loadTrip(Request $request, BranchShipment $branchShipment): RedirectResponse
    {
        $branchShipment->loadMissing('source');
        abort_unless($this->canFactoryOperate($request->user(), $branchShipment->source), 403);

        $data = $request->validate([
            'driver_id' => ['required', 'integer', 'exists:users,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.quantity' => ['required', 'numeric', 'min:0', 'max:999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $driver = User::query()->where('is_active', true)->findOrFail((int) $data['driver_id']);
        $this->trips->loadTrip($branchShipment, $request->user(), $driver, $data['items'], $data['notes'] ?? null);

        return back()->with('success', 'تم تسجيل النقلة والموصّل والكميات المحمّلة بنجاح.');
    }

    public function receiveTrip(
        Request $request, BranchShipment $branchShipment, BranchShipmentTrip $trip
    ): RedirectResponse {
        abort_unless((int) $trip->branch_shipment_id === (int) $branchShipment->id, 404);
        abort_unless($this->canReceive($request->user(), $branchShipment), 403);
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.received_quantity' => ['required', 'numeric', 'min:0'],
            'items.*.note' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $outcome = $this->trips->receiveTrip($trip, $request->user(), $data['items'], $data['notes'] ?? null);

        if ($outcome['complete']) {
            return redirect()->route('branch-receiving-invoices.show', $outcome['invoice'])
                ->with('success', 'اكتملت الكميات المطلوبة لكل صنف، وتم إصدار فاتورة الاستلام النهائية.');
        }
        return redirect()->route('branch-shipments.show', $branchShipment)
            ->with('success', 'تم استلام هذه النقلة وحفظ الكميات الفعلية. الطلب ما زال مفتوحًا للنقلات المتبقية.');
    }

    public function markLoaded(
        Request $request,
        BranchShipment $branchShipment
    ): RedirectResponse {
        $branchShipment->loadMissing('source');

        abort_unless(
            $this->canFactoryOperate($request->user(), $branchShipment->source),
            403
        );

        $data = $request->validate([
            'driver_id' => ['required', 'integer', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $driver = User::query()
            ->where('is_active', true)
            ->findOrFail((int) $data['driver_id']);

        $this->delivery->markLoaded(
            $branchShipment,
            $request->user(),
            $driver,
            $data['notes'] ?? null
        );

        return back()->with('success', 'تم تأكيد تحميل الطلبية وتحديد الموصّل.');
    }

    public function dispatch(
        Request $request,
        BranchShipment $branchShipment
    ): RedirectResponse {
        $branchShipment->loadMissing('source');

        abort_unless(
            $this->canFactoryOperate($request->user(), $branchShipment->source)
            || $this->canDriverOperate($request->user(), $branchShipment),
            403
        );

        $this->delivery->dispatch(
            $branchShipment,
            $request->user()
        );

        return back()->with('success', 'تم تسجيل خروج الطلبية للتوصيل.');
    }

    public function arrive(
        Request $request,
        BranchShipment $branchShipment
    ): RedirectResponse {
        abort_unless(
            $this->canDriverOperate($request->user(), $branchShipment),
            403,
            'تسجيل الوصول متاح للموصّل المعيّن أو الأدمن.'
        );

        $this->delivery->markArrived(
            $branchShipment,
            $request->user()
        );

        return back()->with('success', 'تم تسجيل وصول الطلبية إلى الفرع.');
    }

    public function receive(
        Request $request,
        BranchShipment $branchShipment
    ): RedirectResponse {
        abort_unless(
            $this->canReceive($request->user(), $branchShipment),
            403,
            'تأكيد الاستلام متاح للفرع المستلم فقط.'
        );

        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.received_quantity' => ['required', 'numeric', 'min:0'],
            'items.*.note' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $invoice = $this->delivery->receive(
            $branchShipment,
            $data['items'],
            $request->user(),
            $data['notes'] ?? null
        );

        return redirect()
            ->route('branch-receiving-invoices.show', $invoice)
            ->with('success', 'تم اعتماد استلام الطلبية وإصدار فاتورة الاستلام.');
    }

    public function invoiceShow(
        Request $request,
        BranchReceivingInvoice $branchReceivingInvoice
    ): View {
        abort_unless($branchReceivingInvoice->isConfirmed(), 404);
        $branchReceivingInvoice->load([
            'shipment.source',
            'shipment.driver.employee',
            'sendingLocation',
            'receivingLocation',
            'driver.employee',
            'receivedBy.employee',
            'items',
        ]);

        $this->assertShipmentAccess(
            $request->user(),
            $branchReceivingInvoice->shipment
        );

        return view('sales.branch-receiving-invoices.show', [
            'invoice' => $branchReceivingInvoice,
            'sourceNumber' => $this->delivery->sourceNumber($branchReceivingInvoice->source),
            'sourceLabel' => $this->delivery->sourceLabel($branchReceivingInvoice->source),
            'sourceUrl' => $this->delivery->sourceRoute($branchReceivingInvoice->source),
        ]);
    }

    public function invoicePrint(
        Request $request,
        BranchReceivingInvoice $branchReceivingInvoice
    ): View {
        abort_unless($branchReceivingInvoice->isConfirmed(), 404);
        $this->loadInvoiceForOutput($branchReceivingInvoice);
        $this->assertShipmentAccess(
            $request->user(),
            $branchReceivingInvoice->shipment
        );

        return view('sales.branch-receiving-invoices.print', [
            'invoice' => $branchReceivingInvoice,
            'sourceNumber' => $this->delivery->sourceNumber($branchReceivingInvoice->source),
            'sourceLabel' => $this->delivery->sourceLabel($branchReceivingInvoice->source),
            'pdfMode' => false,
        ]);
    }

    public function invoicePdf(
        Request $request,
        BranchReceivingInvoice $branchReceivingInvoice
    ) {
        $this->loadInvoiceForOutput($branchReceivingInvoice);
        $this->assertShipmentAccess(
            $request->user(),
            $branchReceivingInvoice->shipment
        );

        $html = view('sales.branch-receiving-invoices.print', [
            'invoice' => $branchReceivingInvoice,
            'sourceNumber' => $this->delivery->sourceNumber($branchReceivingInvoice->source),
            'sourceLabel' => $this->delivery->sourceLabel($branchReceivingInvoice->source),
            'pdfMode' => true,
        ])->render();

        $printService = app(PrintThemeService::class);
        $mpdf = app(\App\Services\PdfFactory::class)->make([
            'mode' => 'utf-8',
            'format' => $printService->pdfFormat($printService->settings()),
            'margin_top' => 0,
            'margin_bottom' => 0,
            'margin_left' => 0,
            'margin_right' => 0,
            'directionality' => 'rtl',
        ]);

        $mpdf->SetTitle('فاتورة استلام ' . $branchReceivingInvoice->invoice_number);
        $mpdf->WriteHTML($html);

        $filename = $branchReceivingInvoice->invoice_number . '.pdf';

        return response($mpdf->Output($filename, 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    private function loadInvoiceForOutput(
        BranchReceivingInvoice $invoice
    ): void {
        $invoice->load([
            'shipment.source',
            'shipment.driver.employee',
            'source',
            'sendingLocation',
            'receivingLocation',
            'driver.employee',
            'receivedBy.employee',
            'items',
        ]);
    }

    /**
     * Branch users can view their own incoming dispatcher trips;
     * factory dispatchers retain the existing outbound permissions.
     */
    private function canViewShipmentList(User $user): bool
    {
        return $user->isAdmin()
            || $user->can('branch_shipments.manage')
            || $user->can('branch_shipments.close_short')
            || $user->can('branch_shipments.view')
            || $user->can('inventory.view')
            || $user->can('showroom_cake_requests.view')
            || $user->can('showroom_cake_requests.create')
            || $user->can('showroom_cake_requests.update_status')
            || $user->can('showroom_sweets_requests.view')
            || $user->can('showroom_sweets_requests.receive')
            || $user->can('showroom_sweets_requests.dispatch')
            || $user->can('cake_orders.receive');
    }

    private function isBranchViewer(User $user): bool
    {
        return $user->primaryLocation()?->type === LocationType::Branch;
    }

    private function assertShipmentAccess(User $user, BranchShipment $shipment): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $locations = $this->userLocationIds($user);

        if ($this->isBranchViewer($user)) {
            // Apply the exact same destination restriction to direct URLs.
            abort_unless(
                $this->canViewShipmentList($user)
                && in_array((int) $shipment->to_location_id, $locations, true),
                403,
                'يمكنك مشاهدة نقلات فرعك فقط.'
            );
            return;
        }

        if ($user->can('branch_shipments.manage')) {
            return;
        }

        if ((int) $shipment->driver_id === (int) $user->id
            || $shipment->trips()->where('driver_id', $user->id)->exists()) {
            return;
        }

        abort_unless(
            $this->canViewShipmentList($user)
            && (
                in_array((int) $shipment->from_location_id, $locations, true)
                || in_array((int) $shipment->to_location_id, $locations, true)
            ),
            403,
            'لا تملك صلاحية الوصول إلى هذه الشحنة.'
        );
    }

    private function canFactoryOperate(
        User $user,
        Model $source
    ): bool {
        if ($user->isAdmin()) {
            return true;
        }

        // A branch employee must never operate the factory's dispatcher
        // controls, even if a broad management permission was granted.
        if ($this->isBranchViewer($user)) {
            return false;
        }

        $factoryId = match (true) {
            $source instanceof SpecialCakeOrder => (int) $source->factory_location_id,
            $source instanceof ShowroomCakeRequest,
            $source instanceof ShowroomSweetsRequest => (int) $source->factory_location_id,
            default => 0,
        };

        if ($user->can('branch_shipments.manage')) {
            return true;
        }

        if (! in_array($factoryId, $this->userLocationIds($user), true)) {
            return false;
        }

        return match (true) {
            $source instanceof SpecialCakeOrder =>
                $user->can('cake_orders.dispatch'),

            $source instanceof ShowroomCakeRequest =>
                $user->can('showroom_cake_requests.update_status'),

            $source instanceof ShowroomSweetsRequest =>
                $user->can('showroom_sweets_requests.dispatch')
                || $user->can('showroom_sweets_requests.update_status'),

            default => false,
        };
    }

    private function canCloseShort(User $user, BranchShipment $shipment): bool
    {
        if (! $user->isAdmin() && ! $user->can('branch_shipments.close_short')) {
            return false;
        }
        $shipment->loadMissing('source');
        if (! $shipment->multi_trip_enabled || ! ($shipment->source instanceof ShowroomCakeRequest
            || $shipment->source instanceof ShowroomSweetsRequest)) {
            return false;
        }
        return $user->isAdmin() || in_array((int) $shipment->from_location_id, $this->userLocationIds($user), true);
    }

    private function canDriverOperate(
        User $user,
        BranchShipment $shipment
    ): bool {
        return $user->isAdmin()
            || (
                $shipment->driver_id
                && (int) $shipment->driver_id === (int) $user->id
            );
    }

    private function canReceive(
        User $user,
        BranchShipment $shipment
    ): bool {
        if ($user->isAdmin()) {
            return true;
        }

        if (! in_array(
            (int) $shipment->to_location_id,
            $this->userLocationIds($user),
            true
        )) {
            return false;
        }

        $shipment->loadMissing('source');
        $source = $shipment->source;

        return match (true) {
            $source instanceof SpecialCakeOrder =>
                $user->can('cake_orders.receive'),

            $source instanceof ShowroomCakeRequest =>
                $user->can('showroom_cake_requests.create')
                || $user->can('showroom_cake_requests.update_status'),

            $source instanceof ShowroomSweetsRequest =>
                $user->can('showroom_sweets_requests.receive')
                || $user->can('showroom_sweets_requests.update_status'),

            default => false,
        };
    }

    /**
     * @return array<int,int>
     */
    private function userLocationIds(User $user): array
    {
        return $user->employee
            ?->locations()
            ->pluck('locations.id')
            ->map(fn ($id) => (int) $id)
            ->all() ?? [];
    }
}
