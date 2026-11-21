<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetIn;
use App\Models\AssetSerialNumber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AssetInObserverTest extends TestCase
{
    use RefreshDatabase;

    private function makeAsset(int $qty = 0, bool $hasSn = false): Asset
    {
        return Asset::create([
            'code'              => 'AST-001',
            'name'              => 'Laptop',
            'unit'              => 'unit',
            'qty'               => $qty,
            'has_serial_number' => $hasSn,
        ]);
    }

    private function makeUser(): User
    {
        return User::create([
            'name'     => 'Admin',
            'email'    => 'admin@test.com',
            'password' => bcrypt('password'),
            'role'     => 'admin',
        ]);
    }

    public function test_asset_qty_increments_when_asset_in_created(): void
    {
        $user  = $this->makeUser();
        $asset = $this->makeAsset(qty: 5);

        AssetIn::create([
            'asset_id'   => $asset->id,
            'qty'        => 3,
            'date'       => now(),
            'created_by' => $user->id,
        ]);

        $this->assertSame(8, $asset->fresh()->qty);
    }

    public function test_asset_qty_adjusts_by_delta_when_asset_in_updated(): void
    {
        $user     = $this->makeUser();
        $asset    = $this->makeAsset(qty: 10);
        $assetIn  = AssetIn::create([
            'asset_id'   => $asset->id,
            'qty'        => 4,
            'date'       => now(),
            'created_by' => $user->id,
        ]);

        // qty was 4, now updating to 6 — delta = +2
        $assetIn->update(['qty' => 6]);

        $this->assertSame(16, $asset->fresh()->qty);
    }

    public function test_asset_qty_decrements_when_asset_in_deleted(): void
    {
        $user    = $this->makeUser();
        $asset   = $this->makeAsset(qty: 0);
        $assetIn = AssetIn::create([
            'asset_id'   => $asset->id,
            'qty'        => 4,
            'date'       => now(),
            'created_by' => $user->id,
        ]);

        // Observer incremented qty to 4 on create, deletion should restore it to 0.
        $assetIn->delete();

        $this->assertSame(0, $asset->fresh()->qty);
    }

    public function test_cannot_delete_asset_in_with_dispatched_serial_numbers(): void
    {
        $this->expectException(ValidationException::class);

        $user    = $this->makeUser();
        $asset   = $this->makeAsset(qty: 5, hasSn: true);
        $assetIn = AssetIn::create([
            'asset_id'   => $asset->id,
            'qty'        => 1,
            'date'       => now(),
            'created_by' => $user->id,
        ]);

        // Simulate an SN that has already been dispatched out.
        AssetSerialNumber::create([
            'asset_id'      => $asset->id,
            'asset_in_id'   => $assetIn->id,
            'serial_number' => 'SN-XYZ-001',
            'status'        => 'out',
        ]);

        $assetIn->delete();
    }

    public function test_cannot_delete_asset_in_with_damaged_serial_numbers(): void
    {
        $this->expectException(ValidationException::class);

        $user    = $this->makeUser();
        $asset   = $this->makeAsset(qty: 5, hasSn: true);
        $assetIn = AssetIn::create([
            'asset_id'   => $asset->id,
            'qty'        => 1,
            'date'       => now(),
            'created_by' => $user->id,
        ]);

        AssetSerialNumber::create([
            'asset_id'      => $asset->id,
            'asset_in_id'   => $assetIn->id,
            'serial_number' => 'SN-RUSAK-001',
            'status'        => 'rusak',
        ]);

        $assetIn->delete();
    }
}
