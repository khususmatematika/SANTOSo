<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\JurnalPembinaanWali;
use App\Models\KelasReguler;
use App\Models\PenangananBk;
use App\Models\RujukanBkWali;
use App\Models\PengaturanCetak;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\Akademik\KelasService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Jurnal pembinaan siswa oleh wali kelas (individu atau klasikal). */
class PembinaanWaliController extends Controller
{
    public function __construct(private readonly KelasService $kelasService)
    {
    }

    public function index(Request $request): Response
    {
        $ta = TahunAjaran::aktif();
        $guru = auth()->user()->guru;
        $kelas = $this->kelasWali($ta);

        $request->validate([
            'siswa' => ['nullable', 'integer'],
            'bidang' => ['nullable', Rule::in(array_keys(JurnalPembinaanWali::BIDANG))],
            'status' => ['nullable', Rule::in(array_keys(JurnalPembinaanWali::STATUS))],
        ]);

        $jurnal = JurnalPembinaanWali::with(['siswa', 'penangananBk'])
            ->where('guru_id', $guru?->id)
            ->where('tahun_ajaran_id', $ta?->id)
            ->when($request->query('siswa'), fn ($q, $v) => $q->where('siswa_id', $v))
            ->when($request->query('bidang'), fn ($q, $v) => $q->where('bidang', $v))
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get()
            ->map(fn (JurnalPembinaanWali $j) => [
                'id' => $j->id,
                'tanggal' => $j->tanggal->toDateString(),
                'label_tanggal' => $j->tanggal->locale('id')->translatedFormat('d M Y'),
                'sasaran' => $j->sasaran,
                'siswa_id' => $j->siswa_id,
                'siswa_nama' => $j->siswa?->nama,
                'bidang' => $j->bidang,
                'bidang_label' => JurnalPembinaanWali::BIDANG[$j->bidang],
                'topik' => $j->topik,
                'uraian' => $j->uraian,
                'tindakan' => $j->tindakan,
                'tindak_lanjut' => $j->tindak_lanjut,
                'status' => $j->status,
                'status_label' => JurnalPembinaanWali::STATUS[$j->status],
                'bk' => $j->penangananBk ? [
                    'status' => $j->penangananBk->status,
                    'status_label' => PenangananBk::STATUS[$j->penangananBk->status],
                    'ringkasan' => $j->penangananBk->ringkasan_wali,
                ] : null,
            ]);

        return Inertia::render('Guru/Pembinaan/Index', [
            'rujukanBk' => $kelas
                ? RujukanBkWali::with(['siswa', 'konselor'])
                    ->where('kelas_reguler_id', $kelas->id)
                    ->orderByRaw("FIELD(status, 'baru', 'ditindaklanjuti')")
                    ->latest('id')
                    ->limit(50)
                    ->get()
                    ->map(fn (RujukanBkWali $r) => [
                        'id' => $r->id,
                        'siswa_id' => $r->siswa_id,
                        'siswa_nama' => $r->siswa?->nama,
                        'konselor' => $r->konselor?->nama,
                        'pesan' => $r->pesan,
                        'status' => $r->status,
                        'tanggapan' => $r->tanggapan_wali,
                        'tanggal' => $r->created_at?->locale('id')->translatedFormat('d M Y'),
                    ])
                : [],
            'jurnal' => $jurnal,
            'kelas' => $kelas ? ['id' => $kelas->id, 'nama' => $kelas->nama_kelas] : null,
            'siswaList' => $this->siswaKelas($kelas, $ta),
            'opsi' => ['bidang' => JurnalPembinaanWali::BIDANG, 'status' => JurnalPembinaanWali::STATUS],
            'filters' => [
                'siswa' => $request->query('siswa', ''),
                'bidang' => $request->query('bidang', ''),
                'status' => $request->query('status', ''),
            ],
            'tahunAjaran' => $ta,
            'bulanIni' => today()->format('Y-m'),
        ]);
    }

    /** Wali kelas menandai rujukan dari BK sudah ditindaklanjuti. */
    public function tanggapiRujukanBk(Request $request, RujukanBkWali $rujukan): RedirectResponse
    {
        $kelas = $this->kelasWali(TahunAjaran::aktif());
        abort_unless($kelas && $rujukan->kelas_reguler_id === $kelas->id, 403);

        $v = $request->validate(['tanggapan' => ['required', 'string', 'max:3000']], ['tanggapan.required' => 'Tuliskan tindak lanjut Anda.']);

        $rujukan->update(['status' => 'ditindaklanjuti', 'tanggapan_wali' => $v['tanggapan'], 'ditindaklanjuti_at' => now()]);

        return back()->with('success', 'Tanggapan terkirim ke guru BK.');
    }

    public function store(Request $request): RedirectResponse
    {
        [$ta, $kelas] = $this->konteks();
        $data = $this->validasi($request, $ta, $kelas);

        $jurnal = JurnalPembinaanWali::create([
            ...$data,
            'tahun_ajaran_id' => $ta->id,
            'semester' => $ta->semester_aktif,
            'guru_id' => auth()->user()->guru->id,
            'kelas_reguler_id' => $kelas->id,
        ]);

        $this->sinkronRujukan($jurnal);

        return back()->with('success', $jurnal->status === 'rujuk_bk' ? 'Jurnal disimpan dan siswa dirujuk ke BK.' : 'Jurnal pembinaan disimpan.');
    }

    public function update(Request $request, JurnalPembinaanWali $pembinaan): RedirectResponse
    {
        abort_unless($pembinaan->guru_id === auth()->user()->guru?->id, 403);

        [$ta, $kelas] = $this->konteks();
        $pembinaan->update($this->validasi($request, $ta, $kelas));
        $this->sinkronRujukan($pembinaan->refresh());

        return back()->with('success', 'Jurnal pembinaan diperbarui.');
    }

