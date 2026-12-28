<?php

declare(strict_types=1);

namespace App\BankSoal\Actions\Package;

use App\BankSoal\Enums\FileKind;
use App\BankSoal\Exceptions\WorkflowException;
use App\BankSoal\Jobs\ExtractPackageItemsJob;
use App\BankSoal\Models\QuestionPackage;
use App\Models\User;
use App\BankSoal\Support\ActivityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

/**
 * Guru mengunggah/mengganti kisi-kisi dan/atau naskah pada paket draft lalu memicu ekstraksi ulang.
 * Ekstraksi ulang menggantikan seluruh butir draft.
 */
final class ReplacePackageFiles
{
    public function __construct(private readonly AttachPackageFile $attach)
    {
    }

    public function handle(QuestionPackage $package, User $teacher, ?UploadedFile $kisiKisi, ?UploadedFile $naskah): void
    {
        Gate::forUser($teacher)->authorize('manage', $package);

        if ($kisiKisi === null && $naskah === null) {
            throw new WorkflowException('Pilih berkas kisi-kisi atau naskah terlebih dahulu.');
        }

        if ($kisiKisi !== null) {
            $this->attach->handle($package, $kisiKisi, FileKind::KisiKisi, $teacher);
        }

        if ($naskah !== null) {
            $this->attach->handle($package, $naskah, FileKind::Naskah, $teacher);
        }

        \App\BankSoal\Support\RunJob::dispatch(new ExtractPackageItemsJob($package->id));

        ActivityLogger::log('package.files_replaced', $package, [], $teacher);
    }
}
