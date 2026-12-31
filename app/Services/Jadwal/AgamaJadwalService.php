<?php

namespace App\Services\Jadwal;

use App\Models\AnggotaKelas;
use App\Models\JenisRombel;
use App\Models\KelasPilihan;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;
use App\Models\JadwalPelajaran;
use App\Models\KelasReguler;
use App\Models\MataPelajaran;
use App\Models\Pembelajaran;
use App\Models\TahunAjaran;
use App\Services\Eligible\EligibleService;
use Illuminate\Support\Collection;

/**
 * Jadwal Pendidikan Agama berjalan bersamaan: pada jam agama sebuah kelas (mis. Islam),
 * siswa beragama lain di kelas itu belajar agamanya sendiri pada jam yang sama.
 * Kristen dan Katolik belajar bersama (satu sesi, dapat lintas kelas pada jam yang sama).
 */
class AgamaJadwalService
{
    /** Agama yang belum punya guru sendiri ikut sesi agama ini. */
    private const IKUT = [];

    /** Katolik belajar bersama Kristen (satu guru, satu sesi). */
    public static function kelompok(string $agama): string
    {
        return $agama === 'Katolik' ? 'Kristen' : $agama;
    }

    /** Agama non-Islam: satu guru boleh mengajar beberapa kelas pada jam yang sama (kelas gabungan). */
    public static function agamaMapel(?string $nama): string
    {
        if (! $nama || (! EligibleService::isAgamaMapel($nama) && ! preg_match('/^\s*pabp\b/i', $nama))) {
            return '';
        }

        return self::kelompok(EligibleService::agama($nama) ?: 'Islam');
    }

    public static function gabunganBolehSama(?string $nama): bool
    {
        $a = self::agamaMapel($nama);

        return $a !== '' && $a !== 'Islam';
    }

