<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->string('jabatan_nama', 150)->nullable()->after('unit_kerja_nama');
            $table->string('jabfung_golongan', 100)->nullable()->after('jabatan_nama');
            $table->unsignedBigInteger('tunjangan_pasangan')->default(0)->after('tunjangan_fungsional');
            $table->unsignedBigInteger('tunjangan_anak')->default(0)->after('tunjangan_pasangan');
        });

        Schema::table('parameter_payrolls', function (Blueprint $table) {
            $table->string('penandatangan_slip', 150)->default('Maya Novitasari, S.KOM., MM')->after('cutoff_tanggal');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->dropColumn(['jabatan_nama', 'jabfung_golongan', 'tunjangan_pasangan', 'tunjangan_anak']);
        });

        Schema::table('parameter_payrolls', function (Blueprint $table) {
            $table->dropColumn('penandatangan_slip');
        });
    }
};
