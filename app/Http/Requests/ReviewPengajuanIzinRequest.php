<?php

namespace App\Http\Requests;

use App\Models\PengajuanIzin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewPengajuanIzinRequest extends FormRequest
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
                    PengajuanIzin::STATUS_DISETUJUI,
                    PengajuanIzin::STATUS_DITOLAK,
                    PengajuanIzin::STATUS_DIBATALKAN,
                ]),
            ],
            'selected_ids' => ['required', 'array', 'min:1', 'max:100'],
            'selected_ids.*' => ['required', 'integer', 'distinct', 'exists:pengajuan_izins,id'],
            'catatan_validasi' => ['nullable', 'string', 'max:500'],
            'signature_data' => ['nullable', 'string', 'max:500000'],
            'save_signature' => ['nullable', 'boolean'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerjas,id'],
            'jenis_izin_id' => ['nullable', 'integer', 'exists:jenis_izins,id'],
            'status_filter' => ['nullable', Rule::in(array_keys(PengajuanIzin::STATUSES))],
        ];
    }

    public function messages(): array
    {
        return [
            'action.required' => 'Aksi validasi wajib dipilih.',
            'action.in' => 'Aksi validasi tidak valid.',
            'selected_ids.required' => 'Pilih minimal satu permohonan izin.',
            'selected_ids.min' => 'Pilih minimal satu permohonan izin.',
            'selected_ids.max' => 'Maksimal 100 permohonan izin dapat diproses sekaligus.',
            'selected_ids.*.exists' => 'Salah satu permohonan izin tidak ditemukan.',
        ];
    }
}
