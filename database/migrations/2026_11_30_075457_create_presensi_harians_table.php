<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('presensi_harians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->nullable()->constrained('pegawais')->nullOnDelete();
            $table->string('nip', 30)->nullable();
            $table->string('nama_pegawai', 150)->nullable();
            $table->date('tanggal');
            $table->foreignId('jenis_kehadiran_id')->nullable()->constrained('jenis_kehadirans')->nullOnDelete();
            $table->time('jam_datang')->nullable();
            $table->time('jam_pulang')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('verifikasi', 50)->nullable();
            $table->string('tipe_absensi', 100)->nullable();
            $table->string('jabatan', 150)->nullable();
            $table->string('kantor', 150)->nullable();
            $table->timestamps();

            $table->unique(['pegawai_id', 'tanggal']);
            $table->index(['tanggal', 'jenis_kehadiran_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('presensi_harians');
    }
};
