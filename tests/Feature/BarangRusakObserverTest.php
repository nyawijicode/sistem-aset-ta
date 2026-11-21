<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetIn;
use App\Models\AssetOut;
use App\Models\AssetSerialNumber;
use App\Models\BarangRusak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarangRusakObserverTest extends TestCase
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

    private function makeAsset(int $qty = 10, bool $hasSerialNumber = false): Asset
    {
        return Asset::create([
            'code'               => 'AST-001',
            'name'               => 'Printer',
            'unit'               => 'unit',
            'qty'                => $qty,
            'has_serial_number'  => $hasSerialNumber,
        ]);
    }

    public function test_asset_qty_decrements_when_barang_rusak_created(): void
    {
        $user  = $this->makeUser();
        $asset = $this->makeAsset(qty: 10);

        BarangRusak::create([
            'asset_id'   => $asset->id,
            'qty'        => 2,
            'date'       => now(),
            'created_by' => $user->id,
        ]);

        $this->assertSame(8, $asset->fresh()->qty);
    }

    public function test_asset_qty_adjusts_by_delta_when_barang_rusak_updated(): void
    {
        $user        = $this->makeUser();
        $asset       = $this->makeAsset(qty: 10);
        $barangRusak = BarangRusak::create([
            'asset_id'   => $asset->id,
            'qty'        => 1,
            'date'       => now(),
            'created_by' => $user->id,
        ]);

        $barangRusak->update(['qty' => 4]);

        $this->assertSame(6, $asset->fresh()->qty);
    }

    public function test_asset_qty_restores_when_barang_rusak_deleted(): void
    {
        $user        = $this->makeUser();
        $asset       = $this->makeAsset(qty: 10);
        $barangRusak = BarangRusak::create([
            'asset_id'   => $asset->id,
            'qty'        => 3,
            'date'       => now(),
            'created_by' => $user->id,
        ]);

        $barangRusak->delete();

        $this->assertSame(10, $asset->fresh()->qty);
    }

    public function test_serial_number_status_reverts_to_in_when_barang_rusak_deleted(): void
    {
        $user   = $this->makeUser();
        $asset  = $this->makeAsset(qty: 1, hasSerialNumber: true);
        $assetIn = AssetIn::create([
            'asset_id'   => $asset->id,
            'qty'        => 1,
            'date'       => now(),
            'created_by' => $user->id,
        ]);
        $barangRusak = BarangRusak::create([
            'asset_id'   => $asset->id,
            'qty'        => 1,
            'date'       => now(),
            'created_by' => $user->id,
        ]);

        $sn = AssetSerialNumber::create([
            'asset_id'        => $asset->id,
            'asset_in_id'     => $assetIn->id,
            'barang_rusak_id' => $barangRusak->id,
            'serial_number'   => 'SN-RUSAK-001',
            'status'          => 'rusak',
        ]);

        $barangRusak->delete();

        $sn->refresh();
        $this->assertSame('in', $sn->status);
        $this->assertNull($sn->barang_rusak_id);
    }

    public function test_stock_flow_masuk_keluar_rusak_produces_expected_stock(): void
    {
        $user  = $this->makeUser();
        $asset = $this->makeAsset(qty: 0);

        AssetIn::create([
            'asset_id'   => $asset->id,
            'qty'        => 5,
            'date'       => now(),
            'created_by' => $user->id,
        ]);
        AssetOut::create([
            'asset_id'   => $asset->id,
            'qty'        => 3,
            'date'       => now(),
            'created_by' => $user->id,
        ]);
        BarangRusak::create([
            'asset_id'   => $asset->id,
            'qty'        => 2,
            'date'       => now(),
            'created_by' => $user->id,
        ]);

        $this->assertSame(0, $asset->fresh()->qty);
    }
}
