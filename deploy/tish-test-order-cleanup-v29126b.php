<?php
declare(strict_types=1);
// One-time cleanup of explicitly approved synthetic orders. Run only with verified backup.
use Illuminate\Support\Facades\{DB,Schema};
use App\Services\Inventory\InventoryService;
use App\Enums\MovementReason;
use App\Models\InventoryBatch;
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$apply=in_array('--apply',$argv,true);
if($apply===in_array('--check',$argv,true))throw new RuntimeException('Specify exactly one of --check or --apply');
if($apply&&!$app->isDownForMaintenance())throw new RuntimeException('Apply requires maintenance mode to stop new HTTP orders.');
function guard(bool $ok,string $message):void{if(!$ok)throw new RuntimeException('STOP: '.$message);}
function emit(string $key,mixed $value):void{echo $key.' '.json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR).PHP_EOL;}
function sameIds(array $a,array $b,string $label):void{
    $a=array_map('intval',$a);$b=array_map('intval',$b);sort($a);sort($b);guard($a===$b,$label.' differs from approved preflight');
}
function qty($v):int{return (int)round((float)$v*1000);}
function money($v):int{return (int)round((float)$v*100);}
$expected=[1=>['00001','draft','paid',64],2=>['00002','confirmed','payment_pending',29],3=>['00003','cancelled','payment_pending',28],6=>['00006','confirmed','paid',22],92=>['00068','cancelled','payment_pending',90],93=>['00069','cancelled','payment_pending',30],102=>['00078','confirmed','paid',24],105=>['00081','draft','payment_pending',90]];
$ids=array_keys($expected);
$ii=[1,4,65,66,77];$pi=[1,2,3,5,86,87,95,98,99,100];$ri=[1,2,3];
$li=[1,2,3,4,8,9,145,146,147,148,149,150,151,152,173,174];
$ji=[1,2,3,4,5,6,13,14,15,16,206,207,208,209,210,211,212,213,214,215,245,246,247];
$ci=[1,2,3,4,5,6,7,8,9,10,28,29,30,31,32,33,34,140,141,164];
$mi=[13,14,15,16,17,18,19,20,21,22,40,41,42,43,44,45,46,47,201,202,227];
$reset=[164=>251,166=>252,165=>262];
$db=DB::connection();guard($db->getDriverName()==='mysql','MySQL required');
if(!$apply)$db->statement('SET TRANSACTION READ ONLY');
$db->beginTransaction();
try{
    $get=function($query)use($apply){return ($apply?$query->lockForUpdate():$query)->get();};
    $orders=$get(DB::table('orders')->whereIn('id',$ids))->keyBy('id');
    sameIds($orders->keys()->all(),$ids,'orders');
    foreach($expected as $id=>[$n,$status,$pay,$total]){
        $o=$orders[$id];
        guard($o->order_number==='ORD-2026-'.$n&&$o->status===$status&&$o->payment_status===$pay&&money($o->total_amount)===$total*100&&(int)$o->location_id===1&&$o->deleted_at===null&&$o->restaurant_table_session_id===null,'order changed '.$id);
    }
    guard(DB::table('locations')->where('id',1)->value('code')==='B01','branch identity');
    $invoices=$get(DB::table('invoices')->where('order_type','order')->whereIn('order_id',$ids));
    sameIds($invoices->pluck('id')->all(),$ii,'invoices');
    $invoiceExpected=[1=>[2,'active',29,0],4=>[6,'active',22,22],65=>[92,'cancelled',90,0],66=>[93,'cancelled',30,0],77=>[102,'active',24,24]];
    foreach($invoices as $i){
        [$oid,$status,$total,$paid]=$invoiceExpected[$i->id];
        guard((int)$i->order_id===$oid&&$i->status===$status&&money($i->total_amount)===$total*100&&money($i->paid_amount)===$paid*100&&(int)$i->location_id===1&&$i->deleted_at===null,'invoice changed '.$i->id);
    }
    $payments=$get(DB::table('payments')->where('order_type','order')->whereIn('order_id',$ids));
    sameIds($payments->pluck('id')->all(),$pi,'payments');
    $payExpected=[1=>[1,'confirmed',64],2=>[2,'refunded',29],3=>[3,'rejected',28],5=>[6,'confirmed',22],86=>[92,'refunded',90],87=>[93,'refunded',30],95=>[102,'rejected',24],98=>[102,'confirmed',24],99=>[105,'rejected',90],100=>[105,'rejected',90]];
    foreach($payments as $p){
        [$oid,$status,$amount]=$payExpected[$p->id];
        guard((int)$p->order_id===$oid&&$p->status===$status&&money($p->amount)===$amount*100&&(int)$p->location_id===1&&$p->incoming_bank_transfer_id===null,'payment changed '.$p->id);
        guard($p->retry_of_payment_id===null||in_array((int)$p->retry_of_payment_id,$pi,true),'external retry parent');
        if(trim((string)$p->reference_number)!=='')guard(!DB::table('incoming_bank_transfers')->where('location_id',1)->where('reference_number',$p->reference_number)->exists(),'incoming transfer reference match');
    }
    $refunds=$get(DB::table('refunds')->where(fn($q)=>$q->whereIn('payment_id',$pi)->orWhere(fn($q)=>$q->where('order_type','order')->whereIn('order_id',$ids))));
    sameIds($refunds->pluck('id')->all(),$ri,'refunds');
    foreach($refunds as $r){$e=[1=>[2,29],2=>[86,90],3=>[87,30]][$r->id];guard((int)$r->payment_id===$e[0]&&money($r->amount)===$e[1]*100,'refund changed');}
    foreach([
        ['customer_payment_allocations','invoice_id',$ii],
        ['payment_corrections','original_payment_id',$pi],
        ['loyalty_transactions','order_id',$ids],
        ['delivery_tasks','order_id',$ids],
        ['accounting_vouchers','accounting_journal_id',$ji],
    ] as [$table,$col,$values])guard(!$get(DB::table($table)->whereIn($col,$values))->count(),'unexpected dependent '.$table);
    guard(!$get(DB::table('payments')->whereIn('retry_of_payment_id',$pi)->whereNotIn('id',$pi))->count(),'outside payment retry');
    $ledger=$get(DB::table('sales_ledger_entries')->where(function($q)use($ids,$ii,$pi,$ri){
        $q->whereIn('order_id',$ids)->orWhereIn('invoice_id',$ii)
        ->orWhere(fn($x)=>$x->where('reference_type','invoices')->whereIn('reference_id',$ii))
        ->orWhere(fn($x)=>$x->where('reference_type','payments')->whereIn('reference_id',$pi))
        ->orWhere(fn($x)=>$x->where('reference_type','refunds')->whereIn('reference_id',$ri));
    }));
    sameIds($ledger->pluck('id')->all(),$li,'sales ledger');
    $journals=$get(DB::table('accounting_journals')->where(function($q)use($ids,$ii,$pi,$ri,$li,$ji){
        $q->where(fn($x)=>$x->where('source_type','sales_ledger_entries')->whereIn('source_id',$li))
        ->orWhere(fn($x)=>$x->where('source_type','invoice_advance_settlements')->whereIn('source_id',$ii))
        ->orWhere(fn($x)=>$x->where('source_type','like','order_cost%')->whereIn('source_id',$ids))
        ->orWhereIn('reverses_journal_id',$ji);
        foreach(['orders'=>$ids,'invoices'=>$ii,'payments'=>$pi,'refunds'=>$ri] as $type=>$values)$q->orWhere(fn($x)=>$x->where('source_type',$type)->whereIn('source_id',$values));
    }));
    sameIds($journals->pluck('id')->all(),$ji,'journals');
    foreach($ledger as $l)guard((int)$l->location_id===1&&in_array((int)$l->financial_period_id,[1,2],true)&&$l->special_cake_order_id===null,'ledger scope');
    foreach($journals as $j)guard((int)$j->location_id===1&&in_array((int)$j->financial_period_id,[1,2],true)&&$j->kind==='operational'&&$j->reverses_journal_id===null&&money($j->total_debit)===money($j->total_credit),'journal scope');
    $periods=$get(DB::table('financial_periods')->whereIn('id',[1,2]));
    guard($periods->count()===2&&$periods->every(fn($p)=>$p->status==='open'),'period no longer open');
    $cons=$get(DB::table('order_inventory_consumptions')->whereIn('order_id',$ids));
    sameIds($cons->pluck('id')->all(),$ci,'consumptions');
    guard($cons->every(fn($c)=>$c->restored_at===null&&(int)$c->location_id===1),'consumption changed');
    $moves=$get(DB::table('stock_movements')->where('reference_type','orders')->whereIn('reference_id',$ids));
    sameIds($moves->pluck('id')->all(),$mi,'stock movements');
    $raw=$moves->filter(fn($m)=>$m->inventory_batch_id!==null);
    $direct=$moves->filter(fn($m)=>$m->inventory_batch_id===null);
    guard($raw->count()===18&&$direct->count()===3,'unexpected batch split');
    foreach($moves as $m)guard($m->reason==='order_sale'&&(int)$m->location_id===1&&qty($m->quantity)>0&&qty($m->balance_before)-qty($m->balance_after)===qty($m->quantity),'movement changed '.$m->id);
    foreach($cons->groupBy(fn($c)=>$c->order_id.':'.$c->stock_product_id) as $key=>$rows){
        $m=$moves->filter(fn($v)=>$v->reference_id.':'.$v->product_id===$key);
        guard($m->sum(fn($v)=>qty($v->quantity))===$rows->sum(fn($v)=>qty($v->consumed_quantity)),'consumption movement mismatch '.$key);
    }
    foreach($direct as $m){
        $pid=(int)$m->product_id;guard(isset($reset[$pid]),'unknown direct item');
        $r=$get(DB::table('stock_movements')->where('id',$reset[$pid]))->first();
        guard($r&&(int)$r->product_id===$pid&&(int)$r->location_id===1&&$r->id>$m->id&&$r->reason==='stock_count_adjustment'&&qty($r->balance_after)===50000&&str_starts_with((string)$r->idempotency_key,'tish-temp-stock-'),'temporary reset changed');
    }
    $batchIds=$raw->pluck('inventory_batch_id')->unique()->values()->all();
    sameIds($batchIds,[1,2,3,4,5,6,7,8,9,10,12],'original batches');
    $batchRows=$get(DB::table('inventory_batches')->whereIn('id',$batchIds))->keyBy('id');
    $stockPlan=[];
    foreach($raw->groupBy('inventory_batch_id') as $bid=>$rows){
        $b=$batchRows->get($bid);$pid=(int)$rows->first()->product_id;
        guard($b&&(int)$b->location_id===1&&(int)$b->product_id===$pid&&str_starts_with((string)$b->batch_number,'QA-TISH-20261126-'),'batch identity');
        guard($rows->every(fn($m)=>(int)$m->product_id===$pid),'batch product mismatch');
        $add=$rows->sum(fn($m)=>qty($m->quantity));
        guard(qty($b->available_quantity)+$add<=qty($b->received_quantity),'batch would exceed received quantity');
        guard(!DB::table('stock_movements')->where('location_id',1)->where('product_id',$pid)->where('id','>',$rows->min('id'))->whereIn('reason',['manual_adjustment','stock_count_adjustment'])->exists(),'new stock count after original test sale');
        $stockPlan[]=['batch_id'=>(int)$bid,'product_id'=>$pid,'qty'=>$add/1000,'before'=>$b->available_quantity,'expiry'=>$b->expiry_date,'after'=>(qty($b->available_quantity)+$add)/1000];
    }
    $stockProducts=$moves->pluck('product_id')->unique()->sort()->values()->all();
    $inventories=$get(DB::table('inventories')->where('location_id',1)->whereIn('product_id',$stockProducts)->orderBy('product_id'))->keyBy('product_id');
    guard($inventories->count()===count($stockProducts),'missing inventory');
    $beforeStock=$inventories->map(fn($v)=>qty($v->quantity));
    $itemIds=$get(DB::table('order_items')->whereIn('order_id',$ids))->pluck('id')->all();
    $ticketIds=$get(DB::table('kitchen_tickets')->whereIn('order_id',$ids))->pluck('id')->all();
    $children=[
        'accounting_journal_lines'=>$get(DB::table('accounting_journal_lines')->whereIn('accounting_journal_id',$ji)),
        'invoice_items'=>$get(DB::table('invoice_items')->whereIn('invoice_id',$ii)),
        'kitchen_ticket_items'=>$get(DB::table('kitchen_ticket_items')->whereIn('kitchen_ticket_id',$ticketIds)),
        'order_item_modifiers'=>$get(DB::table('order_item_modifiers')->whereIn('order_item_id',$itemIds)),
        'tish_push_subscriptions'=>$get(DB::table('tish_push_subscriptions')->whereIn('order_id',$ids)),
    ];
    foreach($children['invoice_items'] as $i)guard($i->order_item_id===null||in_array($i->order_item_id,$itemIds,false),'invoice item outside order');
    foreach($children['kitchen_ticket_items'] as $i)guard($i->order_item_id===null||in_array($i->order_item_id,$itemIds,false),'kitchen item outside order');
    foreach($journals as $j){
        $lines=$children['accounting_journal_lines']->where('accounting_journal_id',$j->id);
        guard($lines->count()>=2&&$lines->sum(fn($l)=>money($l->debit))===money($j->total_debit)&&$lines->sum(fn($l)=>money($l->credit))===money($j->total_credit),'journal lines not balanced '.$j->id);
    }
    // Check each inbound foreign key. Never disable foreign key checks or allow unplanned cascades.
    $plan=[];
    foreach($children as $table=>$rows)$plan[$table]=$rows->pluck('id')->all();
    $plan+=['accounting_journals'=>$ji,'sales_ledger_entries'=>$li,'refunds'=>$ri,'payments'=>$pi,'invoices'=>$ii,'order_inventory_consumptions'=>$ci,'kitchen_tickets'=>$ticketIds,'order_items'=>$itemIds,'orders'=>$ids];
    $fk=DB::table('information_schema.KEY_COLUMN_USAGE')->where('TABLE_SCHEMA',$db->getDatabaseName())->whereIn('REFERENCED_TABLE_NAME',array_keys($plan))->get(['TABLE_NAME','COLUMN_NAME','REFERENCED_TABLE_NAME','REFERENCED_COLUMN_NAME']);
    foreach($fk as $f){
        $target=$plan[$f->REFERENCED_TABLE_NAME];if(!$target)continue;
        $values=$f->REFERENCED_COLUMN_NAME==='id'?$target:DB::table($f->REFERENCED_TABLE_NAME)->whereIn('id',$target)->pluck($f->REFERENCED_COLUMN_NAME)->filter(fn($v)=>$v!==null)->all();
        $q=DB::table($f->TABLE_NAME)->whereIn($f->COLUMN_NAME,$values);
        if(isset($plan[$f->TABLE_NAME]))$q->whereNotIn('id',$plan[$f->TABLE_NAME]);
        guard(!$q->exists(),'unplanned foreign key '.$f->TABLE_NAME.'.'.$f->COLUMN_NAME);
    }
    $beforeOrders=DB::table('orders')->count();$beforeInvoices=DB::table('invoices')->count();
    $seqBefore=DB::table('document_sequences')->orderBy('id')->get()->toJson();
    emit('DELETE_PLAN',array_map('count',$plan));
    emit('RESTORE_ORIGINAL_QA_BATCHES',$stockPlan);
    emit('TEMP_STOCK_UNCHANGED',$direct->map(fn($m)=>['product_id'=>$m->product_id,'already_reset_by'=>$reset[$m->product_id],'on_hand'=>$beforeStock[$m->product_id]/1000])->values());
    emit('EXPECTED_COUNTS',['orders_before'=>$beforeOrders,'orders_after'=>$beforeOrders-8,'invoices_before'=>$beforeInvoices,'invoices_after'=>$beforeInvoices-5]);
    if(!$apply){$db->rollBack();emit('CHECK_OK',['read_only'=>true,'deleted'=>0,'restored'=>0]);exit;}
    guard(DB::table('users')->where('id',1)->exists(),'actor missing');
    $service=app(InventoryService::class);
    // Reconcile the exact original recorded deductions, without changing batch expiry.
    foreach($raw->sortBy('id') as $m){
        $b=InventoryBatch::query()->lockForUpdate()->findOrFail($m->inventory_batch_id);
        $key='tish-test-cleanup-20261203-movement-'.$m->id;
        guard(!DB::table('stock_movements')->where('idempotency_key',$key)->exists(),'previous restore exists');
        $service->increase(locationId:1,productId:(int)$m->product_id,quantity:(float)$m->quantity,
            reason:MovementReason::OrderCancellation,userId:1,
            referenceType:'test_order_cleanup',referenceId:(int)$m->reference_id,
            unitCost:(string)$b->base_unit_cost,inventoryBatchId:(int)$b->id,
            idempotencyKey:$key,note:'Correction of synthetic test sale; original QA batch and expiry retained; original movement '.$m->id);
        $b->increment('available_quantity',(float)$m->quantity);
    }
    foreach($stockPlan as $p){
        $actual=DB::table('inventory_batches')->where('id',$p['batch_id'])->first();
        guard(qty($actual->available_quantity)===qty($p['after'])&&$actual->expiry_date===$p['expiry'],'batch postcondition');
    }
    foreach($stockProducts as $pid){
        $add=$raw->where('product_id',$pid)->sum(fn($m)=>qty($m->quantity));
        $actual=DB::table('inventories')->where('location_id',1)->where('product_id',$pid)->value('quantity');
        guard(qty($actual)===$beforeStock[$pid]+$add,'inventory postcondition '.$pid);
    }
    // Keep the historical movements and their balance snapshots; explicitly mark their origin as archived tests.
    foreach($moves as $m){
        $note=trim((string)$m->note);
        $n=DB::table('stock_movements')->where('id',$m->id)->where('reference_type','orders')->update([
            'reference_type'=>'test_order_cleanup',
            'note'=>trim('[Archived synthetic order '.$expected[$m->reference_id][0].'] '.$note),
        ]);
        guard($n===1,'stock history reclassification');
    }
    foreach($plan as $table=>$rowIds){
        if(!$rowIds)continue;
        // Retry child rows before their original payments (self foreign key).
        if($table==='payments'){
            rsort($rowIds,SORT_NUMERIC);
            foreach($rowIds as $id)guard(DB::table($table)->where('id',$id)->delete()===1,'payment delete count');
        }else guard(DB::table($table)->whereIn('id',$rowIds)->delete()===count($rowIds),'delete count '.$table);
    }
    guard(DB::table('orders')->count()===$beforeOrders-8&&DB::table('invoices')->count()===$beforeInvoices-5,'unexpected order/invoice count');
    guard(DB::table('document_sequences')->orderBy('id')->get()->toJson()===$seqBefore,'document sequence changed');
    guard(!DB::table('stock_movements')->where('reference_type','orders')->whereIn('reference_id',$ids)->exists(),'unarchived test movements');
    foreach($plan as $table=>$rowIds)guard(!DB::table($table)->whereIn('id',$rowIds)->exists(),'residual '.$table);
    \App\Services\ActivityLogger::log(1,'maintenance.test_orders_purged','orders','orders',null,null,null,['orders'=>$expected,'deleted_counts'=>array_map('count',$plan),'qa_batch_restoration'=>$stockPlan,'temporary_stock_reset_movement_ids'=>$reset,'backup'=>'test-cleanup-20261203-095955','no_external_refund'=>true]);
    $db->commit();
    emit('SUCCESS',['orders_deleted'=>8,'invoices_deleted'=>5,'payments_deleted'=>10,'refunds_deleted'=>3,'sales_ledger_deleted'=>16,'journals_deleted'=>23,'stock_history_retained'=>21,'qa_batch_return_movements'=>18,'temporary_stock_added'=>0,'sequences_unchanged'=>true,'orders_remaining'=>DB::table('orders')->count(),'invoices_remaining'=>DB::table('invoices')->count()]);
}catch(Throwable $e){if($db->transactionLevel()>0)$db->rollBack();fwrite(STDERR,"FAILED (transaction rolled back unless already committed): ".$e->getMessage().PHP_EOL);exit(1);}
