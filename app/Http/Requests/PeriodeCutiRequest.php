<?php

namespace App\Http\Requests;

use App\Models\PeriodeCuti;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeriodeCutiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $periodeCuti = $this->route('periode_cuti');
        $id = $periodeCuti instanceof PeriodeCuti ? $periodeCuti->getKey() : $periodeCuti;

        return [
            'kode' => [
                'required',
                'string',
                'max:20',
                Rule::unique('periode_cutis', 'kode')->ignore($id),
            ],
            'nama' => ['required', 'string', 'max:150'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('kode'))) {
            $this->merge([
                'kode' => mb_strtoupper(trim($this->input('kode'))),
            ]);
        }
    }

    public function messages(): array
    {
        return [
            'kode.required' => 'Kode periode wajib diisi.',
            'kode.max' => 'Kode periode maksimal 20 karakter.',
            'kode.unique' => 'Kode periode sudah terdaftar.',
            'nama.required' => 'Nama periode wajib diisi.',
            'nama.max' => 'Nama periode maksimal 150 karakter.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_mulai.date_format' => 'Tanggal mulai harus menggunakan format tanggal yang valid.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.date_format' => 'Tanggal selesai harus menggunakan format tanggal yang valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ];
    }
}
