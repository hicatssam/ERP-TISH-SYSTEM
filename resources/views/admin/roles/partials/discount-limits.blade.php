{{-- How far each role may discount without a manager. --}}
@php
    $discountDefaults = \App\Support\PosManagerDiscountGuard::defaults();
    $discountLimits = \App\Support\PosManagerDiscountGuard::roleLimits();
    $discountRoles = $roles->reject(fn ($role) => in_array(strtolower($role->name), ['admin', 'super-admin'], true))
        ->filter(fn ($role) => isset($discountLimits[$role->id]) || $role->permissions->pluck('name')
            ->intersect(['restaurant_pos.use', 'restaurant_pos.discount.percentage', 'restaurant_pos.discount.fixed', 'restaurant_pos.discount.approve', 'orders.create'])->isNotEmpty());
@endphp
@if($discountRoles->isNotEmpty())
<form method="POST" action="{{ route('roles.discount-limits') }}" class="rd-card" id="discountLimits">
    @csrf
    <h2>حد الخصم لكل دور</h2>
    <p>أكبر خصم يستطيع الموظف منحه دون الرجوع إلى المدير. إذا تركت الخانتين فارغتين، يُطبَّق الحد العام: {{ $discountDefaults['percentage'] }}% أو {{ $discountDefaults['fixed'] }} ₪.</p>
    @if($errors->has('limits') || $errors->has('limits.*'))<p class="rd-error" role="alert">{{ $errors->first('limits') ?: $errors->first('limits.*') }}</p>@endif
    @foreach($discountRoles as $role)
        @php($name = $roleLabels[$role->name] ?? $role->name)
        <div class="rd-row">
            <strong>{{ $name }}</strong>
            @if($role->name === 'Branch Manager')
                <span class="rd-free">بدون حد</span>
            @elseif($role->permissions->contains('name', 'restaurant_pos.discount.approve'))
                <span class="rd-free">بدون حد، لأن صلاحية «اعتماد الخصم» مفعّلة لهذا الدور. <a href="{{ route('roles.edit', $role) }}">ألغِها من هنا</a> ليُطبَّق عليه حد.</span>
            @else
                @php($hasLimitBoxes = true)
                <label>نسبة % <input type="number" inputmode="decimal" name="limits[{{ $role->id }}][percentage]" min="0" max="100" step="0.01" placeholder="{{ $discountDefaults['percentage'] }}"
                    value="{{ old("limits.{$role->id}.percentage", $discountLimits[$role->id]['percentage'] ?? '') }}" aria-label="{{ $name }}: أعلى نسبة خصم"></label>
                <label>ثابت ₪ <input type="number" inputmode="decimal" name="limits[{{ $role->id }}][fixed]" min="0" max="100000" step="0.01" placeholder="{{ $discountDefaults['fixed'] }}"
                    value="{{ old("limits.{$role->id}.fixed", $discountLimits[$role->id]['fixed'] ?? '') }}" aria-label="{{ $name }}: أعلى خصم ثابت"></label>
            @endif
        </div>
    @endforeach
    @isset($hasLimitBoxes)<button class="btn btn-gold">حفظ حدود الخصم</button>@endisset
</form>
<style>
.rd-card{margin-top:18px;padding:18px 20px;border:1px solid var(--border);border-radius:14px;background:var(--surface)}
.rd-card h2{margin:0 0 4px;font-size:1.1rem}
.rd-card p{margin:0 0 10px;color:var(--text-muted);font-size:.88rem;line-height:1.7}
.rd-card .rd-error{color:#b42318}
.rd-row{display:grid;grid-template-columns:minmax(0,1fr) auto auto;align-items:center;gap:8px 18px;min-height:54px;padding:5px 0;border-bottom:1px solid var(--border)}
.rd-row label{display:flex;align-items:center;gap:8px;font-size:.88rem;white-space:nowrap}
.rd-row input{width:110px;min-height:42px;padding:4px 10px;border:1px solid var(--border);border-radius:8px;background:transparent;color:inherit;font:inherit}
.rd-free{grid-column:2/-1;color:var(--text-muted);font-size:.88rem}
.rd-free a{text-decoration:underline}
.rd-card button{margin-top:14px}
@media(max-width:620px){.rd-row{grid-template-columns:repeat(2,minmax(0,1fr))}.rd-row strong,.rd-free{grid-column:1/-1}.rd-row input{flex:1;width:100%;min-width:0}}
</style>
@endif
