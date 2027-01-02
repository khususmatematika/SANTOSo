<?php

namespace App\Http\Controllers\Bersama;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\KelasReguler;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\Akademik\KelasService;
use App\Services\Kesiswaan\RekapSiswaService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rekap kehadiran + pelanggaran per kelas dan per siswa.
 * Tatib, admin, BK, dan kepala sekolah melihat semua kelas; guru hanya kelas yang ia walikan.
 */
class RekapKelasController extends Controller
{
    public function __construct(
        private readonly KelasService $kelasService,
        private readonly RekapSiswaService $rekap,
    ) {
    }

    public function kelas(Request $request): Response
    {
        $request->validate(['semester' => ['nullable', 'in:ganjil,genap,semua'], 'kelas' => ['nullable', 'integer']]);

        $ta = TahunAjaran::aktif();
        $semester = $request->query('semester', $ta?->semester_aktif ?? 'ganjil');
        $daftar = $this->kelasBolehDilihat($request, $ta);

        abort_if($daftar->isEmpty() && $request->user()->hasRole('guru') && ! $this->lihatSemua($request), 403, 'Anda bukan wali kelas.');

        $kelas = $daftar->firstWhere('id', (int) $request->query('kelas')) ?? $daftar->first();

        $rows = collect();

        if ($kelas && $ta) {
            $siswa = $this->kelasService->siswaDiKelas('reguler', $kelas->id, $ta->id);
            $ids = $siswa->pluck('id')->all();
            $semesterFilter = $semester === 'semua' ? null : $semester;
            $hadir = $this->rekap->kehadiran($ids, $ta->id, $semesterFilter);
            $langgar = $this->rekap->pelanggaran($ids, $ta->id);

            $rows = $siswa->map(fn (Siswa $s) => [
                'id' => $s->id,
                'nama' => $s->nama,
                'nis' => $s->nis,
                'hadir' => $hadir[$s->id],
                'pelanggaran' => $langgar[$s->id],
            ])->values();
        }

        return Inertia::render('Rekap/Kelas', [
            'kelasList' => $daftar->map(fn (KelasReguler $k) => ['id' => $k->id, 'nama' => $k->nama_kelas, 'wali' => $k->waliKelas?->user?->nama])->values(),
            'kelas' => $kelas ? ['id' => $kelas->id, 'nama' => $kelas->nama_kelas, 'wali' => $kelas->waliKelas?->user?->nama] : null,
            'rows' => $rows,
            'filters' => ['semester' => $semester, 'kelas' => $kelas?->id],
            'tahunAjaran' => $ta,
            'modeWali' => ! $this->lihatSemua($request),
        ]);
    }

    public function siswa(Request $request, Siswa $siswa): Response
    {
        $request->validate(['semester' => ['nullable', 'in:ganjil,genap,semua']]);

        $ta = TahunAjaran::aktif();
        abort_unless($ta, 404);

        $kelas = $this->kelasService->kelasRegulerSiswa($siswa->id, $ta->id);
        $boleh = $this->kelasBolehDilihat($request, $ta);

        abort_unless($kelas && $boleh->contains('id', $kelas->id), 403);

        $semester = $request->query('semester', $ta->semester_aktif);
        $semesterFilter = $semester === 'semua' ? null : $semester;

        return Inertia::render('Rekap/Siswa', [
            'siswa' => [
                'id' => $siswa->id,
                'nama' => $siswa->nama,
                'nis' => $siswa->nis,
                'nisn' => $siswa->nisn,
                'agama' => $siswa->agama,
                'no_whatsapp' => $siswa->no_whatsapp,
                'kelas' => $kelas->nama_kelas,
                'kelas_id' => $kelas->id,
            ],
            'kehadiran' => $this->rekap->kehadiran([$siswa->id], $ta->id, $semesterFilter)[$siswa->id],
            'tidakHadir' => $this->rekap->riwayatTidakHadir($siswa->id, $ta->id, $semesterFilter),
            'pelanggaran' => $this->rekap->detailPelanggaran($siswa->id, $ta->id),
            'filters' => ['semester' => $semester],
        ]);
    }

