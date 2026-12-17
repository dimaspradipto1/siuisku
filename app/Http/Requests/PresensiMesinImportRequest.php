<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PresensiMesinImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:xlsx,xls,xlsm,ods,csv,txt', 'max:10240'],
            'return_to' => ['nullable', 'string', Rule::in(['input-presensi.index', 'presensi-mesin.index'])],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Pilih file Excel hasil mesin finger terlebih dahulu.',
            'file.extensions' => 'File harus berformat Excel (.xlsx, .xls, .xlsm, .ods) atau CSV (.csv).',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ];
    }
}
