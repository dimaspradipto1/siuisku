<?php

namespace App\Http\Requests;

use App\Models\PengajuanCuti;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewPengajuanCutiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('cuti.approve') ?? false;
    }

    public function rules(): array
    {
        return [
            'action' => [
                'required',
                Rule::in([
                    PengajuanCuti::STATUS_DISETUJUI,
                    PengajuanCuti::STATUS_DITOLAK,
                    PengajuanCuti::STATUS_DIBATALKAN,
                ]),
            ],
            'selected_ids' => ['required', 'array', 'min:1', 'max:100'],
            'selected_ids.*' => ['required', 'integer', 'distinct', 'exists:pengajuan_cutis,id'],
            'catatan_validasi' => ['nullable', 'string', 'max:500'],
            'signature_data' => ['nullable', 'string', 'max:500000'],
            'save_signature' => ['nullable', 'boolean'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerjas,id'],
            'periode_cuti_id' => ['nullable', 'integer', 'exists:periode_cutis,id'],
            'status_filter' => ['nullable', Rule::in(array_keys(PengajuanCuti::STATUSES))],
        ];
    }

    public function messages(): array
    {
        return [
            'action.required' => 'Aksi validasi wajib dipilih.',
            'action.in' => 'Aksi validasi tidak valid.',
            'selected_ids.required' => 'Pilih minimal satu pengajuan cuti.',
            'selected_ids.min' => 'Pilih minimal satu pengajuan cuti.',
            'selected_ids.max' => 'Maksimal 100 pengajuan dapat diproses sekaligus.',
            'selected_ids.*.exists' => 'Salah satu pengajuan cuti tidak ditemukan.',
        ];
    }
}
