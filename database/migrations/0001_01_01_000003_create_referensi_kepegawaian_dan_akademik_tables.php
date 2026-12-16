<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('unit_kerjas')) {
            Schema::create('unit_kerjas', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150);
            $table->string('jenis', 30)->default('unit');
            $table->foreignId('parent_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->unsignedInteger('urutan')->default(999);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('jenis_jabatan_strukturals')) {
            Schema::create('jenis_jabatan_strukturals', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->unsignedInteger('urutan')->default(999);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('jabatan_strukturals')) {
            Schema::create('jabatan_strukturals', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150);
            $table->foreignId('jenis_jabatan_struktural_id')->nullable()->constrained('jenis_jabatan_strukturals')->nullOnDelete();
            $table->string('singkatan', 50)->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('jabatan_strukturals')->nullOnDelete();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->string('email', 150)->nullable();
            $table->string('eselon', 30)->nullable();
            $table->string('pangkat_min', 50)->nullable();
            $table->string('pangkat_max', 50)->nullable();
            $table->decimal('beban_sks', 5, 2)->nullable();
            $table->boolean('is_pimpinan')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('keterangan')->nullable();
            $table->unsignedInteger('urutan')->default(999);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('status_aktifs')) {
            Schema::create('status_aktifs', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->boolean('status_keluar')->default(false);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('hubungan_kerjas')) {
            Schema::create('hubungan_kerjas', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->boolean('status_aktif')->default(true);
            $table->boolean('pegawai_tetap')->default(false);
            $table->string('jenis_asn', 30)->default('Non ASN');
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('jenis_sks')) {
            Schema::create('jenis_sks', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('pangkats')) {
            Schema::create('pangkats', function (Blueprint $table): void {
            $table->id();
            $table->string('pangkat', 20)->unique();
            $table->string('nama_golongan', 150);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('jenis_kenaikan_pangkats')) {
            Schema::create('jenis_kenaikan_pangkats', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('klasifikasi_sdms')) {
            Schema::create('klasifikasi_sdms', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->string('jenis_jabatan', 50)->default('Dosen');
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('jabatan_fungsionals')) {
            Schema::create('jabatan_fungsionals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('klasifikasi_sdm_id')
                ->constrained('klasifikasi_sdms')
                ->cascadeOnDelete();
            $table->string('kode', 20);
            $table->string('nama', 150);
            $table->foreignId('pangkat_id')
                ->nullable()
                ->constrained('pangkats')
                ->nullOnDelete();
            $table->unsignedInteger('angka_kredit')->default(0);
            $table->unsignedSmallInteger('usia_pensiun')->default(65);
            $table->string('referensi_sister', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['klasifikasi_sdm_id', 'kode']);
            });
        }

        if (! Schema::hasTable('eselons')) {
            Schema::create('eselons', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('rumpun_bidang_ilmus')) {
            Schema::create('rumpun_bidang_ilmus', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 180);
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('rumpun_bidang_ilmus')
                ->nullOnDelete();
            $table->unsignedTinyInteger('level')->default(0);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('gelar_akademiks')) {
            Schema::create('gelar_akademiks', function (Blueprint $table): void {
            $table->id();
            $table->string('gelar', 30)->unique();
            $table->string('nama', 150);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('jenis_sertifikasis')) {
            Schema::create('jenis_sertifikasis', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->string('kategori', 100)->default('Sertifikasi Kompetensi');
            $table->boolean('is_system')->default(false);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('jenis_tes')) {
            Schema::create('jenis_tes', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->decimal('nilai_minimal', 8, 2)->nullable();
            $table->decimal('nilai_maksimal', 8, 2)->nullable();
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('jenis_pkms')) {
            Schema::create('jenis_pkms', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('output_penelitians')) {
            Schema::create('output_penelitians', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('jenis_penghargaans')) {
            Schema::create('jenis_penghargaans', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('jenis_pelanggarans')) {
            Schema::create('jenis_pelanggarans', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('jenis_luarans')) {
            Schema::create('jenis_luarans', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_luarans');
        Schema::dropIfExists('jenis_pelanggarans');
        Schema::dropIfExists('jenis_penghargaans');
        Schema::dropIfExists('output_penelitians');
        Schema::dropIfExists('jenis_pkms');
        Schema::dropIfExists('jenis_tes');
        Schema::dropIfExists('jenis_sertifikasis');
        Schema::dropIfExists('gelar_akademiks');
        Schema::dropIfExists('rumpun_bidang_ilmus');
        Schema::dropIfExists('eselons');
        Schema::dropIfExists('jabatan_fungsionals');
        Schema::dropIfExists('klasifikasi_sdms');
        Schema::dropIfExists('jenis_kenaikan_pangkats');
        Schema::dropIfExists('pangkats');
        Schema::dropIfExists('jenis_sks');
        Schema::dropIfExists('hubungan_kerjas');
        Schema::dropIfExists('status_aktifs');
        Schema::dropIfExists('jabatan_strukturals');
        Schema::dropIfExists('jenis_jabatan_strukturals');
        Schema::dropIfExists('unit_kerjas');
    }
};
