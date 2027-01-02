<?php

namespace App\Http\Controllers\Tatib;

use App\Http\Controllers\Controller;
use App\Models\JenisPelanggaran;
use App\Models\LaporanPelanggaranSiswa;
use App\Models\PelanggaranSiswa;
use App\Models\TahunAjaran;
use App\Services\Akademik\KelasService;
use App\Services\Kesiswaan\PelanggaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Tatib meninjau pelanggaran yang dilaporkan siswa sendiri. */
class LaporanSiswaController extends Controller
{
    public function __construct(
        private readonly KelasService $kelasService,
        private readonly PelanggaranService $pelanggaran,
    ) {
    }

    public function index(): RedirectResponse
    {
        return redirect()->route('tatib.pelanggaran.index', ['tab' => 'laporan']);
    }

    /** Data tab "Laporan Siswa" di halaman Pelanggaran. */
    public function data(Request $request, int $taId): array
    {
        $status = in_array($request->query('lstatus'), ['menunggu', 'diterima', 'ditolak', 'semua'], true) ? $request->query('lstatus') : 'menunggu';

        $paginator = LaporanPelanggaranSiswa::with(['siswa', 'jenis', 'peninjau'])
            ->where('tahun_ajaran_id', $taId)
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'lpage')
            ->withQueryString();

        $peta = $this->kelasService->petaKelasReguler($paginator->getCollection()->pluck('siswa_id')->unique()->all(), $taId);

        $paginator->through(fn (LaporanPelanggaranSiswa $l) => [
            'id' => $l->id,
            'siswa_nama' => $l->siswa?->nama ?? '-',
            'siswa_nis' => $l->siswa?->nis ?? '-',
            'kelas' => $peta[$l->siswa_id] ?? '-',
            'tanggal' => $l->tanggal->locale('id')->translatedFormat('d M Y'),
            'jenis_id' => $l->jenis_pelanggaran_id,
            'jenis' => $l->jenis ? '['.$l->jenis->kode.'] '.$l->jenis->nama : null,
            'poin' => $l->jenis?->poin,
            'uraian' => $l->uraian,
            'status' => $l->status,
            'peninjau' => $l->peninjau?->nama,
            'ditinjau' => $l->ditinjau_at?->locale('id')->translatedFormat('d M Y H:i'),
            'catatan' => $l->catatan_tinjau,
            'dikirim' => $l->created_at->locale('id')->translatedFormat('d M Y H:i'),
        ]);

        return [
            'laporan' => $paginator,
            'laporanStatus' => $status,
            'laporanMenunggu' => LaporanPelanggaranSiswa::where('tahun_ajaran_id', $taId)->where('status', 'menunggu')->count(),
        ];
    }

    public function terima(Request $request, LaporanPelanggaranSiswa $laporan): RedirectResponse
    {
        abort_unless($laporan->status === 'menunggu', 422, 'Laporan ini sudah ditinjau.');

        $v = $request->validate([
            'jenis_pelanggaran_id' => ['required', 'integer', 'exists:jenis_pelanggaran,id'],
            'catatan' => ['nullable', 'string', 'max:300'],
        ], ['jenis_pelanggaran_id.required' => 'Pilih jenis pelanggaran yang sesuai.']);

        $ta = TahunAjaran::aktif();
        abort_unless($ta, 422, 'Belum ada tahun ajaran aktif.');

        $jenis = JenisPelanggaran::findOrFail($v['jenis_pelanggaran_id']);
        $p = $this->pelanggaran->catat($laporan->siswa_id, $jenis, $ta, $laporan->tanggal->toDateString(), 'Dilaporkan siswa: '.$laporan->uraian, auth()->id());

        $laporan->update([
            'status' => 'diterima',
            'jenis_pelanggaran_id' => $jenis->id,
            'ditinjau_oleh' => auth()->id(),
            'ditinjau_at' => now(),
            'catatan_tinjau' => $v['catatan'] ?? null,
            'pelanggaran_siswa_id' => $p->id,
        ]);

        $this->beritahuSiswa($laporan, 'Laporan pelanggaran diterima', 'Terima kasih sudah jujur. Laporanmu dicatat sebagai pelanggaran'.($p->status_poin === PelanggaranSiswa::POIN_PEMBINAAN ? ' dan masuk pembinaan (poin belum diterapkan).' : ' dan menunggu keputusan poin dari tatib.'));

        return redirect()->route('tatib.pelanggaran.index', ['tab' => 'laporan'])->with('success', 'Laporan diterima dan dicatat sebagai pelanggaran'.($p->status_poin === PelanggaranSiswa::POIN_MENUNGGU ? ' (menunggu konfirmasi poin).' : ' (pembinaan).'));
    }

    public function tolak(Request $request, LaporanPelanggaranSiswa $laporan): RedirectResponse
    {
        abort_unless($laporan->status === 'menunggu', 422, 'Laporan ini sudah ditinjau.');

        $v = $request->validate(['catatan' => ['required', 'string', 'max:300']], ['catatan.required' => 'Tulis alasan penolakan.']);

        $laporan->update(['status' => 'ditolak', 'ditinjau_oleh' => auth()->id(), 'ditinjau_at' => now(), 'catatan_tinjau' => $v['catatan']]);
        $this->beritahuSiswa($laporan, 'Laporan pelanggaran tidak dicatat', 'Laporanmu tidak dicatat sebagai pelanggaran. Alasan: '.$v['catatan']);

        return redirect()->route('tatib.pelanggaran.index', ['tab' => 'laporan'])->with('success', 'Laporan ditolak.');
    }

    private function beritahuSiswa(LaporanPelanggaranSiswa $l, string $judul, string $isi): void
    {
        try {
            $user = $l->siswa?->user;
            if ($user) {
                \App\BankSoal\Support\Notify::to($user, $judul, $isi, route('portal.pelanggaran'), 'info');
                app(\App\Services\Push\PushService::class)->kirimKeUser($user->id, $judul, $isi, route('portal.pelanggaran'), 'laporan-'.$l->id);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
