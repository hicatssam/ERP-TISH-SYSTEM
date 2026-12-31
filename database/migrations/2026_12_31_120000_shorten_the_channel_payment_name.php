<?php

use App\Models\PaymentMethod;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Shown on the cashier's paid invoices and printed on the customer's.
    private const NAMES = [
        ['name' => 'Sales channel', 'name_ar' => 'قبضتها قناة البيع'],
        ['name' => 'Paid in app', 'name_ar' => 'مدفوع بالتطبيق'],
    ];

    public function up(): void
    {
        $this->rename(...self::NAMES);
    }

    public function down(): void
    {
        $this->rename(...array_reverse(self::NAMES));
    }

    private function rename(array $from, array $to): void
    {
        DB::table('payment_methods')->where('code', PaymentMethod::SALES_CHANNEL)->where($from)
            ->update($to + ['updated_at' => now()]);
    }
};
