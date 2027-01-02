<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\ValidasiRolePengguna;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePenggunaRequest extends FormRequest
{
    use ValidasiRolePengguna;

    public function authorize(): bool
    {
        // Route sudah dibatasi middleware 'role:admin' di routes/web.php
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', new \App\Rules\KataSandiKuat($this->input('username'))],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'nip' => ['nullable', 'string', 'max:30'],
            ...$this->aturanRole(),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $this->validasiRoleLanjutan($validator, null);
    }
}
