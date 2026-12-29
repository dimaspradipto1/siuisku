<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kegiatan_wajibs')) {
            Schema::create('kegiatan_wajibs', function (Blueprint $table): void {
                $table->id();
                $table->string('nama', 191);
                $table->date('tanggal');
                $table->string('periode_kode', 7);
                $table->unsignedBigInteger('nominal_potongan')->default(0);
                $table->string('tempat', 191)->nullable();
                $table->text('keterangan')->nullable();
                $table->string('file_undangan', 255)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tanggal', 'periode_kode'], 'kegiatan_wajibs_tanggal_periode_idx');
            });
        }

        if (! Schema::hasTable('kegiatan_wajib_pesertas')) {
            Schema::create('kegiatan_wajib_pesertas', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('kegiatan_wajib_id')->constrained('kegiatan_wajibs')->cascadeOnDelete();
                $table->foreignId('pegawai_id')->constrained('pegawais')->cascadeOnDelete();
                $table->string('status', 30)->default('tanpa_keterangan');
                $table->unsignedBigInteger('nominal_potongan')->default(0);
                $table->foreignId('potongan_pegawai_id')->nullable()->constrained('potongan_pegawais')->nullOnDelete();
                $table->string('keterangan', 500)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['kegiatan_wajib_id', 'pegawai_id'], 'kegiatan_wajib_pesertas_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kegiatan_wajib_pesertas');
        Schema::dropIfExists('kegiatan_wajibs');
    }
};
