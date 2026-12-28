<?php

namespace App\Http\Requests\Guru;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTujuanPembelajaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tingkat' => ['required', Rule::in(['10', '11', '12'])],
            'kelas_type' => ['required', Rule::in(['reguler', 'pilihan'])],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'deskripsi' => ['required', 'string'],
        ];
    }
}
