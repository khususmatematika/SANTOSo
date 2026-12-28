<?php

declare(strict_types=1);

namespace App\BankSoal\Http\Controllers\Teacher;

use App\BankSoal\Actions\Package\ReplacePackageFiles;
use App\Http\Controllers\Controller;
use App\BankSoal\Http\Requests\Teacher\ReplaceFilesRequest;
use App\BankSoal\Models\QuestionPackage;
use Illuminate\Http\RedirectResponse;

class PackageFileController extends Controller
{
    public function store(ReplaceFilesRequest $request, QuestionPackage $package, ReplacePackageFiles $action): RedirectResponse
    {
        $action->handle($package, $request->user(), $request->file('kisi_kisi'), $request->file('naskah'));

        return back()->with('success', 'Berkas diterima. Butir diekstrak ulang dan menggantikan nomor yang ada.');
    }
}
