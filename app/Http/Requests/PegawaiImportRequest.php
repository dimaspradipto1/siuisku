<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PegawaiImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('pegawai.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:xlsx,xls,xlsm,ods,csv,txt', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih file Excel pegawai terlebih dahulu.',
            'file.extensions' => 'File import harus berformat Excel (.xlsx, .xls, .xlsm, .ods) atau CSV (.csv).',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ];
    }
}
