<?php

namespace App\Services;

use App\Models\LevelTunjanganStruktural;
use App\Models\ParameterPayroll;
use App\Models\PayrollItem;
use App\Models\Pegawai;
use App\Models\PegawaiPayrollProfile;
use App\Models\PeriodePayroll;
use App\Models\PinjamanPegawai;
use App\Models\PinjamanPembayaran;
use App\Models\PotonganPegawai;
use App\Models\PotonganRutin;
use App\Models\PresensiHarian;
use App\Models\SkalaGajiPokok;
use App\Models\StatusPajak;
use App\Models\SumberDana;
use App\Models\TarifTerBulanan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PayrollCalculationService
{
    /**
     * Ensure every active employee has a default payroll profile.
     */
    public function syncMissingProfiles(): int
    {
        $defaultStatusPajak = StatusPajak::query()->where('kode', 'TK/0')->first()
            ?? StatusPajak::query()->first();
        $defaultLevel = LevelTunjanganStruktural::query()->where('level', 9)->first()
            ?? LevelTunjanganStruktural::query()->orderByDesc('level')->first();
        $defaultSumberDana = SumberDana::query()->where('kode', 'YYS-OPS')->first()
            ?? SumberDana::query()->first();

        $existingIds = PegawaiPayrollProfile::query()->pluck('pegawai_id')->all();
        $missing = Pegawai::query()
            ->whereNotIn('id', $existingIds)
            ->get(['id', 'gelar_depan', 'gelar_belakang', 'nama']);

        $created = 0;
        foreach ($missing as $pegawai) {
            PegawaiPayrollProfile::create([
                'pegawai_id' => $pegawai->id,
                'jenjang_pendidikan' => $this->inferJenjangFromTitles($pegawai),
                'status_pajak_id' => $defaultStatusPajak?->id,
                'level_struktural_id' => $defaultLevel?->id,
                'sumber_dana_id' => $defaultSumberDana?->id,
                'status_kawin' => false,
                'jumlah_anak' => 0,
                'tunjangan_transport' => 200000,
                'tunjangan_rumah' => 200000,
                'potongan_infaq' => 0,
                'ikut_bpjs' => true,
                'is_active' => true,
            ]);
            $created++;
        }

        return $created;
    }

    /**
     * Generate (or recalculate) payroll items for all active employees in a period.
     *
     * @return array{count: int, total_bruto: int, total_thp: int}
     */
    public function generateForPeriod(PeriodePayroll $periode): array
    {
        if ($periode->isLocked()) {
            throw new \RuntimeException('Periode payroll sudah Final/Dibayarkan dan tidak dapat dihitung ulang.');
        }

        $this->syncMissingProfiles();

        $param = ParameterPayroll::current();
        $globalPotonganPengajian = (int) round(
            PotonganRutin::query()
                ->where('is_active', true)
                ->where('cakupan', 'semua_pegawai')
                ->where('tipe_nilai', 'nominal')
                ->sum('nilai')
        );

        $profiles = PegawaiPayrollProfile::query()
            ->where('is_active', true)
            ->with([
                'pegawai.unitKerja:id,nama',
                'pegawai.jabatanStruktural:id,nama',
                'pegawai.jabatanFungsional:id,nama',
                'pegawai.klasifikasiSdm:id,nama',
                'pegawai.user:id,roles',
                'statusPajak',
                'levelStruktural',
                'tunjanganFungsionalDosen',
                'sumberDana',
            ])
            ->get();

        // Preserve manual insentif & potongan_lainnya if already entered in this period
        $existingManuals = PayrollItem::query()
            ->where('periode_payroll_id', $periode->id)
            ->get(['pegawai_id', 'insentif', 'potongan_lainnya', 'catatan'])
            ->keyBy('pegawai_id');

        // Preload attendance counts (25 to 25)
        $attendanceMap = $this->loadAttendanceCounts($periode);

        // Preload active loans
        $loansByPegawai = PinjamanPegawai::query()
            ->with('jenisPinjaman:id,kode,nama,sumber_pinjaman')
            ->where('status', 'aktif')
            ->where('sisa_pinjaman', '>', 0)
            ->get()
            ->groupBy('pegawai_id');

        $totalBruto = 0;
        $totalThp = 0;
        $count = 0;

        DB::transaction(function () use (
            $periode,
            $param,
            $globalPotonganPengajian,
            $profiles,
            $existingManuals,
            $attendanceMap,
            $loansByPegawai,
            &$totalBruto,
            &$totalThp,
            &$count
        ): void {
            foreach ($profiles as $profile) {
                if (! $profile->pegawai) {
                    continue;
                }

                $manual = $existingManuals->get($profile->pegawai_id);
                $insentif = (int) ($manual->insentif ?? 0);
                $potonganLainnya = (int) ($manual->potongan_lainnya ?? 0);
                $catatan = $manual->catatan ?? null;

                $att = $attendanceMap[$profile->pegawai_id] ?? ['alpa' => 0, 'terlambat' => 0];
                $loans = $loansByPegawai->get($profile->pegawai_id, collect());

                $data = $this->calculateEmployee(
                    $periode,
                    $profile,
                    $param,
                    $globalPotonganPengajian,
                    $att['alpa'],
                    $att['terlambat'],
                    $loans,
                    $insentif,
                    $potonganLainnya,
                    $catatan,
                );

                PayrollItem::updateOrCreate(
                    ['periode_payroll_id' => $periode->id, 'pegawai_id' => $profile->pegawai_id],
                    $data,
                );

                $totalBruto += $data['penghasilan_bruto'];
                $totalThp += $data['take_home_pay'];
                $count++;
            }

            if ($periode->status === 'draft') {
                $periode->update(['status' => 'simulasi']);
            }
        });

        return [
            'count' => $count,
            'total_bruto' => $totalBruto,
            'total_thp' => $totalThp,
        ];
    }

    /**
     * Recalculate a single payroll item after manual adjustment (insentif / potongan_lainnya / catatan).
     */
    public function recalculateItem(PayrollItem $item, int $insentif, int $potonganLainnya, ?string $catatan = null): PayrollItem
    {
        $periode = $item->periode;
        if ($periode->isLocked()) {
            throw new \RuntimeException('Periode sudah terkunci.');
        }

        $profile = PegawaiPayrollProfile::query()
            ->with(['pegawai.unitKerja:id,nama', 'statusPajak', 'levelStruktural', 'tunjanganFungsionalDosen', 'sumberDana'])
            ->where('pegawai_id', $item->pegawai_id)
            ->firstOrFail();

        $param = ParameterPayroll::current();
        $loans = PinjamanPegawai::query()
            ->with('jenisPinjaman:id,kode,nama,sumber_pinjaman')
            ->where('pegawai_id', $item->pegawai_id)
            ->where('status', 'aktif')
            ->where('sisa_pinjaman', '>', 0)
            ->get();

        $data = $this->calculateEmployee(
            $periode,
            $profile,
            $param,
            $item->potongan_pengajian,
            $item->hari_alpa,
            $item->kali_terlambat,
            $loans,
            $insentif,
            $potonganLainnya,
            $catatan,
        );

        $item->update($data);

        return $item->fresh();
    }

    /**
     * Hitung ulang otomatis seluruh item payroll pada periode yang belum Final/Dibayarkan
     * setiap kali Profil Gaji Pegawai diubah oleh Admin/Super Admin/Keuangan.
     */
    public function recalculateOpenPeriodsForPegawai(int $pegawaiId): int
    {
        if (! Schema::hasTable('payroll_items') || ! Schema::hasTable('periode_payrolls')) {
            return 0;
        }

        $openItems = PayrollItem::query()
            ->with('periode')
            ->where('pegawai_id', $pegawaiId)
            ->whereHas('periode', fn ($q) => $q->whereNotIn('status', ['final', 'dibayarkan']))
            ->get();

        $recalculated = 0;
        foreach ($openItems as $item) {
            if (! $item->periode || $item->periode->isLocked()) {
                continue;
            }

            $this->recalculateItem(
                $item,
                (int) $item->insentif,
                (int) $item->potongan_lainnya,
                $item->catatan,
            );
            $recalculated++;
        }

        return $recalculated;
    }

    /**
     * Finalize (lock) period and apply active loan installments atomically.
     */
    public function finalizePeriod(PeriodePayroll $periode): void
    {
        if ($periode->isLocked()) {
            return;
        }

        DB::transaction(function () use ($periode): void {
            $items = PayrollItem::query()->where('periode_payroll_id', $periode->id)->get();

            foreach ($items as $item) {
                if (($item->potongan_pinjaman_bank + $item->potongan_pinjaman_yayasan) <= 0) {
                    continue;
                }

                $activeLoans = PinjamanPegawai::query()
                    ->where('pegawai_id', $item->pegawai_id)
                    ->where('status', 'aktif')
                    ->where('sisa_pinjaman', '>', 0)
                    ->get();

                $sisaInsentifPotong = (int) floor($item->insentif * (PinjamanPegawai::MAX_INSENTIF_RATIO_PERSEN / 100));

                foreach ($activeLoans as $loan) {
                    if ($loan->mulai_potong_periode && $loan->mulai_potong_periode > $periode->kode) {
                        continue;
                    }

                    $dendaBerjalan = $loan->runningLateFee($periode->kode);
                    $bayarPokokGaji = $loan->potong_gaji ? min($loan->cicilan_per_bulan, $loan->sisa_pinjaman) : 0;
                    $bayarDenda = ($loan->potong_gaji || ($loan->potong_insentif && $sisaInsentifPotong > 0)) ? $dendaBerjalan : 0;

                    $bayarPokokInsentif = 0;
                    if ($loan->potong_insentif && $sisaInsentifPotong > 0) {
                        $sisaSetelahGaji = max(0, $loan->sisa_pinjaman - $bayarPokokGaji);
                        $potongInsentif = min($sisaInsentifPotong, $sisaSetelahGaji);
                        $bayarPokokInsentif = $potongInsentif;
                        $sisaInsentifPotong -= $potongInsentif;
                    }

                    $totalPokokBayar = $bayarPokokGaji + $bayarPokokInsentif;
                    if ($totalPokokBayar <= 0 && $bayarDenda <= 0) {
                        continue;
                    }

                    $sisaBaru = max(0, $loan->sisa_pinjaman - $totalPokokBayar);
                    $isLunas = $sisaBaru === 0;

                    $loan->update([
                        'total_terbayar' => $loan->total_terbayar + $totalPokokBayar,
                        'sisa_pinjaman' => $sisaBaru,
                        'terakhir_bayar_periode' => $periode->kode,
                        'denda_terbayar' => ($loan->denda_terbayar ?? 0) + $bayarDenda,
                        'status' => $isLunas ? PinjamanPegawai::STATUS_LUNAS : PinjamanPegawai::STATUS_AKTIF,
                        'lunas_at' => $isLunas ? now() : $loan->lunas_at,
                    ]);

                    if (Schema::hasTable('pinjaman_pembayarans')) {
                        PinjamanPembayaran::create([
                            'pinjaman_pegawai_id' => $loan->id,
                            'periode_kode' => $periode->kode,
                            'tanggal_bayar' => now('Asia/Jakarta')->toDateString(),
                            'sumber' => $bayarPokokGaji > 0 ? PinjamanPembayaran::SUMBER_GAJI : PinjamanPembayaran::SUMBER_INSENTIF,
                            'sumber_keterangan' => "Finalisasi Payroll {$periode->nama}",
                            'nominal_insentif_bruto' => $bayarPokokInsentif > 0 ? (int) $item->insentif : 0,
                            'persen_potongan' => $bayarPokokInsentif > 0 && $item->insentif > 0 ? round(($bayarPokokInsentif / $item->insentif) * 100, 2) : 0,
                            'nominal_pokok' => $totalPokokBayar,
                            'nominal_denda' => $bayarDenda,
                            'total_bayar' => $totalPokokBayar + $bayarDenda,
                            'catatan' => $bayarDenda > 0 ? 'Termasuk denda keterlambatan Rp '.number_format($bayarDenda, 0, ',', '.') : null,
                            'recorded_by' => auth()->id(),
                        ]);
                    }
                }
            }

            $periode->update(['status' => 'final']);
        });
    }

    /**
     * Buka kunci periode payroll (Final/Dibayarkan -> Simulasi) secara atomik
     * dan kembalikan potongan cicilan pinjaman yang tercatat saat finalisasi periode ini.
     */
    public function unlockPeriod(PeriodePayroll $periode): int
    {
        if (! $periode->isLocked()) {
            return 0;
        }

        $rolledBackLoans = 0;

        DB::transaction(function () use ($periode, &$rolledBackLoans): void {
            if (Schema::hasTable('pinjaman_pembayarans')) {
                $payments = PinjamanPembayaran::query()
                    ->with('pinjaman')
                    ->where('periode_kode', $periode->kode)
                    ->where('sumber_keterangan', "Finalisasi Payroll {$periode->nama}")
                    ->lockForUpdate()
                    ->get();

                foreach ($payments as $payment) {
                    $loan = $payment->pinjaman;
                    if ($loan) {
                        $newTotalTerbayar = max(0, (int) $loan->total_terbayar - (int) $payment->nominal_pokok);
                        $newSisa = (int) $loan->sisa_pinjaman + (int) $payment->nominal_pokok;
                        $newDendaTerbayar = max(0, (int) ($loan->denda_terbayar ?? 0) - (int) $payment->nominal_denda);

                        $prevKode = PinjamanPembayaran::query()
                            ->where('pinjaman_pegawai_id', $loan->id)
                            ->where('id', '!=', $payment->id)
                            ->orderByDesc('periode_kode')
                            ->value('periode_kode');

                        $loan->update([
                            'total_terbayar' => $newTotalTerbayar,
                            'sisa_pinjaman' => $newSisa,
                            'denda_terbayar' => $newDendaTerbayar,
                            'terakhir_bayar_periode' => $prevKode,
                            'status' => $newSisa > 0 ? PinjamanPegawai::STATUS_AKTIF : PinjamanPegawai::STATUS_LUNAS,
                            'lunas_at' => $newSisa > 0 ? null : $loan->lunas_at,
                        ]);
                        $rolledBackLoans++;
                    }

                    $payment->delete();
                }
            }

            $periode->update(['status' => 'simulasi']);
        });

        return $rolledBackLoans;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, PinjamanPegawai>  $loans
     * @return array<string, mixed>
     */
    private function calculateEmployee(
        PeriodePayroll $periode,
        PegawaiPayrollProfile $profile,
        ParameterPayroll $param,
        int $potonganPengajian,
        int $hariAlpa,
        int $kaliTerlambat,
        $loans,
        int $insentif,
        int $potonganLainnya,
        ?string $catatan,
    ): array {
        $pegawai = $profile->pegawai;
        $cutoffDate = Carbon::parse($periode->tanggal_selesai);
        $masaKerja = 0;

        if ($profile->tmt_kerja && $profile->tmt_kerja->lte($cutoffDate)) {
            $masaKerja = min($param->maks_masa_kerja_tahun, (int) $profile->tmt_kerja->diffInYears($cutoffDate));
        }

        $gajiPokok = ($profile->gaji_pokok_override !== null && (int) $profile->gaji_pokok_override > 0)
            ? (int) $profile->gaji_pokok_override
            : SkalaGajiPokok::lookupGajiPokok($profile->jenjang_pendidikan, $masaKerja);

        $levelObj = $profile->levelStruktural;
        $levelNum = $levelObj?->level ?? 9;
        $tunjStruktural = (int) ($levelObj?->tunjangan_bulanan ?? 0);
        $koefisien = (float) ($levelObj?->koefisien_fungsional ?? 0.65);

        if ($profile->tunjanganFungsionalDosen) {
            $tunjFungsional = (int) round($profile->tunjanganFungsionalDosen->tunjangan_dasar * $koefisien);
        } else {
            $tunjFungsional = (int) round($gajiPokok * ($param->tunj_fungsional_tendik_persen / 100));
        }

        $tunjPasangan = $profile->status_kawin
            ? (int) round($gajiPokok * ($param->tunj_pasangan_persen / 100))
            : 0;
        $tunjAnak = (int) round($gajiPokok * ((min($profile->jumlah_anak, $param->maks_jumlah_anak) * $param->tunj_anak_persen) / 100));
        $tunjKeluarga = $tunjPasangan + $tunjAnak;

        $tunjTransport = (int) $profile->tunjangan_transport;
        $tunjRumah = (int) $profile->tunjangan_rumah;

        $tunjanganTetap = $tunjStruktural + $tunjFungsional + $tunjKeluarga;
        $brutoGaji = $gajiPokok + $tunjanganTetap + $tunjTransport + $tunjRumah + $insentif;

        $dasarBpjs = $param->basis_bpjs === 'bruto'
            ? $brutoGaji
            : ($gajiPokok + $tunjanganTetap);

        // BPJS Pegawai & Pemberi Kerja
        $iuranJht = 0;
        $iuranJp = 0;
        $iuranBpjsKes = 0;
        $premiJkk = 0;
        $premiJkm = 0;
        $bpjsKesPemberiKerja = 0;

        if ($profile->ikut_bpjs) {
            $iuranJht = (int) round($dasarBpjs * ($param->jht_pegawai_persen / 100));
            $iuranJp = (int) round(min($dasarBpjs, $param->batas_upah_jp) * ($param->jp_pegawai_persen / 100));
            $iuranBpjsKes = ($levelNum === 9 && $tunjStruktural === 0)
                ? (int) $param->bpjs_kes_staf_tetap
                : (int) round(min($dasarBpjs, $param->batas_upah_bpjs_kes) * ($param->bpjs_kes_pegawai_persen / 100));

            $premiJkk = (int) round($dasarBpjs * ($param->jkk_pemberi_kerja_persen / 100));
            $premiJkm = (int) round($dasarBpjs * ($param->jkm_pemberi_kerja_persen / 100));
            $bpjsKesPemberiKerja = (int) round(min($dasarBpjs, $param->batas_upah_bpjs_kes) * ($param->bpjs_kes_pemberi_kerja_persen / 100));
        }

        // PPh 21 (TER PP 58/2023)
        $statusPajakKode = $profile->statusPajak?->kode ?? 'TK/0';
        $kategoriTer = $profile->statusPajak?->kategori_ter ?? 'A';
        $brutoPph21 = $brutoGaji + $premiJkk + $premiJkm + $bpjsKesPemberiKerja;
        $tarifTer = TarifTerBulanan::lookupTarif($kategoriTer, $brutoPph21);
        $pph21Hitung = (int) round($brutoPph21 * ($tarifTer / 100));
        $pph21Potong = $param->metode_pph21 === 'ditanggung_yayasan' ? 0 : $pph21Hitung;

        // Potongan Kehadiran
        $potonganKehadiran = ($hariAlpa * $param->potongan_alpa_per_hari)
            + ($kaliTerlambat * $param->potongan_terlambat_per_kejadian);

        // Pinjaman aktif
        $pinjamanBank = 0;
        $pinjamanYayasan = 0;
        $sisaInsentifPotong = (int) floor($insentif * (PinjamanPegawai::MAX_INSENTIF_RATIO_PERSEN / 100));

        foreach ($loans as $loan) {
            if ($loan->mulai_potong_periode && $loan->mulai_potong_periode > $periode->kode) {
                continue;
            }

            $cicilanGaji = $loan->potong_gaji ? min($loan->cicilan_per_bulan, $loan->sisa_pinjaman) : 0;
            $cicilanInsentif = 0;
            if ($loan->potong_insentif && $sisaInsentifPotong > 0) {
                $sisaSetelahGaji = max(0, $loan->sisa_pinjaman - $cicilanGaji);
                $cicilanInsentif = min($sisaInsentifPotong, $sisaSetelahGaji);
                $sisaInsentifPotong -= $cicilanInsentif;
            }

            $dendaBerjalan = ($cicilanGaji > 0 || $cicilanInsentif > 0)
                ? $loan->runningLateFee($periode->kode)
                : 0;

            $totalPotongLoan = $cicilanGaji + $cicilanInsentif + $dendaBerjalan;
            if ($totalPotongLoan <= 0) {
                continue;
            }

            $kodePinjaman = strtoupper((string) ($loan->jenisPinjaman?->kode ?? ''));
            if (str_contains($kodePinjaman, 'BANK')) {
                $pinjamanBank += $totalPotongLoan;
            } else {
                $pinjamanYayasan += $totalPotongLoan;
            }
        }

        $potonganInfaq = (int) $profile->potongan_infaq;
        $potonganKegiatan = (int) ($profile->potongan_kegiatan ?? 0);
        $potonganSumbangan = (int) ($profile->potongan_sumbangan ?? 0);
        $potonganLainPegawai = 0;

        if (Schema::hasTable('potongan_pegawais')) {
            $pegawaiPotongans = PotonganPegawai::query()
                ->where('pegawai_id', $pegawai->id)
                ->where('is_active', true)
                ->where(function ($q) use ($periode): void {
                    $q->where('bersifat_rutin', true)
                        ->orWhere('periode_kode', $periode->kode);
                })
                ->get(['kategori', 'nominal']);

            foreach ($pegawaiPotongans as $pp) {
                match ($pp->kategori) {
                    PotonganPegawai::KATEGORI_KEGIATAN => $potonganKegiatan += (int) $pp->nominal,
                    PotonganPegawai::KATEGORI_SUMBANGAN => $potonganSumbangan += (int) $pp->nominal,
                    default => $potonganLainPegawai += (int) $pp->nominal,
                };
            }
        }

        $potonganLainnyaTotal = $potonganLainnya + $potonganLainPegawai;

        $totalPotongan = $iuranJht
            + $iuranJp
            + $iuranBpjsKes
            + $pph21Potong
            + $potonganPengajian
            + $potonganKegiatan
            + $potonganSumbangan
            + $potonganInfaq
            + $potonganKehadiran
            + $pinjamanBank
            + $pinjamanYayasan
            + $potonganLainnyaTotal;

        $thp = $brutoGaji - $totalPotongan;

        $peringatan = null;
        if ($brutoGaji < $param->umk_minimum) {
            $peringatan = 'Bruto di bawah UMK Batam (Rp '.number_format($param->umk_minimum, 0, ',', '.').')';
        } elseif ($brutoGaji > $param->batas_bruto_maks) {
            $peringatan = 'Bruto melebihi batas atas (Rp '.number_format($param->batas_bruto_maks, 0, ',', '.').')';
        }

        $rawNama = trim((string) $pegawai->nama);
        $hasPrefixInNama = filled($pegawai->gelar_depan)
            && str_starts_with(mb_strtolower($rawNama), mb_strtolower(trim((string) $pegawai->gelar_depan)));
        $hasSuffixInNama = str_contains($rawNama, ',');

        $fullNameRaw = trim(
            (! $hasPrefixInNama && filled($pegawai->gelar_depan) ? trim((string) $pegawai->gelar_depan).' ' : '')
            .$rawNama
            .(! $hasSuffixInNama && filled($pegawai->gelar_belakang) ? ', '.trim((string) $pegawai->gelar_belakang) : '')
        );
        $fullName = app(AcademicTitleFormatterService::class)->formatFullName($fullNameRaw);

        $userRoleLabel = $pegawai->user?->roles && ! in_array(strtolower($pegawai->user->roles), ['staff', 'admin', 'super admin'], true)
            ? ucwords($pegawai->user->roles)
            : null;
        $jabatanNama = $pegawai->jabatanStruktural?->nama
            ?: ($levelObj && $levelObj->level < 9 ? $levelObj->nama : null)
            ?: $pegawai->klasifikasiSdm?->nama
            ?: $pegawai->unitKerja?->nama
            ?: $userRoleLabel
            ?: $levelObj?->nama;
        $jabfungGolongan = $profile->tunjanganFungsionalDosen?->nama
            ?: ($pegawai->jabatanFungsional?->nama ?: ($profile->jenjang_pendidikan === 'S3' ? 'III/c' : ($profile->jenjang_pendidikan === 'S2' ? 'III/b' : ($profile->jenjang_pendidikan === 'S1' ? 'III/a' : '-'))));

        return [
            'sumber_dana_id' => $profile->sumber_dana_id ?? $periode->sumber_dana_id,
            'nip' => $pegawai->nip,
            'nama_pegawai' => $fullName,
            'unit_kerja_nama' => $pegawai->unitKerja?->nama,
            'jabatan_nama' => $jabatanNama,
            'jabfung_golongan' => $jabfungGolongan,
            'jenjang_pendidikan' => $profile->jenjang_pendidikan,
            'masa_kerja_tahun' => $masaKerja,
            'status_pajak_kode' => $statusPajakKode,
            'kategori_ter' => $kategoriTer,
            'level_struktural' => $levelNum,
            'gaji_pokok' => $gajiPokok,
            'tunjangan_struktural' => $tunjStruktural,
            'tunjangan_fungsional' => $tunjFungsional,
            'tunjangan_pasangan' => $tunjPasangan,
            'tunjangan_anak' => $tunjAnak,
            'tunjangan_keluarga' => $tunjKeluarga,
            'tunjangan_transport' => $tunjTransport,
            'tunjangan_rumah' => $tunjRumah,
            'insentif' => $insentif,
            'penghasilan_bruto' => $brutoGaji,
            'premi_jkk_pemberi_kerja' => $premiJkk,
            'premi_jkm_pemberi_kerja' => $premiJkm,
            'bpjs_kes_pemberi_kerja' => $bpjsKesPemberiKerja,
            'bruto_pph21' => $brutoPph21,
            'iuran_jht' => $iuranJht,
            'iuran_jp' => $iuranJp,
            'iuran_bpjs_kes' => $iuranBpjsKes,
            'tarif_ter_persen' => $tarifTer,
            'pph21' => $pph21Potong,
            'potongan_pengajian' => $potonganPengajian,
            'potongan_kegiatan' => $potonganKegiatan,
            'potongan_sumbangan' => $potonganSumbangan,
            'potongan_infaq' => $potonganInfaq,
            'hari_alpa' => $hariAlpa,
            'kali_terlambat' => $kaliTerlambat,
            'potongan_kehadiran' => $potonganKehadiran,
            'potongan_pinjaman_bank' => $pinjamanBank,
            'potongan_pinjaman_yayasan' => $pinjamanYayasan,
            'potongan_lainnya' => $potonganLainnyaTotal,
            'total_potongan' => $totalPotongan,
            'take_home_pay' => $thp,
            'peringatan_umk' => $peringatan,
            'catatan' => $catatan,
        ];
    }

    /**
     * @return array<int, array{alpa: int, terlambat: int}>
     */
    private function loadAttendanceCounts(PeriodePayroll $periode): array
    {
        if (! Schema::hasTable('presensi_harians') || ! Schema::hasTable('jenis_kehadirans')) {
            return [];
        }

        $rows = PresensiHarian::query()
            ->with('jenisKehadiran:id,kode,nama')
            ->whereNotNull('pegawai_id')
            ->whereBetween('tanggal', [$periode->tanggal_mulai->toDateString(), $periode->tanggal_selesai->toDateString()])
            ->get(['pegawai_id', 'jenis_kehadiran_id']);

        $map = [];
        foreach ($rows as $row) {
            $pid = (int) $row->pegawai_id;
            $label = mb_strtolower((string) ($row->jenisKehadiran?->nama ?? '').' '.($row->jenisKehadiran?->kode ?? ''));
            $map[$pid] ??= ['alpa' => 0, 'terlambat' => 0];

            if (str_contains($label, 'alpa') || str_contains($label, 'alpha') || str_contains($label, 'mangkir')) {
                $map[$pid]['alpa']++;
            } elseif (str_contains($label, 'terlambat') || str_contains($label, 'telat')) {
                $map[$pid]['terlambat']++;
            }
        }

        return $map;
    }

    private function inferJenjangFromTitles(Pegawai $pegawai): string
    {
        $text = mb_strtolower(($pegawai->gelar_depan ?? '').' '.($pegawai->nama ?? '').' '.($pegawai->gelar_belakang ?? ''));

        if (str_contains($text, 'dr.') || str_contains($text, 'ph.d') || str_contains($text, 'prof.')) {
            if (! str_contains($text, 'dr. ') && ! str_contains($text, 'drg.')) {
                return 'S3';
            }
            if (preg_match('/\b(prof\.|ph\.d)\b/i', $text) || preg_match('/\bDr\./', ($pegawai->gelar_depan ?? '').' '.($pegawai->nama ?? ''))) {
                return 'S3';
            }
        }
        if (preg_match('/\b(m\.\w+|mm|mt|mkm|mkkk|m\.kom|m\.si|m\.pd|m\.ak|m\.kes|m\.kl|m\.eng|m\.c\.s|m\.h|mpp)\b/i', $text)) {
            return 'S2';
        }
        if (preg_match('/\b(s\.\w+|se|st|sm|skm|skl|sh|ss|dr\.|drg\.)\b/i', $text)) {
            return 'S1';
        }
        if (preg_match('/\b(amd|a\.md|d3)\b/i', $text)) {
            return 'D3';
        }

        return 'SMA/SMK';
    }
}
