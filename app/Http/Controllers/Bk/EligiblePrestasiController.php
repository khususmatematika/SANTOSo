<?php

namespace App\Http\Controllers\Bk;

use App\Support\ExcelRapi;
use App\Http\Controllers\Controller;
use App\Models\EligiblePrestasiPengaturan;
use App\Models\PrestasiSiswa;
use App\Services\Eligible\EligiblePrestasiService;
use App\Services\Eligible\EligibleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** BK: potensi eligible yang memperhitungkan prestasi (sertifikat) + pengaturan bobotnya. */
class EligiblePrestasiController extends Controller
{
    public function __construct(private readonly EligiblePrestasiService $svc, private readonly EligibleService $elig)
    {
    }

    private function level(Request $r): string
    {
        $r->validate(['level' => ['nullable', 'in:X,XI,XII']]);

        return $r->query('level', 'XII');
    }

    public function index(Request $request): Response
    {
        $level = $this->level($request);

        return Inertia::render('Bk/EligiblePrestasi/Index', [
            'level' => $level,
            'levels' => array_keys(EligibleService::SMT),
            'data' => $this->svc->hitung($level),
            'tingkat' => PrestasiSiswa::TINGKAT,
            'kategori' => EligiblePrestasiPengaturan::KATEGORI,
            'bidang' => PrestasiSiswa::BIDANG,
            'tahunAjaran' => $this->elig->ta(),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'aktif' => ['required', 'boolean'],
            'bobot_rapor' => ['required', 'numeric', 'min:0', 'max:100'],
            'bobot_prestasi' => ['required', 'numeric', 'min:0', 'max:100'],
            'skor_maks' => ['required', 'numeric', 'min:1', 'max:1000'],
            'bidang' => ['required', 'array', 'min:1'],
            'bidang.*' => ['in:'.implode(',', array_keys(PrestasiSiswa::BIDANG))],
            'matriks' => ['required', 'array'],
            'matriks.*.*' => ['required', 'numeric', 'min:0', 'max:1000'],
        ], ['bidang.min' => 'Pilih minimal satu bidang prestasi.']);

        if ($v['bobot_rapor'] + $v['bobot_prestasi'] <= 0) {
            return back()->withErrors(['bobot_rapor' => 'Total bobot harus lebih dari 0.']);
        }

        $matriks = [];
        foreach (array_keys(PrestasiSiswa::TINGKAT) as $t) {
            foreach (array_keys(EligiblePrestasiPengaturan::KATEGORI) as $k) {
                $matriks[$t][$k] = (float) ($v['matriks'][$t][$k] ?? 0);
            }
        }

        $p = EligiblePrestasiPengaturan::first() ?? new EligiblePrestasiPengaturan();
        $p->fill([
            'aktif' => $v['aktif'], 'bobot_rapor' => $v['bobot_rapor'], 'bobot_prestasi' => $v['bobot_prestasi'], 'skor_maks' => $v['skor_maks'],
            'bidang' => array_values($v['bidang']), 'matriks' => $matriks, 'diubah_oleh' => $request->user()->id,
        ])->save();

        activity()->causedBy($request->user())->performedOn($p)->log('ubah pengaturan eligible prestasi');

        return back()->with('success', 'Pengaturan eligible prestasi disimpan.');
    }

    public function cabut(Request $request, PrestasiSiswa $prestasi): RedirectResponse
    {
        $v = $request->validate(['catatan' => ['required', 'string', 'max:300']], ['catatan.required' => 'Isi alasan pencabutan.']);

        $prestasi->update([
            'eligible_dicabut' => true,
            'eligible_dicabut_oleh' => $request->user()->id,
            'eligible_dicabut_at' => now(),
            'eligible_dicabut_catatan' => $v['catatan'],
        ]);

        activity()->causedBy($request->user())->performedOn($prestasi)->withProperties(['catatan' => $v['catatan']])->log('cabut prestasi dari perhitungan eligible');

        return back()->with('success', 'Prestasi dicabut dari perhitungan eligible.');
    }

    public function pulihkan(Request $request, PrestasiSiswa $prestasi): RedirectResponse
    {
        $prestasi->update(['eligible_dicabut' => false, 'eligible_dicabut_oleh' => null, 'eligible_dicabut_at' => null, 'eligible_dicabut_catatan' => null]);

        activity()->causedBy($request->user())->performedOn($prestasi)->log('pulihkan prestasi ke perhitungan eligible');

        return back()->with('success', 'Prestasi dihitung kembali dalam eligible.');
    }

