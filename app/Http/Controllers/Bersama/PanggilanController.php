<?php

namespace App\Http\Controllers\Bersama;

use App\Http\Controllers\Controller;
use App\Models\AnggotaKelas;
use App\Models\PanggilanSiswa;
use App\Models\TahunAjaran;
use App\Services\Akademik\KelasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PanggilanController extends Controller
{
    public function __construct(private readonly KelasService $kelasService)
    {
    }

    /** Sumber panggilan: peran yang boleh memanggil dan labelnya. */
    private const SUMBER = ['tatib' => 'Tata Tertib', 'bk' => 'BK', 'kesiswaan' => 'Kesiswaan', 'kurikulum' => 'Kurikulum', 'admin' => 'Admin'];

    /** @return list<string> */
    private function dariPengguna($user): array
    {
        $peta = ['tatib' => 'tatib', 'bk' => 'bk', 'admin_kesiswaan' => 'kesiswaan', 'admin_kurikulum' => 'kurikulum', 'admin' => 'admin'];
        $hasil = [];
        foreach ($peta as $role => $kode) {
            if ($user->hasRole($role)) {
                $hasil[] = $kode;
            }
        }

        return $hasil;
    }

    public function index(): Response
    {
        $user = auth()->user();
        $ta = TahunAjaran::aktif();
        $taId = $ta?->id ?? 0;

        $dariOptions = $this->dariPengguna($user);

        $petaJumlah = AnggotaKelas::where('kelas_type', 'reguler')
            ->where('tahun_ajaran_id', $taId)
            ->selectRaw('kelas_id, COUNT(*) as jumlah')
            ->groupBy('kelas_id')
            ->pluck('jumlah', 'kelas_id');

        return Inertia::render('Panggilan/Index', [
            'bisaPanggil' => ! empty($dariOptions),
            'dariOptions' => $dariOptions,
            'kelasList' => $this->kelasService->kelasReguler($taId)->map(fn ($k) => [
                'id' => $k->id,
                'nama' => $k->nama_kelas,
                'tingkat' => $k->tingkat,
                'jumlah' => (int) ($petaJumlah[$k->id] ?? 0),
            ])->values(),
            'aktif' => $this->aktif($taId),
            'riwayat' => $this->riwayat($taId),
            'pollingDetik' => (int) config('santoso.polling_panggilan_detik'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'kelas_reguler_id' => ['required', 'exists:kelas_reguler,id'],
            'siswa_ids' => ['required', 'array', 'min:1', 'max:60'],
            'siswa_ids.*' => ['integer'],
            'alasan' => ['nullable', 'string', 'max:255'],
            'dari' => ['nullable', Rule::in(array_keys(self::SUMBER))],
        ]);

        $pilihan = $this->dariPengguna($user);
        $dari = $validated['dari'] ?? ($pilihan[0] ?? null);
        abort_unless($dari && in_array($dari, $pilihan, true), 403, 'Anda tidak memiliki peran tersebut.');

        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');

        $idKelas = $this->kelasService->idSiswaKelasReguler((int) $validated['kelas_reguler_id'], $ta->id);
        $dipilih = array_values(array_intersect(array_map('intval', $validated['siswa_ids']), $idKelas));

        // Hindari panggilan ganda untuk siswa yang masih berstatus "dipanggil".
        $sudahAktif = PanggilanSiswa::where('status', 'dipanggil')->whereIn('siswa_id', $dipilih)->pluck('siswa_id')->all();
        $baru = array_values(array_diff($dipilih, $sudahAktif));

        $push = app(\App\Services\Push\PushService::class);
        $labelDari = self::SUMBER[$dari];

        foreach ($baru as $siswaId) {
            PanggilanSiswa::create([
                'tahun_ajaran_id' => $ta->id,
                'siswa_id' => $siswaId,
                'kelas_reguler_id' => $validated['kelas_reguler_id'],
                'dari' => $dari,
                'dipanggil_oleh' => $user->id,
                'alasan' => $validated['alasan'] ?? null,
                'status' => 'dipanggil',
                'dipanggil_at' => now(),
            ]);

            $push->kirimKeUser(
                \App\Models\Siswa::whereKey($siswaId)->value('user_id'),
                "Panggilan dari {$labelDari}",
                ($validated['alasan'] ?? null) ?: 'Anda dipanggil. Silakan menghadap sekarang.',
                '/dashboard',
                'panggilan'
            );
        }

        $pesan = count($baru).' siswa dipanggil.';

        if ($sudahAktif) {
            $pesan .= ' '.count($sudahAktif).' siswa dilewati karena masih berstatus dipanggil.';
        }

        return back()->with('success', $pesan);
    }

    /** Panggil satu siswa langsung (dari halaman verifikasi kehadiran / konfirmasi ekstra). */
    public function panggilCepat(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $v = $request->validate(['siswa_id' => ['required', 'integer', 'exists:siswa,id'], 'alasan' => ['nullable', 'string', 'max:255']]);

        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');

        $dari = $this->dariPengguna($user)[0] ?? null;
        abort_unless($dari, 403);
        $siswa = \App\Models\Siswa::findOrFail($v['siswa_id']);

        if (PanggilanSiswa::where('status', 'dipanggil')->where('siswa_id', $siswa->id)->exists()) {
            return back()->with('success', $siswa->nama.' masih berstatus dipanggil.');
        }

        PanggilanSiswa::create([
            'tahun_ajaran_id' => $ta->id,
            'siswa_id' => $siswa->id,
            'kelas_reguler_id' => AnggotaKelas::where('kelas_type', 'reguler')->where('tahun_ajaran_id', $ta->id)->where('siswa_id', $siswa->id)->value('kelas_id'),
            'dari' => $dari,
            'dipanggil_oleh' => $user->id,
            'alasan' => $v['alasan'] ?? 'Konfirmasi kehadiran',
            'status' => 'dipanggil',
            'dipanggil_at' => now(),
        ]);

        app(\App\Services\Push\PushService::class)->kirimKeUser(
            $siswa->user_id,
            'Panggilan dari '.self::SUMBER[$dari],
            ($v['alasan'] ?? null) ?: 'Anda dipanggil. Silakan menghadap sekarang.',
            '/dashboard',
            'panggilan'
        );

        return back()->with('success', $siswa->nama.' dipanggil.');
    }

    public function update(Request $request, PanggilanSiswa $panggilan): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['selesai', 'batal'])],
        ]);

        abort_unless($panggilan->status === 'dipanggil', 422, 'Panggilan ini sudah ditutup.');
        abort_unless(
            (int) $panggilan->dipanggil_oleh === (int) auth()->id(),
            403,
            'Panggilan hanya dapat diselesaikan atau dibatalkan oleh yang memanggil.'
        );

        $panggilan->update([
            'status' => $validated['status'],
            'selesai_at' => now(),
        ]);

        return back()->with('success', $validated['status'] === 'selesai' ? 'Panggilan diselesaikan.' : 'Panggilan dibatalkan.');
    }

    private function aktif(int $taId)
    {
        return PanggilanSiswa::with(['siswa', 'kelasReguler', 'pemanggil'])
            ->where('tahun_ajaran_id', $taId)
            ->where('status', 'dipanggil')
            ->orderBy('dipanggil_at')
            ->get()
            ->map(fn (PanggilanSiswa $p) => $this->baris($p));
    }

    private function riwayat(int $taId)
    {
        return PanggilanSiswa::with(['siswa', 'kelasReguler', 'pemanggil'])
            ->where('tahun_ajaran_id', $taId)
            ->whereIn('status', ['selesai', 'batal'])
            ->whereDate('dipanggil_at', today())
            ->orderByDesc('selesai_at')
            ->limit(30)
            ->get()
            ->map(fn (PanggilanSiswa $p) => $this->baris($p));
    }

    private function baris(PanggilanSiswa $p): array
    {
        return [
            'id' => $p->id,
            'siswa_nama' => $p->siswa?->nama ?? '-',
            'kelas' => $p->kelasReguler?->nama_kelas ?? '-',
            'dari' => $p->dari,
            'pemanggil' => $p->pemanggil?->nama ?? '-',
            'alasan' => $p->alasan,
            'status' => $p->status,
            'jam' => $p->dipanggil_at?->format('H:i'),
            'milik_saya' => (int) $p->dipanggil_oleh === (int) auth()->id(),
        ];
    }
}
