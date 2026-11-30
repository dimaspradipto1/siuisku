<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ShiftKerjaBulkDestroyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:shift_kerjas,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'ids.required' => 'Pilih minimal satu shift kerja terlebih dahulu.',
            'ids.min' => 'Pilih minimal satu shift kerja terlebih dahulu.',
            'ids.*.exists' => 'Salah satu shift kerja yang dipilih tidak ditemukan.',
        ];
    }
}
