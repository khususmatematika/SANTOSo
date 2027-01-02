<?php

namespace App\Services\Eligible;

use App\Models\AnggotaKelas;
use App\Models\EligiblePengaturan;
use App\Models\EligibleTidakIkut;
use App\Models\Guru;
use App\Models\KelasPilihan;
use App\Models\KelasReguler;
use App\Models\NilaiLama;
use App\Models\Pembelajaran;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Nilai semester lalu dan potensi eligible (port dari aplikasi "Leger Nilai").
 * Semester 1-5 dihitung sejak kelas X; semester berjalan ikut dihitung (X: 1, XI: 1-3, XII: 1-5).
 * Nilai hanya dari nilai_lama yang diimpor admin.
 */
class EligibleService
{
    public const SMT = ['X' => 1, 'XI' => 3, 'XII' => 5];

    public const TINGKAT = ['X' => '10', 'XI' => '11', 'XII' => '12'];

    public const IPA = ['Fisika', 'Kimia', 'Biologi'];

    public const IPS = ['Sosiologi', 'Ekonomi', 'Sejarah', 'Geografi'];

    public const NAMA_AGAMA = 'Pendidikan Agama dan Budi Pekerti';

    public const GAB_IPA = 'Ilmu Pengetahuan Alam';

    public const GAB_IPS = 'Ilmu Pengetahuan Sosial';

    private const ALIAS = ['Matematika (Umum)' => 'Matematika', 'Seni dan Budaya' => 'Seni Budaya'];

    private ?TahunAjaran $ta = null;

    // ---------------------------------------------------------------- util

    public function ta(): ?TahunAjaran
    {
        return $this->ta ??= TahunAjaran::aktif();
    }

    public static function levelDariTingkat(string|int $tingkat): ?string
    {
        return array_search((string) $tingkat, self::TINGKAT, true) ?: null;
    }

    public static function nk(?string $s): string
    {
        return ltrim(preg_replace('/\.0$/', '', trim((string) $s)), '0');
    }

    public static function isAgamaMapel(string $m): bool
    {
        return (bool) preg_match('/^\s*(pendidikan\s+|pend\.?\s*)?agama\b/i', $m);
    }

    /** Nama mapel disamakan dengan kolom leger (semua mapel agama = satu kolom). */
    public static function namaMapel(string $m): string
    {
        $m = trim($m);

        return self::isAgamaMapel($m) ? self::NAMA_AGAMA : (self::ALIAS[$m] ?? $m);
    }

    /** Kunci pencocokan akses: semua mapel agama dianggap sama. */
    public static function kunciMapel(string $m): string
    {
        return self::isAgamaMapel($m) ? 'Agama' : mb_strtolower(trim($m));
    }

    public static function agama(?string $v): string
    {
        $t = mb_strtolower(trim((string) $v));

        return match (true) {
            (bool) preg_match('/kath?olik/', $t) => 'Katolik',
            (bool) preg_match('/kristen|protestan/', $t) => 'Kristen',
            str_contains($t, 'islam') => 'Islam',
            str_contains($t, 'hindu') => 'Hindu',
            (bool) preg_match('/\bbudd?ha\b/', $t) => 'Buddha',
            (bool) preg_match('/kh?ong ?h?u/', $t) => 'Konghucu',
            default => '',
        };
    }

    private static function agamaAjar(string $mapel, string $kelas): string
    {
        return self::isAgamaMapel($mapel) ? (self::agama($mapel) ?: self::agama($kelas)) : '';
    }

    private static function tetap(string $m): bool
    {
        return (bool) preg_match('/^bahasa jawa$/i', trim($m));
    }

    private static function dalam(string $m, array $daftar): bool
    {
        foreach ($daftar as $d) {
            if (mb_strtolower($d) === mb_strtolower(trim($m))) {
                return true;
            }
        }

        return false;
    }

    private static function bandingNama(array $a, array $b): int
    {
        return strnatcasecmp($a['nama'], $b['nama']);
    }

    private static function bandingKelasNama(array $a, array $b): int
    {
        return strnatcasecmp((string) $a['kelas'], (string) $b['kelas']) ?: self::bandingNama($a, $b);
    }

    // ---------------------------------------------------------------- data siswa & nilai

