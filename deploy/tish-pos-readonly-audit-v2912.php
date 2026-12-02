<?php
declare(strict_types=1);
// Read-only TISH production audit. No test sales, migrations, cache clear or writes.
use Illuminate\Support\Facades\{DB,Schema,Route};
use App\Models\{Order,Invoice,Payment,CustomerPaymentAllocation,Inventory,RestaurantMenuItem};
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
function emit(string $section,mixed $data):void {
    echo $section.' '.json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE).PHP_EOL;
}
function val(mixed $v):string {return $v instanceof BackedEnum?(string)$v->value:(string)$v;}
function cents(mixed $v):int{return (int)round((float)$v*100);}
function inspect(string $section,callable $fn):void {
    try{emit($section,$fn());}catch(Throwable $e){emit($section,['error'=>get_class($e),'message'=>substr($e->getMessage(),0,180)]);}
}
$pos=file_get_contents(resource_path('views/restaurant/pos/index.blade.php'));
$markers=[
    'V29.3.1'=>'TISH-POS-FAST-CASH-V293','V29.4'=>'TISH-POS-MINI-DETAILS-V294',
    'V29.5.1'=>'TISH-POS-CASH-ONLY-V2951','V29.6'=>'TISH-POS-REORDER-V296',
    'V29.7'=>'TISH-POS-CART-UNDO-V297','V29.8.2'=>'TISH-POS-UI-SOUNDS-REPAIR-V2982',
    'V29.9'=>'TISH-POS-AUTOSAVE-V299','V29.10'=>'TISH-POS-INCREMENTAL-BADGES-V2910',
    'V29.11'=>'TISH-POS-DARK-MENU-V2911','V29.11.1'=>'TISH-POS-MENU-SUBPAGES-V29111',
    'V29.11.2'=>'TISH-POS-VISIBLE-THEME-V29112',
];
foreach($markers as $version=>$marker)emit('VERSION',['version'=>$version,'present'=>str_contains($pos,$marker)]);
foreach(['rbCheckoutModal','rbRefreshCatalog','tishPosThemeToggle','tishPosUiSoundTest','tishFastCashAction','tishRecoveryOpen','tishCartUndoButton'] as $id)
    emit('DOM_ID',['id'=>$id,'count'=>substr_count($pos,'id="'.$id.'"')]);
