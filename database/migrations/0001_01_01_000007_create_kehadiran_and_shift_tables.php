<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('jenis_kehadirans')) {
            Schema::create('jenis_kehadirans', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 150);
            $table->string('warna', 20)->nullable();
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('jenis_haris')) {
            Schema::create('jenis_haris', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('kode')->unique();
            $table->string('nama', 30);
            $table->string('jenis_hari', 20)->default('Efektif');
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('hari_liburs')) {
            Schema::create('hari_liburs', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 150);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('jam_kerjas')) {
            Schema::create('jam_kerjas', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 150);
            $table->boolean('is_normal')->default(false);
            $table->string('jam_datang', 5);
            $table->string('jam_pulang', 5);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('shift_kerjas')) {
            Schema::create('shift_kerjas', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 150)->unique();
            $table->foreignId('senin_jam_kerja_id')->nullable()->constrained('jam_kerjas')->restrictOnDelete();
            $table->foreignId('selasa_jam_kerja_id')->nullable()->constrained('jam_kerjas')->restrictOnDelete();
            $table->foreignId('rabu_jam_kerja_id')->nullable()->constrained('jam_kerjas')->restrictOnDelete();
            $table->foreignId('kamis_jam_kerja_id')->nullable()->constrained('jam_kerjas')->restrictOnDelete();
            $table->foreignId('jumat_jam_kerja_id')->nullable()->constrained('jam_kerjas')->restrictOnDelete();
            $table->foreignId('sabtu_jam_kerja_id')->nullable()->constrained('jam_kerjas')->restrictOnDelete();
            $table->foreignId('minggu_jam_kerja_id')->nullable()->constrained('jam_kerjas')->restrictOnDelete();
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('setting_kehadirans')) {
            Schema::create('setting_kehadirans', function (Blueprint $table): void {
            $table->id();
            $table->boolean('berlaku_keterlambatan')->default(true);
            $table->unsignedSmallInteger('toleransi_terlambat')->default(10);
            $table->boolean('berlaku_pulang_cepat')->default(true);
            $table->unsignedSmallInteger('toleransi_pulang_cepat')->default(10);
            $table->boolean('wajib_foto')->default(true);
            $table->boolean('wajib_rencana_kegiatan')->default(true);
            $table->boolean('wajib_realisasi_kegiatan')->default(true);
            $table->boolean('wajib_presensi_lokasi')->default(false);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('gedung_presensis')) {
            Schema::create('gedung_presensis', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_gedung', 150);
            $table->string('latitude', 30);
            $table->string('longitude', 30);
            $table->decimal('radius_presensi', 10, 2)->default(200.00);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('presensi_mesins')) {
            Schema::create('presensi_mesins', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pegawai_id')->nullable()->constrained('pegawais')->nullOnDelete();
            $table->string('cloud_id', 64)->nullable();
            $table->string('finger_id', 64);
            $table->string('nama_pegawai', 150);
            $table->date('tanggal_absensi');
            $table->time('jam_absensi');
            $table->string('verifikasi', 50)->nullable();
            $table->string('tipe_absensi', 100)->nullable();
            $table->string('jabatan', 150)->nullable();
            $table->string('kantor', 150)->nullable();
            $table->char('source_hash', 64)->unique();
            $table->timestamps();

            $table->index(['tanggal_absensi', 'finger_id']);
            });
        }

        if (! Schema::hasTable('presensi_harians')) {
            Schema::create('presensi_harians', function (Blueprint $table): void {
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
                        $table->string('foto_masuk_path')->nullable();
            $table->string('foto_pulang_path')->nullable();
            $table->text('rencana_pekerjaan')->nullable();
            $table->text('realisasi_pekerjaan')->nullable();
            $table->string('berkas_path')->nullable();
            $table->string('lokasi_nama', 180)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();

            $table->unique(['pegawai_id', 'tanggal']);
            $table->index(['tanggal', 'jenis_kehadiran_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi_harians');
        Schema::dropIfExists('presensi_mesins');
        Schema::dropIfExists('gedung_presensis');
        Schema::dropIfExists('setting_kehadirans');
        Schema::dropIfExists('shift_kerjas');
        Schema::dropIfExists('jam_kerjas');
        Schema::dropIfExists('hari_liburs');
        Schema::dropIfExists('jenis_haris');
        Schema::dropIfExists('jenis_kehadirans');
    }
};
