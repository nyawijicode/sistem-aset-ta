<?php

namespace App\Observers;

use App\Models\StockOpnameItem;

class StockOpnameItemObserver
{
    public function saving(StockOpnameItem $item): void
    {
        $item->selisih = $item->stok_fisik - $item->stok_sistem;
    }
}
