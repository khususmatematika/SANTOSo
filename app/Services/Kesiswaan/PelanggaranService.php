<?php

namespace App\Services\Kesiswaan;

use App\Models\JenisPelanggaran;
use App\Models\PelanggaranSiswa;
use App\Models\TahunAjaran;

class PelanggaranService
{
    /**
     * Catat satu pelanggaran. Kelompok B dan C (kerajinan, kerapian): pelanggaran yang sama ke-N (per siswa, per tahun ajaran),
     * sebelum ambang = pembinaan, ambang ke atas = menunggu konfirmasi poin dari tatib (sesuai Buku Tata Tertib).
     * Kelompok A (kelakuan) langsung menunggu konfirmasi poin dari tatib.
     */
    public function catat(int $siswaId, JenisPelanggaran $jenis, TahunAjaran $ta, string $tanggal, ?string $keterangan, ?int $pencatatId): PelanggaranSiswa
    {
        $ambang = max(1, (int) config('santoso.ambang_poin_berulang', 3));
        $urutan = PelanggaranSiswa::where('tahun_ajaran_id', $ta->id)->where('siswa_id', $siswaId)
            ->where('jenis_pelanggaran_id', $jenis->id)->count() + 1;

        return PelanggaranSiswa::create([
            'tahun_ajaran_id' => $ta->id,
            'semester' => $ta->semester_aktif,
            'siswa_id' => $siswaId,
            'jenis_pelanggaran_id' => $jenis->id,
            'tanggal' => $tanggal,
            'poin' => $jenis->poin,
            'status_poin' => ($jenis->kelompok === 'A' || $urutan >= $ambang) ? PelanggaranSiswa::POIN_MENUNGGU : PelanggaranSiswa::POIN_PEMBINAAN,
            'urutan_ke' => $urutan,
            'keterangan' => $keterangan,
            'dicatat_oleh' => $pencatatId,
        ]);
    }
}
