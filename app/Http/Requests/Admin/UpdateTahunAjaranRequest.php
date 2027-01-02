<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTahunAjaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('admin');
    }

    public function rules(): array
    {
        return [
            'nama' => [
                'required', 'string', 'max:20',
                Rule::unique('tahun_ajarans', 'nama')->ignore($this->route('tahun_ajaran')),
            ],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
            'ganjil_mulai' => ['nullable', 'date'],
            'ganjil_selesai' => ['nullable', 'date', 'after_or_equal:ganjil_mulai'],
            'genap_mulai' => ['nullable', 'date'],
            'genap_selesai' => ['nullable', 'date', 'after_or_equal:genap_mulai'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.unique' => 'Nama tahun ajaran sudah terdaftar.',
            'tanggal_selesai.after' => 'Tanggal selesai harus setelah tanggal mulai.',
            'ganjil_selesai.after_or_equal' => 'Akhir semester ganjil tidak boleh sebelum awalnya.',
            'genap_selesai.after_or_equal' => 'Akhir semester genap tidak boleh sebelum awalnya.',
        ];
    }
}
