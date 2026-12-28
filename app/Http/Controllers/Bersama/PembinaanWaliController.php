<?php

namespace App\Http\Controllers\Bersama;

use App\Http\Controllers\Controller;
use App\Models\JurnalPembinaanWali;
use App\Models\KelasReguler;
use App\Models\PenangananBk;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Tinjauan jurnal pembinaan wali kelas untuk BK, kepala sekolah, dan admin (hanya baca). */
class PembinaanWaliController extends Controller
{
    public function index(Request $request): Response
    {
        $ta = TahunAjaran::aktif();

        $request->validate([
            'kelas' => ['nullable', 'integer'],
            'bidang' => ['nullable', Rule::in(array_keys(JurnalPembinaanWali::BIDANG))],
            'status' => ['nullable', Rule::in(array_keys(JurnalPembinaanWali::STATUS))],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        $cari = trim((string) $request->query('cari', ''));

        $jurnal = JurnalPembinaanWali::with(['siswa', 'guru.user', 'kelas', 'penangananBk'])
            ->where('tahun_ajaran_id', $ta?->id)
            ->when($request->query('kelas'), fn ($q, $v) => $q->where('kelas_reguler_id', $v))
            ->when($request->query('bidang'), fn ($q, $v) => $q->where('bidang', $v))
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('topik', 'like', "%{$cari}%")
                ->orWhereHas('siswa', fn ($s) => $s->where('nama', 'like', "%{$cari}%"))))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(300)
            ->get()
            ->map(fn (JurnalPembinaanWali $j) => [
                'id' => $j->id,
                'label_tanggal' => $j->tanggal->locale('id')->translatedFormat('d M Y'),
                'kelas' => $j->kelas?->nama_kelas,
                'wali' => $j->guru?->user?->nama,
                'sasaran' => $j->sasaran,
                'siswa_nama' => $j->siswa?->nama,
                'bidang_label' => JurnalPembinaanWali::BIDANG[$j->bidang],
                'topik' => $j->topik,
                'uraian' => $j->uraian,
                'tindakan' => $j->tindakan,
                'tindak_lanjut' => $j->tindak_lanjut,
                'status' => $j->status,
                'status_label' => JurnalPembinaanWali::STATUS[$j->status],
                'bk' => $j->penangananBk ? PenangananBk::STATUS[$j->penangananBk->status] : null,
            ]);

        return Inertia::render('Bersama/PembinaanWali', [
            'jurnal' => $jurnal,
            'kelasList' => KelasReguler::where('tahun_ajaran_id', $ta?->id)->orderBy('nama_kelas')->get(['id', 'nama_kelas']),
            'opsi' => ['bidang' => JurnalPembinaanWali::BIDANG, 'status' => JurnalPembinaanWali::STATUS],
            'filters' => [
                'kelas' => $request->query('kelas', ''),
                'bidang' => $request->query('bidang', ''),
                'status' => $request->query('status', ''),
                'cari' => $cari,
            ],
            'tahunAjaran' => $ta,
        ]);
    }
}
