<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalPelajaran;
use App\Models\JurnalMengajar;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JurnalMonitoringController extends Controller
{
    public function index(Request $request): Response
    {
        $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d']]);

        $ta = TahunAjaran::aktif();
        $tanggal = Carbon::parse($request->query('tanggal', today()->toDateString()))->startOfDay();
        $hari = $tanggal->dayOfWeekIso;

        $rows = collect();

        if ($ta && $hari <= 5) {
            $jadwal = JadwalPelajaran::with(['pembelajaran.mataPelajaran', 'pembelajaran.guru.user', 'pembelajaran.kelas'])
                ->where('tahun_ajaran_id', $ta->id)
                ->where('semester', $ta->semester_aktif)
                ->where('hari', $hari)
                ->orderBy('jam_mulai')
                ->get();

            $jurnal = JurnalMengajar::withCount([
                'presensi as jumlah_tidak_hadir' => fn ($q) => $q->where('status', '!=', 'hadir'),
            ])
                ->whereIn('jadwal_pelajaran_id', $jadwal->pluck('id'))
                ->whereDate('tanggal', $tanggal->toDateString())
                ->get()
                ->keyBy('jadwal_pelajaran_id');

            $kegiatan = app(\App\Services\Jurnal\KegiatanSekolahService::class)->peta($jadwal, $tanggal);

            $rows = $jadwal->map(function (JadwalPelajaran $j) use ($jurnal, $kegiatan) {
                $jr = $jurnal->get($j->id);

                return [
                    'id' => $j->id,
                    'jam' => substr($j->jam_mulai, 0, 5).' - '.substr($j->jam_selesai, 0, 5),
                    'kelas' => $j->pembelajaran?->kelas?->nama_kelas ?? '-',
                    'mata_pelajaran' => $j->pembelajaran?->mataPelajaran?->nama ?? '-',
                    'guru' => $j->pembelajaran?->guru?->user?->nama ?? '-',
                    'terisi' => $jr !== null || $kegiatan->has($j->id),
                    'materi' => $jr?->materi ?? ($kegiatan->has($j->id) ? 'Kegiatan sekolah: '.$kegiatan->get($j->id) : null),
                    'jumlah_tidak_hadir' => $jr?->jumlah_tidak_hadir ?? 0,
                ];
            })->values();
        }

        return Inertia::render('Admin/Jurnal/Index', [
            'tanggal' => $tanggal->toDateString(),
            'labelTanggal' => $tanggal->locale('id')->translatedFormat('l, d F Y'),
            'hariLibur' => $hari > 5,
            'rows' => $rows,
            'ringkasan' => [
                'total' => $rows->count(),
                'terisi' => $rows->where('terisi', true)->count(),
                'belum' => $rows->where('terisi', false)->count(),
            ],
        ]);
    }
}
