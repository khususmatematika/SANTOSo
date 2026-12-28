<?php

namespace App\Services\Referensi;

use App\Models\Siswa;
use App\Services\Akun\AkunSiswaService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use OpenSpout\Reader\XLSX\Reader;

class ImportSiswaService
{
    public function __construct(private readonly AkunSiswaService $akun)
    {
    }

    /**
     * @return array{sukses: int, gagal: array<int, string>}
     */
    public function import(string $path): array
    {
        // Hash password diturunkan costnya agar impor ratusan akun tetap cepat; otomatis di-hash ulang saat login.
        $this->akun->gunakanHashCepat();
        @set_time_limit(600);

        $sukses = 0;
        $akunSiswa = 0;
        $akunOrtu = 0;
        $akunDiperbarui = 0;
        $baru = 0;
        $diperbarui = 0;
        $gagal = [];
        $baris = 0;

        $reader = new Reader();
        $reader->open($path);

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $baris++;
                if ($baris === 1) {
                    continue;
                }

                $cells = $row->toArray();
                [$nama, $nis, $nisn, $agama, $pwSiswa, $pwOrtu] = array_pad($cells, 6, null);

                $nama = $this->normalize($nama);
                $nis = $this->normalize($nis);
                $nisn = $this->normalize($nisn);
                $agama = $this->normalize($agama);
                $pwSiswa = $this->normalize($pwSiswa);
                $pwOrtu = $this->normalize($pwOrtu);

                if (blank($nama) && blank($nis) && blank($nisn)) {
                    continue;
                }

                // Upsert: NIS yang sudah ada ditimpa dengan data baru.
                $siswa = Siswa::where('nis', $nis)->first();

                // Siswa baru wajib membawa password siswa dan orang tua; siswa lama: kosong = tidak diubah.
                $wajibPassword = ! $siswa;

                $validator = Validator::make(
                    ['nama' => $nama, 'nis' => $nis, 'nisn' => $nisn, 'password_siswa' => $pwSiswa, 'password_ortu' => $pwOrtu],
                    [
                        'nama' => ['required', 'string', 'max:150'],
                        'nis' => ['required', 'string', 'max:30'],
                        'nisn' => ['required', 'string', 'max:30', Rule::unique('siswa', 'nisn')->ignore($siswa?->id)],
                        'password_siswa' => [$wajibPassword ? 'required' : 'nullable', 'string', 'min:6', 'max:100'],
                        'password_ortu' => [$wajibPassword ? 'required' : 'nullable', 'string', 'min:6', 'max:100'],
                    ],
                    [
                        'password_siswa.required' => 'Kolom password_siswa wajib diisi untuk siswa baru.',
                        'password_ortu.required' => 'Kolom password_ortu wajib diisi untuk siswa baru.',
                        'password_siswa.min' => 'password_siswa minimal 6 karakter.',
                        'password_ortu.min' => 'password_ortu minimal 6 karakter.',
                    ]
                );

                if ($validator->fails()) {
                    $gagal[] = "Baris {$baris}: " . $validator->errors()->first();
                    continue;
                }

                if ($siswa) {
                    $siswa->update(['nama' => $nama, 'nisn' => $nisn, 'agama' => $agama]);
                    $siswa->user?->update(['nama' => $nama]);
                    $diperbarui++;
                } else {
                    $siswa = Siswa::create([
                        'nama' => $nama,
                        'nis' => $nis,
                        'nisn' => $nisn,
                        'agama' => $agama,
                        'status' => 'aktif',
                    ]);
                    $baru++;
                }

                $akun = $this->akun->siapkan($siswa, $pwSiswa, $pwOrtu);
                $akunSiswa += $akun['siswa_baru'];
                $akunOrtu += $akun['ortu_baru'];
                $akunDiperbarui += $akun['diperbarui'];

                foreach ($akun['gagal'] as $pesan) {
                    $gagal[] = "Baris {$baris}: {$pesan}";
                }

                $sukses++;
            }
        }

        $reader->close();

        $info = [];

        if ($baru || $diperbarui) {
            $info[] = "{$baru} siswa baru, {$diperbarui} siswa lama ditimpa dengan data baru.";
        }

        if ($akunSiswa || $akunOrtu) {
            $info[] = "{$akunSiswa} akun siswa dan {$akunOrtu} akun orang tua dibuat. Siswa wajib mengganti password saat pertama kali masuk.";
        }

        if ($akunDiperbarui) {
            $info[] = "{$akunDiperbarui} password akun diperbarui sesuai berkas.";
        }

        return ['sukses' => $sukses, 'gagal' => $gagal, 'info' => $info];
    }

    /**
     * Excel/openspout kadang membaca kolom angka (NIS/NISN) sebagai int atau
     * float, bukan string. Normalisasi ini memastikan semua nilai jadi
     * string bersih sebelum divalidasi dan disimpan.
     */
    private function normalize(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return fmod($value, 1.0) === 0.0
                ? number_format($value, 0, '', '')
                : rtrim(rtrim((string) $value, '0'), '.');
        }

        return trim((string) $value);
    }
}
