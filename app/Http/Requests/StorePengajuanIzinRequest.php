<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePengajuanIzinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('cuti.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'jenis_izin_id' => ['required', 'integer', 'exists:jenis_izins,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'keterangan' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis_izin_id.required' => 'Jenis izin wajib dipilih.',
            'jenis_izin_id.exists' => 'Jenis izin tidak ditemukan.',
            'tanggal_mulai.required' => 'Tanggal mulai izin wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai izin wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'keterangan.required' => 'Keterangan izin wajib diisi.',
            'keterangan.max' => 'Keterangan izin maksimal 2.000 karakter.',
        ];
    }
}
