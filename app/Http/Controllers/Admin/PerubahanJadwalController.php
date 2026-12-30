<?php

namespace App\Http\Controllers\Admin;

use App\BankSoal\Support\Notify;
use App\Http\Controllers\Controller;
use App\Models\PermintaanPerubahanJadwal;
use App\Services\Jadwal\JadwalService;
use App\Services\Push\PushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Persetujuan admin atas pengajuan perubahan jadwal dari guru. */
class PerubahanJadwalController extends Controller
{
    public function __construct(private readonly JadwalService $jadwalService)
    {
    }

    public function index(Request $request): Response
    {
        $status = $request->query('status', 'menunggu');
        $status = in_array($status, ['menunggu', 'disetujui', 'ditolak', 'dibatalkan', 'semua'], true) ? $status : 'menunggu';
        $hari = config('santoso.hari');

        $baris = PermintaanPerubahanJadwal::with(['guru.user', 'jadwal.pembelajaran.mataPelajaran', 'jadwal.pembelajaran.kelas', 'pemroses'])
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->orderByRaw("status = 'menunggu' desc")
            ->latest()
            ->limit(200)
            ->get()
            ->map(fn (PermintaanPerubahanJadwal $p) => [
                'id' => $p->id,
                'guru' => $p->guru?->user?->nama ?? '-',
                'mata_pelajaran' => $p->jadwal?->pembelajaran?->mataPelajaran?->nama ?? '-',
                'kelas' => $p->jadwal?->pembelajaran?->kelas?->nama_kelas ?? '-',
                'lama' => ($hari[$p->hari_lama] ?? '?').', '.substr($p->jam_mulai_lama, 0, 5).' - '.substr($p->jam_selesai_lama, 0, 5).($p->ruang_lama ? ' ('.$p->ruang_lama.')' : ''),
                'baru' => ($hari[$p->hari_baru] ?? '?').', '.substr($p->jam_mulai_baru, 0, 5).' - '.substr($p->jam_selesai_baru, 0, 5).($p->ruang_baru ? ' ('.$p->ruang_baru.')' : ''),
                'alasan' => $p->alasan,
                'status' => $p->status,
                'catatan_admin' => $p->catatan_admin,
                'diajukan' => $p->created_at->locale('id')->translatedFormat('d M Y H:i'),
                'diproses' => $p->diproses_pada?->locale('id')->translatedFormat('d M Y H:i'),
                'pemroses' => $p->pemroses?->nama,
            ]);

        return Inertia::render('Admin/PerubahanJadwal/Index', [
            'permintaan' => $baris,
            'status' => $status,
            'jumlahMenunggu' => PermintaanPerubahanJadwal::where('status', 'menunggu')->count(),
        ]);
    }

    public function setujui(Request $request, PermintaanPerubahanJadwal $permintaan): RedirectResponse
    {
        $request->validate(['catatan_admin' => ['nullable', 'string', 'max:500']]);

        if ($permintaan->status !== 'menunggu') {
            return back()->withErrors(['perubahan' => 'Pengajuan ini sudah diproses.']);
        }

        $jadwal = $permintaan->jadwal()->with('pembelajaran')->first();

        if (! $jadwal || ! $jadwal->pembelajaran) {
            return back()->withErrors(['perubahan' => 'Jadwal asal sudah tidak ada.']);
        }

        // Cek ulang bentrok: jadwal lain mungkin berubah sejak guru mengajukan.
        $bentrok = $this->jadwalService->cekBentrok(
            $jadwal->pembelajaran,
            (int) $permintaan->hari_baru,
            substr($permintaan->jam_mulai_baru, 0, 5),
            substr($permintaan->jam_selesai_baru, 0, 5),
            $jadwal->id,
        );

        if ($bentrok) {
            return back()->withErrors(['perubahan' => 'Tidak dapat disetujui: '.$bentrok]);
        }

        DB::transaction(function () use ($permintaan, $jadwal, $request) {
            $jadwal->update([
                'hari' => $permintaan->hari_baru,
                'jam_mulai' => $permintaan->jam_mulai_baru,
                'jam_selesai' => $permintaan->jam_selesai_baru,
                'ruang' => $permintaan->ruang_baru,
            ]);

            $permintaan->update([
                'status' => 'disetujui',
                'catatan_admin' => $request->input('catatan_admin'),
                'diproses_oleh' => $request->user()->id,
                'diproses_pada' => now(),
            ]);
        });

        $this->kabari($permintaan, true);

        return back()->with('success', 'Pengajuan disetujui dan jadwal sudah diperbarui.');
    }

    public function tolak(Request $request, PermintaanPerubahanJadwal $permintaan): RedirectResponse
    {
        $request->validate(['catatan_admin' => ['required', 'string', 'max:500']], ['catatan_admin.required' => 'Tulis alasan penolakan.']);

        if ($permintaan->status !== 'menunggu') {
            return back()->withErrors(['perubahan' => 'Pengajuan ini sudah diproses.']);
        }

        $permintaan->update([
            'status' => 'ditolak',
            'catatan_admin' => $request->input('catatan_admin'),
            'diproses_oleh' => $request->user()->id,
            'diproses_pada' => now(),
        ]);

        $this->kabari($permintaan, false);

        return back()->with('success', 'Pengajuan ditolak.');
    }

    private function kabari(PermintaanPerubahanJadwal $p, bool $setuju): void
    {
        $userId = $p->guru?->user_id;
        $judul = $setuju ? 'Perubahan jadwal disetujui' : 'Perubahan jadwal ditolak';
        $isi = $setuju ? 'Jadwal mengajar Anda sudah diperbarui oleh admin.' : 'Pengajuan ditolak: '.$p->catatan_admin;

        Notify::to($userId, $judul, $isi, route('guru.dashboard'), 'info');
        app(PushService::class)->kirimKeUser($userId, $judul, $isi, route('guru.dashboard', [], false), 'jadwal-guru');
    }
}
