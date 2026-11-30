<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InputPresensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $presensiHarian = $this->route('presensiHarian');
        $presensiHarianId = $presensiHarian?->id;

        return [
            'pegawai_id' => [
                'required',
                'integer',
                'exists:pegawais,id',
                Rule::unique('presensi_harians', 'pegawai_id')
                    ->where('tanggal', $this->input('tanggal'))
                    ->ignore($presensiHarianId),
            ],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jenis_kehadiran_id' => ['required', 'integer', 'exists:jenis_kehadirans,id'],
            'jam_datang' => ['nullable', 'date_format:H:i'],
            'jam_pulang' => ['nullable', 'date_format:H:i'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'verifikasi' => ['nullable', 'string', 'max:50'],
            'tipe_absensi' => ['nullable', 'string', 'max:100'],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'kantor' => ['nullable', 'string', 'max:150'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerjas,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'pegawai_id.required' => 'Pegawai wajib dipilih.',
            'pegawai_id.unique' => 'Presensi pegawai untuk tanggal ini sudah ada.',
            'tanggal.required' => 'Tanggal presensi wajib diisi.',
            'jenis_kehadiran_id.required' => 'Status presensi wajib dipilih.',
        ];
    }
}
