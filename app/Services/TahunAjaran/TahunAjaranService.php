<?php

namespace App\Services\TahunAjaran;

use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;

class TahunAjaranService
{
    public function __construct(
        private RolloverTahunAjaranService $rolloverService
    ) {
    }

    public function aktifkan(TahunAjaran $tahunAjaran, string $semester): array
    {
        return DB::transaction(function () use ($tahunAjaran, $semester) {
            $tahunAjaranSebelumnya = TahunAjaran::where('status', 'aktif')
                ->where('id', '!=', $tahunAjaran->id)
                ->first();

            TahunAjaran::where('status', 'aktif')
                ->where('id', '!=', $tahunAjaran->id)
                ->update(['status' => 'arsip']);

            $tahunAjaran->update([
                'status' => 'aktif',
                'semester_aktif' => $semester,
            ]);

            $hasilRollover = ['lulus' => 0, 'naik_tingkat' => 0];

            if ($tahunAjaranSebelumnya) {
                $hasilRollover = $this->rolloverService->rollover($tahunAjaranSebelumnya, $tahunAjaran);
            }

            return $hasilRollover;
        });
    }

    /**
     * Ganti semester di dalam tahun ajaran yang sedang aktif, TANPA memicu
     * rollover/kenaikan tingkat. Dipakai untuk transisi Ganjil ke Genap
     * pada tahun ajaran yang sama, bukan untuk pindah ke tahun ajaran baru.
     */
    public function gantiSemester(TahunAjaran $tahunAjaran, string $semester): void
    {
        if ($tahunAjaran->status !== 'aktif') {
            throw new \RuntimeException('Hanya tahun ajaran aktif yang bisa diganti semesternya.');
        }

        $tahunAjaran->update(['semester_aktif' => $semester]);
    }
}
