<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawai_payroll_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->unique()->constrained('pegawais')->cascadeOnDelete();
            $table->string('jenjang_pendidikan', 30)->default('S1'); // SMA/SMK, D3, S1, S2, S3
            $table->date('tmt_kerja')->nullable();
            $table->foreignId('status_pajak_id')->nullable()->constrained('status_pajaks')->nullOnDelete();
            $table->foreignId('level_struktural_id')->nullable()->constrained('level_tunjangan_strukturals')->nullOnDelete();
            $table->foreignId('tunjangan_fungsional_dosen_id')->nullable()->constrained('tunjangan_fungsional_dosens')->nullOnDelete();
            $table->foreignId('sumber_dana_id')->nullable()->constrained('sumber_danas')->nullOnDelete();
            $table->boolean('status_kawin')->default(false);
            $table->unsignedTinyInteger('jumlah_anak')->default(0);
            $table->unsignedBigInteger('tunjangan_transport')->default(200000);
            $table->unsignedBigInteger('tunjangan_rumah')->default(200000);
            $table->unsignedBigInteger('potongan_infaq')->default(0);
            $table->boolean('ikut_bpjs')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pinjaman_pegawais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawais')->cascadeOnDelete();
            $table->foreignId('jenis_pinjaman_id')->constrained('jenis_pinjamans')->restrictOnDelete();
            $table->date('tanggal_pinjam');
            $table->string('mulai_potong_periode', 7)->nullable(); // YYYY-MM
            $table->unsignedBigInteger('pokok_pinjaman');
            $table->unsignedSmallInteger('tenor_bulan')->default(12);
            $table->unsignedBigInteger('cicilan_per_bulan');
            $table->unsignedBigInteger('total_terbayar')->default(0);
            $table->unsignedBigInteger('sisa_pinjaman');
            $table->enum('status', ['aktif', 'lunas', 'dibatalkan'])->default('aktif');
            $table->string('catatan', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_payroll_id')->constrained('periode_payrolls')->cascadeOnDelete();
            $table->foreignId('pegawai_id')->constrained('pegawais')->cascadeOnDelete();
            $table->foreignId('sumber_dana_id')->nullable()->constrained('sumber_danas')->nullOnDelete();

            // Snapshot metadata pegawai saat generate
            $table->string('nip', 30)->nullable();
            $table->string('nama_pegawai', 200);
            $table->string('unit_kerja_nama', 150)->nullable();
            $table->string('jenjang_pendidikan', 30)->default('S1');
            $table->unsignedTinyInteger('masa_kerja_tahun')->default(0);
            $table->string('status_pajak_kode', 10)->default('TK/0');
            $table->string('kategori_ter', 2)->default('A');
            $table->unsignedTinyInteger('level_struktural')->default(9);

            // Pendapatan
            $table->unsignedBigInteger('gaji_pokok')->default(0);
            $table->unsignedBigInteger('tunjangan_struktural')->default(0);
            $table->unsignedBigInteger('tunjangan_fungsional')->default(0);
            $table->unsignedBigInteger('tunjangan_keluarga')->default(0);
            $table->unsignedBigInteger('tunjangan_transport')->default(0);
            $table->unsignedBigInteger('tunjangan_rumah')->default(0);
            $table->unsignedBigInteger('insentif')->default(0);
            $table->unsignedBigInteger('penghasilan_bruto')->default(0);

            // Premi pemberi kerja (objek bruto PPh 21, tidak mengurangi THP)
            $table->unsignedBigInteger('premi_jkk_pemberi_kerja')->default(0);
            $table->unsignedBigInteger('premi_jkm_pemberi_kerja')->default(0);
            $table->unsignedBigInteger('bpjs_kes_pemberi_kerja')->default(0);
            $table->unsignedBigInteger('bruto_pph21')->default(0);

            // Potongan statutori
            $table->unsignedBigInteger('iuran_jht')->default(0);
            $table->unsignedBigInteger('iuran_jp')->default(0);
            $table->unsignedBigInteger('iuran_bpjs_kes')->default(0);
            $table->decimal('tarif_ter_persen', 5, 2)->default(0);
            $table->unsignedBigInteger('pph21')->default(0);

            // Potongan internal & kehadiran
            $table->unsignedBigInteger('potongan_pengajian')->default(0);
            $table->unsignedBigInteger('potongan_infaq')->default(0);
            $table->unsignedSmallInteger('hari_alpa')->default(0);
            $table->unsignedSmallInteger('kali_terlambat')->default(0);
            $table->unsignedBigInteger('potongan_kehadiran')->default(0);
            $table->unsignedBigInteger('potongan_pinjaman_bank')->default(0);
            $table->unsignedBigInteger('potongan_pinjaman_yayasan')->default(0);
            $table->unsignedBigInteger('potongan_lainnya')->default(0);

            // Totals
            $table->unsignedBigInteger('total_potongan')->default(0);
            $table->bigInteger('take_home_pay')->default(0);
            $table->string('peringatan_umk', 150)->nullable();
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->unique(['periode_payroll_id', 'pegawai_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('pinjaman_pegawais');
        Schema::dropIfExists('pegawai_payroll_profiles');
    }
};
