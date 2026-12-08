#!/usr/bin/env bash
set -Eeuo pipefail
cd /home/user/htdocs/srv2185190.hstgr.cloud
MODE="MODE_PLACEHOLDER"
export TISH_FIX_MODE="$MODE"
case "$MODE" in preview|apply) ;; *) exit 2;; esac
php artisan tinker --execute='
try {
\DB::transaction(function () {
    $targets = [1=>[194,150,0.150,true],2=>[194,150,0.150,true],3=>[85,90,0.090,false]];
    $rows = [];
    foreach ($targets as $id=>[$rawId,$old,$new,$active]) {
        $m=\App\Models\Modifier::query()->lockForUpdate()->findOrFail($id);
        $a=$m->ingredientAdjustments()->lockForUpdate()->get();
        $raw=\App\Models\Product::query()->findOrFail($rawId);
        if ($a->count()!==1 || (bool)$m->is_active!==$active || $raw->unit!=="kg") throw new \RuntimeException("Unexpected modifier state ".$id);
        $a=$a->first();
        if ((int)$a->ingredient_product_id!==$rawId || (int)$a->unit_id!==(int)$raw->unit_id || abs((float)$a->conversion_to_stock_unit-1)>0.000001) throw new \RuntimeException("Unexpected unit ".$id);
        if (abs((float)$a->quantity_delta-$new)<0.000001) { echo "ALREADY FIXED ".$id.PHP_EOL; continue; }
        if (abs((float)$a->quantity_delta-$old)>0.000001) throw new \RuntimeException("Unexpected quantity ".$id);
        if (\DB::table("order_item_modifiers")->where("modifier_id",$id)->exists()) throw new \RuntimeException("Historical order references found: ".$id);
        $rows[]=[$a,$new];
        echo json_encode(["id"=>$id,"old_kg"=>$old,"new_kg"=>$new,"active"=>$active],JSON_UNESCAPED_UNICODE).PHP_EOL;
    }
    if (getenv("TISH_FIX_MODE")==="apply") foreach ($rows as [$a,$new]) { $a->update(["quantity_delta"=>$new]); }
},3);
echo "SUCCESS: ".getenv("TISH_FIX_MODE").PHP_EOL;
} catch (\Throwable $e) { fwrite(STDERR,"ABORT: ".$e->getMessage().PHP_EOL); exit(1); }
'
