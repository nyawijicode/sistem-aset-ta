<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->index('category');
            $table->index('qty');
        });

        Schema::table('asset_ins', function (Blueprint $table) {
            $table->index('date');
        });

        Schema::table('asset_outs', function (Blueprint $table) {
            $table->index('date');
        });

        Schema::table('asset_serial_numbers', function (Blueprint $table) {
            $table->index('status');
            $table->index('serial_number');
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropIndex(['qty']);
        });

        Schema::table('asset_ins', function (Blueprint $table) {
            $table->dropIndex(['date']);
        });

        Schema::table('asset_outs', function (Blueprint $table) {
            $table->dropIndex(['date']);
        });

        Schema::table('asset_serial_numbers', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['serial_number']);
        });
    }
};
