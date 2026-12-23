<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hari_liburs') && ! Schema::hasColumn('hari_liburs', 'kategori')) {
            Schema::table('hari_liburs', function (Blueprint $table): void {
                $table->string('kategori', 20)->default('nasional')->after('nama'); // nasional, akademik
                $table->index(['kategori', 'tanggal_mulai']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hari_liburs') && Schema::hasColumn('hari_liburs', 'kategori')) {
            Schema::table('hari_liburs', function (Blueprint $table): void {
                $table->dropColumn('kategori');
            });
        }
    }
};
