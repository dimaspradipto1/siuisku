<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->route('user');
        $isUpdate = $user !== null;
        $nipRules = ['nullable', 'string', 'max:50'];
        if (Schema::hasTable('pegawais')) {
            $nipRules[] = Rule::unique('pegawais', 'nip')->ignore($user?->pegawai?->id);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'nip' => $nipRules,
            'username' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user?->id),
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'roles' => ['nullable', 'string', 'max:100'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'password' => [
                'nullable',
                'string',
                'min:6',
                'confirmed',
            ],
            'role_assignments' => ['nullable', 'array'],
            'role_assignments.*.modul_id' => ['required_with:role_assignments', 'exists:moduls,id'],
            'role_assignments.*.role_id' => ['nullable', 'exists:roles,id'],
            'role_assignments.*.role_ids' => ['required_without:role_assignments.*.role_id', 'array', 'min:1'],
            'role_assignments.*.role_ids.*' => ['integer', 'exists:roles,id'],
            'role_assignments.*.unit_kerja_id' => ['nullable', 'exists:unit_kerjas,id'],
            'role_assignments.*.jenis_jabatan_struktural_id' => ['nullable', 'exists:jenis_jabatan_strukturals,id'],
            'modul_ids' => ['nullable', 'array'],
            'modul_ids.*' => ['integer', 'exists:moduls,id'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'nip.unique' => 'NUP sudah digunakan oleh pegawai lain.',
            'username.required' => 'Username wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, strip (-), dan garis bawah (_).',
            'username.unique' => 'Username sudah digunakan.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'photo.image' => 'File foto harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 10 MB.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'role_assignments.*.modul_id.required_with' => 'Modul wajib dipilih.',
            'role_assignments.*.role_id.required_with' => 'Role hak akses wajib dipilih.',
            'role_assignments.*.role_ids.required_without' => 'Minimal satu role hak akses wajib dipilih.',
            'role_assignments.*.role_ids.min' => 'Minimal satu role hak akses wajib dipilih.',
        ];
    }
}
