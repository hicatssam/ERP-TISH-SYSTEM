<?php
declare(strict_types=1);
// TISH V29.12.6 — read-only test-order identification and cleanup preparation.
use App\Models\{Order,Invoice,Payment,Location,DocumentSequence,OrderInventoryConsumption,StockMovement};
use Illuminate\Support\Facades\{DB,Schema};
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!in_array('--check',$argv,true))exit("Read-only audit: use --check\n");
function line(string $label,mixed $value):void {
    echo $label.' '.json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR).PHP_EOL;
}
function cents($v):int{return (int)round((float)$v*100);}
function safeText($v):string{
    $v=(string)$v;
    // Omit contact numbers, bank/reference identifiers and long digit sequences in free text.
    return mb_substr(preg_replace('/[+]?[\d٠-٩۰-۹][\d٠-٩۰-۹ .()-]{6,}[\d٠-٩۰-۹]/u','[redacted]',$v)??'',0,250);
}
function hasTestMarker($value):bool{
    return (bool)preg_match('/(?<![\p{L}\p{N}])(?:test(?:ing|s)?|fake|dummy|demo|qa|تست|اختبار|اختباري|تجربة|تجريبي(?:ة)?|وهمي(?:ة)?)(?![\p{L}\p{N}])/iu',(string)$value);
}
$db=DB::connection();
if($db->getDriverName()!=='mysql')throw new RuntimeException('MySQL required');
$db->statement('SET TRANSACTION READ ONLY');
$db->beginTransaction();
try{
    $location=Location::whereKey(1)->where('code','B01')->firstOrFail();
    $base=Order::withTrashed()->where('location_id',$location->id)->whereNotNull('restaurant_service_type');
    $ids=(clone $base)->pluck('id');
    $summary=['branch'=>$location->code,'orders'=>$ids->count(),'active_orders'=>0,'deleted_orders'=>0,'explicit_test_markers'=>0,'unmarked'=>0,'candidate_ids'=>[]];
    line('BEGIN',['mode'=>'READ ONLY','branch'=>$location->code,'utc'=>now('UTC')->toIso8601String(),'all_restaurant_orders_including_soft_deleted'=>$ids->count()]);
    (clone $base)->with(['customer','creator','items','payments.paymentMethod','payments.refunds','payments.corrections','kitchenTickets'])
        ->chunkById(100,function($orders)use(&$summary){
            $orderIds=$orders->pluck('id');
            $invoices=Invoice::withTrashed()->where('order_type','order')->whereIn('order_id',$orderIds)
                ->withCount('customerPaymentAllocations')->get()->groupBy('order_id');
            $stock=OrderInventoryConsumption::whereIn('order_id',$orderIds)
                ->get(['order_id','stock_product_id','consumed_quantity','restored_at'])->groupBy('order_id');
            $movements=StockMovement::where('reference_type','orders')->whereIn('reference_id',$orderIds)
                ->get(['reference_id','reason','quantity'])->groupBy('reference_id');
            foreach($orders as $o){
                $invs=$invoices->get($o->id,collect());
                $cons=$stock->get($o->id,collect());
                $moves=$movements->get($o->id,collect());
                $markers=[];
                foreach(['customer'=>$o->customer?->name,'guest'=>$o->guest_name,'notes'=>$o->notes,'cancellation_reason'=>$o->cancellation_reason] as $field=>$v){
                    if(hasTestMarker($v))$markers[]=$field;
                }
                foreach($o->items as $it)if(hasTestMarker($it->kitchen_notes)){$markers[]='item_note';break;}
                foreach($o->payments as $p){
                    if(hasTestMarker($p->reference_number)||hasTestMarker($p->sender_name)||hasTestMarker($p->rejection_reason)){$markers[]='payment_test_marker';break;}
                }
                $markers=array_values(array_unique($markers));
                if($o->trashed())$summary['deleted_orders']++;else $summary['active_orders']++;
                if($markers){$summary['explicit_test_markers']++;$summary['candidate_ids'][]=$o->id;}else $summary['unmarked']++;
                $payments=$o->payments->map(fn($p)=>[
                    'id'=>$p->id,'method'=>$p->paymentMethod?->name,'status'=>$p->statusValue(),
                    'amount'=>(string)$p->amount,'refunds'=>(string)$p->refunds->sum('amount'),
                    'corrections'=>$p->corrections->count(),
                    'proof_present'=>(bool)$p->payment_proof,
                ])->values()->all();
                $net=0;
                foreach($o->payments as $p)if(in_array($p->statusValue(),['confirmed','corrected','refunded'],true))
                    $net+=max(0,cents($p->amount)-cents($p->refunds->sum('amount')));
                line('ORDER',[
                    'id'=>$o->id,'number'=>$o->order_number,'created_at_gaza'=>$o->created_at?->copy()->setTimezone('Asia/Gaza')->format('Y-m-d H:i:s'),
                    'source'=>$o->order_source,'creator_id'=>$o->created_by,'creator'=>safeText($o->creator?->name),
                    'customer_id'=>$o->customer_id,'customer'=>safeText($o->customer?->name?:$o->guest_name?:'عميل نقدي'),
                    'status'=>$o->statusValue(),'payment_status'=>$o->getRawOriginal('payment_status'),'arrangement'=>$o->getRawOriginal('payment_arrangement'),
                    'deleted'=>(bool)$o->trashed(),'subtotal'=>(string)$o->subtotal,'discount'=>(string)$o->discount_amount,'total'=>(string)$o->total_amount,
                    'notes'=>safeText($o->notes),'cancellation_reason'=>safeText($o->cancellation_reason),
                    'items'=>$o->items->map(fn($it)=>['name'=>$it->product_name,'qty'=>(float)$it->quantity,'total'=>(string)$it->line_total,'note'=>safeText($it->kitchen_notes)])->values()->all(),
                    'invoices'=>$invs->map(fn($i)=>['id'=>$i->id,'number'=>$i->invoice_number,'status'=>$i->statusValue(),'total'=>(string)$i->total_amount,'paid'=>(string)$i->paid_amount,'remaining'=>(string)$i->remaining_amount,'allocations'=>$i->customer_payment_allocations_count,'deleted'=>(bool)$i->trashed()])->values()->all(),
                    'payments'=>$payments,'net_collected'=>number_format($net/100,2,'.',''),
                    'kitchen'=>$o->kitchenTickets->map(fn($t)=>$t->statusValue())->values()->all(),
                    'stock_consumption_rows'=>$cons->count(),'unrestored_consumption_rows'=>$cons->whereNull('restored_at')->count(),
                    'stock_movements'=>$moves->groupBy('reason')->map(fn($m)=>['count'=>$m->count(),'quantity_sum'=>$m->sum('quantity')])->all(),
                    'test_markers'=>$markers,'classification'=>$markers?'REVIEW_EXPLICIT_MARKER':'UNCLASSIFIED',
                ]);
            }
        });
    line('SUMMARY',$summary);
    line('OTHER_BRANCH_OR_NONRESTAURANT_ORDERS',Order::withTrashed()->where(fn($q)=>$q->where('location_id','<>',1)->orWhereNull('restaurant_service_type'))->count());
    line('SEQUENCES',DocumentSequence::query()->orderBy('document_type')->orderBy('year')->get(['document_type','year','last_number'])->toArray());
    foreach(['orders'=>'order_number','invoices'=>'invoice_number'] as $table=>$column){
        line('NUMBER_REVIEW',[
            'table'=>$table,'global_count'=>DB::table($table)->count(),
            'latest_numbers'=>DB::table($table)->orderByDesc('id')->limit(8)->pluck($column)->all(),
            'duplicates'=>DB::table($table)->selectRaw($column.', count(*) as n')->groupBy($column)->havingRaw('count(*) > 1')->limit(50)->get()->toArray(),
        ]);
    }
    line('ORPHAN_INVOICES',DB::table('invoices as i')->leftJoin('orders as o','o.id','=','i.order_id')->where('i.order_type','order')->where('i.location_id',1)->whereNull('o.id')->get(['i.id','i.invoice_number','i.order_id','i.status'])->toArray());
    line('ORPHAN_PAYMENTS',DB::table('payments as p')->leftJoin('orders as o','o.id','=','p.order_id')->where('p.order_type','order')->where('p.location_id',1)->whereNull('o.id')->get(['p.id','p.order_id','p.status','p.amount'])->toArray());
    line('FOREIGN_KEY_REFERENCES',DB::table('information_schema.KEY_COLUMN_USAGE')->where('TABLE_SCHEMA',$db->getDatabaseName())
        ->whereIn('REFERENCED_TABLE_NAME',['orders','order_items','invoices','payments','refunds','kitchen_tickets','order_inventory_consumptions'])
        ->get(['TABLE_NAME','COLUMN_NAME','REFERENCED_TABLE_NAME','REFERENCED_COLUMN_NAME'])->toArray());
    line('RELATED_TABLES',array_values(array_filter(array_map(fn($r)=>array_values((array)$r)[0],DB::select('SHOW TABLES')),fn($name)=>preg_match('/order|invoice|payment|refund|ledger|journal|loyalty|stock_movement|audit|activity/i',$name))));
}finally{$db->rollBack();}
line('END',['read_only'=>true,'deleted'=>0,'renumbered'=>0,'note'=>'Markers are candidates, never proof. No automatic deletion.']);
