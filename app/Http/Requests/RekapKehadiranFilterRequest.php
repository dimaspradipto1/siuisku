<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RekapKehadiranFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $tanggalAwal = $this->query('tanggal_awal');
        $tanggalAkhir = $this->query('tanggal_akhir');

        if (blank($tanggalAwal) && blank($tanggalAkhir)) {
            $tanggalAwal = now()->toDateString();
            $tanggalAkhir = $tanggalAwal;
        } elseif (blank($tanggalAwal)) {
            $tanggalAwal = $tanggalAkhir;
        } elseif (blank($tanggalAkhir)) {
            $tanggalAkhir = $tanggalAwal;
        }

        $this->merge([
            'tanggal_awal' => $tanggalAwal,
            'tanggal_akhir' => $tanggalAkhir,
        ]);
    }

    public function rules(): array
    {
        return [
            'tanggal_awal' => ['required', 'date_format:Y-m-d'],
            'tanggal_akhir' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_awal'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerjas,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_akhir.after_or_equal' => 'Tanggal akhir harus sama dengan atau sesudah tanggal awal.',
        ];
    }
}
