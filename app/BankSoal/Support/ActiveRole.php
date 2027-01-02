<?php

declare(strict_types=1);

namespace App\BankSoal\Support;

use App\BankSoal\Enums\RoleName;
use Illuminate\Http\Request;

/**
 * Peran aktif DI DALAM modul Bank Soal (admin | validator | teacher). Disimpan di sesi dan selalu
 * divalidasi ulang terhadap peran SANTOSO yang benar-benar dimiliki pengguna.
 */
final class ActiveRole
{
    public const SESSION_KEY = 'bs_active_role';

    /** @return list<string> kunci peran modul yang dimiliki pengguna, urut prioritas */
    public static function owned(Request $request): array
    {
        $user = $request->user();

        if ($user === null) {
            return [];
        }

        $names = $user->getRoleNames()->all();
        $keys = [];

        foreach (RoleName::priority() as $role) {
            // Peran admin Bank Soal: Admin Utama dan Admin Kurikulum.
            if ($role === RoleName::Admin) {
                if ($user->adalahAdminBankSoal()) {
                    $keys[] = $role->key();
                }

                continue;
            }

            if (in_array($role->value, $names, true)) {
                $keys[] = $role->key();
            }
        }

        return $keys;
    }

    public static function current(Request $request): ?string
    {
        $owned = self::owned($request);

        if ($owned === []) {
            return null;
        }

        // Alamat menentukan peran: /bank-soal/teacher/... = guru, /validator/... = validator, /admin/... = admin.
        $dariAlamat = $request->segment(2);
        if (is_string($dariAlamat) && in_array($dariAlamat, $owned, true)) {
            $request->session()->put(self::SESSION_KEY, $dariAlamat);

            return $dariAlamat;
        }

        $stored = $request->session()->get(self::SESSION_KEY);

        if (is_string($stored) && in_array($stored, $owned, true)) {
            return $stored;
        }

        $bawaan = in_array('teacher', $owned, true) && ! in_array('admin', $owned, true) ? 'teacher' : $owned[0];
        $request->session()->put(self::SESSION_KEY, $bawaan);

        return $bawaan;
    }

    public static function switchTo(Request $request, string $key): bool
    {
        if (! in_array($key, self::owned($request), true)) {
            return false;
        }

        $request->session()->put(self::SESSION_KEY, $key);

        return true;
    }

    public static function homeRoute(?string $key): string
    {
        return match ($key) {
            'admin' => 'bs.admin.dashboard',
            'validator' => 'bs.validator.dashboard',
            'teacher' => 'bs.teacher.dashboard',
            default => 'dashboard',
        };
    }
}