    /** @return array{dibuat:int, sudah:int, pembelajaran_baru:int, info:array<int,string>, peringatan:array<int,string>} */
    public function sinkron(?TahunAjaran $ta = null): array
    {
        $ta ??= TahunAjaran::aktif();
        $hasil = ['dibuat' => 0, 'sudah' => 0, 'pembelajaran_baru' => 0, 'info' => [], 'peringatan' => []];

        if (! $ta) {
            $hasil['peringatan'][] = 'Tidak ada tahun ajaran aktif.';

            return $hasil;
        }

        $semester = $ta->semester_aktif;
        $jadwalService = app(JadwalService::class);

        $semua = JadwalPelajaran::with(['pembelajaran.mataPelajaran'])
            ->where('tahun_ajaran_id', $ta->id)->where('semester', $semester)
            ->whereHas('pembelajaran', fn ($q) => $q->where('kelas_type', 'reguler'))
            ->get()
            ->filter(fn ($j) => self::agamaMapel($j->pembelajaran?->mataPelajaran?->nama) !== '');

        // Agama siswa tiap kelas reguler
        $agamaKelas = [];
        AnggotaKelas::with('siswa:id,agama')->where('tahun_ajaran_id', $ta->id)->where('kelas_type', 'reguler')->get()
            ->each(function ($a) use (&$agamaKelas) {
                $ag = self::kelompok(EligibleService::agama($a->siswa?->agama) ?: 'Islam');
                $agamaKelas[$a->kelas_id][$ag] = ($agamaKelas[$a->kelas_id][$ag] ?? 0) + 1;
            });

        $namaKelas = KelasReguler::where('tahun_ajaran_id', $ta->id)->pluck('nama_kelas', 'id');
        $semuaMapelAgama = MataPelajaran::all()->filter(fn ($m) => self::agamaMapel($m->nama) !== '');
        $pembAgama = Pembelajaran::with('mataPelajaran')->where('tahun_ajaran_id', $ta->id)->where('semester', $semester)->get()
            ->filter(fn ($p) => self::agamaMapel($p->mataPelajaran?->nama) !== '');

        $dilaporkan = [];

        $seedIslam = $semua->filter(fn ($j) => self::agamaMapel($j->pembelajaran->mataPelajaran->nama) === 'Islam')->sortBy(['hari', 'jam_mulai']);

        foreach ($seedIslam as $seed) {
            $kelasId = (int) $seed->pembelajaran->kelas_id;
            $lain = array_keys($agamaKelas[$kelasId] ?? []);

            foreach ($lain as $ag) {
                // Islam = jam utama kelas; Kristen/Katolik ditangani sebagai kelompok lintas kelas (di bawah).
                if (in_array($ag, ['Islam', 'Kristen'], true)) {
                    continue;
                }

                $pemb = $this->pembelajaranUntuk($ta, $semester, $kelasId, $ag, $pembAgama, $semuaMapelAgama, $hasil);

                if (! $pemb) {
                    $kunci = $kelasId.'|'.$ag;
                    if (! isset($dilaporkan[$kunci])) {
                        $dilaporkan[$kunci] = true;
                        $hasil['peringatan'][] = ($namaKelas[$kelasId] ?? 'Kelas').': ada '.$agamaKelas[$kelasId][$ag].' siswa beragama '.$ag.', tetapi belum ada mapel/guru Pendidikan Agama '.$ag.'. Tambahkan di Data Mapel dan Pembelajaran.';
                    }

                    continue;
                }

                $mulai = substr($seed->jam_mulai, 0, 5);
                $selesai = substr($seed->jam_selesai, 0, 5);

                $ada = JadwalPelajaran::where('pembelajaran_id', $pemb->id)->where('semester', $semester)
                    ->where('hari', $seed->hari)->where('jam_mulai', '<', $selesai.':00')->where('jam_selesai', '>', $mulai.':00')->exists();

                if ($ada) {
                    $hasil['sudah']++;

                    continue;
                }

                $bentrok = $jadwalService->cekBentrok($pemb, (int) $seed->hari, $mulai, $selesai);

                if ($bentrok) {
                    $hasil['peringatan'][] = ($namaKelas[$kelasId] ?? 'Kelas').' agama '.$ag.' ('.(config('santoso.hari')[$seed->hari] ?? $seed->hari).' '.$mulai.'-'.$selesai.'): '.$bentrok;

                    continue;
                }

                JadwalPelajaran::create([
                    'tahun_ajaran_id' => $ta->id,
                    'semester' => $semester,
                    'pembelajaran_id' => $pemb->id,
                    'hari' => $seed->hari,
                    'jam_mulai' => $seed->jam_mulai,
                    'jam_selesai' => $seed->jam_selesai,
                    'ruang' => $seed->ruang,
                ]);
                $hasil['dibuat']++;
            }
        }

        $this->sinkronKristen($ta, $semester, $seedIslam, $namaKelas, $pembAgama, $hasil);

        if ($hasil['pembelajaran_baru']) {
            $hasil['info'][] = $hasil['pembelajaran_baru'].' pembelajaran agama dibuat otomatis (guru diambil dari guru agama yang sama di kelas lain).';
        }
        if ($hasil['sudah']) {
            $hasil['info'][] = $hasil['sudah'].' jadwal agama sudah ada, dilewati.';
        }

        return $hasil;
    }


