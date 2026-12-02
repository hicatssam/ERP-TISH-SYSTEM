<?php
declare(strict_types=1);
// TISH temporary sale-stock review / refill. Run from the application root.
use App\Models\{Inventory,Location,Product,RestaurantMenuItem,StockMovement,User,Recipe};
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\{DB,Gate};
use Illuminate\Support\Str;

require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$apply=in_array('--apply',$argv,true);
if (!$apply && !in_array('--check',$argv,true)) exit("Use --check or --apply\n");
$location=Location::query()->whereKey(1)->where('code','B01')->where('is_active',true)->firstOrFail();
$actor=User::findOrFail(1);
if (!Gate::forUser($actor)->allows('adjust',Inventory::class)
    || (!$actor->isAdmin() && (int)$actor->primaryLocation()?->id !== (int)$location->id)) {
    throw new RuntimeException('Actor cannot adjust stock for B01');
}
auth()->setUser($actor);
$run=(string)Str::uuid();
$ref=time();
$rows=[];
$work=function() use($location,$actor,$apply,$run,$ref,&$rows) {
    $menus=RestaurantMenuItem::query()->where('location_id',$location->id)->where('is_active',true)
        ->where(fn($q)=>$q->where('show_in_pos',true)->orWhere('show_in_qr',true))
        ->orderBy('product_id')->get()->unique('product_id');
    foreach($menus as $menu){
        $id=(int)$menu->product_id;
        $p=Product::find($id);
        $query=Inventory::query()->where('location_id',$location->id)->where('product_id',$id);
        $inv=($apply?$query->lockForUpdate():$query)->first();
        $qty=(float)($inv?->quantity??0);
        $reserved=(float)($inv?->reserved_quantity??0);
        $row=['id'=>$id,'name'=>$p?->name_ar?:($p?->name??'missing'),'mode'=>$menu->inventory_mode??'auto','before'=>$qty,'available'=>(float)($inv?->available_quantity??0),'target'=>50,'after'=>$qty];
        $moves=StockMovement::query()->where('location_id',$location->id)->where('product_id',$id);
        $temp=(clone $moves)->where('balance_after',50)
            ->whereIn('reason',['manual_adjustment','stock_count_adjustment'])
            ->where(function($q) use($id){
                $q->whereIn('reference_type',['temporary_breakfast_stock','tish_temporary_sale_stock'])
                    ->orWhere(function($q) use($id){
                        $q->whereIn('idempotency_key',[
                            'tish-breakfast-opening-20261130-B01-'.$id,
                            'tish-lunch-opening-20261130-B01-'.$id,
                            'tish-juice-appetizers-20261130-B01-'.$id
                        ])->where('reason','stock_count_adjustment')
                          ->where('note','like','%مؤقت%');
                    });
            })->latest('id')->first();
        $row['temporary_movement_id']=$temp?->id;
        $reason=null;
        if(!$p || !$p->is_active || $p->is_raw_material) $reason='inactive/raw/missing';
        elseif(!$p->locationProducts()->where('location_id',$location->id)->where('is_available',true)->exists())$reason='not available at branch';
        elseif($p->tracks_batch || $p->tracks_expiry || $p->inventoryBatches()->where('location_id',$location->id)->exists())$reason='batch/expiry tracked';
        elseif($row['mode']==='recipe' || ($row['mode']!=='product' && Recipe::query()->where('product_id',$id)->approved()->active()->exists()))$reason='recipe-dependent';
        elseif($reserved>0 || (float)($inv?->damaged_quantity??0)>0 || (float)($inv?->in_transit_quantity??0)>0)$reason='reserved/damaged/in-transit stock';
        elseif(!$temp)$reason='no proven temporary stock history';
        elseif($temp && (clone $moves)->where('id','>',$temp->id)->whereColumn('balance_after','>','balance_before')->exists())$reason='positive movement after temporary setup; review';
        elseif($qty>50)$reason='above 50; no automatic reduction';
        if($reason!==null){
            $row['result']='SKIP: '.$reason;
        }elseif(abs($qty-50)<0.0005){
            $row['result']='ALREADY 50';
        }elseif(!$apply){
            $row['result']='PLAN: add '.number_format(50-$qty,3,'.','');
        }else{
            $updated=app(InventoryService::class)->setOnHandQuantity(
                locationId:(int)$location->id,productId:$id,targetQuantity:50,
                userId:(int)$actor->id,referenceType:'tish_temporary_sale_stock',
                referenceId:$ref,idempotencyKey:'tish-temp-stock-'.$run.'-'.$id,
                note:'Temporary estimated operating stock, target 50. Not physical count. Reconcile before real inventory setup.'
            );
            if(abs((float)$updated->quantity-50)>0.0005)throw new RuntimeException('Target failed for product '.$id);
            $row['after']=(float)$updated->quantity;
            $row['result']='REFILLED';
        }
        $rows[]=$row;
    }
};
if($apply)DB::transaction($work);else $work();
echo "COLA COMPONENT (read only): ".json_encode([
    'product_id'=>168,
    'name'=>Product::find(168)?->name_ar,
    'stock'=>Inventory::query()->where('location_id',$location->id)->where('product_id',168)->first()?->only(['quantity','reserved_quantity','available_quantity']),
    'recent_movements'=>StockMovement::query()->where('location_id',$location->id)->where('product_id',168)->orderByDesc('id')->limit(8)->get(['id','reason','quantity','balance_before','balance_after','reference_type','note','idempotency_key'])->map(fn($m)=>$m->toArray())->all()
],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE).PHP_EOL;
foreach($rows as $row)echo json_encode($row,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).PHP_EOL;
echo json_encode(['branch'=>'B01','mode'=>$apply?'APPLIED':'CHECK ONLY','scanned'=>count($rows),
    'results'=>array_count_values(array_map(fn($r)=>strtok($r['result'],':'),$rows)),
    'total_added'=>array_sum(array_map(fn($r)=>max(0,$r['after']-$r['before']),$rows))],JSON_UNESCAPED_UNICODE).PHP_EOL;
