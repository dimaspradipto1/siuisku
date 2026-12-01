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
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih file Excel pegawai terlebih dahulu.',
            'file.mimes' => 'File import harus berformat .xlsx.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ];
    }
}
