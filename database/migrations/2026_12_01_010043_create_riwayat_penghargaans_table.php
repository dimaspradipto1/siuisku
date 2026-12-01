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
        Schema::create('riwayat_penghargaans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawais')->cascadeOnDelete();
            $table->foreignId('jenis_penghargaan_id')
                ->nullable()
                ->constrained('jenis_penghargaans')
                ->nullOnDelete();
            $table->date('tanggal_penghargaan');
            $table->string('nama_penghargaan', 255);
            $table->string('no_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('file_penghargaan', 255)->nullable();
            $table->timestamps();

            $table->index('tanggal_penghargaan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_penghargaans');
    }
};
