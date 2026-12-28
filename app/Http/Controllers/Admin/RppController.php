<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\MataPelajaran;
use App\Models\Rpp;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Admin melihat Rencana Pembelajaran yang diunggah guru. */
class RppController extends Controller
{
    public function index(Request $request): Response
    {
        $ta = TahunAjaran::aktif();

        $f = $request->validate([
            'guru' => ['nullable', 'integer'],
            'mapel' => ['nullable', 'integer'],
            'semester' => ['nullable', 'in:ganjil,genap'],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        $rpp = Rpp::with(['guru.user', 'mataPelajaran'])
            ->where('tahun_ajaran_id', $ta?->id)
            ->when($f['guru'] ?? null, fn ($q, $v) => $q->where('guru_id', $v))
            ->when($f['mapel'] ?? null, fn ($q, $v) => $q->where('mata_pelajaran_id', $v))
            ->when($f['semester'] ?? null, fn ($q, $v) => $q->where('semester', $v))
            ->when($f['cari'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('judul', 'like', "%{$v}%")->orWhere('file_nama', 'like', "%{$v}%")))
            ->latest()
            ->limit(500)
            ->get()
            ->map(fn (Rpp $r) => [
                'id' => $r->id,
                'judul' => $r->judul,
                'keterangan' => $r->keterangan,
                'guru' => $r->guru?->user?->nama ?? '-',
                'mata_pelajaran' => $r->mataPelajaran?->nama ?? '-',
                'tingkat' => $r->tingkat,
                'semester' => $r->semester,
                'file_nama' => $r->file_nama,
                'ukuran' => $r->file_ukuran >= 1048576 ? round($r->file_ukuran / 1048576, 1).' MB' : max(1, round($r->file_ukuran / 1024)).' KB',
                'url' => $r->fileUrl(),
                'diunggah' => $r->created_at?->locale('id')->translatedFormat('d M Y H:i'),
            ]);

        return Inertia::render('Admin/Rpp/Index', [
            'rpp' => $rpp,
            'filters' => [
                'guru' => $f['guru'] ?? '',
                'mapel' => $f['mapel'] ?? '',
                'semester' => $f['semester'] ?? '',
                'cari' => $f['cari'] ?? '',
            ],
            'guruOptions' => Guru::with('user')->get()->map(fn ($g) => ['id' => $g->id, 'nama' => $g->user?->nama ?? '-'])->sortBy('nama')->values(),
            'mapelOptions' => MataPelajaran::orderBy('nama')->get(['id', 'nama']),
            'tahunAjaranAktif' => $ta,
        ]);
    }
}
