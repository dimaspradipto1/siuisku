<?php

namespace App\Http\Requests;

use App\Models\DokumenInternal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DokumenInternalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->isMethod('POST') ? 'pegawai.create' : 'pegawai.update';

        return $this->user()?->hasPermission($permission) ?? false;
    }

    public function rules(): array
    {
        return [
            'no_dokumen' => ['required', 'string', 'max:100'],
            'nama_dokumen' => ['required', 'string', 'max:255'],
            'uraian_singkat' => ['nullable', 'string', 'max:5000'],
            'url_dokumen' => ['nullable', 'url', 'max:2048'],
            'tanggal_dokumen' => ['required', 'date'],
            'jenis_dokumen' => ['required', Rule::in(DokumenInternal::JENIS_DOKUMEN)],
            'menu_referensi' => ['required', Rule::in(DokumenInternal::MENU_REFERENSI)],
            'status_dokumen' => ['required', Rule::in(DokumenInternal::STATUS_DOKUMEN)],
            'tingkat' => ['required', Rule::in(DokumenInternal::TINGKAT)],
            'pejabat_penetap_id' => ['nullable', 'integer', 'exists:pegawais,id'],
            'validator_id' => ['nullable', 'integer', 'exists:pegawais,id'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg', 'max:10240'],
            'penerima' => ['required', 'array', 'min:1'],
            'penerima.*' => ['required', 'array:pegawai_id,peran,kum'],
            'penerima.*.pegawai_id' => ['required', 'integer', 'distinct', 'exists:pegawais,id'],
            'penerima.*.peran' => ['nullable', 'string', 'max:100'],
            'penerima.*.kum' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'kegiatan' => ['nullable', 'array', 'max:10'],
            'kegiatan.*' => ['required', 'array:nama_kegiatan,jenis_kegiatan,instansi,tingkat,tanggal_mulai,kategori_kegiatan'],
            'kegiatan.*.nama_kegiatan' => ['required', 'string', 'max:255'],
            'kegiatan.*.jenis_kegiatan' => ['required', 'string', 'max:150'],
            'kegiatan.*.instansi' => ['required', 'string', 'max:255'],
            'kegiatan.*.tingkat' => ['required', Rule::in(DokumenInternal::TINGKAT)],
            'kegiatan.*.tanggal_mulai' => ['required', 'date'],
            'kegiatan.*.kategori_kegiatan' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'no_dokumen.required' => 'Nomor dokumen wajib diisi.',
            'nama_dokumen.required' => 'Nama dokumen wajib diisi.',
            'tanggal_dokumen.required' => 'Tanggal dokumen wajib diisi.',
            'jenis_dokumen.required' => 'Jenis dokumen wajib dipilih.',
            'menu_referensi.required' => 'Menu referensi wajib dipilih.',
            'status_dokumen.required' => 'Status dokumen wajib dipilih.',
            'tingkat.required' => 'Tingkat dokumen wajib dipilih.',
            'file.mimes' => 'File dokumen harus berformat PDF, JPG, atau JPEG.',
            'file.max' => 'Ukuran file dokumen maksimal 10 MB.',
            'penerima.required' => 'Minimal satu pegawai penerima wajib dipilih.',
            'penerima.min' => 'Minimal satu pegawai penerima wajib dipilih.',
            'penerima.*.pegawai_id.exists' => 'Pegawai penerima tidak ditemukan.',
            'penerima.*.pegawai_id.distinct' => 'Pegawai penerima tidak boleh dipilih lebih dari sekali.',
        ];
    }
}
