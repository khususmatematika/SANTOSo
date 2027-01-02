<?php

namespace App\Services\Eligible;

use App\Models\EligiblePrestasiPengaturan;
use App\Models\Guru;
use App\Models\Nilai;
use App\Models\PrestasiSiswa;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Potensi eligible dengan tambahan skor prestasi (sertifikat) di samping nilai rapor. */
class EligiblePrestasiService
{
    /** Status prestasi yang dianggap sah (sudah diverifikasi wali kelas). */
    private const STATUS_SAH = ['disetujui_wali', 'menunggu_tatib', 'poin_disetujui', 'poin_ditolak'];

    public function __construct(private readonly EligibleService $elig)
    {
    }

    /** Mengelompokkan isian bebas "peringkat" ke juara1/juara2/juara3/harapan/peserta. */
    public static function kategori(?string $peringkat): string
    {
        $t = mb_strtolower(trim((string) $peringkat));

        return match (true) {
            (bool) preg_match('/harapan|finalis|favorit/', $t) => 'harapan',
            (bool) preg_match('/juara umum|terbaik|best/', $t) => 'juara1',
            (bool) preg_match('/(juara|peringkat|ke|urutan)\s*[-:]?\s*(1|i|satu|pertama)\b|\b(1|i)\s*(st)?$|emas|gold|pertama/', $t) => 'juara1',
            (bool) preg_match('/(juara|peringkat|ke|urutan)\s*[-:]?\s*(2|ii|dua|kedua)\b|\b(2|ii)\s*(nd)?$|perak|silver|kedua/', $t) => 'juara2',
            (bool) preg_match('/(juara|peringkat|ke|urutan)\s*[-:]?\s*(3|iii|tiga|ketiga)\b|\b(3|iii)\s*(rd)?$|perunggu|bronze|ketiga/', $t) => 'juara3',
            default => 'peserta',
        };
    }

    /**
     * Skor prestasi per siswa: jumlah poin sertifikat sah (maksimum skor_maks).
     *
     * @param  array<int, int>  $ids
     * @return array<int, array{skor: float, jumlah: int, daftar: array<int, array>}>
     */
    public function skorPrestasi(array $ids, array $set): array
    {
        $out = [];
        if (! $ids) {
            return $out;
        }

        foreach (array_chunk($ids, 500) as $chunk) {
            $rows = PrestasiSiswa::whereIn('siswa_id', $chunk)->whereIn('status', self::STATUS_SAH)->whereIn('bidang', $set['bidang'])->orderByDesc('tanggal')->get();
            foreach ($rows as $p) {
                $kat = self::kategori($p->peringkat);
                $dicabut = (bool) $p->eligible_dicabut; // dicabut BK: tidak dihitung ke skor
                $poin = $dicabut ? 0.0 : (float) ($set['matriks'][$p->tingkat][$kat] ?? 0);
                $e = &$out[$p->siswa_id];
                $e ??= ['skor' => 0.0, 'jumlah' => 0, 'daftar' => []];
                $e['skor'] += $poin;
                $dicabut || $e['jumlah']++;
                $e['daftar'][] = [
                    'id' => $p->id,
                    'dicabut' => $dicabut,
                    'catatan_cabut' => $p->eligible_dicabut_catatan,
                    'nama' => $p->nama_prestasi.($dicabut ? ' (dicabut BK)' : ''),
                    'tingkat' => PrestasiSiswa::TINGKAT[$p->tingkat] ?? $p->tingkat,
                    'peringkat' => $p->peringkat,
                    'kategori' => EligiblePrestasiPengaturan::KATEGORI[$kat],
                    'bidang' => PrestasiSiswa::BIDANG[$p->bidang] ?? $p->bidang,
                    'tanggal' => $p->tanggal?->format('d M Y'),
                    'poin' => $poin,
                ];
                unset($e);
            }
        }
        foreach ($out as &$e) {
            $e['skor'] = round(min($e['skor'], $set['skor_maks']), 2);
        }

        return $out;
    }

