<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePembelajaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mata_pelajaran_id' => ['required', 'exists:mata_pelajaran,id'],
            'kelas_type' => ['required', Rule::in(['reguler', 'pilihan'])],
            'kelas_id' => ['required', 'integer'],
            'guru_id' => ['required', 'exists:guru,id'],
        ];
    }
}
