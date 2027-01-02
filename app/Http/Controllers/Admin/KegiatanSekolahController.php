<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KegiatanSekolah;
use App\Models\TahunAjaran;
use App\Services\Akademik\KelasService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Kalender kegiatan sekolah: pada jam dan kelas yang dipilih, guru tidak wajib mengisi jurnal. */
class KegiatanSekolahController extends Controller
{
    public function __construct(private readonly KelasService $kelasService)
    {
    }

    public function index(Request $request): Response
    {
        $request->validate(['bulan' => ['nullable', 'date_format:Y-m']]);

        $awal = Carbon::createFromFormat('Y-m-d', ($request->query('bulan') ?: today()->format('Y-m')).'-01')->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();
        $taId = TahunAjaran::aktif()?->id ?? 0;

        $kegiatan = KegiatanSekolah::with('kelas:id,nama_kelas')
            ->whereDate('tanggal_mulai', '<=', $akhir->toDateString())
            ->whereDate('tanggal_selesai', '>=', $awal->toDateString())
            ->orderBy('tanggal_mulai')->orderBy('jam_mulai')
            ->get()
            ->map(fn (KegiatanSekolah $k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'keterangan' => $k->keterangan,
                'tanggal_mulai' => $k->tanggal_mulai->toDateString(),
                'tanggal_selesai' => $k->tanggal_selesai->toDateString(),
                'jam_mulai' => substr($k->jam_mulai, 0, 5),
                'jam_selesai' => substr($k->jam_selesai, 0, 5),
                'sasaran' => $k->sasaran,
                'tingkat' => $k->tingkat,
                'kelas_ids' => $k->kelas->pluck('id')->values(),
                'label_sasaran' => match ($k->sasaran) {
                    'semua' => 'Semua kelas',
                    'tingkat' => 'Kelas '.['10' => 'X', '11' => 'XI', '12' => 'XII'][$k->tingkat] ?? $k->tingkat,
                    default => $k->kelas->pluck('nama_kelas')->sort(SORT_NATURAL)->implode(', ') ?: '-',
                },
            ]);

        return Inertia::render('Admin/Kegiatan/Index', [
            'bulan' => $awal->format('Y-m'),
            'labelBulan' => $awal->locale('id')->translatedFormat('F Y'),
            'kegiatan' => $kegiatan,
            'kelasList' => $this->kelasService->kelasReguler($taId)->sortBy('nama_kelas', SORT_NATURAL)
                ->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama_kelas, 'tingkat' => (string) $k->tingkat])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $k = KegiatanSekolah::create($this->validasi($request) + ['dibuat_oleh' => auth()->id()]);
        $this->simpanKelas($k, $request);

        return back()->with('success', 'Kegiatan ditambahkan.');
    }

    public function update(Request $request, KegiatanSekolah $kegiatan): RedirectResponse
    {
        $kegiatan->update($this->validasi($request));
        $this->simpanKelas($kegiatan, $request);

        return back()->with('success', 'Kegiatan diperbarui.');
    }

    public function destroy(KegiatanSekolah $kegiatan): RedirectResponse
    {
        $kegiatan->delete();

        return back()->with('success', 'Kegiatan dihapus.');
    }

    private function validasi(Request $request): array
    {
        $v = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'sasaran' => ['required', Rule::in(['semua', 'tingkat', 'kelas'])],
            'tingkat' => ['nullable', 'required_if:sasaran,tingkat', Rule::in(['10', '11', '12'])],
            'kelas_ids' => ['nullable', 'required_if:sasaran,kelas', 'array'],
            'kelas_ids.*' => ['integer', 'exists:kelas_reguler,id'],
        ], [
            'kelas_ids.required_if' => 'Pilih minimal satu kelas.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        return [
            'nama' => $v['nama'],
            'keterangan' => $v['keterangan'] ?? null,
            'tanggal_mulai' => $v['tanggal_mulai'],
            'tanggal_selesai' => $v['tanggal_selesai'] ?? $v['tanggal_mulai'],
            'jam_mulai' => $v['jam_mulai'],
            'jam_selesai' => $v['jam_selesai'],
            'sasaran' => $v['sasaran'],
            'tingkat' => $v['sasaran'] === 'tingkat' ? $v['tingkat'] : null,
        ];
    }

    private function simpanKelas(KegiatanSekolah $k, Request $request): void
    {
        $k->kelas()->sync($k->sasaran === 'kelas' ? array_map('intval', (array) $request->input('kelas_ids', [])) : []);
    }
}
