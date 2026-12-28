<?php

declare(strict_types=1);

namespace App\BankSoal\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyelaraskan data akademik SANTOSO ke tabel Bank Soal (bs_*):
 *  tahun_ajarans -> bs_academic_years, bs_semesters (ganjil/genap)
 *  mata_pelajaran -> bs_subjects, pembelajaran -> bs_teaching_assignments dan bs_grade_level_subject.
 * Satu arah (SANTOSO -> Bank Soal). Aman dijalankan berulang.
 */
final class SantosoSync
{
    private const CACHE_KEY = 'bs.sinkron.terakhir';

    private const TINGKAT = ['10' => 'X', '11' => 'XI', '12' => 'XII'];

    /**
     * Selaraskan otomatis: hanya bila data akademik SANTOSO berubah sejak sinkron terakhir
     * (dicek lewat sidik jari ringan: jumlah, id/updated_at terbaru, dan jumlah relasi).
     */
    public static function otomatis(): void
    {
        $sidik = self::sidikJari();

        if (Cache::get(self::CACHE_KEY) === $sidik) {
            return;
        }

        self::run();
        Cache::forever(self::CACHE_KEY, $sidik);
    }

    private static function sidikJari(): string
    {
        $bagian = [];

        foreach (['tahun_ajarans', 'mata_pelajaran', 'pembelajaran'] as $tabel) {
            $q = DB::table($tabel);
            $baris = [$tabel, $q->count(), $q->max('id')];

            if (Schema::hasColumn($tabel, 'updated_at')) {
                $baris[] = $q->max('updated_at');
            }

            if ($tabel === 'tahun_ajarans') {
                $baris[] = DB::table($tabel)->where('status', 'aktif')->value('id');
                $baris[] = DB::table($tabel)->where('status', 'aktif')->value('semester_aktif');
            }

            if ($tabel === 'pembelajaran') {
                $baris[] = DB::table($tabel)->sum('guru_id');
                $baris[] = DB::table($tabel)->sum('mata_pelajaran_id');
                $baris[] = DB::table($tabel)->sum('kelas_id');
            }

            $bagian[] = implode('|', array_map(static fn ($v) => (string) $v, $baris));
        }

        return md5(implode('#', $bagian));
    }

    /** @return array<string, int> */
    public static function run(): array
    {
        $now = now();
        $hasil = ['tahun' => 0, 'semester' => 0, 'mapel' => 0, 'penugasan' => 0];

        DB::transaction(function () use ($now, &$hasil): void {
            self::tingkat($now);
            $tahunMap = self::tahun($now, $hasil);
            $semMap = self::semester($now, $tahunMap, $hasil);
            $subjMap = self::mapel($now, $hasil);
            self::penugasan($now, $semMap, $subjMap, $hasil);
        });

        Cache::put(self::CACHE_KEY, $now->toIso8601String(), $now->copy()->addMinutes(5));

        return $hasil;
    }