    /** Siswa aktif per jenjang (kelas reguler pada tahun ajaran aktif). */
    public function siswaLevel(string $level): Collection
    {
        $ta = $this->ta();
        if (! $ta || ! isset(self::TINGKAT[$level])) {
            return collect();
        }

        $kelas = KelasReguler::where('tahun_ajaran_id', $ta->id)->where('tingkat', self::TINGKAT[$level])->pluck('nama_kelas', 'id');
        if ($kelas->isEmpty()) {
            return collect();
        }

        return AnggotaKelas::with('siswa')
            ->where('kelas_type', 'reguler')
            ->where('tahun_ajaran_id', $ta->id)
            ->whereIn('kelas_id', $kelas->keys())
            ->get()
            ->filter(fn ($a) => $a->siswa && $a->siswa->status === 'aktif')
            ->map(fn ($a) => [
                'id' => $a->siswa->id,
                'nis' => (string) $a->siswa->nis,
                'nisn' => (string) $a->siswa->nisn,
                'nama' => $a->siswa->nama,
                'agama' => (string) $a->siswa->agama,
                'kelas_id' => $a->kelas_id,
                'kelas' => $kelas[$a->kelas_id] ?? '-',
            ])
            ->values();
    }

    /**
     * Peta nilai: [siswa_id => ["Mapel|smt" => nilai]].
     * Hanya dari nilai_lama (diimpor admin). Nilai semester berjalan di Input Nilai sengaja tidak ikut:
     * itu untuk memantau proses belajar siswa, bukan untuk peringkat eligible.
     *
     * @param  array<int, int>  $ids
     * @return array<int, array<string, float>>
     */
    public function nilaiMap(array $ids): array
    {
        $out = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            foreach (NilaiLama::whereIn('siswa_id', $chunk)->get(['siswa_id', 'mapel', 'semester', 'nilai']) as $n) {
                $out[$n->siswa_id][$n->mapel.'|'.$n->semester] = (float) $n->nilai;
            }
        }

