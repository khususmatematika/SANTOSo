<?php

declare(strict_types=1);

namespace App\BankSoal\Actions\Package;

use App\BankSoal\Exceptions\WorkflowException;
use App\BankSoal\Models\QuestionPackage;
use App\Models\User;
use App\BankSoal\Support\ActivityLogger;
use Illuminate\Support\Facades\Gate;

/**
 * Guru menghapus paket yang masih draft (soft delete). Paket yang sudah dikirim tidak dapat dihapus.
 */
final class DeleteDraftPackage
{
    public function handle(QuestionPackage $package, User $teacher): void
    {
        Gate::forUser($teacher)->authorize('manage', $package);

        if (! $package->isDraft()) {
            throw new WorkflowException('Paket yang sudah dikirim tidak dapat dihapus.');
        }

        ActivityLogger::log('package.deleted', $package, ['title' => $package->title], $teacher);

        $package->delete();
    }
}
