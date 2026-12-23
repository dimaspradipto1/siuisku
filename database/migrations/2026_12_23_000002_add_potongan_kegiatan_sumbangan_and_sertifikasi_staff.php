<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pegawai_payroll_profiles')) {
            Schema::table('pegawai_payroll_profiles', function (Blueprint $table): void {
                if (! Schema::hasColumn('pegawai_payroll_profiles', 'potongan_kegiatan')) {
                    $table->unsignedBigInteger('potongan_kegiatan')->default(0)->after('potongan_infaq');
                }
                if (! Schema::hasColumn('pegawai_payroll_profiles', 'potongan_sumbangan')) {
                    $table->unsignedBigInteger('potongan_sumbangan')->default(0)->after('potongan_kegiatan');
                }
            });
        }

        if (Schema::hasTable('payroll_items')) {
            Schema::table('payroll_items', function (Blueprint $table): void {
                if (! Schema::hasColumn('payroll_items', 'potongan_kegiatan')) {
                    $table->unsignedBigInteger('potongan_kegiatan')->default(0)->after('potongan_pengajian');
                }
                if (! Schema::hasColumn('payroll_items', 'potongan_sumbangan')) {
                    $table->unsignedBigInteger('potongan_sumbangan')->default(0)->after('potongan_kegiatan');
                }
            });
        }

        if (! Schema::hasTable('potongan_pegawais')) {
            Schema::create('potongan_pegawais', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('pegawai_id')->constrained('pegawais')->cascadeOnDelete();
                $table->string('kategori', 30)->default('kegiatan'); // kegiatan, sumbangan, potongan_lain
                $table->string('nama_potongan', 150);
                $table->unsignedBigInteger('nominal')->default(0);
                $table->boolean('bersifat_rutin')->default(true);
                $table->string('periode_kode', 10)->nullable(); // YYYY-MM jika sekali potong
                $table->boolean('is_active')->default(true);
                $table->text('keterangan')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['pegawai_id', 'kategori', 'is_active']);
                $table->index(['periode_kode', 'is_active']);
            });
        }

        if (! Schema::hasTable('sertifikasi_staffs')) {
            Schema::create('sertifikasi_staffs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('pegawai_id')->constrained('pegawais')->cascadeOnDelete();
                $table->string('kategori', 20)->default('bnsp'); // bnsp, lokal
                $table->string('nama_sertifikasi', 200);
                $table->string('lembaga_penerbit', 150)->nullable();
                $table->string('nomor_sertifikat', 100)->nullable();
                $table->date('tanggal_terbit')->nullable();
                $table->date('tanggal_berlaku_sampai')->nullable();
                $table->string('file_path', 255);
                $table->string('file_name', 255)->nullable();
                $table->text('keterangan')->nullable();
                $table->timestamps();

                $table->index(['pegawai_id', 'kategori']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sertifikasi_staffs');
        Schema::dropIfExists('potongan_pegawais');

        if (Schema::hasTable('payroll_items')) {
            Schema::table('payroll_items', function (Blueprint $table): void {
                $drop = array_values(array_filter(
                    ['potongan_kegiatan', 'potongan_sumbangan'],
                    fn (string $col) => Schema::hasColumn('payroll_items', $col)
                ));
                if ($drop !== []) {
                    $table->dropColumn($drop);
                }
            });
        }

        if (Schema::hasTable('pegawai_payroll_profiles')) {
            Schema::table('pegawai_payroll_profiles', function (Blueprint $table): void {
                $drop = array_values(array_filter(
                    ['potongan_kegiatan', 'potongan_sumbangan'],
                    fn (string $col) => Schema::hasColumn('pegawai_payroll_profiles', $col)
                ));
                if ($drop !== []) {
                    $table->dropColumn($drop);
                }
            });
        }
    }
};
