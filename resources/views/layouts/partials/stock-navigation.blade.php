{{-- The stock menu: one link for each job. Older records open from the movements page. --}}
@php
    $stockUser = auth()->user();
    $stockCan = fn (string ...$names): bool => $stockUser->canAny($names);
    $stockSees = $stockCan('inventory.view');
    $stockCounts = $stockCan('inventory.count');
    // Branch-to-branch pages need a second branch.
    $stockBranches = $stockCan('stock_requests.view', 'stock_requests.create', 'stock_requests.review', 'stock_transfers.view', 'stock_transfers.dispatch', 'stock_transfers.receive')
        && \App\Models\Location::query()->branches()->active()->count() > 1;
    // Expiry dates matter once some material is followed by its dates.
    $stockExpiryDaily = $stockCan('inventory.view', 'inventory.expiry-alerts.view') && \Illuminate\Support\Facades\Route::has('inventory.expiry.index')
        && \App\Models\Product::query()->where('tracks_expiry', true)->exists();

    // [route, label, shown, routes that light it, icon]
    $stockLinks = array_filter([
        ['inventory.index', 'المخزون الحالي', $stockSees, ['inventory.index', 'inventory.item*', 'inventory.show', ...($stockExpiryDaily ? [] : ['inventory.expiry.*'])], '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>'],
        ['inventory.shopping', 'قائمة الشراء', $stockSees, ['inventory.shopping'], '<circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/><path d="M2 3h3l2.7 12.4a1 1 0 0 0 1 .8h8.9a1 1 0 0 0 1-.8L21 7H6"/>'],
        ['procurement.receive', 'استلام بضاعة', $stockSees && \App\Http\Controllers\Procurement\QuickReceiptController::allows($stockUser), ['procurement.receive'], '<path d="M12 3v11"/><path d="m7 10 5 5 5-5"/><path d="M4 16v4h16v-4"/>'],
        ['inventory.entry', 'إدخال وجرد المخزون', $stockCounts, ['inventory.entry'], '<polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>'],
        ['inventory.menu', 'خصم المنيو من المخزون', \App\Http\Controllers\Inventory\MenuDeductionController::allows($stockUser), ['inventory.menu'], '<path d="M4 19V5a2 2 0 0 1 2-2h13v14H6a2 2 0 0 0-2 2 2 2 0 0 0 2 2h13"/><path d="M9 8h6M9 12h4"/>'],
        ['inventory.movements', 'حركات المخزون', $stockSees, ['inventory.movements', 'inventory.opening-stock.*', 'stock-counts.*'], '<polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/>'],
        ['inventory.expiry.index', 'صلاحية المخزون', $stockExpiryDaily, ['inventory.expiry.*'], '<path d="M12 8v4l3 2"/><circle cx="12" cy="12" r="9"/>'],
        ['stock-requests.index', 'طلبات بين الفروع', $stockBranches && $stockCan('stock_requests.view', 'stock_requests.create', 'stock_requests.review'), ['stock-requests.*'], '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M12 18v-6M9 15h6"/>'],
        ['stock-transfers.index', 'تحويلات بين الفروع', $stockBranches && $stockCan('stock_transfers.view', 'stock_transfers.dispatch', 'stock_transfers.receive'), ['stock-transfers.*'], '<rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>'],
    ], fn (array $link): bool => $link[2]);
@endphp
@if($stockLinks)
<div class="nav-section">
    <div class="nav-section-title">المخزون</div>
    @foreach($stockLinks as [$stockRoute, $stockLabel, , $stockLit, $stockIcon])
        <a href="{{ route($stockRoute) }}" class="nav-item {{ request()->routeIs(...$stockLit) ? 'active' : '' }}">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">{!! $stockIcon !!}</svg>
            <span>{{ $stockLabel }}</span>
        </a>
    @endforeach
</div>
@endif
