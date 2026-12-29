<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MonitoringPresensiFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'view' => ['nullable', 'string', 'in:tabel,kalender,tahunan'],
            'pegawai_id' => ['nullable', 'integer', 'exists:pegawais,id'],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerjas,id'],
            'status_id' => ['nullable', 'integer', 'exists:jenis_kehadirans,id'],
            'lokasi' => ['nullable', 'string', 'max:150'],
        ];
    }
}
