<?php

namespace App\Services\Referensi;

use App\Models\Guru;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use OpenSpout\Reader\XLSX\Reader;

class ImportPenggunaService
{
    /**
     * Kolom: username, nama, email, password, role, status, kode_guru (opsional, hanya untuk role guru)
     * Kolom role boleh berisi beberapa role dipisah koma, mis. "guru,tatib".
     * Role siswa/orang_tua tidak diimport di sini (gunakan menu Akun Siswa & Orang Tua).
     * Username yang sudah ada akan DITIMPA (nama, email, status, role, kode guru; password hanya jika diisi).
     *
     * @return array{sukses: int, gagal: array<int, string>}
     */
    public function import(string $path): array
    {
        $sukses = 0;
        $baru = 0;
        $diperbarui = 0;
        $gagal = [];
        $baris = 0;

        $rolesBolehImport = ['admin', 'admin_kurikulum', 'admin_kesiswaan', 'guru', 'tatib', 'bk', 'piket', 'kepala_sekolah', 'ekstra_bi'];

        $reader = new Reader();
        $reader->open($path);

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $baris++;

                // baris 1 = header, dilewati
                if ($baris === 1) {
                    continue;
                }

                $cells = $row->toArray();
                [$username, $nama, $email, $password, $roleRaw, $status, $kodeGuru] = array_pad($cells, 7, null);
                $kodeGuru = is_string($kodeGuru) ? trim($kodeGuru) : $kodeGuru;
                $kodeGuru = ($kodeGuru === '' || $kodeGuru === null) ? null : (is_numeric($kodeGuru) ? (int) $kodeGuru : $kodeGuru);

                if (blank($username) && blank($nama) && blank($email)) {
                    // baris kosong, lewati tanpa dianggap gagal
                    continue;
                }

                $roles = collect(explode(',', (string) $roleRaw))
                    ->map(fn ($r) => strtolower(trim($r)))
                    ->map(fn ($r) => match (str_replace([' ', '-'], '_', $r)) {
                        'kepsek', 'kepala_sekolah' => 'kepala_sekolah',
                        'wali_kelas' => 'guru',
                        default => $r,
                    })
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                // Upsert: username yang sudah ada ditimpa dengan data baru.
                $user = User::where('username', $username)->first();
                $guruLama = $user?->guru;

                if ($user && $user->hasAnyRole(['siswa', 'orang_tua'])) {
                    $gagal[] = "Baris {$baris}: username \"{$username}\" adalah akun siswa/orang tua (kelola lewat Data Siswa).";
                    continue;
                }

                $validator = Validator::make(
                    compact('username', 'nama', 'email', 'status', 'roles') + ['kode_guru' => $kodeGuru],
                    [
                        'username' => ['required', 'string', 'max:50'],
                        'nama' => ['required', 'string', 'max:150'],
                        'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
                        'roles' => ['required', 'array', 'min:1'],
                        'roles.*' => [Rule::in($rolesBolehImport)],
                        'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
                        'kode_guru' => ['nullable', 'integer', 'between:1,9999', Rule::unique('guru', 'kode')->ignore($guruLama?->id)],
                    ]
                );

                if ($validator->fails()) {
                    $gagal[] = "Baris {$baris}: ".$validator->errors()->first();
                    continue;
                }

                // Jangan sampai admin yang sedang login mengunci dirinya sendiri.
                $diriSendiri = $user && auth()->id() === $user->id;
                if ($diriSendiri) {
                    $status = 'aktif';
                    $roles = array_values(array_unique(array_merge($roles, ['admin'])));
                }

                $sudahAda = (bool) $user;

                DB::transaction(function () use (&$user, $username, $nama, $email, $password, $roles, $status, $kodeGuru) {
                    if ($user) {
                        $data = ['nama' => $nama, 'email' => $email, 'status' => $status];
                        if (filled($password)) {
                            $data['password'] = $password;
                            $data['must_change_password'] = true;
                        }
                        $user->update($data);
                    } else {
                        $user = User::create([
                            'username' => $username,
                            'nama' => $nama,
                            'email' => $email,
                            'password' => filled($password) ? $password : Str::random(10),
                            'must_change_password' => true,
                            'status' => $status,
                        ]);
                    }

                    $user->syncRoles($roles);

                    if (in_array('guru', $roles, true)) {
                        $guru = Guru::firstOrCreate(['user_id' => $user->id]);

                        if ($kodeGuru) {
                            $guru->update(['kode' => $kodeGuru]);
                        }
                    }
                });

                $sukses++;
                $sudahAda ? $diperbarui++ : $baru++;
            }
        }

        $reader->close();

        return [
            'sukses' => $sukses,
            'gagal' => $gagal,
            'info' => $diperbarui > 0 ? ["{$baru} pengguna baru, {$diperbarui} pengguna lama ditimpa dengan data baru."] : [],
        ];
    }
}
