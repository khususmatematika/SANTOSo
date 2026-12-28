<?php

namespace Database\Seeders;

use App\Models\JenisPelanggaran;
use App\Models\TingkatSp;
use Illuminate\Database\Seeder;

/**
 * Data awal CONTOH. Semua nilai dapat diubah petugas tatib dari menu "Aturan Poin & SP".
 * Sesuaikan dengan tata tertib resmi SMA Negeri 1 Turen.
 */
class KesiswaanSeeder extends Seeder
{
    public function run(): void
    {
        $jenis = [
            ['T-01', 'Terlambat masuk sekolah', 'ringan', 5],
            ['T-02', 'Atribut seragam tidak lengkap', 'ringan', 5],
            ['T-03', 'Rambut/penampilan tidak sesuai aturan', 'ringan', 10],
            ['S-01', 'Meninggalkan kelas/sekolah tanpa izin', 'sedang', 15],
            ['S-02', 'Tidak masuk tanpa keterangan (alpa)', 'sedang', 15],
            ['S-03', 'Membawa/menggunakan HP saat pembelajaran', 'sedang', 20],
            ['B-01', 'Merokok di lingkungan sekolah', 'berat', 40],
            ['B-02', 'Berkelahi', 'berat', 50],
            ['B-03', 'Memalsukan surat/tanda tangan', 'berat', 50],
        ];

        foreach ($jenis as [$kode, $nama, $kategori, $poin]) {
            JenisPelanggaran::firstOrCreate(
                ['kode' => $kode],
                ['nama' => $nama, 'kategori' => $kategori, 'poin' => $poin, 'aktif' => true]
            );
        }

        $sp = [
            ['SP 1', 25, 'Peringatan lisan dan pembinaan oleh wali kelas/BK.'],
            ['SP 2', 50, 'Panggilan orang tua dan pembinaan intensif BK.'],
            ['SP 3', 75, 'Surat peringatan tertulis, perjanjian orang tua, dan pembinaan kepala sekolah.'],
        ];

        foreach ($sp as [$nama, $ambang, $tindakan]) {
            TingkatSp::firstOrCreate(
                ['ambang_poin' => $ambang],
                ['nama' => $nama, 'tindakan' => $tindakan]
            );
        }
    }
}
