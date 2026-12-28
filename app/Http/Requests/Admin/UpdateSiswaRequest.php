<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSiswaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('no_whatsapp')) {
            $this->merge(['no_whatsapp' => \App\Support\NomorWhatsapp::normalisasi($this->input('no_whatsapp')) ?? $this->input('no_whatsapp')]);
        }
    }

    public function rules(): array
    {
        $siswaId = $this->route('siswa')->id;

        return [
            'nama' => ['required', 'string', 'max:150'],
            'nis' => ['required', 'string', 'max:30', Rule::unique('siswa', 'nis')->ignore($siswaId)],
            'nisn' => ['required', 'string', 'max:30', Rule::unique('siswa', 'nisn')->ignore($siswaId)],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'agama' => ['nullable', 'string', 'max:50'],
            'no_whatsapp' => ['nullable', 'string', 'regex:/^(\+?62|0)8[0-9]{7,13}$/'],
            'status' => ['required', Rule::in(['aktif', 'lulus', 'pindah', 'nonaktif'])],
        ];
    }
}
