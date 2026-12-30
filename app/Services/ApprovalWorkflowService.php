<?php

namespace App\Services;

use App\Models\JenisValidasi;
use App\Models\PengajuanApprovalLog;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PinjamanPegawai;
use App\Models\SettingValidasiStep;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ApprovalWorkflowService
{
    public const KODE_CUTI = 'C';

    public const KODE_IZIN = 'I';

    public const KODE_PINJAMAN = 'PNJ';

    /**
     * @return Collection<int, SettingValidasiStep>
     */
    public function stepsFor(string $kodeValidasi): Collection
    {
        if (! Schema::hasTable('jenis_validasis') || ! Schema::hasTable('setting_validasi_steps')) {
            return collect();
        }

        $jenis = JenisValidasi::query()
            ->where('kode', $kodeValidasi)
            ->with(['steps.role'])
            ->first();

        return $jenis ? $jenis->steps->sortBy('urutan')->values() : collect();
    }

    /**
     * @return array{current_step: int, total_steps: int}
     */
    public function initialStepMeta(string $kodeValidasi): array
    {
        $steps = $this->stepsFor($kodeValidasi);

        return [
            'current_step' => 1,
            'total_steps' => max(1, $steps->count()),
        ];
    }

    /**
     * Build complete visual milestone timeline from submission through all approval stages.
     *
     * @return array<int, array{order: int, title: string, state: string, status_text: string, actor: string, acted_at: string, catatan: string}>
     */
    public function buildMilestoneTimeline(
        PengajuanCuti|PengajuanIzin|PinjamanPegawai $pengajuan,
        string $kodeValidasi,
        ?string $pemohonNama = null,
    ): array {
        $pemohon = $pemohonNama
            ?: ($pengajuan->pegawai?->nama ?? 'Pegawai');
        $submittedAt = $pengajuan->created_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-';

        $milestones = [
            [
                'order' => 0,
                'title' => 'Pengajuan Diajukan',
                'state' => 'done',
                'status_text' => 'Diajukan',
                'actor' => $pemohon,
                'acted_at' => $submittedAt,
                'catatan' => '',
            ],
        ];

        $steps = $this->stepsFor($kodeValidasi);
        $logs = $pengajuan->relationLoaded('approvalLogs')
            ? $pengajuan->approvalLogs
            : $pengajuan->approvalLogs()->with('approver:id,name')->get();
        $logsByStep = $logs->keyBy('step_order');

        if ($steps->isEmpty()) {
            $defaultLabels = $kodeValidasi === self::KODE_CUTI
                ? [1 => 'Validasi Atasan Unit', 2 => 'Validasi SDM', 3 => 'Persetujuan Akhir WR II']
                : [1 => 'Validasi Atasan Unit', 2 => 'Validasi SDM'];
            $stepDefs = collect($defaultLabels)->map(fn (string $label, int $ord) => (object) [
                'urutan' => $ord,
                'nama' => $label,
            ])->values();
        } else {
            $stepDefs = $steps->values()->map(fn (SettingValidasiStep $s, int $i) => (object) [
                'urutan' => $i + 1,
                'nama' => $s->nama ?: ('Tahap '.($i + 1)),
            ]);
        }

        $status = (string) $pengajuan->status;
        $currentStep = (int) ($pengajuan->current_step ?: 1);
        $isFinalApproved = $status === 'disetujui';
        $isRejected = $status === 'ditolak';
        $isCancelled = $status === 'dibatalkan';
        $stopped = false;

        foreach ($stepDefs as $def) {
            $ord = (int) $def->urutan;
            $log = $logsByStep->get($ord);

            if ($log) {
                $action = strtolower((string) $log->action);
                if (in_array($action, ['ditolak', 'tolak', 'rejected'], true)) {
                    $state = 'rejected';
                    $statusText = 'Ditolak';
                    $stopped = true;
                } elseif (in_array($action, ['dibatalkan', 'batal', 'cancelled'], true)) {
                    $state = 'cancelled';
                    $statusText = 'Dibatalkan';
                    $stopped = true;
                } else {
                    $state = 'done';
                    $statusText = 'Disetujui';
                }

                $milestones[] = [
                    'order' => $ord,
                    'title' => (string) $def->nama,
                    'state' => $state,
                    'status_text' => $statusText,
                    'actor' => $log->approver?->name ?? '-',
                    'acted_at' => $log->acted_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-',
                    'catatan' => (string) ($log->catatan ?? ''),
                ];

                continue;
            }

            if ($isFinalApproved) {
                $milestones[] = [
                    'order' => $ord,
                    'title' => (string) $def->nama,
                    'state' => 'done',
                    'status_text' => 'Disetujui',
                    'actor' => $pengajuan->reviewer?->name ?? '-',
                    'acted_at' => $pengajuan->reviewed_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-',
                    'catatan' => '',
                ];
            } elseif ($stopped || $isRejected || $isCancelled) {
                $milestones[] = [
                    'order' => $ord,
                    'title' => (string) $def->nama,
                    'state' => 'upcoming',
                    'status_text' => $isCancelled ? 'Dibatalkan' : 'Tidak Dilanjutkan',
                    'actor' => '-',
                    'acted_at' => '-',
                    'catatan' => '',
                ];
            } elseif ($ord === $currentStep) {
                $milestones[] = [
                    'order' => $ord,
                    'title' => (string) $def->nama,
                    'state' => 'current',
                    'status_text' => 'Menunggu Persetujuan',
                    'actor' => 'Sedang diproses',
                    'acted_at' => '-',
                    'catatan' => '',
                ];
            } else {
                $milestones[] = [
                    'order' => $ord,
                    'title' => (string) $def->nama,
                    'state' => 'upcoming',
                    'status_text' => 'Menunggu Tahap Sebelumnya',
                    'actor' => '-',
                    'acted_at' => '-',
                    'catatan' => '',
                ];
            }
        }

        return $milestones;
    }

    public function currentStepFor(PengajuanCuti|PengajuanIzin|PinjamanPegawai $pengajuan, string $kodeValidasi): ?SettingValidasiStep
    {
        $steps = $this->stepsFor($kodeValidasi);
        if ($steps->isEmpty()) {
            return null;
        }

        $index = max(0, ((int) ($pengajuan->current_step ?: 1)) - 1);

        return $steps->get($index) ?? $steps->last();
    }

    public function canApprove(User $validator, PengajuanCuti|PengajuanIzin|PinjamanPegawai $pengajuan, string $kodeValidasi): bool
    {
        $hasBasePermission = $kodeValidasi === self::KODE_PINJAMAN
            ? ($validator->hasPermission('validasi.approve') || $validator->hasPermission('payroll.approve') || $validator->hasPermission('payroll.process'))
            : $validator->hasPermission('cuti.approve');

        if (! $hasBasePermission) {
            return false;
        }

        if ($validator->isSuperAdmin()) {
            return true;
        }

        // Unit scope enforcement for unit-scoped leaders
        $scopedUnits = $validator->scopedUnitKerjaIds();
        if (is_array($scopedUnits)) {
            if (! $pengajuan->pegawai?->belongsToAnyUnitKerja($scopedUnits)) {
                return false;
            }
        }

        $step = $this->currentStepFor($pengajuan, $kodeValidasi);
        if ($step === null || $step->role === null) {
            return true;
        }

        // Legacy fallback when user has no user_roles rows (e.g. seeded/test admin with users.roles = 'admin')
        if ($validator->userRoles()->doesntExist() && in_array(strtolower((string) $validator->roles), ['super admin', 'superadmin', 'admin'], true)) {
            return true;
        }

        $stepRoleKode = (string) $step->role->kode;
        $stepNameLower = mb_strtolower((string) $step->nama);

        // Tahap khusus Wakil Rektor II (WR II) pada role pimpinan_universitas
        $isWr2Step = $stepRoleKode === 'pimpinan_universitas'
            && (str_contains($stepNameLower, 'wakil rektor ii') || str_contains($stepNameLower, 'wr ii'));

        if ($isWr2Step) {
            if (! $validator->hasRoleId((int) $step->role_id)) {
                return false;
            }

            return $this->isAuthorizedWr2($validator, (int) $step->role_id);
        }

        // Exact role match
        if ($validator->hasRoleId((int) $step->role_id)) {
            return true;
        }

        // Tahap SDM (Kepegawaian): izinkan role rumpun SDM yang memiliki permission approve (admin_kepegawaian, kabid_sdm, operator_sdm, staff_kepegawaian)
        if (in_array($stepRoleKode, ['admin_kepegawaian', 'kabid_sdm'], true)) {
            $activeRole = $validator->activeRole();
            if ($activeRole !== null) {
                if (in_array($activeRole->kode, ['admin_kepegawaian', 'kabid_sdm', 'operator_sdm', 'staff_kepegawaian'], true)) {
                    return true;
                }
            } elseif ($validator->userRoles()
                ->whereHas('role', fn ($q) => $q->whereIn('kode', ['admin_kepegawaian', 'kabid_sdm', 'operator_sdm', 'staff_kepegawaian']))
                ->exists()) {
                return true;
            }
        }

        // For unit-scoped steps (e.g. Atasan Langsung / Kepala Unit), allow any unit-scoped leader covering the employee's unit
        if ($step->role->scope === 'unit' && is_array($scopedUnits)) {
            return true;
        }

        return false;
    }

    private function isAuthorizedWr2(User $validator, int $pimpinanUnivRoleId): bool
    {
        $assignments = $validator->userRoles()
            ->with('jenisJabatanStruktural:id,kode,nama')
            ->where('role_id', $pimpinanUnivRoleId)
            ->get();

        // Jika role pimpinan_universitas belum di-plot jabatan struktural spesifik, tetap izinkan
        $withJabatan = $assignments->filter(fn ($ur) => $ur->jenisJabatanStruktural !== null);
        if ($withJabatan->isEmpty()) {
            return true;
        }

        return $withJabatan->contains(function ($ur): bool {
            $kode = strtoupper(trim((string) $ur->jenisJabatanStruktural?->kode));
            $nama = mb_strtolower(trim((string) $ur->jenisJabatanStruktural?->nama));

            return in_array($kode, ['WR2', 'WRII', 'WR-2', 'WR-II'], true)
                || str_contains($nama, 'wakil rektor ii')
                || str_contains($nama, 'wr ii');
        });
    }

    /**
     * Validate approver authorization, write approval audit log, and advance or finalize status.
     *
     * @return array{final_status: string, current_step: int, total_steps: int, is_final: bool, step_name: string}
     */
    public function processDecision(
        PengajuanCuti|PengajuanIzin|PinjamanPegawai $pengajuan,
        string $kodeValidasi,
        string $action,
        ?string $note,
        User $validator,
    ): array {
        $steps = $this->stepsFor($kodeValidasi);
        $totalSteps = max(1, (int) ($pengajuan->total_steps ?: $steps->count()));
        $currentStepNum = max(1, (int) ($pengajuan->current_step ?: 1));
        $step = $this->currentStepFor($pengajuan, $kodeValidasi);
        $stepName = $step?->nama ?? "Validasi Tahap {$currentStepNum}";

        if (! $this->canApprove($validator, $pengajuan, $kodeValidasi)) {
            $requiredRole = $step?->role?->nama ?? 'Validator Berwenang';
            throw ValidationException::withMessages([
                'selected_ids' => "Anda tidak berwenang memproses pengajuan {$pengajuan->pegawai?->nama} pada {$stepName} (memerlukan role {$requiredRole} sesuai unit kerja).",
            ]);
        }

        $now = now();
        $isFinalApproval = $action === 'disetujui' && $currentStepNum >= $totalSteps;
        $nextStepNum = ($action === 'disetujui' && ! $isFinalApproval) ? $currentStepNum + 1 : $currentStepNum;
        $finalApprovedStatus = $pengajuan instanceof PinjamanPegawai ? PinjamanPegawai::STATUS_AKTIF : 'disetujui';
        $resultingStatus = ($action === 'disetujui')
            ? ($isFinalApproval ? $finalApprovedStatus : 'diajukan')
            : $action;

        if (Schema::hasTable('pengajuan_approval_logs')) {
            PengajuanApprovalLog::create([
                'approvable_type' => $pengajuan::class,
                'approvable_id' => $pengajuan->id,
                'step_order' => $currentStepNum,
                'step_name' => $stepName,
                'role_id' => $step?->role_id ?? $validator->activeRole()?->id,
                'approver_id' => $validator->id,
                'action' => $action,
                'catatan' => $note,
                'acted_at' => $now,
            ]);
        }

        $pengajuan->update([
            'status' => $resultingStatus,
            'current_step' => $nextStepNum,
            'total_steps' => $totalSteps,
            'catatan_validasi' => $note,
            'validated_by' => $validator->id,
            'validated_at' => $now,
        ]);

        return [
            'final_status' => $resultingStatus,
            'current_step' => $nextStepNum,
            'total_steps' => $totalSteps,
            'is_final' => $resultingStatus !== 'diajukan',
            'step_name' => $stepName,
        ];
    }
}
