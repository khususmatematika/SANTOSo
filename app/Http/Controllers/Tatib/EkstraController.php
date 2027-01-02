<?php

namespace App\Http\Controllers\Tatib;

use App\Http\Controllers\Controller;
use App\Models\KegiatanEkstra;
use App\Models\PresensiEkstraSiswa;
use App\Models\TahunAjaran;
use App\Services\Akademik\KelasService;
use App\Services\Kesiswaan\KehadiranOtomatisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Tatib hanya mengonfirmasi ketidakhadiran Ekstra dan BI (sakit / izin / alpa), seperti verifikasi kehadiran KBM. */
class EkstraController extends Controller
{
    public function __construct(private readonly KelasService $kelasService)
    {
    }

    public function index(Request $request): Response
    {
        $request->validate([
            'status' => ['nullable', 'in:belum,semua'],
            'kegiatan' => ['nullable', 'integer'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
        ]);

        app(KehadiranOtomatisService::class)->alpakanKedaluwarsa();

        $ta = TahunAjaran::aktif();
        $taId = $ta?->id ?? 0;
        $status = $request->query('status', 'belum');
        $cari = trim((string) $request->query('cari', ''));
        $batas = KehadiranOtomatisService::batasHari();

        $kegiatanIds = KegiatanEkstra::where('tahun_ajaran_id', $taId)->pluck('id');

        $paginator = PresensiEkstraSiswa::with(['siswa', 'presensi.kegiatan'])
            ->where('status_awal', 'tidak_masuk')
            ->whereHas('presensi', fn ($q) => $q->whereIn('kegiatan_ekstra_id', $kegiatanIds)
                ->when($request->query('kegiatan'), fn ($w, $k) => $w->where('kegiatan_ekstra_id', (int) $k))
                ->when($request->query('dari'), fn ($w, $d) => $w->whereDate('tanggal', '>=', $d))
                ->when($request->query('sampai'), fn ($w, $d) => $w->whereDate('tanggal', '<=', $d)))
            ->when($status === 'belum', fn ($q) => $q->where('status', 'tidak_masuk'))
            ->when($cari !== '', fn ($q) => $q->whereHas('siswa', fn ($s) => $s->where('nama', 'like', "%{$cari}%")->orWhere('nis', 'like', "%{$cari}%")))
            ->orderByDesc(\App\Models\PresensiEkstra::select('tanggal')->whereColumn('presensi_ekstra.id', 'presensi_ekstra_siswa.presensi_ekstra_id'))
            ->orderBy('id')
            ->paginate(25)->withQueryString();

        $peta = $this->kelasService->petaKelasReguler($paginator->getCollection()->pluck('siswa_id')->unique()->all(), $taId);

        $paginator->through(function (PresensiEkstraSiswa $b) use ($peta, $batas) {
            $tgl = $b->presensi->tanggal;

            return [
                'id' => $b->id,
                'tanggal' => $tgl->locale('id')->translatedFormat('D, d M Y'),
                'kegiatan' => $b->presensi->kegiatan?->nama ?? '-',
                'siswa_id' => $b->siswa_id,
                'siswa_nama' => $b->siswa?->nama ?? '-',
                'siswa_nis' => $b->siswa?->nis ?? '-',
                'kelas' => $peta[$b->siswa_id] ?? '-',
                'status' => $b->status,
                'keterangan' => $b->keterangan,
                'catatan_tatib' => $b->catatan_tatib,
                'sisa_hari' => $b->status === 'tidak_masuk' ? max(0, $batas - (int) $tgl->diffInDays(today(), false)) : null,
            ];
        });

        return Inertia::render('Tatib/Ekstra/Index', [
            'data' => $paginator,
            'filters' => ['status' => $status, 'kegiatan' => $request->query('kegiatan'), 'dari' => $request->query('dari'), 'sampai' => $request->query('sampai'), 'cari' => $cari],
            'kegiatanList' => KegiatanEkstra::where('tahun_ajaran_id', $taId)->orderBy('nama')->get(['id', 'nama']),
            'belum' => PresensiEkstraSiswa::where('status', 'tidak_masuk')->whereHas('presensi', fn ($q) => $q->whereIn('kegiatan_ekstra_id', $kegiatanIds))->count(),
            'batasHari' => $batas,
        ]);
    }

    public function konfirmasi(Request $request, PresensiEkstraSiswa $baris): RedirectResponse
    {
        $v = $request->validate([
            'status' => ['required', Rule::in(['sakit', 'izin', 'alpa', 'tidak_masuk'])],
            'catatan_tatib' => ['nullable', 'string', 'max:255'],
        ]);

        abort_unless($baris->status_awal === 'tidak_masuk', 422, 'Hanya ketidakhadiran dari pembina yang dapat dikonfirmasi.');

        $final = $v['status'] !== 'tidak_masuk';
        $baris->update([
            'status' => $v['status'],
            'catatan_tatib' => $v['catatan_tatib'] ?? null,
            'diverifikasi_oleh' => $final ? auth()->id() : null,
            'diverifikasi_at' => $final ? now() : null,
        ]);

        return back()->with('success', 'Kehadiran ekstra diperbarui.');
    }

    /** Unduh Excel rekap kehadiran Ekstra dan BI per siswa per kegiatan (mengikuti filter kegiatan dan tanggal). */
    public function rekapUnduh(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $request->validate(['kegiatan' => ['nullable', 'integer'], 'dari' => ['nullable', 'date_format:Y-m-d'], 'sampai' => ['nullable', 'date_format:Y-m-d']]);

        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');

        $kegiatan = KegiatanEkstra::where('tahun_ajaran_id', $ta->id)
            ->when($request->query('kegiatan'), fn ($q, $k) => $q->where('id', (int) $k))
            ->orderBy('nama')->get();

        $baris = collect();
        foreach ($kegiatan as $k) {
            $anggota = $k->anggota()->orderBy('nama')->get(['siswa.id', 'siswa.nama', 'siswa.nis']);
            $peta = $this->kelasService->petaKelasReguler($anggota->pluck('id')->all(), $ta->id);
            $hitung = PresensiEkstraSiswa::whereHas('presensi', fn ($q) => $q->where('kegiatan_ekstra_id', $k->id)
                ->when($request->query('dari'), fn ($w, $d) => $w->whereDate('tanggal', '>=', $d))
                ->when($request->query('sampai'), fn ($w, $d) => $w->whereDate('tanggal', '<=', $d)))
                ->selectRaw('siswa_id, status, COUNT(*) as n')->groupBy('siswa_id', 'status')->get()
                ->groupBy('siswa_id');

            foreach ($anggota as $s) {
                $x = $hitung->get($s->id, collect())->pluck('n', 'status');
                $h = (int) ($x['hadir'] ?? 0);
                $sk = (int) ($x['sakit'] ?? 0);
                $iz = (int) ($x['izin'] ?? 0);
                $al = (int) ($x['alpa'] ?? 0);
                $bl = (int) ($x['tidak_masuk'] ?? 0);
                $total = $h + $sk + $iz + $al + $bl;
                $baris->push([$k->nama, $peta[$s->id] ?? '-', $s->nama, (string) $s->nis, $h, $sk, $iz, $al, $bl, $total, $total ? round($h / $total * 100).'%' : '-']);
            }
        }

        $rentang = ($request->query('dari') || $request->query('sampai'))
            ? ' - '.($request->query('dari') ?: 'awal').' s.d. '.($request->query('sampai') ?: 'sekarang') : '';

        return \App\Support\ExcelDaftar::unduh('rekap-kehadiran-ekstra-bi.xlsx', 'Rekap Kehadiran Ekstra dan BI', 'Tahun ajaran '.$ta->nama.$rentang,
            ['Kegiatan', 'Kelas', 'Nama', 'NIS', 'Hadir', 'Sakit', 'Izin', 'Alpa', 'Belum Dikonfirmasi', 'Total Pertemuan', '% Hadir'], $baris, 'Rekap Ekstra dan BI');
    }
}