foreach(['restaurant.pos.index','restaurant.pos.catalog','restaurant.pos.cart-availability','restaurant.pos.orders.store','restaurant.pos.qr-orders','restaurant.pos.orders.invoice-print','restaurant.pos.orders.kitchen-print','restaurant.menu.index','restaurant.menu.update','restaurant.menu.store'] as $name){
    $r=Route::getRoutes()->getByName($name);
    emit('ROUTE',['name'=>$name,'present'=>(bool)$r,'methods'=>$r?->methods(),'middleware'=>$r?->gatherMiddleware()]);
}
$connection=DB::connection();
if($connection->getDriverName()!=='mysql')throw new RuntimeException('Expected MySQL/MariaDB; stopped before DB audit.');
$connection->statement('SET TRANSACTION READ ONLY');
$connection->beginTransaction();
try{
    $branch=1;
    $loc=DB::table('locations')->where('id',$branch)->first(['id','code','is_active']);
    if(!$loc||$loc->code!=='B01')throw new RuntimeException('Unexpected branch identity');
    emit('BRANCH',['id'=>$branch,'code'=>$loc->code,'active'=>$loc->is_active,'utc_now'=>now('UTC')->toIso8601String()]);
    $base=Order::query()->where('location_id',$branch)->whereNotNull('restaurant_service_type');
    inspect('ORDER_COUNTS',fn()=>(clone $base)->selectRaw('order_source,status,payment_status,count(*) as n')->groupBy('order_source','status','payment_status')->get()->toArray());
    inspect('QR_OPEN',fn()=>(clone $base)->where('order_source','customer_menu')->whereIn('status',['draft','confirmed'])
        ->orderByDesc('id')->limit(100)->get(['id','order_number','status','payment_status','total_amount','created_at'])->toArray());
    inspect('FINANCIAL_REVIEW',function()use($base){
        $orders=(clone $base)->whereIn('status',['confirmed','completed'])->orderByDesc('id')->limit(500)
            ->with(['invoice','payments.refunds'])->get();
        $flags=[];$invoiceCount=0;$refundOrders=0;
        $add=function($o,string $kind,array $details=[])use(&$flags){$flags[]=['id'=>$o->id,'order'=>$o->order_number,'flag'=>$kind]+$details;};
        foreach($orders as $o){
            $i=$o->invoice;
            $effective=0;$pending=0;$refunded=0;
            foreach($o->payments as $p){
                if((int)$p->location_id!==(int)$o->location_id)$add($o,'PAYMENT_BRANCH_MISMATCH',['payment_id'=>$p->id]);
                if(val($p->status)==='pending_verification')$pending++;
                if(in_array(val($p->status),['confirmed','corrected','refunded'],true)){
                    $r=$p->refunds->sum('amount');$refunded+=cents($r);
                    $effective+=max(0,cents($p->amount)-cents($r));
                }
            }
            if($refunded)$refundOrders++;
            if($pending)$add($o,'OPEN_VERIFICATION_ON_CONFIRMED_ORDER',['pending_count'=>$pending]);
            if(!$i){$add($o,'NO_INVOICE_REVIEW');continue;}
            if(val($i->status)!=='active'){$add($o,'NONACTIVE_INVOICE_REVIEW');continue;}
            $invoiceCount++;
            $total=cents($i->total_amount);
            $allocated=cents(CustomerPaymentAllocation::query()->where('invoice_id',$i->id)
                ->whereHas('customerPayment',fn($q)=>$q->where('status','confirmed'))->sum('amount'));
            $expected=min($total,max(0,$effective)+max(0,$allocated));
            $paid=cents($i->paid_amount);$remaining=cents($i->remaining_amount);
            if((int)$i->location_id!==(int)$o->location_id)$add($o,'INVOICE_BRANCH_MISMATCH',['invoice_id'=>$i->id]);
            if(abs(cents($o->total_amount)-$total)>1)$add($o,'ORDER_INVOICE_TOTAL_MISMATCH',['order_cents'=>cents($o->total_amount),'invoice_cents'=>$total]);
            if(abs($paid-$expected)>1)$add($o,'INVOICE_PAID_REVIEW',['stored_cents'=>$paid,'expected_cents'=>$expected,'refund_cents'=>$refunded,'allocated_cents'=>$allocated]);
            if(abs($remaining-max(0,$total-$paid))>1)$add($o,'INVOICE_REMAINING_MISMATCH',['stored_cents'=>$remaining,'expected_cents'=>max(0,$total-$paid)]);
            if(val($o->payment_status)==='paid' && $expected+1<$total)$add($o,'PAID_STATUS_REVIEW',['total_cents'=>$total,'effective_cents'=>$expected]);
        }
        return ['orders_sampled'=>$orders->count(),'active_invoices'=>$invoiceCount,'orders_with_refunds'=>$refundOrders,'flags_total'=>count($flags),'flags'=>array_slice($flags,0,80),'note'=>'Flags require review; no automatic corrections. Amounts expressed in cents.'];
    });
    inspect('DUPLICATE_REQUEST_TOKEN',function()use($base){
        if(!Schema::hasColumn('orders','public_request_token'))return ['unavailable'=>true];
        return (clone $base)->whereNotNull('public_request_token')->where('public_request_token','<>','')
            ->selectRaw('count(*) as n, min(id) as first_order_id, max(id) as last_order_id')
            ->groupBy('public_request_token')->havingRaw('count(*) > 1')->limit(30)->get()->toArray();
    });
    inspect('MENU_STOCK_REVIEW',function()use($branch){
        $rows=[];
        foreach(RestaurantMenuItem::query()->where('location_id',$branch)->where('is_active',true)->where(fn($q)=>$q->where('show_in_pos',true)->orWhere('show_in_qr',true))->with('product')->get() as $menu){
            $p=$menu->product;
            $inv=Inventory::query()->where('location_id',$branch)->where('product_id',$menu->product_id)->first();
            $rows[]=['product_id'=>$menu->product_id,'name'=>$p?->name_ar?:$p?->name,
                'mode'=>$menu->inventory_mode??'auto','product_active'=>(bool)$p?->is_active,
                'on_hand'=>(float)($inv?->quantity??0),'available'=>(float)($inv?->available_quantity??0),
                'reserved'=>(float)($inv?->reserved_quantity??0)];
        }
        return $rows;
    });
    inspect('NEGATIVE_STOCK',fn()=>DB::table('inventories')->where('location_id',$branch)
        ->where(fn($q)=>$q->where('quantity','<',0)->orWhere('reserved_quantity','<',0)->orWhereColumn('reserved_quantity','>','quantity'))
        ->get(['product_id','quantity','reserved_quantity'])->toArray());
}finally{$connection->rollBack();}
emit('END',['read_only'=>true,'sales_created'=>0,'note'=>'Runtime browser and isolated checkout tests still required']);
