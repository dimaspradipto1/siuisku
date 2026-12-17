<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tahun_insentifs')) {
            Schema::create('tahun_insentifs', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('tahun')->unique();
                $table->boolean('is_active')->default(true)->index();
                $table->string('keterangan', 200)->nullable();
                $table->timestamps();
            });
        }

        // Seed tahun berjalan + seluruh tahun yang sudah ada di insentif_panitias sebagai aktif
        $years = [(int) now('Asia/Jakarta')->format('Y')];
        if (Schema::hasTable('insentif_panitias')) {
            $existing = DB::table('insentif_panitias')
                ->selectRaw('DISTINCT SUBSTR(periode_kode, 1, 4) as thn')
                ->pluck('thn');

            foreach ($existing as $thn) {
                $y = (int) $thn;
                if ($y >= 2000 && $y <= 2100) {
                    $years[] = $y;
                }
            }
        }

        $now = now();
        foreach (array_unique($years) as $year) {
            DB::table('tahun_insentifs')->updateOrInsert(
                ['tahun' => $year],
                ['is_active' => true, 'created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tahun_insentifs');
    }
};
