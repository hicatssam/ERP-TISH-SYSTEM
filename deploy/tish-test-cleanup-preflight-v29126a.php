<?php
declare(strict_types=1);
// Exact allowlist, read only. No deletion, no refund or journal posting.
use Illuminate\Support\Facades\{DB,Schema};
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!in_array('--check',$argv,true))exit("Use --check only\n");
function out(string $k,mixed $v):void{echo $k.' '.json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR).PHP_EOL;}
$expected=[1=>'00001',2=>'00002',3=>'00003',6=>'00006',92=>'00068',93=>'00069',102=>'00078',105=>'00081'];
$ids=array_keys($expected);
$db=DB::connection();
if($db->getDriverName()!=='mysql')throw new RuntimeException('Expected mysql');
$db->statement('SET TRANSACTION READ ONLY');
$db->beginTransaction();
try {
    $orders=DB::table('orders')->whereIn('id',$ids)->get()->keyBy('id');
    foreach($expected as $id=>$suffix){
        $o=$orders->get($id);
        if(!$o || $o->order_number!=='ORD-2026-'.$suffix || (int)$o->location_id!==1 || $o->deleted_at!==null)throw new RuntimeException('Unexpected order '.$id);
    }
    out('TARGETS',$orders->map(fn($o)=>['id'=>$o->id,'number'=>$o->order_number,'status'=>$o->status,'payment_status'=>$o->payment_status,'total'=>$o->total_amount,'table_session_id'=>$o->restaurant_table_session_id])->values());
    $invoices=DB::table('invoices')->where('order_type','order')->whereIn('order_id',$ids)->get();
    $ii=$invoices->pluck('id')->all();
    $payments=DB::table('payments')->where('order_type','order')->whereIn('order_id',$ids)->get();
    $pi=$payments->pluck('id')->all();
    $refunds=DB::table('refunds')->whereIn('payment_id',$pi)->get();
    $ri=$refunds->pluck('id')->all();
    out('INVOICES',$invoices->map(fn($i)=>['id'=>$i->id,'number'=>$i->invoice_number,'status'=>$i->status,'total'=>$i->total_amount,'paid'=>$i->paid_amount,'remaining'=>$i->remaining_amount,'deleted_at'=>$i->deleted_at]));
    out('PAYMENTS',$payments->map(fn($p)=>['id'=>$p->id,'order_id'=>$p->order_id,'method_id'=>$p->payment_method_id,'account_id'=>$p->location_payment_account_id,'status'=>$p->status,'amount'=>$p->amount,'retry_of'=>$p->retry_of_payment_id??null,'proof_present'=>!empty($p->payment_proof)]));
    out('REFUNDS',$refunds->map(fn($r)=>['id'=>$r->id,'payment_id'=>$r->payment_id,'amount'=>$r->amount,'method_id'=>$r->payment_method_id]));
    out('ALLOCATIONS',DB::table('customer_payment_allocations')->whereIn('invoice_id',$ii)->get());
    out('CORRECTIONS',DB::table('payment_corrections')->whereIn('original_payment_id',$pi)->pluck('id'));
    if(Schema::hasColumn('payments','retry_of_payment_id'))out('OUTSIDE_PAYMENT_RETRIES',DB::table('payments')->whereIn('retry_of_payment_id',$pi)->whereNotIn('id',$pi)->pluck('id'));
    $ledger=DB::table('sales_ledger_entries')->where(function($q)use($ids,$ii,$pi,$ri){
        $q->whereIn('order_id',$ids)->orWhereIn('invoice_id',$ii)
        ->orWhere(fn($x)=>$x->where('reference_type','invoices')->whereIn('reference_id',$ii))
        ->orWhere(fn($x)=>$x->where('reference_type','payments')->whereIn('reference_id',$pi))
        ->orWhere(fn($x)=>$x->where('reference_type','refunds')->whereIn('reference_id',$ri));
    })->get();
    out('SALES_LEDGER',$ledger->map(fn($l)=>['id'=>$l->id,'location_id'=>$l->location_id,'period_id'=>$l->financial_period_id,'type'=>$l->entry_type,'amount'=>$l->amount,'reference_type'=>$l->reference_type,'reference_id'=>$l->reference_id,'order_id'=>$l->order_id,'invoice_id'=>$l->invoice_id]));
    $li=$ledger->pluck('id')->all();
    $journals=DB::table('accounting_journals')->where(function($q)use($li,$ii,$ids,$pi,$ri){
        $q->where(fn($x)=>$x->where('source_type','sales_ledger_entries')->whereIn('source_id',$li))
        ->orWhere(fn($x)=>$x->where('source_type','invoice_advance_settlements')->whereIn('source_id',$ii))
        ->orWhere(fn($x)=>$x->where('source_type','like','order_cost%')->whereIn('source_id',$ids))
        ->orWhere(fn($x)=>$x->whereIn('source_type',['orders','invoices','payments','refunds'])->where(function($y)use($ids,$ii,$pi,$ri){
            foreach(['orders'=>$ids,'invoices'=>$ii,'payments'=>$pi,'refunds'=>$ri] as $type=>$values)$y->orWhere(fn($z)=>$z->where('source_type',$type)->whereIn('source_id',$values));
        }));
    })->get();
    $ji=$journals->pluck('id')->all();
    do{
        $more=DB::table('accounting_journals')->whereIn('reverses_journal_id',$ji)->whereNotIn('id',$ji)->get();
        $ji=array_values(array_unique(array_merge($ji,$more->pluck('id')->all())));
        $journals=$journals->concat($more);
    }while($more->isNotEmpty());
    out('JOURNALS',$journals->map(fn($j)=>['id'=>$j->id,'number'=>$j->number,'source_type'=>$j->source_type,'source_id'=>$j->source_id,'kind'=>$j->kind,'period_id'=>$j->financial_period_id,'reverses'=>$j->reverses_journal_id,'total_debit'=>$j->total_debit,'total_credit'=>$j->total_credit]));
    out('JOURNAL_ACCOUNT_EFFECTS',DB::table('accounting_journal_lines as l')->join('accounting_accounts as a','a.id','=','l.accounting_account_id')->whereIn('l.accounting_journal_id',$ji)->selectRaw('a.code, SUM(l.debit) AS debit, SUM(l.credit) AS credit')->groupBy('a.code')->get());
    $periods=$ledger->pluck('financial_period_id')->merge($journals->pluck('financial_period_id'))->filter()->unique()->values();
    if(Schema::hasTable('financial_periods'))out('PERIODS',DB::table('financial_periods')->whereIn('id',$periods)->get());
    $cons=DB::table('order_inventory_consumptions')->whereIn('order_id',$ids)->get();
    $mov=DB::table('stock_movements')->where('reference_type','orders')->whereIn('reference_id',$ids)->get();
    out('CONSUMPTION',$cons->map(fn($c)=>['id'=>$c->id,'order_id'=>$c->order_id,'product_id'=>$c->stock_product_id,'qty'=>$c->consumed_quantity,'restored_at'=>$c->restored_at]));
    out('TEST_STOCK_MOVEMENTS',$mov->map(fn($m)=>['id'=>$m->id,'order_id'=>$m->reference_id,'product_id'=>$m->product_id,'batch_id'=>$m->inventory_batch_id,'reason'=>$m->reason,'before'=>$m->balance_before,'after'=>$m->balance_after,'date'=>$m->created_at]));
    $products=$cons->pluck('stock_product_id')->merge($mov->pluck('product_id'))->unique();
    foreach($products as $pid){
        $target=$mov->where('product_id',$pid);
        $first=$target->min('id');
        $p=DB::table('products')->where('id',$pid)->first();
        $inv=DB::table('inventories')->where('location_id',1)->where('product_id',$pid)->first();
        $later=DB::table('stock_movements')->where('location_id',1)->where('product_id',$pid)->when($first,fn($q)=>$q->where('id','>',$first))->orderBy('id')->get();
        $adjust=$later->filter(fn($m)=>in_array($m->reason,['manual_adjustment','stock_count_adjustment'],true));
        out('STOCK_REVIEW',['product_id'=>$pid,'name'=>$p->name_ar??$p->name??'missing','deleted_at'=>$p->deleted_at??null,'tracks_batch'=>$p->tracks_batch??null,'tracks_expiry'=>$p->tracks_expiry??null,'on_hand'=>$inv->quantity??null,'reserved'=>$inv->reserved_quantity??null,'unit_cost'=>$inv->unit_cost??null,'target_delta'=>round($target->sum(fn($m)=>(float)$m->balance_after-(float)$m->balance_before),3),'later_adjustments'=>$adjust->map(fn($m)=>['id'=>$m->id,'reason'=>$m->reason,'before'=>$m->balance_before,'after'=>$m->balance_after,'note'=>$m->note,'key'=>$m->idempotency_key])->values(),'latest_movement_id'=>$later->max('id')]);
    }
    if(Schema::hasTable('loyalty_transactions'))out('LOYALTY',DB::table('loyalty_transactions')->whereIn('order_id',$ids)->get(['id','order_id','loyalty_account_id','type','points','balance_after']));
    if(Schema::hasTable('incoming_bank_transfers')){
        $matches=[];
        foreach($payments as $p){
            if(!trim((string)$p->reference_number))continue;
            $q=DB::table('incoming_bank_transfers')->where('location_id',$p->location_id)->where('reference_number',$p->reference_number);
            $matches[]=['payment_id'=>$p->id,'candidates'=>$q->get(['id','status','amount','payment_method_id','location_payment_account_id'])->all()];
        }
        out('BANK_REFERENCE_MATCHES_REVIEW_ONLY',$matches);
    }
    $tables=DB::table('information_schema.COLUMNS')->where('TABLE_SCHEMA',$db->getDatabaseName())->whereIn('COLUMN_NAME',['order_id','order_item_id','invoice_id','payment_id','original_payment_id','refund_id','accounting_journal_id','reverses_journal_id','kitchen_ticket_id','order_inventory_consumption_id','incoming_bank_transfer_id','source_type','reference_type'])->get(['TABLE_NAME','COLUMN_NAME'])->groupBy('TABLE_NAME');
    out('RELATED_SCHEMA',$tables->map(fn($rows)=>$rows->pluck('COLUMN_NAME')->values())->all());
    out('END',['read_only'=>true,'allowlist'=>$expected,'order_count'=>$orders->count(),'invoice_count'=>$invoices->count(),'payment_count'=>$payments->count(),'journal_count'=>$journals->count(),'stock_rows'=>$cons->count(),'deleted'=>0]);
}finally{$db->rollBack();}
