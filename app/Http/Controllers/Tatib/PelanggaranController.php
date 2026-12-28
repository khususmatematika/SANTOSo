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
        ]);

        $ta = TahunAjaran::aktif();
        $taId = $ta?->id ?? 0;

        $dari = $request->query('dari');
        $sampai = $request->query('sampai');
        $kelasId = $request->query('kelas');
        $jenisId = $request->query('jenis');
        $cari = trim((string) $request->query('cari', ''));

        $riwayat = PelanggaranSiswa::with(['siswa', 'jenis', 'pencatat'])
            ->where('tahun_ajaran_id', $taId)
            ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->when($jenisId, fn ($q) => $q->where('jenis_pelanggaran_id', (int) $jenisId))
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

        return Inertia::render('Tatib/Pelanggaran/Index', [
            'riwayat' => $riwayat,
            'rekap' => $rekap,
            'filters' => ['dari' => $dari, 'sampai' => $sampai, 'kelas' => $kelasId, 'jenis' => $jenisId, 'cari' => $cari],
            'kelasList' => $ta ? $this->kelasService->kelasReguler($ta->id)->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama_kelas])->values() : [],
            'jenisList' => JenisPelanggaran::orderBy('kode')->get(['id', 'kode', 'nama', 'kategori', 'poin', 'aktif']),
            'tingkatSp' => $tingkat->map(fn ($t) => ['id' => $t->id, 'nama' => $t->nama, 'ambang_poin' => $t->ambang_poin]),
        ]);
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

        $sebelum = $this->rekap->totalPerSiswa($ta->id, $siswaIds);

        foreach ($siswaIds as $siswaId) {
            PelanggaranSiswa::create([
                'tahun_ajaran_id' => $ta->id,
                'semester' => $ta->semester_aktif,
                'siswa_id' => $siswaId,
                'jenis_pelanggaran_id' => $jenis->id,
                'tanggal' => $validated['tanggal'],
                'poin' => $jenis->poin,
                'keterangan' => $validated['keterangan'] ?? null,
                'dicatat_oleh' => auth()->id(),
            ]);
        }

        // Beri tahu tatib bila ada siswa yang baru saja mencapai/melampaui ambang SP.
        $tingkat = $this->rekap->tingkatSp();
        $sesudah = $this->rekap->totalPerSiswa($ta->id, $siswaIds);
        $namaSiswa = Siswa::whereIn('id', $siswaIds)->pluck('nama', 'id');
        $peringatan = [];

        foreach ($siswaIds as $siswaId) {
            $levelLama = $this->rekap->levelUntuk((int) ($sebelum[$siswaId] ?? 0), $tingkat);
            $levelBaru = $this->rekap->levelUntuk((int) ($sesudah[$siswaId] ?? 0), $tingkat);

            if ($levelBaru && $levelBaru->id !== $levelLama?->id) {
                $peringatan[] = "{$namaSiswa[$siswaId]} mencapai {$levelBaru->nama} ({$sesudah[$siswaId]} poin)";
            }
        }

        $pesan = count($siswaIds).' pelanggaran dicatat.';

        if ($peringatan) {
            $pesan .= ' Perhatian: '.implode('; ', $peringatan).'.';
        }

        return back()->with('success', $pesan);
    }

    public function destroy(PelanggaranSiswa $pelanggaran): RedirectResponse
    {
        $pelanggaran->delete();

        return back()->with('success', 'Catatan pelanggaran dihapus.');
    }
}
