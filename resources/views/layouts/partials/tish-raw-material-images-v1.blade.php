@if(auth()->user() && (request()->routeIs('products.index','inventory.*','stock-counts.*') || request()->is('inventory*','stock-counts*')))
    @if(request()->routeIs('products.index','inventory.index') && auth()->user()->isAdmin() && auth()->user()->can('products.view') && auth()->user()->can('products.update'))
        <div style="display:flex;justify-content:flex-end;margin:0 0 12px"><a class="btn btn-outline" href="{{ route('products.raw-images.index') }}">مكتبة صور المواد الخام</a></div>
    @endif
    @if(!request()->routeIs('products.index'))
        @php
            // Match only unique exact catalog names, and only for images the viewer's location may access.
            $rawThumbQuery=\App\Models\Product::query()->where('is_raw_material',true);
            if(!auth()->user()->isAdmin()){
                $rawThumbLocation=auth()->user()->primaryLocation()?->id;
                $rawThumbQuery->where(function($q)use($rawThumbLocation){
                    $q->whereHas('inventories',fn($i)=>$i->where('location_id',$rawThumbLocation))
                      ->orWhereHas('locationProducts',fn($i)=>$i->where('location_id',$rawThumbLocation));
                });
            }
            $rawThumbItems=$rawThumbQuery->get(['id','name','name_ar','image'])->map(fn($p)=>[
                'id'=>(int)$p->id,'names'=>array_values(array_unique(array_filter([$p->name_ar,$p->name]))),
                'url'=>\App\Support\PublicImageUrl::url($p->image),
            ])->values();
        @endphp
        <script type="application/json" id="tish-raw-thumbs-data">@json($rawThumbItems, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)</script>
        <style>.tish-raw-thumb{width:38px;height:38px;display:inline-block;vertical-align:middle;object-fit:contain;background:#f4f5f6;border:1px solid var(--border,#e0e3e8);border-radius:7px;margin-inline-end:8px;flex:0 0 38px}.tish-raw-thumb[hidden]{display:none!important}</style>
        <script defer src="{{ asset('assets/js/admin/tish-raw-material-thumbs-v1.js') }}?v=1"></script>
    @endif
@endif
