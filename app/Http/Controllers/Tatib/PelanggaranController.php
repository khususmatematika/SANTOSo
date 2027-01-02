<?php

namespace App\Http\Controllers\Tatib;

use App\Http\Controllers\Controller;
use App\Models\JenisPelanggaran;
use App\Models\PelanggaranSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\Akademik\KelasService;
use App\Services\Kesiswaan\RekapPoinService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PelanggaranController extends Controller
{
    public function __construct(
        private readonly KelasService $kelasService,
        private readonly RekapPoinService $rekap,
    ) {
    }

    public function index(Request $request): Response
    {
        $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'kelas' => ['nullable', 'integer'],
            'jenis' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:menunggu,pembinaan,diterapkan'],
        ]);

        $ta = TahunAjaran::aktif();
        $taId = $ta?->id ?? 0;

        $dari = $request->query('dari');
        $sampai = $request->query('sampai');
        $kelasId = $request->query('kelas');
        $jenisId = $request->query('jenis');
        $status = $request->query('status');
        $cari = trim((string) $request->query('cari', ''));

        $riwayat = PelanggaranSiswa::with(['siswa', 'jenis', 'pencatat'])
            ->where('tahun_ajaran_id', $taId)
            ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->when($jenisId, fn ($q) => $q->where('jenis_pelanggaran_id', (int) $jenisId))
            ->when($status, fn ($q) => $q->where('status_poin', $status))
            ->when($kelasId, fn ($q) => $q->whereIn('siswa_id', $this->kelasService->idSiswaKelasReguler((int) $kelasId, $taId)))
            ->when($cari !== '', fn ($q) => $q->whereHas('siswa', fn ($s) => $s->where('nama', 'like', "%{$cari}%")->orWhere('nis', 'like', "%{$cari}%")))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $peta = $this->kelasService->petaKelasReguler($riwayat->getCollection()->pluck('siswa_id')->unique()->all(), $taId);

        $riwayat->through(fn (PelanggaranSiswa $p) => [
            'id' => $p->id,
            'tanggal' => $p->tanggal->locale('id')->translatedFormat('d M Y'),
            'siswa_nama' => $p->siswa?->nama ?? '-',
            'siswa_nis' => $p->siswa?->nis ?? '-',
            'kelas' => $peta[$p->siswa_id] ?? '-',
            'jenis' => $p->jenis?->nama ?? '-',
            'kategori' => $p->jenis?->kategori,
            'poin' => $p->poin,
            'status_poin' => $p->status_poin,
            'urutan_ke' => $p->urutan_ke,
            'dikonfirmasi' => $p->dikonfirmasi_at ? $p->dikonfirmasi_at->locale('id')->translatedFormat('d M Y H:i') : null,
            'catatan_konfirmasi' => $p->catatan_konfirmasi,
            'keterangan' => $p->keterangan,
            'pencatat' => $p->pencatat?->nama ?? '-',
        ]);

        // Rekap poin per siswa (hanya yang memiliki poin)
        $tingkat = $this->rekap->tingkatSp();
        $totals = $this->rekap->totalPerSiswa($taId);
        $siswa = Siswa::whereIn('id', $totals->keys())->get()->keyBy('id');
        $petaRekap = $this->kelasService->petaKelasReguler($totals->keys()->all(), $taId);

        $rekap = $totals->map(function (int $total, int $siswaId) use ($siswa, $tingkat, $petaRekap) {
            $s = $siswa->get($siswaId);

            if (! $s) {
                return null;
            }

            $sp = $this->rekap->levelUntuk($total, $tingkat);

            return [
                'id' => $s->id,
                'nama' => $s->nama,
                'nis' => $s->nis,
                'kelas' => $petaRekap[$s->id] ?? '-',
                'total' => $total,
                'sp' => $sp?->nama,
            ];
        })->filter()->sortByDesc('total')->values();

        return Inertia::render('Tatib/Pelanggaran/Index', app(LaporanSiswaController::class)->data($request, $taId) + [
            'riwayat' => $riwayat,
            'rekap' => $rekap,
            'filters' => ['dari' => $dari, 'sampai' => $sampai, 'kelas' => $kelasId, 'jenis' => $jenisId, 'status' => $status, 'cari' => $cari],
            'ambang' => (int) config('santoso.ambang_poin_berulang', 3),
            'menunggu' => PelanggaranSiswa::where('tahun_ajaran_id', $taId)->where('status_poin', PelanggaranSiswa::POIN_MENUNGGU)->count(),
            'kelasList' => $ta ? $this->kelasService->kelasReguler($ta->id)->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama_kelas])->values() : [],
            'jenisList' => JenisPelanggaran::orderBy('kode')->get(['id', 'kode', 'nama', 'kategori', 'poin', 'aktif']),
            'tingkatSp' => $tingkat->map(fn ($t) => ['id' => $t->id, 'nama' => $t->nama, 'ambang_poin' => $t->ambang_poin]),
        ]);
    }

    /** Unduh Excel rekap poin seluruh siswa (tahun ajaran aktif). */
    public function rekapUnduh(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');

        $tingkat = $this->rekap->tingkatSp();
        $totals = $this->rekap->totalPerSiswa($ta->id);
        $siswa = Siswa::whereIn('id', $totals->keys())->get()->keyBy('id');
        $peta = $this->kelasService->petaKelasReguler($totals->keys()->all(), $ta->id);
        $jumlah = PelanggaranSiswa::where('tahun_ajaran_id', $ta->id)->whereIn('siswa_id', $totals->keys())->selectRaw('siswa_id, COUNT(*) as n')->groupBy('siswa_id')->pluck('n', 'siswa_id');

        $baris = $totals->map(function (int $total, int $id) use ($siswa, $peta, $tingkat, $jumlah) {
            $s = $siswa->get($id);

            return $s ? [$s->nama, (string) $s->nis, $peta[$id] ?? '-', (int) ($jumlah[$id] ?? 0), $total, $this->rekap->levelUntuk($total, $tingkat)?->nama ?? '-'] : null;
        })->filter()->sortByDesc(fn ($r) => $r[4])->values();

        return \App\Support\ExcelDaftar::unduh('rekap-poin-siswa.xlsx', 'Rekap Poin Pelanggaran Siswa', 'Tahun ajaran '.$ta->nama,
            ['Nama', 'NIS', 'Kelas', 'Jumlah Pelanggaran', 'Total Poin', 'Tingkat SP'], $baris, 'Rekap Poin');
    }

    /** Riwayat pelanggaran siswa terpilih (tahun ajaran aktif), untuk ditampilkan saat mencatat pelanggaran baru. */
    public function riwayatSiswa(Request $request): \Illuminate\Http\JsonResponse
    {
        $ids = collect((array) $request->query('siswa_ids', []))->map(fn ($v) => (int) $v)->filter()->unique()->take(100)->values();
        $ta = TahunAjaran::aktif();

        if ($ids->isEmpty() || ! $ta) {
            return response()->json([]);
        }

        $siswa = Siswa::whereIn('id', $ids)->pluck('nama', 'id');
        $semua = PelanggaranSiswa::with('jenis')
            ->where('tahun_ajaran_id', $ta->id)
            ->whereIn('siswa_id', $ids)
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->get()
            ->groupBy('siswa_id');

        return response()->json($ids->map(function ($id) use ($siswa, $semua) {
            $baris = $semua->get($id, collect());

            return [
                'siswa_id' => $id,
                'nama' => $siswa[$id] ?? '-',
                'jumlah' => $baris->count(),
                'per_jenis' => $baris->countBy('jenis_pelanggaran_id'),
                'riwayat' => $baris->map(fn (PelanggaranSiswa $p) => [
                    'id' => $p->id,
                    'tanggal' => $p->tanggal->locale('id')->translatedFormat('d M Y'),
                    'kode' => $p->jenis?->kode,
                    'jenis' => $p->jenis?->nama ?? '-',
                    'poin' => $p->poin,
                    'status_poin' => $p->status_poin,
                    'urutan_ke' => $p->urutan_ke,
                ])->values(),
            ];
        })->values());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'siswa_ids' => ['required', 'array', 'min:1', 'max:100'],
            'siswa_ids.*' => ['integer', 'exists:siswa,id'],
            'jenis_pelanggaran_id' => ['required', 'exists:jenis_pelanggaran,id'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        $ta = TahunAjaran::aktif();

        if (! $ta) {
            return back()->withErrors(['siswa_ids' => 'Belum ada tahun ajaran aktif.']);
        }

        $jenis = JenisPelanggaran::findOrFail($validated['jenis_pelanggaran_id']);

        if (! $jenis->aktif) {
            return back()->withErrors(['jenis_pelanggaran_id' => 'Jenis pelanggaran ini sudah dinonaktifkan.']);
        }

        $siswaIds = Siswa::whereIn('id', $validated['siswa_ids'])->where('status', 'aktif')->pluck('id')->all();

        $ambang = max(1, (int) config('santoso.ambang_poin_berulang', 3));
        $pembinaan = 0;
        $menunggu = 0;

        $layanan = app(\App\Services\Kesiswaan\PelanggaranService::class);

        foreach ($siswaIds as $siswaId) {
            $baris = $layanan->catat((int) $siswaId, $jenis, $ta, $validated['tanggal'], $validated['keterangan'] ?? null, auth()->id());
            $baris->status_poin === PelanggaranSiswa::POIN_MENUNGGU ? $menunggu++ : $pembinaan++;
        }

        $pesan = count($siswaIds).' pelanggaran dicatat.';

        if ($pembinaan) {
            $pesan .= " {$pembinaan} masuk pembinaan (poin belum diterapkan).";
        }

        if ($menunggu) {
            $pesan .= " {$menunggu} sudah pelanggaran ke-{$ambang} atau lebih dan menunggu konfirmasi poin dari tatib.";
            $this->beritahuTatib($menunggu);
        }

        return back()->with('success', $pesan);
    }

    /** Tatib memutuskan: terapkan poin atau tetap pembinaan. */
    public function konfirmasi(Request $request, PelanggaranSiswa $pelanggaran): RedirectResponse
    {
        $validated = $request->validate([
            'keputusan' => ['required', 'in:terapkan,pembinaan'],
            'catatan' => ['nullable', 'string', 'max:250'],
        ]);

        $tingkat = $this->rekap->tingkatSp();
        $sebelum = (int) ($this->rekap->totalPerSiswa($pelanggaran->tahun_ajaran_id, [$pelanggaran->siswa_id])[$pelanggaran->siswa_id] ?? 0);

        $pelanggaran->update([
            'status_poin' => $validated['keputusan'] === 'terapkan' ? PelanggaranSiswa::POIN_DITERAPKAN : PelanggaranSiswa::POIN_PEMBINAAN,
            'dikonfirmasi_oleh' => auth()->id(),
            'dikonfirmasi_at' => now(),
            'catatan_konfirmasi' => $validated['catatan'] ?? null,
        ]);

        if ($validated['keputusan'] === 'pembinaan') {
            return back()->with('success', 'Poin tidak diterapkan; pelanggaran tetap tercatat sebagai pembinaan.');
        }

        $sesudah = (int) ($this->rekap->totalPerSiswa($pelanggaran->tahun_ajaran_id, [$pelanggaran->siswa_id])[$pelanggaran->siswa_id] ?? 0);
        $lama = $this->rekap->levelUntuk($sebelum, $tingkat);
        $baru = $this->rekap->levelUntuk($sesudah, $tingkat);
        $pesan = "Poin {$pelanggaran->poin} diterapkan (total {$sesudah}).";

        if ($baru && $baru->id !== $lama?->id) {
            $pesan .= ' Perhatian: '.($pelanggaran->siswa?->nama ?? 'Siswa')." mencapai {$baru->nama}.";
        }

        return back()->with('success', $pesan);
    }

    private function beritahuTatib(int $jumlah): void
    {
        try {
            foreach (\App\Models\User::role('tatib')->get() as $u) {
                if ($u->id === auth()->id()) {
                    continue;
                }
                \App\BankSoal\Support\Notify::to($u, 'Poin pelanggaran menunggu konfirmasi', "{$jumlah} pelanggaran berulang menunggu keputusan poin dari tatib.", route('tatib.pelanggaran.index', ['status' => 'menunggu']), 'info');
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function destroy(PelanggaranSiswa $pelanggaran): RedirectResponse
    {
        $pelanggaran->delete();

        return back()->with('success', 'Catatan pelanggaran dihapus.');
    }
}
