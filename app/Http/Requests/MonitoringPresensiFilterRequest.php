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
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerjas,id'],
            'status_id' => ['nullable', 'integer', 'exists:jenis_kehadirans,id'],
            'lokasi' => ['nullable', 'string', 'max:150'],
        ];
    }
}
