<?php

namespace App\Observers;

use App\Models\AssetIn;
use Illuminate\Validation\ValidationException;

class AssetInObserver
{
    public function created(AssetIn $assetIn): void
    {
        $assetIn->asset()->increment('qty', $assetIn->qty);
    }

    public function updated(AssetIn $assetIn): void
    {
        if ($assetIn->wasChanged('qty')) {
            $delta = $assetIn->qty - $assetIn->getOriginal('qty');
            $assetIn->asset()->increment('qty', $delta);
        }
    }

    public function deleting(AssetIn $assetIn): void
    {
        // Block deletion if any SN from this record is no longer available.
        if ($assetIn->serialNumbers()->where('status', '!=', 'in')->exists()) {
            throw ValidationException::withMessages([
                'record' => 'Tidak bisa dihapus, sebagian Serial Number pada transaksi ini sudah tercatat keluar atau rusak.',
            ]);
        }

        $assetIn->asset()->decrement('qty', $assetIn->qty);
        $assetIn->serialNumbers()->delete();
    }
}