    private static function tingkat(Carbon $now): void
    {
        foreach ([['X', 'Fase E', 'Fase E', 1], ['XI', 'Fase F', 'Fase F+', 2], ['XII', 'Fase F', 'Fase F+', 3]] as [$nama, $fase, $pilihan, $urut]) {
            $ada = DB::table('bs_grade_levels')->where('name', $nama)->exists();
            if (! $ada) {
                DB::table('bs_grade_levels')->insert([
                    'name' => $nama, 'phase' => $fase, 'phase_elective' => $pilihan, 'sort_order' => $urut,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    /** @return array<int, int> id tahun_ajarans => id bs_academic_years */
    private static function tahun(Carbon $now, array &$hasil): array
    {
        $map = [];

        foreach (DB::table('tahun_ajarans')->orderBy('id')->get() as $ta) {
            $nilai = [
                'name' => $ta->nama,
                'starts_on' => $ta->tanggal_mulai,
                'ends_on' => $ta->tanggal_selesai,
                'is_active' => $ta->status === 'aktif',
                'updated_at' => $now,
            ];
            $id = DB::table('bs_academic_years')->where('santoso_id', $ta->id)->value('id')
                ?? DB::table('bs_academic_years')->where('name', $ta->nama)->value('id');

            if ($id === null) {
                $id = DB::table('bs_academic_years')->insertGetId($nilai + ['santoso_id' => $ta->id, 'created_at' => $now]);
            } else {
                DB::table('bs_academic_years')->where('id', $id)->update($nilai + ['santoso_id' => $ta->id]);
            }

            $map[(int) $ta->id] = (int) $id;
            $hasil['tahun']++;
        }

        return $map;
    }

    /** @return array<string, int> "tahunId|term" => id bs_semesters */
    private static function semester(Carbon $now, array $tahunMap, array &$hasil): array
    {
        $map = [];

        foreach (DB::table('tahun_ajarans')->get() as $ta) {
            $ayId = $tahunMap[(int) $ta->id];
            $mulai = Carbon::parse($ta->tanggal_mulai);
            $akhir = Carbon::parse($ta->tanggal_selesai);
            $tengah = $mulai->copy()->addDays((int) floor($mulai->diffInDays($akhir) / 2));

            foreach (['ganjil' => [$mulai, $tengah], 'genap' => [$tengah->copy()->addDay(), $akhir]] as $term => [$dari, $sampai]) {
                $status = match (true) {
                    $ta->status === 'arsip' => 'arsip',
                    $ta->status !== 'aktif' => 'rencana',
                    $term === $ta->semester_aktif => 'aktif',
                    $term === 'ganjil' => 'arsip',
                    default => 'rencana',
                };

                $id = DB::table('bs_semesters')->where('academic_year_id', $ayId)->where('term', $term)->value('id');
                $nilai = ['starts_on' => $dari->toDateString(), 'ends_on' => $sampai->toDateString(), 'status' => $status, 'updated_at' => $now];

                if ($id === null) {
                    $id = DB::table('bs_semesters')->insertGetId($nilai + ['academic_year_id' => $ayId, 'term' => $term, 'created_at' => $now]);
                } else {
                    DB::table('bs_semesters')->where('id', $id)->update($nilai);
                }

                $map[$ta->id.'|'.$term] = (int) $id;
                $hasil['semester']++;
            }
        }

        return $map;
    }

    /** @return array<int, int> id mata_pelajaran => id bs_subjects */
    private static function mapel(Carbon $now, array &$hasil): array
    {
        $map = [];

        // Mapel yang hanya diajarkan di kelas pilihan dianggap mapel pilihan.
        $pilihan = DB::table('pembelajaran')
            ->select('mata_pelajaran_id', DB::raw("sum(kelas_type = 'reguler') as reguler"), DB::raw("sum(kelas_type = 'pilihan') as pil"))
            ->groupBy('mata_pelajaran_id')->get()
            ->mapWithKeys(fn ($r) => [(int) $r->mata_pelajaran_id => ((int) $r->reguler === 0 && (int) $r->pil > 0)]);

        foreach (DB::table('mata_pelajaran')->orderBy('id')->get() as $mp) {
            $kode = mb_substr(trim((string) ($mp->nama_singkat ?: 'MP'.$mp->id)), 0, 20);
            $id = DB::table('bs_subjects')->where('santoso_id', $mp->id)->value('id');

            if ($id === null) {
                // kode harus unik: tambahkan id bila bentrok
                if (DB::table('bs_subjects')->where('code', $kode)->exists()) {
                    $kode = mb_substr($kode, 0, 16).'-'.$mp->id;
                }
                $id = DB::table('bs_subjects')->insertGetId([
                    'santoso_id' => $mp->id, 'code' => $kode, 'name' => $mp->nama,
                    'category' => ($pilihan[(int) $mp->id] ?? false) ? 'pilihan' : 'umum',
                    'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            } else {
                DB::table('bs_subjects')->where('id', $id)->update([
                    'name' => $mp->nama, 'category' => ($pilihan[(int) $mp->id] ?? false) ? 'pilihan' : 'umum', 'updated_at' => $now,
                ]);
            }

            $map[(int) $mp->id] = (int) $id;
            $hasil['mapel']++;
        }

        return $map;
    }

    private static function penugasan(Carbon $now, array $semMap, array $subjMap, array &$hasil): void
    {
        $grade = DB::table('bs_grade_levels')->pluck('id', 'name');

        // tingkat tiap kelas
        $tingkatReguler = DB::table('kelas_reguler')->pluck('tingkat', 'id');
        $tingkatPilihan = DB::table('kelas_pilihan')->pluck('tingkat', 'id');
        $guruUser = DB::table('guru')->pluck('user_id', 'id');

        $adaKunci = [];
        $link = [];

        foreach (DB::table('pembelajaran')->get() as $p) {
            $tingkat = $p->kelas_type === 'pilihan' ? ($tingkatPilihan[$p->kelas_id] ?? null) : ($tingkatReguler[$p->kelas_id] ?? null);
            $level = self::TINGKAT[(string) $tingkat] ?? null;
            $semId = $semMap[$p->tahun_ajaran_id.'|'.$p->semester] ?? null;
            $subjId = $subjMap[(int) $p->mata_pelajaran_id] ?? null;
            $userId = $guruUser[$p->guru_id] ?? null;

            if ($level === null || $semId === null || $subjId === null || $userId === null) {
                continue;
            }

            $gradeId = (int) $grade[$level];
            $kunci = $semId.'|'.$userId.'|'.$subjId.'|'.$gradeId;
            $adaKunci[$kunci] = [$semId, $userId, $subjId, $gradeId];
            $link[$subjId.'|'.$gradeId] = [$subjId, $gradeId];
        }

        $sudah = [];
        foreach (DB::table('bs_teaching_assignments')->get() as $a) {
            $sudah[$a->semester_id.'|'.$a->teacher_id.'|'.$a->subject_id.'|'.$a->grade_level_id] = (int) $a->id;
        }

        $baru = [];
        foreach ($adaKunci as $kunci => [$semId, $userId, $subjId, $gradeId]) {
            if (! isset($sudah[$kunci])) {
                $baru[] = ['semester_id' => $semId, 'teacher_id' => $userId, 'subject_id' => $subjId, 'grade_level_id' => $gradeId, 'created_at' => $now, 'updated_at' => $now];
            }
            $hasil['penugasan']++;
        }
        foreach (array_chunk($baru, 500) as $potong) {
            DB::table('bs_teaching_assignments')->insert($potong);
        }

        // Hapus penugasan yang tidak ada lagi di SANTOSO, hanya pada semester yang disinkronkan.
        $hapus = array_values(array_diff_key($sudah, $adaKunci));
        foreach (array_chunk($hapus, 500) as $potong) {
            DB::table('bs_teaching_assignments')->whereIn('id', $potong)->delete();
        }

        // Tautan mapel-tingkat
        $ada = [];
        foreach (DB::table('bs_grade_level_subject')->get() as $l) {
            $ada[$l->subject_id.'|'.$l->grade_level_id] = true;
        }
        $tambah = [];
        foreach ($link as $k => [$s, $g]) {
            if (! isset($ada[$k])) {
                $tambah[] = ['subject_id' => $s, 'grade_level_id' => $g];
            }
        }
        foreach (array_chunk($tambah, 500) as $potong) {
            DB::table('bs_grade_level_subject')->insert($potong);
        }
    }
}
