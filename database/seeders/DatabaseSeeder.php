<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            AssetSeeder::class,
            AssetInSeeder::class,
            AssetOutSeeder::class,
            BarangRusakSeeder::class,
            StockOpnameSeeder::class,
        ]);
    }
}
