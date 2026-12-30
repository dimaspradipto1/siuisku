<?php

namespace App\Services;

use App\Models\JenisCuti;
use App\Models\Pegawai;
use App\Models\PeriodeCuti;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class JatahCutiAutoSyncService
{
    /**
     * Pastikan periode cuti tahun berjalan dan jatah cuti tahunan (12 hari)
     * tersedia otomatis untuk seluruh pegawai aktif setiap pergantian tahun.
     */
    public function syncCurrentYear(?int $year = null): int
    {
        if (
            ! Schema::hasTable('periode_cutis')
            || ! Schema::hasTable('jenis_cutis')
            || ! Schema::hasTable('jatah_cutis')
            || ! Schema::hasTable('pegawais')
        ) {
            return 0;
        }

        $annualType = JenisCuti::query()
            ->where('kode', JenisCuti::KODE_TAHUNAN)
            ->first();

        if ($annualType === null || (float) $annualType->standar_cuti <= 0) {
            return 0;
        }

        $hasActivePegawai = $this->activePegawaiQuery()->exists();
        if (! $hasActivePegawai) {
            return 0;
        }

        $targetYear = $year ?? (int) now('Asia/Jakarta')->year;

        $periodeCuti = PeriodeCuti::query()
            ->whereDate('tanggal_mulai', '<=', "{$targetYear}-12-31")
            ->whereDate('tanggal_selesai', '>=', "{$targetYear}-01-01")
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->first();

        if ($periodeCuti === null) {
            $periodeCuti = PeriodeCuti::firstOrCreate(
                ['kode' => "PC-{$targetYear}"],
                [
                    'nama' => "Periode Cuti {$targetYear}",
                    'tanggal_mulai' => "{$targetYear}-01-01",
                    'tanggal_selesai' => "{$targetYear}-12-31",
                ],
            );
        }

        return $this->syncForPeriod($periodeCuti->id, $annualType);
    }

    /**
     * Generate jatah cuti tahunan untuk seluruh pegawai aktif yang belum
     * memiliki jatah pada periode tertentu (tidak menimpa data yang sudah ada).
     */
    public function syncForPeriod(int $periodeCutiId, ?JenisCuti $annualType = null, ?int $unitKerjaId = null): int
    {
        $annualType ??= JenisCuti::query()
            ->where('kode', JenisCuti::KODE_TAHUNAN)
            ->first();

        if ($annualType === null || (float) $annualType->standar_cuti <= 0) {
            return 0;
        }

        $kuotaStandar = min(
            (float) PengajuanCutiService::MAX_ANNUAL_CUTI_HARI,
            (float) $annualType->standar_cuti,
        );

        $missingPegawaiQuery = $this->activePegawaiQuery($unitKerjaId)
            ->whereNotExists(function ($sub) use ($periodeCutiId, $annualType): void {
                $sub->select(DB::raw(1))
                    ->from('jatah_cutis')
                    ->whereColumn('jatah_cutis.pegawai_id', 'pegawais.id')
                    ->where('jatah_cutis.periode_cuti_id', $periodeCutiId)
                    ->where('jatah_cutis.jenis_cuti_id', $annualType->id);
            });

        $created = 0;
        $now = now()->toDateTimeString();

        DB::transaction(function () use ($missingPegawaiQuery, $periodeCutiId, $annualType, $kuotaStandar, $now, &$created): void {
            $missingPegawaiQuery->select('id')->chunkById(500, function ($pegawais) use ($periodeCutiId, $annualType, $kuotaStandar, $now, &$created): void {
                $rows = [];
                foreach ($pegawais as $pegawai) {
                    $rows[] = [
                        'pegawai_id' => $pegawai->id,
                        'periode_cuti_id' => $periodeCutiId,
                        'jenis_cuti_id' => $annualType->id,
                        'jumlah_cuti' => $kuotaStandar,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($rows !== []) {
                    $created += DB::table('jatah_cutis')->insertOrIgnore($rows);
                }
            });
        });

        return $created;
    }

    /**
     * @return Builder<Pegawai>
     */
    private function activePegawaiQuery(?int $unitKerjaId = null): Builder
    {
        return Pegawai::query()
            ->where(function (Builder $query): void {
                $query->whereNull('status_aktif_id')
                    ->orWhereHas('statusAktif', function (Builder $statusQuery): void {
                        $statusQuery->where('status_keluar', false);
                    });
            })
            ->when($unitKerjaId, function (Builder $query, int $id): void {
                $query->where('unit_kerja_id', $id);
            });
    }
}
