<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The cashier corrects how a registered customer is reached: name, phones and
 * address. Type, branches and credit stay on the customer's own page.
 */
final class PosCustomerDetailsController extends Controller
{
    private const FIELDS = ['name', 'phone', 'secondary_phone', 'address'];

    public function show(Request $request, Customer $customer): JsonResponse
    {
        $this->authorizeCustomer($request->user(), $customer);

        return $this->reply($customer);
    }

    public function update(Request $request, Customer $customer): JsonResponse
    {
        $this->authorizeCustomer($request->user(), $customer);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => [
                'nullable', 'string', 'max:20',
                Rule::unique('customers', 'phone')
                    ->where(fn ($query) => $query->where('location_id', $customer->location_id))
                    ->ignore($customer->id),
            ],
            'secondary_phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'اكتب اسم العميل.',
            'phone.unique' => 'رقم الجوال مسجّل لعميل ثاني في نفس الفرع.',
        ]);

        DB::transaction(function () use ($request, $customer, $data): void {
            $customer->fill($data);
            $changed = array_keys($customer->getDirty());
            if ($changed === []) {
                return;
            }

            $before = array_intersect_key($customer->getOriginal(), array_flip($changed));
            $customer->save();

            ActivityLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'restaurant.pos.customer_updated',
                'module' => 'restaurant',
                'record_type' => 'customers',
                'record_id' => $customer->id,
                'old_values' => $before,
                'new_values' => $customer->only($changed),
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        });

        return $this->reply($customer);
    }

    private function authorizeCustomer(User $user, Customer $customer): void
    {
        abort_unless($customer->canBeAccessedBy($user), 403, 'لا يمكنك الوصول إلى هذا العميل.');
        abort_if(
            $customer->isCentral() && ! $user->isAdmin()
                && ! $user->can('customers.view_all') && ! $user->can('financial.global.view'),
            403,
            'هذا العميل مشترك بين الفروع، وتعديله من الإدارة فقط.'
        );
    }

    private function reply(Customer $customer): JsonResponse
    {
        return response()->json(['customer' => ['id' => $customer->id] + $customer->only(self::FIELDS)]);
    }
}
