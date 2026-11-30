<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presensi_mesins', function (Blueprint $table) {
            $table->id();
            $table->string('cloud_id', 64)->nullable();
            $table->string('finger_id', 64);
            $table->string('nama_pegawai', 150);
            $table->date('tanggal_absensi');
            $table->time('jam_absensi');
            $table->string('verifikasi', 50)->nullable();
            $table->string('tipe_absensi', 100);
            $table->string('jabatan', 150)->nullable();
            $table->string('kantor', 150)->nullable();
            $table->char('source_hash', 64)->unique();
            $table->timestamps();

            $table->index(['tanggal_absensi', 'finger_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi_mesins');
    }
};
