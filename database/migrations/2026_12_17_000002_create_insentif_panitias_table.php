<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('insentif_panitias')) {
            Schema::create('insentif_panitias', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pegawai_id')->constrained('pegawais')->cascadeOnDelete();
                $table->string('nama_kegiatan', 200);
                $table->string('jabatan_panitia', 120)->nullable();
                $table->string('periode_kode', 7)->index(); // YYYY-MM
                $table->date('tanggal_cair');
                $table->unsignedBigInteger('nominal_bruto')->default(0);
                $table->decimal('persen_potongan_pinjaman', 5, 2)->default(0);
                $table->unsignedBigInteger('potongan_pinjaman')->default(0);
                $table->unsignedBigInteger('nominal_bersih')->default(0);
                $table->foreignId('pinjaman_pegawai_id')->nullable()->constrained('pinjaman_pegawais')->nullOnDelete();
                $table->foreignId('pinjaman_pembayaran_id')->nullable()->constrained('pinjaman_pembayarans')->nullOnDelete();
                $table->string('status', 20)->default('dicairkan')->index(); // draft | dicairkan
                $table->text('catatan')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['pegawai_id', 'periode_kode']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('insentif_panitias');
    }
};
