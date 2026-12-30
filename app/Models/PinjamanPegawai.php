<?php

namespace App\Models;

use App\Models\Concerns\DeletesStoredFiles;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'pegawai_id',
    'jenis_pinjaman_id',
    'tanggal_pinjam',
    'mulai_potong_periode',
    'potong_gaji',
    'potong_insentif',
    'pokok_pinjaman',
    'tenor_bulan',
    'cicilan_per_bulan',
    'total_terbayar',
    'sisa_pinjaman',
    'denda_per_bulan',
    'terakhir_bayar_periode',
    'denda_terbayar',
    'status',
    'current_step',
    'total_steps',
    'catatan',
    'komitmen_pembayaran',
    'dokumen_path',
    'catatan_validasi',
    'validated_by',
    'validated_at',
    'lunas_at',
    'lunas_by',
])]
class PinjamanPegawai extends Model
{
    use DeletesStoredFiles;

    public function mulaiPotongPeriodeLabel(string $fallback = '-'): string
    {
        $raw = trim((string) ($this->mulai_potong_periode ?? ''));
        if ($raw === '') {
            return $fallback;
        }

        if (preg_match('/^\d{4}-\d{2}$/', $raw) === 1) {
            try {
                return \Carbon\Carbon::createFromFormat('Y-m', $raw)
                    ->locale('id')
                    ->translatedFormat('F Y');
            } catch (\Throwable) {
                return $raw;
            }
        }

        return $raw;
    }

    /** @return array<int, string> */
    public function storedFileColumns(): array
    {
        return ['dokumen_path'];
    }
    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_LUNAS = 'lunas';

    public const MAX_GAJI_RATIO_PERSEN = 40;

    public const MAX_INSENTIF_RATIO_PERSEN = 50;

    public const DEFAULT_DENDA_PER_BULAN = 100000;

    public const STATUSES = [
        self::STATUS_DIAJUKAN => 'Diajukan',
        self::STATUS_AKTIF => 'Aktif (Disetujui)',
        self::STATUS_DITOLAK => 'Ditolak',
        self::STATUS_LUNAS => 'Lunas',
    ];

