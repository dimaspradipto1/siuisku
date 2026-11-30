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
        Schema::create('pengajuan_izins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawais')->restrictOnDelete();
            $table->foreignId('jenis_izin_id')->constrained('jenis_izins')->restrictOnDelete();
            $table->foreignId('periode_cuti_id')->nullable()->constrained('periode_cutis')->restrictOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->unsignedSmallInteger('lama_izin');
            $table->text('keterangan');
            $table->boolean('potong_cuti')->default(false);
            $table->string('status', 20)->default('diajukan');
            $table->text('catatan_validasi')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'pengajuan_izins_status_created_at_index');
            $table->index(['pegawai_id', 'status'], 'pengajuan_izins_pegawai_status_index');
            $table->index(
                ['pegawai_id', 'tanggal_mulai', 'tanggal_selesai'],
                'pengajuan_izins_pegawai_dates_index',
            );
            $table->index(
                ['pegawai_id', 'periode_cuti_id', 'potong_cuti', 'status'],
                'pengajuan_izins_pegawai_period_deduction_status_index',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuan_izins');
    }
};
