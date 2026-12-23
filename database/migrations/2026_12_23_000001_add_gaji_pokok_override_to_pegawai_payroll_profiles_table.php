<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pegawai_payroll_profiles') && ! Schema::hasColumn('pegawai_payroll_profiles', 'gaji_pokok_override')) {
            Schema::table('pegawai_payroll_profiles', function (Blueprint $table): void {
                $table->unsignedBigInteger('gaji_pokok_override')
                    ->nullable()
                    ->after('jenjang_pendidikan')
                    ->comment('Basic gaji khusus/SK per pegawai; jika NULL otomatis mengikuti MKG / Skala Gaji Pokok');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pegawai_payroll_profiles') && Schema::hasColumn('pegawai_payroll_profiles', 'gaji_pokok_override')) {
            Schema::table('pegawai_payroll_profiles', function (Blueprint $table): void {
                $table->dropColumn('gaji_pokok_override');
            });
        }
    }
};
