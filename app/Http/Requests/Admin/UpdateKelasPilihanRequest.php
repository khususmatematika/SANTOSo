<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKelasPilihanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $kelas = $this->route('kelas_pilihan');

        return [
            'nama_kelas' => [
                'required', 'string', 'max:50',
                Rule::unique('kelas_pilihan', 'nama_kelas')
                    ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
                    ->ignore($kelas->id),
            ],
            'tingkat' => ['required', Rule::in(['10', '11', '12'])],
            'guru_pengajar_id' => ['nullable', 'exists:guru,id'],
        ];
    }
}
