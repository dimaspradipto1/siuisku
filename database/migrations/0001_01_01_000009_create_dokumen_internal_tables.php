<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dokumen_internals')) {
            Schema::create('dokumen_internals', function (Blueprint $table): void {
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

        if (! Schema::hasTable('dokumen_internal_kegiatans')) {
            Schema::create('dokumen_internal_kegiatans', function (Blueprint $table): void {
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

        if (! Schema::hasTable('dokumen_internal_pegawais')) {
            Schema::create('dokumen_internal_pegawais', function (Blueprint $table): void {
            $table->foreignId('dokumen_internal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pegawai_id')->constrained()->cascadeOnDelete();
            $table->string('peran', 100)->nullable();
            $table->decimal('kum', 10, 2)->default(0);
            $table->timestamps();

            $table->primary(['dokumen_internal_id', 'pegawai_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_internal_pegawais');
        Schema::dropIfExists('dokumen_internal_kegiatans');
        Schema::dropIfExists('dokumen_internals');
    }
};
