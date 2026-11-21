<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOpnameReportTest extends TestCase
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

    private function makeAsset(string $code): Asset
    {
        return Asset::create([
            'code' => $code,
            'name' => "Aset {$code}",
            'unit' => 'unit',
            'qty'  => 10,
        ]);
    }

    private function makeOpname(User $user, string $tanggal): StockOpname
    {
        return StockOpname::create([
            'tanggal'    => $tanggal,
            'keterangan' => 'Opname uji',
            'created_by' => $user->id,
        ]);
    }

    private function addItem(StockOpname $opname, Asset $asset, int $fisik, int $sistem): void
    {
        StockOpnameItem::create([
            'stock_opname_id' => $opname->id,
            'asset_id'        => $asset->id,
            'stok_fisik'      => $fisik,
            'stok_sistem'     => $sistem,
        ]);
    }

    public function test_rekap_stock_opname_menampilkan_semua_item(): void
    {
        $user  = $this->makeUser();
        $asset = $this->makeAsset('AST-001');
        $opname = $this->makeOpname($user, '2026-11-20');
        $this->addItem($opname, $asset, 9, 10);

        $response = $this->actingAs($user)->get(route('laporan.stock-opname-rekap'));

        $response->assertOk();
        $response->assertSee('Laporan Rekap Stock Opname');
        $response->assertSee('AST-001');
        $response->assertSee('-1');
    }

    public function test_rekap_stock_opname_memfilter_berdasarkan_aset(): void
    {
        $user   = $this->makeUser();
        $asset1 = $this->makeAsset('AST-001');
        $asset2 = $this->makeAsset('AST-002');
        $opname = $this->makeOpname($user, '2026-11-20');
        $this->addItem($opname, $asset1, 9, 10);
        $this->addItem($opname, $asset2, 10, 10);

        $response = $this->actingAs($user)->get(route('laporan.stock-opname-rekap', [
            'asset_id' => $asset2->id,
        ]));

        $response->assertOk();
        $response->assertSee('AST-002');
        $response->assertDontSee('AST-001');
    }

    public function test_rekap_stock_opname_memfilter_berdasarkan_status_selisih(): void
    {
        $user   = $this->makeUser();
        $asset1 = $this->makeAsset('AST-001');
        $asset2 = $this->makeAsset('AST-002');
        $opname = $this->makeOpname($user, '2026-11-20');
        $this->addItem($opname, $asset1, 9, 10);
        $this->addItem($opname, $asset2, 10, 10);

        $adaSelisih = $this->actingAs($user)->get(route('laporan.stock-opname-rekap', [
            'selisih' => 'ada',
        ]));
        $adaSelisih->assertOk();
        $adaSelisih->assertSee('AST-001');
        $adaSelisih->assertDontSee('AST-002');

        $sesuai = $this->actingAs($user)->get(route('laporan.stock-opname-rekap', [
            'selisih' => 'sesuai',
        ]));
        $sesuai->assertOk();
        $sesuai->assertSee('AST-002');
        $sesuai->assertDontSee('AST-001');
    }

    public function test_rekap_stock_opname_memfilter_berdasarkan_rentang_tanggal(): void
    {
        $user   = $this->makeUser();
        $asset  = $this->makeAsset('AST-001');
        $awal   = $this->makeOpname($user, '2026-11-01');
        $akhir  = $this->makeOpname($user, '2026-11-20');
        $this->addItem($awal, $asset, 8, 10);
        $this->addItem($akhir, $asset, 10, 10);

        $response = $this->actingAs($user)->get(route('laporan.stock-opname-rekap', [
            'date_from' => '2026-11-15',
            'date_to'   => '2026-11-30',
        ]));

        $response->assertOk();
        $response->assertSee('20/11/2026');
        $response->assertDontSee('01/11/2026');
    }
}