    /**
     * Kristen + Katolik: satu kelompok "PA <hari> <jam>" untuk setiap jam agama yang sama,
     * beranggotakan siswa Kristen/Katolik dari semua kelas yang jam agamanya pada jam itu.
     */
    private function sinkronKristen(TahunAjaran $ta, string $semester, Collection $seedIslam, Collection $namaKelas, Collection &$pembAgama, array &$hasil): void
    {
        $jadwalService = app(JadwalService::class);
        $hariNama = config('santoso.hari');

        // Bersihkan sesi Kristen per-kelas (cara lama) yang belum punya jurnal.
        $lama = JadwalPelajaran::with('pembelajaran.mataPelajaran')->where('tahun_ajaran_id', $ta->id)->where('semester', $semester)
            ->whereHas('pembelajaran', fn ($q) => $q->where('kelas_type', 'reguler'))->doesntHave('jurnal')->get()
            ->filter(fn ($j) => self::agamaMapel($j->pembelajaran?->mataPelajaran?->nama) === 'Kristen');
        foreach ($lama as $j) {
            $j->delete();
        }
        if ($lama->count()) {
            $hasil['info'][] = $lama->count().' jadwal agama Kristen per-kelas (cara lama) diganti dengan kelompok PA.';
        }

        // Jam agama Islam yang berurutan di satu kelas (mis. 10.00-10.40 + 10.40-11.20) digabung jadi satu blok.
        $blok = [];
        foreach ($seedIslam->groupBy(fn ($j) => $j->pembelajaran->kelas_id.'|'.$j->hari) as $baris) {
            $cur = null;
            foreach ($baris->sortBy('jam_mulai') as $j) {
                $m = substr($j->jam_mulai, 0, 5);
                $e = substr($j->jam_selesai, 0, 5);
                if ($cur && $m <= $cur['selesai']) {
                    $cur['selesai'] = max($cur['selesai'], $e);

                    continue;
                }
                if ($cur) {
                    $blok[] = $cur;
                }
                $cur = ['kelas' => (int) $j->pembelajaran->kelas_id, 'hari' => (int) $j->hari, 'mulai' => $m, 'selesai' => $e, 'ruang' => $j->ruang];
            }
            if ($cur) {
                $blok[] = $cur;
            }
        }
        // Kristen/Katolik: dibaca per jam pelajaran (bukan per blok), sehingga jam agama kelas yang berbeda-beda
        // (10.00-11.20, 10.40-12.00, dst.) menjadi jadwal per jam: 10.00-10.40, 10.40-11.20, 11.20-12.00.
        $perJam = [];
        foreach ($blok as $b) {
            $jamHari = array_filter(config('santoso.jam_pelajaran')[$b['hari']] ?? [], fn ($j) => $j[0] !== null);
            $kena = array_filter($jamHari, fn ($j) => $j[1] < $b['selesai'] && $j[2] > $b['mulai']);
            if (! $kena) {
                $perJam[] = $b;

                continue;
            }
            foreach ($kena as $j) {
                $perJam[] = ['kelas' => $b['kelas'], 'hari' => $b['hari'], 'mulai' => $j[1], 'selesai' => $j[2], 'ruang' => $b['ruang']];
            }
        }
        $slot = collect($perJam)->groupBy(fn ($b) => $b['hari'].'|'.$b['mulai'].'|'.$b['selesai']);
        $adaKristen = AnggotaKelas::with('siswa:id,agama,status')->where('tahun_ajaran_id', $ta->id)->where('kelas_type', 'reguler')->get()
            ->filter(fn ($a) => $a->siswa && $a->siswa->status === 'aktif' && self::kelompok(EligibleService::agama($a->siswa->agama)) === 'Kristen')
            ->groupBy('kelas_id');

        if ($adaKristen->isEmpty()) {
            $hasil['peringatan'][] = 'Tidak ada siswa Kristen/Katolik terbaca di kelas reguler. Periksa kolom agama di Data Siswa.';

            return;
        }

        $contoh = $pembAgama->filter(fn ($p) => self::agamaMapel($p->mataPelajaran?->nama) === 'Kristen' && $p->guru_id)
            ->groupBy(fn ($p) => $p->mata_pelajaran_id.'|'.$p->guru_id)->sortByDesc(fn ($g) => $g->count())->first()?->first();

        if (! $contoh) {
            $hasil['peringatan'][] = 'Ada siswa Kristen/Katolik, tetapi belum ada mapel Pendidikan Agama Kristen dengan gurunya. Buat satu pembelajaran Agama Kristen (di kelas mana pun) di menu Pembelajaran, lalu klik Sinkron Agama lagi.';

            return;
        }

        $sebaran = Siswa::where('status', 'aktif')->get(['agama'])->groupBy(fn ($x) => trim((string) $x->agama) === '' ? '(kosong)' : trim($x->agama))
            ->map(fn ($g, $n) => $n.' = '.$g->count())->sortKeys()->implode('; ');
        $hasil['info'][] = 'Isi kolom agama di Data Siswa (siswa aktif): '.$sebaran.'. Yang dikenali sebagai Kristen/Katolik: Kristen, Protestan, Katolik, Katholik.';
        $hasil['info'][] = 'Mapel Islam terbaca: '.$seedIslam->groupBy(fn ($j) => $j->pembelajaran->mataPelajaran->nama)->map(fn ($g, $n) => $n.' ('.$g->count().' sesi)')->implode('; ').'.';
        $hasil['info'][] = 'Dibaca: '.$seedIslam->count().' jam agama Islam di '.$seedIslam->pluck('pembelajaran.kelas_id')->unique()->count().' kelas; siswa Kristen/Katolik di '.$adaKristen->count().' kelas ('.$adaKristen->flatten(1)->count().' siswa); '.$slot->count().' kelompok PA.';
        $tanpaPA = $adaKristen->keys()->diff($seedIslam->pluck('pembelajaran.kelas_id')->unique());
        foreach ($tanpaPA as $kid) {
            $hasil['peringatan'][] = ($namaKelas[$kid] ?? 'Kelas '.$kid).': ada siswa Kristen/Katolik tetapi kelas ini tidak punya jadwal Pendidikan Agama Islam (nama mapel harus diawali "Pendidikan Agama" atau "PABP"). Cek jadwal/pembelajarannya.';
        }

        $jenis = JenisRombel::firstOrCreate(['tipe' => 'pilihan'], ['nama' => 'Pilihan']);
        $tingkatKelas = KelasReguler::where('tahun_ajaran_id', $ta->id)->pluck('tingkat', 'id');

        foreach ($slot as $kunci => $sesi) {
            [$hari, $mulai, $selesai] = explode('|', $kunci);
            $kelasIds = $sesi->pluck('kelas')->unique()->values();
            $anggota = $kelasIds->flatMap(fn ($id) => $adaKristen->get($id, collect()))->pluck('siswa_id')->unique()->values();

            if ($anggota->isEmpty()) {
                continue;
            }

            $nama = 'PA '.($hariNama[(int) $hari] ?? $hari).' '.str_replace(':', '.', $mulai).'-'.str_replace(':', '.', $selesai);
            $tingkat = (string) ($kelasIds->map(fn ($id) => $tingkatKelas[$id] ?? null)->filter()->countBy()->sortDesc()->keys()->first() ?? '10');

            DB::transaction(function () use ($ta, $semester, $nama, $tingkat, $jenis, $contoh, $anggota, $hari, $mulai, $selesai, $sesi, $kelasIds, $namaKelas, $jadwalService, &$hasil, &$pembAgama) {
                $kelas = KelasPilihan::firstOrCreate(
                    ['nama_kelas' => $nama, 'tahun_ajaran_id' => $ta->id],
                    ['jenis_rombel_id' => $jenis->id, 'tingkat' => $tingkat, 'guru_pengajar_id' => $contoh->guru_id],
                );
                if ((int) $kelas->guru_pengajar_id !== (int) $contoh->guru_id) {
                    $kelas->update(['guru_pengajar_id' => $contoh->guru_id]);
                }

                $pemb = Pembelajaran::firstOrCreate(
                    ['tahun_ajaran_id' => $ta->id, 'mata_pelajaran_id' => $contoh->mata_pelajaran_id, 'kelas_type' => 'pilihan', 'kelas_id' => $kelas->id, 'semester' => $semester],
                    ['guru_id' => $contoh->guru_id],
                );
                if ($pemb->wasRecentlyCreated) {
                    $hasil['pembelajaran_baru']++;
                    $pemb->load('mataPelajaran');
                    $pembAgama->push($pemb);
                } elseif ((int) $pemb->guru_id !== (int) $contoh->guru_id) {
                    $pemb->update(['guru_id' => $contoh->guru_id]);
                }

                // Anggota: siswa Kristen/Katolik dari kelas-kelas yang jam agamanya sama.
                $ada = AnggotaKelas::where('kelas_type', 'pilihan')->where('kelas_id', $kelas->id)->where('tahun_ajaran_id', $ta->id)->pluck('id', 'siswa_id');
                foreach ($anggota->diff($ada->keys()) as $sid) {
                    AnggotaKelas::create(['siswa_id' => $sid, 'kelas_type' => 'pilihan', 'kelas_id' => $kelas->id, 'tahun_ajaran_id' => $ta->id]);
                }
                $keluar = $ada->except($anggota->all())->values();
                if ($keluar->isNotEmpty()) {
                    AnggotaKelas::whereIn('id', $keluar)->delete();
                }

                $hasil['info'][] = $nama.': '.$anggota->count().' siswa Kristen/Katolik dari kelas '.$kelasIds->map(fn ($id) => $namaKelas[$id] ?? $id)->implode(', ').'.';

                $ada = JadwalPelajaran::where('pembelajaran_id', $pemb->id)->where('semester', $semester)->where('hari', (int) $hari)
                    ->where('jam_mulai', '<', $selesai.':00')->where('jam_selesai', '>', $mulai.':00')->exists();
                if ($ada) {
                    $hasil['sudah']++;

                    return;
                }

                // Jam agama tiap kelas mengikuti jadwal Islam, jadi kelompok PA tetap dibuat walau gurunya beririsan jam; hanya diberi peringatan.
                $bentrok = $jadwalService->cekBentrok($pemb, (int) $hari, $mulai, $selesai);
                if ($bentrok) {
                    $hasil['peringatan'][] = $nama.' (tetap dibuat): '.$bentrok;
                }

                JadwalPelajaran::create([
                    'tahun_ajaran_id' => $ta->id, 'semester' => $semester, 'pembelajaran_id' => $pemb->id, 'hari' => (int) $hari,
                    'jam_mulai' => $mulai.':00', 'jam_selesai' => $selesai.':00', 'ruang' => $sesi->first()['ruang'],
                ]);
                $hasil['dibuat']++;
            });
        }
    }

