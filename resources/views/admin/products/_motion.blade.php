{{-- The short moving picture shown in the round disc of the dish page in the menu. --}}
@php
    use App\Support\DishMotion;

    $motionPath = $editing ? $product->motion : null;
    $motionReady = collect(DishMotion::choices())->mapWithKeys(fn ($name, $key) => [$key => DishMotion::address(DishMotion::readyPath($key))]);
    $motionKey = old('motion_choice', match (true) {
        ! $motionPath => '',
        DishMotion::isReady($motionPath) => basename($motionPath, '.mp4'),
        default => 'current',
    });
@endphp
<div class="form-group product-motion" data-product-motion>
    <style>
        .product-motion__row{display:flex;gap:1rem;align-items:center;flex-wrap:wrap}
        .product-motion__disc{flex:none;width:132px;height:132px;border-radius:50%;overflow:hidden;background:#9b0a10;color:#fff3da;display:grid;place-items:center;text-align:center;font-size:.8rem;padding:0}
        .product-motion__disc video,.product-motion__disc img{width:100%;height:100%;object-fit:cover;display:block}
        .product-motion__fields{flex:1 1 220px;min-width:0;display:grid;gap:.6rem}
    </style>
    <label class="form-label" for="motion_choice">الصورة المتحركة في المنيو</label>
    <div class="product-motion__row">
        <div class="product-motion__disc" data-motion-disc aria-live="polite">بدون حركة</div>
        <div class="product-motion__fields">
            <select id="motion_choice" name="motion_choice" class="form-select" data-motion-choice>
                <option value="">بدون حركة (الصورة الثابتة فقط)</option>
                @if($motionPath && ! DishMotion::isReady($motionPath))
                    <option value="current" data-src="{{ DishMotion::address($motionPath) }}" @selected($motionKey === 'current')>الحركة المرفوعة لهذا المنتج</option>
                @endif
                <optgroup label="حركات جاهزة">
                    @foreach(DishMotion::choices() as $key => $name)
                        <option value="{{ $key }}" data-src="{{ $motionReady[$key] }}" @selected($motionKey === $key)>{{ $name }}</option>
                    @endforeach
                </optgroup>
            </select>
            <input type="file" name="motion_file" class="form-input" data-motion-file aria-label="رفع صورة متحركة"
                   aria-describedby="motion-help motion-error" accept="image/gif,video/mp4,video/quicktime,video/webm">
            <label style="display:flex;gap:.5rem;align-items:center">
                <input type="hidden" name="motion_enabled" value="0">
                <input type="checkbox" name="motion_enabled" value="1" @checked(old('motion_enabled', $editing ? (int) ($product->motion_enabled ?? true) : 1))>
                تشغيل الحركة للزبون
            </label>
        </div>
    </div>
    <small id="motion-help" class="product-form-help">اختر حركة جاهزة، أو ارفع ملف GIF أو فيديو حتى 40MB. يخففه النظام ويعرضه داخل الدائرة عند فتح الصنف، وتبقى الصورة الثابتة كما هي.</small>
    <div id="motion-error" data-motion-error role="alert" style="color:#b42318;margin-top:.5rem"
         @if(! $errors->hasAny(['motion_file', 'motion_choice'])) hidden @endif>{{ $errors->first('motion_file') ?: $errors->first('motion_choice') }}</div>
</div>