    public const SUMBER_FILTERS = [
        'gaji' => 'Potong Gaji (≤40%)',
        'insentif' => 'Potong Insentif Panitia (≤50%)',
        'keduanya' => 'Gaji & Insentif Panitia',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date',
            'potong_gaji' => 'boolean',
            'potong_insentif' => 'boolean',
            'pokok_pinjaman' => 'integer',
            'tenor_bulan' => 'integer',
            'cicilan_per_bulan' => 'integer',
            'total_terbayar' => 'integer',
            'sisa_pinjaman' => 'integer',
            'denda_per_bulan' => 'integer',
            'denda_terbayar' => 'integer',
            'current_step' => 'integer',
            'total_steps' => 'integer',
            'validated_at' => 'datetime',
            'lunas_at' => 'datetime',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function jenisPinjaman(): BelongsTo
    {
        return $this->belongsTo(JenisPinjaman::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function lunasByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lunas_by');
    }

    public function approvalLogs(): MorphMany
    {
        return $this->morphMany(PengajuanApprovalLog::class, 'approvable')->orderBy('step_order')->orderBy('id');
    }

    public function pembayarans(): HasMany
    {
        return $this->hasMany(PinjamanPembayaran::class)->latest('tanggal_bayar')->latest('id');
    }

    public function sumberPotongKey(): string
    {
        if ($this->potong_gaji && $this->potong_insentif) {
            return 'keduanya';
        }
        if ($this->potong_insentif && ! $this->potong_gaji) {
            return 'insentif';
        }

        return 'gaji';
    }

    public function sumberPotongLabel(): string
    {
        return self::SUMBER_FILTERS[$this->sumberPotongKey()] ?? 'Potong Gaji (≤40%)';
    }

    /**
     * Hitung jumlah bulan keterlambatan secara deterministik (melewati > 1 bulan dari bulan komitmen
     * atau dari bulan pembayaran terakhir tanpa ada pembayaran).
     */
    public function lateMonthsCount(?string $referencePeriode = null): int
    {
        if ($this->status !== self::STATUS_AKTIF || $this->sisa_pinjaman <= 0) {
            return 0;
        }

        $basePeriode = $this->terakhir_bayar_periode ?: $this->mulai_potong_periode;
        if (! is_string($basePeriode) || ! preg_match('/^\d{4}-\d{2}$/', $basePeriode)) {
            return 0;
        }

        $ref = $referencePeriode ?: now('Asia/Jakarta')->format('Y-m');
        if (! preg_match('/^\d{4}-\d{2}$/', $ref) || $ref <= $basePeriode) {
            return 0;
        }

        [$baseYear, $baseMonth] = array_map('intval', explode('-', $basePeriode));
        [$refYear, $refMonth] = array_map('intval', explode('-', $ref));

        $diffMonths = (($refYear - $baseYear) * 12) + ($refMonth - $baseMonth);

        // Grace 1 bulan: lewat dari 1 bulan tanpa pembayaran -> mulai kena denda Rp 100.000/bulan
        return max(0, $diffMonths - 1);
    }

    public function runningLateFee(?string $referencePeriode = null): int
    {
        $rate = max(0, (int) ($this->denda_per_bulan ?? self::DEFAULT_DENDA_PER_BULAN));

        return $this->lateMonthsCount($referencePeriode) * $rate;
    }

    public function totalTagihan(?string $referencePeriode = null): int
    {
        return max(0, (int) $this->sisa_pinjaman) + $this->runningLateFee($referencePeriode);
    }

    /**
     * Susun milestone pemotongan bulanan (Bulan ke-1 s/d tenor) lengkap dengan
     * status realisasi pembayaran (Potong Gaji / Insentif Panitia / Lunas Otomatis).
     *
     * @return array{paid_count: int, total_months: int, progress_percent: int, is_auto_lunas: bool, items: array<int, array<string, mixed>>}
     */
    public function monthlyDeductionMilestones(): array
    {
        $tenor = max(1, (int) $this->tenor_bulan);
        $pokok = max(0, (int) $this->pokok_pinjaman);
        $cicilan = max(0, (int) $this->cicilan_per_bulan);

        $startRaw = trim((string) ($this->mulai_potong_periode ?? ''));
        if (preg_match('/^\d{4}-\d{2}$/', $startRaw) === 1) {
            $startMonth = \Carbon\Carbon::createFromFormat('Y-m', $startRaw)->startOfMonth();
        } else {
            $startMonth = ($this->tanggal_pinjam?->copy() ?? now('Asia/Jakarta'))->startOfMonth();
        }

        $payments = $this->relationLoaded('pembayarans')
            ? $this->pembayarans
            : $this->pembayarans()->with('recorder:id,name')->get();

        $paymentsByPeriod = [];
        foreach ($payments as $pay) {
            $key = trim((string) ($pay->periode_kode ?? ''));
            if (preg_match('/^\d{4}-\d{2}$/', $key) !== 1 && $pay->tanggal_bayar) {
                $key = $pay->tanggal_bayar->format('Y-m');
            }
            if ($key !== '') {
                $paymentsByPeriod[$key][] = $pay;
            }
        }

        $nowPeriode = now('Asia/Jakarta')->format('Y-m');
        $isLunas = $this->status === self::STATUS_LUNAS || (int) $this->sisa_pinjaman <= 0;
        $remainingPlanned = $pokok;
        $items = [];
        $paidCount = 0;

        for ($i = 1; $i <= $tenor; $i++) {
            $monthCarbon = $startMonth->copy()->addMonths($i - 1);
            $periodeKey = $monthCarbon->format('Y-m');
            $periodeLabel = $monthCarbon->locale('id')->translatedFormat('F Y');
            $targetNominal = $i === $tenor ? max(0, $remainingPlanned) : min($cicilan, max(0, $remainingPlanned));
            $remainingPlanned = max(0, $remainingPlanned - $targetNominal);

            $monthPayments = $paymentsByPeriod[$periodeKey] ?? [];
            $paidPokok = 0;
            $paidDenda = 0;
            $sources = [];
            $lastDate = null;
            $notes = [];

            foreach ($monthPayments as $mp) {
                $paidPokok += (int) $mp->nominal_pokok;
                $paidDenda += (int) $mp->nominal_denda;
                $sources[] = $mp->sumberLabel().($mp->sumber_keterangan ? " ({$mp->sumber_keterangan})" : '');
                if ($mp->tanggal_bayar) {
                    $lastDate = $mp->tanggal_bayar->format('d/m/Y');
                }
                if ($mp->catatan) {
                    $notes[] = strip_tags((string) $mp->catatan);
                }
            }

            if ($monthPayments !== []) {
                $state = 'done';
                $statusText = 'Terpotong';
                $paidCount++;
            } elseif ($isLunas) {
                $state = 'done';
                $statusText = 'Lunas Otomatis';
                $paidCount++;
            } elseif ($this->status === self::STATUS_AKTIF && $periodeKey < $nowPeriode) {
                $state = 'late';
                $statusText = 'Belum Terpotong';
            } elseif ($this->status === self::STATUS_AKTIF && $periodeKey === $nowPeriode) {
                $state = 'current';
                $statusText = 'Jadwal Bulan Ini';
            } else {
                $state = 'pending';
                $statusText = $this->status === self::STATUS_DIAJUKAN ? 'Menunggu ACC' : 'Terjadwal';
            }

            $items[] = [
                'bulan_ke' => $i,
                'periode' => $periodeKey,
                'periode_label' => $periodeLabel,
                'target_nominal' => $targetNominal,
                'paid_pokok' => $paidPokok,
                'paid_denda' => $paidDenda,
                'state' => $state,
                'status_text' => $statusText,
                'sumber' => implode(', ', array_unique($sources)),
                'tanggal_bayar' => $lastDate ?: '-',
                'catatan' => implode(' • ', array_filter($notes)),
            ];
        }

        $progressPercent = $pokok > 0
            ? min(100, (int) round(((int) $this->total_terbayar / $pokok) * 100))
            : ($isLunas ? 100 : 0);

        return [
            'paid_count' => $paidCount,
            'total_months' => $tenor,
            'progress_percent' => $isLunas ? 100 : $progressPercent,
            'is_auto_lunas' => $isLunas,
            'items' => $items,
        ];
    }

    public function statusLabel(): string
    {
        if ($this->status === self::STATUS_DIAJUKAN && ($this->total_steps ?? 1) > 1) {
            return 'Diajukan (Tahap '.($this->current_step ?? 1).'/'.$this->total_steps.')';
        }

        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_DIAJUKAN => 'bg-primary-subtle text-primary',
            self::STATUS_AKTIF => 'bg-warning-subtle text-warning',
            self::STATUS_LUNAS => 'bg-success-subtle text-success',
            self::STATUS_DITOLAK => 'bg-danger-subtle text-danger',
            default => 'bg-secondary-subtle text-secondary',
        };
    }
}
