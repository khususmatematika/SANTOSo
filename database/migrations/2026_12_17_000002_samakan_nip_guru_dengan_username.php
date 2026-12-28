<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** NIP guru = username bila berupa angka, selain itu dikosongkan. */
    public function up(): void
    {
        DB::table('guru')
            ->join('users', 'users.id', '=', 'guru.user_id')
            ->select('guru.id', 'users.username')
            ->orderBy('guru.id')
            ->get()
            ->each(function ($r) {
                DB::table('guru')->where('id', $r->id)->update([
                    'nip' => ctype_digit(trim((string) $r->username)) ? trim($r->username) : null,
                ]);
            });
    }

    public function down(): void
    {
        // data turunan; tidak dikembalikan
    }
};
