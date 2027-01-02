<?php

namespace App\Http\Controllers\Tatib;

use App\Http\Controllers\Controller;
use App\Models\IzinSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\Akademik\KelasService;
use App\Services\Jurnal\IzinSiswaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Buku tamu perizinan: orang tua/wali melapor siswa sakit atau izin. */
class BukuTamuController extends Controller
{
    public function __construct(
        private readonly KelasService $kelasService,
        private readonly IzinSiswaService $izin,
    ) {
    }

    public function index(Request $request): Response
    {
        $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'jenis' => ['nullable', 'in:sakit,izin'],
        ]);

        $ta = TahunAjaran::aktif();
        $taId = $ta?->id ?? 0;
        $dari = $request->query('dari', today()->subDays(13)->toDateString());
        $sampai = $request->query('sampai', today()->toDateString());
        $jenis = $request->query('jenis');
        $cari = trim((string) $request->query('cari', ''));

        $paginator = IzinSiswa::with(['siswa', 'pencatat'])
            ->where('tahun_ajaran_id', $taId)
            ->whereDate('created_at', '>=', $dari)
            ->whereDate('created_at', '<=', $sampai)
            ->when($jenis, fn ($q) => $q->where('jenis', $jenis))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nama_tamu', 'like', "%{$cari}%")
                ->orWhereHas('siswa', fn ($s) => $s->where('nama', 'like', "%{$cari}%")->orWhere('nis', 'like', "%{$cari}%"))))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $peta = $this->kelasService->petaKelasReguler($paginator->getCollection()->pluck('siswa_id')->unique()->all(), $taId);

        $paginator->through(fn (IzinSiswa $i) => [
            'id' => $i->id,
            'waktu' => $i->created_at->locale('id')->translatedFormat('d M Y, H:i'),
            'nama_tamu' => $i->nama_tamu,
            'status_tamu' => IzinSiswa::STATUS_TAMU[$i->status_tamu] ?? $i->status_tamu,
            'siswa_nama' => $i->siswa?->nama ?? '-',
            'siswa_nis' => $i->siswa?->nis ?? '-',
            'kelas' => $peta[$i->siswa_id] ?? '-',
            'jenis' => $i->jenis,
            'keterangan' => $i->keterangan,
            'tanggal_mulai' => $i->tanggal_mulai->locale('id')->translatedFormat('d M Y'),
            'tanggal_selesai' => $i->tanggal_selesai->locale('id')->translatedFormat('d M Y'),
            'satu_hari' => $i->tanggal_mulai->equalTo($i->tanggal_selesai),
            'pencatat' => $i->pencatat?->nama ?? '-',
        ]);

        return Inertia::render('Tatib/BukuTamu/Index', [
            'izin' => $paginator,
            'filters' => ['dari' => $dari, 'sampai' => $sampai, 'jenis' => $jenis, 'cari' => $cari],
            'statusTamu' => collect(IzinSiswa::STATUS_TAMU)->map(fn ($label, $kode) => ['kode' => $kode, 'label' => $label])->values(),
            'hariIni' => today()->toDateString(),
        ]);
    }

    /** Seluruh data (sesuai filter) untuk dicetak. */
    public function cetak(Request $request): JsonResponse|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $request->validate(['dari' => ['nullable', 'date_format:Y-m-d'], 'sampai' => ['nullable', 'date_format:Y-m-d'], 'jenis' => ['nullable', 'in:sakit,izin']]);
        $taId = TahunAjaran::aktif()?->id ?? 0;
        $dari = $request->query('dari', today()->subDays(13)->toDateString());
        $sampai = $request->query('sampai', today()->toDateString());
        $cari = trim((string) $request->query('cari', ''));

        $rows = IzinSiswa::with(['siswa', 'pencatat'])->where('tahun_ajaran_id', $taId)
            ->whereDate('created_at', '>=', $dari)->whereDate('created_at', '<=', $sampai)
            ->when($request->query('jenis'), fn ($q, $j) => $q->where('jenis', $j))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nama_tamu', 'like', "%{$cari}%")
                ->orWhereHas('siswa', fn ($s) => $s->where('nama', 'like', "%{$cari}%")->orWhere('nis', 'like', "%{$cari}%"))))
            ->orderBy('id')->limit(1000)->get();
        $peta = $this->kelasService->petaKelasReguler($rows->pluck('siswa_id')->unique()->all(), $taId);

        $periode = \Carbon\Carbon::parse($dari)->locale('id')->translatedFormat('d M Y').' s.d. '.\Carbon\Carbon::parse($sampai)->locale('id')->translatedFormat('d M Y');

        if ($request->query('format') === 'xlsx') {
            return \App\Support\ExcelDaftar::unduh('buku-tamu-perizinan-'.$dari.'_'.$sampai.'.xlsx', 'Buku Tamu Perizinan Siswa', 'Periode '.$periode,
                ['Waktu Kunjungan', 'Nama Tamu', 'Status Tamu', 'Nama Siswa', 'Kelas', 'Status', 'Tanggal Izin', 'Keterangan', 'Petugas'],
                $rows->map(fn (IzinSiswa $i) => [
                    $i->created_at->format('d-m-Y H:i'), $i->nama_tamu, IzinSiswa::STATUS_TAMU[$i->status_tamu] ?? $i->status_tamu,
                    $i->siswa?->nama ?? '-', $peta[$i->siswa_id] ?? '-', $i->jenis === 'sakit' ? 'Sakit' : 'Izin',
                    $i->tanggal_mulai->format('d-m-Y').($i->tanggal_mulai->equalTo($i->tanggal_selesai) ? '' : ' s.d. '.$i->tanggal_selesai->format('d-m-Y')),
                    $i->keterangan ?? '', $i->pencatat?->nama ?? '-',
                ]), 'Buku Tamu Perizinan');
        }

        return response()->json([
            'periode' => $periode,
            'baris' => $rows->map(fn (IzinSiswa $i) => [
                'waktu' => $i->created_at->locale('id')->translatedFormat('d M Y H:i'),
                'tamu' => $i->nama_tamu.' ('.(IzinSiswa::STATUS_TAMU[$i->status_tamu] ?? $i->status_tamu).')',
                'siswa' => ($i->siswa?->nama ?? '-').' / '.($peta[$i->siswa_id] ?? '-'),
                'jenis' => $i->jenis === 'sakit' ? 'Sakit' : 'Izin',
                'tanggal' => $i->tanggal_mulai->locale('id')->translatedFormat('d M Y').($i->tanggal_mulai->equalTo($i->tanggal_selesai) ? '' : ' s.d. '.$i->tanggal_selesai->locale('id')->translatedFormat('d M Y')),
                'keterangan' => $i->keterangan ?? '-',
                'petugas' => $i->pencatat?->nama ?? '-',
            ])->values(),
        ]);
    }

    /** Pencarian siswa aktif untuk formulir (nama atau NIS). */
    public function cariSiswa(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $ta = TahunAjaran::aktif();
        $siswa = Siswa::where('status', 'aktif')
            ->where(fn ($w) => $w->where('nama', 'like', "%{$q}%")->orWhere('nis', 'like', "%{$q}%"))
            ->orderBy('nama')
            ->limit(15)
            ->get(['id', 'nama', 'nis']);

        $peta = $ta ? $this->kelasService->petaKelasReguler($siswa->pluck('id')->all(), $ta->id) : [];

        return response()->json($siswa->map(fn ($s) => ['id' => $s->id, 'nama' => $s->nama, 'nis' => $s->nis, 'kelas' => $peta[$s->id] ?? '-'])->values());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_tamu' => ['required', 'string', 'max:150'],
            'status_tamu' => ['required', Rule::in(array_keys(IzinSiswa::STATUS_TAMU))],
            'siswa_ids' => ['required', 'array', 'min:1', 'max:10'],
            'siswa_ids.*' => ['integer', 'exists:siswa,id'],
            'jenis' => ['required', 'in:sakit,izin'],
            'keterangan' => ['nullable', 'string', 'max:500', Rule::requiredIf($request->input('jenis') === 'izin')],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai', 'before_or_equal:'.\Carbon\Carbon::parse($request->input('tanggal_mulai') ?: today())->addDays(30)->toDateString()],
        ], [
            'keterangan.required' => 'Alasan izin wajib ditulis.',
            'tanggal_selesai.before_or_equal' => 'Rentang izin maksimal 30 hari.',
        ]);

        $ta = TahunAjaran::aktif();

        if (! $ta) {
            return back()->withErrors(['siswa_ids' => 'Belum ada tahun ajaran aktif.']);
        }

        $siswaIds = Siswa::whereIn('id', $validated['siswa_ids'])->where('status', 'aktif')->pluck('id');
        $diperbarui = 0;

        foreach ($siswaIds as $sid) {
            $i = IzinSiswa::create([
                'tahun_ajaran_id' => $ta->id,
                'nama_tamu' => $validated['nama_tamu'],
                'status_tamu' => $validated['status_tamu'],
                'siswa_id' => $sid,
                'jenis' => $validated['jenis'],
                'keterangan' => $validated['keterangan'] ?? null,
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'dicatat_oleh' => auth()->id(),
            ]);

            $diperbarui += $this->izin->terapkan($i);
        }

        $pesan = $siswaIds->count().' perizinan dicatat di buku tamu.';
        if ($diperbarui) {
            $pesan .= " {$diperbarui} data kehadiran di jurnal guru ikut diperbarui.";
        }

        return back()->with('success', $pesan);
    }

    public function destroy(IzinSiswa $izin): RedirectResponse
    {
        $this->izin->cabut($izin);
        $izin->delete();

        return back()->with('success', 'Catatan buku tamu dihapus; kehadiran terkait dikembalikan menjadi hadir.');
    }
}
