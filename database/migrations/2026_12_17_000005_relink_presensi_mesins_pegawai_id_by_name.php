<?php

use App\Services\PresensiMesinImportService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        PresensiMesinImportService::relinkAllExistingLogs();
    }

    public function down(): void
    {
        // Tidak perlu rollback relasi pegawai_id pada log presensi mesin
    }
};
