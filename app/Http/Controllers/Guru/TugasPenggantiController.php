<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\JadwalPelajaran;
use App\Models\JurnalMengajar;
use App\Models\KehadiranGuru;
use App\Models\TahunAjaran;
use App\Models\TugasPengganti;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Guru yang berhalangan hadir mengirim tugas untuk kelas yang diajar.
 * Tugas langsung tampil di Piket KBM dan di akun siswa/orang tua pada kelas tersebut.
 */
class TugasPenggantiController extends Controller
{
    private const MAKS_HARI_KE_DEPAN = 14;

    public function index(Request $request): Response
    {
        $guru = auth()->user()->guru;
        $ta = TahunAjaran::aktif();

        $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d']]);
        $tanggal = Carbon::parse($request->query('tanggal', today()->toDateString()))->startOfDay();

        $jadwalTanggal = collect();

        if ($guru && $ta && $tanggal->dayOfWeekIso <= 6) {
            $sudah = TugasPengganti::whereDate('tanggal', $tanggal->toDateString())->where('guru_id', $guru->id)->pluck('id', 'jadwal_pelajaran_id');

            $jurnal = JurnalMengajar::whereDate('tanggal', $tanggal->toDateString())->where('guru_id', $guru->id)->pluck('id', 'jadwal_pelajaran_id');

            $jadwalTanggal = JadwalPelajaran::with(['pembelajaran.mataPelajaran', 'pembelajaran.kelas'])
                ->where('tahun_ajaran_id', $ta->id)
                ->where('semester', $ta->semester_aktif)
                ->where('hari', $tanggal->dayOfWeekIso)
                ->whereHas('pembelajaran', fn ($q) => $q->where('guru_id', $guru->id))
                ->orderBy('jam_mulai')
                ->get()
                ->map(fn (JadwalPelajaran $j) => [
                    'id' => $j->id,
                    'jam' => substr($j->jam_mulai, 0, 5).' - '.substr($j->jam_selesai, 0, 5),
                    'kelas' => $j->pembelajaran?->kelas?->nama_kelas ?? '-',
                    'mata_pelajaran' => $j->pembelajaran?->mataPelajaran?->nama ?? '-',
                    'sudah_tugas' => $sudah->has($j->id),
                    'sudah_jurnal' => $jurnal->has($j->id),
                ])->values();
        }

        $riwayat = TugasPengganti::with(['pembelajaran.mataPelajaran', 'pembelajaran.kelas', 'jadwal'])
            ->where('guru_id', $guru?->id)
            ->where('tahun_ajaran_id', $ta?->id)
            ->orderByDesc('tanggal')
            ->orderBy('jadwal_pelajaran_id')
            ->limit(40)
            ->get()
            ->map(fn (TugasPengganti $t) => [
                'id' => $t->id,
                'tanggal' => $t->tanggal->toDateString(),
                'label_tanggal' => $t->tanggal->locale('id')->translatedFormat('l, d F Y'),
                'jam' => $t->jadwal ? substr($t->jadwal->jam_mulai, 0, 5).' - '.substr($t->jadwal->jam_selesai, 0, 5) : '-',
                'kelas' => $t->pembelajaran?->kelas?->nama_kelas ?? '-',
                'mata_pelajaran' => $t->pembelajaran?->mataPelajaran?->nama ?? '-',
                'alasan' => TugasPengganti::ALASAN[$t->alasan] ?? $t->alasan,
                'judul' => $t->judul,
                'instruksi' => $t->instruksi,
                'tautan' => $t->tautan,
                'lampiran_nama' => $t->lampiran_nama,
                'lampiran_url' => $t->lampiranUrl(),
                'bisa_dihapus' => $t->tanggal->gte(today()),
            ]);

        return Inertia::render('Guru/Tugas/Index', [
            'tanggal' => $tanggal->toDateString(),
            'labelTanggal' => $tanggal->locale('id')->translatedFormat('l, d F Y'),
            'jadwalTanggal' => $jadwalTanggal,
            'riwayat' => $riwayat,
            'alasanOptions' => collect(TugasPengganti::ALASAN)->map(fn ($l, $v) => ['v' => $v, 'l' => $l])->values(),
            'maksTanggal' => today()->addDays(self::MAKS_HARI_KE_DEPAN)->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $guru = auth()->user()->guru;
        $ta = TahunAjaran::aktif();

        abort_unless($guru && $ta, 403, 'Akun ini bukan guru atau belum ada tahun ajaran aktif.');

        $v = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.today()->addDays(self::MAKS_HARI_KE_DEPAN)->toDateString()],
            'jadwal_ids' => ['required', 'array', 'min:1'],
            'jadwal_ids.*' => ['integer'],
            'alasan' => ['required', Rule::in(array_keys(TugasPengganti::ALASAN))],
            'judul' => ['required', 'string', 'max:200'],
            'instruksi' => ['required', 'string', 'max:5000'],
            'tautan' => ['nullable', 'url', 'max:500'],
            'lampiran' => ['nullable', 'file', 'max:5120', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png'],
        ], [
            'jadwal_ids.required' => 'Pilih minimal satu jam pelajaran.',
            'tanggal.after_or_equal' => 'Tanggal tidak boleh sebelum hari ini.',
            'lampiran.max' => 'Ukuran lampiran maksimal 5 MB.',
        ]);

        $tanggal = Carbon::createFromFormat('Y-m-d', $v['tanggal'])->startOfDay();

        $jadwal = JadwalPelajaran::with('pembelajaran')
            ->whereIn('id', $v['jadwal_ids'])
            ->where('tahun_ajaran_id', $ta->id)
            ->where('semester', $ta->semester_aktif)
            ->where('hari', $tanggal->dayOfWeekIso)
            ->whereHas('pembelajaran', fn ($q) => $q->where('guru_id', $guru->id))
            ->get();

        if ($jadwal->count() !== count(array_unique($v['jadwal_ids']))) {
            throw ValidationException::withMessages(['jadwal_ids' => 'Ada jam pelajaran yang bukan jadwal Anda pada tanggal tersebut.']);
        }

        $path = $nama = null;

        if ($request->hasFile('lampiran')) {
            $file = $request->file('lampiran');
            $nama = $file->getClientOriginalName();
            $path = $file->store('tugas-pengganti', 'public');
        }

        $dibuat = 0;

        DB::transaction(function () use ($jadwal, $v, $guru, $ta, $tanggal, $path, $nama, &$dibuat) {
            foreach ($jadwal as $j) {
                TugasPengganti::updateOrCreate(
                    ['jadwal_pelajaran_id' => $j->id, 'tanggal' => $tanggal->toDateString()],
                    [
                        'tahun_ajaran_id' => $ta->id,
                        'guru_id' => $guru->id,
                        'pembelajaran_id' => $j->pembelajaran_id,
                        'alasan' => $v['alasan'],
                        'judul' => $v['judul'],
                        'instruksi' => $v['instruksi'],
                        'tautan' => $v['tautan'] ?? null,
                        'lampiran_path' => $path,
                        'lampiran_nama' => $nama,
                    ]
                );
                $dibuat++;
            }

            // Otomatis tercatat di Piket KBM sebagai guru berhalangan.
            KehadiranGuru::updateOrCreate(
                ['guru_id' => $guru->id, 'tanggal' => $tanggal->toDateString()],
                [
                    'tahun_ajaran_id' => $ta->id,
                    'status' => match ($v['alasan']) {
                        'sakit' => 'sakit',
                        'dinas_luar' => 'dinas_luar',
                        default => 'izin',
                    },
                    'keterangan' => 'Mengirim tugas: '.$v['judul'],
                    'dicatat_oleh' => auth()->id(),
                ]
            );
        });

        return redirect()->route('guru.tugas.index')->with('success', "Tugas terkirim untuk {$dibuat} jam pelajaran. Piket KBM dan siswa kelas terkait sudah dapat melihatnya.");
    }

