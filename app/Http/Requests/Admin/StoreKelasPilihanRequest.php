<?php

namespace App\Http\Requests\Admin;

use App\Models\TahunAjaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKelasPilihanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tahunAjaranAktif = TahunAjaran::aktif();

        return [
            'nama_kelas' => [
                'required', 'string', 'max:50',
                Rule::unique('kelas_pilihan', 'nama_kelas')->where('tahun_ajaran_id', $tahunAjaranAktif?->id),
            ],
            'tingkat' => ['required', Rule::in(['10', '11', '12'])],
            'guru_pengajar_id' => ['nullable', 'exists:guru,id'],
        ];
    }
}
