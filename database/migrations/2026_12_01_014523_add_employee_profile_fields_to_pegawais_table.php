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
        Schema::table('pegawais', function (Blueprint $table) {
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
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pegawais', function (Blueprint $table) {
            $table->dropConstrainedForeignId('agama_id');
            $table->dropConstrainedForeignId('status_pernikahan_id');
            $table->dropConstrainedForeignId('jabatan_struktural_id');
            $table->dropConstrainedForeignId('atasan_pegawai_id');
            $table->dropConstrainedForeignId('alamat_provinsi_id');
            $table->dropConstrainedForeignId('alamat_kabupaten_kota_id');
            $table->dropConstrainedForeignId('alamat_kecamatan_id');
            $table->dropConstrainedForeignId('negara_id');
            $table->dropConstrainedForeignId('ktp_provinsi_id');
            $table->dropConstrainedForeignId('ktp_kabupaten_kota_id');
            $table->dropConstrainedForeignId('ktp_kecamatan_id');
            $table->dropConstrainedForeignId('suku_id');
            $table->dropConstrainedForeignId('bank_id');
            $table->dropConstrainedForeignId('golongan_darah_id');
            $table->dropColumn([
                'nuptk',
                'gelar_depan',
                'gelar_belakang',
                'tentang_dosen',
                'jenis_kelamin',
                'tempat_lahir',
                'tanggal_lahir',
                'foto_path',
                'terhubung_sister',
                'email_perguruan_tinggi',
                'no_akun_finger',
                'no_sertifikasi',
                'file_sertifikasi_dosen',
                'alamat_jalan',
                'kode_pos',
                'jarak_rumah_km',
                'no_telepon',
                'no_telepon_kantor',
                'no_hp_utama',
                'kepemilikan_no_hp_utama',
                'email_pribadi',
                'no_ktp',
                'no_kk',
                'alamat_ktp',
                'kode_pos_ktp',
                'file_ktp',
                'file_kk',
                'no_rekening',
                'atas_nama_rekening',
                'cabang_bank',
                'file_rekening',
                'karpeg',
                'file_karpeg',
                'npwp',
                'file_npwp',
                'no_bpjs',
                'no_bpjs_ketenagakerjaan',
                'no_bpjs_pensiun',
                'file_bpjs',
                'file_bpjs_ketenagakerjaan',
                'file_bpjs_pensiun',
                'tinggi_badan_cm',
                'berat_badan_kg',
                'file_tanda_tangan',
            ]);
        });
    }
};
