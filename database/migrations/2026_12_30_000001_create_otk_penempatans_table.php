<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('otk_settings')) {
            Schema::create('otk_settings', function (Blueprint $table): void {
                $table->id();
                $table->string('judul', 255)->default('NAMA-NAMA PENEMPATAN ORGANISASI DAN TATA KERJA (OTK)');
                $table->string('subjudul', 255)->default('UNIVERSITAS IBNU SINA TAHUN 2024 - 2029');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('otk_penempatans')) {
            Schema::create('otk_penempatans', function (Blueprint $table): void {
                $table->id();
                $table->unsignedTinyInteger('group_no')->default(1);
                $table->string('unit_label', 180);
                $table->string('tanggung_jawab', 180)->nullable();
                $table->string('koordinasi', 180)->nullable();
                $table->string('unsur_pelaksana', 220)->nullable();
                $table->string('jabatan_label', 220);
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('atasan_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
                $table->foreignId('jenis_jabatan_struktural_id')->nullable()->constrained('jenis_jabatan_strukturals')->nullOnDelete();
                $table->unsignedInteger('urutan')->default(0);
                $table->timestamps();

                $table->index(['group_no', 'urutan']);
                $table->index('urutan');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('otk_penempatans');
        Schema::dropIfExists('otk_settings');
    }
};
