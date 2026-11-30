<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class JatahCutiGenerateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'periode_cuti_id' => ['required', 'integer', 'exists:periode_cutis,id'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerjas,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'periode_cuti_id.required' => 'Pilih periode cuti terlebih dahulu.',
            'periode_cuti_id.exists' => 'Periode cuti yang dipilih tidak ditemukan.',
            'unit_kerja_id.exists' => 'Unit kerja yang dipilih tidak ditemukan.',
        ];
    }
}