    /** Unduh Excel rekap satu kelas: ringkasan per siswa + rincian pelanggaran. */
    public function unduhKelas(Request $request): StreamedResponse
    {
        $request->validate(['semester' => ['nullable', 'in:ganjil,genap,semua'], 'kelas' => ['nullable', 'integer']]);

        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');

        $semester = $request->query('semester', $ta->semester_aktif ?? 'ganjil');
        $daftar = $this->kelasBolehDilihat($request, $ta);
        $kelas = $daftar->firstWhere('id', (int) $request->query('kelas')) ?? $daftar->first();
        abort_unless($kelas, 403, 'Tidak ada kelas yang dapat diunduh.');

        $siswa = $this->kelasService->siswaDiKelas('reguler', $kelas->id, $ta->id)->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)->values();
        $ids = $siswa->pluck('id')->all();
        $hadir = $this->rekap->kehadiran($ids, $ta->id, $semester === 'semua' ? null : $semester);
        $langgar = $this->rekap->pelanggaran($ids, $ta->id);
        $labelSemester = $semester === 'semua' ? 'Satu tahun' : 'Semester '.$semester;

        return $this->kirim('rekap-kelas-'.$this->amanNama($kelas->nama_kelas).'-'.$semester.'.xlsx', function (Writer $w, Style $tebal) use ($siswa, $hadir, $langgar, $kelas, $ta, $labelSemester): void {
            $w->getCurrentSheet()->setName('Rekap Kelas');
            $w->addRow(Row::fromValues(['Rekap Kehadiran & Pelanggaran Siswa - Kelas '.$kelas->nama_kelas], $tebal));
            $w->addRow(Row::fromValues(['Tahun ajaran '.$ta->nama.' - '.$labelSemester.' - Wali kelas: '.($kelas->waliKelas?->user?->nama ?? '-')]));
            $w->addRow(Row::fromValues([]));
            $w->addRow(Row::fromValues(['No', 'Nama', 'NIS', 'Hadir', 'Dispen', 'Sakit', 'Izin', 'Alpa', 'Total Pertemuan', '% Hadir', 'Jumlah Pelanggaran', 'Poin Pelanggaran (bersih)', 'Tingkat SP'], $tebal));

            foreach ($siswa as $i => $s) {
                $h = $hadir[$s->id];
                $p = $langgar[$s->id];
                $w->addRow(Row::fromValues([$i + 1, $s->nama, (string) $s->nis, $h['hadir'], $h['dispen'], $h['sakit'], $h['izin'], $h['alpa'], $h['total'], $h['persen'] === null ? '-' : $h['persen'].'%', $p['jumlah'], $p['poin'], $p['sp'] ?? '-']));
            }

            $w->addNewSheetAndMakeItCurrent()->setName('Rincian Pelanggaran');
            $w->addRow(Row::fromValues(['No', 'Nama', 'NIS', 'Tanggal', 'Kode', 'Pelanggaran', 'Kategori', 'Poin', 'Keterangan', 'Pencatat'], $tebal));
            $no = 0;

            foreach ($siswa as $s) {
                foreach ($this->rekap->detailPelanggaran($s->id, $ta->id)['riwayat'] as $r) {
                    $w->addRow(Row::fromValues([++$no, $s->nama, (string) $s->nis, $r['tanggal'], $r['kode'] ?? '-', $r['nama'], $r['kategori'] ?? '-', $r['poin'], $r['keterangan'] ?? '', $r['pencatat'] ?? '-']));
                }
            }
        });
    }

    /** Unduh Excel rekap satu siswa: ringkasan, riwayat tidak hadir, riwayat pelanggaran. */
    public function unduhSiswa(Request $request, Siswa $siswa): StreamedResponse
    {
        $request->validate(['semester' => ['nullable', 'in:ganjil,genap,semua']]);

        $ta = TahunAjaran::aktif();
        abort_unless($ta, 404);

        $kelas = $this->kelasService->kelasRegulerSiswa($siswa->id, $ta->id);
        abort_unless($kelas && $this->kelasBolehDilihat($request, $ta)->contains('id', $kelas->id), 403);

        $semester = $request->query('semester', $ta->semester_aktif);
        $filter = $semester === 'semua' ? null : $semester;
        $h = $this->rekap->kehadiran([$siswa->id], $ta->id, $filter)[$siswa->id];
        $tidakHadir = $this->rekap->riwayatTidakHadir($siswa->id, $ta->id, $filter, 1000);
        $detail = $this->rekap->detailPelanggaran($siswa->id, $ta->id);

        return $this->kirim('rekap-siswa-'.$this->amanNama($siswa->nama).'-'.$semester.'.xlsx', function (Writer $w, Style $tebal) use ($siswa, $kelas, $ta, $semester, $h, $tidakHadir, $detail): void {
            $w->getCurrentSheet()->setName('Ringkasan');
            $w->addRow(Row::fromValues(['Rekap Kehadiran & Pelanggaran - '.$siswa->nama], $tebal));
            $w->addRow(Row::fromValues(['Kelas', $kelas->nama_kelas]));
            $w->addRow(Row::fromValues(['NIS / NISN', $siswa->nis.' / '.$siswa->nisn]));
            $w->addRow(Row::fromValues(['Tahun ajaran', $ta->nama.' - '.($semester === 'semua' ? 'Satu tahun' : 'Semester '.$semester)]));
            $w->addRow(Row::fromValues([]));
            $w->addRow(Row::fromValues(['Kehadiran'], $tebal));

            foreach (['hadir' => 'Hadir', 'dispen' => 'Dispen', 'sakit' => 'Sakit', 'izin' => 'Izin', 'alpa' => 'Alpa', 'total' => 'Total pertemuan'] as $k => $label) {
                $w->addRow(Row::fromValues([$label, $h[$k]]));
            }

            $w->addRow(Row::fromValues(['% Hadir', $h['persen'] === null ? '-' : $h['persen'].'%']));
            $w->addRow(Row::fromValues([]));
            $w->addRow(Row::fromValues(['Pelanggaran'], $tebal));
            $w->addRow(Row::fromValues(['Jumlah pelanggaran', $detail['jumlah']]));
            $w->addRow(Row::fromValues(['Poin pelanggaran', $detail['poin_pelanggaran']]));
            $w->addRow(Row::fromValues(['Kredit prestasi', $detail['poin_prestasi']]));
            $w->addRow(Row::fromValues(['Total poin (bersih)', $detail['total_poin']]));
            $w->addRow(Row::fromValues(['Tingkat SP saat ini', $detail['sp_saat_ini']['nama'] ?? '-']));

            $w->addNewSheetAndMakeItCurrent()->setName('Tidak Hadir');
            $w->addRow(Row::fromValues(['Tanggal', 'Jam', 'Mata Pelajaran', 'Status', 'Keterangan'], $tebal));

            foreach ($tidakHadir as $r) {
                $w->addRow(Row::fromValues([$r['tanggal'], $r['jam'], $r['mata_pelajaran'], ucfirst(str_replace('_', ' ', $r['status'])), $r['keterangan'] ?? '']));
            }

            $w->addNewSheetAndMakeItCurrent()->setName('Pelanggaran');
            $w->addRow(Row::fromValues(['Tanggal', 'Kode', 'Pelanggaran', 'Kategori', 'Poin', 'Keterangan', 'Pencatat'], $tebal));

            foreach ($detail['riwayat'] as $r) {
                $w->addRow(Row::fromValues([$r['tanggal'], $r['kode'] ?? '-', $r['nama'], $r['kategori'] ?? '-', $r['poin'], $r['keterangan'] ?? '', $r['pencatat'] ?? '-']));
            }
        });
    }

    private function amanNama(string $nama): string
    {
        return trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', \Illuminate\Support\Str::ascii($nama)), '-') ?: 'rekap';
    }

    private function kirim(string $nama, \Closure $isi): StreamedResponse
    {
        return response()->streamDownload(function () use ($isi): void {
            $writer = new Writer();
            $writer->openToFile('php://output');
            $isi($writer, (new Style())->setFontBold());
            $writer->close();
        }, $nama, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function lihatSemua(Request $request): bool
    {
        return $request->user()->hasAnyRole(['admin', 'admin_kesiswaan', 'tatib', 'bk', 'kepala_sekolah']);
    }

    /** @return Collection<int, KelasReguler> */
    private function kelasBolehDilihat(Request $request, ?TahunAjaran $ta): Collection
    {
        if (! $ta) {
            return collect();
        }

        if ($this->lihatSemua($request)) {
            return $this->kelasService->kelasReguler($ta->id);
        }

        $guru = Guru::where('user_id', $request->user()->id)->first();

        if (! $guru) {
            return collect();
        }

        return KelasReguler::with('waliKelas.user')
            ->where('tahun_ajaran_id', $ta->id)
            ->where('wali_kelas_id', $guru->id)
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get();
    }
}
