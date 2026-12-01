<?php

namespace App\Http\Requests;

use App\Models\Pegawai;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PegawaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->isMethod('POST') ? 'pegawai.create' : 'pegawai.update';

        return $this->user()?->hasPermission($permission) ?? false;
    }

    public function rules(): array
    {
        $pegawai = $this->route('pegawai');

        return [
            'nip' => [
                'required',
                'string',
                'max:30',
                Rule::unique('pegawais', 'nip')->ignore($pegawai instanceof Pegawai ? $pegawai->id : null),
            ],
            'nidn' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('pegawais', 'nidn')->ignore($pegawai instanceof Pegawai ? $pegawai->id : null),
            ],
            'nuptk' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('pegawais', 'nuptk')->ignore($pegawai instanceof Pegawai ? $pegawai->id : null),
            ],
            'nama' => ['required', 'string', 'max:150'],
            'gelar_depan' => ['nullable', 'string', 'max:80'],
            'gelar_belakang' => ['nullable', 'string', 'max:150'],
            'tentang_dosen' => ['nullable', 'string', 'max:5000'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'agama_id' => ['required', 'integer', 'exists:agamas,id'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'status_pernikahan_id' => ['nullable', 'integer', 'exists:status_pernikahans,id'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],

            'unit_kerja_id' => ['required', 'integer', 'exists:unit_kerjas,id'],
            'status_aktif_id' => ['required', 'integer', 'exists:status_aktifs,id'],
            'hubungan_kerja_id' => ['required', 'integer', 'exists:hubungan_kerjas,id'],
            'terhubung_sister' => ['sometimes', 'boolean'],
            'email_perguruan_tinggi' => ['nullable', 'email', 'max:150'],
            'no_akun_finger' => ['nullable', 'string', 'max:50'],
            'klasifikasi_sdm_id' => ['required', 'integer', 'exists:klasifikasi_sdms,id'],
            'jabatan_fungsional_id' => ['nullable', 'integer', 'exists:jabatan_fungsionals,id'],
            'jabatan_struktural_id' => ['nullable', 'integer', 'exists:jabatan_strukturals,id'],
            'atasan_pegawai_id' => ['nullable', 'integer', 'exists:pegawais,id'],

            'no_sertifikasi' => ['nullable', 'string', 'max:100'],
            'file_sertifikasi_dosen' => ['nullable', 'file', 'mimes:jpg,jpeg,pdf', 'max:2048'],
            'alamat_provinsi_id' => ['nullable', 'integer', 'exists:provinsis,id'],
            'alamat_kabupaten_kota_id' => [
                'nullable',
                'integer',
                Rule::exists('kabupaten_kotas', 'id')->where('provinsi_id', $this->input('alamat_provinsi_id')),
            ],
            'alamat_kecamatan_id' => [
                'nullable',
                'integer',
                Rule::exists('kecamatans', 'id')->where('kabupaten_kota_id', $this->input('alamat_kabupaten_kota_id')),
            ],
            'alamat_jalan' => ['nullable', 'string', 'max:2000'],
            'kode_pos' => ['nullable', 'string', 'max:15'],
            'jarak_rumah_km' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'no_telepon' => ['nullable', 'string', 'max:30'],
            'no_telepon_kantor' => ['nullable', 'string', 'max:30'],
            'no_hp_utama' => ['nullable', 'string', 'max:30'],

            'kepemilikan_no_hp_utama' => ['nullable', 'string', 'max:50'],
            'email_pribadi' => ['nullable', 'email', 'max:150'],
            'no_ktp' => ['nullable', 'string', 'max:30'],
            'no_kk' => ['nullable', 'string', 'max:30'],
            'negara_id' => ['nullable', 'integer', 'exists:negaras,id'],
            'ktp_provinsi_id' => ['nullable', 'integer', 'exists:provinsis,id'],
            'ktp_kabupaten_kota_id' => [
                'nullable',
                'integer',
                Rule::exists('kabupaten_kotas', 'id')->where('provinsi_id', $this->input('ktp_provinsi_id')),
            ],
            'ktp_kecamatan_id' => [
                'nullable',
                'integer',
                Rule::exists('kecamatans', 'id')->where('kabupaten_kota_id', $this->input('ktp_kabupaten_kota_id')),
            ],
            'alamat_ktp' => ['nullable', 'string', 'max:2000'],
            'kode_pos_ktp' => ['nullable', 'string', 'max:15'],
            'suku_id' => ['nullable', 'integer', 'exists:sukus,id'],
            'file_ktp' => ['nullable', 'file', 'mimes:jpg,jpeg,pdf', 'max:2048'],
            'file_kk' => ['nullable', 'file', 'mimes:jpg,jpeg,pdf', 'max:2048'],

            'bank_id' => ['nullable', 'integer', 'exists:banks,id'],
            'no_rekening' => ['nullable', 'string', 'max:60'],
            'atas_nama_rekening' => ['nullable', 'string', 'max:150'],
            'cabang_bank' => ['nullable', 'string', 'max:150'],
            'file_rekening' => ['nullable', 'file', 'mimes:jpg,jpeg,pdf', 'max:2048'],

            'karpeg' => ['nullable', 'string', 'max:100'],
            'file_karpeg' => ['nullable', 'file', 'mimes:jpg,jpeg,pdf', 'max:2048'],
            'npwp' => ['nullable', 'string', 'max:30'],
            'file_npwp' => ['nullable', 'file', 'mimes:jpg,jpeg,pdf', 'max:2048'],
            'no_bpjs' => ['nullable', 'string', 'max:30'],
            'no_bpjs_ketenagakerjaan' => ['nullable', 'string', 'max:30'],
            'no_bpjs_pensiun' => ['nullable', 'string', 'max:30'],
            'file_bpjs' => ['nullable', 'file', 'mimes:jpg,jpeg,pdf', 'max:2048'],
            'file_bpjs_ketenagakerjaan' => ['nullable', 'file', 'mimes:jpg,jpeg,pdf', 'max:2048'],
            'file_bpjs_pensiun' => ['nullable', 'file', 'mimes:jpg,jpeg,pdf', 'max:2048'],

            'golongan_darah_id' => ['nullable', 'integer', 'exists:golongan_darahs,id'],
            'tinggi_badan_cm' => ['nullable', 'integer', 'between:1,300'],
            'berat_badan_kg' => ['nullable', 'numeric', 'between:1,500'],
            'file_tanda_tangan' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        $pegawai = $this->route('pegawai');

        return [
            function (Validator $validator) use ($pegawai): void {
                if (
                    ! $pegawai instanceof Pegawai
                    || $validator->errors()->has('atasan_pegawai_id')
                    || ! filled($this->input('atasan_pegawai_id'))
                ) {
                    return;
                }

                if ((int) $this->input('atasan_pegawai_id') === $pegawai->id) {
                    $validator->errors()->add(
                        'atasan_pegawai_id',
                        'Atasan pegawai tidak boleh memilih dirinya sendiri.',
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nip.required' => 'NIP wajib diisi.',
            'nip.unique' => 'NIP sudah digunakan oleh pegawai lain.',
            'nama.required' => 'Nama lengkap wajib diisi.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'agama_id.required' => 'Agama wajib dipilih.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'unit_kerja_id.required' => 'Unit kerja wajib dipilih.',
            'status_aktif_id.required' => 'Status aktif wajib dipilih.',
            'hubungan_kerja_id.required' => 'Hubungan kerja wajib dipilih.',
            'klasifikasi_sdm_id.required' => 'Jabatan akademik wajib dipilih.',
            'foto.image' => 'Foto pegawai harus berupa file gambar.',
            '*.mimes' => 'Lampiran harus berupa PDF, JPG, atau JPEG.',
            '*.max' => 'Ukuran lampiran maksimal 2 MB.',
        ];
    }
}