    public function destroy(JurnalPembinaanWali $pembinaan): RedirectResponse
    {
        abort_unless($pembinaan->guru_id === auth()->user()->guru?->id, 403);

        $pembinaan->delete();

        return back()->with('success', 'Jurnal pembinaan dihapus.');
    }

    public function cetak(Request $request)
    {
        $request->validate(['bulan' => ['required', 'date_format:Y-m']]);

        $ta = TahunAjaran::aktif();
        $guru = auth()->user()->guru;
        $kelas = $this->kelasWali($ta);
        $awal = Carbon::createFromFormat('Y-m-d', $request->query('bulan').'-01')->startOfMonth();

        $baris = JurnalPembinaanWali::with('siswa')
            ->where('guru_id', $guru?->id)
            ->where('tahun_ajaran_id', $ta?->id)
            ->whereBetween('tanggal', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()])
            ->orderBy('tanggal')
            ->get()
            ->values()
            ->map(fn (JurnalPembinaanWali $j, int $i) => [
                'no' => $i + 1,
                'tanggal' => $j->tanggal->locale('id')->translatedFormat('d F Y'),
                'sasaran' => $j->sasaran === 'klasikal' ? 'Seluruh kelas' : ($j->siswa?->nama ?? '-'),
                'bidang' => JurnalPembinaanWali::BIDANG[$j->bidang],
                'topik' => $j->topik,
                'tindakan' => $j->tindakan,
                'tindak_lanjut' => $j->tindak_lanjut,
                'status' => JurnalPembinaanWali::STATUS[$j->status],
            ]);

        $pdf = Pdf::loadView('cetak.pembinaan-wali', [
            'pengaturan' => PengaturanCetak::instance(),
            'guru' => auth()->user()->nama,
            'nip' => $guru?->nip,
            'kelas' => $kelas?->nama_kelas ?? '-',
            'bulanLabel' => $awal->copy()->locale('id')->translatedFormat('F Y'),
            'baris' => $baris,
            'tanggalCetak' => now()->locale('id')->translatedFormat('d F Y'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('jurnal-pembinaan-wali-'.$request->query('bulan').'.pdf');
    }

    /** Rujuk BK membuat antrean penanganan; bila status diubah sebelum BK menerima, antrean dibatalkan. */
    private function sinkronRujukan(JurnalPembinaanWali $jurnal): void
    {
        if ($jurnal->status === 'rujuk_bk' && $jurnal->sasaran === 'individu' && $jurnal->siswa_id) {
            PenangananBk::firstOrCreate(
                ['jurnal_pembinaan_id' => $jurnal->id],
                ['tahun_ajaran_id' => $jurnal->tahun_ajaran_id, 'siswa_id' => $jurnal->siswa_id, 'status' => 'baru'],
            );

            return;
        }

        PenangananBk::where('jurnal_pembinaan_id', $jurnal->id)->where('status', 'baru')->delete();
    }

    private function kelasWali(?TahunAjaran $ta): ?KelasReguler
    {
        $guru = auth()->user()->guru;

        return ($ta && $guru)
            ? KelasReguler::where('tahun_ajaran_id', $ta->id)->where('wali_kelas_id', $guru->id)->orderBy('nama_kelas')->first()
            : null;
    }

    /** @return array{0: TahunAjaran, 1: KelasReguler} */
    private function konteks(): array
    {
        $ta = TahunAjaran::aktif();
        $kelas = $this->kelasWali($ta);
        abort_unless($ta && $kelas, 403, 'Anda bukan wali kelas pada tahun ajaran aktif.');

        return [$ta, $kelas];
    }

    private function siswaKelas(?KelasReguler $kelas, ?TahunAjaran $ta): array
    {
        if (! $kelas || ! $ta) {
            return [];
        }

        $ids = $this->kelasService->idSiswaKelasReguler($kelas->id, $ta->id);

        return Siswa::whereIn('id', $ids ?: [0])->orderBy('nama')->get(['id', 'nama', 'nis'])->toArray();
    }

    private function validasi(Request $request, TahunAjaran $ta, KelasReguler $kelas): array
    {
        $idSiswa = $this->kelasService->idSiswaKelasReguler($kelas->id, $ta->id);

        $v = $request->validate([
            'sasaran' => ['required', Rule::in(['individu', 'klasikal'])],
            'siswa_id' => ['nullable', 'required_if:sasaran,individu', 'integer', Rule::in($idSiswa)],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'bidang' => ['required', Rule::in(array_keys(JurnalPembinaanWali::BIDANG))],
            'topik' => ['required', 'string', 'max:200'],
            'uraian' => ['required', 'string', 'max:3000'],
            'tindakan' => ['required', 'string', 'max:3000'],
            'tindak_lanjut' => ['nullable', 'string', 'max:3000'],
            'status' => ['required', Rule::in(array_keys(JurnalPembinaanWali::STATUS))],
        ], [
            'siswa_id.required_if' => 'Pilih siswa yang dibina.',
            'siswa_id.in' => 'Siswa bukan anggota kelas perwalian Anda.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
            'topik.required' => 'Topik wajib diisi.',
            'uraian.required' => 'Uraian kondisi/masalah wajib diisi.',
            'tindakan.required' => 'Pembinaan yang dilakukan wajib diisi.',
        ]);

        if ($v['status'] === 'rujuk_bk' && $v['sasaran'] === 'klasikal') {
            throw \Illuminate\Validation\ValidationException::withMessages(['status' => 'Rujukan ke BK hanya untuk pembinaan individu.']);
        }

        if ($v['sasaran'] === 'klasikal') {
            $v['siswa_id'] = null;
        }

        return $v;
    }
}
