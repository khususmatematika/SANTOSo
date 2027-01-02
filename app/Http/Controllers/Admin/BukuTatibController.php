<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BukuTatibBab;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Admin menyunting isi Buku Tata Tertib yang dibaca siswa dan orang tua. */
class BukuTatibController extends Controller
{
    public function index(): Response
    {
        $semua = BukuTatibBab::orderBy('urut')->orderBy('id')->get();

        return Inertia::render('Admin/BukuTatib/Index', [
            'bab' => $semua->where('jenis', 'bab')->map(fn (BukuTatibBab $b) => $this->baris($b))->values(),
            'catatan' => ($c = $semua->firstWhere('jenis', 'catatan')) ? $this->baris($c) : null,
            'berlaku' => $semua->firstWhere('jenis', 'meta')?->judul ?? '',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $request->validate(['huruf' => ['nullable', 'string', 'max:5'], 'judul' => ['required', 'string', 'max:255']]);

        BukuTatibBab::create([
            'jenis' => 'bab', 'huruf' => $v['huruf'] ?? null, 'judul' => $v['judul'], 'ikon' => 'article',
            'urut' => (int) BukuTatibBab::where('jenis', 'bab')->max('urut') + 1, 'blok' => [],
        ]);

        return back()->with('success', 'Bab ditambahkan.');
    }

    public function update(Request $request, BukuTatibBab $bab): RedirectResponse
    {
        $v = $request->validate([
            'huruf' => ['nullable', 'string', 'max:5'],
            'judul' => ['required', 'string', 'max:255'],
            'ikon' => ['nullable', 'string', 'max:40', 'regex:/^[a-z0-9_]+$/'],
            'blok' => ['present', 'array'],
        ], ['ikon.regex' => 'Nama ikon hanya huruf kecil, angka, dan garis bawah.']);

        $bab->update([
            'huruf' => $bab->jenis === 'bab' ? ($v['huruf'] ?? null) : null,
            'judul' => $v['judul'],
            'ikon' => $v['ikon'] ?? $bab->ikon,
            'blok' => $this->bersihkan($v['blok']),
        ]);

        return back()->with('success', 'Perubahan disimpan.');
    }

    public function destroy(BukuTatibBab $bab): RedirectResponse
    {
        abort_unless($bab->jenis === 'bab', 403);
        $bab->delete();

        return back()->with('success', 'Bab dihapus.');
    }

    public function pindah(Request $request, BukuTatibBab $bab): RedirectResponse
    {
        abort_unless($bab->jenis === 'bab', 403);
        $arah = $request->validate(['arah' => ['required', 'in:naik,turun']])['arah'];

        $urut = BukuTatibBab::where('jenis', 'bab')->orderBy('urut')->orderBy('id')->get()->values();
        $i = $urut->search(fn ($b) => $b->id === $bab->id);
        $j = $arah === 'naik' ? $i - 1 : $i + 1;

        if (isset($urut[$j])) {
            $lain = $urut[$j];
            [$a, $b] = [$urut[$i]->urut, $lain->urut];
            // urut bisa sama pada data lama: paksa berbeda
            if ($a === $b) {
                $b = $a + ($arah === 'naik' ? -1 : 1);
            }
            $urut[$i]->update(['urut' => $b]);
            $lain->update(['urut' => $a]);
        }

        return back();
    }

    public function berlaku(Request $request): RedirectResponse
    {
        $v = $request->validate(['berlaku' => ['required', 'string', 'max:100']]);
        $meta = BukuTatibBab::firstOrCreate(['jenis' => 'meta'], ['judul' => $v['berlaku'], 'urut' => 0]);
        $meta->update(['judul' => $v['berlaku']]);

        return back()->with('success', 'Tanggal berlaku disimpan.');
    }

    private function baris(BukuTatibBab $b): array
    {
        return ['id' => $b->id, 'huruf' => $b->huruf, 'judul' => $b->judul, 'ikon' => $b->ikon, 'blok' => $b->blok ?? []];
    }

    /** Hanya bentuk blok yang dikenal yang disimpan; semua teks dipaksa string. */
    private function bersihkan(array $blok): array
    {
        $s = fn ($x) => trim((string) $x);
        $hasil = [];

        foreach ($blok as $b) {
            if (! is_array($b)) {
                continue;
            }
            if (isset($b['sub'])) {
                $hasil[] = ['sub' => $s($b['sub'])];
            } elseif (isset($b['p'])) {
                $hasil[] = ['p' => $s($b['p'])];
            } elseif (isset($b['info'])) {
                $hasil[] = ['info' => $s($b['info'])];
            } elseif (isset($b['ol']) && is_array($b['ol'])) {
                $hasil[] = ['ol' => collect($b['ol'])->map(fn ($it) => is_array($it)
                    ? ['t' => $s($it['t'] ?? ''), 'sub' => collect($it['sub'] ?? [])->map($s)->filter()->values()->all()]
                    : $s($it))->values()->all()];
            } elseif (isset($b['ul']) && is_array($b['ul'])) {
                $hasil[] = ['ul' => collect($b['ul'])->map($s)->filter()->values()->all()];
            } elseif (isset($b['chips']) && is_array($b['chips'])) {
                $hasil[] = ['chips' => collect($b['chips'])->map($s)->filter()->values()->all()];
            } elseif (isset($b['tabel']) && is_array($b['tabel'])) {
                $hasil[] = ['tabel' => [
                    'kepala' => collect($b['tabel']['kepala'] ?? [])->map($s)->all(),
                    'baris' => collect($b['tabel']['baris'] ?? [])->map(fn ($r) => collect($r)->map($s)->all())->all(),
                ]];
            }
        }

        return $hasil;
    }
}
