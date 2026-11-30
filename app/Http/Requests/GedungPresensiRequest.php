<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GedungPresensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_gedung' => ['required', 'string', 'max:150'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_presensi' => ['required', 'numeric', 'min:1', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_gedung.required' => 'Nama gedung wajib diisi.',
            'nama_gedung.max' => 'Nama gedung maksimal 150 karakter.',
            'latitude.required' => 'Latitude wajib diisi.',
            'latitude.numeric' => 'Latitude harus berupa angka koordinat.',
            'latitude.between' => 'Latitude harus di antara -90 sampai 90.',
            'longitude.required' => 'Longitude wajib diisi.',
            'longitude.numeric' => 'Longitude harus berupa angka koordinat.',
            'longitude.between' => 'Longitude harus di antara -180 sampai 180.',
            'radius_presensi.required' => 'Radius presensi wajib diisi.',
            'radius_presensi.numeric' => 'Radius presensi harus berupa angka.',
            'radius_presensi.min' => 'Radius presensi minimal 1 meter.',
        ];
    }
}
