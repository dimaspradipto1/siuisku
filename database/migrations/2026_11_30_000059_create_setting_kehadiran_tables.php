<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('setting_kehadirans', function (Blueprint $table) {
            $table->id();
            $table->boolean('berlaku_keterlambatan')->default(true);
            $table->unsignedSmallInteger('toleransi_terlambat')->default(10);
            $table->boolean('berlaku_pulang_cepat')->default(true);
            $table->unsignedSmallInteger('toleransi_pulang_cepat')->default(10);
            $table->boolean('wajib_foto')->default(true);
            $table->boolean('wajib_rencana_kegiatan')->default(true);
            $table->boolean('wajib_realisasi_kegiatan')->default(true);
            $table->boolean('wajib_presensi_lokasi')->default(false);
            $table->timestamps();
        });

        Schema::create('gedung_presensis', function (Blueprint $table) {
            $table->id();
            $table->string('nama_gedung', 150);
            $table->string('latitude', 30);
            $table->string('longitude', 30);
            $table->decimal('radius_presensi', 10, 2)->default(200.00);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gedung_presensis');
        Schema::dropIfExists('setting_kehadirans');
    }
};
