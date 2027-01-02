<?php

namespace App\Services\Kesiswaan;

use App\Models\PresensiSiswa;

class KehadiranOtomatisService
{
    public static function batasHari(): int
    {
        return max(1, (int) config('santoso.batas_konfirmasi_hari', 3));
    }

    /**
     * Ketidakhadiran yang belum dikonfirmasi tatib melewati batas hari otomatis menjadi alpa.
     * Contoh batas 3 hari: tidak masuk Senin, dapat dikonfirmasi sampai Kamis; Jumat otomatis alpa.
     *
     * @return int jumlah baris yang diubah
     */
    public function alpakanKedaluwarsa(): int
    {
        $batas = today()->subDays(self::batasHari())->toDateString();

        $baris = PresensiSiswa::where('status_awal', 'tidak_masuk')
            ->where('status', 'tidak_masuk')
            ->whereNull('diverifikasi_at')
            ->whereHas('jurnal', fn ($q) => $q->whereDate('tanggal', '<', $batas))
            ->get();

        foreach ($baris as $b) {
            $b->update([
                'status' => 'alpa',
                'catatan_tatib' => 'Otomatis alpa: tidak dikonfirmasi dalam '.self::batasHari().' hari.',
                'diverifikasi_oleh' => null,
                'diverifikasi_at' => now(),
            ]);
        }

        // Presensi Ekstra dan BI: aturan yang sama.
        $ekstra = \App\Models\PresensiEkstraSiswa::where('status', 'tidak_masuk')->whereNull('diverifikasi_at')
            ->whereHas('presensi', fn ($q) => $q->whereDate('tanggal', '<', $batas))->get();

        foreach ($ekstra as $b) {
            $b->update([
                'status' => 'alpa',
                'catatan_tatib' => 'Otomatis alpa: tidak dikonfirmasi dalam '.self::batasHari().' hari.',
                'diverifikasi_oleh' => null,
                'diverifikasi_at' => now(),
            ]);
        }

        return $baris->count() + $ekstra->count();
    }
}
