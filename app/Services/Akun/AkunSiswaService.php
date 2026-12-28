<?php

namespace App\Services\Akun;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Membuat akun siswa (username = NIS) dan akun orang tua (username = ortu + NIS)
 * dengan password awal acak. Kredensial disimpan terenkripsi di cache 2 jam
 * untuk diunduh admin.
 */
class AkunSiswaService
{
    public function gunakanHashCepat(): void
    {
        // Password awal sementara & acak: cost bcrypt diturunkan (5) agar proses massal cepat; hash otomatis ditingkatkan saat login pertama.
        $hasher = Hash::driver('bcrypt');

        if (method_exists($hasher, 'setRounds')) {
            $hasher->setRounds(5);
        }
    }

    /**
     * @return array{dibuat: array{siswa: int, orang_tua: int}, gagal: array<int, string>, kredensial: array<int, array<int, string>>}
     */
    public function buat(Siswa $siswa, bool $butuhSiswa, bool $butuhOrtu, string $kelas = '-'): array
    {
        $hasil = ['dibuat' => ['siswa' => 0, 'orang_tua' => 0], 'gagal' => [], 'kredensial' => []];

        DB::transaction(function () use ($siswa, $butuhSiswa, $butuhOrtu, $kelas, &$hasil) {
            if ($butuhSiswa && ! $siswa->user_id) {
                $username = $siswa->nis;
                $email = $siswa->nis.'@'.config('santoso.akun_siswa_domain');

                if (User::where('username', $username)->orWhere('email', $email)->exists()) {
                    $hasil['gagal'][] = "Siswa {$siswa->nama}: username/email {$username} sudah dipakai pengguna lain.";
                } else {
                    $password = $this->passwordAcak();
                    $user = User::create([
                        'username' => $username,
                        'nama' => $siswa->nama,
                        'email' => $email,
                        'password' => $password,
                        'must_change_password' => true,
                        'status' => 'aktif',
                    ]);
                    $user->assignRole('siswa');
                    $siswa->update(['user_id' => $user->id]);

                    $hasil['kredensial'][] = ['Siswa', $siswa->nama, $kelas, $username, $password];
                    $hasil['dibuat']['siswa']++;
                }
            }

            if ($butuhOrtu && $siswa->orangTua()->doesntExist()) {
                $username = 'ortu'.$siswa->nis;
                $email = $siswa->nis.'@'.config('santoso.akun_ortu_domain');

                if (User::where('username', $username)->orWhere('email', $email)->exists()) {
                    $hasil['gagal'][] = "Orang tua {$siswa->nama}: username/email {$username} sudah dipakai pengguna lain.";
                } else {
                    $password = $this->passwordAcak();
                    $user = User::create([
                        'username' => $username,
                        'nama' => 'Orang Tua/Wali '.$siswa->nama,
                        'email' => $email,
                        'password' => $password,
                        'status' => 'aktif',
                    ]);
                    $user->assignRole('orang_tua');
                    $user->anak()->attach($siswa->id, ['hubungan' => 'wali']);

                    $hasil['kredensial'][] = ['Orang Tua', 'Orang Tua/Wali '.$siswa->nama, $kelas, $username, $password];
                    $hasil['dibuat']['orang_tua']++;
                }
            }
        });

        return $hasil;
    }

    /**
     * Membuat / memperbarui akun siswa dan orang tua dengan password yang diberikan (dari berkas impor).
     * Password kosong = tidak diubah. Akun siswa wajib ganti password saat pertama kali masuk.
     *
     * @return array{siswa_baru: int, ortu_baru: int, diperbarui: int, gagal: array<int, string>}
     */
    public function siapkan(Siswa $siswa, ?string $passwordSiswa, ?string $passwordOrtu): array
    {
        $hasil = ['siswa_baru' => 0, 'ortu_baru' => 0, 'diperbarui' => 0, 'gagal' => []];

        DB::transaction(function () use ($siswa, $passwordSiswa, $passwordOrtu, &$hasil) {
            // --- akun siswa ---
            if (filled($passwordSiswa)) {
                if ($siswa->user_id && $siswa->user) {
                    $siswa->user->update(['password' => $passwordSiswa, 'must_change_password' => true]);
                    $hasil['diperbarui']++;
                } else {
                    $username = $siswa->nis;
                    $email = $siswa->nis.'@'.config('santoso.akun_siswa_domain');

                    if (User::where('username', $username)->orWhere('email', $email)->exists()) {
                        $hasil['gagal'][] = "Siswa {$siswa->nama}: username/email {$username} sudah dipakai pengguna lain.";
                    } else {
                        $user = User::create([
                            'username' => $username,
                            'nama' => $siswa->nama,
                            'email' => $email,
                            'password' => $passwordSiswa,
                            'must_change_password' => true,
                            'status' => 'aktif',
                        ]);
                        $user->assignRole('siswa');
                        $siswa->update(['user_id' => $user->id]);
                        $hasil['siswa_baru']++;
                    }
                }
            }

            // --- akun orang tua ---
            if (filled($passwordOrtu)) {
                $ortu = $siswa->orangTua()->first();

                if ($ortu) {
                    $ortu->update(['password' => $passwordOrtu]);
                    $hasil['diperbarui']++;
                } else {
                    $username = 'ortu'.$siswa->nis;
                    $email = $siswa->nis.'@'.config('santoso.akun_ortu_domain');

                    if (User::where('username', $username)->orWhere('email', $email)->exists()) {
                        $hasil['gagal'][] = "Orang tua {$siswa->nama}: username/email {$username} sudah dipakai pengguna lain.";
                    } else {
                        $user = User::create([
                            'username' => $username,
                            'nama' => 'Orang Tua/Wali '.$siswa->nama,
                            'email' => $email,
                            'password' => $passwordOrtu,
                            'status' => 'aktif',
                        ]);
                        $user->assignRole('orang_tua');
                        $user->anak()->attach($siswa->id, ['hubungan' => 'wali']);
                        $hasil['ortu_baru']++;
                    }
                }
            }
        });

        return $hasil;
    }

    public function kunciCache(): string
    {
        return 'akun-siswa-kredensial:'.auth()->id();
    }

    public function bacaKredensial(): array
    {
        $terenkripsi = Cache::get($this->kunciCache());

        return $terenkripsi ? (json_decode(Crypt::decryptString($terenkripsi), true) ?: []) : [];
    }

    public function simpanKredensial(array $baru): void
    {
        if (empty($baru)) {
            return;
        }

        $semua = array_merge($this->bacaKredensial(), $baru);

        Cache::put($this->kunciCache(), Crypt::encryptString(json_encode($semua)), now()->addHours(2));
    }

    public function passwordAcak(int $panjang = 8): string
    {
        $karakter = 'abcdefghjkmnpqrstuvwxyz23456789';
        $hasil = '';

        for ($i = 0; $i < $panjang; $i++) {
            $hasil .= $karakter[random_int(0, strlen($karakter) - 1)];
        }

        return $hasil;
    }
}
