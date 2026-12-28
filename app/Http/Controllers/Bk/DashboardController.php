<?php

namespace App\Http\Controllers\Bk;

use App\Http\Controllers\Controller;
use App\Models\PelanggaranSiswa;
use App\Models\PembinaanBk;
use App\Models\TahunAjaran;
use App\Models\TingkatSp;
use App\Services\Akademik\KelasService;
use App\Services\Kesiswaan\RekapPoinService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly RekapPoinService $rekap,
        private readonly KelasService $kelasService,
    ) {
    }

    public function index(): Response
    {
        $ta = TahunAjaran::aktif();
        $taId = $ta?->id ?? 0;

        $melampaui = $ta ? $this->rekap->siswaMelampauiSp($taId) : collect();
        $siswaIds = $melampaui->pluck('siswa.id')->all();

        $peta = $this->kelasService->petaKelasReguler($siswaIds, $taId);

        $pelanggaran = PelanggaranSiswa::with(['jenis', 'pencatat'])
            ->where('tahun_ajaran_id', $taId)
            ->whereIn('siswa_id', $siswaIds)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get()
            ->groupBy('siswa_id');

        $pembinaan = PembinaanBk::with(['tingkatSp', 'konselor'])
            ->where('tahun_ajaran_id', $taId)
            ->whereIn('siswa_id', $siswaIds)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get()
            ->groupBy('siswa_id');

        $rows = $melampaui->map(function (array $r) use ($peta, $pelanggaran, $pembinaan) {
            $siswa = $r['siswa'];
            $riwayatPembinaan = $pembinaan->get($siswa->id, collect());
            $terakhirUntukSp = $riwayatPembinaan->firstWhere('tingkat_sp_id', $r['sp']->id);

            return [
                'siswa_id' => $siswa->id,
                'nama' => $siswa->nama,
                'nis' => $siswa->nis,
                'kelas' => $peta[$siswa->id] ?? '-',
                'total' => $r['total'],
                'sp_id' => $r['sp']->id,
                'sp_nama' => $r['sp']->nama,
                'sp_ambang' => $r['sp']->ambang_poin,
                'sp_tindakan' => $r['sp']->tindakan,
                'status_pembinaan' => $terakhirUntukSp?->status ?? 'belum',
                'pelanggaran' => $pelanggaran->get($siswa->id, collect())->map(fn (PelanggaranSiswa $p) => [
                    'id' => $p->id,
                    'tanggal' => $p->tanggal->locale('id')->translatedFormat('d M Y'),
                    'jenis' => $p->jenis?->nama ?? '-',
                    'poin' => $p->poin,
                    'keterangan' => $p->keterangan,
                ])->values(),
                'pembinaan' => $riwayatPembinaan->map(fn (PembinaanBk $b) => [
                    'id' => $b->id,
                    'tanggal' => $b->tanggal->toDateString(),
                    'label_tanggal' => $b->tanggal->locale('id')->translatedFormat('d M Y'),
                    'sp' => $b->tingkatSp?->nama,
                    'catatan' => $b->catatan,
                    'status' => $b->status,
                    'konselor' => $b->konselor?->nama ?? '-',
                ])->values(),
            ];
        })->values();

        return Inertia::render('Bk/Dashboard', [
            'rows' => $rows,
            'tingkatSp' => $this->rekap->tingkatSp()->map(fn ($t) => ['id' => $t->id, 'nama' => $t->nama, 'ambang_poin' => $t->ambang_poin]),
            'stats' => [
                'total' => $rows->count(),
                'belum' => $rows->where('status_pembinaan', 'belum')->count(),
                'proses' => $rows->where('status_pembinaan', 'proses')->count(),
                'selesai' => $rows->where('status_pembinaan', 'selesai')->count(),
            ],
        ]);
    }

    public function storePembinaan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'siswa_id' => ['required', 'exists:siswa,id'],
            'tingkat_sp_id' => ['required', 'exists:tingkat_sp,id'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'catatan' => ['required', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['proses', 'selesai'])],
        ]);

        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');

        $total = (int) ($this->rekap->totalPerSiswa($ta->id, [(int) $validated['siswa_id']])[(int) $validated['siswa_id']] ?? 0);
        $sp = TingkatSp::findOrFail($validated['tingkat_sp_id']);

        abort_unless($total >= $sp->ambang_poin, 422, 'Poin siswa belum mencapai ambang tingkat SP tersebut.');

        PembinaanBk::create([
            ...$validated,
            'tahun_ajaran_id' => $ta->id,
            'bk_user_id' => auth()->id(),
        ]);

        return back()->with('success', 'Catatan pembinaan disimpan.');
    }

    public function updatePembinaan(Request $request, PembinaanBk $pembinaan): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'catatan' => ['required', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['proses', 'selesai'])],
        ]);

        $pembinaan->update($validated);

        return back()->with('success', 'Catatan pembinaan diperbarui.');
    }
}
