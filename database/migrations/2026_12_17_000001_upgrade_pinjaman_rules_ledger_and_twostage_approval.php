<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pinjaman_pegawais')) {
            Schema::table('pinjaman_pegawais', function (Blueprint $table): void {
                if (! Schema::hasColumn('pinjaman_pegawais', 'potong_gaji')) {
                    $table->boolean('potong_gaji')->default(true)->after('mulai_potong_periode');
                }
                if (! Schema::hasColumn('pinjaman_pegawais', 'potong_insentif')) {
                    $table->boolean('potong_insentif')->default(false)->after('potong_gaji');
                }
                if (! Schema::hasColumn('pinjaman_pegawais', 'komitmen_pembayaran')) {
                    $table->text('komitmen_pembayaran')->nullable()->after('catatan');
                }
                if (! Schema::hasColumn('pinjaman_pegawais', 'denda_per_bulan')) {
                    $table->unsignedBigInteger('denda_per_bulan')->default(100000)->after('sisa_pinjaman');
                }
                if (! Schema::hasColumn('pinjaman_pegawais', 'terakhir_bayar_periode')) {
                    $table->string('terakhir_bayar_periode', 7)->nullable()->after('denda_per_bulan');
                }
                if (! Schema::hasColumn('pinjaman_pegawais', 'denda_terbayar')) {
                    $table->unsignedBigInteger('denda_terbayar')->default(0)->after('terakhir_bayar_periode');
                }
                if (! Schema::hasColumn('pinjaman_pegawais', 'lunas_at')) {
                    $table->timestamp('lunas_at')->nullable()->after('validated_at');
                }
                if (! Schema::hasColumn('pinjaman_pegawais', 'lunas_by')) {
                    $table->foreignId('lunas_by')->nullable()->after('lunas_at')->constrained('users')->nullOnDelete();
                }
            });
        }

        if (! Schema::hasTable('pinjaman_pembayarans')) {
            Schema::create('pinjaman_pembayarans', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('pinjaman_pegawai_id')->constrained('pinjaman_pegawais')->cascadeOnDelete();
                $table->string('periode_kode', 7)->nullable(); // YYYY-MM
                $table->date('tanggal_bayar');
                $table->string('sumber', 30)->default('gaji'); // gaji, insentif_panitia, pelunasan
                $table->string('sumber_keterangan', 255)->nullable(); // Mis. Panitia Wisuda 2026
                $table->unsignedBigInteger('nominal_insentif_bruto')->default(0);
                $table->decimal('persen_potongan', 5, 2)->default(0);
                $table->unsignedBigInteger('nominal_pokok')->default(0);
                $table->unsignedBigInteger('nominal_denda')->default(0);
                $table->unsignedBigInteger('total_bayar')->default(0);
                $table->text('catatan')->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['pinjaman_pegawai_id', 'periode_kode']);
            });
        }

        if (app()->runningUnitTests()) {
            return;
        }

        // Ubah alur Setting Validasi PNJ menjadi 2 tahap: Tahap 1 Keuangan -> Tahap 2 WR II
        if (Schema::hasTable('jenis_validasis') && Schema::hasTable('setting_validasi_steps') && Schema::hasTable('roles')) {
            $now = now();
            $jenisId = DB::table('jenis_validasis')->where('kode', 'PNJ')->value('id');
            if (! $jenisId) {
                $jenisId = DB::table('jenis_validasis')->insertGetId([
                    'kode' => 'PNJ',
                    'nama' => 'Pengajuan Pinjaman Pegawai',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $roleKeuangan = DB::table('roles')->where('kode', 'keuangan_bauk')->value('id');
            $roleWr2 = DB::table('roles')->where('kode', 'pimpinan_universitas')->value('id');

            if ($roleKeuangan && $roleWr2) {
                DB::table('setting_validasi_steps')->where('jenis_validasi_id', $jenisId)->delete();
                DB::table('setting_validasi_steps')->insert([
                    [
                        'jenis_validasi_id' => $jenisId,
                        'urutan' => 1,
                        'nama' => 'Verifikasi Kelayakan Keuangan (BAUK)',
                        'role_id' => $roleKeuangan,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'jenis_validasi_id' => $jenisId,
                        'urutan' => 2,
                        'nama' => 'Persetujuan Akhir & Report Wakil Rektor II',
                        'role_id' => $roleWr2,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                ]);
            }

            // Selaraskan pengajuan pinjaman yang masih berstatus diajukan ke 2 tahap
            if (Schema::hasTable('pinjaman_pegawais')) {
                DB::table('pinjaman_pegawais')
                    ->where('status', 'diajukan')
                    ->where('total_steps', '>', 2)
                    ->update([
                        'total_steps' => 2,
                        'current_step' => DB::raw('CASE WHEN current_step > 2 THEN 2 ELSE current_step END'),
                        'updated_at' => $now,
                    ]);
            }
        }

        // Auto-tautkan pegawais.user_id yang masih kosong jika cocok dengan user (termasuk Dr. Muhammad Ropianto, dll.)
        if (Schema::hasTable('pegawais') && Schema::hasTable('users')) {
            $linkedUserIds = DB::table('pegawais')->whereNotNull('user_id')->pluck('user_id')->all();
            $unlinkedUsers = DB::table('users')
                ->whereNotIn('id', $linkedUserIds ?: [-1])
                ->whereNotIn(DB::raw('LOWER(username)'), ['superadmin', 'admin'])
                ->get(['id', 'name', 'email']);

            $unlinkedPegawais = DB::table('pegawais')
                ->whereNull('user_id')
                ->get(['id', 'nama', 'email_perguruan_tinggi']);

            $normalize = static function (string $name): string {
                $clean = preg_replace('/^((?:Assoc\.\s*Prof\.|Prof\.|Dr\.|Dr,|Ir\.|Drs\.|drg\.|dr\.|Hj\.|H\.)\s*)+/i', '', trim($name)) ?? $name;
                $clean = explode(',', $clean)[0];
                $clean = preg_replace('/[^a-z0-9\s]/i', ' ', $clean) ?? $clean;

                return strtolower(trim(preg_replace('/\s+/', ' ', $clean) ?? $clean));
            };

            foreach ($unlinkedUsers as $u) {
                $uNorm = $normalize((string) $u->name);
                if (strlen($uNorm) < 4) {
                    continue;
                }

                $match = $unlinkedPegawais->first(function ($p) use ($u, $uNorm, $normalize): bool {
                    if ($p->email_perguruan_tinggi && strtolower($p->email_perguruan_tinggi) === strtolower((string) $u->email)) {
                        return true;
                    }
                    $pNorm = $normalize((string) $p->nama);

                    return $pNorm !== '' && ($pNorm === $uNorm || str_contains($pNorm, $uNorm) || str_contains($uNorm, $pNorm));
                });

                if ($match) {
                    DB::table('pegawais')
                        ->where('id', $match->id)
                        ->whereNull('user_id')
                        ->update([
                            'user_id' => $u->id,
                            'email_perguruan_tinggi' => $match->email_perguruan_tinggi ?: $u->email,
                            'updated_at' => now(),
                        ]);
                    $unlinkedPegawais = $unlinkedPegawais->reject(fn ($p) => $p->id === $match->id);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pinjaman_pembayarans');

        if (Schema::hasTable('pinjaman_pegawais')) {
            Schema::table('pinjaman_pegawais', function (Blueprint $table): void {
                if (Schema::hasColumn('pinjaman_pegawais', 'lunas_by')) {
                    $table->dropConstrainedForeignId('lunas_by');
                }
                foreach (['lunas_at', 'denda_terbayar', 'terakhir_bayar_periode', 'denda_per_bulan', 'komitmen_pembayaran', 'potong_insentif', 'potong_gaji'] as $col) {
                    if (Schema::hasColumn('pinjaman_pegawais', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
