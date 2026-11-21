<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOpnameItemTest extends TestCase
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

    private function makeOpname(User $user): StockOpname
    {
        return StockOpname::create([
            'tanggal'    => now(),
            'created_by' => $user->id,
        ]);
    }

    private function makeAsset(): Asset
    {
        return Asset::create([
            'code' => 'AST-001',
            'name' => 'Meja Kerja',
            'unit' => 'unit',
            'qty'  => 10,
        ]);
    }

    public function test_selisih_is_positive_when_physical_exceeds_system(): void
    {
        $user    = $this->makeUser();
        $opname  = $this->makeOpname($user);
        $asset   = $this->makeAsset();

        $item = StockOpnameItem::create([
            'stock_opname_id' => $opname->id,
            'asset_id'        => $asset->id,
            'stok_fisik'      => 12,
            'stok_sistem'     => 10,
        ]);

        $this->assertSame(2, $item->fresh()->selisih);
    }

    public function test_selisih_is_negative_when_system_exceeds_physical(): void
    {
        $user    = $this->makeUser();
        $opname  = $this->makeOpname($user);
        $asset   = $this->makeAsset();

        $item = StockOpnameItem::create([
            'stock_opname_id' => $opname->id,
            'asset_id'        => $asset->id,
            'stok_fisik'      => 7,
            'stok_sistem'     => 10,
        ]);

        $this->assertSame(-3, $item->fresh()->selisih);
    }

    public function test_selisih_is_zero_when_stocks_match(): void
    {
        $user    = $this->makeUser();
        $opname  = $this->makeOpname($user);
        $asset   = $this->makeAsset();

        $item = StockOpnameItem::create([
            'stock_opname_id' => $opname->id,
            'asset_id'        => $asset->id,
            'stok_fisik'      => 10,
            'stok_sistem'     => 10,
        ]);

        $this->assertSame(0, $item->fresh()->selisih);
    }
}
