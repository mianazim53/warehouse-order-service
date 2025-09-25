<?php

namespace App\Exception;

use RuntimeException;

class StockUnavailableException extends RuntimeException
{
    public function __construct(string $sku)
    {
        parent::__construct("Insufficient stock for SKU: {$sku}");
    }
}
