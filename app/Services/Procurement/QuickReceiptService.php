<?php

namespace App\Services\Procurement;

use App\Models\ActivityLog;
use App\Models\Currency;
use App\Models\GoodsReceipt;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierProduct;
use App\Models\Unit;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\BusinessTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Goods arrived with the supplier's paper: one save makes the approved order, the
 * posted receipt, the supplier invoice and, if paid, the cash payment. Each document
 * is made by its own service, so its rules, stock and accounting stay the same.
 */
class QuickReceiptService
{
    private const SAVED = 'quick_receipt.saved';

    public function __construct(
        private readonly PurchaseOrderService $orders,
        private readonly GoodsReceiptService $receipts,
        private readonly SupplierInvoiceService $invoices,
        private readonly SupplierPaymentService $payments,
        private readonly SupplierService $suppliers,
        private readonly ProcurementNotifier $notifier,
        private readonly PurchasePriceService $prices,
    ) {
    }

    /** @param array<string, mixed> $data */
    public function receive(array $data, User $actor): GoodsReceipt
    {
        $receipt = $this->notifier->silently(fn (): GoodsReceipt => DB::transaction(
            fn (): GoodsReceipt => $this->documents($data, $actor)
        ));

        $this->notifier->send(
            type: 'goods_received',
            title: 'تم استلام مشتريات',
            message: "دخلت بضاعة السند {$receipt->receipt_number} من {$receipt->supplier->name} إلى المخزون.",
            url: route('goods-receipts.show', $receipt),
            priority: 'medium',
            locationId: $receipt->location_id,
            permissions: ['goods_receipts.view', 'purchase_orders.view', 'inventory.view'],
            extra: ['reference_type' => 'goods_receipts', 'reference_id' => $receipt->id],
        );
        $this->prices->announce($receipt);

        return $receipt;
    }

    /** @param array<string, mixed> $data */
    private function documents(array $data, User $actor): GoodsReceipt
    {
        // Held until the end, so the same paper cannot be saved twice at once.
        DB::table('locations')->where('id', $data['location_id'])->lockForUpdate()->first();

        if (ActivityLog::query()->where('user_id', $actor->id)->where('action', self::SAVED)
            ->where('created_at', '>=', now()->subDays(2))->get()
            ->contains(fn (ActivityLog $log): bool => ($log->metadata['token'] ?? null) === $data['token'])) {
            throw ValidationException::withMessages(['items' => 'تم حفظ هذه البضاعة سابقاً.']);
        }

        $currency = Currency::query()->where('is_base', true)->where('is_active', true)->firstOrFail();
        $supplier = isset($data['supplier_id'])
            ? Supplier::query()->findOrFail($data['supplier_id'])
            : $this->suppliers->create([
                'name' => $data['new_supplier_name'], 'phone' => $data['new_supplier_phone'] ?? null,
                'currency_id' => $currency->id,
            ], $actor);
        $today = BusinessTime::today();

        foreach ($data['items'] as $index => $row) {
            $this->link($supplier, $row, $currency, $index);
        }

        $order = $this->orders->create([
            'supplier_id' => $supplier->id, 'location_id' => $data['location_id'], 'currency_id' => $currency->id,
            'order_date' => $today, 'notes' => $data['note'] ?? null,
            'items' => array_map(fn (array $row): array => [
                'product_id' => $row['product_id'], 'ordered_quantity' => $row['quantity'], 'unit_price' => $row['unit_price'],
            ], $data['items']),
        ], $actor);
        $order = $this->orders->approve($this->orders->submit($order, $actor), $actor);

        $rows = collect($data['items'])->keyBy('product_id');
        $tracked = Product::query()->whereIn('id', $rows->keys())->pluck('tracks_batch', 'id');
        $receipt = $this->receipts->create([
            'purchase_order_id' => $order->id,
            'notes' => $data['note'] ?? null,
            'items' => $order->items()->get()->map(fn ($item): array => [
                'purchase_order_item_id' => $item->id,
                'received_quantity' => $item->ordered_quantity, 'accepted_quantity' => $item->ordered_quantity,
                'unit_cost' => $item->unit_price,
                'batch_number' => $tracked[$item->product_id] ? "{$order->purchase_order_number}-{$item->product_id}" : null,
                'expiry_date' => $rows[$item->product_id]['expiry_date'] ?? null,
            ])->all(),
        ], $actor);
        $receipt = $this->receipts->post($receipt, $actor);

        $invoice = $this->invoices->create([
            'invoice_number' => $this->invoiceNumber($data['invoice_number'] ?? null, $receipt),
            'supplier_id' => $supplier->id, 'goods_receipt_id' => $receipt->id,
            'location_id' => $receipt->location_id, 'currency_id' => $currency->id, 'invoice_date' => $today,
        ], $actor);

        if ($data['paid_cash'] ?? false) {
            $cash = PaymentMethod::query()->active()->where('type', 'cash')->first()
                ?? throw ValidationException::withMessages(['paid_cash' => 'لا توجد طريقة دفع نقدية مفعّلة.']);
            $this->payments->record([
                'supplier_id' => $supplier->id, 'supplier_invoice_id' => $invoice->id,
                'location_id' => $receipt->location_id, 'currency_id' => $currency->id,
                'amount' => $invoice->grand_total, 'payment_date' => $today, 'payment_method_id' => $cash->id,
            ], $actor);
        }

        ActivityLogger::log($actor->id, self::SAVED, 'procurement', 'goods_receipts', $receipt->id, null,
            ['items' => count($data['items']), 'paid_cash' => (bool) ($data['paid_cash'] ?? false)], ['token' => $data['token']]);

        return $receipt;
    }

