<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Akun admin bawaan seeder (kata sandi awal diketahui umum) wajib diganti pada login berikutnya.
        DB::table('users')->where('email', 'admin@santoso.test')->update(['must_change_password' => true]);
    }

    public function down(): void
    {
    }
};
