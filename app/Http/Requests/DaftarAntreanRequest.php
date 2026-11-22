<?php

namespace App\Http\Requests;

class DaftarAntreanRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanggal'  => ['nullable', 'date_format:Y-m-d'],
            'kelompok' => ['nullable', 'in:semua,menunggu,sisipan,selesai'],
            'q'        => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal.date_format' => 'Format tanggal harus YYYY-MM-DD',
            'kelompok.in'         => 'Kelompok tidak valid',
        ];
    }
}