    /**
     * A first purchase from a supplier links the material to them; a known link keeps its unit
     * unless the paper says another: loose («base»), or in the package it is counted in («pack»).
     */
    private function link(Supplier $supplier, array $row, Currency $currency, int $index): void
    {
        $unit = $row['unit'] ?? null;
        $pack = $unit === 'pack' ? Product::query()->findOrFail($row['product_id'])->pack() : null;

        $link = SupplierProduct::query()->firstOrCreate(
            ['supplier_id' => $supplier->id, 'product_id' => $row['product_id']],
            ['purchase_price' => $row['unit_price'], 'currency_id' => $currency->id, 'minimum_order_quantity' => 1,
                'conversion_factor' => 1, 'is_active' => true],
        );

        if ((int) $link->currency_id !== $currency->id) {
            throw ValidationException::withMessages([
                "items.{$index}.product_id" => 'هذه المادة مسعّرة لدى المورد بعملة أخرى. سجّلها من أوامر الشراء.',
            ]);
        }
        $known = (float) ($link->conversion_factor ?: 1);
        $factor = $unit === 'base' ? 1.0 : ($pack['size'] ?? $known);
        // Somebody changed the package after this page was opened: three cartons would mean another quantity.
        if (($unit === 'pack' && ! $pack) || abs((float) ($row['factor'] ?? $factor) - $factor) > 0.0000005) {
            throw ValidationException::withMessages([
                "items.{$index}.unit" => 'تغيّرت عبوة هذه المادة بعد فتح الصفحة. حدّثها وتأكد من الكمية.',
            ]);
        }
        if (abs($known - $factor) > 0.0000005) {
            $link->fill(['conversion_factor' => $factor, 'purchase_unit_id' => null]);
        }
        if ($pack && ! $link->purchase_unit_id) {
            // The papers of this purchase name the package, not the piece.
            $link->purchase_unit_id = Unit::query()->firstOrCreate(['code' => $pack['code']], [
                'name' => ucfirst($pack['code']), 'name_ar' => $pack['name'], 'symbol' => $pack['name'], 'allow_decimal' => false, 'is_active' => true,
            ])->id;
        }
        $link->fill(['is_active' => true])->save();
    }

    private function invoiceNumber(?string $number, GoodsReceipt $receipt): string
    {
        $number = trim((string) $number) ?: $receipt->receipt_number;

        if (SupplierInvoice::query()->where('invoice_number', $number)->exists()) {
            throw ValidationException::withMessages(['invoice_number' => 'رقم الفاتورة مسجّل سابقاً.']);
        }

        return $number;
    }
}
