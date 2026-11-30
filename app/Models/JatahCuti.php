<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pegawai_id', 'periode_cuti_id', 'jenis_cuti_id', 'jumlah_cuti'])]
class JatahCuti extends Model
{
    protected function casts(): array
    {
        return [
            'jumlah_cuti' => 'decimal:2',
        ];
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
}
