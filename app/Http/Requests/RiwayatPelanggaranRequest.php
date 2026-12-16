<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RiwayatPelanggaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->route('riwayatPelanggaran')
            ? 'pegawai.update'
            : 'pegawai.create';

        return $this->user()?->hasPermission($permission) ?? false;
    }

    public function rules(): array
    {
        return [
            'pegawai_id' => ['required', 'integer', 'exists:pegawais,id'],
            'jenis_pelanggaran_id' => ['required', 'integer', 'exists:jenis_pelanggarans,id'],
            'tanggal_pelanggaran' => ['required', 'date'],
            'no_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
            'file_pelanggaran' => ['nullable', 'file', 'mimes:jpg,jpeg,pdf', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pegawai_id.required' => 'Pegawai wajib dipilih.',
            'pegawai_id.exists' => 'Pegawai yang dipilih tidak ditemukan.',
            'jenis_pelanggaran_id.required' => 'Jenis pelanggaran wajib dipilih.',
            'jenis_pelanggaran_id.exists' => 'Jenis pelanggaran tidak ditemukan.',
            'tanggal_pelanggaran.required' => 'Tanggal pelanggaran wajib diisi.',
            'file_pelanggaran.mimes' => 'File pelanggaran harus berformat JPG, JPEG, atau PDF.',
            'file_pelanggaran.max' => 'Ukuran file pelanggaran maksimal 10 MB.',
        ];
    }
}
