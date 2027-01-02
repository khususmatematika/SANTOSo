<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\ValidasiRolePengguna;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePenggunaRequest extends FormRequest
{
    use ValidasiRolePengguna;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Password kosong dari form berarti "tidak diubah" -> jangan divalidasi min:8
        if ($this->password === '') {
            $this->merge(['password' => null]);
        }
    }

    public function rules(): array
    {
        $penggunaId = $this->route('pengguna')->id;

        return [
            'username' => ['required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($penggunaId)],
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($penggunaId)],
            'password' => ['nullable', 'string', new \App\Rules\KataSandiKuat($this->input('username'))],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'nip' => ['nullable', 'string', 'max:30'],
            ...$this->aturanRole(),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $this->validasiRoleLanjutan($validator, $this->route('pengguna')->id);
    }
}
