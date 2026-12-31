<?php

namespace App\Services\Kesiswaan;

use App\Models\PelanggaranSiswa;
use App\Models\Siswa;
use App\Models\TingkatSp;
use Illuminate\Support\Collection;

class RekapPoinService
{
    public function __construct(private readonly PrestasiService $prestasi)
    {
    }

    /** Semua tingkat SP, urut ambang poin naik. */
    public function tingkatSp(): Collection
    {
        return TingkatSp::orderBy('ambang_poin')->get();
    }

    /** Tingkat SP tertinggi yang ambangnya sudah terlampaui oleh $poin (null jika belum ada). */
    public function levelUntuk(int $poin, Collection $tingkatSp): ?TingkatSp
    {
        return $tingkatSp->filter(fn (TingkatSp $t) => $poin >= $t->ambang_poin)->last();
    }

    /**
     * Total poin per siswa pada satu tahun ajaran.
     *
     * @param  array<int, int>|null  $siswaIds
     * @return Collection<int, int> siswa_id => total poin
     */
    public function totalPerSiswa(int $tahunAjaranId, ?array $siswaIds = null): Collection
    {
        $kredit = $this->prestasi->kreditPerSiswa($tahunAjaranId, $siswaIds);

        // Poin bersih: poin prestasi yang disetujui tatib mengurangi poin pelanggaran.
        return PelanggaranSiswa::query()
            ->selectRaw('siswa_id, SUM(poin) as total')
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->where('status_poin', PelanggaranSiswa::POIN_DITERAPKAN)
            ->when($siswaIds !== null, fn ($q) => $q->whereIn('siswa_id', $siswaIds))
            ->groupBy('siswa_id')
            ->pluck('total', 'siswa_id')
            ->map(fn ($v, $id) => $this->prestasi->bersih((int) $v, (int) ($kredit[$id] ?? 0)));
    }

    /**
     * Siswa aktif yang total poinnya >= ambang SP terendah.
     *
     * @return Collection<int, array{siswa: Siswa, total: int, sp: TingkatSp}>
     */
    public function siswaMelampauiSp(int $tahunAjaranId): Collection
    {
        $tingkat = $this->tingkatSp();

        if ($tingkat->isEmpty()) {
            return collect();
        }

        $minimum = $tingkat->first()->ambang_poin;
        $totals = $this->totalPerSiswa($tahunAjaranId)->filter(fn (int $t) => $t >= $minimum);

        if ($totals->isEmpty()) {
            return collect();
        }

        $siswa = Siswa::whereIn('id', $totals->keys())->where('status', 'aktif')->get()->keyBy('id');

        return $totals
            ->map(function (int $total, int $siswaId) use ($siswa, $tingkat) {
                $s = $siswa->get($siswaId);
                $sp = $this->levelUntuk($total, $tingkat);

                return ($s && $sp) ? ['siswa' => $s, 'total' => $total, 'sp' => $sp] : null;
            })
            ->filter()
            ->sortByDesc('total')
            ->values();
    }
}
