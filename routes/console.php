<?php

use App\Services\JatahCutiAutoSyncService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('cuti:sync-jatah-tahunan {--year= : Tahun kalender target (default tahun berjalan)}', function (JatahCutiAutoSyncService $service) {
    $year = $this->option('year') ? (int) $this->option('year') : null;
    $created = $service->syncCurrentYear($year);
    $targetYear = $year ?? (int) now('Asia/Jakarta')->year;
    $this->info("Auto-sync jatah cuti tahunan {$targetYear} selesai: {$created} pegawai baru ditambahkan.");
})->purpose('Generate otomatis jatah cuti tahunan (12 hari) untuk seluruh pegawai aktif');

Schedule::command('cuti:sync-jatah-tahunan')->yearlyOn(1, 1, '00:05');
