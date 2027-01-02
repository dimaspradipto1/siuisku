<?php

namespace App\Models;

use App\Models\Concerns\DeletesStoredFiles;
use Database\Factories\PengajuanCutiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

#[Fillable([
    'pegawai_id',
    'periode_cuti_id',
    'jenis_cuti_id',
    'tanggal_mulai',
    'tanggal_selesai',
    'lama_cuti',
    'keperluan',
    'alamat_tujuan',
    'no_hp_selama',
    'pengganti_pegawai_id',
    'pengganti_jabatan',
    'atasan_user_id',
    'atasan_jabatan_label',
    'wr2_user_id',
    'wr2_jabatan_label',
    'ttd_pemohon',
    'ttd_pemohon_at',
    'ttd_atasan',
    'ttd_atasan_by',
    'ttd_atasan_at',
    'ttd_sdm',
    'ttd_sdm_by',
    'ttd_sdm_at',
    'ttd_wr2',
    'ttd_wr2_by',
    'ttd_wr2_at',
    'dokumen_path',
    'status',
    'current_step',
    'total_steps',
    'catatan_validasi',
    'validated_by',
    'validated_at',
    'verification_token',
])]
class PengajuanCuti extends Model
{
    use DeletesStoredFiles;

    /** @return array<int, string> */
    public function storedFileColumns(): array
    {
        return ['dokumen_path'];
    }
    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const STATUSES = [
        self::STATUS_DIAJUKAN => 'Diajukan',
        self::STATUS_DISETUJUI => 'Disetujui',
        self::STATUS_DITOLAK => 'Ditolak',
        self::STATUS_DIBATALKAN => 'Dibatalkan',
    ];

    /** @use HasFactory<PengajuanCutiFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'lama_cuti' => 'integer',
            'current_step' => 'integer',
            'total_steps' => 'integer',
            'validated_at' => 'datetime',
            'ttd_pemohon_at' => 'datetime',
            'ttd_atasan_at' => 'datetime',
            'ttd_sdm_at' => 'datetime',
            'ttd_wr2_at' => 'datetime',
        ];
    }

    public function penggantiPegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pengganti_pegawai_id');
    }

    public function atasanUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atasan_user_id');
    }

    public function wr2User(): BelongsTo
    {
        return $this->belongsTo(User::class, 'wr2_user_id');
    }

    public function ttdAtasanUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ttd_atasan_by');
    }

    public function ttdSdmUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ttd_sdm_by');
    }

    public function ttdWr2User(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ttd_wr2_by');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function periodeCuti(): BelongsTo
    {
        return $this->belongsTo(PeriodeCuti::class);
    }

    public function jenisCuti(): BelongsTo
    {
        return $this->belongsTo(JenisCuti::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function approvalLogs(): MorphMany
    {
        return $this->morphMany(PengajuanApprovalLog::class, 'approvable')->orderBy('step_order')->orderBy('id');
    }

    public function statusLabel(): string
    {
        if ($this->status === self::STATUS_DIAJUKAN && ($this->total_steps ?? 1) > 1) {
            $step = (int) ($this->current_step ?? 1);
            $total = (int) $this->total_steps;

            if ($total === 3) {
                $stageName = match ($step) {
                    1 => 'Atasan',
                    2 => 'SDM',
                    3 => 'WR II',
                    default => "Tahap {$step}",
                };

                return "Menunggu {$stageName} ({$step}/{$total})";
            }

            return "Diajukan (Tahap {$step}/{$total})";
        }

        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_DIAJUKAN => 'bg-primary-subtle text-primary',
            self::STATUS_DISETUJUI => 'bg-success-subtle text-success',
            self::STATUS_DITOLAK => 'bg-danger-subtle text-danger',
            self::STATUS_DIBATALKAN => 'bg-secondary-subtle text-secondary',
            default => 'bg-secondary-subtle text-secondary',
        };
    }

    public function ensureVerificationToken(): string
    {
        if (filled($this->verification_token)) {
            return (string) $this->verification_token;
        }

        $token = Str::random(40);
        if (Schema::hasColumn($this->getTable(), 'verification_token')) {
            $this->forceFill(['verification_token' => $token])->saveQuietly();
        }

        return $token;
    }
}
