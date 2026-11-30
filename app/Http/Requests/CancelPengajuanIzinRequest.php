<?php

namespace App\Http\Requests;

use App\Models\Pegawai;
use App\Models\PengajuanIzin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CancelPengajuanIzinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->hasPermission('cuti.create') ?? false)
            && Pegawai::query()->where('user_id', $this->user()?->id)->exists();
    }

    public function rules(): array
    {
        return [
            'selected_ids' => ['required', 'array', 'min:1', 'max:100'],
            'selected_ids.*' => ['required', 'integer', 'distinct', 'exists:pengajuan_izins,id'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerjas,id'],
            'jenis_izin_id' => ['nullable', 'integer', 'exists:jenis_izins,id'],
            'status_filter' => ['nullable', Rule::in(array_keys(PengajuanIzin::STATUSES))],
        ];
    }

    public function messages(): array
    {
        return [
            'selected_ids.required' => 'Pilih minimal satu permohonan izin.',
            'selected_ids.min' => 'Pilih minimal satu permohonan izin.',
            'selected_ids.max' => 'Maksimal 100 permohonan izin dapat dibatalkan sekaligus.',
            'selected_ids.*.exists' => 'Salah satu permohonan izin tidak ditemukan.',
        ];
    }
}
