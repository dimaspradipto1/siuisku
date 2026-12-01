<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePengajuanCutiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('cuti.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'pegawai_id' => $this->user()?->hasPermission('cuti.approve')
                ? ['required', 'integer', 'exists:pegawais,id']
                : ['prohibited'],
            'periode_cuti_id' => ['required', 'integer', 'exists:periode_cutis,id'],
            'jenis_cuti_id' => ['required', 'integer', 'exists:jenis_cutis,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'keperluan' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'pegawai_id.required' => 'Pegawai wajib dipilih untuk pengajuan yang dibuat administrator.',
            'pegawai_id.exists' => 'Pegawai yang dipilih tidak ditemukan.',
            'pegawai_id.prohibited' => 'Anda tidak dapat mengajukan cuti atas nama pegawai lain.',
            'periode_cuti_id.required' => 'Periode cuti wajib dipilih.',
            'periode_cuti_id.exists' => 'Periode cuti tidak ditemukan.',
            'jenis_cuti_id.required' => 'Jenis cuti wajib dipilih.',
            'jenis_cuti_id.exists' => 'Jenis cuti tidak ditemukan.',
            'tanggal_mulai.required' => 'Tanggal mulai cuti wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai cuti wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'keperluan.required' => 'Keperluan cuti wajib diisi.',
            'keperluan.max' => 'Keperluan cuti maksimal 2.000 karakter.',
        ];
    }
}
