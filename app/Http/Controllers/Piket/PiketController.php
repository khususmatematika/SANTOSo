<?php

namespace App\Http\Controllers\Piket;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\KehadiranGuru;
use App\Models\TahunAjaran;
use App\Services\Piket\PiketService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PiketController extends Controller
{
    public function __construct(private readonly PiketService $piket)
    {
    }

    public function index(Request $request): Response
    {
        $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d']]);

        $ta = TahunAjaran::aktif();
        $tanggal = Carbon::parse($request->query('tanggal', today()->toDateString()))->startOfDay();

        $data = $ta
            ? $this->piket->ringkasan($tanggal, $ta)
            : ['guru' => [], 'ringkasan' => PiketService::RINGKASAN_KOSONG, 'hariLibur' => false];

        return Inertia::render('Piket/Dashboard', [
            'tanggal' => $tanggal->toDateString(),
            'labelTanggal' => $tanggal->locale('id')->translatedFormat('l, d F Y'),
            'bisaMengingatkan' => $tanggal->lte(today()) && $tanggal->gte(today()->subDays((int) config('santoso.batas_isi_jurnal_hari'))),
            'adalahHariIni' => $tanggal->isToday(),
            'jamPelajaran' => collect(config('santoso.jam_pelajaran')[$tanggal->dayOfWeekIso] ?? [])
                ->map(fn ($j) => ['nomor' => $j[0], 'mulai' => $j[1], 'selesai' => $j[2]])->values(),
            ...$data,
        ]);
    }

    public function simpanKehadiran(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'guru_id' => ['required', 'exists:guru,id'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'status' => ['nullable', Rule::in(KehadiranGuru::STATUS)],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');

        $kunci = ['guru_id' => $validated['guru_id'], 'tanggal' => $validated['tanggal']];

        if (blank($validated['status'] ?? null)) {
            KehadiranGuru::where($kunci)->get()->each->delete();

            return back()->with('success', 'Catatan kehadiran guru dihapus.');
        }

        if (in_array($validated['status'], ['izin', 'dinas_luar'], true) && blank($validated['keterangan'] ?? null)) {
            return back()->withErrors(['piket' => 'Keterangan wajib diisi untuk status izin / dinas luar.']);
        }

        $baris = KehadiranGuru::firstOrNew($kunci);
        $baris->fill([
            'tahun_ajaran_id' => $ta->id,
            'status' => $validated['status'],
            'keterangan' => $validated['keterangan'] ?? null,
            'dicatat_oleh' => auth()->id(),
        ])->save();

        return back()->with('success', 'Kehadiran guru disimpan.');
    }

    public function ingatkan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'guru_id' => ['required', 'exists:guru,id'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
        ]);

        $tanggal = $this->tanggalPengingat($validated['tanggal']);

        if (is_string($tanggal)) {
            return back()->withErrors(['piket' => $tanggal]);
        }

        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');

        $hasil = $this->piket->kirimPengingat(Guru::findOrFail($validated['guru_id']), $tanggal, $ta, $request->user());

        return $hasil['hasil'] === 'dikirim'
            ? back()->with('success', $hasil['pesan'])
            : back()->withErrors(['piket' => $hasil['pesan']]);
    }

    public function ingatkanSemua(Request $request): RedirectResponse
    {
        $validated = $request->validate(['tanggal' => ['required', 'date_format:Y-m-d']]);

        $tanggal = $this->tanggalPengingat($validated['tanggal']);

        if (is_string($tanggal)) {
            return back()->withErrors(['piket' => $tanggal]);
        }

        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');

        $data = $this->piket->ringkasan($tanggal, $ta);
        $hitung = ['dikirim' => 0, 'sudah_ada' => 0, 'lain' => 0];

        foreach ($data['guru'] as $g) {
            if (! $g['bisa_diingatkan']) {
                continue;
            }

            $hasil = $this->piket->kirimPengingat(Guru::findOrFail($g['guru_id']), $tanggal, $ta, $request->user());

            match ($hasil['hasil']) {
                'dikirim' => $hitung['dikirim']++,
                'sudah_ada' => $hitung['sudah_ada']++,
                default => $hitung['lain']++,
            };
        }

        if ($hitung['dikirim'] === 0 && $hitung['sudah_ada'] === 0) {
            return back()->withErrors(['piket' => 'Tidak ada guru yang perlu diingatkan.']);
        }

        $pesan = "{$hitung['dikirim']} guru diingatkan.";

        if ($hitung['sudah_ada']) {
            $pesan .= " {$hitung['sudah_ada']} guru dilewati karena pengingat sebelumnya belum dibaca.";
        }

        return back()->with('success', $pesan);
    }

    /** @return Carbon|string tanggal valid, atau pesan galat */
    private function tanggalPengingat(string $raw): Carbon|string
    {
        $tanggal = Carbon::createFromFormat('Y-m-d', $raw)->startOfDay();
        $batas = (int) config('santoso.batas_isi_jurnal_hari');

        if ($tanggal->gt(today())) {
            return 'Tidak dapat mengingatkan untuk tanggal yang belum terjadi.';
        }

        if ($tanggal->lt(today()->subDays($batas))) {
            return "Tanggal melewati batas pengisian jurnal ({$batas} hari). Hubungi kurikulum untuk koreksi.";
        }

        return $tanggal;
    }
}
