<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\DispensasiSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\Akademik\KelasService;
use App\Services\Jurnal\DispensasiService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Guru memberi dispensasi kepada siswa (lomba, kegiatan sekolah, dsb).
 * Dispensasi otomatis tercatat sebagai "dispen" di jurnal setiap guru yang mengajar di kelas siswa tersebut.
 */
class DispensasiController extends Controller
{
    private const MAKS_HARI = 31;

    public function __construct(
        private readonly KelasService $kelasService,
        private readonly DispensasiService $dispensasi,
    ) {
    }

    public function index(): Response
    {
        $ta = TahunAjaran::aktif();

        $rows = collect();

        if ($ta) {
            $data = DispensasiSiswa::with(['siswa', 'pembuat'])
                ->where('tahun_ajaran_id', $ta->id)
                ->whereDate('tanggal_selesai', '>=', today()->subDays(14)->toDateString())
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id')
                ->limit(200)
                ->get();

            $kelas = $this->kelasService->petaKelasReguler($data->pluck('siswa_id')->unique()->all(), $ta->id);
            $saya = auth()->id();

            $rows = $data->map(fn (DispensasiSiswa $d) => [
                'id' => $d->id,
                'siswa' => $d->siswa?->nama ?? '-',
                'nis' => $d->siswa?->nis,
                'kelas' => $kelas[$d->siswa_id] ?? '-',
                'mulai' => $d->tanggal_mulai->toDateString(),
                'selesai' => $d->tanggal_selesai->toDateString(),
                'label_periode' => $d->tanggal_mulai->isSameDay($d->tanggal_selesai)
                    ? $d->tanggal_mulai->locale('id')->translatedFormat('l, d M Y')
                    : $d->tanggal_mulai->locale('id')->translatedFormat('d M').' - '.$d->tanggal_selesai->locale('id')->translatedFormat('d M Y'),
                'jam' => $d->jam_mulai ? substr($d->jam_mulai, 0, 5).' - '.substr($d->jam_selesai, 0, 5) : 'Seluruh jam pelajaran',
                'alasan' => $d->alasan,
                'oleh' => $d->pembuat?->nama ?? '-',
                'milik_saya' => (int) $d->dibuat_oleh === (int) $saya,
                'status' => $d->tanggal_selesai->lt(today()) ? 'selesai' : ($d->tanggal_mulai->gt(today()) ? 'mendatang' : 'berlangsung'),
            ]);
        }

        return Inertia::render('Guru/Dispensasi/Index', [
            'rows' => $rows,
            'batasMulai' => today()->subDays((int) config('santoso.batas_isi_jurnal_hari'))->toDateString(),
            'hariIni' => today()->toDateString(),
        ]);
    }

    public function cariSiswa(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        $ta = TahunAjaran::aktif();

        if (mb_strlen($q) < 2 || ! $ta) {
            return response()->json([]);
        }

        $like = '%'.addcslashes($q, '%_\\').'%';

        $siswa = Siswa::where('status', 'aktif')
            ->where(fn ($w) => $w->where('nama', 'like', $like)->orWhere('nis', 'like', $like))
            ->orderBy('nama')
            ->limit(15)
            ->get();

        $kelas = $this->kelasService->petaKelasReguler($siswa->pluck('id')->all(), $ta->id);

        return response()->json($siswa->map(fn (Siswa $s) => [
            'id' => $s->id,
            'nama' => $s->nama,
            'nis' => $s->nis,
            'kelas' => $kelas[$s->id] ?? '-',
        ])->values());
    }

    public function store(Request $request): RedirectResponse
    {
        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');

        $v = $request->validate([
            'siswa_ids' => ['required', 'array', 'min:1', 'max:100'],
            'siswa_ids.*' => ['integer', 'exists:siswa,id'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.today()->subDays((int) config('santoso.batas_isi_jurnal_hari'))->toDateString()],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'jam_mulai' => ['nullable', 'date_format:H:i', 'required_with:jam_selesai'],
            'jam_selesai' => ['nullable', 'date_format:H:i', 'required_with:jam_mulai', 'after:jam_mulai'],
            'alasan' => ['required', 'string', 'max:240'],
        ], [
            'siswa_ids.required' => 'Pilih minimal satu siswa.',
            'alasan.required' => 'Alasan dispensasi wajib diisi (mis. lomba OSN, perwakilan sekolah).',
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai melewati batas pengisian jurnal.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
        ]);

        $mulai = Carbon::createFromFormat('Y-m-d', $v['tanggal_mulai']);
        $selesai = Carbon::createFromFormat('Y-m-d', $v['tanggal_selesai']);

        if ($mulai->diffInDays($selesai) >= self::MAKS_HARI) {
            return back()->withErrors(['tanggal_selesai' => 'Periode dispensasi maksimal '.self::MAKS_HARI.' hari.'])->withInput();
        }

        $jamMulai = ! empty($v['jam_mulai']) ? $v['jam_mulai'].':00' : null;
        $jamSelesai = ! empty($v['jam_selesai']) ? $v['jam_selesai'].':00' : null;
        $jurnalTerbarui = 0;
        $jumlah = 0;

        DB::transaction(function () use ($v, $ta, $jamMulai, $jamSelesai, &$jurnalTerbarui, &$jumlah) {
            foreach (array_unique($v['siswa_ids']) as $siswaId) {
                $d = DispensasiSiswa::create([
                    'tahun_ajaran_id' => $ta->id,
                    'siswa_id' => $siswaId,
                    'tanggal_mulai' => $v['tanggal_mulai'],
                    'tanggal_selesai' => $v['tanggal_selesai'],
                    'jam_mulai' => $jamMulai,
                    'jam_selesai' => $jamSelesai,
                    'alasan' => trim($v['alasan']),
                    'dibuat_oleh' => auth()->id(),
                ]);

                $jurnalTerbarui += $this->dispensasi->terapkan($d);
                $jumlah++;
            }
        });

        $pesan = "Dispensasi diberikan kepada {$jumlah} siswa. Otomatis tercatat sebagai dispen di jurnal guru yang mengajar di kelasnya.";

        if ($jurnalTerbarui > 0) {
            $pesan .= " {$jurnalTerbarui} catatan jurnal yang sudah terisi ikut diperbarui.";
        }

        return redirect()->route('guru.dispensasi.index')->with('success', $pesan);
    }

    public function destroy(DispensasiSiswa $dispensasi): RedirectResponse
    {
        abort_unless((int) $dispensasi->dibuat_oleh === (int) auth()->id(), 403, 'Hanya pemberi dispensasi yang dapat membatalkannya.');

        DB::transaction(function () use ($dispensasi) {
            $this->dispensasi->cabut($dispensasi);
            $dispensasi->delete();
        });

        return back()->with('success', 'Dispensasi dibatalkan. Status dispen pada jurnal dikembalikan menjadi hadir.');
    }
}
