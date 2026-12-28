<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportMataPelajaranRequest;
use App\Http\Requests\Admin\StoreMataPelajaranRequest;
use App\Http\Requests\Admin\UpdateMataPelajaranRequest;
use App\Models\MataPelajaran;
use App\Services\Referensi\ImportMataPelajaranService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MataPelajaranController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/MataPelajaran/Index', [
            'mataPelajarans' => MataPelajaran::orderBy('nama')->get(),
        ]);
    }

    public function store(StoreMataPelajaranRequest $request): RedirectResponse
    {
        MataPelajaran::create($request->validated());

        return back()->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function update(UpdateMataPelajaranRequest $request, MataPelajaran $mataPelajaran): RedirectResponse
    {
        $mataPelajaran->update($request->validated());

        return back()->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroy(MataPelajaran $mataPelajaran): RedirectResponse
    {
        $mataPelajaran->delete();

        return back()->with('success', 'Mata pelajaran berhasil dihapus.');
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $writer = new Writer();
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues(['nama', 'nama_singkat']));
            $writer->addRow(Row::fromValues(['Matematika', 'MTK']));

            $writer->close();
        }, 'template_import_mata_pelajaran.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(ImportMataPelajaranRequest $request, ImportMataPelajaranService $service): RedirectResponse
    {
        $hasil = $service->import($request->file('file')->getRealPath());

        return back()->with('importResult', $hasil);
    }
}
