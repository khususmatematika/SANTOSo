<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Models\Siswa;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

trait ValidasiRolePengguna
{
    /** Daftar role yang dikenal sistem (admin = Kurikulum). */
    public const DAFTAR_ROLE = ['admin', 'admin_kurikulum', 'admin_kesiswaan', 'guru', 'tatib', 'bk', 'piket', 'kepala_sekolah', 'siswa', 'orang_tua', 'ekstra_bi'];

    protected function aturanRole(): array
    {
        return [
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::in(self::DAFTAR_ROLE)],
            'siswa_ids' => ['nullable', 'array'],
            'siswa_ids.*' => ['integer', 'exists:siswa,id'],
        ];
    }

    protected function validasiRoleLanjutan(Validator $validator, ?int $userId): void
    {
        $validator->after(function (Validator $v) use ($userId) {
            $roles = array_values((array) $this->input('roles', []));
            $siswaIds = array_values(array_unique(array_map('intval', (array) $this->input('siswa_ids', []))));

            $adaSiswa = in_array('siswa', $roles, true);
            $adaOrtu = in_array('orang_tua', $roles, true);

            if ($adaSiswa && $adaOrtu) {
                $v->errors()->add('roles', 'Pilih salah satu saja: Siswa atau Orang Tua.');

                return;
            }

            if (($adaSiswa || $adaOrtu) && count($roles) > 1) {
                $v->errors()->add('roles', 'Role Siswa/Orang Tua tidak boleh digabung dengan role lain.');

                return;
            }

            if ($adaSiswa) {
                if (count($siswaIds) !== 1) {
                    $v->errors()->add('siswa_ids', 'Pilih tepat satu siswa untuk akun siswa.');

                    return;
                }

                $sudahDipakai = Siswa::where('id', $siswaIds[0])
                    ->whereNotNull('user_id')
                    ->when($userId, fn ($q) => $q->where('user_id', '!=', $userId))
                    ->exists();

                if ($sudahDipakai) {
                    $v->errors()->add('siswa_ids', 'Siswa tersebut sudah memiliki akun siswa.');
                }
            }

            if ($adaOrtu && count($siswaIds) < 1) {
                $v->errors()->add('siswa_ids', 'Pilih minimal satu siswa (anak) untuk akun orang tua.');
            }
        });
    }
}
