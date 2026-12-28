<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class AuditTrailController extends Controller
{
    public function index(): Response
    {
        $logs = Activity::with('causer')
            ->latest()
            ->paginate(30)
            ->through(fn (Activity $log) => [
                'id' => $log->id,
                'waktu' => $log->created_at->format('d-m-Y H:i'),
                'pelaku' => $log->causer?->nama ?? 'Sistem',
                'aksi' => $log->event,
                'model' => class_basename($log->subject_type),
                'deskripsi' => $log->description,
            ]);

        return Inertia::render('Admin/AuditTrail/Index', [
            'logs' => $logs,
        ]);
    }
}
