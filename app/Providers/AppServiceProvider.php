<?php

namespace App\Providers;

use App\Models\Employee;
use App\Models\ConfirmationLetter;
use App\Services\LetterService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bind LetterService as singleton
        $this->app->singleton(LetterService::class);
    }

    public function boot(): void
    {
        // Use Tailwind-compatible pagination views
        Paginator::useBootstrapFive();

        // Auto-mark letters as outdated when employee is updated
        Employee::updated(function (Employee $employee) {
            /** @var LetterService $service */
            $service = app(LetterService::class);
            $service->markExistingLettersOutdated(
                $employee,
                'Employee details were updated'
            );
        });
    }
}
