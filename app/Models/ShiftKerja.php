<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShiftKerja extends Model
{
    public const WEEKDAY_COLUMNS = [
        'senin_jam_kerja_id',
        'selasa_jam_kerja_id',
        'rabu_jam_kerja_id',
        'kamis_jam_kerja_id',
        'jumat_jam_kerja_id',
        'sabtu_jam_kerja_id',
        'minggu_jam_kerja_id',
    ];

    protected $fillable = [
        'nama',
        ...self::WEEKDAY_COLUMNS,
    ];

    public function seninJamKerja(): BelongsTo
    {
        return $this->belongsTo(JamKerja::class, 'senin_jam_kerja_id');
    }

    public function selasaJamKerja(): BelongsTo
    {
        return $this->belongsTo(JamKerja::class, 'selasa_jam_kerja_id');
    }

    public function rabuJamKerja(): BelongsTo
    {
        return $this->belongsTo(JamKerja::class, 'rabu_jam_kerja_id');
    }

    public function kamisJamKerja(): BelongsTo
    {
        return $this->belongsTo(JamKerja::class, 'kamis_jam_kerja_id');
    }

    public function jumatJamKerja(): BelongsTo
    {
        return $this->belongsTo(JamKerja::class, 'jumat_jam_kerja_id');
    }

    public function sabtuJamKerja(): BelongsTo
    {
        return $this->belongsTo(JamKerja::class, 'sabtu_jam_kerja_id');
    }

    public function mingguJamKerja(): BelongsTo
    {
        return $this->belongsTo(JamKerja::class, 'minggu_jam_kerja_id');
    }

    public static function usesJamKerja(JamKerja $jamKerja): bool
    {
        return self::query()
            ->where(function (Builder $query) use ($jamKerja): void {
                foreach (self::WEEKDAY_COLUMNS as $column) {
                    $query->orWhere($column, $jamKerja->id);
                }
            })
            ->exists();
    }
}
