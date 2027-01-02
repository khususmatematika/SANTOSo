<?php

namespace App\Http\Controllers\Piket;

use App\Http\Controllers\Controller;
use App\BankSoal\Support\Notify;
use App\Models\BukuTamuUmum;
use App\Models\User;
use App\Services\Push\PushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Buku tamu umum sekolah, dicatat piket KBM. */
class BukuTamuUmumController extends Controller
{
    private function kueri(Request $request)
    {
        $request->validate(['dari' => ['nullable', 'date_format:Y-m-d'], 'sampai' => ['nullable', 'date_format:Y-m-d']]);
        $dari = $request->query('dari', today()->toDateString());
        $sampai = $request->query('sampai', today()->toDateString());
        $cari = trim((string) $request->query('cari', ''));

        return [BukuTamuUmum::with('pencatat')
            ->whereDate('jam_datang', '>=', $dari)->whereDate('jam_datang', '<=', $sampai)
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$cari}%")->orWhere('instansi', 'like', "%{$cari}%")->orWhere('bertemu', 'like', "%{$cari}%")->orWhere('keperluan', 'like', "%{$cari}%"))), $dari, $sampai, $cari];
    }

    private function baris(BukuTamuUmum $t): array
    {
        return [
            'id' => $t->id,
            'nama' => $t->nama,
            'instansi' => $t->instansi ?? '-',
            'no_hp' => $t->no_hp ?? '-',
            'jumlah' => $t->jumlah_tamu,
            'bertemu' => $t->bertemu ?? '-',
            'status_temu' => $t->status_temu,
            'status_temu_label' => match ($t->status_temu) { 'menunggu' => 'Menunggu', 'ditemui' => 'Ditemui', 'ditolak' => 'Ditolak', default => '-' },
            'catatan_tanggapan' => $t->catatan_tanggapan,
            'keperluan' => $t->keperluan,
            'tanggal' => $t->jam_datang->locale('id')->translatedFormat('d M Y'),
            'datang' => $t->jam_datang->format('H:i'),
            'pulang' => $t->jam_pulang?->format('H:i'),
            'petugas' => $t->pencatat?->nama ?? '-',
        ];
    }

    public function index(Request $request): Response
    {
        [$q, $dari, $sampai, $cari] = $this->kueri($request);

        return Inertia::render('Piket/BukuTamu/Index', [
            'tamu' => $q->orderByDesc('jam_datang')->paginate(25)->withQueryString()->through(fn ($t) => $this->baris($t)),
            'filters' => ['dari' => $dari, 'sampai' => $sampai, 'cari' => $cari],
            'sekolah' => 'SMA Negeri 1 Turen',
        ]);
    }

