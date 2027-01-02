<?php

declare(strict_types=1);

use App\BankSoal\Http\Controllers\Admin\ActivityLogController;
use App\BankSoal\Http\Controllers\Admin\ArchiveController;
use App\BankSoal\Http\Controllers\Admin\AssessmentPeriodController;
use App\BankSoal\Http\Controllers\Admin\PackageController as AdminPackageController;
use App\BankSoal\Http\Controllers\Admin\PackageDownloadController;
use App\BankSoal\Http\Controllers\Admin\SettingController;
use App\BankSoal\Http\Controllers\Admin\SinkronController;
use App\BankSoal\Http\Controllers\Admin\ValidatorController;
use App\BankSoal\Http\Controllers\Shared\ContextController;
use App\BankSoal\Http\Controllers\Shared\DashboardController;
use App\BankSoal\Http\Controllers\Shared\DownloadController;
use App\BankSoal\Http\Controllers\Shared\GuideController;
use App\BankSoal\Http\Controllers\Shared\NotificationController;
use App\BankSoal\Http\Controllers\Shared\PackageFileController;
use App\BankSoal\Http\Controllers\Teacher\ItemController as TeacherItemController;
use App\BankSoal\Http\Controllers\Teacher\PackageController as TeacherPackageController;
use App\BankSoal\Http\Controllers\Teacher\PackageFileController as TeacherPackageFileController;
use App\BankSoal\Http\Controllers\Teacher\TemplateController;
use App\BankSoal\Http\Controllers\Validator\InboxController;
use App\BankSoal\Http\Controllers\Validator\ReviewController;
use App\BankSoal\Http\Middleware\EnsureActiveRole;
use App\BankSoal\Http\Middleware\ScopeAcademicPeriod;
use App\BankSoal\Http\Middleware\SinkronBankSoal;
use App\BankSoal\Http\Middleware\TidakBeralihAkun;
use App\BankSoal\Support\ActiveRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Bank Soal di dalam SANTOSO
|--------------------------------------------------------------------------
| Semua rute berawalan /bank-soal dan nama bs.*. Login memakai SANTOSO.
*/
// Notifikasi dalam aplikasi: satu lonceng untuk seluruh SANTOSO (termasuk Bank Soal), semua pengguna masuk.
Route::middleware('auth')->prefix('notifikasi')->name('notifikasi.')->group(function (): void {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::post('/baca-semua', [NotificationController::class, 'readAll'])->name('read-all');
    Route::post('/{id}/baca', [NotificationController::class, 'read'])->name('read');
});

