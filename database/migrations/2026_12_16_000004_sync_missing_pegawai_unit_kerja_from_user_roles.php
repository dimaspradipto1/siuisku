<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        if (! Schema::hasTable('pegawais') || ! Schema::hasTable('user_roles')) {
            return;
        }

        $pegawais = DB::table('pegawais')
            ->whereNull('unit_kerja_id')
            ->whereNotNull('user_id')
            ->get(['id', 'user_id']);

        foreach ($pegawais as $peg) {
            $unitId = DB::table('user_roles')
                ->where('user_id', $peg->user_id)
                ->whereNotNull('unit_kerja_id')
                ->orderBy('id')
                ->value('unit_kerja_id');

            if ($unitId) {
                DB::table('pegawais')
                    ->where('id', $peg->id)
                    ->update([
                        'unit_kerja_id' => $unitId,
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        // Data backfill only; no destructive rollback.
    }
};
