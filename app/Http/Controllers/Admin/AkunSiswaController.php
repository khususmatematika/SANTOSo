<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\Akun\AkunSiswaService;
use App\Services\Akademik\KelasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AkunSiswaController extends Controller
{
    /** Maksimal siswa yang diproses per klik (hashing password cukup berat). */
    private const BATAS_PER_PROSES = 60;

    public function index(KelasService $kelasService, AkunSiswaService $akun): Response
    {
        $ta = TahunAjaran::aktif();

        $siswa = Siswa::withCount('orangTua')->where('status', 'aktif')->orderBy('nama')->get();
        $peta = $ta ? $kelasService->petaKelasReguler($siswa->pluck('id')->all(), $ta->id) : [];

        $rows = $siswa->map(fn (Siswa $s) => [
            'id' => $s->id,
            'nama' => $s->nama,
            'nis' => $s->nis,
            'kelas' => $peta[$s->id] ?? '-',
            'punya_akun_siswa' => $s->user_id !== null,
            'jumlah_ortu' => $s->orang_tua_count,
        ]);

        return Inertia::render('Admin/AkunSiswa/Index', [
            'rows' => $rows,
            'stats' => [
                'total' => $rows->count(),
                'tanpa_akun_siswa' => $rows->where('punya_akun_siswa', false)->count(),
                'tanpa_akun_ortu' => $rows->where('jumlah_ortu', 0)->count(),
            ],
            'adaKredensial' => Cache::has($akun->kunciCache()),
            'batasPerProses' => self::BATAS_PER_PROSES,
        ]);
    }

    public function generate(Request $request, KelasService $kelasService, AkunSiswaService $akun): RedirectResponse
    {
        $validated = $request->validate([
            'target' => ['required', Rule::in(['siswa', 'orang_tua', 'keduanya'])],
        ]);

        $butuhSiswa = in_array($validated['target'], ['siswa', 'keduanya'], true);
        $butuhOrtu = in_array($validated['target'], ['orang_tua', 'keduanya'], true);

        set_time_limit(180);

        $akun->gunakanHashCepat();

        $filter = function ($q) use ($butuhSiswa, $butuhOrtu) {
            if ($butuhSiswa) {
                $q->orWhereNull('user_id');
            }
            if ($butuhOrtu) {
                $q->orWhereDoesntHave('orangTua');
            }
        };

        $batch = Siswa::with('orangTua')
            ->where('status', 'aktif')
            ->where($filter)
            ->orderBy('nama')
            ->limit(self::BATAS_PER_PROSES)
            ->get();

        $ta = TahunAjaran::aktif();
        $peta = $ta ? $kelasService->petaKelasReguler($batch->pluck('id')->all(), $ta->id) : [];

        $dibuat = ['siswa' => 0, 'orang_tua' => 0];
        $gagal = [];
        $kredensial = [];

        foreach ($batch as $siswa) {
            $r = $akun->buat($siswa, $butuhSiswa, $butuhOrtu, $peta[$siswa->id] ?? '-');
            $dibuat['siswa'] += $r['dibuat']['siswa'];
            $dibuat['orang_tua'] += $r['dibuat']['orang_tua'];
            $gagal = array_merge($gagal, $r['gagal']);
            $kredensial = array_merge($kredensial, $r['kredensial']);
        }

        $akun->simpanKredensial($kredensial);

        $sisa = Siswa::where('status', 'aktif')->where($filter)->count();

        return back()->with('importResult', [
            'sukses' => $dibuat['siswa'] + $dibuat['orang_tua'],
            'gagal' => array_merge(
                $gagal,
                $sisa > 0 ? ["Masih ada {$sisa} siswa yang belum diproses. Klik tombol generate lagi."] : []
            ),
        ])->with('success', "Akun dibuat: {$dibuat['siswa']} siswa, {$dibuat['orang_tua']} orang tua. Unduh kredensial sebelum meninggalkan halaman.");
    }

    /**
     * Satu batch kecil pembuatan akun (siswa + orang tua) untuk dipanggil berulang oleh halaman
     * (JSON), agar impor ratusan siswa tidak membuat permintaan tunggal yang terlalu lama.
     */
    public function proses(KelasService $kelasService, AkunSiswaService $akun): JsonResponse
    {
        set_time_limit(120);
        $akun->gunakanHashCepat();

        $filter = fn ($q) => $q->orWhereNull('user_id')->orWhereDoesntHave('orangTua');

        $batch = Siswa::with('orangTua')->where('status', 'aktif')->where($filter)->orderBy('nama')->limit(30)->get();

        $ta = TahunAjaran::aktif();
        $peta = $ta ? $kelasService->petaKelasReguler($batch->pluck('id')->all(), $ta->id) : [];

        $dibuat = 0;
        $gagal = [];
        $kredensial = [];

        foreach ($batch as $siswa) {
            $r = $akun->buat($siswa, true, true, $peta[$siswa->id] ?? '-');
            $dibuat += $r['dibuat']['siswa'] + $r['dibuat']['orang_tua'];
            $gagal = array_merge($gagal, $r['gagal']);
            $kredensial = array_merge($kredensial, $r['kredensial']);
        }

        $akun->simpanKredensial($kredensial);

        return response()->json([
            'dibuat' => $dibuat,
            'gagal' => $gagal,
            'sisa' => Siswa::where('status', 'aktif')->where($filter)->count(),
            'ada_kredensial' => Cache::has($akun->kunciCache()),
        ]);
    }

    public function unduhKredensial(AkunSiswaService $akun): StreamedResponse
    {
        $daftar = $akun->bacaKredensial();

        abort_if(empty($daftar), 404, 'Tidak ada kredensial yang tersedia. Generate akun terlebih dahulu.');

        return response()->streamDownload(function () use ($daftar) {
            $writer = new Writer();
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues(['Jenis', 'Nama', 'Kelas', 'Username', 'Password Awal']));

            foreach ($daftar as $baris) {
                $writer->addRow(Row::fromValues($baris));
            }

            $writer->close();
        }, 'kredensial_akun_santoso.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function hapusKredensial(AkunSiswaService $akun): RedirectResponse
    {
        Cache::forget($akun->kunciCache());

        return back()->with('success', 'Data kredensial sementara telah dihapus dari server.');
    }
}
