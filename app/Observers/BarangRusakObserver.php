<?php

namespace App\Observers;

use App\Models\BarangRusak;

class BarangRusakObserver
{
    public function created(BarangRusak $barangRusak): void
    {
        $barangRusak->asset()->decrement('qty', $barangRusak->qty);
    }

    public function updated(BarangRusak $barangRusak): void
    {
        if ($barangRusak->wasChanged('qty')) {
            $delta = $barangRusak->qty - $barangRusak->getOriginal('qty');
            // A higher damaged qty means less usable stock; a lower qty returns stock.
            $barangRusak->asset()->decrement('qty', $delta);
        }
    }

    public function deleting(BarangRusak $barangRusak): void
    {
        $barangRusak->asset()->increment('qty', $barangRusak->qty);
        $barangRusak->serialNumbers()->update([
            'status'          => 'in',
            'barang_rusak_id' => null,
        ]);
    }
}
