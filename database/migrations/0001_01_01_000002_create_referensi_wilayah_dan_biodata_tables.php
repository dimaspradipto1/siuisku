<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('negaras')) {
            Schema::create('negaras', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 150);
            $table->string('kode_emis', 20)->nullable();
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('provinsis')) {
            Schema::create('provinsis', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 150);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('kabupaten_kotas')) {
            Schema::create('kabupaten_kotas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('provinsi_id')
                ->constrained('provinsis')
                ->cascadeOnDelete();
            $table->string('kode', 10)->unique();
            $table->string('nama', 150);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('kecamatans')) {
            Schema::create('kecamatans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kabupaten_kota_id')
                ->constrained('kabupaten_kotas')
                ->cascadeOnDelete();
            $table->string('kode', 15)->unique();
            $table->string('nama', 150);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('agamas')) {
            Schema::create('agamas', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 100);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('bahasas')) {
            Schema::create('bahasas', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 100);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('pekerjaans')) {
            Schema::create('pekerjaans', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 150);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('status_pernikahans')) {
            Schema::create('status_pernikahans', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 100);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('jenjang_pendidikans')) {
            Schema::create('jenjang_pendidikans', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 15)->unique();
            $table->string('nama', 150);
            $table->string('nama_en', 150)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('is_perguruan_tinggi')->default(false);
            $table->boolean('is_pasca_sarjana')->default(false);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('perguruan_tinggis')) {
            Schema::create('perguruan_tinggis', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 180);
            $table->string('alamat', 255)->nullable();
            $table->string('no_telp', 30)->nullable();
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('prodi_perguruan_tinggis')) {
            Schema::create('prodi_perguruan_tinggis', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('perguruan_tinggi_id')
                ->constrained('perguruan_tinggis')
                ->cascadeOnDelete();
            $table->foreignId('jenjang_pendidikan_id')
                ->nullable()
                ->constrained('jenjang_pendidikans')
                ->nullOnDelete();
            $table->string('kode', 20);
            $table->string('nama', 180);
            $table->string('alamat', 255)->nullable();
            $table->string('no_telp', 30)->nullable();
            $table->timestamps();

            $table->unique(['perguruan_tinggi_id', 'kode']);
            });
        }

        if (! Schema::hasTable('banks')) {
            Schema::create('banks', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 15)->unique();
            $table->string('nama', 100);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('sukus')) {
            Schema::create('sukus', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('golongan_darahs')) {
            Schema::create('golongan_darahs', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 10)->unique();
            $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('golongan_darahs');
        Schema::dropIfExists('sukus');
        Schema::dropIfExists('banks');
        Schema::dropIfExists('prodi_perguruan_tinggis');
        Schema::dropIfExists('perguruan_tinggis');
        Schema::dropIfExists('jenjang_pendidikans');
        Schema::dropIfExists('status_pernikahans');
        Schema::dropIfExists('pekerjaans');
        Schema::dropIfExists('bahasas');
        Schema::dropIfExists('agamas');
        Schema::dropIfExists('kecamatans');
        Schema::dropIfExists('kabupaten_kotas');
        Schema::dropIfExists('provinsis');
        Schema::dropIfExists('negaras');
    }
};