    public function destroy(TugasPengganti $tugas): RedirectResponse
    {
        $guru = auth()->user()->guru;

        abort_unless($guru && (int) $tugas->guru_id === (int) $guru->id, 403);

        if ($tugas->tanggal->lt(today())) {
            return back()->withErrors(['tugas' => 'Tugas yang tanggalnya sudah lewat tidak dapat dihapus.']);
        }

        $tanggal = $tugas->tanggal->toDateString();
        $path = $tugas->lampiran_path;
        $tugas->delete();

        // Hapus lampiran bila tidak lagi dipakai tugas lain.
        if ($path && ! TugasPengganti::where('lampiran_path', $path)->exists()) {
            Storage::disk('public')->delete($path);
        }

        // Bila tidak ada tugas lain pada tanggal itu, cabut status berhalangan yang dibuat otomatis.
        if (! TugasPengganti::where('guru_id', $guru->id)->whereDate('tanggal', $tanggal)->exists()) {
            KehadiranGuru::where('guru_id', $guru->id)->whereDate('tanggal', $tanggal)
                ->where('dicatat_oleh', auth()->id())
                ->where('keterangan', 'like', 'Mengirim tugas:%')
                ->get()->each->delete();
        }

        return back()->with('success', 'Tugas dihapus.');
    }
}
