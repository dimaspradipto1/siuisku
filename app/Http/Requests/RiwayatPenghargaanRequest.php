<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RiwayatPenghargaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->route('riwayatPenghargaan')
            ? 'pegawai.update'
            : 'pegawai.create';

        return $this->user()?->hasPermission($permission) ?? false;
    }

    public function rules(): array
    {
        return [
            'pegawai_id' => ['required', 'integer', 'exists:pegawais,id'],
            'jenis_penghargaan_id' => ['nullable', 'integer', 'exists:jenis_penghargaans,id'],
            'tanggal_penghargaan' => ['required', 'date'],
            'nama_penghargaan' => ['required', 'string', 'max:255'],
            'no_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
            'file_penghargaan' => ['nullable', 'file', 'mimes:jpg,jpeg,pdf', 'max:10240'],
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
            'jenis_penghargaan_id.exists' => 'Jenis penghargaan tidak ditemukan.',
            'tanggal_penghargaan.required' => 'Tanggal penghargaan wajib diisi.',
            'nama_penghargaan.required' => 'Nama penghargaan wajib diisi.',
            'file_penghargaan.mimes' => 'File penghargaan harus berformat JPG, JPEG, atau PDF.',
            'file_penghargaan.max' => 'Ukuran file penghargaan maksimal 10 MB.',
        ];
    }
}
