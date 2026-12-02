<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_pajaks', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique(); // TK/0, TK/1, ..., K/3
            $table->string('nama', 100);
            $table->enum('kategori_ter', ['A', 'B', 'C']); // PP 58/2023
            $table->unsignedBigInteger('ptkp_tahunan')->default(0);
            $table->string('keterangan', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tarif_ter_bulanans', function (Blueprint $table) {
            $table->id();
            $table->enum('kategori_ter', ['A', 'B', 'C'])->index();
            $table->unsignedBigInteger('batas_bawah');
            $table->unsignedBigInteger('batas_atas')->nullable();
            $table->decimal('tarif_persen', 5, 2); // e.g. 0.25 .. 34.00
            $table->timestamps();

            $table->unique(['kategori_ter', 'batas_bawah']);
        });

        Schema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150);
            $table->enum('metode_pembayaran', ['transfer_bank', 'tunai', 'campuran'])->default('transfer_bank');
            $table->string('nama_bank', 100)->nullable();
            $table->string('no_rekening', 60)->nullable();
            $table->string('atas_nama', 150)->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('komponen_gajis', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150);
            $table->enum('jenis', ['pendapatan', 'potongan']);
            $table->enum('sifat', ['tetap', 'variabel'])->default('tetap');
            $table->enum('metode_hitung', ['skala_gp', 'persentase', 'nominal_tetap', 'rumus_sistem', 'manual'])->default('nominal_tetap');
            $table->decimal('nilai_default', 15, 2)->default(0);
            $table->boolean('kena_pajak')->default(true);
            $table->boolean('masuk_bpjs')->default(false);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('keterangan', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('skala_gaji_pokoks', function (Blueprint $table) {
            $table->id();
            $table->string('jenjang_pendidikan', 30); // SMA/SMK, D3, S1, S2, S3
            $table->unsignedTinyInteger('masa_kerja_tahun'); // 0, 2, 4, ..., 30
            $table->unsignedBigInteger('gaji_pokok');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['jenjang_pendidikan', 'masa_kerja_tahun']);
        });

        Schema::create('level_tunjangan_strukturals', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('level')->unique(); // 1..9
            $table->string('nama', 120);
            $table->unsignedBigInteger('tunjangan_bulanan')->default(0);
            $table->decimal('koefisien_fungsional', 4, 2)->default(1.00); // 1.25 .. 0.65
            $table->string('cakupan_jabatan', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tunjangan_fungsional_dosens', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 100); // Tenaga Pengajar, Asisten Ahli, Lektor, Lektor Kepala, Guru Besar
            $table->unsignedBigInteger('tunjangan_dasar')->default(0);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('potongan_rutins', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150);
            $table->enum('cakupan', ['semua_pegawai', 'tertentu'])->default('semua_pegawai');
            $table->enum('tipe_nilai', ['nominal', 'persentase'])->default('nominal');
            $table->decimal('nilai', 15, 2)->default(0);
            $table->string('keterangan', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('jenis_pinjamans', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150);
            $table->string('sumber_pinjaman', 100)->nullable(); // Yayasan, Bank, Koperasi
            $table->unsignedSmallInteger('maks_tenor_bulan')->nullable();
            $table->decimal('bunga_persen', 5, 2)->default(0);
            $table->string('keterangan', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('periode_payrolls', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique(); // 2026-12
            $table->string('nama', 100); // Payroll Desember 2026
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan'); // 1..12
            $table->date('tanggal_mulai'); // 25 bulan sebelumnya
            $table->date('tanggal_selesai'); // 25 bulan berjalan
            $table->date('tanggal_bayar')->nullable();
            $table->foreignId('sumber_dana_id')->nullable()->constrained('sumber_danas')->nullOnDelete();
            $table->enum('status', ['draft', 'simulasi', 'disetujui', 'final', 'dibayarkan'])->default('draft');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['tahun', 'bulan']);
        });

        Schema::create('parameter_payrolls', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('umk_minimum')->default(5357982);
            $table->unsignedBigInteger('batas_bruto_maks')->default(15000000);
            $table->decimal('kenaikan_berkala_persen', 5, 2)->default(2.00);
            $table->unsignedTinyInteger('maks_masa_kerja_tahun')->default(30);
            $table->decimal('tunj_pasangan_persen', 5, 2)->default(10.00);
            $table->decimal('tunj_anak_persen', 5, 2)->default(2.00);
            $table->unsignedTinyInteger('maks_jumlah_anak')->default(2);
            $table->decimal('tunj_fungsional_tendik_persen', 5, 2)->default(2.00);
            $table->enum('basis_bpjs', ['gp_tunjangan_tetap', 'bruto'])->default('gp_tunjangan_tetap');
            $table->decimal('jht_pegawai_persen', 5, 2)->default(2.00);
            $table->decimal('jp_pegawai_persen', 5, 2)->default(1.00);
            $table->unsignedBigInteger('batas_upah_jp')->default(11086300);
            $table->decimal('bpjs_kes_pegawai_persen', 5, 2)->default(1.00);
            $table->unsignedBigInteger('batas_upah_bpjs_kes')->default(12000000);
            $table->unsignedBigInteger('bpjs_kes_staf_tetap')->default(45000);
            $table->decimal('jkk_pemberi_kerja_persen', 5, 2)->default(0.24);
            $table->decimal('jkm_pemberi_kerja_persen', 5, 2)->default(0.30);
            $table->decimal('bpjs_kes_pemberi_kerja_persen', 5, 2)->default(4.00);
            $table->enum('metode_pph21', ['gross', 'gross_up', 'ditanggung_yayasan'])->default('gross');
            $table->unsignedBigInteger('potongan_alpa_per_hari')->default(100000);
            $table->unsignedBigInteger('potongan_terlambat_per_kejadian')->default(25000);
            $table->unsignedTinyInteger('cutoff_tanggal')->default(25);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parameter_payrolls');
        Schema::dropIfExists('periode_payrolls');
        Schema::dropIfExists('jenis_pinjamans');
        Schema::dropIfExists('potongan_rutins');
        Schema::dropIfExists('tunjangan_fungsional_dosens');
        Schema::dropIfExists('level_tunjangan_strukturals');
        Schema::dropIfExists('skala_gaji_pokoks');
        Schema::dropIfExists('komponen_gajis');
        Schema::dropIfExists('sumber_danas');
        Schema::dropIfExists('tarif_ter_bulanans');
        Schema::dropIfExists('status_pajaks');
    }
};