    public function unduh(Request $request): StreamedResponse
    {
        $level = $this->level($request);
        $c = $this->svc->hitung($level);
        $p = $c['pengaturan'];
        $dicetak = 'Dicetak '.now()->format('d/m/Y H:i').' oleh '.$request->user()->nama;

        $baris = [];
        $sert = [];
        foreach ($c['rows'] as $r) {
            $status = ! $r['ikut'] ? 'Tidak ikut: '.$r['alasan'] : ($r['potensi_final'] ? 'Potensi eligible' : ($r['lengkap'] ? 'Di luar kuota' : 'Nilai belum lengkap'));
            $baris[] = [
                $r['rank_final'] ?? '', $r['nis'], $r['nama'], $r['kelas'], $r['nilai'] ?? '', $r['rank'] ?? '', $r['prestasi']['jumlah'], $r['prestasi']['skor'],
                ['v' => $r['final'] ?? '', 'g' => 'tebal'], $r['rank_kelas_final'] ?? '', ['v' => $status, 'g' => $r['potensi_final'] ? 'hijau' : (! $r['ikut'] || ! $r['lengkap'] ? 'kuning' : null)],
            ];
            foreach ($r['prestasi']['daftar'] as $s) {
                $sert[] = [$r['nama'], $r['kelas'], $s['nama'], $s['tingkat'], $s['peringkat'], $s['kategori'], $s['bidang'], $s['tanggal'], $s['poin']];
            }
        }

        $matriks = [];
        foreach (PrestasiSiswa::TINGKAT as $t => $nt) {
            $b = [$nt];
            foreach (array_keys(EligiblePrestasiPengaturan::KATEGORI) as $k) {
                $b[] = $p['matriks'][$t][$k] ?? 0;
            }
            $matriks[] = $b;
        }
        $kolomM = [['h' => 'Tingkat', 'w' => 20]];
        foreach (EligiblePrestasiPengaturan::KATEGORI as $nm) {
            $kolomM[] = ['h' => $nm, 'w' => 12, 'rata' => 'tengah'];
        }

        return ExcelRapi::unduh('eligible-prestasi-kelas-'.$level.'.xlsx', [
            [
                'nama' => 'Eligible + Prestasi '.$level,
                'judul' => 'Potensi Eligible + Prestasi Kelas '.$level,
                'sub' => [
                    'Tahun ajaran '.($this->elig->ta()?->nama ?? '-').' | Prestasi '.($p['aktif'] ? 'DIPAKAI' : 'tidak dipakai').' | Bobot rapor '.$p['bobot_rapor'].' : prestasi '.$p['bobot_prestasi'].' | Skor maks '.$p['skor_maks'],
                    'Kuota '.$c['kuota_n'].' siswa dari '.$c['total'].' | Potensi tanpa prestasi '.$c['jml_potensi'].' | Potensi dengan prestasi '.$c['jml_potensi_final'],
                    $dicetak,
                ],
                'kolom' => [
                    ['h' => 'Peringkat Akhir', 'w' => 11, 'rata' => 'tengah'], ['h' => 'NIS', 'w' => 12, 'rata' => 'tengah'], ['h' => 'Nama', 'w' => 36], ['h' => 'Kelas', 'w' => 10, 'rata' => 'tengah'],
                    ['h' => 'Nilai Rapor', 'w' => 12, 'rata' => 'tengah', 'fmt' => '0.00'], ['h' => 'Peringkat Rapor', 'w' => 11, 'rata' => 'tengah'], ['h' => 'Jumlah Sertifikat', 'w' => 11, 'rata' => 'tengah'],
                    ['h' => 'Skor Prestasi', 'w' => 11, 'rata' => 'tengah', 'fmt' => '0.00'], ['h' => 'Nilai Akhir', 'w' => 12, 'rata' => 'tengah', 'fmt' => '0.00'], ['h' => 'Peringkat Kelas', 'w' => 11, 'rata' => 'tengah'], ['h' => 'Status', 'w' => 30],
                ],
                'baris' => $baris, 'beku' => 3,
            ],
            [
                'nama' => 'Sertifikat', 'judul' => 'Sertifikat Prestasi yang Dihitung (Kelas '.$level.')', 'sub' => ['Hanya prestasi yang sudah diverifikasi wali kelas', $dicetak],
                'kolom' => [['h' => 'Nama Siswa', 'w' => 36], ['h' => 'Kelas', 'w' => 10, 'rata' => 'tengah'], ['h' => 'Prestasi', 'w' => 44, 'wrap' => true], ['h' => 'Tingkat', 'w' => 16], ['h' => 'Peringkat', 'w' => 18], ['h' => 'Kategori', 'w' => 12], ['h' => 'Bidang', 'w' => 14], ['h' => 'Tanggal', 'w' => 14, 'rata' => 'tengah'], ['h' => 'Poin', 'w' => 10, 'rata' => 'tengah']],
                'baris' => $sert, 'beku' => 1,
            ],
            ['nama' => 'Poin per Sertifikat', 'judul' => 'Poin Sertifikat (Tingkat x Peringkat)', 'sub' => ['Pengaturan BK yang dipakai untuk perhitungan ini', $dicetak], 'kolom' => $kolomM, 'baris' => $matriks],
        ]);
    }

}
