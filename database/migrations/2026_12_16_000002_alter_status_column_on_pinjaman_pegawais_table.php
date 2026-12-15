<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pinjaman_pegawais') || ! Schema::hasColumn('pinjaman_pegawais', 'status')) {
            return;
        }

        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `pinjaman_pegawais` MODIFY COLUMN `status` VARCHAR(30) NOT NULL DEFAULT 'diajukan'");
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('pinjaman_pegawais') || ! Schema::hasColumn('pinjaman_pegawais', 'status')) {
            return;
        }

        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `pinjaman_pegawais` MODIFY COLUMN `status` ENUM('aktif', 'lunas', 'dibatalkan', 'diajukan', 'ditolak') NOT NULL DEFAULT 'aktif'");
        }
    }
};
