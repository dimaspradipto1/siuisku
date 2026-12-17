<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('jenis_pinjamans') && ! Schema::hasColumn('jenis_pinjamans', 'denda_per_bulan')) {
            Schema::table('jenis_pinjamans', function (Blueprint $table) {
                $table->unsignedBigInteger('denda_per_bulan')->default(100000)->after('maks_tenor_bulan');
            });

            DB::table('jenis_pinjamans')->update([
                'denda_per_bulan' => 100000,
                'bunga_persen' => 0,
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('jenis_pinjamans') && Schema::hasColumn('jenis_pinjamans', 'denda_per_bulan')) {
            Schema::table('jenis_pinjamans', function (Blueprint $table) {
                $table->dropColumn('denda_per_bulan');
            });
        }
    }
};
