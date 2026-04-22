<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\BatchLetterController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CompanySettingsController;
use App\Http\Controllers\SignatureController;
use App\Http\Controllers\LetterWorkflowController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

require __DIR__ . '/auth.php';

Route::middleware(['auth', 'verified'])->group(function () {

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Employees
    Route::resource('employees', EmployeeController::class);

    // Letters
    Route::prefix('letters')->name('letters.')->group(function () {
        Route::get('/',                     [LetterController::class, 'index'])->name('index');
        Route::post('/',                    [LetterController::class, 'store'])->name('store');
        Route::get('/{letter}',             [LetterController::class, 'show'])->name('show');
        Route::get('/{letter}/edit',        [LetterController::class, 'edit'])->name('edit');
        Route::put('/{letter}',             [LetterController::class, 'update'])->name('update');
        Route::delete('/{letter}',          [LetterController::class, 'destroy'])->name('destroy');
        Route::get('/{letter}/preview',     [LetterController::class, 'preview'])->name('preview');
        Route::get('/{letter}/download',    [LetterController::class, 'download'])->name('download');
        Route::post('/{letter}/regenerate', [LetterController::class, 'regenerate'])->name('regenerate');
    });

    // Letter Workflow
    Route::prefix('letters')->name('letters.')->group(function () {
        Route::post('/{letter}/submit-review', [LetterWorkflowController::class, 'submitForReview'])->name('submit-review');
        Route::post('/{letter}/approve',       [LetterWorkflowController::class, 'approve'])->name('approve');
        Route::post('/{letter}/reject',        [LetterWorkflowController::class, 'reject'])->name('reject');
        Route::post('/{letter}/sign',          [LetterWorkflowController::class, 'sign'])->name('sign');
        Route::post('/{letter}/return-draft',  [LetterWorkflowController::class, 'returnToDraft'])->name('return-draft');
        Route::post('/{letter}/cancel',        [LetterWorkflowController::class, 'cancel'])->name('cancel');
    });

    // Templates
    Route::prefix('templates')->name('templates.')->group(function () {
        Route::get('/',                     [TemplateController::class, 'index'])->name('index');
        Route::get('/create',               [TemplateController::class, 'create'])->name('create');
        Route::post('/',                    [TemplateController::class, 'store'])->name('store');
        Route::get('/{template}',           [TemplateController::class, 'show'])->name('show');
        Route::get('/{template}/edit',      [TemplateController::class, 'edit'])->name('edit');
        Route::put('/{template}',           [TemplateController::class, 'update'])->name('update');
        Route::delete('/{template}',        [TemplateController::class, 'destroy'])->name('destroy');
        Route::post('/{template}/duplicate', [TemplateController::class, 'duplicate'])->name('duplicate');
        Route::get('/{template}/preview',   [TemplateController::class, 'preview'])->name('preview');
    });

    // Batches
    Route::prefix('batches')->name('batches.')->group(function () {
        Route::get('/',        [BatchLetterController::class, 'index'])->name('index');
        Route::get('/create',  [BatchLetterController::class, 'create'])->name('create');
        Route::post('/',       [BatchLetterController::class, 'store'])->name('store');
        Route::get('/{batch}', [BatchLetterController::class, 'show'])->name('show');
    });

    // Signatures (Everyone can manage their own)
    Route::prefix('signatures')->name('signatures.')->group(function () {
        Route::get('/',                          [SignatureController::class, 'index'])->name('index');
        Route::post('/',                         [SignatureController::class, 'store'])->name('store');
        Route::post('/{signature}/make-default', [SignatureController::class, 'makeDefault'])->name('make-default');
        Route::post('/{signature}/toggle',       [SignatureController::class, 'toggleActive'])->name('toggle-active');
        Route::delete('/{signature}',            [SignatureController::class, 'destroy'])->name('destroy');
    });

    // Notifications
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/',               [NotificationController::class, 'index'])->name('index');
        Route::post('/mark-all-read', [NotificationController::class, 'markAllRead'])->name('mark-all-read');
        Route::post('/{id}/read',     [NotificationController::class, 'markAsRead'])->name('mark-as-read');
        Route::delete('/{id}',        [NotificationController::class, 'destroy'])->name('destroy');
        Route::post('/clear-read',    [NotificationController::class, 'clearRead'])->name('clear-read');
    });

    // Settings (Super Admin / HR Manager only)
    Route::middleware(['permission:manage users'])->group(function () {
        Route::get('/settings/company',  [CompanySettingsController::class, 'index'])->name('settings.company');
        Route::put('/settings/company',  [CompanySettingsController::class, 'update'])->name('settings.company.update');
    });

    // User Management (Super Admin only)
    Route::resource('users', UserController::class)->except(['show']);
});

use App\Services\MetricsService;

Route::get('/metrics', function (MetricsService $metricsService) {
    // if (request()->header('X-Prometheus-Token') !== env('PROMETHEUS_TOKEN')) {
    //     abort(403);
    // }



    // return response($metricsService->getMetrics())
    //     ->header('Content-Type', \Prometheus\RenderTextFormat::MIME_TYPE);


});

// Route::get('/prometheus', \Spatie\Prometheus\Http\Controllers\PrometheusMetricsController::class);

Route::get('/info', function () {
    phpinfo();
});
