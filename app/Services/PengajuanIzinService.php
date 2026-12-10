<?php

namespace App\Services;

use App\Models\JatahCuti;
use App\Models\JenisCuti;
use App\Models\JenisIzin;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PeriodeCuti;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengajuanIzinService
{
    public function __construct(
        private readonly ApprovalWorkflowService $workflow = new ApprovalWorkflowService,
    ) {}

    /**
     * @param  array{jenis_izin_id: int|string, tanggal_mulai: string, tanggal_selesai: string, keterangan: string, dokumen_path?: ?string}  $attributes
     */
    public function submit(Pegawai $pegawai, array $attributes): PengajuanIzin
    {
        return DB::transaction(function () use ($pegawai, $attributes): PengajuanIzin {
            $pegawai = Pegawai::query()->lockForUpdate()->findOrFail($pegawai->id);
            $jenisIzin = JenisIzin::query()->findOrFail((int) $attributes['jenis_izin_id']);
            $tanggalMulai = CarbonImmutable::parse($attributes['tanggal_mulai'])->startOfDay();
            $tanggalSelesai = CarbonImmutable::parse($attributes['tanggal_selesai'])->startOfDay();
            $lamaIzin = (int) $tanggalMulai->diffInDays($tanggalSelesai) + 1;

            if ($jenisIzin->maksimal_hari !== null && $lamaIzin > $jenisIzin->maksimal_hari) {
                throw ValidationException::withMessages([
                    'tanggal_selesai' => "Durasi izin melebihi maksimal {$jenisIzin->maksimal_hari} hari untuk jenis izin ini.",
                ]);
            }

            $hasOverlappingCuti = PengajuanCuti::query()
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

            if ($hasOverlappingCuti || $hasOverlappingIzin) {
                throw ValidationException::withMessages([
                    'tanggal_mulai' => 'Tanggal izin bertumpang tindih dengan permohonan cuti atau izin aktif lainnya.',
                ]);
            }

            $periodeCuti = null;
            if ($jenisIzin->potong_cuti) {
                $periodeCutis = PeriodeCuti::query()
                    ->whereDate('tanggal_mulai', '<=', $tanggalMulai->toDateString())
                    ->whereDate('tanggal_selesai', '>=', $tanggalSelesai->toDateString())
                    ->orderBy('tanggal_mulai')
                    ->orderBy('id')
                    ->get();

                if ($periodeCutis->count() !== 1) {
                    throw ValidationException::withMessages([
                        'tanggal_mulai' => 'Tidak ditemukan satu Periode Cuti yang mencakup seluruh tanggal izin.',
                    ]);
                }

                $periodeCuti = $periodeCutis->sole();
                $jenisCutiTahunan = JenisCuti::query()
                    ->where('kode', JenisCuti::KODE_TAHUNAN)
                    ->first();

                if ($jenisCutiTahunan === null) {
                    throw ValidationException::withMessages([
                        'jenis_izin_id' => 'Jenis cuti Tahunan belum tersedia.',
                    ]);
                }

                $jatahCuti = $this->lockAnnualAllowance($pegawai->id, $periodeCuti->id, $jenisCutiTahunan->id);
                if ($jatahCuti === null) {
                    throw ValidationException::withMessages([
                        'jenis_izin_id' => 'Jatah cuti Tahunan untuk periode izin ini belum tersedia.',
                    ]);
                }

                $hariTerpesan = $this->reservedAnnualLeaveDays($pegawai->id, $periodeCuti->id, $jenisCutiTahunan->id);
                if ($hariTerpesan + $lamaIzin > (float) $jatahCuti->jumlah_cuti) {
                    throw ValidationException::withMessages([
                        'tanggal_selesai' => 'Jumlah hari izin melebihi sisa jatah cuti Tahunan yang tersedia.',
                    ]);
                }
            }

            $stepMeta = $this->workflow->initialStepMeta(ApprovalWorkflowService::KODE_IZIN);

            return PengajuanIzin::create([
                'pegawai_id' => $pegawai->id,
                'jenis_izin_id' => $jenisIzin->id,
                'periode_cuti_id' => $periodeCuti?->id,
                'tanggal_mulai' => $tanggalMulai->toDateString(),
                'tanggal_selesai' => $tanggalSelesai->toDateString(),
                'lama_izin' => $lamaIzin,
                'keterangan' => trim($attributes['keterangan']),
                'dokumen_path' => $attributes['dokumen_path'] ?? null,
                'potong_cuti' => $jenisIzin->potong_cuti,
                'status' => PengajuanIzin::STATUS_DIAJUKAN,
                'current_step' => $stepMeta['current_step'],
                'total_steps' => $stepMeta['total_steps'],
            ]);
        }, 3);
    }

    /**
     * @param  array<int, int>  $selectedIds
     */
    public function review(array $selectedIds, string $action, ?string $note, User $validator): int
    {
        return DB::transaction(function () use ($selectedIds, $action, $note, $validator): int {
            $pengajuans = PengajuanIzin::query()
                ->with(['pegawai', 'jenisIzin'])
                ->whereIn('id', $selectedIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($pengajuans->count() !== count($selectedIds)) {
                throw ValidationException::withMessages([
                    'selected_ids' => 'Salah satu permohonan izin tidak ditemukan.',
                ]);
            }

            foreach ($pengajuans as $pengajuan) {
                if ($pengajuan->status !== PengajuanIzin::STATUS_DIAJUKAN) {
                    throw ValidationException::withMessages([
                        'selected_ids' => "Permohonan izin NIP {$pengajuan->pegawai->nip} bukan berstatus Diajukan.",
                    ]);
                }

                if ($action === PengajuanIzin::STATUS_DISETUJUI) {
                    $this->ensureAnnualAllowanceCanBeApproved($pengajuan);
                }
            }

            foreach ($pengajuans as $pengajuan) {
                $this->workflow->processDecision(
                    $pengajuan,
                    ApprovalWorkflowService::KODE_IZIN,
                    $action,
                    $note,
                    $validator,
                );
            }

            return $pengajuans->count();
        }, 3);
    }

    /**
     * @param  array<int, int>  $selectedIds
     */
    public function cancelOwn(array $selectedIds, Pegawai $pegawai): int
    {
        return DB::transaction(function () use ($selectedIds, $pegawai): int {
            $pengajuans = PengajuanIzin::query()
                ->whereIn('id', $selectedIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($pengajuans->count() !== count($selectedIds)) {
                throw ValidationException::withMessages([
                    'selected_ids' => 'Salah satu permohonan izin tidak ditemukan.',
                ]);
            }

            foreach ($pengajuans as $pengajuan) {
                if ($pengajuan->pegawai_id !== $pegawai->id || $pengajuan->status !== PengajuanIzin::STATUS_DIAJUKAN) {
                    throw ValidationException::withMessages([
                        'selected_ids' => 'Hanya permohonan izin sendiri yang berstatus Diajukan yang dapat dibatalkan.',
                    ]);
                }
            }

            foreach ($pengajuans as $pengajuan) {
                $pengajuan->update(['status' => PengajuanIzin::STATUS_DIBATALKAN]);
            }

            return $pengajuans->count();
        }, 3);
    }

    private function ensureAnnualAllowanceCanBeApproved(PengajuanIzin $pengajuan): void
    {
        if (! $pengajuan->potong_cuti) {
            return;
        }

        $jenisCutiTahunan = JenisCuti::query()
            ->where('kode', JenisCuti::KODE_TAHUNAN)
            ->first();

        if ($jenisCutiTahunan === null || $pengajuan->periode_cuti_id === null) {
            throw ValidationException::withMessages([
                'selected_ids' => "Jatah cuti Tahunan NIP {$pengajuan->pegawai->nip} belum tersedia.",
            ]);
        }

        $jatahCuti = $this->lockAnnualAllowance(
            $pengajuan->pegawai_id,
            $pengajuan->periode_cuti_id,
            $jenisCutiTahunan->id,
        );

        if ($jatahCuti === null) {
            throw ValidationException::withMessages([
                'selected_ids' => "Jatah cuti Tahunan NIP {$pengajuan->pegawai->nip} belum tersedia.",
            ]);
        }

        $hariTerpesan = $this->reservedAnnualLeaveDays(
            $pengajuan->pegawai_id,
            $pengajuan->periode_cuti_id,
            $jenisCutiTahunan->id,
        );

        if ($hariTerpesan > (float) $jatahCuti->jumlah_cuti) {
            throw ValidationException::withMessages([
                'selected_ids' => "Jatah cuti Tahunan NIP {$pengajuan->pegawai->nip} tidak mencukupi untuk persetujuan.",
            ]);
        }
    }

    private function lockAnnualAllowance(int $pegawaiId, int $periodeCutiId, int $jenisCutiId): ?JatahCuti
    {
        return JatahCuti::query()
            ->where('pegawai_id', $pegawaiId)
            ->where('periode_cuti_id', $periodeCutiId)
            ->where('jenis_cuti_id', $jenisCutiId)
            ->lockForUpdate()
            ->first();
    }

    private function reservedAnnualLeaveDays(int $pegawaiId, int $periodeCutiId, int $jenisCutiId): int
    {
        $cutiDays = PengajuanCuti::query()
            ->where('pegawai_id', $pegawaiId)
            ->where('periode_cuti_id', $periodeCutiId)
            ->where('jenis_cuti_id', $jenisCutiId)
            ->whereIn('status', [
                PengajuanCuti::STATUS_DIAJUKAN,
                PengajuanCuti::STATUS_DISETUJUI,
            ])
            ->sum('lama_cuti');
        $izinDays = PengajuanIzin::query()
            ->where('pegawai_id', $pegawaiId)
            ->where('periode_cuti_id', $periodeCutiId)
            ->where('potong_cuti', true)
            ->whereIn('status', [
                PengajuanIzin::STATUS_DIAJUKAN,
                PengajuanIzin::STATUS_DISETUJUI,
            ])
            ->sum('lama_izin');

        return (int) $cutiDays + (int) $izinDays;
    }
}
