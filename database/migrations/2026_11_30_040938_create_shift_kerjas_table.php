<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('shift_kerjas', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150)->unique();
            $table->foreignId('senin_jam_kerja_id')->nullable()->constrained('jam_kerjas')->restrictOnDelete();
            $table->foreignId('selasa_jam_kerja_id')->nullable()->constrained('jam_kerjas')->restrictOnDelete();
            $table->foreignId('rabu_jam_kerja_id')->nullable()->constrained('jam_kerjas')->restrictOnDelete();
            $table->foreignId('kamis_jam_kerja_id')->nullable()->constrained('jam_kerjas')->restrictOnDelete();
            $table->foreignId('jumat_jam_kerja_id')->nullable()->constrained('jam_kerjas')->restrictOnDelete();
            $table->foreignId('sabtu_jam_kerja_id')->nullable()->constrained('jam_kerjas')->restrictOnDelete();
            $table->foreignId('minggu_jam_kerja_id')->nullable()->constrained('jam_kerjas')->restrictOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shift_kerjas');
    }
};
