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
            $pegawaiUnitId = (int) ($pengajuan->pegawai?->unit_kerja_id ?? 0);
            if ($pegawaiUnitId === 0 || ! in_array($pegawaiUnitId, $scopedUnits, true)) {
                return false;
            }
        }

        $step = $this->currentStepFor($pengajuan, $kodeValidasi);
        if ($step === null || $step->role === null) {
            return true;
        }

        // Exact role match
        if ($validator->hasRoleId((int) $step->role_id)) {
            return true;
        }

        // For unit-scoped steps (e.g. Atasan Langsung / Kepala Unit), allow any unit-scoped leader covering the employee's unit
        if ($step->role->scope === 'unit' && is_array($scopedUnits)) {
            return true;
        }

        // Legacy fallback when user has no user_roles rows (e.g. seeded/test admin with users.roles = 'admin')
        if ($validator->userRoles()->doesntExist() && in_array(strtolower((string) $validator->roles), ['super admin', 'superadmin', 'admin'], true)) {
            return true;
        }

        return false;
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