    public function hitung(string $level): array
    {
        $set = EligiblePrestasiPengaturan::ambil();
        $c = $this->elig->hitung($level);
        $skor = $this->skorPrestasi(array_column($c['rows'], 'id'), $set);

        $wr = max(0, $set['bobot_rapor']);
        $wp = max(0, $set['bobot_prestasi']);
        $sw = ($wr + $wp) ?: 1;

        foreach ($c['rows'] as &$r) {
            $p = $skor[$r['id']] ?? ['skor' => 0.0, 'jumlah' => 0, 'daftar' => []];
            $r['prestasi'] = $p;
            $r['final'] = $r['nilai'] === null ? null : ($set['aktif'] ? ($wr * $r['nilai'] + $wp * $p['skor']) / $sw : $r['nilai']);
            $r['rank_final'] = null;
            $r['rank_kelas_final'] = null;
            $r['potensi_final'] = false;
        }
        unset($r);

        $idx = [];
        foreach ($c['rows'] as $i => $r) {
            if ($r['final'] !== null && $r['ikut'] && $r['lengkap']) {
                $idx[] = $i;
            }
        }
        usort($idx, fn ($a, $b) => ($c['rows'][$b]['final'] <=> $c['rows'][$a]['final']) ?: strnatcasecmp($c['rows'][$a]['nama'], $c['rows'][$b]['nama']));

        $rk = 0;
        $prev = null;
        $kelasRk = [];
        $kelasPrev = [];
        $kelasHitung = [];
        $cutoff = null;
        $jml = 0;
        foreach ($idx as $pos => $i) {
            $f = $c['rows'][$i]['final'];
            if ($prev === null || abs($f - $prev) > 1e-9) {
                $rk = $pos + 1;
                $prev = $f;
            }
            $c['rows'][$i]['rank_final'] = $rk;

            $k = $c['rows'][$i]['kelas_id'];
            $kelasHitung[$k] = ($kelasHitung[$k] ?? 0) + 1;
            if (! isset($kelasPrev[$k]) || abs($f - $kelasPrev[$k]) > 1e-9) {
                $kelasRk[$k] = $kelasHitung[$k];
                $kelasPrev[$k] = $f;
            }
            $c['rows'][$i]['rank_kelas_final'] = $kelasRk[$k];

            if ($c['kuota_n'] > 0 && $rk <= $c['kuota_n']) {
                $c['rows'][$i]['potensi_final'] = true;
                $jml++;
                $cutoff = $cutoff === null ? $f : min($cutoff, $f);
            }
        }

        $c['jml_potensi_final'] = $jml;
        $c['cutoff_final'] = $cutoff;
        $c['pengaturan'] = $set;

        // Urutan tampil: peringkat akhir, lalu yang belum lengkap per kelas.
        usort($c['rows'], function ($a, $b) {
            $ra = $a['rank_final'] ?? PHP_INT_MAX;
            $rb = $b['rank_final'] ?? PHP_INT_MAX;

            return $ra <=> $rb ?: (strnatcasecmp((string) $a['kelas'], (string) $b['kelas']) ?: strnatcasecmp($a['nama'], $b['nama']));
        });

        $c['rows'] = array_map(function ($r) {
            $r['s'] = array_map(fn ($v) => $v === null ? null : round($v, 2), $r['s']);
            $r['nilai'] = $r['nilai'] === null ? null : round($r['nilai'], 2);
            $r['final'] = $r['final'] === null ? null : round($r['final'], 2);
            $r['selisih'] = ($r['rank'] !== null && $r['rank_final'] !== null) ? $r['rank'] - $r['rank_final'] : null;

            return $r;
        }, $c['rows']);

        return $c;
    }

    // ------------------------------------------------------------ profil siswa

    /** Daftar siswa yang boleh dibuka profilnya: BK/admin/kepsek semua; wali kelas hanya siswa kelasnya. */
    public function bolehLihat(User $u, int $siswaId): bool
    {
        $a = $this->elig->akses($u);
        if ($a['semua']) {
            return true;
        }

        return (bool) ($a['murid'][$siswaId]['all'] ?? false);
    }

