<?php

namespace App\Services\Inventory;

use RuntimeException;

/** Balances moved between reading the page and saving it; the person must look again. */
class StockEntryChanged extends RuntimeException
{
    /** @param list<array{product_id:int, quantity:float, pending:float}> $changed */
    public function __construct(public readonly array $changed)
    {
        parent::__construct('تغيّر رصيد بعض المواد أثناء الإدخال.');
    }
}
