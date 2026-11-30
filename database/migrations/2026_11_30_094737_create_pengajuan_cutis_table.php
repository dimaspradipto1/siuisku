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
        Schema::create('pengajuan_cutis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawais')->restrictOnDelete();
            $table->foreignId('periode_cuti_id')->constrained('periode_cutis')->restrictOnDelete();
            $table->foreignId('jenis_cuti_id')->constrained('jenis_cutis')->restrictOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->unsignedSmallInteger('lama_cuti');
            $table->text('keperluan');
            $table->string('status', 20)->default('diajukan');
            $table->text('catatan_validasi')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'pengajuan_cutis_status_created_at_index');
            $table->index(
                ['pegawai_id', 'periode_cuti_id', 'jenis_cuti_id', 'status'],
                'pengajuan_cutis_pegawai_period_type_status_index',
            );
            $table->index(
                ['pegawai_id', 'tanggal_mulai', 'tanggal_selesai'],
                'pengajuan_cutis_pegawai_dates_index',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuan_cutis');
    }
};
