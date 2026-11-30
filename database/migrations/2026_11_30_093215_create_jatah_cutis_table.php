<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jatah_cutis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawais')->restrictOnDelete();
            $table->foreignId('periode_cuti_id')->constrained('periode_cutis')->restrictOnDelete();
            $table->foreignId('jenis_cuti_id')->constrained('jenis_cutis')->restrictOnDelete();
            $table->decimal('jumlah_cuti', 7, 2)->unsigned();
            $table->timestamps();

            $table->unique(
                ['pegawai_id', 'periode_cuti_id', 'jenis_cuti_id'],
                'jatah_cutis_pegawai_periode_jenis_unique',
            );
            $table->index(['periode_cuti_id', 'jenis_cuti_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jatah_cutis');
    }
};
