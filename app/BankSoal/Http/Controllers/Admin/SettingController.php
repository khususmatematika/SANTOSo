<?php

declare(strict_types=1);

namespace App\BankSoal\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\BankSoal\Http\Requests\Admin\SettingRequest;
use App\BankSoal\Support\ActivityLogger;
use App\BankSoal\Support\ExportFormat;
use App\BankSoal\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('BankSoal/Admin/Settings', [
            'settings' => [
                'school_name' => Settings::get('school_name'),
                'allow_self_validation' => (bool) Settings::get('allow_self_validation'),
                'require_cross_validator_for_self' => (bool) Settings::get('require_cross_validator_for_self'),
                'export_format' => ExportFormat::get(),
            ],
            'fonts' => ExportFormat::fonts(),
            'pdf_enabled' => is_string(config('banksoal.soffice_path')) && config('banksoal.soffice_path') !== '',
        ]);
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        foreach ($request->validated() as $key => $value) {
            Settings::set($key, $value);
        }

        ActivityLogger::log('settings.updated', null, $request->validated());

        return back()->with('success', 'Pengaturan disimpan.');
    }
}