        return $out;
    }

    // ---------------------------------------------------------------- potensi eligible

    public function pengaturan(string $level): array
    {
        $p = EligiblePengaturan::where('level', $level)->first();

        return ['bobot' => $p?->bobot, 'kuota' => $p?->kuota, 'exclude' => $p?->exclude ?? []];
    }

    /** Peringkat kompetisi (1,2,2,4) dari nilai tertinggi; list sudah terurut. */
    private function beriPeringkat(array &$list, string $key): void
    {
        $rk = 0;
        foreach ($list as $i => &$r) {
            if ($i === 0 || abs($r[$key] - $list[$i - 1][$key]) > 1e-9) {
                $rk = $i + 1;
            }
            $r['_rk'] = $rk;
        }
    }

    public function hitung(string $level): array
    {
        $n = self::SMT[$level];
        $set = $this->pengaturan($level);
        $w = $set['bobot'];
        $bobotLama = null;
        if ($w && count($w) !== $n) {
            $bobotLama = $w;
            $w = null;
        }
        $kuota = $set['kuota'];
        $ex = array_values($set['exclude']);

        $siswa = $this->siswaLevel($level);
        $map = $this->nilaiMap($siswa->pluck('id')->all());
        $tdk = EligibleTidakIkut::with('oleh')->get()->keyBy('siswa_id');

        $mcount = [];
        $perSmt = array_fill(0, $n, 0);
        $rows = [];

        foreach ($siswa as $s) {
            $sum = array_fill(0, $n, 0.0);
            $cnt = array_fill(0, $n, 0);
            $seen = [];

            foreach ($map[$s['id']] ?? [] as $k => $v) {
                [$mapel, $smt] = explode('|', $k);
                $i = (int) $smt - 1;
                if ($i < 0 || $i >= $n) {
                    continue;
                }
                if (! isset($seen[$mapel])) {
                    $seen[$mapel] = 1;
                    $mcount[$mapel] = ($mcount[$mapel] ?? 0) + 1;
                }
                if (self::dalam($mapel, $ex) || self::tetap($mapel)) {
                    continue;
                }
                if ($i < 2 && self::dalam($mapel, array_merge(self::IPA, self::IPS))) {
                    continue; // mapel IPA/IPS terpisah hanya dihitung semester 3 ke atas
                }
                $sum[$i] += $v;
                $cnt[$i]++;
            }

            $sv = [];
            foreach ($sum as $i => $t) {
                $sv[$i] = $cnt[$i] ? $t / $cnt[$i] : null;
                if ($sv[$i] !== null) {
                    $perSmt[$i]++;
                }
            }

            $t = $tdk[$s['id']] ?? null;
            $rows[] = $s + [
                's' => $sv,
                'lengkap' => ! in_array(null, $sv, true),
                'ikut' => ! $t,
                'alasan' => $t?->alasan ?? '',
                'oleh' => $t?->oleh?->nama ?? '',
                'nilai' => null, 'rank' => null, 'rank_kelas' => null, 'potensi' => false,
            ];
        }

        $sw = $w ? array_sum($w) : 0;
        $selesai = [];
        if ($w) {
            foreach ($rows as &$r) {
                if ($r['lengkap']) {
                    $tot = 0;
                    foreach ($r['s'] as $i => $v) {
                        $tot += $v * $w[$i];
                    }
                    $r['nilai'] = $tot / $sw;
                }
            }
            unset($r);
        }

        $jml = 0;
        $cutoff = null;
        $N = 0;

        if ($w) {
            $done = array_values(array_filter($rows, fn ($r) => $r['lengkap'] && $r['ikut']));
            usort($done, fn ($a, $b) => ($b['nilai'] <=> $a['nilai']) ?: self::bandingNama($a, $b));
            $this->beriPeringkat($done, 'nilai');
            foreach ($done as &$r) {
                $r['rank'] = $r['_rk'];
                unset($r['_rk']);
            }
            unset($r);

            $grp = [];
            foreach ($done as $i => $r) {
                $grp[$r['kelas_id']][] = $i;
            }
            foreach ($grp as $idxs) {
                $sub = array_map(fn ($i) => $done[$i], $idxs);
                $this->beriPeringkat($sub, 'nilai');
                foreach ($idxs as $j => $i) {
                    $done[$i]['rank_kelas'] = $sub[$j]['_rk'];
                }
            }

            if ($kuota !== null) {
                $N = (int) floor(count($rows) * $kuota / 100);
                foreach ($done as &$r) {
                    if ($N > 0 && $r['rank'] <= $N) {
                        $r['potensi'] = true;
                        $jml++;
                        $cutoff = $cutoff === null ? $r['nilai'] : min($cutoff, $r['nilai']);
                    }
                }
                unset($r);
            }

            $sisa = array_values(array_filter($rows, fn ($r) => ! ($r['lengkap'] && $r['ikut'])));
            usort($sisa, fn ($a, $b) => self::bandingKelasNama($a, $b));
            $selesai = array_merge($done, $sisa);
            $lengkap = count($done);
        } else {
            usort($rows, fn ($a, $b) => self::bandingKelasNama($a, $b));
            $selesai = $rows;
            $lengkap = count(array_filter($rows, fn ($r) => $r['lengkap'] && $r['ikut']));
        }

        ksort($mcount, SORT_NATURAL | SORT_FLAG_CASE);
        $mapel = [];
        foreach ($mcount as $m => $j) {
            $mapel[] = ['nama' => (string) $m, 'jumlah' => $j, 'ikut' => ! self::dalam($m, $ex) && ! self::tetap($m), 'tetap' => self::tetap($m)];
        }

        return [
            'level' => $level, 'semester' => $n, 'bobot_lama' => $bobotLama, 'bobot' => $w, 'kuota' => $kuota, 'exclude' => $ex,
            'total' => count($rows), 'tidak_ikut' => count(array_filter($rows, fn ($r) => ! $r['ikut'])), 'lengkap' => $lengkap,
            'kuota_n' => $N, 'jml_potensi' => $jml, 'cutoff' => $cutoff, 'per_smt' => $perSmt, 'mapel' => $mapel, 'rows' => $selesai,
        ];
    }

    // ---------------------------------------------------------------- hak akses

    /**
     * Admin, kepala sekolah, BK: semua siswa. Guru: siswa yang diajar dan siswa kelas perwaliannya.
     * murid[siswa_id] = ['all' => bool (wali kelas: semua mapel), 'mapel' => [kunci => 1], 'pil' => [nama kelas pilihan]]
     */
    public function akses(User $u): array
    {
        if ($u->hasAnyRole(['admin', 'admin_kurikulum', 'kepala_sekolah', 'bk'])) {
            return ['ok' => true, 'semua' => true, 'levels' => array_keys(self::SMT), 'murid' => null, 'kelas' => []];
        }

        $guru = $u->hasRole('guru') ? Guru::where('user_id', $u->id)->first() : null;
        $ta = $this->ta();
        if (! $guru || ! $ta) {
            return ['ok' => false, 'semua' => false, 'levels' => [], 'murid' => [], 'kelas' => []];
        }

        $murid = [];
        $kelas = [];
        $levels = [];

        $pemb = Pembelajaran::with('mataPelajaran')->where('tahun_ajaran_id', $ta->id)->where('guru_id', $guru->id)->get();
        $regs = KelasReguler::where('tahun_ajaran_id', $ta->id)->get()->keyBy('id');
        $pils = KelasPilihan::where('tahun_ajaran_id', $ta->id)->get()->keyBy('id');

        foreach ($pemb as $p) {
            $k = $p->kelas_type === 'pilihan' ? ($pils[$p->kelas_id] ?? null) : ($regs[$p->kelas_id] ?? null);
            if (! $k || ! $p->mataPelajaran) {
                continue;
            }
            $lv = self::levelDariTingkat($k->tingkat);
            if (! $lv) {
                continue;
            }
            $levels[$lv] = 1;
            $kelas[$p->kelas_type.':'.$k->id] = ['kunci' => $p->kelas_type.':'.$k->id, 'nama' => $k->nama_kelas, 'level' => $lv, 'tipe' => $p->kelas_type];

            $mapel = $p->mataPelajaran->nama;
            $ag = self::agamaAjar($mapel, $k->nama_kelas);
            $daftar = $this->muridKelas($p->kelas_type, $k->id);
            if ($ag !== '') {
                $adaAgama = $daftar->contains(fn ($s) => self::agama($s['agama']) !== '');
                if ($p->kelas_type === 'reguler' && $adaAgama) {
                    $daftar = $daftar->filter(fn ($s) => self::agama($s['agama']) === $ag);
                }
            }
            foreach ($daftar as $s) {
                $e = &$murid[$s['id']];
                $e ??= ['all' => false, 'mapel' => [], 'pil' => []];
                $e['mapel'][self::kunciMapel($mapel)] = 1;
                if ($p->kelas_type === 'pilihan' && ! in_array($k->nama_kelas, $e['pil'], true)) {
                    $e['pil'][] = $k->nama_kelas;
                }
                unset($e);
            }
        }

        foreach ($regs->where('wali_kelas_id', $guru->id) as $k) {
            $lv = self::levelDariTingkat($k->tingkat);
            if (! $lv) {
                continue;
            }
            $levels[$lv] = 1;
            $kelas['reguler:'.$k->id] = ['kunci' => 'reguler:'.$k->id, 'nama' => $k->nama_kelas, 'level' => $lv, 'tipe' => 'reguler', 'wali' => true];
            foreach ($this->muridKelas('reguler', $k->id) as $s) {
                $e = &$murid[$s['id']];
                $e ??= ['all' => false, 'mapel' => [], 'pil' => []];
                $e['all'] = true;
                unset($e);
            }
        }

        $urut = array_values(array_filter(array_keys(self::SMT), fn ($l) => isset($levels[$l])));

        return ['ok' => (bool) $urut, 'semua' => false, 'levels' => $urut, 'murid' => $murid, 'kelas' => array_values($kelas)];
    }

    private array $cacheAnggota = [];

    /** Anggota aktif sebuah kelas: [{id, nis, nisn, nama, agama}] */
    private function muridKelas(string $tipe, int $kelasId): Collection
    {
        $key = $tipe.':'.$kelasId;
        if (isset($this->cacheAnggota[$key])) {
            return $this->cacheAnggota[$key];
        }

        $ta = $this->ta();

        return $this->cacheAnggota[$key] = AnggotaKelas::with('siswa')
            ->where('kelas_type', $tipe)->where('kelas_id', $kelasId)->where('tahun_ajaran_id', $ta?->id)
            ->get()
            ->filter(fn ($a) => $a->siswa && $a->siswa->status === 'aktif')
            ->map(fn ($a) => ['id' => $a->siswa->id, 'nis' => (string) $a->siswa->nis, 'nisn' => (string) $a->siswa->nisn, 'nama' => $a->siswa->nama, 'agama' => (string) $a->siswa->agama])
            ->values();
    }

    /** Pilihan kelas untuk filter (reguler dan pilihan pada jenjang tertentu) sesuai hak akses. */
    public function pilihanKelas(User $u, string $level): array
    {
        $ta = $this->ta();
        if (! $ta) {
            return [];
        }
        $akses = $this->akses($u);
        $milik = $akses['semua'] ? null : collect($akses['kelas'])->pluck('kunci')->all();

        $out = [];
        foreach (KelasReguler::where('tahun_ajaran_id', $ta->id)->where('tingkat', self::TINGKAT[$level])->orderBy('nama_kelas')->get() as $k) {
            if ($milik === null || in_array('reguler:'.$k->id, $milik, true)) {
                $out[] = ['kunci' => 'reguler:'.$k->id, 'nama' => $k->nama_kelas, 'tipe' => 'reguler'];
            }
        }
        foreach (KelasPilihan::where('tahun_ajaran_id', $ta->id)->where('tingkat', self::TINGKAT[$level])->orderBy('nama_kelas')->get() as $k) {
            if ($milik === null || in_array('pilihan:'.$k->id, $milik, true)) {
                $out[] = ['kunci' => 'pilihan:'.$k->id, 'nama' => $k->nama_kelas, 'tipe' => 'pilihan'];
            }
        }

        return $out;
    }

    // ---------------------------------------------------------------- nilai semester lalu

    public function semesterLalu(User $u, string $level, ?string $kelasKunci): array
    {
        $akses = $this->akses($u);
        abort_unless($akses['ok'] && in_array($level, $akses['levels'], true), 403, 'Anda tidak memiliki akses ke jenjang ini.');

        $mx = self::SMT[$level];
        $pool = $this->siswaLevel($level)->all();
        $pmx = null;

        if ($kelasKunci) {
            [$tipe, $kid] = array_pad(explode(':', $kelasKunci, 2), 2, null);
            $kid = (int) $kid;
            abort_unless(in_array($tipe, ['reguler', 'pilihan'], true) && $kid > 0, 422);
            abort_unless(collect($this->pilihanKelas($u, $level))->contains('kunci', $kelasKunci), 403, 'Kelas tidak dapat diakses.');

            if ($tipe === 'reguler') {
                $pool = array_values(array_filter($pool, fn ($s) => $s['kelas_id'] === $kid));
            } else {
                // Kelas pilihan: anggota kelas itu, hanya mapel kelas itu.
                $guruId = $akses['semua'] ? null : Guru::where('user_id', $u->id)->value('id');
                $pmx = Pembelajaran::with('mataPelajaran')
                    ->where('tahun_ajaran_id', $this->ta()->id)->where('kelas_type', 'pilihan')->where('kelas_id', $kid)
                    ->when($guruId, fn ($q) => $q->where('guru_id', $guruId))
                    ->get()->mapWithKeys(fn ($p) => [self::kunciMapel($p->mataPelajaran->nama) => 1])->all();
                $anggota = $this->muridKelas('pilihan', $kid)->pluck('id')->flip();
                $pool = array_values(array_filter($pool, fn ($s) => isset($anggota[$s['id']])));
            }
        }

        $map = $this->nilaiMap(array_column($pool, 'id'));

        $lihatAgama = $u->bisaKurikulum();
        if (! $lihatAgama && $u->hasRole('guru')) {
            $guruId = Guru::where('user_id', $u->id)->value('id');
            $lihatAgama = Pembelajaran::with('mataPelajaran')->where('tahun_ajaran_id', $this->ta()->id)->where('guru_id', $guruId)->get()
                ->contains(fn ($p) => $p->mataPelajaran && self::isAgamaMapel($p->mataPelajaran->nama));
        }

        $mapel = [];
        $rows = [];
        foreach ($pool as $s) {
            $e = $akses['semua'] ? ['all' => true, 'mapel' => []] : ($akses['murid'][$s['id']] ?? null);
            if (! $e) {
                continue;
            }

            $allow = $e['all'] ? null : $e['mapel'];
            if ($pmx !== null) {
                $allow = $e['all'] ? $pmx : array_intersect_key($pmx, $e['mapel']);
            }

            $d = [];
            foreach ($map[$s['id']] ?? [] as $k => $v) {
                [$m, $smt] = explode('|', $k);
                if ((int) $smt > $mx) {
                    continue;
                }
                if ($allow !== null && ! isset($allow[self::kunciMapel($m)])) {
                    continue;
                }
                $d[$k] = $v;
                $mapel[$m] = 1;
            }

            $rows[] = ['id' => $s['id'], 'nis' => $s['nis'], 'nisn' => $s['nisn'], 'nama' => $s['nama'], 'kelas' => $s['kelas'], 'agama' => $lihatAgama ? $s['agama'] : '', 'd' => $d];
        }

        $mapel = array_keys($mapel);
        usort($mapel, fn ($a, $b) => strnatcasecmp($a, $b));
        usort($rows, $pmx !== null ? fn ($a, $b) => self::bandingNama($a, $b) : fn ($a, $b) => self::bandingKelasNama($a, $b));

        return ['level' => $level, 'max' => $mx, 'mapel' => $mapel, 'rows' => $rows, 'lihat_agama' => $lihatAgama];
    }

    /** Potensi eligible yang boleh dilihat pengguna (guru: hanya siswa yang diajar / perwalian). */
    public function eligibleUntuk(User $u, string $level): array
    {
        $akses = $this->akses($u);
        abort_unless($akses['ok'] && in_array($level, $akses['levels'], true), 403, 'Anda tidak memiliki akses ke jenjang ini.');

        $c = $this->hitung($level);
        if (! $akses['semua']) {
            $c['rows'] = array_values(array_filter($c['rows'], fn ($r) => isset($akses['murid'][$r['id']])));
        }
        $c['rows'] = array_map(function ($r) {
            $r['s'] = array_map(fn ($v) => $v === null ? null : round($v, 2), $r['s']);
            $r['nilai'] = $r['nilai'] === null ? null : round($r['nilai'], 2);

            return $r;
        }, $c['rows']);
        $c['cutoff'] = $c['cutoff'] === null ? null : round($c['cutoff'], 2);
        $c['scope'] = $akses['semua'] ? 'semua' : 'kelas';
        $c['kelas_saya'] = $akses['semua'] ? [] : collect($akses['kelas'])->where('level', $level)->map(fn ($k) => ['nama' => $k['nama'], 'wali' => (bool) ($k['wali'] ?? false)])->sortBy('nama')->values()->all();

        return $c;
    }

    // ---------------------------------------------------------------- mapel gabungan (kelas X)

    public function pasanganGabungan(User $u): array
    {
        $ta = $this->ta();
        if (! $ta) {
            return [];
        }
        $x = KelasReguler::where('tahun_ajaran_id', $ta->id)->where('tingkat', '10')->orderBy('nama_kelas')->pluck('nama_kelas', 'id');

        // Admin / kepala sekolah: semua kelas X, nilai IPA dan IPS.
        if ($u->hasAnyRole(['admin', 'admin_kurikulum', 'kepala_sekolah'])) {
            $semua = [];
            foreach ($x as $id => $nama) {
                $semua[] = ['mapel' => self::IPA[0], 'kelas_id' => $id, 'kelas' => $nama];
                $semua[] = ['mapel' => self::IPS[0], 'kelas_id' => $id, 'kelas' => $nama];
            }

            return $semua;
        }

        // Guru: hanya kelas X yang ia ajar; IPA bila mengampu Fisika/Kimia/Biologi, IPS bila Sosiologi/Ekonomi/Sejarah/Geografi.
        $guru = Guru::where('user_id', $u->id)->first();
        if (! $guru) {
            return [];
        }

        return Pembelajaran::with('mataPelajaran')->where('tahun_ajaran_id', $ta->id)->where('kelas_type', 'reguler')
            ->where('guru_id', $guru->id)->whereIn('kelas_id', $x->keys())->get()
            ->filter(fn ($p) => $p->mataPelajaran && self::dalam($p->mataPelajaran->nama, array_merge(self::IPA, self::IPS)))
            ->map(fn ($p) => ['mapel' => $p->mataPelajaran->nama, 'kelas_id' => $p->kelas_id, 'kelas' => $x[$p->kelas_id]])
            ->values()->all();
    }

    public function dataGabungan(User $u, ?int $kelasId, string $semester): array
    {
        $ta = $this->ta();
        $pasangan = $this->pasanganGabungan($u);
        $ipa = $ips = false;
        foreach ($pasangan as $p) {
            $ipa = $ipa || self::dalam($p['mapel'], self::IPA);
            $ips = $ips || self::dalam($p['mapel'], self::IPS);
        }
        $namaKelas = collect($pasangan)->pluck('kelas', 'kelas_id');
        if ($kelasId === null) {
            $kelasIds = $namaKelas->keys()->all();
        } else {
            abort_unless($namaKelas->has($kelasId), 403, 'Anda tidak mengampu IPA/IPS di kelas ini.');
            $kelasIds = [$kelasId];
        }

        $siswa = collect($kelasIds)->flatMap(fn ($kid) => $this->muridKelas('reguler', $kid)->map(fn ($m) => $m + ['kelas' => $namaKelas[$kid]]))
            ->sort(fn ($a, $b) => strnatcasecmp($a['kelas'], $b['kelas']) ?: strnatcasecmp($a['nama'], $b['nama']))->values();
        $ids = $siswa->pluck('id')->all();

        $pemb = Pembelajaran::with('mataPelajaran')->where('tahun_ajaran_id', $ta->id)->where('kelas_type', 'reguler')
            ->whereIn('kelas_id', $kelasIds)->where('semester', $semester)->get()
            ->filter(fn ($p) => $p->mataPelajaran && self::dalam($p->mataPelajaran->nama, array_merge(self::IPA, self::IPS)));
        $pidMapel = $pemb->mapWithKeys(fn ($p) => [$p->id => mb_strtolower($p->mataPelajaran->nama)]);

        $akhir = [];
        foreach (DB::table('nilai')->whereIn('pembelajaran_id', $pidMapel->keys())->whereIn('siswa_id', $ids)->whereNotNull('nilai_akhir')->get(['siswa_id', 'pembelajaran_id', 'nilai_akhir']) as $r) {
            $akhir[$r->siswa_id][$pidMapel[$r->pembelajaran_id]] = (float) $r->nilai_akhir;
        }

        // TP tertinggi per siswa dan mapel; seri: urutan TP terkecil.
        $tp = [];
        $q = DB::table('nilai_tp')
            ->join('tujuan_pembelajaran', 'tujuan_pembelajaran.id', '=', 'nilai_tp.tujuan_pembelajaran_id')
            ->whereIn('nilai_tp.pembelajaran_id', $pidMapel->keys())->whereIn('nilai_tp.siswa_id', $ids)->whereNotNull('nilai_tp.nilai')
            ->get(['nilai_tp.siswa_id', 'nilai_tp.pembelajaran_id', 'nilai_tp.nilai', 'tujuan_pembelajaran.deskripsi', 'tujuan_pembelajaran.urutan', 'tujuan_pembelajaran.id as tid']);
        foreach ($q as $r) {
            $m = $pidMapel[$r->pembelajaran_id];
            $cur = $tp[$r->siswa_id][$m] ?? null;
            if (! $cur || $r->nilai > $cur['n'] || ($r->nilai == $cur['n'] && ($r->urutan ?? PHP_INT_MAX) < $cur['u'])) {
                $tp[$r->siswa_id][$m] = ['n' => (float) $r->nilai, 'u' => $r->urutan ?? PHP_INT_MAX, 't' => trim(preg_replace('/[.\s]+$/', '', (string) $r->deskripsi))];
            }
        }

        $grup = function (int $sid, array $names) use ($akhir, $tp) {
            $nilai = [];
            $tps = [];
            $kurang = [];
            foreach ($names as $m) {
                $k = mb_strtolower($m);
                $a = $akhir[$sid][$k] ?? null;
                $t = $tp[$sid][$k]['t'] ?? '';
                if ($a === null || $t === '') {
                    $kurang[] = $m;
                    continue;
                }
                $nilai[$m] = $a;
                $tps[] = $t;
            }
            if ($kurang) {
                return ['n' => null, 'd' => '', 'det' => '', 'kurang' => $kurang];
            }
            $ak = (int) round(array_sum($nilai) / count($nilai));
            $det = implode(', ', array_map(fn ($m, $v) => $m.' '.rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.'), array_keys($nilai), $nilai));

            return ['n' => $ak, 'd' => $this->deskripsiGabungan($ak, $tps), 'det' => $det, 'kurang' => []];
        };

        $rows = $siswa->map(fn ($s) => [
            'id' => $s['id'], 'nama' => $s['nama'], 'nis' => $s['nis'], 'kelas' => $s['kelas'],
            'ipa' => $ipa ? $grup($s['id'], self::IPA) : null,
            'ips' => $ips ? $grup($s['id'], self::IPS) : null,
        ])->all();

        // Nilai akhir tiap mapel sebelum digabung (untuk tab "Nilai per mapel").
        $mapelMentah = array_merge($ipa ? self::IPA : [], $ips ? self::IPS : []);
        $terisi = array_fill_keys($mapelMentah, 0);
        $mentah = $siswa->map(function ($s) use ($mapelMentah, $akhir, &$terisi) {
            $v = [];
            foreach ($mapelMentah as $m) {
                $v[$m] = $akhir[$s['id']][mb_strtolower($m)] ?? null;
                if ($v[$m] !== null) {
                    $terisi[$m]++;
                }
            }

            return ['id' => $s['id'], 'nama' => $s['nama'], 'nis' => $s['nis'], 'kelas' => $s['kelas'], 'v' => $v];
        })->all();

        return ['ipa' => $ipa, 'ips' => $ips, 'rows' => $rows, 'mapel_mentah' => $mapelMentah, 'mentah' => $mentah, 'terisi' => $terisi];
    }

    private static function predikat(float $n): string
    {
        return $n >= 90 ? 'sangat baik' : ($n >= 80 ? 'baik' : ($n >= 70 ? 'cukup' : 'kurang baik'));
    }

    private static function gabung(array $a): string
    {
        $c = count($a);

        return $c < 2 ? ($a[0] ?? '') : ($c === 2 ? $a[0].' dan '.$a[1] : implode(', ', array_slice($a, 0, -1)).', dan '.$a[$c - 1]);
    }

    private static function pendekkan(string $x): string
    {
        $cl = preg_split('/,\s*|\s+(?=serta\b|dan\b|yang\b|dengan\b|untuk\b|melalui\b|sehingga\b)/i', $x, -1, PREG_SPLIT_NO_EMPTY);
        $r = count($cl) > 1 ? implode(', ', array_slice($cl, 0, -1)) : preg_replace('/\b(secara|sangat|berbagai|tersebut|yang|dalam kehidupan sehari-hari|di sekitar)\s+/i', '', $x);
        if ($r === $x) {
            $w = explode(' ', $x);
            $r = count($w) > 1 ? implode(' ', array_slice($w, 0, -1)) : mb_substr($x, 0, -1);
        }
        $r = preg_replace('/[\s,;]+$/u', '', $r);

        return preg_replace('/\s+(serta|dan|yang|dengan|untuk|di|pada|ke|dari|melalui|atau)$/iu', '', $r);
    }

    /** Deskripsi gabungan semua mapel; bila lebih dari 300 karakter, TP terpanjang dipendekkan sampai muat. */
    public function deskripsiGabungan(float $akhir, array $tps): string
    {
        $t = array_map(fn ($x) => trim(preg_replace('/[.,;\s]+$/u', '', preg_replace('/\s+/u', ' ', (string) $x))), $tps);
        $mk = function () use (&$t, $akhir) {
            return 'Mencapai kompetensi dengan '.self::predikat($akhir).' dalam hal '.self::gabung($t).'.';
        };
        $d = $mk();

        $guard = 0;
        while (mb_strlen($d) > 300 && collect($t)->contains(fn ($x) => mb_strlen($x) > 1) && $guard++ < 200) {
            $i = 0;
            foreach ($t as $j => $x) {
                if (mb_strlen($x) > mb_strlen($t[$i])) {
                    $i = $j;
                }
            }
            $t[$i] = self::pendekkan($t[$i]);
            $d = $mk();
        }

        return $d;
    }
}
