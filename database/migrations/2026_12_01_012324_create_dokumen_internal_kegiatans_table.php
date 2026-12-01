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
        Schema::create('dokumen_internal_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dokumen_internal_id')->constrained()->cascadeOnDelete();
            $table->string('nama_kegiatan', 255);
            $table->string('jenis_kegiatan', 150);
            $table->string('instansi', 255);
            $table->string('tingkat', 50);
            $table->date('tanggal_mulai');
            $table->string('kategori_kegiatan', 255);
            $table->timestamps();

            $table->index('tanggal_mulai');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dokumen_internal_kegiatans');
    }
};
