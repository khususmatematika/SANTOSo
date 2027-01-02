<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Fitur "Beralih Akun" untuk admin: masuk sebagai pengguna lain (guru, tatib, siswa, orang tua, dst.)
 * untuk membantu/menguji tampilan, lalu kembali ke akun admin tanpa login ulang.
 */
class BeralihAkunController extends Controller
{
    public const KUNCI_SESI = 'beralih_akun_admin_id';

    private function wajibAdminUtama(Request $request): void
    {
        abort_unless($request->user()?->adalahAdminUtama(), 403, 'Beralih Akun hanya dapat digunakan oleh admin utama.');
    }

    public function index(Request $request): Response
    {
        $this->wajibAdminUtama($request);

        $q = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');

        $pengguna = User::with('roles')
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('nama', 'like', "%{$q}%")
                    ->orWhere('username', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            }))
            ->when($role !== '', fn ($query) => $query->role($role))
            ->where('id', '!=', $request->user()->id)
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'nama' => $u->nama,
                'username' => $u->username,
                'email' => $u->email,
                'status' => $u->status,
                'roles' => $u->roles->pluck('name')->values(),
                'bisa_dimasuki' => $u->status === 'aktif' && ! $u->hasRole('admin'),
            ]);

        return Inertia::render('Admin/BeralihAkun/Index', [
            'pengguna' => $pengguna,
            'filters' => ['q' => $q, 'role' => $role],
            'roleOptions' => ['admin_kurikulum', 'admin_kesiswaan', 'guru', 'tatib', 'bk', 'piket', 'ekstra_bi', 'kepala_sekolah', 'siswa', 'orang_tua'],
        ]);
    }

    public function masuk(Request $request, User $user): RedirectResponse
    {
        $this->wajibAdminUtama($request);

        $admin = $request->user();

        if ($user->id === $admin->id) {
            return back()->withErrors(['beralih' => 'Anda sudah masuk dengan akun ini.']);
        }

        if ($user->hasRole('admin')) {
            return back()->withErrors(['beralih' => 'Tidak dapat beralih ke akun admin lain.']);
        }

        if ($user->status !== 'aktif') {
            return back()->withErrors(['beralih' => 'Akun nonaktif tidak dapat dimasuki. Aktifkan dulu di Data Pengguna.']);
        }

        activity()->causedBy($admin)->performedOn($user)->event('beralih_akun')
            ->log("{$admin->nama} beralih ke akun {$user->nama} ({$user->username})");

        $request->session()->put(self::KUNCI_SESI, $admin->id);
        Auth::login($user);

        return redirect()->route('dashboard')->with('success', "Anda sekarang masuk sebagai {$user->nama}.");
    }

    public function kembali(Request $request): RedirectResponse
    {
        $adminId = $request->session()->pull(self::KUNCI_SESI);
        $admin = $adminId ? User::find($adminId) : null;

        if (! $admin || ! $admin->hasRole('admin')) {
            return redirect()->route('dashboard');
        }

        $sebagai = $request->user();

        Auth::login($admin);

        activity()->causedBy($admin)->performedOn($sebagai)->event('beralih_akun')
            ->log("{$admin->nama} kembali ke akun admin dari {$sebagai?->nama}");

        return redirect()->route('admin.beralih-akun.index')->with('success', 'Anda kembali ke akun admin.');
    }
}
