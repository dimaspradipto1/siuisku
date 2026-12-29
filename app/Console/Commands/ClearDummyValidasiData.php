<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ClearDummyValidasiData extends Command
{
    protected $signature = 'validasi:clear-dummy';

    protected $description = 'Menghapus seluruh data dummy hasil seeder pada tabel Validasi Data (Riwayat Kepegawaian, Kualifikasi, dan Monitoring Validasi)';

    /** @var array<int, string> */
    private const TABLES = [
        'riwayat_homebases',
        'riwayat_pangkats',
        'riwayat_klasifikasi_sdms',
        'riwayat_jabatan_fungsionals',
        'riwayat_jabatan_strukturals',
        'riwayat_hubungan_kerjas',
        'riwayat_pendidikan_formals',
        'riwayat_diklats',
        'riwayat_pekerjaans',
        'riwayat_pegawais',
    ];

    public function handle(): int
    {
        $totalDeleted = 0;

        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $count = DB::table($table)->count();
            if ($count > 0) {
                DB::table($table)->delete();
                $totalDeleted += $count;
                $this->line(" - {$table}: {$count} baris dihapus");
            } else {
                $this->line(" - {$table}: sudah kosong (0 baris)");
            }
        }

        $this->info("Selesai. Total {$totalDeleted} data dummy validasi berhasil dihapus.");

        return self::SUCCESS;
    }
}
