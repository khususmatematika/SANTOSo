<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportAnggotaKelasRequest;
use App\Http\Requests\Admin\ImportKelasRequest;
use App\Http\Requests\Admin\StoreKelasRegulerRequest;
use App\Http\Requests\Admin\UpdateKelasRegulerRequest;
use App\Models\AnggotaKelas;
use App\Models\Guru;
use App\Models\JenisRombel;
use App\Models\KelasReguler;
use App\Models\TahunAjaran;
use App\Services\Referensi\ImportAnggotaKelasService;
use App\Services\Referensi\ImportKelasService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelasRegulerController extends Controller
{
    public function index(): Response
    {
        $tahunAjaranAktif = TahunAjaran::aktif();

        $kelasReguler = KelasReguler::with(['waliKelas.user', 'anggotaKelas.siswa'])
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get()
            ->map(fn (KelasReguler $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'tingkat' => $k->tingkat,
                'wali_kelas_id' => $k->wali_kelas_id,
                'wali_kelas_nama' => $k->waliKelas?->user->nama,
                'jumlah_siswa' => $k->anggotaKelas->count(),
                'anggota' => $k->anggotaKelas->sortBy(fn (AnggotaKelas $a) => mb_strtolower($a->siswa->nama))->values()->map(fn (AnggotaKelas $a) => [
                    'id' => $a->id,
                    'nama' => $a->siswa->nama,
                    'nis' => $a->siswa->nis,
                ]),
            ]);

        return Inertia::render('Admin/KelasReguler/Index', [
            'kelasReguler' => $kelasReguler,
            'gurus' => Guru::with('user')->get()->map(fn (Guru $g) => [
                'id' => $g->id,
                'nama' => $g->user->nama,
            ]),
            'tahunAjaranAktif' => $tahunAjaranAktif,
        ]);
    }

    public function store(StoreKelasRegulerRequest $request): RedirectResponse
    {
        $tahunAjaranAktif = TahunAjaran::aktif();

        if (! $tahunAjaranAktif) {
            return back()->withErrors(['tahun_ajaran' => 'Belum ada tahun ajaran aktif.']);
        }

        $jenisRombel = JenisRombel::firstOrCreate(['tipe' => 'reguler'], ['nama' => 'Reguler']);

        KelasReguler::create([
            ...$request->validated(),
            'jenis_rombel_id' => $jenisRombel->id,
            'tahun_ajaran_id' => $tahunAjaranAktif->id,
        ]);

        return back()->with('success', 'Kelas reguler berhasil ditambahkan.');
    }

    public function update(UpdateKelasRegulerRequest $request, KelasReguler $kelasReguler): RedirectResponse
    {
        $kelasReguler->update($request->validated());

        return back()->with('success', 'Kelas reguler berhasil diperbarui.');
    }

    public function destroy(KelasReguler $kelasReguler): RedirectResponse
    {
        $kelasReguler->anggotaKelas()->delete();
        $kelasReguler->delete();

        return back()->with('success', 'Kelas reguler berhasil dihapus.');
    }

    public function importAnggota(ImportAnggotaKelasRequest $request, KelasReguler $kelasReguler, ImportAnggotaKelasService $service): RedirectResponse
    {
        $hasil = $service->importReguler($kelasReguler, $request->validated('nis_list'));

        return back()->with('importResult', $hasil);
    }

    public function hapusAnggota(KelasReguler $kelasReguler, AnggotaKelas $anggotaKelas): RedirectResponse
    {
        abort_unless($anggotaKelas->kelas_type === 'reguler' && $anggotaKelas->kelas_id === $kelasReguler->id, 404);

        $anggotaKelas->delete();

        return back()->with('success', 'Siswa berhasil dikeluarkan dari kelas.');
    }

    public function hapusSemuaAnggota(KelasReguler $kelasReguler): RedirectResponse
    {
        $jumlah = $kelasReguler->anggotaKelas()->count();
        $kelasReguler->anggotaKelas()->delete();

        activity('kelas')->causedBy(auth()->user())->log("Mengeluarkan semua anggota ({$jumlah} siswa) dari kelas {$kelasReguler->nama_kelas}.");

        return back()->with('success', "{$jumlah} anggota dikeluarkan dari kelas {$kelasReguler->nama_kelas}. Data siswa tidak dihapus.");
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $writer = new Writer();
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues(['nama_kelas', 'tingkat', 'username_wali_kelas']));
            $writer->addRow(Row::fromValues(['X-1', '10', 'budi123']));

            $writer->close();
        }, 'template_import_kelas_reguler.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(ImportKelasRequest $request, ImportKelasService $service): RedirectResponse
    {
        $hasil = $service->importReguler($request->file('file')->getRealPath());

        return back()->with('importResult', $hasil);
    }
}
