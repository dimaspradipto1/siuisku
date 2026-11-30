<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingKehadiranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'berlaku_keterlambatan' => ['nullable', 'boolean'],
            'toleransi_terlambat' => ['required', 'integer', 'min:0', 'max:999'],
            'berlaku_pulang_cepat' => ['nullable', 'boolean'],
            'toleransi_pulang_cepat' => ['required', 'integer', 'min:0', 'max:999'],
            'wajib_foto' => ['nullable', 'boolean'],
            'wajib_rencana_kegiatan' => ['nullable', 'boolean'],
            'wajib_realisasi_kegiatan' => ['nullable', 'boolean'],
            'wajib_presensi_lokasi' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'toleransi_terlambat.required' => 'Toleransi terlambat wajib diisi.',
            'toleransi_terlambat.integer' => 'Toleransi terlambat harus berupa angka.',
            'toleransi_terlambat.min' => 'Toleransi terlambat minimal 0 menit.',
            'toleransi_terlambat.max' => 'Toleransi terlambat maksimal 3 digit (999 menit).',
            'toleransi_pulang_cepat.required' => 'Toleransi pulang cepat wajib diisi.',
            'toleransi_pulang_cepat.integer' => 'Toleransi pulang cepat harus berupa angka.',
            'toleransi_pulang_cepat.min' => 'Toleransi pulang cepat minimal 0 menit.',
            'toleransi_pulang_cepat.max' => 'Toleransi pulang cepat maksimal 3 digit (999 menit).',
        ];
    }
}
