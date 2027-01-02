<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'nama' => $request->user()->nama,
                    'username' => $request->user()->username,
                    'email' => $request->user()->email,
                    'roles' => $request->user()->getRoleNames(),
                ] : null,
            ],
            'beralihAkun' => fn () => $this->beralihAkun($request),
            'adalahAdminUtama' => fn () => (bool) $request->user()?->adalahAdminUtama(),
            'adalahAdminBankSoal' => fn () => (bool) $request->user()?->adalahAdminBankSoal(),
            'adalahValidatorSoal' => fn () => (bool) $request->user()?->hasRole('validator_soal'),
            'waliKelas' => fn () => $this->waliKelas($request),
            'aksesEligible' => fn () => $request->user() && $request->user()->hasRole('guru') && ! $request->user()->hasAnyRole(['admin', 'admin_kurikulum', 'admin_kesiswaan', 'bk', 'kepala_sekolah'])
                ? app(\App\Services\Eligible\EligibleService::class)->akses($request->user())['ok']
                : (bool) $request->user(),
            'aksesGabungan' => fn () => $request->user() && $request->user()->hasRole('guru')
                ? (bool) app(\App\Services\Eligible\EligibleService::class)->pasanganGabungan($request->user())
                : false,
            'bs' => fn () => $this->bankSoal($request),
            'notifications_unread' => fn () => $this->belumDibaca($request),
            'flash' => [
                'error' => fn () => $request->session()->get('error'),
                'success' => fn () => $request->session()->get('success'),
                'importResult' => fn () => $request->session()->get('importResult'),
            ],
        ];
    }

    /** Jumlah notifikasi aplikasi yang belum dibaca (lonceng tunggal SANTOSO). */
    private function belumDibaca(Request $request): int
    {
        if (! $request->user()) {
            return 0;
        }

        try {
            return (int) $request->user()->unreadNotifications()->count();
        } catch (\Throwable) {
            return 0; // tabel notifications belum dimigrasi
        }
    }

    private function bankSoalAktif(Request $request): bool
    {
        return $request->user() && $request->is('bank-soal', 'bank-soal/*');
    }

    /** Data modul Bank Soal (peran modul, periode asesmen); hanya dimuat pada halaman /bank-soal. */
    private function bankSoal(Request $request): ?array
    {
        if (! $this->bankSoalAktif($request)) {
            return null;
        }

        $current = \App\BankSoal\Support\CurrentPeriod::resolve($request);

        return [
            'roles' => \App\BankSoal\Support\ActiveRole::owned($request),
            'active_role' => \App\BankSoal\Support\ActiveRole::current($request),
            'context' => [
                'period' => $current ? ['id' => $current->id, 'label' => $current->label(), 'status' => $current->status->value] : null,
                'periods' => \App\BankSoal\Models\AssessmentPeriod::query()->with('semester.year')->orderByDesc('id')->get()
                    ->map(fn ($p) => ['id' => $p->id, 'label' => $p->label(), 'status' => $p->status->value, 'semester_status' => $p->semester?->status->value])
                    ->values()->all(),
            ],
        ];
    }

    /** Info mode "Beralih Akun": admin asal yang sedang menyamar sebagai pengguna lain. */
    private function beralihAkun(Request $request): ?array
    {
        $adminId = $request->session()->get(\App\Http\Controllers\Admin\BeralihAkunController::KUNCI_SESI);

        if (! $adminId || ! $request->user()) {
            return null;
        }

        $admin = \App\Models\User::find($adminId);

        return $admin ? ['admin_nama' => $admin->nama] : null;
    }

    /** True bila pengguna adalah guru yang menjadi wali kelas reguler pada tahun ajaran aktif. */
    private function waliKelas(Request $request): bool
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole('guru')) {
            return false;
        }

        $ta = \App\Models\TahunAjaran::aktif();
        $guru = \App\Models\Guru::where('user_id', $user->id)->first();

        return $ta && $guru && \App\Models\KelasReguler::where('tahun_ajaran_id', $ta->id)->where('wali_kelas_id', $guru->id)->exists();
    }
}
