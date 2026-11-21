<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetSerialNumber;
use App\Models\BarangRusak;
use App\Models\User;
use Illuminate\Database\Seeder;

class BarangRusakSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first() ?? User::first();

        // [kode_aset => [qty_rusak, tanggal, lokasi]]
        $transaksi = [
            'LPT-001' => ['qty' => 1, 'date' => now()->subDays(3), 'location' => 'Gudang Utama'],
            'MON-001' => ['qty' => 1, 'date' => now()->subDays(2), 'location' => 'Gudang Utama'],
            'ATK-002' => ['qty' => 10, 'date' => now()->subDays(2), 'location' => 'Gudang ATK'],
            'FRN-001' => ['qty' => 2, 'date' => now()->subDays(1), 'location' => 'Rak Furniture'],
        ];

        foreach ($transaksi as $kode => $data) {
            $asset = Asset::where('code', $kode)->first();

            if (! $asset || $asset->qty < $data['qty']) {
                continue;
            }

            /** @var BarangRusak $barangRusak */
            $barangRusak = BarangRusak::create([
                'asset_id'   => $asset->id,
                'qty'        => $data['qty'],
                'date'       => $data['date'],
                'location'   => $data['location'],
                'notes'      => 'Data awal (seeder)',
                'created_by' => $admin->id,
            ]);

            if ($asset->has_serial_number) {
                $serials = AssetSerialNumber::where('asset_id', $asset->id)
                    ->where('status', 'in')
                    ->limit($data['qty'])
                    ->get();

                AssetSerialNumber::whereIn('id', $serials->pluck('id'))->update([
                    'status'          => 'rusak',
                    'barang_rusak_id' => $barangRusak->id,
                ]);

                $this->command->line("  -> {$kode}: SN rusak (" . $serials->pluck('serial_number')->implode(', ') . ')');
            }
        }

        $this->command->info('BarangRusak seeder selesai: data barang rusak berhasil dibuat.');
    }
}
