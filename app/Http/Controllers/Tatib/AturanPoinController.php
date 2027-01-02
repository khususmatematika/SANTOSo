<?php

namespace App\Http\Controllers\Tatib;

use App\Http\Controllers\Controller;
use App\Models\JenisPelanggaran;
use App\Models\PembinaanBk;
use App\Models\TingkatSp;
use App\Http\Requests\Admin\ImportMataPelajaranRequest;
use App\Services\Kesiswaan\ImportAturanPoinService;
use Illuminate\Http\RedirectResponse;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AturanPoinController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Tatib/AturanPoin/Index', [
            'jenis' => JenisPelanggaran::withCount('pelanggaran')->orderByRaw('kelompok is null')->orderBy('kelompok')->orderBy('no_urut')->orderBy('kode')->get()->map(fn (JenisPelanggaran $j) => [
                'id' => $j->id,
                'kode' => $j->kode,
                'kelompok' => $j->kelompok,
                'langsung_dikembalikan' => $j->langsung_dikembalikan,
                'nama' => $j->nama,
                'kategori' => $j->kategori,
                'poin' => $j->poin,
                'aktif' => $j->aktif,
                'dipakai' => $j->pelanggaran_count,
            ]),
            'sp' => TingkatSp::orderBy('ambang_poin')->get()->map(fn (TingkatSp $t) => [
                'id' => $t->id,
                'nama' => $t->nama,
                'ambang_poin' => $t->ambang_poin,
                'batas_atas' => $t->batas_atas,
                'pembina' => $t->pembina,
                'tindakan' => $t->tindakan,
            ]),
        ]);
    }

    /** Ganti berkas PDF Buku Tata Tertib yang diunduh siswa dan orang tua. */
    public function unggahBuku(Request $request): RedirectResponse
    {
        $request->validate(['berkas' => ['required', 'file', 'mimes:pdf', 'max:30720']], [
            'berkas.required' => 'Pilih berkas PDF terlebih dahulu.',
            'berkas.mimes' => 'Berkas harus berformat PDF.',
            'berkas.max' => 'Ukuran berkas maksimal 30 MB.',
        ]);

        $tujuan = public_path('dokumen');
        if (! is_dir($tujuan)) {
            mkdir($tujuan, 0755, true);
        }
        $request->file('berkas')->move($tujuan, 'Buku-Tata-Tertib.pdf');

        return back()->with('success', 'PDF Buku Tata Tertib diganti.');
    }

    public function storeJenis(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:jenis_pelanggaran,kode'],
            'nama' => ['required', 'string', 'max:255'],
            'kelompok' => ['nullable', Rule::in(['A', 'B', 'C'])],
            'kategori' => ['required', Rule::in(['ringan', 'sedang', 'berat'])],
            'poin' => ['required', 'integer', 'min:1', 'max:1000'],
            'aktif' => ['required', 'boolean'],
            'langsung_dikembalikan' => ['boolean'],
        ]);

        JenisPelanggaran::create($validated);

        return back()->with('success', 'Jenis pelanggaran ditambahkan.');
    }

    public function updateJenis(Request $request, JenisPelanggaran $jenis): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('jenis_pelanggaran', 'kode')->ignore($jenis->id)],
            'nama' => ['required', 'string', 'max:255'],
            'kelompok' => ['nullable', Rule::in(['A', 'B', 'C'])],
            'kategori' => ['required', Rule::in(['ringan', 'sedang', 'berat'])],
            'poin' => ['required', 'integer', 'min:1', 'max:1000'],
            'aktif' => ['required', 'boolean'],
            'langsung_dikembalikan' => ['boolean'],
        ]);

        // Catatan: poin pada pelanggaran yang sudah tercatat tidak ikut berubah (snapshot).
        $jenis->update($validated);

        return back()->with('success', 'Jenis pelanggaran diperbarui.');
    }

    public function destroyJenis(JenisPelanggaran $jenis): RedirectResponse
    {
        if ($jenis->pelanggaran()->exists()) {
            return back()->withErrors(['jenis' => 'Jenis pelanggaran sudah dipakai pada data siswa. Nonaktifkan saja, jangan dihapus.']);
        }

        $jenis->delete();

        return back()->with('success', 'Jenis pelanggaran dihapus.');
    }

    public function storeSp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'ambang_poin' => ['required', 'integer', 'min:1', 'max:100000', 'unique:tingkat_sp,ambang_poin'],
            'batas_atas' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'pembina' => ['nullable', 'string', 'max:255'],
            'tindakan' => ['nullable', 'string', 'max:1000'],
        ]);

        TingkatSp::create($validated);

        return back()->with('success', 'Tingkat SP ditambahkan.');
    }

    public function updateSp(Request $request, TingkatSp $sp): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'ambang_poin' => ['required', 'integer', 'min:1', 'max:100000', Rule::unique('tingkat_sp', 'ambang_poin')->ignore($sp->id)],
            'batas_atas' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'pembina' => ['nullable', 'string', 'max:255'],
            'tindakan' => ['nullable', 'string', 'max:1000'],
        ]);

        $sp->update($validated);

        return back()->with('success', 'Tingkat SP diperbarui.');
    }

    public function destroySp(TingkatSp $sp): RedirectResponse
    {
        if (PembinaanBk::where('tingkat_sp_id', $sp->id)->exists()) {
            return back()->withErrors(['sp' => 'Tingkat SP ini sudah memiliki catatan pembinaan BK sehingga tidak dapat dihapus.']);
        }

        $sp->delete();

        return back()->with('success', 'Tingkat SP dihapus.');
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $w = new Writer();
            $w->openToFile('php://output');

            $w->getCurrentSheet()->setName('Pelanggaran');
            $w->addRow(Row::fromValues(['kode', 'nama', 'kategori', 'poin', 'aktif']));
            $w->addRow(Row::fromValues(['R01', 'Terlambat masuk sekolah', 'ringan', 5, 'ya']));
            $w->addRow(Row::fromValues(['S01', 'Membolos', 'sedang', 20, 'ya']));
            $w->addRow(Row::fromValues(['B01', 'Merokok di lingkungan sekolah', 'berat', 50, 'ya']));

            $w->addNewSheetAndMakeItCurrent()->setName('SP');
            $w->addRow(Row::fromValues(['nama', 'ambang_poin', 'tindakan']));
            $w->addRow(Row::fromValues(['SP 1', 25, 'Peringatan tertulis dan panggilan orang tua']));
            $w->addRow(Row::fromValues(['SP 2', 50, 'Pembinaan BK dan surat pernyataan']));
            $w->addRow(Row::fromValues(['SP 3', 75, 'Pembinaan khusus bersama orang tua']));

            $w->close();
        }, 'template_aturan_poin_sp.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function import(ImportMataPelajaranRequest $request, ImportAturanPoinService $service): RedirectResponse
    {
        return back()->with('importResult', $service->import($request->file('file')->getRealPath()));
    }
}
