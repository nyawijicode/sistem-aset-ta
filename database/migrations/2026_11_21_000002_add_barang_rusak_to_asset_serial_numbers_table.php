<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_serial_numbers', function (Blueprint $table) {
            $table->enum('status', ['in', 'out', 'rusak'])->default('in')->change();
        });

        Schema::table('asset_serial_numbers', function (Blueprint $table) {
            $table->foreignId('barang_rusak_id')
                ->nullable()
                ->constrained('barang_rusaks')
                ->nullOnDelete()
                ->after('asset_out_id');
        });
    }

    public function down(): void
    {
        Schema::table('asset_serial_numbers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('barang_rusak_id');
        });

        Schema::table('asset_serial_numbers', function (Blueprint $table) {
            $table->enum('status', ['in', 'out'])->default('in')->change();
        });
    }
};