Route::middleware(['auth', 'role:admin|admin_kurikulum|guru|validator_soal', SinkronBankSoal::class, ScopeAcademicPeriod::class])
    ->prefix('bank-soal')->name('bs.')->group(function (): void {
        Route::get('/', function (Request $request) {
            // Menu SANTOSO membawa peran yang sedang aktif (admin/guru/validator): halaman awal mengikuti peran itu.
            $peran = $request->query('peran');
            if (is_string($peran) && $peran !== '') {
                ActiveRole::switchTo($request, $peran);
            }

            return redirect()->route(ActiveRole::homeRoute(ActiveRole::current($request)));
        })->name('home');

        Route::post('/role/switch', [ContextController::class, 'switchRole'])->name('role.switch');
        Route::post('/semester/switch', [ContextController::class, 'switchPeriod'])->name('period.switch');

        // Unduh berkas paket (terotorisasi: guru pemilik, validator terkait, admin)
        Route::get('/packages/{package}/files/{file}', [PackageFileController::class, 'show'])
            ->middleware('throttle:60,1')
            ->name('packages.files.download');

        // Rekap, soal tervalidasi, dan naskah final
        Route::middleware('throttle:30,1')->prefix('packages/{package}/downloads')->name('downloads.')->group(function (): void {
            Route::get('/recap', [DownloadController::class, 'recap'])->name('recap');
            Route::get('/validated', [DownloadController::class, 'validated'])->name('validated');
            Route::get('/cbt', [DownloadController::class, 'cbt'])->name('cbt');
            Route::post('/final', [DownloadController::class, 'requestFinal'])->name('final');
            Route::get('/export/{export}/{format}', [DownloadController::class, 'export'])->whereIn('format', ['docx', 'pdf'])->name('export');
        });

        // Panduan + template standar
        Route::get('/panduan', [GuideController::class, 'show'])->name('guide');
        Route::get('/templates/kisi-kisi', [TemplateController::class, 'blueprint'])->middleware('throttle:30,1')->name('templates.blueprint');
        Route::get('/templates/kisi-kisi-word', [TemplateController::class, 'blueprintWord'])->middleware('throttle:30,1')->name('templates.blueprint-word');
        Route::get('/templates/naskah', [TemplateController::class, 'naskah'])->middleware('throttle:30,1')->name('templates.naskah');


        // Guru
        Route::middleware(EnsureActiveRole::class.':teacher')->prefix('teacher')->name('teacher.')->group(function (): void {
            Route::get('/dashboard', [DashboardController::class, 'teacher'])->name('dashboard');

            Route::get('/packages', [TeacherPackageController::class, 'index'])->name('packages.index');
            Route::get('/packages/create', [TeacherPackageController::class, 'create'])->name('packages.create');
            Route::post('/packages', [TeacherPackageController::class, 'store'])->name('packages.store');
            Route::get('/packages/{package}', [TeacherPackageController::class, 'show'])->name('packages.show');
            Route::put('/packages/{package}', [TeacherPackageController::class, 'update'])->name('packages.update');
            Route::delete('/packages/{package}', [TeacherPackageController::class, 'destroy'])->name('packages.destroy');
            Route::post('/packages/{package}/files', [TeacherPackageFileController::class, 'store'])->name('packages.files.store');
            Route::post('/packages/{package}/submit', [TeacherPackageController::class, 'submit'])->middleware(TidakBeralihAkun::class)->name('packages.submit');
            Route::post('/packages/{package}/items', [TeacherItemController::class, 'store'])->name('items.store');
            Route::post('/packages/{package}/renumber', [TeacherItemController::class, 'renumber'])->name('items.renumber');
            Route::post('/packages/{package}/revision-document', [TeacherItemController::class, 'reviseDocument'])->name('items.revise-document');
            Route::put('/items/{item}', [TeacherItemController::class, 'update'])->name('items.update');
            Route::delete('/items/{item}', [TeacherItemController::class, 'destroy'])->name('items.destroy');
            Route::post('/items/{item}/images', [TeacherItemController::class, 'pasteImage'])->name('items.images.store');
            Route::post('/items/{item}/revision', [TeacherItemController::class, 'revise'])->name('items.revise');
        });

        // Validator
        Route::middleware(EnsureActiveRole::class.':validator')->prefix('validator')->name('validator.')->group(function (): void {
            Route::get('/dashboard', [DashboardController::class, 'validator'])->name('dashboard');

            Route::get('/inbox', [InboxController::class, 'index'])->name('inbox');
            Route::get('/packages/{package}/review/{number?}', [ReviewController::class, 'show'])->whereNumber('number')->name('review');
            Route::post('/items/{item}/approve', [ReviewController::class, 'approve'])->middleware(TidakBeralihAkun::class)->name('items.approve');
            Route::post('/items/{item}/request-change', [ReviewController::class, 'requestChange'])->middleware(TidakBeralihAkun::class)->name('items.request-change');
            Route::post('/items/{item}/reopen', [ReviewController::class, 'reopen'])->middleware(TidakBeralihAkun::class)->name('items.reopen');
        });

        // Admin
        Route::middleware(EnsureActiveRole::class.':admin')->prefix('admin')->name('admin.')->group(function (): void {
            Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
            Route::post('/sinkron', SinkronController::class)->middleware('throttle:6,1')->name('sinkron');

            Route::resource('periods', AssessmentPeriodController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::post('/periods/{period}/toggle', [AssessmentPeriodController::class, 'toggleStatus'])->name('periods.toggle');

            Route::get('/packages', [AdminPackageController::class, 'index'])->name('packages.index');
            Route::get('/packages/download', PackageDownloadController::class)->middleware('throttle:6,1')->name('packages.download');
            Route::delete('/packages/{package}', [AdminPackageController::class, 'destroy'])->name('packages.destroy');
            Route::post('/packages/{package}/lock', [AdminPackageController::class, 'lock'])->name('packages.lock');
            Route::post('/packages/{package}/renumber', [AdminPackageController::class, 'renumber'])->name('packages.renumber');
            Route::post('/packages/{package}/change-validator', [AdminPackageController::class, 'changeValidator'])->name('packages.change-validator');

            Route::get('/archive', [ArchiveController::class, 'index'])->name('archive.index');
            Route::post('/archive', [ArchiveController::class, 'store'])->name('archive.store');
            Route::delete('/archive/{archive}', [ArchiveController::class, 'destroy'])->name('archive.destroy');

            Route::get('/validators', [ValidatorController::class, 'index'])->name('validators.index');
            Route::post('/validators/{teacher}/toggle', [ValidatorController::class, 'toggle'])->name('validators.toggle');
            Route::put('/validators/{teacher}/scopes', [ValidatorController::class, 'scopes'])->name('validators.scopes');

            Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
            Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('logs.index');
        });
    });