    /** Apakah siswa ikut pelajaran ini? Mapel agama di kelas reguler hanya untuk siswa seagama. */
    public static function cocokAgama(?Siswa $siswa, Pembelajaran $p): bool
    {
        if (! $siswa || $p->kelas_type !== 'reguler') {
            return true;
        }

        $ag = self::agamaMapel($p->mataPelajaran?->nama);

        return $ag === '' || self::kelompok(EligibleService::agama($siswa->agama) ?: 'Islam') === $ag;
    }

    /** Pembelajaran agama $ag untuk kelas; dibuat otomatis bila belum ada dan gurunya dapat ditentukan. */
    private function pembelajaranUntuk(TahunAjaran $ta, string $semester, int $kelasId, string $ag, Collection &$pembAgama, Collection $mapelAgama, array &$hasil): ?Pembelajaran
    {
        $cari = fn (string $a) => $pembAgama->first(fn ($p) => $p->kelas_type === 'reguler' && (int) $p->kelas_id === $kelasId && self::agamaMapel($p->mataPelajaran?->nama) === $a);

        $ada = $cari($ag);
        if ($ada) {
            return $ada;
        }

        // Guru agama ini mengajar di kelas lain? Pakai guru dan mapel yang sama.
        $contoh = $pembAgama->filter(fn ($p) => self::agamaMapel($p->mataPelajaran?->nama) === $ag && $p->guru_id)
            ->groupBy(fn ($p) => $p->mata_pelajaran_id.'|'.$p->guru_id)->sortByDesc(fn ($g) => $g->count())->first();

        if ($contoh) {
            $p0 = $contoh->first();
            $baru = Pembelajaran::firstOrCreate(
                ['tahun_ajaran_id' => $ta->id, 'mata_pelajaran_id' => $p0->mata_pelajaran_id, 'kelas_type' => 'reguler', 'kelas_id' => $kelasId, 'semester' => $semester],
                ['guru_id' => $p0->guru_id],
            );
            $baru->load('mataPelajaran');
            $pembAgama->push($baru);
            $hasil['pembelajaran_baru']++;

            return $baru;
        }

        // Belum ada guru agama ini sama sekali: ikut sesi agama lain (mis. Katolik ikut Kristen).
        $ikut = self::IKUT[$ag] ?? null;

        return $ikut ? $this->pembelajaranUntuk($ta, $semester, $kelasId, $ikut, $pembAgama, $mapelAgama, $hasil) : null;
    }

    /**
     * Sisakan hanya sesi agama yang sesuai agama siswa (sesi agama lain disembunyikan).
     *
     * @param  Collection<int, JadwalPelajaran>  $jadwal
     */
    public static function untukSiswa(Collection $jadwal, ?string $agamaSiswa): Collection
    {
        $ag = self::kelompok(EligibleService::agama($agamaSiswa) ?: 'Islam');

        $adaSesi = $jadwal->map(fn ($j) => self::agamaMapel($j->pembelajaran?->mataPelajaran?->nama))->filter()->unique()->all();
        $dipakai = in_array($ag, $adaSesi, true) ? $ag : 'Islam';

        return $jadwal->filter(function ($j) use ($dipakai) {
            $a = self::agamaMapel($j->pembelajaran?->mataPelajaran?->nama);

            return $a === '' || $a === $dipakai;
        })->values();
    }
}
