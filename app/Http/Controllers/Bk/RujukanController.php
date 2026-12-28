<?php

namespace App\Http\Controllers\Bk;

use App\Http\Controllers\Controller;
use App\Models\PenangananBk;
use App\Models\RujukanBkWali;
use App\Models\Siswa;
use App\Models\SesiKonselingBk;
use App\Models\TahunAjaran;
use App\Services\Akademik\KelasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** BK menangani siswa yang dirujuk wali kelas lewat jurnal pembinaan. */
class RujukanController extends Controller
{
    public function __construct(private readonly KelasService $kelasService)
    {
    }

    public function index(): Response
    {
        $ta = TahunAjaran::aktif();

        $semua = PenangananBk::with(['siswa', 'jurnal.guru.user', 'jurnal.kelas', 'sesi', 'konselor'])
            ->where('tahun_ajaran_id', $ta?->id)
            ->orderByRaw("FIELD(status, 'baru', 'diproses', 'selesai')")
            ->latest('id')
            ->get()
            ->map(fn (PenangananBk $p) => [
                'id' => $p->id,
                'status' => $p->status,
                'status_label' => PenangananBk::STATUS[$p->status],
                'siswa_nama' => $p->siswa?->nama,
                'siswa_nis' => $p->siswa?->nis,
                'kelas' => $p->jurnal?->kelas?->nama_kelas,
                'kelas_id' => $p->jurnal?->kelas_reguler_id,
                'siswa_id' => $p->siswa_id,
                'wali' => $p->jurnal?->guru?->user?->nama,
                'tanggal_rujuk' => $p->created_at?->locale('id')->translatedFormat('d M Y'),
                'konselor' => $p->konselor?->nama,
                'topik' => $p->jurnal?->topik,
                'uraian' => $p->jurnal?->uraian,
                'tindakan_wali' => $p->jurnal?->tindakan,
                'tindak_lanjut_wali' => $p->jurnal?->tindak_lanjut,
                'ringkasan_wali' => $p->ringkasan_wali,
                'sesi' => $p->sesi->map(fn (SesiKonselingBk $s) => [
                    'id' => $s->id,
                    'tanggal' => $s->tanggal->locale('id')->translatedFormat('d M Y'),
                    'catatan' => $s->catatan,
                    'tindak_lanjut' => $s->tindak_lanjut,
                ])->values(),
            ]);

        return Inertia::render('Bk/Rujukan/Index', [
            'baru' => $semua->where('status', 'baru')->values(),
            'diproses' => $semua->where('status', 'diproses')->values(),
            'selesai' => $semua->where('status', 'selesai')->values(),
            'tahunAjaran' => $ta,
            'kelasList' => $ta
                ? $this->kelasService->kelasReguler($ta->id)->map(fn ($k) => [
                    'id' => $k->id,
                    'nama' => $k->nama_kelas,
                    'wali' => $k->waliKelas?->user?->nama,
                ])->values()
                : [],
            'keWali' => RujukanBkWali::with(['siswa', 'kelas.waliKelas.user', 'konselor'])
                ->where('tahun_ajaran_id', $ta?->id)
                ->latest('id')
                ->limit(100)
                ->get()
                ->map(fn (RujukanBkWali $r) => [
                    'id' => $r->id,
                    'siswa_nama' => $r->siswa?->nama,
                    'kelas' => $r->kelas?->nama_kelas,
                    'wali' => $r->kelas?->waliKelas?->user?->nama,
                    'konselor' => $r->konselor?->nama,
                    'pesan' => $r->pesan,
                    'status' => $r->status,
                    'status_label' => RujukanBkWali::STATUS[$r->status],
                    'tanggapan' => $r->tanggapan_wali,
                    'tanggal' => $r->created_at?->locale('id')->translatedFormat('d M Y'),
                    'milik_saya' => $r->bk_user_id === auth()->id(),
                ]),
        ]);
    }

