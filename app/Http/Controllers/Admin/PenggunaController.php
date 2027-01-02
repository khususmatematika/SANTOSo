<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportPenggunaRequest;
use App\Http\Requests\Admin\StorePenggunaRequest;
use App\Http\Requests\Admin\UpdatePenggunaRequest;
use App\Models\Guru;
use App\Models\Siswa;
use App\Models\User;
use App\Services\Referensi\ImportPenggunaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenggunaController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Pengguna/Index', [
            'penggunas' => User::with(['roles', 'guru', 'siswa', 'anak'])->orderBy('nama')->get()->map(function (User $u) {
                $roles = $u->roles->pluck('name')->values();

                return [
                    'id' => $u->id,
                    'username' => $u->username,
                    'nama' => $u->nama,
                    'email' => $u->email,
                    'status' => $u->status,
                    'roles' => $roles,
                    // Siswa dan orang tua tanpa NIP; peran lain: NIP = username bila angka, jika nama maka kosong.
                    'nip' => $roles->diff(['siswa', 'orang_tua'])->isEmpty() ? null : Guru::nipDariUsername($u->username),
                    'siswa_ids' => $roles->contains('siswa')
                        ? array_values(array_filter([$u->siswa?->id]))
                        : ($roles->contains('orang_tua') ? $u->anak->pluck('id')->values()->all() : []),
                ];
            }),
            'roles' => Role::orderBy('name')->pluck('name'),
            'siswaOptions' => Siswa::where('status', 'aktif')->orderBy('nama')->get(['id', 'nama', 'nis'])
                ->map(fn (Siswa $s) => ['id' => $s->id, 'nama' => $s->nama, 'nis' => $s->nis]),
        ]);
    }

    public function store(StorePenggunaRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'username' => $validated['username'],
                'nama' => $validated['nama'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'must_change_password' => true,
                'status' => $validated['status'],
            ]);

            $this->sinkronkanRoleDanRelasi($user, $validated);
        });

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(UpdatePenggunaRequest $request, User $pengguna): RedirectResponse
    {
        $validated = $request->validated();

        // Akun Admin Utama selalu aktif.
        if ($pengguna->is_admin_utama) {
            $validated['status'] = 'aktif';
        }

        DB::transaction(function () use ($validated, $pengguna) {
            $pengguna->update([
                'username' => $validated['username'],
                'nama' => $validated['nama'],
                'email' => $validated['email'],
                'status' => $validated['status'],
                ...(filled($validated['password'] ?? null)
                    ? ['password' => $validated['password'], 'must_change_password' => (int) $pengguna->id !== (int) auth()->id()]
                    : []),
            ]);

            $this->sinkronkanRoleDanRelasi($pengguna, $validated);
        });

        return back()->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(User $pengguna): RedirectResponse
    {
        if ($pengguna->id === auth()->id()) {
            return back()->withErrors(['pengguna' => 'Tidak dapat menghapus akun sendiri.']);
        }

        if ($pengguna->is_admin_utama || $pengguna->hasRole('admin')) {
            return back()->withErrors(['pengguna' => 'Akun Admin Utama tidak dapat dihapus.']);
        }

        activity()->causedBy(auth()->user())->event('hapus_pengguna')
            ->log('Pengguna '.$pengguna->username.' ('.$pengguna->nama.') dihapus');

        $pengguna->delete();

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $writer = new Writer();
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues(['username', 'nama', 'email', 'password', 'role', 'status', 'kode_guru']));
            $writer->addRow(Row::fromValues(['budi123', 'Budi Santoso', 'budi@sekolah.sch.id', 'GantiSaya2027', 'guru', 'aktif', 2]));
            $writer->addRow(Row::fromValues(['siti123', 'Siti Aminah', 'siti@sekolah.sch.id', 'GantiSaya2027', 'guru,tatib', 'aktif', 3]));

            $writer->close();
        }, 'template_import_pengguna.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(ImportPenggunaRequest $request, ImportPenggunaService $service): RedirectResponse
    {
        $hasil = $service->import($request->file('file')->getRealPath());

        return back()->with('importResult', $hasil);
    }

    /**
     * Samakan role, data guru, dan tautan siswa/orang tua dengan isian form.
     *
     * @param  array<string, mixed>  $validated
     */
    private function sinkronkanRoleDanRelasi(User $user, array $validated): void
    {
        $roles = array_values($validated['roles']);

        // Admin Utama tidak boleh kehilangan perannya.
        if ($user->is_admin_utama && ! in_array('admin', $roles, true)) {
            $roles[] = 'admin';
        }

        $lama = $user->roles->pluck('name')->sort()->values()->all();
        $siswaIds = array_values(array_unique(array_map('intval', $validated['siswa_ids'] ?? [])));

        $user->syncRoles($roles);

        $baru = collect($roles)->sort()->values()->all();
        if ($lama !== $baru) {
            activity()->causedBy(auth()->user())->performedOn($user)->event('ubah_role')
                ->log('Role '.$user->username.' diubah dari ['.implode(', ', $lama).'] menjadi ['.implode(', ', $baru).']');
        }

        if (in_array('guru', $roles, true)) {
            // NIP selalu mengikuti username (angka = NIP, nama = kosong).
            Guru::firstOrCreate(['user_id' => $user->id])->sinkronNip();
        }

        // Lepas tautan akun siswa lama, lalu pasang ulang bila role siswa.
        Siswa::where('user_id', $user->id)->update(['user_id' => null]);

        if (in_array('siswa', $roles, true) && count($siswaIds) === 1) {
            Siswa::where('id', $siswaIds[0])->update(['user_id' => $user->id]);
        }

        if (in_array('orang_tua', $roles, true)) {
            $hubunganLama = $user->anak()->get()->mapWithKeys(fn (Siswa $s) => [$s->id => $s->pivot->hubungan]);

            $user->anak()->sync(
                collect($siswaIds)->mapWithKeys(fn (int $id) => [$id => ['hubungan' => $hubunganLama[$id] ?? 'wali']])->all()
            );
        } else {
            $user->anak()->detach();
        }
    }
}
