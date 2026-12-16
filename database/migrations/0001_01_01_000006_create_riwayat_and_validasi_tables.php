<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('jenis_validasis')) {
            Schema::create('jenis_validasis', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 15)->unique();
            $table->string('nama', 100);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('setting_validasi_steps')) {
            Schema::create('setting_validasi_steps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jenis_validasi_id')
                ->constrained('jenis_validasis')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('urutan');
            $table->string('nama', 120);
            $table->foreignId('role_id')
                ->nullable()
                ->constrained('roles')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['jenis_validasi_id', 'urutan']);
            });
        }

        if (! Schema::hasTable('jenis_riwayats')) {
            Schema::create('jenis_riwayats', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('kategori', 60);
            $table->string('nama', 100);
            $table->unsignedTinyInteger('urutan_kategori')->default(1);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('riwayat_pegawais')) {
            Schema::create('riwayat_pegawais', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pegawai_id')
                ->constrained('pegawais')
                ->cascadeOnDelete();
            $table->foreignId('jenis_riwayat_id')
                ->constrained('jenis_riwayats')
                ->cascadeOnDelete();
            $table->string('judul', 180);
            $table->text('keterangan')->nullable();
            $table->date('tanggal_pengajuan')->nullable();
            $table->string('status', 20)->default('draft');
            $table->text('catatan_validasi')->nullable();
            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['jenis_riwayat_id', 'status']);
            $table->index(['pegawai_id', 'status']);
            });
        }

        if (! Schema::hasTable('riwayat_homebases')) {
            Schema::create('riwayat_homebases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pegawai_id')
                ->constrained('pegawais')
                ->cascadeOnDelete();
            $table->foreignId('homebase_unit_id')
                ->constrained('unit_kerjas')
                ->cascadeOnDelete();
            $table->date('tmt_tugas');
            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->string('file_sk', 255)->nullable();
            $table->text('keterangan')->nullable();
            $table->date('tanggal_diajukan')->nullable();
            $table->string('status', 20)->default('diajukan'); // draft, diajukan, disetujui, ditolak
            $table->text('catatan_validasi')->nullable();
            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['status']);
            $table->index(['pegawai_id', 'status']);
            });
        }

        if (! Schema::hasTable('riwayat_pangkats')) {
            Schema::create('riwayat_pangkats', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pegawai_id')
                ->constrained('pegawais')
                ->cascadeOnDelete();
            $table->foreignId('pangkat_id')
                ->constrained('pangkats')
                ->cascadeOnDelete();
            $table->foreignId('jenis_sk_id')
                ->nullable()
                ->constrained('jenis_sks')
                ->nullOnDelete();
            $table->date('tmt_pangkat');
            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->string('file_pangkat', 255)->nullable();
            $table->unsignedTinyInteger('masa_kerja_tahun')->default(0);
            $table->unsignedTinyInteger('masa_kerja_bulan')->default(0);
            $table->text('keterangan')->nullable();
            $table->date('tanggal_diajukan')->nullable();
            $table->string('status', 20)->default('diajukan'); // draft, diajukan, disetujui, ditolak, ditangguhkan
            $table->text('catatan_validasi')->nullable();
            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['status']);
            $table->index(['pegawai_id', 'status']);
            });
        }

        if (! Schema::hasTable('riwayat_klasifikasi_sdms')) {
            Schema::create('riwayat_klasifikasi_sdms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pegawai_id')
                ->constrained('pegawais')
                ->cascadeOnDelete();
            $table->foreignId('klasifikasi_sdm_id')
                ->constrained('klasifikasi_sdms')
                ->cascadeOnDelete();
            $table->date('tmt_jabatan');
            $table->date('tanggal_sk')->nullable();
            $table->string('nomor_sk', 100)->nullable();
            $table->string('file_jabatan', 255)->nullable();
            $table->text('keterangan')->nullable();
            $table->date('tanggal_diajukan')->nullable();
            $table->string('status', 20)->default('diajukan'); // draft, diajukan, disetujui, ditolak, ditangguhkan
            $table->text('catatan_validasi')->nullable();
            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['status']);
            $table->index(['pegawai_id', 'status']);
            });
        }

        if (! Schema::hasTable('riwayat_jabatan_fungsionals')) {
            Schema::create('riwayat_jabatan_fungsionals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pegawai_id')
                ->constrained('pegawais')
                ->cascadeOnDelete();
            $table->foreignId('jabatan_fungsional_id')
                ->constrained('jabatan_fungsionals')
                ->cascadeOnDelete();
            $table->date('tmt_jabatan');
            $table->date('tanggal_sk')->nullable();
            $table->string('nomor_sk', 100)->nullable();
            $table->string('file_jabatan', 255)->nullable();
            $table->decimal('angka_kredit', 8, 2)->nullable();
            $table->text('keterangan')->nullable();
            $table->date('tanggal_diajukan')->nullable();
            $table->string('status', 20)->default('diajukan'); // draft, diajukan, disetujui, ditolak
            $table->text('catatan_validasi')->nullable();
            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['status']);
            $table->index(['pegawai_id', 'status']);
            });
        }

        if (! Schema::hasTable('riwayat_jabatan_strukturals')) {
            Schema::create('riwayat_jabatan_strukturals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pegawai_id')
                ->constrained('pegawais')
                ->cascadeOnDelete();
            $table->foreignId('jabatan_struktural_id')
                ->constrained('jabatan_strukturals')
                ->cascadeOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->string('file_jabatan', 255)->nullable();
            $table->text('keterangan')->nullable();
            $table->date('tanggal_diajukan')->nullable();
            $table->string('status', 20)->default('diajukan'); // draft, diajukan, disetujui, ditolak
            $table->text('catatan_validasi')->nullable();
            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['status']);
            $table->index(['pegawai_id', 'status']);
            });
        }

        if (! Schema::hasTable('riwayat_hubungan_kerjas')) {
            Schema::create('riwayat_hubungan_kerjas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pegawai_id')
                ->constrained('pegawais')
                ->cascadeOnDelete();
            $table->foreignId('hubungan_kerja_id')
                ->constrained('hubungan_kerjas')
                ->cascadeOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->string('file_hubungan_kerja', 255)->nullable();
            $table->text('keterangan')->nullable();
            $table->date('tanggal_diajukan')->nullable();
            $table->string('status', 20)->default('diajukan'); // draft, diajukan, disetujui, ditolak
            $table->text('catatan_validasi')->nullable();
            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['status']);
            $table->index(['pegawai_id', 'status']);
            });
        }

        if (! Schema::hasTable('riwayat_pendidikan_formals')) {
            Schema::create('riwayat_pendidikan_formals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pegawai_id')
                ->constrained('pegawais')
                ->cascadeOnDelete();
            $table->foreignId('jenjang_pendidikan_id')
                ->constrained('jenjang_pendidikans')
                ->cascadeOnDelete();
            $table->foreignId('perguruan_tinggi_id')
                ->nullable()
                ->constrained('perguruan_tinggis')
                ->nullOnDelete();
            $table->foreignId('prodi_perguruan_tinggi_id')
                ->nullable()
                ->constrained('prodi_perguruan_tinggis')
                ->nullOnDelete();
            $table->foreignId('gelar_akademik_id')
                ->nullable()
                ->constrained('gelar_akademiks')
                ->nullOnDelete();
            $table->string('nama_institusi', 180);
            $table->string('program_studi', 150)->nullable();
            $table->unsignedSmallInteger('tahun_masuk')->nullable();
            $table->unsignedSmallInteger('tahun_lulus')->nullable();
            $table->string('no_ijazah', 100)->nullable();
            $table->date('tanggal_ijazah')->nullable();
            $table->string('file_ijazah', 255)->nullable();
            $table->decimal('ipk', 4, 2)->nullable();
            $table->text('keterangan')->nullable();
            $table->date('tanggal_diajukan')->nullable();
            $table->string('status', 20)->default('diajukan'); // draft, diajukan, disetujui, ditolak, ditangguhkan
            $table->text('catatan_validasi')->nullable();
            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['status']);
            $table->index(['pegawai_id', 'status']);
            });
        }

        if (! Schema::hasTable('riwayat_diklats')) {
            Schema::create('riwayat_diklats', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pegawai_id')
                ->constrained('pegawais')
                ->cascadeOnDelete();
            $table->string('nama_diklat', 200);
            $table->string('jenis_diklat', 80);
            $table->string('penyelenggara', 200);
            $table->unsignedSmallInteger('tahun');
            $table->unsignedSmallInteger('jumlah_jam')->nullable();
            $table->string('nomor_sertifikat', 100)->nullable();
            $table->date('tanggal_sertifikat')->nullable();
            $table->string('file_sertifikat', 255)->nullable();
            $table->text('keterangan')->nullable();
            $table->date('tanggal_diajukan')->nullable();
            $table->string('status', 20)->default('diajukan'); // draft, diajukan, disetujui, ditolak, ditangguhkan
            $table->text('catatan_validasi')->nullable();
            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['status']);
            $table->index(['pegawai_id', 'status']);
            });
        }

        if (! Schema::hasTable('riwayat_pekerjaans')) {
            Schema::create('riwayat_pekerjaans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pegawai_id')
                ->constrained('pegawais')
                ->cascadeOnDelete();
            $table->foreignId('pekerjaan_id')
                ->nullable()
                ->constrained('pekerjaans')
                ->nullOnDelete();
            $table->string('nama_instansi', 180);
            $table->string('jenis_pekerjaan', 120);
            $table->string('jabatan', 120)->nullable();
            $table->string('area_pekerjaan', 40)->default('Dalam Negeri'); // Dalam Negeri / Luar Negeri
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('file_pendukung', 255)->nullable();
            $table->text('keterangan')->nullable();
            $table->date('tanggal_diajukan')->nullable();
            $table->string('status', 20)->default('diajukan'); // draft, diajukan, disetujui, ditolak, ditangguhkan
            $table->text('catatan_validasi')->nullable();
            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['status']);
            $table->index(['pegawai_id', 'status']);
            });
        }

        if (! Schema::hasTable('riwayat_penghargaans')) {
            Schema::create('riwayat_penghargaans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawais')->cascadeOnDelete();
            $table->foreignId('jenis_penghargaan_id')
                ->nullable()
                ->constrained('jenis_penghargaans')
                ->nullOnDelete();
            $table->date('tanggal_penghargaan');
            $table->string('nama_penghargaan', 255);
            $table->string('no_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('file_penghargaan', 255)->nullable();
            $table->timestamps();

            $table->index('tanggal_penghargaan');
            });
        }

        if (! Schema::hasTable('riwayat_pelanggarans')) {
            Schema::create('riwayat_pelanggarans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawais')->cascadeOnDelete();
            $table->foreignId('jenis_pelanggaran_id')
                ->constrained('jenis_pelanggarans')
                ->restrictOnDelete();
            $table->date('tanggal_pelanggaran');
            $table->string('no_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('file_pelanggaran', 255)->nullable();
            $table->timestamps();

            $table->index('tanggal_pelanggaran');
            });
        }

        if (! Schema::hasTable('pengajuan_approval_logs')) {
            Schema::create('pengajuan_approval_logs', function (Blueprint $table): void {
            $table->id();
                $table->string('approvable_type');
                $table->unsignedBigInteger('approvable_id');
                $table->unsignedTinyInteger('step_order')->default(1);
                $table->string('step_name', 150);
                $table->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
                $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 30);
                $table->text('catatan')->nullable();
                $table->timestamp('acted_at');
                $table->timestamps();

                $table->index(['approvable_type', 'approvable_id'], 'idx_pengajuan_approval_morph');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_approval_logs');
        Schema::dropIfExists('riwayat_pelanggarans');
        Schema::dropIfExists('riwayat_penghargaans');
        Schema::dropIfExists('riwayat_pekerjaans');
        Schema::dropIfExists('riwayat_diklats');
        Schema::dropIfExists('riwayat_pendidikan_formals');
        Schema::dropIfExists('riwayat_hubungan_kerjas');
        Schema::dropIfExists('riwayat_jabatan_strukturals');
        Schema::dropIfExists('riwayat_jabatan_fungsionals');
        Schema::dropIfExists('riwayat_klasifikasi_sdms');
        Schema::dropIfExists('riwayat_pangkats');
        Schema::dropIfExists('riwayat_homebases');
        Schema::dropIfExists('riwayat_pegawais');
        Schema::dropIfExists('jenis_riwayats');
        Schema::dropIfExists('setting_validasi_steps');
        Schema::dropIfExists('jenis_validasis');
    }
};