    /** BK merujuk/merekomendasikan siswa kepada wali kelasnya. */
    public function keWali(Request $request): RedirectResponse
    {
        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');

        $v = $request->validate([
            'kelas_reguler_id' => ['required', 'exists:kelas_reguler,id'],
            'siswa_id' => ['required', 'integer', 'exists:siswa,id'],
            'penanganan_bk_id' => ['nullable', 'integer', 'exists:penanganan_bk,id'],
            'pesan' => ['required', 'string', 'max:3000'],
        ], ['pesan.required' => 'Pesan untuk wali kelas wajib diisi.', 'siswa_id.required' => 'Pilih siswa.']);

        $kelas = \App\Models\KelasReguler::findOrFail($v['kelas_reguler_id']);
        abort_unless($kelas->tahun_ajaran_id === $ta->id, 422, 'Kelas bukan pada tahun ajaran aktif.');
        abort_unless($kelas->wali_kelas_id, 422, 'Kelas ini belum memiliki wali kelas.');

        $idSiswa = $this->kelasService->idSiswaKelasReguler($kelas->id, $ta->id);
        abort_unless(in_array((int) $v['siswa_id'], array_map('intval', $idSiswa), true), 422, 'Siswa bukan anggota kelas tersebut.');

        RujukanBkWali::create([
            'tahun_ajaran_id' => $ta->id,
            'siswa_id' => $v['siswa_id'],
            'kelas_reguler_id' => $kelas->id,
            'bk_user_id' => $request->user()->id,
            'penanganan_bk_id' => $v['penanganan_bk_id'] ?? null,
            'pesan' => $v['pesan'],
        ]);

        return back()->with('success', 'Rujukan dikirim ke wali kelas.');
    }

    public function hapusKeWali(Request $request, RujukanBkWali $rujukan): RedirectResponse
    {
        abort_unless($rujukan->bk_user_id === $request->user()->id, 403);
        abort_unless($rujukan->status === 'baru', 422, 'Rujukan sudah ditanggapi wali kelas.');

        $rujukan->delete();

        return back()->with('success', 'Rujukan ke wali kelas dibatalkan.');
    }

    public function terima(Request $request, PenangananBk $penanganan): RedirectResponse
    {
        abort_unless($penanganan->status === 'baru', 422);

        $penanganan->update(['status' => 'diproses', 'bk_user_id' => $request->user()->id, 'diterima_at' => now()]);

        return back()->with('success', 'Rujukan diterima.');
    }

    public function sesi(Request $request, PenangananBk $penanganan): RedirectResponse
    {
        abort_if($penanganan->status === 'selesai', 422, 'Penanganan sudah selesai. Buka kembali untuk menambah sesi.');

        $v = $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'catatan' => ['required', 'string', 'max:3000'],
            'tindak_lanjut' => ['nullable', 'string', 'max:3000'],
        ], ['catatan.required' => 'Catatan konseling wajib diisi.']);

        SesiKonselingBk::create([...$v, 'penanganan_bk_id' => $penanganan->id, 'bk_user_id' => $request->user()->id]);

        if ($penanganan->status === 'baru') {
            $penanganan->update(['status' => 'diproses', 'bk_user_id' => $request->user()->id, 'diterima_at' => now()]);
        }

        return back()->with('success', 'Sesi konseling dicatat.');
    }

    public function selesai(Request $request, PenangananBk $penanganan): RedirectResponse
    {
        abort_unless($penanganan->status === 'diproses', 422);

        $v = $request->validate(['ringkasan_wali' => ['nullable', 'string', 'max:2000']]);

        $penanganan->update(['status' => 'selesai', 'ringkasan_wali' => $v['ringkasan_wali'] ?? null, 'selesai_at' => now()]);

        return back()->with('success', 'Penanganan ditandai selesai.');
    }

    public function bukaKembali(PenangananBk $penanganan): RedirectResponse
    {
        abort_unless($penanganan->status === 'selesai', 422);

        $penanganan->update(['status' => 'diproses', 'selesai_at' => null]);

        return back()->with('success', 'Penanganan dibuka kembali.');
    }
}
