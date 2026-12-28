<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaKelas;
use App\Models\KelasPilihan;
use App\Models\KelasReguler;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kenaikan kelas: memindahkan anggota kelas tahun ajaran lama ke kelas tahun ajaran baru sekaligus,
 * menandai kelas XII lulus, dan menonaktifkan akun lulusan.
 * Data tahun ajaran lama TIDAK dihapus (riwayat nilai, kehadiran, dan pelanggaran tetap utuh).
 */
class KenaikanKelasController extends Controller
{
    public function index(Request $request): Response
    {
        $semua = TahunAjaran::orderByDesc('id')->get(['id', 'nama', 'status']);
        $ke = $semua->firstWhere('id', (int) $request->query('ke')) ?? $semua->firstWhere('status', 'aktif') ?? $semua->first();
        $dari = $semua->firstWhere('id', (int) $request->query('dari'))
            ?? $semua->first(fn ($t) => $ke && $t->id !== $ke->id && $t->id < $ke->id)
            ?? $semua->first(fn ($t) => $ke && $t->id !== $ke->id);

        $kelasLama = [];
        $kelasBaru = ['reguler' => [], 'pilihan' => []];

        if ($dari && $ke) {
            foreach (['reguler' => KelasReguler::class, 'pilihan' => KelasPilihan::class] as $tipe => $model) {
                $baru = $model::where('tahun_ajaran_id', $ke->id)->orderBy('tingkat')->orderBy('nama_kelas')->withCount('anggotaKelas')->get();
                $kelasBaru[$tipe] = $baru->map(fn ($k) => [
                    'id' => $k->id, 'nama' => $k->nama_kelas, 'tingkat' => (string) $k->tingkat, 'jumlah' => $k->anggota_kelas_count,
                ])->values()->all();

                $sudahDiBaru = AnggotaKelas::where('tahun_ajaran_id', $ke->id)->where('kelas_type', $tipe)->pluck('siswa_id')->flip();

                $lama = $model::where('tahun_ajaran_id', $dari->id)->orderBy('tingkat')->orderBy('nama_kelas')
                    ->with(['anggotaKelas.siswa'])->get();

                foreach ($lama as $k) {
                    $anggota = $k->anggotaKelas
                        ->filter(fn (AnggotaKelas $a) => $a->siswa)
                        ->sortBy(fn (AnggotaKelas $a) => mb_strtolower($a->siswa->nama))
                        ->values();

                    $tingkat = (string) $k->tingkat;
                    $kandidat = collect($kelasBaru[$tipe])->where('tingkat', (string) ((int) $tingkat + 1))->values();

                    $kelasLama[] = [
                        'kunci' => $tipe.'-'.$k->id,
                        'tipe' => $tipe,
                        'id' => $k->id,
                        'nama' => $k->nama_kelas,
                        'tingkat' => $tingkat,
                        'anggota' => $anggota->map(fn (AnggotaKelas $a) => [
                            'id' => $a->siswa->id,
                            'nama' => $a->siswa->nama,
                            'nis' => $a->siswa->nis,
                            'status' => $a->siswa->status,
                            'sudah_dipindah' => $sudahDiBaru->has($a->siswa->id),
                        ])->all(),
                        'saran_target' => $this->saranTarget($k->nama_kelas, $kandidat),
                    ];
                }
            }
        }

        $siswaLulus = Siswa::where('status', 'lulus')->whereNotNull('user_id');
        $akunSiswaAktif = User::whereIn('id', (clone $siswaLulus)->pluck('user_id'))->where('status', 'aktif')->count();

        return Inertia::render('Admin/KenaikanKelas/Index', [
            'tahunOptions' => $semua->map(fn ($t) => ['id' => $t->id, 'nama' => $t->nama, 'aktif' => $t->status === 'aktif'])->values(),
            'dari' => $dari?->id,
            'ke' => $ke?->id,
            'kelasLama' => $kelasLama,
            'kelasBaru' => $kelasBaru,
            'lulusan' => [
                'siswa_lulus' => Siswa::where('status', 'lulus')->count(),
                'akun_siswa_aktif' => $akunSiswaAktif,
                'akun_ortu_aktif' => $this->akunOrtuLulusan()->count(),
            ],
        ]);
    }

