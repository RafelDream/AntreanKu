<?php

namespace App\Http\Requests;

class UbahStatusRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:hadir,belum_hadir,selesai'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status wajib diisi',
            'status.in'       => 'Status harus salah satu dari: hadir, belum_hadir, selesai',
        ];
    }
}
