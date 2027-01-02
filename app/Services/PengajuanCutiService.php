<?php

namespace App\Services;

use App\Models\HariLibur;
use App\Models\JatahCuti;
use App\Models\JenisCuti;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PeriodeCuti;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengajuanCutiService
{
    public const MAX_ANNUAL_CUTI_HARI = 12;

    public function __construct(
        private readonly ApprovalWorkflowService $workflow = new ApprovalWorkflowService,
    ) {}

    /**
     * Ringkasan akumulasi cuti pegawai pada satu tahun kalender (maks. 12 hari/tahun).
     *
     * @return array{tahun: int, maksimal: int, terpakai: int, sisa: int, jumlah_pengajuan: int, is_exhausted: bool}
     */
    public function annualUsageSummary(int $pegawaiId, int $tahun): array
    {
        $rows = PengajuanCuti::query()
            ->where('pegawai_id', $pegawaiId)
            ->whereYear('tanggal_mulai', $tahun)
            ->whereIn('status', [
                PengajuanCuti::STATUS_DIAJUKAN,
                PengajuanCuti::STATUS_DISETUJUI,
            ])
            ->get(['lama_cuti']);

        $terpakai = (int) $rows->sum('lama_cuti');
        $maksimal = self::MAX_ANNUAL_CUTI_HARI;
        $sisa = max(0, $maksimal - $terpakai);

        return [
            'tahun' => $tahun,
            'maksimal' => $maksimal,
            'terpakai' => $terpakai,
            'sisa' => $sisa,
            'jumlah_pengajuan' => $rows->count(),
            'is_exhausted' => $terpakai >= $maksimal,
        ];
    }

    /**
     * @param  array{periode_cuti_id: int|string, jenis_cuti_id: int|string, tanggal_mulai: string, tanggal_selesai: string, keperluan: string, dokumen_path?: ?string}  $attributes
     */
    public function submit(Pegawai $pegawai, array $attributes): PengajuanCuti
    {
        return DB::transaction(function () use ($pegawai, $attributes): PengajuanCuti {
            $pegawai = Pegawai::query()->lockForUpdate()->findOrFail($pegawai->id);
            $periodeCuti = PeriodeCuti::query()->findOrFail((int) $attributes['periode_cuti_id']);
            $jenisCuti = JenisCuti::query()->findOrFail((int) $attributes['jenis_cuti_id']);
            $tanggalMulai = CarbonImmutable::parse($attributes['tanggal_mulai'])->startOfDay();
            $tanggalSelesai = CarbonImmutable::parse($attributes['tanggal_selesai'])->startOfDay();

            if (
                $tanggalMulai->toDateString() < $periodeCuti->tanggal_mulai->toDateString()
                || $tanggalSelesai->toDateString() > $periodeCuti->tanggal_selesai->toDateString()
            ) {
                throw ValidationException::withMessages([
                    'tanggal_mulai' => 'Tanggal cuti harus berada di dalam periode cuti yang dipilih.',
                ]);
            }

            $lamaCuti = $this->workingDays($tanggalMulai, $tanggalSelesai);
            if ($lamaCuti < 1) {
                throw ValidationException::withMessages([
                    'tanggal_mulai' => 'Rentang pengajuan harus mencakup setidaknya satu hari kerja.',
                ]);
            }

            if ($tanggalMulai->year !== $tanggalSelesai->year) {
                throw ValidationException::withMessages([
                    'tanggal_selesai' => 'Pengajuan cuti tidak dapat lintas tahun. Silakan ajukan terpisah untuk tahun berikutnya.',
                ]);
            }

            // Akumulasi cuti tahunan maksimal 12 hari dalam 1 tahun kalender
            $tahunCuti = $tanggalMulai->year;
            $annualSummary = $this->annualUsageSummary($pegawai->id, $tahunCuti);
            if ($annualSummary['is_exhausted']) {
                $nextYear = $tahunCuti + 1;
                throw ValidationException::withMessages([
                    'tanggal_mulai' => "Akumulasi cuti Anda pada tahun {$tahunCuti} sudah mencapai batas maksimal ".self::MAX_ANNUAL_CUTI_HARI." hari. Anda tidak dapat mengajukan cuti lagi dan harus menunggu tahun {$nextYear}.",
                ]);
            }

            if (($annualSummary['terpakai'] + $lamaCuti) > self::MAX_ANNUAL_CUTI_HARI) {
                throw ValidationException::withMessages([
                    'tanggal_selesai' => "Pengajuan {$lamaCuti} hari ini melebihi batas maksimal ".self::MAX_ANNUAL_CUTI_HARI." hari/tahun (terakumulasi {$annualSummary['terpakai']}/".self::MAX_ANNUAL_CUTI_HARI." hari pada tahun {$tahunCuti}, sisa {$annualSummary['sisa']} hari).",
                ]);
            }

            $hasOverlappingRequest = PengajuanCuti::query()
                ->where('pegawai_id', $pegawai->id)
                ->whereIn('status', [
                    PengajuanCuti::STATUS_DIAJUKAN,
                    PengajuanCuti::STATUS_DISETUJUI,
                ])
                ->whereDate('tanggal_mulai', '<=', $tanggalSelesai->toDateString())
                ->whereDate('tanggal_selesai', '>=', $tanggalMulai->toDateString())
                ->exists();
            $hasOverlappingIzin = PengajuanIzin::query()
                ->where('pegawai_id', $pegawai->id)
                ->whereIn('status', [
                    PengajuanIzin::STATUS_DIAJUKAN,
                    PengajuanIzin::STATUS_DISETUJUI,
                ])
                ->whereDate('tanggal_mulai', '<=', $tanggalSelesai->toDateString())
                ->whereDate('tanggal_selesai', '>=', $tanggalMulai->toDateString())
                ->exists();

            if ($hasOverlappingRequest || $hasOverlappingIzin) {
                throw ValidationException::withMessages([
                    'tanggal_mulai' => 'Tanggal pengajuan bertumpang tindih dengan permohonan cuti atau izin aktif lainnya.',
                ]);
            }

            if ($jenisCuti->standar_cuti > 0) {
                $jatahCuti = JatahCuti::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->where('periode_cuti_id', $periodeCuti->id)
                    ->where('jenis_cuti_id', $jenisCuti->id)
                    ->lockForUpdate()
                    ->first();

                if ($jatahCuti === null) {
                    throw ValidationException::withMessages([
                        'jenis_cuti_id' => 'Jatah untuk jenis dan periode cuti ini belum tersedia.',
                    ]);
                }

                $hariTerpesan = PengajuanCuti::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->where('periode_cuti_id', $periodeCuti->id)
                    ->where('jenis_cuti_id', $jenisCuti->id)
                    ->whereIn('status', [
                        PengajuanCuti::STATUS_DIAJUKAN,
                        PengajuanCuti::STATUS_DISETUJUI,
                    ])
                    ->sum('lama_cuti');

                if ($hariTerpesan + $lamaCuti > (float) $jatahCuti->jumlah_cuti) {
                    throw ValidationException::withMessages([
                        'tanggal_selesai' => 'Jumlah hari pengajuan melebihi sisa jatah cuti yang tersedia.',
                    ]);
                }
            }

            $stepMeta = $this->workflow->initialStepMeta(ApprovalWorkflowService::KODE_CUTI);
            $cleanKeperluan = trim(html_entity_decode(strip_tags((string) $attributes['keperluan']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $cleanAlamat = isset($attributes['alamat_tujuan'])
                ? trim(html_entity_decode(strip_tags((string) $attributes['alamat_tujuan']), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
                : null;
            $ttdPemohon = $this->sanitizeSignature($attributes['ttd_pemohon'] ?? null);

            $created = PengajuanCuti::create([
                'pegawai_id' => $pegawai->id,
                'periode_cuti_id' => $periodeCuti->id,
                'jenis_cuti_id' => $jenisCuti->id,
                'tanggal_mulai' => $tanggalMulai->toDateString(),
                'tanggal_selesai' => $tanggalSelesai->toDateString(),
                'lama_cuti' => $lamaCuti,
                'keperluan' => $cleanKeperluan,
                'alamat_tujuan' => $cleanAlamat !== '' ? $cleanAlamat : null,
                'no_hp_selama' => isset($attributes['no_hp_selama']) ? (trim((string) $attributes['no_hp_selama']) ?: null) : null,
                'pengganti_pegawai_id' => ! empty($attributes['pengganti_pegawai_id']) ? (int) $attributes['pengganti_pegawai_id'] : null,
                'pengganti_jabatan' => isset($attributes['pengganti_jabatan']) ? (trim((string) $attributes['pengganti_jabatan']) ?: null) : null,
                'atasan_user_id' => ! empty($attributes['atasan_user_id']) ? (int) $attributes['atasan_user_id'] : null,
                'atasan_jabatan_label' => isset($attributes['atasan_jabatan_label']) ? (trim((string) $attributes['atasan_jabatan_label']) ?: null) : null,
                'ttd_pemohon' => $ttdPemohon,
                'ttd_pemohon_at' => $ttdPemohon !== null ? now() : null,
                'dokumen_path' => $attributes['dokumen_path'] ?? null,
                'status' => PengajuanCuti::STATUS_DIAJUKAN,
                'current_step' => $stepMeta['current_step'],
                'total_steps' => $stepMeta['total_steps'],
            ]);

            HeaderNotificationService::invalidateCache();

            if ($created->atasan_user_id) {
                $atasan = User::with('pegawai')->find($created->atasan_user_id);
                app(ExternalNotificationService::class)->notifySubmission(
                    'Cuti',
                    $pegawai->nama ?: 'Pegawai',
                    "{$jenisCuti->nama} ({$lamaCuti} hari, {$tanggalMulai->format('d/m/Y')} s/d {$tanggalSelesai->format('d/m/Y')})",
                    $atasan,
                );
            }

            return $created;
        }, 3);
    }

    /**
     * @param  array<int, int>  $selectedIds
     */
    public function review(
        array $selectedIds,
        string $action,
        ?string $note,
        User $validator,
        ?string $signatureData = null,
        bool $saveSignature = false,
    ): int {
        return DB::transaction(function () use ($selectedIds, $action, $note, $validator, $signatureData, $saveSignature): int {
            $pengajuans = PengajuanCuti::query()
                ->with(['pegawai', 'jenisCuti', 'periodeCuti'])
                ->whereIn('id', $selectedIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($pengajuans->count() !== count($selectedIds)) {
                throw ValidationException::withMessages([
                    'selected_ids' => 'Salah satu pengajuan cuti tidak ditemukan.',
                ]);
            }

            foreach ($pengajuans as $pengajuan) {
                if ($pengajuan->status !== PengajuanCuti::STATUS_DIAJUKAN) {
                    throw ValidationException::withMessages([
                        'selected_ids' => "Pengajuan NUP {$pengajuan->pegawai->nip} bukan berstatus Diajukan.",
                    ]);
                }

                if ($action === PengajuanCuti::STATUS_DISETUJUI) {
                    $this->ensureAllowanceCanBeApproved($pengajuan);
                }
            }

            $cleanSig = $this->sanitizeSignature($signatureData);
            if ($cleanSig !== null && $saveSignature) {
                $validator->forceFill(['digital_signature' => $cleanSig])->save();
            }

            foreach ($pengajuans as $pengajuan) {
                $stepBefore = (int) ($pengajuan->current_step ?: 1);
                $this->workflow->processDecision(
                    $pengajuan,
                    ApprovalWorkflowService::KODE_CUTI,
                    $action,
                    $note,
                    $validator,
                );

                if ($action === PengajuanCuti::STATUS_DISETUJUI && $cleanSig !== null) {
                    $sigUpdate = match ($stepBefore) {
                        1 => ['ttd_atasan' => $cleanSig, 'ttd_atasan_by' => $validator->id, 'ttd_atasan_at' => now()],
                        2 => ['ttd_sdm' => $cleanSig, 'ttd_sdm_by' => $validator->id, 'ttd_sdm_at' => now()],
                        default => ['ttd_wr2' => $cleanSig, 'ttd_wr2_by' => $validator->id, 'ttd_wr2_at' => now()],
                    };
                    $pengajuan->update($sigUpdate);
                }

                $pengajuan->refresh();
                $pemohonUser = $pengajuan->pegawai?->user_id
                    ? User::with('pegawai')->find($pengajuan->pegawai->user_id)
                    : null;
                app(ExternalNotificationService::class)->notifyDecision(
                    'Cuti',
                    $pengajuan->statusLabel(),
                    $validator->name,
                    $note,
                    $pemohonUser,
                );
            }

            HeaderNotificationService::invalidateCache();

            return $pengajuans->count();
        }, 3);
    }

    private function sanitizeSignature(?string $data): ?string
    {
        if (! is_string($data)) {
            return null;
        }
        $trimmed = trim($data);
        if ($trimmed === '' || strlen($trimmed) > 500000) {
            return null;
        }

        if (str_starts_with($trimmed, 'data:image/png;base64,')) {
            return $trimmed;
        }

        if (str_starts_with($trimmed, 'iVBORw0KGgo') && preg_match('/^[A-Za-z0-9+\/=]+$/', $trimmed) === 1) {
            return 'data:image/png;base64,'.$trimmed;
        }

        return null;
    }

    private function ensureAllowanceCanBeApproved(PengajuanCuti $pengajuan): void
    {
        if ($pengajuan->jenisCuti->standar_cuti <= 0) {
            return;
        }

        $jatahCuti = JatahCuti::query()
            ->where('pegawai_id', $pengajuan->pegawai_id)
            ->where('periode_cuti_id', $pengajuan->periode_cuti_id)
            ->where('jenis_cuti_id', $pengajuan->jenis_cuti_id)
            ->lockForUpdate()
            ->first();

        if ($jatahCuti === null) {
            throw ValidationException::withMessages([
                'selected_ids' => "Jatah cuti NUP {$pengajuan->pegawai->nip} belum tersedia.",
            ]);
        }

        $hariTerpesan = PengajuanCuti::query()
            ->where('pegawai_id', $pengajuan->pegawai_id)
            ->where('periode_cuti_id', $pengajuan->periode_cuti_id)
            ->where('jenis_cuti_id', $pengajuan->jenis_cuti_id)
            ->whereIn('status', [
                PengajuanCuti::STATUS_DIAJUKAN,
                PengajuanCuti::STATUS_DISETUJUI,
            ])
            ->sum('lama_cuti');

        if ($hariTerpesan > (float) $jatahCuti->jumlah_cuti) {
            throw ValidationException::withMessages([
                'selected_ids' => "Jatah cuti NUP {$pengajuan->pegawai->nip} tidak mencukupi untuk persetujuan.",
            ]);
        }
    }

    private function workingDays(CarbonImmutable $start, CarbonImmutable $end): int
    {
        $holidays = HariLibur::query()
            ->whereDate('tanggal_mulai', '<=', $end->toDateString())
            ->where(function ($query) use ($start): void {
                $query->whereNull('tanggal_selesai')
                    ->orWhereDate('tanggal_selesai', '>=', $start->toDateString());
            })
            ->get(['tanggal_mulai', 'tanggal_selesai']);

        $workingDays = 0;
        for ($date = $start; $date->lte($end); $date = $date->addDay()) {
            if (! $date->isWeekday()) {
                continue;
            }

            $isHoliday = $holidays->contains(
                fn (HariLibur $holiday): bool => $date->gte($holiday->tanggal_mulai)
                    && $date->lte($holiday->tanggal_selesai ?? $holiday->tanggal_mulai),
            );

            if (! $isHoliday) {
                $workingDays++;
            }
        }

        return $workingDays;
    }
}
