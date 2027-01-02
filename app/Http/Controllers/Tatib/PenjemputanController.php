<?php

namespace App\Http\Controllers\Tatib;

use App\Http\Controllers\Controller;
use App\Models\IzinSiswa;
use App\Models\PenjemputanSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\Akademik\KelasService;
use App\Services\Jurnal\IzinSiswaService;
use App\Services\Push\PushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Siswa dijemput pulang: izin dicatat tatib, dikonfirmasi piket KBM. */
class PenjemputanController extends Controller
{
    public function __construct(
        private readonly KelasService $kelasService,
        private readonly IzinSiswaService $izin,
    ) {
    }

    public function index(Request $request): Response
    {
        $ta = TahunAjaran::aktif();
        $taId = $ta?->id ?? 0;
        $status = in_array($request->query('status'), ['menunggu', 'disetujui', 'ditolak', 'semua'], true) ? $request->query('status') : 'menunggu';
        $user = $request->user();

        $paginator = PenjemputanSiswa::with(['siswa', 'pengaju', 'pengonfirmasi'])
            ->where('tahun_ajaran_id', $taId)
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE status WHEN 'menunggu' THEN 0 ELSE 1 END")
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        $peta = $this->kelasService->petaKelasReguler($paginator->getCollection()->pluck('siswa_id')->unique()->all(), $taId);

        $paginator->through(fn (PenjemputanSiswa $p) => [
            'id' => $p->id,
            'siswa_nama' => $p->siswa?->nama ?? '-',
            'siswa_nis' => $p->siswa?->nis ?? '-',
            'kelas' => $peta[$p->siswa_id] ?? '-',
            'tanggal' => $p->tanggal->locale('id')->translatedFormat('d M Y'),
            'jam' => substr($p->jam_jemput, 0, 5),
            'alasan_jenis' => $p->alasan_jenis,
            'alasan' => $p->alasan,
            'penjemput' => $p->nama_penjemput.' ('.(IzinSiswa::STATUS_TAMU[$p->status_penjemput] ?? $p->status_penjemput).')',
            'status' => $p->status,
            'pengaju' => $p->pengaju?->nama,
            'pengonfirmasi' => $p->pengonfirmasi?->nama,
            'dikonfirmasi' => $p->dikonfirmasi_at?->locale('id')->translatedFormat('d M Y H:i'),
            'catatan' => $p->catatan_konfirmasi,
        ]);

        return Inertia::render('Tatib/Penjemputan/Index', [
            'daftar' => $paginator,
            'status' => $status,
            'menunggu' => PenjemputanSiswa::where('tahun_ajaran_id', $taId)->where('status', 'menunggu')->count(),
            'bisaAjukan' => $user->hasAnyRole(['tatib', 'admin']),
            'bisaKonfirmasi' => $user->hasAnyRole(['piket', 'admin']),
            'statusTamu' => collect(IzinSiswa::STATUS_TAMU)->only(['orang_tua', 'wali', 'keluarga', 'lainnya'])->map(fn ($l, $k) => ['kode' => $k, 'label' => $l])->values(),
            'hariIni' => today()->toDateString(),
            'jamSekarang' => now()->format('H:i'),
        ]);
    }

    /** Seluruh data (sesuai filter status) untuk dicetak. */
    public function cetak(Request $request): \Illuminate\Http\JsonResponse
    {
        $taId = TahunAjaran::aktif()?->id ?? 0;
        $status = in_array($request->query('status'), ['menunggu', 'disetujui', 'ditolak'], true) ? $request->query('status') : null;

        $rows = PenjemputanSiswa::with(['siswa', 'pengaju', 'pengonfirmasi'])->where('tahun_ajaran_id', $taId)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('tanggal')->orderBy('jam_jemput')->limit(1000)->get();
        $peta = $this->kelasService->petaKelasReguler($rows->pluck('siswa_id')->unique()->all(), $taId);

        return response()->json(['status' => $status ?? 'semua', 'baris' => $rows->map(fn (PenjemputanSiswa $p) => [
            'tanggal' => $p->tanggal->locale('id')->translatedFormat('d M Y'),
            'jam' => substr($p->jam_jemput, 0, 5),
            'siswa' => $p->siswa?->nama ?? '-',
            'nis' => $p->siswa?->nis ?? '-',
            'kelas' => $peta[$p->siswa_id] ?? '-',
            'alasan' => ($p->alasan_jenis === 'sakit' ? 'Sakit' : 'Keperluan').($p->alasan ? ': '.$p->alasan : ''),
            'penjemput' => $p->nama_penjemput.' ('.(IzinSiswa::STATUS_TAMU[$p->status_penjemput] ?? $p->status_penjemput).')',
            'status' => ucfirst($p->status),
            'pengaju' => $p->pengaju?->nama ?? '-',
            'pengonfirmasi' => $p->pengonfirmasi?->nama ?? '-',
        ])->values()]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['tatib', 'admin']), 403);

