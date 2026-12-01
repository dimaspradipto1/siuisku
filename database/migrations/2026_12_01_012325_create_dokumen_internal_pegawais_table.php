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
        Schema::create('dokumen_internal_pegawais', function (Blueprint $table) {
            $table->foreignId('dokumen_internal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pegawai_id')->constrained()->cascadeOnDelete();
            $table->string('peran', 100)->nullable();
            $table->decimal('kum', 10, 2)->default(0);
            $table->timestamps();

            $table->primary(['dokumen_internal_id', 'pegawai_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dokumen_internal_pegawais');
    }
};
