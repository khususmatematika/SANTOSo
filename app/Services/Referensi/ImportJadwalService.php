<?php

namespace App\Services\Referensi;

use App\Models\JadwalPelajaran;
use App\Models\KelasPilihan;
use App\Models\KelasReguler;
use App\Models\MataPelajaran;
use App\Models\Pembelajaran;
use App\Models\TahunAjaran;
use App\Services\Jadwal\JadwalService;
use Illuminate\Support\Facades\DB;
use OpenSpout\Reader\XLSX\Reader;

class ImportJadwalService
{
    public function __construct(private readonly JadwalService $jadwalService)
    {
    }

    /**
     * Kolom: nama_kelas, tipe_kelas, mata_pelajaran, hari, jam_mulai, jam_selesai, ruang
     *
     * @return array{sukses: int, gagal: array<int, string>}
     */
    public function import(string $path): array
    {
        $ta = TahunAjaran::aktif();

        if (! $ta) {
            return ['sukses' => 0, 'gagal' => ['Belum ada tahun ajaran aktif.']];
        }

        // Impor ulang MENGGANTIKAN jadwal lama (tahun ajaran + semester aktif). Jadwal yang sudah punya
        // jurnal mengajar dipertahankan agar jurnal tidak hilang. Semua dalam satu transaksi.
        DB::beginTransaction();

        try {
            $dihapus = JadwalPelajaran::where('tahun_ajaran_id', $ta->id)
                ->where('semester', $ta->semester_aktif)
                ->whereDoesntHave('jurnal')
                ->delete();

            $dipertahankan = JadwalPelajaran::where('tahun_ajaran_id', $ta->id)
                ->where('semester', $ta->semester_aktif)
                ->count();

            $hasil = $this->prosesImpor($path);

            // Tidak ada satu pun jadwal baru yang berhasil: batalkan, jadwal lama tetap utuh.
            if ($hasil['sukses'] === 0 && $dihapus > 0) {
                DB::rollBack();
                $hasil['info'] = ['Tidak ada jadwal yang berhasil diimpor, jadwal lama tidak diubah.'];

                return $hasil;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        }

        $info = $hasil['info'] ?? [];

        if ($dihapus > 0) {
            array_unshift($info, "{$dihapus} jadwal lama diganti dengan data dari berkas ini.");
        }

        if ($dipertahankan > 0) {
            $info[] = "{$dipertahankan} jadwal lama dipertahankan karena sudah memiliki jurnal mengajar.";
        }

        $hasil['info'] = $info;

        return $hasil;
    }

    private function prosesImpor(string $path): array
    {
        $ta = TahunAjaran::aktif();

        if (! $ta) {
            return ['sukses' => 0, 'gagal' => ['Belum ada tahun ajaran aktif.']];
        }

        $semuaSheet = ImportJadwalGridService::bacaSemuaSheet($path);

        foreach ($semuaSheet as $barisSheet) {
            if (ImportJadwalGridService::adalahFormatGrid($barisSheet)) {
                return app(ImportJadwalGridService::class)->import($barisSheet, $semuaSheet);
            }
        }

        $sukses = 0;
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

                [$namaKelas, $tipe, $namaMapel, $hariRaw, $mulaiRaw, $selesaiRaw, $ruang] = array_pad($row->toArray(), 7, null);

                $namaKelas = trim((string) $namaKelas);
                $tipe = strtolower(trim((string) $tipe));
                $namaMapel = trim((string) $namaMapel);

                if ($namaKelas === '' && $namaMapel === '') {
                    continue;
                }

                if (! in_array($tipe, ['reguler', 'pilihan'], true)) {
                    $gagal[] = "Baris {$baris}: tipe_kelas harus \"reguler\" atau \"pilihan\".";
                    continue;
                }

                $hari = $this->jadwalService->parseHari($hariRaw);
                $mulai = $this->jadwalService->normalisasiJam($mulaiRaw);
                $selesai = $this->jadwalService->normalisasiJam($selesaiRaw);

                if (! $hari) {
                    $gagal[] = "Baris {$baris}: hari tidak valid (isi Senin s.d. Jumat).";
                    continue;
                }

                if (! $mulai || ! $selesai || $selesai <= $mulai) {
                    $gagal[] = "Baris {$baris}: jam mulai/selesai tidak valid (format HH:MM, selesai harus setelah mulai).";
                    continue;
                }

                $kelas = $tipe === 'reguler'
                    ? KelasReguler::where('tahun_ajaran_id', $ta->id)->where('nama_kelas', $namaKelas)->first()
                    : KelasPilihan::where('tahun_ajaran_id', $ta->id)->where('nama_kelas', $namaKelas)->first();

                if (! $kelas) {
                    $gagal[] = "Baris {$baris}: kelas {$tipe} \"{$namaKelas}\" tidak ditemukan pada tahun ajaran aktif.";
                    continue;
                }

                $mapel = MataPelajaran::whereRaw('LOWER(nama) = ?', [strtolower($namaMapel)])->first();

                if (! $mapel) {
                    $gagal[] = "Baris {$baris}: mata pelajaran \"{$namaMapel}\" tidak ditemukan.";
                    continue;
                }

                $pembelajaran = Pembelajaran::where('tahun_ajaran_id', $ta->id)
                    ->where('semester', $ta->semester_aktif)
                    ->where('mata_pelajaran_id', $mapel->id)
                    ->where('kelas_type', $tipe)
                    ->where('kelas_id', $kelas->id)
                    ->first();

                if (! $pembelajaran) {
                    $gagal[] = "Baris {$baris}: pembelajaran {$namaMapel} untuk {$namaKelas} belum dibuat di Data Pembelajaran.";
                    continue;
                }

                $bentrok = $this->jadwalService->cekBentrok($pembelajaran, $hari, $mulai, $selesai);

                if ($bentrok) {
                    $gagal[] = "Baris {$baris}: {$bentrok}";
                    continue;
                }

                JadwalPelajaran::create([
                    'tahun_ajaran_id' => $ta->id,
                    'semester' => $ta->semester_aktif,
                    'pembelajaran_id' => $pembelajaran->id,
                    'hari' => $hari,
                    'jam_mulai' => $mulai.':00',
                    'jam_selesai' => $selesai.':00',
                    'ruang' => filled($ruang) ? trim((string) $ruang) : null,
                ]);

                $sukses++;
            }
        }

        $reader->close();

        return compact('sukses', 'gagal');
    }
}
