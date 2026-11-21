<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetIn;
use App\Models\AssetOut;
use App\Models\AssetSerialNumber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetOutObserverTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        return User::create([
            'name'     => 'Admin',
            'email'    => 'admin@test.com',
            'password' => bcrypt('password'),
            'role'     => 'admin',
        ]);
    }

    private function makeAsset(int $qty = 10): Asset
    {
        return Asset::create([
            'code'  => 'AST-001',
            'name'  => 'Printer',
            'unit'  => 'unit',
            'qty'   => $qty,
        ]);
    }

    public function test_asset_qty_decrements_when_asset_out_created(): void
    {
        $user   = $this->makeUser();
        $asset  = $this->makeAsset(qty: 10);

        AssetOut::create([
            'asset_id'   => $asset->id,
            'qty'        => 3,
            'date'       => now(),
            'created_by' => $user->id,
        ]);

        $this->assertSame(7, $asset->fresh()->qty);
    }

    public function test_asset_qty_adjusts_by_delta_when_asset_out_updated(): void
    {
        $user     = $this->makeUser();
        $asset    = $this->makeAsset(qty: 10);
        $assetOut = AssetOut::create([
            'asset_id'   => $asset->id,
            'qty'        => 2,
            'date'       => now(),
            'created_by' => $user->id,
        ]);

        // qty was 2, now updating to 5 — delta = +3, stock should drop by 3 more
        $assetOut->update(['qty' => 5]);

        $this->assertSame(5, $asset->fresh()->qty);
    }

    public function test_asset_qty_restores_when_asset_out_deleted(): void
    {
        $user     = $this->makeUser();
        $asset    = $this->makeAsset(qty: 10);
        $assetOut = AssetOut::create([
            'asset_id'   => $asset->id,
            'qty'        => 4,
            'date'       => now(),
            'created_by' => $user->id,
        ]);

        $assetOut->delete();

        $this->assertSame(10, $asset->fresh()->qty);
    }

    public function test_serial_number_status_reverts_to_in_when_asset_out_deleted(): void
    {
        $user     = $this->makeUser();
        $asset    = $this->makeAsset(qty: 5);
        $assetIn  = AssetIn::create([
            'asset_id'   => $asset->id,
            'qty'        => 1,
            'date'       => now(),
            'created_by' => $user->id,
        ]);
        $assetOut = AssetOut::create([
            'asset_id'   => $asset->id,
            'qty'        => 1,
            'date'       => now(),
            'created_by' => $user->id,
        ]);

        $sn = AssetSerialNumber::create([
            'asset_id'      => $asset->id,
            'asset_in_id'   => $assetIn->id,
            'asset_out_id'  => $assetOut->id,
            'serial_number' => 'SN-ABC-999',
            'status'        => 'out',
        ]);

        $assetOut->delete();

        $sn->refresh();
        $this->assertSame('in', $sn->status);
        $this->assertNull($sn->asset_out_id);
    }
}
