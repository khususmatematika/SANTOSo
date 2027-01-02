<?php

namespace App\Http\Controllers\Tatib;

use App\Http\Controllers\Controller;
use App\Models\AnggotaKelas;
use App\Models\JadwalPelajaran;
use App\Models\KeterlambatanSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\Akademik\KelasService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Siswa terlambat: dicatat petugas, keterangannya diteruskan ke guru mapel yang ada di kelas. */
class TerlambatController extends Controller
{
    public function __construct(private readonly KelasService $kelasService)
    {
    }

    public function index(Request $request): Response
    {
        $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $ta = TahunAjaran::aktif();
        $taId = $ta?->id ?? 0;
        $tanggal = $request->query('tanggal', today()->toDateString());
        $cari = trim((string) $request->query('cari', ''));

        $paginator = KeterlambatanSiswa::with(['siswa', 'pencatat', 'jadwal.pembelajaran.mataPelajaran', 'jadwal.pembelajaran.guru.user'])
            ->where('tahun_ajaran_id', $taId)
            ->whereDate('tanggal', $tanggal)
            ->when($cari !== '', fn ($q) => $q->whereHas('siswa', fn ($s) => $s->where('nama', 'like', "%{$cari}%")->orWhere('nis', 'like', "%{$cari}%")))
            ->orderByDesc('jam_datang')
            ->paginate(25)
            ->withQueryString();

        $peta = $this->kelasService->petaKelasReguler($paginator->getCollection()->pluck('siswa_id')->unique()->all(), $taId);

        $paginator->through(fn (KeterlambatanSiswa $t) => [
            'id' => $t->id,
            'siswa_nama' => $t->siswa?->nama ?? '-',
            'siswa_nis' => $t->siswa?->nis ?? '-',
            'kelas' => $peta[$t->siswa_id] ?? '-',
            'tanggal' => $t->tanggal->locale('id')->translatedFormat('l, d F Y'),
            'jam_datang' => substr($t->jam_datang, 0, 5),
            'alasan' => $t->alasan,
            'mapel' => $t->jadwal?->pembelajaran?->mataPelajaran?->nama,
            'jam_mapel' => $t->jadwal ? substr($t->jadwal->jam_mulai, 0, 5).'-'.substr($t->jadwal->jam_selesai, 0, 5) : null,
            'guru' => $t->jadwal?->pembelajaran?->guru?->user?->nama,
            'pencatat' => $t->pencatat?->nama ?? '-',
        ]);

        return Inertia::render('Tatib/Terlambat/Index', [
            'terlambat' => $paginator,
            'filters' => ['tanggal' => $tanggal, 'cari' => $cari],
            'hariIni' => today()->toDateString(),
            'jamSekarang' => now()->format('H:i'),
            'sekolah' => 'SMA Negeri 1 Turen',
        ]);
    }

