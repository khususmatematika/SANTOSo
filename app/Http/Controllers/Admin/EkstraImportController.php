<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportMataPelajaranRequest;
use App\Services\Kesiswaan\ImportEkstraService;
use Illuminate\Http\RedirectResponse;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EkstraImportController extends Controller
{
    public function template(): StreamedResponse
    {
        abort_unless(auth()->user()->bisaKesiswaan(), 403);

        return response()->streamDownload(function () {
            $w = new Writer();
            $w->openToFile('php://output');

            $w->getCurrentSheet()->setName('Kegiatan');
            $w->addRow(Row::fromValues(['kegiatan', 'jenis', 'hari', 'pembina']));
            $w->addRow(Row::fromValues(['Pramuka', 'pramuka', 'Jumat', 'budi.santoso,siti.aminah']));
            $w->addRow(Row::fromValues(['Paskibra', 'ekstrakurikuler', 'Selasa, Sabtu', 'agus']));
            $w->addRow(Row::fromValues(['Latihan OSN Matematika', 'bakat istimewa', 'Rabu, Kamis', 'dewi']));

            $w->close();
        }, 'template_impor_ekstra_bi.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function import(ImportMataPelajaranRequest $request, ImportEkstraService $service): RedirectResponse
    {
        abort_unless(auth()->user()->bisaKesiswaan(), 403);

        return back()->with('importResult', $service->import($request->file('file')->getRealPath()));
    }
}
