<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportSiswaRequest;
use App\Http\Requests\Admin\StoreSiswaRequest;
use App\Http\Requests\Admin\UpdateSiswaRequest;
use App\Models\Siswa;
use App\Services\Referensi\ImportSiswaService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SiswaController extends Controller
{
    public function index(): Response
    {
        $kelas = [];
        foreach (['X', 'XI', 'XII'] as $l) {
            foreach (app(\App\Services\Eligible\EligibleService::class)->siswaLevel($l) as $s) {
                $kelas[$s['id']] = $s['kelas'];
            }
        }

        return Inertia::render('Admin/Siswa/Index', [
            'siswas' => Siswa::orderBy('nama')->get()->map(fn (Siswa $s) => $s->toArray() + ['kelas' => $kelas[$s->id] ?? null]),
        ]);
    }

    public function store(StoreSiswaRequest $request): RedirectResponse
    {
        Siswa::create($request->validated());

        return back()->with('success', 'Siswa berhasil ditambahkan.');
    }

    public function update(UpdateSiswaRequest $request, Siswa $siswa): RedirectResponse
    {
        $siswa->update($request->validated());

        return back()->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Siswa $siswa): RedirectResponse
    {
        $siswa->delete();

        return back()->with('success', 'Siswa berhasil dihapus.');
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $writer = new Writer();
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues(['nama', 'nis', 'nisn', 'agama', 'password_siswa', 'password_ortu']));
            $writer->addRow(Row::fromValues(['Siti Aminah', '2025001', '0051234567', 'Islam', 'siswa2025001', 'ortu2025001']));

            $writer->close();
        }, 'template_import_siswa.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(ImportSiswaRequest $request, ImportSiswaService $service): RedirectResponse
    {
        $hasil = $service->import($request->file('file')->getRealPath());

        return back()->with('importResult', $hasil);
    }
}
