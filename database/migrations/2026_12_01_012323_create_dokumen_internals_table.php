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
        Schema::create('dokumen_internals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('no_dokumen', 100);
            $table->string('nama_dokumen', 255);
            $table->text('uraian_singkat')->nullable();
            $table->string('url_dokumen', 2048)->nullable();
            $table->date('tanggal_dokumen');
            $table->string('jenis_dokumen', 100);
            $table->string('menu_referensi', 100);
            $table->string('status_dokumen', 50)->default('Baru');
            $table->string('tingkat', 50);
            $table->foreignId('pejabat_penetap_id')->nullable()->constrained('pegawais')->nullOnDelete();
            $table->foreignId('validator_id')->nullable()->constrained('pegawais')->nullOnDelete();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->timestamps();

            $table->index('tanggal_dokumen');
            $table->index('jenis_dokumen');
            $table->index('menu_referensi');
            $table->index('status_dokumen');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dokumen_internals');
    }
};
