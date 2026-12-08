#!/usr/bin/env bash
set -Eeuo pipefail
cd /home/user/htdocs/srv2185190.hstgr.cloud
MODE=${1:-preview}
case "$MODE" in preview|apply) ;; *) exit 2;; esac
export TISH_FIX_MODE="$MODE"
php artisan tinker --execute='
$mode = getenv("TISH_FIX_MODE");
\DB::transaction(function () use ($mode) {
    $targets = [1 => [194,150,0.150], 2 => [194,150,0.150], 3 => [85,90,0.090]];
    foreach ($targets as $id => [$rawId,$old,$new]) {
        $m = \App\Models\Modifier::query()->lockForUpdate()->findOrFail($id);
        $group = \App\Models\ModifierGroup::query()->lockForUpdate()->findOrFail($m->modifier_group_id);
        $rows = $m->ingredientAdjustments()->lockForUpdate()->get();
        $a = $rows->first();
        $raw = \App\Models\Product::findOrFail($rawId);
        $history = \DB::table("order_item_modifiers")->where("modifier_id",$id)->count();
        $existing = $group->modifiers()->get()->first(fn($x)=>(int)($x->configuration["tish_unit_fix_from"]??0)===$id);
        if ($existing) {
            if ($m->is_active) throw new \RuntimeException("Conflicting active source ".$id);
            echo "ALREADY VERSIONED: ".$id." -> ".$existing->id.PHP_EOL;
            continue;
        }
        if (!$m->is_active || $rows->count()!==1 || (int)$a->ingredient_product_id!==$rawId || $raw->unit!=="kg" || abs($a->stockQuantityDelta()-$old)>0.000001 || abs((float)$a->conversion_to_stock_unit-1)>0.000001 || (int)$a->unit_id!==(int)$raw->unit_id) {
            throw new \RuntimeException("Unexpected data: modifier ".$id);
        }
        echo json_encode(["id"=>$id,"name"=>$m->name_ar,"raw"=>$raw->name_ar,"old_kg"=>$old,"new_kg"=>$new,"historical_order_lines"=>$history],JSON_UNESCAPED_UNICODE).PHP_EOL;
        if ($mode!=="apply") continue;
        if ($group->modifiers()->count()>=50) throw new \RuntimeException("Group capacity reached");
        $copy=$m->replicate();
        $copy->code="TISH-".\Illuminate\Support\Str::uuid();
        $cfg=$m->configuration??[];
        $cfg["tish_unit_fix_from"]=$id;
        $cfg["tish_published"]=true;
        $copy->configuration=$cfg;
        $copy->save();
        $adj=$a->replicate();
        $adj->modifier_id=$copy->id;
        $adj->quantity_delta=$new;
        $adj->conversion_to_stock_unit=1;
        $adj->unit_snapshot="kg";
        $adj->save();
        $m->update(["is_active"=>false]);
        echo "VERSION CREATED: ".$id." -> ".$copy->id.PHP_EOL;
    }
    echo "MODE: ".$mode.PHP_EOL;
},3);
'
