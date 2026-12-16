<?php

use Database\Seeders\JabatanStrukturalSeeder;
use Database\Seeders\JenisJabatanStrukturalSeeder;
use Database\Seeders\UnitKerjaSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        if (Schema::hasTable('unit_kerjas')) {
            (new UnitKerjaSeeder)->run();
        }

        if (Schema::hasTable('jenis_jabatan_strukturals')) {
            (new JenisJabatanStrukturalSeeder)->run();
        }

        if (Schema::hasTable('jabatan_strukturals')) {
            (new JabatanStrukturalSeeder)->run();
        }
    }

    public function down(): void
    {
        // Master data synchronization only; no destructive rollback.
    }
};
