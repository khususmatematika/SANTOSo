<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportAnggotaKelasRequest;
use App\Http\Requests\Admin\ImportKelasRequest;
use App\Http\Requests\Admin\StoreKelasPilihanRequest;
use App\Http\Requests\Admin\UpdateKelasPilihanRequest;
use App\Models\AnggotaKelas;
use App\Models\Guru;
use App\Models\JenisRombel;
use App\Models\KelasPilihan;
use App\Models\TahunAjaran;
use App\Services\Referensi\ImportAnggotaKelasService;
use App\Services\Referensi\ImportKelasService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelasPilihanController extends Controller
{
    public function index(): Response
    {
        $tahunAjaranAktif = TahunAjaran::aktif();

        $kelasPilihan = KelasPilihan::with(['guruPengajar.user', 'anggotaKelas.siswa'])
            ->where('tahun_ajaran_id', $tahunAjaranAktif?->id)
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get()
            ->map(fn (KelasPilihan $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'tingkat' => $k->tingkat,
                'guru_pengajar_id' => $k->guru_pengajar_id,
                'guru_pengajar_nama' => $k->guruPengajar?->user->nama,
                'jumlah_siswa' => $k->anggotaKelas->count(),
                'anggota' => $k->anggotaKelas->sortBy(fn (AnggotaKelas $a) => mb_strtolower($a->siswa->nama))->values()->map(fn (AnggotaKelas $a) => [
                    'id' => $a->id,
                    'nama' => $a->siswa->nama,
                    'nis' => $a->siswa->nis,
                ]),
            ]);

        return Inertia::render('Admin/KelasPilihan/Index', [
            'kelasPilihan' => $kelasPilihan,
            'gurus' => Guru::with('user')->get()->map(fn (Guru $g) => [
                'id' => $g->id,
                'nama' => $g->user->nama,
            ]),
            'tahunAjaranAktif' => $tahunAjaranAktif,
        ]);
    }

    public function store(StoreKelasPilihanRequest $request): RedirectResponse
    {
        $tahunAjaranAktif = TahunAjaran::aktif();

        if (! $tahunAjaranAktif) {
            return back()->withErrors(['tahun_ajaran' => 'Belum ada tahun ajaran aktif.']);
        }

        $jenisRombel = JenisRombel::firstOrCreate(['tipe' => 'pilihan'], ['nama' => 'Pilihan']);

        KelasPilihan::create([
            ...$request->validated(),
            'jenis_rombel_id' => $jenisRombel->id,
            'tahun_ajaran_id' => $tahunAjaranAktif->id,
        ]);

        return back()->with('success', 'Kelas pilihan berhasil ditambahkan.');
    }

    public function update(UpdateKelasPilihanRequest $request, KelasPilihan $kelasPilihan): RedirectResponse
    {
        $kelasPilihan->update($request->validated());

        return back()->with('success', 'Kelas pilihan berhasil diperbarui.');
    }

    public function destroy(KelasPilihan $kelasPilihan): RedirectResponse
    {
        $kelasPilihan->anggotaKelas()->delete();
        $kelasPilihan->delete();

        return back()->with('success', 'Kelas pilihan berhasil dihapus.');
    }

    public function importAnggota(ImportAnggotaKelasRequest $request, KelasPilihan $kelasPilihan, ImportAnggotaKelasService $service): RedirectResponse
    {
        $hasil = $service->importPilihan($kelasPilihan, $request->validated('nis_list'));

        return back()->with('importResult', $hasil);
    }

    public function hapusAnggota(KelasPilihan $kelasPilihan, AnggotaKelas $anggotaKelas): RedirectResponse
    {
        abort_unless($anggotaKelas->kelas_type === 'pilihan' && $anggotaKelas->kelas_id === $kelasPilihan->id, 404);

        $anggotaKelas->delete();

        return back()->with('success', 'Siswa berhasil dikeluarkan dari kelas.');
    }

    public function hapusSemuaAnggota(KelasPilihan $kelasPilihan): RedirectResponse
    {
        $jumlah = $kelasPilihan->anggotaKelas()->count();
        $kelasPilihan->anggotaKelas()->delete();

        activity('kelas')->causedBy(auth()->user())->log("Mengeluarkan semua anggota ({$jumlah} siswa) dari kelas {$kelasPilihan->nama_kelas}.");

        return back()->with('success', "{$jumlah} anggota dikeluarkan dari kelas {$kelasPilihan->nama_kelas}. Data siswa tidak dihapus.");
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $writer = new Writer();
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues(['nama_kelas', 'tingkat', 'username_guru_pengajar']));
            $writer->addRow(Row::fromValues(['Lintas Minat Ekonomi', '11', 'budi123']));

            $writer->close();
        }, 'template_import_kelas_pilihan.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(ImportKelasRequest $request, ImportKelasService $service): RedirectResponse
    {
        $hasil = $service->importPilihan($request->file('file')->getRealPath());

        return back()->with('importResult', $hasil);
    }
}
