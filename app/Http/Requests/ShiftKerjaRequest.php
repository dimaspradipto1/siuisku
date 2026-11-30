<?php

namespace App\Http\Requests;

use App\Models\ShiftKerja;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShiftKerjaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $shift = $this->route('shift_kerja');
        $id = $shift instanceof ShiftKerja ? $shift->id : $shift;

        $rules = [
            'nama' => ['required', 'string', 'max:150', Rule::unique('shift_kerjas', 'nama')->ignore($id)],
        ];

        foreach (ShiftKerja::WEEKDAY_COLUMNS as $column) {
            $rules[$column] = ['nullable', 'integer', 'exists:jam_kerjas,id'];
        }

        return $rules;
    }

    public function messages(): array
    {
        $messages = [
            'nama.required' => 'Nama shift wajib diisi.',
            'nama.string' => 'Nama shift harus berupa teks.',
            'nama.max' => 'Nama shift maksimal 150 karakter.',
            'nama.unique' => 'Nama shift sudah digunakan.',
        ];

        foreach (ShiftKerja::WEEKDAY_COLUMNS as $column) {
            $day = ucfirst(str_replace('_jam_kerja_id', '', $column));
            $messages[$column.'.integer'] = "Pilihan jam kerja untuk hari {$day} tidak valid.";
            $messages[$column.'.exists'] = "Jam kerja untuk hari {$day} tidak ditemukan.";
        }

        return $messages;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nama')) {
            $this->merge(['nama' => trim((string) $this->input('nama'))]);
        }
    }
}
