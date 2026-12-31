<?php

namespace App\Services\Kesiswaan;

use App\Models\PelanggaranSiswa;
use App\Models\PresensiSiswa;
use App\Models\TingkatSp;
use Illuminate\Support\Collection;

/**
 * Rekap kehadiran dan pelanggaran per siswa. Dipakai portal siswa/orang tua,
 * rekap tata tertib, dan halaman wali kelas agar angkanya selalu sama.
 */
class RekapSiswaService
{
    public const STATUS = ['hadir', 'dispen', 'sakit', 'izin', 'alpa', 'tidak_masuk'];

    public function __construct(private readonly RekapPoinService $poin, private readonly PrestasiService $prestasi)
    {
    }

    /**
     * Rekap kehadiran banyak siswa sekaligus.
     *
     * @param  array<int, int>  $siswaIds
     * @return array<int, array<string, int|float|null>> siswa_id => hitungan per status
     */
    public function kehadiran(array $siswaIds, int $tahunAjaranId, ?string $semester): array
    {
        $hasil = [];

        foreach ($siswaIds as $id) {
            $hasil[$id] = array_fill_keys(self::STATUS, 0) + ['total' => 0, 'persen' => null];
        }

        if (empty($siswaIds)) {
            return $hasil;
        }

        PresensiSiswa::query()
            ->selectRaw('siswa_id, status, COUNT(*) as jumlah')
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->whereIn('siswa_id', $siswaIds)
            ->when($semester, fn ($q) => $q->whereHas('jurnal', fn ($j) => $j->where('semester', $semester)))
            ->groupBy('siswa_id', 'status')
            ->get()
            ->each(function ($r) use (&$hasil) {
                if (isset($hasil[$r->siswa_id][$r->status])) {
                    $hasil[$r->siswa_id][$r->status] = (int) $r->jumlah;
                    $hasil[$r->siswa_id]['total'] += (int) $r->jumlah;
                }
            });

        foreach ($hasil as $id => $h) {
            // Dispen dihitung hadir (kegiatan resmi sekolah).
            $hasil[$id]['persen'] = $h['total'] > 0 ? round(($h['hadir'] + $h['dispen']) / $h['total'] * 100, 1) : null;
        }

        return $hasil;
    }

    /**
     * Rekap pelanggaran banyak siswa: jumlah kejadian, total poin, dan tingkat SP.
     *
     * @param  array<int, int>  $siswaIds
     * @return array<int, array{jumlah: int, poin: int, sp: ?string}>
     */
    public function pelanggaran(array $siswaIds, int $tahunAjaranId): array
    {
        $tingkat = $this->poin->tingkatSp();
        $hasil = [];

        foreach ($siswaIds as $id) {
            $hasil[$id] = ['jumlah' => 0, 'poin' => 0, 'sp' => null];
        }

        if (empty($siswaIds)) {
            return $hasil;
        }

        $kredit = $this->prestasi->kreditPerSiswa($tahunAjaranId, $siswaIds);

        PelanggaranSiswa::query()
            ->selectRaw("siswa_id, COUNT(*) as jumlah, SUM(CASE WHEN status_poin = 'diterapkan' THEN poin ELSE 0 END) as total")
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->whereIn('siswa_id', $siswaIds)
            ->groupBy('siswa_id')
            ->get()
            ->each(function ($r) use (&$hasil, $tingkat, $kredit) {
                $bersih = $this->prestasi->bersih((int) $r->total, (int) ($kredit[$r->siswa_id] ?? 0));
                $hasil[$r->siswa_id] = [
                    'jumlah' => (int) $r->jumlah,
                    'poin' => $bersih,
                    'sp' => $this->poin->levelUntuk($bersih, $tingkat)?->nama,
                ];
            });

        return $hasil;
    }

    /** Detail pelanggaran satu siswa: ringkasan, SP berikutnya, dan riwayat. */
    public function detailPelanggaran(int $siswaId, int $tahunAjaranId): array
    {
        $tingkat = $this->poin->tingkatSp();

        $riwayat = PelanggaranSiswa::with(['jenis', 'pencatat'])
            ->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $poinPelanggaran = (int) $riwayat->where('status_poin', PelanggaranSiswa::POIN_DITERAPKAN)->sum('poin');
        $kreditPrestasi = (int) ($this->prestasi->kreditPerSiswa($tahunAjaranId, [$siswaId])[$siswaId] ?? 0);
        $total = $this->prestasi->bersih($poinPelanggaran, $kreditPrestasi);
        $sekarang = $this->poin->levelUntuk($total, $tingkat);
        $berikut = $tingkat->first(fn (TingkatSp $t) => $t->ambang_poin > $total);

        return [
            'total_poin' => $total,
            'poin_pelanggaran' => $poinPelanggaran,
            'poin_prestasi' => min($kreditPrestasi, $poinPelanggaran),
            'poin_prestasi_total' => $kreditPrestasi,
            'jumlah' => $riwayat->count(),
            'sp_saat_ini' => $sekarang ? ['nama' => $sekarang->nama, 'tindakan' => $sekarang->tindakan] : null,
            'sp_berikutnya' => $berikut ? ['nama' => $berikut->nama, 'ambang' => $berikut->ambang_poin, 'sisa' => $berikut->ambang_poin - $total] : null,
            'riwayat' => $riwayat->map(fn (PelanggaranSiswa $p) => [
                'id' => $p->id,
                'tanggal' => $p->tanggal->locale('id')->translatedFormat('d M Y'),
                'kode' => $p->jenis?->kode,
                'nama' => $p->jenis?->nama ?? '-',
                'kategori' => $p->jenis?->kategori,
                'poin' => $p->poin,
                'status_poin' => $p->status_poin,
                'urutan_ke' => $p->urutan_ke,
                'keterangan' => $p->keterangan,
                'pencatat' => $p->pencatat?->nama,
            ])->values(),
        ];
    }

    /** Riwayat ketidakhadiran (selain hadir) satu siswa, terbaru dahulu. */
    public function riwayatTidakHadir(int $siswaId, int $tahunAjaranId, ?string $semester, int $batas = 100): Collection
    {
        return PresensiSiswa::with(['jurnal.pembelajaran.mataPelajaran'])
            ->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->where('status', '!=', 'hadir')
            ->when($semester, fn ($q) => $q->whereHas('jurnal', fn ($j) => $j->where('semester', $semester)))
            ->get()
            ->sortByDesc(fn (PresensiSiswa $p) => $p->jurnal->tanggal->toDateString().$p->jurnal->jam_mulai)
            ->take($batas)
            ->values()
            ->map(fn (PresensiSiswa $p) => [
                'id' => $p->id,
                'tanggal' => $p->jurnal->tanggal->locale('id')->translatedFormat('l, d M Y'),
                'jam' => substr($p->jurnal->jam_mulai, 0, 5).' - '.substr($p->jurnal->jam_selesai, 0, 5),
                'mata_pelajaran' => $p->jurnal->pembelajaran?->mataPelajaran?->nama ?? '-',
                'status' => $p->status,
                'keterangan' => $p->catatan_tatib ?: $p->keterangan,
            ]);
    }
}
