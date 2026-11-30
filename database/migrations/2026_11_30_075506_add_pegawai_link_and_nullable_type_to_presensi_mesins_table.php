<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('presensi_mesins', function (Blueprint $table) {
            $table->foreignId('pegawai_id')->nullable()->after('id')->constrained('pegawais')->nullOnDelete();
            $table->string('tipe_absensi', 100)->nullable()->change();
        });

        DB::table('presensi_mesins')->orderBy('id')->chunkById(500, function ($records): void {
            $pegawaiIds = $records->pluck('finger_id')
                ->filter(fn (string $fingerId): bool => filter_var($fingerId, FILTER_VALIDATE_INT) !== false)
                ->map(fn (string $fingerId): int => (int) $fingerId)
                ->unique()
                ->values();

            if ($pegawaiIds->isEmpty()) {
                return;
            }

            $pegawaiIdMap = DB::table('pegawais')
                ->whereIn('id', $pegawaiIds)
                ->pluck('id', 'id');

            foreach ($records->groupBy(fn (object $record) => $pegawaiIdMap[(int) $record->finger_id] ?? null) as $pegawaiId => $matchedRecords) {
                if ($pegawaiId === '') {
                    continue;
                }

                DB::table('presensi_mesins')
                    ->whereNull('pegawai_id')
                    ->whereIn('id', $matchedRecords->pluck('id'))
                    ->update(['pegawai_id' => $pegawaiId]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('presensi_mesins')
            ->whereNull('tipe_absensi')
            ->update(['tipe_absensi' => 'Tidak diketahui']);

        Schema::table('presensi_mesins', function (Blueprint $table) {
            $table->string('tipe_absensi', 100)->nullable(false)->change();
            $table->dropConstrainedForeignId('pegawai_id');
        });
    }
};