        $v = $request->validate([
            'siswa_id' => ['required', 'integer', 'exists:siswa,id'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.today()->subDay()->toDateString(), 'before_or_equal:today'],
            'jam_jemput' => ['required', 'date_format:H:i'],
            'alasan_jenis' => ['required', 'in:sakit,keperluan'],
            'alasan' => ['nullable', 'string', 'max:500', Rule::requiredIf($request->input('alasan_jenis') === 'keperluan')],
            'nama_penjemput' => ['required', 'string', 'max:150'],
            'status_penjemput' => ['required', Rule::in(['orang_tua', 'wali', 'keluarga', 'lainnya'])],
        ], ['alasan.required' => 'Tulis keperluan penjemputan.']);

        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');
        abort_unless(Siswa::where('id', $v['siswa_id'])->where('status', 'aktif')->exists(), 422, 'Siswa tidak aktif.');

        $p = PenjemputanSiswa::create($v + ['tahun_ajaran_id' => $ta->id, 'diajukan_oleh' => auth()->id(), 'status' => 'menunggu']);

        $siswa = Siswa::find($v['siswa_id']);
        $this->beritahu(\App\Models\User::role('piket')->get(), 'Siswa dijemput menunggu konfirmasi', ($siswa?->nama ?? 'Siswa').' dijemput pukul '.$v['jam_jemput'].'. Mohon dikonfirmasi piket KBM.', route('penjemputan.index'), 'jemput-'.$p->id);

        return back()->with('success', 'Penjemputan diajukan. Menunggu konfirmasi piket KBM.');
    }

    public function konfirmasi(Request $request, PenjemputanSiswa $penjemputan): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['piket', 'admin']), 403);
        abort_unless($penjemputan->status === 'menunggu', 422, 'Sudah dikonfirmasi.');

        $v = $request->validate([
            'keputusan' => ['required', 'in:setuju,tolak'],
            'catatan' => ['nullable', 'string', 'max:300', Rule::requiredIf($request->input('keputusan') === 'tolak')],
        ], ['catatan.required' => 'Tulis alasan penolakan.']);

        DB::transaction(function () use ($v, $penjemputan) {
            $izinId = null;
            $n = 0;

            if ($v['keputusan'] === 'setuju') {
                $sakit = $penjemputan->alasan_jenis === 'sakit';
                $i = IzinSiswa::create([
                    'tahun_ajaran_id' => $penjemputan->tahun_ajaran_id,
                    'nama_tamu' => $penjemputan->nama_penjemput,
                    'status_tamu' => $penjemputan->status_penjemput,
                    'siswa_id' => $penjemputan->siswa_id,
                    'jenis' => $sakit ? 'sakit' : 'izin',
                    'keterangan' => $sakit ? ($penjemputan->alasan ?: 'Sakit, dijemput pulang') : $penjemputan->alasan,
                    'tanggal_mulai' => $penjemputan->tanggal->toDateString(),
                    'tanggal_selesai' => $penjemputan->tanggal->toDateString(),
                    'jam_mulai' => $penjemputan->jam_jemput,
                    'dicatat_oleh' => auth()->id(),
                ]);
                $izinId = $i->id;
                $n = $this->izin->terapkan($i);
            }

            $penjemputan->update([
                'status' => $v['keputusan'] === 'setuju' ? 'disetujui' : 'ditolak',
                'dikonfirmasi_oleh' => auth()->id(),
                'dikonfirmasi_at' => now(),
                'catatan_konfirmasi' => $v['catatan'] ?? null,
                'izin_id' => $izinId,
            ]);
        });

        if ($penjemputan->pengaju) {
            $this->beritahu(collect([$penjemputan->pengaju]), 'Penjemputan '.($penjemputan->status === 'disetujui' ? 'disetujui' : 'ditolak'), ($penjemputan->siswa?->nama ?? 'Siswa').' - dikonfirmasi piket KBM.', route('penjemputan.index'), 'jemput-'.$penjemputan->id);
        }

        return back()->with('success', $v['keputusan'] === 'setuju'
            ? 'Disetujui. Jurnal guru untuk sesi setelah jam jemput ikut diperbarui (sakit/izin).'
            : 'Penjemputan ditolak.');
    }

    public function destroy(PenjemputanSiswa $penjemputan): RedirectResponse
    {
        abort_unless(auth()->user()->hasAnyRole(['tatib', 'piket', 'admin']), 403);

        DB::transaction(function () use ($penjemputan) {
            if ($penjemputan->izin_id && ($i = IzinSiswa::find($penjemputan->izin_id))) {
                $this->izin->cabut($i);
                $i->delete();
            }
            $penjemputan->delete();
        });

        return back()->with('success', 'Catatan penjemputan dihapus.');
    }

    private function beritahu($users, string $judul, string $isi, string $url, string $tag): void
    {
        foreach ($users as $u) {
            try {
                \App\BankSoal\Support\Notify::to($u, $judul, $isi, $url, 'info');
                app(PushService::class)->kirimKeUser($u->id, $judul, $isi, $url, $tag);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
