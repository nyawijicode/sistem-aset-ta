<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\BarangRusak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarangRusakReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_laporan_barang_rusak_menampilkan_data_dan_filter(): void
    {
        $user  = User::create([
            'name'     => 'Admin',
            'email'    => 'admin@test.com',
            'password' => bcrypt('password'),
            'role'     => 'admin',
        ]);
        $asset = Asset::create([
            'code' => 'AST-001',
            'name' => 'Laptop',
            'unit' => 'unit',
            'qty'  => 3,
        ]);

        BarangRusak::create([
            'asset_id'   => $asset->id,
            'qty'        => 2,
            'date'       => now(),
            'location'   => 'Gudang Utama',
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('laporan.barang-rusak', [
            'asset_id' => $asset->id,
            'location' => 'Gudang Utama',
        ]));

        $response->assertOk();
        $response->assertSee('Laporan Barang Rusak');
        $response->assertSee('AST-001');
        $response->assertSee('Gudang Utama');
        $response->assertSee('Total rusak:');
    }

    public function test_laporan_barang_rusak_memfilter_berdasarkan_lokasi(): void
    {
        $user = User::create([
            'name'     => 'Admin',
            'email'    => 'admin@test.com',
            'password' => bcrypt('password'),
            'role'     => 'admin',
        ]);
        $asset = Asset::create([
            'code' => 'AST-001',
            'name' => 'Laptop',
            'unit' => 'unit',
            'qty'  => 5,
        ]);

        foreach (['Gudang Utama', 'Rak Furniture'] as $location) {
            BarangRusak::create([
                'asset_id'   => $asset->id,
                'qty'        => 1,
                'date'       => now(),
                'location'   => $location,
                'created_by' => $user->id,
            ]);
        }

        $response = $this->actingAs($user)->get(route('laporan.barang-rusak', [
            'location' => 'Rak Furniture',
        ]));

        $response->assertOk();
        $response->assertSee('Rak Furniture');
        $response->assertDontSee('Gudang Utama');
    }
}
