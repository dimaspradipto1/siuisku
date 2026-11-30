<?php

namespace App\Models;

use Database\Factories\PeriodeCutiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kode', 'nama', 'tanggal_mulai', 'tanggal_selesai'])]
class PeriodeCuti extends Model
{
    /** @use HasFactory<PeriodeCutiFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }
}
