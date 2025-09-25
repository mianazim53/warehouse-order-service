<?php

namespace App\Service;

class InventoryService
{
    private array $stock = [
        'sku123' => 10,
        'skuABC' => 5,
        'skuXYZ' => 0, // out of stock example
    ];

    public function checkStock(string $sku, int $qty): bool
    {
        return isset($this->stock[$sku]) && $this->stock[$sku] >= $qty;
    }

    public function reserveStock(string $sku, int $qty): void
    {
        if ($this->checkStock($sku, $qty)) {
            $this->stock[$sku] -= $qty;
        }
    }
}
