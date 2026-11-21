<?php

namespace App\Observers;

use App\Models\AssetOut;

class AssetOutObserver
{
    public function created(AssetOut $assetOut): void
    {
        $assetOut->asset()->decrement('qty', $assetOut->qty);
    }

    public function updated(AssetOut $assetOut): void
    {
        if ($assetOut->wasChanged('qty')) {
            $delta = $assetOut->qty - $assetOut->getOriginal('qty');
            // A higher qty-out means less stock; a lower qty-out returns stock.
            $assetOut->asset()->decrement('qty', $delta);
        }
    }

    public function deleting(AssetOut $assetOut): void
    {
        $assetOut->asset()->increment('qty', $assetOut->qty);
        $assetOut->serialNumbers()->update([
            'status'       => 'in',
            'asset_out_id' => null,
        ]);
    }
}
