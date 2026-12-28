<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreMataPelajaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150', 'unique:mata_pelajaran,nama'],
            'nama_singkat' => ['required', 'string', 'max:20'],
        ];
    }
}