    /** Seluruh data (sesuai filter) untuk dicetak. */
    public function cetak(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d']]);
        $taId = TahunAjaran::aktif()?->id ?? 0;
        $tanggal = $request->query('tanggal', today()->toDateString());
        $cari = trim((string) $request->query('cari', ''));

        $rows = KeterlambatanSiswa::with(['siswa', 'jadwal.pembelajaran.mataPelajaran', 'jadwal.pembelajaran.guru.user'])
            ->where('tahun_ajaran_id', $taId)->whereDate('tanggal', $tanggal)
            ->when($cari !== '', fn ($q) => $q->whereHas('siswa', fn ($s) => $s->where('nama', 'like', "%{$cari}%")->orWhere('nis', 'like', "%{$cari}%")))
            ->orderBy('jam_datang')->limit(1000)->get();
        $peta = $this->kelasService->petaKelasReguler($rows->pluck('siswa_id')->unique()->all(), $taId);

        return response()->json([
            'tanggal' => Carbon::parse($tanggal)->locale('id')->translatedFormat('l, d F Y'),
            'baris' => $rows->map(fn ($t) => [
                'siswa' => $t->siswa?->nama ?? '-',
                'nis' => $t->siswa?->nis ?? '-',
                'kelas' => $peta[$t->siswa_id] ?? '-',
                'jam' => substr($t->jam_datang, 0, 5),
                'alasan' => $t->alasan,
                'guru' => $t->jadwal?->pembelajaran?->guru?->user?->nama ?? '-',
                'mapel' => $t->jadwal?->pembelajaran?->mataPelajaran?->nama ?? '-',
            ])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'siswa_id' => ['required', 'integer', 'exists:siswa,id'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam_datang' => ['required', 'date_format:H:i'],
            'alasan' => ['required', 'string', 'max:250'],
        ], ['alasan.required' => 'Alasan terlambat wajib diisi.', 'siswa_id.required' => 'Pilih siswa terlebih dahulu.']);

        $ta = TahunAjaran::aktif();

        if (! $ta) {
            return back()->withErrors(['siswa_id' => 'Belum ada tahun ajaran aktif.']);
        }

        $siswa = Siswa::findOrFail($validated['siswa_id']);
        $tanggal = Carbon::parse($validated['tanggal']);
        $jadwal = $this->sesiMasuk($siswa->id, $ta, $tanggal, $validated['jam_datang']);

        $t = KeterlambatanSiswa::create([
            'tahun_ajaran_id' => $ta->id,
            'siswa_id' => $siswa->id,
            'tanggal' => $validated['tanggal'],
            'jam_datang' => $validated['jam_datang'].':00',
            'alasan' => $validated['alasan'],
            'jadwal_pelajaran_id' => $jadwal?->id,
            'dicatat_oleh' => auth()->id(),
        ]);

        $pesan = $siswa->nama.' dicatat terlambat ('.$validated['jam_datang'].').';
        $guru = $jadwal?->pembelajaran?->guru?->user;

        if ($guru) {
            $kelas = $this->kelasService->kelasRegulerSiswa($siswa->id, $ta->id)?->nama_kelas ?? '';
            $judul = 'Siswa terlambat: '.$siswa->nama;
            $isi = $siswa->nama.($kelas ? " ({$kelas})" : '').' terlambat, tiba pukul '.$validated['jam_datang'].'. Alasan: '.$validated['alasan'].'. Mohon diizinkan mengikuti pelajaran '.($jadwal->pembelajaran->mataPelajaran->nama ?? '').'.';

            try {
                \App\BankSoal\Support\Notify::to($guru, $judul, $isi, route('guru.dashboard'), 'info');
                if (class_exists(\App\Services\Push\PushService::class)) {
                    app(\App\Services\Push\PushService::class)->kirimKeUser($guru->id, $judul, $isi, route('guru.dashboard'), 'terlambat-'.$t->id);
                }
            } catch (\Throwable $e) {
                report($e);
            }

            $pesan .= ' Keterangan dikirim ke '.$guru->nama.' (guru mapel di kelas).';
        } else {
            $pesan .= ' Tidak ada pelajaran terjadwal setelah jam itu, jadi tidak ada guru yang diberi tahu.';
        }

        return back()->with('success', $pesan);
    }

    public function destroy(KeterlambatanSiswa $terlambat): RedirectResponse
    {
        $terlambat->delete();

        return back()->with('success', 'Catatan keterlambatan dihapus.');
    }

    /** Sesi pelajaran pertama di kelas siswa yang belum selesai saat ia tiba (sedang berlangsung atau berikutnya). */
    private function sesiMasuk(int $siswaId, TahunAjaran $ta, Carbon $tanggal, string $jam): ?JadwalPelajaran
    {
        $anggota = AnggotaKelas::where('siswa_id', $siswaId)->where('tahun_ajaran_id', $ta->id)->get(['kelas_type', 'kelas_id']);

        if ($anggota->isEmpty()) {
            return null;
        }

        return JadwalPelajaran::with(['pembelajaran.mataPelajaran', 'pembelajaran.guru.user'])
            ->where('tahun_ajaran_id', $ta->id)
            ->where('semester', $ta->semester_aktif)
            ->where('hari', $tanggal->dayOfWeekIso)
            ->where('jam_selesai', '>', $jam.':00')
            ->whereHas('pembelajaran', function ($q) use ($anggota) {
                $q->where(function ($w) use ($anggota) {
                    foreach ($anggota->groupBy('kelas_type') as $tipe => $baris) {
                        $w->orWhere(fn ($x) => $x->where('kelas_type', $tipe)->whereIn('kelas_id', $baris->pluck('kelas_id')));
                    }
                });
            })
            ->orderBy('jam_mulai')
            ->first();
    }
}
