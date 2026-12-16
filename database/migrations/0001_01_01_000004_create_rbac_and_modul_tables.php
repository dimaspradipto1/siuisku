<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('moduls')) {
            Schema::create('moduls', function (Blueprint $table): void {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->string('singkatan')->nullable();
            $table->string('icon')->default('bi-grid-fill');
            $table->string('warna', 20)->default('#1e4b94');
            $table->string('warna_bg', 20)->default('#eff6ff');
            $table->string('url')->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('user_moduls')) {
            Schema::create('user_moduls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('modul_id')->constrained('moduls')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'modul_id']);
            });
        }

        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('nama', 100);
            $table->string('scope', 20)->default('self'); // universitas, unit, self
            $table->string('deskripsi')->nullable();
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('modul_kode', 40)->default('simpeg');
            $table->string('menu', 60);
            $table->string('kode', 80)->unique();
            $table->string('nama', 120);
            $table->string('aksi', 20); // view, create, update, delete, approve
            $table->timestamps();
            });
        }

        if (! Schema::hasTable('role_permissions')) {
            Schema::create('role_permissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->unique(['role_id', 'permission_id']);
            });
        }

        if (! Schema::hasTable('user_roles')) {
            Schema::create('user_roles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('modul_id')->constrained('moduls')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->foreignId('jenis_jabatan_struktural_id')->nullable()->constrained('jenis_jabatan_strukturals')->nullOnDelete();
            $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('user_moduls');
        Schema::dropIfExists('moduls');
    }
};