    public function proses(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'dari' => ['required', 'integer', 'exists:tahun_ajarans,id'],
            'ke' => ['required', 'integer', 'exists:tahun_ajarans,id', 'different:dari'],
            'baris' => ['required', 'array', 'min:1'],
            'baris.*.tipe' => ['required', 'in:reguler,pilihan'],
            'baris.*.kelas_id' => ['required', 'integer'],
            'baris.*.aksi' => ['required', 'in:pindah,lulus,lewati'],
            'baris.*.target_id' => ['nullable', 'integer'],
            'baris.*.kecuali' => ['nullable', 'array'],
            'baris.*.kecuali.*' => ['integer'],
        ]);

        $dipindah = 0;
        $lulus = 0;
        $dilewati = 0;
        $info = [];
        $gagal = [];

        DB::transaction(function () use ($data, &$dipindah, &$lulus, &$dilewati, &$info, &$gagal) {
            foreach ($data['baris'] as $baris) {
                if ($baris['aksi'] === 'lewati') {
                    continue;
                }

                $model = $baris['tipe'] === 'reguler' ? KelasReguler::class : KelasPilihan::class;
                $lama = $model::where('tahun_ajaran_id', $data['dari'])->find($baris['kelas_id']);

                if (! $lama) {
                    $gagal[] = "Kelas asal #{$baris['kelas_id']} tidak ditemukan pada tahun ajaran lama.";

                    continue;
                }

                $kecuali = array_map('intval', $baris['kecuali'] ?? []);
                $anggota = AnggotaKelas::where('tahun_ajaran_id', $data['dari'])
                    ->where('kelas_type', $baris['tipe'])->where('kelas_id', $lama->id)
                    ->with('siswa')->get()->filter(fn ($a) => $a->siswa);

                $tertunda = $anggota->filter(fn ($a) => in_array($a->siswa_id, $kecuali, true))->count();
                $dilewati += $tertunda;
                $anggota = $anggota->reject(fn ($a) => in_array($a->siswa_id, $kecuali, true));

                if ($baris['aksi'] === 'lulus') {
                    if ($baris['tipe'] !== 'reguler' || (string) $lama->tingkat !== '12') {
                        $gagal[] = "{$lama->nama_kelas}: hanya kelas reguler tingkat XII yang dapat diluluskan.";

                        continue;
                    }

                    foreach ($anggota as $a) {
                        if ($a->siswa->status === 'aktif') {
                            $a->siswa->update(['status' => 'lulus']);
                            $lulus++;
                        } else {
                            $dilewati++;
                        }
                    }
                    $info[] = "{$lama->nama_kelas}: ".$anggota->count().' siswa diproses lulus.';

                    continue;
                }

                // aksi: pindah
                $target = $model::where('tahun_ajaran_id', $data['ke'])->find($baris['target_id'] ?? 0);

                if (! $target) {
                    $gagal[] = "{$lama->nama_kelas}: kelas tujuan belum dipilih atau bukan kelas tahun ajaran baru.";

                    continue;
                }

                if ((int) $target->tingkat !== (int) $lama->tingkat + 1) {
                    $gagal[] = "{$lama->nama_kelas}: kelas tujuan {$target->nama_kelas} harus tingkat ".((int) $lama->tingkat + 1).'.';

                    continue;
                }

                $n = 0;
                foreach ($anggota as $a) {
                    if ($a->siswa->status !== 'aktif') {
                        $dilewati++;

                        continue;
                    }

                    if ($baris['tipe'] === 'reguler') {
                        AnggotaKelas::updateOrCreate(
                            ['siswa_id' => $a->siswa_id, 'kelas_type' => 'reguler', 'tahun_ajaran_id' => $data['ke']],
                            ['kelas_id' => $target->id]
                        );
                    } else {
                        AnggotaKelas::firstOrCreate([
                            'siswa_id' => $a->siswa_id, 'kelas_type' => 'pilihan',
                            'kelas_id' => $target->id, 'tahun_ajaran_id' => $data['ke'],
                        ]);
                    }
                    $n++;
                }
                $dipindah += $n;
                $info[] = "{$lama->nama_kelas} → {$target->nama_kelas}: {$n} siswa dipindahkan.";
            }
        });

        activity('kenaikan_kelas')->causedBy($request->user())
            ->log("Kenaikan kelas: {$dipindah} siswa dipindahkan, {$lulus} siswa lulus.");

        if ($dilewati > 0) {
            $info[] = "{$dilewati} siswa tidak diproses (dikecualikan, sudah tidak berstatus aktif, atau sudah lulus).";
        }

        return back()->with('importResult', ['sukses' => $dipindah + $lulus, 'gagal' => $gagal, 'info' => $info])
            ->with('success', "Kenaikan kelas selesai: {$dipindah} siswa dipindahkan, {$lulus} siswa lulus.");
    }

    public function nonaktifkanLulusan(Request $request): RedirectResponse
    {
        $data = $request->validate(['sertakan_ortu' => ['nullable', 'boolean']]);

        $siswa = User::whereIn('id', Siswa::where('status', 'lulus')->whereNotNull('user_id')->pluck('user_id'))
            ->where('status', 'aktif')->update(['status' => 'nonaktif']);

        $ortu = 0;
        if ($data['sertakan_ortu'] ?? false) {
            $ortu = $this->akunOrtuLulusan()->update(['status' => 'nonaktif']);
        }

        activity('kenaikan_kelas')->causedBy($request->user())
            ->log("Menonaktifkan akun lulusan: {$siswa} siswa, {$ortu} orang tua.");

        return back()->with('success', "{$siswa} akun siswa lulusan dan {$ortu} akun orang tua dinonaktifkan. Data dan riwayatnya tetap tersimpan.");
    }

    /** Akun orang tua aktif yang semua anaknya sudah lulus (tidak ada anak berstatus aktif). */
    private function akunOrtuLulusan()
    {
        return User::role('orang_tua')->where('status', 'aktif')
            ->whereHas('anak', fn ($q) => $q->where('siswa.status', 'lulus'))
            ->whereDoesntHave('anak', fn ($q) => $q->where('siswa.status', '!=', 'lulus'));
    }

    /** Menebak kelas tujuan dari akhiran nama (mis. "X-1" → "XI-1"). */
    private function saranTarget(string $namaLama, $kandidat): ?int
    {
        $akhiran = fn (string $n) => mb_strtolower(trim(preg_replace('/^\s*(XII|XI|X|12|11|10)\b/iu', '', $n)));
        $a = $akhiran($namaLama);

        if ($a === '') {
            return null;
        }

        $cocok = $kandidat->filter(fn ($k) => $akhiran($k['nama']) === $a)->values();

        return $cocok->count() === 1 ? $cocok->first()['id'] : null;
    }
}
