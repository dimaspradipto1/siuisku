<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        DB::table('roles')->where('kode', 'keuangan_bauk')->update([
            'nama' => 'Keuangan',
            'updated_at' => now(),
        ]);

        DB::table('roles')->where('kode', 'staff')->update([
            'nama' => 'Staff',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // No-op
    }
};
