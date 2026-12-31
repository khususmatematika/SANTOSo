<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AnggotaKelas;
use App\Models\Nilai;
use App\Models\NilaiTp;
use App\Models\Pembelajaran;
use App\Models\Pembobotan;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\TujuanPembelajaran;
use App\Services\Penilaian\KalkulasiNilaiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InputNilaiController extends Controller
{
    public function index(): Response
    {
        $guru = auth()->user()->guru;
        $tahunAjaranAktif = TahunAjaran::aktif();

        $pembelajarans = Pembelajaran::with(['mataPelajaran', 'kelas'])
            ->where('guru_id', $guru?->id)
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->where('semester', $tahunAjaranAktif?->semester_aktif)
            ->get()
            ->map(function (Pembelajaran $p) {
                $totalSiswa = app(\App\Services\Akademik\KelasService::class)->jumlahSiswaPembelajaran($p);

                $siswaLengkap = Nilai::where('pembelajaran_id', $p->id)
                    ->where('status', 'lengkap')
                    ->count();

                return [
                    'id' => $p->id,
                    'mata_pelajaran' => $p->mataPelajaran->nama,
                    'kelas_nama' => $p->kelas?->nama_kelas ?? '(kelas dihapus)',
                    'kelas_type' => $p->kelas_type,
                    'total_siswa' => $totalSiswa,
                    'siswa_lengkap' => $siswaLengkap,
                    'progress' => $totalSiswa > 0 ? (int) round($siswaLengkap / $totalSiswa * 100) : 0,
                    'ada_pembobotan' => Pembobotan::where('pembelajaran_id', $p->id)->exists(),
                ];
            });

        return Inertia::render('Guru/InputNilai/Index', [
            'pembelajarans' => $pembelajarans,
        ]);
    }

    public function show(Pembelajaran $pembelajaran): Response
    {
        $this->authorizeGuru($pembelajaran);
        $pembelajaran->load(['mataPelajaran', 'kelas']);

        $tingkat = $pembelajaran->kelas->tingkat;

        $tujuanPembelajarans = TujuanPembelajaran::where('mata_pelajaran_id', $pembelajaran->mata_pelajaran_id)
            ->where('tahun_ajaran_id', $pembelajaran->tahun_ajaran_id)
            ->where('tingkat', $tingkat)
            ->where('semester', $pembelajaran->semester)
            ->where('kelas_type', $pembelajaran->kelas_type)
            ->orderBy('urutan')
            ->get();

        $pembobotan = Pembobotan::where('pembelajaran_id', $pembelajaran->id)
            ->where('tahun_ajaran_id', $pembelajaran->tahun_ajaran_id)
            ->where('semester', $pembelajaran->semester)
            ->with('pembobotanTp')
            ->first();

        $siswaList = AnggotaKelas::where('kelas_type', $pembelajaran->kelas_type)
            ->where('kelas_id', $pembelajaran->kelas_id)
            ->where('tahun_ajaran_id', $pembelajaran->tahun_ajaran_id)
            ->with('siswa')
            ->get()
            ->pluck('siswa')
            ->filter()
            ->filter(fn ($s) => \App\Services\Jadwal\AgamaJadwalService::cocokAgama($s, $pembelajaran))
            ->sortBy('nama')
            ->values();

        $nilaiExisting = Nilai::where('pembelajaran_id', $pembelajaran->id)
            ->whereIn('siswa_id', $siswaList->pluck('id'))
            ->get()
            ->keyBy('siswa_id');

        $nilaiTpExisting = NilaiTp::where('pembelajaran_id', $pembelajaran->id)
            ->whereIn('siswa_id', $siswaList->pluck('id'))
            ->get()
            ->groupBy('siswa_id');

        $siswaData = $siswaList->map(function (Siswa $s) use ($nilaiExisting, $nilaiTpExisting) {
            $nilai = $nilaiExisting->get($s->id);
            $nilaiTpList = $nilaiTpExisting->get($s->id, collect())->keyBy('tujuan_pembelajaran_id');

            return [
                'siswa_id' => $s->id,
                'nama' => $s->nama,
                'nis' => $s->nis,
                'nilai_ujian_akhir' => $nilai?->nilai_ujian_akhir,
                'nilai_akhir' => $nilai?->nilai_akhir,
                'status' => $nilai?->status ?? 'draft',
                'nilai_tp' => $nilaiTpList->map(fn ($nt) => $nt->nilai),
            ];
        });

        return Inertia::render('Guru/InputNilai/Show', [
            'pembelajaran' => [
                'id' => $pembelajaran->id,
                'mata_pelajaran' => $pembelajaran->mataPelajaran->nama,
                'kelas_nama' => $pembelajaran->kelas->nama_kelas,
                'kelas_type' => $pembelajaran->kelas_type,
                'semester' => $pembelajaran->semester,
            ],
            'tujuanPembelajarans' => $tujuanPembelajarans,
            'pembobotan' => $pembobotan,
            'siswaList' => $siswaData,
        ]);
    }

    public function storePembobotan(Request $request, Pembelajaran $pembelajaran, KalkulasiNilaiService $service): RedirectResponse
    {
        $this->authorizeGuru($pembelajaran);

        $validated = $request->validate([
            'bobot_ujian_akhir' => ['required', 'numeric', 'min:0', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.tujuan_pembelajaran_id' => ['required', 'exists:tujuan_pembelajaran,id'],
            'items.*.bobot' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $totalBobotTp = collect($validated['items'])->sum('bobot');
        $total = $totalBobotTp + $validated['bobot_ujian_akhir'];

        if (abs($total - 100) > 0.01) {
            return back()->withErrors(['bobot' => "Total bobot harus 100%. Saat ini: {$total}%."]);
        }

        $guru = auth()->user()->guru;

        DB::transaction(function () use ($pembelajaran, $validated, $service, $guru) {
            $pembobotan = Pembobotan::updateOrCreate(
                [
                    'pembelajaran_id' => $pembelajaran->id,
                    'tahun_ajaran_id' => $pembelajaran->tahun_ajaran_id,
                    'semester' => $pembelajaran->semester,
                ],
                ['bobot_ujian_akhir' => $validated['bobot_ujian_akhir']]
            );

            $pembobotan->pembobotanTp()->delete();

            foreach ($validated['items'] as $item) {
                $pembobotan->pembobotanTp()->create([
                    'tujuan_pembelajaran_id' => $item['tujuan_pembelajaran_id'],
                    'bobot' => $item['bobot'],
                ]);
            }

            // Bobot berubah: hitung ulang nilai akhir semua siswa yang sudah punya nilai.
            $pembobotan->load('pembobotanTp');
            $tpIds = $pembobotan->pembobotanTp->pluck('tujuan_pembelajaran_id');

            $siswaIds = Nilai::where('pembelajaran_id', $pembelajaran->id)->pluck('siswa_id');

            foreach (Siswa::whereIn('id', $siswaIds)->get() as $siswa) {
                $map = NilaiTp::where('pembelajaran_id', $pembelajaran->id)
                    ->where('siswa_id', $siswa->id)
                    ->whereIn('tujuan_pembelajaran_id', $tpIds)
                    ->pluck('nilai', 'tujuan_pembelajaran_id')
                    ->map(fn ($n) => $n === null ? null : (float) $n)
                    ->all();

                $ujian = Nilai::where('pembelajaran_id', $pembelajaran->id)
                    ->where('siswa_id', $siswa->id)
                    ->value('nilai_ujian_akhir');

                $service->hitungDanSimpan(
                    $siswa,
                    $pembelajaran,
                    $pembobotan,
                    $map,
                    $ujian === null ? null : (float) $ujian,
                    $guru
                );
            }
        });

        return back()->with('success', 'Pembobotan berhasil disimpan.');
    }

    public function storeNilai(Request $request, Pembelajaran $pembelajaran, KalkulasiNilaiService $service): RedirectResponse
    {
        $this->authorizeGuru($pembelajaran);

        $pembobotan = Pembobotan::where('pembelajaran_id', $pembelajaran->id)
            ->with('pembobotanTp')
            ->first();

        abort_unless($pembobotan, 422, 'Pembobotan belum diatur untuk pembelajaran ini.');

        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*.siswa_id' => ['required', 'exists:siswa,id'],
            'items.*.nilai_ujian_akhir' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.nilai_tp' => ['nullable', 'array'],
            'items.*.nilai_tp.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $guru = auth()->user()->guru;

        foreach ($validated['items'] as $item) {
            $siswa = Siswa::find($item['siswa_id']);

            $service->hitungDanSimpan(
                $siswa,
                $pembelajaran,
                $pembobotan,
                $item['nilai_tp'] ?? [],
                $item['nilai_ujian_akhir'] ?? null,
                $guru
            );
        }

        return back()->with('success', 'Nilai berhasil disimpan.');
    }

    public function downloadExcel(Pembelajaran $pembelajaran): StreamedResponse
    {
        $this->authorizeGuru($pembelajaran);
        $pembelajaran->load(['mataPelajaran', 'kelas']);

        $tujuanPembelajarans = TujuanPembelajaran::where('mata_pelajaran_id', $pembelajaran->mata_pelajaran_id)
            ->where('tahun_ajaran_id', $pembelajaran->tahun_ajaran_id)
            ->where('tingkat', $pembelajaran->kelas->tingkat)
            ->where('semester', $pembelajaran->semester)
            ->where('kelas_type', $pembelajaran->kelas_type)
            ->orderBy('urutan')
            ->get();

        $siswaList = AnggotaKelas::where('kelas_type', $pembelajaran->kelas_type)
            ->where('kelas_id', $pembelajaran->kelas_id)
            ->where('tahun_ajaran_id', $pembelajaran->tahun_ajaran_id)
            ->with('siswa')
            ->get()
            ->pluck('siswa')
            ->filter()
            ->filter(fn ($s) => \App\Services\Jadwal\AgamaJadwalService::cocokAgama($s, $pembelajaran))
            ->sortBy('nama')
            ->values();

        $nilaiExisting = Nilai::where('pembelajaran_id', $pembelajaran->id)->get()->keyBy('siswa_id');
        $nilaiTpExisting = NilaiTp::where('pembelajaran_id', $pembelajaran->id)->get()->groupBy('siswa_id');

        $namaFile = 'nilai_' . str($pembelajaran->mataPelajaran->nama)->slug() . '_' . str($pembelajaran->kelas->nama_kelas)->slug() . '.xlsx';

        return response()->streamDownload(function () use ($tujuanPembelajarans, $siswaList, $nilaiExisting, $nilaiTpExisting) {
            $writer = new Writer();
            $writer->openToFile('php://output');

            $header = ['NIS', 'Nama'];
            foreach ($tujuanPembelajarans as $index => $tp) {
                $header[] = 'TP ' . ($index + 1);
            }
            $header[] = 'Ujian Akhir';
            $header[] = 'Nilai Akhir';

            $writer->addRow(Row::fromValues($header));

            foreach ($siswaList as $siswa) {
                $nilai = $nilaiExisting->get($siswa->id);
                $nilaiTpList = $nilaiTpExisting->get($siswa->id, collect())->keyBy('tujuan_pembelajaran_id');

                $row = [$siswa->nis, $siswa->nama];

                foreach ($tujuanPembelajarans as $tp) {
                    $row[] = $nilaiTpList->get($tp->id)?->nilai ?? '';
                }

                $row[] = $nilai?->nilai_ujian_akhir ?? '';
                $row[] = $nilai?->nilai_akhir ?? '';

                $writer->addRow(Row::fromValues($row));
            }

            $writer->close();
        }, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function authorizeGuru(Pembelajaran $pembelajaran): void
    {
        $guru = auth()->user()->guru;

        abort_unless($guru && $pembelajaran->guru_id === $guru->id, 403, 'Anda tidak mengampu pembelajaran ini.');
    }
}
