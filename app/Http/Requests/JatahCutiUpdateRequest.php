<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class JatahCutiUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jumlah_cuti' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999.99'],
        ];
    }

    public function messages(): array
    {
        return [
            'jumlah_cuti.required' => 'Jumlah cuti wajib diisi.',
            'jumlah_cuti.numeric' => 'Jumlah cuti harus berupa angka.',
            'jumlah_cuti.decimal' => 'Jumlah cuti maksimal memiliki dua angka desimal.',
            'jumlah_cuti.min' => 'Jumlah cuti tidak boleh kurang dari 0.',
            'jumlah_cuti.max' => 'Jumlah cuti maksimal 99.999,99 hari.',
        ];
    }
}