    public function profil(Siswa $s): array
    {
        $ta = $this->elig->ta();
        $kelas = null;
        $level = null;
        foreach (array_keys(EligibleService::SMT) as $l) {
            $row = $this->elig->siswaLevel($l)->firstWhere('id', $s->id);
            if ($row) {
                $kelas = $row['kelas'];
                $level = $l;
            }
        }

        $map = $this->elig->nilaiMap([$s->id])[$s->id] ?? [];
        $maks = 0;
        $perMapel = [];
        foreach ($map as $k => $v) {
            [$m, $smt] = explode('|', $k);
            $perMapel[$m][(int) $smt] = round($v, 2);
            $maks = max($maks, (int) $smt);
        }
        ksort($perMapel, SORT_NATURAL | SORT_FLAG_CASE);

        // Rata-rata jenjang per mapel dan semester (pembanding grafik per mapel).
        $jenjang = [];
        if ($level) {
            $sum = [];
            $cnt = [];
            $idsLevel = $this->elig->siswaLevel($level)->pluck('id')->all();
            foreach ($this->elig->nilaiMap($idsLevel) as $nm) {
                foreach ($nm as $k => $v) {
                    $sum[$k] = ($sum[$k] ?? 0) + $v;
                    $cnt[$k] = ($cnt[$k] ?? 0) + 1;
                }
            }
            foreach ($perMapel as $m => $d) {
                foreach (array_keys($d) as $i) {
                    $k = $m.'|'.$i;
                    if (! empty($cnt[$k])) {
                        $jenjang[$m][$i] = round($sum[$k] / $cnt[$k], 2);
                    }
                }
            }
        }

        // Rata-rata tiap semester dengan aturan yang sama seperti potensi eligible.
        $set = $level ? $this->elig->pengaturan($level) : ['exclude' => []];
        $rata = [];
        for ($i = 1; $i <= max($maks, 1); $i++) {
            $vals = [];
            foreach ($perMapel as $m => $d) {
                if (! isset($d[$i])) {
                    continue;
                }
                if (preg_match('/^bahasa jawa$/i', $m) || in_array(mb_strtolower($m), array_map('mb_strtolower', $set['exclude']), true)) {
                    continue;
                }
                if ($i <= 2 && in_array(mb_strtolower($m), array_map('mb_strtolower', array_merge(EligibleService::IPA, EligibleService::IPS)), true)) {
                    continue;
                }
                $vals[] = $d[$i];
            }
            $rata[$i] = $vals ? round(array_sum($vals) / count($vals), 2) : null;
        }

        // Posisi pada potensi eligible.
        $elig = null;
        if ($level) {
            $c = $this->hitung($level);
            foreach ($c['rows'] as $r) {
                if ($r['id'] === $s->id) {
                    $elig = [
                        'level' => $level, 'nilai' => $r['nilai'], 'rank' => $r['rank'], 'rank_kelas' => $r['rank_kelas'], 'potensi' => $r['potensi'],
                        'final' => $r['final'], 'rank_final' => $r['rank_final'], 'potensi_final' => $r['potensi_final'], 'lengkap' => $r['lengkap'], 'ikut' => $r['ikut'], 'alasan' => $r['alasan'],
                        'dari' => $c['total'], 'pakai_prestasi' => $c['pengaturan']['aktif'], 'skor_prestasi' => $r['prestasi']['skor'], 'kuota_n' => $c['kuota_n'],
                    ];
                }
            }
        }

        $prestasi = $this->skorPrestasi([$s->id], EligiblePrestasiPengaturan::ambil())[$s->id] ?? ['skor' => 0, 'jumlah' => 0, 'daftar' => []];

        // Semester berjalan (Input Nilai): hanya untuk memantau proses belajar, tidak ikut eligible.
        $berjalan = [];
        if ($ta) {
            $berjalan = DB::table('nilai')
                ->join('pembelajaran', 'pembelajaran.id', '=', 'nilai.pembelajaran_id')
                ->join('mata_pelajaran', 'mata_pelajaran.id', '=', 'pembelajaran.mata_pelajaran_id')
                ->where('nilai.siswa_id', $s->id)->where('nilai.tahun_ajaran_id', $ta->id)->where('nilai.semester', $ta->semester_aktif)
                ->orderBy('mata_pelajaran.nama')
                ->get(['mata_pelajaran.nama as mapel', 'nilai.nilai_ujian_akhir', 'nilai.nilai_akhir', 'nilai.status'])
                ->map(fn ($r) => ['mapel' => $r->mapel, 'ujian' => $r->nilai_ujian_akhir !== null ? (float) $r->nilai_ujian_akhir : null, 'akhir' => $r->nilai_akhir !== null ? (float) $r->nilai_akhir : null, 'status' => $r->status])
                ->all();
        }

        return [
            'siswa' => ['id' => $s->id, 'nama' => $s->nama, 'nis' => (string) $s->nis, 'nisn' => (string) $s->nisn, 'agama' => (string) $s->agama, 'jenis_kelamin' => $s->jenis_kelamin, 'no_whatsapp' => $s->no_whatsapp, 'kelas' => $kelas, 'level' => $level],
            'maks' => max($maks, 1),
            'mapel' => array_map(fn ($m, $d) => ['nama' => $m, 'd' => (object) $d, 'j' => (object) ($jenjang[$m] ?? [])], array_keys($perMapel), $perMapel),
            'rata' => $rata,
            'eligible' => $elig,
            'prestasi' => $prestasi,
            'berjalan' => $berjalan,
            'semester_berjalan' => $ta ? ucfirst((string) $ta->semester_aktif).' '.$ta->nama : null,
        ];
    }
}
