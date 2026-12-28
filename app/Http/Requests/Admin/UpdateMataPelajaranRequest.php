<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMataPelajaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => [
                'required', 'string', 'max:150',
                Rule::unique('mata_pelajaran', 'nama')->ignore($this->route('mata_pelajaran')?->id),
            ],
            'nama_singkat' => ['required', 'string', 'max:20'],
        ];
    }
}
