<?php

namespace App\Services\Penilaian;

use App\Models\Guru;
use App\Models\Nilai;
use App\Models\NilaiTp;
use App\Models\Pembelajaran;
use App\Models\Pembobotan;
use App\Models\Siswa;

class KalkulasiNilaiService
{
    /**
     * Menyimpan nilai TP siswa, menghitung nilai akhir otomatis
     * berdasarkan pembobotan, dan menyimpan status kelengkapan.
     *
     * @param  array<int, float|null>  $nilaiTpMap  [tujuan_pembelajaran_id => nilai]
     */
    public function hitungDanSimpan(
        Siswa $siswa,
        Pembelajaran $pembelajaran,
        Pembobotan $pembobotan,
        array $nilaiTpMap,
        ?float $nilaiUjianAkhir,
        Guru $guruPenginput
    ): Nilai {
        foreach ($nilaiTpMap as $tpId => $nilaiTp) {
            NilaiTp::updateOrCreate(
                [
                    'siswa_id' => $siswa->id,
                    'pembelajaran_id' => $pembelajaran->id,
                    'tujuan_pembelajaran_id' => $tpId,
                ],
                [
                    'tahun_ajaran_id' => $pembelajaran->tahun_ajaran_id,
                    'nilai' => $nilaiTp,
                ]
            );
        }

        $totalTerbobot = 0;
        $semuaTpTerisi = true;

        foreach ($pembobotan->pembobotanTp as $bobotTp) {
            $nilai = $nilaiTpMap[$bobotTp->tujuan_pembelajaran_id] ?? null;

            if ($nilai === null || $nilai === '') {
                $semuaTpTerisi = false;
                continue;
            }

            $totalTerbobot += (float) $nilai * ((float) $bobotTp->bobot / 100);
        }

        if ($nilaiUjianAkhir !== null) {
            $totalTerbobot += $nilaiUjianAkhir * ((float) $pembobotan->bobot_ujian_akhir / 100);
        }

        $lengkap = $semuaTpTerisi && $nilaiUjianAkhir !== null;

        return Nilai::updateOrCreate(
            [
                'siswa_id' => $siswa->id,
                'pembelajaran_id' => $pembelajaran->id,
            ],
            [
                'tahun_ajaran_id' => $pembelajaran->tahun_ajaran_id,
                'semester' => $pembelajaran->semester,
                'nilai_ujian_akhir' => $nilaiUjianAkhir,
                'nilai_akhir' => $lengkap ? round($totalTerbobot, 2) : null,
                'diinput_oleh_guru_id' => $guruPenginput->id,
                'status' => $lengkap ? 'lengkap' : 'draft',
            ]
        );
    }
}
