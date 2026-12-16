<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('jenis_cutis')) {
            Schema::create('jenis_cutis', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 150);
            $table->unsignedSmallInteger('standar_cuti')->default(0);
            $table->string('format_nomor_surat', 150)->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('jenis_izins')) {
            Schema::create('jenis_izins', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 150);
            $table->foreignId('jenis_kehadiran_id')
                ->nullable()
                ->constrained('jenis_kehadirans')
                ->nullOnDelete();
            $table->unsignedSmallInteger('maksimal_hari')->nullable();
            $table->boolean('potong_cuti')->default(false);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('periode_cutis')) {
            Schema::create('periode_cutis', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('jatah_cutis')) {
            Schema::create('jatah_cutis', function (Blueprint $table): void {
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

        if (! Schema::hasTable('pengajuan_cutis')) {
            Schema::create('pengajuan_cutis', function (Blueprint $table): void {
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
                        $table->string('dokumen_path')->nullable();
            $table->unsignedTinyInteger('current_step')->default(1);
            $table->unsignedTinyInteger('total_steps')->default(1);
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

        if (! Schema::hasTable('pengajuan_izins')) {
            Schema::create('pengajuan_izins', function (Blueprint $table): void {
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
                        $table->string('dokumen_path')->nullable();
            $table->unsignedTinyInteger('current_step')->default(1);
            $table->unsignedTinyInteger('total_steps')->default(1);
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
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_izins');
        Schema::dropIfExists('pengajuan_cutis');
        Schema::dropIfExists('jatah_cutis');
        Schema::dropIfExists('periode_cutis');
        Schema::dropIfExists('jenis_izins');
        Schema::dropIfExists('jenis_cutis');
    }
};