    public function cetak(Request $request): JsonResponse|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$q, $dari, $sampai] = $this->kueri($request);

        if ($request->query('format') === 'xlsx') {
            return \App\Support\ExcelDaftar::unduh('buku-tamu-'.$dari.'_'.$sampai.'.xlsx', 'Buku Tamu', 'Periode '.($dari === $sampai ? $dari : $dari.' s.d. '.$sampai),
                ['Tanggal', 'Datang', 'Pulang', 'Nama Tamu', 'Instansi', 'No. HP', 'Jumlah', 'Bertemu', 'Tanggapan', 'Keperluan', 'Petugas'],
                $q->orderBy('jam_datang')->limit(5000)->get()->map(fn ($t) => [
                    $t->jam_datang->format('d-m-Y'), $t->jam_datang->format('H:i'), $t->jam_pulang?->format('H:i') ?? '', $t->nama, $t->instansi ?? '', $t->no_hp ?? '',
                    $t->jumlah_tamu, $t->bertemu ?? '', match ($t->status_temu) { 'menunggu' => 'Menunggu', 'ditemui' => 'Ditemui', 'ditolak' => 'Ditolak', default => '' },
                    $t->keperluan, $t->pencatat?->nama ?? '',
                ]), 'Buku Tamu');
        }

        return response()->json([
            'periode' => \Carbon\Carbon::parse($dari)->locale('id')->translatedFormat('d M Y').($dari === $sampai ? '' : ' s.d. '.\Carbon\Carbon::parse($sampai)->locale('id')->translatedFormat('d M Y')),
            'baris' => $q->orderBy('jam_datang')->limit(1000)->get()->map(fn ($t) => $this->baris($t))->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'instansi' => ['nullable', 'string', 'max:150'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'jumlah_tamu' => ['required', 'integer', 'between:1,200'],
            'bertemu' => ['nullable', 'string', 'max:150'],
            'bertemu_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'keperluan' => ['required', 'string', 'max:400'],
        ], ['nama.required' => 'Nama tamu wajib diisi.', 'keperluan.required' => 'Keperluan wajib diisi.']);

        $tujuan = ! empty($v['bertemu_user_id']) ? User::find($v['bertemu_user_id']) : null;
        if ($tujuan) {
            $v['bertemu'] = $tujuan->nama;
        }

        $t = BukuTamuUmum::create($v + ['jam_datang' => now(), 'dicatat_oleh' => auth()->id(), 'status_temu' => $tujuan ? 'menunggu' : null]);

        if ($tujuan) {
            $judul = 'Ada tamu ingin bertemu Anda';
            $isi = $t->nama.($t->instansi ? ' ('.$t->instansi.')' : '').' - '.$t->keperluan;
            try {
                Notify::to($tujuan, $judul, $isi, route('tamu-saya.index'), 'info');
                app(PushService::class)->kirimKeUser($tujuan->id, $judul, $isi, route('tamu-saya.index'), 'tamu-'.$t->id);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', $tujuan ? 'Tamu dicatat dan '.$tujuan->nama.' sudah diberi notifikasi.' : 'Tamu dicatat.');
    }

    /** Cari pegawai (guru, kepala sekolah, BK) untuk dipilih sebagai orang yang ditemui. */
    public function cariStaf(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(User::role(['guru', 'kepala_sekolah', 'bk'])
            ->where('nama', 'like', "%{$q}%")->orderBy('nama')->limit(15)->get(['id', 'nama'])
            ->map(fn ($u) => ['id' => $u->id, 'nama' => $u->nama])->values());
    }

    /** Daftar tamu yang ingin bertemu pengguna yang sedang login. */
    public function saya(Request $request): Response
    {
        $daftar = BukuTamuUmum::where('bertemu_user_id', $request->user()->id)
            ->orderByRaw("CASE status_temu WHEN 'menunggu' THEN 0 ELSE 1 END")->orderByDesc('jam_datang')->limit(50)->get();

        return Inertia::render('Tamu/Saya', ['tamu' => $daftar->map(fn ($t) => $this->baris($t) + ['dijawab' => $t->ditanggapi_at?->format('H:i')])->values()]);
    }

    public function tanggapi(Request $request, BukuTamuUmum $tamu): RedirectResponse
    {
        abort_unless($tamu->bertemu_user_id === $request->user()->id, 403);
        abort_unless($tamu->status_temu === 'menunggu', 422, 'Sudah ditanggapi.');

        $v = $request->validate(['keputusan' => ['required', 'in:temui,tolak'], 'catatan' => ['nullable', 'string', 'max:250']]);

        $tamu->update(['status_temu' => $v['keputusan'] === 'temui' ? 'ditemui' : 'ditolak', 'ditanggapi_at' => now(), 'catatan_tanggapan' => $v['catatan'] ?? null]);

        if ($tamu->dicatat_oleh) {
            $judul = $request->user()->nama.($v['keputusan'] === 'temui' ? ' bersedia menemui tamu' : ' tidak dapat menemui tamu');
            $isi = $tamu->nama.($v['catatan'] ?? false ? ' - '.$v['catatan'] : '');
            try {
                Notify::to($tamu->dicatat_oleh, $judul, $isi, route('tamu.index'), 'info');
                app(PushService::class)->kirimKeUser($tamu->dicatat_oleh, $judul, $isi, route('tamu.index'), 'tamu-'.$tamu->id);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', $v['keputusan'] === 'temui' ? 'Piket KBM diberi tahu bahwa Anda akan menemui tamu.' : 'Tamu ditolak. Piket KBM diberi tahu.');
    }

    public function pulang(BukuTamuUmum $tamu): RedirectResponse
    {
        $tamu->update(['jam_pulang' => now()]);

        return back()->with('success', 'Jam pulang dicatat.');
    }

    public function destroy(BukuTamuUmum $tamu): RedirectResponse
    {
        $tamu->delete();

        return back()->with('success', 'Catatan tamu dihapus.');
    }
}
