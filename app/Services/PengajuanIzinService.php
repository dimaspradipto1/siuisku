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
            $cleanKet = trim(html_entity_decode(strip_tags((string) $attributes['keterangan']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $cleanAlamat = isset($attributes['alamat_tujuan'])
                ? trim(html_entity_decode(strip_tags((string) $attributes['alamat_tujuan']), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
                : null;
            $ttdPemohon = $this->sanitizeSignature($attributes['ttd_pemohon'] ?? null);

            $created = PengajuanIzin::create([
                'pegawai_id' => $pegawai->id,
                'jenis_izin_id' => $jenisIzin->id,
                'periode_cuti_id' => $periodeCuti?->id,
                'tanggal_mulai' => $tanggalMulai->toDateString(),
                'tanggal_selesai' => $tanggalSelesai->toDateString(),
                'lama_izin' => $lamaIzin,
                'keterangan' => $cleanKet,
                'alamat_tujuan' => $cleanAlamat !== '' ? $cleanAlamat : null,
                'no_hp_selama' => isset($attributes['no_hp_selama']) ? (trim((string) $attributes['no_hp_selama']) ?: null) : null,
                'pengganti_pegawai_id' => ! empty($attributes['pengganti_pegawai_id']) ? (int) $attributes['pengganti_pegawai_id'] : null,
                'pengganti_jabatan' => isset($attributes['pengganti_jabatan']) ? (trim((string) $attributes['pengganti_jabatan']) ?: null) : null,
                'atasan_user_id' => ! empty($attributes['atasan_user_id']) ? (int) $attributes['atasan_user_id'] : null,
                'atasan_jabatan_label' => isset($attributes['atasan_jabatan_label']) ? (trim((string) $attributes['atasan_jabatan_label']) ?: null) : null,
                'ttd_pemohon' => $ttdPemohon,
                'ttd_pemohon_at' => $ttdPemohon !== null ? now() : null,
                'dokumen_path' => $attributes['dokumen_path'] ?? null,
                'potong_cuti' => $jenisIzin->potong_cuti,
                'status' => PengajuanIzin::STATUS_DIAJUKAN,
                'current_step' => $stepMeta['current_step'],
                'total_steps' => $stepMeta['total_steps'],
            ]);

            HeaderNotificationService::invalidateCache();

            if ($created->atasan_user_id) {
                $atasan = User::with('pegawai')->find($created->atasan_user_id);
                app(ExternalNotificationService::class)->notifySubmission(
                    'Izin',
                    $pegawai->nama ?: 'Pegawai',
                    "{$jenisIzin->nama} ({$lamaIzin} hari, {$tanggalMulai->format('d/m/Y')} s/d {$tanggalSelesai->format('d/m/Y')})",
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
                        'selected_ids' => "Permohonan izin NUP {$pengajuan->pegawai->nip} bukan berstatus Diajukan.",
                    ]);
                }

                if ($action === PengajuanIzin::STATUS_DISETUJUI) {
                    $this->ensureAnnualAllowanceCanBeApproved($pengajuan);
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
                    ApprovalWorkflowService::KODE_IZIN,
                    $action,
                    $note,
                    $validator,
                );

                if ($action === PengajuanIzin::STATUS_DISETUJUI && $cleanSig !== null) {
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
                    'Izin',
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

            HeaderNotificationService::invalidateCache();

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
                'selected_ids' => "Jatah cuti Tahunan NUP {$pengajuan->pegawai->nip} belum tersedia.",
            ]);
        }

        $jatahCuti = $this->lockAnnualAllowance(
            $pengajuan->pegawai_id,
            $pengajuan->periode_cuti_id,
            $jenisCutiTahunan->id,
        );

        if ($jatahCuti === null) {
            throw ValidationException::withMessages([
                'selected_ids' => "Jatah cuti Tahunan NUP {$pengajuan->pegawai->nip} belum tersedia.",
            ]);
        }

        $hariTerpesan = $this->reservedAnnualLeaveDays(
            $pengajuan->pegawai_id,
            $pengajuan->periode_cuti_id,
            $jenisCutiTahunan->id,
        );

        if ($hariTerpesan > (float) $jatahCuti->jumlah_cuti) {
            throw ValidationException::withMessages([
                'selected_ids' => "Jatah cuti Tahunan NUP {$pengajuan->pegawai->nip} tidak mencukupi untuk persetujuan.",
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
