<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pegawais', function (Blueprint $table) {
            $table->string('nip', 30)->nullable()->change();
            $table->string('nama', 150)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('pegawais', function (Blueprint $table) {
            $table->string('nip', 30)->nullable(false)->change();
            $table->string('nama', 150)->nullable(false)->change();
        });
    }
};
