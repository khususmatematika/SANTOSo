<?php

declare(strict_types=1);

namespace App\BankSoal\Providers;

use App\BankSoal\Models\QuestionPackage;
use App\BankSoal\Policies\QuestionPackagePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class BankSoalServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Gate::policy(QuestionPackage::class, QuestionPackagePolicy::class);
    }
}
