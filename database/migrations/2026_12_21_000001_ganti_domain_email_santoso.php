<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Ganti domain email otomatis dari salting ke santoso agar akun lama tetap konsisten.
return new class extends Migration
{
    private array $peta = [
        '@siswa.salting.local' => '@siswa.santoso.local',
        '@ortu.salting.local' => '@ortu.santoso.local',
        '@salting.test' => '@santoso.test',
    ];

    public function up(): void
    {
        $this->ganti($this->peta);
    }

    public function down(): void
    {
        $this->ganti(array_flip($this->peta));
    }

    private function ganti(array $peta): void
    {
        foreach ($peta as $lama => $baru) {
            DB::table('users')
                ->where('email', 'like', '%'.$lama)
                ->update(['email' => DB::raw("REPLACE(email, '{$lama}', '{$baru}')")]);
        }
    }
};
