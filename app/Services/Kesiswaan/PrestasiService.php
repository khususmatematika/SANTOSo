<?php

namespace App\Services\Kesiswaan;

use App\Models\Guru;
use App\Models\KelasReguler;
use App\Models\PoinPrestasi;
use App\Models\PrestasiSiswa;
use App\Services\Akademik\KelasService;
use Illuminate\Support\Collection;

class PrestasiService
{
    public function __construct(private readonly KelasService $kelas)
    {
    }

    /** Matriks poin: tingkat => jenis => poin. */
    public function matriksPoin(): array
    {
        $hasil = [];
        foreach (PoinPrestasi::all() as $p) {
            $hasil[$p->tingkat][$p->jenis] = $p->poin;
        }

        return $hasil;
    }

    public function poinUsulan(string $tingkat, string $jenis): int
    {
        return (int) (PoinPrestasi::where('tingkat', $tingkat)->where('jenis', $jenis)->value('poin') ?? 0);
    }

    /**
     * Poin prestasi yang disetujui tatib (pengurang poin pelanggaran) per siswa.
     *
     * @param  array<int, int>|null  $siswaIds
     * @return Collection<int, int> siswa_id => total
     */
    public function kreditPerSiswa(int $tahunAjaranId, ?array $siswaIds = null): Collection
    {
        return PrestasiSiswa::query()
            ->selectRaw('siswa_id, SUM(poin_diterapkan) as total')
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->where('status', 'poin_disetujui')
            ->when($siswaIds !== null, fn ($q) => $q->whereIn('siswa_id', $siswaIds))
            ->groupBy('siswa_id')
            ->pluck('total', 'siswa_id')
            ->map(fn ($v) => (int) $v);
    }

    /** Poin bersih: pelanggaran dikurangi prestasi, tidak kurang dari nol. */
    public function bersih(int $pelanggaran, int $kredit): int
    {
        return max(0, $pelanggaran - $kredit);
    }

    /** @return array<int, int> id siswa pada kelas reguler yang diwalikan guru ini. */
    public function idSiswaWali(?Guru $guru, int $tahunAjaranId): array
    {
        if (! $guru) {
            return [];
        }

        $ids = [];
        foreach (KelasReguler::where('tahun_ajaran_id', $tahunAjaranId)->where('wali_kelas_id', $guru->id)->pluck('id') as $kelasId) {
            $ids = array_merge($ids, $this->kelas->idSiswaKelasReguler((int) $kelasId, $tahunAjaranId));
        }

        return array_values(array_unique($ids));
    }
}
