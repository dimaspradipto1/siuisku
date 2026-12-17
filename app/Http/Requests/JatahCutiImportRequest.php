<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class JatahCutiImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:xlsx,xls,xlsm,ods,csv,txt', 'max:10240'],
            'jenis_cuti_id' => ['required', 'integer', 'exists:jenis_cutis,id'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerjas,id'],
            'periode_cuti_id' => ['nullable', 'integer', 'exists:periode_cutis,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.extensions' => 'File harus berformat Excel (.xlsx, .xls, .xlsm, .ods) atau CSV (.csv).',
            'file.max' => 'Ukuran file maksimal 10 MB.',
            'jenis_cuti_id.required' => 'Pilih jenis cuti pada filter sebelum mengimpor.',
            'jenis_cuti_id.exists' => 'Jenis cuti yang dipilih tidak ditemukan.',
        ];
    }
}
