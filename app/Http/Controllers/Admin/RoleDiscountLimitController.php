<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\PosManagerDiscountGuard;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

/** The discount limits table on the roles page. */
final class RoleDiscountLimitController extends Controller
{
    public function __invoke(Request $request)
    {
        $rows = $request->validate([
            'limits' => ['required', 'array'],
            'limits.*.percentage' => ['nullable', 'required_with:limits.*.fixed', 'numeric', 'min:0', 'max:100'],
            'limits.*.fixed' => ['nullable', 'required_with:limits.*.percentage', 'numeric', 'min:0', 'max:100000'],
        ], [
            'limits.*.*.required_with' => 'اكتب النسبة والمبلغ الثابت معًا، أو اترك الخانتين فارغتين.',
            'limits.*.*.numeric' => 'اكتب رقمًا صحيحًا.', 'limits.*.*.min' => 'لا يمكن أن يكون الحد أقل من صفر.',
            'limits.*.percentage.max' => 'لا يمكن أن تزيد النسبة على 100%.', 'limits.*.fixed.max' => 'المبلغ كبير جدًا.',
        ])['limits'];

        $actor = $request->user();
        $before = PosManagerDiscountGuard::roleLimits();
        $limits = $before;
        $known = Role::query()->where('guard_name', 'web')->whereKey(array_keys($rows))->pluck('id')->map(fn ($id): int => (int) $id)->all();
        abort_unless(count($known) === count($rows), 422);
        foreach ($rows as $role => $row) {
            if (($row['percentage'] ?? null) === null) {
                unset($limits[(int) $role]);
            } else {
                $limits[(int) $role] = ['percentage' => round((float) $row['percentage'], 2), 'fixed' => round((float) $row['fixed'], 2)];
            }
        }

        // Like permissions: nobody hands out more than they have themselves.
        if (! PosManagerDiscountGuard::isManager($actor)) {
            $own = PosManagerDiscountGuard::limitsFor($actor);
            foreach ($known as $role) {
                $now = $limits[$role] ?? PosManagerDiscountGuard::defaults();
                abort_if($now != ($before[$role] ?? PosManagerDiscountGuard::defaults())
                    && ($now['percentage'] > $own['percentage'] || $now['fixed'] > $own['fixed']), 403, 'لا يمكنك منح حد خصم أعلى من حدك.');
            }
        }

        if ($limits != $before) {
            PosManagerDiscountGuard::saveRoleLimits($limits);
            ActivityLog::query()->create([
                'user_id' => $actor->id, 'action' => 'roles.discount_limits_updated', 'module' => 'roles', 'record_type' => 'roles',
                'old_values' => $before, 'new_values' => $limits, 'ip_address' => $request->ip(), 'created_at' => now(),
            ]);
        }

        return redirect()->route('roles.index')->with('success', 'تم حفظ حدود الخصم، وتُطبَّق من العملية التالية. يحدّث الكاشير صفحته ليظهر له الحد الجديد.');
    }
}
