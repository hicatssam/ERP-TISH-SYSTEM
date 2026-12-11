<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PdfFactory;
use App\Services\Restaurant\RestaurantContextService;
use App\Support\PosPermissions;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class PosQrHistoryController extends Controller
{
    public function __construct(
        private readonly RestaurantContextService $context
    ) {}

    private function location(Request $request)
    {
        $actor = $request->user();

        PosPermissions::require($actor,'qr.view');
        PosPermissions::require($actor,'orders.details');

        Gate::authorize('viewAny',Order::class);

        $location = $this->context->resolveLocation(
            $actor,
            $request->integer('location_id') ?: null
        );

        abort_unless(
            $actor->isAdmin() ||
            (int)$actor->primaryLocation()?->id === (int)$location->id,
            403
        );

        return $location;
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'q'=>['nullable','string','max:100'],
            'from'=>['nullable','date_format:Y-m-d'],
            'to'=>['nullable','date_format:Y-m-d','after_or_equal:from'],
            'status'=>['nullable','in:draft,confirmed,completed,cancelled'],
            'method'=>['nullable','integer','min:1'],
            'service'=>['nullable','in:dine_in,takeaway,delivery,outdoor'],
            'payment_status'=>['nullable','string','max:40'],
            'order_id'=>['nullable','integer','min:1'],
        ]);
    }

    private function query($location,array $filters)
    {
        $query = Order::query()
            ->where('location_id',$location->id)
            ->where('order_source','customer_menu');

        if (!empty($filters['order_id'])) {
            $query->whereKey($filters['order_id']);
        }

        if (!empty($filters['q'])) {
            $q = trim($filters['q']);

            $query->where(function($builder) use ($q) {
                $builder->where('order_number','like',"%{$q}%")
                    ->orWhere('guest_name','like',"%{$q}%")
                    ->orWhere('guest_phone','like',"%{$q}%");
            });
        }

        if (!empty($filters['from'])) {
            $query->where('created_at','>=',
                CarbonImmutable::parse($filters['from'],'Asia/Gaza')
                    ->startOfDay()
                    ->setTimezone(config('app.timezone'))
            );
        }

        if (!empty($filters['to'])) {
            $query->where('created_at','<',
                CarbonImmutable::parse($filters['to'],'Asia/Gaza')
                    ->startOfDay()->addDay()
                    ->setTimezone(config('app.timezone'))
            );
        }

        foreach ([
            'status'=>'status',
            'service'=>'restaurant_service_type',
            'payment_status'=>'payment_status'
        ] as $filter=>$column) {
            if (!empty($filters[$filter])) {
                $query->where($column,$filters[$filter]);
            }
        }

        if (!empty($filters['method'])) {
            $query->whereExists(function($p) use ($filters,$location) {
                $p->selectRaw('1')
                    ->from('payments')
                    ->whereColumn('payments.order_id','orders.id')
                    ->where('payments.order_type','order')
                    ->where('payments.location_id',$location->id)
                    ->where('payments.payment_method_id',$filters['method']);
            });
        }

        return $query->latest('id');
    }

    private function decorate($orders,$location,$actor): array
    {
        $ids = $orders->pluck('id')->all();

        $payments = DB::table('payments as p')
            ->leftJoin('payment_methods as m','m.id','=','p.payment_method_id')
            // TISH-QR-RECEIVING-ACCOUNT-V29127421
            ->leftJoin(
                'location_payment_accounts as qa',
                function ($join) {
                    $join->on(
                        'qa.id',
                        '=',
                        'p.location_payment_account_id'
                    )->on(
                        'qa.location_id',
                        '=',
                        'p.location_id'
                    )->on(
                        'qa.payment_method_id',
                        '=',
                        'p.payment_method_id'
                    );
                }
            )
            ->where('p.order_type','order')
            ->where('p.location_id',$location->id)
            ->whereIn('p.order_id',$ids)
            ->orderBy('p.id')
            ->get([
                'p.id','p.order_id','p.amount','p.status',
                'm.name',\Illuminate\Support\Facades\DB::raw("CASE\n    WHEN m.type = 'cash'\n        THEN m.name_ar\n\n    ELSE CONCAT(\n        COALESCE(\n            NULLIF(TRIM(m.name_ar), ''),\n            NULLIF(TRIM(m.name), ''),\n            'طريقة دفع غير مسماة'\n        ),\n\n        ' — حساب الاستلام: ',\n\n        COALESCE(\n            NULLIF(\n                CONCAT_WS(\n                    ' / ',\n\n                    NULLIF(TRIM(qa.name), ''),\n\n                    CASE\n                        WHEN TRIM(\n                            COALESCE(qa.account_holder_name, '')\n                        ) = TRIM(COALESCE(qa.name, ''))\n                        THEN NULL\n\n                        ELSE NULLIF(\n                            TRIM(qa.account_holder_name), ''\n                        )\n                    END\n                ),\n                ''\n            ),\n            'غير مسجل'\n        )\n    )\nEND AS name_ar"),'m.type'
            ])->groupBy('order_id');

        $invoices = DB::table('invoices')
            ->where('order_type','order')
            ->where('location_id',$location->id)
            ->whereNull('deleted_at')
            ->where('status','!=','cancelled')
            ->whereIn('order_id',$ids)
            ->orderByDesc('id')
            ->get([
                'id','order_id','invoice_number',
                'total_amount','paid_amount','remaining_amount'
            ])->groupBy('order_id');

        $rows = [];

        foreach ($orders as $order) {
            Gate::authorize('view',$order);

            $records = $payments->get($order->id,collect());

            $invoice = $invoices->get($order->id,collect())->first();

            $rows[$order->id] = [
                'payments'=>$records,
                'invoice'=>$invoice,
                'confirmed_gross'=>$records
                    ->where('status','confirmed')->sum('amount'),
                'pending'=>$records
                    ->where('status','pending_verification')->sum('amount'),
            ];
        }

        return $rows;
    }

    public function index(Request $request)
    {
        $location = $this->location($request);
        $filters = $this->filters($request);

        $orders = $this->query($location,$filters)
            ->with('items.modifiers')
            ->paginate(25)
            ->withQueryString();

        $rows = $this->decorate(
            $orders->getCollection(),
            $location,
            $request->user()
        );

        $methods = DB::table('payment_methods')
            ->orderBy('sort_order')
            ->get(['id','name','name_ar']);

        $paymentStatuses = Order::query()
            ->where('location_id',$location->id)
            ->where('order_source','customer_menu')
            ->distinct()
            ->pluck('payment_status')
            ->map(fn($value)=>$value instanceof \BackedEnum
                ? $value->value : (string)$value)
            ->filter()->values();

        $canExport = $request->user()->isAdmin()
            || $request->user()->checkPermissionTo(
                'restaurant_pos.qr.export_pdf','web'
            );

        return response()->view(
            'restaurant.pos.qr-history',
            compact(
                'location','filters','orders','rows',
                'methods','paymentStatuses','canExport'
            )
        )->header('Cache-Control','private, no-store');
    }

    public function pdf(Request $request)
    {
        $location = $this->location($request);
        $actor = $request->user();

        abort_unless(
            $actor->isAdmin() ||
            $actor->checkPermissionTo(
                'restaurant_pos.qr.export_pdf','web'
            ),403
        );

        $filters = $this->filters($request);

        $orders = $this->query($location,$filters)
            ->limit(501)
            ->get();

        if (!empty($filters['order_id'])) {
            abort_if($orders->isEmpty(),404);

            $orders->load('items.modifiers');
        }

        abort_if(
            $orders->count()>500,
            422,
            'حدد فترة زمنية أصغر. الحد الأقصى 500 طلب لكل تقرير.'
        );

        $rows = $this->decorate($orders,$location,$actor);

        $exportedAt = CarbonImmutable::now('Asia/Gaza');

        $html = view('restaurant.pos.qr-history-pdf',
            compact('orders','rows','location',
                'filters','exportedAt','actor')
        )->render();

        $pdf = app(PdfFactory::class)->make([
            'format'=>'A4',
            'margin_top'=>14,
            'margin_bottom'=>16,
            'margin_left'=>12,
            'margin_right'=>12,
        ]);

        $pdf->SetTitle('TISH QR Orders Report');
        $pdf->SetHTMLFooter(
            '<div style="text-align:center;font-size:9pt;color:#777">'.
            'TISH Restaurant | {PAGENO}/{nbpg}</div>'
        );

        $pdf->WriteHTML($html);

        $filename = 'TISH-QR-'.
            (!empty($filters['order_id'])
                ? 'Order-'.$filters['order_id']
                : 'Report').
            '-'.$exportedAt->format('Ymd-His').'.pdf';

        return response($pdf->Output($filename,'S'))
            ->header('Content-Type','application/pdf')
            ->header('Content-Disposition',
                'attachment; filename="'.$filename.'"')
            ->header('Cache-Control','private, no-store');
    }
}
