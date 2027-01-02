<?php

namespace App\Http\Controllers\Guru;

use App\BankSoal\Support\Notify;
use App\Http\Controllers\Controller;
use App\Models\JadwalPelajaran;
use App\Models\PermintaanPerubahanJadwal;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Jadwal\JadwalService;
use App\Services\Push\PushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Guru mengajukan perubahan jadwal mengajarnya. Jadwal TIDAK langsung berubah:
 * perubahan baru berlaku setelah admin menyetujui (Admin\PerubahanJadwalController).
 */
class PerubahanJadwalController extends Controller
{
    public function __construct(private readonly JadwalService $jadwalService)
    {
    }

    public function store(Request $request, JadwalPelajaran $jadwal): RedirectResponse
    {
        $guru = auth()->user()->guru;
        $ta = TahunAjaran::aktif();
        $jadwal->loadMissing('pembelajaran.mataPelajaran', 'pembelajaran.kelas');

        abort_unless($guru && $jadwal->pembelajaran && (int) $jadwal->pembelajaran->guru_id === (int) $guru->id, 403);

        if (! $ta || (int) $jadwal->tahun_ajaran_id !== (int) $ta->id || $jadwal->semester !== $ta->semester_aktif) {
            return back()->withErrors(['perubahan' => 'Jadwal ini bukan milik semester aktif.']);
        }

        $v = $request->validate([
            'hari' => ['required', 'integer', 'between:1,5'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'ruang' => ['nullable', 'string', 'max:50'],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan.required' => 'Alasan perubahan wajib diisi.',
            'alasan.min' => 'Alasan terlalu singkat.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
        ]);

        if (PermintaanPerubahanJadwal::where('jadwal_pelajaran_id', $jadwal->id)->where('status', 'menunggu')->exists()) {
            return back()->withErrors(['perubahan' => 'Masih ada pengajuan untuk jadwal ini yang menunggu persetujuan admin.']);
        }

        $sama = (int) $v['hari'] === (int) $jadwal->hari
            && $v['jam_mulai'] === substr($jadwal->jam_mulai, 0, 5)
            && $v['jam_selesai'] === substr($jadwal->jam_selesai, 0, 5)
            && ($v['ruang'] ?? null) === $jadwal->ruang;

        if ($sama) {
            return back()->withErrors(['perubahan' => 'Jadwal yang diusulkan sama dengan jadwal saat ini.']);
        }

        $bentrok = $this->jadwalService->cekBentrok($jadwal->pembelajaran, (int) $v['hari'], $v['jam_mulai'], $v['jam_selesai'], $jadwal->id);

        if ($bentrok) {
            return back()->withErrors(['perubahan' => $bentrok]);
        }

        PermintaanPerubahanJadwal::create([
            'jadwal_pelajaran_id' => $jadwal->id,
            'guru_id' => $guru->id,
            'hari_lama' => $jadwal->hari,
            'jam_mulai_lama' => $jadwal->jam_mulai,
            'jam_selesai_lama' => $jadwal->jam_selesai,
            'ruang_lama' => $jadwal->ruang,
            'hari_baru' => (int) $v['hari'],
            'jam_mulai_baru' => $v['jam_mulai'].':00',
            'jam_selesai_baru' => $v['jam_selesai'].':00',
            'ruang_baru' => $v['ruang'] ?? null,
            'alasan' => $v['alasan'],
            'status' => 'menunggu',
        ]);

        $nama = auth()->user()->nama;
        $mapel = ($jadwal->pembelajaran->mataPelajaran?->nama ?? 'Mapel').' '.($jadwal->pembelajaran->kelas?->nama_kelas ?? '');

        foreach (User::role(['admin', 'admin_kurikulum'])->where('status', 'aktif')->get() as $admin) {
            Notify::to($admin, 'Pengajuan perubahan jadwal', "{$nama} mengajukan perubahan jadwal {$mapel}.", route('admin.perubahan-jadwal.index'), 'info');
            app(PushService::class)->kirimKeUser($admin->id, 'Pengajuan perubahan jadwal', "{$nama} - {$mapel}", route('admin.perubahan-jadwal.index', [], false), 'jadwal-admin');
        }

        return back()->with('success', 'Pengajuan terkirim. Jadwal baru berlaku setelah disetujui admin.');
    }

    public function batal(PermintaanPerubahanJadwal $permintaan): RedirectResponse
    {
        $guru = auth()->user()->guru;
        abort_unless($guru && (int) $permintaan->guru_id === (int) $guru->id, 403);

        if ($permintaan->status !== 'menunggu') {
            return back()->withErrors(['perubahan' => 'Pengajuan ini sudah diproses admin.']);
        }

        $permintaan->update(['status' => 'dibatalkan']);

        return back()->with('success', 'Pengajuan dibatalkan.');
    }
}
