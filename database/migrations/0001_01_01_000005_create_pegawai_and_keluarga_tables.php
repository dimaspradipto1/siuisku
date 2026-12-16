<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pegawais')) {
            Schema::create('pegawais', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('nip', 30)->nullable()->unique();
            $table->string('nidn', 30)->nullable();
            $table->string('nama', 150);
            $table->foreignId('unit_kerja_id')
                ->nullable()
                ->constrained('unit_kerjas')
                ->nullOnDelete();
            $table->foreignId('status_aktif_id')
                ->nullable()
                ->constrained('status_aktifs')
                ->nullOnDelete();
            $table->foreignId('hubungan_kerja_id')
                ->nullable()
                ->constrained('hubungan_kerjas')
                ->nullOnDelete();
            $table->foreignId('jabatan_fungsional_id')
                ->nullable()
                ->constrained('jabatan_fungsionals')
                ->nullOnDelete();
                        $table->foreignId('klasifikasi_sdm_id')->nullable()->constrained('klasifikasi_sdms')->nullOnDelete();
            $table->string('nuptk', 30)->nullable();
            $table->string('gelar_depan', 80)->nullable();
            $table->string('gelar_belakang', 150)->nullable();
            $table->text('tentang_dosen')->nullable();
            $table->string('jenis_kelamin', 1)->nullable();
            $table->foreignId('agama_id')->nullable()->constrained('agamas')->nullOnDelete();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->foreignId('status_pernikahan_id')->nullable()->constrained('status_pernikahans')->nullOnDelete();
            $table->string('foto_path')->nullable();
            $table->boolean('terhubung_sister')->default(false);
            $table->string('email_perguruan_tinggi', 150)->nullable();
            $table->string('no_akun_finger', 50)->nullable();
            $table->foreignId('jabatan_struktural_id')->nullable()->constrained('jabatan_strukturals')->nullOnDelete();
            $table->foreignId('atasan_pegawai_id')->nullable()->constrained('pegawais')->nullOnDelete();
            $table->string('no_sertifikasi', 100)->nullable();
            $table->string('file_sertifikasi_dosen')->nullable();
            $table->foreignId('alamat_provinsi_id')->nullable()->constrained('provinsis')->nullOnDelete();
            $table->foreignId('alamat_kabupaten_kota_id')->nullable()->constrained('kabupaten_kotas')->nullOnDelete();
            $table->foreignId('alamat_kecamatan_id')->nullable()->constrained('kecamatans')->nullOnDelete();
            $table->text('alamat_jalan')->nullable();
            $table->string('kode_pos', 15)->nullable();
            $table->decimal('jarak_rumah_km', 8, 2)->nullable();
            $table->string('no_telepon', 30)->nullable();
            $table->string('no_telepon_kantor', 30)->nullable();
            $table->string('no_hp_utama', 30)->nullable();
            $table->string('kepemilikan_no_hp_utama', 50)->nullable();
            $table->string('email_pribadi', 150)->nullable();
            $table->string('no_ktp', 30)->nullable();
            $table->string('no_kk', 30)->nullable();
            $table->foreignId('negara_id')->nullable()->constrained('negaras')->nullOnDelete();
            $table->foreignId('ktp_provinsi_id')->nullable()->constrained('provinsis')->nullOnDelete();
            $table->foreignId('ktp_kabupaten_kota_id')->nullable()->constrained('kabupaten_kotas')->nullOnDelete();
            $table->foreignId('ktp_kecamatan_id')->nullable()->constrained('kecamatans')->nullOnDelete();
            $table->text('alamat_ktp')->nullable();
            $table->string('kode_pos_ktp', 15)->nullable();
            $table->foreignId('suku_id')->nullable()->constrained('sukus')->nullOnDelete();
            $table->string('file_ktp')->nullable();
            $table->string('file_kk')->nullable();
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->string('no_rekening', 60)->nullable();
            $table->string('atas_nama_rekening', 150)->nullable();
            $table->string('cabang_bank', 150)->nullable();
            $table->string('file_rekening')->nullable();
            $table->string('karpeg', 100)->nullable();
            $table->string('file_karpeg')->nullable();
            $table->string('npwp', 30)->nullable();
            $table->string('file_npwp')->nullable();
            $table->string('no_bpjs', 30)->nullable();
            $table->string('no_bpjs_ketenagakerjaan', 30)->nullable();
            $table->string('no_bpjs_pensiun', 30)->nullable();
            $table->string('file_bpjs')->nullable();
            $table->string('file_bpjs_ketenagakerjaan')->nullable();
            $table->string('file_bpjs_pensiun')->nullable();
            $table->foreignId('golongan_darah_id')->nullable()->constrained('golongan_darahs')->nullOnDelete();
            $table->unsignedSmallInteger('tinggi_badan_cm')->nullable();
            $table->decimal('berat_badan_kg', 5, 2)->nullable();
            $table->string('file_tanda_tangan')->nullable();
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('keluarga_pegawais')) {
            Schema::create('keluarga_pegawais', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pegawai_id')
                ->constrained('pegawais')
                ->cascadeOnDelete();
            $table->string('hubungan', 20)->default('pasangan'); // pasangan, anak, orang_tua
            $table->string('nama', 150);
            $table->string('jenis_kelamin', 1)->nullable(); // L / P
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('kartu_nikah', 80)->nullable();
            $table->string('status_hubungan', 60)->nullable();
            $table->string('pekerjaan', 100)->nullable();
            $table->date('tanggal_diajukan')->nullable();
            $table->string('status', 20)->default('diajukan'); // draft, diajukan, disetujui, ditolak
            $table->text('catatan_validasi')->nullable();
            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['hubungan', 'status']);
            $table->index(['pegawai_id', 'hubungan']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('keluarga_pegawais');
        Schema::dropIfExists('pegawais');
    }
};
